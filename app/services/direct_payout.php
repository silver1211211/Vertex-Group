<?php
require_once BASE_PATH.'/app/services/signing_provider.php';

function approve_and_broadcast(PDO $pdo, int $withdrawalId, int $adminId, ?int $preclaimedAttemptId = null): array {
    if (get_setting('withdrawals_enabled', '1') !== '1') throw new RuntimeException('Treasury withdrawals are disabled.');
    if (get_setting('direct_payouts_enabled', '0') !== '1') throw new RuntimeException('Direct payouts are disabled.');
    $wallet = configured_treasury($pdo, true);
    if (!$wallet) throw new RuntimeException('Treasury wallet is not enabled.');

    $lock = null; $attempt = $preclaimedAttemptId; $rpcInvoked = false;
    try {
        if ($preclaimedAttemptId === null) {
            $pdo->beginTransaction();
            $s = $pdo->prepare('SELECT * FROM withdrawals WHERE id=? FOR UPDATE');
            $s->execute([$withdrawalId]); $w = $s->fetch(PDO::FETCH_ASSOC);
            if (!$w) throw new DomainException('Withdrawal not found.');
            if (!empty($w['transaction_hash'])) throw new DomainException('Withdrawal already has a transaction hash.');
            if ($w['status'] !== 'pending') throw new DomainException('Withdrawal is not pending.');
            $cfg = evm_config_for_withdrawal_network((string)$w['network']);
            $asset = $w['asset_symbol'] ?: $w['currency'];
            if (!in_array($asset, ['BNB','USDT'], true)) throw new DomainException('Unsupported withdrawal asset.');
            $a = $pdo->prepare('SELECT * FROM blockchain_assets WHERE symbol=? AND chain_id=? AND enabled=1 LIMIT 1');
            $a->execute([$asset, $cfg['chain_id']]); $assetRow = $a->fetch(PDO::FETCH_ASSOC);
            if (!$assetRow) throw new DomainException('Asset is disabled.');
            $pdo->prepare("INSERT INTO blockchain_payout_attempts(withdrawal_id,state,asset,chain_id,treasury_address,destination_address,amount_decimal,broadcast_started_at) VALUES(?,'broadcasting',?,?,?,?,?,NOW())")
                ->execute([$withdrawalId,$asset,$cfg['chain_id'],$wallet['public_address'],$w['destination_address'],$w['net_amount']]);
            $attempt = (int)$pdo->lastInsertId();
            $updated = $pdo->prepare("UPDATE withdrawals SET status='broadcasting',processed_by_admin_id=?,processed_at=NOW() WHERE id=? AND status='pending' AND transaction_hash IS NULL");
            $updated->execute([$adminId,$withdrawalId]);
            if ($updated->rowCount() !== 1) throw new DomainException('Withdrawal could not be claimed.');
            $pdo->commit();
        } else {
            $s = $pdo->prepare("SELECT w.*,p.asset,p.chain_id,p.treasury_address,p.destination_address AS claimed_destination,p.amount_decimal,p.state AS attempt_state FROM withdrawals w JOIN blockchain_payout_attempts p ON p.withdrawal_id=w.id WHERE w.id=? AND p.id=? LIMIT 1");
            $s->execute([$withdrawalId,$preclaimedAttemptId]); $w = $s->fetch(PDO::FETCH_ASSOC);
            if (!$w || $w['status'] !== 'broadcasting' || $w['attempt_state'] !== 'broadcasting' || !empty($w['transaction_hash'])) throw new DomainException('Preclaimed payout is not executable.');
            $asset = (string)$w['asset']; $cfg = evm_config_for_chain((int)$w['chain_id']);
            if (!hash_equals(strtolower((string)$w['destination_address']), strtolower((string)$w['claimed_destination'])) || abs((float)$w['net_amount']-(float)$w['amount_decimal'])>0.00000001) throw new DomainException('Preclaimed payout snapshot mismatch.');
            $a = $pdo->prepare('SELECT * FROM blockchain_assets WHERE symbol=? AND chain_id=? AND enabled=1 LIMIT 1');
            $a->execute([$asset,$cfg['chain_id']]); $assetRow = $a->fetch(PDO::FETCH_ASSOC);
            if (!$assetRow) throw new DomainException('Asset is disabled.');
        }

        // Recheck both emergency freezes immediately before acquiring the chain lock and signing.
        if (get_setting('emergency_treasury_freeze','0') === '1') throw new DomainException('Emergency treasury freeze is active.');
        if (get_setting('withdrawals_enabled', '1') !== '1' || get_setting('direct_payouts_enabled', '0') !== '1') throw new RuntimeException('Payout freeze is active.');
        $wallet = configured_treasury($pdo, true);
        if (!$wallet) throw new RuntimeException('Treasury wallet is not enabled.');
        $lock = fopen(sys_get_temp_dir().DIRECTORY_SEPARATOR.'vertex-evm-'.$cfg['chain_id'].'.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Treasury lock unavailable.');

        $provider=selected_signing_provider($pdo);
        if(!hash_equals(strtolower($provider->publicAddress()),strtolower((string)$w['treasury_address'])))throw new DomainException('Signing provider address does not match the claimed treasury snapshot.');
        $rpcInvoked=true;
        $result=$provider->signAndBroadcast(['to'=>$w['destination_address'],'amount'=>(string)$w['net_amount'],'asset'=>$asset,'tokenAddress'=>$assetRow['contract_address']],['chain_config'=>$cfg,'withdrawal_id'=>$withdrawalId,'admin_id'=>$adminId]);

        $pdo->beginTransaction();
        $upAttempt = $pdo->prepare("UPDATE blockchain_payout_attempts SET state='processing',nonce=?,transaction_hash=?,broadcast_at=NOW() WHERE id=? AND state='broadcasting' AND transaction_hash IS NULL");
        $upAttempt->execute([$result['nonce'],$result['hash'],$attempt]);
        $upWithdrawal = $pdo->prepare("UPDATE withdrawals SET status='processing',transaction_hash=? WHERE id=? AND status='broadcasting' AND transaction_hash IS NULL");
        $upWithdrawal->execute([$result['hash'],$withdrawalId]);
        if ($upAttempt->rowCount() !== 1 || $upWithdrawal->rowCount() !== 1) throw new RuntimeException('Broadcast result could not be persisted safely.');
        $pdo->commit();
        log_activity($adminId,'direct_payout_broadcast',"Withdrawal #$withdrawalId broadcast tx=".$result['hash']);
        return $result + ['attempt_id'=>(int)$attempt];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($attempt) {
            $safeCode = $e instanceof BlockchainWorkerException ? $e->safeCode : 'PAYOUT_EXECUTION_UNCERTAIN';
            $state = $rpcInvoked ? 'uncertain' : 'failed_prebroadcast';
            $pdo->prepare("UPDATE blockchain_payout_attempts SET state=?,error_code=? WHERE id=? AND state='broadcasting' AND transaction_hash IS NULL")->execute([$state,$safeCode,$attempt]);
            if (!$rpcInvoked) $pdo->prepare("UPDATE withdrawals SET status='failed' WHERE id=? AND status='broadcasting' AND transaction_hash IS NULL")->execute([$withdrawalId]);
        }
        app_log("Direct payout failure withdrawal #$withdrawalId: ".get_class($e), 'ERROR');
        throw $e;
    } finally {
        if (is_resource($lock)) { flock($lock, LOCK_UN); fclose($lock); }
    }
}

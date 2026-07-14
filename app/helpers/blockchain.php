<?php
function bsc_config(): array {
    $network = vertex_env('BSC_NETWORK', 'testnet');
    if (!in_array($network, ['testnet','mainnet'], true)) throw new RuntimeException('Invalid BSC network configuration.');
    $main = $network === 'mainnet';
    return ['network'=>$network,'chain_id'=>$main?56:97,'rpc_url'=>vertex_env($main?'BSC_MAINNET_RPC_URL':'BSC_TESTNET_RPC_URL', ''),
      'explorer'=>$main?'https://bscscan.com':'https://testnet.bscscan.com','expected_address'=>'0x79D6c12fb3910bacaF0eDE45b102c376567705Bd'];
}
function evm_networks(): array {
    $bsc=bsc_config();
    return [
      56=>['key'=>'bsc','network'=>'mainnet','chain_id'=>56,'label'=>'BNB Smart Chain','native'=>'BNB','rpc_url'=>vertex_env('BSC_MAINNET_RPC_URL',''),'explorer'=>'https://bscscan.com'],
      97=>['key'=>'bsc-testnet','network'=>'testnet','chain_id'=>97,'label'=>'BNB Smart Chain Testnet','native'=>'BNB','rpc_url'=>vertex_env('BSC_TESTNET_RPC_URL',''),'explorer'=>'https://testnet.bscscan.com'],
      1=>['key'=>'ethereum','network'=>'ethereum','chain_id'=>1,'label'=>'Ethereum','native'=>'ETH','rpc_url'=>vertex_env('ETHEREUM_MAINNET_RPC_URL',''),'explorer'=>'https://etherscan.io'],
      137=>['key'=>'polygon','network'=>'polygon','chain_id'=>137,'label'=>'Polygon','native'=>'POL','rpc_url'=>vertex_env('POLYGON_MAINNET_RPC_URL',''),'explorer'=>'https://polygonscan.com'],
    ];
}
function evm_config_for_chain(int $chainId): array { $all=evm_networks();if(!isset($all[$chainId]))throw new RuntimeException('Unsupported EVM chain.');return $all[$chainId]; }
function evm_config_for_withdrawal_network(string $network): array {
    return match(strtoupper(trim($network))){'BEP20','BSC','BNB'=>evm_config_for_chain(bsc_config()['chain_id']),'ERC20','ETH','ETHEREUM'=>evm_config_for_chain(1),'POLYGON','POL'=>evm_config_for_chain(137),default=>throw new RuntimeException('Unsupported withdrawal network.')};
}
function wallet_master_key(): string {
    $raw=vertex_env('VERTEX_WALLET_MASTER_KEY', '');
    $key=preg_match('/^[A-Za-z0-9+\/=]+$/',$raw)?base64_decode($raw,true):false;
    if($key===false||strlen($key)!==32) throw new RuntimeException('Wallet master key is not configured.');
    return $key;
}
function wallet_encrypt(string $privateKey): array {
    $iv=random_bytes(12);$tag='';$cipher=openssl_encrypt($privateKey,'aes-256-gcm',wallet_master_key(),OPENSSL_RAW_DATA,$iv,$tag,'vertex-treasury-v1',16);
    if($cipher===false) throw new RuntimeException('Wallet encryption failed.');
    return ['ciphertext'=>base64_encode($cipher),'iv'=>base64_encode($iv),'tag'=>base64_encode($tag)];
}
function wallet_decrypt(array $row): string {
    $plain=openssl_decrypt(base64_decode($row['ciphertext'],true),'aes-256-gcm',wallet_master_key(),OPENSSL_RAW_DATA,base64_decode($row['iv'],true),base64_decode($row['auth_tag'],true),'vertex-treasury-v1');
    if($plain===false) throw new RuntimeException('Wallet decryption failed.'); return $plain;
}
class BlockchainWorkerException extends RuntimeException {
    public function __construct(public readonly string $safeCode,string $message='Blockchain operation failed.'){parent::__construct($message);}
}
function blockchain_cli(array $payload,int $timeout=25,?array $cfg=null): array {
    $cfg=$cfg??bsc_config();$payload+=['rpcUrl'=>$cfg['rpc_url'],'chainId'=>$cfg['chain_id']];
    $requestId=bin2hex(random_bytes(8));$operation=(string)($payload['operation']??'unknown');$address=(string)($payload['address']??$payload['expectedAddress']??'none');
    if($operation!=='derive' && $cfg['rpc_url']==='') throw new BlockchainWorkerException('RPC_NOT_CONFIGURED','BSC RPC is not configured.');
    $node=vertex_env('NODE_BINARY', 'node');$script=BASE_PATH.'/scripts/blockchain/bsc-wallet-service.js';
    $p=proc_open([$node,$script],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,BASE_PATH,null,['bypass_shell'=>true]);
    if(!is_resource($p))throw new BlockchainWorkerException('NODE_WORKER_UNAVAILABLE','Blockchain worker unavailable.');
    fwrite($pipes[0],json_encode($payload,JSON_UNESCAPED_SLASHES));fclose($pipes[0]);stream_set_timeout($pipes[1],$timeout);stream_set_timeout($pipes[2],$timeout);$out=stream_get_contents($pipes[1]);$stdoutMeta=stream_get_meta_data($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);if(!empty($stdoutMeta['timed_out']))proc_terminate($p);$code=proc_close($p);
    $data=json_decode($out,true);$safeCode=!empty($stdoutMeta['timed_out'])?'RPC_TIMEOUT':($data['error']??($code===0?'MALFORMED_WORKER_JSON':'NODE_WORKER_FAILED'));
    $log=['request_id'=>$requestId,'operation'=>$operation,'chain_id'=>$cfg['chain_id'],'wallet_address'=>$address,'node_exit_code'=>$code,'safe_error_code'=>empty($data['ok'])?$safeCode:null,'timeout_seconds'=>$timeout,'timestamp'=>gmdate('c')];
    app_log('Blockchain worker '.json_encode($log,JSON_UNESCAPED_SLASHES),empty($data['ok'])?'ERROR':'INFO');
    if($code!==0||!is_array($data)||empty($data['ok']))throw new BlockchainWorkerException($safeCode);return $data;
}
function configured_treasury(PDO $pdo,bool $enabledOnly=false): ?array {
    $sql='SELECT * FROM treasury_wallets'.($enabledOnly?' WHERE enabled=1':'').' ORDER BY id LIMIT 1';return $pdo->query($sql)->fetch()?:null;
}
function refund_withdrawal_once(PDO $pdo,int $id,string $reason): bool {
    $pdo->beginTransaction();try{$s=$pdo->prepare('SELECT * FROM withdrawals WHERE id=? FOR UPDATE');$s->execute([$id]);$w=$s->fetch();if(!$w||$w['refunded_at']!==null||!in_array($w['status'],['pending','failed','rejected'],true)){$pdo->rollBack();return false;}
      $pdo->prepare('UPDATE users SET balance=balance+?,daily_withdrawal_count=GREATEST(0,daily_withdrawal_count-1) WHERE id=?')->execute([$w['amount'],$w['user_id']]);
      $refundLedger=ledger_refund_withdrawal($pdo,(int)$w['user_id'],$id,(string)$w['amount']);
      $pdo->prepare("UPDATE withdrawals SET status='rejected',refunded_at=NOW(),rejection_reason=?,refund_ledger_reference=? WHERE id=?")->execute([$reason,$refundLedger['credit']['entry_reference'],$id]);$pdo->commit();$failures=$pdo->prepare("SELECT COUNT(*) FROM withdrawals WHERE user_id=? AND status IN('failed','rejected') AND requested_at>=DATE_SUB(NOW(),INTERVAL 24 HOUR)");$failures->execute([$w['user_id']]);if((int)$failures->fetchColumn()===3){increment_user_risk($pdo,(int)$w['user_id'],10);account_security_alert($pdo,(int)$w['user_id'],'multiple_failed_withdrawals','warning',['window_hours'=>24]);}return true;}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

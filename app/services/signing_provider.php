<?php
interface SigningProvider { public function name(): string; public function publicAddress(): string; public function signAndBroadcast(array $transaction,array $context): array; }

final class LegacyEncryptedKeySigningProvider implements SigningProvider {
 public function __construct(private PDO $pdo,private array $wallet){}
 public function name(): string{return 'legacy_encrypted_key';}
 public function publicAddress(): string{return (string)$this->wallet['public_address'];}
 public function signAndBroadcast(array $transaction,array $context): array {
  if(get_setting('legacy_signing_enabled','1')!=='1')throw new DomainException('Legacy signing is disabled.');
  $key=wallet_decrypt($this->wallet);try{return blockchain_cli($transaction+['operation'=>'send','privateKey'=>$key,'expectedAddress'=>$this->publicAddress()],25,$context['chain_config']);}finally{$key=str_repeat("\0",strlen($key));unset($key);}
 }
}

final class AwsKmsSigningProvider implements SigningProvider {
 public function __construct(private array $provider){}
 public function name(): string{return 'aws_kms';}
 public function publicAddress(): string{return (string)$this->provider['public_address'];}
 public function signAndBroadcast(array $transaction,array $context): array {
  if(get_setting('kms_signer_enabled','0')!=='1')throw new DomainException('KMS signer is disabled.');
  if(!in_array(get_setting('treasury_signing_mode','legacy'),['kms_test','kms_production'],true))throw new DomainException('KMS signer mode is inactive.');
  require_passkey_production_ready();
  throw new DomainException('KMS signing cannot run until the external signer role, key, CloudTrail verification, and explicit production activation are complete.');
 }
}

function selected_signing_provider(PDO $pdo): SigningProvider {
 $mode=get_setting('treasury_signing_mode','legacy');
 if($mode==='legacy'){if(get_setting('legacy_signing_enabled','1')!=='1')throw new DomainException('Legacy signing is disabled.');$wallet=configured_treasury($pdo,true);if(!$wallet)throw new DomainException('Legacy treasury is unavailable.');return new LegacyEncryptedKeySigningProvider($pdo,$wallet);}
 $s=$pdo->prepare("SELECT * FROM treasury_signing_providers WHERE provider_type='aws_kms' AND environment=? LIMIT 1");$s->execute([APP_ENV]);$provider=$s->fetch(PDO::FETCH_ASSOC);if(!$provider)throw new DomainException('KMS provider is not configured.');return new AwsKmsSigningProvider($provider);
}

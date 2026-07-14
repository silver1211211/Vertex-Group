<?php
function production_hostname_is_allowed(string $host): bool {
    $host=strtolower(rtrim($host,'.'));
    if($host===''||$host==='localhost'||$host==='vertex-group.test'||filter_var($host,FILTER_VALIDATE_IP))return false;
    if(str_ends_with($host,'.trycloudflare.com'))return false;
    return str_contains($host,'.');
}
function production_security_readiness(): array {
    $app=parse_url(APP_URL);$origin=parse_url(WEBAUTHN_ORIGIN);$host=strtolower((string)($app['host']??''));
    $checks=[
      'production_environment'=>APP_ENV==='production',
      'https_app_url'=>($app['scheme']??'')==='https',
      'permanent_domain'=>production_hostname_is_allowed($host),
      'rp_id_matches_domain'=>WEBAUTHN_RP_ID!==''&&hash_equals($host,WEBAUTHN_RP_ID),
      'origin_matches_app'=>WEBAUTHN_ORIGIN!==''&&hash_equals(APP_URL,WEBAUTHN_ORIGIN)&&($origin['scheme']??'')==='https',
      'rp_name_configured'=>WEBAUTHN_RP_NAME!=='',
    ];
    return ['ready'=>!in_array(false,$checks,true),'checks'=>$checks,'host'=>$host];
}
function require_passkey_production_ready(): void {
    $r=production_security_readiness();
    $method=ADMIN_LOGIN_METHOD;
    if(!in_array($method,['password','passkey_optional','passkey_only'],true))throw new DomainException('Admin login method is invalid.');
    if(!$r['ready']||get_setting('passkeys_enabled','0')!=='1')throw new DomainException('Passkeys are unavailable until the final HTTPS production domain is verified and explicitly enabled.');
}
function kms_configuration_readiness(): array {
    $mode=get_setting('treasury_signing_mode','legacy');$checks=['supported_mode'=>in_array($mode,['legacy','kms_test','kms_production'],true),'region_configured'=>AWS_REGION!=='','key_configured'=>AWS_KMS_KEY_ID!=='','signer_enabled'=>get_setting('kms_signer_enabled','0')==='1','external_audit_verified'=>get_setting('kms_external_audit_status','unverified')==='verified'];
    return ['ready'=>!in_array(false,$checks,true),'mode'=>$mode,'checks'=>$checks];
}

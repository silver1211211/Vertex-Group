<?php
require_once __DIR__.'/../../config.php';require_admin();require_method('GET');header('Content-Type: application/json');global $pdo;
$wallet=configured_treasury($pdo);if(!$wallet)json_error('Treasury wallet is not configured.',404);
$chains=[];
foreach([bsc_config()['chain_id'],1,137] as $chainId){
 $cfg=evm_config_for_chain($chainId);$item=['chain_id'=>$chainId,'network'=>$cfg['key'],'label'=>$cfg['label'],'native_symbol'=>$cfg['native'],'native_balance'=>null,'native_status'=>'unavailable','usdt_balance'=>null,'usdt_status'=>'not_configured','gas_ready'=>false,'block_number'=>null,'explorer'=>$cfg['explorer'],'error'=>null];
 if($cfg['rpc_url']===''){$item['error']='RPC not configured';$chains[]=$item;continue;}
 try{$native=blockchain_cli(['operation'=>'status','address'=>$wallet['public_address']],25,$cfg);$item['native_balance']=$native['bnbBalance'];$item['native_status']='available';$item['block_number']=$native['blockNumber'];$minimum=(float)get_setting($chainId===1?'ethereum_min_gas_eth':($chainId===137?'polygon_min_gas_pol':'bsc_min_gas_bnb'),'0.005');$item['gas_ready']=(float)$item['native_balance']>=$minimum;}catch(Throwable $e){$item['error']=$e instanceof BlockchainWorkerException?$e->safeCode:'Balance unavailable';app_log('Treasury chain '.$chainId.' native balance unavailable','WARNING');}
 $s=$pdo->prepare("SELECT contract_address FROM blockchain_assets WHERE symbol='USDT' AND chain_id=? AND enabled=1 LIMIT 1");$s->execute([$chainId]);$token=$s->fetchColumn()?:null;
 if($token){try{$result=blockchain_cli(['operation'=>'status','address'=>$wallet['public_address'],'tokenAddress'=>$token],25,$cfg);$item['usdt_balance']=$result['token']['balance']??null;$item['usdt_status']=$item['usdt_balance']===null?'unavailable':'available';}catch(Throwable $e){$item['usdt_status']='unavailable';app_log('Treasury chain '.$chainId.' USDT balance unavailable','WARNING');}}
 $chains[]=$item;
}
json_success(['address'=>$wallet['public_address'],'wallet_enabled'=>(bool)$wallet['enabled'],'chains'=>$chains,'refreshed_at'=>gmdate('c')]);

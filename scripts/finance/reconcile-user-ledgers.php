<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__,2).'/config.php';global $pdo;
$userId=null;foreach($argv as $arg){if(str_starts_with($arg,'--user='))$userId=(int)substr($arg,7);}
$ref=bin2hex(random_bytes(16));$report=[];$mismatches=0;
$sql='SELECT u.id,u.balance,u.total_deposited,a.* FROM users u JOIN user_financial_accounts a ON a.user_id=u.id'.($userId?' WHERE u.id=?':'').' ORDER BY u.id';
$s=$pdo->prepare($sql);$s->execute($userId?[$userId]:[]);$accounts=$s->fetchAll(PDO::FETCH_ASSOC);
foreach($accounts as $a){
 $sum=$pdo->prepare("SELECT account_bucket,COALESCE(SUM(CASE WHEN direction='credit' THEN amount ELSE -amount END),0) calculated FROM user_ledger_entries WHERE user_id=? AND status='posted' AND account_bucket<>'memorandum' GROUP BY account_bucket");$sum->execute([$a['id']]);
 $derived=array_fill_keys(['deposit','available','reserved_withdrawal','reserved_investment'],'0.000000000000000000');foreach($sum as $row)$derived[$row['account_bucket']]=money_normalize($row['calculated']);
 $checks=['deposit'=>money_normalize($a['deposit_balance']),'available'=>money_normalize($a['available_balance']),'reserved_withdrawal'=>money_normalize($a['reserved_withdrawal_balance']),'reserved_investment'=>money_normalize($a['reserved_investment_balance'])];$issues=[];
 foreach($checks as $bucket=>$cached)if(money_cmp($cached,$derived[$bucket])!==0)$issues[]="$bucket ledger=$derived[$bucket] cached=$cached";
 if(money_cmp((string)$a['balance'],$checks['available'])!==0)$issues[]="legacy users.balance={$a['balance']} cached_available={$checks['available']}";
 if(money_cmp((string)$a['total_deposited'],$checks['deposit'])!==0)$issues[]="legacy users.total_deposited={$a['total_deposited']} cached_deposit={$checks['deposit']}";
 if($issues){$mismatches++;ledger_alert($pdo,(int)$a['id'],'ledger_reconciliation_mismatch','critical',$ref,['issues'=>$issues]);}
 $report[]=['user_id'=>(int)$a['id'],'matched'=>!$issues,'issues'=>$issues];echo 'User '.$a['id'].': '.($issues?'MISMATCH '.implode('; ',$issues):'MATCH').PHP_EOL;
}
$pdo->prepare("INSERT INTO ledger_reconciliation_runs(run_reference,requested_user_id,users_checked,mismatches_found,status,report_json,operator_reference,started_at,completed_at) VALUES(?,?,?,?,?,?,?,NOW(),NOW())")->execute([$ref,$userId,count($accounts),$mismatches,$mismatches?'mismatch':'matched',json_encode($report,JSON_UNESCAPED_SLASHES),get_current_user()]);
echo 'Checked '.count($accounts)." user(s); mismatches: $mismatches; run: $ref".PHP_EOL;exit($mismatches?2:0);

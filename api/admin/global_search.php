<?php
require_once __DIR__ . '/../../config.php';
require_admin();
header('Content-Type: application/json; charset=utf-8');

$query = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($query) < 2) json_success(['results' => []]);
$like = '%' . $query . '%';
$results = [];

function admin_search_add(array &$results, string $group, string $label, string $meta, string $url, string $icon): void {
    $results[] = compact('group', 'label', 'meta', 'url', 'icon');
}

try {
    $stmt = $pdo->prepare("SELECT id,username,email,svip_level,account_status FROM users WHERE is_admin=0 AND (username LIKE ? OR email LIKE ? OR CAST(id AS CHAR)=?) ORDER BY id DESC LIMIT 6");
    $stmt->execute([$like,$like,$query]);
    foreach ($stmt as $row) admin_search_add($results,'Users',$row['username'],'#'.$row['id'].' · '.$row['email'].' · VIP '.$row['svip_level'],'users.php?s='.rawurlencode($row['email']),'fa-user');
} catch (Throwable $e) {}

try {
    $stmt = $pdo->prepare("SELECT d.id,d.amount,d.currency,d.network,d.status,u.username FROM pending_deposits d JOIN users u ON u.id=d.user_id WHERE u.username LIKE ? OR u.email LIKE ? OR d.tx_hash LIKE ? OR CAST(d.id AS CHAR)=? ORDER BY d.id DESC LIMIT 5");
    $stmt->execute([$like,$like,$like,$query]);
    foreach ($stmt as $row) admin_search_add($results,'Deposits','Deposit #'.$row['id'],$row['username'].' · '.$row['amount'].' '.$row['currency'].' · '.$row['status'],'deposits.php?detail='.$row['id'],'fa-arrow-down-to-line');
} catch (Throwable $e) {}

try {
    $stmt = $pdo->prepare("SELECT w.id,w.amount,w.currency,w.network,w.status,u.username FROM withdrawals w JOIN users u ON u.id=w.user_id WHERE u.username LIKE ? OR u.email LIKE ? OR w.transaction_hash LIKE ? OR w.destination_address LIKE ? OR CAST(w.id AS CHAR)=? ORDER BY w.id DESC LIMIT 5");
    $stmt->execute([$like,$like,$like,$like,$query]);
    foreach ($stmt as $row) admin_search_add($results,'Withdrawals','Withdrawal #'.$row['id'],$row['username'].' · '.$row['amount'].' '.$row['currency'].' · '.$row['status'],'withdrawals.php?q='.rawurlencode($row['username']),'fa-arrow-up-from-line');
} catch (Throwable $e) {}

try {
    $stmt = $pdo->prepare("SELECT id,svip_level,display_name,status FROM svip_tiers WHERE display_name LIKE ? OR CAST(svip_level AS CHAR)=? ORDER BY svip_level LIMIT 5");
    $stmt->execute([$like,$query]);
    foreach ($stmt as $row) admin_search_add($results,'VIP','VIP '.$row['svip_level'],$row['display_name'].' · '.$row['status'],'svip_tiers.php','fa-crown');
} catch (Throwable $e) {}

try {
    $stmt = $pdo->prepare("SELECT id,title,msg_type,created_at FROM user_messages WHERE title LIKE ? OR content LIKE ? ORDER BY id DESC LIMIT 5");
    $stmt->execute([$like,$like]);
    foreach ($stmt as $row) admin_search_add($results,'Messages',$row['title'],ucfirst($row['msg_type']).' · '.date('M d, Y',strtotime($row['created_at'])),'messages.php','fa-envelope');
} catch (Throwable $e) {}

try {
    $stmt = $pdo->prepare("SELECT id,title,announcement_type,is_active FROM announcements WHERE title LIKE ? OR content LIKE ? ORDER BY id DESC LIMIT 5");
    $stmt->execute([$like,$like]);
    foreach ($stmt as $row) admin_search_add($results,'Announcements',$row['title'],ucfirst($row['announcement_type']).' · '.($row['is_active']?'Published':'Inactive'),'announcements.php','fa-bullhorn');
} catch (Throwable $e) {}

try {
    $stmt = $pdo->prepare("SELECT id,user_id,entry_reference,entry_type,amount,status FROM user_ledger_entries WHERE entry_reference LIKE ? OR entry_type LIKE ? OR CAST(id AS CHAR)=? ORDER BY id DESC LIMIT 5");
    $stmt->execute([$like,$like,$query]);
    foreach ($stmt as $row) admin_search_add($results,'Ledger',$row['entry_reference'],$row['entry_type'].' · '.$row['amount'].' · '.$row['status'],'user_ledger.php?user_id='.$row['user_id'],'fa-book');
} catch (Throwable $e) {}

try {
    $stmt = $pdo->prepare("SELECT id,alert_type,severity,status,created_at FROM ledger_security_alerts WHERE alert_type LIKE ? OR event_reference LIKE ? ORDER BY id DESC LIMIT 5");
    $stmt->execute([$like,$like]);
    foreach ($stmt as $row) admin_search_add($results,'Security',ucwords(str_replace('_',' ',$row['alert_type'])),ucfirst($row['severity']).' · '.$row['status'].' · '.date('M d, Y',strtotime($row['created_at'])),'security.php','fa-shield-halved');
} catch (Throwable $e) {}

json_success(['results' => array_slice($results,0,30)]);

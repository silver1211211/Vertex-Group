<?php
require_once __DIR__ . '/../../config.php';
require_admin();
global $pdo;
$page_title='Activity Logs';$active_nav='logs';
$type=trim((string)($_GET['type']??''));$query=trim((string)($_GET['q']??''));$from=trim((string)($_GET['from']??''));$to=trim((string)($_GET['to']??''));
$conditions=[];$params=[];
if($type!==''){$conditions[]='al.activity_type=?';$params[]=$type;}
if($query!==''){$conditions[]='(al.description LIKE ? OR al.ip_address LIKE ? OR u.username LIKE ?)';array_push($params,"%$query%","%$query%","%$query%");}
if($from!==''){$conditions[]='al.created_at>=?';$params[]=$from.' 00:00:00';}
if($to!==''){$conditions[]='al.created_at<=?';$params[]=$to.' 23:59:59';}
$where=$conditions?'WHERE '.implode(' AND ',$conditions):'';$page=max(1,(int)($_GET['page']??1));$perPage=75;$offset=($page-1)*$perPage;
$count=$pdo->prepare("SELECT COUNT(*) FROM activity_logs al LEFT JOIN users u ON al.user_id=u.id $where");$count->execute($params);$total=(int)$count->fetchColumn();$totalPages=max(1,(int)ceil($total/$perPage));
$stmt=$pdo->prepare("SELECT al.*,u.username FROM activity_logs al LEFT JOIN users u ON al.user_id=u.id $where ORDER BY al.created_at DESC LIMIT $perPage OFFSET $offset");$stmt->execute($params);$logs=$stmt->fetchAll(PDO::FETCH_ASSOC);
$types=$pdo->query('SELECT DISTINCT activity_type FROM activity_logs ORDER BY activity_type')->fetchAll(PDO::FETCH_COLUMN);
if(($_GET['export']??'')==='csv'){
  header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="vertex-activity-'.date('Ymd-His').'.csv"');$out=fopen('php://output','w');fputcsv($out,['Time','User','Category','Description','IP Address']);foreach($logs as $row)fputcsv($out,[$row['created_at'],$row['username']??'System',$row['activity_type'],$row['description'],$row['ip_address']]);fclose($out);exit;
}
include '_layout.php';
?>
<form method="get" class="card log-filter-grid">
  <div class="form-group"><label class="form-label">Search</label><input class="form-control" type="search" name="q" value="<?php echo htmlspecialchars($query);?>" placeholder="Description, user, or IP"></div>
  <div class="form-group"><label class="form-label">Category</label><select class="form-control" name="type"><option value="">All categories</option><?php foreach($types as $item):?><option value="<?php echo htmlspecialchars($item);?>" <?php echo $type===$item?'selected':'';?>><?php echo htmlspecialchars(ucwords(str_replace('_',' ',$item)));?></option><?php endforeach;?></select></div>
  <div class="form-group"><label class="form-label">From</label><input class="form-control" type="date" name="from" value="<?php echo htmlspecialchars($from);?>"></div>
  <div class="form-group"><label class="form-label">To</label><input class="form-control" type="date" name="to" value="<?php echo htmlspecialchars($to);?>"></div>
  <div class="log-filter-actions"><button class="btn btn-green" type="submit"><i class="fa-solid fa-filter"></i>Apply</button><a class="btn btn-ghost" href="activity_logs.php"><i class="fa-solid fa-rotate-left"></i>Reset</a><a class="btn btn-ghost" href="?<?php echo http_build_query(array_filter(['q'=>$query,'type'=>$type,'from'=>$from,'to'=>$to,'export'=>'csv']));?>"><i class="fa-solid fa-file-export"></i>Export</a></div>
</form>
<div class="card"><div class="card-head"><div class="card-title"><i class="fa-solid fa-clock-rotate-left"></i>Activity log</div><span class="info-pill"><?php echo number_format($total);?> records</span></div><div class="table-wrap"><table><thead><tr><th>Time</th><th>Actor</th><th>Category</th><th>Description</th><th>IP address</th></tr></thead><tbody>
<?php foreach($logs as $row):?><tr><td class="mono" data-sort="<?php echo htmlspecialchars($row['created_at']);?>"><?php echo htmlspecialchars(date('M d, H:i:s',strtotime($row['created_at'])));?></td><td><strong><?php echo htmlspecialchars($row['username']?:'System');?></strong></td><td><span class="badge b-blue"><?php echo htmlspecialchars(ucwords(str_replace('_',' ',$row['activity_type'])));?></span></td><td><?php echo htmlspecialchars($row['description']??'');?></td><td class="mono"><?php echo htmlspecialchars($row['ip_address']??'—');?></td></tr><?php endforeach;?>
<?php if(!$logs):?><tr class="empty-row"><td colspan="5"><i class="fa-solid fa-inbox"></i>No activity matches these filters</td></tr><?php endif;?></tbody></table></div></div>
<?php if($totalPages>1):?><nav class="pagination" aria-label="Activity pages"><?php for($p=max(1,$page-2);$p<=min($totalPages,$page+2);$p++):?><a class="<?php echo $p===$page?'active':'';?>" href="?<?php echo http_build_query(array_filter(['q'=>$query,'type'=>$type,'from'=>$from,'to'=>$to,'page'=>$p]));?>"><?php echo $p;?></a><?php endfor;?></nav><?php endif;?>
<style>.log-filter-grid{display:grid;grid-template-columns:minmax(180px,1.6fr) minmax(150px,1fr) 140px 140px auto;gap:9px;align-items:end}.log-filter-grid .form-group{margin:0}.log-filter-actions{display:flex;gap:5px}@media(max-width:1050px){.log-filter-grid{grid-template-columns:1fr 1fr}.log-filter-actions{grid-column:1/-1}}@media(max-width:600px){.log-filter-grid{grid-template-columns:1fr}.log-filter-actions{grid-column:auto;display:grid;grid-template-columns:1fr 1fr}.log-filter-actions .btn:last-child{grid-column:1/-1}}</style>
<?php include '_layout_end.php';?>

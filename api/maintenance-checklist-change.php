<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/certificate-auth.php';
$user=fleet_cert_require_user();
fleet_cert_require_same_origin_post();
$in=json_decode((string)file_get_contents('php://input'),true);
if(!is_array($in))json_response(['ok'=>false,'message'=>'Invalid checklist request.'],400);
$action=(string)($in['action']??'');
if(in_array($action,['request_add','request_disable'],true))fleet_cert_require_permission($user,'maintenance.inspect');
elseif($action==='decide')fleet_cert_require_permission($user,'operations.approve');
else json_response(['ok'=>false,'message'=>'Choose a valid checklist action.'],400);
$db=fleet_db();$actor=(int)$user['id'];
function maintenance_checklist_key(PDO $db,string $label): string {
    $base=strtolower($label);
    if(function_exists('iconv')){$converted=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$base);if($converted!==false)$base=$converted;}
    $base=trim((string)preg_replace('/[^a-z0-9]+/','_',$base),'_');
    if($base==='')$base='inspection_item';
    $base=substr($base,0,52);
    do{$key=$base.'_'.bin2hex(random_bytes(3));$q=$db->prepare('SELECT COUNT(*) FROM maintenance_checklist_items WHERE item_key=?');$q->execute([$key]);$exists=(int)$q->fetchColumn()>0;}while($exists);
    return $key;
}
try{
 $db->beginTransaction();
 if($action==='request_add'){
  $label=trim((string)($in['label']??''));$scope=(string)($in['applies_to']??'ALL');$critical=!empty($in['is_critical'])?1:0;
  if($label===''||mb_strlen($label)>120)throw new InvalidArgumentException('Enter a checklist item name up to 120 characters.');
  if(!in_array($scope,['ALL','HORSE','TRAILER'],true))throw new InvalidArgumentException('Choose which vehicle types the item applies to.');
  $q=$db->prepare('SELECT COUNT(*) FROM maintenance_checklist_items WHERE LOWER(label)=LOWER(?) AND is_active=1');$q->execute([$label]);if((int)$q->fetchColumn())throw new InvalidArgumentException('An active checklist item already uses that name.');
  $q=$db->prepare("SELECT COUNT(*) FROM maintenance_checklist_change_requests WHERE LOWER(proposed_label)=LOWER(?) AND request_action='ADD' AND request_status='PENDING'");$q->execute([$label]);if((int)$q->fetchColumn())throw new InvalidArgumentException('A request for this checklist item is already awaiting approval.');
  $key=maintenance_checklist_key($db,$label);
  $q=$db->prepare("INSERT INTO maintenance_checklist_change_requests(item_key,request_action,proposed_label,applies_to,is_critical,requested_by) VALUES(?,'ADD',?,?,?,?)");$q->execute([$key,$label,$scope,$critical,$actor]);$id=(int)$db->lastInsertId();
  fleet_cert_log($db,$actor,'REQUEST','MAINTENANCE_CHECKLIST',$id,'Requested checklist item addition: '.$label);
  $db->commit();json_response(['ok'=>true,'message'=>'Checklist addition sent for approval. It will appear after approval.']);
 }
 if($action==='request_disable'){
  $itemId=(int)($in['item_id']??0);$q=$db->prepare('SELECT id,item_key,label,applies_to,is_critical FROM maintenance_checklist_items WHERE id=? AND is_active=1 FOR UPDATE');$q->execute([$itemId]);$item=$q->fetch();if(!$item)throw new InvalidArgumentException('That checklist item is no longer active.');
  $q=$db->prepare("SELECT COUNT(*) FROM maintenance_checklist_change_requests WHERE item_id=? AND request_action='DISABLE' AND request_status='PENDING'");$q->execute([$itemId]);if((int)$q->fetchColumn())throw new InvalidArgumentException('A disable request for this checklist item is already awaiting approval.');
  $q=$db->prepare("INSERT INTO maintenance_checklist_change_requests(item_id,item_key,request_action,proposed_label,applies_to,is_critical,requested_by) VALUES(?,?,'DISABLE',?,?,?,?)");$q->execute([$itemId,$item['item_key'],$item['label'],$item['applies_to'],$item['is_critical'],$actor]);$id=(int)$db->lastInsertId();
  fleet_cert_log($db,$actor,'REQUEST','MAINTENANCE_CHECKLIST',$id,'Requested checklist item disable: '.$item['label']);
  $db->commit();json_response(['ok'=>true,'message'=>'Checklist disable request sent for approval. The item remains active until approved.']);
 }
 if($action==='decide'){
  $requestId=(int)($in['request_id']??0);$decision=(string)($in['decision']??'');$note=trim((string)($in['note']??''));
  if(!in_array($decision,['APPROVED','DECLINED'],true))throw new InvalidArgumentException('Choose approve or decline.');
  if(mb_strlen($note)>500)throw new InvalidArgumentException('The decision note is too long.');
  $q=$db->prepare("SELECT * FROM maintenance_checklist_change_requests WHERE id=? AND request_status='PENDING' FOR UPDATE");$q->execute([$requestId]);$request=$q->fetch();if(!$request)throw new InvalidArgumentException('This checklist request has already been reviewed.');
  if((int)$request['requested_by']===$actor)throw new InvalidArgumentException('You cannot approve your own checklist request.');
  if($decision==='APPROVED'){
   if($request['request_action']==='ADD'){$max=(int)$db->query('SELECT COALESCE(MAX(sort_order),0) FROM maintenance_checklist_items')->fetchColumn();$q=$db->prepare('INSERT INTO maintenance_checklist_items(item_key,label,applies_to,is_critical,is_active,sort_order,created_by) VALUES(?,?,?,?,1,?,?)');$q->execute([$request['item_key'],$request['proposed_label'],$request['applies_to'],$request['is_critical'],$max+10,$request['requested_by']]);}
   else{$q=$db->prepare('UPDATE maintenance_checklist_items SET is_active=0 WHERE id=? AND is_active=1');$q->execute([(int)$request['item_id']]);if($q->rowCount()!==1)throw new InvalidArgumentException('This checklist item was already disabled.');}
  }
  $q=$db->prepare('UPDATE maintenance_checklist_change_requests SET request_status=?,decided_by=?,decided_at=NOW(),decision_note=? WHERE id=? AND request_status=\'PENDING\'');$q->execute([$decision,$actor,$note?:null,$requestId]);
  fleet_cert_log($db,$actor,$decision==='APPROVED'?'APPROVE':'DECLINE','MAINTENANCE_CHECKLIST',(int)$requestId,($decision==='APPROVED'?'Approved':'Declined').' checklist '.$request['request_action'].' request: '.$request['proposed_label']);
  $db->commit();json_response(['ok'=>true,'message'=>$decision==='APPROVED'?'Checklist request approved.':'Checklist request declined.']);
 }
 throw new InvalidArgumentException('Choose a valid checklist action.');
}catch(InvalidArgumentException $e){if($db->inTransaction())$db->rollBack();json_response(['ok'=>false,'message'=>$e->getMessage()],400);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Maintenance checklist request: '.$e->getMessage());json_response(['ok'=>false,'message'=>'The checklist change could not be saved. No change was applied.'],500);}

<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/certificate-auth.php';
require_once __DIR__.'/../includes/asset-pending-operations.php';
$user=fleet_cert_require_user();fleet_cert_require_permission($user,'page.maintenance');
$db=fleet_db();
try{
 $assets=$db->query("SELECT a.id,a.primary_identifier,t.type_code,t.type_name FROM assets a JOIN asset_types t ON t.id=a.asset_type_id WHERE a.is_active=1 ORDER BY t.type_name,a.primary_identifier")->fetchAll();
 $pendingAssets=fleet_pending_asset_operations($db);foreach($assets as &$assetRow)$assetRow['pending_operation']=$pendingAssets[(int)$assetRow['id']]??null;unset($assetRow);
 $inspections=$db->query('SELECT vi.id,vi.asset_id,a.primary_identifier,vi.checked_at,vi.odometer,vi.result,vi.checklist_json,vi.critical_defects,vi.notes,u.full_name checked_by FROM vehicle_inspections vi JOIN assets a ON a.id=vi.asset_id JOIN users u ON u.id=vi.checked_by ORDER BY vi.id DESC LIMIT 250')->fetchAll();
 foreach($inspections as &$r)$r['checklist']=json_decode((string)$r['checklist_json'],true)?:[];unset($r);
 $logs=$db->query('SELECT ml.id,ml.asset_id,a.primary_identifier,ml.inspection_id,ml.reported_at,ml.defect_summary,ml.severity,ml.corrective_action,ml.resolved_at,ml.cost,ml.currency,u.full_name reported_by FROM maintenance_logs ml JOIN assets a ON a.id=ml.asset_id JOIN users u ON u.id=ml.reported_by ORDER BY ml.id DESC LIMIT 250')->fetchAll();
 $trips=$db->query("SELECT id,trip_number,status FROM fleet_trips WHERE status IN ('PENDING','APPROVED','IN_PROGRESS') ORDER BY scheduled_departure DESC LIMIT 100")->fetchAll();
 $workOrders=$db->query("SELECT id,work_order_number,asset_id,status FROM maintenance_work_orders WHERE status IN ('OPEN','IN_PROGRESS','REPAIR_COMPLETE') ORDER BY reported_at DESC")->fetchAll();
 $checklistItems=$db->query('SELECT id,item_key,label,applies_to,is_critical,sort_order FROM maintenance_checklist_items WHERE is_active=1 ORDER BY sort_order,label')->fetchAll();
 $checklistRequests=$db->query("SELECT r.id,r.item_id,r.item_key,r.request_action,r.proposed_label,r.applies_to,r.is_critical,r.request_status,r.requested_by,r.requested_at,u.full_name requester_name FROM maintenance_checklist_change_requests r JOIN users u ON u.id=r.requested_by WHERE r.request_status='PENDING' ORDER BY r.requested_at,r.id")->fetchAll();
 json_response(['ok'=>true,'assets'=>$assets,'inspections'=>$inspections,'maintenance_logs'=>$logs,'trips'=>$trips,'work_orders'=>$workOrders,'checklist_items'=>$checklistItems,'checklist_requests'=>$checklistRequests,'can_inspect'=>fleet_cert_user_can($user,'maintenance.inspect'),'can_resolve_defects'=>fleet_cert_user_can($user,'maintenance.resolve_defects'),'can_approve_checklist'=>fleet_cert_user_can($user,'operations.approve'),'current_user_id'=>(int)$user['id']]);
}catch(Throwable $e){error_log('Maintenance data: '.$e->getMessage());json_response(['ok'=>false,'message'=>'Maintenance records could not be loaded.'],500);}

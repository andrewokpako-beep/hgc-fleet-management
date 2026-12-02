<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/certificate-auth.php';
$user=fleet_cert_require_user();fleet_cert_require_permission($user,'page.vehicle-checklists');$db=fleet_db();
try{
 $items=$db->query('SELECT id,item_key,label,applies_to,is_critical,sort_order FROM maintenance_checklist_items WHERE is_active=1 ORDER BY sort_order,label')->fetchAll();
 $requests=$db->query("SELECT r.id,r.item_id,r.item_key,r.request_action,r.proposed_label,r.applies_to,r.is_critical,r.request_status,r.requested_by,r.requested_at,u.full_name requester_name FROM maintenance_checklist_change_requests r JOIN users u ON u.id=r.requested_by WHERE r.request_status='PENDING' ORDER BY r.requested_at,r.id")->fetchAll();
 json_response(['ok'=>true,'items'=>$items,'requests'=>$requests,'can_manage'=>fleet_cert_user_can($user,'maintenance.inspect'),'can_approve'=>fleet_cert_user_can($user,'operations.approve'),'current_user_id'=>(int)$user['id']]);
}catch(Throwable $e){error_log('Vehicle checklist catalogue: '.$e->getMessage());json_response(['ok'=>false,'message'=>'Vehicle checklist items could not be loaded.'],500);}

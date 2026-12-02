<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/certificate-auth.php';
$user=fleet_cert_require_user();
fleet_cert_require_permission($user,'page.driver-fitness');
$db=fleet_db();
try{
 $drivers=$db->query('SELECT id,full_name,phone FROM drivers WHERE is_active=1 ORDER BY full_name')->fetchAll();
 $trips=$db->query("SELECT id,trip_number,status,driver_id FROM fleet_trips WHERE status IN ('PENDING','APPROVED') ORDER BY scheduled_departure DESC LIMIT 200")->fetchAll();
 $checks=$db->query('SELECT fc.id,fc.trip_id,fc.driver_id,d.full_name driver_name,fc.checked_at,fc.licence_checked,fc.licence_expiry,fc.rested,fc.fit_to_drive,fc.result,fc.notes,COALESCE(NULLIF(u.full_name,\'\'),NULLIF(u.email,\'\'),\'Former user\') checked_by FROM driver_fitness_checks fc JOIN drivers d ON d.id=fc.driver_id JOIN users u ON u.id=fc.checked_by ORDER BY fc.id DESC LIMIT 300')->fetchAll();
 foreach($checks as &$row)$row['reference']='FIT-'.str_pad((string)$row['id'],6,'0',STR_PAD_LEFT);unset($row);
 json_response(['ok'=>true,'drivers'=>$drivers,'trips'=>$trips,'checks'=>$checks,'can_inspect'=>fleet_cert_user_can($user,'driver_fitness.inspect')]);
}catch(Throwable $e){error_log('Driver fitness data: '.$e->getMessage());json_response(['ok'=>false,'message'=>'Driver fitness data could not be loaded.'],500);}

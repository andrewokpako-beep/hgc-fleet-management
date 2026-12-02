<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/certificate-auth.php';
$user=fleet_cert_require_user();fleet_cert_require_same_origin_post();fleet_cert_require_permission($user,'driver_fitness.inspect');
$in=json_decode((string)file_get_contents('php://input'),true);if(!is_array($in))json_response(['ok'=>false,'message'=>'Invalid driver fitness check.'],400);
$db=fleet_db();$actor=(int)$user['id'];
try{
 $driverId=(int)($in['driver_id']??0);$tripId=(int)($in['trip_id']??0);$expiry=trim((string)($in['licence_expiry']??''));$licence=!empty($in['licence_checked'])?1:0;$rested=!empty($in['rested'])?1:0;$fit=!empty($in['fit_to_drive'])?1:0;$notes=trim((string)($in['notes']??''));
 if($driverId<1)throw new InvalidArgumentException('Choose a driver for this fitness check.');
 if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$expiry)||!checkdate((int)substr($expiry,5,2),(int)substr($expiry,8,2),(int)substr($expiry,0,4)))throw new InvalidArgumentException('Enter a valid driver licence expiry date.');
 if(!$licence||!$rested||!$fit)throw new InvalidArgumentException('Confirm licence verification, adequate rest, and fit-to-drive declaration before saving.');
 if(mb_strlen($notes)>1000)throw new InvalidArgumentException('Operational notes are too long.');
 $db->beginTransaction();$q=$db->prepare('SELECT id FROM drivers WHERE id=? AND is_active=1 FOR UPDATE');$q->execute([$driverId]);if(!$q->fetchColumn())throw new InvalidArgumentException('Choose an active driver.');
 $q=$db->prepare('SELECT id FROM asset_driver_assignments WHERE driver_id=? AND assigned_to IS NULL LIMIT 1');$q->execute([$driverId]);if(!$q->fetchColumn())throw new InvalidArgumentException('The driver must have a current approved asset assignment before a fitness check.');
 if($tripId){$q=$db->prepare("SELECT id FROM fleet_trips WHERE id=? AND driver_id=? AND status IN ('PENDING','APPROVED') FOR UPDATE");$q->execute([$tripId,$driverId]);if(!$q->fetchColumn())throw new InvalidArgumentException('Select a pending or approved trip assigned to this driver.');}
 $result=$expiry>=date('Y-m-d')?'PASS':'FAIL';$q=$db->prepare('INSERT INTO driver_fitness_checks(trip_id,driver_id,checked_by,licence_checked,licence_expiry,rested,fit_to_drive,result,notes) VALUES(?,?,?,?,?,?,?,?,?)');$q->execute([$tripId?:null,$driverId,$actor,$licence,$expiry,$rested,$fit,$result,$notes?:null]);$id=(int)$db->lastInsertId();
 fleet_cert_log($db,$actor,'CREATE','DRIVER_FITNESS_CHECK',$id,'Recorded '.$result.' driver fitness check for driver '.$driverId.'.');$db->commit();
 json_response(['ok'=>true,'message'=>'Driver fitness check saved as '.$result.'. Reference: FIT-'.str_pad((string)$id,6,'0',STR_PAD_LEFT),'reference'=>'FIT-'.str_pad((string)$id,6,'0',STR_PAD_LEFT),'result'=>$result]);
}catch(InvalidArgumentException $e){if($db->inTransaction())$db->rollBack();json_response(['ok'=>false,'message'=>$e->getMessage()],400);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Driver fitness update: '.$e->getMessage());json_response(['ok'=>false,'message'=>'Driver fitness check could not be saved. No changes were applied.'],500);}

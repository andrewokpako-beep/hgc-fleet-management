<?php
/** Correct the import-time assumption that every Nakonde sheet row belonged to the Nakonde yard. */
if(PHP_SAPI!=='cli'){http_response_code(403);exit("CLI only.\n");}
require_once __DIR__.'/connection.php';require_once __DIR__.'/../includes/bootstrap.php';
$apply=in_array('--apply',$argv,true);$db=fleet_db();$service=getGoogleSheetsService();
$sheetId=SHEET_CONSOLIDATED_ID;$tabs=[
 'Nakonde_Tankers_unregistered'=>['park'=>3,'asset_cols'=>[0,1]],
 'Nakonde_Flatbed_unregistered'=>['park'=>4,'asset_cols'=>[0,1,2,3]],
];
$norm=static fn(string $v):string=>strtoupper((string)preg_replace('/[^A-Z0-9]/','',trim($v)));
$assets=[];foreach($db->query('SELECT id,primary_identifier,current_yard_id,created_at FROM assets')->fetchAll() as $a)$assets[$norm((string)$a['primary_identifier'])]=$a;
$yards=[];foreach($db->query('SELECT id,yard_name FROM yards WHERE is_active=1')->fetchAll() as $y)$yards[mb_strtolower(trim((string)$y['yard_name']))]=(int)$y['id'];
$roster=[];$rejected=[];$parkCounts=[];
foreach($tabs as $tab=>$spec){$rows=$service->spreadsheets_values->get($sheetId,"'".$tab."'!A:K",['valueRenderOption'=>'UNFORMATTED_VALUE'])->getValues()??[];foreach(array_slice($rows,1) as $offset=>$row){$rowNo=$offset+2;$park=trim((string)($row[$spec['park']]??''));if($park!=='')$parkCounts[$park]=($parkCounts[$park]??0)+1;foreach($spec['asset_cols'] as $col){$raw=trim((string)($row[$col]??''));$key=$norm($raw);if($key==='')continue;if(strlen($key)<6){$rejected[]=['value'=>$raw,'tab'=>$tab,'row'=>$rowNo,'column'=>$col+1];continue;}if($park===''){$rejected[]=['value'=>$raw,'tab'=>$tab,'row'=>$rowNo,'column'=>$col+1,'reason'=>'Missing TruckPark Name'];continue;}$roster[$key]['parks'][$park]=true;$roster[$key]['provenance'][]=$tab.' row '.$rowNo.' col '.chr(65+$col);}}}
$historyStmt=$db->prepare("SELECT old_value FROM asset_change_history WHERE asset_id=? AND field_name='current_yard_id' AND change_origin='INITIAL_IMPORT' AND changed_at='2026-11-23 21:24:37' AND JSON_UNQUOTE(new_value)='3' ORDER BY id DESC LIMIT 1");
$plan=[];$conflicts=[];$notFound=[];$sourceOnlyParkCounts=[];
foreach($roster as $key=>$r){$parks=array_keys($r['parks']);if(count($parks)!==1){$conflicts[]=['identifier'=>$key,'parks'=>$parks];continue;}if(!isset($assets[$key])){$notFound[]=$key;continue;}$a=$assets[$key];$park=$parks[0];$current=$a['current_yard_id']===null?null:(int)$a['current_yard_id'];$target=$current;$matchedYard=$yards[mb_strtolower($park)]??null;
 if($matchedYard!==null)$target=$matchedYard;
 elseif($current===3){$historyStmt->execute([(int)$a['id']]);$old=$historyStmt->fetchColumn();if($old!==false){$target=json_decode((string)$old,true);if($target!==null)$target=(int)$target;}elseif((string)$a['created_at']>='2026-11-23 21:24:37')$target=null;}
 if($matchedYard===null)$sourceOnlyParkCounts[$park]=($sourceOnlyParkCounts[$park]??0)+1;
 $plan[]=['asset_id'=>(int)$a['id'],'identifier'=>(string)$a['primary_identifier'],'park'=>$park,'current_yard_id'=>$current,'target_yard_id'=>$target,'provenance'=>array_values(array_unique($r['provenance']))];
}
$wouldChange=count(array_filter($plan,static fn($r)=>$r['current_yard_id']!==$r['target_yard_id']));
$summary=['mode'=>$apply?'APPLY':'DRY_RUN','source_write_performed'=>false,'source_workbook'=>'Consolidated Trucks','source_read_scope'=>'SPREADSHEETS_READONLY','source_rows_by_TruckPark_Name'=>$parkCounts,'unique_full_identifiers'=>count($roster),'matched_assets'=>count($plan),'assets_to_correct_or_map'=>$wouldChange,'TruckPark_names_not_in_yard_catalog'=>$sourceOnlyParkCounts,'short_or_unusable_values'=>count($rejected),'unmatched_assets'=>count($notFound),'park_conflicts'=>count($conflicts),'certificate_count_before'=>(int)$db->query('SELECT COUNT(*) FROM certificate_submissions')->fetchColumn()];
echo json_encode($summary,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
if(!$apply){echo "Dry run only. No database or Sheet changes made.\n";exit(($conflicts||$notFound)?2:0);}
if($conflicts||$notFound)throw new RuntimeException('Location correction has conflicts or unmatched identifiers; no changes made.');
$db->beginTransaction();try{
 $updateAsset=$db->prepare('UPDATE assets SET current_yard_id=?,updated_at=NOW() WHERE id=?');
 $updatePrimary=$db->prepare('UPDATE asset_identifiers SET source_note=? WHERE asset_id=? AND is_primary=1');
 $findOpen=$db->prepare('SELECT id,yard_id,valid_from,notes FROM asset_yard_history WHERE asset_id=? AND valid_to IS NULL ORDER BY valid_from DESC,id DESC LIMIT 1 FOR UPDATE');
 $closeHistory=$db->prepare('UPDATE asset_yard_history SET valid_to=GREATEST(NOW(),valid_from),notes=CONCAT(COALESCE(notes,\'\'),\' [closed after TruckPark source-location correction]\') WHERE id=?');
 $reopenHistory=$db->prepare("UPDATE asset_yard_history SET valid_to=NULL WHERE asset_id=? AND yard_id=? AND valid_to BETWEEN '2026-11-23 21:24:37' AND '2026-11-23 21:30:00' ORDER BY valid_to DESC,id DESC LIMIT 1");
 $insertYard=$db->prepare('INSERT INTO asset_yard_history(asset_id,yard_id,valid_from,valid_to,notes) VALUES(?,?,NOW(),NULL,?)');
 $audit=$db->prepare("INSERT INTO asset_change_history(asset_id,field_name,old_value,new_value,change_origin,changed_at,changed_by) VALUES(?,'source_yard_mapping',?,?,'SYSTEM_CORRECTION',NOW(),NULL)");
 $applied=0;$mapped=0;$leftUnassigned=0;
 foreach($plan as $item){$id=$item['asset_id'];$current=$item['current_yard_id'];$target=$item['target_yard_id'];$park=$item['park'];$note='TruckPark Name: '.$park.'; source: '.implode('; ',$item['provenance']);
   $q=$db->prepare('SELECT source_note FROM asset_identifiers WHERE asset_id=? AND is_primary=1 LIMIT 1');$q->execute([$id]);$oldNote=(string)($q->fetchColumn()?:'');$newNote=mb_substr(trim($oldNote.($oldNote!==''?'; ':'').$note),0,255);$updatePrimary->execute([$newNote,$id]);
   if($current===$target)continue;
   $findOpen->execute([$id]);$open=$findOpen->fetch();if($open)$closeHistory->execute([(int)$open['id']]);
   if($current===3&&$target!==3){$reopenHistory->execute([$id,$target]);}
   if($target!==null&&$target!==$current){$q=$db->prepare('SELECT yard_name FROM yards WHERE id=?');$q->execute([$target]);$yardName=(string)$q->fetchColumn();$insertYard->execute([$id,$target,'Mapped source TruckPark Name '.$park.' to existing FleetDesk yard '.$yardName.'. '.$note]);$mapped++;}else{$leftUnassigned++;}
   $updateAsset->execute([$target,$id]);$audit->execute([$id,json_encode(['yard_id'=>$current,'yard_name'=>$current===null?null:($current===3?'Nakonde':$current)],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),json_encode(['yard_id'=>$target,'truckpark_name'=>$park,'source_provenance'=>$item['provenance']],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);$applied++;
 }
 $db->commit();$summary['assets_corrected']=$applied;$summary['assets_mapped_to_existing_yard']=$mapped;$summary['assets_left_unassigned_pending_yard_setup']=$leftUnassigned;$summary['certificate_count_after']=(int)$db->query('SELECT COUNT(*) FROM certificate_submissions')->fetchColumn();$dir=dirname(__DIR__).'/reports/reconciliation';$path=$dir.'/nakonde_truckpark_location_correction_'.date('Ymd_His').'.json';file_put_contents($path,json_encode($summary,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));echo "Correction applied. Report: {$path}\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}

<?php
/**
 * Reconcile the FleetDesk asset register against the current, read-only fleet
 * spreadsheets. Keeps existing asset IDs and all dependent history intact.
 *
 * Dry run (default): php google/import-live-fleet-roster.php
 * Apply after a verified database backup:
 *   php google/import-live-fleet-roster.php --apply
 *
 * This command never writes to Google Sheets. It aborts if outbound Sheet sync
 * is enabled, if source identity conflicts cannot be safely resolved, or if
 * certificate counts change during the import.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/../includes/bootstrap.php';

$apply = in_array('--apply', $argv, true);
$db = fleet_db();
$syncEnabled = $db->query("SELECT setting_value FROM system_settings WHERE setting_key='fleet_sheet_sync_enabled'")->fetchColumn();
if (filter_var((string)$syncEnabled, FILTER_VALIDATE_BOOLEAN)) {
    fwrite(STDERR, "Outbound Sheet sync is enabled. Disable it before importing this read-only source snapshot. No changes made.\n");
    exit(1);
}

$sources = [
    'CONSOLIDATED_TRUCKS' => [
        'id' => SHEET_CONSOLIDATED_ID,
        'title' => 'Consolidated Trucks',
        'yard' => 'Ngwerere_Tankers_status',
    ],
    'NGWERERE_21MILES' => [
        'id' => SHEET_NGWERERE_21MILES_ID,
        'title' => 'Ngwerere_21Miles_Trucks',
        'yard' => 'Registered_21Miles',
    ],
];

function liveNorm(string $value): string
{
    return strtoupper((string)preg_replace('/[^A-Z0-9]/', '', $value));
}

function liveClean(string $value): string
{
    return trim((string)preg_replace('/[.\s]+$/u', '', trim($value)));
}

function liveCell(array $row, int $index): string
{
    return trim((string)($row[$index] ?? ''));
}

function liveReadTab(Google\Service\Sheets $service, string $spreadsheetId, string $title): array
{
    $range = "'" . str_replace("'", "''", $title) . "'!A:K";
    return $service->spreadsheets_values->get($spreadsheetId, $range, [
        'valueRenderOption' => 'UNFORMATTED_VALUE',
    ])->getValues() ?? [];
}

function liveCandidate(
    array &$candidates,
    array &$rejected,
    string $raw,
    string $typeCode,
    string $yard,
    string $registration,
    string $make,
    string $sourceStatus,
    string $comment,
    string $provenance,
    string $sourceLocation = ''
): void {
    $raw = liveClean($raw);
    if ($raw === '') return;
    $norm = liveNorm($raw);
    if ($norm === '') { $rejected[] = ['raw'=>$raw,'reason'=>'No alphanumeric identifier','source'=>$provenance]; return; }
    if (strlen($norm) < 6) { $rejected[] = ['raw'=>$raw,'normalized'=>$norm,'reason'=>'Identifier is abbreviated or too short to identify an asset safely','source'=>$provenance]; return; }
    $candidates[] = [
        'raw'=>$raw, 'norm'=>$norm, 'type_code'=>$typeCode, 'yard'=>$yard,
        'registration'=>$registration, 'make'=>trim($make),
        'source_status'=>strtoupper(trim($sourceStatus)), 'comment'=>trim($comment),
        'source_location'=>trim($sourceLocation),
        'provenance'=>$provenance,
    ];
}

try {
    $sheets = getGoogleSheetsService(); // SPREADSHEETS_READONLY scope only
    $actualBooks = [];
    $tabs = [];
    foreach ($sources as $sourceCode => $source) {
        $metadata = $sheets->spreadsheets->get($source['id'], ['fields'=>'spreadsheetId,properties.title,sheets.properties']);
        $actualTitle = (string)$metadata->getProperties()->getTitle();
        if (mb_strtolower($actualTitle) !== mb_strtolower($source['title'])) {
            throw new RuntimeException("Workbook title mismatch for {$sourceCode}: expected {$source['title']}, got {$actualTitle}.");
        }
        $actualBooks[$sourceCode] = ['spreadsheet_id'=>$source['id'],'title'=>$actualTitle];
        foreach ($metadata->getSheets() as $sheet) {
            $p = $sheet->getProperties();
            $tabName = (string)$p->getTitle();
            $tabs[$sourceCode][$tabName] = [
                'gid'=>(string)$p->getSheetId(),
                'rows'=>liveReadTab($sheets, $source['id'], $tabName),
            ];
        }
    }

    $requiredTabs = [
        'CONSOLIDATED_TRUCKS'=>['Ngwerere_Tankers_status','Ngwerere_Flatbeds_Status','21Miles_Tankers_Unregistered','21Miles_Flatbed_Unregistered','Nakonde_Tankers_unregistered','Nakonde_Flatbed_unregistered'],
        'NGWERERE_21MILES'=>['Registered_21Miles','Unregistered_Ngwerere','Unregistered_21Miles','Unregistered_21Miles_NoTrailer'],
    ];
    foreach ($requiredTabs as $sourceCode=>$names) foreach ($names as $name) {
        if (!isset($tabs[$sourceCode][$name])) throw new RuntimeException("Required source tab is missing: {$sourceCode}/{$name}.");
    }

    $candidates = [];
    $rejected = [];
    $pairObservations = [];

    foreach ($tabs['CONSOLIDATED_TRUCKS']['Ngwerere_Tankers_status']['rows'] as $i=>$r) {
        if ($i < 2) continue;
        $rowNo=$i+1; $make=liveCell($r,1); $head=liveCell($r,2); $trailer=liveCell($r,3);
        $state=liveCell($r,5); $comment=liveCell($r,4);
        $prov="CONSOLIDATED_TRUCKS/Ngwerere_Tankers_status row {$rowNo}";
        liveCandidate($candidates,$rejected,$head,'TRUCK_HEAD','Ngwerere','REGISTERED',$make,$state,$comment,$prov.' col C');
        liveCandidate($candidates,$rejected,$trailer,'TANKER_TRAILER','Ngwerere','REGISTERED','',$state,$comment,$prov.' col D');
        if ($head!=='' && $trailer!=='') $pairObservations[]=['head'=>$head,'trailer'=>$trailer,'trailer_type'=>'TANKER_TRAILER','source'=>$prov];
    }
    foreach ($tabs['CONSOLIDATED_TRUCKS']['Ngwerere_Flatbeds_Status']['rows'] as $i=>$r) {
        if ($i < 2) continue;
        $rowNo=$i+1; $make=liveCell($r,1); $head=liveCell($r,2); $trailer=liveCell($r,3);
        $state=liveCell($r,5); $comment=liveCell($r,4);
        $prov="CONSOLIDATED_TRUCKS/Ngwerere_Flatbeds_Status row {$rowNo}";
        liveCandidate($candidates,$rejected,$head,'TRUCK_HEAD','Ngwerere','REGISTERED',$make,$state,$comment,$prov.' col C');
        liveCandidate($candidates,$rejected,$trailer,'FLATBED_TRAILER','Ngwerere','REGISTERED','',$state,$comment,$prov.' col D');
        if ($head!=='' && $trailer!=='') $pairObservations[]=['head'=>$head,'trailer'=>$trailer,'trailer_type'=>'FLATBED_TRAILER','source'=>$prov];
    }

    foreach ($tabs['NGWERERE_21MILES']['Registered_21Miles']['rows'] as $i=>$r) {
        if ($i < 2) continue;
        $rowNo=$i+1; $prov="NGWERERE_21MILES/Registered_21Miles row {$rowNo}";
        $h1=liveCell($r,0); $t1=liveCell($r,1); $h2=liveCell($r,3); $t2=liveCell($r,4);
        liveCandidate($candidates,$rejected,$h1,'TRUCK_HEAD','21 Miles','REGISTERED','','','',$prov.' col A');
        liveCandidate($candidates,$rejected,$t1,'TANKER_TRAILER','21 Miles','REGISTERED','','','',$prov.' col B');
        liveCandidate($candidates,$rejected,$h2,'TRUCK_HEAD','21 Miles','REGISTERED','','','',$prov.' col D');
        liveCandidate($candidates,$rejected,$t2,'FLATBED_TRAILER','21 Miles','REGISTERED','','','',$prov.' col E');
        if ($h1!==''&&$t1!=='') $pairObservations[]=['head'=>$h1,'trailer'=>$t1,'trailer_type'=>'TANKER_TRAILER','source'=>$prov.' tanker pair'];
        if ($h2!==''&&$t2!==''&&liveNorm($t2)!==liveNorm($t1)) $pairObservations[]=['head'=>$h2,'trailer'=>$t2,'trailer_type'=>'FLATBED_TRAILER','source'=>$prov.' flatbed pair'];
    }
    foreach ($tabs['NGWERERE_21MILES']['Unregistered_Ngwerere']['rows'] as $i=>$r) {
        $raw=liveCell($r,0); $rowNo=$i+1;
        if ($rowNo>=2&&$rowNo<=3) liveCandidate($candidates,$rejected,$raw,'FLATBED_TRAILER','Ngwerere','UNREGISTERED','','','','NGWERERE_21MILES/Unregistered_Ngwerere row '.$rowNo.' col A');
        if ($rowNo>=7&&$rowNo<=8) liveCandidate($candidates,$rejected,$raw,'TRUCK_HEAD','Ngwerere','UNREGISTERED','','','','NGWERERE_21MILES/Unregistered_Ngwerere row '.$rowNo.' col A');
    }
    foreach ($tabs['NGWERERE_21MILES']['Unregistered_21Miles']['rows'] as $i=>$r) if ($i>=1)
        liveCandidate($candidates,$rejected,liveCell($r,0),'TANKER_TRAILER','21 Miles','UNREGISTERED','','','','NGWERERE_21MILES/Unregistered_21Miles row '.($i+1).' col A');
    // This sheet's title says NoTrailer; its first heading calls these Shacman heads.
    foreach ($tabs['NGWERERE_21MILES']['Unregistered_21Miles_NoTrailer']['rows'] as $i=>$r) if ($i>=1)
        liveCandidate($candidates,$rejected,liveCell($r,0),'TRUCK_HEAD','21 Miles','UNREGISTERED','','','','NGWERERE_21MILES/Unregistered_21Miles_NoTrailer row '.($i+1).' col A');
    foreach ($tabs['CONSOLIDATED_TRUCKS']['Nakonde_Tankers_unregistered']['rows'] as $i=>$r) {
        if ($i < 1) continue;
        $rowNo=$i+1; $prov="CONSOLIDATED_TRUCKS/Nakonde_Tankers_unregistered row {$rowNo}";
        $head=liveCell($r,0);$trailer=liveCell($r,1);$park=liveCell($r,3);$parkNote=$park!==''?'TruckPark Name: '.$park:'';
        liveCandidate($candidates,$rejected,$head,'TRUCK_HEAD','', 'UNREGISTERED','','',$parkNote,$prov.' col A',$park);
        liveCandidate($candidates,$rejected,$trailer,'TANKER_TRAILER','', 'UNREGISTERED','','',$parkNote,$prov.' col B',$park);
        if($head!==''&&$trailer!=='')$pairObservations[]=['head'=>$head,'trailer'=>$trailer,'trailer_type'=>'TANKER_TRAILER','source'=>$prov];
    }
    foreach ($tabs['CONSOLIDATED_TRUCKS']['Nakonde_Flatbed_unregistered']['rows'] as $i=>$r) {
        if ($i < 1) continue;
        $rowNo=$i+1; $prov="CONSOLIDATED_TRUCKS/Nakonde_Flatbed_unregistered row {$rowNo}";
        $head=liveCell($r,0);$attached=liveCell($r,1);$park=liveCell($r,4);$parkNote=$park!==''?'TruckPark Name: '.$park:'';
        liveCandidate($candidates,$rejected,$head,'TRUCK_HEAD','', 'UNREGISTERED','','',$parkNote,$prov.' col A',$park);
        liveCandidate($candidates,$rejected,$attached,'FLATBED_TRAILER','', 'UNREGISTERED','','',$parkNote,$prov.' col B',$park);
        foreach ([2,3] as $col) liveCandidate($candidates,$rejected,liveCell($r,$col),'FLATBED_TRAILER','', 'UNREGISTERED','','',$parkNote,$prov.' col '.($col===2?'C':'D'),$park);
        if($head!==''&&$attached!=='')$pairObservations[]=['head'=>$head,'trailer'=>$attached,'trailer_type'=>'FLATBED_TRAILER','source'=>$prov.' attached pair'];
    }

    $typeRows=$db->query('SELECT id,type_code FROM asset_types')->fetchAll();
    $typeIds=[]; foreach($typeRows as $r)$typeIds[(string)$r['type_code']]=(int)$r['id'];
    foreach(['TRUCK_HEAD','TANKER_TRAILER','FLATBED_TRAILER'] as $code)if(!isset($typeIds[$code]))throw new RuntimeException("Required type missing: {$code}");
    $yardRows=$db->query('SELECT id,yard_name FROM yards WHERE is_active=1')->fetchAll();$yardIds=[];foreach($yardRows as $r)$yardIds[mb_strtolower(trim((string)$r['yard_name']))]=(int)$r['id'];
    foreach(['Ngwerere','21 Miles','Nakonde'] as $name)if(!isset($yardIds[mb_strtolower($name)]))throw new RuntimeException("Required yard missing: {$name}");

    $assetRows=$db->query('SELECT id,asset_type_id,primary_identifier,make,model,manufacture_year,current_yard_id,current_status_id,registration_status,is_active FROM assets')->fetchAll();
    $assetsByNorm=[];foreach($assetRows as $a){$n=liveNorm((string)($a['primary_identifier']??''));if($n!=='')$assetsByNorm[$n][]=$a;}
    $identifierRows=$db->query('SELECT asset_id,normalized_value,is_primary FROM asset_identifiers')->fetchAll();$identifierOwners=[];foreach($identifierRows as $i){$n=liveNorm((string)$i['normalized_value']);if($n!=='')$identifierOwners[$n][(int)$i['asset_id']]=true;}

    $grouped=[];foreach($candidates as $c)$grouped[$c['norm']][]=$c;
    $quarantine=[];$resolved=[];$typeConflictCount=0;$stateConflictCount=0;$yardConflictCount=0;$regConflictCount=0;$sourceOnlyAliasConflicts=[];
    foreach($grouped as $norm=>$items){
        $typeSet=array_values(array_unique(array_column($items,'type_code')));$yardSet=array_values(array_unique(array_column($items,'yard')));$locationSet=array_values(array_unique(array_filter(array_column($items,'source_location'),static fn($v)=>$v!=='')));$regSet=array_values(array_unique(array_column($items,'registration')));$states=array_values(array_unique(array_filter(array_column($items,'source_status'),static fn($v)=>in_array($v,['ACTIVE','INACTIVE'],true))));$makes=array_values(array_unique(array_filter(array_column($items,'make'),static fn($v)=>$v!=='')));
        $existing=$assetsByNorm[$norm]??[];
        if(count($existing)>1){$quarantine[]=['identifier'=>$norm,'reason'=>'Multiple FleetDesk assets share this normalized primary identifier','source_rows'=>$items];continue;}
        $asset=$existing[0]??null;
        if($asset&&!empty($identifierOwners[$norm])){
            $otherOwners=array_values(array_filter(array_map('intval',array_keys($identifierOwners[$norm])),static fn($id)=>$id!==(int)$asset['id']));
            if($otherOwners){$quarantine[]=['identifier'=>$norm,'reason'=>'Primary identifier is also recorded as a secondary identifier on another asset','asset_ids'=>array_merge([(int)$asset['id']],$otherOwners),'source_rows'=>$items];continue;}
        }
        if(!$asset&&!empty($identifierOwners[$norm])){
            $ids=array_map('intval',array_keys($identifierOwners[$norm]));$sourceOnlyAliasConflicts[]=['identifier'=>$norm,'asset_ids'=>$ids,'source_rows'=>$items];continue;
        }
        if(count($yardSet)!==1){$yardConflictCount++;$quarantine[]=['identifier'=>$norm,'reason'=>'Conflicting source yards','source_rows'=>$items];continue;}
        if(count($locationSet)>1){$quarantine[]=['identifier'=>$norm,'reason'=>'Conflicting TruckPark Name values','source_rows'=>$items];continue;}
        if(count($regSet)!==1){$regConflictCount++;$quarantine[]=['identifier'=>$norm,'reason'=>'Conflicting registration states','source_rows'=>$items];continue;}
        if(count($typeSet)>1){
            $typeConflictCount++;
            if(!$asset){$quarantine[]=['identifier'=>$norm,'reason'=>'Conflicting asset types without an existing FleetDesk classification','source_rows'=>$items];continue;}
            $existingCode=null;foreach($typeIds as $code=>$id)if($id===(int)$asset['asset_type_id']){$existingCode=$code;break;}
            if(!in_array($existingCode,$typeSet,true)){$quarantine[]=['identifier'=>$norm,'reason'=>'Existing FleetDesk type conflicts with every source classification','source_rows'=>$items];continue;}
            $type=$existingCode;
        } else $type=$typeSet[0];
        $stateConflict=count($states)>1;if($stateConflict)$stateConflictCount++;
        $resolved[$norm]=['items'=>$items,'asset'=>$asset,'type_code'=>$type,'yard'=>$yardSet[0],'source_location'=>$locationSet[0]??'','registration'=>$regSet[0],'source_status'=>$stateConflict?'':(count($states)===1?$states[0]:''),'make'=>count($makes)===1?$makes[0]:'','make_conflict'=>count($makes)>1,'state_conflict'=>$stateConflict];
    }
    foreach($sourceOnlyAliasConflicts as $c)$quarantine[]=['identifier'=>$c['identifier'],'reason'=>'Source identifier matches an existing secondary identifier owned by another asset','source_rows'=>$c['source_rows']];

    // Treat every fully identified source value as present, including values
    // held for manual classification review. Never archive an unresolved source row.
    $sourceObservedIds=array_fill_keys(array_keys($grouped),true);
    $existingNorm=array_fill_keys(array_keys($assetsByNorm),true);
    $sourceOnly=array_diff_key(array_fill_keys(array_keys($resolved),true),$existingNorm);
    $databaseOnly=array_diff_key($existingNorm,$sourceObservedIds);
    $blockingQuarantine=array_values(array_filter($quarantine,static function(array $item) use ($assetsByNorm,$identifierOwners): bool {
        $norm=(string)($item['identifier']??'');
        return $norm!==''&&(isset($assetsByNorm[$norm])||!empty($identifierOwners[$norm]));
    }));
    $sourceTypeCounts=[];$newTypeCounts=[];$sourceStatusCounts=[];$sourceLocationsWithoutYard=[];
    foreach($resolved as $norm=>$r){$sourceTypeCounts[$r['type_code']]=($sourceTypeCounts[$r['type_code']]??0)+1;if(!isset($assetsByNorm[$norm]))$newTypeCounts[$r['type_code']]=($newTypeCounts[$r['type_code']]??0)+1;$state=$r['source_status']?:'NOT_REPORTED_OR_CONFLICTING';$sourceStatusCounts[$state]=($sourceStatusCounts[$state]??0)+1;if($r['source_location']!==''&&!isset($yardIds[mb_strtolower($r['source_location'])]))$sourceLocationsWithoutYard[$r['source_location']]=($sourceLocationsWithoutYard[$r['source_location']]??0)+1;}
    $certBefore=$db->query('SELECT status,COUNT(*) n FROM certificate_submissions GROUP BY status')->fetchAll();$certSignatureBefore=json_encode($certBefore);
    $attachmentBefore=(int)$db->query('SELECT COUNT(*) FROM asset_attachments')->fetchColumn();
    $workOrderBefore=(int)$db->query('SELECT COUNT(*) FROM maintenance_work_orders')->fetchColumn();
    $tripBefore=(int)$db->query('SELECT COUNT(*) FROM fleet_trips')->fetchColumn();
    $assignmentBefore=(int)$db->query('SELECT COUNT(*) FROM asset_driver_assignments')->fetchColumn();

    $summary=[
        'mode'=>$apply?'APPLY':'DRY_RUN','source_read_scope'=>'Google Sheets SPREADSHEETS_READONLY','source_write_performed'=>false,
        'outbound_sheet_sync_enabled'=>false,'books'=>$actualBooks,
        'candidate_observations'=>count($candidates),'unique_full_identifiers'=>count($grouped),
        'short_or_invalid_observations'=>count($rejected),'resolved_source_assets'=>count($resolved),
        'existing_assets_matched'=>count(array_intersect_key($resolved,$assetsByNorm)),
        'new_assets_to_add'=>count($sourceOnly),'database_assets_absent_from_source'=>count($databaseOnly),
        'source_assets_by_type'=>$sourceTypeCounts,'new_assets_by_type'=>$newTypeCounts,'source_status_by_type'=>$sourceStatusCounts,'source_locations_without_yard_catalog'=>$sourceLocationsWithoutYard,
        'type_conflicts_resolved_by_existing_fleetdesk_type'=>$typeConflictCount,
        'repeated_state_conflicts_preserved_without_overwrite'=>$stateConflictCount,
        'yard_conflicts'=>$yardConflictCount,'registration_conflicts'=>$regConflictCount,
        'quarantined_assets'=>count($quarantine),'certificates_before'=>$certBefore,
        'links_before'=>$attachmentBefore,'trips_before'=>$tripBefore,
        'assignments_before'=>$assignmentBefore,'work_orders_before'=>$workOrderBefore,
        'source_pair_observations_not_imported'=>count($pairObservations),
        'source_absent_asset_records'=>array_map(static fn($norm)=>['id'=>(int)$assetsByNorm[$norm][0]['id'],'identifier'=>(string)$assetsByNorm[$norm][0]['primary_identifier'],'active'=>(bool)$assetsByNorm[$norm][0]['is_active']],array_keys($databaseOnly)),
        'quarantine_details'=>$quarantine,
        'blocking_quarantines'=>count($blockingQuarantine),
        'note'=>'Horse-trailer pairs are not silently approved during an asset roster refresh; manage them through the separate link approval flow.',
    ];
    echo json_encode($summary,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
    if(!$apply){
        echo "Dry run only. No database or spreadsheet changes made.\n";
        exit(count($quarantine)>0?2:0);
    }
    if(count($blockingQuarantine)>0)throw new RuntimeException('A quarantined source identifier overlaps an existing primary or secondary FleetDesk identifier; inspect before applying.');

    $db->beginTransaction();
    try {
        $statusUpsert=$db->prepare("INSERT INTO asset_statuses(status_code,status_name,status_group,is_operational,description) VALUES('INACTIVE','Inactive','FLEET_REGISTER',0,'Reported inactive in the authoritative source fleet roster; record remains available in FleetDesk.') ON DUPLICATE KEY UPDATE status_name=VALUES(status_name),status_group=VALUES(status_group),is_operational=VALUES(is_operational),description=VALUES(description)");
        $statusUpsert->execute();
        $statusLookup=$db->prepare('SELECT id FROM asset_statuses WHERE status_code=?');$statusLookup->execute(['ACTIVE']);$activeStatus=(int)$statusLookup->fetchColumn();$statusLookup->execute(['INACTIVE']);$inactiveStatus=(int)$statusLookup->fetchColumn();
        if(!$activeStatus||!$inactiveStatus)throw new RuntimeException('Required Active/Inactive fleet status could not be resolved.');
        $insertAsset=$db->prepare('INSERT INTO assets(asset_type_id,primary_identifier,make,current_yard_id,current_status_id,registration_status,is_active) VALUES(?,?,?,?,?,?,1)');
        $updateAsset=$db->prepare('UPDATE assets SET asset_type_id=?,primary_identifier=?,make=COALESCE(?,make),current_yard_id=?,current_status_id=COALESCE(?,current_status_id),registration_status=?,is_active=1,updated_at=NOW() WHERE id=?');
        $getPrimary=$db->prepare('SELECT id FROM asset_identifiers WHERE asset_id=? AND is_primary=1 ORDER BY id LIMIT 1');
        $insertPrimary=$db->prepare('INSERT INTO asset_identifiers(asset_id,identifier_type,raw_value,normalized_value,is_primary,source_note) VALUES(?,?,?,?,1,?)');
        $updatePrimary=$db->prepare('UPDATE asset_identifiers SET identifier_type=?,raw_value=?,normalized_value=?,source_note=? WHERE id=?');
        $history=$db->prepare("INSERT INTO asset_change_history(asset_id,field_name,old_value,new_value,change_origin,changed_at,changed_by) VALUES(?,?,?,?,'INITIAL_IMPORT',NOW(),NULL)");
        $historyYard=$db->prepare('SELECT id,valid_from FROM asset_yard_history WHERE asset_id=? AND valid_to IS NULL ORDER BY valid_from DESC,id DESC LIMIT 1 FOR UPDATE');
        $closeYard=$db->prepare('UPDATE asset_yard_history SET valid_to=GREATEST(NOW(),valid_from) WHERE id=?');
        $insertYard=$db->prepare('INSERT INTO asset_yard_history(asset_id,yard_id,valid_from,valid_to,notes) VALUES(?,?,NOW(),NULL,?)');
        $updated=0;$created=0;$archived=0;$stateConflicts=[];$reviewCasesCreated=0;
        foreach($resolved as $norm=>$r){
        $items=$r['items'];$targetTypeId=$typeIds[$r['type_code']];$reg=$r['registration'];$make=$r['make']!==''?$r['make']:null;
            $rawValues=[];$provenance=[];$states=[];$comments=[];
            foreach($items as $item){$clean=liveClean($item['raw']);if($clean!==''&&!in_array($clean,$rawValues,true))$rawValues[]=$clean;$provenance[]=$item['provenance'];if($item['source_status']!=='')$states[]=$item['source_status'];if($item['comment']!=='')$comments[]=$item['comment'];}
            usort($rawValues,static fn($a,$b)=>strlen($a)<=>strlen($b));$identifier=$rawValues[0]??$norm;$note=implode('; ',array_values(array_unique($provenance)));$commentList=array_values(array_unique($comments));if($commentList)$note.='; source note: '.implode(' / ',$commentList);$note=mb_substr($note,0,255);
            $current=$r['asset'];$locationName=$r['yard']!==''?$r['yard']:$r['source_location'];$mappedYardId=$locationName!==''?($yardIds[mb_strtolower($locationName)]??null):null;$yardId=$mappedYardId!==null?$mappedYardId:($current===null?null:($current['current_yard_id']===null?null:(int)$current['current_yard_id']));$statusId=null;if($r['source_status']==='ACTIVE')$statusId=$activeStatus;elseif($r['source_status']==='INACTIVE')$statusId=$inactiveStatus;
            if(!$current){
                $insertAsset->execute([$targetTypeId,$identifier,$make,$yardId,$statusId,$reg]);$assetId=(int)$db->lastInsertId();$created++;
                $role=$r['type_code']==='TRUCK_HEAD'?'HEAD':'TRAILER';$insertPrimary->execute([$assetId,$role,$identifier,$norm,$note]);
                $newAudit=['identifier'=>$identifier,'asset_type'=>$r['type_code'],'yard'=>$r['yard'],'registration_status'=>$reg,'source_status'=>$r['source_status']?:null,'source_provenance'=>array_values(array_unique($provenance))];
                $history->execute([$assetId,'initial_import',null,json_encode($newAudit,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);
                if($yardId)$insertYard->execute([$assetId,$yardId,'Initial source alignment from live roster; source does not provide the original yard assignment date. '.$note]);
                continue;
            }
            $assetId=(int)$current['id'];$oldType=(int)$current['asset_type_id'];$oldIdentifier=(string)($current['primary_identifier']??'');$oldMake=$current['make'];$oldYard=$current['current_yard_id']===null?null:(int)$current['current_yard_id'];$oldStatus=$current['current_status_id']===null?null:(int)$current['current_status_id'];$oldReg=(string)$current['registration_status'];$oldActive=(int)$current['is_active'];
            // Keep a human-entered make if sheet data is blank or internally inconsistent.
            $targetMake=$r['make_conflict']||$make===null?$oldMake:$make;
            $targetIdentifier=$identifier;
            $targetStatus=$statusId??$oldStatus;
            $updateAsset->execute([$targetTypeId,$targetIdentifier,$targetMake,$yardId,$targetStatus,$reg,$assetId]);
            $newValues=['asset_type_id'=>$targetTypeId,'primary_identifier'=>$targetIdentifier,'make'=>$targetMake,'current_yard_id'=>$yardId,'current_status_id'=>$targetStatus,'registration_status'=>$reg,'is_active'=>1];
            $oldValues=['asset_type_id'=>$oldType,'primary_identifier'=>$oldIdentifier,'make'=>$oldMake,'current_yard_id'=>$oldYard,'current_status_id'=>$oldStatus,'registration_status'=>$oldReg,'is_active'=>$oldActive];
            foreach($newValues as $field=>$value){if((string)($oldValues[$field]??'')!==(string)($value??''))$history->execute([$assetId,$field,json_encode($oldValues[$field],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);}
            $getPrimary->execute([$assetId]);$primaryRowId=$getPrimary->fetchColumn();$role=$r['type_code']==='TRUCK_HEAD'?'HEAD':'TRAILER';
            if($primaryRowId)$updatePrimary->execute([$role,$identifier,$norm,$note,(int)$primaryRowId]);else $insertPrimary->execute([$assetId,$role,$identifier,$norm,$note]);
            if($oldYard!==$yardId){$historyYard->execute([$assetId]);$open=$historyYard->fetch();if($open)$closeYard->execute([(int)$open['id']]);$insertYard->execute([$assetId,$yardId,'Source snapshot alignment; actual movement date was not supplied. '.$note]);}
            if($r['state_conflict'])$stateConflicts[]=$norm;
            $updated++;
        }

        // Assets no longer present in either live roster are archived, not deleted.
        // Keeping their primary keys protects certificate and operational history.
        $archive=$db->prepare('UPDATE assets SET is_active=0,updated_at=NOW() WHERE id=? AND is_active=1');
        foreach($databaseOnly as $norm=>$unused){$asset=$assetsByNorm[$norm][0];$assetId=(int)$asset['id'];$archive->execute([$assetId]);if($archive->rowCount()){$archived++;$history->execute([$assetId,'source_presence',json_encode(['active'=>true,'identifier'=>$asset['primary_identifier']],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),json_encode(['active'=>false,'reason'=>'Not present in either authoritative live fleet roster at import time'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);}}

        // Keep ambiguous source-only identities visible for review without
        // guessing their type or preventing unrelated, unambiguous assets importing.
        $caseInsert=$db->prepare("INSERT IGNORE INTO reconciliation_cases(case_number,asset_id,sync_run_id,case_type,severity,case_status,field_name,description,detected_at) VALUES(?,NULL,?,'IDENTITY_AMBIGUITY','HIGH','OPEN','asset_type',?,NOW())");
        $caseEvidence=$db->prepare('INSERT INTO reconciliation_evidence(case_id,source_row_id,source_id,sheet_id,field_name,observed_value,normalized_value) VALUES(?,NULL,?,?,\'asset_type\',?,?)');
        $sourceSheet=$db->prepare('SELECT s.id source_id,sh.id sheet_id FROM spreadsheet_sources s JOIN spreadsheet_sheets sh ON sh.source_id=s.id WHERE s.source_code=? AND sh.sheet_name=? LIMIT 1');
        $latestRun=$db->prepare("SELECT MAX(id) FROM spreadsheet_sync_runs WHERE source_id=? AND run_status='SUCCESS'");
        foreach($quarantine as $item){
            $norm=(string)($item['identifier']??'');if($norm===''||isset($assetsByNorm[$norm])||!empty($identifierOwners[$norm]))continue;
            $items=$item['source_rows']??[];if(!$items)continue;
            $provenance=(string)($items[0]['provenance']??'');
            if(!preg_match('/^([A-Z0-9_]+)\/([^\/]+?) row [0-9]+ col [A-Z]+$/',$provenance,$m))continue;
            $sourceSheet->execute([$m[1],$m[2]]);$sheetInfo=$sourceSheet->fetch();if(!$sheetInfo)continue;
            $latestRun->execute([(int)$sheetInfo['source_id']]);$runId=(int)$latestRun->fetchColumn();if($runId<1)continue;
            $caseNo='SRC-'.strtoupper(substr(hash('sha256','live-roster-type-conflict-'.$norm),0,20));
            $description='The live source lists '.$norm.' under conflicting asset types. The asset was not imported until its type is confirmed.';
            $caseInsert->execute([$caseNo,$runId,$description]);
            if($caseInsert->rowCount()===0){$find=$db->prepare('SELECT id FROM reconciliation_cases WHERE case_number=?');$find->execute([$caseNo]);$caseId=(int)$find->fetchColumn();}else{$caseId=(int)$db->lastInsertId();$reviewCasesCreated++;}
            if($caseId>0&&$caseInsert->rowCount()>0){foreach($items as $observation){$caseEvidence->execute([$caseId,(int)$sheetInfo['source_id'],(int)$sheetInfo['sheet_id'],json_encode($observation,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),$norm]);}}
        }

        // Point the two registered read-only sources at the new workbooks; retain
        // old tab IDs and snapshots as disabled history, then register new tabs.
        $sourceUpsert=$db->prepare('UPDATE spreadsheet_sources SET source_name=?,spreadsheet_id=?,spreadsheet_url=?,access_mode=\'READ_ONLY\',is_active=1,updated_at=NOW() WHERE source_code=?');
        $sourceUpsert->execute(['Consolidated Trucks',$sources['CONSOLIDATED_TRUCKS']['id'],'https://docs.google.com/spreadsheets/d/'.$sources['CONSOLIDATED_TRUCKS']['id'].'/edit','CONSOLIDATED_TRUCKS']);
        $sourceUpsert->execute(['Ngwerere / 21 Miles Trucks',$sources['NGWERERE_21MILES']['id'],'https://docs.google.com/spreadsheets/d/'.$sources['NGWERERE_21MILES']['id'].'/edit','NGWERERE_21MILES']);
        $disableTabs=$db->prepare('UPDATE spreadsheet_sheets SET is_enabled=0,updated_at=NOW() WHERE source_id=?');
        $sourceLookup=$db->prepare('SELECT id FROM spreadsheet_sources WHERE source_code=?');$sheetUpsert=$db->prepare('INSERT INTO spreadsheet_sheets(source_id,sheet_gid,sheet_name,data_role,header_row_number,is_enabled) VALUES(?,?,?,?,?,1) ON DUPLICATE KEY UPDATE sheet_name=VALUES(sheet_name),data_role=VALUES(data_role),header_row_number=VALUES(header_row_number),is_enabled=1,updated_at=NOW()');
        $roles=[
            'CONSOLIDATED_TRUCKS'=>[
                'DASHBOARD'=>['DASHBOARD',1],'Maintanance'=>['MAINTENANCE_REFERENCE',1],
                'Ngwerere_Tankers_status'=>['REGISTERED_HORSE_TANKER',2],'Ngwerere_Flatbeds_Status'=>['REGISTERED_HORSE_FLATBED',2],
                '21Miles_Tankers_Unregistered'=>['DUPLICATE_21MILES_TANKER_ROSTER',1],'21Miles_Flatbed_Unregistered'=>['DUPLICATE_21MILES_HEAD_ROSTER',1],
                'Nakonde_Tankers_unregistered'=>['UNREGISTERED_HORSE_TANKER',1],'Nakonde_Flatbed_unregistered'=>['UNREGISTERED_HORSE_FLATBED',1],
            ],
            'NGWERERE_21MILES'=>[
                'Dashboard'=>['DASHBOARD',1],'Ngwerere'=>['TRACKING_SNAPSHOT_NOT_ASSET_ROSTER',1],
                'Unregistered_Ngwerere'=>['UNREGISTERED_NGWERERE_ASSETS',1],'Registered_21Miles'=>['REGISTERED_21MILES_PAIRS_REVIEW_REQUIRED',2],
                'Unregistered_21Miles'=>['UNREGISTERED_21MILES_TANKERS',1],'Unregistered_21Miles_NoTrailer'=>['UNREGISTERED_21MILES_HORSES',1],
                'Breakdown'=>['BREAKDOWN',1],
            ],
        ];
        foreach($roles as $sourceCode=>$tabRoles){$sourceLookup->execute([$sourceCode]);$sourceId=(int)$sourceLookup->fetchColumn();$disableTabs->execute([$sourceId]);foreach($tabs[$sourceCode] as $tabName=>$tabData){$role=$tabRoles[$tabName][0]??'SOURCE_REFERENCE';$header=(int)($tabRoles[$tabName][1]??1);$sheetUpsert->execute([$sourceId,$tabData['gid'],$tabName,$role,$header]);}}

        $certAfter=$db->query('SELECT status,COUNT(*) n FROM certificate_submissions GROUP BY status')->fetchAll();
        if(json_encode($certAfter)!==$certSignatureBefore)throw new RuntimeException('Certificate record counts changed during import; rolling back.');
        $afterLinks=(int)$db->query('SELECT COUNT(*) FROM asset_attachments')->fetchColumn();$afterTrips=(int)$db->query('SELECT COUNT(*) FROM fleet_trips')->fetchColumn();$afterAssignments=(int)$db->query('SELECT COUNT(*) FROM asset_driver_assignments')->fetchColumn();$afterWorkOrders=(int)$db->query('SELECT COUNT(*) FROM maintenance_work_orders')->fetchColumn();
        if($afterLinks!==$attachmentBefore||$afterTrips!==$tripBefore||$afterAssignments!==$assignmentBefore||$afterWorkOrders!==$workOrderBefore)throw new RuntimeException('A linked operational table changed unexpectedly; rolling back.');
        $db->commit();
        $summary['assets_created']=$created;$summary['assets_updated_or_reconciled']=$updated;$summary['database_only_assets_archived']=$archived;$summary['source_review_cases_created']=$reviewCasesCreated;
        $summary['certificate_counts_after']=$certAfter;$summary['links_after']=$afterLinks;$summary['trips_after']=$afterTrips;$summary['assignments_after']=$afterAssignments;$summary['work_orders_after']=$afterWorkOrders;
        $summary['state_conflict_identifiers']=$stateConflicts;$summary['quarantined_source_values']=$rejected;
        $reportDir=dirname(__DIR__).'/reports/reconciliation';if(!is_dir($reportDir))mkdir($reportDir,0775,true);
        $reportPath=$reportDir.'/live_sheet_asset_import_'.date('Ymd_His').'.json';file_put_contents($reportPath,json_encode($summary,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
        echo "Applied successfully. Assets added: {$created}; reconciled: {$updated}; source-absent assets archived: {$archived}.\n";
        echo "Certificate, attachment, trip, driver-assignment, and work-order counts were preserved.\n";
        echo "Import report: {$reportPath}\n";
    } catch(Throwable $e) {
        if($db->inTransaction())$db->rollBack();
        throw $e;
    }
} catch(Throwable $e) {
    fwrite(STDERR,"Import failed: ".$e->getMessage()."\n");
    exit(1);
}

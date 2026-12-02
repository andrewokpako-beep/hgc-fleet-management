<?php
require_once __DIR__.'/../includes/bootstrap.php';
try {
    $db = fleet_db();
    $typeCounts = $db->query("SELECT t.type_code, COUNT(*) AS n FROM assets a JOIN asset_types t ON t.id=a.asset_type_id WHERE a.is_active=1 GROUP BY t.type_code")->fetchAll();
    $counts = ['HORSE'=>0,'TANKER'=>0,'FLATBED'=>0];
    foreach ($typeCounts as $r) {
        $key = match ($r['type_code']) {'TRUCK_HEAD'=>'HORSE','TANKER_TRAILER'=>'TANKER','FLATBED_TRAILER'=>'FLATBED',default=>null};
        if ($key !== null) $counts[$key] = (int)$r['n'];
    }
    // Attribute confirmed app assets to the worksheet references preserved on their primary identifier.
    $sourceSheetNames = ['Ngwerere_Tankers_status','Ngwerere_Flatbeds_Status','Nakonde_Tankers_unregistered','Nakonde_Flatbed_unregistered','Registered_21Miles','Unregistered_Ngwerere'];
    $sourceSheetCounts = [];
    $sourceSheetSeen = [];
    foreach ($sourceSheetNames as $sheetName) {
        $sourceSheetCounts[$sheetName] = ['sheet_name'=>$sheetName,'horses'=>0,'tankers'=>0,'flatbeds'=>0,'total'=>0];
        $sourceSheetSeen[$sheetName] = [];
    }
    $sourceRows = $db->query("SELECT a.id,t.type_code,ai.source_note FROM assets a JOIN asset_types t ON t.id=a.asset_type_id JOIN asset_identifiers ai ON ai.asset_id=a.id AND ai.is_primary=1 WHERE a.is_active=1")->fetchAll();
    foreach ($sourceRows as $sourceRow) {
        $typeKey = match ($sourceRow['type_code']) {'TRUCK_HEAD'=>'horses','TANKER_TRAILER'=>'tankers','FLATBED_TRAILER'=>'flatbeds',default=>null};
        if ($typeKey === null) continue;
        preg_match_all('~(?:^|;\\s*)[^/;]+/([^/;]+)\\s+row\\s+\\d+~', (string)$sourceRow['source_note'], $matches);
        foreach ($matches[1] ?? [] as $sheetName) {
            if (!isset($sourceSheetSeen[$sheetName]) || isset($sourceSheetSeen[$sheetName][(int)$sourceRow['id']])) continue;
            $sourceSheetSeen[$sheetName][(int)$sourceRow['id']] = true;
            $sourceSheetCounts[$sheetName][$typeKey]++;
            $sourceSheetCounts[$sheetName]['total']++;
        }
    }
    $assets = array_sum($counts);
    $rosterStatus = [];
    foreach ($db->query("SELECT COALESCE(s.status_code,'UNREPORTED') AS status_code,COUNT(*) AS n FROM assets a LEFT JOIN asset_statuses s ON s.id=a.current_status_id WHERE a.is_active=1 GROUP BY s.status_code") as $row) {
        $code=(string)$row['status_code'];
        $label=match($code){'ACTIVE'=>'Active','INACTIVE'=>'Inactive',default=>'Not reported'};
        $rosterStatus[$label]=($rosterStatus[$label]??0)+(int)$row['n'];
    }
    $rosterStatusRows=[];
    foreach(['Active','Inactive','Not reported'] as $label) if(($rosterStatus[$label]??0)>0) $rosterStatusRows[]=['status'=>$label,'count'=>$rosterStatus[$label],'percent'=>$assets?round(100*$rosterStatus[$label]/$assets,1):0];
    $trackingCounts=[];$trackingTotal=0;$trackingCapturedAt=null;
    $trackingStmt=$db->query("SELECT v.raw_data,v.captured_at FROM spreadsheet_source_row_versions v JOIN spreadsheet_sheets sh ON sh.id=v.sheet_id JOIN spreadsheet_sync_runs r ON r.id=v.sync_run_id JOIN spreadsheet_sources s ON s.id=r.source_id WHERE s.source_code='NGWERERE_21MILES' AND sh.sheet_name='Ngwerere' AND r.run_status='SUCCESS' AND r.id=(SELECT MAX(r2.id) FROM spreadsheet_sync_runs r2 WHERE r2.source_id=s.id AND r2.run_status='SUCCESS') AND v.source_row_number>1 ORDER BY v.source_row_number");
    foreach($trackingStmt as $row){
        $cells=json_decode((string)$row['raw_data'],true)?:[];$identifier=trim((string)($cells[0]??''));if($identifier==='')continue;
        $status=trim((string)($cells[1]??''));
        $category=preg_match('/^parking\b/i',$status)?'Parking':(preg_match('/^no connection/i',$status)?'No Connection':(preg_match('/\b(in trip|moving)\b/i',$status)?'In Trip / Moving':($status!==''?'Other':'Unknown')));
        $trackingCounts[$category]=($trackingCounts[$category]??0)+1;$trackingTotal++;$trackingCapturedAt=$row['captured_at']??$trackingCapturedAt;
    }
    $trackingStatusRows=[];
    foreach(['Parking','No Connection','In Trip / Moving','Other','Unknown'] as $label) if(($trackingCounts[$label]??0)>0) $trackingStatusRows[]=['status'=>$label,'count'=>$trackingCounts[$label],'percent'=>$trackingTotal?round(100*$trackingCounts[$label]/$trackingTotal,1):0];
    $reviews = (int)$db->query("SELECT COUNT(*) FROM reconciliation_cases WHERE case_status IN ('OPEN','IN_REVIEW')")->fetchColumn();
    $attached = (int)$db->query('SELECT COUNT(*) FROM asset_attachments WHERE attached_to IS NULL')->fetchColumn();
    $fullTrucks = (int)$db->query("SELECT COUNT(DISTINCT aa.head_asset_id) FROM asset_attachments aa JOIN assets h ON h.id=aa.head_asset_id JOIN assets tr ON tr.id=aa.trailer_asset_id WHERE aa.attached_to IS NULL AND h.is_active=1 AND tr.is_active=1")->fetchColumn();
    $unregistered = (int)$db->query("SELECT COUNT(*) FROM assets WHERE is_active=1 AND registration_status='UNREGISTERED'")->fetchColumn();
    $rows = table_exists($db,'spreadsheet_source_row_versions') ? (int)$db->query('SELECT COUNT(*) FROM spreadsheet_source_row_versions')->fetchColumn() : 0;

    // The source worksheet/yard label is reported as source context, not as live GPS state.
    $assetsRows = $db->query("SELECT a.id,t.type_code,ai.source_note FROM assets a JOIN asset_types t ON t.id=a.asset_type_id LEFT JOIN asset_identifiers ai ON ai.asset_id=a.id AND ai.is_primary=1 WHERE a.is_active=1")->fetchAll();
    $sheetLookup = $db->query('SELECT id,source_id,sheet_name FROM spreadsheet_sheets')->fetchAll();
    $sheetsByName = [];
    foreach ($sheetLookup as $sheet) $sheetsByName[$sheet['sheet_name'].'|'.$sheet['source_id']] = (int)$sheet['id'];
    $sourceIds = [];
    foreach ($db->query('SELECT id,source_code FROM spreadsheet_sources') as $source) $sourceIds[$source['source_code']] = (int)$source['id'];
    $rowStmt = $db->prepare('SELECT raw_data FROM spreadsheet_source_row_versions WHERE sync_run_id=? AND sheet_id=? AND source_row_number=? LIMIT 1');
    $yardCounts = [];
    foreach ($assetsRows as $asset) {
        $location = 'Unspecified';
        $note = (string)($asset['source_note'] ?? '');
        if (preg_match('/^([^\/]+)\/([^\/]+) row (\d+) col ([A-Z]+)/', $note, $m)) {
            $sourceCode=$m[1]; $sheetName=$m[2]; $sourceRow=(int)$m[3];
            if (str_starts_with($sheetName,'Ngwerere_') || $sheetName==='Unregistered_Ngwerere') $location='Ngwerere';
            elseif ($sheetName==='Registered_21Miles' || in_array($sheetName,['Unregistered_21Miles','Unregistered_21Miles_NoTrailer'],true)) $location='21 Miles Yard';
            elseif (str_starts_with($sheetName,'Nakonde_')) {
                $parkMatch=[];
                $sourcePark=preg_match('/TruckPark Name:\s*([^;]+)/i',$note,$parkMatch)?trim($parkMatch[1]):'';
                if($sourcePark!=='') $location=$sourcePark;
                else {
                    $sourceId=$sourceIds[$sourceCode] ?? 0;
                    $sheetId=$sheetsByName[$sheetName.'|'.$sourceId] ?? 0;
                    if($sourceId && $sheetId){
                        $runMatch=[]; preg_match('/\(run (\d+)\)/',$note,$runMatch); $runId=(int)($runMatch[1]??0);
                        $rowStmt->execute([$runId,$sheetId,$sourceRow]); $raw=$rowStmt->fetchColumn(); $cells=$raw===false?[]:(json_decode((string)$raw,true)?:[]);
                        $yardIndex=$sheetName==='Nakonde_Tankers_unregistered'?3:4;
                        $yard=trim((string)($cells[$yardIndex]??''));
                        if($yard!=='' && !preg_match('/^(total|nakonde_flatbeds)/i',$yard)) $location=$yard;
                        else $location='Nakonde';
                    } else $location='Nakonde';
                }
            }
        }
        if(!isset($yardCounts[$location])) $yardCounts[$location]=['yard_name'=>$location,'horses'=>0,'tankers'=>0,'flatbeds'=>0,'total'=>0];
        $type=match($asset['type_code']){'TRUCK_HEAD'=>'horses','TANKER_TRAILER'=>'tankers','FLATBED_TRAILER'=>'flatbeds',default=>null};
        if($type){$yardCounts[$location][$type]++;$yardCounts[$location]['total']++;}
    }
    uasort($yardCounts,static fn($a,$b)=>$b['total']<=>$a['total']);
    // Import the spreadsheet's own "Complete full Truck" dashboard figures as
    // source-reported pairings. These remain distinct from approved FleetDesk links.
    $sourceDashboardStmt=$db->query("SELECT v.source_row_number,v.raw_data,v.captured_at FROM spreadsheet_source_row_versions v JOIN spreadsheet_sheets sh ON sh.id=v.sheet_id JOIN spreadsheet_sync_runs r ON r.id=v.sync_run_id JOIN spreadsheet_sources s ON s.id=r.source_id WHERE s.source_code='CONSOLIDATED_TRUCKS' AND sh.sheet_name='DASHBOARD' AND r.run_status='SUCCESS' AND r.id=(SELECT MAX(r2.id) FROM spreadsheet_sync_runs r2 WHERE r2.source_id=s.id AND r2.run_status='SUCCESS') AND v.source_row_number IN (11,12,13) ORDER BY v.source_row_number");
    $sourceDashboardCells=[];$sourceFullTruckCapturedAt=null;
    foreach($sourceDashboardStmt as $sourceRow){$sourceDashboardCells[(int)$sourceRow['source_row_number']]=json_decode((string)$sourceRow['raw_data'],true)?:[];if((int)$sourceRow['source_row_number']===12)$sourceFullTruckCapturedAt=$sourceRow['captured_at'];}
    $sourceFullTruckCounts=[];$sourceYards=$sourceDashboardCells[11]??[];$sourceCounts=$sourceDashboardCells[12]??[];$sourceMetrics=$sourceDashboardCells[13]??[];
    foreach([3,7,11] as $column){$yard=trim((string)($sourceYards[$column]??''));$metric=preg_replace('/\s+/u',' ',trim((string)($sourceMetrics[$column]??'')));$countRaw=trim((string)($sourceCounts[$column]??''));if($yard===''||strcasecmp((string)$metric,'Complete full Truck')!==0||!preg_match('/^\d+$/',$countRaw))continue;$sourceFullTruckCounts[]=['yard'=>$yard,'count'=>(int)$countRaw,'metric'=>'Complete full Truck'];}
    $sourceFullTruckTotal=array_sum(array_column($sourceFullTruckCounts,'count'));
    $runs=$db->query('SELECT s.source_code,s.source_name,r.run_status,r.started_at,r.completed_at,r.rows_read,r.rows_valid,r.rows_rejected,r.conflicts_created FROM spreadsheet_sync_runs r JOIN spreadsheet_sources s ON s.id=r.source_id ORDER BY r.id DESC LIMIT 8')->fetchAll();
    $last=$db->query("SELECT MAX(completed_at) completed_at FROM spreadsheet_sync_runs WHERE run_status='SUCCESS'")->fetch();
    json_response(['ok'=>true,'stats'=>['assets'=>$assets,'horses'=>$counts['HORSE'],'tankers'=>$counts['TANKER'],'flatbeds'=>$counts['FLATBED'],'reviews'=>$reviews,'attachments'=>$attached,'full_trucks'=>$fullTrucks,'unregistered'=>$unregistered,'rows'=>$rows],'source_full_truck_counts'=>$sourceFullTruckCounts,'source_full_truck_total'=>$sourceFullTruckTotal,'source_full_truck_captured_at'=>$sourceFullTruckCapturedAt,'roster_status_total'=>$assets,'roster_status'=>$rosterStatusRows,'tracking_status_total'=>$trackingTotal,'tracking_status'=>$trackingStatusRows,'tracking_captured_at'=>$trackingCapturedAt,'source_sheet_counts'=>array_values($sourceSheetCounts),'yard_counts'=>array_values($yardCounts),'runs'=>$runs,'last'=>$last,'database_name'=>(string)$db->query('SELECT DATABASE()')->fetchColumn()]);
} catch(Throwable $e) { error_log('Fleet dashboard: '.$e->getMessage()); json_response(['ok'=>false,'message'=>'Dashboard data query failed. Check PHP error log.'],500); }

<?php
declare(strict_types=1);

/** Return the latest pending operation that reserves each affected asset. */
function fleet_pending_asset_operations(PDO $db, bool $lockRows = false): array
{
    $sql="SELECT r.asset_id,r.request_number,r.action_type,r.payload_json,r.previous_json,u.full_name requester_name
          FROM operation_change_requests r JOIN users u ON u.id=r.requested_by
          WHERE r.request_status='PENDING' ORDER BY r.requested_at DESC,r.id DESC".($lockRows?' FOR UPDATE':'');
    $requests=$db->query($sql)->fetchAll(PDO::FETCH_ASSOC);$blocked=[];
    $labels=['save_asset'=>'Update asset','set_location'=>'Change asset location','set_status'=>'Change asset status','archive_asset'=>'Archive asset','assign_driver'=>'Assign driver','end_driver'=>'End driver assignment','link_trailer'=>'Link Horse + Trailer','unlink_trailer'=>'Unlink Horse + Trailer'];
    foreach($requests as $request){
        $payload=json_decode((string)$request['payload_json'],true)?:[];$previous=json_decode((string)$request['previous_json'],true)?:[];
        $action=strtolower((string)($payload['action']??$request['action_type']));$ids=[(int)($request['asset_id']??0),(int)($payload['asset_id']??0),(int)($previous['asset_id']??0)];
        if($action==='save_asset'||strtoupper((string)$request['action_type'])==='SAVE_ASSET')$ids[]=(int)($payload['id']??$previous['id']??0);
        foreach(['head_asset_id','trailer_asset_id'] as $key){$ids[]=(int)($payload[$key]??0);$ids[]=(int)($previous[$key]??0);}
        $label=$labels[$action]??ucwords(str_replace('_',' ',$action));
        $info=['request_number'=>(string)$request['request_number'],'action'=>$label,'requester'=>(string)$request['requester_name'],'description'=>'Request '.(string)$request['request_number'].' is awaiting approval: '.$label.' (submitted by '.(string)$request['requester_name'].').'];
        foreach(array_unique(array_filter($ids,static fn($id)=>$id>0)) as $assetId)if(!isset($blocked[$assetId]))$blocked[$assetId]=$info;
    }
    return $blocked;
}

function fleet_assert_asset_has_no_pending_operation(PDO $db, int $assetId): void
{
    $pending=fleet_pending_asset_operations($db,true)[$assetId]??null;
    if($pending)throw new InvalidArgumentException($pending['description'].' Maintenance actions are unavailable until a reviewer approves or declines it.');
}

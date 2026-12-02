(()=>{
'use strict';
const $=selector=>document.querySelector(selector);
const esc=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
const state={logs:[],inspections:[],checklistItems:[],pendingAssets:new Map(),q:''};
let timer;
function toast(message,error=false){const notice=$('#defectLogNotice');notice.textContent=message;notice.className='op-notice '+(error?'error':'success');notice.hidden=false;clearTimeout(timer);timer=setTimeout(()=>notice.hidden=true,6500)}
function displayDate(value){return value?new Date(String(value).replace(' ','T')).toLocaleString():'Not recorded'}
function render(){
 const rows=state.logs.filter(item=>Object.values(item).some(value=>String(value??'').toLowerCase().includes(state.q)));
 $('#defectLogRows').innerHTML=rows.map(item=>{
  const inspectionId=Number(item.inspection_id||0),pending=state.pendingAssets.get(Number(item.asset_id));
  const asset=inspectionId?`<button type="button" class="inspection-asset-link" data-inspection-detail="${inspectionId}" aria-label="View inspection checks for ${esc(item.primary_identifier)}">${esc(item.primary_identifier)}</button>`:`<b>${esc(item.primary_identifier)}</b>`;
  return `<tr><td>${asset}</td><td>${esc(displayDate(item.reported_at))}</td><td><span class="work-priority work-priority-${esc(String(item.severity||'').toLowerCase())}">${esc(item.severity)}</span></td><td><b>${esc(item.defect_summary)}</b>${inspectionId?`<small>Inspection #${inspectionId}</small>`:''}</td><td>${esc(item.reported_by)}</td><td>${esc(item.corrective_action||'Not recorded')}${item.resolved_at?`<small>Completed ${esc(displayDate(item.resolved_at))}</small>`:''}</td><td><span class="op-state ${item.resolved_at?'active':'inactive'}">${item.resolved_at?'Resolved':'Open'}</span></td><td>${item.resolved_at?'—':pending?`<span class="op-state pending">Blocked by pending approval</span><small>${esc(pending.description)} Maintenance actions resume after a reviewer decides.</small>`:`<button type="button" class="btn op-small-btn" data-resolve="${Number(item.id)}">Record repair</button>`}</td></tr>`;
 }).join('')||'<tr><td colspan="8" class="empty">No defects match this search.</td></tr>';
 $('#defectLogMeta').textContent=`Showing ${rows.length} of ${state.logs.length} inspection defects`;
}
function showInspection(inspectionId,button){
 const inspection=state.inspections.find(item=>Number(item.id)===Number(inspectionId));
 if(!inspection){toast('The inspection checklist for this defect could not be found.',true);return}
 let modal=$('#defectInspectionModal');
 if(!modal){
  modal=document.createElement('div');modal.id='defectInspectionModal';modal.className='inspection-detail-modal';modal.hidden=true;
  modal.innerHTML='<section class="inspection-detail-dialog" role="dialog" aria-modal="true" aria-labelledby="defectInspectionTitle"><header><div><small>VEHICLE INSPECTION</small><h2 id="defectInspectionTitle">Inspection checks</h2></div><button type="button" class="btn" data-close-defect-inspection>Close</button></header><div class="inspection-detail-content" id="defectInspectionContent"></div></section>';
  document.body.append(modal);
  modal.addEventListener('click',event=>{if(event.target===modal||event.target.closest('[data-close-defect-inspection]'))modal.hidden=true});
  document.addEventListener('keydown',event=>{if(event.key==='Escape')modal.hidden=true});
 }
 const labelMap=new Map(state.checklistItems.map(item=>[String(item.item_key),String(item.label)]));
 const resultNames={OK:'Good',DEFECT:'Defect',NA:'Not applicable'};
 const checks=Object.entries(inspection.checklist||{}).map(([key,value])=>`<tr><td>${esc(labelMap.get(key)||key.replaceAll('_',' '))}</td><td>${esc(resultNames[value]||value||'Not recorded')}</td></tr>`).join('')||'<tr><td colspan="2" class="empty">No checklist results were saved for this inspection.</td></tr>';
 $('#defectInspectionTitle').textContent=`${inspection.primary_identifier||'Asset'} · inspection checks`;
 $('#defectInspectionContent').innerHTML=`<div class="inspection-detail-summary"><div><small>ASSET</small><b>${esc(inspection.primary_identifier)}</b></div><div><small>INSPECTION DATE</small><b>${esc(displayDate(inspection.checked_at))}</b></div><div><small>RESULT</small><b>${esc(inspection.result)}</b></div><div><small>CURRENT MILEAGE</small><b>${inspection.odometer===null||inspection.odometer===''?'Not recorded':esc(Number(inspection.odometer).toLocaleString())}</b></div><div><small>CHECKED BY</small><b>${esc(inspection.checked_by)}</b></div><div><small>CRITICAL DEFECTS</small><b>${Number(inspection.critical_defects||0)}</b></div></div><h3>Inspection checks</h3><div class="tablebox"><table class="inspection-check-table"><thead><tr><th>CHECK</th><th>RESULT</th></tr></thead><tbody>${checks}</tbody></table></div><h3>Inspection notes</h3><div class="inspection-detail-notes">${esc(inspection.notes||'No notes recorded.')}</div>`;
 modal.hidden=false;modal.querySelector('[data-close-defect-inspection]')?.focus();button?.blur();
}
async function load(){
 try{
  const response=await fetch('api/maintenance.php',{headers:{'X-Requested-With':'XMLHttpRequest'},cache:'no-store'}),data=await response.json();
  if(!response.ok||!data.ok)throw Error(data.message||'Defect history could not be loaded.');
  state.logs=data.maintenance_logs||[];state.inspections=data.inspections||[];state.checklistItems=data.checklist_items||[];state.pendingAssets=new Map((data.assets||[]).filter(asset=>asset.pending_operation).map(asset=>[Number(asset.id),asset.pending_operation]));render();
 }catch(error){toast(error.message||'Defect history could not be loaded.',true)}
}
$('#defectLogSearch')?.addEventListener('input',event=>{state.q=event.target.value.trim().toLowerCase();render()});
$('#defectLogRefresh')?.addEventListener('click',load);
document.addEventListener('click',event=>{
 const detail=event.target.closest('[data-inspection-detail]');if(detail){showInspection(detail.dataset.inspectionDetail,detail);return}
 const button=event.target.closest('[data-resolve]');if(!button)return;
 const row=button.closest('tr');row.lastElementChild.innerHTML=`<form class="maint-repair-form"><textarea name="corrective_action" required maxlength="1000" placeholder="Describe the corrective repair completed"></textarea><button type="submit" class="btn primary op-small-btn" data-repair-id="${Number(button.dataset.resolve)}">Save repair</button></form>`;
});
document.addEventListener('submit',async event=>{
 const button=event.target.querySelector('[data-repair-id]');if(!button)return;event.preventDefault();button.disabled=true;
 try{
  const response=await fetch('api/maintenance-manage.php',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({action:'resolve_defect',id:Number(button.dataset.repairId),corrective_action:event.target.elements.corrective_action.value}),cache:'no-store'}),data=await response.json();
  if(!response.ok||!data.ok)throw Error(data.message||'Repair record failed.');toast(data.message);await load();
 }catch(error){toast(error.message,true);button.disabled=false}
});
load();
})();

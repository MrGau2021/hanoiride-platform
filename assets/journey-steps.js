// Progressive two-step journey form. Server validation remains authoritative.
const compactJourney=document.querySelector('#v3-journey');
if(compactJourney){
 const routeStep=compactJourney.querySelector('[data-journey-step="route"]'),partyStep=compactJourney.querySelector('[data-journey-step="party"]');
 if(routeStep&&partyStep){
  compactJourney.noValidate=true;
  const progress=compactJourney.querySelector('#journey-progress'),next=compactJourney.querySelector('[data-journey-next]'),back=compactJourney.querySelector('[data-journey-back]');
  const show=(step,focus=true)=>{routeStep.hidden=step!=='route';partyStep.hidden=step!=='party';progress.textContent=step==='route'?'01 / Journey':'02 / Travellers & extras';if(focus){const heading=(step==='route'?routeStep:partyStep).querySelector('legend');heading?.focus();}};
  next.hidden=false;back.hidden=false;
  next.addEventListener('click',()=>{for(const name of ['pickup','dropoff'])compactJourney.elements.namedItem(name).setCustomValidity('');for(const el of routeStep.querySelectorAll('input,select'))if(!el.checkValidity()){el.reportValidity();return;}for(const name of ['pickup','dropoff']){const point=HRMaps.point(name);if(!point.place_id&&point.lat===undefined&&point.text.length<5){const input=compactJourney.elements.namedItem(name);input.setCustomValidity('Enter a full address or select a Google location.');input.reportValidity();input.addEventListener('input',()=>input.setCustomValidity(''),{once:true});return;}}show('party');});
  back.addEventListener('click',()=>show('route'));
  compactJourney.addEventListener('submit',()=>{const invalid=[...compactJourney.querySelectorAll('input,select')].find(el=>!el.checkValidity());if(invalid)show(routeStep.contains(invalid)?'route':'party',false);},true);
  show('route',false);
 }
}

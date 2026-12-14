(()=>{
 function init(){document.querySelectorAll('form[data-forge-steps]').forEach(form=>{
  const steps=Array.from(form.querySelectorAll('fieldset')), nav=form.querySelector('.forge-quiz-nav'), prev=nav.querySelector('.forge-prev'), next=nav.querySelector('.forge-next'), counter=nav.querySelector('.forge-quiz-counter'), submit=form.querySelector('button[type="submit"]');
  if(!steps.length||!submit)return;
  let index=0;
  function show(focus){steps.forEach((step,i)=>{step.hidden=i!==index;});prev.hidden=index===0;next.hidden=index===steps.length-1;submit.hidden=index!==steps.length-1;counter.textContent=counter.dataset.format.replace('%1$s',String(index+1)).replace('%2$s',String(steps.length));if(focus){const legend=steps[index].querySelector('legend');if(legend){legend.tabIndex=-1;legend.focus();}}}
  function answered(i){return !!steps[i].querySelector('input[type="radio"]:checked');}
  function validate(i){if(answered(i))return true;index=i;show(false);steps[i].querySelector('input[type="radio"]').reportValidity();return false;}
  next.addEventListener('click',()=>{if(index<steps.length-1&&validate(index)){index++;show(true);}});
  prev.addEventListener('click',()=>{if(index>0){index--;show(true);}});
  form.addEventListener('submit',event=>{const missing=steps.findIndex((step,i)=>!answered(i));if(missing!==-1){event.preventDefault();validate(missing);}});
  form.addEventListener('invalid',event=>{const i=steps.findIndex(step=>step.contains(event.target));if(i!==-1&&i!==index){index=i;show(false);}},true);
  nav.hidden=false;show(false);
 });
 // Carry only a viewport offset with this submission. No persistent browser state.
 document.querySelectorAll('.forge-quiz form').forEach(form=>{
  const button=form.querySelector('button[type="submit"]');
  if(!button)return;
  form.addEventListener('formdata',event=>{
   const rect=button.getBoundingClientRect();
   if(rect.height && rect.bottom>0 && rect.top<window.innerHeight){
    event.formData.set('forge_quiz_top',String(Math.max(0,Math.round(rect.top))));
   }
  });
 });
 const result=document.querySelector('.forge-quiz-result[data-forge-result-top]');
 if(!result)return;
 const top=Number(result.dataset.forgeResultTop);
 if(!Number.isFinite(top))return;
 const restore=()=>{
  const rect=result.getBoundingClientRect();
  const target=Math.max(0,Math.min(top,window.innerHeight-rect.height-8));
  window.scrollBy({top:rect.top-target,behavior:'instant'});
 };
 result.focus({preventScroll:true});
 restore();
 const initialY=window.scrollY;
 if(document.readyState!=='complete')window.addEventListener('load',()=>{
  if(window.scrollY===initialY && document.activeElement===result)restore();
 },{once:true});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();

(function(){
const forgeT = k => (window.forgeLmsStrings || {})[k] || k;
document.addEventListener('click',function(event){
 const option=event.target.closest('.nvs-forge-practice-option');
 const reset=event.target.closest('.nvs-forge-practice-reset');
 if(!option&&!reset)return;
 const question=event.target.closest('.nvs-forge-practice-question');
 if(!question)return;
 const feedback=question.querySelector('.nvs-forge-practice-feedback');
 const retry=question.querySelector('.nvs-forge-practice-reset');
 if(reset){question.querySelectorAll('.nvs-forge-practice-option').forEach(b=>{b.disabled=false;b.checked=false;b.classList.remove('ep-correct','ep-wrong')});feedback.textContent='';retry.hidden=true;retry.style.setProperty('display','none','important');const first=question.querySelector('.nvs-forge-practice-option');if(first)first.focus();return;}
 if(option.disabled)return;
 const correct=Number(question.dataset.correct), selected=Number(option.dataset.index);
 if(selected===correct){
  const hadFocus=document.activeElement===option;
  retry.hidden=true;retry.style.setProperty('display','none','important');
  question.querySelectorAll('.nvs-forge-practice-option').forEach(b=>b.classList.remove('ep-wrong'));
  option.classList.add('ep-correct');
  question.querySelectorAll('.nvs-forge-practice-option').forEach(b=>b.disabled=true);
  const explanation=question.querySelector('.nvs-forge-practice-explanation').textContent;
  feedback.textContent=forgeT("✓ Correct! ")+explanation;
  if(hadFocus) feedback.focus({preventScroll:true});
 }else{
  option.classList.add('ep-wrong');option.checked=false;
  feedback.textContent=forgeT("Not quite. Try again!");
  retry.hidden=false;retry.style.removeProperty('display');
 }
});

function initSteps(){
 document.querySelectorAll('.nvs-forge-practice[data-practice-steps]').forEach(block=>{
  const steps=Array.from(block.querySelectorAll('.nvs-forge-practice-question'));
  const nav=block.querySelector('.nvs-forge-practice-nav');
  if(!nav||steps.length<2)return;
  const prev=nav.querySelector('.nvs-forge-practice-prev'),next=nav.querySelector('.nvs-forge-practice-next'),counter=nav.querySelector('.nvs-forge-practice-counter');
  let index=0;
  function show(focus){
   steps.forEach((step,i)=>{step.hidden=i!==index;});
   prev.disabled=index===0;next.disabled=index===steps.length-1;
   counter.textContent=counter.dataset.format.replace('%1$s',String(index+1)).replace('%2$s',String(steps.length));
   if(focus){const legend=steps[index].querySelector('legend');if(legend){legend.tabIndex=-1;legend.focus();}}
  }
  prev.addEventListener('click',()=>{if(index>0){index--;show(true);}});
  next.addEventListener('click',()=>{if(index<steps.length-1){index++;show(true);}});
  nav.hidden=false;show(false);
 });
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initSteps);else initSteps();
})();

(()=>{
 const root=document.getElementById('forge-questions');if(!root)return;
 let n=Date.now();
 function sync(row){
  const options=[...row.querySelectorAll('.forge-option-list > .forge-option')];
  options.forEach((option,i)=>{
   option.querySelector('.forge-option-number').textContent=String(i+1);
   const input=option.querySelector('.forge-option-text');
   input.name=input.name.replace(/\[options\]\[[^\]]+\]$/,`[options][${i}]`);
   option.querySelector('.forge-option-correct').value=String(i);
   option.querySelector('.forge-remove-option').disabled=options.length<=2;
  });
  if(options.length&&!options.some(o=>o.querySelector('.forge-option-correct').checked))options[0].querySelector('.forge-option-correct').checked=true;
 }
 function number(){root.querySelectorAll('fieldset').forEach((row,i)=>row.querySelector('.forge-question-number').textContent=String(i+1));}
 root.querySelectorAll('fieldset').forEach(sync);number();
 document.getElementById('forge-add').addEventListener('click',()=>{
  root.insertAdjacentHTML('beforeend',document.getElementById('forge-template').innerHTML.replaceAll('INDEX',String(n++)));
  sync(root.lastElementChild);number();
 });
 root.addEventListener('click',e=>{
  const button=e.target.closest('button');if(!button)return;
  const row=button.closest('fieldset');if(!row)return;
  if(button.matches('.forge-question-toggle')){const body=row.querySelector('.forge-question-body');body.hidden=!body.hidden;button.setAttribute('aria-expanded',String(!body.hidden));button.querySelector('.dashicons').className='dashicons '+(body.hidden?'dashicons-arrow-right-alt2':'dashicons-arrow-down-alt2');}
  if(button.matches('.forge-remove')){row.remove();number();}
  if(button.matches('.forge-add-option')){
   const list=row.querySelector('.forge-option-list');
   list.append(row.querySelector('.forge-option-template').content.cloneNode(true));sync(row);list.lastElementChild.querySelector('.forge-option-text').focus();
  }
  if(button.matches('.forge-remove-option')&&row.querySelector('.forge-option-list').children.length>2){
   button.closest('.forge-option').remove();sync(row);
  }
 });
})();

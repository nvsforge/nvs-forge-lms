var forgeT = k => (window.forgeAdminDictionary)[k] || k;

  document.addEventListener('DOMContentLoaded',function(){
   const data=window.nvsforgecaData,host=document.getElementById('nvsforgeca-courses');let index=0;
   const esc=x=>String(x).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
   function controls(){return '<span class="nvsforgeca-order-controls"><button type="button" class="button nvsforgeca-up" aria-label="'+esc(forgeT("Move up"))+'" title="'+esc(forgeT("Move up"))+'">↑</button><button type="button" class="button nvsforgeca-down" aria-label="'+esc(forgeT("Move down"))+'" title="'+esc(forgeT("Move down"))+'">↓</button></span>';}
   function children(parent){const found=new Set([Number(parent)]);let change=true;while(change){change=false;data.pages.forEach(p=>{if(found.has(p.parent)&&!found.has(p.id)){found.add(p.id);change=true}})}return data.pages.filter(p=>found.has(p.id));}
   function add(c={}){
    const n=index++,box=document.createElement('section');box.className='nvsforgeca-course';
    box.innerHTML='<div class="nvsforgeca-course-head"><h3>'+esc(forgeT("Course"))+'</h3>'+controls()+'</div><p><label>'+esc(forgeT("Parent page:"))+' <select class="nvsforgeca-parent" name="courses['+n+'][parent]"><option value="0">'+esc(forgeT("Select"))+'</option>'+data.pages.map(p=>'<option value="'+p.id+'">'+esc(p.title)+' (ID '+p.id+')</option>').join('')+'</select></label></p><p><label>'+esc(forgeT("Products granting access:"))+' </label></p><div class="nvsforgeca-products" style="max-height:160px;overflow:auto;border:1px solid #ddd;padding:8px">'+data.products.map(p=>'<label style="display:block"><input type="checkbox" name="courses['+n+'][products][]" value="'+p.id+'"> '+esc(p.name)+' (ID '+p.id+')</label>').join('')+'</div><p>'+esc(forgeT("Pages to protect:"))+'</p><div class="nvsforgeca-steps"></div><p><button type="button" class="button-link nvsforgeca-remove">'+esc(forgeT("Remove this course"))+'</button></p>';
    host.append(box);const parent=box.querySelector('.nvsforgeca-parent'),steps=box.querySelector('.nvsforgeca-steps');parent.value=c.parent||0;
    box.querySelectorAll('.nvsforgeca-products input').forEach(el=>el.checked=(c.products||[]).map(Number).includes(Number(el.value)));
    function render(ids=[]){const allowed=children(parent.value),saved=ids.map(Number);allowed.sort((a,b)=>{const ai=saved.indexOf(a.id),bi=saved.indexOf(b.id);return (ai<0?999999:ai)-(bi<0?999999:bi)});steps.innerHTML=allowed.length?allowed.map(p=>'<div class="nvsforgeca-step"><label><input type="checkbox" name="courses['+n+'][pages][]" value="'+p.id+'" '+(saved.includes(p.id)?'checked':'')+'> '+esc(p.title)+' (ID '+p.id+')</label>'+controls()+'</div>').join(''):esc(forgeT("Select a parent page with child pages."));}
    render(c.pages||[]);
    const heading=box.querySelector(".nvsforgeca-course-head"), title=heading.querySelector('h3')||heading;
    const details=document.createElement('details'), summary=document.createElement('summary'), body=document.createElement('div');
    details.className='forge-course-details'; body.className='forge-course-body';
    const updateTitle=()=>{const option=parent.selectedOptions[0];summary.textContent=Number(parent.value)&&option?option.textContent:esc(forgeT("Course"));};
    updateTitle(); parent.addEventListener('change',updateTitle);
    details.open=!Number(parent.value);
    details.append(summary,body);
    heading.before(details); title.remove();
    heading.querySelector(".nvsforgeca-order-controls").classList.add("forge-course-order");
    body.append(heading);
    while(details.nextSibling)body.append(details.nextSibling);
    parent.addEventListener('change',()=>render([]));box.querySelector('.nvsforgeca-remove').addEventListener('click',()=>box.remove());
   }
   host.addEventListener('click',function(e){const btn=e.target.closest('.nvsforgeca-up,.nvsforgeca-down');if(!btn)return;const item=btn.closest('.nvsforgeca-step')||btn.closest('.nvsforgeca-course');if(!item)return;const container=item.parentElement;if(btn.classList.contains('nvsforgeca-up')){const prev=item.previousElementSibling;if(prev)container.insertBefore(item,prev);}else{const next=item.nextElementSibling;if(next)container.insertBefore(next,item);}});
   (data.courses||[]).forEach(add);if(!data.courses.length)add();document.getElementById('nvsforgeca-add').addEventListener('click',()=>add());
   host.closest('form').addEventListener('submit',function(){host.querySelectorAll(':scope > .nvsforgeca-course').forEach((box,i)=>{const field=document.createElement('input');field.type='hidden';field.name=box.querySelector('.nvsforgeca-parent').name.replace('[parent]','[order]');field.value=i;box.appendChild(field);});});
  });

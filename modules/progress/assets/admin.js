var forgeT = k => (window.forgeAdminDictionary)[k] || k;

        document.addEventListener('DOMContentLoaded',()=>{
          const pages=window.nvsforgecpPages||[],courses=window.nvsforgecpCourses||[],host=document.getElementById('nvsforgecp-admin-courses');
          const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
          let count=0;
          function descendants(id){
            const ids=new Set([Number(id)]);let changed=true;
            while(changed){changed=false;pages.forEach(p=>{if(ids.has(p.parent)&&!ids.has(p.id)){ids.add(p.id);changed=true}})}
            return pages.filter(p=>ids.has(p.id));
          }
          function add(config={}){
            const n=count++,box=document.createElement('section');box.className='nvsforgecp-admin-course';
            box.innerHTML='<h2>'+esc(forgeT("Course"))+'</h2><p><label>'+esc(forgeT("Parent page:"))+' <select name="courses['+n+'][parent]" class="nvsforgecp-parent"><option value="">'+esc(forgeT("Select"))+'</option>'+pages.map(p=>'<option value="'+p.id+'">'+esc(p.title)+' (ID '+p.id+')</option>').join('')+'</select></label></p><p>'+esc(forgeT("Select the pages to track and use the arrows to reorder them:"))+'</p><div class="nvsforgecp-admin-parent-step"></div><div class="nvsforgecp-admin-steps"></div><p><button type="button" class="button-link-delete nvsforgecp-remove">'+esc(forgeT("Remove this course"))+'</button></p>';
            host.append(box);const sel=box.querySelector('select'),steps=box.querySelector('.nvsforgecp-admin-steps'),parentStep=box.querySelector('.nvsforgecp-admin-parent-step');
            sel.value=config.parent||'';
            function render(selected=[]){
              const parentId=Number(sel.value);
              parentStep.innerHTML=sel.value?'<p><label><input type="checkbox" name="courses['+n+'][steps][]" value="'+parentId+'" '+(selected.map(Number).includes(parentId)?'checked':'')+'> '+esc(forgeT("Require completion of the parent course page"))+'</label></p><p class="description">'+esc(forgeT("Include the parent page in overall course progress."))+'</p>':'';
              const allowed=descendants(sel.value).filter(p=>p.id!==parentId),map=new Map(allowed.map(p=>[p.id,p]));
              const order=selected.map(Number).filter(id=>map.has(id));
              allowed.forEach(p=>{if(!order.includes(p.id))order.push(p.id)});
              steps.innerHTML='';
              if(!sel.value){steps.textContent=esc(forgeT("Select a parent page."));return}
              if(!allowed.length){steps.textContent=esc(forgeT("No child pages found."));return}
              order.forEach(id=>{
                const p=map.get(id),row=document.createElement('div');row.className='nvsforgecp-admin-step';
                row.innerHTML='<label><input type="checkbox" name="courses['+n+'][steps][]" value="'+id+'" '+(selected.map(Number).includes(id)?'checked':'')+'> '+esc(p.title)+' (ID '+id+')</label><button type="button" class="button nvsforgecp-up">↑</button><button type="button" class="button nvsforgecp-down">↓</button>';
                steps.append(row);
              });
            }
            render(config.steps||[]);
    const heading=box.querySelector("h2"), title=heading.querySelector('h3')||heading;
    const details=document.createElement('details'), summary=document.createElement('summary'), body=document.createElement('div');
    details.className='forge-course-details'; body.className='forge-course-body';
    const updateTitle=()=>{const option=sel.selectedOptions[0];summary.textContent=Number(sel.value)&&option?option.textContent:esc(forgeT("Course"));};
    updateTitle(); sel.addEventListener('change',updateTitle);
    details.open=!Number(sel.value);
    title.replaceWith(details); details.append(summary,body);
    while(details.nextSibling){const next=details.nextSibling;body.append(next);}
    
            sel.addEventListener('change',()=>render([]));
            box.querySelector('.nvsforgecp-remove').addEventListener('click',()=>box.remove());
            steps.addEventListener('click',e=>{
              const btn=e.target.closest('button');if(!btn)return;
              const row=btn.closest('.nvsforgecp-admin-step');
              if(btn.classList.contains('nvsforgecp-up')&&row.previousElementSibling)steps.insertBefore(row,row.previousElementSibling);
              if(btn.classList.contains('nvsforgecp-down')&&row.nextElementSibling)steps.insertBefore(row.nextElementSibling,row);
            });
          }
          courses.forEach(add);
          document.getElementById('nvsforgecp-add').addEventListener('click',()=>add());
          if(!courses.length)add();
        });

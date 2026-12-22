'use strict';
const form=document.getElementById('xlsx-upload');
if(form)form.addEventListener('submit',async e=>{
  e.preventDefault();
  const files=Array.from(document.getElementById('xlsx-files').files);
  const target=document.getElementById('xlsx-results'),button=form.querySelector('button');
  button.disabled=true;target.replaceChildren();
  for(let i=0;i<files.length;i++){
    const file=files[i],line=document.createElement('p');target.append(line);
    line.textContent=`[${i+1}/${files.length}] ${file.name} - загрузка…`;
    const data=new FormData();data.append('_csrf',form.querySelector('[name="_csrf"]').value);data.append('action','import_ajax');data.append('xlsx[]',file);
    try{
      const response=await fetch('?page=imports',{method:'POST',body:data,credentials:'same-origin'});
      const rows=await response.json(),r=rows[0];
      if(!r||!r.ok)throw Error(r?.error||'Ошибка загрузки');
      line.textContent=`${file.name} - ${r.duplicate?'уже загружен':r.supplier+': '+r.from+' - '+r.to+' ('+r.pairs+' остатков)'+(r.explicit?'':' · период по движениям')}`;
      line.className='chip green';
    }catch(err){line.textContent=file.name+' - '+err.message;line.className='chip amber';}
  }
  button.disabled=false;
  const refresh=document.createElement('a');refresh.href='?page=imports';refresh.textContent='Обновить таблицу поставщиков';target.append(refresh);
});

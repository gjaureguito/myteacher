(()=>{'use strict';
const body=document.body,button=document.querySelector('.mt-sidebar-toggle'),sidebar=document.getElementById('mt-sidebar'),backdrop=document.querySelector('[data-sidebar-close]');if(!button||!sidebar)return;
const mobile=()=>matchMedia('(max-width:760px)').matches;
const refresh=()=>{const open=mobile()?body.classList.contains('mt-sidebar-mobile-open'):!body.classList.contains('mt-sidebar-collapsed');button.setAttribute('aria-expanded',String(open));if(backdrop)backdrop.hidden=!(mobile()&&open);};
try{if(localStorage.getItem('mt_sidebar_collapsed')==='1')body.classList.add('mt-sidebar-collapsed');}catch(e){}
function closeMobile(){body.classList.remove('mt-sidebar-mobile-open');refresh();button.focus();}
button.addEventListener('click',()=>{if(mobile()){body.classList.toggle('mt-sidebar-mobile-open');}else{body.classList.toggle('mt-sidebar-collapsed');try{localStorage.setItem('mt_sidebar_collapsed',body.classList.contains('mt-sidebar-collapsed')?'1':'0');}catch(e){}}refresh();});
backdrop?.addEventListener('click',closeMobile);
document.addEventListener('keydown',event=>{if(event.key==='Escape'&&body.classList.contains('mt-sidebar-mobile-open'))closeMobile();});
window.addEventListener('resize',()=>{body.classList.remove('mt-sidebar-mobile-open');refresh();});
refresh();

const search=document.getElementById('mt-side-search');
const searchStatus=document.getElementById('mt-side-search-status');
if(search&&searchStatus){
  const books=sidebar.querySelector('[data-side-group="books"]');
  const levels=[...sidebar.querySelectorAll('.mt-side-level')];
  const initialBooksOpen=books?.open??false;
  const initialLevelOpen=new Map(levels.map(level=>[level,level.open]));
  const levelRows=levels.map(level=>({level,items:[...level.querySelectorAll('ol li')]}));
  const normalize=value=>value.normalize('NFD').replace(/[\\u0300-\\u036f]/g,'').toLocaleLowerCase('es');
  const filterLessons=()=>{
    const query=normalize(search.value.trim());
    let total=0;
    for(const group of levelRows){
      let matches=0;
      for(const item of group.items){
        const link=item.querySelector('a');
        const visible=!query||normalize(link?.textContent||'').includes(query);
        item.hidden=!visible;
        if(visible)matches++;
      }
      total+=matches;
      group.level.hidden=Boolean(query)&&matches===0;
      group.level.open=query?matches>0:(initialLevelOpen.get(group.level)??false);
    }
    if(books)books.open=query?true:initialBooksOpen;
    searchStatus.textContent=query
      ?(total===0?'No encontramos lecciones. Probá con otra palabra.':(total===1?'1 lección encontrada.':total+' lecciones encontradas.'))
      :'Filtra los capítulos del menú por título o tema.';
  };
  search.addEventListener('input',filterLessons);
  search.addEventListener('keydown',event=>{
    if(event.key==='Escape'&&search.value){search.value='';filterLessons();}
  });
}
})();

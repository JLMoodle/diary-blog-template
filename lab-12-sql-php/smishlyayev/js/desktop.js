const desk = document.querySelector('#desk');
const files = [...desk.querySelectorAll('.file')];
const search = document.querySelector('.search');
const categoriesMenu = document.querySelector('.categories');
const context = document.querySelector('#context');
const windows = document.querySelector('#windows');
const desktop = matchMedia('(min-width:761px)');
const clamp = (value,max) => Math.max(0,Math.min(value,max));
let layer = 5;
let positions = {};
try { positions = JSON.parse(localStorage.getItem('diary11.positions')) || {}; } catch {}
function layout() {
    desk.classList.toggle('ready', desktop.matches);
    for (const panel of windows.children) {
        panel.style.left = clamp(panel.offsetLeft, innerWidth - panel.offsetWidth) + 'px';
        panel.style.top = clamp(panel.offsetTop, innerHeight - panel.querySelector('.bar').offsetHeight) + 'px';
    }
    if (!desktop.matches) {
        desk.style.height = '';
        files.forEach(file => { file.style.left = ''; file.style.top = ''; });
        return;
    }
    const cols = Math.max(2, Math.floor((desk.clientWidth - 150) / 160));
    desk.style.height = Math.max(innerHeight-desk.offsetTop,Math.ceil((files.length-1)/cols)*168+100)+'px';
    files.forEach((file,i) => {
        const maxX=desk.clientWidth-file.offsetWidth, maxY=desk.clientHeight-file.offsetHeight;
        const col=(i-1)%cols, row=Math.floor((i-1)/cols);
        const x=i===0?maxX-18:22+col*(maxX-100)/cols+(row%2)*31;
        const y=i===0?15:40+row*165+(col%3)*45;
        const point=positions[file.dataset.key];
        file.style.left=clamp(point?point.x*maxX:x,maxX)+'px';
        file.style.top=clamp(point?point.y*maxY:y,maxY)+'px';
    });
}
function drag(handle,target,limits,finish,enabled=()=>true) {
    let suppress=false;
    handle.addEventListener('pointerdown',start=>{
        if(start.button!==0||!enabled()||start.target.closest('.bar button'))return;
        const x=target.offsetLeft,y=target.offsetTop;
        suppress=false;
        function move(e){
            if(e.pointerId!==start.pointerId)return;
            const dx=e.clientX-start.clientX,dy=e.clientY-start.clientY;
            if(!suppress && Math.hypot(dx,dy)<5)return;
            suppress=true;
            handle.setPointerCapture(e.pointerId);
            const [w,h]=limits();
            target.style.left=clamp(x+dx,w)+'px';target.style.top=clamp(y+dy,h)+'px';
        }
        function end(e){
            if(e.pointerId!==start.pointerId)return;
            window.removeEventListener('pointermove',move);window.removeEventListener('pointerup',end);window.removeEventListener('pointercancel',end);
            if(suppress && finish)finish();
        }
        window.addEventListener('pointermove',move);window.addEventListener('pointerup',end);window.addEventListener('pointercancel',end);
    });
    handle.addEventListener('dragstart',e=>e.preventDefault());
    handle.addEventListener('click',e=>{if(suppress){suppress=false;e.preventDefault();e.stopImmediatePropagation();}},true);
}
function openFile(file,trigger) {
    let panel=document.getElementById('win-'+file.dataset.key);
    if(!panel){
        panel=document.createElement('section');panel.className='window';panel.tabIndex=-1;panel.id='win-'+file.dataset.key;
        panel.setAttribute('role','dialog');panel.setAttribute('aria-label',trigger.textContent.trim());
        const bar=document.createElement('div');bar.className='bar';
        const close=document.createElement('button');close.textContent='×';close.setAttribute('aria-label','Закрыть окно');
        const dismiss=()=>{panel.remove();trigger.focus();};close.onclick=dismiss;
        panel.onkeydown=e=>{if(e.key==='Escape')dismiss();};
        bar.append(close,document.createTextNode(trigger.textContent.trim()));
        const paper=document.createElement('div');paper.className='paper';paper.append(file.querySelector('template').content.cloneNode(true));
        panel.append(bar,paper);windows.append(panel);
        const offset=(windows.children.length-1)%6*24;
        panel.style.left=clamp(innerWidth*.24+offset,innerWidth-panel.offsetWidth)+'px';
        panel.style.top=clamp(82+offset,innerHeight-panel.offsetHeight)+'px';
        panel.onpointerdown=()=>panel.style.zIndex=++layer;
        drag(bar,panel,()=>[innerWidth-panel.offsetWidth,innerHeight-bar.offsetHeight]);
    }
    panel.style.zIndex=++layer;panel.focus();
}
files.forEach(file=>{
    const trigger=file.querySelector('.open');
    drag(trigger,file,()=>[desk.clientWidth-file.offsetWidth,desk.clientHeight-file.offsetHeight],()=>{
        positions[file.dataset.key]={x:file.offsetLeft/Math.max(1,desk.clientWidth-file.offsetWidth),y:file.offsetTop/Math.max(1,desk.clientHeight-file.offsetHeight)};
        try{localStorage.setItem('diary11.positions',JSON.stringify(positions));}catch{}
    },()=>desktop.matches);
    trigger.onclick=e=>{if(e.ctrlKey||e.metaKey)return;e.preventDefault();openFile(file,trigger);};
});
desk.addEventListener('contextmenu',e=>{
    const file=e.target.closest('.file');
    if(file?.classList.contains('about'))return;
    e.preventDefault();context.replaceChildren();
    const links=file?[...file.querySelectorAll('nav a')]:[document.querySelector('#new-post')];
    for(const link of links){
        const item = link.cloneNode(true);
        item.removeAttribute('id');
        context.append(item);
    }
    context.hidden=false;
    context.style.left=clamp(e.clientX,innerWidth-context.offsetWidth)+'px';
    context.style.top=clamp(e.clientY,innerHeight-context.offsetHeight)+'px';
    context.firstElementChild.focus();
});
document.addEventListener('pointerdown',e=>{
    if(!context.contains(e.target))context.hidden=true;
    document.querySelectorAll('.actions[open]').forEach(menu=>{if(!menu.contains(e.target))menu.open=false;});
    if(!categoriesMenu.contains(e.target)) categoriesMenu.open=false;
    if(!search.contains(e.target))search.open=false;
});
search.ontoggle=()=>{if(search.open)search.querySelector('[type=search]').focus();};
document.addEventListener('keydown',e=>{
    if(e.key==='Escape' && categoriesMenu.open){categoriesMenu.open=false;categoriesMenu.querySelector('summary').focus();}
    if(e.key==='Escape'){context.hidden=true;if(search.open){search.open=false;search.querySelector('summary').focus();}}
});
layout();window.addEventListener('resize',layout);

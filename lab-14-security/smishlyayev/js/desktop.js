const desk = document.querySelector('#posts');
const account = document.querySelector('.account');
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
    const files = [...desk.querySelectorAll('.file')];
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
let draggedHandle = null;
function beginDrag(start, handle, target, limits, finish) {
    if (start.button !== 0 || !start.isPrimary) return;
    const x = target.offsetLeft, y = target.offsetTop;
    draggedHandle = null;
    function move(event) {
        if (event.pointerId !== start.pointerId) return;
        const dx = event.clientX - start.clientX, dy = event.clientY - start.clientY;
        if (!draggedHandle && Math.hypot(dx, dy) < 5) return;
        draggedHandle = handle;
        if (handle.isConnected) handle.setPointerCapture(event.pointerId);
        const [width, height] = limits();
        target.style.left = clamp(x + dx, width) + 'px';
        target.style.top = clamp(y + dy, height) + 'px';
    }
    function end(event) {
        if (event.pointerId !== start.pointerId) return;
        window.removeEventListener('pointermove', move);
        window.removeEventListener('pointerup', end);
        window.removeEventListener('pointercancel', end);
        if (draggedHandle && finish) finish();
    }
    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', end);
    window.addEventListener('pointercancel', end);
}
function openFile(file,trigger) {
    let panel=document.getElementById('win-'+file.dataset.key);
    if(!panel){
        panel=document.createElement('section');panel.className='window';panel.tabIndex=-1;panel.id='win-'+file.dataset.key;
        panel.setAttribute('role','dialog');panel.setAttribute('aria-label',trigger.textContent.trim());
        const bar=document.createElement('div');bar.className='bar';
        const close=document.createElement('button');close.textContent='×';close.setAttribute('aria-label','Закрыть окно');
        const dismiss=()=>{panel.remove();(trigger.isConnected ? trigger : search.querySelector('summary')).focus();};close.onclick=dismiss;
        panel.onkeydown=e=>{if(e.key==='Escape')dismiss();};
        bar.append(close,document.createTextNode(trigger.textContent.trim()));
        const paper=document.createElement('div');paper.className='paper';paper.append(file.querySelector('template').content.cloneNode(true));
        panel.append(bar,paper);windows.append(panel);
        const offset=(windows.children.length-1)%6*24;
        panel.style.left=clamp(innerWidth*.24+offset,innerWidth-panel.offsetWidth)+'px';
        panel.style.top=clamp(82+offset,innerHeight-panel.offsetHeight)+'px';
        panel.onpointerdown=()=>panel.style.zIndex=++layer;
        bar.onpointerdown = event => {
            if (!event.target.closest('button')) beginDrag(event,bar,panel,()=>[innerWidth-panel.offsetWidth,innerHeight-bar.offsetHeight]);
        };
    }
    panel.style.zIndex=++layer;panel.focus();
}
desk.addEventListener('pointerdown', event => {
    const handle = event.target.closest('[data-action="open"]');
    if (!handle || !desktop.matches) return;
    const file = handle.closest('.file');
    const limits = () => [desk.clientWidth-file.offsetWidth, desk.clientHeight-file.offsetHeight];
    beginDrag(event, handle, file, limits, () => {
        const [w,h] = limits();
        positions[file.dataset.key] = {x:file.offsetLeft/Math.max(1,w), y:file.offsetTop/Math.max(1,h)};
        try { localStorage.setItem('diary11.positions', JSON.stringify(positions)); } catch {}
    });
});
desk.addEventListener('dragstart', event => event.preventDefault());
desk.addEventListener('click', event => {
    const action = event.target.closest('[data-action]');
    if (!action || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if (action.dataset.action === 'open') {
        event.preventDefault();
        if (draggedHandle !== action || event.detail === 0) openFile(action.closest('.file'), action);
        draggedHandle = null;
    }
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
    if (!account.contains(e.target)) account.open = false;
    if(!context.contains(e.target))context.hidden=true;
    document.querySelectorAll('.actions[open]').forEach(menu=>{if(!menu.contains(e.target))menu.open=false;});
    if(!categoriesMenu.contains(e.target)) categoriesMenu.open=false;
    if(!search.contains(e.target))search.open=false;
});
search.ontoggle=()=>{if(search.open)search.querySelector('[type=search]').focus();};
document.addEventListener('keydown',e=>{
    if(e.key==='Escape' && account.open){account.open=false;account.querySelector('summary').focus();}
    if(e.key==='Escape' && categoriesMenu.open){categoriesMenu.open=false;categoriesMenu.querySelector('summary').focus();}
    if(e.key==='Escape'){context.hidden=true;if(search.open){search.open=false;search.querySelector('summary').focus();}}
});
let frame = 0;
function scheduleLayout() {
    if (!frame) frame = requestAnimationFrame(() => { frame = 0; layout(); });
}
layout();
window.addEventListener('resize', scheduleLayout);

const form = search.querySelector('form');
const input = form.elements.q;
const pagination = document.querySelector('#pagination');
const about = desk.querySelector('.about');
let timer;
let pending;

function formUrl() {
    const url = new URL('index.php', location.href);
    url.search = new URLSearchParams(new FormData(form));
    return url;
}

async function refresh(url, historyMode = 'pushState') {
    clearTimeout(timer);
    pending?.abort();
    const request = new AbortController();
    pending = request;
    try {
        const response = await fetch(url, {
            headers: {'X-Diary-View': 'posts'}, cache: 'no-store', signal: request.signal
        });
        if (!response.ok) throw new Error('HTTP ' + response.status);
        const fragment = document.createRange().createContextualFragment(await response.text());
        if (request.signal.aborted) return;
        const pager = fragment.querySelector('.pager');
        pagination.replaceChildren(...(pager ? [pager] : []));
        desk.replaceChildren(about, fragment);
        const category = url.searchParams.get('category') || '';
        form.elements.category.value = category;
        input.value = url.searchParams.get('q') || '';
        for (const link of categoriesMenu.querySelectorAll('li a')) {
            const target = new URL(link.href);
            target.searchParams.set('q', input.value);
            link.href = target;
        }
        context.hidden = true;
        if (historyMode && url.href !== location.href) history[historyMode](null, '', url);
        layout();
    } catch (error) {
        if (!request.signal.aborted) location.assign(url);
    }
}
input.addEventListener('input', () => {
    pending?.abort();
    clearTimeout(timer);
    timer = setTimeout(() => refresh(formUrl(), 'replaceState'), 300);
});
form.addEventListener('submit', event => {
    event.preventDefault();
    refresh(formUrl());
});
form.addEventListener('change', event => {
    if (event.target.name === 'category') refresh(formUrl());
});
document.addEventListener('click', event => {
    const link = event.target.closest('.widget li a, .reset, .pager a, .empty a, .search a[href="index.php"]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const url = new URL(link.href);
    if (link.closest('.widget li')) url.searchParams.set('q', input.value);
    categoriesMenu.open = false;
    refresh(url);
});
window.addEventListener('popstate', () => refresh(new URL(location.href), null));

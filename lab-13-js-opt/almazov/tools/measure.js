/**
 * tools/measure.js — измерение «до/после» для лабы 13 (Node.js + jsdom, НЕ браузерный Performance).
 * Запуск (сервер и БД уже работают):  node tools/measure.js http://localhost:8013
 * Считает: число обработчиков событий, DOM-узлов, операций вставки в DOM и запросов к серверу.
 */
const { JSDOM } = require('jsdom');
const fs = require('fs');
const path = require('path');

const base = process.argv[2] || 'http://localhost:8013';
const typed = process.argv[3] || 'phpmy';

async function run(label, scriptPath) {
  const html = await (await fetch(base + '/index.php')).text();
  const dom = new JSDOM(html.replace(/<script src="[^"]*main\.js"[^>]*><\/script>/, ''),
    { url: base + '/', runScripts: 'outside-only', pretendToBeVisual: true });
  const { window } = dom;

  const stats = { listeners: 0, requests: 0, insertions: 0, renders: 0 };
  const originalAdd = window.EventTarget.prototype.addEventListener;
  window.EventTarget.prototype.addEventListener = function (...args) { stats.listeners++; return originalAdd.apply(this, args); };
  window.fetch = (url, options) => { stats.requests++; return fetch(new URL(url, base + '/'), { signal: options && options.signal }); };
  window.navigator.clipboard = undefined;

  const container = window.document.getElementById('posts-container');
  const observer = new window.MutationObserver((records) => {
    for (const record of records) if (record.addedNodes.length) stats.insertions += record.addedNodes.length;
    stats.renders += records.length;
  });
  observer.observe(container, { childList: true, subtree: false });

  const inline = html.match(/<script>(window\.DIARY[^<]*)<\/script>/);   // настройки страницы (адрес API)
  if (inline) window.eval(inline[1]);
  window.eval(fs.readFileSync(scriptPath, 'utf8'));
  const afterInit = stats.listeners;
  stats.insertions = 0; stats.renders = 0;

  // «пользователь печатает» запрос по букве каждые 60 мс (быстрее, чем debounce 300 мс)
  const input = window.document.getElementById('search-input');
  const startRequests = stats.requests;
  for (let i = 1; i <= typed.length; i++) {
    input.value = typed.slice(0, i);
    input.dispatchEvent(new window.Event('input', { bubbles: true }));
    await new Promise((r) => setTimeout(r, 60));
  }
  await new Promise((r) => setTimeout(r, 900));              // ждём debounce и ответы сервера
  // Поиск по префиксу, который есть в базе, чтобы получить карточки и сравнить работу с DOM
  input.value = 'про';
  stats.insertions = 0; stats.renders = 0;
  input.dispatchEvent(new window.Event('input', { bubbles: true }));
  await new Promise((r) => setTimeout(r, 900));

  return {
    label,
    'обработчиков после загрузки': afterInit,
    [`запросов при наборе «${typed}»`]: stats.requests - startRequests - 1,
    'DOM-узлов в документе после выдачи': window.document.querySelectorAll('*').length,
    'карточек в выдаче': container.querySelectorAll('.post').length,
    'операций изменения контейнера за рендер': stats.renders,
    'узлов вставлено в DOM за рендер': stats.insertions,
  };
}

(async () => {
  const before = await run('ДО', path.join(__dirname, 'main.before.js'));
  const after = await run('ПОСЛЕ', path.join(__dirname, '..', 'js', 'main.js'));
  console.table([before, after]);
  process.exit(0);
})();

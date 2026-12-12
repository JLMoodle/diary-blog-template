#!/usr/bin/env python3
"""
tools/measure.py — замеры «до/после» для лабы 13.

Сравнивает tools/main-naive.js («до») и js/main.js («после») в настоящем Chrome:
  1) сколько обработчиков событий навешено после загрузки страницы;
  2) сколько запросов к api/posts.php уходит при наборе «phpmy» и «теннис»;
  3) сколько записей в DOM-мутаций и сколько мс занимает вывод 500 карточек.

Запуск (из папки лабы, сервер PHP и MySQL уже работают на localhost:8000):
    pip install playwright && playwright install chromium
    python3 tools/measure.py http://localhost:8000
"""
import asyncio
import pathlib
import sys

from playwright.async_api import async_playwright

BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://localhost:8000').rstrip('/')
ROOT = pathlib.Path(__file__).resolve().parent.parent
NAIVE = (ROOT / 'tools' / 'main-naive.js').read_text(encoding='utf-8')

COUNT_LISTENERS = """
window.__listeners = 0;
const orig = EventTarget.prototype.addEventListener;
EventTarget.prototype.addEventListener = function (...args) {
  window.__listeners++;
  return orig.apply(this, args);
};
"""

BENCH_RENDER = """
async (variant) => {
  const posts = Array.from({length: 500}, (_, i) => ({
    id: i + 1, title: 'Запись ' + i, excerpt: 'Краткий текст ' + i, content: 'Полный текст записи ' + i,
    created_at: '2026-12-01 10:00:00', category_name: 'Учёба', author_name: 'aliev'
  }));
  const target = document.getElementById('posts-container');
  const observer = new MutationObserver(() => {});
  observer.observe(target, {childList: true, subtree: true, attributes: true, characterData: true});
  const t0 = performance.now();
  if (variant === 'naive') { renderPostsNaive(posts); } else { renderPosts(target, posts); }
  const ms = performance.now() - t0;
  const mutations = observer.takeRecords().length;
  observer.disconnect();
  return {ms: Math.round(ms * 10) / 10, mutations, nodes: target.querySelectorAll('*').length};
}
"""


async def run(browser, variant):
    context = await browser.new_context()
    page = await context.new_page()
    await page.add_init_script(COUNT_LISTENERS)

    if variant == 'naive':
        async def swap(route):
            await route.fulfill(body=NAIVE, content_type='application/javascript')
        await page.route('**/js/main.js', swap)

    requests = []
    page.on('request', lambda r: requests.append(r.url) if '/api/posts.php' in r.url else None)

    await page.goto(BASE + '/index.php', wait_until='load')
    listeners = await page.evaluate('window.__listeners')

    result = {'listeners': listeners}
    for word in ('phpmy', 'теннис'):
        requests.clear()
        await page.fill('#search-input', '')
        await page.wait_for_timeout(600)
        requests.clear()
        await page.click('#search-input')
        await page.keyboard.type(word, delay=100)  # ~10 символов в секунду
        await page.wait_for_timeout(1200)
        result['requests_' + word] = len(requests)

    await page.goto(BASE + '/index.php', wait_until='load')
    result['render'] = await page.evaluate(BENCH_RENDER, variant)
    await context.close()
    return result


async def main():
    async with async_playwright() as p:
        browser = await p.chromium.launch(args=['--no-sandbox'])
        before = await run(browser, 'naive')
        after = await run(browser, 'optimized')
        await browser.close()

    print('| Показатель | до | после |')
    print('|---|---|---|')
    print(f"| Обработчиков событий после загрузки | {before['listeners']} | {after['listeners']} |")
    print(f"| Запросов к API при наборе «phpmy» | {before['requests_phpmy']} | {after['requests_phpmy']} |")
    print(f"| Запросов к API при наборе «теннис» | {before['requests_теннис']} | {after['requests_теннис']} |")
    print(f"| Вывод 500 карточек, мс | {before['render']['ms']} | {after['render']['ms']} |")
    print(f"| DOM-мутаций при выводе 500 карточек | {before['render']['mutations']} | {after['render']['mutations']} |")
    print(f"| Узлов в контейнере после вывода | {before['render']['nodes']} | {after['render']['nodes']} |")


asyncio.run(main())

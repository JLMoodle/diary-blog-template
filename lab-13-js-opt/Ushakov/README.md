# Лабораторная работа №13 — Оптимизация JavaScript: делегирование, debounce, Virtual DOM (вручную)

## Как работать в этой лабе (общий репозиторий группы)

В этой папке `lab-13-js-opt/` вы создаёте свою подпапку по фамилии и ведёте код только в ней.

1. Перед началом работы забрать чужие правки: `git pull --rebase`.
2. Создать свою подпапку: `mkdir lab-13-js-opt/<Фамилия>` (латиницей, например `kimsan`).
3. Скопировать скелет лабы **целой папкой** в свою подпапку, чтобы не сломались
   относительные пути (`css/`, `js/`, `data/`, `includes/`).
4. Правите только своё; чужие подпапки и скелеты не трогайте.
5. Сдача лабы — см. раздел «Как отправить» в конце этого файла.


**Тема:** сделать интерфейс быстрее и проще не «кнопками-кнопками», а инженерно:
меньше обработчиков, меньше перерисовок, меньше запросов.

## Чек-лист

- [ ] **Делегирование событий:** один `addEventListener` на `#posts` вместо обработчика на
      каждой карточке/кнопке; используется `e.target.closest('[data-action]')`.
- [ ] **Debounce** для поля поиска/живого фильтра (300 мс) — не дёргаем сервер на каждую букву.
- [ ] **Троттлинг** для scroll/resize (requestAnimationFrame) — не спамим расчёты.
- [ ] Рендер через `DocumentFragment` и минимум касаний DOM (без `container.innerHTML +=`).
- [ ] `script` — с `defer`, картинки — `loading="lazy"`.
- [ ] В `README.md` модуля описано: что было «до», что стало «после» (счётчики = число
      обработчиков, число DOM-узлов, число запросов при наборе «phpmy»).

## Теория + документация

- **Делегирование:** события всплывают от цели к документу; один слушатель на родителе
  ловит клики по всем детям, включая **добавленные позже**. 
  https://learn.javascript.ru/event-delegation
- `Event.target` — где реально кликнули; `closest('[data-action]')` — ближайший предок с
  этим атрибутом. https://developer.mozilla.org/en-US/docs/Web/API/Element/closest
- **Debounce** — функция выполнится, только когда ввод «успокоился»:
  https://learn.javascript.ru/task/debounce (готовых библиотек не используем — делаем руками)
- **Throttle через `requestAnimationFrame`**: https://developer.mozilla.org/en-US/docs/Web/API/Window/requestAnimationFrame
- **DocumentFragment** — «черновик» в памяти; вставить за один раз:
  https://developer.mozilla.org/en-US/docs/Web/API/DocumentFragment
- **`defer` / `async`**: https://developer.mozilla.org/en-US/docs/Web/HTML/Element/script
- **`loading="lazy"`**: https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Attributes/loading
- Почему это важно — Web Vitals, LCP: https://web.dev/articles/lcp

## Как делать

1. Замените `document.querySelectorAll('.delete-btn').forEach(...)` одним обработчиком на
   контейнере (см. скелет `js/main.js` в этой папке).
2. Поле поиска: `searchInput.addEventListener('input', debounce(handler, 300))`.
3. Все карточки рендерьте через `fragment.append(createPostElement(post))` и один
   `container.replaceChildren(fragment)`.
4. Добавьте `defer` в `<script>` и `loading="lazy"` к картинкам.
5. В Chrome DevTools → Performance снимите «до/после» и запишите в README.

## Самопроверка

- Почему обработчик на старой карточке «не увидит» клик по карточке, добавленной после?
- `innerHTML +=` перерисовывает: что теряется, если на карточке был `<input>` с фокусом?
- Чем debounce отличается от throttle — приведите пример для каждого.
- Что будет, если убрать `defer` и положить скрипт перед `</body>`? (Равноценные, если DOM
  не используется до конца разбора; докажите.)

## Критерий «зачтено»

- Один обработчик на контейнер (делегирование), debounce на поиске, рендер фрагментом;
  в README есть замеры «до/после».

## Как отправить (протокол курса)

Сдача лабы = ваша подпапка `<Фамилия>/` в students **общего** репозитория.

```bash
git add lab-13-js-opt/<Фамилия>/
git commit -m "[lab-13] <Фамилия>: <что сделано>"
git pull --rebase
git push
```

Отправьте преподавателю одну строку: `Сдаю: lab-13` + ссылку на вашу папку
`https://github.com/JLMoodle/diary-blog-template/tree/students/lab-13-js-opt/<Фамилия>`.

> Ветка `main` — шаблон преподавателя, тег `v1.2` — актуальная версия; студенты их не изменяют.
> Студенты личные теги на сдачу не ставят.

### Сравнение «до» и «после»

| Метрика | До оптимизации | После оптимизации |
| --- | --- | --- |
| Число обработчиков на карточках/кнопках | По 1 на каждую кнопку/карточку (`3 × N`) | `1` делегированный обработчик на `#posts` |
| Операций вставки в DOM при рендере списка | `N` вызовов `container.append(...)` | `1` вызов `container.replaceChildren(fragment)` |
| Вызовов фильтрации/запросов при наборе `phpmy` | `5` (на каждую введённую букву) | `1` (после паузы `300 мс` через `debounce`) |
| Подключение скрипта `main.js` | Без отложенного выполнения (блокировка разбора HTML) | С атрибутом `defer` в `includes/footer.php` |
| Загрузка изображений превью | Обычная загрузка всех `<img>` сразу | Отложенная загрузка через `loading="lazy"` в `index.php` |
| `Largest Contentful Paint (LCP)` | Не фиксировался до правок | `1.32 s` (good, элемент `p`) |
| `Cumulative Layout Shift (CLS)` | Не фиксировался до правок | `0` (good) |
| Загрузка `index.php?q=phpmy` (`Network`) | Не фиксировалась до правок | `281 ms`, `2.8 kB`, статус `200` |

### Фактические замеры в Chrome DevTools (после оптимизации)

- **Performance (`Live metrics`):** `LCP = 1.32 s` (элемент `p`), `CLS = 0`.
- **Network (при запросе `phpmy`):**
  - `index.php?q=phpmy` — статус `200`, `2.8 kB`, `281 ms`
  - `style.css` — статус `200`, `5.5 kB`, `322 ms`
  - `main.js` — статус `200`, `9.2 kB`, `400 ms`
  - `posts.json` — статус `200`, `2.8 kB`, `232 ms` (инициатор `main.js:30`)
  - `favicon.ico` — статус `200`, `2.8 kB`, `424 ms`
<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function getPosts(): array
{
    return [
        [
            'id' => 1,
            'title' => 'Переход блога на серверный рендеринг PHP',
            'content' => 'Вынесли массив записей в PHP и собираем страницы из общих шаблонов через require.',
            'category' => 'study',
            'date' => '2026-12-14',
        ],
        [
            'id' => 2,
            'title' => 'Зачем нужна функция экранирования e()',
            'content' => 'Любой выводимый текст пропускаем через htmlspecialchars, чтобы символы кавычек и тегов не ломали разметку и не выполнялись как HTML.',
            'category' => 'js',
            'date' => '2026-12-12',
        ],
        [
            'id' => 3,
            'title' => 'Разница между require и include',
            'content' => 'Оба подключают файл, но require при ошибке останавливает выполнение скрипта с фатальной ошибкой, а include выдаёт предупреждение и продолжает работу.',
            'category' => 'notes',
            'date' => '2026-12-10',
        ],
        [
            'id' => 4,
            'title' => 'Запуск встроенного сервера PHP',
            'content' => 'Для локальной проверки поднимаем сервер командой php -S localhost:8000 -t . и открываем index.php в браузере.',
            'category' => 'study',
            'date' => '2026-12-08',
        ],
        [
            'id' => 5,
            'title' => 'Вывод списка записей циклом foreach',
            'content' => 'Перебираем массив постов в шаблоне и формируем карточки через короткие теги вывода <?= ... ?>.',
            'category' => 'life',
            'date' => '2026-12-06',
        ],
    ];
}

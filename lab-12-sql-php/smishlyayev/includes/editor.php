<?php
$choices = categories();
$values = $post ?? ['title'=>'', 'content'=>'', 'category_id'=>'', 'continuation'=>''];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyForm();
    foreach (['title','content','category_id','continuation'] as $key) $values[$key] = field($_POST, $key);
    if (!preg_match('/^.{3,200}$/us', $values['title'])) $errors[] = 'Заголовок должен содержать от 3 до 200 символов.';
    if (!preg_match('/^.{20}/us', $values['content'])) $errors[] = 'В тексте должно быть хотя бы 20 символов.';
    if (!isset($choices[$values['category_id']])) $errors[] = 'Выберите категорию.';
    if (strlen($values['content']) > 65535 || strlen($values['continuation']) > 65535) $errors[] = 'Текст слишком длинный.';
    if (!$errors) {
        $args = [$values['title'], $values['content'], $values['continuation'], $values['category_id'], $choices[$values['category_id']]['name']];
        if ($post) {
            $args[] = $post['id'];
            query('UPDATE posts SET title=?, content=?, continuation=?, category_id=?, category=? WHERE id=?', $args);
            $id = $post['id'];
        } else {
            $args[] = bin2hex(random_bytes(12));
            $args[] = 'smishlyayev';
            query("INSERT INTO posts (title,content,continuation,category_id,category,slug,user_id,status) VALUES (?,?,?,?,?,?,(SELECT id FROM users WHERE username=?),'published')", $args);
            $id = db()->lastInsertId();
        }
        redirectTo('view.php?id=' . $id);
    }
}
$title = $post ? 'Изменить запись' : 'Новая запись';
page($title);
?>
<main class="sheet"><h1><?= e($title) ?></h1>
<?php foreach ($errors as $error): ?><p role="alert"><?= e($error) ?></p><?php endforeach; ?>
<form method="post"><input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
<label>Заголовок<input name="title" required minlength="3" maxlength="200" value="<?= e($values['title']) ?>"></label>
<label>Категория<select name="category_id" required><option value="">Выберите категорию</option>
<?php foreach ($choices as $id=>$choice): ?><option value="<?= e($id) ?>" <?= (string)$values['category_id']===(string)$id?'selected':'' ?>><?= e($choice['name']) ?></option><?php endforeach; ?></select></label>
<label>Текст записи<textarea name="content" rows="5" minlength="20" required><?= e($values['content']) ?></textarea></label>
<label>Продолжение записи<textarea name="continuation" rows="3"><?= e($values['continuation']) ?></textarea></label>
<button>Сохранить</button> <a href="index.php">Отмена</a></form></main></body></html>

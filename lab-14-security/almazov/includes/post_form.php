<?php
/**
 * includes/post_form.php — общая форма добавления и редактирования.
 * Ожидает: $old (значения полей), $errors, $categoryMap, $submitLabel.
 * action="" — отправка на тот же адрес (вместе с ?id=… при редактировании).
 */
?>
<?php if ($errors): ?>
  <ul class="errors" role="alert">
    <?php foreach ($errors as $message): ?>
      <li><?= e($message) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<form class="post-form" action="" method="post" novalidate>
  <?php csrf_field(); ?>
  <div class="field">
    <label for="title">Заголовок</label>
    <input type="text" id="title" name="title" value="<?= e($old['title']) ?>" class="<?= isset($errors['title']) ? 'error' : '' ?>">
  </div>
  <div class="field">
    <label for="category_id">Категория</label>
    <select id="category_id" name="category_id" class="<?= isset($errors['category_id']) ? 'error' : '' ?>">
      <option value="">— выберите —</option>
      <?php foreach ($categoryMap as $id => $name): ?>
        <option value="<?= (int) $id ?>"<?= (string) $old['category_id'] === (string) $id ? ' selected' : '' ?>><?= e($name) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field">
    <label for="content">Текст</label>
    <textarea id="content" name="content" class="<?= isset($errors['content']) ? 'error' : '' ?>"><?= e($old['content']) ?></textarea>
  </div>
  <div class="field">
    <label for="status">Статус</label>
    <select id="status" name="status">
      <option value="published"<?= $old['status'] === 'published' ? ' selected' : '' ?>>Опубликовано</option>
      <option value="draft"<?= $old['status'] === 'draft' ? ' selected' : '' ?>>Черновик</option>
    </select>
  </div>
  <button type="submit"><?= e($submitLabel) ?></button>
</form>

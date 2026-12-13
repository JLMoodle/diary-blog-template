<?php
/**
 * posts/_form.php — общая часть форм add.php и edit.php (лаба 11).
 * Ожидает переменные: $old (значения полей), $errors, $submitLabel.
 */
?>
        <?php if (count($errors) > 0): ?>
          <div class="status is-error" role="alert">
            Запись не сохранена, исправьте ошибки:
            <ul>
              <?php foreach ($errors as $message): ?>
                <li><?= e($message) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form action="" method="post" novalidate data-validate>
          <?= csrf_field() ?>
          <div class="frm-row">
            <label for="title">Заголовок</label>
            <input type="text" id="title" name="title" value="<?= e($old['title']) ?>" required minlength="3" maxlength="200" data-msg="Заголовок — от 3 до 200 символов"<?= isset($errors['title']) ? ' class="invalid"' : '' ?>>
            <?php if (isset($errors['title'])): ?>
              <p class="error"><?= e($errors['title']) ?></p>
            <?php endif; ?>
          </div>

          <div class="frm-row">
            <label for="category">Категория</label>
            <select id="category" name="category" required data-msg="Выберите категорию"<?= isset($errors['category']) ? ' class="invalid"' : '' ?>>
              <option value="">— выберите категорию —</option>
              <?php foreach (getCategories() as $slug => $label): ?>
                <option value="<?= e($slug) ?>"<?= $old['category'] === $slug ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category'])): ?>
              <p class="error"><?= e($errors['category']) ?></p>
            <?php endif; ?>
          </div>

          <div class="frm-row">
            <label for="status">Статус</label>
            <select id="status" name="status">
              <?php foreach (getStatuses() as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $old['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="frm-row">
            <label for="content">Текст записи</label>
            <textarea id="content" name="content" rows="8" required minlength="20" data-msg="Текст — минимум 20 символов"<?= isset($errors['content']) ? ' class="invalid"' : '' ?>><?= e($old['content']) ?></textarea>
            <?php if (isset($errors['content'])): ?>
              <p class="error"><?= e($errors['content']) ?></p>
            <?php endif; ?>
          </div>

          <div class="form-buttons">
            <button type="submit"><?= e($submitLabel) ?></button>
            <a class="btn-link" href="index.php">Отмена</a>
          </div>
        </form>

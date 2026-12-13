/* ============================================================
   js/validate.js — клиентская проверка форм (лаба 15, Валентин Манахов).
   Формы с атрибутом data-validate проверяются до отправки через Constraint Validation API
   (required, minlength, maxlength, type=email) + data-match="#id" для «пароль ещё раз».
   Это только удобство: настоящая проверка всё равно выполняется на сервере.
   ============================================================ */
'use strict';

function fieldMessage(field) {
  const value = field.value;
  if (field.dataset.match) {
    const other = document.querySelector(field.dataset.match);
    if (other && value !== other.value) return field.dataset.msg || 'Значения не совпадают';
  }
  if (!field.checkValidity()) return field.dataset.msg || field.validationMessage;
  return '';
}

function showError(field, message) {
  const row = field.closest('.frm-row') || field.parentElement;
  const old = row.querySelector('.js-error');
  if (old) old.remove();
  field.removeAttribute('aria-invalid');
  if (message) {
    const p = document.createElement('p');
    p.className = 'error js-error';
    p.textContent = message;               // textContent: текст сообщения не может содержать разметку
    field.after(p);
    field.setAttribute('aria-invalid', 'true');
  }
}

document.querySelectorAll('form[data-validate]').forEach((form) => {
  const fields = form.querySelectorAll('input[required], select[required], textarea[required]');

  form.addEventListener('submit', (event) => {
    let firstBad = null;
    fields.forEach((field) => {
      const message = fieldMessage(field);
      showError(field, message);
      if (message && !firstBad) firstBad = field;
    });
    if (firstBad) {
      event.preventDefault();             // на сервер не отправляем, пока есть ошибки
      firstBad.focus();
    }
  });

  // после правки поле перепроверяется сразу
  fields.forEach((field) => field.addEventListener('blur', () => showError(field, fieldMessage(field))));
});

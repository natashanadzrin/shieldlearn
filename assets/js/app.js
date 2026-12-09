'use strict';

// ---- Mobile menu ----
const menuButton = document.querySelector('[data-menu-toggle]');
if (menuButton) {
  const setMenu = (open) => {
    document.body.classList.toggle('menu-open', open);
    menuButton.setAttribute('aria-expanded', String(open));
  };
  menuButton.addEventListener('click', () => {
    setMenu(!document.body.classList.contains('menu-open'));
  });
  document.querySelector('[data-menu-close]').addEventListener('click', () => setMenu(false));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && document.body.classList.contains('menu-open')) {
      setMenu(false);
      menuButton.focus();
    }
  });
}

// ---- Confirm dialog for forms with data-confirm-title ----
const dialog = document.getElementById('confirm-dialog');
if (dialog) {
  const okButton = dialog.querySelector('[data-confirm-ok]');
  let pendingForm = null;

  document.querySelectorAll('form[data-confirm-title]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      pendingForm = form;
      // textContent (not innerHTML), so names from the database stay plain text.
      dialog.querySelector('#confirm-title').textContent = form.dataset.confirmTitle;
      dialog.querySelector('#confirm-text').textContent = form.dataset.confirmText;
      okButton.textContent = form.dataset.confirmLabel;
      okButton.className = 'btn ' + form.dataset.confirmStyle;
      dialog.showModal();
    });
  });
  okButton.addEventListener('click', () => {
    okButton.disabled = true;
    pendingForm.submit(); // submit() does not fire the submit event again
  });
  dialog.querySelector('[data-confirm-cancel]').addEventListener('click', () => dialog.close());
}

// ---- Toast messages ----
document.querySelectorAll('[data-toast]').forEach((toast) => {
  toast.querySelector('[data-toast-close]').addEventListener('click', () => toast.remove());
  if (toast.classList.contains('toast-success')) {
    setTimeout(() => toast.remove(), 7000);
  }
});

// ---- "Select all" checkbox ----
const checkAll = document.querySelector('[data-check-all]');
if (checkAll) {
  const boxes = [...checkAll.form.querySelectorAll('input[type="checkbox"]:not([data-check-all]):not(:disabled)')];
  const sync = () => {
    const checked = boxes.filter((box) => box.checked).length;
    checkAll.checked = checked === boxes.length;
    checkAll.indeterminate = checked > 0 && checked < boxes.length;
  };
  checkAll.addEventListener('change', () => boxes.forEach((box) => { box.checked = checkAll.checked; }));
  boxes.forEach((box) => box.addEventListener('change', sync));
  sync();
}

// ---- Video upload: check the size first, and show that it is working ----
const uploadForm = document.querySelector('[data-upload-form]');
if (uploadForm) {
  const input = uploadForm.querySelector('input[type="file"]');
  input.addEventListener('change', () => {
    const file = input.files[0];
    const tooBig = file && file.size > Number(input.dataset.maxBytes);
    input.setCustomValidity(tooBig ? 'The video must be 100 MB or smaller.' : '');
    input.reportValidity();
  });
  uploadForm.addEventListener('submit', () => {
    const button = uploadForm.querySelector('button[type="submit"]');
    button.disabled = true;
    button.textContent = input.files.length ? 'Uploading…' : 'Saving…';
  });
}

// ---- Forms that must not be sent twice by a double click ----
document.querySelectorAll('form[data-submit-once]').forEach((form) => {
  form.addEventListener('submit', () => {
    form.querySelector('button[type="submit"]').disabled = true;
  });
});

// ---- Print buttons (reports) ----
document.querySelectorAll('[data-print]').forEach((button) => {
  button.addEventListener('click', () => window.print());
});

// Coming back with the Back button: make the buttons usable again.
window.addEventListener('pageshow', (event) => {
  if (event.persisted) {
    location.reload();
  }
});

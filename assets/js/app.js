'use strict';

// Users who ask their system for less motion get no count-ups or slide-outs.
// (app.css switches off the CSS animations for them in the same way.)
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ---- Light / dark theme switch ----
// theme.js has already applied the saved choice in <head>; this only handles the button.
document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
  const sync = () => {
    const dark = document.documentElement.dataset.theme === 'dark';
    button.setAttribute('aria-pressed', String(dark));
  };
  button.hidden = false;
  sync();
  button.addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    try {
      localStorage.setItem('shieldlearn-theme', next);
    } catch (error) {
      // Storage blocked: the theme still changes, it just is not remembered.
    }
    sync();
  });
});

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
    okButton.classList.add('is-loading');
    pendingForm.submit(); // submit() does not fire the submit event again
  });
  dialog.querySelector('[data-confirm-cancel]').addEventListener('click', () => dialog.close());
}

// ---- Toast messages: slide out when closed; success messages close by themselves ----
document.querySelectorAll('[data-toast]').forEach((toast) => {
  const close = () => {
    if (toast.classList.contains('is-leaving')) {
      return;
    }
    toast.classList.add('is-leaving');
    setTimeout(() => toast.remove(), reduceMotion ? 0 : 250);
  };
  toast.querySelector('[data-toast-close]').addEventListener('click', close);
  if (toast.classList.contains('toast-success')) {
    // Pause while the pointer or keyboard focus is on the message, so it can be read.
    let timer = setTimeout(close, 6000);
    const pause = () => clearTimeout(timer);
    const resume = () => { clearTimeout(timer); timer = setTimeout(close, 3000); };
    toast.addEventListener('mouseenter', pause);
    toast.addEventListener('focusin', pause);
    toast.addEventListener('mouseleave', resume);
    toast.addEventListener('focusout', resume);
  }
});

// ---- Dashboard numbers count up, progress bars fill from 0 ----
// Only numbers like "12" or "75%" are animated; the final text is exactly what the server sent.
if (!reduceMotion) {
  const easeOut = (t) => 1 - Math.pow(1 - t, 3);
  const animate = (duration, step) => {
    const start = performance.now();
    const frame = (now) => {
      const t = Math.min(1, (now - start) / duration);
      step(easeOut(t));
      if (t < 1) {
        requestAnimationFrame(frame);
      }
    };
    requestAnimationFrame(frame);
  };

  document.querySelectorAll('.stat-value, .module-progress > span, .table-progress > span, .score-ring .result-score').forEach((element) => {
    const match = element.textContent.trim().match(/^(\d+)(%?)$/);
    if (!match || Number(match[1]) === 0) {
      return;
    }
    const target = Number(match[1]);
    const finalText = element.textContent;
    animate(400, (k) => {
      element.textContent = k === 1 ? finalText : Math.round(target * k) + match[2];
    });
  });

  document.querySelectorAll('progress.progress').forEach((bar) => {
    const target = Number(bar.value);
    if (target > 0) {
      bar.value = 0;
      animate(400, (k) => { bar.value = target * k; });
    }
  });
}

// ---- Buttons show a spinner while their form is being sent ----
// Runs after the form's own handlers (it listens on the document), so a form whose
// submit was cancelled (for example by the confirm dialog) is left alone. The button is
// not disabled here: a disabled button's name/value would not be sent with the form.
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (event.defaultPrevented || form.matches('[data-upload-form]')) {
    return;
  }
  const button = event.submitter && event.submitter.classList.contains('btn')
    ? event.submitter
    : form.querySelector('.btn[type="submit"], button.btn:not([type])');
  if (button) {
    button.classList.add('is-loading');
    button.setAttribute('aria-busy', 'true');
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

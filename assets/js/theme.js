'use strict';
// Applies the saved light or dark theme BEFORE the page is drawn, so it never flashes.
// Loaded in <head> without defer for that reason. The button that changes it is in app.js.
(function () {
  let theme = null;
  try {
    theme = localStorage.getItem('shieldlearn-theme');
  } catch (error) {
    // Storage can be blocked (private mode, strict settings): fall back to the system setting.
  }
  if (theme !== 'dark' && theme !== 'light') {
    theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }
  document.documentElement.dataset.theme = theme;
})();

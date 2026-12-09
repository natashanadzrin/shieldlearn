'use strict';

// The video is optional: the employee may skip, seek and change speed. If they play it
// to the end without jumping ahead, the server is told, so reports can show who watched.
// The server makes its own check in employee/video_complete.php.
const video = document.querySelector('video[data-track-watch]');
if (video) {
  const form = document.querySelector('[data-watched-form]');
  let furthest = 0;
  let skipped = false;

  video.addEventListener('timeupdate', () => {
    if (!video.seeking && video.currentTime <= furthest + 2) {
      furthest = Math.max(furthest, video.currentTime);
    }
  });
  video.addEventListener('seeking', () => {
    if (video.currentTime > furthest + 2) {
      skipped = true;
    }
  });
  video.addEventListener('ended', async () => {
    if (skipped) {
      return;
    }
    try {
      const response = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
      const result = response.ok ? await response.json() : {};
      if (result.watched) {
        document.querySelector('[data-watch-status]').hidden = false;
      }
    } catch {
      // Not recorded this time. The employee can still take the quiz.
    }
  });
}

'use strict';

// While the video is still to be watched: no skipping ahead, normal speed, and tell the
// server at the end. These are only conveniences; the server checks for itself in
// employee/video_complete.php.
const video = document.querySelector('video[data-must-watch]');
if (video) {
  const form = document.querySelector('[data-watched-form]');
  let furthest = 0;

  video.addEventListener('timeupdate', () => {
    if (!video.seeking) {
      furthest = Math.max(furthest, video.currentTime);
    }
  });
  video.addEventListener('seeking', () => {
    if (video.currentTime > furthest + 1) {
      video.currentTime = furthest;
    }
  });
  video.addEventListener('ratechange', () => {
    if (video.playbackRate > 1) {
      video.playbackRate = 1;
    }
  });
  video.addEventListener('ended', () => {
    if (furthest >= video.duration - 1.5) {
      form.submit();
    }
  });
}

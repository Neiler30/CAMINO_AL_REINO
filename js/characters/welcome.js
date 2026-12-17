import { IdleStage } from './idle.js?v=3';

const host = document.querySelector('.welcome-hero');
if (host && 'IntersectionObserver' in window && host.dataset.atlas) {
  const poster = host.querySelector('img');
  const motion = JSON.parse(host.dataset.motion);
  if (motion.times?.length === 8) {
    const stage = new IdleStage(host, {
      poster: poster.getAttribute('src'), atlas: host.dataset.atlas, name: poster.alt, motion
    });
    await stage.select(host.dataset.character);
    stage.setActive(true);
  }
}

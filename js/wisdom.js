(() => {
  'use strict';
  const icon = new URL('../imgs/mobile/icons/wisdom-bolt-v1.svg', document.currentScript.src).href;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const labels = {standard:'Estándar', intermediate:'Intermedia', advanced:'Avanzada', expert:'Experta'};
  let sound;
  function unlock() {
    try {
      if (localStorage.getItem('soundEnabled') === 'false') return;
      sound ??= window.audio?.context() || new AudioContext();
      if (sound.state === 'suspended') sound.resume().catch(() => {});
    } catch {}
  }

  function play() {
    try {
      if (localStorage.getItem('soundEnabled') === 'false' || sound?.state !== 'running') return;
      [587.33, 880, 1174.66].forEach((pitch, i) => {
        const note = sound.createOscillator(), volume = sound.createGain();
        const time = sound.currentTime + i * .095;
        note.frequency.value = pitch;
        volume.gain.setValueAtTime(0, time);
        volume.gain.linearRampToValueAtTime(.042, time + .015);
        volume.gain.exponentialRampToValueAtTime(.0001, time + .44);
        note.connect(volume).connect(window.audio?.output("sound") || sound.destination);
        note.start(time);
        note.stop(time + .46);
      });
    } catch {}
  }

  function mount(area, questions) {
    if (!questions.some(q => q.is_wisdom_challenge)) return null;
    area.addEventListener('pointerdown', unlock);
    area.addEventListener('keydown', unlock);
    const card = area.querySelector('.adventure-question-card');
    const answers = area.querySelector('.adventure-answers-grid');
    const badge = document.createElement('div');
    badge.className = 'wisdom-badge';
    badge.innerHTML = '<img width="29" height="34" alt=""><strong>Desafío de Sabiduría</strong><small></small>';
    badge.firstChild.src = icon;
    badge.hidden = true;
    card.prepend(badge);
    const progress = area.querySelector('.adventure-progress');
    const track = document.createElement('div');
    track.className = 'wisdom-track';
    const steps = questions.map((q, i) => {
      const dot = document.createElement('span');
      dot.classList.toggle('has-bolt', !!q.is_wisdom_challenge);
      dot.setAttribute('role', 'img');
      dot.setAttribute('aria-label', 'Pregunta ' + (i + 1) + (q.is_wisdom_challenge ? ', desafío' : ''));
      track.append(dot);
      return dot;
    });
    progress.hidden = true;
    progress.after(track);
    let intro;
    function show(index) {
      intro?.remove();
      const q = questions[index], special = !!q.is_wisdom_challenge;
      area.classList.toggle('wisdom-active', special);
      area.classList.remove('wisdom-entering');
      answers.inert = false;
      badge.hidden = !special;
      steps.forEach((dot, i) => dot.classList.toggle('current', index === i));
      if (!special) return;
      const difficulty = labels[q.difficulty] || labels.standard;
      badge.lastChild.textContent = difficulty;
      play();
      if (reduced.matches || !badge.animate) return;
      area.classList.add('wisdom-entering');
      answers.inert = true;
      const layer = document.createElement('div');
      intro = layer;
      layer.className = 'wisdom-intro';
      layer.setAttribute('role', 'status');
      layer.innerHTML = '<div><img alt="" width="98" height="114"><strong>¡Desafío de Sabiduría!</strong><span></span></div>';
      layer.querySelector('span').textContent = 'Dificultad ' + difficulty.toLowerCase();
      const bolt = layer.querySelector('img');
      bolt.src = icon;
      for (let i = 0; i < 8; i++) {
        const spark = document.createElement('i');
        spark.style.setProperty('--angle', (i * 45) + 'deg');
        layer.firstChild.append(spark);
      }
      area.append(layer);
      const start = bolt.getBoundingClientRect(), end = badge.firstChild.getBoundingClientRect();
      const dx = end.left + end.width / 2 - start.left - start.width / 2;
      const dy = end.top + end.height / 2 - start.top - start.height / 2;
      const motion = bolt.animate([
        {transform:'scale(.32) rotate(-14deg)', opacity:0},
        {transform:'scale(1.12) rotate(5deg)', opacity:1, offset:.22},
        {transform:'scale(1)', offset:.38},
        {transform:'scale(1)', offset:.71, easing:'ease-in-out'},
        {transform:'translate(' + dx + 'px,' + dy + 'px) scale(.296)'}
      ], {duration:1250, fill:'both'});
      function reveal() {
        layer.remove();
        if (intro !== layer) return;
        area.classList.remove('wisdom-entering');
        answers.inert = false;
      }
      motion.finished.then(reveal, reveal);
    }
    function mark(index, correct) {
      const dot = steps[index];
      dot.classList.add(correct ? 'right' : 'miss');
      dot.setAttribute('aria-label', dot.getAttribute('aria-label') + (correct ? ', acierto' : ', error'));
    }
    return {show, mark};
  }
  window.WisdomChallenge = {mount, unlock, labels};
})();

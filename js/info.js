const choices = document.querySelectorAll('[data-answer]');
const result = document.getElementById('result');
choices.forEach(choice => choice.addEventListener('click', () => {
  const correct = choice.dataset.answer === 'yes';
  choices.forEach(button => {
    button.disabled = true;
    if (button.dataset.answer === 'yes') button.classList.add('right');
  });
  if (!correct) choice.classList.add('wrong');
  const letter = document.querySelector('[data-answer="yes"] b').textContent;
  result.querySelector('strong').textContent = correct ? '¡Muy bien!' : 'La respuesta correcta es la ' + letter + '.';
  result.hidden = false;
  result.scrollIntoView({ block: 'nearest' });
}));

// The server renders final values for assistive technology and browsers without motion.
const figures = document.querySelector('.figures');
if (figures && 'IntersectionObserver' in window) {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  if (!reduced.matches) {
    const counters = [...figures.querySelectorAll('[data-count]')];
    const format = new Intl.NumberFormat('es-CO');
    const draw = fraction => {
      counters.forEach(counter => {
        const value = format.format(Math.round(Number(counter.dataset.count) * fraction));
        if (counter.textContent !== value) counter.textContent = value;
      });
    };
    const observer = new IntersectionObserver(entries => {
      if (!entries.some(entry => entry.intersectionRatio >= 0.35)) return;
      observer.disconnect();
      const start = performance.now();
      function tick(now) {
        const time = reduced.matches ? 1 : Math.min(1, Math.max(0, (now - start) / 1450));
        draw(1 - (1 - time) ** 3);
        if (time < 1) requestAnimationFrame(tick);
      }
      requestAnimationFrame(tick);
    }, { threshold: 0.35 });
    draw(0);
    observer.observe(figures);
  }
}

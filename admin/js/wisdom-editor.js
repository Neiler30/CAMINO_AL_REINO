(() => {
  'use strict';
  const get = key => document.getElementById('wc-' + key);
  const panel = document.getElementById('wisdom-editor');
  const book = get('book'), save = get('save'), check = get('check'), message = get('message');
  const changes = new Map();
  let catalog, level = 1, busy = false;
  const items = n => {
    const qs = catalog?.levels?.[n]?.questions;
    return Array.isArray(qs) ? qs.filter(q => typeof q?.pregunta === 'string') : [];
  };
  const special = n => items(n).filter(q => q.is_wisdom_challenge === true).length;
  function element(tag, text) {
    const node = document.createElement(tag);
    node.textContent = text;
    return node;
  }
  function report(text, error = false) {
    message.textContent = text;
    message.classList.toggle('wc-warning', error);
  }
  function counts() {
    let total = 0, invalid = false;
    get('levels').replaceChildren();
    for (let n = 1; n <= 30; n++) {
      const number = special(n), button = element('button', n);
      total += number;
      const expected = n <= (catalog.validatedLevels ?? 30) ? 10 : 0;
      invalid ||= number > 1 || items(n).length !== expected;
      button.title = 'Nivel ' + n + ' · ' + number + ' desafíos';
      button.setAttribute('aria-label', button.title);
      button.setAttribute('aria-pressed', level === n);
      button.disabled = !items(n).length;
      if (number) button.className = 'wc-special';
      button.onclick = () => { level = n; render(); };
      get('levels').append(button);
    }
    const fixed = catalog.book === 'genesis';
    get('summary').textContent = total + ' desafíos en el libro · ' +
      (fixed ? 'Génesis requiere exactamente 3.' : 'Plan editorial de ' + catalog.planned + ' desafíos en ' + catalog.goal + ' niveles.') +
      ' La campaña admite por ahora uno por nivel. La dificultad se elige por separado.';
    get('heading').textContent = 'Nivel ' + level + ' · ' + items(level).length + ' preguntas · ' +
      special(level) + (special(level) === 1 ? ' desafío' : ' desafíos');
    save.disabled = busy || !changes.size || invalid || (fixed && total !== 3);
  }
  function preview(q, index) {
    const dialog = get('preview'), scene = get('scene');
    WisdomChallenge.unlock();
    scene.innerHTML = '<div class="adventure-progress"></div><div class="adventure-question-card"><p class="adventure-question-text"></p></div><div class="adventure-answers-grid"></div>';
    scene.querySelector('p').textContent = q.pregunta;
    for (const opt of q.opciones) scene.lastChild.append(element('div', opt));
    dialog.showModal();
    dialog.scrollTop = 0;
    WisdomChallenge.mount(scene, items(level).map((item, i) => ({...item, is_wisdom_challenge:i === index}))).show(index);
  }
  function render() {
    counts();
    get('list').replaceChildren();
    items(level).forEach((q, i) => {
      const row = document.createElement('article');
      const label = element('label',' Desafío');
      const flag = document.createElement('input');
      flag.type = 'checkbox';
      flag.checked = q.is_wisdom_challenge === true;
      label.prepend(flag);
      const difficulty = document.createElement('select');
      difficulty.setAttribute('aria-label','Dificultad de la pregunta ' + (i+1));
      for (const [key,name] of Object.entries(WisdomChallenge.labels)) difficulty.add(new Option(name,key));
      difficulty.value = q.difficulty || 'standard';
      const demo = element('button','Ver como desafío');
      demo.disabled = !Array.isArray(q.opciones);
      demo.onclick = () => preview(q,i);
      const text = element('p', (i+1) + '. ' + q.pregunta);
      const options = document.createElement('ol');
      options.type = 'A';
      if (Array.isArray(q.opciones)) for (const opt of q.opciones) options.append(element('li', opt));
      const details = document.createElement('details');
      details.append(element('summary', 'Respuesta y explicación · ' + (q.referencia || 'Sin referencia')),
        options, element('strong', q.respuesta_correcta), element('p', q.justificacion));
      row.append(text, details, label, difficulty, demo);
      row.classList.toggle('wc-selected', flag.checked);
      flag.onchange = difficulty.onchange = () => {
        if (flag.checked && !q.is_wisdom_challenge && special(level)) {
          flag.checked = false;
          report('Desmarca el desafío actual de este nivel antes de elegir otro.', true);
          return;
        }
        const fields = {difficulty:difficulty.value, is_wisdom_challenge:flag.checked};
        changes.set(q.referencia, fields);
        Object.assign(q,fields);
        row.classList.toggle('wc-selected',flag.checked);
        counts();
        report('Cambios sin publicar. El juego sigue usando la versión anterior.');
      };
      get('list').append(row);
    });
  }
  async function request(write = false) {
    if (busy) return;
    if (!write && changes.size && !confirm('¿Descartar los cambios sin publicar?')) {
      book.value = catalog.book;
      return;
    }
    busy = true;
    save.disabled = book.disabled = check.disabled = true;
    get('list').inert = get('levels').inert = true;
    report(write ? 'Publicando…' : 'Validando preguntas…');
    try {
      const res = await fetch('wisdom.php?book=' + encodeURIComponent(book.value), write ? {
        method:'POST', headers:{'Content-Type':'application/json','X-CSRF-Token':panel.dataset.token},
        body:JSON.stringify({revision:catalog.revision,changes:Object.fromEntries(changes)})
      } : {cache:'no-store'});
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || data.errors?.[0] || 'No se pudo leer el libro.');
      if (data.book !== catalog?.book) level = 1;
      catalog = data;
      changes.clear();
      const issues = data.errors;
      report(issues.length ? issues.slice(0,3).join(' ') + (issues.length > 3 ? ' Hay ' + issues.length + ' incidencias.' : '') :
        (write ? 'Publicado. ' : '') + 'JSON válido · ' + (data.validatedLevels * 10) + ' preguntas verificadas.', !!issues.length);
      render();
    } catch (err) {
      if (catalog) book.value = catalog.book;
      report(err.message,true);
    } finally {
      busy = book.disabled = check.disabled = false;
      get('list').inert = get('levels').inert = false;
      if (catalog) counts();
    }
  }
  panel.ontoggle = () => { if (panel.open && !catalog) request(); };
  if (location.hash === '#wisdom-editor') panel.open = true;
  book.onchange = check.onclick = () => request();
  save.onclick = () => request(true);
})();

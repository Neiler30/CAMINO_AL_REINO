(() => {
  'use strict';
  const data = JSON.parse(document.getElementById('journey-data').textContent);
  const BOOKS = [
                    { key: 'genesis', name: 'Génesis' },
                    { key: 'exodus', name: 'Éxodo' },
                    { key: 'leviticus', name: 'Levítico' },
                    { key: 'numbers', name: 'Números' },
                    { key: 'deuteronomy', name: 'Deuteronomio' },
                    { key: 'joshua', name: 'Josué' },
                    { key: 'judges', name: 'Jueces' },
                    { key: 'ruth', name: 'Rut' },
                    { key: '1_samuel', name: '1 Samuel' },
                    { key: '2_samuel', name: '2 Samuel' },
                    { key: '1_kings', name: '1 Reyes' },
                    { key: '2_kings', name: '2 Reyes' },
                    { key: '1_chronicles', name: '1 Crónicas' },
                    { key: '2_chronicles', name: '2 Crónicas' },
                    { key: 'ezra', name: 'Esdras' },
                    { key: 'nehemiah', name: 'Nehemías' },
                    { key: 'esther', name: 'Ester' },
                    { key: 'job', name: 'Job' },
                    { key: 'psalms', name: 'Salmos' },
                    { key: 'proverbs', name: 'Proverbios' },
                    { key: 'ecclesiastes', name: 'Eclesiastés' },
                    { key: 'song_of_songs', name: 'Cantares' },
                    { key: 'isaiah', name: 'Isaías' },
                    { key: 'jeremiah', name: 'Jeremías' },
                    { key: 'lamentations', name: 'Lamentaciones' },
                    { key: 'ezekiel', name: 'Ezequiel' },
                    { key: 'daniel', name: 'Daniel' },
                    { key: 'hosea', name: 'Oseas' },
                    { key: 'joel', name: 'Joel' },
                    { key: 'amos', name: 'Amós' },
                    { key: 'obadiah', name: 'Abdías' },
                    { key: 'jonah', name: 'Jonás' },
                    { key: 'micah', name: 'Miqueas' },
                    { key: 'nahum', name: 'Nahúm' },
                    { key: 'habakkuk', name: 'Habacuc' },
                    { key: 'zephaniah', name: 'Sofonías' },
                    { key: 'haggai', name: 'Hageo' },
                    { key: 'zechariah', name: 'Zacarías' },
                    { key: 'malachi', name: 'Malaquías' }
                ];
  const PER_BOOK = 30;
  const current = Math.min(Math.max(data.currentLevel, 1), BOOKS.length * PER_BOOK);
  const currentBook = Math.floor((current - 1) / PER_BOOK);
  let visibleBook = currentBook;
  const $ = id => document.getElementById(id);
  const scroller = $('mapWrapper');
  const picker = $('book-select');
  const preview = $('level-preview');
  const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
  const completed = level => level < current || Number(data.progress[level] || 0) > 0;
  const playable = level => level <= current || completed(level);
  const playUrl = level => `jugar?modo=aventura&section=game&level=${level}`;

  function stars(value) {
    const wrap = document.createElement('span');
    wrap.className = 'journey-stars';
    wrap.setAttribute('aria-label', `${value} de 3 estrellas`);
    for (let i = 0; i < 3; i++) {
      const star = document.createElement('span');
      star.className = 'journey-star';
      star.setAttribute('aria-hidden', 'true');
      const fill = document.createElement('span');
      fill.style.width = `${Math.max(0, Math.min(1, value - i)) * 100}%`;
      star.append(fill);
      wrap.append(star);
    }
    return wrap;
  }

  function openLevel(level) {
    const available = playable(level);
    $('level-preview-title').textContent = `Nivel ${level}`;
    $('level-preview-book').textContent = BOOKS[visibleBook].name;
    $('level-preview-stars').replaceChildren(stars(Number(data.progress[level] || 0)));
    $('level-preview-description').textContent = !available
      ? `Supera el nivel ${level - 1} para abrir este paso del camino.`
      : completed(level) ? 'Vuelve a recorrer este nivel y mejora tus estrellas.' : 'Descubre las Escrituras, responde y sigue avanzando.';
    const link = $('level-preview-play');
    link.hidden = !available;
    link.href = data.loggedIn ? playUrl(level) : 'entrar';
    link.textContent = !data.loggedIn ? 'Entrar para jugar' : completed(level) ? 'Volver a jugar' : '¡Comenzar!';
    preview.showModal();
  }

  function centerLevel(level, smooth = false) {
    const node = document.querySelector(`[data-level="${level}"]`);
    if (node) scroller.scrollTo({top: node.offsetTop - scroller.clientHeight / 2, behavior: smooth && !reducedMotion.matches ? 'smooth' : 'instant'});
  }

  function renderBook(index, target) {
    visibleBook = Math.max(0, Math.min(BOOKS.length - 1, index));
    const start = visibleBook * PER_BOOK + 1;
    const book = BOOKS[visibleBook];
    picker.value = String(visibleBook);
    $('book-prev').disabled = visibleBook === 0;
    $('book-next').disabled = visibleBook === BOOKS.length - 1;
    let cleared = 0, earned = 0;
    for (let level = start; level < start + PER_BOOK; level++) {
      if (completed(level)) cleared++;
      earned += Number(data.progress[level] || 0);
    }
    $('book-progress-label').textContent = `${cleared} / 30 niveles superados`;
    $('book-stars').textContent = `${earned} / 90 ★`;
    $('book-progress').value = cleared;

    const route = document.createElement('section');
    route.className = 'journey-route';
    route.setAttribute('aria-label', `Niveles de ${book.name}`);
    const height = 30 * 128 + 176;
    route.style.height = `${height}px`;
    const points = [];
    for (let i = 29; i >= 0; i--) {
      const level = start + i;
      const order = 29 - i;
      const x = 50 + Math.sin(order * .86) * 25;
      const y = 112 + order * 128;
      points.push({x, y});
      const node = document.createElement('button');
      node.type = 'button';
      node.className = `journey-node ${level === current ? 'is-current' : completed(level) ? 'is-complete' : 'is-locked'}`;
      node.dataset.level = level;
      node.style.left = `${x}%`;
      node.style.top = `${y}px`;
      node.setAttribute('aria-label', `Nivel ${level}, ${level === current ? 'actual' : completed(level) ? 'superado' : 'bloqueado'}, ${Number(data.progress[level] || 0)} estrellas`);
      if (level === current) node.setAttribute('aria-current', 'step');
      node.innerHTML = `<img class="journey-node-art" src="imgs/mobile/icons/bible-v1.webp" width="64" height="64" alt=""><strong>${level}</strong>`;
      if (!playable(level)) {
        const lock = document.createElement('span');
        lock.className = 'journey-lock';
        lock.setAttribute('aria-hidden', 'true');
        node.append(lock);
      }
      if (level === current) {
        const flag = document.createElement('span');
        flag.className = 'journey-current-flag';
        flag.textContent = '¡Vamos!';
        node.append(flag);
      }
      node.append(stars(Number(data.progress[level] || 0)));
      node.addEventListener('click', () => openLevel(level));
      route.append(node);
    }
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', `0 0 100 ${height}`);
    svg.setAttribute('preserveAspectRatio', 'none');
    svg.setAttribute('class', 'journey-trail');
    svg.setAttribute('aria-hidden', 'true');
    let path = `M ${points[0].x} 24 L ${points[0].x} ${points[0].y}`;
    points.slice(1).forEach((p, i) => {
      const prev = points[i], mid = (prev.y + p.y) / 2;
      path += ` C ${prev.x} ${mid} ${p.x} ${mid} ${p.x} ${p.y}`;
    });
    ['edge', 'sand', 'dots'].forEach(style => {
      const line = document.createElementNS(svg.namespaceURI, 'path');
      line.setAttribute('d', path);
      line.setAttribute('class', `journey-trail-${style}`);
      line.setAttribute('vector-effect', 'non-scaling-stroke');
      svg.append(line);
    });
    route.prepend(svg);
    const end = document.createElement('div');
    end.className = 'journey-destination';
    end.innerHTML = `<img src="imgs/mobile/icons/${visibleBook === BOOKS.length - 1 ? 'crown' : 'gift'}-v1.webp" width="42" height="42" alt=""><span>${visibleBook === BOOKS.length - 1 ? 'Fin del recorrido' : 'El camino continúa'}</span>`;
    route.append(end);
    $('books-container').replaceChildren(route);
    requestAnimationFrame(() => centerLevel(target || (visibleBook === currentBook ? current : start)));
  }

  BOOKS.forEach((book, i) => {
    const option = document.createElement('option');
    option.value = String(i);
    option.textContent = `${i + 1}. ${book.name}${i > currentBook ? ' · Bloqueado' : ''}`;
    picker.append(option);
  });
  picker.addEventListener('change', () => renderBook(Number(picker.value)));
  $('book-prev').addEventListener('click', () => renderBook(visibleBook - 1));
  $('book-next').addEventListener('click', () => renderBook(visibleBook + 1));
  $('journey-locate').addEventListener('click', () => {
    if (visibleBook !== currentBook) renderBook(currentBook);
    else centerLevel(current, true);
  });
  preview.querySelector('button').addEventListener('click', () => preview.close());
  preview.addEventListener('click', event => { if (event.target === preview) preview.close(); });
  $('journey-next-subtitle').textContent = `${BOOKS[currentBook].name} · Nivel ${current}`;
  $('journey-continue').href = data.loggedIn ? playUrl(current) : 'entrar';
  renderBook(currentBook);
})();

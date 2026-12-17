(() => {
  const input = document.querySelector('.manual-search input');
  input.parentElement.hidden = false;
  const normalize = text => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
  const groups = [...document.querySelectorAll('.manual-groups article')];
  const topics = groups.flatMap(group => [...group.querySelectorAll('details')].map(item => ({
    item, text: normalize(group.querySelector('h3').textContent + ' ' + item.textContent)
  })));
  input.addEventListener('input', () => {
    const terms = normalize(input.value.trim()).split(/\s+/);
    let count = 0;
    for (const { item, text } of topics) {
      item.hidden = !terms.every(word => text.includes(word));
      if (!item.hidden) count++;
    }
    groups.forEach(group => { group.hidden = !group.querySelector('details:not([hidden])'); });
    document.getElementById('manual-results').textContent = !terms[0] ? '' :
      !count ? 'Prueba con otra palabra o revisa la sección Campaña.' :
      count === 1 ? '1 respuesta' : count + ' respuestas';
  });

  const tabs = [...document.querySelectorAll('.manual-tabs a')];
  const sections = tabs.map(link => document.querySelector(link.hash));
  function highlight() {
    const selected = sections.filter(section => section.getBoundingClientRect().top < 90).pop() || sections[0];
    tabs.forEach(tab => {
      if (tab.hash === '#' + selected.id) tab.setAttribute('aria-current','location');
      else tab.removeAttribute('aria-current');
    });
  }
  addEventListener('scroll', highlight, {passive:true});
  addEventListener('resize', highlight);
  highlight();
})();

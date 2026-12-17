(() => {
  const form = document.getElementById('authForm');
  const profile = document.getElementById('profileStep');
  const access = document.getElementById('accessStep');
  const password = document.getElementById('password');
  const confirm = document.getElementById('password_confirm');
  const showStep = next => {
    profile.hidden = next; access.hidden = !next;
    document.getElementById('stepLabel1').classList.toggle('active', !next);
    document.getElementById('stepLabel2').classList.toggle('active', next);
    (next ? password : document.getElementById('username')).focus({preventScroll:true});
  };
  if (profile) {
    document.body.classList.add('enhanced'); access.hidden = true;
    document.getElementById('nextStep').onclick = () => {
      const invalid = [...profile.querySelectorAll('input')].find(i => !i.checkValidity());
      if (invalid) invalid.reportValidity(); else showStep(true);
    };
    document.getElementById('previousStep').onclick = () => showStep(false);
    form.addEventListener('invalid', e => { if (profile.contains(e.target) && profile.hidden) showStep(false); }, true);
    form.addEventListener('keydown', e => { if (e.key === 'Enter' && !profile.hidden && e.target.tagName === 'INPUT') { e.preventDefault(); document.getElementById('nextStep').click(); } });
    const validate = () => {
      const mismatch = confirm.value && password.value !== confirm.value;
      confirm.setCustomValidity(mismatch ? 'Las contraseñas no coinciden.' : '');
      document.getElementById('passwordHint').textContent = mismatch ? 'Las contraseñas todavía no coinciden.' : confirm.value ? '¡Tus contraseñas coinciden!' : 'Usa al menos 6 caracteres.';
    };
    password.addEventListener('input', validate); confirm.addEventListener('input', validate);
  }
  document.querySelectorAll('.reveal').forEach(button => button.onclick = () => {
    const input = document.getElementById(button.dataset.for); const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password'; button.textContent = reveal ? 'Ocultar' : 'Ver';
    button.setAttribute('aria-pressed', String(reveal)); button.setAttribute('aria-label', reveal ? 'Ocultar contraseña' : 'Mostrar contraseña');
  });
  document.querySelectorAll('form:not([method=dialog])').forEach(f => f.addEventListener('submit', () => {
    f.querySelector('button[type=submit]').disabled = true;
    document.getElementById('submitStatus').textContent = f.classList.contains('welcome-forget_device')
      ? 'Quitando el acceso guardado…' : 'Un momento…';
  }));
  window.addEventListener('pageshow', () => { document.querySelectorAll('button[type=submit]').forEach(b => b.disabled = false); document.getElementById('submitStatus').textContent = ''; });
  document.querySelector('.notice')?.focus();
})();

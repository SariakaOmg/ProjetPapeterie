document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;

  if (form.dataset.submitting === 'true') {
    event.preventDefault();
    return;
  }

  form.dataset.submitting = 'true';
  form.setAttribute('aria-busy', 'true');
  const status = document.createElement('span');
  status.setAttribute('role', 'status');
  status.setAttribute('aria-live', 'polite');
  status.textContent = 'Envoi en cours…';
  status.style.cssText = 'position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0';
  form.appendChild(status);

  const submitter = event.submitter;
  if (submitter && submitter.name) {
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = submitter.name;
    hidden.value = submitter.value;
    form.appendChild(hidden);
  }

  form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((button) => {
    button.disabled = true;
  });
  if (submitter instanceof HTMLButtonElement) submitter.textContent = 'Envoi en cours…';
  if (submitter instanceof HTMLInputElement) submitter.value = 'Envoi en cours…';
});

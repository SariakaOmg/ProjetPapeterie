(function () {
  'use strict';

  const banner = document.createElement('div');
  banner.id = 'network-status';
  banner.setAttribute('role', 'alert');
  banner.hidden = true;
  banner.style.cssText = 'position:fixed;inset:auto 16px 16px 16px;z-index:9999;display:flex;flex-wrap:wrap;align-items:center;gap:12px;justify-content:center;padding:14px 18px;border-radius:12px;background:#172b4d;color:#fff;font:600 14px "DM Sans",Arial,sans-serif;box-shadow:0 10px 30px rgba(23,43,77,.25)';
  const message = document.createElement('span');
  const retry = document.createElement('button');
  retry.type = 'button';
  retry.textContent = 'Réessayer';
  retry.style.cssText = 'background:#fff;color:#172b4d;border:0;border-radius:9px;padding:9px 14px;font-weight:700;cursor:pointer';
  banner.append(message, retry);
  document.body.appendChild(banner);

  const STORAGE_KEY = 'papeterie:pending-form';

  function isOffline() {
    return navigator.onLine === false;
  }

  function render() {
    if (isOffline()) {
      message.textContent = 'Connexion perdue : votre saisie est conservée. Vérifiez votre réseau puis réessayez.';
      banner.hidden = false;
    } else {
      const pending = sessionStorage.getItem(STORAGE_KEY);
      if (pending) {
        message.textContent = 'Connexion rétablie : cliquez sur « Réessayer » pour renvoyer votre formulaire sans doublon.';
        banner.hidden = false;
      } else {
        banner.hidden = true;
      }
    }
  }

  function collect(form) {
    const data = {};
    new FormData(form).forEach((value, key) => {
      data[key] = value;
    });
    return data;
  }

  function hasData(data) {
    return Object.keys(data).some((key) => key !== '_request_key' && data[key] !== '');
  }

  document.querySelectorAll('form[method="post"]').forEach((form) => {
    if (form.querySelector('[name="_request_key"]') === null) {
      const key = document.createElement('input');
      key.type = 'hidden';
      key.name = '_request_key';
      key.value = crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random();
      form.appendChild(key);
    }

    form.addEventListener('submit', () => {
      const data = collect(form);
      if (hasData(data) || isOffline()) {
        sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
          action: form.action,
          data: data,
        }));
      }
    });
  });

  function retrySubmit() {
    const raw = sessionStorage.getItem(STORAGE_KEY);
    if (!raw) {
      render();
      return;
    }
    let pending;
    try {
      pending = JSON.parse(raw);
    } catch (_) {
      sessionStorage.removeItem(STORAGE_KEY);
      render();
      return;
    }
    if (isOffline()) {
      message.textContent = 'Toujours hors ligne. Réessayez dès que le réseau revient.';
      return;
    }

    const submitter = document.createElement('form');
    submitter.method = 'post';
    submitter.action = pending.action;
    Object.keys(pending.data).forEach((name) => {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = name;
      input.value = pending.data[name];
      submitter.appendChild(input);
    });
    sessionStorage.removeItem(STORAGE_KEY);
    document.body.appendChild(submitter);
    submitter.submit();
  }

  retry.addEventListener('click', retrySubmit);

  window.addEventListener('offline', render);
  window.addEventListener('online', render);
  render();
})();

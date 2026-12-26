/* ClubPulse Football — Lightweight zero-jQuery tabbed hub switcher */
(function () {
  'use strict';

  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest ? ev.target.closest('.cp-tab[data-cp-tab]') : null;
    if (!btn) return;
    var hub = btn.closest('.cp-hub');
    if (!hub) return;

    var key = btn.getAttribute('data-cp-tab');
    hub.querySelectorAll('.cp-tab[data-cp-tab]').forEach(function (t) {
      var active = t.getAttribute('data-cp-tab') === key;
      t.classList.toggle('is-active', active);
      t.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    hub.querySelectorAll('.cp-tabpanel[data-cp-panel]').forEach(function (p) {
      var active = p.getAttribute('data-cp-panel') === key;
      p.classList.toggle('is-active', active);
      if (active) {
        p.removeAttribute('hidden');
      } else {
        p.setAttribute('hidden', '');
      }
    });
  });
})();

/* Sign-in pages: show/hide password and a simple strength meter (the server enforces the real rules). */
(function () {
  'use strict';
  document.querySelectorAll('.pw-toggle').forEach(function (btn) {
    var input = document.getElementById(btn.getAttribute('data-toggle'));
    if (!input) { return; }
    btn.hidden = false;
    btn.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    });
  });
  var meter = document.getElementById('pw-meter');
  var pw = document.getElementById('password');
  if (meter && pw) {
    pw.addEventListener('input', function () {
      var v = pw.value, kinds = 0;
      [/[a-z]/, /[A-Z]/, /[0-9]/, /[^A-Za-z0-9]/].forEach(function (re) { if (re.test(v)) { kinds++; } });
      var score = v === '' ? 0 : v.length < 10 ? 1 : kinds < 3 ? 2 : (v.length >= 14 && kinds === 4) ? 4 : 3;
      meter.setAttribute('data-score', String(score));
    });
  }
})();

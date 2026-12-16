/* GST Calculator Pro - shared helpers (no build step, no dependencies). */
(function () {
  'use strict';
  var meta = function (n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.getAttribute('content') : ''; };

  /** fetch() wrapper: JSON in/out, CSRF header, base path for subdirectory installs. */
  window.GST = {
    basePath: meta('base-path') || '',
    api: function (method, path, body) {
      var opts = {
        method: method,
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-CSRF-Token': meta('csrf-token') }
      };
      if (body !== undefined) {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(body);
      }
      return fetch(GST.basePath + '/api/v1' + path, opts).then(function (res) {
        return res.json().catch(function () { return { ok: false, error: 'Unexpected server response (' + res.status + ').' }; })
          .then(function (data) {
            if (res.status === 401) { window.location.href = GST.basePath + '/login'; }
            data.status = res.status;
            return data;
          });
      }, function () {
        return { ok: false, error: 'Network error. Check your connection and try again.', offline: true };
      });
    },
    debounce: function (fn, ms) {
      var t; return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms); };
    },
    /** Indian digit grouping for display only (values come pre-rounded from the server). */
    fmt: function (s) {
      if (s === null || s === undefined || s === '') { return '-'; }
      s = String(s); var neg = s.charAt(0) === '-'; if (neg) { s = s.slice(1); }
      var parts = s.split('.'), i = parts[0];
      if (i.length > 3) { i = i.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + i.slice(-3); }
      return (neg ? '-' : '') + i + (parts[1] !== undefined ? '.' + parts[1] : '');
    }
  };

  // Auto-submit selects (company switcher).
  document.querySelectorAll('.js-autosubmit select').forEach(function (sel) {
    sel.addEventListener('change', function () { sel.form.submit(); });
  });
  // Confirmation for destructive forms.
  document.querySelectorAll('form.js-confirm').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm') || 'Are you sure?')) { e.preventDefault(); } });
  });
  // Print / Save as PDF buttons.
  document.querySelectorAll('.js-print').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
  // Upper-case inputs (GSTIN / PAN).
  document.addEventListener('input', function (ev) {
    var inp = ev.target;
    if (!inp.classList || !inp.classList.contains('upper') || inp.tagName !== 'INPUT') { return; }
    var p = inp.selectionStart; inp.value = inp.value.toUpperCase(); try { inp.setSelectionRange(p, p); } catch (e) { /* not a text input */ }
  });
})();

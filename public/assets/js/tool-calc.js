/* Generic free-tool calculator: posts the form to /api/public/tools/{slug}, renders server results. */
(function () {
  'use strict';
  var form = document.getElementById('tool-form');
  if (!form) { return; }
  var slug = form.getAttribute('data-slug');
  var base = (document.querySelector('meta[name="base-path"]') || {}).content || '';
  var box = document.getElementById('tool-result');
  var err = document.getElementById('tool-error');
  var seq = 0;

  function collect() {
    var data = {};
    form.querySelectorAll('input, select, textarea').forEach(function (el) {
      if (!el.name) { return; }
      data[el.name] = el.type === 'checkbox' ? el.checked : el.value.trim().replace(/,/g, '');
    });
    return data;
  }
  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) { e.className = cls; }
    if (text !== undefined && text !== null) { e.textContent = text; }
    return e;
  }
  function fieldErrors(errors) {
    form.querySelectorAll('[data-error]').forEach(function (p) {
      var m = errors && errors[p.getAttribute('data-error')];
      p.hidden = !m; p.textContent = m || '';
    });
  }
  function render(r) {
    var hl = document.getElementById('tool-highlights');
    hl.textContent = '';
    (r.highlights || []).forEach(function (h) {
      var d = el('div', 'hl');
      d.appendChild(el('span', 'hl-value', h[1]));
      d.appendChild(el('span', 'hl-label', h[0]));
      hl.appendChild(d);
    });
    var rows = document.getElementById('tool-rows');
    rows.textContent = '';
    (r.rows || []).forEach(function (row) {
      var tr = el('tr');
      tr.appendChild(el('th', null, row[0]));
      tr.appendChild(el('td', null, row[1]));
      rows.appendChild(tr);
    });
    rows.hidden = !(r.rows || []).length;
    var tables = document.getElementById('tool-tables');
    tables.textContent = '';
    (r.tables || []).forEach(function (t) {
      var wrap = el('div', 'table-wrap');
      if (t.title) { wrap.appendChild(el('h3', null, t.title)); }
      var table = el('table', 'data');
      var thead = el('thead'), htr = el('tr');
      t.columns.forEach(function (c) { htr.appendChild(el('th', null, c)); });
      thead.appendChild(htr); table.appendChild(thead);
      var tb = el('tbody');
      t.rows.forEach(function (row) {
        var tr = el('tr');
        row.forEach(function (c, i) { tr.appendChild(el(i === 0 ? 'th' : 'td', null, c)); });
        tb.appendChild(tr);
      });
      table.appendChild(tb);
      wrap.appendChild(table);
      if (t.copy) {
        var btn = el('button', 'site-btn site-btn-ghost no-print', 'Copy all');
        btn.type = 'button';
        btn.addEventListener('click', function () {
          var text = t.rows.map(function (r) { return r[r.length - 1]; }).join('\n');
          if (navigator.clipboard) { navigator.clipboard.writeText(text).then(function () { btn.textContent = 'Copied'; }); }
        });
        wrap.appendChild(btn);
      }
      tables.appendChild(wrap);
    });
    var notes = document.getElementById('tool-notes');
    notes.textContent = '';
    (r.notes || []).forEach(function (n) { notes.appendChild(el('li', null, n)); });
    box.hidden = false;
  }

  var calculate = GST.debounce(function () {
    var my = ++seq;
    fetch(base + '/api/public/tools/' + encodeURIComponent(slug), {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(collect())
    }).then(function (res) { return res.json(); }).then(function (res) {
      if (my !== seq) { return; }
      if (!res.ok) {
        fieldErrors(res.errors || {});
        var unplaced = res.errors ? Object.keys(res.errors).filter(function (k) { return !form.querySelector('[data-error="' + k + '"]'); }) : [];
        err.textContent = res.errors ? unplaced.map(function (k) { return res.errors[k]; }).join(' ') : res.error;
        err.hidden = !err.textContent;
        box.hidden = true;
        return;
      }
      fieldErrors({}); err.hidden = true;
      render(res.result);
    }).catch(function () {
      if (my !== seq) { return; }
      err.textContent = 'Could not reach the server. Check your connection.'; err.hidden = false;
    });
  }, 300);

  form.addEventListener('input', calculate);
  form.addEventListener('change', calculate);
  form.addEventListener('submit', function (e) { e.preventDefault(); calculate(); });

  // Calculate straight away if every required field already has a value.
  var empty = Array.prototype.some.call(form.querySelectorAll('input[inputmode]'), function (i) { return i.value === ''; });
  if (!empty) { calculate(); }
})();

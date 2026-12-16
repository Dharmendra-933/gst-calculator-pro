/* Manual journal: add/remove lines and show running debit/credit totals. The server checks the balance. */
(function () {
  'use strict';
  var table = document.getElementById('jl-table');
  if (!table) { return; }
  var tbody = table.querySelector('tbody'), tpl = document.getElementById('jl-row');
  function cents(s) { s = String(s || '').replace(/,/g, '').trim(); if (!/^\d+(\.\d{0,2})?$/.test(s)) { return 0; } var p = s.split('.'); return parseInt(p[0], 10) * 100 + parseInt(((p[1] || '') + '00').slice(0, 2), 10); }
  function fmt(c) { return GST.fmt(Math.floor(c / 100) + '.' + ('0' + (c % 100)).slice(-2)); }
  function renumber() { tbody.querySelectorAll('tr').forEach(function (tr, i) { tr.querySelectorAll('[name^="lines["]').forEach(function (el) { el.name = el.name.replace(/^lines\[\d+\]/, 'lines[' + i + ']'); }); }); }
  function total() {
    var dr = 0, cr = 0;
    tbody.querySelectorAll('tr').forEach(function (tr) { dr += cents(tr.querySelector('[name$="[debit]"]').value); cr += cents(tr.querySelector('[name$="[credit]"]').value); });
    document.getElementById('jl-dr').textContent = fmt(dr); document.getElementById('jl-cr').textContent = fmt(cr);
    document.getElementById('jl-diff').textContent = dr === cr ? (dr ? 'Balanced' : '') : 'Difference ' + fmt(Math.abs(dr - cr));
  }
  document.getElementById('jl-add').addEventListener('click', function () { tbody.appendChild(tpl.content.firstElementChild.cloneNode(true)); renumber(); });
  tbody.addEventListener('click', function (e) { if (e.target.classList.contains('js-remove') && tbody.querySelectorAll('tr').length > 2) { e.target.closest('tr').remove(); renumber(); total(); } });
  tbody.addEventListener('input', total);
  total();
})();

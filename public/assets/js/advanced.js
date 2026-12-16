/* Multi-item GST calculator. Server computes every figure; this script only collects and displays. */
(function () {
  'use strict';
  var form = document.getElementById('adv-form');
  if (!form) { return; }
  var tbody = document.querySelector('#items-table tbody');
  var tpl = document.getElementById('item-row');
  var errBox = document.getElementById('adv-error');
  var saveBtn = document.getElementById('adv-save-btn');
  var supply = { supply_type: 'intra', ut: false };
  var lastInput = null, seq = 0;

  function addRow() {
    var row = tpl.content.firstElementChild.cloneNode(true);
    tbody.appendChild(row);
    renumber();
    row.querySelector('input[name="description"]').focus();
  }
  function renumber() { tbody.querySelectorAll('tr').forEach(function (tr, i) { tr.querySelector('.idx').textContent = i + 1; }); }
  function v(tr, n) { return tr.querySelector('[name="' + n + '"]').value.trim().replace(/,/g, ''); }

  function collect() {
    var items = [];
    tbody.querySelectorAll('tr').forEach(function (tr) {
      if (v(tr, 'amount') === '') { return; }
      items.push({
        description: v(tr, 'description'), hsn: v(tr, 'hsn'), quantity: v(tr, 'quantity') || '1', amount: v(tr, 'amount'),
        price_mode: v(tr, 'price_mode'), discount_type: 'percent', discount_value: v(tr, 'discount_value') || '0',
        rate: v(tr, 'rate'), cess_rate: v(tr, 'cess_rate') || '0'
      });
    });
    return { supply_type: supply.supply_type, ut: supply.ut, round_off: document.getElementById('round_off').checked, items: items };
  }

  function setText(sel, val) { document.querySelectorAll(sel).forEach(function (el) { el.textContent = val; }); }

  function render(r) {
    var filled = tbody.querySelectorAll('tr');
    var li = 0;
    filled.forEach(function (tr) {
      var line = v(tr, 'amount') === '' ? null : r.lines[li++];
      ['taxable_value', 'total_tax', 'total'].forEach(function (k) {
        tr.querySelector('[data-line="' + k + '"]').textContent = line ? GST.fmt(line[k]) : '-';
      });
    });
    Object.keys(r.totals).forEach(function (k) {
      var el = document.querySelector('[data-total="' + k + '"]'); if (el) { el.textContent = GST.fmt(r.totals[k]); }
    });
    var sb = document.querySelector('#rate-summary tbody');
    sb.textContent = '';
    r.rate_summary.forEach(function (s) {
      var tr = document.createElement('tr');
      [s.gst_rate + '%' + (s.cess_rate !== '0' ? ' + ' + s.cess_rate + '% cess' : ''), s.taxable_value, s.cgst, s.sgst, s.igst, s.cess].forEach(function (val, i) {
        var td = document.createElement('td'); td.textContent = i === 0 ? val : GST.fmt(val); if (i > 0) { td.className = 'num'; } tr.appendChild(td);
      });
      sb.appendChild(tr);
    });
    setText('.js-state-label', r.state_tax_label || (supply.ut ? 'UTGST' : 'SGST'));
    document.getElementById('amount-words').textContent = r.amount_in_words;
  }

  function clearTotals() {
    document.querySelectorAll('[data-total],[data-line]').forEach(function (el) { el.textContent = '-'; });
    document.querySelector('#rate-summary tbody').textContent = '';
    document.getElementById('amount-words').textContent = '';
    if (saveBtn) { saveBtn.disabled = true; }
    lastInput = null;
  }

  var calculate = GST.debounce(function () {
    var input = collect();
    if (!input.items.length) { errBox.hidden = true; clearTotals(); return; }
    var my = ++seq;
    GST.api('POST', '/gst/calculate-invoice', input).then(function (res) {
      if (my !== seq) { return; }
      if (!res.ok) {
        errBox.hidden = false;
        errBox.textContent = res.errors ? Object.keys(res.errors).map(function (k) { return res.errors[k]; }).join(' ') : res.error;
        clearTotals(); return;
      }
      errBox.hidden = true; render(res.result); lastInput = input;
      if (saveBtn) { saveBtn.disabled = false; }
    });
  }, 300);

  function updateSupply() {
    GST.api('POST', '/gst/supply-type', {
      supplier_state: document.getElementById('supplier_state').value,
      place_of_supply: document.getElementById('place_of_supply').value,
      sez_or_export: document.getElementById('sez_or_export').checked
    }).then(function (res) {
      if (!res.ok) { return; }
      supply = res.result;
      document.getElementById('supply-info').textContent = supply.supply_type === 'intra'
        ? 'Intra-state supply: CGST + ' + (supply.ut ? 'UTGST' : 'SGST') + ' will be charged.'
        : 'Inter-state supply: IGST will be charged.';
      calculate();
    });
  }

  document.getElementById('add-item').addEventListener('click', addRow);
  tbody.addEventListener('click', function (e) {
    if (e.target.classList.contains('js-remove')) { e.target.closest('tr').remove(); renumber(); calculate(); }
  });
  form.addEventListener('input', function (e) { if (!e.target.closest('.grid-3')) { calculate(); } });
  form.addEventListener('change', function (e) {
    if (['supplier_state', 'place_of_supply', 'sez_or_export'].indexOf(e.target.id) >= 0) { updateSupply(); } else { calculate(); }
  });
  form.addEventListener('submit', function (e) { e.preventDefault(); });

  var saveForm = document.getElementById('adv-save-form');
  if (saveForm) {
    saveForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!lastInput) { return; }
      var st = document.getElementById('adv-save-status');
      saveBtn.disabled = true; st.textContent = 'Saving...';
      GST.api('POST', '/history', { type: 'gst_invoice', title: document.getElementById('adv_title').value, input: lastInput }).then(function (res) {
        st.textContent = res.ok ? 'Saved (#' + res.id + ').' : (res.error || 'Could not save.');
        saveBtn.disabled = false;
      });
    });
  }

  addRow();
  updateSupply();
})();

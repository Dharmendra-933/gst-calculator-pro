/* Sales invoice / purchase bill editor. Totals are a preview from the server API; the server recomputes on save. */
(function () {
  'use strict';
  var form = document.getElementById('inv-form');
  if (!form) { return; }
  var kind = form.getAttribute('data-kind');
  var companyState = form.getAttribute('data-company-state');
  var tbody = document.querySelector('#items-table tbody');
  var tpl = document.getElementById('item-row');
  var errBox = document.getElementById('inv-error');
  var party = document.getElementById('party_id');
  var pos = document.getElementById('place_of_supply');
  var sez = document.getElementById('sez_or_export');
  var products = {}, productList = [], seq = 0;

  function q(tr, n) { return tr.querySelector('[name$="[' + n + ']"]'); }
  function v(tr, n) { var el = q(tr, n); return el ? el.value.trim().replace(/,/g, '') : ''; }

  function renumber() {
    tbody.querySelectorAll('tr').forEach(function (tr, i) {
      tr.querySelector('.idx').textContent = i + 1;
      tr.querySelectorAll('[name^="items["]').forEach(function (el) { el.name = el.name.replace(/^items\[\d+\]/, 'items[' + i + ']'); });
    });
  }

  function fillProductSelect(sel) {
    var current = sel.value;
    sel.textContent = '';
    var o = document.createElement('option'); o.value = ''; o.textContent = '- Free text -'; sel.appendChild(o);
    productList.forEach(function (p) {
      var op = document.createElement('option'); op.value = p.id;
      op.textContent = p.name + (p.sku ? ' [' + p.sku + ']' : '');
      if (String(p.id) === current) { op.selected = true; }
      sel.appendChild(op);
    });
  }

  function applyProduct(tr) {
    var p = products[q(tr, 'product_id').value];
    if (!p) { return; }
    q(tr, 'description').value = p.name;
    q(tr, 'hsn').value = p.hsn || '';
    q(tr, 'unit').value = p.unit;
    q(tr, 'unit_price').value = kind === 'sale' ? p.sale_price : p.purchase_price;
    q(tr, 'price_mode').value = p.price_mode;
    q(tr, 'gst_rate').value = p.gst_rate;
    q(tr, 'cess_rate').value = p.cess_rate;
  }

  function addRow() {
    var tr = tpl.content.firstElementChild.cloneNode(true);
    tbody.appendChild(tr);
    fillProductSelect(q(tr, 'product_id'));
    renumber();
    q(tr, 'product_id').focus();
  }

  function supply() {
    var from = kind === 'sale' ? companyState : (party.selectedOptions[0] && party.selectedOptions[0].getAttribute('data-state')) || companyState;
    var intra = !sez.checked && from === pos.value;
    var ut = intra && (form.getAttribute('data-ut-codes') || '').split(',').indexOf(pos.value) >= 0;
    document.getElementById('supply-info').textContent = intra
      ? 'Intra-state supply: CGST + ' + (ut ? 'UTGST' : 'SGST') + '.' : 'Inter-state supply: IGST.';
    return { supply_type: intra ? 'intra' : 'inter', ut: ut };
  }

  function clear() {
    document.querySelectorAll('[data-total],[data-line]').forEach(function (el) { el.textContent = '-'; });
  }

  var calculate = GST.debounce(function () {
    var s = supply(), items = [], rows = [];
    tbody.querySelectorAll('tr').forEach(function (tr) {
      if (v(tr, 'unit_price') === '') { return; }
      rows.push(tr);
      items.push({ description: v(tr, 'description'), hsn: v(tr, 'hsn'), quantity: v(tr, 'quantity') || '1', amount: v(tr, 'unit_price'),
        price_mode: v(tr, 'price_mode'), discount_type: 'percent', discount_value: v(tr, 'discount_pct') || '0', rate: v(tr, 'gst_rate'), cess_rate: v(tr, 'cess_rate') || '0' });
    });
    if (!items.length) { clear(); errBox.hidden = true; return; }
    var my = ++seq;
    GST.api('POST', '/gst/calculate-invoice', { supply_type: s.supply_type, ut: s.ut, round_off: document.getElementById('round_off').checked, items: items }).then(function (res) {
      if (my !== seq) { return; }
      if (!res.ok) {
        clear();
        if (res.status === 403) { errBox.hidden = true; return; }
        errBox.hidden = false;
        errBox.textContent = res.errors ? Object.keys(res.errors).map(function (k) { return res.errors[k]; }).join(' ') : (res.error || '');
        return;
      }
      errBox.hidden = true;
      var r = res.result;
      tbody.querySelectorAll('[data-line]').forEach(function (el) { el.textContent = '-'; });
      rows.forEach(function (tr, i) {
        ['taxable_value', 'total_tax', 'total'].forEach(function (k) { tr.querySelector('[data-line="' + k + '"]').textContent = GST.fmt(r.lines[i][k]); });
      });
      Object.keys(r.totals).forEach(function (k) { var el = document.querySelector('[data-total="' + k + '"]'); if (el) { el.textContent = GST.fmt(r.totals[k]); } });
      document.querySelectorAll('.js-state-label').forEach(function (el) { el.textContent = r.state_tax_label || 'SGST'; });
    });
  }, 300);

  document.getElementById('add-item').addEventListener('click', addRow);
  tbody.addEventListener('click', function (e) {
    if (!e.target.classList.contains('js-remove')) { return; }
    if (tbody.querySelectorAll('tr').length === 1) { addRow(); }
    e.target.closest('tr').remove(); renumber(); calculate();
  });
  tbody.addEventListener('change', function (e) { if (e.target.classList.contains('js-product')) { applyProduct(e.target.closest('tr')); } calculate(); });
  tbody.addEventListener('input', calculate);
  party.addEventListener('change', function () {
    var st = party.selectedOptions[0] && party.selectedOptions[0].getAttribute('data-state');
    if (st && kind === 'sale') { pos.value = st; }
    calculate();
  });
  [pos, sez, document.getElementById('round_off')].forEach(function (el) { el.addEventListener('change', calculate); });

  fetch(GST.basePath + '/products/lookup', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
    .then(function (r) { return r.ok ? r.json() : { products: [] }; })
    .then(function (d) {
      productList = d.products || [];
      productList.forEach(function (p) { products[p.id] = p; });
      tbody.querySelectorAll('.js-product').forEach(fillProductSelect);
    }).catch(function () { /* products are optional: free-text lines still work */ });

  calculate();
})();

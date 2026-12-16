/* Basic GST calculator: sends inputs to the server, renders server-computed results. */
(function () {
  'use strict';
  var form = document.getElementById('gst-form');
  if (!form) { return; }
  var rateSel = document.getElementById('rate');
  var customWrap = document.getElementById('custom-rate-wrap');
  var customRate = document.getElementById('custom_rate');
  var saveBtn = document.getElementById('save-btn');
  var saveForm = document.getElementById('save-form');
  var status = document.getElementById('save-status');
  var lastInput = null;
  var seq = 0;

  function radio(name) { var r = form.querySelector('input[name="' + name + '"]:checked'); return r ? r.value : ''; }
  function val(id) { return document.getElementById(id).value.trim().replace(/,/g, ''); }

  function collect() {
    return {
      amount: val('amount'),
      rate: rateSel.value === 'custom' ? val('custom_rate') : rateSel.value,
      quantity: val('quantity') || '1',
      price_mode: radio('price_mode'),
      supply_type: radio('supply_type'),
      ut: form.querySelector('input[name="ut"]').checked,
      cess_rate: val('cess_rate') || '0',
      cess_per_unit: val('cess_per_unit') || '0',
      discount_type: document.getElementById('discount_type').value,
      discount_value: val('discount_value') || '0'
    };
  }

  function showErrors(errors) {
    form.querySelectorAll('[data-error]').forEach(function (p) {
      var msg = errors && errors[p.getAttribute('data-error')];
      p.hidden = !msg; p.textContent = msg || '';
    });
  }

  function clearResult() {
    document.querySelectorAll('#result-table [data-out]').forEach(function (td) { if (td.classList.contains('num')) { td.textContent = '-'; } });
    if (saveBtn) { saveBtn.disabled = true; }
    lastInput = null;
  }

  function render(r) {
    document.querySelectorAll('#result-table [data-out]').forEach(function (el) {
      var k = el.getAttribute('data-out'), v = r[k];
      el.textContent = el.classList.contains('num') ? GST.fmt(v) : (v === null ? '' : v);
    });
    var intra = r.supply_type === 'intra';
    document.querySelectorAll('#result-table [data-row="intra"]').forEach(function (tr) { tr.hidden = !intra; });
    document.querySelectorAll('#result-table [data-row="inter"]').forEach(function (tr) { tr.hidden = intra; });
  }

  var calculate = GST.debounce(function () {
    var input = collect();
    if (input.amount === '' || input.rate === '') { showErrors({}); clearResult(); return; }
    var my = ++seq;
    GST.api('POST', '/gst/calculate', input).then(function (res) {
      if (my !== seq) { return; } // a newer request is in flight
      if (!res.ok) { showErrors(res.errors || { amount: res.error }); clearResult(); return; }
      showErrors({}); render(res.result); lastInput = input;
      if (saveBtn) { saveBtn.disabled = false; }
    });
  }, 250);

  rateSel.addEventListener('change', function () { customWrap.hidden = rateSel.value !== 'custom'; calculate(); });
  form.addEventListener('input', calculate);
  form.addEventListener('change', calculate);
  form.addEventListener('submit', function (e) { e.preventDefault(); calculate(); });

  if (saveForm) {
    saveForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!lastInput) { return; }
      saveBtn.disabled = true; status.textContent = 'Saving...';
      GST.api('POST', '/history', { type: 'gst_line', title: document.getElementById('save_title').value, input: lastInput }).then(function (res) {
        status.textContent = res.ok ? 'Saved (#' + res.id + ').' : (res.error || 'Could not save.');
        saveBtn.disabled = false;
      });
    });
  }

  // Reverse calculator
  var rev = document.getElementById('reverse-form');
  rev.addEventListener('submit', function (e) {
    e.preventDefault();
    var err = document.getElementById('reverse-error'), out = document.getElementById('reverse-out');
    GST.api('POST', '/gst/reverse', { gst_amount: val('rev_gst'), rate: val('rev_rate') }).then(function (res) {
      if (!res.ok) {
        err.hidden = false; out.textContent = '';
        err.textContent = res.errors ? Object.keys(res.errors).map(function (k) { return res.errors[k]; }).join(' ') : res.error;
        return;
      }
      err.hidden = true;
      out.textContent = 'Taxable value: ₹ ' + GST.fmt(res.result.taxable_value) + '  |  GST: ₹ ' + GST.fmt(res.result.gst_amount)
        + '  |  Total: ₹ ' + GST.fmt(res.result.total);
    });
  });
})();

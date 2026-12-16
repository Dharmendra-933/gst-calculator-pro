/* Public free GST calculator. Every figure comes from the server (/api/public/...). */
(function () {
  'use strict';
  var base = (document.querySelector('meta[name="base-path"]') || {}).content || '';
  var RUPEE = '₹';

  function call(method, path, body) {
    var opts = { method: method, credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
    if (body) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
    return fetch(base + '/api/public' + path, opts).then(function (r) {
      return r.json().catch(function () { return { ok: false, error: 'Unexpected server response.' }; });
    }, function () { return { ok: false, error: 'Network error. Please check your connection.' }; });
  }
  function errText(res) {
    if (res.errors) { return Object.keys(res.errors).map(function (k) { return res.errors[k]; }).join(' '); }
    return res.error || 'Something went wrong.';
  }
  function clean(v) { return v.trim().replace(/,/g, ''); }
  function money(v) { return RUPEE + GST.fmt(v); }
  // Pages may include only some of the forms below (e.g. the home page has just the calculator).
  function on(id, type, fn) { var el = document.getElementById(id); if (el) { el.addEventListener(type, fn); } }

  // --- Main calculator ---
  var amount = document.getElementById('sc-amount');
  if (amount) {
  var rate = document.getElementById('sc-rate');
  var custom = document.getElementById('sc-custom-rate');
  var mode = document.getElementById('sc-mode');
  var err = document.getElementById('sc-error');
  var split = document.getElementById('sc-split');
  var out = { actual: document.getElementById('sc-actual'), gst: document.getElementById('sc-gst'), total: document.getElementById('sc-total') };
  var seq = 0;

  function reset() {
    out.actual.textContent = out.gst.textContent = out.total.textContent = RUPEE + '0';
    split.hidden = true;
  }

  var calculate = GST.debounce(function () {
    var a = clean(amount.value);
    var r = rate.value === 'custom' ? clean(custom.value) : rate.value;
    if (a === '' || r === '') { err.hidden = true; reset(); return; }
    var my = ++seq;
    call('POST', '/gst/calculate', { amount: a, rate: r, price_mode: mode.value }).then(function (res) {
      if (my !== seq) { return; }
      if (!res.ok) { err.textContent = errText(res); err.hidden = false; reset(); return; }
      err.hidden = true;
      var x = res.result;
      out.actual.textContent = money(x.actual_amount);
      out.gst.textContent = money(x.gst_amount);
      out.total.textContent = money(x.total_amount);
      document.getElementById('sc-intra').textContent =
        'CGST ' + x.half_rate + '% ' + money(x.cgst) + ' + SGST/UTGST ' + x.half_rate + '% ' + money(x.sgst);
      document.getElementById('sc-inter').textContent =
        'IGST ' + x.gst_rate + '% ' + money(x.igst) + (x.igst_total_amount !== x.total_amount ? ' (total ' + money(x.igst_total_amount) + ')' : '');
      split.hidden = x.gst_rate === '0';
    });
  }, 250);

  rate.addEventListener('change', function () {
    custom.hidden = rate.value !== 'custom';
    if (!custom.hidden) { custom.focus(); }
    calculate();
  });
  [amount, custom].forEach(function (el) { el.addEventListener('input', calculate); });
  mode.addEventListener('change', calculate);
  on('site-calc', 'submit', function (e) { e.preventDefault(); calculate(); });
  }

  // --- Reverse GST ---
  on('site-reverse', 'submit', function (e) {
    e.preventDefault();
    var rerr = document.getElementById('rv-error'), rout = document.getElementById('rv-out');
    call('POST', '/gst/reverse', { gst_amount: clean(document.getElementById('rv-gst').value), rate: clean(document.getElementById('rv-rate').value) })
      .then(function (res) {
        if (!res.ok) { rerr.textContent = errText(res); rerr.hidden = false; rout.textContent = ''; return; }
        rerr.hidden = true;
        rout.textContent = 'Taxable value ' + money(res.result.taxable_value) + '  +  GST ' + money(res.result.gst_amount)
          + '  =  Total ' + money(res.result.total);
      });
  });

  // --- GSTIN checker ---
  on('site-gstin', 'submit', function (e) {
    e.preventDefault();
    var g = document.getElementById('gs-in').value.trim().toUpperCase();
    var box = document.getElementById('gs-out');
    box.textContent = '';
    if (!/^[0-9A-Z]{1,15}$/.test(g)) { box.textContent = 'Enter the 15-character GSTIN (letters and digits only).'; return; }
    call('GET', '/gst/gstin/' + encodeURIComponent(g)).then(function (res) {
      if (!res.ok) { box.textContent = errText(res); return; }
      var r = res.result, dl = document.createElement('dl');
      [['Result', r.valid ? 'Valid format and check digit' : 'Invalid'], ['Details', r.message],
       ['State', r.state ? r.state_code + ' - ' + r.state : null], ['PAN', r.pan]].forEach(function (p) {
        if (!p[1]) { return; }
        var dt = document.createElement('dt'), dd = document.createElement('dd');
        dt.textContent = p[0]; dd.textContent = p[1];
        if (p[0] === 'Result') { dd.className = r.valid ? 'ok' : 'bad'; }
        dl.appendChild(dt); dl.appendChild(dd);
      });
      box.appendChild(dl);
    });
  });
})();

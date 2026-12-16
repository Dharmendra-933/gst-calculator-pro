/* Generic printable document builder (invoice, quotation, PO, receipt, payslip, statements...).
   Layout comes from the JSON config; every total comes from POST /api/public/doc/{slug}. Nothing is stored. */
(function () {
  'use strict';
  var root = document.getElementById('doc');
  var cfgEl = document.getElementById('doc-config');
  if (!root || !cfgEl) { return; }
  var cfg = JSON.parse(cfgEl.textContent);
  var base = (document.querySelector('meta[name="base-path"]') || {}).content || '';
  var errBox = document.getElementById('doc-error');
  var seq = 0;

  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) { e.className = cls; }
    if (text !== undefined && text !== null) { e.textContent = text; }
    return e;
  }
  function today() { var d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
  function thisMonth() { return today().slice(0, 7); }

  /** Build an input for a field definition. */
  function input(f, extraCls) {
    var type = f.type || 'text', e;
    if (type === 'textarea') {
      e = el('textarea', 'doc-in'); e.rows = 2;
      e.addEventListener('input', function () { e.rows = Math.max(2, e.value.split('\n').length); });
    } else if (type === 'state') {
      e = el('select', 'doc-in');
      e.appendChild(new Option('Select state', ''));
      Object.keys(cfg.states).forEach(function (code) { e.appendChild(new Option(code + ' - ' + cfg.states[code], code)); });
    } else if (type === 'gst') {
      e = el('select', 'doc-in');
      (cfg.gst_rates || []).forEach(function (r) { var o = new Option(r.rate + '%' + (r.legacy ? '*' : ''), r.rate); if (r.rate === '18') { o.selected = true; } e.appendChild(o); });
    } else if (type === 'select') {
      e = el('select', 'doc-in');
      e.appendChild(new Option('', ''));
      (f.options || []).forEach(function (o) { e.appendChild(new Option(o, o)); });
      if (f.default) { e.value = f.default; }
    } else {
      e = el('input', 'doc-in');
      e.type = type === 'date' ? 'date' : (type === 'month' ? 'month' : 'text');
      if (type === 'num') { e.inputMode = 'decimal'; e.classList.add('num'); }
      if (type === 'date' && /^(date|paydate)$/.test(f.name)) { e.value = today(); }
      if (type === 'month') { e.value = thisMonth(); }
      if (f.default !== undefined && type !== 'date') { e.value = f.default; }
      if (f.upper) { e.classList.add('upper'); e.maxLength = 15; }
    }
    if (extraCls) { e.classList.add(extraCls); }
    e.setAttribute('aria-label', f.label);
    if (type !== 'select' && type !== 'state' && type !== 'gst' && type !== 'date' && type !== 'month') { e.placeholder = f.label; }
    return e;
  }

  // ---------- Header ----------
  var head = el('div', 'doc-head');
  var brand = el('div', 'doc-brand');
  if (cfg.logo) {
    var logoWrap = el('label', 'doc-logo');
    var logoImg = el('img'); logoImg.alt = ''; logoImg.hidden = true;
    var logoHint = el('span', 'no-print', '+ Add logo');
    var logoFile = el('input'); logoFile.type = 'file'; logoFile.accept = 'image/png,image/jpeg,image/svg+xml,image/webp'; logoFile.className = 'visually-hidden';
    logoFile.addEventListener('change', function () {
      var file = logoFile.files[0];
      if (!file) { return; }
      if (file.size > 1024 * 1024) { alert('Please choose an image under 1 MB.'); return; }
      var reader = new FileReader();
      reader.onload = function () { logoImg.src = reader.result; logoImg.hidden = false; logoHint.hidden = true; };
      reader.readAsDataURL(file);
    });
    logoWrap.appendChild(logoImg); logoWrap.appendChild(logoHint); logoWrap.appendChild(logoFile);
    brand.appendChild(logoWrap);
  }
  brand.appendChild(el('h2', 'doc-title', cfg.heading));
  head.appendChild(brand);
  var meta = el('div', 'doc-meta');
  var metaInputs = {};
  (cfg.meta || []).forEach(function (f) {
    var row = el('label', 'doc-meta-row');
    row.appendChild(el('span', null, f.label));
    var inp = input(f); metaInputs[f.name] = inp;
    row.appendChild(inp);
    meta.appendChild(row);
  });
  head.appendChild(meta);
  root.appendChild(head);

  // ---------- Parties ----------
  var blockInputs = {};
  if ((cfg.blocks || []).length) {
    var parties = el('div', 'doc-parties');
    cfg.blocks.forEach(function (b) {
      var box = el('div', 'doc-party');
      box.appendChild(el('h3', null, b.label));
      blockInputs[b.key] = {};
      b.fields.forEach(function (f) {
        var inp = input(f, 'doc-in-block');
        blockInputs[b.key][f.name] = inp;
        box.appendChild(inp);
      });
      parties.appendChild(box);
    });
    root.appendChild(parties);
  }
  var supplyInfo = el('p', 'doc-supply');
  if (cfg.mode === 'gst') { root.appendChild(supplyInfo); }

  // ---------- Barcode (shipping label) ----------
  var barcodeCanvas = null;
  if (cfg.barcode && typeof JsBarcode !== 'undefined') {
    barcodeCanvas = el('canvas', 'doc-barcode');
    root.appendChild(barcodeCanvas);
    var src = metaInputs[cfg.barcode];
    var drawBarcode = function () {
      var v = src.value.trim();
      barcodeCanvas.hidden = v === '';
      if (v) { try { JsBarcode(barcodeCanvas, v, { format: 'CODE128', height: 70, margin: 6 }); } catch (e) { barcodeCanvas.hidden = true; } }
    };
    src.addEventListener('input', drawBarcode);
    drawBarcode();
  }

  // ---------- Item sections ----------
  var sectionBodies = {};
  (cfg.sections || []).forEach(function (s) {
    var wrap = el('div', 'doc-section');
    if (s.title) { wrap.appendChild(el('h3', null, s.title)); }
    var scroll = el('div', 'doc-table-scroll');
    var table = el('table', 'doc-items');
    var thead = el('thead'), htr = el('tr');
    htr.appendChild(el('th', 'col-idx', '#'));
    s.columns.forEach(function (c) { htr.appendChild(el('th', (c.wide ? 'col-wide' : '') + (c.type === 'num' || c.type === 'gst' ? ' num' : ''), c.label)); });
    (s.computed || []).forEach(function (c) { htr.appendChild(el('th', 'num', c.label)); });
    htr.appendChild(el('th', 'no-print col-x'));
    thead.appendChild(htr); table.appendChild(thead);
    var tbody = el('tbody');
    table.appendChild(tbody);
    scroll.appendChild(table);
    wrap.appendChild(scroll);
    sectionBodies[s.key] = { tbody: tbody, def: s };

    var add = el('button', 'site-btn site-btn-ghost no-print doc-add', '+ Add row');
    add.type = 'button';
    add.addEventListener('click', function () { addRow(s.key, {}); var i = tbody.lastChild.querySelector('input'); if (i) { i.focus(); } });
    wrap.appendChild(add);
    root.appendChild(wrap);

    (s.preset || []).forEach(function (p) { addRow(s.key, p); });
    for (var i = 0; i < (s.rows || 0); i++) { addRow(s.key, {}); }
  });

  function addRow(key, values) {
    var sec = sectionBodies[key], s = sec.def;
    var tr = el('tr');
    tr.appendChild(el('td', 'col-idx'));
    s.columns.forEach(function (c) {
      var td = el('td', c.wide ? 'col-wide' : '');
      var inp = input(c, 'doc-cell');
      inp.setAttribute('data-col', c.name);
      if (values[c.name] !== undefined) { inp.value = values[c.name]; }
      td.appendChild(inp);
      tr.appendChild(td);
    });
    (s.computed || []).forEach(function (c) { var td = el('td', 'num computed', ''); td.setAttribute('data-computed', c.key); tr.appendChild(td); });
    var x = el('td', 'no-print col-x');
    var rm = el('button', 'doc-remove', '×'); rm.type = 'button'; rm.setAttribute('aria-label', 'Remove row');
    rm.addEventListener('click', function () { tr.remove(); renumber(); recalc(); });
    x.appendChild(rm); tr.appendChild(x);
    sec.tbody.appendChild(tr);
    renumber();
  }
  function renumber() {
    Object.keys(sectionBodies).forEach(function (k) {
      sectionBodies[k].tbody.querySelectorAll('tr').forEach(function (tr, i) {
        tr.querySelector('.col-idx').textContent = i + 1;
        var empty = Array.prototype.every.call(tr.querySelectorAll('input[data-col]'), function (inp) {
          return inp.value.trim() === '' || (inp.classList.contains('num') && (inp.value === '1' || inp.value === '0') && inp.getAttribute('data-col') !== 'amount');
        });
        tr.classList.toggle('row-empty', empty);
      });
    });
  }

  // ---------- Extra numbers, totals, footer ----------
  var numberInputs = {};
  var bottom = el('div', 'doc-bottom');
  var left = el('div', 'doc-bottom-left');
  var right = el('div', 'doc-totals');
  if ((cfg.extra_numbers || []).length) {
    var extra = el('div', 'doc-extra');
    cfg.extra_numbers.forEach(function (f) {
      var row = el('label', 'doc-meta-row');
      row.appendChild(el('span', null, f.label));
      var inp = input({ name: f.name, label: f.label, type: 'num', default: f.default });
      numberInputs[f.name] = inp;
      row.appendChild(inp);
      extra.appendChild(row);
    });
    right.appendChild(extra);
  }
  var roundOff = null;
  if (cfg.round_off) {
    var rl = el('label', 'doc-check no-print');
    roundOff = el('input'); roundOff.type = 'checkbox'; roundOff.checked = true;
    rl.appendChild(roundOff); rl.appendChild(document.createTextNode(' Round off total to nearest rupee'));
    right.appendChild(rl);
  }
  var totalsTable = el('table', 'doc-totals-table');
  right.appendChild(totalsTable);
  var words = el('p', 'doc-words');
  left.appendChild(words);
  (cfg.footer || []).forEach(function (f) {
    var box = el('div', 'doc-foot');
    box.appendChild(el('h4', null, f.label));
    box.appendChild(input(f));
    left.appendChild(box);
  });
  bottom.appendChild(left); bottom.appendChild(right);
  root.appendChild(bottom);

  if (cfg.signature) {
    var sig = el('div', 'doc-signature');
    var forName = el('p', 'doc-sig-for');
    sig.appendChild(forName);
    sig.appendChild(el('div', 'doc-sig-line'));
    sig.appendChild(el('p', null, cfg.signature));
    root.appendChild(sig);
    var fromBlock = blockInputs.from || blockInputs.company;
    var updateFor = function () { var n = fromBlock && fromBlock.name ? fromBlock.name.value.trim() : ''; forName.textContent = n ? 'For ' + n : ''; };
    if (fromBlock && fromBlock.name) { fromBlock.name.addEventListener('input', updateFor); }
  }
  if (cfg.mode === 'gst') {
    root.appendChild(el('p', 'doc-small', 'This is a computer-generated document. Rates marked * are pre-22 Sep 2025 slabs.'));
  }

  // ---------- Calculation ----------
  function payload() {
    var data = { sections: {}, numbers: {} };
    Object.keys(sectionBodies).forEach(function (k) {
      data.sections[k] = [];
      sectionBodies[k].tbody.querySelectorAll('tr').forEach(function (tr) {
        var row = {};
        tr.querySelectorAll('[data-col]').forEach(function (inp) { row[inp.getAttribute('data-col')] = inp.value.trim().replace(/,/g, ''); });
        data.sections[k].push(row);
      });
    });
    Object.keys(numberInputs).forEach(function (k) { data.numbers[k] = numberInputs[k].value.trim().replace(/,/g, ''); });
    if (cfg.mode === 'gst') {
      data.supplier_state = blockInputs.from && blockInputs.from.state ? blockInputs.from.state.value : '';
      data.place_of_supply = blockInputs.to && blockInputs.to.state ? blockInputs.to.state.value : '';
      data.round_off = roundOff ? roundOff.checked : false;
    }
    return data;
  }

  function show(res) {
    Object.keys(res.sections || {}).forEach(function (k) {
      if (!sectionBodies[k]) { return; }
      var rows = sectionBodies[k].tbody.querySelectorAll('tr');
      (res.sections[k] || []).forEach(function (line, i) {
        if (!rows[i]) { return; }
        rows[i].querySelectorAll('[data-computed]').forEach(function (td) {
          td.textContent = line ? line[td.getAttribute('data-computed')] : '';
        });
      });
    });
    totalsTable.textContent = '';
    (res.totals || []).forEach(function (t) {
      var tr = el('tr', t.strong ? 'strong' : '');
      tr.appendChild(el('th', null, t.label));
      tr.appendChild(el('td', null, t.value));
      totalsTable.appendChild(tr);
    });
    words.textContent = res.words ? 'Amount in words: ' + res.words : '';
    if (res.supply) {
      var both = blockInputs.from && blockInputs.from.state && blockInputs.from.state.value && blockInputs.to && blockInputs.to.state && blockInputs.to.state.value;
      supplyInfo.textContent = both
        ? 'Place of supply: ' + cfg.states[blockInputs.to.state.value] + ' (' + (res.supply.supply_type === 'intra'
          ? 'intra-state: CGST + ' + (res.supply.ut ? 'UTGST' : 'SGST') : 'inter-state: IGST') + ')'
        : 'Select both states to apply CGST + SGST or IGST correctly (CGST + SGST is assumed until then).';
    }
  }

  var recalc = GST.debounce(function () {
    renumber();
    if (cfg.mode === 'label') { return; }
    var my = ++seq;
    fetch(base + '/api/public/doc/' + encodeURIComponent(cfg.slug), {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(payload())
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (my !== seq) { return; }
      if (!res.ok) {
        errBox.textContent = res.errors ? Object.keys(res.errors).map(function (k) { return res.errors[k]; }).join(' ') : res.error;
        errBox.hidden = false; return;
      }
      errBox.hidden = true;
      show(res.result);
    }).catch(function () { if (my === seq) { errBox.textContent = 'Could not reach the server.'; errBox.hidden = false; } });
  }, 300);

  root.addEventListener('input', recalc);
  root.addEventListener('change', recalc);
  document.getElementById('doc-reset').addEventListener('click', function () {
    if (window.confirm('Clear everything in this document?')) { window.location.reload(); }
  });
  recalc();
})();

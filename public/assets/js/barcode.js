/* Barcode generator (client-side, JsBarcode MIT). */
(function () {
  'use strict';
  var form = document.getElementById('bc-form');
  if (!form || typeof JsBarcode === 'undefined') { return; }
  var out = document.getElementById('bc-output');
  var err = document.getElementById('bc-error');

  function draw() {
    var format = document.getElementById('bc-format').value;
    var lines = document.getElementById('bc-values').value.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean).slice(0, 100);
    var height = Math.min(300, Math.max(20, parseInt(document.getElementById('bc-height').value, 10) || 80));
    var width = parseInt(document.getElementById('bc-width').value, 10) || 2;
    var showText = document.getElementById('bc-text').checked;
    var bad = [];
    out.textContent = '';
    lines.forEach(function (value) {
      var canvas = document.createElement('canvas');
      var ok = true;
      try {
        JsBarcode(canvas, value, { format: format, width: width, height: height, displayValue: showText, margin: 10,
          valid: function (v) { ok = v; } });
      } catch (e) { ok = false; }
      if (!ok) { bad.push(value); return; }
      var item = document.createElement('figure');
      item.className = 'barcode-item';
      item.appendChild(canvas);
      var a = document.createElement('a');
      a.className = 'no-print';
      a.textContent = 'Download PNG';
      a.download = 'barcode-' + value.replace(/[^A-Za-z0-9_-]/g, '_') + '.png';
      a.href = canvas.toDataURL('image/png');
      item.appendChild(a);
      out.appendChild(item);
    });
    err.hidden = bad.length === 0;
    err.textContent = bad.length ? 'Not valid for ' + format + ': ' + bad.join(', ') : '';
  }

  var debounced = GST.debounce(draw, 250);
  form.addEventListener('input', debounced);
  form.addEventListener('change', debounced);
  draw();
})();

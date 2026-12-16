(function () {
  'use strict';
  var form = document.getElementById('gstin-form');
  if (!form) { return; }
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var g = document.getElementById('gstin').value.trim().toUpperCase();
    var out = document.getElementById('gstin-out');
    if (!/^[0-9A-Z]{1,15}$/.test(g)) { out.textContent = 'Enter up to 15 letters and digits.'; return; }
    GST.api('GET', '/gst/gstin/' + encodeURIComponent(g)).then(function (res) {
      out.textContent = '';
      if (!res.ok) { out.textContent = res.error; return; }
      var r = res.result, dl = document.createElement('dl'); dl.className = 'dl';
      [['Result', r.valid ? 'Valid format and checksum' : 'Invalid'], ['Message', r.message], ['State', r.state ? r.state_code + ' - ' + r.state : null], ['PAN', r.pan]]
        .forEach(function (p) {
          if (!p[1]) { return; }
          var dt = document.createElement('dt'), dd = document.createElement('dd');
          dt.textContent = p[0]; dd.textContent = p[1]; if (p[0] === 'Result') { dd.className = r.valid ? 'ok' : 'bad'; }
          dl.appendChild(dt); dl.appendChild(dd);
        });
      out.appendChild(dl);
    });
  });
})();

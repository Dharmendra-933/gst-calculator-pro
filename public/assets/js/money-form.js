/* Receipt / payment form: show only the open invoices of the chosen party and suggest the balance due. */
(function () {
  'use strict';
  var party = document.getElementById('party_id'), inv = document.getElementById('invoice_id'), amt = document.getElementById('amount');
  if (!party || !inv) { return; }
  function filter() {
    inv.querySelectorAll('option[data-party]').forEach(function (o) {
      var show = !party.value || o.getAttribute('data-party') === party.value;
      o.hidden = !show; o.disabled = !show;
      if (!show && o.selected) { inv.value = ''; }
    });
  }
  party.addEventListener('change', filter);
  inv.addEventListener('change', function () {
    var o = inv.selectedOptions[0];
    if (o && o.getAttribute('data-due')) { amt.value = o.getAttribute('data-due'); if (!party.value) { party.value = o.getAttribute('data-party'); filter(); } }
  });
  filter();
})();

/* Dashboard: tooltip for the activity chart (hover, or keyboard focus on a bar). */
(function () {
  'use strict';
  var chart = document.getElementById('activity-chart');
  var tip = document.getElementById('chart-tip');
  if (!chart || !tip) { return; }
  function show(g) {
    tip.textContent = g.getAttribute('data-tip');
    tip.hidden = false;
    var box = chart.getBoundingClientRect(), r = g.querySelector('.hit').getBoundingClientRect();
    var left = r.left - box.left + r.width / 2 - tip.offsetWidth / 2;
    tip.style.left = Math.max(0, Math.min(left, box.width - tip.offsetWidth)) + 'px';
    tip.style.top = '0px';
    chart.querySelectorAll('.bar-hit.active').forEach(function (a) { a.classList.remove('active'); });
    g.classList.add('active');
  }
  function hide() { tip.hidden = true; chart.querySelectorAll('.bar-hit.active').forEach(function (a) { a.classList.remove('active'); }); }
  chart.querySelectorAll('.bar-hit').forEach(function (g) {
    g.addEventListener('mouseenter', function () { show(g); });
    g.addEventListener('focus', function () { show(g); });
    g.addEventListener('blur', hide);
  });
  chart.addEventListener('mouseleave', hide);
})();

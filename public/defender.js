// Defender POS page: hardware-coverage calculator + the ricochet sound on the demo/trial buttons.
(function () {
  'use strict';

  // ---------- "Do you qualify?" calculator ----------
  // RATE_BPS: what we earn on card volume, in basis points (120 = 1.2%).
  // The hardware must pay for itself in strictly LESS than MONTHS months.
  var STATION_COST = 2300, HANDHELD_COST = 750, RATE_BPS = 120, MONTHS = 4;
  var RATE = RATE_BPS / 10000;
  var $ = function (id) { return document.getElementById(id); };
  var fmt = function (n) { return '$' + Math.round(n).toLocaleString('en-US'); };

  function update() {
    var stations = Number($('q-stations').value) || 1;
    var m = Number($('q-mseries').value) || 0;
    var vol = Number(String($('q-volume').value).replace(/[^0-9.]/g, '')) || 0;
    var cost = stations * STATION_COST + m * HANDHELD_COST;
    // Smallest round $1,000 volume whose earnings over MONTHS months exceed the cost
    // (integer math, so an exact 4.0-month payback never counts).
    var need = (Math.floor(cost * 10000 / (RATE_BPS * MONTHS * 1000)) + 1) * 1000;
    var covered = vol >= need ? cost : Math.min(cost, vol * RATE * MONTHS);
    var pct = cost ? Math.floor(covered / cost * 100) : 0;

    $('q-cost').textContent = fmt(cost);
    $('q-need').textContent = fmt(need) + ' / month';
    document.querySelectorAll('.q-vol').forEach(function (el) { el.textContent = fmt(vol); });
    $('q-pct').textContent = pct + '%';
    $('q-cover').textContent = fmt(covered);
    $('q-due').textContent = fmt(cost - covered);

    $('q-empty').hidden = !!vol;
    $('q-full').hidden = !(vol > 0 && vol >= need);
    $('q-partial').hidden = !(vol > 0 && vol < need);
  }

  if ($('q-stations')) {
    $('q-stations').addEventListener('change', update);
    $('q-mseries').addEventListener('change', update);
    $('q-volume').addEventListener('input', update);
    update();
  }

  // ---------- Ricochet sound (plays once per page visit) ----------
  // Uses /sounds/ricochet.mp3, preloaded so it starts instantly. It never
  // blocks the click: the link opens as normal, and if the browser refuses
  // to play audio, nothing happens.
  var ricochetAudio = null;
  var ricocheted = false;
  try {
    ricochetAudio = new Audio('/sounds/ricochet.mp3');
    ricochetAudio.preload = 'auto';
    ricochetAudio.volume = 0.7;
    ricochetAudio.load();
  } catch (e) { ricochetAudio = null; }

  function ricochet() {
    if (ricocheted || !ricochetAudio) return;
    ricocheted = true;
    try {
      ricochetAudio.currentTime = 0;
      var playing = ricochetAudio.play();
      if (playing && playing.catch) playing.catch(function () {});
    } catch (e) {}
  }

  document.querySelectorAll('.js-ricochet').forEach(function (el) {
    el.addEventListener('click', ricochet);
  });
})();

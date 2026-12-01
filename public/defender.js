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
  var ricocheted = false;
  function ricochet() {
    try {
      if (ricocheted) return;
      var AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) return;
      var ctx = new AC();
      var play = function () {
        ricocheted = true;
        var t = ctx.currentTime + 0.02;
        var sr = ctx.sampleRate;
        var noiseBuf = function (sec, decay) {
          var n = Math.floor(sr * sec), b = ctx.createBuffer(1, n, sr), d = b.getChannelData(0);
          for (var i = 0; i < n; i++) { d[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / n, decay); }
          return b;
        };
        var comp = ctx.createDynamicsCompressor();
        comp.threshold.value = -10; comp.ratio.value = 6;
        var master = ctx.createGain(); master.gain.value = 0.9;
        comp.connect(master); master.connect(ctx.destination);
        var verb = ctx.createConvolver();
        var ir = ctx.createBuffer(2, Math.floor(sr * 1.6), sr);
        for (var c = 0; c < 2; c++) {
          var d = ir.getChannelData(c);
          for (var i = 0; i < d.length; i++) { d[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / d.length, 3.5); }
        }
        verb.buffer = ir;
        var wet = ctx.createGain(); wet.gain.value = 0.35;
        verb.connect(wet); wet.connect(comp);
        var out = function (node) { node.connect(comp); node.connect(verb); };

        var shot = ctx.createBufferSource(); shot.buffer = noiseBuf(0.18, 4);
        var shotLp = ctx.createBiquadFilter(); shotLp.type = 'lowpass';
        shotLp.frequency.setValueAtTime(6000, t); shotLp.frequency.exponentialRampToValueAtTime(400, t + 0.18);
        var shotG = ctx.createGain(); shotG.gain.value = 1.0;
        shot.connect(shotLp); shotLp.connect(shotG); out(shotG); shot.start(t);

        var thump = ctx.createOscillator(); thump.type = 'sine';
        thump.frequency.setValueAtTime(140, t); thump.frequency.exponentialRampToValueAtTime(40, t + 0.2);
        var thumpG = ctx.createGain(); thumpG.gain.setValueAtTime(0.9, t); thumpG.gain.exponentialRampToValueAtTime(0.0001, t + 0.22);
        thump.connect(thumpG); out(thumpG); thump.start(t); thump.stop(t + 0.25);

        var r = t + 0.07, dur = 0.85;
        var lfo = ctx.createOscillator(); lfo.frequency.setValueAtTime(34, r); lfo.frequency.linearRampToValueAtTime(18, r + dur);
        var lfoG = ctx.createGain(); lfoG.gain.value = 55;
        lfo.connect(lfoG);
        var whineG = ctx.createGain();
        whineG.gain.setValueAtTime(0.0001, r);
        whineG.gain.exponentialRampToValueAtTime(0.32, r + 0.03);
        whineG.gain.exponentialRampToValueAtTime(0.12, r + 0.4);
        whineG.gain.exponentialRampToValueAtTime(0.0001, r + dur);
        [[0, 'sine'], [7, 'triangle'], [-5, 'sine']].forEach(function (p) {
          var o = ctx.createOscillator(); o.type = p[1]; o.detune.value = p[0] * 10;
          o.frequency.setValueAtTime(2400, r); o.frequency.linearRampToValueAtTime(2950, r + 0.06);
          o.frequency.exponentialRampToValueAtTime(820, r + dur);
          lfoG.connect(o.frequency); o.connect(whineG); o.start(r); o.stop(r + dur + 0.05);
        });
        out(whineG);

        var zing = ctx.createBufferSource(); zing.buffer = noiseBuf(dur, 1.5);
        var bp = ctx.createBiquadFilter(); bp.type = 'bandpass'; bp.Q.value = 18;
        bp.frequency.setValueAtTime(2950, r + 0.06); bp.frequency.exponentialRampToValueAtTime(820, r + dur);
        var zingG = ctx.createGain(); zingG.gain.setValueAtTime(0.0001, r);
        zingG.gain.exponentialRampToValueAtTime(0.6, r + 0.03); zingG.gain.exponentialRampToValueAtTime(0.0001, r + dur);
        zing.connect(bp); bp.connect(zingG); out(zingG); zing.start(r);
        lfo.start(r); lfo.stop(r + dur + 0.05);
        setTimeout(function () { try { ctx.close(); } catch (e) {} }, 3000);
      };
      if (ctx.state === 'suspended' && ctx.resume) { ctx.resume().then(play).catch(function () {}); } else { play(); }
    } catch (e) {}
  }

  document.querySelectorAll('.js-ricochet').forEach(function (el) {
    el.addEventListener('click', ricochet);
  });
})();

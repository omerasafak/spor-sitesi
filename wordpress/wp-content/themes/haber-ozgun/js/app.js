(function () {
  'use strict';

  /* ---- Canlı piyasa: 30 sn'de bir güncelle; fiyat değişince kısa yeşil/kırmızı vurgu ---- */
  var HO = window.HO || {};
  if (HO.rest && document.getElementById('mk-bar')) {
    var num = function (t) { return parseFloat(String(t).replace(/[^0-9,]/g, '').replace(',', '.')); };
    var flash = function (n, up) {
      n.classList.remove('flash-up', 'flash-dn'); void n.offsetWidth;
      n.classList.add(up ? 'flash-up' : 'flash-dn');
    };
    var applyMarket = function (d) {
      if (!d || !d.items) return;
      d.items.forEach(function (it) {
        Array.prototype.forEach.call(document.querySelectorAll('[data-k="' + it.k + '"]'), function (n) {
          var v = n.querySelector('.mk__v'), c = n.querySelector('.mk__c');
          if (!v || !c) return;
          var old = num(v.textContent), nu = num(it.vf);
          n.classList.remove('up', 'dn', 'flat'); n.classList.add(it.dir);
          if (v.textContent !== it.vf) { v.textContent = it.vf; if (isFinite(old) && isFinite(nu)) flash(n, nu > old); }
          c.textContent = it.cf;
        });
      });
      Array.prototype.forEach.call(document.querySelectorAll('[data-mk-time]'), function (t) {
        t.textContent = (d.stale ? 'Eski veri · ' : (t.closest('.mkp') ? 'Güncelleme ' : '')) + (d.time || '');
      });
    };
    var pull = function () {
      if (document.hidden) return;
      fetch(HO.rest + 'market', { cache: 'no-store' }).then(function (r) { return r.ok ? r.json() : null; }).then(applyMarket).catch(function () {});
    };
    setInterval(pull, HO.poll || 30000);
    document.addEventListener('visibilitychange', pull);
  }
  var KEY = 'ho_saved';
  function load() { try { return JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { return []; } }
  function store(l) { try { localStorage.setItem(KEY, JSON.stringify(l)); } catch (e) {} }
  function safe(u) { return /^https?:\/\//i.test(u || ''); }
  function badge() {
    var b = document.getElementById('saved-count'), n = load().length;
    if (b) b.textContent = n ? n : '';
  }

  /* ---- Okuma listesi: kaydet düğmesi (haber sayfası) ---- */
  var art = document.getElementById('haber'), sb = document.getElementById('save-btn');
  function paintBtn() {
    if (!art || !sb) return;
    var on = load().some(function (x) { return x.u === art.dataset.url; });
    sb.textContent = on ? '🔖 Kayıtlı' : '🔖 Kaydet';
    sb.setAttribute('aria-pressed', on ? 'true' : 'false');
  }
  if (art && sb) {
    sb.addEventListener('click', function () {
      var l = load(), u = art.dataset.url, idx = -1;
      l.forEach(function (x, k) { if (x.u === u) idx = k; });
      if (idx >= 0) l.splice(idx, 1);
      else l.unshift({ t: art.dataset.title, u: u, i: art.dataset.img || '' });
      store(l.slice(0, 30)); paintBtn(); badge();
    });
    paintBtn();
  }

  /* ---- Okuma listesi bölümü (ana sayfa) ---- */
  var sec = document.getElementById('saved'), list = document.getElementById('saved-list');
  function render() {
    if (!sec || !list) return;
    list.textContent = '';
    load().slice(0, 8).forEach(function (x) {
      if (!safe(x.u)) return;
      var wrap = document.createElement('div'); wrap.className = 'savedcard';
      var a = document.createElement('a'); a.className = 'card'; a.href = x.u;
      if (safe(x.i)) {
        var im = document.createElement('img');
        im.src = x.i; im.alt = ''; im.loading = 'lazy'; im.referrerPolicy = 'no-referrer';
        a.appendChild(im);
      } else {
        var ph = document.createElement('div'); ph.className = 'ph'; a.appendChild(ph);
      }
      var h = document.createElement('h3'); h.textContent = x.t; a.appendChild(h);
      var rm = document.createElement('button');
      rm.type = 'button'; rm.className = 'savedcard__x'; rm.textContent = '×';
      rm.setAttribute('aria-label', 'Listeden kaldır');
      rm.addEventListener('click', function () {
        store(load().filter(function (y) { return y.u !== x.u; })); render(); badge();
      });
      wrap.appendChild(a); wrap.appendChild(rm); list.appendChild(wrap);
    });
    sec.hidden = !list.children.length;
  }
  render(); badge();

  /* ---- Okuma ayarları (haber sayfası) ---- */
  if (document.getElementById('okunacak')) {
    var root = document.documentElement;
    var val = document.getElementById('fs-val');
    function setFs(n) {
      n = Math.max(15, Math.min(28, n));
      root.style.setProperty('--fs', n + 'px');
      if (val) val.textContent = n;
      try { localStorage.setItem('ho_fs', n); } catch (e) {}
      return n;
    }
    var cur = 18;
    try { cur = parseInt(localStorage.getItem('ho_fs') || '18', 10) || 18; } catch (e) {}
    cur = setFs(cur);
    var mi = document.getElementById('fs-minus'), pl = document.getElementById('fs-plus');
    if (mi) mi.addEventListener('click', function () { cur = setFs(cur - 1); });
    if (pl) pl.addEventListener('click', function () { cur = setFs(cur + 1); });

    var rs = document.getElementById('rate-sel');
    if (rs) {
      try { rs.value = localStorage.getItem('ho_rate') || '1'; } catch (e) {}
      rs.addEventListener('change', function () { try { localStorage.setItem('ho_rate', rs.value); } catch (e) {} });
    }

    var fb = document.getElementById('focus-btn');
    function paintFocus(on) {
      document.body.classList.toggle('focus', on);
      if (fb) fb.setAttribute('aria-pressed', on ? 'true' : 'false');
      try { localStorage.setItem('ho_focus', on ? '1' : '0'); } catch (e) {}
    }
    try { if (localStorage.getItem('ho_focus') === '1') paintFocus(true); } catch (e) {}
    if (fb) fb.addEventListener('click', function () { paintFocus(!document.body.classList.contains('focus')); });
  }

  /* ---- Canlı yayın: tıklayınca yükle ---- */
  var lv = document.getElementById('live-open');
  if (lv && /^https:\/\/www\.youtube(-nocookie)?\.com\//.test(lv.dataset.src || '')) {
    lv.addEventListener('click', function () {
      var f = document.createElement('iframe');
      f.src = lv.dataset.src; f.title = 'TRT Haber canlı yayın'; f.className = 'live__frame';
      f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      f.allowFullscreen = true;
      lv.replaceWith(f);
    });
  }
})();

(function () {
  var f = document.querySelector('.topbar .sform');
  if (!f) return;
  var inp = f.querySelector('input[type="search"]'), btn = f.querySelector('button');
  if (!inp || !btn) return;
  function openS()  { f.classList.add('open');    btn.setAttribute('aria-expanded', 'true');  setTimeout(function () { inp.focus(); inp.select(); }, 60); }
  function closeS() { f.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
  if (inp.value.trim()) f.classList.add('open');
  btn.addEventListener('click', function (e) {
    if (!f.classList.contains('open')) { e.preventDefault(); openS(); }
    else if (!inp.value.trim()) { e.preventDefault(); closeS(); }
  });
  f.addEventListener('submit', function (e) { if (!inp.value.trim()) e.preventDefault(); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeS();
    var tag = (document.activeElement && document.activeElement.tagName) || '';
    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(tag)) { e.preventDefault(); openS(); }
  });
  document.addEventListener('click', function (e) {
    if (f.classList.contains('open') && !f.contains(e.target) && !inp.value.trim()) closeS();
  });
})();

/* Ses seçici: Haberi Dinle için Türkçe ses listesi */
(function () {
  if (!('speechSynthesis' in window)) return;
  var rset = document.querySelector('.rset');
  if (!rset) return;
  var synth = window.speechSynthesis, chosen = null;

  var lab = document.createElement('label');
  lab.className = 'muted'; lab.htmlFor = 'voice-sel'; lab.textContent = 'Ses';
  var sel = document.createElement('select');
  sel.id = 'voice-sel'; sel.setAttribute('aria-label', 'Okuma sesi');
  var fb = document.getElementById('focus-btn');
  rset.insertBefore(lab, fb);
  rset.insertBefore(sel, fb);

  function trVoices() {
    return synth.getVoices()
      .filter(function (v) { return /^tr/i.test(v.lang); })
      .sort(function (a, b) { return (b.localService - a.localService) || a.name.localeCompare(b.name); });
  }

  function fill() {
    var vs = trVoices(), saved = '';
    try { saved = localStorage.getItem('ho_voice') || ''; } catch (e) {}
    sel.textContent = '';
    chosen = null;
    if (!vs.length) {
      var o = document.createElement('option');
      o.textContent = 'Türkçe ses bulunamadı';
      sel.appendChild(o); sel.disabled = true;
      return;
    }
    sel.disabled = false;
    vs.forEach(function (v) {
      var o = document.createElement('option');
      o.value = v.name;
      o.textContent = v.name + (v.localService ? '' : ' (çevrimiçi)');
      sel.appendChild(o);
      if (v.name === saved) chosen = v;
    });
    if (!chosen) chosen = vs[0];
    sel.value = chosen.name;
  }

  /* Haberi Dinle düğmesinin her cümlesinde seçili sesi kullan */
  var orig = synth.speak;
  synth.speak = function (u) {
    if (chosen) { u.voice = chosen; u.lang = chosen.lang; }
    return orig.call(synth, u);
  };

  sel.addEventListener('change', function () {
    var v = trVoices().filter(function (x) { return x.name === sel.value; })[0];
    if (!v) return;
    chosen = v;
    try { localStorage.setItem('ho_voice', v.name); } catch (e) {}
    if (!synth.speaking) synth.speak(new SpeechSynthesisUtterance('Merhaba, haberi bu sesle okuyacağım.'));
  });

  fill();
  synth.addEventListener('voiceschanged', fill);
})();

/* Haberi Dinle: yapay zekâ sesi, olmazsa tarayıcı sesi */
(function () {
  var cfg = window.HO_TTS, btn = document.getElementById('listen-btn'), st = document.getElementById('listen-status');
  if (!cfg || !cfg.on || !btn) return;

  /* Tarayıcı sesi seçicisi artık gereksiz */
  var vs = document.getElementById('voice-sel');
  if (vs) { var vl = document.querySelector('label[for="voice-sel"]'); if (vl) vl.remove(); vs.remove(); }

  var audio = null, busy = false, playing = false;
  function label(on) {
    btn.textContent = on ? '⏹ Durdur' : '🔊 Haberi Dinle';
    btn.setAttribute('aria-pressed', on ? 'true' : 'false');
  }
  function stop() {
    if (audio) { audio.pause(); audio = null; }
    playing = false; label(false);
  }
  function fail() {
    busy = false; cfg.failed = true; stop();
    st.textContent = 'Yapay ses alınamadı, tarayıcı sesi kullanılıyor.';
    btn.click(); /* eski tarayıcı sesi devralır */
  }

  btn.addEventListener('click', function (e) {
    if (cfg.failed) return;
    e.stopImmediatePropagation(); e.preventDefault();
    if (playing || busy) { busy = false; stop(); st.textContent = ''; return; }

    busy = true; st.textContent = 'Ses hazırlanıyor…'; btn.textContent = '⏳ Hazırlanıyor';
    var fd = new FormData(); fd.append('action', 'ho_tts'); fd.append('id', cfg.id);
    fetch(cfg.ajax, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!busy) return;
        if (!d.success) throw new Error(d.data || 'hata');
        busy = false;
        audio = new Audio(d.data.url);
        var rate = 1;
        try { rate = parseFloat(localStorage.getItem('ho_rate') || '1') || 1; } catch (x) {}
        audio.playbackRate = rate;
        audio.onended = function () { stop(); st.textContent = 'Okuma bitti.'; };
        audio.onerror = fail;
        return audio.play().then(function () { playing = true; label(true); st.textContent = 'Okunuyor…'; });
      })
      .catch(fail);
  }, true);
})();
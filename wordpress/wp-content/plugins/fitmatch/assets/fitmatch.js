(function () {
  'use strict';

  var GUNLER = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
  var DUZEN = { 2: [1, 4], 3: [0, 2, 4], 4: [0, 1, 3, 4], 5: [0, 1, 2, 4, 5], 6: [0, 1, 2, 3, 4, 5] };
  var SEVIYE = { baslangic: { s: '2×12', r: 6, dk: 40 }, orta: { s: '3×10', r: 8, dk: 50 }, ileri: { s: '4×8', r: 10, dk: 60 } };
  var KEY = 'fitmatch_v1';

  var HEDEF = {
    kilo: { ad: 'Yağ yakımı', kcal: -450, prot: 1.6, sinif: 'HIIT / devre grup dersi', oturum: [
      { t: 'Tüm vücut devre', e: ['Squat {s}', 'Push-up {s}', 'Kettlebell swing {s}', 'Plank 3×30 sn'] },
      { t: 'Interval kardiyo', e: ['5 dk ısınma', '30 sn hızlı / 90 sn tempo × {r}', '5 dk soğuma'] },
      { t: 'Alt vücut ve core', e: ['Lunge {s}', 'Hip thrust {s}', 'Leg press {s}', 'Bisiklet mekik {s}'] },
      { t: 'Üst vücut ve tempo', e: ['Row {s}', 'Omuz press {s}', 'Lat pulldown {s}', '15 dk eliptik'] },
      { t: 'Uzun tempo', e: ['40 dk tempolu yürüyüş veya bisiklet', '10 dk esneme'] },
      { t: 'Yüzme veya grup dersi', e: ['30 dk yüzme ya da salon programındaki grup dersi', '5 dk esneme'] }
    ] },
    kas: { ad: 'Kas kazanımı', kcal: 300, prot: 1.8, sinif: 'Güç grup dersi', oturum: [
      { t: 'İtiş günü', e: ['Bench press {s}', 'Incline dumbbell {s}', 'Omuz press {s}', 'Triceps pushdown {s}'] },
      { t: 'Çekiş günü', e: ['Lat pulldown {s}', 'Barbell row {s}', 'Face pull {s}', 'Biceps curl {s}'] },
      { t: 'Bacak günü', e: ['Squat {s}', 'Romanian deadlift {s}', 'Leg press {s}', 'Calf raise {s}'] },
      { t: 'Üst vücut karma', e: ['Dumbbell press {s}', 'Seated row {s}', 'Lateral raise {s}', 'Hammer curl {s}'] },
      { t: 'Alt vücut ve core', e: ['Front squat {s}', 'Hip thrust {s}', 'Leg curl {s}', 'Plank 3×45 sn'] },
      { t: 'Zayıf bölge ve kardiyo', e: ['Geride kalan bölgeye 3 egzersiz {s}', '15 dk hafif kardiyo'] }
    ] },
    kondisyon: { ad: 'Genel kondisyon', kcal: 0, prot: 1.5, sinif: 'Fonksiyonel antrenman grup dersi', oturum: [
      { t: 'Temel güç', e: ['Goblet squat {s}', 'Push-up {s}', 'Dumbbell row {s}', 'Plank 3×30 sn'] },
      { t: 'Tempo koşu', e: ['5 dk ısınma', '20 dk sabit tempo koşu', '5 dk yürüyüş'] },
      { t: 'Fonksiyonel devre', e: ['Kutuya çıkış {s}', 'Medicine ball atış {s}', 'Burpee {s}', 'Ip atlama 3×1 dk'] },
      { t: 'Interval', e: ['Isınma 5 dk', '1 dk hızlı / 1 dk yavaş × {r}', 'Soğuma 5 dk'] },
      { t: 'Çapraz antrenman', e: ['30 dk yüzme veya bisiklet', '10 dk esneme'] },
      { t: 'Aktif dinlenme', e: ['20 dk yürüyüş', '15 dk mobilite çalışması'] }
    ] },
    esneklik: { ad: 'Esneklik ve duruş', kcal: 0, prot: 1.4, sinif: 'Yoga / pilates grup dersi', oturum: [
      { t: 'Yoga akışı', e: ['Güneşe selam × {r}', 'Savaşçı pozları', 'Çocuk pozu ile bitiriş'] },
      { t: 'Pilates core', e: ['Hundred {s}', 'Roll-up {s}', 'Single leg stretch {s}', 'Plank 3×30 sn'] },
      { t: 'Mobilite', e: ['Kalça açma serisi', 'Omuz ve sırt mobilitesi', 'Köpürtme rulosu 10 dk'] },
      { t: 'Dinamik esneme ve denge', e: ['Tek ayak denge 3×30 sn', 'Dinamik bacak sallama {s}', 'Ayak bileği mobilitesi'] },
      { t: 'Restoratif yoga', e: ['Yavaş nefes çalışması 5 dk', 'Uzun tutuşlu pozlar', 'Derin gevşeme 5 dk'] },
      { t: 'Hafif güç ve esneme', e: ['Bodyweight squat {s}', 'Band row {s}', '15 dk tam vücut esneme'] }
    ] }
  };

  var ROZET = [
    { n: 1, ad: 'İlk seans' },
    { n: 5, ad: '5 seans' },
    { n: 15, ad: '15 seans' },
    { n: 30, ad: '30 seans' }
  ];

  function h(tag, attrs, kids) {
    var el = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'text') el.textContent = attrs[k];
      else if (k === 'class') el.className = attrs[k];
      else el.setAttribute(k, attrs[k]);
    });
    (kids || []).forEach(function (c) { if (c) el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return el;
  }

  function store(v) {
    try { if (v === undefined) return JSON.parse(localStorage.getItem(KEY) || 'null'); localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) { return null; }
    return null;
  }

  function haftaAnahtari() {
    var d = new Date();
    var fark = (d.getDay() + 6) % 7;
    d.setDate(d.getDate() - fark);
    return d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate();
  }

  function hesapla(p) {
    var bmi = p.kilo / Math.pow(p.boy / 100, 2);
    var bmr = 10 * p.kilo + 6.25 * p.boy - 5 * p.yas + (p.cins === 'e' ? 5 : -161);
    var tdee = bmr * (1.2 + 0.08 * p.gun);
    var g = HEDEF[p.hedef];
    var kcal = Math.max(p.cins === 'e' ? 1500 : 1200, Math.round((tdee + g.kcal) / 10) * 10);
    var kat = bmi < 18.5 ? 'Zayıf' : bmi < 25 ? 'Normal' : bmi < 30 ? 'Fazla kilolu' : 'Obez';
    return { bmi: bmi.toFixed(1), kat: kat, kcal: kcal, su: (p.kilo * 0.033).toFixed(1), prot: Math.round(p.kilo * g.prot) };
  }

  function planUret(p) {
    var g = HEDEF[p.hedef], sv = SEVIYE[p.seviye];
    var gunler = DUZEN[p.gun], plan = [], i = 0;
    for (var d = 0; d < 7; d++) {
      var idx = gunler.indexOf(d);
      if (idx === -1) {
        plan.push({ gun: GUNLER[d], dinlenme: true, t: 'Dinlenme', e: ['20 dk yürüyüş', 'Bol su ve uyku'] });
      } else {
        var o = g.oturum[i % g.oturum.length]; i++;
        plan.push({ gun: GUNLER[d], dinlenme: false, t: o.t, dk: sv.dk, e: o.e.map(function (x) { return x.replace('{s}', sv.s).replace('{r}', sv.r); }) });
      }
    }
    return plan;
  }

  function oneri(p) {
    var g = HEDEF[p.hedef], baslik, aciklama;
    if (p.tercih === 'grupsal') { baslik = 'Grup dersi: ' + g.sinif; aciklama = 'Haftada ' + p.gun + ' günün en az 2\'sini grup dersiyle geçirmeni öneririz.'; }
    else if (p.tercih === 'bireysel') { baslik = 'Bireysel PT, haftada ' + (p.seviye === 'ileri' ? '1' : '2') + ' seans'; aciklama = p.seviye === 'baslangic' ? 'İlk 4 seansı form eğitimine ayır, sonra plana tek başına devam et.' : 'Eğitmenin ilerlemeni izlemesi için seansları sabit günlere koy.'; }
    else { baslik = 'Haftada 1 PT + ' + g.sinif; aciklama = 'PT seansında hareket formunu çalış, kalan günlerde grup dersiyle motivasyonunu koru.'; }
    return { baslik: baslik, aciklama: aciklama };
  }

  function init(root) {
    var randevu = root.getAttribute('data-randevu') || '#';
    var kayit = store();
    if (kayit && kayit.hafta !== haftaAnahtari()) { kayit.hafta = haftaAnahtari(); kayit.yapilan = {}; store(kayit); }
    root.innerHTML = '';
    var form = formKur(function (p) {
      var k = { profil: p, hafta: haftaAnahtari(), yapilan: {}, toplam: (kayit && kayit.toplam) || 0 };
      kayit = k; store(k); sonuc(k);
    });
    var out = h('div', { class: 'fm-out', 'aria-live': 'polite' });
    root.appendChild(h('div', { class: 'fm-grid' }, [form, out]));
    function sonuc(k) { out.innerHTML = ''; out.appendChild(sonucKur(k, randevu, function () { store(k); sonuc(k); })); }
    if (kayit && kayit.profil) { doldur(form, kayit.profil); sonuc(kayit); }
    else out.appendChild(h('div', { class: 'fm-bos' }, [h('h3', { text: 'Planın burada görünecek' }), h('p', { text: 'Soldaki formu doldur. Sana özel haftalık program, kalori ve su hedefi ile eğitmen önerisi saniyeler içinde hazır.' })]));
  }

  function alan(label, input) { return h('label', { class: 'fm-alan' }, [h('span', { text: label }), input]); }
  function sec(name, opts) {
    var s = h('select', { name: name });
    opts.forEach(function (o) { s.appendChild(h('option', { value: o[0], text: o[1] })); });
    return s;
  }
  function sayi(name, min, max, ph) { return h('input', { type: 'number', name: name, min: min, max: max, placeholder: ph, required: 'required', inputmode: 'numeric' }); }

  function formKur(onSubmit) {
    var f = h('form', { class: 'fm-form', novalidate: 'novalidate' }, [
      h('h2', { text: 'Kendi planını oluştur' }),
      h('p', { class: 'fm-alt', text: 'Bilgilerin sadece bu tarayıcıda saklanır.' }),
      alan('Adın', h('input', { type: 'text', name: 'ad', placeholder: 'Örn. Elif', required: 'required', maxlength: '30' })),
      h('div', { class: 'fm-iki' }, [alan('Yaş', sayi('yas', 14, 80, '25')), alan('Cinsiyet', sec('cins', [['k', 'Kadın'], ['e', 'Erkek']]))]),
      h('div', { class: 'fm-iki' }, [alan('Boy (cm)', sayi('boy', 130, 220, '170')), alan('Kilo (kg)', sayi('kilo', 35, 250, '70'))]),
      alan('Hedefin', sec('hedef', [['kilo', 'Yağ yakmak'], ['kas', 'Kas kazanmak'], ['kondisyon', 'Kondisyon kazanmak'], ['esneklik', 'Esneklik ve duruş']])),
      h('div', { class: 'fm-iki' }, [alan('Seviye', sec('seviye', [['baslangic', 'Başlangıç'], ['orta', 'Orta'], ['ileri', 'İleri']])), alan('Haftada kaç gün', sec('gun', [['2', '2 gün'], ['3', '3 gün'], ['4', '4 gün'], ['5', '5 gün'], ['6', '6 gün']]))]),
      alan('Nasıl çalışmak istersin', sec('tercih', [['karma', 'PT ve grup dersi birlikte'], ['bireysel', 'Bireysel PT'], ['grupsal', 'Grup dersi']])),
      h('p', { class: 'fm-hata', role: 'alert' }),
      h('button', { type: 'submit', class: 'fm-btn', text: 'Planımı oluştur' })
    ]);
    f.elements.gun.value = '3';
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var el = f.elements, hata = f.querySelector('.fm-hata');
      var p = { ad: el.ad.value.trim(), yas: +el.yas.value, cins: el.cins.value, boy: +el.boy.value, kilo: +el.kilo.value, hedef: el.hedef.value, seviye: el.seviye.value, gun: +el.gun.value, tercih: el.tercih.value };
      if (!p.ad || !(p.yas >= 14 && p.yas <= 80) || !(p.boy >= 130 && p.boy <= 220) || !(p.kilo >= 35 && p.kilo <= 250)) {
        hata.textContent = 'Adını yaz; yaş 14–80, boy 130–220 cm, kilo 35–250 kg arasında olmalı.'; return;
      }
      hata.textContent = ''; onSubmit(p);
    });
    return f;
  }

  function doldur(f, p) { Object.keys(p).forEach(function (k) { if (f.elements[k]) f.elements[k].value = p[k]; }); }

  function sonucKur(k, randevu, degisti) {
    var p = k.profil, m = hesapla(p), plan = planUret(p), o = oneri(p);
    var antrenmanSayisi = plan.filter(function (x) { return !x.dinlenme; }).length;
    var yapilan = Object.keys(k.yapilan).filter(function (x) { return k.yapilan[x]; }).length;
    var kutu = h('div', { class: 'fm-sonuc' });

    kutu.appendChild(h('h2', { text: p.ad + ', ' + HEDEF[p.hedef].ad.toLowerCase() + ' planın hazır' }));

    kutu.appendChild(h('div', { class: 'fm-olcu' }, [
      olcu(m.bmi, 'Beden kitle indeksi', m.kat),
      olcu(m.kcal, 'kcal / gün', 'hedefe göre'),
      olcu(m.su + ' L', 'su / gün', 'yaklaşık'),
      olcu(m.prot + ' g', 'protein / gün', 'yaklaşık')
    ]));

    var yuzde = Math.round((yapilan / antrenmanSayisi) * 100);
    var bar = h('div', { class: 'fm-bar', role: 'progressbar', 'aria-valuemin': '0', 'aria-valuemax': '100', 'aria-valuenow': String(yuzde) }, [h('i', { style: 'width:' + yuzde + '%' })]);
    kutu.appendChild(h('div', { class: 'fm-ilerleme' }, [h('p', { text: 'Bu hafta: ' + yapilan + ' / ' + antrenmanSayisi + ' antrenman' }), bar]));

    var liste = h('ol', { class: 'fm-plan' });
    plan.forEach(function (d) {
      var li = h('li', { class: d.dinlenme ? 'fm-gun fm-dinlenme' : 'fm-gun' });
      var baslik = h('div', { class: 'fm-gun-baslik' }, [h('strong', { text: d.gun }), h('span', { text: d.t + (d.dk ? ' · ' + d.dk + ' dk' : '') })]);
      var ul = h('ul', {}, d.e.map(function (x) { return h('li', { text: x }); }));
      li.appendChild(baslik); li.appendChild(ul);
      if (!d.dinlenme) {
        var cb = h('input', { type: 'checkbox', id: 'fm-' + d.gun });
        cb.checked = !!k.yapilan[d.gun];
        cb.addEventListener('change', function () {
          k.yapilan[d.gun] = cb.checked;
          k.toplam = Math.max(0, (k.toplam || 0) + (cb.checked ? 1 : -1));
          degisti();
        });
        li.appendChild(h('label', { class: 'fm-tik', for: 'fm-' + d.gun }, [cb, ' Tamamladım']));
      }
      liste.appendChild(li);
    });
    kutu.appendChild(liste);

    kutu.appendChild(h('div', { class: 'fm-oneri' }, [
      h('h3', { text: 'Sana uygun eğitim şekli' }),
      h('p', { class: 'fm-oneri-baslik', text: o.baslik }),
      h('p', { text: o.aciklama }),
      h('a', { class: 'fm-btn', href: randevu, text: 'Randevu al' })
    ]));

    var rz = h('div', { class: 'fm-rozet' }, [h('h3', { text: 'Rozetlerin · toplam ' + (k.toplam || 0) + ' seans' })]);
    var satir = h('div', { class: 'fm-rozet-satir' });
    ROZET.forEach(function (r) { satir.appendChild(h('span', { class: (k.toplam || 0) >= r.n ? 'fm-r fm-r-acik' : 'fm-r', text: r.ad })); });
    rz.appendChild(satir);
    kutu.appendChild(rz);

    var alt = h('div', { class: 'fm-aksiyon' }, [
      h('button', { type: 'button', class: 'fm-btn fm-btn-ikincil', text: 'Planı yazdır' }),
      h('button', { type: 'button', class: 'fm-btn fm-btn-ikincil', text: 'Verilerimi sil' })
    ]);
    alt.children[0].addEventListener('click', function () { window.print(); });
    alt.children[1].addEventListener('click', function () { try { localStorage.removeItem(KEY); } catch (e) {} location.reload(); });
    kutu.appendChild(alt);
    kutu.appendChild(h('p', { class: 'fm-not', text: 'Değerler tahminidir ve bilgilendirme amaçlıdır. Sağlık sorunun varsa başlamadan önce doktoruna danış.' }));
    return kutu;
  }

  function olcu(deger, etiket, not) {
    return h('div', { class: 'fm-o' }, [h('b', { text: String(deger) }), h('span', { text: etiket }), h('em', { text: not })]);
  }

  document.addEventListener('DOMContentLoaded', function () {
    Array.prototype.forEach.call(document.querySelectorAll('.fm'), init);
  });
})();

<?php get_header();

$hero = new WP_Query(['posts_per_page' => 4, 'ignore_sticky_posts' => true, 'meta_key' => 'ho_manset', 'orderby' => 'meta_value_num', 'order' => 'DESC']);
if ($hero->post_count < 4) $hero = new WP_Query(['posts_per_page' => 4, 'ignore_sticky_posts' => true]);
$used = wp_list_pluck($hero->posts, 'ID');
$latest = new WP_Query(['posts_per_page' => 8, 'post__not_in' => $used, 'ignore_sticky_posts' => true]);
?>
<main class="wrap home">

  <!-- MANŞET + SON DAKİKA -->
  <?php if ($hero->have_posts()) : ?>
  <section class="hero2">
    <div class="hero2__main">
    <?php $i = 0; while ($hero->have_posts()) : $hero->the_post(); $i++;
        if ($i === 1) : ?>
        <a class="hero__main" href="<?php the_permalink(); ?>">
            <?php ho_thumb('ho-hero'); ?>
            <div class="hero__txt">
                <span class="hero__meta"><?php ho_cat(); ?><time><?php echo esc_html(ho_when()); ?></time></span>
                <h2><?php the_title(); ?></h2>
            </div>
        </a>
        <div class="hero2__sub">
        <?php else : ?>
        <a class="card" href="<?php the_permalink(); ?>">
            <?php ho_thumb(); ?>
            <?php ho_cat(); ?>
            <h3><?php the_title(); ?></h3>
            <time class="card__time"><?php echo esc_html(ho_when()); ?></time>
        </a>
        <?php endif;
    endwhile; ?>
        </div>
    </div>
    <aside class="hero2__side">
      <h2 class="sec-title">Son Dakika <span class="live__badge"><i class="dot"></i>CANLI</span></h2>
      <?php ho_timeline(9); ?>
    </aside>
  </section>
  <?php endif; wp_reset_postdata(); ?>

  <!-- SON HABERLER + YAN PANEL -->
  <div class="cols">
    <section>
      <h2 class="sec-title">Son Haberler</h2>
      <?php while ($latest->have_posts()) : $latest->the_post(); ?>
        <a class="row" href="<?php the_permalink(); ?>">
          <div class="row__img"><?php ho_thumb(); ?></div>
          <div>
            <?php ho_cat(); ?>
            <h3><?php the_title(); ?></h3>
            <p><?php echo esc_html(get_the_excerpt()); ?></p>
            <time><?php echo esc_html(ho_when()); ?></time>
          </div>
        </a>
      <?php endwhile; wp_reset_postdata(); ?>
    </section>

    <aside class="sidecol">
      <div class="panel">
        <h2 class="sec-title">Piyasalar <span class="live__badge"><i class="dot"></i>CANLI</span></h2>
        <?php if (function_exists('ho_market_panel')) ho_market_panel(); ?>
      </div>

      <div class="panel panel--live">
        <h2 class="sec-title">Canlı Yayın</h2>
        <?php if (function_exists('ho_live_html')) ho_live_html(); ?>
      </div>

      <div class="panel">
        <h2 class="sec-title">Şehrim</h2>
<h3 class="mini" style="margin-top:22px">Hava Durumu</h3>
<div id="hava" class="hava">
  <select id="hava-sehir" aria-label="Şehir seç">
    <option value="40.19,29.06">Bursa</option>
    <option value="41.01,28.98">İstanbul</option>
    <option value="39.93,32.86">Ankara</option>
    <option value="38.42,27.14">İzmir</option>
    <option value="36.90,30.71">Antalya</option>
    <option value="41.00,39.72">Trabzon</option>
    <option value="37.07,37.38">Gaziantep</option>
    <option value="39.90,41.27">Erzurum</option>
  </select>
  <div id="hava-sonuc" class="muted">Yükleniyor…</div>
  <p class="muted">Kaynak: Open-Meteo</p>
</div>
<script>
(function () {
  var kodlar = {0:['☀️','Açık'],1:['🌤️','Az bulutlu'],2:['⛅','Parçalı bulutlu'],3:['☁️','Kapalı'],
    45:['🌫️','Sisli'],48:['🌫️','Sisli'],51:['🌦️','Çise'],53:['🌦️','Çise'],55:['🌦️','Çise'],
    61:['🌧️','Yağmurlu'],63:['🌧️','Yağmurlu'],65:['🌧️','Şiddetli yağmur'],
    71:['🌨️','Karlı'],73:['🌨️','Karlı'],75:['❄️','Yoğun kar'],
    80:['🌦️','Sağanak'],81:['🌧️','Sağanak'],82:['⛈️','Şiddetli sağanak'],
    85:['🌨️','Kar sağanağı'],86:['🌨️','Kar sağanağı'],95:['⛈️','Gök gürültülü'],96:['⛈️','Dolu'],99:['⛈️','Dolu']};
  var sel = document.getElementById('hava-sehir');
  var out = document.getElementById('hava-sonuc');

  try { var k = localStorage.getItem('ho_sehir'); if (k) sel.value = k; } catch (e) {}

  function yukle() {
    var p = sel.value.split(',');
    out.textContent = 'Yükleniyor…';
    var url = 'https://api.open-meteo.com/v1/forecast?latitude=' + p[0] + '&longitude=' + p[1] +
      '&current=temperature_2m,apparent_temperature,relative_humidity_2m,wind_speed_10m,weather_code' +
      '&daily=temperature_2m_max,temperature_2m_min&timezone=Europe%2FIstanbul';
    fetch(url).then(function (r) { return r.json(); }).then(function (d) {
      var c = d.current, g = d.daily;
      var w = kodlar[c.weather_code] || ['🌡️', ''];
      out.innerHTML =
        '<div class="hava__ana"><span class="hava__ikon">' + w[0] + '</span>' +
        '<span class="hava__der">' + Math.round(c.temperature_2m) + '°</span></div>' +
        '<div class="hava__durum">' + w[1] + ' · Hissedilen ' + Math.round(c.apparent_temperature) + '°</div>' +
        '<div class="hava__alt">Gün: ' + Math.round(g.temperature_2m_min[0]) + '° / ' + Math.round(g.temperature_2m_max[0]) + '°' +
        ' · Nem %' + c.relative_humidity_2m + ' · Rüzgâr ' + Math.round(c.wind_speed_10m) + ' km/s</div>';
    }).catch(function () { out.textContent = 'Hava verisi şu an alınamadı.'; });
  }

  sel.addEventListener('change', function () {
    try { localStorage.setItem('ho_sehir', sel.value); } catch (e) {}
    yukle();
  });
  yukle();
})();
</script>

<h3 class="mini" style="margin-top:22px">Namaz Vakitleri</h3>
<div class="namaz">
  <ul id="namaz-liste" class="namaz__liste"><li class="muted">Yükleniyor…</li></ul>
  <p class="muted">Kaynak: Aladhan · Diyanet yöntemi</p>
</div>
<script>
(function () {
  var sel = document.getElementById('hava-sehir');
  var box = document.getElementById('namaz-liste');
  if (!sel || !box) return;
  var isimler = [['Fajr','İmsak'],['Sunrise','Güneş'],['Dhuhr','Öğle'],['Asr','İkindi'],['Maghrib','Akşam'],['Isha','Yatsı']];

  function yukle() {
    var p = sel.value.split(',');
    box.innerHTML = '<li class="muted">Yükleniyor…</li>';
    fetch('https://api.aladhan.com/v1/timings?latitude=' + p[0] + '&longitude=' + p[1] + '&method=13')
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var t = d.data.timings, now = new Date();
        var simdi = now.getHours() * 60 + now.getMinutes();
        var sonraki = 0, bulundu = false, html = '';
        var saatler = isimler.map(function (x, i) {
          var s = t[x[0]].slice(0, 5), m = s.split(':');
          var dk = parseInt(m[0], 10) * 60 + parseInt(m[1], 10);
          if (!bulundu && dk > simdi) { sonraki = i; bulundu = true; }
          return s;
        });
        isimler.forEach(function (x, i) {
          html += '<li' + (i === sonraki ? ' class="aktif"' : '') + '><span>' + x[1] + '</span><b>' + saatler[i] + '</b></li>';
        });
        box.innerHTML = html;
      })
      .catch(function () { box.innerHTML = '<li class="muted">Vakitler şu an alınamadı.</li>'; });
  }

  sel.addEventListener('change', yukle);
  yukle();
})();
</script>

      </div>
    </aside>
  </div>

    <!-- OKUMA LİSTEM -->
  <section class="resume" id="saved" hidden>
    <h2 class="sec-title" id="okuma-listem">Okuma Listem</h2>
    <div class="grid4" id="saved-list"></div>
  </section>

    <!-- KALDIĞIN YERDEN DEVAM -->
  <section class="resume" id="resume" hidden>
    <h2 class="sec-title">Kaldığın Yerden Devam Et</h2>
    <div class="grid4" id="resume-list"></div>
  </section>
  <script>
  (function () {
    var l = [];
    try { l = JSON.parse(localStorage.getItem('ho_recent') || '[]'); } catch (e) {}
    var box = document.getElementById('resume-list'), n = 0;
    l.forEach(function (x) {
      if (n >= 4 || !/^https?:/.test(x.u)) return;
      n++;
      var a = document.createElement('a'); a.className = 'card'; a.href = x.u;
      if (x.i && /^https?:/.test(x.i)) {
        var im = document.createElement('img'); im.src = x.i; im.alt = ''; im.loading = 'lazy'; im.referrerPolicy = 'no-referrer'; a.appendChild(im);
      } else { var p = document.createElement('div'); p.className = 'ph'; a.appendChild(p); }
      var h = document.createElement('h3'); h.textContent = x.t; a.appendChild(h);
      box.appendChild(a);
    });
    if (n) document.getElementById('resume').hidden = false;
  })();
  </script>

  <!-- GÜNDEM NABZI -->
  <section class="nabiz">
    <h2 class="sec-title">Gündem Nabzı <small class="muted">sitedeki haberlerden canlı hesaplanır</small></h2>
    <div class="nabiz__grid">
      <div class="box">
        <h3 class="mini">Gündemin Kelimeleri</h3>
        <?php if (function_exists('ho_word_cloud')) ho_word_cloud(); ?>
      </div>
      <div class="box">
        <h3 class="mini">Kategori Nabzı</h3>
        <?php if (function_exists('ho_pulse_html')) ho_pulse_html(); ?>
      </div>
      <div class="box">
        <h3 class="mini">En Çok Okunanlar</h3>
        <?php if (function_exists('ho_popular_html')) ho_popular_html(); ?>
      </div>
    </div>
  </section>

    <section class="duo">
    <div class="box">
      <h2 class="sec-title">Son Depremler</h2>
      <?php if (function_exists('ho_quakes_html')) ho_quakes_html(); ?>
    </div>
    <div class="box">
      <h2 class="sec-title">Günün Anketi</h2>
      <?php if (function_exists('ho_poll_html')) ho_poll_html(); ?>
    </div>
  </section>

  <section class="foto">
    <h2 class="sec-title">Foto Fokus</h2>
    <?php if (function_exists('ho_mosaic')) ho_mosaic(); ?>
  </section>


  <!-- KATEGORİ BÖLÜMLERİ -->
  <?php foreach (get_categories(['number' => 4, 'orderby' => 'count', 'order' => 'DESC']) as $cat) ho_catblock($cat); ?>

  <?php if (function_exists('ho_stats_html')) ho_stats_html(); ?>

</main>
<?php get_footer();

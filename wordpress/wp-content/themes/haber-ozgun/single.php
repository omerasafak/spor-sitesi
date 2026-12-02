<?php get_header(); ?>
<div id="progress" aria-hidden="true"></div>

<?php while (have_posts()) : the_post();
    $id   = get_the_ID();
    $src  = get_post_meta($id, 'ho_source', true);
    $sum  = function_exists('ho_summary') ? ho_summary($id) : null;
    $prev = get_previous_post();
    $next = get_next_post();
    $img  = function_exists('ho_img_url') ? ho_img_url($id) : '';
?>
<main class="wrap single-wrap">
  <article class="article" id="haber"
    data-title="<?php echo esc_attr(get_the_title()); ?>"
    data-url="<?php echo esc_url(get_permalink()); ?>"
    data-img="<?php echo esc_url($img); ?>">

    <?php ho_cat(); ?>
    <h1><?php the_title(); ?></h1>
    <div class="a-meta"><time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(ho_datetime_tr(get_post_time('U', true))); ?></time><span>·</span><span><?php echo (int) ho_reading_time($id); ?> dk okuma</span><?php if ($src) : ?><span>·</span><span>Kaynak: TRT Haber</span><?php endif; ?></div>

        <div class="tools">
    <div class="listen">
      <button type="button" class="listen__btn" id="listen-btn" aria-pressed="false">🔊 Haberi Dinle</button>
      <button type="button" class="listen__btn listen__btn--alt" id="save-btn" aria-pressed="false">🔖 Kaydet</button>
      <span class="muted" id="listen-status" role="status" aria-live="polite"></span>
    </div>

    <div class="rset" role="group" aria-label="Okuma ayarları">
      <span class="muted">Yazı boyutu</span>
      <button type="button" id="fs-minus" aria-label="Yazıyı küçült">A−</button>
      <span id="fs-val" class="rset__val">18</span>
      <button type="button" id="fs-plus" aria-label="Yazıyı büyüt">A+</button>
      <label class="muted" for="rate-sel">Okuma hızı</label>
      <select id="rate-sel">
        <option value="0.8">Yavaş</option>
        <option value="1" selected>Normal</option>
        <option value="1.25">Hızlı</option>
        <option value="1.5">Çok hızlı</option>
      </select>
      <button type="button" id="focus-btn" aria-pressed="false">Odak modu</button>
    </div>

    </div>

    <?php if ($sum && !empty($sum['pts'])) : ?>
    <details class="tldr" open>
      <summary>⚡ Acelesi Olanlar İçin <small><?php echo $sum['ai'] ? 'Yapay zekâ özeti' : 'Otomatik özet'; ?></small></summary>
      <ul><?php foreach ($sum['pts'] as $p) : ?><li><?php echo esc_html($p); ?></li><?php endforeach; ?></ul>
    </details>
    <?php endif; ?>

        <?php if (function_exists('ho_keywords')) : ?>
      <div class="chips">
        <?php foreach (ho_keywords(get_the_title()) as $k) : ?>
          <a class="chip" href="<?php echo esc_url(home_url('/?s=' . rawurlencode($k))); ?>">#<?php echo esc_html($k); ?></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="article__img"><?php ho_thumb('ho-hero'); ?></div>
    <div class="article__body" id="okunacak"><?php the_content(); ?></div>

    <?php if ($src) : ?>
      <p class="muted">Kaynak: TRT Haber</p>
      <a class="btn" href="<?php echo esc_url($src); ?>" target="_blank" rel="noopener">Haberin devamı TRT Haber'de →</a>
    <?php endif; ?>

    <?php if (function_exists('ho_share_html')) ho_share_html(); ?>

    <nav class="postnav" aria-label="Haberler arasında gezin">
      <?php if ($prev) : ?><a href="<?php echo esc_url(get_permalink($prev)); ?>"><small>← Önceki haber</small><?php echo esc_html(get_the_title($prev)); ?></a><?php else : ?><span></span><?php endif; ?>
      <?php if ($next) : ?><a href="<?php echo esc_url(get_permalink($next)); ?>" style="text-align:right"><small>Sonraki haber →</small><?php echo esc_html(get_the_title($next)); ?></a><?php endif; ?>
    </nav>
  </article>

    <aside class="side">
    <div class="box">
      <h3 class="mini">Haber Künyesi</h3>
      <dl class="kunye">
        <dt>Kaynak</dt><dd>TRT Haber</dd>
        <dt>Yayın</dt><dd><?php echo esc_html(ho_datetime_tr(get_post_time('U', true))); ?></dd>
        <dt>Kategori</dt><dd><?php echo get_the_category_list(', '); ?></dd>
        <dt>Okunma</dt><dd><?php echo (int) get_post_meta($id, 'ho_views', true); ?></dd>
      </dl>
    </div>
    <div class="box">
      <h3 class="mini">Şimdi Gündemde</h3>
      <?php if (function_exists('ho_latest_list')) ho_latest_list(6, $id); ?>
    </div>
    <div class="box">
      <h3 class="mini">Piyasalar</h3>
      <?php if (function_exists('ho_rates_html')) ho_rates_html(); ?>
    </div>
    <div class="box">
      <h3 class="mini">En Çok Okunanlar</h3>
      <?php if (function_exists('ho_popular_html')) ho_popular_html(); ?>
    </div>
    <div class="box box--stick">
      <h3 class="mini">Gündemin Kelimeleri</h3>
      <?php if (function_exists('ho_word_cloud')) ho_word_cloud(); ?>
    </div>
  </aside>
</main>

<?php
$rel = new WP_Query([
    'category__in' => wp_get_post_categories($id), 'post__not_in' => [$id],
    'posts_per_page' => 4, 'ignore_sticky_posts' => true,
]);
if ($rel->have_posts()) : ?>
<section class="wrap related">
  <h2 class="sec-title">Benzer Haberler</h2>
  <div class="grid4">
    <?php while ($rel->have_posts()) : $rel->the_post(); ?>
      <a class="card" href="<?php the_permalink(); ?>">
        <?php ho_thumb(); ?>
        <?php ho_cat(); ?>
        <h3><?php the_title(); ?></h3>
      </a>
    <?php endwhile; ?>
  </div>
</section>
<?php endif; wp_reset_postdata(); ?>
<?php endwhile; ?>

<script>
(function () {
  /* Son okunanları hatırla */
  var a = document.getElementById('haber');
  if (a) {
    try {
      var l = JSON.parse(localStorage.getItem('ho_recent') || '[]');
      l = l.filter(function (x) { return x.u !== a.dataset.url; });
      l.unshift({ t: a.dataset.title, u: a.dataset.url, i: a.dataset.img });
      localStorage.setItem('ho_recent', JSON.stringify(l.slice(0, 8)));
    } catch (e) {}
  }

  /* Bağlantıyı kopyala */
  var cp = document.getElementById('copy-link');
  if (cp) cp.addEventListener('click', function () {
    if (!navigator.clipboard) return;
    navigator.clipboard.writeText(location.href).then(function () {
      cp.textContent = 'Kopyalandı ✓';
      setTimeout(function () { cp.textContent = 'Bağlantıyı kopyala'; }, 1800);
    });
  });

  /* Haberi dinle */
  var btn = document.getElementById('listen-btn'), st = document.getElementById('listen-status');
  if (!btn) return;
  if (!('speechSynthesis' in window)) { btn.disabled = true; st.textContent = 'Tarayıcınız sesli okumayı desteklemiyor.'; return; }
  var synth = window.speechSynthesis, voice = null, calisiyor = false, sid = 0;
  function sesSec() {
    var v = synth.getVoices(); voice = null;
    for (var i = 0; i < v.length; i++) { if (/^tr/i.test(v[i].lang)) { voice = v[i]; break; } }
  }
  sesSec(); synth.onvoiceschanged = sesSec;
  function metin() {
    var b = document.getElementById('okunacak');
    return document.querySelector('.article h1').innerText + '. ' + (b ? b.innerText : '');
  }
  function parcala(t) { return t.match(/[^.!?…]+[.!?…]*\s*/g) || [t]; }
  function kapat() { calisiyor = false; btn.textContent = '🔊 Haberi Dinle'; btn.setAttribute('aria-pressed', 'false'); }
  function oku(p, i, s) {
    if (s !== sid || !calisiyor) return;
    if (i >= p.length) { kapat(); st.textContent = 'Okuma bitti.'; return; }
    var u = new SpeechSynthesisUtterance(p[i]);
    u.lang = 'tr-TR'; if (voice) u.voice = voice;
        try { u.rate = parseFloat(localStorage.getItem('ho_rate') || '1') || 1; } catch (e) {}
    u.onend = function () { oku(p, i + 1, s); };
    u.onerror = function (e) {
      if (s !== sid) return;
      if (e.error !== 'canceled' && e.error !== 'interrupted') { kapat(); st.textContent = 'Ses çalınamadı.'; }
    };
    synth.speak(u);
  }
  btn.addEventListener('click', function () {
    if (calisiyor) { sid++; synth.cancel(); kapat(); st.textContent = ''; return; }
    sid++; synth.cancel(); calisiyor = true;
    btn.textContent = '⏹ Durdur'; btn.setAttribute('aria-pressed', 'true');
    st.textContent = voice ? 'Okunuyor…' : 'Türkçe ses bulunamadı, varsayılan ses kullanılıyor.';
    oku(parcala(metin()), 0, sid);
  });
  window.addEventListener('beforeunload', function () { synth.cancel(); });
})();
</script>
<?php get_footer(); ?>
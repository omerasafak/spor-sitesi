<footer class="footer">
  <div class="wrap footer__grid">
    <div>
      <strong class="footer__logo"><?php bloginfo('name'); ?></strong>
      <p>Haberler TRT Haber'in açık RSS akışından başlık ve kısa özet olarak derlenir. Haberin tamamı için kaynağa yönlendirilirsiniz.</p>
    </div>
    <div>
      <h4>Kategoriler</h4>
      <ul><?php wp_list_categories(['title_li' => '', 'number' => 8, 'orderby' => 'count', 'order' => 'DESC']); ?></ul>
    </div>
    <div>
      <h4>Canlı veri kaynakları</h4>
      <ul>
        <li>Haberler: TRT Haber RSS</li>
        <li>Döviz, altın, BIST 100: Truncgil Finans</li>
        <li>Bitcoin: CoinGecko</li>
        <li>Deprem: AFAD</li>
        <li>Hava durumu: Open-Meteo</li>
        <li>Namaz vakitleri: Aladhan</li>
      </ul>
    </div>
  </div>
  <div class="wrap footer__in">
    <span>© <?php echo esc_html(ho_dt()->format('Y')); ?> · Bu site bir proje ödevi kapsamında hazırlanmıştır.</span>
    <span>Haber içerikleri ve görselleri ilgili kaynaklara aittir.</span>
  </div>
</footer>

<button id="totop" aria-label="Yukarı çık">↑</button>

<script>
(function () {
  var h = document.querySelector('.masthead'), t = document.getElementById('totop'), bar = document.getElementById('progress');
  function onScroll() {
    var y = window.scrollY;
    if (h) h.classList.toggle('shrink', y > 120);
    if (t) t.classList.toggle('show', y > 600);
    if (bar) {
      var max = document.documentElement.scrollHeight - window.innerHeight;
      bar.style.width = (max > 0 ? Math.min(100, y / max * 100) : 0) + '%';
    }
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  if (t) t.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });

  var els = document.querySelectorAll('.catblock,.nabiz,.resume,.row,.grid4 .card,.related,.footer__grid,.duo,.foto');
  els.forEach(function (el) { el.classList.add('reveal'); });
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { threshold: 0.1 });
    els.forEach(function (el) { io.observe(el); });
  } else {
    els.forEach(function (el) { el.classList.add('in'); });
  }
})();
</script>
<?php wp_footer(); ?>
</body>
</html>
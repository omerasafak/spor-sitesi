<?php
if (!defined('ABSPATH')) exit;

/* ---------- TRT manşetlerini işaretle ---------- */
function ho_mark_manset() {
    require_once ABSPATH . WPINC . '/feed.php';
    $feed = fetch_feed('https://www.trthaber.com/manset_articles.rss');
    if (is_wp_error($feed)) return;
    $found = [];
    foreach ($feed->get_items(0, 12) as $i => $it) {
        $link = esc_url_raw($it->get_permalink());
        if (!$link) continue;
        $ids = get_posts([
            'post_type' => 'post', 'post_status' => 'publish',
            'meta_key' => 'ho_hash', 'meta_value' => md5($link),
            'fields' => 'ids', 'posts_per_page' => 1,
        ]);
        if ($ids) $found[$ids[0]] = 100 - $i;
    }
    if (!$found) return;
    delete_post_meta_by_key('ho_manset');
    foreach ($found as $id => $rank) update_post_meta($id, 'ho_manset', $rank);
}

/* ---------- Son depremler (AFAD) ---------- */
function ho_quakes() {
    $c = get_transient('ho_quakes');
    if ($c !== false) return $c;

    $url = add_query_arg([
        'start'   => gmdate('Y-m-d\TH:i:s', time() - 86400),
        'end'     => gmdate('Y-m-d\TH:i:s'),
        'orderby' => 'timedesc',
        'limit'   => 200,
    ], 'https://deprem.afad.gov.tr/apiv2/event/filter');

    $r = wp_remote_get($url, ['timeout' => 10]);
    if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) return get_option('ho_quakes_last', []);
    $d = json_decode(wp_remote_retrieve_body($r), true);
    if (!is_array($d)) return get_option('ho_quakes_last', []);

    $rows = [];
    foreach ($d as $q) {
        $m = (float) ($q['magnitude'] ?? 0);
        if ($m < 2.5) continue;
        $place = trim((string) ($q['location'] ?? ''));
        if ($place === '') $place = trim(($q['district'] ?? '') . ' ' . ($q['province'] ?? ''));
        $rows[] = [
            'm' => $m, 'place' => $place,
            'ts' => strtotime(($q['eventDate'] ?? '') . ' UTC'),
            'depth' => (float) ($q['depth'] ?? 0),
        ];
    }
    usort($rows, fn($a, $b) => $b['ts'] <=> $a['ts']);
    $out = [
        'rows'  => array_slice($rows, 0, 8),
        'count' => count($rows),
        'max'   => $rows ? max(array_column($rows, 'm')) : 0,
    ];
    set_transient('ho_quakes', $out, 300);
    update_option('ho_quakes_last', $out, false);
    return $out;
}

function ho_quakes_html() {
    $q = ho_quakes();
    if (empty($q['rows'])) {
        echo '<p class="muted">Son 24 saatte 2,5 ve üzeri deprem kaydı yok ya da veri şu an alınamadı.</p>';
        return;
    }
    echo '<ul class="quakes">';
    foreach ($q['rows'] as $r) {
        $cls = $r['m'] >= 5 ? 'q5' : ($r['m'] >= 4 ? 'q4' : ($r['m'] >= 3 ? 'q3' : ''));
        echo '<li><span class="mag ' . $cls . '">' . esc_html(number_format($r['m'], 1, ',', '')) . '</span><div><b>' .
             esc_html($r['place']) . '</b><small>' . esc_html(ho_short_tr($r['ts'])) . ' · ' .
             (int) round($r['depth']) . ' km derinlik</small></div></li>';
    }
    echo '</ul><p class="muted">Kaynak: AFAD · son 24 saatte 2,5 ve üzeri ' . (int) $q['count'] .
         ' deprem · en büyüğü ' . esc_html(number_format($q['max'], 1, ',', '')) . '</p>';
}

/* ---------- Kripto (CoinGecko) ---------- */
function ho_crypto() {
    $c = get_transient('ho_crypto');
    if ($c !== false) return $c;
    $r = wp_remote_get('https://api.coingecko.com/api/v3/simple/price?ids=bitcoin,ethereum&vs_currencies=usd&include_24hr_change=true', ['timeout' => 8]);
    if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) return get_option('ho_crypto_last', []);
    $d = json_decode(wp_remote_retrieve_body($r), true);
    if (empty($d['bitcoin'])) return get_option('ho_crypto_last', []);
    set_transient('ho_crypto', $d, 300);
    update_option('ho_crypto_last', $d, false);
    return $d;
}

function ho_crypto_html() {
    $d = ho_crypto();
    if (!$d) { echo '<p class="muted">Kripto verisi şu an alınamadı.</p>'; return; }
    echo '<ul class="rates">';
    foreach (['bitcoin' => 'Bitcoin', 'ethereum' => 'Ethereum'] as $k => $name) {
        if (!isset($d[$k]['usd'])) continue;
        $ch = (float) ($d[$k]['usd_24h_change'] ?? 0);
        echo '<li><span>' . esc_html($name) . '</span><b>$' . esc_html(number_format($d[$k]['usd'], 0, ',', '.')) .
             ' <em class="' . ($ch >= 0 ? 'up' : 'dn') . '">' . ($ch >= 0 ? '▲' : '▼') . ' %' .
             esc_html(number_format(abs($ch), 1, ',', '')) . '</em></b></li>';
    }
    echo '</ul><p class="muted">Kaynak: CoinGecko · 24 saatlik değişim</p>';
}

/* ---------- Günün anketi ---------- */
function ho_poll_def() {
    return [
        'q' => 'Haberleri hangi biçimde takip etmeyi seviyorsunuz?',
        'o' => ['Kısa özet', 'Sesli dinleme', 'Tam metin', 'Fotoğraf ve video'],
    ];
}
function ho_poll_counts() {
    $saved = get_option('ho_poll_p1', []);
    $out = [];
    foreach (ho_poll_def()['o'] as $i => $_) $out[] = (int) ($saved[$i] ?? 0);
    return $out;
}
add_action('wp_ajax_ho_vote', 'ho_vote');
add_action('wp_ajax_nopriv_ho_vote', 'ho_vote');
function ho_vote() {
    $i = isset($_POST['i']) ? (int) $_POST['i'] : -1;
    if ($i < 0 || $i >= count(ho_poll_def()['o'])) wp_send_json_error();
    $c = ho_poll_counts();
    $c[$i]++;
    update_option('ho_poll_p1', $c, false);
    wp_send_json_success($c);
}
function ho_poll_html() {
    $d = ho_poll_def();
    echo '<div class="poll" id="poll" data-ajax="' . esc_url(admin_url('admin-ajax.php')) . '" data-counts="' .
         esc_attr(wp_json_encode(ho_poll_counts())) . '"><h3 class="poll__q">' . esc_html($d['q']) . '</h3><div class="poll__opts">';
    foreach ($d['o'] as $i => $label) {
        echo '<button type="button" class="poll__opt" data-i="' . (int) $i . '"><span class="poll__lbl">' . esc_html($label) .
             '</span><i class="poll__fill"></i><b class="poll__pct"></b></button>';
    }
    echo '</div><p class="muted poll__note">Oy vermek için bir seçeneğe tıklayın.</p></div>';
}
add_action('wp_footer', function () {
    if (!is_front_page()) return; ?>
<script>
(function(){
  var p=document.getElementById('poll'); if(!p) return;
  var counts=JSON.parse(p.dataset.counts), opts=p.querySelectorAll('.poll__opt'), note=p.querySelector('.poll__note');
  function show(c,mine){
    var t=c.reduce(function(a,b){return a+b;},0)||1;
    opts.forEach(function(o,i){
      var pct=Math.round(c[i]/t*100);
      o.querySelector('.poll__fill').style.width=pct+'%';
      o.querySelector('.poll__pct').textContent='%'+pct;
      o.classList.toggle('mine',i===mine); o.disabled=true;
    });
    p.classList.add('done');
    note.textContent=c.reduce(function(a,b){return a+b;},0)+' oy · Tarayıcı başına bir oy kullanılabilir.';
  }
  var voted=null; try{voted=localStorage.getItem('ho_poll_p1');}catch(e){}
  if(voted!==null) show(counts,parseInt(voted,10));
  opts.forEach(function(o){
    o.addEventListener('click',function(){
      var i=parseInt(o.dataset.i,10), fd=new FormData();
      fd.append('action','ho_vote'); fd.append('i',i);
      fetch(p.dataset.ajax,{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(d){
        if(d.success){ try{localStorage.setItem('ho_poll_p1',i);}catch(e){} show(d.data,i); }
      });
    });
  });
})();
</script>
<?php });

/* ---------- Rakamlarla ---------- */
function ho_stats_html() {
    $total = (int) wp_count_posts()->publish;
    $today = new WP_Query(['posts_per_page' => 1, 'fields' => 'ids', 'date_query' => [['after' => 'today']]]);
    $cats  = 0;
    foreach (get_categories(['hide_empty' => true]) as $c) {
        if (!in_array($c->slug, ['uncategorized', 'kategorisiz'], true)) $cats++;
    }
    $last = get_posts(['numberposts' => 1, 'fields' => 'ids']);
    $lt   = $last ? get_post_time('H:i', false, $last[0]) : '–';
    echo '<div class="stats reveal">' .
         '<div><b>' . $total . '</b><span>Toplam haber</span></div>' .
         '<div><b>' . (int) $today->found_posts . '</b><span>Bugün eklenen</span></div>' .
         '<div><b>' . $cats . '</b><span>Kategori</span></div>' .
         '<div><b>' . esc_html($lt) . '</b><span>Son haber saati</span></div></div>';
}

/* ---------- Foto Fokus ---------- */
function ho_mosaic() {
    $q = new WP_Query([
        'posts_per_page' => 8, 'ignore_sticky_posts' => true,
        'meta_query' => [['key' => 'ho_img', 'compare' => 'EXISTS']],
    ]);
    if (!$q->have_posts()) { echo '<p class="muted">Görselli haber bulunamadı.</p>'; return; }
    echo '<div class="mosaic">';
    $i = 0;
    while ($q->have_posts()) {
        $q->the_post(); $i++;
        echo '<a class="mos mos' . $i . '" href="' . esc_url(get_permalink()) . '"><img src="' . esc_url(ho_img_url(get_the_ID())) .
             '" alt="" loading="lazy" referrerpolicy="no-referrer"><span>' . esc_html(get_the_title()) . '</span></a>';
    }
    wp_reset_postdata();
    echo '</div>';
}

/* ---------- Anahtar kelimeler ve "şimdi gündemde" ---------- */
function ho_keywords($title, $n = 5) {
    $t = mb_strtolower(wp_strip_all_tags($title), 'UTF-8');
    $t = preg_replace('/\x{0307}/u', '', $t);
    $stop = ho_stopwords(); $out = [];
    foreach (preg_split('/[^\p{L}]+/u', $t, -1, PREG_SPLIT_NO_EMPTY) as $w) {
        if (mb_strlen($w, 'UTF-8') < 4 || isset($stop[$w])) continue;
        $out[$w] = 1;
    }
    return array_slice(array_keys($out), 0, $n);
}
function ho_latest_list($n = 6, $exclude = 0) {
    $q = new WP_Query(['posts_per_page' => $n, 'post__not_in' => $exclude ? [$exclude] : [], 'ignore_sticky_posts' => true]);
    echo '<ul class="now">';
    while ($q->have_posts()) {
        $q->the_post();
        $c = get_the_category();
        echo '<li><a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a><small>' .
             esc_html(get_the_date('H:i')) . ($c ? ' · ' . esc_html($c[0]->name) : '') . '</small></li>';
    }
    wp_reset_postdata();
    echo '</ul>';
}

/* ---------- SEO: paylaşım kartları ve haber verisi ---------- */
add_action('wp_head', function () {
    $single = is_singular('post');
    $id     = $single ? get_queried_object_id() : 0;
    $desc   = $single ? wp_strip_all_tags(get_the_excerpt($id)) : get_bloginfo('name') . ' · TRT Haber akışından derlenen canlı haber portalı';
    $desc   = wp_trim_words($desc, 30, '…');
    $img    = $single ? ho_img_url($id, 'ho-hero') : get_template_directory_uri() . '/img/og-default.png';
    $title  = wp_get_document_title();

    echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
    echo '<meta property="og:locale" content="tr_TR">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '">' . "\n";
    echo '<meta property="og:type" content="' . ($single ? 'article' : 'website') . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($desc) . '">' . "\n";
    if ($single) echo '<meta property="og:url" content="' . esc_url(get_permalink($id)) . '">' . "\n";
    if ($img) echo '<meta property="og:image" content="' . esc_url($img) . '">' . "\n";
    echo '<meta name="twitter:card" content="' . ($img ? 'summary_large_image' : 'summary') . '">' . "\n";

    if ($single) {
        $ld = [
            '@context' => 'https://schema.org', '@type' => 'NewsArticle',
            'headline' => get_the_title($id),
            'datePublished' => get_post_time('c', true, $id),
            'dateModified'  => get_post_modified_time('c', true, $id),
            'mainEntityOfPage' => get_permalink($id),
            'publisher' => ['@type' => 'Organization', 'name' => get_bloginfo('name')],
        ];
        if ($img) $ld['image'] = [$img];
        if ($src = get_post_meta($id, 'ho_source', true)) $ld['isBasedOn'] = $src;
        echo '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>' . "\n";
    }
}, 5);

/* ---------- Hız: gereksiz betikleri kaldır ---------- */
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_generator');

/* ---------- Canlı yayın penceresi ---------- */
function ho_live_embed_url() {
    $u = defined('HO_LIVE_EMBED') ? trim((string) HO_LIVE_EMBED) : '';
    if ($u === '') return '';
    $host = wp_parse_url($u, PHP_URL_HOST);
    return in_array($host, ['www.youtube.com', 'www.youtube-nocookie.com'], true) ? $u : '';
}

function ho_live_html() {
    $u = ho_live_embed_url();
    echo '<div class="live"><div class="live__head"><span class="live__badge"><i class="dot"></i>CANLI</span><strong>TRT Haber</strong></div>';
    if ($u) {
        $src = $u . (strpos($u, '?') !== false ? '&' : '?') . 'autoplay=1';
        echo '<button type="button" class="live__frame" id="live-open" data-src="' . esc_url($src) . '" aria-label="TRT Haber canlı yayınını başlat">' .
             '<span class="live__play">▶</span><span>Canlı yayını başlat</span></button>' .
             '<p class="muted">Yayın TRT Haber\'in resmi YouTube kanalından gömülür. Başlatana kadar hiçbir şey yüklenmez.</p>';
    } else {
        echo '<a class="live__frame" href="https://www.trthaber.com/canli-yayin-izle.html" target="_blank" rel="noopener">' .
             '<span class="live__play">▶</span><span>TRT Haber canlı yayınını izle</span></a>' .
             '<p class="muted">Yayın TRT Haber sitesinde açılır.</p>';
    }
    echo '</div>';
} 

function ho_breaking_list($n = 6) {
    $items = function_exists('ho_breaking') ? array_slice(ho_breaking(), 0, $n) : [];
    if (!$items) { echo '<p class="muted">Son dakika verisi şu an alınamadı.</p>'; return; }
    echo '<ul class="now">';
    foreach ($items as $i) {
        echo '<li><a href="' . esc_url($i['l']) . '" target="_blank" rel="noopener">' . esc_html($i['t']) .
             '</a><small>TRT Haber · son dakika</small></li>';
    }
    echo '</ul>';
}
<?php
if (!defined('ABSPATH')) exit;

/* ---------- Görsel adresi ---------- */
function ho_img_url($id = null, $size = 'ho-card') {
    $id = $id ?: get_the_ID();
    if (has_post_thumbnail($id)) return get_the_post_thumbnail_url($id, $size);
    return get_post_meta($id, 'ho_img', true) ?: '';
}

/* ---------- Okunma sayacı ---------- */
add_action('template_redirect', function () {
    if (!is_singular('post') || is_preview()) return;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (preg_match('/bot|crawl|spider|slurp/i', $ua)) return;
    $id = get_queried_object_id();
    update_post_meta($id, 'ho_views', (int) get_post_meta($id, 'ho_views', true) + 1);
});

function ho_popular_html() {
    $q = new WP_Query([
        'posts_per_page' => 5, 'ignore_sticky_posts' => true,
        'meta_key' => 'ho_views', 'orderby' => 'meta_value_num', 'order' => 'DESC',
        'meta_query' => [['key' => 'ho_views', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC']],
    ]);
    if (!$q->have_posts()) {
        echo '<p class="muted">Haberleri okudukça burada görünecek. Birkaç habere girerek sayacı başlat.</p>';
        return;
    }
    echo '<ul class="pop">';
    while ($q->have_posts()) {
        $q->the_post();
        echo '<li><div><a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a>' .
             '<small>' . (int) get_post_meta(get_the_ID(), 'ho_views', true) . ' okunma</small></div></li>';
    }
    wp_reset_postdata();
    echo '</ul>';
}

/* ---------- Gündemin kelimeleri ---------- */
function ho_stopwords() {
    return array_flip(['için','ile','olan','olarak','daha','sonra','kadar','göre','ancak','fakat','çok','gibi',
        'diye','yeni','dakika','haber','haberi','haberler','oldu','etti','edildi','eden','bugün','dün','yarın',
        'büyük','bütün','tüm','bazı','tarafından','üzerine','üzerinde','arasında','sırasında','veya','diğer',
        'ayrıca','bunun','buna','bunu','kendi','ilişkin','yönelik','dair','başladı','açıkladı','belirtti',
        'söyledi','dedi','olacak','olduğu','olduğunu','edecek','etmek','yapıldı','yapılan','yapılacak',
        'oldu','olan','çıktı','geldi','gitti','aldı','verdi','kaldı','başkanı']);
}

function ho_top_words($limit = 18) {
    $c = get_transient('ho_words');
    if ($c !== false) return $c;

    $ids   = get_posts(['numberposts' => 80, 'fields' => 'ids', 'post_status' => 'publish']);
    $stop  = ho_stopwords();
    $count = [];
    foreach ($ids as $id) {
        $t = mb_strtolower(wp_strip_all_tags(get_post_field('post_title', $id)), 'UTF-8');
        $t = preg_replace('/\x{0307}/u', '', $t); // büyük İ dönüşümünden kalan nokta
        foreach (preg_split('/[^\p{L}]+/u', $t, -1, PREG_SPLIT_NO_EMPTY) as $w) {
            if (mb_strlen($w, 'UTF-8') < 4 || isset($stop[$w])) continue;
            $count[$w] = ($count[$w] ?? 0) + 1;
        }
    }
    arsort($count);
    $multi = array_filter($count, fn($n) => $n >= 2);
    $use   = count($multi) >= 6 ? $multi : $count;
    $out   = array_slice($use, 0, $limit, true);
    ksort($out);
    set_transient('ho_words', $out, 600);
    return $out;
}

function ho_word_cloud() {
    $w = ho_top_words();
    if (!$w) { echo '<p class="muted">Henüz yeterli haber yok.</p>'; return; }
    $max = max($w); $min = min($w); $span = max(1, $max - $min);
    echo '<div class="cloud">';
    foreach ($w as $word => $n) {
        $size = 0.95 + 1.45 * (($n - $min) / $span);
        echo '<a href="' . esc_url(home_url('/?s=' . rawurlencode($word))) . '" style="font-size:' . round($size, 2) . 'rem" ' .
             'title="' . (int) $n . ' haberde geçiyor">#' . esc_html($word) . '</a>';
    }
    echo '</div>';
}

/* ---------- Kategori nabzı ---------- */
function ho_pulse() {
    $c = get_transient('ho_pulse');
    if ($c !== false) return $c;

    $rows = [];
    foreach (get_categories(['hide_empty' => true]) as $cat) {
        if (in_array($cat->slug, ['uncategorized', 'kategorisiz'], true)) continue;
        $q = new WP_Query([
            'cat' => $cat->term_id, 'posts_per_page' => 1, 'fields' => 'ids',
            'date_query' => [['after' => '48 hours ago']],
        ]);
        $rows[] = ['name' => $cat->name, 'slug' => $cat->slug, 'n' => (int) $q->found_posts,
                   'all' => (int) $cat->count, 'url' => get_category_link($cat->term_id)];
    }
    $label = 'Son 48 saatte yayımlanan haber sayısı';
    if (!array_sum(array_column($rows, 'n'))) {
        foreach ($rows as &$r) $r['n'] = $r['all'];
        unset($r);
        $label = 'Toplam haber sayısı';
    }
    usort($rows, fn($a, $b) => $b['n'] <=> $a['n']);
    $out = ['rows' => $rows, 'label' => $label];
    set_transient('ho_pulse', $out, 600);
    return $out;
}

function ho_pulse_html() {
    $d = ho_pulse();
    if (!$d['rows']) { echo '<p class="muted">Henüz veri yok.</p>'; return; }
    $max = max(1, max(array_column($d['rows'], 'n')));
    foreach ($d['rows'] as $r) {
        $w = round($r['n'] / $max * 100);
        echo '<a class="bar" data-c="' . esc_attr($r['slug']) . '" href="' . esc_url($r['url']) . '">' .
             '<span>' . esc_html($r['name']) . '</span>' .
             '<span class="bar__track"><i class="bar__fill" style="--w:' . $w . '%"></i></span>' .
             '<b>' . (int) $r['n'] . '</b></a>';
    }
    echo '<p class="muted">' . esc_html($d['label']) . '</p>';
}

/* ---------- Paylaş düğmeleri ---------- */
function ho_share_html() {
    $u = rawurlencode(get_permalink());
    $t = rawurlencode(get_the_title());
    echo '<div class="share"><span class="muted">Paylaş:</span>' .
         '<a target="_blank" rel="noopener" href="' . esc_url('https://wa.me/?text=' . $t . '%20' . $u) . '">WhatsApp</a>' .
         '<a target="_blank" rel="noopener" href="' . esc_url('https://twitter.com/intent/tweet?text=' . $t . '&url=' . $u) . '">X</a>' .
         '<a target="_blank" rel="noopener" href="' . esc_url('https://www.facebook.com/sharer/sharer.php?u=' . $u) . '">Facebook</a>' .
         '<button type="button" id="copy-link">Bağlantıyı kopyala</button></div>';
}
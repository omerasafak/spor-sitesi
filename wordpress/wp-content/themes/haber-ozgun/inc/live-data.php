<?php
if (!defined('ABSPATH')) exit;

// Son dakika bandı için TRT akışı (5 dk önbellek)
function ho_breaking() {
    $c = get_transient('ho_breaking');
    if ($c !== false) return $c;

    require_once ABSPATH . WPINC . '/feed.php';
    $f = function () { return 300; };
    add_filter('wp_feed_cache_transient_lifetime', $f);
    $feed = fetch_feed('https://www.trthaber.com/sondakika_articles.rss');
    remove_filter('wp_feed_cache_transient_lifetime', $f);

    if (is_wp_error($feed)) return get_option('ho_breaking_last', []);

    $items = [];
    foreach ($feed->get_items(0, 10) as $it) {
        $items[] = ['t' => wp_strip_all_tags($it->get_title()), 'l' => esc_url_raw($it->get_permalink())];
    }
    set_transient('ho_breaking', $items, 300);
    update_option('ho_breaking_last', $items, false);
    return $items;
}

function ho_ticker() {
    $items = ho_breaking();
    if (!$items) return;
    $html = '';
    foreach ($items as $i) {
        $html .= '<a href="' . esc_url($i['l']) . '" target="_blank" rel="noopener">' . esc_html($i['t']) . '</a>';
    }
    // Kesintisiz döngü için içerik iki kez yazılır
    echo '<div class="ticker"><div class="wrap ticker__in"><strong>SON DAKİKA</strong>' .
         '<div class="ticker__view"><div class="ticker__track">' . $html . $html . '</div></div></div></div>';
}
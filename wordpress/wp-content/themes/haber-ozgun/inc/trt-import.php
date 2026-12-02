<?php
if (!defined('ABSPATH')) exit;

// TRT akışı => sitedeki kategori adı
function ho_feeds() {
    return [
        'gundem'          => 'Gündem',
        'turkiye'         => 'Türkiye',
        'dunya'           => 'Dünya',
        'ekonomi'         => 'Ekonomi',
        'spor'            => 'Spor',
        'bilim_teknoloji' => 'Teknoloji',
        'saglik'          => 'Sağlık',
        'yasam'           => 'Yaşam',
        'egitim'          => 'Eğitim',
        'kultur_sanat'    => 'Kültür Sanat',
    ];
}

function ho_import_trt($limit = 8) {
    require_once ABSPATH . WPINC . '/feed.php';
    add_filter('wp_feed_cache_transient_lifetime', function () { return 300; });

    $added  = 0;
    $errors = [];

    foreach (ho_feeds() as $slug => $catname) {
        $feed = fetch_feed("https://www.trthaber.com/{$slug}_articles.rss");
        if (is_wp_error($feed)) {
            $errors[] = $slug . ': ' . $feed->get_error_message();
            continue;
        }

        $term = term_exists($catname, 'category');
        if (!$term) $term = wp_insert_term($catname, 'category');
        $cat_id = is_array($term) ? (int) $term['term_id'] : (int) $term;

        foreach ($feed->get_items(0, $limit) as $item) {
            $link = esc_url_raw($item->get_permalink());
            if (!$link) continue;

            $hash   = md5($link);
            $exists = get_posts([
                'post_type' => 'post', 'post_status' => 'any',
                'meta_key' => 'ho_hash', 'meta_value' => $hash,
                'fields' => 'ids', 'posts_per_page' => 1,
            ]);
            if ($exists) continue;

            $img = '';
            $enc = $item->get_enclosure();
            if ($enc && $enc->get_link()) $img = $enc->get_link();
            if (!$img && preg_match('/<img[^>]+src=["\']([^"\']+)/i', (string) $item->get_description(), $m)) {
                $img = $m[1];
            }

            $summary = wp_trim_words(wp_strip_all_tags((string) $item->get_description()), 40, '…');
            $ts      = $item->get_date('U') ?: time();

            $id = wp_insert_post([
                'post_title'    => wp_strip_all_tags($item->get_title()),
                'post_content'  => $summary,
                'post_excerpt'  => $summary,
                'post_status'   => 'publish',
                'post_date_gmt' => gmdate('Y-m-d H:i:s', $ts),
                'post_date'     => get_date_from_gmt(gmdate('Y-m-d H:i:s', $ts)),
                'post_category' => [$cat_id],
            ]);

            if ($id && !is_wp_error($id)) {
                update_post_meta($id, 'ho_hash', $hash);
                update_post_meta($id, 'ho_source', $link);
                if ($img) update_post_meta($id, 'ho_img', esc_url_raw($img));
                $added++;
            }
        }
    }

    if (function_exists('ho_mark_manset')) ho_mark_manset();

    return ['added' => $added, 'errors' => $errors];
}

// Cron Etkinliği Ayarlama
add_action('init', function () {
    if (!wp_next_scheduled('ho_cron_import')) {
        wp_schedule_event(time() + 60, 'ho_15min', 'ho_cron_import');
    }
});
add_action('ho_cron_import', 'ho_import_trt');

// Elle tetikleme: siteadresi/?ho_import=1 (sadece yönetici)
add_action('init', function () {
    if (isset($_GET['ho_import']) && current_user_can('manage_options')) {
        $r = ho_import_trt();
        wp_die('Eklenen haber: ' . (int) $r['added'] . '<br>' . esc_html(implode('<br>', $r['errors'])) .
               '<br><a href="' . esc_url(home_url('/')) . '">Ana sayfaya dön</a>', 'İçe aktarma');
    }
});
<?php
//define('WP_HOME', 'http://wordpress.local');
//define('WP_SITEURL', 'http://wordpress.local');
if (!defined('ABSPATH')) exit;

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption']);
    register_nav_menus(['ana-menu' => 'Ana Menü']);
    add_image_size('ho-hero', 1200, 750, true);
    add_image_size('ho-card', 600, 375, true);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('ho-fonts', 'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,800;9..144,900&family=Inter:wght@400;500;600;700&display=swap', [], null);
    wp_enqueue_style('haber-ozgun', get_stylesheet_uri(), ['ho-fonts'], '0.3');
});

add_filter('excerpt_length', fn() => 24);
add_filter('excerpt_more', fn() => '…');


/* ---------- Türkçe tarih yardımcıları (site dili İngilizce olsa bile doğru çalışır) ---------- */
function ho_months() { return ['Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık']; }
function ho_days()   { return ['Pazar','Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi']; }

function ho_dt($ts = null) {
    return $ts ? (new DateTime('@' . (int) $ts))->setTimezone(wp_timezone()) : current_datetime();
}
/** 31 Ekim 2026, Cumartesi */
function ho_date_tr($ts = null, $with_day = true) {
    $d = ho_dt($ts);
    $s = $d->format('j') . ' ' . ho_months()[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
    return $with_day ? $s . ', ' . ho_days()[(int) $d->format('w')] : $s;
}
/** 31 Ekim 2026, 14:32 */
function ho_datetime_tr($ts) { return ho_date_tr($ts, false) . ', ' . ho_dt($ts)->format('H:i'); }
/** 31 Ekim, 14:32 */
function ho_short_tr($ts) { $d = ho_dt($ts); return $d->format('j') . ' ' . ho_months()[(int) $d->format('n') - 1] . ', ' . $d->format('H:i'); }
/** Haber sitelerindeki gibi kısa zaman etiketi: "12 dk önce", "14:32", "Dün 21:05", "28 Ekim 09:10" */
function ho_when($ts = null) {
    $ts = $ts ?: get_post_time('U', true);
    $diff = time() - $ts;
    if ($diff < 60) return 'az önce';
    if ($diff < 3600) return floor($diff / 60) . ' dk önce';
    $d = ho_dt($ts); 
    $n = ho_dt();
    $hm = $d->format('H:i');
    if ($d->format('Y-m-d') === $n->format('Y-m-d')) return $hm;
    
    // $n nesnesini bozmamak için clone kullanarak 'Dün' kontrolü yapıyoruz:
    $yesterday = (clone $n)->modify('-1 day');
    if ($d->format('Y-m-d') === $yesterday->format('Y-m-d')) return 'Dün ' . $hm;
    
    return $d->format('j') . ' ' . ho_months()[(int) $d->format('n') - 1] . ' ' . $hm;
}

function ho_reading_time($id = null) {
    $w = str_word_count(wp_strip_all_tags(get_post_field('post_content', $id ?: get_the_ID())));
    return max(1, (int) ceil($w / 200));
}

function ho_thumb($size = 'ho-card') {
    if (has_post_thumbnail()) {
        the_post_thumbnail($size, ['loading' => 'lazy']);
    } elseif ($u = get_post_meta(get_the_ID(), 'ho_img', true)) {
        echo '<img src="' . esc_url($u) . '" alt="" loading="lazy" referrerpolicy="no-referrer">';
    } else {
        echo '<div class="ph"></div>';
    }
}

function ho_cat() {
    $c = get_the_category();
    if ($c) echo '<span class="tag" data-c="' . esc_attr($c[0]->slug) . '">' . esc_html($c[0]->name) . '</span>';
}

function ho_menu_fallback() {
    echo '<ul>';
    wp_list_categories(['title_li' => '', 'number' => 10, 'orderby' => 'count', 'order' => 'DESC']);
    echo '</ul>';
}

// 15 dakikalık cron zamanlaması tanımı (invalid_schedule hatasını çözer)
add_filter('cron_schedules', function ($schedules) {
    $schedules['ho_15min'] = array(
        'interval' => 900,
        'display'  => __('Her 15 Dakikada Bir')
    );
    return $schedules;
});

// Modül yüklemeleri
$trt_import = get_template_directory() . '/inc/trt-import.php';
if (file_exists($trt_import)) require_once $trt_import;

$ho_market = get_template_directory() . '/inc/market.php';
if (file_exists($ho_market)) require_once $ho_market;

$ho_parts = get_template_directory() . '/inc/parts.php';
if (file_exists($ho_parts)) require_once $ho_parts;

$ho_live = get_template_directory() . '/inc/live-data.php';
if (file_exists($ho_live)) require_once $ho_live;

$ho_sum = get_template_directory() . '/inc/ai-summary.php';
if (file_exists($ho_sum)) require_once $ho_sum;

$ho_ex = get_template_directory() . '/inc/extras.php';
if (file_exists($ho_ex)) require_once $ho_ex;

$ho_more = get_template_directory() . '/inc/more.php';
if (file_exists($ho_more)) require_once $ho_more;

// Arama ve Kategori Sorgu Düzenlemeleri
add_action('pre_get_posts', function ($q) {
    if (!is_admin() && $q->is_main_query() && $q->is_search()) {
        $q->set('post_type', 'post');
    }
});

add_action('pre_get_posts', function ($q) {
    if (!is_admin() && $q->is_main_query() && $q->is_category()) {
        $q->set('posts_per_page', 13);
    }
});

add_action('wp_enqueue_scripts', function () {
    $f = get_template_directory() . '/js/app.js';
    wp_enqueue_script('ho-app', get_template_directory_uri() . '/js/app.js', [], file_exists($f) ? filemtime($f) : '1.0', true);
    wp_add_inline_script('ho-app', 'window.HO=' . wp_json_encode(['rest' => rest_url('ho/v1/'), 'poll' => 30000]) . ';', 'before');
});
$ho_tts = get_template_directory() . '/inc/tts.php';
if (file_exists($ho_tts)) require_once $ho_tts;

$ho_brand = get_template_directory() . "/inc/branding.php";
if (file_exists($ho_brand)) require_once $ho_brand;

/* AKS Haber: logo stili, sekme simgesi, giriş sayfası logosu */
add_action('wp_enqueue_scripts', function () {
    $f = get_template_directory() . '/css/logo.css';
    if (file_exists($f)) wp_enqueue_style('ho-logo', get_template_directory_uri() . '/css/logo.css', ['haber-ozgun'], filemtime($f));
}, 30);

function ho_favicons() {
    $u = get_template_directory_uri() . '/img';
    echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url($u . '/favicon-32.png') . '">' . "\n" .
         '<link rel="icon" type="image/png" sizes="64x64" href="' . esc_url($u . '/favicon-64.png') . '">' . "\n" .
         '<link rel="apple-touch-icon" href="' . esc_url($u . '/apple-touch-icon.png') . '">' . "\n";
}
add_action('wp_head', 'ho_favicons', 1);
add_action('admin_head', 'ho_favicons', 1);
add_action('login_head', 'ho_favicons', 1);

add_action('login_enqueue_scripts', function () {
    $img = get_template_directory_uri() . '/img/logo-on-light.png';
    echo '<style>#login h1 a{background-image:url(' . esc_url($img) . ');background-size:contain;background-repeat:no-repeat;background-position:center;width:100%;height:96px}</style>';
});
add_filter('login_headerurl', function () { return home_url('/'); });
add_filter('login_headertext', function () { return get_bloginfo('name'); });

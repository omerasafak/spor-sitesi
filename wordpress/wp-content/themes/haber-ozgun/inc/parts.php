<?php
if (!defined('ABSPATH')) exit;

/** "Son Dakika" zaman çizelgesi: saat + başlık (sitedeki en yeni haberler) */
function ho_timeline($n = 8) {
    $q = new WP_Query(['posts_per_page' => $n, 'ignore_sticky_posts' => true, 'no_found_rows' => true]);
    if (!$q->have_posts()) { echo '<p class="muted">Henüz haber yok.</p>'; return; }
    echo '<ol class="tl">';
    while ($q->have_posts()) {
        $q->the_post();
        $c = get_the_category();
        echo '<li><time datetime="' . esc_attr(get_the_date('c')) . '">' . esc_html(ho_dt(get_post_time('U', true))->format('H:i')) . '</time>' .
             '<a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a>' .
             ($c ? '<span class="tag" data-c="' . esc_attr($c[0]->slug) . '">' . esc_html($c[0]->name) . '</span>' : '') . '</li>';
    }
    wp_reset_postdata();
    echo '</ol>';
}

/** Kategori bloğu: bir büyük haber + yanında başlık listesi */
function ho_catblock($cat) {
    $q = new WP_Query(['cat' => $cat->term_id, 'posts_per_page' => 5, 'ignore_sticky_posts' => true, 'no_found_rows' => true]);
    if (!$q->have_posts()) return;
    $url = esc_url(get_category_link($cat->term_id));
    echo '<section class="catblock" data-c="' . esc_attr($cat->slug) . '">';
    echo '<h2 class="sec-title"><a href="' . $url . '">' . esc_html($cat->name) . '</a><a class="more" href="' . $url . '">Tümü →</a></h2><div class="cb">';
    $i = 0;
    while ($q->have_posts()) {
        $q->the_post(); $i++;
        if ($i === 1) {
            echo '<a class="cb__lead" href="' . esc_url(get_permalink()) . '"><div class="cb__img">';
            ho_thumb('ho-hero');
            echo '</div><h3>' . esc_html(get_the_title()) . '</h3><p>' . esc_html(get_the_excerpt()) . '</p><time>' . esc_html(ho_when()) . '</time></a><div class="cb__list">';
        } else {
            echo '<a class="cb__item" href="' . esc_url(get_permalink()) . '"><span class="cb__th">';
            ho_thumb();
            echo '</span><span><b>' . esc_html(get_the_title()) . '</b><time>' . esc_html(ho_when()) . '</time></span></a>';
        }
    }
    echo '</div></div></section>';
    wp_reset_postdata();
}

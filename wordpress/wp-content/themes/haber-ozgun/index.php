<?php
// WordPress ortamını yükler
define('WP_USE_THEMES', true);
require(__DIR__ . '/wp-blog-header.php');

<?php get_header(); ?>
<main class="wrap">
  <h2 class="sec-title">
    <?php
    if (is_category()) single_cat_title();
    elseif (is_search()) echo 'Arama: ' . esc_html(get_search_query());
    else echo 'Haberler';
    ?>
  </h2>
  <div class="grid4">
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
      <a class="card" href="<?php the_permalink(); ?>">
        <?php ho_thumb(); ?>
        <?php ho_cat(); ?>
        <h3><?php the_title(); ?></h3>
      </a>
    <?php endwhile; else : ?>
      <p>Sonuç bulunamadı.</p>
    <?php endif; ?>
  </div>
  <div class="pager"><?php the_posts_pagination(['prev_text' => '←', 'next_text' => '→']); ?></div>
</main>
<?php get_footer();
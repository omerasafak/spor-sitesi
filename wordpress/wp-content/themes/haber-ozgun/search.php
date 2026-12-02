<?php get_header(); global $wp_query; ?>
<main class="wrap">
  <h2 class="sec-title">
    “<?php echo esc_html(get_search_query()); ?>” için <?php echo (int) $wp_query->found_posts; ?> sonuç
  </h2>

  <?php if (have_posts()) : ?>
    <div class="grid4">
      <?php while (have_posts()) : the_post(); ?>
        <a class="card" href="<?php the_permalink(); ?>">
          <?php ho_thumb(); ?>
          <?php ho_cat(); ?>
          <h3><?php the_title(); ?></h3>
          <time class="muted"><?php echo esc_html(ho_date_tr(get_post_time('U', true), false)); ?></time>
        </a>
      <?php endwhile; ?>
    </div>
    <div class="pager"><?php the_posts_pagination(['prev_text' => '←', 'next_text' => '→']); ?></div>
  <?php else : ?>
    <div class="nores">
      <p>Aradığınız ifadeyle eşleşen haber bulunamadı. Başka bir kelime deneyin.</p>
      <form role="search" method="get" class="sform sform--big" action="<?php echo esc_url(home_url('/')); ?>">
        <input type="search" name="s" placeholder="Haber ara…" aria-label="Haber ara">
        <button type="submit">Ara</button>
      </form>
    </div>
  <?php endif; ?>
</main>
<?php get_footer(); ?>
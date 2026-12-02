<?php get_header();
$cat = get_queried_object(); ?>
<main class="wrap">

  <header class="cathead">
    <span class="tag">Kategori</span>
    <h1><?php single_cat_title(); ?></h1>
    <p class="muted"><?php echo (int) $cat->count; ?> haber</p>
  </header>

  <?php if (have_posts()) : ?>

    <?php if (!is_paged()) : the_post(); ?>
      <a class="row catfeat" href="<?php the_permalink(); ?>">
        <div class="row__img"><?php ho_thumb('ho-hero'); ?></div>
        <div>
          <?php ho_cat(); ?>
          <h2><?php the_title(); ?></h2>
          <p><?php echo esc_html(get_the_excerpt()); ?></p>
          <time><?php echo esc_html(ho_when()); ?></time>
        </div>
      </a>
    <?php endif; ?>

    <div class="grid4">
      <?php while (have_posts()) : the_post(); ?>
        <a class="card" href="<?php the_permalink(); ?>">
          <?php ho_thumb(); ?>
          <h3><?php the_title(); ?></h3>
          <time class="muted"><?php echo esc_html(ho_when()); ?></time>
        </a>
      <?php endwhile; ?>
    </div>

    <div class="pager"><?php the_posts_pagination(['prev_text' => '←', 'next_text' => '→']); ?></div>

  <?php else : ?>
    <p class="muted" style="padding:30px 0 60px">Bu kategoride henüz haber yok.</p>
  <?php endif; ?>

</main>
<?php get_footer(); ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>
try{var t=localStorage.getItem('ho_tema');if(!t&&matchMedia('(prefers-color-scheme: dark)').matches)t='dark';if(t==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}
</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<div class="topbar">
  <div class="wrap topbar__in">
    <span class="tb-date"><?php echo esc_html(ho_date_tr()); ?></span>
    <span class="tb-live"><i class="dot"></i>Canlı haber akışı</span>
    <span class="tb-tools">
      <a class="saved-link" href="<?php echo esc_url(home_url('/#okuma-listem')); ?>" aria-label="Okuma listem">🔖<b id="saved-count"></b></a>
      <form role="search" method="get" class="sform" action="<?php echo esc_url(home_url('/')); ?>">
        <input type="search" name="s" placeholder="Haber ara…" value="<?php echo esc_attr(get_search_query()); ?>" aria-label="Haber ara">
        <button type="submit" aria-label="Ara">🔍</button>
      </form>
      <button type="button" class="theme-btn" aria-label="Karanlık ve aydınlık mod arasında geçiş yap"
        onclick="var d=document.documentElement,k=d.getAttribute('data-theme')==='dark';k?d.removeAttribute('data-theme'):d.setAttribute('data-theme','dark');try{localStorage.setItem('ho_tema',k?'light':'dark')}catch(e){}"></button>
    </span>
  </div>
</div>

<?php if (function_exists('ho_market_bar')) ho_market_bar(); ?>

<header class="masthead">
  <div class="wrap masthead__in">
    <a class="logo" href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a>
    <button class="nav-toggle" aria-label="Menü" onclick="document.body.classList.toggle('nav-open')">☰</button>
  </div>
  <nav class="mainnav" aria-label="Ana menü">
    <div class="wrap">
      <?php wp_nav_menu([
          'theme_location' => 'ana-menu',
          'container'      => false,
          'fallback_cb'    => 'ho_menu_fallback',
      ]); ?>
    </div>
  </nav>
</header>

<?php if (function_exists('ho_ticker')) ho_ticker(); ?>

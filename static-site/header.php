<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="<?php echo esc_url(home_url('/favicon.png')); ?>" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Jost:ital,wght@0,500;0,600;0,700;1,500;1,600;1,700&family=Zen+Kaku+Gothic+New:wght@400;500;700&display=swap">
<link rel="stylesheet" href="<?php echo esc_url(get_stylesheet_directory_uri() . '/static-base.css'); ?>">
<link rel="stylesheet" href="<?php echo esc_url(get_stylesheet_directory_uri() . '/style.css'); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="body_wrap"><div id="all_wrapp">
<header id="header" class="l-header">
  <div class="l-header__inner l-container">
    <button type="button" class="st-menuBtn" aria-label="メニューを開く" aria-expanded="false" aria-controls="st-spmenu"><span></span><span></span></button>
    <div class="c-headLogo -img"><a href="<?php echo esc_url(home_url('/')); ?>" title="<?php echo esc_attr(sale_brand_name()); ?>" class="c-headLogo__link" rel="home"><img src="<?php echo esc_url(sale_brand_logo_url()); ?>" alt="<?php echo esc_attr(sale_brand_name()); ?>" class="c-headLogo__img sale-cal__brand-logo" width="195" height="35" decoding="async"></a></div>
    <nav class="c-gnav-wrap" aria-label="メインメニュー"><ul class="c-gnav"><?php sale_swell_header_fallback(false); ?></ul></nav>
    <a class="st-searchBtn" href="<?php echo esc_url(home_url('/sale-list/')); ?>" aria-label="セールを検索（SALE LIST）"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/></svg></a>
  </div>
</header>
<div id="st-spmenu" class="p-spMenu" hidden>
  <div class="p-spMenu__inner">
    <button type="button" class="st-closeBtn" aria-label="メニューを閉じる"><span></span><span></span></button>
    <div class="p-spMenu__body"><ul class="c-spnav"><?php sale_swell_header_fallback(true); ?></ul></div>
  </div>
</div>
<div id="content" class="l-content">

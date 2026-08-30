<?php
/**
 * Copy of the parent (production) theme's header.php with one addition: a
 * "Catering" nav link to /chalavita/. Overriding it here — instead of
 * editing the parent file — keeps the parent theme untouched; WordPress
 * loads a child theme's header.php in place of the parent's automatically.
 * Pulled verbatim from production on {deploy date} so it matches the
 * live ACF/Customizer-driven brand block exactly (brand name/tagline via
 * chalavita_site(), not hardcoded).
 *
 * Called from templates as: get_header( null, array( 'active' => 'about', 'cta' => 'book' ) );
 * $active: home | about | menu | chalavita | live-stations | events | kosher | gallery | contact | '' (none highlighted)
 * $cta: 'book' (Book an Event button) or 'cart' (Cart button with live count)
 */
$active = isset($active) ? $active : '';
$cta    = isset($cta) ? $cta : 'book';
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<header class="topbar">
  <div class="container nav">
    <a class="brand" href="<?php echo esc_url(smt_page_url('')); ?>">
      <div class="brand-name">Chalavita</div>
      <div class="brand-sub"><?php echo wp_kses_post(chalavita_site('chalavita_tagline')); ?></div>
    </a>
    <nav class="menu" data-menu>
      <a<?php echo smt_nav_active_attr('home', $active); ?> href="<?php echo esc_url(smt_page_url('')); ?>">Home</a>
      <a<?php echo smt_nav_active_attr('about', $active); ?> href="<?php echo esc_url(smt_page_url('about')); ?>">About</a>
      <a<?php echo smt_nav_active_attr('menu', $active); ?> href="<?php echo esc_url(smt_page_url('menu')); ?>">Menu</a>
      <a<?php echo smt_nav_active_attr('chalavita', $active); ?> href="<?php echo esc_url(smt_page_url('chalavita')); ?>">Catering</a>
      <a<?php echo smt_nav_active_attr('live-stations', $active); ?> href="<?php echo esc_url(smt_page_url('live-stations')); ?>">Live Stations</a>
      <a<?php echo smt_nav_active_attr('events', $active); ?> href="<?php echo esc_url(smt_page_url('events')); ?>">Events</a>
      <a<?php echo smt_nav_active_attr('kosher', $active); ?> href="<?php echo esc_url(smt_page_url('kosher')); ?>">Kosher</a>
      <a<?php echo smt_nav_active_attr('gallery', $active); ?> href="<?php echo esc_url(smt_page_url('gallery')); ?>">Gallery</a>
      <a<?php echo smt_nav_active_attr('contact', $active); ?> href="<?php echo esc_url(smt_page_url('contact')); ?>">Contact</a>
    </nav>
    <a class="miriam-nav-cta" href="<?php echo esc_url(smt_page_url('ask-miriam')); ?>">Ask Miriam</a>
    <?php if ($cta === 'cart') : ?>
      <a class="cta" href="<?php echo esc_url(smt_page_url('cart')); ?>">Cart <span data-cart-count>0</span></a>
    <?php else : ?>
      <a class="cta" href="<?php echo esc_url(smt_page_url('contact')); ?>">Book an Event</a>
    <?php endif; ?>
    <button class="hamb" data-hamb>&#9776;</button>
  </div>
</header>

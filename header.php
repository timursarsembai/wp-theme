<?php
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<header class="site-header" role="banner">
  <div class="container">
    <div class="site-branding">
      <?php if (has_custom_logo()) { the_custom_logo(); } ?>
      <div class="site-title-desc">
        <a class="site-title" href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a>
        <?php if (get_bloginfo('description')): ?>
          <p class="site-description"><?php bloginfo('description'); ?></p>
        <?php endif; ?>
      </div>
    </div>
    <?php get_template_part('parts/nav'); ?>
  </div>
</header>
<main class="site-main" role="main">

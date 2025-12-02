<?php
// Многоуровневое меню
?>
<nav class="site-nav" role="navigation" aria-label="Главное меню">
  <button class="nav-toggle" aria-controls="primary-menu" aria-expanded="false">Меню</button>
  <?php
  wp_nav_menu([
    'theme_location' => 'primary',
    'menu_id'        => 'primary-menu',
    'container'      => false,
    'menu_class'     => 'menu menu--primary',
    'depth'          => 3,
    'fallback_cb'    => false,
  ]);
  ?>
</nav>

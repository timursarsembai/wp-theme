<?php get_header(); ?>
<section class="error-404 container">
  <h1>Страница не найдена</h1>
  <p>К сожалению, такой страницы нет. Попробуйте поиск.</p>
  <?php get_search_form(); ?>
  <p><a href="<?php echo esc_url(home_url('/')); ?>">Вернуться на главную</a></p>
</section>
<?php get_footer(); ?>

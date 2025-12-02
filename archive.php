<?php get_header(); ?>
<section class="archive-header container">
  <h1><?php the_archive_title(); ?></h1>
  <?php if (get_the_archive_description()) : ?>
    <div class="archive-description"><?php the_archive_description(); ?></div>
  <?php endif; ?>
</section>
<div class="container layout">
  <section class="posts-list layout__content">
  <?php if (have_posts()): ?>
    <?php while (have_posts()): the_post(); ?>
      <?php get_template_part('template-parts/content', 'excerpt'); ?>
    <?php endwhile; ?>
    <nav class="pagination">
      <?php the_posts_pagination(); ?>
    </nav>
  <?php else: ?>
    <?php get_template_part('template-parts/content', 'none'); ?>
  <?php endif; ?>
  </section>
  <aside class="layout__sidebar">
    <?php get_sidebar(); ?>
  </aside>
</div>
<?php get_footer(); ?>

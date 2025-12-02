<?php get_header(); ?>
<div class="container layout">
  <section class="single layout__content">
  <?php if (have_posts()): while (have_posts()): the_post(); ?>
    <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
      <header class="entry-header">
        <h1 class="entry-title"><?php the_title(); ?></h1>
        <div class="entry-meta">
          <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
          <span class="entry-cats"><?php the_category(', '); ?></span>
          <span class="entry-tags"><?php the_tags('#', ' #'); ?></span>
        </div>
      </header>
      <div class="entry-content">
        <?php the_content(); ?>
      </div>
    </article>
    <nav class="post-nav">
      <div class="post-nav__prev"><?php previous_post_link('%link', '← %title'); ?></div>
      <div class="post-nav__next"><?php next_post_link('%link', '%title →'); ?></div>
    </nav>
    <?php /* Комментарии отключены глобально через functions.php */ ?>
  <?php endwhile; endif; ?>
  </section>
  <aside class="layout__sidebar">
    <?php get_sidebar(); ?>
  </aside>
</div>
<?php get_footer(); ?>

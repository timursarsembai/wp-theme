<article id="post-<?php the_ID(); ?>" <?php post_class('card card--excerpt'); ?>>
  <?php if (has_post_thumbnail()): ?>
    <a class="card-thumb" href="<?php the_permalink(); ?>"><?php the_post_thumbnail('medium'); ?></a>
  <?php endif; ?>
  <div class="card-body">
    <header class="entry-header">
      <h2 class="entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
      <div class="entry-meta">
        <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
        <span class="entry-cats"><?php the_category(', '); ?></span>
      </div>
    </header>
    <div class="entry-summary">
      <?php the_excerpt(); ?>
    </div>
  </div>
</article>

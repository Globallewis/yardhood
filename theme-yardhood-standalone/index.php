<?php
/**
 * Fallback template: pages, posts, BuddyBoss community screens (members,
 * groups, feed, messages) and search all render through here.
 */
get_header();
?>
<div id="primary" class="content-area">
	<main id="main" class="site-main">
		<?php if ( have_posts() ) : ?>
			<?php if ( is_search() ) : ?>
				<header class="page-header yh-container"><h1 class="entry-title">Results for &ldquo;<?php echo esc_html( get_search_query() ); ?>&rdquo;</h1></header>
			<?php elseif ( is_archive() && ! yh_is_community() ) : ?>
				<header class="page-header yh-container"><h1 class="entry-title"><?php the_archive_title(); ?></h1></header>
			<?php endif; ?>
			<?php while ( have_posts() ) : the_post(); ?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'yh-entry' ); ?>>
					<?php if ( is_singular() ) : ?>
						<?php if ( ! yh_is_community() ) : ?>
							<header class="entry-header"><h1 class="entry-title"><?php the_title(); ?></h1></header>
						<?php endif; ?>
						<div class="entry-content"><?php the_content(); ?></div>
						<?php if ( comments_open() || get_comments_number() ) { comments_template(); } ?>
					<?php else : ?>
						<h2 class="entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<div class="entry-summary"><?php the_excerpt(); ?></div>
					<?php endif; ?>
				</article>
			<?php endwhile; ?>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<section class="yh-container yh-section"><h1 class="entry-title">Nothing here yet</h1><p>Try the <a href="<?php echo esc_url( home_url( '/' ) ); ?>">cover</a> or search above.</p></section>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer();

<?php
/**
 * The only template: the loop with post_class() and the_content(), like a
 * classic theme from before block themes, the comments of a single post and
 * a widget area. Titles are not links, so the content holds the only links
 * of a post.
 *
 * @package Githuber\Tests
 */

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<main id="main">
<?php
while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
		<h1 class="entry-title"><?php the_title(); ?></h1>
		<div class="entry-content">
			<?php the_content(); ?>
		</div>
		<?php if ( is_singular() ) : ?>
			<ol class="comment-list">
				<?php wp_list_comments( array(), get_comments( array( 'post_id' => get_the_ID() ) ) ); ?>
			</ol>
		<?php endif; ?>
	</article>
	<?php
endwhile;
?>
</main>
<aside id="sidebar">
	<?php dynamic_sidebar( 'githuber-sidebar' ); ?>
</aside>
<?php wp_footer(); ?>
</body>
</html>

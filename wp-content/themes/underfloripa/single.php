<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

get_header(); ?>

<div class="site-container content">

	<!-- Main post content -->
	<main>

		<?php
		if (have_posts()) :
			while (have_posts()) : the_post(); ?>

				<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>

					<!-- Title -->
					<header class="entry-header">
						<?php if (function_exists('rank_math_the_breadcrumbs')) : ?>
							<nav class="breadcrumbs">
								<?php rank_math_the_breadcrumbs(); ?>
							</nav>
						<?php endif; ?>

						<div class="lazy-google-ad responsive-ad"
							data-ad-client="ca-pub-2855642712528671"
							data-ad-slot="8848643347">
							<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2855642712528671"
								crossorigin="anonymous"></script>
							<ins class="adsbygoogle"
								style="display:block;"
								data-ad-client="ca-pub-2855642712528671"
								data-ad-slot="8848643347"
								data-ad-format="auto"
								data-full-width-responsive="true"></ins>
							<script>
								(adsbygoogle = window.adsbygoogle || []).push({});
							</script>
						</div>

						<h1 class="entry-title">
							<?php
							// Album reviews: "Artist – Album (Year)" in house style
							// (artist in bold, album in italics).
							echo uf_is_album_review()
								? uf_get_album_review_title_html()
								: esc_html(get_the_title());
							?>
						</h1>
						<div class="entry-meta">
							<span class="entry-author">
								<?php the_author_posts_link(); ?>
							</span>
							<span class="entry-date">
								Publicado em <?php echo get_the_time('j \d\e F \d\e Y \à\s H\hi'); ?>
							</span>
							<?php
							// Show the update only when it came on a later day: same-day
							// edits (typos, a new photo) would repeat the publish date.
							if (get_the_modified_time('Ymd') > get_the_time('Ymd')) : ?>
								<span class="entry-updated">
									Última atualização em <?php echo get_the_modified_time('j \d\e F \d\e Y \à\s H\hi'); ?>
								</span>
							<?php endif; ?>
						</div>
					</header>

					<?php if (has_post_thumbnail()) : ?>
						<?php
						// Album reviews are the posts with the album review block.
						// Their featured image is the (square) album cover.
						$album       = uf_get_album_review_data();
						$is_resenha  = $album !== null || in_category('resenhas');
						$ratio_class = $is_resenha ? 'ratio-1-1' : 'ratio-16-9';

						$alt = get_the_title();

						if ($album && $album['album_name'] !== '' && $album['artist_name'] !== '') {
							$alt = sprintf(
								'Capa do álbum %s, de %s',
								$album['album_name'],
								$album['artist_name']
							);
						}

						$thumbnail_id = get_post_thumbnail_id();
						$caption      = wp_get_attachment_caption($thumbnail_id);
						?>

						<?php if ($is_resenha) : ?>

							<figure class="entry-thumbnail album-cover">
								<?php the_post_thumbnail('large', [
									'alt'           => $alt,
									'class'         => $ratio_class,
									'loading'       => 'eager',
									'fetchpriority' => 'high',
								]); ?>

								<figcaption class="image-credit">
									<?php
									echo $caption
										? esc_html($caption)
										: '(Reprodução)';
									?>
								</figcaption>
							</figure>

						<?php else : ?>

							<div class="entry-thumbnail">
								<?php the_post_thumbnail('large', [
									'alt'           => $alt,
									'class'         => $ratio_class,
									'loading'       => 'eager',
									'fetchpriority' => 'high',
								]); ?>
							</div>

							<p class="image-credit">
								<?php
								echo $caption
									? esc_html($caption)
									: '(Reprodução)';
								?>
							</p>

						<?php endif; ?>
					<?php endif; ?>

					<div class="entry-content">
						<?php the_content(); ?>
					</div>
					<?php get_template_part('template-parts/share-buttons'); ?>
					<?php get_template_part('template-parts/author-bio', 'box'); ?>
				</article>

				<div class="lazy-google-ad responsive-ad"
					data-ad-client="ca-pub-2855642712528671"
					data-ad-slot="1234567890">
					<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2855642712528671"
						crossorigin="anonymous"></script>
					<ins class="adsbygoogle"
						style="display:block; text-align:center;"
						data-ad-layout="in-article"
						data-ad-format="fluid"
						data-ad-client="ca-pub-2855642712528671"
						data-ad-slot="3442625715"></ins>
					<script>
						(adsbygoogle = window.adsbygoogle || []).push({});
					</script>
				</div>

				<?php echo uf_get_related_posts_block(get_post()); ?>

		<?php endwhile;
		endif; ?>

		<div class="lazy-google-ad responsive-ad"
			data-ad-client="ca-pub-2855642712528671"
			data-ad-slot="1234567890">
			<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2855642712528671"
				crossorigin="anonymous"></script>
			<ins class="adsbygoogle"
				style="display:block"
				data-ad-format="autorelaxed"
				data-ad-client="ca-pub-2855642712528671"
				data-ad-slot="2638856769"></ins>
			<script>
				(adsbygoogle = window.adsbygoogle || []).push({});
			</script>
		</div>

	</main>

	<aside class="sidebar">
		<?php dynamic_sidebar('primary-sidebar'); ?>
	</aside>

</div><!-- /.site-container -->

<?php get_footer();

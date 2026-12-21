<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

get_header();
?>

<div class="site-container event-single">

	<main>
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
		</header>

		<?php while (have_posts()) : the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<div class="featured-image">
					<?php if (has_post_thumbnail()) : ?>
						<?php the_post_thumbnail(
							'large',
							[
								'alt'           => get_the_title(),
								'loading'       => 'eager',
								'fetchpriority' => 'high',
							]
						); ?>
					<?php else : ?>
						<img src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/img/placeholder-poster.png'); ?>"
							alt="Concert Poster Placeholder" width="533" height="800" />
					<?php endif; ?>
				</div>

				<div class="event-content">
					<header class="entry-header">
						<h1 class="entry-title">
							<?php
							the_title();

							$venue = get_field('venue_post');
							if ($venue) {
								$venue_name = get_the_title($venue);
								echo ' - ' . esc_html($venue_name);

								$city_terms = get_the_terms($venue, 'venue_city');
								if (!is_wp_error($city_terms) && !empty($city_terms)) {
									$city = $city_terms[0];
									echo ', ' . esc_html($city->name);
								}
							}
							?>
						</h1>

						<?php
						if (function_exists('uf_render_past_event_notice')) {
							// Built and escaped by the events plugin.
							echo uf_render_past_event_notice(get_the_ID()); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						} elseif (get_post_status() === 'past_event') {
							echo '<p class="uf-past-event"><strong class="uf-past-event__title">Este show já aconteceu</strong></p>';
						}
						?>
					</header>

					<div class="entry-content">
						<?php
						$related_post = get_field('link');
						if ($related_post instanceof WP_Post) :
							setup_postdata($related_post);
						?>
							<section class="related-excerpt">
								<?php
								$content = get_the_content(null, false, $related_post);
								$h2 = 'Detalhes do Evento';

								$lines = preg_split('/\r\n|\r|\n/', $content);
								$second_line = isset($lines[1]) ? trim($lines[1]) : '';

								if (preg_match('/<h2[^>]*>(.*?)<\/h2>/is', $second_line, $matches)) {
									$h2 = wp_strip_all_tags($matches[1]);
								}
								?>

								<h2><?php echo esc_html($h2); ?></h2>
								<p><?php echo esc_html(get_the_excerpt($related_post)); ?></p>
								<a href="<?php echo esc_url(get_permalink($related_post)); ?>" class="button">Leia mais</a>
							</section>
						<?php
							wp_reset_postdata();
						endif;

						if (function_exists('underfloripa_render_event_details_block')) {
							underfloripa_render_event_details_block([get_the_ID()]);
						}
						?>
					</div>

				</div>
			</article>

			<?php
			// Phones: the ticket link stays at the bottom of the screen (CSS only).
			$ticket_url = function_exists('uf_get_event_ticket_url') ? uf_get_event_ticket_url(get_the_ID()) : '';
			if ($ticket_url) :
				$when = implode(' · ', array_filter([
					uf_format_event_date_short(get_post_meta(get_the_ID(), 'event_date', true)),
					uf_format_doors_time(get_post_meta(get_the_ID(), 'doors_time', true)),
				]));
			?>
				<div class="event-ticket-bar">
					<span class="event-ticket-bar__when"><?php echo esc_html($when); ?></span>
					<a class="button" href="<?php echo esc_url($ticket_url); ?>" target="_blank" rel="noopener">Ingressos</a>
				</div>
			<?php endif; ?>
		<?php endwhile; ?>

		<div class="lazy-google-ad responsive-ad"
			data-ad-client="ca-pub-2855642712528671"
			data-ad-slot="4725172745">
			<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2855642712528671"
				crossorigin="anonymous"></script>
			<ins class="adsbygoogle"
				style="display:block"
				data-ad-format="autorelaxed"
				data-ad-client="ca-pub-2855642712528671"
				data-ad-slot="4725172745"></ins>
			<script>
				(adsbygoogle = window.adsbygoogle || []).push({});
			</script>
		</div>

	</main>

	<!-- Sidebar -->
	<aside class="sidebar">
		<?php dynamic_sidebar('primary-sidebar'); ?>
	</aside>

</div>

<?php get_footer();

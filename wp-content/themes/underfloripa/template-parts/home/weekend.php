<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// This weekend's shows, in the agenda's rows: the first six, with a link to the
// weekend page (events plugin, /agenda/fim-de-semana/). Nothing is printed when
// the weekend has no shows left, so the home page never has an empty section.
if (! function_exists('uf_get_weekend_query_args')) {
	return;
}

$weekend = new WP_Query(array_merge(uf_get_weekend_query_args(), ['posts_per_page' => 6]));
if (! $weekend->have_posts()) {
	return;
}
?>

<section class="home-section weekend">
	<div class="title">
		<h2>Neste fim de semana</h2>
		<a href="<?php echo esc_url(uf_get_weekend_url()); ?>" class="section-link" aria-label="Ver todos os shows do fim de semana">Ver todos</a>
	</div>

	<div class="agenda-list">
		<?php foreach (uf_get_events_by_date($weekend) as $date => $day_events) :
			$date = (string) $date; ?>
			<div class="agenda-day">
				<h3 class="agenda-day__date">
					<time datetime="<?php echo esc_attr(substr($date, 0, 4) . '-' . substr($date, 4, 2) . '-' . substr($date, 6, 2)); ?>"><?php echo esc_html(uf_format_event_date_short($date)); ?></time>
				</h3>
				<div class="agenda-day__events">
					<?php
					foreach ($day_events as $post) :
						setup_postdata($post);
						get_template_part('template-parts/content', 'event');
					endforeach;
					?>
				</div>
			</div>
		<?php endforeach;
		wp_reset_postdata(); ?>
	</div>
</section>

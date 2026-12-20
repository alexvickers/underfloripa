<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Uses the shared helpers; load them here too so this file never runs without them.
require_once __DIR__ . '/helpers.php';

class UF_Upcoming_Events_Widget extends WP_Widget
{
	public function __construct()
	{
		parent::__construct(
			'uf_upcoming_events_widget',
			'Underfloripa: Upcoming Events',
			['description' => 'Shows a list of the next 5 upcoming events.']
		);
	}

	public function widget($args, $instance)
	{
		echo $args['before_widget'];

		if (!empty($instance['title'])) {
			echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
		}

		$cities_with_upcoming_events = get_transient('uf_cities_with_upcoming_events');

		if ($cities_with_upcoming_events === false) {
			$event_query = new WP_Query(uf_get_upcoming_events_query_args([
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			]));

			$cities_with_upcoming_events = [];
			foreach ($event_query->posts as $event_id) {
				$venue = get_field('venue_post', $event_id);
				if (!$venue) {
					continue;
				}
				$terms = get_the_terms($venue, 'venue_city');
				if (!is_wp_error($terms) && !empty($terms)) {
					foreach ($terms as $term) {
						$cities_with_upcoming_events[$term->slug] = $term->name;
					}
				}
			}

			set_transient('uf_cities_with_upcoming_events', $cities_with_upcoming_events, 15 * MINUTE_IN_SECONDS);
		}

		echo '<select id="uf-event-city-filter" class="uf-event-filter">';
		echo '<option value="">Todas as cidades</option>';
		foreach ($cities_with_upcoming_events as $slug => $name) {
			echo '<option value="' . esc_attr($slug) . '">' . esc_html($name) . '</option>';
		}
		echo '</select>';

		// Always print the list, even empty, so the city filter has a target.
		echo '<ul class="uf-widget-events">';
		foreach (uf_get_widget_event_ids() as $event_id) {
			echo uf_render_widget_event_item($event_id); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the renderer.
		}
		echo '</ul>';

		$agenda_link = get_site_url() . '/agenda';
		echo '<a href="' . esc_url($agenda_link) . '" class="button view-more-events"><span>Ver mais eventos</span></a>';

		echo $args['after_widget'];
	}

	public function form($instance)
	{
		$title = !empty($instance['title']) ? $instance['title'] : 'Próximos Eventos';
?>
		<p>
			<label for="<?php echo esc_attr($this->get_field_id('title')); ?>">Título:</label>
			<input class="widefat"
				id="<?php echo esc_attr($this->get_field_id('title')); ?>"
				name="<?php echo esc_attr($this->get_field_name('title')); ?>"
				type="text"
				value="<?php echo esc_attr($title); ?>">
		</p>
<?php }

	public function update($new_instance, $old_instance)
	{
		$instance = [];
		$instance['title'] = sanitize_text_field($new_instance['title']);
		return $instance;
	}
}

function uf_register_events_widget()
{
	register_widget('UF_Upcoming_Events_Widget');
}
add_action('widgets_init', 'uf_register_events_widget');

function uf_clear_upcoming_event_cache($post_id)
{
	if (get_post_type($post_id) === 'event') {
		delete_transient('uf_cities_with_upcoming_events');
		delete_transient('uf_widget_event_ids_' . current_time('Ymd'));
	}
}
add_action('save_post', 'uf_clear_upcoming_event_cache');
add_action('deleted_post', 'uf_clear_upcoming_event_cache');

function uf_order_events_in_admin($query)
{
	if (is_admin() && $query->is_main_query() && $query->get('post_type') === 'event') {
		$query->set('meta_key', 'event_date');
		$query->set('orderby', 'meta_value');
		$query->set('order', 'ASC');
		$query->set('meta_type', 'DATE');
	}
}
add_action('pre_get_posts', 'uf_order_events_in_admin');

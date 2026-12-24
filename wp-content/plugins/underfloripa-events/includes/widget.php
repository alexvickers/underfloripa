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
			__('UF: Próximos eventos', 'underfloripa-events'),
			['description' => __('Mostra os próximos 5 eventos, com filtro por cidade.', 'underfloripa-events')]
		);
	}

	public function widget($args, $instance)
	{
		// The city filter script loads only on pages that show this widget.
		wp_enqueue_script('uf-events-script');

		echo $args['before_widget'];

		if (!empty($instance['title'])) {
			echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
		}

		$cities_with_upcoming_events = uf_get_cities_with_upcoming_events();

		$city_coordinates = uf_get_city_coordinates();

		echo '<div class="uf-event-filter-row">';
		echo '<select id="uf-event-city-filter" class="uf-event-filter" aria-label="Filtrar eventos por cidade">';
		echo '<option value="">Todas as cidades</option>';
		foreach ($cities_with_upcoming_events as $slug => $name) {
			// Coordinates let "Perto de mim" find the nearest city in the browser.
			$coords = '';
			if (isset($city_coordinates[$slug])) {
				$coords = ' data-lat="' . esc_attr($city_coordinates[$slug][0]) . '" data-lng="' . esc_attr($city_coordinates[$slug][1]) . '"';
			}
			echo '<option value="' . esc_attr($slug) . '"' . $coords . '>' . esc_html($name) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $coords is escaped above.
		}
		echo '</select>';

		// Hidden until the script knows the browser can share its location.
		// Nothing asks for the location until the visitor presses the button.
		echo '<button type="button" class="uf-event-near-me" hidden>Perto de mim</button>';
		echo '</div>';
		echo '<p class="uf-event-near-me-status" role="status" aria-live="polite"></p>';

		// Always print the list, even empty, so the city filter has a target.
		echo '<ul class="uf-widget-events">';
		foreach (uf_get_widget_event_ids() as $event_id) {
			echo uf_render_widget_event_item($event_id); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the renderer.
		}
		echo '</ul>';

		// The widget script adds the picked city to this link (?cidade=slug).
		echo '<a href="' . esc_url(uf_get_agenda_url()) . '" class="button view-more-events"><span>Ver mais eventos</span></a>';

		echo $args['after_widget'];
	}

	public function form($instance)
	{
		$title = !empty($instance['title']) ? $instance['title'] : 'Próximos Eventos';
?>
		<p>
			<label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php esc_html_e('Título:', 'underfloripa-events'); ?></label>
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
	// Venues too: a renamed venue or one moved to another city changes the lists.
	if (in_array(get_post_type($post_id), ['event', 'venue'], true)) {
		delete_transient('uf_cities_with_upcoming_events');
		delete_transient('uf_venues_with_upcoming_events');
		delete_transient('uf_widget_event_ids_' . current_time('Ymd'));
	}
}
add_action('save_post', 'uf_clear_upcoming_event_cache');
add_action('deleted_post', 'uf_clear_upcoming_event_cache');

function uf_order_events_in_admin($query)
{
	// Event date is the default order; a click on a column header overrides it.
	if (is_admin() && $query->is_main_query() && $query->get('post_type') === 'event' && !$query->get('orderby')) {
		// Not 'meta_key' => 'event_date': that drops every event without a date
		// (for example drafts made by Duplicate Post) from the list. The NOT EXISTS
		// clause keeps them; they sort first.
		$query->set('meta_query', [
			'relation'      => 'OR',
			'uf_event_date' => [
				'key'     => 'event_date',
				'compare' => 'EXISTS',
				'type'    => 'DATE',
			],
			'uf_no_event_date' => [
				'key'     => 'event_date',
				'compare' => 'NOT EXISTS',
			],
		]);
		$query->set('orderby', ['uf_event_date' => 'ASC']);
	}
}
add_action('pre_get_posts', 'uf_order_events_in_admin');

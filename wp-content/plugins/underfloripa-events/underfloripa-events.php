<?php

/**
 * Plugin Name: Under Floripa Events
 * Description: Gerencia e mostra os próximos shows e eventos no Under Floripa.
 * Version: 1.14.4
 * Author: Alexandre Aimbiré
 * Text Domain: underfloripa-events
 * Domain Path: /languages
 */

if (! defined('ABSPATH')) {
	exit;
}

// Admin texts in Portuguese and English
require_once plugin_dir_path(__FILE__) . 'includes/i18n.php';

// ACF Config
add_filter('acf/settings/load_json', 'uf_acf_json_load_point');
function uf_acf_json_load_point($paths) {
	$paths[] = plugin_dir_path(__FILE__) . 'acf-json';
	return $paths;
}
add_filter('acf/settings/remove_wp_meta_box', '__return_true');

// CPTs
class UF_Event_Plugin {
	public static function init() {
		add_action('init', [__CLASS__, 'register_post_types']);
		add_action('init', [__CLASS__, 'register_taxonomies']);
		add_action('save_post', [__CLASS__, 'enforce_single_city'], 20);
		add_action('admin_menu', [__CLASS__, 'remove_city_metabox']);
		add_action('admin_menu', [__CLASS__, 'add_taxonomy_submenu']);
	}

	public static function register_post_types() {
		// Event CPT
		register_post_type('event', [
			'labels' => [
				'name' => __('Eventos', 'underfloripa-events'),
				'singular_name' => __('Evento', 'underfloripa-events'),
				'add_new' => __('Adicionar evento', 'underfloripa-events'),
				'add_new_item' => __('Adicionar evento', 'underfloripa-events'),
				'edit_item' => __('Editar evento', 'underfloripa-events'),
				'search_items' => __('Buscar eventos', 'underfloripa-events'),
				'not_found' => __('Nenhum evento encontrado.', 'underfloripa-events'),
			],
			'public' => true,
			'has_archive' => true,
			'rewrite' => ['slug' => 'agenda'],
			'menu_icon' => 'dashicons-calendar-alt',
			'supports' => ['title', 'custom-fields', 'thumbnail'],
			'show_in_rest' => true,
		]);

		// Venue CPT
		register_post_type('venue', [
			'labels' => [
				'name' => __('Locais', 'underfloripa-events'),
				'singular_name' => __('Local', 'underfloripa-events'),
				'add_new' => __('Adicionar local', 'underfloripa-events'),
				'add_new_item' => __('Adicionar local', 'underfloripa-events'),
				'edit_item' => __('Editar local', 'underfloripa-events'),
				'search_items' => __('Buscar locais', 'underfloripa-events'),
				'not_found' => __('Nenhum local encontrado.', 'underfloripa-events'),
			],
			'public' => false,
			'show_ui' => true,
			'show_in_menu' => 'edit.php?post_type=event',
			'supports' => ['title'],
			'show_in_rest' => true,
		]);
	}

	public static function register_taxonomies() {
		// City Taxonomy for Venue
		register_taxonomy('venue_city', 'venue', [
			'labels' => [
				'name' => __('Cidades', 'underfloripa-events'),
				'singular_name' => __('Cidade', 'underfloripa-events'),
				'menu_name' => __('Cidades', 'underfloripa-events'),
			],
			'public' => true,
			'show_ui' => true,
			'show_admin_column' => true,
			'show_in_rest' => true,
			'show_in_menu' => 'edit.php?post_type=event',
		]);
	}

	public static function enforce_single_city($post_id) {
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
		if (get_post_type($post_id) !== 'venue') return;

		$terms = wp_get_post_terms($post_id, 'venue_city', ['fields' => 'ids']);
		if (count($terms) > 1) {
			wp_set_post_terms($post_id, [$terms[0]], 'venue_city', false);
		}
	}

	public static function remove_city_metabox() {
		remove_meta_box('tagsdiv-venue_city', 'venue', 'side');
	}

	public static function add_taxonomy_submenu() {
		add_submenu_page(
			'edit.php?post_type=event',
			__('Cidades', 'underfloripa-events'),
			__('Cidades', 'underfloripa-events'),
			'manage_categories',
			'edit-tags.php?taxonomy=venue_city&post_type=venue'
		);
	}
}

UF_Event_Plugin::init();

// Admin UI Edits
add_action('pre_get_posts', 'uf_order_venues_alphabetically_admin');
function uf_order_venues_alphabetically_admin($query) {
	if (!is_admin() || !$query->is_main_query()) {
		return;
	}

	$screen = get_current_screen();
	if ($screen && $screen->post_type === 'venue') {
		$query->set('orderby', 'title');
		$query->set('order', 'ASC');
	}
}

add_action('pre_get_posts', 'uf_exclude_past_events_from_admin_list');
function uf_exclude_past_events_from_admin_list($query) {
	if (!is_admin() || !$query->is_main_query()) {
		return;
	}

	$screen = get_current_screen();
	if ($screen && $screen->base === 'edit' && $screen->post_type === 'event') {
		// Default "All" view: hide past events but keep every other status.
		// Status filters (including past events) are left untouched.
		if (!isset($_GET['post_status'])) {
			$query->set('post_status', ['publish', 'future', 'draft', 'pending', 'private']);
		}
	}
}

// Past Event Archives
add_action('init', 'uf_register_past_event_status');
function uf_register_past_event_status() {
	register_post_status('past_event', [
		'label'                     => __('Evento passado', 'underfloripa-events'),
		'public'                    => true,
		'exclude_from_search'       => false,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		'label_count'               => _n_noop('Evento passado <span class="count">(%s)</span>', 'Eventos passados <span class="count">(%s)</span>', 'underfloripa-events'),
	]);
}

add_action('admin_footer-post.php', 'uf_add_custom_status_to_dropdown');
add_action('admin_footer-post-new.php', 'uf_add_custom_status_to_dropdown');
function uf_add_custom_status_to_dropdown() {
	global $post;
	if (!$post || $post->post_type !== 'event') return;

	$selected = $post->post_status === 'past_event' ? 'selected="selected"' : '';
	$label    = esc_js(__('Evento passado', 'underfloripa-events'));
	echo "<script>
        jQuery(document).ready(function($) {
            $('select#post_status').append('<option value=\"past_event\" $selected>$label</option>');
        });
    </script>";
}

add_action('admin_head', 'uf_style_past_events_in_admin');
function uf_style_past_events_in_admin() {
	echo '<style>.status-past_event { opacity: 0.5; }</style>';
}

// Archive Events Cron
register_deactivation_hook(__FILE__, 'uf_unschedule_archive_cron');
function uf_unschedule_archive_cron() {
	wp_clear_scheduled_hook('uf_archive_past_events_daily');
}

add_action('wp', function () {
	if (!wp_next_scheduled('uf_archive_past_events_daily')) {
		wp_schedule_event(time(), 'daily', 'uf_archive_past_events_daily');
	}
});

add_action('uf_archive_past_events_daily', function () {
	$today = current_time('Y-m-d');

	$past_events = get_posts([
		'post_type' => 'event',
		'posts_per_page' => -1,
		'post_status' => 'publish',
		'meta_query' => [[
			'key' => 'event_date',
			'value' => $today,
			'compare' => '<',
			'type' => 'DATE'
		]]
	]);

	foreach ($past_events as $event) {
		wp_update_post([
			'ID' => $event->ID,
			'post_status' => 'past_event'
		]);
	}
});

add_action('pre_get_posts', function ($query) {
	if (
		$query->is_main_query() &&
		$query->is_singular('event') &&
		!is_admin()
	) {
		$query->set('post_status', ['publish', 'past_event']);
	}
});

// Label past events in the admin list ("— Evento passado"). On the front end the
// theme shows uf_render_past_event_notice() instead of changing the title, so
// SEO titles, breadcrumbs and share cards keep the plain event name.
add_filter('display_post_states', 'uf_past_event_post_state', 10, 2);
function uf_past_event_post_state($states, $post) {
	if ($post->post_type === 'event' && $post->post_status === 'past_event') {
		$states['past_event'] = __('Evento passado', 'underfloripa-events');
	}
	return $states;
}

// Past events keep their pages in search results, but no longer offer tickets:
// drop "offers" from any Event in Rank Math's structured data.
add_filter('rank_math/json_ld', 'uf_remove_past_event_offers', 99, 2);
function uf_remove_past_event_offers($data, $jsonld = null) {
	if (!is_array($data) || !is_singular('event') || !uf_is_past_event(get_queried_object_id())) {
		return $data;
	}

	foreach ($data as $key => $entity) {
		if (!is_array($entity) || !isset($entity['offers'])) {
			continue;
		}
		$types = isset($entity['@type']) ? (array) $entity['@type'] : [];
		if (array_filter($types, function ($type) {
			return is_string($type) && substr($type, -5) === 'Event';
		})) {
			unset($data[$key]['offers']);
		}
	}

	return $data;
}

add_action('pre_get_posts', function ($query) {
	if (
		$query->is_main_query() &&
		!is_admin() &&
		$query->is_post_type_archive('event')
	) {
		$query->set('post_status', ['publish']);
	}
});

// Event Details Gutenberg Block
add_action('acf/init', 'uf_register_event_details_block');
function uf_register_event_details_block() {
	if (function_exists('acf_register_block_type')) {
		acf_register_block_type([
			'name'              => 'event-details',
			'title'             => __('Detalhes do evento', 'underfloripa-events'),
			'description'       => __('Serviço de um ou mais eventos: data, local, horário e ingressos.', 'underfloripa-events'),
			'render_template'   => plugin_dir_path(__FILE__) . 'blocks/event-details/event-details.php',
			'category'          => 'widgets',
			'icon'              => 'calendar-alt',
			'keywords'          => ['evento', 'serviço', 'show', 'event', 'concert'],
			'mode'              => 'edit',
			'supports'        	=> [
				'align'            => true,
				'customClassName' => true
			],
		]);
	}
}

// Register the widget's city filter script; the widget enqueues it when shown.
function uf_enqueue_event_assets() {
	if (!is_admin()) {
		wp_register_script(
			'uf-events-script',
			plugins_url('js/underfloripa-events.js', __FILE__),
			[],
			// File time, so the host's year-long cache never serves an old copy.
			filemtime(__DIR__ . '/js/underfloripa-events.js'),
			// Deferred: the browser draws the page and gets its main image first.
			['strategy' => 'defer', 'in_footer' => true]
		);

		wp_localize_script('uf-events-script', 'ufEvents', [
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce'   => wp_create_nonce('uf_events_filter_nonce')
		]);
	}
}
add_action('wp_enqueue_scripts', 'uf_enqueue_event_assets');

// Shared helpers
require_once plugin_dir_path(__FILE__) . 'includes/helpers.php';

// Widget Include
require_once plugin_dir_path(__FILE__) . 'includes/widget.php';

// AJAX Handlers
require_once plugin_dir_path(__FILE__) . 'includes/ajax-handlers.php';

// Agenda page: city filter, titles and canonical URLs
require_once plugin_dir_path(__FILE__) . 'includes/agenda.php';

// Event URLs with the city for newly published events
require_once plugin_dir_path(__FILE__) . 'includes/event-slug.php';

// Event structured data, meta descriptions and the "Agenda" breadcrumb
require_once plugin_dir_path(__FILE__) . 'includes/seo.php';

// "Salvar na agenda": Google Calendar link and .ics file
require_once plugin_dir_path(__FILE__) . 'includes/calendar.php';

// Event import from ticket links (admin only)
if (is_admin()) {
	require_once plugin_dir_path(__FILE__) . 'includes/importer.php';
}

// Event Details Single Page Block
function underfloripa_render_event_details_block($event_ids = []) {
	if (empty($event_ids)) {
		echo '<!-- No event passed to render -->';
		return;
	}

	set_query_var('selected_event_ids', $event_ids);

	include plugin_dir_path(__FILE__) . 'blocks/event-details/event-details.php';
}

// Event Single Custom Title
add_filter('rank_math/frontend/title', function ($title) {
	if (is_singular('event') && function_exists('get_field')) {
		$event_title = get_the_title();

		$venue = get_field('venue_post');
		if (is_numeric($venue)) {
			$venue = get_post($venue);
		}

		if ($venue instanceof WP_Post) {
			$venue_title = get_the_title($venue->ID);

			$venue_city_terms = get_the_terms($venue->ID, 'venue_city');
			$venue_city = '';

			if (!is_wp_error($venue_city_terms) && !empty($venue_city_terms)) {
				$venue_city = $venue_city_terms[0]->name;
			}

			// "Show - Venue, City", or "Show - Venue" when the venue has no city.
			$place = implode(', ', array_filter([$venue_title, $venue_city]));
			$custom_title = "$event_title - $place | Under Floripa";

			return $custom_title;
		}
	}

	return $title;
});

<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Load PHP files from /inc
foreach (glob(get_stylesheet_directory() . '/inc/*.php') as $file) {
	require_once $file;
}

// Theme setup
function underfloripa_setup() {
	add_theme_support('post-thumbnails');
	add_theme_support('html5', ['search-form', 'gallery', 'caption']);
	add_theme_support('title-tag');

	register_nav_menus([
		'main_menu'   => __('Menu principal', 'underfloripa'),
		'footer_menu' => __('Menu do rodapé', 'underfloripa'),
	]);
}
add_action('after_setup_theme', 'underfloripa_setup');

// Add category slug(s) to the body class on single posts.
function my_add_category_slug_to_body_class( $classes ) {
    if ( is_single() ) {
        $categories = get_the_category();
        if ( ! empty( $categories ) ) {
            foreach ( $categories as $category ) {
                $classes[] = 'category-' . sanitize_html_class( $category->slug );
            }
        }
    }

    return $classes;
}
add_filter( 'body_class', 'my_add_category_slug_to_body_class' );

// Archive titles show the name alone ("Cinema", not "Categoria: Cinema").
function uf_archive_title_prefix( $prefix ) {
	return '';
}
add_filter( 'get_the_archive_title_prefix', 'uf_archive_title_prefix' );

// Mark album reviews on the article, so news posts can style their linha fina
// (the opening h2) without touching reviews.
function uf_album_review_post_class( $classes ) {
	if ( is_single() && in_the_loop() && ( in_category( 'resenhas' ) || ( function_exists( 'uf_is_album_review' ) && uf_is_album_review() ) ) ) {
		$classes[] = 'is-album-review';
	}

	return $classes;
}
add_filter( 'post_class', 'uf_album_review_post_class' );

// Enqueue styles and scripts
function underfloripa_assets() {
	// Printed inside the page by inc/inline-styles.php. Don't load it in the
	// background (media="print" until ready): the page then jumps into place.
	wp_enqueue_style(
		'underfloripa-main',
		get_template_directory_uri() . '/css/main.css',
		[],
		filemtime(get_template_directory() . '/css/main.css')
	);

	wp_enqueue_script(
		'underfloripa-theme',
		get_stylesheet_directory_uri() . '/assets/js/header.js',
		[],
		filemtime(get_template_directory() . '/assets/js/header.js'),
		// Deferred: the browser draws the page and gets its main image first.
		['strategy' => 'defer', 'in_footer' => true]
	);

	wp_enqueue_script(
		'lazy-ads',
		get_stylesheet_directory_uri() . '/assets/js/lazy-ads.js',
		[],
		filemtime(get_template_directory() . '/assets/js/lazy-ads.js'),
		['strategy' => 'defer', 'in_footer' => true]
	);
}
add_action('wp_enqueue_scripts', 'underfloripa_assets');

function underfloripa_optimize_jquery() {
	if (is_admin()) return;

	wp_deregister_script('jquery');
	wp_register_script('jquery', includes_url('/js/jquery/jquery.min.js'), [], null, true);
	wp_enqueue_script('jquery');

	add_filter('script_loader_tag', function ($tag, $handle, $src) {
		if ($handle === 'jquery') {
			return '<script src="' . esc_url($src) . '" defer></script>';
		}
		return $tag;
	}, 10, 3);
}
add_action('wp_enqueue_scripts', 'underfloripa_optimize_jquery');

function underfloripa_remove_jquery_migrate($scripts) {
	if (! is_admin() && isset($scripts->registered['jquery'])) {
		$jquery_dep = &$scripts->registered['jquery'];

		if ($jquery_dep->deps) {
			$jquery_dep->deps = array_diff($jquery_dep->deps, array('jquery-migrate'));
		}
	}
}
add_action('wp_default_scripts', 'underfloripa_remove_jquery_migrate');

add_filter('wp_get_attachment_image_attributes', function ($attr, $attachment) {
    if (!is_admin() && isset($attr['class']) && strpos($attr['class'], 'lcp') !== false) {
        $attr['loading'] = 'eager';
        $attr['fetchpriority'] = 'high';
    }
    return $attr;
}, 10, 2);

// Custom Footer Scripts (via ACF option)
function my_custom_footer_scripts() {
	if (function_exists('get_field')) {
		$scripts = get_field('site_footer_scripts', 'option');
		if ($scripts) {
			echo $scripts;
		}
	}
}
add_action('wp_footer', 'my_custom_footer_scripts', 100);

// Added sidebar
function underfloripa_register_sidebars() {
	register_sidebar([
		'name'          => __('Barra lateral principal', 'underfloripa'),
		'id'            => 'primary-sidebar',
		'description'   => __('Barra lateral à direita do conteúdo.', 'underfloripa'),
		'before_widget' => '<div class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4 class="widget-title">',
		'after_title'   => '</h4>',
	]);
}
add_action('widgets_init', 'underfloripa_register_sidebars');

// AJAX: Load More Posts / CPTs
function uf_ajax_load_more_posts()
{
	$paged        = isset($_GET['page']) ? intval($_GET['page']) : 1;
	$post_type    = isset($_GET['post_type']) ? sanitize_key($_GET['post_type']) : 'post';
	$is_noticias  = isset($_GET['is_noticias']) ? intval($_GET['is_noticias']) : 0;

	// The agenda shows every event at once. Pages cached before that change may
	// still ask for more.
	if ($post_type === 'event') {
		echo 'no-more-posts';
		wp_die();
	}

	$args = [
		'post_type'      => $post_type,
		'post_status'    => 'publish',
		'paged'          => $paged,
		'posts_per_page' => 11,
	];

	// Notícias: same query as the page itself (inc/noticias.php), which leaves
	// out reviews, coverage and columns, sub-categories included.
	if ($is_noticias && function_exists('uf_get_noticias_query_args')) {
		$args = uf_get_noticias_query_args($paged);
	}

	// Other archives: the same category, tag, genre, author or date as the page
	// (inc/listings.php).
	$layout = 'news';
	if (! $is_noticias) {
		$listing = uf_get_listing_request_args(wp_unslash($_GET));
		$args    = array_merge($args, $listing['args']);
		$layout  = uf_get_listing_layout($listing['term']);
	}

	$query = new WP_Query($args);

	if ($query->have_posts()) {
		while ($query->have_posts()) {
			$query->the_post();

			get_template_part('template-parts/content', uf_get_listing_template($layout));
		}
	} else {
		echo 'no-more-posts';
	}

	wp_reset_postdata();
	wp_die();
}
add_action('wp_ajax_load_more_posts', 'uf_ajax_load_more_posts');
add_action('wp_ajax_nopriv_load_more_posts', 'uf_ajax_load_more_posts');

// AJAX: Load More Search Results (Relevanssi)
function my_ajax_load_more_search()
{
	if (! isset($_GET['nonce']) || ! wp_verify_nonce($_GET['nonce'], 'load_more_nonce')) {
		wp_send_json_error('Invalid nonce');
		wp_die();
	}

	$paged        = isset($_GET['page']) ? intval($_GET['page']) : 1;
	$search_query = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';

	// The statuses are listed because admin-ajax.php counts as the admin, where
	// WordPress would add drafts and scheduled posts to the results.
	$args = [
		'post_type'   => uf_search_post_types(),
		'post_status' => ['publish', 'past_event'],
		'paged'       => $paged,
		's'           => $search_query,
	];

	$query = new WP_Query($args);

	if ($query->have_posts()) {
		while ($query->have_posts()) {
			$query->the_post();
			get_template_part('template-parts/content', uf_search_result_template(), ['highlight' => true]);
		}
	} else {
		echo 'no-more-posts';
	}

	wp_reset_postdata();
	wp_die();
}

/**
 * What the site's search looks for.
 *
 * @return string[] Post types.
 */
function uf_search_post_types()
{
	return ['post', 'event'];
}

// The search page searches the same types as its "load more", so no result is
// repeated or skipped between the two.
add_action('pre_get_posts', function ($query) {
	if (! is_admin() && $query->is_main_query() && $query->is_search()) {
		$query->set('post_type', uf_search_post_types());
	}
});

/**
 * Row for the current post in search results, for the search page and its
 * "load more": events get the event row, album reviews the review card (a row
 * inside a list), everything else the compact Notícias item.
 *
 * @return string Template slug suffix for get_template_part('template-parts/content', ...).
 */
function uf_search_result_template()
{
	if (get_post_type() === 'event') {
		return 'event-card';
	}
	return has_category('resenhas') ? 'resenha' : 'news-item';
}
add_action('wp_ajax_load_more_search', 'my_ajax_load_more_search');
add_action('wp_ajax_nopriv_load_more_search', 'my_ajax_load_more_search');

// AJAX Script Localizer
function uf_enqueue_load_more_script()
{
	// The agenda lists every event on one page, and Colunas the latest texts of
	// each column.
	if (is_post_type_archive('event') || (is_category('colunas') && ! is_paged())) {
		return;
	}

	if (
		is_archive() ||
		is_search() ||
		is_tag() ||
		is_category() ||
		is_author() ||
		is_post_type_archive() ||
		is_page_template('page-noticias.php')
	) {
		wp_enqueue_script(
			'load-more',
			get_stylesheet_directory_uri() . '/assets/js/load-more.js',
			['jquery'],
			filemtime(get_stylesheet_directory() . '/assets/js/load-more.js'),
			true
		);

		// Determine current post type
		$post_type = 'post';
		if (is_archive() && get_post_type()) {
			$post_type = get_post_type();
		}

		wp_localize_script('load-more', 'my_ajax_obj', array_merge(uf_get_listing_request_data(), [
			'ajax_url'     => admin_url('admin-ajax.php'),
			'nonce'        => wp_create_nonce('load_more_nonce'),
			'category_id'  => is_page_template('page-noticias.php') ? 0 : (is_category() ? get_queried_object_id() : 0),
			'search_query' => is_search() ? get_search_query(false) : '',
			'author_id'    => is_author() ? get_queried_object_id() : 0,
			'post_type'    => $post_type,
			'is_noticias'  => is_page_template('page-noticias.php') ? 1 : 0,
		]));
	}
}
add_action('wp_enqueue_scripts', 'uf_enqueue_load_more_script');

class Underfloripa_Walker_Nav_Menu extends Walker_Nav_Menu {
	public function start_el(&$output, $item, $depth = 0, $args = [], $id = 0)
	{
		$classes = empty($item->classes) ? [] : (array) $item->classes;
		$class_names = join(' ', array_filter($classes));
		$class_names = $class_names ? ' class="' . esc_attr($class_names) . '"' : '';

		$output .= '<li' . $class_names . '>';

		$attributes  = !empty($item->attr_title) ? ' title="' . esc_attr($item->attr_title) . '"' : '';
		$attributes .= !empty($item->target)     ? ' target="' . esc_attr($item->target) . '"'     : '';
		$attributes .= !empty($item->xfn)        ? ' rel="' . esc_attr($item->xfn) . '"'           : '';
		$attributes .= !empty($item->url)        ? ' href="' . esc_url($item->url) . '"'           : '';

		$title = apply_filters('the_title', $item->title, $item->ID);

		$output .= '<a' . $attributes . '>';
		$output .= esc_html($title);

		if (in_array('menu-item-has-children', $classes)) {
			$output .= '<svg class="menu-chevron" width="12" height="8" viewBox="0 0 12 8" fill="none" xmlns="http://www.w3.org/2000/svg">
				<path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
			</svg>';
		}

		$output .= '</a>';

		// On small screens the parent link still opens its page, so a separate
		// button opens the sub-menu (styles hide it on desktop, where hover works).
		if (in_array('menu-item-has-children', $classes)) {
			$output .= '<button type="button" class="submenu-toggle" aria-expanded="false" aria-label="' . esc_attr(sprintf('Abrir submenu de %s', wp_strip_all_tags($title))) . '">';
			$output .= '<svg width="12" height="8" viewBox="0 0 12 8" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
			$output .= '</button>';
		}
	}
}

/**
 * Footer menu: a custom link whose URL is just "#" is a column heading, not a link.
 * Dropping its href keeps crawlers and visitors from following an empty link.
 */
function uf_footer_menu_heading_link($atts, $item, $args) {
	if (isset($args->theme_location) && 'footer_menu' === $args->theme_location && isset($atts['href']) && '#' === trim($atts['href'])) {
		unset($atts['href']);
	}
	return $atts;
}
add_filter('nav_menu_link_attributes', 'uf_footer_menu_heading_link', 10, 3);

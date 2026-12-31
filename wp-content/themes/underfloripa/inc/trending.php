<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Trending posts for the home page "Destaques" section.
 *
 * A small view counter of our own: single posts send one request per visit
 * (per browser tab session) to admin-ajax, which adds the view to a daily
 * bucket in post meta. `uf_views_7d` holds the sum of the last seven days and
 * is what Destaques sorts by. Editors can pin a post for a few days with the
 * "Destaques" box on the post edit screen.
 */

const UF_TRENDING_COUNT      = 5;
const UF_TRENDING_MAX_PINS   = 2;
const UF_TRENDING_PIN_DAYS   = 3;
const UF_TRENDING_WINDOW     = 7;   // Days of views that count.
const UF_TRENDING_MAX_AGE    = 14;  // Only posts published in the last N days trend.
const UF_TRENDING_KEEP_DAYS  = 14;  // Daily buckets kept in post meta.

/**
 * Today's date in the site's timezone, as Ymd.
 */
function uf_trending_today()
{
	return current_time('Ymd');
}

/**
 * Sum of the daily buckets that fall inside the trending window.
 *
 * @param array $daily Ymd => views.
 */
function uf_trending_sum_window($daily)
{
	$today  = current_time('timestamp');
	$cutoff = gmdate('Ymd', $today - (UF_TRENDING_WINDOW - 1) * DAY_IN_SECONDS);
	$total  = 0;

	foreach ((array) $daily as $day => $views) {
		if ((string) $day >= $cutoff) {
			$total += (int) $views;
		}
	}

	return $total;
}

/**
 * Drop buckets older than UF_TRENDING_KEEP_DAYS.
 *
 * @param array $daily Ymd => views.
 */
function uf_trending_prune($daily)
{
	$cutoff = gmdate('Ymd', current_time('timestamp') - UF_TRENDING_KEEP_DAYS * DAY_IN_SECONDS);

	return array_filter(
		(array) $daily,
		function ($day) use ($cutoff) {
			return (string) $day >= $cutoff;
		},
		ARRAY_FILTER_USE_KEY
	);
}

/**
 * Add one view to a post.
 *
 * @param int $post_id Post ID.
 */
function uf_trending_record_view($post_id)
{
	$daily = get_post_meta($post_id, 'uf_views_daily', true);
	$daily = is_array($daily) ? $daily : [];
	$today = uf_trending_today();

	$daily[$today] = (isset($daily[$today]) ? (int) $daily[$today] : 0) + 1;
	$daily         = uf_trending_prune($daily);

	update_post_meta($post_id, 'uf_views_daily', $daily);
	update_post_meta($post_id, 'uf_views_7d', uf_trending_sum_window($daily));
}

/**
 * Print the view beacon on single posts.
 *
 * Staff (anyone who can edit posts) and obvious bots are not counted, and a
 * reload in the same tab counts once.
 */
function uf_trending_beacon()
{
	if (! is_singular('post') || current_user_can('edit_posts')) {
		return;
	}

	$post_id = get_queried_object_id();
	if (! $post_id) {
		return;
	}

	$data = [
		'url'   => admin_url('admin-ajax.php'),
		'nonce' => wp_create_nonce('uf_record_view'),
		'id'    => $post_id,
	];
	?>
	<script>
		(function (d) {
			try {
				if (/bot|crawl|spider|slurp|preview/i.test(navigator.userAgent)) return;
				var key = 'uf_viewed_' + d.id;
				if (window.sessionStorage && sessionStorage.getItem(key)) return;
				var body = new FormData();
				body.append('action', 'uf_record_view');
				body.append('nonce', d.nonce);
				body.append('post_id', d.id);
				if (navigator.sendBeacon) {
					navigator.sendBeacon(d.url, body);
				} else {
					fetch(d.url, { method: 'POST', body: body, credentials: 'same-origin', keepalive: true });
				}
				if (window.sessionStorage) sessionStorage.setItem(key, '1');
			} catch (e) {}
		})(<?php echo wp_json_encode($data); ?>);
	</script>
	<?php
}
add_action('wp_footer', 'uf_trending_beacon', 50);

/**
 * AJAX handler for the view beacon.
 */
function uf_trending_ajax_record_view()
{
	if (! check_ajax_referer('uf_record_view', 'nonce', false)) {
		wp_send_json_error(null, 403);
	}

	$post_id = isset($_POST['post_id']) ? absint(wp_unslash($_POST['post_id'])) : 0;

	if (! $post_id || get_post_type($post_id) !== 'post' || get_post_status($post_id) !== 'publish') {
		wp_send_json_error(null, 400);
	}

	uf_trending_record_view($post_id);
	wp_send_json_success();
}
add_action('wp_ajax_uf_record_view', 'uf_trending_ajax_record_view');
add_action('wp_ajax_nopriv_uf_record_view', 'uf_trending_ajax_record_view');

/**
 * Daily recount, so a post that stopped getting views also drops out of the
 * seven day total.
 */
function uf_trending_daily_recount()
{
	$ids = get_posts([
		'post_type'      => 'post',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_key'       => 'uf_views_7d',
		'meta_compare'   => '>',
		'meta_value'     => 0,
		'meta_type'      => 'NUMERIC',
		'no_found_rows'  => true,
	]);

	foreach ($ids as $post_id) {
		$daily = uf_trending_prune(get_post_meta($post_id, 'uf_views_daily', true));
		update_post_meta($post_id, 'uf_views_daily', $daily);
		update_post_meta($post_id, 'uf_views_7d', uf_trending_sum_window($daily));
	}

	delete_transient('uf_destaques_ids');
}
add_action('uf_trending_recount', 'uf_trending_daily_recount');

function uf_trending_schedule_recount()
{
	if (! wp_next_scheduled('uf_trending_recount')) {
		wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'uf_trending_recount');
	}
}
add_action('init', 'uf_trending_schedule_recount');

function uf_trending_unschedule_recount()
{
	wp_clear_scheduled_hook('uf_trending_recount');
}
add_action('switch_theme', 'uf_trending_unschedule_recount');

/**
 * Posts pinned by an editor whose pin has not expired, newest pin first.
 *
 * @return int[]
 */
function uf_trending_get_pinned_ids()
{
	return get_posts([
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => UF_TRENDING_MAX_PINS,
		'fields'         => 'ids',
		'meta_key'       => 'uf_pinned_until',
		'meta_compare'   => '>',
		'meta_value'     => time(),
		'meta_type'      => 'NUMERIC',
		'orderby'        => 'meta_value_num',
		'order'          => 'DESC',
		'no_found_rows'  => true,
	]);
}

/**
 * IDs for "Destaques": pinned posts first, then the most viewed posts of the
 * last seven days, then the newest posts to fill any empty slots (for example
 * while the counter is still collecting data).
 *
 * @return int[]
 */
function uf_get_destaques_ids()
{
	$cached = get_transient('uf_destaques_ids');
	if (is_array($cached)) {
		return $cached;
	}

	$ids = uf_trending_get_pinned_ids();

	if (count($ids) < UF_TRENDING_COUNT) {
		$trending = get_posts([
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => UF_TRENDING_COUNT + UF_TRENDING_MAX_PINS,
			'fields'         => 'ids',
			'meta_key'       => 'uf_views_7d',
			'meta_compare'   => '>',
			'meta_value'     => 0,
			'meta_type'      => 'NUMERIC',
			'orderby'        => ['meta_value_num' => 'DESC', 'date' => 'DESC'],
			'date_query'     => [['after' => UF_TRENDING_MAX_AGE . ' days ago', 'inclusive' => true]],
			'no_found_rows'  => true,
		]);
		$ids = uf_merge_unique_ids($ids, $trending, UF_TRENDING_COUNT);
	}

	if (count($ids) < UF_TRENDING_COUNT) {
		$recent = get_posts([
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => UF_TRENDING_COUNT * 2,
			'fields'              => 'ids',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		]);
		$ids = uf_merge_unique_ids($ids, $recent, UF_TRENDING_COUNT);
	}

	$ids = array_map('intval', $ids);
	set_transient('uf_destaques_ids', $ids, 15 * MINUTE_IN_SECONDS);

	return $ids;
}

/**
 * Append new IDs to a list, skipping ones already in it, up to a limit.
 *
 * @param int[] $ids   IDs so far.
 * @param int[] $more  Candidates, in order.
 * @param int   $limit Maximum length of the result.
 * @return int[]
 */
function uf_merge_unique_ids($ids, $more, $limit)
{
	foreach ($more as $id) {
		if (count($ids) >= $limit) {
			break;
		}
		if (! in_array((int) $id, array_map('intval', $ids), true)) {
			$ids[] = (int) $id;
		}
	}

	return $ids;
}

/**
 * "Destaques" box on the post edit screen, for editors only.
 */
function uf_trending_add_pin_box()
{
	if (! current_user_can('edit_others_posts')) {
		return;
	}

	add_meta_box('uf-destaques-pin', __('Destaques', 'underfloripa'), 'uf_trending_render_pin_box', 'post', 'side', 'default');
}
add_action('add_meta_boxes', 'uf_trending_add_pin_box');

/**
 * @param WP_Post $post Post being edited.
 */
function uf_trending_render_pin_box($post)
{
	wp_nonce_field('uf_pin_destaque', 'uf_pin_destaque_nonce');

	$until  = (int) get_post_meta($post->ID, 'uf_pinned_until', true);
	$active = $until > time();
	$views  = (int) get_post_meta($post->ID, 'uf_views_7d', true);
	?>
	<p>
		<label>
			<input type="checkbox" name="uf_pin_destaque" value="1" <?php checked($active); ?>>
			<?php
			/* translators: %d: number of days. */
			echo esc_html(sprintf(__('Fixar em Destaques por %d dias', 'underfloripa'), UF_TRENDING_PIN_DAYS)); ?>
		</label>
	</p>
	<?php if ($active) : ?>
		<p class="description">
			<?php
			/* translators: %s: date and time. */
			echo esc_html(sprintf(__('Fixado até %s.', 'underfloripa'), wp_date(_x('d/m/Y H:i', 'pin end date format', 'underfloripa'), $until))); ?>
		</p>
	<?php endif; ?>
	<p class="description">
		<?php
		/* translators: 1: number of days, 2: number of posts. */
		echo esc_html(sprintf(
			__('Destaques mostra os posts mais lidos dos últimos %1$d dias. Fixe só o que precisa aparecer já (no máximo %2$d posts fixados de cada vez).', 'underfloripa'),
			UF_TRENDING_WINDOW,
			UF_TRENDING_MAX_PINS
		)); ?>
	</p>
	<p class="description">
		<?php
		/* translators: 1: number of days, 2: number of views. */
		echo esc_html(sprintf(__('Visualizações nos últimos %1$d dias: %2$d', 'underfloripa'), UF_TRENDING_WINDOW, $views)); ?>
	</p>
	<?php
}

/**
 * Save the pin. Checking the box on a post that is already pinned keeps the
 * original end date; unchecking it removes the pin.
 *
 * @param int $post_id Post ID.
 */
function uf_trending_save_pin($post_id)
{
	if (
		! isset($_POST['uf_pin_destaque_nonce'])
		|| ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['uf_pin_destaque_nonce'])), 'uf_pin_destaque')
		|| (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
		|| wp_is_post_revision($post_id)
		|| ! current_user_can('edit_others_posts')
	) {
		return;
	}

	$until = (int) get_post_meta($post_id, 'uf_pinned_until', true);

	if (! empty($_POST['uf_pin_destaque'])) {
		if ($until <= time()) {
			update_post_meta($post_id, 'uf_pinned_until', time() + UF_TRENDING_PIN_DAYS * DAY_IN_SECONDS);
		}
	} elseif ($until) {
		delete_post_meta($post_id, 'uf_pinned_until');
	}

	delete_transient('uf_destaques_ids');
}
add_action('save_post_post', 'uf_trending_save_pin');

/**
 * Posts already shown on the home page, so later sections can skip them.
 *
 * @param int[] $ids IDs to add.
 * @return int[] All IDs shown so far.
 */
function uf_home_shown_ids($ids = [])
{
	static $shown = [];

	foreach ((array) $ids as $id) {
		$shown[(int) $id] = true;
	}

	return array_keys($shown);
}

/**
 * Query for a home page section that skips posts shown higher up the page.
 *
 * Instead of `post__not_in` (slow NOT IN queries, no query cache), it asks
 * for a few extra posts and drops the repeats in PHP, then records what the
 * section shows for the sections below it.
 *
 * @param array $args  WP_Query arguments, without posts_per_page.
 * @param int   $count Posts the section shows.
 * @return WP_Query
 */
function uf_home_section_query($args, $count)
{
	$shown = uf_home_shown_ids();

	$query = new WP_Query(array_merge($args, [
		'posts_per_page'      => $count + count($shown),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	]));

	$posts = [];
	foreach ($query->posts as $post) {
		if (! in_array((int) $post->ID, $shown, true)) {
			$posts[] = $post;
		}
		if (count($posts) >= $count) {
			break;
		}
	}

	$query->posts      = $posts;
	$query->post_count = count($posts);
	$query->rewind_posts();

	uf_home_shown_ids(wp_list_pluck($posts, 'ID'));

	return $query;
}

/**
 * Print a high-priority preload for an image.
 *
 * @param int          $image_id Attachment ID.
 * @param string|int[] $size     The size the <img> uses.
 * @param string       $sizes    The sizes attribute the <img> uses. Both must match
 *                               the <img>, or the browser downloads two files.
 * @param string       $media    Media query, or '' for every screen.
 */
function uf_the_image_preload($image_id, $size, $sizes, $media = '')
{
	$src = wp_get_attachment_image_url($image_id, $size);
	if (! $src) {
		return;
	}

	$srcset = wp_get_attachment_image_srcset($image_id, $size);

	printf(
		'<link rel="preload" as="image" fetchpriority="high"%s href="%s"%s>',
		$media ? sprintf(' media="%s"', esc_attr($media)) : '',
		esc_url($src),
		$srcset ? sprintf(' imagesrcset="%s" imagesizes="%s"', esc_attr($srcset), esc_attr($sizes)) : ''
	);
}

/**
 * Give a home page image high priority on wide screens only. The same HTML
 * goes to every device (pages are cached), and on phones these images must not
 * compete with the first Destaque.
 *
 * @param int          $image_id Attachment ID.
 * @param string|int[] $size     The size the <img> uses.
 * @param string       $sizes    The sizes attribute the <img> uses.
 */
function uf_the_wide_screen_preload($image_id, $size, $sizes)
{
	uf_the_image_preload($image_id, $size, $sizes, '(min-width: 1025px)');
}

/**
 * The sizes attribute of a Destaque's image: the real card widths
 * (sass/sections/_destaques.scss).
 *
 * @param bool $is_lead Whether it is the first Destaque, full width on phones.
 */
function uf_get_destaque_sizes($is_lead)
{
	return sprintf(
		'(max-width: 640px) %s, (max-width: 768px) 50vw, (max-width: 1350px) 19vw, 250px',
		$is_lead ? '100vw' : '72vw'
	);
}

/**
 * Preload the first Destaque's image, the home page's main image on phones, at
 * the top of the <head>. The <img> comes after all the CSS printed in the page
 * and Google's scripts, so without this the image waits in line behind them.
 */
function uf_preload_lead_destaque()
{
	if (! is_front_page()) {
		return;
	}

	foreach (uf_get_destaques_ids() as $post_id) {
		// The section skips posts unpublished since the list was cached.
		if ('publish' === get_post_status($post_id)) {
			uf_the_image_preload((int) get_post_thumbnail_id($post_id), [320, 180], uf_get_destaque_sizes(true));
			echo "\n";
			return;
		}
	}
}
add_action('wp_head', 'uf_preload_lead_destaque', 1);

/**
 * The "Últimas Publicações" widget is for internal pages only: the home page
 * already lists the newest posts.
 *
 * @param array|false $instance Widget settings.
 * @param WP_Widget   $widget   Widget object.
 */
function uf_hide_latest_posts_widget_on_home($instance, $widget)
{
	if ($widget instanceof Latest_Posts_Widget && is_front_page()) {
		return false;
	}

	return $instance;
}
add_filter('widget_display_callback', 'uf_hide_latest_posts_widget_on_home', 10, 2);

/**
 * A newly published or removed post can change the list, so start over.
 *
 * @param string $new_status New status.
 * @param string $old_status Old status.
 */
function uf_trending_clear_on_status_change($new_status, $old_status)
{
	if ($new_status === 'publish' || $old_status === 'publish') {
		delete_transient('uf_destaques_ids');
	}
}
add_action('transition_post_status', 'uf_trending_clear_on_status_change', 10, 2);

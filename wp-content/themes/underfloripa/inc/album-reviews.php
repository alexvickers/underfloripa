<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Album reviews: the "Detalhes do Álbum" fields, genres, generated titles and
 * Review structured data.
 *
 * The album details live in the ACF block `acf/album-review`, so they are
 * stored in the block's attributes inside the post content, not as post meta.
 * Read them with uf_get_album_review_data(), never with get_field() outside
 * the block.
 */

/**
 * Load the theme's ACF field groups (acf-json/), as the events plugin does.
 */
function uf_theme_acf_json_load_point($paths)
{
	$paths[] = get_stylesheet_directory() . '/acf-json';
	return $paths;
}
add_filter('acf/settings/load_json', 'uf_theme_acf_json_load_point');

/**
 * Genre taxonomy for reviews ("Gêneros" panel in the post editor), used for
 * "Outras Resenhas" and the review's structured data. Archive at /genero/<slug>/.
 */
function uf_register_genre_taxonomy()
{
	register_taxonomy('uf_genre', ['post'], [
		'labels'            => [
			'name'          => __('Gêneros', 'underfloripa'),
			'singular_name' => __('Gênero', 'underfloripa'),
			'search_items'  => __('Buscar gêneros', 'underfloripa'),
			'all_items'     => __('Todos os gêneros', 'underfloripa'),
			'edit_item'     => __('Editar gênero', 'underfloripa'),
			'update_item'   => __('Atualizar gênero', 'underfloripa'),
			'add_new_item'  => __('Adicionar novo gênero', 'underfloripa'),
			'new_item_name' => __('Nome do novo gênero', 'underfloripa'),
			'menu_name'     => __('Gêneros', 'underfloripa'),
			'not_found'     => __('Nenhum gênero encontrado.', 'underfloripa'),
		],
		'description'       => __('Gêneros musicais das resenhas.', 'underfloripa'),
		'public'            => true,
		'hierarchical'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => ['slug' => 'genero', 'with_front' => false],
	]);
}
add_action('init', 'uf_register_genre_taxonomy');

/**
 * Flush rewrite rules once after the theme update, so /genero/<slug>/ works
 * without visiting Settings › Permalinks.
 */
function uf_flush_rewrite_rules_for_genres()
{
	if (get_option('uf_genre_rewrite_flushed') === '1') {
		return;
	}
	flush_rewrite_rules(false);
	update_option('uf_genre_rewrite_flushed', '1');
}
add_action('init', 'uf_flush_rewrite_rules_for_genres', 20);

/**
 * Find the first block with the given name, including nested blocks.
 */
function uf_find_block(array $blocks, string $name): ?array
{
	foreach ($blocks as $block) {
		if (($block['blockName'] ?? '') === $name) {
			return $block;
		}
		if (! empty($block['innerBlocks'])) {
			$found = uf_find_block($block['innerBlocks'], $name);
			if ($found) {
				return $found;
			}
		}
	}
	return null;
}

/**
 * Album details from a post's `acf/album-review` block.
 *
 * @param int|WP_Post|null $post Post, post ID or null for the current post.
 * @return array|null Keys artist_name, album_name, release_year, record_label,
 *                    mark, description (trimmed strings), or null when the post
 *                    has no album review block.
 */
function uf_get_album_review_data($post = null): ?array
{
	static $cache = [];

	$post = get_post($post);
	if (! $post) {
		return null;
	}

	if (array_key_exists($post->ID, $cache)) {
		return $cache[$post->ID];
	}

	$cache[$post->ID] = uf_parse_album_review($post->post_content);
	return $cache[$post->ID];
}

/**
 * Album details from post content, without a cache (for content being saved).
 *
 * @param string $content Post content with block markup.
 * @return array|null Same as uf_get_album_review_data().
 */
function uf_parse_album_review(string $content): ?array
{
	if (! has_block('acf/album-review', $content)) {
		return null;
	}

	$block  = uf_find_block(parse_blocks($content), 'acf/album-review');
	$fields = $block['attrs']['data'] ?? [];
	$data   = [];
	foreach (['artist_name', 'album_name', 'release_year', 'record_label', 'mark', 'description'] as $key) {
		$value      = $fields[$key] ?? '';
		$data[$key] = is_scalar($value) ? trim((string) $value) : '';
	}

	return $data;
}

/**
 * Whether a post is an album review (has the album review block).
 */
function uf_is_album_review($post = null): bool
{
	return uf_get_album_review_data($post) !== null;
}

/**
 * Short text about a review for listings: the "Resumo" written for the album
 * box or, without one, the post's excerpt.
 *
 * @return string Plain text, not escaped.
 */
function uf_get_album_review_summary($post = null): string
{
	$fields  = uf_get_album_review_data($post);
	$summary = $fields['description'] ?? '';
	if ($summary === '') {
		$summary = get_the_excerpt($post);
	}

	return trim(html_entity_decode(wp_strip_all_tags($summary), ENT_QUOTES, 'UTF-8'));
}

/**
 * Format a review score with a dot decimal: 9.1, 7.0. The whole numbers 0 and
 * 10 print without a decimal. Returns '' for an empty or invalid score.
 */
function uf_format_album_score($mark): string
{
	if ($mark === null || $mark === '' || ! is_numeric($mark)) {
		return '';
	}

	$mark = (float) $mark;
	if ($mark < 0 || $mark > 10) {
		return '';
	}

	if ($mark == 0.0 || $mark == 10.0) {
		return (string) (int) $mark;
	}

	return number_format($mark, 1, '.', '');
}

/**
 * Review title in the house format "Artist – Album (Year)", or '' when the
 * artist, album or a four-digit year is missing.
 */
function uf_build_album_review_title(array $fields): string
{
	$artist = trim(wp_strip_all_tags((string) ($fields['artist_name'] ?? '')));
	$album  = trim(wp_strip_all_tags((string) ($fields['album_name'] ?? '')));
	$year   = trim((string) ($fields['release_year'] ?? ''));

	if ($artist === '' || $album === '' || ! preg_match('/^\d{4}$/', $year)) {
		return '';
	}

	return sprintf('%s – %s (%s)', $artist, $album, $year);
}

/**
 * Review title as HTML in house style: artist in bold, album in italics,
 * "<strong>Artist</strong> – <em>Album</em> (Year)" (single review page).
 *
 * With $stacked, the card format used in listings: the artist on one line and
 * the album on the next, no year (spans .review-title-artist and
 * .review-title-album, shown as blocks by the theme styles).
 *
 * Falls back to the escaped post title (without an old "Resenha: " prefix)
 * when the artist or album is missing. Returns escaped HTML.
 */
function uf_get_album_review_title_html($post = null, bool $stacked = false): string
{
	$post   = get_post($post);
	$fields = uf_get_album_review_data($post);

	if ($fields && $fields['artist_name'] !== '' && $fields['album_name'] !== '') {
		if ($stacked) {
			return '<strong class="review-title-artist">' . esc_html($fields['artist_name']) . '</strong> '
				. '<em class="review-title-album">' . esc_html($fields['album_name']) . '</em>';
		}

		$html = '<strong>' . esc_html($fields['artist_name']) . '</strong> – <em>' . esc_html($fields['album_name']) . '</em>';
		if (preg_match('/^\d{4}$/', $fields['release_year'])) {
			$html .= ' (' . esc_html($fields['release_year']) . ')';
		}
		return $html;
	}

	return esc_html(preg_replace('/^Resenha:\s*/i', '', get_the_title($post)));
}

/**
 * Alt text for an album cover: "Capa do álbum Album, de Artist", or '' when
 * the post is not a review or a name is missing.
 */
function uf_get_album_cover_alt($post = null): string
{
	$fields = uf_get_album_review_data($post);
	if (! $fields || $fields['artist_name'] === '' || $fields['album_name'] === '') {
		return '';
	}
	return sprintf('Capa do álbum %s, de %s', $fields['album_name'], $fields['artist_name']);
}

/**
 * Generate the title of album reviews from the block on save:
 * "Artist – Album (Year)".
 *
 * Only posts whose album review block has the artist, the album and a
 * four-digit year get a new title; everything else keeps its title. The slug
 * follows the generated title only on first publish (and only if the writer
 * did not set one), so published URLs never change.
 *
 * Return false from the `uf_album_review_generate_title` filter to turn it off.
 */
function uf_album_review_generate_title(array $data, array $postarr): array
{
	if ($data['post_type'] !== 'post' || in_array($data['post_status'], ['auto-draft', 'inherit', 'trash'], true)) {
		return $data;
	}

	if (! apply_filters('uf_album_review_generate_title', true, $data, $postarr)) {
		return $data;
	}

	// wp_insert_post_data receives slashed data.
	$content = wp_unslash($data['post_content']);
	if (strpos($content, 'wp:acf/album-review') === false) {
		return $data;
	}

	$block = uf_find_block(parse_blocks($content), 'acf/album-review');
	$title = uf_build_album_review_title($block['attrs']['data'] ?? []);
	if ($title === '') {
		return $data;
	}

	$data['post_title'] = wp_slash($title);

	// On first publish WordPress has already built the slug from the title it
	// received. Rebuild it from the generated title, unless the writer set a
	// custom slug.
	$old           = ! empty($postarr['ID']) ? get_post((int) $postarr['ID']) : null;
	$first_publish = in_array($data['post_status'], ['publish', 'future', 'private'], true)
		&& (! $old || in_array($old->post_status, ['draft', 'pending', 'auto-draft'], true));

	$incoming_slug = sanitize_title(wp_unslash($postarr['post_title'] ?? ''));
	$slug_is_auto  = $data['post_name'] === '' || $data['post_name'] === $incoming_slug;

	if ($first_publish && $slug_is_auto) {
		$data['post_name'] = wp_unique_post_slug(
			sanitize_title($title),
			(int) ($postarr['ID'] ?? 0),
			$data['post_status'],
			$data['post_type'],
			(int) $data['post_parent']
		);
	}

	return $data;
}
add_filter('wp_insert_post_data', 'uf_album_review_generate_title', 10, 2);

/**
 * Add Review structured data (a MusicAlbum with the score) to Rank Math's
 * JSON-LD graph on album reviews, so Google can show the score.
 *
 * Linked to Rank Math's own nodes (web page, author, organization) instead of
 * repeating them. Skipped if the page already has a Review node, for example
 * from Rank Math's schema builder, so there is never a duplicate. Without
 * Rank Math the filter never runs and nothing is printed.
 */
function uf_album_review_json_ld($data, $jsonld = null)
{
	if (! is_array($data) || ! is_singular('post')) {
		return $data;
	}

	$post   = get_queried_object();
	$fields = uf_get_album_review_data($post);
	if (! $fields) {
		return $data;
	}

	$score = uf_format_album_score($fields['mark']);
	if ($fields['artist_name'] === '' || $fields['album_name'] === '' || $score === '') {
		return $data;
	}

	foreach ($data as $entity) {
		if (is_array($entity) && ! empty($entity['@type']) && in_array('Review', (array) $entity['@type'], true)) {
			return $data;
		}
	}

	$permalink = get_permalink($post);

	$album = [
		'@type'    => 'MusicAlbum',
		'name'     => $fields['album_name'],
		'byArtist' => [
			'@type' => 'MusicGroup',
			'name'  => $fields['artist_name'],
		],
	];

	if (preg_match('/^\d{4}$/', $fields['release_year'])) {
		$album['datePublished'] = $fields['release_year'];
	}

	$genres = get_the_terms($post, 'uf_genre');
	if (is_array($genres) && $genres) {
		$album['genre'] = wp_list_pluck($genres, 'name');
	}

	$image = get_the_post_thumbnail_url($post, 'full');
	if ($image) {
		$album['image'] = $image;
	}

	$review = [
		'@type'            => 'Review',
		'@id'              => $permalink . '#review',
		'name'             => wp_strip_all_tags(get_the_title($post)),
		'url'              => $permalink,
		'inLanguage'       => 'pt-BR',
		'datePublished'    => get_the_date('c', $post),
		'dateModified'     => get_the_modified_date('c', $post),
		'itemReviewed'     => $album,
		'reviewRating'     => [
			'@type'       => 'Rating',
			'ratingValue' => $score,
			'bestRating'  => '10',
			'worstRating' => '0',
		],
		'author'           => [
			'@type' => 'Person',
			'@id'   => get_author_posts_url($post->post_author),
			'name'  => get_the_author_meta('display_name', $post->post_author),
			'url'   => get_author_posts_url($post->post_author),
		],
		'publisher'        => ['@id' => home_url('/#organization')],
		'mainEntityOfPage' => ['@id' => $permalink . '#webpage'],
	];

	if ($fields['description'] !== '') {
		$review['description'] = $fields['description'];
	}

	$data['ufAlbumReview'] = $review;

	return $data;
}
add_filter('rank_math/json_ld', 'uf_album_review_json_ld', 99, 2);

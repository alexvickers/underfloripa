<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Resenhas archive (category-resenhas.php): genre filter and sorting by score.
 *
 * Both are plain links that add ?genero=<group> and ?ordem=nota to the page's
 * address. The page's main query and its "load more" both get their arguments
 * from uf_get_reviews_query_args(), so they always list the same reviews.
 */

const UF_REVIEW_SCORE_META = '_uf_review_score';

/**
 * Genre groups in the filter: group slug => label and the genre slugs in it.
 *
 * A review belongs to a group when any of these slugs is one of its genres
 * ("Gêneros" panel) or one of its tags. Older reviews only have tags, and
 * writers spell them in several ways, hence the variants. A genre added in the
 * panel counts when its slug is listed here.
 *
 * @return array[]
 */
function uf_get_review_genre_groups()
{
	return apply_filters('uf_review_genre_groups', [
		'indie'        => [
			'label' => 'Indie e alternativo',
			'slugs' => ['indie', 'indie-rock', 'indie-pop', 'indie-emo', 'indie-folk', 'folk-indie', 'indie-brasileiro', 'indie-rock-brasileiro', 'indie-nacional', 'indie-catarinense', 'alternativo', 'rock-alternativo', 'pop-alternativo', 'musica-alternativa', 'rock-independente', 'lo-fi', 'britpop', 'art-rock'],
		],
		'punk'         => [
			'label' => 'Punk e hardcore',
			'slugs' => ['punk', 'punk-rock', 'punk-rock-melodico', 'punk-77', 'punk-politico', 'punk-brasileiro', 'punk-americano', 'art-punk', 'garage-punk', 'skate-punk', 'surf-punk', 'horror-punk', 'ska-punk', 'pop-punk', 'hardcore', 'hardocore', 'hardcore-punk', 'hardcore-melodico', 'hardcore-nacional', 'hardcore-anos-2000', 'post-hardcore', 'post-hardcore-2', 'crossover', 'riocore', 'ska'],
		],
		'rock'         => [
			'label' => 'Rock',
			'slugs' => ['rock', 'rock-nacional', 'rock-brasileiro', 'rock-gaucho', 'rock-gaucho-2', 'rock-catarinense', 'rock-britanico', 'rock-ingles', 'hard-rock', 'garage-rock', 'rock-de-garagem', 'grunge', 'pop-rock', 'folk-rock', 'glam-rock', 'southern-rock', 'rockabilly', 'blues'],
		],
		'shoegaze'     => [
			'label' => 'Shoegaze e dream pop',
			'slugs' => ['shoegaze', 'shoegazer', 'shoagaze', 'shoegaze-contemporaneo', 'shoegaze-brasil', 'shoegaze-brasileiro', 'dream-pop', 'dream-pop-2', 'post-rock'],
		],
		'pos-punk'     => [
			'label' => 'Pós-punk',
			'slugs' => ['pos-punk', 'post-punk', 'post-punk-2', 'darkwave', 'no-wave', 'new-wave', 'synthpop'],
		],
		'psicodelia'   => [
			'label' => 'Stoner e psicodelia',
			'slugs' => ['stoner', 'stoner-rock', 'psicodelia', 'neo-psicodelia', 'psicodelia-nordestina', 'rock-psicodelico', 'pop-psicodelico', 'krautrock', 'rock-progressivo'],
		],
		'emo'          => [
			'label' => 'Emo',
			'slugs' => ['emo', 'emocore', 'emo-rock', 'emo-brasileiro', 'midwest-emo', 'indie-emo', 'screamo'],
		],
		'metal'        => [
			'label' => 'Metal',
			'slugs' => ['metal', 'heavy-metal', 'doom-metal', 'black-metal', 'death-metal', 'thrash-metal', 'trash-metal', 'metal-extremo', 'metal-progressivo', 'prog-metal', 'metal-instrumental', 'metal-anos-80', 'metal-feio', 'metalcore', 'nu-metal', 'sludge', 'grindcore'],
		],
		'pop'          => [
			'label' => 'Pop',
			'slugs' => ['pop', 'pop-rock', 'pop-brasileiro', 'power-pop', 'folk-pop', 'indie-pop', 'pop-experimental'],
		],
		'mpb'          => [
			'label' => 'MPB e folk',
			'slugs' => ['mpb', 'mpb-contemporanea', 'samba', 'bossa-nova', 'folk', 'folk-rock', 'folk-brasileiro', 'indie-folk', 'folk-indie', 'country'],
		],
		'experimental' => [
			'label' => 'Experimental',
			'slugs' => ['experimental', 'experimentalismos', 'musica-experimental', 'noise', 'noise-rock', 'instrumental', 'musica-instrumental', 'rock-instrumental', 'ambient', 'jazz'],
		],
		'rap'          => [
			'label' => 'Rap, soul e eletrônica',
			'slugs' => ['rap', 'hip-hop', 'hip-hop-2', 'trap', 'rb', 'soul', 'soul-music', 'funk', 'reggae', 'reggae-brasileiro', 'eletronica', 'musica-eletronica', 'eletronico'],
		],
	]);
}

/**
 * What a Resenhas address (or its "load more" request) asks for.
 *
 * @param array|null $request Request parameters. Defaults to the address's own.
 * @return array { @type string $genre Group slug or ''. @type string $sort 'nota' or ''. }
 */
function uf_get_reviews_view($request = null)
{
	$request = $request ?? wp_unslash($_GET);
	$genre   = isset($request['genero']) && is_string($request['genero']) ? sanitize_key($request['genero']) : '';

	return [
		'genre' => array_key_exists($genre, uf_get_review_genre_groups()) ? $genre : '',
		'sort'  => ($request['ordem'] ?? '') === 'nota' ? 'nota' : '',
	];
}

/**
 * Query arguments of a view, on top of "in the Resenhas category".
 *
 * By score, the newest review comes first among equal scores, and reviews
 * without a score are left out.
 *
 * @param array $view From uf_get_reviews_view().
 * @return array
 */
function uf_get_reviews_query_args($view)
{
	// Rows of three or two: 12 cards, plus the lead review when there is one.
	$args = ['posts_per_page' => $view['sort'] === 'nota' ? 12 : 13];

	if ($view['sort'] === 'nota') {
		uf_index_review_scores();
		$args['meta_key'] = UF_REVIEW_SCORE_META;
		$args['orderby']  = ['meta_value_num' => 'DESC', 'date' => 'DESC'];
	}

	if ($view['genre'] !== '') {
		$slugs             = uf_get_review_genre_groups()[$view['genre']]['slugs'];
		$args['tax_query'] = [
			[
				'relation' => 'OR',
				['taxonomy' => 'uf_genre', 'field' => 'slug', 'terms' => $slugs],
				['taxonomy' => 'post_tag', 'field' => 'slug', 'terms' => $slugs],
			],
		];
	}

	return $args;
}

/**
 * Apply the view to the page's main query.
 */
function uf_filter_reviews_archive($query)
{
	if (is_admin() || ! $query->is_main_query() || $query->is_feed() || ! $query->is_category('resenhas')) {
		return;
	}

	foreach (uf_get_reviews_query_args(uf_get_reviews_view()) as $key => $value) {
		$query->set($key, $value);
	}
}
add_action('pre_get_posts', 'uf_filter_reviews_archive');

/**
 * Links of the filter and of the sort switch. Each keeps the other's choice.
 *
 * @return array { @type array[] $genres @type array[] $sorts } Items have 'label', 'url' and 'current'.
 */
function uf_get_reviews_view_links()
{
	$view = uf_get_reviews_view();
	$link = function ($label, $genre, $sort) use ($view) {
		return [
			'label'   => $label,
			'url'     => add_query_arg(array_filter(['genero' => $genre, 'ordem' => $sort]), get_category_link(get_queried_object_id())),
			'current' => $view === ['genre' => $genre, 'sort' => $sort],
		];
	};

	$genres = [$link('Todos os gêneros', '', $view['sort'])];
	foreach (uf_get_review_genre_groups() as $slug => $group) {
		$genres[] = $link($group['label'], $slug, $view['sort']);
	}

	return [
		'genres' => $genres,
		'sorts'  => [
			$link('Mais recentes', $view['genre'], ''),
			$link('Maiores notas', $view['genre'], 'nota'),
		],
	];
}

/**
 * Keep a copy of the score in post meta. The score itself lives inside the
 * album review block, where a query can't sort by it.
 */
function uf_save_review_score($post_id, $post)
{
	if (wp_is_post_revision($post_id) || $post->post_type !== 'post') {
		return;
	}

	$fields = uf_parse_album_review($post->post_content);
	$score  = $fields ? uf_format_album_score($fields['mark']) : '';

	if ($score === '') {
		delete_post_meta($post_id, UF_REVIEW_SCORE_META);
	} else {
		update_post_meta($post_id, UF_REVIEW_SCORE_META, $score);
	}
}
add_action('save_post', 'uf_save_review_score', 10, 2);

/**
 * Copy the scores of the reviews published before this existed. Runs once: on
 * the first admin page after the theme update, or the first visit to a list by
 * score if that comes sooner.
 */
function uf_index_review_scores()
{
	if (get_option('uf_review_scores_indexed') === '1') {
		return;
	}

	$paged = 1;
	do {
		$posts = get_posts([
			'post_type'              => 'post',
			'post_status'            => 'any',
			'category_name'          => 'resenhas',
			'posts_per_page'         => 100,
			'paged'                  => $paged++,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'update_post_term_cache' => false,
		]);
		foreach ($posts as $post) {
			uf_save_review_score($post->ID, $post);
		}
	} while (count($posts) === 100);

	update_option('uf_review_scores_indexed', '1');
}
add_action('admin_init', 'uf_index_review_scores');

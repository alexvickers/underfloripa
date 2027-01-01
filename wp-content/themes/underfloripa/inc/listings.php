<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Story listings: which layout each archive uses, and its "load more".
 *
 * - coverage: Coberturas, photos first (category-coberturas.php)
 * - column:   one column, such as Singles Singulares (template-parts/archive-coluna.php)
 * - news:     Notícias and its categories (page-noticias.php, archive.php)
 * - reviews:  Resenhas (category-resenhas.php, with its filter and sorting in
 *             inc/reviews-archive.php) and Gêneros (archive.php), a grid of covers
 * - archive:  everything else: tags, authors, dates, Entrevistas, Crônicas...
 *             (archive.php, author.php), a compact list
 *
 * Colunas itself (category-colunas.php) has no list of its own: it shows the
 * latest texts of each column.
 */

/**
 * The main column a category belongs to: the category itself or its ancestor
 * right under Colunas.
 *
 * @param int $category_id Category term ID.
 * @return WP_Term|null Null when the category isn't part of a column.
 */
function uf_get_category_column($category_id)
{
	$root = get_category_by_slug('colunas');
	$term = $category_id ? get_term((int) $category_id, 'category') : null;

	while ($root && $term instanceof WP_Term && $term->parent) {
		if ($term->parent === $root->term_id) {
			return $term;
		}
		$term = get_term($term->parent, 'category');
	}

	return null;
}

/**
 * The column a post was published in.
 *
 * @param int|null $post_id Defaults to the current post.
 * @return WP_Term|null
 */
function uf_get_post_column($post_id = null)
{
	foreach (get_the_category($post_id ?: get_the_ID()) as $category) {
		$column = uf_get_category_column($category->term_id);
		if ($column) {
			return $column;
		}
	}

	return null;
}

/**
 * Every column with published texts, as category terms.
 *
 * @return WP_Term[]
 */
function uf_get_columns()
{
	$root  = get_category_by_slug('colunas');
	$terms = $root ? get_terms(['taxonomy' => 'category', 'parent' => $root->term_id, 'hide_empty' => true]) : [];

	return is_array($terms) ? $terms : [];
}

/**
 * Class that sets a column's colour (sass/pages/_colunas-archive.scss). A new column
 * without a colour there gets the site's dark brown.
 *
 * @param WP_Term|null $column Column category.
 * @return string
 */
function uf_get_column_class($column)
{
	return $column ? 'coluna-cor coluna-cor--' . sanitize_html_class($column->slug) : 'coluna-cor';
}

/**
 * Layout of a term's archive.
 *
 * @param WP_Term|null $term Category, tag or genre; null for authors and dates.
 * @return string 'coverage', 'column', 'news', 'reviews' or 'archive'.
 */
function uf_get_listing_layout($term = null)
{
	if (! $term instanceof WP_Term) {
		return 'archive';
	}
	if ($term->taxonomy === 'uf_genre') {
		return 'reviews';
	}
	if ($term->taxonomy !== 'category') {
		return 'archive';
	}
	if ($term->slug === 'coberturas') {
		return 'coverage';
	}
	if ($term->slug === 'resenhas') {
		return 'reviews';
	}
	if (uf_get_category_column($term->term_id)) {
		return 'column';
	}

	return uf_is_noticias_filter_category($term->term_id) ? 'news' : 'archive';
}

/**
 * Card template for the current post in a listing, for the page and its "load
 * more". Among other stories, reviews are Resenhas cards laid out as rows; the
 * news lists don't have any.
 *
 * @param string $layout From uf_get_listing_layout().
 * @return string Suffix for get_template_part('template-parts/content', ...).
 */
function uf_get_listing_template($layout)
{
	if ($layout === 'coverage') {
		return 'cobertura';
	}
	if ($layout === 'column') {
		return 'coluna';
	}
	if ($layout === 'reviews') {
		return 'review-cover';
	}
	if ($layout !== 'news' && has_category('resenhas')) {
		return 'resenha';
	}

	return 'news-item';
}

/**
 * What the current archive lists, for its "load more" (assets/js/load-more.js).
 * uf_get_listing_request_args() turns it back into query arguments.
 *
 * @return array
 */
function uf_get_listing_request_data()
{
	$object = get_queried_object();
	$is_term = $object instanceof WP_Term;
	$reviews = is_category('resenhas') ? uf_get_reviews_view() : ['genre' => '', 'sort' => ''];

	return [
		'genero'   => $reviews['genre'],
		'ordem'    => $reviews['sort'],
		'taxonomy' => $is_term ? $object->taxonomy : '',
		'term_id'  => $is_term ? $object->term_id : 0,
		'year'     => is_date() ? (int) get_query_var('year') : 0,
		'monthnum' => is_date() ? (int) get_query_var('monthnum') : 0,
		'day'      => is_date() ? (int) get_query_var('day') : 0,
	];
}

/**
 * Query arguments for a "load more" request, with the term it is about.
 *
 * @param array $request Request parameters.
 * @return array { @type array $args WP_Query arguments. @type WP_Term|null $term }
 */
function uf_get_listing_request_args($request)
{
	$args = [];
	$term = null;

	$taxonomy = isset($request['taxonomy']) ? sanitize_key($request['taxonomy']) : '';
	$term_id  = isset($request['term_id']) ? absint($request['term_id']) : 0;

	// Pages cached before the taxonomy was sent only have the category.
	if (! $term_id && ! empty($request['category_id'])) {
		$taxonomy = 'category';
		$term_id  = absint($request['category_id']);
	}

	if ($term_id && in_array($taxonomy, ['category', 'post_tag', 'uf_genre'], true)) {
		$found = get_term($term_id, $taxonomy);
		$term  = $found instanceof WP_Term ? $found : null;

		$args['tax_query'] = [
			[
				'taxonomy' => $taxonomy,
				'terms'    => $term_id,
			],
		];
	}

	// Resenhas: the page's own genre filter and order.
	if ($term && $term->taxonomy === 'category' && $term->slug === 'resenhas') {
		$view_args         = uf_get_reviews_query_args(uf_get_reviews_view($request));
		$args['tax_query'] = array_merge($args['tax_query'], $view_args['tax_query'] ?? []);
		$args             += $view_args;
	}

	if (! empty($request['author_id'])) {
		$args['author']             = absint($request['author_id']);
		$args['uf_with_coauthored'] = true; // Same as the page: inc/coauthors.php.
	}

	foreach (['year', 'monthnum', 'day'] as $part) {
		if (! empty($request[$part])) {
			$args[$part] = absint($request[$part]);
		}
	}

	return ['args' => $args, 'term' => $term];
}

/**
 * Texts for the home page's Colunas section: the newest of each column, so the
 * cards show different columns, then the next newest if there are too few.
 * Skips posts shown higher up the page, like uf_home_section_query().
 *
 * @param int $count Texts to show.
 * @return WP_Post[]
 */
function uf_get_home_column_posts($count)
{
	$shown = uf_home_shown_ids();
	$query = new WP_Query([
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'category_name'       => 'colunas',
		'posts_per_page'      => 20 + count($shown),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	]);

	$first = [];
	$rest  = [];
	foreach ($query->posts as $post) {
		if (in_array((int) $post->ID, $shown, true)) {
			continue;
		}
		$column = uf_get_post_column($post->ID);
		if ($column && ! isset($first[$column->term_id])) {
			$first[$column->term_id] = $post;
		} else {
			$rest[] = $post;
		}
	}

	$posts = array_slice(array_merge(array_values($first), $rest), 0, $count);
	uf_home_shown_ids(wp_list_pluck($posts, 'ID'));

	return $posts;
}

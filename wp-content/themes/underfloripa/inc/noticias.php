<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Notícias listing (page template "Notícias", page-noticias.php).
 *
 * The first page shows one lead story followed by a compact list; "load more"
 * appends more compact items from the same query, so both go through
 * uf_get_noticias_query_args().
 */

const UF_NOTICIAS_PER_PAGE = 11;

/**
 * Category slugs left out of Notícias. Their sub-categories are left out too
 * (for example the columns "Indispensáveis" and "Singles Singulares" under
 * Colunas), because the tax query includes children.
 *
 * @return string[]
 */
function uf_get_noticias_excluded_category_slugs()
{
	return apply_filters('uf_noticias_excluded_category_slugs', ['resenhas', 'colunas', 'coberturas']);
}

/**
 * WP_Query arguments for one page of the Notícias listing.
 *
 * @param int $paged Page number, from 1.
 * @return array
 */
function uf_get_noticias_query_args($paged = 1)
{
	return [
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => UF_NOTICIAS_PER_PAGE,
		'paged'               => max(1, (int) $paged),
		'ignore_sticky_posts' => true,
		'tax_query'           => [
			[
				'taxonomy'         => 'category',
				'field'            => 'slug',
				'terms'            => uf_get_noticias_excluded_category_slugs(),
				'operator'         => 'NOT IN',
				'include_children' => true,
			],
		],
	];
}

/**
 * The one category shown on a Notícias item: Rank Math's primary category
 * when set, otherwise the post's first category.
 *
 * @param int|null $post_id Defaults to the current post.
 * @return WP_Term|null
 */
function uf_get_news_primary_category($post_id = null)
{
	$post_id = $post_id ?: get_the_ID();

	$primary_id = (int) get_post_meta($post_id, 'rank_math_primary_category', true);
	if ($primary_id) {
		$term = get_term($primary_id, 'category');
		if ($term instanceof WP_Term && has_category($term->term_id, $post_id)) {
			return $term;
		}
	}

	$categories = get_the_category($post_id);
	return $categories ? $categories[0] : null;
}

/**
 * Category slugs in the Notícias filter, in order. Same as the Notícias menu.
 *
 * @return string[]
 */
function uf_get_noticias_filter_slugs()
{
	return apply_filters('uf_noticias_filter_slugs', ['musica', 'shows', 'cinema', 'tv', 'literatura', 'arte-exposicoes']);
}

/**
 * Whether a category is one of the Notícias filter's. Its archive then looks
 * like Notícias (lead story, compact list, filter on top), "load more" included.
 *
 * @param int $category_id Category term ID.
 * @return bool
 */
function uf_is_noticias_filter_category($category_id)
{
	$term = $category_id ? get_term((int) $category_id, 'category') : null;

	return $term instanceof WP_Term && in_array($term->slug, uf_get_noticias_filter_slugs(), true);
}

/**
 * Links in the Notícias filter: "Todas" and one per category that has posts.
 *
 * @return array[] Each with 'label', 'url' and 'current'.
 */
function uf_get_noticias_filter_links()
{
	$page  = get_page_by_path('noticias');
	$links = [];

	if ($page) {
		$links[] = [
			'label'   => 'Todas',
			'url'     => get_permalink($page),
			'current' => is_page($page->ID),
		];
	}

	foreach (uf_get_noticias_filter_slugs() as $slug) {
		$term = get_category_by_slug($slug);
		if (! $term || ! $term->count) {
			continue;
		}
		$links[] = [
			'label'   => $term->name,
			'url'     => get_category_link($term->term_id),
			'current' => is_category($term->term_id),
		];
	}

	return $links;
}

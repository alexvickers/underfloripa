<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Related posts at the end of a single post ("Outras matérias" and friends).
 *
 * Reviews keep their own rules (same genre, same author, other reviews) and
 * the review cards. Every other post gets the most relevant stories first:
 * posts that share tags with it (more and rarer shared tags rank higher), then the
 * latest posts in its own categories, then in its section (the parent
 * category, or Música/Cinema/Literatura together), then the latest posts on
 * the site. The current post is never shown and nothing repeats.
 *
 * The block is cached for six hours per post. Publishing, updating or
 * removing any published post starts a new cache generation
 * (uf_bump_related_posts_cache()), so no block lists a stale story.
 */

/**
 * Cultural categories shown together as one section.
 *
 * @return string[]
 */
function uf_get_related_cultural_slugs() {
	return ['musica', 'cinema', 'literatura'];
}

/**
 * HTML of the related posts block for a post, cached.
 *
 * @param WP_Post|int|null $post
 * @return string
 */
function uf_get_related_posts_block($post = null) {
	$post = get_post($post);
	if (! $post) {
		return '';
	}

	$generation = (int) get_option('uf_related_posts_generation', 0);
	$cache_key  = 'uf_related_posts_' . $post->ID . '_' . $generation;
	$cached     = get_transient($cache_key);
	if ($cached !== false) {
		return $cached;
	}

	$categories = get_the_category($post->ID);
	if (empty($categories)) {
		return '';
	}

	$category_slugs = wp_list_pluck($categories, 'slug');
	$is_resenhas    = in_array('resenhas', $category_slugs, true);

	if ($is_resenhas) {
		$posts_to_show = 4;
		$related_posts = uf_get_related_reviews($post, $posts_to_show);
	} else {
		$posts_to_show = 3;
		$related_posts = uf_get_related_stories($post, $categories, $posts_to_show);
	}

	if (empty($related_posts)) {
		set_transient($cache_key, '', 6 * HOUR_IN_SECONDS);
		return '';
	}

	if (in_array('voce-precisa-conhecer', $category_slugs, true)) {
		$heading_text = 'Você também precisa conhecer';
	} elseif ($is_resenhas) {
		$heading_text = 'Outras Resenhas';
	} elseif (in_array('colunas', $category_slugs, true)) {
		$heading_text = 'Outras colunas';
	} elseif (in_array('coberturas', $category_slugs, true)) {
		$heading_text = 'Outras coberturas';
	} else {
		$heading_text = 'Outras matérias';
	}

	ob_start();
	get_template_part('template-parts/related-posts-block', null, [
		'posts'       => $related_posts,
		'heading'     => $heading_text,
		'is_resenhas' => $is_resenhas,
	]);
	$html = ob_get_clean();

	set_transient($cache_key, $html, 6 * HOUR_IN_SECONDS);
	return $html;
}

/**
 * Other reviews for a review: same genre first, then the same author's
 * reviews, then any other review, each picked at random.
 *
 * @param WP_Post $post
 * @param int     $count
 * @return WP_Post[]
 */
function uf_get_related_reviews($post, $count) {
	$resenhas = get_category_by_slug('resenhas');
	if (! $resenhas) {
		return [];
	}

	$base_args = [
		'cat'                 => $resenhas->term_id,
		'orderby'             => 'rand',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
	];

	$tiers     = [];
	$genre_ids = taxonomy_exists('uf_genre') ? wp_get_post_terms($post->ID, 'uf_genre', ['fields' => 'ids']) : [];
	if (! is_wp_error($genre_ids) && ! empty($genre_ids)) {
		$tiers[] = [
			'tax_query' => [
				[
					'taxonomy' => 'uf_genre',
					'field'    => 'term_id',
					'terms'    => $genre_ids,
				],
			],
		];
	}
	$tiers[] = ['author' => $post->post_author];
	$tiers[] = [];

	$picked = [];
	foreach ($tiers as $extra_args) {
		if (count($picked) >= $count) {
			break;
		}
		// Over-fetch and drop repeats here rather than with post__not_in.
		$candidates = get_posts(array_merge($base_args, $extra_args, [
			'posts_per_page' => $count * 2 + count($picked) + 1,
		]));
		$picked = uf_add_related_candidates($picked, $candidates, $post->ID, $count);
	}

	return array_values($picked);
}

/**
 * Related stories for any post other than a review.
 *
 * @param WP_Post   $post
 * @param WP_Term[] $categories The post's categories.
 * @param int       $count
 * @return WP_Post[]
 */
function uf_get_related_stories($post, $categories, $count) {
	$base_args = [
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
		'orderby'             => 'date',
		'order'               => 'DESC',
	];

	$category_ids = array_map('intval', wp_list_pluck($categories, 'term_id'));
	$picked       = [];

	// 1. Posts that share tags. Each shared tag counts more the rarer it is
	// (an artist's tag beats a broad one like a city), a shared category adds
	// a little, and the newest wins among equals.
	$tags = wp_get_post_tags($post->ID);
	if (! is_wp_error($tags) && ! empty($tags)) {
		$tag_weights = [];
		foreach ($tags as $tag) {
			$tag_weights[(int) $tag->term_id] = 2 / log(2 + max(1, (int) $tag->count));
		}

		$candidates = get_posts($base_args + [
			'tag__in'        => array_keys($tag_weights),
			'posts_per_page' => 30,
		]);

		$scores = [];
		foreach ($candidates as $index => $candidate) {
			$score = 0;
			foreach (wp_get_post_tags($candidate->ID, ['fields' => 'ids']) as $tag_id) {
				$score += $tag_weights[(int) $tag_id] ?? 0;
			}
			$score += 0.5 * count(array_intersect($category_ids, array_map('intval', wp_get_post_categories($candidate->ID))));
			// Candidates come newest first, so the index breaks ties by date.
			$scores[$candidate->ID] = [$score, -$index];
		}
		usort($candidates, function ($a, $b) use ($scores) {
			return $scores[$b->ID] <=> $scores[$a->ID];
		});

		$picked = uf_add_related_candidates($picked, $candidates, $post->ID, $count);
	}

	// 2. Latest posts in the post's own categories.
	// 3. Latest posts in its section: parent categories, or the cultural
	//    categories together.
	// 4. Latest posts on the site.
	$section_ids = [];
	foreach ($categories as $category) {
		if ($category->parent) {
			$section_ids[] = (int) $category->parent;
		}
	}
	if (array_intersect(uf_get_related_cultural_slugs(), wp_list_pluck($categories, 'slug'))) {
		$cultural_ids = get_terms([
			'taxonomy'   => 'category',
			'slug'       => uf_get_related_cultural_slugs(),
			'fields'     => 'ids',
			'hide_empty' => false,
		]);
		if (! is_wp_error($cultural_ids)) {
			$section_ids = array_merge($section_ids, array_map('intval', $cultural_ids));
		}
	}
	$section_ids = array_values(array_diff(array_unique($section_ids), $category_ids));

	$tiers = [['category__in' => $category_ids]];
	if ($section_ids) {
		$tiers[] = ['category__in' => $section_ids];
	}
	$tiers[] = [];

	foreach ($tiers as $extra_args) {
		if (count($picked) >= $count) {
			break;
		}
		$candidates = get_posts(array_merge($base_args, $extra_args, [
			'posts_per_page' => $count + count($picked) + 1,
		]));
		$picked = uf_add_related_candidates($picked, $candidates, $post->ID, $count);
	}

	return array_values($picked);
}

/**
 * Add candidates to the picked posts, skipping the current post and repeats,
 * until there are $count.
 *
 * @param WP_Post[] $picked     Keyed by post ID.
 * @param WP_Post[] $candidates
 * @param int       $current_id
 * @param int       $count
 * @return WP_Post[] Keyed by post ID.
 */
function uf_add_related_candidates($picked, $candidates, $current_id, $count) {
	foreach ($candidates as $candidate) {
		if (count($picked) >= $count) {
			break;
		}
		if ((int) $candidate->ID === (int) $current_id || isset($picked[$candidate->ID])) {
			continue;
		}
		$picked[$candidate->ID] = $candidate;
	}
	return $picked;
}

/**
 * Start a new cache generation when a published post changes, so cached
 * blocks never list a deleted or unpublished story and pick up new ones.
 *
 * @param string  $new_status
 * @param string  $old_status
 * @param WP_Post $post
 */
function uf_bump_related_posts_cache($new_status, $old_status, $post) {
	if ($post->post_type !== 'post') {
		return;
	}
	if ($new_status !== 'publish' && $old_status !== 'publish') {
		return;
	}
	update_option('uf_related_posts_generation', (int) get_option('uf_related_posts_generation', 0) + 1, false);
}
add_action('transition_post_status', 'uf_bump_related_posts_cache', 10, 3);

/**
 * Deleting a published post without trashing it first.
 *
 * @param int $post_id
 */
function uf_bump_related_posts_cache_on_delete($post_id) {
	$post = get_post($post_id);
	if ($post && $post->post_type === 'post' && $post->post_status === 'publish') {
		uf_bump_related_posts_cache('trash', 'publish', $post);
	}
}
add_action('before_delete_post', 'uf_bump_related_posts_cache_on_delete');

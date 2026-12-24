<?php
/**
 * Plugin Name:       Editorial Desk
 * Description:       Album review queue and ranked story ideas (with attachments) for the editorial team, in two tabs.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Under Floripa
 * License:           GPL-2.0-or-later
 * Text Domain:       underfloripa-editorial
 *
 * Requires Advanced Custom Fields PRO (the attachments repeater).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class UF_Editorial_Desk {

	const ALBUM = 'ed_album';
	const STORY = 'ed_story';
	const RANK  = '_ed_rank'; // Stored sort value: 0 = late, 1-5 = priority, 99 = done.
	const CRON  = 'uf_editorial_refresh_priorities';

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register' ] );
		add_action( 'init', [ __CLASS__, 'exclude_stories_from_category_count' ], 20 );
		add_action( 'acf/init', [ __CLASS__, 'fields' ] );
		add_action( 'admin_notices', [ __CLASS__, 'acf_notice' ] );
		add_action( 'all_admin_notices', [ __CLASS__, 'tabs' ], 1 );

		// Albums: title is generated from Artist + Album name.
		add_filter( 'wp_insert_post_empty_content', [ __CLASS__, 'allow_empty_album' ], 10, 2 );
		add_filter( 'wp_insert_post_data', [ __CLASS__, 'album_title' ], 10, 2 );

		// Stories: keep the sort value fresh. ACF saves its fields on save_post
		// at priority 10 (after save_post_ed_story, which is too early here).
		// Every way of saving a story passes here, so each one has a sort
		// value, which the default order of the list needs.
		add_action( 'save_post', [ __CLASS__, 'story_saved' ], 20, 2 );
		add_action( self::CRON, [ __CLASS__, 'refresh_all' ] );

		// Only editors/admins can see and set priority and deadline.
		foreach ( [ 'field_ed_priority', 'field_ed_deadline' ] as $key ) {
			add_filter( 'acf/prepare_field/key=' . $key, [ __CLASS__, 'editors_only' ] );
			add_filter( 'acf/update_value/key=' . $key, [ __CLASS__, 'editors_only_value' ], 10, 3 );
		}

		// Admin UI.
		add_action( 'load-edit.php', [ __CLASS__, 'show_everyones_items' ] );
		add_filter( 'enter_title_here', [ __CLASS__, 'title_placeholder' ], 10, 2 );
		add_filter( 'manage_' . self::STORY . '_posts_columns', [ __CLASS__, 'story_columns' ] );
		add_action( 'manage_' . self::STORY . '_posts_custom_column', [ __CLASS__, 'story_column_content' ], 10, 2 );
		add_filter( 'manage_edit-' . self::STORY . '_sortable_columns', [ __CLASS__, 'story_sortable' ] );
		add_action( 'pre_get_posts', [ __CLASS__, 'story_order' ] );
		add_filter( 'manage_' . self::ALBUM . '_posts_columns', [ __CLASS__, 'album_columns' ] );
		add_action( 'manage_' . self::ALBUM . '_posts_custom_column', [ __CLASS__, 'album_column_content' ], 10, 2 );
	}

	/* ---------------------------------------------------------------
	 * Activation
	 * ------------------------------------------------------------- */

	public static function activate() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			$next = new DateTime( 'tomorrow 00:05', wp_timezone() );
			wp_schedule_event( $next->getTimestamp(), 'daily', self::CRON );
		}

		// 'init' has already run when a plugin is activated, so register the
		// post types here before giving existing stories a sort value.
		self::register();
		self::refresh_all();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/* ---------------------------------------------------------------
	 * Post types
	 * ------------------------------------------------------------- */

	public static function register() {
		register_post_type( self::ALBUM, [
			'labels'          => [
				'name'               => 'Albums to review',
				'singular_name'      => 'Album',
				'menu_name'          => 'Editorial Desk',
				'all_items'          => 'Reviews',
				'add_new'            => 'Add album',
				'add_new_item'       => 'Add album',
				'edit_item'          => 'Edit album',
				'search_items'       => 'Search albums',
				'not_found'          => 'No albums yet.',
				'not_found_in_trash' => 'Nothing in the trash.',
			],
			'public'          => false,
			'show_ui'         => true,
			'show_in_rest'    => false, // Classic editor: simpler for the team.
			'menu_icon'       => 'dashicons-playlist-audio',
			'menu_position'   => 3,
			'supports'        => [ 'author' ], // Author = who picked it.
			'capability_type' => 'post',
		] );

		register_post_type( self::STORY, [
			'labels'          => [
				'name'               => 'Story ideas',
				'singular_name'      => 'Story idea',
				'all_items'          => 'Stories',
				'add_new'            => 'Add story idea',
				'add_new_item'       => 'Add story idea',
				'edit_item'          => 'Edit story idea',
				'search_items'       => 'Search story ideas',
				'not_found'          => 'No story ideas yet.',
				'not_found_in_trash' => 'Nothing in the trash.',
			],
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=' . self::ALBUM,
			'show_in_rest'    => false,
			'supports'        => [ 'title', 'editor', 'author' ],
			'taxonomies'      => [ 'category' ],
			'capability_type' => 'post',
		] );
	}

	/**
	 * Story ideas share the site's categories, and WordPress would add them to
	 * each category's post count. Count without them.
	 */
	public static function exclude_stories_from_category_count() {
		$category = get_taxonomy( 'category' );
		if ( $category && empty( $category->update_count_callback ) ) {
			$category->update_count_callback = [ __CLASS__, 'count_categories' ];
		}
	}

	public static function count_categories( $terms, $taxonomy ) {
		$public              = clone $taxonomy;
		$public->object_type = array_diff( (array) $taxonomy->object_type, [ self::STORY ] );
		_update_post_term_count( $terms, $public );
	}

	/* ---------------------------------------------------------------
	 * Tabs
	 * ------------------------------------------------------------- */

	// Reviews | Stories, above both lists and their edit screens.
	public static function tabs() {
		$screen = get_current_screen();
		$tabs   = [
			self::ALBUM => 'Reviews',
			self::STORY => 'Stories',
		];
		if ( ! $screen || ! in_array( $screen->base, [ 'edit', 'post' ], true ) || ! isset( $tabs[ $screen->post_type ] ) ) {
			return;
		}

		echo '<nav class="nav-tab-wrapper" style="margin:12px 20px 0 2px" aria-label="Editorial Desk">';
		foreach ( $tabs as $type => $label ) {
			$current = $type === $screen->post_type;
			printf(
				'<a href="%s" class="nav-tab%s"%s>%s</a>',
				esc_url( admin_url( 'edit.php?post_type=' . $type ) ),
				$current ? ' nav-tab-active' : '',
				$current ? ' aria-current="page"' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';
	}

	// WordPress opens lists on "Mine" for people who can't edit others' posts.
	// The desk is shared, so open on "All" ("Mine" is still one click away).
	public static function show_everyones_items() {
		$type = isset( $_GET['post_type'] ) ? sanitize_key( $_GET['post_type'] ) : '';
		if ( in_array( $type, [ self::ALBUM, self::STORY ], true ) ) {
			$_REQUEST['all_posts'] = '1';
		}
	}

	/* ---------------------------------------------------------------
	 * Fields (ACF)
	 * ------------------------------------------------------------- */

	public static function acf_notice() {
		// The free ACF has no repeater field, so check for that and not just for ACF.
		if ( function_exists( 'acf_get_field_type' ) && acf_get_field_type( 'repeater' ) ) {
			return;
		}
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>Editorial Desk</strong> needs Advanced Custom Fields PRO to be active.</p></div>';
	}

	public static function fields() {
		acf_add_local_field_group( [
			'key'      => 'group_ed_album',
			'title'    => 'Album',
			'position' => 'acf_after_title',
			'fields'   => [
				[
					'key'      => 'field_ed_artist',
					'label'    => 'Artist',
					'name'     => 'ed_artist',
					'type'     => 'text',
					'required' => 1,
				],
				[
					'key'      => 'field_ed_album',
					'label'    => 'Album name',
					'name'     => 'ed_album',
					'type'     => 'text',
					'required' => 1,
				],
				[
					'key'          => 'field_ed_link',
					'label'        => 'Link',
					'name'         => 'ed_link',
					'type'         => 'url',
					'required'     => 1,
					'instructions' => 'Spotify, Bandcamp or Google Drive.',
				],
				[
					'key'          => 'field_ed_notes',
					'label'        => 'Release notes',
					'name'         => 'ed_notes',
					'type'         => 'wysiwyg',
					'tabs'         => 'visual',
					'media_upload' => 0,
					'instructions' => 'Optional. Paste the press release or any notes.',
				],
			],
			'location' => [ [ [ 'param' => 'post_type', 'operator' => '==', 'value' => self::ALBUM ] ] ],
		] );

		acf_add_local_field_group( [
			'key'      => 'group_ed_story',
			'title'    => 'Priority and attachments',
			'position' => 'normal',
			'fields'   => [
				[
					'key'           => 'field_ed_priority',
					'label'         => 'Priority',
					'name'          => 'ed_priority',
					'type'          => 'select',
					'default_value' => '3',
					'allow_null'    => 0,
					'choices'       => [
						'1' => '1 – Top priority',
						'2' => '2 – High',
						'3' => '3 – Normal',
						'4' => '4 – Low',
						'5' => '5 – Whenever',
					],
					'instructions'  => 'Editors only. Becomes 0 automatically when the deadline passes.',
				],
				[
					'key'            => 'field_ed_deadline',
					'label'          => 'Deadline',
					'name'           => 'ed_deadline',
					'type'           => 'date_picker',
					'display_format' => 'd/m/Y',
					'return_format'  => 'Ymd',
					'first_day'      => 1,
					'instructions'   => 'Optional. If it passes and the story is not done, priority drops to 0.',
				],
				[
					'key'     => 'field_ed_done',
					'label'   => 'Done',
					'name'    => 'ed_done',
					'type'    => 'true_false',
					'ui'      => 1,
					'message' => 'Published or no longer needed',
				],
				[
					'key'          => 'field_ed_materials',
					'label'        => 'Attachments',
					'name'         => 'ed_materials',
					'type'         => 'repeater',
					'layout'       => 'row',
					'button_label' => 'Add attachment',
					'collapsed'    => 'field_ed_mat_label',
					'instructions' => 'Uploaded files get a public address in the media library. For unreleased music, use a private link instead.',
					'sub_fields'   => [
						[
							'key'          => 'field_ed_mat_label',
							'label'        => 'Label',
							'name'         => 'label',
							'type'         => 'text',
							'instructions' => 'e.g. Press kit, Promo photo, Audio',
						],
						[
							'key'           => 'field_ed_mat_file',
							'label'         => 'File',
							'name'          => 'file',
							'type'          => 'file',
							'return_format' => 'array',
							'library'       => 'all',
						],
						[
							'key'   => 'field_ed_mat_link',
							'label' => 'Or link',
							'name'  => 'link',
							'type'  => 'url',
						],
					],
				],
			],
			'location' => [ [ [ 'param' => 'post_type', 'operator' => '==', 'value' => self::STORY ] ] ],
		] );
	}

	public static function editors_only( $field ) {
		return current_user_can( 'edit_others_posts' ) ? $field : false;
	}

	// Hiding a field does not stop a hand-made request, so keep the saved value too.
	public static function editors_only_value( $value, $post_id, $field ) {
		if ( current_user_can( 'edit_others_posts' ) || ! is_numeric( $post_id ) ) {
			return $value;
		}
		return metadata_exists( 'post', $post_id, $field['name'] ) ? get_post_meta( $post_id, $field['name'], true ) : null;
	}

	/* ---------------------------------------------------------------
	 * Albums
	 * ------------------------------------------------------------- */

	// The album screen has no title box, so WordPress must not treat it as "empty".
	public static function allow_empty_album( $is_empty, $postarr ) {
		return ( isset( $postarr['post_type'] ) && self::ALBUM === $postarr['post_type'] ) ? false : $is_empty;
	}

	public static function album_title( $data, $postarr ) {
		// Only the album being saved from its own edit screen (WordPress has checked the nonce).
		if (
			self::ALBUM !== $data['post_type']
			|| empty( $_POST['acf'] ) || ! is_array( $_POST['acf'] )
			|| empty( $_POST['post_ID'] ) || empty( $postarr['ID'] )
			|| (int) $_POST['post_ID'] !== (int) $postarr['ID']
		) {
			return $data;
		}

		$acf    = wp_unslash( $_POST['acf'] );
		$artist = isset( $acf['field_ed_artist'] ) ? sanitize_text_field( $acf['field_ed_artist'] ) : '';
		$album  = isset( $acf['field_ed_album'] ) ? sanitize_text_field( $acf['field_ed_album'] ) : '';
		$title  = implode( ' – ', array_filter( [ $artist, $album ], 'strlen' ) );
		if ( '' !== $title ) {
			$data['post_title'] = wp_slash( $title ); // wp_insert_post_data works on slashed data.
		}
		return $data;
	}

	public static function album_columns( $c ) {
		return [
			'cb'      => $c['cb'],
			'title'   => 'Artist – Album',
			'ed_link' => 'Link',
			'author'  => 'Picked by',
			'date'    => 'Added',
		];
	}

	public static function album_column_content( $col, $id ) {
		if ( 'ed_link' === $col ) {
			$url = get_post_meta( $id, 'ed_link', true );
			if ( $url ) {
				printf( '<a href="%s" target="_blank" rel="noopener">Open</a>', esc_url( $url ) );
			}
		}
	}

	/* ---------------------------------------------------------------
	 * Stories: priority logic
	 * ------------------------------------------------------------- */

	// 0 = late, 1-5 = chosen priority, 99 = done (sinks to the bottom).
	public static function calc( $post_id ) {
		if ( get_post_meta( $post_id, 'ed_done', true ) ) {
			return 99;
		}
		$deadline = get_post_meta( $post_id, 'ed_deadline', true ); // Ymd
		if ( $deadline && (int) $deadline < (int) current_time( 'Ymd' ) ) {
			return 0;
		}
		$p = (int) get_post_meta( $post_id, 'ed_priority', true );
		return ( $p >= 1 && $p <= 5 ) ? $p : 3;
	}

	public static function story_saved( $post_id, $post ) {
		if ( self::STORY === $post->post_type ) {
			self::update_rank( $post_id );
		}
	}

	public static function update_rank( $post_id ) {
		update_post_meta( $post_id, self::RANK, self::calc( $post_id ) );
	}

	public static function refresh_all() {
		$ids = get_posts( [
			'post_type'      => self::STORY,
			'post_status'    => [ 'publish', 'future', 'draft', 'pending', 'private', 'trash' ],
			'posts_per_page' => -1,
			'fields'         => 'ids',
		] );
		foreach ( $ids as $id ) {
			self::update_rank( $id );
		}
	}

	/* ---------------------------------------------------------------
	 * Stories: admin list
	 * ------------------------------------------------------------- */

	public static function title_placeholder( $text, $post ) {
		return self::STORY === $post->post_type ? 'Suggested title' : $text;
	}

	public static function story_columns( $c ) {
		return [
			'cb'                => $c['cb'],
			// Title first: on phones WordPress shows only the first column, and
			// anything placed before the title overlaps it.
			'title'             => 'Suggested title',
			'ed_rank'           => 'Priority',
			'taxonomy-category' => 'Category',
			'ed_deadline'       => 'Deadline',
			'ed_files'          => 'Files',
			'author'            => 'Added by',
		];
	}

	private static function badge( $text, $bg, $color = '#fff' ) {
		return sprintf(
			'<span style="display:inline-block;padding:2px 9px;border-radius:10px;color:%s;font-weight:600;background:%s">%s</span>',
			esc_attr( $color ),
			esc_attr( $bg ),
			esc_html( $text )
		);
	}

	public static function story_column_content( $col, $id ) {
		switch ( $col ) {
			case 'ed_rank':
				$r = self::calc( $id );
				if ( 99 === $r ) {
					echo self::badge( 'Done', '#646970' ); // phpcs:ignore WordPress.Security.EscapeOutput
				} elseif ( 0 === $r ) {
					echo self::badge( '0 · Late', '#d63638' ); // phpcs:ignore WordPress.Security.EscapeOutput
				} elseif ( $r <= 2 ) {
					echo self::badge( (string) $r, '#dba617', '#1d2327' ); // phpcs:ignore WordPress.Security.EscapeOutput
				} else {
					echo self::badge( (string) $r, '#2271b1' ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				break;
			case 'ed_deadline':
				$d = get_post_meta( $id, 'ed_deadline', true );
				if ( $d && 8 === strlen( $d ) ) {
					echo esc_html( substr( $d, 6, 2 ) . '/' . substr( $d, 4, 2 ) . '/' . substr( $d, 0, 4 ) );
				}
				break;
			case 'ed_files':
				$n = (int) get_post_meta( $id, 'ed_materials', true );
				echo $n ? esc_html( $n ) : '—';
				break;
		}
	}

	public static function story_sortable( $c ) {
		$c['ed_rank'] = [ 'ed_rank', false, 'Priority', 'Table ordered by priority.', 'asc' ];
		return $c;
	}

	// Default order: most urgent first (0, then 1-5, done last), oldest first within a level.
	public static function story_order( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || self::STORY !== $q->get( 'post_type' ) ) {
			return;
		}
		$orderby = $q->get( 'orderby' );
		if ( ! $orderby || 'ed_rank' === $orderby ) {
			$q->set( 'meta_key', self::RANK );
			$q->set( 'orderby', [ 'meta_value_num' => $q->get( 'order' ) ?: 'ASC', 'date' => 'ASC' ] );
		}
	}
}

UF_Editorial_Desk::init();

register_activation_hook( __FILE__, [ 'UF_Editorial_Desk', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'UF_Editorial_Desk', 'deactivate' ] );

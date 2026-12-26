<?php
/**
 * Plugin Name:       Editorial Desk
 * Description:       Album review queue, ranked story ideas and singles for the weekly column, in three tabs.
 * Version:           1.10.0
 * Requires at least: 6.3
 * Requires PHP:      8.1
 * Author:            Under Floripa
 * License:           GPL-2.0-or-later
 * Text Domain:       underfloripa-editorial
 * Domain Path:       /languages
 *
 * Requires Advanced Custom Fields PRO (the attachments repeater).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-uf-editorial-imap.php';
require_once __DIR__ . '/includes/class-uf-editorial-email-parser.php';
require_once __DIR__ . '/includes/class-uf-editorial-email-filter.php';
require_once __DIR__ . '/includes/class-uf-editorial-email.php';
require_once __DIR__ . '/includes/class-uf-editorial-draft.php';

final class UF_Editorial_Desk {

	const ALBUM  = 'ed_album';
	const STORY  = 'ed_story';
	const SINGLE = 'ed_single'; // Suggestions for the weekly "Singles Singulares" column.
	const TYPES  = [ self::ALBUM, self::STORY, self::SINGLE ];
	const CRON   = 'uf_editorial_refresh_priorities';

	// Stored sort value: -1 = back in the queue, 0 = late, 1-5 = priority,
	// 50 = album or single waiting (they have no priority), 99 = done.
	const RANK          = '_ed_rank';
	const RANK_RETURNED = -1;
	const RANK_WAITING  = 50;
	const RANK_DONE     = 99;

	// Days an item stays with a writer before it goes back to the queue.
	const ASSIGNMENT_DAYS = 7;
	const ASSIGNED_TO     = '_ed_assigned_to'; // Who the clock below is for.
	const ASSIGNED_AT     = '_ed_assigned_at'; // Timestamp.
	const RETURNED        = '_ed_returned';    // Timestamp, until someone else takes it.

	// Unfinished albums one person can have at a time.
	const MAX_ALBUMS = 3;

	const STATUSES = [ 'publish', 'future', 'draft', 'pending', 'private' ];

	// Bump when saved items need their sort value recalculated.
	const DATA_VERSION = '3';

	public static function init() {
		// Priority 0: before the post types, and before ACF loads the fields (init, 5).
		add_action( 'init', [ __CLASS__, 'load_translations' ], 0 );
		add_action( 'init', [ __CLASS__, 'register' ] );
		add_action( 'init', [ __CLASS__, 'exclude_stories_from_category_count' ], 20 );
		add_action( 'acf/init', [ __CLASS__, 'fields' ] );
		add_action( 'admin_notices', [ __CLASS__, 'acf_notice' ] );
		add_action( 'all_admin_notices', [ __CLASS__, 'tabs' ], 1 );

		// Albums: title is generated from Artist + Album name.
		add_filter( 'wp_insert_post_empty_content', [ __CLASS__, 'allow_empty_album' ], 10, 2 );
		add_filter( 'wp_insert_post_data', [ __CLASS__, 'album_title' ], 10, 2 );

		// Keep the sort value and the assignment clock fresh. ACF saves its fields
		// on save_post at priority 10 (after save_post_ed_story, which is too early
		// here). Every way of saving an item passes here, so each one has a sort
		// value, which the default order of the lists needs.
		add_action( 'save_post', [ __CLASS__, 'item_saved' ], 20, 2 );
		add_action( self::CRON, [ __CLASS__, 'refresh_all' ] );
		add_action( 'admin_init', [ __CLASS__, 'maybe_upgrade' ] );

		// Only editors/admins can see and set priority and deadline.
		foreach ( [ 'field_ed_priority', 'field_ed_deadline' ] as $key ) {
			add_filter( 'acf/prepare_field/key=' . $key, [ __CLASS__, 'editors_only' ] );
			add_filter( 'acf/update_value/key=' . $key, [ __CLASS__, 'editors_only_value' ], 10, 3 );
		}

		// Nobody gets more than MAX_ALBUMS. ACF checks the form in the browser when
		// publishing or updating, but not for "Save Draft", so the saved value is checked too.
		add_filter( 'acf/validate_value/key=field_ed_assignee', [ __CLASS__, 'validate_album_limit' ], 10, 2 );
		add_filter( 'acf/update_value/key=field_ed_assignee', [ __CLASS__, 'enforce_album_limit' ], 10, 2 );
		add_action( 'admin_notices', [ __CLASS__, 'album_limit_notice' ] );

		// Admin UI.
		add_action( 'load-edit.php', [ __CLASS__, 'show_everyones_items' ] );
		add_filter( 'enter_title_here', [ __CLASS__, 'title_placeholder' ], 10, 2 );
		add_filter( 'manage_' . self::STORY . '_posts_columns', [ __CLASS__, 'story_columns' ] );
		add_action( 'manage_' . self::STORY . '_posts_custom_column', [ __CLASS__, 'story_column_content' ], 10, 2 );
		add_filter( 'manage_edit-' . self::STORY . '_sortable_columns', [ __CLASS__, 'story_sortable' ] );
		add_action( 'pre_get_posts', [ __CLASS__, 'default_order' ] );
		add_filter( 'post_class', [ __CLASS__, 'returned_row_class' ], 10, 3 );
		add_action( 'admin_head', [ __CLASS__, 'styles' ] );
		add_action( 'wp_dashboard_setup', [ __CLASS__, 'add_dashboard_widget' ] );
		add_filter( 'manage_' . self::ALBUM . '_posts_columns', [ __CLASS__, 'album_columns' ] );
		add_action( 'manage_' . self::ALBUM . '_posts_custom_column', [ __CLASS__, 'album_column_content' ], 10, 2 );
		add_filter( 'manage_' . self::SINGLE . '_posts_columns', [ __CLASS__, 'single_columns' ] );
		add_action( 'manage_' . self::SINGLE . '_posts_custom_column', [ __CLASS__, 'album_column_content' ], 10, 2 );

		// Albums and singles share their fields.
		add_filter( 'acf/load_field/key=field_ed_album', [ __CLASS__, 'song_label' ] );
		add_action( 'add_meta_boxes', [ __CLASS__, 'hide_empty_attachments' ], 20, 2 ); // After ACF adds its boxes.
		add_action( 'edit_form_top', [ __CLASS__, 'show_moved_title' ] );

		// Moving items between the tabs.
		add_filter( 'post_row_actions', [ __CLASS__, 'move_row_actions' ], 10, 2 );
		add_action( 'post_submitbox_misc_actions', [ __CLASS__, 'move_links_in_form' ] );
		add_action( 'admin_post_uf_editorial_move', [ __CLASS__, 'handle_move' ] );
		foreach ( self::TYPES as $type ) {
			add_filter( 'bulk_actions-edit-' . $type, [ __CLASS__, 'move_bulk_actions' ] );
			add_filter( 'handle_bulk_actions-edit-' . $type, [ __CLASS__, 'handle_bulk_move' ], 10, 3 );
		}
		add_action( 'admin_notices', [ __CLASS__, 'move_notice' ] );

		// "Take this album": assigns it to whoever presses it and starts their draft.
		add_action( 'post_submitbox_misc_actions', [ __CLASS__, 'take_button_in_form' ] );
		add_action( 'admin_post_uf_editorial_take', [ __CLASS__, 'handle_take' ] );
		add_action( 'admin_notices', [ __CLASS__, 'take_notice' ] );
		add_filter( 'removable_query_args', [ __CLASS__, 'move_query_args' ] );
	}

	// Labels are English in the code, with Brazilian Portuguese in languages/.
	// Each person sees the language of their own WordPress profile.
	public static function load_translations() {
		load_plugin_textdomain( 'underfloripa-editorial', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}

	/* ---------------------------------------------------------------
	 * Activation
	 * ------------------------------------------------------------- */

	public static function activate() {
		// 'init' has already run when a plugin is activated, so register the
		// post types here before giving existing items a sort value.
		self::register();
		self::set_up();
	}

	// Updating a plugin does not run its activation hook, so do the same work
	// once on the first admin page after an update that needs it.
	public static function maybe_upgrade() {
		if ( self::DATA_VERSION !== get_option( 'uf_editorial_data_version' ) ) {
			self::set_up();
		}
	}

	private static function set_up() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			$next = new DateTime( 'tomorrow 00:05', wp_timezone() );
			wp_schedule_event( $next->getTimestamp(), 'daily', self::CRON );
		}

		// Left by the one-time clean-up of 1.9.0.
		delete_post_meta_by_key( '_ed_suggestion' );
		delete_post_meta_by_key( '_ed_suggestion_reason' );

		self::refresh_all();
		update_option( 'uf_editorial_data_version', self::DATA_VERSION );
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON );
		UF_Editorial_Email::unschedule();
	}

	/* ---------------------------------------------------------------
	 * Post types
	 * ------------------------------------------------------------- */

	public static function register() {
		register_post_type( self::ALBUM, [
			'labels'          => [
				'name'               => __( 'Albums to review', 'underfloripa-editorial' ),
				'singular_name'      => __( 'Album', 'underfloripa-editorial' ),
				'menu_name'          => __( 'Editorial Desk', 'underfloripa-editorial' ),
				'all_items'          => __( 'Reviews', 'underfloripa-editorial' ),
				'add_new'            => __( 'Add album', 'underfloripa-editorial' ),
				'add_new_item'       => __( 'Add album', 'underfloripa-editorial' ),
				'edit_item'          => __( 'Edit album', 'underfloripa-editorial' ),
				'search_items'       => __( 'Search albums', 'underfloripa-editorial' ),
				'not_found'          => __( 'No albums yet.', 'underfloripa-editorial' ),
				'not_found_in_trash' => __( 'Nothing in the trash.', 'underfloripa-editorial' ),
			],
			'public'          => false,
			'show_ui'         => true,
			'show_in_rest'    => false, // Classic editor: simpler for the team.
			'menu_icon'       => 'dashicons-playlist-audio',
			'menu_position'   => 3,
			// No title box (it is generated) and no Author box: the author is only
			// who added the item. Who works on it is the "Assigned to" field.
			'supports'        => false,
			'capability_type' => 'post',
		] );

		register_post_type( self::STORY, [
			'labels'          => [
				'name'               => __( 'Story ideas', 'underfloripa-editorial' ),
				'singular_name'      => __( 'Story idea', 'underfloripa-editorial' ),
				'all_items'          => __( 'Stories', 'underfloripa-editorial' ),
				'add_new'            => __( 'Add story idea', 'underfloripa-editorial' ),
				'add_new_item'       => __( 'Add story idea', 'underfloripa-editorial' ),
				'edit_item'          => __( 'Edit story idea', 'underfloripa-editorial' ),
				'search_items'       => __( 'Search story ideas', 'underfloripa-editorial' ),
				'not_found'          => __( 'No story ideas yet.', 'underfloripa-editorial' ),
				'not_found_in_trash' => __( 'Nothing in the trash.', 'underfloripa-editorial' ),
			],
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=' . self::ALBUM,
			'show_in_rest'    => false,
			'supports'        => [ 'title', 'editor' ],
			'taxonomies'      => [ 'category' ],
			'capability_type' => 'post',
		] );

		register_post_type( self::SINGLE, [
			'labels'          => [
				'name'               => __( 'Suggestions for Singles Singulares', 'underfloripa-editorial' ),
				'singular_name'      => __( 'Single', 'underfloripa-editorial' ),
				'all_items'          => __( 'Singles', 'underfloripa-editorial' ),
				'add_new'            => __( 'Add single', 'underfloripa-editorial' ),
				'add_new_item'       => __( 'Add single', 'underfloripa-editorial' ),
				'edit_item'          => __( 'Edit single', 'underfloripa-editorial' ),
				'search_items'       => __( 'Search singles', 'underfloripa-editorial' ),
				'not_found'          => __( 'No singles yet.', 'underfloripa-editorial' ),
				'not_found_in_trash' => __( 'Nothing in the trash.', 'underfloripa-editorial' ),
			],
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=' . self::ALBUM,
			'show_in_rest'    => false,
			'supports'        => false, // As with albums, the title is generated.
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

	public static function tab_labels() {
		return [
			self::ALBUM  => __( 'Reviews', 'underfloripa-editorial' ),
			self::STORY  => __( 'Stories', 'underfloripa-editorial' ),
			self::SINGLE => __( 'Singles', 'underfloripa-editorial' ),
		];
	}

	// Reviews | Stories | Singles, above the lists and their edit screens.
	public static function tabs() {
		$screen = get_current_screen();
		$tabs   = self::tab_labels();
		if ( ! $screen || ! in_array( $screen->base, [ 'edit', 'post' ], true ) || ! isset( $tabs[ $screen->post_type ] ) ) {
			return;
		}

		printf( '<nav class="nav-tab-wrapper" style="margin:12px 20px 0 2px" aria-label="%s">', esc_attr__( 'Editorial Desk', 'underfloripa-editorial' ) );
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
		if ( in_array( $type, self::TYPES, true ) ) {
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
		printf(
			'<div class="notice notice-error"><p><strong>%s</strong>: %s</p></div>',
			esc_html__( 'Editorial Desk', 'underfloripa-editorial' ),
			esc_html__( 'this plugin needs Advanced Custom Fields PRO to be active.', 'underfloripa-editorial' )
		);
	}

	public static function fields() {
		self::assignee_field_group();

		acf_add_local_field_group( [
			'key'      => 'group_ed_album',
			'title'    => __( 'Release', 'underfloripa-editorial' ),
			'position' => 'acf_after_title',
			'fields'   => [
				[
					'key'      => 'field_ed_artist',
					'label'    => __( 'Artist', 'underfloripa-editorial' ),
					'name'     => 'ed_artist',
					'type'     => 'text',
					'required' => 1,
				],
				[
					'key'      => 'field_ed_album',
					'label'    => __( 'Album name', 'underfloripa-editorial' ),
					'name'     => 'ed_album',
					'type'     => 'text',
					'required' => 1,
				],
				[
					'key'          => 'field_ed_link',
					'label'        => __( 'Link', 'underfloripa-editorial' ),
					'name'         => 'ed_link',
					'type'         => 'url',
					'required'     => 1,
					'instructions' => __( 'Spotify, Bandcamp or Google Drive.', 'underfloripa-editorial' ),
				],
				[
					'key'          => 'field_ed_notes',
					'label'        => __( 'Release notes', 'underfloripa-editorial' ),
					'name'         => 'ed_notes',
					'type'         => 'wysiwyg',
					'tabs'         => 'visual',
					'media_upload' => 0,
					'instructions' => __( 'Optional. Paste the press release or any notes.', 'underfloripa-editorial' ),
				],
				[
					'key'     => 'field_ed_album_done',
					'label'   => __( 'Done', 'underfloripa-editorial' ),
					'name'    => 'ed_done',
					'type'    => 'true_false',
					'ui'      => 1,
					'message' => __( 'Published or no longer needed', 'underfloripa-editorial' ),
				],
			],
			'location' => self::location( self::ALBUM, self::SINGLE ),
		] );

		acf_add_local_field_group( [
			'key'      => 'group_ed_story',
			'title'    => __( 'Priority', 'underfloripa-editorial' ),
			'position' => 'normal',
			'fields'   => [
				[
					'key'           => 'field_ed_priority',
					'label'         => __( 'Priority', 'underfloripa-editorial' ),
					'name'          => 'ed_priority',
					'type'          => 'select',
					'default_value' => '3',
					'allow_null'    => 0,
					'choices'       => [
						'1' => __( '1 – Top priority', 'underfloripa-editorial' ),
						'2' => __( '2 – High', 'underfloripa-editorial' ),
						'3' => __( '3 – Normal', 'underfloripa-editorial' ),
						'4' => __( '4 – Low', 'underfloripa-editorial' ),
						'5' => __( '5 – Whenever', 'underfloripa-editorial' ),
					],
					'instructions'  => __( 'Editors only. Becomes 0 automatically when the deadline passes.', 'underfloripa-editorial' ),
				],
				[
					'key'            => 'field_ed_deadline',
					'label'          => __( 'Deadline', 'underfloripa-editorial' ),
					'name'           => 'ed_deadline',
					'type'           => 'date_picker',
					'display_format' => 'd/m/Y',
					'return_format'  => 'Ymd',
					'first_day'      => 1,
					'instructions'   => __( 'Optional. If it passes and the story is not done, priority drops to 0.', 'underfloripa-editorial' ),
				],
				[
					'key'     => 'field_ed_done',
					'label'   => __( 'Done', 'underfloripa-editorial' ),
					'name'    => 'ed_done',
					'type'    => 'true_false',
					'ui'      => 1,
					'message' => __( 'Published or no longer needed', 'underfloripa-editorial' ),
				],
			],
			'location' => self::location( self::STORY ),
		] );

		// On albums and singles only when they came with some (see hide_empty_attachments()).
		acf_add_local_field_group( [
			'key'        => 'group_ed_materials',
			'title'      => __( 'Attachments', 'underfloripa-editorial' ),
			'position'   => 'normal',
			'menu_order' => 1,
			'fields'     => [
				[
					'key'          => 'field_ed_materials',
					'label'        => __( 'Attachments', 'underfloripa-editorial' ),
					'name'         => 'ed_materials',
					'type'         => 'repeater',
					'layout'       => 'row',
					'button_label' => __( 'Add attachment', 'underfloripa-editorial' ),
					'collapsed'    => 'field_ed_mat_label',
					'instructions' => __( 'Uploaded files get a public address in the media library. For unreleased music, use a private link instead.', 'underfloripa-editorial' ),
					'sub_fields'   => [
						[
							'key'          => 'field_ed_mat_label',
							'label'        => __( 'Label', 'underfloripa-editorial' ),
							'name'         => 'label',
							'type'         => 'text',
							'instructions' => __( 'e.g. Press kit, Promo photo, Audio', 'underfloripa-editorial' ),
						],
						[
							'key'           => 'field_ed_mat_file',
							'label'         => __( 'File', 'underfloripa-editorial' ),
							'name'          => 'file',
							'type'          => 'file',
							'return_format' => 'array',
							'library'       => 'all',
						],
						[
							'key'   => 'field_ed_mat_link',
							'label' => __( 'Or link', 'underfloripa-editorial' ),
							'name'  => 'link',
							'type'  => 'url',
						],
					],
				],
			],
			'location'   => self::location( ...self::TYPES ),
		] );
	}

	// ACF location rules: any of these post types.
	private static function location( ...$types ) {
		return array_map( static function ( $type ) {
			return [ [ 'param' => 'post_type', 'operator' => '==', 'value' => $type ] ];
		}, $types );
	}

	// The post type of the item on the screen, or being checked or saved from its form.
	private static function type_in_form() {
		$post_id = isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- only picks a label.
		if ( $post_id ) {
			return get_post_type( $post_id );
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen ? $screen->post_type : '';
	}

	public static function song_label( $field ) {
		if ( self::SINGLE === self::type_in_form() ) {
			$field['label'] = __( 'Song name', 'underfloripa-editorial' );
		}
		return $field;
	}

	public static function hide_empty_attachments( $type, $post ) {
		if ( in_array( $type, [ self::ALBUM, self::SINGLE ], true ) && ! (int) get_post_meta( $post->ID, 'ed_materials', true ) ) {
			remove_meta_box( 'acf-group_ed_materials', $type, 'normal' );
		}
	}

	// Who works on an item. Starts empty, whoever adds the item.
	private static function assignee_field_group() {
		acf_add_local_field_group( [
			'key'      => 'group_ed_assignee',
			'title'    => __( 'Assignment', 'underfloripa-editorial' ),
			'position' => 'side',
			'fields'   => [
				[
					'key'           => 'field_ed_assignee',
					'label'         => __( 'Assigned to', 'underfloripa-editorial' ),
					'name'          => 'ed_assignee',
					'type'          => 'user',
					'role'          => [ 'administrator', 'editor', 'author', 'contributor' ],
					'allow_null'    => 1,
					'multiple'      => 0,
					'return_format' => 'id',
					'instructions'  => __( 'Leave empty until someone takes it. If the item is not done in 7 days, it goes back to unassigned at the top of the list. Each person can have up to 3 unfinished albums.', 'underfloripa-editorial' ),
				],
			],
			'location' => self::location( ...self::TYPES ),
		] );
	}

	// "Assigned to" column in every list.
	private static function assignee_column( $id ) {
		$user = get_userdata( (int) get_post_meta( $id, 'ed_assignee', true ) );
		if ( $user ) {
			echo '<strong>' . esc_html( $user->display_name ) . '</strong>';
			$since = (int) get_post_meta( $id, self::ASSIGNED_AT, true );
			if ( $since && ! get_post_meta( $id, 'ed_done', true ) ) {
				/* translators: %s: day and month, for example 31/12. */
				$until = sprintf( __( 'until %s', 'underfloripa-editorial' ), wp_date( 'd/m', $since + self::ASSIGNMENT_DAYS * DAY_IN_SECONDS ) );
				echo '<br><span style="color:#646970">' . esc_html( $until ) . '</span>';
			}
		} else {
			echo '<span style="color:#646970">' . esc_html__( 'Unassigned', 'underfloripa-editorial' ) . '</span>';
		}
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
	 * Albums and singles
	 * ------------------------------------------------------------- */

	// Their screens have no title box, so WordPress must not treat them as "empty".
	public static function allow_empty_album( $is_empty, $postarr ) {
		return in_array( $postarr['post_type'] ?? '', [ self::ALBUM, self::SINGLE ], true ) ? false : $is_empty;
	}

	public static function album_title( $data, $postarr ) {
		// Only the item being saved from its own edit screen (WordPress has checked the nonce).
		if (
			! in_array( $data['post_type'], [ self::ALBUM, self::SINGLE ], true )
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

	// Uses the sort value and not ed_done: while an album is being saved, the sort
	// value still says whether it was done before.
	private static function holds_album( $post_id, $user_id ) {
		return $user_id
			&& (int) get_post_meta( $post_id, 'ed_assignee', true ) === $user_id
			&& (int) get_post_meta( $post_id, self::RANK, true ) !== self::RANK_DONE;
	}

	// Whether saving this album from its edit screen would give the person one too
	// many. Albums they already have stay with them, even above the limit.
	private static function is_over_album_limit( $post_id, $user_id ) {
		$done = ! empty( $_POST['acf']['field_ed_album_done'] ); // phpcs:ignore WordPress.Security.NonceVerification -- checked by WordPress and ACF.
		if ( ! $user_id || $done || self::ALBUM !== get_post_type( $post_id ) || self::holds_album( $post_id, $user_id ) ) {
			return false;
		}
		return self::has_max_albums( $user_id, $post_id );
	}

	private static function has_max_albums( $user_id, $except_id ) {
		$assigned = get_posts( [
			'post_type'      => self::ALBUM,
			'post_status'    => self::STATUSES,
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'post__not_in'   => [ $except_id ],
			'meta_key'       => 'ed_assignee',
			'meta_value'     => $user_id,
		] );
		$open = array_filter( $assigned, static function ( $id ) use ( $user_id ) {
			return self::holds_album( $id, $user_id );
		} );
		return count( $open ) >= self::MAX_ALBUMS;
	}

	private static function album_limit_message( $user_id ) {
		$user = get_userdata( $user_id );
		/* translators: 1: person's name, 2: number of albums. */
		return sprintf( __( '%1$s already has %2$d unfinished albums. Mark one as done or choose someone else.', 'underfloripa-editorial' ), $user ? $user->display_name : '', self::MAX_ALBUMS );
	}

	public static function validate_album_limit( $valid, $value ) {
		$post_id = isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked by ACF.
		return true === $valid && self::is_over_album_limit( $post_id, (int) $value ) ? self::album_limit_message( (int) $value ) : $valid;
	}

	public static function enforce_album_limit( $value, $post_id ) {
		if ( ! is_numeric( $post_id ) || ! self::is_over_album_limit( (int) $post_id, (int) $value ) ) {
			return $value;
		}
		set_transient( 'uf_editorial_album_limit_' . get_current_user_id(), (int) $value, MINUTE_IN_SECONDS );
		// Leave the album with whoever has it, or unassigned.
		$current = (int) get_post_meta( $post_id, 'ed_assignee', true );
		return self::holds_album( $post_id, $current ) ? $current : '';
	}

	public static function album_limit_notice() {
		$key     = 'uf_editorial_album_limit_' . get_current_user_id();
		$refused = (int) get_transient( $key );
		if ( $refused ) {
			delete_transient( $key );
			printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( self::album_limit_message( $refused ) ) );
		}
	}

	public static function album_columns( $c ) {
		return [
			'cb'          => $c['cb'],
			'title'       => __( 'Artist – Album', 'underfloripa-editorial' ),
			'ed_rank'     => __( 'Status', 'underfloripa-editorial' ),
			'ed_link'     => __( 'Link', 'underfloripa-editorial' ),
			'ed_assignee' => __( 'Assigned to', 'underfloripa-editorial' ),
			'author'      => __( 'Added by', 'underfloripa-editorial' ),
			'date'        => __( 'Added', 'underfloripa-editorial' ),
		];
	}

	public static function single_columns( $c ) {
		return array_merge( self::album_columns( $c ), [ 'title' => __( 'Artist – Song', 'underfloripa-editorial' ) ] );
	}

	public static function album_column_content( $col, $id ) {
		if ( 'ed_rank' === $col ) {
			echo self::rank_badge( self::calc( $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( 'ed_assignee' === $col ) {
			self::assignee_column( $id );
			$button = self::take_button( $id );
			echo $button ? '<br>' . $button : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in take_button().
		} elseif ( 'ed_link' === $col ) {
			$url = get_post_meta( $id, 'ed_link', true );
			if ( $url ) {
				printf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $url ), esc_html__( 'Open', 'underfloripa-editorial' ) );
			}
		}
	}

	/* ---------------------------------------------------------------
	 * Priority logic and the 7-day assignment
	 * ------------------------------------------------------------- */

	// The sort value (see RANK): back in the queue first, done last.
	public static function calc( $post_id ) {
		if ( get_post_meta( $post_id, 'ed_done', true ) ) {
			return self::RANK_DONE;
		}

		// Back in the queue: until someone takes it, or an editor lowers the priority.
		$is_story = self::STORY === get_post_type( $post_id );
		$p        = (int) get_post_meta( $post_id, 'ed_priority', true );
		if (
			get_post_meta( $post_id, self::RETURNED, true )
			&& ! get_post_meta( $post_id, 'ed_assignee', true )
			&& ( ! $is_story || 1 === $p )
		) {
			return self::RANK_RETURNED;
		}
		if ( ! $is_story ) {
			return self::RANK_WAITING;
		}

		$deadline = get_post_meta( $post_id, 'ed_deadline', true ); // Ymd
		if ( $deadline && (int) $deadline < (int) current_time( 'Ymd' ) ) {
			return 0;
		}
		return ( $p >= 1 && $p <= 5 ) ? $p : 3;
	}

	public static function item_saved( $post_id, $post ) {
		if ( in_array( $post->post_type, self::TYPES, true ) ) {
			self::track_assignment( $post_id );
			self::update_rank( $post_id );
		}
	}

	// Start the clock when the assigned person changes. Saving the item again
	// with the same person does not restart it.
	private static function track_assignment( $post_id ) {
		$assignee = (int) get_post_meta( $post_id, 'ed_assignee', true );
		if ( ! $assignee ) {
			delete_post_meta( $post_id, self::ASSIGNED_TO );
			delete_post_meta( $post_id, self::ASSIGNED_AT );
			return;
		}

		delete_post_meta( $post_id, self::RETURNED );
		if (
			(int) get_post_meta( $post_id, self::ASSIGNED_TO, true ) !== $assignee
			|| ! get_post_meta( $post_id, self::ASSIGNED_AT, true )
		) {
			update_post_meta( $post_id, self::ASSIGNED_TO, $assignee );
			update_post_meta( $post_id, self::ASSIGNED_AT, time() );
		}
	}

	// Not done in 7 days: unassign the item and send it to the top of the list.
	private static function maybe_return_to_queue( $post_id ) {
		$since = (int) get_post_meta( $post_id, self::ASSIGNED_AT, true );
		if (
			! $since
			|| time() - $since < self::ASSIGNMENT_DAYS * DAY_IN_SECONDS
			|| get_post_meta( $post_id, 'ed_done', true )
		) {
			return;
		}

		update_post_meta( $post_id, 'ed_assignee', '' );
		delete_post_meta( $post_id, self::ASSIGNED_TO );
		delete_post_meta( $post_id, self::ASSIGNED_AT );
		update_post_meta( $post_id, self::RETURNED, time() );
		if ( self::STORY === get_post_type( $post_id ) ) {
			update_post_meta( $post_id, 'ed_priority', '1' );
		}
	}

	public static function update_rank( $post_id ) {
		update_post_meta( $post_id, self::RANK, self::calc( $post_id ) );
	}

	// Runs every night: assignments that ran out, then every sort value.
	public static function refresh_all() {
		$ids = get_posts( [
			'post_type'      => self::TYPES,
			'post_status'    => array_merge( self::STATUSES, [ 'trash' ] ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
		] );
		foreach ( $ids as $id ) {
			self::track_assignment( $id ); // Starts the clock for items assigned before 1.2.0.
			if ( 'trash' !== get_post_status( $id ) ) {
				self::maybe_return_to_queue( $id );
			}
			self::update_rank( $id );
		}
	}

	/* ---------------------------------------------------------------
	 * Stories: admin list
	 * ------------------------------------------------------------- */

	public static function title_placeholder( $text, $post ) {
		return self::STORY === $post->post_type ? __( 'Suggested title', 'underfloripa-editorial' ) : $text;
	}

	public static function story_columns( $c ) {
		return [
			'cb'                => $c['cb'],
			// Title first: on phones WordPress shows only the first column, and
			// anything placed before the title overlaps it.
			'title'             => __( 'Suggested title', 'underfloripa-editorial' ),
			'ed_rank'           => __( 'Priority', 'underfloripa-editorial' ),
			'ed_assignee'       => __( 'Assigned to', 'underfloripa-editorial' ),
			'taxonomy-category' => __( 'Category', 'underfloripa-editorial' ),
			'ed_deadline'       => __( 'Deadline', 'underfloripa-editorial' ),
			'ed_files'          => __( 'Files', 'underfloripa-editorial' ),
			'author'            => __( 'Added by', 'underfloripa-editorial' ),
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

	// Escaped HTML for a sort value.
	private static function rank_badge( $rank ) {
		if ( self::RANK_DONE === $rank ) {
			return self::badge( __( 'Done', 'underfloripa-editorial' ), '#646970' );
		}
		if ( self::RANK_WAITING== $rank ) {
			return '—';
		}
		if ( self::RANK_RETURNED === $rank ) {
			return '<span class="uf-ed-returned-badge">' . esc_html__( 'Back in the queue', 'underfloripa-editorial' ) . '</span>';
		}
		if ( 0 === $rank ) {
			return self::badge( __( '0 · Late', 'underfloripa-editorial' ), '#d63638' );
		}
		return $rank <= 2 ? self::badge( (string) $rank, '#dba617', '#1d2327' ) : self::badge( (string) $rank, '#2271b1' );
	}

	// Colour the whole row of an item that came back to the queue.
	public static function returned_row_class( $classes, $class, $post_id ) {
		if (
			is_admin()
			&& in_array( get_post_type( $post_id ), self::TYPES, true )
			&& self::RANK_RETURNED === self::calc( $post_id )
		) {
			$classes[] = 'uf-ed-returned';
		}
		return $classes;
	}

	public static function styles() {
		$screen = get_current_screen();
		if ( ! $screen || ! ( 'dashboard' === $screen->base || in_array( $screen->post_type, self::TYPES, true ) ) ) {
			return;
		}
		?>
		<style>
			.uf-ed-returned-badge { display: inline-block; padding: 3px 10px; border-radius: 3px; background: #e60073; color: #fff; font-weight: 700; text-transform: uppercase; }
			.wp-list-table tr.uf-ed-returned, .uf-ed-list li.uf-ed-returned { background: #ffe3f0; box-shadow: inset 5px 0 0 #e60073; }
			#uf_editorial_desk h3 { margin: 0 0 4px; font-weight: 600; }
			.uf-ed-list { margin: 0 0 16px; }
			.uf-ed-list li { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; margin: 0; padding: 8px 10px; border-bottom: 1px solid #f0f0f1; }
			.uf-ed-list .uf-ed-title { flex: 1 1 180px; font-weight: 600; }
			.uf-ed-list .uf-ed-meta { flex-basis: 100%; color: #646970; }
		</style>
		<?php
	}

	public static function story_column_content( $col, $id ) {
		switch ( $col ) {
			case 'ed_rank':
				echo self::rank_badge( self::calc( $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'ed_assignee':
				self::assignee_column( $id );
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
		$c['ed_rank'] = [ 'ed_rank', false, __( 'Priority', 'underfloripa-editorial' ), __( 'Table ordered by priority.', 'underfloripa-editorial' ), 'asc' ];
		return $c;
	}

	// Default order: most urgent first, done last. Within a level, stories go
	// oldest first, albums and singles newest first.
	public static function default_order( $q ) {
		$type = $q->get( 'post_type' );
		if ( ! is_admin() || ! $q->is_main_query() || ! in_array( $type, self::TYPES, true ) ) {
			return;
		}
		$orderby = $q->get( 'orderby' );
		if ( ! $orderby || 'ed_rank' === $orderby ) {
			$q->set( 'meta_key', self::RANK );
			$q->set( 'orderby', [ 'meta_value_num' => $q->get( 'order' ) ?: 'ASC', 'date' => self::STORY === $type ? 'ASC' : 'DESC' ] );
		}
	}

	/* ---------------------------------------------------------------
	 * Moving items between the tabs
	 * ------------------------------------------------------------- */

	/**
	 * Changes an item's type, keeping its text, link, attachments, assigned person,
	 * author and date.
	 *
	 * @return string 'moved', 'unassigned' (moved, but its writer already has MAX_ALBUMS) or 'skipped'.
	 */
	private static function move( $post_id, $to ) {
		$post = get_post( $post_id );
		if (
			! $post
			|| ! in_array( $post->post_type, self::TYPES, true )
			|| ! in_array( $to, self::TYPES, true )
			|| $to === $post->post_type
			|| 'trash' === $post->post_status
			|| ! current_user_can( 'edit_post', $post_id )
			|| wp_check_post_lock( $post_id ) // Someone else has it open.
		) {
			return 'skipped';
		}

		$result  = 'moved';
		$rank    = self::calc( $post_id );
		$changes = [ 'ID' => $post_id, 'post_type' => $to ];

		// Stories keep their text in the post, albums and singles in the notes field.
		if ( self::STORY === $post->post_type ) {
			update_post_meta( $post_id, 'ed_notes', wp_slash( $post->post_content ) );
			$changes['post_content'] = '';
			if ( ! get_post_meta( $post_id, 'ed_link', true ) ) {
				update_post_meta( $post_id, 'ed_link', wp_slash( self::find_music_link( $post->post_content, self::attachment_links( $post_id ) ) ) );
			}
		} elseif ( self::STORY === $to ) {
			$text = (string) get_post_meta( $post_id, 'ed_notes', true );
			$link = (string) get_post_meta( $post_id, 'ed_link', true );
			if ( '' !== $link && ! str_contains( html_entity_decode( $text ), $link ) ) {
				$text = sprintf( '<p><a href="%1$s">%2$s</a></p>', esc_url( $link ), esc_html( $link ) ) . "\n" . $text;
			}
			$changes['post_content'] = wp_slash( $text );
		}

		// Keep the "back in the queue" highlight only if it is showing now.
		if ( self::RANK_RETURNED !== $rank ) {
			delete_post_meta( $post_id, self::RETURNED );
		} elseif ( self::STORY === $to ) {
			update_post_meta( $post_id, 'ed_priority', '1' );
		}

		$assignee = (int) get_post_meta( $post_id, 'ed_assignee', true );
		if ( self::ALBUM === $to && $assignee && self::RANK_DONE !== $rank && self::has_max_albums( $assignee, $post_id ) ) {
			update_post_meta( $post_id, 'ed_assignee', '' );
			$result = 'unassigned';
		}

		return wp_update_post( $changes ) ? $result : 'skipped'; // Also updates the sort value, in item_saved().
	}

	private static function attachment_links( $post_id ) {
		$links = [];
		for ( $i = 0, $n = (int) get_post_meta( $post_id, 'ed_materials', true ); $i < $n; $i++ ) {
			$links[] = (string) get_post_meta( $post_id, "ed_materials_{$i}_link", true );
		}
		return $links;
	}

	// The first streaming or download link in a text, for the Link field.
	public static function find_music_link( $html, array $more_links = [] ) {
		preg_match_all( '~https?://[^\s"\'<>]+~i', $html, $found );
		$urls = array_merge( array_map( 'html_entity_decode', $found[0] ), $more_links );

		// Best first. Only links to a release, not to an artist's profile.
		$sites = [
			'open\.spotify\.com/(intl-\w+/)?(album|track|prerelease)/',
			'([\w-]+\.)?bandcamp\.com/(album|track)/',
			'(www\.|m\.|music\.)?youtube\.com/(watch|playlist|shorts)',
			'youtu\.be/',
			'(on\.)?soundcloud\.com/[^/]+/[^/]+',
			'music\.apple\.com/.*/(album|song)/',
			'(www\.)?deezer\.com/(\w+/)?(album|track)/',
			'(drive\.google|(www\.)?dropbox)\.com/',
		];
		foreach ( $sites as $site ) {
			foreach ( $urls as $url ) {
				if ( preg_match( '~^https?://' . $site . '~i', $url ) ) {
					return esc_url_raw( rtrim( $url, '.,;)' ) );
				}
			}
		}
		return '';
	}

	// Action labels for the other tabs, keyed by post type.
	private static function move_labels( $from ) {
		$labels = [
			self::SINGLE => __( 'Move to Singles', 'underfloripa-editorial' ),
			self::ALBUM  => __( 'Move to Reviews', 'underfloripa-editorial' ),
			self::STORY  => __( 'Move to Stories', 'underfloripa-editorial' ),
		];
		unset( $labels[ $from ] );
		return $labels;
	}

	private static function move_links( $post ) {
		$links = [];
		foreach ( self::move_labels( $post->post_type ) as $to => $label ) {
			$url = admin_url( 'admin-post.php?action=uf_editorial_move&post=' . $post->ID . '&to=' . $to );

			$links[ 'uf_move_' . $to ] = sprintf( '<a href="%s">%s</a>', esc_url( wp_nonce_url( $url, 'uf_editorial_move_' . $post->ID ) ), esc_html( $label ) );
		}
		return $links;
	}

	private static function can_move( $post ) {
		return in_array( $post->post_type, self::TYPES, true )
			&& ! in_array( $post->post_status, [ 'trash', 'auto-draft' ], true )
			&& current_user_can( 'edit_post', $post->ID );
	}

	public static function move_row_actions( $actions, $post ) {
		return self::can_move( $post ) ? $actions + self::move_links( $post ) : $actions;
	}

	// In the Publish box, for whoever opened the item to read it first.
	public static function move_links_in_form( $post ) {
		if ( self::can_move( $post ) ) {
			echo '<div class="misc-pub-section">' . implode( ' | ', self::move_links( $post ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in move_links().
		}
	}

	public static function move_bulk_actions( $actions ) {
		$screen = get_current_screen();
		if ( ! $screen || 'trash' === ( $_REQUEST['post_status'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- only hides options.
			return $actions;
		}
		foreach ( self::move_labels( $screen->post_type ) as $to => $label ) {
			$actions[ 'uf_move_' . $to ] = $label;
		}
		return $actions;
	}

	public static function handle_move() {
		$post_id = absint( $_GET['post'] ?? 0 );
		check_admin_referer( 'uf_editorial_move_' . $post_id );
		$to   = sanitize_key( $_GET['to'] ?? '' );
		$back = wp_get_referer() ?: admin_url( 'edit.php?post_type=' . self::STORY );
		wp_safe_redirect( self::move_all( [ $post_id ], $to, $back ) );
		exit;
	}

	// WordPress has checked the nonce of the list's form.
	public static function handle_bulk_move( $redirect, $action, $ids ) {
		return str_starts_with( $action, 'uf_move_' )
			? self::move_all( array_map( 'absint', $ids ), substr( $action, strlen( 'uf_move_' ) ), $redirect )
			: $redirect;
	}

	// Moves the items and returns the address to go back to, with the result for the notice.
	private static function move_all( $ids, $to, $redirect ) {
		$count = [ 'moved' => 0, 'unassigned' => 0, 'skipped' => 0 ];
		foreach ( $ids as $id ) {
			$count[ self::move( $id, $to ) ]++;
		}
		return add_query_arg( [
			'uf_moved_to'   => $to,
			'uf_moved'      => $count['moved'] + $count['unassigned'],
			'uf_unassigned' => $count['unassigned'],
			'uf_skipped'    => $count['skipped'],
		], remove_query_arg( [ 'message' ], $redirect ) );
	}

	public static function move_query_args( $args ) {
		return array_merge( $args, [ 'uf_moved_to', 'uf_moved', 'uf_unassigned', 'uf_skipped', 'uf_take' ] );
	}

	public static function move_notice() {
		// phpcs:disable WordPress.Security.NonceVerification -- only shows a message.
		$to     = sanitize_key( $_GET['uf_moved_to'] ?? '' );
		$labels = self::tab_labels();
		$screen = get_current_screen();
		if ( ! isset( $labels[ $to ] ) || ! $screen || ! in_array( $screen->post_type, self::TYPES, true ) ) {
			return;
		}
		$moved      = absint( $_GET['uf_moved'] ?? 0 );
		$unassigned = absint( $_GET['uf_unassigned'] ?? 0 );
		$skipped    = absint( $_GET['uf_skipped'] ?? 0 );
		// phpcs:enable

		$text = [];
		if ( $moved ) {
			/* translators: 1: number of items, 2: tab name. */
			$text[] = sprintf( _n( '%1$d item moved to %2$s.', '%1$d items moved to %2$s.', $moved, 'underfloripa-editorial' ), $moved, $labels[ $to ] );
		}
		if ( $unassigned ) {
			/* translators: 1: number of items, 2: number of albums. */
			$text[] = sprintf( _n( '%1$d of them is now unassigned, because its writer already has %2$d unfinished albums.', '%1$d of them are now unassigned, because their writers already have %2$d unfinished albums.', $unassigned, 'underfloripa-editorial' ), $unassigned, self::MAX_ALBUMS );
		}
		if ( $skipped ) {
			/* translators: %d: number of items. */
			$text[] = sprintf( _n( '%d item was not moved: someone else has it open, or you can\'t edit it.', '%d items were not moved: someone else has them open, or you can\'t edit them.', $skipped, 'underfloripa-editorial' ), $skipped );
		}
		if ( $text ) {
			printf(
				'<div class="notice notice-%s is-dismissible"><p>%s <a href="%s">%s</a></p></div>',
				$skipped || $unassigned ? 'warning' : 'success',
				esc_html( implode( ' ', $text ) ),
				esc_url( admin_url( 'edit.php?post_type=' . $to ) ),
				/* translators: %s: tab name. */
				esc_html( sprintf( __( 'Open %s', 'underfloripa-editorial' ), $labels[ $to ] ) )
			);
		}
	}

	// A moved item keeps its title until the artist and name are filled in, but these
	// forms have no title box to show it.
	public static function show_moved_title( $post ) {
		if (
			in_array( $post->post_type, [ self::ALBUM, self::SINGLE ], true )
			&& '' !== $post->post_title
			&& 'auto-draft' !== $post->post_status
			&& ! get_post_meta( $post->ID, 'ed_artist', true )
		) {
			printf(
				'<p style="font-size:14px">%s <strong>%s</strong></p>',
				esc_html__( 'Title it came with:', 'underfloripa-editorial' ),
				esc_html( $post->post_title )
			);
		}
	}

	/* ---------------------------------------------------------------
	 * Taking an album
	 * ------------------------------------------------------------- */

	// "Take this album" while nobody has it, "Write review" for the person who has
	// it, nothing for anyone else. Works for writers who can't open the item itself.
	private static function take_button( $post_id ) {
		$assignee = (int) get_post_meta( $post_id, 'ed_assignee', true );
		if (
			! self::can_take( $post_id )
			|| ( $assignee && get_current_user_id() !== $assignee && get_userdata( $assignee ) )
		) {
			return '';
		}
		$url = admin_url( 'admin-post.php?action=uf_editorial_take&post=' . $post_id );
		return sprintf(
			'<a class="button button-small" href="%s">%s</a>',
			esc_url( wp_nonce_url( $url, 'uf_editorial_take_' . $post_id ) ),
			get_current_user_id() === $assignee
				? esc_html__( 'Write review', 'underfloripa-editorial' )
				: esc_html__( 'Take this album', 'underfloripa-editorial' )
		);
	}

	private static function can_take( $post_id ) {
		return self::ALBUM === get_post_type( $post_id )
			&& in_array( get_post_status( $post_id ), self::STATUSES, true )
			&& ! get_post_meta( $post_id, 'ed_done', true )
			&& current_user_can( 'edit_posts' );
	}

	public static function take_button_in_form( $post ) {
		$button = self::take_button( $post->ID );
		echo $button ? '<div class="misc-pub-section">' . $button . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in take_button().
	}

	public static function handle_take() {
		global $wpdb;
		$post_id = absint( $_GET['post'] ?? 0 );
		check_admin_referer( 'uf_editorial_take_' . $post_id );

		// One at a time, so two people (or a double click) can't both take it.
		$lock = $wpdb->prefix . 'uf_take_' . $post_id;
		$wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock ) );
		$problem = self::take( $post_id, get_current_user_id() );
		$draft   = $problem ? 0 : UF_Editorial_Draft::get_or_create( $post_id, get_current_user_id() );
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );

		if ( $draft ) {
			wp_safe_redirect( get_edit_post_link( $draft, 'raw' ) );
		} else {
			$back = wp_get_referer() ?: admin_url( 'edit.php?post_type=' . self::ALBUM );
			wp_safe_redirect( add_query_arg( 'uf_take', $problem ?: 'failed', remove_query_arg( 'message', $back ) ) );
		}
		exit;
	}

	// Assigns the album, if the person doesn't have it already. Returns '' or what is
	// in the way: 'taken' or 'limit'.
	private static function take( $post_id, $user_id ) {
		if ( ! self::can_take( $post_id ) ) {
			return 'taken';
		}
		$assignee = (int) get_post_meta( $post_id, 'ed_assignee', true );
		if ( $assignee === $user_id ) {
			return '';
		}
		// If someone has the item open, saving it would undo the assignment.
		if ( ( $assignee && get_userdata( $assignee ) ) || wp_check_post_lock( $post_id ) ) {
			return 'taken';
		}
		if ( self::has_max_albums( $user_id, $post_id ) ) {
			return 'limit';
		}
		update_post_meta( $post_id, 'ed_assignee', $user_id );
		self::track_assignment( $post_id );
		self::update_rank( $post_id );
		return '';
	}

	public static function take_notice() {
		$messages = [
			'taken'  => __( 'You can\'t take this album right now: someone else has it, or has it open, or it is done.', 'underfloripa-editorial' ),
			/* translators: %d: number of albums. */
			'limit'  => sprintf( __( 'You already have %d unfinished albums. Finish one before taking another.', 'underfloripa-editorial' ), self::MAX_ALBUMS ),
			'failed' => __( 'The album is yours, but the draft could not be created. Try "Write review".', 'underfloripa-editorial' ),
		];
		$problem = sanitize_key( $_GET['uf_take'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification -- only shows a message.
		if ( isset( $messages[ $problem ] ) ) {
			printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( $messages[ $problem ] ) );
		}
	}

	/* ---------------------------------------------------------------
	 * Dashboard widget
	 * ------------------------------------------------------------- */

	public static function add_dashboard_widget() {
		if ( current_user_can( 'edit_posts' ) ) {
			wp_add_dashboard_widget( 'uf_editorial_desk', __( 'Editorial Desk', 'underfloripa-editorial' ), [ __CLASS__, 'dashboard_widget' ], null, null, 'normal', 'high' );
		}
	}

	public static function dashboard_widget() {
		// Back in the queue, late, and priorities 1 and 2.
		$urgent = get_posts( [
			'post_type'      => self::TYPES,
			'post_status'    => self::STATUSES,
			'posts_per_page' => 8,
			'meta_key'       => self::RANK,
			'meta_value'     => 2,
			'meta_compare'   => '<=',
			'meta_type'      => 'SIGNED',
			'orderby'        => [ 'meta_value_num' => 'ASC', 'date' => 'ASC' ],
		] );
		$recent = get_posts( [
			'post_type'      => self::TYPES,
			'post_status'    => self::STATUSES,
			'posts_per_page' => 5,
			'meta_key'       => self::RANK,
			'meta_value'     => self::RANK_DONE,
			'meta_compare'   => '<',
			'meta_type'      => 'SIGNED',
			'orderby'        => 'date',
			'order'          => 'DESC',
		] );

		self::widget_list( __( 'Priorities', 'underfloripa-editorial' ), $urgent, __( 'Nothing urgent.', 'underfloripa-editorial' ) );
		self::widget_list( __( 'Most recent', 'underfloripa-editorial' ), $recent, __( 'Nothing on the desk yet.', 'underfloripa-editorial' ) );

		echo '<p>';
		foreach ( self::tab_labels() as $type => $label ) {
			printf( '<a class="button" href="%s">%s</a> ', esc_url( admin_url( 'edit.php?post_type=' . $type ) ), esc_html( $label ) );
		}
		echo '</p>';
	}

	private static function widget_list( $heading, $posts, $empty ) {
		echo '<h3>' . esc_html( $heading ) . '</h3>';
		if ( ! $posts ) {
			echo '<p>' . esc_html( $empty ) . '</p>';
			return;
		}

		$types = [
			self::ALBUM  => __( 'Review', 'underfloripa-editorial' ),
			self::STORY  => __( 'Story idea', 'underfloripa-editorial' ),
			self::SINGLE => __( 'Single', 'underfloripa-editorial' ),
		];

		echo '<ul class="uf-ed-list">';
		foreach ( $posts as $post ) {
			$rank  = self::calc( $post->ID );
			$title = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'underfloripa-editorial' );
			$link  = get_edit_post_link( $post ); // Empty for people who can't open the item.
			$user  = get_userdata( (int) get_post_meta( $post->ID, 'ed_assignee', true ) );
			$type  = $types[ $post->post_type ];

			printf( '<li class="%s"><span class="uf-ed-title">', esc_attr( self::RANK_RETURNED === $rank ? 'uf-ed-returned' : '' ) );
			if ( $link ) {
				printf( '<a href="%s">%s</a>', esc_url( $link ), esc_html( $title ) );
			} else {
				echo esc_html( $title );
			}
			echo '</span>';
			if ( self::RANK_WAITING !== $rank ) {
				echo self::rank_badge( $rank ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo self::take_button( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in take_button().
			printf(
				'<span class="uf-ed-meta">%s · %s</span></li>',
				esc_html( $type ),
				esc_html( $user ? $user->display_name : __( 'Unassigned', 'underfloripa-editorial' ) )
			);
		}
		echo '</ul>';
	}
}

UF_Editorial_Desk::init();
UF_Editorial_Email::init();
UF_Editorial_Draft::init();

register_activation_hook( __FILE__, [ 'UF_Editorial_Desk', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'UF_Editorial_Desk', 'deactivate' ] );

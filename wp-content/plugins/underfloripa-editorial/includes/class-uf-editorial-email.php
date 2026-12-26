<?php
/**
 * New emails in the newsroom's inbox become unassigned story ideas, after an
 * AI filter leaves out spam and private messages.
 *
 * The mailbox is only read, never changed. Emails from before the import was
 * turned on are left alone, unless an administrator asks for them.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UF_Editorial_Email {

	const CRON     = 'uf_editorial_check_email';
	const PAGE     = 'uf-editorial-email';

	const SETTINGS = 'uf_editorial_email';
	const STATE    = 'uf_editorial_email_state'; // Position in the inbox, and last check.
	const LOG      = 'uf_editorial_email_log';   // What the filter decided about each email, until an administrator has checked it.
	const LOCK     = 'uf_editorial_email_lock';
	const LOCK_TIME = 3 * MINUTE_IN_SECONDS; // Renewed for each email, so a check the host cuts off does not block the next.
	const MAIL_ID  = '_ed_mail_id'; // Hash of the Message-ID, to never import an email twice.

	const MAX_PER_RUN  = 40;
	const MAX_SECONDS  = 60;
	const PAGE_SECONDS = 20; // The same while someone waits for the page.
	const MAX_BYTES    = 3145728; // Read of each email: the text comes before the attachments.
	const MAX_ATTEMPTS = 3;
	const MAX_RULES    = 3000; // Characters. They are sent with every email.
	const LOG_SIZE     = 2000; // Kept until checked; past this, the oldest are dropped.
	const LOG_ROWS     = 200;  // Shown at a time.

	const IMPORT_ALL = 'uf_editorial_email_import_all'; // Option, '1' while the older emails are being imported.

	public static function init() {
		add_action( self::CRON, [ __CLASS__, 'run' ], 10, 0 );
		add_action( 'admin_init', [ __CLASS__, 'keep_schedule' ] );
		add_action( 'admin_menu', [ __CLASS__, 'menu' ] );
		add_action( 'admin_notices', [ __CLASS__, 'failure_notice' ] );
		add_action( 'admin_post_uf_editorial_email_save', [ __CLASS__, 'save' ] );
		add_action( 'admin_post_uf_editorial_email_older', [ __CLASS__, 'import_older' ] );
		add_action( 'admin_post_uf_editorial_email_check', [ __CLASS__, 'check_now' ] );
		add_action( 'admin_post_uf_editorial_email_review', [ __CLASS__, 'review' ] );
	}

	/* ---------------------------------------------------------------
	 * Settings and state
	 * ------------------------------------------------------------- */

	public static function settings() {
		return wp_parse_args( (array) get_option( self::SETTINGS, [] ), [
			'enabled'  => 0,
			'host'     => 'imap.titan.email',
			'port'     => 993,
			'user'     => 'falecom@underfloripa.com.br',
			'password' => '', // Encrypted.
			'model'    => UF_Editorial_Email_Filter::DEFAULT_MODEL,
			'rules'    => '', // Emails to leave out, in the administrators' own words.
		] );
	}

	private static function state() {
		return wp_parse_args( (array) get_option( self::STATE, [] ), [
			'account'       => '',   // Which inbox the position below belongs to.
			'validity'      => '',
			'last_uid'      => null, // Null: start from the next email to arrive.
			'seen'          => '',   // UIDs that have been through the filter, as ranges.
			'total'         => null, // Emails in the inbox at the last check.
			'unread'        => 0,    // Older ones that have not been through the filter.
			'more'          => 0,    // The last check left emails to read.
			'failing'       => [],   // The email that could not be judged, and how many times.
			'checked'       => 0,
			'error'         => '',
			'failing_since' => 0,
			'login_refused' => 0,
		] );
	}

	/** [ 1, 2, 3, 7 ] to "1-3,7", so thousands of emails stay small. */
	private static function pack( array $uids ) {
		sort( $uids );
		$ranges = [];
		foreach ( $uids as $uid ) {
			$last = count( $ranges ) - 1;
			if ( $last >= 0 && $uid <= $ranges[ $last ][1] + 1 ) {
				$ranges[ $last ][1] = $uid;
			} else {
				$ranges[] = [ $uid, $uid ];
			}
		}
		return implode( ',', array_map( static function ( $range ) {
			return $range[0] === $range[1] ? $range[0] : $range[0] . '-' . $range[1];
		}, $ranges ) );
	}

	private static function unpack( $packed ) {
		$uids = [];
		foreach ( array_filter( explode( ',', (string) $packed ) ) as $range ) {
			$ends = array_map( 'intval', explode( '-', $range ) );
			$uids = array_merge( $uids, range( $ends[0], end( $ends ) ) );
		}
		return $uids;
	}

	// Read from the database each time: a check can be running while someone presses Stop.
	private static function importing_all() {
		wp_cache_delete( self::IMPORT_ALL, 'options' );
		return '1' === get_option( self::IMPORT_ALL );
	}

	// Its own option, read again before each change: emails can be taken off it while a
	// check is running. Up to 1.6.0 it was part of the state.
	private static function log() {
		wp_cache_delete( self::LOG, 'options' );
		$log = get_option( self::LOG, null );
		return is_array( $log ) ? $log : ( self::state()['log'] ?? [] );
	}

	private static function save_log( array $log ) {
		update_option( self::LOG, array_slice( $log, 0, self::LOG_SIZE ), false );
	}

	/** Take emails off the list when the items made from them have been dealt with elsewhere. */
	public static function forget_items( array $post_ids ) {
		self::save_log( array_values( array_filter( self::log(), static function ( $line ) use ( $post_ids ) {
			return empty( $line['post'] ) || ! in_array( (int) $line['post'], $post_ids, true );
		} ) ) );
	}

	// Lines have no number of their own, so they are told apart by what they say.
	private static function line_id( array $line ) {
		return md5( serialize( $line ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- never unserialized.
	}

	private static function save_state( array $state ) {
		update_option( self::STATE, $state, false );
	}

	// The wp-config.php constant takes priority over the settings field.
	private static function password() {
		if ( defined( 'UF_EDITORIAL_EMAIL_PASSWORD' ) ) {
			return (string) UF_EDITORIAL_EMAIL_PASSWORD;
		}
		$saved = base64_decode( (string) self::settings()['password'], true );
		if ( ! $saved || strlen( $saved ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return '';
		}
		$nonce = substr( $saved, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$plain = sodium_crypto_secretbox_open( substr( $saved, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), $nonce, self::encryption_key() );
		return false === $plain ? '' : $plain;
	}

	// Encrypted with the site's secret keys (in wp-config.php), so a copy of the
	// database alone does not reveal the password.
	private static function encrypt( $password ) {
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		return base64_encode( $nonce . sodium_crypto_secretbox( $password, $nonce, self::encryption_key() ) );
	}

	private static function encryption_key() {
		return hash( 'sha256', 'uf_editorial_email|' . wp_salt( 'auth' ), true );
	}

	/* ---------------------------------------------------------------
	 * Schedule
	 * ------------------------------------------------------------- */

	/**
	 * Plan the next check: a week after a complete one, or in a few minutes
	 * while there are emails left to read or something failed.
	 */
	private static function schedule_next( array $state ) {
		self::unschedule();
		if ( ! self::settings()['enabled'] || $state['login_refused'] ) {
			return;
		}
		$wait = WEEK_IN_SECONDS;
		if ( $state['more'] ) {
			$wait = 5 * MINUTE_IN_SECONDS;
		} elseif ( $state['failing_since'] ) {
			$wait = time() - $state['failing_since'] < HOUR_IN_SECONDS ? 5 * MINUTE_IN_SECONDS : HOUR_IN_SECONDS;
		}
		wp_schedule_single_event( time() + $wait, self::CRON );
	}

	// Each check plans the next one. If one was cut off before that, start again.
	public static function keep_schedule() {
		$scheduled = wp_next_scheduled( self::CRON );
		$wanted    = self::settings()['enabled'] && ! self::state()['login_refused'];
		if ( $wanted && ! $scheduled && ! get_transient( self::LOCK ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON );
		} elseif ( ! $wanted && $scheduled ) {
			self::unschedule();
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/* ---------------------------------------------------------------
	 * Import
	 * ------------------------------------------------------------- */

	/** Read the new emails. Runs every week and from the settings page. */
	public static function run( $seconds = self::MAX_SECONDS ) {
		$settings = self::settings();
		$state    = self::state();
		// After a refused password, wait for new settings: repeated failures can
		// make the host block the whole mailbox.
		if ( ! $settings['enabled'] || $state['login_refused'] || get_transient( self::LOCK ) ) {
			return;
		}
		set_transient( self::LOCK, 1, self::LOCK_TIME );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore -- each email takes a few seconds.
		}

		$imap  = new UF_Editorial_IMAP();
		$error = '';
		try {
			$error = self::import( $imap, $settings, $state, $seconds );
		} catch ( UF_Editorial_IMAP_Login_Exception $e ) {
			$state['login_refused'] = 1;
			$error                  = $e->getMessage();
		} catch ( UF_Editorial_IMAP_Exception $e ) {
			$error = $e->getMessage();
		} finally {
			$imap->close();
			$state['checked']       = time();
			$state['error']         = $error;
			$state['failing_since'] = '' === $error ? 0 : ( $state['failing_since'] ?: time() );
			self::save_state( $state );
			self::schedule_next( $state );
			delete_transient( self::LOCK );
		}
	}

	/**
	 * Connect and open the inbox. Starts from the newest email when this is a
	 * new inbox, or the server has renumbered its messages.
	 */
	private static function open( UF_Editorial_IMAP $imap, array $settings, array &$state ) {
		$password = self::password();
		if ( '' === $password ) {
			throw new UF_Editorial_IMAP_Exception( __( 'Type the email password again and save.', 'underfloripa-editorial' ) );
		}
		$imap->connect( $settings['host'], $settings['port'] );
		$imap->login( $settings['user'], $password );
		list( $validity, $newest ) = $imap->examine( 'INBOX' );

		$account = md5( strtolower( $settings['host'] . '|' . $settings['user'] ) );
		if ( null === $state['last_uid'] || $state['account'] !== $account || $state['validity'] !== $validity ) {
			$state['account']  = $account;
			$state['validity'] = $validity;
			$state['last_uid'] = $newest;
			$state['seen']     = '';
			$state['failing']  = [];
		}
	}

	/** @return string An error that stopped the import, or ''. */
	private static function import( UF_Editorial_IMAP $imap, array $settings, array &$state, $seconds ) {
		$started       = time();
		$state['more'] = 0;
		self::open( $imap, $settings, $state );

		$new   = [];
		$older = [];
		$seen  = self::unpack( $state['seen'] );
		$all   = $imap->all_uids();
		foreach ( array_diff( $all, $seen ) as $uid ) {
			if ( $uid > $state['last_uid'] ) {
				$new[] = $uid;
			} else {
				$older[] = $uid;
			}
		}
		$state['total']  = count( $all );
		$state['unread'] = count( $older );

		// Without the filter nothing is imported; the emails wait in the inbox.
		$problem = UF_Editorial_Email_Filter::problem();
		if ( '' !== $problem ) {
			return $problem;
		}

		// New emails first, then the older ones if someone asked for them, from the most recent back.
		$queue = self::importing_all() ? array_merge( $new, array_reverse( $older ) ) : $new;
		foreach ( $queue as $i => $uid ) {
			if ( $i >= self::MAX_PER_RUN || time() - $started > $seconds ) {
				$state['more'] = 1; // Continues in a few minutes.
				return '';
			}
			$is_new = $uid > $state['last_uid'];
			if ( ! $is_new && ! self::importing_all() ) {
				return ''; // Stopped.
			}
			set_transient( self::LOCK, 1, self::LOCK_TIME );
			$error = self::read_email( $imap, $uid, ! $is_new, $settings, $state );
			if ( '' !== $error ) {
				return $error;
			}
			if ( $is_new ) {
				$state['last_uid'] = $uid;
			} else {
				--$state['unread'];
			}
			$seen[]        = $uid;
			$state['seen'] = self::pack( $seen );
			self::save_state( $state ); // A crash must not repeat what is done.
		}
		if ( 0 === $state['unread'] ) {
			update_option( self::IMPORT_ALL, '0', false );
		}
		return '';
	}

	/** @return string An error when the email has to be tried again, or ''. */
	private static function read_email( UF_Editorial_IMAP $imap, $uid, $is_older, array $settings, array &$state ) {
		$raw = $imap->fetch( $uid, self::MAX_BYTES );
		if ( null === $raw ) { // Deleted in the meantime.
			return '';
		}

		$email  = UF_Editorial_Email_Parser::parse( $raw );
		$result = '' === $raw
			? new WP_Error( UF_Editorial_Email_Filter::UNREADABLE, __( 'The email server sent an empty message.', 'underfloripa-editorial' ) )
			: self::process( $email, $settings, $is_older );
		if ( is_wp_error( $result ) ) {
			if ( UF_Editorial_Email_Filter::UNAVAILABLE === $result->get_error_code() ) {
				return $result->get_error_message();
			}
			// Something about this one email. Don't let it hold up the others for ever.
			$attempts         = ( $state['failing'][ $uid ] ?? 0 ) + 1;
			$state['failing'] = [ $uid => $attempts ];
			if ( $attempts < self::MAX_ATTEMPTS ) {
				return $result->get_error_message();
			}
			$result = [
				'result' => 'failed',
				'reason' => $result->get_error_message(),
			];
		}
		$state['failing'] = [];

		$log = self::log();
		array_unshift( $log, $result + [
			'time'    => time(),
			'uid'     => $uid,
			'from'    => $email['from_name'] ?: $email['from_email'],
			'subject' => $email['subject'],
		] );
		self::save_log( $log );
		unset( $state['log'] ); // Moved to its own option.
		return '';
	}

	/** @return array|WP_Error The line for the log. */
	private static function process( array $email, array $settings, $is_older ) {
		$existing = get_posts( [
			'post_type'      => UF_Editorial_Desk::TYPES, // It may have been moved to another tab.
			'post_status'    => array_merge( UF_Editorial_Desk::STATUSES, [ 'trash' ] ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => self::MAIL_ID,
			'meta_value'     => $email['id'],
		] );
		if ( $existing ) {
			return [
				'result' => 'ignored',
				'reason' => __( 'Already on the desk.', 'underfloripa-editorial' ),
			];
		}

		$verdict = UF_Editorial_Email_Filter::judge( $email, $settings['model'], $settings['rules'] );
		if ( is_wp_error( $verdict ) ) {
			return $verdict;
		}
		if ( ! $verdict['is_story'] ) {
			return [
				'result'   => 'ignored',
				'category' => $verdict['category'],
				'reason'   => $verdict['reason'],
			];
		}

		$types   = [ 'single' => UF_Editorial_Desk::SINGLE, 'album' => UF_Editorial_Desk::ALBUM ];
		$post_id = self::create_item( $email, $types[ $verdict['release'] ] ?? UF_Editorial_Desk::STORY, $is_older );
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}
		return [
			'result'   => 'added',
			'category' => $verdict['category'],
			'reason'   => $verdict['reason'],
			'post'     => $post_id,
		];
	}

	private static function create_item( array $email, $type, $is_older ) {
		// "Check now" runs in the language of whoever pressed it; stories use the site's.
		$switched = switch_to_locale( get_locale() );

		$from = trim( $email['from_name'] . ' <' . $email['from_email'] . '>' );
		/* translators: 1: sender, 2: date and time. */
		$intro = sprintf( __( 'Email from %1$s, %2$s', 'underfloripa-editorial' ), $from, wp_date( 'd/m/Y H:i', $email['timestamp'] ?: time() ) );
		$html  = '<p><strong>' . esc_html( $intro ) . '</strong></p>';
		if ( $email['attachments'] ) {
			/* translators: %s: file names. */
			$files = sprintf( __( 'Attachments (open them in the webmail): %s', 'underfloripa-editorial' ), implode( ', ', $email['attachments'] ) );
			$html .= "\n<p><em>" . esc_html( $files ) . '</em></p>';
		}
		$title = '' !== $email['subject'] ? $email['subject'] : __( 'Email without a subject', 'underfloripa-editorial' );

		if ( $switched ) {
			restore_previous_locale();
		}

		// Older emails keep their own date, so they don't show up as the newest stories.
		$date = $is_older && $email['timestamp'] > 0 ? min( $email['timestamp'], time() ) : time();

		// A whole inbox can bring in years of email: keep it below the current stories.
		$priority = $date < time() - 30 * DAY_IN_SECONDS ? '5' : '3';

		$content = $html . "\n" . $email['html'];
		$meta    = [ self::MAIL_ID => $email['id'] ];
		if ( UF_Editorial_Desk::STORY === $type ) {
			$meta += [
				'ed_priority'  => $priority,
				'_ed_priority' => 'field_ed_priority',
			];
		} else {
			// Albums and singles have a notes field instead of the text box.
			$meta   += [
				'ed_notes' => wp_kses_post( $content ),
				'ed_link'  => UF_Editorial_Desk::find_music_link( $content ),
			];
			$content = '';
		}

		return wp_insert_post( wp_slash( [
			'post_date'    => wp_date( 'Y-m-d H:i:s', $date ),
			'post_type'    => $type,
			'post_status'  => 'publish', // On the desk; nothing here is public.
			'post_author'  => 0,
			'post_title'   => $title,
			'post_content' => $content,
			'meta_input'   => $meta,
		] ), true );
	}

	/* ---------------------------------------------------------------
	 * Settings page
	 * ------------------------------------------------------------- */

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . UF_Editorial_Desk::ALBUM,
			__( 'Stories from email', 'underfloripa-editorial' ),
			__( 'Email', 'underfloripa-editorial' ),
			'manage_options',
			self::PAGE,
			[ __CLASS__, 'page' ]
		);
	}

	private static function page_url() {
		return admin_url( 'edit.php?post_type=' . UF_Editorial_Desk::ALBUM . '&page=' . self::PAGE );
	}

	private static function authorize( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'underfloripa-editorial' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( $action );
	}

	public static function save() {
		self::authorize( 'uf_editorial_email_save' );

		$old   = self::settings();
		$input = wp_unslash( $_POST );
		$host  = strtolower( sanitize_text_field( $input['host'] ?? '' ) );
		$port  = absint( $input['port'] ?? 0 );
		$model = sanitize_text_field( $input['model'] ?? '' );
		// Passwords can have any character, so only line breaks are removed.
		$password = str_replace( [ "\r", "\n" ], '', (string) ( $input['password'] ?? '' ) );

		$new = [
			'enabled'  => empty( $input['enabled'] ) ? 0 : 1,
			'host'     => preg_match( '/^[a-z0-9.-]+$/', $host ) ? $host : $old['host'],
			'port'     => $port >= 1 && $port <= 65535 ? $port : 993,
			'user'     => sanitize_email( $input['user'] ?? '' ) ?: $old['user'],
			'password' => '' !== $password ? self::encrypt( $password ) : $old['password'],
			'model'    => preg_match( '/^[a-z0-9.-]+$/', $model ) ? $model : UF_Editorial_Email_Filter::DEFAULT_MODEL,
			'rules'    => mb_substr( sanitize_textarea_field( $input['rules'] ?? '' ), 0, self::MAX_RULES ),
		];
		update_option( self::SETTINGS, $new, false );

		$state                  = self::state();
		$state['login_refused'] = 0;
		$state['error']         = '';
		$state['failing_since'] = 0;
		if ( ! $old['enabled'] ) {
			$state['last_uid'] = null; // Turned on again: skip what arrived while it was off.
		}
		self::save_state( $state );

		self::keep_schedule();
		self::run( self::PAGE_SECONDS ); // Shows right away whether the connection works.
		wp_safe_redirect( self::page_url() );
		exit;
	}

	public static function check_now() {
		self::authorize( 'uf_editorial_email_check' );
		$busy = (bool) get_transient( self::LOCK );
		self::run( self::PAGE_SECONDS );
		wp_safe_redirect( $busy ? add_query_arg( 'uf_busy', 1, self::page_url() ) : self::page_url() );
		exit;
	}

	/** Start or stop the import of the emails that were already in the inbox. */
	public static function import_older() {
		self::authorize( 'uf_editorial_email_older' );
		if ( 'start' === sanitize_key( $_POST['step'] ?? '' ) ) {
			update_option( self::IMPORT_ALL, '1', false );
			// The first emails right away. The page and the scheduled checks do the rest.
			self::run( self::PAGE_SECONDS );
		} else {
			update_option( self::IMPORT_ALL, '0', false );
		}
		wp_safe_redirect( self::page_url() );
		exit;
	}

	// The item made from an email, in whichever tab it is now. 0 if there is none, or it is in the trash.
	private static function item_on_desk( array $line ) {
		$post = empty( $line['post'] ) ? null : get_post( $line['post'] );
		return $post && in_array( $post->post_type, UF_Editorial_Desk::TYPES, true ) && 'trash' !== $post->post_status ? $post->ID : 0;
	}

	/**
	 * Take checked emails off the list. "Keep" leaves the item made from the email
	 * on the desk, "discard" sends it to the trash. The inbox stays as it is.
	 */
	public static function review() {
		self::authorize( 'uf_editorial_email_review' );

		// phpcs:disable WordPress.Security.NonceVerification -- checked above.
		$discard = isset( $_POST['discard'] );
		$one     = sanitize_key( $_POST[ $discard ? 'discard' : 'keep' ] ?? '' ); // Or 'selected', for the ticked ones.
		$ids     = 'selected' === $one ? array_map( 'sanitize_key', (array) ( $_POST['ids'] ?? [] ) ) : [ $one ];
		// phpcs:enable

		$done = [];
		foreach ( self::log() as $line ) {
			$id = self::line_id( $line );
			if ( ! in_array( $id, $ids, true ) ) {
				continue;
			}
			$item = self::item_on_desk( $line );
			if ( ! $discard || ! $item || wp_trash_post( $item ) ) {
				$done[] = $id;
			}
		}
		if ( $done ) {
			// Read again: a check may have added lines while the items were being trashed.
			self::save_log( array_values( array_filter( self::log(), static function ( $line ) use ( $done ) {
				return ! in_array( self::line_id( $line ), $done, true );
			} ) ) );
		}

		$show = sanitize_key( $_POST['show'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification -- checked above.
		wp_safe_redirect( add_query_arg( 'uf_show', $show ?: false, self::page_url() ) . '#uf-ed-log' );
		exit;
	}

	// Nobody opens the settings page every day, so tell admins when it stops working.
	public static function failure_notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! current_user_can( 'manage_options' ) || ! ( 'dashboard' === $screen->base || 'edit' === $screen->base && in_array( $screen->post_type, UF_Editorial_Desk::TYPES, true ) ) ) {
			return;
		}
		$state = self::state();
		// Short interruptions fix themselves.
		if ( ! self::settings()['enabled'] || ! $state['failing_since'] || ( ! $state['login_refused'] && time() - $state['failing_since'] < HOUR_IN_SECONDS ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
			esc_html__( 'Emails are not reaching the Editorial Desk.', 'underfloripa-editorial' ),
			esc_html( $state['error'] ),
			esc_url( self::page_url() ),
			esc_html__( 'Open the email settings', 'underfloripa-editorial' )
		);
	}

	public static function page() {
		$settings = self::settings();
		$state    = self::state();
		$log      = self::log();
		$constant = defined( 'UF_EDITORIAL_EMAIL_PASSWORD' );
		$has_pass = '' !== self::password();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Stories from email', 'underfloripa-editorial' ); ?></h1>
			<p style="max-width:680px"><?php esc_html_e( 'Once a week, new emails join the desk, unassigned. Between checks, use the button below. An AI filter first leaves out spam, business and private messages, and puts singles in Singles, albums in Reviews and everything else in Stories. The inbox is only read: nothing in it is deleted, moved or marked as read, and emails from before you turn this on only come in if you ask for them below.', 'underfloripa-editorial' ); ?></p>

			<?php self::status( $settings, $state ); ?>
			<?php if ( $log ) : ?>
				<?php /* translators: %s: number of emails. */ ?>
				<p><a href="#uf-ed-log"><?php echo esc_html( sprintf( _n( '%s email to check', '%s emails to check', count( $log ), 'underfloripa-editorial' ), number_format_i18n( count( $log ) ) ) ); ?></a></p>
			<?php endif; ?>
			<?php UF_Editorial_Cleanup::link(); ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="off">
				<input type="hidden" name="action" value="uf_editorial_email_save">
				<?php wp_nonce_field( 'uf_editorial_email_save' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Import', 'underfloripa-editorial' ); ?></th>
						<td><label><input type="checkbox" name="enabled" value="1" <?php checked( $settings['enabled'] ); ?>> <?php esc_html_e( 'Check the inbox once a week', 'underfloripa-editorial' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="uf-ed-user"><?php esc_html_e( 'Email address', 'underfloripa-editorial' ); ?></label></th>
						<td><input type="email" class="regular-text" id="uf-ed-user" name="user" value="<?php echo esc_attr( $settings['user'] ); ?>" required></td>
					</tr>
					<tr>
						<th scope="row"><label for="uf-ed-password"><?php esc_html_e( 'Password', 'underfloripa-editorial' ); ?></label></th>
						<td>
							<?php if ( $constant ) : ?>
								<p><?php esc_html_e( 'Set in wp-config.php.', 'underfloripa-editorial' ); ?></p>
							<?php else : ?>
								<input type="password" class="regular-text" id="uf-ed-password" name="password" value="" autocomplete="new-password">
								<p class="description"><?php echo esc_html( $has_pass ? __( 'Saved. Leave empty to keep it.', 'underfloripa-editorial' ) : __( 'The same one you use in the webmail. It is stored encrypted and never shown again.', 'underfloripa-editorial' ) ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="uf-ed-host"><?php esc_html_e( 'Server (IMAP)', 'underfloripa-editorial' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="uf-ed-host" name="host" value="<?php echo esc_attr( $settings['host'] ); ?>" required>
							<label for="uf-ed-port"><?php esc_html_e( 'Port', 'underfloripa-editorial' ); ?></label>
							<input type="number" class="small-text" id="uf-ed-port" name="port" min="1" max="65535" value="<?php echo esc_attr( $settings['port'] ); ?>" required>
							<p class="description"><?php esc_html_e( 'For Titan (HostGator): imap.titan.email, port 993. First allow access from other email apps in the Titan webmail settings. If two-step login is on, use an app password here.', 'underfloripa-editorial' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="uf-ed-rules"><?php esc_html_e( 'Emails to leave out', 'underfloripa-editorial' ); ?></label></th>
						<td>
							<textarea class="large-text" rows="4" id="uf-ed-rules" name="rules" maxlength="<?php echo esc_attr( self::MAX_RULES ); ?>"><?php echo esc_textarea( $settings['rules'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Your own rules, one per line, in plain words. Example: Newsletters about video games. The filter leaves out the emails that meet every condition of a rule. They apply to the emails read from now on.', 'underfloripa-editorial' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="uf-ed-model"><?php esc_html_e( 'AI model', 'underfloripa-editorial' ); ?></label></th>
						<td>
							<input type="text" class="regular-text code" id="uf-ed-model" name="model" value="<?php echo esc_attr( $settings['model'] ); ?>">
							<p class="description"><?php esc_html_e( 'Uses the API key of the Revisor plugin. The text of each new email is sent to Anthropic. If the filter makes too many mistakes, a larger model such as claude-sonnet-5-6 costs about 20 times more.', 'underfloripa-editorial' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save and check now', 'underfloripa-editorial' ) ); ?>
			</form>

			<?php self::log_table( $log ); ?>
		</div>
		<?php
	}

	private static function status( array $settings, array $state ) {
		if ( ! $settings['enabled'] ) {
			return;
		}
		if ( '' !== $state['error'] ) {
			$class = 'notice-error';
			$text  = $state['error'];
			if ( $state['login_refused'] ) {
				$text .= ' ' . __( 'The checks are paused until you save this page again.', 'underfloripa-editorial' );
			}
		} elseif ( $state['checked'] ) {
			$class = 'notice-success';
			$next  = wp_next_scheduled( self::CRON );
			/* translators: 1: date and time of the last check, 2: of the next one. */
			$text = sprintf( __( 'Connected. Last check: %1$s. Next one: %2$s.', 'underfloripa-editorial' ), wp_date( 'd/m/Y H:i', $state['checked'] ), $next ? wp_date( 'd/m/Y H:i', $next ) : '-' );
			if ( null !== $state['total'] ) {
				/* translators: %s: number of emails. */
				$text .= ' ' . sprintf( __( 'Emails in the inbox: %s.', 'underfloripa-editorial' ), number_format_i18n( $state['total'] ) );
			}
		} else {
			return;
		}
		?>
		<div class="notice <?php echo esc_attr( $class ); ?> inline"><p><?php echo esc_html( $text ); ?></p></div>
		<?php if ( isset( $_GET['uf_busy'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification -- only shows a message. ?>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'The inbox is being checked right now. Try again in a minute.', 'underfloripa-editorial' ); ?></p></div>
		<?php endif; ?>
		<form method="post" id="uf-ed-check" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="uf_editorial_email_check">
			<?php wp_nonce_field( 'uf_editorial_email_check' ); ?>
			<button class="button"><?php esc_html_e( 'Check for new emails now', 'underfloripa-editorial' ); ?></button>
		</form>
		<?php
		if ( ! $state['login_refused'] ) {
			self::older_form( $state );
		}
	}

	private static function older_form( array $state ) {
		$importing = self::importing_all();
		if ( ! $importing && null !== $state['total'] && ! $state['unread'] ) {
			return; // Everything has been read.
		}
		?>
		<h2><?php esc_html_e( 'Emails already in the inbox', 'underfloripa-editorial' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="uf_editorial_email_older">
			<?php wp_nonce_field( 'uf_editorial_email_older' ); ?>
			<?php if ( null !== $state['total'] ) : ?>
				<?php /* translators: %s: number of emails. */ ?>
				<p><strong><?php echo esc_html( sprintf( _n( '%s older email still to read.', '%s older emails still to read.', $state['unread'], 'underfloripa-editorial' ), number_format_i18n( $state['unread'] ) ) ); ?></strong></p>
			<?php endif; ?>
			<?php if ( $importing ) : ?>
				<p><?php esc_html_e( 'Importing, from the most recent back. This page keeps going by itself and is the fastest way. If you close it, the import continues in batches every 5 minutes.', 'underfloripa-editorial' ); ?></p>
				<p><button class="button" name="step" value="stop"><?php esc_html_e( 'Stop', 'underfloripa-editorial' ); ?></button></p>
			<?php else : ?>
				<p><button class="button button-primary" name="step" value="start"><?php esc_html_e( 'Import all emails', 'underfloripa-editorial' ); ?></button></p>
				<p class="description"><?php esc_html_e( 'They go through the same filter, and you can stop at any time. Stories from emails more than 30 days old get priority 5.', 'underfloripa-editorial' ); ?></p>
			<?php endif; ?>
		</form>
		<?php if ( $importing && '' === $state['error'] ) : ?>
			<script>
				// Read the next batch, unless someone is typing in the settings below.
				setTimeout( function () {
					if ( ! document.activeElement || ! /^(INPUT|TEXTAREA)$/.test( document.activeElement.tagName ) ) {
						document.getElementById( 'uf-ed-check' ).submit();
					}
				}, <?php echo isset( $_GET['uf_busy'] ) ? 20000 : 3000; // phpcs:ignore WordPress.Security.NonceVerification ?> );
			</script>
		<?php endif; ?>
		<h2><?php esc_html_e( 'Settings', 'underfloripa-editorial' ); ?></h2>
		<?php
	}

	private static function log_table( array $log ) {
		$results    = [
			/* translators: %s: tab name. */
			'added'   => __( 'Added to %s', 'underfloripa-editorial' ),
			'ignored' => __( 'Left out', 'underfloripa-editorial' ),
			'failed'  => __( 'Not read', 'underfloripa-editorial' ),
		];
		$filters    = [
			''        => __( 'All', 'underfloripa-editorial' ),
			'added'   => __( 'Added to the desk', 'underfloripa-editorial' ),
			'ignored' => __( 'Emails left out', 'underfloripa-editorial' ),
			'failed'  => __( 'Emails not read', 'underfloripa-editorial' ),
		];
		$show       = sanitize_key( $_GET['uf_show'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification -- only filters the list.
		$show       = isset( $filters[ $show ] ) ? $show : '';
		$tabs       = UF_Editorial_Desk::tab_labels(); // Where the item is now.
		$categories = [
			'press_release'         => __( 'Press release', 'underfloripa-editorial' ),
			'music_submission'      => __( 'Music submission', 'underfloripa-editorial' ),
			'coverage_or_interview' => __( 'Coverage or interview', 'underfloripa-editorial' ),
			'tip'                   => __( 'Tip', 'underfloripa-editorial' ),
			'spam'                  => __( 'Spam', 'underfloripa-editorial' ),
			'commercial'            => __( 'Business', 'underfloripa-editorial' ),
			'private'               => __( 'Private', 'underfloripa-editorial' ),
			'rule'                  => __( 'Your rule', 'underfloripa-editorial' ),
			'other'                 => __( 'Other', 'underfloripa-editorial' ),
		];
		?>
		<h2 id="uf-ed-log"><?php esc_html_e( 'Emails to check', 'underfloripa-editorial' ); ?></h2>
		<p><?php esc_html_e( 'What the filter decided about each email, so you can spot mistakes. Keep leaves the item on the desk. Discard sends it to the trash, where it can be restored for 30 days. Either way the email leaves this list and stays in the inbox. Only administrators see this list.', 'underfloripa-editorial' ); ?></p>
		<ul class="subsubsub" style="float:none">
			<?php
			$count = array_count_values( array_column( $log, 'result' ) );
			$links = [];
			foreach ( $filters as $key => $label ) {
				$links[] = sprintf(
					'<li><a href="%1$s"%2$s>%3$s <span class="count">(<span data-uf-count="%4$s">%5$d</span>)</span></a>',
					esc_url( add_query_arg( 'uf_show', $key ?: false, self::page_url() ) . '#uf-ed-log' ),
					$key === $show ? ' class="current" aria-current="page"' : '',
					esc_html( $label ),
					esc_attr( $key ),
					'' === $key ? count( $log ) : ( $count[ $key ] ?? 0 )
				);
			}
			echo implode( ' |</li>', $links ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			?>
		</ul>
		<?php
		if ( '' !== $show ) {
			$log = array_filter( $log, static function ( $line ) use ( $show ) {
				return $show === $line['result'];
			} );
		}
		$rows = array_slice( $log, 0, self::LOG_ROWS );
		?>
		<form method="post" id="uf-ed-log-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="uf_editorial_email_review">
		<input type="hidden" name="show" value="<?php echo esc_attr( $show ); ?>">
		<?php wp_nonce_field( 'uf_editorial_email_review' ); ?>
		<?php if ( $rows ) : ?>
			<p>
				<button class="button" name="keep" value="selected"><?php esc_html_e( 'Keep selected', 'underfloripa-editorial' ); ?></button>
				<button class="button" name="discard" value="selected"><?php esc_html_e( 'Discard selected', 'underfloripa-editorial' ); ?></button>
			</p>
		<?php endif; ?>
		<table class="widefat striped">
			<thead><tr>
				<td class="check-column"><input type="checkbox" aria-label="<?php esc_attr_e( 'Select all', 'underfloripa-editorial' ); ?>"></td>
				<th><?php esc_html_e( 'Subject', 'underfloripa-editorial' ); ?></th>
				<th><?php esc_html_e( 'From', 'underfloripa-editorial' ); ?></th>
				<th><?php esc_html_e( 'Result', 'underfloripa-editorial' ); ?></th>
				<th><?php esc_html_e( 'Reason', 'underfloripa-editorial' ); ?></th>
				<th><?php esc_html_e( 'Read', 'underfloripa-editorial' ); ?></th>
				<th><span class="screen-reader-text"><?php esc_html_e( 'Keep or discard', 'underfloripa-editorial' ); ?></span></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="7"><?php esc_html_e( 'No emails to check.', 'underfloripa-editorial' ); ?></td></tr>
			<?php endif; ?>
			<?php
			foreach ( $rows as $line ) :
				$id       = self::line_id( $line );
				$subject  = '' !== $line['subject'] ? $line['subject'] : __( 'Email without a subject', 'underfloripa-editorial' );
				$link     = ! empty( $line['post'] ) ? get_edit_post_link( $line['post'] ) : '';
				$category = $categories[ $line['category'] ?? '' ] ?? '';
				$tab      = $tabs[ empty( $line['post'] ) ? '' : get_post_type( $line['post'] ) ] ?? $tabs[ UF_Editorial_Desk::STORY ];
				?>
				<tr data-uf-result="<?php echo esc_attr( $line['result'] ); ?>">
					<th scope="row" class="check-column"><input type="checkbox" name="ids[]" value="<?php echo esc_attr( $id ); ?>" aria-label="<?php echo esc_attr( $subject ); ?>"></th>
					<td>
						<?php if ( $link ) : ?>
							<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $subject ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $subject ); ?>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $line['from'] ); ?></td>
					<td><strong><?php echo esc_html( sprintf( $results[ $line['result'] ] ?? '', $tab ) ); ?></strong></td>
					<td><?php echo esc_html( implode( ': ', array_filter( [ $category, $line['reason'] ] ) ) ); ?></td>
					<td><?php echo esc_html( wp_date( 'd/m H:i', $line['time'] ) ); ?></td>
					<td style="white-space:nowrap">
						<?php if ( self::item_on_desk( $line ) ) : ?>
							<button class="button button-small" name="keep" value="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Keep', 'underfloripa-editorial' ); ?></button>
						<?php endif; ?>
						<button class="button button-small button-link-delete" name="discard" value="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Discard', 'underfloripa-editorial' ); ?></button>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( count( $log ) > count( $rows ) ) : ?>
			<?php /* translators: %d: number of emails. */ ?>
			<p><?php echo esc_html( sprintf( __( 'Showing the latest %d. The others appear as you check these.', 'underfloripa-editorial' ), self::LOG_ROWS ) ); ?></p>
		<?php endif; ?>
		</form>
		<script>
			// Keep or discard one email without reloading the page, to keep the place in
			// the list. If anything goes wrong, the form is sent the normal way.
			document.getElementById( 'uf-ed-log-form' ).addEventListener( 'submit', function ( event ) {
				var form = this, button = event.submitter, row = button && button.closest( 'tbody tr' );
				if ( ! row ) {
					return;
				}
				event.preventDefault();
				row.querySelectorAll( 'button' ).forEach( function ( other ) {
					other.disabled = true;
				} );
				var data = new FormData( form );
				data.delete( 'ids[]' );
				data.append( button.name, button.value );
				var sendForm = function () {
					var field = document.createElement( 'input' );
					field.type = 'hidden';
					field.name = button.name;
					field.value = button.value;
					form.appendChild( field );
					form.submit();
				};
				// "action" is also the name of a field, so form.action is not the address.
				fetch( form.getAttribute( 'action' ), { method: 'POST', body: data, redirect: 'manual' } ).then( function ( response ) {
					if ( 'opaqueredirect' !== response.type ) { // Success redirects; an error does not.
						return sendForm();
					}
					var next = row.nextElementSibling || row.previousElementSibling;
					[ '', row.dataset.ufResult ].forEach( function ( key ) {
						var count = document.querySelector( '[data-uf-count="' + key + '"]' );
						count.textContent = Math.max( 0, count.textContent - 1 );
					} );
					row.remove();
					if ( next ) {
						next.querySelector( 'button' ).focus();
					} else {
						location.reload();
					}
				} ).catch( sendForm );
			} );
		</script>
		<?php
	}
}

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
	const STATE    = 'uf_editorial_email_state'; // Position in the inbox, last check and recent results.
	const LOCK     = 'uf_editorial_email_lock';
	const MAIL_ID  = '_ed_mail_id'; // Hash of the Message-ID, to never import an email twice.

	const MAX_PER_RUN  = 40;
	const MAX_SECONDS  = 60;
	const MAX_BYTES    = 3145728; // Read of each email: the text comes before the attachments.
	const MAX_ATTEMPTS = 3;
	const LOG_SIZE     = 200;

	const STOP = 'uf_editorial_email_stop_older'; // Option, '1' when someone stopped that import.

	public static function init() {
		add_action( self::CRON, [ __CLASS__, 'run' ] );
		add_action( 'admin_init', [ __CLASS__, 'keep_schedule' ] );
		add_action( 'admin_menu', [ __CLASS__, 'menu' ] );
		add_action( 'admin_notices', [ __CLASS__, 'failure_notice' ] );
		add_action( 'admin_post_uf_editorial_email_save', [ __CLASS__, 'save' ] );
		add_action( 'admin_post_uf_editorial_email_older', [ __CLASS__, 'import_older' ] );
		add_action( 'admin_post_uf_editorial_email_check', [ __CLASS__, 'check_now' ] );
	}

	/* ---------------------------------------------------------------
	 * Settings and state
	 * ------------------------------------------------------------- */

	private static function settings() {
		return wp_parse_args( (array) get_option( self::SETTINGS, [] ), [
			'enabled'  => 0,
			'host'     => 'imap.titan.email',
			'port'     => 993,
			'user'     => 'falecom@underfloripa.com.br',
			'password' => '', // Encrypted.
			'model'    => UF_Editorial_Email_Filter::DEFAULT_MODEL,
		] );
	}

	private static function state() {
		return wp_parse_args( (array) get_option( self::STATE, [] ), [
			'account'       => '',   // Which inbox the position below belongs to.
			'validity'      => '',
			'last_uid'      => null, // Null: start from the next email to arrive.
			'read'          => '',   // UIDs that have been through the filter, as ranges.
			'found'         => '',   // Older emails found, until someone confirms the import.
			'older'         => '',   // Older emails waiting to be read.
			'more'          => 0,    // The last check left emails to read.
			'failing'       => [],   // The email that could not be judged, and how many times.
			'checked'       => 0,
			'error'         => '',
			'failing_since' => 0,
			'login_refused' => 0,
			'log'           => [],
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
	private static function older_stopped() {
		wp_cache_delete( self::STOP, 'options' );
		return '1' === get_option( self::STOP );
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
	public static function run() {
		$settings = self::settings();
		$state    = self::state();
		// After a refused password, wait for new settings: repeated failures can
		// make the host block the whole mailbox.
		if ( ! $settings['enabled'] || $state['login_refused'] || get_transient( self::LOCK ) ) {
			return;
		}
		set_transient( self::LOCK, 1, 10 * MINUTE_IN_SECONDS );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore -- each email takes a few seconds.
		}

		$imap  = new UF_Editorial_IMAP();
		$error = '';
		try {
			$error = self::import( $imap, $settings, $state );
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
			$state['read']     = '';
			$state['found']    = '';
			$state['older']    = '';
			$state['failing']  = [];
		}
	}

	/** @return string An error that stopped the import, or ''. */
	private static function import( UF_Editorial_IMAP $imap, array $settings, array &$state ) {
		$started       = time();
		$state['more'] = 0;
		self::open( $imap, $settings, $state );

		// Without the filter nothing is imported; the emails wait in the inbox.
		$problem = UF_Editorial_Email_Filter::problem();
		if ( '' !== $problem ) {
			return $problem;
		}

		// New emails first, then the older ones someone asked for, from the most recent back.
		$new   = $imap->uids_after( $state['last_uid'] );
		$older = self::older_stopped() ? [] : self::unpack( $state['older'] );
		$read  = self::unpack( $state['read'] );
		$queue = array_merge( $new, array_reverse( $older ) );
		foreach ( $queue as $i => $uid ) {
			if ( $i >= self::MAX_PER_RUN || time() - $started > self::MAX_SECONDS ) {
				$state['more'] = 1; // Continues in a few minutes.
				break;
			}
			$is_new = $uid > $state['last_uid'];
			if ( ! $is_new && self::older_stopped() ) {
				$state['older'] = '';
				break;
			}
			$error  = self::read_email( $imap, $uid, ! $is_new, $settings['model'], $state );
			if ( '' !== $error ) {
				return $error;
			}
			if ( $is_new ) {
				$state['last_uid'] = $uid;
			} else {
				array_pop( $older );
				$state['older'] = self::pack( $older );
			}
			$read[]        = $uid;
			$state['read'] = self::pack( $read );
			self::save_state( $state ); // A crash must not repeat what is done.
		}
		return '';
	}

	/** @return string An error when the email has to be tried again, or ''. */
	private static function read_email( UF_Editorial_IMAP $imap, $uid, $is_older, $model, array &$state ) {
		$raw = $imap->fetch( $uid, self::MAX_BYTES );
		if ( '' === $raw ) { // Deleted in the meantime.
			return '';
		}

		$email  = UF_Editorial_Email_Parser::parse( $raw );
		$result = self::process( $email, $model, $is_older );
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

		array_unshift( $state['log'], $result + [
			'time'    => time(),
			'from'    => $email['from_name'] ?: $email['from_email'],
			'subject' => $email['subject'],
		] );
		$state['log'] = array_slice( $state['log'], 0, self::LOG_SIZE );
		return '';
	}

	/** @return array|WP_Error The line for the log. */
	private static function process( array $email, $model, $is_older ) {
		$existing = get_posts( [
			'post_type'      => UF_Editorial_Desk::STORY,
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

		$verdict = UF_Editorial_Email_Filter::judge( $email, $model );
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

		$post_id = self::create_story( $email, $is_older );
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

	private static function create_story( array $email, $is_older ) {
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

		return wp_insert_post( wp_slash( [
			'post_date'    => wp_date( 'Y-m-d H:i:s', $date ),
			'post_type'    => UF_Editorial_Desk::STORY,
			'post_status'  => 'publish', // On the desk; nothing here is public.
			'post_author'  => 0,
			'post_title'   => $title,
			'post_content' => $html . "\n" . $email['html'],
			'meta_input'   => [
				'ed_priority'  => $priority,
				'_ed_priority' => 'field_ed_priority',
				self::MAIL_ID  => $email['id'],
			],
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
		self::run(); // Shows right away whether the connection works.
		wp_safe_redirect( self::page_url() );
		exit;
	}

	public static function check_now() {
		self::authorize( 'uf_editorial_email_check' );
		self::run();
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/** Older emails: count them, then start or cancel, and stop at any time. */
	public static function import_older() {
		self::authorize( 'uf_editorial_email_older' );
		$step   = sanitize_key( $_POST['step'] ?? '' );
		$locked = (bool) get_transient( self::LOCK );
		$result = '';

		if ( 'stop' === $step ) {
			update_option( self::STOP, '1', false );
		}
		if ( $locked ) {
			// A running check sees the stop by itself. Anything else has to wait for it.
			$result = 'stop' === $step ? 'stopped' : 'busy';
		} elseif ( 'count' === $step ) {
			$result = self::count_older();
		} else {
			$state = self::state();
			if ( 'start' === $step && '' !== $state['found'] ) {
				$state['older'] = $state['found'];
				update_option( self::STOP, '0', false );
				// Start now instead of at the next round.
				self::unschedule();
				wp_schedule_single_event( time(), self::CRON );
			} elseif ( 'stop' === $step ) {
				$state['older'] = '';
				$result         = 'stopped';
			}
			$state['found'] = '';
			self::save_state( $state );
		}

		wp_safe_redirect( add_query_arg( 'uf_older', $result, self::page_url() ) );
		exit;
	}

	private static function count_older() {
		$settings = self::settings();
		$state    = self::state();
		if ( ! $settings['enabled'] || $state['login_refused'] ) {
			return 'failed';
		}

		set_transient( self::LOCK, 1, 5 * MINUTE_IN_SECONDS );
		$imap = new UF_Editorial_IMAP();
		try {
			self::open( $imap, $settings, $state );
			$found = array_filter( array_diff( $imap->all_uids(), self::unpack( $state['read'] ) ), static function ( $uid ) use ( $state ) {
				return $uid <= $state['last_uid'];
			} );

			$state['found'] = self::pack( $found );
			self::save_state( $state );
			return $found ? '' : 'none';
		} catch ( UF_Editorial_IMAP_Exception $e ) {
			return 'failed';
		} finally {
			$imap->close();
			delete_transient( self::LOCK );
		}
	}

	// Nobody opens the settings page every day, so tell admins when it stops working.
	public static function failure_notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! current_user_can( 'manage_options' ) || ! ( 'dashboard' === $screen->base || 'edit' === $screen->base && in_array( $screen->post_type, [ UF_Editorial_Desk::ALBUM, UF_Editorial_Desk::STORY ], true ) ) ) {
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
		$constant = defined( 'UF_EDITORIAL_EMAIL_PASSWORD' );
		$has_pass = '' !== self::password();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Stories from email', 'underfloripa-editorial' ); ?></h1>
			<p style="max-width:680px"><?php esc_html_e( 'Once a week, new emails become unassigned story ideas. Between checks, use the button below. An AI filter first leaves out spam, business and private messages. The inbox is only read: nothing in it is deleted, moved or marked as read, and emails from before you turn this on only come in if you ask for them below.', 'underfloripa-editorial' ); ?></p>

			<?php self::status( $settings, $state ); ?>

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
						<th scope="row"><label for="uf-ed-model"><?php esc_html_e( 'AI model', 'underfloripa-editorial' ); ?></label></th>
						<td>
							<input type="text" class="regular-text code" id="uf-ed-model" name="model" value="<?php echo esc_attr( $settings['model'] ); ?>">
							<p class="description"><?php esc_html_e( 'Uses the API key of the Revisor plugin. The text of each new email is sent to Anthropic. If the filter makes too many mistakes, a larger model such as claude-sonnet-5-6 costs about 20 times more.', 'underfloripa-editorial' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save and check now', 'underfloripa-editorial' ) ); ?>
			</form>

			<?php self::log_table( $state['log'] ); ?>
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
			if ( $state['more'] ) {
				$text .= ' ' . __( 'There are still emails to read.', 'underfloripa-editorial' );
			}
		} else {
			return;
		}
		?>
		<div class="notice <?php echo esc_attr( $class ); ?> inline"><p><?php echo esc_html( $text ); ?></p></div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="uf_editorial_email_check">
			<?php wp_nonce_field( 'uf_editorial_email_check' ); ?>
			<button class="button"><?php esc_html_e( 'Check now', 'underfloripa-editorial' ); ?></button>
		</form>
		<?php
		if ( ! $state['login_refused'] ) {
			self::older_form( $state );
		}
	}

	private static function older_form( array $state ) {
		$messages = [
			'busy'    => __( 'The inbox is being checked right now. Try again in a minute.', 'underfloripa-editorial' ),
			'failed'  => __( 'Could not read the inbox. Try again in a minute.', 'underfloripa-editorial' ),
			'none'    => __( 'There are no other emails in the inbox.', 'underfloripa-editorial' ),
			'stopped' => __( 'Stopped. The stories already imported stay on the desk.', 'underfloripa-editorial' ),
		];
		$result  = isset( $_GET['uf_older'] ) ? sanitize_key( $_GET['uf_older'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- only picks a message.
		$waiting = self::older_stopped() ? 0 : count( self::unpack( $state['older'] ) );
		$found   = count( self::unpack( $state['found'] ) );
		?>
		<h2><?php esc_html_e( 'Emails already in the inbox', 'underfloripa-editorial' ); ?></h2>
		<?php if ( isset( $messages[ $result ] ) ) : ?>
			<div class="notice notice-info inline"><p><?php echo esc_html( $messages[ $result ] ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="uf_editorial_email_older">
			<?php wp_nonce_field( 'uf_editorial_email_older' ); ?>
			<?php if ( $waiting ) : ?>
				<?php /* translators: %s: number of emails. */ ?>
				<p><strong><?php echo esc_html( sprintf( _n( '%s older email still to read.', '%s older emails still to read.', $waiting, 'underfloripa-editorial' ), number_format_i18n( $waiting ) ) ); ?></strong> <?php esc_html_e( 'This continues on its own every 5 minutes, from the most recent back. You can close this page.', 'underfloripa-editorial' ); ?></p>
				<p><button class="button" name="step" value="stop"><?php esc_html_e( 'Stop', 'underfloripa-editorial' ); ?></button></p>
			<?php elseif ( $found ) : ?>
				<?php /* translators: %s: number of emails. */ ?>
				<p><strong><?php echo esc_html( sprintf( _n( '%s email found.', '%s emails found.', $found, 'underfloripa-editorial' ), number_format_i18n( $found ) ) ); ?></strong> <?php esc_html_e( 'The filter reads up to 40 every 5 minutes. You can stop it at any time.', 'underfloripa-editorial' ); ?></p>
				<p>
					<button class="button button-primary" name="step" value="start"><?php esc_html_e( 'Start import', 'underfloripa-editorial' ); ?></button>
					<button class="button" name="step" value="cancel"><?php esc_html_e( 'Cancel', 'underfloripa-editorial' ); ?></button>
				</p>
			<?php else : ?>
				<p>
					<button class="button" name="step" value="count"><?php esc_html_e( 'Find older emails', 'underfloripa-editorial' ); ?></button>
				</p>
				<p class="description"><?php esc_html_e( 'You see how many there are before anything is imported. They go through the same filter, and emails already checked are skipped. Stories from emails more than 30 days old get priority 5.', 'underfloripa-editorial' ); ?></p>
			<?php endif; ?>
		</form>
		<h2><?php esc_html_e( 'Settings', 'underfloripa-editorial' ); ?></h2>
		<?php
	}

	private static function log_table( array $log ) {
		$results    = [
			'added'   => __( 'Became a story idea', 'underfloripa-editorial' ),
			'ignored' => __( 'Left out', 'underfloripa-editorial' ),
			'failed'  => __( 'Not read', 'underfloripa-editorial' ),
		];
		$categories = [
			'press_release'         => __( 'Press release', 'underfloripa-editorial' ),
			'music_submission'      => __( 'Music submission', 'underfloripa-editorial' ),
			'coverage_or_interview' => __( 'Coverage or interview', 'underfloripa-editorial' ),
			'tip'                   => __( 'Tip', 'underfloripa-editorial' ),
			'spam'                  => __( 'Spam', 'underfloripa-editorial' ),
			'commercial'            => __( 'Business', 'underfloripa-editorial' ),
			'private'               => __( 'Private', 'underfloripa-editorial' ),
			'other'                 => __( 'Other', 'underfloripa-editorial' ),
		];
		?>
		<h2><?php esc_html_e( 'Latest emails', 'underfloripa-editorial' ); ?></h2>
		<p><?php esc_html_e( 'What the filter decided, so you can spot mistakes. Only administrators see this list.', 'underfloripa-editorial' ); ?></p>
		<table class="widefat striped">
			<thead><tr>
				<th><?php esc_html_e( 'Subject', 'underfloripa-editorial' ); ?></th>
				<th><?php esc_html_e( 'From', 'underfloripa-editorial' ); ?></th>
				<th><?php esc_html_e( 'Result', 'underfloripa-editorial' ); ?></th>
				<th><?php esc_html_e( 'Reason', 'underfloripa-editorial' ); ?></th>
				<th><?php esc_html_e( 'Checked', 'underfloripa-editorial' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $log ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No new emails yet.', 'underfloripa-editorial' ); ?></td></tr>
			<?php endif; ?>
			<?php
			foreach ( $log as $line ) :
				$subject  = '' !== $line['subject'] ? $line['subject'] : __( 'Email without a subject', 'underfloripa-editorial' );
				$link     = ! empty( $line['post'] ) ? get_edit_post_link( $line['post'] ) : '';
				$category = $categories[ $line['category'] ?? '' ] ?? '';
				?>
				<tr>
					<td>
						<?php if ( $link ) : ?>
							<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $subject ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $subject ); ?>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $line['from'] ); ?></td>
					<td><strong><?php echo esc_html( $results[ $line['result'] ] ?? '' ); ?></strong></td>
					<td><?php echo esc_html( implode( ': ', array_filter( [ $category, $line['reason'] ] ) ) ); ?></td>
					<td><?php echo esc_html( wp_date( 'd/m H:i', $line['time'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}

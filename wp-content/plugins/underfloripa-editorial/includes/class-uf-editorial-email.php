<?php
/**
 * New emails in the newsroom's inbox become unassigned story ideas, after an
 * AI filter leaves out spam and private messages.
 *
 * The mailbox is only read, never changed. Emails from before the import was
 * turned on are left alone.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UF_Editorial_Email {

	const CRON     = 'uf_editorial_check_email';
	const SCHEDULE = 'uf_editorial_5_minutes';
	const PAGE     = 'uf-editorial-email';

	const SETTINGS = 'uf_editorial_email';
	const STATE    = 'uf_editorial_email_state'; // Position in the inbox, last check and recent results.
	const LOCK     = 'uf_editorial_email_lock';
	const MAIL_ID  = '_ed_mail_id'; // Hash of the Message-ID, to never import an email twice.

	const MAX_PER_RUN  = 20;
	const MAX_SECONDS  = 60;
	const MAX_BYTES    = 3145728; // Read of each email: the text comes before the attachments.
	const MAX_ATTEMPTS = 3;
	const LOG_SIZE     = 50;

	public static function init() {
		add_filter( 'cron_schedules', [ __CLASS__, 'add_schedule' ] ); // phpcs:ignore WordPress.WP.CronInterval
		add_action( self::CRON, [ __CLASS__, 'run' ] );
		add_action( 'admin_init', [ __CLASS__, 'keep_schedule' ] );
		add_action( 'admin_menu', [ __CLASS__, 'menu' ] );
		add_action( 'admin_notices', [ __CLASS__, 'failure_notice' ] );
		add_action( 'admin_post_uf_editorial_email_save', [ __CLASS__, 'save' ] );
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
			'attempts'      => 0,    // Failed attempts at the email after last_uid.
			'checked'       => 0,
			'error'         => '',
			'failing_since' => 0,
			'login_refused' => 0,
			'log'           => [],
		] );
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

	public static function add_schedule( $schedules ) {
		$schedules[ self::SCHEDULE ] = [
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => 'Every 5 minutes (Editorial Desk)',
		];
		return $schedules;
	}

	public static function keep_schedule() {
		$scheduled = wp_next_scheduled( self::CRON );
		if ( self::settings()['enabled'] && ! $scheduled ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, self::SCHEDULE, self::CRON );
		} elseif ( ! self::settings()['enabled'] && $scheduled ) {
			self::unschedule();
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/* ---------------------------------------------------------------
	 * Import
	 * ------------------------------------------------------------- */

	/** Read the new emails. Runs every 5 minutes and from the settings page. */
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
			delete_transient( self::LOCK );
		}
	}

	/** @return string An error that stopped the import, or ''. */
	private static function import( UF_Editorial_IMAP $imap, array $settings, array &$state ) {
		$password = self::password();
		if ( '' === $password ) {
			return __( 'Type the email password again and save.', 'underfloripa-editorial' );
		}

		$started = time();
		$imap->connect( $settings['host'], $settings['port'] );
		$imap->login( $settings['user'], $password );
		list( $validity, $newest ) = $imap->examine( 'INBOX' );

		$account = md5( strtolower( $settings['host'] . '|' . $settings['user'] ) );
		if ( null === $state['last_uid'] || $state['account'] !== $account || $state['validity'] !== $validity ) {
			$state['account']  = $account;
			$state['validity'] = $validity;
			$state['last_uid'] = $newest;
			$state['attempts'] = 0;
			return UF_Editorial_Email_Filter::problem();
		}

		// Without the filter nothing is imported; the emails wait in the inbox.
		$problem = UF_Editorial_Email_Filter::problem();
		if ( '' !== $problem ) {
			return $problem;
		}

		foreach ( array_slice( $imap->uids_after( $state['last_uid'] ), 0, self::MAX_PER_RUN ) as $uid ) {
			if ( time() - $started > self::MAX_SECONDS ) {
				break; // The next run continues from here.
			}

			$raw = $imap->fetch( $uid, self::MAX_BYTES );
			if ( '' !== $raw ) { // Empty: deleted in the meantime.
				$email  = UF_Editorial_Email_Parser::parse( $raw );
				$result = self::process( $email, $settings['model'] );
				if ( is_wp_error( $result ) ) {
					if ( UF_Editorial_Email_Filter::UNAVAILABLE === $result->get_error_code() ) {
						return $result->get_error_message();
					}
					// Something about this one email. Don't let it hold up the others for ever.
					if ( ++$state['attempts'] < self::MAX_ATTEMPTS ) {
						return $result->get_error_message();
					}
					$result = [
						'result' => 'failed',
						'reason' => $result->get_error_message(),
					];
				}
				array_unshift( $state['log'], $result + [
					'time'    => time(),
					'from'    => $email['from_name'] ?: $email['from_email'],
					'subject' => $email['subject'],
				] );
				$state['log'] = array_slice( $state['log'], 0, self::LOG_SIZE );
			}

			$state['last_uid'] = $uid;
			$state['attempts'] = 0;
			self::save_state( $state ); // A crash must not repeat what is done.
		}
		return '';
	}

	/** @return array|WP_Error The line for the log. */
	private static function process( array $email, $model ) {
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

		$post_id = self::create_story( $email );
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

	private static function create_story( array $email ) {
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

		return wp_insert_post( wp_slash( [
			'post_type'    => UF_Editorial_Desk::STORY,
			'post_status'  => 'publish', // On the desk; nothing here is public.
			'post_author'  => 0,
			'post_title'   => $title,
			'post_content' => $html . "\n" . $email['html'],
			'meta_input'   => [
				'ed_priority'  => '3',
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
			<p style="max-width:680px"><?php esc_html_e( 'New emails become unassigned story ideas. An AI filter first leaves out spam, business and private messages. The inbox is only read: nothing in it is deleted, moved or marked as read, and emails from before you turn this on are ignored.', 'underfloripa-editorial' ); ?></p>

			<?php self::status( $settings, $state ); ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="off">
				<input type="hidden" name="action" value="uf_editorial_email_save">
				<?php wp_nonce_field( 'uf_editorial_email_save' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Import', 'underfloripa-editorial' ); ?></th>
						<td><label><input type="checkbox" name="enabled" value="1" <?php checked( $settings['enabled'] ); ?>> <?php esc_html_e( 'Check the inbox every 5 minutes', 'underfloripa-editorial' ); ?></label></td>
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
			/* translators: %s: date and time. */
			$text = sprintf( __( 'Connected. Last check: %s.', 'underfloripa-editorial' ), wp_date( 'd/m/Y H:i', $state['checked'] ) );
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

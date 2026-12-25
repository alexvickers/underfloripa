<?php
/**
 * A small read-only IMAP client: just enough to read the new messages of the inbox.
 *
 * PHP's own imap extension is not used because it is no longer part of PHP
 * since 8.4 and shared hosts often leave it off. The inbox is opened with
 * EXAMINE, so nothing in the mailbox can be changed, moved or marked as read.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UF_Editorial_IMAP_Exception extends Exception {}

/** The server refused the user or password. */
class UF_Editorial_IMAP_Login_Exception extends UF_Editorial_IMAP_Exception {}

class UF_Editorial_IMAP {

	const TIMEOUT = 15;
	const BUSY    = 1; // Exception code: the server says to try again later (RFC 5530).

	/** @var resource|null */
	private $stream;
	private $tag = 0;

	public function connect( $host, $port ) {
		$ssl = apply_filters( 'uf_editorial_imap_ssl_options', [
			'verify_peer'       => true,
			'verify_peer_name'  => true,
			'allow_self_signed' => false,
			'peer_name'         => $host,
			'SNI_enabled'       => true,
			'cafile'            => ABSPATH . WPINC . '/certificates/ca-bundle.crt',
		] );

		// The warning says why a certificate was refused; keep it for the error message.
		$reason = '';
		set_error_handler( static function ( $code, $message ) use ( &$reason ) {
			$reason .= ' ' . $message;
			return true;
		} );
		$errno        = 0;
		$error        = '';
		$this->stream = stream_socket_client( 'ssl://' . $host . ':' . (int) $port, $errno, $error, self::TIMEOUT, STREAM_CLIENT_CONNECT, stream_context_create( [ 'ssl' => $ssl ] ) );
		restore_error_handler();

		if ( ! $this->stream ) {
			$this->stream = null;
			if ( false !== stripos( $reason, 'certificate' ) || false !== stripos( $reason, 'peer' ) ) {
				/* translators: %s: server name. */
				throw new UF_Editorial_IMAP_Exception( sprintf( __( 'The security certificate does not match %s. Use the server name shown in your email settings.', 'underfloripa-editorial' ), $host ) );
			}
			/* translators: %s: server name. */
			throw new UF_Editorial_IMAP_Exception( sprintf( __( 'Could not connect to %s. Check the server and port.', 'underfloripa-editorial' ), $host ) );
		}

		stream_set_timeout( $this->stream, self::TIMEOUT );
		$this->read_line(); // Greeting.
	}

	public function login( $user, $password ) {
		try {
			$this->command( 'LOGIN ' . self::quote( $user ) . ' ' . self::quote( $password ) );
		} catch ( UF_Editorial_IMAP_Exception $e ) {
			if ( ! $this->stream || self::BUSY === $e->getCode() ) {
				throw $e; // The connection dropped or the server is busy: not a wrong password.
			}
			throw new UF_Editorial_IMAP_Login_Exception( __( 'The server refused the email address or password.', 'underfloripa-editorial' ) );
		}
	}

	/**
	 * Open a folder read-only.
	 *
	 * @return array{0:string,1:int} Its UIDVALIDITY (when it changes, the server has
	 *                               renumbered the messages) and its highest UID so far.
	 */
	public function examine( $folder ) {
		$validity = '0';
		$next     = 0;
		foreach ( $this->command( 'EXAMINE ' . self::quote( $folder ) ) as $response ) {
			if ( preg_match( '/\[UIDVALIDITY (\d+)\]/i', $response['line'], $m ) ) {
				$validity = $m[1];
			} elseif ( preg_match( '/\[UIDNEXT (\d+)\]/i', $response['line'], $m ) ) {
				$next = (int) $m[1];
			}
		}
		if ( ! $next ) { // Optional in the protocol.
			$uids = $this->uids_after( 0 );
			$next = $uids ? end( $uids ) + 1 : 1;
		}
		return [ $validity, $next - 1 ];
	}

	/** UIDs above $after, lowest first. */
	public function uids_after( $after ) {
		// "n:*" always matches the last message, even when it is older than n.
		return array_values( array_filter( $this->uids( (int) $after + 1 ), static function ( $uid ) use ( $after ) {
			return $uid > (int) $after;
		} ) );
	}

	/** UIDs of all messages, lowest first. */
	public function all_uids() {
		return $this->uids( 1 );
	}

	// Lists the messages instead of using SEARCH, whose support varies more between servers.
	private function uids( $from ) {
		$uids = [];
		foreach ( $this->command( 'UID FETCH ' . $from . ':* (UID)' ) as $response ) {
			if ( preg_match( '/^\* \d+ FETCH \(.*\bUID (\d+)/i', $response['line'], $m ) ) {
				$uids[] = (int) $m[1];
			}
		}
		sort( $uids );
		return $uids;
	}

	/**
	 * The start of a message: enough for its text, without loading big attachments.
	 *
	 * @return string|null Null when the message no longer exists.
	 */
	public function fetch( $uid, $max_bytes ) {
		$exists = false;
		// Not every server supports reading only a part, so ask for the whole message if that fails.
		foreach ( [ '<0.' . (int) $max_bytes . '>', '' ] as $part ) {
			try {
				$responses = $this->command( 'UID FETCH ' . (int) $uid . ' (UID BODY.PEEK[]' . $part . ')' );
			} catch ( UF_Editorial_IMAP_Exception $e ) {
				if ( ! $this->stream || '' === $part ) {
					throw $e;
				}
				continue;
			}
			foreach ( $responses as $response ) {
				if ( preg_match( '/^\* \d+ FETCH .*\bUID ' . (int) $uid . '\b/i', $response['line'] ) ) {
					$exists = true;
					if ( $response['literals'] && '' !== $response['literals'][0] ) {
						return $response['literals'][0];
					}
				}
			}
		}
		return $exists ? '' : null;
	}

	public function close() {
		if ( $this->stream ) {
			fwrite( $this->stream, "Z LOGOUT\r\n" );
			fclose( $this->stream );
			$this->stream = null;
		}
	}

	/** Send a command and return its untagged responses. */
	private function command( $command ) {
		$tag = 'A' . ( ++$this->tag );
		if ( ! $this->stream || false === fwrite( $this->stream, $tag . ' ' . $command . "\r\n" ) ) {
			$this->lost();
		}

		$responses = [];
		while ( true ) {
			$response = $this->read_response();
			if ( 0 === strpos( $response['line'], $tag . ' ' ) ) {
				if ( ! preg_match( '/^\S+ OK\b/i', $response['line'] ) ) {
					$busy = preg_match( '/\[(?:UNAVAILABLE|INUSE|LIMIT|SERVERBUG)\]/i', $response['line'] );
					throw new UF_Editorial_IMAP_Exception( __( 'The email server refused the request.', 'underfloripa-editorial' ), $busy ? self::BUSY : 0 );
				}
				return $responses;
			}
			$responses[] = $response;
		}
	}

	/** One response, with its {n} literals pulled out of the line. */
	private function read_response() {
		$line     = $this->read_line();
		$literals = [];
		while ( preg_match( '/\{(\d+)\}$/', $line, $m ) ) {
			$left = (int) $m[1];
			$data = '';
			while ( $left > 0 ) {
				$chunk = fread( $this->stream, min( 65536, $left ) );
				if ( false === $chunk || '' === $chunk ) {
					$this->lost();
				}
				$data .= $chunk;
				$left -= strlen( $chunk );
			}
			$literals[] = $data;
			$line       = substr( $line, 0, -strlen( $m[0] ) ) . $this->read_line();
		}
		return [
			'line'     => $line,
			'literals' => $literals,
		];
	}

	private function read_line() {
		$line = fgets( $this->stream );
		if ( false === $line ) {
			$this->lost();
		}
		return rtrim( $line, "\r\n" );
	}

	private function lost() {
		if ( $this->stream ) {
			fclose( $this->stream );
			$this->stream = null;
		}
		throw new UF_Editorial_IMAP_Exception( __( 'The connection to the email server was lost.', 'underfloripa-editorial' ) );
	}

	private static function quote( $value ) {
		return '"' . addcslashes( str_replace( [ "\r", "\n", "\0" ], '', (string) $value ), '"\\' ) . '"';
	}
}

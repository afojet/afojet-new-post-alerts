<?php
/**
 * WhatsApp webhooks.
 *
 * /wp-json/afpp/v1/webhook         Meta WhatsApp Cloud API (signed with the app secret)
 * /wp-json/afpp/v1/afojet-webhook  Afojet WhatsApp API (signed with the webhook's whsec_ secret)
 *
 * - Readers who reply STOP (or tap "Stop promotions") are unsubscribed; START subscribes them again.
 * - Delivery and read receipts are saved against each sent message.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFPP_Webhook {

	const STOP_WORDS  = array( 'stop', 'unsubscribe', 'stop promotions', 'cancel', 'optout', 'opt out' );
	const START_WORDS = array( 'start', 'subscribe', 'resume' );

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public static function url() {
		return rest_url( 'afpp/v1/webhook' );
	}

	public static function afojet_url() {
		return rest_url( 'afpp/v1/afojet-webhook' );
	}

	public function routes() {
		register_rest_route(
			'afpp/v1',
			'/webhook',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'verify' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'receive' ),
					'permission_callback' => array( $this, 'signed_by_meta' ),
				),
			)
		);
		register_rest_route(
			'afpp/v1',
			'/afojet-webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'receive_afojet' ),
				'permission_callback' => array( $this, 'signed_by_afojet' ),
			)
		);
	}

	/**
	 * Afojet signs every call: X-Afojet-Signature = "sha256=" . HMAC_SHA256( secret, timestamp . "." . body ).
	 *
	 * @return true|WP_Error
	 */
	public function signed_by_afojet( WP_REST_Request $request ) {
		$secret = (string) AFPP_Settings::get( 'afpp_afojet_secret' );
		if ( '' === $secret ) {
			return new WP_Error( 'afpp_no_secret', 'Add the webhook signing secret in New Post Alerts settings.', array( 'status' => 403 ) );
		}
		$ts  = (string) $request->get_header( 'x_afojet_timestamp' );
		$sig = (string) $request->get_header( 'x_afojet_signature' );
		if ( ! ctype_digit( $ts ) || abs( time() - (int) $ts ) > HOUR_IN_SECONDS ) {
			return new WP_Error( 'afpp_bad_timestamp', 'Old or missing timestamp.', array( 'status' => 401 ) );
		}
		$expected = 'sha256=' . hash_hmac( 'sha256', $ts . '.' . $request->get_body(), $secret );
		if ( '' === $sig || ! hash_equals( $expected, $sig ) ) {
			return new WP_Error( 'afpp_bad_signature', 'Invalid signature.', array( 'status' => 401 ) );
		}
		return true;
	}

	/** Afojet events: message.status, contact.opt_change, message.received. */
	public function receive_afojet( WP_REST_Request $request ) {
		$data  = json_decode( $request->get_body(), true );
		$event = is_array( $data ) && isset( $data['event'] ) ? (string) $data['event'] : '';
		$d     = is_array( $data ) && isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();

		if ( 'message.status' === $event && ! empty( $d['id'] ) ) {
			self::apply_status( (string) $d['id'], isset( $d['status'] ) ? (string) $d['status'] : '', isset( $d['error'] ) ? (string) $d['error'] : '', $d );
		} elseif ( 'contact.opt_change' === $event && ! empty( $d['phone'] ) ) {
			self::apply_opt( (string) $d['phone'], ! empty( $d['opted_in'] ) );
		} elseif ( 'message.received' === $event && ! empty( $d['from'] ) ) {
			self::apply_reply( (string) $d['from'], isset( $d['text'] ) ? (string) $d['text'] : '', $d );
		}
		update_option( 'afpp_afojet_last_seen', time(), false );
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	/** Meta calls this once when you save the webhook, and expects the challenge back as plain text. */
	public function verify( WP_REST_Request $request ) {
		$mode      = (string) $request->get_param( 'hub_mode' );
		$token     = (string) $request->get_param( 'hub_verify_token' );
		$challenge = (string) $request->get_param( 'hub_challenge' );
		$expected  = (string) get_option( 'afpp_webhook_token' );

		if ( 'subscribe' === $mode && '' !== $expected && hash_equals( $expected, $token ) ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo esc_html( preg_replace( '/[^A-Za-z0-9_\-]/', '', $challenge ) );
			exit;
		}
		return new WP_REST_Response( array( 'error' => 'forbidden' ), 403 );
	}

	/**
	 * Only Meta may post to the webhook: every call must carry a valid X-Hub-Signature-256 made with
	 * the app secret. Without an app secret saved, incoming calls are refused.
	 *
	 * @return true|WP_Error
	 */
	public function signed_by_meta( WP_REST_Request $request ) {
		$secret = (string) AFPP_Settings::get( 'afpp_app_secret' );
		if ( '' === $secret ) {
			return new WP_Error( 'afpp_no_app_secret', 'Add the app secret in New Post Alerts settings to receive webhook calls.', array( 'status' => 403 ) );
		}
		$sig      = (string) $request->get_header( 'x_hub_signature_256' );
		$expected = 'sha256=' . hash_hmac( 'sha256', $request->get_body(), $secret );
		if ( '' === $sig || ! hash_equals( $expected, $sig ) ) {
			return new WP_Error( 'afpp_bad_signature', 'Invalid signature.', array( 'status' => 401 ) );
		}
		return true;
	}

	public function receive( WP_REST_Request $request ) {
		$data = json_decode( $request->get_body(), true );
		if ( ! is_array( $data ) || empty( $data['entry'] ) ) {
			return new WP_REST_Response( array( 'ok' => true ), 200 );
		}

		foreach ( (array) $data['entry'] as $entry ) {
			foreach ( (array) ( isset( $entry['changes'] ) ? $entry['changes'] : array() ) as $change ) {
				$value = isset( $change['value'] ) ? $change['value'] : array();
				foreach ( (array) ( isset( $value['messages'] ) ? $value['messages'] : array() ) as $message ) {
					$this->handle_message( $message );
				}
				foreach ( (array) ( isset( $value['statuses'] ) ? $value['statuses'] : array() ) as $status ) {
					$this->handle_status( $status );
				}
			}
		}
		update_option( 'afpp_webhook_last_seen', time(), false );

		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	private function handle_message( array $message ) {
		$text = '';
		if ( isset( $message['text']['body'] ) ) {
			$text = $message['text']['body'];
		} elseif ( isset( $message['button']['text'] ) ) {
			$text = $message['button']['text'];
		} elseif ( isset( $message['interactive']['button_reply']['title'] ) ) {
			$text = $message['interactive']['button_reply']['title'];
		}
		self::apply_reply( isset( $message['from'] ) ? (string) $message['from'] : '', (string) $text, $message );
	}

	private function handle_status( array $status ) {
		$error = ! empty( $status['errors'][0]['title'] ) ? (string) $status['errors'][0]['title'] : '';
		self::apply_status( isset( $status['id'] ) ? (string) $status['id'] : '', isset( $status['status'] ) ? (string) $status['status'] : '', $error, $status );
	}

	/**
	 * A reader wrote to us: STOP unsubscribes, START subscribes again. Used by every provider's webhook.
	 *
	 * @param string $from    Number (any format).
	 * @param string $text    Message text.
	 * @param array  $message Raw message, for the afpp_webhook_message action.
	 */
	public static function apply_reply( $from, $text, $message = array() ) {
		$from = preg_replace( '/\D+/', '', (string) $from );
		if ( ! $from ) {
			return;
		}
		$text = strtolower( trim( (string) $text ) );
		$row  = AFPP_Subscribers::by_phone( $from );
		if ( $row ) {
			if ( in_array( $text, self::STOP_WORDS, true ) ) {
				AFPP_Subscribers::set_status( $row->id, 'unsubscribed' );
			} elseif ( in_array( $text, self::START_WORDS, true ) && in_array( $row->status, array( 'unsubscribed', 'bounced' ), true ) ) {
				AFPP_Subscribers::set_status( $row->id, 'active' );
			}
		}
		do_action( 'afpp_webhook_message', (array) $message, $row );
	}

	/** The provider says a number opted out (false) or back in (true). */
	public static function apply_opt( $phone, $opted_in ) {
		$row = AFPP_Subscribers::by_phone( preg_replace( '/\D+/', '', (string) $phone ) );
		if ( ! $row ) {
			return;
		}
		if ( ! $opted_in && 'unsubscribed' !== $row->status ) {
			AFPP_Subscribers::set_status( $row->id, 'unsubscribed' );
		} elseif ( $opted_in && in_array( $row->status, array( 'unsubscribed', 'bounced' ), true ) ) {
			AFPP_Subscribers::set_status( $row->id, 'active' );
		}
	}

	/**
	 * Save a delivery receipt against the sent message. Used by every provider's webhook.
	 *
	 * @param string $message_id Id the provider returned when sending (wamid, SM…).
	 * @param string $state      sent | delivered | read | failed (undelivered counts as failed).
	 * @param string $error      Reason when failed.
	 * @param array  $raw        Raw status, for the afpp_webhook_status action.
	 */
	public static function apply_status( $message_id, $state, $error = '', $raw = array() ) {
		global $wpdb;
		$wamid = sanitize_text_field( (string) $message_id );
		$state = sanitize_key( (string) $state );
		if ( 'undelivered' === $state ) {
			$state = 'failed';
		}
		if ( ! $wamid || ! in_array( $state, array( 'sent', 'delivered', 'read', 'failed' ), true ) ) {
			return;
		}
		$q = AFPP_DB::queue();
		// Never move backwards (a late "delivered" must not overwrite "read").
		$rank = array(
			'sent'      => 1,
			'delivered' => 2,
			'read'      => 3,
			'failed'    => 4,
		);
		$wpdb->query( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				"UPDATE %i SET delivery = %s WHERE wamid = %s AND ( CASE delivery WHEN 'sent' THEN 1 WHEN 'delivered' THEN 2 WHEN 'read' THEN 3 WHEN 'failed' THEN 4 ELSE 0 END ) < %d",
				$q,
				$state,
				$wamid,
				$rank[ $state ]
			)
		);
		if ( 'failed' === $state && '' !== $error ) {
			$wpdb->update( $q, array( 'error' => substr( sanitize_text_field( $error ), 0, 250 ) ), array( 'wamid' => $wamid ) ); // phpcs:ignore WordPress.DB
		}
		do_action( 'afpp_webhook_status', $wamid, $state, (array) $raw );
	}
}

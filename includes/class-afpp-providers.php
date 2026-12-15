<?php
/**
 * WhatsApp sending providers.
 *
 * Every message is built once in the WhatsApp Cloud API "components" format (header / body / button).
 * Each provider turns that into its own request. The free plugin has two providers:
 *
 * - Meta WhatsApp Cloud API (your own Meta app)
 * - Afojet WhatsApp API (afoWA, a ready WhatsApp Business API account from afojet.com)
 *
 * The Pro add-on registers more providers through the afpp_whatsapp_providers filter.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base class for a provider.
 */
abstract class AFPP_Provider {

	/** Unique key saved in the afpp_provider option. */
	abstract public function id();

	/** Name shown in the settings. */
	abstract public function label();

	/** One line under the name. */
	public function description() {
		return '';
	}

	/** Are the credentials saved? */
	abstract public function is_configured();

	/**
	 * Send one approved template.
	 *
	 * @param string $to         Digits with country code.
	 * @param string $template   Template name (or the provider's own id for it).
	 * @param string $lang       Template language code.
	 * @param array  $components Cloud API components.
	 * @return string|WP_Error Message id or error.
	 */
	abstract public function send( $to, $template, $lang, array $components );

	/** Print the provider's settings fields (inside the WhatsApp API settings form). */
	public function render_fields() {}

	/** What works with this provider: receipts (delivered/read), stop (STOP replies), header_image. */
	public function supports( $feature ) {
		return in_array( $feature, array( 'receipts', 'stop', 'header_image' ), true );
	}

	/** Option holding the time of the last webhook call, or '' when the provider has no webhook. */
	public function webhook_option() {
		return '';
	}

	/** Does the template field hold something other than a template name? Returns a label, or ''. */
	public function template_label() {
		return '';
	}

	/** Did the recipient cause this error (bad number, opted out)? Such numbers are marked "bounced". */
	public function is_recipient_error( WP_Error $error ) {
		return false;
	}

	/** Pro-only provider shown as a teaser when Pro is not active. */
	public function is_pro_only() {
		return false;
	}

	/** Can New Post Alerts create templates in this provider's account? */
	public function can_create_templates() {
		return false;
	}

	/** Settings still missing before templates can be created ('' when ready). */
	public function template_setup_missing() {
		return $this->is_configured() ? '' : __( 'Save your API settings first.', 'afojet-new-post-alerts' );
	}

	/**
	 * Create one template and submit it for approval.
	 *
	 * @param array $spec See AFPP_Template_Maker::specs().
	 * @return array{value:string,id:string,status:string,reason:string,existing?:bool}|WP_Error
	 *         value = what goes in the template setting (name, or the provider's id for it).
	 */
	public function create_template( array $spec ) {
		return new WP_Error( 'unsupported', __( 'This provider does not let plugins create templates. Create it by hand as shown below.', 'afojet-new-post-alerts' ) );
	}

	/**
	 * Approval state of a template this plugin created.
	 *
	 * @param array $made Saved record: value, id, name, language.
	 * @return array{status:string,reason:string}|WP_Error status: approved|pending|rejected|paused|disabled|missing
	 */
	public function template_status( array $made ) {
		return new WP_Error( 'unsupported', __( 'Status checks are not available for this provider.', 'afojet-new-post-alerts' ) );
	}

	/** Map a provider's status word to approved|pending|rejected|paused|disabled|missing. */
	protected static function status_word( $status ) {
		$s = strtolower( (string) $status );
		if ( in_array( $s, array( 'approved', 'active' ), true ) ) {
			return 'approved';
		}
		if ( in_array( $s, array( 'rejected', 'paused', 'disabled' ), true ) ) {
			return $s;
		}
		return 'pending';
	}

	/** Shared helper: POST JSON and decode the answer. */
	protected function post_json( $url, array $body, array $headers = array(), $method = 'POST' ) {
		$response = wp_remote_request(
			$url,
			array(
				'method'  => $method,
				'timeout' => 20,
				'headers' => array_merge(
					array(
						'Content-Type' => 'application/json',
						'Accept'       => 'application/json',
					),
					$headers
				),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'network', $response->get_error_message() );
		}
		return array(
			'status' => (int) wp_remote_retrieve_response_code( $response ),
			'body'   => json_decode( wp_remote_retrieve_body( $response ), true ),
			'raw'    => (string) wp_remote_retrieve_body( $response ),
		);
	}

	/** Shared helper: GET and decode JSON. */
	protected function get_json( $url, array $headers = array() ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 20,
				'headers' => array_merge( array( 'Accept' => 'application/json' ), $headers ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'network', $response->get_error_message() );
		}
		return array(
			'status' => (int) wp_remote_retrieve_response_code( $response ),
			'body'   => json_decode( wp_remote_retrieve_body( $response ), true ),
			'raw'    => (string) wp_remote_retrieve_body( $response ),
		);
	}
}

/**
 * Meta WhatsApp Cloud API (graph.facebook.com).
 */
class AFPP_Provider_Meta extends AFPP_Provider {

	public function id() {
		return 'meta';
	}

	public function label() {
		return __( 'Meta WhatsApp Cloud API', 'afojet-new-post-alerts' );
	}

	public function description() {
		return __( 'Your own app on Meta for Developers. Meta charges per message.', 'afojet-new-post-alerts' );
	}

	public function is_configured() {
		return AFPP_Settings::get( 'afpp_phone_number_id' ) && AFPP_Settings::get( 'afpp_access_token' );
	}

	public function send( $to, $template, $lang, array $components ) {
		$number_id = AFPP_Settings::get( 'afpp_phone_number_id' );
		$token     = AFPP_Settings::get( 'afpp_access_token' );
		if ( ! $number_id || ! $token ) {
			return new WP_Error( 'not_configured', __( 'WhatsApp API is not set up yet.', 'afojet-new-post-alerts' ) );
		}

		$payload = array(
			'messaging_product' => 'whatsapp',
			'to'                => $to,
			'type'              => 'template',
			'template'          => array(
				'name'     => $template,
				'language' => array( 'code' => $lang ),
			),
		);
		if ( $components ) {
			$payload['template']['components'] = array_values( $components );
		}
		$payload = apply_filters( 'afpp_whatsapp_payload', $payload, $to );

		$r = $this->post_json(
			'https://graph.facebook.com/' . rawurlencode( AFPP_Settings::get( 'afpp_graph_version' ) ) . '/' . rawurlencode( $number_id ) . '/messages',
			$payload,
			array( 'Authorization' => 'Bearer ' . $token )
		);
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$body = $r['body'];
		if ( $r['status'] < 200 || $r['status'] > 299 ) {
			$reason = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $r['status'];
			if ( ! empty( $body['error']['error_data']['details'] ) ) {
				$reason .= ' – ' . $body['error']['error_data']['details'];
			}
			$code = isset( $body['error']['code'] ) ? (int) $body['error']['code'] : 0;
			if ( $code && false === strpos( $reason, (string) $code ) ) {
				$reason = '(#' . $code . ') ' . $reason;
			}
			return new WP_Error( 'api_' . $code, $reason, array( 'code' => $code ) );
		}
		return isset( $body['messages'][0]['id'] ) ? (string) $body['messages'][0]['id'] : 'ok';
	}

	public function webhook_option() {
		return 'afpp_webhook_last_seen';
	}

	/* --- Templates (WhatsApp Business Management API) ------------------ */

	public function can_create_templates() {
		return true;
	}

	public function template_setup_missing() {
		if ( ! $this->is_configured() ) {
			return __( 'Save the Phone number ID and access token first.', 'afojet-new-post-alerts' );
		}
		if ( ! AFPP_Settings::get( 'afpp_waba_id' ) ) {
			return __( 'Add your WhatsApp Business Account ID on the WhatsApp API tab first (Meta for Developers → your app → WhatsApp → API Setup).', 'afojet-new-post-alerts' );
		}
		return '';
	}

	private static function graph_url( $path ) {
		return 'https://graph.facebook.com/' . rawurlencode( AFPP_Settings::get( 'afpp_graph_version' ) ) . '/' . ltrim( $path, '/' );
	}

	private static function graph_error( $r ) {
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$b      = $r['body'];
		$reason = isset( $b['error']['error_user_msg'] ) ? $b['error']['error_user_msg'] : ( isset( $b['error']['message'] ) ? $b['error']['message'] : 'HTTP ' . $r['status'] );
		$code   = isset( $b['error']['code'] ) ? (int) $b['error']['code'] : 0;
		return new WP_Error( 'api_' . $code, ( $code ? '(#' . $code . ') ' : '' ) . $reason, array( 'code' => $code ) );
	}

	/** Templates with this name, as Meta lists them. */
	private function find_templates( $name ) {
		$r = $this->get_json(
			add_query_arg(
				array(
					'name'   => $name,
					'fields' => 'id,name,status,language,category,rejected_reason',
					'limit'  => 50,
				),
				self::graph_url( rawurlencode( AFPP_Settings::get( 'afpp_waba_id' ) ) . '/message_templates' )
			),
			array( 'Authorization' => 'Bearer ' . AFPP_Settings::get( 'afpp_access_token' ) )
		);
		if ( is_wp_error( $r ) || $r['status'] < 200 || $r['status'] > 299 ) {
			return self::graph_error( $r );
		}
		$out = array();
		foreach ( isset( $r['body']['data'] ) ? (array) $r['body']['data'] : array() as $t ) {
			if ( isset( $t['name'] ) && $t['name'] === $name ) {
				$out[] = $t;
			}
		}
		return $out;
	}

	private static function reason_text( $t ) {
		$reason = isset( $t['rejected_reason'] ) ? (string) $t['rejected_reason'] : '';
		return ( '' === $reason || 'NONE' === $reason ) ? '' : str_replace( '_', ' ', strtolower( $reason ) );
	}

	public function create_template( array $spec ) {
		$missing = $this->template_setup_missing();
		if ( $missing ) {
			return new WP_Error( 'not_ready', $missing );
		}
		$existing = $this->find_templates( $spec['name'] );
		if ( is_wp_error( $existing ) ) {
			return $existing;
		}
		foreach ( $existing as $t ) {
			if ( isset( $t['language'] ) && $t['language'] === $spec['language'] ) {
				return array(
					'value'    => $spec['name'],
					'id'       => (string) $t['id'],
					'status'   => self::status_word( $t['status'] ),
					'reason'   => self::reason_text( $t ),
					'existing' => true,
				);
			}
		}

		if ( 'authentication' === $spec['category'] ) {
			$components = array(
				array(
					'type'                        => 'BODY',
					'add_security_recommendation' => true,
				),
				array(
					'type'                    => 'FOOTER',
					'code_expiration_minutes' => (int) $spec['expiry'],
				),
				array(
					'type'    => 'BUTTONS',
					'buttons' => array(
						array(
							'type'     => 'OTP',
							'otp_type' => 'COPY_CODE',
							'text'     => __( 'Copy code', 'afojet-new-post-alerts' ),
						),
					),
				),
			);
		} else {
			$components = array();
			if ( ! empty( $spec['header_image'] ) ) {
				$handle = $this->upload_sample( AFPP_Template_Maker::sample_image() );
				if ( is_wp_error( $handle ) ) {
					return $handle;
				}
				$components[] = array(
					'type'    => 'HEADER',
					'format'  => 'IMAGE',
					'example' => array( 'header_handle' => array( $handle ) ),
				);
			}
			$body = array(
				'type' => 'BODY',
				'text' => $spec['body'],
			);
			if ( $spec['examples'] ) {
				$body['example'] = array( 'body_text' => array( array_values( $spec['examples'] ) ) );
			}
			$components[] = $body;
			if ( '' !== $spec['footer'] ) {
				$components[] = array(
					'type' => 'FOOTER',
					'text' => $spec['footer'],
				);
			}
			if ( $spec['button'] ) {
				$components[] = array(
					'type'    => 'BUTTONS',
					'buttons' => array(
						array(
							'type'    => 'URL',
							'text'    => $spec['button']['text'],
							'url'     => $spec['button']['url'] . '{{1}}',
							'example' => array( $spec['button']['example'] ),
						),
					),
				);
			}
		}

		$r = $this->post_json(
			self::graph_url( rawurlencode( AFPP_Settings::get( 'afpp_waba_id' ) ) . '/message_templates' ),
			array(
				'name'       => $spec['name'],
				'language'   => $spec['language'],
				'category'   => strtoupper( $spec['category'] ),
				'components' => $components,
			),
			array( 'Authorization' => 'Bearer ' . AFPP_Settings::get( 'afpp_access_token' ) )
		);
		if ( is_wp_error( $r ) || $r['status'] < 200 || $r['status'] > 299 ) {
			return self::graph_error( $r );
		}
		return array(
			'value'  => $spec['name'],
			'id'     => isset( $r['body']['id'] ) ? (string) $r['body']['id'] : '',
			'status' => self::status_word( isset( $r['body']['status'] ) ? $r['body']['status'] : 'pending' ),
			'reason' => '',
		);
	}

	/** Upload a sample picture for an image header (Resumable Upload API) and return its handle. */
	private function upload_sample( $image ) {
		if ( is_wp_error( $image ) ) {
			return $image;
		}
		$token = AFPP_Settings::get( 'afpp_access_token' );
		$app   = (string) apply_filters( 'afpp_meta_app_id', '' );
		if ( '' === $app ) {
			$r = $this->get_json( self::graph_url( 'app' ), array( 'Authorization' => 'Bearer ' . $token ) );
			if ( is_wp_error( $r ) || empty( $r['body']['id'] ) ) {
				return new WP_Error( 'no_app', __( 'Could not find your Meta app from the access token, so the sample header picture cannot be uploaded. Turn off "Template has an image header" or create this template in WhatsApp Manager.', 'afojet-new-post-alerts' ) );
			}
			$app = (string) $r['body']['id'];
		}
		$start = $this->post_json(
			add_query_arg(
				array(
					'file_name'   => $image['name'],
					'file_length' => strlen( $image['bytes'] ),
					'file_type'   => $image['type'],
				),
				self::graph_url( rawurlencode( $app ) . '/uploads' )
			),
			array(),
			array( 'Authorization' => 'Bearer ' . $token )
		);
		if ( is_wp_error( $start ) || empty( $start['body']['id'] ) ) {
			return self::graph_error( $start );
		}
		$response = wp_remote_post(
			self::graph_url( $start['body']['id'] ),
			array(
				'timeout' => 60,
				'headers' => array(
					'Authorization' => 'OAuth ' . $token,
					'file_offset'   => '0',
				),
				'body'    => $image['bytes'],
			)
		);
		$body = is_wp_error( $response ) ? array() : json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['h'] ) ) {
			return new WP_Error( 'upload', __( 'Meta did not accept the sample header picture.', 'afojet-new-post-alerts' ) . ( isset( $body['error']['message'] ) ? ' ' . $body['error']['message'] : '' ) );
		}
		return (string) $body['h'];
	}

	public function template_status( array $made ) {
		if ( ! AFPP_Settings::get( 'afpp_waba_id' ) || ! $this->is_configured() ) {
			return new WP_Error( 'not_ready', $this->template_setup_missing() );
		}
		$list = $this->find_templates( $made['name'] );
		if ( is_wp_error( $list ) ) {
			return $list;
		}
		foreach ( $list as $t ) {
			if ( isset( $t['language'] ) && $t['language'] === $made['language'] ) {
				return array(
					'status' => self::status_word( $t['status'] ),
					'reason' => self::reason_text( $t ),
				);
			}
		}
		return array(
			'status' => 'missing',
			'reason' => '',
		);
	}

	public function is_recipient_error( WP_Error $error ) {
		$data = $error->get_error_data();
		$code = is_array( $data ) && isset( $data['code'] ) ? (int) $data['code'] : 0;
		// 131026 undeliverable, 131050 user stopped marketing messages, 131021 sending to self.
		return in_array( $code, array( 131026, 131050, 131021 ), true );
	}

	public function render_fields() {
		AFPP_Admin::card_open( __( 'Meta WhatsApp Cloud API', 'afojet-new-post-alerts' ), sprintf( /* translators: %s link */ __( 'Find these in Meta for Developers → your app → WhatsApp → API Setup. New to this? Follow the <a href="%s">Setup guide</a>.', 'afojet-new-post-alerts' ), esc_url( AFPP_Admin::url( 'guide' ) ) ) );
		AFPP_Admin::field( 'afpp_phone_number_id', __( 'Phone number ID', 'afojet-new-post-alerts' ), 'text', __( 'A long number like 1234567890123456 – not your phone number.', 'afojet-new-post-alerts' ) );
		AFPP_Admin::field( 'afpp_access_token', __( 'Permanent access token', 'afojet-new-post-alerts' ), 'secret', __( 'Use a System User token so it never expires (Setup guide, step 4).', 'afojet-new-post-alerts' ) );
		AFPP_Admin::field( 'afpp_waba_id', __( 'WhatsApp Business Account ID', 'afojet-new-post-alerts' ), 'text', __( 'Optional. Shown on the same API Setup page. Needed only to let New Post Alerts create your message templates for you (Setup guide, Part 2).', 'afojet-new-post-alerts' ) );
		AFPP_Admin::field( 'afpp_graph_version', __( 'Graph API version', 'afojet-new-post-alerts' ), 'text', __( 'Leave as is unless Meta tells you otherwise.', 'afojet-new-post-alerts' ) );
		AFPP_Admin::card_close();

		AFPP_Admin::card_open( __( 'Webhook (unsubscribe & delivery)', 'afojet-new-post-alerts' ), __( 'Paste these in your app → WhatsApp → Configuration → Webhook, then subscribe to the "messages" field.', 'afojet-new-post-alerts' ), 'webhook' );
		echo '<div class="afpp-field"><label>' . esc_html__( 'Callback URL', 'afojet-new-post-alerts' ) . '</label><div>';
		AFPP_Admin::copy_field( AFPP_Webhook::url() );
		echo '</div></div><div class="afpp-field"><label>' . esc_html__( 'Verify token', 'afojet-new-post-alerts' ) . '</label><div>';
		AFPP_Admin::copy_field( (string) get_option( 'afpp_webhook_token' ) );
		echo '<p class="description"><a href="' . esc_url( wp_nonce_url( AFPP_Admin::url( 'settings', array( 'afpp_action' => 'regen_token' ) ), 'afpp_action' ) ) . '">' . esc_html__( 'Make a new token', 'afojet-new-post-alerts' ) . '</a></p></div></div>';
		AFPP_Admin::field( 'afpp_app_secret', __( 'App secret (required for the webhook)', 'afojet-new-post-alerts' ), 'secret', __( 'App settings → Basic → App secret. Every webhook call must be signed with it; calls are refused until it is saved.', 'afojet-new-post-alerts' ) );
		AFPP_Admin::webhook_seen_note( 'afpp_webhook_last_seen' );
		AFPP_Admin::card_close();
	}
}

/**
 * Afojet WhatsApp API (afoWA) – https://www.afojet.com/services/whatsapp-api
 *
 * POST {base}/api/v1/whatsapp/messages with "Authorization: Bearer afo_wa_…".
 * Templates are looked up by name in the afoWA account, which also handles STOP replies.
 * Delivery receipts and STOP/START changes come back through an afoWA outgoing webhook.
 */
class AFPP_Provider_Afojet extends AFPP_Provider {

	public function id() {
		return 'afojet';
	}

	public function label() {
		return __( 'Afojet WhatsApp API', 'afojet-new-post-alerts' );
	}

	public function description() {
		return __( 'Ready-made WhatsApp Business API from afojet.com: no Meta app or tokens to manage.', 'afojet-new-post-alerts' );
	}

	public static function base_url() {
		return untrailingslashit( (string) apply_filters( 'afpp_afojet_api_base', 'https://www.afojet.com' ) );
	}

	public function is_configured() {
		return (bool) AFPP_Settings::get( 'afpp_afojet_key' );
	}

	public function send( $to, $template, $lang, array $components ) {
		$key = (string) AFPP_Settings::get( 'afpp_afojet_key' );
		if ( '' === $key ) {
			return new WP_Error( 'not_configured', __( 'Add your Afojet WhatsApp API key first.', 'afojet-new-post-alerts' ) );
		}
		$parts = AFPP_WhatsApp::flatten( $components );
		$body  = array(
			'to'       => $to,
			'template' => $template,
			'language' => $lang,
			'params'   => $parts['body'],
		);
		if ( $parts['header_image'] ) {
			$body['media'] = $parts['header_image'];
		}
		if ( $parts['buttons'] ) {
			$body['buttons'] = (object) $parts['buttons'];
		}
		if ( '' !== $parts['code'] ) {
			$body['code'] = $parts['code'];
		}
		$body = apply_filters( 'afpp_afojet_payload', $body, $to );

		$r = $this->post_json( self::base_url() . '/api/v1/whatsapp/messages', $body, array( 'Authorization' => 'Bearer ' . $key ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		if ( $r['status'] < 200 || $r['status'] > 299 ) {
			$code   = isset( $r['body']['error']['code'] ) ? sanitize_key( $r['body']['error']['code'] ) : 'http_' . $r['status'];
			$reason = isset( $r['body']['error']['message'] ) ? (string) $r['body']['error']['message'] : 'HTTP ' . $r['status'];
			return new WP_Error( 'afojet_' . $code, $reason, array( 'code' => $code ) );
		}
		return isset( $r['body']['id'] ) ? (string) $r['body']['id'] : 'ok';
	}

	public function webhook_option() {
		return 'afpp_afojet_last_seen';
	}

	/* --- Templates (afoWA /api/v1/whatsapp/templates) ------------------- */

	public function can_create_templates() {
		return true;
	}

	private static function api_error( $r ) {
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$code   = isset( $r['body']['error']['code'] ) ? sanitize_key( $r['body']['error']['code'] ) : 'http_' . $r['status'];
		$reason = isset( $r['body']['error']['message'] ) ? (string) $r['body']['error']['message'] : 'HTTP ' . $r['status'];
		if ( 404 === $r['status'] || 405 === $r['status'] ) {
			$reason = __( 'Your Afojet account cannot create templates from WordPress yet. Create them in Account → WhatsApp → Templates.', 'afojet-new-post-alerts' );
		}
		return new WP_Error( 'afojet_' . $code, $reason, array( 'code' => $code ) );
	}

	private function find_template( $name, $language ) {
		$r = $this->get_json(
			self::base_url() . '/api/v1/whatsapp/templates?fresh=1',
			array( 'Authorization' => 'Bearer ' . AFPP_Settings::get( 'afpp_afojet_key' ) )
		);
		if ( is_wp_error( $r ) || $r['status'] < 200 || $r['status'] > 299 ) {
			return self::api_error( $r );
		}
		foreach ( isset( $r['body']['templates'] ) ? (array) $r['body']['templates'] : array() as $t ) {
			if ( isset( $t['name'], $t['language'] ) && $t['name'] === $name && $t['language'] === $language ) {
				return $t;
			}
		}
		return null;
	}

	public function create_template( array $spec ) {
		$missing = $this->template_setup_missing();
		if ( $missing ) {
			return new WP_Error( 'not_ready', $missing );
		}
		$found = $this->find_template( $spec['name'], $spec['language'] );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		if ( $found ) {
			return array(
				'value'    => $spec['name'],
				'id'       => isset( $found['id'] ) ? (string) $found['id'] : '',
				'status'   => self::status_word( $found['status'] ),
				'reason'   => isset( $found['reason'] ) ? (string) $found['reason'] : '',
				'existing' => true,
			);
		}

		$body = array(
			'name'     => $spec['name'],
			'language' => $spec['language'],
			'category' => strtoupper( $spec['category'] ),
		);
		if ( 'authentication' === $spec['category'] ) {
			$body['auth'] = array(
				'securityRecommendation' => true,
				'expiryMinutes'          => (int) $spec['expiry'],
			);
		} else {
			$body['body']     = $spec['body'];
			$examples = array();
			foreach ( array_values( $spec['examples'] ) as $i => $value ) {
				$examples[ (string) ( $i + 1 ) ] = $value;
			}
			$body['examples'] = (object) $examples;
			$body['footer']   = $spec['footer'];
			if ( ! empty( $spec['header_image'] ) ) {
				$image = AFPP_Template_Maker::sample_image();
				if ( is_wp_error( $image ) ) {
					return $image;
				}
				$body['header'] = array(
					'type'        => 'IMAGE',
					'sample'      => base64_encode( $image['bytes'] ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary sample picture in a JSON body.
					'sample_name' => $image['name'],
				);
			}
			if ( $spec['button'] ) {
				$body['buttons'] = array(
					array(
						'type'    => 'URL',
						'text'    => $spec['button']['text'],
						'url'     => $spec['button']['url'] . '{{1}}',
						'example' => $spec['button']['example'],
					),
				);
			}
		}

		$r = $this->post_json( self::base_url() . '/api/v1/whatsapp/templates', $body, array( 'Authorization' => 'Bearer ' . AFPP_Settings::get( 'afpp_afojet_key' ) ) );
		if ( is_wp_error( $r ) || $r['status'] < 200 || $r['status'] > 299 ) {
			return self::api_error( $r );
		}
		return array(
			'value'  => $spec['name'],
			'id'     => isset( $r['body']['id'] ) ? (string) $r['body']['id'] : '',
			'status' => self::status_word( isset( $r['body']['status'] ) ? $r['body']['status'] : 'pending' ),
			'reason' => '',
		);
	}

	public function template_status( array $made ) {
		if ( ! $this->is_configured() ) {
			return new WP_Error( 'not_ready', $this->template_setup_missing() );
		}
		$found = $this->find_template( $made['name'], $made['language'] );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		if ( ! $found ) {
			return array(
				'status' => 'missing',
				'reason' => '',
			);
		}
		return array(
			'status' => self::status_word( $found['status'] ),
			'reason' => isset( $found['reason'] ) ? (string) $found['reason'] : '',
		);
	}

	public function is_recipient_error( WP_Error $error ) {
		$data = $error->get_error_data();
		$code = is_array( $data ) && isset( $data['code'] ) ? (string) $data['code'] : '';
		return in_array( $code, array( 'invalid_number', 'contact_opted_out' ), true );
	}

	public function render_fields() {
		AFPP_Admin::card_open(
			__( 'Afojet WhatsApp API', 'afojet-new-post-alerts' ),
			sprintf(
				/* translators: 1 sign-up link, 2 developer settings link */
				__( 'No account yet? <a href="%1$s" target="_blank" rel="noopener">Connect your WhatsApp number on afojet.com</a> (free plan available). Then create an API key in <a href="%2$s" target="_blank" rel="noopener">Account → WhatsApp → Developer</a>.', 'afojet-new-post-alerts' ),
				esc_url( self::base_url() . '/services/whatsapp-api' ),
				esc_url( self::base_url() . '/account/whatsapp' )
			)
		);
		AFPP_Admin::field( 'afpp_afojet_key', __( 'API key', 'afojet-new-post-alerts' ), 'secret', __( 'Starts with afo_wa_. Keep it private.', 'afojet-new-post-alerts' ) );
		AFPP_Admin::card_close();

		AFPP_Admin::card_open( __( 'Webhook (unsubscribe & delivery)', 'afojet-new-post-alerts' ), __( 'In Account → WhatsApp → Developer → Webhooks, add this URL with the events message.status and contact.opt_change, then paste the signing secret it shows.', 'afojet-new-post-alerts' ), 'webhook' );
		echo '<div class="afpp-field"><label>' . esc_html__( 'Webhook URL', 'afojet-new-post-alerts' ) . '</label><div>';
		AFPP_Admin::copy_field( AFPP_Webhook::afojet_url() );
		echo '</div></div>';
		AFPP_Admin::field( 'afpp_afojet_secret', __( 'Signing secret', 'afojet-new-post-alerts' ), 'secret', __( 'Starts with whsec_. Calls are refused until it is saved.', 'afojet-new-post-alerts' ) );
		AFPP_Admin::webhook_seen_note( 'afpp_afojet_last_seen' );
		AFPP_Admin::card_close();
	}
}

/**
 * Placeholder for a provider that comes with Pro (shown greyed out in the free plugin).
 */
class AFPP_Provider_Pro_Teaser extends AFPP_Provider {

	private $key;
	private $name;

	public function __construct( $key, $name ) {
		$this->key  = $key;
		$this->name = $name;
	}

	public function id() {
		return $this->key;
	}

	public function label() {
		return $this->name;
	}

	public function description() {
		return __( 'Available in New Post Alerts Pro.', 'afojet-new-post-alerts' );
	}

	public function is_configured() {
		return false;
	}

	public function send( $to, $template, $lang, array $components ) {
		return new WP_Error( 'pro_only', __( 'This provider needs New Post Alerts Pro.', 'afojet-new-post-alerts' ) );
	}

	public function is_pro_only() {
		return true;
	}
}

/**
 * Provider registry.
 */
class AFPP_Providers {

	private static $cache = null;

	/** @return AFPP_Provider[] keyed by id. */
	public static function all() {
		if ( null === self::$cache ) {
			$list = array(
				'meta'   => new AFPP_Provider_Meta(),
				'afojet' => new AFPP_Provider_Afojet(),
			);
			$list = apply_filters( 'afpp_whatsapp_providers', $list );
			// Pro providers the free plugin only shows as a teaser.
			foreach ( array( 'wati' => 'Wati', 'twilio' => 'Twilio WhatsApp', 'aisensy' => 'AiSensy' ) as $key => $name ) {
				if ( ! isset( $list[ $key ] ) ) {
					$list[ $key ] = new AFPP_Provider_Pro_Teaser( $key, $name );
				}
			}
			self::$cache = $list;
		}
		return self::$cache;
	}

	/** Providers that can actually send (no teasers). */
	public static function usable() {
		return array_filter(
			self::all(),
			function ( $p ) {
				return ! $p->is_pro_only();
			}
		);
	}

	public static function get( $id ) {
		$all = self::usable();
		return isset( $all[ $id ] ) ? $all[ $id ] : $all['meta'];
	}

	public static function current() {
		return self::get( (string) get_option( 'afpp_provider', 'meta' ) );
	}

	/** Forget the list (after Pro registers providers late, in tests). */
	public static function reset() {
		self::$cache = null;
	}
}

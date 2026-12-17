<?php
/**
 * Front end: subscribe form (shortcode, after posts, floating button) and unsubscribe page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFPP_Subscribe_Form {

	private static $instance = null;
	private static $rendered = 0;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_shortcode( 'afpp_subscribe_form', array( $this, 'shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'init', array( $this, 'register_assets' ), 5 );
		add_filter( 'the_content', array( $this, 'after_content' ), 20 );
		add_action( 'wp_footer', array( $this, 'floating' ) );
		add_action( 'template_redirect', array( $this, 'unsubscribe_page' ) );

		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefix ) {
			add_action( $prefix . 'afpp_subscribe', array( $this, 'ajax_subscribe' ) );
			add_action( $prefix . 'afpp_verify', array( $this, 'ajax_verify' ) );
		}
	}

	public function register_assets() {
		wp_register_style( 'afpp-front', AFPP_URL . 'assets/css/front.css', array(), AFPP_Plugin::asset_version( 'assets/css/front.css' ) );
		wp_add_inline_style( 'afpp-front', '.afpp-form,.afpp-fab{--afpp-color:' . esc_attr( AFPP_Settings::get( 'afpp_color' ) ) . '}' );
		wp_register_script( 'afpp-front', AFPP_URL . 'assets/js/front.js', array(), AFPP_Plugin::asset_version( 'assets/js/front.js' ), true );
		wp_localize_script(
			'afpp-front',
			'AFPP',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'afpp_subscribe' ),
				'i18n'    => array(
					'wait'    => __( 'Please wait…', 'afojet-new-post-alerts' ),
					'network' => __( 'Something went wrong. Please try again.', 'afojet-new-post-alerts' ),
				),
			)
		);
	}

	/** Block "New Post Alerts subscribe form" (server-rendered, no build step). */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script( 'afpp-block', AFPP_URL . 'assets/js/block.js', array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor' ), AFPP_VERSION, true );
		register_block_type(
			'afojet/new-post-alerts-subscribe',
			array(
				'editor_script'   => 'afpp-block',
				'editor_style'    => 'afpp-front',
				'render_callback' => function () {
					return $this->render();
				},
			)
		);
	}

	public function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'title' => '',
				'text'  => '',
			),
			$atts,
			'afpp_subscribe_form'
		);
		return $this->render( $atts );
	}

	public function after_content( $content ) {
		if ( ! AFPP_Settings::enabled( 'afpp_auto_insert' ) || ! is_singular( AFPP_Broadcast::post_types() ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( has_shortcode( $content, 'afpp_subscribe_form' ) || has_block( 'afojet/new-post-alerts-subscribe' ) ) {
			return $content;
		}
		return $content . $this->render();
	}

	public function floating() {
		if ( ! AFPP_Settings::enabled( 'afpp_floating' ) || is_admin() ) {
			return;
		}
		?>
		<button type="button" class="afpp-fab" data-afpp-open aria-haspopup="dialog">
			<?php echo wp_kses( self::whatsapp_icon(), self::allowed_svg() ); ?>
			<span><?php esc_html_e( 'Get updates', 'afojet-new-post-alerts' ); ?></span>
		</button>
		<div class="afpp-modal" hidden role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( AFPP_Settings::get( 'afpp_form_title' ) ); ?>">
			<div class="afpp-modal__backdrop" data-afpp-close></div>
			<div class="afpp-modal__panel">
				<button type="button" class="afpp-modal__close" data-afpp-close aria-label="<?php esc_attr_e( 'Close', 'afojet-new-post-alerts' ); ?>">&times;</button>
				<?php echo wp_kses( $this->render( array( 'context' => 'modal' ) ), self::allowed_form_html() ); ?>
			</div>
		</div>
		<?php
	}

	public static function whatsapp_icon() {
		return '<svg class="afpp-wa-icon" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16.04 3C8.86 3 3.03 8.82 3.03 16c0 2.29.6 4.53 1.74 6.5L3 29l6.68-1.75A12.95 12.95 0 0 0 16.04 29C23.2 29 29 23.18 29 16S23.2 3 16.04 3Zm0 23.75c-1.97 0-3.9-.53-5.58-1.53l-.4-.24-3.97 1.04 1.06-3.86-.26-.41A10.72 10.72 0 0 1 5.27 16c0-5.93 4.83-10.76 10.77-10.76 5.93 0 10.75 4.83 10.75 10.76 0 5.94-4.82 10.75-10.75 10.75Zm5.9-8.05c-.32-.16-1.91-.94-2.21-1.05-.3-.11-.51-.16-.73.16-.21.32-.83 1.05-1.02 1.27-.19.21-.37.24-.7.08-.32-.16-1.36-.5-2.59-1.6-.96-.85-1.6-1.9-1.79-2.23-.19-.32-.02-.5.14-.66.15-.14.32-.37.48-.56.16-.19.21-.32.32-.54.11-.21.05-.4-.03-.56-.08-.16-.73-1.75-1-2.4-.26-.63-.53-.54-.73-.55h-.62c-.21 0-.56.08-.86.4-.3.32-1.13 1.1-1.13 2.69 0 1.58 1.16 3.12 1.32 3.33.16.21 2.28 3.48 5.52 4.88.77.33 1.37.53 1.84.68.77.25 1.48.21 2.03.13.62-.09 1.91-.78 2.18-1.53.27-.75.27-1.4.19-1.53-.08-.14-.29-.21-.62-.37Z"/></svg>';
	}

	public static function email_icon() {
		return '<svg class="afpp-wa-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm1 2.4V17h16V7.4l-8 5.3-8-5.3zM5.2 7l6.8 4.5L18.8 7H5.2z"/></svg>';
	}

	/**
	 * Channels readers can sign up on: whatsapp, email or both. The free plugin offers WhatsApp;
	 * Pro can add email.
	 *
	 * @return string[]
	 */
	public static function channels() {
		$channels = (array) apply_filters( 'afpp_form_channels', array( 'whatsapp' ) );
		$channels = array_values( array_intersect( array( 'whatsapp', 'email' ), $channels ) );
		return $channels ? $channels : array( 'whatsapp' );
	}

	/** The plugin's own icon (a bell in a speech bubble), used for branding in the admin. */
	public static function plugin_icon() {
		return '<svg class="afpp-plugin-icon" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path fill="currentColor" fill-rule="evenodd" d="M16 3C8.8 3 3 8.2 3 14.6c0 3.6 1.8 6.8 4.7 8.9L6.5 29l6-3.2c1.1.3 2.3.4 3.5.4 7.2 0 13-5.2 13-11.6S23.2 3 16 3zm0 5.2c-2.9 0-5 2.2-5 5v3.5l-1.6 2.1h13.2L21 16.7v-3.5c0-2.8-2.1-5-5-5zm-1.9 11.6a1.9 1.9 0 0 0 3.8 0z"/></svg>';
	}

	/** Tags allowed in the inline SVG icon (used with wp_kses when it is printed). */
	public static function allowed_svg() {
		return array(
			'svg'  => array(
				'class'       => true,
				'viewbox'     => true,
				'aria-hidden' => true,
				'focusable'   => true,
				'width'       => true,
				'height'      => true,
				'xmlns'       => true,
			),
			'path' => array(
				'fill'      => true,
				'fill-rule' => true,
				'd'         => true,
			),
		);
	}

	/** Tags allowed in the subscribe form and unsubscribe page (used with wp_kses when printed). */
	public static function allowed_form_html() {
		$common = array(
			'class'       => true,
			'id'          => true,
			'hidden'      => true,
			'role'        => true,
			'aria-live'   => true,
			'aria-hidden' => true,
			'aria-label'  => true,
			'data-*'      => true,
		);
		$allowed = array(
			'form'     => $common + array(
				'method'     => true,
				'action'     => true,
				'novalidate' => true,
			),
			'div'      => $common,
			'p'        => $common,
			'span'     => $common,
			'strong'   => $common,
			'em'       => $common,
			'h1'       => $common,
			'br'       => array(),
			'a'        => $common + array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
			'label'    => $common + array( 'for' => true ),
			'input'    => $common + array(
				'type'         => true,
				'name'         => true,
				'value'        => true,
				'placeholder'  => true,
				'required'     => true,
				'checked'      => true,
				'tabindex'     => true,
				'autocomplete' => true,
				'inputmode'    => true,
				'maxlength'    => true,
				'pattern'      => true,
			),
			'select'   => $common + array(
				'name'     => true,
				'required' => true,
			),
			'option'   => array(
				'value'    => true,
				'selected' => true,
			),
			'button'   => $common + array(
				'type'  => true,
				'name'  => true,
				'value' => true,
			),
			'fieldset' => $common,
			'legend'   => $common,
		);
		/** Add-ons that add fields to the form can allow more tags here. */
		return apply_filters( 'afpp_form_allowed_html', array_merge( $allowed, self::allowed_svg() ) );
	}

	/**
	 * The form markup.
	 *
	 * @param array $args title, text, context.
	 */
	public function render( $args = array() ) {
		wp_enqueue_style( 'afpp-front' );
		wp_enqueue_script( 'afpp-front' );
		++self::$rendered;

		$id    = 'afpp-' . self::$rendered;
		$title = ! empty( $args['title'] ) ? $args['title'] : AFPP_Settings::get( 'afpp_form_title' );
		$text  = ! empty( $args['text'] ) ? $args['text'] : AFPP_Settings::get( 'afpp_form_text' );
		$code     = AFPP_Settings::get( 'afpp_default_code' );
		$channels = self::channels();
		$has_wa   = in_array( 'whatsapp', $channels, true );
		$has_mail = in_array( 'email', $channels, true );
		$default  = (string) apply_filters( 'afpp_form_default_channel', 'whatsapp' );
		$icon     = $has_wa ? self::whatsapp_icon() : self::email_icon();

		ob_start();
		?>
		<form class="afpp-form<?php echo ! empty( $args['context'] ) ? ' afpp-form--' . esc_attr( $args['context'] ) : ''; ?>" novalidate data-afpp-form data-afpp-channels="<?php echo esc_attr( implode( ',', $channels ) ); ?>">
			<div class="afpp-form__head">
				<span class="afpp-form__icon"><?php echo wp_kses( $icon, self::allowed_svg() ); ?></span>
				<div>
					<p class="afpp-form__title"><?php echo esc_html( $title ); ?></p>
					<?php if ( $text ) : ?><p class="afpp-form__text"><?php echo esc_html( $text ); ?></p><?php endif; ?>
				</div>
			</div>

			<div class="afpp-step" data-step="subscribe">
				<?php if ( $has_wa && $has_mail ) : ?>
					<fieldset class="afpp-choices afpp-channel">
						<legend><?php esc_html_e( 'Get updates on', 'afojet-new-post-alerts' ); ?></legend>
						<div class="afpp-choices__list">
							<?php
							foreach ( array(
								'whatsapp' => __( 'WhatsApp', 'afojet-new-post-alerts' ),
								'email'    => __( 'Email', 'afojet-new-post-alerts' ),
								'both'     => __( 'Both', 'afojet-new-post-alerts' ),
							) as $key => $label ) :
								?>
								<label class="afpp-pill"><input type="radio" name="channel" value="<?php echo esc_attr( $key ); ?>" data-afpp-channel<?php checked( $default, $key ); ?>><span><?php echo esc_html( $label ); ?></span></label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				<?php else : ?>
					<input type="hidden" name="channel" value="<?php echo esc_attr( $has_mail ? 'email' : 'whatsapp' ); ?>">
				<?php endif; ?>
				<div class="afpp-form__row">
					<label class="afpp-sr" for="<?php echo esc_attr( $id ); ?>-name"><?php esc_html_e( 'Your name', 'afojet-new-post-alerts' ); ?></label>
					<input class="afpp-input" id="<?php echo esc_attr( $id ); ?>-name" type="text" name="name" autocomplete="name" maxlength="100" placeholder="<?php esc_attr_e( 'Your name (optional)', 'afojet-new-post-alerts' ); ?>">
				</div>
				<?php if ( $has_wa ) : ?>
				<div class="afpp-form__row afpp-phone" data-afpp-for="whatsapp">
					<label class="afpp-sr" for="<?php echo esc_attr( $id ); ?>-phone"><?php esc_html_e( 'WhatsApp number', 'afojet-new-post-alerts' ); ?></label>
					<?php echo self::country_picker( $id, $code ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
					<input class="afpp-input" id="<?php echo esc_attr( $id ); ?>-phone" type="tel" name="phone" autocomplete="tel" inputmode="tel" required placeholder="<?php esc_attr_e( 'WhatsApp number', 'afojet-new-post-alerts' ); ?>">
				</div>
				<?php endif; ?>
				<?php if ( $has_mail ) : ?>
				<div class="afpp-form__row" data-afpp-for="email">
					<label class="afpp-sr" for="<?php echo esc_attr( $id ); ?>-email"><?php esc_html_e( 'Email address', 'afojet-new-post-alerts' ); ?></label>
					<input class="afpp-input" id="<?php echo esc_attr( $id ); ?>-email" type="email" name="email" autocomplete="email" maxlength="190" required placeholder="<?php esc_attr_e( 'Email address', 'afojet-new-post-alerts' ); ?>">
				</div>
				<?php endif; ?>

				<?php do_action( 'afpp_form_fields', $id ); ?>

				<label class="afpp-consent">
					<input type="checkbox" name="consent" value="1" required>
					<span><?php echo esc_html( AFPP_Settings::get( 'afpp_consent_text' ) ); ?></span>
				</label>
				<div class="afpp-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
				<input type="hidden" name="source" value="<?php echo esc_attr( is_singular() ? get_the_ID() : '' ); ?>">
				<button type="submit" class="afpp-btn"><?php echo esc_html( AFPP_Settings::get( 'afpp_button_text' ) ); ?></button>
			</div>

			<div class="afpp-step" data-step="verify" hidden>
				<p class="afpp-form__text" data-afpp-verify-text></p>
				<div class="afpp-form__row">
					<label class="afpp-sr" for="<?php echo esc_attr( $id ); ?>-code"><?php esc_html_e( 'Verification code', 'afojet-new-post-alerts' ); ?></label>
					<input class="afpp-input afpp-input--code" id="<?php echo esc_attr( $id ); ?>-code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="••••••">
				</div>
				<button type="button" class="afpp-btn" data-afpp-verify><?php esc_html_e( 'Confirm', 'afojet-new-post-alerts' ); ?></button>
			</div>

			<p class="afpp-msg" role="status" aria-live="polite" hidden></p>
		</form>
		<?php
		return ob_get_clean();
	}

	/* ------------------------------------------------------------------ *
	 * AJAX
	 * ------------------------------------------------------------------ */

	private static function rate_ok() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'afpp_rl_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= (int) apply_filters( 'afpp_subscribe_limit_per_hour', 10 ) ) {
			return false;
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		return true;
	}

	private static function normalize_posted( $raw ) {
		return AFPP_WhatsApp::normalize_phone( $raw, self::posted_code() );
	}

	/** Calling code of the country the reader picked, or the site's default code. */
	private static function posted_code() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the callers check the nonce first.
		$iso = isset( $_POST['cc'] ) ? strtoupper( sanitize_key( wp_unslash( $_POST['cc'] ) ) ) : '';
		$all = AFPP_Countries::all();
		return isset( $all[ $iso ] ) ? $all[ $iso ][1] : (string) AFPP_Settings::get( 'afpp_default_code' );
	}

	/** Country picker in front of the WhatsApp number: shows flag and code, lists every country. */
	private static function country_picker( $id, $code ) {
		$picked = AFPP_Countries::iso_for_code( $code );
		$all    = AFPP_Countries::all();
		if ( ! $picked || ! isset( $all[ $picked ] ) ) {
			return $code ? '<span class="afpp-phone__code">+' . esc_html( $code ) . '</span>' : '';
		}
		$html = '<span class="afpp-cc"><span class="afpp-cc__shown" aria-hidden="true" data-afpp-cc-shown>'
			. esc_html( trim( AFPP_Countries::flag( $picked ) . ' +' . $all[ $picked ][1] ) ) . '</span>'
			. '<label class="afpp-sr" for="' . esc_attr( $id ) . '-cc">' . esc_html__( 'Country code', 'afojet-new-post-alerts' ) . '</label>'
			. '<select class="afpp-cc__select" id="' . esc_attr( $id ) . '-cc" name="cc" data-afpp-cc>';
		foreach ( $all as $iso => $c ) {
			$flag  = AFPP_Countries::flag( $iso );
			$html .= '<option value="' . esc_attr( $iso ) . '" data-short="' . esc_attr( trim( $flag . ' +' . $c[1] ) ) . '"' . selected( $picked, $iso, false ) . '>'
				. esc_html( trim( $flag . ' ' . $c[0] . ' (+' . $c[1] . ')' ) ) . '</option>';
		}
		return $html . '</select></span>';
	}

	/**
	 * The form nonce failed. Cached pages can carry an expired nonce, so send a fresh one and the
	 * script retries once. Abuse is also limited by the consent box, a honeypot and a per-IP limit.
	 */
	private static function nonce_failed() {
		wp_send_json_error(
			array(
				'code'    => 'stale_nonce',
				'nonce'   => wp_create_nonce( 'afpp_subscribe' ),
				'message' => __( 'Please try again.', 'afojet-new-post-alerts' ),
			)
		);
	}

	public function ajax_subscribe() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'afpp_subscribe' ) ) {
			self::nonce_failed();
		}
		if ( ! empty( $_POST['website'] ) ) {
			wp_send_json_success( array( 'message' => AFPP_Settings::get( 'afpp_success_text' ) ) ); // Bot: pretend it worked.
		}
		if ( empty( $_POST['consent'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Please tick the box to agree to receive messages.', 'afojet-new-post-alerts' ) ) );
		}
		$allowed = self::channels();
		$channel = isset( $_POST['channel'] ) ? sanitize_key( wp_unslash( $_POST['channel'] ) ) : '';
		if ( 'both' === $channel && count( $allowed ) > 1 ) {
			$wanted = array( 'whatsapp', 'email' );
		} elseif ( in_array( $channel, $allowed, true ) ) {
			$wanted = array( $channel );
		} else {
			$wanted = array( $allowed[0] );
		}
		$channel = count( $wanted ) > 1 ? 'both' : $wanted[0];

		$phone = '';
		$email = '';
		if ( in_array( 'whatsapp', $wanted, true ) ) {
			$phone = self::normalize_posted( isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '' );
			if ( ! AFPP_WhatsApp::is_valid_phone( $phone ) ) {
				wp_send_json_error( array( 'message' => __( 'Please enter a valid WhatsApp number.', 'afojet-new-post-alerts' ) ) );
			}
		}
		if ( in_array( 'email', $wanted, true ) ) {
			$email = isset( $_POST['email'] ) ? strtolower( sanitize_email( wp_unslash( $_POST['email'] ) ) ) : '';
			if ( ! is_email( $email ) ) {
				wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'afojet-new-post-alerts' ) ) );
			}
		}
		if ( ! self::rate_ok() ) {
			wp_send_json_error( array( 'message' => __( 'Too many attempts. Please try again later.', 'afojet-new-post-alerts' ) ) );
		}

		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$source  = isset( $_POST['source'] ) ? absint( $_POST['source'] ) : 0;
		$fields  = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' ); // Passed to add-ons for their own fields.
		$contact = array(
			'phone'   => $phone,
			'email'   => $email,
			'channel' => $channel,
		);

		$existing = AFPP_Subscribers::find( $phone, $email );
		$verify   = (bool) apply_filters( 'afpp_requires_verification', false, $phone, $contact );

		// Same channels as before and already active: just save the new choices.
		if ( $existing && 'active' === $existing->status && ! $verify && AFPP_Subscribers::merge_channels( $existing->channel, $channel ) === $existing->channel ) {
			do_action( 'afpp_subscribed', (int) $existing->id, $fields );
			wp_send_json_success( array( 'message' => __( 'You are already subscribed. Your choices have been saved.', 'afojet-new-post-alerts' ) ) );
		}
		if ( $existing ) {
			$contact['channel'] = AFPP_Subscribers::merge_channels( $existing->channel, $channel );
		}

		$id = AFPP_Subscribers::upsert_contact(
			$contact,
			array(
				'name'         => $name,
				'status'       => ( $existing && 'active' === $existing->status ) ? 'active' : ( $verify ? 'pending' : 'active' ),
				'source'       => $source ? (string) $source : '',
				'consent_text' => (string) AFPP_Settings::get( 'afpp_consent_text' ),
				'ip'           => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
			)
		);

		if ( $verify ) {
			do_action( 'afpp_subscriber_pending', $id, $fields );
			// true = a WhatsApp code was sent; a string = a message to show (e.g. "check your inbox").
			$sent = apply_filters( 'afpp_send_verification', new WP_Error( 'unsupported', __( 'Verification is not available.', 'afojet-new-post-alerts' ) ), $phone, $id, $contact );
			if ( is_wp_error( $sent ) ) {
				wp_send_json_error( array( 'message' => $sent->get_error_message() ) );
			}
			if ( is_string( $sent ) ) {
				wp_send_json_success( array( 'message' => $sent ) );
			}
			wp_send_json_success(
				array(
					'step'    => 'verify',
					/* translators: %s masked phone number */
					'message' => sprintf( __( 'We sent a 6-digit code to +%s on WhatsApp. Enter it to confirm.', 'afojet-new-post-alerts' ), AFPP_WhatsApp::mask( $phone ) ),
				)
			);
		}

		do_action( 'afpp_subscribed', $id, $fields );
		wp_send_json_success( array( 'message' => AFPP_Settings::get( 'afpp_success_text' ) ) );
	}

	public function ajax_verify() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'afpp_subscribe' ) ) {
			self::nonce_failed();
		}
		$phone = self::normalize_posted( isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '' );
		$code  = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';
		$row = AFPP_Subscribers::by_phone( $phone );
		if ( ! $row ) {
			wp_send_json_error( array( 'message' => __( 'Please start again.', 'afojet-new-post-alerts' ) ) );
		}
		$ok = apply_filters( 'afpp_verify_subscription', new WP_Error( 'unsupported', __( 'Verification is not available.', 'afojet-new-post-alerts' ) ), $phone, $code, (int) $row->id );
		if ( is_wp_error( $ok ) ) {
			wp_send_json_error( array( 'message' => $ok->get_error_message() ) );
		}
		AFPP_Subscribers::set_status( $row->id, 'active' );
		do_action( 'afpp_verified', (int) $row->id );
		wp_send_json_success( array( 'message' => AFPP_Settings::get( 'afpp_success_text' ) ) );
	}

	/** j•••@example.com */
	public static function mask_email( $email ) {
		$parts = explode( '@', (string) $email, 2 );
		if ( 2 !== count( $parts ) ) {
			return '';
		}
		return substr( $parts[0], 0, 1 ) . '•••@' . $parts[1];
	}

	/* ------------------------------------------------------------------ *
	 * Unsubscribe link (?afpp_unsub=TOKEN). Asks for a click so link previews don't unsubscribe people.
	 * ------------------------------------------------------------------ */

	public function unsubscribe_page() {
		if ( empty( $_GET['afpp_unsub'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$token = preg_replace( '/[^a-f0-9]/', '', strtolower( sanitize_text_field( wp_unslash( $_GET['afpp_unsub'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$row   = $token ? AFPP_Subscribers::by_token( $token ) : null;
		$site  = get_bloginfo( 'name' );

		if ( ! $row ) {
			wp_die( esc_html__( 'This unsubscribe link is not valid any more.', 'afojet-new-post-alerts' ), esc_html( $site ), array( 'response' => 404 ) );
		}

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['afpp_confirm'] ) ) {
			check_admin_referer( 'afpp_unsub_' . $token, 'afpp_unsub_nonce' );
			AFPP_Subscribers::set_status( $row->id, 'unsubscribed' );
			wp_die(
				'<h1>' . esc_html__( 'You are unsubscribed', 'afojet-new-post-alerts' ) . '</h1><p>' . esc_html__( 'You will not get any more WhatsApp messages from us.', 'afojet-new-post-alerts' ) . '</p><p><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( $site ) . '</a></p>',
				esc_html( $site ),
				array( 'response' => 200 )
			);
		}

		$html = '<h1>' . esc_html__( 'Stop new post alerts?', 'afojet-new-post-alerts' ) . '</h1>';
		if ( $row->phone ) {
			$html .= '<p>' . sprintf( /* translators: 1 masked number, 2 site name */ esc_html__( 'Number +%1$s will stop getting new post alerts from %2$s.', 'afojet-new-post-alerts' ), esc_html( AFPP_WhatsApp::mask( $row->phone ) ), esc_html( $site ) ) . '</p>';
		} else {
			$html .= '<p>' . sprintf( /* translators: 1 masked email, 2 site name */ esc_html__( '%1$s will stop getting new post alerts from %2$s.', 'afojet-new-post-alerts' ), esc_html( self::mask_email( $row->email ) ), esc_html( $site ) ) . '</p>';
		}
		if ( 'unsubscribed' === $row->status ) {
			$html .= '<p><strong>' . esc_html__( 'You are already unsubscribed.', 'afojet-new-post-alerts' ) . '</strong></p>';
		} else {
			$html .= '<form method="post">' . wp_nonce_field( 'afpp_unsub_' . $token, 'afpp_unsub_nonce', true, false ) . '<button class="button button-large" type="submit" name="afpp_confirm" value="1">' . esc_html__( 'Unsubscribe', 'afojet-new-post-alerts' ) . '</button></form>';
		}
		wp_die( wp_kses( $html, self::allowed_form_html() ), esc_html( $site ), array( 'response' => 200 ) );
	}
}

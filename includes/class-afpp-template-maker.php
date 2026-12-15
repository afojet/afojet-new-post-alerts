<?php
/**
 * "Create the templates for me": builds the message templates New Post Alerts needs from the
 * current settings and submits them to the chosen provider for approval (Meta Cloud API,
 * Afojet WhatsApp API, and Twilio with Pro). Wati and AiSensy templates are made by hand.
 *
 * The free plugin makes the new-post template; Pro adds the digest and verification-code
 * templates through the afpp_template_specs filter.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFPP_Template_Maker {

	const OPTION = 'afpp_made_templates';

	public function __construct() {
		add_action( 'wp_ajax_afpp_templates', array( $this, 'ajax' ) );
	}

	/**
	 * Templates the plugin can create, built from the current settings.
	 *
	 * Each spec: key, label, help, name_setting, lang_setting, name, language,
	 * category (marketing|authentication), body, examples (ordered values), footer,
	 * header_image (bool), button (null or text/url/example), expiry (minutes, authentication).
	 *
	 * @return array[] keyed by spec key.
	 */
	public static function specs() {
		$examples = array();
		list( $samples, $link ) = AFPP_Guide::sample_values();
		foreach ( $samples as $value ) {
			$examples[] = (string) $value;
		}
		$button = 'button' === AFPP_Settings::get( 'afpp_link_mode' );

		$specs = array(
			'new_post' => array(
				'key'          => 'new_post',
				'label'        => __( 'New post alert', 'afojet-new-post-alerts' ),
				'help'         => __( 'Sent for every new post.', 'afojet-new-post-alerts' ),
				'name_setting' => 'afpp_template_name',
				'lang_setting' => 'afpp_template_lang',
				'name'         => self::clean_name( AFPP_Settings::get( 'afpp_template_name' ), 'new_blog_post' ),
				'language'     => (string) AFPP_Settings::get( 'afpp_template_lang' ),
				'category'     => 'marketing',
				'body'         => AFPP_Guide::sample_body(),
				'examples'     => $examples,
				'footer'       => __( 'Reply STOP to unsubscribe', 'afojet-new-post-alerts' ),
				'header_image' => AFPP_Settings::enabled( 'afpp_header_image' ),
				'button'       => $button ? array(
					'text'    => __( 'Read post', 'afojet-new-post-alerts' ),
					'url'     => trailingslashit( home_url() ),
					'example' => $link,
				) : null,
				'expiry'       => 0,
			),
		);
		return apply_filters( 'afpp_template_specs', $specs );
	}

	/** A valid template name: the saved one, or the default when the setting holds an id (Twilio HX…). */
	public static function clean_name( $value, $fallback ) {
		$value = (string) $value;
		return preg_match( '/^[a-z0-9_]{1,512}$/', $value ) ? $value : $fallback;
	}

	/* ------------------------------------------------------------------ *
	 * Sample picture for image headers (Meta needs one for review)
	 * ------------------------------------------------------------------ */

	/** @return array{bytes:string,name:string,type:string}|WP_Error */
	public static function sample_image() {
		$ids    = array();
		$latest = get_posts(
			array(
				'numberposts' => 5,
				'post_status' => 'publish',
				'meta_key'    => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
		foreach ( $latest as $p ) {
			$ids[] = (int) get_post_thumbnail_id( $p );
		}
		$ids[] = (int) get_option( 'site_icon' );
		foreach ( array_filter( $ids ) as $id ) {
			$file = get_attached_file( $id );
			if ( ! $file || ! is_readable( $file ) || filesize( $file ) > 5 * MB_IN_BYTES ) {
				continue;
			}
			$type = wp_check_filetype( $file );
			if ( ! in_array( $type['type'], array( 'image/jpeg', 'image/png' ), true ) ) {
				continue;
			}
			return array(
				'bytes' => (string) file_get_contents( $file ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				'name'  => 'sample.' . ( 'image/png' === $type['type'] ? 'png' : 'jpg' ),
				'type'  => $type['type'],
			);
		}
		if ( function_exists( 'imagecreatetruecolor' ) && function_exists( 'imagepng' ) ) {
			$img = imagecreatetruecolor( 800, 418 );
			imagefill( $img, 0, 0, imagecolorallocate( $img, 26, 115, 232 ) );
			ob_start();
			imagepng( $img );
			$bytes = (string) ob_get_clean();
			imagedestroy( $img );
			return array(
				'bytes' => $bytes,
				'name'  => 'sample.png',
				'type'  => 'image/png',
			);
		}
		return new WP_Error( 'no_image', __( 'Add a featured image (JPG or PNG) to a post so it can be sent as the sample header picture, or turn off "Template has an image header".', 'afojet-new-post-alerts' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Create & check
	 * ------------------------------------------------------------------ */

	private static function records() {
		$r = get_option( self::OPTION, array() );
		return is_array( $r ) ? $r : array();
	}

	private static function record_key( $provider, $key ) {
		return $provider . ':' . $key;
	}

	public static function record( $key, $provider = null ) {
		$provider = $provider ? $provider : AFPP_Providers::current()->id();
		$all      = self::records();
		$id       = self::record_key( $provider, $key );
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	private static function save_record( $key, array $data ) {
		$all = self::records();
		$id  = self::record_key( AFPP_Providers::current()->id(), $key );
		$all[ $id ] = array_merge( isset( $all[ $id ] ) ? $all[ $id ] : array(), $data );
		update_option( self::OPTION, $all, false );
	}

	/**
	 * Create the chosen templates with the current provider.
	 *
	 * @param string[] $keys Spec keys.
	 * @return string[] One line per template for the admin.
	 */
	public static function create( array $keys ) {
		$provider = AFPP_Providers::current();
		$specs    = self::specs();
		$lines    = array();
		foreach ( $keys as $key ) {
			if ( ! isset( $specs[ $key ] ) ) {
				continue;
			}
			$spec   = $specs[ $key ];
			$result = $provider->create_template( $spec );
			if ( is_wp_error( $result ) ) {
				/* translators: 1 template, 2 error */
				$lines[] = sprintf( __( '%1$s: %2$s', 'afojet-new-post-alerts' ), $spec['label'], $result->get_error_message() );
				self::save_record(
					$key,
					array(
						'status'  => 'error',
						'reason'  => $result->get_error_message(),
						'name'    => $spec['name'],
						'checked' => time(),
					)
				);
				continue;
			}
			self::save_record(
				$key,
				array(
					'value'    => $result['value'],
					'id'       => $result['id'],
					'name'     => $spec['name'],
					'language' => $spec['language'],
					'status'   => $result['status'],
					'reason'   => $result['reason'],
					'created'  => time(),
					'checked'  => time(),
				)
			);
			update_option( $spec['name_setting'], $result['value'] );
			if ( $spec['lang_setting'] ) {
				update_option( $spec['lang_setting'], $spec['language'] );
			}
			do_action( 'afpp_template_made', $key, $result, $provider );
			$lines[] = ! empty( $result['existing'] )
				/* translators: 1 template, 2 name */
				? sprintf( __( '%1$s: "%2$s" already exists in your account – the plugin now uses it.', 'afojet-new-post-alerts' ), $spec['label'], $spec['name'] )
				/* translators: 1 template, 2 name */
				: sprintf( __( '%1$s: "%2$s" sent for approval.', 'afojet-new-post-alerts' ), $spec['label'], $spec['name'] );
		}
		return $lines;
	}

	/** Ask the provider for the approval state of every template it made. */
	public static function refresh() {
		$provider = AFPP_Providers::current();
		foreach ( array_keys( self::specs() ) as $key ) {
			$rec = self::record( $key );
			if ( ! $rec || empty( $rec['value'] ) ) {
				continue;
			}
			$state = $provider->template_status( $rec );
			if ( is_wp_error( $state ) ) {
				self::save_record(
					$key,
					array(
						'check_error' => $state->get_error_message(),
						'checked'     => time(),
					)
				);
				continue;
			}
			self::save_record(
				$key,
				array(
					'status'      => $state['status'],
					'reason'      => $state['reason'],
					'check_error' => '',
					'checked'     => time(),
				)
			);
		}
	}

	/* ------------------------------------------------------------------ *
	 * Admin UI (Setup guide, Part 2)
	 * ------------------------------------------------------------------ */

	public static function render() {
		$provider = AFPP_Providers::current();
		/* translators: %s provider name */
		$title = sprintf( __( 'Let New Post Alerts create the templates (%s)', 'afojet-new-post-alerts' ), $provider->label() );
		if ( ! $provider->can_create_templates() ) {
			AFPP_Admin::card_open(
				__( 'Create the templates for me', 'afojet-new-post-alerts' ),
				/* translators: %s provider name */
				sprintf( __( '%s does not let plugins create templates, so create them by hand with the steps below. With the Meta WhatsApp Cloud API, the Afojet WhatsApp API or Twilio, New Post Alerts can create them for you.', 'afojet-new-post-alerts' ), $provider->label() ),
				'maker'
			);
			AFPP_Admin::card_close();
			return;
		}
		AFPP_Admin::card_open( $title, __( 'One click builds the templates from your current settings and sends them to WhatsApp for approval. Approval usually takes a few minutes. Change the link, header or unsubscribe settings first if you want them in the template.', 'afojet-new-post-alerts' ), 'maker' );
		echo '<div id="afpp-maker">';
		self::render_body();
		echo '</div>';
		AFPP_Admin::card_close();
	}

	public static function render_body( $notice = array() ) {
		$provider = AFPP_Providers::current();
		$missing  = $provider->template_setup_missing();
		$specs    = self::specs();

		// Refresh pending ones at most every 2 minutes when the page is opened.
		if ( ! $missing && ! $notice ) {
			foreach ( $specs as $key => $spec ) {
				$rec = self::record( $key );
				if ( $rec && 'pending' === $rec['status'] && ! empty( $rec['value'] ) && time() - (int) $rec['checked'] > 120 ) {
					self::refresh();
					break;
				}
			}
		}

		if ( $notice ) {
			echo '<div class="afpp-flash"><span class="dashicons dashicons-info"></span><div>' . implode( '<br>', array_map( 'esc_html', $notice ) ) . '</div></div>';
		}
		if ( $missing ) {
			echo '<p class="afpp-note"><span class="dashicons dashicons-warning"></span> ' . wp_kses_post( $missing ) . ' <a href="' . esc_url( AFPP_Admin::url( 'settings' ) ) . '">' . esc_html__( 'Open the WhatsApp API tab', 'afojet-new-post-alerts' ) . '</a></p>';
		}

		echo '<table class="widefat afpp-maker"><thead><tr><th></th><th>' . esc_html__( 'Template', 'afojet-new-post-alerts' ) . '</th><th>' . esc_html__( 'Name · language', 'afojet-new-post-alerts' ) . '</th><th>' . esc_html__( 'Status', 'afojet-new-post-alerts' ) . '</th></tr></thead><tbody>';
		foreach ( $specs as $key => $spec ) {
			$rec     = self::record( $key );
			$status  = $rec ? $rec['status'] : '';
			$checked = ! in_array( $status, array( 'approved', 'pending' ), true ) && ( 'new_post' === $key || ! empty( $spec['default_on'] ) );
			echo '<tr><td><input type="checkbox" name="afpp_make_keys" value="' . esc_attr( $key ) . '" ' . checked( $checked, true, false ) . ' aria-label="' . esc_attr( $spec['label'] ) . '"></td>';
			echo '<td><strong>' . esc_html( $spec['label'] ) . '</strong><br><span class="description">' . esc_html( $spec['help'] ) . '</span></td>';
			echo '<td><code>' . esc_html( $spec['name'] ) . '</code> · ' . esc_html( $spec['language'] );
			if ( $rec && ! empty( $rec['value'] ) && $rec['value'] !== $spec['name'] ) {
				echo '<br><span class="description">' . esc_html( $rec['value'] ) . '</span>';
			}
			echo '</td><td>' . wp_kses_post( self::status_badge( $rec ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<p class="afpp-maker__actions"><button type="button" class="button button-primary" data-afpp-make="create"' . disabled( (bool) $missing, true, false ) . '>' . esc_html__( 'Create the ticked templates', 'afojet-new-post-alerts' ) . '</button> ';
		echo '<button type="button" class="button" data-afpp-make="status"' . disabled( (bool) $missing, true, false ) . '>' . esc_html__( 'Check approval status', 'afojet-new-post-alerts' ) . '</button></p>';
		echo '<p class="description">' . esc_html__( 'The plugin fills in the template name and language for you. A template that already exists with the same name and language is reused, not created again. Rejected? Change the wording in the steps below, give it a new name and create it by hand.', 'afojet-new-post-alerts' ) . '</p>';
	}

	private static function status_badge( $rec ) {
		if ( ! $rec ) {
			return '<span class="afpp-badge">' . esc_html__( 'Not created', 'afojet-new-post-alerts' ) . '</span>';
		}
		$labels = array(
			'approved' => array( 'is-active', __( 'Approved', 'afojet-new-post-alerts' ) ),
			'pending'  => array( 'is-pending', __( 'Waiting for approval', 'afojet-new-post-alerts' ) ),
			'rejected' => array( 'is-bounced', __( 'Rejected', 'afojet-new-post-alerts' ) ),
			'paused'   => array( 'is-bounced', __( 'Paused', 'afojet-new-post-alerts' ) ),
			'disabled' => array( 'is-bounced', __( 'Disabled', 'afojet-new-post-alerts' ) ),
			'missing'  => array( 'is-cancelled', __( 'Not found in your account', 'afojet-new-post-alerts' ) ),
			'error'    => array( 'is-bounced', __( 'Could not create', 'afojet-new-post-alerts' ) ),
		);
		$l    = isset( $labels[ $rec['status'] ] ) ? $labels[ $rec['status'] ] : $labels['pending'];
		$html = '<span class="afpp-badge ' . esc_attr( $l[0] ) . '">' . esc_html( $l[1] ) . '</span>';
		if ( ! empty( $rec['reason'] ) ) {
			$html .= '<br><span class="description">' . esc_html( $rec['reason'] ) . '</span>';
		}
		if ( ! empty( $rec['check_error'] ) ) {
			$html .= '<br><span class="description">' . esc_html( $rec['check_error'] ) . '</span>';
		}
		return $html;
	}

	public function ajax() {
		check_ajax_referer( 'afpp_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
		$op     = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$notice = array();
		if ( 'create' === $op ) {
			$keys = isset( $_POST['keys'] ) ? array_map( 'sanitize_key', explode( ',', sanitize_text_field( wp_unslash( $_POST['keys'] ) ) ) ) : array();
			$keys = array_filter( $keys );
			$notice = $keys ? self::create( $keys ) : array( __( 'Tick at least one template.', 'afojet-new-post-alerts' ) );
		} else {
			self::refresh();
			$notice = array( __( 'Status updated.', 'afojet-new-post-alerts' ) );
		}
		ob_start();
		self::render_body( $notice );
		wp_send_json_success( array( 'html' => ob_get_clean() ) );
	}
}

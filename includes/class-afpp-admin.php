<?php
/**
 * Admin screens: New Post Alerts → Overview, Subscribers, Broadcasts, Settings, Subscribe form, Setup guide, Pro.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFPP_Admin {

	const PAGE = 'afojet-new-post-alerts';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( 'AFPP_Settings', 'register' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
		add_action( 'wp_ajax_afpp_send_test', array( $this, 'ajax_test' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AFPP_FILE ), array( $this, 'action_links' ) );
	}

	public static function url( $tab = 'overview', $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE, 'tab' => $tab ), $args ), admin_url( 'admin.php' ) );
	}

	public static function tabs() {
		$tabs = array(
			'overview'    => array( __( 'Overview', 'afojet-new-post-alerts' ), 'dashicons-chart-area' ),
			'subscribers' => array( __( 'Subscribers', 'afojet-new-post-alerts' ), 'dashicons-groups' ),
			'broadcasts'  => array( __( 'Broadcasts', 'afojet-new-post-alerts' ), 'dashicons-megaphone' ),
			'settings'    => array( __( 'WhatsApp API', 'afojet-new-post-alerts' ), 'dashicons-admin-generic' ),
			'form'        => array( __( 'Subscribe form', 'afojet-new-post-alerts' ), 'dashicons-feedback' ),
			'guide'       => array( __( 'Setup guide', 'afojet-new-post-alerts' ), 'dashicons-book' ),
		);
		$tabs = apply_filters( 'afpp_admin_tabs', $tabs );
		if ( ! has_action( 'afpp_admin_tab_pro' ) && ! isset( $tabs['license'] ) ) {
			$tabs['pro'] = array( __( 'Go Pro', 'afojet-new-post-alerts' ), 'dashicons-star-filled' );
		}
		return $tabs;
	}

	private static function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification
		return array_key_exists( $tab, self::tabs() ) ? $tab : 'overview';
	}

	public static function channel_label( $channel ) {
		$labels = array(
			'whatsapp' => __( 'WhatsApp', 'afojet-new-post-alerts' ),
			'email'    => __( 'Email', 'afojet-new-post-alerts' ),
			'both'     => __( 'WhatsApp + email', 'afojet-new-post-alerts' ),
		);
		return isset( $labels[ $channel ] ) ? $labels[ $channel ] : $labels['whatsapp'];
	}

	public static function status_label( $status ) {
		$labels = array(
			'active'       => __( 'Active', 'afojet-new-post-alerts' ),
			'pending'      => __( 'Waiting for code', 'afojet-new-post-alerts' ),
			'unsubscribed' => __( 'Unsubscribed', 'afojet-new-post-alerts' ),
			'bounced'      => __( 'Not on WhatsApp', 'afojet-new-post-alerts' ),
			'queued'       => __( 'Queued', 'afojet-new-post-alerts' ),
			'sending'      => __( 'Sending', 'afojet-new-post-alerts' ),
			'done'         => __( 'Done', 'afojet-new-post-alerts' ),
			'cancelled'    => __( 'Cancelled', 'afojet-new-post-alerts' ),
		);
		return isset( $labels[ $status ] ) ? $labels[ $status ] : ucfirst( (string) $status );
	}

	public static function kind_label( $kind ) {
		$labels = apply_filters(
			'afpp_kind_labels',
			array(
				'manual' => __( 'Manual', 'afojet-new-post-alerts' ),
				'auto'   => __( 'Automatic', 'afojet-new-post-alerts' ),
				'test'   => __( 'Test', 'afojet-new-post-alerts' ),
			)
		);
		return isset( $labels[ $kind ] ) ? $labels[ $kind ] : ucfirst( str_replace( '_', ' ', (string) $kind ) );
	}

	public function menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( str_replace( array( '<svg ', 'currentColor' ), array( '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" ', '#a7aaad' ), AFPP_Subscribe_Form::plugin_icon() ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		add_menu_page( __( 'New Post Alerts', 'afojet-new-post-alerts' ), __( 'New Post Alerts', 'afojet-new-post-alerts' ), 'manage_options', self::PAGE, array( $this, 'page' ), $icon, 58 );
	}

	public static function enqueue_admin_assets() {
		wp_enqueue_style( 'afpp-admin', AFPP_URL . 'assets/css/admin.css', array(), AFPP_Plugin::asset_version( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'afpp-admin', AFPP_URL . 'assets/js/admin.js', array(), AFPP_Plugin::asset_version( 'assets/js/admin.js' ), true );
		wp_localize_script(
			'afpp-admin',
			'AFPPAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'afpp_admin' ),
				'i18n'    => array(
					'confirmSend'   => __( 'Click again to send now', 'afojet-new-post-alerts' ),
					'confirmResend' => __( 'Already sent – click again to send it again', 'afojet-new-post-alerts' ),
					'confirmCancel' => __( 'Click again to stop', 'afojet-new-post-alerts' ),
					'sending'       => __( 'Sending…', 'afojet-new-post-alerts' ),
					/* translators: 1: messages handled, 2: total, 3: sent, 4: failed */
					'progress'      => __( '%1$s of %2$s handled · %3$s sent · %4$s failed', 'afojet-new-post-alerts' ),
					'done'          => __( 'Finished.', 'afojet-new-post-alerts' ),
					'copied'        => __( 'Copied!', 'afojet-new-post-alerts' ),
					'working'       => __( 'Working…', 'afojet-new-post-alerts' ),
					'network'       => __( 'Request failed. Please try again.', 'afojet-new-post-alerts' ),
				),
			)
		);
	}

	public function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE === $hook ) {
			self::enqueue_admin_assets();
		}
	}

	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( 'settings' ) ) . '">' . esc_html__( 'Settings', 'afojet-new-post-alerts' ) . '</a>' );
		if ( ! AFPP_Plugin::is_pro() && ! has_action( 'afpp_admin_tab_pro' ) ) {
			$links[] = '<a href="' . esc_url( AFPP_PRO_URL ) . '" target="_blank" rel="noopener" style="color:#0f8a45;font-weight:600">' . esc_html__( 'Go Pro', 'afojet-new-post-alerts' ) . '</a>';
		}
		return $links;
	}

	public function notices() {
		$screen = get_current_screen();
		if ( ! current_user_can( 'manage_options' ) || ! $screen || 'plugins' !== $screen->id || AFPP_Settings::api_configured() ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p><strong>New Post Alerts:</strong> %1$s <a class="button button-primary" style="margin-left:8px" href="%2$s">%3$s</a></p></div>',
			esc_html__( 'connect your WhatsApp Cloud API to start sending new posts to subscribers.', 'afojet-new-post-alerts' ),
			esc_url( self::url( 'guide' ) ),
			esc_html__( 'Open setup guide', 'afojet-new-post-alerts' )
		);
	}

	/* ------------------------------------------------------------------ *
	 * Actions (export, delete, status changes)
	 * ------------------------------------------------------------------ */

	public function handle_actions() {
		if ( empty( $_REQUEST['afpp_action'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		check_admin_referer( 'afpp_action' );
		$action = sanitize_key( wp_unslash( $_REQUEST['afpp_action'] ) );

		if ( 'export' === $action ) {
			$this->export_csv();
		}

		$ids = isset( $_REQUEST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['ids'] ) ) : array();
		$ids = array_filter( $ids );

		foreach ( $ids as $id ) {
			if ( 'delete' === $action ) {
				AFPP_Subscribers::delete( $id );
			} elseif ( in_array( $action, array( 'activate', 'unsubscribe' ), true ) ) {
				AFPP_Subscribers::set_status( $id, 'activate' === $action ? 'active' : 'unsubscribed' );
			}
		}
		if ( 'cancel_broadcast' === $action && ! empty( $_REQUEST['broadcast'] ) ) {
			AFPP_Broadcast::cancel( absint( wp_unslash( $_REQUEST['broadcast'] ) ) );
			wp_safe_redirect( self::url( 'broadcasts', array( 'done' => 1 ) ) );
			exit;
		}
		if ( 'regen_token' === $action ) {
			update_option( 'afpp_webhook_token', wp_generate_password( 24, false ) );
			wp_safe_redirect( self::url( 'settings', array( 'done' => 1 ) ) );
			exit;
		}

		wp_safe_redirect( self::url( 'subscribers', array( 'done' => count( $ids ) ) ) );
		exit;
	}

	private function export_csv() {
		global $wpdb;
		$t    = AFPP_DB::subscribers();
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT phone, email, channel, name, status, frequency, created_at, consent_at, ip, consent_text FROM %i ORDER BY id ASC', $t ), ARRAY_A ); // phpcs:ignore WordPress.DB
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=new-post-alerts-subscribers-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- streaming a download.
		fputcsv( $out, array( 'phone', 'email', 'channel', 'name', 'status', 'frequency', 'created_at_utc', 'consent_at_utc', 'consent_ip', 'consent_text' ) );
		foreach ( $rows as $row ) {
			// Stop spreadsheet apps from running values that start with = + - @ as formulas.
			$row = array_map(
				function ( $v ) {
					return preg_match( '/^[=+\-@]/', (string) $v ) ? "'" . $v : $v;
				},
				$row
			);
			fputcsv( $out, $row );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	public function ajax_test() {
		check_ajax_referer( 'afpp_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
		$phone = AFPP_WhatsApp::normalize_phone( isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '', AFPP_Settings::get( 'afpp_default_code' ) );
		if ( ! AFPP_WhatsApp::is_valid_phone( $phone ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid number with country code.', 'afojet-new-post-alerts' ) ) );
		}
		if ( ! AFPP_Settings::api_configured() ) {
			wp_send_json_error( array( 'message' => __( 'Save the Phone number ID, access token and template name first.', 'afojet-new-post-alerts' ) ) );
		}
		$latest = get_posts(
			array(
				'post_type'   => AFPP_Broadcast::post_types(),
				'numberposts' => 1,
				'post_status' => 'publish',
			)
		);
		$payload = $latest ? AFPP_Broadcast::payload_for_post( $latest[0] ) : array(
			'title' => get_bloginfo( 'name' ),
			'link'  => home_url( '/' ),
			'image' => '',
		);
		$broadcast  = (object) array(
			'id'      => 0,
			'kind'    => 'test',
			'post_id' => $latest ? $latest[0]->ID : 0,
			'payload' => $payload,
		);
		$subscriber = (object) array(
			'id'    => 0,
			'phone' => $phone,
			'token' => str_repeat( '0', 32 ),
		);
		$message = AFPP_Broadcast::post_message( $broadcast, $subscriber );
		if ( is_wp_error( $message ) ) {
			wp_send_json_error( array( 'message' => $message->get_error_message() ) );
		}
		$result = AFPP_WhatsApp::send_template( $phone, $message['template'], $message['lang'], $message['components'] );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => __( 'WhatsApp said:', 'afojet-new-post-alerts' ) . ' ' . $result->get_error_message() ) );
		}
		update_option( 'afpp_test_ok', time(), false );
		/* translators: %s post title */
		wp_send_json_success( array( 'message' => sprintf( __( 'Sent! Check WhatsApp for "%s".', 'afojet-new-post-alerts' ), $payload['title'] ) ) );
	}

	/* ------------------------------------------------------------------ *
	 * Page
	 * ------------------------------------------------------------------ */

	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tab = self::current_tab();
		?>
		<div class="wrap afpp-admin">
			<h1 class="screen-reader-text">New Post Alerts</h1>
			<hr class="wp-header-end">
			<header class="afpp-hero">
				<div class="afpp-hero__brand">
					<span class="afpp-hero__logo"><?php echo wp_kses( AFPP_Subscribe_Form::plugin_icon(), AFPP_Subscribe_Form::allowed_svg() ); ?></span>
					<div>
						<p class="afpp-hero__title">New Post Alerts <span class="afpp-tag"><?php echo AFPP_Plugin::is_pro() ? 'Pro' : esc_html__( 'Free', 'afojet-new-post-alerts' ); ?></span></p>
						<p class="afpp-hero__meta"><?php esc_html_e( 'Blog subscribe & new post alerts on WhatsApp', 'afojet-new-post-alerts' ); ?> · v<?php echo esc_html( AFPP_VERSION ); ?></p>
					</div>
				</div>
				<div class="afpp-hero__chips">
					<?php
					self::chip( AFPP_Settings::api_configured() ? __( 'API connected', 'afojet-new-post-alerts' ) : __( 'API not set', 'afojet-new-post-alerts' ), AFPP_Settings::api_configured() ? 'ok' : 'bad', self::url( AFPP_Settings::api_configured() ? 'settings' : 'guide' ) );
					/* translators: %s number */
					self::chip( sprintf( __( '%s subscribers', 'afojet-new-post-alerts' ), number_format_i18n( AFPP_Subscribers::count() ) ), 'ok', self::url( 'subscribers' ) );
					$hook = AFPP_Providers::current()->webhook_option();
					if ( $hook ) {
						$seen = (int) get_option( $hook );
						self::chip( $seen ? __( 'Webhook working', 'afojet-new-post-alerts' ) : __( 'Webhook not set', 'afojet-new-post-alerts' ), $seen ? 'ok' : 'warn', self::url( 'settings' ) . '#webhook' );
					}
					?>
					<a class="afpp-chip is-help" href="<?php echo esc_url( AFPP_SUPPORT_URL ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-sos"></span><?php esc_html_e( 'Support', 'afojet-new-post-alerts' ); ?></a>
				</div>
			</header>
			<nav class="afpp-nav">
				<?php foreach ( self::tabs() as $slug => $info ) : ?>
					<a href="<?php echo esc_url( self::url( $slug ) ); ?>" class="afpp-nav__item<?php echo $slug === $tab ? ' is-active' : ''; ?><?php echo 'pro' === $slug ? ' is-pro' : ''; ?>">
						<span class="dashicons <?php echo esc_attr( $info[1] ); ?>"></span><?php echo esc_html( $info[0] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
			<?php
			if ( isset( $_GET['settings-updated'] ) || isset( $_GET['done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				echo '<div class="afpp-flash"><span class="dashicons dashicons-yes-alt"></span>' . esc_html__( 'Saved.', 'afojet-new-post-alerts' ) . '</div>';
			}
			?>
			<main class="afpp-content">
				<?php
				$method = 'tab_' . $tab;
				if ( method_exists( $this, $method ) ) {
					$this->$method();
				} else {
					do_action( 'afpp_admin_tab_' . $tab );
				}
				?>
			</main>
			<footer class="afpp-foot">
				<span class="dashicons dashicons-sos"></span>
				<span><?php esc_html_e( 'Need help?', 'afojet-new-post-alerts' ); ?></span>
				<a href="<?php echo esc_url( self::url( 'guide' ) ); ?>"><?php esc_html_e( 'Setup guide', 'afojet-new-post-alerts' ); ?></a>
				<a href="<?php echo esc_url( AFPP_SUPPORT_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Contact support', 'afojet-new-post-alerts' ); ?></a>
				<?php do_action( 'afpp_admin_footer_links' ); ?>
			</footer>
		</div>
		<?php
	}

	public static function chip( $text, $state, $url = '' ) {
		$tag = $url ? 'a' : 'span';
		printf( '<%1$s class="afpp-chip is-%2$s"%3$s><i></i>%4$s</%1$s>', esc_html( $tag ), esc_attr( $state ), $url ? ' href="' . esc_url( $url ) . '"' : '', esc_html( $text ) );
	}

	public static function card_open( $title, $desc = '', $id = '' ) {
		echo '<section class="afpp-card"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '><header class="afpp-card__head"><h2>' . esc_html( $title ) . '</h2>';
		if ( $desc ) {
			echo '<p>' . wp_kses_post( $desc ) . '</p>';
		}
		echo '</header><div class="afpp-card__body">';
	}

	public static function card_close() {
		echo '</div></section>';
	}

	/* ---------- Overview ---------- */

	private function tab_overview() {
		global $wpdb;
		$q      = AFPP_DB::queue();
		$sent30 = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'sent' AND sent_at >= %s", $q, gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		$stats  = array(
			array( __( 'Active subscribers', 'afojet-new-post-alerts' ), AFPP_Subscribers::count( 'active' ) ),
			array( __( 'Unsubscribed', 'afojet-new-post-alerts' ), AFPP_Subscribers::count( 'unsubscribed' ) ),
			array( __( 'Messages sent (30 days)', 'afojet-new-post-alerts' ), $sent30 ),
			array( __( 'Broadcasts', 'afojet-new-post-alerts' ), AFPP_Broadcast::recent( 1, 1 )['total'] ),
		);
		echo '<div class="afpp-stats">';
		foreach ( $stats as $s ) {
			echo '<div class="afpp-stat"><span>' . esc_html( $s[0] ) . '</span><strong>' . esc_html( number_format_i18n( $s[1] ) ) . '</strong></div>';
		}
		echo '</div>';

		$steps = array(
			array( AFPP_Providers::current()->is_configured(), __( 'Connect WhatsApp (Meta Cloud API or Afojet WhatsApp API)', 'afojet-new-post-alerts' ), self::url( 'settings' ) ),
			array( (bool) get_option( 'afpp_test_ok' ) || AFPP_Broadcast::recent( 1, 1 )['total'] > 0, __( 'Create and approve the message template, then send a test', 'afojet-new-post-alerts' ), self::url( 'guide' ) . '#template' ),
			array( ! AFPP_Providers::current()->webhook_option() || (bool) get_option( AFPP_Providers::current()->webhook_option() ), __( 'Connect the webhook so STOP replies unsubscribe people', 'afojet-new-post-alerts' ), self::url( 'guide' ) . '#webhook' ),
			array( AFPP_Subscribers::count( 'all' ) > 0, __( 'Get your first subscriber (the form shows under every post)', 'afojet-new-post-alerts' ), self::url( 'form' ) ),
			array( AFPP_Broadcast::recent( 1, 1 )['total'] > 0, __( 'Open a published post and click "Send on WhatsApp"', 'afojet-new-post-alerts' ), admin_url( 'edit.php' ) ),
		);
		self::card_open( __( 'Getting started', 'afojet-new-post-alerts' ) );
		echo '<ol class="afpp-checklist">';
		foreach ( $steps as $step ) {
			printf( '<li class="%1$s"><span class="dashicons %2$s"></span><a href="%3$s">%4$s</a></li>', $step[0] ? 'is-done' : '', $step[0] ? 'dashicons-yes-alt' : 'dashicons-marker', esc_url( $step[2] ), esc_html( $step[1] ) );
		}
		echo '</ol>';
		self::card_close();

		do_action( 'afpp_overview' );

		if ( ! AFPP_Plugin::is_pro() ) {
			$this->pro_teaser();
		}
	}

	private function pro_teaser() {
		echo '<section class="afpp-card afpp-card--pro"><div class="afpp-card__body"><h2>' . esc_html__( 'Do more with New Post Alerts Pro', 'afojet-new-post-alerts' ) . '</h2><ul class="afpp-pro-list">';
		foreach ( self::pro_features() as $f ) {
			echo '<li><span class="dashicons ' . esc_attr( $f[0] ) . '"></span><div><strong>' . esc_html( $f[1] ) . '</strong><p>' . esc_html( $f[2] ) . '</p></div></li>';
		}
		echo '</ul><a class="button button-primary button-hero" target="_blank" rel="noopener" href="' . esc_url( AFPP_PRO_URL ) . '">' . esc_html__( 'Get New Post Alerts Pro', 'afojet-new-post-alerts' ) . '</a></div></section>';
	}

	public static function pro_features() {
		return array(
			array( 'dashicons-controls-repeat', __( 'Auto-send new posts', 'afojet-new-post-alerts' ), __( 'Every post you publish goes out on WhatsApp by itself, with an optional delay and a per-post "don\'t send" switch.', 'afojet-new-post-alerts' ) ),
			array( 'dashicons-category', __( 'Category segments', 'afojet-new-post-alerts' ), __( 'Readers pick the topics they want. Each post only goes to people who chose its category.', 'afojet-new-post-alerts' ) ),
			array( 'dashicons-calendar-alt', __( 'Daily & weekly digests', 'afojet-new-post-alerts' ), __( 'Readers can choose one summary a day or a week instead of a message per post.', 'afojet-new-post-alerts' ) ),
			array( 'dashicons-chart-bar', __( 'Click analytics', 'afojet-new-post-alerts' ), __( 'See delivered, read and clicked numbers for every broadcast, plus subscriber growth.', 'afojet-new-post-alerts' ) ),
			array( 'dashicons-shield', __( 'OTP-verified opt-in', 'afojet-new-post-alerts' ), __( 'New subscribers confirm their number with a WhatsApp code, so your list has only real numbers.', 'afojet-new-post-alerts' ) ),
			array( 'dashicons-whatsapp', __( 'Wati, Twilio & AiSensy', 'afojet-new-post-alerts' ), __( 'Send through the WhatsApp provider you already pay for, besides Meta and the Afojet WhatsApp API.', 'afojet-new-post-alerts' ) ),
			array( 'dashicons-email-alt', __( 'Email newsletters too', 'afojet-new-post-alerts' ), __( 'Readers choose WhatsApp, email or both. Send with Mailchimp, Mailjet, SendGrid, Zoho Campaigns, Sendy, Amazon SES, VibeMail or any SMTP.', 'afojet-new-post-alerts' ) ),
		);
	}

	private function tab_pro() {
		$this->pro_teaser();
	}

	/* ---------- Subscribers ---------- */

	private function tab_subscribers() {
		// phpcs:disable WordPress.Security.NonceVerification
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$result  = AFPP_Subscribers::query(
			array(
				'status' => $status,
				'search' => $search,
				'page'   => $paged,
			)
		);
		$columns   = apply_filters( 'afpp_subscriber_columns', array() );
		$has_email = AFPP_Plugin::is_pro() || AFPP_Subscribers::count_with_email() > 0;

		self::card_open( __( 'Subscribers', 'afojet-new-post-alerts' ) );
		?>
		<div class="afpp-toolbar">
			<div class="afpp-filters">
				<?php
				foreach ( array( '' => __( 'All', 'afojet-new-post-alerts' ), 'active' => self::status_label( 'active' ), 'pending' => self::status_label( 'pending' ), 'unsubscribed' => self::status_label( 'unsubscribed' ), 'bounced' => self::status_label( 'bounced' ) ) as $key => $label ) {
					$n = AFPP_Subscribers::count( $key ? $key : 'all' );
					printf( '<a class="%1$s" href="%2$s">%3$s <span>%4$s</span></a>', $status === $key ? 'is-active' : '', esc_url( self::url( 'subscribers', array( 'status' => $key ) ) ), esc_html( $label ), esc_html( number_format_i18n( $n ) ) );
				}
				?>
			</div>
			<form method="get" class="afpp-search">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
				<input type="hidden" name="tab" value="subscribers">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search number, email or name', 'afojet-new-post-alerts' ); ?>">
				<button class="button"><?php esc_html_e( 'Search', 'afojet-new-post-alerts' ); ?></button>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( self::url( 'subscribers', array( 'afpp_action' => 'export' ) ), 'afpp_action' ) ); ?>"><span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export CSV', 'afojet-new-post-alerts' ); ?></a>
			</form>
		</div>

		<form method="post">
			<?php wp_nonce_field( 'afpp_action' ); ?>
			<table class="widefat striped afpp-table">
				<thead>
					<tr>
						<td class="check-column"><input type="checkbox" data-afpp-checkall></td>
						<th><?php esc_html_e( 'WhatsApp number', 'afojet-new-post-alerts' ); ?></th>
						<?php if ( $has_email ) : ?><th><?php esc_html_e( 'Email', 'afojet-new-post-alerts' ); ?></th><th><?php esc_html_e( 'Gets', 'afojet-new-post-alerts' ); ?></th><?php endif; ?>
						<th><?php esc_html_e( 'Name', 'afojet-new-post-alerts' ); ?></th>
						<th><?php esc_html_e( 'Status', 'afojet-new-post-alerts' ); ?></th>
						<?php foreach ( $columns as $label ) : ?><th><?php echo esc_html( $label ); ?></th><?php endforeach; ?>
						<th><?php esc_html_e( 'Subscribed from', 'afojet-new-post-alerts' ); ?></th>
						<th><?php esc_html_e( 'Date', 'afojet-new-post-alerts' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $result['rows'] ) : ?>
					<tr><td colspan="<?php echo esc_attr( 6 + ( $has_email ? 2 : 0 ) + count( $columns ) ); ?>" class="afpp-empty"><?php esc_html_e( 'No subscribers yet. The subscribe form appears under every post (see the Subscribe form tab).', 'afojet-new-post-alerts' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $result['rows'] as $row ) : ?>
					<tr>
						<th class="check-column"><input type="checkbox" name="ids[]" value="<?php echo esc_attr( $row->id ); ?>"></th>
						<td><?php if ( $row->phone ) : ?><a href="https://wa.me/<?php echo esc_attr( $row->phone ); ?>" target="_blank" rel="noopener">+<?php echo esc_html( $row->phone ); ?></a><?php else : ?>—<?php endif; ?></td>
						<?php if ( $has_email ) : ?>
						<td><?php echo $row->email ? '<a href="mailto:' . esc_attr( $row->email ) . '">' . esc_html( $row->email ) . '</a>' : '—'; ?></td>
						<td><?php echo esc_html( self::channel_label( $row->channel ) ); ?></td>
						<?php endif; ?>
						<td><?php echo esc_html( $row->name ? $row->name : '—' ); ?></td>
						<td><span class="afpp-badge is-<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( self::status_label( $row->status ) ); ?></span></td>
						<?php foreach ( array_keys( $columns ) as $col ) : ?><td><?php echo wp_kses_post( apply_filters( 'afpp_subscriber_column_value', '', $col, $row ) ); ?></td><?php endforeach; ?>
						<td><?php echo $row->source && get_post( (int) $row->source ) ? '<a href="' . esc_url( get_permalink( (int) $row->source ) ) . '" target="_blank">' . esc_html( get_the_title( (int) $row->source ) ) . '</a>' : '—'; ?></td>
						<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $row->created_at . ' UTC' ) ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<div class="afpp-bulk">
				<select name="afpp_action">
					<option value=""><?php esc_html_e( 'Bulk actions', 'afojet-new-post-alerts' ); ?></option>
					<option value="activate"><?php esc_html_e( 'Mark active', 'afojet-new-post-alerts' ); ?></option>
					<option value="unsubscribe"><?php esc_html_e( 'Unsubscribe', 'afojet-new-post-alerts' ); ?></option>
					<option value="delete"><?php esc_html_e( 'Delete', 'afojet-new-post-alerts' ); ?></option>
				</select>
				<button class="button"><?php esc_html_e( 'Apply', 'afojet-new-post-alerts' ); ?></button>
				<?php self::pagination( $result['total'], 25, $paged, 'subscribers', array( 'status' => $status, 's' => $search ) ); ?>
			</div>
		</form>
		<?php
		self::card_close();
	}

	public static function pagination( $total, $per_page, $paged, $tab, $args = array() ) {
		$pages = (int) ceil( $total / $per_page );
		if ( $pages < 2 ) {
			return;
		}
		echo '<span class="afpp-pages">';
		for ( $i = 1; $i <= $pages; $i++ ) {
			if ( $i > 3 && $i < $pages - 2 && abs( $i - $paged ) > 2 ) {
				if ( 4 === $i || $pages - 3 === $i ) {
					echo '<span>…</span>';
				}
				continue;
			}
			printf( '<a class="%1$s" href="%2$s">%3$d</a>', $i === $paged ? 'is-active' : '', esc_url( self::url( $tab, array_merge( $args, array( 'paged' => $i ) ) ) ), (int) $i );
		}
		echo '</span>';
	}

	/* ---------- Broadcasts ---------- */

	private function tab_broadcasts() {
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$result = AFPP_Broadcast::recent( $paged, 20 );
		$extra  = apply_filters( 'afpp_broadcast_columns', array() );

		self::card_open( __( 'Broadcasts', 'afojet-new-post-alerts' ), __( 'To send a post, open it in the editor and click <strong>Send on WhatsApp</strong> in the "WhatsApp subscribers" box, or use the link under the post in the Posts list.', 'afojet-new-post-alerts' ) );
		?>
		<table class="widefat striped afpp-table">
			<thead><tr>
				<th><?php esc_html_e( 'Post', 'afojet-new-post-alerts' ); ?></th>
				<th><?php esc_html_e( 'Type', 'afojet-new-post-alerts' ); ?></th>
				<th><?php esc_html_e( 'Status', 'afojet-new-post-alerts' ); ?></th>
				<th><?php esc_html_e( 'Recipients', 'afojet-new-post-alerts' ); ?></th>
				<th><?php esc_html_e( 'Sent', 'afojet-new-post-alerts' ); ?></th>
				<th><?php esc_html_e( 'Failed', 'afojet-new-post-alerts' ); ?></th>
				<?php foreach ( $extra as $label ) : ?><th><?php echo esc_html( $label ); ?></th><?php endforeach; ?>
				<th><?php esc_html_e( 'Date', 'afojet-new-post-alerts' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $result['rows'] ) : ?>
				<tr><td colspan="<?php echo esc_attr( 8 + count( $extra ) ); ?>" class="afpp-empty"><?php esc_html_e( 'Nothing sent yet.', 'afojet-new-post-alerts' ); ?></td></tr>
			<?php endif; ?>
			<?php
			foreach ( $result['rows'] as $b ) :
				$payload = json_decode( (string) $b->payload, true );
				$title   = $b->post_id ? get_the_title( $b->post_id ) : ( isset( $payload['title'] ) ? $payload['title'] : '—' );
				$errors  = $b->failed ? AFPP_Broadcast::top_errors( $b->id ) : array();
				?>
				<tr data-afpp-broadcast="<?php echo esc_attr( in_array( $b->status, array( 'queued', 'sending' ), true ) ? $b->id : '' ); ?>">
					<td>
						<?php if ( $b->post_id ) : ?><a href="<?php echo esc_url( get_edit_post_link( $b->post_id ) ); ?>"><?php echo esc_html( $title ); ?></a><?php else : ?><?php echo esc_html( $title ); ?><?php endif; ?>
						<?php foreach ( $errors as $e ) : ?><div class="afpp-error"><?php echo esc_html( $e->error . ' (' . $e->n . ')' ); ?></div><?php endforeach; ?>
					</td>
					<td><?php echo esc_html( self::kind_label( $b->kind ) ); ?></td>
					<td><span class="afpp-badge is-<?php echo esc_attr( $b->status ); ?>" data-afpp-status><?php echo esc_html( self::status_label( $b->status ) ); ?></span></td>
					<td><?php echo esc_html( number_format_i18n( $b->total ) ); ?></td>
					<td data-afpp-sent><?php echo esc_html( number_format_i18n( $b->sent ) ); ?></td>
					<td data-afpp-failed><?php echo esc_html( number_format_i18n( $b->failed ) ); ?></td>
					<?php foreach ( array_keys( $extra ) as $col ) : ?><td><?php echo wp_kses_post( apply_filters( 'afpp_broadcast_column_value', '', $col, $b ) ); ?></td><?php endforeach; ?>
					<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' H:i', strtotime( $b->created_at . ' UTC' ) ) ); ?></td>
					<td>
						<?php if ( in_array( $b->status, array( 'queued', 'sending' ), true ) ) : ?>
							<a class="button button-small" data-afpp-cancel href="<?php echo esc_url( wp_nonce_url( self::url( 'broadcasts', array( 'afpp_action' => 'cancel_broadcast', 'broadcast' => $b->id ) ), 'afpp_action' ) ); ?>"><?php esc_html_e( 'Stop', 'afojet-new-post-alerts' ); ?></a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		self::pagination( $result['total'], 20, $paged, 'broadcasts' );
		self::card_close();
	}

	/* ---------- Settings ---------- */

	public static function field( $name, $label, $type = 'text', $help = '', $choices = array() ) {
		$value = AFPP_Settings::get( $name );
		echo '<div class="afpp-field"><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label><div>';
		switch ( $type ) {
			case 'secret':
				echo '<input class="regular-text" type="password" autocomplete="new-password" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( AFPP_Settings::mask( $value ) ) . '">';
				break;
			case 'toggle':
				echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><label class="afpp-switch"><input type="checkbox" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( 1, (int) $value, false ) . '><span></span></label>';
				break;
			case 'select':
				echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $choices as $k => $v ) {
					echo '<option value="' . esc_attr( $k ) . '"' . selected( $value, $k, false ) . '>' . esc_html( $v ) . '</option>';
				}
				echo '</select>';
				break;
			case 'textarea':
				echo '<textarea class="large-text" rows="2" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'color':
				echo '<input type="color" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;
			case 'number':
				echo '<input class="small-text" type="number" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;
			case 'time':
				echo '<input type="time" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				break;
			default:
				echo '<input class="regular-text" type="text" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		if ( $help ) {
			echo '<p class="description">' . wp_kses_post( $help ) . '</p>';
		}
		echo '</div></div>';
	}

	public static function copy_field( $value ) {
		echo '<div class="afpp-copy"><code>' . esc_html( $value ) . '</code><button type="button" class="button button-small" data-afpp-copy="' . esc_attr( $value ) . '">' . esc_html__( 'Copy', 'afojet-new-post-alerts' ) . '</button></div>';
	}

	/** "Last webhook call: 3 min ago." */
	public static function webhook_seen_note( $option ) {
		$seen = (int) get_option( $option );
		/* translators: %s time ago */
		echo '<p class="afpp-note">' . ( $seen ? esc_html( sprintf( __( 'Last webhook call: %s ago.', 'afojet-new-post-alerts' ), human_time_diff( $seen ) ) ) : esc_html__( 'No webhook call received yet.', 'afojet-new-post-alerts' ) ) . '</p>';
	}

	private function tab_settings() {
		AFPP_Settings::ensure_webhook_token();
		$current = AFPP_Providers::current()->id();
		?>
		<form method="post" action="options.php" data-afpp-provider-form>
			<?php
			settings_fields( 'afpp_api_group' );
			self::card_open( __( 'WhatsApp provider', 'afojet-new-post-alerts' ), __( 'Choose how your messages are sent. You can switch at any time; your subscribers stay the same.', 'afojet-new-post-alerts' ) );
			echo '<div class="afpp-providers">';
			foreach ( AFPP_Providers::all() as $provider ) {
				$pro_only = $provider->is_pro_only();
				printf(
					'<label class="afpp-provider%1$s"><input type="radio" name="afpp_provider" value="%2$s"%3$s%4$s data-afpp-provider-pick><span class="afpp-provider__body"><strong>%5$s%6$s</strong><small>%7$s</small></span></label>',
					$pro_only ? ' is-locked' : '',
					esc_attr( $provider->id() ),
					checked( $current, $provider->id(), false ),
					disabled( $pro_only, true, false ),
					esc_html( $provider->label() ),
					$pro_only ? ' <span class="afpp-pro-badge">PRO</span>' : '',
					esc_html( $provider->description() )
				);
			}
			echo '</div>';
			if ( ! AFPP_Plugin::is_pro() ) {
				echo '<p class="afpp-note">' . wp_kses_post( sprintf( /* translators: %s link */ __( 'Wati, Twilio and AiSensy, plus email newsletters, come with <a href="%s" target="_blank" rel="noopener">New Post Alerts Pro</a>.', 'afojet-new-post-alerts' ), esc_url( AFPP_PRO_URL ) ) ) . '</p>';
			}
			self::card_close();

			foreach ( AFPP_Providers::usable() as $provider ) {
				echo '<div class="afpp-provider-fields" data-afpp-provider="' . esc_attr( $provider->id() ) . '"' . ( $provider->id() === $current ? '' : ' hidden' ) . '>';
				$provider->render_fields();
				echo '</div>';
			}

		self::card_open( __( 'New post template', 'afojet-new-post-alerts' ), __( 'The approved template used for every post alert. Its variables must match the order below.', 'afojet-new-post-alerts' ) . ( AFPP_Providers::current()->can_create_templates() ? ' <a href="' . esc_url( self::url( 'guide' ) . '#maker' ) . '">' . esc_html__( 'Let New Post Alerts create it for you', 'afojet-new-post-alerts' ) . ' →</a>' : '' ) );
			self::field( 'afpp_template_name', __( 'Template name', 'afojet-new-post-alerts' ), 'text', __( 'Exactly as in WhatsApp Manager, e.g. new_blog_post', 'afojet-new-post-alerts' ) . ( AFPP_Plugin::is_pro() ? ' ' . __( 'AiSensy: the API campaign name. Twilio: the Content SID (HX…).', 'afojet-new-post-alerts' ) : '' ) );
			self::field( 'afpp_template_lang', __( 'Template language code', 'afojet-new-post-alerts' ), 'text', __( 'e.g. en_US, en_GB, hi, es', 'afojet-new-post-alerts' ) );
			self::field(
				'afpp_link_mode',
				__( 'Where is the post link?', 'afojet-new-post-alerts' ),
				'select',
				sprintf( /* translators: %s site url */ __( 'For a button, set the button URL in the template to <code>%s{{1}}</code> (dynamic).', 'afojet-new-post-alerts' ), esc_html( trailingslashit( home_url() ) ) ),
				array(
					'body'   => __( 'In the message text as a variable', 'afojet-new-post-alerts' ),
					'button' => __( 'In a "Read post" URL button', 'afojet-new-post-alerts' ),
				)
			);
			self::field( 'afpp_unsub_var', __( 'Add unsubscribe link variable', 'afojet-new-post-alerts' ), 'toggle', __( 'Adds one more body variable with the reader\'s personal unsubscribe link.', 'afojet-new-post-alerts' ) );
			self::field( 'afpp_header_image', __( 'Template has an image header', 'afojet-new-post-alerts' ), 'toggle', __( 'Sends the featured image (or site icon) as the header.', 'afojet-new-post-alerts' ) );
			echo '<div class="afpp-field"><label>' . esc_html__( 'Body variables', 'afojet-new-post-alerts' ) . '</label><div><ol class="afpp-vars">';
			foreach ( AFPP_Settings::template_variables() as $i => $label ) {
				echo '<li><code>{{' . esc_html( $i + 1 ) . '}}</code> ' . esc_html( $label ) . '</li>';
			}
			echo '</ol><p class="description">' . esc_html__( 'Save to refresh this list.', 'afojet-new-post-alerts' ) . '</p></div></div>';
			self::card_close();

			self::card_open( __( 'Sending', 'afojet-new-post-alerts' ) );
			self::field( 'afpp_batch_size', __( 'Messages per batch', 'afojet-new-post-alerts' ), 'number', __( 'Sent every minute in the background. 40 is safe for most hosts.', 'afojet-new-post-alerts' ) );
			self::card_close();
			submit_button();
			?>
		</form>

		<?php self::card_open( __( 'Send a test', 'afojet-new-post-alerts' ), __( 'Sends your latest post to one number using the settings above. Save first.', 'afojet-new-post-alerts' ) ); ?>
		<div class="afpp-test">
			<input type="tel" class="regular-text" data-afpp-test-phone placeholder="<?php esc_attr_e( 'e.g. +91 98765 43210', 'afojet-new-post-alerts' ); ?>">
			<button type="button" class="button button-primary" data-afpp-test><?php esc_html_e( 'Send test', 'afojet-new-post-alerts' ); ?></button>
			<p class="afpp-test__result" data-afpp-test-result hidden></p>
		</div>
		<?php
		self::card_close();
	}

	/* ---------- Subscribe form ---------- */

	private function tab_form() {
		?>
		<div class="afpp-grid">
			<form method="post" action="options.php">
				<?php
				settings_fields( 'afpp_form_group' );
				self::card_open( __( 'Where the form shows', 'afojet-new-post-alerts' ) );
				self::field( 'afpp_auto_insert', __( 'Under every post', 'afojet-new-post-alerts' ), 'toggle' );
				self::field( 'afpp_floating', __( 'Floating WhatsApp button', 'afojet-new-post-alerts' ), 'toggle', __( 'A small button in the corner of every page that opens the form.', 'afojet-new-post-alerts' ) );
				echo '<div class="afpp-field"><label>' . esc_html__( 'Anywhere else', 'afojet-new-post-alerts' ) . '</label><div>';
				self::copy_field( '[afpp_subscribe_form]' );
				echo '<p class="description">' . esc_html__( 'Use this shortcode, or add the "New Post Alerts subscribe form" block.', 'afojet-new-post-alerts' ) . '</p></div></div>';
				self::card_close();

				self::card_open( __( 'Text & look', 'afojet-new-post-alerts' ) );
				self::field( 'afpp_form_title', __( 'Title', 'afojet-new-post-alerts' ) );
				self::field( 'afpp_form_text', __( 'Text', 'afojet-new-post-alerts' ) );
				self::field( 'afpp_button_text', __( 'Button', 'afojet-new-post-alerts' ) );
				self::field( 'afpp_consent_text', __( 'Consent checkbox', 'afojet-new-post-alerts' ), 'textarea', __( 'WhatsApp requires clear opt-in. Keep "reply STOP" in this text.', 'afojet-new-post-alerts' ) );
				self::field( 'afpp_success_text', __( 'Success message', 'afojet-new-post-alerts' ), 'textarea' );
				self::field( 'afpp_default_code', __( 'Default country code', 'afojet-new-post-alerts' ), 'text', __( 'Digits only, e.g. 91 for India, 1 for USA. This country is picked first in the form; readers can choose any other country.', 'afojet-new-post-alerts' ) );
				self::field( 'afpp_color', __( 'Colour', 'afojet-new-post-alerts' ), 'color' );
				self::card_close();

				self::card_open( __( 'Data', 'afojet-new-post-alerts' ) );
				self::field( 'afpp_delete_data', __( 'Delete all data when the plugin is deleted', 'afojet-new-post-alerts' ), 'toggle' );
				self::card_close();

				do_action( 'afpp_form_settings' );
				submit_button();
				?>
			</form>
			<aside class="afpp-preview">
				<p class="afpp-preview__label"><?php esc_html_e( 'Preview', 'afojet-new-post-alerts' ); ?></p>
				<?php
				echo wp_kses( AFPP_Subscribe_Form::instance()->render( array( 'context' => 'preview' ) ), AFPP_Subscribe_Form::allowed_form_html() );
				wp_dequeue_script( 'afpp-front' ); // Preview only: the form must not submit from here.
				?>
			</aside>
		</div>
		<?php
	}

	/* ---------- Guide ---------- */

	private function tab_guide() {
		AFPP_Guide::render();
	}
}

<?php
/**
 * Support links and the New Post Alerts Pro panel on the WordPress Dashboard.
 *
 * The Pro panel shows on the Dashboard only, only to admins, only while Pro is not
 * installed, and at most once a month: "Remind me next month" or × hides it for 30 days
 * for that user.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFPP_Promo {

	const META   = 'afpp_promo_hidden_until';
	const PERIOD = 30 * DAY_IN_SECONDS;

	public function __construct() {
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'panel' ) );
		add_action( 'admin_init', array( $this, 'dismiss' ) );
	}

	/** Plugins page: "Setup guide" and "Support" under the description. */
	public function row_meta( $links, $file ) {
		if ( plugin_basename( AFPP_FILE ) !== $file ) {
			return $links;
		}
		$links[] = '<a href="' . esc_url( AFPP_Admin::url( 'guide' ) ) . '">' . esc_html__( 'Setup guide', 'afojet-new-post-alerts' ) . '</a>';
		$links[] = '<a href="' . esc_url( AFPP_SUPPORT_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Support', 'afojet-new-post-alerts' ) . '</a>';
		return $links;
	}

	private static function pro_installed() {
		return defined( 'AFPPRO_VERSION' ) || AFPP_Plugin::is_pro();
	}

	private static function due() {
		if ( self::pro_installed() || ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		/** Return false to never show the Pro panel. */
		if ( ! apply_filters( 'afpp_show_pro_panel', true ) ) {
			return false;
		}
		return time() >= (int) get_user_meta( get_current_user_id(), self::META, true );
	}

	public function dismiss() {
		if ( empty( $_GET['afpp_promo'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		check_admin_referer( 'afpp_promo' );
		update_user_meta( get_current_user_id(), self::META, time() + self::PERIOD );
		wp_safe_redirect( remove_query_arg( array( 'afpp_promo', '_wpnonce' ) ) );
		exit;
	}

	public function panel() {
		$screen = get_current_screen();
		if ( ! $screen || 'dashboard' !== $screen->id || ! self::due() ) {
			return;
		}
		$later    = wp_nonce_url( add_query_arg( 'afpp_promo', 'later', admin_url( 'index.php' ) ), 'afpp_promo' );
		$features = array(
			array( 'dashicons-format-chat', __( 'More WhatsApp providers', 'afojet-new-post-alerts' ), __( 'Send through Wati, Twilio WhatsApp or AiSensy as well as Meta and the Afojet WhatsApp API.', 'afojet-new-post-alerts' ) ),
			array( 'dashicons-email-alt', __( 'Email newsletters', 'afojet-new-post-alerts' ), __( 'Readers pick WhatsApp, email or both. Mailchimp, SendGrid, Mailjet, Amazon SES, Sendy and more, with five email designs.', 'afojet-new-post-alerts' ) ),
			array( 'dashicons-controls-repeat', __( 'Auto-send & digests', 'afojet-new-post-alerts' ), __( 'New posts go out by themselves. Daily or weekly roundups and topic choices for readers.', 'afojet-new-post-alerts' ) ),
			array( 'dashicons-chart-bar', __( 'Analytics & verified sign-ups', 'afojet-new-post-alerts' ), __( 'See delivered, read and clicked for every post, and confirm new readers with a WhatsApp code.', 'afojet-new-post-alerts' ) ),
		);
		?>
		<style>
			.afpp-promo.notice{position:relative;margin:16px 0 10px;border:0;padding:30px 34px 28px;border-radius:12px;color:#fff;background:radial-gradient(80% 140% at 100% 0%,rgba(37,211,102,.35),transparent 55%),linear-gradient(135deg,#0b4f43,#062b25);box-shadow:0 1px 2px rgba(0,0,0,.08)}
			.afpp-promo.notice .afpp-promo__close{position:absolute;top:14px;right:16px;display:inline-flex;align-items:center;gap:4px;color:#fff!important;text-decoration:none!important;font-size:13px;opacity:.85}
			.afpp-promo__close:hover{opacity:1}
			.afpp-promo.notice p.afpp-promo__kicker{padding:0;margin:0 0 6px;font-size:12px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#8ff0b5}
			.afpp-promo.notice h2{margin:0 0 6px;color:#fff;font-size:30px;line-height:1.2;font-weight:700}
			.afpp-promo.notice p.afpp-promo__lead{padding:0;margin:0 0 22px;max-width:720px;font-size:15px;color:rgba(255,255,255,.82)}
			.afpp-promo__grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:22px}
			.afpp-promo__item{padding:16px;border-radius:10px;background:rgba(255,255,255,.08)}
			.afpp-promo__item .dashicons{display:block;width:28px;height:28px;font-size:28px;margin-bottom:8px;color:#25d366}
			.afpp-promo.notice .afpp-promo__item h3{margin:0 0 4px;color:#fff;font-size:15px}
			.afpp-promo.notice .afpp-promo__item p{padding:0;margin:0;color:rgba(255,255,255,.75);font-size:13px;line-height:1.45}
			.afpp-promo__actions{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
			.afpp-promo__actions .button-primary{background:#25d366;border-color:#25d366;color:#062b25;font-weight:700;padding:4px 18px}
			.afpp-promo__actions .button-primary:hover,.afpp-promo__actions .button-primary:focus{background:#3ee07f;border-color:#3ee07f;color:#062b25}
			.afpp-promo.notice .afpp-promo__actions a:not(.button){color:#fff;font-weight:600}
			@media (max-width:1100px){.afpp-promo__grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
			@media (max-width:600px){.afpp-promo{padding:22px 18px}.afpp-promo h2{font-size:22px;padding-right:24px}.afpp-promo__grid{grid-template-columns:1fr}.afpp-promo__close span.label{display:none}}
		</style>
		<div class="notice afpp-promo" role="region" aria-label="<?php esc_attr_e( 'New Post Alerts Pro', 'afojet-new-post-alerts' ); ?>">
			<a class="afpp-promo__close" href="<?php echo esc_url( $later ); ?>"><span class="dashicons dashicons-no-alt"></span><span class="label"><?php esc_html_e( 'Dismiss', 'afojet-new-post-alerts' ); ?></span></a>
			<p class="afpp-promo__kicker"><?php esc_html_e( 'New Post Alerts Pro', 'afojet-new-post-alerts' ); ?></p>
			<h2><?php esc_html_e( 'Reach every reader, on WhatsApp and email', 'afojet-new-post-alerts' ); ?></h2>
			<p class="afpp-promo__lead"><?php esc_html_e( 'Pro adds everything below to the free plugin you already use. Your subscribers and settings stay as they are.', 'afojet-new-post-alerts' ); ?></p>
			<div class="afpp-promo__grid">
				<?php foreach ( $features as $f ) : ?>
					<div class="afpp-promo__item">
						<span class="dashicons <?php echo esc_attr( $f[0] ); ?>"></span>
						<h3><?php echo esc_html( $f[1] ); ?></h3>
						<p><?php echo esc_html( $f[2] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="afpp-promo__actions">
				<a class="button button-primary button-hero" href="<?php echo esc_url( AFPP_PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get New Post Alerts Pro', 'afojet-new-post-alerts' ); ?></a>
				<a href="<?php echo esc_url( AFPP_Admin::url( 'pro' ) ); ?>"><?php esc_html_e( 'Compare Free and Pro', 'afojet-new-post-alerts' ); ?></a>
				<a href="<?php echo esc_url( $later ); ?>"><?php esc_html_e( 'Remind me next month', 'afojet-new-post-alerts' ); ?></a>
			</div>
		</div>
		<?php
	}
}

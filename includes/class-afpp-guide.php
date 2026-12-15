<?php
/**
 * Setup guide tab: creating the WhatsApp Cloud API, the message templates, the webhook and going live.
 *
 * The template examples are built from the current settings, so the text an admin copies
 * always has the variables in the order the plugin sends them.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFPP_Guide {

	public static function render() {
		$api_ok  = AFPP_Providers::current()->is_configured();
		$tpl_ok  = (bool) get_option( 'afpp_test_ok' );
		$hook_ok = (bool) get_option( 'afpp_webhook_last_seen' ) || (bool) get_option( 'afpp_afojet_last_seen' );
		$sections = array(
			'afojet'   => array( __( 'Quick start with the Afojet WhatsApp API', 'afojet-new-post-alerts' ), 'afojet' === AFPP_Providers::current()->id() && $api_ok ),
			'api'      => array( __( 'Create the WhatsApp Cloud API', 'afojet-new-post-alerts' ), $api_ok ),
			'template' => array( __( 'Create the message template', 'afojet-new-post-alerts' ), $tpl_ok ),
			'webhook'  => array( __( 'Connect the webhook', 'afojet-new-post-alerts' ), $hook_ok ),
			'live'     => array( __( 'Go live & fix errors', 'afojet-new-post-alerts' ), false ),
		);
		?>
		<div class="afpp-guide">
			<nav class="afpp-guide__toc">
				<p><?php esc_html_e( 'Setup in 4 parts · about 30 minutes', 'afojet-new-post-alerts' ); ?></p>
				<ol>
					<?php foreach ( $sections as $id => $s ) : ?>
						<li class="<?php echo $s[1] ? 'is-done' : ''; ?>"><a href="#<?php echo esc_attr( $id ); ?>"><span class="dashicons <?php echo $s[1] ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>"></span><?php echo esc_html( $s[0] ); ?></a></li>
					<?php endforeach; ?>
				</ol>
				<p class="afpp-guide__need"><strong><?php esc_html_e( 'You need:', 'afojet-new-post-alerts' ); ?></strong> <?php esc_html_e( 'a Facebook account, a phone number that is not used on the WhatsApp app, a payment card for Meta, and a live website with HTTPS.', 'afojet-new-post-alerts' ); ?></p>
			</nav>

			<div class="afpp-guide__main">
				<?php
				self::part_afojet();
				self::part_api();
				self::part_template();
				self::part_webhook();
				self::part_live();
				?>
			</div>
		</div>
		<?php
	}

	private static function step( $n, $title, $html ) {
		echo '<li class="afpp-step-item"><span class="afpp-step-item__n">' . esc_html( $n ) . '</span><div><h3>' . esc_html( $title ) . '</h3>' . wp_kses_post( $html ) . '</div></li>';
	}

	private static function link( $url, $text ) {
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . ' <span class="dashicons dashicons-external"></span></a>';
	}

	/* ------------------------------------------------------------------ */

	/** The short path: afoWA gives a ready WhatsApp Business API number, so Parts 1 and 3 are simpler. */
	private static function part_afojet() {
		$base = AFPP_Provider_Afojet::base_url();
		AFPP_Admin::card_open( __( 'Quick start · Afojet WhatsApp API', 'afojet-new-post-alerts' ), __( 'Prefer not to build a Meta app? The Afojet WhatsApp API connects your number in a few clicks. Follow these steps, then use Part 2 for the template text. You can skip Parts 1 and 3.', 'afojet-new-post-alerts' ), 'afojet' );
		echo '<ol class="afpp-steps">';
		self::step( 1, __( 'Connect your WhatsApp number', 'afojet-new-post-alerts' ), '<p>' . self::link( $base . '/services/whatsapp-api', __( 'Open Afojet WhatsApp API', 'afojet-new-post-alerts' ) ) . ' ' . esc_html__( 'and sign up. Connect your number with the "Connect WhatsApp" button (Embedded Signup by Meta).', 'afojet-new-post-alerts' ) . '</p>' );
		self::step( 2, __( 'Create the message template', 'afojet-new-post-alerts' ), '<p>' . esc_html__( 'In Account → WhatsApp → Templates, create a Marketing template with the name and text from Part 2 below, and wait until it is approved.', 'afojet-new-post-alerts' ) . '</p>' );
		self::step( 3, __( 'Create an API key', 'afojet-new-post-alerts' ), '<p>' . esc_html__( 'In Account → WhatsApp → Developer, create an API key (it starts with afo_wa_). In New Post Alerts → WhatsApp API, choose "Afojet WhatsApp API", paste the key and save.', 'afojet-new-post-alerts' ) . '</p>' );
		self::step( 4, __( 'Add the webhook', 'afojet-new-post-alerts' ), '<p>' . esc_html__( 'In Developer → Webhooks, add this URL with the events message.status and contact.opt_change, then paste the whsec_ signing secret in the settings:', 'afojet-new-post-alerts' ) . '</p><p><code>' . esc_html( AFPP_Webhook::afojet_url() ) . '</code></p>' );
		echo '</ol>';
		AFPP_Admin::card_close();
	}

	private static function part_api() {
		AFPP_Admin::card_open( __( 'Part 1 · Create the WhatsApp Cloud API', 'afojet-new-post-alerts' ), __( 'The Cloud API is Meta\'s official, free-to-set-up way to send WhatsApp messages from a website. You pay Meta only for the messages you send.', 'afojet-new-post-alerts' ), 'api' );
		echo '<ol class="afpp-steps">';

		self::step(
			1,
			__( 'Create a Meta Business portfolio', 'afojet-new-post-alerts' ),
			'<p>' . sprintf( /* translators: %s link */ __( 'Open %s and create a business portfolio with your blog or company name. Skip this if you already have one.', 'afojet-new-post-alerts' ), self::link( 'https://business.facebook.com/overview', 'business.facebook.com' ) ) . '</p>'
			. '<p class="afpp-tip">' . __( 'Tip: verify your business (Settings → Security centre → Business verification) early. Without it you can message only 250 people a day.', 'afojet-new-post-alerts' ) . '</p>'
		);

		self::step(
			2,
			__( 'Create an app on Meta for Developers', 'afojet-new-post-alerts' ),
			'<ol class="afpp-substeps">'
			. '<li>' . sprintf( /* translators: %s link */ __( 'Go to %s and click <strong>Create app</strong>.', 'afojet-new-post-alerts' ), self::link( 'https://developers.facebook.com/apps', 'developers.facebook.com/apps' ) ) . '</li>'
			. '<li>' . __( 'Give it a name (e.g. "My Blog WhatsApp") and your email.', 'afojet-new-post-alerts' ) . '</li>'
			. '<li>' . __( 'Use case: choose <strong>Connect with customers through WhatsApp</strong>.', 'afojet-new-post-alerts' ) . '</li>'
			. '<li>' . __( 'Pick the business portfolio from step 1 and finish. In the app, open <strong>WhatsApp → API Setup</strong>.', 'afojet-new-post-alerts' ) . '</li>'
			. '</ol>'
		);

		self::step(
			3,
			__( 'Add your phone number and copy the Phone number ID', 'afojet-new-post-alerts' ),
			'<p>' . __( 'Meta gives you a free test number to try things (it can only message up to 5 numbers you add under "To"). For real readers add your own number:', 'afojet-new-post-alerts' ) . '</p>'
			. '<ol class="afpp-substeps">'
			. '<li>' . __( 'In <strong>API Setup</strong>, click <strong>Add phone number</strong>.', 'afojet-new-post-alerts' ) . '</li>'
			. '<li>' . __( 'Enter a display name (your blog name – Meta reviews it), category and description.', 'afojet-new-post-alerts' ) . '</li>'
			. '<li>' . __( 'Enter the number and confirm it with the SMS or voice code. The number must not be active on the WhatsApp or WhatsApp Business app – delete that account first if needed.', 'afojet-new-post-alerts' ) . '</li>'
			. '<li>' . __( 'Back in API Setup, select your number in the <strong>From</strong> list and copy the <strong>Phone number ID</strong> shown under it.', 'afojet-new-post-alerts' ) . '</li>'
			. '</ol>'
			. '<p class="afpp-warn">' . __( 'The Phone number ID is a long number like 1234567890123456. It is not your phone number and not the "WhatsApp Business Account ID".', 'afojet-new-post-alerts' ) . '</p>'
		);

		self::step(
			4,
			__( 'Create a permanent access token', 'afojet-new-post-alerts' ),
			'<p>' . __( 'The token shown in API Setup expires after 24 hours. Make one that never expires:', 'afojet-new-post-alerts' ) . '</p>'
			. '<ol class="afpp-substeps">'
			. '<li>' . sprintf( /* translators: %s link */ __( 'Open %s → <strong>Users → System users</strong> → <strong>Add</strong>. Name it "New Post Alerts" and choose role <strong>Admin</strong>.', 'afojet-new-post-alerts' ), self::link( 'https://business.facebook.com/settings/system-users', __( 'Business settings', 'afojet-new-post-alerts' ) ) ) . '</li>'
			. '<li>' . __( 'Click <strong>Assign assets</strong>: add your <strong>App</strong> (Full control) and your <strong>WhatsApp account</strong> (Full control).', 'afojet-new-post-alerts' ) . '</li>'
			. '<li>' . __( 'Click <strong>Generate new token</strong>, select your app, set expiry to <strong>Never</strong>.', 'afojet-new-post-alerts' ) . '</li>'
			. '<li>' . __( 'Tick the permissions <code>whatsapp_business_messaging</code> and <code>whatsapp_business_management</code>, then generate and copy the token. Meta shows it only once.', 'afojet-new-post-alerts' ) . '</li>'
			. '</ol>'
		);

		self::step(
			5,
			__( 'Add a payment method', 'afojet-new-post-alerts' ),
			'<p>' . sprintf( /* translators: %s link */ __( 'In %s → <strong>Payment settings</strong>, add a card. Post alerts are "marketing" messages; Meta charges per delivered message and the price depends on the reader\'s country.', 'afojet-new-post-alerts' ), self::link( 'https://business.facebook.com/wa/manage/home/', 'WhatsApp Manager' ) ) . ' ' . self::link( 'https://developers.facebook.com/docs/whatsapp/pricing', __( 'See prices', 'afojet-new-post-alerts' ) ) . '</p>'
		);

		self::step(
			6,
			__( 'Paste the details into New Post Alerts', 'afojet-new-post-alerts' ),
			'<p>' . sprintf( /* translators: %s link */ __( 'Go to %s, paste the <strong>Phone number ID</strong> and the <strong>access token</strong>, and save. Then make the template in Part 2 and send a test.', 'afojet-new-post-alerts' ), '<a href="' . esc_url( AFPP_Admin::url( 'settings' ) ) . '">' . esc_html__( 'New Post Alerts → WhatsApp API', 'afojet-new-post-alerts' ) . '</a>' ) . '</p>'
		);

		echo '</ol>';
		AFPP_Admin::card_close();
	}

	/* ------------------------------------------------------------------ */

	/** Template body that matches the current settings. */
	public static function sample_body() {
		$site  = get_bloginfo( 'name' );
		$n     = 1;
		$lines = array( '📝 ' . sprintf( /* translators: 1 site name, 2 variable */ __( 'New on %1$s: *%2$s*', 'afojet-new-post-alerts' ), $site, '{{' . $n++ . '}}' ) );
		if ( 'body' === AFPP_Settings::get( 'afpp_link_mode' ) ) {
			$lines[] = '';
			$lines[] = sprintf( /* translators: %s variable */ __( 'Read it here: %s', 'afojet-new-post-alerts' ), '{{' . $n++ . '}}' );
		} else {
			$lines[] = '';
			$lines[] = __( 'Tap the button below to read it.', 'afojet-new-post-alerts' );
		}
		if ( AFPP_Settings::enabled( 'afpp_unsub_var' ) ) {
			$lines[] = '';
			$lines[] = sprintf( /* translators: %s variable */ __( 'Unsubscribe: %s', 'afojet-new-post-alerts' ), '{{' . $n++ . '}}' );
		}
		$lines[] = '';
		$lines[] = __( 'Thanks for reading!', 'afojet-new-post-alerts' );
		return implode( "\n", $lines );
	}

	public static function sample_values() {
		$latest = get_posts(
			array(
				'numberposts' => 1,
				'post_status' => 'publish',
			)
		);
		$title  = $latest ? get_the_title( $latest[0] ) : __( '10 simple ways to grow your blog', 'afojet-new-post-alerts' );
		$link   = $latest ? get_permalink( $latest[0] ) : home_url( '/sample-post/' );
		$vals   = array( '{{1}}' => $title );
		$n      = 2;
		if ( 'body' === AFPP_Settings::get( 'afpp_link_mode' ) ) {
			$vals[ '{{' . $n++ . '}}' ] = $link;
		}
		if ( AFPP_Settings::enabled( 'afpp_unsub_var' ) ) {
			$vals[ '{{' . $n++ . '}}' ] = add_query_arg( 'afpp_unsub', 'abc123', home_url( '/' ) );
		}
		return array( $vals, $link );
	}

	private static function part_template() {
		$name = AFPP_Settings::get( 'afpp_template_name' );
		$lang = AFPP_Settings::get( 'afpp_template_lang' );
		list( $samples, $link ) = self::sample_values();
		$button = 'button' === AFPP_Settings::get( 'afpp_link_mode' );

		AFPP_Template_Maker::render();

		AFPP_Admin::card_open(
			__( 'Part 2 · Create the "new post" message template', 'afojet-new-post-alerts' ),
			__( 'WhatsApp only lets a business start a chat with a template that Meta has approved. New Post Alerts fills in the post title and link each time.', 'afojet-new-post-alerts' ),
			'template'
		);
		echo '<ol class="afpp-steps">';

		self::step(
			1,
			__( 'Open the template editor', 'afojet-new-post-alerts' ),
			'<p>' . sprintf( /* translators: %s link */ __( 'Open %s and click <strong>Create template</strong>.', 'afojet-new-post-alerts' ), self::link( 'https://business.facebook.com/wa/manage/message-templates/', __( 'WhatsApp Manager → Message templates', 'afojet-new-post-alerts' ) ) ) . '</p>'
		);

		self::step(
			2,
			__( 'Choose category and name', 'afojet-new-post-alerts' ),
			'<table class="afpp-kv">'
			. '<tr><th>' . esc_html__( 'Category', 'afojet-new-post-alerts' ) . '</th><td><strong>Marketing</strong> → <em>Default</em>. ' . esc_html__( 'New-post alerts count as marketing. If you pick Utility, Meta will move it to Marketing or reject it.', 'afojet-new-post-alerts' ) . '</td></tr>'
			. '<tr><th>' . esc_html__( 'Name', 'afojet-new-post-alerts' ) . '</th><td><code>' . esc_html( $name ) . '</code> ' . esc_html__( '(lowercase and underscores only – must match the plugin setting)', 'afojet-new-post-alerts' ) . '</td></tr>'
			. '<tr><th>' . esc_html__( 'Language', 'afojet-new-post-alerts' ) . '</th><td>' . esc_html__( 'The language you write in. Its code must match the plugin setting:', 'afojet-new-post-alerts' ) . ' <code>' . esc_html( $lang ) . '</code> ' . esc_html__( '(English (US) = en_US, English (UK) = en_GB, Hindi = hi)', 'afojet-new-post-alerts' ) . '</td></tr>'
			. '</table>'
		);

		$header = AFPP_Settings::enabled( 'afpp_header_image' )
			? '<p>' . __( '<strong>Header:</strong> choose <strong>Media → Image</strong> and upload any sample picture. New Post Alerts sends the post\'s featured image.', 'afojet-new-post-alerts' ) . '</p>'
			: '<p>' . __( '<strong>Header:</strong> leave empty (or turn on "Template has an image header" in settings to show the featured image).', 'afojet-new-post-alerts' ) . '</p>';

		ob_start();
		echo wp_kses_post( $header );
		echo '<p><strong>' . esc_html__( 'Body – copy this:', 'afojet-new-post-alerts' ) . '</strong></p>';
		echo '<div class="afpp-codebox"><pre>' . esc_html( self::sample_body() ) . '</pre><button type="button" class="button button-small" data-afpp-copy="' . esc_attr( self::sample_body() ) . '">' . esc_html__( 'Copy', 'afojet-new-post-alerts' ) . '</button></div>';
		echo '<p>' . esc_html__( 'Click "Add variable" if the editor does not turn {{1}} into a variable by itself. Meta asks for sample values – use these:', 'afojet-new-post-alerts' ) . '</p>';
		echo '<table class="afpp-kv">';
		foreach ( $samples as $var => $val ) {
			echo '<tr><th><code>' . esc_html( $var ) . '</code></th><td>' . esc_html( $val ) . '</td></tr>';
		}
		echo '</table>';
		echo '<p><strong>' . esc_html__( 'Footer:', 'afojet-new-post-alerts' ) . '</strong> <code>' . esc_html__( 'Reply STOP to unsubscribe', 'afojet-new-post-alerts' ) . '</code></p>';
		if ( $button ) {
			echo '<p><strong>' . esc_html__( 'Button:', 'afojet-new-post-alerts' ) . '</strong> ' . esc_html__( 'Add button → Visit website.', 'afojet-new-post-alerts' ) . '</p><table class="afpp-kv">';
			echo '<tr><th>' . esc_html__( 'Button text', 'afojet-new-post-alerts' ) . '</th><td><code>' . esc_html__( 'Read post', 'afojet-new-post-alerts' ) . '</code></td></tr>';
			echo '<tr><th>' . esc_html__( 'URL type', 'afojet-new-post-alerts' ) . '</th><td><strong>Dynamic</strong></td></tr>';
			echo '<tr><th>' . esc_html__( 'Website URL', 'afojet-new-post-alerts' ) . '</th><td><code>' . esc_html( trailingslashit( home_url() ) ) . '{{1}}</code></td></tr>';
			echo '<tr><th>' . esc_html__( 'Sample', 'afojet-new-post-alerts' ) . '</th><td><code>' . esc_html( $link ) . '</code></td></tr></table>';
		} else {
			echo '<p><strong>' . esc_html__( 'Buttons:', 'afojet-new-post-alerts' ) . '</strong> ' . esc_html__( 'none needed. Meta may add a "Stop promotions" button by itself – New Post Alerts unsubscribes people who tap it (needs the webhook in Part 3).', 'afojet-new-post-alerts' ) . '</p>';
		}
		self::step( 3, __( 'Write the message', 'afojet-new-post-alerts' ), ob_get_clean() );

		self::step(
			4,
			__( 'Check the rules, then submit', 'afojet-new-post-alerts' ),
			'<ul class="afpp-list">'
			. '<li>' . __( 'The body must not start or end with a variable, and two variables cannot sit next to each other.', 'afojet-new-post-alerts' ) . '</li>'
			. '<li>' . __( 'Keep variables in the same order as shown on the WhatsApp API tab.', 'afojet-new-post-alerts' ) . '</li>'
			. '<li>' . __( 'No misleading text, and no links to URL shorteners.', 'afojet-new-post-alerts' ) . '</li>'
			. '</ul>'
			. '<p>' . __( 'Click <strong>Submit</strong>. Approval usually takes a few minutes and at most 24 hours. Wait until the status is <strong>Active</strong>.', 'afojet-new-post-alerts' ) . '</p>'
		);

		self::step(
			5,
			__( 'Send a test', 'afojet-new-post-alerts' ),
			'<p>' . sprintf( /* translators: %s link */ __( 'On %s, enter your own number under "Send a test". You should get your latest post on WhatsApp. If not, the error message tells you why – see Part 4.', 'afojet-new-post-alerts' ), '<a href="' . esc_url( AFPP_Admin::url( 'settings' ) ) . '">' . esc_html__( 'the WhatsApp API tab', 'afojet-new-post-alerts' ) . '</a>' ) . '</p>'
		);

		echo '</ol>';
		do_action( 'afpp_guide_templates' );
		if ( ! has_action( 'afpp_guide_templates' ) ) {
			echo '<p class="afpp-note"><span class="dashicons dashicons-star-filled"></span> ' . wp_kses_post( sprintf( /* translators: %s link */ __( 'New Post Alerts Pro uses two more templates (daily/weekly digest and a verification code). The Pro add-on adds their steps here. %s', 'afojet-new-post-alerts' ), '<a href="' . esc_url( AFPP_PRO_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Learn about Pro', 'afojet-new-post-alerts' ) . '</a>' ) ) . '</p>';
		}
		AFPP_Admin::card_close();
	}

	/* ------------------------------------------------------------------ */

	private static function part_webhook() {
		AFPP_Admin::card_open( __( 'Part 3 · Connect the webhook', 'afojet-new-post-alerts' ), __( 'Lets WhatsApp tell your site when a reader replies STOP, taps "Stop promotions", or when a message is delivered and read.', 'afojet-new-post-alerts' ), 'webhook' );
		echo '<ol class="afpp-steps">';

		ob_start();
		echo '<p>' . wp_kses_post( __( 'In your app on Meta for Developers open <strong>WhatsApp → Configuration</strong>, and under <strong>Webhook</strong> click <strong>Edit</strong>. Paste:', 'afojet-new-post-alerts' ) ) . '</p>';
		echo '<table class="afpp-kv"><tr><th>' . esc_html__( 'Callback URL', 'afojet-new-post-alerts' ) . '</th><td>';
		AFPP_Admin::copy_field( AFPP_Webhook::url() );
		echo '</td></tr><tr><th>' . esc_html__( 'Verify token', 'afojet-new-post-alerts' ) . '</th><td>';
		AFPP_Admin::copy_field( (string) get_option( 'afpp_webhook_token' ) );
		echo '</td></tr></table><p>' . wp_kses_post( __( 'Click <strong>Verify and save</strong>.', 'afojet-new-post-alerts' ) ) . '</p>';
		self::step( 1, __( 'Add the callback URL', 'afojet-new-post-alerts' ), ob_get_clean() );

		self::step(
			2,
			__( 'Subscribe to messages', 'afojet-new-post-alerts' ),
			'<p>' . __( 'Under <strong>Webhook fields</strong> click <strong>Manage</strong> and subscribe to <code>messages</code>. That one field brings both replies and delivery receipts.', 'afojet-new-post-alerts' ) . '</p>'
		);

		self::step(
			3,
			__( 'Add the app secret', 'afojet-new-post-alerts' ),
			'<p>' . sprintf( /* translators: %s link */ __( 'Copy <strong>App settings → Basic → App secret</strong> into %s. New Post Alerts refuses every webhook call until it is saved, and then accepts only calls signed by Meta.', 'afojet-new-post-alerts' ), '<a href="' . esc_url( AFPP_Admin::url( 'settings' ) ) . '#webhook">' . esc_html__( 'the webhook settings', 'afojet-new-post-alerts' ) . '</a>' ) . '</p>'
		);

		self::step(
			4,
			__( 'Check it works', 'afojet-new-post-alerts' ),
			'<p>' . __( 'Send any message to your business number from your phone. The "Webhook working" badge at the top of this page turns green.', 'afojet-new-post-alerts' ) . '</p>'
			. '<p class="afpp-warn">' . __( 'Meta can only reach a public HTTPS site. On a local site (localhost) the webhook will not verify – that is expected. Sending still works.', 'afojet-new-post-alerts' ) . '</p>'
		);

		echo '</ol>';
		AFPP_Admin::card_close();
	}

	/* ------------------------------------------------------------------ */

	private static function part_live() {
		AFPP_Admin::card_open( __( 'Part 4 · Go live & fix common errors', 'afojet-new-post-alerts' ), '', 'live' );
		echo '<ol class="afpp-steps">';
		self::step(
			1,
			__( 'Publish the app', 'afojet-new-post-alerts' ),
			'<p>' . __( 'In App settings → Basic, add a <strong>Privacy policy URL</strong> (your site\'s privacy page), then switch the app from <strong>Development</strong> to <strong>Live</strong> at the top of the dashboard.', 'afojet-new-post-alerts' ) . '</p>'
		);
		self::step(
			2,
			__( 'Send your first post', 'afojet-new-post-alerts' ),
			'<p>' . __( 'Open any published post. In the <strong>WhatsApp subscribers</strong> box click <strong>Send on WhatsApp</strong>. Results appear on the Broadcasts tab.', 'afojet-new-post-alerts' ) . '</p>'
		);
		echo '</ol>';

		$errors = array(
			array( '190', __( 'Access token expired or wrong.', 'afojet-new-post-alerts' ), __( 'Make a permanent System User token (Part 1, step 4).', 'afojet-new-post-alerts' ) ),
			array( '131030', __( 'Recipient not in the allowed list.', 'afojet-new-post-alerts' ), __( 'You are using the test number. Add the reader under "To" in API Setup, or add your own number.', 'afojet-new-post-alerts' ) ),
			array( '132001', __( 'Template does not exist in this language.', 'afojet-new-post-alerts' ), __( 'Check the template name and language code match WhatsApp Manager exactly, and the template is Active.', 'afojet-new-post-alerts' ) ),
			array( '132000', __( 'Number of parameters does not match.', 'afojet-new-post-alerts' ), __( 'The template has a different number of {{n}} variables than the settings send. Compare with the list on the WhatsApp API tab.', 'afojet-new-post-alerts' ) ),
			array( '132012', __( 'Parameter format does not match.', 'afojet-new-post-alerts' ), __( 'Header image or button setting does not match the template. Check both toggles.', 'afojet-new-post-alerts' ) ),
			array( '131049', __( 'Meta chose not to deliver this marketing message.', 'afojet-new-post-alerts' ), __( 'WhatsApp limits how many marketing messages one person gets. Nothing to fix – it is not charged.', 'afojet-new-post-alerts' ) ),
			array( '131026', __( 'Message undeliverable.', 'afojet-new-post-alerts' ), __( 'The number is not on WhatsApp or uses an old app version. New Post Alerts marks it "Not on WhatsApp".', 'afojet-new-post-alerts' ) ),
			array( '131050', __( 'User stopped marketing messages.', 'afojet-new-post-alerts' ), __( 'The reader turned off your messages in WhatsApp. New Post Alerts stops sending to them.', 'afojet-new-post-alerts' ) ),
			array( '133010', __( 'Phone number not registered.', 'afojet-new-post-alerts' ), __( 'Finish adding your number in API Setup (verify it and set the 6-digit PIN).', 'afojet-new-post-alerts' ) ),
			array( '131056', __( 'Too many messages to one number.', 'afojet-new-post-alerts' ), __( 'You sent the same person many messages quickly. Wait a few minutes.', 'afojet-new-post-alerts' ) ),
		);
		echo '<h3 class="afpp-subhead">' . esc_html__( 'Error codes you may see on the Broadcasts tab', 'afojet-new-post-alerts' ) . '</h3>';
		echo '<table class="widefat striped afpp-table"><thead><tr><th>' . esc_html__( 'Code', 'afojet-new-post-alerts' ) . '</th><th>' . esc_html__( 'Meaning', 'afojet-new-post-alerts' ) . '</th><th>' . esc_html__( 'What to do', 'afojet-new-post-alerts' ) . '</th></tr></thead><tbody>';
		foreach ( $errors as $e ) {
			echo '<tr><td><code>' . esc_html( $e[0] ) . '</code></td><td>' . esc_html( $e[1] ) . '</td><td>' . esc_html( $e[2] ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<p>' . wp_kses_post( self::link( 'https://developers.facebook.com/docs/whatsapp/cloud-api/support/error-codes', __( 'All WhatsApp error codes', 'afojet-new-post-alerts' ) ) ) . '</p>';
		AFPP_Admin::card_close();
	}
}

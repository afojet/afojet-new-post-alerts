<?php
/**
 * GDPR tools: adds New Post Alerts to WordPress's Tools → Export Personal Data and
 * Tools → Erase Personal Data (found by email address), and a note for the privacy policy.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFPP_Privacy {

	public function __construct() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'erasers' ) );
		add_action( 'admin_init', array( $this, 'policy_text' ) );
	}

	public function exporters( $exporters ) {
		$exporters['afojet-new-post-alerts'] = array(
			'exporter_friendly_name' => __( 'New Post Alerts subscription', 'afojet-new-post-alerts' ),
			'callback'               => array( $this, 'export' ),
		);
		return $exporters;
	}

	public function erasers( $erasers ) {
		$erasers['afojet-new-post-alerts'] = array(
			'eraser_friendly_name' => __( 'New Post Alerts subscription', 'afojet-new-post-alerts' ),
			'callback'             => array( $this, 'erase' ),
		);
		return $erasers;
	}

	public function export( $email, $page = 1 ) {
		$row  = AFPP_Subscribers::by_email( $email );
		$data = array();
		if ( $row ) {
			$fields = array(
				__( 'WhatsApp number', 'afojet-new-post-alerts' )  => $row->phone ? '+' . $row->phone : '',
				__( 'Email', 'afojet-new-post-alerts' )            => $row->email,
				__( 'Name', 'afojet-new-post-alerts' )             => $row->name,
				__( 'Channel', 'afojet-new-post-alerts' )          => $row->channel,
				__( 'Status', 'afojet-new-post-alerts' )           => $row->status,
				__( 'Subscribed (UTC)', 'afojet-new-post-alerts' ) => $row->created_at,
				__( 'Consent given (UTC)', 'afojet-new-post-alerts' ) => $row->consent_at,
				__( 'Consent text', 'afojet-new-post-alerts' )     => isset( $row->consent_text ) ? $row->consent_text : '',
				__( 'IP address', 'afojet-new-post-alerts' )       => $row->ip,
			);
			$items = array();
			foreach ( $fields as $name => $value ) {
				if ( '' !== (string) $value ) {
					$items[] = array(
						'name'  => $name,
						'value' => (string) $value,
					);
				}
			}
			$data[] = array(
				'group_id'    => 'afojet-new-post-alerts',
				'group_label' => __( 'New Post Alerts subscription', 'afojet-new-post-alerts' ),
				'item_id'     => 'afpp-subscriber-' . $row->id,
				'data'        => $items,
			);
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	public function erase( $email, $page = 1 ) {
		$row = AFPP_Subscribers::by_email( $email );
		if ( $row ) {
			AFPP_Subscribers::delete( $row->id );
		}
		return array(
			'items_removed'  => (bool) $row,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	public function policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'New Post Alerts', 'afojet-new-post-alerts' ),
			'<p>' . esc_html__( 'When you subscribe to new post alerts, we store your WhatsApp number and/or email address, your name if you give it, your choices, the date and IP address of your consent and the consent text you agreed to. We use them only to send you our new posts. Messages are sent through our WhatsApp or email provider. You can unsubscribe at any time (reply STOP on WhatsApp or use the link in any email), and ask us to export or delete your data.', 'afojet-new-post-alerts' ) . '</p>'
		);
	}
}

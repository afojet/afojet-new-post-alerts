<?php
/**
 * Database tables: subscribers, broadcasts and the send queue.
 *
 * A subscriber has a WhatsApp number, an email (Pro) or both; "channel" says which they chose:
 * whatsapp | email | both.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFPP_DB {

	public static function subscribers() {
		global $wpdb;
		return $wpdb->prefix . 'afpp_subscribers';
	}

	public static function broadcasts() {
		global $wpdb;
		return $wpdb->prefix . 'afpp_broadcasts';
	}

	public static function queue() {
		global $wpdb;
		return $wpdb->prefix . 'afpp_queue';
	}

	public static function maybe_upgrade() {
		$installed = (string) get_option( 'afpp_db_version' );
		if ( $installed !== AFPP_DB_VERSION ) {
			if ( '' !== $installed && version_compare( $installed, '2', '<' ) ) {
				self::upgrade_to_2();
			}
			self::install();
		}
	}

	/**
	 * Version 2 (plugin 1.1.0): subscribers may have an email instead of / as well as a number,
	 * and the queue holds one row per subscriber per channel.
	 */
	private static function upgrade_to_2() {
		global $wpdb;
		$s = self::subscribers();
		$q = self::queue();
		// phpcs:disable WordPress.DB
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $s ) ) ) {
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i MODIFY phone varchar(20) NULL DEFAULT NULL', $s ) );
		}
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $q ) ) && $wpdb->get_var( $wpdb->prepare( 'SHOW INDEX FROM %i WHERE Key_name = %s', $q, 'broadcast_subscriber' ) ) ) {
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP INDEX broadcast_subscriber', $q ) );
		}
		// phpcs:enable
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$s       = self::subscribers();
		$b       = self::broadcasts();
		$q       = self::queue();

		dbDelta(
			"CREATE TABLE {$s} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				phone varchar(20) NULL DEFAULT NULL,
				email varchar(190) NULL DEFAULT NULL,
				channel varchar(10) NOT NULL DEFAULT 'whatsapp',
				name varchar(100) NOT NULL DEFAULT '',
				status varchar(20) NOT NULL DEFAULT 'active',
				frequency varchar(10) NOT NULL DEFAULT 'instant',
				token char(32) NOT NULL,
				source varchar(255) NOT NULL DEFAULT '',
				ip varchar(45) NOT NULL DEFAULT '',
				consent_at datetime NULL,
				consent_text varchar(500) NOT NULL DEFAULT '',
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY phone (phone),
				UNIQUE KEY email (email),
				UNIQUE KEY token (token),
				KEY status (status)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$b} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				post_id bigint(20) unsigned NOT NULL DEFAULT 0,
				kind varchar(20) NOT NULL DEFAULT 'manual',
				status varchar(20) NOT NULL DEFAULT 'queued',
				total int(10) unsigned NOT NULL DEFAULT 0,
				sent int(10) unsigned NOT NULL DEFAULT 0,
				failed int(10) unsigned NOT NULL DEFAULT 0,
				skipped int(10) unsigned NOT NULL DEFAULT 0,
				payload longtext NULL,
				created_by bigint(20) unsigned NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				started_at datetime NULL,
				finished_at datetime NULL,
				PRIMARY KEY  (id),
				KEY post_id (post_id),
				KEY status (status)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$q} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				broadcast_id bigint(20) unsigned NOT NULL,
				subscriber_id bigint(20) unsigned NOT NULL,
				channel varchar(10) NOT NULL DEFAULT 'whatsapp',
				status varchar(20) NOT NULL DEFAULT 'pending',
				delivery varchar(20) NOT NULL DEFAULT '',
				error varchar(255) NOT NULL DEFAULT '',
				wamid varchar(128) NOT NULL DEFAULT '',
				sent_at datetime NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY broadcast_channel (broadcast_id,subscriber_id,channel),
				KEY broadcast_status (broadcast_id,status),
				KEY wamid (wamid)
			) {$charset};"
		);

		update_option( 'afpp_db_version', AFPP_DB_VERSION );
	}

	public static function drop() {
		global $wpdb;
		foreach ( array( self::queue(), self::broadcasts(), self::subscribers() ) as $table ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB
		}
		delete_option( 'afpp_db_version' );
	}
}

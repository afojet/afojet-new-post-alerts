<?php
/**
 * Subscriber storage.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFPP_Subscribers {

	public static function get( $id ) {
		global $wpdb;
		$t = AFPP_DB::subscribers();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $t, $id ) ); // phpcs:ignore WordPress.DB
	}

	public static function by_phone( $phone ) {
		global $wpdb;
		if ( '' === (string) $phone ) {
			return null;
		}
		$t = AFPP_DB::subscribers();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE phone = %s", $t, $phone ) ); // phpcs:ignore WordPress.DB
	}

	public static function by_email( $email ) {
		global $wpdb;
		$email = strtolower( trim( (string) $email ) );
		if ( '' === $email ) {
			return null;
		}
		$t = AFPP_DB::subscribers();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE email = %s", $t, $email ) ); // phpcs:ignore WordPress.DB
	}

	public static function by_token( $token ) {
		global $wpdb;
		$t = AFPP_DB::subscribers();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE token = %s", $t, $token ) ); // phpcs:ignore WordPress.DB
	}

	/** The row that has this number or this email (number first). */
	public static function find( $phone, $email = '' ) {
		$row = self::by_phone( $phone );
		return $row ? $row : self::by_email( $email );
	}

	/** Does the subscriber get messages on this channel (whatsapp / email)? */
	public static function has_channel( $row, $channel ) {
		$mine = isset( $row->channel ) && $row->channel ? $row->channel : 'whatsapp';
		return 'both' === $mine || $mine === $channel;
	}

	/** whatsapp + email = both. */
	public static function merge_channels( $a, $b ) {
		$set = array();
		foreach ( array( $a, $b ) as $c ) {
			if ( 'both' === $c ) {
				return 'both';
			}
			if ( $c ) {
				$set[ $c ] = true;
			}
		}
		return count( $set ) > 1 ? 'both' : ( $set ? (string) key( $set ) : 'whatsapp' );
	}

	/**
	 * Add a number, or bring back one that had unsubscribed. Kept for add-ons written for 1.0.
	 *
	 * @return int Subscriber id.
	 */
	public static function upsert( $phone, array $data ) {
		return self::upsert_contact( array( 'phone' => $phone ), $data );
	}

	/**
	 * Add or update a subscriber found by number or email.
	 *
	 * @param array $contact phone, email, channel (whatsapp | email | both).
	 * @param array $data    name, status, source, ip.
	 * @return int Subscriber id.
	 */
	public static function upsert_contact( array $contact, array $data ) {
		global $wpdb;
		$t     = AFPP_DB::subscribers();
		$now   = current_time( 'mysql', true );
		$phone = isset( $contact['phone'] ) ? (string) $contact['phone'] : '';
		$email = isset( $contact['email'] ) ? strtolower( trim( (string) $contact['email'] ) ) : '';
		$chan  = ! empty( $contact['channel'] ) ? $contact['channel'] : ( $phone && $email ? 'both' : ( $email ? 'email' : 'whatsapp' ) );
		$row   = self::find( $phone, $email );
		$data  = wp_parse_args(
			$data,
			array(
				'name'   => '',
				'status' => 'active',
				'source'       => '',
				'ip'           => '',
				'consent_text' => '',
			)
		);

		if ( $row ) {
			$update = array(
				'status'     => $data['status'],
				'channel'    => $chan,
				'updated_at' => $now,
				'consent_at' => $now,
			);
			// A new sign-up is a new consent: keep the latest proof.
			if ( '' !== $data['consent_text'] ) {
				$update['consent_text'] = substr( $data['consent_text'], 0, 500 );
				$update['ip']           = $data['ip'];
			}
			if ( '' !== $data['name'] ) {
				$update['name'] = $data['name'];
			}
			// Fill in the other contact detail unless another subscriber already has it.
			if ( $phone && $phone !== $row->phone && ! self::by_phone( $phone ) ) {
				$update['phone'] = $phone;
			}
			if ( $email && $email !== $row->email && ! self::by_email( $email ) ) {
				$update['email'] = $email;
			}
			$wpdb->update( $t, $update, array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB
			return (int) $row->id;
		}

		$wpdb->insert( // phpcs:ignore WordPress.DB
			$t,
			array(
				'phone'        => '' !== $phone ? $phone : null,
				'email'        => '' !== $email ? $email : null,
				'channel'      => $chan,
				'name'         => $data['name'],
				'status'       => $data['status'],
				'token'        => md5( wp_generate_password( 32, true, true ) . $phone . $email ),
				'source'       => substr( $data['source'], 0, 255 ),
				'ip'           => $data['ip'],
				'consent_at'   => $now,
				'consent_text' => substr( $data['consent_text'], 0, 500 ),
				'created_at'   => $now,
				'updated_at'   => $now,
			)
		);
		return (int) $wpdb->insert_id;
	}

	public static function set_status( $id, $status ) {
		global $wpdb;
		$wpdb->update( // phpcs:ignore WordPress.DB
			AFPP_DB::subscribers(),
			array(
				'status'     => $status,
				'updated_at' => current_time( 'mysql', true ),
			),
			array( 'id' => (int) $id )
		);
		do_action( 'afpp_subscriber_status', (int) $id, $status );
	}

	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( AFPP_DB::subscribers(), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( AFPP_DB::queue(), array( 'subscriber_id' => (int) $id ) ); // phpcs:ignore WordPress.DB
		do_action( 'afpp_subscriber_deleted', (int) $id );
	}

	public static function count_with_email() {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE email IS NOT NULL AND email <> ''", AFPP_DB::subscribers() ) ); // phpcs:ignore WordPress.DB
	}

	public static function count( $status = 'active' ) {
		global $wpdb;
		$t = AFPP_DB::subscribers();
		if ( 'all' === $status ) {
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $t ) ); // phpcs:ignore WordPress.DB
		}
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = %s", $t, $status ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * @return array{rows: array, total: int}
	 */
	public static function query( $args ) {
		global $wpdb;
		$t     = AFPP_DB::subscribers();
		$args  = wp_parse_args(
			$args,
			array(
				'status'   => '',
				'search'   => '',
				'page'     => 1,
				'per_page' => 25,
			)
		);
		$where = array( '1=1' );
		$vals  = array();
		if ( $args['status'] ) {
			$where[] = 'status = %s';
			$vals[]  = $args['status'];
		}
		if ( $args['search'] ) {
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = '(phone LIKE %s OR email LIKE %s OR name LIKE %s)';
			$vals[]  = $like;
			$vals[]  = $like;
			$vals[]  = $like;
		}
		$where_sql = implode( ' AND ', $where );
		$offset    = ( max( 1, (int) $args['page'] ) - 1 ) * (int) $args['per_page'];

		// $where_sql only contains fixed placeholders (%s); every value is passed to prepare().
		// phpcs:disable WordPress.DB, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where_sql}", array_merge( array( $t ), $vals ) ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( array( $t ), $vals, array( (int) $args['per_page'], $offset ) ) ) );
		// phpcs:enable

		return array(
			'rows'  => $rows,
			'total' => $total,
		);
	}

	public static function unsubscribe_url( $subscriber ) {
		return add_query_arg( 'afpp_unsub', $subscriber->token, home_url( '/' ) );
	}
}

<?php
/**
 * WhatsApp helpers: phone numbers, template parameters, and sending through the chosen provider.
 *
 * WhatsApp lets businesses start a conversation only with a template that Meta has approved,
 * so every post alert is sent as a template with the post title and link as variables.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFPP_WhatsApp {

	/** Digits only, without + or a leading 00. */
	public static function normalize_phone( $raw, $default_code = '' ) {
		$raw    = trim( (string) $raw );
		$plus   = 0 === strpos( $raw, '+' );
		$digits = preg_replace( '/\D+/', '', $raw );
		if ( 0 === strpos( $digits, '00' ) ) {
			$digits = substr( $digits, 2 );
			$plus   = true;
		}
		// A number without + / 00 gets the country code, minus a trunk 0 (098… → 98…, UK 07700… → 7700…).
		// If it already starts with the code and is longer than a local number, the reader typed it in full.
		if ( ! $plus && '' !== (string) $default_code ) {
			$local = ltrim( $digits, '0' );
			$typed = strlen( $local ) > 10 && 0 === strpos( $local, (string) $default_code );
			if ( ! $typed ) {
				$digits = $default_code . $local;
			}
		}
		return $digits;
	}

	public static function is_valid_phone( $digits ) {
		return (bool) preg_match( '/^[1-9]\d{7,14}$/', (string) $digits );
	}

	public static function mask( $phone ) {
		$phone = (string) $phone;
		return str_repeat( '•', max( 0, strlen( $phone ) - 4 ) ) . substr( $phone, -4 );
	}

	/**
	 * WhatsApp rejects template parameters with new lines, tabs or more than 4 spaces in a row.
	 */
	public static function clean_param( $text, $max = 900 ) {
		$text = wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) );
		$text = preg_replace( '/[\r\n\t]+/', ' ', $text );
		$text = preg_replace( '/ {2,}/', ' ', $text );
		$text = trim( $text );
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > $max ) {
			$text = rtrim( mb_substr( $text, 0, $max - 1 ) ) . '…';
		}
		return '' === $text ? '-' : $text;
	}

	public static function text_param( $text ) {
		return array(
			'type' => 'text',
			'text' => self::clean_param( $text ),
		);
	}

	/**
	 * Send an approved template through the chosen provider.
	 *
	 * @param string $to         Digits with country code.
	 * @param string $template   Template name.
	 * @param string $lang       Template language code, e.g. en_US.
	 * @param array  $components Cloud API components (header / body / button).
	 * @return string|WP_Error   Message id or error with the provider's reason.
	 */
	public static function send_template( $to, $template, $lang, array $components ) {
		return AFPP_Providers::current()->send( $to, $template, $lang, $components );
	}

	/**
	 * Cloud API components → plain values, for providers with their own request format.
	 *
	 * @return array{header_image:string,body:string[],buttons:array,code:string}
	 */
	public static function flatten( array $components ) {
		$out = array(
			'header_image' => '',
			'body'         => array(),
			'buttons'      => array(),
			'code'         => '',
		);
		foreach ( $components as $c ) {
			$type   = isset( $c['type'] ) ? $c['type'] : '';
			$params = isset( $c['parameters'] ) ? (array) $c['parameters'] : array();
			if ( 'header' === $type ) {
				foreach ( $params as $p ) {
					foreach ( array( 'image', 'video', 'document' ) as $media ) {
						if ( isset( $p[ $media ]['link'] ) ) {
							$out['header_image'] = (string) $p[ $media ]['link'];
						}
					}
				}
			} elseif ( 'body' === $type ) {
				foreach ( $params as $p ) {
					$out['body'][] = isset( $p['text'] ) ? (string) $p['text'] : '';
				}
			} elseif ( 'button' === $type && isset( $params[0]['text'] ) ) {
				$out['buttons'][ (string) ( isset( $c['index'] ) ? $c['index'] : count( $out['buttons'] ) ) ] = (string) $params[0]['text'];
			}
		}
		return $out;
	}

	/**
	 * Is this error caused by the recipient (bad number, not on WhatsApp, opted out)
	 * rather than our setup? Used to stop retrying such numbers.
	 */
	public static function is_recipient_error( WP_Error $error ) {
		return AFPP_Providers::current()->is_recipient_error( $error );
	}
}

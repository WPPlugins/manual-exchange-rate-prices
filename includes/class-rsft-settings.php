<?php
defined( 'ABSPATH' ) || exit;

/**
 * Settings storage, sanitising, rate changes, audit log and cache purging.
 */
final class RSFT_Settings {

	const OPTION   = 'rsft_settings';
	const VERSION  = 'rsft_version';
	const LOG      = 'rsft_log';
	const MAX_LOG  = 300;
	const MAX_RATE = 1000000000;

	/** @var array|null */
	private static $cache = null;

	public static function defaults() {
		return array(
			'enabled'         => 0,
			'base_code'       => 'USD',
			'base_name'       => 'US Dollar',
			'base_rate'       => '1',
			'base_enabled'    => 1,
			'display_code'    => '',
			'display_symbol'  => '',
			'symbol_position' => '',
			'decimals'        => '',
			'decimal_sep'     => '',
			'thousand_sep'    => '',
			'round_mode'      => 'none',
			'round_step'      => '1',
			'cart_notice'     => 1,
			'hide_manual'     => 0,
			'hide_message'    => '',
			'delete_data'     => 0,
		);
	}

	/* ------------------------------------------------------------------ */
	/* Read                                                                */
	/* ------------------------------------------------------------------ */

	public static function all() {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			$stored      = is_array( $stored ) ? $stored : array();
			self::$cache = array_merge( self::defaults(), $stored );
		}
		return self::$cache;
	}

	public static function get( $key, $default = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/** The base currency code (the currency product prices are entered in). */
	public static function base_code() {
		$code = self::sanitize_code( (string) self::get( 'base_code' ) );
		return '' === $code ? 'USD' : $code;
	}

	/** Settings of the base currency when $code is the base currency, otherwise null. */
	public static function currency( $code ) {
		if ( strtoupper( (string) $code ) !== self::base_code() ) {
			return null;
		}
		return array(
			'name'    => (string) self::get( 'base_name' ),
			'rate'    => (string) self::get( 'base_rate' ),
			'enabled' => (int) self::get( 'base_enabled' ),
		);
	}

	public static function flush_cache() {
		self::$cache = null;
	}

	public static function data_version() {
		return (int) get_option( self::VERSION, 1 );
	}

	/* ------------------------------------------------------------------ */
	/* Sanitisers                                                          */
	/* ------------------------------------------------------------------ */

	/** Convert Arabic-Indic digits/separators so Egyptian users can type naturally. */
	public static function normalize_digits( $v ) {
		$map = array(
			'٠' => '0',
			'١' => '1',
			'٢' => '2',
			'٣' => '3',
			'٤' => '4',
			'٥' => '5',
			'٦' => '6',
			'٧' => '7',
			'٨' => '8',
			'٩' => '9',
			'۰' => '0',
			'۱' => '1',
			'۲' => '2',
			'۳' => '3',
			'۴' => '4',
			'۵' => '5',
			'۶' => '6',
			'۷' => '7',
			'۸' => '8',
			'۹' => '9',
			'٫' => '.',
			'٬' => ',',
			'،' => ',',
		);
		return strtr( (string) $v, $map );
	}

	/** Returns a clean decimal string, or '' when invalid. */
	public static function sanitize_decimal( $v, $min = 0.0, $max = self::MAX_RATE, $allow_zero = false ) {
		$v = trim( self::normalize_digits( $v ) );
		$v = str_replace( array( ' ', "\xc2\xa0" ), '', $v );
		if ( '' === $v ) {
			return '';
		}
		if ( false !== strpos( $v, ',' ) && false !== strpos( $v, '.' ) ) {
			$v = str_replace( ',', '', $v );
		} elseif ( false !== strpos( $v, ',' ) ) {
			$v = str_replace( ',', '.', $v );
		}
		if ( ! preg_match( '/^-?\d+(\.\d+)?$/', $v ) ) {
			return '';
		}
		$f = (float) $v;
		if ( ! is_finite( $f ) || $f > $max || $f < $min ) {
			return '';
		}
		if ( $f <= 0 && ! $allow_zero && $min >= 0 ) {
			return '';
		}
		return self::num( $f );
	}

	public static function num( $f ) {
		$s = number_format( (float) $f, 8, '.', '' );
		$s = rtrim( rtrim( $s, '0' ), '.' );
		return ( '' === $s || '-0' === $s ) ? '0' : $s;
	}

	public static function sanitize_code( $c ) {
		$c = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $c ) );
		$c = substr( $c, 0, 6 );
		return strlen( $c ) >= 2 ? $c : '';
	}

	private static function pick( $v, $allowed, $default ) {
		$v = is_string( $v ) ? sanitize_text_field( wp_unslash( $v ) ) : '';
		return in_array( $v, $allowed, true ) ? $v : $default;
	}

	/**
	 * Apply posted data of one settings tab on top of the current settings.
	 *
	 * @return array New full settings array (not yet saved).
	 */
	public static function apply_tab( $tab, $post, $current ) {
		$n = $current;
		switch ( $tab ) {
			case 'rates':
				$n['enabled'] = ! empty( $post['enabled'] ) ? 1 : 0;
				$code         = self::sanitize_code( isset( $post['base_code'] ) ? wp_unslash( $post['base_code'] ) : '' );
				$n['base_code'] = '' === $code ? $current['base_code'] : $code;
				$n['base_name'] = isset( $post['base_name'] ) ? sanitize_text_field( wp_unslash( $post['base_name'] ) ) : '';
				$rate           = self::sanitize_decimal( isset( $post['base_rate'] ) ? wp_unslash( $post['base_rate'] ) : '' );
				$n['base_rate'] = '' === $rate ? $current['base_rate'] : $rate;
				$n['base_enabled'] = ( '' !== $n['base_rate'] && ! empty( $post['base_enabled'] ) ) ? 1 : 0;
				break;

			case 'display':
				$n['display_code']    = self::sanitize_code( isset( $post['display_code'] ) ? wp_unslash( $post['display_code'] ) : '' );
				$n['display_symbol']  = isset( $post['display_symbol'] ) ? mb_substr( sanitize_text_field( wp_unslash( $post['display_symbol'] ) ), 0, 10 ) : '';
				$n['symbol_position'] = self::pick( isset( $post['symbol_position'] ) ? $post['symbol_position'] : '', array( '', 'left', 'right', 'left_space', 'right_space' ), '' );
				$dec                  = isset( $post['decimals'] ) ? trim( (string) wp_unslash( $post['decimals'] ) ) : '';
				$n['decimals']        = ( '' !== $dec && ctype_digit( $dec ) && (int) $dec <= 6 ) ? (string) (int) $dec : '';
				$n['decimal_sep']     = isset( $post['decimal_sep'] ) ? mb_substr( sanitize_text_field( wp_unslash( $post['decimal_sep'] ) ), 0, 3 ) : '';
				$n['thousand_sep']    = isset( $post['thousand_sep'] ) ? mb_substr( sanitize_text_field( wp_unslash( $post['thousand_sep'] ) ), 0, 3 ) : '';
				$n['round_mode']      = self::pick( isset( $post['round_mode'] ) ? $post['round_mode'] : '', array( 'none', 'nearest', 'up', 'down' ), 'none' );
				$step                 = self::sanitize_decimal( isset( $post['round_step'] ) ? $post['round_step'] : '1', 0, 1000000 );
				$n['round_step']      = '' === $step ? '1' : $step;
				$n['cart_notice']     = ! empty( $post['cart_notice'] ) ? 1 : 0;
				break;

			case 'hide':
				$n['hide_manual']  = ! empty( $post['hide_manual'] ) ? 1 : 0;
				$n['hide_message'] = isset( $post['hide_message'] ) ? sanitize_text_field( wp_unslash( $post['hide_message'] ) ) : '';
				break;

			case 'tools':
				$n['delete_data'] = ! empty( $post['delete_data'] ) ? 1 : 0;
				break;
		}
		return $n;
	}

	/* ------------------------------------------------------------------ */
	/* Write                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Save settings, log rate changes, purge caches.
	 *
	 * @param array  $new    Full new settings.
	 * @param string $source manual|schedule|auto|cli|import
	 */
	public static function commit( $new, $source = 'manual' ) {
		$old = self::all();
		update_option( self::OPTION, $new, true );
		self::flush_cache();

		$changed = false;
		if ( $old['base_rate'] !== $new['base_rate'] || $old['base_code'] !== $new['base_code'] ) {
			self::log(
				'rate',
				$old['base_code'] === $new['base_code']
					? sprintf( 'Rate %s: %s → %s', $new['base_code'], $old['base_rate'], $new['base_rate'] )
					: sprintf( 'Base currency %s → %s (rate %s)', $old['base_code'], $new['base_code'], $new['base_rate'] ),
				array( 'currency' => $new['base_code'], 'old' => $old['base_rate'], 'new' => $new['base_rate'], 'source' => $source )
			);
			$changed = true;
		}
		if ( (int) $old['base_enabled'] !== (int) $new['base_enabled'] ) {
			self::log( 'rate', sprintf( 'Currency %s turned %s.', $new['base_code'], $new['base_enabled'] ? 'on' : 'off' ), array( 'currency' => $new['base_code'], 'source' => $source ) );
			$changed = true;
		}
		if ( (int) $old['hide_manual'] !== (int) $new['hide_manual'] ) {
			self::log( 'visibility', $new['hide_manual'] ? 'Prices hidden (manual).' : 'Prices shown (manual).', array( 'source' => $source ) );
			$changed = true;
		}
		if ( (int) $old['enabled'] !== (int) $new['enabled'] ) {
			self::log( 'system', $new['enabled'] ? 'Conversion enabled.' : 'Conversion disabled.', array( 'source' => $source ) );
			$changed = true;
		}

		// Anything that changes displayed prices (or hide state) must invalidate caches.
		$display_keys = array( 'round_mode', 'round_step', 'display_code', 'display_symbol', 'symbol_position', 'decimals', 'decimal_sep', 'thousand_sep', 'hide_message' );
		foreach ( $display_keys as $k ) {
			if ( $old[ $k ] !== $new[ $k ] ) {
				$changed = true;
			}
		}
		if ( $changed ) {
			self::bump_and_purge();
		}
		return $changed;
	}

	public static function bump_and_purge() {
		update_option( self::VERSION, self::data_version() + 1, true );
		self::purge_caches();
	}

	public static function purge_caches() {
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( 0 );
		}
		if ( class_exists( 'WC_Cache_Helper' ) ) {
			WC_Cache_Helper::get_transient_version( 'product', true );
		}
		// Popular page-cache plugins (each guarded; failures never break saving).
		$calls = array( 'rocket_clean_domain', 'w3tc_flush_all', 'wp_cache_clear_cache', 'sg_cachepress_purge_cache', 'wpfc_clear_all_cache', 'breeze_clear_all_cache' );
		foreach ( $calls as $fn ) {
			if ( function_exists( $fn ) ) {
				try {
					call_user_func( $fn );
				} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
					unset( $e );
				}
			}
		}
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- third-party cache plugin hook.
		do_action( 'rsft_caches_purged' );
	}

	/* ------------------------------------------------------------------ */
	/* Audit log                                                           */
	/* ------------------------------------------------------------------ */

	public static function log( $type, $message, $data = array() ) {
		$log   = get_option( self::LOG, array() );
		$log   = is_array( $log ) ? $log : array();
		$user  = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$entry = array(
			'time'     => time(),
			'user'     => $user,
			'type'     => sanitize_key( $type ),
			'msg'      => sanitize_text_field( $message ),
			'currency' => isset( $data['currency'] ) ? self::sanitize_code( $data['currency'] ) : '',
			'old'      => isset( $data['old'] ) ? sanitize_text_field( (string) $data['old'] ) : '',
			'new'      => isset( $data['new'] ) ? sanitize_text_field( (string) $data['new'] ) : '',
			'source'   => isset( $data['source'] ) ? sanitize_key( $data['source'] ) : '',
		);
		array_unshift( $log, $entry );
		$log = array_slice( $log, 0, self::MAX_LOG );
		update_option( self::LOG, $log, false );
	}

	public static function get_log() {
		$log = get_option( self::LOG, array() );
		return is_array( $log ) ? $log : array();
	}
}

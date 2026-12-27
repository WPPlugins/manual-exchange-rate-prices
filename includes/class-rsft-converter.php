<?php
defined( 'ABSPATH' ) || exit;

/**
 * Conversion maths and "should we convert in this request?" logic.
 */
final class RSFT_Converter {

	/** @var int */
	private static $suspend = 0;

	/** @var array */
	private static $source_cache = array();

	public static function suspend() {
		++self::$suspend;
	}

	public static function resume() {
		if ( self::$suspend > 0 ) {
			--self::$suspend;
		}
	}

	public static function is_enabled() {
		return (bool) RSFT_Settings::get( 'enabled' );
	}

	/**
	 * Convert only on the storefront (and storefront AJAX / Store API).
	 * Admin screens, WP-CLI, cron and the management REST API always see raw
	 * stored prices so nothing converted is ever written back to the database.
	 */
	public static function should_convert() {
		$result = 0 === self::$suspend && self::is_enabled() && self::context_allows();
		return (bool) apply_filters( 'rsft_should_convert', $result );
	}

	private static function context_allows() {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return false;
		}
		if ( wp_doing_cron() ) {
			return false;
		}
		if ( self::is_management_rest() ) {
			return false;
		}
		if ( is_admin() ) {
			if ( ! wp_doing_ajax() ) {
				return false;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing decision.
			$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
			$raw    = apply_filters(
				'rsft_admin_raw_ajax_actions',
				array(
					'woocommerce_load_variations',
					'woocommerce_save_variations',
					'woocommerce_bulk_edit_variations',
					'woocommerce_add_variation',
					'woocommerce_remove_variation',
					'woocommerce_remove_variations',
					'woocommerce_link_all_variations',
					'woocommerce_save_attributes',
					'woocommerce_add_attribute',
					'woocommerce_feature_product',
					'inline-save',
					'rsft_preview',
					'rsft_fetch_rate',
				)
			);
			return ! in_array( $action, $raw, true );
		}
		return true;
	}

	private static function is_management_rest() {
		if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
			return false;
		}
		$uri   = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$route = isset( $_GET['rest_route'] ) ? (string) wp_unslash( $_GET['rest_route'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		return (bool) preg_match( '#/(wc/v\d+|wc-analytics|wc-admin)(/|$|\?)#', $uri . ' ' . $route );
	}

	/* ------------------------------------------------------------------ */
	/* Source currency of a product                                        */
	/* ------------------------------------------------------------------ */

	/**
	 * Currency a product's prices are entered in. '' means "no conversion".
	 *
	 * @param WC_Product|int $product Product or ID.
	 */
	public static function source_for_product( $product ) {
		if ( is_numeric( $product ) ) {
			$product = wc_get_product( (int) $product );
		}
		if ( ! $product instanceof WC_Product ) {
			return RSFT_Settings::base_code();
		}
		// The free version prices every product in the default currency.
		return RSFT_Settings::base_code();
	}

	/** Multiplier (the exchange rate) for a currency, 0 when unusable. */
	public static function factor( $code ) {
		$c = RSFT_Settings::currency( $code );
		if ( ! $c || empty( $c['enabled'] ) ) {
			return 0.0;
		}
		$rate = (float) $c['rate'];
		if ( $rate <= 0 ) {
			return 0.0;
		}
		return $rate;
	}

	/** True when the product has a source currency that has no usable rate. */
	public static function is_unavailable( $product ) {
		$src = self::source_for_product( $product );
		return '' !== $src && self::factor( $src ) <= 0;
	}

	/* ------------------------------------------------------------------ */
	/* Maths                                                               */
	/* ------------------------------------------------------------------ */

	public static function decimals() {
		return max( 0, (int) wc_get_price_decimals() );
	}

	/** Convert a raw amount. Returns null if the currency has no usable rate. */
	public static function convert_amount( $amount, $code ) {
		$f = self::factor( $code );
		if ( $f <= 0 || ! is_numeric( $amount ) ) {
			return null;
		}
		return self::round_price( (float) $amount * $f );
	}

	public static function round_price( $v ) {
		$mode = (string) RSFT_Settings::get( 'round_mode' );
		$step = (float) RSFT_Settings::get( 'round_step' );

		if ( 'none' !== $mode && $step > 0 ) {
			$q = round( $v / $step, 6 );
			if ( 'nearest' === $mode ) {
				$v = round( $q ) * $step;
			} elseif ( 'up' === $mode ) {
				$v = ceil( $q ) * $step;
			} elseif ( 'down' === $mode ) {
				$v = floor( $q ) * $step;
			}
		}
		$v = round( $v, self::decimals() );
		return $v < 0 ? 0.0 : $v;
	}

	/** Convert a product price (string or number); non-numeric values pass through untouched. */
	public static function convert_for_product( $price, $product ) {
		if ( '' === $price || null === $price || ! is_numeric( $price ) ) {
			return $price;
		}
		$src = self::source_for_product( $product );
		if ( '' === $src ) {
			return $price;
		}
		$converted = self::convert_amount( $price, $src );
		return null === $converted ? $price : RSFT_Settings::num( $converted );
	}
}

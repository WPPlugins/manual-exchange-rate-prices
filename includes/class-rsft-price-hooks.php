<?php
defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce filters that apply the conversion and the display overrides.
 */
final class RSFT_Price_Hooks {

	private static $filter_backup = null;

	public static function init() {
		$getters = array(
			'woocommerce_product_get_price',
			'woocommerce_product_get_regular_price',
			'woocommerce_product_get_sale_price',
			'woocommerce_product_variation_get_price',
			'woocommerce_product_variation_get_regular_price',
			'woocommerce_product_variation_get_sale_price',
		);
		foreach ( $getters as $hook ) {
			add_filter( $hook, array( __CLASS__, 'convert_price' ), 99, 2 );
		}
		foreach ( array( 'price', 'regular_price', 'sale_price' ) as $k ) {
			add_filter( 'woocommerce_variation_prices_' . $k, array( __CLASS__, 'convert_variation_price' ), 99, 3 );
		}
		add_filter( 'woocommerce_get_variation_prices_hash', array( __CLASS__, 'variation_hash' ), 99, 1 );

		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 100, 2 );

		add_filter( 'woocommerce_currency', array( __CLASS__, 'filter_currency' ), 99 );
		add_filter( 'woocommerce_currency_symbol', array( __CLASS__, 'filter_symbol' ), 99, 2 );
		add_filter( 'wc_get_price_decimals', array( __CLASS__, 'filter_decimals' ), 99 );
		add_filter( 'wc_get_price_decimal_separator', array( __CLASS__, 'filter_decimal_sep' ), 99 );
		add_filter( 'wc_get_price_thousand_separator', array( __CLASS__, 'filter_thousand_sep' ), 99 );
		add_filter( 'woocommerce_price_format', array( __CLASS__, 'filter_price_format' ), 99 );

		// Price-filter widget & URL filtering work on raw stored prices, so translate the range.
		add_filter( 'posts_clauses', array( __CLASS__, 'price_filter_before' ), 9, 2 );
		add_filter( 'posts_clauses', array( __CLASS__, 'price_filter_after' ), 11, 2 );
		add_filter( 'woocommerce_price_filter_widget_min_amount', array( __CLASS__, 'widget_amount' ), 99 );
		add_filter( 'woocommerce_price_filter_widget_max_amount', array( __CLASS__, 'widget_amount' ), 99 );
	}

	/* ---- price getters ---- */

	public static function convert_price( $price, $product ) {
		if ( '' === $price || null === $price || ! RSFT_Converter::should_convert() ) {
			return $price;
		}
		return RSFT_Converter::convert_for_product( $price, $product );
	}

	public static function convert_variation_price( $price, $variation, $parent = null ) {
		if ( '' === $price || null === $price || ! RSFT_Converter::should_convert() ) {
			return $price;
		}
		return RSFT_Converter::convert_for_product( $price, $variation );
	}

	public static function variation_hash( $hash ) {
		$hash[] = 'rsft:' . RSFT_Settings::data_version() . ':' . ( RSFT_Converter::should_convert() ? '1' : '0' );
		return $hash;
	}

	/* ---- price HTML ---- */

	public static function price_html( $html, $product ) {
		if ( ! RSFT_Converter::is_enabled() || ! $product instanceof WC_Product ) {
			return $html;
		}
		if ( is_admin() && ! wp_doing_ajax() ) {
			return self::admin_price_html( $html, $product );
		}
		if ( ! RSFT_Converter::should_convert() ) {
			return $html;
		}
		if ( RSFT_Visibility::applies_to( $product ) ) {
			return RSFT_Visibility::hidden_html( $product );
		}
		return $html;
	}

	/** In wp-admin lists show the real (source) price plus its converted value. */
	private static function admin_price_html( $html, $product ) {
		$src = RSFT_Converter::source_for_product( $product );
		if ( '' === $src || '' === $html ) {
			return $html;
		}
		$badge = ' <span class="rsft-badge">' . esc_html( $src ) . '</span>';
		if ( RSFT_Converter::factor( $src ) <= 0 ) {
			return $html . ' <span class="rsft-badge rsft-badge-error">' . esc_html( sprintf( /* translators: %s currency code */ __( 'No rate for %s', 'manual-exchange-rate-prices' ), $src ) ) . '</span>';
		}
		if ( $product->is_type( array( 'variable', 'grouped' ) ) ) {
			return $html . $badge;
		}
		$price = $product->get_price( 'edit' );
		if ( '' === $price || ! is_numeric( $price ) ) {
			return $html;
		}
		if ( $product->is_on_sale( 'edit' ) ) {
			$out = '<del aria-hidden="true">' . wc_price( (float) $product->get_regular_price( 'edit' ), array( 'currency' => $src ) ) . '</del> <ins>' . wc_price( (float) $price, array( 'currency' => $src ) ) . '</ins>';
		} else {
			$out = wc_price( (float) $price, array( 'currency' => $src ) );
		}
		$conv = RSFT_Converter::convert_amount( $price, $src );
		return $out . $badge . '<br><small class="rsft-admin-conv">→ ' . wc_price( (float) $conv ) . '</small>';
	}

	/* ---- currency / number format overrides ---- */

	private static function overrides_on() {
		return RSFT_Converter::is_enabled();
	}

	public static function filter_currency( $code ) {
		$o = (string) RSFT_Settings::get( 'display_code' );
		return ( self::overrides_on() && '' !== $o ) ? $o : $code;
	}

	public static function filter_symbol( $symbol, $currency ) {
		$o = (string) RSFT_Settings::get( 'display_symbol' );
		if ( ! self::overrides_on() || '' === $o ) {
			return $symbol;
		}
		$store = (string) RSFT_Settings::get( 'display_code' );
		if ( '' === $store ) {
			$store = (string) get_option( 'woocommerce_currency' );
		}
		return ( $currency === $store ) ? $o : $symbol;
	}

	public static function filter_decimals( $d ) {
		$o = (string) RSFT_Settings::get( 'decimals' );
		return ( self::overrides_on() && '' !== $o ) ? (int) $o : $d;
	}

	public static function filter_decimal_sep( $s ) {
		$o = (string) RSFT_Settings::get( 'decimal_sep' );
		return ( self::overrides_on() && '' !== $o ) ? $o : $s;
	}

	public static function filter_thousand_sep( $s ) {
		$o = (string) RSFT_Settings::get( 'thousand_sep' );
		return ( self::overrides_on() && '' !== $o ) ? $o : $s;
	}

	public static function filter_price_format( $format ) {
		if ( ! self::overrides_on() ) {
			return $format;
		}
		switch ( RSFT_Settings::get( 'symbol_position' ) ) {
			case 'left':
				return '%1$s%2$s';
			case 'left_space':
				return '%1$s&nbsp;%2$s';
			case 'right':
				return '%2$s%1$s';
			case 'right_space':
				return '%2$s&nbsp;%1$s';
		}
		return $format;
	}

	/* ---- price filter widget (works with the default currency's multiplier) ---- */

	private static function filter_factor() {
		if ( ! RSFT_Converter::should_convert() ) {
			return 0.0;
		}
		return RSFT_Converter::factor( RSFT_Settings::base_code() );
	}

	public static function price_filter_before( $clauses, $query ) {
		$f = self::filter_factor();
		if ( $f > 0 && $query instanceof WP_Query && $query->is_main_query() && ( isset( $_GET['min_price'] ) || isset( $_GET['max_price'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			self::$filter_backup = array(
				'min' => isset( $_GET['min_price'] ) ? $_GET['min_price'] : null, // phpcs:ignore
				'max' => isset( $_GET['max_price'] ) ? $_GET['max_price'] : null, // phpcs:ignore
			);
			if ( isset( $_GET['min_price'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$_GET['min_price'] = (string) ( (float) wp_unslash( $_GET['min_price'] ) / $f ); // phpcs:ignore
			}
			if ( isset( $_GET['max_price'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$_GET['max_price'] = (string) ( (float) wp_unslash( $_GET['max_price'] ) / $f ); // phpcs:ignore
			}
		}
		return $clauses;
	}

	public static function price_filter_after( $clauses, $query ) {
		if ( null !== self::$filter_backup ) {
			if ( null !== self::$filter_backup['min'] ) {
				$_GET['min_price'] = self::$filter_backup['min'];
			}
			if ( null !== self::$filter_backup['max'] ) {
				$_GET['max_price'] = self::$filter_backup['max'];
			}
			self::$filter_backup = null;
		}
		return $clauses;
	}

	public static function widget_amount( $amount ) {
		$f = self::filter_factor();
		return $f > 0 ? (float) $amount * $f : $amount;
	}
}

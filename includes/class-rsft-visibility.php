<?php
defined( 'ABSPATH' ) || exit;

/**
 * "Hide prices" mode: replaces prices with a message / contact button and
 * blocks purchasing, instead of the unsafe "price = 0" approach.
 */
final class RSFT_Visibility {

	public static function init() {
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'filter_purchasable' ), 99, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( __CLASS__, 'filter_purchasable' ), 99, 2 );
		add_filter( 'woocommerce_structured_data_product_offer', array( __CLASS__, 'filter_structured_data' ), 99, 2 );
		add_action( 'woocommerce_before_single_product', array( __CLASS__, 'maybe_remove_form' ) );
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( __CLASS__, 'filter_form_block' ), 10, 3 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'validate_cart' ), 1 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate_checkout' ), 1, 2 );
		add_action( 'woocommerce_store_api_cart_errors', array( __CLASS__, 'validate_store_api' ), 1, 2 );
	}

	/** Is the hide-prices switch on? */
	public static function window_active() {
		return (bool) RSFT_Settings::get( 'hide_manual' );
	}

	/** Should this product's price be hidden for the current visitor? */
	public static function applies_to( $product ) {
		if ( ! RSFT_Converter::is_enabled() ) {
			return false;
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return false;
		}
		if ( wp_doing_cron() || ( is_admin() && current_user_can( 'manage_woocommerce' ) ) ) {
			return false;
		}
		if ( ! $product instanceof WC_Product ) {
			return false;
		}
		// Safety net: a currency without a usable rate must never be sold at a wrong price.
		if ( RSFT_Converter::is_unavailable( $product ) ) {
			return true;
		}
		return self::window_active();
	}

	public static function filter_purchasable( $purchasable, $product ) {
		if ( $purchasable && self::applies_to( $product ) ) {
			return false;
		}
		return $purchasable;
	}

	public static function default_message() {
		return __( 'Price being updated – please contact us.', 'manual-exchange-rate-prices' );
	}

	public static function message() {
		$m = (string) RSFT_Settings::get( 'hide_message' );
		return '' === $m ? self::default_message() : $m;
	}

	public static function hidden_html( $product = null ) {
		$html = '<span class="rsft-hidden-price"><span class="rsft-hidden-msg">' . esc_html( self::message() ) . '</span>';

		return $html . '</span>';
	}

	/** Classic themes: drop the add-to-cart / variation form for a product whose price is hidden. */
	public static function maybe_remove_form() {
		global $product;
		if ( $product instanceof WC_Product && self::applies_to( $product ) ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
		}
	}

	/** Block themes: same for the Add to Cart Form block. */
	public static function filter_form_block( $content, $parsed_block, $instance = null ) {
		$post_id = ( $instance instanceof WP_Block && ! empty( $instance->context['postId'] ) ) ? (int) $instance->context['postId'] : (int) get_the_ID();
		$product = $post_id ? wc_get_product( $post_id ) : null;
		if ( $product instanceof WC_Product && self::applies_to( $product ) ) {
			return '';
		}
		return $content;
	}

	public static function filter_structured_data( $markup, $product ) {
		if ( self::applies_to( $product ) && is_array( $markup ) ) {
			unset( $markup['price'], $markup['priceSpecification'], $markup['priceCurrency'], $markup['availability'] );
		}
		return $markup;
	}

	/* ---- Extra safety nets: nothing priced-hidden can be bought ---- */

	private static function cart_has_hidden() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( isset( $item['data'] ) && self::applies_to( $item['data'] ) ) {
				return true;
			}
		}
		return false;
	}

	public static function validate_cart() {
		if ( self::cart_has_hidden() ) {
			wc_add_notice( __( 'Prices are being updated. Please try again shortly or contact us.', 'manual-exchange-rate-prices' ), 'error' );
		}
	}

	public static function validate_checkout( $data, $errors ) {
		if ( self::cart_has_hidden() && $errors instanceof WP_Error ) {
			$errors->add( 'rsft_hidden', __( 'Prices are being updated. Please try again shortly or contact us.', 'manual-exchange-rate-prices' ) );
		}
	}

	public static function validate_store_api( $errors, $cart ) {
		if ( $errors instanceof WP_Error && self::cart_has_hidden() ) {
			$errors->add( 'rsft_hidden', __( 'Prices are being updated. Please try again shortly or contact us.', 'manual-exchange-rate-prices' ) );
		}
	}
}

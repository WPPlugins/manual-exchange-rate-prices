<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- variables are local to this included template.
/** @var array $s */
RSFT_Admin::form_open( 'display' );
?>
<h2><?php esc_html_e( 'Currency display', 'manual-exchange-rate-prices' ); ?></h2>
<p class="description"><?php esc_html_e( 'Leave a field empty to use the WooCommerce setting. The store currency itself is chosen in WooCommerce → Settings → General.', 'manual-exchange-rate-prices' ); ?></p>
<table class="form-table" role="presentation">
	<tr><th><label for="display_code"><?php esc_html_e( 'Currency code override', 'manual-exchange-rate-prices' ); ?></label></th>
		<td><input type="text" id="display_code" name="display_code" value="<?php echo esc_attr( $s['display_code'] ); ?>" maxlength="6" class="small-text" placeholder="<?php echo esc_attr( (string) get_option( 'woocommerce_currency' ) ); ?>"></td></tr>
	<tr><th><label for="display_symbol"><?php esc_html_e( 'Symbol override', 'manual-exchange-rate-prices' ); ?></label></th>
		<td><input type="text" id="display_symbol" name="display_symbol" value="<?php echo esc_attr( $s['display_symbol'] ); ?>" maxlength="10" class="small-text" placeholder="E£ / EGP"></td></tr>
	<tr><th><label for="symbol_position"><?php esc_html_e( 'Symbol position', 'manual-exchange-rate-prices' ); ?></label></th>
		<td><select id="symbol_position" name="symbol_position">
			<?php
			$pos = array(
				''            => __( 'WooCommerce default', 'manual-exchange-rate-prices' ),
				'left'        => __( 'Left (£99)', 'manual-exchange-rate-prices' ),
				'left_space'  => __( 'Left with space (£ 99)', 'manual-exchange-rate-prices' ),
				'right'       => __( 'Right (99£)', 'manual-exchange-rate-prices' ),
				'right_space' => __( 'Right with space (99 £)', 'manual-exchange-rate-prices' ),
			);
			foreach ( $pos as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $s['symbol_position'], $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			?>
		</select></td></tr>
	<tr><th><label for="decimals"><?php esc_html_e( 'Decimals', 'manual-exchange-rate-prices' ); ?></label></th>
		<td><input type="number" id="decimals" name="decimals" value="<?php echo esc_attr( $s['decimals'] ); ?>" min="0" max="6" class="small-text" placeholder="<?php echo esc_attr( (string) get_option( 'woocommerce_price_num_decimals', 2 ) ); ?>"></td></tr>
	<tr><th><?php esc_html_e( 'Separators', 'manual-exchange-rate-prices' ); ?></th>
		<td>
			<label><?php esc_html_e( 'Decimal', 'manual-exchange-rate-prices' ); ?> <input type="text" name="decimal_sep" value="<?php echo esc_attr( $s['decimal_sep'] ); ?>" maxlength="3" class="small-text"></label>
			&nbsp; <label><?php esc_html_e( 'Thousands', 'manual-exchange-rate-prices' ); ?> <input type="text" name="thousand_sep" value="<?php echo esc_attr( $s['thousand_sep'] ); ?>" maxlength="3" class="small-text"></label>
		</td></tr>
</table>

<h2><?php esc_html_e( 'Rounding', 'manual-exchange-rate-prices' ); ?></h2>
<table class="form-table" role="presentation">
	<tr><th><label for="round_mode"><?php esc_html_e( 'Round converted prices', 'manual-exchange-rate-prices' ); ?></label></th>
		<td><select id="round_mode" name="round_mode">
			<?php
			$modes = array(
				'none'    => __( 'No rounding', 'manual-exchange-rate-prices' ),
				'nearest' => __( 'To the nearest step', 'manual-exchange-rate-prices' ),
				'up'      => __( 'Always up', 'manual-exchange-rate-prices' ),
				'down'    => __( 'Always down', 'manual-exchange-rate-prices' ),
			);
			foreach ( $modes as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $s['round_mode'], $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			?>
		</select>
		&nbsp;<label><?php esc_html_e( 'Step', 'manual-exchange-rate-prices' ); ?> <input type="text" name="round_step" value="<?php echo esc_attr( $s['round_step'] ); ?>" class="small-text" inputmode="decimal"></label>
		<p class="description"><?php esc_html_e( 'Example: step 5 + “always up” turns 5,012 into 5,015. Step 100 turns 5,012 into 5,100.', 'manual-exchange-rate-prices' ); ?></p>
		</td></tr>
</table>

<h2><?php esc_html_e( 'Cart', 'manual-exchange-rate-prices' ); ?></h2>
<p><label class="rsft-switch"><input type="checkbox" name="cart_notice" value="1" <?php checked( ! empty( $s['cart_notice'] ) ); ?>><span><?php esc_html_e( 'Tell customers when prices changed while items were in their cart', 'manual-exchange-rate-prices' ); ?></span></label></p>
<?php RSFT_Admin::form_close(); ?>

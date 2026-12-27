<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- variables are local to this included template.
/** @var array $s */
$display      = get_woocommerce_currency();
$rsft_code    = RSFT_Settings::base_code();
$rsft_rate    = (string) $s['base_rate'];
$rsft_val     = RSFT_Converter::convert_amount( 100, $rsft_code );
$rsft_example = null === $rsft_val ? '' : wp_strip_all_tags( html_entity_decode( wc_price( $rsft_val ), ENT_QUOTES, 'UTF-8' ) );
RSFT_Admin::form_open( 'rates' );
?>
<h2><?php esc_html_e( 'Exchange rate', 'manual-exchange-rate-prices' ); ?></h2>
<p class="description">
	<?php
	echo esc_html(
		sprintf(
			/* translators: %s: store currency code */
			__( 'Enter your product prices in one base currency, then set how many %s one unit of that currency is worth. Customers see the converted price.', 'manual-exchange-rate-prices' ),
			$display
		)
	);
	?>
</p>

<?php
$rsft_store     = get_woocommerce_currency();
$rsft_is_on     = ! empty( $s['enabled'] );
$rsft_same      = strtoupper( $rsft_store ) === strtoupper( $rsft_code );
$rsft_rate_done = (float) $rsft_rate > 0 && 1.0 !== (float) $rsft_rate;
if ( ! ( $rsft_is_on && ! $rsft_same && $rsft_rate_done ) ) :
	?>
<div class="rsft-setup">
	<strong><?php esc_html_e( 'Quick start – 3 steps to turn conversion on', 'manual-exchange-rate-prices' ); ?></strong>
	<ol>
		<li class="<?php echo $rsft_same ? 'todo' : 'done'; ?>">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: store currency code */
					__( 'Set your store currency – the currency your customers pay in. It is now %s.', 'manual-exchange-rate-prices' ),
					$rsft_store
				)
			);
			?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=general' ) ); ?>"><?php esc_html_e( 'WooCommerce → Settings → General', 'manual-exchange-rate-prices' ); ?></a>
		</li>
		<li class="<?php echo $rsft_rate_done ? 'done' : 'todo'; ?>"><?php esc_html_e( 'Below, type your base currency (the currency you enter product prices in) and your exchange rate. A rate of 1 changes nothing.', 'manual-exchange-rate-prices' ); ?></li>
		<li class="<?php echo $rsft_is_on ? 'done' : 'todo'; ?>"><?php esc_html_e( 'Tick “Enable price conversion on the storefront” and click Save.', 'manual-exchange-rate-prices' ); ?></li>
	</ol>
	<?php if ( $rsft_same ) : ?>
		<p class="rsft-setup-warn">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: currency code */
					__( 'Your store currency and your base currency are both %s, so converting would only change the number and keep the same currency sign. Change one of them first.', 'manual-exchange-rate-prices' ),
					$rsft_store
				)
			);
			?>
		</p>
	<?php endif; ?>
</div>
<?php endif; ?>
<div class="rsft-howto">
	<strong><?php esc_html_e( 'How it works', 'manual-exchange-rate-prices' ); ?></strong>
	<p>
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: base currency code, 2: store currency code */
				__( 'The price you type on each product is its price in your base currency (%1$s). Customers see that price multiplied by your exchange rate, in your store currency (%2$s).', 'manual-exchange-rate-prices' ),
				$rsft_code,
				$display
			)
		);
		?>
	</p>
	<p class="rsft-example">
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: base currency code, 2: exchange rate, 3: converted price */
				__( 'Example: a product priced 100 %1$s with the rate set to %2$s shows %3$s to customers. When you change the rate, every price updates by itself – you never edit the products.', 'manual-exchange-rate-prices' ),
				$rsft_code,
				$rsft_rate,
				$rsft_example
			)
		);
		?>
	</p>
</div>

<label class="rsft-switch">
	<input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?>>
	<span><?php esc_html_e( 'Enable price conversion on the storefront', 'manual-exchange-rate-prices' ); ?></span>
</label>

<table class="widefat striped rsft-table">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Base currency code', 'manual-exchange-rate-prices' ); ?></th>
			<th><?php esc_html_e( 'Name', 'manual-exchange-rate-prices' ); ?></th>
			<th><?php echo esc_html( sprintf( /* translators: %s: store currency */ __( 'Rate (1 unit = ? %s)', 'manual-exchange-rate-prices' ), $display ) ); ?></th>
			<th><?php esc_html_e( 'Active', 'manual-exchange-rate-prices' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<tr>
			<td><input type="text" name="base_code" value="<?php echo esc_attr( $rsft_code ); ?>" maxlength="6" class="small-text rsft-code" required></td>
			<td><input type="text" name="base_name" value="<?php echo esc_attr( (string) $s['base_name'] ); ?>"></td>
			<td><input type="text" inputmode="decimal" name="base_rate" value="<?php echo esc_attr( $rsft_rate ); ?>" class="rsft-rate-input" required></td>
			<td><input type="checkbox" name="base_enabled" value="1" <?php checked( ! empty( $s['base_enabled'] ) ); ?>></td>
		</tr>
	</tbody>
</table>
<p class="description"><?php esc_html_e( 'Arabic digits are accepted in the rate.', 'manual-exchange-rate-prices' ); ?></p>
<?php RSFT_Admin::form_close( __( 'Save rate', 'manual-exchange-rate-prices' ) ); ?>

<hr>
<h2><?php esc_html_e( 'Price calculator', 'manual-exchange-rate-prices' ); ?></h2>
<p class="description"><?php esc_html_e( 'Uses your saved rate, rounding and formatting – exactly what customers will see.', 'manual-exchange-rate-prices' ); ?></p>
<div class="rsft-calc">
	<input type="text" id="rsft-calc-amount" value="100" inputmode="decimal" class="small-text">
	<input type="hidden" id="rsft-calc-code" value="<?php echo esc_attr( $rsft_code ); ?>">
	<strong><?php echo esc_html( $rsft_code ); ?></strong>
	<button type="button" class="button" id="rsft-calc-go"><?php esc_html_e( 'Convert', 'manual-exchange-rate-prices' ); ?></button>
	<strong id="rsft-calc-out" aria-live="polite"><?php echo null === $rsft_val ? '' : esc_html( '= ' . $rsft_example ); ?></strong>
</div>
<p class="description"><?php echo esc_html( sprintf( /* translators: %s: store currency code */ __( 'The result is shown in your store currency (%s).', 'manual-exchange-rate-prices' ), $display ) ); ?></p>

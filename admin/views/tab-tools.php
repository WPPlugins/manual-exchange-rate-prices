<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- variables are local to this included template.
/** @var array $s */
$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
?>
<h2><?php esc_html_e( 'System status', 'manual-exchange-rate-prices' ); ?></h2>
<table class="widefat striped rsft-table rsft-status-table">
	<tbody>
		<tr><th>Manual Exchange Rate Prices</th><td><?php echo esc_html( RSFT_VERSION ); ?> (Free)</td></tr>
		<tr><th>WordPress / WooCommerce / PHP</th><td><?php echo esc_html( get_bloginfo( 'version' ) . ' / ' . WC()->version . ' / ' . PHP_VERSION ); ?></td></tr>
		<tr><th><?php esc_html_e( 'Store currency', 'manual-exchange-rate-prices' ); ?></th><td><?php echo esc_html( get_woocommerce_currency() ); ?></td></tr>
		<tr><th><?php esc_html_e( 'High-Performance Order Storage', 'manual-exchange-rate-prices' ); ?></th><td><?php echo esc_html( $hpos ? __( 'Enabled (compatible)', 'manual-exchange-rate-prices' ) : __( 'Not enabled (compatible)', 'manual-exchange-rate-prices' ) ); ?></td></tr>
		<tr><th><?php esc_html_e( 'Data version', 'manual-exchange-rate-prices' ); ?></th><td><?php echo esc_html( (string) RSFT_Settings::data_version() ); ?></td></tr>
	</tbody>
</table>
<p class="description"><?php esc_html_e( 'If you use a caching plugin or CDN, purge it after changing the rate.', 'manual-exchange-rate-prices' ); ?></p>

<hr>
<h2><?php esc_html_e( 'Uninstall', 'manual-exchange-rate-prices' ); ?></h2>
<?php RSFT_Admin::form_open( 'tools' ); ?>
<p><label class="rsft-switch"><input type="checkbox" name="delete_data" value="1" <?php checked( ! empty( $s['delete_data'] ) ); ?>><span><?php esc_html_e( 'Delete all Manual Exchange Rate Prices data when the plugin is deleted', 'manual-exchange-rate-prices' ); ?></span></label></p>
<?php RSFT_Admin::form_close(); ?>

<hr>
<h2><?php esc_html_e( 'Quick help', 'manual-exchange-rate-prices' ); ?></h2>
<ul class="rsft-help">
	<li><?php esc_html_e( 'Enter product prices in your base currency (e.g. USD) as usual. Customers see price × rate.', 'manual-exchange-rate-prices' ); ?></li>
	<li><?php esc_html_e( 'Changing the rate? Press “Hide prices now” (top bar), save the new rate, then “Show prices now”.', 'manual-exchange-rate-prices' ); ?></li>
	<li><?php esc_html_e( 'Shortcodes: [merp_rate] and [merp_convert amount="100"]', 'manual-exchange-rate-prices' ); ?></li>
	<li><?php esc_html_e( 'Not converted: fixed coupons, shipping rates and minimum-spend values – they are already in your store currency.', 'manual-exchange-rate-prices' ); ?></li>
</ul>

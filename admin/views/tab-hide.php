<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- variables are local to this included template.
/** @var array $s */
RSFT_Admin::form_open( 'hide' );
?>
<h2><?php esc_html_e( 'Hide prices while you update rates', 'manual-exchange-rate-prices' ); ?></h2>
<p class="description"><?php esc_html_e( 'While prices are hidden, customers see your message instead of a price and cannot add products to the cart or check out. Shop managers can still work normally in wp-admin.', 'manual-exchange-rate-prices' ); ?></p>

<p><label class="rsft-switch"><input type="checkbox" name="hide_manual" value="1" <?php checked( ! empty( $s['hide_manual'] ) ); ?>><span><strong><?php esc_html_e( 'Hide prices now', 'manual-exchange-rate-prices' ); ?></strong></span></label></p>

<table class="form-table" role="presentation">
	<tr><th><label for="hide_message"><?php esc_html_e( 'Message', 'manual-exchange-rate-prices' ); ?></label></th>
		<td><input type="text" id="hide_message" name="hide_message" value="<?php echo esc_attr( $s['hide_message'] ); ?>" class="large-text" placeholder="<?php echo esc_attr( RSFT_Visibility::default_message() ); ?>"></td></tr>
</table>
<?php RSFT_Admin::form_close(); ?>

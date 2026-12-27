<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- variables are local to this included template.
$rows = array(
	array( __( 'Convert prices with your own exchange rate', 'manual-exchange-rate-prices' ), true, true ),
	array( __( 'Rounding steps and display formatting', 'manual-exchange-rate-prices' ), true, true ),
	array( __( 'Hide prices with a custom message', 'manual-exchange-rate-prices' ), true, true ),
	array( __( 'Order rate snapshots & cart price-change notice', 'manual-exchange-rate-prices' ), true, true ),
	array( __( 'Block checkout & HPOS compatible, Arabic included', 'manual-exchange-rate-prices' ), true, true ),
	array( __( 'Unlimited base currencies, each with its own rate', 'manual-exchange-rate-prices' ), false, true ),
	array( __( 'Currency per product, per category and in bulk', 'manual-exchange-rate-prices' ), false, true ),
	array( __( 'Scheduled rate changes (switch at an exact time)', 'manual-exchange-rate-prices' ), false, true ),
	array( __( 'WhatsApp / phone / quote button while hidden', 'manual-exchange-rate-prices' ), false, true ),
	array( __( 'Hide on a schedule or only for one currency', 'manual-exchange-rate-prices' ), false, true ),
	array( __( 'Automatic rates with safety limit', 'manual-exchange-rate-prices' ), false, true ),
	array( __( 'Price endings (x.99), original-price display', 'manual-exchange-rate-prices' ), false, true ),
	array( __( 'CSV log export, settings import/export, WP-CLI', 'manual-exchange-rate-prices' ), false, true ),
);
?>
<div class="rsft-pro">
	<h2><?php esc_html_e( 'Manual Exchange Rate Prices Free vs Pro', 'manual-exchange-rate-prices' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Pro is for stores that sell in several currencies or need more control while updating prices.', 'manual-exchange-rate-prices' ); ?></p>
	<table class="widefat striped rsft-table rsft-compare">
		<thead><tr><th><?php esc_html_e( 'Feature', 'manual-exchange-rate-prices' ); ?></th><th><?php esc_html_e( 'Free', 'manual-exchange-rate-prices' ); ?></th><th>Pro</th></tr></thead>
		<tbody>
		<?php foreach ( $rows as $r ) : ?>
			<tr>
				<td><?php echo esc_html( $r[0] ); ?></td>
				<td><?php echo $r[1] ? '✓' : '—'; ?></td>
				<td><strong><?php echo $r[2] ? '✓' : '—'; ?></strong></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<p><a class="button button-primary button-hero" href="<?php echo esc_url( rsft_pro_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Manual Exchange Rate Prices Pro', 'manual-exchange-rate-prices' ); ?></a></p>
	<p class="description"><?php esc_html_e( 'Your settings carry over: install Pro, activate it, and the free version switches itself off.', 'manual-exchange-rate-prices' ); ?></p>
</div>

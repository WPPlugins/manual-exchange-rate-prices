<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- variables are local to this included template.
$log = RSFT_Settings::get_log();
?>
<h2><?php esc_html_e( 'Activity log', 'manual-exchange-rate-prices' ); ?></h2>
<p class="description"><?php esc_html_e( 'Rate changes and hide/show actions are recorded here (last 100 entries).', 'manual-exchange-rate-prices' ); ?></p>
<p class="rsft-actions">
	<?php RSFT_Admin::post_form( 'rsft_log_clear', 'rsft_log_clear', '<button type="submit" class="button">' . esc_html__( 'Clear log', 'manual-exchange-rate-prices' ) . '</button>', 'data-confirm="1"' ); ?>
</p>
<table class="widefat striped rsft-table">
	<thead><tr><th><?php esc_html_e( 'Time', 'manual-exchange-rate-prices' ); ?></th><th><?php esc_html_e( 'User', 'manual-exchange-rate-prices' ); ?></th><th><?php esc_html_e( 'Event', 'manual-exchange-rate-prices' ); ?></th></tr></thead>
	<tbody>
	<?php if ( ! $log ) : ?>
		<tr><td colspan="3"><?php esc_html_e( 'No activity yet.', 'manual-exchange-rate-prices' ); ?></td></tr>
	<?php endif; ?>
	<?php
	foreach ( $log as $e ) :
		$u = get_userdata( (int) $e['user'] );
		?>
		<tr>
			<td><?php echo esc_html( wp_date( 'Y-m-d H:i', (int) $e['time'] ) ); ?></td>
			<td><?php echo esc_html( $u ? $u->user_login : '—' ); ?></td>
			<td><?php echo esc_html( $e['msg'] ); ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>

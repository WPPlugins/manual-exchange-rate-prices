<?php
defined( 'ABSPATH' ) || exit;

/**
 * Admin UI (free version): menu, tabs, form handlers, AJAX, admin bar, Pro upsell.
 */
final class RSFT_Admin {

	const SLUG = 'exchange-rate-prices';
	const CAP  = 'manage_woocommerce';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 90 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'bar_css' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'bar_css' ) );

		foreach ( array( 'save', 'toggle_hide', 'log_clear', 'dismiss_banner' ) as $p ) {
			add_action( 'admin_post_rsft_' . $p, array( __CLASS__, 'handle_' . $p ) );
		}
		add_action( 'wp_ajax_rsft_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'woocommerce_product_options_pricing', array( __CLASS__, 'product_note' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'product_assets' ) );
	}

	/* ---- menu / assets ---- */

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'Manual Exchange Rate Prices', 'manual-exchange-rate-prices' ), __( 'Exchange Rates', 'manual-exchange-rate-prices' ), self::CAP, self::SLUG, array( __CLASS__, 'render' ) );
	}

	public static function tabs() {
		$tabs = array(
			'rates'   => __( 'Rates', 'manual-exchange-rate-prices' ),
			'display' => __( 'Display & Rounding', 'manual-exchange-rate-prices' ),
			'hide'    => __( 'Hide Prices', 'manual-exchange-rate-prices' ),
			'log'     => __( 'Activity Log', 'manual-exchange-rate-prices' ),
			'tools'   => __( 'Tools & Help', 'manual-exchange-rate-prices' ),
		);
		if ( rsft_has_pro_page() ) {
			$tabs['pro'] = __( 'Free vs Pro', 'manual-exchange-rate-prices' );
		}
		return $tabs;
	}

	public static function url( $tab = 'rates', $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'page' => self::SLUG,
					'tab'  => $tab,
				),
				$args
			),
			admin_url( 'admin.php' )
		);
	}

	public static function assets( $hook ) {
		if ( 'woocommerce_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'rsft-admin', RSFT_URL . 'assets/css/admin.css', array(), RSFT_VERSION );
		wp_enqueue_script( 'rsft-admin', RSFT_URL . 'assets/js/admin.js', array(), RSFT_VERSION, true );
		wp_localize_script(
			'rsft-admin',
			'rsftAdmin',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'rsft_ajax' ),
				'i18n'  => array( 'confirm' => __( 'Are you sure?', 'manual-exchange-rate-prices' ) ),
			)
		);
	}

	/* ---- notices ---- */

	private static function flash( $type, $msg ) {
		set_transient( 'rsft_notice_' . get_current_user_id(), array( $type, $msg ), 60 );
	}

	public static function notices() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$key = 'rsft_notice_' . get_current_user_id();
		$n   = get_transient( $key );
		if ( is_array( $n ) ) {
			delete_transient( $key );
			$type = in_array( $n[0], array( 'success', 'error', 'warning', 'info' ), true ) ? $n[0] : 'info';
			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $n[1] ) . '</p></div>';
		}
		if ( get_transient( 'rsft_activated' ) && ! RSFT_Settings::get( 'enabled' ) ) {
			delete_transient( 'rsft_activated' );
			echo '<div class="notice notice-info is-dismissible"><p><strong>Manual Exchange Rate Prices</strong> – ' . wp_kses_post( sprintf( /* translators: %s: settings link */ __( 'Almost ready! %s to set your exchange rate and switch conversion on.', 'manual-exchange-rate-prices' ), '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open the settings', 'manual-exchange-rate-prices' ) . '</a>' ) ) . '</p></div>';
		}
	}

	/* ---- admin bar ---- */

	public static function bar_css() {
		if ( ! is_admin_bar_showing() || ! current_user_can( self::CAP ) ) {
			return;
		}
		wp_register_style( 'rsft-bar', false, array(), RSFT_VERSION );
		wp_enqueue_style( 'rsft-bar' );
		wp_add_inline_style( 'rsft-bar', '#wp-admin-bar-rsft .rsft-dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-inline-end:6px;background:#46b450}#wp-admin-bar-rsft.rsft-hidden-on .rsft-dot{background:#dc3232}#wp-admin-bar-rsft.rsft-off .rsft-dot{background:#999}' );
	}

	public static function admin_bar( $bar ) {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$hidden  = RSFT_Visibility::window_active();
		$enabled = RSFT_Converter::is_enabled();
		$def     = RSFT_Settings::base_code();
		$c       = $def ? RSFT_Settings::currency( $def ) : null;
		$label   = $c ? sprintf( '1 %s = %s %s', $def, $c['rate'], get_woocommerce_currency() ) : 'Manual Exchange Rate Prices';
		$bar->add_node(
			array(
				'id'    => 'rsft',
				'title' => '<span class="rsft-dot"></span>' . esc_html( $label ),
				'href'  => self::url(),
				'meta'  => array( 'class' => ! $enabled ? 'rsft-off' : ( $hidden ? 'rsft-hidden-on' : '' ) ),
			)
		);
		$bar->add_node(
			array(
				'parent' => 'rsft',
				'id'     => 'rsft-toggle',
				'title'  => esc_html( $hidden ? __( 'Show prices', 'manual-exchange-rate-prices' ) : __( 'Hide prices', 'manual-exchange-rate-prices' ) ),
				'href'   => wp_nonce_url( admin_url( 'admin-post.php?action=rsft_toggle_hide' ), 'rsft_toggle_hide' ),
			)
		);
	}

	/* ---- rendering ---- */

	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'manual-exchange-rate-prices' ) );
		}
		$tabs = self::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'rates'; // phpcs:ignore WordPress.Security.NonceVerification
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'rates';
		$s    = RSFT_Settings::all();
		?>
		<div class="wrap rsft-wrap">
			<h1 class="rsft-title"><span class="rsft-logo" aria-hidden="true">⇄</span> Manual Exchange Rate Prices <small>v<?php echo esc_html( RSFT_VERSION ); ?></small></h1>
			<?php self::status_bar( $s, $tab ); ?>
			<?php self::banner( $tab ); ?>
			<nav class="nav-tab-wrapper rsft-tabs">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( self::url( $key ) ); ?>" class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?> <?php echo 'pro' === $key ? 'rsft-tab-pro' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="rsft-layout rsft-layout-single">
				<div class="rsft-panel">
					<?php include RSFT_DIR . 'admin/views/tab-' . $tab . '.php'; ?>
				</div>
			</div>
			<?php self::footer(); ?>
		</div>
		<?php
	}

	private static function status_bar( $s, $tab = 'rates' ) {
		$hidden  = RSFT_Visibility::window_active();
		$enabled = ! empty( $s['enabled'] );
		?>
		<div class="rsft-status <?php echo esc_attr( $hidden ? 'is-hidden' : ( $enabled ? 'is-on' : 'is-off' ) ); ?>">
			<div class="rsft-status-main">
				<strong>
					<?php
					if ( ! $enabled ) {
						esc_html_e( 'Conversion is OFF – prices show exactly as entered. Follow the quick start on the Rates screen to turn it on.', 'manual-exchange-rate-prices' );
					} elseif ( $hidden ) {
						esc_html_e( 'Prices are HIDDEN from customers.', 'manual-exchange-rate-prices' );
					} else {
						esc_html_e( 'Conversion is ON – customers see converted prices.', 'manual-exchange-rate-prices' );
					}
					?>
				</strong>
				<span class="rsft-status-sub">
					<?php
					/* translators: %s: currency code */
					echo esc_html( sprintf( __( 'Store (display) currency: %s', 'manual-exchange-rate-prices' ), get_woocommerce_currency() ) );
					?>
					· <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=general' ) ); ?>"><?php esc_html_e( 'change in WooCommerce → Settings', 'manual-exchange-rate-prices' ); ?></a>
				</span>
			</div>
			<?php if ( ! $enabled && 'rates' !== $tab ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( self::url( 'rates' ) ); ?>"><?php esc_html_e( 'Set up conversion', 'manual-exchange-rate-prices' ); ?></a>
			<?php endif; ?>
			<?php if ( $enabled ) : ?>
				<a class="button <?php echo $hidden ? 'button-primary' : ''; ?>" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rsft_toggle_hide' ), 'rsft_toggle_hide' ) ); ?>">
					<?php echo $hidden ? esc_html__( 'Show prices now', 'manual-exchange-rate-prices' ) : esc_html__( 'Hide prices now', 'manual-exchange-rate-prices' ); ?>
				</a>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Dismissible "there is a Pro version" banner, shown on this plugin's own screens only. */
	private static function banner( $tab ) {
		if ( ! rsft_has_pro_page() || 'rates' !== $tab ) {
			return;
		}
		if ( get_user_meta( get_current_user_id(), 'rsft_banner_dismissed', true ) ) {
			return;
		}
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=rsft_dismiss_banner' ), 'rsft_dismiss_banner' );
		?>
		<div class="rsft-banner">
			<div class="rsft-banner-text">
				<strong><?php esc_html_e( 'Need more? A separate Pro plugin is available.', 'manual-exchange-rate-prices' ); ?></strong>
				<span><?php esc_html_e( 'Pro adds unlimited currencies with their own rates, a currency per product or category, scheduled rate changes, a WhatsApp / call / quote button while prices are hidden, automatic rates, price endings and CSV export.', 'manual-exchange-rate-prices' ); ?></span>
			</div>
			<div class="rsft-banner-actions">
				<a class="button button-primary" href="<?php echo esc_url( rsft_pro_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Pro features', 'manual-exchange-rate-prices' ); ?></a>
				<a class="rsft-dismiss" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'manual-exchange-rate-prices' ); ?></a>
			</div>
		</div>
		<?php
	}

	public static function handle_dismiss_banner() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'manual-exchange-rate-prices' ), 403 );
		}
		check_admin_referer( 'rsft_dismiss_banner' );
		update_user_meta( get_current_user_id(), 'rsft_banner_dismissed', 1 );
		$ref = wp_get_referer();
		wp_safe_redirect( $ref ? $ref : self::url() );
		exit;
	}

	/** Product editor: remind that the price typed there is in the base currency. */
	public static function product_note() {
		if ( ! RSFT_Converter::is_enabled() ) {
			return;
		}
		$code = RSFT_Settings::base_code();
		$cur  = RSFT_Settings::currency( $code );
		if ( '' === $code || ! $cur ) {
			return;
		}
		echo '<p class="form-field rsft-product-note"><span class="description">' . esc_html(
			sprintf(
				/* translators: 1: base currency code, 2: store currency code, 3: exchange rate */
				__( 'Enter prices in %1$s. Customers see them converted to %2$s at your exchange rate (1 %1$s = %3$s %2$s).', 'manual-exchange-rate-prices' ),
				$code,
				get_woocommerce_currency(),
				$cur['rate']
			)
		) . '</span></p>';
	}

	/** Product editor: show the base currency next to the price boxes instead of the store currency. */
	public static function product_assets( $hook ) {
		global $post;
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $post || 'product' !== $post->post_type || ! RSFT_Converter::is_enabled() ) {
			return;
		}
		wp_enqueue_script( 'rsft-product', RSFT_URL . 'assets/js/product.js', array( 'jquery' ), RSFT_VERSION, true );
		wp_localize_script(
			'rsft-product',
			'rsftProduct',
			array(
				'default' => RSFT_Settings::base_code(),
				'store'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			)
		);
	}

	/** Small credit line and a gentle reminder, shown at the bottom of this plugin's own screens. */
	public static function footer() {
		?>
		<div class="rsft-footer">
			<p class="rsft-by">
				<?php
				echo wp_kses(
					sprintf(
						/* translators: %s: link to the author's website */
						__( 'By %s', 'manual-exchange-rate-prices' ),
						'<a href="' . esc_url( 'https://ahmedbuild.vercel.app/' ) . '" target="_blank" rel="noopener">Ahmed Adel</a>'
					),
					array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) )
				);
				?>
			</p>
			<p class="rsft-contact">
				<a href="mailto:justice6labs@gmail.com">justice6labs@gmail.com</a><br>
				<?php esc_html_e( 'Provided as is. Questions and ideas are welcome by email; replies are not guaranteed.', 'manual-exchange-rate-prices' ); ?>
			</p>
			<div class="rsft-reminder">
				<p class="rsft-ar" lang="ar" dir="rtl">﴿يَا أَيُّهَا الَّذِينَ آمَنُوا لَا تَأْكُلُوا أَمْوَالَكُم بَيْنَكُم بِالْبَاطِلِ إِلَّا أَن تَكُونَ تِجَارَةً عَن تَرَاضٍ مِّنكُمْ﴾ [النساء: 29]</p>
				<p class="rsft-en"><?php esc_html_e( 'O you who believe, do not take one another’s wealth unjustly; trade only by mutual consent. (An-Nisa 4:29)', 'manual-exchange-rate-prices' ); ?></p>
				<p class="rsft-ar" lang="ar" dir="rtl">﴿وَيْلٌ لِّلْمُطَفِّفِينَ ۝ الَّذِينَ إِذَا اكْتَالُوا عَلَى النَّاسِ يَسْتَوْفُونَ ۝ وَإِذَا كَالُوهُمْ أَو وَّزَنُوهُمْ يُخْسِرُونَ﴾ [المطففين: 1–3]</p>
				<p class="rsft-en"><?php esc_html_e( 'Woe to those who cheat in measure: who take their full due from people, but when they measure or weigh for others, they give less. (Al-Mutaffifin 83:1–3)', 'manual-exchange-rate-prices' ); ?></p>
				<p class="rsft-ar rsft-salawat" lang="ar" dir="rtl">صلّوا على النبي ﷺ</p>
			</div>
		</div>
		<?php
	}

	public static function form_open( $tab ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="rsft-form">';
		echo '<input type="hidden" name="action" value="rsft_save"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">';
		wp_nonce_field( 'rsft_save_' . $tab, 'rsft_nonce' );
	}

	public static function form_close( $label = '' ) {
		echo '<p class="submit"><button type="submit" class="button button-primary button-hero">' . esc_html( '' === $label ? __( 'Save changes', 'manual-exchange-rate-prices' ) : $label ) . '</button></p></form>';
	}

	public static function post_form( $action, $nonce_action, $inner, $extra = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="rsft-inline-form" ' . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $extra is internal.
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $nonce_action, 'rsft_nonce' );
		echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts by callers.
		echo '</form>';
	}

	/* ---- handlers ---- */

	private static function guard( $nonce_action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'manual-exchange-rate-prices' ), 403 );
		}
		check_admin_referer( $nonce_action, 'rsft_nonce' );
	}

	private static function back( $tab = 'rates' ) {
		wp_safe_redirect( self::url( $tab ) );
		exit;
	}

	public static function handle_save() {
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'rates'; // phpcs:ignore WordPress.Security.NonceVerification -- verified in guard().
		if ( ! in_array( $tab, array( 'rates', 'display', 'hide', 'tools' ), true ) ) {
			wp_die( esc_html__( 'Invalid request.', 'manual-exchange-rate-prices' ), 400 );
		}
		self::guard( 'rsft_save_' . $tab );
		$post = $_POST; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- verified in guard(); every field is sanitised in apply_tab().
		$new  = RSFT_Settings::apply_tab( $tab, $post, RSFT_Settings::all() );
		RSFT_Settings::commit( $new, 'manual' );
		self::flash( 'success', __( 'Settings saved. Product price caches were cleared.', 'manual-exchange-rate-prices' ) );
		self::back( $tab );
	}

	public static function handle_toggle_hide() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'manual-exchange-rate-prices' ), 403 );
		}
		check_admin_referer( 'rsft_toggle_hide' );
		$s                = RSFT_Settings::all();
		$s['hide_manual'] = $s['hide_manual'] ? 0 : 1;
		RSFT_Settings::commit( $s, 'manual' );
		self::flash( 'success', $s['hide_manual'] ? __( 'Prices are now hidden from customers.', 'manual-exchange-rate-prices' ) : __( 'Prices are visible again.', 'manual-exchange-rate-prices' ) );
		$ref = wp_get_referer();
		wp_safe_redirect( $ref ? $ref : self::url() );
		exit;
	}

	public static function handle_log_clear() {
		self::guard( 'rsft_log_clear' );
		delete_option( RSFT_Settings::LOG );
		self::flash( 'success', __( 'Activity log cleared.', 'manual-exchange-rate-prices' ) );
		self::back( 'log' );
	}

	/* ---- AJAX ---- */

	public static function ajax_preview() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}
		check_ajax_referer( 'rsft_ajax', 'nonce' );
		$amount = RSFT_Settings::sanitize_decimal( isset( $_POST['amount'] ) ? wp_unslash( $_POST['amount'] ) : '', 0, RSFT_Settings::MAX_RATE, true ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$code   = RSFT_Settings::sanitize_code( isset( $_POST['code'] ) ? wp_unslash( $_POST['code'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( '' === $amount ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid amount.', 'manual-exchange-rate-prices' ) ) );
		}
		$v = RSFT_Converter::convert_amount( $amount, $code );
		if ( null === $v ) {
			wp_send_json_error( array( 'message' => __( 'That currency has no usable rate.', 'manual-exchange-rate-prices' ) ) );
		}
		wp_send_json_success( array( 'html' => wp_strip_all_tags( html_entity_decode( wc_price( $v ), ENT_QUOTES, 'UTF-8' ) ) ) );
	}
}

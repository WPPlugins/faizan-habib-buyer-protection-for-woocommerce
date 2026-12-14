<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PBPWC_Frontend {

	const SESSION_KEY = 'pbpwc_selected';

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'woocommerce_init', array( $this, 'init_session_state' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'calculate_protection_fee' ) );

		add_action( 'wp_ajax_pbpwc_toggle_protection', array( $this, 'ajax_toggle_protection' ) );
		add_action( 'wp_ajax_nopriv_pbpwc_toggle_protection', array( $this, 'ajax_toggle_protection' ) );

		add_shortcode( 'premium_buyer_protection', array( $this, 'render_shortcode' ) );
		add_action( 'wp', array( $this, 'register_placement_hooks' ) );
	}

	public function init_session_state() {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}
		$opts = PBPWC_Settings::get_options();
		if ( 'yes' !== $opts['enabled'] ) {
			return;
		}
		if ( WC()->session && ! WC()->session->__isset( self::SESSION_KEY ) ) {
			$default = ( 'yes' === $opts['default_checked'] ) ? 'yes' : 'no';
			WC()->session->set( self::SESSION_KEY, $default );
		}
	}

	private function is_cart_eligible() {
		$opts = PBPWC_Settings::get_options();
		if ( 'yes' !== $opts['enabled'] ) {
			return false;
		}
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return false;
		}
		$min_subtotal = floatval( $opts['min_subtotal'] );
		if ( $min_subtotal > 0 && floatval( WC()->cart->get_subtotal() ) < $min_subtotal ) {
			return false;
		}
		return true;
	}

	private function compute_fee_amount() {
		$opts   = PBPWC_Settings::get_options();
		$amount = floatval( $opts['fee_amount'] );

		if ( 'percent' === $opts['fee_type'] && WC()->cart ) {
			$subtotal = floatval( WC()->cart->get_subtotal() );
			$fee      = ( $subtotal * $amount ) / 100;
			$min_fee  = floatval( $opts['min_fee'] );
			$max_fee  = floatval( $opts['max_fee'] );

			if ( $min_fee > 0 && $fee < $min_fee ) {
				$fee = $min_fee;
			}
			if ( $max_fee > 0 && $fee > $max_fee ) {
				$fee = $max_fee;
			}
			return round( $fee, wc_get_price_decimals() );
		}

		return round( $amount, wc_get_price_decimals() );
	}

	public function register_placement_hooks() {
		$opts = PBPWC_Settings::get_options();
		if ( 'yes' !== $opts['enabled'] ) {
			return;
		}

		$cart_hooks = array(
			'woocommerce_before_cart_totals',
			'woocommerce_after_cart_table',
			'woocommerce_cart_totals_before_order_total',
			'woocommerce_proceed_to_checkout',
		);
		if ( in_array( $opts['cart_position'], $cart_hooks, true ) ) {
			if ( 'woocommerce_cart_totals_before_order_total' === $opts['cart_position'] ) {
				add_action( $opts['cart_position'], array( $this, 'render_table_row_box' ) );
			} else {
				add_action( $opts['cart_position'], array( $this, 'echo_protection_box' ) );
			}
		}

		$checkout_hooks = array(
			'woocommerce_review_order_before_payment',
			'woocommerce_review_order_after_payment',
			'woocommerce_review_order_before_order_total',
			'woocommerce_checkout_after_order_review',
		);
		if ( in_array( $opts['checkout_position'], $checkout_hooks, true ) ) {
			if ( 'woocommerce_review_order_before_order_total' === $opts['checkout_position'] ) {
				add_action( $opts['checkout_position'], array( $this, 'render_table_row_box' ) );
			} else {
				add_action( $opts['checkout_position'], array( $this, 'echo_protection_box' ) );
			}
		}
	}

	public function get_protection_box_html() {
		if ( ! $this->is_cart_eligible() ) {
			return '';
		}

		$opts       = PBPWC_Settings::get_options();
		$is_checked = ( WC()->session && 'yes' === WC()->session->get( self::SESSION_KEY ) );
		$fee_amount = $this->compute_fee_amount();

		ob_start();
		?>
		<div class="pbpwc-protection-box" id="pbpwc-protection-wrapper">
			<div class="pbpwc-protection-header">
				<label class="pbpwc-protection-label" for="pbpwc_buyer_protection_cb">
					<input type="checkbox" id="pbpwc_buyer_protection_cb" <?php checked( $is_checked, true ); ?>>
					<span><?php echo esc_html( $opts['title'] ); ?></span>
				</label>
				<span class="pbpwc-protection-price"><?php echo wp_kses_post( wc_price( $fee_amount ) ); ?></span>
			</div>
			<?php if ( ! empty( $opts['description'] ) ) : ?>
				<div class="pbpwc-protection-body">
					<?php if ( 'yes' === $opts['show_icon'] ) : ?>
						<svg class="pbpwc-protection-icon" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
							<path d="M12 2L4 5V11.09C4 16.14 7.41 20.85 12 22C16.59 20.85 20 16.14 20 11.09V5L12 2ZM10.47 16L6.7 12.23L8.11 10.82L10.47 13.17L15.88 7.76L17.29 9.17L10.47 16Z"/>
						</svg>
					<?php endif; ?>
					<span><?php echo esc_html( $opts['description'] ); ?></span>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public function echo_protection_box() {
		echo $this->get_protection_box_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public function render_table_row_box() {
		$html = $this->get_protection_box_html();
		if ( empty( $html ) ) {
			return;
		}
		echo '<tr class="pbpwc-table-row"><td colspan="2">' . $html . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public function render_shortcode() {
		return $this->get_protection_box_html();
	}

	public function enqueue_frontend_assets() {
		if ( ! is_cart() && ! is_checkout() ) {
			return;
		}

		$opts = PBPWC_Settings::get_options();
		if ( 'yes' !== $opts['enabled'] ) {
			return;
		}

		wp_enqueue_style(
			'pbpwc-frontend-css',
			PBPWC_PLUGIN_URL . 'assets/css/pbpwc-frontend.css',
			array(),
			PBPWC_VERSION
		);

		$custom_css = sprintf(
			':root {
				--pbpwc-bg: %1$s;
				--pbpwc-border-color: %2$s;
				--pbpwc-border-width: %3$dpx;
				--pbpwc-border-radius: %4$dpx;
				--pbpwc-padding-v: %5$dpx;
				--pbpwc-padding-h: %6$dpx;
				--pbpwc-margin-v: %7$dpx;
				--pbpwc-title-color: %8$s;
				--pbpwc-price-color: %9$s;
				--pbpwc-desc-color: %10$s;
				--pbpwc-checkbox-color: %11$s;
				--pbpwc-icon-color: %12$s;
				--pbpwc-title-weight: %13$s;
				--pbpwc-title-size-desktop: %14$spx;
				--pbpwc-title-size-tablet: %15$spx;
				--pbpwc-title-size-mobile: %16$spx;
				--pbpwc-desc-size-desktop: %17$spx;
				--pbpwc-desc-size-tablet: %18$spx;
				--pbpwc-desc-size-mobile: %19$spx;
				--pbpwc-desc-line-height: %20$s;
			}',
			esc_attr( $opts['bg_color'] ),
			esc_attr( $opts['border_color'] ),
			absint( $opts['border_width'] ),
			absint( $opts['border_radius'] ),
			absint( $opts['padding_v'] ),
			absint( $opts['padding_h'] ),
			absint( $opts['margin_v'] ),
			esc_attr( $opts['title_color'] ),
			esc_attr( $opts['price_color'] ),
			esc_attr( $opts['desc_color'] ),
			esc_attr( $opts['checkbox_color'] ),
			esc_attr( $opts['icon_color'] ),
			esc_attr( $opts['title_weight'] ),
			floatval( $opts['title_size_desktop'] ),
			floatval( $opts['title_size_tablet'] ),
			floatval( $opts['title_size_mobile'] ),
			floatval( $opts['desc_size_desktop'] ),
			floatval( $opts['desc_size_tablet'] ),
			floatval( $opts['desc_size_mobile'] ),
			floatval( $opts['desc_line_height'] )
		);

		wp_add_inline_style( 'pbpwc-frontend-css', $custom_css );

		wp_enqueue_script(
			'pbpwc-frontend-js',
			PBPWC_PLUGIN_URL . 'assets/js/pbpwc-frontend.js',
			array( 'jquery' ),
			PBPWC_VERSION,
			true
		);

		$use_auto_cart     = ( is_cart() && 'auto' === $opts['cart_position'] );
		$use_auto_checkout = ( is_checkout() && 'auto' === $opts['checkout_position'] );

		wp_localize_script(
			'pbpwc-frontend-js',
			'pbpwcParams',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'pbpwc_toggle_nonce' ),
				'autoInject'     => ( $use_auto_cart || $use_auto_checkout ) ? 'yes' : 'no',
				'customSelector' => sanitize_text_field( $opts['custom_selector'] ),
				'boxHtml'        => ( $use_auto_cart || $use_auto_checkout ) ? $this->get_protection_box_html() : '',
			)
		);
	}

	public function ajax_toggle_protection() {
		check_ajax_referer( 'pbpwc_toggle_nonce', 'nonce' );

		if ( isset( $_POST['status'] ) && WC()->session ) {
			$raw_status = sanitize_text_field( wp_unslash( $_POST['status'] ) );
			$status     = ( 'yes' === $raw_status ) ? 'yes' : 'no';
			WC()->session->set( self::SESSION_KEY, $status );

			if ( WC()->cart ) {
				WC()->cart->calculate_totals();
			}
		}

		wp_send_json_success(
			array(
				'boxHtml' => $this->get_protection_box_html(),
			)
		);
	}

	public function calculate_protection_fee( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}
		if ( ! $this->is_cart_eligible() ) {
			return;
		}
		if ( WC()->session && 'yes' === WC()->session->get( self::SESSION_KEY ) ) {
			$opts    = PBPWC_Settings::get_options();
			$fee     = $this->compute_fee_amount();
			$taxable = ( 'yes' === $opts['taxable'] );

			if ( $fee > 0 ) {
				$cart->add_fee( $opts['fee_label'], $fee, $taxable );
			}
		}
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PBPWC_Settings {

	const OPTION_KEY = 'pbpwc_options';

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_submenu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PBPWC_PLUGIN_FILE ), array( $this, 'add_plugin_action_links' ) );
	}

	public static function get_defaults() {
		return array(
			'enabled'            => 'yes',
			'default_checked'    => 'yes',
			'title'              => __( 'Premium Buyer Protection', 'premium-buyer-protection-for-woocommerce' ),
			'description'        => __( 'Recommended. Priority support with guaranteed 24h resolution, plus full coverage on your purchase from checkout to delivery. Uncheck to remove.', 'premium-buyer-protection-for-woocommerce' ),
			'fee_label'          => __( 'Premium Buyer Protection', 'premium-buyer-protection-for-woocommerce' ),
			'fee_type'           => 'fixed',
			'fee_amount'         => '2.99',
			'min_fee'            => '0',
			'max_fee'            => '0',
			'min_subtotal'       => '0',
			'taxable'            => 'yes',
			'cart_position'      => 'auto',
			'checkout_position'  => 'auto',
			'custom_selector'    => '',
			'show_icon'          => 'yes',
			'bg_color'           => '#f8fafc',
			'border_color'       => '#e2e8f0',
			'title_color'        => '#0f172a',
			'price_color'        => '#0f172a',
			'desc_color'         => '#475569',
			'checkbox_color'     => '#1d4ed8',
			'icon_color'         => '#16a34a',
			'border_width'       => '1',
			'border_radius'      => '10',
			'padding_v'          => '16',
			'padding_h'          => '18',
			'margin_v'           => '16',
			'title_size_desktop' => '15',
			'title_size_tablet'  => '15',
			'title_size_mobile'  => '14',
			'title_weight'       => '700',
			'desc_size_desktop'  => '13.5',
			'desc_size_tablet'   => '13',
			'desc_size_mobile'   => '12.5',
			'desc_line_height'   => '1.45',
		);
	}

	public static function get_options() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	public static function activate() {
		if ( false === get_option( self::OPTION_KEY ) ) {
			add_option( self::OPTION_KEY, self::get_defaults() );
		}
	}

	public function add_plugin_action_links( $links ) {
		$url  = admin_url( 'admin.php?page=pbpwc-settings' );
		$link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'premium-buyer-protection-for-woocommerce' ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}

	public function add_submenu_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Buyer Protection', 'premium-buyer-protection-for-woocommerce' ),
			__( 'Buyer Protection', 'premium-buyer-protection-for-woocommerce' ),
			'manage_woocommerce',
			'pbpwc-settings',
			array( $this, 'render_settings_page' )
		);
	}

	public function enqueue_admin_assets( $hook ) {
		if ( 'woocommerce_page_pbpwc-settings' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style(
			'pbpwc-admin-css',
			PBPWC_PLUGIN_URL . 'assets/css/pbpwc-admin.css',
			array(),
			PBPWC_VERSION
		);
		wp_enqueue_script(
			'pbpwc-admin-js',
			PBPWC_PLUGIN_URL . 'assets/js/pbpwc-admin.js',
			array( 'jquery', 'wp-color-picker' ),
			PBPWC_VERSION,
			true
		);
	}

	public function register_settings() {
		register_setting(
			'pbpwc_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	public function sanitize_options( $input ) {
		$defaults = self::get_defaults();
		$output   = array();

		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$checkboxes = array( 'enabled', 'default_checked', 'taxable', 'show_icon' );
		foreach ( $checkboxes as $key ) {
			$output[ $key ] = ( isset( $input[ $key ] ) && 'yes' === $input[ $key ] ) ? 'yes' : 'no';
		}

		$output['title']           = isset( $input['title'] ) ? sanitize_text_field( wp_unslash( $input['title'] ) ) : $defaults['title'];
		$output['fee_label']       = isset( $input['fee_label'] ) ? sanitize_text_field( wp_unslash( $input['fee_label'] ) ) : $defaults['fee_label'];
		$output['description']     = isset( $input['description'] ) ? sanitize_textarea_field( wp_unslash( $input['description'] ) ) : $defaults['description'];
		$output['custom_selector'] = isset( $input['custom_selector'] ) ? sanitize_text_field( wp_unslash( $input['custom_selector'] ) ) : '';

		$output['fee_type'] = ( isset( $input['fee_type'] ) && in_array( $input['fee_type'], array( 'fixed', 'percent' ), true ) ) ? $input['fee_type'] : 'fixed';

		$allowed_cart_pos = array(
			'auto',
			'woocommerce_before_cart_totals',
			'woocommerce_after_cart_table',
			'woocommerce_cart_totals_before_order_total',
			'woocommerce_proceed_to_checkout',
			'shortcode',
			'none',
		);
		$output['cart_position'] = ( isset( $input['cart_position'] ) && in_array( $input['cart_position'], $allowed_cart_pos, true ) ) ? $input['cart_position'] : 'auto';

		$allowed_checkout_pos = array(
			'auto',
			'woocommerce_review_order_before_payment',
			'woocommerce_review_order_after_payment',
			'woocommerce_review_order_before_order_total',
			'woocommerce_checkout_after_order_review',
			'shortcode',
			'none',
		);
		$output['checkout_position'] = ( isset( $input['checkout_position'] ) && in_array( $input['checkout_position'], $allowed_checkout_pos, true ) ) ? $input['checkout_position'] : 'auto';

		$floats = array( 'fee_amount', 'min_fee', 'max_fee', 'min_subtotal', 'title_size_desktop', 'title_size_tablet', 'title_size_mobile', 'desc_size_desktop', 'desc_size_tablet', 'desc_size_mobile', 'desc_line_height' );
		foreach ( $floats as $key ) {
			$val            = isset( $input[ $key ] ) ? floatval( $input[ $key ] ) : floatval( $defaults[ $key ] );
			$output[ $key ] = (string) max( 0, $val );
		}

		$ints = array( 'border_width', 'border_radius', 'padding_v', 'padding_h', 'margin_v' );
		foreach ( $ints as $key ) {
			$val            = isset( $input[ $key ] ) ? absint( $input[ $key ] ) : absint( $defaults[ $key ] );
			$output[ $key ] = (string) $val;
		}

		$allowed_weights        = array( '400', '500', '600', '700', '800' );
		$output['title_weight'] = ( isset( $input['title_weight'] ) && in_array( $input['title_weight'], $allowed_weights, true ) ) ? $input['title_weight'] : '700';

		$colors = array( 'bg_color', 'border_color', 'title_color', 'price_color', 'desc_color', 'checkbox_color', 'icon_color' );
		foreach ( $colors as $key ) {
			$hex            = isset( $input[ $key ] ) ? sanitize_hex_color( wp_unslash( $input[ $key ] ) ) : '';
			$output[ $key ] = ! empty( $hex ) ? $hex : $defaults[ $key ];
		}

		return $output;
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$opts = self::get_options();
		$name = self::OPTION_KEY;
		?>
		<div class="wrap pbpwc-admin-wrap">
			<h1><?php esc_html_e( 'Premium Buyer Protection Settings', 'premium-buyer-protection-for-woocommerce' ); ?></h1>
			<p class="description">
				<?php
				printf(
					/* translators: %s: Shortcode tag */
					esc_html__( 'Configure your Cart & Checkout buyer protection box. Use shortcode %s anywhere if manual placement is selected.', 'premium-buyer-protection-for-woocommerce' ),
					'<code>[premium_buyer_protection]</code>'
				);
				?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'pbpwc_settings_group' ); ?>

				<div class="pbpwc-card">
					<h2><?php esc_html_e( '1. General & Pricing Rules', 'premium-buyer-protection-for-woocommerce' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Protection Box', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="yes" <?php checked( $opts['enabled'], 'yes' ); ?>>
									<?php esc_html_e( 'Show buyer protection on Cart and Checkout', 'premium-buyer-protection-for-woocommerce' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Checked by Default', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[default_checked]" value="yes" <?php checked( $opts['default_checked'], 'yes' ); ?>>
									<?php esc_html_e( 'Pre-select protection automatically for new sessions', 'premium-buyer-protection-for-woocommerce' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Fee Type', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td>
								<select name="<?php echo esc_attr( $name ); ?>[fee_type]" id="pbpwc_fee_type">
									<option value="fixed" <?php selected( $opts['fee_type'], 'fixed' ); ?>><?php esc_html_e( 'Fixed Amount', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="percent" <?php selected( $opts['fee_type'], 'percent' ); ?>><?php esc_html_e( 'Percentage of Cart Subtotal (%)', 'premium-buyer-protection-for-woocommerce' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pbpwc_fee_amount"><?php esc_html_e( 'Fee Amount / Percentage', 'premium-buyer-protection-for-woocommerce' ); ?></label></th>
							<td>
								<input type="number" step="0.01" min="0" id="pbpwc_fee_amount" name="<?php echo esc_attr( $name ); ?>[fee_amount]" value="<?php echo esc_attr( $opts['fee_amount'] ); ?>" class="small-text">
								<p class="description"><?php esc_html_e( 'Enter the fixed currency amount (e.g. 2.99) or percentage value (e.g. 5 for 5%).', 'premium-buyer-protection-for-woocommerce' ); ?></p>
							</td>
						</tr>
						<tr class="pbpwc-percent-only">
							<th scope="row"><?php esc_html_e( 'Percentage Min / Max Cap', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td>
								<label><?php esc_html_e( 'Min:', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" step="0.01" min="0" name="<?php echo esc_attr( $name ); ?>[min_fee]" value="<?php echo esc_attr( $opts['min_fee'] ); ?>" class="small-text">
								</label>
								&nbsp;&nbsp;
								<label><?php esc_html_e( 'Max (0 = no cap):', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" step="0.01" min="0" name="<?php echo esc_attr( $name ); ?>[max_fee]" value="<?php echo esc_attr( $opts['max_fee'] ); ?>" class="small-text">
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pbpwc_min_subtotal"><?php esc_html_e( 'Minimum Cart Subtotal', 'premium-buyer-protection-for-woocommerce' ); ?></label></th>
							<td>
								<input type="number" step="0.01" min="0" id="pbpwc_min_subtotal" name="<?php echo esc_attr( $name ); ?>[min_subtotal]" value="<?php echo esc_attr( $opts['min_subtotal'] ); ?>" class="small-text">
								<p class="description"><?php esc_html_e( 'Hide protection box if cart subtotal is below this value (0 = always show).', 'premium-buyer-protection-for-woocommerce' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Taxable Fee', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[taxable]" value="yes" <?php checked( $opts['taxable'], 'yes' ); ?>>
									<?php esc_html_e( 'Apply standard WooCommerce tax rules to this fee', 'premium-buyer-protection-for-woocommerce' ); ?>
								</label>
							</td>
						</tr>
					</table>
				</div>

				<div class="pbpwc-card">
					<h2><?php esc_html_e( '2. Content & Labels', 'premium-buyer-protection-for-woocommerce' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="pbpwc_title"><?php esc_html_e( 'Box Heading', 'premium-buyer-protection-for-woocommerce' ); ?></label></th>
							<td><input type="text" id="pbpwc_title" name="<?php echo esc_attr( $name ); ?>[title]" value="<?php echo esc_attr( $opts['title'] ); ?>" class="regular-text"></td>
						</tr>
						<tr>
							<th scope="row"><label for="pbpwc_fee_label"><?php esc_html_e( 'Order Totals Line Label', 'premium-buyer-protection-for-woocommerce' ); ?></label></th>
							<td><input type="text" id="pbpwc_fee_label" name="<?php echo esc_attr( $name ); ?>[fee_label]" value="<?php echo esc_attr( $opts['fee_label'] ); ?>" class="regular-text"></td>
						</tr>
						<tr>
							<th scope="row"><label for="pbpwc_description"><?php esc_html_e( 'Description Text', 'premium-buyer-protection-for-woocommerce' ); ?></label></th>
							<td><textarea id="pbpwc_description" name="<?php echo esc_attr( $name ); ?>[description]" rows="3" class="large-text"><?php echo esc_textarea( $opts['description'] ); ?></textarea></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Shield Checkmark Icon', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[show_icon]" value="yes" <?php checked( $opts['show_icon'], 'yes' ); ?>>
									<?php esc_html_e( 'Display shield icon next to description', 'premium-buyer-protection-for-woocommerce' ); ?>
								</label>
							</td>
						</tr>
					</table>
				</div>

				<div class="pbpwc-card">
					<h2><?php esc_html_e( '3. Box Position & Shortcode', 'premium-buyer-protection-for-woocommerce' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="pbpwc_cart_position"><?php esc_html_e( 'Cart Page Position', 'premium-buyer-protection-for-woocommerce' ); ?></label></th>
							<td>
								<select id="pbpwc_cart_position" name="<?php echo esc_attr( $name ); ?>[cart_position]">
									<option value="auto" <?php selected( $opts['cart_position'], 'auto' ); ?>><?php esc_html_e( 'Auto Universal (Works on Classic & Block Cart)', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="woocommerce_before_cart_totals" <?php selected( $opts['cart_position'], 'woocommerce_before_cart_totals' ); ?>><?php esc_html_e( 'Before Cart Totals', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="woocommerce_after_cart_table" <?php selected( $opts['cart_position'], 'woocommerce_after_cart_table' ); ?>><?php esc_html_e( 'After Cart Table', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="woocommerce_cart_totals_before_order_total" <?php selected( $opts['cart_position'], 'woocommerce_cart_totals_before_order_total' ); ?>><?php esc_html_e( 'Inside Totals Table (Before Total)', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="woocommerce_proceed_to_checkout" <?php selected( $opts['cart_position'], 'woocommerce_proceed_to_checkout' ); ?>><?php esc_html_e( 'Above Proceed to Checkout Button', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="shortcode" <?php selected( $opts['cart_position'], 'shortcode' ); ?>><?php esc_html_e( 'Manual Shortcode [premium_buyer_protection]', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="none" <?php selected( $opts['cart_position'], 'none' ); ?>><?php esc_html_e( 'Hide on Cart Page', 'premium-buyer-protection-for-woocommerce' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pbpwc_checkout_position"><?php esc_html_e( 'Checkout Page Position', 'premium-buyer-protection-for-woocommerce' ); ?></label></th>
							<td>
								<select id="pbpwc_checkout_position" name="<?php echo esc_attr( $name ); ?>[checkout_position]">
									<option value="auto" <?php selected( $opts['checkout_position'], 'auto' ); ?>><?php esc_html_e( 'Auto Universal (Works on Classic & Block Checkout)', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="woocommerce_review_order_before_payment" <?php selected( $opts['checkout_position'], 'woocommerce_review_order_before_payment' ); ?>><?php esc_html_e( 'Before Payment Methods', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="woocommerce_review_order_after_payment" <?php selected( $opts['checkout_position'], 'woocommerce_review_order_after_payment' ); ?>><?php esc_html_e( 'After Payment Methods', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="woocommerce_review_order_before_order_total" <?php selected( $opts['checkout_position'], 'woocommerce_review_order_before_order_total' ); ?>><?php esc_html_e( 'Inside Order Review (Before Total)', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="woocommerce_checkout_after_order_review" <?php selected( $opts['checkout_position'], 'woocommerce_checkout_after_order_review' ); ?>><?php esc_html_e( 'After Order Review Section', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="shortcode" <?php selected( $opts['checkout_position'], 'shortcode' ); ?>><?php esc_html_e( 'Manual Shortcode [premium_buyer_protection]', 'premium-buyer-protection-for-woocommerce' ); ?></option>
									<option value="none" <?php selected( $opts['checkout_position'], 'none' ); ?>><?php esc_html_e( 'Hide on Checkout Page', 'premium-buyer-protection-for-woocommerce' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pbpwc_custom_selector"><?php esc_html_e( 'Custom CSS Selector (Optional)', 'premium-buyer-protection-for-woocommerce' ); ?></label></th>
							<td>
								<input type="text" id="pbpwc_custom_selector" name="<?php echo esc_attr( $name ); ?>[custom_selector]" value="<?php echo esc_attr( $opts['custom_selector'] ); ?>" class="regular-text" placeholder=".my-custom-checkout-sidebar">
								<p class="description"><?php esc_html_e( 'Overrides Auto Universal target selector if provided.', 'premium-buyer-protection-for-woocommerce' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="pbpwc-card">
					<h2><?php esc_html_e( '4. Responsive Typography (Desktop, Tablet, Mobile)', 'premium-buyer-protection-for-woocommerce' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Heading & Price Font Size (px)', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td>
								<label><?php esc_html_e( 'Desktop:', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" step="0.5" min="10" max="40" name="<?php echo esc_attr( $name ); ?>[title_size_desktop]" value="<?php echo esc_attr( $opts['title_size_desktop'] ); ?>" class="small-text">
								</label>&nbsp;&nbsp;
								<label><?php esc_html_e( 'Tablet (≤1024px):', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" step="0.5" min="10" max="40" name="<?php echo esc_attr( $name ); ?>[title_size_tablet]" value="<?php echo esc_attr( $opts['title_size_tablet'] ); ?>" class="small-text">
								</label>&nbsp;&nbsp;
								<label><?php esc_html_e( 'Mobile (≤767px):', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" step="0.5" min="10" max="40" name="<?php echo esc_attr( $name ); ?>[title_size_mobile]" value="<?php echo esc_attr( $opts['title_size_mobile'] ); ?>" class="small-text">
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pbpwc_title_weight"><?php esc_html_e( 'Heading Font Weight', 'premium-buyer-protection-for-woocommerce' ); ?></label></th>
							<td>
								<select id="pbpwc_title_weight" name="<?php echo esc_attr( $name ); ?>[title_weight]">
									<option value="400" <?php selected( $opts['title_weight'], '400' ); ?>>400 (Normal)</option>
									<option value="500" <?php selected( $opts['title_weight'], '500' ); ?>>500 (Medium)</option>
									<option value="600" <?php selected( $opts['title_weight'], '600' ); ?>>600 (Semi-Bold)</option>
									<option value="700" <?php selected( $opts['title_weight'], '700' ); ?>>700 (Bold)</option>
									<option value="800" <?php selected( $opts['title_weight'], '800' ); ?>>800 (Extra-Bold)</option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Description Font Size (px)', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td>
								<label><?php esc_html_e( 'Desktop:', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" step="0.5" min="10" max="32" name="<?php echo esc_attr( $name ); ?>[desc_size_desktop]" value="<?php echo esc_attr( $opts['desc_size_desktop'] ); ?>" class="small-text">
								</label>&nbsp;&nbsp;
								<label><?php esc_html_e( 'Tablet (≤1024px):', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" step="0.5" min="10" max="32" name="<?php echo esc_attr( $name ); ?>[desc_size_tablet]" value="<?php echo esc_attr( $opts['desc_size_tablet'] ); ?>" class="small-text">
								</label>&nbsp;&nbsp;
								<label><?php esc_html_e( 'Mobile (≤767px):', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" step="0.5" min="10" max="32" name="<?php echo esc_attr( $name ); ?>[desc_size_mobile]" value="<?php echo esc_attr( $opts['desc_size_mobile'] ); ?>" class="small-text">
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pbpwc_desc_line_height"><?php esc_html_e( 'Description Line Height', 'premium-buyer-protection-for-woocommerce' ); ?></label></th>
							<td>
								<input type="number" step="0.05" min="1" max="2.5" id="pbpwc_desc_line_height" name="<?php echo esc_attr( $name ); ?>[desc_line_height]" value="<?php echo esc_attr( $opts['desc_line_height'] ); ?>" class="small-text">
							</td>
						</tr>
					</table>
				</div>

				<div class="pbpwc-card">
					<h2><?php esc_html_e( '5. Colors & Box Styling', 'premium-buyer-protection-for-woocommerce' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Background Color', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td><input type="text" class="pbpwc-color-picker" name="<?php echo esc_attr( $name ); ?>[bg_color]" value="<?php echo esc_attr( $opts['bg_color'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Border Color', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td><input type="text" class="pbpwc-color-picker" name="<?php echo esc_attr( $name ); ?>[border_color]" value="<?php echo esc_attr( $opts['border_color'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Heading Color', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td><input type="text" class="pbpwc-color-picker" name="<?php echo esc_attr( $name ); ?>[title_color]" value="<?php echo esc_attr( $opts['title_color'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Price Color', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td><input type="text" class="pbpwc-color-picker" name="<?php echo esc_attr( $name ); ?>[price_color]" value="<?php echo esc_attr( $opts['price_color'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Description Color', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td><input type="text" class="pbpwc-color-picker" name="<?php echo esc_attr( $name ); ?>[desc_color]" value="<?php echo esc_attr( $opts['desc_color'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Checkbox Accent Color', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td><input type="text" class="pbpwc-color-picker" name="<?php echo esc_attr( $name ); ?>[checkbox_color]" value="<?php echo esc_attr( $opts['checkbox_color'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Shield Icon Color', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td><input type="text" class="pbpwc-color-picker" name="<?php echo esc_attr( $name ); ?>[icon_color]" value="<?php echo esc_attr( $opts['icon_color'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Border Width & Radius (px)', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td>
								<label><?php esc_html_e( 'Border Width:', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" min="0" max="10" name="<?php echo esc_attr( $name ); ?>[border_width]" value="<?php echo esc_attr( $opts['border_width'] ); ?>" class="small-text">
								</label>&nbsp;&nbsp;
								<label><?php esc_html_e( 'Corner Radius:', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" min="0" max="50" name="<?php echo esc_attr( $name ); ?>[border_radius]" value="<?php echo esc_attr( $opts['border_radius'] ); ?>" class="small-text">
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Padding & Margin (px)', 'premium-buyer-protection-for-woocommerce' ); ?></th>
							<td>
								<label><?php esc_html_e( 'Padding Top/Bottom:', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" min="0" max="60" name="<?php echo esc_attr( $name ); ?>[padding_v]" value="<?php echo esc_attr( $opts['padding_v'] ); ?>" class="small-text">
								</label>&nbsp;&nbsp;
								<label><?php esc_html_e( 'Padding Left/Right:', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" min="0" max="60" name="<?php echo esc_attr( $name ); ?>[padding_h]" value="<?php echo esc_attr( $opts['padding_h'] ); ?>" class="small-text">
								</label>&nbsp;&nbsp;
								<label><?php esc_html_e( 'Vertical Margin:', 'premium-buyer-protection-for-woocommerce' ); ?>
									<input type="number" min="0" max="60" name="<?php echo esc_attr( $name ); ?>[margin_v]" value="<?php echo esc_attr( $opts['margin_v'] ); ?>" class="small-text">
								</label>
							</td>
						</tr>
					</table>
				</div>

				<?php submit_button( __( 'Save Settings', 'premium-buyer-protection-for-woocommerce' ) ); ?>
			</form>
		</div>
		<?php
	}
}

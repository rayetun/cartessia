<?php
/**
 * Admin settings shell.
 *
 * Cartessia is configured mostly per-block in the editor, so the admin page is
 * intentionally light in v1.0.0: an overview screen plus the extension point
 * ("cartessia_settings_tabs") a future Pro add-on hooks its tab into. No form is
 * processed here yet, which keeps the surface free of nonce/capability risk.
 *
 * @package Cartessia
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Cartessia admin screen.
 */
final class Cartessia_Settings {

	const MENU_SLUG = 'cartessia';

	/**
	 * Singleton instance.
	 *
	 * @var Cartessia_Settings|null
	 */
	private static $instance = null;

	/**
	 * Retrieve the singleton instance.
	 *
	 * @return Cartessia_Settings
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		// The page is for shop managers, so saving it must be too.
		add_filter( 'option_page_capability_cartessia_settings', array( __CLASS__, 'capability' ) );
	}

	/**
	 * Capability needed to save Cartessia's settings.
	 *
	 * @return string
	 */
	public static function capability() {
		return 'manage_woocommerce';
	}

	/**
	 * Register the cartessia_settings option.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'cartessia_settings',
			'cartessia_settings',
			array(
				'type'              => 'object',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Keep only known settings, as booleans.
	 *
	 * @param mixed $value Submitted value.
	 * @return array<string,bool>
	 */
	public static function sanitize( $value ) {
		$value = is_array( $value ) ? $value : array();
		return array(
			'shop_swatches' => ! empty( $value['shop_swatches'] ),
		);
	}

	/**
	 * Register the Cartessia submenu under WooCommerce.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Cartessia', 'cartessia' ),
			__( 'Cartessia', 'cartessia' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render the settings/overview page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		/**
		 * Filter the Cartessia settings tabs.
		 *
		 * Registration point for a future Pro add-on. Each tab is
		 * array( 'label' => string, 'callback' => callable ).
		 *
		 * @param array<string,array<string,mixed>> $tabs Registered tabs.
		 */
		$tabs = apply_filters( 'cartessia_settings_tabs', array() );

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Cartessia — Accessible Product Blocks for WooCommerce', 'cartessia' ) . '</h1>';
		echo '<p>' . esc_html__( 'Add Cartessia blocks — Variation Swatches, Quick View, Live Product Customizer, Delivery Date Picker, and Wishlist — from the block inserter on any product or shop template. Every block is keyboard and screen-reader accessible out of the box.', 'cartessia' ) . '</p>';

		$settings = get_option( 'cartessia_settings', array() );
		$shop     = is_array( $settings ) && ! empty( $settings['shop_swatches'] );
		echo '<form method="post" action="options.php">';
		settings_fields( 'cartessia_settings' );
		echo '<h2>' . esc_html__( 'Shop pages', 'cartessia' ) . '</h2>';
		echo '<table class="form-table" role="presentation"><tr><th scope="row">' . esc_html__( 'Swatches on product cards', 'cartessia' ) . '</th><td>';
		echo '<label for="cartessia-shop-swatches"><input type="checkbox" id="cartessia-shop-swatches" name="cartessia_settings[shop_swatches]" value="1"' . checked( $shop, true, false ) . ' /> ';
		echo esc_html__( 'Show variation swatches on shop and category pages', 'cartessia' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'For classic themes. Each product card shows its colour (or first) attribute, and choosing a swatch shows that variation’s image. With a block theme, add the Variation Swatches block to the Product Template instead.', 'cartessia' ) . '</p>';
		echo '</td></tr></table>';
		submit_button();
		echo '</form>';

		if ( ! empty( $tabs ) ) {
			foreach ( $tabs as $tab ) {
				if ( isset( $tab['callback'] ) && is_callable( $tab['callback'] ) ) {
					call_user_func( $tab['callback'] );
				}
			}
		}

		echo '</div>';
	}
}

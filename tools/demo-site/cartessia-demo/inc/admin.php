<?php
/**
 * Tools → Cartessia demo: build the site, rebuild pages only, see held mail.
 *
 * @package CartessiaDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	static function () {
		add_management_page( 'Cartessia demo', 'Cartessia demo', 'manage_options', 'cartessia-demo', 'cartessia_demo_admin_page' );
	}
);

/**
 * Render the Tools screen and handle its two buttons.
 *
 * @return void
 */
function cartessia_demo_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$result = null;
	if ( isset( $_POST['cartessia_demo_action'] ) && check_admin_referer( 'cartessia_demo_build' ) ) {
		update_option( 'cartessia_demo_public', empty( $_POST['cartessia_demo_public'] ) ? 'no' : 'yes' );
		$everything = 'everything' === sanitize_key( wp_unslash( $_POST['cartessia_demo_action'] ) );
		$result     = cartessia_demo_build( $everything );
	}
	$built = (int) get_option( 'cartessia_demo_built', 0 );
	?>
	<div class="wrap">
		<h1>Cartessia demo</h1>
		<?php if ( is_array( $result ) && isset( $result['error'] ) ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $result['error'] ); ?></p></div>
		<?php elseif ( is_array( $result ) ) : ?>
			<div class="notice notice-success"><p>
				Built. <a href="<?php echo esc_url( home_url( '/' ) ); ?>">View the site</a>.
				<?php echo esc_html( sprintf( '%d articles written.', (int) $result['articles'] ) ); ?>
			</p></div>
		<?php endif; ?>

		<p>Builds the demo store and its pages from Cartessia's real blocks. Safe to run again: products are found by SKU and pages by slug, and header, footer and templates are only replaced while they are this plugin's own.</p>

		<form method="post">
			<?php wp_nonce_field( 'cartessia_demo_build' ); ?>
			<p><label><input type="checkbox" name="cartessia_demo_public" value="1" <?php checked( cartessia_demo_is_public() ); ?>> This is the public demo site (shows the blog and "Get it free" buttons instead of "Edit this page")</label></p>
			<p>
				<button class="button button-primary" name="cartessia_demo_action" value="everything">Build everything</button>
				<button class="button" name="cartessia_demo_action" value="pages">Rebuild pages, header, footer and articles only</button>
			</p>
		</form>

		<h2>Status</h2>
		<ul>
			<li>Last build: <?php echo $built ? esc_html( wp_date( 'j M Y, H:i', $built ) ) : 'never'; ?></li>
			<li>Emails held (never sent): <?php echo esc_html( (string) (int) get_option( 'cartessia_demo_mail_held', 0 ) ); ?></li>
			<li>Checkout: turned off on this site.</li>
		</ul>
	</div>
	<?php
}

<?php
/**
 * What a screen's last form did, said once at the top of the screen as a status, as the Catalogue check says its own
 * (COH-D-14, D-2366): in WordPress's error notice where it failed, its success notice where it did not.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var string $notice The words; empty for none.
 * @var bool   $failed Whether the form failed.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( '' !== $notice ) : ?>
	<div class="notice <?php echo $failed ? 'notice-error' : 'notice-success'; ?>" role="status"><p><?php echo esc_html( $notice ); ?></p></div>
<?php endif; ?>

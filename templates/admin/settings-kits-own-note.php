<?php
/**
 * What a kit that sets its own features means, and how to put it back on the shop's defaults: read by the card of
 * 1.14.0 (`settings-kits-differ.php`) and the list 1.13.0 draws during an update (`settings-kits-own.php`), so the
 * sentence is written once.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p><?php esc_html_e( 'The shop\'s defaults do not reach these features. To put every feature of a kit on them, tick Use the shop\'s defaults in the Layout card of its Build tab, then update the kit. To put one feature on them, choose Shop default for it.', 'creative-skateboard-builder' ); ?></p>

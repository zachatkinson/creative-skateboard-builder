<?php
/**
 * The confirmations of the shopper's own graphic, fields of the form they are in: the review's Add to cart (A3,
 * D-2204) and, from 1.13.0, deck-alone mode's Add this deck to cart (#374, D-3814). One partial, so both ask alike.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<?php
// The confirmations, in words, where a graphic of the shopper's own is placed (A3, D-2204): fields of this form,
// so they go with the build with or without the script, and the server checks each. Shut, and so none sent or
// required, where there is no graphic.
?>
<fieldset class="cbuild-proof__confirm" data-wp-bind--hidden="!state.view.proof.shown" data-wp-bind--disabled="!state.view.proof.shown">
	<legend class="cbuild-proof__legend"><?php esc_html_e( 'Before you add your own graphic', 'creative-skateboard-builder' ); ?></legend>
	<label class="cbuild-proof__check"><input type="checkbox" value="1" required data-wp-bind--name="state.view.proof.fields.proof"> <?php esc_html_e( 'I checked the proof: where my graphic sits, what the cut line trims and how white prints.', 'creative-skateboard-builder' ); ?></label>
	<label class="cbuild-proof__check"><input type="checkbox" value="1" required data-wp-bind--name="state.view.proof.fields.rights"> <?php esc_html_e( 'I own this graphic, or I have permission to print it.', 'creative-skateboard-builder' ); ?></label>
	<?php // From 1.11.0 the third, only where the graphic may print a little soft: shut, so neither sent nor required, where it prints sharp (#323, D-3171, D-3182). ?>
	<label class="cbuild-proof__check" data-wp-bind--hidden="!state.view.proof.soft"><input type="checkbox" value="1" required data-wp-bind--disabled="!state.view.proof.soft" data-wp-bind--name="state.view.proof.fields.soft"> <?php esc_html_e( 'I have seen that this image may print a little soft, and I want it printed as it is.', 'creative-skateboard-builder' ); ?></label>
</fieldset>

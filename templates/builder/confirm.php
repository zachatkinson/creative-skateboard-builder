<?php
/**
 * The confirmation of the shopper's own graphic, a field of the form it is in: the review's Add to cart (A3, D-2204)
 * and, from 1.13.0, deck-alone mode's Add this deck to cart (#374, D-3814). One partial, so both ask alike. From 1.16.0
 * one box in place of up to three, last before the add button (#442, D-4270).
 *
 * @var string|null $cbuild_confirm_id The box's ID: the review's, which its error summary links to, where unset.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$cbuild_confirm_id = $cbuild_confirm_id ?? \CreativeBranding\SkateboardBuilder\Front\BuilderView\ConfirmAsked::BOX;
?>
<?php
// The confirmation, in words, where a graphic of the shopper's own is placed (A3, D-2204): a field of this form, so it
// goes with the build with or without the script, and the server checks it. Shut, and so not sent or required, where
// there is no graphic.
?>
<fieldset class="cbuild-proof__confirm" data-wp-bind--hidden="!state.view.proof.shown" data-wp-bind--disabled="!state.view.proof.shown">
	<?php // One sentence shows, each whole: in the soft band the one that says it may print a little soft, and `soft` goes with the box, so the server knows which was ticked (#323, #442, D-4270). ?>
	<label class="cbuild-proof__check"><input id="<?php echo esc_attr( $cbuild_confirm_id ); ?>" type="checkbox" value="1" required data-wp-bind--name="state.view.proof.fields.proof"> <span data-wp-bind--hidden="state.view.proof.soft"><?php esc_html_e( 'I\'ve checked how my graphic prints (placement, cut line and how white prints) and I own it or have permission to print it.', 'creative-skateboard-builder' ); ?></span><span data-wp-bind--hidden="!state.view.proof.soft"><?php esc_html_e( 'I\'ve checked how my graphic prints (placement, cut line and how white prints), I know it may print a little soft, and I own it or have permission to print it.', 'creative-skateboard-builder' ); ?></span></label>
	<input type="hidden" value="1" data-wp-bind--disabled="!state.view.proof.soft" data-wp-bind--name="state.view.proof.fields.soft">
</fieldset>

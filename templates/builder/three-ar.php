<?php
/**
 * See it at real size (1.6.0, M16): the board in the room, from the open 3D view, on a device whose own test says it
 * can (D-903). Only where the kit offers it (`view.three.ar`, D-910); without a script, or until the device has said
 * yes and the first model is ready, the button keeps its place unseen, so nothing on the page moves when it shows. It
 * stays unseen while a plugin veils the canvas, whose model would show the part sharp (N2, D-1045).
 *
 * The button carries words, not Apple's AR glyph (D-912). On an Apple device it clicks the hidden anchor beside it,
 * `rel="ar"` holding one image, the form Quick Look opens from (D-902); the store points the anchor at the model and
 * never builds markup. The note says the camera's picture stays on the device (D-913), and that the deck is plain where
 * its graphic is on another site (D-905); the 3D view's own note, just above, says where usual sizes stand in (D-912,
 * amended). The camera's line and the desktop's share one place, and the store shows one, so the view's rows don't move
 * as it opens. Where no pointer is coarse, as on a Mac, Quick Look opens no camera, and the stylesheet shows the
 * model's line in the camera's place, as the 3D view's keys line is chosen (the options audit's W6, D-1074). Where the shopper declined the camera, the note says to allow it, and the button stays (D-1072). Where AR
 * fails on the device, one line says so. On a desktop with no AR the button opens a dialog with
 * the build's link as a QR code for a phone, and Copy link (D-1046).
 *
 * Where the device offers WebXR, the session shows the overlay below over the camera (D-906, D-907): the instruction,
 * a live region saying where to point and that the board is placed, Turn left, Turn right and Exit. The browser shows
 * it only while the session runs (`:xr-overlay`); the store toggles its words and never writes them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

if ( true !== ( $shown['view']['three']['ar'] ?? false ) ) {
	return;
}
// Where the kit leaves the build's link out, the code holds the builder page with no build in it (D-1046), so the
// words say the phone opens the builder, never this build (F3, D-1851). The kit's switch doesn't change in a visit.
$cbuild_shares = false !== ( $shown['view']['review']['shares'] ?? true );
?>
<div class="cbuild-3d__ar" data-wp-class--cbuild-3d__ar--ready="state.arShown">
	<button class="cbuild-button cbuild-3d__ar-button" type="button" aria-describedby="cbuild-3d-ar-note" data-wp-bind--aria-disabled="state.ar.busy" data-wp-on--click="actions.ar"><?php esc_html_e( 'See it at real size', 'creative-skateboard-builder' ); ?></button>
	<p class="cbuild-3d__ar-note" id="cbuild-3d-ar-note"><span class="cbuild-3d__ar-says"><span class="cbuild-3d__ar-camera" data-wp-class--cbuild-3d__ar-unsaid="state.ar.desk"><?php esc_html_e( 'Opens your camera to place the board in the room. Nothing leaves your device.', 'creative-skateboard-builder' ); ?></span><span class="cbuild-3d__ar-model" data-wp-class--cbuild-3d__ar-unsaid="state.ar.desk"><?php esc_html_e( 'Opens the board as a 3D model at its real size. Nothing leaves your device.', 'creative-skateboard-builder' ); ?></span><span class="cbuild-3d__ar-unsaid" data-wp-class--cbuild-3d__ar-unsaid="!state.ar.desk"><?php $cbuild_shares ? esc_html_e( 'Shows a code to open this build on your phone.', 'creative-skateboard-builder' ) : esc_html_e( 'Shows a code to open the builder on your phone.', 'creative-skateboard-builder' ); ?></span></span> <span hidden data-wp-bind--hidden="!state.ar.plain"><?php esc_html_e( 'The graphic isn\'t shown at real size, as its image is on another site.', 'creative-skateboard-builder' ); ?></span> <span class="cbuild-3d__ar-denied" hidden data-wp-bind--hidden="!state.ar.denied"><?php esc_html_e( 'Allow this site to use the camera to see the board at real size, then try again.', 'creative-skateboard-builder' ); ?></span><?php // Said once in the status by a press while the board is being made, never shown (D-2011). ?><span class="cbuild-3d__ar-busy" hidden><?php esc_html_e( 'Getting the board ready.', 'creative-skateboard-builder' ); ?></span></p>
	<?php // Quick Look opens from an anchor whose one child is an image (D-902): a blank one, drawn nowhere. ?>
	<?php // On a desktop, the build's link as a QR code for a phone (D-1046): the code is an image the store points at, and the dialog closes by its own form. Its styles are a stylesheet of their own, held inert in the template beside it, whose link the 3D view's chunk puts in the page once a desktop is offered the dialog, so the builder's blocking styles hold none of them and the first paint asks for nothing more (F2-4, D-3979). ?>
	<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- inert in a template, linked by the 3D view's chunk only when a desktop is offered the dialog; an enqueued style would load at every first paint (D-3979). ?>
	<template class="cbuild-3d__qr-styles"><link rel="stylesheet" href="<?php echo esc_url( CBUILD_URL . 'build/builder/qr-dialog.css?ver=' . CBUILD_VERSION ); ?>" data-cbuild-qr></template>
	<dialog class="cbuild-3d__qr" aria-labelledby="cbuild-3d-qr-heading">
		<h3 class="cbuild-3d__qr-heading" id="cbuild-3d-qr-heading"><?php esc_html_e( 'See it at real size on your phone', 'creative-skateboard-builder' ); ?></h3>
		<p><?php $cbuild_shares ? esc_html_e( 'Scan with your phone to see this board at real size.', 'creative-skateboard-builder' ) : esc_html_e( 'Scan with your phone to open the builder there, then build your board to see it at real size.', 'creative-skateboard-builder' ); ?></p>
		<img class="cbuild-3d__qr-code" alt="<?php $cbuild_shares ? esc_attr_e( 'A QR code for this build\'s link', 'creative-skateboard-builder' ) : esc_attr_e( 'A QR code for the builder\'s link', 'creative-skateboard-builder' ); ?>" width="200" height="200" hidden data-wp-bind--hidden="!state.ar.qr" data-wp-bind--src="state.ar.qr">
		<p class="cbuild-3d__qr-share">
			<label for="cbuild-3d-qr-link"><?php $cbuild_shares ? esc_html_e( 'Link to this build', 'creative-skateboard-builder' ) : esc_html_e( 'Link to the builder', 'creative-skateboard-builder' ); ?></label>
			<input class="cbuild-3d__qr-link" id="cbuild-3d-qr-link" type="url" dir="ltr" readonly data-wp-bind--value="state.ar.link">
			<button class="cbuild-button" type="button" data-wp-on--click="actions.arCopy"><?php esc_html_e( 'Copy link', 'creative-skateboard-builder' ); ?></button>
		</p>
		<?php // The dialog's own status: a modal dialog makes the builder's status, outside it, inert (D-1073). ?>
		<p class="cbuild-3d__qr-said" role="status" data-wp-text="state.ar.copied"></p>
		<form method="dialog"><button class="cbuild-button" type="submit"><?php esc_html_e( 'Close', 'creative-skateboard-builder' ); ?></button></form>
	</dialog>
	<?php // WebXR's overlay (D-906, D-907): shown by the browser only while the session runs. ?>
	<div class="cbuild-3d__ar-overlay">
		<p class="cbuild-3d__ar-tip" tabindex="-1"><?php esc_html_e( 'Tap the floor to place the board. Drag or use the Turn buttons to turn it.', 'creative-skateboard-builder' ); ?></p>
		<p class="cbuild-3d__ar-live" role="status"><span hidden data-wp-bind--hidden="!state.arPointing"><?php esc_html_e( 'Point your phone at the floor.', 'creative-skateboard-builder' ); ?></span><span hidden data-wp-bind--hidden="!state.arPlaced"><?php esc_html_e( 'The board is placed at real size.', 'creative-skateboard-builder' ); ?></span></p>
		<p class="cbuild-3d__ar-controls">
			<button class="cbuild-button" type="button" data-wp-on--click="actions.arTurnLeft"><?php esc_html_e( 'Turn left', 'creative-skateboard-builder' ); ?></button>
			<button class="cbuild-button" type="button" data-wp-on--click="actions.arTurnRight"><?php esc_html_e( 'Turn right', 'creative-skateboard-builder' ); ?></button>
			<button class="cbuild-button" type="button" data-wp-on--click="actions.arExit"><?php esc_html_e( 'Exit', 'creative-skateboard-builder' ); ?></button>
		</p>
	</div>
	<a class="cbuild-3d__ar-anchor" id="cbuild-3d-ar-anchor" rel="ar" hidden><img alt="" width="1" height="1" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw=="></a>
</div>
<p class="cbuild-3d__ar-failed" hidden data-wp-bind--hidden="!state.ar.failed"><?php esc_html_e( 'The board can\'t be shown at real size on this device.', 'creative-skateboard-builder' ); ?></p>

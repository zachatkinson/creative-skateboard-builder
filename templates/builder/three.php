<?php
/**
 * The 3D view (1.4.0, #139): once "View in 3D" is pressed (three-open.php, in the row with the turn), the canvas in
 * the board's place with the camera's buttons under it. Only where the kit turns the view on; until a deck is picked there is no scene, and none
 * of it shows. The store loads the 3D script on the press alone, so until then the page is the page without it.
 *
 * The canvas is named with the build's sentence, as the board's caption says it, and described by how to move it.
 * The camera's buttons are real buttons, each named here, and so are the trick buttons. From 1.8.0 only the controls the
 * kit leaves on are drawn, and the hint names only those moves (D-1951, D-1859). Where the 3D view can't be shown, or stops, the board
 * comes back with the message under it, and nothing else on the page changes.
 *
 * The words never change with the build, so they are written here; the store shows and hides them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

if ( true !== ( $shown['view']['three']['shown'] ?? false ) ) {
	return;
}
?>
<div class="cbuild-3d" data-wp-bind--hidden="!state.view.scene" data-wp-watch="callbacks.scene">
	<?php
	// Where the board opens in 3D (1.5.0, D-690) the stage is laid out from the first paint, its pieces unseen until the
	// view opens, and goes only where the view can't be shown; otherwise it shows once View in 3D is pressed.
	?>
	<div class="cbuild-3d__stage" data-wp-bind--hidden="<?php echo true === ( $shown['view']['three']['first'] ?? false ) ? 'state.three.failed' : '!state.three.open'; ?>">
		<?php // The frame holds the canvas's place, so the size the canvas is drawn at never changes the page's layout. ?>
		<div class="cbuild-3d__frame">
			<canvas class="cbuild-3d__canvas" tabindex="0" role="img" aria-describedby="cbuild-3d-keys cbuild-3d-scale" data-wp-bind--class="state.view.three.canvas" data-wp-bind--aria-label="state.view.picture.description"></canvas>
		</div>
		<?php // See it at real size just under the canvas, before the notes and the rows, so a phone shows it with the board (F5, D-1855). ?>
		<?php require __DIR__ . '/three-ar.php'; ?>
		<?php
		// Whether a usual value stood in for any size: the server picks the words, and the store shows the one the
		// view's scene calls for. A spec key is never "0", so its first key read as a path is true in PHP and in the
		// store alike, where an empty list would be true in one and false in the other (F13, D-484).
		$cbuild_assumed = array() !== ( $shown['view']['scene']['assumed'] ?? array() );
		?>
		<p class="cbuild-3d__note" id="cbuild-3d-scale"><span<?php echo $cbuild_assumed ? ' hidden' : ''; ?> data-wp-bind--hidden="state.view.scene.assumed.0"><?php esc_html_e( 'Sizes true to scale, shapes simplified.', 'creative-skateboard-builder' ); ?></span><span<?php echo $cbuild_assumed ? '' : ' hidden'; ?> data-wp-bind--hidden="!state.view.scene.assumed.0"><?php esc_html_e( 'Sizes to scale, with usual sizes where a part lists none. Shapes simplified.', 'creative-skateboard-builder' ); ?></span></p>
		<?php
		// The kit's controls (1.8.0, D-1951): each one it turns off is left out, and the hint names only the moves left
		// on (L1-7, D-1859). Turning and Reset view are always there. A view a cache kept from 1.7.0 has none: every
		// control 1.7.0 showed, and no pan, which 1.7.0 had not.
		$cbuild_controls = $shown['view']['three']['controls'] ?? array();
		$cbuild_zoom     = false !== ( $cbuild_controls['zoom'] ?? true );
		$cbuild_pan      = true === ( $cbuild_controls['pan'] ?? false );
		if ( $cbuild_zoom && $cbuild_pan ) {
			$cbuild_hint = array(
				__( 'Drag or use the arrow keys to turn the board, + and − to zoom, and hold Shift while you do either to move it.', 'creative-skateboard-builder' ),
				__( 'Swipe sideways to turn the board, pinch to zoom, and drag with two fingers to move it.', 'creative-skateboard-builder' ),
			);
		} elseif ( $cbuild_zoom ) {
			$cbuild_hint = array(
				__( 'Drag or use the arrow keys to turn the board, and + and − to zoom.', 'creative-skateboard-builder' ),
				__( 'Swipe sideways to turn the board, and pinch to zoom.', 'creative-skateboard-builder' ),
			);
		} elseif ( $cbuild_pan ) {
			$cbuild_hint = array(
				__( 'Drag or use the arrow keys to turn the board, and hold Shift while you do either to move it.', 'creative-skateboard-builder' ),
				__( 'Swipe sideways to turn the board, and drag with two fingers to move it.', 'creative-skateboard-builder' ),
			);
		} else {
			$cbuild_hint = array(
				__( 'Drag or use the arrow keys to turn the board.', 'creative-skateboard-builder' ),
				__( 'Swipe sideways to turn the board.', 'creative-skateboard-builder' ),
			);
		}
		$cbuild_views   = array(
			'top'     => _x( 'Top', 'a view of the board in 3D', 'creative-skateboard-builder' ),
			'under'   => _x( 'Underside', 'a view of the board in 3D', 'creative-skateboard-builder' ),
			'side'    => _x( 'Side', 'a view of the board in 3D', 'creative-skateboard-builder' ),
			'graphic' => __( 'Graphic close-up', 'creative-skateboard-builder' ),
		);
		$cbuild_offered = $cbuild_controls['views'] ?? array_keys( $cbuild_views );
		// One wording shows: a phone's gestures where the pointer is coarse, the keys where it is fine (F49, D-589).
		?>
		<p class="cbuild-3d__keys" id="cbuild-3d-keys"><span class="cbuild-3d__keys-fine"><?php echo esc_html( $cbuild_hint[0] ); ?></span><span class="cbuild-3d__keys-touch"><?php echo esc_html( $cbuild_hint[1] ); ?></span></p>
		<div class="cbuild-3d__places" role="group" aria-label="<?php esc_attr_e( 'Views of the board', 'creative-skateboard-builder' ); ?>">
			<button class="cbuild-button" type="button" value="reset" data-wp-on--click="actions.look"><?php esc_html_e( 'Reset view', 'creative-skateboard-builder' ); ?></button>
			<?php foreach ( $cbuild_views as $cbuild_value => $cbuild_name ) : ?>
				<?php if ( in_array( $cbuild_value, $cbuild_offered, true ) ) : ?>
			<button class="cbuild-button" type="button" value="<?php echo esc_attr( $cbuild_value ); ?>" data-wp-on--click="actions.look"><?php echo esc_html( $cbuild_name ); ?></button>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php
		// The trick buttons, with the kit's Trick buttons on, next to the places so a phone shows them with the board (D-602). Each plays once, on its press alone, and while one plays
		// they say they are disabled. With reduced motion the stylesheet hides them and the view plays none (D-503).
		if ( true === ( $shown['view']['three']['tricks'] ?? false ) ) :
			$cbuild_tricks = array(
				'ollie'        => _x( 'Ollie', 'a skateboard trick', 'creative-skateboard-builder' ),
				'kickflip'     => _x( 'Kickflip', 'a skateboard trick', 'creative-skateboard-builder' ),
				'heelflip'     => _x( 'Heelflip', 'a skateboard trick', 'creative-skateboard-builder' ),
				'pop-shove-it' => _x( 'Pop shove-it', 'a skateboard trick', 'creative-skateboard-builder' ),
				'360-flip'     => _x( '360 flip', 'a skateboard trick', 'creative-skateboard-builder' ),
			);
			?>
		<div class="cbuild-3d__tricks" role="group" aria-label="<?php echo esc_attr_x( 'Tricks', 'skateboard tricks the 3D view plays', 'creative-skateboard-builder' ); ?>">
			<?php
			// Only the tricks the kit offers, in the server's order, the view's (D-1951).
			foreach ( $cbuild_controls['tricks'] ?? array_keys( $cbuild_tricks ) as $cbuild_value ) :
				if ( ! is_string( $cbuild_value ) || ! isset( $cbuild_tricks[ $cbuild_value ] ) ) {
					continue;
				}
				$cbuild_name = $cbuild_tricks[ $cbuild_value ];
				?>
			<button class="cbuild-button" type="button" value="<?php echo esc_attr( $cbuild_value ); ?>" data-wp-bind--aria-disabled="state.three.playing" data-wp-on--click="actions.trick"><?php echo esc_html( $cbuild_name ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		<?php
		// The keys' and the gestures' own moves, as buttons a screen reader and a switch can reach (F49, D-589); zoom's
		// and pan's only where the kit offers them. Pan's four are its way without a drag or a key (WCAG 2.2's 2.5.7,
		// D-2011). The group is named for what it holds, one whole name a case.
		if ( $cbuild_zoom && $cbuild_pan ) {
			$cbuild_moves = __( 'Turn, zoom and move', 'creative-skateboard-builder' );
		} elseif ( $cbuild_zoom ) {
			$cbuild_moves = __( 'Turn and zoom', 'creative-skateboard-builder' );
		} elseif ( $cbuild_pan ) {
			$cbuild_moves = __( 'Turn and move', 'creative-skateboard-builder' );
		} else {
			$cbuild_moves = __( 'Turn the board', 'creative-skateboard-builder' );
		}
		?>
		<div class="cbuild-3d__moves" role="group" aria-label="<?php echo esc_attr( $cbuild_moves ); ?>">
			<button class="cbuild-button" type="button" value="left" data-wp-on--click="actions.nudge"><?php esc_html_e( 'Turn left', 'creative-skateboard-builder' ); ?></button>
			<button class="cbuild-button" type="button" value="right" data-wp-on--click="actions.nudge"><?php esc_html_e( 'Turn right', 'creative-skateboard-builder' ); ?></button>
			<?php if ( $cbuild_zoom ) : ?>
			<button class="cbuild-button" type="button" value="in" data-wp-on--click="actions.nudge"><?php esc_html_e( 'Zoom in', 'creative-skateboard-builder' ); ?></button>
			<button class="cbuild-button" type="button" value="out" data-wp-on--click="actions.nudge"><?php esc_html_e( 'Zoom out', 'creative-skateboard-builder' ); ?></button>
			<?php endif; ?>
			<?php if ( $cbuild_pan ) : ?>
			<button class="cbuild-button" type="button" value="pan-left" data-wp-on--click="actions.nudge"><?php echo esc_html_x( 'Move left', 'move the board in the 3D view', 'creative-skateboard-builder' ); ?></button>
			<button class="cbuild-button" type="button" value="pan-right" data-wp-on--click="actions.nudge"><?php echo esc_html_x( 'Move right', 'move the board in the 3D view', 'creative-skateboard-builder' ); ?></button>
			<button class="cbuild-button" type="button" value="pan-up" data-wp-on--click="actions.nudge"><?php echo esc_html_x( 'Move up', 'move the board in the 3D view', 'creative-skateboard-builder' ); ?></button>
			<button class="cbuild-button" type="button" value="pan-down" data-wp-on--click="actions.nudge"><?php echo esc_html_x( 'Move down', 'move the board in the 3D view', 'creative-skateboard-builder' ); ?></button>
			<?php endif; ?>
		</div>
	</div>
	<p class="cbuild-3d__failed" data-wp-bind--hidden="!state.three.failed"><?php esc_html_e( 'The 3D view can\'t be shown here, so the board is drawn flat.', 'creative-skateboard-builder' ); ?></p>
</div>

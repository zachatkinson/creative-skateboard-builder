<?php
/**
 * The proof's deck (spec: Proof, rights, approval and the print file (A3); D-2203, D-2206): the shopper's own graphic
 * on the chosen deck, nose up, clipped at the bleed, with the cut line, the bleed, the safe area and the truck holes as
 * the editor draws them; where the shop leaves white unprinted, over the wood. The shopper's review and staff's order
 * screen draw this one partial (walkthrough D-8, the audit's COH-T-10, D-2827), its guides styled by the one sheet,
 * assets/src/inline/graphic-deck.css. It is a picture of the deck, so it is left to right in any language, as the
 * editor's deck is (D-203; the audit's UX-3).
 *
 * Its guides are the editor's partial, templates/graphic/guides.php, spans that wp-admin's `div { outline: 0 }` leaves
 * as they are; the sheet's rules weigh nothing, so a theme can restyle them (D-2827, FRT-503).
 *
 * At the review the builder's store draws it, so it is given null and binds each part to the store's proof; on the
 * order it is given the proof as the server drew it, and prints it as it is.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var array{src: string, white: bool, styles: array<string, mixed>}|null $cbuild_proof       The proof, or null where
 *                                                                                              the store draws it.
 * @var string                                                              $cbuild_proof_label The picture's name.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$cbuild_drawn = null === $cbuild_proof ? array() : $cbuild_proof['styles'];
$cbuild_wood  = null !== $cbuild_proof && ! $cbuild_proof['white'];
?>
<?php if ( null === $cbuild_proof ) : ?>
	<div class="cbuild-graphic__deck cbuild-proof__deck" dir="ltr" role="img" aria-label="<?php echo esc_attr( $cbuild_proof_label ); ?>" data-wp-class--cbuild-proof--wood="!state.view.proof.white" data-wp-bind--style="state.view.proof.styles.frame">
		<div class="cbuild-graphic__bleed cbuild-proof__print" data-wp-bind--style="state.view.proof.styles.bleed">
			<img class="cbuild-graphic__art cbuild-proof__art" alt="" draggable="false" data-wp-bind--src="state.view.proof.src" data-wp-bind--style="state.view.proof.styles.art">
		</div>
		<?php
		$cbuild_guides_bound = 'state.view.proof.styles';
		$cbuild_guides_drawn = array();
		require __DIR__ . '/guides.php';
		?>
	</div>
<?php else : ?>
	<div class="cbuild-graphic__deck cbuild-proof__deck<?php echo $cbuild_wood ? ' cbuild-proof--wood' : ''; ?>" dir="ltr" role="img" aria-label="<?php echo esc_attr( $cbuild_proof_label ); ?>" style="<?php echo esc_attr( (string) ( $cbuild_drawn['frame'] ?? '' ) ); ?>">
		<div class="cbuild-graphic__bleed cbuild-proof__print" style="<?php echo esc_attr( (string) ( $cbuild_drawn['bleed'] ?? '' ) ); ?>">
			<img class="cbuild-graphic__art cbuild-proof__art" alt="" draggable="false" src="<?php echo esc_url( $cbuild_proof['src'] ); ?>" style="<?php echo esc_attr( (string) ( $cbuild_drawn['art'] ?? '' ) ); ?>">
		</div>
		<?php
		$cbuild_guides_bound = null;
		$cbuild_guides_drawn = $cbuild_drawn;
		require __DIR__ . '/guides.php';
		?>
	</div>
<?php endif; ?>

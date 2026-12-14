<?php
/**
 * The proof of the shopper's own graphic, on the review where one is placed (spec: Proof, rights, approval and the
 * print file (A3); D-2203): the server's drawing of the graphic on the chosen deck, nose up, clipped at the bleed, with
 * the cut line, the bleed, the safe area and the truck holes as the editor draws them. Where white shows the wood, the
 * graphic is drawn over a wood colour, its white letting the wood through. Then how white prints, that print comes out
 * darker than a screen, the days a one-off deck adds and its returns notice.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<section class="cbuild-proof" aria-labelledby="cbuild-proof-heading" data-wp-bind--hidden="!state.view.proof.shown">
	<h4 class="cbuild-proof__heading" id="cbuild-proof-heading"><?php esc_html_e( 'Your graphic\'s proof', 'creative-skateboard-builder' ); ?></h4>
	<?php
	// The one proof, which staff's order screen draws too (D-2827); here the store draws it.
	$cbuild_proof       = null;
	$cbuild_proof_label = __( 'Proof: your graphic as it prints on the deck, nose up, with the cut line, the bleed, the safe area and the truck holes', 'creative-skateboard-builder' );
	require __DIR__ . '/../graphic/proof-deck.php';
	?>
	<p class="cbuild-proof__note cbuild-graphic__resolution" data-wp-bind--data-band="state.view.proof.band" data-wp-text="state.view.proof.resolution"></p>
	<p class="cbuild-proof__note" data-wp-text="state.view.proof.prints"></p>
	<p class="cbuild-proof__note"><?php esc_html_e( 'Print comes out a little darker than a screen shows it.', 'creative-skateboard-builder' ); ?></p>
	<p class="cbuild-proof__note" data-wp-bind--hidden="!state.view.proof.hasLead" data-wp-text="state.view.proof.lead"></p>
	<p class="cbuild-proof__note cbuild-proof__returns" data-wp-text="state.view.proof.returns"></p>
</section>

<?php
/**
 * The proof of the shopper's own graphic, on the review where one is placed (spec: Proof, rights, approval and the
 * print file (A3); D-2203): the server's drawing of the graphic on the chosen deck, nose up, clipped at the bleed, with
 * the cut line, the bleed, the safe area and the truck holes as the editor draws them. Where white shows the wood, the
 * graphic is drawn over a wood colour, its white letting the wood through. Then how white prints, that print comes out
 * darker than a screen, the days a one-off deck adds and its returns notice. From 1.13.0 deck-alone mode's panel draws
 * it too, its heading under its own ID (#374, D-3813).
 *
 * @var string|null $cbuild_proof_id    The heading's ID, the review's where unset.
 * @var int|null    $cbuild_proof_level The heading's level: 3 on the review, under the step's h2 (#413), and 4 in deck-alone
 *                                      mode's panel, under its h3.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$cbuild_proof_id  = $cbuild_proof_id ?? 'cbuild-proof-heading';
$cbuild_proof_tag = 4 === ( $cbuild_proof_level ?? 3 ) ? 'h4' : 'h3';
?>
<section class="cbuild-proof" aria-labelledby="<?php echo esc_attr( $cbuild_proof_id ); ?>" data-wp-bind--hidden="!state.view.proof.shown">
	<<?php echo tag_escape( $cbuild_proof_tag ); ?> class="cbuild-proof__heading" id="<?php echo esc_attr( $cbuild_proof_id ); ?>"><?php esc_html_e( 'Your graphic\'s proof', 'creative-skateboard-builder' ); ?></<?php echo tag_escape( $cbuild_proof_tag ); ?>>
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

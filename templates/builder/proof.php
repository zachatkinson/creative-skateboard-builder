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
<section class="cbuild-proof" aria-labelledby="cbuild-proof-heading" data-wp-bind--hidden="!state.view.proof.shown" data-wp-class--cbuild-proof--wood="!state.view.proof.white">
	<h4 class="cbuild-proof__heading" id="cbuild-proof-heading"><?php esc_html_e( 'Your graphic\'s proof', 'creative-skateboard-builder' ); ?></h4>
	<div class="cbuild-graphic__deck cbuild-proof__deck" role="img" aria-label="<?php esc_attr_e( 'Proof: your graphic as it prints on the deck, nose up, with the cut line, the bleed, the safe area and the truck holes', 'creative-skateboard-builder' ); ?>" data-wp-bind--style="state.view.proof.styles.frame">
		<div class="cbuild-graphic__bleed cbuild-proof__print" data-wp-bind--style="state.view.proof.styles.bleed">
			<img class="cbuild-graphic__art cbuild-proof__art" alt="" draggable="false" data-wp-bind--src="state.view.proof.src" data-wp-bind--style="state.view.proof.styles.art">
		</div>
		<div class="cbuild-graphic__guide cbuild-graphic__guide--bleed" data-wp-bind--style="state.view.proof.styles.bleed"></div>
		<div class="cbuild-graphic__guide cbuild-graphic__guide--cut" data-wp-bind--style="state.view.proof.styles.cut"></div>
		<div class="cbuild-graphic__guide cbuild-graphic__guide--safe" data-wp-bind--style="state.view.proof.styles.safe"></div>
		<template data-wp-each--hole="state.view.proof.styles.holes" data-wp-each-key="context.hole.key">
			<div class="cbuild-graphic__guide cbuild-graphic__guide--hole" data-wp-bind--style="context.hole.style"></div>
		</template>
	</div>
	<p class="cbuild-proof__note cbuild-graphic__resolution" data-wp-bind--data-band="state.view.proof.band" data-wp-text="state.view.proof.resolution"></p>
	<p class="cbuild-proof__note" data-wp-text="state.view.proof.prints"></p>
	<p class="cbuild-proof__note"><?php esc_html_e( 'Print comes out a little darker than a screen shows it.', 'creative-skateboard-builder' ); ?></p>
	<p class="cbuild-proof__note" data-wp-bind--hidden="!state.view.proof.hasLead" data-wp-text="state.view.proof.lead"></p>
	<p class="cbuild-proof__note cbuild-proof__returns" data-wp-text="state.view.proof.returns"></p>
</section>

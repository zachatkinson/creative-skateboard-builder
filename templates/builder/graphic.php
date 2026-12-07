<?php
/**
 * The editor of the shopper's own graphic (spec: Your own graphic (Module A), The editor (A2)), on the deck step where
 * the kit offers one and the deck takes one. The upload is a plain form, which places the graphic with Fit to deck;
 * with the script, the editor's chunk (from its own commit) sends it to the graphics' route and its controls place, scale and turn
 * it. The server draws everything here, and works out the resolution and the safe area itself.
 *
 * The deck is drawn nose up, round its middle. The guides are told apart by line style and named in the legend: the
 * cut line solid, the bleed dashed, the safe area dotted, the truck holes as rings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<section class="cbuild-graphic" id="cbuild-graphic" aria-labelledby="cbuild-graphic-heading" data-wp-interactive="creative-skateboard-builder" data-wp-bind--hidden="!state.view.graphic.shown">
	<h3 class="cbuild-graphic__heading" id="cbuild-graphic-heading"><?php esc_html_e( 'Your own graphic', 'creative-skateboard-builder' ); ?></h3>
	<p class="cbuild-graphic__lead"><?php esc_html_e( 'Print your own image on the underside of this deck. Upload a JPEG or PNG, then place it.', 'creative-skateboard-builder' ); ?></p>
	<p class="cbuild-graphic__refused" role="alert" data-wp-bind--hidden="!state.view.graphic.said" data-wp-text="state.view.graphic.said"></p>
	<?php // The plain form: a page with no script sends it, and the graphic comes back placed with Fit to deck. ?>
	<form class="cbuild-graphic__upload" method="post" enctype="multipart/form-data" data-wp-bind--action="state.view.graphic.back">
		<input type="hidden" name="cbuild_graphic_ask" value="upload">
		<input type="hidden" name="cbuild_graphic_back" data-wp-bind--value="state.view.graphic.back">
		<input type="hidden" name="cbuild_graphic_kit" data-wp-bind--value="state.view.graphic.kit">
		<input type="hidden" name="cbuild_graphic_deck" data-wp-bind--value="state.view.graphic.deck">
		<input type="hidden" name="_wpnonce" data-wp-bind--value="state.view.graphic.nonce">
		<label class="cbuild-graphic__label" for="cbuild-graphic-file" data-wp-bind--hidden="state.view.graphic.art.shown"><?php esc_html_e( 'Your image', 'creative-skateboard-builder' ); ?></label>
		<label class="cbuild-graphic__label" for="cbuild-graphic-file" data-wp-bind--hidden="!state.view.graphic.art.shown"><?php esc_html_e( 'Use another image', 'creative-skateboard-builder' ); ?></label>
		<input class="cbuild-graphic__file" id="cbuild-graphic-file" type="file" name="cbuild_graphic_file" accept="image/jpeg,image/png" required>
		<button class="cbuild-button cbuild-graphic__send" type="submit"><?php esc_html_e( 'Upload', 'creative-skateboard-builder' ); ?></button>
	</form>
	<div class="cbuild-graphic__editor" data-wp-bind--hidden="!state.view.graphic.art.shown">
		<?php
		// The deck, nose up, as boxes in percentages of its frame (D-2154): what lies past the bleed faint, the rest
		// clipped by the bleed, then the guides. A picture to a screen reader, named by its label; its pieces say nothing.
		?>
		<div class="cbuild-graphic__deck" role="img" aria-label="<?php esc_attr_e( 'Your graphic on the deck, nose up, with the cut line, the bleed, the safe area and the truck holes', 'creative-skateboard-builder' ); ?>" data-wp-bind--style="state.view.graphic.art.styles.frame">
			<img class="cbuild-graphic__outside" alt="" draggable="false" data-wp-bind--src="state.view.graphic.art.src" data-wp-bind--style="state.view.graphic.art.styles.outside">
			<div class="cbuild-graphic__bleed" data-wp-bind--style="state.view.graphic.art.styles.bleed">
				<img class="cbuild-graphic__art" alt="" draggable="false" data-wp-bind--src="state.view.graphic.art.src" data-wp-bind--style="state.view.graphic.art.styles.art">
			</div>
			<div class="cbuild-graphic__guide cbuild-graphic__guide--bleed" data-wp-bind--style="state.view.graphic.art.styles.bleed"></div>
			<div class="cbuild-graphic__guide cbuild-graphic__guide--cut" data-wp-bind--style="state.view.graphic.art.styles.cut"></div>
			<div class="cbuild-graphic__guide cbuild-graphic__guide--safe" data-wp-bind--style="state.view.graphic.art.styles.safe"></div>
			<template data-wp-each--hole="state.view.graphic.art.styles.holes" data-wp-each-key="context.hole.key">
				<div class="cbuild-graphic__guide cbuild-graphic__guide--hole" data-wp-bind--style="context.hole.style"></div>
			</template>
		</div>
		<ul class="cbuild-graphic__legend">
			<li class="cbuild-graphic__key cbuild-graphic__key--cut"><?php esc_html_e( 'Solid line: the cut line, where the deck is cut', 'creative-skateboard-builder' ); ?></li>
			<li class="cbuild-graphic__key cbuild-graphic__key--bleed"><?php esc_html_e( 'Dashed line: the bleed, 1/8 in past the cut line. Fill to it so no edge is left blank.', 'creative-skateboard-builder' ); ?></li>
			<li class="cbuild-graphic__key cbuild-graphic__key--safe"><?php esc_html_e( 'Dotted line: the safe area, 1/4 in inside the cut line. Keep words and faces inside it.', 'creative-skateboard-builder' ); ?></li>
			<li class="cbuild-graphic__key cbuild-graphic__key--hole"><?php esc_html_e( 'Rings: the truck holes', 'creative-skateboard-builder' ); ?></li>
		</ul>
		<p class="cbuild-graphic__resolution" data-wp-bind--data-band="state.view.graphic.art.band" data-wp-text="state.view.graphic.art.resolution"></p>
		<p class="cbuild-graphic__safe" data-wp-bind--hidden="!state.view.graphic.art.safe" data-wp-text="state.view.graphic.art.safe"></p>
		<form class="cbuild-graphic__remove" method="post" data-wp-bind--action="state.view.graphic.back">
			<input type="hidden" name="cbuild_graphic_ask" value="remove">
			<input type="hidden" name="cbuild_graphic_back" data-wp-bind--value="state.view.graphic.back">
			<input type="hidden" name="cbuild_graphic_kit" data-wp-bind--value="state.view.graphic.kit">
			<input type="hidden" name="_wpnonce" data-wp-bind--value="state.view.graphic.nonce">
			<button class="cbuild-button cbuild-button--quiet" type="submit"><?php esc_html_e( 'Remove graphic', 'creative-skateboard-builder' ); ?></button>
		</form>
		<p class="cbuild-graphic__held"><?php esc_html_e( 'This shop can\'t take orders for your own graphic yet. Remove the graphic from the deck to add this build to your cart.', 'creative-skateboard-builder' ); ?></p>
	</div>
</section>

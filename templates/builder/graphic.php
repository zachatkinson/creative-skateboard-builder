<?php
/**
 * The editor of the shopper's own graphic (spec: Your own graphic (Module A), The editor (A2)), on the deck step where
 * the kit offers one and the deck takes one. The upload is a plain form, which places the graphic with Fit to deck;
 * with the script, the editor's chunk sends it to the graphics' route instead and the controls place, scale and turn
 * it. The server draws everything here, and works out the resolution and the safe area itself.
 *
 * The deck is drawn nose up, round its middle. The guides are told apart by line style and named in the legend: the
 * cut line solid, the bleed dashed, the safe area dotted, the truck holes as rings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

use CreativeBranding\SkateboardBuilder\Front\GraphicAsk;
use CreativeBranding\SkateboardBuilder\Front\GraphicForm;

// The forms' fields are named as GraphicForm reads them (the 1.9.0 audit's COH-D-2, D-2255). Drawn in the stage; the
// line that keeps a graphic for a deck that takes one is the panel's, with the cards (#375, D-3880).
?>
<?php // From the press of a deck whose answer shows the editor until the next press, its room is kept, unseen (#320, D-3100). ?>
<?php // A region named by its title, focused as the deck step's artwork state begins (#375, D-3881). ?>
<section class="cbuild-graphic" id="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\BuilderView\BuilderAnchors::GRAPHIC ); ?>" tabindex="-1" aria-labelledby="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\BuilderView\BuilderAnchors::GRAPHIC_HEADING ); ?>" data-wp-interactive="creative-skateboard-builder" data-wp-bind--hidden="!state.view.graphic.shown" data-wp-class--cbuild-graphic--held="state.view.graphic.held">
	<?php // In the stage, before the panel's head, so no heading, as the picture's title (D-1290): it names the region, and the h1 stays the page's first heading (#375, D-3880). An h3 for its look. ?>
	<h3 class="cbuild-graphic__heading" role="none" id="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\BuilderView\BuilderAnchors::GRAPHIC_HEADING ); ?>"><?php esc_html_e( 'Your own graphic', 'creative-skateboard-builder' ); ?></h3>
	<?php // The types the shop takes, from its limits (D-2232). ?>
	<p class="cbuild-graphic__lead" id="cbuild-graphic-lead" data-wp-bind--hidden="state.view.graphic.closed" data-wp-text="state.view.graphic.lead"></p>
	<?php // Where no image editor of the site saves any type the shop takes, said in place of the upload, which is not offered (D-2734): the deck is a blank (the walkthrough's D-6, D-2821). ?>
	<p class="cbuild-graphic__closed" data-wp-bind--hidden="!state.view.graphic.closed"><?php esc_html_e( 'This shop can\'t take your own graphic right now. This deck is a blank, so it comes with no graphic.', 'creative-skateboard-builder' ); ?></p>
	<p class="cbuild-graphic__refused" id="cbuild-graphic-refused" role="alert" data-wp-bind--hidden="!state.view.graphic.said" data-wp-text="state.view.graphic.said"></p>
	<?php
	// Said politely, at most once a second, by the editor's script as the shopper moves the graphic, and once as Remove
	// graphic takes it off the deck: outside the editor, which is hidden then (D-2226).
	?>
	<p class="screen-reader-text" aria-live="polite" data-wp-text="state.graphicSaid"></p>
	<?php // Once a graphic is placed, the deck being edited comes first, before Use another image, and the help for the first upload gives way (_graphic.scss), so the deck is on the screen (the M23 walkthrough, W3, D-4041). ?>
	<div class="cbuild-graphic__editor" data-wp-bind--hidden="!state.view.graphic.art.shown">
		<?php
		// The deck, nose up, as boxes in percentages of its frame (D-2154): what lies past the bleed faint, the rest
		// clipped by the bleed, then the guides. A picture to a screen reader, named by its label; its pieces say nothing.
		?>
		<div class="cbuild-graphic__deck" dir="ltr" role="img" aria-label="<?php esc_attr_e( 'Your graphic on the deck, nose up, with the cut line, the bleed, the safe area and the truck holes', 'creative-skateboard-builder' ); ?>" data-wp-bind--style="state.view.graphic.art.styles.frame" data-wp-on--pointerdown="actions.graphicGrab" data-wp-on--pointermove="actions.graphicDrag" data-wp-on--pointerup="actions.graphicDrop" data-wp-on--pointercancel="actions.graphicDrop">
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
			<?php // The graphic's frame with its corner handles inside its corners, turned with it: a corner scales it, with Option or Alt it turns it (#377, D-3821). Drawn with the script alone, which moves them. Each corner's place is the stylesheet's, by its name. ?>
			<div class="cbuild-graphic__handles" hidden data-wp-bind--hidden="!state.live" data-wp-bind--style="state.view.graphic.art.styles.outside">
				<span class="cbuild-graphic__handle" data-handle="nw"></span><span class="cbuild-graphic__handle" data-handle="ne"></span><span class="cbuild-graphic__handle" data-handle="sw"></span><span class="cbuild-graphic__handle" data-handle="se"></span>
			</div>
		</div>
		<?php
		// Beside the deck, which is tall and narrow: the controls first, so the deck and its controls are on one screen
		// together (D-2251), then what the server says of the placement, the legend and Remove graphic.
		?>
		<div class="cbuild-graphic__side">
			<?php // The controls need the script, which places by numbers the server checks (spec: Without JavaScript). ?>
			<?php // Named short, as a group is; the hint that shows describes it (the 1.13.0 whole read's F7-7). ?>
			<div class="cbuild-graphic__controls" role="group" aria-label="<?php echo esc_attr_x( 'Place your graphic', 'the graphic editor\'s controls', 'creative-skateboard-builder' ); ?>" aria-describedby="cbuild-graphic-controls" hidden data-wp-bind--hidden="!state.live" data-wp-on--keydown="actions.graphicKey">
				<?php // One wording shows: a phone's gestures where the pointer is coarse, the keys where it is fine (UX-12, D-2266; as D-589), each naming the handles (#377, D-3821). ?>
				<p class="cbuild-graphic__hint" id="cbuild-graphic-controls"><span class="cbuild-graphic__hint-fine"><?php esc_html_e( 'Drag your graphic to move it, and a corner to scale it. Hold Option or Alt on a corner to turn it, and Shift too to turn it by 15°. Arrow keys move it, plus and minus scale it, and [ and ] turn it 1°; with Shift, arrows move it further and [ and ] turn it 15°.', 'creative-skateboard-builder' ); ?></span><span class="cbuild-graphic__hint-touch"><?php esc_html_e( 'Drag your graphic to move it, and a corner or two fingers to scale it. Twist two fingers to turn it, or use the buttons.', 'creative-skateboard-builder' ); ?></span></p>
				<?php // The only buttons in view: three icon buttons, the two turns and Fill to edges, each named and with its tooltip (#377, #421, D-4123). ?>
				<div class="cbuild-graphic__row">
					<button class="cbuild-chip cbuild-graphic__turn" type="button" data-move="left90" data-wp-on--click="actions.graphicMove" aria-label="<?php esc_attr_e( 'Turn left 90°', 'creative-skateboard-builder' ); ?>" title="<?php esc_attr_e( 'Turn left 90°', 'creative-skateboard-builder' ); ?>"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M7 4v5h5M7.6 9A8 8 0 1 1 6 15" fill="none" stroke="currentColor" stroke-width="2"/></svg></button>
					<button class="cbuild-chip cbuild-graphic__turn" type="button" data-move="right90" data-wp-on--click="actions.graphicMove" aria-label="<?php esc_attr_e( 'Turn right 90°', 'creative-skateboard-builder' ); ?>" title="<?php esc_attr_e( 'Turn right 90°', 'creative-skateboard-builder' ); ?>"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M17 4v5h-5M16.4 9A8 8 0 1 0 18 15" fill="none" stroke="currentColor" stroke-width="2"/></svg></button>
					<button class="cbuild-chip cbuild-graphic__turn" type="button" data-frame="fill" data-wp-on--click="actions.graphicFrame" aria-label="<?php esc_attr_e( 'Fill to edges', 'creative-skateboard-builder' ); ?>" title="<?php esc_attr_e( 'Fill to edges', 'creative-skateboard-builder' ); ?>"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5" fill="none" stroke="currentColor" stroke-width="2"/></svg></button>
				</div>
				<?php // Preview in 3D: the 3D view drawn once with the kept placement, which is not drawn while the shopper edits (#376, D-3825). Where the kit shows no 3D view, none. ?>
				<button class="cbuild-chip cbuild-graphic__preview" type="button" data-wp-bind--hidden="!state.view.scene" data-wp-on--click="actions.graphicPreview"><?php esc_html_e( 'Preview in 3D', 'creative-skateboard-builder' ); ?></button>
				<?php // Every drag's way with one pointer and no drag (WCAG 2.2's 2.5.7, AA), closed until asked for: the size, the place and Fit to deck (#377, D-3822; Fill to edges is in view, #421). ?>
				<details class="cbuild-graphic__adjust">
					<summary class="cbuild-graphic__summary"><?php echo esc_html_x( 'Adjust', 'the graphic editor\'s steppers for size and position', 'creative-skateboard-builder' ); ?></summary>
					<div class="cbuild-graphic__row" role="group" aria-label="<?php echo esc_attr_x( 'Size', 'of the shopper\'s graphic on the deck', 'creative-skateboard-builder' ); ?>">
						<button class="cbuild-chip" type="button" data-move="smaller" data-wp-on--click="actions.graphicMove"><?php esc_html_e( 'Smaller', 'creative-skateboard-builder' ); ?></button>
						<button class="cbuild-chip" type="button" data-move="larger" data-wp-on--click="actions.graphicMove"><?php esc_html_e( 'Larger', 'creative-skateboard-builder' ); ?></button>
					</div>
					<div class="cbuild-graphic__row" role="group" aria-label="<?php echo esc_attr_x( 'Position', 'of the shopper\'s graphic on the deck', 'creative-skateboard-builder' ); ?>">
						<button class="cbuild-chip" type="button" data-move="up" data-wp-on--click="actions.graphicMove"><?php esc_html_e( 'Move graphic up', 'creative-skateboard-builder' ); ?></button>
						<button class="cbuild-chip" type="button" data-move="down" data-wp-on--click="actions.graphicMove"><?php esc_html_e( 'Move graphic down', 'creative-skateboard-builder' ); ?></button>
						<button class="cbuild-chip" type="button" data-move="left" data-wp-on--click="actions.graphicMove"><?php esc_html_e( 'Move graphic left', 'creative-skateboard-builder' ); ?></button>
						<button class="cbuild-chip" type="button" data-move="right" data-wp-on--click="actions.graphicMove"><?php esc_html_e( 'Move graphic right', 'creative-skateboard-builder' ); ?></button>
					</div>
					<div class="cbuild-graphic__row">
						<button class="cbuild-chip" type="button" data-frame="fit" data-wp-on--click="actions.graphicFrame"><?php esc_html_e( 'Fit to deck', 'creative-skateboard-builder' ); ?></button>
					</div>
				</details>
			</div>
			<p class="cbuild-graphic__resolution" data-wp-bind--data-band="state.view.graphic.art.band" data-wp-text="state.view.graphic.art.resolution"></p>
			<p class="cbuild-graphic__safe" data-wp-bind--hidden="!state.view.graphic.art.safe" data-wp-text="state.view.graphic.art.safe"></p>
			<p class="cbuild-graphic__bare" data-wp-bind--hidden="!state.view.graphic.art.bare" data-wp-text="state.view.graphic.art.bare"></p>
			<ul class="cbuild-graphic__legend">
				<li class="cbuild-graphic__key cbuild-graphic__key--cut"><?php esc_html_e( 'Solid line: the cut line, where the deck is cut', 'creative-skateboard-builder' ); ?></li>
				<li class="cbuild-graphic__key cbuild-graphic__key--bleed" data-wp-text="state.view.graphic.bleed"></li>
				<li class="cbuild-graphic__key cbuild-graphic__key--safe" data-wp-text="state.view.graphic.safe"></li>
				<li class="cbuild-graphic__key cbuild-graphic__key--hole"><?php esc_html_e( 'Rings: the truck holes', 'creative-skateboard-builder' ); ?></li>
			</ul>
			<form class="cbuild-graphic__remove" method="post" data-wp-bind--action="state.view.graphic.back" data-wp-on--submit="actions.graphicRemove">
				<input type="hidden" name="<?php echo esc_attr( GraphicForm::ASK ); ?>" value="<?php echo esc_attr( GraphicAsk::Remove->value ); ?>">
				<input type="hidden" name="<?php echo esc_attr( GraphicForm::BACK ); ?>" data-wp-bind--value="state.view.graphic.back">
				<input type="hidden" name="<?php echo esc_attr( GraphicForm::KIT ); ?>" data-wp-bind--value="state.view.graphic.kit">
				<input type="hidden" name="<?php echo esc_attr( GraphicForm::NONCE ); ?>" data-wp-bind--value="state.view.graphic.nonce">
				<button class="cbuild-button" type="submit"><?php esc_html_e( 'Remove graphic', 'creative-skateboard-builder' ); ?></button>
			</form>
			<?php // Not in deck-alone mode, whose panel under the editor holds the proof and its confirmations (#374, D-3813). ?>
			<p class="cbuild-graphic__next" data-wp-bind--hidden="state.view.alone.on"><?php esc_html_e( 'You check the proof and confirm it at the review, before you add the build to your cart.', 'creative-skateboard-builder' ); ?></p>
		</div>
	</div>
	<?php // Before the upload, closed until asked for: the usual mistakes (#378, D-3824). Above the form, so the step ends on a line the shopper sees, which the bar's room clears (#382, D-3830). ?>
	<details class="cbuild-graphic__tips" data-wp-bind--hidden="state.view.graphic.closed">
		<summary class="cbuild-graphic__summary"><?php esc_html_e( 'Tips for a sharp print', 'creative-skateboard-builder' ); ?></summary>
		<ul>
			<li><?php esc_html_e( 'Use the original file, not a screenshot or a picture saved from a website or a message app, which are often far smaller.', 'creative-skateboard-builder' ); ?></li>
			<li><?php esc_html_e( 'A phone photo across the deck\'s width prints sharp over about a third of its length.', 'creative-skateboard-builder' ); ?></li>
			<li><?php esc_html_e( 'A file too large to upload can be saved again as a JPEG at quality 85 to 90, which keeps its pixels and makes it much smaller.', 'creative-skateboard-builder' ); ?></li>
		</ul>
	</details>
	<?php // The plain form: a page with no script sends it, and the graphic comes back placed with Fit to deck. ?>
	<?php
	// With the script the form is a drop zone around the file field, never in its place: a file dropped on it, or pasted
	// while the editor shows, goes the way a chosen one does (#390, D-3826). Without the script, the plain form alone.
	?>
	<form class="cbuild-graphic__upload" method="post" enctype="multipart/form-data" data-wp-bind--hidden="state.view.graphic.closed" data-wp-bind--action="state.view.graphic.action" data-wp-on--submit="actions.graphicUpload" data-wp-bind--aria-busy="state.graphicSending" data-wp-class--cbuild-graphic__zone="state.live" data-wp-class--cbuild-graphic__over="state.view.graphic.dragged" data-wp-on--dragenter="actions.graphicFiles" data-wp-on--dragover="actions.graphicFiles" data-wp-on--dragleave="actions.graphicFiles" data-wp-on--drop="actions.graphicFiles" data-wp-on-document--paste="actions.graphicFiles">
		<input type="hidden" name="<?php echo esc_attr( GraphicForm::ASK ); ?>" value="<?php echo esc_attr( GraphicAsk::Upload->value ); ?>">
		<input type="hidden" name="<?php echo esc_attr( GraphicForm::BACK ); ?>" data-wp-bind--value="state.view.graphic.back">
		<input type="hidden" name="<?php echo esc_attr( GraphicForm::KIT ); ?>" data-wp-bind--value="state.view.graphic.kit">
		<input type="hidden" name="<?php echo esc_attr( GraphicForm::DECK ); ?>" data-wp-bind--value="state.view.graphic.deck">
		<input type="hidden" name="<?php echo esc_attr( GraphicForm::NONCE ); ?>" data-wp-bind--value="state.view.graphic.nonce">
		<?php // From the deck page's Add artwork to this board, the field takes the page's autofocus, so it is in view and focused on arrival (#373, D-3890). ?>
		<?php // One label, its words the ones shown: a hidden span is no part of the field's name (#301). ?>
		<label class="cbuild-graphic__label" for="cbuild-graphic-file"><span data-wp-bind--hidden="state.view.graphic.art.shown"><?php esc_html_e( 'Your image', 'creative-skateboard-builder' ); ?></span><span data-wp-bind--hidden="!state.view.graphic.art.shown"><?php esc_html_e( 'Use another image', 'creative-skateboard-builder' ); ?></span></label>
		<?php // Before the picker opens, beside the button, and read with the field (spec: Rights, before the picker opens; D-2227), after the lead's types and limits, which the picked deck's link moves focus past (D-2921). ?>
		<p class="cbuild-graphic__rights" id="cbuild-graphic-rights"><?php esc_html_e( 'Upload only an image you own or have permission to print. The shop can refuse any graphic.', 'creative-skateboard-builder' ); ?></p>
		<input class="cbuild-graphic__file" id="cbuild-graphic-file" type="file" name="<?php echo esc_attr( GraphicForm::FILE ); ?>" data-wp-bind--accept="state.view.graphic.accept" aria-describedby="cbuild-graphic-lead cbuild-graphic-rights cbuild-graphic-sharp cbuild-graphic-refused" data-wp-on--change="actions.graphicFiles" data-wp-bind--autofocus="state.view.alone.upload" required>
		<p class="cbuild-graphic__drop" hidden data-wp-bind--hidden="!state.live"><?php esc_html_e( 'Choose a file or drop it here.', 'creative-skateboard-builder' ); ?></p>
		<?php // As a file is sent: its name and thumbnail at once, and how much has gone; the percentage said politely above (#390, D-3826). ?>
		<p class="cbuild-graphic__chosen" hidden data-wp-bind--hidden="!state.view.graphic.chosen">
			<img class="cbuild-graphic__thumb" alt="" data-wp-bind--src="state.view.graphic.thumb">
			<span data-wp-text="state.view.graphic.chosen"></span>
			<progress max="100" aria-label="<?php esc_attr_e( 'Upload progress', 'creative-skateboard-builder' ); ?>" data-wp-bind--hidden="!state.graphicSending" data-wp-bind--value="state.view.graphic.progress"></progress>
		</p>
		<?php // With the script a file is sent as it is chosen, focus kept on the field, and Upload is the plain form's alone (D-2749). ?>
		<button class="cbuild-chip cbuild-graphic__send" type="submit" data-wp-bind--hidden="state.live"><?php esc_html_e( 'Upload', 'creative-skateboard-builder' ); ?></button>
	</form>
	<?php // Under the file field, before a file is chosen, with and without the script: the least size for a sharp print that fills this deck (#378, D-3824). ?>
	<p class="cbuild-graphic__sharp" id="cbuild-graphic-sharp" data-wp-bind--hidden="!state.view.graphic.sharp" data-wp-text="state.view.graphic.sharp"></p>
	<?php // Shown by the script while an upload is on its way, past a moment, and said in the polite region above (D-2254). ?>
	<p class="cbuild-graphic__sending" hidden data-wp-bind--hidden="!state.view.graphic.sending" data-wp-text="state.view.graphic.sending"></p>
</section>

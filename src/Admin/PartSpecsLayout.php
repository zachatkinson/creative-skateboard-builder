<?php
/**
 * How the Part specs panel is laid out: its styles and the measurements it draws side by side.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Part specs panel's look as 1.6.0's PartSpecsPanel reads it. Nothing of this release reads it: the styles are
 * assets/src/inline/admin-part-specs.css (D-1313) and the pairs are `SpecsForm::PAIRS` (the cohesion review's C-37).
 * The class goes once the previous release is 1.7.0.
 *
 * @since 1.6.0
 * @deprecated 1.7.0
 */
final class PartSpecsLayout {

	/**
	 * The panel's own styles, as 1.6.0 printed them: a group's heading is a target 34 pixels high, past the 24 WCAG 2.2
	 * asks for, where the browser's own is 18.
	 *
	 * @deprecated 1.7.0 The panel prints assets/src/inline/admin-part-specs.css (`InlineStyles::PART_SPECS`, L2-29).
	 *
	 * @api 1.6.0's PartSpecsPanel adds it to its style (`src/Admin/PartSpecsPanel.php:216` at v1.6.0), and its code may
	 *      run on this class in the update's request (D-208, D-1450); it goes once the previous release is 1.7.0.
	 */
	public const STYLES = '.cbuild-part-specs summary{padding:8px 12px;cursor:pointer;font-weight:600}'
		// The layer's preview: the part's box at the template's scale, on a chequer that shows what is transparent.
		. '.cbuild-layer__preview{margin:0 12px 12px;display:flex;flex-direction:column;gap:6px}'
		. '.cbuild-layer__box{box-sizing:content-box;border:1px dashed #757575;background:repeating-conic-gradient(#ddd 0 25%,#fff 0 50%) 0 0/16px 16px}'
		. '.cbuild-layer__box img{display:block;inline-size:100%;block-size:100%;object-fit:contain}'
		. '.cbuild-layer__box img[hidden]{display:none}'
		// The Choose button is named for its part, so it wraps inside the panel, where WordPress keeps a button's words
		// on one line: on a phone "Choose an image for Builder test deck 8.0" ran past the panel's edge (D-1000).
		. '.cbuild-part-specs .button.cbuild-layer__choose{max-inline-size:100%;block-size:auto;white-space:normal;line-height:1.5;padding-block:4px;text-align:start}'
		// The Picture card (D-1066): the thumbnail, then Choose and Remove on a line, as WordPress's Featured image box has
		// its image, then its Remove link; the note under them.
		. '.cbuild-layer__actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px}'
		. '.cbuild-part-specs .button-link.cbuild-layer__remove{text-align:start}'
		. '.cbuild-part-specs .cbuild-form__app .cbuild-layer__body{display:flex;flex-direction:column;gap:12px}'
		. '.cbuild-part-specs .cbuild-form__app .cbuild-layer__body>*{margin:0}'
		// The admin kit inside WooCommerce's panel (D-621): its labels float out of the box, and its help is padded
		// as a paragraph of the panel, by WooCommerce's rules for its own fields. DataForm's layout is put back.
		. '.cbuild-part-specs .cbuild-form__app label,.cbuild-part-specs .cbuild-form__app legend{float:none;width:auto;margin:0}'
		. '.cbuild-part-specs .cbuild-form__app p{margin:8px 0 0;padding:0;font-size:12px;line-height:18px}'
		. '.cbuild-part-specs .cbuild-form__app p::after{content:none}'
		. '.cbuild-part-specs .cbuild-form__app :is(input,select,textarea){float:none}'
		. '.cbuild-part-specs .cbuild-form__app :is(input:not([type=checkbox],[type=radio]),select){width:100%}'
		// A box first in its card is held 4 pixels off the card's heading, so each is a target WCAG 2.2 counts apart.
		. '.cbuild-part-specs .cbuild-form__app .components-checkbox-control{padding-block:4px}';

	/**
	 * The measurements a card draws side by side, where both are in it: a deck's width and length, its nose and tail,
	 * the deck widths a truck fits, a truck's height and its class, a wheel's diameter and width, and a sheet of grip's
	 * width and length (the admin styling research's Should 6, D-1066).
	 *
	 * @deprecated 1.7.0 `SpecsForm::PAIRS` (C-37).
	 *
	 * @api 1.6.0's PartSpecsPanel pairs its cards by it (`src/Admin/PartSpecsPanel.php:407` at v1.6.0), and its code may
	 *      run on this class in the update's request (D-208, D-1450); it goes once the previous release is 1.7.0.
	 *
	 * @var list<array{string, string}>
	 */
	public const array PAIRS = array(
		array( 'deck_width', 'deck_length' ),
		array( 'nose_length', 'tail_length' ),
		array( 'deck_min', 'deck_max' ),
		array( 'truck_height', 'height_class' ),
		array( 'wheel_diameter', 'wheel_width' ),
		array( 'grip_width', 'grip_length' ),
	);
}

<?php
/**
 * The classes docs/HOOKS.md promises a theme, in the cart and in the builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every class a theme may style, in one place, so the templates, the cart's hooks, docs/HOOKS.md's tests and the API
 * snapshot (through `ThemeClasses::all()`) read the same names. Moved out of `Options` (D-1094), which names what the
 * plugin stores; these name what it prints.
 */
final class ThemeClasses {

	/**
	 * The classes the plugin puts in a shop's carts, which a theme or a cart drawer may style or group by
	 * (docs/HOOKS.md, Cart): a kit's row, a part's row and its item data, a part's quantity in a classic cart, and a
	 * kit's Edit build link. The script for the Cart and Checkout blocks writes the first two as `cbuild-<role>`.
	 */
	public const CLASS_KIT      = 'cbuild-kit';
	public const CLASS_PART     = 'cbuild-part';
	public const CLASS_QUANTITY = 'cbuild-quantity';
	public const CLASS_EDIT     = 'cbuild-edit';

	/**
	 * The other classes docs/HOOKS.md promises a theme: in the cart, what a kit's line charges for assembly, the
	 * slot's label in a part's Part of words, and a kit's composed picture; in the builder, the places
	 * `cbuild_part_classes` reaches: a part's place in the picture, its layer on the board, its
	 * line in the review and, from 1.1.0, a ready build's tile picture, with its parts' classes merged.
	 */
	public const CLASS_ASSEMBLY     = 'cbuild-assembly';
	public const CLASS_PART_SLOT    = 'cbuild-part__slot';
	public const CLASS_CART_PICTURE = 'cbuild-cart-picture';
	public const CLASS_PICTURE_ITEM = 'cbuild-picture__item';
	public const CLASS_LAYER        = 'cbuild-board__layer';

	/**
	 * The bar's small picture of the deck's photo, which 1.7.0 no longer draws (S6-3, D-1141). Untyped, as
	 * uninstall.php loads this class (D-1478).
	 *
	 * @since 1.0.0
	 * @api 1.6.0's BuilderView reads it, and a request that began on 1.6.0 still runs it on this release's
	 *      ThemeClasses (D-208, D-1610). No class of this release reads it; it goes in 1.8.0.
	 */
	public const CLASS_BAR_PHOTO = 'cbuild-bar__photo';

	public const CLASS_REVIEW_ITEM  = 'cbuild-review__item';
	public const CLASS_PRESET_PHOTO = 'cbuild-preset__photo';

	/**
	 * The brand chips' "N more" button (#98, D-314).
	 *
	 * @since 1.1.0
	 */
	public const CLASS_CHIPS_MORE = 'cbuild-chips__more';

	/**
	 * "N more" with nothing to open (#98).
	 *
	 * @since 1.1.0
	 */
	public const CLASS_CHIPS_MORE_IDLE = 'cbuild-chips__more--idle';

	/**
	 * A brand chip past the row (#98).
	 *
	 * @since 1.1.0
	 */
	public const CLASS_CHIP_PAST = 'cbuild-chips__chip--past';

	/**
	 * The brand chips' row, where its group has "N more" (#98, D-314).
	 *
	 * @since 1.1.0
	 */
	public const CLASS_CHIPS_ROW = 'cbuild-chips__options--row';

	/**
	 * The deck step's compact card lists (#99, D-322).
	 *
	 * @since 1.1.0
	 */
	public const CLASS_CARDS_COMPACT = 'cbuild-cards--compact';

	/**
	 * A card's picture drawn from the deck's layer image (#99).
	 *
	 * @since 1.1.0
	 */
	public const CLASS_CARD_DRAWN = 'cbuild-card__photo--drawn';

	/**
	 * A part's card in a step, where `cbuild_part_classes` lands (#143, D-376).
	 *
	 * @since 1.2.0
	 */
	public const CLASS_CARD = 'cbuild-card';

	/**
	 * A card's own radio (#143).
	 *
	 * @since 1.2.0
	 */
	public const CLASS_CARD_CONTROL = 'cbuild-card__control';

	/**
	 * The picture's root, on the stage (#143).
	 *
	 * @since 1.2.0
	 */
	public const CLASS_PICTURE = 'cbuild-picture';

	/**
	 * The stage, around the picture (#143, D-376).
	 *
	 * @since 1.2.0
	 */
	public const CLASS_STAGE = 'cbuild__stage';

	/**
	 * A step's form (#143, D-376).
	 *
	 * @since 1.2.0
	 */
	public const CLASS_STEP = 'cbuild-step';

	/**
	 * A part's thumbnail on its line in the review, where `cbuild_part_classes` lands too (#132, D-403).
	 *
	 * @since 1.3.0
	 */
	public const CLASS_REVIEW_PHOTO = 'cbuild-review__photo';

	/**
	 * A review thumbnail drawn from the deck's layer image, as its card's is (D-398).
	 *
	 * @since 1.3.0
	 */
	public const CLASS_REVIEW_DRAWN = 'cbuild-review__photo--drawn';

	/**
	 * The place just above a step's card list, which the builder renders empty for another plugin's own element
	 * (#151, D-407).
	 *
	 * @since 1.3.0
	 */
	public const CLASS_ABOVE_CARDS = 'cbuild-step__above-cards';

	/**
	 * The place just above the guide's builds, which the builder renders empty for another plugin's own element
	 * (F41, #164).
	 *
	 * @since 1.4.0
	 */
	public const CLASS_ABOVE_BUILDS = 'cbuild-guide__above-builds';

	/**
	 * A ready build's tile picture when it is the deck's layer image rather than its photo, as a build Help me choose
	 * recommends shows its deck's card picture (D-408).
	 *
	 * @since 1.3.0
	 */
	public const CLASS_PRESET_DRAWN = 'cbuild-preset__photo--drawn';

	/**
	 * The 3D view's classes, which docs/HOOKS.md offers a theme (#139, D-495): its root, View in 3D, the open view, the
	 * canvas's box, the canvas, the camera's buttons, the trick buttons and the message where it can't be shown.
	 *
	 * @since 1.4.0
	 */
	public const CLASS_THREE        = 'cbuild-3d';
	public const CLASS_THREE_OPEN   = 'cbuild-3d__open';
	public const CLASS_THREE_STAGE  = 'cbuild-3d__stage';
	public const CLASS_THREE_FRAME  = 'cbuild-3d__frame';
	public const CLASS_THREE_CANVAS = 'cbuild-3d__canvas';
	public const CLASS_THREE_PLACES = 'cbuild-3d__places';
	public const CLASS_THREE_TRICKS = 'cbuild-3d__tricks';
	public const CLASS_THREE_FAILED = 'cbuild-3d__failed';

	/**
	 * See it at real size's classes, which docs/HOOKS.md offers a theme (the milestone 16 review, S6, D-1070): its
	 * block, its button, its note, its failure line, WebXR's overlay and the desktop's QR dialog.
	 *
	 * @since 1.6.0
	 */
	public const CLASS_AR         = 'cbuild-3d__ar';
	public const CLASS_AR_BUTTON  = 'cbuild-3d__ar-button';
	public const CLASS_AR_NOTE    = 'cbuild-3d__ar-note';
	public const CLASS_AR_FAILED  = 'cbuild-3d__ar-failed';
	public const CLASS_AR_OVERLAY = 'cbuild-3d__ar-overlay';
	public const CLASS_AR_QR      = 'cbuild-3d__qr';

	/**
	 * The picture's root while the 3D view is open (#139, the spec review of milestone 14, S4).
	 *
	 * @since 1.4.0
	 */
	public const CLASS_PICTURE_THREE = 'cbuild-picture--3d';

	/**
	 * The picture's root where the kit's board opens in 3D, laid out for the 3D view from the first paint (D-691).
	 *
	 * @since 1.5.0
	 */
	public const CLASS_PICTURE_FIRST = 'cbuild-picture--first';

	/**
	 * The picture's root where the board opens in 3D and the view fell back to the 2D picture (D-691).
	 *
	 * @since 1.5.0
	 */
	public const CLASS_PICTURE_FLAT = 'cbuild-picture--flat';

	/**
	 * Every class docs/HOOKS.md promises a theme, in the cart and in the builder, in the order HOOKS.md gives them.
	 *
	 * @since 1.6.0
	 * @api tools/api-surface.php calls it by name for the API snapshot.
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		return array(
			self::CLASS_KIT,
			self::CLASS_PART,
			self::CLASS_QUANTITY,
			self::CLASS_EDIT,
			self::CLASS_ASSEMBLY,
			self::CLASS_PART_SLOT,
			self::CLASS_CART_PICTURE,
			self::CLASS_PICTURE_ITEM,
			self::CLASS_LAYER,
			self::CLASS_REVIEW_ITEM,
			self::CLASS_PRESET_PHOTO,
			self::CLASS_CHIPS_MORE,
			self::CLASS_CHIPS_MORE_IDLE,
			self::CLASS_CHIP_PAST,
			self::CLASS_CHIPS_ROW,
			self::CLASS_CARDS_COMPACT,
			self::CLASS_CARD_DRAWN,
			self::CLASS_CARD,
			self::CLASS_CARD_CONTROL,
			self::CLASS_PICTURE,
			self::CLASS_STAGE,
			self::CLASS_STEP,
			self::CLASS_REVIEW_PHOTO,
			self::CLASS_REVIEW_DRAWN,
			self::CLASS_ABOVE_CARDS,
			self::CLASS_ABOVE_BUILDS,
			self::CLASS_PRESET_DRAWN,
			self::CLASS_THREE,
			self::CLASS_PICTURE_THREE,
			self::CLASS_PICTURE_FIRST,
			self::CLASS_PICTURE_FLAT,
			self::CLASS_THREE_OPEN,
			self::CLASS_THREE_STAGE,
			self::CLASS_THREE_FRAME,
			self::CLASS_THREE_CANVAS,
			self::CLASS_THREE_PLACES,
			self::CLASS_THREE_TRICKS,
			self::CLASS_THREE_FAILED,
			self::CLASS_AR,
			self::CLASS_AR_BUTTON,
			self::CLASS_AR_NOTE,
			self::CLASS_AR_FAILED,
			self::CLASS_AR_OVERLAY,
			self::CLASS_AR_QR,
		);
	}
}

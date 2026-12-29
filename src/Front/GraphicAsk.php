<?php
/**
 * What the builder's graphic form asks.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Support\PostedField;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The graphic form's `cbuild_graphic_ask`: Remove takes the graphic off, and anything else is an upload, placed with
 * Fit to deck (D-2155). Read once here for `GraphicFormAnswer`, which does it, and `GraphicForm`, which words the
 * address back; the hook read `'upload'` alone as an upload while the answer took any ask but `'remove'` as one (the
 * 1.14.0 whole read's FRT-102). The form's template writes each value from here.
 *
 * @since 1.14.0
 */
enum GraphicAsk: string {

	case Upload = 'upload';
	case Remove = 'remove';

	/**
	 * What the form sent asks. Read after `GraphicFormAnswer` has checked the form's nonce.
	 *
	 * @since 1.14.0
	 */
	public static function sent(): self {
		return self::Remove->value === PostedField::of( GraphicForm::ASK )->key() ? self::Remove : self::Upload;
	}
}

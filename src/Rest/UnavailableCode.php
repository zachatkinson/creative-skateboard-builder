<?php
/**
 * The code of a failure nothing expected.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `cbuild_unavailable`, named once: the routes' 500 for a failure nothing expected (`BuildArguments::unavailable()`,
 * S12-9, D-1120) and the graphic form's code for the same, which the editor says in the same words
 * (`GraphicFormAnswer::UNAVAILABLE`, P-5, D-3556). Each wrote it as a literal (the 1.14.0 whole read's FRT-103). A
 * class of its own, as the classes that shipped before it gain no constant (D-1351).
 *
 * @since 1.14.0
 */
final class UnavailableCode {

	/**
	 * The code.
	 *
	 * @since 1.14.0
	 */
	public const string CODE = 'cbuild_unavailable';
}

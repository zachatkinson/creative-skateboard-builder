<?php
/**
 * The names a build's add sends under the plugin's field.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What an add to the cart names under `cbuild`, in the Store API's body and the form without the script alike: the
 * review's form writes them, `BuildCheck` and the cart's readers read them, and the builder's script writes them too,
 * held to these by `ConfirmationNamesTest` (the 1.11.0 audit's NF-3, D-3642). The graphic's confirmations are
 * `GraphicLineKeys`' and `GraphicSoftKey`'s.
 *
 * @since 1.11.0
 */
final class BuildRequestKeys {

	/**
	 * The picks, slot key to part ID.
	 *
	 * @since 1.11.0
	 */
	public const string PICKS = 'picks';

	/**
	 * Whether the build is assembled, left out for the kit's own default.
	 *
	 * @since 1.11.0
	 */
	public const string ASSEMBLY = 'assembly';

	/**
	 * From Edit build, the ID of the build in the cart this one takes the place of (D-157).
	 *
	 * @since 1.11.0
	 */
	public const string REPLACE = 'replace';
}

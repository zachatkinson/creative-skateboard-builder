<?php
/**
 * The names of the options and user options this release added.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The names of what 1.7.0 began to store, kept off `Options`: a request that began on 1.6.0 holds 1.6.0's `Options`,
 * which lacks them, and still loads this release's classes that read them (D-1351). `Options::names()` lists the
 * option among every fixed-name option.
 *
 * @since 1.7.0
 */
final class StoredNames {

	/**
	 * Why the last composed picture could not be drawn, one of PictureFiles' reasons, until one is drawn (S12-2,
	 * D-1108). Not autoloaded; it names no shopper.
	 *
	 * @since 1.7.0
	 */
	public const PICTURE_FAILED = 'cbuild_picture_failed';

	/**
	 * How many bytes the composed pictures' folder holds, as the last prune counted it and each picture drawn since
	 * added to it, so a job prunes before it draws only when the folder is at its cap (S12-11, D-1777). Not autoloaded.
	 *
	 * @since 1.7.0
	 */
	public const PICTURE_BYTES = 'cbuild_picture_bytes';

	/**
	 * The user option, on each site, that holds when the customer's saved builds were last erased, in UTC seconds, so
	 * Undo can refuse a build deleted before (S9-1, D-1105). Forgotten once no copy kept for Undo can predate it.
	 *
	 * @since 1.7.0
	 */
	public const ERASED = 'cbuild_erased';
}

<?php
/**
 * The forms My builds answers.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Save build, Rename, Delete and Undo, each by the value of `SavedBuildHooks::FIELD` that sends it, listed once:
 * `SavedBuildForms` listed them to answer one, and `SavedBuildActs` matched three by name and took any other as a
 * delete (the 1.14.0 whole read's FRT-215). The values stay `SavedBuildHooks`' constants, which 1.13.0's code and the
 * templates read (D-208).
 *
 * @since 1.14.0
 */
enum SavedBuildForm: string {

	case Save    = SavedBuildHooks::SAVE;
	case Rename  = SavedBuildHooks::RENAME;
	case Delete  = SavedBuildHooks::DELETE;
	case Restore = SavedBuildHooks::RESTORE;
}

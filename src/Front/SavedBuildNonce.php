<?php
/**
 * The nonce action of each My builds form.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The action a My builds form's nonce is made and checked with: Save build's is the form's alone, as the review
 * sends it before the build has a UUID; Rename's, Delete's and Undo's each name the build, so a nonce for one build
 * can't act on another. One function for the forms printed and the answer that checks them (COH-D-15, D-2362), a
 * class of its own as a release adds no static method to one the previous release shipped (D-1351).
 *
 * @since 1.9.0
 */
final class SavedBuildNonce {

	/**
	 * The action for a form.
	 *
	 * @since 1.9.0
	 *
	 * @param string $form What the form does: one of SavedBuildHooks' SAVE, RENAME, DELETE and RESTORE.
	 * @param string $uuid The build's UUID; Save build's names none.
	 */
	public static function action( string $form, string $uuid ): string {
		return SavedBuildHooks::SAVE === $form ? $form : $form . '_' . $uuid;
	}
}

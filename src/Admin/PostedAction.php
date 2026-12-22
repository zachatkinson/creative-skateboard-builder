<?php
/**
 * What an admin form asked for.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Support\PostedField;
use CreativeBranding\SkateboardBuilder\Support\StaffCapability;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The action an admin form sent under `cbuild_action`, once who sent it may ask and the nonce is theirs. The import,
 * the Catalogue check and the size charts each read it, the check comparing the post as sent (the 1.9.0 release
 * audit's COH-B-6, D-2346).
 *
 * @since 1.9.0
 */
final class PostedAction {

	/**
	 * The action, as a key; null where none was sent or who sent it may not ask. A nonce that is not theirs stops the
	 * request (`check_admin_referer()`).
	 *
	 * @since 1.9.0
	 *
	 * @param string $nonce The form's nonce action.
	 */
	public static function of( string $nonce ): ?string {
		if ( ! isset( $_POST['cbuild_action'] ) || ! StaffCapability::held() ) {
			return null;
		}
		check_admin_referer( $nonce );
		return PostedField::of( 'cbuild_action' )->key();
	}
}

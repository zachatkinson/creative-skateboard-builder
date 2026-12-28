<?php
/**
 * The account an email address names, for the privacy tools.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The account an email address names, read one way by the saved builds' and the graphics' privacy tools (the whole
 * service read's W1-11, D-3926; the 1.14.0 audit's ADM-514).
 *
 * @since 1.13.0
 */
final class PrivacyAccount {

	/**
	 * The account's user ID.
	 *
	 * @since 1.13.0
	 *
	 * @param string $email The email address.
	 * @return int|null Null where no account has the address.
	 */
	public static function of( string $email ): ?int {
		$user = get_user_by( 'email', $email );
		return $user instanceof WP_User ? $user->ID : null;
	}
}

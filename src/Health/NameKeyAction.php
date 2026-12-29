<?php
/**
 * "Use this site's key", posted from Site Health's check of the graphics' name key.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Service\NameKeyHolds;
use CreativeBranding\SkateboardBuilder\Support\Posted;
use CreativeBranding\SkateboardBuilder\Support\StaffCapability;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the key shoppers' graphics are named by is not the folder's, `NameKeyHealth` offers staff this site's key: the
 * folder is marked with it, and the clean-up starts again. Safe, as each graphic's files are read and deleted by the
 * stem its record keeps first (the lane audit of A4's fixes, should-fixes 2 and 3, D-2715). Staff who manage the shop
 * alone, with the form's nonce. A class of its own, one job, as `GraphicReviewActions` is.
 *
 * @since 1.10.0
 */
final class NameKeyAction {

	/**
	 * The admin-post action and the nonce's.
	 *
	 * @since 1.10.0
	 */
	public const string ADOPT = 'cbuild_graphic_name_key';

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicFiles $files The graphics' folder, built when the form is posted.
	 */
	public function __construct( private Closure $files ) {}

	/**
	 * Mark the folder with the site's key and send staff back to Site Health, or refuse.
	 *
	 * @since 1.10.0
	 */
	public function adopt(): void {
		if ( ! StaffCapability::held() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change the key shoppers\' graphics are named by.', 'creative-skateboard-builder' ), '', array( 'response' => 403 ) );
		}
		$nonce = Posted::text( '_wpnonce' );
		if ( false === wp_verify_nonce( $nonce, self::ADOPT ) ) {
			// With the link back it asks for, as the failure below has (the rotation read's ROT-A-503).
			wp_die(
				esc_html__( 'This form has expired. Go back to Site Health and try again.', 'creative-skateboard-builder' ),
				'',
				array(
					'response'  => 403,
					'back_link' => true,
				)
			);
		}
		if ( ! NameKeyHolds::adopted( ( $this->files )() ) ) {
			// Said, where Site Health would only show the same test again (the release audit's UPD-4, D-2838).
			wp_die(
				esc_html__( 'The key could not be used: the server could not make it, or could not write to the folder shoppers\' graphics are kept in. Check that the uploads folder can be written to, then go back to Site Health and try again.', 'creative-skateboard-builder' ),
				'',
				array(
					'response'  => 500,
					'back_link' => true,
				)
			);
		}
		// admin-post.php ends the request after the action, its last statement (wp-admin/admin-post.php:82 in WordPress
		// 7.2), so the redirect needs no exit of its own (D-2725).
		wp_safe_redirect( admin_url( 'site-health.php' ) ); // phpcs:ignore WordPressVIPMinimum.Security.ExitAfterRedirect.NoExit -- admin-post.php ends the request after the action, as above.
	}
}

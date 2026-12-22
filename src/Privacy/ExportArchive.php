<?php
/**
 * What an export's archive holds of the shopper's graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\BilledGraphics;
use CreativeBranding\SkateboardBuilder\Service\GraphicPrivacy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The images an export's archive holds, the account's and those on the orders billed to the address (D-2225, SEC-6,
 * D-2834), put in it, and the owner told where they could not all be (D-2381). Apart from the hooks, whose callback
 * reads the request and calls this (the whole service read's W1-4, D-3926), so it is unit tested, as
 * `BilledGraphicAnswers` is.
 *
 * @since 1.13.0
 */
final class ExportArchive {

	/**
	 * The images the archive holds, by their names in its folder.
	 *
	 * @since 1.13.0
	 *
	 * @param Closure(): GraphicPrivacy        $graphics An account's graphics, built only where there is an account.
	 * @param (Closure(): BilledGraphics)|null $billed   The orders' graphics, or null in a copy an earlier release's
	 *                                                   container built.
	 * @param string                           $email    The address the export is for; empty for none.
	 * @param int|null                         $user     The account the address names, or null for none.
	 * @return array<string, string> Each image's path, by its name in the folder.
	 */
	public static function files( Closure $graphics, ?Closure $billed, string $email, ?int $user ): array {
		$files = null === $user ? array() : $graphics()->files( $user );
		if ( '' !== $email && null !== $billed ) {
			// Those on the orders billed to the address too, a guest's among them (SEC-6, D-2834).
			// No account is 0, which leaves no owner's graphics out.
			$files += $billed()->files( $email, (int) $user );
		}
		return $files;
	}

	/**
	 * Put the images in the archive. WordPress sends the archive anyway, so where they could not all be put in, the
	 * owner is told in the log, with the request's ID alone (the 1.9.0 audit's ALL-D-1, D-2381).
	 *
	 * @since 1.13.0
	 *
	 * @param string                   $archive The archive's path.
	 * @param array<string, string>    $files   Each image's path, by its name in the folder.
	 * @param (Closure(): Logger)|null $log     The log, built only when it is written to; null in a copy an earlier
	 *                                          release's container built.
	 * @param int                      $request The export request's ID.
	 */
	public static function fill( string $archive, array $files, ?Closure $log, int $request ): void {
		if ( array() !== $files && ! GraphicArchive::fill( $archive, $files ) && null !== $log ) {
			$log()->log( Logger::WARNING, sprintf( 'The uploaded graphics could not all be put in the archive of personal data export request %d.', $request ) );
		}
	}
}

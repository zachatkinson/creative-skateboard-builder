<?php
/**
 * The composed pictures' Site Health verdict.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\PictureFailure;
use CreativeBranding\SkateboardBuilder\Port\PictureFiles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether this host can make pictures, for Site Health: read from the files and the last failure, not from the
 * pictures service, which names and finds pictures (C-103, D-1353). `ComposedPictures::health()` answers with it, so
 * Site Health, built by any release's container, asks as it did.
 *
 * `FAILED`, the code from 1.7.0 for a last picture that could not be drawn (S12-2), is here and not on
 * `ComposedPictures` beside the other codes: a request that began on 1.6.0 can hold 1.6.0's `ComposedPictures`, which
 * lacks it (D-1351).
 *
 * @since 1.7.0
 */
final class PictureHealth {

	/**
	 * The last picture could not be drawn.
	 *
	 * @since 1.7.0
	 */
	public const string FAILED = 'pictures_failed';

	/**
	 * The verdict: no library for a use's type first, as nothing could be drawn anyway; then a folder it cannot write;
	 * then the last picture that failed.
	 *
	 * @since 1.7.0 From 0.7.0, in `ComposedPictures::health()`.
	 *
	 * @param PictureFiles        $files   The pictures' files.
	 * @param PictureFailure|null $failure Where the last failure is kept; null in a 1.6.0 container's service.
	 * @return array{status: string, code: string}
	 */
	public static function of( PictureFiles $files, ?PictureFailure $failure ): array {
		$code = self::code( $files, $failure );
		return array(
			'status' => ComposedPictures::HEALTH_FINE === $code ? Health::GOOD : Health::RECOMMENDED,
			'code'   => $code,
		);
	}

	/**
	 * The first thing that stops a picture, or `HEALTH_FINE`.
	 *
	 * @param PictureFiles        $files   The pictures' files.
	 * @param PictureFailure|null $failure Where the last failure is kept.
	 */
	private static function code( PictureFiles $files, ?PictureFailure $failure ): string {
		foreach ( ComposedPictures::CANVASES as [ , , $type ] ) {
			if ( null === $files->library( $type ) ) {
				return ComposedPictures::HEALTH_NO_LIBRARY;
			}
		}
		if ( ! $files->writable() ) {
			return ComposedPictures::HEALTH_UNWRITABLE;
		}
		return '' === ( $failure?->failure() ?? '' ) ? ComposedPictures::HEALTH_FINE : self::FAILED;
	}
}

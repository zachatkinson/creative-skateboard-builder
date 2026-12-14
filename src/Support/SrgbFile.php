<?php
/**
 * The sRGB ICC profile, read from its path.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sRGB profile a graphic and its print file are turned into and carry, read from the path its constructor is given:
 * the shipped `data/sRGB-v4.icc` (`SrgbProfile`) wherever the container builds it, another only in a test (#294's
 * lane audit, 4, D-2735). No hook moves it: print colour is sRGB alone (D-2546), and a wrong path would refuse every
 * graphic with a profile and every print file.
 *
 * @since 1.10.0
 */
final readonly class SrgbFile {

	/**
	 * The profile's path; empty for the shipped one.
	 *
	 * @var string
	 */
	private string $path;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param string $path The profile's path; empty, as the container leaves it, for the shipped one.
	 */
	public function __construct( string $path = '' ) {
		$this->path = '' === $path ? CBUILD_PATH . SrgbProfile::FILE : $path;
	}

	/**
	 * The profile's bytes, or null where the file is not there to read.
	 *
	 * @since 1.10.0
	 */
	public function bytes(): ?string {
		if ( ! is_readable( $this->path ) ) {
			return null;
		}
		$bytes = LocalDisk::open()->get_contents( $this->path );
		return is_string( $bytes ) && '' !== $bytes ? $bytes : null;
	}
}

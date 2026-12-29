<?php
/**
 * The layer images' renditions' names, and what is made, kept and cleared of them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Picture\Renditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WpLayerRenditions' rules: a rendition's name, the image's ID then a hash of its file then its pixels and type, so a
 * replaced file's renditions are told apart and cleared, and what an image editor's save is said to have done.
 * WpLayerRenditions reads and writes the files through WordPress, so the rules are unit tested apart from it (TEST-1,
 * D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `WpLayerRenditions::name()`, `::stem()`, part of `::isRendition()`, `::clear()`,
 *              `::save()`, `::make()` and `::sources()`.
 */
final class RenditionNames {

	/**
	 * The characters of an image's hash every name of its renditions holds.
	 */
	private const int STEM = 20;

	/**
	 * Each rendition of an image, in Renditions' types' order, each in every size: its type, its file's name and its
	 * pixels.
	 *
	 * @since 1.9.0
	 *
	 * @param int                   $attachment The image's attachment ID.
	 * @param string                $stem       The image's hash.
	 * @param list<array{int, int}> $sizes      Pixels across and along.
	 * @return list<array{0: string, 1: string, 2: array{int, int}}>
	 */
	public static function each( int $attachment, string $stem, array $sizes ): array {
		$each = array();
		foreach ( Renditions::TYPES as $mime => $extension ) {
			foreach ( $sizes as $size ) {
				$each[] = array( $mime, self::prefix( $attachment, $stem ) . $size[0] . 'x' . $size[1] . '.' . $extension, $size );
			}
		}
		return $each;
	}

	/**
	 * The hash every rendition of an image starts with: of its ID, its file's name and its size, so a file replaced
	 * under the same attachment gives new names.
	 *
	 * @since 1.9.0
	 *
	 * @param int    $attachment The attachment's ID.
	 * @param string $name       Its file's name.
	 * @param int    $bytes      Its file's size, 0 where it cannot be read.
	 */
	public static function stem( int $attachment, string $name, int $bytes ): string {
		return substr( hash( 'sha256', $attachment . '|' . $name . '|' . $bytes ), 0, self::STEM );
	}

	/**
	 * Whether a clear deletes a file of the image's: every one where no stem is kept, else those of another stem.
	 *
	 * @since 1.9.0
	 *
	 * @param string      $name       The file's name, which starts with the image's ID.
	 * @param int         $attachment The image's attachment ID.
	 * @param string|null $stem       The image's hash now, or null to clear every rendition.
	 */
	public static function cleared( string $name, int $attachment, ?string $stem ): bool {
		return null === $stem || ! str_starts_with( $name, self::prefix( $attachment, $stem ) );
	}

	/**
	 * Whether a name is one of the renditions' own, any image's, in any of their types.
	 *
	 * @since 1.9.0
	 *
	 * @param string $name The file's name.
	 */
	public static function named( string $name ): bool {
		// The types' extensions are plain words, so they go into the pattern as they are.
		return 1 === preg_match( '/^\d+-[0-9a-f]{' . self::STEM . '}-\d+x\d+\.(' . implode( '|', Renditions::TYPES ) . ')$/', $name );
	}

	/**
	 * The pixels to resize to: none where the image is that size already.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed           $original The image's size, as wp_getimagesize() gives it.
	 * @param array{int, int} $size     The rendition's pixels.
	 * @return array{int, int}|null
	 */
	public static function resize( mixed $original, array $size ): ?array {
		return is_array( $original ) && array( $original[0] ?? null, $original[1] ?? null ) === $size ? null : $size;
	}

	/**
	 * What every rendition's name of an image's file starts with: its ID and its hash.
	 *
	 * @param int    $attachment The image's attachment ID.
	 * @param string $stem       The image's hash.
	 */
	private static function prefix( int $attachment, string $stem ): string {
		return $attachment . '-' . $stem . '-';
	}
}

<?php
/**
 * The print file's name in the private graphics folder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * A graphic's print file sits beside it in the private folder, named by its token and its type (D-2207), so that the
 * graphic's removal, on the shop's schedule or an erasure request, removes it too.
 *
 * @since 1.10.0
 */
final class PrintFile {

	/**
	 * Each type the print file may be made in, by the setting's value, with its file's ending.
	 *
	 * @since 1.10.0
	 */
	public const array ENDINGS = array(
		'png'  => 'png',
		'jpeg' => 'jpg',
	);

	/**
	 * A graphic's print file's name, in a type: PNG for any other.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param string $type  The type, as the setting has it.
	 */
	public static function name( string $token, string $type ): string {
		return $token . '.print.' . ( self::ENDINGS[ $type ] ?? self::ENDINGS['png'] );
	}

	/**
	 * Each name a graphic's print file may have.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @return list<string>
	 */
	public static function names( string $token ): array {
		return array_map( static fn( string $type ): string => self::name( $token, $type ), array_keys( self::ENDINGS ) );
	}
}

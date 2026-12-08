<?php
/**
 * The token that names a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function bin2hex;
use function preg_match;

/**
 * Each graphic is named by 32 lowercase hex digits, made from 16 random bytes on the server. It is its file's name and
 * its address in the route, so nothing a request sends reaches a path (spec: Your own graphic, Names and paths).
 *
 * @since 1.9.0
 */
final class GraphicToken {

	/**
	 * A token, as the route's pattern matches it.
	 *
	 * @since 1.9.0
	 */
	public const string ROUTE = '[0-9a-f]{32}';

	/**
	 * A token from random bytes.
	 *
	 * @since 1.9.0
	 *
	 * @param string $random Sixteen random bytes.
	 */
	public static function of( string $random ): string {
		return bin2hex( $random );
	}

	/**
	 * Whether a text is a token.
	 *
	 * @since 1.9.0
	 *
	 * @param string $text The text.
	 */
	public static function is( string $text ): bool {
		return 1 === preg_match( '/\A' . self::ROUTE . '\z/', $text );
	}

	/**
	 * The names a token's file may have, one for each type's ending: what is deleted where the type is not known, as
	 * when a record is deleted by another path (audit SEC-3, D-2272).
	 *
	 * @since 1.9.0
	 *
	 * @param string $token The token.
	 * @return list<string>
	 */
	public static function files( string $token ): array {
		$names = array();
		foreach ( GraphicType::cases() as $type ) {
			$names[] = $token . '.' . $type->extension();
		}
		return $names;
	}

	/**
	 * The token a file of the graphics' folder is named by, or null where the name is no graphic's.
	 *
	 * @since 1.9.0
	 *
	 * @param string $name The file's name.
	 */
	public static function ofFile( string $name ): ?string {
		$token = strstr( $name, '.', true );
		return false !== $token && self::is( $token ) && in_array( $name, self::files( $token ), true ) ? $token : null;
	}
}

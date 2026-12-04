<?php
/**
 * What a slot's key is made of.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function preg_match;

/**
 * A slot's key: a lower-case letter, then up to 31 lower-case letters, digits and underscores. The kit's own check
 * (`Fields::isKey()`), the state route's and the abilities' schema (`Rest\BuildArguments::KEY`) and
 * `schema/kit-slots.json` all read it from here (the 1.7.0 release audit's COH-8).
 *
 * @since 1.7.0
 */
final class KeyPattern {

	/**
	 * The key's characters, with no anchors.
	 *
	 * @since 1.7.0
	 */
	public const string BODY = '[a-z][a-z0-9_]{0,31}';

	/**
	 * The key whole, as a JSON Schema pattern: `(?!\n)$` ends it as `\z` does, which JSON Schema's patterns lack.
	 *
	 * @since 1.7.0
	 */
	public const string SCHEMA = '^' . self::BODY . '(?!\n)$';

	/**
	 * Whether a string is a key.
	 *
	 * @since 1.7.0
	 *
	 * @param string $value The string.
	 */
	public static function is( string $value ): bool {
		return 1 === preg_match( '/\A' . self::BODY . '\z/', $value );
	}
}

<?php
/**
 * Text folded for a search, as a test asks it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\TextFolding;

/**
 * Lower case, as `WpTextFolding` folds the plain letters; `accentless()` folds the few accents the tests type too, and
 * `kept()` folds nothing, for a test of what a search does with case. One double where the tests wrote their own (the
 * 1.11.0 release audit's ALL-K5-5).
 */
final class FakeTextFolding implements TextFolding {

	private const ACCENTS = array(
		'é' => 'e',
		'É' => 'e',
		'í' => 'i',
	);

	/**
	 * @param bool                  $lower   Whether the text is lower-cased.
	 * @param array<string, string> $accents The accents folded, each to its letter.
	 */
	private function __construct( private readonly bool $lower, private readonly array $accents ) {}

	/**
	 * Lower case.
	 */
	public static function lower(): self {
		return new self( true, array() );
	}

	/**
	 * Lower case, with the accents the tests type folded to their letters.
	 */
	public static function accentless(): self {
		return new self( true, self::ACCENTS );
	}

	/**
	 * The text as it is.
	 */
	public static function kept(): self {
		return new self( false, array() );
	}

	public function fold( string $text ): string {
		$folded = strtr( $text, $this->accents );
		return $this->lower ? strtolower( $folded ) : $folded;
	}
}

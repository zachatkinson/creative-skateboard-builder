<?php
/**
 * One thing the Catalogue check found.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A code and what it is about, never words: the screen and the command line add those, in the reader's language.
 *
 * @since 0.3.0
 */
final readonly class CheckFinding {

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param string                $code   One of `CatalogueCheck`'s codes.
	 * @param int                   $part   The product's or variation's ID, 0 when it is not about a part.
	 * @param int                   $kit    The kit product's ID, 0 when it is not about a kit.
	 * @param string                $slot   The slot's key, '' when it is not about a slot.
	 * @param string                $spec   The spec key, '' when it is not about a spec.
	 * @param array<string, string> $values What else the words need, by name.
	 */
	public function __construct(
		public string $code,
		public int $part = 0,
		public int $kit = 0,
		public string $slot = '',
		public string $spec = '',
		public array $values = array()
	) {}

	/**
	 * Whether it is a size only the 3D view assumes: the part is still offered and drawn, so there is nothing to fix
	 * (D-485). Site Health and the Catalogue check read it here alike (the cohesion review's C-51).
	 *
	 * @since 1.7.0
	 */
	public function isSceneOnly(): bool {
		return CatalogueCheck::ASSUMED === $this->code && CatalogueCheck::SCENE_ASSUMED === ( $this->values['note'] ?? '' );
	}

	/**
	 * How many parts findings are about, each part once however many kits' slots it is found in.
	 *
	 * @since 1.7.0
	 *
	 * @param array<CheckFinding> $found The findings.
	 */
	public static function parts( array $found ): int {
		return count( array_unique( array_map( static fn( CheckFinding $finding ): int => $finding->part, $found ) ) );
	}
}

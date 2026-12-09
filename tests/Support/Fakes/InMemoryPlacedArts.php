<?php
/**
 * Placements kept in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\PlacedArts;

/**
 * Each kit's placed graphic, as the session would keep it.
 */
final class InMemoryPlacedArts implements PlacedArts {

	/**
	 * The placements, by kit.
	 *
	 * @var array<int, array{token: string, at: string}>
	 */
	public array $kept = array();

	public function of( int $kit ): ?array {
		return $this->kept[ $kit ] ?? null;
	}

	public function keep( int $kit, string $token, string $at ): void {
		$this->kept[ $kit ] = array(
			'token' => $token,
			'at'    => $at,
		);
	}

	public function forget( int $kit ): void {
		unset( $this->kept[ $kit ] );
	}
}

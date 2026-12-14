<?php
/**
 * The orders that hold graphics, kept in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\GraphicHolds;
use DateTimeImmutable;

/**
 * Each hold and release asked for, in turn.
 */
final class FakeGraphicHolds implements GraphicHolds {

	/**
	 * Each call: `hold` or `release`, the token, the order and, for a release, when.
	 *
	 * @var list<array{0: string, 1: string, 2: int, 3?: int}>
	 */
	public array $calls = array();

	public function hold( string $token, int $order ): void {
		$this->calls[] = array( 'hold', $token, $order );
	}

	public function release( string $token, int $order, DateTimeImmutable $at ): void {
		$this->calls[] = array( 'release', $token, $order, $at->getTimestamp() );
	}
}

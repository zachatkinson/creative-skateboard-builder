<?php
/**
 * The decisions an approval said.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\ReviewTold;

final class FakeReviewTold implements ReviewTold {

	/**
	 * Each decision said, in order.
	 *
	 * @var list<array<int, int|string|bool>>
	 */
	public array $said = array();

	public function approved( int $order, int $item ): void {
		$this->said[] = array( 'approved', $order, $item );
	}

	public function refused( int $order, int $item, string $reason, bool $refunded ): void {
		$this->said[] = array( 'refused', $order, $item, $reason, $refunded );
	}
}

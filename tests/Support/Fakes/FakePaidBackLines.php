<?php
/**
 * A fake of the deck lines' paid-back marks.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PaidBack;
use CreativeBranding\SkateboardBuilder\Port\PaidBackLines;

/**
 * Each line's mark by `order:item`, the refunds recorded, what WooCommerce says when it won't record one, and the
 * lines a refund settles.
 */
final class FakePaidBackLines implements PaidBackLines {

	/**
	 * Each line's mark.
	 *
	 * @var array<string, PaidBack>
	 */
	public array $marks = array();

	/**
	 * Each refund recorded: order, item and reason.
	 *
	 * @var list<array{0: int, 1: int, 2: string}>
	 */
	public array $recorded = array();

	/**
	 * What WooCommerce says when it won't record a refund; null records it.
	 */
	public ?string $failure = null;

	/**
	 * The lines each refund settles, by the refund's ID.
	 *
	 * @var array<int, list<int>>
	 */
	public array $settles = array();

	public function paidBack( int $order, int $item ): ?PaidBack {
		return $this->marks[ $order . ':' . $item ] ?? null;
	}

	public function keep( int $order, int $item, PaidBack $paid ): void {
		$this->marks[ $order . ':' . $item ] = $paid;
	}

	public function record( int $order, int $item, string $reason ): ?string {
		$this->recorded[] = array( $order, $item, $reason );
		return $this->failure;
	}

	public function settled( int $order, int $refund ): array {
		return $this->settles[ $refund ] ?? array();
	}
}

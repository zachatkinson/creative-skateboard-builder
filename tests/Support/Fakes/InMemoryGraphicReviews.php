<?php
/**
 * Orders' graphics kept in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;

/**
 * Each order's lines by ID, the refunds asked for, whether they are made, and the notes added.
 */
final class InMemoryGraphicReviews implements GraphicReviews {

	/**
	 * Each order's graphic lines, by the line's ID.
	 *
	 * @var array<int, array<int, array{line: GraphicLine, review: Review, print: string}>>
	 */
	public array $orders = array();

	/**
	 * Each refund asked for: the order, the line, the reason and the note for staff where it goes by hand.
	 *
	 * @var list<array{int, int, string, string}>
	 */
	public array $refunds = array();

	/**
	 * Whether a refund is made.
	 */
	public bool $refunding = true;

	/**
	 * Each note: the order, the note and whether the shopper is told it.
	 *
	 * @var list<array{int, string, bool}>
	 */
	public array $notes = array();

	public function lines( int $order ): array {
		return $this->orders[ $order ] ?? array();
	}

	public function decide( int $order, int $item, Review $review ): void {
		$this->orders[ $order ][ $item ]['review'] = $review;
	}

	public function refund( int $order, int $item, string $reason, string $byHand ): bool {
		$this->refunds[] = array( $order, $item, $reason, $byHand );
		return $this->refunding;
	}

	public function printed( int $order, int $item, string $file ): void {
		$this->orders[ $order ][ $item ]['print'] = $file;
	}

	public function note( int $order, string $note, bool $customer ): void {
		$this->notes[] = array( $order, $note, $customer );
	}
}

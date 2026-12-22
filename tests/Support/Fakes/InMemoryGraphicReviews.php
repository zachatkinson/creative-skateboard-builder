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
use CreativeBranding\SkateboardBuilder\Port\LineRefunds;
use CreativeBranding\SkateboardBuilder\Port\LineStock;
use CreativeBranding\SkateboardBuilder\Port\LineTakeOff;
use CreativeBranding\SkateboardBuilder\Port\OrderNotes;
use CreativeBranding\SkateboardBuilder\Port\OrderStanding;
use CreativeBranding\SkateboardBuilder\Port\ReviewLocks;

/**
 * Each order's lines by ID, the refunds asked for, whether they are made, the lines restocked and taken off, and the
 * notes added.
 */
final class InMemoryGraphicReviews implements GraphicReviews, ReviewLocks, LineRefunds, LineStock, LineTakeOff, OrderNotes, OrderStanding {

	/**
	 * Each order's graphic lines, by the line's ID.
	 *
	 * @var array<int, array<int, array{line: GraphicLine, review: Review, print: string}>>
	 */
	public array $orders = array();

	/**
	 * Each line taken off its order's total: the order and the line.
	 *
	 * @var list<array{int, int}>
	 */
	public array $takenOff = array();

	/**
	 * Each line put back in stock: the order and the line.
	 *
	 * @var list<array{int, int}>
	 */
	public array $restocked = array();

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
	 * What a refund that fails says: empty where the line was gone meanwhile (W5-1).
	 *
	 * @var string
	 */
	public string $refusedWith = 'The gateway refused.';

	/**
	 * Each note: the order, the note and whether the shopper is told it.
	 *
	 * @var list<array{int, string, bool}>
	 */
	public array $notes = array();

	/**
	 * The lines a refusal holds, as `order:item` (D-2691): when it was taken, or true for a hold another request keeps
	 * whatever its age.
	 *
	 * @var array<string, int|true>
	 */
	public array $locked = array();

	/**
	 * Each lock and unlock asked for, in order.
	 *
	 * @var list<string>
	 */
	public array $locks = array();

	/**
	 * Whether the order is paid, and whether it ended (D-2692).
	 */
	public bool $paid  = true;
	public bool $ended = false;

	/**
	 * Whether the payment method sends a refund itself (D-2826).
	 */
	public bool $sends = true;

	/**
	 * A line that is deleted while its refusal's lock is taken, as `order:item`: another request removed it between
	 * the refusal's first read and its second.
	 */
	public string $leaves = '';

	/**
	 * Each order lines() read, in order (the 1.11.0 audit's ALL-C-18).
	 *
	 * @var list<int>
	 */
	public array $read = array();

	public function lines( int $order ): array {
		$this->read[] = $order;
		return $this->orders[ $order ] ?? array();
	}

	public function decide( int $order, int $item, Review $review ): void {
		$this->orders[ $order ][ $item ]['review'] = $review;
	}

	public function refund( int $order, int $item, string $reason, string $byHand ): ?string {
		$this->refunds[] = array( $order, $item, $reason, $byHand );
		return $this->refunding ? null : $this->refusedWith;
	}

	public function restock( int $order, int $item ): void {
		$this->restocked[] = array( $order, $item );
	}

	public function takeOff( int $order, int $item ): void {
		$this->takenOff[] = array( $order, $item );
	}

	public function byHand( int $order, int $item ): bool {
		return ! $this->sends;
	}

	public function lock( int $order, int $item, int $now ): bool {
		$this->locks[] = 'lock';
		$held          = $this->locked[ $order . ':' . $item ] ?? null;
		// A hold older than ReviewLockRepository's five minutes was left by a request that stopped, and is taken over
		// (the 1.11.0 release audit's ALL-K2-20).
		if ( true === $held || ( is_int( $held ) && $now - $held < 300 ) ) {
			return false;
		}
		$this->locked[ $order . ':' . $item ] = $now;
		if ( $order . ':' . $item === $this->leaves ) {
			unset( $this->orders[ $order ][ $item ] );
		}
		return true;
	}

	public function unlock( int $order, int $item ): void {
		$this->locks[] = 'unlock';
		unset( $this->locked[ $order . ':' . $item ] );
	}

	public function paid( int $order ): bool {
		return $this->paid;
	}

	public function ended( int $order ): bool {
		return $this->ended;
	}

	public function printed( int $order, int $item, string $file ): void {
		$this->orders[ $order ][ $item ]['print'] = $file;
	}

	public function note( int $order, string $note, bool $customer ): void {
		$this->notes[] = array( $order, $note, $customer );
	}
}

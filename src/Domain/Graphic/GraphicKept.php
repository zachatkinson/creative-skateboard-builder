<?php
/**
 * How long a graphic orders hold, or have let go, is kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use DateTimeImmutable;

use function array_key_exists;
use function max;

/**
 * The unordered clock from an order's end and from a refusal (D-2448, D-2496, D-2507). A graphic is held by the orders
 * still going that bought it; a cancelled, failed or refunded order, and a refused line, let it go. One no order there
 * holds is deleted the shop's unordered days after it came or after it was let go, whichever is later. One that orders
 * hold is kept while any of them is not completed, then for the ordered days after the last of them was. An order that
 * is gone holds nothing, as `GraphicRetention` has it (spec: Your own graphic, Retention).
 *
 * @since 1.10.0
 */
final readonly class GraphicKept {

	/**
	 * Seconds in a day.
	 */
	private const int DAY = 86400;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicRetention       $retention The shop's days.
	 * @param DateTimeImmutable      $uploaded  When it came.
	 * @param DateTimeImmutable|null $released  When the last order holding it let it go, or null.
	 * @param list<int>              $orders    The orders that hold it.
	 */
	public function __construct( private GraphicRetention $retention, private DateTimeImmutable $uploaded, private ?DateTimeImmutable $released, private array $orders ) {}

	/**
	 * A graphic's keeping as the daily run reads it: its orders that ended let go of it from when each was last
	 * changed, whether or not the plugin saw them end (A4's audit, A-5, D-2690). The one reading of it, which the saved
	 * build's "kept until" takes too (the release audit's P-2, D-2837).
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicRetention              $retention The shop's days.
	 * @param Graphic                       $graphic   The graphic.
	 * @param array<int, DateTimeImmutable> $ended     Its orders that ended, each with when it was last changed.
	 */
	public static function of( GraphicRetention $retention, Graphic $graphic, array $ended ): self {
		$orders   = array();
		$released = $graphic->released;
		foreach ( HoldingOrders::of( $graphic ) as $order ) {
			if ( ! isset( $ended[ $order ] ) ) {
				$orders[] = $order;
				continue;
			}
			$released = null === $released ? $ended[ $order ] : max( $released, $ended[ $order ] );
		}
		return new self( $retention, $graphic->uploaded, $released, $orders );
	}

	/**
	 * When it is to be deleted, or null while an order there that holds it is not completed.
	 *
	 * @since 1.10.0
	 *
	 * @param array<int, DateTimeImmutable|null> $held The orders there, each with when it was completed, or null.
	 */
	public function endsAt( array $held ): ?DateTimeImmutable {
		$last = null;
		foreach ( $this->orders as $order ) {
			if ( ! array_key_exists( $order, $held ) ) {
				continue;
			}
			$completed = $held[ $order ];
			if ( null === $completed ) {
				return null;
			}
			$last = null === $last ? $completed : max( $last, $completed );
		}
		$from   = null === $this->released ? $this->uploaded : max( $this->uploaded, $this->released );
		$unheld = $from->setTimestamp( $from->getTimestamp() + $this->retention->unorderedDays * self::DAY );
		// With no order there holding it, the last is null and so is the ordered clock's end.
		$finished = $this->retention->endsAt( $this->uploaded, true, $last );
		// The later of the ordered clock and the unordered one from the last to let go (A4's audit, A-4, D-2689): an
		// order that let go since another was completed may be paid on a second try, and holds it again.
		return null === $finished ? $unheld : max( $unheld, $finished );
	}

	/**
	 * Whether it is due to be deleted now.
	 *
	 * @since 1.10.0
	 *
	 * @param array<int, DateTimeImmutable|null> $held The orders there, each with when it was completed, or null.
	 * @param DateTimeImmutable                  $now  The Clock's now.
	 */
	public function due( array $held, DateTimeImmutable $now ): bool {
		$ends = $this->endsAt( $held );
		return null !== $ends && $ends <= $now;
	}
}

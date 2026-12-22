<?php
/**
 * The parts' rows forgotten when the request ends, and a read older than a forget not kept.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KeptPartFacts;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * C-68 (D-1353): the rows' delete is the kept facts' job, so they ask for it at shutdown, not their owner. #392
 * (D-3875): a request that read a part before the shop changed it, and writes its row after the change's request
 * forgot the part, keeps nothing, so the next request reads the part again and not the specs it had.
 */
final class KeptPartFactsTest extends IntegrationTestCase {

	private const string CONTEXT = 'a0a0a0a0a0a0a0a0a0a0a0a0a0a0a0a0';

	private const int PART = 9_392;

	public function test_a_forget_settles_when_the_request_ends(): void {
		$kept = new KeptPartFacts( $this->service( PartFacts::class ) );
		self::assertFalse( has_action( 'shutdown', array( $kept, 'settle' ) ), 'nothing to settle yet' );
		$kept->forget( 41 );
		$kept->forget( 42 );
		$kept->forget();
		try {
			self::assertSame( 10, has_action( 'shutdown', array( $kept, 'settle' ) ) );
		} finally {
			remove_action( 'shutdown', array( $kept, 'settle' ), 10 );
		}
	}

	/**
	 * Whether the part had a row before the late request read it, past its time, or none.
	 *
	 * @return array<string, array{bool}>
	 */
	public static function rowBefore(): array {
		return array(
			'with a row before'  => array( true ),
			'with no row before' => array( false ),
		);
	}

	/**
	 * The late request reads the part as a visitor's does, through `fresh()`: the shop's change lands while it reads.
	 *
	 * @dataProvider rowBefore
	 */
	public function test_a_visitors_read_older_than_the_shops_forget_is_not_kept( bool $before ): void {
		$facts = $this->facts( $before );
		$late  = $this->kept( $facts );
		$read  = $late->fresh( self::CONTEXT, $this->now(), array( self::PART ), $this->readAsTheShopChanges( $facts ) );
		self::assertSame( '7.5000', $read[ self::PART ]->specs['deck_min'] ?? null, 'the late request answers with what it read' );

		self::assertSame( '9.0000', $this->nextRead( $facts ), 'and the next request reads the part again, not the specs it had' );
	}

	/**
	 * The late request is a background job's index of the part (`IndexJobs::refresh()`): it forgets the part itself,
	 * then warms it through `fresh()` (`WooKitCache::warm()`), and the shop's change lands while it reads.
	 *
	 * @dataProvider rowBefore
	 */
	public function test_a_jobs_read_older_than_the_shops_forget_is_not_kept( bool $before ): void {
		$facts = $this->facts( $before );
		$late  = $this->kept( $facts );
		$late->forget( self::PART );
		$late->fresh( self::CONTEXT, $this->now(), array( self::PART ), $this->readAsTheShopChanges( $facts ) );
		remove_action( 'shutdown', array( $late, 'settle' ), 10 );

		self::assertSame( '9.0000', $this->nextRead( $facts ), 'the next request reads the part again, not the specs the job had' );
	}

	/**
	 * The 1.13.0 audit's TST-3: the shop's change forgets every row, as a reindex or a change of a brand's slug does
	 * (`forgetAll()`), which moves every product's mark, under 0, and no test had read across it.
	 *
	 * @dataProvider rowBefore
	 */
	public function test_a_read_older_than_a_forget_of_every_row_is_not_kept( bool $before ): void {
		$facts = $this->facts( $before );
		$late  = $this->kept( $facts );
		$read  = $late->fresh(
			self::CONTEXT,
			$this->now(),
			array( self::PART ),
			function () use ( $facts ): array {
				$old  = array( self::PART => $this->fact( '7.5000' ) );
				$shop = $this->kept( $facts );
				$shop->forget();
				$shop->settle();
				remove_action( 'shutdown', array( $shop, 'settle' ), 10 );
				return $old;
			}
		);
		self::assertSame( '7.5000', $read[ self::PART ]->specs['deck_min'] ?? null, 'the late request answers with what it read' );
		self::assertSame( array(), $facts->of( self::CONTEXT, self::PART ), 'and keeps none of it' );

		self::assertSame( '9.0000', $this->nextRead( $facts ), 'the next request reads the part again' );
	}

	public function test_a_read_after_the_forget_is_kept_and_a_jobs_own_forget_does_not_stop_its_write(): void {
		$facts = $this->facts( true );
		$this->shopChanges( $facts );
		$job = $this->kept( $facts );
		$job->forget( self::PART );
		// One now for the read and the assertion: two reads of the clock a second apart failed it (run 50868029828).
		$now = $this->now();
		$job->fresh( self::CONTEXT, $now, array( self::PART ), fn(): array => array( self::PART => $this->fact( '9.0000', $now ) ) );
		remove_action( 'shutdown', array( $job, 'settle' ), 10 );

		$kept = $facts->of( self::CONTEXT, self::PART );
		self::assertSame( '9.0000', $kept[ self::PART ]->specs['deck_min'] ?? null, 'what was read after the change is kept' );
		self::assertSame( $now, $kept[ self::PART ]->readAt, 'as read now, so believed for its hour' );
	}

	/**
	 * A request's kept rows over the table, which keeps the forget marks (`Port\PartMarks`) as the container's does.
	 *
	 * @param PartFacts $facts The parts table.
	 */
	private function kept( PartFacts $facts ): KeptPartFacts {
		return new KeptPartFacts( $facts );
	}

	/**
	 * The parts table, with the part's row as a request wrote it two hours ago, so the next request reads it again,
	 * or none.
	 *
	 * @param bool $before Whether the part has a row.
	 */
	private function facts( bool $before ): PartFacts {
		$facts = $this->service( PartFacts::class );
		if ( $before ) {
			$facts->replace( self::CONTEXT, array( self::PART ), array( $this->fact( '7.5000', $this->now() - 2 * HOUR_IN_SECONDS ) ) );
		}
		return $facts;
	}

	/**
	 * The shop's change in a request of its own: the part's specs move, and its rows are forgotten when that request
	 * ends.
	 *
	 * @param PartFacts $facts The parts table.
	 */
	private function shopChanges( PartFacts $facts ): void {
		$shop = $this->kept( $facts );
		$shop->forget( self::PART );
		$shop->settle();
		remove_action( 'shutdown', array( $shop, 'settle' ), 10 );
	}

	/**
	 * A read of the part that finds its old specs, while the shop's change lands before the read is written.
	 *
	 * @param PartFacts $facts The parts table.
	 * @return \Closure(): array<int, PartFact>
	 */
	private function readAsTheShopChanges( PartFacts $facts ): \Closure {
		return function () use ( $facts ): array {
			$old = array( self::PART => $this->fact( '7.5000' ) );
			$this->shopChanges( $facts );
			return $old;
		};
	}

	/**
	 * What the next request's read of the part answers with its specs' deck_min, the shop now saying 9.0000.
	 *
	 * @param PartFacts $facts The parts table.
	 */
	private function nextRead( PartFacts $facts ): ?string {
		$next = $this->kept( $facts );
		$read = $next->fresh( self::CONTEXT, $this->now(), array( self::PART ), fn(): array => array( self::PART => $this->fact( '9.0000' ) ) );
		return $read[ self::PART ]->specs['deck_min'] ?? null;
	}

	/**
	 * The part as read, with a deck_min.
	 *
	 * @param string   $deck_min The smallest deck it fits.
	 * @param int|null $read_at  When it was read; now when null.
	 */
	private function fact( string $deck_min, ?int $read_at = null ): PartFact {
		return new PartFact( self::PART, 0, true, '', 2700, true, null, array(), array( 'deck_min' => $deck_min ), $read_at ?? $this->now(), 0 );
	}
}

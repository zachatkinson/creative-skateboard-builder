<?php
/**
 * A count kept inside one rate-limit window.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\Tally;
use CreativeBranding\SkateboardBuilder\Service\GraphicReadRate;
use CreativeBranding\SkateboardBuilder\Service\PlacementRate;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;

/**
 * For an integration test that fills a rate limit's window and checks the request past it (#271).
 */
trait InOneWindow {

	/**
	 * The limits the test found in the container, put back after it.
	 *
	 * @var array<class-string, object>
	 */
	private array $windowed = array();

	/**
	 * Hold the minute's counts inside one window (#271).
	 *
	 * The limits count by the Clock's minute, and a count that crosses a turn starts again past it. Up to 1.12.0 this
	 * waited, on the real clock, for the next window when fewer than fifteen seconds of this one were left, up to
	 * fifteen seconds a test. From 1.13.0 the builder's limit, the placements' and the reads' count by a clock held at
	 * the middle of a minute, as `PlacementRouteTest` holds the placements' (D-2285), so the whole count is in one
	 * window however long it takes and nothing waits (the 1.13.0 audit's TST-10, D-3902). The counts, the limit and the
	 * answer past it are the services' own: only their clock is the test's.
	 */
	protected function inOneWindow(): void {
		$clock     = new FakeClock( 1_800_000_030 );
		$tally     = $this->service( Tally::class );
		$settings  = $this->service( ShopSettings::class );
		$container = $this->container();
		$held      = array(
			RateLimit::class       => new RateLimit( $tally, $clock, $settings ),
			PlacementRate::class   => new PlacementRate( $tally, $clock, $settings ),
			GraphicReadRate::class => new GraphicReadRate( $tally, $clock, $settings ),
		);
		foreach ( $held as $id => $service ) {
			$this->windowed[ $id ] ??= $container->get( $id );
			$container->set( $id, $service );
		}
	}

	/**
	 * Put back the limits `inOneWindow()` held.
	 *
	 * @after
	 */
	public function outOfTheWindow(): void {
		foreach ( $this->windowed as $id => $service ) {
			$this->container()->set( $id, $service );
		}
		$this->windowed = array();
	}
}

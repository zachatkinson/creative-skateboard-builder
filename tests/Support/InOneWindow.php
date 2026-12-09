<?php
/**
 * A count kept inside one rate-limit window.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;

/**
 * For an integration test that fills a rate limit's window and checks the request past it (#271).
 */
trait InOneWindow {

	/**
	 * Start a count that must stay inside one rate-limit window clear of the window's turn (#271).
	 *
	 * The limits count by the real Clock's minute, and a count that crosses a turn starts again past it, so a test that
	 * fills a window and checks the one past it is refused waits, here, for the next window when fewer than `$needed`
	 * seconds of this one are left. It waits at most that long.
	 *
	 * @param int $needed The seconds the count takes, with room to spare.
	 */
	protected function inOneWindow( int $needed = 15 ): void {
		$now  = $this->service( Clock::class )->now()->getTimestamp();
		$left = RateLimit::WINDOW - $now % RateLimit::WINDOW;
		if ( $left < $needed ) {
			usleep( $left * 1000000 + 100000 );
		}
	}
}

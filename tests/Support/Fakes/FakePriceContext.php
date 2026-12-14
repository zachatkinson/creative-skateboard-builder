<?php
/**
 * A price context with a key a test sets, counting each time it is asked.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\PriceContext;

/**
 * Retail unless a test says otherwise. One double where the tests wrote their own (the 1.11.0 release audit's
 * ALL-K5-5).
 */
final class FakePriceContext implements PriceContext {

	/**
	 * How many times the key was asked for.
	 */
	public int $asked = 0;

	/**
	 * @param string $key The context's key.
	 */
	public function __construct( public string $key = 'retail' ) {}

	public function key(): string {
		++$this->asked;
		return $this->key;
	}
}

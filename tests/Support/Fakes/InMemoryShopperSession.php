<?php
/**
 * A session kept in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\ShopperSession;

/**
 * What the shopper's session keeps, by key.
 */
final class InMemoryShopperSession implements ShopperSession {

	/**
	 * What is kept, by key.
	 *
	 * @var array<string, mixed>
	 */
	public array $kept = array();

	/**
	 * How many times a value was set: each is a write of the session at the request's end.
	 */
	public int $writes = 0;

	/**
	 * {@inheritDoc}
	 *
	 * @param string $key The key.
	 */
	public function get( string $key ): mixed {
		return $this->kept[ $key ] ?? null;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $key   The key.
	 * @param mixed  $value What to keep.
	 */
	public function set( string $key, mixed $value ): void {
		++$this->writes;
		if ( null === $value ) {
			unset( $this->kept[ $key ] );
			return;
		}
		$this->kept[ $key ] = $value;
	}
}

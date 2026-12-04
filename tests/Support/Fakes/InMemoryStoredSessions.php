<?php
/**
 * Customers' stored sessions the tests set.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\StoredSessions;

/**
 * Each customer's stored session, by user ID, then by key.
 */
final class InMemoryStoredSessions implements StoredSessions {

	/**
	 * The sessions.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	public array $sessions = array();

	/**
	 * {@inheritDoc}
	 *
	 * @param int    $user The customer's user ID.
	 * @param string $key  The session's key.
	 */
	public function holds( int $user, string $key ): bool {
		return null !== ( $this->sessions[ $user ][ $key ] ?? null );
	}
}

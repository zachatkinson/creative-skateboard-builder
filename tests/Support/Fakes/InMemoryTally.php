<?php
/**
 * A tally kept in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\Tally;

/**
 * Counts by key, and remembers how long each was asked to be kept.
 */
final class InMemoryTally implements Tally {

	/**
	 * The counts, by key.
	 *
	 * @var array<string, int>
	 */
	public array $counts = array();

	/**
	 * How long each key was last asked to be kept, in seconds.
	 *
	 * @var array<string, int>
	 */
	public array $kept = array();

	/**
	 * The secret.
	 *
	 * @var string
	 */
	public string $salt = self::SALT;

	/**
	 * The secret a tally starts with.
	 */
	public const SALT = 'a secret of the site';

	/**
	 * The key a count is kept under, as the port's callers make it: the text's salted hash, cut to 40 (the 1.11.0
	 * release audit's ALL-K5-24, once for the rate tests that each wrote it out).
	 *
	 * @param string $text What is hashed, the window's number and who among it.
	 * @param string $salt The secret.
	 */
	public static function keyOf( string $text, string $salt = self::SALT ): string {
		return substr( hash_hmac( 'sha256', $text, $salt ), 0, 40 );
	}

	public function salt(): string {
		return $this->salt;
	}

	public function add( string $key, int $seconds ): int {
		$this->kept[ $key ]   = $seconds;
		$this->counts[ $key ] = ( $this->counts[ $key ] ?? 0 ) + 1;
		return $this->counts[ $key ];
	}
}

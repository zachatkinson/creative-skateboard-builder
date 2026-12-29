<?php
/**
 * Image work run at a held memory, for an integration test.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * WordPress's image memory limit, PHP's memory and the image editors held for one piece of work and put back after,
 * whatever it throws: one helper where five tests each wrote the block out (the 1.14.0 whole read's TINT-10).
 */
trait HeldImageMemory {

	/**
	 * PHP's memory this many megabytes past what the request has taken, as `memory_limit` takes it.
	 *
	 * @param int $megabytes The megabytes.
	 */
	protected static function memoryOver( int $megabytes ): string {
		return (string) ( memory_get_usage( true ) + $megabytes * 1048576 );
	}

	/**
	 * Run the work with WordPress's image memory limit and PHP's memory held, and these editors where any are given.
	 *
	 * @template T
	 *
	 * @param string                   $image   What `image_memory_limit` gives, such as `64M`.
	 * @param string                   $php     PHP's `memory_limit`, as `memoryOver()` gives it or in bytes.
	 * @param list<class-string>|null  $editors The image editors, in WordPress's order; null leaves them to the work.
	 * @param \Closure(): T            $work    The work.
	 * @return T
	 */
	protected static function withImageMemory( string $image, string $php, ?array $editors, \Closure $work ): mixed {
		$given  = static fn(): string => $image;
		$only   = static fn(): array => (array) $editors;
		$before = (string) ini_get( 'memory_limit' );
		add_filter( 'image_memory_limit', $given );
		if ( null !== $editors ) {
			add_filter( 'wp_image_editors', $only );
		}
		ini_set( 'memory_limit', $php ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- The request's memory, held for the work.
		try {
			return $work();
		} finally {
			ini_set( 'memory_limit', $before ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Restored.
			remove_filter( 'image_memory_limit', $given );
			remove_filter( 'wp_image_editors', $only );
		}
	}
}

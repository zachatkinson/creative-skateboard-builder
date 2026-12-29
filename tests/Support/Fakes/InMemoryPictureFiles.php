<?php
/**
 * Composed pictures in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Picture\Composition;
use CreativeBranding\SkateboardBuilder\Port\PictureBytes;
use CreativeBranding\SkateboardBuilder\Port\PictureFailure;
use CreativeBranding\SkateboardBuilder\Port\PictureFiles;

/**
 * Keeps each drawing it is given by name, unless it has no library.
 */
final class InMemoryPictureFiles implements PictureFiles, PictureFailure, PictureBytes {

	/**
	 * The folder's bytes as counted; null for none counted yet.
	 */
	public ?int $bytes = null;

	public function bytes(): ?int {
		return $this->bytes;
	}

	/**
	 * What each picture drawn weighs, added to `$bytes` once they are counted, as the adapter adds each file's size
	 * (TINT-33).
	 */
	public int $each = 40000;

	/**
	 * What was drawn, by name.
	 *
	 * @var array<string, Composition>
	 */
	public array $drawn = array();

	/**
	 * How many times draw() was asked.
	 */
	public int $asked = 0;

	/**
	 * The library it says it has.
	 */
	public ?string $library = 'gd';

	/**
	 * The reason it gives for drawing nothing, or null to draw.
	 */
	public ?string $refuse = null;

	/**
	 * Whether the host refuses to touch a picture's file, as for one another user of the server owns.
	 */
	public bool $untouchable = false;

	/**
	 * The calls to draw() and prune(), in order.
	 *
	 * @var list<string>
	 */
	public array $order = array();

	public function draw( Composition $composition ): ?string {
		++$this->asked;
		$this->order[] = 'draw';
		// Nothing to draw is said first, as `WpPictureFiles::draw()` says it (TINT-33).
		if ( $composition->isEmpty() ) {
			return self::EMPTY;
		}
		if ( null === $this->library ) {
			return self::NO_LIBRARY;
		}
		if ( null !== $this->refuse ) {
			return $this->refuse;
		}
		$this->drawn[ $composition->name() ] = $composition;
		if ( null !== $this->bytes ) {
			$this->bytes += $this->each;
		}
		return null;
	}

	public function url( string $name ): ?string {
		return isset( $this->drawn[ $name ] ) ? 'https://example.com/pictures/' . $name : null;
	}

	public function library( string $type ): ?string {
		return $this->library;
	}

	/**
	 * What used() was told, by name: the moment.
	 *
	 * @var array<string, int>
	 */
	public array $used = array();

	/**
	 * What prune() was asked: the moment and the size.
	 *
	 * @var list<array{int, int}>
	 */
	public array $pruned = array();

	/**
	 * Whether the folder can be written.
	 */
	public bool $writable = true;

	public function used( string $name, int $now ): bool {
		$this->used[ $name ] = $now;
		return ! $this->untouchable;
	}

	public function prune( int $before, int $mostBytes ): int {
		$this->pruned[] = array( $before, $mostBytes );
		$this->order[]  = 'prune';
		return 2;
	}

	public function writable(): bool {
		return $this->writable;
	}

	/**
	 * Why the last picture could not be drawn.
	 */
	public string $failure = '';

	public function failure(): string {
		return $this->failure;
	}

	public function failed( string $reason ): void {
		$this->failure = $reason;
	}
}

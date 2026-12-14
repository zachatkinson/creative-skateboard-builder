<?php
/**
 * The graphics, as another request changes them while an upload runs.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Port\GraphicPage;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

/**
 * The store over InMemoryGraphics, with what another request did in between: a graphic it deleted, which is found as
 * gone and never removed again, or one it added just before each of this request's. GraphicUploadsTest wrote each as
 * a class of its own (the 1.11.0 release audit's ALL-K5-24).
 */
final class RacingGraphics implements GraphicStore {

	/**
	 * The store, and what the other request did.
	 *
	 * @param InMemoryGraphics $graphics The graphics.
	 * @param string|null      $gone     The token the other request deleted.
	 * @param Graphic|null     $before   The graphic the other request adds before each of this one's.
	 */
	public function __construct( private InMemoryGraphics $graphics, private ?string $gone = null, private ?Graphic $before = null ) {}

	public function add( Graphic $graphic ): void {
		if ( null !== $this->before ) {
			$this->graphics->add( $this->before );
		}
		$this->graphics->add( $graphic );
	}

	public function find( string $token ): ?Graphic {
		return $this->gone === $token ? null : $this->graphics->find( $token );
	}

	public function ofOwner( string $owner ): array {
		return $this->graphics->ofOwner( $owner );
	}

	public function unordered(): int {
		return $this->graphics->unordered();
	}

	public function page( int $from, int $size ): GraphicPage {
		return $this->graphics->page( $from, $size );
	}

	public function discard( int $id ): void {
		$this->graphics->discard( $id );
	}

	public function recorded( array $tokens ): array {
		return $this->graphics->recorded( $tokens );
	}

	public function remove( string $token ): void {
		if ( $this->gone === $token ) {
			throw new \LogicException( 'Nothing gone is removed.' );
		}
		$this->graphics->remove( $token );
	}
}

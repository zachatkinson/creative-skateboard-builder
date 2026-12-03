<?php
/**
 * The build just deleted, kept for Undo.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Saved\KeptBuild;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\ShopperSession;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the build a customer just deleted in their session, and gives it back while Undo may bring it back: to the
 * customer who deleted it, for 15 minutes from the Delete, and not after an erasure (S3-9, C-78, D-1128). My builds
 * offers it on its next view alone. A copy past its time, or one that no longer reads, goes as it is read.
 *
 * @since 1.7.0
 */
final class UndoStore {

	/**
	 * The session's key. A customer's own build, whole, which the session ends with; PRIVACY.md lists it.
	 *
	 * @since 1.7.0
	 */
	public const string KEY = 'cbuild_deleted';

	/**
	 * How long Undo can bring a deleted build back, in minutes from the Delete (D-275). My builds says it.
	 *
	 * @since 1.7.0
	 */
	public const int MINUTES = 15;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param ShopperSession          $session The customer's session.
	 * @param Clock                   $clock   When the Delete was, and whether Undo is still open.
	 * @param Closure(): ErasedBuilds $erased Whether the customer's builds were erased since the Delete.
	 */
	public function __construct( private ShopperSession $session, private Clock $clock, private Closure $erased ) {}

	/**
	 * Keep a build just deleted, whole, as 1.6.0 kept it. The browser is sent its UUID alone (D-231).
	 *
	 * @since 1.7.0
	 *
	 * @param SavedBuild $build The build, as it was.
	 */
	public function keep( SavedBuild $build ): void {
		$this->session->set(
			self::KEY,
			KeptBuild::write( $build ) + array(
				'shown'   => false,
				'deleted' => $this->clock->now()->getTimestamp(),
			)
		);
	}

	/**
	 * The build Undo may bring back for this customer, when it is the one the form names.
	 *
	 * @since 1.7.0
	 *
	 * @param int    $user The customer.
	 * @param string $uuid The UUID the form names.
	 */
	public function take( int $user, string $uuid ): ?SavedBuild {
		$build = $this->kept()['build'] ?? null;
		return null !== $build && $uuid === $build->uuid && $user === $build->user ? $build : null;
	}

	/**
	 * The build to offer Undo for on this view of My builds: the one just deleted, on the first view after the Delete
	 * alone. A later view, or another customer's, forgets it.
	 *
	 * @since 1.7.0
	 *
	 * @param int $user The customer viewing My builds.
	 */
	public function offer( int $user ): ?SavedBuild {
		$kept = $this->kept();
		if ( null === $kept ) {
			return null;
		}
		if ( $user !== $kept['build']->user || $kept['shown'] ) {
			$this->drop();
			return null;
		}
		$this->session->set( self::KEY, array( 'shown' => true ) + $kept['stored'] );
		return $kept['build'];
	}

	/**
	 * Forget the build kept for Undo.
	 *
	 * @since 1.7.0
	 */
	public function drop(): void {
		$this->session->set( self::KEY, null );
	}

	/**
	 * The build kept, whether My builds has offered it, and the copy as stored; null, the copy dropped, where there is
	 * none that Undo may still bring back. A copy from before 1.0.0 has no time, and is past its Undo as any other.
	 *
	 * @return array{build: SavedBuild, shown: bool, stored: array<mixed>}|null
	 */
	private function kept(): ?array {
		$stored = $this->session->get( self::KEY );
		if ( ! is_array( $stored ) ) {
			return null;
		}
		$deleted = $stored['deleted'] ?? null;
		$build   = KeptBuild::read( $stored );
		// Past its time or with none, a copy that does not read, or erased since the Delete through WordPress's eraser
		// (D-1105).
		if ( null === $build || ! is_int( $deleted ) || $this->clock->now()->getTimestamp() - $deleted > self::MINUTES * 60 || ( $this->erased )()->since( $build->user, $deleted ) ) {
			$this->drop();
			return null;
		}
		return array(
			'build'  => $build,
			'shown'  => true === ( $stored['shown'] ?? null ),
			'stored' => $stored,
		);
	}
}

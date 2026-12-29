<?php
/**
 * What My builds' forms do, once their request is read and its nonce checked.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Save, rename, delete and Undo (D-1128), each with the notice it leaves the customer. SavedBuildForms reads the
 * request, checks its nonce and hands the notices to WooCommerce, so this is unit tested apart from it (TEST-1,
 * D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `SavedBuildForms::change()`, `::restore()`, `::save()`, `::full()` and `::failed()`.
 */
final class SavedBuildActs {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): SavedBuilds              $saved  The saved builds, built when a form is sent.
	 * @param UndoStore|null                      $undo   Undo's build, where the shop session runs.
	 * @param Closure(string, string): void       $notice Leaves a notice: its words, then `success` or `error`.
	 * @param (Closure(int, string): string)|null $kept @since 1.10.0. What saving a build says of its graphic, by the
	 *                                                  customer and the build's UUID, or none (#299, D-2738).
	 */
	public function __construct( private Closure $saved, private ?UndoStore $undo, private Closure $notice, private ?Closure $kept = null ) {}

	/**
	 * Do what the form sent.
	 *
	 * @since 1.9.0
	 *
	 * @param string               $sent  The form: SavedBuildHooks' SAVE, RENAME, DELETE or RESTORE.
	 * @param int                  $user  The customer.
	 * @param string               $uuid  The build's UUID, or none.
	 * @param string               $name  The name sent.
	 * @param int                  $kit   The kit sent, for a save.
	 * @param array<string, mixed> $build The build sent, for a save: its `picks` and `assembly`.
	 */
	public function act( string $sent, int $user, string $uuid, string $name, int $kit, array $build ): void {
		// Each form by name: one this release does not know does nothing (FRT-215), where it was taken as a delete.
		match ( SavedBuildForm::tryFrom( $sent ) ) {
			SavedBuildForm::Restore => $this->restore( $user, $uuid ),
			SavedBuildForm::Save    => $this->save( $user, $kit, $build, $name, $uuid ),
			SavedBuildForm::Rename  => $this->change( $user, true, $uuid, $name ),
			SavedBuildForm::Delete  => $this->change( $user, false, $uuid, $name ),
			null                    => null,
		};
	}

	/**
	 * Rename or delete a build, and keep a deleted one for Undo.
	 *
	 * @param int    $user   The customer.
	 * @param bool   $rename Whether it is renamed, not deleted.
	 * @param string $uuid   The build's UUID.
	 * @param string $name   Its new name.
	 */
	private function change( int $user, bool $rename, string $uuid, string $name ): void {
		$saved = ( $this->saved )();
		$gone  = $rename ? null : $saved->find( $user, $uuid );
		$done  = $rename ? $saved->rename( $user, $uuid, $name ) : $saved->delete( $user, $uuid );
		if ( ! $done ) {
			$this->said(
				null === $saved->find( $user, $uuid )
					? __( 'That build is not among your saved builds.', 'creative-skateboard-builder' )
					: __( 'The shop could not change this build. It is as it was. Try again in a moment.', 'creative-skateboard-builder' ),
				'error'
			);
			return;
		}
		if ( $rename ) {
			$this->said( __( 'The build is renamed.', 'creative-skateboard-builder' ) );
			return;
		}
		$this->said( __( 'The build is deleted.', 'creative-skateboard-builder' ) );
		if ( null !== $gone ) {
			$this->undo?->keep( $gone );
		}
	}

	/**
	 * Bring back the build Undo kept.
	 *
	 * @param int    $user The customer.
	 * @param string $uuid The build's UUID.
	 */
	private function restore( int $user, string $uuid ): void {
		$saved = ( $this->saved )();
		$undo  = $this->undo;
		$kept  = $undo?->take( $user, $uuid );
		if ( null === $undo || null === $kept ) {
			// Brought back already, as a second press of Undo finds it.
			if ( null !== $saved->find( $user, $uuid ) ) {
				$this->said( self::back() );
				return;
			}
			$this->said( __( 'That build can no longer be brought back.', 'creative-skateboard-builder' ), 'error' );
			return;
		}
		$code = $saved->restore( $kept );
		if ( SavedBuilds::SAVED === $code ) {
			$undo->drop();
			$this->said( self::back() );
			return;
		}
		$this->refused( $code );
	}

	/**
	 * Save the build sent, as a new one or over the one it was opened from.
	 *
	 * @param int                  $user  The customer.
	 * @param int                  $kit   The kit.
	 * @param array<string, mixed> $build The build sent.
	 * @param string               $name  Its name.
	 * @param string               $uuid  The build it was opened from, or none.
	 */
	private function save( int $user, int $kit, array $build, string $name, string $uuid ): void {
		$picks = BuildLink::read( $build['picks'] ?? null )->picks;
		// Assembly read as the build's link reads it: on unless it says off (COH-B3-6, D-2344).
		$on    = BuildLink::read( array( 'assembly' => $build['assembly'] ?? null ) )->assembly ?? true;
		$saved = ( $this->saved )()->save( $user, $kit, $picks, $on, $name, $uuid );
		match ( $saved['code'] ) {
			SavedBuilds::SAVED       => $this->said( __( 'The build is saved. It is listed below.', 'creative-skateboard-builder' ) ),
			SavedBuilds::UPDATED     => $this->said( __( 'Your saved build is updated.', 'creative-skateboard-builder' ) ),
			SavedBuilds::NOT_OFFERED => $this->said( __( 'Builds of this kit are not saved.', 'creative-skateboard-builder' ), 'error' ),
			SavedBuilds::FAILED, SavedBuilds::FULL => $this->refused( $saved['code'] ),
			default                  => $this->said( __( 'This build could not be saved: a part is missing or no longer fits. Open it in the builder to check it.', 'creative-skateboard-builder' ), 'error' ),
		};
		// Until when its graphic is kept, after the save's own words (#299, D-2738).
		$line = in_array( $saved['code'], array( SavedBuilds::SAVED, SavedBuilds::UPDATED ), true ) && null !== $this->kept ? ( $this->kept )( $user, $saved['uuid'] ) : '';
		if ( '' !== $line ) {
			$this->said( $line );
		}
	}

	/**
	 * Say why a build was not kept: the customer keeps the most they may, or the shop could not write it.
	 *
	 * @param string $code SavedBuilds' FULL, or another.
	 */
	private function refused( string $code ): void {
		if ( SavedBuilds::FULL !== $code ) {
			$this->said( __( 'The shop could not save this build. Try again in a moment.', 'creative-skateboard-builder' ), 'error' );
			return;
		}
		/* translators: %s: how many builds a customer may keep, such as 100. */
		$full = _n( 'You have %s saved build, the most you can keep. Delete it to save another.', 'You have %s saved builds, the most you can keep. Delete one to save another.', SavedBuilds::MOST, 'creative-skateboard-builder' );
		$this->said( sprintf( $full, PlainNumber::of( SavedBuilds::MOST ) ), 'error' );
	}

	/**
	 * Leave a notice.
	 *
	 * @param string $words What it says.
	 * @param string $type  `success` or `error`.
	 */
	private function said( string $words, string $type = 'success' ): void {
		( $this->notice )( $words, $type );
	}

	/**
	 * The notice once a deleted build is back, by Undo or by a second press of it (the 1.11.0 release audit's D-3,
	 * D-3544).
	 */
	private static function back(): string {
		return __( 'The build is back in My builds.', 'creative-skateboard-builder' );
	}
}

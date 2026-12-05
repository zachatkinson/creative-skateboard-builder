<?php
/**
 * The forms My builds answers.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Port\UuidPattern;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers a form sent to My builds (Save build, Rename, Delete and Undo): checks its nonce, asks the customer's builds
 * to do it, says how it went in a notice, and gives the address to go back to (C-79, D-1128).
 *
 * @since 1.7.0
 */
final class SavedBuildForms {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): SavedBuilds $saved The customer's builds.
	 * @param UndoStore|null         $undo  Where a build just deleted is kept for Undo; none, and Undo is not offered.
	 */
	public function __construct( private Closure $saved, private ?UndoStore $undo ) {}

	/**
	 * Do what a form asked, add its notice, and say where to go: My builds. Null where no form of the plugin's was sent
	 * or no one is signed in.
	 *
	 * @since 1.7.0
	 */
	public function answer(): ?string {
		$sent = self::sent();
		$user = get_current_user_id();
		if ( ! in_array( $sent, array( SavedBuildHooks::SAVE, SavedBuildHooks::RENAME, SavedBuildHooks::DELETE, SavedBuildHooks::RESTORE ), true ) || $user < 1 ) {
			return null;
		}
		$uuid = self::uuid();
		if ( false === wp_verify_nonce( self::posted( SavedBuildHooks::NONCE ), SavedBuildHooks::SAVE === $sent ? SavedBuildHooks::SAVE : $sent . '_' . $uuid ) ) {
			wc_add_notice( __( 'That form has expired. Try again.', 'creative-skateboard-builder' ), 'error' );
			return SavedBuildHooks::url();
		}
		if ( SavedBuildHooks::RESTORE === $sent ) {
			return $this->restore( $user, $uuid );
		}
		if ( SavedBuildHooks::SAVE === $sent ) {
			$this->save( $user, self::posted( SavedBuildHooks::NAME ), $uuid );
		} else {
			$this->change( $user, $sent, $uuid );
		}
		return SavedBuildHooks::url();
	}

	/**
	 * Which of the plugin's forms was sent, or empty where none was.
	 */
	private static function sent(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Each form's nonce is checked in answer(), by its own action.
		return isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST[ SavedBuildHooks::FIELD ] ) && is_string( $_POST[ SavedBuildHooks::FIELD ] ) ? sanitize_key( wp_unslash( $_POST[ SavedBuildHooks::FIELD ] ) ) : '';
	}

	/**
	 * A text field the form sent, cleaned, or empty where it sent none.
	 *
	 * @param string $field The field's name.
	 */
	private static function posted( string $field ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Each form's nonce is checked in answer(), by its own action.
		return isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
	}

	/**
	 * Rename or Delete: done, and said in a notice. A deleted build is kept for Undo.
	 *
	 * @param int    $user The customer.
	 * @param string $sent The form: Rename or Delete.
	 * @param string $uuid The UUID the form names.
	 */
	private function change( int $user, string $sent, string $uuid ): void {
		$rename = SavedBuildHooks::RENAME === $sent;
		$gone   = $rename ? null : ( $this->saved )()->find( $user, $uuid );
		$done   = $rename ? ( $this->saved )()->rename( $user, $uuid, self::posted( SavedBuildHooks::NAME ) ) : ( $this->saved )()->delete( $user, $uuid );
		if ( ! $done && null !== ( $this->saved )()->find( $user, $uuid ) ) {
			// Theirs, and the table refused the change: it is in the log. Said as a change, not a save (the M17 second
			// pass's FRONT-7, D-1635).
			wc_add_notice( __( 'The shop could not change this build. It is as it was. Try again in a moment.', 'creative-skateboard-builder' ), 'error' );
			return;
		}
		if ( ! $done ) {
			wc_add_notice( __( 'That build is not among your saved builds.', 'creative-skateboard-builder' ), 'error' );
			return;
		}
		if ( $rename ) {
			wc_add_notice( __( 'The build is renamed.', 'creative-skateboard-builder' ) );
			return;
		}
		wc_add_notice( __( 'The build is deleted.', 'creative-skateboard-builder' ) );
		if ( null !== $gone ) {
			$this->undo?->keep( $gone );
		}
	}

	/**
	 * Undo: the build the session kept, put back as it was, when it is the one the form names and the customer's own. A
	 * form sent again finds it back already; one sent after the offer passed finds nothing to bring back.
	 *
	 * @param int    $user The customer.
	 * @param string $uuid The UUID the form names.
	 */
	private function restore( int $user, string $uuid ): string {
		$kept = $this->undo?->take( $user, $uuid );
		if ( null === $kept ) {
			if ( null !== ( $this->saved )()->find( $user, $uuid ) ) {
				wc_add_notice( __( 'The build is back in My builds.', 'creative-skateboard-builder' ) );
				return SavedBuildHooks::url();
			}
			wc_add_notice( __( 'That build can no longer be brought back.', 'creative-skateboard-builder' ), 'error' );
			return SavedBuildHooks::url();
		}
		$code = ( $this->saved )()->restore( $kept );
		if ( SavedBuilds::SAVED === $code ) {
			$this->undo?->drop();
			wc_add_notice( __( 'The build is back in My builds.', 'creative-skateboard-builder' ) );
			return SavedBuildHooks::url();
		}
		if ( SavedBuilds::FULL === $code ) {
			self::full();
			return SavedBuildHooks::url();
		}
		self::failed();
		return SavedBuildHooks::url();
	}

	/**
	 * Save build: the kit as its own field, and the picks and assembly under `cbuild` as the review sends them.
	 *
	 * @param int    $user   The customer.
	 * @param string $name   The name given.
	 * @param string $uuid   The saved build it was opened from, or empty.
	 */
	private function save( int $user, string $name, string $uuid ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in answer(), before this is called.
		$kit  = isset( $_POST[ SavedBuildHooks::KIT ] ) && is_string( $_POST[ SavedBuildHooks::KIT ] ) ? absint( wp_unslash( $_POST[ SavedBuildHooks::KIT ] ) ) : 0;
		$sent = isset( $_POST[ BuildLink::PARAM ] ) && is_array( $_POST[ BuildLink::PARAM ] ) ? map_deep( wp_unslash( $_POST[ BuildLink::PARAM ] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised by map_deep().
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$sent = Cast::map( $sent );
		// The picks as IDs, read as a build link reads them: a slot's key to a positive whole number.
		$picks = BuildLink::read( $sent['picks'] ?? null )->picks;
		$on    = $sent['assembly'] ?? '1';
		$saved = ( $this->saved )()->save( $user, $kit, $picks, '1' === $on, $name, $uuid );
		match ( $saved['code'] ) {
			SavedBuilds::SAVED   => wc_add_notice( __( 'The build is saved. It is listed below.', 'creative-skateboard-builder' ) ),
			SavedBuilds::UPDATED => wc_add_notice( __( 'Your saved build is updated.', 'creative-skateboard-builder' ) ),
			SavedBuilds::NOT_OFFERED => wc_add_notice( __( 'Builds of this kit are not saved.', 'creative-skateboard-builder' ), 'error' ),
			SavedBuilds::FAILED  => self::failed(),
			SavedBuilds::FULL    => self::full(),
			default              => wc_add_notice( __( 'This build could not be saved: a part is missing or no longer fits. Open it in the builder to check it.', 'creative-skateboard-builder' ), 'error' ),
		};
	}

	/**
	 * The UUID sent, or empty.
	 */
	private static function uuid(): string {
		$uuid = isset( $_POST[ SavedBuildHooks::UUID ] ) && is_string( $_POST[ SavedBuildHooks::UUID ] ) ? sanitize_text_field( wp_unslash( $_POST[ SavedBuildHooks::UUID ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce names the UUID and is checked with it.
		return 1 === preg_match( UuidPattern::PATTERN, $uuid ) ? $uuid : '';
	}

	/**
	 * The notice for a customer who keeps the most builds.
	 */
	private static function full(): void {
		/* translators: %s: how many builds a customer may keep, such as 100. */
		wc_add_notice( sprintf( _n( 'You have %s saved build, the most you can keep. Delete it to save another.', 'You have %s saved builds, the most you can keep. Delete one to save another.', SavedBuilds::MOST, 'creative-skateboard-builder' ), number_format_i18n( SavedBuilds::MOST ) ), 'error' );
	}

	/**
	 * The notice for a change the table refused: it is in the log.
	 */
	private static function failed(): void {
		wc_add_notice( __( 'The shop could not save this build. Try again in a moment.', 'creative-skateboard-builder' ), 'error' );
	}
}

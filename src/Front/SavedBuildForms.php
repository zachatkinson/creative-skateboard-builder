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
	 * @param Closure(): SavedBuilds              $saved The customer's builds.
	 * @param UndoStore|null                      $undo  Where a build just deleted is kept for Undo; none, and Undo is not offered.
	 * @param (Closure(int, string): string)|null $kept @since 1.10.0. What saving a build says of its graphic, by the
	 *                                                  customer and the build's UUID, or none (#299, D-2738).
	 */
	public function __construct( private Closure $saved, private ?UndoStore $undo, private ?Closure $kept = null ) {}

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
		if ( false === wp_verify_nonce( self::posted( SavedBuildHooks::NONCE ), SavedBuildNonce::action( $sent, $uuid ) ) ) {
			wc_add_notice( __( 'That form has expired. Try again.', 'creative-skateboard-builder' ), 'error' );
			return SavedBuildHooks::url();
		}
		$acts = new SavedBuildActs(
			$this->saved,
			$this->undo,
			static function ( string $words, string $type ): void {
				wc_add_notice( $words, $type );
			},
			$this->kept
		);
		$acts->act( $sent, $user, $uuid, self::posted( SavedBuildHooks::NAME ), self::kit(), self::build() );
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
	 * The UUID sent, or empty.
	 */
	private static function uuid(): string {
		$uuid = isset( $_POST[ SavedBuildHooks::UUID ] ) && is_string( $_POST[ SavedBuildHooks::UUID ] ) ? sanitize_text_field( wp_unslash( $_POST[ SavedBuildHooks::UUID ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce names the UUID and is checked with it.
		return 1 === preg_match( UuidPattern::PATTERN, $uuid ) ? $uuid : '';
	}

	/**
	 * The kit a save sent.
	 */
	private static function kit(): int {
		return isset( $_POST[ SavedBuildHooks::KIT ] ) && is_string( $_POST[ SavedBuildHooks::KIT ] ) ? absint( wp_unslash( $_POST[ SavedBuildHooks::KIT ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read after answer() checked the nonce.
	}

	/**
	 * The build a save sent, sanitised.
	 *
	 * @return array<string, mixed>
	 */
	private static function build(): array {
		return Cast::map( isset( $_POST[ BuildLink::PARAM ] ) && is_array( $_POST[ BuildLink::PARAM ] ) ? map_deep( wp_unslash( $_POST[ BuildLink::PARAM ] ), 'sanitize_text_field' ) : array() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read after answer() checked the nonce; sanitised by map_deep().
	}
}

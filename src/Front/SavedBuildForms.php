<?php
/**
 * The forms My builds answers.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\UuidPattern;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Posted;
use CreativeBranding\SkateboardBuilder\Support\PostedField;
use CreativeBranding\SkateboardBuilder\Support\PostRequest;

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
	 * @param Closure(): SavedBuilds                                         $saved The customer's builds.
	 * @param UndoStore|null                                                 $undo  Where a build just deleted is kept for Undo; none, and Undo is not offered.
	 * @param (Closure(int, string): string)|null                            $kept @since 1.10.0. What saving a build says of its graphic, by the
	 *                                                                             customer and the build's UUID, or none (#299, D-2738).
	 * @param (Closure(int, array<string, int>, bool, string): ?string)|null $back @since 1.14.0. The kit's review
	 *                                                  with a build, by the kit, its picks, its assembly and the build
	 *                                                  it was opened from; null where no visitor may see the kit
	 *                                                  (ROT-F-201, D-4139).
	 */
	public function __construct( private Closure $saved, private ?UndoStore $undo, private ?Closure $kept = null, private ?Closure $back = null ) {}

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
		if ( false === wp_verify_nonce( Posted::text( SavedBuildHooks::NONCE ), SavedBuildNonce::action( $sent, $uuid ) ) ) {
			wc_add_notice( __( 'That form has expired. Try again.', 'creative-skateboard-builder' ), 'error' );
			return $this->landing( $sent, true, $uuid );
		}
		$refused = false;
		$acts    = new SavedBuildActs(
			$this->saved,
			$this->undo,
			static function ( string $words, string $type ) use ( &$refused ): void {
				$refused = $refused || 'error' === $type;
				wc_add_notice( $words, $type );
			},
			$this->kept
		);
		$acts->act( $sent, $user, $uuid, Posted::text( SavedBuildHooks::NAME ), self::kit(), self::build() );
		return $this->landing( $sent, $refused, $uuid );
	}

	/**
	 * Where a form goes after it is answered: My builds, but a save refused goes back to its kit's review with the
	 * picks it posted, so the build is not lost and the review says why (ROT-F-201, D-4139). A kit no visitor may see
	 * goes to My builds, as before.
	 *
	 * @param string $sent    The form sent.
	 * @param bool   $refused Whether it was refused.
	 * @param string $uuid    The build a save was opened from, or none.
	 */
	private function landing( string $sent, bool $refused, string $uuid ): string {
		$back = $this->back;
		if ( ! $refused || SavedBuildHooks::SAVE !== $sent || null === $back ) {
			return SavedBuildHooks::url();
		}
		// Read only to build the address back, which the builder checks again as it does any link (D-217).
		$build = self::build();
		$on    = BuildLink::read( array( 'assembly' => $build['assembly'] ?? null ) )->assembly ?? true;
		return $back( self::kit(), BuildLink::read( $build['picks'] ?? null )->picks, $on, $uuid ) ?? SavedBuildHooks::url();
	}

	/**
	 * Which of the plugin's forms was sent, or empty where none was.
	 */
	private static function sent(): string {
		// Each form's nonce is checked in answer(), by its own action.
		return PostRequest::is() ? PostedField::of( SavedBuildHooks::FIELD )->key() : '';
	}

	/**
	 * The UUID sent, or empty.
	 */
	private static function uuid(): string {
		// The nonce names the UUID and is checked with it.
		$uuid = Posted::text( SavedBuildHooks::UUID );
		return 1 === preg_match( UuidPattern::PATTERN, $uuid ) ? $uuid : '';
	}

	/**
	 * The kit a save sent.
	 */
	private static function kit(): int {
		return PostedField::of( SavedBuildHooks::KIT )->number(); // Read after answer() checked the nonce.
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

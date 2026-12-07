<?php
/**
 * The editor on the deck step.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\GraphicForm;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\RestNamespace;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the deck step's editor shows (spec: Your own graphic (Module A), The editor (A2)): shown on the deck step where
 * the kit offers a graphic and the deck it counts takes one; the plain form's fields, which work without the script;
 * what the last upload sent without it was refused for, in words; and the placed graphic, or none.
 *
 * @since 1.9.0
 */
final class GraphicView {

	/**
	 * The parameter a refused upload without the script comes back with, holding the refusal's code.
	 *
	 * @since 1.9.0
	 */
	public const string SAID = 'cbuild_graphic_said';

	/**
	 * What the placement's address names its graphic by, which the editor's script puts the graphic's token in place of.
	 *
	 * @since 1.9.0
	 */
	public const string TOKEN = 'TOKEN';

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): ArtPlacing   $placing Places graphics on decks.
	 * @param Closure(): GraphicTerms $terms   The shop's limits, for the words.
	 */
	public function __construct( private Closure $placing, private Closure $terms ) {}

	/**
	 * The editor's part of the view.
	 *
	 * @since 1.9.0
	 *
	 * @param State                     $state The build's state, at its step.
	 * @param string                    $back  The address the plain form comes back to.
	 * @param array<string, mixed>|null $art   The graphic placed on the build's deck, as `ArtView::of()` gives it, or
	 *                                         null for none: `placed()`'s, which the picture and the 3D view draw too.
	 * @return array<string, mixed>
	 */
	public function of( State $state, string $back, ?array $art ): array {
		// Off the deck step the editor is not shown, and nothing it needs is built or asked: every step's view carries
		// it, and the state route is held to its queries (D-2160).
		$placing = SlotKey::DECK === $state->step ? ( $this->placing )() : null;
		$deck    = $placing?->deckOn( $state );
		$shown   = null !== $deck;
		$said    = $shown ? self::said() : '';
		$refused = UploadRefusal::tryFrom( $said );
		return array(
			'shown'  => $shown,
			'kit'    => $state->id,
			'deck'   => $deck ?? 0,
			'back'   => $back,
			'nonce'  => $shown ? wp_create_nonce( GraphicAnswers::NONCE ) : '',
			'said'   => match ( true ) {
				null !== $refused            => GraphicWords::refused( $refused, ( $this->terms )()->limits() ),
				GraphicForm::LIMITED === $said => BuildArguments::tooMany( MINUTE_IN_SECONDS ),
				default                      => '',
			},
			'art'    => $shown && null !== $art ? $art : ArtView::none(),
			// The editor's addresses, only where it is shown.
			'routes' => $shown ? self::routes() : array(
				'upload' => '',
				'place'  => '',
				'remove' => '',
			),
		);
	}

	/**
	 * The graphic placed on the build's deck, checked again, on any step (spec: Where it shows, D-2162), or null. A
	 * build the session holds no placement for asks the shop nothing: the session is read first (D-2160).
	 *
	 * @since 1.9.0
	 *
	 * @param State $state The build's state.
	 * @return array<string, mixed>|null
	 */
	public function placed( State $state ): ?array {
		$placed = ( $this->placing )()->placedOn( $state );
		return null === $placed ? null : ArtView::of( $placed );
	}

	/**
	 * The code of the refusal the page's address carries, after an upload sent without the script.
	 */
	private static function said(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a code to put in words, which changes nothing.
		return isset( $_GET[ self::SAID ] ) && is_string( $_GET[ self::SAID ] ) ? sanitize_key( wp_unslash( $_GET[ self::SAID ] ) ) : '';
	}

	/**
	 * Where the editor's script sends what the shopper does: the placement's address names its graphic by `TOKEN`.
	 *
	 * @return array{upload: string, place: string, remove: string}
	 */
	private static function routes(): array {
		return array(
			'upload' => rest_url( RestNamespace::NAME . '/graphics' ),
			'place'  => rest_url( RestNamespace::NAME . '/graphics/' . self::TOKEN . '/placement' ),
			'remove' => rest_url( RestNamespace::NAME . '/graphics/placement' ),
		);
	}
}

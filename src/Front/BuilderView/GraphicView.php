<?php
/**
 * The editor on the deck step.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Front\GraphicForm;
use CreativeBranding\SkateboardBuilder\Front\OverflowedUpload;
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
	 * What the plain form's address carries beside the rate limit's code: the seconds to wait (COH-B-7, D-2275).
	 *
	 * @since 1.9.0
	 */
	public const string WAIT = 'cbuild_graphic_wait';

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
		// The limits the words name, without GD's room, which only the memory refusal names (PERF-5, D-2292).
		$limits = $shown ? ( $this->terms )()->shown() : null;
		$words  = self::words( $limits );
		return array(
			'shown'   => $shown,
			'kit'     => $state->id,
			'deck'    => $deck ?? 0,
			'back'    => $back,
			// The plain form's address, marked so a file PHP threw away for its size is still said (D-2222).
			'action'  => $shown ? add_query_arg( OverflowedUpload::SENT, '1', $back ) : '',
			'failed'  => $words['failed'],
			'lead'    => $words['lead'],
			'accept'  => $words['accept'],
			'bleed'   => $words['bleed'],
			'safe'    => $words['safe'],
			'nonce'   => $shown ? wp_create_nonce( GraphicAnswers::NONCE ) : '',
			// Said once, as a saved build opens without its graphic (D-2150): `Builder` fills it.
			'gone'    => '',
			'removed' => $words['removed'],
			'said'    => null === $limits ? '' : $this->spoken( $said, $limits ),
			'art'     => $shown && null !== $art ? $art : ArtView::none(),
			// The editor's addresses, only where it is shown.
			'routes'  => $shown ? self::routes() : array(
				'upload' => '',
				'place'  => '',
				'remove' => '',
			),
		);
	}

	/**
	 * The editor's fixed words, from the shop's limits, or none where it is not shown and the limits are not read.
	 *
	 * @param UploadLimits|null $limits The shop's limits, where the editor is shown.
	 * @return array{failed: string, lead: string, accept: string, bleed: string, safe: string, removed: string}
	 */
	private static function words( ?UploadLimits $limits ): array {
		if ( null === $limits ) {
			return array(
				'failed'  => '',
				'lead'    => '',
				'accept'  => '',
				'bleed'   => '',
				'safe'    => '',
				'removed' => '',
			);
		}
		return array(
			// What the script says where an upload got no answer it could read (D-2222).
			'failed'  => GraphicWords::failed( $limits ),
			// The lead and the file field's types, from the types the shop takes (D-2232).
			'lead'    => GraphicWords::lead( $limits ),
			'accept'  => implode( ',', array_map( static fn( GraphicType $type ): string => $type->value, $limits->types ) ),
			// The legend's bleed and safe area, their lengths through the inch's pattern (D-2232).
			'bleed'   => GraphicWords::bleed(),
			'safe'    => GraphicWords::safe(),
			// Said once as Remove graphic takes it off the deck, the file field focused (D-2226).
			'removed' => GraphicWords::removed(),
		);
	}

	/**
	 * What the plain form came back saying, from the code its address carries: a refusal, the rate limit, a stale
	 * form (D-2229), or nothing.
	 *
	 * @param string       $said   The code.
	 * @param UploadLimits $limits The shop's limits, without GD's room: the memory refusal reads them with it.
	 */
	private function spoken( string $said, UploadLimits $limits ): string {
		$refused = UploadRefusal::tryFrom( $said );
		return match ( true ) {
			UploadRefusal::Memory === $refused => GraphicWords::refused( $refused, ( $this->terms )()->limits() ),
			null !== $refused              => GraphicWords::refused( $refused, $limits ),
			GraphicForm::LIMITED === $said => BuildArguments::tooMany( self::wait() ),
			GraphicAnswers::STALE === $said => GraphicWords::stale(),
			default                        => '',
		};
	}

	/**
	 * Put a saved build's graphic back on its kit's deck as it opens, and what it says where the shop no longer keeps
	 * it: empty where it says nothing (Zach's answer to the spec review's S6, D-2150).
	 *
	 * @since 1.9.0
	 *
	 * @param int           $kit The kit product's ID.
	 * @param SavedArt|null $art The graphic the build was saved with, or none.
	 */
	public function reopened( int $kit, ?SavedArt $art ): string {
		return ( $this->placing )()->reopen( $kit, $art ) ? GraphicWords::gone() : '';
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
	 * The seconds to wait the plain form's address carries with the rate limit's code: a minute where it carries none,
	 * and an hour at most, whatever it says.
	 */
	private static function wait(): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a number to put in words, which changes nothing.
		$wait = isset( $_GET[ self::WAIT ] ) && is_string( $_GET[ self::WAIT ] ) ? absint( wp_unslash( $_GET[ self::WAIT ] ) ) : 0;
		return 0 === $wait ? MINUTE_IN_SECONDS : min( $wait, HOUR_IN_SECONDS );
	}

	/**
	 * Where the editor's script sends what the shopper does: the placement's address names its graphic by `TOKEN`.
	 *
	 * @return array{upload: string, place: string, remove: string}
	 */
	private static function routes(): array {
		return array(
			'upload' => rest_url( RestNamespace::NAME . GraphicAnswers::UPLOADS ),
			'place'  => rest_url( RestNamespace::NAME . GraphicAnswers::UPLOADS . '/' . self::TOKEN . GraphicAnswers::PLACEMENT ),
			'remove' => rest_url( RestNamespace::NAME . GraphicAnswers::UPLOADS . GraphicAnswers::PLACEMENT ),
		);
	}
}

<?php
/**
 * The editor on the deck step.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\EditorRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintBand;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Domain\Scene\Scene;
use CreativeBranding\SkateboardBuilder\Front\GraphicForm;
use CreativeBranding\SkateboardBuilder\Front\GraphicFormAnswer;
use CreativeBranding\SkateboardBuilder\Front\OverflowedUpload;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\RestNamespace;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Service\UnsavedTypes;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Queried;
use CreativeBranding\SkateboardBuilder\Words\EditorWords;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use CreativeBranding\SkateboardBuilder\Words\PixelWords;
use CreativeBranding\SkateboardBuilder\Words\SpaceWords;
use CreativeBranding\SkateboardBuilder\Words\UnavailableWords;
use CreativeBranding\SkateboardBuilder\Words\UploadBusyWords;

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
	 * What the least size for a sharp print is rounded up to, in pixels (#378).
	 */
	private const int ROUNDED = 50;

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): ArtPlacing          $placing Places graphics on decks.
	 * @param Closure(): GraphicTerms        $terms   The shop's limits, for the words.
	 * @param (Closure(): PrintTerms)|null   $printing From 1.10.0, the shop's printing settings, whose bleed the legend
	 *                                        names (D-2511); none, 1/8 in.
	 * @param (Closure(): UnsavedTypes)|null $editors From 1.10.0, the types the shop takes that no editor saves: where
	 *                                      none is saved, no upload is offered (D-2734); none, it is offered.
	 */
	public function __construct( private Closure $placing, private Closure $terms, private ?Closure $printing = null, private ?Closure $editors = null ) {}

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
		$words  = self::words( $limits, $shown && null !== $this->printing ? ( $this->printing )()->settings()->bleedMicrometres() : DeckSize::BLEED );
		$lead   = $this->lead( null !== $placing, $words['lead'] );
		return array(
			'shown'     => $shown,
			'kit'       => $state->id,
			'deck'      => $deck ?? 0,
			'back'      => $back,
			// The plain form's address, marked so a file PHP threw away for its size is still said (D-2222).
			'action'    => $shown ? add_query_arg( OverflowedUpload::SENT, '1', $back ) : '',
			'failed'    => $words['failed'],
			// What the script says where a placement or Remove graphic got no answer it could read (D-2253), and shows
			// while an upload is on its way, in `sending`, which the server leaves empty (D-2254).
			'unsaved'   => $words['unsaved'],
			'uploading' => $words['uploading'],
			// From 1.11.0 what the script says of a second file chosen while one is on its way (#350, D-3271), and the
			// shop's limit in bytes with its refusal, which the script says before it sends a file over it (#354, D-3272).
			'busy'      => $words['busy'],
			'most'      => null === $limits ? 0 : $limits->bytes,
			'over'      => $words['over'],
			'sending'   => '',
			'lead'      => $lead,
			// From 1.13.0, before the upload, the least size for a sharp print that fills the picked deck (#378, D-3824).
			'sharp'     => self::sharp( null !== $placing, $shown, $state ),
			'accept'    => $words['accept'],
			'bleed'     => $words['bleed'],
			'safe'      => $words['safe'],
			'nonce'     => $shown ? wp_create_nonce( GraphicAnswers::NONCE ) : '',
			// Said once, as a saved build opens without its graphic (D-2150), with a link to the deck step (D-2268):
			// `Builder` fills them.
			'gone'      => '',
			'again'     => array(
				'url'  => '',
				'text' => '',
			),
			'removed'   => $words['removed'],
			// On the deck step, where the deck picked takes no graphic and the shopper's waits for one that does (D-2267).
			'kept'      => null !== $placing && ! $shown && $placing->waiting( $state ) ? GraphicWords::kept() : '',
			'said'      => null === $limits ? '' : $this->spoken( $said, $limits ),
			// From 1.10.0, where no editor saves any type the shop takes: no upload is offered, which every deck would
			// refuse, and the template says why (#294's lane audit, 6, D-2734). Asked only where the editor is shown. A
			// boolean, as a bound `hidden` takes an empty string as present.
			'closed'    => $shown && null !== $this->editors && ( $this->editors )()->none(),
			'art'       => $shown && null !== $art ? $art : ArtView::none(),
			// The editor's addresses, only where it is shown.
			'routes'    => $shown ? self::routes() : array(
				'upload' => '',
				'place'  => '',
				'remove' => '',
			),
		) + self::zone( $words );
	}

	/**
	 * From 1.13.0 the drop zone's (#390, D-3826): a file of a type the shop doesn't take, refused as it is dropped or
	 * pasted, in the server's own words; the pattern the percentage sent is said in; and, which the script fills, the
	 * file's name and its thumbnail as it is sent, the percentage sent, and whether a file is dragged over the upload.
	 *
	 * @param array{wrong: string, percent: string} $words The editor's fixed words.
	 * @return array{wrong: string, percent: string, chosen: string, thumb: string, progress: int, dragged: bool}
	 */
	private static function zone( array $words ): array {
		return array(
			'wrong'    => $words['wrong'],
			'percent'  => $words['percent'],
			'chosen'   => '',
			'thumb'    => '',
			'progress' => 0,
			'dragged'  => false,
		);
	}

	/**
	 * The editor's lead, from 1.10.0 on the deck step whether or not the editor shows: a deck's press keeps the editor's
	 * room with its words, so the answer that shows it moves nothing under it (#320, D-3100). The limits are an option
	 * the site loads with every page, so the step asks the database nothing more.
	 *
	 * @param bool   $deck  Whether the build is on the deck step.
	 * @param string $shown The lead the editor's words have, empty where it is not shown.
	 */
	private function lead( bool $deck, string $shown ): string {
		return '' === $shown && $deck ? GraphicWords::lead( ( $this->terms )()->shown() ) : $shown;
	}

	/**
	 * The deck step's cards, each whose deck takes the shopper's graphic saying so, where the kit offers one (the 1.9.0
	 * audit's D-16, D-2267). Any other step's are left as they are.
	 *
	 * @since 1.9.0
	 *
	 * @param State                $state The build's state, at its step.
	 * @param array<string, mixed> $step  The step's part of the view.
	 * @return array<string, mixed>
	 */
	public function marked( State $state, array $step ): array {
		if ( SlotKey::DECK !== $state->step ) {
			return $step;
		}
		$cards = Cast::items( $step['options'] ?? null );
		$ids   = array_map( static fn( mixed $card ): int => Cast::int( Cast::map( $card )['id'] ?? null ), $cards );
		// The kit asked once for the step's decks, not once for each card (D-2451). Where no editor saves any type the
		// shop takes, no upload is offered (D-2734), so no card claims one (the walkthrough's D-6, D-2821): the editors
		// asked only where a deck takes one.
		$taking  = ( $this->placing )()->taking( $state->id, ...$ids );
		$taking  = array() !== $taking && null !== $this->editors && ( $this->editors )()->none() ? array() : array_flip( $taking );
		$options = array();
		foreach ( $cards as $at => $option ) {
			$options[] = array( 'graphic' => isset( $taking[ $ids[ $at ] ] ) ? GraphicWords::takes() : '' ) + Cast::map( $option );
		}
		$step['options'] = $options;
		return $step;
	}

	/**
	 * The least size for a sharp print that fills the picked deck, before the upload (#378, D-3824): the deck's cut line
	 * at the sharp line, `PrintBand::SHARP` (200 DPI), each side rounded up to 50 pixels, through `PixelWords`. The 100
	 * to 199 band is not named before the upload. Where the editor is not shown yet, the largest deck of the step's, as
	 * the issue asks with no deck picked: the editor's room, held from a deck's press, keeps this line's (#320, D-3100).
	 * Empty where no deck has a size to measure.
	 *
	 * @param bool  $asked Whether the kit's editor is asked: on the deck step of a kit that may offer it.
	 * @param bool  $shown Whether the editor is shown: a deck picked that takes a graphic.
	 * @param State $state The build.
	 */
	private static function sharp( bool $asked, bool $shown, State $state ): string {
		if ( ! $asked ) {
			return '';
		}
		$decks = $shown ? array( $state->counted()[ SlotKey::DECK ] ?? null ) : self::decks( $state );
		$sizes = array();
		foreach ( $decks as $deck ) {
			$scene = null === $deck ? null : Scene::of( Picks::none()->with( SlotKey::DECK, $deck ), $state->kit->picture );
			if ( null !== $scene ) {
				$sizes[] = array( $scene->deck['width'], $scene->deck['length'] );
			}
		}
		usort( $sizes, static fn( array $one, array $other ): int => $other[0] * $other[1] <=> $one[0] * $one[1] );
		$pixels  = static fn( int $micrometres ): int => (int) ( ceil( $micrometres * PrintBand::SHARP / ArtSize::INCH / self::ROUNDED ) * self::ROUNDED );
		$largest = $sizes[0] ?? null;
		return null === $largest ? '' : sprintf(
			/* translators: %s: an image's size, such as "1,650 by 6,400 pixels". */
			__( 'For a sharp print that fills this deck, use an image of at least %s.', 'creative-skateboard-builder' ),
			PixelWords::by( $pixels( $largest[0] ), $pixels( $largest[1] ) )
		);
	}

	/**
	 * The deck step's decks the shopper may pick.
	 *
	 * @param State $state The build, on the deck step.
	 * @return list<Part>
	 */
	private static function decks( State $state ): array {
		foreach ( $state->steps as $step ) {
			if ( SlotKey::DECK === $step->slot->key ) {
				return array_map( static fn( Option $option ): Part => $option->part, $step->options->offered );
			}
		}
		return array();
	}

	/**
	 * The editor's fixed words, from the shop's limits, or none where it is not shown and the limits are not read.
	 *
	 * @param UploadLimits|null $limits The shop's limits, where the editor is shown.
	 * @param int               $bleed  The bleed the legend names, in micrometres (D-2511).
	 * @return array{failed: string, unsaved: string, uploading: string, busy: string, over: string, wrong: string, percent: string, lead: string, accept: string, bleed: string, safe: string, removed: string}
	 */
	private static function words( ?UploadLimits $limits, int $bleed ): array {
		if ( null === $limits ) {
			return array(
				'failed'    => '',
				'unsaved'   => '',
				'uploading' => '',
				'busy'      => '',
				'over'      => '',
				'wrong'     => '',
				'percent'   => '',
				'lead'      => '',
				'accept'    => '',
				'bleed'     => '',
				'safe'      => '',
				'removed'   => '',
			);
		}
		return array(
			// What the script says where an upload got no answer it could read (D-2222).
			'failed'    => GraphicWords::failed( $limits ),
			// What the script says where a change got no answer, and while an upload is on its way (D-2253, D-2254).
			'unsaved'   => GraphicWords::unsaved(),
			'uploading' => GraphicWords::uploading(),
			// A second file chosen while one is on its way (#350, D-3271), and a file over the limit, in the server's own
			// refusal (#354, D-3272).
			'busy'      => UploadBusyWords::said(),
			'over'      => GraphicWords::refused( UploadRefusal::Bytes, $limits ),
			// A file of another type dropped or pasted, in the server's own refusal, and the percentage sent (#390).
			'wrong'     => GraphicWords::refused( UploadRefusal::Type, $limits ),
			/* translators: %s: how much of the image has been sent, as a percentage, such as "40 %". */
			'percent'   => __( 'Uploading your image: %s sent.', 'creative-skateboard-builder' ),
			// The lead and the file field's types, from the types the shop takes (D-2232).
			'lead'      => GraphicWords::lead( $limits ),
			'accept'    => implode( ',', array_map( static fn( GraphicType $type ): string => $type->value, $limits->types ) ),
			// The legend's bleed and safe area, their lengths through the inch's pattern (D-2232).
			'bleed'     => GraphicWords::bleed( $bleed ),
			'safe'      => GraphicWords::safe(),
			// Said once as Remove graphic takes it off the deck, the file field focused (D-2226).
			'removed'   => GraphicWords::removed(),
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
			GraphicForm::NO_DECK === $said => GraphicWords::noDeck(),
			SpaceRefused::CODE === $said   => SpaceWords::refused(),
			EditorRefused::CODE === $said  => EditorWords::refused(),
			// Something failed the shopper can't help (the 1.11.0 release audit's P-5, D-3556).
			GraphicFormAnswer::UNAVAILABLE === $said => UnavailableWords::said(),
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
		// A code to put in words, which changes nothing.
		return Queried::key( self::SAID );
	}

	/**
	 * The seconds to wait the plain form's address carries with the rate limit's code: a minute where it carries none,
	 * and an hour at most, whatever it says.
	 */
	private static function wait(): int {
		// A number to put in words, which changes nothing.
		$wait = Queried::number( self::WAIT );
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

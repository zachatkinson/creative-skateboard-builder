<?php
/**
 * A build's state, as the state route answers it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

// Above the imports: Plugin Check reads only a file's first 50 lines for the guard (gate 17, D-2942).
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Swap;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfLook;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\Amounts;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\ChangesAnswer;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\DeckBoards;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\NamedParts;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\OptionAnswer;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\OptionPage;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\PictureAnswer;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\PresetAnswers;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\ProblemAnswer;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\ReopenedAnswer;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\ShelfAnswer;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\SlotLabels;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\SizeWords;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\StepFilters;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\StepsAnswer;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\SummaryNotes;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\SwapsAnswer;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\SwapsOffer;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\TotalAnswer;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Service\BuildSwaps;
use CreativeBranding\SkateboardBuilder\Service\GraphicLead;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\Phases;
use CreativeBranding\SkateboardBuilder\Service\Reopened;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Service\ShelfView;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Service\StateStep;
use CreativeBranding\SkateboardBuilder\Service\StepShelf;

/**
 * Turns the state the service worked out into the document `schema/state.json` describes: the codes with their
 * sentences beside them, the amounts with the shop's way of writing them, and a card for each part on show. It
 * decides nothing of fit or price. What it does decide is what is on show:
 *
 * - **One step's options.** Every step says how many parts it offers and hides and why; only the step the shopper is
 *   on lists them.
 * - **24 at a time** (spec: Performance), of those offered and of those hidden, and 24 more each time the address
 *   asks. Parts the shop can supply come before those it cannot, each in the engine's own order, and the part the
 *   step counts is always among them.
 * - **The step's filters** (spec: A step): the brands and the sizes among the parts offered, and those alone listed
 *   where the address names one.
 * - **The owner's own words through their filters:** `cbuild_slot_label`, `cbuild_preset_label` and `cbuild_kit_text`.
 * - **Cards for those and no others,** asked for in one call: the options listed, the parts the total counts, and the
 *   parts a change list names.
 * - **What is in the box** (spec: The picture): each part the total counts, labelled, and the build in a sentence.
 * - **What others add under the total:** the delivery line's two filters, and `cbuild_summary_notes`.
 *
 * @since 0.4.0
 */
final class StateAnswer {

	/**
	 * How many lines other plugins may put under the total.
	 *
	 * @since 0.6.0
	 */
	public const int NOTES = 6;

	/**
	 * Constructor.
	 *
	 * @since 0.4.0
	 * @since 0.6.0 Takes what the shop says of delivery.
	 *
	 * @param PartCards    $cards    What a card shows of a part.
	 * @param Money        $money    Writes an amount as the shop does.
	 * @param Delivery     $delivery What the shop says of a build's delivery.
	 * @param PageRenderer $renderer Draws the layout for the page.
	 */
	public function __construct(
		private PartCards $cards,
		private Money $money,
		private Delivery $delivery,
		private PageRenderer $renderer
	) {}

	/**
	 * The drawn parts' layer images, since 0.7.0, given by the container through `withArtwork()`. An answer that an
	 * earlier release's container builds, in the request that replaces that release's files with these, has none, and
	 * draws the board with no layers and each part's labelled photo beside it (D-208).
	 *
	 * @var LayerArtwork|null
	 */
	private ?LayerArtwork $artwork = null;

	/**
	 * The step's shelf, since 1.0.0, given by the container through `withShelf()`. An answer an earlier release's
	 * container builds has none, and says null for it, as on the review.
	 *
	 * @var StepShelf|null
	 */
	private ?StepShelf $shelf = null;

	/**
	 * A preset's tile picture by kit and picks, since 1.0.0, given by the container through `withPictures()`: its
	 * address once made, or null. An answer an earlier release's container builds has none, and shows each preset's
	 * first part's photo (D-208, D-252).
	 *
	 * @var (Closure(int, array<string, int>): ?string)|null
	 */
	private ?Closure $pictures = null;

	/**
	 * The swaps a build is offered, since 1.3.0, given by the container through `withSwaps()`. An answer an earlier
	 * release's container builds has none, and offers no swap (#135, D-208).
	 *
	 * @var BuildSwaps|null
	 */
	private ?BuildSwaps $swaps = null;

	/**
	 * Knows the days a shopper's own graphic adds to a build, since 1.10.0, given by the container through
	 * `withLead()`. Without it the delivery filters are told 0.
	 *
	 * @var (Closure(): GraphicLead)|null
	 */
	private ?Closure $lead = null;

	/**
	 * The same answer, telling the delivery filters the days a shopper's own graphic adds (ALL-S-1, D-2904).
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicLead $lead Knows the days, asked only as an answer is made.
	 */
	public function withLead( Closure $lead ): self {
		$answer       = clone $this;
		$answer->lead = $lead;
		return $answer;
	}

	/**
	 * The same answer, with the swaps a build is offered (#135).
	 *
	 * @since 1.3.0
	 *
	 * @param BuildSwaps $swaps The swaps a build is offered.
	 */
	public function withSwaps( BuildSwaps $swaps ): self {
		$answer        = clone $this;
		$answer->swaps = $swaps;
		return $answer;
	}

	/**
	 * Times the answer's phases for a shop manager's Server-Timing header, since 1.2.0, given by the container through
	 * `withPhases()`. An answer an earlier release's container builds times nothing (#125, D-365).
	 *
	 * @var Phases|null
	 */
	private ?Phases $phases = null;

	/**
	 * The same answer, timing its shelf, its cards and its decks' boards (#125, D-365).
	 *
	 * @since 1.2.0
	 *
	 * @param Phases $phases Times each phase.
	 */
	public function withPhases( Phases $phases ): self {
		$answer         = clone $this;
		$answer->phases = $phases;
		return $answer;
	}

	/**
	 * A phase's work, timed where the answer has its phases.
	 *
	 * @template T
	 * @param string       $phase Its name.
	 * @param Closure(): T $work  The work.
	 * @return T
	 */
	private function timed( string $phase, Closure $work ): mixed {
		return null === $this->phases ? $work() : $this->phases->run( $phase, $work );
	}

	/**
	 * The same answer, with the presets' tile pictures (D-252).
	 *
	 * @since 1.0.0
	 *
	 * @param Closure(int, array<string, int>): ?string $pictures A preset's picture's address, or null until made.
	 */
	public function withPictures( Closure $pictures ): self {
		$answer           = clone $this;
		$answer->pictures = $pictures;
		return $answer;
	}

	/**
	 * The same answer, with the step's shelf (D-264).
	 *
	 * @since 1.0.0
	 *
	 * @param StepShelf $shelf The step's shelf.
	 */
	public function withShelf( StepShelf $shelf ): self {
		$answer        = clone $this;
		$answer->shelf = $shelf;
		return $answer;
	}

	/**
	 * The same answer, drawing the parts from their layer images.
	 *
	 * @since 0.7.0
	 *
	 * @param LayerArtwork $artwork The drawn parts' layer images.
	 */
	public function withArtwork( LayerArtwork $artwork ): self {
		$answer          = clone $this;
		$answer->artwork = $artwork;
		return $answer;
	}

	/**
	 * The answer.
	 *
	 * @since 0.4.0
	 * @since 0.6.0 Takes the address, for the step's filters and how many options it lists.
	 *
	 * @since 1.0.0 Takes what the route asks of the shelf, which comes before the link's.
	 *
	 * @param State           $state The build's state.
	 * @param BuildLink|null  $link  The address the build was asked at, or null for one that says nothing.
	 * @param ShelfQuery|null $query What the route asks of the step's shelf, or null for the link's.
	 * @return array<string, mixed>
	 */
	public function of( State $state, ?BuildLink $link = null, ?ShelfQuery $query = null ): array {
		$link  ??= new BuildLink();
		$view    = $this->timed( 'shelf', fn(): ?ShelfView => $this->shelf?->of( $state, $query ?? ShelfAnswer::page( $link ) ) );
		$current = null;
		$labels  = SlotLabels::of( $state );
		foreach ( $state->steps as $step ) {
			$current = $step->slot->key === $state->step ? $step : $current;
		}
		$page     = OptionPage::size( $link );
		$all      = $current->options->offered ?? array();
		$matching = OptionPage::matching( $state->step, $all, $link );
		// The part the step counts is one of those offered, or a pick that is hidden: it is listed with its own kind.
		$counts  = $current?->counted();
		$kept    = null === $current || null === $counts ? null : $current->options->offer( $counts->part->id );
		$offered = OptionPage::shown( $matching, $kept, $page );
		$hidden  = null === $current ? array() : OptionPage::shown( $current->options->hidden, null === $kept ? $counts : null, $page );
		$counted = $state->counted();
		$slugs   = NamedParts::brands( $all, $counted );
		$brands  = array() === $slugs ? array() : $this->cards->brands( $slugs );
		$amounts = Amounts::shops( $this->money );
		$swaps   = $this->swaps( $state, $amounts->decimals );
		$cards   = $this->timed( 'cards', fn(): array => $this->cards->cards( NamedParts::parts( $state, array_merge( $offered, $hidden ), $view, $swaps ) ) );
		$boards  = SlotKey::DECK === $state->step ? $this->timed( 'boards', fn(): array => ( new DeckBoards( $this->artwork, $this->renderer ) )->of( $state, array_merge( $offered, array_map( static fn( ShelfLook $look ): Option => $look->option, NamedParts::looks( $view ) ) ) ) ) : array();
		$options = new OptionAnswer( $state, $amounts, $cards, $boards );
		$listed  = static fn( Option $shown ): array => $options->of( $shown, $state->step, $current );
		return array(
			'kit'        => $state->id,
			'step'       => $state->step,
			'ready'      => $state->ready(),
			'texts'      => array(
				'lead_time'      => self::text( $state->kit->assembly->leadTime, 'lead_time', $state->id ),
				'returns_notice' => self::text( $state->kit->assembly->returnsNotice, 'returns_notice', $state->id ),
			),
			'presets'    => ( new PresetAnswers( $this->cards, $this->pictures ) )->of( $state, $labels, $cards, $amounts, $link ),
			'steps'      => StepsAnswer::of( $state, $labels ),
			'options'    => array_map( $listed, $offered ),
			'hidden'     => array_map( $listed, $hidden ),
			'filters'    => StepFilters::of( $state->step, $all, $brands, $link ),
			'matching'   => count( $matching ),
			'more'       => OptionPage::more( count( $matching ), $page ),
			// The step's dearest part, listed or not, which bounds the room its cards keep for a pick's answer, and how many
			// parts it holds, as one part is swapped for none (D-2781).
			'dearest'    => self::dearest( $current, $amounts ),
			'step_parts' => null === $current ? 0 : count( $current->options->offered ) + count( $current->options->hidden ),
		) + $this->rest( $state, $link, compact( 'view', 'current', 'counted', 'labels', 'cards', 'brands', 'amounts', 'swaps', 'listed', 'options' ) );
	}

	/**
	 * The price of the step's dearest part, offered or hidden, listed or not, as the shop writes it; empty on the review
	 * and where the step holds none (D-2781).
	 *
	 * @param StateStep|null $step    The step shown.
	 * @param Amounts        $amounts Writes an amount as the shop does.
	 */
	private static function dearest( ?StateStep $step, Amounts $amounts ): string {
		$prices = array_map( static fn( Option $option ): int => $option->part->price, null === $step ? array() : array( ...$step->options->offered, ...$step->options->hidden ) );
		return array() === $prices ? '' : $amounts->text( max( $prices ) );
	}

	/**
	 * The answer's second half: what keeps the build from the cart, its changes, swaps, total, picture and delivery,
	 * and the step's shelf.
	 *
	 * @param State                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        $state The build's state.
	 * @param BuildLink                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    $link  The address.
	 * @param array{view: ShelfView|null, current: StateStep|null, counted: array<string, Part>, labels: array<string, string>, cards: array<int, array{name: string, url: string, price: string, stock: string, stock_class: string, image: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, photo: bool, large?: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, rating?: array{average: float, count: int}|null}>, brands: array<string, string>, amounts: Amounts, swaps: list<array{swap: Swap, change: int}>, listed: Closure(Option): array<string, mixed>, options: OptionAnswer} $made What the first half made.
	 * @return array<string, mixed>
	 */
	private function rest( State $state, BuildLink $link, array $made ): array {
		$labels = $made['labels'];
		$held   = ProblemAnswer::held( $state, $made['cards'] );
		return array(
			'refused'           => array_map( static fn( BuildProblem $kept ): array => ProblemAnswer::refused( $kept, $labels, $held ), $state->refused ),
			'problems'          => array_map( static fn( BuildProblem $problem ): array => ProblemAnswer::of( $problem, $labels ), $state->validation->problems ),
			'changes'           => ChangesAnswer::of( $state, $labels, $made['cards'], $made['options'] ),
			// From 1.3.0: the swaps offered for the build, the same board for less first (#135, D-394, D-396).
			'swaps'             => SwapsAnswer::of( $made['swaps'], $made['cards'], $made['amounts'] ),
			'total'             => TotalAnswer::of( $state, $made['cards'], $made['amounts'] ),
			'picture'           => ( new PictureAnswer( $this->artwork, $this->renderer ) )->of( $state, $made['counted'], $labels, $made['brands'], $made['cards'] ),
			// From 1.10.0 the days the shopper's own graphic adds go to the filters too (ALL-S-1, D-2904).
			'delivery'          => $this->delivery->said( $state->id, $state->quote->assembly, $state->quote->total, $made['amounts']->decimals, $state->quote->lines, $link->replace, null === $this->lead ? 0 : ( $this->lead )()->of( $state ) ),
			'notes'             => SummaryNotes::of( $state, $made['amounts']->decimals ),
			// The shelf is the step's, so a view comes with the step it lists.
			'shelf'             => null === $made['view'] || null === $made['current'] ? null : ShelfAnswer::of( $made['view'], $state->step, $made['listed'], $made['current'] ),
			// From 1.0.0: whether the wheels picked come with their bearings, so the kit's bearings slot is filled (D-246),
			// and how the shop writes a price, for a page that formats a total itself.
			'bearings_included' => Builder::bearingsIncluded( $state ),
			'currency'          => $this->money->settings(),
		);
	}

	/**
	 * The swaps offered (#135): on the review every picked part's, on a step its own pick's.
	 *
	 * @param State $state    The build's state.
	 * @param int   $decimals How many decimals the minor unit is.
	 * @return list<array{swap: Swap, change: int}>
	 */
	private function swaps( State $state, int $decimals ): array {
		$swapper = $this->swaps;
		return null === $swapper || ! SwapsOffer::wanted( $state ) ? array() : $this->timed( 'swaps', fn(): array => $swapper->of( $state, $decimals ) );
	}

	/**
	 * A saved build as it reopens, for "Your build has changed" (D-254).
	 *
	 * @since 1.0.0
	 * @since 1.7.0 `StateAnswer\ReopenedAnswer` writes it.
	 *
	 * @param Reopened $reopened What changed.
	 * @return array{changes: list<array{slot: string, label: string, was: int, name: string, reason: string, closest: array{id: int, name: string}|null}>, prices: list<array{slot: string, label: string, part: int, name: string, then: string, now: string}>, then: string|null, now: string, picks: array<string, int>, first: string}
	 */
	public function reopened( Reopened $reopened ): array {
		return ( new ReopenedAnswer( $this->cards, Amounts::shops( $this->money ) ) )->of( $reopened );
	}

	/**
	 * A part's size, as the answer carries it, and as a share card names it (D-200).
	 *
	 * @since 0.7.0
	 * @since 1.7.0 `StateAnswer\SizeWords` names it, and the front asks it there (C-72).
	 * @api 1.6.0's classes call it (`tests/Fixtures/previous-release/services.json`), and a request that began on 1.6.0
	 *      still runs them (D-208, D-1445).
	 *
	 * @param string $slot The slot's key.
	 * @param Part   $part The part.
	 * @return array{value: string, text: string}|null
	 */
	public static function size( string $slot, Part $part ): ?array {
		return SizeWords::size( $slot, $part );
	}

	/**
	 * A slot's label, as another plugin would have it said (spec: French and other languages).
	 *
	 * @since 0.5.0 Public, for the cart's sentences.
	 * @since 1.7.0 `StateAnswer\OwnerWords` says it. Kept for the order's callers and an
	 *              earlier release's classes (D-208); the front and the cart ask it (C-72).
	 * @since 1.8.0 `Words\OwnerWords` says it (COH-13, D-2055).
	 * @api 1.8.0's classes call it (D-208); this release's answer takes its labels from `SlotLabels` (COH-B3-12, D-2344).
	 *
	 * @param string $label The owner's label.
	 * @param string $slot  The slot's key.
	 * @param int    $kit   The kit product's ID.
	 */
	public static function label( string $label, string $slot, int $kit ): string {
		return OwnerWords::label( $label, $slot, $kit );
	}

	/**
	 * Another of the owner's texts, as another plugin would have it said.
	 *
	 * @since 0.4.0
	 * @since 1.7.0 `StateAnswer\OwnerWords` says it. Kept for the order's callers and an
	 *              earlier release's classes (D-208); the front and the cart ask it (C-72).
	 * @since 1.8.0 `Words\OwnerWords` says it (COH-13, D-2055).
	 *
	 * @param string $text  The owner's words.
	 * @param string $field Which text it is.
	 * @param int    $kit   The kit product's ID.
	 * @param string $of    The slot's key or the preset's position, for a text that belongs to one.
	 */
	public static function text( string $text, string $field, int $kit, string $of = '' ): string {
		return OwnerWords::text( $text, $field, $kit, $of );
	}
}

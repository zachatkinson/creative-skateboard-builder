<?php
/**
 * Answers what a build's state is.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildAssembly;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildValidator;
use CreativeBranding\SkateboardBuilder\Domain\Fit\ChangeList;
use CreativeBranding\SkateboardBuilder\Domain\Fit\ChangePlanner;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedCheck;
use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Fit\RiserClearance;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Recommender;
use CreativeBranding\SkateboardBuilder\Domain\Fit\SlotOptions;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Validation;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\Pricer;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\Quote;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one place a build's state is put together (spec: How it fits; Quality bar, DRY and SOLID): the state route and
 * both abilities ask here, so they cannot disagree. It looks the picks up among each slot's own parts, as the server
 * found them, and asks the domain for everything else: fit, the hidden counts, the recommendations, the change list,
 * the validation and the price. It decides nothing about fit or price itself, and takes nothing the caller says on
 * trust: a pick is an ID, and an ID that is not one of its slot's parts is refused and says nothing of the product
 * it names (spec: Security).
 *
 * @since 0.4.0
 */
final class BuildState {

	/**
	 * Constructor.
	 *
	 * @since 0.4.0
	 *
	 * @param Kits         $kits     The shop's kits and each slot's parts.
	 * @param ShopSettings $settings The shop's settings, for the build discount.
	 * @param Logger       $logger   Where a kit that does not read, and a build that cannot be priced, are written.
	 * @param Money        $money    The shop's currency, for its decimals (C-64, from 1.7.0).
	 * @param ShopFit      $fit      The shop's one fit engine (S2-22, D-1630), required from 1.8.0 (D-1956).
	 */
	public function __construct( private Kits $kits, private ShopSettings $settings, private Logger $logger, private Money $money, private ShopFit $fit ) {}

	/**
	 * The state of a build of a kit, or null when the shop has no such kit.
	 *
	 * @since 0.4.0
	 *
	 * @param int               $id       The kit product's ID.
	 * @param array<mixed>      $picks    The picks: slot key to part ID.
	 * @param array<mixed>|null $previous The picks as they were before the last one changed, for the change list.
	 * @param string|null       $step     The step the shopper is on: a slot's key, or the review. Null, or a slot the
	 *                                    kit lacks, is the first step with nothing picked.
	 * @param bool|null         $assembly Whether the shop assembles the build; null is the kit's own default.
	 * @param list<string>      $left     The slots the shopper chose to leave empty, by key. One the kit does not
	 *                                    require starts on no part; one it requires starts as any other does.
	 *
	 * @throws InvalidMoney When the build cannot be priced in the shop's currency settings. It is logged first.
	 */
	public function of( int $id, array $picks, ?array $previous = null, ?string $step = null, ?bool $assembly = null, array $left = array() ): ?State {
		$kit = $this->kits->kit( $id );
		if ( null === $kit ) {
			// The callers ask only for a kit a visitor may see, so this one is published and its settings do not
			// read: no shopper can open it, and nothing else tells the owner.
			$this->logger->hourly( 'kit_unread_' . $id, Logger::WARNING, 'A kit\'s settings do not read, so the builder cannot open it. Save its Build tab; the Catalogue check lists it.', array( 'kit' => $id ) );
			return null;
		}
		$engine                 = $this->fit->engine;
		[ $candidates, $parts ] = $this->candidates( $id, $kit );
		$refused                = array();
		$picked                 = self::found( $picks, $parts, $refused );
		$walked                 = self::walk( $engine, $kit, $picked, $candidates, $step, $left );
		[ $validation, $quote, $estimate, $presets, $discount ] = $this->priced( $engine, $id, $kit, $walked, $parts, $assembly );
		$keys = $kit->slots->keys();
		return new State(
			$id,
			$kit,
			$walked['steps'],
			null !== $step && ( State::REVIEW === $step || null !== $kit->slots->get( $step ) ) ? $step : ( $walked['first'] ?? $keys[ count( $keys ) - 1 ] ),
			$refused,
			$validation,
			null === $previous ? null : self::changes( $engine, $kit, $picked, self::found( $previous, $parts ), $candidates ),
			$quote,
			$discount,
			$presets,
			$estimate
		);
	}

	/**
	 * Each slot's parts, from what is kept of each part: reading them from the shop loads every product (D-116).
	 *
	 * @param int $id  The kit product's ID.
	 * @param Kit $kit The kit.
	 * @return array{array<string, list<Part>>, array<string, array<int, Part>>} The parts as listed, and by ID.
	 */
	private function candidates( int $id, Kit $kit ): array {
		// Read together, so the slots' kept parts are one read, not one a slot (the 1.10.0 audit's PERF-6).
		return $this->kits->together(
			function () use ( $id, $kit ): array {
				$candidates = array();
				$parts      = array();
				foreach ( $kit->slots->all() as $slot ) {
					$candidates[ $slot->key ] = $this->kits->offered( $id, $slot );
					$parts[ $slot->key ]      = array();
					foreach ( $candidates[ $slot->key ] as $part ) {
						$parts[ $slot->key ][ $part->id ] = $part;
					}
				}
				return array( $candidates, $parts );
			}
		);
	}

	/**
	 * The steps, walked in the kit's order. Two builds go through them (D-213). The one counted holds the picks
	 * alone: each slot's parts are held against it, and it is what is validated and priced. The one estimated adds
	 * each slot's recommendation, made against the picks and the recommendations before it, so the board they make
	 * together fits.
	 *
	 * @param FitEngine                 $engine     The fit engine.
	 * @param Kit                       $kit        The kit.
	 * @param Picks                     $picked     The picks found among the slots' parts.
	 * @param array<string, list<Part>> $candidates Each slot's parts.
	 * @param string|null               $step       The step asked for.
	 * @param list<string>              $left       The optional slots the shopper left empty.
	 * @return array{steps: list<StateStep>, counted: Picks, estimated: Picks, recommends: bool, started: bool, first: string|null}
	 */
	private static function walk( FitEngine $engine, Kit $kit, Picks $picked, array $candidates, ?string $step, array $left ): array {
		$clearance   = new RiserClearance( $engine );
		$recommender = new Recommender( $engine );
		$counted     = Picks::none();
		$estimated   = Picks::none();
		$recommends  = false;
		$steps       = array();
		$started     = true;
		$first       = null;
		foreach ( $kit->slots->all() as $slot ) {
			$options = self::cleared( $clearance, $kit, $counted, $engine->options( $kit, $slot->key, $counted, $candidates[ $slot->key ] ), $candidates );
			$part    = $picked->part( $slot->key );
			// A picked slot names a lead only on the step shown, the one whose cards are listed (D-340).
			$starts = $started && ( $slot->required || ! in_array( $slot->key, $left, true ) ) && ( null === $part || $slot->key === $step );
			$leads  = $starts ? self::leads( $engine, $clearance, $recommender, $kit, $slot->key, $estimated, $recommends, $options, $candidates ) : null;
			// Made with a pick too, for the order of the step's cards alone, so a pick never moves them (D-340).
			$recommended                          = null === $part ? $leads : null;
			$steps[]                              = new StateStep( $slot, $options, null === $part ? null : self::option( $options, $part->id ), $recommended, $leads );
			[ $counted, $estimated, $recommends ] = self::held( $slot->key, $part, $recommended, $counted, $estimated, $recommends );
			if ( null === $part ) {
				$first ??= $slot->key;
			}
			// A later slot recommends a part once every slot the kit requires before it has one, picked or recommended.
			$started = $started && ( null !== $part || null !== $recommended || ! $slot->required );
		}
		return compact( 'steps', 'counted', 'estimated', 'recommends', 'started', 'first' );
	}

	/**
	 * The builds after a step: its pick counted and estimated, or its recommendation estimated alone.
	 *
	 * @param string      $slot        The slot's key.
	 * @param Part|null   $part        Its pick.
	 * @param Option|null $recommended Its recommendation, where it has no pick.
	 * @param Picks       $counted     The picks before it.
	 * @param Picks       $estimated   The picks and recommendations before it.
	 * @param bool        $recommends  Whether a step before it recommended a part.
	 * @return array{Picks, Picks, bool}
	 */
	private static function held( string $slot, ?Part $part, ?Option $recommended, Picks $counted, Picks $estimated, bool $recommends ): array {
		if ( null !== $part ) {
			return array( $counted->with( $slot, $part ), $estimated->with( $slot, $part ), $recommends );
		}
		return null === $recommended ? array( $counted, $estimated, $recommends ) : array( $counted, $estimated->with( $slot, $recommended->part ), true );
	}

	/**
	 * The part a step leads with: the recommendation among its options, held against the recommendations before it
	 * where there are any, and the step's own card for that part where it offers one.
	 *
	 * @param FitEngine                 $engine      The fit engine.
	 * @param RiserClearance            $clearance   Clears the risers the build needs.
	 * @param Recommender               $recommender Recommends a part.
	 * @param Kit                       $kit         The kit.
	 * @param string                    $slot        The slot's key.
	 * @param Picks                     $estimated   The picks and the recommendations before it.
	 * @param bool                      $recommends  Whether a step before it recommended a part: where none did, the
	 *                                               options against the estimate are the step's own.
	 * @param SlotOptions               $options     The step's options, held against the picks alone.
	 * @param array<string, list<Part>> $candidates  Each slot's parts.
	 */
	private static function leads( FitEngine $engine, RiserClearance $clearance, Recommender $recommender, Kit $kit, string $slot, Picks $estimated, bool $recommends, SlotOptions $options, array $candidates ): ?Option {
		$against = $recommends ? self::cleared( $clearance, $kit, $estimated, $engine->options( $kit, $slot, $estimated, $candidates[ $slot ] ), $candidates ) : $options;
		$leads   = $recommender->among( $kit, $slot, $estimated, $against );
		// A part that fits the board the estimate counts fits the picks alone: it is the card the step offers.
		return null === $leads ? null : ( $options->offer( $leads->part->id ) ?? $leads );
	}

	/**
	 * The build validated and priced, its estimate, and each preset as the build it starts.
	 *
	 * @param FitEngine                                                                                                            $engine   The fit engine.
	 * @param int                                                                                                                  $id       The kit product's ID.
	 * @param Kit                                                                                                                  $kit      The kit.
	 * @param array{steps: list<StateStep>, counted: Picks, estimated: Picks, recommends: bool, started: bool, first: string|null} $walked The steps walked.
	 * @param array<string, array<int, Part>>                                                                                      $parts    Each slot's parts, by ID.
	 * @param bool|null                                                                                                            $assembly Whether the link asks for assembly.
	 * @return array{Validation, Quote, Quote|null, list<PresetState>, int} With the discount it was priced with.
	 *
	 * @throws InvalidMoney When the build cannot be priced in the shop's currency settings.
	 */
	private function priced( FitEngine $engine, int $id, Kit $kit, array $walked, array $parts, ?bool $assembly ): array {
		[ 'counted' => $counted, 'estimated' => $estimated, 'recommends' => $recommends, 'started' => $started ] = $walked;
		$validator  = new BuildValidator( $engine );
		$ids        = array_map( 'array_keys', $parts );
		$validation = $validator->validate( $kit, $counted, $ids );
		$discount   = $this->settings->terms()->discount;
		$decimals   = ShopDecimals::of( $this->money );
		$pricer     = new Pricer();
		$presets    = array();
		try {
			// The kit decides where it says always or never, whatever the link asks (B6, D-651), and a build with nothing
			// to put on the deck is not assembled (walkthrough D-4, D-2825).
			$quote = $pricer->quote( $kit, $validation->build, BuildAssembly::of( $kit, $assembly, $validation->build ), $discount, $decimals );
			// The estimate, while a recommendation fills a slot and the board it makes is whole: a board that cannot
			// be finished from what the shop has is given no price.
			$estimate = null;
			if ( $recommends && $started ) {
				$whole    = $validator->validate( $kit, $estimated, $ids );
				$estimate = $pricer->quote( $kit, $whole->build, BuildAssembly::of( $kit, $assembly, $whole->build ), $discount, $decimals );
			}
			// Each preset as the build it starts: its tile's total and what keeps it from the cart.
			foreach ( $kit->presets as $preset ) {
				$left      = array();
				$checked   = self::preset( $validator, $kit, $preset->picks, $parts, $left );
				$presets[] = new PresetState( $checked, $pricer->quote( $kit, $checked->build, BuildAssembly::of( $kit, null, $checked->build ), $discount, $decimals ), $left );
			}
		} catch ( InvalidMoney $unpriced ) {
			$this->logger->hourly( 'no_price_' . $id, Logger::ERROR, 'A build could not be priced in the shop\'s currency settings.', array( 'kit' => $id ) );
			throw $unpriced;
		}
		return array( $validation, $quote, $estimate, $presets, $discount );
	}

	/**
	 * The one check of a ready build (#104): its picks among their slots' parts, and what the validator finds of the
	 * build they make. A ready build with any problem, refused or found, is broken: its tile is left out for shoppers
	 * (`State::shownPresets()`) and the Catalogue check lists each problem as `preset_broken` for the owner.
	 *
	 * @since 1.1.0
	 *
	 * @param BuildValidator                  $validator The validator every build goes through.
	 * @param Kit                             $kit       The kit.
	 * @param array<string, int>              $picks     The preset's picks, by slot key.
	 * @param array<string, array<int, Part>> $parts     Each of the kit's slots' parts, by ID.
	 * @param list<BuildProblem>              $refused   Its picks that are no longer one of their slot's parts, added to.
	 */
	public static function preset( BuildValidator $validator, Kit $kit, array $picks, array $parts, array &$refused ): Validation {
		return $validator->validate( $kit, self::found( $picks, $parts, $refused ), array_map( 'array_keys', $parts ) );
	}

	/**
	 * The picks that are parts of their slots, as the server found those parts. One for a slot the kit lacks, or
	 * that is not one of its slot's parts, is refused.
	 *
	 * @param array<mixed>                    $picks   Slot key to part ID, as sent.
	 * @param array<string, array<int, Part>> $parts   Each of the kit's slots' parts, by ID.
	 * @param list<BuildProblem>              $refused The picks not taken, added to.
	 */
	private static function found( array $picks, array $parts, array &$refused = array() ): Picks {
		$found = Picks::none();
		foreach ( $picks as $slot => $id ) {
			$slot = (string) $slot;
			$id   = is_int( $id ) && $id > 0 ? $id : null;
			$part = null === $id ? null : ( $parts[ $slot ][ $id ] ?? null );
			if ( null === $part ) {
				$refused[] = new BuildProblem( isset( $parts[ $slot ] ) ? Problem::PartNotInSlot : Problem::SlotUnknown, $slot, $id );
				continue;
			}
			$found = $found->with( $slot, $part );
		}
		return $found;
	}

	/**
	 * A saved build's picks against the shop as it is now: what is gone, sold out or no longer fits, each with the
	 * closest part that fits in its place (D-254). Null where the kit does not read.
	 *
	 * @since 1.0.0
	 *
	 * @param int                $id    The kit product's ID.
	 * @param array<string, int> $picks The picks saved.
	 */
	public function check( int $id, array $picks ): ?SavedCheck {
		$kit = $this->kits->kit( $id );
		if ( null === $kit ) {
			return null;
		}
		[ $offered ] = $this->candidates( $id, $kit );
		return SavedCheck::of( $kit, $this->fit->engine, $picks, $offered, array() );
	}

	/**
	 * A part as its slot holds it: among those offered, or among those hidden.
	 *
	 * @param SlotOptions $options The slot's options.
	 * @param int         $id      The part's ID, which is one of the slot's.
	 */
	private static function option( SlotOptions $options, int $id ): ?Option {
		$offered = $options->offer( $id );
		if ( null !== $offered ) {
			return $offered;
		}
		foreach ( $options->hidden as $hidden ) {
			if ( $id === $hidden->part->id ) {
				return $hidden;
			}
		}
		return null;
	}

	/**
	 * What the first pick that changed does to the picks after it, or null when it breaks none of them.
	 *
	 * @param FitEngine                 $engine     The engine.
	 * @param Kit                       $kit        The kit.
	 * @param Picks                     $now        The picks as they are.
	 * @param Picks                     $before     The picks as they were.
	 * @param array<string, list<Part>> $candidates Each slot's parts.
	 */
	private static function changes( FitEngine $engine, Kit $kit, Picks $now, Picks $before, array $candidates ): ?ChangeList {
		foreach ( $kit->slots->keys() as $slot ) {
			$part = $now->part( $slot );
			if ( null !== $part && $part->id !== $before->part( $slot )?->id ) {
				$list = ( new ChangePlanner( $engine ) )->plan( $kit, $before, $slot, $part, $candidates );
				return $list->isClean() ? null : $list;
			}
		}
		return null;
	}

	/**
	 * A step's options with what the kit cannot supply moved to the hidden (D-245): wheels no riser in stock clears
	 * with bolts R4 allows, and risers no bolt in stock reaches through. Other slots' options are as the engine gave.
	 *
	 * @param RiserClearance            $clearance  The clearance.
	 * @param Kit                       $kit        The kit.
	 * @param Picks                     $build      The build the options are held against.
	 * @param SlotOptions               $options    The engine's options.
	 * @param array<string, list<Part>> $candidates Each slot's parts.
	 */
	private static function cleared( RiserClearance $clearance, Kit $kit, Picks $build, SlotOptions $options, array $candidates ): SlotOptions {
		return match ( $options->slot ) {
			SlotKey::WHEELS => $clearance->wheels( $kit, $build, $options, $candidates[ SlotKey::RISERS ] ?? array(), $candidates[ SlotKey::HARDWARE ] ?? array() ),
			SlotKey::RISERS => $clearance->risers( $kit, $build, $options, $candidates[ SlotKey::HARDWARE ] ?? array() ),
			default         => $options,
		};
	}
}

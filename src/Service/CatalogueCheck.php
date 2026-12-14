<?php
/**
 * The Catalogue check.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Look\LookKey;
use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildValidator;
use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Domain\Scene\Scene;
use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\PartCatalogue;
use CreativeBranding\SkateboardBuilder\Port\PartLooks;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\ReindexStore;
use CreativeBranding\SkateboardBuilder\Port\WheelFaces;
use CreativeBranding\SkateboardBuilder\Port\WheelPackFaces;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What stands between the shop's catalogue and a builder that offers every part it should (spec: Admin, Catalogue
 * check). It decides nothing about fit: a part's findings are the engine's, asked of the part alone, and a preset's
 * problems are the build validator's. It runs when asked, reads the sources as the indexer does, and writes
 * nothing.
 *
 * @since 0.3.0
 */
final class CatalogueCheck {

	/**
	 * Parts read at a time.
	 */
	public const int BATCH = 100;

	/**
	 * What it finds without a kit: two sources that say different things of a part, a value a source holds that
	 * cannot be read, and background work that failed.
	 */
	public const string DISAGREE       = 'sources_disagree';
	public const string UNREAD         = 'value_unread';
	public const string REINDEX_FAILED = 'reindex_failed';
	public const string IMPORT_FAILED  = 'import_failed';
	public const string JOBS_FAILED    = 'jobs_failed';

	/**
	 * What it finds in a kit: settings that do not read (since 0.4.0), a slot with no parts or none in stock, a part
	 * that lacks a spec a rule needs, a part a rule had to assume something of (from 1.4.0, or the 3D view), and a
	 * preset that can no longer be bought as it is.
	 */
	public const string KIT_UNREAD    = 'kit_unread';
	public const string SLOT_EMPTY    = 'slot_empty';
	public const string SLOT_NO_STOCK = 'slot_out_of_stock';
	public const string SPEC_MISSING  = 'spec_missing';
	public const string ASSUMED       = 'spec_assumed';
	public const string PRESET        = 'preset_broken';

	/**
	 * A part of a slot the picture draws has no layer image, so the picture shows its labelled photo (since 0.7.0).
	 */
	public const string LAYER_MISSING = 'layer_missing';

	/**
	 * A product's variations share a photo and a layer image, so the builder shows them as one card and asks what
	 * tells them apart after the pick (since 1.0.0, D-281). Said, not a fix.
	 */
	public const string LOOK_SHARED = 'look_shared';

	/**
	 * The shop ticked "Not offered in the builder" on a part, or on a variation's product, so no kit offers it (since
	 * 1.2.0, #116, D-351). Its `values` say whose box: `from` is `part` or `product`. Said, not a fix.
	 */
	public const string NOT_OFFERED = 'part_not_offered';


	/**
	 * The note on a deck or wheel the 3D view assumes a usual size for, where the kit's 3D view is on (1.4.0, #139,
	 * D-473): its nose, tail, concave or kick, or its width. Said, not a fix: the part is offered and drawn.
	 */
	public const string SCENE_ASSUMED = 'scene_assumed';

	/**
	 * The engine's notes that mean a rule went without a spec and assumed the usual, each with the spec to fill in.
	 */
	private const array NOTES = array(
		'pattern_assumed'  => 'hole_pattern',
		'axle_assumed'     => 'axle_diameter',
		'length_unchecked' => 'deck_length',
		'limit_from_class' => 'max_wheel',
	);

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param Kits          $kits      The shop's kits.
	 * @param PartCatalogue $catalogue The shop's parts.
	 * @param SpecIndexer   $indexer   Reads the sources.
	 * @param ReindexStore  $reindex   Where the reindex is.
	 * @param ImportStore   $import    The import in hand.
	 * @param Queue         $queue     The background queue.
	 * @param ShopFit       $fit       The shop's one fit engine (S2-22, D-1630), required from 1.8.0 (D-1956).
	 */
	public function __construct(
		private Kits $kits,
		private PartCatalogue $catalogue,
		private SpecIndexer $indexer,
		private ReindexStore $reindex,
		private ImportStore $import,
		private Queue $queue,
		private ShopFit $fit
	) {}

	/**
	 * The parts' layer images, since 0.7.0, given by the container through `withLayers()`. A check that an earlier
	 * release's container builds, in the request that replaces that release's files with these, has none, and finds no
	 * missing layer image (D-208).
	 *
	 * @var LayerImages|null
	 */
	private ?LayerImages $layers = null;

	/**
	 * The same check, finding the drawn parts that have no layer image.
	 *
	 * @since 0.7.0
	 *
	 * @param LayerImages $layers The parts' layer images.
	 */
	public function withLayers( LayerImages $layers ): self {
		$check         = clone $this;
		$check->layers = $layers;
		return $check;
	}

	/**
	 * The parts' looks, since 1.0.0, given by the container through `withLooks()`. A check an earlier release's
	 * container builds has none, and says nothing of shared cards (D-208).
	 *
	 * @var PartLooks|null
	 */
	private ?PartLooks $looks = null;

	/**
	 * The same check, saying which variations share a card.
	 *
	 * @since 1.0.0
	 *
	 * @param PartLooks $looks The parts' looks.
	 */
	public function withLooks( PartLooks $looks ): self {
		$check        = clone $this;
		$check->looks = $looks;
		return $check;
	}

	/**
	 * The parts the shop keeps out, since 1.2.0, given by the container through `withKeptOut()`. A check an earlier
	 * release's container builds has none, and lists none (D-208).
	 *
	 * @var PartsKeptOut|null
	 */
	private ?PartsKeptOut $kept = null;

	/**
	 * The same check, listing the parts the shop keeps out of the builder.
	 *
	 * @since 1.2.0
	 *
	 * @param PartsKeptOut $kept The parts the shop keeps out.
	 */
	public function withKeptOut( PartsKeptOut $kept ): self {
		$check       = clone $this;
		$check->kept = $kept;
		return $check;
	}

	/**
	 * The same check, saying nothing of shared cards: for Site Health, which counts none (D-281).
	 *
	 * @since 1.0.0
	 */
	public function withoutLooks(): self {
		$check        = clone $this;
		$check->looks = null;
		return $check;
	}

	/**
	 * The shop's mixed wheel packs, since 1.8.0, with the 3D view's reading of each pack's faces, given together by
	 * the container through `withPacks()`. A check an earlier release's container builds has neither, and lists no
	 * pack (D-208, D-1903, D-2010).
	 *
	 * @var array{WheelPacks, WheelPackFaces}|null
	 */
	private ?array $packs = null;

	/**
	 * A copy that lists each mixed pack whose faces fall back, as the 3D view reads them (M18, L2-3, D-1903, D-2010).
	 *
	 * @since 1.8.0
	 *
	 * @param WheelPacks     $packs The packs.
	 * @param WheelPackFaces $faces The 3D view's reading of each pack's faces.
	 */
	public function withPacks( WheelPacks $packs, WheelPackFaces $faces ): self {
		$check        = clone $this;
		$check->packs = array( $packs, $faces );
		return $check;
	}

	/**
	 * The 3D view's reading of each wheel's photo, since 1.9.0, given by the container through `withWheelFaces()`. A
	 * check an earlier release's container builds has none, and lists no wheel (D-208, D-2197).
	 *
	 * @var WheelFaces|null
	 */
	private ?WheelFaces $faces = null;

	/**
	 * A copy that lists each wheel part offered whose photo gives the 3D view no face, and why (#266, D-2197).
	 *
	 * @since 1.9.0
	 *
	 * @param WheelFaces $faces The 3D view's reading of each wheel's photo.
	 */
	public function withWheelFaces( WheelFaces $faces ): self {
		$check        = clone $this;
		$check->faces = $faces;
		return $check;
	}

	/**
	 * Run the check.
	 *
	 * @since 0.3.0
	 *
	 * @return list<CheckFinding> Background work first, then each kit, then each part by ID, then the parts the
	 *                            picture lacks a layer image of, which a new shop has many of and which stop no sale
	 *                            (D-193), then the mixed packs whose faces fall back (D-1903), then the wheels
	 *                            whose photos give the 3D view no face (D-2197). None when all is well.
	 */
	public function run(): array {
		$found   = $this->work();
		$layers  = array();
		$shared  = array();
		$offered = array();
		$kits    = $this->kits->all();
		// A kit product that is not among those that read: no shopper can open it, and it has no slot to check.
		foreach ( $this->kits->ids() as $id ) {
			if ( ! isset( $kits[ $id ] ) ) {
				$found[] = new CheckFinding( self::KIT_UNREAD, kit: $id );
			}
		}
		foreach ( $kits as $id => $kit ) {
			// Each slot's parts are read once a run (the 1.6.0 audit's S2-20).
			$slots   = $this->slots( $id, $kit['kit'] );
			$found   = array( ...$found, ...$this->kit( $id, $kit['kit'], $slots ) );
			$layers  = array( ...$layers, ...$this->layers( $id, $slots ) );
			$shared  = array( ...$shared, ...$this->shared( $id, $slots ) );
			$offered = self::offered( $offered, $id, $slots );
		}
		$page = 0;
		do {
			$ids = $this->catalogue->page( ++$page, self::BATCH );
			if ( array() !== $ids ) {
				$found = array( ...$found, ...$this->parts( ...$ids ) );
			}
			$full = count( $ids ) >= self::BATCH;
		} while ( $full );
		// Each pack is named with the kits and slots that offer it, as its other findings are (D-2066).
		$packs = null === $this->packs ? array() : PackFaces::findings( ...$this->packs, offered: $offered );
		// Each wheel whose photo gives no face, with why, after the packs (#266, D-2197).
		$wheels = null === $this->faces ? array() : WheelFaceFindings::findings( $this->faces, $offered, $this->packs[0] ?? null );
		return array( ...$found, ...$layers, ...$shared, ...$packs, ...$wheels );
	}

	/**
	 * Each product of a kit's slot whose parts share a photo and a layer image, and so a card, with those parts: the
	 * looks the step groups them into (D-240), in the slots' order.
	 *
	 * @param int                       $id    The kit product's ID.
	 * @param array<string, list<Part>> $slots Each slot's parts, by slot, in the slots' order.
	 * @return list<CheckFinding>
	 */
	private function shared( int $id, array $slots ): array {
		if ( null === $this->looks ) {
			return array();
		}
		$found = array();
		foreach ( $slots as $slot => $candidates ) {
			$ids    = array_map( static fn( Part $part ): int => $part->id, $candidates );
			$groups = array();
			$owners = array();
			foreach ( $this->looks->looks( $ids ) as $part => $fact ) {
				$key              = LookKey::of( $fact->product, $fact->photo, $fact->layer );
				$groups[ $key ][] = $part;
				$owners[ $key ]   = $fact->product;
			}
			foreach ( $groups as $key => $parts ) {
				if ( count( $parts ) > 1 ) {
					$found[] = new CheckFinding( self::LOOK_SHARED, $owners[ $key ], $id, $slot, values: array( 'parts' => implode( ', ', $parts ) ) );
				}
			}
		}
		return $found;
	}

	/**
	 * Each part's kits and slots, with a kit's added: where a pack's finding is said (D-2066).
	 *
	 * @param array<int, list<array{kit: int, slot: string}>> $offered The kits' and slots' read so far, by part ID.
	 * @param int                                             $id      The kit product's ID.
	 * @param array<string, list<Part>>                       $slots   Each slot's parts, by slot, in the slots' order.
	 * @return array<int, list<array{kit: int, slot: string}>>
	 */
	private static function offered( array $offered, int $id, array $slots ): array {
		foreach ( $slots as $slot => $candidates ) {
			foreach ( $candidates as $part ) {
				$offered[ $part->id ][] = array(
					'kit'  => $id,
					'slot' => $slot,
				);
			}
		}
		return $offered;
	}

	/**
	 * The parts of a kit's drawn slots that have no layer image, in the slots' order.
	 *
	 * @param int                       $id    The kit product's ID.
	 * @param array<string, list<Part>> $slots Each slot's parts, by slot, in the slots' order.
	 * @return list<CheckFinding>
	 */
	private function layers( int $id, array $slots ): array {
		if ( null === $this->layers ) {
			return array();
		}
		$found = array();
		foreach ( $slots as $slot => $candidates ) {
			if ( ! in_array( $slot, Layout::DRAWN, true ) ) {
				continue;
			}
			$parts   = array_map( static fn( Part $part ): int => $part->id, $candidates );
			$layered = $this->layers->layered( ...$parts );
			foreach ( $parts as $part ) {
				if ( ! in_array( $part, $layered, true ) ) {
					$found[] = new CheckFinding( self::LAYER_MISSING, $part, $id, $slot );
				}
			}
		}
		return $found;
	}

	/**
	 * Background work that failed.
	 *
	 * @return list<CheckFinding>
	 */
	private function work(): array {
		$found = array();
		$work  = ( new FailedWork( $this->reindex, $this->queue, $this->import ) )->read();
		if ( ReindexState::FAILED === $work['reindex']?->phase ) {
			$found[] = new CheckFinding( self::REINDEX_FAILED );
		}
		if ( ImportState::FAILED === $work['import']?->status ) {
			$found[] = new CheckFinding( self::IMPORT_FAILED );
		}
		if ( $work['failed'] > 0 ) {
			$found[] = new CheckFinding( self::JOBS_FAILED, values: array( 'count' => (string) $work['failed'] ) );
		}
		return $found;
	}

	/**
	 * Each slot's parts, by slot, in the slots' order: read once a run.
	 *
	 * @param int $id  The kit product's ID.
	 * @param Kit $kit The kit.
	 * @return array<string, list<Part>>
	 */
	private function slots( int $id, Kit $kit ): array {
		$slots = array();
		foreach ( $kit->slots->all() as $slot ) {
			$slots[ $slot->key ] = $this->kits->candidates( $id, $slot->key );
		}
		return $slots;
	}

	/**
	 * What is wrong in one kit: each part's specs, each slot's stock, then each preset.
	 *
	 * @param int                       $id    The kit product's ID.
	 * @param Kit                       $kit   The kit.
	 * @param array<string, list<Part>> $slots Each slot's parts, by slot, in the slots' order.
	 * @return list<CheckFinding>
	 */
	private function kit( int $id, Kit $kit, array $slots ): array {
		$engine = $this->fit->engine;
		$found  = array();
		$parts  = array();
		foreach ( $slots as $slot => $candidates ) {
			$parts[ $slot ] = array();
			$stocked        = false;
			foreach ( $candidates as $part ) {
				$parts[ $slot ][ $part->id ] = $part;
				$stocked                     = $stocked || $part->inStock;
				$found                       = array( ...$found, ...$this->part( $engine, $id, $kit, $slot, $part ) );
			}
			if ( array() === $candidates ) {
				$found[] = new CheckFinding( self::SLOT_EMPTY, 0, $id, $slot );
			} elseif ( ! $stocked ) {
				$found[] = new CheckFinding( self::SLOT_NO_STOCK, 0, $id, $slot );
			}
		}
		return array( ...$found, ...self::presets( $engine, $id, $kit, $parts ) );
	}

	/**
	 * What one part of a slot lacks: a spec a rule needs, or one a rule or the 3D view assumed.
	 *
	 * @param FitEngine $engine The engine.
	 * @param int       $id     The kit product's ID.
	 * @param Kit       $kit    The kit.
	 * @param string    $slot   The slot.
	 * @param Part      $part   The part.
	 * @return list<CheckFinding>
	 */
	private function part( FitEngine $engine, int $id, Kit $kit, string $slot, Part $part ): array {
		// Two rules may need the same spec of a part; it is said once, by the first.
		$lacks = array();
		foreach ( $engine->judge( $kit, $slot, $part, Picks::none() ) as $finding ) {
			$named  = $finding->values['spec'] ?? '';
			$spec   = MessageCode::SpecMissing === $finding->code && is_string( $named ) ? $named : ( self::NOTES[ $finding->code->value ] ?? '' );
			$lacks += array( $spec => $finding );
		}
		unset( $lacks[''] );
		$found = array();
		foreach ( $lacks as $spec => $finding ) {
			$found[] = MessageCode::SpecMissing === $finding->code
				? new CheckFinding( self::SPEC_MISSING, $part->id, $id, $slot, $spec, array( 'rule' => $finding->rule->value ) )
				: new CheckFinding( self::ASSUMED, $part->id, $id, $slot, $spec, array( 'note' => $finding->code->value ) );
		}
		// The 3D view's own sizes, which no rule reads: listed only where the kit's 3D view is on, so a shop that keeps it
		// off is told nothing new (D-473).
		foreach ( $kit->settings->view3d ? Scene::assumes( $slot, $part->specs ) : array() as $spec ) {
			$found[] = new CheckFinding( self::ASSUMED, $part->id, $id, $slot, $spec->value, array( 'note' => self::SCENE_ASSUMED ) );
		}
		return $found;
	}

	/**
	 * Each preset by the one check its tile is shown or left out by (#104): what keeps it from the cart.
	 *
	 * @param FitEngine                       $engine The engine.
	 * @param int                             $id     The kit product's ID.
	 * @param Kit                             $kit    The kit.
	 * @param array<string, array<int, Part>> $parts  Each slot's parts, by slot and ID.
	 * @return list<CheckFinding>
	 */
	private static function presets( FitEngine $engine, int $id, Kit $kit, array $parts ): array {
		$validator = new BuildValidator( $engine );
		$found     = array();
		foreach ( $kit->presets as $preset ) {
			$refused = array();
			$checked = BuildState::preset( $validator, $kit, $preset->picks, $parts, $refused );
			foreach ( array_merge( $refused, $checked->problems ) as $problem ) {
				if ( null === $problem->part ) {
					// An empty slot: its part is no longer the slot's, which is said by that part's line.
					continue;
				}
				$found[] = new CheckFinding(
					self::PRESET,
					$problem->part,
					$id,
					$problem->slot,
					'',
					array(
						'preset'  => $preset->name,
						'problem' => $problem->code->value,
					)
				);
			}
		}
		return $found;
	}

	/**
	 * What is wrong with what the sources say of these parts.
	 *
	 * @param int ...$ids Part IDs.
	 * @return list<CheckFinding>
	 */
	private function parts( int ...$ids ): array {
		$found = array();
		foreach ( null === $this->kept ? array() : $this->kept->keptOut( ...$ids ) as $id => $from ) {
			$found[] = new CheckFinding( self::NOT_OFFERED, $id, values: array( 'from' => $from ) );
		}
		// A variation set to "Any" of an attribute, which no kit offers (the 1.9.0 audit's ALL-E3, D-2377).
		$found = array( ...$found, ...AnyValueFindings::of( $this->kept, ...$ids ) );
		foreach ( $this->indexer->resolve( ...$ids ) as $id => $sourced ) {
			foreach ( $sourced->resolution->disagreements as $disagreement ) {
				foreach ( $disagreement->others as $other ) {
					$found[] = new CheckFinding(
						self::DISAGREE,
						$id,
						0,
						'',
						$disagreement->kept->key->value,
						array(
							'kept'       => $disagreement->kept->text,
							'kept_from'  => $disagreement->kept->origin->value,
							'kept_ref'   => $disagreement->kept->ref,
							'other'      => $other->text,
							'other_from' => $other->origin->value,
							'other_ref'  => $other->ref,
						)
					);
				}
			}
			foreach ( $sourced->unread as $unread ) {
				$found[] = new CheckFinding(
					self::UNREAD,
					$id,
					0,
					'',
					$unread->key,
					array(
						'text'   => $unread->text,
						'from'   => $unread->origin->value,
						'ref'    => $unread->ref,
						'reason' => $unread->reason,
					)
				);
			}
		}
		return $found;
	}
}

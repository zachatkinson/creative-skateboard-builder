<?php
/**
 * Whether the kit that will be in force accepts the presets sent.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildValidator;
use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Preset;
use CreativeBranding\SkateboardBuilder\Port\KitOffers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Presets are held to the slots and rules that will be in force once the save is done, and are saved only when the
 * rules accept every one; slots saved beside presets that are not must leave the stored presets reading (S2-1,
 * D-1174; the 1.6.0 cohesion review's §1.4 and §6, D-1182).
 *
 * @since 1.7.0
 */
final class PresetCheck {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 * @since 1.8.0 Takes `Port\KitOffers`, which 1.7.0's `KitEditor` passes as `Port\Kits` (COH-16, D-2051).
	 *
	 * @param KitOffers        $kits     Finds the parts a slot's sources take: the offers alone (COH-16, D-2051).
	 * @param DocumentProblems $problems What is wrong with a document.
	 * @param FitEngine        $engine   The shop's one fit engine (S2-22, D-1630).
	 */
	public function __construct( private KitOffers $kits, private DocumentProblems $problems, private FitEngine $engine ) {}

	/**
	 * The presets document to save, what is wrong with it, the parts its slots no longer offer, and each slot's parts
	 * as they were asked for. Presets sent as they are stored, whose only fault is a part their slot
	 * doesn't offer now (the shop hid it, or it can't be bought), are not a failed save: nothing in them changed, and
	 * they stay as they are, so no document is given. The tab names each such part instead (issue #62). An edited
	 * preset is held to the slots as before.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, mixed>                     $presets The presets document, from the tab's rows.
	 * @param array<string, mixed>|null                $stored  The presets as stored.
	 * @param array<string, array<string, mixed>|null> $inForce The slots, rules and assembly that will be stored.
	 * @return array{0: array<string, mixed>|null, 1: list<array{document: string, code: string, path: string, values: array<string, string>}>, 2: list<array{path: string, values: array<string, string>}>, 3: array<string, list<Part>>}
	 */
	public function check( array $presets, ?array $stored, array $inForce ): array {
		$parts     = array();
		$unoffered = array();
		$found     = DocumentProblems::rows( Codes::PRESETS, $presets, 'presets', static fn( Fields $row ): Preset => Preset::fromFields( $row ) );
		if ( array() === $found && array() !== $presets['presets'] ) {
			$found = $this->accepted( $presets, $inForce, $parts );
		}
		$saving = $presets;
		if ( array() !== $found && $stored === $presets && array( Codes::NOT_IN_SLOT ) === array_unique( array_column( $found, 'code' ) ) ) {
			foreach ( $found as $problem ) {
				$unoffered[] = array(
					'path'   => $problem['path'],
					'values' => $problem['values'],
				);
			}
			$saving = null;
			$found  = array();
		}
		return array( $saving, $this->problems->held( Codes::PRESETS, $presets, $found ), $unoffered, $parts );
	}

	/**
	 * Slots that are to be saved beside presets that are not: the presets that stay are the stored ones, and the pair
	 * must still read, or the kit is one no shopper can open.
	 *
	 * @since 1.7.0 From 0.4.0 to 1.6.0, `Codes::leaving()`.
	 *
	 * @param array<string, array<string, mixed>>                                                      $built        The documents made.
	 * @param array<string, mixed>|null                                                                $staying      The presets as stored.
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems     What is wrong so far.
	 * @param bool                                                                                     $slotsRefused Whether the slots are refused.
	 * @return list<array{document: string, code: string, path: string, values: array<string, string>}>
	 */
	public static function leaving( array $built, ?array $staying, array $problems, bool $slotsRefused ): array {
		$presetsRefused = in_array( Codes::PRESETS, array_column( $problems, 'document' ), true );
		if ( ! isset( $built[ Codes::SLOTS ] ) || $slotsRefused || null === $staying || ( ! $presetsRefused && isset( $built[ Codes::PRESETS ] ) ) ) {
			return array();
		}
		try {
			// The slots and the presets alone are in question, so the rules are the defaults, which always read.
			ScratchKit::of( $built[ Codes::SLOTS ], $staying );
		} catch ( InvalidDocument ) {
			return array( DocumentProblems::problem( Codes::SLOTS, Codes::LEAVE_PRESETS, 'slots' ) );
		}
		return array();
	}

	/**
	 * Whether the kit that will be in force accepts every preset: each names its slots' parts, fills what a build
	 * must, and holds no part the rules block. A part that is sold out is let through: stock comes and goes, and
	 * the Catalogue check and the builder say so when it is.
	 *
	 * @param array<string, mixed>                     $presets The presets document.
	 * @param array<string, array<string, mixed>|null> $inForce The slots, rules and assembly that will be stored.
	 * @param array<string, list<Part>>                $parts   Each slot's parts, filled as they are asked for.
	 * @return list<array{document: string, code: string, path: string, values: array<string, string>}>
	 */
	private function accepted( array $presets, array $inForce, array &$parts ): array {
		$key = Codes::PRESETS;
		if ( null === $inForce[ Codes::SLOTS ] ) {
			return array( DocumentProblems::problem( $key, Codes::NO_SLOTS, 'presets' ) );
		}
		try {
			$kit = ScratchKit::of( $inForce[ Codes::SLOTS ], $presets, $inForce[ Codes::RULES ] ?? null );
		} catch ( InvalidDocument $refused ) {
			return array( DocumentProblems::problem( $key, DocumentProblems::code( $key, $refused ), $refused->path ) );
		}

		$found     = array();
		$validator = new BuildValidator( $this->engine );
		$ids       = array();
		foreach ( $kit->slots->all() as $slot ) {
			$parts[ $slot->key ] = $this->kits->parts( $slot->sources );
			$ids[ $slot->key ]   = array_map( static fn( Part $part ): int => $part->id, $parts[ $slot->key ] );
		}
		foreach ( $kit->presets as $at => $preset ) {
			$picks = Picks::none();
			foreach ( $preset->picks as $slot => $id ) {
				$place = array_search( $id, $ids[ $slot ], true );
				$path  = self::path( $at, $slot );
				if ( false === $place ) {
					$found[] = DocumentProblems::problem( $key, Codes::NOT_IN_SLOT, $path, self::named( $preset->name, $slot, $id ) );
					continue;
				}
				$picks = $picks->with( $slot, $parts[ $slot ][ $place ] );
			}
			// The validator names a misfit from both sides, the deck and the trucks that do not fit it. It is said
			// once, of the part picked later, as the builder's steps would meet it.
			$misfits = array();
			foreach ( $validator->validate( $kit, $picks, $ids )->problems as $problem ) {
				// A blocked part alone has findings, and it always names its part.
				foreach ( $problem->findings as $finding ) {
					// A message belongs to one rule, so it names the misfit.
					$misfits[ $finding->code->value ] = DocumentProblems::problem(
						$key,
						Codes::BLOCKED,
						self::path( $at, $problem->slot ),
						self::named( $preset->name, $problem->slot, $problem->part ) + array(
							'rule'    => $finding->rule->value,
							'message' => $finding->code->value,
						)
					);
				}
			}
			$found = array( ...$found, ...array_values( $misfits ) );
		}
		return $found;
	}

	/**
	 * Where in the document a preset's pick is: `presets[<at>].picks.<slot>`.
	 *
	 * @param int    $at   The preset's place in the list.
	 * @param string $slot The slot's key.
	 */
	private static function path( int $at, string $slot ): string {
		return 'presets[' . $at . '].picks.' . $slot;
	}

	/**
	 * The values a refused preset's words need.
	 *
	 * @param string $preset The preset's name.
	 * @param string $slot   The slot's key.
	 * @param ?int   $part   The part's ID; none where the problem names no part.
	 * @return array{preset: string, slot: string, part: string}
	 */
	private static function named( string $preset, string $slot, ?int $part ): array {
		return array(
			'preset' => $preset,
			'slot'   => $slot,
			'part'   => (string) $part,
		);
	}
}

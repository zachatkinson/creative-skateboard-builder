<?php
/**
 * What the import in hand does, as the Import tab reports it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Import;

use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Service\ImportPlan;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\RefusedRows;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts what the import in hand does, row by row: a waiting one from what it would do now, any other from what it
 * did, with each change it would make and each row it cannot read (D-1189).
 *
 * @phpstan-type Change array{row: int, part: string, column: string, from: string, to: string}
 * @phpstan-type Wrong array{row: int, part: string, key: string, code: string, text: string}
 * @phpstan-type Worded array{row: int, part: string, column: string, problem: string}
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, inside `ImportScreen::render()`.
 */
final readonly class ImportReport {

	/**
	 * A report.
	 *
	 * @param array{rows: int, done: int, changed: int, same: int, refused: int} $counts  Its rows, and what they do or did.
	 * @param list<Change>                                                       $changes What a waiting import would change.
	 * @param list<Wrong>                                                        $wrong   The rows that cannot be read.
	 */
	private function __construct( public array $counts, public array $changes, public array $wrong ) {}

	/**
	 * The report of the import in hand.
	 *
	 * @since 1.7.0
	 *
	 * @param ImportState|null $state  The import, or null for none.
	 * @param SpecImport       $import What reads a waiting import's rows now.
	 */
	public static function of( ?ImportState $state, SpecImport $import ): self {
		$counts  = array(
			'rows'    => $state->total ?? 0,
			'done'    => null === $state ? 0 : min( $state->cursor, $state->total ),
			'changed' => $state->changed ?? 0,
			'same'    => $state->same ?? 0,
		);
		$changes = array();
		$wrong   = $state->refused ?? array();
		if ( null !== $state && ImportState::WAITING === $state->status ) {
			$summary           = SpecImport::summary( $import->plan( $state, 0, $state->total ) );
			$wrong             = $summary['refused'];
			$counts['changed'] = count( $summary['changed'] );
			$counts['same']    = $summary['same'];
			$changes           = self::changes( $summary['changed'] );
		}
		$counts['refused'] = RefusedRows::count( $wrong );
		return new self( $counts, $changes, $wrong );
	}

	/**
	 * Each change the rows would make, with its part and its column as a person reads them.
	 *
	 * @param list<array{row: int, name: string, sku: string, changes: list<array{key: string, from: string, to: string}>}> $changed The rows that change.
	 * @return list<Change>
	 */
	private static function changes( array $changed ): array {
		$changes = array();
		foreach ( $changed as $row ) {
			$part = ImportPlan::part( $row );
			foreach ( $row['changes'] as $change ) {
				$changes[] = array(
					'row'    => $row['row'],
					'part'   => $part,
					'column' => Cells::column( $change['key'] ),
					'from'   => Cells::shown( $change['key'], $change['from'] ),
					'to'     => Cells::shown( $change['key'], $change['to'] ),
				);
			}
		}
		return $changes;
	}

	/**
	 * The rows that cannot be read, worded once for the tab with no script and the kit's table alike: each row's part,
	 * its column as a person reads it, and what is wrong (the cohesion review's C-53).
	 *
	 * @since 1.7.0
	 *
	 * @return list<Worded>
	 */
	public function worded(): array {
		return array_map(
			static fn( array $entry ): array => array(
				'row'     => $entry['row'],
				'part'    => $entry['part'],
				'column'  => Cells::column( $entry['key'] ),
				'problem' => Sentences::rowProblem( $entry['code'], $entry['text'] ),
			),
			$this->wrong
		);
	}
}

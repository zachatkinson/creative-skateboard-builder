<?php
/**
 * What an import's rows would do.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\NamedLayers;
use CreativeBranding\SkateboardBuilder\Port\PartLayers;
use CreativeBranding\SkateboardBuilder\Port\PartSpecs;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says what each row of an import would change now, as the shop holds its parts when asked: for the screen, for the
 * dry run, and again for each batch that writes. A cell is checked by `SpecWriter`, as the Part specs panel's fields
 * are; a row with anything wrong in it changes nothing (the cohesion review's C-45, D-1224). Nothing is written here.
 *
 * @since 1.7.0
 */
final class ImportPlan {

	/**
	 * The `layer_image` column's reader; without it the column is passed over, as a 0.9.0 container builds
	 * SpecImport (D-208).
	 *
	 * @var LayerColumn|null
	 */
	private ?LayerColumn $column = null;

	/**
	 * The `pack_wheels` column's reader, since 1.8.0; without it the column is passed over (D-1902).
	 *
	 * @var PackColumn|null
	 */
	private ?PackColumn $packs = null;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PartSpecs  $parts  What each product holds.
	 * @param SpecTables $tables The charts.
	 * @param SpecWriter $writer Checks each row.
	 */
	public function __construct( private PartSpecs $parts, private SpecTables $tables, private SpecWriter $writer ) {}

	/**
	 * A copy that reads the `layer_image` column (D-287).
	 *
	 * @since 1.7.0
	 *
	 * @param LayerCheck       $check  Checks an image as the Layer image field does.
	 * @param PartLayers       $layers The parts' own layer images, and the Media Library's by name.
	 * @param LayerNeeds|null  $needs  What the picture needs of the page's parts, or null to ask `$check` part by part.
	 * @param NamedLayers|null $named The images by the page's names together, or null to ask `$layers` name by name.
	 */
	public function withLayers( LayerCheck $check, PartLayers $layers, ?LayerNeeds $needs = null, ?NamedLayers $named = null ): self {
		$copy         = clone $this;
		$copy->column = new LayerColumn( $check, $layers, $needs, $named );
		return $copy;
	}

	/**
	 * A copy that reads the `pack_wheels` column (M18, L2-3, D-1902).
	 *
	 * @since 1.8.0
	 *
	 * @param WheelPacks $packs The packs.
	 */
	public function withPacks( WheelPacks $packs ): self {
		$copy        = clone $this;
		$copy->packs = new PackColumn( $packs, $this->parts );
		return $copy;
	}

	/**
	 * What some of an import's rows would do now.
	 *
	 * @since 1.7.0 From SpecImport (0.3.0)
	 *
	 * @param ImportState $state The import.
	 * @param int         $from  The first row, from 0.
	 * @param int         $count How many rows.
	 * @return list<array{row: int, part: int, name: string, sku: string, fields: array<string, string>, table: int, size: string, layer: int, pack?: list<int>|null, changes: list<array{key: string, from: string, to: string}>, problems: list<array{key: string, code: string, text: string}>}>
	 *         A row is counted from 2: the heading is row 1.
	 */
	public function plan( ImportState $state, int $from, int $count ): array {
		$keys = array();
		foreach ( $state->rows as $row ) {
			$keys[] = SpecRow::key( (string) SpecRow::cell( $state, $row, $state->key ), $state->key );
		}
		$often          = array_count_values( $keys );
		$rows           = array_slice( $state->rows, $from, $count );
		$page           = array_slice( $keys, $from, $count );
		[ $ids, $held ] = $this->held( $state, $page );
		$layers         = $this->layers( $state, $rows, $page, $ids );
		$packs          = $this->packs( $state, $rows, $page, $ids );
		$charts         = $this->tables->all();
		$plan           = array();
		foreach ( $rows as $at => $row ) {
			$key      = $keys[ $from + $at ];
			$part     = $ids[ $key ] ?? 0;
			$now      = $held[ $part ] ?? null;
			$problems = SpecRow::matched( $state, $row, $key, $often[ $key ], $now );
			$plan[]   = null === $now || array() !== $problems
				? self::outcome( $from + $at, $part, $now, $problems )
				: $this->written( $state, $row, $from + $at, $part, $now, $charts, $layers, $packs );
		}
		return $plan;
	}

	/**
	 * The part each key names, and what those parts hold: by SKU, only a product that still has the SKU (D-208).
	 *
	 * @param ImportState  $state The import.
	 * @param list<string> $keys  The rows' keys.
	 * @return array{0: array<string, int>, 1: array<int, array{sku: string, name: string, fields: array<string, string>, table: int, size: string}>}
	 */
	private function held( ImportState $state, array $keys ): array {
		$asked = array_filter( $keys, static fn( string $key ): bool => '' !== $key );
		$ids   = SpecSheet::SKU === $state->key ? array_intersect_key( $state->found, array_flip( $asked ) ) : array_combine( $asked, array_map( 'intval', $asked ) );
		$held  = $this->parts->read( ...array_values( $ids ) );
		if ( SpecSheet::SKU === $state->key ) {
			// A product that has since lost the SKU is no longer the row's.
			$ids = array_filter( $ids, static fn( int $id, string $sku ): bool => ( $held[ $id ]['sku'] ?? null ) === $sku, ARRAY_FILTER_USE_BOTH );
		}
		return array( $ids, $held );
	}

	/**
	 * What a row would write to the part it names: its specs, its chart and size, and its layer image.
	 *
	 * @param ImportState                                                                               $state  The import.
	 * @param list<string>                                                                              $row    The row.
	 * @param int                                                                                       $at     The row, from 0.
	 * @param int                                                                                       $part   The part's ID.
	 * @param array{sku: string, name: string, fields: array<string, string>, table: int, size: string} $now What the part holds.
	 * @param array<int, array{name: string, table: mixed}>                                             $charts The charts, by ID.
	 * @param LayerColumn|null                                                                          $layers The layer image column, or null.
	 * @param PackColumn|null                                                                           $packs  The pack column, or null.
	 * @return array{row: int, part: int, name: string, sku: string, fields: array<string, string>, table: int, size: string, layer: int, pack?: list<int>|null, changes: list<array{key: string, from: string, to: string}>, problems: list<array{key: string, code: string, text: string}>}
	 */
	private function written( ImportState $state, array $row, int $at, int $part, array $now, array $charts, ?LayerColumn $layers, ?PackColumn $packs ): array {
		$sent = array();
		foreach ( SpecSheet::specs() as $spec ) {
			$typed = SpecRow::cell( $state, $row, $spec );
			if ( null !== $typed ) {
				$sent[ $spec ] = $typed;
			}
		}
		[ $asking, $problems ] = SpecRow::asking( $state, $row, $now, $charts );
		$naming                = array(
			'table' => $now['table'],
			'size'  => $now['size'],
		);
		$draft                 = $this->writer->draft( $sent, $now['fields'], $state->separator, $asking, $naming );
		$changes               = SpecRow::changes( $now, $draft, $charts );
		// Without the layer images, as a 0.9.0 container builds this class, the column is passed over (D-208).
		$own               = $layers?->own( $part );
		[ $layer, $wrong ] = null === $layers ? array( SpecImport::KEEP_LAYER, array() ) : $layers->asked( (string) SpecRow::cell( $state, $row, SpecSheet::LAYER ), $part );
		if ( SpecImport::KEEP_LAYER !== $layer && null !== $layers && null !== $own ) {
			$changes[] = SpecRow::change( SpecSheet::LAYER, $layers->fileName( $own['own'] ), $layers->fileName( $layer ) );
		}
		[ $pack, $unlisted, $listed ] = null === $packs ? array( null, array(), null ) : $packs->asked( (string) SpecRow::cell( $state, $row, PackColumn::NAME ), $part );
		if ( null !== $listed ) {
			$changes[] = $listed;
		}
		$outcome            = self::outcome( $at, $part, $now, array( ...$problems, ...$draft->problems, ...$wrong, ...$unlisted ) );
		$outcome['layer']   = $layer;
		$outcome['pack']    = $pack;
		$outcome['fields']  = $draft->fields;
		$outcome['table']   = $draft->table;
		$outcome['size']    = $draft->size;
		$outcome['changes'] = $changes;
		return $outcome;
	}

	/**
	 * A row's part as the shop names it, or its SKU, so the screen says which (D-795): one wording for the rows that
	 * change and the rows that cannot be read (the cohesion review's C-53).
	 *
	 * @since 1.7.0
	 *
	 * @param array{name: string, sku: string} $row The row.
	 */
	public static function part( array $row ): string {
		return '' === $row['name'] ? $row['sku'] : $row['name'];
	}

	/**
	 * A plan's rows sorted once: the rows that change a part, how many change nothing, and each problem with its row.
	 * A row with a problem is refused whole, whatever else it would change.
	 *
	 * @since 1.7.0 From SpecImport (0.4.0)
	 *
	 * @param list<array{row: int, part: int, name: string, sku: string, fields: array<string, string>, table: int, size: string, layer: int, pack?: list<int>|null, changes: list<array{key: string, from: string, to: string}>, problems: list<array{key: string, code: string, text: string}>}> $plan Rows, as `plan()` gives them.
	 * @return array{changed: list<array{row: int, part: int, name: string, sku: string, fields: array<string, string>, table: int, size: string, layer: int, pack?: list<int>|null, changes: list<array{key: string, from: string, to: string}>, problems: list<array{key: string, code: string, text: string}>}>, same: int, refused: list<array{row: int, part: string, key: string, code: string, text: string}>, rows: int}
	 *         `rows` is how many rows the problems are about.
	 */
	public static function summary( array $plan ): array {
		$changed = array();
		$same    = 0;
		$refused = array();
		$rows    = 0;
		foreach ( $plan as $row ) {
			if ( array() !== $row['problems'] ) {
				++$rows;
				foreach ( $row['problems'] as $problem ) {
					$refused[] = array(
						'row'  => $row['row'],
						'part' => self::part( $row ),
					) + $problem;
				}
			} elseif ( array() === $row['changes'] ) {
				++$same;
			} else {
				$changed[] = $row;
			}
		}
		return array(
			'changed' => $changed,
			'same'    => $same,
			'refused' => $refused,
			'rows'    => $rows,
		);
	}

	/**
	 * The `layer_image` column of some rows, read for them together, or null where the file has no such column or the
	 * import has no layer images, as a 0.9.0 container builds it (D-208).
	 *
	 * @param ImportState        $state The import.
	 * @param list<list<string>> $rows  The rows.
	 * @param list<string>       $keys  Each row's key, as the rows are matched by it.
	 * @param array<string, int> $ids   The part each key names.
	 */
	private function layers( ImportState $state, array $rows, array $keys, array $ids ): ?LayerColumn {
		$column = $state->columns[ SpecSheet::LAYER ] ?? null;
		if ( null === $this->column || null === $column ) {
			return null;
		}
		$parts = array();
		$cells = array();
		foreach ( $keys as $at => $key ) {
			if ( isset( $ids[ $key ] ) ) {
				$parts[] = $ids[ $key ];
				$cells[] = $rows[ $at ][ $column ] ?? '';
			}
		}
		return $this->column->page( $parts, $cells, array_values( $ids ) );
	}

	/**
	 * The `pack_wheels` column of some rows, read for them together, or null where the file has no such column or the
	 * import reads no packs (D-1902).
	 *
	 * @param ImportState        $state The import.
	 * @param list<list<string>> $rows  The rows.
	 * @param list<string>       $keys  Each row's key, as the rows are matched by it.
	 * @param array<string, int> $ids   The part each key names.
	 */
	private function packs( ImportState $state, array $rows, array $keys, array $ids ): ?PackColumn {
		$column = $state->columns[ PackColumn::NAME ] ?? null;
		if ( null === $this->packs || null === $column ) {
			return null;
		}
		$parts = array();
		$cells = array();
		foreach ( $keys as $at => $key ) {
			if ( isset( $ids[ $key ] ) ) {
				$parts[ $at ] = $ids[ $key ];
				$cells[ $at ] = $rows[ $at ][ $column ] ?? '';
			}
		}
		return $this->packs->page( $parts, $cells );
	}

	/**
	 * A row's outcome before its cells are read.
	 *
	 * @param int                                                                                            $at       The row, from 0.
	 * @param int                                                                                            $part     The part's ID, 0 for none.
	 * @param array{sku: string, name: string, fields: array<string, string>, table: int, size: string}|null $now      What the part holds.
	 * @param list<array{key: string, code: string, text: string}>                                           $problems What is wrong.
	 * @return array{row: int, part: int, name: string, sku: string, fields: array<string, string>, table: int, size: string, layer: int, pack?: list<int>|null, changes: list<array{key: string, from: string, to: string}>, problems: list<array{key: string, code: string, text: string}>}
	 */
	private static function outcome( int $at, int $part, ?array $now, array $problems ): array {
		return array(
			'row'      => $at + 2,
			'part'     => $part,
			'name'     => $now['name'] ?? '',
			'sku'      => $now['sku'] ?? '',
			'fields'   => $now['fields'] ?? array(),
			'table'    => $now['table'] ?? 0,
			'size'     => $now['size'] ?? '',
			'layer'    => SpecImport::KEEP_LAYER,
			'pack'     => null,
			'changes'  => array(),
			'problems' => $problems,
		);
	}
}

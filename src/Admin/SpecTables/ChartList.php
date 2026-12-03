<?php
/**
 * The makers' charts as the Spec tables list shows them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\Form\KitWords;
use CreativeBranding\SkateboardBuilder\Admin\SiteTime;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;
use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes the charts as the list shows them, by name: each one's sizes, how many parts name it, the last day a size
 * was read, and what Delete asks (D-641). Where no part is counted, as in a copy an earlier release's container built,
 * no count is said (D-710).
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, `SpecTablesScreen::charts()`, `listed()` and `losing()`.
 */
final class ChartList {

	/**
	 * The list's charts.
	 *
	 * @param array<int, array{name: string, table: SpecTable}> $tables The charts, by ID, as the store reads them.
	 * @param array<int, int>|null                              $parts  How many parts name each chart, or null uncounted.
	 * @param string                                            $page   The Spec tables page's address.
	 */
	public function __construct( private array $tables, private ?array $parts, private string $page ) {}

	/**
	 * The charts, by name.
	 *
	 * @since 1.7.0
	 *
	 * @return list<array{id: int, name: string, sizes: int, parts: int, read_on: string, read: string, url: string, delete: string, question: string, lose: string}>
	 */
	public function charts(): array {
		$charts = array();
		foreach ( $this->tables as $id => $chart ) {
			$days = array_filter( array_map( static fn( TableRow $row ): string => $row->readOn, $chart['table']->rows ), static fn( string $day ): bool => '' !== $day );
			rsort( $days );
			$charts[] = array(
				'id'       => $id,
				'name'     => $chart['name'],
				'sizes'    => count( $chart['table']->rows ),
				'parts'    => $this->parts[ $id ] ?? 0,
				'read_on'  => $days[0] ?? '',
				// The page with no script says the day as the site writes dates (the 1.6.0 audit's S6-24).
				'read'     => self::day( $days[0] ?? '' ),
				'url'      => add_query_arg( array( 'table' => $id ), $this->page ),
				'delete'   => add_query_arg(
					array(
						'table'  => $id,
						'delete' => 1,
					),
					$this->page
				),
				/* translators: %s: a truck maker's name, such as Independent. */
				'question' => sprintf( __( 'Delete the chart %s?', 'creative-skateboard-builder' ), $chart['name'] ),
				'lose'     => null === $this->parts ? '' : self::losing( $this->parts[ $id ] ?? 0 ),
			);
		}
		return $charts;
	}

	/**
	 * What the list's script draws the table with: the charts and the words (D-641).
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, mixed>
	 */
	public function described(): array {
		return array(
			'charts' => $this->charts(),
			'words'  => array(
				'maker'      => __( 'Maker', 'creative-skateboard-builder' ),
				'sizes'      => __( 'Sizes', 'creative-skateboard-builder' ),
				'parts'      => __( 'Parts using it', 'creative-skateboard-builder' ),
				// Its heading, short, so it keeps to one line; the whole name stays its name for a screen reader (D-1000).
				'partsShort' => __( 'Parts', 'creative-skateboard-builder' ),
				'readOn'     => __( 'Read on', 'creative-skateboard-builder' ),
				'edit'       => __( 'Edit', 'creative-skateboard-builder' ),
				'actions'    => KitWords::menu(),
				'delete'     => __( 'Delete', 'creative-skateboard-builder' ),
				'gone'       => __( 'A deleted chart cannot be brought back.', 'creative-skateboard-builder' ),
				'confirm'    => __( 'Delete the chart', 'creative-skateboard-builder' ),
				'keep'       => __( 'Keep it', 'creative-skateboard-builder' ),
				'empty'      => __( 'A chart gives trucks their axle width and deck range by size, so they are checked against each deck.', 'creative-skateboard-builder' ),
				'add'        => __( 'Add a chart', 'creative-skateboard-builder' ),
			),
		);
	}

	/**
	 * What deleting a chart does to the parts that name it, as a sentence.
	 *
	 * @since 1.7.0
	 *
	 * @param int $parts How many parts name it.
	 */
	public static function losing( int $parts ): string {
		if ( 0 === $parts ) {
			return __( 'No part names this chart.', 'creative-skateboard-builder' );
		}
		return sprintf(
			/* translators: %s: how many parts name a maker's chart in their Part specs. */
			_n( '%s part names this chart and will lose its figures.', '%s parts name this chart and will lose its figures.', $parts, 'creative-skateboard-builder' ),
			number_format_i18n( $parts )
		);
	}

	/**
	 * A day, kept as YYYY-MM-DD, as the site writes dates; '' for one that is not a day. Here, not on `SiteTime`, which
	 * a request that began on 1.6.0 can hold without it (D-1351).
	 *
	 * @param string $day The day.
	 */
	private static function day( string $day ): string {
		// The day at the site's midnight, so the site's zone says the same day.
		$at = DateTimeImmutable::createFromFormat( '!Y-m-d', $day, wp_timezone() );
		if ( false === $at || $at->format( 'Y-m-d' ) !== $day ) {
			return '';
		}
		return SiteTime::said( $at )[0];
	}
}

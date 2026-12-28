<?php
/**
 * The Spec tables list as the admin kit's table.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\Form\Table;
use CreativeBranding\SkateboardBuilder\Admin\Form\TableExtras;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes the makers' charts for the admin kit's table (docs/ADMIN-KIT.md), as every other list in the admin is
 * drawn: each maker's name opens its chart, its sizes and the parts that name it are counted, and its Delete asks
 * first, saying what its parts lose, then posts the page's own delete form (the 1.6.0 audit's S6-1, D-1826). An empty
 * list says what a chart is for and offers to add one.
 *
 * Read from the rows the template is given, which a request that began on 1.6.0 gives without the day said as the
 * site writes it (D-1611): that request shows the day as it is kept.
 *
 * @since 1.7.0
 */
final class ChartTable {

	/** The table's id, and its kept view's screen. */
	public const string ID = 'cbuild-charts';

	/** The id of the page's form each Delete posts. */
	public const string DELETE_FORM = 'cbuild-chart-delete';

	/**
	 * The charts as the kit's table.
	 *
	 * @since 1.7.0
	 * @api Called by name from `templates/admin/spec-tables.php`, which the dead-code detector does not read (D-1196).
	 *
	 * @param list<array<string, mixed>> $charts The charts, by name, as ChartList::charts() gives them.
	 */
	public static function of( array $charts ): TableExtras {
		$rows  = array();
		$asked = array();
		$days  = array();
		foreach ( $charts as $chart ) {
			$id     = self::text( $chart['id'] ?? '' );
			$rows[] = array(
				'id'    => $id,
				'maker' => self::text( $chart['name'] ?? '' ),
				'url'   => self::text( $chart['url'] ?? '' ),
				'sizes' => self::text( $chart['sizes'] ?? 0 ),
				'parts' => self::text( $chart['parts'] ?? 0 ),
				'read'  => self::text( $chart['read'] ?? $chart['read_on'] ?? '' ),
			);
			// Read on sorts by the day as kept, not by its words (D-1826).
			$days[ $id ]  = self::text( $chart['read_on'] ?? '' );
			$asked[ $id ] = array(
				'question' => self::text( $chart['question'] ?? '' ),
				'said'     => self::text( $chart['lose'] ?? '' ),
			);
		}
		$table = Table::of(
			self::ID,
			__( 'Charts', 'creative-skateboard-builder' ),
			array(
				'maker' => __( 'Maker', 'creative-skateboard-builder' ),
				'sizes' => __( 'Sizes', 'creative-skateboard-builder' ),
				'parts' => __( 'Parts using it', 'creative-skateboard-builder' ),
				'read'  => __( 'Read on', 'creative-skateboard-builder' ),
			)
		)
			->linked( 'maker', 'url' )
			->numbered( 'sizes' )
			->numbered( 'parts' )
			->searched( array( 'maker' ), __( 'Search by maker', 'creative-skateboard-builder' ) )
			->titled( 'maker' )
			->narrow( 'maker', '', array( 'parts' ) )
			// Each row's Edit named by its maker for a screen reader, as the check's Fix is by its part (D-792; ROT-A-201).
			->opens(
				'maker',
				__( 'Edit', 'creative-skateboard-builder' ),
				/* translators: %s: a chart's maker, such as Independent. Read by a screen reader as a button's name. */
				__( 'Edit %s', 'creative-skateboard-builder' )
			)
			->kept( self::ID )
			->empty( __( 'A chart gives trucks their axle width and deck range by size, so they are checked against each deck.', 'creative-skateboard-builder' ) )
			->listed( $rows );
		return TableExtras::of( $table )
			// Its heading, short, so it keeps to one line; the whole name stays its name for a screen reader (D-1000).
			->headed( 'parts', __( 'Parts', 'creative-skateboard-builder' ) )
			->sortedBy( 'read', $days )
			->asks(
				self::DELETE_FORM,
				'cbuild_table',
				$asked,
				array(
					'label'   => __( 'Delete', 'creative-skateboard-builder' ),
					'gone'    => __( 'A deleted chart cannot be brought back.', 'creative-skateboard-builder' ),
					'confirm' => __( 'Delete the chart', 'creative-skateboard-builder' ),
					'keep'    => __( 'Keep it', 'creative-skateboard-builder' ),
				)
			)
			->offers( __( 'Add a chart', 'creative-skateboard-builder' ), '#cbuild-add' );
	}

	/**
	 * A row's value as words.
	 *
	 * @param mixed $value The value.
	 */
	private static function text( mixed $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}
}

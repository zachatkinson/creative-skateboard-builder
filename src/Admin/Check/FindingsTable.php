<?php
/**
 * The Catalogue check's table of every finding.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Form\Table;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every finding as the admin kit's one table (D-633): the part and the field that fixes it, its kit and slot, its
 * kind and what to do. It opens on the things to fix, filters by kind, kit and slot, searches the part's name and SKU,
 * and keeps each user's view. Parts kept out on purpose can be picked and offered again.
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, `CheckScreen::table()` and `CheckScreen::kinds()`.
 */
final class FindingsTable {

	/**
	 * The kinds of finding the table filters by (D-633), and the kinds it opens on: the things to fix, which the notice
	 * counts as Site Health does (D-532).
	 */
	public const string KIND_OUT      = 'out';
	public const string KIND_DISAGREE = 'disagree';
	public const string KIND_LAYER    = 'layer';
	public const string KIND_SHARED   = 'shared';
	public const string KIND_KEPT     = 'kept';
	public const string KIND_SCENE    = 'scene';

	/**
	 * A rule went without a spec and assumed the usual: the part is offered, so the kind says so, not that it is kept
	 * out. Still a thing to fix, as the notice counts it (#242, D-485, D-2008).
	 */
	private const string KIND_ASSUMED = 'assumed';

	/**
	 * The id of the button that offers the parts picked in the builder again, which the kit's action presses (D-633).
	 */
	public const string OFFER = 'cbuild-offer';

	/**
	 * A mixed pack whose faces fall back (D-1903), or from 1.9.0 a wheel whose photo gives no face (D-2197).
	 */
	private const string KIND_PACK = 'pack';

	/**
	 * The kind of every finding in a list but the things to fix.
	 */
	private const array LIST_KINDS = array(
		Findings::LAYERS => self::KIND_LAYER,
		Findings::SCENES => self::KIND_SCENE,
		Findings::LOOKS  => self::KIND_SHARED,
		Findings::OUT    => self::KIND_KEPT,
		PackList::NAME   => self::KIND_PACK,
	);

	/**
	 * The kind of a thing to fix that keeps no part out, by its code: every other keeps one out.
	 */
	private const array FIX_KINDS = array(
		CatalogueCheck::DISAGREE => self::KIND_DISAGREE,
		CatalogueCheck::ASSUMED  => self::KIND_ASSUMED,
	);

	/**
	 * The kinds of finding, as the table names them.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, string>
	 */
	public static function kinds(): array {
		return array(
			self::KIND_OUT      => __( 'Keeps a part out', 'creative-skateboard-builder' ),
			self::KIND_DISAGREE => __( 'Sources disagree', 'creative-skateboard-builder' ),
			self::KIND_ASSUMED  => __( 'Offered with a usual value assumed', 'creative-skateboard-builder' ),
			self::KIND_LAYER    => __( 'No layer image', 'creative-skateboard-builder' ),
			self::KIND_SCENE    => __( 'Sizes the 3D view assumes', 'creative-skateboard-builder' ),
			self::KIND_SHARED   => __( 'Shares a card', 'creative-skateboard-builder' ),
			self::KIND_KEPT     => __( 'Kept out on purpose', 'creative-skateboard-builder' ),
			self::KIND_PACK     => __( 'Plain wheel faces in 3D', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The table of these findings.
	 *
	 * @since 1.7.0
	 *
	 * @param Findings    $sorted The findings, in their lists.
	 * @param FindingRows $rows   The findings' rows.
	 */
	public static function of( Findings $sorted, FindingRows $rows ): Table {
		$found  = $sorted->all();
		$kinds  = self::kindsOf( $sorted );
		$listed = $rows->of( $found );
		$named  = array();
		$slots  = array();
		$table  = array();
		foreach ( $found as $at => $finding ) {
			$row  = $listed[ $at ];
			$slot = $rows->slot( $finding );
			if ( '' !== $slot ) {
				$slots[ $slot ] = $slot;
			}
			if ( '' !== $row['kit'] ) {
				$named[ $row['kit'] ] = $row['kit'];
			}
			$kind = $kinds[ $at ];
			// A part kept out is its own row's id, so the rows picked post the parts; every other row's id is its place.
			$table[] = array(
				'id'   => self::KIND_KEPT === $kind ? (string) $finding->part : 'f' . $at,
				'part' => $row['name'],
				'sku'  => $row['sku'],
				'link' => $row['link'],
				'kit'  => $row['kit'],
				'slot' => $slot,
				'kind' => $kind,
				'says' => $row['says'],
			);
		}
		ksort( $named );
		ksort( $slots );
		$drawn = self::picking( self::drawn()->filtered( 'kit', $named )->filtered( 'slot', $slots ) )->listed( $table );
		return $drawn;
	}

	/**
	 * The table's columns and how they are drawn, searched and filtered by kind.
	 */
	private static function drawn(): Table {
		return Table::of(
			'cbuild-findings',
			__( 'What it found', 'creative-skateboard-builder' ),
			array(
				'part' => __( 'Part', 'creative-skateboard-builder' ),
				'sku'  => __( 'SKU', 'creative-skateboard-builder' ),
				'kit'  => __( 'Kit', 'creative-skateboard-builder' ),
				'slot' => __( 'Slot', 'creative-skateboard-builder' ),
				'kind' => __( 'Kind', 'creative-skateboard-builder' ),
				'says' => __( 'What to fix', 'creative-skateboard-builder' ),
			)
		)
			->linked( 'part', 'link' )
			->opens(
				'part',
				__( 'Fix', 'creative-skateboard-builder' ),
				/* translators: %s: what a finding is about, such as a part's name. Read by a screen reader as a button's name. */
				__( 'Fix %s', 'creative-skateboard-builder' )
			)
			// The part's name as the title at every width, its SKU under it in grey, as core's tables have it; what to
			// fix wraps between 16 and 24 rem, so the name keeps the room (D-1000).
			->titled( 'part', 'sku' )
			->sized( 'says', '16rem', '24rem' )
			// A phone shows the part, what to fix under it, and the kind (D-792).
			->narrow( 'part', 'says', array( 'kind' ) )
			->searched( array( 'part', 'sku' ), __( 'Search by name or SKU', 'creative-skateboard-builder' ) )
			// The assumed kind is 1.8.0's (#242): a view kept from 1.7.0 shows it too (#258, D-2172).
			->filtered( 'kind', self::kinds(), array( self::KIND_OUT, self::KIND_DISAGREE, self::KIND_ASSUMED ), array( self::KIND_ASSUMED ) );
	}

	/**
	 * The table with the parts kept out on purpose picked and offered again, its view kept, in pages.
	 *
	 * @param Table $table The table.
	 */
	private static function picking( Table $table ): Table {
		return $table->picked(
			'cbuild_parts[]',
			self::OFFER,
			'kind',
			array( self::KIND_KEPT ),
			array(
				'label'   => __( 'Offer in the builder again', 'creative-skateboard-builder' ),
				'lead'    => __( 'Not offered in the builder is unticked on the parts picked, or on their product, and each kit whose slots take them offers them again.', 'creative-skateboard-builder' ),
				/* translators: %s: how many parts are picked. */
				'count'   => __( 'Parts picked: %s', 'creative-skateboard-builder' ),
				'confirm' => __( 'Offer them again', 'creative-skateboard-builder' ),
				'cancel'  => __( 'Cancel', 'creative-skateboard-builder' ),
			)
		)
			->kept( Options::PREFERENCES_SCOPE . '/check' )
			->paged( 50 )
			->empty( __( 'No finding matches. Change the filters to see the others.', 'creative-skateboard-builder' ) );
	}

	/**
	 * Each finding's kind, in `Findings::all()`'s order, by the list it is in: a thing to fix keeps a part out, is two
	 * sources that disagree, or is a rule that assumed the usual for an offered part (#242).
	 *
	 * @param Findings $sorted The findings, in their lists.
	 * @return list<string>
	 */
	private static function kindsOf( Findings $sorted ): array {
		$kinds = array();
		foreach ( $sorted->lists() as $list => $findings ) {
			foreach ( $findings as $finding ) {
				$kinds[] = self::LIST_KINDS[ $list ] ?? ( self::FIX_KINDS[ $finding->code ] ?? self::KIND_OUT );
			}
		}
		return $kinds;
	}
}

<?php
/**
 * The shelf's tools in a step's form, as many as its offered looks call for (S14-1, D-1144).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfSort;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\NameWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The shelf's tools in a step's form, as many as its offered looks call for.
 *
 * The deck's width question, search with its hint, the chips, Sort and the sold-out fold, each a field of the step's
 * GET form.
 *
 * @since 1.7.0
 */
final class ShelfView {

	/**
	 * The most looks a step offers with its cards alone; from 13 it gets Sort and the chips (spec: Tools that grow).
	 */
	public const int CARDS_ALONE = 12;

	/**
	 * The most looks a step offers with no search; from 41 it gets one.
	 */
	public const int SEARCHED = 40;

	/**
	 * The step's shelf tools (SPEC-CONFIGURATOR, Finding a part): the deck's width question, then search, the chips
	 * and Sort as the step's offered looks grow, and the sold-out fold. Each is a field of the step's GET form.
	 *
	 * @param array<string, mixed>       $shelf  The answer's shelf, or nothing where there is none.
	 * @param string                     $slot   The step's slot.
	 * @param list<array<string, mixed>> $folded The sold-out looks' cards.
	 * @param int                        $kit    The kit product's ID, for the width guide's filter.
	 * @param SizeGuide|null             $sizes  The kit's width guide (1.2.0); none where there is no step.
	 * @param string                     $label  From 1.11.0, the step's label as the kit names it, for the search box's
	 *                                           name; empty where there is no step.
	 * @param string                     $asked  From 1.13.0, the width the link asks, `all` for All widths (#381).
	 * @param string                     $every  From 1.13.0, the address of every width's decks at the search.
	 * @param bool                       $helped From 1.13.0, whether the width guide opens: a first board or a gift (#380).
	 * @param HelpAsked|null             $help   From 1.13.0, what the request asks of "Help me pick a width" (#381).
	 * @return array<string, mixed>
	 */
	public static function shelf( array $shelf, string $slot, array $folded, int $kit, ?SizeGuide $sizes = null, string $label = '', string $asked = '', string $every = '', bool $helped = false, ?HelpAsked $help = null ): array {
		$offered            = Cast::int( $shelf['offered'] ?? null );
		$groups             = ChipsView::chips( $shelf, $slot );
		$searched           = $offered > self::SEARCHED;
		[ $width, $asking ] = WidthQuestion::question( $shelf, $kit, $sizes, $asked, $searched ? $every : '', $helped, $help );
		$tools              = $offered > self::CARDS_ALONE;
		return array(
			'width'   => $width,
			'search'  => array(
				// A search and the chips narrow a list, and the width's stage has none: they wait for the cards (#381, D-3801).
				'shown'  => $searched && ! $asking,
				'label'  => self::searchLabel( $label ),
				'hint'   => self::hint( $slot, $groups ),
				'name'   => LinkKeys::field( LinkKeys::QUERY ),
				'value'  => Cast::str( $shelf['query'] ?? null ),
				'button' => __( 'Search', 'creative-skateboard-builder' ),
			),
			'chips'   => array(
				'shown'  => $tools && array() !== $groups && ! $asking,
				'groups' => $groups,
				// Named apart from Sort's, which the same form holds (the 1.6.0 audit's S11-13).
				'apply'  => __( 'Apply filters', 'creative-skateboard-builder' ),
				// A phone folds the chips behind this button (spec: Phone); it says how many narrow the cards.
				'toggle' => ChipsView::toggle( $groups ),
			),
			// Nothing listed, nothing to sort: a search or chips that find nothing say so, with no Sort under it (#124).
			// Beside the chips, out of the step's fieldset, so hidden as well while the deck step asks its width (#122).
			'sort'    => self::sort( Cast::str( $shelf['sort'] ?? null ), $tools && ! $asking && Cast::int( $shelf['matching'] ?? null ) > 0 ),
			'soldOut' => array(
				'shown'   => array() !== $folded,
				/* translators: %s: how many sold-out looks the fold holds. */
				'summary' => sprintf( _n( 'Show %s sold out', 'Show %s sold out', count( $folded ), 'creative-skateboard-builder' ), PlainNumber::of( count( $folded ) ) ),
				'options' => $folded,
			),
		);
	}

	/**
	 * The search box's hint, in the step's own words: its first brand as the example, where it has brands (spec:
	 * Search, "Brand or graphic, like Rascals").
	 *
	 * @param string                     $slot   The step's slot.
	 * @param list<array<string, mixed>> $groups The step's chip groups, as the view has them.
	 */
	private static function hint( string $slot, array $groups ): string {
		$example = '';
		foreach ( $groups as $group ) {
			if ( Shelf::BRAND === ( $group['key'] ?? null ) ) {
				$example = Cast::str( Cast::map( Cast::items( $group['inputs'] ?? null )[0] ?? null )['text'] ?? null );
			}
		}
		if ( '' === $example ) {
			return SlotKey::DECK === $slot ? __( 'Brand or graphic', 'creative-skateboard-builder' ) : __( 'Brand or name', 'creative-skateboard-builder' );
		}
		return SlotKey::DECK === $slot
			? sprintf( /* translators: %s: a brand the step sells, such as Rascals. */ __( 'Brand or graphic, like %s', 'creative-skateboard-builder' ), $example )
			: sprintf( /* translators: %s: a brand the step sells, such as Bones. */ __( 'Brand or name, like %s', 'creative-skateboard-builder' ), $example );
	}

	/**
	 * Sort, a select of the step's GET form, its orders those the shelf reads (`ShelfSort`), the first by default.
	 *
	 * @param string $sort  The order the shelf is in, or empty.
	 * @param bool   $shown Whether Sort shows.
	 * @return array{shown: bool, label: string, apply: string, name: string, options: list<array{value: string, text: string, selected: bool}>}
	 */
	private static function sort( string $sort, bool $shown ): array {
		return array(
			'shown'   => $shown,
			'label'   => __( 'Sort', 'creative-skateboard-builder' ),
			'apply'   => __( 'Apply sort', 'creative-skateboard-builder' ),
			'name'    => LinkKeys::field( LinkKeys::SORT ),
			'options' => array_map(
				static fn( ShelfSort $order ): array => array(
					'value'    => $order->value,
					'text'     => match ( $order ) {
						ShelfSort::Recommended => __( 'Recommended', 'creative-skateboard-builder' ),
						ShelfSort::PriceUp     => __( 'Price low to high', 'creative-skateboard-builder' ),
						ShelfSort::PriceDown   => __( 'Price high to low', 'creative-skateboard-builder' ),
						ShelfSort::Newest      => __( 'Newest', 'creative-skateboard-builder' ),
					},
					'selected' => $order->value === $sort || ( '' === $sort && ShelfSort::Recommended === $order ),
				),
				ShelfSort::cases()
			),
		);
	}

	/**
	 * What a step's search box is called: by the step's label as the kit names it, as its legend, Next and Back and the
	 * review's Change are, so a step the shop calls Boards searches boards (the 1.11.0 audit's ALL-D-12, D-3406).
	 *
	 * @param string $label The step's label, or empty where there is no step.
	 */
	private static function searchLabel( string $label ): string {
		if ( '' === $label ) {
			return __( 'Search parts', 'creative-skateboard-builder' );
		}
		/* translators: %s: a step's label inside a sentence, such as deck or grip tape. */
		return sprintf( __( 'Search %s', 'creative-skateboard-builder' ), NameWords::inSentence( $label ) );
	}
}

<?php
/**
 * A step's shelf: its filters and chips, Sort, its pages and More, and the form that keeps them with no script (S14-1,
 * D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Front\WidthGuide;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A step's shelf: its filters and chips, Sort, its pages and More, and the form that keeps them with no script (S14-1,
 * D-1142).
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
	 * A step's filters (spec: A step, "Long lists get filters (brand, size) above them"): a button in the step's form
	 * for each brand and each size its parts have, with how many, and one to clear each. The deck's sizes come first:
	 * a shopper with no deck in mind starts with a width.
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 * @param string               $slot   The step's slot.
	 * @return array{shown: bool, open: bool, heading: string, groups: list<array<string, mixed>>}
	 */
	public static function filters( array $answer, string $slot ): array {
		$filters = Cast::map( $answer['filters'] ?? null );
		$brand   = array(
			'key'    => 'brand',
			'legend' => __( 'Brand', 'creative-skateboard-builder' ),
			'name'   => BuildLink::PARAM . '[_brand]',
			'any'    => __( 'Any brand', 'creative-skateboard-builder' ),
			'values' => Cast::items( $filters['brands'] ?? null ),
		);
		$size    = array(
			'key'    => 'size',
			'legend' => StateAnswer::sizeName( $slot ),
			'name'   => BuildLink::PARAM . '[_size]',
			'any'    => match ( $slot ) {
				SlotKey::DECK => __( 'Any width', 'creative-skateboard-builder' ),
				default       => __( 'Any size', 'creative-skateboard-builder' ),
			},
			'values' => Cast::items( $filters['sizes'] ?? null ),
		);
		$groups = array();
		$open   = false;
		foreach ( SlotKey::DECK === $slot ? array( $size, $brand ) : array( $brand, $size ) as $group ) {
			if ( array() === $group['values'] ) {
				continue;
			}
			$options  = array();
			$selected = false;
			foreach ( $group['values'] as $value ) {
				$value     = Cast::map( $value );
				$pressed   = Cast::bool( $value['selected'] ?? null );
				$selected  = $selected || $pressed;
				$options[] = array(
					'value'   => Cast::str( $value['value'] ?? null ),
					/* translators: 1: a brand or a size, such as Independent or 8.25 in. 2: how many parts have it. */
					'text'    => sprintf( __( '%1$s (%2$s)', 'creative-skateboard-builder' ), Cast::str( $value['label'] ?? null ), number_format_i18n( Cast::int( $value['count'] ?? null ) ) ),
					'pressed' => $pressed ? 'true' : 'false',
				);
			}
			$open     = $open || $selected;
			$groups[] = array(
				'key'     => $group['key'],
				'legend'  => $group['legend'],
				'name'    => $group['name'],
				'options' => $options,
				'clear'   => array(
					'shown' => $selected,
					'text'  => $group['any'],
				),
			);
		}
		return array(
			'shown'   => array() !== $groups,
			// A drawer on phones (spec: A step), closed until a filter is pressed, so the shopper sees which; wider,
			// the styles show its content whether it is open or not (audit 21).
			'open'    => $open,
			'heading' => __( 'Filter the parts', 'creative-skateboard-builder' ),
			'groups'  => $groups,
		);
	}

	/**
	 * Show more (spec: Performance, "A slot shows 24 options at a time, with Show more"): a button in the step's form
	 * that asks for the next 24, and how many are shown of how many match.
	 *
	 * @param array<string, mixed> $answer The state's answer.
	 * @param int                  $listed How many options the step lists.
	 * @return array{shown: bool, name: string, value: string, text: string, count: string, added: string}
	 */
	public static function more( array $answer, int $listed ): array {
		$matching = Cast::int( $answer['matching'] ?? null );
		$more     = $answer['more'] ?? null;
		// The answer asks for the next page whole; the button says, and asks for, only what is left.
		$more = null === $more ? null : min( Cast::int( $more ), $matching );
		return array(
			'shown' => null !== $more,
			'name'  => BuildLink::PARAM . '[_shown]',
			'value' => null === $more ? '' : (string) $more,
			/* translators: %s: how many more the button lists: parts, or looks on the shelf. */
			'text'  => null === $more ? '' : sprintf( __( 'Show %s more', 'creative-skateboard-builder' ), number_format_i18n( $more - $listed ) ),
			// None of none is not said: the step says why it lists nothing (#124).
			/* translators: 1: how many parts are listed. 2: how many match. */
			'count' => 0 === $matching ? '' : sprintf( _n( '%1$s of %2$s part shown', '%1$s of %2$s parts shown', $matching, 'creative-skateboard-builder' ), number_format_i18n( $listed ), number_format_i18n( $matching ) ),
			'added' => '',
		);
	}

	/**
	 * Show 30 more from the shelf (D-244): a button that asks the link to list 30 more, and how many are shown of
	 * how many in stock match. After a Show more, what it added, for the status region (spec: Accessibility).
	 *
	 * @param array<string, mixed> $shelf  The answer's shelf.
	 * @param int                  $listed How many looks the step lists.
	 * @param BuildLink            $link   The address of what is shown.
	 * @return array{shown: bool, name: string, value: string, text: string, count: string, added: string}
	 */
	public static function page( array $shelf, int $listed, BuildLink $link ): array {
		$matching = Cast::int( $shelf['matching'] ?? null );
		$more     = null === ( $shelf['more'] ?? null ) ? null : Cast::int( $shelf['more'] );
		$shown    = max( Shelf::SHOWN, $link->shown );
		// What the last Show more added: those listed past the page before it.
		$added = $listed - min( $shown - Shelf::SHOWN, $matching );
		return array(
			'shown' => null !== $more,
			'name'  => BuildLink::PARAM . '[_shown]',
			'value' => null === $more ? '' : (string) ( $shown + Shelf::SHOWN ),
			/* translators: %s: how many more the button lists: parts, or looks on the shelf. */
			'text'  => null === $more ? '' : sprintf( __( 'Show %s more', 'creative-skateboard-builder' ), number_format_i18n( min( Shelf::SHOWN, $matching - $listed ) ) ),
			// "Showing 0 of 0" is not said: the step says why it lists nothing (#124).
			/* translators: 1: how many looks are listed. 2: how many match. */
			'count' => 0 === $matching ? '' : sprintf( _n( 'Showing %1$s of %2$s', 'Showing %1$s of %2$s', $matching, 'creative-skateboard-builder' ), number_format_i18n( $listed ), number_format_i18n( $matching ) ),
			/* translators: 1: how many Show more added. 2: how many are listed. 3: how many match. No noun: decks, wheels and so on (#84). */
			'added' => $shown > Shelf::SHOWN && $added > 0 ? sprintf( _n( '%1$s more shown, %2$s of %3$s.', '%1$s more shown, %2$s of %3$s.', $added, 'creative-skateboard-builder' ), number_format_i18n( $added ), number_format_i18n( $listed ), number_format_i18n( $matching ) ) : '',
		);
	}

	/**
	 * The search box's hint, in the step's own words: its first brand as the example, where it has brands (spec:
	 * Search, "Brand or graphic, like Rascals").
	 *
	 * @param string                     $slot   The step's slot.
	 * @param list<array<string, mixed>> $groups The step's chip groups, as the view has them.
	 */
	public static function hint( string $slot, array $groups ): string {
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
			/* translators: %s: a brand the step sells, such as Rascals. */
			? sprintf( __( 'Brand or graphic, like %s', 'creative-skateboard-builder' ), $example )
			/* translators: %s: a brand the step sells, such as Bones. */
			: sprintf( __( 'Brand or name, like %s', 'creative-skateboard-builder' ), $example );
	}

	/**
	 * The step's shelf tools (SPEC-CONFIGURATOR, Finding a part): the deck's width question, then search, the chips
	 * and Sort as the step's offered looks grow, and the sold-out fold. Each is a field of the step's GET form.
	 *
	 * @param array<string, mixed>       $shelf  The answer's shelf, or nothing where there is none.
	 * @param string                     $slot   The step's slot.
	 * @param list<array<string, mixed>> $folded The sold-out looks' cards.
	 * @param int                        $kit    The kit product's ID, for the width guide's filter.
	 * @param SizeGuide|null             $sizes  The kit's width guide (1.2.0); none where there is no step.
	 * @return array<string, mixed>
	 */
	public static function shelf( array $shelf, string $slot, array $folded, int $kit, ?SizeGuide $sizes = null ): array {
		$offered = Cast::int( $shelf['offered'] ?? null );
		$widths  = array();
		$none    = array();
		$asking  = true;
		$chosen  = '';
		foreach ( Cast::items( $shelf['widths'] ?? null ) as $width ) {
			$width    = Cast::map( $width );
			$stock    = Cast::int( $width['in_stock'] ?? null );
			$pressed  = Cast::bool( $width['selected'] ?? null );
			$asking   = $asking && ! $pressed;
			$chosen   = $pressed ? Cast::str( $width['text'] ?? null ) : $chosen;
			$widths[] = array(
				'value'   => Cast::str( $width['value'] ?? null ),
				'text'    => Cast::str( $width['text'] ?? null ),
				'count'   => number_format_i18n( $stock ),
				// The button's name, as words: "8.25″, 12 in stock" (the auditor's M10 review, 13).
				/* translators: 1: a deck width, such as 8.25″. 2: how many decks of that width are in stock. */
				'said'    => sprintf( _n( '%1$s, %2$s in stock', '%1$s, %2$s in stock', $stock, 'creative-skateboard-builder' ), Cast::str( $width['text'] ?? null ), number_format_i18n( $stock ) ),
				'pressed' => $pressed ? 'true' : 'false',
				'dimmed'  => 0 === $stock,
			);
			if ( 0 === $stock ) {
				$none[] = Cast::str( $width['text'] ?? null );
			}
		}
		$groups = array();
		foreach ( Cast::items( $shelf['chips'] ?? null ) as $group ) {
			$group  = Cast::map( $group );
			$name   = Cast::str( $group['name'] ?? null );
			$inputs = array();
			foreach ( Cast::items( $group['chips'] ?? null ) as $at => $chip ) {
				$chip     = Cast::map( $chip );
				$count    = Cast::int( $chip['count'] ?? null );
				$inputs[] = array(
					/* translators: 1: a chip, such as a brand. 2: how many it leaves: decks, wheels and so on (#84). */
					'said'    => sprintf( _x( '%1$s, %2$s', 'a chip and how many it lists', 'creative-skateboard-builder' ), Cast::str( $chip['label'] ?? null ), number_format_i18n( $count ) ),
					'id'      => 'cbuild-chip-' . $slot . '-' . $name . '-' . $at,
					'name'    => BuildLink::PARAM . '[_chips][' . $name . '][]',
					'value'   => Cast::str( $chip['value'] ?? null ),
					'text'    => Cast::str( $chip['label'] ?? null ),
					'count'   => number_format_i18n( Cast::int( $chip['count'] ?? null ) ),
					'checked' => Cast::bool( $chip['selected'] ?? null ),
				);
			}
			$groups[] = array(
				'key'    => $name,
				'legend' => Cast::str( $group['label'] ?? null ),
				'inputs' => $inputs,
				'more'   => self::rest( $slot, $name, count( $inputs ) ),
			);
		}
		$sort  = Cast::str( $shelf['sort'] ?? null );
		$sorts = array(
			'recommended' => __( 'Recommended', 'creative-skateboard-builder' ),
			'price-asc'   => __( 'Price low to high', 'creative-skateboard-builder' ),
			'price-desc'  => __( 'Price high to low', 'creative-skateboard-builder' ),
			'newest'      => __( 'Newest', 'creative-skateboard-builder' ),
		);
		// Asking only where there is a question: a step with no widths lists its cards.
		$asking = $asking && array() !== $widths;
		$tools  = $offered > self::CARDS_ALONE;
		// "Not sure of your width?" under the question, asked only where there is a question (spec: The deck's width).
		// From 1.2.0 as the kit sets it (#114): its own rows, or none where it hides the guide.
		$guide = array() === $widths ? array() : WidthGuide::rows( $kit, $sizes );
		$shown = array() !== $guide;
		// The plugin's rows are US sizes; a shop's own say which sizes they are in their own words.
		$shoe = null === $sizes?->rows ? __( 'Shoe size (US)', 'creative-skateboard-builder' ) : __( 'Shoe size', 'creative-skateboard-builder' );
		return array(
			'width'   => array(
				'shown'   => array() !== $widths,
				'asking'  => $asking,
				'legend'  => $asking ? __( 'What width do you ride?', 'creative-skateboard-builder' ) : __( 'Width', 'creative-skateboard-builder' ),
				// Once chosen, the width is the step's first line, with Change, which opens the widths again (spec: The
				// deck's width first; the spec reviewer's M10 minor M1).
				'chosen'  => $chosen,
				'change'  => __( 'Change', 'creative-skateboard-builder' ),
				'name'    => BuildLink::PARAM . '[_width]',
				'options' => $widths,
				'hasNone' => array() !== $none,
				/* translators: %s: widths, such as 7.75″, 8.125″ or 9″. */
				'none'    => array() === $none ? '' : sprintf( __( 'Nothing in %s is in stock right now.', 'creative-skateboard-builder' ), Words::either( $none ) ),
				// A guide with no rows is gone from the view, words and all, so the page draws an empty, hidden box and
				// the state route's answer carries nothing of it (#114).
				'guide'   => array(
					'shown'   => $shown,
					'summary' => $shown ? __( 'Not sure of your width?', 'creative-skateboard-builder' ) : '',
					'caption' => $shown ? __( 'Deck width by shoe size', 'creative-skateboard-builder' ) : '',
					'shoe'    => $shown ? $shoe : '',
					'width'   => $shown ? __( 'Deck width', 'creative-skateboard-builder' ) : '',
					'rows'    => $guide,
				),
			),
			'search'  => array(
				'shown'  => $offered > self::SEARCHED,
				'label'  => StepWords::searchLabel( $slot ),
				'hint'   => self::hint( $slot, $groups ),
				'name'   => BuildLink::PARAM . '[_q]',
				'value'  => Cast::str( $shelf['query'] ?? null ),
				'button' => __( 'Search', 'creative-skateboard-builder' ),
			),
			'chips'   => array(
				'shown'  => $tools && array() !== $groups,
				'groups' => $groups,
				'apply'  => __( 'Apply', 'creative-skateboard-builder' ),
				// A phone folds the chips behind this button (spec: Phone); it says how many narrow the cards.
				'toggle' => self::toggle( $groups ),
			),
			// Nothing listed, nothing to sort: a search or chips that find nothing say so, with no Sort under it (#124).
			// Beside the chips, out of the step's fieldset, so hidden as well while the deck step asks its width (#122).
			'sort'    => array(
				'shown'   => $tools && ! $asking && Cast::int( $shelf['matching'] ?? null ) > 0,
				'label'   => __( 'Sort', 'creative-skateboard-builder' ),
				'name'    => BuildLink::PARAM . '[_sort]',
				'options' => array_map(
					static fn( string $value, string $text ): array => array(
						'value'    => $value,
						'text'     => $text,
						'selected' => $value === $sort || ( '' === $sort && 'recommended' === $value ),
					),
					array_keys( $sorts ),
					$sorts
				),
			),
			'soldOut' => array(
				'shown'   => array() !== $folded,
				/* translators: %s: how many sold-out looks the fold holds. */
				'summary' => sprintf( _n( 'Show %s sold out', 'Show %s sold out', count( $folded ), 'creative-skateboard-builder' ), number_format_i18n( count( $folded ) ) ),
				'options' => $folded,
			),
		);
	}

	/**
	 * The width the deck step's shelf lists, as the `width` argument names it, or empty: the one asked, or the one
	 * of the deck the build holds. Its `text` field is the width as its button says it (F36).
	 *
	 * @param array<string, mixed> $shelf The answer's shelf.
	 * @param string               $field `value`, as the argument names it, or `text`, as its button says it.
	 */
	public static function shown( array $shelf, string $field = 'value' ): string {
		foreach ( Cast::items( $shelf['widths'] ?? null ) as $width ) {
			$width = Cast::map( $width );
			if ( Cast::bool( $width['selected'] ?? null ) ) {
				return Cast::str( $width[ $field ] ?? null );
			}
		}
		return '';
	}

	/**
	 * The brand chips' "N more" (#98): on a desktop they sit in one row, and the button opens the rest in place. How
	 * many fit is the browser's to measure, so the button's words come for every count it may leave out, each through
	 * `_n()`, and the store picks the one it needs. Other groups wrap as they did.
	 *
	 * @param string $slot  The step's slot.
	 * @param string $name  The group's facet.
	 * @param int    $count How many chips the group has.
	 * @return array{shown: bool, id: string, texts: list<string>, fewer: string}
	 */
	public static function rest( string $slot, string $name, int $count ): array {
		$shown = Shelf::BRAND === $name;
		$texts = array();
		for ( $left = 1; $shown && $left <= $count; $left++ ) {
			/* translators: %s: how many more brands there are to filter by, such as 7. The button shows their chips. */
			$texts[] = sprintf( _n( '%s more brand', '%s more brands', $left, 'creative-skateboard-builder' ), number_format_i18n( $left ) );
		}
		return array(
			'shown' => $shown,
			'id'    => 'cbuild-chips-' . $slot . '-' . $name,
			'texts' => $texts,
			'fewer' => __( 'Show fewer', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The Filters button's words: "Filters", and how many chips are chosen where any are.
	 *
	 * @param list<array<string, mixed>> $groups The chip groups, as the view gives them.
	 */
	public static function toggle( array $groups ): string {
		$chosen = 0;
		foreach ( $groups as $group ) {
			foreach ( Cast::items( $group['inputs'] ?? null ) as $chip ) {
				$chosen += true === ( Cast::map( $chip )['checked'] ?? null ) ? 1 : 0;
			}
		}
		if ( 0 === $chosen ) {
			return __( 'Filters', 'creative-skateboard-builder' );
		}
		/* translators: %s: how many filter choices are chosen, such as 2. */
		return sprintf( _n( 'Filters, %s chosen', 'Filters, %s chosen', $chosen, 'creative-skateboard-builder' ), number_format_i18n( $chosen ) );
	}

	/**
	 * The step's part of the document on the review, where there is no step: every field there, and nothing shown.
	 *
	 * @param int $kit The kit product's ID.
	 * @return array<string, mixed>
	 */
	public static function none( int $kit ): array {
		$options = array();
		return array(
			'slot'      => '',
			'legend'    => '',
			'help'      => '',
			'hasHelp'   => false,
			'lead'      => '',
			'hasLead'   => false,
			'name'      => '',
			'before'    => array(),
			'after'     => array(),
			'tail'      => array(),
			'options'   => $options,
			'hidden'    => FormFields::hidden( array(), array() ),
			'filters'   => self::filters( array(), '' ),
			'more'      => self::more( array(), count( $options ) ),
			'shelf'     => self::shelf( array(), '', array(), $kit ),
			'empty'     => false,
			'emptyText' => '',
			'found'     => StepWords::found( array(), '', array() ),
			'leave'     => array(
				'shown'   => false,
				'id'      => '',
				'label'   => '',
				'checked' => false,
				'delta'   => '',
			),
			'back'      => array(
				'shown' => false,
				'url'   => '',
				'text'  => '',
			),
			'next'      => array(
				'value'   => '',
				'text'    => '',
				'ready'   => true,
				'missing' => '',
			),
			'stepName'  => '',
		);
	}
}

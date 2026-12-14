/**
 * Whole builds of the builder test kit's parts, and a variable deck made for a test. builder.spec held the six-part
 * build written out 31 times, 3d.spec and graphic-editor.spec theirs again, and two tests each made, found and deleted
 * a variable deck of their own (the 1.11.0 audit's ALL-J2-9, D-3437): a part renamed in the fixture was 36 edits, and
 * a missed one tested another build without saying so.
 */
import { partId } from './fixture';
import { php, phpIndexed, phpValue } from './php';

/** The slots of a whole build. */
export type Slot =
	'deck' | 'trucks' | 'wheels' | 'bearings' | 'hardware' | 'grip';

/** The street build, by each part's SKU: an 8.0 in deck on 139 mm trucks, 54 mm wheels and 1¼ in bolts. */
export const STREET: Readonly< Record< Slot, string > > = {
	deck: 'builder-test-deck-8-0',
	trucks: 'builder-test-trucks-139',
	wheels: 'builder-test-wheels-54',
	bearings: 'builder-test-bearings',
	hardware: 'builder-test-bolts-1-25',
	grip: 'builder-test-grip',
};

/**
 * A whole build by each part's ID: the street build, with the parts given in place of its own, by SKU.
 *
 * @param changed The parts that differ from the street build, by SKU.
 */
export function fullBuild(
	changed: Partial< Record< Slot, string > > = {}
): Record< Slot, number > {
	const skus = { ...STREET, ...changed };
	return {
		deck: partId( skus.deck ),
		trucks: partId( skus.trucks ),
		wheels: partId( skus.wheels ),
		bearings: partId( skus.bearings ),
		hardware: partId( skus.hardware ),
		grip: partId( skus.grip ),
	};
}

/**
 * A product's ID by its SKU, for a product the fixture's file doesn't list, or 0 where there is none.
 *
 * @param sku The SKU.
 */
export const idOf = ( sku: string ): number =>
	Number( php( `echo wc_get_product_id_by_sku( ${ phpValue( sku ) } );` ) );

/** A variable deck for a test: its SKU and name, and each width's option with the specs it stores. */
export interface VariableDeck {
	sku: string;
	name: string;
	widths: Record< string, Record< string, string > >;
}

/**
 * Make a variable deck in the builder test kit's deck category, in stock at $60 each width, indexed as the fixture
 * indexes. A variation's SKU is the deck's, a hyphen and its option.
 *
 * @param deck The deck.
 */
export function makeVariableDeck( deck: VariableDeck ): void {
	phpIndexed(
		`$sku = ${ phpValue( deck.sku ) }; $widths = ${ phpValue(
			deck.widths
		) }; $a = new WC_Product_Attribute(); $a->set_name( 'width' ); $a->set_options( array_map( 'strval', array_keys( $widths ) ) ); $a->set_variation( true ); $p = new WC_Product_Variable( wc_get_product_id_by_sku( $sku ) ); $p->set_name( ${ phpValue(
			deck.name
		) } ); $p->set_sku( $sku ); $p->set_status( 'publish' ); $p->set_attributes( array( $a ) ); $p->set_category_ids( array( get_term_by( 'slug', 'builder-test-deck', 'product_cat' )->term_id ) ); $p->save(); foreach ( $widths as $o => $specs ) { $v = new WC_Product_Variation( wc_get_product_id_by_sku( $sku . '-' . $o ) ); $v->set_parent_id( $p->get_id() ); $v->set_sku( $sku . '-' . $o ); $v->set_attributes( array( 'width' => (string) $o ) ); $v->set_regular_price( '60' ); $v->set_stock_status( 'instock' ); $v->update_meta_data( '_cbuild_specs', $specs ); $cbuild_index( $v ); } WC_Product_Variable::sync( $p->get_id() ); $cbuild_index( wc_get_product( $p->get_id() ) );`
	);
}

/**
 * Delete a variable deck `makeVariableDeck()` made, and its variations.
 *
 * @param deck The deck.
 */
export function deleteVariableDeck( deck: VariableDeck ): void {
	php(
		`$sku = ${ phpValue( deck.sku ) }; foreach ( array_merge( array_map( static fn ( $o ) => $sku . '-' . $o, array_keys( ${ phpValue(
			deck.widths
		) } ) ), array( $sku ) ) as $s ) { $i = wc_get_product_id_by_sku( $s ); if ( $i ) { wc_get_product( $i )->delete( true ); } }`
	);
}

/**
 * A kit's page with a deck, trucks and wheels picked, on the wheels' step: a build the 3D scene has each part of. The
 * 3D, AR and board view specs each wrote their own (the 1.11.0 audit's ALL-J2-9, D-3437).
 *
 * @param page The kit's page.
 */
export function atWheels( page: string ): string {
	const url = new URL( page );
	for ( const slot of [ 'deck', 'trucks', 'wheels' ] as const ) {
		url.searchParams.set(
			`cbuild[${ slot }]`,
			String(
				partId(
					{ ...STREET, wheels: 'builder-test-wheels-52' }[ slot ]
				)
			)
		);
	}
	url.searchParams.set( 'cbuild[step]', 'wheels' );
	return url.toString();
}

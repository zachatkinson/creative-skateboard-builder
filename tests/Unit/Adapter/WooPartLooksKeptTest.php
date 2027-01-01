<?php
/**
 * A part's look as it is kept, read back, and the attributes' names.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\KeptByStamp;
use CreativeBranding\SkateboardBuilder\Adapter\KeptKind;
use CreativeBranding\SkateboardBuilder\Adapter\Products;
use CreativeBranding\SkateboardBuilder\Adapter\WooPartLooks;
use CreativeBranding\SkateboardBuilder\Port\LookFact;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * TEST-1 (D-2140): a look kept in the parts' table is read back whole or not at all, and an attribute's name is
 * WooCommerce's label for it, entities read. What is read from the products themselves is the integration suite's
 * WooPartLooksTest.
 */
#[CoversClass( WooPartLooks::class )]
final class WooPartLooksKeptTest extends TestCase {

	// Cleared before as well as after, so a record a test reads exactly holds its own calls alone (ALL-K-5).
	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_attribute_labels'], $GLOBALS['cbuild_test_attribute_label_reads'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_attribute_labels'], $GLOBALS['cbuild_test_attribute_label_reads'] );
	}

	/**
	 * What read() makes of a kept value.
	 *
	 * @param mixed $kept The value.
	 */
	private static function read( mixed $kept ): ?LookFact {
		$read = ( new ReflectionMethod( WooPartLooks::class, 'read' ) )->invoke( null, $kept );
		self::assertTrue( null === $read || $read instanceof LookFact );
		return $read;
	}

	/**
	 * A look as it is kept.
	 *
	 * @return array<string, mixed>
	 */
	private static function kept(): array {
		return array(
			'product'    => 40,
			'photo'      => 41,
			'layer'      => 42,
			'name'       => 'Bones 52',
			'attributes' => array(
				'pa_size'   => array( '52', 'small' ),
				'pa_colour' => array( 'red' ),
			),
			'labels'     => array(
				'pa_size' => array(
					52      => '52 mm',
					'small' => 'Small',
				),
			),
			'featured'   => true,
			'sales'      => 12,
			'created'    => 1_700_000_000,
		);
	}

	public function test_a_kept_look_is_read_back_whole(): void {
		self::assertEquals(
			new LookFact(
				40,
				41,
				42,
				'Bones 52',
				array(
					'pa_size'   => array( '52', 'small' ),
					'pa_colour' => array( 'red' ),
				),
				array(
					'pa_size' => array(
						'52'    => '52 mm',
						'small' => 'Small',
					),
				),
				true,
				12,
				1_700_000_000
			),
			self::read( self::kept() )
		);
		$empty               = self::kept();
		$empty['attributes'] = array();
		$empty['labels']     = array();
		self::assertSame( array( array(), array() ), array( self::read( $empty )?->attributes, self::read( $empty )?->labels ), 'none of either' );
	}

	public function test_a_look_with_any_field_missing_or_of_the_wrong_kind_is_none(): void {
		self::assertNull( self::read( 'look' ) );
		$wrong = array(
			'product'    => '40',
			'photo'      => null,
			'layer'      => 4.2,
			'name'       => 7,
			'featured'   => 1,
			'sales'      => '12',
			'created'    => false,
			'attributes' => 'pa_size',
			'labels'     => 'pa_size',
		);
		foreach ( $wrong as $field => $value ) {
			$kept           = self::kept();
			$kept[ $field ] = $value;
			self::assertNull( self::read( $kept ), $field );
			unset( $kept[ $field ] );
			self::assertNull( self::read( $kept ), $field . ' missing' );
		}
	}

	public function test_an_attributes_list_or_a_labels_map_of_the_wrong_shape_is_none(): void {
		$lists = array(
			'a list for no taxonomy' => array( array( 'red' ) ),
			'a list that is none'    => array( 'pa_size' => 'small' ),
			'a slug that is no text' => array( 'pa_size' => array( 'small', 52 ) ),
		);
		foreach ( $lists as $what => $attributes ) {
			$kept               = self::kept();
			$kept['attributes'] = $attributes;
			self::assertNull( self::read( $kept ), $what );
		}
		$labels = array(
			'a map for no taxonomy' => array( array( 'small' => 'Small' ) ),
			'a map that is none'    => array( 'pa_size' => 'Small' ),
			'a name that is no text' => array(
				'pa_size' => array(
					'small' => 'Small',
					'large' => 2,
				),
			),
		);
		foreach ( $labels as $what => $named ) {
			$kept           = self::kept();
			$kept['labels'] = $named;
			self::assertNull( self::read( $kept ), $what );
		}
	}

	public function test_an_attributes_name_is_its_label_read_and_one_with_none_is_left_out(): void {
		$GLOBALS['cbuild_test_attribute_labels'] = array(
			'size'   => 'Size &amp; fit',
			'colour' => 5,
			'grit'   => 'Grit',
		);
		$looks                                   = new WooPartLooks( new Products(), $this->createStub( ProductMeta::class ), $this->createStub( PartFacts::class ) );

		self::assertSame( array(), $looks->attributes( array() ) );
		self::assertArrayNotHasKey( 'cbuild_test_attribute_label_reads', $GLOBALS, 'no taxonomy, no labels read' );
		self::assertSame(
			array(
				'pa_size' => 'Size & fit',
				'pa_grit' => 'Grit',
			),
			$looks->attributes( array( 'pa_size', 'pa_colour', 'xx_grit', 'pa_shape', 'pa_grit' ) ),
			'a label that is no text, a taxonomy that is no attribute\'s and one with no label are left out'
		);
		self::assertSame( 1, $GLOBALS['cbuild_test_attribute_label_reads'] );
	}

	// ALL-E2 (D-2392): the name goes through woocommerce_attribute_label, with the arguments wc_attribute_label() gives
	// it for an attribute's taxonomy, so a translation plugin's name reaches the builder's chip groups.
	public function test_an_attributes_name_goes_through_woocommerces_label_filter(): void {
		$GLOBALS['cbuild_test_attribute_labels']                         = array( 'finish' => 'Finish' );
		$GLOBALS['cbuild_test_filters']['woocommerce_attribute_label'] = static fn( string $label, string $name, string $product ): string => 'pa_finish' === $name && '' === $product ? 'Fini &amp; lustre' : $label;
		try {
			$looks = new WooPartLooks( new Products(), $this->createStub( ProductMeta::class ), $this->createStub( PartFacts::class ) );
			self::assertSame( array( 'pa_finish' => 'Fini & lustre' ), $looks->attributes( array( 'pa_finish' ) ) );
			$GLOBALS['cbuild_test_filters']['woocommerce_attribute_label'] = static fn(): int => 5;
			self::assertSame( array( 'pa_finish' => 'Finish' ), $looks->attributes( array( 'pa_finish' ) ), 'a filter that answers no text leaves the shop\'s name' );
		} finally {
			unset( $GLOBALS['cbuild_test_filters']['woocommerce_attribute_label'] );
		}
	}

	// What `WooPartLooks::key()` said until 1.16.0, when it went (D-4281): a look's entry is kept under its kind and ID.
	public function test_a_looks_key_is_the_kept_rows(): void {
		self::assertSame( 'look_7', KeptByStamp::key( KeptKind::LOOK, 7 ) );
	}
}

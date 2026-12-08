<?php
/**
 * The Part specs panel's "In the builder" card, from plain values.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Domain\Kit\RankText;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\GraphicBox;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\InBuilderFields;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Inputs;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): what InBuilderForm draws once it has read the product through WooCommerce's CRUD, which
 * PartSpecsFormTest, PartRankTest and NotOfferedTest run in wp-env.
 */
#[CoversClass( InBuilderFields::class )]
final class InBuilderFieldsTest extends TestCase {

	private const string VARIATION_NOTE = 'A whole number, higher being better. Left empty, the variation takes its product\'s rank.';

	public function test_a_variations_rank_is_drawn_where_it_has_one_with_its_note_as_its_help(): void {
		self::assertSame(
			array(
				'id'    => 'cbuild-spec-2-rank',
				'name'  => 'cbuild_variation_rank[2]',
				'value' => '5',
				'open'  => true,
				'label' => 'Rank in its slot',
				'note'  => self::VARIATION_NOTE,
				'help'  => self::VARIATION_NOTE,
			),
			InBuilderFields::rank( 5, true, array(), Inputs::variation( 2 ) )
		);
	}

	public function test_a_products_rank_is_drawn_where_the_panel_has_fields_with_a_shorter_help(): void {
		$rank = InBuilderFields::rank( null, false, array( 'deck' ), Inputs::product() );
		self::assertSame( array( '', false ), array( $rank['value'] ?? null, $rank['open'] ?? null ) );
		self::assertSame( 'A whole number, higher being better. When the builder offers a better part, it offers the next rank up, and where no part in the slot has a rank, the next price up. Leave it empty for none.', $rank['note'] ?? null );
		self::assertSame( 'A whole number, higher being better. A better part is the next rank up, or the next price up where no part has a rank.', $rank['help'] ?? null );
		self::assertSame( '0', InBuilderFields::rank( 0, false, array(), Inputs::product() )['value'] ?? null );
		self::assertNull( InBuilderFields::rank( null, false, array(), Inputs::product() ) );
	}

	public function test_not_offered_is_drawn_where_the_panel_has_fields_or_where_it_is_ticked(): void {
		self::assertSame(
			array(
				'id'      => 'cbuild-spec-not-offered',
				'name'    => 'cbuild_not_offered',
				'checked' => true,
				'label'   => 'Not offered in the builder',
				'note'    => 'Ticked, no kit offers this part. It stays in the shop, and the Catalogue check lists it.',
			),
			InBuilderFields::offer( true, false, array(), Inputs::product() )
		);
		self::assertSame(
			'Ticked, no kit offers this product\'s variations, whatever their own box says. It stays in the shop.',
			InBuilderFields::offer( false, true, array( 'deck' ), Inputs::product() )['note'] ?? null
		);
		self::assertNull( InBuilderFields::offer( false, false, array(), Inputs::product() ) );
	}

	public function test_the_card_holds_both_shut_while_neither_is_set_and_a_variation_shows_its_products_rank(): void {
		$form = InBuilderFields::form(
			'cbuild-builder',
			InBuilderFields::offer( false, true, array( 'deck' ), Inputs::product() ),
			InBuilderFields::rank( null, false, array( 'deck' ), Inputs::product() ),
			static fn(): ?int => 7
		);
		self::assertSame(
			array(
				'id'     => 'cbuild-builder',
				'fields' => array(
					array(
						'id'          => 'not_offered',
						'name'        => 'cbuild_not_offered',
						'label'       => 'Not offered in the builder',
						'type'        => 'boolean',
						'value'       => '',
						'description' => 'Ticked, no kit offers this product\'s variations, whatever their own box says. It stays in the shop.',
					),
					array(
						'id'          => 'rank',
						'name'        => 'cbuild_rank',
						'label'       => 'Rank in its slot',
						'type'        => 'integer',
						'value'       => '',
						'rules'       => array(
							'min' => 0,
							'max' => 999999999,
						),
						'description' => 'A whole number, higher being better. A better part is the next rank up, or the next price up where no part has a rank.',
						'placeholder' => '7',
					),
				),
				'cards'  => array(
					array(
						'id'      => 'builder',
						'label'   => 'In the builder',
						'fields'  => array( 'not_offered', 'rank' ),
						'open'    => false,
						'summary' => '',
					),
				),
				'errors' => array(),
				'leave'  => true,
			),
			$form?->toArray()
		);
		self::assertSame( 'cbuild-spec-not-offered', $form?->control( 'not_offered' ) );
		self::assertSame( 'cbuild-spec-rank', $form?->control( 'rank' ) );
	}

	public function test_the_card_is_open_where_either_is_set(): void {
		$ticked = InBuilderFields::form( 'f', InBuilderFields::offer( true, false, array(), Inputs::product() ), null, self::unasked( ... ) )?->toArray();
		self::assertSame( array( '1', true ), array( $ticked['fields'][0]['value'] ?? null, $ticked['cards'][0]['open'] ?? null ) );
		$ranked = InBuilderFields::form( 'f', InBuilderFields::offer( false, false, array( 'deck' ), Inputs::product() ), InBuilderFields::rank( 3, false, array(), Inputs::product() ), static fn(): ?int => null )?->toArray();
		self::assertTrue( $ranked['cards'][0]['open'] ?? null );
		self::assertArrayNotHasKey( 'placeholder', $ranked['fields'][1] ?? array() );
		$both = InBuilderFields::form( 'f', InBuilderFields::offer( true, false, array(), Inputs::product() ), InBuilderFields::rank( null, false, array( 'deck' ), Inputs::product() ), static fn(): ?int => null )?->toArray();
		self::assertTrue( $both['cards'][0]['open'] ?? null );
		$rank = InBuilderFields::form( 'f', null, InBuilderFields::rank( null, false, array( 'deck' ), Inputs::product() ), static fn(): ?int => null )?->toArray();
		self::assertSame( array( 'rank' ), array_column( $rank['fields'] ?? array(), 'id' ) );
		self::assertFalse( $rank['cards'][0]['open'] ?? null );
	}

	public function test_a_decks_own_graphic_box_comes_after_not_offered_and_opens_the_card_where_ticked(): void {
		$graphic = array(
			'id'      => 'cbuild-spec-takes-graphic',
			'name'    => 'cbuild_takes_graphic',
			'checked' => true,
			'label'   => 'Takes your own graphic',
			'note'    => 'Ticked, a shopper may upload a graphic for this deck.',
		);
		$form    = InBuilderFields::form( 'f', InBuilderFields::offer( false, false, array( 'deck' ), Inputs::product() ), InBuilderFields::rank( null, false, array( 'deck' ), Inputs::product() ), static fn(): ?int => null, $graphic )?->toArray();
		self::assertSame( array( 'not_offered', GraphicBox::FIELD, 'rank' ), array_column( $form['fields'] ?? array(), 'id' ) );
		self::assertSame( array( 'cbuild_takes_graphic', '1', 'boolean' ), array( $form['fields'][1]['name'] ?? null, $form['fields'][1]['value'] ?? null, $form['fields'][1]['type'] ?? null ) );
		self::assertTrue( $form['cards'][0]['open'] ?? null );
		$alone = InBuilderFields::form( 'f', null, null, self::unasked( ... ), array( 'checked' => false ) + $graphic )?->toArray();
		self::assertSame( array( GraphicBox::FIELD ), array_column( $alone['fields'] ?? array(), 'id' ) );
		self::assertFalse( $alone['cards'][0]['open'] ?? null );
	}

	public function test_neither_drawn_draws_no_card_and_asks_no_products_rank(): void {
		self::assertNull( InBuilderFields::form( 'f', null, null, self::unasked( ... ) ) );
	}

	private static function unasked(): ?int {
		self::fail( 'The product\'s rank was asked with no rank drawn.' );
	}

	/**
	 * The 1.9.0 release audit's COH-B2-8 (D-2339): the rank field's most is the most a stored rank reads as, so the field
	 * takes no rank the builder would read as none.
	 */
	public function test_the_rank_fields_most_is_the_most_a_rank_reads_as(): void {
		$form = InBuilderFields::form( 'cbuild-builder', null, InBuilderFields::rank( null, false, array( 'deck' ), Inputs::product() ), static fn(): ?int => null );
		$max  = $form?->toArray()['fields'][0]['rules']['max'] ?? null;
		self::assertIsInt( $max );
		self::assertSame( $max, RankText::read( (string) $max ) );
		self::assertNull( RankText::read( (string) ( $max + 1 ) ) );
	}
}

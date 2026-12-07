<?php
/**
 * The Support classes kept for 1.6.0 answer as the rules' new homes do.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments;
use CreativeBranding\SkateboardBuilder\Adapter\PartMeta;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Tier;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RankText;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Source;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Front\RangeWords;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Support\LayerMeta;
use CreativeBranding\SkateboardBuilder\Support\NotOffered;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PartRank;
use CreativeBranding\SkateboardBuilder\Support\StoredKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WC_Product_Simple;

/**
 * The 1.7.0 release audit's COH-9: `PartRank`, `NotOffered`, `LayerMeta` and `StoredKit` stay, unchanged, for a
 * request that began on 1.6.0 (D-208, D-1631), and each keeps a copy of a rule that moved. Here each copy reads the
 * same stored values, edges included, as its new home, so a change to one rule in 1.7.x cannot leave the copy behind
 * before 1.8.0 removes it.
 *
 * SPEC-12 (D-2001): the words moved from `Front\Words\` to `Words\` in 1.8.0, and each 1.7.0 name stays until 1.10.0,
 * each method asking its moved class. Here each copy says what its moved class says, member by member.
 */
final class DeprecatedCopiesTest extends IntegrationTestCase {

	/**
	 * A saved product with one meta value stored.
	 *
	 * @param string $key   The meta key.
	 * @param mixed  $value Its value.
	 */
	private static function part( string $key, mixed $value ): WC_Product_Simple {
		$part = new WC_Product_Simple();
		$part->set_name( 'Part' );
		$part->update_meta_data( $key, $value );
		$part->save();
		return $part;
	}

	public function test_a_rank_is_read_alike(): void {
		self::assertSame( RankText::PATTERN, PartRank::PATTERN );
		foreach ( array( '0', '7', '999999999', '1000000000', '07', '-1', "7\n", ' 7', '', 'x', 7 ) as $stored ) {
			$part = self::part( Options::META_RANK, $stored );
			self::assertSame( PartMeta::rank( $part, null ), PartRank::own( $part ), var_export( $stored, true ) );
		}
	}

	public function test_not_offered_is_read_alike(): void {
		$owner = self::part( Options::META_NOT_OFFERED, 'yes' );
		foreach ( array( 'yes', 'no', '', '1', 'YES' ) as $stored ) {
			$part = self::part( Options::META_NOT_OFFERED, $stored );
			self::assertSame( PartMeta::notOffered( $part ), NotOffered::own( $part ), var_export( $stored, true ) );
			self::assertSame( PartMeta::keptOut( $part, $owner ), NotOffered::keptOut( $part, $owner ), var_export( $stored, true ) . ', its parent kept out' );
			self::assertSame( PartMeta::keptOut( $part, null ), NotOffered::keptOut( $part, null ), var_export( $stored, true ) . ', no parent' );
		}
	}

	public function test_a_layer_image_is_read_alike(): void {
		$owner = self::part( Options::META_LAYER, '41' );
		foreach ( array( '12', '0', '-5', '', 'x', '12x', 12 ) as $stored ) {
			$part = self::part( Options::META_LAYER, $stored );
			self::assertSame( PartMeta::layer( $part ), LayerMeta::own( $part ), var_export( $stored, true ) );
			self::assertSame( PartMeta::drawn( $part, $owner ), LayerMeta::inUse( $part, $owner ), var_export( $stored, true ) . ', its parent\'s' );
			self::assertSame( PartMeta::drawn( $part, null ), LayerMeta::inUse( $part, null ), var_export( $stored, true ) . ', no parent' );
		}
	}

	public function test_a_kits_document_is_read_alike(): void {
		$key = Options::kitDocuments()[0];
		foreach ( array( '{"a":1}', '{}', '[1,2]', '[]', 'null', '"text"', '7', 'not json', '' ) as $stored ) {
			$kit = KitFactory::kit();
			$kit->update_meta_data( $key, $stored );
			$kit->save();
			self::assertSame( KitDocuments::read( $kit, $key ), StoredKit::read( $kit, $key ), var_export( $stored, true ) );
		}
		self::assertSame( KitDocuments::read( $kit, 'not_a_kits_key' ), StoredKit::read( $kit, 'not_a_kits_key' ), 'a key that is no kit\'s' );
	}

	/**
	 * Each of a words class's methods, called with each list of arguments, says the same at its 1.7.0 name as at its
	 * new one (D-2001).
	 *
	 * @param string                           $name  The class's short name, under `Words\`, and under `Front\Words\`
	 *                                                 unless `$old` names its copy.
	 * @param array<string, list<list<mixed>>> $calls Each method, with the lists of arguments it is called with.
	 * @param string                           $old   The copy's full name, where it is not `Front\Words\<name>`.
	 */
	private static function saidAlike( string $name, array $calls, string $old = '' ): void {
		$old = '' === $old ? 'CreativeBranding\\SkateboardBuilder\\Front\\Words\\' . $name : $old;
		$new = 'CreativeBranding\\SkateboardBuilder\\Words\\' . $name;
		self::assertTrue( class_exists( $old ), $old . ' is kept for 1.7.0' );
		$methods = array();
		foreach ( ( new \ReflectionClass( $new ) )->getMethods( \ReflectionMethod::IS_PUBLIC ) as $method ) {
			// A method the moved class gained in 1.8.0 has no 1.7.0 name to keep: no 1.7.0 code reaches it (COH-3, D-2050).
			if ( ! method_exists( $old, $method->name ) && 1 === preg_match( '/@since 1\.8\.0\n/', (string) $method->getDocComment() ) ) {
				continue;
			}
			$methods[] = $method->name;
		}
		sort( $methods );
		$called = array_keys( $calls );
		sort( $called );
		self::assertSame( $methods, $called, $name . ': every method is called' );
		foreach ( $calls as $method => $lists ) {
			foreach ( $lists as $index => $arguments ) {
				self::assertSame( $new::$method( ...$arguments ), $old::$method( ...$arguments ), $name . '::' . $method . '(), call ' . $index );
			}
		}
	}

	/**
	 * A finding of R3's on the wheels, with its values.
	 *
	 * @param MessageCode $code The finding's code.
	 */
	private static function wheels( MessageCode $code ): Finding {
		$values = array(
			'wheel_diameter' => Measure::millimetres( 580000 ),
			'limit'          => Measure::millimetres( 560000 ),
			'over'           => Measure::millimetres( 20000 ),
			'riser'          => Measure::inches( 2500 ),
		);
		return new Finding( RuleId::R3, Severity::Block, $code, Source::Maker, array( 'wheels' ), array_intersect_key( $values, array_flip( $code->values() ) ) );
	}

	public function test_assembly_words_are_said_alike(): void {
		self::saidAlike( 'AssemblyWords', array( 'said' => array( array( '' ), array( '2 business days' ) ) ) );
	}

	public function test_card_words_are_said_alike(): void {
		self::saidAlike(
			'CardWords',
			array(
				'also'      => array( array( array() ), array( array( '8″', '8.25″' ) ) ),
				'only'      => array( array( '8.5″' ) ),
				'pickedFor' => array( array( array() ), array( array( 'Street', 'Park' ) ) ),
				'rating'    => array( array( 4.5, 1 ), array( 3.25, 12 ), array( 0.0, 0 ) ),
				'score'     => array( array( 4.5, 1 ), array( 3.25, 12 ) ),
			)
		);
	}

	public function test_finding_words_are_said_alike(): void {
		$missing = Finding::missing( RuleId::R1, 'deck', SpecKey::DeckWidth );
		$riser   = self::wheels( MessageCode::WheelNeedsRiser );
		$none    = self::wheels( MessageCode::WheelNoRiser );
		self::saidAlike(
			'FindingWords',
			array(
				'short'     => array( array( $riser ), array( $none ) ),
				'riserLead' => array( array( $riser ), array( $none ) ),
				'finding'   => array( array( $riser ), array( $none ), array( $missing ) ),
				'hidden'    => array( array( MessageCode::BoltsTooShort, 1 ), array( MessageCode::BoltsTooShort, 1234 ), array( MessageCode::GripTooNarrow, 2 ) ),
			)
		);
	}

	public function test_guide_words_are_said_alike(): void {
		$span = new Span( Measure::millimetres( 500000 ), Measure::millimetres( 540000 ) );
		$up   = new Span( Measure::millimetres( 590000 ), null );
		self::saidAlike(
			'GuideWords',
			array(
				'style'     => array_map( static fn( RidingStyle $style ): array => array( $style ), RidingStyle::cases() ),
				'wheelsFor' => array( array( RidingStyle::Street, $span ), array( RidingStyle::Cruising, $up ) ),
				'tier'      => array_map( static fn( Tier $tier ): array => array( $tier ), Tier::cases() ),
				'tierLine'  => array_map( static fn( Tier $tier ): array => array( $tier ), Tier::cases() ),
			)
		);
	}

	public function test_line_words_are_said_alike(): void {
		$fees = array( array( 'unsaid', '' ), array( 'none', '' ), array( 'free', '' ), array( 'fee', '$10.00' ) );
		self::saidAlike(
			'LineWords',
			array(
				'named'        => array( array( 'Deck', 'Pine deck' ), array( 'Deck', '' ) ),
				'assembly'     => $fees,
				'assemblyLine' => $fees,
				'assemblyText' => $fees,
			)
		);
	}

	public function test_list_words_are_said_alike(): void {
		self::saidAlike(
			'ListWords',
			array(
				'either'      => array( array( array() ), array( array( '8″' ) ), array( array( '8″', '8.25″', '8.5″' ) ) ),
				'joined'      => array( array( array() ), array( array( 'a' ) ), array( array( 'a', 'b' ) ), array( array( 'a', 'b', 'c' ) ) ),
				'sentences'   => array( array( 'One.', 'Two.' ), array( '', 'Two.' ) ),
				'sentencesOf' => array( array( array() ), array( array( 'One.', 'Two.', 'Three.' ) ) ),
			)
		);
	}

	public function test_name_words_are_said_alike(): void {
		self::saidAlike(
			'NameWords',
			array(
				'boxed'      => array( array( 'Deck', 'Acme', '8″' ), array( 'Deck', '', '' ) ),
				'branded'    => array( array( 'Acme', '8″' ), array( '', '8″' ), array( 'Acme', '' ) ),
				'complete'   => array( array( '8″', array( 'Acme deck', 'Bolt trucks' ) ), array( '', array() ) ),
				'built'      => array( array( array( array( 'Deck', 'Pine deck' ), array( 'Wheels', 'Red wheels' ) ) ), array( array() ) ),
				'inSentence' => array( array( 'Deck' ), array( 'DVD' ), array( '' ) ),
			)
		);
	}

	public function test_price_words_are_said_alike(): void {
		self::saidAlike(
			'PriceWords',
			array(
				'delta'  => array( array( 'more', '$5.00' ), array( 'less', '$5.00' ), array( 'free', '' ), array( 'included', '' ), array( 'other', '$5.00' ) ),
				'change' => array( array( 'more', '$5.00' ), array( 'less', '$5.00' ), array( 'free', '' ), array( 'included', '' ), array( 'other', '$5.00' ) ),
			)
		);
	}

	public function test_refusal_words_are_said_alike(): void {
		$problems = Problem::cases();
		self::saidAlike(
			'RefusalWords',
			array(
				'refusal' => array_map( static fn( CartRefusal $refusal ): array => array( $refusal ), CartRefusal::cases() ),
				'problem' => array_map( static fn( Problem $problem ): array => array( $problem, 'Wheels' ), $problems ),
				'named'   => array_merge(
					array_map( static fn( Problem $problem ): array => array( $problem, 'Wheels', 'Red wheels' ), $problems ),
					array_map( static fn( Problem $problem ): array => array( $problem, 'Wheels', '' ), $problems )
				),
			)
		);
	}

	public function test_spec_words_are_said_alike(): void {
		self::saidAlike(
			'SpecWords',
			array(
				'spec'   => array_map( static fn( SpecKey $key ): array => array( $key ), SpecKey::cases() ),
				'choice' => array( array( 'low' ), array( 'old_school' ), array( 'both' ), array( 'not a choice' ) ),
			)
		);
	}

	public function test_swap_words_are_said_alike(): void {
		self::saidAlike(
			'SwapWords',
			array(
				'swap'    => array( array( 'board', 'Red wheels', 500, '$5.00' ), array( 'less', 'Red wheels', -500, '$5.00' ), array( 'better', 'Red wheels', 0, '' ) ),
				'swapped' => array( array( array( 'Deck' ) ), array( array( 'Deck', 'Wheels' ) ) ),
			)
		);
	}

	public function test_range_words_are_said_alike(): void {
		self::saidAlike( 'RangeWords', array( 'of' => array( array( '7', '8' ), array( '7″', '7.75″' ) ) ), RangeWords::class );
	}

	public function test_a_length_is_said_alike_by_words(): void {
		$lengths = array( array( Measure::inches( 82500 ) ), array( Measure::inches( 12500 ), true ), array( Measure::inches( 12500 ) ), array( Measure::millimetres( 540000 ) ), array( Measure::inches( 13750 ), true ) );
		$spans   = array(
			array( new Span( Measure::millimetres( 500000 ), Measure::millimetres( 540000 ) ) ),
			array( new Span( Measure::millimetres( 540000 ), Measure::millimetres( 540000 ) ) ),
			array( new Span( Measure::millimetres( 590000 ), null ) ),
		);
		self::saidAlike(
			'MeasureWords',
			array(
				'measure' => $lengths,
				'span'    => $spans,
			),
			Words::class
		);
	}

	// The 1.8.0 release audit's COH-13 (D-2055): the owner's words, which the carts and the order read too, are
	// `Words\OwnerWords`, and 1.7.0's `Front\StateAnswer\OwnerWords` asks it until 1.10.0. Another plugin's answer is
	// said alike, and one that is no text leaves the owner's words alike.
	public function test_the_owners_words_are_said_alike(): void {
		$said = static fn( mixed $text, mixed ...$about ): mixed => 'Rails' === $text ? 'Glissières' : ( 'Odd' === $text ? 7 : $text . ' ' . implode( '|', array_map( 'strval', $about ) ) );
		foreach ( array( 'cbuild_slot_label', 'cbuild_preset_label', 'cbuild_kit_text' ) as $filter ) {
			add_filter( $filter, $said, 10, 4 );
		}
		self::saidAlike(
			'OwnerWords',
			array(
				'label'  => array( array( 'Rails', 'rails', 5 ), array( 'Deck', 'deck', 5 ), array( 'Odd', 'deck', 5 ) ),
				'preset' => array( array( 'Street', 0, 5 ), array( 'Odd', 1, 5 ) ),
				'text'   => array( array( 'Help', 'slot_help', 5, 'deck' ), array( 'Two weeks', 'lead_time', 5 ), array( 'Odd', 'lead_time', 5 ) ),
			),
			'CreativeBranding\\SkateboardBuilder\\Front\\StateAnswer\\OwnerWords'
		);
	}
}

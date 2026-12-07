<?php
/**
 * The words kept at their 1.7.0 names say what their moved classes say.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Tier;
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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * SPEC-12 (D-2001) and COH-13 (D-2055): `Front\Words\`, `Front\RangeWords`, `Front\StateAnswer\OwnerWords` and the
 * delegates `Front\Words` keeps stay until a later release, each asking its moved class. The integration suite's
 * DeprecatedCopiesTest holds them alike member by member in WordPress; here each is called with no WordPress, so
 * Infection mutates them (TEST-1, D-2140): a copy that stops asking its moved class fails.
 */
final class DeprecatedWordsTest extends TestCase {

	private const OLD = 'CreativeBranding\\SkateboardBuilder\\Front\\Words\\';
	private const NEW = 'CreativeBranding\\SkateboardBuilder\\Words\\';

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_filters'] );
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

	/**
	 * Each copy's methods, with the arguments each is called with.
	 *
	 * @return array<string, array{string, string, array<string, list<mixed>>}>
	 */
	public static function copies(): array {
		$riser = self::wheels( MessageCode::WheelNeedsRiser );
		$span  = new Span( Measure::millimetres( 500000 ), Measure::millimetres( 540000 ) );
		return array(
			'AssemblyWords' => array( self::OLD . 'AssemblyWords', self::NEW . 'AssemblyWords', array( 'said' => array( '2 business days' ) ) ),
			'CardWords'     => array(
				self::OLD . 'CardWords',
				self::NEW . 'CardWords',
				array(
					'also'      => array( array( '8″', '8.25″' ) ),
					'only'      => array( '8.5″' ),
					'pickedFor' => array( array( 'Street', 'Park' ) ),
					'rating'    => array( 3.25, 12 ),
					'score'     => array( 4.5, 1 ),
				),
			),
			'FindingWords'  => array(
				self::OLD . 'FindingWords',
				self::NEW . 'FindingWords',
				array(
					'short'     => array( $riser ),
					'riserLead' => array( $riser ),
					'finding'   => array( $riser ),
					'hidden'    => array( MessageCode::BoltsTooShort, 3 ),
				),
			),
			'GuideWords'    => array(
				self::OLD . 'GuideWords',
				self::NEW . 'GuideWords',
				array(
					'style'     => array( RidingStyle::Street ),
					'wheelsFor' => array( RidingStyle::Street, $span ),
					'tier'      => array( Tier::cases()[0] ),
					'tierLine'  => array( Tier::cases()[0] ),
				),
			),
			'LineWords'     => array(
				self::OLD . 'LineWords',
				self::NEW . 'LineWords',
				array(
					'named'        => array( 'Deck', 'Pine deck' ),
					'assembly'     => array( 'fee', '$10.00' ),
					'assemblyLine' => array( 'fee', '$10.00' ),
					'assemblyText' => array( 'fee', '$10.00' ),
				),
			),
			'ListWords'     => array(
				self::OLD . 'ListWords',
				self::NEW . 'ListWords',
				array(
					'either'      => array( array( '8″', '8.25″', '8.5″' ) ),
					'joined'      => array( array( 'a', 'b', 'c' ) ),
					'sentences'   => array( 'One.', 'Two.' ),
					'sentencesOf' => array( array( 'One.', 'Two.', 'Three.' ) ),
				),
			),
			'NameWords'     => array(
				self::OLD . 'NameWords',
				self::NEW . 'NameWords',
				array(
					'boxed'      => array( 'Deck', 'Acme', '8″' ),
					'branded'    => array( 'Acme', '8″' ),
					'complete'   => array( '8″', array( 'Acme deck', 'Bolt trucks' ) ),
					'built'      => array( array( array( 'Deck', 'Pine deck' ), array( 'Wheels', 'Red wheels' ) ) ),
					'inSentence' => array( 'Deck' ),
				),
			),
			'PriceWords'    => array(
				self::OLD . 'PriceWords',
				self::NEW . 'PriceWords',
				array(
					'delta'  => array( 'more', '$5.00' ),
					'change' => array( 'less', '$5.00' ),
				),
			),
			'RefusalWords'  => array(
				self::OLD . 'RefusalWords',
				self::NEW . 'RefusalWords',
				array(
					'refusal' => array( CartRefusal::cases()[0] ),
					'problem' => array( Problem::cases()[0], 'Wheels' ),
					'named'   => array( Problem::cases()[0], 'Wheels', 'Red wheels' ),
				),
			),
			'SpecWords'     => array(
				self::OLD . 'SpecWords',
				self::NEW . 'SpecWords',
				array(
					'spec'   => array( SpecKey::DeckWidth ),
					'choice' => array( 'low' ),
				),
			),
			'SwapWords'     => array(
				self::OLD . 'SwapWords',
				self::NEW . 'SwapWords',
				array(
					'swap'    => array( 'board', 'Red wheels', 500, '$5.00' ),
					'swapped' => array( array( 'Deck', 'Wheels' ) ),
				),
			),
			'RangeWords'    => array( RangeWords::class, self::NEW . 'RangeWords', array( 'of' => array( '7″', '7.75″' ) ) ),
			'OwnerWords'    => array(
				'CreativeBranding\\SkateboardBuilder\\Front\\StateAnswer\\OwnerWords',
				self::NEW . 'OwnerWords',
				array(
					'label'  => array( 'Rails', 'rails', 5 ),
					'preset' => array( 'Street', 1, 5 ),
					'text'   => array( 'Help', 'slot_help', 5, 'deck' ),
				),
			),
		);
	}

	/**
	 * Every public method of the copy is called, and each says what its moved class says, in words that are there.
	 *
	 * @param string                      $old   The copy.
	 * @param string                      $new   Its moved class.
	 * @param array<string, list<mixed>> $calls Each method and its arguments.
	 */
	#[DataProvider( 'copies' )]
	public function test_each_copy_says_what_its_moved_class_says( string $old, string $new, array $calls ): void {
		// Another plugin's answer to the owner's words, so a copy that passes its arguments on wrongly says otherwise.
		$GLOBALS['cbuild_test_filters'] = array(
			'cbuild_slot_label'   => static fn( string $text, string $slot, int $kit ): string => $text . '|' . $slot . '|' . $kit,
			'cbuild_preset_label' => static fn( string $text, int $position, int $kit ): string => $text . '|' . $position . '|' . $kit,
			'cbuild_kit_text'     => static fn( string $text, string $field, int $kit, string $of ): string => $text . '|' . $field . '|' . $kit . '|' . $of,
		);
		$methods = array_map( static fn( \ReflectionMethod $method ): string => $method->name, ( new \ReflectionClass( $old ) )->getMethods( \ReflectionMethod::IS_PUBLIC ) );
		sort( $methods );
		$called = array_keys( $calls );
		sort( $called );
		self::assertSame( $methods, $called, 'every method is called' );
		foreach ( $calls as $method => $arguments ) {
			$said = $new::$method( ...$arguments );
			self::assertNotSame( '', $said, $method . '() says something' );
			self::assertSame( $said, $old::$method( ...$arguments ), $method . '()' );
		}
	}

	public function test_the_delegates_words_keeps_say_what_their_moved_classes_say(): void {
		$riser  = self::wheels( MessageCode::WheelNeedsRiser );
		$length = Measure::inches( 12500 );
		$span   = new Span( Measure::millimetres( 500000 ), Measure::millimetres( 540000 ) );
		$tier   = Tier::cases()[0];
		$said   = array(
			'measure'    => array( \CreativeBranding\SkateboardBuilder\Words\MeasureWords::measure( $length, true ), Words::measure( $length, true ) ),
			'measure, whole' => array( \CreativeBranding\SkateboardBuilder\Words\MeasureWords::measure( $length ), Words::measure( $length ) ),
			'span'       => array( \CreativeBranding\SkateboardBuilder\Words\MeasureWords::span( $span ), Words::span( $span ) ),
			'short'      => array( \CreativeBranding\SkateboardBuilder\Words\FindingWords::short( $riser ), Words::short( $riser ) ),
			'riserLead'  => array( \CreativeBranding\SkateboardBuilder\Words\FindingWords::riserLead( $riser ), Words::riserLead( $riser ) ),
			'finding'    => array( \CreativeBranding\SkateboardBuilder\Words\FindingWords::finding( $riser ), Words::finding( $riser ) ),
			'hidden'     => array( \CreativeBranding\SkateboardBuilder\Words\FindingWords::hidden( MessageCode::BoltsTooShort, 3 ), Words::hidden( MessageCode::BoltsTooShort, 3 ) ),
			'refusal'    => array( \CreativeBranding\SkateboardBuilder\Words\RefusalWords::refusal( CartRefusal::cases()[0] ), Words::refusal( CartRefusal::cases()[0] ) ),
			'problem'    => array( \CreativeBranding\SkateboardBuilder\Words\RefusalWords::problem( Problem::cases()[0], 'Wheels' ), Words::problem( Problem::cases()[0], 'Wheels' ) ),
			'named'      => array( \CreativeBranding\SkateboardBuilder\Words\RefusalWords::named( Problem::cases()[0], 'Wheels', 'Red wheels' ), Words::named( Problem::cases()[0], 'Wheels', 'Red wheels' ) ),
			'delta'      => array( \CreativeBranding\SkateboardBuilder\Words\PriceWords::delta( 'more', '$5.00' ), Words::delta( 'more', '$5.00' ) ),
			'change'     => array( \CreativeBranding\SkateboardBuilder\Words\PriceWords::change( 'less', '$5.00' ), Words::change( 'less', '$5.00' ) ),
			'also'       => array( \CreativeBranding\SkateboardBuilder\Words\CardWords::also( array( '8″', '8.25″' ) ), Words::also( array( '8″', '8.25″' ) ) ),
			'only'       => array( \CreativeBranding\SkateboardBuilder\Words\CardWords::only( '8.5″' ), Words::only( '8.5″' ) ),
			'pickedFor'  => array( \CreativeBranding\SkateboardBuilder\Words\CardWords::pickedFor( array( 'Street', 'Park' ) ), Words::pickedFor( array( 'Street', 'Park' ) ) ),
			'rating'     => array( \CreativeBranding\SkateboardBuilder\Words\CardWords::rating( 3.25, 12 ), Words::rating( 3.25, 12 ) ),
			'score'      => array( \CreativeBranding\SkateboardBuilder\Words\CardWords::score( 4.5, 1 ), Words::score( 4.5, 1 ) ),
			'boxed'      => array( \CreativeBranding\SkateboardBuilder\Words\NameWords::boxed( 'Deck', 'Acme', '8″' ), Words::boxed( 'Deck', 'Acme', '8″' ) ),
			'branded'    => array( \CreativeBranding\SkateboardBuilder\Words\NameWords::branded( 'Acme', '8″' ), Words::branded( 'Acme', '8″' ) ),
			'either'     => array( \CreativeBranding\SkateboardBuilder\Words\ListWords::either( array( '8″', '8.25″' ) ), Words::either( array( '8″', '8.25″' ) ) ),
			'joined'     => array( \CreativeBranding\SkateboardBuilder\Words\ListWords::joined( array( 'a', 'b', 'c' ) ), Words::joined( array( 'a', 'b', 'c' ) ) ),
			'complete'   => array( \CreativeBranding\SkateboardBuilder\Words\NameWords::complete( '8″', array( 'Acme deck' ) ), Words::complete( '8″', array( 'Acme deck' ) ) ),
			'built'      => array( \CreativeBranding\SkateboardBuilder\Words\NameWords::built( array( array( 'Deck', 'Pine deck' ) ) ), Words::built( array( array( 'Deck', 'Pine deck' ) ) ) ),
			'swap'       => array( \CreativeBranding\SkateboardBuilder\Words\SwapWords::swap( 'board', 'Red wheels', 500, '$5.00' ), Words::swap( 'board', 'Red wheels', 500, '$5.00' ) ),
			'swapped'    => array( \CreativeBranding\SkateboardBuilder\Words\SwapWords::swapped( array( 'Deck', 'Wheels' ) ), Words::swapped( array( 'Deck', 'Wheels' ) ) ),
			'inSentence' => array( \CreativeBranding\SkateboardBuilder\Words\NameWords::inSentence( 'Deck' ), Words::inSentence( 'Deck' ) ),
			'style'      => array( \CreativeBranding\SkateboardBuilder\Words\GuideWords::style( RidingStyle::Street ), Words::style( RidingStyle::Street ) ),
			'wheelsFor'  => array( \CreativeBranding\SkateboardBuilder\Words\GuideWords::wheelsFor( RidingStyle::Street, $span ), Words::wheelsFor( RidingStyle::Street, $span ) ),
			'tier'       => array( \CreativeBranding\SkateboardBuilder\Words\GuideWords::tier( $tier ), Words::tier( $tier ) ),
			'tierLine'   => array( \CreativeBranding\SkateboardBuilder\Words\GuideWords::tierLine( $tier ), Words::tierLine( $tier ) ),
		);
		$methods = array_map( static fn( \ReflectionMethod $method ): string => $method->name, ( new \ReflectionClass( Words::class ) )->getMethods( \ReflectionMethod::IS_PUBLIC ) );
		sort( $methods );
		$called = array_values( array_unique( array_map( static fn( string $name ): string => explode( ',', $name )[0], array_keys( $said ) ) ) );
		sort( $called );
		self::assertSame( $methods, $called, 'every delegate is called' );
		foreach ( $said as $method => [ $moved, $kept ] ) {
			self::assertNotSame( '', $moved, $method . '() says something' );
			self::assertSame( $moved, $kept, $method . '()' );
		}
		self::assertNotSame( Words::measure( $length ), Words::measure( $length, true ), 'a fraction is passed on' );
	}
}

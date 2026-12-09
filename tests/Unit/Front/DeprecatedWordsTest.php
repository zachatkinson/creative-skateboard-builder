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
use CreativeBranding\SkateboardBuilder\Front\RangeWords;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * SPEC-12 (D-2001) and COH-13 (D-2055): `Front\Words\`, `Front\RangeWords` and `Front\StateAnswer\OwnerWords` are,
 * from 1.10.0, their moved classes under their 1.7.0 names (D-2581). The delegates `Front\Words` keeps stay, each
 * asking its moved class; each is called here with no WordPress, so Infection mutates them (TEST-1, D-2140): a
 * delegate that stops asking its moved class fails.
 */
final class DeprecatedWordsTest extends TestCase {

	private const OLD = 'CreativeBranding\\SkateboardBuilder\\Front\\Words\\';
	private const NEW = 'CreativeBranding\\SkateboardBuilder\\Words\\';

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
	 * Each 1.7.0 name with its moved class.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function copies(): array {
		$copies = array();
		foreach ( array( 'AssemblyWords', 'CardWords', 'FindingWords', 'GuideWords', 'LineWords', 'ListWords', 'NameWords', 'PriceWords', 'RefusalWords', 'SpecWords', 'SwapWords' ) as $name ) {
			$copies[ $name ] = array( self::OLD . $name, self::NEW . $name );
		}
		$copies['RangeWords'] = array( RangeWords::class, self::NEW . 'RangeWords' );
		$copies['OwnerWords'] = array( 'CreativeBranding\\SkateboardBuilder\\Front\\StateAnswer\\OwnerWords', self::NEW . 'OwnerWords' );
		return $copies;
	}

	/**
	 * M20's 1.10.0 removals (D-2581): each 1.7.0 name is its moved class, a `class_alias()`, whose public methods take
	 * what the copy's took, so 1.9.0's container, which lists each name (`services.json`), builds it, and 1.11.0 can
	 * delete the file, as `Order\EmailHooks` went (D-1613).
	 *
	 * @param string $old The 1.7.0 name.
	 * @param string $new Its moved class.
	 */
	#[DataProvider( 'copies' )]
	public function test_each_1_7_0_name_is_its_moved_class( string $old, string $new ): void {
		self::assertTrue( class_exists( $old ), $old . ' still loads, for 1.9.0\'s container' );
		self::assertSame( $new, ( new \ReflectionClass( $old ) )->getName() );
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

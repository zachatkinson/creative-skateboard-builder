<?php
/**
 * The review's words for a takeover of the deck bought alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\TakeOverSaid;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #415 (D-4077): at the review, where the cart holds the deck bought alone with the graphic placed on the build's deck,
 * the words said once the add is done say the complete takes it over. ArtRequiredCartTest proves the cart's side.
 */
#[CoversClass( TakeOverSaid::class )]
final class TakeOverSaidTest extends TestCase {

	private const KIT   = 50;
	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
	private const SAID  = 'The build is in your cart. The deck already in your cart is now part of this build.';

	public function test_the_review_says_the_takeover_where_the_cart_holds_the_deck_alone_with_the_graphic(): void {
		$asked = array();
		$held  = static function ( string $token ) use ( &$asked ): bool {
			$asked[] = $token;
			return self::TOKEN === $token;
		};
		$out = TakeOverSaid::onto( self::view(), $this->state( State::REVIEW ), array( 'token' => self::TOKEN ), $held );
		self::assertSame( array( 'added' => self::SAID ) + self::view()['review'], $out['review'] );
		self::assertSame( self::view()['bar'], $out['bar'], 'nothing else' );
		self::assertSame( array( self::TOKEN ), $asked, 'the cart asked by the graphic placed' );
	}

	public function test_nothing_changes_without_a_takeover_at_the_review(): void {
		$never = static function (): bool {
			self::fail( 'the cart is not asked' );
		};
		$view  = self::view();
		self::assertSame( $view, TakeOverSaid::onto( $view, $this->state( 'trucks' ), array( 'token' => self::TOKEN ), $never ), 'not at the review' );
		self::assertSame( $view, TakeOverSaid::onto( $view, $this->state( State::REVIEW ), null, $never ), 'no graphic placed' );
		self::assertSame( $view, TakeOverSaid::onto( $view, $this->state( State::REVIEW ), array( 'token' => '' ), $never ), 'no token' );
		$replacing                        = $view;
		$replacing['review']['replacing'] = true;
		self::assertSame( $replacing, TakeOverSaid::onto( $replacing, $this->state( State::REVIEW ), array( 'token' => self::TOKEN ), $never ), 'Save changes keeps its words' );
		$said                        = $view;
		$said['review']['replacing'] = 'yes';
		self::assertSame( self::SAID, TakeOverSaid::onto( $said, $this->state( State::REVIEW ), array( 'token' => self::TOKEN ), static fn(): bool => true )['review']['added'], 'replacing only by a true' );
		self::assertSame( $view, TakeOverSaid::onto( $view, $this->state( State::REVIEW ), array( 'token' => self::TOKEN ), static fn(): bool => false ), 'the cart holds no deck alone with it' );
	}

	/**
	 * The builder's view, as the review draws it.
	 *
	 * @return array<string, mixed>
	 */
	private static function view(): array {
		return array(
			'review' => array(
				'added'     => 'The build is in your cart.',
				'replacing' => false,
			),
			'bar'    => array( 'kept' => 1 ),
		);
	}

	/**
	 * The build's state at a step.
	 *
	 * @param string $step The step.
	 */
	private function state( string $step ): State {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$state = Answers::buildState( $kits, money: new FakeMoney() )->of( self::KIT, array(), null, $step );
		self::assertNotNull( $state );
		return $state;
	}
}

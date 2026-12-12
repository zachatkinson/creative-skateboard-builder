<?php
/**
 * SignInGraphics.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Service\SignInGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #296 and the lane audit's should-fix 2 (D-2739, D-2741): as a visitor signs in, the graphics their session's token
 * owns become the account's and the token is let go; with no account or no token nothing moves. Nothing is deleted,
 * whatever the account keeps (D-2746).
 */
#[CoversClass( SignInGraphics::class )]
final class SignInGraphicsTest extends TestCase {

	private const VISITOR = '0123456789abcdef0123456789abcdef';

	private InMemoryGraphics $graphics;

	protected function setUp(): void {
		$this->graphics               = new InMemoryGraphics();
		$this->graphics->sessionToken = self::VISITOR;
		foreach ( array( 'a', 'b' ) as $mark ) {
			$this->kept( str_repeat( $mark, 32 ), GraphicOwner::session( self::VISITOR )->key );
		}
		$this->kept( str_repeat( 'c', 32 ), GraphicOwner::session( 'ffffffffffffffffffffffffffffffff' )->key );
		$this->kept( str_repeat( 'd', 32 ), GraphicOwner::signedIn( 5 )->key );
	}

	private function kept( string $token, string $owner ): void {
		$this->graphics->records[ $token ] = new Graphic( $token, $owner, GraphicType::Png, 2550, 9600, 1000, new DateTimeImmutable( '2026-12-06', new DateTimeZone( 'UTC' ) ), 0 );
	}

	/**
	 * Each graphic's owner, by its token.
	 *
	 * @return array<string, string>
	 */
	private function owners(): array {
		return array_map( static fn( Graphic $graphic ): string => $graphic->owner, $this->graphics->records );
	}

	public function test_the_sessions_graphics_become_the_accounts_and_its_token_goes(): void {
		self::assertSame( 2, ( new SignInGraphics( $this->graphics, $this->graphics ) )->carry( 5 ) );
		self::assertSame(
			array(
				str_repeat( 'a', 32 ) => GraphicOwner::signedIn( 5 )->key,
				str_repeat( 'b', 32 ) => GraphicOwner::signedIn( 5 )->key,
				str_repeat( 'c', 32 ) => GraphicOwner::session( 'ffffffffffffffffffffffffffffffff' )->key,
				str_repeat( 'd', 32 ) => GraphicOwner::signedIn( 5 )->key,
			),
			$this->owners()
		);
		self::assertNull( $this->graphics->sessionToken );
		self::assertCount( 4, $this->graphics->records, 'nothing deleted, whatever the account keeps now' );
	}

	public function test_no_account_or_no_token_moves_nothing(): void {
		$before = $this->owners();
		self::assertSame( 0, ( new SignInGraphics( $this->graphics, $this->graphics ) )->carry( 0 ) );
		self::assertSame( self::VISITOR, $this->graphics->sessionToken, 'the token kept for the visitor' );
		$this->graphics->sessionToken = null;
		self::assertSame( 0, ( new SignInGraphics( $this->graphics, $this->graphics ) )->carry( 5 ) );
		self::assertSame( $before, $this->owners() );
	}

	public function test_a_sign_in_sent_from_another_site_lets_go_of_the_token_so_nothing_is_carried(): void {
		// The release audit's SEC-2 (D-2831): wp-login.php takes a sign-in with no nonce, so another site's form can
		// sign this browser in to an account of its own choosing; the visitor's graphics must not follow it there.
		$before  = $this->owners();
		$sign_in = new SignInGraphics( $this->graphics, $this->graphics );
		$sign_in->signedIn( false );
		self::assertNull( $this->graphics->sessionToken, 'let go before WooCommerce moves the session' );
		self::assertSame( 0, $sign_in->carry( 5 ) );
		self::assertSame( $before, $this->owners(), 'the graphics stay with the token, for the retention' );
	}

	public function test_a_sign_in_sent_from_the_shops_own_pages_keeps_the_token_to_carry(): void {
		$sign_in = new SignInGraphics( $this->graphics, $this->graphics );
		$sign_in->signedIn( true );
		self::assertSame( self::VISITOR, $this->graphics->sessionToken );
		self::assertSame( 2, $sign_in->carry( 5 ) );
	}
}

<?php
/**
 * OwnGraphics.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * A graphic is seen by the shopper who uploaded it and by staff, and by no one else; only its owner deletes it, and
 * not while an order holds it (spec: Your own graphic, Who sees it).
 */
final class OwnGraphicsTest extends TestCase {

	private const string TOKEN = '0123456789abcdef0123456789abcdef';

	private InMemoryGraphics $graphics;

	private OwnGraphics $own;

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
		$this->own      = KeptGraphics::own( $this->graphics );
		$this->keep( self::graphic( 'user:1', 0 ) );
	}

	public function test_its_owner_finds_it(): void {
		self::assertSame( self::TOKEN, $this->own->find( self::TOKEN )?->token );
		// Audit #18 (D-2235): its size is read, not its bytes, which go out from the file as the answer is sent.
		self::assertSame( 5, $this->own->served( self::TOKEN )['size'] ?? null );
		self::assertSame( self::TOKEN, $this->own->served( self::TOKEN )['graphic']->token ?? null );
		ob_start();
		$sent = $this->own->send( self::graphic( 'user:1', 0 ) );
		self::assertSame( 'bytes', ob_get_clean() );
		self::assertTrue( $sent );
	}

	public function test_a_file_that_went_before_it_was_sent_sends_nothing(): void {
		$graphic               = self::graphic( 'user:1', 0 );
		$this->graphics->files = array();
		ob_start();
		$sent = $this->own->send( $graphic );
		self::assertSame( '', ob_get_clean() );
		self::assertFalse( $sent );
	}

	public function test_another_shopper_finds_nothing(): void {
		$this->graphics->asking = GraphicOwner::signedIn( 2 );
		self::assertNull( $this->own->find( self::TOKEN ) );
		self::assertNull( $this->own->served( self::TOKEN ) );
	}

	public function test_a_visitor_with_no_session_finds_nothing(): void {
		$this->graphics->asking = null;
		self::assertNull( $this->own->find( self::TOKEN ) );
		self::assertNull( $this->graphics->asking, 'no session is started to ask' );
	}

	public function test_staff_find_any(): void {
		$this->graphics->asking = null;
		$this->graphics->staff  = true;
		self::assertSame( self::TOKEN, $this->own->find( self::TOKEN )?->token );
	}

	public function test_a_token_that_names_nothing_is_nothing(): void {
		$this->graphics->staff = true;
		self::assertNull( $this->own->find( str_repeat( 'f', 32 ) ) );
		self::assertNull( $this->own->find( '../' . self::TOKEN ) );
		$this->graphics->records['../x'] = self::graphic( 'user:1', 0, '../x' );
		self::assertNull( $this->own->find( '../x' ), 'what is not a token is never looked for' );
		self::assertFalse( $this->own->delete( '../x' ) );
	}

	public function test_a_file_that_is_gone_is_nothing(): void {
		$this->graphics->files = array();
		self::assertNull( $this->own->served( self::TOKEN ) );
	}

	public function test_its_owner_deletes_it_with_its_file(): void {
		self::assertTrue( $this->own->delete( self::TOKEN ) );
		self::assertSame( array(), $this->graphics->records );
		self::assertSame( array(), $this->graphics->files );
		self::assertFalse( $this->own->delete( self::TOKEN ), 'once' );
	}

	public function test_no_one_else_deletes_it_staff_included(): void {
		$this->graphics->asking = GraphicOwner::signedIn( 2 );
		$this->graphics->staff  = true;
		self::assertFalse( $this->own->delete( self::TOKEN ) );
		self::assertCount( 1, $this->graphics->records );
	}

	public function test_one_an_order_holds_is_not_deleted(): void {
		$this->keep( self::graphic( 'user:1', 7 ) );
		self::assertFalse( $this->own->delete( self::TOKEN ) );
		self::assertCount( 1, $this->graphics->files );
	}

	// #431 (D-4096): a graphic an order let go of, by its end or a refusal, stays on the shop's clock; the shopper's
	// Remove graphic or Use another image does not cut it short.
	public function test_one_an_order_let_go_of_is_not_deleted(): void {
		$held = self::graphic( 'user:1', 0 );
		$this->keep( new Graphic( $held->token, $held->owner, $held->type, $held->width, $held->height, $held->bytes, $held->uploaded, 0, array(), new DateTimeImmutable( '@1800086400' ) ) );
		self::assertFalse( $this->own->delete( self::TOKEN ) );
		self::assertCount( 1, $this->graphics->records );
		self::assertCount( 1, $this->graphics->files );
	}

	public function test_one_whose_file_stays_is_not_said_to_be_deleted_and_keeps_its_record(): void {
		$this->graphics->undeletable = array_keys( $this->graphics->files );
		self::assertFalse( $this->own->delete( self::TOKEN ) );
		self::assertCount( 1, $this->graphics->records );
	}

	// PERF-3 (D-2297): the builder shows the display copy, in its own type; the print file is what the plain address
	// serves, and stands in where no copy was saved.
	public function test_the_display_copy_is_served_where_it_is_asked_and_there(): void {
		$graphic = self::graphic( 'user:1', 0 );
		self::assertSame( array( $graphic->fileName(), 'image/png', 5 ), self::shown( $this->own->served( self::TOKEN, true ) ), 'no copy: the print file' );
		$this->graphics->files[ self::TOKEN . '-view.png' ] = 'png view';
		self::assertSame( array( self::TOKEN . '-view.png', 'image/png', 8 ), self::shown( $this->own->served( self::TOKEN, true ) ) );
		$this->graphics->files[ self::TOKEN . '-view.webp' ] = 'webp';
		self::assertSame( array( self::TOKEN . '-view.webp', 'image/webp', 4 ), self::shown( $this->own->served( self::TOKEN, true ) ) );
		self::assertSame( array( $graphic->fileName(), 'image/png', 5 ), self::shown( $this->own->served( self::TOKEN ) ), 'the print file, unasked' );
		ob_start();
		$sent = $this->own->send( $graphic, self::TOKEN . '-view.webp' );
		self::assertSame( 'webp', ob_get_clean() );
		self::assertTrue( $sent );
		ob_start();
		$sent = $this->own->send( $graphic, 'ffffffffffffffffffffffffffffffff.png' );
		self::assertSame( '', ob_get_clean(), 'a file not the graphic\'s is never sent' );
		self::assertFalse( $sent );
	}

	/**
	 * What `served()` found: the file, its type and its size.
	 *
	 * @param array{graphic: Graphic, size: int, file: string, type: string}|null $served What it found.
	 * @return array{string, string, int}
	 */
	private static function shown( ?array $served ): array {
		self::assertNotNull( $served );
		return array( $served['file'], $served['type'], $served['size'] );
	}

	private function keep( Graphic $graphic ): void {
		KeptGraphics::keep( $this->graphics, $graphic );
	}

	private static function graphic( string $owner, int $order, string $token = self::TOKEN ): Graphic {
		return KeptGraphics::png( $token, $owner, 10, 10, 5, order: $order );
	}
}

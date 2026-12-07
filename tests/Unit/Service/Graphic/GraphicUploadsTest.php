<?php
/**
 * GraphicUploads.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicHeader;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use PHPUnit\Framework\TestCase;

/**
 * An upload, from the file PHP received to a kept graphic (spec: Your own graphic, Uploads (A1)).
 */
final class GraphicUploadsTest extends TestCase {

	private InMemoryGraphics $graphics;

	private FakeClock $clock;

	private FakeQueue $queue;

	private GraphicUploads $uploads;

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
		$this->clock    = new FakeClock();
		$this->queue    = new FakeQueue();
		$this->uploads  = new GraphicUploads( $this->graphics, $this->graphics, $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics ), $this->clock, $this->queue );
	}

	public function test_a_graphic_is_re_encoded_under_a_token_and_recorded(): void {
		$this->graphics->saved = new GraphicHeader( GraphicType::Png, 300, 900 );
		$graphic               = $this->uploads->upload( '/tmp/php123', 5000 );
		self::assertTrue( GraphicToken::is( $graphic->token ) );
		self::assertSame( 'user:1', $graphic->owner );
		self::assertSame( GraphicType::Png, $graphic->type );
		self::assertSame( array( 300, 900 ), array( $graphic->width, $graphic->height ), 'the saved size, as the editor turned it' );
		self::assertSame( strlen( 'encoded /tmp/php123' ), $graphic->bytes, 'the saved file\'s size, not the upload\'s' );
		self::assertSame( $this->clock->now()->getTimestamp(), $graphic->uploaded->getTimestamp() );
		self::assertSame( 0, $graphic->order );
		self::assertSame( array( array( '/tmp/php123', '/private/' . $graphic->token . '.png', GraphicType::Png ) ), $this->graphics->encoded );
		self::assertSame( $graphic, $this->graphics->find( $graphic->token ) );
	}

	public function test_a_jpeg_is_kept_as_a_jpeg(): void {
		$this->graphics->header = new GraphicHeader( GraphicType::Jpeg, 10, 10 );
		$graphic                = $this->uploads->upload( '/tmp/php1', 10 );
		self::assertSame( GraphicType::Jpeg, $graphic->type );
		self::assertSame( $graphic->token . '.jpg', basename( $this->graphics->encoded[0][1] ) );
	}

	public function test_each_upload_has_a_token_of_its_own(): void {
		self::assertNotSame( $this->uploads->upload( '/tmp/a', 10 )->token, $this->uploads->upload( '/tmp/a', 10 )->token );
	}

	public function test_the_retentions_job_is_queued_daily_from_the_first(): void {
		$this->uploads->upload( '/tmp/a', 10 );
		self::assertSame( array( GraphicJobs::PURGE => array( $this->clock->timestamp() + 86400, 86400 ) ), $this->queue->recurring );
	}

	public function test_a_guest_is_given_a_session_to_own_it(): void {
		$this->graphics->asking = null;
		self::assertSame( GraphicOwner::session( 'started' )->key, $this->uploads->upload( '/tmp/a', 10 )->owner );
	}

	public function test_a_request_with_no_session_to_start_is_refused(): void {
		$this->graphics->asking    = null;
		$this->graphics->startable = false;
		$this->refused( UploadRefusal::NoSession, 10 );
	}

	public function test_an_empty_file_is_refused_unread(): void {
		$this->graphics->header = new GraphicHeader( null, 0, 0 );
		$this->refused( UploadRefusal::Missing, 0 );
		self::assertSame( 0, $this->graphics->headerReads, 'its header is not read' );
	}

	public function test_a_file_over_the_limit_is_refused(): void {
		$this->refused( UploadRefusal::Bytes, 10485761 );
	}

	public function test_a_file_that_is_neither_type_is_refused(): void {
		$this->graphics->header = new GraphicHeader( null, 0, 0 );
		$this->refused( UploadRefusal::Type, 10 );
	}

	public function test_a_header_claiming_too_many_pixels_is_refused_before_it_is_decoded(): void {
		$this->graphics->header = new GraphicHeader( GraphicType::Png, 20000, 20000 );
		$this->refused( UploadRefusal::Pixels, 10 );
	}

	public function test_an_image_the_editor_cant_save_leaves_nothing(): void {
		$this->graphics->saved = null;
		$this->refused( UploadRefusal::Unreadable, 10 );
		self::assertSame( array(), $this->graphics->files );
	}

	public function test_a_site_with_no_uploads_folder_is_refused(): void {
		$this->graphics->noFolder = true;
		$this->refused( UploadRefusal::Unreadable, 10 );
		self::assertSame( array(), $this->graphics->encoded, 'nothing is decoded where it could not be kept' );
	}

	public function test_a_record_that_fails_leaves_no_file(): void {
		$this->graphics->failAdd = true;
		$this->refused( UploadRefusal::Unreadable, 10 );
		self::assertSame( array(), $this->graphics->files );
		self::assertSame( array(), $this->queue->recurring );
	}

	public function test_a_sixth_replaces_the_oldest_unordered_one(): void {
		$kept = array();
		for ( $i = 0; $i < 5; ++$i ) {
			$kept[] = $this->uploads->upload( '/tmp/a', 10 );
			$this->clock->advance( 60 );
		}
		$this->graphics->records[ $kept[0]->token ] = self::ordered( $kept[0] );
		$sixth                                      = $this->uploads->upload( '/tmp/a', 10 );
		self::assertCount( 5, $this->graphics->records );
		self::assertNull( $this->graphics->find( $kept[1]->token ), 'the oldest no order holds is gone' );
		self::assertArrayNotHasKey( $kept[1]->fileName(), $this->graphics->files, 'with its file' );
		self::assertNotNull( $this->graphics->find( $kept[0]->token ), 'the one an order holds stays' );
		self::assertNotNull( $this->graphics->find( $sixth->token ) );
	}

	public function test_a_full_session_keeps_what_it_has_when_the_new_one_fails(): void {
		$this->graphics->settings = array( 'graphic_count' => 1 );
		$first                    = $this->uploads->upload( '/tmp/a', 10 );
		$this->graphics->saved    = null;
		$this->refused( UploadRefusal::Unreadable, 10 );
		self::assertSame( array( $first->token ), array_keys( $this->graphics->records ) );
	}

	public function test_a_session_whose_every_graphic_an_order_holds_is_refused(): void {
		$this->graphics->settings                   = array( 'graphic_count' => 1 );
		$first                                      = $this->uploads->upload( '/tmp/a', 10 );
		$this->graphics->records[ $first->token ]   = self::ordered( $first );
		$this->refused( UploadRefusal::Full, 10 );
		self::assertCount( 1, $this->graphics->encoded, 'nothing more is decoded' );
	}

	public function test_another_owners_graphics_take_no_room(): void {
		$this->graphics->settings = array( 'graphic_count' => 1 );
		$first                    = $this->uploads->upload( '/tmp/a', 10 );
		$this->graphics->asking   = GraphicOwner::signedIn( 2 );
		$this->uploads->upload( '/tmp/a', 10 );
		self::assertNotNull( $this->graphics->find( $first->token ) );
	}

	public function test_a_replaced_graphic_another_request_deleted_is_passed_over(): void {
		$this->graphics->settings = array( 'graphic_count' => 1 );
		$first                    = $this->uploads->upload( '/tmp/a', 10 );
		$racing                   = new class( $this->graphics, $first->token ) implements GraphicStore {

			public function __construct( private InMemoryGraphics $graphics, private string $gone ) {}

			public function add( Graphic $graphic ): void {
				$this->graphics->add( $graphic );
			}

			public function find( string $token ): ?Graphic {
				return $this->gone === $token ? null : $this->graphics->find( $token );
			}

			public function ofOwner( string $owner ): array {
				return $this->graphics->ofOwner( $owner );
			}

			public function page( int $from, int $size ): array {
				return $this->graphics->page( $from, $size );
			}

			public function remove( string $token ): void {
				throw new \LogicException( 'Nothing gone is removed.' );
			}
		};
		$uploads = new GraphicUploads( $racing, $this->graphics, $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $racing, $this->graphics ), $this->clock, $this->queue );
		$second  = $uploads->upload( '/tmp/a', 10 );
		self::assertNotNull( $this->graphics->find( $second->token ) );
		self::assertArrayHasKey( $first->fileName(), $this->graphics->files, 'nothing is deleted for a graphic already gone' );
	}

	private function refused( UploadRefusal $reason, int $bytes ): void {
		try {
			$this->uploads->upload( '/tmp/a', $bytes );
			self::fail( 'The upload was taken.' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( $reason, $refused->reason );
		}
	}

	private static function ordered( Graphic $graphic ): Graphic {
		return new Graphic( $graphic->token, $graphic->owner, $graphic->type, $graphic->width, $graphic->height, $graphic->bytes, $graphic->uploaded, 42 );
	}
}

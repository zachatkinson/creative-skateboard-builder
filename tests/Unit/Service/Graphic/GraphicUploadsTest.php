<?php
/**
 * GraphicUploads.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\EditorRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicHeader;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\GraphicPage;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Service\UploadRate;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryTally;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * An upload, from the file PHP received to a kept graphic (spec: Your own graphic, Uploads (A1)).
 */
final class GraphicUploadsTest extends TestCase {

	private InMemoryGraphics $graphics;

	private FakeClock $clock;

	private FakeQueue $queue;

	private GraphicUploads $uploads;

	private InMemoryTally $tally;

	private FakeLogger $logger;

	/** The kit whose switch is on. */
	private const KIT = 7;

	/** The address the uploads come from, as the rate limit counts it. */
	private const WHO = 'cb007109';

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
		$this->clock    = new FakeClock();
		$this->queue    = new FakeQueue();
		$this->tally    = new InMemoryTally();
		$this->logger   = new FakeLogger();
		$this->uploads  = $this->uploads( $this->graphics );
	}

	private function uploads( GraphicStore $store ): GraphicUploads {
		return new GraphicUploads( $store, $this->graphics, $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $store, $this->graphics, new FakeLogger() ), $this->clock, $this->queue, $this->graphics, new UploadRate( $this->tally, $this->clock ), $this->logger );
	}

	private function upload( string $path = '/tmp/a', int $bytes = 10, string $who = self::WHO ): Graphic {
		return $this->uploads->upload( $path, $bytes, self::KIT, $who );
	}

	public function test_a_graphic_is_re_encoded_under_a_token_and_recorded(): void {
		$this->graphics->saved = new GraphicHeader( GraphicType::Png, 300, 900 );
		$graphic               = $this->upload( '/tmp/php123', 5000 );
		self::assertTrue( GraphicToken::is( $graphic->token ) );
		self::assertSame( 'user:1', $graphic->owner );
		self::assertSame( GraphicType::Png, $graphic->type );
		self::assertSame( array( 300, 900 ), array( $graphic->width, $graphic->height ), 'the saved size, as the editor turned it' );
		self::assertSame( strlen( 'encoded /tmp/php123' ), $graphic->bytes, 'the saved file\'s size, not the upload\'s' );
		self::assertSame( $this->clock->now()->getTimestamp(), $graphic->uploaded->getTimestamp() );
		self::assertSame( 0, $graphic->order );
		self::assertSame( array( array( '/tmp/php123', '/private/' . $graphic->token . '.png', GraphicType::Png, array( 'image/webp' => '/private/' . $graphic->token . '-view.webp', 'image/png' => '/private/' . $graphic->token . '-view.png' ) ) ), $this->graphics->encoded );
		self::assertSame( $graphic, $this->graphics->find( $graphic->token ) );
	}

	// The lane audit of A4's fixes, minor 6 (D-2719): a file stored under a key another request then overwrote gives its
	// record the stem it was stored under, so the file is still found by it.
	public function test_a_graphic_stored_under_a_key_since_overwritten_keeps_that_stem_on_its_record(): void {
		$this->graphics->storedUnder = GraphicStem::of( str_repeat( 'd4', 16 ), str_repeat( 'b2', 32 ) );
		$graphic                     = $this->upload( '/tmp/php9', 10 );
		self::assertSame( array( $graphic->token => $this->graphics->storedUnder ), $this->graphics->kept );
	}

	// D-2726: the new token is said to be new before its files are stored, so no record is looked up for them.
	public function test_a_new_graphics_token_is_said_to_be_new_before_its_files_are_stored(): void {
		$graphic = $this->upload( '/tmp/php8', 10 );
		self::assertSame( array( $graphic->token ), $this->graphics->fresh );
		self::assertCount( 1, $this->graphics->encoded );
		self::assertSame( '/private/' . $graphic->token . '.png', $this->graphics->encoded[0][1] );
	}

	public function test_a_jpeg_is_kept_as_a_jpeg(): void {
		$this->graphics->header = new GraphicHeader( GraphicType::Jpeg, 10, 10 );
		$graphic                = $this->upload( '/tmp/php1', 10 );
		self::assertSame( GraphicType::Jpeg, $graphic->type );
		self::assertSame( $graphic->token . '.jpg', basename( $this->graphics->encoded[0][1] ) );
	}

	public function test_each_upload_has_a_token_of_its_own(): void {
		self::assertNotSame( $this->upload( '/tmp/a', 10 )->token, $this->upload( '/tmp/a', 10 )->token );
	}

	public function test_the_retentions_job_is_queued_daily_from_the_first(): void {
		$this->upload( '/tmp/a', 10 );
		self::assertSame( array( GraphicJobs::PURGE => array( $this->clock->timestamp() + 86400, 86400 ) ), $this->queue->recurring );
	}

	public function test_a_guest_is_given_a_session_to_own_it(): void {
		$this->graphics->asking = null;
		self::assertSame( GraphicOwner::session( 'started' )->key, $this->upload( '/tmp/a', 10 )->owner );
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

	// Audit #4, spec review S2 (D-2222): a file PHP refused as over the host's or the form's size comes with no path and
	// more bytes than any limit, and is refused for its size, not as missing, with nothing read.
	public function test_a_file_php_refused_for_its_size_is_too_large_and_unread(): void {
		$uploads = $this->uploads( $this->graphics );
		try {
			$uploads->upload( '', PHP_INT_MAX, self::KIT, self::WHO );
			self::fail( 'taken' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::Bytes, $refused->reason );
		}
		self::assertSame( 0, $this->graphics->headerReads, 'no header read for no file' );
		$this->graphics->header = new GraphicHeader( null, 0, 0 );
		try {
			$uploads->upload( '', 10, self::KIT, self::WHO );
			self::fail( 'taken' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::Type, $refused->reason );
		}
		self::assertSame( 0, $this->graphics->headerReads, 'nor for bytes with no path' );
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
		self::assertSame( array( array( 'level' => Logger::WARNING, 'message' => 'A shopper\'s graphic was refused: the image editor could not save it.', 'context' => array( 'type' => 'image/png' ) ) ), $this->logger->lines, 'said for the shop, by the type alone (audit #6, D-2224)' );
		self::assertSame( array( 'graphic_not_saved' => true ), $this->logger->keys, 'once an hour' );
	}

	// Audit UPD-6 (D-2277): the site's failures, no folder, no editor and no record, are the shop's, not the file's.
	public function test_a_site_with_no_uploads_folder_is_refused(): void {
		$this->graphics->noFolder = true;
		$this->refused( UploadRefusal::Unavailable, 10 );
		self::assertSame( array(), $this->graphics->encoded, 'nothing is decoded where it could not be kept' );
		self::assertSame( array( array( 'level' => Logger::ERROR, 'message' => 'A shopper\'s graphic was refused: the uploads folder could not be written.', 'context' => array( 'type' => 'image/png' ) ) ), $this->logger->lines );
		self::assertSame( array( 'graphic_no_folder' => true ), $this->logger->keys );
	}

	// #294 (D-2731): no editor saves the type, so trying again won't help: refused with a code of its own, not as the
	// shop unable to take one now.
	public function test_a_site_with_no_image_editor_for_the_type_is_refused_before_it_is_decoded(): void {
		$this->graphics->editable = false;
		try {
			$this->uploads->upload( '/tmp/a', 10, self::KIT, self::WHO );
			self::fail( 'The upload was taken.' );
		} catch ( EditorRefused $refused ) {
			self::assertSame( 'cbuild_graphic_no_editor', $refused->getMessage() );
		}
		self::assertSame( array(), $this->graphics->encoded );
		self::assertSame( array(), $this->graphics->files );
		self::assertSame( array( array( 'level' => Logger::ERROR, 'message' => 'A shopper\'s graphic was refused: no image editor on the site can save its type.', 'context' => array( 'type' => 'image/png' ) ) ), $this->logger->lines );
		self::assertSame( array( 'graphic_no_editor' => true ), $this->logger->keys );
	}

	public function test_a_record_that_fails_leaves_no_file(): void {
		$this->graphics->failAdd = true;
		$this->refused( UploadRefusal::Unavailable, 10 );
		self::assertSame( array(), $this->graphics->files );
		self::assertSame( array(), $this->queue->recurring );
		self::assertSame( array( array( 'level' => Logger::ERROR, 'message' => 'A shopper\'s graphic was refused: its record could not be kept.', 'context' => array( 'type' => 'image/png' ) ) ), $this->logger->lines );
		self::assertSame( array( 'graphic_not_recorded' => true ), $this->logger->keys );
	}

	public function test_a_graphic_kept_says_nothing_in_the_log(): void {
		$this->upload();
		self::assertSame( array(), $this->logger->lines );
	}

	public function test_a_sixth_replaces_the_oldest_unordered_one(): void {
		$kept = array();
		for ( $i = 0; $i < 5; ++$i ) {
			$kept[] = $this->upload( '/tmp/a', 10 );
			$this->clock->advance( 60 );
		}
		$this->graphics->records[ $kept[0]->token ] = self::ordered( $kept[0] );
		$sixth                                      = $this->upload( '/tmp/a', 10 );
		self::assertCount( 5, $this->graphics->records );
		self::assertNull( $this->graphics->find( $kept[1]->token ), 'the oldest no order holds is gone' );
		self::assertArrayNotHasKey( $kept[1]->fileName(), $this->graphics->files, 'with its file' );
		self::assertNotNull( $this->graphics->find( $kept[0]->token ), 'the one an order holds stays' );
		self::assertNotNull( $this->graphics->find( $sixth->token ) );
	}

	// The lane audit's should-fix 10 (D-2745): a graphic a build the shopper saved holds is never the one replaced;
	// the oldest no order or saved build holds is.
	public function test_a_graphic_a_saved_build_holds_is_never_the_one_replaced(): void {
		$saved                  = new InMemorySavedBuilds();
		$plain                  = $this->uploads;
		$this->uploads          = $this->uploads->withSaved( $saved );
		self::assertNotSame( $plain, $this->uploads, 'a copy' );
		$this->graphics->asking = GraphicOwner::signedIn( 5 );
		$kept                   = array();
		for ( $i = 0; $i < 5; ++$i ) {
			$kept[] = $this->upload( '/tmp/a', 10 );
			$this->clock->advance( 60 );
		}
		$saved->put( self::saving( $kept[0]->token ) );
		$sixth = $this->upload( '/tmp/a', 10 );
		self::assertNotNull( $this->graphics->find( $kept[0]->token ), 'the one a saved build holds stays' );
		self::assertNull( $this->graphics->find( $kept[1]->token ), 'the oldest nothing holds is gone' );
		self::assertNotNull( $this->graphics->find( $sixth->token ) );
		self::assertCount( 5, $this->graphics->records );
	}

	public function test_a_shopper_whose_every_graphic_a_saved_build_or_an_order_holds_is_refused_at_the_limit(): void {
		$saved                    = new InMemorySavedBuilds();
		$this->uploads            = $this->uploads->withSaved( $saved );
		$this->graphics->asking   = GraphicOwner::signedIn( 5 );
		$this->graphics->settings = array( 'graphic_count' => 2 );
		$first                    = $this->upload( '/tmp/a', 10 );
		$second                   = $this->upload( '/tmp/a', 10 );
		$saved->put( self::saving( $first->token ) );
		$this->graphics->records[ $second->token ] = self::ordered( $second );
		$this->refused( UploadRefusal::Full, 10 );
		self::assertCount( 2, $this->graphics->records, 'nothing is deleted' );
		self::assertCount( 2, $this->graphics->encoded, 'nothing more is decoded' );
	}

	// The release audit's P-1 (D-2833): a graphic a line of the shopper's cart carries is never the one replaced, a
	// visitor's as an account's; the oldest that no order, saved build or line holds is.
	public function test_a_graphic_the_cart_holds_is_never_the_one_replaced(): void {
		$plain         = $this->uploads;
		$this->uploads = $this->uploads->withCarted( $this->graphics );
		self::assertNotSame( $plain, $this->uploads, 'a copy' );
		$kept = array();
		for ( $i = 0; $i < 5; ++$i ) {
			$kept[] = $this->upload( '/tmp/a', 10 );
			$this->clock->advance( 60 );
		}
		$this->graphics->carted = array( $kept[0]->token, 'cccccccccccccccccccccccccccccccc' );
		$sixth                  = $this->upload( '/tmp/a', 10 );
		self::assertNotNull( $this->graphics->find( $kept[0]->token ), 'the one a line of the cart holds stays' );
		self::assertNull( $this->graphics->find( $kept[1]->token ), 'the oldest nothing holds is gone' );
		self::assertNotNull( $this->graphics->find( $sixth->token ) );
		self::assertCount( 5, $this->graphics->records );
		$this->clock->advance( 60 );
		$plain->upload( '/tmp/a', 10, self::KIT, self::WHO );
		self::assertNull( $this->graphics->find( $kept[0]->token ), 'the uploads it was copied from read no cart, as 1.9.0' );
	}

	public function test_a_shopper_whose_every_graphic_the_cart_a_saved_build_or_an_order_holds_is_refused_at_the_limit(): void {
		$saved                    = new InMemorySavedBuilds();
		$this->uploads            = $this->uploads->withSaved( $saved )->withCarted( $this->graphics );
		$this->graphics->asking   = GraphicOwner::signedIn( 5 );
		$this->graphics->settings = array( 'graphic_count' => 3 );
		$first                    = $this->upload( '/tmp/a', 10 );
		$second                   = $this->upload( '/tmp/a', 10 );
		$third                    = $this->upload( '/tmp/a', 10 );
		$saved->put( self::saving( $first->token ) );
		$this->graphics->records[ $second->token ] = self::ordered( $second );
		$this->graphics->carted                    = array( $third->token );
		$this->refused( UploadRefusal::Full, 10 );
		self::assertCount( 3, $this->graphics->records, 'nothing is deleted' );
		self::assertCount( 3, $this->graphics->encoded, 'nothing more is decoded' );
		$this->graphics->carted = array();
		$fourth                 = $this->upload( '/tmp/a', 10 );
		self::assertNull( $this->graphics->find( $third->token ), 'out of the cart, it is the one replaced' );
		self::assertNotNull( $this->graphics->find( $first->token ), 'the saved build\'s stays' );
		self::assertNotNull( $this->graphics->find( $fourth->token ) );
	}

	// The lane audit's should-fix 7 (D-2745): a sign-in carries a guest's graphics whatever the count, deleting none;
	// the next upload frees enough of the oldest free ones to bring the shopper back under it.
	public function test_an_upload_past_the_count_a_sign_in_carried_frees_enough_to_be_back_under_it(): void {
		$kept = array();
		for ( $i = 0; $i < 7; ++$i ) {
			$kept[] = $this->upload( '/tmp/a', 10 );
			$this->clock->advance( 60 );
			$this->graphics->settings = array( 'graphic_count' => 20 );
		}
		$this->graphics->settings = array( 'graphic_count' => 5 );
		$eighth                   = $this->upload( '/tmp/a', 10 );
		self::assertCount( 5, $this->graphics->records );
		foreach ( array( 0, 1, 2 ) as $gone ) {
			self::assertNull( $this->graphics->find( $kept[ $gone ]->token ), (string) $gone );
			self::assertArrayNotHasKey( $kept[ $gone ]->fileName(), $this->graphics->files, 'with its file' );
		}
		self::assertNotNull( $this->graphics->find( $kept[3]->token ) );
		self::assertNotNull( $this->graphics->find( $eighth->token ) );
	}

	public function test_a_full_session_keeps_what_it_has_when_the_new_one_fails(): void {
		$this->graphics->settings = array( 'graphic_count' => 1 );
		$first                    = $this->upload( '/tmp/a', 10 );
		$this->graphics->saved    = null;
		$this->refused( UploadRefusal::Unreadable, 10 );
		self::assertSame( array( $first->token ), array_keys( $this->graphics->records ) );
	}

	public function test_a_session_whose_every_graphic_an_order_holds_is_refused(): void {
		$this->graphics->settings                   = array( 'graphic_count' => 1 );
		$first                                      = $this->upload( '/tmp/a', 10 );
		$this->graphics->records[ $first->token ]   = self::ordered( $first );
		$this->refused( UploadRefusal::Full, 10 );
		self::assertCount( 1, $this->graphics->encoded, 'nothing more is decoded' );
	}

	public function test_another_owners_graphics_take_no_room(): void {
		$this->graphics->settings = array( 'graphic_count' => 1 );
		$first                    = $this->upload( '/tmp/a', 10 );
		$this->graphics->asking   = GraphicOwner::signedIn( 2 );
		$this->upload( '/tmp/a', 10 );
		self::assertNotNull( $this->graphics->find( $first->token ) );
	}

	public function test_a_replaced_graphic_another_request_deleted_is_passed_over(): void {
		$this->graphics->settings = array( 'graphic_count' => 1 );
		$first                    = $this->upload( '/tmp/a', 10 );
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

			public function unordered(): int {
				return $this->graphics->unordered();
			}

			public function page( int $from, int $size ): GraphicPage {
				return $this->graphics->page( $from, $size );
			}

			public function discard( int $id ): void {
				$this->graphics->discard( $id );
			}

			public function recorded( array $tokens ): array {
				return $this->graphics->recorded( $tokens );
			}

			public function remove( string $token ): void {
				throw new \LogicException( 'Nothing gone is removed.' );
			}
		};
		$second = $this->uploads( $racing )->upload( '/tmp/a', 10, self::KIT, self::WHO );
		self::assertNotNull( $this->graphics->find( $second->token ) );
		self::assertArrayHasKey( $first->fileName(), $this->graphics->files, 'nothing is deleted for a graphic already gone' );
	}

	// COH-A1 (D-2296): the upload writes its file under the one name every other path finds it by, and the display copy
	// under the names `Graphic` gives it.
	public function test_the_files_written_are_named_as_the_graphic_names_them(): void {
		$graphic = $this->upload( '/tmp/php123', 5000 );
		self::assertSame( '/private/' . $graphic->fileName(), $this->graphics->encoded[0][1] );
		self::assertSame( array_map( static fn( string $name ): string => '/private/' . $name, $graphic->views() ), $this->graphics->encoded[0][3] );
	}

	// PERF-3 (D-2297): a display copy is saved beside the print file and goes with it, whichever path deletes it.
	public function test_a_display_copy_is_saved_beside_it_and_goes_with_it(): void {
		$graphic = $this->upload( '/tmp/php123', 5000 );
		self::assertSame( array( $graphic->fileName(), $graphic->token . '-view.webp' ), array_keys( $this->graphics->files ) );
		( new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ) )->remove( $graphic );
		self::assertSame( array(), $this->graphics->files );
		self::assertNull( $this->graphics->find( $graphic->token ) );
	}

	// PERF-3 (D-2297): where the editor writes no WebP, the copy is the print file's own type.
	public function test_without_webp_the_display_copy_is_the_print_files_type(): void {
		$this->graphics->webp   = false;
		$this->graphics->header = new GraphicHeader( GraphicType::Jpeg, 10, 10 );
		$this->graphics->saved  = new GraphicHeader( GraphicType::Jpeg, 10, 10 );
		$graphic                = $this->upload( '/tmp/php123', 5000 );
		self::assertSame( array( $graphic->fileName(), $graphic->token . '-view.jpg' ), array_keys( $this->graphics->files ) );
	}

	// SEC-4 (D-2298): a re-encode can be larger than the file sent, 3.2 times for a noisy JPEG at 92. One saved past the
	// shop's byte limit is refused and deleted, so the site's count times that limit bounds the folder.
	public function test_a_file_saved_past_the_byte_limit_is_refused_and_leaves_nothing(): void {
		$this->graphics->savedSize = 10485761;
		$this->refused( UploadRefusal::Saved, 5000 );
		self::assertSame( array(), $this->graphics->files, 'neither the file nor its copy is kept' );
		self::assertSame( array(), $this->graphics->records );
		$this->graphics->savedSize = 10485760;
		$this->upload( '/tmp/a', 5000 );
		self::assertCount( 1, $this->graphics->records, 'at the limit it is kept' );
	}

	// SEC-4 (D-2298): uploads sent together all pass the site's count before any is added. Each is counted again once it
	// is added, and one that finds the site past its count takes itself back out, so none is kept past it.
	public function test_uploads_that_pass_the_count_together_keep_none_past_it(): void {
		$this->graphics->settings = array( 'graphic_site_count' => 10 );
		for ( $i = 0; $i < 9; ++$i ) {
			$this->graphics->add( new Graphic( sprintf( '%032x', $i + 1 ), 'user:' . ( 100 + $i ), GraphicType::Png, 1, 1, 1, $this->clock->now(), 0 ) );
		}
		$racing = new class( $this->graphics ) implements GraphicStore {

			public function __construct( private InMemoryGraphics $graphics ) {}

			public function add( Graphic $graphic ): void {
				// Another request's upload, added while this one was saved.
				$this->graphics->add( new Graphic( 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee', 'user:98', GraphicType::Png, 1, 1, 1, $graphic->uploaded, 0 ) );
				$this->graphics->add( $graphic );
			}

			public function find( string $token ): ?Graphic {
				return $this->graphics->find( $token );
			}

			public function ofOwner( string $owner ): array {
				return $this->graphics->ofOwner( $owner );
			}

			public function unordered(): int {
				return $this->graphics->unordered();
			}

			public function page( int $from, int $size ): GraphicPage {
				return $this->graphics->page( $from, $size );
			}

			public function discard( int $id ): void {
				$this->graphics->discard( $id );
			}

			public function recorded( array $tokens ): array {
				return $this->graphics->recorded( $tokens );
			}

			public function remove( string $token ): void {
				$this->graphics->remove( $token );
			}
		};
		try {
			$this->uploads( $racing )->upload( '/tmp/a', 10, self::KIT, self::WHO );
			self::fail( 'The upload was taken past the site\'s count.' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::SiteFull, $refused->reason );
		}
		self::assertSame( 10, $this->graphics->unordered(), 'the other request\'s is kept, and this one is not' );
		self::assertSame( array( array( 'level' => Logger::ERROR, 'message' => 'A shopper\'s graphic was refused: the site keeps as many graphics no order holds as Graphics the site keeps allows.', 'context' => array( 'held' => 11, 'limit' => 10 ) ) ), $this->logger->lines, 'said where the count passes it as the upload is counted again (#297, D-2732)' );
		self::assertSame( array(), $this->graphics->files, 'with its files' );
	}

	private function refused( UploadRefusal $reason, int $bytes, int $kit = self::KIT, string $who = self::WHO ): GraphicRefused {
		try {
			$this->uploads->upload( '/tmp/a', $bytes, $kit, $who );
			self::fail( 'The upload was taken.' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( $reason, $refused->reason );
			return $refused;
		}
	}

	public function test_a_kit_whose_switch_is_off_takes_no_upload_and_starts_no_session(): void {
		$this->graphics->asking = null;
		$this->refused( UploadRefusal::Off, 10, 8 );
		self::assertNull( $this->graphics->asking, 'no session is started for it' );
		self::assertSame( array(), $this->tally->counts, 'nor is it counted' );
		self::assertSame( array(), $this->graphics->encoded );
	}

	public function test_one_address_past_its_hourly_uploads_is_refused_whatever_its_sessions(): void {
		$this->graphics->settings = array( 'graphic_hourly' => 3 );
		for ( $i = 0; $i < 3; ++$i ) {
			// A request with no cookie: a new session each time, so the session's count never binds.
			$this->graphics->asking = null;
			$this->upload();
		}
		$this->clock->advance( 600 );
		$this->graphics->asking = null;
		$refused                = $this->refused( UploadRefusal::Hourly, 10 );
		self::assertSame( 3600 - ( $this->clock->timestamp() % 3600 ), $refused->wait, 'told to wait for the hour to end' );
		self::assertGreaterThan( 0, $refused->wait );
		self::assertNull( $this->graphics->asking, 'no session is started for a refused upload' );
		self::assertCount( 3, $this->graphics->records );
		self::assertSame( 0, $this->refused( UploadRefusal::Off, 10, 8 )->wait, 'a refusal waiting won\'t help says no wait' );
		$this->upload( '/tmp/a', 10, 'another' );
		self::assertCount( 4, $this->graphics->records, 'another address is counted apart' );
		self::assertSame( array( 3600 ), array_values( array_unique( $this->tally->kept ) ), 'each count lasts the hour' );
	}

	public function test_the_next_hour_counts_again(): void {
		$this->graphics->settings = array( 'graphic_hourly' => 1 );
		$this->upload();
		$this->refused( UploadRefusal::Hourly, 10 );
		$this->clock->advance( 3599 );
		self::assertSame( 1, $this->refused( UploadRefusal::Hourly, 10 )->wait, 'the last second of the hour' );
		$this->clock->advance( 1 );
		$this->upload();
		self::assertCount( 2, $this->graphics->records );
	}

	public function test_a_full_site_refuses_an_upload_that_replaces_none(): void {
		$this->graphics->settings = array( 'graphic_site_count' => 10, 'graphic_count' => 1 );
		for ( $i = 0; $i < 9; ++$i ) {
			$this->graphics->asking = GraphicOwner::signedIn( 100 + $i );
			$this->upload( '/tmp/a', 10, 'who' . $i );
		}
		$this->graphics->records['ffffffffffffffffffffffffffffffff'] = self::ordered( new Graphic( 'ffffffffffffffffffffffffffffffff', 'user:99', GraphicType::Png, 1, 1, 1, $this->clock->now(), 0 ) );
		$this->graphics->asking = GraphicOwner::signedIn( 1 );
		$tenth                  = $this->upload( '/tmp/a', 10, 'who9' );
		self::assertCount( 11, $this->graphics->records, 'one an order holds takes no room' );
		$this->graphics->asking = GraphicOwner::signedIn( 2 );
		// A deactivation cancelled the job.
		$this->queue->recurring = array();
		$this->queue->pending   = array();
		$this->logger->lines = array();
		$this->refused( UploadRefusal::SiteFull, 10, self::KIT, 'who10' );
		// Cowork's 1.9.0 review, #297 (D-2732): the shop is told, once an hour, with the count and the limit.
		$full = array(
			'level'   => Logger::ERROR,
			'message' => 'A shopper\'s graphic was refused: the site keeps as many graphics no order holds as Graphics the site keeps allows.',
			'context' => array(
				'held'  => 10,
				'limit' => 10,
			),
		);
		self::assertSame( array( $full ), $this->logger->lines );
		self::assertTrue( $this->logger->keys['graphic_site_full'] ?? false, 'once an hour' );
		self::assertSame( array( GraphicJobs::PURGE => array( $this->clock->timestamp() + 86400, 86400 ) ), $this->queue->recurring, 'the job that empties it, which a deactivation may have cancelled (UPD-1, D-2274)' );
		self::assertCount( 11, $this->graphics->records );
		self::assertCount( 10, $this->graphics->encoded, 'nothing more is decoded' );
		$this->graphics->asking = GraphicOwner::signedIn( 1 );
		$again                  = $this->upload( '/tmp/a', 10, 'who11' );
		self::assertNull( $this->graphics->find( $tenth->token ), 'one that replaces the shopper\'s own still comes' );
		self::assertNotNull( $this->graphics->find( $again->token ) );
	}

	private static function saving( string $token ): SavedBuild {
		$at = new DateTimeImmutable( '2026-12-06', new DateTimeZone( 'UTC' ) );
		return new SavedBuild( '1b6a9c3e-0f5d-4c1e-9a2b-3c4d5e6f7a8b', 5, self::KIT, array(), false, 'Mine', $at, $at, null, new SavedArt( $token, '0,0,215900,0' ) );
	}

	private static function ordered( Graphic $graphic ): Graphic {
		return new Graphic( $graphic->token, $graphic->owner, $graphic->type, $graphic->width, $graphic->height, $graphic->bytes, $graphic->uploaded, 42 );
	}
}

<?php
/**
 * A photo's reading, kept for as long as its file is the same.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Adapter\PhotoReading;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): what is read of a photo is kept 30 days against its file and the file's time, and that it was seen
 * an hour, with or without a file; a reading is primed in one query, or none under a persistent cache. The shims stand
 * in for the transients, the attachment's file and address; the integration suite's PartColoursTest and
 * WheelPacksTest read real uploads.
 */
#[CoversClass( PhotoReading::class )]
final class PhotoReadingKeptTest extends TestCase {

	private const KIND = 'part_colour_';

	private string $file = '';

	protected function setUp(): void {
		$this->file = (string) tempnam( sys_get_temp_dir(), 'cbuild-reading' );
		$image      = imagecreatetruecolor( 2, 1 );
		self::assertNotFalse( $image );
		imagejpeg( $image, $this->file );
		touch( $this->file, 1_700_000_000 );
		clearstatcache();
		$GLOBALS['cbuild_test_attached_files'][7]  = $this->file;
		$GLOBALS['cbuild_test_attachment_meta'][7] = array(
			'width'  => 2,
			'height' => 1,
		);
	}

	protected function tearDown(): void {
		if ( is_file( $this->file ) ) {
			unlink( $this->file );
		}
		unset(
			$GLOBALS['cbuild_test_attached_files'],
			$GLOBALS['cbuild_test_attachment_meta'],
			$GLOBALS['cbuild_test_transients'],
			$GLOBALS['cbuild_test_transient_ttls'],
			$GLOBALS['cbuild_test_image_urls'],
			$GLOBALS['cbuild_test_image_url_sizes'],
			$GLOBALS['cbuild_test_object_cache'],
			$GLOBALS['cbuild_test_primed'],
			$GLOBALS['cbuild_test_primed_options'],
			$GLOBALS['cbuild_test_mimes_read']
		);
	}

	/**
	 * A reader that answers without sampling the file, and counts how often it is asked.
	 *
	 * @param int $asked How often it was asked.
	 */
	private static function reader( int &$asked ): Closure {
		return static function ( int $width, int $height ) use ( &$asked ): array {
			++$asked;
			return array( 'sides' => $width . 'x' . $height );
		};
	}

	public function test_a_photo_is_read_once_and_kept_against_its_file_and_its_time(): void {
		$GLOBALS['cbuild_test_image_urls'][7] = 'https://shop.test/part.jpg';
		$asked                                = 0;
		$reading                              = new PhotoReading( array() );

		$read = $reading->read( self::KIND, 7, self::reader( $asked ) );

		self::assertSame(
			array(
				'url'    => 'https://shop.test/part.jpg',
				'answer' => array( 'sides' => '2x1' ),
			),
			$read
		);
		self::assertSame( array( 'medium_large' ), $GLOBALS['cbuild_test_image_url_sizes'] );
		self::assertSame(
			array(
				'cbuild_part_colour_7'      => array(
					'file'   => $this->file,
					'at'     => 1_700_000_000,
					'reader' => 2,
					'answer' => array( 'sides' => '2x1' ),
				),
				'cbuild_part_colour_seen_7' => array(
					'file'   => $this->file,
					'at'     => 1_700_000_000,
					'reader' => 2,
					'url'    => 'https://shop.test/part.jpg',
					'answer' => array( 'sides' => '2x1' ),
				),
			),
			$GLOBALS['cbuild_test_transients']
		);
		self::assertSame(
			array(
				'cbuild_part_colour_7'      => 30 * 86400,
				'cbuild_part_colour_seen_7' => 3600,
			),
			$GLOBALS['cbuild_test_transient_ttls']
		);

		self::assertSame( $read, $reading->read( self::KIND, 7, self::reader( $asked ) ), 'seen' );
		unset( $GLOBALS['cbuild_test_transients']['cbuild_part_colour_seen_7'] );
		unset( $GLOBALS['cbuild_test_image_urls'][7] );
		self::assertSame(
			array(
				'url'    => null,
				'answer' => array( 'sides' => '2x1' ),
			),
			$reading->read( self::KIND, 7, self::reader( $asked ) ),
			'no longer seen, the reading is kept, and an attachment with no address has none'
		);
		self::assertSame( 1, $asked, 'read once' );
		self::assertSame( 'cbuild_part_colour_7', array_key_first( $GLOBALS['cbuild_test_transients'] ) );
	}

	public function test_a_kept_reading_for_another_file_or_another_time_or_with_no_answer_is_read_again(): void {
		$asked   = 0;
		$reading = new PhotoReading( array() );
		$kept    = array(
			'file'   => $this->file,
			'at'     => 1_700_000_000,
			'reader' => 2,
			'answer' => array( 'sides' => 'kept' ),
		);
		$stale   = array(
			'another file'                => array( 'file' => $this->file . '.old' ) + $kept,
			'another time'                => array( 'at' => 1_600_000_000 ) + $kept,
			'no answer'                   => array( 'answer' => 'kept' ) + $kept,
			'none'                        => 'kept',
			'an older reader\'s (#259)'   => array( 'reader' => 1 ) + $kept,
			'a later reader\'s'           => array( 'reader' => 3 ) + $kept,
			'1.8.0\'s, naming no reader'  => array_diff_key( $kept, array( 'reader' => true ) ),
			'a reader named in text'      => array( 'reader' => '2' ) + $kept,
		);
		foreach ( $stale as $what => $value ) {
			$GLOBALS['cbuild_test_transients'] = array( 'cbuild_part_colour_7' => $value );
			self::assertSame( array( 'sides' => '2x1' ), $reading->read( self::KIND, 7, self::reader( $asked ) )['answer'] ?? null, $what );
			self::assertSame( 2, $GLOBALS['cbuild_test_transients']['cbuild_part_colour_7']['reader'] ?? null, $what . ': kept again by this reader' );
		}
		self::assertSame( count( $stale ), $asked );
		$GLOBALS['cbuild_test_transients'] = array( 'cbuild_part_colour_7' => $kept );
		self::assertSame( array( 'sides' => 'kept' ), $reading->read( self::KIND, 7, self::reader( $asked ) )['answer'] ?? null );
		self::assertSame( count( $stale ), $asked );
	}

	public function test_a_reading_1_8_0_kept_naming_no_reader_stands_for_a_kind_whose_reader_is_the_first(): void {
		// #259 (D-2191): a kind whose reader is still the first keeps what 1.8.0 read. From 1.9.0 every kind's reader is
		// the second (#255, #266), so a kind of no reader's stands for one.
		$asked = 0;
		$kept  = array(
			'file'   => $this->file,
			'at'     => 1_700_000_000,
			'answer' => array( 'sides' => 'kept' ),
		);
		$GLOBALS['cbuild_test_transients'] = array( 'cbuild_another_7' => $kept );
		self::assertSame( array( 'sides' => 'kept' ), ( new PhotoReading( array() ) )->read( 'another_', 7, self::reader( $asked ) )['answer'] ?? null );
		self::assertSame( 0, $asked );
		self::assertSame( 1, $GLOBALS['cbuild_test_transients']['cbuild_another_seen_7']['reader'] ?? null, 'seen by the first reader' );
	}

	public function test_a_photo_with_no_file_is_refused_and_seen_so_for_an_hour(): void {
		unset( $GLOBALS['cbuild_test_attached_files'][7] );
		$asked   = 0;
		$log     = new FakeLogger();
		$reading = new PhotoReading( array(), $log );

		$read = $reading->read( self::KIND, 7, self::reader( $asked ) );

		self::assertSame(
			array(
				'url'    => null,
				'answer' => array( 'refused' => PhotoReading::MISSING ),
			),
			$read
		);
		self::assertSame( 'A part photo was not read for the 3D view: it has no file this site can read.', $log->lines[0]['message'] );
		self::assertSame(
			array(
				'refused'    => PhotoReading::MISSING,
				'read'       => 'part_colour',
				'attachment' => 7,
				'pixels'     => 0,
			),
			$log->lines[0]['context'],
			'no file, no pixels'
		);
		// That it was said is kept for the month under the name a read answer has (ALL-E6, D-3026).
		self::assertSame(
			array(
				'cbuild_part_colour_7'      => array(
					'file'   => null,
					'reader' => 2,
					'answer' => array( 'refused' => PhotoReading::MISSING ),
				),
				'cbuild_part_colour_seen_7' => array(
					'file'   => null,
					'reader' => 2,
					'url'    => null,
					'answer' => array( 'refused' => PhotoReading::MISSING ),
				),
			),
			$GLOBALS['cbuild_test_transients']
		);
		self::assertSame(
			array(
				'cbuild_part_colour_7'      => 30 * 86400,
				'cbuild_part_colour_seen_7' => 3600,
			),
			$GLOBALS['cbuild_test_transient_ttls']
		);
		self::assertSame( $read, $reading->read( self::KIND, 7, self::reader( $asked ) ), 'seen, with no file' );
		self::assertCount( 1, $log->lines, 'and not refused again' );
		self::assertSame( 0, $asked );
	}

	// The release audit's ALL-E6 (D-3026): the hour's answer lapses, the photo still has no file, and it is not logged
	// again; what is kept under the name is taken as that mark only where it says no file.
	public function test_a_photo_still_missing_after_the_hour_is_refused_again_and_logged_once(): void {
		unset( $GLOBALS['cbuild_test_attached_files'][7] );
		$asked   = 0;
		$log     = new FakeLogger();
		$reading = new PhotoReading( array(), $log );
		$read    = $reading->read( self::KIND, 7, self::reader( $asked ) );
		unset( $GLOBALS['cbuild_test_transients']['cbuild_part_colour_seen_7'], $GLOBALS['cbuild_test_transient_ttls'] );

		self::assertSame( $read, $reading->read( self::KIND, 7, self::reader( $asked ) ), 'looked for again' );
		self::assertCount( 1, $log->lines, 'logged once' );
		self::assertSame( array( 'cbuild_part_colour_seen_7' => 3600 ), $GLOBALS['cbuild_test_transient_ttls'], 'seen for the hour again, the mark not written again' );

		// An answer read from a file that is gone since is no mark that it was said: it is said, and the mark kept.
		foreach ( array( array( 'file' => '/gone.jpg', 'answer' => array( 'sides' => '2x1' ) ), array( 'answer' => array( 'refused' => PhotoReading::MISSING ) ), 'kept' ) as $at => $kept ) {
			$GLOBALS['cbuild_test_transients'] = array( 'cbuild_part_colour_7' => $kept );
			self::assertSame( $read, $reading->read( self::KIND, 7, self::reader( $asked ) ) );
			self::assertCount( 2 + $at, $log->lines, 'said for what was kept: ' . $at );
			self::assertNull( $GLOBALS['cbuild_test_transients']['cbuild_part_colour_7']['file'] );
		}
		self::assertSame( 0, $asked );
	}

	public function test_no_attachment_is_no_reading(): void {
		$asked = 0;
		self::assertNull( ( new PhotoReading( array() ) )->read( self::KIND, 0, self::reader( $asked ) ) );
		self::assertNull( ( new PhotoReading( array() ) )->read( self::KIND, -1, self::reader( $asked ) ) );
		self::assertArrayNotHasKey( 'cbuild_test_transients', $GLOBALS );
		$GLOBALS['cbuild_test_attached_files'][1]  = $this->file;
		$GLOBALS['cbuild_test_attachment_meta'][1] = $GLOBALS['cbuild_test_attachment_meta'][7];
		self::assertSame( array( 'sides' => '2x1' ), ( new PhotoReading( array() ) )->read( self::KIND, 1, self::reader( $asked ) )['answer'] ?? null, 'the first attachment' );
	}

	public function test_what_was_seen_stands_while_its_file_is_the_same(): void {
		$asked   = 0;
		$reading = new PhotoReading( array() );
		$seen    = array(
			'file'   => $this->file,
			'at'     => 1_700_000_000,
			'reader' => 2,
			'url'    => 'https://shop.test/seen.jpg',
			'answer' => array( 'sides' => 'seen' ),
		);
		$GLOBALS['cbuild_test_transients']['cbuild_part_colour_seen_7'] = $seen;
		self::assertSame(
			array(
				'url'    => 'https://shop.test/seen.jpg',
				'answer' => array( 'sides' => 'seen' ),
			),
			$reading->read( self::KIND, 7, self::reader( $asked ) )
		);
		$GLOBALS['cbuild_test_transients']['cbuild_part_colour_seen_7'] = array( 'url' => 5 ) + $seen;
		self::assertSame(
			array(
				'url'    => null,
				'answer' => array( 'sides' => 'seen' ),
			),
			$reading->read( self::KIND, 7, self::reader( $asked ) ),
			'an address that is no text is none'
		);
		self::assertSame( 0, $asked );

		$unseen = array(
			'another time'     => array( 'at' => 1 ) + $seen,
			'no time'          => array_diff_key( $seen, array( 'at' => true ) ),
			'a file now gone'  => array( 'file' => $this->file . '.gone' ) + $seen,
			'a file of no name' => array( 'file' => 7 ) + $seen,
			'no file said'     => array_diff_key( $seen, array( 'file' => true ) ),
			'no answer'        => array_diff_key( $seen, array( 'answer' => true ) ),
			'an answer of none' => array( 'answer' => 'seen' ) + $seen,
			'nothing'          => 'seen',
			'by an older reader (#259)' => array( 'reader' => 1 ) + $seen,
			'by 1.8.0, naming none'     => array_diff_key( $seen, array( 'reader' => true ) ),
		);
		foreach ( $unseen as $what => $value ) {
			$GLOBALS['cbuild_test_transients'] = array( 'cbuild_part_colour_seen_7' => $value );
			self::assertSame( array( 'sides' => '2x1' ), $reading->read( self::KIND, 7, self::reader( $asked ) )['answer'] ?? null, $what );
		}
		self::assertSame( count( $unseen ), $asked );

		// What 1.8.0 saw, naming no reader, stands for a kind whose reader is the first (#259, D-2191).
		$GLOBALS['cbuild_test_transients'] = array( 'cbuild_another_seen_7' => array_diff_key( $seen, array( 'reader' => true ) ) );
		self::assertSame( array( 'sides' => 'seen' ), $reading->read( 'another_', 7, self::reader( $asked ) )['answer'] ?? null, 'a first reader\'s, by 1.8.0' );
		self::assertSame( count( $unseen ), $asked );
	}

	public function test_readings_are_primed_by_their_options_in_one_query(): void {
		PhotoReading::prime( self::KIND, array( 0, -2 ) );
		self::assertArrayNotHasKey( 'cbuild_test_primed_options', $GLOBALS, 'no attachment' );
		PhotoReading::prime( self::KIND, array( 7, 0, 9 ) );
		self::assertSame(
			array(
				array(
					'_transient_cbuild_part_colour_seen_7',
					'_transient_timeout_cbuild_part_colour_seen_7',
					'_transient_cbuild_part_colour_seen_9',
					'_transient_timeout_cbuild_part_colour_seen_9',
				),
			),
			$GLOBALS['cbuild_test_primed_options']
		);
		self::assertArrayNotHasKey( 'cbuild_test_primed', $GLOBALS );
	}

	/**
	 * The 1.9.0 release audit's COH-B5-12 (D-2338): the hour's answer is primed under the name it is kept under, for a
	 * photo read and for one refused as missing.
	 */
	public function test_what_is_primed_is_what_a_read_keeps_for_the_hour(): void {
		$asked = 0;
		( new PhotoReading( array() ) )->read( self::KIND, 7, self::reader( $asked ) );
		$GLOBALS['cbuild_test_attached_files'][9] = '';
		( new PhotoReading( array() ) )->read( self::KIND, 9, self::reader( $asked ) );
		PhotoReading::prime( self::KIND, array( 7, 9 ) );
		$hour = array_keys( array_filter( $GLOBALS['cbuild_test_transient_ttls'], static fn( int $ttl ): bool => 3600 === $ttl ) );
		self::assertNotSame( array(), $hour );
		self::assertSame( array_map( static fn( string $name ): string => '_transient_' . $name, $hour ), array_values( array_filter( $GLOBALS['cbuild_test_primed_options'][0], static fn( string $name ): bool => ! str_contains( $name, '_timeout_' ) ) ) );
	}

	public function test_under_a_persistent_cache_only_the_unseen_attachments_posts_are_primed(): void {
		$GLOBALS['cbuild_test_object_cache']                            = true;
		$GLOBALS['cbuild_test_transients']['cbuild_part_colour_seen_7']  = array(
			'file'   => null,
			'reader' => 2,
			'answer' => array( 'refused' => PhotoReading::MISSING ),
		);
		$GLOBALS['cbuild_test_transients']['cbuild_part_colour_seen_13'] = array(
			'file'   => null,
			'answer' => array( 'refused' => PhotoReading::MISSING ),
		);
		PhotoReading::prime( self::KIND, array( 7, 9, 0, 11, 13 ) );
		self::assertSame( array( array( array( 9, 11, 13 ), false, true ) ), $GLOBALS['cbuild_test_primed'], 'seen by an older reader is unseen (#259)' );
		PhotoReading::prime( self::KIND, array( 7 ) );
		self::assertCount( 1, $GLOBALS['cbuild_test_primed'], 'every one seen' );
		self::assertArrayNotHasKey( 'cbuild_test_primed_options', $GLOBALS );
	}
}

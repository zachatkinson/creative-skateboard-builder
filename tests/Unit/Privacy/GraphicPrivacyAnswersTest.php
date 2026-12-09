<?php
/**
 * The graphics' exporter's and eraser's answers, the export's archive and the network's walk.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Privacy\GraphicArchive;
use CreativeBranding\SkateboardBuilder\Privacy\GraphicPrivacyAnswers;
use CreativeBranding\SkateboardBuilder\Privacy\RunningSites;
use CreativeBranding\SkateboardBuilder\Service\GraphicPrivacy;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use ZipArchive;

/**
 * The release audit's COH-2 (D-2289): what `GraphicPrivacyHooks` answered, moved out of the hook and tested here.
 */
final class GraphicPrivacyAnswersTest extends TestCase {

	private InMemoryGraphics $graphics;

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_options'][ Options::DB_VERSION ], $GLOBALS['cbuild_test_sites'], $GLOBALS['cbuild_test_walk'] );
	}

	public function test_an_accounts_graphics_are_exported_one_item_each_on_the_first_page(): void {
		$this->keep( 'a', 5 );
		$this->keep( 'b', 6 );
		$answer = GraphicPrivacyAnswers::exported( $this->privacy( ... ), 5, 1 );
		self::assertTrue( $answer['done'] );
		self::assertCount( 1, $answer['data'] );
		$item = $answer['data'][0];
		self::assertSame( 'cbuild-graphics', $item['group_id'] );
		self::assertSame( 'Uploaded graphics', $item['group_label'] );
		self::assertSame( 'Uploaded graphics', GraphicPrivacyAnswers::name(), 'the tools\' name, the hooks\' too' );
		self::assertSame( 'Images you uploaded to put on a skateboard deck.', $item['group_description'] );
		self::assertSame( 'cbuild-graphic-a', $item['item_id'] );
		self::assertSame(
			array(
				array( 'File in this export', 'uploaded-graphics/a.png' ),
				array( 'Type', 'image/png' ),
				array( 'Size in pixels', '2,700 by 9,900' ),
				array( 'File size', '2 KB' ),
			),
			array_map( static fn( array $row ): array => array( $row['name'], $row['value'] ), array_slice( $item['data'], 0, 4 ) )
		);
		self::assertSame( 'Uploaded', $item['data'][4]['name'] );
		self::assertSame( array(), GraphicPrivacyAnswers::exported( $this->privacy( ... ), 5, 2 )['data'], 'one page' );
		self::assertSame( array(), GraphicPrivacyAnswers::exported( $this->privacy( ... ), null, 1 )['data'], 'no account' );
	}

	public function test_an_accounts_graphics_no_order_holds_are_erased_and_the_kept_ones_said(): void {
		self::assertSame(
			array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			),
			GraphicPrivacyAnswers::erased( $this->privacy( ... ), 5, 1 ),
			'none'
		);
		$this->keep( 'a', 5 );
		$this->keep( 'b', 5, 3 );
		$this->keep( 'c', 5 );
		$this->graphics->undeletable[] = 'c.png';
		self::assertSame( array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true ), GraphicPrivacyAnswers::erased( $this->privacy( ... ), 5, 2 ), 'one page' );
		self::assertSame( array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true ), GraphicPrivacyAnswers::erased( $this->privacy( ... ), null, 1 ), 'no account' );
		self::assertSame( array( 'a', 'b', 'c' ), array_keys( $this->graphics->records ) );
		$answer = GraphicPrivacyAnswers::erased( $this->privacy( ... ), 5, 1 );
		self::assertTrue( $answer['items_removed'] );
		self::assertTrue( $answer['items_retained'] );
		self::assertSame(
			array(
				'A graphic that is part of an order is kept with the order, and deleted on the shop\'s retention once the order is completed.',
				'A graphic\'s file could not be deleted from the server, so it is kept and tried again each day. WooCommerce > Status > Logs has the reason, under creative-skateboard-builder.',
			),
			$answer['messages']
		);
	}

	public function test_a_graphic_kept_only_for_its_order_is_retained_and_none_removed(): void {
		$this->keep( 'b', 5, 3 );
		$answer = GraphicPrivacyAnswers::erased( $this->privacy( ... ), 5, 1 );
		self::assertFalse( $answer['items_removed'] );
		self::assertTrue( $answer['items_retained'] );
		self::assertCount( 1, $answer['messages'] );
	}

	public function test_a_graphic_whose_file_stays_is_retained_and_said(): void {
		$this->keep( 'c', 5 );
		$this->graphics->undeletable[] = 'c.png';
		$answer                        = GraphicPrivacyAnswers::erased( $this->privacy( ... ), 5, 1 );
		self::assertFalse( $answer['items_removed'] );
		self::assertTrue( $answer['items_retained'] );
		self::assertSame( array( 'A graphic\'s file could not be deleted from the server, so it is kept and tried again each day. WooCommerce > Status > Logs has the reason, under creative-skateboard-builder.' ), $answer['messages'] );
	}

	public function test_the_images_go_in_their_folder_of_the_archive(): void {
		$dir     = sys_get_temp_dir() . '/cbuild-archive-' . bin2hex( random_bytes( 4 ) );
		$archive = $dir . '/export.zip';
		mkdir( $dir );
		file_put_contents( $dir . '/a.png', 'bytes' );
		$zip = new ZipArchive();
		self::assertTrue( $zip->open( $archive, ZipArchive::CREATE ) );
		$zip->addFromString( 'index.html', 'report' );
		$zip->close();
		try {
			self::assertFalse( GraphicArchive::fill( $archive, array() ), 'none' );
			self::assertFalse( GraphicArchive::fill( $dir . '/none.zip', array( 'a.png' => $dir . '/a.png' ) ), 'an archive that is not there' );
			self::assertTrue( GraphicArchive::fill( $archive, array( 'a.png' => $dir . '/a.png' ) ) );
			self::assertTrue( $zip->open( $archive ) );
			self::assertSame( 'bytes', $zip->getFromName( 'uploaded-graphics/a.png' ) );
			self::assertSame( 'report', $zip->getFromName( 'index.html' ), 'WordPress\'s report kept' );
			$zip->close();
			// D-2381: one image that could not be put in is no export of the images, wherever it is in the list. ZipArchive
			// warns of the file it could not add, which is held here and counted.
			$warned = array();
			set_error_handler(
				static function ( int $level, string $message ) use ( &$warned ): bool {
					$warned[] = $message;
					return true;
				},
				E_WARNING
			);
			try {
				self::assertFalse( GraphicArchive::fill( $archive, array( 'b.png' => $dir . '/gone.png', 'a.png' => $dir . '/a.png' ) ), 'the first not put in' );
				self::assertFalse( GraphicArchive::fill( $archive, array( 'a.png' => $dir . '/a.png', 'b.png' => $dir . '/gone.png' ) ), 'the last not put in' );
			} finally {
				restore_error_handler();
			}
			self::assertCount( 2, $warned );
		} finally {
			array_map( 'unlink', (array) glob( $dir . '/*' ) );
			rmdir( $dir );
		}
	}

	public function test_the_network_is_walked_only_where_the_plugin_runs(): void {
		$GLOBALS['cbuild_test_sites'] = array( 1, 2 );
		$ran                          = 0;
		RunningSites::each(
			static function () use ( &$ran ): void {
				++$ran;
			}
		);
		self::assertSame( 0, $ran, 'no schema installed' );
		$GLOBALS['cbuild_test_options'][ Options::DB_VERSION ] = '9';
		$GLOBALS['cbuild_test_walk']                          = array();
		RunningSites::each(
			static function () use ( &$ran ): void {
				++$ran;
			}
		);
		self::assertSame( 2, $ran );
		self::assertSame( array( 'get_sites:ids:0', 'switch:1', 'restore', 'switch:2', 'restore' ), $GLOBALS['cbuild_test_walk'] );
	}

	/**
	 * The service, as the hook's closure builds it.
	 */
	private function privacy(): GraphicPrivacy {
		return new GraphicPrivacy( $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ), $this->graphics );
	}

	private function keep( string $token, int $user, int $order = 0 ): void {
		$graphic                                       = new Graphic( $token, 'user:' . $user, GraphicType::Png, 2700, 9900, 2048, new DateTimeImmutable( '@1800000000' ), $order );
		$this->graphics->records[ $graphic->token ]    = $graphic;
		$this->graphics->files[ $graphic->fileName() ] = 'bytes';
	}
}

<?php
/**
 * What the Largest file field says where the site's upload limit holds it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\TermField;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Admin\Settings\UploadCap;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release's multisite leg (D-2485, D-2486): a network holds uploads to its Max upload file size, 1,500 KB by
 * default, so a shop's 20 MB was held to 1.4 MB with nothing said. The field says the size it is held to, on a
 * network and on a host alike, and where an admin can raise it.
 */
final class UploadCapTest extends TestCase {

	private const NETWORK = 'This network takes uploads of up to 1.4 MB, so a shopper\'s file is held to that, not to the size set here. A network admin can raise the network\'s Max upload file size.';

	public function test_a_network_that_takes_less_than_the_field_shows_is_named_with_its_size(): void {
		self::assertSame( self::NETWORK, ( new UploadCap( 1536000, true ) )->said( '20' ) );
		self::assertSame( 'This site takes uploads of up to 2 MB, so a shopper\'s file is held to that, not to the size set here. The host can raise it.', ( new UploadCap( 2097152, false ) )->said( '10' ) );
		self::assertSame( 'This site takes uploads of up to 9.9 MB, so a shopper\'s file is held to that, not to the size set here. The host can raise it.', ( new UploadCap( 10485759, false ) )->said( '10' ), 'a byte less' );
	}

	public function test_nothing_is_said_where_the_site_takes_as_much_or_the_field_is_not_a_whole_number(): void {
		foreach ( array( true, false ) as $network ) {
			foreach ( array( array( 10485760, '10' ), array( 10485761, '10' ), array( 0, '10' ), array( -1, '10' ), array( 1536000, '' ), array( 1536000, 'ten' ), array( 1536000, '20 ' ), array( 1536000, ' 20' ), array( 1536000, '123456' ), array( 1536000, '1.5' ) ) as [ $bytes, $shown ] ) {
				self::assertSame( array( '', '' ), array( ( new UploadCap( $bytes, $network ) )->said( $shown ), ( new UploadCap( $bytes, $network ) )->help( $shown ) ), $bytes . ' ' . $shown );
			}
			self::assertNotSame( '', ( new UploadCap( 1536000, $network ) )->said( '12345' ), 'five digits are read' );
			self::assertNotSame( '', ( new UploadCap( 1, $network ) )->help( '1' ), 'a byte is a limit' );
		}
	}

	public function test_only_the_largest_file_says_it_on_the_page_and_in_the_admin_kit(): void {
		$cap  = new UploadCap( 1536000, true );
		$rows = Terms::rows( array( 'graphic_megabytes' => '20', 'graphic_megapixels' => '20' ), $cap );
		self::assertSame( self::NETWORK, $rows['graphic_megabytes']['capped'] );
		self::assertSame( '', $rows['graphic_megapixels']['capped'] );
		self::assertSame( '', Terms::rows( array( 'graphic_megabytes' => '20' ) )['graphic_megabytes']['capped'], 'no limit given' );
		self::assertSame( 'Shoppers\' files are held to 1.4 MB, the most this network takes in one upload. From 1 to 50 MB.', TermField::of( 'graphic_megabytes', Terms::described()[ 'graphic_megabytes' ], '20', $cap )->toArray()['description'] ?? null );
		self::assertSame( 'Shoppers\' files are held to 2 MB, the most this site takes in one upload. From 1 to 50 MB.', TermField::of( 'graphic_megabytes', Terms::described()[ 'graphic_megabytes' ], '20', new UploadCap( 2097152, false ) )->toArray()['description'] ?? null );
		self::assertSame( 'A file larger than this is refused before it is read. From 1 to 50 MB.', TermField::of( 'graphic_megabytes', Terms::described()[ 'graphic_megabytes' ], '1', $cap )->toArray()['description'] ?? null, 'held to no less than it shows' );
		self::assertSame( 'An image whose width times height is more than this is refused before it is decoded. From 1 to 100 MP.', TermField::of( 'graphic_megapixels', Terms::described()[ 'graphic_megapixels' ], '20', $cap )->toArray()['description'] ?? null );
	}
}

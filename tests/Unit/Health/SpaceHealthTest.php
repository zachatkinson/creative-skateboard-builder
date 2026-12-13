<?php
/**
 * SpaceHealth.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Health\SpaceHealth;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeDiskSpace;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use PHPUnit\Framework\TestCase;

/**
 * D-2493, D-2549: Site Health says the disk's free space against the shop's margin: good from twice it, recommended
 * under that, critical once the largest file the shop takes would leave less than the margin (D-2928), and, where
 * the host gives none to read, that no check is made.
 */
final class SpaceHealthTest extends TestCase {

	private const MIB = 1048576;

	private function health( ?int $free ): SpaceHealth {
		$graphics           = new InMemoryGraphics();
		$graphics->settings = array( 'graphic_space_margin' => 100 );
		$space              = new FakeDiskSpace( $free );
		return new SpaceHealth( static fn(): FakeDiskSpace => $space, static fn(): InMemoryGraphics => $graphics );
	}

	public function test_the_test_is_added_to_the_direct_ones(): void {
		$health = $this->health( null );
		$tests  = $health->tests( array( 'direct' => array( 'theirs' => array( 'label' => 'x' ) ) ) );
		self::assertIsArray( $tests );
		self::assertSame( array( 'theirs', 'cbuild_graphic_space' ), array_keys( $tests['direct'] ) );
		self::assertSame( array( $health, 'space' ), $tests['direct']['cbuild_graphic_space']['test'] );
		self::assertSame( 'Free space for shoppers\' graphics', $tests['direct']['cbuild_graphic_space']['label'] );
		self::assertSame( array( 'direct' => array( 'cbuild_graphic_space' => $tests['direct']['cbuild_graphic_space'] ) ), $health->tests( array() ) );
		self::assertSame( 'not tests', $health->tests( 'not tests' ) );
	}

	public function test_twice_the_margin_is_good(): void {
		$result = $this->health( 200 * self::MIB )->space();
		self::assertSame( array( 'good', 'cbuild_graphic_space', 'blue' ), array( $result['status'], $result['test'], $result['badge']['color'] ) );
		self::assertSame( 'There is room on the disk for shoppers\' graphics', $result['label'] );
		self::assertSame( '<p>200 MB is free on the disk that holds the uploads folder. Shoppers&#039; graphics are refused when less than 100 MB would be left after one.</p>', $result['description'] );
		self::assertSame( '', $result['actions'] );
	}

	public function test_under_twice_the_margin_is_recommended_and_says_what_to_do(): void {
		$result = $this->health( 150 * self::MIB )->space();
		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( 'The disk is running low on space for shoppers\' graphics', $result['label'] );
		self::assertStringStartsWith( '<p>150 MB is free on the disk', $result['description'] );
		self::assertSame( '<p>Free some space on the host, ask your host for more, or lower Free space to keep in WooCommerce &gt; Settings &gt; Builder, Shoppers&#039; own graphics.</p>', $result['actions'] );
	}

	public function test_under_the_margin_is_critical(): void {
		$result = $this->health( 99 * self::MIB )->space();
		self::assertSame( array( 'critical', 'red' ), array( $result['status'], $result['badge']['color'] ) );
		self::assertSame( 'Shoppers\' graphics are refused: the disk is nearly full', $result['label'] );
		self::assertSame( '<p>Only 99 MB is free on the disk that holds the uploads folder. A graphic would leave less than the 100 MB the shop keeps free, so shoppers&#039; graphics are refused until there is more.</p>', $result['description'] );
		self::assertNotSame( '', $result['actions'] );
	}

	// DOCS-9 (D-2928): with 120 MB free and 100 MB to keep, the largest file the shop takes, 25 MB (D-3080), is refused, so the
	// test is critical there too, and says why in words true of both cases.
	public function test_it_is_critical_wherever_an_upload_is_refused(): void {
		$result = $this->health( 120 * self::MIB )->space();
		self::assertSame( array( 'critical', 'Shoppers\' graphics are refused: the disk is nearly full' ), array( $result['status'], $result['label'] ) );
		self::assertSame( '<p>Only 120 MB is free on the disk that holds the uploads folder. A graphic would leave less than the 100 MB the shop keeps free, so shoppers&#039; graphics are refused until there is more.</p>', $result['description'] );
		self::assertNotSame( '', $result['actions'] );
		self::assertSame( 'recommended', $this->health( 125 * self::MIB )->space()['status'], 'the largest file fits' );
	}

	// As core's "Could not determine available disk space for updates." (class-wp-site-health.php:1871).
	public function test_where_the_space_cant_be_read_it_says_no_check_is_made(): void {
		$result = $this->health( null )->space();
		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( 'The free space for shoppers\' graphics could not be read', $result['label'] );
		self::assertSame( '<p>This host does not let WordPress read the free space on its disk, so shoppers&#039; graphics are taken without checking it.</p>', $result['description'] );
		self::assertSame( '', $result['actions'] );
	}
}

<?php
/**
 * A kit's line's item data, from its build and its kit.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\BuildLineEntries;
use CreativeBranding\SkateboardBuilder\Cart\CartBuildAddress;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): Edit build opens the kit's builder at the review with the build and the build it replaces, and the
 * assembly is said beside it as the kit's rule says it, for each cart that prints the line's data.
 */
#[CoversClass( BuildLineEntries::class )]
#[CoversClass( CartBuildAddress::class )]
final class BuildLineEntriesTest extends TestCase {

	private const string EDIT = '<a class="cbuild-edit" href="https://shop.test/?p=900&#038;cbuild%5Bdeck%5D=103&#038;cbuild%5Bstep%5D=review&#038;cbuild%5Bassembly%5D={on}&#038;cbuild%5B_replace%5D=b-1&#038;cbuild%5B_cart%5D=1" aria-label="Edit build: Street &amp; co">Edit build</a>';

	private const array BLOCKS = array(
		'hidden'                                   => true,
		'__experimental_woocommerce_blocks_hidden' => false,
	);

	private InMemoryKits $kits;

	protected function setUp(): void {
		$this->kits = new InMemoryKits();
		$this->kits->add( 900, Shop::kit(), array() );
	}

	/**
	 * A kit's line's build.
	 */
	private static function build( bool $assembly ): Build {
		return new Build( 'b-1', 900, array( 'deck' => 103 ), array( 'deck' => 1 ), $assembly );
	}

	/**
	 * The line's kit.
	 */
	private function kit(): Kit {
		$kit = $this->kits->kit( 900 );
		self::assertNotNull( $kit );
		return $kit;
	}

	private static function edit( string $assembly ): string {
		return str_replace( '{on}', $assembly, self::EDIT );
	}

	public function test_a_charged_assembly_is_said_with_edit_build_and_each_is_placed_for_the_blocks_and_the_classic_cart(): void {
		$data = BuildLineEntries::of( array( array( 'key' => 'Size' ) ), self::build( true ), $this->kit(), null, 'Street & co', true, '<bdi>$15.00</bdi>' );
		self::assertSame(
			array(
				array( 'key' => 'Size' ),
				array(
					'key'     => 'Assembly',
					'value'   => '$15.00',
					'display' => '<span class="cbuild-assembly"><bdi>$15.00</bdi></span>',
					'raw_key' => 'cbuild_assembly',
				) + self::BLOCKS,
				array(
					'key'     => '',
					'value'   => 'Edit build',
					'display' => self::edit( '1' ),
					'raw_key' => 'cbuild_edit',
				) + self::BLOCKS,
				array(
					'key'                                      => 'Assembly',
					'value'                                    => '$15.00',
					'display'                                  => '<span class="cbuild-assembly"><bdi>$15.00</bdi></span> ' . self::edit( '1' ),
					'raw_key'                                  => 'cbuild_assembly_edit',
					'__experimental_woocommerce_blocks_hidden' => true,
				),
			),
			$data
		);
	}

	public function test_an_assembly_left_out_or_free_is_said_so(): void {
		$none = BuildLineEntries::of( array(), self::build( false ), $this->kit(), null, 'Street & co', true, '<bdi>$15.00</bdi>' );
		self::assertSame( array( 'not added', '<span class="cbuild-assembly">not added</span> ' . self::edit( '0' ) ), array( $none[0]['value'] ?? null, $none[2]['display'] ?? null ) );
		$free = BuildLineEntries::of( array(), self::build( true ), $this->kit(), null, 'Street & co', false, '<bdi>$0.00</bdi>' );
		self::assertSame( 'free', $free[0]['value'] ?? null );
	}

	public function test_a_kit_that_never_assembles_has_edit_build_alone_and_the_classic_carts_own_build_line(): void {
		$this->kits->add(
			900,
			Kit::fromDocuments(
				KitDocuments::slots(),
				KitDocuments::rules(),
				KitDocuments::presets(),
				KitDocuments::assembly(),
				null,
				null,
				array(
					'schema_version' => Fields::VERSION,
					'assembly'       => 'never',
				)
			),
			array()
		);
		self::assertSame(
			array(
				array(
					'key'     => '',
					'value'   => 'Edit build',
					'display' => self::edit( '1' ),
					'raw_key' => 'cbuild_edit',
				) + self::BLOCKS,
				array(
					'key'                                      => 'Build',
					'value'                                    => 'Edit build',
					'display'                                  => self::edit( '1' ),
					'raw_key'                                  => 'cbuild_build_edit',
					'__experimental_woocommerce_blocks_hidden' => true,
				),
			),
			BuildLineEntries::of( array(), self::build( true ), $this->kit(), null, 'Street & co', true, '<bdi>$15.00</bdi>' )
		);
	}
}

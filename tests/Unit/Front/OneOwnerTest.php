<?php
/**
 * Each rule the front shares with another part of the plugin, read from its one owner.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\StateAnswer\Amounts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use PHPUnit\Framework\TestCase;

/**
 * The 1.7.0 cohesion review's cross-lane findings, the front's half (X-1) and the other layers' (X-2): where a rule
 * already has an owner, the code calls it, and no other class writes it again.
 */
final class OneOwnerTest extends TestCase {

	/**
	 * The files under these folders of `src/` whose code matches the pattern, with the owner left out.
	 *
	 * @param list<string> $folders The folders, under `src/`.
	 * @param string       $pattern The pattern.
	 * @param string       $owner   The owner's file name, which may.
	 * @return list<string>
	 */
	private static function writers( array $folders, string $pattern, string $owner = '' ): array {
		$found = array();
		foreach ( $folders as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( __DIR__ . '/../../../src/' . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				$name = (string) $file;
				if ( basename( $name ) !== $owner && 1 === preg_match( $pattern, (string) file_get_contents( $name ) ) ) {
					$found[] = $folder . '/' . basename( $name );
				}
			}
		}
		sort( $found );
		return $found;
	}

	public function test_the_front_reads_the_shops_decimals_from_its_money(): void {
		self::assertSame( array(), self::writers( array( 'Front' ), '/->kits->decimals\(\)|ShopDecimals::of\(/', 'Amounts.php' ), 'C-64: through StateAnswer\Amounts::shops(), not the kits port' );
	}

	public function test_no_code_asks_the_kits_port_for_the_shops_decimals(): void {
		self::assertSame( array(), self::writers( array( 'Abilities', 'Admin', 'Cart', 'Cli', 'Front', 'Health', 'Hooks', 'Order', 'Privacy', 'Rest', 'Service' ), '/->kits->decimals\(\)/' ), 'C-64: Service\ShopDecimals::of(), or StateAnswer\Amounts::shops() in the front' );
	}

	public function test_a_sent_field_is_read_by_sent_fields(): void {
		self::assertSame( array(), self::writers( array( 'Service' ), '/function text\( array \$fields, string \$name \)/', 'SentFields.php' ), 'C-34: Service\\SentFields::text()' );
	}

	public function test_a_layers_place_on_a_board_is_written_by_layer_place(): void {
		self::assertSame( array(), self::writers( array( 'Front', 'Order' ), "/'%\\.4F'|--cbuild-layer-x:|--cbuild-board-ratio:'/" ), 'C-5: Support\\LayerPlace::of() and ratio()' );
	}

	public function test_the_build_a_cart_line_replaces_is_named_by_the_uuid_pattern(): void {
		self::assertSame( array(), self::writers( array( 'Front', 'Service' ), '/\\[a-[fz]0-9-\\]\\{1,64\\}/' ), 'CORE-10: Port\\UuidPattern::PATTERN' );
	}

	public function test_amounts_are_written_in_the_decimals_the_shops_money_has(): void {
		$money           = new FakeMoney();
		$money->decimals = 0;
		$amounts         = Amounts::shops( $money );
		self::assertSame( 0, $amounts->decimals );
		self::assertSame( '$1,250', $amounts->text( 1250 ), 'a currency without a minor unit' );
	}

	public function test_a_saved_build_is_priced_today_by_the_saved_builds_check(): void {
		self::assertSame( array(), self::writers( array( 'Front' ), '/catch \( InvalidMoney \)/' ), 'C-109: through SavedBuildCheck::priced()' );
	}

	public function test_the_builders_address_falls_back_in_one_place(): void {
		self::assertSame( array(), self::writers( array( 'Front', 'Cart', 'Rest' ), '/address\?->of\(|\?\? BuilderUrl::of\(/', 'KitAddress.php' ), 'C-82: through KitAddress::of()' );
	}

	public function test_a_page_asks_for_a_picture_it_shows_through_wanted(): void {
		self::assertSame( array(), self::writers( array( 'Front', 'Cart' ), '/ComposedPictures::FROM_PAGE/' ), 'C-104: ComposedPictures::wanted() asks for it once a request' );
	}

	public function test_the_assembly_line_is_worded_by_line_words(): void {
		self::assertSame( array(), self::writers( array( 'Front', 'Cart', 'Words' ), "/__\\( 'Assembly: (?:not added|free|%s)'/", 'LineWords.php' ), 'C-90: through Words\\LineWords' );
	}

	public function test_the_owners_words_and_a_parts_size_are_asked_of_their_own_classes(): void {
		self::assertSame( array(), self::writers( array( 'Front', 'Cart' ), '/StateAnswer::(?:sizeName|size|label|text)\\(/' ), 'C-72: StateAnswer\\OwnerWords and StateAnswer\\SizeWords' );
	}

	public function test_a_slot_key_and_a_chip_are_read_by_their_owners_patterns(): void {
		self::assertSame( array(), self::writers( array( 'Front' ), '/\\[a-z\\]\\[a-z0-9_\\]\\{0,31\\}|\\[a-z0-9_%\\.-\\]\\{1,200\\}/' ), 'C-84: Fields::isKey() and BuildArguments::CHIP' );
	}

	public function test_the_account_hooks_leave_the_compare_forms_fields_to_it(): void {
		self::assertSame( array(), self::writers( array( 'Front' ), '/function fields\\( string \\$url \\)/', 'CompareForm.php' ), 'C-79: CompareForm::of()' );
	}

	public function test_the_rest_namespace_is_written_once(): void {
		self::assertSame( array(), self::writers( array( 'Abilities', 'Adapter', 'Admin', 'Cart', 'Cli', 'Front', 'Health', 'Hooks', 'Order', 'Privacy', 'Rest', 'Service', 'Support', 'Wiring' ), "/'cbuild\\/v1/", 'RestNamespace.php' ), 'S3-22, DIFF-5: Rest\\RestNamespace::NAME' );
	}

	public function test_whether_a_product_is_a_kit_is_asked_of_kit_type(): void {
		$pattern = '/is_type\\( Options::PRODUCT_TYPE_KIT|PRODUCT_TYPE_KIT [!=]== (?:\\$\\w+->get_type|WC_Product_Factory::get_product_type)|get_type\\(\\), Options::productTypes\\(\\)/';
		self::assertSame( array(), self::writers( array( 'Abilities', 'Adapter', 'Admin', 'Cart', 'Cli', 'Front', 'Health', 'Hooks', 'Order', 'Privacy', 'Rest', 'Support', 'Wiring' ), $pattern, 'KitType.php' ), 'S4-12, D-1109, COH-2: Support\\KitType::is()' );
	}

	public function test_a_refused_builds_parts_are_named_by_the_refusals(): void {
		self::assertSame( array(), self::writers( array( 'Cart', 'Order', 'Front', 'Rest' ), '/\\$\\w+\\[ \\$\\w+->get_id\\(\\) \\] = \\$\\w+->get_name\\(\\)/' ), 'S11-7, COH-5: Cart\\Refusals names them through Port\\PartNames' );
	}

	public function test_order_agains_lines_are_judged_by_the_service(): void {
		self::assertSame( array(), self::writers( array( 'Cart', 'Order', 'Front', 'Hooks' ), '/BuildAgain::whole\\(/' ), 'COH-4: Service\\OrderAgain::whole()' );
	}

	public function test_my_builds_view_is_put_together_by_my_builds_page(): void {
		$hooks = (string) file_get_contents( __DIR__ . '/../../../src/Front/SavedBuildHooks.php' );
		$found = array();
		foreach ( array( 'CompareView::asked(', 'CompareView::refused(', 'CompareForm::of(', '->offer(', '->rows(', '->of()' ) as $call ) {
			if ( str_contains( $hooks, $call ) ) {
				$found[] = $call;
			}
		}
		self::assertSame( array(), $found, 'COH-6: Front\\MyBuildsPage, which page() asks' );
	}

	public function test_support_says_nothing_to_a_shopper(): void {
		$found = array();
		foreach ( glob( __DIR__ . '/../../../src/Support/*.php' ) ?: array() as $file ) {
			if ( 1 === preg_match( '/\\b(?:__|_n|_x|esc_html__)\\( /', (string) file_get_contents( $file ) ) ) {
				$found[] = basename( $file );
			}
		}
		self::assertSame( array( 'Requirements.php' ), $found, 'COH-7: Support is helpers with no domain knowledge (docs/STANDARDS.md); a line\'s words are Words\\LineWords. Requirements says the plugin cannot run, before anything else loads.' );
	}

	// The 1.8.0 release audit's COH-5 (and JS-1): five classes read a sent ID with ctype_digit() and (int) again, where
	// "007" was 7 and twenty digits were PHP_INT_MAX. What is left reads digits that are no post's ID, each counted.
	public function test_a_sent_id_is_read_by_post_id(): void {
		$found = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( __DIR__ . '/../../../src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$count = substr_count( (string) file_get_contents( (string) $file ), 'ctype_digit(' );
			if ( $count > 0 && 'PostId.php' !== basename( (string) $file ) ) {
				$found[ basename( (string) $file ) ] = $count;
			}
		}
		ksort( $found );
		self::assertSame(
			array(
				'LayerCheck.php'          => 1, // Digits are an image's ID, which PostId reads, and never its file name.
				'LayerColumn.php'         => 1, // The same: digits are no file name to look up.
				'MigrationRepository.php' => 1, // A lock's time.
				'PictureDocument.php'     => 1, // A layer's place in the order.
				'Reading.php'             => 1, // A count spec.
				'SpecRow.php'             => 1, // A sheet's key column, matched with its zeros taken off.
				'Specs.php'               => 1, // A count spec.
				'TicketPage.php'          => 1, // How many more orders the bulk action left out.
			),
			$found,
			'COH-5: Domain\\Kit\\PostId::of(); Support\\PackMeta, which cannot reach the domain, is held equal to it by PackMetaTest'
		);
	}

	// The 1.8.0 release audit's COH-9: ten readers of an order asked an item's `_cbuild_role` for themselves.
	public function test_an_order_items_role_is_asked_of_item_role(): void {
		self::assertSame( array(), self::writers( array( 'Abilities', 'Admin', 'Cart', 'Cli', 'Front', 'Health', 'Hooks', 'Order', 'Privacy', 'Rest', 'Service', 'Support', 'Words' ), '/->get_meta\\( Options::ORDER_ROLE \\)/', 'ItemRole.php' ), 'COH-9: Order\\ItemRole::of(), kit() and part()' );
	}

	// The 1.8.0 release audit's COH-10 (with SEC-7's kits half): WooKits said what makes a kit public twice.
	public function test_whether_a_kit_is_public_is_said_once_by_the_kits(): void {
		$kits = (string) file_get_contents( __DIR__ . '/../../../src/Adapter/WooKits.php' );
		self::assertSame( 1, substr_count( $kits, '->get_post_password()' ), 'COH-10: WooKits::isPublic() asks publicOf()' );
	}

	// The 1.8.0 release audit's COH-13: the carts and the order read the owner's words from the shopper's state answer.
	public function test_the_owners_words_are_read_from_words(): void {
		$found = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( __DIR__ . '/../../../src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$code = (string) file_get_contents( (string) $file );
			if ( str_contains( $code, 'OwnerWords::' ) && ! str_contains( $code, "\nuse CreativeBranding\\SkateboardBuilder\\Words\\OwnerWords;\n" ) && ! str_ends_with( (string) $file, 'Front/StateAnswer/OwnerWords.php' ) ) {
				$found[] = substr( (string) $file, strlen( __DIR__ . '/../../../src/' ) );
			}
		}
		sort( $found );
		self::assertSame( array(), $found, 'COH-13: Words\\OwnerWords; Front\\StateAnswer\\OwnerWords asks it for 1.7.0 until 1.10.0' );
	}

	// The 1.8.0 release audit's COH-4: the cart's thumbnail hooks decided which picture a kit's line shows, and wrote
	// its <img> and the Store API's images, with the deck's photo read twice.
	public function test_a_kit_lines_picture_is_put_together_by_line_picture(): void {
		$hooks = (string) file_get_contents( __DIR__ . '/../../../src/Cart/ThumbnailHooks.php' );
		$found = array();
		foreach ( array( '<img', 'wc_get_product(', 'wp_get_attachment_image_src(', '->wanted(', '->shown(' ) as $call ) {
			if ( str_contains( $hooks, $call ) ) {
				$found[] = $call;
			}
		}
		self::assertSame( array(), $found, 'COH-4: Cart\\LinePicture::html() and images()' );
	}

	// The 1.8.0 release audit's COH-11: the Part specs panel read a part's layer, Not offered and rank from its meta
	// beside the adapters' reader. 1.7.0's Support readers, kept for 1.6.0 alone, go in 1.10.0 (D-1838).
	public function test_a_parts_builder_settings_are_read_from_its_meta_once(): void {
		self::assertSame( array(), self::writers( array( 'Abilities', 'Adapter', 'Admin', 'Cart', 'Cli', 'Front', 'Health', 'Hooks', 'Order', 'Privacy', 'Rest', 'Service', 'Words' ), '/get_meta\\( Options::META_(?:LAYER|NOT_OFFERED|RANK)\\b/' ), 'COH-11: Support\\PartSettings, which the panel and the adapters ask, and the domain reads its values' );
	}

	public function test_the_front_imports_nothing_of_the_admin(): void {
		self::assertSame( array(), self::writers( array( 'Front', 'Words' ), '/^use CreativeBranding\\\\SkateboardBuilder\\\\Admin\\\\/m' ), 'S3-14, SPEC-12: a spec\'s and a choice\'s names are Words\\SpecWords, which Admin\\Labels asks' );
	}
}

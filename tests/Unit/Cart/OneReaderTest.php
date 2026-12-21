<?php
/**
 * The cart's build, the form's build and the shop's session each have one reader.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's COH-9, COH-B4-4 and COH-B5-8 (D-2288): a line's build is read by `LineRoles::build()`, the
 * add-to-cart form's by `PostedBuild`, and WooCommerce's session is started by `ShopSession::started()`; a copy
 * elsewhere is what the audit found drifting.
 */
final class OneReaderTest extends TestCase {

	/**
	 * @param string       $pattern What a copy looks like.
	 * @param list<string> $folders Where to look.
	 * @param string       $home    The one file that may hold it.
	 */
	#[DataProvider( 'readers' )]
	public function test_each_is_read_in_one_place( string $pattern, array $folders, string $home ): void {
		$found = array();
		foreach ( $folders as $folder ) {
			foreach ( SourceCode::files( $folder ) as $path ) {
				if ( 1 === preg_match( $pattern, SourceCode::code( $path ) ) ) {
					$found[] = $path;
				}
			}
		}
		sort( $found );
		self::assertSame( array( $home ), $found );
	}

	/**
	 * @return iterable<string, array{0: string, 1: list<string>, 2: string}>
	 */
	public static function readers(): iterable {
		yield 'a line\'s build' => array( '/Build::read\(\s*is_array\(/', array( 'src/Cart', 'src/Hooks' ), 'src/Cart/LineRoles.php' );
		yield 'the form\'s build' => array( '/\$_POST\[\s*(CartHooks|self)::REQUEST/', array( 'src' ), 'src/Cart/PostedBuild.php' );
		yield 'the shop\'s session' => array( '/initialize_session\(/', array( 'src' ), 'src/Adapter/ShopSession.php' );
		// The 1.11.0 audit's ALL-E-2 (D-3403): what is left of a line to refund is added up in LineRefund::owed() alone.
		// ALL-E-3 (D-3404): the graphics' folder is found, and a file of it judged old, in one place each.
		yield 'the graphics\' folder' => array( '/UploadsFolder::of\(\s*Options::UPLOADS_FOLDER \. \'\/\' \. GraphicKeys::FOLDER/', array( 'src' ), 'src/Adapter/GraphicFileNames.php' );
		yield 'an old file of the graphics\' folder' => array( '/getMTime\(\)/', array( 'src/Adapter' ), 'src/Adapter/OldGraphicFile.php' );
		// ALL-D-4 and ALL-D-5 (D-3407): the list's separator and the brand facet's legend are each written once.
		yield 'the list\'s separator' => array( "/_x\\( ', ', 'between values in a list'/", array( 'src', 'templates' ), 'src/Words/Listed.php' );
		yield 'the brand facet\'s legend' => array( "/__\\( 'Brand', /", array( 'src', 'templates' ), 'src/Words/BrandWords.php' );
		// ALL-F-3 and ALL-F-4 (D-3414): the order type's edit capability is read in one place, and the staff rule is
		// asked with the order's own type in one place.
		yield 'the order type\'s edit capability' => array( '/get_post_type_object\(/', array( 'src' ), 'src/Support/StaffSeesGraphic.php' );
		yield 'the staff rule, with the order\'s type' => array( '/StaffSeesGraphic::may\(/', array( 'src' ), 'src/Support/StaffSeesOrder.php' );
		// ALL-F-5 (D-3417): a deck line's review is read from its meta in one place.
		yield 'a deck line\'s review, from its meta' => array( '/get_meta\(\s*GraphicLineKeys::REVIEW/', array( 'src' ), 'src/Support/ReviewMeta.php' );
		// ALL-F-7 (D-3419): the build's fields are described once, for the route and the ability.
		yield 'the kit\'s field described' => array( '/The kit product\\\\\'s ID\./', array( 'src' ), 'src/Rest/BuildFieldWords.php' );
		yield 'the picks\' field described' => array( '/The picks: each of the kit/', array( 'src' ), 'src/Rest/BuildFieldWords.php' );
		yield 'assembly\'s field described' => array( '/Whether the shop assembles the build\. Left out/', array( 'src' ), 'src/Rest/BuildFieldWords.php' );
		// ALL-F-11 (D-3420): an options row is taken as a lock, or a stale one taken over, in one place.
		yield 'an options row taken as a lock' => array( '/INSERT IGNORE INTO %i \(option_name/', array( 'src' ), 'src/Repository/OptionLock.php' );
		// ALL-F-12 (D-3421): a finding's fields, for the CLI and the ability, are built in one place.
		yield 'a finding\'s fields' => array( '/\'message\'\s*=> FindingSentence::of\(/', array( 'src' ), 'src/Admin/Check/FindingRecord.php' );
		// W1-11 (D-3957): the account an email address names is read in one place.
		yield 'the account an email address names' => array( "/get_user_by\\(\\s*'email'/", array( 'src' ), 'src/Privacy/PrivacyAccount.php' );
		yield 'what is left of a line to refund' => array( '/array_sum\(\s*\$left\s*\)/', array( 'src' ), 'src/Adapter/LineRefund.php' );
		// The 1.13.0 audit's W4-1 (D-3955): the cart picture's class is written once, where the theme's classes are.
		yield 'the cart picture\'s class' => array( '/cbuild-cart-picture/', array( 'src' ), 'src/Support/ThemeClasses.php' );
		// W4-10 (D-3956): a graphic's refusal is built as the Store API's error, and said as the form's notice, in one place.
		yield 'a graphic\'s refusal as the Store API\'s error' => array( '/GraphicRefusalStatus::of\(/', array( 'src' ), 'src/Cart/GraphicRefused.php' );
		yield 'a graphic\'s refusal as the form\'s notice' => array( '/wc_add_notice\(\s*esc_html\(\s*ProofWords::refused\(/', array( 'src' ), 'src/Cart/GraphicRefused.php' );
		// W4-11 and W1-11 (D-3956, D-3957): a number from what WordPress passes is Cast::int()'s, in the cart and the
		// privacy hooks.
		yield 'a number cast from mixed' => array( '/is_numeric\([^;]*\?\s*\(int\)/', array( 'src/Cart', 'src/Privacy', 'src/Support' ), 'src/Support/Cast.php' );
		// The 1.13.0 audit's W4-9 and W4-13 (D-3955): the graphic a kit line's deck line carries in the cart, and the one an
		// order's line carries, are each read in one place. The Adapter's own read of an order line stays, as the Adapter
		// may not reach Order (deptrac).
		yield 'the graphic on a kit line\'s deck line' => array( '/GraphicLine::read\(\s*ShopCart::item\(/', array( 'src' ), 'src/Cart/DeckLineGraphic.php' );
		yield 'the graphic an order\'s line carries' => array( '/GraphicLine::read\(\s*\$item->get_meta\(\s*GraphicLineKeys::LINE/', array( 'src/Order' ), 'src/Order/ItemGraphic.php' );
	}
}

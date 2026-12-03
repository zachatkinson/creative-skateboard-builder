<?php
/**
 * The admin kit's own words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\KitWords;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-49 and C-50 (D-1231): the kit's words in one class, the mount's delegates for the previous
 * release saying the same.
 */
#[CoversClass( KitWords::class )]
final class KitWordsTest extends TestCase {

	public function test_the_kit_says_how_many_more_rows_a_table_has(): void {
		self::assertSame( 'And 1 more.', KitWords::more( 1 ) );
		self::assertSame( 'And 1,200 more.', KitWords::more( 1200 ) );
	}

	public function test_a_lists_words_name_its_menu_as_a_table_does(): void {
		self::assertSame( KitWords::menu(), KitWords::list()['actions'] );
		self::assertSame( 'Actions for %s', KitWords::menu() );
		self::assertSame( KitWords::list(), Mount::words(), 'the previous release\'s call says the same' );
		self::assertSame( KitWords::menu(), Mount::menu() );
	}
}

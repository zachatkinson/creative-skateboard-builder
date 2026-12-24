<?php
/**
 * What the settings screen's admin kit says beside its controls, from the one description the page with no script is
 * drawn from too.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards;
use CreativeBranding\SkateboardBuilder\Admin\Settings\TabForm;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.11.0 review, #363: the kit drew no card's description and only each field's short help, so #347's
 * sentence on the kits that keep their own features and #353's quoted reasons were only on the page the kit hides.
 */
final class KitWordsTest extends TestCase {

	/**
	 * The kit's form, by card id and by field id.
	 *
	 * @return array{cards: array<string, array<string, mixed>>, fields: array<string, array<string, mixed>>}
	 */
	private static function form(): array {
		$form = TabForm::of( array(), array(), array(), Errors::none() )->toArray();
		self::assertIsArray( $form['cards'] );
		self::assertIsArray( $form['fields'] );
		return array(
			'cards'  => array_column( $form['cards'], null, 'id' ),
			'fields' => array_column( $form['fields'], null, 'id' ),
		);
	}

	public function test_each_card_says_under_its_heading_what_it_is_for(): void {
		$cards = self::form()['cards'];
		foreach ( array_keys( Cards::all() ) as $key ) {
			self::assertNotSame( '', $cards[ $key ]['description'] ?? '', $key . ' has a description' );
			self::assertLessThanOrEqual( 140, mb_strlen( (string) $cards[ $key ]['description'] ), $key . '\'s, a help\'s length (M15\'s principle 4)' );
		}
		// The three the page says in 140 characters or fewer are the page's own words, written once.
		foreach ( array( Cards::SPECS, Cards::PRICING, Cards::KITS ) as $key ) {
			self::assertSame( Cards::all()[ $key ]['desc'], $cards[ $key ]['description'], $key );
		}
		self::assertStringContainsString( 'A kit set up before these defaults existed keeps its own features, and is listed under the cards.', (string) $cards['switches']['description'], '#347' );
		self::assertStringContainsString( 'The address is never stored', (string) $cards[ Cards::REQUESTS ]['description'] );
		// The 1.12.0 audit's UX-2 (D-3752): the help stands in for the description, so it names the address itself.
		self::assertStringStartsWith( 'Counts each visitor\'s requests by IP address. The address is never stored', (string) $cards[ Cards::REQUESTS ]['description'] );
		// Quoting the Build tab's switch by its own label (the 1.14.0 audit's ADM-402, D-4150).
		self::assertStringContainsString( '"Your own graphic" switch', (string) $cards['graphics']['description'] );
		self::assertStringContainsString( 'print supplier\'s own file spec', (string) $cards['printing']['description'] );
	}

	public function test_the_reasons_say_what_one_typed_replaces_and_list_the_plugins_three_to_copy(): void {
		$form   = self::form();
		$fields = $form['fields'];
		self::assertStringContainsString( 'A reason typed here takes the place of all three', (string) ( $fields['graphic_refusals']['description'] ?? '' ), '#353, in the help tied to the field' );
		$own = $fields['graphic_refusals_own'] ?? array();
		self::assertSame( 'The plugin\'s own reasons', $own['label'] ?? null );
		self::assertTrue( $own['readOnly'] ?? false, 'a line only read, which posts nothing' );
		self::assertSame( '"The graphic uses art you don\'t own or have permission to print.", "The graphic is too low in resolution to print well on the deck." and "The graphic shows something the shop doesn\'t print."', $own['value'] ?? null, 'quoted, to copy, as the page\'s note quotes them' );
		self::assertStringContainsString( (string) $own['value'], Terms::described()['graphic_refusals']['note'], 'the same words the page shows' );
		$printing = $form['cards']['printing']['fields'];
		self::assertIsArray( $printing );
		self::assertSame( array( 'graphic_refusals', 'graphic_refusals_own' ), array_slice( $printing, -2 ), 'under the field it is for' );
	}
}

<?php
/**
 * Each admin form described once: the page with no script and the admin kit agree.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Assembly;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards;
use CreativeBranding\SkateboardBuilder\Admin\Settings\TermField;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Admin\SettingsPage;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * S3-1 and S6-6 (the 1.6.0 audit, D-1175): a Settings card and the Build tab's Assembly card are each described once,
 * so the page with no script and the admin kit name each control alike, label it alike, help with it alike and hold
 * it to the same limits; and every field of the kit's goes to a control the page drew.
 */
final class AdminFormPairsTest extends IntegrationTestCase {

	public function set_up(): void {
		parent::set_up();
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
		require_once WC_ABSPATH . 'includes/admin/settings/class-wc-settings-page.php';
	}

	public function test_each_of_the_terms_is_the_same_control_on_the_page_and_in_the_kit(): void {
		foreach ( Terms::rows( array() ) as $name => $row ) {
			$field = TermField::of( $name, Terms::described()[ $name ], '' );
			$kit   = $field->toArray();
			self::assertSame( \CreativeBranding\SkateboardBuilder\Admin\Settings\Controls::term( $name ), $field->controlId(), $name . ': the kit writes into the page\'s control' );
			self::assertSame( \CreativeBranding\SkateboardBuilder\Admin\Settings\Controls::termName( $name ), $kit['name'], $name . ': the same name' );
			self::assertSame( $row['label'], $kit['label'], $name . ': the same label' );
			// A whole number's help says its range and unit after it, which TermsTest holds (D-2259).
			$help = Terms::described()[ $name ]['help'];
			self::assertSame( $help, substr( (string) ( $kit['description'] ?? null ), 0, strlen( $help ) ), $name . ': the description\'s help' );
			self::assertSame( '' === $row['note'], '' === ( $kit['description'] ?? '' ), $name . ': help on both or neither' );
			$rules = is_array( $kit['rules'] ?? null ) ? $kit['rules'] : array();
			if ( isset( $rules['max'] ) ) {
				self::assertIsInt( $row['max'] ?? null );
				self::assertSame( strlen( (string) $rules['max'] ), $row['max'], $name . ': the page takes the kit\'s greatest value, no longer' );
			} else {
				self::assertSame( $row['max'] ?? null, $rules['maxLength'] ?? null, $name . ': the same longest value' );
			}
			self::assertSame( $row['options'] ?? null, self::choices( $kit ), $name . ': the same choices' );
		}
	}

	public function test_every_field_of_the_kits_goes_to_a_control_the_page_drew(): void {
		$page = new SettingsPage( $this->service( ShopSettings::class ), $this->service( SettingsEditor::class ) );
		ob_start();
		$page->output();
		$html = (string) ob_get_clean();
		$form = $page->form();
		$seen = 0;
		foreach ( $form->ids() as $id ) {
			$control = $form->control( $id );
			if ( null === $control ) {
				continue;
			}
			++$seen;
			self::assertStringContainsString( 'id="' . $control . '"', $html, $id . ' goes to a control the page drew' );
		}
		// Counted from the cards, not by hand (the 1.13.0 audit's T1-6): the mapping, the order and each card's every term,
		// so a loop that met no control, or a term drawn with none, fails.
		$terms = array_merge( ...array_values( array_column( Cards::all(), 'terms' ) ) );
		self::assertGreaterThan( 2, count( $terms ), 'the cards hold terms' );
		self::assertSame( 2 + count( $terms ), $seen, 'the mapping, the order and every term of every card' );
	}

	public function test_the_assembly_card_is_the_same_controls_on_the_tab_and_in_the_kit(): void {
		$drawn = array();
		foreach ( ( new Assembly( new Fields() ) )->groups( array(), array() )[0]['fields'] as $row ) {
			$drawn[ $row['id'] ] = $row;
		}
		$form = Assembly::form( array(), array() );
		$seen = 0;
		foreach ( $form['fields'] as $field ) {
			$control = $field->controlId();
			if ( null === $control ) {
				continue;
			}
			++$seen;
			$kit = $field->toArray();
			self::assertArrayHasKey( $control, $drawn, $kit['id'] . ' goes to a control the tab drew' );
			$row = $drawn[ $control ];
			self::assertSame( $row['name'], $kit['name'], $kit['id'] . ': the same name' );
			self::assertSame( $row['label'], $kit['label'], $kit['id'] . ': the same label' );
			self::assertSame( '' === $row['note'], '' === ( $kit['description'] ?? '' ), $kit['id'] . ': help on both or neither' );
			$rules = is_array( $kit['rules'] ?? null ) ? $kit['rules'] : array();
			self::assertSame( 0 === $row['max'] ? null : $row['max'], $rules['maxLength'] ?? null, $kit['id'] . ': the same longest value' );
			if ( array() !== $row['options'] ) {
				self::assertSame( $row['options'], self::choices( $kit ), $kit['id'] . ': the same choices' );
			}
		}
		self::assertSame( count( $drawn ), $seen, 'every control the tab drew has its field in the kit' );
	}

	/**
	 * A field's choices as value => label.
	 *
	 * @param array<string, mixed> $kit The field as the script reads it.
	 * @return array<string, string>|null
	 */
	private static function choices( array $kit ): ?array {
		if ( ! is_array( $kit['elements'] ?? null ) ) {
			return null;
		}
		$choices = array();
		foreach ( $kit['elements'] as $element ) {
			$choices[ (string) $element['value'] ] = (string) $element['label'];
		}
		return $choices;
	}
}

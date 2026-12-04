<?php
/**
 * What the Build tab's save reads, on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\KeptRefusal;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\PostedTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Save;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The cohesion review's C-91 (D-1227): the save reads what the tab posted and what a refused save kept, so the tab
 * only draws.
 *
 * @coversNothing
 */
final class BuildTabSaveReadTest extends IntegrationTestCase {

	public function tear_down(): void {
		unset( $_POST[ BuildTab::FIELD ] );
		parent::tear_down();
	}

	public function test_what_the_tab_posted_is_read_as_plain_text_a_field_of_lines_keeping_them(): void {
		self::assertNull( PostedTab::read(), 'nothing posted' );
		$_POST[ BuildTab::FIELD ] = 'not a form';
		self::assertNull( PostedTab::read(), 'a post that is not the tab' );
		$_POST[ BuildTab::FIELD ] = array(
			'slots'    => array(
				array(
					'label' => "Deck\\'s <b>top</b>\nline",
					'help'  => "One\nTwo <script>x</script>",
					'units' => array( 5 ),
				),
			),
			'assembly' => array( 'returns_notice' => "A\nB" ),
			'picture'  => 7,
		);
		self::assertSame(
			array(
				'slots'    => array(
					array(
						'label' => "Deck's top line",
						'help'  => "One\nTwo",
						'units' => array( '' ),
					),
				),
				'assembly' => array( 'returns_notice' => "A\nB" ),
				'picture'  => '',
			),
			PostedTab::read()
		);
	}

	public function test_what_a_refused_save_kept_is_read_once_for_the_person_who_sent_it(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		self::assertSame( array( array(), array() ), KeptRefusal::take( 41 ), 'nothing kept' );
		set_transient(
			Save::transient( 41 ),
			array(
				'refused'  => array( 'rules' => array( 'schema_version' => 1 ) ),
				'problems' => array( array( 'field' => 'x' ) ),
			)
		);
		self::assertSame( array( array( 'rules' => array( 'schema_version' => 1 ) ), array( array( 'field' => 'x' ) ) ), KeptRefusal::take( 41 ) );
		self::assertFalse( get_transient( Save::transient( 41 ) ), 'read once' );
		set_transient( Save::transient( 41 ), 'damaged' );
		self::assertSame( array( array(), array() ), KeptRefusal::take( 41 ) );
	}
}

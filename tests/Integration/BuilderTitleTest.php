<?php
/**
 * The page's title with a build: its step first, and the clean page its own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\PageTitle;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * Spec, The builder: a page with a build says its step first in its title, a page with no builder or a hidden kit does
 * not, and the store is told what goes around each step.
 */
final class BuilderTitleTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\RendersTheBuilder;

	public function test_a_page_with_a_build_says_its_step_first_in_its_title_and_the_clean_page_keeps_its_own(): void {
		$page = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Build a complete',
				'post_content' => '<!-- wp:group --><div><!-- wp:creative-skateboard-builder/builder {"kit":' . $this->kit . '} /--></div><!-- /wp:group -->',
			)
		);
		$this->go_to( (string) get_permalink( $page ) );
		$clean = wp_get_document_title();
		self::assertStringStartsWith( 'Build a complete', $clean, 'the clean page is the one search engines index' );

		$_GET[ BuildLink::PARAM ] = array( 'deck' => (string) $this->parts['deck 8.5'] );
		self::assertSame( 'Build a complete – Test Blog', PageTitle::base(), 'the page\'s own title, as text' );
		self::assertSame( 'Step 2 of 7: Trucks - Build a complete – Test Blog', wp_get_document_title() );

		$_GET[ BuildLink::PARAM ] = array( 'step' => 'review' );
		self::assertSame( 'Error: Step 1 of 7: Deck - Build a complete – Test Blog', wp_get_document_title(), 'an error summary is shown' );
	}

	public function test_a_kits_page_with_a_build_says_its_step_and_a_page_with_no_builder_or_a_hidden_kit_does_not(): void {
		$this->go_to( (string) get_permalink( $this->kit ) );
		$_GET[ BuildLink::PARAM ] = array( 'deck' => (string) $this->parts['deck 8.5'] );
		self::assertStringStartsWith( 'Step 2 of 7: Trucks - ', wp_get_document_title() );

		$plain = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'About',
			)
		);
		$this->go_to( (string) get_permalink( $plain ) );
		$_GET[ BuildLink::PARAM ] = array( 'deck' => (string) $this->parts['deck 8.5'] );
		self::assertSame( 'About &#8211; Test Blog', wp_get_document_title() );

		$hidden = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Hidden kit',
				'post_content' => '<!-- wp:creative-skateboard-builder/builder {"kit":' . $this->kit . '} /-->',
			)
		);
		wp_update_post(
			array(
				'ID'          => $this->kit,
				'post_status' => 'draft',
			)
		);
		$this->go_to( (string) get_permalink( $hidden ) );
		$_GET[ BuildLink::PARAM ] = array( 'deck' => (string) $this->parts['deck 8.5'] );
		self::assertSame( 'Hidden kit &#8211; Test Blog', wp_get_document_title() );
	}

	public function test_the_store_is_told_what_goes_around_each_step_in_the_title(): void {
		self::assertSame(
			array(
				'before' => '',
				'after'  => ' - Build a complete – Test Blog',
			),
			PageTitle::around( 'Build a complete – Test Blog' )
		);
	}
}

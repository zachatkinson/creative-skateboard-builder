<?php
/**
 * Where the builder is drawn: the kit's own page, its template, another page and the Builder block.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\BuilderUrl;
use CreativeBranding\SkateboardBuilder\Front\PageHooks;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WP_Block_Type_Registry;

/**
 * Spec, The builder: the kit's page and the Builder block render one builder; a kit a visitor may not see renders
 * nothing; the kit's page takes the kit template in a block theme and the page's width in a classic one, or sends a
 * visitor to the page the shop names, with the build.
 */
final class BuilderKitPageTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\RendersTheBuilder {
		tear_down as private tearDownBuilder;
	}

	/**
	 * The Builder block as the plugin registered it, kept while a test registers one of its own: the block registry is
	 * the process's, and WordPress's test case resets it only for core's own tests (the 1.13.0 audit's T1-1).
	 */
	private ?\WP_Block_Type $registered = null;

	public function tear_down(): void {
		if ( null !== $this->registered ) {
			if ( WP_Block_Type_Registry::get_instance()->is_registered( PageHooks::BLOCK ) ) {
				unregister_block_type( PageHooks::BLOCK );
			}
			register_block_type( $this->registered );
			$this->registered = null;
		}
		$this->tearDownBuilder();
	}

	/**
	 * The Builder block registered again with a renderer of the test's own, as a request has: the plugin's is put back
	 * after the test.
	 *
	 * @param PageHooks|null $hooks The hooks that register it, or a fresh set.
	 */
	private function ownBlock( ?PageHooks $hooks = null ): void {
		$this->registered ??= WP_Block_Type_Registry::get_instance()->get_registered( PageHooks::BLOCK );
		unregister_block_type( PageHooks::BLOCK );
		( $hooks ?? new PageHooks( fn(): BuilderPage => $this->page(), $this->service( \CreativeBranding\SkateboardBuilder\Front\BuilderPlace::class ) ) )->block();
	}

	public function test_a_kit_a_visitor_may_not_see_renders_nothing_and_a_page_renders_one_builder(): void {
		$page = $this->page();
		self::assertNotSame( '', $page->render( $this->kit, new BuildLink(), get_permalink( $this->kit ) ) );
		self::assertSame( '', $page->render( $this->kit, new BuildLink(), get_permalink( $this->kit ) ), 'The second builder on a page.' );

		$kit = wc_get_product( $this->kit );
		$kit->set_status( 'draft' );
		$kit->save();
		self::assertSame( '', $this->page()->render( $this->kit, new BuildLink(), '' ) );
		self::assertSame( '', $this->page()->render( $this->parts['deck 8.0'], new BuildLink(), '' ), 'A product that is no kit.' );
	}

	public function test_a_kits_builder_is_on_its_own_page_unless_the_shop_names_another_on_the_site(): void {
		self::assertSame( get_permalink( $this->kit ), BuilderUrl::of( $this->kit ) );

		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		add_filter( 'cbuild_builder_url', static fn( mixed $url, int $kit ): mixed => $kit > 0 ? get_permalink( $page ) : $url, 10, 2 );
		self::assertSame( get_permalink( $page ), BuilderUrl::of( $this->kit ) );

		remove_all_filters( 'cbuild_builder_url' );
		add_filter( 'cbuild_builder_url', static fn(): string => 'https://elsewhere.example/build/' );
		self::assertSame( get_permalink( $this->kit ), BuilderUrl::of( $this->kit ), 'Another site is no answer: the link would send a shopper off the shop.' );

		remove_all_filters( 'cbuild_builder_url' );
		add_filter( 'cbuild_builder_url', static fn(): int => 5 );
		self::assertSame( get_permalink( $this->kit ), BuilderUrl::of( $this->kit ), 'An answer that is no address is none.' );
	}

	public function test_a_kits_own_page_gives_the_builder_the_width_with_no_gallery_and_no_price_under_its_title(): void {
		// Cowork's review, should-fix 2 and 3: on a classic theme the builder had the summary column beside the
		// gallery's placeholder, and the assembly fee stood under the kit's title as the board's price.
		$hooks = new PageHooks( fn(): BuilderPage => $this->page(), $this->service( \CreativeBranding\SkateboardBuilder\Front\BuilderPlace::class ) );
		$this->go_to( get_permalink( $this->kit ) );
		$hooks->kitLayout();

		self::assertFalse( has_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images' ) );
		self::assertFalse( has_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash' ) );
		self::assertFalse( has_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price' ) );
		self::assertContains( 'cbuild-kit-page', get_body_class() );
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		self::assertSame( '', apply_filters( 'woocommerce_get_price_html', '<span>$15.00</span>', wc_get_product( $this->kit ) ), 'a block theme\'s price block asks the same' );
		self::assertSame( '<span>$9</span>', apply_filters( 'woocommerce_get_price_html', '<span>$9</span>', wc_get_product( $this->parts['deck 8.0'] ) ), 'a part in the related products keeps its price' );
		// phpcs:enable
		self::assertTrue( wp_style_is( BuilderPage::STYLE, 'enqueued' ), 'the layout is in the head, so nothing moves as the builder arrives' );
		self::assertStringContainsString( 'body.cbuild-kit-page div.product div.summary', implode( '', (array) wp_styles()->get_data( BuilderPage::STYLE, 'after' ) ) );

		remove_all_actions( 'body_class' );
		add_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
		add_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
		add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		remove_all_filters( 'woocommerce_get_price_html' );
		wp_dequeue_style( BuilderPage::STYLE );
		$this->go_to( get_permalink( $this->parts['deck 8.0'] ) );
		$hooks->kitLayout();
		self::assertSame( 20, has_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images' ), 'a product that is no kit keeps its page' );
		self::assertNotContains( 'cbuild-kit-page', get_body_class() );

		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		add_filter( 'cbuild_builder_url', static fn(): string => (string) get_permalink( $page ) );
		$this->go_to( get_permalink( $this->kit ) );
		$hooks->kitLayout();
		remove_all_filters( 'cbuild_builder_url' );
		self::assertSame( 20, has_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images' ), 'nor does a kit whose builder is elsewhere' );
	}

	public function test_the_kits_page_sends_a_visitor_to_the_builders_page_with_the_build(): void {
		$hooks = new PageHooks( fn(): BuilderPage => $this->page(), $this->service( \CreativeBranding\SkateboardBuilder\Front\BuilderPlace::class ) );
		$this->go_to( get_permalink( $this->kit ) );
		self::assertNull( ( new \ReflectionMethod( $hooks, 'elsewhere' ) )->invoke( $hooks ), 'The builder is on the kit\'s page.' );

		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		add_filter( 'cbuild_builder_url', static fn(): string => (string) get_permalink( $page ) );
		$_GET[ BuildLink::PARAM ] = array(
			'deck' => (string) $this->parts['deck 8.5'],
			'step' => 'trucks',
		);
		self::assertSame(
			add_query_arg( array( 'cbuild' => array( 'deck' => (string) $this->parts['deck 8.5'], 'step' => 'trucks' ) ), (string) get_permalink( $page ) ),
			( new \ReflectionMethod( $hooks, 'elsewhere' ) )->invoke( $hooks )
		);

		$this->go_to( get_permalink( $this->parts['deck 8.0'] ) );
		self::assertNull( ( new \ReflectionMethod( $hooks, 'elsewhere' ) )->invoke( $hooks ), 'A product that is no kit stays where it is.' );
		remove_all_filters( 'cbuild_builder_url' );
	}

	public function test_the_block_renders_the_same_builder_through_wordpress_and_nothing_without_a_kit(): void {
		self::assertTrue( WP_Block_Type_Registry::get_instance()->is_registered( PageHooks::BLOCK ), 'The build wrote build/builder/block.json.' );
		$type = WP_Block_Type_Registry::get_instance()->get_registered( PageHooks::BLOCK );
		self::assertNotNull( $type );
		self::assertSame( 3, $type->api_version );
		self::assertTrue( $type->supports['interactivity'] );
		self::assertFalse( $type->supports['multiple'] );

		// A block of its own, with a renderer of its own, as a request has.
		$this->ownBlock();
		$html = do_blocks( '<!-- wp:creative-skateboard-builder/builder {"kit":' . $this->kit . '} /-->' );
		self::assertSame( 'Step 1 of 7: Choose your deck', self::text( self::dom( $html ), '//h2[contains(@class,"cbuild__heading")]' ), 'Its directives processed by WordPress.' );
		self::assertSame( 3, self::dom( $html )->query( '//button[contains(@class,"cbuild-width__option")]' )->length, 'Each width and All widths, once: the directives were processed once.' );
		// Full width unless the editor chose otherwise, as the kit's template places it: in a theme's content column a
		// desktop's builder was stacked, its stage over its cards (D-283).
		self::assertStringContainsString( 'alignfull', (string) self::dom( $html )->query( '//*[contains(concat(" ",normalize-space(@class)," ")," cbuild ")]' )->item( 0 )?->attributes?->getNamedItem( 'class' )?->nodeValue );
		$this->ownBlock();
		self::assertStringContainsString( 'alignwide', do_blocks( '<!-- wp:creative-skateboard-builder/builder {"kit":' . $this->kit . ',"align":"wide"} /-->' ) );
		// The auditor's 1.0.0 minor 10: None in the editor stores an empty align where the block has a default
		// (wp-includes/js/dist/block-editor.js:85184-85191), and the builder takes the content column's width.
		$this->ownBlock();
		$none = (string) self::dom( do_blocks( '<!-- wp:creative-skateboard-builder/builder {"kit":' . $this->kit . ',"align":""} /-->' ) )->query( '//*[contains(concat(" ",normalize-space(@class)," ")," cbuild ")]' )->item( 0 )?->attributes?->getNamedItem( 'class' )?->nodeValue;
		self::assertStringContainsString( 'cbuild', $none );
		self::assertStringNotContainsString( 'alignfull', $none );
		self::assertStringNotContainsString( 'alignwide', $none, 'WordPress writes a bare "align", no width' );

		$this->ownBlock();
		self::assertSame( '', trim( do_blocks( '<!-- wp:creative-skateboard-builder/builder /-->' ) ) );
	}

	// Spec: Where it renders. A block theme gives a kit's page the plugin's template; a classic theme gets the builder
	// before the summary, with the product's name as the h1 in place of the summary's title.
	public function test_a_kits_page_takes_the_kit_template_in_a_block_theme_and_the_page_width_in_a_classic_one(): void {
		$hooks = new PageHooks( fn(): BuilderPage => $this->page(), $this->service( \CreativeBranding\SkateboardBuilder\Front\BuilderPlace::class ) );
		$template = get_block_template( 'creative-skateboard-builder//' . PageHooks::TEMPLATE );
		self::assertNotNull( $template, 'registered on init' );
		self::assertStringContainsString( '<!-- wp:creative-skateboard-builder/builder {"title":true,"align":"full"} /-->', $template->content );
		self::assertStringContainsString( '<!-- wp:woocommerce/product-details', $template->content, 'the description, specs and reviews under it' );

		$theme = get_stylesheet();
		self::assertTrue( wp_get_theme( 'twentytwentyfive' )->exists(), 'wp-env installs Twenty Twenty-Five' );
		switch_theme( 'twentytwentyfive' );
		$this->go_to( get_permalink( $this->kit ) );
		self::assertSame( array( PageHooks::TEMPLATE, 'single-product', 'single' ), $hooks->hierarchy( array( 'single-product', 'single' ) ) );
		$this->go_to( get_permalink( $this->parts['deck 8.0'] ) );
		self::assertSame( array( 'single-product' ), $hooks->hierarchy( array( 'single-product' ) ), 'a product that is no kit keeps its template' );
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		add_filter( 'cbuild_builder_url', static fn(): string => (string) get_permalink( $page ) );
		$this->go_to( get_permalink( $this->kit ) );
		self::assertSame( array( 'single-product' ), $hooks->hierarchy( array( 'single-product' ) ), 'and so does a kit whose builder is elsewhere' );
		remove_all_filters( 'cbuild_builder_url' );
		switch_theme( $theme );
		$this->go_to( get_permalink( $this->kit ) );
		self::assertSame( array( 'single-product' ), $hooks->hierarchy( array( 'single-product' ) ), 'a classic theme has no block templates' );

		// The template's block names no kit: on a kit's page it is that kit's, with its name as the h1.
		$this->ownBlock( $hooks );
		$this->go_to( get_permalink( $this->kit ) );
		$dom = self::dom( do_blocks( '<!-- wp:creative-skateboard-builder/builder {"title":true} /-->' ) );
		self::assertSame( 'Complete', self::text( $dom, '//h1[@class="cbuild__title"]' ) );
		self::assertSame( (string) wc_get_page_permalink( 'shop' ), $dom->query( '//a[@class="cbuild__back"]' )->item( 0 )?->getAttribute( 'href' ) );

		$hooks->kitLayout();
		self::assertFalse( has_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title' ), 'the builder holds the h1' );
		self::assertFalse( has_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart' ), 'and the form' );
		self::assertSame( 5, has_action( 'woocommerce_before_single_product_summary', array( $hooks, 'kitWide' ) ), 'before the summary, at the page\'s width' );
		add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
		add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
		remove_all_actions( 'woocommerce_before_single_product_summary' );
		add_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
		add_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
		add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		remove_all_filters( 'woocommerce_get_price_html' );
		remove_all_actions( 'body_class' );
	}

	// S9-12 (WCAG 1.3.2 and 2.4.6): where the builder holds the page's h1, the h1 is the first heading a screen reader
	// meets, and the board is reached as a named region, not by a heading before it (D-1290). An element whose role is
	// none is no heading, and a closed dialog's is not read.
	public function test_the_builders_h1_is_its_first_heading_and_the_stage_is_a_named_region(): void {
		$hooks = new PageHooks( fn(): BuilderPage => $this->page(), $this->service( \CreativeBranding\SkateboardBuilder\Front\BuilderPlace::class ) );
		$this->ownBlock( $hooks );
		$this->go_to( get_permalink( $this->kit ) );
		$dom   = self::dom( do_blocks( '<!-- wp:creative-skateboard-builder/builder {"title":true} /-->' ) );
		$found = $dom->query( '((//h1|//h2|//h3|//h4|//h5|//h6)[not(@role="none" or @role="presentation")][not(ancestor::dialog)])[1]' );
		self::assertNotFalse( $found );
		$first = $found->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $first );
		self::assertSame( 'h1', $first->tagName, 'the first heading: ' . trim( $first->textContent ) );
		$stage = $dom->query( '//section[contains(concat(" ",@class," ")," cbuild__stage ")]' )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $stage, 'The stage is a section, a region once named.' );
		$name = $dom->query( '//*[@id="' . $stage->getAttribute( 'aria-labelledby' ) . '"]' )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $name, 'Named by an element on the page.' );
		self::assertSame( 'Your board', trim( $name->textContent ) );
	}
}

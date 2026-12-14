<?php
/**
 * The things to fix, counted the same by the Catalogue check, Site Health and WP-CLI.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\ReindexStore;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Service\ThingsToFix;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S3-4: what counts as a thing to fix was decided three ways. One rule now counts, for the check,
 * Site Health and WP-CLI.
 */
final class CheckCountTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\DrawsTheCheckScreen;

	/**
	 * The 1.6.0 audit's S3-4: what counts as a thing to fix was decided three ways. A failed reindex counted on the
	 * Catalogue check and not in Site Health, and WP-CLI failed on a part the shop keeps out. One rule now counts.
	 */
	public function test_the_catalogue_check_site_health_and_wp_cli_count_the_same_things_to_fix(): void {
		$this->service( ReindexStore::class )->save( ( new ReindexState( ReindexState::FAILED, 0, 0, 1 ) )->toArray() );
		$kept = new \WC_Product_Simple();
		$kept->set_name( 'Kept deck' );
		$kept->set_regular_price( '50' );
		$kept->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$kept->save();
		$kits  = new InMemoryKits();
		$check = $this->checkOf( $kits )->withKeptOut( $this->service( PartsKeptOut::class ) );
		$found = $check->run();
		self::assertEqualsCanonicalizing( array( CatalogueCheck::REINDEX_FAILED, CatalogueCheck::NOT_OFFERED ), array_map( static fn ( $finding ): string => $finding->code, $found ) );

		$this->signedInAs( 'shop_manager' );
		$page = self::checked( $this->screenOver( $check, $kits ) );
		self::assertStringContainsString( 'The check found 1 thing to fix.', $page, 'the Catalogue check' );
		self::assertSame( 1, Health::catalogue( $found )['findings'], 'Site Health' );
		self::assertSame( array( CatalogueCheck::REINDEX_FAILED ), array_map( static fn ( $finding ): string => $finding->code, ThingsToFix::among( $found ) ), 'WP-CLI, which exits 1 for these alone' );
	}
}

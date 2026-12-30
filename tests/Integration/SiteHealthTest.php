<?php
/**
 * Site Health, on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\MyBuildsAddress;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Port\Upkeep;
use CreativeBranding\SkateboardBuilder\Port\ImportExpiry;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Health\SiteInfo;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Adapter\WpPictureFiles;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Composition;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\ComposedLayers;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationState;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationStatus;
use CreativeBranding\SkateboardBuilder\Port\MigrationStore;
use CreativeBranding\SkateboardBuilder\Port\PictureFiles;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Health\GraphicMemoryHealth;
use CreativeBranding\SkateboardBuilder\Health\GraphicHealth;
use CreativeBranding\SkateboardBuilder\Health\SpaceHealth;
use CreativeBranding\SkateboardBuilder\Adapter\FolderDiskSpace;
use CreativeBranding\SkateboardBuilder\Port\DiskSpace;
use CreativeBranding\SkateboardBuilder\Health\SiteHealth;
use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\ReindexStore;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\IndexJobs;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Domain\Spec\IndexedSpec;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Service\PartRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartLooks;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecIndex;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\PartCatalogue;
use CreativeBranding\SkateboardBuilder\Port\PictureFailure;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\HeldImageMemory;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WP_REST_Request;

/**
 * Spec, Resilience: Site Health checks the specs index and failed jobs, and its Info tab lists the plugin's versions
 * and settings; a failure shows in Site Health.
 */
final class SiteHealthTest extends IntegrationTestCase {

	use HeldImageMemory;

	public function tear_down(): void {
		delete_option( Options::REINDEX );
		parent::tear_down();
	}

	/**
	 * The tests as Site Health gathers them, with the plugin's filter attached.
	 *
	 * @return array<string, mixed>
	 */
	private function tests(): array {
		$this->service( SiteHealth::class )->register();
		return (array) apply_filters( 'site_status_tests', array( 'direct' => array( 'core' => array( 'label' => 'Core' ) ), 'async' => array() ) );
	}

	/**
	 * A deck that takes a shopper's graphic, so the graphics' checks are added (D-2770).
	 */
	private static function offersGraphics(): void {
		$deck = new \WC_Product_Simple();
		$deck->set_name( 'Blank deck' );
		$deck->update_meta_data( GraphicKeys::DECK, TakesGraphic::YES );
		$deck->save();
	}

	public function test_site_health_gains_its_direct_tests_and_two_async_ones_and_keeps_its_own(): void {
		self::offersGraphics();
		$tests = $this->tests();
		$ids = array_keys( $tests['direct'] );
		self::assertSame( 'core', $ids[0] );
		// WooCommerce adds its own between.
		// On a network, a fourth: the must-use file that keeps deletions whole (#8, D-220).
		// From 1.10.0 the free space's (D-2549), then the image editor's (#294, D-2731) and the graphics' count (#297, D-2732),
		// then the graphics' name key's (D-2705), last, once a deck takes a graphic (D-2770), and before it the print file's
		// against ImageMagick's limits, the image library here (PERF-3, D-3052).
		$ours = is_multisite() ? array( 'cbuild_index', 'cbuild_jobs', 'cbuild_network', 'cbuild_graphic_space', 'cbuild_graphic_editor', 'cbuild_graphic_count', 'cbuild_graphic_print', 'cbuild_graphic_name_key' ) : array( 'cbuild_index', 'cbuild_jobs', 'cbuild_graphic_space', 'cbuild_graphic_editor', 'cbuild_graphic_count', 'cbuild_graphic_print', 'cbuild_graphic_name_key' );
		self::assertSame( array( $this->service( GraphicHealth::class ), 'editor' ), $tests['direct']['cbuild_graphic_editor']['test'], 'built when Site Health runs' );
		self::assertSame( 'good', $this->service( GraphicHealth::class )->editor()['status'], 'GD and Imagick save both types here' );
		self::assertSame( 'good', $this->service( GraphicHealth::class )->count()['status'], 'none kept here' );
		self::assertSame( $ours, array_slice( $ids, -count( $ours ) ) );
		// WooCommerce 11.3.0 adds an async test of its own before them (D-139). The pictures' test reads every drawn
		// part, so from 1.7.0 it is async too, under the ID 1.6.0 gave it (PERF-4, D-1775).
		self::assertSame( array( 'cbuild_catalogue', 'cbuild_pictures' ), array_slice( array_keys( $tests['async'] ), -2 ) );
		self::assertSame( array(), array_values( array_filter( array_keys( $tests['async'] ), static fn ( string $id ): bool => str_starts_with( $id, 'cbuild_' ) && ! in_array( $id, array( 'cbuild_catalogue', 'cbuild_pictures' ), true ) ) ) );
		self::assertArrayNotHasKey( 'cbuild_pictures', $tests['direct'], 'the page does not wait for it' );
		self::assertTrue( $tests['async']['cbuild_pictures']['has_rest'] );
		self::assertSame( rest_url( 'cbuild/v1/site-health/composed-pictures' ), $tests['async']['cbuild_pictures']['test'] );
		self::assertSame( array( $this->service( SiteHealth::class ), 'pictures' ), $tests['async']['cbuild_pictures']['async_direct_test'] );
		self::assertSame( 'The skateboard builder\'s specs index', $tests['direct']['cbuild_index']['label'] );
		self::assertIsCallable( $tests['direct']['cbuild_index']['test'] );
		self::assertIsCallable( $tests['direct']['cbuild_jobs']['test'] );
		// What another plugin broke is handed on as it came.
		self::assertSame( 'broken', $this->service( SiteHealth::class )->tests( 'broken' ) );
		self::assertSame( 'broken', $this->service( SiteHealth::class )->info( 'broken' ) );
	}

	// D-2238: where GD's memory holds shoppers' graphics below the setting, a direct test says so; under Imagick none.
	public function test_site_health_says_when_gds_memory_holds_the_graphics_below_the_setting(): void {
		self::offersGraphics();
		self::withImageMemory( '64M', self::memoryOver( 64 ), null, fn() => $this->gdMemorySaid() );
	}

	/**
	 * Site Health's direct test for GD's memory, under Imagick and under GD.
	 */
	private function gdMemorySaid(): void {
		$gd     = static fn(): array => array( 'WP_Image_Editor_GD' );
		$magick = static fn(): array => array( 'WP_Image_Editor_Imagick' );
		try {
			$this->service( GraphicMemoryHealth::class )->register();
			add_filter( 'wp_image_editors', $magick );
			$tests = (array) apply_filters( 'site_status_tests', array( 'direct' => array() ) );
			self::assertArrayNotHasKey( 'cbuild_graphic_memory', (array) $tests['direct'], 'Imagick\'s memory is not PHP\'s' );
			remove_filter( 'wp_image_editors', $magick );
			add_filter( 'wp_image_editors', $gd );
			$tests = (array) apply_filters( 'site_status_tests', array( 'direct' => array() ) );
			$test  = (array) $tests['direct']['cbuild_graphic_memory'];
			self::assertSame( array( $this->service( GraphicMemoryHealth::class ), 'memory' ), $test['test'] );
			$result = $this->service( GraphicMemoryHealth::class )->memory();
			self::assertSame( 'recommended', $result['status'] );
			self::assertMatchesRegularExpression( '/^Shoppers\' graphics are held to [0-3]\.\d megapixels by PHP\'s memory$/', $result['label'] );
		} finally {
			remove_filter( 'wp_image_editors', $gd );
			remove_filter( 'wp_image_editors', $magick );
		}
	}

	public function test_the_index_is_good_until_a_reindex_stalls_or_fails(): void {
		$tests = $this->tests();
		$index = $tests['direct']['cbuild_index']['test'];

		$result = $index();
		self::assertSame( 'good', $result['status'] );
		self::assertSame( 'cbuild_index', $result['test'] );
		self::assertSame( 'The skateboard builder\'s specs index is up to date', $result['label'] );
		self::assertSame( array( 'label' => 'Skateboard builder', 'color' => 'blue' ), $result['badge'] );
		self::assertSame( '', $result['actions'] );

		// Asked for, with its job waiting: under way.
		$this->service( IndexJobs::class )->requestReindex();
		$result = $index();
		self::assertSame( 'good', $result['status'] );
		self::assertSame( 'The skateboard builder\'s specs index is being rebuilt', $result['label'] );

		// Its job lost: stalled, with the way to start it again.
		as_unschedule_all_actions( Options::JOB_REINDEX );
		$result = $index();
		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( 'orange', $result['badge']['color'] );
		self::assertSame( 'The skateboard builder\'s specs index stopped part way', $result['label'] );
		self::assertStringContainsString( 'Start it again with &quot;Read every part again&quot; on the Catalogue check.', $result['description'] );
		self::assertStringContainsString( 'page=cbuild&#038;tab=check">Open the Catalogue check</a>', $result['actions'] );
		// The M9 audit's minor 3: a count is said through _n().
		$this->service( ReindexStore::class )->save( ( new ReindexState( ReindexState::CATALOGUE, 1, 1, 1 ) )->toArray() );
		self::assertStringContainsString( 'got as far as 1 part and has no job', $index()['description'] );

		$this->service( ReindexStore::class )->save( ( new ReindexState( ReindexState::FAILED, 0, 0, 1, null, false, ReindexState::MAX_FAILURES, '<b>gone</b>' ) )->toArray() );
		$result = $index();
		self::assertSame( 'critical', $result['status'] );
		self::assertSame( 'red', $result['badge']['color'] );
		self::assertSame( 'The skateboard builder\'s specs index was not rebuilt', $result['label'] );
		self::assertStringStartsWith( '<p>Reading every part again stopped after five failures', $result['description'] );
		self::assertStringContainsString( 'Start it again with &quot;Read every part again&quot; on the Catalogue check.', $result['description'] );
		self::assertStringContainsString( 'page=cbuild&#038;tab=check">Open the Catalogue check</a>', $result['actions'] );
		self::assertStringNotContainsString( 'gone', $result['description'] . $result['actions'], 'the error stays in the log' );
	}

	public function test_a_failed_job_reaches_site_health_with_where_to_look(): void {
		$tests = $this->tests();
		$jobs  = $tests['direct']['cbuild_jobs']['test'];
		self::assertSame( 'good', $jobs()['status'] );
		self::assertSame( 'No background job of the skateboard builder has failed', $jobs()['label'] );
		self::assertSame( '', $jobs()['actions'] );

		\ActionScheduler::store()->mark_failure( (string) as_enqueue_async_action( Options::JOB_INDEX_PART, array( 'part' => 1 ), Options::QUEUE_GROUP ) );
		$result = $jobs();
		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( 'cbuild_jobs', $result['test'] );
		self::assertSame( '1 background job of the skateboard builder has failed', $result['label'] );
		self::assertStringContainsString( 'page=wc-status&#038;tab=action-scheduler&#038;status=failed">See the failed jobs</a>', $result['actions'] );
		self::assertStringContainsString( 'page=cbuild&#038;tab=check">Open the Catalogue check</a>', $result['actions'] );
	}

	// The 1.9.0 release audit's UPD-2 (D-2276): the graphics' retention is filed in the upkeep group, which Site Health
	// left out for the import's expiry (D-1767); its failure is personal data kept past its time, so it is counted. The
	// upkeep group's other jobs still are not.
	// The release audit's UPD-3 and UPD-6 (D-2835): the print file's jobs have a group of their own, and a failed one
	// is counted, with words that fit any of the plugin's jobs.
	public function test_a_failed_print_job_reaches_site_health_in_words_for_any_job(): void {
		$jobs = $this->tests()['direct']['cbuild_jobs']['test'];
		self::assertStringContainsString( 'makes print files in the background', $jobs()['description'] );
		\ActionScheduler::store()->mark_failure( (string) as_enqueue_async_action( GraphicLineKeys::JOB, array( 'order' => 1, 'item' => 2 ), GraphicLineKeys::PRINT_GROUP ) );
		$result = $jobs();
		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( '1 background job of the skateboard builder has failed', $result['label'] );
		self::assertStringContainsString( 'an approved graphic left without its print file', $result['description'] );
	}

	public function test_a_failed_graphics_retention_reaches_site_health(): void {
		$jobs = $this->tests()['direct']['cbuild_jobs']['test'];
		\ActionScheduler::store()->mark_failure( (string) as_enqueue_async_action( ImportExpiry::JOB, array(), Upkeep::GROUP ) );
		self::assertSame( 'good', $jobs()['status'], 'the import\'s expiry has a second path (D-1767)' );
		\ActionScheduler::store()->mark_failure( (string) as_enqueue_async_action( GraphicJobs::PURGE, array(), Upkeep::GROUP ) );
		$result = $jobs();
		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( '1 background job of the skateboard builder has failed', $result['label'] );
	}

	// The 1.8.0 release audit's UPD-2: a failing update of the builder's data was tried each hour for ever, and only
	// cbuild_migrations knew. Once it has failed twice, the jobs test says so, with its name and where its reasons are.
	public function test_an_update_of_the_data_that_has_failed_twice_reaches_site_health(): void {
		$store = $this->service( MigrationStore::class );
		$jobs  = $this->tests()['direct']['cbuild_jobs']['test'];
		$before = get_option( Options::MIGRATIONS, array() );
		$once  = new MigrationState( 'cbuild_future_update', MigrationStatus::Failed, Cursor::start(), 1_700_000_000, null, 1, 'gone', 1_700_003_600 );
		$store->save( $once->key, $once->toArray() );
		try {
			self::assertSame( 'good', $jobs()['status'], 'once may be a moment\'s trouble' );
			$twice = new MigrationState( 'cbuild_future_update', MigrationStatus::Failed, Cursor::start(), 1_700_000_000, null, 2, 'gone', 1_700_007_200 );
			$store->save( $twice->key, $twice->toArray() );
			$result = $jobs();
			self::assertSame( 'recommended', $result['status'] );
			self::assertSame( 'cbuild_jobs', $result['test'] );
			self::assertSame( 'The skateboard builder\'s data update cbuild_future_update has failed 2 times', $result['label'] );
			self::assertStringContainsString( 'under creative-skateboard-builder', $result['description'] );
			self::assertStringContainsString( 'page=wc-status&#038;tab=logs">Open the logs</a>', $result['actions'] );
			self::assertStringNotContainsString( 'gone', $result['actions'] );
			// The 1.14.0 rotation read's ROT-A-501: the note said the log held each failure's reason, which the log never
			// does (D-1111: the class and the code). The reason is in the step's stored state alone, so the note says it,
			// as text, and says what the log does hold.
			self::assertStringContainsString( 'The last failure said: gone', $result['description'] );
			self::assertStringNotContainsString( 'reason, under', $result['description'] );
			self::assertStringContainsString( 'Logs names each failure by its step and its kind of error, under creative-skateboard-builder.', $result['description'] );
			$quoted = new MigrationState( 'cbuild_future_update', MigrationStatus::Failed, Cursor::start(), 1_700_000_000, null, 2, 'dbDelta() did not create <b>wp_cbuild_x</b>.', 1_700_007_200 );
			$store->save( $quoted->key, $quoted->toArray() );
			self::assertStringContainsString( 'The last failure said: dbDelta() did not create &lt;b&gt;wp_cbuild_x&lt;/b&gt;.', $jobs()['description'], 'as text' );
			$done = new MigrationState( 'cbuild_future_update', MigrationStatus::Done, Cursor::start(), 1_700_000_000, 1_700_010_000, 3 );
			$store->save( $done->key, $done->toArray() );
			self::assertSame( 'good', $jobs()['status'], 'finished, it is quiet again' );
		} finally {
			update_option( Options::MIGRATIONS, $before );
		}
	}

	// Plan, milestone 7: "A host with neither image library makes no composed picture. It shows the deck's photo and
	// says so in Site Health" (D-198).
	public function test_a_host_that_cannot_draw_or_save_pictures_hears_of_it(): void {
		$pictures = $this->tests()['async']['cbuild_pictures']['async_direct_test'];
		$result   = $pictures();
		self::assertSame( array( 'good', 'cbuild_pictures', 'The skateboard builder can compose pictures' ), array( $result['status'], $result['test'], $result['label'] ), 'wp-env has GD and Imagick' );

		$with = fn ( WpPictureFiles $files ): SiteHealth => $this->siteHealth( fn (): ComposedPictures => ( new ComposedPictures( $this->service( Kits::class ), $this->service( BuildState::class ), $this->service( LayerArtwork::class ), $files, $this->service( Queue::class ), $this->service( Clock::class ), $this->service( Logger::class ) ) )->withLayers( $this->service( ComposedLayers::class ) ) );
		$none = $with( new WpPictureFiles( array() ) )->pictures();
		self::assertSame( array( 'recommended', 'The skateboard builder cannot compose pictures on this server' ), array( $none['status'], $none['label'] ) );
		self::assertStringContainsString( 'neither GD nor Imagick', $none['description'] );

		$uploads = static fn ( array $dirs ): array => array( 'basedir' => '/proc/cbuild-not-writable', 'baseurl' => 'https://example.com/none' ) + $dirs;
		add_filter( 'upload_dir', $uploads );
		try {
			$locked = $with( new WpPictureFiles() )->pictures();
		} finally {
			remove_filter( 'upload_dir', $uploads );
		}
		self::assertSame( array( 'recommended', 'The skateboard builder cannot save composed pictures' ), array( $locked['status'], $locked['label'] ) );
		// The folder named is the site's own, not wp-content/uploads written out (the rotation read's ROT-A-502).
		self::assertStringContainsString( 'Your host can make /proc/cbuild-not-writable writable by the web server.', $locked['description'] );
		// Cowork's M7 review, M4: Site Health speaks of the pictures alone, never of the emails, which it does not check.
		foreach ( array( $result, $none, $locked ) as $said ) {
			self::assertStringNotContainsStringIgnoringCase( 'email', $said['description'] );
		}
	}

	// The 1.6.0 audit's S12-2: a host that has a library and a writable folder but fails to draw was told it could
	// compose pictures. The last failure is kept until a draw succeeds, and Site Health says so meanwhile.
	public function test_a_picture_that_failed_to_draw_is_reported_until_one_is_drawn(): void {
		$kits = new InMemoryKits();
		$kits->add( 77, Shop::kit(), Shop::parts() );
		$layers              = new InMemoryLayerImages();
		$layers->attachments = array( 101 => 10 );
		$layers->images      = array( 10 => new ImageFacts( 'image/png', 420, 1626, true ) );
		$files               = new class( new WpPictureFiles() ) implements PictureFiles, PictureFailure {
			public ?string $refuse = PictureFiles::DRAW_FAILED;
			public function __construct( private WpPictureFiles $real ) {}
			public function draw( Composition $composition ): ?string {
				return $this->refuse;
			}
			public function url( string $name ): ?string {
				return $this->real->url( $name );
			}
			public function library( string $type ): ?string {
				return $this->real->library( $type );
			}
			public function used( string $name, int $now ): bool {
				return $this->real->used( $name, $now );
			}
			public function prune( int $before, int $mostBytes ): int {
				return 0;
			}
			public function writable(): bool {
				return $this->real->writable();
			}
			public function failure(): string {
				return $this->real->failure();
			}
			public function failed( string $reason ): void {
				$this->real->failed( $reason );
			}
		};
		$pictures            = ( new ComposedPictures( $kits, new BuildState( $kits, $this->service( ShopSettings::class ), $this->service( Logger::class ), new FakeMoney(), new ShopFit() ), new LayerArtwork( $layers, new InMemoryLayerRenditions() ), $files, $this->service( Queue::class ), $this->service( Clock::class ), $this->service( Logger::class ) ) )->withLayers( $this->service( ComposedLayers::class ), $files );
		$health              = $this->siteHealth( fn (): ComposedPictures => $pictures );
		$street              = array(
			'deck'     => 101,
			'trucks'   => 139,
			'wheels'   => 301,
			'bearings' => 501,
			'hardware' => 601,
			'grip'     => 701,
		);

		self::assertSame( 0, $pictures->compose( 77, $street ) );
		$failed = $health->pictures();
		self::assertSame( array( 'recommended', 'The skateboard builder could not draw a picture' ), array( $failed['status'], $failed['label'] ) );
		self::assertStringContainsString( 'WooCommerce &gt; Status &gt; Logs has the reason', $failed['description'] );

		$files->refuse = null;
		self::assertSame( 3, $pictures->compose( 77, $street ) );
		self::assertSame( array( 'good', 'The skateboard builder can compose pictures' ), array( $health->pictures()['status'], $health->pictures()['label'] ), 'a picture drawn clears it' );
	}

	public function test_parts_whose_layer_images_have_no_resized_copies_are_counted_in_the_pictures_test(): void {
		// Cowork's M7 review, F2 (D-209). Two decks with layer images; one has its renditions, one has none.
		$kits   = new InMemoryKits();
		$layers = new InMemoryLayerImages();
		$made   = new InMemoryLayerRenditions();
		$index  = new InMemorySpecIndex();
		$kits->add( 3, Shop::kit(), Shop::parts() );
		foreach ( array( 101 => 11, 102 => 12 ) as $part => $image ) {
			$index->replace( $part, array( new IndexedSpec( SpecKey::DeckWidth, '8.0000', Origin::Field ) ), ( new FakeClock() )->now() );
			$layers->attachments[ $part ] = $image;
			$layers->images[ $image ]     = new ImageFacts( 'image/png', 420, 1626, true );
			$kits->slotsOf[ $part ]       = array( 'deck' );
		}
		$layers->layered = array( 101, 102 );
		$renditions      = new PartRenditions( $kits, $index, $layers, $made );
		$renditions->make( 101 );
		$health = $this->siteHealth( null, null, fn (): PartRenditions => $renditions );
		// Cowork's recheck of 0.7.0, N1 (D-214): each wording only in its own case. Copies not made yet, with nothing
		// failed: the logs hold no reason, so they are not named.
		delete_transient( Options::RENDITIONS_FAILED );
		$one = $health->pictures();
		self::assertSame( array( 'recommended', 'cbuild_pictures', '1 part\'s layer image has no resized copies' ), array( $one['status'], $one['test'], $one['label'] ) );
		self::assertStringContainsString( '&quot;Read every part again&quot; on the Catalogue check makes the missing copies in the background', $one['description'] );
		self::assertStringNotContainsString( 'Logs', $one['description'] );
		self::assertStringNotContainsString( 'failed', $one['description'] );
		self::assertStringContainsString( CheckScreen::url(), html_entity_decode( $one['actions'] ) );
		self::assertStringNotContainsString( 'neither AVIF nor WebP', $one['description'] );

		// A copy failed: the logs have the reason.
		set_transient( Options::RENDITIONS_FAILED, 1, DAY_IN_SECONDS );
		$failed = $health->pictures()['description'];
		self::assertStringContainsString( 'Making a copy failed in the last 30 days. WooCommerce &gt; Status &gt; Logs has the reason', $failed );
		self::assertStringNotContainsString( 'neither AVIF nor WebP', $failed );

		// The audit of the fixes: where the host's editors write neither type, reading the parts again cannot help.
		add_filter( 'wp_image_editors', '__return_empty_array' );
		$none = $health->pictures()['description'];
		remove_filter( 'wp_image_editors', '__return_empty_array' );
		self::assertStringContainsString( 'This server&#039;s image editors write neither AVIF nor WebP. Your host can turn on WebP in GD or Imagick', $none );
		self::assertStringNotContainsString( 'Logs', $none, 'even with a failure recorded: the host is the cause' );
		delete_transient( Options::RENDITIONS_FAILED );

		$renditions->make( 102 );
		self::assertSame( 'The skateboard builder can compose pictures', $health->pictures()['label'] );
	}

	public function test_an_import_that_stopped_or_lost_its_job_reaches_site_health(): void {
		$tests = $this->tests();
		$jobs  = $tests['direct']['cbuild_jobs']['test'];
		$store = $this->service( ImportStore::class );

		$store->save( ( new ImportState( ImportState::FAILED, 't', 'id', '.', 1, array( 'id' => 0 ), array(), 300, 100, 90, 10 ) )->toArray() );
		$result = $jobs();
		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( 'The skateboard builder\'s last specs import stopped before its end', $result['label'] );
		self::assertStringContainsString( 'Import the file again', $result['description'] );
		self::assertStringContainsString( 'page=cbuild&#038;tab=import">Open Import and export</a>', $result['actions'] );

		// Running with its job waiting is fine; with none, it has stalled.
		$store->save( ( new ImportState( ImportState::RUNNING, 't', 'id', '.', 1, array( 'id' => 0 ), array(), 300, 100, 90, 10 ) )->toArray() );
		as_enqueue_async_action( Options::JOB_IMPORT, array(), Options::QUEUE_GROUP, true );
		self::assertSame( 'good', $jobs()['status'] );
		as_unschedule_all_actions( Options::JOB_IMPORT );
		$result = $jobs();
		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( 'The skateboard builder\'s specs import has no job left to run it', $result['label'] );
		self::assertStringContainsString( 'Opening Import and export starts it again', $result['description'] );
		self::assertStringContainsString( 'page=cbuild&#038;tab=import">Open Import and export</a>', $result['actions'] );
		delete_option( Options::IMPORT );
	}

	/**
	 * A truck whose own field and maker's chart disagree about its axle.
	 */
	private function truckThatDisagrees(): int {
		$chart = $this->service( SpecTables::class )->create( 'Independent', SpecTable::read( array( array( 'size' => '149', 'specs' => array( 'axle_width' => '8.5000' ) ) ) ) );
		$truck = new \WC_Product_Simple();
		$truck->set_name( 'Stage 11 149' );
		$truck->update_meta_data( Options::META_SPECS, array( 'axle_width' => '8.0000' ) );
		$truck->update_meta_data( Options::META_SPEC_TABLE, array( 'table' => $chart, 'size' => '149' ) );
		return $truck->save();
	}

	// Spec, Resilience: "Site Health checks the specs index, failed jobs and the Catalogue check" (D-094).
	public function test_the_catalogue_check_is_an_async_test_wordpress_asks_for_over_rest(): void {
		$tests = $this->tests();
		$test  = $tests['async']['cbuild_catalogue'];
		self::assertSame( 'The skateboard builder\'s Catalogue check', $test['label'] );
		self::assertTrue( $test['has_rest'] );
		self::assertSame( rest_url( 'cbuild/v1/site-health/catalogue-check' ), $test['test'] );
		self::assertSame( array( $this->service( SiteHealth::class ), 'catalogue' ), $test['async_direct_test'], 'the weekly check cannot sign in, and calls it' );
		require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';
		self::assertArrayHasKey( 'cbuild_catalogue', \WP_Site_Health::get_tests()['async'] );
		self::assertArrayNotHasKey( 'cbuild_catalogue', \WP_Site_Health::get_tests()['direct'], 'it reads every part, so the page does not wait for it' );
	}

	// The auditor's 1.0.0 minor 11: the test counts no shared cards (D-281), so it doesn't work them out.
	public function test_the_catalogue_test_does_not_work_out_which_variations_share_a_card(): void {
		$this->truckThatDisagrees();
		KitFactory::kit();
		$looks = new InMemoryPartLooks();
		$check = $this->service( CatalogueCheck::class )->withLooks( $looks );
		$check->run();
		self::assertNotSame( array(), $looks->asked, 'the check\'s own screen does' );
		$looks->asked = array();
		$health       = $this->siteHealth( null, fn (): CatalogueCheck => $check );
		self::assertSame( 'recommended', $health->catalogue()['status'] );
		self::assertSame( array(), $looks->asked );
	}

	public function test_the_catalogue_check_is_good_until_a_part_has_something_to_fix(): void {
		$health = $this->service( SiteHealth::class );
		$result = $health->catalogue();
		self::assertSame( array( 'label', 'status', 'badge', 'description', 'actions', 'test' ), array_keys( $result ) );
		self::assertSame( 'good', $result['status'] );
		self::assertSame( 'cbuild_catalogue', $result['test'] );
		self::assertSame( 'The skateboard builder\'s Catalogue check found nothing to fix', $result['label'] );
		self::assertSame( '', $result['actions'] );

		$this->truckThatDisagrees();
		$result = $health->catalogue();
		self::assertSame( 'recommended', $result['status'] );
		self::assertSame( 'orange', $result['badge']['color'] );
		self::assertSame( 'The skateboard builder\'s Catalogue check found 1 thing to fix', $result['label'] );
		self::assertStringContainsString( 'in 1 part', $result['description'] );
		self::assertStringContainsString( 'href="' . esc_url( CheckScreen::url() ) . '"', $result['actions'] );
		self::assertStringContainsString( 'Open the Catalogue check', $result['actions'] );
	}

	/**
	 * Site Health over one kit whose decks are these, and whose other parts have no layer image either.
	 *
	 * @param list<Part> $decks The decks.
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	private function catalogueOver( array $decks ): array {
		$kits = new InMemoryKits();
		$kits->add( 5, KitDocuments::kit(), Builds::slotsWith( $decks ), 'Complete' );
		$check = ( new CatalogueCheck( $kits, $this->service( PartCatalogue::class ), $this->service( SpecIndexer::class ), $this->service( ReindexStore::class ), $this->service( ImportStore::class ), $this->service( Queue::class ), new ShopFit() ) )->withLayers( $this->service( LayerImages::class ) );
		return $this->siteHealth( null, static fn (): CatalogueCheck => $check )->catalogue();
	}

	public function test_parts_with_no_layer_image_have_their_own_wording_and_are_not_things_to_fix(): void {
		// Cowork's M7 review, F4 (D-211): a missing layer image does not keep a part out of the builder.
		$alone = $this->catalogueOver( array( Builds::deck( '8.25', 900001 ), Builds::deck( '8.5', 900002 ) ) );
		self::assertSame( array( 'recommended', 'The skateboard builder\'s Catalogue check found 5 parts with no layer image' ), array( $alone['status'], $alone['label'] ), 'two decks, a truck, a wheel and a grip' );
		self::assertSame( '<p>5 parts the picture draws have no layer image. Each is still offered, and the picture shows its labelled photo beside the board until one is chosen on its product page. Nothing it found keeps a part out of the builder.</p>', $alone['description'] );
		self::assertStringContainsString( 'Open the Catalogue check', $alone['actions'] );

		// Decks missing two specs each: four things to fix, and the five parts' sentence after them.
		$both = $this->catalogueOver( array( Parts::of( array( 'deck_width' => '8.25' ), 900001 ), Parts::of( array( 'deck_width' => '8.5' ), 900002 ) ) );
		self::assertSame( 'The skateboard builder\'s Catalogue check found 4 things to fix', $both['label'], 'the layer images are not among them' );
		self::assertStringEndsWith( 'The check lists each finding with a link to where it is fixed. 5 parts the picture draws have no layer image. Each is still offered, and the picture shows its labelled photo beside the board until one is chosen on its product page.</p>', $both['description'] );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function routes(): iterable {
		yield 'the Catalogue check' => array( '/cbuild/v1/site-health/catalogue-check', 'cbuild_catalogue' );
		yield 'the composed pictures (PERF-4, D-1775)' => array( '/cbuild/v1/site-health/composed-pictures', 'cbuild_pictures' );
	}

	/**
	 * @dataProvider routes
	 */
	public function test_the_route_answers_who_may_see_site_health_and_nobody_else( string $route, string $test ): void {
		$this->service( SiteHealth::class )->register();
		$this->restRoutes();
		self::assertArrayHasKey( $route, rest_get_server()->get_routes( 'cbuild/v1' ) );
		$this->truckThatDisagrees();

		wp_set_current_user( 0 );
		self::assertSame( 401, rest_get_server()->dispatch( new WP_REST_Request( 'GET', $route ) )->get_status() );
		// A shop manager runs the check on its own screen; Site Health is an administrator's.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		self::assertSame( 403, rest_get_server()->dispatch( new WP_REST_Request( 'GET', $route ) )->get_status() );
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		if ( is_multisite() ) {
			// On a network Site Health is the network's: a site's administrator is refused, as WordPress's own tests are.
			self::assertSame( 403, rest_get_server()->dispatch( new WP_REST_Request( 'GET', $route ) )->get_status() );
			grant_super_admin( $admin );
		}
		$answer = rest_get_server()->dispatch( new WP_REST_Request( 'GET', $route ) );
		self::assertSame( 200, $answer->get_status() );
		self::assertContains( $answer->get_data()['status'], array( 'good', 'recommended' ) );
		self::assertSame( $test, $answer->get_data()['test'] );
		self::assertSame( 404, rest_get_server()->dispatch( new WP_REST_Request( 'POST', $route ) )->get_status(), 'it changes nothing, and takes no post' );
	}

	// D-2493, D-2549: the free space's test, as WordPress reads disk_free_space() for its own (class-wp-site-health.php:1852):
	// with the function there and answering, missing, and answering false; and the figure on the Info tab.
	public function test_site_health_says_the_free_space_for_graphics_against_the_margin_and_where_it_cant_be_read(): void {
		self::offersGraphics();
		// SiteHealth hooks it, given it by the container's additions, and the container builds it only when Site Health
		// asks (D-2549).
		$this->service( SiteHealth::class )->register();
		$tests = (array) apply_filters( 'site_status_tests', array( 'direct' => array() ) );
		$test  = (array) ( (array) $tests['direct'] )['cbuild_graphic_space'];
		self::assertSame( array( $this->service( SpaceHealth::class ), 'space' ), $test['test'] );
		$real = ( new FolderDiskSpace() )->free();
		self::assertIsInt( $real, 'disk_free_space() answers in wp-env' );
		self::assertGreaterThan( 0, $real );
		$cases = array(
			// The disk as it is: wp-env's has far more than 1,000 MB free.
			'disk_free_space'          => array( 'good', 'There is room on the disk for shoppers\' graphics' ),
			// A host that disables it: since PHP 8 a disabled function does not exist.
			'cbuild_no_such_reader'    => array( 'recommended', 'The free space for shoppers\' graphics could not be read' ),
			// One that answers false, as an open_basedir that leaves the folder out makes it.
			'is_file'                  => array( 'recommended', 'The free space for shoppers\' graphics could not be read' ),
			// One that answers a few bytes: the length of the folder's path.
			'strlen'                   => array( 'critical', 'Shoppers\' graphics are refused: the disk is nearly full' ),
		);
		update_option( Options::SETTINGS, array( 'graphic_space_margin' => 20 ) );
		try {
			foreach ( $cases as $reader => [ $status, $label ] ) {
				$this->container()->set( DiskSpace::class, new FolderDiskSpace( $reader ) );
				$result = $this->service( SpaceHealth::class )->space();
				self::assertSame( array( $status, $label ), array( $result['status'], $result['label'] ), $reader );
			}
			$this->container()->set( DiskSpace::class, new FolderDiskSpace( 'strlen' ) );
			$fields = ( (array) apply_filters( 'debug_information', array() ) )['creative-skateboard-builder']['fields'] ?? array();
			self::assertSame( 'Free space for graphics', $fields['freeSpace']['label'] ?? null );
			self::assertMatchesRegularExpression( '/^\d+ B$/', (string) ( $fields['freeSpace']['value'] ?? '' ), 'written as WordPress writes sizes' );
			self::assertIsInt( $fields['freeSpace']['debug'] ?? null, 'in bytes, for support' );
			self::assertSame( array_key_last( $fields ), 'freeSpace', 'after the plugin\'s own' );
			$this->container()->set( DiskSpace::class, new FolderDiskSpace( 'is_file' ) );
			$fields = ( (array) apply_filters( 'debug_information', array() ) )['creative-skateboard-builder']['fields'] ?? array();
			self::assertSame( array( 'Could not be read', 'unknown' ), array( $fields['freeSpace']['value'] ?? null, $fields['freeSpace']['debug'] ?? null ) );
		} finally {
			$this->container()->set( DiskSpace::class, new FolderDiskSpace() );
		}
	}

	public function test_wordpress_itself_runs_the_tests_and_takes_their_results(): void {
		$this->service( SiteHealth::class )->register();
		require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';
		$all = \WP_Site_Health::get_tests();
		self::assertArrayHasKey( 'cbuild_index', $all['direct'] );
		self::assertArrayHasKey( 'cbuild_jobs', $all['direct'] );
		foreach ( array( 'cbuild_index', 'cbuild_jobs' ) as $test ) {
			$result = call_user_func( $all['direct'][ $test ]['test'] );
			self::assertSame( array( 'label', 'status', 'badge', 'description', 'actions', 'test' ), array_keys( $result ), $test );
			self::assertContains( $result['status'], array( 'good', 'recommended', 'critical' ), $test );
		}
	}

	public function test_the_info_tab_lists_the_versions_and_settings_and_nothing_private(): void {
		$this->service( SiteHealth::class )->register();
		$info = (array) apply_filters( 'debug_information', array( 'wp-core' => array( 'label' => 'WordPress' ) ) );
		self::assertSame( array( 'wp-core', 'creative-skateboard-builder' ), array_keys( $info ) );
		$section = $info['creative-skateboard-builder'];
		self::assertSame( 'Creative Skateboard Builder', $section['label'] );
		self::assertArrayNotHasKey( 'private', $section );
		self::assertSame( array( 'version', 'schema', 'order', 'mapping', 'discount', 'coupons', 'rate', 'proxy', 'assembly', 'recommended', 'graphic_megabytes', 'graphic_megapixels', 'graphic_count', 'graphic_hourly', 'graphic_site_count', 'graphic_unordered_days', 'graphic_ordered_days', 'graphic_space_margin', 'myBuilds', 'graphic_print_dpi', 'graphic_least_dpi', 'graphic_lead_days', 'graphic_white', 'graphic_print_type', 'graphic_print_bleed', 'graphic_refusals', 'switch_defaults', 'index', 'failedJobs', 'freeSpace' ), array_keys( $section['fields'] ) );
		// The release audit's UPD-10 (D-2279): the graphics' eight settings and My builds' address, at their defaults.
		self::assertSame(
			array( 25, 50, 5, 30, 200, 7, 90, 500, 'my-builds' ),
			array_map( static fn( string $key ): mixed => $section['fields'][ $key ]['value'], array( 'graphic_megabytes', 'graphic_megapixels', 'graphic_count', 'graphic_hourly', 'graphic_site_count', 'graphic_unordered_days', 'graphic_ordered_days', 'graphic_space_margin', 'myBuilds' ) )
		);
		self::assertSame( 'Free space to keep (MB)', $section['fields']['graphic_space_margin']['label'] );
		self::assertSame( 'Largest upload (MB)', $section['fields']['graphic_megabytes']['label'] );
		self::assertSame( 'My builds endpoint', $section['fields']['myBuilds']['label'] );
		update_option( Options::SETTINGS, array( 'graphic_megabytes' => 12, 'graphic_ordered_days' => 400 ) );
		update_option( MyBuildsAddress::OPTION, 'Saved Boards' );
		$fields = ( (array) apply_filters( 'debug_information', array() ) )['creative-skateboard-builder']['fields'];
		self::assertSame( array( 12, 400, 'saved-boards' ), array( $fields['graphic_megabytes']['value'], $fields['graphic_ordered_days']['value'], $fields['myBuilds']['value'] ), 'the shop\'s own' );
		// Issue #29: the five settings of 0.4.0, at their defaults.
		self::assertSame( array( '0', '0' ), array( $section['fields']['discount']['value'], $section['fields']['discount']['debug'] ) );
		self::assertSame( array( 'The kit alone', 'kit' ), array( $section['fields']['coupons']['value'], $section['fields']['coupons']['debug'] ) );
		self::assertSame( array( '120', 120 ), array( $section['fields']['rate']['value'], $section['fields']['rate']['debug'] ) );
		self::assertSame( array( 'None', '' ), array( $section['fields']['proxy']['value'], $section['fields']['proxy']['debug'] ) );
		self::assertSame( array( 'No', false ), array( $section['fields']['assembly']['value'], $section['fields']['assembly']['debug'] ) );
		self::assertSame( CBUILD_VERSION, $section['fields']['version']['value'] );
		self::assertSame( get_option( Options::DB_VERSION ), $section['fields']['schema']['value'] );
		self::assertSame( 'table, field, attribute', $section['fields']['order']['debug'] );
		self::assertSame( 0, $section['fields']['mapping']['value'] );
		self::assertSame( 'Up to date', $section['fields']['index']['value'], 'words on the page' );
		self::assertSame( 'index_current', $section['fields']['index']['debug'], 'the code in what is copied' );
		self::assertSame( 0, $section['fields']['failedJobs']['value'] );
	}

	// The 1.15.0 audit's U-2 and U-3: the source order was joined with an English comma, and the discount and rate limit
	// were shown as stored, not as the shop's language writes a number.
	public function test_the_info_tab_writes_its_list_and_numbers_as_the_shops_language_does(): void {
		$this->service( SiteHealth::class )->register();
		update_option( Options::SETTINGS, array( 'build_discount' => '7.5', 'rate_limit' => 1500 ) );
		$between = static fn( string $text, string $original, string $context ): string => 'between values in a list' === $context ? ' ; ' : $text;
		add_filter( 'gettext_with_context', $between, 10, 3 );
		global $wp_locale;
		$was                                       = $wp_locale->number_format;
		$wp_locale->number_format['decimal_point'] = ',';
		$wp_locale->number_format['thousands_sep'] = ' ';
		try {
			$fields = ( (array) apply_filters( 'debug_information', array() ) )['creative-skateboard-builder']['fields'];
		} finally {
			remove_filter( 'gettext_with_context', $between, 10 );
			$wp_locale->number_format = $was;
		}
		self::assertStringContainsString( ' ; ', $fields['order']['value'], 'the list joined as the language joins one' );
		self::assertSame( array( '7,5', '7.5' ), array( $fields['discount']['value'], $fields['discount']['debug'] ) );
		self::assertSame( array( '1 500', 1500 ), array( $fields['rate']['value'], $fields['rate']['debug'] ) );
	}

	// ALL-G-5 (D-2929, after D-2279): the tab says what the shop set, so every key of the settings has a row: the
	// printing's six and the shop's switch defaults, from 1.10.0, and the Recommended order, which 1.5.0 left out; from
	// 1.11.0 the floor (#323, D-3182).
	public function test_the_info_tab_has_a_row_for_every_setting_as_the_shop_set_it(): void {
		$this->service( SiteHealth::class )->register();
		$named  = array(
			'attribute_mapping'    => 'mapping',
			'source_order'         => 'order',
			'build_discount'       => 'discount',
			'fixed_coupons'        => 'coupons',
			'rate_limit'           => 'rate',
			'trusted_proxy_header' => 'proxy',
			'kit_defaults'         => 'assembly',
			'recommended_order'    => 'recommended',
		);
		$fields = ( (array) apply_filters( 'debug_information', array() ) )['creative-skateboard-builder']['fields'];
		foreach ( array( ...Options::settingsKeys(), ShopSwitches::SETTING ) as $key ) {
			self::assertArrayHasKey( $named[ $key ] ?? $key, $fields, $key . ' has no row on the Info tab' );
		}
		$rows = static fn( array $fields ): array => array_map(
			static fn( string $key ): array => array( $fields[ $key ]['label'], $fields[ $key ]['value'], $fields[ $key ]['debug'] ?? null ),
			array( 'recommended', 'graphic_print_dpi', 'graphic_least_dpi', 'graphic_lead_days', 'graphic_white', 'graphic_print_type', 'graphic_print_bleed', 'graphic_refusals', 'switch_defaults' )
		);
		self::assertSame(
			array(
				array( 'Recommended order', 'Featured, then by popularity', 'best_selling' ),
				array( 'Print resolution (DPI)', 300, null ),
				array( 'Least resolution to order', 100, null ),
				array( 'Days a one-off deck adds', 21, null ),
				array( 'White in a graphic', 'Shows the wood', 'wood' ),
				array( 'Print file type', 'PNG', 'png' ),
				array( 'Print bleed (in)', '0.125', null ),
				array( 'Reasons to refuse a graphic, the shop\'s own', 0, null ),
				array( 'Kit features', '11 of 11 features are on', (string) wp_json_encode( ShopSwitches::read( null )->toArray() ) ),
			),
			$rows( $fields ),
			'at their defaults'
		);
		update_option(
			Options::SETTINGS,
			array(
				'recommended_order'   => 'menu_order',
				'graphic_print_dpi'   => 600,
				'graphic_least_dpi'   => 150,
				'graphic_lead_days'   => 14,
				'graphic_white'       => 'white',
				'graphic_print_type'  => 'jpeg',
				'graphic_print_bleed' => '0.25',
				'graphic_refusals'    => "Not on our decks.\nToo soft.",
				'switch_defaults'     => array( 'guide' => false, 'board_view' => '2d' ),
			)
		);
		$fields = ( (array) apply_filters( 'debug_information', array() ) )['creative-skateboard-builder']['fields'];
		self::assertSame(
			array(
				array( 'Recommended order', 'The shop\'s own order', 'menu_order' ),
				array( 'Print resolution (DPI)', 600, null ),
				array( 'Least resolution to order', 150, null ),
				array( 'Days a one-off deck adds', 14, null ),
				array( 'White in a graphic', 'Prints white', 'white' ),
				array( 'Print file type', 'JPEG', 'jpeg' ),
				array( 'Print bleed (in)', '0.25', null ),
				array( 'Reasons to refuse a graphic, the shop\'s own', 2, null ),
				array( 'Kit features', '10 of 11 features are on', (string) wp_json_encode( ShopSwitches::read( array( 'switch_defaults' => array( 'guide' => false, 'board_view' => '2d' ) ) )->toArray() ) ),
			),
			$rows( $fields ),
			'the shop\'s own'
		);
	}

	// The cohesion review's C-96 (D-1234): the Info tab is filled by a class of its own, which the hook hands to.
	public function test_the_info_tab_is_filled_by_site_info_and_anything_else_is_left_as_it_is(): void {
		$info = new SiteInfo(
			fn (): Health => $this->service( Health::class ),
			fn (): ShopSettings => $this->service( ShopSettings::class ),
			fn (): MigrationStore => $this->service( MigrationStore::class )
		);
		$own  = $info->info( array() );
		self::assertSame( array( SiteHealth::SECTION ), array_keys( (array) $own ) );
		self::assertSame( $own, $this->service( SiteHealth::class )->info( array() ) );
		self::assertSame( 'broken', $info->info( 'broken' ) );
	}

	public function test_a_network_hears_when_the_must_use_file_cannot_be_written(): void {
		if ( ! is_multisite() ) {
			self::markTestSkipped( 'The multisite leg (composer test:integration:multisite).' );
		}
		// A must-use file there before the test (as a network activation writes it) is there after it.
		$was = is_file( NetworkFile::path() );
		NetworkFile::remove();
		$missing = $this->service( SiteHealth::class )->network();
		self::assertSame( 'recommended', $missing['status'] );
		self::assertStringContainsString( NetworkFile::NAME, $missing['description'] );
		self::assertTrue( NetworkFile::ensure() );
		try {
			self::assertSame( 'good', $this->service( SiteHealth::class )->network()['status'] );
		} finally {
			NetworkFile::remove();
			if ( $was ) {
				NetworkFile::ensure();
			}
		}
	}

	/**
	 * Site Health's hooks as the plugin builds them, with a stand-in for the pictures, the check or the renditions.
	 *
	 * @param \Closure|null $pictures   What gives the composed pictures, or null for the plugin's.
	 * @param \Closure|null $check      What gives the catalogue check, or null for the plugin's.
	 * @param \Closure|null $renditions What gives the renditions, or null for none.
	 */
	private function siteHealth( ?\Closure $pictures = null, ?\Closure $check = null, ?\Closure $renditions = null ): SiteHealth {
		return new SiteHealth(
			fn (): Health => $this->service( Health::class ),
			fn (): ShopSettings => $this->service( ShopSettings::class ),
			fn (): MigrationStore => $this->service( MigrationStore::class ),
			$check ?? fn (): CatalogueCheck => $this->service( CatalogueCheck::class ),
			$pictures ?? fn (): ComposedPictures => $this->service( ComposedPictures::class ),
			$renditions
		);
	}
}

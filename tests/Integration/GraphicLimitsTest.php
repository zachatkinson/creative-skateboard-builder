<?php
/**
 * The graphics route's limits: requests per address, the memory's room and the disk's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\FolderDiskSpace;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Words\SpaceWords;
use WP_REST_Response;

/**
 * Spec review S5: an upload, a read and a delete count against their rate limits, and past them the route answers 429
 * and keeps nothing; under GD an image past the memory's room is refused before it is read; a full site and a full
 * disk refuse an upload (D-2238, D-2240, D-2493, D-2839).
 */
final class GraphicLimitsTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\UploadsGraphics;

	// Spec review S5: an upload counts against the builder's rate limit, as the state route's requests do; past it the
	// route answers 429 with its code and when to try again, and keeps nothing.
	public function test_uploads_past_the_builders_rate_limit_are_refused_with_its_code_and_nothing_kept(): void {
		update_option( Options::SETTINGS, array( 'rate_limit' => BuildTerms::RATE_MIN ) );
		$this->inOneWindow();
		for ( $upload = 1; $upload <= BuildTerms::RATE_MIN; ++$upload ) {
			self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'upload ' . $upload );
		}
		$kept    = self::records();
		$refused = $this->upload( $this->copy( 'plain.png' ) );
		self::assertAnswered( 429, $refused );
		self::assertSame( 'cbuild_rate_limited', $refused->get_data()['code'] ?? null );
		self::assertGreaterThan( 0, (int) ( $refused->get_headers()['Retry-After'] ?? 0 ) );
		self::assertSame( $kept, self::records(), 'nothing kept past the limit' );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.11';
		self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'another address is counted apart' );
	}

	// The whole pass's ALL-O-15 (D-2839): docs/ASSURANCE.md says every public route has a rate limit per address, and
	// the image's read and delete took none: a loop over guessed tokens was an uncounted lookup each time.
	public function test_reads_past_their_own_count_and_deletes_past_the_builders_are_answered_429(): void {
		update_option( Options::SETTINGS, array( 'rate_limit' => BuildTerms::RATE_MIN ) );
		$this->inOneWindow();
		$guess = str_repeat( 'ab', 16 );
		for ( $read = 1; $read <= \CreativeBranding\SkateboardBuilder\Service\PlacementRate::LEAST; ++$read ) {
			self::assertSame( 404, $this->ask( 'GET', $guess )->get_status(), 'read ' . $read );
		}
		$refused = $this->ask( 'GET', $guess );
		self::assertSame( 429, $refused->get_status() );
		self::assertSame( 'cbuild_rate_limited', $refused->get_data()['code'] ?? null );
		self::assertGreaterThan( 0, (int) ( $refused->get_headers()['Retry-After'] ?? 0 ) );
		for ( $delete = 1; $delete <= BuildTerms::RATE_MIN; ++$delete ) {
			self::assertSame( 404, $this->ask( 'DELETE', $guess )->get_status(), 'delete ' . $delete );
		}
		self::assertSame( 429, $this->ask( 'DELETE', $guess )->get_status(), 'the builder\'s own count, apart from the reads\'' );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.11';
		self::assertSame( 404, $this->ask( 'GET', $guess )->get_status(), 'another address is counted apart' );
	}

	/**
	 * Upload a PNG as each of so many new visitors, each taken, then once more as another, and give that answer.
	 *
	 * @param int $taken The uploads taken.
	 */
	private function pastNewVisitors( int $taken ): WP_REST_Response {
		for ( $upload = 1; $upload <= $taken; ++$upload ) {
			self::visitor( null );
			self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'upload ' . $upload );
		}
		self::visitor( null );
		return $this->upload( $this->copy( 'plain.png' ) );
	}

	/**
	 * A 4,000 by 3,000 PNG made in the test, deleted after it: 12 megapixels.
	 */
	private function wide(): string {
		$wide = (string) wp_tempnam( 'wide.png' );
		$made = imagecreatetruecolor( 4000, 3000 );
		imagepng( $made, $wide, 9 );
		$this->made[] = $wide;
		return $wide;
	}

	public function test_cookieless_uploads_from_one_address_are_refused_past_the_hourly_count(): void {
		update_option( Options::SETTINGS, array( 'graphic_hourly' => 3 ) );
		// No cookie: each request is a new visitor, so a session's count alone would never bind.
		$refused = $this->pastNewVisitors( 3 );
		self::assertAnswered( 429, $refused );
		self::assertSame( 'cbuild_graphic_hourly', $refused->get_data()['code'] ?? null );
		self::assertSame( 'You can upload 3 graphics an hour. Try again later.', $refused->get_data()['message'] ?? null );
		self::assertGreaterThan( 0, (int) ( $refused->get_headers()['Retry-After'] ?? 0 ) );
		self::assertLessThanOrEqual( 3600, (int) ( $refused->get_headers()['Retry-After'] ?? 0 ) );
		self::assertSame( 3, self::records() );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
		self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'another address is counted apart' );
	}

	// D-2238: under GD the most pixels are held to what the request's memory leaves room for, the limit WordPress gives
	// image work less what the request uses, and a larger image is refused before it is read with the size the shop
	// takes. Imagick, and GD given the memory, take it within the setting.
	public function test_under_gd_an_image_past_the_memorys_room_is_refused_before_it_is_read(): void {
		$wide = $this->wide();
		$before = (string) ini_get( 'memory_limit' );
		$gd     = static fn(): array => array( 'WP_Image_Editor_GD' );
		$given  = static fn(): string => '64M';
		add_filter( 'image_memory_limit', $given );
		ini_set( 'memory_limit', (string) ( memory_get_usage( true ) + 64 * 1048576 ) ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- The request's memory, held for the test.
		try {
			add_filter( 'wp_image_editors', $gd );
			$refused = $this->upload( $this->copy_of( $wide ) );
			self::assertAnswered( 413, $refused );
			self::assertSame( 'cbuild_graphic_memory', $refused->get_data()['code'] ?? null );
			self::assertMatchesRegularExpression( '/^This shop takes images of up to [0-3]\.\d megapixels\. Save a smaller copy and upload that\.$/', (string) ( $refused->get_data()['message'] ?? '' ) );
			self::assertSame( 0, self::records() );
			self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'a small one is taken' );
			remove_filter( 'wp_image_editors', $gd );
			$imagick = static fn(): array => array( 'WP_Image_Editor_Imagick' );
			add_filter( 'wp_image_editors', $imagick );
			self::assertAnswered( 201, $this->upload( $this->copy_of( $wide ) ), 'Imagick\'s memory is not PHP\'s' );
			remove_filter( 'wp_image_editors', $imagick );
			remove_filter( 'image_memory_limit', $given );
			$more = static fn(): string => '1G';
			add_filter( 'image_memory_limit', $more );
			add_filter( 'wp_image_editors', $gd );
			self::assertAnswered( 201, $this->upload( $this->copy_of( $wide ) ), 'GD given the memory' );
			remove_filter( 'image_memory_limit', $more );
		} finally {
			ini_set( 'memory_limit', $before ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Restored.
			remove_filter( 'wp_image_editors', $gd );
			remove_filter( 'image_memory_limit', $given );
		}
	}

	// D-2240: where the memory left holds less than a megapixel, a larger image is refused with its own code and no
	// size named: try again later, or with a smaller image.
	public function test_under_gd_with_the_memory_nearly_used_up_an_image_is_refused_naming_no_size(): void {
		$wide = $this->wide();
		$before = (string) ini_get( 'memory_limit' );
		$gd     = static fn(): array => array( 'WP_Image_Editor_GD' );
		$given  = static fn(): string => '1M';
		add_filter( 'image_memory_limit', $given );
		add_filter( 'wp_image_editors', $gd );
		// 36 MB past what the request has taken: 4 MB past the margin, some 0.47 megapixels.
		ini_set( 'memory_limit', (string) ( memory_get_usage( true ) + 36 * 1048576 ) ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- The request's memory, held for the test.
		try {
			$refused = $this->upload( $this->copy_of( $wide ) );
			self::assertAnswered( 503, $refused );
			self::assertSame( 'cbuild_graphic_memory_short', $refused->get_data()['code'] ?? null );
			self::assertSame( 'This shop can\'t take this image just now. Try again later, or upload a smaller image.', $refused->get_data()['message'] ?? null );
			self::assertSame( 0, self::records() );
		} finally {
			ini_set( 'memory_limit', $before ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Restored.
			remove_filter( 'wp_image_editors', $gd );
			remove_filter( 'image_memory_limit', $given );
		}
	}

	/**
	 * A copy of a file made in the test, as PHP would leave an upload.
	 *
	 * @param string $file The file.
	 */
	private function copy_of( string $file ): string {
		$copy = (string) wp_tempnam( 'upload.png' );
		copy( $file, $copy );
		$this->made[] = $copy;
		return $copy;
	}

	public function test_a_full_site_refuses_an_upload_that_replaces_none(): void {
		update_option( Options::SETTINGS, array( 'graphic_site_count' => 10 ) );
		$refused = $this->pastNewVisitors( 10 );
		self::assertAnswered( 503, $refused );
		self::assertSame( 'cbuild_graphic_site_full', $refused->get_data()['code'] ?? null );
		self::assertSame( 10, self::records() );
		$held = (int) get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) )[0];
		// A real order holds it (D-3680): a fixed parent ID was dropped by WordPress whenever it was the graphic's own
		// ID (wp_check_post_hierarchy_for_loops(), wp-includes/post.php:8075), and the site stayed full.
		$order = wc_create_order();
		$order->save();
		wp_update_post( array( 'ID' => $held, 'post_parent' => (int) $order->get_id() ) );
		self::assertSame( (int) $order->get_id(), (int) get_post_field( 'post_parent', $held ), 'the order holds it' );
		self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'one an order holds takes no room' );
	}

	// D-2493, D-2547: under the shop's margin the upload is refused with its own code, words and 507, before anything
	// is written; where the free space can't be read, it is taken. The service is given the disk as the container's
	// additions give it.
	public function test_an_upload_the_disk_has_no_room_for_is_refused_and_one_it_cant_read_is_taken(): void {
		$uploads = $this->service( GraphicUploads::class );
		try {
			$this->container()->set( GraphicUploads::class, $uploads->withSpace( new FolderDiskSpace( 'strlen' ) ) );
			$refused = $this->upload( $this->copy( 'plain.png' ) );
			self::assertAnswered( 507, $refused );
			self::assertSame( array( 'cbuild_graphic_space', SpaceWords::refused(), array( 'status' => 507 ) ), array( $refused->get_data()['code'] ?? null, $refused->get_data()['message'] ?? null, $refused->get_data()['data'] ?? null ) );
			self::assertSame( 0, self::records() );
			self::assertSame( array(), glob( self::folder() . '/*' ) ?: array(), 'nothing written' );
			$this->container()->set( GraphicUploads::class, $uploads->withSpace( new FolderDiskSpace( 'cbuild_no_such_reader' ) ) );
			self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'disk_free_space() disabled' );
			$this->container()->set( GraphicUploads::class, $uploads->withSpace( new FolderDiskSpace( 'is_file' ) ) );
			self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'disk_free_space() answering false' );
		} finally {
			$this->container()->set( GraphicUploads::class, $uploads );
		}
		self::assertAnswered( 201, $this->upload( $this->copy( 'plain.png' ) ), 'the disk as it is' );
	}
}

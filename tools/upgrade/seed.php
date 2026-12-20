<?php
/**
 * The shop's data for tools/upgrade.sh. With WooCommerce alone, the same on every release: a few products with SKUs,
 * prices, stock and an attribute, and a paid order holding them. `saved` makes a customer's saved build with the old
 * release's own service, from 0.8.0 (D-232), and `layer` a grip with a layer image and no spec, from 0.7.0 (D-373).
 * The old release's own kits come from its own browser fixture, which
 * upgrade.sh runs. `placed` places a build through the old release's own cart, from 0.5.0 (S14-8).
 * `bolts` gives a 3D kit's hardware a photo of brass bolts and asks for its state, from 1.8.0, and `bolts-read` asks
 * again after the update (#259); `wheel` and `wheel-read` do the same with a 3D kit's wheels and a pale wheel's photo,
 * from 1.5.0 (#266); `graphic` and `graphic-read` a graphic 1.9.0 recorded, from 1.9.0 (D-2700); `graphic-kept` and `graphic-kept-read` a graphic placed, saved and ordered, and `least-dpi` and `least-dpi-read` 1.11.0's floor under the old release, from 1.10.0 (SR-2, D-3608). `read <order> [<user>] [<layer image>] [<placed order>]` reads all of it back with this release after the update. Run with wp eval-file; never shipped (milestone 9: upgrades from every 0.x release).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

// phpcs:ignoreFile -- a test tool outside the plugin, run by WP-CLI.

$cbuild_args = $args ?? array();

if ( ! function_exists( 'cbuild_seed_photo' ) ) {
	/**
	 * Gives one part of the first preset of the first kit with the 3D view on a photo from tests/Fixtures/photos/, as
	 * the plugin samples it, keeping the part's own image ID in `_upgrade_<name>_had` for `clean`. `bolts` and `wheel`
	 * each run it (the 1.11.0 audit's ALL-I-12, D-3368).
	 *
	 * @param object $kits    The release's kits.
	 * @param string $role    The part's role in a preset's picks.
	 * @param string $fixture The photo's fixture, without `.rgba.b64`.
	 * @param string $name    The name the upload and its meta key take.
	 * @return array{0: int, 1: WC_Product, 2: object}|string The kit's ID, the part and the preset, or `none`, or why
	 *                                                         the upload was refused.
	 */
	function cbuild_seed_photo( object $kits, string $role, string $fixture, string $name ) {
		foreach ( wc_get_products( array( 'type' => 'cbuild_kit', 'limit' => 50, 'return' => 'ids', 'status' => 'publish' ) ) as $id ) {
			$kit = $kits->kit( (int) $id );
			if ( null === $kit || ! $kit->settings->view3d ) {
				continue;
			}
			foreach ( $kit->presets as $preset ) {
				$part = wc_get_product( (int) ( $preset->picks[ $role ] ?? 0 ) );
				if ( ! $part instanceof WC_Product ) {
					continue;
				}
				$bytes = base64_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/tests/Fixtures/photos/' . $fixture . '.rgba.b64' ), true );
				$image = imagecreatetruecolor( 64, 64 );
				imagealphablending( $image, false );
				imagesavealpha( $image, true );
				foreach ( str_split( (string) $bytes, 4 ) as $at => $pixel ) {
					imagesetpixel( $image, $at % 64, intdiv( $at, 64 ), (int) imagecolorallocatealpha( $image, ord( $pixel[0] ), ord( $pixel[1] ), ord( $pixel[2] ), 127 - intdiv( ord( $pixel[3] ) * 127, 255 ) ) );
				}
				ob_start();
				imagepng( $image );
				$upload = wp_upload_bits( 'cbuild-upgrade-' . $name . '.png', null, (string) ob_get_clean() );
				if ( ! empty( $upload['error'] ) ) {
					return 'refused ' . $upload['error'];
				}
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$attachment = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'cbuild-upgrade-' . $name, 'post_status' => 'inherit' ), $upload['file'] );
				wp_update_attachment_metadata( $attachment, wp_generate_attachment_metadata( $attachment, $upload['file'] ) );
				$part->update_meta_data( '_upgrade_' . $name . '_had', (string) $part->get_image_id() );
				$part->set_image_id( $attachment );
				$part->save();
				return array( (int) $id, $part, $preset );
			}
		}
		return 'none';
	}
}
if ( 'read' === ( $cbuild_args[0] ?? '' ) ) {
	$order = wc_get_order( (int) ( $cbuild_args[1] ?? 0 ) );
	if ( ! $order instanceof WC_Order ) {
		echo "no order\n";
		return;
	}
	$lines = count( $order->get_items() );
	$found = 0;
	foreach ( $order->get_items() as $item ) {
		$found += $item instanceof WC_Order_Item_Product && $item->get_product() instanceof WC_Product ? 1 : 0;
	}
	ob_start();
	do_action( 'woocommerce_admin_order_data_after_order_details', $order );
	ob_end_clean();
	// The old release's kits, as its own fixture stored them: each read by this release, and each preset priced.
	$container = CreativeBranding\SkateboardBuilder\Plugin::container();
	$kits      = $container->get( CreativeBranding\SkateboardBuilder\Port\Kits::class );
	$states    = $container->get( CreativeBranding\SkateboardBuilder\Service\BuildState::class );
	$stored    = wc_get_products( array( 'type' => 'cbuild_kit', 'limit' => 50, 'return' => 'ids', 'status' => array( 'publish', 'private', 'draft' ) ) );
	$read      = 0;
	$three     = 0;
	$both      = 0;
	$solid     = 0;
	$presets   = 0;
	$priced    = 0;
	foreach ( $stored as $id ) {
		$kit = $kits->kit( (int) $id );
		if ( null === $kit ) {
			continue;
		}
		++$read;
		// No kit the old release made has the 3D view on after the update (D-476).
		$three += $kit->settings->view3d ? 1 : 0;
		// From 1.5.0 (D-690): a kit saved before reads its board view from view_3d, so each with the 3D view on has both
		// views, as it had, and none opens in 3D.
		$both  += CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView::Both === $kit->settings->board ? 1 : 0;
		$solid += CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView::Solid === $kit->settings->board ? 1 : 0;
		foreach ( $kit->presets as $preset ) {
			++$presets;
			$priced += null !== $states->of( (int) $id, $preset->picks ) ? 1 : 0;
		}
	}
	// The build 0.8.0 saved, listed by this release.
	$user  = (int) ( $cbuild_args[2] ?? 0 );
	$builds = $container->get( CreativeBranding\SkateboardBuilder\Service\SavedBuilds::class );
	$list   = $user > 0 ? $builds->of( $user ) : array();
	$saved  = count( $list );
	// Each reopened as My builds opens it (the spec reviewer's M10 S6): a build saved before 1.0.0 kept no prices, so
	// it shows no price changes and no total then, whatever else changed. One saved by 1.0.0 or later kept them
	// (D-254): it shows the total it kept, and no price change where the shop changed none.
	$clean = 0;
	$kept  = 0;
	foreach ( $list as $build ) {
		// A build where nothing changed does not reopen at all (SavedBuilds::reopened()), so one of its parts is sold
		// out first: then it must reopen, saying so, and with no prices it never kept.
		$picks = $build->picks;
		$part  = wc_get_product( (int) end( $picks ) );
		if ( $part instanceof WC_Product ) {
			$part->set_stock_quantity( 0 );
			$part->set_stock_status( 'outofstock' );
			$part->save();
		}
		$again  = $builds->reopened( $user, $build->uuid );
		// One that doesn't reopen at all is not clean (the spec reviewer's M10 m2).
		$clean += null !== $again && null === $again->then && array() === $again->prices ? 1 : 0;
		$kept  += null !== $again && null !== $again->then && array() === $again->prices ? 1 : 0;
	}
	// The grip the layer seed made, if it made one: its resized copies on disk, and the parts still missing copies (#129).
	$layer   = (int) ( $cbuild_args[3] ?? 0 );
	$copies  = $layer > 0 ? count( (array) glob( wp_get_upload_dir()['basedir'] . '/creative-skateboard-builder/layers/' . $layer . '-*' ) ) : 0;
	$missing = count( $container->get( CreativeBranding\SkateboardBuilder\Service\PartRenditions::class )->unrenderedParts() );
	// The build the old release's cart placed, if it placed one: read by this release as one build, each line where
	// the old release put it, none out of place (S14-8).
	$placed  = wc_get_order( (int) ( $cbuild_args[4] ?? 0 ) );
	$reading = $placed instanceof WC_Order ? CreativeBranding\SkateboardBuilder\Order\OrderLines::read( $placed ) : null;
	$builds  = null === $reading ? 0 : count( $reading->builds );
	$astray  = null === $reading ? 0 : count( $reading->mismatches );
	echo "read: order {$order->get_id()}, {$lines} lines, {$found} products, total {$order->get_total()}; kits " . $read . ' of ' . count( $stored ) . ", presets {$priced} of {$presets} priced; kits with 3D on {$three}, both {$both}, in 3D first {$solid}; saved builds {$saved}, {$clean} reopened with no prices then, {$kept} with the prices kept; layer copies {$copies}, parts missing copies {$missing}; placed builds {$builds}, out of place {$astray}\n";
	return;
}

// The published kits the active release reads, by ID, for its state route to be asked of each. A kit only a newer
// fixture made (1.9.0's graphic kit, on a lane whose browser site had it) has no documents after step 1's uninstall,
// and the old release rightly says there is no such kit, so it is not asked (D-2177).
if ( 'kit-ids' === ( $cbuild_args[0] ?? '' ) ) {
	$port = 'CreativeBranding\\SkateboardBuilder\\Port\\Kits';
	$kits = interface_exists( $port ) ? CreativeBranding\SkateboardBuilder\Plugin::container()->get( $port ) : null;
	$read = array();
	if ( null !== $kits && method_exists( $kits, 'kit' ) ) {
		foreach ( wc_get_products( array( 'type' => 'cbuild_kit', 'limit' => 50, 'return' => 'ids', 'status' => 'publish' ) ) as $id ) {
			if ( null !== $kits->kit( (int) $id ) ) {
				$read[] = (int) $id;
			}
		}
	}
	echo 'kit-ids:' . implode( ' ', $read ) . "\n";
	return;
}

// How many kits the active release reads, of those stored: run on the old release and again on this one.
if ( 'kits' === ( $cbuild_args[0] ?? '' ) ) {
	$port = 'CreativeBranding\\SkateboardBuilder\\Port\\Kits';
	if ( ! interface_exists( $port ) ) {
		echo "kits:0\n";
		return;
	}
	$kits = CreativeBranding\SkateboardBuilder\Plugin::container()->get( $port );
	// 0.3.x's Kits was a stub with no kit(): no kit could be read before 0.4.0.
	if ( ! method_exists( $kits, 'kit' ) ) {
		echo "kits:0\n";
		return;
	}
	$read  = 0;
	$three = 0;
	$both  = 0;
	$solid = 0;
	$board = false;
	foreach ( wc_get_products( array( 'type' => 'cbuild_kit', 'limit' => 50, 'return' => 'ids', 'status' => array( 'publish', 'private', 'draft' ) ) ) as $id ) {
		$kit   = $kits->kit( (int) $id );
		$read += null === $kit ? 0 : 1;
		// The 3D view arrived in 1.4.0: a release before it has no such setting, and so no kit with it on (D-605).
		$on     = null !== $kit && isset( $kit->settings ) && true === ( $kit->settings->view3d ?? false );
		$three += $on ? 1 : 0;
		// The board view arrived in 1.5.0 (D-690), read here by its stored value: a kit saved on it keeps its own.
		$view = null !== $kit && isset( $kit->settings ) && isset( $kit->settings->board ) && $kit->settings->board instanceof BackedEnum ? $kit->settings->board->value : null;
		if ( null !== $view ) {
			$board  = true;
			$both  += 'both' === $view ? 1 : 0;
			$solid += '3d' === $view ? 1 : 0;
		}
	}
	// Before 1.5.0, each kit with the 3D view on has both views after the update, as it had, and none opens in 3D (D-690).
	if ( ! $board ) {
		$both  = $three;
		$solid = 0;
	}
	echo "kits:{$read} 3d:{$three} both:{$both} first:{$solid}\n";
	return;
}

// A published kit with a step keyed `deck`, for tools/upgrade/straddle.php to draw (ALL-N-6, D-2866): "deck:<ID>",
// or "deck:0" when the release's fixture made none.
if ( 'deck' === ( $cbuild_args[0] ?? '' ) ) {
	$port  = 'CreativeBranding\\SkateboardBuilder\\Port\\Kits';
	$found = 0;
	if ( interface_exists( $port ) ) {
		$kits = CreativeBranding\SkateboardBuilder\Plugin::container()->get( $port );
		foreach ( wc_get_products( array( 'type' => 'cbuild_kit', 'limit' => 50, 'return' => 'ids', 'status' => 'publish', 'orderby' => 'ID', 'order' => 'ASC' ) ) as $id ) {
			$kit = method_exists( $kits, 'kit' ) ? $kits->kit( (int) $id ) : null;
			if ( null !== $kit && isset( $kit->slots ) && method_exists( $kit->slots, 'get' ) && null !== $kit->slots->get( 'deck' ) ) {
				$found = (int) $id;
				break;
			}
		}
	}
	echo "deck:{$found}\n";
	return;
}

// After the run: the seed's products, orders and customers deleted. The kits the old fixture made are the browser
// suite's own, which its setup writes afresh.
if ( 'clean' === ( $cbuild_args[0] ?? '' ) ) {
	foreach ( wc_get_products( array( 'sku' => 'UPG-', 'limit' => -1, 'return' => 'ids' ) ) as $id ) {
		wp_delete_post( (int) $id, true );
	}
	foreach ( wc_get_orders( array( 'billing_email' => 'shopper+1@example.com', 'limit' => -1 ) ) as $order ) {
		$order->delete( true );
	}
	foreach ( array( 'cbuild-upgrade-grip', 'cbuild-upgrade-bolts', 'cbuild-upgrade-wheel' ) as $title ) {
		foreach ( get_posts( array( 'post_type' => 'attachment', 'title' => $title, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
			wp_delete_attachment( (int) $id, true );
		}
	}
	// The bolts' hardware and the pale wheel's wheels get their own photos back (#259, #266).
	foreach ( array( '_upgrade_bolts_had', '_upgrade_wheel_had' ) as $had ) {
		foreach ( wc_get_products( array( 'limit' => -1, 'type' => array( 'simple', 'variation' ), 'meta_key' => $had, 'return' => 'objects' ) ) as $part ) {
			$part->set_image_id( (int) $part->get_meta( $had, true ) );
			$part->delete_meta_data( $had );
			$part->save();
		}
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( get_users( array( 'search' => 'upgrade-shopper-*', 'search_columns' => array( 'user_login' ), 'fields' => 'ID' ) ) as $id ) {
		wp_delete_user( (int) $id );
	}
	echo "clean\n";
	return;
}

// 0.5.0 on (S14-8, O7): a build placed through the old release's own cart, as a shopper places one: the add-to-cart
// form's request, which its cart hooks judge, add the kit's line and a line for each part and tie them together, and
// a checkout that writes the order its own order hooks keep. A release before 0.5.0 had no cart, and places none.
if ( 'placed' === ( $cbuild_args[0] ?? '' ) ) {
	$port = 'CreativeBranding\\SkateboardBuilder\\Port\\Kits';
	if ( ! class_exists( 'CreativeBranding\\SkateboardBuilder\\Service\\BuildCart' ) || ! interface_exists( $port ) ) {
		echo "placed:none\n";
		return;
	}
	wc_load_cart();
	$kits = CreativeBranding\SkateboardBuilder\Plugin::container()->get( $port );
	foreach ( wc_get_products( array( 'type' => 'cbuild_kit', 'limit' => 50, 'return' => 'ids' ) ) as $id ) {
		$kit = $kits->kit( (int) $id );
		foreach ( null === $kit ? array() : $kit->presets as $preset ) {
			WC()->cart->empty_cart();
			$_POST['cbuild'] = array( 'picks' => array_map( 'strval', $preset->picks ) );
			$key             = WC()->cart->add_to_cart( (int) $id, 1 );
			unset( $_POST['cbuild'] );
			if ( false === $key || count( WC()->cart->get_cart() ) < 2 ) {
				continue;
			}
			WC()->cart->calculate_totals();
			$order = WC()->checkout()->create_order( array( 'billing_email' => 'shopper+1@example.com', 'billing_first_name' => 'Upgrade', 'billing_country' => 'CA', 'payment_method' => '' ) );
			WC()->cart->empty_cart();
			if ( ! is_int( $order ) ) {
				echo 'placed:refused ' . ( is_wp_error( $order ) ? $order->get_error_message() : '' ) . "\n";
				return;
			}
			$placed = wc_get_order( $order );
			$placed->set_status( 'processing' );
			$placed->save();
			echo "placed:{$order}\n";
			return;
		}
	}
	echo "placed:none\n";
	return;
}

// 1.8.0 on (#259, D-2191): a build whose bolts' photo the old release read and kept. The hardware of the first preset
// with hardware of a kit with the 3D view on takes a photo of brass bolts, the demo's, as the plugin samples it
// (tests/Fixtures/photos/), which 1.8.0 read black (#255). Its state is asked for, so the old release keeps its reading,
// and `bolts-read` asks again after the update. It prints `bolts:<kit> <hardware> <color>`, or `bolts:none` before
// 1.8.0, which read no part's colour. `clean` gives the hardware its photo back.
if ( 'bolts' === ( $cbuild_args[0] ?? '' ) || 'bolts-read' === ( $cbuild_args[0] ?? '' ) ) {
	$colour = static function ( int $kit, array $picks ): string {
		$request = new WP_REST_Request( 'GET', '/cbuild/v1/kits/' . $kit . '/state' );
		$request->set_query_params( array( 'cbuild' => array_map( 'strval', $picks ) ) );
		$data = rest_do_request( $request )->get_data();
		$bolts = is_array( $data ) ? ( $data['view']['scene']['bolts'] ?? null ) : null;
		return is_array( $bolts ) && is_string( $bolts['color'] ?? null ) ? $bolts['color'] . ' ' . ( $bolts['finish'] ?? '' ) : 'none';
	};
	$kits = CreativeBranding\SkateboardBuilder\Plugin::container()->get( CreativeBranding\SkateboardBuilder\Port\Kits::class );
	if ( 'bolts-read' === $cbuild_args[0] ) {
		$kit = $kits->kit( (int) ( $cbuild_args[1] ?? 0 ) );
		foreach ( null === $kit ? array() : $kit->presets as $preset ) {
			if ( (int) ( $preset->picks['hardware'] ?? 0 ) === (int) ( $cbuild_args[2] ?? 0 ) ) {
				echo 'bolts-read:' . $colour( (int) $cbuild_args[1], $preset->picks ) . "\n";
				return;
			}
		}
		echo "bolts-read:none\n";
		return;
	}
	if ( ! interface_exists( 'CreativeBranding\\SkateboardBuilder\\Port\\PartColours' ) ) {
		echo "bolts:none\n";
		return;
	}
	$found = cbuild_seed_photo( $kits, 'hardware', 'hardware-brass', 'bolts' );
	if ( is_string( $found ) ) {
		echo "bolts:{$found}\n";
		return;
	}
	[ $id, $hardware, $preset ] = $found;
	echo 'bolts:' . $id . ' ' . $hardware->get_id() . ' ' . $colour( $id, $preset->picks ) . "\n";
	return;
}

// 1.5.0 on (#266, D-2198): a build whose wheels' photo the old release read and kept. The wheels of the first preset of
// a kit with the 3D view on take Blotto's White 53, a cream wheel on white with a soft shadow, the demo's, as the plugin
// samples it (tests/Fixtures/photos/), which 1.8.0 refused. Its state is asked for, so the old release keeps its
// refusal, and `wheel-read` asks again after the update. It prints `wheel:<kit> <wheels> <face>`, the face's box and
// tread or `none`, or `wheel:none` before 1.5.0, which read no wheel's face. `clean` gives the wheels their photo back.
// From 1.9.0, a shopper's graphic the old release recorded, its file named by its token (A4's audit, Routes F7,
// D-2700): `graphic` records one through the old release's own store and folder; `graphic-read <token>` reads it after
// the update, finds and serves the file by its token's name, with no file under the new name, then puts its upload
// eight days back and runs the day's retention, which deletes it with its file (Zach, 9 Dec: no file is renamed).
if ( 'graphic' === ( $cbuild_args[0] ?? '' ) || 'graphic-read' === ( $cbuild_args[0] ?? '' ) ) {
	$container = CreativeBranding\SkateboardBuilder\Plugin::container();
	if ( ! interface_exists( CreativeBranding\SkateboardBuilder\Port\GraphicStore::class ) ) {
		echo "graphic:none\n";
		return;
	}
	$store  = $container->get( CreativeBranding\SkateboardBuilder\Port\GraphicStore::class );
	$files  = $container->get( CreativeBranding\SkateboardBuilder\Port\GraphicFiles::class );
	$folder = wp_get_upload_dir()['basedir'] . '/creative-skateboard-builder/graphics/';
	$plain  = dirname( __DIR__, 2 ) . '/tests/Fixtures/graphics/plain.png';
	if ( 'graphic' === $cbuild_args[0] ) {
		$token   = bin2hex( random_bytes( 16 ) );
		$admin   = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
		$graphic = new CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic( $token, 'user:' . (int) ( $admin[0] ?? 1 ), CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType::Png, 40, 30, (int) filesize( $plain ), new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ), 0 );
		$path    = (string) $files->path( $graphic->fileName() );
		copy( $plain, $path );
		$store->add( $graphic );
		// Up to 1.9.0 the file is named by its token; from 1.10.0 by its stem, the token keyed by the site's name key
		// (D-2807), so the name the old release wrote is what the update must keep (D-3240).
		$name = basename( $path );
		echo is_file( $folder . $name ) && str_starts_with( $path, $folder ) ? 'graphic:' . $token . ' ' . $name . "\n" : "graphic:not written in the folder\n";
		return;
	}
	$token   = (string) ( $cbuild_args[1] ?? '' );
	$name    = (string) ( $cbuild_args[2] ?? $token . '.png' );
	$graphic = $store->find( $token );
	if ( null === $graphic ) {
		echo "graphic-read:no record\n";
		return;
	}
	$said = array();
	$said[] = $files->found( $graphic->fileName() ) === $folder . $name ? 'found by its name' : 'not found by its name';
	$key    = CreativeBranding\SkateboardBuilder\Support\GraphicNameKey::current();
	$stem   = null === $key ? null : CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem::of( $token, $key );
	// From D-2807 the update makes no key and renames no file: a 1.9.0 file keeps its token's name, a 1.10.0 file the
	// stem it was written under, and no copy under another name appears (D-3240).
	$other  = array_filter( array( $token . '.png', null === $stem ? null : $stem . '.png' ), static fn ( ?string $one ): bool => null !== $one && $one !== $name );
	$said[] = array() === array_filter( $other, static fn ( string $one ): bool => is_file( $folder . $one ) ) ? 'no new name' : 'renamed';
	wp_set_current_user( (int) ( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] ?? 0 ) );
	$own    = $container->get( CreativeBranding\SkateboardBuilder\Service\OwnGraphics::class );
	$served = $own->served( $token );
	$level  = ob_get_level();
	ob_start();
	// Sent by the folder as the route sends it, but past this buffer alone: the container's folder closes every buffer, as
	// it does on a request (PERF-9, D-2301), which would write the file past WP-CLI's and ahead of this line (A4's F7).
	$sent  = null !== $served && in_array( $served['file'], $served['graphic']->files(), true ) && ( new CreativeBranding\SkateboardBuilder\Adapter\GraphicFolder( ob_get_level() ) )->send( $served['file'] );
	$bytes = '';
	while ( ob_get_level() > $level ) {
		$bytes = (string) ob_get_clean() . $bytes;
	}
	$said[] = $sent && file_get_contents( $plain ) === $bytes ? 'served' : 'not served';
	$posts  = get_posts( array( 'post_type' => 'cbuild_graphic', 'post_status' => 'private', 'name' => $token, 'fields' => 'ids' ) );
	$gmt    = gmdate( 'Y-m-d H:i:s', time() - 8 * DAY_IN_SECONDS );
	wp_update_post( array( 'ID' => (int) ( $posts[0] ?? 0 ), 'post_date_gmt' => $gmt, 'post_date' => get_date_from_gmt( $gmt ) ) );
	$container->get( CreativeBranding\SkateboardBuilder\Service\GraphicPurge::class )->run( 0 );
	$said[] = null === $store->find( $token ) && ! is_file( $folder . $name ) ? 'expired' : 'not expired';
	echo 'graphic-read:' . implode( ', ', $said ) . "\n";
	return;
}

// From 1.10.0, a graphic placed, saved and ordered on the old release (the 1.11.0 spec review's SR-2, D-3608; the plan's
// "npm run upgrade with a placed, saved and ordered graphic", reviews/M21.md): `graphic-kept` records a graphic, keeps
// it on a saved build of the administrator's, through the old release's own store, and on a deck's order line, through
// its own `GraphicLine`, each at one placement. It prints `graphic-kept:<token> <uuid> <order> <placement>`, or
// `graphic-kept:none` before 1.10.0. `graphic-kept-read` reads both back with this release, by its own readers, and
// says whether each placement is the one written; then deletes the order and the build.
if ( 'graphic-kept' === ( $cbuild_args[0] ?? '' ) || 'graphic-kept-read' === ( $cbuild_args[0] ?? '' ) ) {
	$container = CreativeBranding\SkateboardBuilder\Plugin::container();
	$builds    = $container->get( CreativeBranding\SkateboardBuilder\Port\SavedBuildStore::class );
	$admin     = (int) ( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] ?? 1 );
	if ( 'graphic-kept-read' === $cbuild_args[0] ) {
		[ , $token, $uuid, $order_id, $at ] = array_pad( $cbuild_args, 5, '' );
		$said  = array();
		$build = $builds->find( $admin, $uuid );
		$said[] = null !== $build && null !== $build->art && $token === $build->art->token && $at === $build->art->at ? 'saved kept' : 'saved moved';
		$order = wc_get_order( (int) $order_id );
		$line  = null;
		foreach ( $order instanceof WC_Order ? $order->get_items() : array() as $item ) {
			$line = $line ?? CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine::read( $item->get_meta( CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys::LINE, true ) );
		}
		$said[] = null !== $line && $token === $line->token && $at === $line->placement->written() ? 'ordered kept' : 'ordered moved';
		if ( $order instanceof WC_Order ) {
			$order->delete( true );
		}
		$builds->delete( $admin, $uuid );
		echo 'graphic-kept-read:' . implode( ', ', $said ) . "\n";
		return;
	}
	if ( ! class_exists( CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine::class ) || ! class_exists( CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt::class ) ) {
		echo "graphic-kept:none\n";
		return;
	}
	$kits   = $container->get( CreativeBranding\SkateboardBuilder\Port\Kits::class );
	$picked = null;
	foreach ( wc_get_products( array( 'type' => 'cbuild_kit', 'limit' => 50, 'return' => 'ids', 'status' => 'publish' ) ) as $id ) {
		foreach ( $kits->kit( (int) $id )?->presets ?? array() as $preset ) {
			if ( wc_get_product( (int) ( $preset->picks['deck'] ?? 0 ) ) instanceof WC_Product ) {
				$picked = array( (int) $id, $preset->picks );
				break 2;
			}
		}
	}
	if ( null === $picked ) {
		echo "graphic-kept:no kit with a deck\n";
		return;
	}
	[ $kit, $picks ] = $picked;
	$deck  = (int) $picks['deck'];
	$plain = dirname( __DIR__, 2 ) . '/tests/Fixtures/graphics/plain.png';
	$token = bin2hex( random_bytes( 16 ) );
	$graphic = new CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic( $token, 'user:' . $admin, CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType::Png, 40, 30, (int) filesize( $plain ), new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ), 0 );
	copy( $plain, (string) $container->get( CreativeBranding\SkateboardBuilder\Port\GraphicFiles::class )->path( $graphic->fileName() ) );
	$container->get( CreativeBranding\SkateboardBuilder\Port\GraphicStore::class )->add( $graphic );
	// Off the deck's middle and turned, so a placement read back as any other is seen: the deck 8.5 by 32 in.
	$placement = new CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement( 1500, -2500, 215900, 90 );
	$at        = $placement->written();
	$now       = new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
	$uuid      = wp_generate_uuid4();
	$saved     = $builds->put( new CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild( $uuid, $admin, $kit, array_map( 'intval', $picks ), false, 'Upgrade check', $now, $now, null, new CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt( $token, $at ) ) );
	$order     = wc_create_order( array( 'customer_id' => $admin ) );
	$item      = $order->get_item( $order->add_product( wc_get_product( $deck ), 1 ) );
	$item->add_meta_data( CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys::LINE, ( new CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine( $token, $kit, $deck, $placement, 300, 215900, 812800 ) )->toArray(), true );
	$item->save();
	$order->calculate_totals();
	$order->save();
	echo $saved ? 'graphic-kept:' . $token . ' ' . $uuid . ' ' . $order->get_id() . ' ' . $at . "\n" : "graphic-kept:the build was not saved\n";
	return;
}

// From 1.10.0, a rollback (SR-2, D-3608): the old release, running, finds 1.11.0's floor in `cbuild_settings`, as a shop
// that went back to it after saving the floor would. `least-dpi` writes it beside the old release's print settings and
// asks the old release's own reader: it prints `least-dpi:kept` where every setting the old release knows reads as it
// did before, or what changed, or `least-dpi:none` before 1.10.0. `least-dpi-read` asks this release for the floor.
if ( 'least-dpi' === ( $cbuild_args[0] ?? '' ) || 'least-dpi-read' === ( $cbuild_args[0] ?? '' ) ) {
	$terms = CreativeBranding\SkateboardBuilder\Port\PrintTerms::class;
	if ( ! interface_exists( $terms ) ) {
		echo "least-dpi:none\n";
		return;
	}
	$read = static fn(): array => CreativeBranding\SkateboardBuilder\Plugin::container()->get( $terms )->settings()->values;
	if ( 'least-dpi-read' === $cbuild_args[0] ) {
		echo 'least-dpi-read:' . (string) ( $read()['graphic_least_dpi'] ?? 'none' ) . "\n";
		return;
	}
	$before   = $read();
	$settings = (array) get_option( 'cbuild_settings', array() );
	update_option( 'cbuild_settings', array_merge( $settings, array( 'graphic_least_dpi' => 150 ) ) );
	wp_cache_flush();
	$after = $read();
	// 1.11.0 reads the floor itself, so it is in both readings (the default before, 150 after): the other settings are what must not move.
	unset( $before['graphic_least_dpi'], $after['graphic_least_dpi'] );
	echo $before === $after ? "least-dpi:kept\n" : 'least-dpi:' . wp_json_encode( array( $before, $after ) ) . "\n";
	return;
}

if ( 'wheel' === ( $cbuild_args[0] ?? '' ) || 'wheel-read' === ( $cbuild_args[0] ?? '' ) ) {
	$face = static function ( int $kit, array $picks ): string {
		$request = new WP_REST_Request( 'GET', '/cbuild/v1/kits/' . $kit . '/state' );
		$request->set_query_params( array( 'cbuild' => array_map( 'strval', $picks ) ) );
		$data   = rest_do_request( $request )->get_data();
		$wheels = is_array( $data ) ? ( $data['view']['scene']['wheels'] ?? null ) : null;
		$box    = is_array( $wheels ) ? ( $wheels['face'] ?? null ) : null;
		return is_array( $box ) ? $box['x'] . ',' . $box['y'] . ',' . $box['size'] . ',' . ( $wheels['color'] ?? '' ) : 'none';
	};
	$kits = CreativeBranding\SkateboardBuilder\Plugin::container()->get( CreativeBranding\SkateboardBuilder\Port\Kits::class );
	if ( 'wheel-read' === $cbuild_args[0] ) {
		$kit = $kits->kit( (int) ( $cbuild_args[1] ?? 0 ) );
		foreach ( null === $kit ? array() : $kit->presets as $preset ) {
			if ( (int) ( $preset->picks['wheels'] ?? 0 ) === (int) ( $cbuild_args[2] ?? 0 ) ) {
				echo 'wheel-read:' . $face( (int) $cbuild_args[1], $preset->picks ) . "\n";
				return;
			}
		}
		echo "wheel-read:none\n";
		return;
	}
	if ( ! interface_exists( 'CreativeBranding\\SkateboardBuilder\\Port\\WheelFaces' ) ) {
		echo "wheel:none\n";
		return;
	}
	$found = cbuild_seed_photo( $kits, 'wheels', 'wheel-white-53', 'wheel' );
	if ( is_string( $found ) ) {
		echo "wheel:{$found}\n";
		return;
	}
	[ $id, $wheels, $preset ] = $found;
	echo 'wheel:' . $id . ' ' . $wheels->get_id() . ' ' . $face( $id, $preset->picks ) . "\n";
	return;
}

// 0.7.0 on (#129, D-373): a grip with a layer image and no spec, in the category of a grip a kit offers, as the demo's
// grips were. Up to 1.1.0 such a grip got no resized copy, and nothing counted it missing; the update to 1.2.0 queues
// its job. Releases before 0.7.0 had no layer images, and make none.
if ( 'layer' === ( $cbuild_args[0] ?? '' ) ) {
	if ( ! class_exists( 'CreativeBranding\\SkateboardBuilder\\Service\\PartRenditions' ) ) {
		echo "layer:none\n";
		return;
	}
	$kits       = CreativeBranding\SkateboardBuilder\Plugin::container()->get( CreativeBranding\SkateboardBuilder\Port\Kits::class );
	$categories = array();
	foreach ( array_keys( $kits->all() ) as $kit ) {
		foreach ( $kits->candidates( (int) $kit, 'grip' ) as $part ) {
			$product    = wc_get_product( $part->id );
			$owner      = $product instanceof WC_Product && $product->get_parent_id() > 0 ? $product->get_parent_id() : $part->id;
			$categories = wp_get_post_terms( $owner, 'product_cat', array( 'fields' => 'ids' ) );
			break 2;
		}
	}
	if ( ! is_array( $categories ) || array() === $categories ) {
		echo "no layer: no kit offers a grip\n";
		return;
	}
	// A sheet of grip, 60 by 220 pixels, drawn with GD and put in the Media Library.
	$image = imagecreatetruecolor( 60, 220 );
	imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 31, 31, 34 ) );
	ob_start();
	imagepng( $image );
	$upload = wp_upload_bits( 'cbuild-upgrade-grip.png', null, (string) ob_get_clean() );
	if ( ! empty( $upload['error'] ) ) {
		echo "no layer: {$upload['error']}\n";
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$attachment = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'cbuild-upgrade-grip', 'post_status' => 'inherit' ), $upload['file'] );
	wp_update_attachment_metadata( $attachment, wp_generate_attachment_metadata( $attachment, $upload['file'] ) );
	$grip = new WC_Product_Simple();
	$grip->set_name( 'Upgrade grip sheet' );
	$grip->set_sku( 'UPG-grip-' . wp_generate_password( 6, false ) );
	$grip->set_regular_price( '9' );
	$grip->set_status( 'publish' );
	$grip->set_category_ids( array_map( 'intval', $categories ) );
	$grip->update_meta_data( '_cbuild_layer', (string) $attachment );
	$grip->save();
	echo "layer:{$attachment}\n";
	return;
}

// 0.8.0 on: a customer's saved build, made by the old release's own service, from its first kit's first preset.
// `jobs`: one of each job the old release registers, queued for its runner, so the measure of the classes a queue run
// loads before the update reads a run of every kind of job (tools/upgrade/loaded.php, D-1352). Each part job is for a
// product of the shop, each picture job for a published kit with no picks, as an empty cart composes it. It prints the
// jobs and their IDs, `jobs: <hook> <count>, …|<id> <id> …`, for upgrade.sh to run them by ID.
if ( 'jobs' === ( $cbuild_args[0] ?? '' ) ) {
	$group  = 'creative-skateboard-builder';
	$queued = array();
	$ids    = array();
	$kits   = wc_get_products( array( 'type' => 'cbuild_kit', 'limit' => 3, 'return' => 'ids', 'status' => 'publish' ) );
	$parts  = wc_get_products( array( 'type' => 'simple', 'limit' => 3, 'return' => 'ids' ) );
	$runs   = array(
		'cbuild_reindex'         => array( array() ),
		'cbuild_prune_pictures'  => array( array() ),
		'cbuild_import'          => array( array() ),
		'cbuild_index_part'      => array_map( static fn( $id ): array => array( (int) $id, 0 ), $parts ),
		'cbuild_compose_picture' => array_map( static fn( $id ): array => array( (int) $id, array() ), $kits ),
	);
	// From 1.7.0, the upkeep jobs, each with no arguments, in their own group, as the old release names them: the measure
	// and the update's failed-job check read them too (the 1.9.0 audit's ALL-H-1, D-2322).
	$upkeep = 'CreativeBranding\\SkateboardBuilder\\Port\\Upkeep';
	$groups = array_fill_keys( array_keys( $runs ), $group );
	if ( class_exists( $upkeep ) ) {
		foreach ( CreativeBranding\SkateboardBuilder\Port\Upkeep::jobs() as $hook ) {
			$runs[ $hook ]   = array( array() );
			$groups[ $hook ] = $upkeep::GROUP;
		}
	}
	foreach ( $runs as $hook => $each ) {
		if ( ! has_action( $hook ) ) {
			continue;
		}
		foreach ( $each as $job ) {
			$ids[] = (int) as_enqueue_async_action( $hook, $job, $groups[ $hook ] );
		}
		$queued[] = $hook . ' ' . count( $each );
	}
	echo 'jobs: ' . implode( ', ', $queued ) . '|' . implode( ' ', $ids ) . "\n";
	return;
}

if ( 'saved' === ( $cbuild_args[0] ?? '' ) ) {
	$service = 'CreativeBranding\\SkateboardBuilder\\Service\\SavedBuilds';
	if ( ! class_exists( $service ) ) {
		echo "saved:none\n";
		return;
	}
	$user = wp_insert_user( array( 'user_login' => 'upgrade-shopper-' . wp_generate_password( 6, false ), 'user_pass' => wp_generate_password(), 'user_email' => 'shopper+' . wp_rand( 2, 99999 ) . '@example.com', 'role' => 'customer' ) );
	$kits = CreativeBranding\SkateboardBuilder\Plugin::container()->get( CreativeBranding\SkateboardBuilder\Port\Kits::class );
	foreach ( wc_get_products( array( 'type' => 'cbuild_kit', 'limit' => 50, 'return' => 'ids' ) ) as $id ) {
		$kit = $kits->kit( (int) $id );
		foreach ( null === $kit ? array() : $kit->presets as $preset ) {
			$said = CreativeBranding\SkateboardBuilder\Plugin::container()->get( $service )->save( (int) $user, (int) $id, $preset->picks, true, 'Upgrade build' );
			if ( 'saved' === $said['code'] ) {
				echo "saved:{$user}\n";
				return;
			}
		}
	}
	echo "saved:none\n";
	return;
}

$ids = array();
foreach ( array( 'Deck 8.25', 'Trucks 149', 'Wheels 54', 'Bearings', 'Hardware 1 in', 'Grip' ) as $n => $name ) {
	$product = new WC_Product_Simple();
	$product->set_name( 'Upgrade ' . $name );
	$product->set_sku( 'UPG-' . $n . '-' . wp_generate_password( 6, false ) );
	$product->set_regular_price( (string) ( 10 + 5 * $n ) );
	$product->set_manage_stock( true );
	$product->set_stock_quantity( 5 );
	$attribute = new WC_Product_Attribute();
	$attribute->set_name( 'Size' );
	$attribute->set_options( array( $name ) );
	$attribute->set_visible( true );
	$product->set_attributes( array( $attribute ) );
	$ids[] = $product->save();
}
$order = wc_create_order( array( 'customer_id' => 0 ) );
foreach ( $ids as $id ) {
	$order->add_product( wc_get_product( $id ), 1 );
}
$order->set_billing_email( 'shopper+1@example.com' );
$order->calculate_totals();
$order->set_status( 'processing' );
$order->save();
echo 'order:' . $order->get_id() . "\n";

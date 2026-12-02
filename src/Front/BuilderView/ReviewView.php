<?php
/**
 * The review and the summary: each line with its photo, the total, Add to cart, Quick Look's banner and the 3D view's
 * switches (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BoardPicture;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\PartClasses;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The review and the summary: each line with its photo, the total, Add to cart, Quick Look's banner and the 3D view's
 * switches (S14-1, D-1142).
 *
 * @since 1.7.0
 */
final class ReviewView {

	/**
	 * The review (spec: Review and add to cart): the build by slot with a Change link each, assembly with its lead
	 * time, the returns notice, and the form that posts the build to WooCommerce's own add-to-cart handler.
	 *
	 * @param State                                      $state   The build's state.
	 * @param array<string, mixed>                       $answer  The state's answer.
	 * @param BuildLink                                  $link    The address of what is shown.
	 * @param callable(BuildLink): string                $url     Makes an address.
	 * @param list<string>                               $steps   The slots that are steps.
	 * @param array<string, int>                         $counted The part the total counts in each slot.
	 * @param array<string, array<string, mixed>>        $lines   The total's lines, by slot.
	 * @param callable(string): string                   $label   A slot's label.
	 * @param array<string, mixed>                       $summary The summary, whose assembly, arrival and total the review says
	 *                                                            again before Add to cart.
	 * @param array<string, list<array<string, string>>> $swaps Each slot's smart swaps' controls (#135).
	 * @return array<string, mixed>
	 */
	public static function review( State $state, array $answer, BuildLink $link, callable $url, array $steps, array $counted, array $lines, callable $label, array $summary, array $swaps = array() ): array {
		$wrong = array();
		foreach ( Cast::items( $answer['problems'] ?? null ) as $problem ) {
			$problem                                      = Cast::map( $problem );
			$wrong[ Cast::str( $problem['slot'] ?? '' ) ] = Cast::str( $problem['message'] ?? null );
		}
		$items      = array();
		$included   = Builder::bearingsIncluded( $state );
		$thumbnails = self::thumbnails( Cast::map( $answer['picture'] ?? null ) );
		// A row with no picture of its own keeps the thumbnail's place, empty (#132).
		$none = array( 'photoClasses' => ThemeClasses::CLASS_REVIEW_PHOTO ) + BoardPicture::image( null );
		foreach ( $state->kit->slots->keys() as $slot ) {
			if ( ! in_array( $slot, $steps, true ) ) {
				if ( SlotKey::BEARINGS === $slot && $included ) {
					// Wheels sold with their bearings fill the slot (spec: Bearings, D-246): said, and changed with the wheels.
					$items[] = array(
						'key'      => $slot,
						'classes'  => ThemeClasses::CLASS_REVIEW_ITEM,
						'label'    => $label( $slot ),
						'name'     => __( 'Included with your wheels', 'creative-skateboard-builder' ),
						'fits'     => true,
						'fit'      => '',
						'amount'   => '',
						'url'      => $url( $link->at( SlotKey::WHEELS ) ),
						'text'     => __( 'Change', 'creative-skateboard-builder' ),
						/* translators: %s: a slot's label, such as Trucks. */
						'change'   => sprintf( __( 'Change %s', 'creative-skateboard-builder' ), Words::inSentence( $label( SlotKey::WHEELS ) ) ),
						'swaps'    => array(),
						'hasSwaps' => false,
					) + $none;
				}
				continue;
			}
			$own = isset( $wrong[ $slot ] ) ? array( ThemeClasses::CLASS_REVIEW_ITEM, ThemeClasses::CLASS_REVIEW_ITEM . '--wrong' ) : array( ThemeClasses::CLASS_REVIEW_ITEM );
			// What another plugin adds lands on the row and on its thumbnail, so a flagged part blurs here too (#132).
			$added = isset( $counted[ $slot ] ) ? PartClasses::added( $state->id, $slot, $counted[ $slot ] ) : array();
			$photo = isset( $counted[ $slot ], $thumbnails[ $slot ] ) ? $thumbnails[ $slot ] : BoardPicture::image( null );
			// The deck's layer image is marked as its card's is, so a plugin that flags only a layer image blurs it and
			// leaves a photo sharp (D-398).
			$marks = true === ( $photo['drawn'] ?? null ) ? array( ThemeClasses::CLASS_REVIEW_PHOTO, ThemeClasses::CLASS_REVIEW_DRAWN ) : array( ThemeClasses::CLASS_REVIEW_PHOTO );
			unset( $photo['drawn'] );
			$items[] = array(
				'key'          => $slot,
				'classes'      => PartClasses::joined( $own, $added ),
				'photoClasses' => PartClasses::joined( $marks, $added ),
				'label'        => $label( $slot ),
				'name'         => isset( $counted[ $slot ] ) ? Cast::str( $lines[ $slot ]['name'] ?? null ) : __( 'None', 'creative-skateboard-builder' ),
				'fits'         => ! isset( $wrong[ $slot ] ),
				'fit'          => $wrong[ $slot ] ?? ( isset( $counted[ $slot ] ) ? __( 'Fits', 'creative-skateboard-builder' ) : '' ),
				'amount'       => isset( $counted[ $slot ] ) ? Cast::str( $lines[ $slot ]['amount'] ?? null ) : '',
				'url'          => $url( $link->at( $slot ) ),
				// "Change" to the eye, as the prototype has it, and read with the slot it changes.
				'text'         => __( 'Change', 'creative-skateboard-builder' ),
				/* translators: %s: a slot's label, such as Trucks. */
				'change'       => sprintf( __( 'Change %s', 'creative-skateboard-builder' ), Words::inSentence( $label( $slot ) ) ),
				// The slot's smart swaps, under its row (#135, D-397).
				'swaps'        => $swaps[ $slot ] ?? array(),
				'hasSwaps'     => array() !== ( $swaps[ $slot ] ?? array() ),
			) + $photo;
		}
		$texts = Cast::map( $answer['texts'] ?? null );
		$on    = Cast::bool( Cast::map( $answer['total'] ?? null )['assembly'] ?? null );
		$lead  = $on ? Cast::str( $texts['lead_time'] ?? null ) : '';
		/* translators: %s: how long the shop takes to put a build together, in the owner's words, such as 2 business days. */
		$lead = '' === $lead ? '' : sprintf( __( 'Assembly time: %s', 'creative-skateboard-builder' ), $lead );
		// A kit that never assembles says nothing of assembly at the review: no line, no fee, no notice (B6, D-651). The
		// summary asked the kit's rule (#204).
		$said   = Cast::bool( $summary['hasAssembly'] ?? null );
		$notice = $said ? Cast::str( $texts['returns_notice'] ?? null ) : '';
		$fields = array(
			array(
				'name'  => 'add-to-cart',
				'value' => (string) $state->id,
			),
		);
		$fields = array_merge( $fields, FormFields::fields( BuildLink::PARAM . '[picks]', $counted, array(), $state->kit->slots->keys() ) );
		$fields = array_merge(
			$fields,
			array(
				array(
					'name'  => BuildLink::PARAM . '[assembly]',
					'value' => $on ? '1' : '0',
				),
			)
		);
		// Save build's fields: the build alone, with nothing of the cart's (D-217). The kit goes under the plugin's own name:
		// WooCommerce adds `add-to-cart` to the cart on any request it comes with (includes/class-wc-form-handler.php).
		$saving    = $fields;
		$saving[0] = array(
			'name'  => SavedBuildHooks::KIT,
			'value' => (string) $state->id,
		);
		$replacing = '' !== $link->replace;
		$add       = $replacing ? __( 'Save changes', 'creative-skateboard-builder' ) : StateAnswer::text( __( 'Add to cart', 'creative-skateboard-builder' ), 'add_to_cart', $state->id );
		if ( $replacing ) {
			// From Edit build: the add takes the place of the build in the cart it came from (D-157).
			$fields[] = array(
				'name'  => BuildLink::PARAM . '[replace]',
				'value' => $link->replace,
			);
		}
		return array(
			'heading'     => __( 'Check your build', 'creative-skateboard-builder' ),
			'items'       => $items,
			// Under the parts, for a rider who wants risers when nothing asks for them (spec: The review, D-246).
			'addRisers'   => array(
				'shown' => in_array( SlotKey::RISERS, $state->kit->slots->keys(), true ) && ! in_array( SlotKey::RISERS, $steps, true ),
				'text'  => __( 'Add risers', 'creative-skateboard-builder' ),
				'url'   => $url( $link->at( SlotKey::RISERS ) ),
			),
			// All before Add to cart (spec: Review and add to cart), in the summary's own words.
			'assembly'    => Cast::str( $summary['assembly'] ?? null ),
			'hasAssembly' => $said,
			'hasArrival'  => Cast::bool( $summary['hasArrival'] ?? null ),
			'arrival'     => Cast::str( $summary['arrival'] ?? null ),
			/* translators: %s: the build's total, such as $184.00. */
			'total'       => sprintf( __( 'Total: %s', 'creative-skateboard-builder' ), Cast::str( $summary['total'] ?? null ) ),
			'hasLead'     => '' !== $lead,
			'lead'        => $lead,
			'hasNotice'   => '' !== $notice,
			'notice'      => $notice,
			'ready'       => Cast::bool( $answer['ready'] ?? null ),
			'action'      => $url( $link ),
			'fields'      => $fields,
			'saveFields'  => $saving,
			// From Edit build the add takes the place of the build in the cart, and says so (spec: Review and add to
			// cart, "Saving there replaces the build"; Cowork's review, should-fix 7).
			// From 1.5.0 a plugin words Add to cart through `cbuild_kit_text`'s `add_to_cart`; Save changes keeps its words,
			// which say the cart's build is replaced (options audit C2, D-599).
			'add'         => $add,
			'replacing'   => $replacing,
			// From 1.6.0 Quick Look's Add to cart banner, where the kit offers See it at real size and the build can go to
			// the cart (D-1039, D-1044): its tap submits this form, as Add to cart does.
			'banner'      => $state->kit->settings->view3d && $state->kit->settings->ar && Cast::bool( $answer['ready'] ?? null ) ? self::banner( $add, $state->id, Cast::str( $summary['total'] ?? null ) ) : null,
			'replaces'    => __( 'Saving replaces the build in your cart.', 'creative-skateboard-builder' ),
			// Said, and focused, once an add without a page load is done (D-155).
			'added'       => $replacing ? __( 'Your cart has the changed build.', 'creative-skateboard-builder' ) : __( 'The build is in your cart.', 'creative-skateboard-builder' ),
			// The build's link needs no account to open (P12, D-156). It is BuildLink::shared(): the parts, the step
			// and assembly, and nothing of the shopper's cart or the builder's own keys (spec: Share links; D-157).
			'link'        => $url( $link->shared()->at( State::REVIEW ) ),
			// From 1.5.0 a kit may offer neither (D-650); AR then sends the page's own address, `?page_id=N` too (D-1136).
			'shares'      => $state->kit->settings->shares,
			'page'        => $url( new BuildLink() ),
			'share'       => __( 'Link to this build', 'creative-skateboard-builder' ),
			'copy'        => __( 'Copy link', 'creative-skateboard-builder' ),
			'copied'      => __( 'Link copied.', 'creative-skateboard-builder' ),
			// Save build (D-217): for a signed-in customer, a form to My builds; for anyone else, the way to sign in
			// that brings them back to this build. From 1.5.0 a kit may offer neither (S1, D-650).
			'saves'       => $state->kit->settings->saves,
			'save'        => __( 'Save build', 'creative-skateboard-builder' ),
			'saveName'    => __( 'Name it (optional)', 'creative-skateboard-builder' ),
			'signIn'      => wp_login_url( $url( $link->shared()->at( State::REVIEW ) ) ),
			'signInText'  => __( 'Sign in to save this build', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The summary (spec: The total): the parts so far, assembly from the first step, any build discount, the
	 * total, the delivery line and what other plugins add.
	 *
	 * @param State                               $state  The build's state.
	 * @param array<string, mixed>                $answer The state's answer.
	 * @param BuildLink                           $link   The address of what is shown.
	 * @param callable(BuildLink): string         $url    Makes an address.
	 * @param array<string, array<string, mixed>> $lines  The total's lines, by slot.
	 * @param callable(string): string            $label  A slot's label.
	 * @return array<string, mixed>
	 */
	public static function summary( State $state, array $answer, BuildLink $link, callable $url, array $lines, callable $label ): array {
		$total    = Cast::map( $answer['total'] ?? null );
		$fee      = Cast::map( $total['fee'] ?? null );
		$saved    = Cast::map( $total['saved'] ?? null );
		$delivery = Cast::map( $answer['delivery'] ?? null );
		$on       = Cast::bool( $total['assembly'] ?? null );
		$rows     = array();
		foreach ( $lines as $slot => $line ) {
			$quantity = Cast::int( $line['quantity'] ?? null );
			$rows[]   = array(
				'key'    => $slot,
				'label'  => $label( $slot ),
				'name'   => Cast::str( $line['name'] ?? null ),
				/* translators: %s: how many of a part a build takes. */
				'count'  => $quantity > 1 ? sprintf( __( '× %s', 'creative-skateboard-builder' ), number_format_i18n( $quantity ) ) : '',
				'amount' => Cast::str( $line['amount'] ?? null ),
			);
		}
		$notes = array();
		foreach ( Cast::strings( $answer['notes'] ?? null ) as $note ) {
			$notes[] = array( 'text' => $note );
		}
		// A kit that never assembles says nothing of it, here as in the cart and on the order (B6, D-651; #204).
		$free     = 0 === Cast::int( $fee['amount'] ?? null );
		$said     = $state->kit->settings->assembly->said( $on, $free );
		$assembly = match ( $said ) {
			'unsaid' => '',
			'none'   => __( 'Assembly: not added', 'creative-skateboard-builder' ),
			'free'   => __( 'Assembly: free', 'creative-skateboard-builder' ),
			/* translators: %s: the assembly fee, such as $15.00. */
			'fee'    => sprintf( __( 'Assembly: %s', 'creative-skateboard-builder' ), Cast::str( $fee['text'] ?? null ) ),
		};
		$arrival = Cast::str( $delivery['arrival'] ?? null );
		$ships   = Cast::str( $delivery['line'] ?? null );
		return array(
			'heading'        => __( 'Your build', 'creative-skateboard-builder' ),
			'rows'           => $rows,
			'empty'          => array() === $rows,
			'emptyText'      => __( 'Nothing is chosen yet.', 'creative-skateboard-builder' ),
			'hasAssembly'    => 'unsaid' !== $said,
			'assembly'       => $assembly,
			// A button in a GET form, not a link (spec: SEO and sharing): a crawler never enters a state. From 1.5.0 shown
			// only while the shopper decides assembly; a kit that says always or never offers none (B6, D-651).
			'toggle'         => array(
				'shown'  => $state->kit->settings->assembly->shopperChooses(),
				'fields' => FormFields::flat( $link->assembled( ! $on )->query( $state->kit->slots ) ),
				'text'   => $on ? __( 'Remove assembly', 'creative-skateboard-builder' ) : __( 'Add assembly', 'creative-skateboard-builder' ),
			),
			'hasSaved'       => Cast::int( $saved['amount'] ?? null ) > 0,
			/* translators: %s: an amount of money, such as $12.00. */
			'saved'          => sprintf( __( 'Build discount: %s', 'creative-skateboard-builder' ), Words::delta( 'less', Cast::str( $saved['text'] ?? null ) ) ),
			'totalLabel'     => __( 'Total', 'creative-skateboard-builder' ),
			'total'          => Cast::str( Cast::map( $total['total'] ?? null )['text'] ?? null ),
			// The full price is no surprise at the review (P9): the board with each recommendation, said as an
			// estimate under the total, which counts what was picked (D-213).
			'hasEstimate'    => null !== ( $total['estimate'] ?? null ),
			/* translators: %s: an amount of money, such as $184.00. */
			'estimate'       => sprintf( __( 'A complete board from about %s', 'creative-skateboard-builder' ), Cast::str( Cast::map( $total['estimate'] ?? null )['text'] ?? null ) ),
			'estimateAmount' => Cast::str( Cast::map( $total['estimate'] ?? null )['text'] ?? null ),
			'hasArrival'     => '' !== $arrival,
			'arrival'        => $arrival,
			'hasShips'       => '' !== $ships,
			'ships'          => $ships,
			'notes'          => $notes,
			'kit'            => $state->id,
		);
	}

	/**
	 * Each picked part's thumbnail for its line in the review, by slot (#132, D-403): the picture its card shows, in
	 * the same rendition, so a part already seen loads nothing new. A deck whose card draws its layer image small (#99)
	 * has that, from the picture's own deck layer; any other part, its card's photo. Read from the answer's picture,
	 * which holds each counted part's card image, so nothing is asked for again.
	 *
	 * @param array<string, mixed> $picture The answer's picture, before the stage puts a large photo in the board's place.
	 * @return array<string, array<string, mixed>>
	 */
	public static function thumbnails( array $picture ): array {
		$thumbnails = array();
		foreach ( Cast::items( $picture['items'] ?? null ) as $item ) {
			$item = Cast::map( $item );
			$thumbnails[ Cast::str( $item['slot'] ?? null ) ] = BoardPicture::image( $item['image'] ?? null );
		}
		foreach ( Cast::items( $picture['layers'] ?? null ) as $layer ) {
			$layer = Cast::map( $layer );
			$drawn = SlotKey::DECK === Cast::str( $layer['slot'] ?? null ) ? BoardPicture::drawn( array( 'layers' => array( $layer ) ) ) : null;
			if ( null !== $drawn ) {
				// Kept, so the row marks it drawn as the card is (D-398).
				$thumbnails[ SlotKey::DECK ] = $drawn;
			}
		}
		return $thumbnails;
	}

	/**
	 * Quick Look's banner (1.6.0, D-1039, D-1044): the add's words, the kit's name and the build's total, each as plain
	 * text, since they go in the model's address as Apple's fragment, not on the page.
	 *
	 * @param string $add   The add's words.
	 * @param int    $kit   The kit product's ID.
	 * @param string $total The build's total, as the shop writes money.
	 * @return array{action: string, title: string, price: string}
	 */
	public static function banner( string $add, int $kit, string $total ): array {
		$plain = static fn( string $text ): string => html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return array(
			'action' => $plain( $add ),
			'title'  => $plain( get_the_title( $kit ) ),
			'price'  => $plain( $total ),
		);
	}

	/**
	 * The 3D view's part of the view (1.4.0, #139): whether the kit offers it, whether it offers the trick buttons, and
	 * the canvas's classes: its own, then the `cbuild_part_classes` of each part whose image it draws (the deck, the
	 * grip and the wheels; D-584). From 1.5.0 the place it opens on, as its buttons name it: the build's is `reset`
	 * (the options audit's T2, D-660), and whether the board opens in 3D, the kit's Board view the 3D view (#156, D-690).
	 * From 1.6.0 whether it offers See it at real size, the board in the room, which the device's own test then decides
	 * (D-910).
	 *
	 * @param State              $state   The build's state.
	 * @param array<string, int> $counted The parts the total counts, by slot.
	 * @return array{shown: bool, first: bool, tricks: bool, ar: bool, canvas: string, opens: string, veiled: bool}
	 */
	public static function three( State $state, array $counted ): array {
		$settings = $state->kit->settings;
		// The canvas draws the deck's graphic, the grip's sheet on its top and the wheels' images, so it takes each of
		// those parts' classes, as their pictures on the flat board do (F45, D-584). The other parts are drawn in a
		// colour, from no image a plugin could flag.
		$added = array();
		foreach ( array( SlotKey::DECK, SlotKey::GRIP, SlotKey::WHEELS ) as $slot ) {
			if ( isset( $counted[ $slot ] ) ) {
				$added = array_merge( $added, PartClasses::added( $state->id, $slot, $counted[ $slot ] ) );
			}
		}
		return array(
			'shown'  => $settings->view3d,
			'first'  => BoardView::Solid === $settings->board,
			'tricks' => $settings->view3d && $settings->tricks,
			// The kit offers the board in the room; whether the device can, its own test decides (1.6.0, D-910).
			'ar'     => $settings->view3d && $settings->ar,
			'canvas' => PartClasses::joined( array( ThemeClasses::CLASS_THREE_CANVAS ), $added ),
			'opens'  => 'build' === $settings->view3dOpens ? 'reset' : $settings->view3dOpens,
			// A canvas a plugin veils with its classes would be shown sharp at real size, so See it at real size hides
			// while it is (the options audit's N2, D-1045).
			'veiled' => array() !== $added,
		);
	}
}

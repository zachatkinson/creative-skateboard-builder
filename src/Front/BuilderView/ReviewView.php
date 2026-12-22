<?php
/**
 * The review before the cart (spec: Review and add to cart; S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BoardFor;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkAdded;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Front\SignInReturn;
use CreativeBranding\SkateboardBuilder\Service\BuildRequestKeys;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\BoardForKeys;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\PlainText;
use CreativeBranding\SkateboardBuilder\Words\AssemblyWords;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The review before the cart (spec: Review and add to cart).
 *
 * The build's rows, what is said before Add to cart, the form that adds it, and the ways to keep it.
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
		return array(
			'heading'   => self::heading(),
			'items'     => ReviewRows::rows( $state, $answer, $link, $url, $steps, $counted, $lines, $label, $swaps ),
			// Under the parts, for a rider who wants risers when nothing asks for them (spec: The review, D-246).
			'addRisers' => array(
				'shown' => in_array( SlotKey::RISERS, $state->kit->slots->keys(), true ) && ! in_array( SlotKey::RISERS, $steps, true ),
				'text'  => __( 'Add risers', 'creative-skateboard-builder' ),
				'url'   => $url( $link->at( SlotKey::RISERS ) ),
			),
		) + self::before( $answer, $summary ) + self::cart( $state, $answer, $link, $url, $counted, $summary ) + self::keep( $state, $link, $url, Cast::bool( $answer['ready'] ?? null ) );
	}

	/**
	 * All said before Add to cart (spec: Review and add to cart), in the summary's own words: assembly with its lead
	 * time, the arrival, the total and, for a build the shop will assemble, the returns notice. A kit that never assembles says nothing of assembly at the
	 * review: no line, no fee, no notice (B6, D-651). The summary asked the kit's rule (#204).
	 *
	 * @param array<string, mixed> $answer  The state's answer.
	 * @param array<string, mixed> $summary The summary.
	 * @return array<string, mixed>
	 */
	private static function before( array $answer, array $summary ): array {
		$texts = Cast::map( $answer['texts'] ?? null );
		// The lead time and the returns notice are about an assembled build alone: said where the build will be
		// assembled, the shopper's choice or the kit's Always, as the order's snapshot keeps them (D-1288).
		$on     = Cast::bool( Cast::map( $answer['total'] ?? null )['assembly'] ?? null );
		$lead   = AssemblyWords::said( $on ? Cast::str( $texts['lead_time'] ?? null ) : '' );
		$said   = Cast::bool( $summary['hasAssembly'] ?? null );
		$notice = $on ? Cast::str( $texts['returns_notice'] ?? null ) : '';
		return array(
			'assembly'    => Cast::str( $summary['assembly'] ?? null ),
			'hasAssembly' => $said,
			'hasArrival'  => Cast::bool( $summary['hasArrival'] ?? null ),
			'arrival'     => Cast::str( $summary['arrival'] ?? null ),
			'total'       => SummaryView::total( $summary ),
			'hasLead'     => '' !== $lead,
			'lead'        => $lead,
			'hasNotice'   => '' !== $notice,
			'notice'      => $notice,
		);
	}

	/**
	 * Who the board is for, with the add alone, where the link says (#380, D-3891): the kit's line keeps it for the
	 * checkout. Save build keeps no answer.
	 *
	 * @param BuildLink $link The address of what is shown.
	 * @return list<array{name: string, value: string}>
	 */
	private static function boardFor( BuildLink $link ): array {
		$answer = BoardFor::kept( LinkAdded::boardFor( $link ) );
		return '' === $answer ? array() : array( FormFields::pair( LinkKeys::field( BoardForKeys::REQUEST ), $answer ) );
	}

	/**
	 * The form that posts the build to WooCommerce's own add-to-cart handler, and Save build's fields: the build alone,
	 * with nothing of the cart's (D-217). The kit goes there under the plugin's own name: WooCommerce adds `add-to-cart`
	 * to the cart on any request it comes with (includes/class-wc-form-handler.php).
	 *
	 * @param State                       $state   The build's state.
	 * @param array<string, mixed>        $answer  The state's answer.
	 * @param BuildLink                   $link    The address of what is shown.
	 * @param callable(BuildLink): string $url     Makes an address.
	 * @param array<string, int>          $counted The part the total counts in each slot.
	 * @param array<string, mixed>        $summary The summary.
	 * @return array<string, mixed>
	 */
	private static function cart( State $state, array $answer, BuildLink $link, callable $url, array $counted, array $summary ): array {
		$on        = Cast::bool( Cast::map( $answer['total'] ?? null )['assembly'] ?? null );
		$picks     = array_merge( FormFields::fields( LinkKeys::field( BuildRequestKeys::PICKS ), $counted, array(), $state->kit->slots->keys() ), array( FormFields::pair( LinkKeys::field( BuildRequestKeys::ASSEMBLY ), $on ? '1' : '0' ) ) );
		$fields    = array_merge( array( FormFields::pair( CartFormKeys::ADD, (string) $state->id ) ), $picks, self::boardFor( $link ) );
		$replacing = '' !== $link->replace;
		$add       = $replacing ? __( 'Save changes', 'creative-skateboard-builder' ) : OwnerWords::text( __( 'Add to cart', 'creative-skateboard-builder' ), 'add_to_cart', $state->id );
		$ready     = Cast::bool( $answer['ready'] ?? null );
		return array(
			'ready'      => $ready,
			// From 1.11.0 Add to cart's own: ready, unless the shopper's own graphic can't be ordered as placed, which
			// `GraphicHeld` holds (D-3300). Save build keeps `ready`.
			'addable'    => $ready,
			'action'     => $url( $link ),
			// From Edit build: the add takes the place of the build in the cart it came from (D-157).
			'fields'     => $replacing ? array_merge( $fields, array( FormFields::pair( LinkKeys::field( BuildRequestKeys::REPLACE ), $link->replace ) ) ) : $fields,
			'saveFields' => array_merge( array( FormFields::pair( SavedBuildHooks::KIT, (string) $state->id ) ), $picks ),
			// From Edit build the add takes the place of the build in the cart, and says so (spec: Review and add to
			// cart, "Saving there replaces the build"; Cowork's review, should-fix 7).
			// From 1.5.0 a plugin words Add to cart through `cbuild_kit_text`'s `add_to_cart`; Save changes keeps its words,
			// which say the cart's build is replaced (options audit C2, D-599).
			'add'        => $add,
			'replacing'  => $replacing,
			// From 1.6.0 Quick Look's Add to cart banner, where the kit offers See it at real size and the build can go to
			// the cart (D-1039, D-1044): its tap submits this form, as Add to cart does.
			'banner'     => $state->kit->settings->view3d && $state->kit->settings->ar && $ready ? self::banner( $add, $state->id, Cast::str( $summary['total'] ?? null ) ) : null,
			'replaces'   => __( 'Saving replaces the build in your cart.', 'creative-skateboard-builder' ),
			// Said, and focused, once an add without a page load is done (D-155).
			'added'      => $replacing ? __( 'Your cart has the changed build.', 'creative-skateboard-builder' ) : __( 'The build is in your cart.', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The ways to keep the build: its link, and Save build.
	 *
	 * @param State                       $state The build's state.
	 * @param BuildLink                   $link  The address of what is shown.
	 * @param callable(BuildLink): string $url   Makes an address.
	 * @param bool                        $ready Whether the build can go to the cart.
	 * @return array<string, mixed>
	 */
	private static function keep( State $state, BuildLink $link, callable $url, bool $ready ): array {
		$shared = $link->shared();
		return array(
			// The build's link needs no account to open (P12, D-156). It is BuildLink::shared(): the parts, the step
			// and assembly, and nothing of the shopper's cart or the builder's own keys (spec: Share links; D-157).
			'link'       => $url( $shared->at( State::REVIEW ) ),
			// From 1.8.0 what AR's QR code and Quick Look's page carry: the same build, at its review once it is ready
			// and at the step shown until then, which the page has already landed on, so a phone opens the build as it
			// stands and never on an error (F1, D-1850).
			'arLink'     => $url( $shared->at( $ready ? State::REVIEW : $state->step ) ),
			// From 1.5.0 a kit may offer neither (D-650); AR then sends the page's own address, `?page_id=N` too (D-1136).
			'shares'     => $state->kit->settings->shares,
			'page'       => $url( new BuildLink() ),
			'share'      => __( 'Link to this build', 'creative-skateboard-builder' ),
			'copy'       => __( 'Copy link', 'creative-skateboard-builder' ),
			'copied'     => __( 'Link copied.', 'creative-skateboard-builder' ),
			// Save build (D-217): for a signed-in customer, a form to My builds; for anyone else, the way to sign in
			// that brings them back to this build. From 1.5.0 a kit may offer neither (S1, D-650).
			'saves'      => $state->kit->settings->saves,
			'save'       => __( 'Save build', 'creative-skateboard-builder' ),
			'saveName'   => __( 'Name it (optional)', 'creative-skateboard-builder' ),
			// From 1.7.0 the shop's My account page, which comes back to the build (D-1702, D-1825).
			'signIn'     => SignInReturn::address( $url( $link->shared()->at( State::REVIEW ) ) ),
			'signInText' => __( 'Sign in to save this build', 'creative-skateboard-builder' ),
		);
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
	private static function banner( string $add, int $kit, string $total ): array {
		$plain = PlainText::of( ... );
		return array(
			'action' => $plain( $add ),
			'title'  => $plain( get_the_title( $kit ) ),
			'price'  => $plain( $total ),
		);
	}

	/**
	 * The review's heading, which the page's heading says too while the review is shown.
	 */
	public static function heading(): string {
		return __( 'Check your build', 'creative-skateboard-builder' );
	}
}

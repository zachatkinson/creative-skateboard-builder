<?php
/**
 * What the builder's template shows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BarView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BoardPicture;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\PartClasses;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\PresetsView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ShelfView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\StepView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\StepWords;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns a build's answer into the document the builder's one template is bound to (spec: The builder; Rules,
 * Markup): every sentence written out, every address made, and every yes or no the template shows or hides by.
 * The server renders the template from it, and the script, given the same document by the state route, renders the
 * same template again. So the template holds no rule, and the script holds no word and builds no address.
 *
 * It decides nothing of fit, price or which step a build is on. It reads the answer and words it.
 *
 * The document is the builder's own: the template and the script are its only readers, and its fields may change in
 * any release. What other code may rely on is the rest of the state route's answer.
 *
 * @since 0.6.0
 */
final class BuilderView {









	/**
	 * The step's form's ID, by which the phone bar's button sends it. A page holds one builder.
	 *
	 * @since 0.6.0
	 */
	public const string STEP_FORM = 'cbuild-step-form';

	/**
	 * The review's form's ID, as the step's.
	 *
	 * @since 0.6.0
	 */
	public const string REVIEW_FORM = 'cbuild-review-form';

	/**
	 * The guide's questions and the builds it recommends, as `PresetsView::guide()` gives them.
	 *
	 * @since 1.3.0
	 * @api The previous release's container builds this class during an update and keeps its public methods
	 *      (PreviousContainerTest, D-208); the builder itself calls PresetsView (D-1142).
	 *
	 * @param State                     $state       The build's state.
	 * @param array<string, mixed>      $answer      The state's answer, for the shop's currency.
	 * @param BuildLink                 $link        The address.
	 * @param string                    $base        The address of the page the builder is on, with no build in it.
	 * @param array<string, mixed>|null $recommended What `GuidedStart` recommends from the answers, or null.
	 * @return array<string, mixed>
	 */
	public static function guide( State $state, array $answer, BuildLink $link, string $base, ?array $recommended ): array {
		return PresetsView::guide( $state, $answer, $link, $base, $recommended );
	}

	/**
	 * Whether the builder is at its start, as `PresetsView::atStart()` says.
	 *
	 * @since 1.3.0
	 * @api The previous release's container keeps this public method (PreviousContainerTest, D-208; D-1142).
	 *
	 * @param State     $state The build's state.
	 * @param BuildLink $link  The address.
	 */
	public static function atStart( State $state, BuildLink $link ): bool {
		return PresetsView::atStart( $state, $link );
	}

	/**
	 * The document.
	 *
	 * @since 0.6.0
	 *
	 * @param State                $state   The build's state, on the step shown: one of `$steps`, or the review.
	 * @param array<string, mixed> $answer  The state's answer.
	 * @param BuildLink            $link    The address of what is shown.
	 * @param string               $base    The address of the page the builder is on, with no build in it.
	 * @param list<string>         $steps   The slots that are steps, in step order.
	 * @param BuildProblem|null    $stopped What kept the shopper from the step asked for, if anything did.
	 * @param string               $moved   What the build moved to on its own, said first, such as "Hard Hat is now 8.5″." (#81).
	 * @return array<string, mixed>
	 */
	public function of( State $state, array $answer, BuildLink $link, string $base, array $steps, ?BuildProblem $stopped, string $moved = '' ): array {
		$slots = $state->kit->slots;
		$url   = static fn ( BuildLink $to ): string => $to->address( $base, $slots );
		// The picks as the address has them, and as the total counts them: a slot that starts on a part counts it.
		$counted = array();
		$lines   = array();
		foreach ( Cast::items( Cast::map( $answer['total'] ?? null )['lines'] ?? null ) as $line ) {
			$line                     = Cast::map( $line );
			$slot                     = Cast::str( $line['slot'] ?? null );
			$counted[ $slot ]         = Cast::int( $line['part'] ?? null );
			$lines[ $slot ]           = $line;
			$lines[ $slot ]['amount'] = Cast::str( Cast::map( $line['total'] ?? null )['text'] ?? null );
		}
		$about = array();
		foreach ( Cast::items( $answer['steps'] ?? null ) as $step ) {
			$step                                      = Cast::map( $step );
			$about[ Cast::str( $step['slot'] ?? '' ) ] = $step;
		}
		$label   = static fn( string $slot ): string => Cast::str( $about[ $slot ]['label'] ?? $slot );
		$review  = State::REVIEW === $state->step;
		$changes = Cast::map( $answer['changes'] ?? null );
		$panel   = array() !== $changes;
		$all     = array_merge( $steps, array( State::REVIEW ) );
		$at      = array_flip( $all )[ $state->step ];
		$name    = $review ? __( 'Review', 'creative-skateboard-builder' ) : $label( $state->step );
		/* translators: 1: the step's number. 2: how many steps there are. 3: the step's name, such as Trucks. */
		$heading = sprintf( __( 'Step %1$s of %2$s: %3$s', 'creative-skateboard-builder' ), number_format_i18n( $at + 1 ), number_format_i18n( count( $all ) ), $name );
		// The heading shows the step's question and is read with its count; the title keeps the count and the name (D-269).
		/* translators: 1: the step's number. 2: how many steps there are. Read before the step's question. */
		$count = sprintf( __( 'Step %1$s of %2$s:', 'creative-skateboard-builder' ), number_format_i18n( $at + 1 ), number_format_i18n( count( $all ) ) );

		// What keeps the build from where the shopper asked to go, or from the cart.
		$errors = array();
		// A part a ready build holds that the kit no longer offers is named by the answer as its tile named it; an ID a
		// link brought that no preset holds is named by nothing (#85, #104).
		$refused = array();
		foreach ( Cast::items( $answer['refused'] ?? null ) as $problem ) {
			$problem   = Cast::map( $problem );
			$slot      = Cast::str( $problem['slot'] ?? null );
			$refused[] = $slot;
			$errors[]  = array(
				'text' => Cast::str( $problem['message'] ?? null ),
				'url'  => $url( $link ),
			);
		}
		// The slot a refused part left empty is said once, by that part's line, not again as "nothing is chosen yet".
		if ( null !== $stopped && ! ( Problem::SlotEmpty === $stopped->code && in_array( $stopped->slot, $refused, true ) ) ) {
			array_unshift(
				$errors,
				array(
					'text' => Words::problem( $stopped->code, $label( $stopped->slot ) ),
					'url'  => $url( $link->at( $stopped->slot ) ),
				)
			);
		}
		if ( $review ) {
			foreach ( Cast::items( $answer['problems'] ?? null ) as $problem ) {
				$problem  = Cast::map( $problem );
				$slot     = Cast::str( $problem['slot'] ?? null );
				$code     = Problem::tryFrom( Cast::str( $problem['code'] ?? null ) );
				$errors[] = array(
					// A part the build holds is named: one a preset or a link brought may be one the shopper never saw.
					'text' => null === $code ? Cast::str( $problem['message'] ?? null ) : Words::named( $code, $label( $slot ), Cast::str( $lines[ $slot ]['name'] ?? null ) ),
					'url'  => $url( $link->at( in_array( $slot, $steps, true ) ? $slot : $state->step ) ),
				);
			}
		}

		$progress = array();
		// The step after the current one is a link too once the current one has a pick: one tap away (spec: The step
		// rail).
		$picked = isset( $counted[ $state->step ] );
		foreach ( $all as $number => $key ) {
			$done       = $number < $at;
			$linked     = $done || ( $picked && $number === $at + 1 );
			$named      = State::REVIEW === $key ? __( 'Review', 'creative-skateboard-builder' ) : $label( $key );
			$progress[] = array(
				'key'     => $key,
				'label'   => $named,
				'state'   => PresetsView::place( $number, $at, $named, $done ? Cast::str( $lines[ $key ]['name'] ?? null ) : '' ),
				'done'    => $done,
				'linked'  => $linked,
				'current' => $number === $at,
				'url'     => $linked ? $url( $link->at( $key ) ) : '',
				'aria'    => $number === $at ? 'step' : false,
			);
		}

		$total   = Cast::map( $answer['total'] ?? null );
		$sum     = Cast::str( Cast::map( $total['total'] ?? null )['text'] ?? null );
		$picture = Cast::map( $answer['picture'] ?? null );
		// A deck with no layer image is shown by its photo in the board's place, at the board's size, with every other
		// part's labelled photo below it, as the review shows them; the other parts' layers wait for a deck to sit on (#82).
		$first = Cast::map( Cast::items( $picture['items'] ?? null )[0] ?? null );
		$hero  = SlotKey::DECK === Cast::str( $first['slot'] ?? null ) && true !== ( $first['drawn'] ?? null ) && array() !== Cast::map( $first['image'] ?? null );
		if ( $hero ) {
			$picture['layers'] = array();
			$picture['top']    = array();
			$picture['items']  = array_map( static fn( mixed $item ): array => array( 'drawn' => false ) + Cast::map( $item ), Cast::items( $picture['items'] ?? null ) );
			// At the board's size, uncropped: the card's thumbnail may be a square crop of a long deck.
			$large = Cast::map( $first['large'] ?? null );
			if ( array() !== $large ) {
				$picture['items'][0]['image'] = $large;
			}
		}
		$status = $panel
			/* translators: %s: a number of parts. */
			? sprintf( _n( '%s part no longer fits.', '%s parts no longer fit.', count( Cast::items( $changes['changes'] ?? null ) ), 'creative-skateboard-builder' ), number_format_i18n( count( Cast::items( $changes['changes'] ?? null ) ) ) )
			: self::said( Cast::str( $picture['description'] ?? null ), $sum, isset( $total['estimate'] ) ? Cast::str( Cast::map( $total['estimate'] )['text'] ?? null ) : null );
		if ( '' !== $moved ) {
			/* translators: 1: what the build moved to, such as "Hard Hat is now 8.5″.". 2: what the status says after it. */
			$status = sprintf( __( '%1$s %2$s', 'creative-skateboard-builder' ), $moved, $status );
		}

		// After a swap, focus goes to its notice, which says what it swapped: the status says the build and its total
		// alone, so a screen reader does not hear the swap twice (D-432).
		$swaps = self::swaps( $state, $answer, $link, $url, $label );

		$board              = BoardPicture::board( $picture, $state->id, null );
		$top                = BoardPicture::top( $picture, $state->id );
		[ $action, $carry ] = FormFields::form( $base );
		$step               = $review ? ShelfView::none( $state->id ) : StepView::step( $state, $answer, $link, $url, $steps, $counted, $lines, $about, $swaps['slots'] );
		$summary            = $this->summary( $state, $answer, $link, $url, $lines, $label );
		$shown              = $this->review( $state, $answer, $link, $url, $steps, $counted, $lines, $label, $summary, $review ? $swaps['slots'] : array() );
		return array(
			'kit'       => $state->id,
			'url'       => $url( $link ),
			'clean'     => $base,
			'action'    => $action,
			'carry'     => $carry,
			'heading'   => $review ? __( 'Check your build', 'creative-skateboard-builder' ) : StepWords::asked( $state, $name ),
			'count'     => $count,
			/* translators: %s: the page's heading, such as "Step 2 of 7: Trucks". */
			'title'     => array() === $errors ? $heading : sprintf( __( 'Error: %s', 'creative-skateboard-builder' ), $heading ),
			'isStep'    => ! $panel && ! $review,
			'isChanges' => $panel,
			'isReview'  => ! $panel && $review,
			// The kit's layout on a desktop (D-255): the stage on the left or the right, the board 60 % or 50 % wide.
			'layout'    => array(
				'stageRight' => 'right' === $state->kit->layout->stageSide,
				'balanced'   => 'balanced' === $state->kit->layout->boardSize,
				// Motion on subtle fades the board's parts for every shopper, as reduced motion does (1.1.0, D-256).
				'subtle'     => 'subtle' === $state->kit->layout->motion,
			),
			'status'    => $status,
			'errors'    => array(
				'shown'   => array() !== $errors,
				'heading' => __( 'Fix these before going on', 'creative-skateboard-builder' ),
				'items'   => $errors,
			),
			'progress'  => $progress,
			'presets'   => PresetsView::presets( $answer, $link, $state, $label ),
			// The guided start's questions, before the first step (#134); Builder adds its builds once it is asked.
			'guide'     => PresetsView::guide( $state, $answer, $link, $base, null ),
			'step'      => $step,
			'changes'   => $this->changes( $state, $changes, $link, $lines, $label ),
			'summary'   => $summary,
			// Smart swaps (#135, D-397): the same board for less at the review's top, and after a swap what it changed
			// with its Undo. Each slot's are on its review row and on its picked card.
			'board'     => $swaps['board'],
			'swapped'   => $panel ? array( 'shown' => false ) + $swaps['swapped'] : $swaps['swapped'],
			// The total in minor units and how the shop writes it, for the counting total's frames between one total and the
			// next; the last frame is the server's string (1.1.0, D-257).
			'money'     => array(
				'amount'   => Cast::int( Cast::map( Cast::map( $answer['total'] ?? null )['total'] ?? null )['amount'] ?? null ),
				'currency' => Cast::map( $answer['currency'] ?? null ),
			),
			// The 3D view (1.4.0, #139): whether the kit offers it and its trick buttons, and its canvas's classes, with
			// what another plugin adds for the deck picked, so a flagged deck's graphic blurs there too.
			'three'     => self::three( $state, $counted ),
			'bar'       => BarView::bar( $summary, $step, $shown, $review, $panel, BarView::back( $review, $step, $steps, $link, $url, $label ) ),
			'picture'   => array(
				'heading'     => __( 'Your board', 'creative-skateboard-builder' ),
				'description' => Cast::str( $picture['description'] ?? null ),
				// With nothing picked, the stage says what to do where the board will be; the caption waits for a part.
				'captioned'   => array() !== Cast::items( $picture['items'] ?? null ),
				'empty'       => __( 'Pick a deck to start', 'creative-skateboard-builder' ),
				// The deck's photo in the board's place (#82).
				'hero'        => $hero,
				'board'       => $board,
				// The board's top (#46): each step opens on the side its part is seen on, the top for the hardware and
				// the grip and the underside for the rest and the review (F27, #127). The control by the board turns it,
				// with the script, until the shopper changes step. A deck with no layer image has no outline to draw the
				// top from.
				'top'         => $top,
				'turnable'    => $top['shown'],
				'turned'      => $top['shown'] && Layout::onTop( $state->step ),
				// The control by the board (F28, #128): a button a side, the side shown pressed.
				'sides'       => array(
					'under' => _x( 'Underside', 'the side of the board shown', 'creative-skateboard-builder' ),
					'top'   => _x( 'Top', 'the side of the board shown', 'creative-skateboard-builder' ),
				),
				'sided'       => $board['shown'],
				'seen'        => array(
					'under' => __( 'Seen from underneath.', 'creative-skateboard-builder' ),
					'top'   => __( 'Seen from the top.', 'creative-skateboard-builder' ),
				),
				// The same, as a line under the stage's heading.
				'side'        => array(
					'under' => __( 'Seen from underneath', 'creative-skateboard-builder' ),
					'top'   => __( 'Seen from the top', 'creative-skateboard-builder' ),
				),
				'items'       => array_map(
					static function ( mixed $item, int $at ) use ( $state ): array {
						$item  = Cast::map( $item );
						$drawn = Cast::bool( $item['drawn'] ?? null );
						return array(
							'key'      => Cast::str( $item['slot'] ?? null ),
							'classes'  => PartClasses::flagged( array( ThemeClasses::CLASS_PICTURE_ITEM ), $state->id, Cast::str( $item['slot'] ?? null ), Cast::int( $item['part'] ?? null ) ),
							'label'    => Cast::str( $item['label'] ?? null ),
							'name'     => Cast::str( $item['name'] ?? null ),
							// A part the board draws has no labelled photo beside it (spec: The picture).
							'drawn'    => $drawn,
							// The first, the deck, is the page's largest paint (spec: The picture); the rest wait. A
							// drawn deck's photo is hidden, and a hidden eager image is still fetched, so it waits too.
							'loading'  => 0 === $at && ! $drawn ? 'eager' : 'lazy',
							'priority' => 0 === $at && ! $drawn ? 'high' : 'auto',
						) + BoardPicture::image( $item['image'] ?? null );
					},
					Cast::items( $picture['items'] ?? null ),
					array_keys( Cast::items( $picture['items'] ?? null ) )
				),
			),
			'review'    => $shown,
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
	private static function three( State $state, array $counted ): array {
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
		$plain = static fn( string $text ): string => html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return array(
			'action' => $plain( $add ),
			'title'  => $plain( get_the_title( $kit ) ),
			'price'  => $plain( $total ),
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
	private static function thumbnails( array $picture ): array {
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
	 * The change panel (spec: A change that breaks later picks): what is kept, what no longer fits and the closest
	 * part that does, with where "Use these" and "Undo" go.
	 *
	 * @param State                               $state   The build's state.
	 * @param array<string, mixed>                $changes The answer's change list, or none.
	 * @param BuildLink                           $link    The address of what is shown.
	 * @param array<string, array<string, mixed>> $lines   The total's lines, by slot.
	 * @param callable(string): string            $label   A slot's label.
	 * @return array<string, mixed>
	 */
	private function changes( State $state, array $changes, BuildLink $link, array $lines, callable $label ): array {
		$kept  = array();
		$items = array();
		foreach ( Cast::strings( $changes['kept'] ?? null ) as $slot ) {
			/* translators: 1: a slot's label, such as Bearings. 2: a part's name. */
			$kept[] = array( 'text' => sprintf( __( '%1$s: %2$s', 'creative-skateboard-builder' ), $label( $slot ), Cast::str( $lines[ $slot ]['name'] ?? null ) ) );
		}
		foreach ( Cast::items( $changes['changes'] ?? null ) as $change ) {
			$change  = Cast::map( $change );
			$closest = Cast::map( $change['closest'] ?? null );
			$reasons = array();
			foreach ( Cast::items( $change['messages'] ?? null ) as $message ) {
				$reasons[] = array( 'text' => Cast::str( Cast::map( $message )['text'] ?? null ) );
			}
			$items[] = array(
				'key'     => Cast::str( $change['slot'] ?? null ),
				/* translators: 1: a slot's label, such as Trucks. 2: a part's name. */
				'text'    => sprintf( __( '%1$s: %2$s no longer fits.', 'creative-skateboard-builder' ), Cast::str( $change['label'] ?? null ), Cast::str( $change['name'] ?? null ) ),
				'reasons' => $reasons,
				'closest' => array() === $closest
					? __( 'Nothing the shop has fits here, so this slot would be left for you to choose again.', 'creative-skateboard-builder' )
					/* translators: %s: a part's name. */
					: sprintf( __( 'Closest fit: %s', 'creative-skateboard-builder' ), Cast::str( Cast::map( $closest['card'] ?? null )['name'] ?? null ) ),
			);
		}
		// Use these: the proposed build, on the step asked for. Undo: the picks as they were, on the step that changed.
		$proposed = array();
		foreach ( Cast::items( $changes['proposed'] ?? null ) as $pick ) {
			$pick = Cast::map( $pick );
			$proposed[ Cast::str( $pick['slot'] ?? '' ) ] = Cast::int( $pick['part'] ?? null );
		}
		$was     = $link->was ?? array();
		$changed = $state->step;
		foreach ( $state->kit->slots->keys() as $key ) {
			if ( ( $link->picks[ $key ] ?? null ) !== ( $was[ $key ] ?? null ) ) {
				$changed = $key;
				break;
			}
		}
		$use  = new BuildLink( $proposed, null, $link->step, $link->assembly, $link->preset, replace: $link->replace, none: $link->none );
		$undo = new BuildLink( $was, null, $changed, $link->assembly, $link->preset, replace: $link->replace, none: $link->none );
		$none = array() === $changes;
		return array(
			'heading'    => __( 'This change affects parts you chose', 'creative-skateboard-builder' ),
			'keptHead'   => __( 'Kept', 'creative-skateboard-builder' ),
			'hasKept'    => array() !== $kept,
			'kept'       => $kept,
			'goneHead'   => __( 'No longer fits', 'creative-skateboard-builder' ),
			'hasItems'   => true,
			'items'      => $items,
			// A saved build reopened says its new prices and totals here (D-254); a change made now has none.
			'pricesHead' => __( 'New prices', 'creative-skateboard-builder' ),
			'hasPrices'  => false,
			'prices'     => array(),
			'hasTotals'  => false,
			'totals'     => '',
			// Buttons in GET forms, not links (spec: Without JavaScript; SEO and sharing): a crawler never enters a state.
			'use'        => array(
				'fields' => $none ? array() : FormFields::flat( $use->query( $state->kit->slots ) ),
				'text'   => __( 'Use these', 'creative-skateboard-builder' ),
			),
			'undo'       => array(
				'fields' => $none ? array() : FormFields::flat( $undo->query( $state->kit->slots ) ),
				'text'   => __( 'Undo', 'creative-skateboard-builder' ),
			),
		);
	}

	/**
	 * What changed in a saved build since it was saved, in D-254's words: each changed pick with why and its closest
	 * fit, each new price then and now, and the totals. "Your build has changed" says them, and My builds' compare
	 * says them in each build's column (#136).
	 *
	 * @since 1.3.0
	 *
	 * @param array{changes: list<array{slot: string, label: string, was: int, name: string, reason: string, closest: array{id: int, name: string}|null}>, prices: list<array{slot: string, label: string, part: int, name: string, then: string, now: string}>, then: string|null, now: string} $reopened What changed, as the answer says it.
	 * @return array{changes: list<array{slot: string, text: string, closest: string}>, prices: list<array{slot: string, text: string}>, totals: string}
	 */
	public static function changedWords( array $reopened ): array {
		$changes = array();
		foreach ( $reopened['changes'] as $change ) {
			$named     = '' === $change['name'] ? __( 'a part', 'creative-skateboard-builder' ) : $change['name'];
			$changes[] = array(
				'slot'    => $change['slot'],
				'text'    => match ( $change['reason'] ) {
					/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
					'gone'     => sprintf( __( '%1$s: %2$s is no longer in the shop.', 'creative-skateboard-builder' ), $change['label'], $named ),
					/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
					'sold_out' => sprintf( __( '%1$s: %2$s is sold out.', 'creative-skateboard-builder' ), $change['label'], $named ),
					/* translators: 1: a slot's label, such as Trucks. 2: a part's name. */
					default    => sprintf( __( '%1$s: %2$s no longer fits.', 'creative-skateboard-builder' ), $change['label'], $named ),
				},
				'closest' => null === $change['closest']
					? __( 'Nothing the shop has fits here, so this slot would be left for you to choose again.', 'creative-skateboard-builder' )
					/* translators: %s: a part's name. */
					: sprintf( __( 'Closest fit: %s', 'creative-skateboard-builder' ), $change['closest']['name'] ),
			);
		}
		$prices = array();
		foreach ( $reopened['prices'] as $price ) {
			$prices[] = array(
				'slot' => $price['slot'],
				/* translators: 1: a part's name, such as Independent 149 trucks. 2: its price when the build was saved. 3: its price now. */
				'text' => sprintf( __( '%1$s: %2$s when you saved, %3$s now', 'creative-skateboard-builder' ), $price['name'], $price['then'], $price['now'] ),
			);
		}
		return array(
			'changes' => $changes,
			'prices'  => $prices,
			'totals'  => null === $reopened['then']
				/* translators: %s: the build's total now. */
				? sprintf( __( 'Total now: %s', 'creative-skateboard-builder' ), $reopened['now'] )
				/* translators: 1: the build's total when it was saved. 2: its total now. */
				: sprintf( __( 'Total: %1$s when you saved, %2$s now', 'creative-skateboard-builder' ), $reopened['then'], $reopened['now'] ),
		);
	}

	/**
	 * The view of a saved build that changed since it was saved, as "Your build has changed" before the review (spec: A
	 * saved build that has changed, D-254): the change panel, each changed part named with why and its closest fit,
	 * each new price then and now, the totals, then Use these, which takes the closest parts to the review, and Choose
	 * myself, which opens the first changed step.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed>                                                                                                                                                                                                                                                                                                         $view     The view of the build with the closest parts in place, at the review.
	 * @param array{changes: list<array{slot: string, label: string, was: int, name: string, reason: string, closest: array{id: int, name: string}|null}>, prices: list<array{slot: string, label: string, part: int, name: string, then: string, now: string}>, then: string|null, now: string, picks: array<string, int>, first: string} $reopened What changed, as the answer says it.
	 * @param State                                                                                                                                                                                                                                                                                                                        $state    The build's state.
	 * @param bool|null                                                                                                                                                                                                                                                                                                                    $assembly Assembly, as saved.
	 * @return array<string, mixed>
	 */
	public function reopened( array $view, array $reopened, State $state, ?bool $assembly ): array {
		$words = self::changedWords( $reopened );
		$items = array();
		foreach ( $words['changes'] as $change ) {
			$items[] = array(
				'key'     => $change['slot'],
				'text'    => $change['text'],
				'reasons' => array(),
				'closest' => $change['closest'],
			);
		}
		$prices            = array_map( static fn( array $price ): array => array( 'text' => $price['text'] ), $words['prices'] );
		$totals            = $words['totals'];
		$slots             = $state->kit->slots;
		$kept              = array_diff_key( $reopened['picks'], array_flip( array_column( $reopened['changes'], 'slot' ) ) );
		$use               = new BuildLink( $reopened['picks'], null, State::REVIEW, $assembly );
		$self              = new BuildLink( $kept, null, $reopened['first'], $assembly );
		$heading           = __( 'Your build has changed', 'creative-skateboard-builder' );
		$view['changes']   = array(
			'heading'    => $heading,
			'keptHead'   => '',
			'hasKept'    => false,
			'kept'       => array(),
			'goneHead'   => __( 'Changed since you saved it', 'creative-skateboard-builder' ),
			'hasItems'   => array() !== $items,
			'items'      => $items,
			'pricesHead' => __( 'New prices', 'creative-skateboard-builder' ),
			'hasPrices'  => array() !== $prices,
			'prices'     => $prices,
			'hasTotals'  => true,
			'totals'     => $totals,
			'use'        => array(
				'fields' => FormFields::flat( $use->query( $slots ) ),
				'text'   => __( 'Use these', 'creative-skateboard-builder' ),
			),
			'undo'       => array(
				'fields' => FormFields::flat( $self->query( $slots ) ),
				'text'   => __( 'Choose myself', 'creative-skateboard-builder' ),
			),
		);
		$view['isStep']    = false;
		$view['isReview']  = false;
		$view['isChanges'] = true;
		$view['status']    = $heading;
		return $view;
	}

	/**
	 * What the status region says after a pick: the build, its total, and the estimate while there is one (D-213).
	 *
	 * @param string      $description The build in a sentence.
	 * @param string      $total       The total, as the shop writes money.
	 * @param string|null $estimate    The estimate, or null.
	 */
	private static function said( string $description, string $total, ?string $estimate ): string {
		if ( null === $estimate ) {
			/* translators: 1: the build in a sentence. 2: the build's total, such as $184.00. */
			return sprintf( __( '%1$s Total: %2$s.', 'creative-skateboard-builder' ), $description, $total );
		}
		/* translators: 1: the build in a sentence. 2: the build's total, such as $70.00. 3: the estimate for a complete board, such as $184.00. */
		return sprintf( __( '%1$s Total: %2$s. A complete board from about %3$s.', 'creative-skateboard-builder' ), $description, $total, $estimate );
	}

	/**
	 * Smart swaps (#135, D-397). Each is a link, so it works without the script: the build with the swap's parts in
	 * place, at the same step, carrying the picks before it, which its Undo puts back. The same board for less is one
	 * button at the review's top; each slot's are on its review row and its picked card. After a swap, a notice says
	 * what it swapped, with an Undo link to the picks before, until the next move.
	 *
	 * @param State                       $state  The build's state.
	 * @param array<string, mixed>        $answer The state's answer.
	 * @param BuildLink                   $link   The address of what is shown.
	 * @param callable(BuildLink): string $url    Makes an address.
	 * @param callable(string): string    $label  A slot's label.
	 * @return array{board: array{shown: bool, id: string, url: string, text: string}, slots: array<string, list<array{id: string, url: string, text: string}>>, swapped: array{shown: bool, text: string, undo: array{url: string, text: string}}}
	 */
	private static function swaps( State $state, array $answer, BuildLink $link, callable $url, callable $label ): array {
		$here  = $link->at( $state->step );
		$board = array(
			'shown' => false,
			'id'    => 'cbuild-swap-board',
			'url'   => '',
			'text'  => '',
		);
		$slots = array();
		foreach ( Cast::items( $answer['swaps'] ?? null ) as $swap ) {
			$swap   = Cast::map( $swap );
			$kind   = Cast::str( $swap['kind'] ?? null );
			$change = Cast::map( $swap['change'] ?? null );
			$to     = $here;
			$slot   = '';
			$name   = '';
			foreach ( Cast::items( $swap['parts'] ?? null ) as $part ) {
				$part = Cast::map( $part );
				$slot = Cast::str( $part['slot'] ?? null );
				$name = Cast::str( $part['name'] ?? null );
				$to   = $to->pick( $slot, Cast::int( $part['part'] ?? null ) );
			}
			$control = array(
				'id'   => 'board' === $kind ? $board['id'] : 'cbuild-swap-' . $slot . '-' . $kind,
				'url'  => $url( $to->undoing( $link->picks ) ),
				'text' => Words::swap( $kind, $name, Cast::int( $change['amount'] ?? null ), Cast::str( $change['text'] ?? null ) ),
			);
			if ( 'board' === $kind ) {
				$board = array( 'shown' => true ) + $control;
			} else {
				$slots[ $slot ][] = $control;
			}
		}
		// What the swap before changed: each slot of the kit whose pick the Undo would put back.
		$back    = $here;
		$changed = array();
		foreach ( $state->kit->slots->keys() as $slot ) {
			$was = $link->undo[ $slot ] ?? null;
			if ( null !== $was && ( $link->picks[ $slot ] ?? null ) !== $was ) {
				$changed[] = $label( $slot );
				$back      = $back->pick( $slot, $was );
			}
		}
		return array(
			'board'   => $board,
			'slots'   => $slots,
			'swapped' => array(
				'shown' => array() !== $changed,
				'text'  => array() === $changed ? '' : Words::swapped( $changed ),
				'undo'  => array(
					'url'  => array() === $changed ? '' : $url( $back ),
					'text' => __( 'Undo swap', 'creative-skateboard-builder' ),
				),
			),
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
	private function summary( State $state, array $answer, BuildLink $link, callable $url, array $lines, callable $label ): array {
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
	private function review( State $state, array $answer, BuildLink $link, callable $url, array $steps, array $counted, array $lines, callable $label, array $summary, array $swaps = array() ): array {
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
}

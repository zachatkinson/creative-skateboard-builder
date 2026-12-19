<?php
/**
 * The builder's view: the answers, steps and fakes its tests build the view from, and the helpers that read it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChangesView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GuideView;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;

/**
 * The builder's view: the answers, steps and fakes its tests build the view from, and the helpers that read it.
 */
trait BuilderViewFixture {

	private const int KIT = 77;

	private const string BASE = 'https://shop.test/kit/';

	private InMemoryKits $kits;

	protected function setUp(): void {
		$slots            = KitDocuments::slots();
		$slots['slots'][] = array(
			'key'      => 'stickers',
			'label'    => 'Stickers',
			'required' => false,
			'units'    => 1,
		);
		$this->kits = new InMemoryKits();
		$this->kits->add( self::KIT, KitDocuments::kit( $slots ), Shop::parts() + array( 'stickers' => array() ) );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_filters'], $GLOBALS['cbuild_test_titles'] );
	}

	/**
	 * The answer's steps, each with its label, and the trucks named as the shop names them.
	 *
	 * @param array<string, array<string, mixed>> $more What a step's entry holds besides, by slot.
	 * @return list<array<string, mixed>>
	 */
	private static function steps( array $more = array() ): array {
		$steps = array();
		foreach ( array( 'deck' => 'Deck', 'trucks' => 'Truck set', 'wheels' => 'Wheels', 'risers' => 'Risers', 'bearings' => 'Bearings', 'hardware' => 'Hardware', 'grip' => 'Grip', 'stickers' => 'Stickers' ) as $slot => $label ) {
			$steps[] = array(
				'slot'  => $slot,
				'label' => $label,
			) + ( $more[ $slot ] ?? array() );
		}
		return $steps;
	}

	/**
	 * The view of an answer on a step.
	 *
	 * @param array<string, mixed> $answer The answer, without its steps.
	 * @param string               $step   The step shown.
	 * @param BuildLink|null       $link   The address, or the step's own.
	 * @return array<string, mixed>
	 */
	private function view( array $answer, string $step, ?BuildLink $link = null ): array {
		$link ??= new BuildLink( array(), null, $step );
		$state  = ( Answers::buildState( $this->kits ) )->of( self::KIT, $link->picks, null, $step );
		self::assertNotNull( $state );
		return ( new BuilderView() )->of( $state->at( $step ), $answer + array( 'steps' => self::steps() ), $link, self::BASE, $state->kit->slots->keys(), null );
	}

	/**
	 * The view's step.
	 *
	 * @param array<string, mixed> $answer The answer.
	 * @param string               $step   The step shown.
	 * @param BuildLink|null       $link   The address.
	 * @return array<string, mixed>
	 */
	private function step( array $answer, string $step, ?BuildLink $link = null ): array {
		$view = $this->view( $answer, $step, $link )['step'];
		self::assertIsArray( $view );
		return $view;
	}

	// Spec: The layout, Footer. The footer's Back is the step's own, none on the first step, and the last step at the
	// review; the change panel has none.
	/**
	 * The change panel's answer: the wheels, Retna, to change, nothing kept and nothing proposed.
	 *
	 * @return array<string, mixed>
	 */
	private static function retnaChanged(): array {
		return array(
			'kept'     => array(),
			'changes'  => array(
				array(
					'slot'     => 'wheels',
					'label'    => 'Wheels',
					'name'     => 'Retna',
					'messages' => array(),
					'closest'  => array(),
				),
			),
			'proposed' => array(),
		);
	}

	/**
	 * Each step's words for what is missing.
	 *
	 * @return iterable<string, array{string, string}>
	 */
	public static function missing(): iterable {
		yield 'deck' => array( SlotKey::DECK, 'Choose your deck first.' );
		yield 'trucks' => array( SlotKey::TRUCKS, 'Choose your trucks first.' );
		yield 'wheels' => array( SlotKey::WHEELS, 'Choose your wheels first.' );
		yield 'bearings' => array( SlotKey::BEARINGS, 'Choose your bearings first.' );
		yield 'risers' => array( SlotKey::RISERS, 'Choose your risers first.' );
		yield 'hardware' => array( SlotKey::HARDWARE, 'Choose your hardware first.' );
		yield 'grip' => array( SlotKey::GRIP, 'Choose your grip tape first.' );
		yield 'a slot the plugin does not name' => array( 'stickers', 'Stickers: make a choice first.' );
	}

	/**
	 * @return iterable<string, array{int, bool, bool}>
	 */
	public static function offered(): iterable {
		yield 'twelve looks have their cards alone' => array( 12, false, false );
		yield 'thirteen get Sort and the chips' => array( 13, true, false );
		yield 'forty have no search' => array( 40, true, false );
		yield 'forty-one get one' => array( 41, true, true );
	}

	/**
	 * @return iterable<string, array{string, string, string, string}>
	 */
	public static function slots(): iterable {
		yield 'deck' => array( 'deck', 'Choose your deck', 'Search deck', 'No decks match zzz.' );
		yield 'trucks' => array( 'trucks', 'Choose your trucks', 'Search truck set', 'No trucks match zzz.' );
		yield 'wheels' => array( 'wheels', 'Choose your wheels', 'Search wheels', 'No wheels match zzz.' );
		yield 'risers' => array( 'risers', 'Choose your risers', 'Search risers', 'No risers match zzz.' );
		yield 'bearings' => array( 'bearings', 'Choose your bearings', 'Search bearings', 'No bearings match zzz.' );
		yield 'hardware' => array( 'hardware', 'Choose your hardware', 'Search hardware', 'No hardware matches zzz.' );
		yield 'grip' => array( 'grip', 'Choose your grip tape', 'Search grip', 'No grip tape matches zzz.' );
		yield 'a slot of another kind' => array( 'stickers', 'Stickers', 'Search stickers', 'No parts match zzz.' );
	}

	/**
	 * An option as the answer has it.
	 *
	 * @param int                         $id       The part's ID.
	 * @param string                      $fit      `fits`, `warn` or `block`.
	 * @param list<array<string, string>> $messages What the rules said.
	 * @return array<string, mixed>
	 */
	private static function option( int $id, string $fit, array $messages = array() ): array {
		return array(
			'id'        => $id,
			'card'      => array( 'name' => 'Part ' . $id ),
			'fit'       => $fit,
			'available' => true,
			'messages'  => $messages,
		);
	}

	/**
	 * The wheels step's cards, by ID, checked against the trucks.
	 *
	 * @param list<array<string, mixed>> $options The options.
	 * @return array<int, array<string, mixed>>
	 */
	private function cards( array $options ): array {
		$answer = array(
			'options' => $options,
			'steps'   => self::steps( array( 'wheels' => array( 'against' => array( 'trucks' ) ) ) ),
		);
		return array_column( $this->step( $answer, SlotKey::WHEELS )['options'], null, 'id' );
	}

	/**
	 * A saved build's changes as the answer says them.
	 *
	 * @param list<array<string, mixed>> $changes What changed.
	 * @return array<string, mixed>
	 */
	private function reopened( array $changes ): array {
		$state = ( Answers::buildState( $this->kits ) )->of( self::KIT, array(), null, State::REVIEW );
		self::assertNotNull( $state );
		$view = array(
			'isStep'    => true,
			'isReview'  => true,
			'isChanges' => false,
		);
		return ChangesView::reopened(
			$view,
			array(
				'changes' => $changes,
				'prices'  => array(),
				'then'    => null,
				'now'     => '$100.00',
				'picks'   => array( SlotKey::DECK => 101 ),
				'first'   => SlotKey::WHEELS,
			),
			$state,
			null
		);
	}

	/**
	 * The guided start's view (#134) at the kit's start, or at the step and picks the link has.
	 *
	 * @param BuildLink                 $link        The address.
	 * @param array<string, mixed>|null $recommended What the guided start recommends, or null where not asked.
	 * @param array<string, mixed>|null $settings    The kit's settings document, or null for none.
	 * @return array<string, mixed>
	 */
	private function guide( BuildLink $link, ?array $recommended = null, ?array $settings = null ): array {
		if ( null !== $settings ) {
			$slots            = KitDocuments::slots();
			$slots['slots'][] = array(
				'key'      => 'stickers',
				'label'    => 'Stickers',
				'required' => false,
				'units'    => 1,
			);
			$kit              = Kit::fromDocuments( $slots, KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, array( 'schema_version' => 1 ) + $settings );
			$this->kits->add( self::KIT, $kit, Shop::parts() + array( 'stickers' => array() ) );
		}
		$state = ( Answers::buildState( $this->kits ) )->of( self::KIT, $link->picks, null, $link->step );
		self::assertNotNull( $state );
		return GuideView::guide( $state, array( 'currency' => array( 'symbol' => '$' ) ), $link, self::BASE, $recommended );
	}

	/**
	 * A choice of the guided start's questions.
	 *
	 * @return array{value: string, label: string, checked: bool}
	 */
	private static function choice( string $value, string $label, bool $checked ): array {
		return compact( 'value', 'label', 'checked' );
	}

	/**
	 * A view's fields, by key at every depth, a list counted as one: what a template binds.
	 *
	 * @param mixed $view The view, or a value of it.
	 * @return mixed
	 */
	private static function shape( mixed $view ): mixed {
		if ( ! is_array( $view ) ) {
			return 'leaf';
		}
		return array_is_list( $view ) ? array() : array_map( self::shape( ... ), $view );
	}
}

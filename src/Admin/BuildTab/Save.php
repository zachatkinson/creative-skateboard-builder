<?php
/**
 * The Build tab's save.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\PartlySaved;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Service\KitDraft;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\StoredKit;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The save path, apart from the drawing (D-895): `Service\KitEditor` makes what the tab sent the kit's documents and
 * says what is wrong, what passes goes onto the product WooCommerce is about to write, and a section that is refused is
 * kept as typed for the person who sent it, with a notice for each problem that leads to its field.
 *
 * @since 1.6.0
 */
final class Save {

	/**
	 * How long a refused section is kept as typed, in seconds: until the screen is next shown, and an hour at most.
	 */
	private const KEPT = 3600;

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param KitEditor         $editor Checks what is sent.
	 * @param BuilderPlace|null $place  Which pages hold a kit's builder; none in a copy an earlier release's container
	 *                                  built (D-208).
	 */
	public function __construct( private KitEditor $editor, private ?BuilderPlace $place ) {}

	/**
	 * Save what the tab sent into the kit WooCommerce is about to write.
	 *
	 * @since 1.6.0
	 *
	 * @param WC_Product   $product The kit.
	 * @param array<mixed> $sent    The tab's fields, each as plain text.
	 */
	public function save( WC_Product $product, array $sent ): void {
		if ( is_array( $sent['slots'] ?? null ) ) {
			// A row ticked to be removed is not sent on.
			$sent['slots'] = array_filter( $sent['slots'], static fn( mixed $row ): bool => ! is_array( $row ) || '' === ( $row['remove'] ?? '' ) );
		}
		if ( is_array( $sent['picture'] ?? null ) ) {
			$sent['picture']['layers'] = Picture::layers( $sent['picture']['layers'] ?? null );
		}

		$whole = '1' === ( $sent[ BuildTab::END ] ?? '' );
		unset( $sent[ BuildTab::END ] );

		$stored = StoredKit::named( $product );
		$draft  = $this->editor->draft( $sent, $stored, wc_get_price_decimal_separator(), $this->place?->pages( $product->get_id() ) );
		if ( ! $whole ) {
			self::cut( $product, $draft );
			return;
		}
		$keys = Options::kitDocumentNames();
		foreach ( $draft->documents as $name => $document ) {
			StoredKit::write( $product, $keys[ $name ], $document );
		}

		// The kit as the owner now sees it: what was saved, what was refused as typed, and what was left alone.
		$shown    = array_replace( $stored, $draft->documents, $draft->refused );
		$problems = self::refusals( $draft, $shown );
		if ( Guides::typedOver( $sent ) ) {
			Refusals::notice(
				Cards::IDS . '-' . Cards::GUIDE . '-plugins',
				__( 'Width guide: the rows you typed were not saved, since "Use the builder\'s rows" is ticked. Untick it and save again to keep them.', 'creative-skateboard-builder' )
			);
		}
		self::unoffered( $draft, $shown );
		self::unsized( $draft, $shown );

		$kept = self::transient( $product->get_id() );
		if ( array() === $draft->refused ) {
			delete_transient( $kept );
		} else {
			set_transient(
				$kept,
				array(
					'refused'  => $draft->refused,
					'problems' => $problems,
				),
				self::KEPT
			);
		}
	}

	/**
	 * The transient a kit's refused sections are kept in for the person who sent them.
	 *
	 * @since 1.6.0
	 *
	 * @param int $kit The kit's ID.
	 */
	public static function transient( int $kit ): string {
		return Options::TRANSIENT_PREFIX . 'kit_draft_' . $kit . '_' . get_current_user_id();
	}

	/**
	 * A post cut short on its way here: nothing is saved, and what did arrive is kept as typed.
	 *
	 * @param WC_Product $product The kit.
	 * @param KitDraft   $draft   What the editor made of what arrived.
	 */
	private static function cut( WC_Product $product, KitDraft $draft ): void {
		$text     = __( 'The Build tab was not saved, since only part of this product\'s form reached the server. PHP\'s max_input_vars setting caps how many fields one save may send. Ask the host to raise it, then save again.', 'creative-skateboard-builder' );
		$typed    = array_replace( $draft->documents, $draft->refused );
		$problems = array();
		foreach ( array_keys( $typed ) as $name ) {
			$problems[] = array(
				'document' => $name,
				'field'    => Refusals::section( $name ),
				'error'    => Cards::IDS . '-error-cut-' . $name,
				'text'     => $text,
			);
		}
		Refusals::notice( BuildTab::PANEL, $text );
		PartlySaved::mark();
		set_transient(
			self::transient( $product->get_id() ),
			array(
				'refused'  => $typed,
				'problems' => $problems,
			),
			self::KEPT
		);
	}

	/**
	 * A notice for each section refused and for each problem, and the problems as the tab will list them.
	 *
	 * @param KitDraft                         $draft What the editor made of the save.
	 * @param array<string, array<mixed>|null> $shown The kit's documents as the tab will show them.
	 * @return list<array{document: string, field: string, error: string, text: string, said: string}>
	 */
	private static function refusals( KitDraft $draft, array $shown ): array {
		foreach ( array_keys( $draft->refused ) as $name ) {
			if ( Codes::SETTINGS === $name && isset( $draft->documents[ $name ] ) ) {
				// The rest of the settings was saved: each field refused is named alone, and leads to itself (D-385).
				foreach ( Refusals::refusedFields( $draft->problems ) as $field => $path ) {
					Refusals::notice( Cards::id( Codes::SETTINGS, $path ), Refusals::refusedField( $field ) );
				}
				continue;
			}
			Refusals::notice( Refusals::first( $name, $draft->problems ), Refusals::refused( $name ) );
		}
		$problems = array();
		foreach ( $draft->problems as $at => $problem ) {
			$field      = Cards::id( $problem['document'], $problem['path'] );
			$text       = Refusals::problem( $problem, $shown );
			$problems[] = array(
				'document' => $problem['document'],
				'field'    => $field,
				'error'    => Cards::IDS . '-error-' . $at,
				'text'     => $text,
				'said'     => Refusals::said( $problem, $shown ),
			);
			Refusals::notice( $field, $text );
		}
		if ( array() !== $draft->refused || array() !== $draft->problems ) {
			PartlySaved::mark();
		}
		return $problems;
	}

	/**
	 * A notice for each preset kept with a part its slot no longer offers.
	 *
	 * @param KitDraft                         $draft What the editor made of the save.
	 * @param array<string, array<mixed>|null> $shown The kit's documents as the tab will show them.
	 */
	private static function unoffered( KitDraft $draft, array $shown ): void {
		foreach ( $draft->unoffered as $kept ) {
			$part = (int) ( $kept['values']['part'] ?? 0 );
			Refusals::notice(
				Cards::id( Codes::PRESETS, $kept['path'] ),
				sprintf(
					/* translators: 1: a preset's name. 2: a product's name. 3: a slot's label, such as Trucks. */
					__( '%1$s holds %2$s, which the %3$s slot doesn\'t offer now. The preset is kept, hidden from shoppers until the part is offered again, and the Catalogue check lists it.', 'creative-skateboard-builder' ),
					$kept['values']['preset'] ?? '',
					Cards::products( array( $part ) )[ $part ] ?? '',
					Cards::slotLabel( $shown, $kept['values']['slot'] ?? '' )
				)
			);
		}
	}

	/**
	 * A notice for each slot with parts that have no set size, which the builder does not offer.
	 *
	 * @param KitDraft                         $draft What the editor made of the save.
	 * @param array<string, array<mixed>|null> $shown The kit's documents as the tab will show them.
	 */
	private static function unsized( KitDraft $draft, array $shown ): void {
		foreach ( $draft->notes as $note ) {
			$row = array_search( $note['slot'], array_column( Cards::rows( $shown[ Codes::SLOTS ] ?? null, 'slots' ), 'key' ), true );
			Refusals::notice(
				Cards::IDS . '-slots' . ( false === $row ? '' : '-' . $row . '-units' ),
				sprintf(
					/* translators: 1: a number of parts. 2: a slot's label, such as Wheels. */
					_n(
						'%1$d part the %2$s slot takes has no set size, so the builder cannot tell how many a build needs and does not offer it. Fill in Number in a set on its Part specs.',
						'%1$d parts the %2$s slot takes have no set size, so the builder cannot tell how many a build needs and does not offer them. Fill in Number in a set on their Part specs.',
						$note['count'],
						'creative-skateboard-builder'
					),
					$note['count'],
					Cards::slotLabel( $shown, $note['slot'] )
				)
			);
		}
	}
}

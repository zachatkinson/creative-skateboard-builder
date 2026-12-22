<?php
/**
 * Codes as sentences.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Rules;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\SizeWords;
use CreativeBranding\SkateboardBuilder\Domain\Guide\WheelGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\DocumentError;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\LeadDays;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerError;
use CreativeBranding\SkateboardBuilder\Domain\Picture\PictureSettings;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Port\UploadRefused;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\LayerCheck;
use CreativeBranding\SkateboardBuilder\Service\PackOnSize;
use CreativeBranding\SkateboardBuilder\Service\PackWheels;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\PixelWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the services answer with codes, said in the reader's language. The screens and `wp cbuild` both read from
 * here, so a finding or a refused row is the same sentence wherever it is met. Its families of codes are entries of
 * one table, as `Labels`' are: one job, so it is not split (the 1.13.0 release audit's ADM-8, D-3899).
 *
 * @since 0.3.0
 */
final class Sentences {

	/**
	 * Why a file was not read, as a sentence.
	 *
	 * @since 0.3.0
	 *
	 * @param string $code The code.
	 */
	public static function fileRefused( string $code ): string {
		$problems = array(
			UploadRefused::MISSING   => __( 'Choose a CSV file first.', 'creative-skateboard-builder' ),
			UploadRefused::FAILED    => __( 'The file did not arrive whole. Choose it again.', 'creative-skateboard-builder' ),
			UploadRefused::NOT_CSV   => __( 'That is not a .csv file. Save the sheet as CSV and choose it again.', 'creative-skateboard-builder' ),
			/* translators: %s: the largest file the import takes, such as 2 MB. */
			SpecImport::FILE_BIG     => sprintf( __( 'The file is over %s. Split it into smaller files.', 'creative-skateboard-builder' ), Cast::str( size_format( SpecImport::MAX_BYTES ) ) ),
			SpecImport::FILE_NOT_UTF => __( 'The file is not saved as UTF-8. Save it as CSV UTF-8 and choose it again.', 'creative-skateboard-builder' ),
			SpecImport::FILE_EMPTY   => __( 'The file has no rows under its headings. Add a row for each part, and choose the file again.', 'creative-skateboard-builder' ),
			/* translators: %s: the most rows the import takes, such as 5,000. */
			SpecImport::ROWS_MANY    => sprintf( __( 'The file has more than %s rows. Split it into smaller files.', 'creative-skateboard-builder' ), PlainNumber::of( SpecImport::MAX_ROWS ) ),
			SpecImport::KEY_COLUMN   => __( 'The file has no column for what parts are matched by. Add an id or a sku column, or change the choice below.', 'creative-skateboard-builder' ),
			SpecImport::COLUMN_TWICE => __( 'A column is in the file twice. Keep one of each.', 'creative-skateboard-builder' ),
			SpecImport::NO_SPECS     => __( 'The file has no spec columns, so there is nothing to import. Add a column for each spec, and choose the file again.', 'creative-skateboard-builder' ),
			SpecImport::BUSY         => __( 'An import is running. Wait for it to finish.', 'creative-skateboard-builder' ),
		);
		return $problems[ $code ] ?? $code;
	}

	/**
	 * The two ends of a deck range a writer refused, each with its unit, as the shop's locale writes numbers.
	 *
	 * @since 0.3.0
	 *
	 * @param string $text The narrowest and the widest as the index writes them, with a tab between.
	 * @return array{0: string, 1: string}
	 */
	public static function ends( string $text ): array {
		$ends = explode( "\t", $text );
		return array( Labels::value( SpecKey::DeckMin, $ends[0] ), Labels::value( SpecKey::DeckMax, $ends[1] ?? '' ) );
	}

	/**
	 * What is wrong with a row, as a sentence.
	 *
	 * @since 0.3.0
	 *
	 * @param string $code The code.
	 * @param string $text What the cell held.
	 */
	public static function rowProblem( string $code, string $text ): string {
		return match ( $code ) {
			SpecImport::KEY_MISSING => __( 'The row does not say which part it is for. Fill in its id or sku.', 'creative-skateboard-builder' ),
			/* translators: %s: an ID or a SKU. */
			SpecImport::KEY_TWICE => sprintf( __( '"%s" is in the file more than once. Keep one row for it.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: an ID or a SKU. */
			SpecImport::PART_MISSING => sprintf( __( 'No product is "%s". Check the id or sku in the row.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: a SKU. */
			SpecImport::SKU_MISMATCH => sprintf( __( 'The product with this ID does not have the SKU "%s". Check the row is for this shop, or match parts by SKU.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: a chart's name. */
			SpecImport::TABLE_UNKNOWN => sprintf( __( 'There is no chart named "%s". Add it under Spec tables first.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: a chart's name. */
			SpecImport::TABLE_TWICE => sprintf( __( 'More than one chart is named "%s". Rename one under Spec tables.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: a size in a chart. */
			SpecWriter::SIZE_MISSING => sprintf( __( 'The chart has no size "%s". Add it under Spec tables, or use a size the chart has.', 'creative-skateboard-builder' ), $text ),
			SpecWriter::SIZE_LONG => SizeWords::tooLong(),
			/* translators: 1: a deck's width with its unit, such as 8.6 in. 2: another, such as 8.375 in. */
			SpecWriter::RANGE => sprintf( __( 'The narrowest deck, %1$s, is wider than the widest deck, %2$s. Check the two widths on this row.', 'creative-skateboard-builder' ), ...self::ends( $text ) ),
			SpecWriter::TABLE_MISSING => __( 'That chart is no longer there. Choose another.', 'creative-skateboard-builder' ),
			PackWheels::NOT_WHEEL, PackWheels::ITSELF, PackWheels::TOO_MANY => PackWords::problem( $code, $text ) ?? $code,
			/* translators: %s: the SKU of the product a size belongs to, or id: and its ID. */
			PackOnSize::CODE => sprintf( __( 'A pack is listed on its product\'s row, not on a size\'s. Put these wheels on the row of %s.', 'creative-skateboard-builder' ), $text ),
			default => self::layer( $code, $text ) ?? SpecProblem::sentence( $code, $text ),
		};
	}

	/**
	 * Why a layer image was not saved, as the Layer image field and an import's results both say it, or null for a
	 * code that is not a layer image's (D-287).
	 *
	 * @since 1.0.0
	 *
	 * @param string $code A `LayerError`'s value, or one of `LayerCheck`'s.
	 * @param string $text What its sentence needs, as `LayerCheck` gives it: the image's type and the pixels it needs,
	 *                     each after a tab, or what the cell named.
	 */
	public static function layer( string $code, string $text ): ?string {
		$parts = explode( "\t", $text );
		return match ( $code ) {
			/* translators: %s: what was typed in the Layer image field. */
			LayerCheck::NOT_IMAGE => sprintf( __( 'Layer image was not saved: "%s" is not the ID of an image in the Media Library. Use the ID or the file name of an image there.', 'creative-skateboard-builder' ), $parts[0] ),
			/* translators: %s: a file's name. */
			LayerCheck::NOT_FOUND => sprintf( __( 'Layer image was not saved: no image in the Media Library has the file name "%s". Upload the image first, or check its file name.', 'creative-skateboard-builder' ), $parts[0] ),
			LayerCheck::AMBIGUOUS => '' === IdList::of( $parts[1] ?? '' )
				? /* translators: %s: a file's name. */ sprintf( __( 'Layer image was not saved: more than one image in the Media Library has the file name "%s". Use the ID of the one you mean.', 'creative-skateboard-builder' ), $parts[0] )
				: /* translators: 1: a file's name. 2: the attachment IDs of the images with that name, such as 12, 40. */ sprintf( __( 'Layer image was not saved: more than one image in the Media Library has the file name "%1$s" (IDs %2$s). Use the ID of the one you mean.', 'creative-skateboard-builder' ), $parts[0], IdList::of( $parts[1] ?? '' ) ),
			/* translators: %s: a file's media type, such as image/jpeg. */
			LayerError::WrongType->value => sprintf( __( 'Layer image was not saved: it is %s, and a layer must be a PNG, WebP or AVIF with a transparent background. Export the cut-out as one of those.', 'creative-skateboard-builder' ), $parts[0] ),
			/* translators: %s: a file's media type, such as image/avif. */
			LayerError::Unreadable->value => sprintf( __( 'Layer image was not saved: it is %s, and this server\'s image library cannot read that type. Upload the cut-out as a PNG or WebP, or ask your host to turn on AVIF in GD or Imagick.', 'creative-skateboard-builder' ), $parts[0] ),
			LayerError::Opaque->value => __( 'Layer image was not saved: its corners are not transparent. Export the cut-out with a transparent background.', 'creative-skateboard-builder' ),
			/* translators: 1: a number of pixels, such as 1,200 pixels. 2: a number, such as 400, the same unit. */
			LayerError::TooSmall->value => sprintf( __( 'Layer image was not saved: it is too small for the size the picture draws this part. It needs at least %1$s across or %2$s along. Upload a larger cut-out.', 'creative-skateboard-builder' ), PixelWords::of( (int) ( $parts[1] ?? 0 ) ), PlainNumber::of( (int) ( $parts[2] ?? 0 ) ) ),
			default => null,
		};
	}

	/**
	 * What was wrong with a kit's setting, as a sentence that starts with the field's name.
	 *
	 * @since 0.4.0
	 * @since 1.7.0 A rule is named as the Rules card names it, from its key, never by its number (the 1.6.0 audit's S11-3, D-1166).
	 *
	 * @param string                $code   The problem's code: a `DocumentError`, or one of `KitEditor\Codes`'s.
	 * @param string                $field  The field's name, such as "The Trucks slot, Units per build".
	 * @param array<string, string> $values What the words need: `preset`, `slot`, `part`, `rule` (a rule's key, r1 to r6) and `message`, where the code has them.
	 */
	public static function kit( string $code, string $field, array $values = array() ): string {
		$preset = $values['preset'] ?? '';
		$slot   = $values['slot'] ?? '';
		$part   = $values['part'] ?? '';
		$rule   = '' === ( $values['rule'] ?? '' ) ? '' : Rules::name( $values['rule'] );
		return match ( $code ) {
			/* translators: %s: a field's name. */
			DocumentError::Missing->value => sprintf( __( '%s: fill this in.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a field's name. */
			DocumentError::BadMeasure->value => sprintf( __( '%s: type a number, such as 0.25.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a field's name. */
			DocumentError::OutOfRange->value => sprintf( __( '%s: the field does not take this. Shorten it, or choose one the field offers.', 'creative-skateboard-builder' ), $field ),
			/* translators: 1: a field's name. 2: the most units a slot takes. */
			Codes::UNITS_RANGE => sprintf( __( '%1$s: type a whole number from 1 to %2$s.', 'creative-skateboard-builder' ), $field, PlainNumber::of( Slot::MAX_UNITS ) ),
			/* translators: 1: a field's name. 2: the most slots a kit takes, 20. */
			Codes::SLOTS_COUNT => sprintf( _n( '%1$s: a kit takes 1 to %2$s slot.', '%1$s: a kit takes 1 to %2$s slots.', Slots::MAX, 'creative-skateboard-builder' ), $field, number_format_i18n( Slots::MAX ) ),
			/* translators: 1: a field's name. 2: the most presets a kit takes, 6. */
			Codes::PRESETS_COUNT => sprintf( _n( '%1$s: a kit takes %2$s preset at most. Remove one to add another.', '%1$s: a kit takes %2$s presets at most. Remove one to add another.', Kit::MAX_PRESETS, 'creative-skateboard-builder' ), $field, number_format_i18n( Kit::MAX_PRESETS ) ),
			/* translators: %s: a field's name. */
			DocumentError::Duplicate->value => sprintf( __( '%s: the kit already has a slot of this kind. A kit takes one of each.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a field's name. */
			DocumentError::DeckNotFirst->value => sprintf( __( '%s: the deck\'s slot must come first, since every other part is checked against the deck. Move it up.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a field's name. */
			DocumentError::RisersAfterHardware->value => sprintf( __( '%s: the risers\' slot must come before the hardware\'s, since the bolts\' length depends on the riser. Move it up.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a field's name. */
			DocumentError::OutOfOrder->value => sprintf( __( '%s: this must not be less than the figure before it.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a field's name. */
			DocumentError::UnknownSlot->value => sprintf( __( '%s: the kit has no such slot now. Clear the part, or keep the slot.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a field's name. */
			DocumentError::SlotNotFilled->value => sprintf( __( '%s: choose a part. A build must have one.', 'creative-skateboard-builder' ), $field ),
			Codes::LEAVE_PRESETS => __( 'The slots were not saved. A preset the kit already has names a slot these leave out, or leaves empty one a build must now have. Put that preset right, or remove it, in the same save.', 'creative-skateboard-builder' ),
			/* translators: 1: a field's name. 2: the wheelbases it takes, such as 10″ to 20″. */
			Codes::WHEELBASE_RANGE => sprintf( __( '%1$s: type a wheelbase from %2$s, or leave it empty.', 'creative-skateboard-builder' ), $field, LimitWords::range( PictureSettings::MIN_WHEELBASE, PictureSettings::MAX_WHEELBASE, Unit::Inch ) ),
			/* translators: %s: a field's name, Builder page. */
			Codes::BUILDER_PAGE => sprintf( __( '%s: choose one of the pages listed, or the kit\'s own page. A page is listed when it is published and holds this kit\'s Skateboard builder block.', 'creative-skateboard-builder' ), $field ),
			/* translators: 1: a field's name. 2: the deck widths it takes, such as 5″ to 12″. */
			Codes::GUIDE_WIDTH => sprintf( __( '%1$s: type a width from %2$s.', 'creative-skateboard-builder' ), $field, LimitWords::range( SizeGuide::NARROWEST, SizeGuide::WIDEST, Unit::Inch ) ),
			/* translators: 1: the field, such as "Wheel guide, Street, Smallest wheel". 2: the wheel sizes it takes, such as 40 mm to 90 mm. */
			Codes::WHEEL_SIZE => sprintf( __( '%1$s: type a size from %2$s.', 'creative-skateboard-builder' ), $field, LimitWords::range( WheelGuide::SMALLEST, WheelGuide::LARGEST, Unit::Millimetre ) ),
			/* translators: %s: a field's name, Assembly time in business days. */
			Codes::LEAD_DAYS_FORM => sprintf( __( '%s: type a number of business days, such as 2, or a range with the fewer first, such as 2-4.', 'creative-skateboard-builder' ), $field ),
			/* translators: 1: a field's name, Assembly time in business days. 2: the most business days it may be, 60. */
			Codes::LEAD_DAYS_RANGE => sprintf( __( '%1$s: type business days from 0 to %2$s, such as 2 or 2-4.', 'creative-skateboard-builder' ), $field, PlainNumber::of( LeadDays::MAX ) ),
			/* translators: %s: a field's name. */
			Codes::GUIDE_SHOE_TWICE => sprintf( __( '%s: the guide already has a row for this shoe size. Give each row its own.', 'creative-skateboard-builder' ), $field ),
			Codes::NO_SLOTS => __( 'Presets need the kit\'s slots. Put the slots right and save, then add the presets.', 'creative-skateboard-builder' ),
			// A sentence with a value left out names none, so it has no hole (the 1.11.0 release audit's ALL-K3-6).
			Codes::NOT_IN_SLOT => in_array( '', array( $part, $slot ), true )
				? sprintf( /* translators: %s: a field's name. */ __( '%s: the part chosen is not one its slot takes, or it cannot be bought now.', 'creative-skateboard-builder' ), $field )
				: sprintf( /* translators: 1: a field's name. 2: a product's name. 3: a slot's label. */ __( '%1$s: %2$s is not a part the %3$s slot takes, or it cannot be bought now.', 'creative-skateboard-builder' ), $field, $part, $slot ),
			Codes::BLOCKED => self::blocked( $field, $part, $rule, $preset, $values['message'] ?? '' ),
			/* translators: %s: a field's name. */
			DocumentError::WrongType->value => sprintf( __( '%s: this is not a value the field takes.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a section's name. */
			default => sprintf( __( '%s: what was sent could not be read. Load the page again and try once more.', 'creative-skateboard-builder' ), $field ),
		};
	}

	/**
	 * A preset's part that a rule refuses, or that lacks a spec a rule reads, as a sentence; with a value left out, one
	 * that names none.
	 *
	 * @param string $field   The field's name.
	 * @param string $part    The part's name, or ''.
	 * @param string $rule    The rule's name, or ''.
	 * @param string $preset  The preset's name, or ''.
	 * @param string $message The rule's message: `spec_missing` where the part lacks a spec the rule reads.
	 */
	private static function blocked( string $field, string $part, string $rule, string $preset, string $message ): string {
		if ( MessageCode::SpecMissing->value === $message ) {
			return in_array( '', array( $part, $rule ), true )
				? /* translators: %s: a field's name. */ sprintf( __( '%s: the part chosen lacks a spec that one of the kit\'s rules reads, so the builder does not offer it. Fill it in on its Part specs.', 'creative-skateboard-builder' ), $field )
				: /* translators: 1: a field's name. 2: a product's name. 3: a rule's name, such as Wheels clear the trucks. */ sprintf( __( '%1$s: %2$s lacks a spec that the rule "%3$s" reads, so the builder does not offer it. Fill it in on its Part specs.', 'creative-skateboard-builder' ), $field, $part, $rule );
		}
		return in_array( '', array( $part, $rule, $preset ), true )
			? /* translators: %s: a field's name. */ sprintf( __( '%s: the part chosen does not fit the preset\'s other parts. One of the kit\'s rules does not let them go together.', 'creative-skateboard-builder' ), $field )
			: /* translators: 1: a field's name. 2: a product's name. 3: a rule's name, such as Wheels clear the trucks. 4: a preset's name. */ sprintf( __( '%1$s: %2$s does not fit the other parts of "%4$s". The rule "%3$s" does not let them go together.', 'creative-skateboard-builder' ), $field, $part, $rule, $preset );
	}
}

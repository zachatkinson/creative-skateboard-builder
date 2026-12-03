<?php
/**
 * Codes as sentences.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Rules;
use CreativeBranding\SkateboardBuilder\Admin\Check\FindingSentence;
use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerError;
use CreativeBranding\SkateboardBuilder\Domain\Kit\DocumentError;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\LeadDays;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureError;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecError;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Port\UploadRefused;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\LayerCheck;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the services answer with codes, said in the reader's language. The screens and `wp cbuild` both read from
 * here, so a finding or a refused row is the same sentence wherever it is met.
 *
 * @since 0.3.0
 */
final class Sentences {

	/**
	 * A finding of the Catalogue check as a sentence.
	 *
	 * @since 0.3.0
	 * @api The previous release's container (PreviousContainerTest, D-208); `Check\FindingSentence::of()` is its home.
	 *
	 * @param CheckFinding $finding   The finding.
	 * @param string       $slotLabel The label of the slot it names, where known (1.5.0); its key is said otherwise.
	 */
	public static function finding( CheckFinding $finding, string $slotLabel = '' ): string {
		return FindingSentence::of( $finding, $slotLabel );
	}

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
			SpecImport::FILE_BIG     => __( 'The file is over 2 MB. Split it into smaller files.', 'creative-skateboard-builder' ),
			SpecImport::FILE_NOT_UTF => __( 'The file is not saved as UTF-8. Save it as CSV UTF-8 and choose it again.', 'creative-skateboard-builder' ),
			SpecImport::FILE_EMPTY   => __( 'The file has no rows under its headings.', 'creative-skateboard-builder' ),
			SpecImport::ROWS_MANY    => __( 'The file has more than 5,000 rows. Split it into smaller files.', 'creative-skateboard-builder' ),
			SpecImport::KEY_COLUMN   => __( 'The file has no column for what parts are matched by. Add an id or a sku column, or change the choice below.', 'creative-skateboard-builder' ),
			SpecImport::COLUMN_TWICE => __( 'A column is in the file twice. Keep one of each.', 'creative-skateboard-builder' ),
			SpecImport::NO_SPECS     => __( 'The file has no spec columns, so there is nothing to import.', 'creative-skateboard-builder' ),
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
			SpecImport::KEY_MISSING => __( 'The row does not say which part it is for.', 'creative-skateboard-builder' ),
			/* translators: %s: an ID or a SKU. */
			SpecImport::KEY_TWICE => sprintf( __( '"%s" is in the file more than once. Keep one row for it.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: an ID or a SKU. */
			SpecImport::PART_MISSING => sprintf( __( 'No product is "%s".', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: a SKU. */
			SpecImport::SKU_MISMATCH => sprintf( __( 'The product with this ID does not have the SKU "%s". Check the row is for this shop, or match parts by SKU.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: a chart's name. */
			SpecImport::TABLE_UNKNOWN => sprintf( __( 'There is no chart named "%s". Add it under Spec tables first.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: a chart's name. */
			SpecImport::TABLE_TWICE => sprintf( __( 'More than one chart is named "%s". Rename one under Spec tables.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: a size in a chart. */
			SpecWriter::SIZE_MISSING => sprintf( __( 'The chart has no size "%s".', 'creative-skateboard-builder' ), $text ),
			/* translators: %d: the most characters a size holds, 40. */
			SpecWriter::SIZE_LONG => sprintf( __( 'The size is too long. Use %d characters or fewer.', 'creative-skateboard-builder' ), TableRow::MAX_SIZE ),
			/* translators: 1: a deck's width with its unit, such as 8.6 in. 2: another, such as 8.375 in. */
			SpecWriter::RANGE => sprintf( __( 'The narrowest deck, %1$s, is wider than the widest deck, %2$s.', 'creative-skateboard-builder' ), ...self::ends( $text ) ),
			SpecWriter::TABLE_MISSING => __( 'That chart is no longer there.', 'creative-skateboard-builder' ),
			default => self::layer( $code, $text ) ?? self::specProblem( $code, $text ),
		};
	}

	/**
	 * Why a spec's value was refused, as one sentence that names what was sent: the same on the import, in WP-CLI, on
	 * Part specs and on Spec tables, each of which puts its own field's name before it where it has one (the 1.6.0
	 * audit's S3-6, D-1167).
	 *
	 * @since 1.7.0
	 *
	 * @param string $code The domain's code: a `MeasureError` or a `SpecError`.
	 * @param string $text What was sent.
	 */
	public static function specProblem( string $code, string $text ): string {
		return match ( $code ) {
			/* translators: %s: what was sent for a spec. */
			MeasureError::Malformed->value => sprintf( __( '"%s" is not a measurement. Use a number, or a fraction such as 8 1/4.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: what was sent for a spec. */
			MeasureError::ZeroDenominator->value => sprintf( __( '"%s" has a fraction that divides by zero.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: what was sent for a spec. */
			MeasureError::Negative->value => sprintf( __( '"%s" is below zero.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: what was sent for a spec. */
			SpecError::NotPositive->value => sprintf( __( '"%s" must be more than 0.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: what was sent for a spec. */
			SpecError::TooMany->value => sprintf( __( '"%s" is too large a number.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: what was sent for a spec. */
			default => sprintf( __( '"%s" is not a value this field takes.', 'creative-skateboard-builder' ), $text ),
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
			LayerCheck::NOT_IMAGE => sprintf( __( 'Layer image was not saved: "%s" is not the ID of an image in the Media Library.', 'creative-skateboard-builder' ), $parts[0] ),
			/* translators: %s: a file's name. */
			LayerCheck::NOT_FOUND => sprintf( __( 'Layer image was not saved: no image in the Media Library has the file name "%s".', 'creative-skateboard-builder' ), $parts[0] ),
			/* translators: 1: a file's name. 2: the attachment IDs of the images with that name, such as 12, 40. */
			LayerCheck::AMBIGUOUS => sprintf( __( 'Layer image was not saved: more than one image in the Media Library has the file name "%1$s" (IDs %2$s). Use the ID of the one you mean.', 'creative-skateboard-builder' ), $parts[0], self::ids( $parts[1] ?? '' ) ),
			/* translators: %s: a file's media type, such as image/jpeg. */
			LayerError::WrongType->value => sprintf( __( 'Layer image was not saved: it is %s, and a layer must be a PNG, WebP or AVIF with a transparent background.', 'creative-skateboard-builder' ), $parts[0] ),
			/* translators: %s: a file's media type, such as image/avif. */
			LayerError::Unreadable->value => sprintf( __( 'Layer image was not saved: it is %s, and this server\'s image library cannot read that type. Upload the cut-out as a PNG or WebP, or ask your host to turn on AVIF in GD or Imagick.', 'creative-skateboard-builder' ), $parts[0] ),
			LayerError::Opaque->value => __( 'Layer image was not saved: its corners are not transparent. Export the cut-out with a transparent background.', 'creative-skateboard-builder' ),
			/* translators: 1: a number of pixels. 2: another. */
			LayerError::TooSmall->value => sprintf( __( 'Layer image was not saved: it is too small for the size the picture draws this part. It needs at least %1$s pixels across or %2$s along.', 'creative-skateboard-builder' ), number_format_i18n( (int) ( $parts[1] ?? 0 ) ), number_format_i18n( (int) ( $parts[2] ?? 0 ) ) ),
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
			Codes::UNITS_RANGE => sprintf( __( '%1$s: type a whole number from 1 to %2$d.', 'creative-skateboard-builder' ), $field, Slot::MAX_UNITS ),
			/* translators: 1: a field's name. 2: the most slots a kit takes. */
			Codes::SLOTS_COUNT => sprintf( __( '%1$s: a kit takes 1 to %2$d slots.', 'creative-skateboard-builder' ), $field, Slots::MAX ),
			/* translators: 1: a field's name. 2: the most presets a kit takes. */
			Codes::PRESETS_COUNT => sprintf( __( '%1$s: a kit takes %2$d presets at most. Remove one to add another.', 'creative-skateboard-builder' ), $field, Kit::MAX_PRESETS ),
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
			/* translators: %s: a field's name. */
			Codes::WHEELBASE_RANGE => sprintf( __( '%s: type a wheelbase from 10 to 20 in, or leave it empty.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a field's name, Builder page. */
			Codes::BUILDER_PAGE => sprintf( __( '%s: choose one of the pages listed, or the kit\'s own page. A page is listed when it is published and holds this kit\'s Builder block.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a field's name. */
			Codes::GUIDE_WIDTH => sprintf( __( '%s: type a width from 5 to 12 in.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: the field, such as "Wheel guide, Street, Smallest wheel". */
			Codes::WHEEL_SIZE => sprintf( __( '%s: type a size from 40 to 90 mm.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a field's name, Assembly time in business days. */
			Codes::LEAD_DAYS_FORM => sprintf( __( '%s: type a number of business days, such as 2, or a range with the fewer first, such as 2-4.', 'creative-skateboard-builder' ), $field ),
			/* translators: 1: a field's name, Assembly time in business days. 2: the most business days it may be, 60. */
			Codes::LEAD_DAYS_RANGE => sprintf( __( '%1$s: type business days from 0 to %2$d, such as 2 or 2-4.', 'creative-skateboard-builder' ), $field, LeadDays::MAX ),
			/* translators: %s: a field's name. */
			Codes::GUIDE_SHOE_TWICE => sprintf( __( '%s: the guide already has a row for this shoe size. Give each row its own.', 'creative-skateboard-builder' ), $field ),
			Codes::NO_SLOTS => __( 'Presets need the kit\'s slots. Put the slots right and save, then add the presets.', 'creative-skateboard-builder' ),
			/* translators: 1: a field's name. 2: a product's name. 3: a slot's label. */
			Codes::NOT_IN_SLOT => sprintf( __( '%1$s: %2$s is not a part the %3$s slot takes, or it cannot be bought now.', 'creative-skateboard-builder' ), $field, $part, $slot ),
			Codes::BLOCKED => MessageCode::SpecMissing->value === ( $values['message'] ?? '' )
				/* translators: 1: a field's name. 2: a product's name. 3: a rule's name, such as Wheels clear the trucks. */
				? sprintf( __( '%1$s: %2$s lacks a spec that the rule "%3$s" reads, so the builder does not offer it. Fill it in on its Part specs.', 'creative-skateboard-builder' ), $field, $part, $rule )
				/* translators: 1: a field's name. 2: a product's name. 3: a rule's name, such as Wheels clear the trucks. 4: a preset's name. */
				: sprintf( __( '%1$s: %2$s does not fit the other parts of "%4$s". The rule "%3$s" does not let them go together.', 'creative-skateboard-builder' ), $field, $part, $rule, $preset ),
			/* translators: %s: a field's name. */
			DocumentError::WrongType->value => sprintf( __( '%s: this is not a value the field takes.', 'creative-skateboard-builder' ), $field ),
			/* translators: %s: a section's name. */
			default => sprintf( __( '%s: what was sent could not be read. Load the page again and try once more.', 'creative-skateboard-builder' ), $field ),
		};
	}

	/**
	 * IDs the check joined with commas, as the locale writes a list: "11, 12 and 13".
	 *
	 * @since 1.7.0
	 *
	 * @param string $ids IDs joined with `, `.
	 */
	public static function ids( string $ids ): string {
		return '' === $ids ? '' : Words::joined( explode( ', ', $ids ) );
	}
}

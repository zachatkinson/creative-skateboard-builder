<?php
/**
 * A kit made from some of its documents, to hold others to.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit the editor makes to check the documents it has against each other: the slots, with the rules where they are
 * in question and the defaults, which always read, where they are not, the presets in question or none, and an
 * assembly that reads, since the rules do not read it. The preset check, the slots that leave the stored presets and
 * the notes each make one here (the 1.6.0 cohesion review's §1.4, D-1182).
 *
 * @since 1.7.0
 */
final class ScratchKit {

	/**
	 * An assembly document that reads.
	 */
	private const array ASSEMBLY = array(
		'schema_version' => 1,
		'default_on'     => false,
		'fee'            => '0',
	);

	/**
	 * The kit the documents make together.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, mixed>|null $slots   The slots document, or none.
	 * @param array<string, mixed>|null $presets The presets document; null for none.
	 * @param array<string, mixed>|null $rules   The rules document; null for the defaults.
	 * @throws InvalidDocument Where they do not read, with what is wrong and where.
	 */
	public static function of( ?array $slots, ?array $presets = null, ?array $rules = null ): Kit {
		return Kit::fromDocuments(
			$slots,
			$rules ?? RuleSettings::DEFAULTS,
			$presets ?? array(
				'schema_version' => 1,
				'presets'        => array(),
			),
			self::ASSEMBLY
		);
	}
}

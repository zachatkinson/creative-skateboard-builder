<?php
declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder;

final class Page {

	public const string SHOWN = 'shown';

	public static function fromTemplate(): string {
		return self::used();
	}

	public function onAVariable(): string {
		return 'a template calls it on a variable';
	}

	public function reachedByTheOldRelease(): string {
		return 'the previous release calls it';
	}

	/**
	 * @api Named by nothing.
	 */
	public function taggedAndUnnamed(): string {
		return 'the tag counts for nothing';
	}

	public function planted(): string {
		return 'nothing calls it';
	}

	public function seam(): string {
		return 'only the tests call it, and the seams list names it';
	}

	public static function used(): string {
		return 'a method of the plugin calls it';
	}
}

<?php

declare(strict_types=1);

final class PlainTextDiffExtension extends Minz_Extension {
	#[\Override]
	public function init(): void {
		if (Minz_HookType::tryFrom('plain_text_diff') === null) {
			return;
		}
		require_once(__DIR__ . '/TextDiff.php');
		$this->registerHook(Minz_HookType::PlainTextDiff, $this->diff(...));
	}

	/**
	 * @param list<string> $previousLines
	 * @param list<string> $lines
	 */
	public function diff(array $previousLines, array $lines): ?string {
		return TextDiff_Util::diffPlainText($previousLines, $lines);
	}
}

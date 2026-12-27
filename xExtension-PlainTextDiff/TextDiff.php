<?php

declare(strict_types=1);

final class TextDiff_Util {
	/**
	 * Compute a Git-diff-like text marking the changes between two lists of text lines, as HTML.
	 * Deletions are wrapped in a `<del>`, insertions in an `<ins>`, and unchanged context lines are prefixed with a space.
	 * When the same number of lines are deleted and inserted consecutively, only the changed core of each line is wrapped.
	 * Uses a longest-common-subsequence, with a whole-block replacement fallback when the changed part is too large.
	 * Algorithm inspired by https://github.com/sebastianbergmann/diff and HTML output from https://github.com/chrisboulton/php-diff,
	 * but simpler.
	 *
	 * @param list<string> $previousLines
	 * @param list<string> $lines
	 * @return string|null Null when the two lists contain exactly the same lines.
	 */
	public static function diffPlainText(array $previousLines, array $lines): ?string {
		if ($previousLines === $lines) {
			return null;
		}
		// Trimming the common prefix and suffix keeps the subsequence small in the typical case of a few changes
		$start = 0;
		$end1 = count($previousLines);
		$end2 = count($lines);
		while ($start < $end1 && $start < $end2 && $previousLines[$start] === $lines[$start]) {
			$start++;
		}
		while ($end1 > $start && $end2 > $start && $previousLines[$end1 - 1] === $lines[$end2 - 1]) {
			$end1--;
			$end2--;
		}
		// Only the changed part of each list from now on
		$old = array_slice($previousLines, $start, $end1 - $start);
		$new = array_slice($lines, $start, $end2 - $start);
		$n1 = count($old);
		$n2 = count($new);
		if ($n1 + $n2 === 0) {
			return '';
		}

		$ops = [];	// [[' ' | '-' | '+', line], …]
		$i = 0;	// Position in $old
		$j = 0;	// Position in $new
		if ($n1 * $n2 <= 100000) {	// Caps the memory of the table
			// $lcs[$i][$j]: length of the longest common subsequence of $old from $i and $new from $j
			$lcs = array_fill(0, $n1 + 1, array_fill(0, $n2 + 1, 0));
			for ($i = $n1 - 1; $i >= 0; $i--) {
				for ($j = $n2 - 1; $j >= 0; $j--) {
					$lcs[$i][$j] = $old[$i] === $new[$j] ? $lcs[$i + 1][$j + 1] + 1 : max($lcs[$i + 1][$j], $lcs[$i][$j + 1]);
				}
			}
			// Walk the table from the start, following the longest subsequence and deleting before inserting
			$i = 0;
			$j = 0;
			while ($i < $n1 && $j < $n2) {
				if ($old[$i] === $new[$j]) {
					$ops[] = [' ', $old[$i++]];
					$j++;
				} elseif ($lcs[$i + 1][$j] >= $lcs[$i][$j + 1]) {
					$ops[] = ['-', $old[$i++]];
				} else {
					$ops[] = ['+', $new[$j++]];
				}
			}
		}
		// Remaining lines, or all of them when too large for the table: whole-block replacement
		for (; $i < $n1; $i++) {
			$ops[] = ['-', $old[$i]];
		}
		for (; $j < $n2; $j++) {
			$ops[] = ['+', $new[$j]];
		}

		// Hunk header in unified-format diff, e.g. `@@ -3,1 +4,1 @@` for the fourth line changed after the third
		$diff = sprintf("@@ -%d,%d +%d,%d @@\n", $start + ($n1 > 0 ? 1 : 0), $n1, $start + ($n2 > 0 ? 1 : 0), $n2);
		$count = count($ops);
		for ($i = 0; $i < $count;) {
			if ($ops[$i][0] === ' ') {	// Unchanged context line
				$diff .= ' ' . htmlspecialchars($ops[$i++][1]) . "\n";
				continue;
			}
			// A run of deletions followed by a run of insertions (either may be empty)
			$deleted = [];
			$inserted = [];
			while ($i < $count && $ops[$i][0] === '-') {
				$deleted[] = $ops[$i++][1];
			}
			while ($i < $count && $ops[$i][0] === '+') {
				$inserted[] = $ops[$i++][1];
			}
			if (count($deleted) === count($inserted)) {
				// Replaced lines: only the changed core of each line is marked
				foreach ($deleted as $k => $line) {
					$diff .= self::markedPair($line, $inserted[$k]);
				}
			} else {
				$diff .= self::block('del', '➖', $deleted) . self::block('ins', '➕', $inserted);
			}
		}
		return $diff ?: null;
	}

	/**
	 * Render whole lines as one block wrapped in the given tag, each line prefixed with the given diff marker.
	 * @param list<string> $lines
	 */
	private static function block(string $tag, string $op, array $lines): string {
		if ($lines === []) {
			return '';
		}
		return '<' . $tag . '>' . htmlspecialchars($op . str_replace("\n", "\n" . $op, implode("\n", $lines))) . '</' . $tag . ">\n";
	}

	/**
	 * Render a pair of replaced lines, prefixing each with a diff marker and wrapping only the changed core
	 * of each line in `<del>`/`<ins>`, while the common start and end of the two lines stay outside the tags.
	 */
	private static function markedPair(string $previousLine, string $line): string {
		[$prefix, $suffix] = self::changeExtent($previousLine, $line);
		$diff = '';
		foreach ([['➖', 'del', $previousLine], ['➕', 'ins', $line]] as [$op, $tag, $text]) {
			$core = substr($text, $prefix, strlen($text) - $prefix - $suffix);
			$diff .= $op . htmlspecialchars(substr($text, 0, $prefix))
				. ($core === '' ? '' : '<' . $tag . '>' . htmlspecialchars($core) . '</' . $tag . '>')	// Nothing to mark for pure insertions/deletions
				. htmlspecialchars(substr($text, strlen($text) - $suffix)) . "\n";
		}
		return $diff;
	}

	/**
	 * Length of the common prefix and of the common suffix of two lines, in bytes and only whole UTF-8 characters.
	 * The two lengths never overlap, so that the middle part of both lines is what changed.
	 * Inspired by getChangeExtent() in https://github.com/chrisboulton/php-diff but without the \0 and \1 markers.
	 *
	 * @return array{0:int,1:int}
	 */
	private static function changeExtent(string $line1, string $line2): array {
		$length1 = strlen($line1);
		$length2 = strlen($line2);
		$minimal = min($length1, $length2);
		$prefix = 0;
		while ($prefix < $minimal && $line1[$prefix] === $line2[$prefix]) {
			$prefix++;
		}
		// Avoid cutting a multi-byte UTF-8 character in the middle; mb_strcut() cannot be used instead, as it cuts on characters, not bytes
		while ($prefix > 0 && $prefix < $minimal && (ord($line1[$prefix]) & 0xC0) === 0x80) {
			$prefix--;
		}
		$suffix = 0;
		// The suffix may not overlap the prefix
		while ($suffix < $minimal - $prefix && $line1[$length1 - $suffix - 1] === $line2[$length2 - $suffix - 1]) {
			$suffix++;
		}
		while ($suffix > 0 && $suffix < $minimal && (ord($line1[$length1 - $suffix]) & 0xC0) === 0x80) {
			$suffix--;
		}
		return [$prefix, $suffix];
	}
}

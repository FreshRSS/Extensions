<?php

declare(strict_types=1);

require_once(__DIR__ . '/../xExtension-PlainTextDiff/TextDiff.php');

final class PlainTextDiffTest {

	/** @return array<string,array{0:list<string>,1:list<string>,2:?string}> */
	public static function provideDiffPlainText(): array {
		$large = array_map('strval', range(1, 400));
		return [
			'unchanged' => [
				['a', 'b', 'c'], ['a', 'b', 'c'],
				null,
			],
			'added duplicate line' => [
				['Lorem ipsum dolor sit amet', 'Ut enim ad minim veniam', 'Ut enim ad minim veniam'],
				['Lorem ipsum dolor sit amet', 'Ut enim ad minim veniam', 'Ut enim ad minim veniam', 'Ut enim ad minim veniam'],
				"@@ -3,0 +4,1 @@\n<ins>➕Ut enim ad minim veniam</ins>\n",
			],
			'changed middle line' => [
				['Lorem ipsum dolor sit amet', 'Duis aute irure dolor', 'Excepteur sint occaecat'],
				['Lorem ipsum dolor sit amet', 'Duis aute irure dolor (alpha)', 'Excepteur sint occaecat'],
				"@@ -2,1 +2,1 @@\n➖Duis aute irure dolor\n➕Duis aute irure dolor<ins> (alpha)</ins>\n",
			],
			'deleted core of line' => [
				['hello world foo'],
				['hello foo'],
				"@@ -1,1 +1,1 @@\n➖hello <del>world </del>foo\n➕hello foo\n",
			],
			'multi-byte core of line' => [
				['Duis é aute'],
				['Duis è aute'],
				"@@ -1,1 +1,1 @@\n➖Duis <del>é</del> aute\n➕Duis <ins>è</ins> aute\n",
			],
			'replaced two lines with two lines' => [
				['one alpha', 'two beta'],
				['one alpha2', 'two beta2'],
				"@@ -1,2 +1,2 @@\n➖one alpha\n➕one alpha<ins>2</ins>\n➖two beta\n➕two beta<ins>2</ins>\n",
			],
			'deleted lines' => [
				['a', 'b', 'c'], ['a'],
				"@@ -2,2 +1,0 @@\n<del>➖b\n➖c</del>\n",
			],
			'deletion at one hunk position and replacement at another' => [
				['AA', 'BB', 'CC', 'DD', 'EE', 'FF', 'GG'],
				['AA', 'BB', 'DD', 'XX', 'FF', 'GG', 'II'],
				"@@ -3,5 +3,5 @@\n<del>➖CC</del>\n DD\n➖<del>EE</del>\n➕<ins>XX</ins>\n FF\n GG\n<ins>➕II</ins>\n",
			],
			'reordered lines' => [
				['a', 'b', 'c'], ['b', 'a', 'c'],
				"@@ -1,2 +1,2 @@\n<del>➖a</del>\n b\n<ins>➕a</ins>\n",
			],
			'large reordering beyond the table cap' => [
				$large, [...array_reverse($large), 'end'],
				"@@ -1,400 +1,401 @@\n<del>➖" . implode("\n➖", $large) . "</del>\n<ins>➕" . implode("\n➕", array_reverse($large)) . "\n➕end</ins>\n",
			],
			'invalid UTF-8' => [
				['ok'], ["bad \xC3("],
				"@@ -1,1 +1,1 @@\n➖<del>ok</del>\n➕<ins>bad \u{FFFD}(</ins>\n",
			],
		];
	}

	/**
	 * @param list<string> $previousLines
	 * @param list<string> $lines
	 */
	public function testDiffPlainText(array $previousLines, array $lines, ?string $expected): void {
		self::assertSame($expected, TextDiff_Util::diffPlainText($previousLines, $lines));
	}

	public function testEmptyLists(): void {
		// Two empty lists means no lines to compare
		self::assertSame(null, TextDiff_Util::diffPlainText([], []));
	}

	private static function assertSame(mixed $expected, mixed $actual): void {
		if ($expected !== $actual) {
			throw new RuntimeException('assertSame failed. Expected: ' . var_export($expected, true) . ', actual: ' . var_export($actual, true));
		}
	}

	public function run(): void {
		foreach (self::provideDiffPlainText() as $name => $args) {
			$this->testDiffPlainText(...$args);
			echo "  ✓ {$name}\n";
		}
		$this->testEmptyLists();
		echo 'PlainTextDiffTest: all assertions passed' . "\n";
	}
}

(new PlainTextDiffTest())->run();

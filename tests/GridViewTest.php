<?php

declare(strict_types=1);

class GridViewTestMinzExtension {
	public function init(): void {
	}

	public function handleConfigureAction(): void {
	}
}

/** The parts of `FreshRSS_Entry` used by the thumbnail marker */
final class GridViewTestEntry {
	/** @var array<string,mixed> */
	private array $attributes = [];

	public function __construct(private string $content) {
	}

	/** @return array<mixed>|null */
	public function attributeArray(string $key): ?array {
		$value = $this->attributes[$key] ?? null;
		return is_array($value) ? $value : null;
	}

	public function _attribute(string $key, mixed $value): void {
		$this->attributes[$key] = $value;
	}

	/** @return array<mixed>|null */
	public function thumbnail(bool $searchEnclosures = true): ?array {
		return $this->attributeArray('thumbnail');
	}

	public function content(bool $withEnclosures = true): string {
		return $this->content;
	}

	public function _content(string $content): void {
		$this->content = $content;
	}
}

class_alias(GridViewTestMinzExtension::class, 'Minz_Extension');
class_alias(GridViewTestEntry::class, 'FreshRSS_Entry');

require_once __DIR__ . '/../xExtension-GridView/extension.php';

final class GridViewTest {
	private int $assertions = 0;

	public function run(): void {
		set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
			throw new ErrorException($message, 0, $severity, $file, $line);
		});

		try {
			$this->testEncodeUrl();
			$this->testThumbnailMarker();
		} finally {
			restore_error_handler();
		}

		fwrite(STDOUT, "GridView regression tests passed ({$this->assertions} assertions).\n");
	}

	private function testEncodeUrl(): void {
		$this->assertSame(
			'https://images.example/a.jpg?w=1&amp;h=2',
			GridViewExtension::encodeUrl('https://images.example/a.jpg?w=1&h=2'),
			'Ampersands must be encoded',
		);
		$this->assertSame(
			'https://images.example/&quot; data-x=&quot;&lt;b&gt;',
			GridViewExtension::encodeUrl('https://images.example/" data-x="<b>'),
			'Quotes and angle brackets must be encoded',
		);
		$encoded = 'https://images.example/a.jpg?w=1&amp;h=2';
		$this->assertSame($encoded, GridViewExtension::encodeUrl($encoded), 'An already encoded URL must not change');
	}

	private function testThumbnailMarker(): void {
		$extension = new GridViewExtension([
			'name' => 'Grid View',
			'entrypoint' => 'GridView',
			'path' => dirname(__DIR__) . '/xExtension-GridView',
		]);

		// As saved by GridView 1.1.2 and older: not HTML-encoded
		$entry = new GridViewTestEntry('<p>Text</p>');
		$entry->_attribute('thumbnail', ['url' => 'https://images.example/" data-x="<b>']);
		/** @phpstan-ignore argument.type */
		$extension->injectThumbnailMarker($entry);
		$this->assertSame(
			['url' => 'https://images.example/&quot; data-x=&quot;&lt;b&gt;'],
			$entry->attributeArray('thumbnail'),
			'A thumbnail URL saved without encoding must be encoded before FreshRSS outputs it',
		);
		$this->assertNotContains('data-x="', $entry->content(), 'The marker must not get new attributes');
		$this->assertContains('<p>Text</p>', $entry->content(), 'The content must be kept after the marker');

		// As saved by FreshRSS: already HTML-encoded
		$entry = new GridViewTestEntry('');
		$entry->_attribute('thumbnail', ['url' => 'https://images.example/a.jpg?w=1&amp;h=2']);
		/** @phpstan-ignore argument.type */
		$extension->injectThumbnailMarker($entry);
		$this->assertSame(
			['url' => 'https://images.example/a.jpg?w=1&amp;h=2'],
			$entry->attributeArray('thumbnail'),
			'An encoded thumbnail URL must not change',
		);
		$this->assertContains('data-thumbnail="https://images.example/a.jpg?w=1&amp;h=2"', $entry->content(), 'The marker must not encode the URL twice');
	}

	private function assertSame(mixed $expected, mixed $actual, string $message): void {
		++$this->assertions;
		if ($expected !== $actual) {
			throw new RuntimeException($message . sprintf("\nExpected: %s\nActual: %s", var_export($expected, true), var_export($actual, true)));
		}
	}

	private function assertContains(string $needle, string $haystack, string $message): void {
		++$this->assertions;
		if (!str_contains($haystack, $needle)) {
			throw new RuntimeException($message . sprintf("\nMissing: %s\nActual: %s", var_export($needle, true), var_export($haystack, true)));
		}
	}

	private function assertNotContains(string $needle, string $haystack, string $message): void {
		++$this->assertions;
		if (str_contains($haystack, $needle)) {
			throw new RuntimeException($message . sprintf("\nUnexpected: %s\nActual: %s", var_export($needle, true), var_export($haystack, true)));
		}
	}
}

(new GridViewTest())->run();

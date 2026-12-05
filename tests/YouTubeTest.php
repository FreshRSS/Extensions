<?php

declare(strict_types=1);

class YouTubeTestMinzExtension {
	public function init(): void {
	}

	public function handleConfigureAction(): void {
	}
}

class_alias(YouTubeTestMinzExtension::class, 'Minz_Extension');

require_once __DIR__ . '/../xExtension-YouTube/extension.php';

final class YouTubeTest {
	private const FEED_URL = 'https://www.youtube.com/feeds/videos.xml?';
	private const PLAYLIST_ID = 'PLbpi6ZahtOH6Blw3RGYpWkSByi_T7Rygb';

	private int $assertions = 0;

	public function run(): void {
		set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
			throw new ErrorException($message, 0, $severity, $file, $line);
		});

		try {
			$this->testChannelAndUserUrls();
			$this->testPlaylistUrls();
			$this->testUnconvertedUrls();
		} finally {
			restore_error_handler();
		}

		fwrite(STDOUT, "YouTube regression tests passed ({$this->assertions} assertions).\n");
	}

	private function testChannelAndUserUrls(): void {
		$this->assertSame(
			self::FEED_URL . 'channel_id=UCBR8-60-B28hp2BmDPdntcQ',
			YouTubeExtension::convertYoutubeFeedUrl('https://www.youtube.com/channel/UCBR8-60-B28hp2BmDPdntcQ/videos'),
			'Channel URLs must be converted to the channel feed',
		);
		$this->assertSame(
			self::FEED_URL . 'user=AndrewTrials',
			YouTubeExtension::convertYoutubeFeedUrl('http://www.youtube.com/user/AndrewTrials'),
			'User URLs must be converted to the user feed',
		);
	}

	private function testPlaylistUrls(): void {
		$converted = [
			'https://www.youtube.com/playlist?list=' . self::PLAYLIST_ID => 'Playlist URLs must be converted to the playlist feed',
			'http://www.youtube.com/playlist?list=' . self::PLAYLIST_ID => 'HTTP playlist URLs must be converted',
			'https://youtube.com/playlist?list=' . self::PLAYLIST_ID => 'Playlist URLs without www must be converted',
			'https://m.youtube.com/playlist?list=' . self::PLAYLIST_ID => 'Mobile playlist URLs must be converted',
			'https://www.youtube.com/playlist?list=' . self::PLAYLIST_ID . '&si=a1B2c3' => 'Parameters after the playlist ID must be ignored',
			'https://m.youtube.com/playlist?app=desktop&list=' . self::PLAYLIST_ID => 'Parameters before the playlist ID must be ignored',
			'https://www.youtube.com/playlist?list=' . self::PLAYLIST_ID . '#top' => 'Fragments must be ignored',
			// FreshRSS passes the URLs HTML-encoded
			'https://www.youtube.com/playlist?list=' . self::PLAYLIST_ID . '&amp;si=a1B2c3' => 'Encoded parameters after the playlist ID must be ignored',
			'https://youtube.com/playlist?app=desktop&amp;list=' . self::PLAYLIST_ID => 'Encoded parameters before the playlist ID must be ignored',
		];
		foreach ($converted as $url => $message) {
			$this->assertSame(
				self::FEED_URL . 'playlist_id=' . self::PLAYLIST_ID,
				YouTubeExtension::convertYoutubeFeedUrl($url),
				$message,
			);
		}

		$this->assertSame(
			self::FEED_URL . 'playlist_id=UUBR8-60-B28hp2BmDPdntcQ',
			YouTubeExtension::convertYoutubeFeedUrl('https://www.youtube.com/playlist?list=UUBR8-60-B28hp2BmDPdntcQ'),
			'Uploads playlists must be converted',
		);
		$this->assertSame(
			self::FEED_URL . 'playlist_id=OLAK5uy_kV1pCTYpIW2W2Ky2mV3pPbXcQDtx2JFbk',
			YouTubeExtension::convertYoutubeFeedUrl('https://www.youtube.com/playlist?list=OLAK5uy_kV1pCTYpIW2W2Ky2mV3pPbXcQDtx2JFbk'),
			'Long playlist IDs, such as the ones of albums, must be converted entirely',
		);
	}

	private function testUnconvertedUrls(): void {
		$unchanged = [
			'https://www.youtube.com/feeds/videos.xml?playlist_id=' . self::PLAYLIST_ID => 'Feed URLs must be left unchanged',
			'https://www.youtube.com/@YouTube' => 'Handle URLs must be left to the feed discovery of FreshRSS',
			'https://www.youtube.com/watch?v=Vh4O04Bpovw&list=' . self::PLAYLIST_ID => 'Video URLs must be left unchanged',
			'https://www.youtube.com/playlist?list=' => 'Playlist URLs without ID must be left unchanged',
			'https://www.youtube.com/playlist?playlist=' . self::PLAYLIST_ID => 'Parameters merely ending with list must be ignored',
			'https://www.youtube.com/playlist?list=PL%3Cscript%3E' => 'Invalid playlist IDs must be left unchanged',
			'https://www.youtube.com.example/playlist?list=' . self::PLAYLIST_ID => 'Other domains must be left unchanged',
			'https://example.org/?url=https://www.youtube.com/playlist?list=' . self::PLAYLIST_ID => 'Playlist URLs within other URLs must be left unchanged',
		];
		foreach ($unchanged as $url => $message) {
			$this->assertSame($url, YouTubeExtension::convertYoutubeFeedUrl($url), $message);
		}
	}

	private function assertSame(mixed $expected, mixed $actual, string $message): void {
		++$this->assertions;
		if ($expected !== $actual) {
			throw new RuntimeException($message . sprintf("\nExpected: %s\nActual: %s", var_export($expected, true), var_export($actual, true)));
		}
	}
}

(new YouTubeTest())->run();

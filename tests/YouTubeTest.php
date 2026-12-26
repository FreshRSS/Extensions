<?php

declare(strict_types=1);

class YouTubeTestMinzExtension {
	public function init(): void {
	}

	public function handleConfigureAction(): void {
	}
}

/** Like FreshRSS_ViewMode (FreshRSS 1.27.0+) */
final class YouTubeTestViewMode {
	private string $action;

	public function __construct(string $id, private string $name, private string $controller = 'index', string $action = '') {
		$this->action = $action !== '' ? $action : $id;
	}

	public function name(): string {
		return $this->name;
	}

	public function controller(): string {
		return $this->controller;
	}

	public function action(): string {
		return $this->action;
	}
}

class_alias(YouTubeTestMinzExtension::class, 'Minz_Extension');
class_alias(YouTubeTestViewMode::class, 'FreshRSS_ViewMode');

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
			$this->testVideoLinks();
			$this->testEmbedUrls();
			$this->testPlayerSandbox();
			$this->testViewModes();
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

	private function testVideoLinks(): void {
		$links = [
			'https://www.youtube.com/watch?v=Vh4O04Bpovw' => true,
			'http://www.youtube.com/watch?v=Vh4O04Bpovw' => true,
			'https://peertube.example/videos/watch/9c9de5e8-0a1e-484a-b099-e80766180a6d' => true,
			'https://example.org/peertube/videos/watch/9c9de5e8-0a1e-484a-b099-e80766180a6d' => true,
			'https://www.youtube.com/playlist?list=' . self::PLAYLIST_ID => false,
			'https://www.youtube.com.example/watch?v=Vh4O04Bpovw' => false,
			'https://example.org/?url=https://www.youtube.com/watch?v=Vh4O04Bpovw' => false,
			// SimplePie prefixes the unsafe links, which must not match the PeerTube pattern
			'unsafe:javascript:alert(1)//x/videos/watch/9c9de5e8-0a1e-484a-b099-e80766180a6d' => false,
			'https://peertube.example/videos/watch/9c9de5e8-0a1e-484a-b099-e80766180a6d?start=1' => false,
		];
		foreach ($links as $link => $expected) {
			$this->assertSame($expected, YouTubeExtension::isVideoLink($link), 'Video link detection of ' . $link);
		}
	}

	private function testEmbedUrls(): void {
		$this->assertSame('https://www.youtube.com/embed/Vh4O04Bpovw',
			YouTubeExtension::getEmbedUrl('https://www.youtube.com/watch?v=Vh4O04Bpovw'), 'Watch URLs must give the player URL');
		$this->assertSame('https://www.youtube-nocookie.com/embed/Vh4O04Bpovw',
			YouTubeExtension::getEmbedUrl('http://www.youtube.com/watch?v=Vh4O04Bpovw', noCookie: true), 'The cookie-free domain must be used when enabled');
		// FreshRSS passes the URLs HTML-encoded
		$this->assertSame('https://www.youtube.com/embed/Vh4O04Bpovw',
			YouTubeExtension::getEmbedUrl('https://www.youtube.com/watch?v=Vh4O04Bpovw&amp;t=30s&amp;list=' . self::PLAYLIST_ID),
			'The other parameters of the watch URL must not end up in the path of the player');
		$this->assertSame('https://www.youtube.com/embed/x-IFZHHKrW8',
			YouTubeExtension::getEmbedUrl('https://www.youtube.com/watch?v=x-IFZHHKrW8?feature=share'), 'Converted Shorts URLs must keep only the video ID');
		$this->assertSame(null, YouTubeExtension::getEmbedUrl('https://www.youtube.com/watch?v='), 'Watch URLs without video ID must give no player');
	}

	private function testPlayerSandbox(): void {
		$youTube = 'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox';
		$this->assertSame($youTube, YouTubeExtension::getPlayerSandbox('www.youtube.com'), 'The tabs opened by the YouTube player must not be sandboxed');
		$this->assertSame($youTube, YouTubeExtension::getPlayerSandbox('www.youtube-nocookie.com'),
			'The tabs opened by the cookie-free player must not be sandboxed');
		$this->assertSame('allow-scripts allow-same-origin allow-popups', YouTubeExtension::getPlayerSandbox('framatube.org'),
			'The tabs opened by a PeerTube player, whose host comes from the feed, must stay sandboxed');
	}

	private function testViewModes(): void {
		// The default view modes of FreshRSS, and one added by an extension with its own controller
		$viewModes = [
			new FreshRSS_ViewMode('normal', 'Normal view'),
			new FreshRSS_ViewMode('reader', 'Reading view'),
			new FreshRSS_ViewMode('global', 'Global view'),
			new FreshRSS_ViewMode('cards', 'Cards', controller: 'cards', action: 'show'),
		];
		$this->assertSame(true, YouTubeExtension::isViewMode($viewModes, 'index', 'normal'), 'The normal view must be a view mode');
		$this->assertSame(true, YouTubeExtension::isViewMode($viewModes, 'cards', 'show'), 'A view mode added by an extension must be a view mode');
		$this->assertSame(false, YouTubeExtension::isViewMode($viewModes, 'index', 'rss'), 'The RSS output must not be a view mode');
		$this->assertSame(false, YouTubeExtension::isViewMode($viewModes, 'importExport', 'export'), 'The export must not be a view mode');
		$this->assertSame(false, YouTubeExtension::isViewMode($viewModes, 'cards', 'normal'), 'The controller and the action of a view mode must both match');
	}

	private function assertSame(mixed $expected, mixed $actual, string $message): void {
		++$this->assertions;
		if ($expected !== $actual) {
			throw new RuntimeException($message . sprintf("\nExpected: %s\nActual: %s", var_export($expected, true), var_export($actual, true)));
		}
	}
}

(new YouTubeTest())->run();

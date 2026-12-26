<?php

declare(strict_types=1);

/**
 * Class YouTubeExtension
 *
 * @author Kevin Papst, Inverle
 */
final class YouTubeExtension extends Minz_Extension
{
	/**
	 * Whether videos should be embedded in the article content
	 */
	private bool $embedVideos = true;
	/**
	 * Whether the video player should use responsive sizing
	 */
	private bool $autoSize = false;
	/**
	 * Video player width
	 */
	private int $width = 560;
	/**
	 * Video player height
	 */
	private int $height = 315;
	/**
	 * Whether we display the original feed content
	 */
	private bool $showContent = false;
	/**
	 * Whether channel icons should be automatically downloaded and set for feeds
	 */
	private bool $downloadIcons = false;
	/**
	 * Switch to enable the Youtube No-Cookie domain
	 */
	private bool $useNoCookie = false;
	/**
	 * Whether a preview of the video is displayed instead of the player, which is only loaded once the preview is clicked
	 */
	private bool $clickToPlay = false;
	/**
	 * Whether the articles ask to allow the YouTube player to see the address of FreshRSS, when it is not allowed
	 */
	private bool $referrerPrompt = true;

	/**
	 * The hosts of the YouTube players, which only play videos when they receive the origin of the page that embeds them
	 */
	private const REFERRER_REQUIRED_HOSTS = ['www.youtube.com', 'www.youtube-nocookie.com'];
	/**
	 * The restrictions FreshRSS puts on the <iframe> of the content, except that the links of the player (title, “Watch on YouTube”…)
	 * open a new tab. The players need their scripts and their own storage; fullscreen comes from `allowfullscreen`.
	 * The new tab stays sandboxed (no forms, and it cannot navigate the tab of FreshRSS), since the host of a PeerTube player comes from the feed.
	 */
	private const PLAYER_SANDBOX = 'allow-scripts allow-same-origin allow-popups';
	/**
	 * The pages of YouTube send `Cross-Origin-Opener-Policy`, so they do not load at all in a sandboxed tab:
	 * the tabs opened by the YouTube players (fixed hosts, whose links do not keep a reference to FreshRSS) are not sandboxed.
	 */
	private const YOUTUBE_PLAYER_SANDBOX = self::PLAYER_SANDBOX . ' allow-popups-to-escape-sandbox';

	/**
	 * Initialize this extension
	 */
	#[\Override]
	public function init(): void {
		Minz_View::appendStyle($this->getFileUrl('style.css'));
		Minz_View::appendScript($this->getFileUrl('player.js'));
		// Before the hooks of the default priority, so that e.g. the Image Proxy extension also proxies the thumbnail of the preview,
		// whatever the order in which the extensions were enabled
		$this->registerHook('entry_before_display', $this->embedYouTubeVideo(...), -10);
		$this->registerHook('check_url_before_add', self::convertYoutubeFeedUrl(...));
		$this->registerHook('custom_favicon_hash', $this->iconHashParams(...));
		$this->registerHook('custom_favicon_btn_url', $this->iconBtnUrl(...));
		$this->registerHook('feed_before_insert', $this->feedBeforeInsert(...));
		if (Minz_Request::controllerName() === 'extension') {
			$this->registerHook('js_vars', self::jsVars(...));
			Minz_View::appendScript($this->getFileUrl('fetchIcons.js'));
		}
		$this->registerTranslates();
	}

	/**
	 * @param array<string,mixed> $vars
	 * @return array<string,mixed>
	 */
	public static function jsVars(array $vars): array {
		$vars['yt_i18n'] = [
			'fetching_icons' => _t('ext.yt_videos.fetching_icons'),
		];
		return $vars;
	}

	public function isYtFeed(string $website): bool {
		return str_starts_with($website, 'https://www.youtube.com/');
	}

	public function isShort(string $website): bool {
		return str_starts_with($website, 'https://www.youtube.com/shorts');
	}
	public function convertShortToWatch(string $shortUrl): string {
		$prefix = 'https://www.youtube.com/shorts/';

		if (str_starts_with($shortUrl, $prefix)) {
			$videoId = str_replace($prefix, '', $shortUrl);
			return 'https://www.youtube.com/watch?v=' . $videoId;
		}

		return $shortUrl;
	}

	public function iconBtnUrl(FreshRSS_Feed $feed): ?string {
		if (!$this->isYtFeed($feed->website()) || $feed->attributeString('customFaviconExt') === $this->getName()) {
			return null;
		}
		return _url('extension', 'configure', 'e', urlencode($this->getName()));
	}

	public function iconHashParams(FreshRSS_Feed $feed): ?string {
		if ($feed->customFaviconExt() !== $this->getName()) {
			return null;
		}
		return 'yt' . $feed->website() . $feed->proxyParam();
	}

	/**
	 * @throws Minz_PDOConnectionException
	 * @throws Minz_ConfigurationNamespaceException
	 */
	public function ajaxGetYtFeeds(): void {
		$feedDAO = FreshRSS_Factory::createFeedDao();
		$ids = $feedDAO->listFeedsIds();

		$feeds = [];

		foreach ($ids as $feedId) {
			$feed = $feedDAO->searchById($feedId);
			if ($feed === null) {
				continue;
			}
			if ($this->isYtFeed($feed->website())) {
				$feeds[] = [
					'id' => $feed->id(),
					'title' => $feed->name(true),
				];
			}
		}

		header('Content-Type: application/json; charset=UTF-8');
		exit(json_encode($feeds));
	}

	/**
	 * @throws Minz_PDOConnectionException
	 * @throws Minz_ConfigurationNamespaceException
	 * @throws Minz_PermissionDeniedException
	 * @throws FreshRSS_UnsupportedImageFormat_Exception
	 */
	public function ajaxFetchIcon(): void {
		$feedDAO = FreshRSS_Factory::createFeedDao();

		$feed = $feedDAO->searchById(Minz_Request::paramInt('id'));
		if ($feed === null) {
			Minz_Error::error(404);
			return;
		}
		$this->setIconForFeed($feed, setValues: true);

		exit('OK');
	}

	/**
	 * @throws Minz_PDOConnectionException
	 * @throws Minz_ConfigurationNamespaceException
	 * @throws Minz_PermissionDeniedException
	 */
	public function resetAllIcons(): void {
		$feedDAO = FreshRSS_Factory::createFeedDao();
		$ids = $feedDAO->listFeedsIds();

		foreach ($ids as $feedId) {
			$feed = $feedDAO->searchById($feedId);
			if ($feed === null) {
				continue;
			}
			if ($feed->customFaviconExt() === $this->getName()) {
				$v = [];
				try {
					$feed->resetCustomFavicon(values: $v);
				} catch (FreshRSS_Feed_Exception $_) {
					$this->warnLog('Failed to reset favicon for feed “' . $feed->name(true) . '”: feed error!');
				}
			}
		}
	}

	/**
	 * @throws Minz_PermissionDeniedException
	 */
	public function warnLog(string $s): void {
		Minz_Log::warning('[' . $this->getName() . '] ' . $s);
	}
	/**
	 * @throws Minz_PermissionDeniedException
	 */
	public function debugLog(string $s): void {
		Minz_Log::debug('[' . $this->getName() . '] ' . $s);
	}

	/**
	 * @throws FreshRSS_Context_Exception
	 * @throws Minz_PermissionDeniedException
	 * @throws FreshRSS_UnsupportedImageFormat_Exception
	 */
	public function feedBeforeInsert(FreshRSS_Feed $feed): FreshRSS_Feed {
		$this->loadConfigValues();

		if ($this->downloadIcons) {
			return $this->setIconForFeed($feed);
		}

		return $feed;
	}

	/**
	 * @throws Minz_PermissionDeniedException
	 * @throws FreshRSS_UnsupportedImageFormat_Exception
	 */
	public function setIconForFeed(FreshRSS_Feed $feed, bool $setValues = false): FreshRSS_Feed {
		if (!$this->isYtFeed($feed->website())) {
			return $feed;
		}

		// Return early if the icon had already been downloaded before
		$v = $setValues ? [] : null;
		$oldAttributes = $feed->attributes();
		try {
			$path = $feed->setCustomFavicon(extName: $this->getName(), disallowDelete: true, values: $v);
			if ($path === null) {
				$feed->_attributes($oldAttributes);
				return $feed;
			} elseif (file_exists($path)) {
				$this->debugLog('Icon had already been downloaded before for feed “' . $feed->name(true) . '”: returning early!');
				return $feed;
			}
		} catch (FreshRSS_Feed_Exception $_) {
			$this->warnLog('Failed to set custom favicon for feed “' . $feed->name(true) . '”: feed error!');
			$feed->_attributes($oldAttributes);
			return $feed;
		}

		$feed->_attributes($oldAttributes);
		$this->debugLog('downloading icon for feed “' . $feed->name(true) . '"');

		// Through FreshRSS, which refuses e.g. internal addresses (also after a redirect), with the cURL options of the feed that are allowed
		// (e.g. its proxy, cookies and headers), except a POST request, which is for the feed itself
		$attributes = $feed->attributes();
		if (is_array($attributes['curl_params'] ?? null)) {
			unset($attributes['curl_params'][CURLOPT_POST], $attributes['curl_params'][CURLOPT_POSTFIELDS]);
		}

		$url = htmlspecialchars_decode($feed->website(), ENT_QUOTES);
		$html = $url === '' ? null : self::httpGetBody($url, 'html', $attributes);
		$dom = new DOMDocument();
		if ($html === null || !@$dom->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
			$this->warnLog('Fail while downloading icon for feed “' . $feed->name(true) . '”: failed to load HTML!');
			return $feed;
		}

		$xpath = new DOMXPath($dom);
		$metaElem = $xpath->query('//meta[@name="twitter:image"]');

		if ($metaElem === false) {
			$this->warnLog('Fail while downloading icon for feed “' . $feed->name(true) . '”: icon URL couldn’t be found!');
			return $feed;
		}
		$iconElem = $metaElem->item(0);

		if (!($iconElem instanceof DOMElement)) {
			$this->warnLog('Fail while downloading icon for feed “' . $feed->name(true) . '”: icon URL couldn’t be found!');
			return $feed;
		}

		$iconUrl = $iconElem->getAttribute('content');
		if ($iconUrl === '') {
			$this->warnLog('Fail while downloading icon for feed “' . $feed->name(true) . '”: icon URL is empty!');
			return $feed;
		}

		$contents = self::httpGetBody($iconUrl, 'ico', $attributes);
		if ($contents === null) {
			$this->warnLog('Fail while downloading icon for feed “' . $feed->name(true) . '”: empty contents!');
			return $feed;
		}

		try {
			$feed->setCustomFavicon($contents, extName: $this->getName(), disallowDelete: true, values: $v, overrideCustomIcon: true);
		} catch (FreshRSS_UnsupportedImageFormat_Exception $_) {
			$this->warnLog('Failed to set custom favicon for feed “' . $feed->name(true) . '”: unsupported image format!');
			return $feed;
		} catch (FreshRSS_Feed_Exception $_) {
			$this->warnLog('Failed to set custom favicon for feed “' . $feed->name(true) . '”: feed error!');
			return $feed;
		}

		return $feed;
	}

	/**
	 * @param non-empty-string $url
	 * @param array<string,mixed> $attributes
	 * @return string|null The body of a successful response, else null
	 */
	private static function httpGetBody(string $url, string $type, array $attributes): ?string {
		$response = FreshRSS_http_Util::httpGet($url, type: $type, attributes: $attributes);
		if ($response['fail'] || $response['status'] !== 200 || $response['body'] === '') {
			return null;
		}
		return $response['body'];
	}

	public static function convertYoutubeFeedUrl(string $url): string {
		$matches = [];

		if (preg_match('#^https?://www\.youtube\.com/channel/([0-9a-zA-Z_-]{6,36})#', $url, $matches) === 1) {
			return 'https://www.youtube.com/feeds/videos.xml?channel_id=' . $matches[1];
		}

		if (preg_match('#^https?://www\.youtube\.com/user/([0-9a-zA-Z_-]{6,36})#', $url, $matches) === 1) {
			return 'https://www.youtube.com/feeds/videos.xml?user=' . $matches[1];
		}

		// Unlike channel pages, playlist pages do not advertise their feed, so FreshRSS cannot discover it
		// The URL is HTML-encoded by FreshRSS, e.g. with `&amp;` between the query parameters
		$decodedUrl = htmlspecialchars_decode($url, ENT_QUOTES);
		if (preg_match('#^https?://(?:www\.|m\.)?youtube\.com/playlist\?(?:[^\#]*&)?list=([0-9a-zA-Z_-]+)(?:[&\#]|$)#', $decodedUrl, $matches) === 1) {
			return 'https://www.youtube.com/feeds/videos.xml?playlist_id=' . $matches[1];
		}

		return $url;
	}

	/**
	 * Initializes the extension configuration, if the user context is available.
	 * Do not call that in your extensions init() method, it can't be used there.
	 * @throws FreshRSS_Context_Exception
	 */
	public function loadConfigValues(): void {
		if (!class_exists('FreshRSS_Context', false) || !FreshRSS_Context::hasUserConf()) {
			return;
		}

		$embedVideos = FreshRSS_Context::userConf()->attributeBool('yt_embed_videos');
		if ($embedVideos !== null) {
			$this->embedVideos = $embedVideos;
		}

		$autoSize = FreshRSS_Context::userConf()->attributeBool('yt_player_autosize');
		if ($autoSize !== null) {
			$this->autoSize = $autoSize;
		}

		$width = FreshRSS_Context::userConf()->attributeInt('yt_player_width');
		if ($width !== null) {
			$this->width = $width;
		}

		$height = FreshRSS_Context::userConf()->attributeInt('yt_player_height');
		if ($height !== null) {
			$this->height = $height;
		}

		$showContent = FreshRSS_Context::userConf()->attributeBool('yt_show_content');
		if ($showContent !== null) {
			$this->showContent = $showContent;
		}

		$downloadIcons = FreshRSS_Context::userConf()->attributeBool('yt_download_channel_icons');
		if ($downloadIcons !== null) {
			$this->downloadIcons = $downloadIcons;
		}

		$noCookie = FreshRSS_Context::userConf()->attributeBool('yt_nocookie');
		if ($noCookie !== null) {
			$this->useNoCookie = $noCookie;
		}

		$clickToPlay = FreshRSS_Context::userConf()->attributeBool('yt_click_to_play');
		if ($clickToPlay !== null) {
			$this->clickToPlay = $clickToPlay;
		}

		$referrerPrompt = FreshRSS_Context::userConf()->attributeBool('yt_referrer_prompt');
		if ($referrerPrompt !== null) {
			$this->referrerPrompt = $referrerPrompt;
		}
	}

	/**
	 * Returns whether videos are embedded in the article content.
	 * You have to call loadConfigValues() before this one, otherwise you get the default value.
	 */
	public function isEmbedVideos(): bool {
		return $this->embedVideos;
	}

	/**
	 * Returns whether responsive sizing is enabled for the video player iframe.
	 * You have to call loadConfigValues() before this one, otherwise you get the default value.
	 */
	public function isAutoSize(): bool {
		return $this->autoSize;
	}

	/**
	 * Returns the width in pixel for the YouTube player iframe.
	 * You have to call loadConfigValues() before this one, otherwise you get default values.
	 */
	public function getWidth(): int {
		return $this->width;
	}

	/**
	 * Returns the height in pixel for the YouTube player iframe.
	 * You have to call loadConfigValues() before this one, otherwise you get default values.
	 */
	public function getHeight(): int {
		return $this->height;
	}

	/**
	 * Returns whether this extension displays the content of the YouTube feed.
	 * You have to call loadConfigValues() before this one, otherwise you get default values.
	 */
	public function isShowContent(): bool {
		return $this->showContent;
	}

	/**
	 * Returns whether the automatic icon download option is enabled.
	 * You have to call loadConfigValues() before this one, otherwise you get default values.
	 */
	public function isDownloadIcons(): bool {
		return $this->downloadIcons;
	}

	/**
	 * Returns if this extension should use youtube-nocookie.com instead of youtube.com.
	 * You have to call loadConfigValues() before this one, otherwise you get default values.
	 */
	public function isUseNoCookieDomain(): bool {
		return $this->useNoCookie;
	}

	/**
	 * Returns whether a preview of the video is displayed instead of the player, until it is clicked.
	 * You have to call loadConfigValues() before this one, otherwise you get default values.
	 */
	public function isClickToPlay(): bool {
		return $this->clickToPlay;
	}

	/**
	 * Returns whether the articles ask to allow the YouTube player to see the address of FreshRSS, when it is not allowed.
	 * You have to call loadConfigValues() before this one, otherwise you get default values.
	 */
	public function isReferrerPrompt(): bool {
		return $this->referrerPrompt;
	}

	/**
	 * Returns the host of the YouTube player, depending on the cookie-free option.
	 * You have to call loadConfigValues() before this one, otherwise you get default values.
	 */
	public function getPlayerHost(): string {
		return $this->useNoCookie ? 'www.youtube-nocookie.com' : 'www.youtube.com';
	}

	/**
	 * Returns the “Sites allowed to see your server address” of the privacy settings of the user,
	 * or null if FreshRSS does not have this setting (before FreshRSS 1.29), in which case the players always receive the address.
	 * @return list<string>|null
	 * @throws FreshRSS_Context_Exception
	 */
	public static function getReferrerAllowlist(): ?array {
		$userConf = FreshRSS_Context::userConf();
		if (!$userConf->hasParam('send_referrer_allowlist')) {
			return null;
		}
		$allowlist = $userConf->send_referrer_allowlist;
		return is_array($allowlist) ? array_values(array_filter($allowlist, 'is_string')) : [];
	}

	/**
	 * The view modes of FreshRSS (normal, reader, global, and those added by extensions), computed once per request
	 * @var array<FreshRSS_ViewMode>|null
	 */
	private static ?array $viewModes = null;

	/**
	 * Returns whether the articles are displayed in the web interface of FreshRSS, in one of its view modes
	 * (normal, reader, global, or one added by an extension), as opposed to e.g. the RSS output or the export, which other readers display.
	 */
	private static function isWebView(): bool {
		self::$viewModes ??= FreshRSS_ViewMode::getAllModes();
		return self::isViewMode(self::$viewModes, Minz_Request::controllerName(), Minz_Request::actionName());
	}

	/**
	 * Returns whether the given controller and action display one of the given view modes.
	 * @param array<FreshRSS_ViewMode> $viewModes
	 */
	public static function isViewMode(array $viewModes, string $controller, string $action): bool {
		foreach ($viewModes as $viewMode) {
			if ($viewMode->controller() === $controller && $viewMode->action() === $action) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Inserts the YouTube video iframe into the content of an entry, if the entries link points to a YouTube watch URL.
	 * @throws FreshRSS_Context_Exception
	 */
	public function embedYouTubeVideo(FreshRSS_Entry $entry): FreshRSS_Entry {
		$link = $entry->link();

		if ($this->isShort($link)) {
			$link = $this->convertShortToWatch($link);
		}

		if (!self::isVideoLink($link)) {
			return $entry;
		}

		$this->loadConfigValues();

		if (!$this->embedVideos) {
			return $entry;
		}

		// The player (or its preview) has already been inserted
		if (stripos($entry->content(), 'class="youtube-plugin-video') !== false) {
			return $entry;
		}

		if (stripos($link, 'www.youtube.com/watch?v=') !== false) {
			$html = $this->getHtmlContentForLink($entry, $link);
		} else { //peertube
			$html = $this->getHtmlPeerTubeContentForLink($entry, $link);
		}

		$entry->_content($html);
		return $entry;
	}

	/**
	 * Returns whether the link of an entry is a YouTube watch URL (www.youtube.com/watch?v=) or a PeerTube video URL, whose video can be embedded.
	 */
	public static function isVideoLink(string $link): bool {
		return preg_match('#^https?://(?:www\.youtube\.com/watch\?v=|[^?\#]+/videos/watch/[0-9a-f-]{36}$)#', $link) === 1;
	}

	/**
	 * Returns the URL of the YouTube player for a YouTube watch URL (www.youtube.com/watch?v=), or null if it has no video ID.
	 * Only the video ID is kept: the other parameters of the watch URL (e.g. `&t=`) would end up in the path of the player.
	 */
	public static function getEmbedUrl(string $link, bool $noCookie = false): ?string {
		if (preg_match('#^https?://www\.youtube\.com/watch\?v=([0-9A-Za-z_-]+)#', $link, $matches) !== 1) {
			return null;
		}
		return 'https://' . ($noCookie ? 'www.youtube-nocookie.com' : 'www.youtube.com') . '/embed/' . $matches[1];
	}

	/**
	 * Returns the `sandbox` of a player: the tabs opened by the YouTube players escape it, not those of the other hosts (PeerTube).
	 */
	public static function getPlayerSandbox(string $host): string {
		return in_array($host, self::REFERRER_REQUIRED_HOSTS, true) ? self::YOUTUBE_PLAYER_SANDBOX : self::PLAYER_SANDBOX;
	}

	/**
	 * Returns an HTML <iframe> for a given Youtube watch URL (www.youtube.com/watch?v=)
	 * @throws FreshRSS_Context_Exception
	 */
	public function getHtmlContentForLink(FreshRSS_Entry $entry, string $link): string {
		$url = self::getEmbedUrl($link, $this->useNoCookie);
		if ($url === null) {
			return $entry->content();
		}

		return $this->getHtml($entry, $url);
	}

	/**
	* Returns an HTML <iframe> for a given PeerTube watch URL
	* @throws FreshRSS_Context_Exception
	*/
	public function getHtmlPeerTubeContentForLink(FreshRSS_Entry $entry, string $link): string {
		$url = str_replace('/watch', '/embed', $link);

		return $this->getHtml($entry, $url);
	}

	/**
	 * Returns true if the content string contains a YouTube enclosure structure as opposed to arbitrary feed content.
	 */
	private function hasEnclosureStructure(string $content): bool {
		return stripos($content, 'class="enclosure"') !== false
			|| stripos($content, 'enclosure-title') !== false
			|| stripos($content, 'enclosure-description') !== false;
	}

	/**
	 * Escapes a value for an HTML attribute. The values of FreshRSS (URLs, titles) are already HTML-encoded, so they are not encoded twice.
	 */
	private static function escape(string $value): string {
		return htmlspecialchars($value, ENT_COMPAT, 'UTF-8', double_encode: false);
	}

	/**
	 * Returns hidden references to the URLs of the thumbnail and enclosures of an entry.
	 * When displaying an entry, FreshRSS appends the thumbnail and enclosures whose URL is not found in the content,
	 * which would show them again after the video player that replaces them.
	 */
	private function getEnclosureReferences(FreshRSS_Entry $entry): string {
		$urls = [];
		$thumbnail = $entry->thumbnail(searchEnclosures: false);
		if ($thumbnail !== null) {
			$urls[] = $thumbnail['url'];
		}
		foreach ($entry->enclosures() as $enclosure) {
			$urls[] = $enclosure['url'];
		}

		$references = '';
		foreach (array_unique($urls) as $url) {
			if ($url === '') {
				continue;
			}
			$references .= '<p hidden data-xextension-youtube-original-src="' . self::escape($url) . '"></p>';
		}
		return $references;
	}

	/**
	 * Returns a link to the video showing its thumbnail, for the configured width and height or with responsive sizing.
	 * With a player, the link is preceded by a <template> of the player <iframe>, by which `static/player.js` replaces the link once clicked.
	 * The content of a <template> is inert: nothing is loaded from the player before that.
	 * Returns null if there is no thumbnail to display.
	 */
	private function getPreviewHtml(FreshRSS_Entry $entry, string $url, ?string $player, bool $hidden = false): ?string {
		$thumbnail = $entry->thumbnail()['url'] ?? '';
		if ($thumbnail === '' && preg_match('#^https://www\.youtube(?:-nocookie)?\.com/embed/([0-9A-Za-z_-]+)#', $url, $matches) === 1) {
			$thumbnail = 'https://i.ytimg.com/vi/' . $matches[1] . '/hqdefault.jpg';
		}
		if ($thumbnail === '') {
			return null;
		}

		$previewAttributes = 'class="youtube-plugin-video yt-player-preview' . ($this->autoSize ? ' yt-player-autosize' : '') . '"';
		// The width and height attributes give the ratio of the configured player, so that the page does not move once clicked
		$imageAttributes = 'alt="' . self::escape(_t('ext.yt_videos.play', $entry->title())) . '"' .
			($this->autoSize ? '' : ' width="' . $this->width . '" height="' . $this->height . '"') .
			// A lazy image is not loaded while it is hidden
			($hidden ? ' loading="lazy"' : '');
		if ($hidden) {
			$previewAttributes .= ' hidden="hidden"';
		}

		return ($player === null ? '' : '<template class="yt-player-template">' . $player . '</template>') .
			'<a ' . $previewAttributes . ' href="' . self::escape($entry->link()) . '">' .
			'<img src="' . self::escape($thumbnail) . '" ' . $imageAttributes . ' /></a>';
	}

	/**
	 * Returns the HTML of a YouTube player which cannot play, because its host is not allowed to see the address of FreshRSS:
	 * the preview of the video (a link to it, with the given player in a <template>), followed by a question to allow the host,
	 * which is displayed in place of the player, or once the preview is clicked with the click-to-play option.
	 * `static/player.js` handles the answer, and the link stays usable without JavaScript.
	 * Without the question (answered “No” earlier), the preview only opens the video on YouTube.
	 */
	private function getReferrerPromptHtml(FreshRSS_Entry $entry, string $url, string $host, string $player): string {
		$canAnswer = FreshRSS_Auth::hasAccess();	// Not the anonymous readers
		if ($canAnswer && !$this->referrerPrompt) {
			return $this->getPreviewHtml($entry, $url, player: null) ??
				'<p><a href="' . self::escape($entry->link()) . '">' . _t('ext.yt_videos.watch_on_youtube') . '</a></p>';
		}

		$preview = $this->getPreviewHtml($entry, $url, $player, hidden: !$this->clickToPlay) ?? '';
		$questionId = 'yt-referrer-prompt-' . $entry->id();
		$attributes = 'class="youtube-plugin-video yt-referrer-prompt" role="group" aria-labelledby="' . $questionId . '"' .
			' data-yt-referrer-host="' . $host . '"' .
			' data-yt-referrer-url="' . _url('extension', 'configure', 'e', urlencode($this->getName())) . '"' .
			($this->clickToPlay && $preview !== '' ? ' hidden="hidden"' : '');

		$html = '<div ' . $attributes . '>';
		if ($canAnswer) {
			$html .= '<p id="' . $questionId . '">' . _t('ext.yt_videos.referrer_prompt', $host) . '</p>' .
				'<p class="yt-referrer-prompt-help">' . _t('ext.yt_videos.referrer_prompt_help') . '</p>' .
				'<p class="yt-referrer-prompt-buttons">' .
				'<button type="button" class="btn btn-important" data-yt-referrer-answer="yes">' . _t('ext.yt_videos.referrer_yes') . '</button> ' .
				'<button type="button" class="btn" data-yt-referrer-answer="no">' . _t('ext.yt_videos.referrer_no') . '</button>' .
				'</p>';
		} else {
			$html .= '<p id="' . $questionId . '">' . _t('ext.yt_videos.referrer_not_allowed_anonymous') . '</p>';
		}
		$html .= '<p><a href="' . self::escape($entry->link()) . '">' . _t('ext.yt_videos.watch_on_youtube') . '</a></p></div>';

		return $preview . $html;
	}

	/**
	 * Returns an HTML <iframe> (or a preview of the video replaced by the <iframe> once clicked) for a given URL
	 * for the configured width and height, with content ignored, appended or formatted.
	 * @throws FreshRSS_Context_Exception
	 */
	public function getHtml(FreshRSS_Entry $entry, string $url): string {
		$content = '';
		$iframeAttributes = $this->autoSize
			? 'class="youtube-plugin-video yt-player-autosize"'
			: 'class="youtube-plugin-video" width="' . $this->width . '" height="' . $this->height . '"';

		// Only send the address of FreshRSS to the players allowed to see it in the privacy settings, like FreshRSS does for the <iframe> of the content.
		// Unchanged for the RSS output and the export, which other readers display, and before FreshRSS 1.29, which has no such setting.
		$host = parse_url(html_entity_decode($url, ENT_QUOTES, 'UTF-8'), PHP_URL_HOST);
		$host = is_string($host) ? $host : '';
		$allowlist = self::isWebView() ? self::getReferrerAllowlist() : null;
		$sendReferrer = $allowlist === null || in_array($host, $allowlist, true);

		$iframe = '<iframe ' . $iframeAttributes . '
				src="' . self::escape($url) . '"
				frameborder="0"
				sandbox="' . self::getPlayerSandbox($host) . '"
				' . ($sendReferrer ? 'referrerpolicy="strict-origin-when-cross-origin"' : '') . '
				allowFullScreen></iframe>';

		if (!$sendReferrer && in_array($host, self::REFERRER_REQUIRED_HOSTS, true)) {
			// The YouTube player would only show “Error 153”
			$iframe = $this->getReferrerPromptHtml($entry, $url, $host, $iframe);
		} elseif ($this->clickToPlay) {
			// Only the web interface runs `static/player.js`: elsewhere (e.g. the RSS output, the export and the API), the preview only links to the video
			$iframe = $this->getPreviewHtml($entry, $url, self::isWebView() ? $iframe : null) ?? $iframe;
		}

		if ($this->showContent) {
			$doc = new DOMDocument();
			$doc->encoding = 'UTF-8';
			$doc->recover = true;
			$doc->strictErrorChecking = false;

			if ($doc->loadHTML('<?xml encoding="utf-8" ?>' . $entry->content(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
				$xpath = new DOMXPath($doc);

				/** @var DOMNodeList<DOMElement> $titles */
				$titles = $xpath->evaluate("//*[@class='enclosure-title']");
				/** @var DOMNodeList<DOMElement> $thumbnails */
				$thumbnails = $xpath->evaluate("//*[@class='enclosure-thumbnail']/@src");
				/** @var DOMNodeList<DOMElement> $descriptions */
				$descriptions = $xpath->evaluate("//*[@class='enclosure-description']");

				$content = '<div class="enclosure">';

				// We hide the title so it doesn't appear in the final article, which would be redundant with the RSS article title,
				// but we keep it in the content anyway, so RSS clients can extract it if needed.
				if ($titles->length > 0 && $titles[0] instanceof DOMNode) {
					$content .= '<p class="enclosure-title" hidden>' . $titles[0]->nodeValue . '</p>';
				}

				// We hide the thumbnail so it doesn't appear in the final article, which would be redundant with the YouTube player preview,
				// but we keep it in the content anyway, so RSS clients can extract it to display a preview where it wants (in article listing,
				// by example, like with Reeder).
				if ($thumbnails->length > 0 && $thumbnails[0] instanceof DOMNode) {
					$content .= '<p hidden><img class="enclosure-thumbnail" src="' . $thumbnails[0]->nodeValue . '" alt="" /></p>';
				}

				$content .= $iframe;

				if ($descriptions->length > 0 && $descriptions[0] instanceof DOMNode) {
					$content .= '<p class="enclosure-description">' .
						nl2br(htmlspecialchars($descriptions[0]->nodeValue ?? '', ENT_COMPAT, 'UTF-8'), use_xhtml: true) . '</p>';
				}

				$content .= "</div>\n";

				// Append original content if it is not a YouTube enclosure structure
				$originalContent = $entry->content();
				if (!$this->hasEnclosureStructure($originalContent) && $originalContent !== '') {
					$content .= $originalContent;
				}
			} else {
				$content = $iframe . $entry->content();
			}
		} else {
			$originalContent = $entry->content();
			// Preserve non-enclosure original content — wrap iframe in enclosure div and append it.
			if (!$this->hasEnclosureStructure($originalContent) && $originalContent !== '') {
				$content = '<div class="enclosure">' . $iframe . "</div>\n" . $originalContent;
			} else {
				$content = $iframe;
			}
		}

		return $content . $this->getEnclosureReferences($entry);
	}

	/**
	 * Answers the question of the articles about the address of FreshRSS, and responds in JSON with the updated allowlist:
	 * “Yes” adds the host of the player (only this one, whatever the request says) to the sites allowed to see the address of FreshRSS,
	 * “No” remembers not to ask again (the option can be enabled again in the configuration of the extension).
	 * Like any POST request, it is only reached by the logged-in user with the CSRF token (see `FreshRSS::initAuth()` and `FreshRSS_extension_Controller`).
	 * @throws FreshRSS_Context_Exception
	 */
	private function answerReferrerPrompt(bool $allow): never {
		header('Content-Type: application/json; charset=UTF-8');
		$allowlist = self::getReferrerAllowlist();
		if ($allowlist === null) {
			header('HTTP/1.1 400 Bad Request');
			exit(json_encode(['error' => 'send_referrer_allowlist']));
		}

		$this->loadConfigValues();
		$userConf = FreshRSS_Context::userConf();
		if ($allow) {
			$host = $this->getPlayerHost();
			if (!in_array($host, $allowlist, true)) {
				$allowlist[] = $host;
				$userConf->send_referrer_allowlist = $allowlist;
			}
		} else {
			$userConf->_attribute('yt_referrer_prompt', false);
		}
		$userConf->save();
		invalidateHttpCache();

		exit(json_encode(['send_referrer_allowlist' => $allowlist]));
	}

	/**
	 * This function is called by FreshRSS when the configuration page is loaded, and when configuration is saved.
	 *  - We save configuration in case of a post.
	 *  - We (re)load configuration in all case, so they are in-sync after a save and before a page load.
	 * @throws FreshRSS_Context_Exception
	 * @throws Minz_PDOConnectionException
	 * @throws Minz_ConfigurationNamespaceException
	 * @throws FreshRSS_UnsupportedImageFormat_Exception
	 * @throws Minz_PermissionDeniedException
	 */
	#[\Override]
	public function handleConfigureAction(): void {
		$this->registerTranslates();

		if (Minz_Request::isPost()) {
			// for handling the answers to the question of the articles about the address of FreshRSS (`static/player.js`)
			$referrerAnswer = Minz_Request::paramString('yt_referrer_answer');
			if ($referrerAnswer === 'yes' || $referrerAnswer === 'no') {
				$this->answerReferrerPrompt($referrerAnswer === 'yes');
			}

			// for handling requests from `custom_favicon_btn_url` hook
			$extAction = Minz_Request::paramStringNull('extAction');
			if ($extAction !== null) {
				$feedDAO = FreshRSS_Factory::createFeedDao();
				$feed = $feedDAO->searchById(Minz_Request::paramInt('id'));
				if ($feed === null || !$this->isYtFeed($feed->website())) {
					Minz_Error::error(404);
					return;
				}

				$this->setIconForFeed($feed, setValues: $extAction === 'update_icon');
				if ($extAction === 'query_icon_info') {
					header('Content-Type: application/json; charset=UTF-8');
					exit(json_encode([
						'extName' => $this->getName(),
						'iconUrl' => $feed->favicon(),
					]));
				}

				exit('OK');
			}

			// for handling configure page
			switch (Minz_Request::paramString('yt_action_btn')) {
				case 'ajaxGetYtFeeds':
					$this->ajaxGetYtFeeds();
					return;
				case 'ajaxFetchIcon':
					$this->ajaxFetchIcon();
					return;
				// non-ajax actions
				case 'iconFetchFinish': // called after final ajaxFetchIcon call
					Minz_Request::good(_t('ext.yt_videos.finished_fetching_icons'), ['c' => 'extension']);
					break;
				case 'resetIcons':
					$this->resetAllIcons();
					break;
			}
			FreshRSS_Context::userConf()->_attribute('yt_embed_videos', Minz_Request::paramBoolean('yt_embed_videos'));
			FreshRSS_Context::userConf()->_attribute('yt_player_autosize', Minz_Request::paramBoolean('yt_autosize'));
			FreshRSS_Context::userConf()->_attribute('yt_player_height', Minz_Request::paramInt('yt_height'));
			FreshRSS_Context::userConf()->_attribute('yt_player_width', Minz_Request::paramInt('yt_width'));
			FreshRSS_Context::userConf()->_attribute('yt_show_content', Minz_Request::paramBoolean('yt_show_content'));
			FreshRSS_Context::userConf()->_attribute('yt_download_channel_icons', Minz_Request::paramBoolean('yt_download_channel_icons'));
			FreshRSS_Context::userConf()->_attribute('yt_nocookie', Minz_Request::paramBoolean('yt_nocookie'));
			FreshRSS_Context::userConf()->_attribute('yt_click_to_play', Minz_Request::paramBoolean('yt_click_to_play'));
			if (self::getReferrerAllowlist() !== null) {
				FreshRSS_Context::userConf()->_attribute('yt_referrer_prompt', Minz_Request::paramBoolean('yt_referrer_prompt'));
			}
			FreshRSS_Context::userConf()->save();
		}

		$this->loadConfigValues();
	}
}

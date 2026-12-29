<?php

declare(strict_types=1);

final class AssetFeedClassifierExtension extends Minz_Extension {
	private const API_URL = 'https://api.assetfeed.com/api/v1/classifier/classify';
	private const MAX_TEXT_LENGTH = 6000;
	private const TIMEOUT = 20;

	/**
	 * @throws FreshRSS_Context_Exception
	 */
	#[\Override]
	public function init(): void {
		if (!FreshRSS_Context::hasSystemConf()) {
			throw new FreshRSS_Context_Exception('System configuration not initialised!');
		}
		$this->registerTranslates();
		$this->registerHook(Minz_HookType::EntryBeforeInsert, $this->classifyEntry(...));
	}

	#[\Override]
	public function handleConfigureAction(): void {
		$this->registerTranslates();

		if (Minz_Request::isPost()) {
			$this->setUserConfigurationValue('api_key', trim(Minz_Request::paramString('api_key', plaintext: true)));
			$feedIds = array_map(static fn($id) => is_numeric($id) ? (int)$id : 0, Minz_Request::paramArray('feed_ids'));
			$this->setUserConfigurationValue('feed_ids', array_values(array_filter($feedIds, static fn(int $id) => $id > 0)));
			$this->setUserConfigurationValue('mark_promo_read', Minz_Request::paramBoolean('mark_promo_read'));
		}
	}

	/**
	 * @return array<int>	Selected feed IDs, empty means all feeds.
	 */
	public function getFeedIds(): array {
		$ids = array_map(static fn($id) => is_numeric($id) ? (int)$id : 0, $this->getUserConfigurationArray('feed_ids') ?? []);
		return array_values(array_filter($ids, static fn(int $id) => $id > 0));
	}

	/**
	 * @throws Minz_PermissionDeniedException
	 */
	public function classifyEntry(FreshRSS_Entry $entry): FreshRSS_Entry {
		$apiKey = trim($this->getUserConfigurationString('api_key') ?? '');
		$feedIds = $this->getFeedIds();
		if ($apiKey === '' || ($feedIds !== [] && !in_array($entry->feedId(), $feedIds, true))) {
			return $entry;
		}

		$text = trim(html_entity_decode($entry->title() . "\n\n" . strip_tags($entry->content()), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
		$text = mb_substr($text, 0, self::MAX_TEXT_LENGTH, 'UTF-8');
		if ($text === '') {
			return $entry;
		}

		$labels = $this->classify($apiKey, $text);
		if ($labels === null) {
			return $entry;
		}

		$new = [];
		if (in_array($labels['direction'], ['long', 'short', 'neutral'], true)) {
			$new[] = 'assetfeed:' . $labels['direction'];
		}
		if ($labels['promo'] === 'pure') {
			$new[] = 'assetfeed:promo';
			if ($this->getUserConfigurationBool('mark_promo_read') === true) {
				$entry->_isRead(true);
			}
		}
		$entry->_tags(array_values(array_unique(array_merge($entry->tags(), $new))));
		return $entry;
	}

	/**
	 * @return array{direction:string,promo:string}|null
	 * @throws Minz_PermissionDeniedException
	 */
	private function classify(string $apiKey, string $text): ?array {
		$cachePath = CACHE_PATH . '/assetfeed_classifier_' . sha1($apiKey . $text) . '.json';
		$response = FreshRSS_http_Util::httpGet(self::API_URL, $cachePath, type: 'json', curl_options: [
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => ['text' => $text],	// array => multipart/form-data
			CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $apiKey],
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT => self::TIMEOUT,
		]);

		$status = is_numeric($response['status'] ?? null) ? (int)$response['status'] : 0;
		if (($response['fail'] ?? false) || ($response['body'] ?? '') === '') {
			$hint = match ($status) {
				401 => ' (invalid API key)',
				402 => ' (no credits left)',
				429 => ' (rate limit reached)',
				default => '',
			};
			Minz_Log::warning('AssetFeedClassifier: API call failed, HTTP ' . $status . $hint);
			return null;
		}

		$json = json_decode($response['body'], true);
		$labels = is_array($json) && is_array($json['data'] ?? null) ? ($json['data']['labels'] ?? null) : null;
		if (!is_array($labels)) {
			Minz_Log::warning('AssetFeedClassifier: Unexpected API response (HTTP ' . $status . ')');
			return null;
		}
		$direction = $labels['direction'] ?? '';
		$promo = is_array($labels['promo'] ?? null) ? ($labels['promo']['label'] ?? '') : '';
		return [
			'direction' => is_string($direction) ? $direction : '',
			'promo' => is_string($promo) ? $promo : '',
		];
	}
}

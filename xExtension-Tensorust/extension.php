<?php

declare(strict_types=1);

final class TensorustExtension extends Minz_Extension {
	private const FEEDS = 'https://tools.tensorust.com/research-feeds/';

	#[\Override]
	public function init(): void {
		$this->registerHook('check_url_before_add', self::subscriptionUrl(...));
	}

	public static function subscriptionUrl(string $url): string {
		// The fragment is an explicit choice at subscription time. Never rewrite ordinary links.
		$decoded = htmlspecialchars_decode($url, ENT_QUOTES);
		if (!str_ends_with($decoded, '#tensorust')) {
			return $url;
		}

		$matches = [];
		if (preg_match('~^https://(?:www\.)?instagram\.com/([a-zA-Z0-9_.]{1,30})/?#tensorust$~D', $decoded, $matches) === 1) {
			$profile = strtolower($matches[1]);
			if (str_starts_with($profile, '.') || str_ends_with($profile, '.') || str_contains($profile, '..')) {
				return $url;
			}
			return self::FEEDS . 'instagram-posts?target=' . $profile . '&channel=freshrss';
		}

		if (preg_match('~^https://(?:www\.)?linkedin\.com/jobs/search/?\?([^#]+)#tensorust$~D', $decoded, $matches) !== 1) {
			return $url;
		}

		// Avoid silently widening filtered searches or relaying tracking parameters.
		$params = [];
		foreach (explode('&', $matches[1]) as $pair) {
			$parts = explode('=', $pair, 2);
			if (count($parts) !== 2) {
				return $url;
			}
			[$key, $value] = $parts;
			if (!in_array($key, ['keywords', 'location'], true) || isset($params[$key])) {
				return $url;
			}
			$value = trim(urldecode($value));
			if (preg_match('/^[^\x00-\x1f]{1,100}$/uD', $value) !== 1) {
				return $url;
			}
			$params[$key] = $value;
		}
		if (!isset($params['keywords'], $params['location'])) {
			return $url;
		}
		return self::FEEDS . 'linkedin-jobs?keywords=' . urlencode($params['keywords'])
			. '&location=' . urlencode($params['location']) . '&channel=freshrss';
	}
}

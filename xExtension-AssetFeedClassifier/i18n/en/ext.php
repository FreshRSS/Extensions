<?php

return array(
	'assetfeed_classifier' => array(
		'title' => 'AssetFeed Classifier',
		'api_key' => 'API key',
		'api_key_help' => 'Bearer key for the AssetFeed API. Create one at <a href="https://assetfeed.com/api-keys?utm_source=freshrss-extensions&utm_medium=integration" target="_blank" rel="noopener">assetfeed.com/api-keys</a>. Entries are not classified while this field is empty.',
		'feeds' => 'Feeds to classify',
		'feeds_help' => 'Select the feeds to classify (Ctrl/Cmd+click for several). Leave empty to classify all feeds.',
		'mark_promo_read' => 'Mark pure promotional articles as read',
		'mark_promo_read_help' => 'Articles that the classifier rates as pure promotion are tagged <code>assetfeed:promo</code> and marked as read.',
	),
);

# AssetFeed Classifier

FreshRSS extension that sends each new article of finance feeds to the [AssetFeed classifier](https://assetfeed.com/models/classifier?utm_source=freshrss-extensions&utm_medium=integration) and adds tags to the article.
You can try the classifier in the browser.

The title and the text of the article (HTML removed, first 6000 characters) are sent to the API when the article is inserted.

Tags:

* `assetfeed:long`, `assetfeed:short` or `assetfeed:neutral`: direction of the post.
* `assetfeed:promo`: the classifier rates the article as pure promotion.

## Configuration

1. Create an API key at <https://assetfeed.com/api-keys?utm_source=freshrss-extensions&utm_medium=integration> (an AssetFeed account is required; plans and limits are on the [pricing](https://assetfeed.com/pricing?utm_source=freshrss-extensions&utm_medium=integration) page).
2. Enable the extension and open its configuration. Paste the key (stored in your user configuration).
3. Select the feeds to classify, or leave the list empty to classify all feeds.
4. Optionally mark pure promotional articles as read.

Only articles fetched after the key is saved are classified. If the API call fails (invalid key, no credits, rate limit of 20 requests per minute, network error), a warning is written to the FreshRSS log and the article is stored without tags.

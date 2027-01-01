# FreshRSS extensions

This repository contains all the official [FreshRSS](https://github.com/FreshRSS/FreshRSS) extensions.

To install an extension, git clone or download [the extension archive](https://github.com/FreshRSS/Extensions/archive/refs/heads/main.zip) and extract it on your computer.
Then, upload the specific extension(s) you want on your server.
Extensions must be in the `./extensions` directory of your FreshRSS installation.

## Commands for developers

```sh
# Test this repository and its extensions
make test-all

# Test compatibility between `../FreshRSS/` core and all known extensions from `./repositories.json`
./generate.php
composer run-script phpstan-third-party
```

When `../FreshRSS/` and the Composer dependencies are available, `./generate.php` also adds the number of PHPStan errors of each extension to `extensions.json`, as `phpstan_errors`.

## Core extensions

*Custom CSS* and *Custom JS* are now a part of [core extensions shipped with FreshRSS](https://github.com/FreshRSS/FreshRSS/tree/edge/lib/core-extensions).

## Official extensions

Those extensions are in the current official extension repository, with automatic tests and some level of reviewing from the FreshRSS team, making them more trusted than extensions from other sources.

> 🙋 Help welcome to maintain those extensions.

The maintainers and translators of each extension are listed in [`.github/CODEOWNERS`](.github/CODEOWNERS):
they are requested to review, or mentioned on, the pull requests changing their extension or the translations of their language
(for a translation, the translators are only notified when a translated text changes, not for new `// TODO` keys).
To volunteer, or to be removed, open a pull request changing that file (see the comments at its top).

* [Colorful List](xExtension-ColorfulList/README.md): Colorful entry title based on RSS source
* [Form Captcha](xExtension-Captcha/README.md): Protect register/login forms with captcha
* [Image Proxy](xExtension-ImageProxy/README.md): Proxy to avoid insecure content warnings or disappearing images
* [Quick Collapse](xExtension-QuickCollapse/README.md): Quickly change from folded to unfolded articles
* [LLM Classification](xExtension-LlmClassification): Tag incoming articles by calling an OpenAI-compatible LLM API
* [Plain Text Diff](xExtension-PlainTextDiff/README.md): Show a git-like diff of the changes between successive versions of plain-text feeds
* [Reading Time](xExtension-ReadingTime/README.md): Add a reading time estimation next to each article
* [Share By Email](xExtension-ShareByEmail/README.md): Improve the sharing by email system
* [Show Feed ID](xExtension-showFeedID/README.md): Show the ID of feed and category
* [Title-Wrap](xExtension-TitleWrap/README.md): Applies a line-wrap to long article titles instead of truncating them
* [Unsafe Autologin](xExtension-UnsafeAutologin/README.md): Brings back removed unsafe autologin feature from FreshRSS
* [Webhook](xExtension-Webhook/README.md): Automatically sends webhook notifications when RSS entries match specified keywords
* [Word Highlighter](xExtension-WordHighlighter/README.md): Highlight specific words
* [YouTube Video Feed](xExtension-YouTube/README.md): Embed YouTube feeds inside article content

## Third-party extensions

There are some FreshRSS extensions out there, developed by community members.

> ⚠️ Those extensions are not monitored by the FreshRSS team, so use at your own risk.
> Report their vulnerabilities to their authors (see the [security policy](SECURITY.md#third-party-extensions)).

> 👍 Developers of popular extensions are invited to promote them to the official repository and continue development and support there.

### By [@kevinpapst](https://github.com/kevinpapst), [Web](https://www.kevinpapst.de/)

* [Youtube](xExtension-YouTube) shows YouTube videos inline in the feed

### By [@oYoX](https://github.com/oyox), [Web](https://oyox.de/)

* [Keep Folder State](https://github.com/oyox/FreshRSS-extensions/tree/master/xExtension-KeepFolderState): Stores the state of the folders locally and expand them automatically if necessary.
* [Fixed Nav Menu](https://github.com/oyox/FreshRSS-extensions/tree/master/xExtension-FixedNavMenu): (desktop) Sets the position of the navigation menu to fixed when scrolling down.
* [Mobile Scroll Menu](https://github.com/oyox/FreshRSS-extensions/tree/master/xExtension-MobileScrollMenu): (mobile) Automatically hides the header menu when scrolling down and shows it when scrolling up.
* [Touch Control](https://github.com/oyox/FreshRSS-extensions/tree/master/xExtension-TouchControl): (mobile) Add touch gestures to FreshRSS.

### By [@Eisa01](https://github.com/Eisa01)

* [FreshRSS Auto Refresh](https://github.com/Eisa01/FreshRSS---Auto-Refresh-Extension): Automatically refreshes FreshRSS page once in a minute.

### By [@aledeg](https://github.com/aledeg)

* [Date Format](https://github.com/aledeg/xExtension-DateFormat): Change how dates are displayed in the interface
* [Latex Support](https://github.com/aledeg/xExtension-LatexSupport): Add support for LaTeX notation rendering
* [Paywall](https://github.com/aledeg/xExtension-Paywall): Add title prefix on articles behind a paywall
* [Reddit Image](https://github.com/aledeg/xExtension-RedditImage): Replace link to Reddit topic with resource link

### By [Nicolas Frandeboeuf](https://framagit.org/nicofrand)

* [ThreePanesView](https://framagit.org/nicofrand/xextension-threepanesview): [Adds a third vertical pane along the articles list, to display the articles content](https://nicofrand.eu/freshrss-extension-threepanesview/).

### By [@Lapineige](https://github.com/lapineige), [@hkcomori](https://github.com/hkcomori)

* [Reading Time](https://github.com/FreshRSS/Extensions/tree/main/xExtension-ReadingTime): Add a reading time estimation next to each article.

### By [@Geekshere](https://github.com/Geekshere)

* [Invidious](https://github.com/Geekshere/freshrss-invidious): Displays videos from YouTube feeds inline and replaces every source by the Invidious instance of your choice for an enhanced privacy (no tracking or limitation)

### By [@CN-Tools](https://github.com/cn-tools)

* [Black List](https://github.com/cn-tools/cntools_FreshRssExtensions/tree/master/xExtension-BlackList): Blacklist to block feeds for users
* [Copy 2 Clipboard](https://github.com/cn-tools/cntools_FreshRssExtensions/tree/master/xExtension-Copy2Clipboard): Add a button in the navigation bar to copy the destination links of all visible entries into clipboard
* [Feed Title Builder](https://github.com/cn-tools/cntools_FreshRssExtensions/tree/master/xExtension-FeedTitleBuilder): Build your own feed title based on url, the original feed title and the date the feed was added
* [FilterTitle](https://github.com/cn-tools/cntools_FreshRssExtensions/tree/master/xExtension-FilterTitle): Filter out feed entries by keywords parsed by the feed entry title
* [RemoveEmojis](https://github.com/cn-tools/cntools_FreshRssExtensions/tree/master/xExtension-RemoveEmojis): Remove emojis in the title of newly added feed entries
* [SendToMyJD2](https://github.com/cn-tools/cntools_FreshRssExtensions/tree/master/xExtension-SendToMyJD2): Send links to a jDownloader2 instance with the myJDownloader2 API
* [YouTube Channel 2 RSSFeed](https://github.com/cn-tools/cntools_FreshRssExtensions/tree/master/xExtension-YouTubeChannel2RssFeed): You can add a YouTube Channel URL and will get it as RSSFeed. Additional you can detect YouTube shorts.

### By [@DevonHess](https://github.com/DevonHess)

* [RSS-Bridge](https://github.com/DevonHess/FreshRSS-Extensions/tree/main/xExtension-RssBridge): Run URLs through [RSS-Bridge](https://github.com/rss-bridge/rss-bridge) detection

### By [@Kapdap](https://github.com/Kapdap)

* [Clickable Links](https://github.com/kapdap/freshrss-extensions/tree/master/xExtension-ClickableLinks): Replaces non-clickable plain text URLs found in articles with clickable HTML links

### By [@dohseven](https://framagit.org/dohseven)

* [Explosm](https://framagit.org/dohseven/freshrss-explosm): Directly displays the Explosm comic in FreshRSS

### By [@ImAReplicant](https://framagit.org/ImAReplicant)

* [Youtube/Peertube](https://framagit.org/ImAReplicant/freshrss-youtube): Display videos from YouTube/PeerTube feeds inline

### By [@Joedmin](https://github.com/Joedmin/)

* [Readeck Button](https://github.com/Joedmin/xExtension-readeck-button): Add articles to a selected Readeck instance with one simple button click or a keyboard shortcut.
* [Wallabag Button](https://github.com/Joedmin/xExtension-wallabag-button): Add articles to a selected Wallabag instance with one simple button click or a keyboard shortcut.

### By [@printfuck](https://github.com/printfuck/)

* [Readable](https://github.com/printfuck/xExtension-Readable): Fetch article content for selected feeds with [Readability](https://github.com/mozilla/readability) or [Mercury](https://github.com/postlight/mercury-parser)

### By [@Victrid](https://github.com/Victrid/)

* [Image Cache](https://github.com/Victrid/freshrss-image-cache-plugin): Cache feed images on your own facility or Cloudflare cache.

### By [@aidistan](https://github.com/aidistan)

* [FeedPriorityShortcut](https://github.com/aidistan/freshrss-extensions#feed-priority-shortcut): Quick setter for your feed priorities.
* [ThemeModeSynchronizer](https://github.com/aidistan/freshrss-extensions#theme-mode-synchronizer): Synchronize the theme with your system light/dark mode.

### By [@balthisar](https://github.com/balthisar)

* [RedditSub](https://github.com/balthisar/xExtension-RedditSub): A FreshRSS Extension to Show a Reddit Subreddit as Part of the Article Title.

### By [@mgnsk](https://github.com/mgnsk)

* [AutoTTL](https://github.com/mgnsk/FreshRSS-AutoTTL): A FreshRSS extension for automatic feed refresh TTL based on the average frequency of entries.

### By [@giventofly](https://github.com/giventofly)

* [Comics In Feed](https://github.com/giventofly/freshrss-comicsinfeed): Display comicss directly in FreshRSS (currently for The awkward yeti and Butter Safe).

### By [@rudism](https://code.sitosis.com/rudism)

* [Kagi Summarizer](https://code.sitosis.com/rudism/freshrss-kagi-summarizer): Adds a "Summarize" button to the top of all entries that will fetch the summary of the entry using the [Kagi Universal Summarizer](https://kagi.com/summarizer/index.html).

### By [@shinemoon](https://github.com/shinemoon)

* [Colorful List](https://github.com/shinemoon/FreshRSS-Dev/tree/master/extensions/xExtension-ColorfulList): Generate light different background color for article list rows (relying on the feed name)

### By [@babico](https://github.com/babico)

* [Twitch Channel 2 Rss Feed](https://github.com/babico/xExtension-TwitchChannel2RssFeed): You can add a Twitch Channel URL and will get it as RSSFeed

### By [@ravenscroftj](https://github.com/ravenscroftj)

* [FreshRss FlareSolverr](https://github.com/ravenscroftj/freshrss-flaresolverr-extension): Use a Flaresolverr instance to bypass cloudflare security checks

### By [@tunbridgep](https://github.com/tunbridgep)

* [Invidious Video Feed](https://github.com/tunbridgep/freshrss-invidious/tree/master/xExtension-Invidious): Embed YouTube feeds inside article content, but with Invidious.

### By [@jacob2826](https://github.com/jacob2826)

* [TranslateTitlesCN](https://github.com/jacob2826/FreshRSS-TranslateTitlesCN): Translate article titles of the specified feed into Chinese, using [DeepLX](https://github.com/OwO-Network/DeepLX) or Google Translate.

### By [@kalvn](https://github.com/kalvn)

* [Mark Previous as Read](https://github.com/kalvn/freshrss-mark-previous-as-read): Adds a button in the footer of each entry. Clicking this button will mark all previous entries belonging to the current feed, as read.

### By [@lukasMega](https://github.com/lukasMega)

* [Word Highlighter](https://github.com/lukasMega/Extensions-FreshRSS-): Gives you ability to highlight user-defined words (using [mark.js](https://github.com/julkue/mark.js))

### By [@LiangWei88](https://github.com/LiangWei88)

* [ArticleSummary](https://github.com/LiangWei88/xExtension-ArticleSummary): Generate article summaries using OpenAI-compatible language model APIs. Supports both OpenAI and Ollama providers with a user-friendly configuration interface.

### By [@wogong](https://github.com/wogong)

* [Article Translation & Summary](https://github.com/wogong/freshrss-translate-summary): Translate and summarize FreshRSS entry content into Chinese using an OpenAI-compatible API.

### By [@Niehztog](https://github.com/Niehztog)

* [Article Full Text](https://github.com/Niehztog/freshrss-af-readability): Fetches full article contents and adds them to feed items by using [Fivefilters Readability.php library](https://github.com/fivefilters/readability.php) (no docker containers required).

### By [@tryallthethings](https://github.com/tryallthethings)

* [FreshVibes](https://github.com/tryallthethings/freshvibes): A fully customizable iGoogle / Netvibes-like dashboard view

### By [@pe1uca](https://github.com/pe1uca)

* [Rate limiter](https://github.com/pe1uca/xExtension-RateLimiter/): Prevents FreshRSS from making too many requests to the same site in a defined amount of time.

### By [@daften](https://github.com/daften)

* [Share To Linkwarden](https://github.com/daften/xExtension-ShareToLinkwarden/): Allows sharing items directly to a self-hosted Linkwarden instance.

### By [@featurecreep-cron](https://github.com/featurecreep-cron)

* [Extension Manager](https://github.com/featurecreep-cron/freshrss-extensions/tree/main/xExtension-ExtensionManager): Install, update, and remove extensions from the settings page.
* [Recently Read](https://github.com/featurecreep-cron/freshrss-extensions/tree/main/xExtension-RecentlyRead): Adds a Recently Read view to quickly find articles you've already read.
* [Right-Click Actions](https://github.com/featurecreep-cron/freshrss-extensions/tree/main/xExtension-RightClickActions): Adds context menus to articles, feeds, and categories.
* [Silent Refresh](https://github.com/featurecreep-cron/freshrss-extensions/tree/main/xExtension-SilentRefresh): Updates unread counts without interrupting your reading.
* [Sticky Reader](https://github.com/featurecreep-cron/freshrss-extensions/tree/main/xExtension-StickyReader): Scroll straight to articles, keep controls within reach, read distraction-free.

### By [@fengchang](https://github.com/fengchang)

* [Feed Digest](https://github.com/fengchang/xExtension-FeedDigest): Automatically summarize RSS articles using OpenAI-compatible LLM APIs.

### By [@veverkap](https://github.com/veverkap/)

* [Karakeep Button](https://github.com/veverkap/xExtension-karakeep-button): Add articles to a selected Karakeep instance with one simple button click or a keyboard shortcut.

### By [@civilblur](https://github.com/civilblur/)

* [Youlag](https://github.com/civilblur/youlag): Browse your YouTube feed through a video-focused interface that includes quality-of-life features.

### By [@deimosfr](https://github.com/deimosfr/)

* [Ai Summary](https://github.com/deimosfr/xExtension-AiSummary): Summarize any article with one click using your favorite AI provider (OpenAI, Gemini, Claude and Ollama).

### By [@bullitt186](https://github.com/bullitt186/)

* [Mark As Read Existing](https://github.com/bullitt186/FreshRSS-MarkAsReadExisting): Periodically re-applies "Mark as read" filter rules to existing unread articles.

### By [@Strubbl](https://codeberg.org/strubbl)

* [Show URL](https://codeberg.org/strubbl/xExtension-ShowURL): Shows the current article's URL right before the article content starts

### By [@juherr](https://github.com/juherr), [Web](https://juherr.dev/)

* [KillTheNews](https://github.com/juherr/xExtension-KillTheNews): Read email newsletters as feeds, powered by your own [kill-the-news](https://kill-the.news/) instance.

### By [@caglaryalcin](https://github.com/caglaryalcin)

* [Three Pane Reader](https://github.com/caglaryalcin/xExtension-ThreePaneReader): An Inoreader-style three-pane reading layout (navigation, article list, and article content side by side)

### By [@sanpo](https://codeberg.org/sanpo), [Web](https://sanpo.land)

* [Apple Music Artist](https://codeberg.org/sanpo/xExtension-AppleMusicArtist): Subscribe to an artist's releases by their Apple Music artist page URL.

### By [@StathisZ](https://github.com/StathisZ)

* [Mark Feed Read On Badge Click](https://github.com/StathisZ/freshrss-mark-read-on-click): Click a feed's unread-count badge in the sidebar to mark all its articles as read.

### By [@chenhaoc](https://github.com/chenhaoc)

* [Title Dedup](https://github.com/chenhaoc/freshrss-dedup-extension): Mark target feed entries as read when the same title already exists in source feeds.

### By [@profduweb](https://github.com/profduweb)

* [Translate Google](https://github.com/profduweb/xExtension-TranslateGoogle): Open articles in Google Translate from the native article toolbar with a configurable target language.

### By [@bowencool](https://github.com/bowencool)

* [Broad Site Icon Fetcher](https://github.com/bowencool/xExtension-BroadIconFetcher): Fetch feed icons from RSS/Atom channel images, web manifests, metadata, and common HTML favicon declarations.
* [Retry-After Allowlist](https://github.com/bowencool/xExtension-RetryAfterAllowlist): Bypass shared Retry-After cooldowns for selected feed hosts.

### By [@cevvalkoala](https://github.com/cevvalkoala)

* [YouTube Duration](https://github.com/cevvalkoala/xExtension-YouTubeDuration): Add YouTube video duration or Shorts markers to new YouTube entry titles using the YouTube Data API, a local cache and configurable system-wide formatting.
* [Save Audio](https://github.com/cevvalkoala/xExtension-SaveAudio): Add a download audio button to headline bars of the articles which contain an audio. Useful for downloading podcast episodes.
* [Fetch and Summarize](https://github.com/cevvalkoala/xExtension-FetchAndSummarize): Automatically fetch and summarize new feed items in selected feeds. Also add a button to headline bars of the articles to manually add the linked article to the processing queue. If the article cannot be fetched, the extension summarizes the text in the feed item.

### By [@barrymieny](https://github.com/barrymieny)

* [Tag Emoji](https://github.com/barrymieny/xExtension-TagEmoji): Prefix an entry title with a configured emoji when the entry has a matching feed tag.
* [Telegraaf Premium Tag](https://github.com/barrymieny/xExtension-TelegraafPremiumTag): Synchronize the #Premium article tag with the unnamespaced `<premium>` field in Telegraaf RSS items.

### By [@Marc-T](https://github.com/Marc-T)

* [TagEZ](https://github.com/Marc-T/xExtension-TagEZ): Adds a Tags accordion to the left sidebar of FreshRSS, listing article tags

### By [@iovictor](https://github.com/iovictor)

* [Heatmap](https://github.com/iovictor/xExtension-Heatmap): Automatically calculates and displays a temperature for every article in your feeds, helping you cut through the noise by highlighting articles that are highly upvoted or frequently shared across the web.

### By [@shcheglovnd](https://github.com/shcheglovnd)

* [alphaXiv Papers](https://github.com/shcheglovnd/FreshRSS-xExtension-AlphaXivPapers): Follow the papers on alphaXiv with enough likes (100 within the last 90 days by default), read from alphaXiv’s API; papers arrive when they reach the threshold, often weeks after they were published, and a feed can set its own threshold and period in its address.
* [Google News Top Stories](https://github.com/shcheglovnd/FreshRSS-xExtension-GoogleNewsTopStories): Follow the top stories of Google News, each one entry however often Google changes its lead article, dated when it enters the top 10 (or another number), with how long it stays there and its best rank.
* [Hacker News Points](https://github.com/shcheglovnd/FreshRSS-xExtension-HackerNewsPoints): Follow the Hacker News stories that reach a number of points (500 by default), dated when they reach it rather than when they were posted, so that they don’t land below the stories already read; a feed can set its own minimum in its address.
* [Hugging Face Papers](https://github.com/shcheglovnd/FreshRSS-xExtension-HuggingFacePapers): Follow Hugging Face’s Daily Papers with enough upvotes (50 by default), read from Hugging Face’s API, including the papers that reach the threshold days after their day; a feed can set its own threshold in its address.
* [Instagram Profiles](https://github.com/shcheglovnd/FreshRSS-xExtension-InstagramProfiles): Follow public Instagram profiles without RSSHub, RSS-Bridge or an Instagram account, by reading each profile’s public embed: the latest posts with every photo of an album, and an alert when a story is up, or the stories themselves with an Instagram session cookie.
* [Reddit Subreddits](https://github.com/shcheglovnd/FreshRSS-xExtension-RedditSubreddits): Follow subreddits again after Reddit switched its RSS feeds off in November 2026, by reading subreddit listings with a Reddit session (of an account made for it) in requests that Reddit takes for Firefox’s; posts keep the IDs, links and layout of Reddit’s RSS, so old `.rss` subscriptions carry on without duplicates.
* [Site Rate Limits](https://github.com/shcheglovnd/FreshRSS-xExtension-SiteRateLimits): Refresh feeds within the rate limits of their sites, e.g. Reddit’s one request per minute: background refreshes wait for the next allowed request instead of failing with `429 Too Many Requests`, following per-site rules or the sites’ rate-limit headers (system extension).
* [Telegram Channels](https://github.com/shcheglovnd/FreshRSS-xExtension-TelegramChannels): Follow public Telegram channels directly, without RSSHub or any other proxy, by reading each channel’s public web preview (`t.me/s/…`), including every photo of a post.
* [X Profiles](https://github.com/shcheglovnd/FreshRSS-xExtension-XProfiles): Follow X (Twitter) profiles directly, without Nitter or an X account, by reading the latest posts from the page x.com shows logged-out visitors.
* [YouTube Channels](https://github.com/shcheglovnd/FreshRSS-xExtension-YouTubeChannels): Subscribe to YouTube channels with any link to them (`@handle`, channel, video or playlist), without a proxy or an API key; requests to YouTube’s unreliable feed server are retried, with the channel page as a fallback, so new videos keep arriving.

### By [@Minimistro32](https://github.com/Minimistro32)

* [Podcast Player](https://github.com/Minimistro32/freshrss-podcast-player): Moves podcast playback controls to the top of the article for easy access. Also adds skip buttons, playback speed, and saved listening progress with UI support for mobile.

### By [@stdAri](https://github.com/stdAri)

* [Daily Digest](https://github.com/stdAri/xExtension-DailyDigest): Scheduled AI digests of new articles (combined or per category) via any OpenAI-compatible API, with numbered citations deep-linking into FreshRSS.
* [Extension Shortcuts](https://github.com/stdAri/xExtension-ExtensionShortcuts): Lists every enabled extension that has a configuration page in the settings menu (sidebar and header gear menu), so its settings are one click away.

### By [@konkere](https://github.com/konkere)

* [Entity Exorcist](https://github.com/konkere/xExtension-EntityExorcist): Fix malformed HTML entities in article titles from selected RSS feeds.

### By [@alteredpark](https://github.com/alteredpark)

* [KumoFavicons](https://github.com/alteredpark/Kumo/tree/main/freshrss/xExtension-KumoFavicons): Refreshes ageing feed icons after scheduled feed refreshes, a few at a time, so pages never wait for an icon download (system extension).
* [KumoReader](https://github.com/alteredpark/Kumo/tree/main/freshrss/xExtension-KumoReader): Drops YouTube Shorts, lists video chapters under the player, pauses videos you leave, adds a published-date column and aligns the star and read buttons, each with its own switch.
* [KumoStash](https://github.com/alteredpark/Kumo/tree/main/freshrss/xExtension-KumoStash): Sends starred articles to Karakeep, Linkwarden, Linkding or a webhook, with tags, category destinations, filters, a retry queue, optional star removal and a *Share* button.

### By [@agentoprimus](https://github.com/agentoprimus)

* [Save Article](https://github.com/agentoprimus/freshrss-save-article): Save any web page by its URL, even if you do not subscribe to its site: the readable text is stored as a normal article in a “Saved articles” feed.

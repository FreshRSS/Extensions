'use strict';
/* globals context, Mark */

(function () {
	function wordHighlighter() {
		// The list of articles, and the panel where the global view shows the articles of a feed
		const containers = [document.getElementById('stream'), document.getElementById('panel')].filter((element) => element !== null);
		const configuration = context.extensions?.['Word highlighter']?.configuration ?? {};
		const words = (Array.isArray(configuration.words) ? configuration.words : [])
			.filter((word) => typeof word === 'string').map((word) => word.trim()).filter((word) => word !== '');
		const log = configuration.enable_logs ? (...args) => console.log('WordHighlighter:', ...args) : () => {};
		if (containers.length === 0 || words.length === 0) {
			log(containers.length === 0 ? 'no articles on this page' : 'no words to highlight');
			return;
		}
		if (typeof Mark !== 'function') {
			console.error('WordHighlighter: mark.js is not loaded');
			return;
		}

		const mark = new Mark(containers);
		const options = {
			caseSensitive: !!configuration.case_sensitive,
			separateWordSearch: !!configuration.separate_word_search,
			exclude: configuration.enable_in_article ? ['mark'] : ['mark', 'article *'],
		};
		let timeout = null;
		const observer = new MutationObserver(() => {	// e.g. more articles loaded
			clearTimeout(timeout);
			timeout = setTimeout(highlight, 200);
		});

		function highlight() {
			observer.disconnect();	// Not for the <mark> elements added here
			const start = performance.now();
			mark.mark(words, {
				...options,
				done: (count) => {
					log(`${count} new highlights in ${Math.round(performance.now() - start)} ms`);
					containers.forEach((container) => observer.observe(container, { subtree: true, childList: true }));
				},
			});
		}
		highlight();
	}

	// The configuration comes from the global context of FreshRSS (main.js), and the articles from the DOM:
	// both scripts are loaded async, in any order, and may run before the DOM is loaded.
	function whenDomLoaded() {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', wordHighlighter, { once: true });
		} else {
			wordHighlighter();
		}
	}
	if (typeof context !== 'undefined' && context.extensions) {
		whenDomLoaded();
	} else {
		document.addEventListener('freshrss:globalContextLoaded', whenDomLoaded, { once: true });
	}
})();

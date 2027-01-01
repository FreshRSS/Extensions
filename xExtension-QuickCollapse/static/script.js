/* globals context */

(function () {
	function loadContentIfExpanded() {
		const streamElem = document.getElementById('stream');
		if (streamElem.classList.contains('hide_posts')) {
			return;
		}
		// Newer versions of FreshRSS keep the content of collapsed articles in a <template> until they are opened
		if (typeof window.show_article_content === 'function') {
			streamElem.querySelectorAll(':scope > .flux').forEach(flux => window.show_article_content(flux));
		}
		// Older versions of FreshRSS render collapsed articles with lazy-loaded media, which must be loaded once expanded
		if (context.does_lazyload && typeof window.loadLazyImages === 'function') {
			window.loadLazyImages(streamElem);
		}
	}

	function toggleCollapse() {
		const streamElem = document.getElementById('stream');
		const toggleElem = document.getElementById('toggle-collapse');
		const wasCollapsed = streamElem.classList.contains('hide_posts');

		if (wasCollapsed) {
			streamElem.classList.remove('hide_posts');
			toggleElem.classList.remove('collapsed');
		} else {
			streamElem.classList.add('hide_posts');
			toggleElem.classList.add('collapsed');
			// Put the content of the collapsed articles back into their <template> (newer versions of FreshRSS)
			if (typeof window.hide_article_content === 'function') {
				streamElem.querySelectorAll(':scope > .flux').forEach(flux => window.hide_article_content(flux));
			}
		}

		loadContentIfExpanded();
	}

	function syncWithContext() {
		if (!window.context) {
			// The variables might not be available yet, so we need to wait for them.
			return setTimeout(syncWithContext, 10);
		}

		const toggleElem = document.getElementById('toggle-collapse');
		toggleElem.title = context.extensions.quick_collapse.i18n.toggle_collapse;
		toggleElem.innerHTML = `<img class="icon uncollapse" src="${context.extensions.quick_collapse.icon_url_out}" alt="↕" />`;
		toggleElem.innerHTML += `<img class="icon collapse" src="${context.extensions.quick_collapse.icon_url_in}" alt="✖" />`;

		if (context.hide_posts) {
			toggleElem.classList.add('collapsed');
		}
	}

	const streamElem = document.getElementById('stream');
	if (!streamElem || !streamElem.classList.contains('normal')) {
		// The button should be enabled only on "normal" view
		return;
	}

	// create the new button
	const toggleElem = document.createElement('button');
	toggleElem.id = 'toggle-collapse';
	toggleElem.classList.add('btn');
	toggleElem.addEventListener('click', toggleCollapse);

	// articles loaded afterwards (e.g. when scrolling down) are rendered collapsed as well
	document.body.addEventListener('freshrss:load-more', loadContentIfExpanded);

	// replace the "order" button by a stick containing the order and the
	// collapse buttons
	const orderElem = document.getElementById('toggle-order');

	const stickElem = document.createElement('div');
	stickElem.classList.add('stick');

	orderElem.parentNode.insertBefore(stickElem, orderElem);
	stickElem.appendChild(orderElem);
	stickElem.appendChild(toggleElem);

	// synchronizes the collapse button with dynamic vars passed via the
	// backend (async mode).
	syncWithContext();
}());

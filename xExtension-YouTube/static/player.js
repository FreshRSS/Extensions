'use strict';

/* globals context, badAjax */

// Show the elements that need JavaScript, e.g. the buttons of the question about the address of FreshRSS
document.documentElement.classList.add('yt-js');

// Whether the player of this host may receive the address of FreshRSS, which the YouTube players need to play videos
function ytReferrerAllowed(hostname) {
	// Before FreshRSS 1.29, there is no allowlist, and the players embedded by the server always receive it
	return context.send_referrer_allowlist === undefined || context.send_referrer_allowlist.includes(hostname);
}

// The <template> of the player that precedes a preview, if the player can be loaded
function ytTemplateOf(preview) {
	const previous = preview.previousElementSibling;
	return previous !== null && previous.matches('template.yt-player-template') ? previous : null;
}

// Replace the preview of a video by its player, from the <template> rendered by `extension.php`
function ytLoadPlayer(preview, template, autoplay, focus) {
	// Not loaded until inserted in the page
	const iframe = document.importNode(template.content, true).querySelector('iframe');
	if (autoplay) {
		const src = new URL(iframe.src);
		src.searchParams.set('autoplay', '1');
		iframe.src = src.href;
		iframe.allow = 'autoplay';	// Start the video, as it has just been clicked
	}
	// Only send the origin of FreshRSS to the sites allowed in its privacy settings:
	// the template has `referrerpolicy` if the host was allowed when the page was rendered, and “Yes” may have allowed it since
	if (!iframe.hasAttribute('referrerpolicy') && ytReferrerAllowed(new URL(iframe.src).hostname)) {
		iframe.referrerPolicy = 'strict-origin-when-cross-origin';
	}
	template.remove();
	preview.replaceWith(iframe);
	if (focus) {
		iframe.focus();	// Keep the keyboard focus where it was, instead of going back to the top of the page
	}
}

// The question about the address of FreshRSS that follows a preview, if any
function ytPromptOf(preview) {
	const next = preview.nextElementSibling;
	return next !== null && next.matches('.yt-referrer-prompt') ? next : null;
}

// The preview that precedes a question about the address of FreshRSS, if any
function ytPreviewOf(prompt) {
	const previous = prompt.previousElementSibling;
	return previous !== null && previous.matches('a.yt-player-preview') ? previous : null;
}

// Remove a question once answered: load the player if allowed and if the question was displayed in place of the player,
// otherwise show the preview, which links to the video
function ytSettlePrompt(prompt, allowed, answered) {
	const preview = ytPreviewOf(prompt);
	const displayed = !prompt.hidden;
	const autoplay = prompt.dataset.ytAutoplay === '1';
	prompt.remove();
	if (preview === null) {
		return;
	}
	const template = ytTemplateOf(preview);
	if (allowed && displayed && template !== null) {
		ytLoadPlayer(preview, template, autoplay, answered);
	} else {
		if (!allowed) {
			template?.remove();	// The player would not play: the preview now only opens the video on YouTube
		}
		preview.hidden = false;
		if (answered) {
			preview.focus();
		}
	}
}

// Whether “No” was answered on this page
let ytAnsweredNo = false;

function ytAnswerPrompt(prompt, allow) {
	const host = prompt.dataset.ytReferrerHost;
	const preview = ytPreviewOf(prompt);
	if (!allow && prompt.dataset.ytAutoplay === '1' && preview !== null) {
		// The preview was clicked to watch the video: open it on YouTube now, while the click allows opening a tab
		window.open(preview.href, '_blank', 'noreferrer');
	}

	const buttons = prompt.querySelectorAll('button');
	buttons.forEach(button => { button.disabled = true; });
	fetch(prompt.dataset.ytReferrerUrl, {
		method: 'POST',
		headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
		body: new URLSearchParams({ _csrf: context.csrf, yt_referrer_answer: allow ? 'yes' : 'no' }),
	}).then(response => {
		if (!response.ok) {
			throw new Error(response.statusText);
		}
		return response.json();
	}).then(json => {
		if (Array.isArray(json.send_referrer_allowlist)) {
			context.send_referrer_allowlist = json.send_referrer_allowlist;
		}
		ytAnsweredNo ||= !allow;
		// The answer applies to all the articles of the page
		for (const other of document.querySelectorAll('.yt-referrer-prompt')) {
			if (!allow || other.dataset.ytReferrerHost === host) {
				ytSettlePrompt(other, allow, other === prompt);
			}
		}
	}).catch(() => {
		buttons.forEach(button => { button.disabled = false; });
		badAjax(false);
	});
}

// Apply an answer to the questions of an article opened afterwards, which were not in the page when it was answered:
// newer versions of FreshRSS keep the content of collapsed articles in a <template> until they are opened
document.addEventListener('freshrss:openArticle', function (ev) {
	for (const prompt of ev.target.querySelectorAll('.yt-referrer-prompt')) {
		if (ytAnsweredNo || ytReferrerAllowed(prompt.dataset.ytReferrerHost)) {
			ytSettlePrompt(prompt, !ytAnsweredNo, false);
		}
	}
});

document.addEventListener('click', function (ev) {
	const button = ev.target.closest('.yt-referrer-prompt button[data-yt-referrer-answer]');
	if (button !== null) {
		ytAnswerPrompt(button.closest('.yt-referrer-prompt'), button.dataset.ytReferrerAnswer === 'yes');
		return;
	}

	if (ev.button !== 0 || ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.altKey) {
		return;	// Keep the default behaviour of the link, e.g. to open the video in a new tab
	}
	// Replace the preview of a video by its player once clicked, so that the player is only loaded when the user wants to watch the video
	const preview = ev.target.closest('a.yt-player-preview');
	if (preview === null) {
		return;
	}
	const template = ytTemplateOf(preview);
	if (template === null) {
		return;	// No player, e.g. as “No” was answered: open the video on YouTube
	}
	ev.preventDefault();
	const prompt = ytPromptOf(preview);
	if (prompt !== null) {
		// The player is not allowed to see the address of FreshRSS yet: ask whether to allow it, in place of the player
		preview.hidden = true;
		prompt.hidden = false;
		prompt.dataset.ytAutoplay = '1';
		prompt.querySelector('button, a').focus();
		return;
	}
	ytLoadPlayer(preview, template, true, document.activeElement === preview);
});

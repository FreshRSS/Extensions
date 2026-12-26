(function reading_time() {
	'use strict';

	const reading_time = {
		flux_list: null,
		flux: null,
		textContent: null,
		count: null,
		read_time: null,
		reading_time: null,

		init: function () {
			const flux_list = document.querySelectorAll('[id^="flux_"]');
			const speed = window.context.extensions.reading_time_speed;
			const metrics = window.context.extensions.reading_time_metrics;
			const language = window.context.i18n.language;

			for (let i = 0; i < flux_list.length; i++) {
				if ('readingTime' in flux_list[i].dataset) {
					continue;
				}

				reading_time.flux = flux_list[i];

				if (reading_time.is_youtube_video(flux_list[i])) {
					// YouTube feeds provide only the description of the video, which says nothing about how long it takes to watch it
					reading_time.reading_time = '';
				} else {
					if (metrics == 'letters') {
						reading_time.count = reading_time.flux_letters_count(flux_list[i], language);
					} else {  // words
						reading_time.count = reading_time.flux_words_count(flux_list[i]);
					}
					reading_time.reading_time = reading_time.calc_read_time(reading_time.count, speed);
				}

				flux_list[i].dataset.readingTime = reading_time.reading_time;

				const li = document.createElement('li');
				li.setAttribute('class', 'item date');
				li.style.width = '40px';
				li.style.overflow = 'hidden';
				li.style.textAlign = 'right';
				li.style.display = 'table-cell';
				if (reading_time.reading_time !== '') {  // Keep the empty cell of videos, to align the columns of the articles
					li.textContent = reading_time.reading_time + '\u2009m';
				}

				const ul = document.querySelector('#' + reading_time.flux.id + ' ul.horizontal-list');
				ul.insertBefore(li, ul.children[ul.children.length - 1]);
			}
		},

		is_youtube_video: function is_youtube_video(flux) {
			// `data-link` is only available since FreshRSS 1.28
			const link = flux.dataset.link || flux.querySelector('.flux_content .go_website')?.getAttribute('href') || '';
			return /^https?:\/\/(?:(?:(?:www|m|music)\.)?youtube\.com\/(?:watch\?|shorts\/|live\/)|youtu\.be\/)/i.test(link);
		},

		// The text of the article itself (not the header, not the bottom line)
		content_text: function content_text(flux) {
			const content = flux.querySelector('.flux_content .content');
			const template = content.querySelector('template.text_template');
			if (template === null || typeof window.article_content_fragment !== 'function') {
				return content.textContent;
			}
			// Newer versions of FreshRSS keep the content of a collapsed article in a <template> until it is opened
			return content.textContent + ' ' + window.article_content_fragment(template).textContent;
		},

		flux_words_count: function flux_words_count(flux) {
			reading_time.textContent = reading_time.content_text(flux);

			// count the sequences of non-white-space characters, as words can be separated by any white-space (e.g. new lines, tabs)
			return (reading_time.textContent.match(/\S+/g) || []).length;
		},

		flux_letters_count: function flux_letters_count(flux, language) {
			const segmenter = new Intl.Segmenter(language, { granularity: 'grapheme' });

			reading_time.textContent = reading_time.content_text(flux);

			// clean the text by removing excessive whitespace
			reading_time.textContent = reading_time.textContent.replace(/\s/gi, ''); // exclude white-space

			return [...segmenter.segment(reading_time.textContent)].length;
		},

		calc_read_time: function calc_read_time(count, speed) {
			reading_time.read_time = Math.round(count / speed);

			if (reading_time.read_time === 0) {
				reading_time.read_time = '<1';
			}

			return reading_time.read_time;
		},
	};

	function add_load_more_listener() {
		reading_time.init();
		document.body.addEventListener('freshrss:load-more', function (e) {
			reading_time.init();
		});

		if (window.console) {
			console.log('ReadingTime init done.');
		}
	}

	if (typeof window.context !== 'undefined' && typeof window.context.extensions !== 'undefined') {
		add_load_more_listener();
	} else {
		document.addEventListener('freshrss:globalContextLoaded', add_load_more_listener, false);
	}
}());

/**
 * Convoy radio — native audio + optional HLS.js attach.
 */
(function () {
	'use strict';

	function attachHls(audio, src) {
		if (!audio || !src) {
			return;
		}

		if (audio.canPlayType('application/vnd.apple.mpegurl')) {
			audio.src = src;
			return;
		}

		if (typeof Hls !== 'undefined' && Hls.isSupported()) {
			var hls = new Hls({ enableWorker: true });
			hls.loadSource(src);
			hls.attachMedia(audio);
			return;
		}

		audio.src = src;
	}

	function initPlayer(root) {
		var audio = root.querySelector('audio');
		if (!audio) {
			return;
		}

		var src = audio.getAttribute('data-waj-audio-src') || '';
		if (!src) {
			return;
		}

		if (root.getAttribute('data-waj-hls') === '1') {
			attachHls(audio, src);
		} else if (!audio.getAttribute('src')) {
			audio.src = src;
		}
	}

	function boot() {
		document.querySelectorAll('[data-waj-audio-player]').forEach(initPlayer);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();

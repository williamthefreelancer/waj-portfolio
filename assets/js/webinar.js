(() => {
	const cfg = window.wajPortfolioWebinar || {};
	const ajaxUrl = cfg.ajaxUrl || '';
	const nonce = cfg.nonce || '';
	const i18n = cfg.i18n || {};

	const Livekit = window.LivekitClient || window.LiveKit || null;

	const setStatus = (el, message, ok) => {
		if (!(el instanceof HTMLElement)) {
			return;
		}
		el.hidden = false;
		el.textContent = message;
		el.classList.toggle('is-ok', ok === true);
		el.classList.toggle('is-err', ok === false);
	};

	const initRegisterForms = () => {
		document.querySelectorAll('[data-waj-webinar-form]').forEach((form) => {
			if (!(form instanceof HTMLFormElement) || form.dataset.ready === '1') {
				return;
			}
			form.dataset.ready = '1';
			const shell = form.closest('[data-waj-webinar]');
			const webinarId = shell instanceof HTMLElement ? shell.dataset.webinarId : '';
			const status = form.querySelector('[data-waj-webinar-status]');

			form.addEventListener('submit', async (event) => {
				event.preventDefault();
				const body = new FormData(form);
				body.set('action', 'waj_webinar_register');
				body.set('nonce', nonce);
				body.set('webinar_id', webinarId || '');

				try {
					const res = await fetch(ajaxUrl, { method: 'POST', body, credentials: 'same-origin' });
					const json = await res.json();
					if (!json?.success) {
						setStatus(status, json?.data?.message || 'Registration failed.', false);
						return;
					}
					setStatus(status, json.data.message || 'Registered.', true);
					if (json.data.join_url) {
						const a = document.createElement('a');
						a.href = json.data.join_url;
						a.textContent = 'Open your join link';
						a.className = 'waj-calendar__join';
						form.appendChild(a);
					}
				} catch (err) {
					setStatus(status, 'Registration failed.', false);
				}
			});
		});
	};

	const attachTrack = (container, track, identity) => {
		if (!(container instanceof HTMLElement) || !track) {
			return;
		}
		let wrap = container.querySelector(`[data-identity="${CSS.escape(identity)}"]`);
		if (!(wrap instanceof HTMLElement)) {
			wrap = document.createElement('div');
			wrap.className = 'waj-room-tile';
			wrap.dataset.identity = identity;
			const label = document.createElement('span');
			label.className = 'waj-room-tile__name';
			label.textContent = identity;
			wrap.appendChild(label);
			container.appendChild(wrap);
		}
		const el = track.attach();
		el.className = 'waj-room-tile__media';
		wrap.appendChild(el);
	};

	const detachTrack = (container, track, identity) => {
		if (!(container instanceof HTMLElement) || !track) {
			return;
		}
		track.detach().forEach((el) => el.remove());
		const wrap = container.querySelector(`[data-identity="${CSS.escape(identity)}"]`);
		if (wrap instanceof HTMLElement && !wrap.querySelector('video, audio')) {
			wrap.remove();
		}
	};

	const initRoom = (shell) => {
		if (!(shell instanceof HTMLElement) || shell.dataset.roomReady === '1') {
			return;
		}
		shell.dataset.roomReady = '1';

		const joinBox = shell.querySelector('[data-waj-room-join]');
		const stage = shell.querySelector('[data-waj-room-stage]');
		const videos = shell.querySelector('[data-waj-room-videos]');
		const status = shell.querySelector('[data-waj-room-status]');
		const enterBtn = shell.querySelector('[data-waj-room-enter]');
		const nameInput = shell.querySelector('[data-waj-room-name]');
		const pinInput = shell.querySelector('[data-waj-room-pin]');
		const chatLog = shell.querySelector('[data-waj-room-chat-log]');
		const chatForm = shell.querySelector('[data-waj-room-chat-form]');
		const chatInput = shell.querySelector('[data-waj-room-chat-input]');

		const webinarShell = shell.closest('[data-waj-webinar]');
		const webinarId = webinarShell instanceof HTMLElement ? webinarShell.dataset.webinarId : '';
		const roomName = shell.dataset.room || (webinarShell instanceof HTMLElement ? webinarShell.dataset.room : '') || '';
		const bookingId = shell.dataset.bookingId || '';
		const wantHost = shell.dataset.wantHost === '1';

		let room = null;
		let localAudio = null;
		let localVideo = null;
		let canPublish = false;

		const appendChat = (who, text) => {
			if (!(chatLog instanceof HTMLElement)) {
				return;
			}
			const li = document.createElement('li');
			li.innerHTML = `<strong>${who}</strong> ${text}`;
			chatLog.appendChild(li);
			chatLog.scrollTop = chatLog.scrollHeight;
		};

		const leave = async () => {
			if (room) {
				await room.disconnect();
				room = null;
			}
			if (videos instanceof HTMLElement) {
				videos.innerHTML = '';
			}
			if (stage instanceof HTMLElement) {
				stage.hidden = true;
			}
			if (joinBox instanceof HTMLElement) {
				joinBox.hidden = false;
			}
		};

		const enter = async () => {
			if (!Livekit || typeof Livekit.Room !== 'function') {
				setStatus(status, 'LiveKit client failed to load.', false);
				return;
			}
			const displayName = nameInput instanceof HTMLInputElement ? nameInput.value.trim() : '';
			if (!displayName) {
				setStatus(status, 'Enter a display name.', false);
				return;
			}
			const hostPin = pinInput instanceof HTMLInputElement ? pinInput.value.trim() : '';
			setStatus(status, i18n.connecting || 'Connecting…', true);

			const body = new FormData();
			body.set('action', 'waj_livekit_token');
			body.set('nonce', nonce);
			body.set('room', roomName);
			body.set('name', displayName);
			body.set('identity', displayName.replace(/\s+/g, '-').toLowerCase() + '-' + Math.random().toString(36).slice(2, 7));
			if (webinarId) {
				body.set('webinar_id', webinarId);
			}
			if (bookingId) {
				body.set('booking_id', bookingId);
			}
			if (wantHost || hostPin) {
				body.set('host', '1');
			}
			if (hostPin) {
				body.set('host_pin', hostPin);
			}

			try {
				const res = await fetch(ajaxUrl, { method: 'POST', body, credentials: 'same-origin' });
				const json = await res.json();
				if (!json?.success) {
					setStatus(status, json?.data?.message || i18n.error || 'Join failed.', false);
					return;
				}

				canPublish = !!json.data.canPublish;
				const url = json.data.url || cfg.livekitUrl;
				const token = json.data.token;
				room = new Livekit.Room({ adaptiveStream: true, dynacast: true });

				room.on(Livekit.RoomEvent.TrackSubscribed, (track, _pub, participant) => {
					attachTrack(videos, track, participant.identity);
				});
				room.on(Livekit.RoomEvent.TrackUnsubscribed, (track, _pub, participant) => {
					detachTrack(videos, track, participant.identity);
				});
				room.on(Livekit.RoomEvent.DataReceived, (payload, participant) => {
					try {
						const msg = JSON.parse(new TextDecoder().decode(payload));
						appendChat(participant?.name || participant?.identity || 'Guest', msg.text || '');
					} catch (e) {
						/* ignore */
					}
				});
				room.on(Livekit.RoomEvent.Disconnected, () => {
					setStatus(status, 'Disconnected.', false);
				});

				await room.connect(url, token);

				if (canPublish) {
					localAudio = await Livekit.createLocalAudioTrack();
					localVideo = await Livekit.createLocalVideoTrack({ resolution: Livekit.VideoPresets.h720.resolution });
					await room.localParticipant.publishTrack(localAudio);
					await room.localParticipant.publishTrack(localVideo);
					attachTrack(videos, localVideo, room.localParticipant.identity);
				}

				if (joinBox instanceof HTMLElement) {
					joinBox.hidden = true;
				}
				if (stage instanceof HTMLElement) {
					stage.hidden = false;
				}
				setStatus(status, i18n.live || 'You are in the room', true);
			} catch (err) {
				setStatus(status, i18n.error || 'Could not join.', false);
			}
		};

		if (enterBtn instanceof HTMLButtonElement) {
			enterBtn.addEventListener('click', enter);
		}

		const micBtn = shell.querySelector('[data-waj-room-mic]');
		const camBtn = shell.querySelector('[data-waj-room-cam]');
		const shareBtn = shell.querySelector('[data-waj-room-share]');
		const leaveBtn = shell.querySelector('[data-waj-room-leave]');

		if (micBtn instanceof HTMLButtonElement) {
			micBtn.addEventListener('click', async () => {
				if (!room || !canPublish) {
					return;
				}
				const enabled = room.localParticipant.isMicrophoneEnabled;
				await room.localParticipant.setMicrophoneEnabled(!enabled);
				micBtn.textContent = enabled ? (i18n.muted || 'Mic off') : 'Mic';
			});
		}
		if (camBtn instanceof HTMLButtonElement) {
			camBtn.addEventListener('click', async () => {
				if (!room || !canPublish) {
					return;
				}
				const enabled = room.localParticipant.isCameraEnabled;
				await room.localParticipant.setCameraEnabled(!enabled);
				camBtn.textContent = enabled ? (i18n.cameraOff || 'Camera off') : 'Camera';
			});
		}
		if (shareBtn instanceof HTMLButtonElement) {
			shareBtn.addEventListener('click', async () => {
				if (!room || !canPublish || !Livekit.createLocalScreenTracks) {
					return;
				}
				try {
					const tracks = await Livekit.createLocalScreenTracks({ audio: true });
					for (const track of tracks) {
						await room.localParticipant.publishTrack(track);
						if (track.kind === 'video') {
							attachTrack(videos, track, room.localParticipant.identity + '-screen');
						}
					}
				} catch (e) {
					setStatus(status, 'Screen share blocked or unavailable.', false);
				}
			});
		}
		if (leaveBtn instanceof HTMLButtonElement) {
			leaveBtn.addEventListener('click', leave);
		}

		if (chatForm instanceof HTMLFormElement) {
			chatForm.addEventListener('submit', async (event) => {
				event.preventDefault();
				if (!room || !(chatInput instanceof HTMLInputElement)) {
					return;
				}
				const text = chatInput.value.trim();
				if (!text) {
					return;
				}
				const payload = new TextEncoder().encode(JSON.stringify({ text }));
				await room.localParticipant.publishData(payload, { reliable: true });
				appendChat('You', text);
				chatInput.value = '';
			});
		}
	};

	initRegisterForms();
	document.querySelectorAll('[data-waj-webinar-room]').forEach(initRoom);
})();

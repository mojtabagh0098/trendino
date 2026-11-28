(() => {
	'use strict';

	const cfg = window.tnoStoriesConfig || { ajaxUrl: '', nonce: '', i18n: {} };

	function toFaNumber(num) {
		const map = { 0: '۰', 1: '۱', 2: '۲', 3: '۳', 4: '۴', 5: '۵', 6: '۶', 7: '۷', 8: '۸', 9: '۹' };
		const formatted = Number(num || 0).toLocaleString('en-US');
		return formatted.replace(/\d/g, (d) => map[d] || d);
	}

	function escapeHtml(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	/* ----------------------------------------------------------------------
	   Shared Fullscreen Story Viewer + Comments Overlay DOM (created once)
	   ---------------------------------------------------------------------- */
	let modalRoot = null;
	let commentsRoot = null;
	let state = {
		stories: [],
		index: 0,
		paused: false,
		muted: false,
		rafId: null,
		elapsedMs: 0,
		lastTick: 0,
		likedKeys: new Set(JSON.parse(localStorage.getItem('tno_liked_stories') || '[]')),
		viewedKeys: new Set(JSON.parse(localStorage.getItem('tno_viewed_stories') || '[]')),
		activeWidgetEl: null,
	};

	function buildOverlays() {
		if (modalRoot) return;

		// Fullscreen Story Modal (Image 2)
		modalRoot = document.createElement('div');
		modalRoot.className = 'tno-story-modal';
		modalRoot.dir = 'rtl';
		modalRoot.hidden = true;
		modalRoot.innerHTML = `
			<button type="button" class="tno-story-modal__close" data-st-close aria-label="بستن">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
			</button>
			<div class="tno-story-stage">
				<button type="button" class="tno-story-preview tno-story-preview--prev" data-st-prev-card aria-label="استوری قبلی"><img></button>
				<button type="button" class="tno-story-nav-btn tno-story-nav-btn--prev" data-st-prev aria-label="قبلی">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><polyline points="9 18 15 12 9 6"/></svg>
				</button>

				<div class="tno-story-active">
					<div class="tno-story-active__media" data-st-media></div>
					<div class="tno-story-bars" data-st-bars></div>

					<div class="tno-story-toolbar">
						<button type="button" class="tno-story-tool-btn" data-st-close aria-label="بستن">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
						</button>
						<button type="button" class="tno-story-tool-btn" data-st-toggle-pause aria-label="توقف یا پخش">
							<svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" data-st-pause-icon><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>
						</button>
						<button type="button" class="tno-story-tool-btn" data-st-toggle-mute aria-label="صدا">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" data-st-mute-icon><path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z"/></svg>
						</button>
					</div>

					<button type="button" class="tno-story-center-play" data-st-center-play hidden aria-label="پخش ویدیو">
						<svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
					</button>

					<div class="tno-story-toast" data-st-toast hidden></div>

					<div class="tno-story-actions">
						<button type="button" class="tno-story-action-btn" data-st-like aria-label="پسندیدن">
							<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
							<span class="tno-story-action-count" data-st-like-count>۰</span>
						</button>

						<button type="button" class="tno-story-action-btn" data-st-open-comments aria-label="مشاهده نظرات">
							<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
							<span class="tno-story-action-count" data-st-comment-count>۰</span>
						</button>

						<button type="button" class="tno-story-action-btn" data-st-share aria-label="اشتراک‌گذاری">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
							<span class="tno-story-action-count" data-st-share-count>۰</span>
						</button>
					</div>

					<div class="tno-story-bottom-info">
						<h3 class="tno-story-active__title" data-st-title></h3>
						<form class="tno-story-comment-form" data-st-comment-form>
							<input type="text" data-st-comment-input placeholder="${escapeHtml(cfg.i18n.commentPlaceholder || 'نظر خود را بنویسید...')}" autocomplete="off">
							<button type="submit" data-st-comment-submit>
								<span>${escapeHtml(cfg.i18n.submitBtn || 'ثبت')}</span>
								<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
							</button>
						</form>
					</div>
				</div>

				<button type="button" class="tno-story-nav-btn tno-story-nav-btn--next" data-st-next aria-label="بعدی">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><polyline points="15 18 9 12 15 6"/></svg>
				</button>
				<button type="button" class="tno-story-preview tno-story-preview--next" data-st-next-card aria-label="استوری بعدی"><img></button>
			</div>
		`;

		// Comments Drawer Modal (Image 3)
		commentsRoot = document.createElement('div');
		commentsRoot.className = 'tno-story-comments-modal';
		commentsRoot.dir = 'rtl';
		commentsRoot.hidden = true;
		commentsRoot.innerHTML = `
			<button type="button" class="tno-story-comments__close" data-st-comments-close aria-label="بستن نظرات">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
			</button>
			<div class="tno-story-comments__scroll" data-st-comments-list></div>
		`;

		document.body.appendChild(modalRoot);
		document.body.appendChild(commentsRoot);
		bindOverlayEvents();
	}

	function showToast(msg) {
		const toast = modalRoot.querySelector('[data-st-toast]');
		if (!toast) return;
		toast.textContent = msg;
		toast.hidden = false;
		clearTimeout(toast._t);
		toast._t = setTimeout(() => {
			toast.hidden = true;
		}, 1800);
	}

	function stopTimer() {
		if (state.rafId) {
			cancelAnimationFrame(state.rafId);
			state.rafId = null;
		}
	}

	function updatePauseIcon() {
		const icon = modalRoot.querySelector('[data-st-pause-icon]');
		if (!icon) return;
		icon.innerHTML = state.paused
			? '<polygon points="6 4 20 12 6 20 6 4"/>'
			: '<rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/>';
	}

	function updateMuteIcon() {
		const icon = modalRoot.querySelector('[data-st-mute-icon]');
		if (!icon) return;
		icon.innerHTML = state.muted
			? '<path d="M16.5 12c0-1.77-1.02-3.29-2.5-4.03v2.21l2.45 2.45c.03-.2.05-.41.05-.63zm2.5 0c0 .94-.2 1.82-.54 2.64l1.51 1.51C20.63 14.91 21 13.5 21 12c0-4.28-2.99-7.86-7-8.77v2.06c2.89.86 5 3.54 5 6.71zM4.27 3L3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25c-.67.52-1.42.93-2.25 1.18v2.06c1.38-.31 2.63-.95 3.69-1.81L19.73 21 21 19.73l-9-9L4.27 3zM12 4L9.91 6.09 12 8.18V4z"/>'
			: '<path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z"/>';
	}

	function syncProgressBars(percent) {
		const fills = modalRoot.querySelectorAll('.tno-story-bar__fill');
		fills.forEach((fill, idx) => {
			if (idx < state.index) {
				fill.style.width = '100%';
			} else if (idx === state.index) {
				fill.style.width = Math.min(100, Math.max(0, percent)) + '%';
			} else {
				fill.style.width = '0%';
			}
		});
	}

	function startTimer(durationMs) {
		stopTimer();
		state.lastTick = performance.now();

		const tick = (now) => {
			if (modalRoot.hidden) return;
			if (!state.paused) {
				const current = state.stories[state.index];
				const videoEl = modalRoot.querySelector('.tno-story-active__video');
				if (current && current.mediaType === 'video' && videoEl && videoEl.duration > 0) {
					const pct = (videoEl.currentTime / videoEl.duration) * 100;
					syncProgressBars(pct);
				} else {
					state.elapsedMs += (now - state.lastTick);
					const pct = (state.elapsedMs / durationMs) * 100;
					syncProgressBars(pct);
					if (state.elapsedMs >= durationMs) {
						nextStory();
						return;
					}
				}
			}
			state.lastTick = now;
			state.rafId = requestAnimationFrame(tick);
		};

		state.rafId = requestAnimationFrame(tick);
	}

	function renderStory(index) {
		if (!state.stories.length) return;
		state.index = index;
		state.elapsedMs = 0;
		state.paused = false;
		updatePauseIcon();

		const story = state.stories[index];
		state.viewedKeys.add(story.key);
		localStorage.setItem('tno_viewed_stories', JSON.stringify(Array.from(state.viewedKeys)));

		if (state.activeWidgetEl) {
			state.activeWidgetEl.querySelectorAll('.tno-story-item').forEach((el, idx) => {
				el.classList.toggle('is-active', idx === index);
				const stObj = state.stories[idx];
				if (stObj && state.viewedKeys.has(stObj.key)) {
					el.classList.add('is-viewed');
				}
			});
		}

		// Progress segments
		const barsWrap = modalRoot.querySelector('[data-st-bars]');
		barsWrap.innerHTML = state.stories
			.map(() => '<div class="tno-story-bar"><div class="tno-story-bar__fill"></div></div>')
			.join('');
		syncProgressBars(0);

		// Media
		const mediaWrap = modalRoot.querySelector('[data-st-media]');
		const playOverlay = modalRoot.querySelector('[data-st-center-play]');
		const muteBtn = modalRoot.querySelector('[data-st-toggle-mute]');
		mediaWrap.innerHTML = '';

		if (story.mediaType === 'video' && story.video) {
			const vid = document.createElement('video');
			vid.className = 'tno-story-active__video';
			vid.src = story.video;
			vid.poster = story.image || story.thumb || '';
			vid.playsInline = true;
			vid.muted = state.muted;
			vid.autoplay = true;
			mediaWrap.appendChild(vid);

			muteBtn.hidden = false;
			playOverlay.hidden = true;

			vid.addEventListener('ended', nextStory);
			vid.play().catch(() => {
				state.paused = true;
				updatePauseIcon();
				playOverlay.hidden = false;
			});
		} else {
			const img = document.createElement('img');
			img.className = 'tno-story-active__img';
			img.src = story.image || story.thumb || '';
			img.alt = story.title || '';
			mediaWrap.appendChild(img);

			muteBtn.hidden = true;
			playOverlay.hidden = true;
		}

		// Title & Engagement Counts
		modalRoot.querySelector('[data-st-title]').textContent = story.title || '';
		const likeBtn = modalRoot.querySelector('[data-st-like]');
		likeBtn.classList.toggle('is-liked', state.likedKeys.has(story.key));
		modalRoot.querySelector('[data-st-like-count]').textContent = toFaNumber(story.likes || 0);
		modalRoot.querySelector('[data-st-comment-count]').textContent = toFaNumber((story.comments || []).length);
		modalRoot.querySelector('[data-st-share-count]').textContent = toFaNumber(story.shares || 0);

		// Side Preview Cards
		const prevStory = state.stories[index - 1] || null;
		const nextSt = state.stories[index + 1] || null;
		const prevCard = modalRoot.querySelector('[data-st-prev-card]');
		const nextCard = modalRoot.querySelector('[data-st-next-card]');
		const prevNav = modalRoot.querySelector('[data-st-prev]');
		const nextNav = modalRoot.querySelector('[data-st-next]');

		if (prevStory) {
			prevCard.classList.remove('is-empty');
			prevCard.querySelector('img').src = prevStory.image || prevStory.thumb;
			prevNav.disabled = false;
		} else {
			prevCard.classList.add('is-empty');
			prevNav.disabled = true;
		}

		if (nextSt) {
			nextCard.classList.remove('is-empty');
			nextCard.querySelector('img').src = nextSt.image || nextSt.thumb;
			nextNav.disabled = false;
		} else {
			nextCard.classList.add('is-empty');
			nextNav.disabled = true;
		}

		startTimer((story.duration || 6) * 1000);
	}

	function openStoryModal(stories, index, widgetEl) {
		buildOverlays();
		state.stories = stories;
		state.activeWidgetEl = widgetEl;
		modalRoot.hidden = false;
		document.body.style.overflow = 'hidden';
		renderStory(index);
	}

	function closeStoryModal() {
		stopTimer();
		const vid = modalRoot ? modalRoot.querySelector('.tno-story-active__video') : null;
		if (vid) vid.pause();
		if (commentsRoot) commentsRoot.hidden = true;
		if (modalRoot) modalRoot.hidden = true;
		document.body.style.overflow = '';
	}

	function prevStory() {
		if (state.index > 0) {
			renderStory(state.index - 1);
		}
	}

	function nextStory() {
		if (state.index < state.stories.length - 1) {
			renderStory(state.index + 1);
		} else {
			closeStoryModal();
		}
	}

	function togglePause(forcePaused) {
		state.paused = typeof forcePaused === 'boolean' ? forcePaused : !state.paused;
		updatePauseIcon();
		const vid = modalRoot.querySelector('.tno-story-active__video');
		const playOverlay = modalRoot.querySelector('[data-st-center-play]');
		if (vid) {
			if (state.paused) {
				vid.pause();
				playOverlay.hidden = false;
			} else {
				vid.play().catch(() => {});
				playOverlay.hidden = true;
			}
		}
	}

	function openCommentsDrawer() {
		const story = state.stories[state.index];
		if (!story) return;

		togglePause(true);
		const listEl = commentsRoot.querySelector('[data-st-comments-list]');
		const comments = story.comments || [];

		if (comments.length === 0) {
			listEl.innerHTML = `<div class="tno-story-comments__empty">${escapeHtml(cfg.i18n.emptyComments || 'هنوز دیدگاهی ثبت نشده است.')}</div>`;
		} else {
			listEl.innerHTML = comments
				.map(
					(c) => `
					<article class="tno-story-comment-card">
						<header class="tno-story-comment-card__head">
							<span class="tno-story-comment-card__avatar" aria-hidden="true">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
							</span>
							<div class="tno-story-comment-card__meta">
								<strong class="tno-story-comment-card__author">${escapeHtml(c.author || 'کاربر ترندینو')}</strong>
								${c.date ? `<span class="tno-story-comment-card__date">${escapeHtml(c.date)}</span>` : ''}
							</div>
						</header>
						<p class="tno-story-comment-card__text">${escapeHtml(c.text || '')}</p>
					</article>`
				)
				.join('');
		}

		commentsRoot.hidden = false;
	}

	function closeCommentsDrawer() {
		commentsRoot.hidden = true;
		togglePause(false);
	}

	async function sendEngage(op, extra = {}) {
		const story = state.stories[state.index];
		if (!story || !cfg.ajaxUrl) return null;
		const body = new URLSearchParams({
			action: 'tno_story_interact',
			nonce: cfg.nonce,
			story_key: story.key,
			op,
			...extra,
		});
		const res = await fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString(),
		});
		return res.json();
	}

	function bindOverlayEvents() {
		modalRoot.addEventListener('click', async (e) => {
			if (e.target === modalRoot || e.target.closest('[data-st-close]')) {
				closeStoryModal();
				return;
			}
			if (e.target.closest('[data-st-prev]') || e.target.closest('[data-st-prev-card]')) {
				prevStory();
				return;
			}
			if (e.target.closest('[data-st-next]') || e.target.closest('[data-st-next-card]')) {
				nextStory();
				return;
			}
			if (e.target.closest('[data-st-toggle-pause]') || e.target.closest('[data-st-center-play]')) {
				togglePause();
				return;
			}
			if (e.target.closest('[data-st-toggle-mute]')) {
				state.muted = !state.muted;
				const vid = modalRoot.querySelector('.tno-story-active__video');
				if (vid) vid.muted = state.muted;
				updateMuteIcon();
				return;
			}
			if (e.target.closest('[data-st-open-comments]')) {
				openCommentsDrawer();
				return;
			}
			if (e.target.closest('[data-st-like]')) {
				const story = state.stories[state.index];
				if (!story) return;
				const alreadyLiked = state.likedKeys.has(story.key);
				const delta = alreadyLiked ? -1 : 1;
				if (alreadyLiked) {
					state.likedKeys.delete(story.key);
				} else {
					state.likedKeys.add(story.key);
				}
				localStorage.setItem('tno_liked_stories', JSON.stringify(Array.from(state.likedKeys)));
				story.likes = Math.max(0, (story.likes || 0) + delta);
				modalRoot.querySelector('[data-st-like]').classList.toggle('is-liked', !alreadyLiked);
				modalRoot.querySelector('[data-st-like-count]').textContent = toFaNumber(story.likes);
				sendEngage('like', { delta: String(delta) }).catch(() => {});
				return;
			}
			if (e.target.closest('[data-st-share]')) {
				const story = state.stories[state.index];
				if (!story) return;
				const shareUrl = story.link || window.location.href;
				try {
					if (navigator.share) {
						await navigator.share({ title: story.title, url: shareUrl });
					} else if (navigator.clipboard) {
						await navigator.clipboard.writeText(shareUrl);
					}
					showToast(cfg.i18n.linkCopied || 'لینک کپی شد');
				} catch (_) {
					// Ignore user cancel
				}
				story.shares = (story.shares || 0) + 1;
				modalRoot.querySelector('[data-st-share-count]').textContent = toFaNumber(story.shares);
				sendEngage('share').catch(() => {});
			}
		});

		const commentInput = modalRoot.querySelector('[data-st-comment-input]');
		commentInput.addEventListener('focus', () => togglePause(true));
		commentInput.addEventListener('blur', () => {
			if (commentsRoot.hidden && !modalRoot.hidden) togglePause(false);
		});

		modalRoot.querySelector('[data-st-comment-form]').addEventListener('submit', async (e) => {
			e.preventDefault();
			const text = commentInput.value.trim();
			if (text.length < 2) return;

			const story = state.stories[state.index];
			if (!story) return;

			const submitBtn = modalRoot.querySelector('[data-st-comment-submit]');
			submitBtn.disabled = true;
			try {
				const res = await sendEngage('comment', { comment: text });
				const commentObj = res?.success && res.data?.comment
					? res.data.comment
					: { author: 'شما', date: 'هم‌اکنون', text };

				story.comments = [commentObj, ...(story.comments || [])];
				modalRoot.querySelector('[data-st-comment-count]').textContent = toFaNumber(story.comments.length);
				commentInput.value = '';
				commentInput.blur();
				showToast(cfg.i18n.commentSaved || 'نظر شما ثبت شد');
			} finally {
				submitBtn.disabled = false;
			}
		});

		commentsRoot.addEventListener('click', (e) => {
			if (e.target === commentsRoot || e.target.closest('[data-st-comments-close]')) {
				closeCommentsDrawer();
			}
		});

		document.addEventListener('keydown', (e) => {
			if (!modalRoot || modalRoot.hidden) return;
			if (!commentsRoot.hidden) {
				if (e.key === 'Escape') closeCommentsDrawer();
				return;
			}
			if (document.activeElement === commentInput) return;
			if (e.key === 'Escape') closeStoryModal();
			if (e.key === 'ArrowLeft') nextStory();
			if (e.key === 'ArrowRight') prevStory();
			if (e.key === ' ') {
				e.preventDefault();
				togglePause();
			}
		});
	}

	/* ----------------------------------------------------------------------
	   Initialize Stories Carousel Widgets
	   ---------------------------------------------------------------------- */
	function initStoriesWidgets(root) {
		const widgets = (root || document).querySelectorAll('[data-tno-stories-widget]');
		widgets.forEach((widget) => {
			if (widget.dataset.tnoStoriesInit === '1') return;
			widget.dataset.tnoStoriesInit = '1';

			const jsonEl = widget.querySelector('.tno-stories-json');
			let stories = [];
			try {
				stories = jsonEl ? JSON.parse(jsonEl.textContent) : [];
			} catch (_) {
				stories = [];
			}

			// Mark previously viewed rings
			widget.querySelectorAll('.tno-story-item').forEach((btn, idx) => {
				if (stories[idx] && state.viewedKeys.has(stories[idx].key)) {
					btn.classList.add('is-viewed');
				}
			});

			// Drag-to-scroll horizontal slider on desktop
			const viewport = widget.querySelector('[data-stories-viewport]');
			let isDown = false;
			let startX = 0;
			let scrollStart = 0;
			let moved = false;

			if (viewport) {
				viewport.addEventListener('mousedown', (e) => {
					isDown = true;
					moved = false;
					startX = e.pageX - viewport.offsetLeft;
					scrollStart = viewport.scrollLeft;
					viewport.classList.add('is-dragging');
				});

				window.addEventListener('mouseup', () => {
					isDown = false;
					viewport.classList.remove('is-dragging');
				});

				viewport.addEventListener('mousemove', (e) => {
					if (!isDown) return;
					const x = e.pageX - viewport.offsetLeft;
					const walk = x - startX;
					if (Math.abs(walk) > 6) moved = true;
					viewport.scrollLeft = scrollStart - walk;
				});
			}

			widget.addEventListener('click', (e) => {
				if (moved) {
					moved = false;
					return;
				}
				const btn = e.target.closest('[data-open-story]');
				if (!btn) return;
				const idx = Number(btn.dataset.openStory || 0);
				if (stories.length > 0) {
					openStoryModal(stories, idx, widget);
				}
			});
		});
	}

	document.addEventListener('DOMContentLoaded', () => initStoriesWidgets(document));

	function bindElementorStoriesHook() {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/tno_stories.default', ($scope) => {
				initStoriesWidgets($scope[0]);
			});
		}
	}

	bindElementorStoriesHook();
	if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', bindElementorStoriesHook);
	} else {
		window.addEventListener('elementor/frontend/init', bindElementorStoriesHook);
	}
})();

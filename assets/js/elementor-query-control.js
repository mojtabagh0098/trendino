/* Editor side of TNO_Control_Query: searches on the server and keeps the order in which items were picked. */
jQuery(window).on('elementor:init', () => {
	'use strict';

	const { url, nonce } = window.tnoQueryControl;
	const names = {}; // kind => { id: text }

	const ask = (kind, data) => jQuery.post(url, { action: 'tno_query_items', nonce, kind, ...data }).then((answer) => {
		const { results, more } = answer.data;
		names[kind] = names[kind] || {};
		results.forEach(({ id, text }) => { names[kind][id] = text; });
		return { results, pagination: { more } };
	});

	const Base = window.elementor.modules.controls.Select2;

	window.elementor.addControlView('tno_query', Base.extend({
		getSelect2Placeholder() {
			return this.model.get('placeholder') || (this.model.get('multiple') ? 'جستجو و انتخاب ...' : 'انتخاب کنید');
		},

		getSelect2DefaultOptions() {
			const kind = this.model.get('kind');
			return {
				...Base.prototype.getSelect2DefaultOptions.apply(this, arguments),
				ajax: {
					delay: 250,
					transport: ({ data }, done, fail) => {
						const request = ask(kind, { search: data.term || '', page: data.page || 1 });
						request.then(done, fail);
						return request;
					},
				},
				language: {
					searching: () => 'در حال جستجو ...',
					loadingMore: () => 'در حال بارگذاری ...',
					noResults: () => 'چیزی پیدا نشد.',
					errorLoading: () => 'لیست بارگذاری نشد. دوباره تلاش کنید.',
				},
			};
		},

		/* The list holds only what was picked, so it needs an entry for every saved item. */
		applySavedValue() {
			const kind = this.model.get('kind');
			const select = this.ui.select;
			const ids = [].concat(this.getControlValue() || []).map(String).filter(Boolean);
			const known = names[kind] || {};
			const find = (id) => select.find('option').filter((i, el) => el.value === id);
			ids.forEach((id) => {
				find(id).remove();
				select.append(new Option(known[id] || `#${id}`, id));
			});

			Base.prototype.applySavedValue.apply(this, arguments);

			if (!this.tnoBound) {
				this.tnoBound = true;
				// An item that was removed and picked again goes to the end.
				select.on('select2:select', ({ params }) => {
					const option = find(String(params.data.id));
					if (this.model.get('multiple') && option.next().length) select.append(option).trigger('change');
				});
			}

			const missing = ids.filter((id) => !known[id]);
			if (missing.length) {
				ask(kind, { ids: missing.join(',') }).then(() => {
					if (this.isDestroyed) return;
					missing.forEach((id) => {
						names[kind][id] = names[kind][id] || `حذف‌شده (#${id})`;
						// Select2 remembers the text of an option, so the option itself is replaced.
						const old = find(id);
						if (old.length) old.replaceWith(new Option(names[kind][id], id, true, old[0].selected));
					});
					// Redraws the names only; the value stays the same.
					select.trigger('change.select2');
				});
			}
		},
	}));
});

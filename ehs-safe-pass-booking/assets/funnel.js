/* EHS Safe Pass booking funnel: location → date → extras → WooCommerce checkout. No dependencies. */
(function () {
	'use strict';

	var root = document.getElementById('ehs-spb');
	var cfg = window.EHS_SPB || {};
	if (!root || !cfg.ajaxUrl) { return; }

	var data = null;
	var state = { step: 'location', loc: null, course: null, qty: 1, extras: {}, mh: 0, showAll: false, busy: false };
	var PAGE = 10; // dates shown before "Show more dates"

	/* ---------- helpers ---------- */
	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function money(n) {
		var whole = Math.round(n * 100) % 100 === 0;
		return data.currency + (whole ? Math.round(n).toString() : n.toFixed(2));
	}
	function parseDate(ymd) { var p = ymd.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
	function dayLabel(ymd) { return parseDate(ymd).toLocaleDateString('en-IE', { weekday: 'short', day: 'numeric', month: 'short' }); }
	function longLabel(ymd) { return parseDate(ymd).toLocaleDateString('en-IE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }); }
	function monthLabel(ymd) { return parseDate(ymd).toLocaleDateString('en-IE', { month: 'long', year: 'numeric' }); }
	function locLabel(key) { for (var i = 0; i < data.locations.length; i++) { if (data.locations[i].key === key) { return data.locations[i].label; } } return ''; }
	function track(step, extra) {
		window.dataLayer = window.dataLayer || [];
		var e = { event: 'safe_pass_funnel', funnel_step: step, funnel_location: state.loc || '' };
		for (var k in extra || {}) { e[k] = extra[k]; }
		window.dataLayer.push(e);
	}
	function courseById(list, id) { for (var i = 0; i < (list || []).length; i++) { if (list[i].id === id) { return list[i]; } } return null; }
	function badge(c) {
		if (!c.inStock) { return '<span class="ehs-spb__badge ehs-spb__badge--full">Full</span>'; }
		if (c.left !== null && c.left <= 5) { return '<span class="ehs-spb__badge">Only ' + c.left + ' left</span>'; }
		return '';
	}
	function progress(n) {
		var labels = ['Location', 'Date', 'Book'];
		return '<ol class="ehs-spb__progress" aria-label="Booking steps">' + labels.map(function (l, i) {
			return '<li class="' + (i + 1 < n ? 'is-done' : i + 1 === n ? 'is-current' : '') + '"' + (i + 1 === n ? ' aria-current="step"' : '') + '><span>' + (i + 1) + '</span>' + l + '</li>';
		}).join('') + '</ol>';
	}
	function go(step, push) {
		state.step = step;
		if (push !== false) { history.pushState({ spb: step, loc: state.loc, course: state.course }, ''); }
		render();
		var top = root.getBoundingClientRect().top + window.pageYOffset - 10;
		if (window.pageYOffset > top) { window.scrollTo(0, top); }
	}

	/* ---------- steps ---------- */
	function renderLocation() {
		var btns = data.locations.map(function (l) {
			var none = l.count === 0;
			return '<button type="button" class="ehs-spb__loc" data-loc="' + esc(l.key) + '"' + (none ? ' disabled' : '') + '>' +
				'<span class="ehs-spb__loc-name">' + esc(l.label) + '</span>' +
				'<span class="ehs-spb__loc-meta">' + (none ? 'No dates – call us' : l.count + ' date' + (l.count === 1 ? '' : 's')) + '</span>' +
				'<span class="ehs-spb__arrow" aria-hidden="true">›</span></button>';
		}).join('');
		return progress(1) +
			'<h1 class="ehs-spb__title">Book Your SOLAS Safe Pass Course</h1>' +
			'<ul class="ehs-spb__facts"><li>1 day</li><li>All-inclusive fee</li><li>Card valid 4 years</li><li>Free parking</li></ul>' +
			'<h2 class="ehs-spb__h2">Where would you like to do your course?</h2>' +
			'<div class="ehs-spb__locs">' + btns + '</div>' +
			'<p class="ehs-spb__small">Book and pay online any time, day or night. Over 20 years delivering Safe Pass in Ireland.</p>';
	}

	function renderDate() {
		var list = data.courses[state.loc] || [];
		var shown = state.showAll ? list : list.slice(0, PAGE);
		var html = '', month = '';
		shown.forEach(function (c) {
			var m = monthLabel(c.date);
			if (m !== month) { html += '<h3 class="ehs-spb__month">' + esc(m) + '</h3>'; month = m; }
			html += '<button type="button" class="ehs-spb__date' + (c.inStock ? '' : ' is-full') + '" data-course="' + c.id + '"' + (c.inStock ? '' : ' disabled') + '>' +
				'<span class="ehs-spb__date-day">' + esc(dayLabel(c.date)) + '</span>' +
				'<span class="ehs-spb__date-venue">' + esc(c.venue) + '</span>' +
				'<span class="ehs-spb__date-side"><span class="ehs-spb__price">' + money(c.price) + '</span>' + badge(c) + '</span></button>';
		});
		if (!list.length) { html = '<p>No public dates are open in ' + esc(locLabel(state.loc)) + ' right now. Please call us on Dublin 01-905 8899 or Cork 021 206 6006.</p>'; }
		var more = (!state.showAll && list.length > PAGE) ? '<button type="button" class="ehs-spb__more" data-act="more">Show more dates</button>' : '';
		return progress(2) +
			'<button type="button" class="ehs-spb__back" data-act="back">‹ Change location</button>' +
			'<h2 class="ehs-spb__h2">Choose a date in ' + esc(locLabel(state.loc)) + '</h2>' +
			'<p class="ehs-spb__small">Registration 07:45, course 08:00–17:30.</p>' +
			'<div class="ehs-spb__dates">' + html + '</div>' + more;
	}

	function renderBook() {
		var c = courseById(data.courses[state.loc], state.course);
		if (!c) { state.step = 'date'; return renderDate(); }
		if (state.qty > c.max) { state.qty = Math.max(1, c.max); }
		var q = state.qty, total = c.price * q;
		var lines = '<li><span>Safe Pass × ' + q + '</span><span>' + money(c.price * q) + '</span></li>';

		var extras = data.extras.map(function (x) {
			var on = !!state.extras[x.id];
			if (on) { total += x.price * q; lines += '<li><span>' + esc(x.name) + ' × ' + q + '</span><span>' + money(x.price * q) + '</span></li>'; }
			return '<label class="ehs-spb__option' + (on ? ' is-on' : '') + '"><input type="checkbox" data-extra="' + x.id + '"' + (on ? ' checked' : '') + '>' +
				'<span class="ehs-spb__option-text"><strong>' + esc(x.name) + '</strong>' + (x.desc ? '<small>' + esc(x.desc) + '</small>' : '') + '</span>' +
				'<span class="ehs-spb__option-price">+' + money(x.price) + (q > 1 ? ' each' : '') + '</span></label>';
		}).join('');

		var mhList = (data.manualHandling[state.loc] || []).filter(function (m) { return m.inStock && m.max >= q; }).slice(0, 6);
		var mhHtml = '';
		if (mhList.length) {
			var chosen = courseById(mhList, state.mh);
			if (!chosen) { state.mh = 0; }
			if (chosen) { total += chosen.price * q; lines += '<li><span>Manual Handling × ' + q + '</span><span>' + money(chosen.price * q) + '</span></li>'; }
			mhHtml = '<h3 class="ehs-spb__h3">Add Manual Handling training?</h3>' +
				'<p class="ehs-spb__small">Manual Handling course in ' + esc(locLabel(state.loc)) + '. Pick a date or skip.</p>' +
				'<div class="ehs-spb__mh">' +
				'<label class="ehs-spb__option' + (state.mh ? '' : ' is-on') + '"><input type="radio" name="ehs-spb-mh" value="0"' + (state.mh ? '' : ' checked') + '><span class="ehs-spb__option-text"><strong>No thanks</strong></span></label>' +
				mhList.map(function (m) {
					var on = state.mh === m.id;
					return '<label class="ehs-spb__option' + (on ? ' is-on' : '') + '"><input type="radio" name="ehs-spb-mh" value="' + m.id + '"' + (on ? ' checked' : '') + '>' +
						'<span class="ehs-spb__option-text"><strong>' + esc(dayLabel(m.date)) + '</strong><small>' + esc(m.venue) + '</small></span>' +
						'<span class="ehs-spb__option-price">+' + money(m.price) + (q > 1 ? ' each' : '') + '</span></label>';
				}).join('') + '</div>';
		}

		return progress(3) +
			'<button type="button" class="ehs-spb__back" data-act="back">‹ Change date</button>' +
			'<div class="ehs-spb__chosen"><strong>Safe Pass – ' + esc(longLabel(c.date)) + '</strong><span>' + esc(c.venue) + '</span></div>' +
			'<h3 class="ehs-spb__h3">How many people?</h3>' +
			'<div class="ehs-spb__qty"><button type="button" data-act="minus" aria-label="One fewer person"' + (q <= 1 ? ' disabled' : '') + '>−</button>' +
			'<output aria-live="polite">' + q + '</output>' +
			'<button type="button" data-act="plus" aria-label="One more person"' + (q >= c.max ? ' disabled' : '') + '>+</button></div>' +
			(c.left !== null && c.left <= 5 ? '<p class="ehs-spb__small ehs-spb__warn">Only ' + c.left + ' place' + (c.left === 1 ? '' : 's') + ' left on this date.</p>' : '') +
			(extras ? '<h3 class="ehs-spb__h3">Add-ons</h3><div class="ehs-spb__extras">' + extras + '</div>' : '') +
			mhHtml +
			'<div class="ehs-spb__summary"><ul>' + lines + '</ul><p class="ehs-spb__total"><span>Total</span><span>' + money(total) + '</span></p></div>' +
			'<p class="ehs-spb__need"><strong>You\'ll need:</strong> an Irish PPS number (UK attendees: National Insurance Number with proof, e.g. a payslip). Minimum age 16.</p>' +
			'<div class="ehs-spb__error" role="alert" hidden></div>' +
			'<button type="button" class="ehs-spb__cta" data-act="checkout"' + (state.busy ? ' disabled' : '') + '>' + (state.busy ? 'Reserving…' : 'Continue to secure checkout') + '</button>';
	}

	function render() {
		var html = state.step === 'date' ? renderDate() : state.step === 'book' ? renderBook() : renderLocation();
		root.innerHTML = '<div class="ehs-spb__step ehs-spb__step--' + state.step + '">' + html + '</div>';
	}

	/* ---------- events ---------- */
	root.addEventListener('click', function (e) {
		var t = e.target.closest('button');
		if (!t || t.disabled) { return; }
		if (t.dataset.loc) {
			state.loc = t.dataset.loc; state.showAll = false; state.mh = 0;
			track('date'); go('date');
		} else if (t.dataset.course) {
			state.course = +t.dataset.course;
			track('book', { course_id: state.course }); go('book');
		} else if (t.dataset.act === 'more') {
			state.showAll = true; render();
		} else if (t.dataset.act === 'back') {
			history.back();
		} else if (t.dataset.act === 'minus') {
			state.qty = Math.max(1, state.qty - 1); render();
		} else if (t.dataset.act === 'plus') {
			state.qty += 1; render();
		} else if (t.dataset.act === 'checkout') {
			checkout();
		}
	});
	root.addEventListener('change', function (e) {
		var t = e.target;
		if (t.dataset.extra) { if (t.checked) { state.extras[t.dataset.extra] = true; } else { delete state.extras[t.dataset.extra]; } render(); }
		if (t.name === 'ehs-spb-mh') { state.mh = +t.value; render(); }
	});
	window.addEventListener('popstate', function (e) {
		var s = e.state && e.state.spb;
		if (!s || !data) { if (data && state.step !== 'location') { state.step = 'location'; render(); } return; }
		state.loc = e.state.loc; state.course = e.state.course;
		go(s, false);
	});

	function checkout() {
		var c = courseById(data.courses[state.loc], state.course);
		var body = new URLSearchParams();
		body.append('action', 'ehs_spb_add');
		body.append('course', state.course);
		body.append('qty', state.qty);
		Object.keys(state.extras).forEach(function (id) { body.append('extras[]', id); });
		if (state.mh) { body.append('mh', state.mh); }

		state.busy = true; render();
		track('checkout', { course_id: state.course, quantity: state.qty, value: c ? c.price * state.qty : 0, extras: Object.keys(state.extras).length, manual_handling: state.mh ? 1 : 0 });

		fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res && res.success && res.data.redirect) { window.location.href = res.data.redirect; return; }
				throw new Error((res && res.data && res.data.message) || 'Something went wrong. Please try again.');
			})
			.catch(function (err) {
				state.busy = false; render();
				var box = root.querySelector('.ehs-spb__error');
				if (box) { box.textContent = err.message || 'Something went wrong. Please try again.'; box.hidden = false; }
				load(true); // refresh places left in case the date just filled up
			});
	}

	/* ---------- start ---------- */
	function load(quiet) {
		return fetch(cfg.ajaxUrl + '?action=ehs_spb_data&_=' + Date.now(), { credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || !res.success) { throw new Error('bad response'); }
				data = res.data;
				if (!quiet) {
					var pre = cfg.location;
					if (pre && data.courses[pre]) { state.loc = pre; state.step = 'date'; }
					history.replaceState({ spb: state.step, loc: state.loc, course: null }, '');
					track(state.step);
					render();
				}
			})
			.catch(function () {
				if (!quiet) { root.innerHTML = '<p class="ehs-spb__error">Sorry, we couldn\'t load course dates. Please refresh, or call Dublin 01-905 8899 / Cork 021 206 6006.</p>'; }
			});
	}
	load(false);
})();

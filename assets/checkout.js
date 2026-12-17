/* Fills the company from ANAF when the customer types a CUI, on the classic and the block checkout. */
(function () {
	'use strict';
	var cfg = window.MentorSyncCUI, last = '', timer = null;
	if (!cfg) return;

	function note(input, text, bad) {
		var n = input.parentNode.querySelector('.mentorsync-cui-note');
		if (!n) { n = document.createElement('small'); n.className = 'mentorsync-cui-note'; n.setAttribute('aria-live', 'polite'); n.style.display = 'block'; n.style.marginTop = '4px'; input.parentNode.appendChild(n); }
		n.textContent = text || '';
		n.style.color = bad ? '#b32d2e' : '';
	}

	function lookup(input) {
		var cui = input.value.replace(/\s+/g, '').toUpperCase();
		if (cui === last) return;
		last = cui;
		if (!/^(RO)?\d{2,10}$/.test(cui)) { note(input, ''); return; }
		note(input, cfg.checking);
		var body = new FormData();
		body.append('action', 'mentorsync_cui'); body.append('nonce', cfg.nonce); body.append('cui', cui);
		fetch(cfg.url, {method: 'POST', body: body, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (r) {
			if (last !== cui) return;
			if (!r || !r.success) { note(input, r && r.data && r.data.message ? r.data.message : cfg.down, !(r && r.data && r.data.down)); return; }
			note(input, cfg.found + ' ' + r.data.name + (r.data.regcom ? ', ' + r.data.regcom : ''));
			fill(r.data);
		}).catch(function () { note(input, cfg.down); });
	}

	/* The company name always follows the CUI. Address fields are filled only when empty, so a typed address is never overwritten. */
	function fill(c) {
		var values = {company: c.name, address_1: c.address_1, address_2: c.address_2, city: c.city, state: c.state, postcode: c.postcode};
		var store = window.wp && wp.data && wp.data.select('wc/store/cart');
		if (store && document.querySelector('.wc-block-checkout')) {
			var cur = store.getCustomerData().billingAddress, next = {};
			Object.keys(values).forEach(function (k) { if (values[k] && (k === 'company' || !cur[k])) next[k] = values[k]; });
			wp.data.dispatch('wc/store/cart').setBillingAddress(next);
			return;
		}
		Object.keys(values).forEach(function (k) {
			var el = document.getElementById('billing_' + k);
			if (!el || !values[k] || (k !== 'company' && el.value)) return;
			if (window.jQuery) jQuery(el).val(values[k]).trigger('change'); // county is a select2 box
			else { el.value = values[k]; el.dispatchEvent(new Event('change', {bubbles: true})); }
		});
		if (window.jQuery) jQuery(document.body).trigger('update_checkout');
	}

	function isField(el) { return el && el.tagName === 'INPUT' && (el.id === 'billing_cui' || /mentorsync[-\/]cui$/.test(el.id || '')); }

	document.addEventListener('input', function (e) {
		if (!isField(e.target)) return;
		clearTimeout(timer);
		var t = e.target;
		timer = setTimeout(function () { lookup(t); }, 600);
	});
	document.addEventListener('blur', function (e) { if (isField(e.target)) { clearTimeout(timer); lookup(e.target); } }, true);
})();

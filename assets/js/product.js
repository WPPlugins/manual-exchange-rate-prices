(function ($) {
	'use strict';
	var cfg = window.rsftProduct || {};

	function currentLabel() {
		var v = $('#_rsft_currency').val();
		if (v === '__none') { return cfg.store; }
		return v || cfg['default'] || cfg.store;
	}

	function update() {
		var code = currentLabel();
		$('label[for="_regular_price"], label[for="_sale_price"], label[for^="variable_regular_price_"], label[for^="variable_sale_price_"]').each(function () {
			var t = $(this).text();
			if (/\(.*\)/.test(t)) { $(this).text(t.replace(/\([^)]*\)/, '(' + code + ')')); }
		});
	}

	$(function () {
		update();
		$(document).on('change', '#_rsft_currency', update);
		$('#woocommerce-product-data').on('woocommerce_variations_loaded woocommerce_variations_added', update);
	});
})(jQuery);

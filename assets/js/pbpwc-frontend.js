jQuery(function ($) {
	'use strict';

	if (typeof pbpwcParams === 'undefined') {
		return;
	}

	var currentBoxHtml = pbpwcParams.boxHtml || '';

	function injectProtectionBox() {
		if ('yes' !== pbpwcParams.autoInject || !currentBoxHtml) {
			return;
		}
		if ($('#pbpwc-protection-wrapper').length) {
			return;
		}

		var selectors = [];
		if (pbpwcParams.customSelector) {
			selectors.push(pbpwcParams.customSelector);
		}
		selectors.push(
			'.cart_totals',
			'#payment',
			'.wc-block-cart__sidebar',
			'.wc-block-checkout__sidebar'
		);

		for (var i = 0; i < selectors.length; i++) {
			var $target = $(selectors[i]).first();
			if ($target.length) {
				$target.prepend(currentBoxHtml);
				break;
			}
		}
	}

	injectProtectionBox();
	setTimeout(injectProtectionBox, 600);

	$(document.body).on('updated_cart_totals updated_checkout wc_fragments_refreshed', function () {
		injectProtectionBox();
	});

	$(document.body).on('change', '#pbpwc_buyer_protection_cb', function () {
		var isChecked = $(this).is(':checked');
		var status = isChecked ? 'yes' : 'no';
		var $wrapper = $('#pbpwc-protection-wrapper');

		$wrapper.addClass('pbpwc-loading');

		$.post(
			pbpwcParams.ajaxUrl,
			{
				action: 'pbpwc_toggle_protection',
				nonce: pbpwcParams.nonce,
				status: status
			},
			function (response) {
				if (response && response.success && response.data && response.data.boxHtml) {
					currentBoxHtml = response.data.boxHtml;
				}

				$(document.body).trigger('update_checkout');

				if ($('.woocommerce-cart-form').length) {
					$(document.body).trigger('wc_update_cart');
				}

				$(document.body).trigger('wc_fragment_refresh');

				if (window.wp && window.wp.data && window.wp.data.dispatch('wc/store/cart')) {
					window.wp.data.dispatch('wc/store/cart').invalidateResolutionForStore();
				}

				$wrapper.removeClass('pbpwc-loading');
			}
		).fail(function () {
			$wrapper.removeClass('pbpwc-loading');
		});
	});
});

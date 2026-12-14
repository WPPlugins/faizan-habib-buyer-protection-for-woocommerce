jQuery(function ($) {
	'use strict';

	if ($.fn.wpColorPicker) {
		$('.pbpwc-color-picker').wpColorPicker();
	}

	function togglePercentFields() {
		if ('percent' === $('#pbpwc_fee_type').val()) {
			$('.pbpwc-percent-only').show();
		} else {
			$('.pbpwc-percent-only').hide();
		}
	}

	togglePercentFields();
	$('#pbpwc_fee_type').on('change', togglePercentFields);
});

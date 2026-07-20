(function () {
	'use strict';

	function normalizeDigits(value) {
		return String(value)
			.replace(/[۰-۹]/g, function (digit) {
				return '۰۱۲۳۴۵۶۷۸۹'.indexOf(digit);
			})
			.replace(/[٠-٩]/g, function (digit) {
				return '٠١٢٣٤٥٦٧٨٩'.indexOf(digit);
			});
	}

	function onlyDigits(value) {
		return normalizeDigits(value).replace(/\D/g, '');
	}

	function formatPrice(value) {
		var digits = onlyDigits(value);
		return digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
	}

	function formatInput(input) {
		var cursor = input.selectionStart || 0;
		var digitsBeforeCursor = onlyDigits(input.value.slice(0, cursor)).length;
		var formatted = formatPrice(input.value);
		var nextCursor = formatted.length;
		var seenDigits = 0;
		var i;

		input.value = formatted;

		if (digitsBeforeCursor === 0) {
			nextCursor = 0;
		} else {
			for (i = 0; i < formatted.length; i++) {
				if (/\d/.test(formatted.charAt(i))) {
					seenDigits++;
				}
				if (seenDigits >= digitsBeforeCursor) {
					nextCursor = i + 1;
					break;
				}
			}
		}

		input.setSelectionRange(nextCursor, nextCursor);
	}

	function initPriceFormatting() {
		var inputs = document.querySelectorAll('.coin-price-input');

		Array.prototype.forEach.call(inputs, function (input) {
			input.value = formatPrice(input.value);
		});

		document.addEventListener('input', function (event) {
			if (event.target && event.target.classList.contains('coin-price-input')) {
				formatInput(event.target);
			}
		});

		document.addEventListener(
			'submit',
			function (event) {
				var inputs = event.target.querySelectorAll('.coin-price-input');

				Array.prototype.forEach.call(inputs, function (input) {
					input.value = onlyDigits(input.value);
				});
			},
			true
		);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initPriceFormatting);
	} else {
		initPriceFormatting();
	}
})();

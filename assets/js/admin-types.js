(function ($) {
	'use strict';

	$(function () {
		var $tbody = $('#coin-type-sortable');
		if ($tbody.length && typeof coinPriceAdmin !== 'undefined') {
			$tbody.sortable({
				handle: '.col-handle',
				axis: 'y',
				update: function () {
					var order = [];
					$tbody.find('tr').each(function () {
						order.push($(this).data('id'));
					});

					$.post(coinPriceAdmin.ajaxUrl, {
						action: 'coin_type_reorder',
						nonce: coinPriceAdmin.nonce,
						order: order
					});
				}
			});
		}

		var frame;
		var $field = $('.coin-price-image-field');
		if (!$field.length || typeof coinPriceAdmin === 'undefined') {
			return;
		}

		var $input = $('#coin_image_id');
		var $preview = $field.find('.coin-price-image-field__preview');
		var $select = $field.find('.coin-price-image-field__select');
		var $remove = $field.find('.coin-price-image-field__remove');

		$select.on('click', function (event) {
			event.preventDefault();

			if (frame) {
				frame.open();
				return;
			}

			frame = wp.media({
				title: coinPriceAdmin.selectImage,
				button: { text: coinPriceAdmin.changeImage },
				library: { type: 'image' },
				multiple: false
			});

			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				$input.val(attachment.id);
				$preview.html('<img src="' + attachment.url + '" alt="" />');
				$remove.show();
			});

			frame.open();
		});

		$remove.on('click', function (event) {
			event.preventDefault();
			$input.val('');
			$preview.empty();
			$remove.hide();
		});
	});
})(jQuery);

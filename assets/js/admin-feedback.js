
jQuery(document).ready(function ($) {

	function get_wp_nonce(){
        var nonce = $('.wtai-feedback-nonce').val();
        return nonce;
    }

	var submitFeedback = function (form, successCallback) {
		
		var data = {
			"action": 'wtai_feedback_submit',
			"fieldType": form.find(`input[name="wtai_field_type"]`).val(), // fields, if img alt text put empty string ''
			"value": form.find(`input[name="wtai_generated_value"]`).val(), // value of the field generated
			"textId": form.find(`input[name="wtai_text_id"]`).val(),
			"language": form.find(`input[name="wtai_language"]`).val(),
			"rating": form.find(`input[name="wtai_rating"]`).val(),  // "thumbs-up" or "thumbs-down"
			"comment": form.find(`textarea[name="wtai_comment"]`).val(), // feedback comment
			"type": form.find(`input[name="wtai_type"]`).val(), // "Product", "Category" , "ImageAltText"
			"recordId": form.find(`input[name="wtai_record_id"]`).val(), // The record id. image id for "ImageAltText"
			"wtai_nonce": get_wp_nonce(), // The record id. image id for "ImageAltText"
		}

		//$('.wtai-global-loader').addClass('wtai-is-active');
		//$('.wtai-ai-logo').addClass('wtai-hide');

		$.ajax({
			type: 'POST',
			// dataType: 'JSON',
			url: WTAI_FEEDBACK_OBJ.ajax_url,
			data: (data),
			success: function (res) {
				if (res.success != '1' && res.message) {
					if ($('.wtai-edit-product-line').find('#message').length > 0) {
						$('.wtai-edit-product-line').find('#message').remove();
					}
					//display general error message during generation
					$('<div id="message" class="wtai-nonce-error error notice wtai-notice is-dismissible"><p>' + res.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
				}
				else {
					successCallback(res);
				}
			}
		});
	}

	$(document).on('click', '.wtai-generate-feedback-btn', function (e) {

		var $this = $(this);

		var fieldFeedback = $this.closest('.wtai-generate-feedback');
		var isRated = fieldFeedback.hasClass('wtai-feedback-rated');
		var popup = $this.siblings('.wtai-generate-feedback-popup');

		var form = popup.find('.wtai-generate-feedback-popup-form');

		popup.find(`textarea[name="wtai_comment"]`).val('').trigger('input');

		var value = '';
		if ($this.hasClass('active')) {
			value = '';
			form.find(`input[name="wtai_comment"]`).val('').trigger('input');
			popup.removeClass('active');
			$this.removeClass('active');
			$this.siblings('.wtai-generate-feedback-btn').removeClass('active');
		} else {
			value = $this.hasClass('wtai-generate-feedback-thumbs-up') ? 'thumbs-up' : 'thumbs-down';

			$this.siblings('.wtai-generate-feedback-btn').removeClass('active');
			$this.addClass('active');
			popup.removeClass('wtai-thumbs-up').removeClass('wtai-thumbs-down').addClass('active').addClass('wtai-' + value);
		}

		form.find(`input[name="wtai_rating"]`).val(value).trigger('input');

		submitFeedback(form, (res) => { });

	});

	$(document).on('click', '.wtai-generate-feedback-popup-close', function (e) {

		var $this = $(this);
		var popup = $this.closest('.wtai-generate-feedback-popup');

		popup.removeClass('active');

	});

	$(document).on('input', '.wtai-generate-feedback-popup-textarea', function (e) {
		var $this = $(this);
		var text = $this.val();
		var charCount = text.length;
		var charCountText = charCount + '/' + WTAI_FEEDBACK_OBJ.feedback_text_limit;

		var isOverLimit = charCount > WTAI_FEEDBACK_OBJ.feedback_text_limit;

		var text_html = `<span class="wtai-feedback-char-counting ${isOverLimit ? 'over_limit' : ''}"><span class="wtai-feedback-char-count">` + WTAI_FEEDBACK_OBJ.char.replace('%char%', charCountText) + '</span></span>';
		$this.siblings(`.wtai-feedback-text-count-details`).html(text_html);
	});

	$(document).on('click', '.wtai-generate-feedback-popup-submit', function (e) {

		e.preventDefault();
		var $this = $(this);
		var form = $this.closest('.wtai-generate-feedback-popup-form');
		var popup = $this.closest('.wtai-generate-feedback-popup');

		if ($this.attr('wtai-disabled')) {
			return;
		}

		$this.attr('wtai-disabled', true);

		$('.wtai-generate-feedback-popup-loader').show();

		var successCallback = (res) => {

			$this.removeAttr('wtai-disabled');

			$('.wtai-global-loader').removeClass('wtai-is-active');
			$('.wtai-ai-logo').removeClass('wtai-hide');

			$('.wtai-generate-feedback-popup-loader').hide();

			popup.removeClass('active')
			$this.closest('.wtai-generate-feedback').addClass('wtai-feedback-rated');
		}

		submitFeedback(form, successCallback);

	});

	$(document).on('click', function (e) {
		if (
			!$(e.target).closest('.wtai-generate-feedback-popup').length &&
			!$(e.target).closest('.wtai-generate-feedback-btn').length
		) {
			$('.wtai-generate-feedback-popup').removeClass('active');
		}

		if ($(e.target).hasClass('wtai-generate-feedback-btn')) {
			const $this = $(e.target);
			const popup = $this.siblings('.wtai-generate-feedback-popup');
			$('.wtai-generate-feedback-popup').not(popup).removeClass('active');
		}
	});

});


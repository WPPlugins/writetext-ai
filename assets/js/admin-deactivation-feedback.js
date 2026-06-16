( function( $, window, document ) {
	'use strict';

	var config = window.WTAI_DEACTIVATION_FEEDBACK || {};
	var selectors = {
		modal: '#wtai-deactivation-feedback-modal',
		dialog: '.wtai-deactivation-feedback__dialog',
		form: '.wtai-deactivation-feedback__form',
		questions: '[data-wtai-deactivation-questions]',
		submit: '.wtai-deactivation-feedback__submit',
		skip: '.wtai-deactivation-feedback__skip',
		error: '.wtai-deactivation-feedback__error',
		loader: '.wtai-deactivation-feedback__loader',
		close: '[data-wtai-modal-close]',
		input: 'input[data-question-key]',
		textInput: 'textarea[data-question-key], input[type="text"][data-question-key]',
		question: '.wtai-deactivation-feedback__question',
		pluginDeactivateLinks: [
			'#the-list [data-slug="' + config.pluginSlug + '"] span.deactivate a',
			'#deactivate-' + config.pluginSlug,
			'#the-list tr[data-plugin="' + config.pluginBasename + '"] span.deactivate a'
		].join( ', ' )
	};
	var state = {
		deactivateUrl: '',
		lastTrigger: null,
		isOpen: false,
		isBusy: false,
		questionsLoaded: false,
		requestSequence: 0,
		questions: [],
		answers: {}
	};
	var $modal = $( selectors.modal );

	if ( ! $modal.length ) {
		return;
	}

	var $dialog = $modal.find( selectors.dialog );
	var $form = $modal.find( selectors.form );
	var $questions = $modal.find( selectors.questions );
	var $error = $modal.find( selectors.error );
	var $loader = $modal.find( selectors.loader );
	var $close = $modal.find( selectors.close );
	var $submit = $modal.find( selectors.submit );
	var $skip = $modal.find( selectors.skip );
	var previousBodyOverflow = '';

	function getFocusableElements() {
		return $dialog.find( config.focusableSelector ).filter( ':visible' );
	}

	function getBusyMode() {
		return state.isBusy ? $dialog.attr( 'data-busy-mode' ) || 'busy' : '';
	}

	function setBusyState( mode ) {
		var isBusy = !! mode;

		state.isBusy = isBusy;
		$dialog.attr( 'aria-busy', isBusy ? 'true' : 'false' );
		$loader.attr( 'aria-hidden', isBusy ? 'false' : 'true' );
		$dialog.toggleClass( 'is-busy', isBusy );

		if ( isBusy ) {
			$dialog.attr( 'data-busy-mode', mode );
		} else {
			$dialog.removeAttr( 'data-busy-mode' );
		}

		$form.find( selectors.input + ', ' + selectors.textInput ).prop( 'disabled', isBusy );
		$submit.prop( 'disabled', isBusy || ! state.questionsLoaded );

		if ( 'submit' === mode ) {
			$skip.prop( 'disabled', true );
			$close.prop( 'disabled', true ).attr( 'aria-disabled', 'true' );
		} else {
			$skip.prop( 'disabled', false );
			$close.prop( 'disabled', false ).attr( 'aria-disabled', 'false' );
		}
	}

	function showError( message ) {
		$error.text( message ).prop( 'hidden', ! message );
	}

	function normalizeText( value ) {
		return $.trim( String( value || '' ) );
	}

	function createSafeDomId( value ) {
		return normalizeText( value ).replace( /[^a-zA-Z0-9_-]+/g, '-' ).replace( /-+/g, '-' );
	}

	function getQuestionByKey( questionKey ) {
		var matchedQuestion = null;

		$.each( state.questions, function( index, question ) {
			if ( question && question.key === questionKey ) {
				matchedQuestion = question;
				return false;
			}

			return true;
		} );

		return matchedQuestion;
	}

	function isMultiSelectQuestion( question ) {
		var type = normalizeText( question && question.type ).toLowerCase();

		return -1 !== type.indexOf( 'multi' ) || -1 !== type.indexOf( 'multiple' ) || -1 !== type.indexOf( 'checkbox' );
	}

	function isTextQuestion( question ) {
		var type = normalizeText( question && question.type ).toLowerCase();

		return -1 !== type.indexOf( 'text' ) || -1 !== type.indexOf( 'string' ) || -1 !== type.indexOf( 'textarea' );
	}

	function isQuestionVisible( question ) {
		var visibleWhen;
		var sourceAnswers;
		var allowedChoices;
		var isVisible = true;

		if ( ! question || question.hidden ) {
			return false;
		}

		visibleWhen = question.visibleWhen || null;
		if ( ! visibleWhen || ! visibleWhen.questionKey ) {
			return true;
		}

		sourceAnswers = state.answers[ visibleWhen.questionKey ] || [];
		allowedChoices = $.isArray( visibleWhen.choices ) ? visibleWhen.choices : [];

		if ( ! allowedChoices.length ) {
			return true;
		}

		isVisible = false;

		$.each( sourceAnswers, function( index, selectedChoice ) {
			if ( -1 !== $.inArray( selectedChoice, allowedChoices ) ) {
				isVisible = true;
				return false;
			}

			return true;
		} );

		return isVisible;
	}

	function syncAnswerFromInputs( questionKey ) {
		var question = getQuestionByKey( questionKey );
		var selectedValues = [];
		var $checkedInputs = $questions.find( selectors.input + '[data-question-key="' + questionKey + '"]:checked' );

		if ( ! question ) {
			return;
		}

		if ( isTextQuestion( question ) ) {
			$questions.find( selectors.textInput + '[data-question-key="' + questionKey + '"]' ).each( function() {
				var value = normalizeText( $( this ).val() );

				if ( value ) {
					selectedValues.push( value );
				}
			} );

			state.answers[ questionKey ] = selectedValues.slice( 0, 1 );
			return;
		}

		$checkedInputs.each( function() {
			var value = normalizeText( $( this ).val() );

			if ( value ) {
				selectedValues.push( value );
			}
		} );

		if ( ! isMultiSelectQuestion( question ) && selectedValues.length > 1 ) {
			selectedValues = selectedValues.slice( 0, 1 );
		}

		state.answers[ questionKey ] = selectedValues;
	}

	function clearQuestionAnswer( questionKey ) {
		state.answers[ questionKey ] = [];
		$questions.find( selectors.input + '[data-question-key="' + questionKey + '"]' ).prop( 'checked', false );
		$questions.find( selectors.textInput + '[data-question-key="' + questionKey + '"]' ).val( '' );
	}

	function syncVisibleQuestions() {
		$questions.find( selectors.question ).each( function() {
			var $question = $( this );
			var questionKey = $question.attr( 'data-question-key' );
			var isVisible = isQuestionVisible( getQuestionByKey( questionKey ) );

			$question.prop( 'hidden', ! isVisible );

			if ( ! isVisible ) {
				clearQuestionAnswer( questionKey );
			}
		} );
	}

	function getSelectedChoicesPayload() {
		var payload = [];

		$.each( state.questions, function( index, question ) {
			var selectedChoices;

			if ( ! question || ! isQuestionVisible( question ) ) {
				return;
			}

			selectedChoices = $.grep( state.answers[ question.key ] || [], function( value ) {
				return !! normalizeText( value );
			} );

			if ( ! selectedChoices.length ) {
				return;
			}

			payload.push( {
				key: question.key,
				choices: selectedChoices
			} );
		} );

		return payload;
	}

	function validateVisibleRequiredQuestions() {
		var isValid = true;

		$.each( state.questions, function( index, question ) {
			var selectedChoices;

			if ( ! question || ! question.required || ! isQuestionVisible( question ) ) {
				return;
			}

			selectedChoices = $.grep( state.answers[ question.key ] || [], function( value ) {
				return !! normalizeText( value );
			} );

			if ( ! selectedChoices.length ) {
				isValid = false;
				return false;
			}

			return true;
		} );

		return isValid;
	}

	function buildQuestionOption( question, option, inputType, inputName ) {
		var inputId = 'wtai-deactivation-question-' + createSafeDomId( question.key ) + '-' + createSafeDomId( option.key );
		var $optionWrap = $( '<div />', {
			'class': 'wtai-deactivation-feedback__option'
		} );
		var $label = $( '<label />', {
			'for': inputId
		} );
		var $input = $( '<input />', {
			id: inputId,
			'class': 'wtai-deactivation-feedback__radio',
			type: inputType,
			name: inputName,
			value: option.key,
			'data-question-key': question.key
		} );
		var $text = $( '<span />', {
			'class': 'wtai-deactivation-feedback__reason',
			text: option.text || option.key
		} );

		$label.append( $input ).append( $text );
		$optionWrap.append( $label );

		return $optionWrap;
	}

	function buildTextQuestionField( question ) {
		return $( '<textarea />', {
			'class': 'wtai-deactivation-feedback__option-details wtai-deactivation-feedback__text-answer',
			rows: 3,
			maxlength: 500,
			'data-question-key': question.key,
			'aria-label': question.text || question.key,
			placeholder: question.text || question.key
		} );
	}

	function buildQuestionBlock( question ) {
		var isMulti = isMultiSelectQuestion( question );
		var isText = isTextQuestion( question );
		var inputType = isMulti ? 'checkbox' : 'radio';
		var inputName = isMulti ? 'wtai_deactivation_question_' + question.key + '[]' : 'wtai_deactivation_question_' + question.key;
		var $question = $( '<div />', {
			'class': 'wtai-deactivation-feedback__question',
			'data-question-key': question.key,
			hidden: true
		} );
		var $title = $( '<p />', {
			'class': 'wtai-deactivation-feedback__description',
			text: question.text || question.key
		} );
		var $options = $( '<div />', {
			'class': 'wtai-deactivation-feedback__options'
		} );

		if ( question.required ) {
			$title.append(
				$( '<span />', {
					'class': 'screen-reader-text',
					text: ' *'
				} )
			);
		}

		if ( isText ) {
			$options.append( buildTextQuestionField( question ) );
		} else {
			$.each( question.options || [], function( index, option ) {
				$options.append( buildQuestionOption( question, option, inputType, inputName ) );
			} );
		}

		if ( ! isText ) {
			$question.append( $title );
		}

		$question.append( $options );

		return $question;
	}

	function renderQuestions( questions ) {
		var fragment = $( document.createDocumentFragment() );

		$questions.empty();
		state.answers = {};
		state.questions = $.isArray( questions ) ? questions : [];

		$.each( state.questions, function( index, question ) {
			if ( ! question || ! question.key ) {
				return;
			}

			state.answers[ question.key ] = [];
			fragment.append( buildQuestionBlock( question ) );
		} );

		$questions.append( fragment );
		syncVisibleQuestions();
	}

	function closeModal( restoreFocus ) {
		if ( 'submit' === getBusyMode() ) {
			return;
		}

		state.isOpen = false;
		state.questionsLoaded = false;
		state.questions = [];
		state.answers = {};
		state.requestSequence++;
		$modal.prop( 'hidden', true ).attr( 'aria-hidden', 'true' );
		$questions.empty();
		document.body.style.overflow = previousBodyOverflow || '';
		$( document ).off( 'keydown.wtaiDeactivationFeedback' );
		showError( '' );
		setBusyState( '' );

		if ( restoreFocus && state.lastTrigger ) {
			$( state.lastTrigger ).trigger( 'focus' );
		}
	}

	function deactivatePlugin() {
		if ( state.deactivateUrl ) {
			window.location.href = state.deactivateUrl;
		}
	}

	function loadPreloadedQuestions() {
		state.questionsLoaded = false;
		state.questions = [];
		state.answers = {};
		$questions.empty();
		showError( '' );

		if ( $.isArray( config.preloadedQuestions ) && config.preloadedQuestions.length ) {
			renderQuestions( config.preloadedQuestions );
			state.questionsLoaded = true;
			setBusyState( '' );
			return;
		}

		setBusyState( '' );
		showError( config.preloadedQuestionsError || config.fetchError || '' );
	}

	function openModal( deactivateUrl, trigger ) {
		state.deactivateUrl = deactivateUrl;
		state.lastTrigger = trigger;
		state.isOpen = true;
		previousBodyOverflow = document.body.style.overflow;
		document.body.style.overflow = 'hidden';
		$modal.prop( 'hidden', false ).attr( 'aria-hidden', 'false' );
		$form.get( 0 ).reset();
		setBusyState( 'load' );
		showError( '' );
		loadPreloadedQuestions();

		window.setTimeout(
			function() {
				var $focusable = getFocusableElements();

				if ( $focusable.length ) {
					$focusable.first().trigger( 'focus' );
				} else {
					$dialog.trigger( 'focus' );
				}
			},
			0
		);

		$( document ).on(
			'keydown.wtaiDeactivationFeedback',
			function( event ) {
				if ( ! state.isOpen ) {
					return;
				}

				if ( 'Escape' === event.key ) {
					if ( 'submit' === getBusyMode() ) {
						event.preventDefault();
						return;
					}

					event.preventDefault();
					closeModal( true );
					return;
				}

				if ( 'Tab' !== event.key ) {
					return;
				}

				var $focusable = getFocusableElements();
				var firstNode = $focusable.get( 0 );
				var lastNode = $focusable.get( $focusable.length - 1 );

				if ( ! firstNode || ! lastNode ) {
					event.preventDefault();
					return;
				}

				if ( event.shiftKey && document.activeElement === firstNode ) {
					event.preventDefault();
					lastNode.focus();
				} else if ( ! event.shiftKey && document.activeElement === lastNode ) {
					event.preventDefault();
					firstNode.focus();
				}
			}
		);
	}

	function submitFeedback( payload ) {
		setBusyState( 'submit' );
		showError( '' );

		return $.ajax( {
			url: config.ajaxUrl,
			type: 'POST',
			dataType: 'json',
			data: {
				action: config.submitAction,
				nonce: config.nonce,
				choices: JSON.stringify( payload )
			}
		} );
	}

	$( document ).on( 'click', selectors.pluginDeactivateLinks, function( event ) {
		event.preventDefault();
		openModal( $( this ).attr( 'href' ), this );
	} );

	$modal.on( 'click', function( event ) {
		if ( $( event.target ).is( selectors.modal ) ) {
			closeModal( true );
		}
	} );

	$modal.on( 'click', selectors.close, function( event ) {
		event.preventDefault();
		closeModal( true );
	} );

	$modal.on( 'change', selectors.input, function() {
		showError( '' );
		syncAnswerFromInputs( $( this ).attr( 'data-question-key' ) );
		syncVisibleQuestions();
	} );

	$modal.on( 'input change', selectors.textInput, function() {
		showError( '' );
		syncAnswerFromInputs( $( this ).attr( 'data-question-key' ) );
		syncVisibleQuestions();
	} );

	$form.on( 'submit', function( event ) {
		var payload;

		event.preventDefault();

		if ( ! state.questionsLoaded ) {
			showError( config.questionLoadUnavailable || config.fetchError || '' );
			return;
		}

		if ( ! validateVisibleRequiredQuestions() ) {
			showError( config.submitMissingRequired || '' );
			return;
		}

		payload = getSelectedChoicesPayload();

		submitFeedback( payload ).done( function( response ) {
			if ( response && response.success ) {
				deactivatePlugin();
				return;
			}

			setBusyState( '' );
			showError( response && response.data && response.data.message ? response.data.message : config.submitError );
		} ).fail( function( jqXHR ) {
			setBusyState( '' );
			showError( jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message ? jqXHR.responseJSON.data.message : config.submitError || '' );
		} );
	} );

	$skip.on( 'click', function( event ) {
		event.preventDefault();
		deactivatePlugin();
	} );
}( jQuery, window, document ) );

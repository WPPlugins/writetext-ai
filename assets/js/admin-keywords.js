/* jshint -W065 */
/* jshint -W117 */
/* jshint -W119 */
/* jshint -W069 */
/* jshint -W024 */
/* jshint -W062 */
/* jshint -W116 */
/* jshint -W004 */
/* jshint -W083 */

jQuery(document).ready(function ($) {
    var semanticKeywordSelectAJAX = null;
    var keywordIdeasSortFilterAJAX = null;
    var keywordStartAnalysisAJAX = null;
    var addKeyWordAJAX = null;
    var keywordIdeasAJAX = null;
    var processKeywordAJAX = null;
    var saveSearchIntentAJAX = null;
    var saveKeywordClusterAJAX = null;
    var getAvailableSnapshotDatesAJAX = null;
    var savePipelineKeywordAJAX = null;
    var showPipelineDrawerAJAX = null;
    var snapShotArray = [];
    var snapshotAPIData = [];
    var allPipelineKeywordDetails = [];
    var isTouchDevice = 'ontouchstart' in window || navigator.maxTouchPoints > 0 || navigator.msMaxTouchPoints > 0;

    function customDebounce(func, wait) {
        let timeout; // This will store the timeout ID
    
        return function(...args) {
            const later = () => {
                timeout = null; // Reset timeout
                func.apply(this, args); // Call the function with the correct "this" context and arguments
            };
    
            clearTimeout(timeout); // Clear the previous timeout
            timeout = setTimeout(later, wait); // Set a new timeout
        };
    }

    // Event to update keyword analysis view count
    $(document).on('wtai_update_keyword_analysis_views_count', function (e, args) {
        e.stopImmediatePropagation();

        var reset = args.reset;

        updateKeywordAnaysisViewCount(reset);
    });

    function updateKeywordAnaysisViewCount(reset = false) {
        if (reset) {
            $('.wtai-keyword-analysis-view').val(0);
        }
        else {
            var current_count = $('.wtai-keyword-analysis-view').val();
            current_count = parseInt(current_count) + 1;

            $('.wtai-keyword-analysis-view').val(current_count);
        }
    }

    // Moved to admin-keyword.js.
    function table_sort_comparer(index) {
        return function (a, b) {
            var valA = table_get_cell_value(a, index);
            var valB = table_get_cell_value(b, index);
            return $.isNumeric(valA) && $.isNumeric(valB) ? valA - valB : valA.localeCompare(valB);
        };
    }

    // Moved to admin-keyword.js.
    function table_get_cell_value(row, index) {
        return $(row).children('td').eq(index).attr('data-value');
    }

    // Moved to admin-keyword.js.
    function table_assign_page_numbers(rows) {
        var firstPageCount = 5;
        var subsequentPageCount = 10;
        var pageNumber = 1;
        var item_ctr = 0;
        for (var i = 0; i < rows.length; i++) {
            if ($(rows[i]).hasClass('wtai-no-match')) {
                $(rows[i]).attr('data-page-no', 0);
                $(rows[i]).attr('data-index-no', '');
                continue;
            }

            if (item_ctr < firstPageCount) {
                pageNumber = 1;
            } else {
                pageNumber = Math.floor((item_ctr - firstPageCount) / subsequentPageCount) + 2;
            }

            $(rows[i]).attr('data-page-no', pageNumber);
            $(rows[i]).attr('data-index-no', i);

            item_ctr++;
        }
    }

    function show_hide_global_loader(state = 'show') {
        if (state == 'show') {
            $('.wtai-global-loader').addClass('wtai-is-active');
            $('.wtai-ai-logo').addClass('wtai-hide');
        }
        else {
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');
        }
    }

    function get_wp_nonce() {
        var nonce = $('#wtai-edit-product-line-form').attr('data-product-nonce');
        return nonce;
    }

    function show_keyword_input_tooltip_v2(display = '') {
        if ($('.wtai-keyword-optimization-keyword-input-field').length > 0) {
            $('.wtai-keyword-optimization-keyword-input-field').each(function () {
                $(this).tooltipster({
                    'theme': 'tooltipform-default',
                    //'position': 'bottom',
                    'arrow': true,
                    debug: false,
                    contentAsHTML: true,
                    trigger: 'custom',
                    triggerOpen: {
                        mouseenter: true,
                        click: true,
                        touchstart: true,
                        tap: true
                    },
                    triggerClose: {
                        mouseleave: true,
                        tap: true,
                        touchleave: true,
                        scroll: true
                    },
                    functionReady: function () {
                        var offset = $(this).offset();
                        $(".tooltipster-base").offset(offset);
                    },
                });

                $(this).hover(function () {
                    $(this).attr('tooltip-data', $(this).attr('title'));
                    $(this).removeAttr('title');
                }, function () {
                    $(this).attr('title', $(this).attr('tooltip-data'));
                    $(this).removeAttr('tooltip-data');
                });

                //disable this by default
                $(this).tooltipster('disable');
            });
        }

        try {
            if (display == 'show') {
                $('.wtai-keyword-optimization-keyword-input-field').tooltipster('enable');
            }
            else {
                $('.wtai-keyword-optimization-keyword-input-field').tooltipster('disable');
            }
        } catch (error) {

        }
    }

    // Event to get keyword density
    $(document).on('wtai_get_keyword_overall_density', function (e) {
        e.stopImmediatePropagation();

        getKeywordOverallDensity();
    });

    function getKeywordOverallDensity() {
        var keywords = [];

        // Check if there are existing optimizingKeywords or analysis has been done before.
        $('.wtai-keyword-optimization-keyword-items-list-wrap .wtai-keyword-optimization-keyword-item').each(function () {
            keywords.push($(this).find('.wtai-keyword-optimization-keyword-item-text').text().trim());
        });

        if (keywords.length) {
            //get concatted strings
            var allParagraphs = '';
            var totalWordCount = 0;
            $('#postbox-container-2').find('.wtai-metabox').each(function () {
                var data_object = $(this);
                var type = data_object.data('type');
                var content = '';
                //limit density computation for product excerpt and description only
                if (type == 'product_description' || type == 'product_excerpt' || type == 'category_description') {

                    switch (type) {
                        case 'product_description':
                        case 'product_excerpt':
                        case 'category_description':
                            var id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                            if (id) {
                                if (tinymce.get(id)) {
                                    content = tinymce.get(id).getContent({ format: 'text' });
                                }
                            }
                            break;
                        default:
                            var id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                            if (id) {
                                if (tinymce.get(id)) {
                                    content = tinymce.get(id).getContent({ format: 'text' });
                                }
                            }
                            break;
                    }

                    var words_count_val = 0;
                    if ($('#wtai-product-details-' + type).find('.wtai-generate-value-wrapper .wtai-char-counting').find('.word-count').length) {
                        words_count_val = $('#wtai-product-details-' + type).find('.wtai-generate-value-wrapper .wtai-char-counting').find('.word-count').attr('data-count');

                        if (isNaN(words_count_val)) {
                            words_count_val = 0;
                        }
                    }

                    totalWordCount += parseInt(words_count_val);

                    allParagraphs += ' ' + content;
                }
            });

            //process per keyword density
            $('.wtai-keyword-optimization-keyword-items-list-wrap .wtai-keyword-optimization-keyword-item').each(function () {
                var keyword = $(this).find('.wtai-keyword-optimization-keyword-item-text').text().trim();

                if (keyword) {
                    var keywordSingleArray = [keyword];
                    var keyworddensity = computeDensity(keywordSingleArray, allParagraphs, totalWordCount);

                    $(this).find('.wtai-keyword-optimization-keyword-item-density').html('(' + keyworddensity + '%' + ')');
                }
            });
        }
    }

    function computeDensity(keywords, allParagraphs, totalWordCount) {
        var sortedKeywords = sortKeywords(keywords);

        var totalCount = 0;
        paragraphCopy = allParagraphs;

        sortedKeywords.map((word) => {
            try {
                var regex = new RegExp(word, 'mgi');
                var matches = paragraphCopy.match(regex);
                paragraphCopy = paragraphCopy.replace(regex, '');

                if (matches) {
                    totalCount += matches.length * wtaiGetWordsArray(word).length;
                }
            }
            catch (e) {
            }
        });

        var density = 0;
        if (totalCount > 0 && totalWordCount > 0) {
            density = (totalCount / totalWordCount) * 100;
        }

        density = parseFloat(density, 10).toFixed(2);

        return density;
    }

    function sortKeywords(keywords) {
        var sortedKeywords = [];
        $.each(keywords, function (k, keyword) {
            var words = wtaiGetWordsArray(keyword);
            var indexK = words.length;
            sortedKeywords[k] = {
                'name': keyword,
                'index': indexK
            };
        });

        var list = sortedKeywords.sort((a, b) => b.index - a.index).map((keyword) => keyword.name);

        return list;
    }

    $(document).on('click', '#message .notice-dismiss', function (e) {
        $(this).parent().remove();
        e.preventDefault();
    });

    function reloadSuggestedAudience(clearAllText) {
        var args = {
            clearAllText: clearAllText
        }

        $(document).trigger('wtai_reload_suggested_audience', args);
    }

    function removeHighlightkeywords() {
        $(document).trigger('wtai_remove_highlight_keywords');
    }

    function initializeSearchIntentTooltip() {
        try {
            $('.wtai-keyword-search-intent-option-item').each(function () {
                $(this).tooltipster({
                    'theme': 'tooltipform-default',
                    'position': "top",
                    'arrow': true,
                    debug: false,
                    contentAsHTML: true,
                    trigger: 'custom',
                    triggerOpen: {
                        mouseenter: true,
                        click: true,
                        touchstart: true,
                        tap: true,
                    },
                    triggerClose: {
                        mouseleave: true,
                        tap: true,
                        touchleave: true,
                        scroll: true
                    }
                });

                $(this).tooltipster('content', WTAI_KEYWORD_OBJ.searchIntentUnselectTooltip);

                //disable this by default
                $(this).tooltipster('disable');
            });
        }
        catch (err) {

        }
    }

    $(document).on('click', '.wtai-keyword-search-intent-option-item', function () {
        if ($(this).hasClass('wtai-disabled-premium-button')) {
            return;
        }

        var is_active = false;
        if ($(this).hasClass('wtai-active')) {
            is_active = true;
        }

        var cb = $(this).find('.wtai-keyword-search-intent-cb');
        var parent = $(this).closest('.wtai-keyword-search-intent-option-list');
        var keywordPanel = $(this).closest('.wtai-keyword-analysis-options-wrap');

        if (keywordPanel.hasClass('wtai-ko-step2-active')) return;

        /*try {
            parent.find('.wtai-keyword-search-intent-option-item').tooltipster('hide');
            parent.find('.wtai-keyword-search-intent-option-item').tooltipster('disable');
        }
        catch (err) {

        }*/

        if (is_active) {
            $(this).removeClass('wtai-active');
            cb.prop('checked', false);

            var active_count = parent.find('.wtai-keyword-search-intent-option-item.wtai-active').length;

            if (active_count <= 0) {
                // display not allowed tooltip here. need at least one.
                $(this).addClass('wtai-active');
                cb.prop('checked', true);

                /*setTimeout(function () {
                    try {
                        parent.find('.wtai-keyword-search-intent-option-item.wtai-active').tooltipster('enable');
                        parent.find('.wtai-keyword-search-intent-option-item.wtai-active').tooltipster('show');
                    }
                    catch (err) {

                    }
                }, 300);*/
            }
        } else {
            $(this).addClass('wtai-active');
            cb.prop('checked', true);
        }

        if ($(this).hasClass('wtai-bulk-keyword-search-intent-option-item')) {
            $(document).trigger('wtai_update_bulk_user_preference');
        } else if ($(this).hasClass('wtai-single-keyword-search-intent-option-item')) {
            saveKeywordSearchIntent();
        }
    });

    $(document).on('wtai_display_single_search_intent_tooltip', function (e) {
        e.stopImmediatePropagation();

        var active_count = $('.wtai-single-keyword-search-intent-option-item.wtai-active').length;
        if (active_count <= 1) {
            try {
                setTimeout(function () {
                    $('.wtai-single-keyword-search-intent-option-item.wtai-active').tooltipster('enable');
                    $('.wtai-single-keyword-search-intent-option-item.wtai-active').tooltipster('show');
                }, 300);
            }
            catch (err) {

            }
        } else {
            try {
                setTimeout(function () {
                    $('.wtai-single-keyword-search-intent-option-item').tooltipster('hide');
                    $('.wtai-single-keyword-search-intent-option-item').tooltipster('disable');
                }, 300);
            }
            catch (err) {
            }
        }
    });

    $(document).on('mouseenter', '.wtai-keyword-search-intent-option-item.wtai-active', function (e) {
        if ($(this).hasClass('wtai-disabled-premium-button')) {
            return;
        }

        var parentWrap = null;

        if( $('.wtai-tb-window-modal-generate').length > 0 ){
            parentWrap = $('.wtai-tb-window-modal-generate');
        } else if( $('#wtai-edit-post-id').length > 0  && $('.wtai-keyword-optimization-cta-wrap').length > 0 ) {
            parentWrap = $('.wtai-keyword-optimization-cta-wrap');
        }    
        
        if( parentWrap == null ){
            return;
        }

        initializeSearchIntentTooltip();

        var elemClass = '';
        if ($(this).hasClass('wtai-bulk-keyword-search-intent-option-item')) {
            elemClass = '.wtai-bulk-keyword-search-intent-option-item';
        } else if ($(this).hasClass('wtai-single-keyword-search-intent-option-item')) {
            elemClass = '.wtai-single-keyword-search-intent-option-item';
        }

        if (elemClass != '') {
            try {
                parentWrap.find(elemClass).tooltipster('hide');
                parentWrap.find(elemClass).tooltipster('disable');
                parentWrap.find(elemClass).removeClass('wtai-disallow-unselect');
            }
            catch (err) {
            }

            var active_count = parentWrap.find(elemClass + '.wtai-active').length;

            if (active_count <= 1) {
                try {
                    setTimeout(function () {
                        parentWrap.find(elemClass + '.wtai-active').tooltipster('enable');
                        parentWrap.find(elemClass + '.wtai-active').tooltipster('show');
                    }, 300);
                }
                catch (err) {
                }

                parentWrap.find(elemClass + '.wtai-active').addClass('wtai-disallow-unselect');
            } else {
                try {
                    parentWrap.find(elemClass).tooltipster('hide');
                    parentWrap.find(elemClass).tooltipster('disable');
                }
                catch (err) {
                }

                parentWrap.find(elemClass).removeClass('wtai-disallow-unselect');
            }
        }
    }).on('mouseleave', '.wtai-keyword-search-intent-option-item', function () {
        try {
            $('.wtai-keyword-search-intent-option-item').each(function () {
                $(this).tooltipster('hide');
                $(this).tooltipster('disable');
            });
        }
        catch (err) {
        }
    });

    $(document).on('input', '.wtai-keyword-optimization-keyword-input-field, .wtai-cbp-keyword-edit-input-txt', function (e) {
        var forbiddenChars = ['.', ',', '!', '@', '%', '^', '*', '(', ')', '=', '{', '}', ';', '~', '`', '<', '>', '?', '\\', '|'];

        // Get the current input value
        var currentValue = $(this).val();
        var detectedForbiddenChars = [];

        // Remove any forbidden characters from the input value and collect them
        var sanitizedValue = currentValue.split('').filter(function (char) {
            if (forbiddenChars.includes(char)) {
                // Add the character to detectedForbiddenChars only if it's not already present
                if (!detectedForbiddenChars.includes(char)) {
                    detectedForbiddenChars.push(char);
                }
                return false; // Exclude the character by returning false
            }
            return true; // Include the character by returning true
        }).join('');

        sanitizedValue = sanitizedValue.toLowerCase();

        // Update the input with the sanitized value
        $(this).val(sanitizedValue);

        // Alert for each detected forbidden character
        if (detectedForbiddenChars.length > 0) {
            var errormsg = WTAI_KEYWORD_OBJ.invalidKeywordInputCharaterMessage;
            errormsg = errormsg.replace('%s', detectedForbiddenChars.join(','));

            $(this).closest('.wtai-ko-input-form-field-wrap').find('.wtai-error-input-notice-msg').html(errormsg).fadeIn();

            // Update character count;
            handleKeywordInputCharacterCountLimit($(this));

        } else {
            $('.wtai-error-input-notice-msg').html('').hide();

            // Update character count;
            handleKeywordInputCharacterCountLimit($(this));
        }
    });

    $(document).on('keydown', '.wtai-keyword-optimization-keyword-input-field', function (e) {
        var xval = $(this).val();

        // Check if the Enter key (keyCode 13) or Tab key (keyCode 9) or comma key (keyCode 188) is pressed
        if (e.keyCode === 13 || e.keyCode === 9 || e.key === ",") {
            e.preventDefault();

            if (xval == '') {
                return;
            }

            // Check if max keyword added
            var maxKeywordCount = $('.wtai-ko-counter-max').text();
            var currentCount = $('.wtai-keyword-optimization-keyword-selected-wrap .wtai-keyword-item').length;
            if (parseInt(currentCount) >= parseInt(maxKeywordCount)) {
                disableMaxKeywordReached();
                return;
            }

            // Check if the input field is already existing.
            var existing = false;
            $('.wtai-keyword-optimization-keyword-selected-wrap .wtai-keyword-item').each(function () {
                if ($(this).find('.wtai-keyword-item-name').text().toLowerCase().trim() == xval.toLowerCase().trim()) {
                    existing = true;
                }
            });

            $('.wtai-keyword-optimization-keyword-input-field-wrap .wtai-error-input-notice-msg').html('').hide();
            if (existing) {
                $('.wtai-keyword-optimization-keyword-input-field-wrap .wtai-error-input-notice-msg').html(WTAI_KEYWORD_OBJ.keyword_exist_msg).fadeIn();

                return;
            }

            var keyword_html = '<div class="wtai-keyword-item"><span class="wtai-keyword-item-name" >' + xval + '</span><span class="wtai-keyword-item-close" ></span></div>';

            //$('.wtai-keyword-optimization-keyword-selected-wrap').append(keyword_html);
            $( keyword_html ).insertBefore($('.wtai-keyword-optimization-keyword-input-field-wrap'));

            $(this).val('');

            processKeyword();
        }
    });

    $(document).on('click', '.wtai-keyword-optimization-keyword-selected-wrap .wtai-keyword-item .wtai-keyword-item-close', function () {

        const keywordParent = $(this).closest('.wtai-keyword-item');
        keywordParent.remove();

        processKeyword();
    });

    function processKeyword() {
        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        if (processKeywordAJAX != null) {
            processKeywordAJAX.abort();
        }

        var keywords = [];
        $('.wtai-keyword-optimization-keyword-selected-wrap').find('.wtai-keyword-item').each(function () {
            keywords.push($(this).find('.wtai-keyword-item-name').text());
        });

        var wtai_nonce = get_wp_nonce();

        var language_code = $('.wtai-keyword-location-code').val();

        var data = {
            action: 'wtai_process_keyword',
            record_id: $('#wtai-edit-post-id').val(),
            record_type: $('#wtai-record-type').val(),
            language_code: language_code,
            keywords: keywords.join('|'),
            wtai_nonce: wtai_nonce
        };

        processKeywordAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: data,
            beforeSend: function () {
            },
            success: function (data) {
                $('.wtai-global-loader').removeClass('wtai-is-active');
                $('.wtai-ai-logo').removeClass('wtai-hide');

                updateKeywordCount();

                handleKeywordInputCharacterCountLimit($('.wtai-keyword-optimization-keyword-input-field'));

                $('.wtai-keyword-optimization-keyword-input-field').focus();
            }
        });
    }

    function saveKeywordSearchIntent() {
        if (saveSearchIntentAJAX != null) {
            saveSearchIntentAJAX.abort();
        }

        var searchIntents = [];
        $('.wtai-single-keyword-search-intent-option-item.wtai-keyword-search-intent-option-item.wtai-active').each(function () {
            searchIntents.push($(this).find('.wtai-keyword-search-intent-cb').val());
        });

        var wtai_nonce = get_wp_nonce();

        var data = {
            action: 'wtai_save_keyword_search_intents',
            record_id: $('#wtai-edit-post-id').val(),
            record_type: $('#wtai-record-type').val(),
            searchIntents: searchIntents.join(','),
            wtai_nonce: wtai_nonce
        };

        saveSearchIntentAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: data,
            beforeSend: function () {
            },
            success: function (data) {

            }
        });
    }

    function updateKeywordCount() {
        var count = $('.wtai-keyword-optimization-keyword-selected-wrap').find('.wtai-keyword-item').length;

        $('.wtai-ko-counter-current').text(count);

        disableMaxKeywordReached();
    }

    // Event to render suggested audience
    $(document).on('wtai_update_keyword_count', function (e) {
        e.stopImmediatePropagation();

        updateKeywordCount();
    });

    function disableMaxKeywordReached() {
        // Check if max keyword added
        var maxKeywordCount = $('.wtai-ko-counter-max').text();
        var currentCount = $('.wtai-keyword-optimization-keyword-selected-wrap .wtai-keyword-item').length;

        if (parseInt(currentCount) >= parseInt(maxKeywordCount)) {
            $('.wtai-keyword-optimization-keyword-input-field').val('');
            $('.wtai-keyword-optimization-keyword-input-field').prop('disabled', true);
            show_keyword_input_tooltip_v2('show');
        } else {
            $('.wtai-keyword-optimization-keyword-input-field').prop('disabled', false);
            show_keyword_input_tooltip_v2('hide');
        }
    }

    // Event to render suggested audience
    $(document).on('wtai_reset_keyword_search_intent', function (e) {
        e.stopImmediatePropagation();

        resetSearchIntent();
    });

    function resetSearchIntent() {
        $('.wtai-single-keyword-item-search-intent-wrap .wtai-keyword-search-intent-option-item').removeClass('wtai-active');
        $('.wtai-single-keyword-item-search-intent-wrap .wtai-keyword-search-intent-option-item input[type="checkbox"]').prop('checked', false);

        $('.wtai-single-keyword-item-search-intent-wrap .wtai-keyword-search-intent-option-item').first().trigger('click');
    }

    $(document).on('click', '.wtai-view-current-pipeline-btn', function () {
        if ($(this).hasClass('wtai-force-disabled')) {
            return;
        }

        if ($(this).hasClass('wtai-disabled')) {
            return;
        }

        if ($(this).hasClass('wtai-disabled-premium-button')) {
            return;
        }

        if ($(this).hasClass('wtai-disabled-loading-button')) {
            return;
        }

        // Close the popup text generate completed in case it is open.
        jQuery(document).trigger('wtai_hide_popup_generate_completed');

        $(this).addClass('wtai-disabled-loading-button');

        populatePipelineDrawer( true, false, false, [], false, true );
    });

    // Note: this is for refreshing snapshot.
    $(document).on('click', '.wtai-keyword-pipeline-info-refresh-cta', function () {
        var button = $(this);

        if (button.hasClass('wtai-disabled')) {
            return;
        }

        var label1 = button.attr('data-label1');
        var label2 = button.attr('data-label2');

        button.addClass('wtai-disabled');
        button.find('.wtai-refresh-text').text(label2);
        button.find('.wtai-refresh-ico').addClass('wtai-refreshing-now');

        var wtai_nonce = get_wp_nonce();

        hideKeywordPipelineErrorMessage();

        $('.wtai-keyword-pipeline-snapshot-datepicker-wrap').addClass('wtai-loading-data');
        $('.wtai-keyword-pipeline-snapshot-datepicker-wrap input').prop('disabled', true);

        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').addClass('wtai-loading-content');

        var data = {
            action: 'wtai_refresh_now_keyword_pipeline',
            record_id: $('#wtai-edit-post-id').val(),
            record_type: $('#wtai-record-type').val(),
            wtai_nonce: wtai_nonce,
        };

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: data,
            beforeSend: function () {
            },
            success: function (data) {
                if( data.error == 1 ){
                    showKeywordPipelineErrorMessage(data.message);

                    var label1 = button.attr('data-label1');

                    button.removeClass('wtai-disabled');
                    button.find('.wtai-refresh-text').text(label1);
                    button.find('.wtai-refresh-ico').removeClass('wtai-refreshing-now');

                    $('.wtai-keyword-pipeline-snapshot-datepicker-wrap').removeClass('wtai-loading-data');
                    $('.wtai-keyword-pipeline-snapshot-datepicker-wrap input').prop('disabled', false);

                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').removeClass('wtai-loading-content');
                } else {
                    if (data.available_credit_label != '') {
                        $('.wtai-credit-available-wrap .wtai-credit-available').html(data.available_credit_label);

                        $(document).trigger('wtai_single_edit_premium_state', {
                            is_premium: data.is_premium,
                        });

                        $(document).trigger('wtai_single_edit_density_premium_state', {
                            is_premium: data.is_premium,
                        });
                    }
                }
            }
        });
    });

    $(document).on('click', '.wtai-keyword-optimization-start-analysis-btn', function () {
        // Close the popup text generate completed in case it is open.
        jQuery(document).trigger('wtai_hide_popup_generate_completed');

        doKeywordOptimization( 0 );
    });

    function doKeywordOptimization( doing_restart = 0 ) {
        var koBtnElem = $('.wtai-keyword-optimization-start-analysis-btn');
        
        if (koBtnElem.hasClass('wtai-disabled-premium-button')) {
            return;
        }

        var action_cta = koBtnElem.attr('data-action');
        var skip_analysis = koBtnElem.attr('data-skip-image-analysis');
        var force_ko_analysis = koBtnElem.attr('data-force-ko-analysis');

        force_ko_analysis = parseInt(force_ko_analysis);
        if (isNaN(force_ko_analysis)) {
            force_ko_analysis = 0;
        }

        var image_id = $('.wtai-keyword-optimization-image img').attr('data-id');

        var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;

        var doImageProcessing = 0;
        if (image_id != 0) {
            doImageProcessing = 1;
        }

        if (skip_analysis == '1') {
            doImageProcessing = 0;
        }

        if( force_ko_analysis == 1 ){
            doImageProcessing = 0;
            auto_generate_after_ko = 0;
        }

        /*console.log('doRestart', doing_restart);
        console.log('doImageProcessing', doImageProcessing);
        console.log('skip_analysis', skip_analysis);
        console.log('force_ko_analysis', force_ko_analysis);*/

        // Reset pipeline drawer.
        resetKeywordOptimizationDrawer(false);

        // Start the progress bar.
        var maxProgressCount = getMaxKeywordAnalaysisProgress();

        updateSingleEditKeywordOptimizationProgressBar(doImageProcessing, 'initial', maxProgressCount, 0, '', true);

        handle_disable_action_buttons_during_keyword_analysis(true, 'loading');

        // Reset keyword status states.
        $('.wtai-keyword-optimization-status-wrap').hide();
        $('.wtai-restart-keyword-analysis-btn').removeClass('wtai-disabled');
        $('.wtai-view-current-pipeline-btn').removeClass('wtai-disabled');
        $('.wtai-last-keyword-optimization-status-txt').val('');

        // Reset restart ko image flag.
        $('.wtai-proceed-keyword-failed-image-cta').attr('data-restart-ko', '0');

        renderInProgressKeywordProcessingStep1();       

        if (doImageProcessing) {
            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').text(WTAI_KEYWORD_OBJ.preparingImagesKOOnlyLabel);

            $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');

            if (auto_generate_after_ko == 0) {
                $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis', '0');
                startKeywordImageAnaysis(doing_restart);
            } else {
                // Do generate bulk process 1
                $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis', '1');
                $('.wtai-page-generate-all').removeClass('wtai-force-disabled').trigger('click');
            }
        } else {            
            if (auto_generate_after_ko == 0) {
                $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis', '0');
                startKeywordAnalysisProcess('start', doing_restart);
            } else {
                // Do generate bulk process 1
                $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis', '1');
                $('.wtai-page-generate-all').removeClass('wtai-force-disabled').trigger('click');
            }
        }
    }

    $(document).on('click', '.wtai-try-again-keyword-failed-cta', function () {
        $('.wtai-keyword-pipeline-content-loader-progress').attr('data-progress', 1);

        initializeStartKeywordAnalysisProcess('try_again');
    });

    function startKeywordImageAnaysis( doing_restart = 0 ) {
        $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');

        var image_id = $('.wtai-keyword-optimization-image img').attr('data-id');

        var wtai_nonce = get_wp_nonce();

        var data = {
            action: 'wtai_upload_keyword_image',
            record_id: $('#wtai-edit-post-id').val(),
            record_type: $('#wtai-record-type').val(),
            wtai_nonce: wtai_nonce,
            image_id: image_id,
        };

        $('.wtai-proceed-keyword-failed-image-cta').attr('data-restart-ko', doing_restart);

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: data,
            beforeSend: function () {
            },
            success: function (data) {
                $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');

                if (data.error == '1') {
                    // Display the error message info in the popup.
                    $('.wtai-global-loader').removeClass('wtai-is-active');
                    $('.wtai-ai-logo').removeClass('wtai-hide');

                    $('#wtai-confirmation-proceed-image-loader .wtai-error-message-container').html(data.error_message);

                    $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process').hide();
                    $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-cancel').hide();
                    $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ok-cancel').hide();

                    $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ko').first().show();
                    $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ko-cancel').first().show();

                    $('.wtai-single-edit-progress-bar-wrap').hide();

                    var loaderEstimatedTime = $('#wtai-loader-estimated-time');
                    var confirmationProceedImageLoader = $('#wtai-confirmation-proceed-image-loader');

                    // Check if both elements exist
                    if (confirmationProceedImageLoader.length > 0 && loaderEstimatedTime.length > 0) {
                        if (loaderEstimatedTime.is(':visible')) {
                            if (loaderEstimatedTime.find('#wtai-preprocess-image-loader').length) {
                                loaderEstimatedTime.find('#wtai-preprocess-image-loader').remove();
                            }
                            confirmationProceedImageLoader.clone().appendTo(loaderEstimatedTime).show();
                        } else {
                            confirmationProceedImageLoader.show();
                        }
                    } else {
                        // For category, we need to show the loader.
                        confirmationProceedImageLoader.show();
                    }
                } else {
                    initializeStartKeywordAnalysisProcess('start', doing_restart);
                }
            }
        });
    }

    function initializeStartKeywordAnalysisProcess(action_cta, doing_restart = 0) {
        // Proceed with keyword analysis.
        startKeywordAnalysisProcess(action_cta, doing_restart);
    }

    function startKeywordAnalysisProcess(action_cta = '', doing_restart = 0) {
        var wtai_nonce = get_wp_nonce();

        if (action_cta == '') {
            action_cta = 'start';
        }

        var last_optimization_status = $('.wtai-last-keyword-optimization-status-txt').val();
        if (last_optimization_status == 'Failed') {
            action_cta = 'try_again';
        }

        // Get manual keywords.
        var keywords = [];
        $('.wtai-keyword-optimization-keyword-selected-wrap').find('.wtai-keyword-item').each(function () {
            keywords.push($(this).find('.wtai-keyword-item-name').text());
        });

        // Get search intents.
        var intents = [];
        $('.wtai-single-keyword-search-intent-cb:checked').each(function () {
            intents.push($(this).val());
        });

        var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;

        // Start the progress bar.
        var maxProgressCount = getMaxKeywordAnalaysisProgress();

        $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');

        if ($('.wtai-edit-product-line').find('#message').length > 0) {
            $('.wtai-edit-product-line').find('#message').remove();
        }

        var data = {
            action: 'wtai_start_keyword_analysis',
            record_id: $('#wtai-edit-post-id').val(),
            record_type: $('#wtai-record-type').val(),
            wtai_nonce: wtai_nonce,
            action_cta: action_cta,
            doing_restart: doing_restart,
            keywords: keywords.join('|'),
            intents: intents.join('|'),
        };

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: data,
            beforeSend: function () {
            },
            success: function (data) {
                $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');

                if (data.message != '' && data.error == '1') {
                    if (data.error_code == '18' || data.error_code == '21' || data.error_code == '25') {
                        // Hide the loader.
                        updateSingleEditKeywordOptimizationProgressBar(false, 'initial', 0, 0, '', false);

                        // Hide the notice.
                        $('.wtai-keyword-optimization-status-wrap.wtai-notice-status-failed').hide();

                        $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                        $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                        $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');

                        $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').show();
                        $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').hide();

                        $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step2-active');
                        $('.wtai-keyword-analysis-options-wrap').addClass('wtai-ko-step1-active');

                        $('.wtai-keyword-optimization-keyword-items-list-wrap').html('');

                        $('.wtai-global-loader').removeClass('wtai-is-active');
                        $('.wtai-ai-logo').removeClass('wtai-hide');

                        handle_disable_action_buttons_during_keyword_analysis(false, '');

                        if ($('.wtai-edit-product-line').find('#message').length > 0) {
                            $('.wtai-edit-product-line').find('#message').remove();
                        }

                        //display general error message during generation
                        $('<div id="message" class="wtai-generation-error error notice wtai-notice is-dismissible"><p>' + data.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                    } else {
                        renderFailedKeywordProcessingStep1();

                        // Hide initial loader
                        updateSingleEditKeywordOptimizationProgressBar(false, 'failed', maxProgressCount, maxProgressCount, '', true);
                    }
                } else {
                    // Show back button.
                }

                $('.wtai-keyword-optimization-start-analysis-btn').attr('data-skip-image-analysis', '0');

                $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
            }
        });
    }

    // Proceed with keyword optimization without taking into consideration the image.
    $(document).on('click', '.wtai-proceed-keyword-failed-image-cta', function () {
        $('.wtai-keyword-pipeline-content-loader-failed-wrap').hide();

        var restart_ko = $(this).attr('data-restart-ko');

        initializeStartKeywordAnalysisProcess('start', restart_ko);
    });

    $(document).on('click', '.wtai-keyword-pipeline-back-cta, .wtai-cancel-keyword-failed-image-cta, .wtai-back-keyword-failed-cta, .wtai-keyword-drawer-close-cta', function (e) {
        e.preventDefault();

        hideKeywordDrawer();

        hideKeywordPipelineErrorMessage();

        // return to original text.
        $('.wtai-cbp-flex-cell-cluster').each(function () {
            var cluster = $(this).attr('data-cluster');

            if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-ko-pipeline-edit-actions-wrap').length) {
                $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-ko-pipeline-edit-actions-wrap').show(); // Show the bottom actions.
            }

            if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-bottom-actions-wrap').length) {
                $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-bottom-actions-wrap').show(); // Show the bottom actions.
            }

            // Show cluster info
            if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-keyword-box-wrap').length) {
                $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-keyword-box-wrap').show();
            }

            // Hide edit box.
            if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-keyword-edit-wrap').length) {
                $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-keyword-edit-wrap').hide();
            }

            var cluster_label = $(this).closest('.wtai-cbp-topic-keyword-cell').find('.wtai-cbp-topic-keyword-text').attr('data-original-text');

            $(this).closest('.wtai-cbp-topic-keyword-cell').find('.wtai-cbp-topic-keyword-text').text(cluster_label);

            $('.wtai-cbp-flex-cell-cluster-' + cluster).removeClass('wtai-cluster-editing').removeClass('wtai-cbp-keyword-fixed');

            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-edit-mode');
            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-drag-mode');
            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-cbp-keyword-edit-item-initial-wrap');

            $('.wtai-cbp-flex-cell-cluster-' + cluster).addClass('wtai-cbp-custom-draggable-cell');
            $('.wtai-cbp-flex-cell-cluster-' + cluster).addClass('ui-droppable');
            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-keyword-edit-text').text('');

            if (cluster == 'custom_new') {
                $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-custom-cluster-info-wrap').addClass('wtai-cbp-custom-cluster-info-active');
            } else {
                $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-custom-cluster-info-wrap').removeClass('wtai-cbp-custom-cluster-info-active');
            }

            if ($('.wtai-keyword-pipeline-cbp-pool-list-item.wtai-dropped-item-' + cluster).length) {
                $('.wtai-keyword-pipeline-cbp-pool-list-item.wtai-dropped-item-' + cluster).removeClass('wtai-dropped-item');
                $('.wtai-keyword-pipeline-cbp-pool-list-item.wtai-dropped-item-' + cluster).removeClass('wtai-dropped-item-' + cluster);
            }

            // return to original text.
            $('.wtai-cbp-flex-cell-cluster-' + cluster).each(function () {
                var original_keyword_text = $(this).find('.wtai-cbp-keyword-text').attr('data-original-text');
                $(this).find('.wtai-cbp-keyword-text').text(original_keyword_text);
                $(this).find('.wtai-cbp-keyword-edit-wrap .wtai-cbp-keyword-edit-text').text(original_keyword_text);
                $(this).find('.wtai-cbp-keyword-edit-wrap').attr('data-state', 'initial');
            });
        });

        // Remove edit mode disabled for other cluster.
        $('.wtai-cbp-flex-cell-cluster').removeClass('wtai-cluster-non-editable');
        $('.wtai-cbp-flex-cell-cluster .wtai-cbp-edit-overlay').hide();

        // Remove disable of arrangement filter.
        $('.wtai-cbp-filter-btn').removeClass('wtai-disabled');

        // Reset snapshot mode
        // In case we are in snapshot mode.
        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').removeClass('wtai-loading-content');

        $('.wtai-keyword-pipeline-main-wrap').removeClass('wtai-in-snapshot-view');

        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-cluster-based-pipelines-wrap').removeClass('wtai-snapshot-enabled');
        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-pool-wrap').removeClass('wtai-snapshot-enabled');

        $('.wtai-keyword-pipeline-content-header-wrap').removeClass('wtai-snapshot-selected');
        $('.wtai-keyword-pipeline-content-header-wrap').find('.wtai-keyword-pipeline-snapshot-datepicker').val('');

        $('.wtai-keyword-pipeline-info-refresh-cta').removeClass('wtai-disabled');

        // Update traffic potential and target keywords.

        // Remove reflesh loading state.
        $('.wtai-keyword-pipeline-info-refresh-cta').removeClass('wtai-disabled');
        $('.wtai-keyword-pipeline-info-refresh-cta').find('.wtai-refresh-text').text(WTAI_KEYWORD_OBJ.refreshNowLabel);
        $('.wtai-keyword-pipeline-info-refresh-cta').find('.wtai-refresh-ico').removeClass('wtai-refreshing-now');

        if( $(this).hasClass('wtai-keyword-drawer-close-cta') ){
            var display_popup = $(this).attr('data-generate-display-popup');
            var generate_error = $(this).attr('data-generate-display-error');

            if( display_popup == '1' ){
                if( generate_error != '' ){
                    generate_error = JSON.parse(generate_error);
                }
                var popup_generate_completed_args = {
                    status: 'show',
                    errorData: generate_error,
                }
        
                $(document).trigger('wtai_popup_generate_completed', popup_generate_completed_args);

                $(this).attr('data-generate-display-popup', '0');
                $(this).attr('data-generate-display-error', '');
            }
        }        
    });

    $(document).on('click', '.wtai-restart-then-start-keyword-analysis-btn', function () {
        // Close the popup text generate completed in case it is open.
        jQuery(document).trigger('wtai_hide_popup_generate_completed');

        doKeywordOptimization( 1 );
    });

    // Handle clicking outside the modal content to close the modal
    $(document).on('click', function (event) {
        // Check if click occurred outside the modal content and not on the button
        if (!$(event.target).closest('.wtai-restart-ko-confirmation-modal-content').length &&
            !$(event.target).closest('.wtai-restart-keyword-analysis-btn').length) {
            $('.wtai-restart-ko-confirmation-modal').hide();
        }
    });

    $(document).on('click', '.wtai-restart-keyword-analysis-btn', function () {
        if ($(this).hasClass('wtai-disabled') || $(this).hasClass('wtai-force-disabled')) {
            return;
        }
 
        // Show the confirmation modal
        $('.wtai-restart-ko-confirmation-modal').show();       
 
        // Handle click on 'Cancel' button
        $('.wtai-restart-ko-cancel-confirmation-btn').on('click', function () {
            $('.wtai-restart-ko-confirmation-modal').hide();
            return;
        });
 
        // Handle click on 'Proceed' button
        $('.wtai-restart-ko-proceed-confirmation-btn').on('click', function () {
            $('.wtai-restart-ko-confirmation-modal').hide();
 
            // Close the popup text generate completed in case it is open.
            jQuery(document).trigger('wtai_hide_popup_generate_completed');
 
            $('.wtai-keyword-optimization-start-analysis-btn').attr('data-force-ko-analysis', '0');
            $('.wtai-keyword-optimization-start-analysis-btn').attr('data-skip-image-analysis', '0');
 
            $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
            $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
            $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');
 
            // Hide the loader.
            updateSingleEditKeywordOptimizationProgressBar(false, 'initial', 0, 0, '', false);
 
            // Hide the notice.
            $('.wtai-keyword-optimization-status-wrap.wtai-notice-status-failed').hide();
 
            handle_disable_action_buttons_during_keyword_analysis(true, 'loading');
 
            var recordId = $('#wtai-edit-post-id').val();
            var wtai_nonce = get_wp_nonce();
            var record_id = $('#wtai-edit-post-id').val();
 
            var data = {
                action: 'wtai_restart_keyword_analysis',
                record_id: record_id,
                record_type: $('#wtai-record-type').val(),
                wtai_nonce: wtai_nonce,
            };
 
            $('.wtai-global-loader').addClass('wtai-is-active');
            $('.wtai-ai-logo').addClass('wtai-hide');
 
            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_KEYWORD_OBJ.ajax_url,
                data: data,
                beforeSend: function () {},
                success: function (data) {
                    if (data.error == '1') {
                        if ($('.wtai-edit-product-line').find('#message').length > 0) {
                            $('.wtai-edit-product-line').find('#message').remove();
                        }
 
                        //display general error message during generation
                        $('<div id="message" class="wtai-restart-keyword-analysis-error error notice wtai-notice is-dismissible"><p>' + data.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
 
                        $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                        $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                        $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');
 
                        $('.wtai-global-loader').removeClass('wtai-is-active');
                        $('.wtai-ai-logo').removeClass('wtai-hide');
 
                        handle_disable_action_buttons_during_keyword_analysis(false, '');
 
                    } else {
                        var ko_intents = data.results.search_intents;
 
                        $('.wtai-single-keyword-search-intent-option-list .wtai-single-keyword-search-intent-option-item').each(function () {
                            var searchIntent = $(this).find('.wtai-keyword-search-intent-cb').val();
 
                            if (ko_intents.includes(searchIntent)) {
                                $(this).addClass('wtai-active');
                                $(this).find('.wtai-keyword-search-intent-cb').prop('checked', true);
                            } else {
                                $(this).removeClass('wtai-active');
                                $(this).find('.wtai-keyword-search-intent-cb').prop('checked', false);
                            }
                        });
 
                        $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                        $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                        $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');
 
                        $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').show();
                        $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').hide();
 
                        $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step2-active');
                        $('.wtai-keyword-analysis-options-wrap').addClass('wtai-ko-step1-active');
 
                        $('.wtai-keyword-optimization-keyword-items-list-wrap').html('');
 
                        $('.wtai-global-loader').removeClass('wtai-is-active');
                        $('.wtai-ai-logo').removeClass('wtai-hide');
 
                        handle_disable_action_buttons_during_keyword_analysis(false, '');
 
                        handleKeywordOptimizationGridProcessing(recordId, false, '');
 
                        // Set grid KO data.
                        if ($('.wtai-list-table tbody tr#wtai-table-list-' + record_id).length) {
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td .wtai-traffic-potential-wrap').html(WTAI_KEYWORD_OBJ.no_data);
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td .wtai-target-keywords-wrap').html(WTAI_KEYWORD_OBJ.no_data);
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td .wtai-traffic-potential-wrap').removeClass('wtai-has-data');
                        }
 
                        // Update highlighted keywords.
                        $(document).trigger('wtai_single_edit_update_highlighted_keywords');
 
                        $('.wtai-last-keyword-optimization-status-txt').val('');
                    }
                }
            });
        });
    });

    //bindScrollEventTriggerActionSelect();
    function bindScrollEventTriggerActionSelect() {
        var isScrollBound = false; // Flag to track whether the scroll event is already bound
    
        // Function to handle scroll events
        function handleScroll() {
            var index = $('.wtai-cbp-trigger-action-select-label[data-state="shown"]').attr('data-index');
    
            if (index !== undefined) {
                var targetItem = $('.wtai-cbp-trigger-action-select-label[data-index="' + index + '"]');
                var optionsElement = $('.wtai-cbp-trigger-action-select-options-' + index);
    
                if (optionsElement.is(':visible')) {
                    positionTriggerActionSelect(targetItem, optionsElement);
                }
            }
        }
    
        // Use the custom debounce function
        var debouncedHandleScroll = customDebounce(handleScroll, 100); // Adjust timing as necessary
    
        // Dynamically look for existence and then bind
        function bindEvents() {
            if (isScrollBound) return; // Exit early if already bound
    
            var scrolledWrap = $('.wtai-keyword-pipeline-content-inner-scrolled-wrap');
            var containerWrap = $('.wtai-keyword-pipeline-cbp-container-wrap');
    
            if (scrolledWrap.length) {
                scrolledWrap.on('scroll', debouncedHandleScroll);
                isScrollBound = true; // Mark as bound
            } else {
                setTimeout(bindEvents, 100); // Retry if element is not ready
            }
    
            if (containerWrap.length) {
                containerWrap.on('scroll', debouncedHandleScroll);
                isScrollBound = true; // Mark as bound
            } else {
                setTimeout(bindEvents, 100); // Retry if element is not ready
            }
        }
    
        bindEvents();
    }

    function positionTriggerActionSelect(targetItem, optionsElement) {
        optionsElement.find('.wtai-cbp-trigger-action-select-options-inner').removeClass('wtai-has-overflow');

        var index = targetItem.attr('data-index');

        var offset = targetItem.offset();
        var targetHeight = targetItem.outerHeight();
        var targetWidth = targetItem.outerWidth();
        var optionsHeight = optionsElement.outerHeight();
        var optionsWidth = optionsElement.outerWidth();

        // Getting the parent container's dimensions and offsets
        var container = $('.wtai-keyword-pipeline-content-inner-scrolled-wrap');
        var containerOffset = container.offset();
        var containerHeight = container.innerHeight();
        var containerWidth = container.innerWidth();

        var spaceAbove = offset.top - containerOffset.top;
        var spaceBelow = containerOffset.top + containerHeight - (offset.top + targetHeight);

        // Determine top position based on available space
        var topPosition;
        var pos_type_top = '';
        var adminBarHeight = $('#wpadminbar').height();

        var belowOffSet = 68;
        var aboveOffSet = 62;
        var screenWidth = $(window).width();
        if(screenWidth <= 782){
            belowOffSet = 78;
            aboveOffSet = 72;
        }

        if (spaceBelow >= optionsHeight || spaceBelow > spaceAbove) {
            // Place below the target element
            topPosition = offset.top + targetHeight - containerOffset.top;

            topPosition = topPosition + belowOffSet;
            pos_type_top = 'below';

        } else {
            // Place above the target element
            topPosition = offset.top - optionsHeight - containerOffset.top;

            topPosition = topPosition + aboveOffSet;
            pos_type_top = 'above';
        }

        //console.log('SCROLL topPosition: ' + topPosition + ' > pos_type_top: ' + pos_type_top);

        // Determine left position based on available space
        var leftPosition;
        var pos_type_left = '';
        var spaceRight = containerOffset.left + containerWidth - (offset.left + targetWidth);
        var spaceLeft = offset.left - containerOffset.left;

        // Evaluate available space and decide placement
        if (spaceRight >= optionsWidth || spaceRight > spaceLeft) {
            // Place to the right of the target element
            leftPosition = offset.left + targetWidth - containerOffset.left;

            leftPosition = leftPosition - 155;
            pos_type_left = 'left';
        } else {
            // Place to the left of the target element
            leftPosition = offset.left - optionsWidth - containerOffset.left;

            leftPosition = leftPosition + 144;
            pos_type_left = 'right';
        }

        //console.log('SCROLL leftPosition: ' + leftPosition + ' > pos_type_left: ' + pos_type_left);

        // Check if width exceeds viewport width
        var viewportWidth = $(window).width();
        var elementRightEdge = offset.left + optionsWidth + 20;
        // Check if element would overflow on both sides
        if (elementRightEdge > viewportWidth && leftPosition < 0) {
            // If width exceeds viewport, make element full width with padding
            leftPosition = 0;
            // Adjust width to fit viewport with padding
            optionsElement.css('max-width', 'calc(100vw - 20px)');
        }

        optionsElement.css({
            position: 'absolute',
            //top: (offset.top + scrollTop) - ((targetItem.outerHeight() * 2) + 3), // Position it just below the target item
            top: topPosition, // Position it just below the target item
            //left: offset.left - 165,                          // Align it horizontally with the target item
            left: leftPosition,                          // Align it horizontally with the target item
            zIndex: 999991                                // Ensure it is on top of other elements
        }).show(); // Optionally show the element if it's initially hidden

        setTimeout(function () {
            // Check visibility within the container
            var mainContainerHeight = $('.wtai-keyword-pipeline-main-wrap').outerHeight();
            var mainContainerScrollTop = $('.wtai-keyword-pipeline-main-wrap').scrollTop();

            optionsHeight = optionsElement.outerHeight(); // recalculate height

            var height_overflow = '';
            // Adjust height if the options element is not fully visible
            if ((topPosition + optionsHeight + 70) > (mainContainerScrollTop + mainContainerHeight)) {
                // Resize so that it fits inside the viewport
                optionsHeight = mainContainerScrollTop + mainContainerHeight - topPosition - 20; // Adjust height minus some padding
                optionsElement.find('.wtai-cbp-trigger-action-select-options-inner').addClass('wtai-has-overflow');

                height_overflow = 'overflow';
            } else {
                optionsElement.find('.wtai-cbp-trigger-action-select-options-inner').removeClass('wtai-has-overflow');
            }

            //console.log('optionsHeight: ' + optionsHeight + ' > height_overflow: ' + height_overflow);
            //console.log('HEIGHTS: ' + (topPosition + optionsHeight) + ' > ' + (mainContainerScrollTop + mainContainerHeight));
        }, 100);
    }

    $(document).on('click', '.wtai-cbp-trigger-action-select-label', function () {
        var current_state = $(this).attr('data-state');
        var index = $(this).attr('data-index');
        var targetItem = $(this);

        if (current_state == '') {
            current_state = 'hidden';
        }

        if ($('.wtai-cbp-trigger-action-select-options-' + index).length) {
            var optionsElement = $('.wtai-cbp-trigger-action-select-options-' + index);

            if (current_state == 'hidden') {
                $('.wtai-cbp-trigger-action-select-options').hide();
                $('.wtai-cbp-trigger-action-select-label').attr('data-state', 'hidden');

                positionTriggerActionSelect(targetItem, optionsElement);

                $(this).attr('data-state', 'shown');
            } else {
                $('.wtai-cbp-trigger-action-select-options').hide();
                $('.wtai-cbp-trigger-action-select-label').attr('data-state', 'hidden');
            }
        }
    });

    /*$(document).on('click', '.wtai-apply-all-trigger-action-btn', function () {
        var parent = $(this).closest('.wtai-apply-all-trigger-action-wrap');
        parent.find('.wtai-apply-all-trigger-action-option-btn').trigger('click');
    });*/

    $(document).on('click', '.wtai-apply-all-trigger-action-option-btn', function () {
        var parent = $(this).closest('.wtai-apply-all-trigger-action-wrap');
        var current_state = $(this).attr('data-state');

        if (current_state == '') {
            current_state = 'hidden';
        }

        if (parent.find('.wtai-apply-all-trigger-action-btn-options-wrap').length) {
            if (current_state == 'hidden') {
                parent.find('.wtai-apply-all-trigger-action-btn-options-wrap').show();
                $(this).attr('data-state', 'shown');
            } else {
                parent.find('.wtai-apply-all-trigger-action-btn-options-wrap').hide();
                $(this).attr('data-state', 'hidden');
            }
        }
    });

    // Close the .wtai-apply-all-trigger-action-btn-options-wrap when clicking outside. Also check if the clicked element is the .wtai-apply-all-trigger-action-option-btn or an element inside the .wtai-apply-all-trigger-action-btn  .
    $(document).on('click', function (event) {
        if (!$(event.target).closest('.wtai-apply-all-trigger-action-btn-options-wrap').length
            && (!$(event.target).hasClass('wtai-apply-all-trigger-action-option-btn')
                && !$(event.target).closest('.wtai-apply-all-trigger-action-btn').length)
            && !$(event.target).hasClass('wtai-btn-arrow-down-ico')) {
            $('.wtai-apply-all-trigger-action-btn-options-wrap').hide();
            $('.wtai-apply-all-trigger-action-option-btn').attr('data-state', 'hidden');
        }
    });

    $(document).on('click', '.wtai-cbp-keyword-info-wrap', function () {
        var current_state = $(this).attr('data-state');
        var index = $(this).attr('data-index');
        var targetItem = $(this);

        if (current_state == '') {
            current_state = 'hidden';
        }

        if (
            ($(this).closest('.wtai-cbp-keyword-box-wrap').hasClass('wtai-cbp-keyword-optimized') && $(this).closest('.wtai-cbp-flex-cell-cluster').hasClass('wtai-cluster-editing')) ||
            $(this).closest('.wtai-cbp-flex-cell-cluster').hasClass('wtai-cbp-keyword-fixed')
        ) {
            return;
        }

        if ($('.wtai-cbp-more-data-wrap-' + index).length) {
            var moreDataWrap = $('.wtai-cbp-more-data-wrap-' + index);

            if (current_state == 'hidden') {
                $('.wtai-cbp-more-data-wrap').hide();
                $('.wtai-keyword-serp-wrap').hide();

                positionMoreDataWrap(targetItem, moreDataWrap);

                $('.wtai-cbp-keyword-info-wrap').attr('data-state', 'hidden');
                $(this).attr('data-state', 'shown');
            } else {
                $('.wtai-cbp-more-data-wrap').hide();
                $('.wtai-keyword-serp-wrap').hide();

                $('.wtai-cbp-keyword-info-wrap').attr('data-state', 'hidden');
            }
        }
    });

    //bindScrollEventMoreDataWrap();
    function bindScrollEventMoreDataWrap() {
        var isScrollBound = false; // Flag to track if the scroll event has been bound
    
        // Function to update the position of moreDataWrap
        function updatePosition() {
            var index = $('.wtai-cbp-keyword-info-wrap[data-state="shown"]').attr('data-index');
    
            if (index !== undefined) {
                var targetItem = $('.wtai-cbp-keyword-info-wrap[data-index="' + index + '"]');
                var moreDataWrap = $('.wtai-cbp-more-data-wrap-' + index);
    
                if (moreDataWrap.is(':visible')) {
                    positionMoreDataWrap(targetItem, moreDataWrap);
                }
            }
        }
    
        // Use the custom debounce function
        var debouncedUpdatePosition = customDebounce(updatePosition, 100);
    
        // Dynamically bind scroll events
        function bindScrollEvents() {
            if (isScrollBound) return; // Exit if already bound
    
            var containerWrap = $('.wtai-keyword-pipeline-cbp-container-wrap');
            var innerScrolledWrap = $('.wtai-keyword-pipeline-content-inner-scrolled-wrap');
    
            // Check if both elements are ready to bind
            var isContainerBound = false;
            var isInnerScrolledBound = false;
    
            if (containerWrap.length) {
                containerWrap.on('scroll', debouncedUpdatePosition);
                isContainerBound = true;
            } else {
                setTimeout(bindScrollEvents, 100); // Retry if the element isn't ready
            }
    
            if (innerScrolledWrap.length) {
                innerScrolledWrap.on('scroll', debouncedUpdatePosition);
                isInnerScrolledBound = true;
            } else {
                setTimeout(bindScrollEvents, 100); // Retry if the element isn't ready
            }
    
            // Set the flag only if both bindings are done
            isScrollBound = isContainerBound && isInnerScrolledBound;
        }
    
        bindScrollEvents();
    }       

    function positionMoreDataWrap(targetItem, moreDataWrap) {
        var targetOffset = targetItem.offset();
        var scrollTop = $('.wtai-keyword-pipeline-main-wrap').scrollTop();
        var scrollLeft = $('.wtai-keyword-pipeline-content-inner-scrolled-wrap').scrollLeft(); // Get the horizontal scroll position

        var screenWidth = $(window).width();

        var leftOffset = 160;
        var topOffset = 68;
        if( screenWidth <= 960 && screenWidth > 768 ){
            leftOffset = 36
            topOffset = 68;
        } else if( screenWidth <= 768 ){
            leftOffset = 9;
            topOffset = 88;
        }

        moreDataWrap.css({
            position: 'absolute',
            //top: (targetOffset.top + scrollTop) - ((targetItem.outerHeight() * 2) - 14),
            top: (targetOffset.top + scrollTop + targetItem.outerHeight()) - topOffset,
            //left: targetOffset.left - leftOffset,
            left: (targetOffset.left + scrollLeft) - leftOffset, // Adjusted to include scrollLeft
            zIndex: 1000
        }).show();
    }

    $(document).on('mouseenter', '.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item', function () {
        if ($('.wtai-keyword-pipeline-general-loader-wrap').hasClass('wtai-loading-content')) {
            return;
        }

        $('.wtai-keyword-pool-more-data-wrap').removeClass('wtai-keyword-pool-more-data-wrap-visible');

        var targetItem = $(this);

        maybeShowKeywordPoolMoreData(targetItem)
    }).on('mouseleave', '.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item', function (e) {
        if ($('.wtai-keyword-pipeline-cbp-pool-list-wrap').hasClass('wtai-kp-dragging-ongoing')) {
            return;
        }

        if ($('.wtai-keyword-pool-more-data-wrap.wtai-cbp-pool-list-item-dragged').length > 0) {
            return;
        }

        if ($(e.relatedTarget).closest('.wtai-keyword-pool-more-data-wrap').length ||
            $(e.relatedTarget).closest('.wtai-keyword-pipeline-cbp-pool-list-item').length) {
            return;
        }


        $('.wtai-keyword-pool-more-data-wrap').hide(); // Hide current
        $('.wtai-keyword-pool-more-data-wrap').removeClass('wtai-keyword-pool-more-data-wrap-visible');
    });

    $(document).on('mouseover', function(e) {
        if($('.wtai-keyword-pipeline-cbp-pool-list-wrap').length <= 0) {
            return;
        }

        if ($('.wtai-keyword-pipeline-cbp-pool-list-wrap').hasClass('wtai-kp-dragging-ongoing')) {
            return;
        }

        if ($('.wtai-keyword-pool-more-data-wrap.wtai-cbp-pool-list-item-dragged').length > 0) {
            return;
        }

        // Check conditions for the element to be hidden
        if (!$(e.target).closest('.wtai-keyword-pool-more-data-wrap').length &&
            !$(e.target).closest('.wtai-keyword-pipeline-cbp-pool-list-item').length) {
            $('.wtai-keyword-pool-more-data-wrap').hide(); // Hide current
            $('.wtai-keyword-pool-more-data-wrap').removeClass('wtai-keyword-pool-more-data-wrap-visible');
        }
    });

    $(document).on('click', '.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item', function () {
        if ($('.wtai-keyword-pipeline-general-loader-wrap').hasClass('wtai-loading-content')) {
            return;
        }

        $('.wtai-keyword-pool-more-data-wrap').removeClass('wtai-keyword-pool-more-data-wrap-visible');

        var targetItem = $(this);

        maybeShowKeywordPoolMoreData(targetItem)
    });

    function maybeShowKeywordPoolMoreData(targetItem) {

        if ($('.wtai-keyword-pipeline-general-loader-wrap').hasClass('wtai-loading-content')) {
            return;
        }

        if ($('.wtai-keyword-pipeline-cbp-pool-list-wrap').hasClass('wtai-kp-dragging-ongoing')) {
            return;
        }

        if( targetItem === undefined ){
            return;
        }

        var index = targetItem.attr('data-index');

        if ($('.wtai-keyword-pool-more-data-wrap-' + index).length) {
            var offset = targetItem.offset();

            $('.wtai-keyword-pool-more-data-wrap').hide(); // Hide all
            var scrollTop = $('.wtai-keyword-pipeline-main-wrap').scrollTop(); // Current scroll position of the page

            var screenWidth = $(window).width();
            var leftOffset = 163;
            var topOffSet = 60;
            if( screenWidth <= 960 && screenWidth > 768 ){
                leftOffset = 36;
                topOffSet = 60;
            } else if( screenWidth <= 768 ){
                leftOffset = 9;
                topOffSet = 80;
            }

            var keywordHoverHeight = parseInt( $('.wtai-keyword-pool-more-data-wrap-' + index).height() ) + topOffSet;

            // Height if fixed ellipses: 172;
            //console.log('keywordHoverHeight ' + keywordHoverHeight);

            $('.wtai-keyword-pool-more-data-wrap-' + index).css({
                position: 'absolute',
                //top: (offset.top + scrollTop) - (targetItem.outerHeight() + 142), // Position it just below the target item
                top: (offset.top + scrollTop) - (targetItem.outerHeight() + keywordHoverHeight), // Position it just below the target item
                left: offset.left - leftOffset,                          // Align it horizontally with the target item
                zIndex: 1000                                // Ensure it is on top of other elements
            }).show(); // Optionally show the element if it's initially hidden

            $('.wtai-keyword-pool-more-data-wrap-' + index).addClass('wtai-keyword-pool-more-data-wrap-visible');
        }
    }

    bindScrollEventKeywordPoolMoreDataWrap();
    function bindScrollEventKeywordPoolMoreDataWrap() {
        // Dynamically look for existence and then bind
        var scrolledWrap = $('.wtai-keyword-pipeline-content-inner-scrolled-wrap');
        if (scrolledWrap.length) {
            scrolledWrap.on('scroll', function () {
                var visibleWrap = $('.wtai-keyword-pool-more-data-wrap-visible');

                if (visibleWrap.length) {
                    var index = visibleWrap.attr('data-index');

                    var targetItem = $('.wtai-keyword-pipeline-cbp-pool-list-item-' + index);

                    maybeShowKeywordPoolMoreData(targetItem);
                }
            });
        } else {
            // Retry if element is not ready
            setTimeout(maybeShowKeywordPoolMoreData, 100);
        }
    }

    // Function to hide the overlay
    function hideKeywordPoolMoreDataOverlay() {
        $('.wtai-keyword-pool-more-data-wrap').hide();
        $('.wtai-keyword-pool-more-data-wrap').removeClass('wtai-keyword-pool-more-data-wrap-visible');
    }

    // Click event for opening or interacting with the overlay
    $(document).on('click', '.wtai-keyword-pipeline-cbp-pool-info-hover-wrap .wtai-keyword-pool-more-data-wrap', function (event) {
        event.stopPropagation();
        // You can perform any specific action here if needed
        //console.log('Overlay clicked');
    });

    // Click event for the document to hide the overlay when clicking outside
    $(document).on('click', function (event) {
        if (!$(event.target).closest('.wtai-keyword-pool-more-data-wrap').length) {
            // If the clicked element is not inside `.wtai-keyword-pool-more-data-wrap`, hide it
            hideKeywordPoolMoreDataOverlay();
        }
    });

    function closeTriggerActionDropdowns() {
        $('.wtai-cbp-trigger-action-select-options').hide();
        $('.wtai-cbp-trigger-action-select-label').attr('data-state', 'hidden');

        $('.wtai-apply-all-trigger-action-btn-options-wrap').hide();
        $('.wtai-apply-all-trigger-action-option-btn').attr('data-state', 'hidden');
    }

    $(document).on('mouseup', function (e) {
        // Close trigger action dropdown.
        var trigger_action_wrap = $('.wtai-cbp-trigger-action-select-options');
        var trigger_action_wrap2 = $('.wtai-cbp-trigger-action-select-label');
        if ((!trigger_action_wrap.is(e.target) && trigger_action_wrap.has(e.target).length === 0) && (!trigger_action_wrap2.is(e.target) && trigger_action_wrap2.has(e.target).length === 0)) {
            closeTriggerActionDropdowns();
        }

        // Close trigger action dropdown.
        var more_action_wrap = $('.wtai-cbp-keyword-info-wrap');
        if (!more_action_wrap.is(e.target) && more_action_wrap.has(e.target).length === 0) {
            $('.wtai-cbp-more-data-wrap').hide();
            $('.wtai-keyword-serp-wrap').hide();
            $('.wtai-cbp-keyword-info-wrap').attr('data-state', 'hidden');
        }

        // Close trigger action dropdown.
        var pool_filter = $('.wtai-keyword-pool-selected-filter');
        var pool_filter_options = $('.wtai-keyword-pool-filter-options-wrap');
        if ((!pool_filter.is(e.target) && pool_filter.has(e.target).length === 0) && (!pool_filter_options.is(e.target) && pool_filter_options.has(e.target).length === 0)) {
            $('.wtai-keyword-pool-filter-options-wrap').hide();
        }

        // Close trigger action dropdown.
        var cbp_filter = $('.wtai-ko-pipeline-edit-actions-wrap .wtai-cbp-filter-btn');
        var cbp_filter_options = $('.wtai-cbp-arrangement-dropdown-wrap');
        if ((!cbp_filter.is(e.target) && cbp_filter.has(e.target).length === 0) && (!cbp_filter_options.is(e.target) && cbp_filter_options.has(e.target).length === 0)) {
            $('.wtai-cbp-arrangement-dropdown-wrap').hide();
        }
    });

    $(document).on('click', '.wtai-keyword-pipeline-cbp-pool-select .wtai-keyword-pool-selected-filter', function () {
        var parent = $(this).closest('.wtai-keyword-pipeline-cbp-pool-select');
        if (parent.find('.wtai-keyword-pool-filter-options-wrap').is(':visible')) {
            parent.find('.wtai-keyword-pool-filter-options-wrap').hide();
        }
        else {
            $('.wtai-keyword-pool-filter-options-wrap').hide();
            parent.find('.wtai-keyword-pool-filter-options-wrap').show();
        }
    });

    $(document).on('click', '.wtai-ko-pipeline-edit-actions-wrap .wtai-cbp-filter-btn', function () {
        if ($(this).hasClass('wtai-disabled')) {
            return;
        }

        if ($(this).hasClass('wtai-disabled-btn')) {
            return;
        }

        var parent = $(this).closest('.wtai-ko-pipeline-edit-actions-wrap');
        if (parent.find('.wtai-cbp-arrangement-dropdown-wrap').is(':visible')) {
            parent.find('.wtai-cbp-arrangement-dropdown-wrap').hide();
        }
        else {
            $('.wtai-cbp-arrangement-dropdown-wrap').hide();
            parent.find('.wtai-cbp-arrangement-dropdown-wrap').show();
        }
    });

    $(document).on('mouseenter', '.wtai-keyword-pipeline-cbp-container-wrap .wtai-cbp-flex-cell-cluster', function () {
        var cluster = $(this).attr('data-cluster');

        if ($(this).hasClass('wtai-cbp-has-data') == false) {
            return;
        }

        if ($(this).hasClass('wtai-cluster-non-editable') == true) {
            return;
        }

        // Disable hover in snapshot mode.
        if ($(this).closest('.wtai-keyword-pipeline-cluster-based-pipelines-wrap').hasClass('wtai-snapshot-enabled') == true) {
            return;
        }

        // Disable hover if general loader is visible.
        if( $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').hasClass('wtai-loading-content') ){
            return;
        }

        if( cluster == 'custom_new' ){
            return;
        }

        if ($('.wtai-keyword-pipeline-cbp-container-wrap .wtai-cbp-flex-cell-cluster-' + cluster).length) {
            //wtai-cluster-editing
            if ($('.wtai-keyword-pipeline-cbp-container-wrap .wtai-cbp-flex-cell-cluster-' + cluster).hasClass('wtai-cluster-editing')) {
                return;
            }

            $('.wtai-keyword-pipeline-cbp-container-wrap .wtai-cbp-flex-cell-cluster').removeClass('wtai-cluster-hovered');

            $('.wtai-keyword-pipeline-cbp-container-wrap .wtai-cbp-flex-cell-cluster-' + cluster).addClass('wtai-cluster-hovered');
        }
    }).on('mouseleave', '.wtai-keyword-pipeline-cbp-container-wrap .wtai-cbp-flex-cell-cluster', function () {
        $('.wtai-keyword-pipeline-cbp-container-wrap .wtai-cbp-flex-cell-cluster').removeClass('wtai-cluster-hovered');
    });

    function setOtherPipelinesToNonEditable(cluster) {
        // Set other clusters to non editable.
        $('.wtai-cbp-flex-cell-cluster').each(function () {
            var loop_cluster = $(this).attr('data-cluster');

            if (loop_cluster != cluster) {
                $('.wtai-cbp-flex-cell-cluster-' + loop_cluster).addClass('wtai-cluster-non-editable');

                if ($(this).find('.wtai-cbp-edit-overlay').length) {
                    $(this).find('.wtai-cbp-edit-overlay').show();
                }
            }
        });
    }

    $(document).on('click', '.wtai-cbp-edit-btn', function () {
        $('.wtai-keyword-pool-full-tooltip-wrap').hide();

        var cluster = $(this).attr('data-cluster');

        if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length) {
            // Set other clusters to non editable.
            setOtherPipelinesToNonEditable(cluster);

            // Close edit mode for other clusters if there are any. Only one cluster edit is allowed.
            resetKeywordPipelineEditingClusters([cluster]);

            // Hide the top actions.
            $(this).closest('.wtai-ko-pipeline-edit-actions-wrap').hide();

            // Hide the bottom actions.
            if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-bottom-actions-wrap').length) {
                $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-bottom-actions-wrap').hide();
            }

            let hasItemAboveCurrentlyOptimizing = false;

            // Hide cluster info
            if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-keyword-box-wrap').length) {
                $('.wtai-cbp-flex-cell-cluster-' + cluster).each(function () {
                    if ($(this).hasClass('wtai-cbp-footer-cell')) {

                    } else {
                        var keywordText = $(this).find('.wtai-cbp-keyword-text').text().trim();

                        if ($(this).find('.wtai-cbp-keyword-box-wrap').length) {
                            var infoBox = $(this).find('.wtai-cbp-keyword-box-wrap');

                            if (!infoBox.hasClass('wtai-cbp-keyword-active') &&
                                !infoBox.hasClass('wtai-cbp-keyword-box-empty')
                            ) {
                                hasItemAboveCurrentlyOptimizing = true;
                            }

                            if (infoBox.hasClass('wtai-cbp-keyword-optimized') == false) {
                                infoBox.hide();
                            }

                            if (keywordText == '') {
                                infoBox.hide();
                            }

                            let currentKeywordFixed = true
                            if (hasItemAboveCurrentlyOptimizing) {
                                currentKeywordFixed = false
                            } else {
                                if (infoBox.hasClass('wtai-cbp-keyword-box-wrap-low')) {
                                    currentKeywordFixed = false;
                                }
                            }

                            currentKeywordFixed = false; // always show edit box for now.

                            // show info box if it is active
                            if (
                                infoBox.hasClass('wtai-cbp-keyword-active') &&
                                currentKeywordFixed
                            ) {
                                infoBox.closest('.wtai-cbp-flex-cell-cluster')
                                    .addClass('wtai-cbp-keyword-fixed')
                                    .addClass('wtai-cluster-editing');
                                infoBox.show();
                            }
                        }
                    }
                });
            }

            // Show edit box.
            if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length) {
                $('.wtai-cbp-flex-cell-cluster-' + cluster).each(function () {
                    if ($(this).hasClass('wtai-cbp-footer-cell')) {
                    } else {
                        var keywordText = $(this).find('.wtai-cbp-keyword-text').text().trim();

                        var do_show_edit = true;
                        if ($(this).find('.wtai-cbp-keyword-box-wrap').length) {
                            var infoBox = $(this).find('.wtai-cbp-keyword-box-wrap');
                            if (infoBox.hasClass('wtai-cbp-keyword-optimized')) {
                                do_show_edit = false;
                            }

                            if (
                                infoBox
                                    .closest('.wtai-cbp-flex-cell-cluster').hasClass('wtai-cbp-keyword-fixed')
                                // .hasClass('wtai-cbp-keyword-active') 
                            ) { // dev - If the keyword is active, then don't show the edit box.
                                do_show_edit = false;
                            }
                        }

                        if (keywordText === '') {
                            do_show_edit = true;
                        }

                        if (do_show_edit) {
                            if (keywordText != '') {
                                // Set correct sub txt data in edit mode.
                                var keyword_data = getKeywordDataFromAllPipelineKeywordDetails( keywordText );

                                //console.log('keyword_data display on click pencil icon: ', keyword_data);

                                $(this).find('.wtai-cbp-keyword-edit-text').text(keywordText);

                                if( keyword_data ){
                                    if( $(this).find('.wtai-cbp-keyword-subtext-level').hasClass('wtai-cbp-keyword-subtext-level-has-state') ){
                                        // Skip
                                    } else {
                                        $(this).find('.wtai-cbp-keyword-subtext-level').text(keyword_data.level_label);
                                    }
                                    
                                    $(this).find('.wtai-cbp-keyword-subtext-volume').text(keyword_data.volume_label);
                                }
                            } else {
                                $(this).find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-drag-mode');
                                $(this).find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-cbp-keyword-edit-item-initial-wrap');
                                $(this).addClass('wtai-cbp-custom-draggable-cell');
                                $(this).find('.wtai-cbp-keyword-box-wrap').removeClass('wtai-cbp-keyword-optimized');
                            }

                            $(this).find('.wtai-cbp-keyword-edit-wrap').show();
                        }

                        // Make cell draggable.
                        $(this).addClass('wtai-cbp-custom-draggable-cell');
                        $(this).addClass('ui-droppable');
                    }
                });
            }

            $('.wtai-cbp-flex-cell-cluster-' + cluster).removeClass('wtai-cluster-hovered');
            $('.wtai-cbp-flex-cell-cluster-' + cluster).addClass('wtai-cluster-editing');

            load_ko_optimized_ko_box_tooltip( true );

            // Disable save button.
            disableKeywordPipelineSaveBtn(cluster);

            setKeywordDraggablePool();
            makeKeywordsSortableInPipeline();

            handleStateOfSortingForCustomPipeline(cluster);

            $(this).trigger('wtai-cluster-changed', {
                cluster: cluster,
            });
        }
    });

    $(document).on('click', '.wtai-cbp-close-btn', function () {
        if( $(this).hasClass('wtai-disabled') ){
            return;
        }

        var cluster = $(this).attr('data-cluster');

        if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length) {
            // Return currently editing items to pool.
            $('.wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-keyword-edit-item-wrap').each(function () {
                var pipeline_keyword = $(this).find('.wtai-cbp-keyword-edit-text').text().trim();

                if (pipeline_keyword != '') {
                    returnKeywordToPool(pipeline_keyword);
                }
            });

            if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-ko-pipeline-edit-actions-wrap').length) {
                $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-ko-pipeline-edit-actions-wrap').show(); // Show the bottom actions.
            }

            if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-bottom-actions-wrap').length) {
                $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-bottom-actions-wrap').show(); // Show the bottom actions.
            }

            // Show cluster info
            if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-keyword-box-wrap').length) {
                $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-keyword-box-wrap').show();
            }

            // Hide edit box.
            if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-keyword-edit-wrap').length) {
                $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-keyword-edit-wrap').hide();
            }

            var cluster_label = $(this).closest('.wtai-cbp-topic-keyword-cell').find('.wtai-cbp-topic-keyword-text').attr('data-original-text');

            $(this).closest('.wtai-cbp-topic-keyword-cell').find('.wtai-cbp-topic-keyword-text').text(cluster_label);

            $('.wtai-cbp-flex-cell-cluster-' + cluster).removeClass('wtai-cluster-editing').removeClass('wtai-cbp-keyword-fixed');

            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-edit-mode');
            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-drag-mode');
            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-cbp-keyword-edit-item-initial-wrap');

            $('.wtai-cbp-flex-cell-cluster-' + cluster).addClass('wtai-cbp-custom-draggable-cell');
            $('.wtai-cbp-flex-cell-cluster-' + cluster).addClass('ui-droppable');
            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-keyword-edit-text').text('');

            if (cluster == 'custom_new') {
                $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-custom-cluster-info-wrap').addClass('wtai-cbp-custom-cluster-info-active');
            } else {
                $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-custom-cluster-info-wrap').removeClass('wtai-cbp-custom-cluster-info-active');
            }

            if ($('.wtai-keyword-pipeline-cbp-pool-list-item.wtai-dropped-item-' + cluster).length) {
                $('.wtai-keyword-pipeline-cbp-pool-list-item.wtai-dropped-item-' + cluster).removeClass('wtai-dropped-item');
                $('.wtai-keyword-pipeline-cbp-pool-list-item.wtai-dropped-item-' + cluster).removeClass('wtai-dropped-item-' + cluster);
            }

            // return to original text.
            $('.wtai-cbp-flex-cell-cluster-' + cluster).each(function () {
                var original_keyword_text = $(this).find('.wtai-cbp-keyword-text').attr('data-original-text');
                $(this).find('.wtai-cbp-keyword-text').text(original_keyword_text);

                $(this).find('.wtai-cbp-keyword-edit-wrap .wtai-cbp-keyword-edit-text').text(original_keyword_text);
                $(this).find('.wtai-cbp-keyword-edit-wrap').attr('data-state', 'initial');
            });

            // Remove edit mode disabled for other cluster.
            $('.wtai-cbp-flex-cell-cluster').removeClass('wtai-cluster-non-editable');
            $('.wtai-cbp-flex-cell-cluster .wtai-cbp-edit-overlay').hide();

            // Remove disable of arrangement filter.
            $('.wtai-cbp-filter-btn').removeClass('wtai-disabled');

            setKeywordDraggablePool();

            handlePipelineAndPoolKeywords();

            load_ko_optimized_ko_box_tooltip( false );
        }
    });

    function resetKeywordPipelineEditingClusters(skip_cluster = []) {
        $('.wtai-cbp-flex-cell-cluster.wtai-cluster-editing').each(function () {
            var cluster = $(this).attr('data-cluster');

            // Skip the current iteration if the cluster is in the skip_cluster array
            if (skip_cluster.includes(cluster)) {
                return; // continue to next iteration
            }

            if ($(this).find('.wtai-ko-pipeline-edit-actions-wrap').length) {
                $(this).find('.wtai-ko-pipeline-edit-actions-wrap').show(); // Show the bottom actions.
            }

            if ($(this).find('.wtai-cbp-bottom-actions-wrap').length) {
                $(this).find('.wtai-cbp-bottom-actions-wrap').show(); // Show the bottom actions.
            }

            if ($(this).find('.wtai-cbp-keyword-box-wrap').length) {
                $(this).find('.wtai-cbp-keyword-box-wrap').show();
            }

            if ($(this).find('.wtai-cbp-keyword-edit-wrap').length) {
                $(this).find('.wtai-cbp-keyword-edit-wrap').hide();
            }

            if ($(this).closest('.wtai-cbp-topic-keyword-cell').find('.wtai-cbp-topic-keyword-text').length) {
                var cluster_label = $(this).closest('.wtai-cbp-topic-keyword-cell').find('.wtai-cbp-topic-keyword-text').attr('data-original-text');

                $(this).closest('.wtai-cbp-topic-keyword-cell').find('.wtai-cbp-topic-keyword-text').text(cluster_label);
            }

            $(this).removeClass('wtai-cluster-editing').removeClass('wtai-cbp-keyword-fixed')

            $(this).find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-edit-mode');
            $(this).find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-drag-mode');
            $(this).find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-cbp-keyword-edit-item-initial-wrap');
        });
    }

    $(document).on('click', '.wtai-cbp-lock-btn', function () {
        var btn = $(this);

        if( btn.hasClass('wtai-disabled') ){
            return;
        }

        var current_state = 'unlocked';
        var lock_action = '';
        if ($(this).hasClass('wtai-cbp-lock-btn-locked')) {
            current_state = 'locked';
            lock_action = 'unlock';
        } else {
            lock_action = 'lock';
        }

        var btnElem = $(this);
        var parent_wrap = btnElem.closest('.wtai-cbp-flex-cell-cluster');
        var cluster = btnElem.attr('data-cluster');
        var pipeline_id = btnElem.attr('data-pipeline-id');

        if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length <= 0) {
            return;
        }

        // Set other clusters to non editable.
        setOtherPipelinesToNonEditable(cluster);

        var header_wrap = $('.wtai-keyword-pipeline-cluster-based-pipelines-list-header-wrap .wtai-cbp-flex-cell-cluster-' + cluster);

        var wtai_nonce = get_wp_nonce();

        var data = {
            action: 'wtai_lock_or_unlock_keyword_pipeline',
            record_id: $('#wtai-edit-post-id').val(),
            record_type: $('#wtai-record-type').val(),
            wtai_nonce: wtai_nonce,
            pipeline_id: pipeline_id,
            lock_action: lock_action,
        };

        btn.addClass('wtai-disabled');

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: data,
            beforeSend: function () {
                // Add loader to the cluser
                header_wrap.find('.wtai-cbp-loader').show();
            },
            success: function (data) {
                // Close edit mode for other clusters if there are any. Only one cluster edit is allowed.
                resetKeywordPipelineEditingClusters();

                if (current_state == 'locked') {
                    if ($('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-top-actions-wrap').length) {
                        $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-top-actions-wrap').removeClass('wtai-cbp-top-actions-wrap-locked');
                    }

                    btnElem.removeClass('wtai-cbp-lock-btn-locked').addClass('wtai-cbp-lock-btn-unlocked');
                    btnElem.find('.wtai-cbp-lock-ico').removeClass('wtai-cbp-lock-ico-locked').addClass('wtai-cbp-lock-ico-unlocked');
                } else {
                    if ($('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-top-actions-wrap').length) {
                        $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-top-actions-wrap').addClass('wtai-cbp-top-actions-wrap-locked');
                    }

                    btnElem.removeClass('wtai-cbp-lock-btn-unlocked').addClass('wtai-cbp-lock-btn-locked');
                    btnElem.find('.wtai-cbp-lock-ico').removeClass('wtai-cbp-lock-ico-unlocked').addClass('wtai-cbp-lock-ico-locked');
                }

                // Remove edit mode disabled for other cluster.
                $('.wtai-cbp-flex-cell-cluster').removeClass('wtai-cluster-non-editable');
                $('.wtai-cbp-flex-cell-cluster .wtai-cbp-edit-overlay').hide();

                // Hide the loader
                header_wrap.find('.wtai-cbp-loader').hide();

                btn.removeClass('wtai-disabled');

                load_ko_lock_unlock_button_tooltip();

            }
        });
    });

    $(document).on('click', '.wtai-cbp-trash-btn', function () {
        var trashBtn = $(this);
        var cluster = trashBtn.attr('data-cluster');
        var pipeline_id = trashBtn.attr('data-pipeline-id');

        if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length) {
            // Display confirmation popup for deletion.
            $('.wtai-cbp-delete-confirmation-proceed-btn').attr('data-pipeline-id', pipeline_id);
            $('.wtai-cbp-delete-confirmation-proceed-btn').attr('data-cluster', cluster);
            $('.wtai-cbp-delete-confirmation-wrap').show();
            $('.wtai-cbp-delete-confirmation-overlay-wrap').show();
        }

        if ($('.wtai-keyword-pipeline-cluster-based-pipelines-list-wrap .wtai-cbp-top-edit-actions-wrap').length <= 0) {
            $('.wtai-keyword-pipeline-cbp-headline').hide();
        }
    });

    $(document).on('click', '.wtai-cbp-delete-confirmation-cancel-btn', function () {
        $('.wtai-cbp-delete-confirmation-wrap').hide();
        $('.wtai-cbp-delete-confirmation-overlay-wrap').hide();
        $('.wtai-cbp-delete-confirmation-proceed-btn').attr('data-pipeline-id', '');
        $('.wtai-cbp-delete-confirmation-proceed-btn').attr('data-cluster', '');
    });

    $(document).on('click', '.wtai-cbp-delete-confirmation-proceed-btn', function () {
        $('.wtai-keyword-pool-full-tooltip-wrap').hide();

        var cluster = $(this).attr('data-cluster');

        if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-trash-btn').length) {
            // Set other clusters to non editable.
            setOtherPipelinesToNonEditable(cluster);

            var parent_wrap = $('.wtai-cbp-flex-cell-cluster-' + cluster);

            $('.wtai-cbp-delete-confirmation-wrap').hide();
            $('.wtai-cbp-delete-confirmation-overlay-wrap').hide();

            var trashBtn = $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-trash-btn');
            var cluster = trashBtn.attr('data-cluster');
            var pipeline_id = trashBtn.attr('data-pipeline-id');
            var data_type = trashBtn.attr('data-type');

            var cbp_last_item_index = $('.wtai-last-cbp-item-index').val();
            var max_cluster_count = $('.wtai-max-cluster-count').val();

            //console.log('pipeline_id ' + pipeline_id);
            //console.log('cluster ' + cluster);

            var wtai_nonce = get_wp_nonce();

            var record_id = $('#wtai-edit-post-id').val();

            var data = {
                action: 'wtai_delete_keyword_pipeline',
                record_id: record_id,
                record_type: $('#wtai-record-type').val(),
                wtai_nonce: wtai_nonce,
                pipeline_id: pipeline_id,
                cbp_last_item_index: cbp_last_item_index,
            };

            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_KEYWORD_OBJ.ajax_url,
                data: data,
                beforeSend: function () {
                    // Add loader to the cluser
                    parent_wrap.find('.wtai-cbp-loader').show();
                },
                success: function (data) {
                    // Add cluster pipelines in the pool.
                    $('.wtai-cbp-flex-cell-cluster-' + cluster).each(function () {
                        var parent = $(this);
                        var parent_edit_wrap = parent.find('.wtai-cbp-keyword-edit-wrap');
                        var info_wrap_index = parent.find('.wtai-cbp-keyword-info-wrap').attr('data-index');

                        var keyword = parent_edit_wrap.find('.wtai-cbp-keyword-edit-text').text().trim();

                        returnKeywordToPool(keyword);
                    });

                    $('.wtai-cbp-flex-cell-cluster-' + cluster).remove();

                    // Hide cluster pased pipeline header.
                    if ($('.wtai-keyword-pipeline-cluster-based-pipelines-list-contents-wrap .wtai-cbp-flex-cell-cluster').length <= 0) {
                        $('.wtai-keyword-pipeline-cbp-headline').addClass('wtai-keyword-pipeline-cbp-headline-hidden');
                    }

                    // Update kwyword optimizing list in Step 1
                    updateOptimizingKeywordsList();

                    // Remove edit mode disabled for other cluster.
                    $('.wtai-cbp-flex-cell-cluster').removeClass('wtai-cluster-non-editable');
                    $('.wtai-cbp-flex-cell-cluster .wtai-cbp-edit-overlay').hide();

                    var current_cluster_count = $('.wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-topic-keyword-cell').length;

                    if (current_cluster_count < max_cluster_count) {
                        $('.wtai-cbp-flex-cell-cluster-custom_new').remove(); // ensure to remove the old custom cluster.

                        // Maybe add empty custom pipeline cluster.
                        if (data.results.empty_custom_pipeline_cluster !== '' && data.results.empty_custom_pipeline_cluster !== undefined) {
                            var empty_results = data.results.empty_custom_pipeline_cluster;

                            if ($('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-header .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data').length > 0) {
                                $(empty_results.header_html).insertBefore('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-header .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data');
                            } else {
                                $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-header').append(empty_results.header_html);
                            }

                            if ($('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-footer .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data').length > 0) {
                                $(empty_results.footer_html).insertBefore('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-footer .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data');
                            } else {
                                $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-footer').append(empty_results.footer_html);
                            }

                            // Content html.
                            $.each(empty_results.content_html_array, function (content_index, content_html) {
                                var content_html_elem = $(content_html);

                                if ($('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data').length > 0) {
                                    $(content_html).insertBefore('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data');
                                } else {
                                    $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index).append(content_html);
                                }
                            });
                        }
                    }

                    // Enable restore for custom pipeline.
                    if (parseInt(data.results.available_clusters_to_restore) > 0) {
                        $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-initial-label').hide();
                        $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-restore-label').show();
                    }

                    // Hide the loader
                    parent_wrap.find('.wtai-cbp-loader').hide();

                    // Update draggable pool.
                    //console.log('make cluster draggable? ' + cluster);

                    var custom_new_cluster = 'custom_new';
                    if (cluster != custom_new_cluster && $('.wtai-cbp-flex-cell-cluster-' + custom_new_cluster).length) {
                        $('.wtai-cbp-flex-cell-cluster-' + custom_new_cluster).addClass('wtai-cbp-custom-draggable-cell');
                        $('.wtai-cbp-flex-cell-cluster-' + custom_new_cluster).addClass('ui-droppable');
                    }

                    setKeywordDraggablePool();

                    // Update KO GRID.
                    var ko_grid_data_array = data.ko_grid_data_array;

                    updateKOGrid( record_id, ko_grid_data_array );
                }
            });
        }
    });

    $(document).on('click', '.wtai-cbp-restore-pipeline-btn', function () {
        var cluster = $(this).attr('data-cluster');
        var elemBtn = $(this);

        hideKeywordPipelineErrorMessage();

        if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-trash-btn').length) {
            // Set other clusters to non editable.
            setOtherPipelinesToNonEditable(cluster);

            var parent_wrap = $('.wtai-cbp-flex-cell-cluster-' + cluster);
            var cbp_last_item_index = $('.wtai-last-cbp-item-index').val();

            var max_cluster_count = $('.wtai-max-cluster-count').val();
            var ranges = $('.wtai-ko-ranges').val();

            var wtai_nonce = get_wp_nonce();

            var record_id = $('#wtai-edit-post-id').val();

            var data = {
                action: 'wtai_restore_keyword_pipeline',
                record_id: record_id,
                record_type: $('#wtai-record-type').val(),
                cbp_last_item_index: cbp_last_item_index,
                wtai_nonce: wtai_nonce,
                ranges: ranges,
            };

            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_KEYWORD_OBJ.ajax_url,
                data: data,
                beforeSend: function () {
                    // Add loader to the cluser
                    parent_wrap.find('.wtai-cbp-loader').show();
                },
                success: function (data) {
                    if (data.error == '1') {
                        showKeywordPipelineErrorMessage(data.message);
                    } else {
                        hideKeywordPipelineErrorMessage();

                        var results = data.results;

                        // Render restored pipeline.
                        // Header
                        $('.wtai-keyword-pipeline-cluster-based-pipelines-list-wrap .wtai-cbp-flex-row-header').append(results.header_html);

                        //Footer
                        $('.wtai-keyword-pipeline-cluster-based-pipelines-list-wrap .wtai-cbp-flex-row-footer').append(results.footer_html);

                        // Content html.
                        $.each(results.content_html_array, function (content_index, content_html) {
                            $('.wtai-keyword-pipeline-cluster-based-pipelines-list-wrap .wtai-cbp-flex-row-' + content_index).append(content_html);
                        });

                        $('.wtai-keyword-pipeline-cbp-info-hover-wrap').append(results.more_data_html);
                        $('.wtai-keyword-pipeline-cbp-trigger-action-hover-wrap').append(results.trigger_action_html);

                        // Delete keywords existing in the pool.
                        $.each(results.all_pipeline_keywords, function (keyword_index, restored_keyword) {
                            removeKeywordFromPool(restored_keyword);
                        });

                        // Update kwyword optimizing list in Step 1
                        updateOptimizingKeywordsList();

                        // Adjust show states.
                        setTriggerActionViewStates();

                        if (parseInt(results.available_clusters_to_restore) > 0) {
                            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-initial-label').hide();
                            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-restore-label').show();
                        } else {
                            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-initial-label').show();
                            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-restore-label').hide();
                        }

                        // Get current cluster count.
                        var current_cluster_count = $('.wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-topic-keyword-cell').length;

                        if (current_cluster_count > max_cluster_count) {
                            $('.wtai-cbp-flex-cell-cluster-custom_new').remove();
                        }

                        // Display the headline cluster if it is hidden.
                        $('.wtai-keyword-pipeline-cbp-headline').removeClass('wtai-keyword-pipeline-cbp-headline-hidden');
                        $('.wtai-keyword-pipeline-cbp-headline').show();

                        // Update KO GRID.
                        var ko_grid_data_array = data.ko_grid_data_array;

                        updateKOGrid( record_id, ko_grid_data_array );
                    }

                    // Remove edit mode disabled for other cluster.
                    $('.wtai-cbp-flex-cell-cluster').removeClass('wtai-cluster-non-editable');
                    $('.wtai-cbp-flex-cell-cluster .wtai-cbp-edit-overlay').hide();

                    resetKeywordPipelineEditingClusters();

                    handlePipelineAndPoolKeywords();       
                    
                    // Attach scroll event to more data wrap.
                    attachScrollEventMoreDataWrap();

                    // Display tooltip for edit pencil.
                    load_ko_edit_pencil_tooltip();

                    // Display trigger actions tooltip.
                    load_keyword_optimization_tooltip();
                    toggle_keyword_optimization_tooltip();

                    // Display tooltip for lock and unlock button.
                    load_ko_lock_unlock_button_tooltip();

                    // Hide the loader
                    parent_wrap.find('.wtai-cbp-loader').hide();
                }
            });
        }
    });

    $(document).on('click', '.wtai-cbp-keyword-edit-btn', function () {
        resetKeywordEditMode();

        var parent = $(this).closest('.wtai-cbp-keyword-edit-wrap');

        parent.find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-edit-mode');
        parent.find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-cbp-keyword-edit-item-initial-wrap');

        var currentText = parent.find('.wtai-cbp-keyword-edit-text').text().trim();

        parent.find('.wtai-cbp-keyword-edit-input-txt').val(currentText).focus();

        var inputElem = parent.find('.wtai-cbp-keyword-edit-input-txt');

        handleKeywordInputCharacterCountLimit(inputElem);

        $('.wtai-cbp-filter-btn').addClass('wtai-disabled');
    });

    $(document).on('click', '.wtai-cbp-keyword-edit-item-wrap .wtai-cbp-keyword-edit-item-keyword-wrap', function (event) {
        // Check if the click is on the close button or the cta button.
        if ($(event.target).hasClass('wtai-cbp-keyword-edit-input-close') || $(event.target).hasClass('wtai-cbp-keyword-edit-item-cta-wrap')) {
            return false;
        }

        if ($(this).closest('.wtai-cbp-keyword-edit-item-wrap').hasClass('wtai-cbp-keyword-edit-item-initial-wrap')) {
            triggerKeywordManualAddSaving();

            resetKeywordEditMode();

            $(this).closest('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-edit-mode');
            $(this).closest('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-cbp-keyword-edit-item-initial-wrap');

            var currentText = $(this).closest('.wtai-cbp-keyword-edit-item-wrap').find('.wtai-cbp-keyword-edit-text').text().trim();

            $(this).closest('.wtai-cbp-keyword-edit-item-wrap').find('.wtai-cbp-keyword-edit-input-txt').val(currentText).focus();

            var inputElem = $(this).closest('.wtai-cbp-keyword-edit-item-wrap').find('.wtai-cbp-keyword-edit-input-txt');

            handleKeywordInputCharacterCountLimit(inputElem);

            $('.wtai-cbp-filter-btn').addClass('wtai-disabled');
        }
    });

    $(document).on('click', '.wtai-cbp-keyword-edit-input-close', function () {
        var parent = $(this).closest('.wtai-cbp-keyword-edit-wrap');

        var currentText = parent.find('.wtai-cbp-keyword-edit-text').text().trim();

        if (currentText == '') {
            parent.find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-drag-mode');
            parent.find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-edit-mode');
        } else {
            parent.find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-edit-mode');
            parent.find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-cbp-keyword-edit-item-initial-wrap');
        }

        parent.find('.wtai-cbp-keyword-edit-input-txt').val('');
        handleKeywordInputCharacterCountLimit(parent.find('.wtai-cbp-keyword-edit-input-txt'));

        // Remove error of input text.
        parent.find('.wtai-cbp-keyword-edit-input-txt').removeClass('wtai-keyword-has-error');

        // Remove loading state of input text.
        parent.find('.wtai-cbp-keyword-edit-input-txt').removeClass('wtai-keyword-is-saving');

        var parentCell = parent.closest('.wtai-cbp-flex-cell-cluster');
        var cluster = parentCell.attr('data-cluster');

        handleButtonStatesForManualSaving( cluster );
        enableKeywordPipelineSaveBtn( cluster );
        handleCheckPipelineSaveState(cluster);
    });

    function resetKeywordEditMode() {
        if ($('.wtai-cbp-keyword-edit-item-wrap.wtai-edit-mode').length) {
            $('.wtai-cbp-keyword-edit-item-wrap.wtai-edit-mode').each(function () {
                var parent = $(this).closest('.wtai-cbp-keyword-edit-item-wrap');
                var keywordText = parent.find('.wtai-cbp-keyword-edit-text').text().trim();
                if( keywordText != '' && parent.find('.wtai-cbp-keyword-edit-input-txt.wtai-keyword-is-saving').length <= 0 ){
                    $(this).removeClass('wtai-edit-mode');
                    $(this).addClass('wtai-cbp-keyword-edit-item-initial-wrap');
                }
            });
        }
    }

    function saveCustomPipelineKeywordInput(inputElem) {
        $('.wtai-cbp-close-btn').addClass('wtai-disabled');
        $('.wtai-cbp-check-btn').addClass('wtai-disabled');
        $('.wtai-cbp-filter-btn').addClass('wtai-disabled');

        var inputValue = inputElem.val();
        var currentClusterElem = inputElem.closest('.wtai-cbp-flex-cell-cluster');
        var currentCluster = currentClusterElem.attr('data-cluster');
        var parent = inputElem.closest('.wtai-cbp-keyword-edit-wrap');
        var parentRow = inputElem.closest('.wtai-cbp-flex-row');
        var level = parentRow.attr('data-level');
        var currentKeyword = inputElem.closest('.wtai-cbp-flex-cell-cluster').find('.wtai-cbp-keyword-text').attr('data-original-text');

        inputElem.closest('.wtai-ko-input-form-field-wrap').find('.wtai-error-input-notice-msg').html('').hide();
        inputElem.closest('.wtai-ko-input-form-field-wrap').find('.wtai-error-input-notice-msg').removeClass('wtai-keyword-exists-pipeline-notice');

        if (inputValue != '') {
            // Validate if currentKeyword is not empty or undefined.
            if (currentKeyword !== '' && currentKeyword !== undefined && currentKeyword.toLowerCase() == inputValue.toLowerCase()) {
                inputElem.removeClass('wtai-keyword-has-error');
                inputElem.removeClass('wtai-keyword-is-saving');

                var currentEditText = parent.find('.wtai-cbp-keyword-edit-text').text().trim();

                var keyword_data = getKeywordDataFromAllPipelineKeywordDetails( currentKeyword );

                parent.find('.wtai-cbp-keyword-edit-text').text(currentKeyword);
                parent.attr('data-state', 'edited');

                if( keyword_data ){
                    parent.find('.wtai-cbp-keyword-subtext-level').text(keyword_data.level_label);
                    parent.find('.wtai-cbp-keyword-subtext-volume').text(keyword_data.volume_label);
                }

                removeKeywordFromPool( currentKeyword );

                if( currentEditText != ''){
                    var keyword_data_edit = getKeywordDataFromAllPipelineKeywordDetails( currentEditText );

                    if( keyword_data_edit && currentEditText != currentKeyword ){
                        returnKeywordToPool( currentEditText );
                    }
                }

                inputElem.closest('.wtai-cbp-keyword-edit-input-wrap').find('.wtai-cbp-keyword-edit-input-close').trigger('click');

                handleButtonStatesForManualSaving( currentCluster );

                // Enable save button for cluster.
                enableKeywordPipelineSaveBtn(currentCluster);

                //console.log('save scenario 1');

                return false;

            }

            var currentEditText = parent.find('.wtai-cbp-keyword-edit-text').text().trim();

            // Validate if currentEditKeyword is not empty or undefined and is the same with the added input keyword.
            if (currentEditText !== '' && currentEditText !== undefined && currentEditText.toLowerCase() == inputValue.toLowerCase()) {
                inputElem.removeClass('wtai-keyword-has-error');
                inputElem.removeClass('wtai-keyword-is-saving');                

                var keyword_data = getKeywordDataFromAllPipelineKeywordDetails( currentEditText );

                parent.find('.wtai-cbp-keyword-edit-text').text(currentEditText);
                parent.attr('data-state', 'edited');

                if( keyword_data ){
                    parent.find('.wtai-cbp-keyword-subtext-level').text(keyword_data.level_label);
                    parent.find('.wtai-cbp-keyword-subtext-volume').text(keyword_data.volume_label);
                }

                removeKeywordFromPool( currentEditText );

                inputElem.closest('.wtai-cbp-keyword-edit-input-wrap').find('.wtai-cbp-keyword-edit-input-close').trigger('click');

                handleButtonStatesForManualSaving( currentCluster );

                // Enable save button for cluster.
                enableKeywordPipelineSaveBtn(currentCluster);

                //console.log('save scenario 2');

                return false;

            }

            // Validate if keyword added already exists in other pipelines.
            var hasError = false;
            $('.wtai-cbp-flex-cell-cluster').each(function () {
                if ($(this).find('.wtai-cbp-keyword-text').length) {
                    var clusterKeyword = $(this).find('.wtai-cbp-keyword-text').text().trim().toLowerCase();
                    var clusterKeywordState = $(this).find('.wtai-cbp-keyword-edit-wrap').attr('data-state');

                    if (inputValue.toLowerCase() == clusterKeyword && clusterKeywordState != 'deleted') {
                        inputElem.closest('.wtai-ko-input-form-field-wrap').find('.wtai-error-input-notice-msg').addClass('wtai-keyword-exists-pipeline-notice');
                        inputElem.closest('.wtai-ko-input-form-field-wrap').find('.wtai-error-input-notice-msg').html(WTAI_KEYWORD_OBJ.keywordAlreadyExistsPipeline2).fadeIn();

                        inputElem.prop('disabled', false);
                        //inputElem.val(inputElem.attr('data-original-text'));
                        inputElem.focus();

                        handleKeywordInputCharacterCountLimit(inputElem);

                        inputElem.closest('.wtai-cbp-keyword-edit-input-wrap').removeClass('wtai-cbp-keyword-edit-input-wrap-loading');

                        inputElem.addClass('wtai-keyword-has-error');

                        //console.log('error scenario 1');

                        hasError = true;
                    }
                }
            });

            // Validate if keyword added already exists in the keyword pool.
            var existsInPool = 0;
            $('.wtai-keyword-pipeline-cbp-pool-list-main-wrap .wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item').each(function () {
                if ($(this).find('.wtai-keyword-pipeline-cbp-pool-list-item-text').length) {
                    var clusterKeyword = $(this).find('.wtai-keyword-pipeline-cbp-pool-list-item-text').text().trim().toLowerCase();

                    if (inputValue.toLowerCase() == clusterKeyword) {
                        existsInPool = 1;

                        var keyword_cluster_data = getKeywordDataFromAllPipelineKeywordDetails( clusterKeyword );

                        //console.log( 'keyword_cluster_data', keyword_cluster_data );

                        if( keyword_cluster_data != null ){
                            parent.find('.wtai-cbp-keyword-edit-text').text(clusterKeyword);
                            parent.attr('data-state', 'edited');

                            if( keyword_cluster_data ){
                                parent.find('.wtai-cbp-keyword-subtext-level').text(keyword_cluster_data.level_label);
                                parent.find('.wtai-cbp-keyword-subtext-volume').text(keyword_cluster_data.volume_label);
                            }

                            removeKeywordFromPool( clusterKeyword );

                            inputElem.closest('.wtai-cbp-keyword-edit-input-wrap').find('.wtai-cbp-keyword-edit-input-close').trigger('click');

                            inputElem.removeClass('wtai-keyword-has-error');
                            inputElem.closest('.wtai-cbp-keyword-edit-input-wrap').removeClass('wtai-cbp-keyword-edit-input-wrap-loading');

                            handleButtonStatesForManualSaving( currentCluster );

                            // Enable save button for cluster.
                            enableKeywordPipelineSaveBtn(currentCluster);

                            //console.log('save scenario 3');

                            return false;
                        }
                    }
                }
            });

            //console.log( 'existsInPool', existsInPool );

            if (hasError) {
                inputElem.removeClass('wtai-keyword-is-saving');

                handleButtonStatesForManualSaving( currentCluster );

                //console.log('save scenario 2');

                return false;
            }

            hideKeywordPipelineErrorMessage();

            inputElem.closest('.wtai-cbp-keyword-edit-input-wrap').addClass('wtai-cbp-keyword-edit-input-wrap-loading');
            inputElem.prop('disabled', true);

            var wtai_nonce = get_wp_nonce();

            var ranges = $('.wtai-ko-ranges').val();            

            var data = {
                action: 'wtai_save_pipeline_keyword',
                record_id: $('#wtai-edit-post-id').val(),
                record_type: $('#wtai-record-type').val(),
                keyword: inputValue,
                level: level,
                existsInPool: existsInPool,
                ranges: ranges,
                wtai_nonce: wtai_nonce
            };

            savePipelineKeywordAJAX = $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_KEYWORD_OBJ.ajax_url,
                data: data,
                beforeSend: function () {
                },
                success: function (data) {                            

                    if (data.error == '1') {
                        inputElem.closest('.wtai-ko-input-form-field-wrap').find('.wtai-error-input-notice-msg').addClass('wtai-keyword-exists-pipeline-notice');
                        inputElem.closest('.wtai-ko-input-form-field-wrap').find('.wtai-error-input-notice-msg').html(data.message).fadeIn();

                        inputElem.prop('disabled', false);
                        //inputElem.val(inputElem.attr('data-original-text'));
                        inputElem.focus();

                        handleKeywordInputCharacterCountLimit(inputElem);

                        inputElem.closest('.wtai-cbp-keyword-edit-input-wrap').removeClass('wtai-cbp-keyword-edit-input-wrap-loading');

                        inputElem.removeClass('wtai-keyword-is-saving');
                        inputElem.addClass('wtai-keyword-has-error');  
                                                
                        handleButtonStatesForManualSaving( currentCluster );

                        //console.log('error scenario 2');
                    }
                    else {
                        // Lets keywords to handle.
                        var currentEditKeyword = parent.find('.wtai-cbp-keyword-edit-text').text().trim();
                        
                        var api_keyword = '';
                        var api_level_label = '';
                        var api_volume_label = '';

                        if( data.results.keyword_data.keyword !== '' && data.results.keyword_data.keyword !== undefined ){
                            api_keyword = data.results.keyword_data.keyword;
                            api_level_label = data.results.keyword_data.level_label;
                            api_volume_label = data.results.keyword_data.volume_label;

                            // Check if the keyword exists in the current cluster.
                            var keyword_exists_in_cluster = false;
                            $('.wtai-cbp-flex-cell-cluster-' + currentCluster + ' .wtai-cbp-keyword-edit-text').each(function () {
                                var clusterEditKeywordState = $(this).closest('.wtai-cbp-keyword-edit-wrap').attr('data-state');

                                if ($(this).text().trim().toLowerCase() == api_keyword.toLowerCase() && clusterEditKeywordState != 'deleted') {
                                    keyword_exists_in_cluster = true;
                                }
                            });


                            if( keyword_exists_in_cluster ){
                                inputElem.closest('.wtai-ko-input-form-field-wrap').find('.wtai-error-input-notice-msg').addClass('wtai-keyword-exists-pipeline-notice');
                                inputElem.closest('.wtai-ko-input-form-field-wrap').find('.wtai-error-input-notice-msg').html(WTAI_KEYWORD_OBJ.keywordAlreadyExistsPipeline2).fadeIn();

                                inputElem.prop('disabled', false);
                                inputElem.focus();

                                handleKeywordInputCharacterCountLimit(inputElem);

                                inputElem.closest('.wtai-cbp-keyword-edit-input-wrap').removeClass('wtai-cbp-keyword-edit-input-wrap-loading');
                                inputElem.removeClass('wtai-keyword-is-saving');
                                inputElem.addClass('wtai-keyword-has-error');

                                handleButtonStatesForManualSaving( currentCluster );

                                //console.log('error scenario 3');

                                return;
                            }

                            // lets add the keyword data to allPipelineKeywordDetails
                            addKeywordDataInAllPipelineKeywordDetails( data.results.keyword_data );

                            parent.find('.wtai-cbp-keyword-edit-text').text(api_keyword);
                            parent.find('.wtai-cbp-keyword-subtext-level').text(api_level_label);
                            parent.find('.wtai-cbp-keyword-subtext-volume').text(api_volume_label);
                        }

                        inputElem.removeClass('wtai-keyword-has-error');

                        inputElem.val('');

                        handleKeywordInputCharacterCountLimit(inputElem);

                        parent.attr('data-state', 'edited');

                        inputElem.prop('disabled', false);

                        var keywordFound = false;
                        $('.wtai-keyword-pipeline-cbp-pool-list-item').each(function () {
                            var keyword_pool_item = $(this).find('.wtai-keyword-pipeline-cbp-pool-list-item-text').text().trim();

                            if (keyword_pool_item.toLowerCase() == inputValue.toLowerCase() || keyword_pool_item.toLowerCase() == api_keyword.toLowerCase()) {
                                $(this).addClass('wtai-dropped-item');
                                $(this).addClass('wtai-dropped-item-' + currentCluster);

                                keywordFound = true;
                            }
                        });

                        // Repopulate keyword pool.
                        var keyword_pool_html = data.results.keyword_pool_html;
                        if( keyword_pool_html != '' ){
                            var keyword_pool_list_wrap = $(keyword_pool_html).find('.wtai-keyword-pipeline-cbp-pool-list-wrap').html();
                            var keyword_pool_info_hover_wrap = $(keyword_pool_html).find('.wtai-keyword-pipeline-cbp-pool-info-hover-wrap').html();

                            $('.wtai-keyword-pipeline-cbp-pool-list-main-wrap .wtai-keyword-pipeline-cbp-pool-list-wrap').html(keyword_pool_list_wrap);
                            $('.wtai-keyword-pipeline-cbp-pool-info-hover-wrap').html(keyword_pool_info_hover_wrap);

                            // add this keyword to the pool?
                            if( currentKeyword != '' && currentKeyword != api_keyword && api_keyword != '' ){
                                returnKeywordToPool(currentKeyword);

                                //console.log('return current keyword to pool > ' + currentKeyword);
                            }

                            if( currentEditKeyword != '' && currentEditKeyword != api_keyword && api_keyword != '' ){
                                returnKeywordToPool(currentEditKeyword);

                                //console.log('return current edit keyword to pool > ' + currentEditKeyword);
                            }                            
                        }      
                        
                        inputElem.removeClass('wtai-keyword-has-error');
                        inputElem.closest('.wtai-ko-input-form-field-wrap').find('.wtai-error-input-notice-msg').removeClass('wtai-keyword-exists-pipeline-notice');
                        inputElem.closest('.wtai-ko-input-form-field-wrap').find('.wtai-error-input-notice-msg').html('').hide();

                        inputElem.closest('.wtai-cbp-keyword-edit-input-wrap').removeClass('wtai-cbp-keyword-edit-input-wrap-loading');
                        inputElem.removeClass('wtai-keyword-is-saving');

                        //console.log('reset after save ' + inputElem.closest('.wtai-cbp-keyword-edit-wrap').length);
                        inputElem.closest('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-edit-mode');
                        inputElem.closest('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-cbp-keyword-edit-item-initial-wrap');

                        // Enable save button for cluster.
                        enableKeywordPipelineSaveBtn(currentCluster);

                        savePipelineKeywordAJAX = null;                                                       
                        
                        // Display pool items based on page number.
                        var currentPage = parseInt($('.wtai-pool-current-page').val(), 10);

                        // Update the pool keywords filter.
                        filterKeywordPool();            
                                                
                        displayPoolItemsBasedOnPageNumber( currentPage );
                        setKeywordDraggablePool();
                        makeKeywordsSortableInPipeline();

                        if( api_keyword != '' ){
                            // remove this keyword from the pool.
                            removeForceKeywordFromPool( api_keyword );

                            //console.log('remove api keyword from pool > ' + api_keyword);                            
                        }

                        removeKeywordsInPipelinesFromPool( true );

                        handleButtonStatesForManualSaving( currentCluster );

                        //console.log( 'save scenario 4' );
                    }
                }
            });
        }
    }

    function handleButtonStatesForManualSaving( currentCluster ){
        maybeClearManualInputErrors();

        //console.log('handleButtonStatesForManualSaving > ' + currentCluster + ' > condition 1: ' + $('.wtai-cbp-keyword-edit-input-wrap.wtai-cbp-keyword-edit-input-wrap-loading').length + ' > condition 2: ' + $('.wtai-cbp-keyword-edit-input-txt.wtai-keyword-has-error').length );
        
        if( $('.wtai-cbp-keyword-edit-input-wrap.wtai-cbp-keyword-edit-input-wrap-loading').length <= 0 
            && $('.wtai-cbp-keyword-edit-input-txt.wtai-keyword-has-error').length <= 0 ){
            $('.wtai-cbp-close-btn').removeClass('wtai-disabled');
            $('.wtai-cbp-check-btn').removeClass('wtai-disabled');
            // Remove disable of arrangement filter.
            $('.wtai-cbp-filter-btn').removeClass('wtai-disabled');

            $(this).trigger('wtai-cluster-changed', {
                cluster: currentCluster,
                // value: currentValue
            });   

            handleStateOfSortingForCustomPipeline( currentCluster );
        }
    }

    $(document).on('keydown', '.wtai-cbp-keyword-edit-input-txt', function (event) {
        // Check if the Enter key (key code 13) is pressed
        if (event.keyCode === 13) {
            event.preventDefault(); // Prevent the default action if needed

            if ($(this).hasClass('wtai-keyword-is-saving')) {
                return; // Prevent multiple ajax calls.
            }

            $(this).addClass('wtai-keyword-is-saving');

            saveCustomPipelineKeywordInput($(this));
        }
    });

    //$(document).on('blur change', '.wtai-cbp-keyword-edit-input-txt', function (event) {
    $(document).on('click', function(event) {
        var editTextBoxes = $('.wtai-cbp-keyword-edit-item-wrap.wtai-edit-mode .wtai-cbp-keyword-edit-input-txt');

        if( editTextBoxes.length <= 0 ){
            return;
        }        

        // Check if the click is on the close button or the cta button.
        if ( $(event.target).hasClass('wtai-cbp-keyword-edit-input-close') || $(event.target).closest('.wtai-cbp-keyword-edit-input-close').length > 0 ) {
            return;
        }

        // Check if the click is on the close button or the cta button.
        if ( $(event.target).hasClass('wtai-cbp-keyword-edit-item-keyword-wrap') || $(event.target).closest('.wtai-cbp-keyword-edit-item-keyword-wrap').length > 0 ) {
            return;
        }

        // Prevent if button clicked is the check button.
        if ( $(event.target).hasClass('wtai-cbp-check-btn') || $(event.target).closest('.wtai-cbp-check-btn').length > 0 ) {
            return;
        }

        // Prevent if button clicked is the close button.
        if ( $(event.target).hasClass('wtai-cbp-close-btn') || $(event.target).closest('.wtai-cbp-close-btn').length > 0 ) {
            return;
        }

        // Prevent if button clicked is the filter button.
        if ( $(event.target).hasClass('wtai-cbp-filter-btn') || $(event.target).closest('.wtai-cbp-filter-btn').length > 0 ) {
            return;
        }

        // Check if the click was outside the textbox container
        if ( ! editTextBoxes.is(event.target) && editTextBoxes.has(event.target).length === 0 ) {
            triggerKeywordManualAddSaving();
        } else {
            //console.log('bypass c');
        }
    });

    function triggerKeywordManualAddSaving(){
        var editTextBoxes = $('.wtai-cbp-keyword-edit-item-wrap.wtai-edit-mode .wtai-cbp-keyword-edit-input-txt');

        if( editTextBoxes.length <= 0 ){
            //console.log('bypass d');
            return;
        }  

        editTextBoxes.each(function(){
            var editTextBox = $(this);

            if ( editTextBox.hasClass('wtai-keyword-is-saving') == false ) {
                var xval = editTextBox.val().trim();
    
                var parent = editTextBox.closest('.wtai-cbp-keyword-edit-wrap');
                var keyword = parent.find('.wtai-cbp-keyword-edit-text').text().trim();
        
                if (xval == '') {
                    if (keyword != '') {
                        editTextBox.closest('.wtai-cbp-keyword-edit-input-wrap').find('.wtai-cbp-keyword-edit-input-close').trigger('click');
                    } else {
                        editTextBox.closest('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-drag-mode');
                        editTextBox.closest('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-edit-mode');
                    }
                } else {
        
                    /*if (editTextBox.hasClass('wtai-keyword-has-error')) {
                        console.log('save has error?');

                        editTextBox.removeClass('wtai-keyword-has-error');
                        editTextBox.closest('.wtai-cbp-keyword-edit-input-wrap').find('.wtai-cbp-keyword-edit-input-close').trigger('click');
                    } else {*/

        
                        if (keyword !== '' && keyword !== undefined && keyword.toLowerCase() == xval.toLowerCase()) {
                            editTextBox.removeClass('wtai-keyword-is-saving');
            
                            editTextBox.removeClass('wtai-keyword-has-error');
            
                            if( editTextBox.closest('.wtai-cbp-keyword-edit-item-wrap').hasClass('wtai-edit-mode') ){
                                editTextBox.closest('.wtai-cbp-keyword-edit-input-wrap').find('.wtai-cbp-keyword-edit-input-close').trigger('click');
                            }                            
                        } else {
                            //console.log('save keyword');
            
                            editTextBox.addClass('wtai-keyword-is-saving');
                
                            saveCustomPipelineKeywordInput(editTextBox);
                        }
                    //}
                }
            }
        });
    }

    function maybeClearManualInputErrors(){
        $('.wtai-cbp-keyword-edit-input-txt.wtai-keyword-has-error').each(function(){
            var parentCell = $(this).closest('.wtai-cbp-flex-cell-cluster');

            if( parentCell.length > 0 ){
                var errorMsg = parentCell.find('.wtai-error-input-notice-msg').text().trim();
                var editKeyword = parentCell.find('.wtai-cbp-keyword-edit-text').text().trim();

                if( errorMsg == '' || ( editKeyword != '' && parentCell.find('.wtai-cbp-keyword-edit-item-wrap').hasClass('wtai-cbp-keyword-edit-item-initial-wrap') ) ){
                    $(this).removeClass('wtai-keyword-has-error');
                    parentCell.find('.wtai-error-input-notice-msg').html('');
                }
            }
        });
    }

    function enableKeywordPipelineSaveBtn(cluster) {
        maybeClearManualInputErrors();

        //console.log('maybeClearManualInputErrors > ' + cluster + ' condition 1 > ' + $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-check-btn').length + ' condition 2 > ' + $('.wtai-cbp-keyword-edit-input-wrap.wtai-cbp-keyword-edit-input-wrap-loading').length + ' condition 3 > ' + $('.wtai-cbp-keyword-edit-input-txt.wtai-keyword-has-error').length);
        
        if ( $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-check-btn').length 
            && $('.wtai-cbp-keyword-edit-input-wrap.wtai-cbp-keyword-edit-input-wrap-loading').length <= 0 
            && $('.wtai-cbp-keyword-edit-input-txt.wtai-keyword-has-error').length <= 0 ) {
            $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-check-btn').removeClass('wtai-disabled-btn');
        }
    }

    function disableKeywordPipelineSaveBtn(cluster) {
        if ($('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-check-btn').length) {
            $('.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-check-btn').addClass('wtai-disabled-btn');
        }
    }

    $(document).on('click', '.wtai-cbp-check-btn', function () {
        if ($(this).hasClass('wtai-disabled-btn')) {
            return false;
        }

        if ($(this).hasClass('wtai-disabled')) {
            return false;
        }

        var ranges = $('.wtai-ko-ranges').val();

        var cluster = $(this).attr('data-cluster');

        if( $('.wtai-cbp-header-cell.wtai-cbp-flex-cell-cluster-' + cluster).length <= 0 ){
            return;
        }

        var parent_wrap = $('.wtai-cbp-header-cell.wtai-cbp-flex-cell-cluster-' + cluster);
        var pipeline_id = $(this).attr('data-pipeline-id');
        var cluster_type = $(this).attr('data-type');

        var pipelineKeywords = [];
        var hasKeywords = false;
        $('.wtai-keyword-pipeline-cbp-container-wrap .wtai-cbp-flex-cell-cluster-' + cluster).each(function () {
            if ($(this).find('.wtai-cbp-keyword-edit-item-wrap').length && $(this).find('.wtai-cbp-keyword-edit-item-wrap').hasClass('wtai-cbp-keyword-edit-item-initial-wrap')) {
                var state = $(this).find('.wtai-cbp-keyword-edit-wrap').attr('data-state');
                var parentRow = $(this).closest('.wtai-cbp-flex-row');
                var currentLevel = parentRow.attr('data-level');

                var keyword = $(this).find('.wtai-cbp-keyword-edit-item-wrap').find('.wtai-cbp-keyword-edit-text').text();

                if (keyword != '') {
                    // Check if the keyword already exists in the array
                    var exists = pipelineKeywords.some(function (entry) {
                        return entry.keyword === keyword;
                    });

                    if (!exists) {
                        var keyword_data = {
                            keyword: keyword,
                            state: state,
                            level: currentLevel,
                        }

                        pipelineKeywords.push(keyword_data);

                        if (state != 'deleted') {
                            hasKeywords = true;
                        }
                    }
                }
            }
        });

        //console.log('pipelineKeywords ' + pipelineKeywords.length, pipelineKeywords);

        if ( pipelineKeywords.length <= 0 ) {
            if( cluster != 'custom_new' ){
                $('.wtai-cbp-header-cell.wtai-cbp-flex-cell-cluster-' + cluster + ' .wtai-cbp-trash-btn').trigger('click');
            }
            
            return false;
        }

        var wtai_nonce = get_wp_nonce();

        if (saveKeywordClusterAJAX != null) {
            saveKeywordClusterAJAX.abort();
        }

        var cluster_index_id = cluster;
        if ('cbp' == cluster_type) {
            cluster_index_id = 'custom_new';
        } else if (cluster_index_id == 'custom_new') {
            cluster_type = 'custom_cbp';
        }

        //console.log('cluster_type ' + cluster_type);

        var cbp_last_item_index = $('.wtai-last-cbp-item-index').val();

        hideKeywordPipelineErrorMessage();

        var record_id = $('#wtai-edit-post-id').val();

        var data = {
            action: 'wtai_save_keyword_cluster_data',
            record_id: record_id,
            record_type: $('#wtai-record-type').val(),
            pipeline_keywords: pipelineKeywords,
            cluster_index_id: cluster_index_id,
            cbp_last_item_index: cbp_last_item_index,
            pipeline_id: pipeline_id,
            wtai_nonce: wtai_nonce,
            ranges: ranges,
        }

        saveKeywordClusterAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: data,
            beforeSend: function () {
                // Add loader to the cluser
                parent_wrap.find('.wtai-cbp-loader').show();
            },
            success: function (data) {
                if( data.error == '1' && data.message != '' ){
                    showKeywordPipelineErrorMessage(data.message);

                    parent_wrap.find('.wtai-cbp-loader').hide();            
                }
                else {
                    var results = data.results;
                    var cbp_keywords = results.results;
                    var cluster_index_id = results.cluster_index_id;

                    $('.wtai-last-cbp-item-index').val(results.cbp_item_index);

                    parent_wrap.find('.wtai-cbp-loader').hide();

                    if ('cbp' == cluster_type) {
                        if ($('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-header .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data').length > 0) {
                            $(results.header_html).insertBefore('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-header .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data');
                        } else {
                            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-header').append(results.header_html);
                        }

                        if ($('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-footer .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data').length > 0) {
                            $(results.footer_html).insertBefore('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-footer .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data');
                        } else {
                            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-footer').append(results.footer_html);
                        }

                        // Content html.
                        $.each(results.content_html_array, function (content_index, content_html) {
                            var content_html_elem = $(content_html);

                            if ($('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data').length > 0) {
                                $(content_html).insertBefore('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data');
                            } else {
                                $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index).append(content_html);
                            }

                            if (content_html_elem.hasClass('wtai-cbp-flex-cell-cluster-no-next-level')) {
                                $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster-' + cluster).addClass('wtai-cbp-flex-cell-cluster-no-next-level');
                            } else {
                                $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster-' + cluster).removeClass('wtai-cbp-flex-cell-cluster-no-next-level');
                            }
                        });

                        $('.wtai-keyword-pipeline-cbp-info-hover-wrap').append(results.more_data_html);
                        $('.wtai-keyword-pipeline-cbp-trigger-action-hover-wrap').append(results.trigger_action_html);

                        if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length) {
                            $('.wtai-cbp-flex-cell-cluster-' + cluster).remove();
                        }
                    } else if (cluster_type == 'custom_cbp') {
                        var total_cluster_count = $('.wtai-cbp-topic-keyword-cell').length;
                        //console.log('total_cluster_count: ' + total_cluster_count);

                        if ($('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-header .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data').length > 0) {
                            $(results.header_html).insertBefore('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-header .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data');
                        } else {
                            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-header').append(results.header_html);
                        }

                        if ($('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-footer .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data').length > 0) {
                            $(results.footer_html).insertBefore('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-footer .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data');
                        } else {
                            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-footer').append(results.footer_html);
                        }

                        // Content html.
                        $.each(results.content_html_array, function (content_index, content_html) {
                            var content_html_elem = $(content_html);

                            if ($('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data').length > 0) {
                                $(content_html).insertBefore('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster.wtai-cbp-empty-data');
                            } else {
                                $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index).append(content_html);
                            }

                            if (content_html_elem.hasClass('wtai-cbp-flex-cell-cluster-no-next-level')) {
                                $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster-' + cluster).addClass('wtai-cbp-flex-cell-cluster-no-next-level');
                            } else {
                                $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster-' + cluster).removeClass('wtai-cbp-flex-cell-cluster-no-next-level');
                            }
                        });

                        $('.wtai-keyword-pipeline-cbp-info-hover-wrap').append(results.more_data_html);
                        $('.wtai-keyword-pipeline-cbp-trigger-action-hover-wrap').append(results.trigger_action_html);

                        var maxClusterCount = $('.wtai-max-cluster-count').val();
                        if (total_cluster_count >= maxClusterCount) {
                            if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length) {
                                $('.wtai-cbp-flex-cell-cluster-' + cluster).remove();
                            }
                        } else {
                            // Reset empty cluster.
                            if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length) {
                                $('.wtai-cbp-flex-cell-cluster-' + cluster).removeClass('wtai-cluster-editing').removeClass('wtai-cbp-keyword-fixed');
                            }

                            if ($('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-custom-cluster-info-wrap').length) {
                                $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-custom-cluster-info-wrap').addClass('wtai-cbp-custom-cluster-info-active');
                            }

                            parent_wrap.find('.wtai-cbp-close-btn').trigger('click');
                        }
                    }
                    else {
                        // Content html.
                        $.each(results.content_html_array, function (content_index, content_html) {
                            var content_html_elem = $(content_html);
                            var content_html_elem_inner = content_html_elem.html();

                            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster-' + cluster).html(content_html_elem_inner);
                            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster-' + cluster).removeClass('wtai-cluster-editing').removeClass('wtai-cbp-keyword-fixed');

                            if (content_html_elem.hasClass('wtai-cbp-flex-cell-cluster-no-next-level')) {
                                $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster-' + cluster).addClass('wtai-cbp-flex-cell-cluster-no-next-level');
                            } else {
                                $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-flex-row-' + content_index + ' .wtai-cbp-flex-cell-cluster-' + cluster).removeClass('wtai-cbp-flex-cell-cluster-no-next-level');
                            }
                        });

                        $('.wtai-keyword-pipeline-cbp-info-hover-wrap').append(results.more_data_html);
                        $('.wtai-keyword-pipeline-cbp-trigger-action-hover-wrap').append(results.trigger_action_html);

                        if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length) {
                            $('.wtai-cbp-flex-cell-cluster-' + cluster).removeClass('wtai-cluster-editing').removeClass('wtai-cbp-keyword-fixed');
                        }

                        parent_wrap.find('.wtai-cbp-close-btn').trigger('click');
                    }

                    // Hide the headline for cluster based pipeline.
                    if ($('.wtai-keyword-pipeline-cluster-based-pipelines-list-wrap .wtai-cbp-top-edit-actions-wrap').length <= 0) {
                        $('.wtai-keyword-pipeline-cbp-headline').hide();
                    }

                    // Remove edit mode disabled for other cluster.
                    $('.wtai-cbp-flex-cell-cluster').removeClass('wtai-cluster-non-editable');
                    $('.wtai-cbp-flex-cell-cluster .wtai-cbp-edit-overlay').hide();

                    // Remove disable of arrangement filter.
                    $('.wtai-cbp-filter-btn').removeClass('wtai-disabled');

                    // Update keyword optimizing list in step 1 based on active keywords in pipelines.
                    updateOptimizingKeywordsList();

                    // Set the trigger action view states.
                    setTriggerActionViewStates();

                    // Remove pipeline keyword in the pool.
                    removeKeywordsInPipelinesFromPool();

                    // Display restore pipeline if there is any.
                    if (parseInt(data.results.available_clusters_to_restore) > 0) {
                        $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-initial-label').hide();
                        $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-restore-label').show();
                    } else {
                        $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-initial-label').show();
                        $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-restore-label').hide();
                    }

                    // Update KO GRID.
                    var ko_grid_data_array = data.ko_grid_data_array;

                    updateKOGrid( record_id, ko_grid_data_array );
                }
                

                saveKeywordClusterAJAX = null;
            }
        });
    });

    function updateKOGrid( record_id, ko_grid_data_array ){
        $.each(ko_grid_data_array, function (record_id, ko_grid_data) {
            var traffic_potential = ko_grid_data.traffic_potential;
            var traffic_potential_display = ko_grid_data.traffic_potential_display;
            var target_keywords_display = ko_grid_data.target_keywords_display;

            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td .wtai-traffic-potential-wrap').html(traffic_potential_display);
            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td .wtai-target-keywords-wrap').html(target_keywords_display);

            if (traffic_potential != '-') {
                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td .wtai-traffic-potential-wrap').addClass('wtai-has-data');
            } else {
                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td .wtai-traffic-potential-wrap').removeClass('wtai-has-data');
            }
        });
    }

    function updateOptimizingKeywordsList() {
        var wtai_nonce = get_wp_nonce();
        var record_type = $('#wtai-record-type').val();
        var record_id = $('#wtai-edit-post-id').val();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: {
                action: 'wtai_get_currently_optimizing_keywords',
                record_id: record_id,
                record_type: record_type,
                wtai_nonce: wtai_nonce,
            },
            success: function (response) {
                if( response.error == '1' ){
                    // Lets do nothing if in case an error occurs.
                } else {
                    var currently_optimizing_keywords = response.currently_optimizing_keywords;

                    //console.log('UPDATE: currently_optimizing_keywords', currently_optimizing_keywords);

                    var optimized_keyword_html = '';

                    // Loop through the currently_optimizing_keywords and update the keyword density.
                    $.each(currently_optimizing_keywords, function (index, keyword) {
                        optimized_keyword_html += '<div class="wtai-keyword-optimization-keyword-item" ><span class="wtai-keyword-optimization-keyword-item-text" >' + keyword + '</span> <span class="wtai-keyword-optimization-keyword-item-density">(0.00%)</span></div>';                        
                    });

                    if (optimized_keyword_html != '') {
                        $('.wtai-keyword-optimization-keyword-items-list-wrap').html(optimized_keyword_html);
            
                        // Update keyword density.
                        getKeywordOverallDensity();
                    }
                    else {
                        $('.wtai-keyword-optimization-keyword-items-list-wrap').html('<div class="wtai-optimizing-keywords-no-data" >' + WTAI_KEYWORD_OBJ.noKeywordsLabel + '</div>');
                    }
                }
            },
            error: function () {
            }
        });
    }

    $(document).on('click', '.wtai-cbp-keyword-delete-btn', function () {
        var elem = $(this);

        removeKeywordFromCluster(elem, true);
    });

    function removeKeywordFromCluster( elem, removeFromPool = true ){
        var cluster = elem.attr('data-cluster');

        var parentCell = elem.closest('.wtai-cbp-flex-cell-cluster');
        var parent = elem.closest('.wtai-cbp-keyword-edit-wrap');
        var keyword = parent.find('.wtai-cbp-keyword-edit-text').last().text().trim();
        var info_wrap_index = parentCell.find('.wtai-cbp-keyword-info-wrap').attr('data-index');

        parent.find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-drag-mode');
        parent.find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-cbp-keyword-edit-item-initial-wrap');
        parent.find('.wtai-cbp-keyword-edit-text').text('');

        parent.attr('data-state', 'deleted');

        elem.closest('.wtai-cbp-flex-cell-cluster').addClass('wtai-cbp-custom-draggable-cell');
        elem.closest('.wtai-cbp-flex-cell-cluster').addClass('ui-droppable');

        // Remove disable of arrangement filter.
        $('.wtai-cbp-filter-btn').removeClass('wtai-disabled');
        
        var keywordData = getKeywordDataFromAllPipelineKeywordDetails( keyword );

        //console.log('cluster', cluster);

        // Enable save button for cluster.
        enableKeywordPipelineSaveBtn(cluster);

        elem.trigger('wtai-cluster-changed', {
            cluster: cluster,
            keyword: keyword,
            keywordData
        });

        if( removeFromPool ){
            returnKeywordToPool(keyword);
        }

        // Remove error of input text.
        parent.find('.wtai-cbp-keyword-edit-input-txt').removeClass('wtai-keyword-has-error');

        // Remove loading state of input text.
        parent.find('.wtai-cbp-keyword-edit-input-txt').removeClass('wtai-keyword-is-saving');

        setKeywordDraggablePool();
        makeKeywordsSortableInPipeline();
        handleStateOfSortingForCustomPipeline( cluster );

        // Handle save state.
        handleCheckPipelineSaveState(cluster);

        // Handle save state.
        handleButtonStatesForManualSaving(cluster);
    }

    function triggerContainerScroll(event, ui, $draggable) {
        var $container = $('.wtai-keyword-pipeline-content-inner-scrolled-wrap');

        var containerOffset = $container.offset();
        var containerWidth = $container.width();
        var containerHeight = $container.height();

        var elemWidth = $draggable.outerWidth();
        var elemHeight = $draggable.outerHeight();

        var scrollSpeed = 10;

        // Right edge
        if (ui.offset.left + elemWidth > containerOffset.left + containerWidth) {
            $container.scrollLeft($container.scrollLeft() + scrollSpeed);
        }

        // Left edge
        if (ui.offset.left < containerOffset.left) {
            $container.scrollLeft($container.scrollLeft() - scrollSpeed);
        }

        // Bottom edge
        if (ui.offset.top + elemHeight > containerOffset.top + containerHeight) {
            $container.scrollTop($container.scrollTop() + scrollSpeed);
        }

        // Top edge
        if (ui.offset.top < containerOffset.top) {
            $container.scrollTop($container.scrollTop() - scrollSpeed);
        }
    }

    function setKeywordDraggablePool() {
        $('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item').each(function () {
            $(this).draggable({
                snap: ".wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-flex-cell-cluster.wtai-cbp-custom-draggable-cell, .wtai-cbp-keyword-pool-drag-area-wrap",
                snapMode: "inner", 
                revert: "invalid",  // Automatically revert if not dropped on a droppable element
                appendTo: ".wtai-keyword-pipeline-main-wrap",  // Move the dragged item to the body
                helper: "clone",   // Optionally use a clone of the element as the visual helper during dragging
                start: function (event, ui) {
                    if ($('.wtai-keyword-pipeline-general-loader-wrap').hasClass('wtai-loading-content')) {
                        // Prevent default behavior to cancel drag
                        event.preventDefault();
                        return;
                    }

                    var hasAvailableDraggablePipeLine = isThereADraggablePipeLineAvailable();

                    if ( ! hasAvailableDraggablePipeLine) {
                        //console.log('no available draggable pipeline');
                        maybeDisplayDisableDraggingTooltip(ui.helper, ui);
                        event.preventDefault();
                        return;
                    }   

                    ui.helper.addClass('wtai-cbp-pool-list-item-dragging');
                    ui.helper.css('z-index', 999999); // Ensure it appears on top

                    $(this).addClass('wtai-cbp-pool-list-item-dragged');

                    $('.wtai-keyword-pipeline-cbp-pool-list-wrap').addClass('wtai-kp-dragging-ongoing');

                    $('.wtai-keyword-pool-more-data-wrap').hide(); // Hide current
                    $('.wtai-keyword-pool-more-data-wrap').removeClass('wtai-keyword-pool-more-data-wrap-visible');

                    maybeDisplayDisableDraggingTooltip(ui.helper, ui);
                    maybeAddNoDropClassToPoolItem(ui.helper, ui, 'start');
                },
                drag: function (event, ui) {
                    var $draggable = $(this);

                    triggerContainerScroll(event, ui, $draggable);
                    maybeAddNoDropClassToPoolItem(ui.helper, ui, 'drag');
                },
                stop: function (event, ui) {
                    ui.helper.removeClass('wtai-cbp-pool-list-item-dragging');

                    $(this).removeClass('wtai-cbp-pool-list-item-dragged');

                    $('.wtai-cbp-keyword-pool-drag-area-content').removeClass('wtai-dragging-ongoing');

                    $('.wtai-keyword-pipeline-cbp-pool-list-wrap').removeClass('wtai-kp-dragging-ongoing');

                    $('.wtai-keyword-pool-full-tooltip-wrap').hide();

                    maybeAddNoDropClassToPoolItem(ui.helper, ui, 'stop');
                }
            });
        });

        $('.wtai-keyword-pipeline-cbp-pool-info-hover-wrap .wtai-keyword-pool-more-data-wrap').each(function () {
            $(this).draggable({
                snap: ".wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-flex-cell-cluster.wtai-cbp-custom-draggable-cell, .wtai-cbp-keyword-pool-drag-area-wrap",
                snapMode: "inner",
                revert: "invalid",  // Automatically revert if not dropped on a droppable element
                appendTo: ".wtai-keyword-pipeline-main-wrap",  // Move the dragged item to the body
                helper: function () {
                    // Clone the original element
                    var originalClone = $(this).clone();

                    // Capture the content of the original element being dragged
                    var originalElement = $(this);

                    var keyword_text = originalElement.find('.wtai-keyword-pool-more-data-keyword-text').html();

                    //console.log('originalContent obj', originalElement);

                    // Create a custom HTML structure for the draggable helper
                    var customHelperHTML = '<div class="wtai-keyword-pool-more-data-inner-wrap" ><div class="wtai-keyword-pool-more-data-keyword-text" >' + keyword_text + '</div></div>';

                    originalClone.html(customHelperHTML);

                    return originalClone;
                },
                start: function (event, ui) {
                    if ($('.wtai-keyword-pipeline-general-loader-wrap').hasClass('wtai-loading-content')) {
                        // Prevent default behavior to cancel drag
                        event.preventDefault();
                        return;
                    }

                    var hasAvailableDraggablePipeLine = isThereADraggablePipeLineAvailable();

                    if ( ! hasAvailableDraggablePipeLine) {
                        //console.log('no available draggable pipeline');
                        maybeDisplayDisableDraggingTooltip(ui.helper, ui);
                        event.preventDefault();
                        return;
                    }   

                    ui.helper.addClass('wtai-cbp-pool-list-item-dragging');
                    ui.helper.css('z-index', 999999); // Ensure it appears on top

                    $(this).addClass('wtai-cbp-pool-list-item-dragged');

                    var keyword_index = $(this).attr('data-index');

                    //console.log('keyword_index', keyword_index);

                    if ($('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item-' + keyword_index).length) {
                        var $dragItemElement = $('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item-' + keyword_index);

                        $dragItemElement.addClass('wtai-cbp-pool-list-item-dragged');
                    }

                    $('.wtai-keyword-pipeline-cbp-pool-list-wrap').addClass('wtai-kp-dragging-ongoing');

                    maybeDisplayDisableDraggingTooltip(ui.helper, ui);
                    maybeAddNoDropClassToPoolItem(ui.helper, ui, 'start');
                },
                drag: function (event, ui) {
                    // Adjust the position of the helper clone by -60px upwards
                    ui.position.top += 75;

                    var $draggable = $(this);

                    triggerContainerScroll(event, ui, $draggable);

                    maybeAddNoDropClassToPoolItem(ui.helper, ui, 'drag');
                },
                stop: function (event, ui) {
                    ui.helper.removeClass('wtai-cbp-pool-list-item-dragging');

                    $(this).removeClass('wtai-cbp-pool-list-item-dragged');

                    var keyword_index = $(this).attr('data-index');

                    //console.log('keyword_index', keyword_index);

                    if ($('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item-' + keyword_index).length) {
                        var $dragItemElement = $('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item-' + keyword_index);

                        $dragItemElement.removeClass('wtai-cbp-pool-list-item-dragged');
                    }

                    $('.wtai-cbp-keyword-pool-drag-area-content').removeClass('wtai-dragging-ongoing');

                    $('.wtai-keyword-pipeline-cbp-pool-list-wrap').removeClass('wtai-kp-dragging-ongoing');

                    $('.wtai-keyword-pool-full-tooltip-wrap').hide();

                    maybeAddNoDropClassToPoolItem(ui.helper, ui, 'stop');
                }
            });
        });

        // Set the specific div as droppable
        $(".wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-flex-cell-cluster.wtai-cbp-custom-draggable-cell").droppable({
            accept: '.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item, .wtai-cbp-flex-cell-cluster.wtai-cluster-editing .wtai-cbp-keyword-edit-item-wrap.wtai-cbp-keyword-edit-item-initial-wrap, .wtai-keyword-pool-more-data-wrap', // Accept only the draggable element
            //tolerance: isTouchDevice ? "touch" : "pointer",  // Dynamic tolerance setting
            drop: function (event, ui) {
                var cluster = $(this).attr('data-cluster');

                if( cluster === undefined ){
                    //bypass if cluster not found.
                    ui.draggable.animate(ui.helper.data('originalPosition'), "0");
                    return;
                }

                if( $(this).hasClass('wtai-cbp-header-cell') ){
                    //bypass if in header cell.
                    ui.draggable.animate(ui.helper.data('originalPosition'), "0");
                    return;
                }

                if( $(this).hasClass('wtai-cbp-footer-cell') ){
                    //bypass if in footer cell.
                    ui.draggable.animate(ui.helper.data('originalPosition'), "0");
                    return;
                }

                // Do not allow to drop in non editable cluster.
                if ($(this).hasClass('wtai-cluster-editing') === false) {
                    //bypass edit of custom empty
                    ui.draggable.animate(ui.helper.data('originalPosition'), "0");
                    return;
                }

                if ($(this).find('.wtai-cbp-keyword-edit-item-wrap').hasClass('wtai-cbp-keyword-edit-disabled')) {
                    //bypass edit of custom empty
                    ui.draggable.animate(ui.helper.data('originalPosition'), "0");
                    return;
                }

                if (cluster == 'custom_new') {
                    if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length && $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-edit-overlay').is(':visible')) {
                        //bypass edit of custom empty
                        ui.draggable.animate(ui.helper.data('originalPosition'), "0");
                        return;
                    }
                }

                if( $(this).find('.wtai-cbp-keyword-pool-drag-area-content').hasClass('wtai-dragging-ongoing') == false ){
                    //bypass edit of custom empty
                    //ui.draggable.animate(ui.helper.data('originalPosition'), "0");
                    //return;
                }

                var draggedItem = ui.draggable;
                var keyword_text = '';
                var current_keyword_text = '';

                if ($(this).find('.wtai-cbp-keyword-edit-text').length) {
                    current_keyword_text = $(this).find('.wtai-cbp-keyword-edit-text').text().trim();
                }

                if (current_keyword_text !== '' && draggedItem.hasClass('wtai-cbp-keyword-edit-item-wrap') && draggedItem.hasClass('wtai-cbp-keyword-edit-item-initial-wrap')) {
                    ui.draggable.animate(ui.helper.data('originalPosition'), "0");
                    return;
                }

                // Get data for dragged item.
                if (draggedItem.hasClass('wtai-cbp-keyword-edit-item-wrap') && draggedItem.hasClass('wtai-cbp-keyword-edit-item-initial-wrap')) {
                    keyword_text = draggedItem.find('.wtai-cbp-keyword-edit-text').text().trim();

                    if (current_keyword_text == '' && keyword_text != '') {
                        removeKeywordFromCluster(draggedItem.find('.wtai-cbp-keyword-delete-btn'), false);
                    }
                } else {
                    // This came from the keyword pool.
                    if (draggedItem.find('.wtai-keyword-pool-more-data-keyword-text').length) {
                        keyword_text = draggedItem.find('.wtai-keyword-pool-more-data-keyword-text').text().trim();
                    } else {
                        keyword_text = draggedItem.text().trim();
                        //console.log('switched draggedItem ', keyword_text);
                    }
                }

                //console.log('DROP: keyword_text ', keyword_text);

                var keyword_text_key = slugifyString(keyword_text);

                if ($(this).find('.wtai-cbp-keyword-pool-drag-area-content').length) {
                    $(this).find('.wtai-cbp-keyword-pool-drag-area-content').removeClass('wtai-dragging-ongoing');
                }

                // Attach the droppable container to the draggable item using data
                ui.draggable.data("dropped-on", $(this));

                ui.draggable.css('cursor', 'default');

                // Remove the dragged element from its original location after a successful drop
                ui.draggable.addClass('wtai-dropped-item');
                ui.draggable.addClass('wtai-dropped-item-' + keyword_text_key);

                if (ui.draggable.hasClass('wtai-keyword-pool-more-data-wrap') && $('.wtai-keyword-pipeline-cbp-pool-list-item-' + keyword_text_key).length) {
                    $('.wtai-keyword-pipeline-cbp-pool-list-item-' + keyword_text_key).addClass('wtai-dropped-item');
                    $('.wtai-keyword-pipeline-cbp-pool-list-item-' + keyword_text_key).addClass('wtai-dropped-item-' + keyword_text_key);
                }

                //console.log('DROPPED ON: ' + $(this).attr('class'));
                //console.log('DROPPED EDIT LENGTH: ' + $(this).find('.wtai-cbp-keyword-edit-text').length);

                // Lets add the new keyword in the edit panel
                if ($(this).find('.wtai-cbp-keyword-edit-text').length) {
                    $(this).find('.wtai-cbp-keyword-edit-text').text(keyword_text);

                    //console.log('dragged here ', keyword_text);

                    // Save Volume or difficulty of dragged item.
                    if( draggedItem.hasClass('wtai-keyword-pool-more-data-wrap') || draggedItem.hasClass('wtai-keyword-pipeline-cbp-pool-list-item') ){
                        // Set correct sub txt data in edit mode.
                        var keyword_data = getKeywordDataFromAllPipelineKeywordDetails( keyword_text );

                        //console.log('keyword_data dragged item from keyword pool: ', keyword_data);               

                        if( keyword_data ){
                            $(this).find('.wtai-cbp-keyword-edit-item-wrap').find('.wtai-cbp-keyword-subtext-level').text(keyword_data.level_label);
                            $(this).find('.wtai-cbp-keyword-edit-item-wrap').find('.wtai-cbp-keyword-subtext-volume').text(keyword_data.volume_label);
                        }
                    } else {
                        // Set correct sub txt data in edit mode.
                        var keyword_data = getKeywordDataFromAllPipelineKeywordDetails( keyword_text );

                        //console.log('keyword_data dragged inside the cluster: ', keyword_data);               

                        if( keyword_data ){
                            $(this).find('.wtai-cbp-keyword-edit-item-wrap').find('.wtai-cbp-keyword-subtext-level').text(keyword_data.level_label);
                            $(this).find('.wtai-cbp-keyword-edit-item-wrap').find('.wtai-cbp-keyword-subtext-volume').text(keyword_data.volume_label);
                        }
                    }         
                    
                    if( current_keyword_text != '' && keyword_text != current_keyword_text ){
                        //console.log('current keyword dropped in this cell > return to pool ' + current_keyword_text, allPipelineKeywordDetails);
                        var keywordData = getKeywordDataFromAllPipelineKeywordDetails( current_keyword_text );
                        //console.log('keywordData ' + slugifyString( current_keyword_text ), keywordData);
                        returnKeywordToPool(current_keyword_text);
                    }
                }

                // Switch keyword.
                if ($(this).find('.wtai-cbp-keyword-text').length) {
                    $(this).find('.wtai-cbp-keyword-text').text(keyword_text);
                }

                if ($(this).find('.wtai-cbp-keyword-edit-item-wrap').length) {
                    $(this).find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-cbp-keyword-edit-item-initial-wrap');
                    $(this).find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-drag-mode');
                }

                if ($(this).find('.wtai-cbp-keyword-edit-wrap').length) {
                    $(this).find('.wtai-cbp-keyword-edit-wrap').attr('data-state', 'added');
                }

                // Remove this cell as draggable.
                $(this).removeClass('wtai-cbp-custom-draggable-cell');
                $(this).removeClass('ui-droppable');

                // Make new edit item as drag and droppable.
                makeKeywordsSortableInPipeline();

                // Handle save state.
                handleCheckPipelineSaveState(cluster);

                // Handle state of sorting for custom pipeline.
                handleStateOfSortingForCustomPipeline( cluster );

                // Handle keyword pool display.
                displayKeywordPoolNextItem();
            },
            over: function (event, ui) {
                // `this` refers to the droppable the draggable is over
                var cluster = $(this).attr('data-cluster');
                //console.log('droppable over ' + $(this).attr('class'));


                if (cluster == 'custom_new') {
                    if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length && $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-edit-overlay').is(':visible')) {
                        //bypass edit of custom empty
                        return;
                    }
                }

                if ($(this).hasClass('wtai-cbp-custom-draggable-cell')) {
                    $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-keyword-pool-drag-area-content').removeClass('wtai-dragging-ongoing');

                    if ($(this).find('.wtai-cbp-keyword-pool-drag-area-content').length) {
                        $(this).find('.wtai-cbp-keyword-pool-drag-area-content').addClass('wtai-dragging-ongoing');
                    }
                }

                // Enable edit mode for new cluster on hover.
                if (cluster == 'custom_new' && $('.wtai-cbp-flex-cell-cluster-' + cluster).hasClass('wtai-cluster-editing') === false) {
                    enableNewClusterEditMode();
                }
            }
        });
    }

    function enableNewClusterEditMode() {
        var cluster = 'custom_new';

        // Set other clusters to non editable.
        setOtherPipelinesToNonEditable(cluster);

        resetKeywordPipelineEditingClusters([cluster]);

        // Enable edit mode for the custom cluster.
        if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length) {
            $('.wtai-cbp-flex-cell-cluster-' + cluster).addClass('wtai-cluster-editing');
        }

        $(".wtai-keyword-pipeline-cbp-custom-list-contents-wrap .wtai-cbp-flex-cell-cluster-" + cluster + ".wtai-cbp-flex-cell-cluster.wtai-cbp-custom-draggable-cell").each(function () {
            var parentRow = $(this).closest('.wtai-cbp-flex-row');
            var current_level = parentRow.attr('data-level');
            if ($(this).find('.wtai-cbp-keyword-edit-wrap').length) {
                $(this).find('.wtai-cbp-keyword-edit-wrap').show();
            }

            if ($(this).find('.wtai-cbp-keyword-edit-item-wrap').length) {

                $(this).find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-cbp-keyword-edit-item-initial-wrap');
                $(this).find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-drag-mode');
            }
        });

        if ($('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-topic-keyword-text').length) {
            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-topic-keyword-text').text(WTAI_KEYWORD_OBJ.customKeywordLabel);
        }

        if ($('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-custom-cluster-info-wrap').length) {
            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-custom-cluster-info-wrap').removeClass('wtai-cbp-custom-cluster-info-active');
        }
    }


    var getAvailableSnapshot = function (data) {
        var snapshotTimes = data.results.ko_details.snapshots_times;
        snapshotAPIData = data.results.ko_details.snapshots_array;

        //console.log('snapshotTimes', snapshotTimes);
        //console.log('snapshotData', snapshotAPIData);

        if (snapshotTimes !== undefined && snapshotAPIData !== undefined) {
            /* parse to dates */
            snapShotArray = snapshotTimes.map(function (snapshot) {
                return {
                    date: new Date(snapshot.date),
                    times: snapshot.times,
                    dateFormatted: snapshot.dateFormatted,
                    isOpen: snapshot.isOpen
                }
            });

            initSnapshot();
        }
    }

    const getFormattedDate = (date, format = false) => {

        if (!date) return '';

        switch (format) {
            case 'date':
                return $.datepicker.formatDate('MM d, yy', date);
            case 'time':
                return date.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', timeZone: 'UTC' }) + ' UTC';
            case 'datetime':
            default:
                return `${getFormattedDate(date, 'date')} ${getFormattedDate(date, 'time')}`;
        }
    }

    const onSnapshotTimeSelect = (snapshotData) => {
        var time = snapshotData.full_time_formatted;
        var snapshot_id = snapshotData.id;

        var ko_unique_id = $('.wtai-ko-unique-id').val();

        //console.log('onSnapshotTimeSelect callback');

        /** Select Snapshot handler */

        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').addClass('wtai-loading-content');

        $('.wtai-keyword-pipeline-info-refresh-cta').addClass('wtai-disabled');
        $('.wtai-keyword-pipeline-main-wrap').addClass('wtai-in-snapshot-view');

        var wtai_nonce = get_wp_nonce();

        var data = {
            action: 'wtai_get_snapshot_data',
            record_id: $('#wtai-edit-post-id').val(),
            record_type: $('#wtai-record-type').val(),
            wtai_nonce: wtai_nonce,
            snapshot_id: snapshot_id,
            ko_unique_id: ko_unique_id
        };

        getAvailableSnapshotDatesAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: data,
            beforeSend: function () {
            },
            success: function (data) {
                if (data.error == 1) {
                    showKeywordPipelineErrorMessage(data.message);

                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').removeClass('wtai-loading-content');

                    $('.wtai-keyword-pipeline-main-wrap').removeClass('wtai-in-snapshot-view');

                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-cluster-based-pipelines-wrap').removeClass('wtai-snapshot-enabled');
                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-pool-wrap').removeClass('wtai-snapshot-enabled');

                    $('.wtai-keyword-pipeline-content-header-wrap').removeClass('wtai-snapshot-selected');
                    $('.wtai-keyword-pipeline-content-header-wrap').find('.wtai-keyword-pipeline-snapshot-datepicker').val('');

                    $('.wtai-keyword-pipeline-info-refresh-cta').removeClass('wtai-disabled');

                    // Update traffic potential and target keywords.

                    // Remove reflesh loading state.
                    $('.wtai-keyword-pipeline-info-refresh-cta').removeClass('wtai-disabled');
                    $('.wtai-keyword-pipeline-info-refresh-cta').find('.wtai-refresh-text').text(WTAI_KEYWORD_OBJ.refreshNowLabel);
                    $('.wtai-keyword-pipeline-info-refresh-cta').find('.wtai-refresh-ico').removeClass('wtai-refreshing-now');
                } else {
                    //console.log(data);

                    $('.wtai-keyword-pipeline-content-header-wrap').find('.wtai-snapshot-current-date').text(time);
                    $('.wtai-keyword-pipeline-content-header-wrap').addClass('wtai-snapshot-selected');

                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-cluster-based-pipelines-wrap').html(data.results.cluster_html);
                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-pool-wrap').html(data.results.keyword_pool_html);

                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-cluster-based-pipelines-wrap').addClass('wtai-snapshot-enabled');
                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-pool-wrap').addClass('wtai-snapshot-enabled');

                    // Prevent drag and drop in snapshot mode.
                    if ($('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item').data('draggable-initialized')) {
                        $('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item').draggable('destroy');
                    }

                    if ($('.wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-flex-cell-cluster.wtai-cbp-custom-draggable-cell').data('droppable-initialized')) {
                        $('.wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-flex-cell-cluster.wtai-cbp-custom-draggable-cell').droppable('destroy');
                    }

                    // Attach scroll event to more data wrap.
                    attachScrollEventMoreDataWrap();
                }

                $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').removeClass('wtai-loading-content');
            }
        });
    }

    $('.wtai-keyword-pipeline-content-header-wrap').on('click', '.wtai-exit-snapshot', function () {
        /** Unselect Snapshot handler */
        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').addClass('wtai-loading-content');

        populatePipelineDrawer( false, false, false, [], false, true );
    });

    // TODO: Make snapshot array and snapshot data global.
    var initSnapshot = function () {
        $('input.wtai-keyword-pipeline-snapshot-datepicker').each(function (index) {
            var $this = $(this);

            if ($this.data('datepicker-initialized')) {
                $this.datepicker('destroy'); // Destroy the datepicker
                $this.removeData('datepicker-initialized'); // Reset initialization flag
                //console.log('Datepicker destroyed.');
            }

            //.wtai-keyword-pipeline-snapshot-datepicker-wrap .wtai-calendar-ico

            var isOpen = false;

            $this.datepicker({
                firstDay: 0,
                dateFormat: "MM d, yy",
                showTimezone: true,
                timezone: "UTC",
                changeMonth: true,
                changeYear: true,
                showButtonPanel: false,
                showOtherMonths: true,
                constrainInput: false,
                showAnim: '',
                onSelect: function (dateText) {
                    //console.log('onSelect');

                    hideKeywordPipelineErrorMessage();
                },
                onClose: function (selectedDate, inst) {
                    //console.log('onClose');
                    $(inst.dpDiv).removeClass('wtai-snapshot-calendar');
                    isOpen = false;
                },
                onUpdateDatepicker: function (inst) {

                    $(inst.dpDiv).find('td').each(function () {
                        $(this).off();
                        const year = $(this).data('year');
                        const month = $(this).data('month');
                        const day = $(this).find('a').data('date');

                        const snapshot = snapShotArray.find(snapshot =>
                            year === snapshot.date.getFullYear() &&
                            month === snapshot.date.getMonth() &&
                            day === snapshot.date.getDate()
                        );

                        if (snapshot) {
                            $(this).addClass('wtai-has-snapshot');
                            $(this).append('<div class="wtai-popup"></div>');

                            $(this).find('.wtai-popup').append(`<div class="wtai-snapshot-title">${snapshot.dateFormatted}</div>`);
                            $(this).find('.wtai-popup').append('<div class="wtai-snapshot-time-wrap"></div>');

                            snapshot.times.map(timeData => {
                                const timeArray = timeData.split('|');
                                const time = new Date(timeArray[0]);
                                const snapshot_id = timeArray[1];

                                var snapshotData = snapshotAPIData[snapshot_id];

                                var time_tring = snapshotData.time_with_tz;
                                var date_full_formatted = snapshotData.full_time_formatted;

                                const timeElem = $(`<div class="wtai-snapshot-time">${time_tring}</div>`);

                                timeElem.on('click', function () {
                                    $this.val(time);
                                    $this.datepicker('setDate', time);
                                    $this.datepicker('hide');
                                    $this.blur();
                                    $this.val(date_full_formatted)
                                    onSnapshotTimeSelect(snapshotData);
                                });

                                $(this).find('.wtai-snapshot-time-wrap').append(timeElem);
                            });
                        }
                    });

                },
                beforeShow: function (input, inst) {
                    hideKeywordPipelineErrorMessage();

                    $(inst.dpDiv).addClass('wtai-snapshot-calendar');
                    isOpen = true;
                },
            }).data('datepicker-initialized', true); // Track initialization state

            // Bind click event to the icon
            $('.wtai-keyword-pipeline-snapshot-datepicker-wrap .wtai-calendar-ico').on('click', function () {
                $this.focus(); // Ensures the input receives focus, which usually triggers the datepicker
                $this.datepicker('show'); // Explicitly opens the datepicker
            });
        });
    }

    $(document).on('click', '.wtai-cbp-more-data-serp-link', function (e) {

        var $this = $(this);
        var container = $this.closest('.wtai-cbp-more-data-wrap');
        var serpWrap = container.find('.wtai-keyword-serp-wrap');

        /** prevent closing of more date wrap */
        var wrap = $this.closest('.wtai-cbp-more-data-wrap');
        wrap.show();
        /** /prevent closing of more date wrap */

        var wrapIndex = wrap.attr('data-index');
        $('.wtai-cbp-keyword-info-wrap[data-index="' + wrapIndex + '"]').attr('data-state', 'shown');

        $this.blur();
        serpWrap.show();

        $this.addClass('wtai-serp-container-active');

        positionSerpDataWrap(container, serpWrap);
    });

    function positionSerpDataWrap(container, serpWrap) {
        var scrollTop = $('.wtai-keyword-pipeline-content-inner-scrolled-wrap').scrollTop();

        // Calculate the position of the container
        var containerOffset = container.offset();
        var containerHeight = container.outerHeight();
        var containerWidth = container.outerWidth();
        var serpWrapHeight = serpWrap.outerHeight();
        var serpWrapWidth = serpWrap.outerWidth();
        var viewportHeight = $(window).height();
        var viewportWidth = $(window).width();

        // Determine the best position for serpWrap
        var topSpace = containerOffset.top + scrollTop;
        var bottomSpace = viewportHeight - (containerOffset.top + scrollTop + containerHeight);
        var leftSpace = containerOffset.left;
        var rightSpace = viewportWidth - (containerOffset.left + containerWidth);

        var posMargin = 10;

        // Reset any previous positioning
        serpWrap.css({ top: '', bottom: '', left: '', right: '' });

        if (bottomSpace >= serpWrapHeight) {
            // Position below the container
            serpWrap.css({ top: '0px', bottom: '' });
        } else if (topSpace >= serpWrapHeight) {
            // Position above the container
            serpWrap.css({ bottom: '0px', top: '' });
        } else {
            // Default to positioning below the container if no space is sufficient
            serpWrap.css({ top: containerHeight + 'px', left: '0' });
        }

        if (rightSpace >= (serpWrapWidth + posMargin)) {
            // Position to the right of the container
            serpWrap.css({ right: '', left: (containerWidth + posMargin) + 'px' });
        } else if (leftSpace >= (serpWrapWidth + posMargin)) {
            // Position to the left of the container
            serpWrap.css({ left: '', right: (containerWidth + posMargin) + 'px' });
        } else {
            // Default to positioning below the container if no space is sufficient
            serpWrap.css({ top: containerHeight + 'px', left: '0' });
        }
    }

    bindScrollEventSerpWrap();
    function bindScrollEventSerpWrap() {
        // Dynamically look for existence and then bind
        var scrolledWrap = $('.wtai-keyword-pipeline-content-inner-scrolled-wrap');
        if (scrolledWrap.length) {
            scrolledWrap.on('scroll', function () {
                var serpLink = $('.wtai-cbp-more-data-serp-link.wtai-serp-container-active');

                if (serpLink.length) {
                    var container = serpLink.closest('.wtai-cbp-more-data-wrap');
                    var serpWrap = container.find('.wtai-keyword-serp-wrap');

                    positionSerpDataWrap(container, serpWrap);
                }
            });
        } else {
            // Retry if element is not ready
            setTimeout(bindScrollEventSerpWrap, 100);
        }
    }

    $(document).on('click', '.wtai-serp-container .wtai-keyword-serp-header-close', function (e) {
        var $this = $(this);
        var container = $this.closest('.wtai-cbp-more-data-wrap');
        var serpWrap = container.find('.wtai-keyword-serp-wrap');

        /** prevent closing of more date wrap */
        var wrap = $this.closest('.wtai-cbp-more-data-wrap');
        wrap.show();
        /** /prevent closing of more date wrap */

        serpWrap.hide();

        container.find('.wtai-cbp-more-data-serp-link').removeClass('wtai-serp-container-active');
    });

    $(document).on('wtaiProcessKeywordOptimization', function (e, messageEntry) {
        e.stopImmediatePropagation();

        var currentproductId = $('#wtai-edit-post-id').val();
        var status = messageEntry.encodedMsg.status;
        var recordId = messageEntry.encodedMsg.recordId;
        var status_display = messageEntry.encodedMsg.statusDisplay;

        var singlePageProcessed = false;
        if ($('#wtai-edit-post-id').length) {
            if (currentproductId == recordId) {
                singlePageProcessed = true;

                var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;

                // Start the progress bar.
                var maxProgress = getMaxKeywordAnalaysisProgress();

                //console.log('keyword status ', status);

                if (status == 'Failed') {
                    renderFailedKeywordProcessingStep1();
                    updateSingleEditKeywordOptimizationProgressBar(false, 'failed', maxProgress, maxProgress, '', true);

                    handleKeywordOptimizationGridProcessing(recordId, false, status);
                } else {
                    if (status == 'Completed') {
                        var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;
                        var force_ko_analysis = $('.wtai-keyword-optimization-start-analysis-btn').attr('data-force-ko-analysis');
                        
                        force_ko_analysis = parseInt(force_ko_analysis);
                        if (isNaN(force_ko_analysis)) {
                            force_ko_analysis = 0;
                        }

                        handleKeywordOptimizationGridProcessing(recordId, false, status);

                        //console.log('completed close grid loader', recordId);

                        if( force_ko_analysis == 1 ){
                            auto_generate_after_ko = 0;
                        }

                        // Render the pipeline data.
                        if (auto_generate_after_ko == 0) {
                            $(document).trigger('wtaiResetKOGenerateFailedFields');

                            populatePipelineDrawer( true, true, false, [], false, true );
                        } else {
                            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').text(WTAI_KEYWORD_OBJ.generatingTextLabel);
                        }
                    } else if (status == 'Pending' || status == 'InProgress' || status == 'Running') {
                        renderInProgressKeywordProcessingStep1();

                        var progress = $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-progress');

                        if (isNaN(progress)) {
                            progress = 1;
                        }

                        handleKeywordOptimizationGridProcessing(recordId, true, status);

                        updateSingleEditKeywordOptimizationProgressBar(false, 'loading', maxProgress, progress, status_display, true);
                    }
                }
            }
        }

        var bulkIsProcessing = false;
        if( status == 'Completed' || status == 'Failed' ){
            bulkIsProcessing = false;

            if( ! singlePageProcessed && status == 'Completed' ){
                // Update grid data.
                updateGridKeywordOptimizationData(recordId);
            }
        } else  if( status == 'Pending' || status == 'InProgress' || status == 'Running' ){
            bulkIsProcessing = true;

            if( ! singlePageProcessed ){
                $('.wtai-bulk-ko-note-description-txt').show();
                $('.wtai-bulk-generate-note-description-txt').hide();
            }
        }

        // Check in grid mode.
        if (!singlePageProcessed) {
            handleKeywordOptimizationGridProcessing(recordId, bulkIsProcessing, status);
        }
    });

    function updateGridKeywordOptimizationData(recordId){
        var wtai_nonce = get_wp_nonce();
        var record_type = $('#wtai-record-type').val();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: {
                action: 'wtai_get_grid_keyword_optimization_values',
                record_id: recordId,
                record_type: record_type,
                wtai_nonce: wtai_nonce,
            },
            success: function (response) {
                // Display traffic potential and target keywords.
                var ko_grid_data_array = response.ko_grid_data_array;

                updateKOGrid( recordId, ko_grid_data_array );
            },
            error: function () {
            }
        });
    }

    function resetKeywordOptimizationDrawer(hideFooter = false) {
        if (hideFooter) {
            $('.wtai-footer-wrap').hide();
        }

        // Do not show first.
        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-info-date-cta-wrap').hide();
        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-cluster-based-pipelines-wrap').html('');
        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-pool-wrap').html('');
    }

    function updateSingleEditKeywordOptimizationProgressBar(doImageProcessing, state = 'initial', maxProgress = 0, currentProgress = 0, customProgressText = '', showLoader = false) {
        var textLabel = '';
        var iconClass = '';
        if (state == 'initial') {
            if (doImageProcessing) {
                textLabel = WTAI_KEYWORD_OBJ.preparingImagesLabel;
            }
            else {
                textLabel = WTAI_KEYWORD_OBJ.keywordAnalysisInProgressLabel;
            }
        }

        $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-cta-wrap-wrap').hide();
        $('.wtai-single-edit-progress-bar-wrap .wtai-main-loading').removeClass('wtai-failed');
        $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').removeClass('wtai-failed');
        $('.wtai-single-edit-progress-bar-wrap .wtai-progress-ko-sub-text-wrap').show();
        if (state == 'failed') {
            textLabel = WTAI_KEYWORD_OBJ.keywordAnalysisFailedLabel;
            iconClass = 'wtai-error';

            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-cta-wrap-wrap').show();
            $('.wtai-single-edit-progress-bar-wrap .wtai-main-loading').addClass('wtai-failed');
            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').addClass('wtai-failed');

            $('.wtai-single-edit-progress-bar-wrap .wtai-progress-ko-sub-text-wrap').hide();

            // Reset the generate failed fields.
            $(document).trigger('wtaiResetKOGenerateFailedFields');
        }

        if (state == 'loading') {
            if (customProgressText != '') {
                textLabel = customProgressText;
            }
        }

        // Set the progress bar label text.
        $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').text(textLabel);

        // Set the icon class.
        $('.wtai-single-edit-progress-bar-wrap .wtai-se-progress-icon').removeClass('wtai-done');
        $('.wtai-single-edit-progress-bar-wrap .wtai-se-progress-icon').removeClass('wtai-error');
        $('.wtai-single-edit-progress-bar-wrap .wtai-se-progress-icon').addClass(iconClass);

        // Set the progress bar.
        if (isNaN(currentProgress)) {
            currentProgress = 1;
        }

        var per = (parseInt(currentProgress) / parseInt(maxProgress)) * 100;
        if (per > 100) {
            per = 100;
        }

        var nextProgress = parseInt(currentProgress) + 1;
        $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-progress', nextProgress);
        $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-max-progress', maxProgress);
        $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper .wtai-main-loading').css('width', per + '%');

        // Handle button disable.
        handle_disable_action_buttons_during_keyword_analysis(true, state);

        // Show loader.
        if (showLoader) {
            $('.wtai-single-edit-progress-bar-wrap').show();
        } else {
            $('.wtai-single-edit-progress-bar-wrap').hide();
        }
    }

    /*
    @param bool resetDrawer = true, 
    @param bool reloadIntents = false, 
    @param bool display_text_completed_popup = false, 
    @param array generate_error = [], 
    @param bool refresh_credits = false, 
    @param bool show_drawer = true
    */
    function populatePipelineDrawer( resetDrawer = true, reloadIntents = false, display_text_completed_popup = false, generate_error = [], refresh_credits = false, show_drawer = true ) {

        if (resetDrawer) {
            resetKeywordOptimizationDrawer(true);
        }

        if( $('#wtai-edit-post-id').length <= 0 ){
            return;
        }

        if( parseInt( $('#wtai-edit-post-id').val() ) <= 0 || $('#wtai-edit-post-id').val() == '' ){
            return;
        }

        // Disabled the x button.
        $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');

        // Force hide tooltip.
        try {
            setTimeout(function () {
                var $searchIntentElements = $('.wtai-single-keyword-search-intent-option-item');
        
                // Check if Tooltipster is initialized on the element
                if ($searchIntentElements.data('tooltipster') !== undefined) {
                    $searchIntentElements.tooltipster('hide');
                    $searchIntentElements.tooltipster('disable');
                }
            }, 300);
        }
        catch (err) {
        }

        // Reset allPipelineKeywordDetails.
        allPipelineKeywordDetails = [];

        var wtai_nonce = get_wp_nonce();

        var data = {
            action: 'wtai_get_keyword_optimization_analysis',
            record_id: $('#wtai-edit-post-id').val(),
            record_type: $('#wtai-record-type').val(),
            wtai_nonce: wtai_nonce,
            refresh_credits: refresh_credits ? 1 : 0,
        };        

        showPipelineDrawerAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: data,
            beforeSend: function () {
            },
            success: function (data) {              

                allPipelineKeywordDetails = data.results.ko_details.all_pipeline_keyword_details;

                //console.log( 'allPipelineKeywordDetails > ', allPipelineKeywordDetails );

                renderKeywordPipelineDrawerData(data, true);

                if (parseInt(data.results.ko_details.available_clusters_to_restore) > 0) {
                    $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-initial-label').hide();
                    $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-restore-label').show();
                } else {
                    $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-initial-label').show();
                    $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-restore-label').hide();
                }

                $('.wtai-keyword-pipeline-content-main-wrap .wtai-keyword-pipeline-content-wrap').show();

                $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-info-date-cta-wrap').show();

                $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').hide();
                $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').show();
                $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step1-active');

                // Render optimizing keywords in Step 1.
                var optimizing_keywords = data.results.ko_details.optimizing_keywords;
                if (optimizing_keywords.length) {
                    $('.wtai-keyword-optimization-keyword-items-list-wrap').html('');

                    var optimized_keyword_html = '';
                    $.each(optimizing_keywords,
                        function (index, value) {
                            optimized_keyword_html += '<div class="wtai-keyword-optimization-keyword-item" ><span class="wtai-keyword-optimization-keyword-item-text" >' + value + '</span> <span class="wtai-keyword-optimization-keyword-item-density">(0.00%)</span></div>';
                        }
                    );

                    $('.wtai-keyword-optimization-keyword-items-list-wrap').html(optimized_keyword_html);
                }

                if( reloadIntents ){
                    var ko_intents = data.results.ko_details.ko_intents;

                    $('.wtai-single-keyword-search-intent-option-list .wtai-single-keyword-search-intent-option-item').each(function () {
                        var searchIntent = $(this).find('.wtai-keyword-search-intent-cb').val();
        
                        if (ko_intents !== undefined &&ko_intents.length > 0 && ko_intents.includes(searchIntent)) {
                            $(this).addClass('wtai-active');
                            $(this).find('.wtai-keyword-search-intent-cb').prop('checked', true);
                        } else {
                            $(this).removeClass('wtai-active');
                            $(this).find('.wtai-keyword-search-intent-cb').prop('checked', false);
                        }
                    });

                    //console.log('ko_intents > ', ko_intents);
                }

                // Handle optimization status.
                $('.wtai-keyword-optimization-status-wrap').hide();
                $('.wtai-restart-keyword-analysis-btn').removeClass('wtai-disabled');

                $('.wtai-last-keyword-optimization-status-txt').val(data.results.ko_details.ko_status);

                // Hide loader and displayu drawer.

                updateSingleEditKeywordOptimizationProgressBar(false, 'initial', 0, 0, '', false);

                if( show_drawer == true ){
                    showKeywordDrawer(true);
                }

                // Remove force disable of others CTAs during keyword analysis.
                handle_disable_action_buttons_during_keyword_analysis(false, '');

                var refresh_status = data.results.ko_details.refresh_status;

                //console.log('refresh_status > ', refresh_status);

                // In case we are in snapshot mode.
                if( refresh_status != 'InProgress' ){
                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').removeClass('wtai-loading-content');
                } else {
                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').addClass('wtai-loading-content');
                }         

                $('.wtai-keyword-pipeline-main-wrap').removeClass('wtai-in-snapshot-view');

                $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-cluster-based-pipelines-wrap').removeClass('wtai-snapshot-enabled');
                $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-pool-wrap').removeClass('wtai-snapshot-enabled');

                $('.wtai-keyword-pipeline-content-header-wrap').removeClass('wtai-snapshot-selected');
                $('.wtai-keyword-pipeline-content-header-wrap').find('.wtai-keyword-pipeline-snapshot-datepicker').val('');

                $('.wtai-keyword-pipeline-info-refresh-cta').removeClass('wtai-disabled');

                // Update traffic potential and target keywords.

                // Remove reflesh loading state.
                if( refresh_status != 'InProgress' ){
                    var label1 = $('.wtai-keyword-pipeline-info-refresh-cta').attr('data-label1');

                    $('.wtai-keyword-pipeline-info-refresh-cta').removeClass('wtai-disabled');
                    $('.wtai-keyword-pipeline-info-refresh-cta').find('.wtai-refresh-text').text(label1);
                    $('.wtai-keyword-pipeline-info-refresh-cta').find('.wtai-refresh-ico').removeClass('wtai-refreshing-now');

                    $('.wtai-keyword-pipeline-snapshot-datepicker-wrap').removeClass('wtai-loading-data');
                    $('.wtai-keyword-pipeline-snapshot-datepicker-wrap input').prop('disabled', false);
                } else {
                    var label2 = $('.wtai-keyword-pipeline-info-refresh-cta').attr('data-label2');

                    $('.wtai-keyword-pipeline-info-refresh-cta').addClass('wtai-disabled');
                    $('.wtai-keyword-pipeline-info-refresh-cta').find('.wtai-refresh-text').text(label2);
                    $('.wtai-keyword-pipeline-info-refresh-cta').find('.wtai-refresh-ico').addClass('wtai-refreshing-now');

                    $('.wtai-keyword-pipeline-snapshot-datepicker-wrap').addClass('wtai-loading-data');
                    $('.wtai-keyword-pipeline-snapshot-datepicker-wrap input').prop('disabled', true);
                }

                $('.wtai-keyword-optimization-start-analysis-btn').attr('data-force-ko-analysis', '0');
                $('.wtai-keyword-optimization-start-analysis-btn').attr('data-skip-image-analysis', '0');

                if( display_text_completed_popup == true ){
                    var generate_error_json = generate_error.length > 0 ? JSON.stringify(generate_error) : '';

                    //console.log('generate_error_json > ', generate_error_json);

                    $('.wtai-keyword-drawer-close-cta').attr('data-generate-display-popup', '1');
                    $('.wtai-keyword-drawer-close-cta').attr('data-generate-display-error', generate_error_json);
                }      
                
                if( refresh_credits == true && data.results.available_credit_label != '' && data.results.available_credit_label != undefined ){
                    //console.log('refresh_credits ' + refresh_credits + ' > ' + data.results.available_credit_label + ' > ' + data.results.is_premium);
                    $('.wtai-credit-available-wrap .wtai-credit-available').html(data.results.available_credit_label);

                    $(document).trigger('wtai_single_edit_premium_state', {
                        is_premium: data.results.is_premium,
                    });

                    $(document).trigger('wtai_single_edit_density_premium_state', {
                        is_premium: data.results.is_premium,
                    });
                }

                // Update highlighted keywords.
                $(document).trigger('wtai_single_edit_update_highlighted_keywords');

                setTimeout(function () {
                    $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                }, 1000);

                // Attach scroll event to more data wrap.
                attachScrollEventMoreDataWrap();
            }
        });
    }

    function attachScrollEventMoreDataWrap(){
        bindScrollEventMoreDataWrap();
        bindScrollEventTriggerActionSelect();
    }

    // Event to update keyword analysis view count

    $(document).on('wtai_render_keyword_pipeline_drawer', function (e, args) {
        e.stopImmediatePropagation();

        var data = args.data;

        renderKeywordPipelineDrawerData(data, true);

        // Display restore pipeline if there is any.        
        if (parseInt(data.results.ko_details.available_clusters_to_restore) > 0) {
            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-initial-label').hide();
            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-restore-label').show();
        } else {
            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-initial-label').show();
            $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-restore-label').hide();
        }

        if (parseInt(data.keyword_optimization_data.drawer_display_status) == 1) {
            $('.wtai-keyword-pipeline-content-main-wrap .wtai-keyword-pipeline-content-wrap').show();

            $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-info-date-cta-wrap').show();

            showKeywordDrawer(true);
        }
    });

    function isNumeric(value) {
        return /^-?\d+(\.\d+)?$/.test(value);
    }

    function renderKeywordPipelineDrawerData(data, loadSnapshot = true) {

        $('.wtai-view-current-pipeline-btn').removeClass('wtai-disabled-loading-button');   

        var ko_details = data.results.ko_details;
        var record_id = ko_details.record_id;
        var traffic_potential_display = ko_details.traffic_potential_display;
        var target_keywords_display = ko_details.target_keywords_display;
        var traffic_potential = ko_details.traffic_potential;

        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-last-updated-date').html(data.results.keyword_analysis_date_modified_formatted);

        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-cluster-based-pipelines-wrap').html(data.results.cluster_html);
        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-pool-wrap').html(data.results.keyword_pool_html);

        // Set grid KO data.
        if ($('.wtai-list-table tbody tr#wtai-table-list-' + record_id).length) {
            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td .wtai-traffic-potential-wrap').html(traffic_potential_display);
            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td .wtai-target-keywords-wrap').html(target_keywords_display);

            if (traffic_potential != '-') {
                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td .wtai-traffic-potential-wrap').addClass('wtai-has-data');
            } else {
                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td .wtai-traffic-potential-wrap').removeClass('wtai-has-data');
            }
        }

        // Set trigger actioon view states.
        setTriggerActionViewStates();

        // Set keyword draggable pool.
        setKeywordDraggablePool();

        // Reset generate button state.
        $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis', '0');

        // Display tooltip for edit pencil.
        load_ko_edit_pencil_tooltip();

        if (loadSnapshot) {
            getAvailableSnapshot(data);
        }

        // Display trigger actions tooltip.
        load_keyword_optimization_tooltip();
        toggle_keyword_optimization_tooltip();

        // Display tooltip for lock and unlock button.
        load_ko_lock_unlock_button_tooltip();
    }

    function getKeyByValue(value, myArray) {
        return Object.keys(myArray).find(key => myArray[key] === value);
    }

    function getSeedKeywords() {
        var seedKeywords = [];
        $('.wtai-keyword-optimization-keyword-selected-wrap').find('.wtai-keyword-item').each(function () {
            seedKeywords.push($(this).find('.wtai-keyword-item-name').text());
        });

        return seedKeywords;
    }

    function returnKeywordToPool(keyword) {
        if (keyword == null || keyword == undefined) {
            return;
        }

        if (keyword.trim() == '') {
            return;
        }

        var keywordData = getKeywordDataFromAllPipelineKeywordDetails( keyword );

        if( ! keywordData || keywordData === undefined || keywordData === null ){
            return;
        }

        var seedKeywords = getSeedKeywords();

        var is_seed_keyword = false;
        var keywordFound = false;
        $('.wtai-keyword-pipeline-cbp-pool-list-item').each(function () {
            var keyword_pool_item = $(this).find('.wtai-keyword-pipeline-cbp-pool-list-item-text').text().trim();

            if (keyword_pool_item.toLowerCase() == keyword.toLowerCase()) {
                var keyword_text_key = slugifyString(keyword_pool_item);

                $(this).removeClass('wtai-dropped-item');
                $(this).removeClass('wtai-dropped-item-' + keyword_text_key);

                if ($('.wtai-keyword-pool-more-data-wrap-' + keyword_text_key).hasClass('wtai-dropped-item')) {
                    $('.wtai-keyword-pool-more-data-wrap-' + keyword_text_key).removeClass('wtai-dropped-item');
                    $('.wtai-keyword-pool-more-data-wrap-' + keyword_text_key).removeClass('wtai-dropped-item-' + keyword_text_key);
                }

                keywordFound = true;
            }
        });

        //console.log('keywordFound', keywordFound);

        if (!keywordFound) {
            var keywordLength = $('.wtai-keyword-pipeline-cbp-pool-list-item').length;
            var keywordIndex = slugifyString(keyword);

            var itemClass = '';
            if (seedKeywords.includes(keyword)) {
                is_seed_keyword = true;
                itemClass = 'wtai-keyword-pipeline-cbp-pool-list-manual-item';
            }

            var difficulty = parseInt( keywordData.difficulty );
            var level = keywordData.level;
            var keyword_character_count = parseInt( keyword.length );

            // Append in keyword item in pool.
            var keyword_html = '<div class="wtai-keyword-pipeline-cbp-pool-list-item ' + itemClass + ' wtai-keyword-pipeline-cbp-pool-list-item-' + keywordIndex + ' ui-draggable ui-draggable-handle" data-index="' + keywordIndex + '" data-volume="' + keywordData.volume + '" data-difficulty="' + level + '" data-difficulty-int="' + difficulty + '" >';
            keyword_html += '<div class="wtai-keyword-pipeline-cbp-pool-list-item-text">' + keyword + '</div>';
            keyword_html += '</div>';

            // Build the keyword pool more data (hover) to follow!.
            if (keywordData != '' && keywordData.keyword != '') {
                var keyword_more_data_html = buildKeywordPoolHoverData(keywordData);

                $('.wtai-keyword-pipeline-cbp-pool-info-hover-wrap .wtai-keyword-pool-more-data-wrap-' + keywordIndex).remove();

                $('.wtai-keyword-pipeline-cbp-pool-info-hover-wrap').append(keyword_more_data_html);

                if (is_seed_keyword) {
                    if ($('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item.wtai-keyword-pipeline-cbp-pool-list-manual-item').length) {
                        $(keyword_html).insertAfter($('.wtai-keyword-pipeline-cbp-pool-list-item.wtai-keyword-pipeline-cbp-pool-list-manual-item').last());

                        //console.log('inserted after last manual item ' + $('.wtai-keyword-pipeline-cbp-pool-list-item.wtai-keyword-pipeline-cbp-pool-list-manual-item').last().length);
                    } else {
                        $('.wtai-keyword-pipeline-cbp-pool-list-wrap').prepend(keyword_html);
                    }
                } else {
                    /*// Insert the keyword in the pool based on the volume.
                    var keyword_volume = keywordData.volume;

                    var keyword_pool_item_inserted = false;
                    $('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item:not(.wtai-keyword-pipeline-cbp-pool-list-manual-item)').each(function () {
                        var keyword_pool_item_volume = $(this).attr('data-volume');

                        // console.log('keyword_volume CHECK: ' + keyword_volume + ' > ' + keyword_pool_item_volume + ' > ', keyword_pool_item_inserted);
                        if (parseInt(keyword_volume) > parseInt(keyword_pool_item_volume) && !keyword_pool_item_inserted) {
                            $(keyword_html).insertBefore($(this));
                            keyword_pool_item_inserted = true;
                        }
                    });

                    if (!keyword_pool_item_inserted) {
                        $('.wtai-keyword-pipeline-cbp-pool-list-main-wrap .wtai-keyword-pipeline-cbp-pool-list-wrap').append(keyword_html);
                    }*/

                    // Insert the keyword in the pool based on the volume, difficulty, character count, and alphabetical order.
                    var keyword_volume = parseInt(keywordData.volume);
                    var keyword_difficulty = parseInt(keywordData.difficulty);
                    var keyword_character_count = parseInt( keyword.length ); // Assuming keywordData.keyword is the string
                    var keyword_pool_item_inserted = false;

                    $('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item:not(.wtai-keyword-pipeline-cbp-pool-list-manual-item)').each(function () {
                        var $this = $(this);
                        var keyword_pool_item_volume = parseInt($this.attr('data-volume'));
                        var keyword_pool_item_difficulty = parseInt($this.attr('data-difficulty-int'));
                        var keyword_pool_item_keyword = $this.find('.wtai-keyword-pipeline-cbp-pool-list-item-text').text().trim();
                        var keyword_pool_item_character_count = parseInt( keyword_pool_item_keyword.length ); // Assume this attribute stores the keyword string for length comparison

                        if (!keyword_pool_item_inserted) {
                            if (keyword_volume > keyword_pool_item_volume ||
                                (keyword_volume === keyword_pool_item_volume && keyword_difficulty > keyword_pool_item_difficulty) ||
                                (keyword_volume === keyword_pool_item_volume && keyword_difficulty === keyword_pool_item_difficulty && keyword_character_count < keyword_pool_item_character_count) ||
                                (keyword_volume === keyword_pool_item_volume && keyword_difficulty === keyword_pool_item_difficulty && keyword_character_count === keyword_pool_item_character_count && keywordData.keyword < keyword_pool_item_keyword)
                            ) {
                                $(keyword_html).insertBefore($this);
                                keyword_pool_item_inserted = true;
                            }
                        }
                    });

                    if (!keyword_pool_item_inserted) {
                        $('.wtai-keyword-pipeline-cbp-pool-list-main-wrap .wtai-keyword-pipeline-cbp-pool-list-wrap').append(keyword_html);
                    }
                }
            }
            else {
                const loadMore = $('.wtai-keyword-pipeline-cbp-pool-list-main-wrap .wtai-keyword-pipeline-cbp-pool-list-wrap > .wtai-keyword-pipeline-cbp-pool-list-load-more').detach();

                $('.wtai-keyword-pipeline-cbp-pool-list-main-wrap .wtai-keyword-pipeline-cbp-pool-list-wrap').append(keyword_html).append(loadMore);
            }
        }

        // Update the pool keywords filter.
        filterKeywordPool();

        // Set returned keyword as draggable in the pool.
        setKeywordDraggablePool();
    }

    function removeKeywordFromPool(keyword) {
        var pipeline_keyword_index = slugifyString(keyword);

        if( $('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item-' + pipeline_keyword_index).length > 0 ){
            $('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item-' + pipeline_keyword_index).remove();
            $('.wtai-keyword-pipeline-cbp-pool-info-hover-wrap .wtai-keyword-pool-more-data-wrap-' + pipeline_keyword_index).remove();
        }        
    }

    function removeForceKeywordFromPool(keyword) {
        var pipeline_keyword_index = slugifyString(keyword);

        $('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item-' + pipeline_keyword_index).remove();
        $('.wtai-keyword-pipeline-cbp-pool-info-hover-wrap .wtai-keyword-pool-more-data-wrap-' + pipeline_keyword_index).remove();

        if( $('.wtai-keyword-pipeline-cbp-pool-info-hover-wrap .wtai-keyword-pool-more-data-wrap-' + pipeline_keyword_index).length > 0 ){
            // Handle keyword pool display.
            displayKeywordPoolNextItem();
        }
    }

    function removeKeywordsInPipelinesFromPool( considerEditedItems = false ) {
        var keywords_removed = [];
        // CBP keywords.
        $('.wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-keyword-info-wrap').each(function () {
            var pipeline_keyword = $(this).find('.wtai-cbp-keyword-text').text().trim();

            if (pipeline_keyword != '') {
                keywords_removed.push(pipeline_keyword);
            }
        });       

        if( considerEditedItems ){
            // CBP keywords.
            $('.wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-keyword-edit-item-wrap').each(function () {
                var pipeline_keyword = $(this).find('.wtai-cbp-keyword-edit-text').text().trim();

                if (pipeline_keyword != '') {
                    keywords_removed.push(pipeline_keyword);
                }
            });
        }

        //console.log('REMOVED KEYWORDS IN CBP: ', keywords_removed);

        // Loop through the keywords removed and remove them from the pool.
        $.each(keywords_removed, function (index, value) {
            var pipeline_keyword_index = slugifyString(value);

            $('.wtai-keyword-pipeline-cbp-pool-list-wrap .wtai-keyword-pipeline-cbp-pool-list-item-' + pipeline_keyword_index).remove();
            $('.wtai-keyword-pipeline-cbp-pool-info-hover-wrap .wtai-keyword-pool-more-data-wrap-' + pipeline_keyword_index).remove();

            if( $('.wtai-keyword-pipeline-cbp-pool-info-hover-wrap .wtai-keyword-pool-more-data-wrap-' + pipeline_keyword_index).length > 0 ){
                // Handle keyword pool display.
                displayKeywordPoolNextItem();
            }
        });
    }

    function handlePipelineAndPoolKeywords() {
        // Get all keywords in the pipeline.
        var pipeline_keywords = [];
        $('.wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-keyword-info-wrap').each(function () {
            var keyword = $(this).find('.wtai-cbp-keyword-text').text().trim();
            if (keyword != '') {
                pipeline_keywords.push(keyword);
            }
        });

        // Get all keywords in the pool.
        var pool_keywords = [];
        $('.wtai-keyword-pipeline-cbp-pool-list-item').each(function () {
            var keyword = $(this).find('.wtai-keyword-pipeline-cbp-pool-list-item-text').text().trim();

            // Check and remove the keyword from the pool if it is in the pipeline. 
            var inPipeline = false;
            // Loop through pipeline_keywords and check if the keyword is in the pipeline.
            $.each(pipeline_keywords, function (index, value) {
                if( value === keyword ){
                    inPipeline = true;
                }
            });                

            if (inPipeline) {
                $(this).remove();
            } else {
                pool_keywords.push(keyword);

                // Check if the pool has dropped item class.
                if ($(this).hasClass('wtai-dropped-item')) {
                    $(this).removeClass('wtai-dropped-item');
                    $(this).removeClass('wtai-dropped-item-' + slugifyString(keyword));
                }
            }
        });

        //console.log('PIPELINE KEYWORDS: ', pipeline_keywords);
        //console.log('POOL KEYWORDS: ', pool_keywords);
    }

    // Click error notice when clicking outside of it.
    $(document).on('click', function (event) {
        var $target = $(event.target);
        if (!$target.closest('.wtai-error-input-notice-msg').length && $('.wtai-error-input-notice-msg').is(':visible') && $('.wtai-cbp-keyword-edit-input-txt.wtai-keyword-has-error').length <= 0 ) {
            $('.wtai-error-input-notice-msg').hide();
        }
    });

    $(document).on('click', '.wtai-error-input-notice-msg', function (event) {
        $(this).hide();
    });

    // Function to compare two arrays for equality in content and position
    function arraysAreDifferent(array1, array2) {
        // Check if the arrays have different lengths
        if (array1.length !== array2.length) {
            return true; // Different if sizes do not match
        }

        // Compare elements positionally
        for (var i = 0; i < array1.length; i++) {
            if (array1[i] !== array2[i]) {
                return true; // Different if any item doesn't match
            }
        }

        return false; // Identical if no differences found
    }

    function makeKeywordsSortableInPipeline() {
        // Make all cells draggable
        $(".wtai-cbp-flex-cell-cluster.wtai-cluster-editing").not('.wtai-cbp-flex-cell-cluster-optimized').find('.wtai-cbp-keyword-edit-item-wrap.wtai-cbp-keyword-edit-item-initial-wrap').draggable({
            snap: ".wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-flex-cell-cluster.wtai-cbp-custom-draggable-cell, .wtai-cbp-keyword-pool-drag-area-wrap",
            snapMode: "both", 
            revert: "invalid", // Revert back to its original position if not dropped in a droppable area
            helper: function () {
                // Create a clone and add the custom class
                var $clone = $(this).clone();
                $clone.addClass('wtai-cbp-keyword-edit-item-wrap-cloned');
                return $clone;
            },
            //handle: ".wtai-cbp-keyword-edit-item-wrap", // Set this class as the dragging handle
            start: function (event, ui) {
                if ($(this).hasClass('wtai-cbp-keyword-edit-item-initial-wrap') == false) {
                    // Prevent default behavior to cancel drag
                    event.preventDefault();
                    return;
                }

                // Add a class to the element being dragged for better identification
                $(this).addClass('wtai-edit-dragging');
                ui.helper.addClass('wtai-edit-dragging');

                maybeAddNoDropClassToPoolItem(ui.helper, ui, 'start');
            },
            drag: function (event, ui) {
                var $draggable = $(this);

                triggerContainerScroll(event, ui, $draggable);
                maybeAddNoDropClassToPoolItem(ui.helper, ui, 'drag');
            },
            stop: function (event, ui) {
                // Remove the class after dragging stops
                $(this).removeClass('wtai-edit-dragging');
                ui.helper.removeClass('wtai-edit-dragging');

                $('.wtai-cbp-keyword-pool-drag-area-content').removeClass('wtai-dragging-ongoing');

                maybeAddNoDropClassToPoolItem(ui.helper, ui, 'stop');
            }
        }).data('draggable-initialized', true); // Track draggable initialization

        // Make the cells themselves droppable to allow swapping
        $(".wtai-cbp-flex-cell-cluster.wtai-cluster-editing").not('.wtai-cbp-flex-cell-cluster-optimized').find('.wtai-cbp-keyword-edit-item-wrap.wtai-cbp-keyword-edit-item-initial-wrap').droppable({
            accept: '.wtai-cbp-flex-cell-cluster.wtai-cluster-editing .wtai-cbp-keyword-edit-item-wrap.wtai-cbp-keyword-edit-item-initial-wrap', // Accept only draggable items with this class
            //hoverClass: "ui-state-highlight", // Add a class to highlight the droppable cell when a draggable is hovered over it
            drop: function (event, ui) {
                // Get the elements
                let $draggedItem = $(ui.draggable);
                let $droppedItem = $(this);

                // Swap their HTML content
                let draggedHTML = $draggedItem.html();
                let droppedHTML = $droppedItem.html();

                var current_dropped_keyword = $droppedItem.find('.wtai-cbp-keyword-edit-text').text().trim();

                if (current_dropped_keyword != '') {
                    var original_item_keyword = '';
                    
                    if( $draggedItem.closest('.wtai-cbp-flex-cell').find('.wtai-cbp-keyword-text').length ){
                        original_item_keyword = $draggedItem.closest('.wtai-cbp-flex-cell').find('.wtai-cbp-keyword-text').attr('data-original-text').trim();
                    }                    

                    $draggedItem.html(droppedHTML);
                    $droppedItem.html(draggedHTML);

                    //console.log('original_item_keyword ', original_item_keyword);
                    //console.log('current_dropped_keyword ', current_dropped_keyword);

                    var currentCluster = $droppedItem.closest('.wtai-cbp-flex-cell').attr('data-cluster');

                    // Handle save state.
                    handleCheckPipelineSaveState(currentCluster);
                } else {

                }
            },
            over: function (event, ui) {
            }
        }).data('droppable-initialized', true); // Track droppable initialization
    }

    function handleCheckPipelineSaveState(currentCluster) {
        var originalKeywords = [];
        $('.wtai-cbp-flex-cell-cluster-' + currentCluster).each(function () {
            if ($(this).find('.wtai-cbp-keyword-text').length) {
                originalKeywords.push($(this).find('.wtai-cbp-keyword-text').attr('data-original-text').trim());
            }
        });

        var newKeywords = [];
        var hasKeywords = false;
        $('.wtai-cbp-flex-cell-cluster-' + currentCluster).each(function () {
            if ($(this).find('.wtai-cbp-keyword-edit-text').length) {
                var keyword = $(this).find('.wtai-cbp-keyword-edit-text').first().text().trim();
                newKeywords.push(keyword);

                if( keyword != '' ){
                    hasKeywords = true;
                }
            }
        });

        if (arraysAreDifferent(originalKeywords, newKeywords)) {
            // Check if the current cluster has any edits.
            enableKeywordPipelineSaveBtn(currentCluster);
        } else {
            disableKeywordPipelineSaveBtn(currentCluster);
        }

        // If the cluster has no keywords, disable the save button.
        if( ! hasKeywords && currentCluster == 'custom_new' ){
            disableKeywordPipelineSaveBtn(currentCluster);
        }

        //console.log('originalKeywords ', originalKeywords);
        //console.log('newKeywords ', newKeywords);

        $(this).trigger('wtai-cluster-changed', {
            cluster: currentCluster,
            newKeywords
        });
    }

    $(document).on('wtai_display_keyword_optimization_status', function (e, args) {
        e.stopImmediatePropagation();

        var data = args.data;

        //console.log('keyword optimization status: ', data);

        renderKeywordOptimizationStatus(data);

        // Toggle the auto generate checkbox.
        toggleKeywordAutoGenerateCheckbox();
    });

    function renderKeywordOptimizationStatus(data) {
        var analysis_data = data.results;
        var analysis_status = analysis_data.analysis_status;

        $('.wtai-keyword-optimization-status-wrap').hide();
        $('.wtai-restart-keyword-analysis-btn').removeClass('wtai-disabled');

        $('.wtai-last-keyword-optimization-status-txt').val(analysis_status);

        if (analysis_status == 'Failed') {
            renderFailedKeywordProcessingStep1();
        } else if (analysis_status == 'Pending' || analysis_status == 'InProgress' || analysis_status == 'Running') {
            renderInProgressKeywordProcessingStep1();

            // Disable the generate all button.
            handle_disable_action_buttons_during_keyword_analysis(true, 'loading');
        }
    }

    function renderFailedKeywordProcessingStep1() {
        $('.wtai-keyword-optimization-keyword-items-list-wrap').html('<div class="wtai-optimizing-keywords-no-data" >' + WTAI_KEYWORD_OBJ.noKeywordsLabel + '</div>');

        $('.wtai-keyword-optimization-status-wrap').hide();

        $('.wtai-keyword-optimization-status-wrap.wtai-notice-status-failed').show();

        $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step1-active');
        $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step2-active');

        $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').show();
        $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').hide();

        $('.wtai-keyword-analysis-options-wrap').addClass('wtai-ko-step1-active');

        $('.wtai-last-keyword-optimization-status-txt').val('Failed');

        $('.wtai-view-current-pipeline-btn').addClass('wtai-disabled');
    }

    function renderInProgressKeywordProcessingStep1() {
        $('.wtai-keyword-optimization-keyword-items-list-wrap').html('<div class="wtai-optimizing-keywords-no-data" >' + WTAI_KEYWORD_OBJ.noKeywordsLabel + '</div>');

        $('.wtai-keyword-optimization-status-wrap').hide();

        $('.wtai-keyword-optimization-status-wrap.wtai-notice-status-inprogress').show();

        $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step1-active');
        $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step2-active');

        $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').hide();
        $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').show();

        $('.wtai-keyword-analysis-options-wrap').addClass('wtai-ko-step2-active');

        $('.wtai-restart-keyword-analysis-btn').addClass('wtai-disabled');

        $('.wtai-last-keyword-optimization-status-txt').val('Running');

        $('.wtai-view-current-pipeline-btn').addClass('wtai-disabled');
    }

    function handleKeywordInputCharacterCountLimit(elem) {
        var xval = elem.val();
        var char_length = xval.length;

        elem.closest('.wtai-ko-input-form-field-wrap').find('.wtai-ko-char-count-wrap .wtai-char-count').text(char_length);
    }

    function slugifyString(title) {
        // Convert the title to a string, trim whitespace, and convert to lowercase
        title = title.toString().trim().toLowerCase();

        // Define a mapping of special characters to their replacements
        const specialChars = {
            'à': 'a', 'á': 'a', 'ä': 'a', 'â': 'a', 'ã': 'a', 'å': 'a',
            'è': 'e', 'é': 'e', 'ë': 'e', 'ê': 'e',
            'ì': 'i', 'í': 'i', 'ï': 'i', 'î': 'i',
            'ò': 'o', 'ó': 'o', 'ö': 'o', 'ô': 'o', 'õ': 'o',
            'ù': 'u', 'ú': 'u', 'ü': 'u', 'û': 'u',
            'ñ': 'n',
            'ç': 'c',
            'ß': 'ss',
            '&': 'and',
            ' ': '-'
        };

        // Replace special characters according to the mapping
        title = title.replace(/[àáäâãåèéëêìíïîòóöôõùúüûñçß& ]/g, char => specialChars[char] || char);

        // Remove remaining invalid characters
        title = title.replace(/[^a-z0-9-]/g, '');

        // Remove duplicate hyphens
        title = title.replace(/--+/g, '-');

        // Remove leading or trailing hyphens
        title = title.replace(/^-+|-+$/g, '');

        return title;
    }

    function buildKeywordPoolHoverData(keywordData = []) {
        var keyword_more_data_html = '';
        if (keywordData != '' && keywordData.keyword != '') {
            var keyword = keywordData.keyword;
            var keywordIndex = slugifyString(keyword);

            var seedKeywords = getSeedKeywords();

            var is_seed_keyword = false;
            var itemClass = '';
            if (seedKeywords.includes(keyword)) {
                is_seed_keyword = true;
                itemClass = 'wtai-keyword-pool-more-data-manual-wrap';
            }

            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-wrap wtai-keyword-pool-more-data-wrap-' + keywordIndex + ' ' + itemClass + '" style="display: none;">';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-inner-wrap">';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-text">' + keywordData.keyword + '</div>';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-wrap">';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-row">';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-label">' + WTAI_KEYWORD_OBJ.difficultyKeywordLabel + '</div>';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-value wtai-keyword-pool-more-data-difficulty" data-difficulty="' + keywordData.difficulty + '" >' + keywordData.level_label + '</div>';
            keyword_more_data_html += '</div>';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-row">';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-label">' + WTAI_KEYWORD_OBJ.volumeKeywordLabel + '</div>';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-value wtai-keyword-pool-more-data-volume">' + keywordData.volume + '</div>';
            keyword_more_data_html += '</div>';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-row">';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-label">' + WTAI_KEYWORD_OBJ.trafficPotentailKeywordLabel + '</div>';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-value">' + keywordData.traffic_potential + '</div>';
            keyword_more_data_html += '</div>';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-row wtai-keyword-pool-more-data-keyword-details-cell-label">';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-cell">' + WTAI_KEYWORD_OBJ.intentKeywordLabel + '</div>';
            keyword_more_data_html += '<div class="wtai-keyword-pool-more-data-keyword-details-cell wtai-keyword-pool-more-data-keyword-details-cell-value">' + keywordData.intent_display + '</div>';
            keyword_more_data_html += '</div>';
            keyword_more_data_html += '</div>';
            keyword_more_data_html += '</div>';
            keyword_more_data_html += '</div>';
        }

        return keyword_more_data_html;
    }

    $(document).on('change', '.wtai-keyword-pool-filter-difficulty-all-cb', function () {
        if ($(this).is(':checked')) {
            $('.wtai-keyword-pool-filter-difficulty-cb').prop('checked', true);
        } else {
            $('.wtai-keyword-pool-filter-difficulty-cb').prop('checked', false);
        }

        filterKeywordPool();
    });

    $(document).on('change', '.wtai-keyword-pool-filter-difficulty-cb', function () {
        if ($('.wtai-keyword-pool-filter-difficulty-cb:checked').length == $('.wtai-keyword-pool-filter-difficulty-cb').length) {
            $('.wtai-keyword-pool-filter-difficulty-all-cb').prop('checked', true);
        } else {
            $('.wtai-keyword-pool-filter-difficulty-all-cb').prop('checked', false);
        }

        var selectedLength = $('.wtai-keyword-pool-filter-difficulty-cb:checked').length;
        if (selectedLength > 0 && selectedLength != $('.wtai-keyword-pool-filter-difficulty-cb').length) {
            var textSelected = $('.wtai-keyword-pipeline-cbp-pool-filter-difficulty .wtai-keyword-pool-selected-filter').attr('data-selected-text');
            textSelected = textSelected.replace("%s", selectedLength);

            $('.wtai-keyword-pipeline-cbp-pool-filter-difficulty .wtai-keyword-pool-selected-filter').text(textSelected);
        } else {
            var textSelected = $('.wtai-keyword-pipeline-cbp-pool-filter-difficulty .wtai-keyword-pool-selected-filter').attr('data-original-text');

            $('.wtai-keyword-pipeline-cbp-pool-filter-difficulty .wtai-keyword-pool-selected-filter').text(textSelected);
        }

        filterKeywordPool();
    });

    $(document).on('change', '.wtai-keyword-pool-filter-volume-rd', function () {
        var selectedLength = $('.wtai-keyword-pool-filter-volume-rd:checked').length;
        var selectedValue = $('.wtai-keyword-pool-filter-volume-rd:checked').val();

        //console.log('selectedValue ', selectedValue);

        if (selectedLength > 0 && selectedValue != 'all') {
            var textSelected = $('.wtai-keyword-pipeline-cbp-pool-filter-volume .wtai-keyword-pool-selected-filter').attr('data-selected-text');
            textSelected = textSelected.replace("%s", selectedLength);

            $('.wtai-keyword-pipeline-cbp-pool-filter-volume .wtai-keyword-pool-selected-filter').text(textSelected);
        } else {
            var textSelected = $('.wtai-keyword-pipeline-cbp-pool-filter-volume .wtai-keyword-pool-selected-filter').attr('data-original-text');

            $('.wtai-keyword-pipeline-cbp-pool-filter-volume .wtai-keyword-pool-selected-filter').text(textSelected);
        }

        filterKeywordPool();
    });

    function displayKeywordPoolNextItem(){
        var currentPage = parseInt( $('.wtai-pool-current-page').val() );

        var visibleItems = $('.wtai-keyword-pipeline-cbp-pool-list-item:visible').length;
        
        var loadNewItem = false;
        if( currentPage <= 1 && visibleItems < 20 ){
            loadNewItem = true;
        } else {
            var itemsToLoad = 30 * currentPage;
            if( visibleItems < itemsToLoad ){
                loadNewItem = true;
            }
        }

        if( loadNewItem ){
            loadMoreKeywordPoolItems( 1 );      
        }
    }


    function filterKeywordPool() {
        var itemsToShowInitially = 20;

        var selected_difficulty = [];
        $('.wtai-keyword-pool-filter-difficulty-cb:checked').each(function () {
            selected_difficulty.push($(this).val());
        });

        var selected_volume = '';
        $('.wtai-keyword-pool-filter-volume-rd:checked').each(function () {
            selected_volume = $(this).val();
        });

        // Determine volume range based on selected option
        var volumeMin = 0;
        var volumeMax = Infinity;

        if (selected_volume === '50001') {
            volumeMin = 50001;
        } else if (selected_volume === '10001-50000') {
            volumeMin = 10001;
            volumeMax = 50000;
        } else if (selected_volume === '0-10000') {
            volumeMin = 0;
            volumeMax = 10000;
        }

        // Find items to show based on selected difficulties and volume
        var matchingItems = $('.wtai-keyword-pipeline-cbp-pool-list-item').filter(function () {
            if ($(this).hasClass('wtai-kp-no-data')) {
                return false;
            }

            var itemDifficulty = $(this).data('difficulty');
            var itemVolume = parseInt($(this).data('volume'), 10);

            // Check for difficulty and volume criteria
            var isDifficultyMatch = selected_difficulty.length === 0 || selected_difficulty.includes(itemDifficulty);
            var isVolumeMatch = !isNaN(itemVolume) && itemVolume >= volumeMin && itemVolume <= volumeMax;

            return isDifficultyMatch && isVolumeMatch;
        });

        // Hide all items initially
        $('.wtai-keyword-pipeline-cbp-pool-list-item').hide();

        matchingItems.slice(0, itemsToShowInitially).show();

        // Show all without data.
        if ((selected_difficulty.length == 0 || $('.wtai-keyword-pool-filter-difficulty-all-cb:checked').length > 0) && selected_volume != 'all') {
            $('.wtai-keyword-pipeline-cbp-pool-list-item.wtai-kp-no-data').show();
        }

        //console.log('matchingItems ', matchingItems.length);

        // Handle "Load more" button visibility
        if (matchingItems.length > itemsToShowInitially) {
            $('.wtai-keyword-pipeline-cbp-pool-list-load-more').show();
        } else {
            $('.wtai-keyword-pipeline-cbp-pool-list-load-more').hide();
        }

        var visible_items = $('.wtai-keyword-pipeline-cbp-pool-list-item:visible').length;

        //console.log('visible_items ', visible_items);

        // Display no data item if no matching items.
        if (visible_items <= 0) {
            $('.wtai-keyword-pipeline-cbp-pool-no-data-item').show();
        } else {
            $('.wtai-keyword-pipeline-cbp-pool-no-data-item').hide();
        }

        setPoolCurrentPageNumber();
    }

    $(document).on('click', '.wtai-keyword-pipeline-cbp-pool-list-load-more .wtai-keyword-pipeline-cbp-pool-list-load-more-button', function () {
        loadMoreKeywordPoolItems( 30 );
    });

    function loadMoreKeywordPoolItems( customNumberToLoad = 0 ) {        
        var itemsToLoad = 30;      
        
        if( customNumberToLoad > 0 ){
            itemsToLoad = customNumberToLoad;
        }

        // Consider existing filter criteria for additional items
        var matchingItems = $('.wtai-keyword-pipeline-cbp-pool-list-item:hidden').not('.wtai-dropped-item').filter(function () {
            var itemDifficulty = $(this).data('difficulty');
            var itemVolume = parseInt($(this).data('volume'), 10);

            var selected_difficulty = $('.wtai-keyword-pool-filter-difficulty-cb:checked').map(function () {
                return $(this).val();
            }).get();

            var selected_volume = $('.wtai-keyword-pool-filter-volume-rd:checked').val();
            var volumeMin = 0;
            var volumeMax = Infinity;

            if (selected_volume === '50001') {
                volumeMin = 50001;
            } else if (selected_volume === '10001-50000') {
                volumeMin = 10001;
                volumeMax = 50000;
            } else if (selected_volume === '0-10000') {
                volumeMin = 0;
                volumeMax = 10000;
            }

            // Verifying difficulty and volume match
            var isDifficultyMatch = selected_difficulty.length === 0 || selected_difficulty.includes(itemDifficulty);
            var isVolumeMatch = !isNaN(itemVolume) && itemVolume >= volumeMin && itemVolume <= volumeMax;

            return isDifficultyMatch && isVolumeMatch;
        });

        // Show next batch of items
        matchingItems.slice(0, itemsToLoad).show().removeClass('wtai-keyword-pipeline-cbp-pool-list-item-hidden');


        // Hide "Load more" button if no more items to load
        if (matchingItems.length <= itemsToLoad) {
            $('.wtai-keyword-pipeline-cbp-pool-list-load-more').hide();
        }      
        
        setPoolCurrentPageNumber();
    }

    function setPoolCurrentPageNumber(){
        // Handle page count display
        var currentlyVisibleItems = $('.wtai-keyword-pipeline-cbp-pool-list-item:visible').length;
        var calculatedPage;
        var itemsToLoad = 30;
        var initialItems = 20;

        if (currentlyVisibleItems <= initialItems) {
            calculatedPage = 1; // If 20 or less, we're on the first page
        } else {
            calculatedPage = 1 + Math.ceil((currentlyVisibleItems - initialItems) / itemsToLoad);
        }

        //console.log("Current Page:", calculatedPage);
        $('.wtai-pool-current-page').val(calculatedPage);
    }

    function displayPoolItemsBasedOnPageNumber( currentPage ){
        if( currentPage > 1 ){
            for( var i = 1; i < currentPage; i++ ){
                $('.wtai-keyword-pipeline-cbp-pool-list-load-more .wtai-keyword-pipeline-cbp-pool-list-load-more-button').trigger('click');
            }
        }
    }

    function getDifficultyOrder() {
        var difficulty_order = ['low', 'low_mid', 'mid', 'mid_high', 'high'];

        return difficulty_order;
    }

    $(document).on('click', '.wtai-cbp-arrangement-dropdown-list-wrap .wtai-cbp-arrangement-dropdown-item-wrap', function () {
        var arrangement_type = $(this).attr('data-id');
        var pipeline_type = $(this).attr('data-type');
        var cluster = $(this).attr('data-cluster');
        var pipeline_id = $(this).attr('data-pipeline-id');

        // Define the desired sorting order for difficulty
        var difficulty_order = getDifficultyOrder();
        var cbpLevels = WTAI_KEYWORD_OBJ.cbpLevels;

        //console.log('arrrangement arrangement_type ', arrangement_type);

        var keywords_list = [];
        var addedKeywords = []; // Using an array to keep track of added keywords
        // Get all keywords in the pipeline
        if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length) {
            $('.wtai-cbp-flex-cell-cluster-' + cluster).each(function() {
                if ($(this).find('.wtai-cbp-keyword-edit-item-wrap').length && !$(this).hasClass('wtai-cbp-flex-cell-cluster-optimized')) {
                    var keyword = $(this).find('.wtai-cbp-keyword-edit-item-wrap .wtai-cbp-keyword-edit-text').text().trim();
                    
                    // Check if keyword is non-empty and not already added
                    if (keyword !== '' && !addedKeywords.includes(keyword)) {
                        var keywordData = getKeywordDataFromAllPipelineKeywordDetails(keyword);

                        if( keywordData !== undefined && keywordData !== null ){
                            keywordData.difficulty = parseInt(keywordData.difficulty);

                            if( isNaN(keywordData.difficulty) ){
                                keywordData.difficulty = 0;
                            }
                            keywordData.volume = parseInt(keywordData.volume);

                            if( isNaN(keywordData.volume) ){
                                keywordData.volume = 0;
                            }

                            keywordData.keyword_character_count = parseInt( keyword.length );                            

                            keywords_list.push(keywordData);
                            addedKeywords.push(keyword); // Add keyword to the array
                        }
                    }
                }
            });
        }

        //console.log('arrrangement keywords_list list ', keywords_list);

        var sorted_keywords = [];
        if (arrangement_type == 'auto-arrange-difficulty') {
            sorted_keywords = keywords_list.sort(function(a, b) {
                // Difficulty descending
                if (b.difficulty !== a.difficulty) {
                    return b.difficulty - a.difficulty;
                }
                // Volume descending
                if (b.volume !== a.volume) {
                    return b.volume - a.volume;
                }
                // Keyword character count ascending
                if (a.keyword_character_count !== b.keyword_character_count) {
                    return a.keyword_character_count - b.keyword_character_count;
                }
                // Alphabetical order
                return a.keyword.localeCompare(b.keyword);
            });
        } else if (arrangement_type == 'auto-arrange-volume') {
            sorted_keywords = keywords_list.sort(function(a, b) {
                // Volume descending
                if (b.volume !== a.volume) {
                    return b.volume - a.volume;
                }
                // Difficulty descending
                if (b.difficulty !== a.difficulty) {
                    return b.difficulty - a.difficulty;
                }
                // Keyword character count ascending
                if (a.keyword_character_count !== b.keyword_character_count) {
                    return a.keyword_character_count - b.keyword_character_count;
                }
                // Alphabetical order
                return a.keyword.localeCompare(b.keyword);
            });
        }

        // Reverse the final sorted array
        sorted_keywords.reverse();

        //console.log('arrrangement sorted_keywords ', sorted_keywords);

        // Display the new sorted keywords
        var sort_index = 0;
        $.each(difficulty_order, function (key_index, key) {
            if ($('.wtai-cbp-flex-cell-cluster-' + cluster + '.wtai-cbp-custom-keyword-cell-' + key).length) {
                var cellElem = $('.wtai-cbp-flex-cell-cluster-' + cluster + '.wtai-cbp-custom-keyword-cell-' + key);

                var fill_cell = true;
                if (cellElem.find('.wtai-cbp-keyword-edit-text').length && cellElem.hasClass('wtai-cbp-flex-cell-cluster-optimized') == true) {
                    fill_cell = false;
                }
                if (cellElem.find('.wtai-cbp-keyword-edit-item-wrap').length && cellElem.find('.wtai-cbp-keyword-edit-item-wrap').hasClass('wtai-cbp-keyword-edit-disabled') == true) {
                    fill_cell = false;
                }

                if (fill_cell) {
                    var sorted_keyword_data = sorted_keywords[sort_index];

                    if (sorted_keyword_data !== undefined) {
                        var sorted_keyword = sorted_keyword_data.keyword;
                        var volume_label = sorted_keyword_data.volume_label;
                        var level_label = sorted_keyword_data.level_label;

                        //console.log('sorted_keyword > ' + key, sorted_keyword);

                        cellElem.find('.wtai-cbp-keyword-edit-text').text(sorted_keyword);
                        cellElem.find('.wtai-cbp-keyword-text').text(sorted_keyword);

                        cellElem.find('.wtai-cbp-keyword-edit-item-keyword-wrap .wtai-cbp-keyword-subtext-volume').text(volume_label);
                        cellElem.find('.wtai-cbp-keyword-edit-item-keyword-wrap .wtai-cbp-keyword-subtext-level').text(level_label);

                        cellElem.find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-drag-mode');
                        cellElem.find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-cbp-keyword-edit-item-initial-wrap');
                        cellElem.find('.wtai-cbp-keyword-edit-wrap').attr('data-state', 'initial');
                    } else {
                        cellElem.find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-drag-mode');
                        cellElem.find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-cbp-keyword-edit-item-initial-wrap');
                        cellElem.find('.wtai-cbp-keyword-text').text('');
                        cellElem.find('.wtai-cbp-keyword-edit-text').text('');
                        cellElem.find('.wtai-cbp-keyword-edit-wrap').attr('data-state', 'initial');
                    }

                    sort_index++;
                }
            }
        });

        /*console.log('arrrangement arrangement_type ', arrangement_type);
        console.log('arrrangement pipeline_type ', pipeline_type);
        console.log('arrrangement cluster ', cluster);
        console.log('arrrangement pipeline_id ', pipeline_id);*/
        
        // Handle save state.
        handleCheckPipelineSaveState(cluster);

        // Make keyword sortable in pipeline.
        makeKeywordsSortableInPipeline();

        $(this).closest('.wtai-cbp-arrangement-dropdown-wrap').hide();
    });

    $(document).on('change', '.wtai-keyword-auto-generate-cb', function () {
        var wtai_nonce = get_wp_nonce();

        var is_checked = $(this).is(':checked') ? 1 : 0;

        var data = {
            action: 'wtai_save_automatically_generate_after_ko_user_preference',
            record_id: $('#wtai-edit-post-id').val(),
            record_type: $('#wtai-record-type').val(),
            is_checked: is_checked,
            wtai_nonce: wtai_nonce,
        };

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: data,
            beforeSend: function () {
            },
            success: function (data) {
            }
        });
    });

    $(document).on('wtai_keyword_analysis_disable_actions', function (e) {
        e.stopImmediatePropagation();

        handle_disable_action_buttons_during_keyword_analysis(true, 'loading');
    });

    $(document).on('wtai_keyword_analysis_enable_actions', function (e) {
        e.stopImmediatePropagation();

        handle_disable_action_buttons_during_keyword_analysis(false, 'done');
    });

    $(document).on('wtai_after_keyword_analysis_generate', function (e, args) {
        e.stopImmediatePropagation();

        var generate_error = args.generate_error;

        //console.log('after ko generate trigger');

        $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis', '0');

        // Render the pipeline data.
        populatePipelineDrawer( true, true, true, generate_error, true, true );

        handle_disable_action_buttons_during_keyword_analysis(false, 'done');
    });

    $(document).on('wtai_after_keyword_analysis_generate_has_error', function (e) {
        e.stopImmediatePropagation();

        //console.log('after ko generate trigger has error');

        $('.wtai-single-edit-progress-bar-wrap').hide();

        $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis', '0');

        handle_disable_action_buttons_during_keyword_analysis(false, 'done');
    });

    function handle_disable_action_buttons_during_keyword_analysis(disable = true, state = '') {
        //console.log('disbale state ' + disable);
        //console.log('disbale state ' + state);

        if (disable) {
            // Disable view pipeline CTA buttons.
            if (state == 'loading' || state == 'failed' || state == 'restart') {
                // Disable view pipeline button.
                $('.wtai-slide-right-text-wrapper .wtai-view-current-pipeline-btn').addClass('wtai-force-disabled');
            }

            // Disable other CTA buttons.
            if (state == 'loading') {
                // Disable start  keyword analysis button.
                $('.wtai-keyword-optimization-start-analysis-btn').addClass('wtai-force-disabled');

                // Disable restart keyword analysis button.
                $('.wtai-restart-keyword-analysis-btn').addClass('wtai-force-disabled');

                // Disable transfer and save button.
                $('.wtai-slide-right-text-wrapper .wtai-bulk-button-text').addClass('wtai-force-disabled');

                // Disable generate button.
                $('.wtai-slide-right-text-wrapper .wtai-page-generate-all').addClass('wtai-force-disabled');

                // Disable prev and next button.
                $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('wtai-force-disabled');
                $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('wtai-force-disabled');

                // Disable single transfer button.
                $('.wtai-slide-right-text-wrapper .wtai-single-transfer-btn').addClass('wtai-force-disabled');
            }

            // Enable other CTAs
            if (state == 'failed') {
                // Enable start  keyword analysis button.
                $('.wtai-keyword-optimization-start-analysis-btn').removeClass('wtai-force-disabled');

                // Enable restart keyword analysis button.
                $('.wtai-restart-keyword-analysis-btn').removeClass('wtai-force-disabled').removeClass('wtai-disabled');

                // Enable transfer and save button.
                $('.wtai-slide-right-text-wrapper .wtai-bulk-button-text').removeClass('wtai-force-disabled');

                // Enable generate button.
                $('.wtai-slide-right-text-wrapper .wtai-page-generate-all').removeClass('wtai-force-disabled');

                // Enable prev and next button.
                $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('wtai-force-disabled');
                $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('wtai-force-disabled');

                // Enable single transfer button.
                $('.wtai-slide-right-text-wrapper .wtai-single-transfer-btn').removeClass('wtai-force-disabled');
            }
        } else {
            // Enable view pipeline button.
            $('.wtai-slide-right-text-wrapper .wtai-view-current-pipeline-btn').removeClass('wtai-force-disabled');
            $('.wtai-slide-right-text-wrapper .wtai-view-current-pipeline-btn').removeClass('wtai-disabled');

            // Enable start  keyword analysis button.
            $('.wtai-keyword-optimization-start-analysis-btn').removeClass('wtai-force-disabled');

            // Enable restart keyword analysis button.
            $('.wtai-restart-keyword-analysis-btn').removeClass('wtai-force-disabled').removeClass('wtai-disabled');;

            // Enable transfer and save button.
            $('.wtai-slide-right-text-wrapper .wtai-bulk-button-text').removeClass('wtai-force-disabled');

            // Enable generate button.
            $('.wtai-slide-right-text-wrapper .wtai-page-generate-all').removeClass('wtai-force-disabled');

            // Enable prev and next button.
            $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('wtai-force-disabled');
            $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('wtai-force-disabled');

            // Disable single transfer button.
            $('.wtai-slide-right-text-wrapper .wtai-single-transfer-btn').removeClass('wtai-force-disabled');
        }
    }

    function getMaxKeywordAnalaysisProgress() {
        var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;
        var image_id = $('.wtai-keyword-optimization-image img').attr('data-id');

        var maxProgressCount = WTAI_KEYWORD_OBJ.keywordAnalysisMaxProgress;
        if (auto_generate_after_ko == 1) {
            if (image_id > 0) {
                maxProgressCount = WTAI_KEYWORD_OBJ.keywordAnalysisMaxProgress3;
            } else {
                maxProgressCount = WTAI_KEYWORD_OBJ.keywordAnalysisMaxProgress2;
            }
        } else {
            if (image_id > 0) {
                maxProgressCount = WTAI_KEYWORD_OBJ.keywordAnalysisMaxProgress2;
            }
        }

        return maxProgressCount;
    }

    function setTriggerActionViewStates() {
        var difficulty_order = getDifficultyOrder();

        // Get a list of all clusters.
        var clusters = [];
        $('.wtai-cbp-cluster-index-id').each(function () {
            var cluster_index_id = $(this).val();
            if (cluster_index_id != 'custom_new') {
                clusters.push(cluster_index_id);
            }
        });

        if (clusters.length > 0) {
            // Loop through each cluster and check if there is any trigger action.
            $.each(clusters, function (key, cluster) {
                var hide_next_levels = false;

                // Loop the difficulty levels.
                $.each(difficulty_order, function (key, difficulty) {
                    var clusterCell = null;
                    if ($('.wtai-cbp-flex-cell-cluster-' + cluster + '.wtai-cbp-keyword-cell-' + difficulty).length) {
                        clusterCell = $('.wtai-cbp-flex-cell-cluster-' + cluster + '.wtai-cbp-keyword-cell-' + difficulty);
                    } else if ($('.wtai-cbp-flex-cell-cluster-' + cluster + '.wtai-cbp-custom-keyword-cell-' + difficulty).length) {
                        clusterCell = $('.wtai-cbp-flex-cell-cluster-' + cluster + '.wtai-cbp-custom-keyword-cell-' + difficulty);
                    }

                    if (clusterCell && clusterCell.find('.wtai-cbp-trigger-action-select').length) {
                        var trigger_action_select = clusterCell.find('.wtai-cbp-trigger-action-select');
                        var trigger_action_value = trigger_action_select.attr('data-value');

                        if ( hide_next_levels ) {
                            clusterCell.find('.wtai-cbp-trigger-action-wrap').hide();
                        } else {
                            clusterCell.find('.wtai-cbp-trigger-action-wrap').show();
                        }

                        if (trigger_action_value == 'none' && clusterCell.find('.wtai-cbp-keyword-box-wrap').hasClass('wtai-cbp-keyword-optimized') == false  && clusterCell.find('.wtai-cbp-keyword-box-wrap').hasClass('wtai-cbp-keyword-box-empty') == false ) {
                            hide_next_levels = true;
                        }
                    }
                });
            });
        }

        // Tooltip for disabled category rewrite fields.
        load_ko_category_fields_tooltip();
    }

    $(document).on('click', '.wtai-apply-all-trigger-action-btn-options-item, .wtai-apply-all-trigger-action-btn', function () {
        var type = $(this).attr('data-type');
        var level = $(this).attr('data-level');
        var cluster = $(this).attr('data-cluster');
        var pipeline_id = $(this).attr('data-pipeline-id');

        var trigger_action_wrap = $(this).closest('.wtai-cbp-trigger-action-select-options');

        var keyword_index = trigger_action_wrap.attr('data-index');

        var trigger_action = trigger_action_wrap.find('.wtai-trigger-action-option-cb:checked').val();
        var automatic_action = trigger_action_wrap.find('.wtai-automatic-text-optimization-option-cb:checked').val();
        var ranking_position = trigger_action_wrap.find('.wtai-trigger-action-rank-position-input').val();
        var days = trigger_action_wrap.find('.wtai-trigger-action-days-input').val();

        var rewrite_fields = [];
        trigger_action_wrap.find('.wtai-rewrite-text-field-option-cb:checked').each(function () {
            rewrite_fields.push($(this).val());
        });

        var has_error = false;
        if ( rewrite_fields.length == 0 && ( trigger_action != 'none' && automatic_action != 'for_checking' ) ) {
            trigger_action_wrap.find('.wtai-rewrite-text-field-option-cb').addClass('wtai-required');
            has_error = true;
        } else {
            trigger_action_wrap.find('.wtai-rewrite-text-field-option-cb').removeClass('wtai-required');
        }

        //console.log('rewrite_fields', rewrite_fields);
        //console.log('has_error', has_error);

        if (has_error == true) {
            return;
        }

        // Handle disable states of rewrite fields if automatic text optimization is "for_checking".
        var passed_rewrite_fields = rewrite_fields;
        if ( trigger_action == 'none' || automatic_action == 'for_checking') {
            passed_rewrite_fields = []; // Reset rewrite fields if trigger action is "none" or automatic text optimization is "for_checking".
        } 

        //console.log('type > ' + type + ' > level > ' + level + ' > cluster > ' + cluster + ' > pipeline_id > ' + pipeline_id + ' > trigger_action > ' + trigger_action);

        var cellCluster = $('.wtai-cbp-flex-cell-cluster-' + cluster);
        if (cellCluster.length > 0) {
            var parent_header_wrap = $('.wtai-cbp-header-cell.wtai-cbp-flex-cell-cluster-' + cluster);

            var wtai_nonce = get_wp_nonce();

            var data = {
                action: 'wtai_apply_keyword_trigger_actions',
                record_id: $('#wtai-edit-post-id').val(),
                record_type: $('#wtai-record-type').val(),
                wtai_nonce: wtai_nonce,
                pipeline_id: pipeline_id,
                level: level,
                type: type,
                cluster: cluster,
                trigger_action: trigger_action,
                automatic_action: automatic_action,
                ranking_position: ranking_position,
                days: days,
                rewrite_fields: passed_rewrite_fields.join(','),
            };

            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_KEYWORD_OBJ.ajax_url,
                data: data,
                beforeSend: function () {
                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').addClass('wtai-loading-content');
                },
                success: function (data) {
                    var results = data.results;
                    var trigger_action_label = results.trigger_action_label;

                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-cluster-based-pipelines-wrap').html(data.results.cluster_html);

                    // Set trigger actioon view states.
                    setTriggerActionViewStates();

                    // Set keyword draggable pool.
                    setKeywordDraggablePool();

                    // Display tooltip for edit pencil.
                    load_ko_edit_pencil_tooltip();

                    // Display trigger actions tooltip.
                    load_keyword_optimization_tooltip();
                    toggle_keyword_optimization_tooltip();

                    // Display tooltip for lock and unlock button.
                    load_ko_lock_unlock_button_tooltip();

                    // Remove edit mode disabled for other cluster.
                    $('.wtai-cbp-flex-cell-cluster').removeClass('wtai-cluster-non-editable');
                    $('.wtai-cbp-flex-cell-cluster .wtai-cbp-edit-overlay').hide();

                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').removeClass('wtai-loading-content');

                    if (parseInt(data.results.ko_details.available_clusters_to_restore) > 0) {
                        $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-initial-label').hide();
                        $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-restore-label').show();
                    } else {
                        $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-initial-label').show();
                        $('.wtai-keyword-pipeline-cbp-custom-list-wrap .wtai-cbp-custom-cluster-info-wrap.wtai-cbp-custom-cluster-info-active').find('.wtai-cbp-custom-cluster-item-restore-label').hide();
                    }
                }
            });
        }

        closeTriggerActionDropdowns();
    });

    $(document).on('click', '.wtai-rewrite-text-field-option-cb-all', function () {
        var parent_wrap = $(this).closest('.wtai-keyword-optimization-main-sub-content');
        var all_checkboxes = parent_wrap.find('.wtai-rewrite-text-field-option-cb:not(:disabled)');
        var is_checked = $(this).is(':checked');
        all_checkboxes.prop('checked', is_checked);

        // Add .wtai-required class to checkboxes if none of them are checked.
        if (all_checkboxes.filter(':not(:disabled):checked').length == 0) {
            all_checkboxes.addClass('wtai-required');
        } else {
            all_checkboxes.removeClass('wtai-required');
        }
    });

    $(document).on('click', '.wtai-rewrite-text-field-option-cb', function () {
        // Check select all checkbox if all checkboxes are checked.
        var all_checkboxes = $(this).closest('.wtai-keyword-optimization-main-sub-content').find('.wtai-rewrite-text-field-option-cb:not(:disabled)');
        if (all_checkboxes.length === all_checkboxes.filter(':not(:disabled):checked').length) {
            $('.wtai-rewrite-text-field-option-cb-all:not(:disabled)').prop('checked', true);
        } else {
            $('.wtai-rewrite-text-field-option-cb-all:not(:disabled)').prop('checked', false);
        }

        // Remove .wtai-required class from checkboxes if any of them are checked.
        if (all_checkboxes.filter(':not(:disabled):checked').length > 0) {
            all_checkboxes.removeClass('wtai-required');
        } else {
            all_checkboxes.addClass('wtai-required');
        }
    });

    $(document).on('click', '.wtai-loading-preprocess-image-container .wtai-action-bulk-image-process-ko-cancel', function () {
        $('#wtai-confirmation-proceed-image-loader').hide();
        $('.wtai-keyword-optimization-start-analysis-btn').attr('data-skip-image-analysis', '0');
        $('.wtai-keyword-optimization-start-analysis-btn').attr('data-force-ko-analysis', '0');

        // Hide the loader.
        updateSingleEditKeywordOptimizationProgressBar(false, 'initial', 0, 0, '', false);

        // Hide the notice.
        $('.wtai-keyword-optimization-status-wrap.wtai-notice-status-failed').hide();

        // Reenable the action buttons.
        handle_disable_action_buttons_during_keyword_analysis(false, '');

        $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').show();
        $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').hide();

        $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step2-active');
        $('.wtai-keyword-analysis-options-wrap').addClass('wtai-ko-step1-active');

        $('.wtai-keyword-optimization-keyword-items-list-wrap').html('');

        $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');

        $(document).trigger('wtaiResetKOGenerateFailedFields');
    });

    $(document).on('click', '.wtai-loading-preprocess-image-container .wtai-action-bulk-image-process-ko', function () {
        $('#wtai-confirmation-proceed-image-loader').hide();

        $('.wtai-keyword-optimization-start-analysis-btn').attr('data-skip-image-analysis', '1');

        $('.wtai-keyword-optimization-start-analysis-btn').trigger('click');
    });

    // Event to update keyword analysis view count
    $(document).on('wtai_keyword_optimization_grid_processing', function (e, args) {
        e.stopImmediatePropagation();

        var data = args.data;

        var recordId = data.record_id;
        var is_processing = data.is_processing;

        handleKeywordOptimizationGridProcessing(recordId, is_processing, '');
    });

    function handleKeywordOptimizationGridProcessing(recordId, is_processing = true, status) {
        var $tr = $('#wtai-table-list-' + recordId);

        if ($tr.length > 0) {
            $tr.removeClass('wtai-ko-processing');
            $tr.removeClass('wtai-ko-grid-status-failed');

            $tr.find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-in-progress');
            $tr.find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-failed');
            
            if (is_processing) {
                $tr.addClass('wtai-ko-processing');
                //$tr.addClass('wtai-processing');
                $tr.find('.wtai-cwe-selected').prop('disabled', true);

                $tr.find('.wtai-ko-grid-status-text').text(WTAI_KEYWORD_OBJ.gridKOOngoingLabel);
                $tr.find('.wtai-ko-grid-status-text').addClass('wtai-ko-grid-status-in-progress');
            } else {
                if( status == 'Failed' ){
                    if( $('#wtai-loader-estimated-time').is(':visible') == false ){
                        $tr.find('.wtai-cwe-selected').prop('disabled', false);
                    }      

                    $tr.find('.wtai-ko-grid-status-text').text(WTAI_KEYWORD_OBJ.gridKOFailedLabel);
                    $tr.find('.wtai-ko-grid-status-text').addClass('wtai-ko-grid-status-failed');
                } else {
                    //console.log('is bulk visible ' + $('#wtai-loader-estimated-time').is(':visible'));

                    if( $('#wtai-loader-estimated-time').is(':visible') == false || $tr.hasClass('wtai-processing') == false ){
                        $tr.find('.wtai-cwe-selected').prop('disabled', false);
                    }

                    $tr.find('.wtai-ko-grid-status-text').text('');
                }
            }
        }
    }

    function load_ko_category_fields_tooltip() {
        if ($('.wtai-rewrite-text-field-options-wrap .wtai-keyword-option-item-wrap.wtai-disabled-seo-field label').length > 0) {
            $('.wtai-rewrite-text-field-options-wrap .wtai-keyword-option-item-wrap.wtai-disabled-seo-field label').each(function () {
                var parent = $(this).closest('.wtai-disabled-seo-field');
                parent.find('.wtai-rewrite-text-field-option-cb').prop('disabled', true);

                $(this).tooltipster({
                    'theme': 'tooltipform-default',
                    //'position': 'bottom',
                    'arrow': true,
                    debug: false,
                    contentAsHTML: true,
                    trigger: 'custom',
                    triggerOpen: {
                        mouseenter: true,
                        click: true,
                        touchstart: true,
                        tap: true
                    },
                    triggerClose: {
                        mouseleave: true,
                        tap: true,
                        touchleave: true,
                        scroll: true
                    },
                    functionReady: function () {
                        var offset = $(this).offset();
                        $(".tooltipster-base").offset(offset);
                    },
                });

                $(this).hover(function () {
                    $(this).attr('tooltip-data', $(this).attr('title'));
                    $(this).removeAttr('title');
                }, function () {
                    $(this).attr('title', $(this).attr('tooltip-data'));
                    $(this).removeAttr('tooltip-data');
                });

                $(this).tooltipster('enable');
            });
        }
    }

    function load_ko_edit_pencil_tooltip() {
        if ($('.wtai-cbp-edit-btn-tooltip').length > 0) {
            $('.wtai-cbp-edit-btn-tooltip').each(function () {
                $(this).tooltipster({
                    'theme': 'tooltipform-default',
                    //'position': 'bottom',
                    'arrow': true,
                    debug: false,
                    contentAsHTML: true,
                    trigger: 'custom',
                    triggerOpen: {
                        mouseenter: true,
                        click: true,
                        touchstart: true,
                        tap: true
                    },
                    triggerClose: {
                        mouseleave: true,
                        tap: true,
                        touchleave: true,
                        scroll: true
                    },
                    functionReady: function () {
                        var offset = $(this).offset();
                        $(".tooltipster-base").offset(offset);
                    },
                });

                $(this).hover(function () {
                    $(this).attr('tooltip-data', $(this).attr('title'));
                    $(this).removeAttr('title');
                }, function () {
                    $(this).attr('title', $(this).attr('tooltip-data'));
                    $(this).removeAttr('tooltip-data');
                });

                //disable this by default
                $(this).tooltipster('enable');
            });
        }
    }

    function showKeywordDrawer(setAjax = false) {
        $('.wtai-keyword-pipeline-main-wrap').addClass('wtai-keyword-pipeline-main-wrap-open');
        $('.wtai-footer-wrap').hide();

        // Set display drawer status to show.
        if (setAjax) {
            setKeywordDisplayStatus();
        }
    }

    function hideKeywordDrawer() {
        $('.wtai-keyword-pipeline-main-wrap').removeClass('wtai-keyword-pipeline-main-wrap-open');
        $('.wtai-footer-wrap').show();
    }

    $(document).on('click', '.wtai-cbp-keyword-pool-drag-area-content', function (event) {
        event.stopImmediatePropagation();

        //return if clicked target is the add new button
        if ($(event.target).hasClass('wtai-cbp-keyword-add-new-btn')) {
            return;
        }

        $(this).find('.wtai-cbp-keyword-add-new-btn').trigger('click');
    });

    $(document).on('click', '.wtai-cbp-keyword-add-new-btn', function () {
        var parent = $(this).closest('.wtai-cbp-keyword-edit-wrap');

        if (parent.find('.wtai-cbp-keyword-edit-item-wrap').hasClass('wtai-edit-mode')) {
            return;
        }        

        // Lets try to save existing boxes first.
        triggerKeywordManualAddSaving();

        parent.find('.wtai-error-input-notice-msg').html('').hide();
        parent.find('.wtai-error-input-notice-msg').removeClass('wtai-keyword-exists-pipeline-notice');

        if( $('.wtai-cbp-keyword-edit-input-txt.wtai-keyword-is-saving').length <= 0 ){
            resetKeywordEditMode();
        }

        var parent = $(this).closest('.wtai-cbp-keyword-edit-wrap');

        parent.find('.wtai-cbp-keyword-edit-item-wrap').addClass('wtai-edit-mode');
        parent.find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-drag-mode');
        parent.find('.wtai-cbp-keyword-edit-item-wrap').removeClass('wtai-cbp-keyword-edit-item-initial-wrap');

        var currentText = parent.find('.wtai-cbp-keyword-edit-text').text().trim();

        parent.find('.wtai-cbp-keyword-edit-input-txt').val(currentText).focus();

        $('.wtai-cbp-filter-btn').addClass('wtai-disabled');
    });

    $(document).on('click', '.wtai-create-new-custom-pipeline-cta', function () {
        // Remove disable of arrangement filter.
        $('.wtai-cbp-filter-btn').addClass('wtai-disabled'); // Disable filter button.

        enableNewClusterEditMode();
    });

    // Use event delegation to handle hover on dynamically added elements
    $(document).on('mouseenter', '.wtai-cbp-keyword-edit-item-wrap', function () {
        // Mouse enters the element
        $(this).addClass('wtai-force-disable-jiggle');
    });

    $(document).on('mouseleave', '.wtai-cbp-keyword-edit-item-wrap', function () {
        // Mouse leaves the element
        $(this).removeClass('wtai-force-disable-jiggle');
    });

    $(document).on('click', '.wtai-cbp-trigger-action-select-options .wtai-trigger-action-option-cb, .wtai-cbp-trigger-action-select-options .wtai-automatic-text-optimization-option-cb', function () {
        var xval = $(this).val();

        var automatic_text_value = $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-automatic-text-optimization-options-wrap input:checked').val();

        $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-automatic-text-optimization-options-wrap').removeClass('wtai-disabled-trigger-action');
        $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-rewrite-text-field-options-wrap').removeClass('wtai-disabled-trigger-action');

        $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-automatic-text-optimization-options-wrap input').prop('disabled', false);
        $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-rewrite-text-field-options-wrap input').prop('disabled', false);

        if (xval == 'none') {
            $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-automatic-text-optimization-options-wrap').addClass('wtai-disabled-trigger-action');
            $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-rewrite-text-field-options-wrap').addClass('wtai-disabled-trigger-action');

            $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-automatic-text-optimization-options-wrap input').prop('disabled', true);
            $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-rewrite-text-field-options-wrap input').prop('disabled', true);
            $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-rewrite-text-field-options-wrap input').removeClass('wtai-required');
        } else if (automatic_text_value == 'for_checking') {
            $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-rewrite-text-field-options-wrap').addClass('wtai-disabled-trigger-action');
            $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-rewrite-text-field-options-wrap input').prop('disabled', true);
            $(this).closest('.wtai-cbp-trigger-action-select-options').find('.wtai-rewrite-text-field-options-wrap input').removeClass('wtai-required');
        }

        load_keyword_optimization_tooltip();
        toggle_keyword_optimization_tooltip();
    });

    function load_keyword_optimization_tooltip() {
        $('.wtai-cbp-trigger-action-select-options .wtai-automatic-text-optimization-options-wrap, .wtai-cbp-trigger-action-select-options .wtai-rewrite-text-field-options-wrap').each(function () {
            $(this).tooltipster({
                'theme': 'tooltipform-default',
                //'position': 'bottom',
                'arrow': true,
                debug: false,
                contentAsHTML: true,
                trigger: 'custom',
                triggerOpen: {
                    mouseenter: true,
                    click: true,
                    touchstart: true,
                    tap: true
                },
                triggerClose: {
                    mouseleave: true,
                    tap: true,
                    touchleave: true,
                    scroll: true
                },
                functionReady: function () {
                    var offset = $(this).offset();
                    $(".tooltipster-base").offset(offset);
                },
            });

            $(this).hover(function () {
                $(this).attr('tooltip-data', $(this).attr('title'));
                $(this).removeAttr('title');
            }, function () {
                $(this).attr('title', $(this).attr('tooltip-data'));
                $(this).removeAttr('tooltip-data');
            });

            //disable this by default
            $(this).tooltipster('disable');
        });
    }

    function toggle_keyword_optimization_tooltip() {
        $('.wtai-cbp-trigger-action-select-options .wtai-automatic-text-optimization-options-wrap, .wtai-cbp-trigger-action-select-options .wtai-rewrite-text-field-options-wrap').each(function () {
            if ($(this).hasClass('wtai-disabled-trigger-action')) {
                $(this).tooltipster('enable');
            } else {
                $(this).tooltipster('disable');
            }
        });
    }

    function showKeywordPipelineErrorMessage(message) {
        $('.wtai-keyword-pipeline-error-message-wrap').show();
        $('.wtai-keyword-pipeline-error-message-wrap .wtai-keyword-pipeline-error-message').html(message);
    }

    function hideKeywordPipelineErrorMessage() {
        $('.wtai-keyword-pipeline-error-message-wrap').hide();
        $('.wtai-keyword-pipeline-error-message-wrap .wtai-keyword-pipeline-error-message').html('');
    }

    $(document).on('click', '.wtai-btn-close-error-msge', function () {
        hideKeywordPipelineErrorMessage();
    });

    $(document).on('wtaiProcessKeywordRefreshNow', function (e, messageEntry) {
        e.stopImmediatePropagation();

        var currentproductId = $('#wtai-edit-post-id').val();
        var status = messageEntry.encodedMsg.status;
        var recordId = messageEntry.encodedMsg.recordId;
        var status_display = messageEntry.encodedMsg.statusDisplay;
        var button = $('.wtai-keyword-pipeline-info-refresh-cta');

        //console.log('refresh now > ' + currentproductId + ' > ' + recordId + ' > ' + status);

        if ($('#wtai-edit-post-id').length) {
            if (currentproductId == recordId) {
                //console.log('refresh now ' + status);

                if (status == 'Failed') {
                    showKeywordPipelineErrorMessage(status_display);

                    var label1 = button.attr('data-label1');

                    button.removeClass('wtai-disabled');
                    button.find('.wtai-refresh-text').text(label1);
                    button.find('.wtai-refresh-ico').removeClass('wtai-refreshing-now');

                    $('.wtai-keyword-pipeline-snapshot-datepicker-wrap').removeClass('wtai-loading-data');
                    $('.wtai-keyword-pipeline-snapshot-datepicker-wrap input').prop('disabled', false);

                    $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').addClass('wtai-loading-content');
                } else if (status == 'Running') {
                    if( $('.wtai-keyword-pipeline-main-wrap').hasClass('wtai-keyword-pipeline-main-wrap-open') ){                    
                        $('.wtai-keyword-pipeline-main-wrap .wtai-keyword-pipeline-general-loader-wrap').addClass('wtai-loading-content');

                        // Handle disable states if pipeline drawer is enabled.
                        var label2 = $('.wtai-keyword-pipeline-info-refresh-cta').attr('data-label2');

                        $('.wtai-keyword-pipeline-info-refresh-cta').addClass('wtai-disabled');
                        $('.wtai-keyword-pipeline-info-refresh-cta').find('.wtai-refresh-text').text(label2);
                        $('.wtai-keyword-pipeline-info-refresh-cta').find('.wtai-refresh-ico').addClass('wtai-refreshing-now');

                        $('.wtai-keyword-pipeline-snapshot-datepicker-wrap').addClass('wtai-loading-data');
                        $('.wtai-keyword-pipeline-snapshot-datepicker-wrap input').prop('disabled', true);
                    }
                }
                else if (status == 'Completed') {
                    populatePipelineDrawer(false,true,false,[],true, false);
                }
            }
        }
    });

    $(document).on('change', '.wtai-slide-right-text-wrapper .wtai-checkboxes, .wtai-slide-right-text-wrapper .wtai-checkboxes-alt', function () {
        toggleKeywordAutoGenerateCheckbox();
    });

    $(document).on('change', '.wtai-slide-right-text-wrapper .wtai-checkboxes-all, .wtai-slide-right-text-wrapper .wtai-checkboxes-alt-text-all', function () {
        toggleKeywordAutoGenerateCheckbox();
    });

    function toggleKeywordAutoGenerateCheckbox() {
        var cbCheckedCount = $('.wtai-slide-right-text-wrapper .wtai-checkboxes:checked, .wtai-slide-right-text-wrapper .wtai-checkboxes-alt:checked').length;

        if (cbCheckedCount <= 0) {
            $('.wtai-keyword-auto-generate-cb').prop('disabled', true);
            $('.wtai-keyword-auto-generate-cb').closest('label').addClass('wtai-disabled');
        } else {
            $('.wtai-keyword-auto-generate-cb').prop('disabled', false);
            $('.wtai-keyword-auto-generate-cb').closest('label').removeClass('wtai-disabled');
        }
    }

    function load_ko_optimized_ko_box_tooltip( enable = true ) {
        if ($('.wtai-cbp-keyword-box-wrap.wtai-cbp-keyword-optimized .wtai-cbp-keyword-info-wrap').length > 0) {
            $('.wtai-cbp-keyword-box-wrap.wtai-cbp-keyword-optimized .wtai-cbp-keyword-info-wrap').each(function () {
                $(this).tooltipster({
                    'theme': 'tooltipform-default',
                    //'position': 'bottom',
                    'arrow': true,
                    debug: false,
                    contentAsHTML: true,
                    trigger: 'custom',
                    triggerOpen: {
                        mouseenter: true,
                        click: true,
                        touchstart: true,
                        tap: true
                    },
                    triggerClose: {
                        mouseleave: true,
                        tap: true,
                        touchleave: true,
                        scroll: true
                    },
                    functionReady: function () {
                        var offset = $(this).offset();
                        $(".tooltipster-base").offset(offset);
                    },
                });

                $(this).tooltipster('content', '<div class="wtai-ko-tooltip-content-wrap">' + WTAI_KEYWORD_OBJ.optimizedKeywordEditModeTooltip + '</div>');

                $(this).hover(function () {
                    $(this).attr('tooltip-data', $(this).attr('title'));
                    $(this).removeAttr('title');
                }, function () {
                    $(this).attr('title', $(this).attr('tooltip-data'));
                    $(this).removeAttr('tooltip-data');
                });

                //disable this by default
                if( enable ){
                    $(this).tooltipster('enable');
                } else {
                    $(this).tooltipster('disable');
                }
            });
        }
    }

    function load_ko_lock_unlock_button_tooltip() {
        if ($('.wtai-cbp-lock-btn').length > 0) {
            $('.wtai-cbp-lock-btn').each(function () {
                $(this).tooltipster({
                    'theme': 'tooltipform-default',
                    //'position': 'bottom',
                    'arrow': true,
                    debug: false,
                    contentAsHTML: true,
                    trigger: 'custom',
                    triggerOpen: {
                        mouseenter: true,
                        click: true,
                        touchstart: true,
                        tap: true
                    },
                    triggerClose: {
                        mouseleave: true,
                        tap: true,
                        touchleave: true,
                        scroll: true
                    },
                    functionReady: function () {
                        var offset = $(this).offset();
                        $(".tooltipster-base").offset(offset);
                    },
                });

                var tooltipsterContent = '';
                if ($(this).hasClass('wtai-cbp-lock-btn-locked')) {
                    tooltipsterContent = WTAI_KEYWORD_OBJ.lockPipelineTooltip;
                } else if ($(this).hasClass('wtai-cbp-lock-btn-unlocked')) {
                    tooltipsterContent = WTAI_KEYWORD_OBJ.unlockPipelineTooltip;
                }

                $(this).tooltipster('content', '<div class="wtai-ko-tooltip-content-wrap">' + tooltipsterContent + '</div>');

                $(this).hover(function () {
                    $(this).attr('tooltip-data', $(this).attr('title'));
                    $(this).removeAttr('title');
                }, function () {
                    $(this).attr('title', $(this).attr('tooltip-data'));
                    $(this).removeAttr('tooltip-data');
                });

                //disable this by default
                $(this).tooltipster('enable');
            });
        }
    }

    function setKeywordDisplayStatus() {
        var wtai_nonce = get_wp_nonce();

        var data = {
            action: 'wtai_set_keyword_drawer_display_status',
            record_id: $('#wtai-edit-post-id').val(),
            record_type: $('#wtai-record-type').val(),
            display_status: 1,
            wtai_nonce: wtai_nonce
        };

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_KEYWORD_OBJ.ajax_url,
            data: data,
            beforeSend: function () {
            },
            success: function (data) {

            }
        });
    }

    function getPipelineNextLevel(current_level) {
        var next_level = current_level;
        if (current_level == 'low') {
            next_level = 'low_mid';
        } else if (current_level == 'low_mid') {
            next_level = 'mid';
        } else if (current_level == 'mid') {
            next_level = 'mid_high';
        } else if (current_level == 'mid_high') {
            next_level = 'high';
        }

        return next_level;
    }

    function getPipelinePreviousLevelCluster(current_level) {
        var previous_level = current_level;
        if (current_level == 'high') {
            previous_level = 'mid_high';
        } else if (current_level == 'mid_high') {
            previous_level = 'mid';
        } else if (current_level == 'mid') {
            previous_level = 'low_mid';
        } else if (current_level == 'low_mid') {
            previous_level = 'low';
        }

        return previous_level;
    }

    jQuery(document).on('click', '.wtai-progress-ko-sub-text-btn', function (e) {
        e.preventDefault();

        var showText = $(this).attr('data-show-text');
        var hideText = $(this).attr('data-hide-text');

        if ($(this).hasClass('wtai-progress-ko-sub-text-btn-hidden')) {
            $(this).removeClass('wtai-progress-ko-sub-text-btn-hidden');
            $(this).addClass('wtai-progress-ko-sub-text-btn-shown');

            $(this).text(showText);
            $('.wtai-progress-ko-sub-text-content-wrap').hide();
        } else {
            $(this).removeClass('wtai-progress-ko-sub-text-btn-shown');
            $(this).addClass('wtai-progress-ko-sub-text-btn-hidden');

            $(this).text(hideText);
            $('.wtai-progress-ko-sub-text-content-wrap').show();
        }
    });

    function isThereADraggablePipeLineAvailable() {
        var hasAvailableDraggablePipeLine = false;

        var maxClusterAvailable = $('.wtai-max-cluster-count').val();
        var currentClusterCount = 0;

        $('.wtai-cbp-cluster-index-id').each(function () {
            var cluster_index_id = $(this).val();

            if (cluster_index_id != '' && cluster_index_id != 'custom_new') {
                currentClusterCount++;
            }
        });

        if (currentClusterCount < maxClusterAvailable) {
            hasAvailableDraggablePipeLine = true;
        } else {
            if ($('.wtai-cbp-flex-cell-cluster.wtai-cluster-editing').length > 0 && $('.wtai-cbp-keyword-edit-item-wrap.wtai-drag-mode').length > 0) {
                hasAvailableDraggablePipeLine = true;
            } else {
                hasAvailableDraggablePipeLine = false;
            }
        }

        //console.log('hasAvailableDraggablePipeLine ', hasAvailableDraggablePipeLine);

        return hasAvailableDraggablePipeLine;
    }

    $(document).on('click', '.wtai-keyword-pool-full-tooltip-wrap', function(event) {
        $('.wtai-keyword-pool-full-tooltip-wrap').hide();
    });

    function maybeDisplayDisableDraggingTooltip(elem, ui) {
        var hasAvailableDraggablePipeLine = isThereADraggablePipeLineAvailable();

        if (hasAvailableDraggablePipeLine) {
            return;
        }

        $('.wtai-keyword-pool-full-tooltip-wrap').show();
        elem.css('cursor', 'not-allowed');
    }

    function maybeAddNoDropClassToPoolItem( elem, ui, event ){
        if( event == 'start' ){
            elem.css('cursor', 'not-allowed');

            $('.wtai-keyword-pipeline-content-main-wrap').addClass('wtai-no-drop');
        } else if( event == 'drag' ){
            // Select the specified droppable areas
            $('.wtai-keyword-pipeline-cluster-based-pipelines-wrap .wtai-cbp-flex-cell-cluster.wtai-cbp-custom-draggable-cell, .wtai-cbp-flex-cell-cluster.wtai-cluster-editing:not(.wtai-cbp-flex-cell-cluster-optimized) .wtai-cbp-keyword-edit-item-wrap.wtai-cbp-keyword-edit-item-initial-wrap').each(function() {
                var dropTarget = $(this);
                var offset = dropTarget.offset();
                var width = dropTarget.outerWidth();
                var height = dropTarget.outerHeight() + 20;

                if( dropTarget.closest('.wtai-cbp-flex-cell-cluster-optimized').length > 0 ){
                    elem.css('cursor', 'not-allowed');
                    return false;
                }

                // Check if the dragged element is over a droppable area
                if (
                    ui.offset.left >= offset.left &&
                    ui.offset.left <= offset.left + width &&
                    ui.offset.top >= offset.top &&
                    ui.offset.top <= offset.top + height
                ) {
                    // If over a droppable area, change the cursor to 'default'
                    elem.css('cursor', 'default');
                    return false; // Exit the each loop
                } else {
                    // If not over a droppable, set the cursor to 'not-allowed'
                    elem.css('cursor', 'not-allowed');
                }
            });
        } else if( event == 'stop' ){
            $('.wtai-keyword-pipeline-content-main-wrap').removeClass('wtai-no-drop');
            elem.css('cursor', 'default');
        }  else if( event == 'over' ){
            elem.css('cursor', 'default');
        }
    }

    $(document).on('wtai-cluster-changed', function (e, data) {
        //console.log('wtai-cluster-changed', data);

        setTimeout(() => {
            let editableItemCount = 0;
            $(`.wtai-cbp-flex-cell-cluster-${data.cluster}:not(.wtai-cbp-flex-cell-cluster-optimized)`)
                .find(`.wtai-cbp-keyword-edit-item-keyword-wrap`).each(function () {

                    if ($(this).css('visibility') !== 'hidden') {
                        editableItemCount++;
                    }

                });

            if (editableItemCount > 1) {
                $('.wtai-cbp-filter-btn').removeClass('wtai-disabled');
            } else {
                $('.wtai-cbp-filter-btn').addClass('wtai-disabled');
            }

        }, 200);
    });

    $(document).on('click', '.wtai-restart-cancel-keyword-analysis-btn', function (e) {
        e.preventDefault();

        // Hide the loader.
        updateSingleEditKeywordOptimizationProgressBar(false, 'initial', 0, 0, '', false);
    });

    function getLevelSortingDifficulty( level ){
        var difficulty = 0;
        if( level == 'low_mid' ){
            difficulty = 1;
        } else if( level == 'mid' ){
            difficulty = 2;
        } else if( level == 'mid_high' ){
            difficulty = 3;
        } else if( level == 'high' ){
            difficulty = 4;
        }

        return difficulty;
    }

    function addKeywordDataInAllPipelineKeywordDetails( keyword_data ){
        allPipelineKeywordDetails[ keyword_data.keyword_id ] = keyword_data;
    }

    function getKeywordDataFromAllPipelineKeywordDetails( keyword ){ 
        var keyword_id = slugifyString( keyword );
        var keywordData = allPipelineKeywordDetails[ keyword_id ];

        if( keywordData === undefined || keywordData === null || keywordData === '' ){
            // Loop through allPipelineKeywordDetails and find the keyword.
            for( var keyword_id2 in allPipelineKeywordDetails ){
                if( allPipelineKeywordDetails[ keyword_id2 ].keyword === keyword ){
                    keywordData = allPipelineKeywordDetails[ keyword_id2 ];
                    break;
                }
            }
        }

        return keywordData;
    }

    function handleStateOfSortingForCustomPipeline( cluster ){
        if( $('.wtai-cbp-flex-cell-cluster-' + cluster).length <= 0 ){
            return;
        }

        var keywords_list = [];
        var addedKeywords = [];
        // Get all keywords in the pipeline
        if ($('.wtai-cbp-flex-cell-cluster-' + cluster).length) {
            $('.wtai-cbp-flex-cell-cluster-' + cluster).each(function() {
                if ($(this).find('.wtai-cbp-keyword-edit-item-wrap').length && !$(this).hasClass('wtai-cbp-flex-cell-cluster-optimized')) {
                    var keyword = $(this).find('.wtai-cbp-keyword-edit-item-wrap .wtai-cbp-keyword-edit-text').text().trim();
                    
                    // Check if keyword is non-empty and not already added
                    if (keyword !== '' && !addedKeywords.includes(keyword)) {
                        var keywordData = getKeywordDataFromAllPipelineKeywordDetails(keyword);

                        //console.log('handle filter btn keyword > ', keyword);

                        if( keywordData !== undefined && keywordData !== null ){
                            keywordData.difficulty = parseInt(keywordData.difficulty);
                            keywordData.volume = parseInt(keywordData.volume);
                            
                            keywords_list.push(keywordData);
                            addedKeywords.push(keyword); // Add keyword to the array
                        }
                    }
                }
            });
        }

        //console.log('handle filter btn state for cluster > ' + cluster + ' > keywords_list > ', keywords_list);

        if( keywords_list.length <= 1 ){
            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-filter-btn').addClass('wtai-disabled-btn');
        } else {
            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-filter-btn').removeClass('wtai-disabled-btn');
            $('.wtai-cbp-flex-cell-cluster-' + cluster).find('.wtai-cbp-filter-btn').removeClass('wtai-disabled');
        }
    }

    $(document).on('mouseup', function (e) {
        closeSearchIntentTooltip(e);
    });

    $(document).on('click', function (e) {
        closeSearchIntentTooltip(e);
    });

    $(document).on('mouseleave', '.single-keyword-search-intent-option-item', function(e) {
        closeSearchIntentTooltip(e);
    });

    function closeSearchIntentTooltip( e ){
        var searchintentitem = $('.single-keyword-search-intent-option-item');
        if (!searchintentitem.is(e.target) && searchintentitem.has(e.target).length === 0) {
            try {
                $('.single-keyword-search-intent-option-item').tooltipster('close');
                $('.single-keyword-search-intent-option-item').tooltipster('hide');
                $('.single-keyword-search-intent-option-item').tooltipster('disable');
            }
            catch (err) {
            }
        }
    }

    $(document).on('wtaiUpdateKOGridData', function (e, data) {
        var recordId = data.record_id;
        var status = data.status;

        // Check if row exist in the grid.
        if( $('.wtai-list-table #wtai-table-list-' + recordId).length <= 0 ){
            return;
        }

        handleKeywordOptimizationGridProcessing(recordId, false, status);
        
        // Update grid in case signarl disconnected.
        if( status == 'Completed' &&  $('#the-list #wtai-table-list-'+recordId).find('.wtai-traffic-potential-wrap.wtai-has-data').length <= 0 ){
            updateGridKeywordOptimizationData(recordId);
        }
    });
});


/* jshint -W065 */
/* jshint -W117 */
/* jshint -W119 */
/* jshint -W069 */
/* jshint -W024 */
/* jshint -W062 */
/* jshint -W116 */
/* jshint -W004 */
/* jshint -W083 */

jQuery(document).ready(function( $ ){
    var wtaiSetTimeoutArray = [];
    var proceedMismatchFilterAndRecordSelections = false;
    var bulkGenerateTextFieldSaveAJAX = null;
    var bulkTransferTextFieldSaveAJAX = null;
    var bulkTransferInitiatedAJAX = null;
    var reloadDataAJAX = null;
    var bulkGenerateAJAX = null;
    var bulkCloseInitiated = false;
    var bulkGenerateOngoing = false;
    var bulkGenerateOngoingIDs = null;
    var bulkGenerateInitiatedAJAX = null;
    var bulkTransferCancelled = false;
    var transferGridAJAX = null;
    var reloadDataAJAX = null;
    var saveBulkUserPerferenceAJAX = null;

    function get_wp_nonce(){
        var nonce = $('.wtai-list-table').attr('data-nonce');
        return nonce;
    }

    function buildUniqueBulkInternalID(){
        // Use current timestamp and a random number.
        return Date.now() + Math.random().toString(36).substring(2, 15);
    }

    // Load bulk modals.
    load_async_modals();

    function has_async_response_value(value) {
        if (value === null || typeof value === 'undefined') {
            return false;
        }

        if (typeof value === 'string' || Array.isArray(value)) {
            return value.length > 0;
        }

        if (typeof value === 'object') {
            return Object.keys(value).length > 0;
        }

        return true;
    }

    function load_async_modals() {
        $('.wtai-bulk-action-option-wrap').addClass('wtai-modal-loading');
        $('.wtai-bulk-action-option-wrap .button.action').prop('disabled', true);

        $('.wtai-cwe-action-button.wtai-cwe-action-button-edit').addClass('disabled_on_edit_button');
        $('.wtai-cwe-action-button.wtai-cwe-action-button-transfer').addClass('disabled_on_edit_button');
        $('.wtai-cwe-action-title').addClass('disabled_on_edit_button');

        $('.wtai-checkbox-dropdown').addClass('wtai-disabled');

        var nonce = $('.wtai-async-modals-placeholder').data('nonce');
        $.ajax({
            url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
            type: 'POST',
            data: { 
                action: 'wtai_get_async_modals_category', 
                wtai_nonce: nonce 
            },
            success: function(response) {               
                if( response.success ) {
                    var default_template_ids = has_async_response_value(response.default_template_ids) ? response.default_template_ids : {};

                    if (has_async_response_value(response.modals)) {
                        if (has_async_response_value(response.modals.bulk_generate_modal)) {
                            $(response.modals.bulk_generate_modal).insertAfter('.wtai-async-modals-placeholder');
                        }

                        if (has_async_response_value(response.modals.bulk_full_automation_modal)) {
                            $(response.modals.bulk_full_automation_modal).insertAfter('.wtai-async-modals-placeholder');
                        }

                        if (has_async_response_value(response.modals.bulk_keyword_analysis_modal)) {
                            $(response.modals.bulk_keyword_analysis_modal).insertAfter('.wtai-async-modals-placeholder');
                        }

                        if (has_async_response_value(response.modals.bulk_transfer_modal)) {
                            $(response.modals.bulk_transfer_modal).insertAfter('.wtai-async-modals-placeholder');
                        }
                    }

                    if (typeof window.wtaiApplyBulkTemplateDefaults === 'function') {
                        window.wtaiApplyBulkTemplateDefaults(default_template_ids, $(document), 'category');
                    }

                    // Load full automation tooltip.
                    initializeToolTipForAutoTransferFullAutomation();

                    setTimeout(function(){
                        if( has_async_response_value(response.disallowed_combinations) ){
                            try{
                                if( ! has_async_response_value(WTAI_FILTER_OBJ.disallowedCombinations) ){
                                    WTAI_FILTER_OBJ.disallowedCombinations = response.disallowed_combinations;
                                }
                            } catch( e ){
                                //console.log('Skipped disallowed combinations, it is not yet initialized.');
                            }

                            try{
                                if( ! has_async_response_value(WTAI_CATEGORY_BULK_OBJ.disallowedCombinations) ){
                                    WTAI_CATEGORY_BULK_OBJ.disallowedCombinations = response.disallowed_combinations;
                                }
                            } catch( e ){
                                //console.log('Skipped disallowed combinations, it is not yet initialized.');
                            }

                            if( ! has_async_response_value(WTAI_COMMON_OBJ.disallowedCombinations) ){
                                WTAI_COMMON_OBJ.disallowedCombinations = response.disallowed_combinations;
                            }
                        }

                        if( has_async_response_value(response.formal_informal_pronouns) ){
                            try{
                                if( ! has_async_response_value(WTAI_FILTER_OBJ.formalInformalPronouns) ){
                                    WTAI_FILTER_OBJ.formalInformalPronouns = response.formal_informal_pronouns;
                                }
                            } catch( e ){
                                //console.log('Skipped formal informal pronouns, it is not yet initialized.');
                            }

                            try{
                                if( ! has_async_response_value(WTAI_CATEGORY_BULK_OBJ.formalInformalPronouns) ){
                                    WTAI_CATEGORY_BULK_OBJ.formalInformalPronouns = response.formal_informal_pronouns;
                                }
                            } catch( e ){
                                //console.log('Skipped formal informal pronouns, it is not yet initialized.');
                            }

                            try{
                                if( ! has_async_response_value(WTAI_OBJ.formalInformalPronouns) ){
                                    WTAI_OBJ.formalInformalPronouns = response.formal_informal_pronouns;
                                }
                            } catch( e ){
                                //console.log('Skipped formal informal pronouns, it is not yet initialized.');
                            }

                            if( ! has_async_response_value(WTAI_COMMON_OBJ.formalInformalPronouns) ){
                                WTAI_COMMON_OBJ.formalInformalPronouns = response.formal_informal_pronouns;
                            }
                        }

                        if( has_async_response_value(response.credit_array) ){
                            try{
                                if( ! has_async_response_value(WTAI_CATEGORY_BULK_OBJ.creditCounts) ){
                                    WTAI_CATEGORY_BULK_OBJ.creditCounts = response.credit_array;
                                }
                            } catch( e ){
                                //console.log('Skipped credit counts, it is not yet initialized.');
                            }
                        }

                        if( has_async_response_value(response.generation_limit_vars) ){
                            try{
                                if( ! has_async_response_value(WTAI_CATEGORY_BULK_OBJ.generationLimitVars) ){
                                    WTAI_CATEGORY_BULK_OBJ.generationLimitVars = response.generation_limit_vars;
                                }
                            } catch( e ){
                                //console.log('Skipped generation limit vars, it is not yet initialized.');
                            }
                        }

                        if( has_async_response_value(response.formal_language_support) ){
                            try{
                                WTAI_CATEGORY_BULK_OBJ.formalLanguageSupport = response.formal_language_support;
                            } catch( e ){
                                //console.log('Skipped formal language support, it is not yet initialized.');
                            }

                            try{
                                WTAI_OBJ.formalLanguageSupport = response.formal_language_support;
                            } catch( e ){
                                //console.log('Skipped formal language support, it is not yet initialized.');
                            }
                        }

                        var bulk_user_preference = has_async_response_value(response.bulk_user_preference) ? response.bulk_user_preference : {};

                        // Refresh trigger actions
                        var trigger_actions = has_async_response_value(bulk_user_preference.trigger_actions) ? bulk_user_preference.trigger_actions : {};

                        if( $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-content').length ){
                            $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-content').each(function(){
                                var tg_parent = $(this).closest('.wtai-bulk-trigger-actions-wrapper');

                                // Loop json object trigger_actions.
                                for( var tg_key in trigger_actions ){
                                    var trigger_action = trigger_actions[tg_key];

                                    var trigger_action_parts = trigger_action.split(':');
                                    var trigger_action_value = trigger_action_parts[0];
                                    var trigger_action_sub_value = trigger_action_parts[1];
                                    
                                    if( tg_parent.find( '.wtai-trigger-action-option-cb-' + tg_key ).length ){
                                        var tg_input_parent = tg_parent.find( '.wtai-trigger-action-option-cb-' + tg_key ).closest('.wtai-trigger-action-options-wrap');

                                        tg_parent.find( '.wtai-trigger-action-option-cb-' + tg_key ).each(function(){
                                            if( trigger_action_value == $(this).val() ){
                                                $(this).prop('checked', true);
                                            } else {
                                                $(this).prop('checked', false);
                                            }
                                        });

                                        if( 'ranking_position' == trigger_action_value ){
                                            tg_input_parent.find( '.wtai-trigger-action-rank-position-input' ).val( trigger_action_sub_value );
                                        } else if( 'days' == trigger_action_value ){
                                            tg_input_parent.find( '.wtai-trigger-action-days-input' ).val( trigger_action_sub_value );
                                        }

                                        updateSelectedLevelTriggerAction( tg_key, tg_parent );
                                    }
                                }

                                // Reset to default value unselected options.
                                if( tg_parent.find( '.wtai-trigger-action-option-cb').length ){
                                    tg_parent.find( '.wtai-trigger-action-option-cb').each(function(){
                                        var tg_input_parent = $(this).closest('.wtai-trigger-action-options-wrap');

                                        // Reset unchecked option value.
                                        if( $(this).is(':checked') == false ){
                                            if( 'ranking_position' == $(this).val() ){
                                                tg_input_parent.find( '.wtai-trigger-action-rank-position-input' ).val( 10 );
                                            } else if( 'days' == $(this).val() ){
                                                tg_input_parent.find( '.wtai-trigger-action-days-input' ).val( 30 );
                                            }
                                        }
                                    });
                                }                           

                                // Ensure that the first tab is active.
                                tg_parent.find( '.wtai-tab-link-list-wrapper .wtai-tab-link-item-low-low_mid' ).trigger('click');
                            });
                        }

                        // Selected search intents.
                        var selected_search_intents = Array.isArray(bulk_user_preference.search_intent) ? bulk_user_preference.search_intent : [];
                        if( $('.wtai-bulk-generate-main-contents .wtai-bulk-keyword-search-intent-option-list .wtai-bulk-keyword-search-intent-option-item').length ){
                            $('.wtai-bulk-generate-main-contents .wtai-bulk-keyword-search-intent-option-list .wtai-bulk-keyword-search-intent-option-item').each(function(){
                                if( selected_search_intents.includes( $(this).attr('data-id') ) ){
                                    $(this).addClass('wtai-active');
                                    $(this).find('.wtai-bulk-keyword-search-intent-cb').prop('checked', true);
                                } else {
                                    $(this).removeClass('wtai-active');
                                    $(this).find('.wtai-bulk-keyword-search-intent-cb').prop('checked', false);
                                }
                            });
                        }

                        $('.wtai-bulk-action-option-wrap').removeClass('wtai-modal-loading');
                        $('.wtai-bulk-action-option-wrap .button.action').prop('disabled', false);

                        $('.wtai-cwe-action-button.wtai-cwe-action-button-edit').removeClass('disabled_on_edit_button');
                        $('.wtai-cwe-action-title').removeClass('disabled_on_edit_button');

                        if( $('.bulkactions .action').hasClass('disabled') == false ){
                            $('.wtai-cwe-action-button.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');
                        }      
                        
                        $('.wtai-checkbox-dropdown').removeClass('wtai-disabled');

                        var text_source = response.installation_source;

                        // Load disabled SEO fields in KO fields.
                        $('.wtai-keyword-options-wrap.wtai-product-text-field-options-wrap .wtai-product-text-field-option-cb').each(function(){
                            var data_object = $(this);
                            var type = data_object.val();
    
                            if( text_source == 'all-in-one-seo-pack' && type != 'category_description' ){
                                data_object.addClass('disabled');
                                data_object.prop('disabled', true);
                                data_object.prop('checked', false);
                                data_object.closest('label').addClass('wtai-disabled-seo-field');
                            }
                        });

                        load_disabled_seo_fields_tooltip();
                    }, 1500);
                } else {
                    $('.wtai-bulk-action-option-wrap').removeClass('wtai-modal-loading');
                    $('.wtai-bulk-action-option-wrap .button.action').prop('disabled', false);

                    $('.wtai-cwe-action-button.wtai-cwe-action-button-edit').removeClass('disabled_on_edit_button');
                    $('.wtai-cwe-action-title').removeClass('disabled_on_edit_button');

                    if( $('.bulkactions .action').hasClass('disabled') == false ){
                        $('.wtai-cwe-action-button.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');
                    }

                    $('.wtai-checkbox-dropdown').removeClass('wtai-disabled');
                }                
            },
            error: function(error) {
                // Restore UI state on failure
                $('.wtai-bulk-action-option-wrap').removeClass('wtai-modal-loading');
                $('.wtai-bulk-action-option-wrap .button.action').prop('disabled', false);
            
                $('.wtai-cwe-action-button.wtai-cwe-action-button-edit').removeClass('disabled_on_edit_button');
                $('.wtai-cwe-action-title').removeClass('disabled_on_edit_button');
            
                if ($('.bulkactions .action').hasClass('disabled') == false) {
                    $('.wtai-cwe-action-button.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');
                }
            
                $('.wtai-checkbox-dropdown').removeClass('wtai-disabled');
            }
        });
    }

    $(document).on('change.wtai', '.wtai-bulk-trigger-actions-wrapper .wtai-trigger-action-option-cb', function(){
        if( $(this).closest('.wtai-tab-content').length ){
            var level_key = $(this).closest('.wtai-tab-content').attr('data-id');
            var parent_wrap = $(this).closest('.wtai-bulk-trigger-actions-wrapper');

            updateSelectedLevelTriggerAction( level_key, parent_wrap );
        }
    });

    $(document).on('click.wtai', '.wtai-bulk-trigger-actions-wrapper .wtai-trigger-action-rank-position-input, .wtai-bulk-trigger-actions-wrapper .wtai-trigger-action-days-input', function(){
        if( $(this).closest('.wtai-tab-content').length ){
            var level_key = $(this).closest('.wtai-tab-content').attr('data-id');
            var input_wrap = $(this).closest('.wtai-keyword-option-item-wrap');

            if( input_wrap.find('input[type="radio"]').length ){
                input_wrap.find('input[type="radio"]').prop('checked', true);
            }
        }
    });

    $(document).on('change.wtai', '.wtai-bulk-trigger-actions-wrapper .wtai-trigger-action-rank-position-input, .wtai-bulk-trigger-actions-wrapper .wtai-trigger-action-days-input', function(){
        if( $(this).closest('.wtai-tab-content').length ){
            var level_key = $(this).closest('.wtai-tab-content').attr('data-id');
            var input_wrap = $(this).closest('.wtai-keyword-option-item-wrap');
            var parent_wrap = $(this).closest('.wtai-bulk-trigger-actions-wrapper');

            if( input_wrap.find('input[type="radio"]').is(':checked') == true ){
                updateSelectedLevelTriggerAction( level_key, parent_wrap );
            }
        }
    });

    function updateSelectedLevelTriggerAction( level_key, main_parent_wrap ){
        if( $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-content-' + level_key ).length ){
            var parent_wrap = main_parent_wrap.find('.wtai-tab-content-' + level_key );

            var trigger_action = parent_wrap.find('.wtai-trigger-action-option-cb:checked').val();
            var mini_label = parent_wrap.find('.wtai-trigger-action-option-cb:checked').attr('data-mini-label');
            var original_text = $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').attr( 'data-original-text' );

            //console.log('selected trigger_action', trigger_action);

            if( trigger_action == 'none' ){
                $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );

            } else if( trigger_action == 'days' ){
                var selected_day = parent_wrap.find('.wtai-trigger-action-days-input').val();
                var max_selected_day = parent_wrap.find('.wtai-trigger-action-days-input').attr('data-maxtext');
                                
                if( parseInt( selected_day ) > parseInt( max_selected_day ) ){
                    selected_day = max_selected_day;
                }

                var min_selected_day = parent_wrap.find('.wtai-trigger-action-days-input').attr('data-mintext');
                if( parseInt( selected_day ) < parseInt( min_selected_day ) ){
                    selected_day = min_selected_day;
                    parent_wrap.find('.wtai-trigger-action-days-input').val( selected_day );
                }

                mini_label = mini_label.replace('%s', selected_day);

                $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );

            } else if( trigger_action == 'ranking_position' ){
                var ranking_position = parent_wrap.find('.wtai-trigger-action-rank-position-input').val();
                var max_ranking_position = parent_wrap.find('.wtai-trigger-action-rank-position-input').attr('data-maxtext');
                if( parseInt( ranking_position ) > parseInt( max_ranking_position ) ){
                    ranking_position = max_ranking_position;
                }

                var min_ranking_position = parent_wrap.find('.wtai-trigger-action-rank-position-input').attr('data-mintext');
                if( parseInt( ranking_position ) < parseInt( min_ranking_position ) ){
                    ranking_position = min_ranking_position;
                    parent_wrap.find('.wtai-trigger-action-rank-position-input').val( ranking_position );
                }

                mini_label = mini_label.replace('%s', ranking_position);

                $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );
            }

            if( original_text != mini_label ){
                $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').addClass('wtai-text-changed');
            } else {
                $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').removeClass('wtai-text-changed');
            }
        }
    }

    initializeToolTipForAutoTransferFullAutomation();
    function initializeToolTipForAutoTransferFullAutomation() {
        try {
            $('.wtai-full-automation-transfer-icon-wrap').each(function () {
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        //$(this).tooltipster('destroy');
                    }
                } catch( ttError ){
                    //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
                }  
                
                $(this).tooltipster({
                    'theme': 'tooltipform-default',
                    'position': 'bottom',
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
                    }
                });
    
                $(this).hover(function () {
                    $(this).attr('tooltip-data', $(this).attr('title'));
                    $(this).removeAttr('title');
                }, function () {
                    $(this).attr('title', $(this).attr('tooltip-data'));
                    $(this).removeAttr('tooltip-data');
                });

                if( $(this).closest('.wtai-full-automation-actions-item-transfer').hasClass('wtai-disabled') ){
                    $(this).tooltipster('enable');
                } else {
                    $(this).tooltipster('disable');
                }
            });
        }
        catch (err) {
        }
    }

    function load_disabled_seo_fields_tooltip() {
        try {
            $('.wtai-bulk-text-fields-container .wtai-product-attr-item .wtai-disabled-seo-field').each(function () {
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        //$(this).tooltipster('destroy');
                    }
                } catch( ttError ){
                    //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
                }  
                
                $(this).tooltipster({
                    'theme': 'tooltipform-default',
                    'position': 'bottom',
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
                    }
                });
    
                $(this).hover(function () {
                    $(this).attr('tooltip-data', $(this).attr('title'));
                    $(this).removeAttr('title');
                }, function () {
                    $(this).attr('title', $(this).attr('tooltip-data'));
                    $(this).removeAttr('tooltip-data');
                });

                var tooltipContent = WTAI_CATEGORY_BULK_OBJ.fieldNotSupportedBySEOTooltip;
                if( $(this).hasClass('wtai-no-supported-seo-field') ){
                    tooltipContent = WTAI_CATEGORY_BULK_OBJ.noSupportedSEOTooltip;
                }

                $(this).tooltipster('content', '<span class="wtai-disabled-seo-fields-tooltip-content">' + tooltipContent + '</span>' );

                $(this).tooltipster('enable');
            });
        }
        catch (err) {
        }

        if( $('.wtai-keyword-options-wrap.wtai-product-text-field-options-wrap .wtai-disabled-seo-field').length > 0 ){        
            $('.wtai-keyword-options-wrap.wtai-product-text-field-options-wrap .wtai-disabled-seo-field').each(function(){
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        $(this).tooltipster('destroy');
                    }
                } catch( ttError ){
                    //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
                }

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
                    functionReady: function(){
                        var offset = $(this).offset();
                        $(".tooltipster-base").offset(offset);
                    },
                });

                $(this).hover(function(){
                    $(this).attr('tooltip-data', $(this).attr('title'));
                    $(this).removeAttr('title');
                }, function(){
                    $(this).attr('title', $(this).attr('tooltip-data'));
                    $(this).removeAttr('tooltip-data');
                });

                var tooltipContent = WTAI_CATEGORY_BULK_OBJ.fieldNotSupportedBySEOTooltip;
                if( $(this).hasClass('wtai-no-supported-seo-field') ){
                    tooltipContent = WTAI_CATEGORY_BULK_OBJ.noSupportedSEOTooltip;
                }

                $(this).tooltipster('content', '<span class="wtai-disabled-seo-fields-tooltip-content">' + tooltipContent + '</span>' );

                //disable this by default
                $(this).tooltipster('enable');
            });
        }
    }

    $(document).on('change.wtai', '#bulk-action-selector-top, #bulk-action-selector-bottom', function () {
        if ($(this).val() == 'wtai_bulk_generate') {
            if ($('.wtai-bulk-generate-action').length > 0) {
                $('.wtai-bulk-generate-action').remove();
                $('.actions.bulkactions input').css('display', 'inline-block');
            }
            
            if ($('.wtai-bulk-generate-action').length == 0) {
                html = '<a href="#" data-title="' + WTAI_CATEGORY_BULK_OBJ.bulk_generate + '" data-modal="wtai-bulk-generate-modal" onclick="wtaiGetProductAttr(this, this.event)" class="button action wtai-bulk-generate-action">' + $('#doaction').val() + '</a>';
                $('.actions.bulkactions input#doaction').after(html);
                wtaiSetTimeoutArray.push(setTimeout(function () {
                    var checkbox = $('#TB_ajaxContent').find('.wtai-product-attr-container').find('.wtai-product-attr-cb:checked').length;
                    if (checkbox > 0) {
                        $('#TB_ajaxContent').find('#wtai-generate-bulk-btn').removeAttr('disabled');
                    }
                }, 1000));
            } else {
                $('.wtai-bulk-generate-action').css('display', 'inline');
            }

            $('.actions.bulkactions input').css('display', 'none');
        } else if ($(this).val() == 'wtai_bulk_full_automation') {
            if ($('.wtai-bulk-generate-action').length > 0) {
                $('.wtai-bulk-generate-action').remove();
                $('.actions.bulkactions input').css('display', 'inline');
            }
            
            if ($('.wtai-bulk-generate-action').length == 0) {
                html = '<a href="#" data-title="' + WTAI_CATEGORY_BULK_OBJ.bulk_full_automation + '" data-modal="wtai-bulk-full-automation-modal" onclick="wtaiGetProductAttr(this, this.event)" class="button action wtai-bulk-generate-action">' + $('#doaction').val() + '</a>';
                $('.actions.bulkactions input#doaction').after(html);
                wtaiSetTimeoutArray.push(setTimeout(function () {
                    var checkbox = $('#TB_ajaxContent').find('.wtai-product-attr-container').find('.wtai-product-attr-cb:checked').length;
                    if (checkbox > 0) {
                        $('#TB_ajaxContent').find('#wtai-generate-bulk-btn').removeAttr('disabled');
                    }
                }, 1000));
            } else {
                $('.wtai-bulk-generate-action').css('display', 'inline');
            }

            $('.actions.bulkactions input').css('display', 'none');
        } else if ($(this).val() == 'wtai_bulk_keyword_analysis') {
            if ($('.wtai-bulk-generate-action').length > 0) {
                $('.wtai-bulk-generate-action').remove();
                $('.actions.bulkactions input').css('display', 'inline');
            }
            
            if ($('.wtai-bulk-generate-action').length == 0) {
                html = '<a href="#" data-title="' + WTAI_CATEGORY_BULK_OBJ.bulk_keyword_analysis + '" data-modal="wtai-bulk-keyword-analysis-modal" onclick="wtaiGetProductAttr(this, this.event)" class="button action wtai-bulk-generate-action">' + $('#doaction').val() + '</a>';
                $('.actions.bulkactions input#doaction').after(html);
                wtaiSetTimeoutArray.push(setTimeout(function () {
                    var checkbox = $('#TB_ajaxContent').find('.wtai-product-attr-container').find('.wtai-product-attr-cb:checked').length;
                    if (checkbox > 0) {
                        $('#TB_ajaxContent').find('#wtai-generate-bulk-btn').removeAttr('disabled');
                    }
                }, 1000));
            } else {
                $('.wtai-bulk-generate-action').css('display', 'inline');
            }

            $('.actions.bulkactions input').css('display', 'none');
        } else if ($(this).val() == 'wtai_bulk_transfer') {
            if ($('.wtai-bulk-generate-action').length > 0) {
                $('.wtai-bulk-generate-action').remove();
                $('.actions.bulkactions input').css('display', 'inline');
            }
            if ($('.wtai-bulk-generate-action').length == 0) {
                html = '<a href="#" data-title="' + WTAI_CATEGORY_BULK_OBJ.bulk_transfer + '" data-modal="wtai-bulk-transfer-modal" onclick=wtaiGetProductAttr(this) class="button action wtai-bulk-generate-action">' + $('#doaction').val() + '</a>';
                $('.actions.bulkactions input#doaction').after(html);
                wtaiSetTimeoutArray.push(setTimeout(function () {
                    var checkbox = $('#TB_ajaxContent').find('.wtai-product-attr-container').find('.wtai-product-attr-cb:checked').length;
                    if (checkbox > 0) {
                        $('#TB_ajaxContent').find('#wtai-generate-bulk-btn').removeAttr('disabled');
                    }
                }, 1000));
            } else {
                $('.wtai-bulk-generate-action').css('display', 'inline');
            }

            $('.actions.bulkactions input').css('display', 'none');
        } else {
            $('.actions.bulkactions input').css('display', 'inline');
            $('.wtai-bulk-generate-action').css('display', 'none');
        }
    });

    $(document).on('click.wtai', '.wtai-bulk-selection-filter-cancel-btn', function(e){
        $('.wtai-bulk-selection-filter-modal').hide();

        proceedMismatchFilterAndRecordSelections = false;
    });

    $(document).on('click.wtai', '.wtai-bulk-selection-filter-proceed-btn', function(e){
        $('.wtai-bulk-selection-filter-modal').hide();

        // Show the bulk modal.
        proceedMismatchFilterAndRecordSelections = true;

        // Call this function window.wtaiGetProductAttr
        $('.button.wtai-bulk-generate-action').trigger('click');
    });

    $(document).on('click.wtai', '.wtai-bulkactions-wrap #doaction', function(e){
        var selectedBulkAction = $('#bulk-action-selector-top').val();

        if( selectedBulkAction == '' || parseInt(selectedBulkAction) <= 0 ){
            e.preventDefault();

            if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                $('.wtai-table-list-wrapper').find('#message').remove();
            }

            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_CATEGORY_BULK_OBJ.bulkSelectionRequiredText + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
            return;
        }
    });

    window.wtaiGetProductAttr = function (element) {
        if ($(element).hasClass('disabled')) {
            return;
        }

        $('.wtai-bulk-request-id').val('');

        if ($('.wtai-bulk-transfer-error-notice').length) {
            $('.wtai-bulk-transfer-error-notice').remove();

            $(window).trigger('resize');
        }

        if ($('.wtai-bulk-generate-error').length) {
            $('.wtai-bulk-generate-error').remove();

            $(window).trigger('resize');
        }

        var post_ids = getSelectedRecordIdsFromStorage();

        // Check if there are filters and if the filtered result is less than the selected products.
        if( ( $('#wtai-product-cat').val() != '' && $('#wtai-product-cat').val() != '0' ) 
            || $('#wtai-stock-status').val() != '' || $('.wtai-filter-select.wtai-filter-option-label').hasClass('wtai-notdefault') == true 
            || $('#wtai-product-type').val() != '' || $('#wtai-bulk-filtered-product-ids').val() != '' || $('#wtai-post-search-input').val() != '' ){
            var filtered_record_count = $('.wtai-table-list-wrapper .wtai-comparison-pager .displaying-num').html();

            // Get numeric value from filtered_product_count. Example value is "4 items" or "1,407 items" or "1.001 items". 
            var filtered_record_count_numeric = parseInt( filtered_record_count.replace(/[^\d]/g, ''), 10 );
            
            //console.log('filtered_record_count_numeric', filtered_record_count_numeric, 'post_ids.length', post_ids.length);

            if( parseInt(filtered_record_count_numeric) < post_ids.length && proceedMismatchFilterAndRecordSelections == false ){
                hideBulkLoader();
                
                // Show the bulk selection filter modal.
                $('.wtai-bulk-selection-filter-modal').show();
                return;
            }
        }

        proceedMismatchFilterAndRecordSelections = false;

        $('.wtai-bulk-selection-filter-modal').hide();

        if (post_ids.length == 1) { 
            tb_show('<h2>' + WTAI_CATEGORY_BULK_OBJ.attentionTextString + '</h2>', '#TB_inline?width=468&inlineId=wtai-bulk-one-item-only-modal');
            $('#TB_window').addClass('modal_attention');
        } else if (post_ids.length > WTAI_CATEGORY_BULK_OBJ.maxBulkProductsPerQueue) { 
            tb_show('<h2>' + WTAI_CATEGORY_BULK_OBJ.attentionTextString + '</h2>', '#TB_inline?width=468&inlineId=wtai-bulk-max-limit-modal');
            $('#TB_window').addClass('modal_attention');
        } else if (post_ids.length > 0) {           
            if ($('.wtai-product-attr-cb:checked').length > 0) {
                $('#bulk-update-product-attr').prop('disabled', false);
                $('#TB_ajaxContent').find('button.button-primary').prop('disabled', false);
            }

            if ($(element).data('modal') == 'wtai-bulk-transfer-modal') {
                tb_show('<h2>' + WTAI_CATEGORY_BULK_OBJ.bulk_transfer + '</h2><p>' + WTAI_CATEGORY_BULK_OBJ.attribute_guide + '</p>', '#TB_inline?&width=525&inlineId=wtai-bulk-transfer-modal');
                $('#TB_window').addClass('wtai-tb-window-modal-transfer');
                $('#TB_window').find('#TB_ajaxWindowTitle').css({ 'width': '492px' });
                $('#TB_window').find('.button-primary').attr('id', 'wtai-transfer-bulk-btn');

                // Check Select all if all the text fields are checked.
                $('#TB_window.wtai-tb-window-modal-transfer .wtai-bulk-text-fields-container').each(function(){
                    var $enabled = $(this).find('.wtai-product-attr-cb:not(:disabled)');
                    var allCheckedCount = $enabled.filter(':checked').length;
                    var totalCount = $enabled.length;

                    var textFieldParentWrap = $(this).closest('#TB_ajaxContent');

                    if( allCheckedCount == totalCount && totalCount > 0 ){
                        textFieldParentWrap.find('.wtai-product-cb-all').prop('checked', true);
                    } else {
                        textFieldParentWrap.find('.wtai-product-cb-all').prop('checked', false);
                    }
                });
            } else if ($(element).data('modal') == 'wtai-bulk-keyword-analysis-modal') {
                load_disabled_seo_fields_tooltip();

                // Remove image processing done state.
                $('.wtai-generate-bulk-btn').prop('disabled', false);
                $('.wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');
                $('.wtai-generate-bulk-btn').removeClass('disabled');

                $('.wtai-generate-bulk-ko-only-btn').prop('disabled', false);
                $('.wtai-generate-bulk-ko-only-btn').removeClass('wtai-pre-process-image-done');
                $('.wtai-generate-bulk-ko-only-btn').removeClass('disabled');

                setTimeout(function () {
                    load_bulk_generate_filter_tooltip();
                }, 100);

                //set disabled combination
                setTimeout(function () {
                    set_disallowed_combinations_bulk();
                    maybe_display_featured_image_tooltip(false);
                }, 500);

                var bulk_message = WTAI_CATEGORY_BULK_OBJ.keyword_analysis_guide;

                reset_image_bulk_alt_local_data();

                var bulkHeaderHTML = '<h2 class="wtai-bulk-generate-h2" ><span class="wtai-title-text-header" >' + $(element).data('title') + '</span>';
                bulkHeaderHTML += '<div class="wtai-bulk-restore-global-settings-wrap" >';

                if (WTAI_CATEGORY_BULK_OBJ.userCanAccessSettings == '1') {
                    bulkHeaderHTML += '<a href="#" class="wtai-bulk-save-to-global-settings-cta" data-type="keyword-analysis" >' + WTAI_CATEGORY_BULK_OBJ.bulkSaveToGlobalSettingsLabel + '</a><span class="wtai-separator-gray" ></span>';
                }

                bulkHeaderHTML += '<a href="#" class="wtai-bulk-restore-global-settings-cta" data-type="keyword-analysis" >' + WTAI_CATEGORY_BULK_OBJ.bulkRestoreGlobalSettingsLabel + '</a>';
                bulkHeaderHTML += '</div>';
                bulkHeaderHTML += '</h2>';
                bulkHeaderHTML += '<p class="wtai-bulk-message-notice wtai-notice" >' + bulk_message + '</p>';

                tb_show(bulkHeaderHTML, '#TB_inline?&width=1090&inlineId=' + $(element).data('modal'));

                $('#TB_window').addClass('wtai-tb-window-modal-generate wtai-tb-window-modal-keyword-analysis');

                // Load KO bulk tooltip.
                load_ko_bulk_tooltip();                

                reloadBulkUserPreference( 'bulk_keyword_analysis', 0 );
            } else {
                // Remove image processing done state.
                $('.wtai-generate-bulk-btn').prop('disabled', false);
                $('.wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');
                $('.wtai-generate-bulk-btn').removeClass('disabled');
                
                $('.wtai-generate-bulk-ko-only-btn').prop('disabled', false);
                $('.wtai-generate-bulk-ko-only-btn').removeClass('wtai-pre-process-image-done');
                $('.wtai-generate-bulk-ko-only-btn').removeClass('disabled');

                setTimeout(function () {
                    load_bulk_generate_filter_tooltip();
                }, 100);

                //set disabled combination
                setTimeout(function () {
                    set_disallowed_combinations_bulk();
                    maybe_display_featured_image_tooltip(false);
                }, 500);

                var bulk_message = WTAI_CATEGORY_BULK_OBJ.attribute_guide_generate;

                if ($(element).data('modal') == 'wtai-bulk-full-automation-modal'){
                    bulk_message = WTAI_CATEGORY_BULK_OBJ.full_automation_desc;
                }

                reset_image_bulk_alt_local_data();

                var bulkHeaderHTML = '<h2 class="wtai-bulk-generate-h2" ><span class="wtai-title-text-header" >' + $(element).data('title') + '</span>';
                bulkHeaderHTML += '<div class="wtai-bulk-restore-global-settings-wrap" >';

                if (WTAI_CATEGORY_BULK_OBJ.userCanAccessSettings == '1') {
                    bulkHeaderHTML += '<a href="#" class="wtai-bulk-save-to-global-settings-cta" data-type="bulk-generate" >' + WTAI_CATEGORY_BULK_OBJ.bulkSaveToGlobalSettingsLabel + '</a><span class="wtai-separator-gray" ></span>';
                }
                
                bulkHeaderHTML += '<a href="#" class="wtai-bulk-restore-global-settings-cta" data-type="bulk-generate" >' + WTAI_CATEGORY_BULK_OBJ.bulkRestoreGlobalSettingsLabel + '</a>';
                bulkHeaderHTML += '</div>';
                bulkHeaderHTML += '</h2>';
                bulkHeaderHTML += '<p class="wtai-bulk-message-notice wtai-notice" >' + bulk_message + '</p>';

                tb_show(bulkHeaderHTML, '#TB_inline?&width=1090&inlineId=' + $(element).data('modal'));

                $('#TB_window').addClass('wtai-tb-window-modal-generate');

                // Load KO bulk tooltip.
                load_ko_bulk_tooltip();

                // Set active tab.  
                if ($(element).data('modal') == 'wtai-bulk-full-automation-modal'){
                    if( $('.wtai-bulk-generate-tab-link-item[data-id="text-type"]').hasClass('wtai-active-tab') == false ){
                        $('.wtai-bulk-generate-tab-link-item').removeClass('wtai-active-tab');
                        $('.wtai-bulk-generate-tab-link-item[data-id="text-type"]').trigger('click');
                    }
                }

                var bulk_type = 'bulk_generate_rewrite';
                if ($(element).data('modal') == 'wtai-bulk-full-automation-modal'){
                    bulk_type = 'bulk_full_automation';
                    //setDynamicBulkReferenceFullAutomationProducts();

                    $('#TB_window').addClass('wtai-modal-bulk_full_automation');
                } else {
                    $('#TB_window').addClass('wtai-modal-bulk_generate_rewrite');
                }

                reloadBulkUserPreference( bulk_type, 0 );
            }
        } else {
            tb_show('<h2>' + WTAI_CATEGORY_BULK_OBJ.attentionTextString + '</h2>', '#TB_inline?width=468&inlineId=wtai-attention-modal');
            $('#TB_window').addClass('modal_attention');
            //$('#TB_overlay').addClass('remove-overlay');
        }

        // Remove focus from close button
        setTimeout(function() {
            $('#TB_closeWindowButton').blur();
        }, 50);
    };  

    function getSelectedRecordIdsFromStorage() {
        try {
            var stored = sessionStorage.getItem('wtai_category_list_selections');
            if (stored) {
                var selections = JSON.parse(stored);
                var selectedIds = [];
                
                Object.keys(selections).forEach(function(postID) {
                    var selection = selections[postID];
                    if (selection.checked) {
                        selectedIds.push(postID);
                    }
                });
                
                return selectedIds;
            }
        } catch (e) {
            console.warn('Error getting selected product IDs:', e);
        }
        
        return [];
    }

    //bulk-tooltip-generate-filter
    load_bulk_generate_filter_tooltip();
    function load_bulk_generate_filter_tooltip() {
        try {
            $('.bulk-tooltip-generate-filter').each(function () {
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        //$(this).tooltipster('destroy');
                    }
                } catch( ttError ){
                    //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
                }  
                
                $(this).tooltipster({
                    'theme': 'tooltipform-default',
                    'position': 'bottom',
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
                    }
                    //content: '...'
                });

                //disable this by default
                $(this).tooltipster('disable');
            });
        }
        catch (err) {
        }

        try {
            $('.wtai-featured-product-image-label').each(function () {
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        //$(this).tooltipster('destroy');
                    }
                } catch( ttError ){
                    //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
                }  
                
                $(this).tooltipster({
                    'theme': 'tooltipform-default',
                    'position': 'top',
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
                    }
                    //content: '...'
                });

                //disable this by default
                $(this).tooltipster('disable');
            });
        }
        catch (err) {
        }
    }

    $(document).on('wtaiSetDisallowedCombinationsBulk.wtai', function (e) {
        e.stopImmediatePropagation();

        set_disallowed_combinations_bulk();
    });

    function set_disallowed_combinations_bulk() {
        var disallowed_combinations = WTAI_CATEGORY_BULK_OBJ.disallowedCombinations;

        var checked_ids = [];

        //applies to tones and audiences
        if ($('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="checkbox"]').length) {
            $('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="checkbox"]').each(function () {
                if ($(this).is(':checked') && $(this).val() != 'wtaCustom') {
                    checked_ids.push($(this).val());
                }
            });
        }

        //applies to style
        if ($('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="radio"]').length) {
            $('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="radio"]').each(function () {
                if ($(this).is(':checked') && $(this).val() != 'wtaCustom') {
                    checked_ids.push($(this).val());
                }
            });
        }

        $('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="checkbox"]').closest('label').removeClass('disabled-label');
        $('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="checkbox"]').prop('disabled', false);

        $('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="radio"]').closest('label').removeClass('disabled-label');
        $('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="radio"]').prop('disabled', false);

        //disable the tooltip first
        setTimeout(function () {
            try {
                if ($('.thickbox-loading.wtai-tb-window-modal-generate .bulk-tooltip-generate-filter').hasClass('tooltipstered')) {
                    $('.thickbox-loading.wtai-tb-window-modal-generate .bulk-tooltip-generate-filter').each(function () {
                        $(this).tooltipster('disable');
                    });
                }
            }
            catch (err) {
            }
        }, 300);

        $.each(disallowed_combinations, function (index, combinationData) {
            var selectedCombinations = [];
            var disabledCombinations = [];
            var combinations = combinationData['combination'];
            $.each(combinations, function (index2, combination) {
                var combID = combination.id;

                if (checked_ids.indexOf(combID) !== -1) {
                    selectedCombinations.push(combination);
                }
                else {
                    disabledCombinations.push(combination);
                }
            });

            var shouldDisableLength = combinations.length - 1;
            if (selectedCombinations.length == shouldDisableLength && disabledCombinations.length) {
                $.each(disabledCombinations, function (index3, combinationDisable) {
                    var combID = combinationDisable.id;
                    var combType = combinationDisable.type.toLowerCase();

                    if (combType == 'tone') {
                        if ($('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container .wtai-product-tones-wrap input[type="checkbox"]').length) {
                            $('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container .wtai-product-tones-wrap input[type="checkbox"]').each(function () {
                                if ($(this).val() == combID) {
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);

                                    $(this).closest('label').addClass('disabled-label');

                                    var $inputcb = $(this);
                                    setTimeout(function () {
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 300);
                                }
                            });
                        }
                    }
                    else if (combType == 'style') {
                        if ($('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="radio"]').length) {
                            $('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="radio"]').each(function () {
                                if ($(this).val() == combID) {
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');

                                    var $inputcb = $(this);
                                    setTimeout(function () {
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 300);
                                }
                            });
                        }
                    }
                    else if (combType == 'audience') {
                        if ($('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container .wtai-product-tones-wrap .wtai-product-audiences-wrap input[type="checkbox"]').length) {
                            $('.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container .wtai-product-tones-wrap .wtai-product-audiences-wrap input[type="checkbox"]').each(function () {
                                if ($(this).val() == combID) {
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');

                                    var $inputcb = $(this);
                                    setTimeout(function () {
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 300);
                                }
                            });
                        }
                    }
                });
            }
        });
    }

    $(document).on('change.wtai', '.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb', function (e) {
        //console.log('clicked change ' + $('.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb:checked').length);

        maybe_display_featured_image_tooltip(false);
    });

    function maybe_display_featured_image_tooltip(show) {
        var is_featured_image_checked = false;
        $('.wtai-tb-window-modal-generate .wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb:checked').each(function () {
            if ($(this).val() == 'wtai-featured-category-image') {
                is_featured_image_checked = true;
            }
        });

        if (is_featured_image_checked) {
            $('.wtai-tb-window-modal-generate .wtai-featured-product-image-label').tooltipster('enable');
        }
        else {
            $('.wtai-tb-window-modal-generate .wtai-featured-product-image-label').tooltipster('disable');
        }

        if (show) {
            $('.wtai-tb-window-modal-generate .wtai-featured-product-image-label').tooltipster('show');
        }
        else {
            $('.wtai-tb-window-modal-generate .wtai-featured-product-image-label').tooltipster('hide');
        }
    }

    function reset_image_bulk_alt_local_data() {
        window.currentAltImageBatchBulk = 0;
        window.maxAltImageBatchNoBulk = 0;
        window.altImageForUploadBulk = [];
        window.altImageSuccessForUploadBulk = [];
        window.altImageBatchForUploadBulk = [];
        window.altImageIdsErrorBulk = [];
    }

    function load_ko_bulk_tooltip() {
        if ($('.wtai-bulk-generate-tab-content-keyword-optimization .wtai-bulk-keyword-sub-item-wrap').length > 0) {
            $('.wtai-bulk-generate-tab-content-keyword-optimization .wtai-bulk-keyword-sub-item-wrap').each(function () {
                
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        $(this).tooltipster('destroy');
                    }
                } catch( ttError ){
                    //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
                }               
                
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

                $(this).tooltipster('content', '<span class="wtai-higlight-pronoun-tooltip" >' + WTAI_CATEGORY_BULK_OBJ.bulkKODisabledTooltip + '</span>');

                $(this).hover(function () {
                    $(this).attr('tooltip-data', $(this).attr('title'));
                    $(this).removeAttr('title');
                }, function () {
                    $(this).attr('title', $(this).attr('tooltip-data'));
                    $(this).removeAttr('tooltip-data');
                });

                if ($(this).closest('.wtai-bulk-generate-tab-content-keyword-optimization').hasClass('wtai-bulk-generate-tab-content-keyword-optimization-disabled')) {
                    $(this).tooltipster('enable');
                } else {
                    $(this).tooltipster('disable');
                }
            });
        }

        $(document).trigger('wtai_render_keyword_search_intent_tooltip');
    }

    function reloadBulkUserPreference( bulk_type, reset = 0 ){
        var is_ko_only = 0;
        if( bulk_type == 'bulk_keyword_analysis' ){
            is_ko_only = 1;
        }       

        // Only reload if we are doing reset, otherwise we display the actual modal.

        if( reset == 0 ){
            if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_generate_rewrite' ){
                if( $('.wtai-tb-window-modal-generate .wtai-bulk-generate-tab-main-wrapper .wtai-bulk-generate-tab-link-item').length ){
                    $('.wtai-tb-window-modal-generate .wtai-bulk-generate-tab-main-wrapper .wtai-bulk-generate-tab-link-item').first().click();
                }
            }

            // Hanlding of tones and product attributes Select all checkbox;

            // Handling check all for select all cb for tones.
            $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap').each(function(){
                var allCheckedCount = $(this).find('.wtai-product-cb:checked:not(:disabled)').length;
                var totalCount = $(this).find('.wtai-product-cb:not(:disabled)').length;

                if( allCheckedCount == totalCount ){
                    $(this).find('.wtai-product-cb-all').prop('checked', true);
                } else {
                    $(this).find('.wtai-product-cb-all').prop('checked', false);
                }
            });

            // Handling check all for select all cb for audiences.
            $('.wtai-bulk-generate-main-contents .wtai-product-audiences-wrap').each(function(){
                var allCheckedCount = $(this).find('.wtai-product-cb:checked').length;
                var totalCount = $(this).find('.wtai-product-cb').length;

                if( allCheckedCount == totalCount ){
                    $(this).find('.wtai-product-cb-all').prop('checked', true);
                } else {
                    $(this).find('.wtai-product-cb-all').prop('checked', false);
                }
            }); 

            // Handling check all for select all cb for product attributes.
            $('.wtai-bulk-generate-main-contents .wtai-bulk-generate-tab-content .wtai-bulk-prod-attribute-wrapper').each(function(){
                var allCheckedCount = $(this).find('.wtai-product-attr-container .wtai-product-attr-cb:checked').length;
                var totalCount = $(this).find('.wtai-product-attr-container .wtai-product-attr-cb').length;

                if( allCheckedCount == totalCount ){
                    $(this).find('.wtai-product-cb-all').prop('checked', true);
                } else {
                    $(this).find('.wtai-product-cb-all').prop('checked', false);
                }
            });

            // Handling for text field type.
            if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_generate_rewrite' ){
                var selectedTextFields = [];
                $('#TB_window.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-item').each(function () {
                    var cb = $(this).find('.wtai-product-attr-cb');
                    var cb_val = cb.val();
                    if (cb.is(':checked') == true) {
                        if( cb_val != 'alt_text' ){
                            selectedTextFields.push(cb_val);
                        }
                    }
                });

                if( $('#TB_window.wtai-tb-window-modal-generate').hasClass('wtai-modal-bulk_full_automation') || $('#TB_window.wtai-tb-window-modal-generate').hasClass('wtai-modal-bulk_generate_rewrite') ){
                    // Check if no text fields are selected
                    if( selectedTextFields.length == 0 ){
                        // Disable the alt text field
                        $('#TB_window.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-item').find('.wtai-product-attr-cb[value="alt_text"]').prop('checked', false);
                        $('#TB_window.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-item').find('.wtai-product-attr-cb[value="alt_text"]').prop('disabled', true);
                    } else {
                        // Enable the alt text field
                        $('#TB_window.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-item').find('.wtai-product-attr-cb[value="alt_text"]').prop('disabled', false);
                    }
                }
            }

            // Reset model id selection.
            // Remove brand voice reset.
            //$('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-select').val(0);

            // Disable training model selection if it is empty.
            var training_models = [];
            if( $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-select').length ){
                $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-select option').each(function(){
                    if( $(this).val() != 0 ){
                        training_models.push( $(this).val() );
                    }
                });

                if ( training_models.length == 0 ) {
                    $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-wrap').addClass('wtai-empty-trained-ai-model-wrap');
                    $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-select').prop('disabled', true);
                    $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-voice-type-radio[value="trained-ai-model"]').prop('disabled', true);

                    // Initialize tooltip for empty state
                    setTimeout(function () {
                        initializeEmptyTrainedAIModelBulkTooltip();
                    }, 100);
                } else {
                    // Destroy tooltip when models are available
                    $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').each(function() {
                        if ($(this).hasClass('tooltipstered')) {
                            $(this).tooltipster('destroy');
                        }
                    });
                    
                    $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-wrap').removeClass('wtai-empty-trained-ai-model-wrap');
                    $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-select').prop('disabled', false);
                    $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-voice-type-radio[value="trained-ai-model"]').prop('disabled', false);
                }
            }

            // Ensure that custom tone text is empty if there are tones selected.
            if( $('#TB_window.wtai-tb-window-modal-generate .wtai-product-tones-wrap .wtai-product-tones-cb:checked').length > 0 ){
                $('#TB_window.wtai-tb-window-modal-generate .wtai-product-tones-wrap .wtai-custom-tone-cb').prop('checked', false);
                $('#TB_window.wtai-tb-window-modal-generate .wtai-product-tones-wrap .wtai-custom-tone-text').val('');
            }

            // Ensure that custom style text is empty if there are styles selected.
            if( $('#TB_window.wtai-tb-window-modal-generate .wtai-product-styles-wrap .wtai-product-styles-cb:checked').length > 0 ){
                $('#TB_window.wtai-tb-window-modal-generate .wtai-product-styles-wrap .wtai-custom-style-cb').prop('checked', false);
                $('#TB_window.wtai-tb-window-modal-generate .wtai-product-styles-wrap .wtai-custom-style-text').val('');
            }

            // Always select the first tab of the trigger actions.
            if( $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-trigger-actions-wrapper .wtai-tab-link-list-wrapper').length > 0 ){
                $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-trigger-actions-wrapper .wtai-tab-link-list-wrapper .wtai-tab-link-item-low-low_mid').trigger('click');
            }

            // Product fields select all checkbox.
            $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-text-fields-container').each(function(){
                var $enabled = $(this).find('.wtai-product-attr-cb:not(:disabled)');
                var allCheckedCount = $enabled.filter(':checked').length;
                var totalCount = $enabled.length;

                var textFieldParentWrap = null;
                if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_generate_rewrite' ){
                    textFieldParentWrap = $(this).closest('.wtai-product-textfield-wrap');
                } else {
                    textFieldParentWrap = $(this).closest('#TB_ajaxContent');
                }

                if( allCheckedCount == totalCount && totalCount > 0 ){
                    textFieldParentWrap.find('.wtai-product-cb-all').prop('checked', true);
                } else {
                    textFieldParentWrap.find('.wtai-product-cb-all').prop('checked', false);
                }
            });

            // If all product fields is checked, ensure the select all checkbox is checked.
            $('#TB_window.wtai-tb-window-modal-generate .wtai-ko-product-fields-wrap').each(function(){
                var $enabled = $(this).find('.wtai-product-text-field-option-cb:not(:disabled)');
                var allCheckedCount = $enabled.filter(':checked').length;
                var totalCount = $enabled.length;

                if( allCheckedCount == totalCount && totalCount > 0 ){
                    $(this).find('.wtai-product-text-field-option-cb-all').prop('checked', true);
                } else {
                    $(this).find('.wtai-product-text-field-option-cb-all').prop('checked', false);
                }
            });

            // Initialize bulk temp tone style selections on load.
            $(document).trigger('wtaisetBulkTempToneStyleSelections');

            if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_keyword_analysis' ){
                // Reset unselected trigger actions.
                $('.wtai-bulk-trigger-actions-wrapper .wtai-trigger-action-options-wrap .wtai-keyword-option-item-wrap').each(function(){
                    var trigger_action_cb = $(this).find('.wtai-trigger-action-option-cb');

                    if( trigger_action_cb.is(':checked') == false ){
                        var trigger_action_val = trigger_action_cb.val();

                        if( trigger_action_val == 'ranking_position' ){
                            $(this).find('.wtai-trigger-action-rank-position-input').val(WTAI_CATEGORY_BULK_OBJ.defaultRankingPosition);
                        } else if( trigger_action_val == 'days' ){
                            $(this).find('.wtai-trigger-action-days-input').val(WTAI_CATEGORY_BULK_OBJ.defaultDays);
                        }
                    }
                });
            }

            if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_generate_rewrite' ){
                var bulk_voice_type = $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-voice-type-radio:checked').val();

                $('.wtai-bulk-voice-style-wrap .wtai-bulk-trained-ai-model-wrap').removeClass('wtai-bulk-voice-style-active');
                $('.wtai-bulk-voice-style-wrap .wtai-bulk-voice-style-general-wrap').removeClass('wtai-bulk-voice-style-active');

                //console.log(bulk_voice_type);

                if( bulk_voice_type == 'general' ){
                    $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-voice-style-general-wrap').addClass('wtai-bulk-voice-style-active');
                } else if( bulk_voice_type == 'trained-ai-model' ){
                    $('#TB_window.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-wrap').addClass('wtai-bulk-voice-style-active');
                }
            }

            return;
        }

        // Reload when opened.
        $('#TB_window').addClass('wtai-tb-window-modal-generate-loading');

        var wtai_nonce = get_wp_nonce();

        var record_type = 'category';

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
            data: {
                action: 'wtai_reload_bulk_modal',
                bulk_type: bulk_type,
                wtai_nonce: wtai_nonce,
                reset: reset,
                is_ko_only: is_ko_only,
                language: WTAI_CATEGORY_BULK_OBJ.currentLanguage,
                record_type: record_type
            },
            success: function (response) {
                var bulk_user_preference = response.bulk_user_preference;
                var default_template_ids = has_async_response_value( response.default_template_ids ) ? response.default_template_ids : {};
                var product_description_length = response.product_description_length;
                var product_excerpt_length = response.product_excerpt_length;

                // Refresh the updated text length in the modal.
                if( $('.wtai-bulk-generate-main-contents #wtai-category-description-length-min').length ){
                    $('.wtai-bulk-generate-main-contents #wtai-category-description-length-min').val(product_description_length.min);
                }
                if( $('.wtai-bulk-generate-main-contents #wtai-category-description-length-max').length ){
                    $('.wtai-bulk-generate-main-contents #wtai-category-description-length-max').val(product_description_length.max);
                }

                var has_tone_style_audience_combination = false;

                // Refresh selected tones in the modal.
                var selected_tones = bulk_user_preference.tones;
                var custom_tone_text = bulk_user_preference.custom_tone_text;                

                if( $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-tones-cb').length ){
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-cb').removeAttr('style');
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-cb').removeClass('warning');
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-tones-cb').removeClass('warning');
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-text').removeClass('warning');
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-cb-all').removeClass('warning');

                    if( custom_tone_text != '' ){
                        $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-tones-cb').prop('checked', false);

                        $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-cb').prop('checked', true);

                        $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-text').val(custom_tone_text).trigger('change');

                        $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-cb-all').prop('checked', false);
                    } else {
                        $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-tones-cb').each(function () {
                            if( selected_tones.includes( $(this).val() ) ){
                                $(this).prop('checked', true);
                            } else {
                                $(this).prop('checked', false);
                            }
                        });

                        $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-cb').prop('checked', false);
                        $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-text').val('').trigger('change');

                        // Handling check all for select all cb.
                        $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap').each(function(){
                            var allCheckedCount = $(this).find('.wtai-product-cb:checked:not(:disabled)').length;
                            var totalCount = $(this).find('.wtai-product-cb:not(:disabled)').length;

                            if( allCheckedCount == totalCount ){
                                $(this).find('.wtai-product-cb-all').prop('checked', true);
                            } else {
                                $(this).find('.wtai-product-cb-all').prop('checked', false);
                            }
                        });                    
                    }   
                    
                    has_tone_style_audience_combination = true;
                }      

                if( $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-tones-cb:checked').length ){
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-tones-cb').removeClass('warning');
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-cb').removeClass('warning');
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-text').removeClass('warning');
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-cb-all').removeClass('warning');

                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-tones-cb').removeAttr('style');
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-cb').removeAttr('style');
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-text').removeAttr('style');
                    $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-cb-all').removeAttr('style');
                }

                // Refresh selected styles in the modal.
                var selected_styles = bulk_user_preference.styles;
                var custom_style_text = bulk_user_preference.custom_style_text;

                if( $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-product-styles-cb').length ){
                    $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-product-styles-cb').removeClass('warning');
                    $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-cb').removeClass('warning');
                    $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-text').removeAttr('style');
                    $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-text').removeClass('warning');

                    if( custom_style_text != '' ){
                        $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-product-styles-cb').prop('checked', false);

                        $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-cb').prop('checked', true);

                        $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-text').val(custom_style_text).trigger('change');
                    } else {
                        $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-product-styles-cb').each(function () {
                            if( selected_styles == $(this).val() ){
                                $(this).prop('checked', true);
                            } else {
                                $(this).prop('checked', false);
                            }
                        });

                        $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-cb').prop('checked', false);
                        $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-text').val('').trigger('change');
                    }

                    has_tone_style_audience_combination = true;
                }

                // Refresh audiences.
                var selected_audiences = bulk_user_preference.audiences;

                if( $('.wtai-bulk-generate-main-contents .wtai-product-audiences-wrap .wtai-product-audiences-cb').length ){
                    $('.wtai-bulk-generate-main-contents .wtai-product-audiences-wrap .wtai-product-audiences-cb').each(function () {
                        if( selected_audiences.includes( $(this).val() ) ){
                            $(this).prop('checked', true);
                        } else {
                            $(this).prop('checked', false);
                        }
                    });

                    // Handling check all for select all cb.
                    $('.wtai-bulk-generate-main-contents .wtai-product-audiences-wrap').each(function(){
                        var allCheckedCount = $(this).find('.wtai-product-cb:checked').length;
                        var totalCount = $(this).find('.wtai-product-cb').length;

                        if( allCheckedCount == totalCount ){
                            $(this).find('.wtai-product-cb-all').prop('checked', true);
                        } else {
                            $(this).find('.wtai-product-cb-all').prop('checked', false);
                        }
                    }); 

                    has_tone_style_audience_combination = true;
                }

                if( has_tone_style_audience_combination ){
                    set_disallowed_combinations_bulk();
                }

                // Refresh the auto transfer time.
                var auto_transfer_time = response.auto_transfer_time_label;
                if( $('.wtai-auto-transfer-note-time').length ){
                    $('.wtai-auto-transfer-note-time').html(auto_transfer_time);
                }                

                // Refresh number of cluster based pipeline.
                var no_of_clusters = bulk_user_preference.no_of_clusters;
                if( $('.wtai-bulk-generate-main-contents #wtai-no-cluster-based-pipeline-input').length ){
                    $('.wtai-bulk-generate-main-contents #wtai-no-cluster-based-pipeline-input').val(no_of_clusters);
                }

                // Refresh the auto optimize checkbox.
                var automatic_text_optimization = bulk_user_preference.automatic_text_optimization;               

                // Full automation.
                if( $('.wtai-bulk-generate-main-contents .wtai-automatic-text-optimization-options-wrap').length ){
                    $('.wtai-bulk-generate-main-contents .wtai-automatic-text-optimization-options-wrap').each(function(){
                        $(this).find('.wtai-automatic-text-optimization-option-cb').each(function(){
                            if( automatic_text_optimization == $(this).val() ){
                                $(this).prop('checked', true);
                            } else {
                                $(this).prop('checked', false);
                            }
                        });
                    });
                }

                // Bulk KO only
                if( $('.wtai-bulk-generate-main-contents .wtai-automatic-text-optimization-ko-only-options-wrap').length ){
                    $('.wtai-bulk-generate-main-contents .wtai-automatic-text-optimization-ko-only-options-wrap').each(function(){
                        $(this).find('.wtai-automatic-text-optimization-option-cb').each(function(){
                            if( automatic_text_optimization == $(this).val() ){
                                $(this).prop('checked', true);
                            } else {
                                $(this).prop('checked', false);
                            }
                        });
                    });
                }

                // Refresh rewrite fields.
                var product_rewrite_fields = bulk_user_preference.product_rewrite_fields;
                if( $('.wtai-bulk-generate-main-contents .wtai-bulk-keyword-rewrite-fields-wrap').length ){
                    $('.wtai-bulk-generate-main-contents .wtai-bulk-keyword-rewrite-fields-wrap').each(function(){
                        var hasCheckedRewriteFields = false;

                        $(this).find('.wtai-product-text-field-option-cb').each(function(){
                            if( $(this).is(':disabled') ){
                                $(this).prop('checked', false);
                            } else if( product_rewrite_fields.includes( $(this).val() ) ){
                                $(this).prop('checked', true);
                                hasCheckedRewriteFields = true;
                            } else {
                                $(this).prop('checked', false);
                            }
                        });

                        // Handling check all for select all cb.
                        var allCheckedCount = $(this).find('.wtai-product-text-field-option-cb:not(:disabled):checked').length;
                        var totalCount = $(this).find('.wtai-product-text-field-option-cb:not(:disabled)').length;

                        if( allCheckedCount == totalCount ){
                            $(this).find('.wtai-product-text-field-option-cb-all').prop('checked', true);
                        } else {
                            $(this).find('.wtai-product-text-field-option-cb-all').prop('checked', false);
                        }

                        if( ! hasCheckedRewriteFields ){
                            $(this).find('.wtai-product-text-field-option-cb:not(:disabled)').addClass('warning');
                            $(this).find('.wtai-product-text-field-option-cb-all').addClass('warning');
                        } else {
                            $(this).find('.wtai-product-text-field-option-cb:not(:disabled)').removeClass('warning');
                            $(this).find('.wtai-product-text-field-option-cb-all').removeClass('warning');
                        }
                    });
                }

                if( $('.wtai-tb-window-modal-generate .wtai-product-textfields-container').length ){
                    var eligible_text_fields = $('.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-cb').filter(function () {
                        return ! $(this).is(':disabled') && ! $(this).closest('label').hasClass('wtai-disabled-seo-field');
                    });

                    $('.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-cb').filter(function () {
                        return $(this).is(':disabled') || $(this).closest('label').hasClass('wtai-disabled-seo-field');
                    }).removeClass('warning').removeAttr('style');

                    if( eligible_text_fields.filter(':checked').length <= 0 ){
                        eligible_text_fields.addClass('warning');
                    } else {
                        eligible_text_fields.removeClass('warning');
                    }
                }

                // Refresh trigger actions        
                var trigger_actions = bulk_user_preference.trigger_actions;

                if( $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-content').length ){
                    $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-content').each(function(){
                        var tg_parent = $(this).closest('.wtai-bulk-trigger-actions-wrapper');

                        // Loop json object trigger_actions.
                        for( var tg_key in trigger_actions ){
                            var trigger_action = trigger_actions[tg_key];

                            var trigger_action_parts = trigger_action.split(':');
                            var trigger_action_value = trigger_action_parts[0];
                            var trigger_action_sub_value = trigger_action_parts[1];
                            
                            if( tg_parent.find( '.wtai-trigger-action-option-cb-' + tg_key ).length ){
                                var tg_input_parent = tg_parent.find( '.wtai-trigger-action-option-cb-' + tg_key ).closest('.wtai-trigger-action-options-wrap');

                                tg_parent.find( '.wtai-trigger-action-option-cb-' + tg_key ).each(function(){
                                    if( trigger_action_value == $(this).val() ){
                                        $(this).prop('checked', true);
                                    } else {
                                        $(this).prop('checked', false);
                                    }
                                });

                                if( 'ranking_position' == trigger_action_value ){
                                    tg_input_parent.find( '.wtai-trigger-action-rank-position-input' ).val( trigger_action_sub_value );
                                } else if( 'days' == trigger_action_value ){
                                    tg_input_parent.find( '.wtai-trigger-action-days-input' ).val( trigger_action_sub_value );
                                }

                                updateSelectedLevelTriggerAction( tg_key, tg_parent );
                            }
                        }

                        // Reset to default value unselected options.
                        //if( reset == 1 ){
                            if( tg_parent.find( '.wtai-trigger-action-option-cb').length ){
                                tg_parent.find( '.wtai-trigger-action-option-cb').each(function(){
                                    var tg_input_parent = $(this).closest('.wtai-trigger-action-options-wrap');

                                    // Reset unchecked option value.
                                    if( $(this).is(':checked') == false ){
                                        if( 'ranking_position' == $(this).val() ){
                                            tg_input_parent.find( '.wtai-trigger-action-rank-position-input' ).val( 10 );
                                        } else if( 'days' == $(this).val() ){
                                            tg_input_parent.find( '.wtai-trigger-action-days-input' ).val( 30 );
                                        }
                                    }
                                });
                            }                           
                        //}

                        // Ensure that the first tab is active.
                        tg_parent.find( '.wtai-tab-link-list-wrapper .wtai-tab-link-item-low-low_mid' ).trigger('click');
                    });
                }

                // Selected search intents.
                var selected_search_intents = bulk_user_preference.search_intent;
                if( $('.wtai-bulk-generate-main-contents .wtai-bulk-keyword-search-intent-option-list .wtai-bulk-keyword-search-intent-option-item').length ){
                    $('.wtai-bulk-generate-main-contents .wtai-bulk-keyword-search-intent-option-list .wtai-bulk-keyword-search-intent-option-item').each(function(){
                        if( selected_search_intents.includes( $(this).attr('data-id') ) ){
                            $(this).addClass('wtai-active');
                            $(this).find('.wtai-bulk-keyword-search-intent-cb').prop('checked', true);
                        } else {
                            $(this).removeClass('wtai-active');
                            $(this).find('.wtai-bulk-keyword-search-intent-cb').prop('checked', false);
                        }
                    });
                }                   

                var product_research_enabled = response.product_research_enabled;
                if( $('.wtai-bulk-generate-main-contents .wtai-product-research-enabled-bulk').length ){
                    $('.wtai-bulk-generate-main-contents .wtai-product-research-enabled-bulk').each(function(){
                        if( product_research_enabled == 'yes' ){
                            $(this).prop('checked', true);
                        } else {
                            $(this).prop('checked', false);
                        }
                    });
                }

                // Set product image checked state.
                var include_featured_image = response.include_featured_image;

                if( $('.wtai-bulk-generate-main-contents .wtai-product-attr-wrap-category-image').length > 0 ){
                    $('.wtai-bulk-generate-main-contents .wtai-product-attr-wrap-category-image').each(function(){
                        if ( 'no' == include_featured_image ) {
                            $(this).find('.wtai-product-attr-cb').prop('checked', false);
                        } else {
                            $(this).find('.wtai-product-attr-cb').prop('checked', true);
                        }
                    });

                    maybe_display_featured_image_tooltip(false);
                }

                // Refresh text fields.
                if( reset == 1 ){
                    $('.wtai-bulk-generate-main-contents .wtai-product-textfields-container .wtai-product-attr-item').each(function () {
                        var cb = $(this).find('.wtai-product-attr-cb');
                        var is_disabled_seo_field = cb.closest('label').hasClass('wtai-disabled-seo-field');
                        var parent_wrapper = $(this).closest('.wtai-bulk-generate-main-contents');
                        var cb_value = cb.val();
                        // Skip auto-check when label is marked disabled for SEO.
                        if( ! is_disabled_seo_field ){
                            cb.prop('checked', true);
                        }
                        cb.removeAttr('style');
                        cb.removeClass('warning');
                        // Per-field template enable/disable.
                        if( $('.wtai-field-template-selection-bulk').length > 0 ){
                            if( is_disabled_seo_field ){
                                parent_wrapper.find('.wtai-field-template-selection-bulk-' + cb_value).prop('disabled', true);
                            } else {
                                parent_wrapper.find('.wtai-field-template-selection-bulk-' + cb_value).prop('disabled', ! cb.prop('checked'));
                            }
                        }
                    });

                    // Check-all should only consider fields that are not disabled-seo.
                    $('.wtai-bulk-generate-main-contents .wtai-product-textfields-container').each(function(){
                        var eligible_fields = $(this).find('.wtai-product-attr-cb').filter(function () {
                            return ! $(this).closest('label').hasClass('wtai-disabled-seo-field');
                        });
                        var all_checked_count = eligible_fields.filter(':checked').length;
                        var total_count = eligible_fields.length;
                        $(this).find('.wtai-product-cb-all').prop('checked', total_count > 0 && all_checked_count === total_count);
                    });
                }

                // Handling template selection.
                if( $('.wtai-bulk-generate-main-contents .wtai-field-template-selection-bulk').length > 0 ){
                    // Set disabled state for template selection.
                    $('.wtai-bulk-generate-main-contents .wtai-product-textfields-container .wtai-product-attr-item').each(function(){
                        var parent_wrapper = $(this).closest('.wtai-bulk-generate-main-contents');
                        var cb = $(this).find('.wtai-product-attr-cb');
                        var cb_value = cb.val();
                        var is_disabled_seo_field = cb.closest('label').hasClass('wtai-disabled-seo-field');
                        if( is_disabled_seo_field ){
                            parent_wrapper.find('.wtai-field-template-selection-bulk-' + cb_value).prop('disabled', true);
                        } else if( cb.prop('checked') == true ){
                            parent_wrapper.find('.wtai-field-template-selection-bulk-' + cb_value).prop('disabled', false);
                        } else {
                            parent_wrapper.find('.wtai-field-template-selection-bulk-' + cb_value).prop('disabled', true);
                        }
                    });
                    
                    // Handling for check all CB (ignore disabled-seo fields).
                    $('.wtai-bulk-generate-main-contents .wtai-product-textfields-container').each(function(){
                        var eligible_fields = $(this).find('.wtai-product-attr-cb').filter(function () {
                            return ! $(this).closest('label').hasClass('wtai-disabled-seo-field');
                        });
                        var all_checked_count = eligible_fields.filter(':checked').length;
                        var total_count = eligible_fields.length;
                        $(this).find('.wtai-product-cb-all').prop('checked', total_count > 0 && all_checked_count === total_count);
                    });

                    if ( typeof window.wtaiApplyBulkTemplateDefaults === 'function' ) {
                        window.wtaiApplyBulkTemplateDefaults(
                            default_template_ids,
                            $('.wtai-bulk-generate-main-contents'),
                            'category'
                        );
                    }
                }

                // Reset KO revert back to unchecked.
                $('.wtai-bulk-keyword-reset-ko-cb').prop('checked', false);

                // Reset no template warning proceed.
                $('.wtai-bulk-no-template-warning-wrap').attr('data-proceed', '0');
                $('.wtai-bulk-no-template-warning-wrap').hide();

                $('#TB_window').removeClass('wtai-tb-window-modal-generate-loading');

                if( reset == 1 ){
                    $('.wtai-bulk-restore-global-settings-cta').removeClass('wtai-restoring-global-settings');
                }

                if( $('.wtai-bulk-generate-main-contents #wtai-bulk-voice-type-radio-general-generate').length ){
                    $('.wtai-bulk-generate-main-contents #wtai-bulk-voice-type-radio-general-generate').each(function(){
                        $(this).trigger('click');
                    });
                }
                
                if( $('.wtai-bulk-generate-main-contents #wtai-bulk-voice-type-radio-general-full-automation').length ){
                    $('.wtai-bulk-generate-main-contents #wtai-bulk-voice-type-radio-general-full-automation').each(function(){
                        $(this).trigger('click');
                    });
                }

                // Reset voice style selection.
                $(document).trigger('wtaisetBulkTempToneStyleSelections');

                if( reset == 1 ){
                    $('.wtai-bulk-trained-ai-model-select').removeClass('wtai-error');
                }

                $('.wtai-global-loader').removeClass('wtai-is-active');
                $('.wtai-ai-logo').removeClass('wtai-hide');

                initializeGeneralTooltipBulk();
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    initializeGeneralTooltipBulk();
    function initializeGeneralTooltipBulk() {
        try {
            $('.wtai-product-tonestyles-container-bulk').each(function () {
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        //$(this).tooltipster('destroy');
                    }
                } catch( ttError ){
                    //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
                }  
                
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

                $(this).hover(function () {
                    $(this).attr("tooltip-data", $(this).attr("title"));
                    $(this).removeAttr("title");
                }, function () {
                    $(this).attr("title", $(this).attr("tooltip-data"));
                    $(this).removeAttr("tooltip-data");
                });

                //disable this by default
                $(this).tooltipster('disable');
            });
        }
        catch (err) {

        }

        try {
            $('.wtai-bulk-generate-type-wrap .wtai-cta-radio-label-rewrite').each(function () {
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        $(this).tooltipster('destroy');
                    }
                } catch( ttError ){
                    //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
                }  
                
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

                $(this).hover(function () {
                    $(this).attr("tooltip-data", $(this).attr("title"));
                    $(this).removeAttr("title");
                }, function () {
                    $(this).attr("title", $(this).attr("tooltip-data"));
                    $(this).removeAttr("tooltip-data");
                });

                //disable this by default
                $(this).tooltipster('disable');
            });
        }
        catch (err) {

        }

        try {
            $('.wtai-bulk-reference-product-wrapper').each(function () {
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        $(this).tooltipster('destroy');
                    }
                } catch( ttError ){
                    //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
                }  
                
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

                $(this).hover(function () {
                    $(this).attr("tooltip-data", $(this).attr("title"));
                    $(this).removeAttr("title");
                }, function () {
                    $(this).attr("title", $(this).attr("tooltip-data"));
                    $(this).removeAttr("tooltip-data");
                });

                //disable this by default
                $(this).tooltipster('disable');
            });
        }
        catch (err) {

        }

        try {
            $('.wtai-full-automation-action-input-optimize-keyword-wrap').each(function () {
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        $(this).tooltipster('destroy');
                    }
                } catch( ttError ){
                    //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
                }  
                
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

                $(this).tooltipster('content', WTAI_CATEGORY_BULK_OBJ.bulkKOFullAutomationDisabled);

                //disable this by default
                $(this).tooltipster('enable');
            });
        }
        catch (err) {

        }
    }

    $(document).on('click.wtai', '.wtai-bulk-generate-tab-link-item', function (e) {
        var tab_id = $(this).attr('data-id');

        $('.wtai-bulk-generate-tab-link-item').removeClass('wtai-active-tab');
        $('.wtai-bulk-generate-tab-content').removeClass('wtai-active-tab');

        $(this).addClass('wtai-active-tab');
        $('.wtai-bulk-generate-tab-content-' + tab_id).addClass('wtai-active-tab');
    });

    $(document).on('click.wtai', '#wtai-attention-ok-btn', function () {
        tb_remove();
    });

    function saveCategoryListCheckboxStates() {
        var checkboxStates = {};
        
        // Get existing selections from sessionStorage
        var existingSelections = {};
        try {
            var stored = sessionStorage.getItem('wtai_category_list_selections');
            if (stored) {
                existingSelections = JSON.parse(stored);
            }
        } catch (e) {
            console.warn('Error parsing existing selections:', e);
            existingSelections = {};
        }
        
        // Get all product IDs on current page (checked and unchecked)
        var currentPageIds = [];
        $('#the-list tr .wtai-cwe-selected').each(function() {
            var postID = $(this).attr('data-post-id');
            if (postID) {
                currentPageIds.push(postID);
                
                // Add checked items with image data
                if ($(this).is(':checked')) {
                    var $row = $(this).closest('tr');
                    var mainImageId = $row.attr('data-image-id');
                    
                    checkboxStates[postID] = {
                        checked: true,
                        mainImageId: mainImageId || null,
                    };
                }
            }
        });
        
        // Merge existing selections with current page selections
        var mergedSelections = Object.assign({}, existingSelections, checkboxStates);
        
        // Remove items that are on current page but unchecked
        currentPageIds.forEach(function(postID) {
            if (!checkboxStates[postID]) {
                delete mergedSelections[postID];
            }
        });
        
        // Save merged selections to sessionStorage
        sessionStorage.setItem('wtai_category_list_selections', JSON.stringify(mergedSelections));

        sessionStorage.setItem('wtai_selection_current_language', WTAI_CATEGORY_BULK_OBJ.currentLanguage);
        
        //console.log('mergedSelections:', mergedSelections);
        //console.log('Merged selections:', Object.keys(mergedSelections).length, 'total items');
    }

    function loadCategoryListCheckboxStates() {
        maybeClearCurrentLanguageFromStorage();

        var savedStates = sessionStorage.getItem('wtai_category_list_selections');

        if ( ! savedStates ) return;
        
        try {
            var checkboxStates = JSON.parse(savedStates);
            
            // Restore checkbox states
            $('#the-list tr .wtai-cwe-selected').each(function() {
                var $checkbox = $(this);
                var postID = $checkbox.attr('data-post-id');
                
                if (postID && checkboxStates.hasOwnProperty(postID)) {
                    $checkbox.prop('checked', true);
                }
            });

            // If all checkboxes are checked, check the "check all" checkbox.
            if( $('#the-list tr .wtai-cwe-selected:checked').length == $('#the-list tr .wtai-cwe-selected').length ){
                $('#cb-select-all-1').prop('checked', true);
            } else {
                $('#cb-select-all-1').prop('checked', false);
            }

            setTimeout(updateCategorySelectionCounter, 100);
            
        } catch (e) {
            console.error('Error loading product list checkbox states:', e);
        }
    }

    function clearCategoryListCheckboxStates() {
        sessionStorage.removeItem('wtai_category_list_selections');

        $('#the-list tr .wtai-cwe-selected').prop('checked', false);
        $('#cb-select-all-1').prop('checked', false);
    }

    // Handle "check all" checkbox changes
    $(document).on('change', '.wtai-list-table #cb-select-all-1', function() {
        // Save the state
        saveCategoryListCheckboxStates();

        setTimeout(updateCategorySelectionCounter, 100);
    });

    // Add event handler for checkbox changes
    $(document).on('change.wtai', '#the-list tr .wtai-cwe-selected', function() {
        saveCategoryListCheckboxStates();

        setTimeout(updateCategorySelectionCounter, 100);
    });

    // Load states when page loads
    // Small delay to ensure DOM is fully loaded
    setTimeout(function() {
        loadCategoryListCheckboxStates();
    }, 500);

    $(document).on('click', '#wtai-clear-product-selections', function( e ) {
        e.preventDefault();

        clearCategoryListCheckboxStates();

        // Reload the page.
        location.reload();
    });

    // Optional: Add a counter showing how many products are selected across all pages
    function updateCategorySelectionCounter() {
        var savedStates = sessionStorage.getItem('wtai_category_list_selections');
        if (!savedStates) {
            $('#wtai-selection-counter').html('');
            $('.wtai-selection-counter-wrap').hide();
            $(window).trigger('resize');
            return;
        }

        if (savedStates) {
            try {
                var checkboxStates = JSON.parse(savedStates);
                var totalSelected = Object.values(checkboxStates).filter(function (s) {
                    return s && s.checked === true;
                }).length;            

                var counterText = totalSelected <= 1 ? WTAI_CATEGORY_BULK_OBJ.bulkSelectionSingleCounterText : WTAI_CATEGORY_BULK_OBJ.bulkSelectionMultipleCounterText;
                counterText = counterText.replace('{WTAI_SELECTION_COUNT}', totalSelected);
                    
                if (totalSelected > 0) {
                    $('#wtai-selection-counter').html(counterText);
                    $('.wtai-selection-counter-wrap').show();
                } else {
                    $('#wtai-selection-counter').html('');
                    $('.wtai-selection-counter-wrap').hide();
                }

                $(window).trigger('resize');
            } catch (e) {
                console.error('Error updating selection counter:', e);
            }
        }
    }  

    function maybeClearCurrentLanguageFromStorage() {
        var currentLanguage = sessionStorage.getItem('wtai_selection_current_language');

        if (currentLanguage !== WTAI_CATEGORY_BULK_OBJ.currentLanguage) {
            sessionStorage.removeItem('wtai_selection_current_language');
            clearCategoryListCheckboxStates();
            //console.log('Language switcher clicked, cleared selections');
        }
    }

    function getSelectedCategoriesImageDataFromStorage() {
        try {
            var stored = sessionStorage.getItem('wtai_category_list_selections');
            if (stored) {
                var selections = JSON.parse(stored);
                var imageData = {};
                
                Object.keys(selections).forEach(function(postID) {
                    var selection = selections[postID];
                    if (selection.checked) {
                        imageData[postID] = {
                            mainImageId: selection.mainImageId,
                        };
                    }
                });
                
                return imageData;
            }
        } catch (e) {
            console.warn('Error getting image data:', e);
        }
        
        return {};
    }

    $(window).bind('tb_unload', function () {
        maybe_display_featured_image_tooltip(false);

        // Reset bulk generate tab options.
        resetBulkTabOptions();

        // Reset template selections.
        $('.wtai-field-template-selection-bulk').each(function() {
            var default_template_id = $(this).attr('data-default-template-id') || '0';
            window.wtaiApplyTemplateSelectionValue($(this), [ default_template_id ]);
        });

        // Clear bulk request id
        $('.wtai-bulk-request-id').val('');

        // Close all tooltip instances - both within modal and globally
        try {
            // Close tooltips within the modal window
            $('#TB_window .wtai-bulk-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').each(function() {
                if ($(this).hasClass('tooltipstered')) {
                    $(this).tooltipster('close');
                }
            });
            
            // Also close any tooltips that might be open globally
            $('.wtai-bulk-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').each(function() {
                if ($(this).hasClass('tooltipstered')) {
                    $(this).tooltipster('close');
                }
            });
            
            // Close any open tooltipster instances (catch-all)
            $('.tooltipstered').each(function() {
                if ($(this).data('tooltipster')) {
                    $(this).tooltipster('close');
                }
            });
        } catch (e) {
            // Tooltipster not initialized yet
        }      

        // Remove focus from close button
        setTimeout(function() {
            $('#TB_closeWindowButton').blur();
        }, 50);

        // Remove reset brand voice.
        //$(document).trigger('wtaiResetBulkVoiceStyle');
    });

    // Listen for Thickbox unload event
    $(document).on('tb_unload.wtai', function() {
        // Get the Thickbox window
        var $tbWindow = $('#TB_window');
        
        // Check if it's our specific modal by ID or content
        if ( $tbWindow.hasClass('wtai-tb-window-modal-generate') ) {
            // For multiple selectize instances
            $('select.wtai-bulk-custom-style-ref-product-select-full-automation').each(function() {
                if (this.selectize) {
                    this.selectize.clear();
                }
            });

            if( $('.wtai-full-automation-actions-item-transfer').hasClass('wtai-disabled') == false ){
                $('.wtai-full-automation-actions-item-transfer').addClass('wtai-action-active');
                $('.wtai-full-automation-transfer-checkbox').prop('checked', true);
                $('.wtai-auto-transfer-note-wrap').show();
            }    

            // Revert back generate type to "generate"
            $('.wtai-bulk-generate-type-wrap').find('.wtai-cta-bulk-generate-type').each(function(){
                if( $(this).val() == 'rewrite' ){
                    $(this).prop('checked', false);
                } else {
                    $(this).prop('checked', true);
                }
            });

            $('.wtai-bulk-custom-style-ref-prod').prop('disabled', false).prop('checked', false).trigger('change');

            $('.wtai-bulk-custom-style-ref-prod').prop('disabled', false);
            $('.wtai-bulk-reference-product-wrapper').removeClass('disabled');

            setTimeout(function () {
                try {
                    if ($('.wtai-bulk-reference-product-wrapper').hasClass('tooltipstered')) {
                        $('.wtai-bulk-reference-product-wrapper').each(function () {
                            $(this).tooltipster('disable');
                        });
                    }
                }
                catch (err) {
                }
            }, 300);

            $('.wtai-footer-modal-generate .wtai-generate-bulk-txt-btn').text(WTAI_CATEGORY_BULK_OBJ.generateCTAText);

            // Reset the trigger actions.

            // Reset KO revert back to unchecked.
            $('.wtai-bulk-keyword-reset-ko-cb').prop('checked', false);

            // Reset no template warning proceed.
            $('.wtai-bulk-no-template-warning-wrap').attr('data-proceed', '0');
            $('.wtai-bulk-no-template-warning-wrap').hide();
        }
    });

    function resetBulkTabOptions() {
        $('.wtai-bulk-generate-tab-link-item').removeClass('wtai-active-tab');
        $('.wtai-bulk-generate-tab-link-item').first().addClass('wtai-active-tab');

        $('.wtai-bulk-generate-tab-content').removeClass('wtai-active-tab');
        $('.wtai-bulk-generate-tab-content').first().addClass('wtai-active-tab');
    }

    $(document).on('click.wtai', '#TB_window.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-item .wtai-product-attr-cb', function () {
        bulkGenerateSaveTextFieldUserpreference();
    });

    $(document).on('click.wtai', '.wtai-product-cb-all', function () {
        if ($(this).closest('.wtai-product-all-trigger').hasClass('wtai-product-textfield-wrap')) {
            setTimeout(function () {
                bulkGenerateSaveTextFieldUserpreference();
            }, 300);
        }
    });

    function bulkGenerateSaveTextFieldUserpreference() {        
        var fields = [];
        var selectedTextFields = [];
        $('#TB_window.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-item').each(function () {
            var cb = $(this).find('.wtai-product-attr-cb');
            var cb_val = cb.val();
            var disable_template = false;
            if (cb.is(':checked') == true) {
                fields.push(cb.val());

                if( cb_val != 'alt_text' ){
                    selectedTextFields.push(cb_val);
                }
            } else {
                disable_template = true;
            }

            if( $('.wtai-field-template-selection-bulk-' + cb_val).length > 0 ){
                if( disable_template ){
                    $('.wtai-field-template-selection-bulk-' + cb_val).prop('disabled', true);

                    // Reset the value to "No template"
                    //$('.wtai-field-template-selection-bulk-' + cb_val).val(0);
                } else {
                    $('.wtai-field-template-selection-bulk-' + cb_val).prop('disabled', false);
                }
            }
        });

        if( $('#TB_window.wtai-tb-window-modal-generate').hasClass('wtai-modal-bulk_full_automation') || $('#TB_window.wtai-tb-window-modal-generate').hasClass('wtai-modal-bulk_generate_rewrite') ){
            // Check if no text fields are selected
            if( selectedTextFields.length == 0 ){
                // Disable the alt text field
                $('#TB_window.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-item').find('.wtai-product-attr-cb[value="alt_text"]').prop('checked', false);
                $('#TB_window.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-item').find('.wtai-product-attr-cb[value="alt_text"]').prop('disabled', true);
            } else {
                // Enable the alt text field
                $('#TB_window.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-item').find('.wtai-product-attr-cb[value="alt_text"]').prop('disabled', false);
            }
        }

        WTAI_CATEGORY_BULK_OBJ.userGenerateTextFields = fields;

        if (bulkGenerateTextFieldSaveAJAX != null) {
            bulkGenerateTextFieldSaveAJAX.abort();
        }

        var wtai_nonce = get_wp_nonce();

        bulkGenerateTextFieldSaveAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
            data: {
                action: 'wtai_save_bulk_generate_text_field_user_preference',
                record_type: 'category',
                fields: fields.join(','),
                wtai_nonce: wtai_nonce
            },
            success: function () {

            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    $(document).on('click.wtai', '#TB_window.wtai-tb-window-modal-transfer .wtai-product-attr-container .wtai-product-attr-item', function () {
        save_transfer_fields_selected();
    });

    $(document).on('click.wtai', '#wtai-select-all-transfer', function () {
        setTimeout(function () {
            save_transfer_fields_selected();
        }, 300);
    });

    function save_transfer_fields_selected() {
        var fields = [];
        $('#TB_window.wtai-tb-window-modal-transfer .wtai-product-attr-container .wtai-product-attr-item').each(function () {
            var cb = $(this).find('.wtai-product-attr-cb');
            if (cb.is(':checked') == true) {
                fields.push(cb.val());
            }
        });

        if (bulkTransferTextFieldSaveAJAX != null) {
            bulkTransferTextFieldSaveAJAX.abort();
        }

        var wtai_nonce = get_wp_nonce();

        bulkTransferTextFieldSaveAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
            data: {
                action: 'wtai_save_bulk_transfer_text_field_user_preference',
                record_type: 'category',
                fields: fields.join(','),
                wtai_nonce: wtai_nonce
            },
            success: function () {

            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    window.wtaiBulkGenerate = function (element, event) {
        event.preventDefault();

        var event_btn = $(this);

        var parentModal = $(element).closest('.wtai-tb-window-modal-generate');

        var bulk_generate_type = parentModal.find('.wtai-generate-bulk-type-identifier').val();

        bulkTransferInitiatedAJAX = null;

        var post_ids = getSelectedRecordIdsFromStorage();
        var selectedProductsImageData = getSelectedCategoriesImageDataFromStorage();

        // Check if the number of products to generate is greater than the maximum limit.
        if (post_ids.length > WTAI_CATEGORY_BULK_OBJ.maxBulkProductsPerQueue) {
            parentModal.find('.wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');

            if ( $('.wtai-table-list-wrapper').find('#message').length > 0 ) {
                $('.wtai-table-list-wrapper').find('#message').remove();

                $(window).trigger('resize');
            }

            if( bulk_generate_type == 'bulk_full_automation' ){
                $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_CATEGORY_BULK_OBJ.maxBulkProductsMessage4 + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            }
            else{
                $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_CATEGORY_BULK_OBJ.maxBulkProductsMessage + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            }
            
            $('#wtai-preprocess-image-loader').hide();

            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');

            //from above
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');

            $('#TB_closeWindowButton').click();

            $(window).trigger('resize');

            return;
        }

        if (post_ids.length == 1) {
            parentModal.find('.wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');

            if ( $('.wtai-table-list-wrapper').find('#message').length > 0 ) {
                $('.wtai-table-list-wrapper').find('#message').remove();

                $(window).trigger('resize');
            }
            
            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_CATEGORY_BULK_OBJ.bulkOneItemOnlyError + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
            $('#wtai-preprocess-image-loader').hide();

            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');

            //from above
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');

            $('#TB_closeWindowButton').click();

            $(window).trigger('resize');

            return;
        }

        if (post_ids.length <= 0) {
            parentModal.find('.wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');

            if ( $('.wtai-table-list-wrapper').find('#message').length > 0 ) {
                $('.wtai-table-list-wrapper').find('#message').remove();

                $(window).trigger('resize');
            }
            
            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_CATEGORY_BULK_OBJ.selectProductFirstText + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
            $('#wtai-preprocess-image-loader').hide();

            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');

            //from above
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');

            $('#TB_closeWindowButton').click();

            $(window).trigger('resize');

            return;
        }

        if ($('.wtai-bulk-generate-error').length) {
            $('.wtai-bulk-generate-error').remove();

            // resize window.
            $(window).trigger('resize');
        }

        if ($('.wtai-rest-ping-error-notice-wrapper').length) {
            $('.wtai-rest-ping-error-notice-wrapper').remove();

            // resize window.
            $(window).trigger('resize');
        }

        $('#wtai-product-generate-completed-bulk').hide();

        event_btn.prop('disabled', true);

        var creditCountNeeded = parentModal.find('.wtai-generate-bulk-btn .wtai-credvalue').length > 0 ? parentModal.find('.wtai-generate-bulk-btn .wtai-credvalue').text() : 0;

        var queueAPI = 0;
        var bulkOneOnly = 0;
        if (post_ids.length == 1) {
            queueAPI = 1;
            bulkOneOnly = 1;
        }

        var includeRankedKeywords = '0';
        if (parentModal.find('#wtai-use-ranking-keywords').length > 0 && parentModal.find('#wtai-use-ranking-keywords').is(':checked')) {
            includeRankedKeywords = '1';
        }

        var specialInstructions = '';
        if (parentModal.find('.wtai-bulk-other-details').length && parentModal.find('.wtai-bulk-other-details').val().trim() != '') {
            specialInstructions = parentModal.find('.wtai-bulk-other-details').val();
        }

        var wtai_nonce = get_wp_nonce();

        $('.wtai-bulk-request-id').val('');

        var no_error = false;
        var date = new Date();
        var offset = date.getTimezoneOffset();
        var data = {
            browsertime: offset,
            action: 'wtai_generate_category_text',
            category_id: post_ids.join(','),
            save_generated: 1,
            queueAPI: queueAPI,
            bulkOneOnly: bulkOneOnly,
            creditCountNeeded: creditCountNeeded,
            doingBulkGeneration: '1',
            wtai_nonce: wtai_nonce,
            includeRankedKeywords: includeRankedKeywords,
            specialInstructions: specialInstructions,
            isSingleProduct: '0',
            bulk_generate_type: bulk_generate_type,
        };

        // Set auto transfer flag.
        var auto_transfer = 0;
        if ($('.wtai-tb-window-modal-generate .wtai-full-automation-transfer-checkbox:checked').length) {
            auto_transfer = 1;
        }

        data['auto_transfer'] = auto_transfer;

        var textfields = [];
        if ($('#TB_window').find('.wtai-product-textfields-container').length > 0) {
            var eligibleTextFieldCheckboxes = $('#TB_window').find('.wtai-product-textfields-container').find('.wtai-product-attr-cb').filter(function () {
                return ! $(this).is(':disabled') && ! $(this).closest('label').hasClass('wtai-disabled-seo-field');
            });

            $('#TB_window').find('.wtai-product-textfields-container').find('.wtai-product-attr-cb').each(function () {
                $(this).removeAttr('style');
            });

            if (eligibleTextFieldCheckboxes.filter(':checked').length > 0) {
                eligibleTextFieldCheckboxes.filter(':checked').each(function () {
                    textfields.push($(this).val());
                });
                data['fields'] = textfields.join(',');
            } else {
                eligibleTextFieldCheckboxes.each(function () {
                    if( $(this).val() != 'alt_text' ){
                        $(this).css('border', '1px solid red');
                    }
                });

                no_error = true;
            }
        }

        var includeFeaturedImage = 0;
        var productResearchEnabled = '';
        if ($('#TB_window').find('.wtai-product-attr-container').length > 0) {
            var attr = [];
            $('#TB_window').find('.wtai-product-attr-container').find('.wtai-product-attr-item').each(function () {
                if ($(this).find('.wtai-product-attr-cb').prop('checked')) {
                    if ($(this).find('.wtai-product-attr-cb').val() == 'wtai-featured-category-image') {
                        includeFeaturedImage = 1;
                    } else if ($(this).find('.wtai-product-attr-cb').val() == 'wtai-category-research-enabled') {
                        productResearchEnabled = 'yes';
                    }
                    else {
                        attr.push($(this).find('.wtai-product-attr-cb').val());
                    }
                }
            });

            data['attr_fields'] = attr.join(',');

            var final_attr = attr;
            // Remove wtai-product-research-enable from the array.
            final_attr = final_attr.filter(function(item) {
                return item !== 'wtai-product-research-enable';
            });
        }

        data['includeFeaturedImage'] = includeFeaturedImage;
        data['product_research_enabled'] = productResearchEnabled;

        var training_model_id = $('.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-select').val();
        var voice_type = $('.wtai-tb-window-modal-generate .wtai-bulk-voice-type-radio:checked').val();

        $('.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-select').removeClass('wtai-error');
        if( voice_type == 'trained-ai-model' && ( training_model_id == '' || training_model_id == '0' ) ){
            no_error = true;
            $('.wtai-tb-window-modal-generate .wtai-bulk-trained-ai-model-select').addClass('wtai-error');
        }

        data['training_model_id'] = training_model_id;

        if ($('#TB_window').find('.wtai-product-tones-wrap').length > 0 && voice_type == 'general' ) {
            if ($('#TB_window').find('.wtai-product-tones-wrap').find('.wtai-product-tones-cb:checked').length > 0) {
                $('#TB_window').find('.wtai-product-tones-wrap').find('.wtai-product-tones-cb').each(function () {
                    $(this).removeAttr('style');
                });
                var tones = [];
                $('#TB_window').find('.wtai-product-tones-wrap').find('.wtai-product-tones-cb:checked').each(function () {
                    tones.push($(this).val());
                });
                data['tones'] = tones.join(',');
            } else {
                var hasCustomTone = false;
                // Check if custom tone is selected.
                if ( $('#TB_window').find('.wtai-custom-tone-cb:checked').length > 0 ) {
                    data['tones'] = ''; // Pass an empty string to indicate that no tone is selected.

                    var customTone = $('#TB_window').find('#wtai-custom-tone-text').val().trim();
                    if ( customTone != '' ) {
                        data['customTone'] = customTone;
                        hasCustomTone = true;
                    }
                }

                if( ! hasCustomTone ){
                    if( $('#TB_window').find('.wtai-custom-tone-cb:checked').length > 0 ){
                        $('#TB_window').find('#wtai-custom-tone-text').css('border', '1px solid red');
                    } else {
                        $('#TB_window').find('.wtai-product-tones-wrap').find('.wtai-product-tones-cb').each(function () {
                            $(this).css('border', '1px solid red');
                        });

                        $('#TB_window').find('#wtai-custom-tone-text').removeAttr('style');
                    }
                    
                    no_error = true;
                }                
            }
        }

        if ($('#TB_window').find('.wtai-product-audiences-wrap').length > 0) {
            if ($('#TB_window').find('.wtai-product-audiences-wrap').find('.wtai-product-audiences-cb:checked').length > 0) {
                $('#TB_window').find('.wtai-product-audiences-wrap').find('.wtai-product-audiences-cb').each(function () {
                    $(this).removeAttr('style');
                });
                var audiences = [];
                $('#TB_window').find('.wtai-product-audiences-wrap').find('.wtai-product-audiences-cb:checked').each(function () {
                    audiences.push($(this).val());
                });
                data['audiences'] = audiences.join(',');
            }
        }

        if ($('#TB_window').find('.wtai-product-styles-wrap').length > 0 && voice_type == 'general' ) {
            if( $('#TB_window').find('.wtai-product-styles-wrap').find('.wtai-product-styles-cb:checked').length > 0 ){
                data['styles'] = $('#TB_window').find('.wtai-product-styles-wrap').find('.wtai-product-styles-cb:checked').val();
            }
            else {
                var hasCustomStyle = false;

                data['styles'] = ''; // Pass an empty string to indicate that no style is selected.

                // Check if custom tone is selected.
                if ( $('#TB_window').find('.wtai-custom-style-cb:checked').length > 0 ) {
                    var customStyle = $('#TB_window').find('#wtai-custom-style-text').val().trim();
                    if ( customStyle != '' ) {
                        data['customStyle'] = customStyle;
                        $('#TB_window').find('#wtai-custom-style-text').removeAttr('style');

                        hasCustomStyle = true;
                    } else {
                        $('#TB_window').find('#wtai-custom-style-text').css('border', '1px solid red');

                        no_error = true;
                    }
                }

                if( ! hasCustomStyle ){
                    if( $('#TB_window').find('.wtai-custom-style-cb:checked').length > 0 ){
                        $('#TB_window').find('#wtai-custom-style-text').css('border', '1px solid red');
                    } else {
                        $('#TB_window').find('.wtai-product-style-wrap').find('.wtai-product-style-cb').each(function () {
                            $(this).css('border', '1px solid red');
                        });

                        $('#TB_window').find('#wtai-custom-style-text').removeAttr('style');
                    }
                    
                    no_error = true;
                } 
            }
        }

        if ($('#TB_window').find('#wtai-category-description-length-min').length > 0) {
            data['category_description_length_min'] = $('#TB_window').find('#wtai-category-description-length-min').val();
        }

        if ($('#TB_window').find('#wtai-category-description-length-max').length > 0) {
            data['category_description_length_max'] = $('#TB_window').find('#wtai-category-description-length-max').val();
        }

        var process_featured_image = false;
        if( includeFeaturedImage == 1 || $('.wtai-tb-window-modal-generate #wtai-bulk-keyword-auto-optimize-cb').is(':checked') ){
            process_featured_image = true;
        }

        var templateFieldWithImage = WTAI_CATEGORY_BULK_OBJ.templateFieldWithImage;

        // Check if any of the fieldsToProcessSelected are in the templateFieldWithImage array
        var hasTemplateFieldWithImage = textfields.some(function(fieldText) {
            return templateFieldWithImage.includes(fieldText);
        });

        var altimages = [];

        data['rewriteText'] = '0'; // Default to 0 since this is no longer used.

        // Start: Automatic keyword optimization for bulk generation.
        var no_of_clusters = $('.wtai-tb-window-modal-generate #wtai-no-cluster-based-pipeline-input').val();
        var bulk_type = $('.wtai-tb-window-modal-generate .wtai-generate-bulk-type-identifier').val();

        var automatically_optimize_keywords = 0;
        $('.wtai-bulk-ko-note-description-txt').hide();
        $('.wtai-bulk-generate-note-description-txt').show();
        if ( 'bulk_full_automation' == bulk_type ) {
            automatically_optimize_keywords = 1;
            $('.wtai-bulk-ko-note-description-txt').show();
            $('.wtai-bulk-generate-note-description-txt').hide();
        }

        var search_intent = [];
        $('.wtai-tb-window-modal-generate .wtai-keyword-search-intent-cb:checked').each(function () {
            search_intent.push($(this).val());
        });

        var automatic_text_optimization = '';
        if ($('.wtai-tb-window-modal-generate .wtai-bulk-keyword-item-automatic-text-optimization-wrap .wtai-automatic-text-optimization-option-cb:checked').length) {
            automatic_text_optimization = $('.wtai-tb-window-modal-generate .wtai-bulk-keyword-item-automatic-text-optimization-wrap .wtai-automatic-text-optimization-option-cb:checked').val();
        }

        data['bulk_automatically_optimize_keywords'] = automatically_optimize_keywords;
        data['bulk_no_of_clusters'] = no_of_clusters;
        data['bulk_search_intent'] = search_intent.join(',');
        data['bulk_automatic_text_optimization'] = automatic_text_optimization;

        // END: Automatic keyword optimization for bulk generation.

        var ko_product_fields = [];
        $('.wtai-tb-window-modal-generate .wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb:checked').each(function(){
            ko_product_fields.push( $(this).val() );
        });

        var ko_triggers = [];

        // Build the trigger action loader.
        $('.wtai-tb-window-modal-generate .wtai-bulk-trigger-actions-content-wrapper .wtai-tab-content' ).each(function(){
            var level_key = $(this).attr('data-id');

            var trigger_action = $(this).find('.wtai-trigger-action-option-cb:checked').val();
            var trigger_action_value = 0;

            var ranking_position = $(this).find('.wtai-trigger-action-rank-position-input').val();
            var days = days = $(this).find('.wtai-trigger-action-days-input').val();
            if( trigger_action == 'none' ){
                trigger_action_value = 0;
            } else if( trigger_action == 'days' ){
                trigger_action_value = days;
            } else if( trigger_action == 'ranking_position' ){
                trigger_action_value = ranking_position;
            }

            ko_triggers.push({
                level: level_key,
                option: trigger_action,
                value: trigger_action_value,
                action: automatic_text_optimization,
                ranking_position: ranking_position,
                days: days,
                productFields: ko_product_fields.join(','),
            });

            if( ko_product_fields.length <= 0 ){
                no_error = true;
            }
        });

        data['ko_triggers'] = ko_triggers;

        // Set templateIds.
        var fieldTemplateIds = [];
        var selectedTemplateIds = [];
        var hasSelectedTemplateField = false;
        if ( $('.wtai-tb-window-modal-generate .wtai-field-template-selection-bulk').length > 0 ){
            $('.wtai-tb-window-modal-generate .wtai-field-template-selection-bulk').each(function(){
                var field_type = $(this).attr('data-type');
                var template_id = $(this).val();

                //console.log('field_type', field_type);

                if( $(this).prop('disabled') == false ){
                    fieldTemplateIds.push( { id: template_id, type: field_type } );

                    if( template_id != '' && template_id != '0' ){
                        selectedTemplateIds.push( template_id );                        
                    }

                    // Check if the field type is in the textfields array.
                    if( textfields.includes(field_type) ){
                        hasSelectedTemplateField = true;
                    }
                }                
            });
        }     

        data['templateIds'] = fieldTemplateIds;      

        $('#wtai-loader-estimated-time #wtai-preprocess-image-loader').remove();        

        if( textfields.length > 0 && hasSelectedTemplateField && selectedTemplateIds.length <= 0 && parentModal.find('.wtai-bulk-no-template-warning-wrap').attr('data-proceed') != '1' && ! no_error ){
            parentModal.find('.wtai-bulk-no-template-warning-wrap').show();
            return;
        }

        if (!no_error) {
            // Reset the featured image to only only include the featured image if the are no template fields and the alt text field is not selected.
            if( ( includeFeaturedImage == 1 && ! hasTemplateFieldWithImage ) || ( automatically_optimize_keywords == 1 && ! hasTemplateFieldWithImage ) ){
                altimages = [];
                
                // Get selected products with image data from sessionStorage                
                if (Object.keys(selectedProductsImageData).length > 0) {
                    Object.keys(selectedProductsImageData).forEach(function(productId) {
                        var imageData = selectedProductsImageData[productId];
                        var mainImageId = imageData.mainImageId;
                        
                        if (mainImageId && mainImageId !== '' && parseInt(mainImageId) != 0) {
                            altimages.push(mainImageId);
                        }
                    });
                }
            }

            var need_image_processing = 'no';
            if( altimages.length > 0 ){
                need_image_processing = 'yes';
            }

            data['needImageProcessing'] = need_image_processing;

            // Reset the preprocess image loader.
            $('#wtai-preprocess-image-loader').attr('data-altimages', '');
            $('#wtai-preprocess-image-loader').attr('data-post-ids', '');
            $('#wtai-preprocess-image-loader').attr('data-bulk-modal-type', '');
            $('#wtai-preprocess-image-loader').attr('data-include-featured-image', '');
            $('#wtai-preprocess-image-loader').attr('data-is-doing-ko-analysis', '');
            $('#wtai-preprocess-image-loader').attr('data-generate-only', '');
            $('#wtai-preprocess-image-loader').attr('data-batch-no', '');
            $('#wtai-preprocess-image-loader').attr('data-max-batch-no', 0);

            $('#wtai-preprocess-image-loader').hide();
            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');

            //from above
            $('.wtai-global-loader').addClass('wtai-is-active');
            $('.wtai-ai-logo').addClass('wtai-hide');

            $('#the-list').find('tr').each(function () {
                if ($(this).find('.wtai-cwe-selected').prop('checked')) {
                    $(this).find('.wtai-cwe-selected').prop('disabled', true);
                    $(this).addClass('wtai-processing');

                    // Hide current progress iin grid.
                    $(this).removeClass('wtai-ko-processing');
                    $(this).removeClass('wtai-ko-grid-status-failed');

                    $(this).find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-in-progress');
                    $(this).find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-failed');

                    $(this).find('.wtai-ko-grid-status-text').text('');
                }
            });

            $('#TB_closeWindowButton').click();

            restartPollBackgroundTimer();
            
            if( ( $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').length > 0 ) ){
                $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').remove();
            }

            var bulkInternalID = buildUniqueBulkInternalID();

            //lets load temp notif data
            if ( $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').length <= 0 ) {               
                //lets load a temp container
                loader_generate_temp_container(post_ids.length, post_ids, 'bulk_generate', automatically_optimize_keywords, bulkInternalID, auto_transfer);

                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-user-email', WTAI_CATEGORY_BULK_OBJ.userEmail);
            }

            bulkGenerateOngoing = true;
            bulkGenerateOngoingIDs = post_ids;

            // Reset enabled list.
            $('.wtai-list-table tr').removeClass('wtai-bulk-processed');            

            updateBulkProgressBarNoticeLabel();         

            $('.wtai-cwe-action-button-transfer').addClass('disabled_on_edit_button');
            
            bulkGenerateInitiatedAJAX = $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
                data: data,
                beforeSend: function () {
                    maybe_disable_bulk_actions('1');
                    $('#TB_closeWindowButton').click();
                },
                success: function (data) {
                    // Maybe reenable products?
                    $('#the-list').find('tr').each(function () {
                        if ($(this).find('.wtai-cwe-selected').prop('checked')) {
                            if( $(this).hasClass('wtai-processing-image-processing') ){
                                $(this).removeClass('wtai-processing-image-processing');
                            }                
                        }
                    });
                    
                    parentModal.find('.wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');

                    if (data.access) {
                        if (data.message) {
                            if (data.message == 'expire_token') {
                                if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                                    $('.wtai-table-list-wrapper').find('#message').remove();
                                }

                                $('<div id="message" class="error notice is-dismissible wtai-notice"><p>' + WTAI_CATEGORY_BULK_OBJ.expire_token + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
                            } else {
                                if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                                    $('.wtai-table-list-wrapper').find('#message').remove();
                                }
                                $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + data.message + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
                            }

                            $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').html('');
                            $('#wtai-loader-estimated-time').hide();
                            
                            maybeReenablePendingBulkIds([]);

                            if ($('.wtai-global-loader').hasClass('wtai-is-active')) {
                                $('.wtai-global-loader').removeClass('wtai-is-active');
                            }

                            // resize window.
                            $(window).trigger('resize');

                            $('.wtai-bulk-request-id').val('');
                        }
                        else {
                            var requestID = data.api_results.requestId;

                            $('.wtai-bulk-request-id').val(requestID);

                            if( $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).length > 0 ){
                                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-request-id', requestID);
                                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-user-email', WTAI_CATEGORY_BULK_OBJ.userEmail);
                            }

                            var progressbar_wrapper = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container-internal-' + bulkInternalID);

                            progressbar_wrapper.find('.wtai-bulk-generate-warning-text').hide();

                            if (typeof data.results.requestId !== 'undefined') {
                                var requestID = data.results.requestId;
                                var current_user_id = WTAI_CATEGORY_BULK_OBJ.current_user_id;
            
                                progressbar_wrapper.find('.wtai-bulk-generate-cancel').attr('data-request-id', requestID);
            
                                if ( post_ids.length > 2 ){
                                    progressbar_wrapper.find('.wtai-bulk-generate-cancel').removeClass('disabled');
                                } 
                                
                                progressbar_wrapper.find('.wtai-loading-header-number').show();
                            }

                            if (window.WTAStreamConnected == false) {
                                $(document).trigger('wtaiMaybeReconnectSignalR.wtai');
                            }

                            if (data.available_credit_label != '') {
                                $('.wtai-credit-available-wrap .wtai-credit-available').html(data.available_credit_label);
                            }
                        }
                    }
                    else {
                        var message = '<p>' + WTAI_CATEGORY_BULK_OBJ.access_denied + '</p>';

                        var class_name = 'error notice wtai-bulk-generate-error wtai-notice ';

                        if (message) {
                            $('<div id="message" class="' + class_name + ' is-dismissible">' + message + '</div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                        }

                        $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').html('');
                        $('#wtai-loader-estimated-time').hide();

                        maybeReenablePendingBulkIds([]);
                        
                        $('.wtai-bulk-request-id').val('');
                    }                   

                    bulkGenerateInitiatedAJAX = null;
                },
                error: handleAjaxError,
                complete: function() {
                    // Clear references
                    this.xhr = null;
                }
            });
        } else {
            bulkSetActiveValidateTab();          
        }
    };

    window.wtaiBulkKeywordAnalysis = function (element, event) {
        event.preventDefault();

        bulkTransferInitiatedAJAX = null;

        var parentModal = $('.wtai-tb-window-modal-keyword-analysis');

        var event_btn = $(this);
        var post_ids = getSelectedRecordIdsFromStorage();
        var selectedProductsImageData = getSelectedCategoriesImageDataFromStorage();
        
        // Check if the number of products to generate is greater than the maximum limit.
        if (post_ids.length > WTAI_CATEGORY_BULK_OBJ.maxBulkProductsPerQueue) {
            $('#wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');

            if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                $('.wtai-table-list-wrapper').find('#message').remove();

                $(window).trigger('resize');
            }
            
            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_CATEGORY_BULK_OBJ.maxBulkProductsMessage2 + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
            $('#wtai-preprocess-image-loader').hide();
            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');

            //from above
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');

            $('#TB_closeWindowButton').click();

            $(window).trigger('resize');

            return;
        }

        if (post_ids.length == 1) {
            parentModal.find('.wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');

            if ( $('.wtai-table-list-wrapper').find('#message').length > 0 ) {
                $('.wtai-table-list-wrapper').find('#message').remove();

                $(window).trigger('resize');
            }
            
            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_CATEGORY_BULK_OBJ.bulkOneItemOnlyError + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
            $('#wtai-preprocess-image-loader').hide();

            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');

            //from above
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');

            $('#TB_closeWindowButton').click();

            $(window).trigger('resize');

            return;
        }

        if (post_ids.length <= 0) {
            parentModal.find('.wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');

            if ( $('.wtai-table-list-wrapper').find('#message').length > 0 ) {
                $('.wtai-table-list-wrapper').find('#message').remove();

                $(window).trigger('resize');
            }
            
            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_CATEGORY_BULK_OBJ.selectProductFirstText + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
            $('#wtai-preprocess-image-loader').hide();

            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');

            //from above
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');

            $('#TB_closeWindowButton').click();

            $(window).trigger('resize');

            return;
        }

        if ($('.wtai-bulk-generate-error').length) {
            $('.wtai-bulk-generate-error').remove();

            // resize window.
            $(window).trigger('resize');
        }

        if ($('.wtai-rest-ping-error-notice-wrapper').length) {
            $('.wtai-rest-ping-error-notice-wrapper').remove();

            // resize window.
            $(window).trigger('resize');
        }

        $('#wtai-product-generate-completed-bulk').hide();

        event_btn.prop('disabled', true);

        var creditCountNeeded = $('#wtai-generate-bulk-btn .wtai-credvalue').text();

        var queueAPI = 0;
        var bulkOneOnly = 0;
        if (post_ids.length == 1) {
            queueAPI = 1;
            bulkOneOnly = 1;
        }

        var wtai_nonce = get_wp_nonce();

        $('.wtai-bulk-request-id').val('');

        var no_error = false;
        var date = new Date();
        var offset = date.getTimezoneOffset();
        var data = {
            browsertime: offset,
            action: 'wtai_generate_category_text',
            category_id: post_ids.join(','),
            save_generated: 1,
            queueAPI: queueAPI,
            bulkOneOnly: bulkOneOnly,
            creditCountNeeded: creditCountNeeded,
            doingBulkGeneration: '1',
            wtai_nonce: wtai_nonce,
            doKeywordOptimizationOnly: '1',
            isSingleProduct: '0',
            bulk_generate_type: 'bulk_keyword_analysis',
        };

        var altimages = [];
        if (Object.keys(selectedProductsImageData).length > 0) {
            Object.keys(selectedProductsImageData).forEach(function(productId) {
                var imageData = selectedProductsImageData[productId];
                var mainImageId = imageData.mainImageId;
                
                if (mainImageId && mainImageId !== '' && parseInt(mainImageId) != 0) {
                    altimages.push(mainImageId);
                }
            });
        }

        // Start: Automatic keyword optimization for bulk generation.
        var no_of_clusters = $('.wtai-tb-window-modal-generate #wtai-no-cluster-based-pipeline-input').val();

        var search_intent = [];
        $('.wtai-tb-window-modal-generate .wtai-keyword-search-intent-cb:checked').each(function () {
            search_intent.push($(this).val());
        });

        var automatic_text_optimization = '';
        if ($('.wtai-tb-window-modal-generate .wtai-bulk-keyword-item-automatic-text-optimization-wrap .wtai-automatic-text-optimization-option-cb:checked').length) {
            automatic_text_optimization = $('.wtai-tb-window-modal-generate .wtai-bulk-keyword-item-automatic-text-optimization-wrap .wtai-automatic-text-optimization-option-cb:checked').val();
        }

        data['bulk_automatically_optimize_keywords'] = 1; // because keyword opt only
        data['bulk_no_of_clusters'] = no_of_clusters;
        data['bulk_search_intent'] = search_intent.join(',');
        data['bulk_automatic_text_optimization'] = automatic_text_optimization;

        var ko_product_fields = [];
        if( $('.wtai-tb-window-modal-generate .wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb:checked').length > 0 ){
            $('.wtai-tb-window-modal-generate .wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb:checked').each(function(){
                ko_product_fields.push( $(this).val() );
            });
        } else {
            no_error = true;
        }

        var ko_triggers = [];

        // Build the trigger action loader.
        $('.wtai-tb-window-modal-generate .wtai-bulk-trigger-actions-content-wrapper .wtai-tab-content' ).each(function(){
            var level_key = $(this).attr('data-id');

            var trigger_action = $(this).find('.wtai-trigger-action-option-cb:checked').val();
            var trigger_action_value = 0;

            var ranking_position = $(this).find('.wtai-trigger-action-rank-position-input').val();
            var days = days = $(this).find('.wtai-trigger-action-days-input').val();
            if( trigger_action == 'none' ){
                trigger_action_value = 0;
            } else if( trigger_action == 'days' ){
                trigger_action_value = days;
            } else if( trigger_action == 'ranking_position' ){
                trigger_action_value = ranking_position;
            }

            ko_triggers.push({
                level: level_key,
                option: trigger_action,
                value: trigger_action_value,
                action: automatic_text_optimization,
                ranking_position: ranking_position,
                days: days,
                productFields: ko_product_fields.join(','),
            });
        });

        data['ko_triggers'] = ko_triggers;

        //console.log( 'bulk data ', data );

        // END: Automatic keyword optimization for bulk generation.

        //console.log('bulk payload KO ONLY: ', data);

        $('#wtai-loader-estimated-time #wtai-preprocess-image-loader').remove();        

        if (!no_error) {
            var need_image_processing = 'no';
            if( altimages.length > 0 ){
                need_image_processing = 'yes';
            }

            data['needImageProcessing'] = need_image_processing;

            $('#wtai-preprocess-image-loader').attr('data-altimages', '');
            $('#wtai-preprocess-image-loader').attr('data-post-ids', '');
            $('#wtai-preprocess-image-loader').attr('data-bulk-modal-type', '');
            $('#wtai-preprocess-image-loader').attr('data-include-featured-image', '');
            $('#wtai-preprocess-image-loader').attr('data-is-doing-ko-analysis', '');
            $('#wtai-preprocess-image-loader').attr('data-generate-only', '');
            $('#wtai-preprocess-image-loader').attr('data-batch-no', '');
            $('#wtai-preprocess-image-loader').attr('data-max-batch-no', 0);

            $('#wtai-preprocess-image-loader').hide();
            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');

            //from above
            $('.wtai-global-loader').addClass('wtai-is-active');
            $('.wtai-ai-logo').addClass('wtai-hide');

            $('#the-list').find('tr').each(function () {
                if ($(this).find('.wtai-cwe-selected').prop('checked')) {
                    $(this).find('.wtai-cwe-selected').prop('disabled', true);
                    $(this).addClass('wtai-processing');

                    // Hide current progress iin grid.
                    $(this).removeClass('wtai-ko-processing');
                    $(this).removeClass('wtai-ko-grid-status-failed');

                    $(this).find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-in-progress');
                    $(this).find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-failed');

                    $(this).find('.wtai-ko-grid-status-text').text('');
                }
            });

            $('#TB_closeWindowButton').click();

            restartPollBackgroundTimer();

            if( ( $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').length > 0 ) ){
                $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').remove();
            }

            var bulkInternalID = buildUniqueBulkInternalID();

            //lets load temp notif data
            if ($('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').length <= 0) {
                //lets load a temp container
                loader_generate_temp_container(post_ids.length, post_ids, 'bulk_ko_only', 1, bulkInternalID, 0);

                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-user-email', WTAI_CATEGORY_BULK_OBJ.userEmail);
            }

            bulkGenerateOngoing = true;
            bulkGenerateOngoingIDs = post_ids;
            
            updateBulkProgressBarNoticeLabel();

            $('.wtai-cwe-action-button-transfer').addClass('disabled_on_edit_button');

            bulkGenerateInitiatedAJAX = $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
                data: data,
                beforeSend: function () {
                    maybe_disable_bulk_actions('1');
                    $('#TB_closeWindowButton').click();
                },
                success: function (data) {                    
                    // Maybe reenable products?
                    $('#the-list').find('tr').each(function () {
                        if ($(this).find('.wtai-cwe-selected').prop('checked')) {
                            if( $(this).hasClass('wtai-processing-image-processing') ){
                                $(this).removeClass('wtai-processing-image-processing');
                            }                
                        }
                    });
                    
                    $('#wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');

                    if (data.access) {
                        if (data.message) {
                            if (data.message == 'expire_token') {
                                if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                                    $('.wtai-table-list-wrapper').find('#message').remove();
                                }
                                $('<div id="message" class="error notice wtai-notice is-dismissible"><p>' + WTAI_CATEGORY_BULK_OBJ.expire_token + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
                            } else {
                                if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                                    $('.wtai-table-list-wrapper').find('#message').remove();
                                }
                                $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + data.message + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
                            }

                            $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').html('');
                            $('#wtai-loader-estimated-time').hide();
                            maybeReenablePendingBulkIds([]);

                            //from above
                            $('.wtai-global-loader').removeClass('wtai-is-active');
                            $('.wtai-ai-logo').removeClass('wtai-hide');

                            // resize window.
                            $(window).trigger('resize');

                            $('.wtai-bulk-request-id').val('');
                        }
                        else {
                            var requestID = data.api_results.requestId;

                            $('.wtai-bulk-request-id').val(requestID);

                            if( $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).length > 0 ){
                                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-request-id', requestID);
                                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-user-email', WTAI_CATEGORY_BULK_OBJ.userEmail);
                            }

                            var progressbar_wrapper = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container-internal-' + bulkInternalID);
                            progressbar_wrapper.find('.wtai-bulk-generate-warning-text').hide();

                            if (typeof data.results.requestId !== 'undefined') {   
                                var requestID = data.results.requestId;
                                var current_user_id = WTAI_CATEGORY_BULK_OBJ.current_user_id;
            
                                progressbar_wrapper.find('.wtai-bulk-generate-cancel').attr('data-request-id', requestID);
            
                                if ( post_ids.length > 2 ){
                                    progressbar_wrapper.find('.wtai-bulk-generate-cancel').removeClass('disabled');
                                }

                                progressbar_wrapper.find('.wtai-loading-header-number').show();
                            }

                            if (window.WTAStreamConnected == false) {
                                $(document).trigger('wtaiMaybeReconnectSignalR.wtai');
                            }

                            if (data.available_credit_label != '') {
                                $('.wtai-credit-available-wrap .wtai-credit-available').html(data.available_credit_label);
                            }
                        }
                    }
                    else {
                        var message = '<p>' + WTAI_CATEGORY_BULK_OBJ.access_denied + '</p>';

                        var class_name = 'error notice wtai-bulk-generate-error wtai-notice ';

                        if (message) {
                            $('<div id="message" class="' + class_name + ' is-dismissible">' + message + '</div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                        }

                        $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').html('');
                        $('#wtai-loader-estimated-time').hide();
                        maybeReenablePendingBulkIds([]);

                        //from above
                        $('.wtai-global-loader').removeClass('wtai-is-active');
                        $('.wtai-ai-logo').removeClass('wtai-hide');    

                        $('.wtai-bulk-request-id').val('');
                    }                   

                    bulkGenerateInitiatedAJAX = null;
                },
                error: handleAjaxError,
                complete: function() {
                    // Clear references
                    this.xhr = null;
                }
            });
        } else {
            bulkSetActiveValidateTab();
        }
    };

    window.wtaiBulkTransfer = function (element, event) {
        event.preventDefault();

        if ($('#TB_window').find('.button-primary').attr('id') == 'wtai-transfer-bulk-btn') {
            if (
                $('#TB_window')
                    .find('.wtai-product-attr-container .wtai-product-attr-item .wtai-product-attr-cb:not(:disabled):checked')
                    .length === 0
                ) {
                $('#TB_window')
                    .find('.wtai-product-attr-container .wtai-product-attr-item .wtai-product-attr-cb:not(:disabled)')
                    .css('border', '1px solid red');
            } else {
                $('.wtai-global-loader').addClass('wtai-is-active');
                $('.wtai-ai-logo').addClass('wtai-hide');

                //set it back to false since a new transfer is initiated
                bulkTransferCancelled = false;

                if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                    $('.wtai-table-list-wrapper').find('#message').remove();

                    $(window).trigger('resize');
                }

                $('#TB_window').find('.wtai-product-attr-container').find('.wtai-product-attr-item').find('.wtai-product-attr-cb').removeAttr('style');
                var attr = [];
                $('#TB_window').find('.wtai-product-attr-container').find('.wtai-product-attr-item').each(function () {
                    if ($(this).find('.wtai-product-attr-cb').prop('checked')) {
                        attr.push($(this).find('.wtai-product-attr-cb').val());
                    }
                });

                var post_ids = getSelectedRecordIdsFromStorage();

                // Check if the number of products to generate is greater than the maximum limit.
                if (post_ids.length > WTAI_CATEGORY_BULK_OBJ.maxBulkProductsPerQueue) {
                    if ( $('.wtai-table-list-wrapper').find('#message').length > 0 ) {
                        $('.wtai-table-list-wrapper').find('#message').remove();
                    }

                    $('<div id="message" class="wtai-bulk-transfer-error error notice wtai-notice is-dismissible"><p>' + WTAI_CATEGORY_BULK_OBJ.maxBulkProductsMessage3 + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
                    
                    //from above
                    $('.wtai-global-loader').removeClass('wtai-is-active');
                    $('.wtai-ai-logo').removeClass('wtai-hide');

                    $('#TB_closeWindowButton').click();

                    $(window).trigger('resize');

                    return;
                }

                if (post_ids.length == 1) {
                    if ( $('.wtai-table-list-wrapper').find('#message').length > 0 ) {
                        $('.wtai-table-list-wrapper').find('#message').remove();
                    }

                    $('<div id="message" class="wtai-bulk-transfer-error error notice wtai-notice is-dismissible"><p>' + WTAI_CATEGORY_BULK_OBJ.bulkOneItemOnlyError + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
                    
                    //from above
                    $('.wtai-global-loader').removeClass('wtai-is-active');
                    $('.wtai-ai-logo').removeClass('wtai-hide');

                    $('#TB_closeWindowButton').click();

                    $(window).trigger('resize');

                    return;
                }

                post_ids.forEach(function(postId) {                    
                    // Find the corresponding row in the DOM and update its state
                    var $row = $('#the-list').find('tr').has('.wtai-cwe-selected[data-post-id="' + postId + '"]');
                    if ($row.length) {
                        $row.find('.wtai-cwe-selected').prop('disabled', true);
                        $row.addClass('wtai-processing');
                        $row.addClass('wtai-processing-transfer');
                    }
                });

                $('#TB_window').find('#TB_closeWindowButton').click();

                var date = new Date();
                var offset = date.getTimezoneOffset();

                var hasDoneTransfer = false;
                if ($('.wtai-loading-estimate-time-container-user-' + WTAI_CATEGORY_BULK_OBJ.current_user_id + '.wtai-loading-estimate-time-container-transfer.wtai-done').length) {
                    hasDoneTransfer = true;
                }

                bulkTransferInitiatedAJAX = true;

                //process_bulk_transfer(offset, attr, post_ids.length);
                process_bulk_transfer_v2( attr, post_ids, 'new' );
            }
        }
    };

    function process_bulk_transfer_v2( attr, record_ids = [], action_type = 'new' ) {
        if (record_ids.length <= 0) {
            return;
        }        

        maybe_disable_bulk_actions('1');

        var wtai_nonce = get_wp_nonce();

        var batchSize = 10;

        var currentIndex = 0;

        var total = record_ids.length;

        if( ( $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').length > 0 ) ){
            $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').remove();
        }

        if ($('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').length <= 0) {
            //lets load a temp container
            loader_transfer_temp_container(total, record_ids, WTAI_CATEGORY_BULK_OBJ.userEmail);
        }

        var parentContainer = $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]');

        parentContainer.find('.wtai-action-bulk-transfer-cancel').addClass('disabled');

        $('.wtai-bulk-action-option-wrap #bulk-action-selector-top').prop('disabled', true);

        $('.wtai-bulk-bottom-info-wrap').show();

        updateBulkProgressBarNoticeLabel();     

        $('.wtai-cwe-action-button-transfer').addClass('disabled_on_edit_button');

        $('.wtai-bulk-request-id').val('');

        var batch_no = 0;
        function processNextBatch() {
            if (currentIndex >= record_ids.length) {
                // All batches processed
                return;
            }

            if ($('.wtai-bulk-transfer-error-notice').length) {
                $('.wtai-bulk-transfer-error-notice').remove();
            }

            if ($('.wtai-bulk-generate-error').length) {
                $('.wtai-bulk-generate-error').remove();
            }

            var batch = record_ids.slice(currentIndex, currentIndex + batchSize);
            currentIndex += batchSize;

            $('.wtai-global-loader').addClass('wtai-is-active');
            $('.wtai-ai-logo').addClass('wtai-hide');

            $('#wtai-transfer-bulk-btn').prop('disabled', true);

            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
                data: {
                    action: 'wtai_transfer_grid_text_category_v2',
                    record_ids: record_ids.join(','),
                    batch_record_ids: batch.join(','),
                    fields: attr.join(','),
                    isDoingBulkTransfer: '1',
                    wtai_nonce: wtai_nonce,
                    batch_no: batch_no,
                    action_type: action_type,
                },
                beforeSend: function () {
                },
                success: function (data) {
                    $('#wtai-transfer-bulk-btn').prop('disabled', false);

                    if (data.access) {
                        if (data.no_data_to_transfer == '1') {
                            $('.wtai-global-loader').removeClass('wtai-is-active');
                            $('.wtai-ai-logo').removeClass('wtai-hide');

                            var class_name = 'error notice wtai-bulk-transfer-error-notice wtai-notice ';
                            if (data.message != '') {
                                $('<div id="message" class="' + class_name + ' is-dismissible"><p>' + data.message + '</p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
                            }

                            // Loop through the batch record ids and disable the records.
                            $.each(data.record_ids, function(index, post_id){
                                $('#the-list').find('#wtai-table-list-' + post_id).find('.wtai-cwe-selected').prop('disabled', false);
                                $('#the-list').find('#wtai-table-list-' + post_id).removeClass('wtai-processing');
                                $('#the-list').find('#wtai-table-list-' + post_id).removeClass('wtai-processing-transfer');
                            });

                            $('#bulk-action-selector-top').prop('disabled', false);
                            $('.bulkactions .action').removeClass('disabled');

                            var parentContainer2 = $('.wtai-loading-estimate-time-container-transfer[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]');
                            if( parentContainer2.length > 0 ){
                                parentContainer2.remove();

                                // Count if job count is 0.
                                if( $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container').length <= 0 ) {
                                    $('#wtai-loader-estimated-time').hide();
                                }
                            }

                            $('.wtai-action-bulk-transfer').trigger('click');

                            $('.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');

                            $(window).trigger('resize');
                        }
                        else {
                            if (data.message) {
                                // Loop through the batch record ids and disable the records.
                                $.each(data.batch_record_ids, function(index, post_id){
                                    $('#the-list').find('#wtai-table-list-' + post_id).find('.wtai-cwe-selected').prop('disabled', false);
                                    $('#the-list').find('#wtai-table-list-' + post_id).removeClass('wtai-processing');
                                    $('#the-list').find('#wtai-table-list-' + post_id).removeClass('wtai-processing-transfer');
                                });
                            }
                            else {
                                if( data.bulk_transfer_type == 'manual' ){
                                    batch_no++;

                                    action_type = 'new';

                                    processNextBatch();
                                } else {
                                    if( parentContainer.length > 0 ){
                                        // We are doing background transfer.
                                        parentContainer.find('.wtai-action-bulk-transfer-cancel').attr('data-request-id', data.request_id);
                                    }

                                    $('.wtai-bulk-request-id').val(data.request_id);

                                    if (window.WTAStreamConnected == false) {
                                        $(document).trigger('wtaiMaybeReconnectSignalR.wtai');
                                    }
                                }                               
                            }                            
                        }
                    }
                    else {
                        var message = '<p>' + WTAI_CATEGORY_BULK_OBJ.access_denied + '</p>';
                        var class_name = 'error notice wtai-notice ';
                        if (message) {
                            $('<div id="message" class="' + class_name + ' is-dismissible">' + message + '</div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                        }

                        $('.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');

                        $('.wtai-global-loader').removeClass('wtai-is-active');
                        $('.wtai-ai-logo').removeClass('wtai-hide');

                        $(window).trigger('resize');
                    }   
                    
                    if( record_ids.length <= 1 ){
                        $('.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');
                    }
                },
                error: function ( jqXHR, textStatus, errorThrown ) {
                    // Handle error and proceed with next batch
                    //console.log('Error processing batch starting at index ' + (currentIndex - batchSize));
                    //processNextBatch();
                    handleAjaxError(jqXHR, textStatus, errorThrown);
                },
                complete: function() {
                    // Clear references
                    this.xhr = null;
                }
            });
        }

        // Start processing the first batch
        processNextBatch();
    }

    function loader_transfer_temp_container(total, postIDs, userEmail) {
        var tempHtml = WTAI_CATEGORY_BULK_OBJ.transfer_temp_html;

        var startCount = total - postIDs.length;

        tempHtml = tempHtml.replace('{{startProductCount}}', startCount);
        tempHtml = tempHtml.replace('{{endProductCount}}', total);
        tempHtml = tempHtml.replace('{{dataProductIDs}}', postIDs.join(','));
        tempHtml = tempHtml.replace('{{userEmail}}', userEmail);

        var progressText = WTAI_CATEGORY_BULK_OBJ.preparingTransferText;
        if( total == 1 ){
            progressText = WTAI_CATEGORY_BULK_OBJ.transferringTextLabel;
        }

        tempHtml = tempHtml.replace('{{progressText}}', progressText);

        //display temp bulk
        if ($('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').length) {
            $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').append(tempHtml);
        }
        else {
            $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper').append('<div class="wtai-job-list-wrapper">' + tempHtml + '</div>');
        }

        $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-done');
        $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').addClass('wtai-ongoing');
        $('#wtai-loader-estimated-time .wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_CATEGORY_BULK_OBJ.bulkGeneratempOngoingText);

        $('#wtai-loader-estimated-time .wtai-bulk-minimized-wrapper').addClass('hidden');
        $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper').removeClass('hidden');

        if( total == 1 ){
            $('.wtai-bulk-transfer-warning-text.wtai-bulk-transfer-warning-text-1').hide();
            $('.wtai-bulk-transfer-warning-text.wtai-bulk-transfer-warning-text-2').show();
        } else {
            $('.wtai-bulk-transfer-warning-text.wtai-bulk-transfer-warning-text-1').show();
            $('.wtai-bulk-transfer-warning-text.wtai-bulk-transfer-warning-text-2').hide();
        }

        $('#wtai-loader-estimated-time').show();

        if ($('.wtai-loading-estimate-time-container-temp').length > 0) {
            $('.wtai-loading-estimate-time-container-temp').removeClass('wtai-loading-estimate-time-container-temp');
        }

        handleLoaderNotifShowDisplay();
    }

    function restartPollBackgroundTimer() {
        if (reloadDataAJAX != null) {
            reloadDataAJAX.abort();
        }

        if (bulkGenerateAJAX != null) {
            bulkGenerateAJAX.abort();
        }

        bulkCloseInitiated = true;
    }

    function loader_generate_temp_container(total, postIDs, bulk_modal_type, automatically_optimize_keywords, uniqueID = '', auto_transfer = 0) {
        var tempHtml = WTAI_CATEGORY_BULK_OBJ.generate_temp_html;
        tempHtml = tempHtml.replace('{{startProductCount}}', 0);
        tempHtml = tempHtml.replace('{{endProductCount}}', total);
        tempHtml = tempHtml.replace('{{dataProductIDs}}', postIDs.join(','));
        tempHtml = tempHtml.replace('{{WTAI_INTERNAL_ID}}', uniqueID);

        //display temp bulk
        if ($('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').length) {
            $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').append(tempHtml);
        }
        else {
            $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper').append('<div class="wtai-job-list-wrapper">' + tempHtml + '</div>');
        }

        var wrapper = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container-internal-' + uniqueID);

        if( bulk_modal_type == 'bulk_ko_only' ){
            wrapper.find('.wtai-generate-headline-progress-txt').html(WTAI_CATEGORY_BULK_OBJ.preparingKOText);

            wrapper.addClass('wtai-bulk-has-ko');

            $('.wtai-bulk-ko-note-description-txt').show();
            $('.wtai-bulk-generate-note-description-txt').hide();
        } else {
            wrapper.addClass('wtai-bulk-has-generate');

            if( auto_transfer == 1 ){
                wrapper.find('.wtai-generate-headline-progress-txt').html(WTAI_CATEGORY_BULK_OBJ.preparingFullAutomationText);

                $('.wtai-bulk-ko-note-description-txt').show();
                $('.wtai-bulk-generate-note-description-txt').hide();

                wrapper.addClass('wtai-bulk-has-ko');
            } else {
                wrapper.find('.wtai-generate-headline-progress-txt').html(WTAI_CATEGORY_BULK_OBJ.preparingGenerationText);

                $('.wtai-bulk-ko-note-description-txt').hide();
                $('.wtai-bulk-generate-note-description-txt').show();
            }
        }

        $('#wtai-loader-estimated-time .wtai-generate-headline-progress-txt').attr('data-auto-transfer', auto_transfer);

        wrapper.find('.wtai-bulk-generate-warning-text').show();

        $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-done');
        $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').addClass('wtai-ongoing');
        $('#wtai-loader-estimated-time .wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_CATEGORY_BULK_OBJ.bulkGeneratempOngoingText);

        $('#wtai-loader-estimated-time .wtai-bulk-minimized-wrapper').addClass('hidden');
        $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper').removeClass('hidden');

        $('#wtai-loader-estimated-time').show();

        wrapper.find('.wtai-loading-header-number').hide();

        if ($('.wtai-loading-estimate-time-container-temp').length > 0) {
            $('.wtai-loading-estimate-time-container-temp').removeClass('wtai-loading-estimate-time-container-temp');
        }

        handleLoaderNotifShowDisplay();
    }

    function handleLoaderNotifShowDisplay() {
        shouldHideGenerateLoader();
    }

    function shouldHideGenerateLoader( force = false ) {
        var preprocessImageLoader = $('#wtai-loader-estimated-time').find('#wtai-preprocess-image-loader');
        var confirmationProceedImageLoader = $('#wtai-loader-estimated-time').find('#wtai-confirmation-proceed-image-loader');
        var pagegenerateall = $('.wtai-page-generate-all').hasClass('wtai-generating');
        if (preprocessImageLoader.length > 0 || confirmationProceedImageLoader.length > 0) {
            if (pagegenerateall) {
                $('#wtai-loader-estimated-time').find('.wtai-bulk-popup-wrapper').addClass('hidden');
                $('#wtai-loader-estimated-time').addClass('no-pad-top');
            }

            if ($('.wtai-loading-estimate-time-container').length <= 0) {
                $('#wtai-loader-estimated-time').hide();
            }
            if ($('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').html().trim() == '') {
                $('#wtai-loader-estimated-time').hide();
            }
        } else {
            if ($('.wtai-loading-estimate-time-container').length <= 0) {
                $('#wtai-loader-estimated-time').hide();
            }
            if ($('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').html().trim() == '') {
                $('#wtai-loader-estimated-time').hide();
            }

            if( force == true ){
                $('#wtai-loader-estimated-time').hide();
            }
        }
    }

    // Update the bulk progress bar notice label.
    function updateBulkProgressBarNoticeLabel(){
        var transfer_jobs_count = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container-transfer').length;
        var generate_jobs_count = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container-generate').length;
        var ko_jobs_count = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container-generate.wtai-bulk-has-ko').length;
        var total_jobs = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container').length;
        var completed_jobs_count = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container.wtai-done').length;

        $('.wtai-bulk-bottom-info-wrap').show();

        if( ko_jobs_count > 0 ){
            $('.wtai-bulk-bottom-info-wrap .wtai-bulk-generate-note-description-txt').hide();
            $('.wtai-bulk-bottom-info-wrap .wtai-bulk-ko-note-description-txt').show();
        } else {
            $('.wtai-bulk-bottom-info-wrap .wtai-bulk-generate-note-description-txt').show();
            $('.wtai-bulk-bottom-info-wrap .wtai-bulk-ko-note-description-txt').hide();
        }

        // Get all failed jobs.
        var failed_jobs_count = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container.wtai-failed').length;

        if( failed_jobs_count == total_jobs || completed_jobs_count == total_jobs ){
            $('.wtai-bulk-bottom-info-wrap').hide();
        } else {
            $('.wtai-bulk-bottom-info-wrap').show();
        }
    }

    function maybe_disable_bulk_actions(disable_transfer_feature = '1') {
        $('#bulk-action-selector-top').prop('disabled', true);
        $('.bulkactions .action').addClass('disabled'); //added

        $('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
        $('.wtai-cwe-action-button.transfer').addClass('wtai-disabled-button');
        $('.wtai-bulkactions-wrap #doaction').addClass('disabled');
        $('.wtai-bulkactions-wrap .wtai-bulk-generate-action').addClass('disabled');

        if (disable_transfer_feature == '1') {
            $('button.transfer_feature').addClass('wtai-disabled-button');
        }
    }

    function does_user_have_ongoing_jobs() {
        var userHasOngoingJobs = false;
        var currentUserId = WTAI_CATEGORY_BULK_OBJ.current_user_id;
        if ($('.wtai-loading-estimate-time-container-user-' + currentUserId + '.wtai-ongoing').length > 0) {
            userHasOngoingJobs = true;
        }

        return userHasOngoingJobs;
    }

    function maybeReenablePendingBulkIds(pendingPostIds, force = false) {
        if (does_user_have_ongoing_jobs() && !force) {
            return;//bypass enable of generate or transfer buttons
        }

        if (pendingPostIds != null && pendingPostIds.length > 0) {
            $('#the-list tr').each(function () {
                var postID = $(this).attr('data-id');

                if (pendingPostIds.includes(postID)) {
                    $(this).find('.wtai-cwe-selected').prop('checked', false);
                    $(this).find('.wtai-cwe-selected').prop('disabled', true);
                    $(this).find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
                    $(this).find('.wtai-cwe-action-button.transfer').addClass('wtai-disabled-button');
                    $(this).find('button.transfer_feature').removeClass('wtai-disabled-button');
                    $(this).addClass('wtai-processing');
                    $(this).addClass('wtai-processing-transfer');

                    //maybe handle if it is for transfer then we should add class processing to it
                }
                else {
                    $(this).find('.wtai-cwe-selected').prop('disabled', false);
                    $(this).find('.wtai-cwe-action-button.generate').removeClass('wtai-disabled-button');
                    $(this).find('.wtai-cwe-action-button.transfer').removeClass('wtai-disabled-button');
                    $(this).find('button.transfer_feature').removeClass('wtai-disabled-button');
                    $(this).removeClass('wtai-processing');
                    $(this).removeClass('wtai-processing-transfer');
                }
            });

            $('.wp-list-table').attr('data-bulk-ids', pendingPostIds.join(','));
        }
        else {
            //enable bulk actions
            //remove disabled bulk buttons
            $('#bulk-action-selector-top').prop('disabled', false);
            $('.bulkactions .action').removeClass('disabled'); //added

            $('.wtai-bulkactions-wrap #doaction').removeClass('disabled');
            $('.wtai-bulkactions-wrap .wtai-bulk-generate-action').removeClass('disabled');

            $('#the-list tr').each(function () {
                if ($(this).hasClass('wtai-processing') || $(this).hasClass('wtai-processing-transfer') || $(this).hasClass('wtai-ko-processing')) {
                    $(this).find('.wtai-cwe-selected').prop('disabled', false);

                    $(this).find('.wtai-cwe-action-button.generate').removeClass('wtai-disabled-button');
                    $(this).find('.wtai-cwe-action-button.transfer').removeClass('wtai-disabled-button');
                    $(this).find('button.transfer_feature').removeClass('wtai-disabled-button');

                    $(this).removeClass('wtai-processing');
                    $(this).removeClass('wtai-processing-transfer');
                    $(this).removeClass('wtai-ko-processing');

                    $(this).find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-in-progress');
                    $(this).find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-failed');
                    $(this).find('.wtai-ko-grid-status-text').text('');
                }
            });


            $('.wp-list-table').attr('data-bulk-ids', '');
        }

        if ($('#the-list .wtai-cwe-selected:checked').length <= 0) {
            $('.cb-select-all-1').prop('checked', false);
        }
    }

    function bulkSetActiveValidateTab(){
        var parent = $('.wtai-tb-window-modal-generate');

        var generate_type_identifier = parent.find('.wtai-generate-bulk-type-identifier').val();

        if( 'bulk_full_automation' == generate_type_identifier ){
            var empty_text_types = false;
            var eligibleTextTypeCheckboxes = parent.find('.wtai-product-textfields-container').find('.wtai-product-attr-cb').filter(function () {
                return ! $(this).is(':disabled') && ! $(this).closest('label').hasClass('wtai-disabled-seo-field');
            });

            if( parent.find('.wtai-bulk-generate-tab-content-text-type').length && eligibleTextTypeCheckboxes.filter(':checked').length <= 0 ){
                empty_text_types = true;
            }

            var textfields = [];
            eligibleTextTypeCheckboxes.filter(':checked').each(function () {
                textfields.push($(this).val());
            });

            var empty_keyword_optimization = false; 
            if( parent.find('.wtai-bulk-generate-tab-content-keyword-optimization .wtai-product-text-field-option-cb:checked').length <= 0 ){
                empty_keyword_optimization = true;
            }

            var empty_tone = false;
            var custom_tone_text = parent.find('.wtai-product-tonestyles-container-bulk .wtai-custom-tone-text').val();
            if( custom_tone_text == '' && parent.find('.wtai-product-tonestyles-container-bulk .wtai-product-tones-cb:checked').length <= 0 ){
                empty_tone = true;
            } else if ( parent.find('.wtai-product-tonestyles-container-bulk .wtai-custom-tone-cb:checked').length > 0 && custom_tone_text == '' ){
                empty_tone = true;
            }

            var empty_style = false;
            var custom_style_text = parent.find('.wtai-product-tonestyles-container-bulk .wtai-custom-style-text').val();
            if( custom_style_text == '' && parent.find('.wtai-product-tonestyles-container-bulk .wtai-product-styles-cb:checked').length <= 0 ){
                empty_style = true;
            } else if ( parent.find('.wtai-product-tonestyles-container-bulk .wtai-custom-style-cb:checked').length > 0 && custom_style_text == '' ){
                empty_style = true;
            }

            if( empty_text_types ){
                parent.find('.wtai-bulk-generate-tab-link-item[data-id="text-type"]').trigger('click');
            } else if( empty_keyword_optimization ){    
                parent.find('.wtai-bulk-generate-tab-link-item[data-id="keyword-optimization"]').trigger('click');
            } else if( empty_tone || empty_style ){
                parent.find('.wtai-bulk-generate-tab-link-item[data-id="tone-style-audience"]').trigger('click');
            }
        } else if (generate_type_identifier === 'bulk_generate_rewrite' || generate_type_identifier === 'bulk_generate') {
            var empty_tone = false;
            var custom_tone_text = parent.find('.wtai-product-tonestyles-container-bulk .wtai-custom-tone-text').val();
            if( custom_tone_text == '' && parent.find('.wtai-product-tonestyles-container-bulk .wtai-product-tones-cb:checked').length <= 0 ){
                empty_tone = true;
            } else if ( parent.find('.wtai-product-tonestyles-container-bulk .wtai-custom-tone-cb:checked').length > 0 && custom_tone_text == '' ){
                empty_tone = true;
            }

            var empty_style = false;
            var custom_style_text = parent.find('.wtai-product-tonestyles-container-bulk .wtai-custom-style-text').val();
            if( custom_style_text == '' && parent.find('.wtai-product-tonestyles-container-bulk .wtai-product-styles-cb:checked').length <= 0 ){
                empty_style = true;
            } else if ( parent.find('.wtai-product-tonestyles-container-bulk .wtai-custom-style-cb:checked').length > 0 && custom_style_text == '' ){
                empty_style = true;
            }

            if( empty_tone || empty_style ){
                parent.find('.wtai-bulk-generate-tab-link-item[data-id="tone-style-audience"]').trigger('click');
            }
        }  else if( 'bulk_keyword_analysis' == generate_type_identifier ){
            var empty_keyword_optimization = false; 
            if( parent.find('.wtai-bulk-generate-tab-content-keyword-optimization .wtai-product-text-field-option-cb:checked').length <= 0 ){
                empty_keyword_optimization = true;
            }

            if( empty_keyword_optimization ){
                var $target = parent.find('.wtai-bulk-keyword-rewrite-fields-wrap');
                if ( $target.length ) {
                    $target[0].scrollIntoView({ behavior: 'smooth' });
                }
            }
        }

        tooltipster_callback();
    }

    $(document).on('click.wtai', '.wtai-bulk-no-template-warning-cta-back', function() {
        var parent = $(this).closest('.wtai-bulk-no-template-warning-wrap');

        parent.hide();

        parent.attr('data-proceed', '0');

        var parentModal = $('.wtai-tb-window-modal-generate');

        if( parentModal.find('.wtai-bulk-generate-tab-link-item[data-id="text-type"]').length ){
            parentModal.find('.wtai-bulk-generate-tab-link-item[data-id="text-type"]').trigger('click');
        } else if( parentModal.find('.wtai-bulk-generate-tab-link-item[data-id="templates"]').length ){
            parentModal.find('.wtai-bulk-generate-tab-link-item[data-id="templates"]').trigger('click');
        }              
    });

    $(document).on('click.wtai', '.wtai-bulk-no-template-warning-cta-continue', function() {
        var parent = $(this).closest('.wtai-bulk-no-template-warning-wrap');

        parent.attr('data-proceed', '1');
        
        parent.hide();

        if( parent.hasClass('wtai-bulk-no-template-warning-wrap-generate') ){
            $('.wtai-generate-only-bulk-btn').trigger('click');
        } else if( parent.hasClass('wtai-bulk-no-template-warning-wrap-full-automation') ){
            $('.wtai-generate-full-automation-bulk-btn').trigger('click');
        }
    });

    $(document).on('click.wtai', '.wtai-bulk-generate-submit', function (e) {
        e.preventDefault();

        if ($(this).hasClass('disabled')) {
            return;
        }

        var parentLoader = $(this).closest('.wtai-loading-estimate-time-container');
        var show_hidden = 'yes';
        if ($('.wtai-loading-estimate-time-container-others.hidden').length > 0) {
            show_hidden = 'no';
        }

        var requestID = $(this).attr('data-request-id');
        var userEmail = parentLoader.attr('data-user-email');

        var wrapper = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-request-id="' + requestID + '"]');
        
        if( wrapper.length <= 0 ){
            // Lets check for the current user.
            wrapper = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-user-email="' + userEmail + '"]');
        }

        wrapper.remove();
        
        var jobCount = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container').length;

        //console.log( 'jobCount', jobCount );

        if( jobCount <= 0 ){
            $('.wtai-list-table tbody tr').removeClass('wtai-processing');
            $('.wtai-list-table tbody tr').removeClass('wtai-processing-transfer');
            $('.wtai-list-table tbody tr').removeClass('wtai-ko-processing');
            $('.wtai-list-table tbody tr').find('.wtai-cwe-selected').prop('disabled', false);
            $('.wtai-list-table tbody tr').find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
            $('.wtai-list-table tbody tr').find('.transfer_feature').removeClass('wtai-disabled-button');
        }

        if( jobCount <= 0 ){
            $('#wtai-loader-estimated-time').hide();
        }
    });

    $(document).on('wtaEnableWTACompletedList.wtai', function (e, messageEntry) {
        //console.log('wtaEnableWTAList', messageEntry);
        e.stopImmediatePropagation();   

        var completedIds = messageEntry.encodedMsg.completedIds;
        var queuedIds = messageEntry.encodedMsg.queuedIds;
        var runningIds = messageEntry.encodedMsg.runningIds;
        var bulk_completed = parseInt( messageEntry.encodedMsg.completed );
        var bulk_total = parseInt( messageEntry.encodedMsg.total );
        var requestStatus = messageEntry.encodedMsg.status;
        var subType = messageEntry.encodedMsg.subType;

        if( requestStatus == 'Failed' || requestStatus == 'Cancelled' || requestStatus == 'Completed' ) {
            // Loop queued ids and enable the table list item.
            $.each(queuedIds, function (index, record_id) {
                if ($('#the-list #wtai-table-list-' + record_id).length) {
                    var $tr = $('#wtai-table-list-' + record_id);

                    $tr.removeClass('wtai-processing');
                    $tr.find('.wtai-cwe-selected').prop('disabled', false);

                    $tr.removeClass('wtai-processing');
                    $tr.removeClass('wtai-processing-transfer');
                    $tr.removeClass('wtai-ko-processing');

                    $tr.find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-in-progress');
                    $tr.find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-failed');
                    $tr.find('.wtai-ko-grid-status-text').text('');
                }
            });

            // Loop running ids and enable the table list item.
            $.each(runningIds, function (index, record_id) {
                if ($('#the-list #wtai-table-list-' + record_id).length) {
                    var $tr = $('#wtai-table-list-' + record_id);

                    $tr.removeClass('wtai-processing');
                    $tr.find('.wtai-cwe-selected').prop('disabled', false);

                    $tr.removeClass('wtai-processing');
                    $tr.removeClass('wtai-processing-transfer');
                    $tr.removeClass('wtai-ko-processing');

                    $tr.find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-in-progress');
                    $tr.find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-failed');
                    $tr.find('.wtai-ko-grid-status-text').text('');
                }
            });
        }

        var load_ko_data = false;
        if( subType == '1' || subType == '2' ){
            load_ko_data = true;
        }

        var load_transfer_data = false;
        if( subType == '1' ){
            load_transfer_data = true;
        }

        if( ( bulk_completed >= bulk_total && bulk_total > 1 ) || requestStatus == 'Failed' || requestStatus == 'Completed' || requestStatus == 'Cancelled' ){            
            var batchSize = 50;
            var completedCount = 0;
            var toProcessIds = [];
            var hasProcessed = false;
            // Iterate over the completed IDs
            $.each(completedIds, function (index, record_id) {
                if ($('#the-list #wtai-table-list-' + record_id).length) {
                    if($('#the-list #wtai-table-list-' + record_id).hasClass('wtai-bulk-processed') === false) {
                        // Indicate processing for this product
                        toProcessIds.push(record_id);
                        completedCount++; // Increment the completed count

                        //console.log('CHECK PROCESS > toProcessIds', toProcessIds);

                        // Check if completed operations have reached batchSize
                        if(completedCount >= batchSize) {
                            //console.log('DO PROCESS > toProcessIds', toProcessIds);

                            // Load grid after bulk values
                            load_grid_after_bulk_values(toProcessIds, false, load_ko_data, load_transfer_data);
                            
                            // Reset for next batch if needed
                            completedCount = 0;
                            toProcessIds = [];

                            hasProcessed = true;
                        }
                    }
                }
            });

            if( requestStatus == 'Failed' || requestStatus == 'Cancelled' ){
                // Iterate over the queued IDs
                $.each(queuedIds, function (index, record_id) {
                    if ($('#the-list #wtai-table-list-' + record_id).length) {
                        if($('#the-list #wtai-table-list-' + record_id).hasClass('wtai-bulk-processed') === false) {
                            // Indicate processing for this product
                            toProcessIds.push(record_id);
                            completedCount++; // Increment the completed count

                            //console.log('CHECK PROCESS > toProcessIds', toProcessIds);

                            // Check if completed operations have reached batchSize
                            if(completedCount >= batchSize) {
                                //console.log('DO PROCESS > toProcessIds', toProcessIds);

                                // Load grid after bulk values
                                load_grid_after_bulk_values(toProcessIds, false, load_ko_data, load_transfer_data);
                                
                                // Reset for next batch if needed
                                completedCount = 0;
                                toProcessIds = [];

                                hasProcessed = true;
                            }
                        }
                    }
                });

                 // Iterate over the queued IDs
                 $.each(runningIds, function (index, record_id) {
                    if ($('#the-list #wtai-table-list-' + record_id).length) {
                        if($('#the-list #wtai-table-list-' + record_id).hasClass('wtai-bulk-processed') === false) {
                            // Indicate processing for this product
                            toProcessIds.push(record_id);
                            completedCount++; // Increment the completed count

                            //console.log('CHECK PROCESS > toProcessIds', toProcessIds);

                            // Check if completed operations have reached batchSize
                            if(completedCount >= batchSize) {
                                //console.log('DO PROCESS > toProcessIds', toProcessIds);

                                // Load grid after bulk values
                                load_grid_after_bulk_values(toProcessIds, false, load_ko_data, load_transfer_data);
                                
                                // Reset for next batch if needed
                                completedCount = 0;
                                toProcessIds = [];

                                hasProcessed = true;
                            }
                        }
                    }
                });
            }

            //console.log('LEFTOVER > toProcessIds', toProcessIds);

            // In case of leftover items that didn't hit the exact batchSize threshold
            if (toProcessIds.length > 0) {
                //console.log('DO PROCESS > toProcessIds', toProcessIds);

                load_grid_after_bulk_values(toProcessIds, false, load_ko_data, load_transfer_data);
            }

            if( bulk_total > 1 ){
                $('.wtai-global-loader').removeClass('wtai-is-active');
            }            
        }

        // Refresh the product list checkbox states.
        loadCategoryListCheckboxStates();
    });

    function load_grid_after_bulk_values( record_ids = [], from_reloader_queue = false, load_ko_data = false, load_transfer_data = false ){
        var processed_record_ids = [];
        $.each(record_ids, function (index, record_id) {
            if ($('#the-list #wtai-table-list-' + record_id).length) {
                // Add class.
                if( $('#the-list #wtai-table-list-' + record_id).hasClass('wtai-bulk-processed') == false ){
                    $('#the-list #wtai-table-list-' + record_id).addClass('wtai-bulk-processed');
                    processed_record_ids.push(record_id);
                }
            }
        });

        $(document).trigger('wtai_load_grid_api_values', [processed_record_ids, true, 1, from_reloader_queue, load_ko_data, load_transfer_data, 1]);
    }

    $(document).on('click.wtai', '.wtai-loading-actions-show-hide-cta', function (e) {
        e.preventDefault();

        // Check the proper label for the minified version and class.
        // Get number of jobs.
        var jobsCount = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container').length;
        var completedJobCount = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container.wtai-done').length;
        
        if( jobsCount == completedJobCount ){
            $('.wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_CATEGORY_BULK_OBJ.bulkGeneratempDoneText);
            $('.wtai-bulk-minimized-label').removeClass('wtai-ongoing').addClass('wtai-done');
        } else {
            $('.wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_CATEGORY_BULK_OBJ.bulkGeneratempOngoingText);
            $('.wtai-bulk-minimized-label').removeClass('wtai-done').addClass('wtai-ongoing');
        }

        var type = $(this).attr('data-type');
        if (type == 'show') {
            $('.wtai-bulk-minimized-wrapper').addClass('hidden');
            $('.wtai-bulk-popup-wrapper').removeClass('hidden');
        }
        else {
            $('.wtai-bulk-popup-wrapper').addClass('hidden');
            $('.wtai-bulk-minimized-wrapper').removeClass('hidden');
        }
    });

    function tooltipster_callback() {
        $(document).trigger('wtai_do_tooltipster_callback');
    }

    $(document).on('click.wtai', '.wtai-action-bulk-transfer', function (e) {
        e.preventDefault();

        if ($(this).hasClass('disabled')) {
            return;
        }

        // Remove bulk transfer request per user.
        var parent = $(this).closest('.wtai-loading-estimate-time-container');
        parent.remove();

        // Count if job count is 0.
        if( $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container').length <= 0 ) {
            $('#wtai-loader-estimated-time').hide();
        }
    });

    $(document).on('click', '.wtai-cwe-action-button-transfer', function(e){
        var event = $(this);
        var action = event.data('action');
        var event_tr = event.closest('tr');

        var disableCTA = false;

        if (event_tr.find('.wtai-cwe-selected').is(':disabled')) {
            disableCTA = true;
        }

        //bypass disabled button
        if ( event.hasClass('wtai-disabled-button') ){
            disableCTA = true;
        }

        //bypass when the edit html page is currently loading
        if ( event.hasClass('disabled_on_edit_button') ){
            disableCTA = true;
        }

        if( disableCTA && $(this).closest('tr').hasClass('wtai-ko-processing') ){
            disableCTA = true;
        }

        if( disableCTA ){
            return false;
        }

        var post_id = event_tr.data('id');

        tb_show('<h2>' + WTAI_CATEGORY_BULK_OBJ.bulk_transfer + '</h2><p>' + WTAI_CATEGORY_BULK_OBJ.attribute_guide + '</p>', '#TB_inline?&width=525&inlineId=wtai-bulk-transfer-modal');
        $('#TB_window').addClass('wtai-tb-window-modal-transfer');
        $('#TB_window').find('#TB_ajaxWindowTitle').css({ 'width': '492px' });
        $('#TB_window').find('.button-primary').data('id', post_id);
        $('#TB_window').find('.button-primary').attr('id', 'transfer-single-btn');

        // Remove focus from close button
        setTimeout(function() {
            $('#TB_closeWindowButton').blur();
        }, 50);
    }); 

    $(document).on('click.wtai', '#transfer-single-btn', function (e) {
        if ($('#TB_window').find('.wtai-product-attr-container').find('.wtai-product-attr-item').find('.wtai-product-attr-cb:checked').length == 0) {
            $('#TB_window').find('.wtai-product-attr-container').find('.wtai-product-attr-item').find('.wtai-product-attr-cb').css('border', '1px solid red');
        } else {
            $('#TB_window').find('.wtai-product-attr-container').find('.wtai-product-attr-item').find('.wtai-product-attr-cb').removeAttr('style');
            var event_btn = $(this);
            var attr = [];
            var post_id = event_btn.data('id');
            $('#TB_window').find('.wtai-product-attr-container').find('.wtai-product-attr-item').each(function () {
                if ($(this).find('.wtai-product-attr-cb').prop('checked')) {
                    attr.push($(this).find('.wtai-product-attr-cb').val());
                }
            });

            if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                $('.wtai-table-list-wrapper').find('#message').remove();
            }

            var totalToTransfer = 1;

            $('#TB_window').find('#TB_closeWindowButton').click();

            if (transferGridAJAX !== null) {
                transferGridAJAX.abort();
            }

            var hasDoneTransfer = false;
            if ($('.wtai-loading-estimate-time-container-user-' + WTAI_CATEGORY_BULK_OBJ.current_user_id + '.wtai-loading-estimate-time-container-transfer.wtai-done').length) {
                hasDoneTransfer = true;
            }

            restartPollBackgroundTimer();

            if( ( $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').length > 0 ) ){
                $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').remove();
            }

            if ($('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]').length <= 0) {
                //lets load a temp container
                var postIDs = [post_id];
                loader_transfer_temp_container(totalToTransfer, postIDs, WTAI_CATEGORY_BULK_OBJ.userEmail);
            }

            //set it back to false since a new transfer is initiated
            bulkTransferCancelled = false;
            var date = new Date();
            var offset = date.getTimezoneOffset();

            process_bulk_transfer_v2(attr, [post_id], 'new');
        }
        e.preventDefault();
    });

    $(document).on('wtaStreamingConnected.wtai', function (e) {
        e.stopImmediatePropagation();

        // Clear top text status.
        $('.wtai-top-loader-current-status-txt').html('');

        loaderBulkLoaded(); // Check if there is a job upon connection.
    });

    function loaderBulkLoaded() {
        if (WTAI_CATEGORY_BULK_OBJ.loadBackgroundJobs == '1') {
            //console.log('load bulk');
            refresh_loader_html( false );
        }

        if ($('.wtai-bulkactions-wrap').length) {
            var disable_bulk_action = $('.wtai-bulkactions-wrap').attr('data-disable-bulk-action');
            if (disable_bulk_action == '1') {
                maybe_disable_bulk_actions('1');
            }
        }
    }

    function shouldLoadBulkGenerateJobs() {
        var load = false;
        if (WTAI_CATEGORY_BULK_OBJ.loadBackgroundJobs == '1') {
            load = true;
        }

        return load;
    }

    // Load bulk loaded if there are any processing bulk / trans rows.
    if (shouldLoadBulkGenerateJobs()) {
        loaderBulkLoaded();
    }

    function refresh_loader_html( hide_sub_text = true ) {
        var show_hidden = 'yes';
        if ($('.wtai-loading-estimate-time-container-others.hidden').length > 0) {
            show_hidden = 'no';
        } 

        // Temporarily disable the select for a brief moment
        $('.wtai-bulk-action-option-wrap').addClass('wtai-preloading-element');

        var wtai_nonce = get_wp_nonce();

        var data = {
            action: 'wtai_reload_loader_data',
            show_hidden: show_hidden,
            wtai_nonce: wtai_nonce,
            record_type: 'category',
        };

        if (reloadDataAJAX != null) {
            reloadDataAJAX.abort();
        }

        var imageProcessingOngoing = false;
        if( $('#wtai-confirmation-proceed-image-loader').is(':visible') ){
            imageProcessingOngoing = true;
        }

        if( $('#wtai-confirmation-proceed-image-bulk-loader').is(':visible') ){
            imageProcessingOngoing = true;
        }

        var session_bulk_request_id = $('.wtai-bulk-request-id').val();

        reloadDataAJAX = $.ajax({
            type: 'GET',
            dataType: 'JSON',
            url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
            data: data,
            success: function (data) {
                $('.wtai-bulk-action-option-wrap').removeClass('wtai-preloading-element');

                var current_bulk_request_id = data.current_bulk_request_id;

                if( data.credit_error != '' ){
                    setTimeout(() => {
                        if ($('.wtai-table-list-wrapper').find('.wtai-terms-notice-message-notice').length > 0) {
                            $('.wtai-table-list-wrapper').find('.wtai-terms-notice-message-notice').remove();
                        }
                        $('<div class="wtai-terms-notice-message-notice error notice wtai-notice is-dismissible"><p>' + data.credit_error + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
        
                        $(window).trigger('resize');
                    }, 1000);
                }

                if (data.html != '' && data.html != null && data.html != undefined) {
                    //console.log('display bulk progressbar');

                    displayLoaderNotif(data.html, '', data.job_loader_data, data.has_error);

                    // Disable all running ids.
                    var all_running_ids = data.all_running_ids;

                    if ( all_running_ids.length > 0 ) {
                        $.each(all_running_ids, function (index, record_id) {
                            if ($('#the-list #wtai-table-list-' + record_id).length) {
                                $('#the-list #wtai-table-list-' + record_id).addClass('wtai-processing');
                                $('#the-list #wtai-table-list-' + record_id).find('.wtai-cwe-selected').prop('disabled', true);
                                $('#the-list #wtai-table-list-' + record_id).find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
                                $('#the-list #wtai-table-list-' + record_id).find('.transfer_feature').addClass('wtai-disabled-button');
                            }
                        });
                    }

                    var ko_pending_ids = data.ko_pending_ids;
                    if ( ko_pending_ids.length > 0 ) {
                        $.each(ko_pending_ids, function (index, record_id) {
                            if ($('.wtai-list-table tbody tr#wtai-table-list-' + record_id).length > 0) {
                                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).addClass('wtai-ko-processing');
                                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).find('.wtai-cwe-selected').prop('disabled', true);
                                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').text(WTAI_CATEGORY_BULK_OBJ.gridKOOngoingPendingLabel);
                                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').addClass('wtai-ko-grid-status-in-progress');
                            }
                        });
                    }

                    if( data.own_generate_job == '1' || data.own_transfer_job == '1' ){
                        $('#bulk-action-selector-top').prop('disabled', true);
                        $('.bulkactions .action').addClass('disabled');

                        $('.wtai-bulk-request-id').val(current_bulk_request_id);

                        // Disable single transfer button.
                        $('.wtai-cwe-action-button-transfer').addClass('disabled_on_edit_button');

                        if( data.own_transfer_job == '1' ){
                            // Enable the Cancel button.
                            var transferWrapper = $('.wtai-loading-estimate-time-container-transfer[data-user-email="' + WTAI_CATEGORY_BULK_OBJ.userEmail + '"]');
                            if( transferWrapper.length > 0 ){
                                transferWrapper.find('.wtai-action-bulk-transfer-cancel').removeClass('disabled');
                            }
                        }
                    } else {
                        var has_active_bulk = false;
                        if( $('.bulkactions .action').hasClass('disabled') && session_bulk_request_id != '' ){
                            has_active_bulk = true;
                        }

                        if( has_active_bulk && imageProcessingOngoing == false ){
                            // Display the bulk refresh page notification.
                            showBulkFinishedPopup();
                        }
                        
                        $('#bulk-action-selector-top').prop('disabled', false);
                        $('.bulkactions .action').removeClass('disabled');

                        // Enable single transfer button.
                        if( $('.wtai-bulk-action-option-wrap').hasClass('wtai-modal-loading') == false ){
                            $('.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');
                        }
                    }

                    updateBulkProgressBarNoticeLabel();
                } else {
                    var has_active_bulk = false;
                    if( $('.bulkactions .action').hasClass('disabled') && session_bulk_request_id != '' ){
                        has_active_bulk = true;
                    }

                    //console.log('has_active_bulk ', has_active_bulk);

                    if( has_active_bulk && imageProcessingOngoing == false ){
                        showBulkFinishedPopup(); // Display the bulk refresh page notification.
                    }

                    // Reenable the disabled grid list.
                    $('.wtai-list-table tbody tr').removeClass('wtai-processing');
                    $('.wtai-list-table tbody tr').removeClass('wtai-processing-transfer');
                    $('.wtai-list-table tbody tr').removeClass('wtai-ko-processing');
                    $('.wtai-list-table tbody tr').find('.wtai-cwe-selected').prop('disabled', false);
                    $('.wtai-list-table tbody tr').find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
                    $('.wtai-list-table tbody tr').find('.transfer_feature').removeClass('wtai-disabled-button');

                    $('#bulk-action-selector-top').prop('disabled', false);
                    $('.bulkactions .action').removeClass('disabled');

                    // No jobs found. Hide the loader.
                    $('#wtai-loader-estimated-time .wtai-job-list-wrapper').html('');
                    $('#wtai-loader-estimated-time').hide();

                    // Enable single transfer button.
                    if( $('.wtai-bulk-action-option-wrap').hasClass('wtai-modal-loading') == false ){
                        $('.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');
                    }
                }            

                reloadDataAJAX = null;

                // Load states when page loads
                loadCategoryListCheckboxStates();
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;

                // Force garbage collection (if available)
                if (window.gc) {
                    window.gc();
                }
            }
        });
    }

    function showBulkFinishedPopup(){
        // Display the bulk refresh page notification.
        $('#wtai-bulk-refresh-page-notification').show(); 
        $('.wtai-bulk-refresh-page-notification-overlay').show(); 
        $('body').addClass('wtai-bulk-refresh-page-notification-displayed');      
        
        $('.wtai-ai-logo').removeClass('wtai-hide');
        $('.wtai-global-loader').removeClass('wtai-is-active');
    }

    function displayLoaderNotif(html, jobs_user_ids, job_loader_data, has_error) {

        if ($('.wtai-loading-estimate-time-container-temp').length > 0) {
            $('.wtai-loading-estimate-time-container-temp').removeClass('wtai-loading-estimate-time-container-temp');
        }

        var currentUserEmail = WTAI_CATEGORY_BULK_OBJ.userEmail;

        // Lets remove duplicate jobs for the current user.
        if( $('.wtai-loading-estimate-time-container[data-user-email="' + currentUserEmail + '"]').length > 0 ){
            $('.wtai-loading-estimate-time-container[data-user-email="' + currentUserEmail + '"]').remove();
        }  

        if ($('body.wtai-open-single-slider').length > 0) {
            var singleOpen = 'single';
            if ($('.wtai-bulk-minimized-wrapper').hasClass('hidden')) {
                singleOpen = 'grid';
            }

            $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').html(html);
            bulk_popup_position(singleOpen);
        }
        else {
            $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').html(html);
        }

        //handle minimize message and icon
        if ($('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper .wtai-loading-estimate-time-container.wtai-ongoing').length > 0) {
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-bulk-error');
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-done');
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').addClass('wtai-ongoing');
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_CATEGORY_BULK_OBJ.bulkGeneratempOngoingText);
        }
        else {
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-ongoing');
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-bulk-error');
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').addClass('wtai-done');
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_CATEGORY_BULK_OBJ.bulkGeneratempDoneText);
        }

        if (has_error == '1') {
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-ongoing');
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-done');
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').addClass('wtai-bulk-error');
        }

        handleDismissAllDisplay();

        $('#wtai-loader-estimated-time').show();

        handleLoaderNotifShowDisplay();
    }

    function handleDismissAllDisplay() {
        //display ok all if applicable
        var okCtr = 0;
        $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper .wtai-loading-estimate-time-container').each(function () {
            if ($(this).find('.wtai-bulk-generate-submit').length > 0) {
                okCtr++;
            }
            if ($(this).find('.wtai-action-bulk-transfer').length > 0 && $(this).find('.wtai-action-bulk-transfer').is(':visible')) {
                okCtr++;
            }
        });

        if ($('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper .wtai-loading-estimate-time-container.wtai-done').length > 1 || okCtr > 1) {
            $('#wtai-loader-estimated-time .wtai-ok-all-wrap').removeClass('hidden');
        }
        else {
            $('#wtai-loader-estimated-time .wtai-ok-all-wrap').addClass('hidden');
        }
    }

    function bulk_popup_position(pos) {
        if (pos == 'single') {
            $('.wtai-bulk-minimized-wrapper').addClass('hidden');
            $('.wtai-bulk-popup-wrapper').addClass('hidden');
        }

        if (pos == 'close_single') {
            var all_failed = false;
            var failed_count = $('.wtai-loading-estimate-time-container .wtai-loading-details-container.wtai-bulk-error-ko').length;
            var jobCount = $('.wtai-loading-estimate-time-container .wtai-loading-details-container').length;
            if (failed_count == jobCount) {
                all_failed = true;
            }

            var job_total_count = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container').length;
            var job_failed_total_count = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container.wtai-failed').length;
            if( job_total_count == job_failed_total_count ){
                all_failed = true;
            }

            if( ! all_failed ){
                $('.wtai-bulk-minimized-wrapper').removeClass('hidden');
                $('.wtai-bulk-popup-wrapper').addClass('hidden');
            }
            else{
                $('.wtai-bulk-minimized-wrapper').addClass('hidden');
                $('.wtai-bulk-popup-wrapper').removeClass('hidden');
            }
        }
    }

    $(document).on('wtaiGetCompletedTransferredData.wtai', function (e, messageEntry) {
        e.stopImmediatePropagation();

        var total = parseInt( messageEntry.encodedMsg.total );
        var completedIds = messageEntry.encodedMsg.completedIds;
        var user_email = messageEntry.encodedMsg.userName;
        var requestStatus = messageEntry.encodedMsg.status;
        var queuedIds = messageEntry.encodedMsg.queuedIds;

        if( requestStatus == 'Cancelled' || requestStatus == 'Failed' ){
            queuedIds.forEach(function(queuedId){
                if( completedIds.indexOf(queuedId) == -1 ){
                    completedIds.push(queuedId);
                }
            });
        }

        // Loop through the completedids and enable the fields and checkboxes.
        completedIds.forEach(function(completedId){
            $('#the-list #wtai-table-list-' + completedId).removeClass('wtai-processing');
            $('#the-list #wtai-table-list-' + completedId).removeClass('wtai-processing-transfer');
            $('#the-list #wtai-table-list-' + completedId).removeClass('wtai-ko-processing');
            $('#the-list #wtai-table-list-' + completedId).find('.wtai-cwe-selected').prop('disabled', false);

            clear_grid_keyword_analysis_status(completedId);
            $('#the-list #wtai-table-list-' + completedId).find('td.tooltip_hover').attr( 'data-text', '' );
        });

        remove_completed_bulk_progress_notice(messageEntry);

        //console.log('finish is called with completedIds', completedIds);

        load_grid_transferred_values( completedIds );
    });

    function clear_grid_keyword_analysis_status(recordID) {
        var $row = $('#the-list #wtai-table-list-' + recordID);
        $row.removeClass('wtai-ko-processing');
        $row.removeClass('wtai-ko-only-processing');
        $row.find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-in-progress');
        $row.find('.wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-failed');
        $row.find('.wtai-ko-grid-status-text').text('');
    }

    function remove_completed_bulk_progress_notice(messageEntry) {
        var requestStatus = messageEntry.encodedMsg.status;

        if (requestStatus != 'Completed') {
            return;
        }

        clearCategoryListCheckboxStates();
        updateCategorySelectionCounter();

        var requestID = messageEntry.encodedMsg.id;
        var $wrapper = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-request-id="' + requestID + '"]');

        if ($wrapper.length <= 0) {
            return;
        }

        $wrapper.remove();

        if ($('#wtai-loader-estimated-time .wtai-loading-estimate-time-container').length <= 0) {
            $('#wtai-loader-estimated-time').hide();
            $('.wtai-bulk-minimized-wrapper').addClass('hidden');
            $('.wtai-bulk-popup-wrapper').addClass('hidden');
        }
    }

    function load_grid_transferred_values( record_ids = [] ){
        if (record_ids.length <= 0) {
            return;
        }

        var wtai_nonce = get_wp_nonce();

        //console.log( 'from_reloader_queue ', from_reloader_queue);

        var batchSize = 20;

        var currentIndex = 0;

        function processNextBatch() {
            if (currentIndex >= record_ids.length) {
                // All batches processed
                return;
            }

            var batch = record_ids.slice(currentIndex, currentIndex + batchSize);
            currentIndex += batchSize;

            $.ajax({
                type: 'GET',
                dataType: 'JSON',
                url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
                data: {
                    action: 'wtai_get_grid_transferred_values_category',
                    record_ids: batch.join(','),
                    record_type: 'category',
                    wtai_nonce: wtai_nonce,
                    wtai_language: WTAI_CATEGORY_BULK_OBJ.currentLanguage
                },
                success: function (response) {
                    var results = response.results;
                    $.each(results, function (recordID, recordData) {
                        // Loop through the metaData and update the fields.
                        $.each(recordData, function (fieldID, fieldValue) {
                            //console.log('recordID', recordID);
                            if ($('#the-list #wtai-table-list-' + recordID).length) {
                                //console.log('recordID', recordID);
                                //console.log('fieldID', fieldID);
                                //console.log('fieldValue', fieldValue);
                                if( fieldID == 'wtai_transfer_date' ){
                                    $('#the-list #wtai-table-list-' + recordID).find('.column-wtai_transfer_date').html(fieldValue);
                                } else if( fieldID == 'wtai_generate_date' ){
                                    $('#the-list #wtai-table-list-' + recordID).find('.column-wtai_generate_date').html(fieldValue);
                                } else {
                                    if( $('#the-list #wtai-table-list-' + recordID).find('.column-' + fieldID + ' .wtai-text-description').length > 0 ){
                                        $('#the-list #wtai-table-list-' + recordID).find('.column-' + fieldID + ' .wtai-text-description').html(fieldValue.value);
                                    } else {
                                        $('#the-list #wtai-table-list-' + recordID).find('.column-' + fieldID).html(fieldValue.value);
                                    }

                                    $('#the-list #wtai-table-list-' + recordID).find('.column-' + fieldID).attr( 'data-text', '' );
                                }

                                $('#the-list #wtai-table-list-' + recordID).removeClass('wtai-processing');
                                $('#the-list #wtai-table-list-' + recordID).removeClass('wtai-processing-transfer');
                                $('#the-list #wtai-table-list-' + recordID).find('.wtai-cwe-selected').prop('disabled', false);
                            }
                        });
                    });

                    processNextBatch();
                },
                error: function ( jqXHR, textStatus, errorThrown ) {
                    // Handle error and proceed with next batch
                    //console.log('Error processing batch starting at index ' + (currentIndex - batchSize));
                    //processNextBatch();
                    handleAjaxError(jqXHR, textStatus, errorThrown);
                },
                complete: function() {
                    // Clear references
                    this.xhr = null;
                }
            });
        }

        // Start processing the first batch
        processNextBatch();
    }

    $(document).on('click', '.wtai-bulk-refresh-page-notification-ok-btn', function(){
        $('#wtai-bulk-refresh-page-notification').hide();

        location.reload();
    });

    $(document).on('click.wtai', '.wtai-bulk-generate-cancel', function (e) {
        e.preventDefault();
        
        if ($(this).hasClass('disabled')) {
            return; //bypass cancellation if disabled
        }

        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');
        var parentLoader = $(this).closest('.wtai-loading-estimate-time-container');
        var request_id = $(this).attr('data-request-id');

        var show_hidden = 'yes';
        if ($('.wtai-loading-estimate-time-container-others.hidden').length > 0) {
            show_hidden = 'no';
        }

        restartPollBackgroundTimer();

        if (bulkGenerateAJAX != null) {
            bulkGenerateAJAX.abort();
        }

        $(this).addClass('disabled');

        var wtai_nonce = get_wp_nonce();

        var cancelling_failed_request = '0';
        if( $(this).hasClass('wtai-bulk-generate-cancel-failed') ){
            cancelling_failed_request = '1';

            //parentLoader.find('.wtai-loading-header-text').text(WTAI_CATEGORY_BULK_OBJ.bulkCancellingFailedText);
        } else {
            parentLoader.find('.wtai-loading-details-container').addClass('wtai-bulk-cancelling');
        
            parentLoader.find('.wtai-estimated-time').remove();
            parentLoader.find('.wtai-loading-header-text .wtai-generate-headline-progress-txt').html(WTAI_CATEGORY_BULK_OBJ.bulkPreparingForCancellationText);
        }

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
            data: {
                action: 'wtai_generate_bulk_cancel',
                record_type: 'category',
                requestID: request_id,
                show_hidden: show_hidden,
                wtai_nonce: wtai_nonce,
                cancelling_failed_request: cancelling_failed_request,
            },
            success: function (data) {
                if (data.html != '') {
                    $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').html(data.html);
                    $('#wtai-loader-estimated-time').show();

                    handleLoaderNotifShowDisplay();
                } else {
                    maybeReenablePendingBulkIds([]);
                    shouldHideGenerateLoader( true );
                }

                if( $(this).hasClass('wtai-bulk-generate-cancel-failed') ){
                    $('.wtai-loading-estimate-time-container-user-' + WTAI_CATEGORY_BULK_OBJ.current_user_id).remove();
                }

                $('.wtai-global-loader').removeClass('wtai-is-active');
                $('.wtai-ai-logo').removeClass('wtai-hide');                
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });

        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-action-bulk-transfer-cancel', function (e) {
        e.preventDefault();

        if ($(this).hasClass('disabled')) {
            return;
        }

        if ($(this).hasClass('wtai-disabled')) {
            return;
        }

        var parentLoader = $(this).closest('.wtai-loading-estimate-time-container');

        parentLoader.find('.wtai-loading-header-text .wtai-generate-headline-progress-txt').html(WTAI_CATEGORY_BULK_OBJ.bulkPreparingForCancellationText);
        parentLoader.find('.wtai-loading-details-container').addClass('wtai-bulk-cancelling');

        var cancelBtnElem = $(this);
        cancelBtnElem.addClass('wtai-disabled');

        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        cancelBtnElem.addClass('disabled');

        restartPollBackgroundTimer();

        bulkTransferCancelled = true;

        // We will not abort the transferGridAJAX here and let it finish for the meta keys to work properly.
        if (transferGridAJAX !== null) {
            //transferGridAJAX.abort();
            return;
        }

        var request_id = cancelBtnElem.attr('data-request-id');   

        bulkTransferCancelled = true;

        var wtai_nonce = get_wp_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
            data: {
                action: 'wtai_transfer_bulk_cancel',
                record_type: 'category',
                wtai_nonce: wtai_nonce,
                request_id: request_id,
            },
            success: function (data) {
                bulkTransferCancelled = true;

                if (data.html != '') {
                    $('#wtai-loader-estimated-time .wtai-bulk-popup-wrapper .wtai-job-list-wrapper').html(data.html);
                    $('#wtai-loader-estimated-time').show();

                    handleLoaderNotifShowDisplay();
                } else {
                    maybeReenablePendingBulkIds([]);
                    shouldHideGenerateLoader( true );
                }
                
                // Count if job count is 0.
                if( $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container').length <= 0 ) {
                    $('#wtai-loader-estimated-time').hide();
                }

                $('.wtai-global-loader').removeClass('wtai-is-active');
                $('.wtai-ai-logo').removeClass('wtai-hide');
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    });

    $(document).on('click.wtai', '.wtai-bulk-save-to-global-settings-cta', function (e) {    
        var no_error = false;

        var wtai_nonce = get_wp_nonce();

        var parentModal = $(this).closest('.wtai-tb-window-modal-generate');

        var brand_voice = parentModal.find('.wtai-bulk-trained-ai-model-select').val();
        var brand_voice_style_type = parentModal.find('.wtai-bulk-voice-type-radio:checked').val();

        var bulk_type = '';
        if ( parentModal.hasClass('wtai-tb-window-modal-keyword-analysis') ) {
            bulk_type = 'bulk_keyword_analysis';
        } else {
            if( parentModal.hasClass('wtai-modal-bulk_full_automation') ){
                bulk_type = 'bulk_full_automation';
            } else if( parentModal.hasClass('wtai-modal-bulk_generate_rewrite') ){  
                bulk_type = 'bulk_generate_rewrite';
            }
        }

        if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_generate_rewrite' ){
            // Remove warning class from tones.
            parentModal.find('.wtai-product-tones-wrap .wtai-custom-tone-text').removeClass('warning');
            parentModal.find('.wtai-product-tones-wrap .wtai-product-tones-cb').removeClass('warning');

            // Remove warning class from styles.
            parentModal.find('.wtai-product-styles-wrap .wtai-custom-style-text').removeClass('warning');
            parentModal.find('.wtai-product-styles-wrap .wtai-product-styles-cb').removeClass('warning');
        }

        // Tones.       
        var tones = [];
        var custom_tone = '';
        var hasTonesSelected = false;
        if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_generate_rewrite' ){
            parentModal.find('.wtai-product-tones-wrap .wtai-product-tones-cb').each(function(){
                if( $(this).prop('checked') ){
                    tones.push($(this).val());
                    hasTonesSelected = true;
                }
            });

            custom_tone = parentModal.find('.wtai-product-tones-wrap .wtai-custom-tone-text').val();

            if( custom_tone != ''){
                hasTonesSelected = true;
            }

            if( ! hasTonesSelected && brand_voice_style_type == 'general' ){
                if( parentModal.find('.wtai-custom-tone-cb:checked').length > 0 ){
                    parentModal.find('.wtai-product-tones-wrap .wtai-custom-tone-text').addClass('warning');
                } else {
                    parentModal.find('.wtai-product-tones-wrap .wtai-product-tones-cb').addClass('warning');
                }                
            }
        }       
        
        //console.log('brand_voice', brand_voice);
        //console.log('brand_voice_style_type', brand_voice_style_type);
                
        var styles = '';
        var custom_style = '';
        var hasStylesSelected = false;
        if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_generate_rewrite' ){
            // Styles.           
            parentModal.find('.wtai-product-styles-wrap .wtai-product-styles-cb').each(function(){
                if( $(this).prop('checked') ){
                    styles = $(this).val();
                    hasStylesSelected = true;
                }
            });
            
            custom_style = parentModal.find('.wtai-product-styles-wrap .wtai-custom-style-text').val();

            if( custom_style != '' ){
                hasStylesSelected = true;
            }

            if( ! hasStylesSelected && brand_voice_style_type == 'general' ){
                if( parentModal.find('.wtai-custom-style-cb:checked').length > 0 ){
                    parentModal.find('.wtai-product-styles-wrap .wtai-custom-style-text').addClass('warning');
                } else {
                    parentModal.find('.wtai-product-styles-wrap .wtai-product-styles-cb').addClass('warning');
                }                
            }
        }

        if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_generate_rewrite' ){
            if( brand_voice != '' && parseInt(brand_voice) != 0 ){
                // Do nothing.
                //console.log('brand_voice is not empty and not 0');
            } else {
                if( ( ! hasTonesSelected || ! hasStylesSelected ) && brand_voice_style_type == 'general' ){
                    // Add validation for custom tone and custom style.
                    bulkSetActiveValidateTab();
                    return;
                }
            }
        }

        // Audiences.
        var audiences = [];
        if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_generate_rewrite' ){
            parentModal.find('.wtai-product-audiences-wrap .wtai-product-audiences-cb').each(function(){
                if( $(this).prop('checked') ){
                    audiences.push($(this).val());
                }
            });
        }

        // Product attributes.
        var product_attributes = [];
        if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_generate_rewrite' ){
            parentModal.find('.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb').each(function(){
                if( $(this).prop('checked') ){
                    product_attributes.push($(this).val());
                }
            });
        }

        var product_desc_min_length = parentModal.find('#wtai-category-description-length-min').val();
        var product_desc_max_length = parentModal.find('#wtai-category-description-length-max').val();
        var product_excerpt_min_length = '';
        var product_excerpt_max_length = '';

        // KO data.
        var no_of_clusters = parentModal.find('#wtai-no-cluster-based-pipeline-input').val();

        var automatic_text_optimization = '';
        if (parentModal.find('.wtai-bulk-keyword-item-automatic-text-optimization-wrap .wtai-automatic-text-optimization-option-cb:checked').length) {
            automatic_text_optimization = parentModal.find('.wtai-bulk-keyword-item-automatic-text-optimization-wrap .wtai-automatic-text-optimization-option-cb:checked').val();
        }

        var ko_product_fields = [];
        parentModal.find('.wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb:checked').each(function(){
            ko_product_fields.push( $(this).val() );
        });

        var ko_triggers = [];

        // Build the trigger action loader.
        parentModal.find('.wtai-bulk-trigger-actions-content-wrapper .wtai-tab-content' ).each(function(){
            var level_key = $(this).attr('data-id');

            var trigger_action = $(this).find('.wtai-trigger-action-option-cb:checked').val();
            var trigger_action_value = 0;

            var ranking_position = $(this).find('.wtai-trigger-action-rank-position-input').val();
            var days = days = $(this).find('.wtai-trigger-action-days-input').val();
            if( trigger_action == 'none' ){
                trigger_action_value = 0;
            } else if( trigger_action == 'days' ){
                trigger_action_value = days;
            } else if( trigger_action == 'ranking_position' ){
                trigger_action_value = ranking_position;
            }

            ko_triggers.push({
                level: level_key,
                option: trigger_action,
                value: trigger_action_value,
                action: automatic_text_optimization,
                ranking_position: ranking_position,
                days: days,
                productFields: ko_product_fields.join(','),
            });

            if( ko_product_fields.length <= 0 ){
                no_error = true;
            }
        });

        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        $('#TB_window').addClass('wtai-tb-window-modal-generate-loading');

        parentModal.find('.wtai-bulk-restore-global-settings-cta').addClass('wtai-saving-to-global-settings');

        // Do saving here.
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
            data: {
                action: 'wtai_save_to_global_settings',
                wtai_nonce: wtai_nonce,
                bulk_type: bulk_type,
                tones: tones.join(','),
                custom_tone: custom_tone,
                styles: styles,
                custom_style: custom_style,
                audiences: audiences.join(','),
                product_attributes: product_attributes.join(','),
                brand_voice: brand_voice,
                product_desc_min_length: product_desc_min_length,
                product_desc_max_length: product_desc_max_length,
                product_excerpt_min_length: product_excerpt_min_length,
                product_excerpt_max_length: product_excerpt_max_length,
                no_of_clusters: no_of_clusters,
                automatic_text_optimization: automatic_text_optimization,
                ko_product_fields: ko_product_fields.join(','),
                ko_triggers: ko_triggers,
                brand_voice_style_type: brand_voice_style_type,
                record_type: 'category',
            },
            success: function (data) {
                // Sync KO fields for full auto and bulk ko only.
                if( bulk_type == 'bulk_full_automation' || bulk_type == 'bulk_keyword_analysis' ){
                    // Sync to all other modals with the same structure
                    $('.wtai-bulk-generate-main-contents').not(parentModal).each(function(){
                        var otherModal = $(this);
                        
                        // Sync no_of_clusters
                        if( otherModal.find('#wtai-no-cluster-based-pipeline-input').length > 0 && no_of_clusters ){
                            otherModal.find('#wtai-no-cluster-based-pipeline-input').val(no_of_clusters);
                        }
                        
                        // Sync automatic_text_optimization
                        if( otherModal.find('.wtai-bulk-keyword-item-automatic-text-optimization-wrap').length > 0 && automatic_text_optimization ){
                            otherModal.find('.wtai-automatic-text-optimization-option-cb[value="' + automatic_text_optimization + '"]').prop('checked', true);
                        }
                        
                        // Sync ko_product_fields checkboxes
                        if( otherModal.find('.wtai-ko-product-fields-wrap').length > 0 && ko_product_fields.length > 0 ){
                            otherModal.find('.wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb').prop('checked', false);
                            ko_product_fields.forEach(function(fieldVal){
                                otherModal.find('.wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb[value="' + fieldVal + '"]').prop('checked', true);
                            });
                        }
                        
                        // Sync ko_triggers settings
                        if( otherModal.find('.wtai-bulk-trigger-actions-content-wrapper').length > 0 && ko_triggers.length > 0 ){
                            ko_triggers.forEach(function(trigger){
                                var tabContent = otherModal.find('.wtai-bulk-trigger-actions-content-wrapper .wtai-tab-content[data-id="' + trigger.level + '"]');
                                
                                if( tabContent.length > 0 ){
                                    tabContent.find('.wtai-trigger-action-option-cb[value="' + trigger.option + '"]').prop('checked', true);
                                    tabContent.find('.wtai-trigger-action-rank-position-input').val(trigger.ranking_position);
                                    tabContent.find('.wtai-trigger-action-days-input').val(trigger.days);
                                }
                            });
                        }
                    });
                }

                $('.wtai-global-loader').removeClass('wtai-is-active');
                $('.wtai-ai-logo').removeClass('wtai-hide');

                $('#TB_window').removeClass('wtai-tb-window-modal-generate-loading');

                parentModal.find('.wtai-bulk-restore-global-settings-cta').removeClass('wtai-saving-to-global-settings');
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    });

    // Update bulk user preference when updating tones, styles and audiences in the bulk popup.
    $(document).on('change.wtai', '.wtai-tb-window-modal-generate .wtai-product-cb-all, .wtai-tb-window-modal-generate .wtai-product-tones-cb, .wtai-tb-window-modal-generate .wtai-product-styles-cb, .wtai-tb-window-modal-generate .wtai-product-audiences-cb', function (e) {
        if( $(this).closest('.wtai-product-tonestyles-container-bulk').length <= 0 ){
            return;
        }

        var cb = $(this);
        var selected = cb.closest('.wtai-product-all-trigger').find('input[type="checkbox"]:checked').length;

        var dataType = $(this).attr('data-type');

        if ( cb.hasClass('wtai-product-tones-cb') && ( typeof dataType === 'undefined' || dataType === '' || dataType != 'custom-tone' ) ) {
            if( $(this).closest('.wtai-product-tonestyles-container-bulk').find('input.wtai-custom-tone-cb').is(':disabled') == false ){
                $('.wtai-product-tonestyles-container-bulk').find('input.wtai-custom-tone-cb').prop('checked', false);
                $('.wtai-product-tonestyles-container-bulk').find('.wtai-custom-tone-text').val('');
                $('.wtai-product-tonestyles-container-bulk').find('.wtai-char-count-wrap .wtai-char-count').text('0');
            }
        } else if ( dataType == 'custom-tone' ) {
            $('.wtai-product-tonestyles-container-bulk').closest('.wtai-product-tones-wrap').find('.wtai-product-cb').prop('checked', false);
        }

        if ( cb.hasClass('wtai-product-styles-cb') && ( typeof dataType === 'undefined' || dataType === '' || dataType != 'custom-style' ) ) {
            $('.wtai-product-tonestyles-container-bulk').find('input.wtai-custom-style-cb').prop('checked', false);
            $('.wtai-product-tonestyles-container-bulk').find('.wtai-custom-style-text').val('');
            $('.wtai-product-tonestyles-container-bulk').find('.wtai-custom-style-text').removeClass('warning');
            $('.wtai-product-tonestyles-container-bulk').find('.wtai-char-count').text('0');

            //console.log('uncheck custom?');
            
        } else if ( dataType == 'custom-style' ) {
            $('.wtai-product-tonestyles-container-bulk').closest('.wtai-product-styles-wrap').find('.wtai-product-cb').prop('checked', false);
        }
        
        if( selected > 0 ) {
            cb.closest('.wtai-product-all-trigger').find('input[type="checkbox"]').removeClass('warning'); 
        } else {
            if( $(this).closest('.wtai-product-all-trigger.wtai-product-audiences-wrap').length > 0 ){
                //do not check required if audience
            }
            else{
                cb.closest('.wtai-product-all-trigger').find('input[type="checkbox"]').addClass('warning'); 
            }
        }

        // Remove warning for audiences.
        if( $(this).closest('.wtai-product-all-trigger.wtai-product-audiences-wrap').length > 0 ){
            $(this).closest('.wtai-product-all-trigger.wtai-product-audiences-wrap').find('.wtai-product-cb').removeClass('warning');
        }

        var bulkWrapper = $('.wtai-product-tonestyles-container-bulk');

        var tones = [];
        bulkWrapper.find('.wtai-product-tones-wrap .wtai-product-item').each(function() {
            var cb = $(this).find('.wtai-product-cb');
            if (cb.is(':checked') == true) {
                var value = cb.val();
                tones.push(value);
            }
        });

        var customToneCb = bulkWrapper.find('.wtai-product-tones-wrap').find('input.wtai-custom-tone-cb');
        var customToneText = bulkWrapper.find('.wtai-product-tones-wrap').find('input#wtai-custom-tone-text').val();
        if( customToneCb.is(':checked') == true ){
            customToneCb = customToneCb.val();
            customToneText = customToneText;
            tones = [];
        } else {
            customToneCb = '';
            customToneText = '';
        }

        var style_radio = bulkWrapper.find('.wtai-product-styles-wrap').find('input:checked').val();

        if( style_radio == 'wtaCustom' || style_radio == 'wtaRefprod' ) {
            style = '';
            if( style_radio == 'wtaCustom' ) {
                customStyleCb = style_radio;
                customStyleText = bulkWrapper.find('.wtai-product-styles-wrap').find('input#wtai-custom-style-text').val();
            } else if ( style_radio == 'wtaRefprod' ) {
                customStyleRefprod = style_radio;
                customStyleRefprodsel = bulkWrapper.find('.wtai-product-styles-wrap').find('select.wtai-custom-style-ref-prod-sel').val();
            }
        } else {
            style = style_radio;
        }

        //audiences
        var audiences = [];
        bulkWrapper.find('.wtai-product-audiences-wrap .wtai-product-item').each(function() {
            var cb = $(this).find('.wtai-product-cb');
            if (cb.is(':checked') == true) {
                var value = cb.val();
                audiences.push(value);
            }
        });

        // Handling check all for select all cb.
        if( cb.hasClass('wtai-product-tones-cb') ){
            var allCheckedCount = cb.closest('.wtai-product-tones-wrap').find('.wtai-product-cb:checked').length;
            var totalCount = cb.closest('.wtai-product-tones-wrap').find('.wtai-product-cb').length;

            if( allCheckedCount == totalCount ){
                bulkWrapper.find('.wtai-product-tones-wrap .wtai-product-cb-all').prop('checked', true);
            } else {
                bulkWrapper.find('.wtai-product-tones-wrap .wtai-product-cb-all').prop('checked', false);
            }

            bulkWrapper.find('.wtai-product-tones-wrap .wtai-custom-tone-cb').prop('checked', false).trigger('change');
        } else if ( cb.hasClass('wtai-product-styles-cb') ) {
            // Check select all tones if it is all checked or not
            var allCheckedCount = $('.wtai-tb-window-modal-generate .wtai-product-tones-wrap').find('.wtai-product-cb:checked:not(:disabled)').length;
            var totalCount = $('.wtai-tb-window-modal-generate .wtai-product-tones-wrap').find('.wtai-product-cb:not(:disabled)').length;

            if( allCheckedCount == totalCount ){
                bulkWrapper.find('.wtai-product-tones-wrap .wtai-product-cb-all').prop('checked', true);
            } else {
                bulkWrapper.find('.wtai-product-tones-wrap .wtai-product-cb-all').prop('checked', false);
            }
        }
        
        // Do actual saving of user preference.
        var parentModal = $(this).closest('.wtai-tb-window-modal-generate');

        updateBulkUserPreference( parentModal );
    });

    // Update bulk user preference when updating options in the bulk popup.
    $(document).on('blur.wtai', '.wtai-tb-window-modal-generate .wtai-bulk-other-details', function (e) {
        var trimmedValue = $(this).val().trim();

        $(this).val(trimmedValue).trigger('change');

        var parentModal = $(this).closest('.wtai-tb-window-modal-generate');

        updateBulkUserPreference( parentModal );
    });

    // Update bulk user preference when updating options in the bulk popup.
    $(document).on('change.wtai', '.wtai-tb-window-modal-generate .wtai-product-cb-all, .wtai-tb-window-modal-generate .wtai-product-attr-cb, .wtai-tb-window-modal-generate #wtai-use-ranking-keywords', function (e) {
        var parentModal = $(this).closest('.wtai-tb-window-modal-generate');

        updateBulkUserPreference( parentModal );
    });

    // Event to render suggested audience
    $(document).on('wtai_update_bulk_user_preference.wtai', function (e) {
        e.stopImmediatePropagation();

        var parentModal = $('.wtai-tb-window-modal-generate');

        updateBulkUserPreference( parentModal );
    });

    $(document).on('change.wtai', '.wtai-tb-window-modal-generate .wtai-custom-style-cb, .wtai-tb-window-modal-generate .wtai-custom-tone-cb', function(){
        set_disallowed_combinations_bulk();
    });

    $(document).on('click.wtai', '.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="checkbox"], .thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="radio"]', function () {
        set_disallowed_combinations_bulk();
    });

    function updateBulkUserPreference( parentModal ) {
        if ( parentModal.length <= 0 ) {
            return;
        }

        if ( parentModal.find('.wtai-bulk-restore-global-settings-cta').hasClass('wtai-restoring-global-settings')) {
            return;
        }

        parentModal.find('.wtai-bulk-restore-global-settings-cta').addClass('wtai-saving-ongoing');

        var is_ko_only = 0;
        if ( parentModal.hasClass('wtai-tb-window-modal-keyword-analysis') ) {
            is_ko_only = 1;
        }

        var tones = [];
        parentModal.find('.wtai-product-tones-cb:checked').each(function () {
            tones.push($(this).val());
        });

        var customToneCb = parentModal.find('.wtai-product-tones-wrap').find('input.wtai-custom-tone-cb');
        var customToneText = parentModal.find('.wtai-product-tones-wrap').find('input#wtai-custom-tone-text').val();
        if( customToneCb.is(':checked') == true ){
            customToneCb = customToneCb.val();
            customToneText = customToneText;
            tones = [];
        } else {
            customToneCb = '';
            customToneText = '';
        }

        var style = '';
        parentModal.find('.wtai-product-styles-cb:checked').each(function () {
            style = $(this).val();
        });

        var customStyleCb = '';
        var customStyleText = '';
        var style_radio = parentModal.find('.wtai-product-styles-wrap').find('input:checked').val();
        if( style_radio == 'wtaCustom' ) {
            style = '';
            if( style_radio == 'wtaCustom' ) {
                customStyleCb = style_radio;
                customStyleText = parentModal.find('.wtai-product-styles-wrap').find('input#wtai-custom-style-text').val();
            }
        }

        var audiences = [];
        parentModal.find('.wtai-product-audiences-cb:checked').each(function () {
            audiences.push($(this).val());
        });

        var product_attributes = [];
        parentModal.find('.wtai-product-attributes-container .wtai-product-attr-cb:checked').each(function () {
            product_attributes.push($(this).val());
        });

        var special_instructions = parentModal.find('.wtai-bulk-other-details').val();

        var use_ranked_keywords = 0;
        if (parentModal.find('#wtai-use-ranking-keywords').is(':checked')) {
            use_ranked_keywords = 1;
        }

        var saveKo = 0;
        if( parentModal.find('.wtai-keyword-search-intent-cb').length > 0 ){
            saveKo = 1;
        }
        
        var no_of_clusters = parentModal.find('#wtai-no-cluster-based-pipeline-input').val();

        var automatically_optimize_keywords = 0;
        if (parentModal.find('#wtai-bulk-keyword-auto-optimize-cb').is(':checked')) {
            automatically_optimize_keywords = 1;
        }

        var search_intent = [];
        parentModal.find('.wtai-keyword-search-intent-cb:checked').each(function () {
            search_intent.push($(this).val());
        });

        var automatic_text_optimization = '';
        if (parentModal.find('.wtai-bulk-keyword-item-automatic-text-optimization-wrap .wtai-automatic-text-optimization-option-cb:checked').length) {
            automatic_text_optimization = parentModal.find('.wtai-bulk-keyword-item-automatic-text-optimization-wrap .wtai-automatic-text-optimization-option-cb:checked').val();
        }

        // Bulk reference product.
        var referenceProductData = '';
        var referenceProductID = 0;

        try{
            if ( parentModal.find('select.wtai-bulk-custom-style-ref-product-select').length ) {
                referenceProductData = parentModal.find('select.wtai-bulk-custom-style-ref-product-select').val();

                if (referenceProductData != '' && referenceProductData != null ) {
                    var referenceProductArr = referenceProductData.split('-');
                    referenceProductID = referenceProductArr[0];
                }
            }
        } catch(err){
            //console.log('err ', err);
        }        

        if (saveBulkUserPerferenceAJAX != null) {
            saveBulkUserPerferenceAJAX = saveBulkUserPerferenceAJAX.abort();
        }

        // Sync selected options for bulk generate and KO only.
        syncBulkKOOptionSelections( parentModal );

        var bulk_type = '';
        if ( parentModal.hasClass('wtai-tb-window-modal-keyword-analysis') ) {
            bulk_type = 'bulk_keyword_analysis';
        } else {
            if( parentModal.hasClass('wtai-modal-bulk_full_automation') ){
                bulk_type = 'bulk_full_automation';
            } else if( parentModal.hasClass('wtai-modal-bulk_generate_rewrite') ){  
                bulk_type = 'bulk_generate_rewrite';
            }
        }

        var wtai_nonce = get_wp_nonce();

        saveBulkUserPerferenceAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_CATEGORY_BULK_OBJ.ajax_url,
            data: {
                action: 'wtai_save_bulk_user_preference',
                wtai_nonce: wtai_nonce,
                bulk_type: bulk_type,
                tones: tones.join(','),
                style: style,
                audiences: audiences.join(','),
                product_attributes: product_attributes.join(','),
                special_instructions: special_instructions,
                use_ranked_keywords: use_ranked_keywords,
                no_of_clusters: no_of_clusters,
                automatically_optimize_keywords: automatically_optimize_keywords,
                search_intent: search_intent.join(','),
                automatic_text_optimization: automatic_text_optimization,
                is_ko_only: is_ko_only,
                save_ko: saveKo,
                customToneCb: customToneCb,
                customToneText: customToneText,
                customStyleCb: customStyleCb,
                customStyleText: customStyleText,
                record_type: 'category',
            },
            success: function (data) {
                if (data.message != '') {
                    if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                        $('.wtai-table-list-wrapper').find('#message').remove();
                    }
                    $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + data.message + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));

                    $('#TB_closeWindowButton').click();
                }

                saveBulkUserPerferenceAJAX = null;

                parentModal.find('.wtai-bulk-restore-global-settings-cta').removeClass('wtai-saving-ongoing');
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    // Sync selected options for bulk generate and KO only.
    function syncBulkKOOptionSelections( parentModal ){
        //console.log('called syncBulkKOOptionSelections');

        // Start: Sync text types.
        if( parentModal.find('.wtai-product-textfield-wrap .wtai-product-attr-cb').length > 0 ){         
            var current_selected_text_types = [];
            parentModal.find('.wtai-product-textfield-wrap .wtai-product-attr-cb:checked').each(function(){
                current_selected_text_types.push( $(this).val() );
            });

            $('.wtai-bulk-generate-modal .wtai-product-textfield-wrap .wtai-product-attr-cb').each(function(){
                if( current_selected_text_types.includes( $(this).val() ) ){
                    $(this).prop('checked', true);
                } else {
                    $(this).prop('checked', false);
                }
            });

            // Set select all checked state.
            $('.wtai-bulk-generate-modal').each(function(){
                var total_checked_ctr = $(this).find('.wtai-product-textfield-wrap .wtai-product-attr-cb:checked').length;
                var total_item_ctr = $(this).find('.wtai-product-textfield-wrap .wtai-product-attr-cb').length;
                if( total_checked_ctr >= total_item_ctr ){
                    $(this).find('.wtai-product-textfield-wrap .wtai-product-cb-all').prop('checked', true);
                } else {
                    $(this).find('.wtai-product-textfield-wrap .wtai-product-cb-all').prop('checked', false);
                }
            });
        }
        // End: Sync text types.

        // Start: Sync tones.
        if( parentModal.find('.wtai-product-tones-wrap .wtai-product-tones-cb').length > 0 ){         
            var current_selected_tones = [];
            parentModal.find('.wtai-product-tones-wrap .wtai-product-tones-cb:checked').each(function(){
                current_selected_tones.push( $(this).val() );
            });

            $('.wtai-bulk-generate-modal .wtai-product-tones-wrap .wtai-product-tones-cb').each(function(){
                if( current_selected_tones.includes( $(this).val() ) ){
                    $(this).prop('checked', true);
                } else {
                    $(this).prop('checked', false);
                }
            });

            // Set select all checked state.
            $('.wtai-bulk-generate-modal').each(function(){
                var total_checked_ctr = $(this).find('.wtai-product-tones-wrap .wtai-product-tones-cb:checked').length;
                var total_item_ctr = $(this).find('.wtai-product-tones-wrap .wtai-product-tones-cb').length;
                if( total_checked_ctr >= total_item_ctr ){
                    $(this).find('.wtai-product-tones-wrap .wtai-product-cb-all').prop('checked', true);
                } else {
                    $(this).find('.wtai-product-tones-wrap .wtai-product-cb-all').prop('checked', false);
                }
            });
        }
        // End: Sync tones.

        // Start: Sync styles.
        if( parentModal.find('.wtai-product-styles-wrap .wtai-product-styles-cb').length > 0 ){         
            var current_selected_styles = [];
            parentModal.find('.wtai-product-styles-wrap .wtai-product-styles-cb:checked').each(function(){
                current_selected_styles.push( $(this).val() );
            });

            $('.wtai-bulk-generate-modal .wtai-product-styles-wrap .wtai-product-styles-cb').each(function(){
                if( current_selected_styles.includes( $(this).val() ) ){
                    $(this).prop('checked', true);
                } else {
                    $(this).prop('checked', false);
                }
            });
        }
        // End: Sync styles.

        // Start: Sync audiences.
        if( parentModal.find('.wtai-product-audiences-wrap .wtai-product-audiences-cb').length > 0 ){         
            var current_selected_audiences = [];
            parentModal.find('.wtai-product-audiences-wrap .wtai-product-audiences-cb:checked').each(function(){
                current_selected_audiences.push( $(this).val() );
            });

            $('.wtai-bulk-generate-modal .wtai-product-audiences-wrap .wtai-product-audiences-cb').each(function(){
                if( current_selected_audiences.includes( $(this).val() ) ){
                    $(this).prop('checked', true);
                } else {
                    $(this).prop('checked', false);
                }
            });

            // Set select all checked state.
            $('.wtai-bulk-generate-modal').each(function(){
                var total_checked_ctr = $(this).find('.wtai-product-audiences-wrap .wtai-product-audiences-cb:checked').length;
                var total_item_ctr = $(this).find('.wtai-product-audiences-wrap .wtai-product-audiences-cb').length;
                if( total_checked_ctr >= total_item_ctr ){
                    $(this).find('.wtai-product-audiences-wrap .wtai-product-cb-all').prop('checked', true);
                } else {
                    $(this).find('.wtai-product-audiences-wrap .wtai-product-cb-all').prop('checked', false);
                }
            });
        }
        // End: Sync audiences.

        // Start: Sync product attributes.
        if( parentModal.find('.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb').length > 0 ){         
            var current_selected_attributes = [];
            parentModal.find('.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb:checked').each(function(){
                current_selected_attributes.push( $(this).val() );
            });

            $('.wtai-bulk-generate-modal .wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb').each(function(){
                if( current_selected_attributes.includes( $(this).val() ) ){
                    $(this).prop('checked', true);
                } else {
                    $(this).prop('checked', false);
                }
            });

            // Set select all checked state.
            $('.wtai-bulk-generate-modal').each(function(){
                var total_checked_ctr = $(this).find('.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb:checked').length;
                var total_item_ctr = $(this).find('.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb').length;
                if( total_checked_ctr >= total_item_ctr ){
                    $(this).find('.wtai-bulk-prod-attribute-wrapper .wtai-product-cb-all').prop('checked', true);
                } else {
                    $(this).find('.wtai-bulk-prod-attribute-wrapper .wtai-product-cb-all').prop('checked', false);
                }
            });
        }
        // End: Sync product attributes.

        // Start: Sync special instructions.
        if( parentModal.find('#wtai-bulk-other-details').length > 0 ){
            var special_instructions = parentModal.find('#wtai-bulk-other-details').val();

            $('.wtai-bulk-generate-modal #wtai-bulk-other-details').val( special_instructions ).trigger('change');
        }
        // End: Sync special instructions.

        // Start: Sync search intents.
        if( parentModal.find('.wtai-keyword-search-intent-cb').length > 0 ){
            var current_selected_search_intent = [];
            parentModal.find('.wtai-keyword-search-intent-cb:checked').each(function(){
                current_selected_search_intent.push( $(this).val() );
            });

            $('.wtai-bulk-generate-modal .wtai-keyword-search-intent-cb').each(function(){
                var parent_cb = $(this).closest('.wtai-bulk-keyword-search-intent-option-item');
                if( current_selected_search_intent.includes( $(this).val() ) ){ 
                    parent_cb.addClass('wtai-active');
                    $(this).prop('checked', true);
                } else {
                    parent_cb.removeClass('wtai-active');
                    $(this).prop('checked', false);
                }
            });
        }
        // End: Sync search intents.

        // Start: Sync no of clusters.
        if( parentModal.find('#wtai-no-cluster-based-pipeline-input').length > 0 ){
            var no_of_clusters = parentModal.find('#wtai-no-cluster-based-pipeline-input').val();
            $('.wtai-bulk-generate-modal #wtai-no-cluster-based-pipeline-input').val( no_of_clusters );
        }
        // End: Sync no of clusters.

        // Start: Sync automatic text optimization.
        if( parentModal.find('.wtai-automatic-text-optimization-option-cb').length > 0 ){
            var automatic_text_optimization = parentModal.find('.wtai-automatic-text-optimization-option-cb:checked').val();
            
            $('.wtai-bulk-generate-modal .wtai-automatic-text-optimization-option-cb').each(function(){
                if( $(this).val() == automatic_text_optimization ){
                    $(this).prop('checked', true);
                } else {
                    $(this).prop('checked', false);
                }
            });
        }
        // End: Sync automatic text optimization.
    }

    $(document).on('click.wtai', '.wtai-bulk-restore-global-settings-cta', function (e) {
        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        var parentModal = $(this).closest('.wtai-tb-window-modal-generate');

        var is_ko_only = 0;
        var bulk_type = '';
        if ( parentModal.hasClass('wtai-tb-window-modal-keyword-analysis') ) {
            is_ko_only = 1;
            bulk_type = 'bulk_keyword_analysis';
        } else {
            if( parentModal.hasClass('wtai-modal-bulk_full_automation') ){
                bulk_type = 'bulk_full_automation';
            } else if( parentModal.hasClass('wtai-modal-bulk_generate_rewrite') ){  
                bulk_type = 'bulk_generate_rewrite';
            }
        }

        //console.log("bulk_type ", bulk_type);

        $('#TB_window').addClass('wtai-tb-window-modal-generate-loading');

        parentModal.find('.wtai-bulk-restore-global-settings-cta').addClass('wtai-restoring-global-settings');

        reloadBulkUserPreference( bulk_type, reset = 1 );
    });

    $(document).on('wtaEnableBulkLoaderOthers.wtai', function (e, messageEntry) {
        e.stopImmediatePropagation();

        var total = parseInt( messageEntry.encodedMsg.total );
        var postIDs = messageEntry.encodedMsg.queuedIds;
        var streamSubType = messageEntry.encodedMsg.subType;
        var requestID = messageEntry.encodedMsg.id;
        var automatically_optimize_keywords = 0;
        var bulk_modal_type = 'generate';

        var userName = messageEntry.encodedMsg.userName;

        var parentContainer = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-user-email="' + userName + '"]');

        // Maybe check bulk actions.
        if( parentContainer.length <= 0 ){       
            var auto_transfer = 0;   
            if( streamSubType == '1' ){
                automatically_optimize_keywords = 1;
                auto_transfer = 1;
            } else if( streamSubType == '2' ){
                automatically_optimize_keywords = 0;
                bulk_modal_type = 'bulk_ko_only';
            }

            var bulkInternalID = buildUniqueBulkInternalID();

            loader_generate_temp_container(total, postIDs, bulk_modal_type, automatically_optimize_keywords, bulkInternalID, auto_transfer);

            if( $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).length > 0 ){
                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-request-id', requestID);
            }

            var wrapper = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container[data-request-id="' + requestID + '"]');

            wrapper.addClass('wtai-loading-estimate-time-container-generate');
            wrapper.attr('data-user-email', userName);
            wrapper.find('.wtai-generate-username').html(userName);

            if( $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).length > 0 ){
                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-request-id', requestID);
            }
        }
    });

    $(document).on('wtaEnableWTAUserList.wtai', function (e, messageEntry) {
        e.stopImmediatePropagation();

        var completedIds = messageEntry.encodedMsg.completedIds;
        var queuedIds = messageEntry.encodedMsg.queuedIds;
        var runningIds = messageEntry.encodedMsg.runningIds;
        var bulk_completed = parseInt( messageEntry.encodedMsg.completed );
        var bulk_total = parseInt( messageEntry.encodedMsg.total );
        var requestStatus = messageEntry.encodedMsg.status;

        if ( queuedIds.length && requestStatus != 'Failed' ) {
            $.each(queuedIds, function (index, productID) {
                if ($('#the-list #wtai-table-list-' + productID).length) {
                    $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                    //$('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('checked', false);
                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
                    $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('wtai-disabled-button');
                }
            });
        }

        if ( runningIds.length && requestStatus != 'Failed' ) {
            $.each(runningIds, function (index, productID) {
                if ($('#the-list #wtai-table-list-' + productID).length) {
                    $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
                    $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('wtai-disabled-button');
                }
            });
        }
    });

    $(document).on('wtaLoadBulktransferTempLoader.wtai', function (e, messageEntry) {
        e.stopImmediatePropagation();

        var total = parseInt( messageEntry.encodedMsg.total );
        var record_ids = messageEntry.encodedMsg.queuedIds;
        var user_email = messageEntry.encodedMsg.userName;

        loader_transfer_temp_container(total, record_ids, user_email);
    });

    $(document).on('wtaiBulkProgressBarNoticeLabelUpdate', function(){
        updateBulkProgressBarNoticeLabel();
    });

    disable_bulk_non_pro_options();
    function disable_bulk_non_pro_options(){
        if( $('.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select').length ){
            $('.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select option[value="wtai_bulk_full_automation"]').prop('disabled', true);
            $('.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select option[value="wtai_bulk_keyword_analysis"]').prop('disabled', true);

            $('.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select option[value="wtai_bulk_full_automation"]').text(WTAI_CATEGORY_BULK_OBJ.bulkFullaLtomationLabelStarter);
            $('.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select option[value="wtai_bulk_keyword_analysis"]').text(WTAI_CATEGORY_BULK_OBJ.bulkKOLabelStarter);

            $('.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select option[value="wtai_bulk_full_automation"],.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select option[value="wtai_bulk_keyword_analysis"]')
                .css({
                'color': '#acc9e1',       // light gray
            });

            // Handling for bulk generate tab content premium features.
            $('.wtai-bulk-voice-style-trained-ai-model-wrap').addClass('wtai-disabled-premium-feature');
            $('.wtai-bulk-voice-type-radio[value="trained-ai-model"]').prop('disabled', true);
            $('.wtai-bulk-trained-ai-model-select').prop('disabled', true);
        } else {
            $('.wtai-bulk-action-option-wrap select option[value="wtai_bulk_full_automation"]').prop('disabled', false);
            $('.wtai-bulk-action-option-wrap select option[value="wtai_bulk_keyword_analysis"]').prop('disabled', false); 

            $('.wtai-bulk-action-option-wrap select option[value="wtai_bulk_full_automation"]').text(WTAI_CATEGORY_BULK_OBJ.bulkFullaLtomationLabelPro);
            $('.wtai-bulk-action-option-wrap select option[value="wtai_bulk_keyword_analysis"]').text(WTAI_CATEGORY_BULK_OBJ.bulkKOLabelPro);

            $('.wtai-bulk-action-option-wrap select option[value="wtai_bulk_full_automation"],.wtai-bulk-action-option-wrap select option[value="wtai_bulk_keyword_analysis"]')
                .css({
                'color': '',       // light gray
            });

            // Handling for bulk generate tab content premium features.
            $('.wtai-bulk-voice-style-trained-ai-model-wrap').removeClass('wtai-disabled-premium-feature');
            $('.wtai-bulk-voice-type-radio[value="trained-ai-model"]').prop('disabled', false);
            $('.wtai-bulk-trained-ai-model-select').prop('disabled', false);
        }
    }

    $(document).on('wtaiBulkNonProOptionsUpdate', function(){
        disable_bulk_non_pro_options();
    });

    $(document).on('keydown.wtai keyup.wtai change.wtai', '.wtai-additional-prompt-wrap .wtai-max-length-field', function () {
        var xval = $(this).val();
        var charLength = xval.length;

        $(this).closest('.wtai-additional-prompt-wrap').find('.wtai-char-count-wrap .wtai-additional-prompt-count').html(charLength);
    });

    // Note: Common function
    $(document).on('keydown.wtai keyup.wtai change.wtai', '.wtai-char-count-bulk-parent-wrap .wtai-max-length-field', function () {
        var xval = $(this).val();
        var charLength = xval.length;

        $(this).closest('.wtai-char-count-bulk-parent-wrap').find('.wtai-char-count-wrap .wtai-char-count-bulk').html(charLength);
    }); 

    function handleAjaxError(jqXHR, textStatus, errorThrown) {
        if (textStatus == 'abort') {
            return; // Lets not clear the ajax when aborting request.
        }

        try {
            if (textStatus !== 'abort') {
                //console.log('AJAX Error:', textStatus, errorThrown);
            }
    
            // Cleanup any related resources
            //console.log('AJAX aborted because of error ' + textStatus, errorThrown);
        } catch (error) {
            //console.log('AJAX aborted because of error ', error);
        }        
        
        clearAjaxRequests();
    }

    // Add this function to properly abort and clear AJAX requests
    function clearAjaxRequests() {
        const ajaxRequests = [
            bulkGenerateTextFieldSaveAJAX,
            bulkTransferTextFieldSaveAJAX,
            reloadDataAJAX,
            bulkGenerateAJAX,
            transferGridAJAX,
        ];

        try{
            ajaxRequests.forEach(request => {
                if (request && request.state() === 'pending') {
                    //console.log('request aborted? ',request );
                    request.abort();
                }
            });
        } catch( error ){
        }        

        // Clear references
        bulkGenerateTextFieldSaveAJAX = null;
        bulkTransferTextFieldSaveAJAX = null;
        reloadDataAJAX = null;
        bulkGenerateAJAX = null;
        transferGridAJAX = null;
    }

    function hideBulkLoader(){
        // Hide the loader.
        $('#wtai-loader-estimated-time .wtai-job-list-wrapper').html('');
        $('#wtai-loader-estimated-time').hide();
    }

    $(document).on('wtaiDisplayBulkGenerateTempLoader.wtai', function (e, messageEntry) {
        e.stopImmediatePropagation();  

        //console.log('wtaiDisplayBulkGenerateTempLoader', messageEntry);

        var total = parseInt( messageEntry.encodedMsg.total );
        var queuedIds = messageEntry.encodedMsg.queuedIds;
        var runningIds = messageEntry.encodedMsg.runningIds;
        var sub_type = parseInt( messageEntry.encodedMsg.subType );
        var requestID = messageEntry.encodedMsg.id;
        var userName = messageEntry.encodedMsg.userName;
        
        var bulk_modal_type = 'bulk_generate';
        var auto_transfer = 0;
        if( sub_type == 2 ){
            bulk_modal_type = 'bulk_ko_only';
        } else if( sub_type == 1 ){
            auto_transfer = 1;
        }

        var automatically_optimize_keywords = 0;
        var bulkInternalID = buildUniqueBulkInternalID();

        loader_generate_temp_container( total, runningIds, bulk_modal_type, automatically_optimize_keywords, bulkInternalID, auto_transfer );

        // Replace the request id and email of the temp loader container.
        if( $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).length > 0 ){
            $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-request-id', requestID);
            $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-user-email', userName);
        }
    });

    // Then add this function somewhere in your code (you can add it near the displayDisabledAltTextToolTip function around line 21658)
    function initializeEmptyTrainedAIModelBulkTooltip() {
        // Remove existing tooltip if it exists
        $('.wtai-bulk-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').each(function() {
            if ($(this).hasClass('tooltipstered')) {
                $(this).tooltipster('destroy');
            }
        });
    
        // Initialize tooltip for empty trained AI model wrap
        $('.wtai-bulk-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').tooltipster({
            'theme': 'tooltipform-default',
            'arrow': true,
            debug: false,
            contentAsHTML: true,
            interactive: true,  // Allow interaction with tooltip content
            autoClose: false,   // Don't auto-close, stay open for clicking
            trigger: 'custom',
            triggerOpen: {
                click: true,
                touchstart: true,
                tap: true
            },
            triggerClose: {
                tap: true,
                touchleave: true,
                scroll: true,
                click: true  // Close when clicking outside or clicking the element again
            },
            functionReady: function () {
                var offset = $(this).offset();
                $(".tooltipster-base").offset(offset);
            },
        });
    
        // Set tooltip content with link
        var tooltipContent = WTAI_CATEGORY_BULK_OBJ.emptyModelTooltip;
        
        $('.wtai-bulk-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').tooltipster('content', tooltipContent);
    
        // Enable tooltip on hover
        $('.wtai-bulk-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').hover(function () {
            try {
                if ($(this).closest('.wtai-bulk-trained-ai-model-wrap').hasClass('wtai-empty-trained-ai-model-wrap')) {
                    $(this).tooltipster('enable');
                } else {
                    $(this).tooltipster('disable');
                }
            } catch (e) {
                // Tooltip not initialized yet
            }
        }, function () {
            // Don't disable on mouseleave - let interactive mode handle it
            // This allows the tooltip to stay open when hovering over it
        });
    
        // Enable tooltip
        $('.wtai-bulk-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').tooltipster('enable');
    }
});

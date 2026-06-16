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
    var transferGridAJAX = null;
    var queueGenerateTimer;
    var pollBackgroundTimer;
    var bulkGenerateAJAX = null;
    var reloadDataAJAX = null;
    var pollBackgroundAJAX = null;
    var bulkTransferCancelled = false;
    var bulkGenerateOneOngoing = false;
    var bulkGenerateTextFieldSaveAJAX = null;
    var bulkTransferTextFieldSaveAJAX = null;
    var referenceProductLazyLoadAJAX = null;
    var referenceProductBulkLazyLoadAJAX = null;
    var productEditFormHtml = '';
    var singleGenerationErrorFields = [];
    var ajaxBulkRequests = [];
    var saveBulkUserPerferenceAJAX = null;
    var bulkCloseInitiated = false;
    var fetchFreshTextFromAPIAJAX = null;
    var fetchFreshTextAltFromAPIAJAX = null;
    var bulkGenerateInitiatedAJAX = null;
    var bulkTransferInitiatedAJAX = null;
    var singleGenerateAJAX = null;
    var processImageSingleAJAX = null;
    var processImageBulkAJAX = null;
    var imageProcessAjaxArray = [];
    var wtaiSetTimeoutArray = [];
    var checkSingleKOOnlyStatusAJAX = null;
    var checkSingleGenerateStatusAJAX = null;
    var singleDataLoadedCounter = 0;
    var proceedMismatchFilterAndProductSelections = false;
    var bulkGenerateOngoing = false;
    var bulkGenerateOngoingIDs = null;
    var recordSingleProductAttr = null;
    var lastGenerationTypeSelected = null;
    var singleEditOpenState = null;
    window.WTAISingleTransferInProgress = false;

    // Add throttling to scroll handlers
    function throttle(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        }
    }

    function beginSingleEditOpenState() {
        $('.wtai-edit-product-line').find('.wtai-single-edit-open-error').remove();

        singleEditOpenState = {
            productData: {
                settled: false,
                success: false
            },
            singleProductDataText: {
                settled: false,
                success: false
            }
        };
    }

    function markSingleEditOpenStateSuccess(requestKey) {
        if (!singleEditOpenState || !singleEditOpenState[requestKey]) {
            return;
        }

        singleEditOpenState[requestKey].success = true;
    }

    function settleSingleEditOpenState(requestKey) {
        if (!singleEditOpenState || !singleEditOpenState[requestKey]) {
            return;
        }

        singleEditOpenState[requestKey].settled = true;

        if (!singleEditOpenState.productData.settled || !singleEditOpenState.singleProductDataText.settled) {
            return;
        }

        finalizeSingleEditOpenState();
    }

    function finalizeSingleEditOpenState() {
        if (!singleEditOpenState) {
            return;
        }

        var hasFailures = !singleEditOpenState.productData.success || !singleEditOpenState.singleProductDataText.success;
        singleEditOpenState = null;

        if (hasFailures) {
            recoverSingleEditOpenStateFailure();
            return;
        }

        if ($('.wtai-loading-metabox').length > 0) {
            $('#postbox-container-2').find('.wtai-metabox.wtai-loading-metabox').each(function () {
                $(this).removeClass('wtai-loading-metabox');
                $(this).removeClass('wtai-disabled-click');
                $(this).find('.wtai-checkboxes').removeClass('disabled');
                $(this).find('.wtai-checkboxes').prop('disabled', false);
            });
        }

        $('.wtai-slide-right-text-wrapper').find('.wtai-close').removeClass('wtai-pending');
        $('.wtai-slide-right-text-wrapper').find('.wtai-history').removeClass('wtai-pending');
        $('.wtai-slide-right-text-wrapper').find('.wtai-init-fields').each(function () {
            $(this).removeClass('disabled');
            $(this).prop('disabled', false);
        });
    }

    function recoverSingleEditOpenStateFailure() {
        singleDataLoadedCounter = 0;

        if ($('.wtai-edit-product-line').find('.wtai-single-edit-open-error').length > 0) {
            $('.wtai-edit-product-line').find('.wtai-single-edit-open-error').remove();
        }

        $('.wtai-slide-right-text-wrapper').removeClass('wtai-disabled-click');
        $('.wtai-slide-right-text-wrapper').find('.wtai-close').removeClass('wtai-pending');
        $('.wtai-slide-right-text-wrapper').find('.wtai-history').removeClass('wtai-pending');
        $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');

        $('.wtai-global-loader').removeClass('wtai-is-active');
        $('.wtai-ai-logo').removeClass('wtai-hide');
        $('.wtai-wp-filter').removeClass('wtai-filter-loading');

        $('<div id="message" class="wtai-single-edit-open-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.generalNetworkErrorMessage + '</p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
    }

    if (window.WTAIAdminInstalledBootstrap && typeof window.WTAIAdminInstalledBootstrap.init === 'function') {
        var wtaiBootstrapState = window.WTAIAdminInstalledBootstrap.init($, {
            resetImageAltLocalData: reset_image_alt_local_data,
            resetImageBulkAltLocalData: reset_image_bulk_alt_local_data
        });

        if (wtaiBootstrapState && wtaiBootstrapState.productEditFormHtml) {
            productEditFormHtml = wtaiBootstrapState.productEditFormHtml;
        }
    } else {
        reset_image_alt_local_data();
        reset_image_bulk_alt_local_data();
    }

    var wtaiBulkModule = null;
    if (window.WTAIAdminInstalledBulk && typeof window.WTAIAdminInstalledBulk.init === 'function') {
        wtaiBulkModule = window.WTAIAdminInstalledBulk.init($, {
            initializeToolTipForAutoTransferFullAutomation: initializeToolTipForAutoTransferFullAutomation,
            load_disabled_seo_fields_tooltip: load_disabled_seo_fields_tooltip,
            updateSelectedLevelTriggerAction: updateSelectedLevelTriggerAction
        });
    }

    function has_async_response_value(value) {
        if (wtaiBulkModule && typeof wtaiBulkModule.hasAsyncResponseValue === 'function') {
            return wtaiBulkModule.hasAsyncResponseValue(value);
        }

        if (typeof value === 'undefined' || value === null) {
            return false;
        }

        if ($.isArray(value) || typeof value === 'string') {
            return value.length > 0;
        }

        if (typeof value === 'object') {
            return Object.keys(value).length > 0;
        }

        return true;
    }

    // Load bulk modals.
    load_async_modals();
    function load_async_modals() {
        if (wtaiBulkModule && typeof wtaiBulkModule.loadAsyncModals === 'function') {
            wtaiBulkModule.loadAsyncModals();
        }
    }

    $(document).on('click.wtai', function (e) {
        if ($(e.target).closest('.wtai-sort-ideas-btn.wtai-sort-style2').length == 0) {
            if ($('.wtai-sort-idea-filter-wrap').hasClass('wtai-active')) {
                $('.wtai-sort-idea-filter-wrap').removeClass('wtai-active');
            }
        }
        //added by mcr
        if ($(e.target).closest('.wtai-sort-volume-difficulty-select').length == 0) {
            if ($('.wtai-volume-difficulty-dropdown').hasClass('wtai-active')) {
                $('.wtai-volume-difficulty-dropdown').removeClass('wtai-active');
            }
        }
        if ($(e.target).closest('.wtai-slide-right-text-wrapper').length == 0 && $(e.target).closest('#wtai-product-edit-cancel').length == 0 &&
            $(e.target).closest('#wtai-product-generate-forced').length == 0 && $(e.target).closest('#wtai-product-generate-completed').length == 0 &&
            $(e.target).closest('#wtai-loader-estimated-time').length == 0 && $(e.target).closest('#wpwrap').length > 0 && 
            $('#wpwrap').hasClass('wtai-loader') && !$('body').hasClass('wtai-history-open')) {
        }

        if (($(e.target).closest('#wtai-sel-writetext-status').length <= 0) && $(e.target).closest('#wpwrap').length && $('.wtai-status-checkbox-options').hasClass('wtai-open')) {
            $('#wtai-sel-writetext-status > div.wtai-filter-select').trigger('click');
        }

        if ($(e.target).closest('.wtai-postbox-process-wrapper').length == 0) {
            if ($('.wtai-postbox-process-wrapper').hasClass('open')) {
                $('.wtai-postbox-process-wrapper').removeClass('open');
            }
        }
    });

    var wtaHistoryScrollTimer = null;
    var wtaDoingHistoryScroll = false;
    $('.wtai-slide-right-text-wrapper .wtai-history').on('scroll.wtai', function () {
        throttle(function() {
            wtaDoingHistoryScroll = true;

            if (wtaHistoryScrollTimer !== null) {
                clearTimeout(wtaHistoryScrollTimer);
            }

            wtaHistoryScrollTimer = setTimeout(function () {
                wtaDoingHistoryScroll = false;
            }, 500);
        }, 100);
    });

    var wtaHistoryGlobalScrollTimer = null;
    var wtaDoingHistoryGlobalScroll = false;
    $('.wtai-table-list-wrapper .wtai-history').on('scroll.wtai', function () {
        throttle(function() {
            wtaDoingHistoryGlobalScroll = true;

            if (wtaHistoryGlobalScrollTimer !== null) {
                clearTimeout(wtaHistoryGlobalScrollTimer);
            }

            wtaHistoryGlobalScrollTimer = setTimeout(function () {
                wtaDoingHistoryGlobalScroll = false;
            }, 500);
        }, 100);
    });

    $(document).on('mouseup.wtai', function (e) {
        var con_hist = $('.wtai-history'); //popup div
        var con_btn_lp = $('.wtai-link-preview'); //button
        var con_hist_date = $('.ui-datepicker'); //date picker element
        var con_outage_notice = $('.wtai-api-outage-notice'); // floating outage notice

        if (!con_hist_date.is(e.target) && con_hist.has(e.target).length === 0 && $('body').hasClass('wtai-history-open') &&
            !con_btn_lp.is(e.target) && con_btn_lp.has(e.target).length === 0 && $('body').hasClass('wtai-history-open') &&
            !con_hist_date.is(e.target) && con_hist_date.has(e.target).length === 0 &&
            !con_outage_notice.is(e.target) && con_outage_notice.has(e.target).length === 0 &&
            wtaDoingHistoryScroll == false) {
            $('.wtai-slide-right-text-wrapper .wtai-history-single-btn').trigger('click'); // closing popup
        }

        if (con_hist.has(e.target).length === 0 && $('body').hasClass('wtai-history-global-open') &&
            !con_hist_date.is(e.target) && con_hist_date.has(e.target).length === 0 &&
            !con_outage_notice.is(e.target) && con_outage_notice.has(e.target).length === 0 &&
            wtaDoingHistoryGlobalScroll == false) {
            $('.wtai-table-list-wrapper .wtai-history-global').trigger('click');
        }

        var tooltip = $('.wtai-tooltip');
        if (!tooltip.is(e.target) && tooltip.has(e.target).length === 0) {
            $('.wtai-tooltip').removeClass('hover');
        }

        var review_checking = $('.wtai-rewrite-checking-label');
        if (!review_checking.is(e.target) && review_checking.has(e.target).length === 0) {
            $('.wtai-rewrite-checking-label').removeClass('hover');
        }
    });

    var tooltipster_var = {
        content: WTAI_OBJ.loading + '...',
        position: 'top',
        interactive: true,
        //offsetX: '-200px',
        theme: ['tooltipster-default', 'wtai-grid-preview-tooltip'],
        debug: false,
        autoClose: false,
        trigger: 'custom',
        triggerOpen: {
            mouseenter: true,
            click: false,
            touchstart: false,
            tap: false
        },
        triggerClose: {
            mouseleave: true, // debug: false
            tap: true,
            touchleave: true,
            scroll: true // debug: false
        },
        functionAfter: function () {
            $('.tooltipster-base').removeClass('wtai-list-hover');
        },
        functionBefore: function (origin) {
            var rowevent = origin._$origin.closest('tr');
            var colgrp = origin._$origin.attr('data-colgrp');
            var wtai_value = rowevent.find('.wtai_' + colgrp).attr('data-text');
            var wtai_label = rowevent.find('.wtai_' + colgrp).attr('data-colname');
            var value = rowevent.find('.' + colgrp).attr('data-text');
            var label = rowevent.find('.' + colgrp).attr('data-colname');
            var wtai_partial_text = rowevent.find('.wtai_' + colgrp).text();
            var partial_text = rowevent.find('.' + colgrp).text();
            var wtai_nonce = get_product_bulk_nonce();

            //console.log( 'preview wc value: ' + partial_text );
            //console.log( 'preview wtai value: ' + wtai_partial_text );

            // Only show tooltip if current value contains ellipsis.
            if ( ! wtaiHasAnyEllipsis( wtai_partial_text ) && ! wtaiHasAnyEllipsis( partial_text ) ) {
                return false; // Tooltipster: cancel opening.
            }

            var refetch_value = false;
            if (typeof value === 'undefined') {
                refetch_value = true;
            }

            if( ( wtai_value == '' || value == '' ) && ( wtai_partial_text != '' || partial_text != '' ) ){
                refetch_value = true;
            }

            //console.log( 'preview refetch_value: ' + refetch_value );

            if (refetch_value) {
                var row_id = rowevent.data('id');
                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: {
                        action: 'wtai_get_generated_tooltip_text',
                        product_id: row_id,
                        colgrp: colgrp,
                        wtai_nonce: wtai_nonce
                    },
                    success: function (data) {
                        var res_text = '';
                        if (data.text === undefined || data.text === null) {
                            res_text = '';
                        } else {
                            res_text = data.text;
                        }

                        var res_api_text = '';
                        if (data.api_text === undefined || data.api_text === null) {
                            res_api_text = '';
                        } else {
                            res_api_text = data.api_text;
                        }
                        
                        rowevent.find('.' + colgrp).attr('data-text', res_text);
                        rowevent.find('.wtai_' + colgrp).attr('data-text', res_api_text);
                        
                        var html = html_tooltip(wtai_label, res_api_text, label, res_text);

                        $('.tooltipster-base').find('.tooltipster-content').html(html);
                    },
                    error: handleAjaxError,
                    complete: function() {
                        // Clear references
                        this.xhr = null;
                    }
                });
            } else {
                var html = html_tooltip(wtai_label, wtai_value, label, value);
                var intevalbase = setInterval(function () {
                    if ($('.tooltipster-base').find('.tooltipster-content').length > 0) {
                        $('.tooltipster-base').find('.tooltipster-content').html(html);
                        clearInterval(intevalbase);
                    }
                }, 200);

                return html;
            }
        }
    };

    if( $('.tooltip_hover').length > 0 ){
        $('.tooltip_hover').each(function(){
            try{
                if( $(this).hasClass('tooltipstered') ){
                    $(this).tooltipster('destroy');
                }
            } catch( ttError ){
                //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
            }  

            $(this).tooltipster(tooltipster_var);
        });
    }    

    $('.tooltip-help-transfer').each(function () {
        if ($(this).hasClass('enabled_button')) {
            try{
                if( $(this).hasClass('tooltipstered') ){
                    $(this).tooltipster('destroy');
                }
            } catch( ttError ){
                //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
            }  

            $(this).tooltipster({
                'theme': 'tooltipform-default',
                'position': 'top',
                'arrow': true,
                debug: false,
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
        } else {
            $(this).attr('disabled', 'true');
        }
        $(this).hover(function () {
            $(this).attr('tooltip-data', $(this).attr('title'));
            $(this).removeAttr('title');
        }, function () {
            $(this).attr('title', $(this).attr('tooltip-data'));
            $(this).removeAttr('tooltip-data');
        });
    });

    load_generate_filter_tooltip();

    function load_generate_filter_tooltip() {
        $('.tooltip-generate-filter').each(function () {
            try{
                if( $(this).hasClass('tooltipstered') ){
                    $(this).tooltipster('destroy');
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

            //disable this by default
            $(this).tooltipster('disable');
        });

        $('.wtai-generating-cta-overlay').each(function () {
            try{
                if( $(this).hasClass('tooltipstered') ){
                    $(this).tooltipster('destroy');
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

            //disable this by default
            $(this).tooltipster('disable');
        });
    }

    function show_ongoing_generation_tooltip(display = '') {
        var generationType = $('input[name="wtai_cta_generate_type"]:checked').val();
        var elem = 'wtai-generating-cta-overlay-rewrite';
        if (generationType == 'rewrite') {
            elem = 'wtai-generating-cta-overlay-generate';
        }

        try{
            if (display == 'show') {
                $('.' + elem).tooltipster('enable');
            }
            else {
                $('.' + elem).tooltipster('disable');
            }
        }
        catch (err) {
        }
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

    function load_disabled_seo_fields_tooltip() {
        try {
            $('.wtai-product-attr-container .wtai-product-attr-item .wtai-disabled-seo-field, .wtai-ko-product-fields-wrap .wtai-keyword-option-item-wrap.wtai-disabled-seo-field label').each(function () {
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

                $(this).tooltipster('content', '<span class="wtai-disabled-seo-fields-tooltip-content">' + WTAI_OBJ.fieldNotSupportedBySEOTooltip + '</span>' );
                $(this).tooltipster('enable');
            });
        }
        catch (err) {
        }
    }

    function enforce_disabled_seo_metaboxes() {
        $('#postbox-container-2 .wtai-metabox.wtai-disabled-seo-field').each(function () {
            var metabox = $(this);
            var checkbox = metabox.find('.postbox-header .wtai-checkboxes');

            checkbox.prop('checked', false);
            checkbox.prop('disabled', true);
            checkbox.addClass('disabled');
            checkbox.attr('data-checked', '');

            metabox.addClass('closed');
            metabox.find('.postbox-header .handlediv').attr('aria-expanded', 'false');
        });
    }

    function get_selectable_product_metabox_checkboxes() {
        return $('#postbox-container-2 .wtai-metabox')
            .not('.wtai-disabled-seo-field')
            .find('.postbox-header .wtai-checkboxes');
    }

    function is_image_alt_text_selectable(is_premium) {
        var hasAltImages = $('.wtai-image-alt-metabox .wtai-checkboxes-alt').length > 0;
        var isAltTextEnabled = $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('disabled') == false;
        var isPremiumAllowed = typeof is_premium === 'undefined' || is_premium == '1';

        return hasAltImages && isAltTextEnabled && isPremiumAllowed;
    }

    function get_selectable_product_text_type_total(is_premium) {
        var total = get_selectable_product_metabox_checkboxes().length;

        if (is_image_alt_text_selectable(is_premium)) {
            total++;
        }

        return total;
    }

    function get_checked_product_text_type_total(is_premium) {
        var total = get_selectable_product_metabox_checkboxes().filter(':checked').length;

        if (is_image_alt_text_selectable(is_premium) && $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').is(':checked')) {
            total++;
        }

        return total;
    }

    function update_product_select_all_checkbox_state(is_premium) {
        var total = get_selectable_product_text_type_total(is_premium);
        var checkedTotal = get_checked_product_text_type_total(is_premium);

        $('.wtai-checkboxes-all').prop('checked', total > 0 && checkedTotal >= total);
    }

    enforce_disabled_seo_metaboxes();

    load_wtai_max_day_tooltip();

    function load_wtai_max_day_tooltip() {
        $('.wtai-no-activity-days').each(function () {
            try{
                if( $(this).hasClass('tooltipstered') ){
                    $(this).tooltipster('destroy');
                }
            } catch( ttError ){
                //console.log('Skipped Tooltipster destroy, it is not yet initialized.');
            }  
            
            $(this).tooltipster({
                'theme': 'tooltipform-default',
                'position': 'bottom',
                'arrow': true,
                'offsetX': 200,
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
        });
    }

    var date_picker_params = {
        onSelect: function (dateText, inst) {
            var month = parseInt(inst.selectedMonth) + 1;
            if (month < 10) {
                month = '0' + month;
            }

            var day = parseInt(inst.selectedDay);
            if (day < 10) {
                day = '0' + day;
            }
            var date = inst.selectedYear + '-' + month + '-' + day;
            $(this).attr('date-format', date);

            var field = $(this).attr('data-field');

            if (field == 'from') {
                $(this).closest('.wtai-history-filter-form').find('.wtai-history-date-input-to').datepicker('option', 'minDate', dateText);

                var $form = $(this).closest('.wtai-history-filter-form');
                var $historyDateTo = $form.find('.wtai-history-date-input-to');
                var $filterDateTo = $(this).closest('.wtai-history-filter-form').find('.filter-date-to');

                // Get the current "to" date and compare it with the selected "from" date
                var currentToDate = $historyDateTo.datepicker('getDate');
                var selectedFromDate = new Date(inst.selectedYear, inst.selectedMonth, inst.selectedDay);

                if (currentToDate && selectedFromDate > currentToDate) {
                    // If the selected "from" date is after the current "to" date, update "to" date to "from" date
                    $historyDateTo.datepicker('setDate', selectedFromDate);
                    $filterDateTo.datepicker('setDate', selectedFromDate);
                }

                var final_date_to = $(this).closest('.wtai-history-filter-form').find('.wtai-history-date-input-to').datepicker('getDate');
                var final_date_to_string = wtaiFormatDateToYYYYMMDD(final_date_to);

                $(this).closest('.wtai-history-filter-form').find('.wtai-history-date-input-to').attr('date-format', final_date_to_string);
            }
        },
        onClose: function (selectedDate, inst) {
            var field = $(this).attr('data-field');
            if (selectedDate == '' && field == 'from') {
                // Clear the minimum date of the end datepicker if the start datepicker is cleared
                $(this).closest('.wtai-history-filter-form').find('.wtai-history-date-input-to').datepicker('option', 'minDate', null);
            }
        },
        maxDate: new Date() // Today's date
    };

    if ($('.wtai-filter-date').find('.wtai-calendar-field').find('.filter-date').length > 0) {
        $('.wtai-filter-date').find('.wtai-calendar-field').find('.filter-date').datepicker(date_picker_params);
    }

    if ($('.wtai-history').find('.wtai-calendar-field').find('.wtai-history-date-input').length > 0) {
        $('.wtai-history').find('.wtai-calendar-field').find('.wtai-history-date-input').datepicker(date_picker_params);
    }

    $(document).on('click.wtai', '.wtai-history .wtai-history-header-container', function (e) {
        $(this).closest('.wtai-history-wrapper').toggleClass('wtai-active');
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-product-pager-wrapper .button', function (e) {
        if ($(this).hasClass('disabled-nav')) {
            return;
        }

        var button = $(this);

        var number_of_changes_unsave = checkChanges('nav');
        if (number_of_changes_unsave > 0) {
            var type = '';
            if (button.hasClass('wtai-button-prev')) {
                type = 'prev';
            } else {
                type = 'next';
            }
            popupUnsaved(type);
            return false;
        }

        if (button.hasClass('wtai-force-disabled')) {
            return false;
        }

        prev_next_to_button(button);
        e.preventDefault();
    });

    // Note: Common function ?
    (function ($) {
        $.fn.hasScrollBar = function () {
            return this.get(0).scrollHeight > this.height();
        };
    })(jQuery);

    $(document).on('tinymce-editor-init.wtai', function (event, editor) {
        editor.on('change keyup', function () {
            var type = '';
            var editor_id = '';
            if ($('.wtai-bulk-process').length == 0) {
                editor_id = editor.id;
                type = editor_id.replace('wtai-wp-field-input-', '');
                if ($('#wtai-product-details-' + type).length > 0 &&
                    !$('#wtai-product-details-' + type).hasClass('wtai-metabox-update')) {
                    $('#wtai-product-details-' + type).addClass('wtai-metabox-update');
                }
            }

            //var new_content = wp.editor.getContent(editor.id); // Visual tab is active;
            var new_content = tinymce.get(editor.id).getContent({ format: 'raw' }); // Visual tab is active;
            $('#' + editor.id).closest('.postbox').find('.wtai-data-new-text').remove();
            $('#' + editor.id).closest('.postbox').find('.wtai-hidden-text').append('<div class="wtai-data-new-text" style="display:none">' + new_content + '|</div>');

            typeCountMessage(type, editor.getContent({ format: 'text' }));

            try {
                getKeywordOverallDensity();

                if ($('.wtai-page-generate-all').hasClass('wtai-generating') == false) {
                    bulk_transfer_button_behavior();
                    rewrite_toggle_credit_behavior();
                }
            }
            catch (exc) {
            }

            scheduleHighlightOverlayUpdate(editor.id);
        });

        editor.on('change keyup', function (e) {
            handle_save_button_state();
            handle_single_transfer_button_state();
            bulk_transfer_button_behavior();
        });

        editor.on('keydown', function (e) {
            // Check if Ctrl+Z (Undo) is pressed
            if (e.keyCode === 90 && e.ctrlKey) {
                var undoManager = editor.undoManager;
                var historyData = undoManager.data;

                // Get the index of the current undo step
                var currentIndex = undoManager.index;
                // Check if the current content is equivalent to data[1]
                //  if ( currentIndex === undefined || typeof historyData[1] === 'undefined') {
                if (currentIndex === undefined || typeof historyData[1] === 'undefined' || currentIndex >= 1 && editor.getContent() === historyData[1].content) {
                    e.preventDefault(); // Prevent the default undo behavior
                    // Add custom logic for handling the scenario when current content matches data[1]
                }
            }
        });

        $(editor.getWin()).bind('scroll', function () {
            syncHighlightOverlayScroll(editor.id);
        });

        editor.on('click', function () {
            scheduleHighlightOverlayUpdate(editor.id);
        });

        // Attach a "blur" event listener to the editor
        editor.on('blur', function () {
            scheduleHighlightOverlayUpdate(editor.id);
        });

        editor.on('SetContent ExecCommand NodeChange Undo Redo Paste Input Change', function () {
            scheduleHighlightOverlayUpdate(editor.id);
        });
    });

    $(window).on('resize.wtai', function () {
        addHighlightKeywords();
    });

    $(document).on('click.wtai', '.wp-switch-editor', function () {
        wtaiSetTimeoutArray.push(setTimeout(addHighlightKeywords, 500));
    });

    function handle_single_transfer_button_state() {
        $('#postbox-container-2').find('.wtai-metabox').each(function () {
            var id = $(this).find('.wtai-columns-3').find('.wp_editor_trigger').attr('id');
            var field_type = $(this).find('.wtai-columns-3').find('.wp_editor_trigger').attr('data-postfield');
            var editor = tinymce.get(id);
            var content = '';
            try {
                content = editor.getContent();
                content = content.trim();
            }
            catch (err) {
            }

            var do_single_checking = true;
            if ($(this).find('.wtai-single-transfer-btn').hasClass('wtai-has-data-to-transfer')) {
                do_single_checking = false;
            }

            if (do_single_checking) {
                if (content != '') {
                    var source_newvalue = $(this).find('.wtai-data-new-text').text();
                    var source_origvalue = $(this).find('.wtai-data-orig-text').text();
                    var current_value = $(this).find('.wtai-current-value p.wtai-text-message').text() + '|';
                    var current_value_raw = $(this).find('.wtai-current-value p.wtai-text-message').html().trim();
                    
                    var template_id = '';
                    var raw_not_match = false;
                    if( field_type === 'page_title' || field_type === 'page_description' || field_type === 'open_graph' ){
                        raw_not_match = false;

                        if( source_newvalue !== current_value ){
                            raw_not_match = true;
                        }
                    } else {
                        // Check if template is used.
                        template_id = $(this).find('.wtai-field-template-selection').val();

                        if( ! window.wtaiIsNoTemplateId( template_id ) ){
                            if (wtaiContainsHtmlUsingDOMParser(content) && wtaiAreHtmlStringsEqual(content, current_value_raw) == false) {
                                raw_not_match = true;
                            }
                        } else {
                            if( wtaiAreHtmlStringsEqual(content, current_value_raw) == false ){
                                raw_not_match = true;
                            }
                        }   
                    }

                    if (raw_not_match) {
                        //maybe enable the single transfer button
                        $(this).find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                    } else {
                        if ((source_origvalue === source_newvalue && raw_not_match === false) ||
                            (current_value != '' && source_newvalue === current_value)) {
                            $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                        }
                        else {
                            //maybe enable the single transfer button
                            $(this).find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                        }
                    }
                }
                else {
                    $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                }
            }
            else {
                var source_newvalue = $(this).find('.wtai-data-new-text').text();
                var source_newvalue_stripped = wtaiRemoveLastPipe($(this).find('.wtai-data-new-text').text());
                var source_origvalue = $(this).find('.wtai-data-orig-text').text();
                var current_value = $(this).find('.wtai-current-value p.wtai-text-message').text() + '|';

                if (source_newvalue_stripped == '') {
                    $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                }
                else {
                    if (current_value != '' && source_newvalue === current_value) {
                        $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                    }
                    else {
                        //maybe enable the single transfer button
                        $(this).find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                    }
                }
            }

            updateToolTipForTransferSingleButton(1);
        });

        //Handle single transfer button for alt text
        $('#postbox-container-2').find('.wtai-image-alt-metabox').each(function () {
            var id = $(this).find('.wtai-generate-value-wrapper').find('.wtai-wp-editor-setup-alt').attr('id');
            var content = $(this).find('.wtai-generate-value-wrapper').find('.wtai-wp-editor-setup-alt').val();

            try{
                content = content.trim();
            }
            catch( err ){
            }

            var do_single_checking = true;
            if ($(this).find('.wtai-single-transfer-btn').hasClass('wtai-has-data-to-transfer')) {
                do_single_checking = false;
            }

            if (do_single_checking) {

                if (content != '') {
                    var source_newvalue = $(this).find('.wtai-data-new-text').html();
                    var source_origvalue = $(this).find('.wtai-data-orig-text').html();
                    var current_value = $(this).find('.wtai-current-value p').text() + '|';

                    if (source_origvalue === source_newvalue && current_value != '') {
                        if (current_value === source_newvalue || wtaiAreHtmlStringsEqual(source_newvalue, current_value, false) ) {
                            $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                        }
                        else {
                            $(this).find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                        }
                    }
                    else {
                        //maybe enable the single transfer button
                        $(this).find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                    }
                }
                else {
                    $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                }
            }

            updateToolTipForTransferSingleButton(1);
        });
    }

    function bulk_transfer_button_behavior() {
        // Check if any editor is empty and update numEmpty
        var hasDataToTransfer = false;
        $('#postbox-container-2').find('.wtai-metabox').each(function () {
            var id = $(this).find('.wtai-columns-3').find('.wp_editor_trigger').attr('id');
            var cbChecked = $(this).find('.wtai-checkboxes').is(':checked');
            var editor = tinymce.get(id);
            var content = '';
            try {
                content = editor.getContent();
            }
            catch (err) {
            }

            if (content.trim() != '' && cbChecked && $(this).find('.wtai-single-transfer-btn').hasClass('wtai-disabled-button') == false) {
                hasDataToTransfer = true;
            }
            else if (content.trim() != '' && cbChecked && $(this).find('.wtai-single-transfer-btn').hasClass('wtai-has-data-to-transfer')) {
                hasDataToTransfer = true;
            }
        });

        // Add alt images for checking too
        $('#postbox-container-2').find('.wtai-image-alt-metabox').each(function () {
            //changed .wtai-columns-3 to .wtai-generate-value-wrapper
            var id = $(this).find('.wtai-generate-value-wrapper').find('.wtai-wp-editor-setup-alt').attr('id');
            var cbChecked = $(this).find('.wtai-checkboxes-alt').is(':checked');
            var content = $('#' + id).val();

            if ($('#' + id).length && content.trim() != '' && cbChecked && $(this).find('.wtai-single-transfer-btn').hasClass('wtai-disabled-button') == false) {
                hasDataToTransfer = true;
            }
        });

        if (hasDataToTransfer) {
            if ($('.wtai-metabox .postbox-header .wtai-checkboxes:checked').length > 0 ||
                $('.wtai-image-alt-metabox .wtai-checkboxes-alt').length > 0) {
                $('#publishing-action .wtai-bulk-button-text').removeClass('disabled');
            } else {
                $('#publishing-action .wtai-bulk-button-text').addClass('disabled');
            }
        }
        else {
            $('#publishing-action .wtai-bulk-button-text').addClass('disabled');
        }

        handlingTooltipForDisableTransferButton();
    }

    $(document).on('submit.wtai', '#wtai-edit-product-line-form', function (e) {
        e.preventDefault();
    });

    $(document).on('submit.wtai', '#wtai-frm-search-products', function (event) {
        // Prevent the default form submission
        event.preventDefault();

        // Create an empty array to store the encoded parameters
        var encodedParams = [];

        // Loop through each input element in the form
        $(this).find('input').each(function () {
            if ($(this).attr('name') !== undefined) {
                // Encode the parameter name and value, and push to the array
                encodedParams.push(
                    encodeURIComponent($(this).attr('name')) +
                    '=' +
                    encodeURIComponent($(this).val())
                );
            }
        });

        // Construct the encoded URL parameters
        var encodedQueryString = encodedParams.join('&');

        // Get the form's action URL
        var actionUrl = $(this).attr('action');

        // Append the encoded query string to the action URL
        var finalUrl = actionUrl + '&' + encodedQueryString;

        // Redirect to the final URL
        window.location.href = finalUrl;
    });

    $(document).on('click.wtai', '.wtai-review-check', function () {

        $('.wtai-ai-logo').addClass('wtai-hide');

        $('.wtai-review-check').prop('disabled', true);
        $('.wtai-review-check').closest('.wtai-review-wrapper').addClass('wtai-review-wrapper-disabled');

        wtaiSetTimeoutArray.push(setTimeout(function () {
            if (!$('.wtai-product-pager-wrapper').hasClass('wtai-page-processing')) {
                var object = $(this);
                var value = 0;
                if ($('.wtai-slide-right-text-wrapper').find('.wtai-review-check').is(':checked')) {
                    value = 1;
                } else {
                    value = 0;
                }
                object.prop('disabled', true);

                var date = new Date();
                var offset = date.getTimezoneOffset();

                var wtai_nonce = get_product_edit_nonce();

                // Get alt image ids
                var alt_image_data = [];
                if ($('.wtai-api-data-image_alt_text_id').length) {
                    $('.wtai-api-data-image_alt_text_id').each(function () {
                        var parent_mb = $(this).closest('.wtai-image-alt-metabox');
                        var image_id = parent_mb.attr('data-id');
                        var text_id = $(this).val();
                        var data_image_alt = {
                            'image_id': image_id,
                            'text_id': text_id,
                        };

                        alt_image_data.push(data_image_alt);
                    });
                }

                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: {
                        action: 'wtai_product_review_check',
                        product_id: $('#wtai-edit-post-id').val(),
                        value: value,
                        browsertime: offset,
                        wtai_nonce: wtai_nonce,
                        alt_image_data: alt_image_data,
                    },
                    beforeSend: function () {
                        $('.wtai-global-loader').addClass('wtai-is-active');
                    },
                    success: function (data) {
                        if (data.access == 1) {
                            object.prop('disabled', false);

                            if ($('.wtai-edit-product-line').find('#message').length > 0) {
                                $('.wtai-edit-product-line').find('#message').remove();
                            }

                            if (data.api_updated == '0') {
                                object.prop('checked', false);
                                $('.wtai-review-check').prop('checked', false);

                                if ($('.wtai-edit-product-line').find('#message').length > 0) {
                                    $('.wtai-edit-product-line').find('#message').remove();
                                }

                                $('<div id="message" class="error-review-wrap error notice is-dismissible wtai-notice"><p>' + data.error_message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                            }
                        } else {
                            $('.wtai-review-check').prop('checked', false);

                            if ($('.wtai-edit-product-line').find('#message').length > 0) {
                                $('.wtai-edit-product-line').find('#message').remove();
                            }
                            $('<div id="message" class="error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.access_denied + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                        }

                        $('.wtai-review-check').prop('disabled', false);
                        $('.wtai-review-check').closest('.wtai-review-wrapper').removeClass('wtai-review-wrapper-disabled');

                        $('.wtai-global-loader').removeClass('wtai-is-active');
                    },
                    error: handleAjaxError,
                    complete: function() {
                        // Clear references
                        this.xhr = null;
                    }
                });
            }
        }, 300));
    });

    $(document).on('click.wtai', '.wtai-review-wrapper label', function (e) {
        var object = $(this);
        object.parent().find('input').click();
        e.preventDefault();
    });

    $(document).on('blur.wtai', '#wtai-wp-field-input-otherproductdetails', function () {
        var object = $(this);
        var value = object.val();
        object.prop('disabled', true);

        var wtai_nonce = get_product_edit_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_otherproductdetails_text',
                product_id: $('#wtai-edit-post-id').val(),
                value: value,
                wtai_nonce: wtai_nonce
            },
            success: function (data) {
                if (data.access == 1) {
                    /*if (value) {
                        object.closest('li').find('.wtai-attr-checkboxes').prop('checked', true);
                    } else if (!value) {
                        object.closest('li').find('.wtai-attr-checkboxes').prop('checked', false);
                    }*/
                    object.prop('disabled', false);
                } else {
                    if ($('.wtai-edit-product-line').find('#message').length > 0) {
                        $('.wtai-edit-product-line').find('#message').remove();
                    }
                    $('<div id="message" class="error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.access_denied + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                }
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    });

    $(document).on('click.wtai', '#message .notice-dismiss', function (e) {
        $(this).parent().remove();
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-tone-and-styles-select .wtai-button-label', function () {
        if ($(this).hasClass('disabled') || $(this).hasClass('disabled-select')) {
            return;
        }

        $('.wtai-wp-filter .wtai-postbox-process .wtai-generate-wrapper.wtai-postbox-process-wrapper').removeClass('open');
        var button_select = $(this);
        var type_button = button_select.data('type');
        button_select.closest('.wtai-tone-and-styles-select').toggleClass('wtai-active');

        if (type_button == 'tone_and_style') {
            if ($('.wtai-tone-and-styles-select.wtai-audiences-form-select').hasClass('wtai-active')) {
                $('.wtai-tone-and-styles-select.wtai-audiences-form-select').removeClass('wtai-active');
            }
        } else if (type_button == 'audiences') {
            if ($('.wtai-tone-and-styles-select.wtai-tone-and-style-form-select').hasClass('wtai-active')) {
                $('.wtai-tone-and-styles-select.wtai-tone-and-style-form-select').removeClass('wtai-active');
            }
        }
    });

    $(document).on('change.wtai', '#bulk-action-selector-top, #bulk-action-selector-bottom', function () {
        if ($(this).val() == 'wtai_bulk_generate') {
            if ($('.wtai-bulk-generate-action').length > 0) {
                $('.wtai-bulk-generate-action').remove();
                $('.actions.bulkactions input').css('display', 'inline-block');
            }
            
            if ($('.wtai-bulk-generate-action').length == 0) {
                html = '<a href="#" data-title="' + WTAI_OBJ.bulk_generate + '" data-modal="wtai-bulk-generate-modal" onclick="wtaiGetProductAttr(this, this.event)" class="button action wtai-bulk-generate-action">' + $('#doaction').val() + '</a>';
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
                html = '<a href="#" data-title="' + WTAI_OBJ.bulk_full_automation + '" data-modal="wtai-bulk-full-automation-modal" onclick="wtaiGetProductAttr(this, this.event)" class="button action wtai-bulk-generate-action">' + $('#doaction').val() + '</a>';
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
                html = '<a href="#" data-title="' + WTAI_OBJ.bulk_keyword_analysis + '" data-modal="wtai-bulk-keyword-analysis-modal" onclick="wtaiGetProductAttr(this, this.event)" class="button action wtai-bulk-generate-action">' + $('#doaction').val() + '</a>';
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
                html = '<a href="#" data-title="' + WTAI_OBJ.bulk_transfer + '" data-modal="wtai-bulk-transfer-modal" onclick=wtaiGetProductAttr(this) class="button action wtai-bulk-generate-action">' + $('#doaction').val() + '</a>';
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

    $(document).on('click.wtai', '.wtai-metabox .selection', function (e) {
        var btn_event_select = $(this);
        if (!btn_event_select.hasClass('dontselect')) {
            if (!btn_event_select.hasClass('selected')) {
                if (btn_event_select.closest('.wtai-metabox').find('.spinner.wtai-is-active').length == 0) {
                    btn_event_select.parent().find('.selection').removeClass('selected');
                    btn_event_select.addClass('selected');
                }
            }
        }
        btn_event_select.closest('.wtai-metabox').find('.wtai-checkboxes').prop('checked', true);
        $('.wtai-page-generate-all').removeClass('disabled');
        $('.wtai-page-generate-all').removeClass('wtai-generating');
        $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');
        show_ongoing_generation_tooltip('hide');

        $('.wtai-generate-wrapper .toggle').removeClass('disabled');

        $('#publishing-action .wtai-button-interchange').removeClass('disabled');
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-metabox .selection .button-add', function (e) {
        var btn_event_select = $(this).parent();
        var message = btn_event_select.find('p');
        var type = btn_event_select.closest('.postbox').data('type');
        if (btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0) {
            var id = btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
            tinymce.get(id).setContent(message.html().replace(/\n/g, '<br>'));
        } else if (btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
            var id = btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
            tinymce.get(id).setContent(message.html().replace(/\n/g, '<br>'));
        } else if (btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').length > 0) {
            btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').val(message.html());
        } else {
            btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('input.input-text').attr('value', message.html());
        }

        if (btn_event_select.find('.text-wrapper').find('.wtai-text-count-details').length > 0) {
            switch (type) {
                case 'product_description':
                case 'product_excerpt':
                    if (btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('.wtai-text-count-details').length > 0) {
                        btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('.wtai-text-count-details').eq(0).remove();
                    }
                    btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('.wtai-api-data-' + type).after(btn_event_select.find('.text-wrapper').find('.wtai-text-count-details').prop('outerHTML'));
                    break;
                default:
                    if (btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('.wtai-text-count-details').length > 0) {
                        btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('.wtai-text-count-details').eq(0).remove();
                    }
                    btn_event_select.closest('.wtai-col-row-wrapper').find('.wtai-columns-3').find('.wtai-api-data-' + type).after(btn_event_select.find('.text-wrapper').find('.wtai-text-count-details').prop('outerHTML'));
                    break;
            }
        }
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-metabox .wtai-btn-text-submit', function (e) {
        var btnevent = $(this);
        if (!btnevent.hasClass('disabled')) {
            btnevent.addClass('disabled');
            var btnwrapper = btnevent.closest('.wtai-col-row-wrapper');
            var message = '';
            if (btnwrapper.find('.selection.selected').find('p').length > 0) {
                message = btnwrapper.find('.selection.selected').find('p').html();
            } else if (btnwrapper.find('.selection.selected').length > 0) {
                message = btnwrapper.find('.selection.selected').html();
            } else {
                message = '';
            }
            if (message) {
                var type = btnevent.data('type');
                var field_type = btnevent.closest('.postbox').find('.wtai-generate-text').data('type');
                var text_input = false;
                var mce_editor = false;
                var mce_editor_sel = '';
                var id = '';
                if (btnwrapper.find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0) {
                    id = btnwrapper.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                    mce_editor_sel = tinymce.get(id);
                    mce_editor = true;
                } else if (btnwrapper.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
                    id = btnwrapper.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                    mce_editor_sel = tinymce.get(id);
                    mce_editor = true;
                } else if (btnwrapper.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').length > 0) {
                    var source_input = btnwrapper.find('.wtai-columns-3').find('#wtai-wp-field-input-' + field_type);
                } else {
                    var source_input = btnwrapper.find('.wtai-columns-3').find('#wtai-wp-field-input-' + field_type);
                    text_input = true;
                }

                switch (type) {
                    case 'replace':
                        var date = new Date();
                        var offset = date.getTimezoneOffset();
                        $.ajax({
                            type: 'POST',
                            dataType: 'JSON',
                            url: WTAI_OBJ.ajax_url,
                            data: {
                                action: 'wtai_store_text',
                                browsertime: offset,
                                product_id: $('#wtai-edit-post-id').val(),
                                message_value: message,
                                fields: field_type,
                                textid: btnevent.closest('.postbox').find('#wtai-wp-field-input-' + field_type + '_id').attr('value')
                            },
                            beforeSend: function () {
                                if (mce_editor_sel) {
                                    btnevent.closest('.postbox').find('.wp-editor-wrap').addClass('wtai-loading-state');
                                } else {
                                    source_input.prop('disabled', true);
                                }
                            },
                            success: function (data) {
                                if (data.results == 1) {
                                    if (mce_editor_sel) {
                                        tinymce.get(id).setContent(message.replace(/\n/g, '<br/>'));
                                    } else {
                                        source_input.val(message);
                                    }

                                    if (text_input) {
                                        source_input.attr('value', message);
                                    }
                                } else {
                                    if ($('.wtai-edit-product-line').find('#message').length > 0) {
                                        $('.wtai-edit-product-line').find('#message').remove();
                                    }
                                    $('<div id="message" class="error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.access_denied + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                                }
                                btnevent.removeClass('disabled');
                                if (mce_editor_sel) {
                                    btnevent.closest('.postbox').find('.wp-editor-wrap').removeClass('wtai-loading-state');
                                } else {
                                    source_input.prop('disabled', false);
                                }
                            },
                            error: handleAjaxError,
                            complete: function() {
                                // Clear references
                                this.xhr = null;
                            }
                        });
                        break;
                }
            }
        }
        e.preventDefault();
    });

    $(document).on('click.wtai', '.postbox  .handlediv', function (e) {
        var btnevent = $(this);
        var btnwrapper = btnevent.closest('.postbox');

        if (btnwrapper.hasClass('wtai-disabled-seo-field')) {
            enforce_disabled_seo_metaboxes();
            e.preventDefault();
            return;
        }

        btnwrapper.toggleClass('closed');
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-edit-product-line .wtai-select-all-checkbox', function (e) {
        if (!$('.wtai-checkboxes-all').is(':disabled')) {
            $('.wtai-edit-product-line').find('.wtai-checkboxes-all').click();
        }
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-edit-product-line .wtai-checkboxes-all', function () {
        if ($(this).is(':checked')) {
            var checked = true;
            $('.wtai-page-generate-all').removeClass('disabled');
            $('.wtai-page-generate-all').removeClass('wtai-generating');
            $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');

            show_ongoing_generation_tooltip('hide');
            rewrite_toggle_credit_behavior();
            bulk_transfer_button_behavior();


        } else {
            var checked = false;
            $('.wtai-page-generate-all').addClass('disabled');

            $('#publishing-action .wtai-button-interchange').addClass('disabled');
            $('.wtai-generate-wrapper .toggle').addClass('disabled');
            $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');
        }

        get_selectable_product_metabox_checkboxes().prop('checked', checked);

        enforce_disabled_seo_metaboxes();

        //alt text
        $('#postbox-container-2').find('.wtai-alt-writetext-metabox').each(
            function () {
                if ($(this).hasClass('has-no-image')) {
                    $(this).find('.postbox-header').find('.wtai-checkboxes').prop('checked', false);
                    $(this).find('.inside').find('.wtai-checkboxes-alt').prop('checked', false);
                } else {
                    if ($(this).find('.inside').find('.wtai-checkboxes-alt').prop('disabled') == false) {
                        $(this).find('.postbox-header').find('.wtai-checkboxes').prop('checked', checked);
                        $(this).find('.inside').find('.wtai-checkboxes-alt').prop('checked', checked);
                    }
                }
            }
        );

        wtaiSetTimeoutArray.push(setTimeout(function () {
            record_preselected_field_types();

            handlingTooltipForDisableGenerateButton();
        }, 200));
    });

    $(document).on('click.wtai', '.wtai-edit-product-line .wtai-select-all-checkbox-expand', function (e) {
        if ($(this).hasClass('wtai-closed')) {
            $('#postbox-container-2').find('.wtai-metabox').removeClass('closed');
            $('#postbox-container-2').find('.wtai-alt-writetext-metabox').removeClass('closed');
            $(this).removeClass('wtai-closed');
            $('#wtai-keywords-list').removeClass('closed');
        }
        else {
            $('#postbox-container-2').find('.wtai-metabox').addClass('closed');
            $('#postbox-container-2').find('.wtai-alt-writetext-metabox').addClass('closed');
            $(this).addClass('wtai-closed');
            $('#wtai-keywords-list').addClass('closed');
        }

        enforce_disabled_seo_metaboxes();

        e.preventDefault();
    });

    $(document).on('click.wtai', '.product-description-select', function () {
        $('.product-description-select').removeAttr('checked');
        $(this).attr('checked', 'checked');
        $(this).prop('checked', true);
    });

    $(document).on('click.wtai', '.wtai-page-generate-all', function (e) {
        var button = $(this);
        var has_error = false;
        if ($('#message.error').length) {
            $('#message.error').remove();
        }

        if (button.hasClass('disabled') || button.is(':disabled')) {
            return false;
        }

        if (button.hasClass('wtai-force-disabled')) {
            return false;
        }

        if (button.hasClass('wtai-force-stop')) {
            $('.wtai-page-generate-all').removeClass('wtai-force-stop');
            return false;
        }        

        $('#wtai-restore-global-setting-completed').hide();

        singleGenerationErrorFields = [];//reset error fields

        var generationType = $('input[name="wtai_cta_generate_type"]:checked').val();

        var rewriteText = '0';
        if ('rewrite' == generationType) {
            rewriteText = '1';
        }

        $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');

        //reset if regenareted
        if ($('.wtai-review-check').prop('checked')) {
            $('.wtai-review-check').trigger('click');
            $('.wtai-review-check').prop('disabled', true);

            $('.wtai-review-check').closest('.wtai-review-wrapper').removeClass('wtai-review-wrapper-disabled');
        }

        var training_model_id = $('.wtai-single-trained-ai-model-select').val();
        var voice_type = $('.wtai-single-voice-style-radio:checked').val();

        $('.wtai-single-trained-ai-model-select').removeClass('wtai-error');
        if( voice_type == 'trained-ai-model' && ( training_model_id == '' || training_model_id == '0' ) ){
            has_error = true;
            $('.wtai-single-trained-ai-model-select').addClass('wtai-error');
        }

        var hasTone = false;
        var hasStyle = false;

        if( voice_type == 'general' ){        
            if ($('.wtai-filter-main-wrap input.wtai-custom-tone-cb').is(':checked') && $('.wtai-filter-main-wrap .wtai-custom-tone-text').val().trim() != '') {
                hasTone = true;
            }
            else {
                if ($('.wtai-filter-main-wrap input.wtai-custom-tone-cb').is(':checked') && $('.wtai-filter-main-wrap .wtai-custom-tone-text').val().trim() == '') {
                    $('.wtai-filter-main-wrap .wtai-custom-tone-text').addClass('warning');

                    //added 2024.03.05
                    if (!$('.wtai-filter-main-wrap .wtai-tone-and-style-form-select').find('.wtai-button-label').hasClass('warning')) {
                        $('.wtai-filter-main-wrap .wtai-tone-and-style-form-select').find('.wtai-button-label').addClass('warning');
                    }

                    has_error = true;
                }
                if ($('.wtai-wp-filter').find('.wtai-product-tones-wrap input:checked').length <= 0) {
                    has_error = true;
                } else {
                    hasTone = true;
                }
            }

            if ($('.wtai-filter-main-wrap input.wtai-custom-style-cb').is(':checked') && $('.wtai-filter-main-wrap .wtai-custom-style-text').val().trim() != '') {
                hasStyle = true;
            }
            else {
                if ($('.wtai-filter-main-wrap input.wtai-custom-style-cb').is(':checked') && $('.wtai-filter-main-wrap .wtai-custom-style-text').val().trim() == '') {
                    $('.wtai-filter-main-wrap .wtai-custom-style-text').addClass('warning');
                    //added 2024.03.05
                    if (!$('.wtai-filter-main-wrap .wtai-tone-and-style-form-select').find('.wtai-button-label').hasClass('warning')) {
                        $('.wtai-filter-main-wrap .wtai-tone-and-style-form-select').find('.wtai-button-label').addClass('warning');
                    }
                    has_error = true;
                }

                if ($('.wtai-wp-filter').find('.wtai-product-styles-wrap input:checked').length <= 0) {
                    has_error = true;
                }
                else {
                    hasStyle = true;
                }
            }
        }

        var hasRefProd = false;
        var hasRefProdCheck = false;
        if (rewriteText != '1') {
            var ischecked = $('input.wtai-custom-style-ref-prod').is(':checked');
            if (ischecked) {
                hasRefProdCheck = true;
            }
            if (ischecked && $('.wtai-custom-style-ref-prod-sel').val().trim() == '') {
                $('.wtai-ref-product-form-postbox-wrapper .selectize-input').addClass('warning');
                has_error = true;
            } else if (ischecked && $('.wtai-custom-style-ref-prod-sel').val().trim() != '') {
                $('.wtai-ref-product-form-postbox-wrapper .selectize-input').removeClass('warning');
                hasRefProd = true;
            }
        }

        var hasAudience = true;
        if (hasRefProd) {
            has_error = false;
        }

        if (has_error) {
            if( voice_type == 'general' ){
                if (!hasTone && !hasRefProdCheck) {
                    $('.wtai-filter-main-wrap .wtai-tone-and-style-form-select').find('.wtai-button-label').addClass('warning');
                    $('.wtai-filter-main-wrap .product_not_all_trigger.wtai-product-tones-wrap input[type="checkbox"]').addClass('warning');
                }
    
                if (!hasStyle && !hasRefProdCheck) {
                    $('.wtai-filter-main-wrap .wtai-tone-and-style-form-select').find('.wtai-button-label').addClass('warning');
                    $('.wtai-filter-main-wrap .product_not_all_trigger.wtai-product-styles-wrap input[type="radio"]').addClass('warning');
                }
    
                if (!hasAudience && !hasRefProdCheck) {
                    $('.wtai-audiences-form-select').find('.wtai-button-label').addClass('warning');
                    $('.product_not_all_trigger.wtai-product-audiences-wrap input[type="checkbox"]').addClass('warning');
                }
            }            

            return false;
        }
        else {
            //remove warnings tones and styles
            $('.wtai-filter-main-wrap .wtai-custom-tone-text').removeClass('warning');
            $('.wtai-filter-main-wrap .wtai-custom-style-text').removeClass('warning');
            $('.wtai-filter-main-wrap .wtai-tone-and-style-form-select').find('.wtai-button-label').removeClass('warning');
            $('.wtai-filter-main-wrap .wtai-product-styles-cb').removeClass('warning');
            $('.wtai-product-wrap .selectize-input').removeClass('warning');

            ///remove warnings audience
            $('.wtai-audiences-form-select').find('.wtai-button-label').removeClass('warning');
            $('.wtai-product-audiences-cb').removeClass('warning');
        }

        popupGenerateCompleted('hide');

        var number_of_changes_unsave = checkChanges('generate');
        if (number_of_changes_unsave > 0 && !$(this).hasClass('wtai-proceed')) {
            $('.wtai-page-generate-all').addClass('wtai-proceed');
            popupUnsavedGenerateAll('#wtai-product-generate-forced', 'bulk', '');
            return false;
        }

        button.addClass('disabled');
        button.addClass('wtai-generating');

        $('.wtai-generate-cta-radio-wrap').addClass('wtai-generation-ongoing');
        show_ongoing_generation_tooltip('show');

        $('.wtai-generate-wrapper .button-primary.toggle').addClass('disabled');

        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        $('.wtai-bulk-button-text').addClass('disabled');
        $('.wtai-checkboxes-all').addClass('disabled');
        $('.wtai-checkboxes-all').prop('disabled', true);

        //remove wtai-bulk-process and wtai-bulk-complete class since we made it this far
        $('.wtai-metabox').removeClass('wtai-bulk-process');
        $('.wtai-metabox').removeClass('wtai-bulk-complete');

        if (!button.is(':disabled') && $('.wtai-metabox.wtai-bulk-process').length == 0) {
            $('#postbox-container-2').find('.selection').each(function () {
                $(this).removeClass('selected');
            });
            var product_id = $('#wtai-edit-post-id').val();
            var atts = [];
            var includeProductTags = 0; 
            $('#wtai-woocommerce-product-attributes').find('.wtai-attr-checkboxes').each(function () {
                if ($(this).is(':checked')) {
                    if( $(this).val() === 'wtai-product-tags' ){
                        includeProductTags = 1;
                    } else {
                        atts.push($(this).data('apiname'));
                    }
                }
            });
            
            var tones = [];
            $('.wtai-filter-main-wrap .wtai-product-form-container').find('.wtai-product-tones-wrap').find('.wtai-product-tones-cb:checked').each(function () {
                tones.push($(this).val());
            });

            var audiences = [];
            $('.wtai-filter-main-wrap .wtai-product-form-container').find('.wtai-product-audiences-wrap').find('.wtai-product-audiences-cb:checked').each(function () {
                audiences.push($(this).val());
            });

            var styles = $('.wtai-filter-main-wrap .wtai-product-form-container').find('.wtai-product-styles-wrap').find('.wtai-product-styles-cb:checked').val();
            
            var date = new Date();
            var offset = date.getTimezoneOffset();

            var semanticKeywords = [];
            if ($('.wtai-semantic-keywords-wrapper-list-wrapper .wtai-semantic-keyword.wtai-active').length > 0) {
                $('.wtai-semantic-keywords-wrapper-list-wrapper .wtai-semantic-keyword.wtai-active').each(function () {
                    semanticKeywords.push($(this).find('.wtai-keyword-name').text());
                });
            }

            var customAudience = '';
            if ($('.wtai-product-form-container').find('.wtai-input-text-suggested-audiance').length > 0) {
                customAudience = $('.wtai-product-form-container').find('.wtai-input-text-suggested-audiance').val();
            }

            var customTone = '';
            if ($('.wtai-filter-main-wrap .wtai-custom-tone-text').val().trim() != '') {
                tones = [];
                customTone = $('.wtai-filter-main-wrap .wtai-custom-tone-text').val();
            }

            var customStyle = '';
            if ($('.wtai-filter-main-wrap .wtai-custom-style-text').val().trim() != '') {
                styles = '';
                customStyle = $('.wtai-filter-main-wrap .wtai-custom-style-text').val();
            }

            if (rewriteText == 1) {
                $('#wtai-product-generate-completed .wtai-loading-header-details > span').html(WTAI_OBJ.rewriteCompleteTextPopup);
            } else {
                $('#wtai-product-generate-completed .wtai-loading-header-details > span').html(WTAI_OBJ.generateCompleteTextPopup);
            }

            var referenceProductID = '';
            if ($('#wtai-custom-style-ref-prod').is(':checked')) {
                var referenceProductData = $('select.wtai-custom-style-ref-prod-sel').val();
                var refProductArr = referenceProductData.split('-');
                referenceProductID = refProductArr[0];
            }

            if (!referenceProductID) {
                $('.wtai-generate-wrapper .button-primary.toggle').addClass('wtai-generating');
            }

            var includeFeaturedImage = 0;
            if ($('.wtai-product-attr-image-wrap #wtai-product-main-image').is(':checked') &&
                $('#postbox-container-2 .wtai-metabox .wtai-checkboxes:checked').length > 0) {
                includeFeaturedImage = 1;
            }

            var altimages = [];
            $('.wtai-product-alt-images-main-wrap .wtai-checkboxes-alt').each(function () {
                if ($(this).is(':checked')) {
                    altimages.push($(this).val());
                }
            });            

            //get keyword analysis views count
            var keywordAnalysisViewsCount = $('.wtai-keyword-analysis-view').val();

            var fieldsToProcessSequence = ['page_title', 'page_description', 'product_description', 'product_excerpt', 'open_graph'];
            var fieldsToProcess = [];
            var fieldsToProcessSelected = [];
            var fieldTemplateIds = [];
            
            $('#postbox-container-2').find('.wtai-metabox').each(
                function () {
                    var data_object = $(this);

                    data_object.find('.insert-media.add_media').prop('disabled', true);
                    if ($(this).find('.postbox-header').find('.wtai-checkboxes').is(':checked')) {                       

                        var processFieldGeneration = true;
                        if (rewriteText == 1) {
                            var currentValue = data_object.find('.wtai-current-value .wtai-text-message').text();
                            if (currentValue.trim() == '') {
                                processFieldGeneration = false;
                            }
                        }

                        if (processFieldGeneration) {
                            data_object.addClass('wtai-disabled-click'); //start of disable click
                            data_object.addClass('wtai-bulk-process');
                            data_object.addClass('wtai-metabox-update');

                            data_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                            data_object.find('.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');

                            updateToolTipForTransferSingleButton(1);

                            var type = data_object.data('type');
                            var id = data_object.find('textarea:not(.wtai-generate-feedback-popup-textarea)').attr('id');
                            data_object.find('.wtai-checkboxes').prop('disabled', true);

                            clearEditor(id, type);

                            removeHighlightkeywordsByField(id);

                            fieldsToProcessSelected.push(type);

                            data_object.find('.wtai-generate-disable-overlay-wrap').removeClass('wtai-shown');

                            if( $('.wtai-field-template-selection-' + type ).length > 0 ){
                                fieldTemplateIds.push( { id: $('.wtai-field-template-selection-' + type ).val(), type: type } );
                            }
                        }
                    }
                }
            );

            var hasAltTextSelected = false;
            var altTextFieldOnly = false;
            if( altimages.length > 0 ){
                hasAltTextSelected = true;

                if( fieldsToProcessSelected.length <= 0 ){
                    altTextFieldOnly = true;
                }
            }     

            // Loader for alt text generation

            if (altimages.length > 0) {
                $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('disabled', true);
                $('.wtai-alt-writetext-metabox').addClass('wtai-disabled-click');

                $('.wtai-image-alt-metabox').each(function () {
                    if ($(this).find('.wtai-checkboxes-alt').is(':checked') && $(this).hasClass('wtai-error-upload') == false) {
                        $(this).find('.wtai-wp-editor-setup-alt').scrollTop(0);
                        $(this).find('.wtai-wp-editor-setup-alt').prop('disabled', true);
                        $(this).find('.wtai-checkboxes-alt').prop('disabled', true);
                        $(this).find('.wtai-wp-editor-setup-alt').val('');
                        $(this).find('.wtai-typing-cursor-alt-wrap').addClass('wtai-shown');
                        $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                        $(this).find('.wtai-generate-disable-overlay-wrap').removeClass('wtai-shown');
                        $(this).find('.wtai-highlight-alt-wrap').scrollTop(0);
                        $(this).find('.wtai-highlight-alt-wrap').hide();
                        $(this).addClass('wtai-loading-state');
                    }
                    else if ($(this).find('.wtai-checkboxes-alt').is(':checked') && $(this).hasClass('wtai-error-upload') == true) {
                        $(this).find('.wtai-wp-editor-setup-alt').scrollTop(0);
                        $(this).find('.wtai-wp-editor-setup-alt').prop('disabled', true);
                        $(this).find('.wtai-checkboxes-alt').prop('disabled', true);
                        $(this).find('.wtai-wp-editor-setup-alt').val('');
                        $(this).find('.wtai-typing-cursor-alt-wrap').removeClass('wtai-shown');
                        $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                        $(this).find('.wtai-generate-disable-overlay-wrap').addClass('wtai-shown');
                        $(this).find('.wtai-highlight-alt-wrap').scrollTop(0);
                        $(this).find('.wtai-highlight-alt-wrap').hide();
                        $(this).removeClass('wtai-loading-state');
                    }
                });
            }

            // Get keyword optimization settings if it is enabled.
            var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;
            var is_doing_keyword_analysis = parseInt(button.attr('data-is-doing-keyword-analysis'));

            if (isNaN(is_doing_keyword_analysis)) {
                is_doing_keyword_analysis = 0;
            }

            var ko_keywords = [];
            // Get search intents.
            var ko_intents = [];
            var ko_image_id = 0;
            var keywords = [];
            var use_ko_in_generation = 0;
            var generate_only = 0;
            if (auto_generate_after_ko == 1 && is_doing_keyword_analysis == 1) {
                // Get manual keywords.
                $('.wtai-keyword-optimization-keyword-selected-wrap').find('.wtai-keyword-item').each(function () {
                    ko_keywords.push($(this).find('.wtai-keyword-item-name').text());
                });

                $('.wtai-single-keyword-search-intent-cb:checked').each(function () {
                    ko_intents.push($(this).val());
                });

                ko_image_id = $('.wtai-keyword-optimization-image img').attr('data-id');                
            } else {
                // Check if there are existing optimizingKeywords or analysis has been done before.
                var optimizingKeywords = [];
                $('.wtai-keyword-optimization-keyword-items-list-wrap .wtai-keyword-optimization-keyword-item').each(function () {
                    optimizingKeywords.push($(this).find('.wtai-keyword-optimization-keyword-item-text').text().trim());
                });

                if (optimizingKeywords.length > 0) {
                    //use_ko_in_generation = 1;

                    // Get manual keywords.
                    $('.wtai-keyword-optimization-keyword-selected-wrap').find('.wtai-keyword-item').each(function () {
                        ko_keywords.push($(this).find('.wtai-keyword-item-name').text());
                    });

                    $('.wtai-single-keyword-search-intent-cb:checked').each(function () {
                        ko_intents.push($(this).val());
                    });

                    ko_image_id = $('.wtai-keyword-optimization-image img').attr('data-id');
                } else {
                    // Get manual keywords.
                    $('.wtai-keyword-optimization-keyword-selected-wrap').find('.wtai-keyword-item').each(function () {
                        ko_keywords.push($(this).find('.wtai-keyword-item-name').text());
                    });
                }

                generate_only = 1;
            }

            if (auto_generate_after_ko == 1 && is_doing_keyword_analysis == 1 && ko_image_id > 0 && generate_only != 1) {
                includeFeaturedImage = 1;
            }

            var has_image_analysis = false;
            if (includeFeaturedImage == 1 || altimages.length > 0) {
                has_image_analysis = true;
            }

            if( generate_only == 1){
                $('.wtai-global-loader').addClass('wtai-is-active');
                $('.wtai-ai-logo').addClass('wtai-hide');

                setTimeout(function () {
                    $('.wtai-top-loader-current-status-txt').html( WTAI_OBJ.preparingGenerationText );
                }, 500);
            }

            //console.log('fieldTemplateIds', fieldTemplateIds);

            var templateFieldWithImage = WTAI_OBJ.templateFieldWithImage;

            //console.log('templateFieldWithImage', templateFieldWithImage);

            // Only continue if at least one of the selected fields is in templateFieldWithImage
            var hasRelevantTemplateField = Array.isArray(fieldTemplateIds) && Array.isArray(templateFieldWithImage)
                ? fieldTemplateIds.some(function (template_var) {
                    var template_var_type = template_var.type;
                    var template_var_id = template_var.id;
                    return templateFieldWithImage.indexOf(template_var_type) !== -1 && template_var_id != '' && template_var_id != '0';
                })
                : false;

            //console.log('hasRelevantTemplateField', hasRelevantTemplateField);

            var hasTemplateFieldWithImage = false;
            if( hasRelevantTemplateField ){
                if( $('.wtai-page-generate-all').attr('data-template-image-check') != '1' ){
                    check_if_template_has_image( fieldTemplateIds );
                    return;
                } else {
                    if( $('.wtai-page-generate-all').attr('data-template-has-image') == '1' ){
                        hasTemplateFieldWithImage = true;
                    }
                }
            }

            console.log('hasTemplateFieldWithImage', hasTemplateFieldWithImage);

            var template_featured_image_id = '';
            var template_gallery_image_ids = '';
            var template_image_ids = [];
            if( hasTemplateFieldWithImage ){
                template_featured_image_id = $('.wtai-record-featured-image-id').val();
                template_gallery_image_ids = $('.wtai-record-gallery-image-ids').val();
                
                if( template_featured_image_id !== '' ){
                    template_image_ids.push( template_featured_image_id );
                }
                if( template_gallery_image_ids !== '' ){
                    var template_gallery_image_ids_array = template_gallery_image_ids.split(',');
                    for( var i = 0; i < template_gallery_image_ids_array.length; i++ ){
                        template_image_ids.push( template_gallery_image_ids_array[i] );                        
                    }
                }
            }           
            
            console.log('template_image_ids', template_image_ids);

            $('.wtai-generate-textarea-wrap').addClass('wtai-disable-scroll');

            $('.wtai-wp-filter').addClass('wtai-filter-loading');

            var need_image_processing = 'no';
            if( ( template_image_ids.length > 0 || ( includeFeaturedImage == 1 || altimages.length > 0 ) ) ){
                need_image_processing = 'yes';
            }

            // We will now upload the image all the time if there is an image for the product for the templates.
            if ( ( template_image_ids.length > 0 || ( includeFeaturedImage == 1 || altimages.length > 0 ) ) && button.hasClass('wtai-pre-process-image-done') == false) {
                $('.wtai-image-alt-metabox').removeClass('wtai-error-upload');
                $('#postbox-container-2 .wtai-checkboxes-alt').prop('disabled', true);

                if (auto_generate_after_ko == 1 && is_doing_keyword_analysis == 1) {
                } else {
                    if( generate_only == 1){
                        var loaderEstimatedTime = $('#wtai-loader-estimated-time');
                        var preprocessImageLoader = $('#wtai-preprocess-image-loader');

                        // The preprocess-image loader becomes the single source of progress UI here.
                        // Hide the standard single-edit progress bar so the two loaders do not stack.
                        $('.wtai-single-edit-progress-bar-wrap').hide();

                        // Check if both elements exist
                        if (preprocessImageLoader.length > 0 && loaderEstimatedTime.length > 0) {
                            if (loaderEstimatedTime.is(':visible')) {
                                preprocessImageLoader.clone().appendTo(loaderEstimatedTime).show();
                            } else {
                                preprocessImageLoader.show();
                            }
                        }
                    } else {
                        displayImageLoaderProgressBar(true, WTAI_OBJ.preparingImagesLabel, true, 2, 'initial');
                    }                    
                }

                //split the images into batches of 10
                var altImagesBatches = [];
                var aictr = 0;
                var aibatchid = 0;
                altImagesBatches[aibatchid] = [];

                var imageIdsToProcess = [];

                if( altimages.length > 0 ){
                    // loop altimages and then add in imageIdsToProcess
                    $.each(altimages, function (index, alt_image_id) {
                        imageIdsToProcess.push(alt_image_id);
                    });
                } 

                if( template_image_ids.length > 0){
                    // loop template_image_ids and then add in imageIdsToProcess
                    $.each(template_image_ids, function (index, template_image_id) {
                        imageIdsToProcess.push(template_image_id);
                    });
                }

                // make imageIdsToProcess unique   
                imageIdsToProcess = imageIdsToProcess.filter(function(item, pos) {
                    return imageIdsToProcess.indexOf(item) == pos;
                });

                console.log('altimages', altimages);
                console.log('imageIdsToProcess', imageIdsToProcess);

                //added 2024.03.05
                $('#wpcontent').addClass('preprocess-image');

                // Pre process images first.
                process_image_upload_single(product_id, imageIdsToProcess, includeFeaturedImage, generate_only, 1);

                $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
                $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
                $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');

                return;
            }                  

            $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
            $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
            $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');

            var maxProgressBarCount = 2;
            if (auto_generate_after_ko == 1 && is_doing_keyword_analysis == 1) {
                maxProgressBarCount = $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-max-progress');
                displayImageLoaderProgressBar(true, WTAI_OBJ.preparingKOText, true, maxProgressBarCount);
            } else {
                if (has_image_analysis && generate_only == 0) {
                    displayImageLoaderProgressBar(true, WTAI_OBJ.generatingTextLabel, true, 2);
                }                
            }

            $(document).trigger('wtai_keyword_analysis_disable_actions');

            $('.wtai-loader-generate #wtai-preprocess-image-loader').remove();
            $('#wtai-preprocess-image-loader').hide();

            // Reset the preprocess image loader.
            $('#wtai-preprocess-image-loader').attr('data-altimages', '');
            $('#wtai-preprocess-image-loader').attr('data-post-ids', '');
            $('#wtai-preprocess-image-loader').attr('data-bulk-modal-type', '');
            $('#wtai-preprocess-image-loader').attr('data-include-featured-image', '');
            $('#wtai-preprocess-image-loader').attr('data-is-doing-ko-analysis', '');
            $('#wtai-preprocess-image-loader').attr('data-generate-only', '');
            $('#wtai-preprocess-image-loader').attr('data-batch-no', '');
            $('#wtai-preprocess-image-loader').attr('data-max-batch-no', 0);

            $('.wtai-single-edit-progress-bar-wrap').attr('data-altimages', '');
            $('.wtai-single-edit-progress-bar-wrap').attr('data-post-ids', '');
            $('.wtai-single-edit-progress-bar-wrap').attr('data-bulk-modal-type', '');
            $('.wtai-single-edit-progress-bar-wrap').attr('data-include-featured-image', '');
            $('.wtai-single-edit-progress-bar-wrap').attr('data-is-doing-ko-analysis', '');
            $('.wtai-single-edit-progress-bar-wrap').attr('data-generate-only', '');
            $('.wtai-single-edit-progress-bar-wrap').attr('data-max-batch-no', 0);

            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');          
            
            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').removeClass('wtai-generating');

            $.each(fieldsToProcessSequence,
                function (index, fieldSequence) {
                    if (fieldsToProcessSelected.includes(fieldSequence)) {
                        fieldsToProcess.push(fieldSequence);
                    }
                }
            );

            var hasProductGenerationError = false;

            var creditCountNeeded = $('.wtai-generate-wrapper .wtai-page-generate-all .wtai-credvalue').text();
            if (rewriteText == 1) {
                creditCountNeeded = $('.wtai-generate-wrapper .wtai-btn-rewrite-generate .wtai-credvalue').text();
            }

            var otherproductdetails = '';
            if ($('#wtai-woocommerce-product-attributes #wtai-other-product-details').is(':checked')) {
                otherproductdetails = $('#wtai-woocommerce-product-attributes #wtai-wp-field-input-otherproductdetails').val();
            }

            var additional_prompt = '';
            if ( $('#wtai-additional-prompt-field').length > 0 && $('#wtai-additional-prompt-field').val() != '' ) {
                additional_prompt = $('#wtai-additional-prompt-field').val();
            }

            $('.postbox.wtai-alt-writetext-metabox').attr('data-message', '');
            $('#wtai-product-generate-completed .wtai-loading-header-details').find('.alt-image-notice').html('');

            handle_single_bulk_buttons('disable');

            var is_template_enabled = 0;         
            
            if ($('#postbox-container-2').find('.wtai-bulk-process').length || altimages.length > 0) {
                //set data and other details per field
                if ($('#postbox-container-2').find('.wtai-bulk-process').length || altimages.length > 0) {

                    var queueAPI = 1; //set all fields to queue and not just product excerpt and product description

                    var successful_image_for_upload = [];
                    var error_image_for_upload = [];
                    if (altimages.length > 0) {
                        if (window.altImageSuccessForUpload.length != null) {
                            successful_image_for_upload = window.altImageSuccessForUpload;
                            error_image_for_upload = window.altImageIdsError;
                        }
                    } else if (includeFeaturedImage == 1) {
                        error_image_for_upload = window.altImageIdsError;
                    } else if (template_image_ids.length > 0) {
                        error_image_for_upload = window.altImageIdsError;
                    }

                    var wtai_nonce = get_product_edit_nonce();

                    $('#wtai-single-generate-request-id').val( product_id );

                    var data = {
                        action: 'wtai_generate_text',
                        product_id: product_id,
                        browsertime: offset,
                        attr_fields: atts.join(','),
                        tones: tones.join(','),
                        audiences: audiences.join(','),
                        styles: styles,
                        otherproductdetails: otherproductdetails,
                        options: WTAI_OBJ.option_choices,
                        fields: fieldsToProcess.join(','),
                        save_generated: 1,
                        customAudience: customAudience,
                        semanticKeywords: semanticKeywords.join(','),
                        keywords: keywords.join(','),
                        queueAPI: queueAPI,
                        customTone: customTone,
                        customStyle: customStyle,
                        rewriteText: rewriteText,
                        referenceProductID: referenceProductID,
                        keywordAnalysisViewsCount: keywordAnalysisViewsCount,
                        creditCountNeeded: creditCountNeeded,
                        doingBulkGeneration: '0',
                        includeFeaturedImage: includeFeaturedImage,
                        altimages: altimages.join(','),
                        altimageserror: '',
                        wtai_nonce: wtai_nonce,
                        auto_generate_after_ko: auto_generate_after_ko,
                        use_ko_in_generation: use_ko_in_generation,
                        is_doing_keyword_analysis: is_doing_keyword_analysis,
                        generate_only: generate_only,
                        ko_keywords: ko_keywords.join(','),
                        ko_intents: ko_intents.join(','),
                        additional_prompt: additional_prompt,
                        hasAltTextSelected: hasAltTextSelected ? '1' : '0',
                        altTextFieldOnly: altTextFieldOnly ? '1' : '0',
                        templateIds: fieldTemplateIds,
                        isSingleProduct: '1',
                        needImageProcessing: need_image_processing,
                        training_model_id: training_model_id,
                        includeProductTags: includeProductTags,
                        bulk_generate_type: 'single',
                        template_image_ids: template_image_ids.join(','),
                    };

                    if (fieldsToProcess.length > 0) {
                        $.each(fieldsToProcess,
                            function (key_bulk, fieldType) {

                                var meta_object = $('.wtai-metabox-' + fieldType);
                                var type = meta_object.data('type');

                                $('#wtai-product-details-' + type).find('.wtai-generate-textarea-wrap .mce-edit-area').removeClass('generated');

                                if (meta_object.find('#' + type + '_length_min').length > 0) {
                                    data[type + '_length_min'] = meta_object.find('#' + type + '_length_min').val();
                                }
                                if (meta_object.find('#' + type + '_length_max').length > 0) {
                                    data[type + '_length_max'] = meta_object.find('#' + type + '_length_max').val();
                                }

                                if (window.WTAStreamConnected) {
                                    var elemId = '';
                                    if (meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0) {
                                        elemId = meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                    } else if (meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
                                        elemId = meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                    }

                                    var streamData = {
                                        data: data,
                                        elem: $('#' + elemId),
                                        elemId: elemId,
                                        textIndex: 0,
                                        doingBulkGenerate: true,
                                        type: type
                                    };

                                    window.wtaStreamData[type] = streamData;
                                }
                            });
                    }

                    singleGenerateAJAX = ajaxWithRetrySingleEdit({
                        type: 'POST',
                        dataType: 'JSON',
                        url: WTAI_OBJ.ajax_url,
                        data: data,
                        success: function (data) {                           
                            $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                            $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                            $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');

                            // Reset image template check flags.
                            $('.wtai-page-generate-all').attr('data-template-image-check', '');
                            $('.wtai-page-generate-all').attr('data-template-has-image', '');

                            var is_premium = data.is_premium;
                            is_template_enabled = parseInt( data.is_template_enabled );

                            if (data.available_credit_label != '') {
                                $('.wtai-credit-available-wrap .wtai-credit-available').html(data.available_credit_label);
                            }

                            if (data.access) {
                                if (data.message) {
                                    if (data.message == 'expire_token') {
                                        if ($('.wtai-edit-product-line').find('#message').length > 0) {
                                            $('.wtai-edit-product-line').find('#message').remove();
                                        }

                                        //display general error message during generation
                                        $('<div id="message" class="wtai-generation-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.expire_token + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));

                                        $('.wtai-top-loader-current-status-txt').html( '' );
                                        $(document).trigger('wtai_keyword_analysis_enable_actions');
                                    }
                                    else {
                                        if ($('.wtai-edit-product-line').find('#message').length > 0) {
                                            $('.wtai-edit-product-line').find('#message').remove();
                                        }

                                        //display general error message during generation
                                        $('<div id="message" class="wtai-generation-error error notice wtai-notice is-dismissible"><p>' + data.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));

                                        $('.wtai-metabox.wtai-bulk-process').each(function () {
                                            if ($(this).hasClass('wtai-bulk-complete')) {
                                            }
                                            else {
                                                $(this).addClass('wtai-loading-metabox');
                                            }
                                        });

                                        $.each(fieldsToProcess, function (key_bulk, type) {
                                            var meta_object = $('.wtai-metabox-' + type);

                                            $('#wtai-product-details-' + type).removeClass('wtai-disabled-click');

                                            if ($('#wtai-product-details-' + type).hasClass('wtai-metabox-update')) {
                                                $('#wtai-product-details-' + type).removeClass('wtai-metabox-update');
                                            }

                                            $('.wtai-metabox-' + type).addClass('wtai-loading-metabox');

                                            $('.wtai-metabox-' + type).removeClass('wtai-bulk-process');
                                            $('.wtai-metabox-' + type).removeClass('wtai-bulk-complete');

                                            if (window.WTAStreamConnected) {
                                                window.wtaStreamData[type] = [];
                                            }

                                            fetchFreshTextFromAPI(product_id, type, true);

                                            //meta_object.addClass('wtai-bulk-complete');
                                            meta_object.removeClass('wtai-disabled-click');
                                            meta_object.find('.wtai-checkboxes').prop('disabled', false);
                                            meta_object.find('.wtai-generate-disable-overlay-wrap').removeClass('wtai-shown');
                                        });

                                        if (altimages.length > 0) {
                                            $('.wtai-image-alt-metabox').removeClass('wtai-loading-state');
                                            $('.wtai-image-alt-metabox').removeClass('wtai-bulk-complete');
                                            $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('disabled', false);
                                            $('.wtai-alt-writetext-metabox').removeClass('wtai-disabled-click');
                                            $('.wtai-image-alt-metabox .wtai-wp-editor-setup-alt').prop('disabled', false);

                                            $('.wtai-page-generate-all').removeClass('wtai-pre-process-image-done');

                                            fetchFreshImageAltTextFromAPI(product_id,altimages.join(','), '0', '1');
                                        }

                                        $('#wtai-preprocess-image-loader').hide();

                                        maybeDisableBulkButtons();

                                        $('.wtai-top-loader-current-status-txt').html( '' );
                                        $(document).trigger('wtai_keyword_analysis_enable_actions');
                                    }

                                    $('.wtai-wp-filter #wtai-checkboxes-all').removeClass('disabled');
                                    $('.wtai-wp-filter #wtai-checkboxes-all').prop('disabled', false);

                                    hasProductGenerationError = true;

                                    button.removeClass('disabled');
                                    button.removeClass('wtai-proceed');

                                    $('.wtai-page-generate-all').attr('data-rewrite', '0');

                                    if (!hasRefProd) {
                                        $('.wtai-generate-wrapper .button-primary.toggle').removeClass('disabled');
                                    }

                                    $('.wtai-generate-wrapper .button-primary.toggle').removeClass('wtai-generating');

                                    $('.wtai-collapse-expand-wrapper .wtai-checkboxes-all').removeClass('disabled');
                                    $('.wtai-collapse-expand-wrapper .wtai-checkboxes-all').prop('disabled', false);

                                    $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');
                                    show_ongoing_generation_tooltip('hide');

                                    handle_single_product_edit_state(is_premium);
                                    handle_density_premium_state(is_premium);

                                    $('.wtai-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');

                                    $(document).trigger('wtai_after_keyword_analysis_generate_has_error');

                                    // Hadnling of keyword analysis UX.
                                    $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').show();
                                    $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').hide();

                                    $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step2-active');
                                    $('.wtai-keyword-analysis-options-wrap').addClass('wtai-ko-step1-active');

                                    $('.wtai-keyword-optimization-keyword-items-list-wrap').html('');

                                    $(document).trigger('wtai_keyword_analysis_enable_actions');

                                    $('.wtai-wp-filter').removeClass('wtai-filter-loading');

                                    $('.wtai-global-loader').removeClass('wtai-is-active');
                                    $('.wtai-ai-logo').removeClass('wtai-hide');
                                }
                                else {
                                    if (data.results) {
                                        if( data.results.requestId ){
                                            $('#wtai-single-generate-request-id').val( data.results.requestId );
                                        }

                                        if (queueAPI == 0) {
                                            var doProcessTextGeneration = true; //debug signal r set to false
                                            if ($('body.wtai-open-single-slider').length && $('#wtai-edit-post-id').length) {

                                                var current_post_id = $('#wtai-edit-post-id').val();
                                                if (parseInt(current_post_id) != product_id) {
                                                    $('.wtai-global-loader').removeClass('wtai-is-active');

                                                    doProcessTextGeneration = false;
                                                }
                                            }

                                            if (doProcessTextGeneration) {
                                                $.each(fieldsToProcess, function (key_bulk, type) {
                                                    var meta_object = $('.wtai-metabox-' + type);

                                                    $('#wtai-product-details-' + type).find('.wtai-generate-textarea-wrap .mce-edit-area').addClass('generated');

                                                    $('#wtai-product-details-' + type).find('.inside').find('#wtai-wp-field-input-' + type + '_id').attr('value', data.results[product_id][type]['text_id']);

                                                    if (window.WTAStreamConnected) {
                                                        var id = '';
                                                        if ($('#wtai-product-details-' + type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0) {
                                                            id = $('#wtai-product-details-' + type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                                            if (tinymce.get(id)) {
                                                                tinymce.get(id).setContent(data.results[product_id][type]['text'].replace(/\n/g, '<br/>'));
                                                            }
                                                        } else if ($('#wtai-product-details-' + type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
                                                            id = $('#wtai-product-details-' + type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                                            if (tinymce.get(id)) {
                                                                tinymce.get(id).setContent(data.results[product_id][type]['text'].replace(/\n/g, '<br/>'));
                                                            }
                                                        }

                                                        if (tinymce.get(id)) {
                                                            $('#wtai-product-details-' + type).removeClass('wtai-disabled-click');

                                                            if ($('#wtai-product-details-' + type).hasClass('wtai-metabox-update')) {
                                                                $('#wtai-product-details-' + type).removeClass('wtai-metabox-update');
                                                            }

                                                            typeCountMessage(type, tinymce.get(id).getContent({ format: 'text' }));

                                                            updateProductGridGenerateSave(id);

                                                            fetchFreshTextFromAPI(product_id, type, true);

                                                            updateHiddentext(id);
                                                            try {
                                                                getKeywordOverallDensity();
                                                            }
                                                            catch (exc) {
                                                            }
                                                        }

                                                        window.wtaStreamData[type] = [];
                                                    }
                                                    else {
                                                        if (meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0) {
                                                            var id = meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                                        } else if (meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
                                                            var id = meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                                        }

                                                        $('#wtai-product-details-' + type).removeClass('wtai-disabled-click');
                                                        if ($('#wtai-product-details-' + type).hasClass('wtai-metabox-update')) {
                                                            $('#wtai-product-details-' + type).removeClass('wtai-metabox-update');
                                                        }

                                                        typeWriterBulk(id, data.results[product_id][type]['text'].replace(/\n/g, '<br/>'), 0, 100, type);
                                                        putGridAutomatic(product_id, type, data.results[product_id][type]['text'], data.results[product_id][type]['trim'], '');

                                                        meta_object.addClass('wtai-bulk-writing');
                                                        meta_object.addClass('wtai-bulk-complete');
                                                        meta_object.removeClass('wtai-disabled-click');
                                                        
                                                        meta_object.find('.wtai-checkboxes').prop('disabled', false);
                                                        updateHiddentext(id);
                                                    }
                                                });
                                            }
                                        }
                                        else {
                                            $.each(fieldsToProcess, function (key_bulk, type) {
                                                if (window.WTAStreamConnected) {
                                                    window.wtaStreamQueueProcessing = true;
                                                }
                                                else {
                                                    //do fallback if singalr not present
                                                    //process_queue_generate(data.results.requestId, product_id, type);
                                                }
                                            });

                                            if (altimages.length > 0) {
                                                if (window.WTAStreamConnected) {
                                                    window.wtaStreamQueueProcessing = true;
                                                }
                                            }
                                        }

                                        maybeDisableBulkButtons();

                                        $('.wtai-product-generate-completed-popup .wtai-notif-error-altimage-fields').html('');
                                        if (data.error_alt_image_message != '') {
                                            $('.wtai-product-generate-completed-popup .wtai-notif-error-altimage-fields').html(data.error_alt_image_message);
                                        }
                                    }
                                }

                                handle_single_product_edit_state(is_premium);
                                handle_density_premium_state(is_premium);
                            }
                            else {
                                if ($('.wtai-edit-product-line').find('#message').length > 0) {
                                    $('.wtai-edit-product-line').find('#message').remove();
                                }

                                //display general error message during generation
                                $('<div id="message" class="wtai-generation-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.access_denied + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));

                                $('.wtai-global-loader').removeClass('wtai-is-active');
                                $('.wtai-ai-logo').removeClass('wtai-hide');

                                $('.wtai-top-loader-current-status-txt').html( '' );
                                $(document).trigger('wtai_keyword_analysis_enable_actions');

                                $('.wtai-wp-filter').removeClass('wtai-filter-loading');
                            }

                            $('.wtai-page-generate-all').removeClass('wtai-pre-process-image-done');

                            singleGenerateAJAX = null;
                        },
                        complete: function() {
                            // Clear references
                            this.xhr = null;
                        }
                    }, 3, 1000);
                }
            }
        }
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-bulk-button-text', function (e) {
        var button = $(this);

        if (button.hasClass('wtai-disabled-during-generation')) {
            return;
        }

        if (button.hasClass('wtai-force-disabled')) {
            return;
        }        

        $('#wtai-restore-global-setting-completed').hide();


        if ($('#message-text-type-error.error').length) {
            $('#message-text-type-error.error').remove();
        }
        if (!button.hasClass('disabled')) {
            button.addClass('wtai-processing-disabled-button');
            
            $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
            $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
            $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');

            popupGenerateCompleted('hide');

            $('.wtai-page-generate-all').addClass('wtai-force-disabled');

            /*Checking Media / Shortcode exist*/
            var submittype = button.data('typesave');
            $('.wtai-bulk-button-text').addClass('disabled');
            $('.wtai-ai-logo').addClass('wtai-hide');
            $('.wtai-global-loader').addClass('wtai-is-active');

            var values = {};
            var ids = {};
            var fieldsToProcess = [];
            var hasDataToProcess = false;
            $('#postbox-container-2').find('.wtai-metabox').each(function () {
                var data_object = $(this);

                var saveField = true;
                if (submittype == 'bulk_transfer') {
                    if (data_object.find('.wtai-checkboxes').is(':checked') == false) {
                        saveField = false;
                    }
                }

                if (saveField) {
                    var type = data_object.find('.wtai-checkboxes').data('type');
                    var source_val = '';
                    data_object.find('.wtai-columns-1').addClass('wtai-loading-state');
                    if (data_object.find('.wtai-columns-3').find('.wp-editor-wrap').length > 0) {
                        data_object.find('.wtai-columns-3').find('.wp-editor-wrap').addClass('wtai-loading-state');
                    } else if (data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
                        data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').addClass('wtai-loading-state');
                    } else {
                        data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').prop('disabled', true);
                    }

                    var id = '';
                    if (data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0) {
                        id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                        source_val = wp.editor.getContent(id); // Visual tab is active
                    } else if (data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
                        id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                        source_val = wp.editor.getContent(id); // Visual tab is active
                    } else if (data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').length > 0) {
                        source_val = data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').val();
                    }

                    hasChange = false;
                    if (submittype == 'bulk_transfer') {
                        hasChange = true;
                        fieldsToProcess.push(type);
                    }
                    else {
                        hasChange = true;

                        var hasUnsavedChanges = false;
                        if( data_object.hasClass('wtai-has-unsaved-changes') ){
                            hasUnsavedChanges = true;
                        }

                        var source_newvalue = data_object.find('.wtai-data-new-text').text() + '|';
                        var source_newvalue_stripped = wtaiRemoveLastPipe(data_object.find('.wtai-data-new-text').text());
                        var current_value = data_object.find('.wtai-data-orig-text').text() + '|';

                        if ( ( wtaiAreEqualIgnoringWhitespaceAndNewline(source_newvalue, current_value) == false || hasUnsavedChanges ) && source_newvalue_stripped != '') {
                            fieldsToProcess.push(type);
                        }
                    }

                    updateHiddentext(id);

                    if (source_val == '') {
                        hasChange = false;
                    }

                    if (hasChange && data_object.find('.wtai-columns-3').find('input[type="hidden"].wtai-api-data-text-id').attr('value')) {
                        // Check if the type is in the fieldsToProcess array.
                        if ($.inArray(type, fieldsToProcess) !== -1) {
                            ids[type] = data_object.find('.wtai-columns-3').find('input[type="hidden"].wtai-api-data-text-id').attr('value');
                            
                            source_val = wtaiRestoreWpPreserve(source_val); // Handling for tinymce preserve script and style tags
                            
                            values[type] = source_val;

                            data_object.addClass('wtai-disabled-click');

                            hasDataToProcess = true;
                        }
                    }
                }
            });

            var date = new Date();
            var offset = date.getTimezoneOffset();

            var api_publish = 0;
            var do_process = false;
            if (submittype == 'bulk_transfer') {
                api_publish = 1;

                if ($('#postbox-container-2 .wtai-metabox .wtai-checkboxes:checked').length > 0) {
                    do_process = true;
                }
            } else {
                api_publish = 0;

                do_process = true;
            }

            if (hasDataToProcess) {
                do_process = true;
            }

            // Save / Transfer alt image texts
            var altValues = [];
            var hasAltTextToProcess = false;

            $('#postbox-container-2').find('.wtai-image-alt-metabox').each(function () {
                var data_object = $(this);

                var saveField = false;
                if (submittype == 'bulk_transfer') {
                    if (data_object.find('.wtai-checkboxes-alt').is(':checked') == true) {
                        saveField = true;

                        if( data_object.find('.wtai-single-transfer-alt-btn').hasClass('wtai-disabled-button') ){
                            saveField = false;
                        }
                    }
                }
                else {
                    var source_newvalue = data_object.find('.wtai-data-new-text').text() + '|';
                    var source_newvalue_stripped = wtaiRemoveLastPipe(data_object.find('.wtai-data-new-text').text());
                    var current_value = data_object.find('.wtai-data-orig-text').text() + '|';

                    if (wtaiAreEqualIgnoringWhitespaceAndNewline(source_newvalue, current_value) == false && source_newvalue_stripped != '') {
                        saveField = true;
                    }
                }

                var attachment_id = $(this).attr('data-id');
                var text_id = data_object.find('.wtai-api-data-image_alt_text_id').val();
                var alt_text = data_object.find('.wtai-wp-editor-setup-alt').val();

                if (saveField && text_id != '' && alt_text != '') {
                    var value = {
                        attachment_id: attachment_id,
                        text_id: text_id,
                        alt_text: alt_text,
                    }

                    altValues.push(value);

                    hasAltTextToProcess = true;
                }
            });

            function executeNormalTextProcessing(){
                if (do_process) {
                    clearSingleTransferNetworkErrorMessage();
                    
                    $('.wtai-ai-logo').addClass('wtai-hide-force-transfer');
                    $('.wtai-global-loader').addClass('wtai-is-active-force-transfer');
                    setSingleTransferInProgress(true);

                    if( api_publish == 1 ){
                        $('.wtai-top-loader-current-status-txt').html( WTAI_OBJ.transferringTextLabel );
                    } else {
                        $('.wtai-top-loader-current-status-txt').html( WTAI_OBJ.savingTextLabel );
                    }

                    $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
                    $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
                    $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');
                    
                    var wtai_nonce = get_product_edit_nonce();
    
                    $.ajax({
                        type: 'POST',
                        dataType: 'JSON',
                        url: WTAI_OBJ.ajax_url,
                        data: {
                            action: 'wtai_store_bulk_text',
                            browsertime: offset,
                            product_id: $('#wtai-edit-post-id').val(),
                            data_ids: ids,
                            data_fields: values,
                            publish: api_publish,
                            submittype: submittype,
                            wtai_nonce: wtai_nonce,
                        },
                        success: function (data) {
                            $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                            $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                            $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');
                            
                            if (data.access) {
                                if (data.message) {
                                    setSingleTransferInProgress(false);

                                    // Only display the error message if there is no alt text to process.
                                    if( ! hasAltTextToProcess ){
                                        if (data.message == 'expire_token') {
                                            if ($('.wtai-edit-product-line').find('#message-text-type-error').length > 0) {
                                                $('.wtai-edit-product-line').find('#message-text-type-error').remove();
                                            }
                                            $('<div id="message-text-type-error" class="error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.expire_token + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                                        } else {
                                            if ($('.wtai-edit-product-line').find('#message-text-type-error').length > 0) {
                                                $('.wtai-edit-product-line').find('#message-text-type-error').remove();
                                            }
                                            $('<div id="message-text-type-error" class="error notice wtai-notice is-dismissible"><p>' + data.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                                        }
        
                                        $('.wtai-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');
                                    } 
                                } else {
                                    if (data.results) {
                                        if (submittype == 'bulk_transfer') {
                                            $('#major-publishing-actions').find('.wtai-bulk-button-text ').removeClass('wtai-proceed');
    
                                            $.each(data.results[$('#wtai-edit-post-id').val()], function (post_field_type, post_field_value) {
                                                var textcount = '';
                                                var class_limit = '';
                                                switch (post_field_type) {
                                                    case 'product_description':
                                                    case 'product_excerpt':
                                                        break;
                                                    default:
    
                                                        var source_string_count = post_field_value['count'];
                                                        var count = source_string_count + '/' + WTAI_OBJ.text_limit[post_field_type];
                                                        count = '<span class="wtai-char-count">' + WTAI_OBJ.char.replace('%char%', count) + '</span>';
                                                        if (parseInt(source_string_count) > parseInt(WTAI_OBJ.text_limit[post_field_type])) {
                                                            class_limit = 'over_limit';
                                                        }
                                                        textcount = textcount + count + ' | ';
                                                        break;
                                                }
    
                                                var source_word_count = post_field_value['words'];
                                                var words = source_word_count;
                                                words = '<span class="word-count">' + WTAI_OBJ.words.replace('%words%', words) + '</span>';
                                                textcount = textcount + words;
    
                                                var content = data.results[$('#wtai-edit-post-id').val()][post_field_type]['text'];
                                                content = $('<div>').html(content);
                                                content.find('.wtai-highlight, .wtai-highlight2').contents().unwrap();
                                                var htmlContent = content.html();
    
                                                var generatedText = '';
                                                if (post_field_type == 'product_description' || post_field_type == 'product_excerpt') {
                                                    generatedText = htmlContent;
                                                }
                                                else {
                                                    //generatedText = htmlContent.replace(/\n/g, '<br>');
                                                    generatedText = htmlContent;
                                                    generatedText = wtaiRemoveLastBr(generatedText);
                                                }
    
                                                var generatedCharCount = 0;
                                                if (post_field_type == 'product_description' || post_field_type == 'product_excerpt') {
                                                    generatedCharCount = data.results[$('#wtai-edit-post-id').val()][post_field_type]['string_count'];
                                                }
                                                else {
                                                    generatedCharCount = $('#wtai-product-details-' + post_field_type).find('.wtai-generate-value-wrapper .wtai-char-counting .wtai-char-count').attr('data-count');
                                                }
    
                                                var generatedWordCount = $('#wtai-product-details-' + post_field_type).find('.wtai-generate-value-wrapper .wtai-char-counting .word-count').attr('data-count');
    
                                                $('#wtai-product-details-' + post_field_type).find('.wtai-current-value-wrapper').find('.wtai-current-text').find('p').html(generatedText);
                                                
                                                if (post_field_type == 'product_description' || post_field_type == 'product_excerpt') {
                                                    generatedCharCount = $('#wtai-product-details-' + post_field_type).find('.wtai-current-value .wtai-text-message').text().trim().length;
                                                }

                                                $('#wtai-product-details-' + post_field_type).find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.wtai-char-count').html(generatedCharCount);
                                                $('#wtai-product-details-' + post_field_type).find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.word-count').html(generatedWordCount);
    
                                                updateProductGridTransfer(post_field_type, htmlContent);
    
                                                var id = '';
                                                if ($('#wtai-product-details-' + post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0) {
                                                    id = $('#wtai-product-details-' + post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                                } else if ($('#wtai-product-details-' + post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
                                                    id = $('#wtai-product-details-' + post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                                }
    
                                                if (id != '') {
                                                    updateHiddentext(id);
                                                }
                                            });
    
                                            rewrite_toggle_credit_behavior();
    
                                            //check mark as reviewed
                                            $('.wtai-review-check').prop('checked', true);
                                            $('.wtai-review-check').prop('disabled', true);
                                            $('.wtai-review-check').closest('.wtai-review-wrapper').addClass('wtai-review-wrapper-disabled');
    
                                            //disable save button
                                            $('#save-action .wtai-bulk-button-text').addClass('disabled');
                                        }
                                        else {
    
                                        }
    
                                        if (submittype == 'bulk_generated') {
                                            bulk_transfer_button_behavior();
                                            $('.wtai-bulk-button-text').removeClass('disabled');
    
                                            //check mark as reviewed
                                            $('.wtai-review-check').prop('checked', false);
                                            $('.wtai-review-check').prop('disabled', false);
                                            $('.wtai-review-check').closest('.wtai-review-wrapper').removeClass('wtai-review-wrapper-disabled');
    
                                            //disable save button
                                            $('#save-action .wtai-bulk-button-text').addClass('disabled');
                                        }
    
                                        $.each(data.results, function (post_id, post_fields) {
                                            $.each(post_fields, function (post_field, post_values) {
                                                var table_row_object = $('#wtai-table-list-' + post_id);
                                                if (post_field == 'generate_date' || post_field == 'transfer_date') {
                                                    table_row_object.find('.wtai_' + post_field).html(post_values);
                                                } else {
                                                    table_row_object.find('.' + post_field).html(post_values['trim']);
                                                    table_row_object.find('.' + post_field).attr('data-text', post_values['text']);
                                                    if (post_field.indexOf('wtai_') !== -1) {
                                                        var nonwta = post_field.replace('wtai_', '');
    
                                                        if (table_row_object.find('.transfer_' + nonwta).find('.transfer_feature').hasClass('wtai-disabled-button')) {
                                                            table_row_object.find('.transfer_' + nonwta).find('.transfer_feature').removeClass('wtai-disabled-button');
                                                        }
                                                    } else {
                                                        var nonwta = post_field;
                                                    }
    
                                                    //lets reenable tooltip
                                                    table_row_object.find('.wtai_' + post_field).html(post_values['trim']);
                                                    table_row_object.find('.wtai_' + post_field).attr('data-text', post_values['text']);
    
                                                    table_row_object.find('.column-' + post_field).html(post_values['trim']);
                                                    table_row_object.find('.column-' + post_field).attr('data-text', post_values['text']);
    
                                                    add_hover_preview_tooltip_in_grid( post_values['trim'], post_field, post_id );
                                                    add_hover_preview_tooltip_in_grid( post_values['trim'], 'wtai_' + post_field, post_id );
                                                }
                                            });
                                        });
                                    }
                                }
    
                                var is_premium = data.is_premium;
                                handle_single_product_edit_state(is_premium);
                                handle_density_premium_state(is_premium);
    
                            } else {
                                setSingleTransferInProgress(false);

                                var message = '<p>' + WTAI_OBJ.access_denied + '</p>';
                                var class_name = 'error notice wtai-notice ';
                                if (message) {
                                    $('<div id="message-text-type-error" class="' + class_name + ' is-dismissible">' + message + '</div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                                }
                            }
    
                            $('#postbox-container-2').find('.wtai-metabox').each(function () {
                                var data_object = $(this);
                                var type = $(this).data('type');
                                data_object.find('.wtai-columns-1').removeClass('wtai-loading-state');
                                if (data_object.find('.wtai-columns-3').find('.wp-editor-wrap').length > 0) {
                                    data_object.find('.wtai-columns-3').find('.wp-editor-wrap').removeClass('wtai-loading-state');
                                } else {
                                    data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').prop('disabled', false);
                                }
    
                                data_object.removeClass('wtai-disabled-click');
    
                                var id = '';
                                var source_val = '';
                                if (data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0) {
                                    id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                    source_val = wp.editor.getContent(id); // Visual tab is active
                                } else if (data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
                                    id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                    source_val = wp.editor.getContent(id); // Visual tab is active
                                } else if (data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').length > 0) {
                                    source_val = data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').val();
                                }
    
                                if (data_object.find('.wtai-checkboxes').is(':checked') == true) {
                                    if (submittype != 'bulk_transfer') {
                                        if (fieldsToProcess.indexOf(type) != -1) {
                                            data_object.find('.wtai-transferred-status-label').show();
                                            data_object.find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                        }
    
                                        updateToolTipForTransferSingleButton(1);
                                    }
                                    else {
	                    data_object.find('.wtai-transferred-status-label').hide();
	                    data_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
	                    data_object.find('.wtai-single-transfer-btn').removeClass('wtai-has-data-to-transfer');
    
                                        updateToolTipForTransferSingleButton(1);
    
                                        // hide review status flags
                                        data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-comment-form').html('');
                                        data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-label').html('');
                                        data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite').addClass('hidden');
                                    }
                                }
                                else {
                                    if (submittype != 'bulk_transfer') {
                                        if (fieldsToProcess.indexOf(type) != -1 && source_val != '') {
                                            data_object.find('.wtai-transferred-status-label').show();
                                            data_object.find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                        }
    
                                        updateToolTipForTransferSingleButton(1);
                                    }
                                }
                            });
    
                            //check if we should disable review after transfer
                            if (submittype == 'bulk_transfer') {
                                after_transfer_review_state();
                            }
    
                            $('#postbox-container-2').find('.wtai-metabox').each(function () {
                                var data_object = $(this);
                                if (data_object.hasClass('wtai-metabox-update')) {
                                    data_object.removeClass('wtai-metabox-update');
                                }
    
                                data_object.removeClass('wtai-disabled-click');
    
                            });
    
                            //bulk transfer button behavior
                            if (submittype != 'bulk_transfer') {
                                handle_single_transfer_button_state();
                            }
    
                            bulk_transfer_button_behavior();

                            $('.wtai-single-transfer-alt-btn').removeClass('wtai-processing-disabled-button');
                            $('.wtai-single-transfer-btn').removeClass('wtai-processing-disabled-button');
                            $('.wtai-bulk-button-text').removeClass('wtai-processing-disabled-button');

                            $('.wtai-ai-logo').removeClass('wtai-hide-force-transfer');
                            $('.wtai-global-loader').removeClass('wtai-is-active-force-transfer');

                            $('.wtai-ai-logo').addClass('wtai-hide');
                            $('.wtai-global-loader').removeClass('wtai-is-active');

                            $('.wtai-top-loader-current-status-txt').html( '' );

                            $('.wtai-page-generate-all').removeClass('wtai-force-disabled');
                        },
                        error: handleSingleTransferAjaxError,
                        complete: function() {
                            // Clear references
                            this.xhr = null;
                        }
                    });
                } 
            }

            if (altValues && altValues.length > 0) {
                var product_id = $(this).attr('data-product-id');
            
                var submit_type = '';
                if (submittype == 'bulk_transfer') {
                    submit_type = 'transfer';
                }

                $('.wtai-single-transfer-btn').addClass('wtai-processing-disabled-button');
                $('.wtai-single-transfer-alt-btn').addClass('wtai-processing-disabled-button');
                
                // Pass callback to execute after alt text processing
                var callback = null;
                if( do_process ){
                    callback = executeNormalTextProcessing;
                }
                
                handle_alt_text_save_and_transfer(product_id, altValues, api_publish, submit_type, callback);
            } else if (do_process) {
                $('.wtai-single-transfer-btn').addClass('wtai-processing-disabled-button');
                $('.wtai-single-transfer-alt-btn').addClass('wtai-processing-disabled-button');

                // If no alt text to process, run immediately
                executeNormalTextProcessing();
            }  
        }
        e.preventDefault();
    });

    (function () {
        tinymce.create('tinymce.plugins.wtacustomlink', {
            init: function (editor) {
                // Add a button that opens a window
                editor.addButton('wtacustomlink', {
                    title: WTAI_OBJ.tinymcelinktext1,
                    icon: 'link',
                    onclick: function () {
                        // Get selected text and link attributes if any
                        var selectedText = editor.selection.getContent({ format: 'text' });
                        var selectedNode = editor.selection.getNode();
                        var linkUrl = '';
                        var linkTarget = '';
                        if (selectedNode.nodeName === 'A') {
                            linkUrl = selectedNode.href;
                            linkTarget = selectedNode.target;
                        }

                        // Open window
                        var winLink = editor.windowManager.open({
                            title: WTAI_OBJ.tinymcelinktext1,
                            body: [
                                { type: 'textbox', name: 'linkText', label: WTAI_OBJ.tinymcelinktext4, value: selectedText },
                                { type: 'textbox', name: 'linkUrl', label: WTAI_OBJ.tinymcelinktext5, value: linkUrl },
                                { type: 'checkbox', name: 'openNewWindow', label: WTAI_OBJ.tinymcelinktext6, checked: linkTarget === '_blank' }
                            ],
                            buttons: [
                                {
                                    text: WTAI_OBJ.tinymcelinktext2,
                                    subtype: 'primary',
                                    onclick: function () {
                                        winLink.submit();
                                    }
                                },
                                {
                                    text: WTAI_OBJ.tinymcelinktext3,
                                    onclick: function () {
                                        editor.windowManager.close();
                                    }
                                }
                            ],
                            onsubmit: function (e) {
                                // Insert or update link when the window form is submitted
                                var linkText = e.data.linkText.trim();
                                var linkUrl = e.data.linkUrl.trim();
                                var openNewWindow = e.data.openNewWindow;
                                var html = '<a href="' + linkUrl + '"';
                                if (openNewWindow) {
                                    html += ' target="_blank"';
                                }
                                html += '>' + (linkText !== '' ? linkText : selectedText) + '</a>';

                                if (selectedNode.nodeName === 'A') {
                                    // Update existing link
                                    editor.selection.setContent(html);
                                } else {
                                    // Insert new link
                                    editor.insertContent(html);
                                }
                            },
                            oncancel: function () {
                                // Close the window when the user clicks outside of it
                                editor.windowManager.close();
                            }
                        });
                    }
                });
            },
            createControl: function () {
                return null;
            },
            getInfo: function () {
                return {
                    longname: 'WTA Custom Link Plugin',
                    author: '1902',
                    version: '1.0'
                };
            }
        });
        tinymce.PluginManager.add('wtacustomlink', tinymce.plugins.wtacustomlink);
    })();

    $(document).on('click.wtai', '.wtai-cwe-action-title', function (e) {
        e.preventDefault();

        if ($(this).hasClass('disabled_on_edit_button')) {
            return;
        }

        if ($(this).closest('tr').hasClass('wtai-ko-processing')) {
            return;
        }

        if ($(this).closest('tr').hasClass('wtai-processing')) {
            return;
        }

        $(this).parent().find('.wtai-cwe-action-button.wtai-cwe-action-button-edit').trigger('click');
    });

    function sync_grid_title_disabled_state( rowScope ) {
        var rows = rowScope && rowScope.length ? rowScope : $('.wtai-list-table tbody tr');

        rows.each(function() {
            var row = $(this);
            var shouldDisableTitle =
                row.hasClass('wtai-processing') ||
                row.hasClass('wtai-ko-processing') ||
                row.hasClass('wtai-processing-transfer') ||
                row.find('.wtai-cwe-action-button.wtai-cwe-action-button-edit').hasClass('disabled_on_edit_button');

            row.find('.wtai_title > a.wtai-cwe-action-title').toggleClass('disabled_on_edit_button', shouldDisableTitle);
        });
    }

    sync_grid_title_disabled_state();

    //load tinymce editors
    load_tiny_mce();

    function cleanup_existing_editors() {
        // Remove all editors from your specific wrapper
        $('#wpwrap').find('.wtai-wp-editor-setup, .wtai-wp-editor-setup-others').each(function() {
            var id = $(this).attr('id');
            if (id && wp.editor) {
                wp.editor.remove(id);
            }
        });
    }

    function load_tiny_mce() {
        cleanup_existing_editors();

        // Change the label globally
        if ( wp && wp.media && wp.media.view && wp.media.view.l10n ) {
            wp.media.view.l10n.insertIntoPost = WTAI_OBJ.insertImageText; // Your custom label
        }

        var readonly_editor = false;
        if( WTAI_OBJ.userIsViewer == '1' ){
            readonly_editor = true;
        }
        
        $('#wpwrap').find('.wtai-wp-editor-setup').each(function () {
            var id = $(this).attr('id');

            if (tinymce.get(id) == null) {
                wp.editor.initialize(
                    id,
                    {
                        tinymce: {
                            readonly: readonly_editor,
                            wpautop: false,
                            plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wtacustomlink wpeditimage media',
                            toolbar1: 'formatselect bold italic underline strikethrough numlist bullist blockquote alignleft aligncenter alignright alignnone | wtacustomlink unlink',
                            visual: true,
                            selector: 'textarea',
                            content_css: false,
                            // Add style filtering
                            valid_styles: {
                                '*': 'color,background-color,background,font-size,font-weight,font-style,text-decoration,text-align,margin,margin-top,margin-right,margin-bottom,margin-left,padding,padding-top,padding-right,padding-bottom,padding-left,border,border-top,border-right,border-bottom,border-left,border-width,border-style,border-color,width,height,float,clear,position,top,right,bottom,left,z-index,opacity,visibility,overflow,white-space,word-wrap,word-break,line-height,letter-spacing,text-transform,vertical-align'
                            },
                            invalid_styles: 'text-shadow,transform,display,list-style-type',
                            content_style: 'body *{box-sizing: border-box;}.wtai-highlight{background-color: #96C3F3; color: #303030; } .wtai-highlight2{background-color: #E9E2F2;color: #303030;} .wtai-highlight .wtai-highlight2{background-color: transparent} .wtai-highlight3{background-color: #fccccc;color: transparent;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: #303030;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width:5px; height:16px; display:none; }@keyframes changed {from {rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}blockquote{display: block;margin: 1em;}h1,h2,h3,h4,h5,h6{line-height:1.5;color:#1d2327;margin: 0 0 15px; padding:0; font-weight:600;}h1{font-size: 2em;}h2{font-size: 1.5em;}h3{font-size: 1.17em;}h4{font-size: 1em;}h5{font-size: 0.83em;}h6{font-size: 0.67em;}a{color: #2271b1;}b,strong{font-weight:600;}dd, li { margin-bottom: 6px;font-size:13px; line-height: 17px; color: #303030;}ul,ol{padding:0 0 0 30px;margin-block-start: 1em;margin-block-end: 1em;} del { text-decoration: line-through;} img{max-width: 100%;height: auto;} .alignleft {float: left;margin: 0.5em 1em 0.5em 0;} .aligncenter {display: block;margin-left: auto;margin-right: auto;} .alignright {float: right;margin: 0.5em 0 0.5em 1em;} :is(dir, menu, ol, ul) ul {list-style-type: circle;} :is(dir, menu, ol, ul) :is(dir, menu, ol, ul) ul { list-style-type: square; } img[style*="margin-left: auto"][style*="margin-right: auto"]{display: block !important;} table{border-collapse: collapse;margin-bottom: 15px;} th,td,tr,table{border: 1px solid #303030;} th,td{ padding: 5px; } .mce-item-table, .mce-item-table td, .mce-item-table th, .mce-item-table caption { border: 1px solid #303030; font-size: 13px; } code{padding: 3px 5px 2px; margin: 0 1px;background: rgba(0, 0, 0, 0.07);font-size: 13px;} pre{overflow: visible;width: max-content;min-width: 100%;white-space: pre;word-wrap: normal;}',
                            entity_encoding: 'raw',
                        },
                        quicktags: true,
                        mediaButtons: true,
                    },

                );
            }
        });

        $('#wpwrap').find('.wtai-wp-editor-setup-others').each(function () {
            var id = $(this).attr('id');
            if (tinymce.get(id) == null) {
                wp.editor.initialize(
                    id,
                    {
                        tinymce: {
                            readonly: readonly_editor,
                            wpautop: true,
                            plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern',
                            toolbar1: '',
                            toolbar: false,
                            menubar: false,
                            visual: false,
                            paste_as_text: true,
                            selector: 'textarea',
                            content_css: false,
                            // Add style filtering
                            valid_styles: {
                                '*': 'color,background-color,background,font-size,font-weight,font-style,text-decoration,text-align,margin,margin-top,margin-right,margin-bottom,margin-left,padding,padding-top,padding-right,padding-bottom,padding-left,border,border-top,border-right,border-bottom,border-left,border-width,border-style,border-color,width,height,float,clear,position,top,right,bottom,left,z-index,opacity,visibility,overflow,white-space,word-wrap,word-break,line-height,letter-spacing,text-transform,vertical-align'
                            },
                            invalid_styles: 'text-shadow,transform,display,list-style-type',
                            content_style: '.wtai-highlight{background-color: #96C3F3; color: #303030;} .wtai-highlight2{background-color: #E9E2F2; color: #303030;} .wtai-highlight .wtai-highlight2{background-color: transparent} .wtai-highlight3{background-color: #fccccc;color: transparent;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: #303030;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width: 5px; height:16px; display:none;}@keyframes changed {from {background-color:rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}blockquote{display: block;margin: 1em;}h1,h2,h3,h4,h5,h6{line-height:1.2;}img{max-width: 100%;height: auto;} .alignleft {float: left;margin: 0.5em 1em 0.5em 0;} .aligncenter {display: block;margin-left: auto;margin-right: auto;} .alignright {float: right;margin: 0.5em 0 0.5em 1em;} :is(dir, menu, ol, ul) ul {list-style-type: circle;} :is(dir, menu, ol, ul) :is(dir, menu, ol, ul) ul { list-style-type: square; } img[style*="margin-left: auto"][style*="margin-right: auto"]{display: block !important;} table{border-collapse: collapse;margin-bottom: 15px;} th,td,tr,table{border: 1px solid #303030;} th,td{ padding: 5px; } .mce-item-table, .mce-item-table td, .mce-item-table th, .mce-item-table caption { border: 1px solid #303030; font-size: 13px;}code{padding: 3px 5px 2px; margin: 0 1px;background: rgba(0, 0, 0, 0.07);font-size: 13px;} pre{overflow: visible;width: max-content;min-width: 100%;white-space: pre;word-wrap: normal;}',
                            setup: function (editor) {
                                editor.on('keyup', function () {
                                    if ($('.wtai-bulk-process').length == 0) {
                                        //added condition for #53
                                        if ($('.wtai-metabox .postbox-header .wtai-checkboxes:checked').length > 0) {
                                            $('.wtai-page-generate-all').removeClass('disabled');
                                            $('.wtai-generate-wrapper .toggle').removeClass('disabled');
                                        }

                                        $('.wtai-page-generate-all').removeClass('wtai-generating');

                                        $('#publishing-action .wtai-button-interchange').removeClass('disabled');
                                    }
                                });
                            },
                            entity_encoding: 'raw',
                        },
                        quicktags: false,
                        mediaButtons: true
                    },
                );
            }
        });

    }

    $(document).on('click.wtai', '.wtai-cwe-action-button', function (e) {
        $('#wtai-restore-global-setting-completed').hide();

        var event = $(this);
        var action = event.data('action');
        var event_tr = event.closest('tr');

        var disableCTA = false;
        if (event_tr.find('.wtai-cwe-selected').is(':disabled')) {
            disableCTA = true;
        }

        //bypass disabled button
        if (event.hasClass('wtai-disabled-button')) {
            disableCTA = true;
        }

        //bypass when the edit html page is currently loading
        if (event.hasClass('disabled_on_edit_button')) {
            disableCTA = true;
        }

        if (disableCTA && $(this).closest('tr').hasClass('wtai-ko-processing')) {
            disableCTA = true;
        }

        if (disableCTA) {
            return false;
        }

        if (window.WTAStreamConnected == true) {
            if ($('.api-connection-dot').length) {
                $('.api-connection-dot').removeClass('connected');
                $('.api-connection-dot').removeClass('disconnected');
                $('.api-connection-dot').addClass('connected');

                $('.api-connection-dot').attr('title', WTAI_STREAMING_OBJ.connectedText);
            }
        }

        var post_id = event_tr.data('id');

        switch (action) {
            case 'edit':
                $('html, body').scrollTop(0);

                topheader_post(); // maybe reposition the header on mobile when single edit product is clicked.

                //clear queue processing whenever we open a new product

                window.wtaStreamData = [];
                window.wtaStreamQueueData = [];
                window.wtaStreamQueueProcessing = false;

                // Reset stream data for keyword analysis
                window.keywordIdeasStartAnalysis = false;
                window.keywordIdeasQueueRequestId = '';
                window.keywordIdeasSource = 'all';
                window.keywordIdeasSourceType = 'all';

                $('#wpwrap').addClass('wtai-overlay');

                bulk_popup_position('single');

                $('.wtai-global-loader').addClass('wtai-is-active');
                $('.wtai-ai-logo').addClass('wtai-hide');

                var data = event_tr.data('values');

                $('.wtai-hide-step-cb-wrap').show();
                $('.wtai-hide-step-separator').show();

                // Show restore global settings button
                $('.wtai-restore-global-settings-wrap').show();
                $('.wtai-restore-global-settings-separator').show();

                $('.wtai-post-data-json').each(function () {
                    var postfield = $(this).data('postfield');

                    var elementobject = $(this);
                    switch (postfield) {
                        case 'post_title':
                            elementobject.html(event_tr.find('.wtai_title').find('a').html());
                            break;
                        case 'product_sku':
                            elementobject.html(event_tr.find('.wtai_title').find('a').attr('data-sku'));
                            break;
                        case 'post_permalink':
                            elementobject.attr('href', event_tr.find('.wtai_title').find('a').attr('href'));
                            elementobject.html(event_tr.find('.wtai_title').find('a').attr('href'));
                            break;
                        case 'post_id':
                            elementobject.attr('value', post_id);
                            break;

                        default:
                            elementobject.html(data[postfield]);
                            break;
                    }
                });

                handleKeywordOptimizationActions(false);

                $('.wtai-global-loader').addClass('wtai-is-active');
                $('.wtai-ai-logo').addClass('wtai-hide');

                var wtai_nonce = get_product_edit_nonce();

                $('body').addClass('wtai-open-single-slider');

                $('#wpwrap').addClass('wtai-loader');
                $('.wtai-slide-right-text-wrapper').addClass('wtai-disabled-click');

                beginSingleEditOpenState();

                ajaxWithRetrySingleEdit({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: {
                        action: 'wtai_product_data',
                        product_id: post_id,
                        wtai_nonce: wtai_nonce,
                        _timestamp: Date.now() // Cache buster
                    },
                    cache: false, // Disable jQuery caching
                    success: function (res) {
                        singleDataLoadedCounter++;

                        if (res.message != '1' && res.message) {
                            if ($('.wtai-edit-product-line').find('#message').length > 0) {
                                $('.wtai-edit-product-line').find('#message').remove();
                            }

                            //display general error message during generation
                            $('<div id="message" class="wtai-nonce-error error notice wtai-notice is-dismissible"><p>' + res.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                        }
                        else {
                            markSingleEditOpenStateSuccess('productData');
                            productSingleDataResponse(res);

                            $('.wtai-slide-right-text-wrapper').removeClass('wtai-disabled-click');

                            getKeywordOverallDensity();

                            //handle keyword density state
                            handle_density_premium_state(res.result['is_premium']);
                        }
                    },
                    error: handleAjaxError,
                    complete: function(jqXHR, textStatus) {
                        if (textStatus !== 'abort') {
                            settleSingleEditOpenState('productData');
                        }

                        // Clear references
                        this.xhr = null;
                    }
                }, 2, 750);

                getDataPerProductBlockInit(post_id, 1, 1);
                bulk_transfer_button_behavior();
                break;              maybe_disable_bulk_actions('1');              
            case 'transfer':
                tb_show('<h2>' + WTAI_OBJ.bulk_transfer + '</h2><p>' + WTAI_OBJ.attribute_guide + '</p>', '#TB_inline?&width=525&inlineId=wtai-bulk-transfer-modal');
                $('#TB_window').addClass('wtai-tb-window-modal-transfer');
                $('#TB_window').find('#TB_ajaxWindowTitle').css({ 'width': '492px' });
                $('#TB_window').find('.button-primary').data('id', post_id);
                $('#TB_window').find('.button-primary').attr('id', 'transfer-single-btn');

                // Remove focus from close button
                setTimeout(function() {
                    $('#TB_closeWindowButton').blur();
                }, 50);

                break;
        }

        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-cwe-action-button-history', function (e) {
        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        var event = $(this);
        var post_id = event.data('id');
        var post_link = event.attr('href');
        var post_name = event.text();
        var data = event.data('values');
        $('body').removeClass('wtai-history-global-open');
        $('.wtai-main-wrapper').removeClass('wtai-history-global-open');
        $('.wtai-btn-close-history-global').css('visibility', 'hidden');
        $('.wtai-post-data-json').each(function () {
            var postfield = $(this).data('postfield');
            var elementobject = $(this);
            switch (postfield) {
                case 'post_title':
                    elementobject.html(post_name);
                    break;
                case 'post_permalink':
                    elementobject.attr('href', post_link);
                    elementobject.html(post_link);
                    break;
                case 'post_id':
                    elementobject.attr('value', post_id);
                    break;
                default:
                    elementobject.html(data[postfield]);
                    break;
            }
        });

        $('#wpwrap').find('.wtai-wp-editor-setup').each(function () {
            var id = $(this).attr('id');
            wp.editor.initialize(
                id,
                {
                    tinymce: {
                        wpautop: true,
                        plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern',
                        toolbar1: 'formatselect bold italic underline strikethrough numlist bullist blockquote alignleft aligncenter alignright | link unlink',
                        visual: true,
                        selector: 'textarea',
                        content_css: false,
                        content_style: '.wtai-highlight{background-color: #96C3F3; color: #303030; } .wtai-highlight2{background-color: #E9E2F2;color: #303030;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: #303030;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width:5px; height:16px; display:none; }@keyframes changed {from {rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;} :is(dir, menu, ol, ul) ul {list-style-type: circle;} :is(dir, menu, ol, ul) :is(dir, menu, ol, ul) ul { list-style-type: square; }'
                    },
                    quicktags: true
                },

            );
        });

        $('#wpwrap').find('.wtai-wp-editor-setup-others').each(function () {
            var id = $(this).attr('id');
            wp.editor.initialize(
                id,
                {
                    tinymce: {
                        wpautop: true,
                        plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern',
                        toolbar1: '',
                        toolbar: '',
                        visual: true,
                        selector: 'textarea',
                        content_css: false,
                        content_style: '.wtai-highlight{background-color: #96C3F3; color: #303030;} .wtai-highlight2{background-color: #E9E2F2; color: #303030;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: #303030;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width: 5px; height:16px; display:none;}@keyframes changed {from {background-color:rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;} :is(dir, menu, ol, ul) ul {list-style-type: circle;} :is(dir, menu, ol, ul) :is(dir, menu, ol, ul) ul { list-style-type: square; }',
                        setup: function (editor) {
                            editor.on('keyup', function () {
                                if ($('.wtai-bulk-process').length == 0) {
                                    $('.wtai-page-generate-all').removeClass('disabled');
                                    $('.wtai-page-generate-all').removeClass('wtai-generating');
                                    $('.wtai-generate-wrapper .toggle').removeClass('disabled');
                                    $('#publishing-action .wtai-button-interchange').removeClass('disabled');
                                }
                            });
                        }
                    },
                    quicktags: false
                },

            );
        });

        $('#wpwrap').addClass('wtai-overlay');
        setTimeout(function () {
            $('body').addClass('wtai-open-single-slider');
            $('#wpwrap').addClass('wtai-loader');
        }, 300);

        var wtai_nonce = get_product_edit_nonce();

        handleKeywordOptimizationActions(false);
        beginSingleEditOpenState();

        ajaxWithRetrySingleEdit({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_product_data',
                product_id: post_id,
                wtai_nonce: wtai_nonce,
                _timestamp: Date.now() // Cache buster
            },
            cache: false, // Disable jQuery caching
            success: function (res) {
                singleDataLoadedCounter++;

                if (res.message != '1' && res.message) {
                    if ($('.wtai-edit-product-line').find('#message').length > 0) {
                        $('.wtai-edit-product-line').find('#message').remove();
                    }

                    //display general error message during generation
                    $('<div id="message" class="wtai-nonce-error error notice wtai-notice is-dismissible"><p>' + res.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                }
                else {
                    markSingleEditOpenStateSuccess('productData');
                    productSingleDataResponse(res);
                }
            },
            error: handleAjaxError,
            complete: function(jqXHR, textStatus) {
                if (textStatus !== 'abort') {
                    settleSingleEditOpenState('productData');
                }

                // Clear references
                this.xhr = null;
            }
        }, 2, 750);

        getDataPerProductBlockInit(post_id, 0, 1);
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-history.wtai-history-single .wtai-history-filter-button', function (e) {
        var history_object = $('.wtai-slide-right-text-wrapper').find('.wtai-history');
        var history_parent_object = $('.wtai-slide-right-text-wrapper');
        var is_keyword_pipeline = false;
        if( $('.wtai-keyword-pipeline-main-wrap.wtai-keyword-pipeline-main-wrap-open').length > 0 ){
            history_object = $('.wtai-history.wtai-history-keyword-pipeline');
            history_parent_object = $('.wtai-keyword-pipeline-main-wrap');
            is_keyword_pipeline = true;
        }

        var event = $(this);
        if (!event.hasClass('disabled')) {
            event.addClass('disabled');
            var date_from = '';
            if (event.closest('.wtai-history-filter-form').find('.wtai-history-date-from').find('.wtai-history-date-input').val() != '') {
                date_from = event.closest('.wtai-history-filter-form').find('.wtai-history-date-from').find('.wtai-history-date-input').attr('date-format');
            }

            var date_to = '';
            if (event.closest('.wtai-history-filter-form').find('.wtai-history-date-to').find('.wtai-history-date-input').val() != '') {
                date_to = event.closest('.wtai-history-filter-form').find('.wtai-history-date-to').find('.wtai-history-date-input').attr('date-format');
            }

            var author = event.closest('.wtai-history-filter-form').find('.wtai-history-date-author').find('.wtai-history-author-select').val();

            if (date_from || date_to || author) {

                var date = new Date();
                var offset = date.getTimezoneOffset();

                var wtai_nonce = get_product_edit_nonce();

                var data = {
                    action: 'wtai_single_product_history',
                    product_id: $('#wtai-edit-post-id').val(),
                    pageSize: WTAI_OBJ.pageSize,
                    browsertime: offset,
                    wtai_nonce: wtai_nonce,
                };
                if (date_from) {
                    data['date_from'] = date_from;
                }

                if (date_to) {
                    data['date_to'] = date_to;
                }

                if (author) {
                    data['author'] = author;
                }

                if (history_object.find('.wtai-history-content .wtai-no-history-found').length) {
                    history_object.find('.wtai-history-content .wtai-no-history-found').remove();
                }

                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: data,
                    beforeSend: function () {
                        event.closest('.wtai-history-filter-form').find('input').prop('disabled', true);
                        event.closest('.wtai-history-filter-form').find('select').prop('disabled', true);
                        event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-history-wrapper').remove();
                        if (event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').length > 0) {
                            event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').remove();
                        }
                        event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-history-wrapper').remove();
                        $('.wtai-global-loader').addClass('wtai-is-active');
                        $('.wtai-ai-logo').addClass('wtai-hide');
                    },
                    success: function (data) {


                        if (data.results && data.has_results == 'yes') {
                            var html = '';
                            $.each(data.results, function (history_index, history_value) {
                                html = html + '<div class="wtai-history-wrapper">';
                                html = html + '<div class="wtai-history-header-container"><div class="wtai-history-date">' + history_value['date'] + '</div>';
                                html = html + '<div class="wtai-history-author">' + history_value['action_desc'] + '</div><span class="dashicons dashicons-arrow-down-alt2"></span></div><div class="wtai-history-content-container">';
                                $.each(history_value['values'], function (index_key, value_details) {
                                    var api_content_value = value_details['value'];
                                    api_content_value = $('.wtai-history-content-corrector').html(api_content_value).html();

                                    html = html + '<div class="wtai-history-content-row">';
                                    html = html + '<div class="wtai-history-field">' + value_details['field'] + '</div>';
                                    html = html + '<div class="wtai-history-text">' + api_content_value + '</div>';
                                    html = html + '</div>';
                                });

                                html = html + '</div></div>';
                            });

                            $('.wtai-history-content-corrector').html('');

                            history_object
                                .find('.wtai-history-content')
                                .append(html);
                        }
                        else {
                            history_object
                                .find('.wtai-history-content')
                                .append('<div class="wtai-no-history-found">' + WTAI_OBJ.noHistoryMessage + '</div>');
                        }

                        if (data.cont_token) {
                            var token_html = '<div class="wtai-token-readmore-wrapper"><a href="#" class="wtai-token-readmore-btn button button-primary" data-date_to="' + data.filters.endDate + '" data-author="' + data.filters.userName + '"  data-date_from="' + data.filters.startDate + '"  data-token="' + data.cont_token + '">' + WTAI_OBJ.LoadMoreHistory + '</a></div>';
                            history_object
                                .find('.wtai-history-content')
                                .append(token_html);
                        } else {
                            history_object.find('.wtai-token-readmore-wrapper').remove();
                        }

                        event.closest('.wtai-history-filter-form').find('input').prop('disabled', false);
                        event.closest('.wtai-history-filter-form').find('select').prop('disabled', false);
                        event.removeClass('disabled');

                        $('.wtai-global-loader').removeClass('wtai-is-active');
                        $('.wtai-ai-logo').removeClass('wtai-hide');
                    },
                    error: handleAjaxError,
                    complete: function() {
                        // Clear references
                        this.xhr = null;
                    }
                });
            } else {
                event.removeClass('disabled');
            }
        }
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-history.wtai-history-single .wtai-token-readmore-btn', function (e) {
        var event = $(this);
        if (!event.hasClass('disabled')) {
            var history_object = $('.wtai-slide-right-text-wrapper').find('.wtai-history');
            var history_parent_object = $('.wtai-slide-right-text-wrapper');
            var is_keyword_pipeline = false;
            if( $('.wtai-keyword-pipeline-main-wrap.wtai-keyword-pipeline-main-wrap-open').length > 0 ){
                history_object = $('.wtai-history.wtai-history-keyword-pipeline');
                history_parent_object = $('.wtai-keyword-pipeline-main-wrap');
                is_keyword_pipeline = true;
            }
            
            var date = new Date();
            var offset = date.getTimezoneOffset();
            var wtai_nonce = get_product_edit_nonce();
            var data = {
                action: 'wtai_single_product_history',
                product_id: $('#wtai-edit-post-id').val(),
                pageSize: WTAI_OBJ.pageSize,
                browsertime: offset,
                wtai_nonce: wtai_nonce
            };
            if (event.data('date_from')) {
                data['date_from'] = event.data('date_from');
            }

            if (event.data('date_to')) {
                data['date_to'] = event.data('date_to');
            }

            if (event.data('author')) {
                data['author'] = event.data('author');
            }

            if (event.data('token')) {
                data['continue_token'] = event.data('token');
            }

            if (history_object.find('.wtai-history-content .wtai-no-history-found').length) {
                history_object.find('.wtai-history-content .wtai-no-history-found').remove();
            }

            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: data,
                beforeSend: function () {
                    event.addClass('disabled');
                    event.html(WTAI_OBJ.loading);

                },
                success: function (data) {
                    event.remove();
                    if (data.results && data.has_results == 'yes') {
                        var html = '';
                        $.each(data.results, function (history_index, history_value) {
                            html = html + '<div class="wtai-history-wrapper">';
                            html = html + '<div class="wtai-history-header-container"><div class="wtai-history-date">' + history_value['date'] + '</div>';
                            html = html + '<div class="wtai-history-author">' + history_value['action_desc'] + '</div><span class="dashicons dashicons-arrow-down-alt2"></span></div><div class="wtai-history-content-container">';
                            $.each(history_value['values'], function (index_key, value_details) {
                                var api_content_value = value_details['value'];
                                api_content_value = $('.wtai-history-content-corrector').html(api_content_value).html();

                                html = html + '<div class="wtai-history-content-row">';
                                html = html + '<div class="wtai-history-field">' + value_details['field'] + '</div>';
                                html = html + '<div class="wtai-history-text">' + api_content_value + '</div>';
                                html = html + '</div>';
                            });

                            html = html + '</div></div>';
                        });

                        $('.wtai-history-content-corrector').html('');

                        history_object
                            .find('.wtai-history-content')
                            .append(html);

                    }
                    else {
                        history_object
                            .find('.wtai-history-content')
                            .append('<div class="wtai-no-history-found">' + WTAI_OBJ.noHistoryMessage + '</div>');
                    }

                    if (data.user_list) {

                        var select_html = '';
                        $.each(data.user_list, function (index, value) {
                            if (!history_object
                                .find('.wtai-history-filter')
                                .find('.wtai-history-author-select')
                                .find('option[value="' + value + '"]').length) {
                                select_html = select_html + '<option value="' + value + '">' + value + '</option>';
                            }
                        });
                        history_object
                            .find('.wtai-history-filter')
                            .find('.wtai-history-author-select')
                            .append(select_html);


                        var select = $('#wtai-history-author-select');
                        var defaultOption = select.find('option:first');
                        var options = select.find('option:not(:first)');

                        options.sort(function (a, b) {
                            var textA = $(a).text().toUpperCase();
                            var textB = $(b).text().toUpperCase();
                            return (textA < textB) ? -1 : (textA > textB) ? 1 : 0;
                        });

                        select.empty().append(defaultOption).append(options);

                    }

                    if (data.cont_token) {
                        var token_html = '<div class="wtai-token-readmore-wrapper"><a href="#" class="wtai-token-readmore-btn button button-primary" data-date_to="' + data.filters.endDate + '" data-author="' + data.filters.userName + '"  data-date_from="' + data.filters.startDate + '"  data-token="' + data.cont_token + '">' + WTAI_OBJ.LoadMoreHistory + '</a></div>';
                        history_object
                            .find('.wtai-history-content')
                            .append(token_html);

                    } else {
                        history_object.find('.wtai-token-readmore-wrapper').remove();
                    }
                },
                error: handleAjaxError,
                complete: function() {
                    // Clear references
                    this.xhr = null;
                }
            });
        }
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-history.wtai-history-global .wtai-history-filter-button', function (e) {
        var event = $(this);
        if (!event.hasClass('disabled')) {
            event.addClass('disabled');
            var date_from = '';
            if (event.closest('.wtai-history-filter-form').find('.wtai-history-date-from').find('.wtai-history-date-input').val() != '') {
                date_from = event.closest('.wtai-history-filter-form').find('.wtai-history-date-from').find('.wtai-history-date-input').attr('date-format');
            }

            var date_to = '';
            if (event.closest('.wtai-history-filter-form').find('.wtai-history-date-to').find('.wtai-history-date-input').val() != '') {
                date_to = event.closest('.wtai-history-filter-form').find('.wtai-history-date-to').find('.wtai-history-date-input').attr('date-format');
            }

            var author = event.closest('.wtai-history-filter-form').find('.wtai-history-date-author').find('.wtai-history-author-select').val();
            if (date_from || date_to || author) {
                var date = new Date();
                var offset = date.getTimezoneOffset();

                var wtai_nonce = get_product_bulk_nonce();

                var data = {
                    action: 'wtai_global_product_history',
                    pageSize: WTAI_OBJ.pageSize,
                    browsertime: offset,
                    wtai_nonce: wtai_nonce,
                    language: WTAI_OBJ.currentLanguage
                };
                if (date_from) {
                    data['date_from'] = date_from;
                }

                if (date_to) {
                    data['date_to'] = date_to;
                }

                if (author) {
                    data['author'] = author;
                }

                if ($('.wtai-table-list-wrapper').find('.wtai-history-content .wtai-no-history-found').length) {
                    $('.wtai-table-list-wrapper').find('.wtai-history-content .wtai-no-history-found').remove();
                }

                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: data,
                    beforeSend: function () {
                        event.closest('.wtai-history-filter-form').find('input').prop('disabled', true);
                        event.closest('.wtai-history-filter-form').find('select').prop('disabled', true);
                        event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-history-wrapper').remove();
                        if (event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').length > 0) {
                            event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').remove();
                        }
                        event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-history-wrapper').remove();
                        $('.wtai-global-loader').addClass('wtai-is-active');
                    },
                    success: function (data) {

                        var hasResults = false;
                        if (data.results && data.has_results == 'yes') {
                            var html = '';
                            $.each(data.results, function (history_index, history_value) {
                                var record_status = history_value['record_status'];

                                //console.log( 'record_status:' + record_status );

                                html = html + '<div class="wtai-history-wrapper">';
                                html = html + '<div class="wtai-history-header-container"><div class="wtai-history-date">' + history_value['date'] + '</div>';
                                
                                if( record_status == 'trash' ){
                                    html = html + '<div class="wtai-history-product-name"><span class="wtai-cwe-action-button-history-span" data-id="' + history_value['product_id'] + '" data-values="' + history_value['product_data_values'] + '">' + history_value['product_name'] + '</span><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                                } else {
                                    html = html + '<div class="wtai-history-product-name"><a href="' + history_value['product_link'] + '" class="wtai-cwe-action-button-history" data-id="' + history_value['product_id'] + '" data-values="' + history_value['product_data_values'] + '">' + history_value['product_name'] + '</a><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                                }
                                
                                html = html + '<div class="wtai-history-author">' + history_value['action_desc'] + '</div></div><div class="wtai-history-content-container">';
                                $.each(history_value['values'], function (index_key, value_details) {
                                    var api_content_value = value_details['value'];
                                    api_content_value = $('.wtai-history-content-corrector').html(api_content_value).html();

                                    html = html + '<div class="wtai-history-content-row">';
                                    html = html + '<div class="wtai-history-field">' + value_details['field'] + '</div>';
                                    html = html + '<div class="wtai-history-text">' + api_content_value + '</div>';
                                    html = html + '</div>';
                                });

                                html = html + '</div></div>';

                                hasResults = true;
                            });

                            $('.wtai-history-content-corrector').html('');

                            $('.wtai-table-list-wrapper')
                                .find('.wtai-history')
                                .find('.wtai-history-content')
                                .append(html);

                        } else {
                            $('.wtai-table-list-wrapper')
                                .find('.wtai-history')
                                .find('.wtai-history-content')
                                .append('<div class="wtai-no-history-found">' + WTAI_OBJ.noHistoryMessage + '</div>');
                        }

                        if (data.cont_token && hasResults) {
                            var token_html = '<div class="wtai-token-readmore-wrapper"><a href="#" class="wtai-token-readmore-btn button button-primary" data-date_to="' + data.filters.endDate + '" data-author="' + data.filters.userName + '"  data-date_from="' + data.filters.startDate + '"  data-token="' + data.cont_token + '">' + WTAI_OBJ.LoadMoreHistory + '</a></div>';
                            $('.wtai-table-list-wrapper')
                                .find('.wtai-history')
                                .find('.wtai-history-content')
                                .append(token_html);
                        }

                        event.closest('.wtai-history-filter-form').find('input').prop('disabled', false);
                        event.closest('.wtai-history-filter-form').find('select').prop('disabled', false);
                        event.removeClass('disabled');

                        $('.wtai-global-loader').removeClass('wtai-is-active');
                    },
                    error: handleAjaxError,
                    complete: function() {
                        // Clear references
                        this.xhr = null;
                    }
                });
            } else {
                event.removeClass('disabled');
            }
        }
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-history.wtai-history-global .wtai-token-readmore-btn', function (e) {
        var event = $(this);
        if (!event.hasClass('disabled')) {
            var date = new Date();
            var offset = date.getTimezoneOffset();
            var wtai_nonce = get_product_bulk_nonce();

            var data = {
                action: 'wtai_global_product_history',
                pageSize: WTAI_OBJ.pageSize,
                browsertime: offset,
                wtai_nonce: wtai_nonce,
                language: WTAI_OBJ.currentLanguage
            };
            if (event.data('date_from')) {
                data['date_from'] = event.data('date_from');
            }

            if (event.data('date_to')) {
                data['date_to'] = event.data('date_to');
            }

            if (event.data('author')) {
                data['author'] = event.data('author');
            }

            if (event.data('token')) {
                data['continue_token'] = event.data('token');
            }

            if ($('.wtai-table-list-wrapper').find('.wtai-history-content .wtai-no-history-found').length) {
                $('.wtai-table-list-wrapper').find('.wtai-history-content .wtai-no-history-found').remove();
            }

            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: data,
                beforeSend: function () {
                    event.addClass('disabled');
                    event.html(WTAI_OBJ.loading);

                },
                success: function (data) {
                    event.remove();
                    if (data.results && data.has_results == 'yes') {
                        var html = '';
                        $.each(data.results, function (history_index, history_value) {
                            var record_status = history_value['record_status'];

                            //console.log( 'record_status:' + record_status );
                            
                            html = html + '<div class="wtai-history-wrapper">';
                            html = html + '<div class="wtai-history-header-container"><div class="wtai-history-date">' + history_value['date'] + '</div>';
                            if( record_status == 'trash' ){
                                html = html + '<div class="wtai-history-product-name"><span class="wtai-cwe-action-button-history-span" data-id="' + history_value['product_id'] + '" data-values="' + history_value['product_data_values'] + '">' + history_value['product_name'] + '</span><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                            } else {
                                html = html + '<div class="wtai-history-product-name"><a href="' + history_value['product_link'] + '" class="wtai-cwe-action-button-history" data-id="' + history_value['product_id'] + '" data-values="' + history_value['product_data_values'] + '">' + history_value['product_name'] + '</a><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                            }
                            
                            html = html + '<div class="wtai-history-author">' + history_value['action_desc'] + '</div></div><div class="wtai-history-content-container">';
                            $.each(history_value['values'], function (index_key, value_details) {
                                var api_content_value = value_details['value'];
                                api_content_value = $('.wtai-history-content-corrector').html(api_content_value).html();

                                html = html + '<div class="wtai-history-content-row">';
                                html = html + '<div class="wtai-history-field">' + value_details['field'] + '</div>';
                                html = html + '<div class="wtai-history-text">' + api_content_value + '</div>';
                                html = html + '</div>';
                            });

                            html = html + '</div></div>';
                        });

                        $('.wtai-history-content-corrector').html('');

                        $('.wtai-table-list-wrapper')
                            .find('.wtai-history')
                            .find('.wtai-history-content')
                            .append(html);

                    } else {
                        $('.wtai-table-list-wrapper')
                            .find('.wtai-history')
                            .find('.wtai-history-content')
                            .append('<div class="wtai-no-history-found">' + WTAI_OBJ.noHistoryMessage + '</div>');
                    }

                    if (data.user_list) {

                        var select_html = '';
                        $.each(data.user_list, function (index, value) {
                            if (!$('.wtai-slide-right-text-wrapper')
                                .find('.wtai-history')
                                .find('.wtai-history-filter')
                                .find('.wtai-history-author-select')
                                .find('option[value="' + value + '"]').length) {
                                select_html = select_html + '<option value="' + value + '">' + value + '</option>';
                            }
                        });
                        $('.wtai-slide-right-text-wrapper')
                            .find('.wtai-history')
                            .find('.wtai-history-filter')
                            .find('.wtai-history-author-select')
                            .append(select_html);


                        var select = $('#wtai-history-author-select');
                        var defaultOption = select.find('option:first');
                        var options = select.find('option:not(:first)');

                        options.sort(function (a, b) {
                            var textA = $(a).text().toUpperCase();
                            var textB = $(b).text().toUpperCase();
                            return (textA < textB) ? -1 : (textA > textB) ? 1 : 0;
                        });

                        select.empty().append(defaultOption).append(options);
                    }

                    if (data.cont_token) {
                        var token_html = '<div class="wtai-token-readmore-wrapper"><a href="#" class="wtai-token-readmore-btn button button-primary" data-date_to="' + data.filters.endDate + '" data-author="' + data.filters.userName + '"  data-date_from="' + data.filters.startDate + '"  data-token="' + data.cont_token + '">' + WTAI_OBJ.LoadMoreHistory + '</a></div>';
                        $('.wtai-table-list-wrapper')
                            .find('.wtai-history')
                            .find('.wtai-history-content')
                            .append(token_html);
                    }
                },
                error: handleAjaxError,
                complete: function() {
                    // Clear references
                    this.xhr = null;
                }
            });
        }
        e.preventDefault();
    });

    //close single slider
    $(document).on('click.wtai', '.wtai-slide-right-text-wrapper .wtai-close', function () {

        popupGenerateCompleted('hide');

        if ($(this).hasClass('disabled')) {
            return;
        }

        if($('.wtai-view-current-pipeline-btn').hasClass('wtai-disabled-loading-button')){
            return;
        }

        // check if keyword pipeline is open
        if($('.wtai-history.wtai-history-keyword-pipeline.wtai-active').length > 0){
            $('.wtai-btn-close-history').trigger('click');
            return;
        }

        // check if keyword pipeline is open
        if($('.wtai-keyword-pipeline-main-wrap-open').length > 0){
            $('.wtai-keyword-drawer-close-cta').trigger('click');
            return;
        }

        //check if history is open
        if ($('body').hasClass('wtai-history-open')) {
            $('.wtai-btn-close-history').trigger('click');
            return;
        }

        //check if keyword is open
        if ($('body').hasClass('wtai-keyword-open')) {
            $('.wtai-btn-close-keyword').trigger('click');
            return;
        }

        singleDataLoadedCounter = 0;

        // Maybe display the tier popup handler on close.
        $(document).trigger('wtai_maybe_display_v2_popup_banners');

        handle_single_bulk_buttons('enable');

        $('#wtai-preprocess-image-loader').hide();
        //added 2024.03.05
        $('#wpcontent').removeClass('preprocess-image');

        // Hide single product loader.
        $('.wtai-single-edit-progress-bar-wrap').hide();

        bulk_popup_position('close_single');

        $('#wtai-single-generate-request-id').val('');

        $('.wtai-single-trained-ai-model-select').val(0); // Reset training model id.

        // Remove force disabled classes from buttons.
        $('.wtai-keyword-optimization-start-analysis-btn').removeClass('wtai-force-disabled');
        $('.wtai-page-generate-all').removeClass('wtai-force-disabled');
        $('.wtai-top-loader-current-status-txt').html('');

        if (!$('.wtai-slide-right-text-wrapper').find('.wtai-close').hasClass('wtai-pending')) {
            var number_of_changes_unsave = checkChanges('nav');
            if (number_of_changes_unsave > 0) {
                popupUnsaved('close');
                return false;
            }
            producteditformClose();

            if ($('.wtai-global-loader').hasClass('wtai-is-active')) {
                $('.wtai-global-loader').removeClass('wtai-is-active');
                $('.wtai-keyword .wtai-keyword-input').removeClass('border');
            }

            window.wtaStreamData = [];
            window.wtaStreamQueueData = [];
            window.wtaStreamQueueProcessing = false;
        }
        else {
            producteditformClose();
        }
    });

    window.wtaiGetHistoryPopin = function () {
        var history_object = $('.wtai-slide-right-text-wrapper').find('.wtai-history');
        var history_parent_object = $('.wtai-slide-right-text-wrapper');
        var is_keyword_pipeline = false;
        if( $('.wtai-keyword-pipeline-main-wrap.wtai-keyword-pipeline-main-wrap-open').length > 0 ){
            history_object = $('.wtai-history.wtai-history-keyword-pipeline');
            history_parent_object = $('.wtai-keyword-pipeline-main-wrap');
            is_keyword_pipeline = true;
        }

        if( is_keyword_pipeline ){
            if (history_object.find('.wtai-calendar-field').find('.wtai-history-date-input').length > 0) {
                history_object.find('.wtai-calendar-field').find('.wtai-history-date-input').datepicker(date_picker_params);
                //console.log('datepicker params:' + date_picker_params);
            }
        }        

        if ( ! history_object.hasClass('wtai-pending') ) {
            popupGenerateCompleted('hide');

            history_object.addClass('wtai-pending');

            if ( history_parent_object.hasClass('wtai-history-open') ) {
                setTimeout(function () {
                    history_parent_object.removeClass('wtai-history-open');

                    $('.wtai-btn-close-history').hide();
                    $('body').removeClass('wtai-history-open');

                    history_object.removeClass('wtai-active');
                    history_object.removeClass('wtai-pending');

                    history_object
                        .find('.wtai-history-content')
                        .find('.wtai-history-wrapper')
                        .remove();
                    history_object
                        .find('.wtai-history-filter')
                        .find('.wtai-history-author-select')
                        .find('option:not(.wtai-option-author-default)')
                        .remove();

                    //lets clear out the dates
                    $('.wtai-history.wtai-history-single .wtai-history-filter .wtai-history-date-input').val('');

                    $('.wtai-history-keyword-pipeline-overlay').removeClass('wtai-active');
                }, 300);

            } else {
                if( is_keyword_pipeline ){
                    $('.wtai-history-keyword-pipeline-overlay').addClass('wtai-active');
                }

                history_object.find('.wtai-history-content').find('.wtai-history-wrapper').remove();
                
                if ( history_object.find('.wtai-history-content').find('.wtai-token-readmore-btn').length > 0 ) {
                    history_object.find('.wtai-history-content').find('.wtai-token-readmore-btn').remove();
                }

                var date = new Date();
                var offset = date.getTimezoneOffset();
                var wtai_nonce = get_product_edit_nonce();

                if ( history_object.find('.wtai-history-content .wtai-no-history-found').length ) {
                    history_object.find('.wtai-history-content .wtai-no-history-found').remove();
                }

                setTimeout(function () {
                    $.ajax({
                        type: 'POST',
                        dataType: 'JSON',
                        url: WTAI_OBJ.ajax_url,
                        data: {
                            action: 'wtai_single_product_history',
                            product_id: $('#wtai-edit-post-id').val(),
                            pageSize: WTAI_OBJ.pageSize,
                            browsertime: offset,
                            wtai_nonce: wtai_nonce
                        },
                        beforeSend: function () {
                            history_parent_object.addClass('wtai-history-open');

                            $('.wtai-ai-logo').addClass('wtai-hide');
                            $('.wtai-global-loader').addClass('wtai-is-active');

                            $('body').addClass('wtai-history-open');

                            $('.wtai-btn-close-history').fadeIn();
                            history_object.addClass('wtai-active');

                            if( is_keyword_pipeline ){
                                $('.wtai-history-keyword-pipeline-overlay').addClass('wtai-active');
                            }
                        },
                        success: function (data) {
                            if ( history_parent_object.hasClass('wtai-history-open') ) {
                                if (data.results && data.has_results == 'yes') {
                                    var html = '';
                                    $.each(data.results, function (history_index, history_value) {
                                        html = html + '<div class="wtai-history-wrapper">';
                                        html = html + '<div class="wtai-history-header-container"><div class="wtai-history-date">' + history_value['date'] + '</div>';
                                        html = html + '<div class="wtai-history-author">' + history_value['action_desc'] + '</div><span class="dashicons dashicons-arrow-down-alt2"></span></div><div class="wtai-history-content-container">';
                                        $.each(history_value['values'], function (index_key, value_details) {
                                            var api_content_value = value_details['value'];
                                            api_content_value = $('.wtai-history-content-corrector').html(api_content_value).html();

                                            html = html + '<div class="wtai-history-content-row">';
                                            html = html + '<div class="wtai-history-field">' + value_details['field'] + '</div>';
                                            html = html + '<div class="wtai-history-text">' + api_content_value + '</div>';
                                            html = html + '</div>';
                                        });

                                        html = html + '</div></div>';
                                    });

                                    $('.wtai-history-content-corrector').html('');

                                    history_object
                                        .find('.wtai-history-content')
                                        .append(html);

                                } else {
                                    history_object
                                        .find('.wtai-history-content')
                                        .append('<div class="wtai-no-history-found">' + WTAI_OBJ.noHistoryMessage + '</div>');
                                }

                                if (data.user_list) {
                                    var select_html = '';
                                    $.each(data.user_list, function (index, value) {
                                        select_html = select_html + '<option value="' + value + '">' + value + '</option>';
                                    });

                                    history_object
                                        .find('.wtai-history-filter')
                                        .find('.wtai-history-author-select')
                                        .append(select_html);
                                }
                                if (data.cont_token) {
                                    var token_html = '<div class="wtai-token-readmore-wrapper"><a href="#" class="wtai-token-readmore-btn button button-primary" data-date_to="' + data.filters.endDate + '" data-author="' + data.filters.userName + '"  data-date_from="' + data.filters.startDate + '"  data-token="' + data.cont_token + '">' + WTAI_OBJ.LoadMoreHistory + '</a></div>';
                                    history_object
                                        .find('.wtai-history-content')
                                        .append(token_html);
                                } else {
                                    history_object.find('.wtai-token-readmore-wrapper').remove();
                                }

                                history_object.removeClass('wtai-pending');
                            } else {
                                history_object.find('.wtai-history-content').find('.wtai-history-wrapper').remove();
                                if ( history_object.find('.wtai-history-content').find('.wtai-token-readmore-btn').length > 0 ) {
                                    history_object.find('.wtai-history-content').find('.wtai-token-readmore-btn').remove();
                                }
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
                }, 300);
            }

            history_object.removeClass('wtai-pending');
        }
    };

    window.wtaiGetHistoryGlobalPopin = function () {
        if (!$('.wtai-table-list-wrapper').find('.wtai-history-global').hasClass('wtai-pending')) {
            $('.wtai-table-list-wrapper').find('.wtai-history-global').addClass('wtai-pending');
            if ($('.wtai-table-list-wrapper').hasClass('wtai-history-global-open')) {
                if ($('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-wrapper').length > 0) {
                    $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-wrapper').remove();
                }
                setTimeout(function () {
                    $('.wtai-table-list-wrapper').removeClass('wtai-history-global-open');
                    $('.wtai-btn-close-history-global').css('visibility', 'hidden');
                    $('body').removeClass('wtai-history-global-open');
                    $('.wtai-table-list-wrapper').find('.wtai-history-global').removeClass('wtai-active');
                    $('.wtai-table-list-wrapper').find('.wtai-history-global').removeClass('wtai-pending');
                    $('.wtai-table-list-wrapper')
                        .find('.wtai-history')
                        .find('.wtai-history-content')
                        .find('.wtai-history-wrapper')
                        .remove();
                    $('.wtai-table-list-wrapper')
                        .find('.wtai-history')
                        .find('.wtai-history-filter')
                        .find('.wtai-history-author-select')
                        .find('option:not(.wtai-option-author-default)')
                        .remove();

                    //lets clear out the dates
                    $('.wtai-history.wtai-history-global .wtai-history-filter .wtai-history-date-input').val('');
                }, 300);
            } else {
                $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-history-wrapper').remove();
                if ($('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').length > 0) {
                    $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').remove();
                }
                var date = new Date();
                var offset = date.getTimezoneOffset();
                var wtai_nonce = get_product_bulk_nonce();

                if ($('.wtai-table-list-wrapper').find('.wtai-history-content .wtai-no-history-found').length) {
                    $('.wtai-table-list-wrapper').find('.wtai-history-content .wtai-no-history-found').remove();
                }

                setTimeout(function () {
                    $.ajax({
                        type: 'POST',
                        dataType: 'JSON',
                        url: WTAI_OBJ.ajax_url,
                        data: {
                            action: 'wtai_global_product_history',
                            pageSize: WTAI_OBJ.pageSize,
                            browsertime: offset,
                            wtai_nonce: wtai_nonce,
                            language: WTAI_OBJ.currentLanguage
                        },
                        beforeSend: function () {
                            $('.wtai-table-list-wrapper').addClass('wtai-history-global-open');

                            $('.wtai-global-loader').addClass('wtai-is-active');

                            setTimeout(function () {
                                $('body').addClass('wtai-history-global-open');
                                $('.wtai-btn-close-history-global').css('visibility', 'visible');
                                $('.wtai-table-list-wrapper').find('.wtai-history-global').addClass('wtai-active');
                            }, 450);

                            //remove select options except default
                            $('.wtai-table-list-wrapper')
                                .find('.wtai-history')
                                .find('.wtai-history-filter')
                                .find('.wtai-history-author-select')
                                .find('option:not(.wtai-option-author-default)')
                                .remove();

                        },
                        success: function (data) {
                            if ($('.wtai-table-list-wrapper').hasClass('wtai-history-global-open')) {
                                if (data.results && data.has_results == 'yes') {
                                    var html = '';
                                    $.each(data.results, function (history_index, history_value) {
                                        var record_status = history_value['record_status'];

                                        //console.log( 'record_status:' + record_status );

                                        html = html + '<div class="wtai-history-wrapper">';
                                        html = html + '<div class="wtai-history-header-container"><div class="wtai-history-date">' + history_value['date'] + '</div>';
                                        
                                        if( record_status == 'trash' ){
                                            html = html + '<div class="wtai-history-product-name"><span class="wtai-cwe-action-button-history-span" data-id="' + history_value['product_id'] + '" data-values="' + history_value['product_data_values'] + '">' + history_value['product_name'] + '</span><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                                        } else {
                                            html = html + '<div class="wtai-history-product-name"><a href="' + history_value['product_link'] + '" class="wtai-cwe-action-button-history" data-id="' + history_value['product_id'] + '" data-values="' + history_value['product_data_values'] + '">' + history_value['product_name'] + '</a><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                                        }
                                        html = html + '<div class="wtai-history-author">' + history_value['action_desc'] + '</div></div><div class="wtai-history-content-container">';
                                        $.each(history_value['values'], function (index_key, value_details) {
                                            var api_content_value = value_details['value'];
                                            api_content_value = $('.wtai-history-content-corrector').html(api_content_value).html();

                                            html = html + '<div class="wtai-history-content-row">';
                                            html = html + '<div class="wtai-history-field">' + value_details['field'] + '</div>';
                                            html = html + '<div class="wtai-history-text">' + api_content_value + '</div>';
                                            html = html + '</div>';
                                        });

                                        html = html + '</div></div>';
                                    });

                                    $('.wtai-history-content-corrector').html('');

                                    $('.wtai-table-list-wrapper')
                                        .find('.wtai-history')
                                        .find('.wtai-history-content')
                                        .append(html);

                                } else {
                                    $('.wtai-table-list-wrapper')
                                        .find('.wtai-history')
                                        .find('.wtai-history-content')
                                        .append('<div class="wtai-no-history-found">' + WTAI_OBJ.noHistoryMessage + '</div>');
                                }

                                if (data.user_list) {
                                    var select_html = '';
                                    $.each(data.user_list, function (index, value) {
                                        select_html = select_html + '<option value="' + value + '">' + value + '</option>';
                                    });
                                    $('.wtai-table-list-wrapper')
                                        .find('.wtai-history')
                                        .find('.wtai-history-filter')
                                        .find('.wtai-history-author-select')
                                        .append(select_html);
                                }

                                if (data.cont_token) {
                                    var token_html = '<div class="wtai-token-readmore-wrapper"><a href="#" class="wtai-token-readmore-btn button button-primary" data-date_to="' + data.filters.endDate + '" data-author="' + data.filters.userName + '"  data-date_from="' + data.filters.startDate + '"  data-token="' + data.cont_token + '">' + WTAI_OBJ.LoadMoreHistory + '</a></div>';
                                    $('.wtai-table-list-wrapper')
                                        .find('.wtai-history')
                                        .find('.wtai-history-content')
                                        .append(token_html);

                                }
                                $('.wtai-table-list-wrapper').find('.wtai-history-global').removeClass('wtai-pending');
                            } else {
                                $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-history-wrapper').remove();
                                if ($('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').length > 0) {
                                    $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').remove();
                                }
                            }

                            $('.wtai-global-loader').removeClass('wtai-is-active');
                        },
                        error: handleAjaxError,
                        complete: function() {
                            // Clear references
                            this.xhr = null;
                        }
                    });
                }, 300);
            }
            $('.wtai-table-list-wrapper').find('.wtai-history-global').removeClass('wtai-pending');
        }
    };

    function resetFeedbackForm(){
        // clear or hide the feedback form.
        $('.wtai-generate-feedback').addClass('wtai-feedback-hidden');
    
        $('.wtai-generate-feedback').find(`input[name="wtai_field_type"]`).val('');
        $('.wtai-generate-feedback').find(`input[name="wtai_generated_value"]`).val('');
        $('.wtai-generate-feedback').find(`input[name="wtai_text_id"]`).val('');
        $('.wtai-generate-feedback').find(`input[name="wtai_record_id"]`).val('');
        $('.wtai-generate-feedback').find(`input[name="wtai_rating"]`).val('');

        $('.wtai-generate-feedback').find(`.wtai-generate-feedback-btn.wtai-generate-feedback-thumbs-up`).addClass('active');
        $('.wtai-generate-feedback').find(`.wtai-generate-feedback-btn.wtai-generate-feedback-thumbs-down`).addClass('active');

        $('.wtai-generate-feedback').find('.wtai-generate-feedback-btn').removeClass('active');
        $('.wtai-generate-feedback').find('.wtai-generate-feedback-popup')
            .removeClass('wtai-thumbs-up')
            .removeClass('wtai-thumbs-down');
        $('.wtai-generate-feedback').removeClass('wtai-feedback-rated');
        $('.wtai-generate-feedback').removeClass('wtai-feedback-rated');        
    }

    function applyFeedbackValues(post_id, type, res) {
        resetFeedbackForm();

        const fieldValues = res.result.api_results[post_id];

        try {
            Object.keys(fieldValues).forEach(function (key) {
                var field = fieldValues[key];
                const fieldObj = field[0];
                const fieldFeedback = $(`.wtai-generate-feedback.${type}-${key}`);

                if (fieldObj['id']) {

                    fieldFeedback.removeClass('wtai-feedback-hidden');

                    fieldFeedback.find(`input[name="wtai_field_type"]`).val(key);
                    fieldFeedback.find(`input[name="wtai_generated_value"]`).val(fieldObj['value']);
                    fieldFeedback.find(`input[name="wtai_text_id"]`).val(fieldObj['id']);
                    fieldFeedback.find(`input[name="wtai_record_id"]`).val(post_id);
                    fieldFeedback.find(`input[name="wtai_rating"]`).val(fieldObj?.feedback?.rating || '');

                    if (fieldObj['feedback'] !== null && fieldObj['feedback'] != '') {
                        fieldFeedback.addClass('wtai-feedback-rated');
                        if (fieldObj['feedback']['rating'] === 'thumbs-up') {
                            fieldFeedback.find(`.wtai-generate-feedback-btn.wtai-generate-feedback-thumbs-up`).addClass('active');
                        } else {
                            fieldFeedback.find(`.wtai-generate-feedback-btn.wtai-generate-feedback-thumbs-down`).addClass('active');
                        }
                    } else {
                        /** */
                        fieldFeedback.find('.wtai-generate-feedback-btn').removeClass('active');
                        fieldFeedback.find('.wtai-generate-feedback-popup')
                            .removeClass('wtai-thumbs-up')
                            .removeClass('wtai-thumbs-down');
                        fieldFeedback.removeClass('wtai-feedback-rated');
                        fieldFeedback.removeClass('wtai-feedback-rated');
                    }

                    fieldFeedback.find('.wtai-generate-feedback-popup-textarea').each(function () {
                        var $this = $(this);
                        var text = $this.val();
                        var charCount = text.length;
                        var charCountText = charCount + '/' + WTAI_FEEDBACK_OBJ.feedback_text_limit;

                        var text_html = '<span class="wtai-feedback-char-counting"><span class="wtai-feedback-char-count">' + WTAI_FEEDBACK_OBJ.char.replace('%char%', charCountText) + '</span></span>';
                        $this.siblings('.wtai-feedback-text-count-details').html(text_html);
                    });

                }
            });
        } catch (exceptionError) {
        }
    }

    function getDataPerProductBlockInit(post_id, refresh_credits = 1, reset_voice_style = 1) {
        $('#wtai-edit-post-id').val(post_id);

        removeHighlightkeywords();

        initializeToolTipForGenerateFilter();
        initializeToolTipForSingleTransferButtons();

        //step guide hide state
        if ($('.wtai-hide-step-cb-wrap #wtai-hide-step-cb').is(':checked')) {
            $('.wtai-step-guideline').addClass('wtai-hide');
        }
        else {
            $('.wtai-step-guideline').removeClass('wtai-hide');
        }

        if ($('.wtai-edit-product-line').find('#message').length > 0) {
            $('.wtai-edit-product-line').find('#message').remove();
        }

        $('.insert-media.add_media').prop('disabled', true);

        $('.wtai-generate-textarea-wrap').removeClass('wtai-disable-scroll');

        $('#wtai-single-generate-request-id').val('');

        $('.wtai-wp-filter').addClass('wtai-filter-loading');

        $('.wtai-top-loader-current-status-txt').html('');

        var wtai_nonce = get_product_edit_nonce();

        ajaxWithRetrySingleEdit({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_single_product_data_text',
                product_id: post_id,
                refresh_credits: refresh_credits,
                wtai_nonce: wtai_nonce,
                _timestamp: Date.now() // Cache buster
            },
            cache: false, // Disable jQuery caching
            success: function (res) {
                singleDataLoadedCounter++;

                // Display popup banner on open of edit page.
                $(document).trigger('wtai_display_v2_tier_banner', { banner_html: res.result.v2_popup_banner_html } );

                if (res.success != '1' && res.message) {
                    if ($('.wtai-edit-product-line').find('#message').length > 0) {
                        $('.wtai-edit-product-line').find('#message').remove();
                    }

                    //display general error message during generation
                    $('<div id="message" class="wtai-nonce-error error notice wtai-notice is-dismissible"><p>' + res.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                }
                else {
                    // Update product desc length
                    if( res.result.product_description_global_length ){
                        $('.wtai-slide-right-text-wrapper #product_description_length_min').val(res.result.product_description_global_length.min);
                        $('.wtai-slide-right-text-wrapper #product_description_length_max').val(res.result.product_description_global_length.max);
                    }

                    // Update product excerpt length
                    if( res.result.product_excerpt_global_length ){
                        $('.wtai-slide-right-text-wrapper #product_excerpt_length_min').val(res.result.product_excerpt_global_length.min);
                        $('.wtai-slide-right-text-wrapper #product_excerpt_length_max').val(res.result.product_excerpt_global_length.max);
                    }

                    applyFeedbackValues(post_id, 'product', res);

                    var is_premium = res.result.is_premium;

                    // Display ad banner.
                    if (res.result['ad_banner_html'] != '') {
                        $('.wtai-ads-placeholder-wrap').html(res.result['ad_banner_html']);
                    }

                    //step guide hide state
                    if (res.result['hide_step_guide'] == '1') {
                        $('.wtai-step-guideline').addClass('wtai-hide');
                    }
                    else {
                        $('.wtai-step-guideline').removeClass('wtai-hide');
                    }

                    if (res.result['available_credit_label'] != '') {
                        $('.wtai-credit-available-wrap .wtai-credit-available').html(res.result['available_credit_label']);
                    }

                    var wtai_preselected_types = res.result.wtai_preselected_types;

                    //compute credits needed 
                    $('#postbox-container-2 .postbox-header .wtai-checkboxes').each(function () {
                        var cb_data_type = $(this).attr('data-type');
                        if (wtai_preselected_types.length > 0 && wtai_preselected_types.indexOf(cb_data_type) > -1) {
                            $(this).prop('checked', true);
                        }
                        else {
                            $(this).prop('checked', false);
                        }
                    });

                    //set user preference tones
                    var preference_tones = res.result.preference_tones;
                    if (preference_tones.length > 0) {
                        $('.postbox-container .wtai-product-tones-cb').prop('checked', false);

                        $('.postbox-container .wtai-custom-tone-cb').prop('checked', false);
                        $('.postbox-container .wtai-custom-tone-text').val('');

                        $.each(preference_tones, function (index, tone_selection) {
                            if (tone_selection.includes('wtaCustom::')) {
                                var tone_selection_arr = tone_selection.split('::');
                                $('.postbox-container .wtai-custom-tone-cb').prop('checked', true);
                                $('.postbox-container .wtai-custom-tone-text').val(tone_selection_arr[1]);

                                var custom_tone_char_length = tone_selection_arr[1].length;
                                $('.postbox-container .wtai-custom-tone-cb').closest('.wtai-char-count-parent-wrap').find('.wtai-char-count-wrap .wtai-char-count').html(custom_tone_char_length);
                            }
                            else {
                                $('.postbox-container .wtai-product-tones-cb').each(function () {
                                    if ($(this).val() == tone_selection) {
                                        $(this).prop('checked', true);
                                    }
                                });
                            }
                        });
                    }

                    var setToneCount = 0;
                    if ($('.postbox-container .wtai-product-tones-cb:checked').length) {
                        setToneCount = $('.postbox-container .wtai-product-tones-cb:checked').length;
                    }
                    else {
                        if ($('.postbox-container .wtai-custom-tone-text').val() != '') {
                            setToneCount = 1;
                        }
                    }

                    var preference_styles = res.result.preference_styles;
                    var setStyleCount = 0;
                    if (preference_styles != '') {
                        $('.postbox-container .wtai-product-styles-cb').prop('checked', false);

                        $('.postbox-container .wtai-custom-style-cb').prop('checked', false);
                        $('.postbox-container .wtai-custom-style-text').val('');

                        if (preference_styles.includes('wtaCustom::')) {
                            var preference_styles_arr = preference_styles.split('::');
                            $('.postbox-container .wtai-custom-style-cb').prop('checked', true);
                            $('.postbox-container .wtai-custom-style-text').val(preference_styles_arr[1]);

                            var custom_style_char_length = preference_styles_arr[1].length;
                            $('.postbox-container .wtai-custom-style-cb').closest('.wtai-char-count-parent-wrap').find('.wtai-char-count-wrap .wtai-char-count').html(custom_style_char_length);

                            setStyleCount = 1;
                        }
                        else {
                            $('.postbox-container .wtai-product-styles-cb').each(function () {
                                if ($(this).val() == preference_styles) {
                                    $(this).prop('checked', true);

                                    setStyleCount = 1;
                                }
                            });
                        }
                    }

                    var setToneStyleCount = setToneCount + setStyleCount;

                    if (setToneStyleCount) {
                        $('.wtai-tone-and-style-form-wrapper .wtai-tone-and-styles-select').find('.wtai-button-label').find('.wtai-button-num').text(setToneStyleCount);
                    }

                    var preference_audiences = res.result.preference_audiences;
                    var setPreferenceCount = 0;
                    if (preference_audiences.length > 0) {
                        $('.postbox-container .wtai-product-audiences-cb').prop('checked', false);

                        $.each(preference_audiences, function (index, audience_selection) {
                            $('.postbox-container .wtai-product-audiences-cb').each(function () {
                                if ($(this).val() == audience_selection) {
                                    $(this).prop('checked', true);
                                }
                            });
                        });

                        setPreferenceCount = $('.postbox-container .wtai-product-audiences-cb:checked').length;
                    }

                    $('.wtai-audiences-form-wrapper .wtai-audiences-form-select .wtai-button-label .wtai-button-num').text(setPreferenceCount);

                    //disable formal conditioons
                    set_disallowed_combinations_single();

                    //disable rewrite if this product has not been generated yet
                    $('.wtai-generate-wrapper .button-primary.toggle').removeClass('disabled');
                    if (res.result.has_platform_text == '0') {
                        $('.wtai-generate-wrapper .button-primary.toggle').addClass('disabled');
                    }

                    $('.wtai-review-check').attr('has-generated-text', 'no');
                    $('.wtai-review-check').prop('disabled', false);
                    $('.wtai-review-check').prop('checked', false);
                    if (res.result.has_generated_text == '1') {
                        $('.wtai-review-check').attr('has-generated-text', 'yes');
                        $('.wtai-review-check').prop('disabled', false);

                        // && res.result.has_transferred_text != '1' && res.result.has_generated_not_reviewed_text != '1'
                        if (res.result.has_reviewed_text == '1' && (res.result.is_all_reviewed == '1' || res.result.is_all_generated_reviewed == '1')) {
                            $('.wtai-review-check').prop('checked', true);
                        }
                    }

                    if (res.result.is_all_transferred == '1') {
                        $('.wtai-review-check').prop('disabled', true);
                        $('.wtai-review-check').prop('checked', true);
                    }

                    $('.wtai-review-check').closest('.wtai-review-wrapper').removeClass('wtai-review-wrapper-disabled');
                    if ($('.wtai-review-check').is(':disabled')) {
                        $('.wtai-review-check').closest('.wtai-review-wrapper').addClass('wtai-review-wrapper-disabled');
                    }

                    //render SKU
                    $('.wtai-header-title .wtai-product-sku.wtai-post-data-json').html(res.result.product_sku);
                    $('.wtai-header-title .wtai-product-short-title.wtai-post-data-json').val(res.result.product_short_title);

                    var hasFormalSelected = false;
                    if (preference_tones.length > 0) {
                        $.each(preference_tones, function (pt_index, pt_value) {
                            if (pt_value.toLowerCase() == 'formal') {
                                hasFormalSelected = true;
                            }
                        });
                    }

                    //check highlight pronouns
                    if (hasFormalSelected) {
                        if ($('.wtai-highlight-incorrect-pronouns-cb').length) {
                            $('.wtai-highlight-incorrect-pronouns-label').removeClass('disabled');
                            $('.wtai-highlight-incorrect-pronouns-cb').prop('disabled', false);

                            if (res.result.wtai_highlight_pronouns == '1') {
                                $('.wtai-highlight-incorrect-pronouns-cb').prop('checked', true);
                            }
                            else {
                                $('.wtai-highlight-incorrect-pronouns-cb').prop('checked', false);
                            }

                            setTimeout(function () {
                                try {
                                    $('.wtai-highlight-incorrect-pronouns-label').tooltipster('disable');
                                }
                                catch (err) {
                                }
                            }, 300);
                        }
                    } else {
                        if ($('.wtai-highlight-incorrect-pronouns-cb').length) {
                            $('.wtai-highlight-incorrect-pronouns-label').addClass('disabled');
                            $('.wtai-highlight-incorrect-pronouns-cb').prop('disabled', true);
                            $('.wtai-highlight-incorrect-pronouns-cb').prop('checked', false);

                            setTimeout(function () {
                                try {
                                    $('.wtai-highlight-incorrect-pronouns-label').tooltipster('enable');
                                }
                                catch (err) {
                                }
                            }, 300);
                        }
                    }

                    $('#misc-publishing-actions .curtime.misc-pub-curtime #timestamp').html(res.result['post_publish_date']);

                    $('#misc-publishing-actions .wtai-product-info #wtai-post-product-type-display').html(res.result['product_type']);
                    $('#misc-publishing-actions .wtai-product-info #wtai-post-virtual-product-display').html(res.result['virtual_product']);
                    $('#misc-publishing-actions .wtai-product-info #wtai-post-downloadable-product-display').html(res.result['downloadable_product']);

                    if( res.result['product_type_key'] == 'simple' || res.result['product_type_key'] == 'bundle' ){
                        $('#misc-publishing-actions .wtai-product-info.wtai-product-downloadable').show();
                        $('#misc-publishing-actions .wtai-product-info.wtai-product-virtual').show();
                    } else {
                        $('#misc-publishing-actions .wtai-product-info.wtai-product-downloadable').hide();
                        $('#misc-publishing-actions .wtai-product-info.wtai-product-virtual').hide();
                    }

                    //load children products
                    if( res.result['children_products_html'] != '' ){
                        $('.wtai-children-products-placeholder-wrap').html(res.result['children_products_html']);

                        wtaiClampChildrenProductsToRows($('.wtai-children-products-placeholder-wrap'), 3);

                        wtaiChildInfoTooltipReposition();
                    } else {
                        $('.wtai-children-products-placeholder-wrap').html('');
                    }

                    //load early data
                    if ($('.wp-list-table').attr('data-doing-prev-next') == '1') {
                        $('.wp-heading-inline.wtai-post-title.wtai-post-data-json').html(res.result['wp_product_title']);
                        
                        $('#misc-publishing-actions .misc-pub-post-status #post-status-display').html(res.result['post_status']);
                        $('#misc-publishing-actions .misc-pub-visibility #post-visibility-display').html(res.result['post_visibility']);
                        
                        $('.wtai-header-title .wtai-post-title').css('visibility', 'visible');
                        $('.wtai-header-title .wtai-product-sku').css('visibility', 'visible');
                        $('.wp-list-table').attr('data-doing-prev-next', '');
                    }

                    // Show select all box for product attributes.
                    $('.wtai-prod-attr-select-all-wrap').show();
                    $('.wtai-other-product-details-main-wrap').addClass('wtai-attribute-select-all-loaded');

                    $('.wtai-post-data').each(function () {
                        var postfield = $(this).data('postfield');
                        var elementobject = $(this);
                        if (postfield == 'otherproductdetails') {
                            elementobject.val(res.result[postfield]);
                            elementobject.prop('disabled', false);

                            var otherProductDetailsCharLength = res.result[postfield].length;
                            elementobject.closest('.wtai-char-count-parent-wrap').find('.wtai-char-count-wrap .wtai-char-count').html(otherProductDetailsCharLength);
                        }
                        if (postfield == 'otherproductdetails_checked') {
                            if (res.result['otherproductdetails']) {
                                elementobject.prop('checked', true);
                            } else {
                                elementobject.prop('checked', false);
                            }
                        }
                        if (postfield == 'product_attr') {
                            elementobject.find('li:not(.text)').remove();
                            elementobject.prepend(res.result[postfield]);
                        }
                        if (postfield == 'post_permalink') {
                            elementobject.attr('href', res.result[postfield]);
                            elementobject.html(res.result[postfield]);
                        }
                    });

                    $('#wtai-woocommerce-product-attributes .postbox-content ul li input').css('visibility', 'visible');
                    $('#wtai-woocommerce-product-attributes .postbox-content ul li label').css('visibility', 'visible');
                    $('#wtai-woocommerce-product-attributes .postbox-content ul li .wtai-otherproddetails-container').css('visibility', 'visible');

                    //load product attrbites checked
                    var preference_product_attributes = res.result.preference_product_attributes;

                    if (preference_product_attributes.length > 0) {
                        $('#wtai-woocommerce-product-attributes.postbox.wtai-metabox .wtai-attr-checkboxes').prop('checked', false);

                        $.each(preference_product_attributes, function (index, prod_attr_pref) {
                            $('#wtai-woocommerce-product-attributes.postbox.wtai-metabox .wtai-attr-checkboxes').each(function () {
                                if ($(this).attr('data-apiname') == prod_attr_pref) {
                                    $(this).prop('checked', true);
                                }
                            });                            
                        });
                    }                    

                    if( reset_voice_style == 1 ){
                        // Initialize single temp tone style selections on load.
                        $(document).trigger('wtaisetSingleTempToneStyleSelections');

                        // Training models.
                        var training_model_options_html = res.result.training_model_options_html;
                        if (training_model_options_html != '' && $('.wtai-single-trained-ai-model-select').length > 0) {
                            $('.wtai-single-trained-ai-model-select').html(training_model_options_html);
                        }

                        var has_training_model = res.result.has_training_model;
                        if( has_training_model != '1'){
                            $('.wtai-single-trained-ai-model-wrap').addClass('wtai-empty-trained-ai-model-wrap');
                            $('.wtai-single-trained-ai-model-select').prop('disabled', true);
                            $('.wtai-single-voice-style-radio[value="trained-ai-model"]').prop('disabled', true);
                            
                            // Initialize tooltip for empty state
                            setTimeout(function () {
                                initializeEmptyTrainedAIModelSingleTooltip();
                            }, 100);
                        } else {
                            // Destroy tooltip when models are available
                            $('.wtai-single-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap').each(function() {
                                if ($(this).hasClass('tooltipstered')) {
                                    $(this).tooltipster('destroy');
                                }
                            });

                            $('.wtai-single-trained-ai-model-wrap').removeClass('wtai-empty-trained-ai-model-wrap');
                            $('.wtai-single-trained-ai-model-select').prop('disabled', false);
                            $('.wtai-single-voice-style-radio[value="trained-ai-model"]').prop('disabled', false);
                        }

                        var training_model_id = res.result.training_model_id;
                        if (training_model_id != '') {
                            $('.wtai-single-trained-ai-model-select').val(training_model_id);
                        } else {
                            $('.wtai-single-trained-ai-model-select').val(0);
                        }

                        $(document).trigger('wtaiInitializeVoiceStyleSingle');
                    }

                    var templates_option_list = res.result.template_option_list;
                    var default_template_ids = has_async_response_value( res.result.default_template_ids ) ? res.result.default_template_ids : {};

                    var do_not_show_image_invalid_popup = res.result.do_not_show_image_invalid_popup;
                    if( do_not_show_image_invalid_popup == '1' ){
                        $('.wtai-page-generate-all').addClass('wtai-do-not-show-image-invalid-popup');
                    } else {
                        $('.wtai-page-generate-all').removeClass('wtai-do-not-show-image-invalid-popup');
                    }

                    $('.wtai-loading-metabox').find('.wtai-generate-text').each(function () {
                        var data_object = $(this).closest('.wtai-loading-metabox');
                        var type = $(this).data('type');

                        if (data_object.find('.wtai-api-data-' + type).find('.wtai-text-count-details').length > 0) {
                            data_object.find('.wtai-api-data-' + type).find('.wtai-text-count-details').remove();
                        }

                        if (data_object.find('.wtai-api-data-' + type + '_value').parent().find('.wtai-text-count-details').length > 0) {
                            data_object.find('.wtai-api-data-' + type + '_value').parent().find('.wtai-text-count-details').remove();
                        }

                        var texthtml = '';
                        var overlimithtml = '';
                        var textvaluehtml = '';
                        var overlimitvaluehtml = '';
                        var generatedText = '';
                        var wpGeneratedText = '';
                        var id = '';
                        var editorTinyMCEGeneratedText = '';

                        switch (type) {
                            case 'product_description':
                            case 'product_excerpt':
                                id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                if (tinymce.get(id)) {
                                    let editorHtml = res.result[type];
                                    editorHtml = wtaiNormalizeLiteralCodeSingleLine(editorHtml);
                                    tinymce.get(id).setContent(editorHtml);

                                    editorTinyMCEGeneratedText = tinymce.get(id).getContent({ format: 'text' });
                                }

                                generatedText = res.result[type];
                                wpGeneratedText = res.result[type + '_value'];

                                updateHiddentext(id);
                                break;
                            default:
                                id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                if (tinymce.get(id)) {
                                    tinymce.get(id).setContent(res.result[type]);

                                    editorTinyMCEGeneratedText = tinymce.get(id).getContent({ format: 'text' });
                                }

                                generatedText = res.result[type];
                                generatedText = wtaiRemoveLastBr(generatedText);

                                //wpGeneratedText = res.result[type+'_value'].replace(/\n/g, '<br>');
                                wpGeneratedText = res.result[type + '_value'];
                                wpGeneratedText = wtaiRemoveLastBr(wpGeneratedText);

                                updateHiddentext(id);

                                data_object.find('.wtai-api-data-' + type).prop('disabled', false);
                                var count = res.result[type + '_string_count'] + '/' + WTAI_OBJ.text_limit[type];
                                count = '<span class="wtai-char-count">' + WTAI_OBJ.char.replace('%char%', count) + '</span>';
                                texthtml = texthtml + count + ' | ';
                                if (parseInt(res.result[type + '_string_count']) > parseInt(WTAI_OBJ.text_limit[type])) {
                                    overlimithtml = 'over_limit';
                                }
                                var count = res.result[type + '_value_string_count'] + '/' + WTAI_OBJ.text_limit[type];
                                count = '<span class="wtai-char-count">' + WTAI_OBJ.char.replace('%char%', count) + '</span>';
                                textvaluehtml = textvaluehtml + count + ' | ';
                                if (parseInt(res.result[type + '_value_string_count']) > parseInt(WTAI_OBJ.text_limit[type])) {
                                    overlimitvaluehtml = 'over_limit';
                                }
                                break;
                        }

                        var words = res.result[type + '_words_count'];
                        words = '<span class="word-count">' + WTAI_OBJ.words.replace('%words%', words) + '</span>';
                        texthtml = texthtml + words;

                        if (data_object.find('.wtai-text-count-details').length <= 0) {
                            data_object.find('.wtai-api-data-' + type).after('<span class="wtai-text-count-details ' + overlimithtml + '"><span class="wtai-char-counting">' + texthtml + '</span></span>');

                        } else {
                            data_object.find('.wtai-api-data-' + type).parent().find('.wtai-text-count-detailsg').addClass(overlimithtml);
                            data_object.find('.wtai-api-data-' + type).parent().find('.wtai-char-counting').html(texthtml);
                        }

                        typeCountMessage(type, editorTinyMCEGeneratedText);

                        var words = res.result[type + '_value_words_count'];
                        words = '<span class="word-count">' + WTAI_OBJ.words.replace('%words%', words) + '</span>';
                        textvaluehtml = textvaluehtml + words;

                        if (!data_object.find('.wtai-api-data-' + type + '_value').parent().find('.wtai-text-count-details')) {
                            data_object.find('.wtai-api-data-' + type + '_value').parent().append('<span class="wtai-text-count-details ' + overlimitvaluehtml + '"><span class="wtai-char-counting">' + textvaluehtml + '</span></span>');
                        }

                        wpGeneratedText = wtaiCleanUpHtmlString(wpGeneratedText);

                        var generated_words_array = wtaiGetWordsArray(wpGeneratedText);
                        var generatedTextLength = 0;
                        if (generated_words_array.length > 0) {
                            generatedTextLength = generated_words_array.length;
                        }

                        data_object.find('.wtai-api-data-' + type + '_id').val(res.result[type + '_id']);
                        data_object.find('.wtai-api-data-' + type + '_value').html(wpGeneratedText);

                        var platform_string_length = data_object.find('.wtai-current-value .wtai-text-message').text().trim().length;

                        //field product status
                        data_object.find('.wtai-field-product-status').html(res.result['field_product_status']);

                        //display character and word count                   
                        data_object.find('.wtai-static-count-display .wtai-char-count').html(platform_string_length);
                        data_object.find('.wtai-static-count-display .wtai-char-count').attr('wtai-char-count-credit', res.result[type + '_platform_string_count_for_credit']);
                        //data_object.find('.wtai-static-count-display .word-count').html(res.result[type + '_platform_words_count']);
                        data_object.find('.wtai-static-count-display .word-count').html(generatedTextLength);

                        data_object.removeClass('wtai-disabled-click');
                        data_object.removeClass('wtai-loading-metabox');
                        data_object.removeClass('wtai-bulk-process');
                        data_object.removeClass('wtai-bulk-complete');

                        data_object.find('.wtai-checkboxes').removeClass('disabled');
                        data_object.find('.wtai-checkboxes').prop('disabled', false);

                        if (generatedText.trim() != '') {
                            data_object.find('.wtai-generated-status-label').text(WTAI_OBJ.generatedStatusText);
                        }
                        else {
                            data_object.find('.wtai-generated-status-label').text(WTAI_OBJ.notGeneratedStatusText);
                        }

                        //disable field if no api id yet
                        if ('' == res.result[type + '_id']) {
                            data_object.find('.wtai-generate-disable-overlay-wrap').addClass('wtai-shown');
                        }
                        else {
                            data_object.find('.wtai-generate-disable-overlay-wrap').removeClass('wtai-shown');
                        }

                        var last_activity = res.result[type + '_last_activity'];
                        data_object.find('.wtai-transferred-status-label').hide();
                        data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                        data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-has-data-to-transfer');

                        if (generatedText.trim() != '') {
                            if (last_activity != 'transfer') {
                                if (last_activity != '') {
                                    data_object.find('.wtai-transferred-status-label').show();
                                    data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                    data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');
                                }
                                else {
                                    if (wpGeneratedText.trim() !== generatedText.trim()) {
                                        data_object.find('.wtai-transferred-status-label').show();
                                        data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                        data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');
                                    }
                                }
                            }
                            else {
                                if (wpGeneratedText.trim() == '') {
                                    data_object.find('.wtai-transferred-status-label').show();
                                    data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                    data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');
                                }
                            }
                        }

                        if (id) {
                            addHighlightKeywordsbyFieldOnKeyup(id);
                        }

                        //display extension review status
                        var extension_reviews_html = res.result[type + '_extension_reviews_html'];

                        data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-comment-form').html('');
                        data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-label').html('');
                        data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite').addClass('hidden');

                        var extension_review_count = 0;
                        if (extension_reviews_html.length !== 0) {
                            if (extension_reviews_html.popupinfo_html != '') {
                                data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-comment-form').html(extension_reviews_html.popupinfo_html);
                                data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-label').html(extension_reviews_html.status_label_global);
                                data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite').removeClass('hidden');

                                extension_review_count++;
                            }
                        }

                        data_object.find('.postbox-header').removeClass('wtai-has-status');
                        data_object.find('.postbox-header').removeClass('one');
                        data_object.find('.postbox-header').removeClass('wtai-two');

                        if (extension_review_count == 1) {
                            data_object.find('.postbox-header').addClass('wtai-has-status');
                            data_object.find('.postbox-header').addClass('one');
                        }
                        else if (extension_review_count == 2) {
                            data_object.find('.postbox-header').addClass('wtai-has-status');
                            data_object.find('.postbox-header').addClass('wtai-two');
                        }

                        // Refresh template options.
                        var template_options = templates_option_list[ type ];
                        if( $('.wtai-field-template-selection-' + type ).length > 0 ){
                            $('.wtai-field-template-selection-' + type ).html( template_options );
                        }

                        // Set template id.
                        var template_id = res.result[type + '_template_id'];
                        var field_has_generated_text = res.result[type + '_has_generated_text'] == '1';
                        var default_template_id = default_template_ids[ type ] || '';
                        var preferred_template_ids = [ template_id, default_template_id ];

                        if ( field_has_generated_text && window.wtaiIsNoTemplateId( template_id ) ) {
                            preferred_template_ids = [ '0' ];
                        }

                        if( $('.wtai-field-template-selection-' + type ).length > 0 ){
                            window.wtaiApplyTemplateSelectionValue(
                                $('.wtai-field-template-selection-' + type ),
                                preferred_template_ids
                            );
                        }
                    });

                    // Product images display html
                    var main_image_product_html = res.result['main_image_product_html'];
                    $('.wtai-product-attr-image-wrap').html(main_image_product_html);

                    // Product research attribute html
                    var product_research_attribute_html = res.result['product_research_attribute_html'];
                    $('.wtai-product-attr-product-research-wrap').html(product_research_attribute_html);

                    var alt_images_html = res.result['alt_images_html'];
                    var product_has_image = res.result['product_has_image'];
                    $('.wtai-product-alt-images-main-wrap').html(alt_images_html);

                    // Enable or disable image alt field.
                    $('.wtai-image-alt-metabox .wtai-wp-editor-setup-alt').prop('disabled', false);
                    $('.wtai-image-alt-metabox').removeClass('wtai-bulk-complete');
                    $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('disabled', false);
                    $('.wtai-alt-writetext-metabox').removeClass('wtai-disabled-click');

                    // update count for alt texts
                    $('.wtai-image-alt-metabox').each(function () {
                        var image_id = $(this).attr('data-id');
                        var image_elem_id = $(this).find('.wtai-wp-editor-setup-alt').attr('id');
                        var alt_text = $(this).find('.wtai-wp-editor-setup-alt').val();
                        var current_alt_text = $(this).find('.wtai-current-value-wrapper .wtai-current-text .wtai-current-value p').text();

                        updateHiddentextTexarea(image_elem_id);
                        typeCountMessageAltImage(image_id, alt_text);

                        syncAltHighlightText( $(this).find('.wtai-wp-editor-setup-alt') );

                        // Update current image count
                        var words_count_alt = wtaiGetWordsArray(current_alt_text);

                        var textLengthAlt = 0;
                        var wordsLengthAlt = 0;
                        if (words_count_alt.length > 0) {
                            textLengthAlt = current_alt_text.length;
                            wordsLengthAlt = words_count_alt.length;
                        }

                        $(this).find('.wtai-current-value-wrapper .wtai-static-count-display .wtai-char-count').text(textLengthAlt);
                        $(this).find('.wtai-current-value-wrapper .wtai-static-count-display .word-count').text(wordsLengthAlt);

                        if (alt_text == '') {
                            $(this).find('.wtai-generated-status-label').html(WTAI_OBJ.notGeneratedStatusText);
                            $(this).find('.wtai-alt-transferred-status-label').addClass('wtai-hide-not-transferred-label');
                            $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                        }
                    });

                    $('.postbox.wtai-alt-writetext-metabox').removeClass('wtai-has-image');
                    $('.postbox.wtai-alt-writetext-metabox').removeClass('has-no-image');
                    if (product_has_image == '1') {
                        $('.postbox.wtai-alt-writetext-metabox').addClass('wtai-has-image');
                        $('.wtai-tooltip .wtai-tooltiptext.wtai-alt-image-text-tooltip').removeClass('bottompos');
                    }
                    else {
                        $('.postbox.wtai-alt-writetext-metabox').addClass('has-no-image');
                        $('.wtai-tooltip .wtai-tooltiptext.wtai-alt-image-text-tooltip').addClass('bottompos');
                    }

                    // Keyword featured image url.
                    $('.wtai-keyword-optimization-image img').attr('src', res.result['featured_image_url']);
                    $('.wtai-keyword-optimization-image img').attr('data-id', res.result['featured_image_id']);

                    // Template image ids.
                    var template_image_ids = res.result['template_image_urls'];

                    if( template_image_ids !== undefined && template_image_ids != '' ){
                        $('.wtai-record-featured-image-id').val( template_image_ids.featured_image );
                        $('.wtai-record-gallery-image-ids').val( template_image_ids.gallery_images.join(',') );
                    } else {
                        $('.wtai-record-featured-image-id').val('');
                        $('.wtai-record-gallery-image-ids').val('');
                    }

                    rewrite_toggle_credit_behavior(); //set credit count for rewrite

                    handle_single_transfer_button_state();
                    bulk_transfer_button_behavior(); //state for transfer bulk button single

                    initializeToolTipForSingleTransferButtons();
                    updateToolTipForTransferSingleButton(1); //update tooltip for single product button

                    // Handle select all checked state for product attributes.
                    handleSingleProductAttributeSelectAllCheckedState();

                    if ($('.wtai-loading-metabox').length > 0) {
                    } else {
	                        $('.wtai-slide-right-text-wrapper').find('.wtai-close').removeClass('wtai-pending');
	                        $('.wtai-slide-right-text-wrapper').find('.wtai-history').removeClass('wtai-pending');
	                        $('.wtai-slide-right-text-wrapper').find('.wtai-init-fields').each(function () {
	                            $(this).removeClass('disabled');
	                            $(this).prop('disabled', false);
	                        });

	                        enforce_disabled_seo_metaboxes();

	                        var prod_ids = $('.wp-list-table').attr('data-ids');
                        if (prod_ids) {
                            if (wtaiIsNumeric(prod_ids)) {
                                var reindex_prod = [];
                                reindex_prod.push(prod_ids);
                                prod_ids = reindex_prod;
                            } else {
                                var prod_ids = prod_ids.split(',');
                            }

                            if (prod_ids.length > 1) {
                                var index = 0;
                                $.each(prod_ids, function (prod_index, prod_value) {
                                    if (parseInt(post_id) == parseInt(prod_value)) {
                                        index = prod_index;
                                        return false;
                                    }
                                });

                                if (index > 0) {
                                    $('.wtai-product-pager-wrapper .wtai-button-prev').removeClass('disabled');
                                }
                                else {
                                    if ($('.prev-page.button').length > 0) {
                                        fetchPrevPageIds();
                                    }
                                }

                                if (parseInt(parseInt(prod_ids.length) - 1) > index) {
                                    $('.wtai-product-pager-wrapper .wtai-button-next').removeClass('disabled');
                                    $('.wtai-product-pager-wrapper .button').parent().removeClass('wtai-page-processing');
                                }
                                else {
                                    //load next items
                                    if ($('.next-page.button').length > 0) {
                                        fetchNextPageIds();
                                    }
                                }
                            }

                            $('.wtai-product-pager-wrapper .button').parent().removeClass('wtai-page-processing');
                            $('.wtai-keywords-highlight').removeClass('disabled');
                        }
                    }

                    // Additional prompt.
                    $('#wtai-additional-prompt-field').val(res.result['additional_prompt']).prop('disabled', false).trigger('change');

                    maybeDisableBulkButtons();

                    initializeDisabledGenerateFieldTooltip();

                    handle_generate_and_select_all_state(is_premium);
                    handle_generate_button_state();

                    handle_single_product_edit_state(is_premium);

                    // Viewer role disable select box if it is active.
                    if( $('.wtai-filter-main-wrap-role-viewer .wtai-single-voice-style-wrap.wtai-single-voice-style-active-wrap select').length > 0 ){
                        $('.wtai-filter-main-wrap-role-viewer .wtai-single-voice-style-wrap.wtai-single-voice-style-active-wrap select').prop('disabled', true);
                    } else {
                        $('.wtai-filter-main-wrap-role-viewer .wtai-single-voice-style-wrap.wtai-single-voice-style-active-wrap select').prop('disabled', false);
                    }

                    // Check if we should display the free premium popup
                    if (res.result.free_premium_popup_html != '') {
                        if ($('.wtai-freemium-popup-wrap').length) {
                            $('.wtai-freemium-popup-wrap').remove();
                        }

                        $('body').append(res.result.free_premium_popup_html);
                        $('.wtai-freemium-popup-wrap').fadeIn();
                    }

                    getKeywordOverallDensity();

                    if (WTAI_OBJ.current_user_can_generate == '0') {
                        $('.wtai-page-generate-all').addClass('disabled');
                    }               

                    // Fresh Nonce verification
                    $('#wtai-wp-nonce').attr('data-nonce', res.result['product_edit_nonce']);
                    markSingleEditOpenStateSuccess('singleProductDataText');
                }

                $('.insert-media.add_media').prop('disabled', false);

                if( singleDataLoadedCounter >= 2 ){
                    $('.wtai-global-loader').removeClass('wtai-is-active');
                    $('.wtai-ai-logo').removeClass('wtai-hide');

                    singleDataLoadedCounter = 0;
                }

                $('.wtai-wp-filter').removeClass('wtai-filter-loading');
            },
            error: handleAjaxError,
            complete: function(jqXHR, textStatus) {
                if (textStatus !== 'abort') {
                    settleSingleEditOpenState('singleProductDataText');
                }

                // Clear references
                this.xhr = null;
            }
        }, 2, 750);
    }

    $(document).on('click.wtai', '.wtai-product-attr-cb', function () {
        if ($('.wtai-product-attr-cb:checked').length > 0) {
            $('#TB_ajaxContent').find('button.button-primary').prop('disabled', false);
            $('#bulk-update-product-attr').prop('disabled', false);
        } else {
            $('#TB_ajaxContent').find('button.button-primary').prop('disabled', true);
            $('#bulk-update-product-attr').prop('disabled', true);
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

        // Abort all background requests
        $.each(ajaxBulkRequests, function (index, request) {
            request.abort();
        });

        $(this).addClass('disabled');

        var wtai_nonce = get_product_bulk_nonce();

        var cancelling_failed_request = '0';
        if( $(this).hasClass('wtai-bulk-generate-cancel-failed') ){
            cancelling_failed_request = '1';

            //parentLoader.find('.wtai-loading-header-text').text(WTAI_OBJ.bulkCancellingFailedText);
        } else {
            parentLoader.find('.wtai-loading-details-container').addClass('wtai-bulk-cancelling');
        
            parentLoader.find('.wtai-estimated-time').remove();
            parentLoader.find('.wtai-loading-header-text .wtai-generate-headline-progress-txt').html(WTAI_OBJ.bulkPreparingForCancellationText);
        }

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_generate_bulk_cancel',
                record_type: 'product',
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
                    $('.wtai-loading-estimate-time-container-user-' + WTAI_OBJ.current_user_id).remove();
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

    $(document).on('click.wtai', '.wtai-action-bulk-transfer-cancel', function (e) {
        e.preventDefault();

        if ($(this).hasClass('disabled')) {
            return;
        }

        if ($(this).hasClass('wtai-disabled')) {
            return;
        }

        var parentLoader = $(this).closest('.wtai-loading-estimate-time-container');

        parentLoader.find('.wtai-loading-header-text .wtai-generate-headline-progress-txt').html(WTAI_OBJ.bulkPreparingForCancellationText);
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

        var wtai_nonce = get_product_bulk_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_transfer_bulk_cancel',
                record_type: 'product',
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
            if ($('.wtai-loading-estimate-time-container-user-' + WTAI_OBJ.current_user_id + '.wtai-loading-estimate-time-container-transfer.wtai-done').length) {
                hasDoneTransfer = true;
            }

            restartPollBackgroundTimer();
            maybe_remove_done_bulk_container();

            if( ( $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').length > 0 ) ){
                $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').remove();
            }

            if ($('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').length <= 0) {
                //lets load a temp container
                var postIDs = [post_id];
                loader_transfer_temp_container(totalToTransfer, postIDs, WTAI_OBJ.userEmail);
            }

            //set it back to false since a new transfer is initiated
            bulkTransferCancelled = false;
            var date = new Date();
            var offset = date.getTimezoneOffset();

            process_bulk_transfer_v2(attr, [post_id], 'new');
        }
        e.preventDefault();
    });

    $(document).on('click.wtai', '#wtai-attention-ok-btn', function () {
        tb_remove();
    });

    $(document).on('click.wtai', function (event) {
        if ($('#TB_ajaxContent').length) {
            return;
        }
        var form = $('#wpbody');
        var clickedElement = event.target;
        $('.wtai-exit-edit-leave').removeAttr('data-type');
        $('.wtai-exit-edit-leave').removeAttr('data-href');

        // Check if the clicked element is not within the form
        if (!form.is(clickedElement) && !form.has(clickedElement).length) {
            var number_of_changes_unsave = checkChanges('nav');
            var link = $(clickedElement).closest('li').find('a').attr('href');
            $('.wtai-exit-edit-leave').attr('data-href', link);

            if (number_of_changes_unsave > 0 && link != undefined) {
                // Check if the clicked element is not within .mce-container or .mce-floatpanel
                if (!$(event.target).closest('.mce-container, .mce-floatpanel').length) {
                    $('.wtai-slide-right-text-wrapper').find('.header-slider').find('.wtai-close.dashicons').click();
                }
                return false;
            }
        }
    });

    $(window).on('beforeunload', function () {
        var number_of_changes_unsave = checkChanges('nav');

        if ($('#wpwrap').hasClass('wtai-loader')) {
            //if ( $('.wtai-metabox.wtai-metabox-update').length > 0 ) { 
            if ($('.wtai-global-loader').hasClass('wtai-is-active') || number_of_changes_unsave > 0) {
                var message = WTAI_OBJ.confirm_leave;
                return message;
            }
        }
    });

    $(document).on('click.wtai', '.wtai-bulkactions-wrap #doaction', function(e){
        var selectedBulkAction = $('#bulk-action-selector-top').val();

        if( selectedBulkAction == '' || parseInt(selectedBulkAction) <= 0 ){
            e.preventDefault();

            if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                $('.wtai-table-list-wrapper').find('#message').remove();
            }

            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.bulkSelectionRequiredText + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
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

        var selectedBulkAction = $('#bulk-action-selector-top').val();

        if( selectedBulkAction == '' ){
            if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                $('.wtai-table-list-wrapper').find('#message').remove();
            }

            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.bulkSelectionRequiredText + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
            return;
        }

        var post_ids = getSelectedProductIdsFromStorage();

        // Check if there are filters and if the filtered result is less than the selected products.
        if( ( $('#wtai-product-cat').val() != '' && $('#wtai-product-cat').val() != '0' ) 
            || $('#wtai-stock-status').val() != '' || $('.wtai-filter-select.wtai-filter-option-label').hasClass('wtai-notdefault') == true 
            || $('#wtai-product-type').val() != '' || $('#wtai-bulk-filtered-product-ids').val() != '' || $('#wtai-post-search-input').val() != '' ){
            var filtered_product_count = $('.wtai-table-list-wrapper .wtai-comparison-pager .displaying-num').html();

            // Get numeric value from filtered_product_count. Example value is "4 items" or "1,407 items" or "1.001 items". 
            var filtered_product_count_numeric = parseInt( filtered_product_count.replace(/[^\d]/g, ''), 10 );
            
            //console.log('filtered_product_count_numeric', filtered_product_count_numeric, 'post_ids.length', post_ids.length);

            if( parseInt(filtered_product_count_numeric) < post_ids.length && proceedMismatchFilterAndProductSelections == false ){
                hideBulkLoader();

                // Show the bulk selection filter modal.
                $('.wtai-bulk-selection-filter-modal').show();
                return;
            }
        }

        proceedMismatchFilterAndProductSelections = false;

        $('.wtai-bulk-selection-filter-modal').hide();

        if (post_ids.length == 1) { 
            tb_show('<h2>' + WTAI_OBJ.attentionTextString + '</h2>', '#TB_inline?width=468&inlineId=wtai-bulk-one-item-only-modal');
            $('#TB_window').addClass('modal_attention');
        } else if (post_ids.length > WTAI_OBJ.maxBulkProductsPerQueue) { 
            tb_show('<h2>' + WTAI_OBJ.attentionTextString + '</h2>', '#TB_inline?width=468&inlineId=wtai-bulk-max-limit-modal');
            $('#TB_window').addClass('modal_attention');
        } else if (post_ids.length > 0) {           
            if ($('.wtai-product-attr-cb:checked').length > 0) {
                $('#bulk-update-product-attr').prop('disabled', false);
                $('#TB_ajaxContent').find('button.button-primary').prop('disabled', false);
            }

            if ($(element).data('modal') == 'wtai-bulk-transfer-modal') {
                tb_show('<h2>' + WTAI_OBJ.bulk_transfer + '</h2><p>' + WTAI_OBJ.attribute_guide + '</p>', '#TB_inline?&width=525&inlineId=wtai-bulk-transfer-modal');
                $('#TB_window').addClass('wtai-tb-window-modal-transfer');
                $('#TB_window').find('#TB_ajaxWindowTitle').css({ 'width': '492px' });
                $('#TB_window').find('.button-primary').attr('id', 'wtai-transfer-bulk-btn');
                load_disabled_seo_fields_tooltip();
            } else if ($(element).data('modal') == 'wtai-bulk-keyword-analysis-modal') {
                load_disabled_seo_fields_tooltip();

                // Remove image processing done state.
                $('.wtai-generate-bulk-btn').prop('disabled', false);
                $('.wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');
                $('.wtai-generate-bulk-btn').removeClass('disabled');

                $('.wtai-generate-bulk-ko-only-btn').prop('disabled', false);
                $('.wtai-generate-bulk-ko-only-btn').removeClass('wtai-pre-process-image-done');
                $('.wtai-generate-bulk-ko-only-btn').removeClass('disabled');
                
                if ($('#wtai-generate-bulk-btn .wtai-credvalue').length) {
                    var bulkGenerateCredit = getBulkGenerateCreditCount();

                    var credLabel = WTAI_OBJ.creditLabelPlural;
                    if (parseInt(bulkGenerateCredit) == 1) {
                        credLabel = WTAI_OBJ.creditLabelSingular;
                    }

                    $('#wtai-generate-bulk-btn .wtai-credvalue').text(bulkGenerateCredit);
                    $('#wtai-generate-bulk-btn .wtai-cred-label').text(credLabel);
                }

                setTimeout(function () {
                    load_bulk_generate_filter_tooltip();
                }, 100);

                //set disabled combination
                setTimeout(function () {
                    set_disallowed_combinations_bulk();
                    maybe_display_featured_image_tooltip(false);
                }, 500);

                var bulk_message = WTAI_OBJ.keyword_analysis_guide;

                reset_image_bulk_alt_local_data();

                var bulkHeaderHTML = '<h2 class="wtai-bulk-generate-h2" ><span class="wtai-title-text-header" >' + $(element).data('title') + '</span>';
                bulkHeaderHTML += '<div class="wtai-bulk-restore-global-settings-wrap" >';

                if (WTAI_OBJ.userCanAccessSettings == '1') {
                    bulkHeaderHTML += '<a href="#" class="wtai-bulk-save-to-global-settings-cta" data-type="keyword-analysis" >' + WTAI_OBJ.bulkSaveToGlobalSettingsLabel + '</a><span class="wtai-separator-gray" ></span>';
                }

                bulkHeaderHTML += '<a href="#" class="wtai-bulk-restore-global-settings-cta" data-type="keyword-analysis" >' + WTAI_OBJ.bulkRestoreGlobalSettingsLabel + '</a>';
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

                if ($('#wtai-generate-bulk-btn .wtai-credvalue').length) {
                    var bulkGenerateCredit = getBulkGenerateCreditCount();

                    var credLabel = WTAI_OBJ.creditLabelPlural;
                    if (parseInt(bulkGenerateCredit) == 1) {
                        credLabel = WTAI_OBJ.creditLabelSingular;
                    }

                    $('#wtai-generate-bulk-btn .wtai-credvalue').text(bulkGenerateCredit);
                    $('#wtai-generate-bulk-btn .wtai-cred-label').text(credLabel);
                }

                setTimeout(function () {
                    load_bulk_generate_filter_tooltip();
                }, 100);

                //set disabled combination
                setTimeout(function () {
                    set_disallowed_combinations_bulk();
                    maybe_display_featured_image_tooltip(false);
                }, 500);

                var bulk_message = WTAI_OBJ.attribute_guide_generate;

                if ($(element).data('modal') == 'wtai-bulk-full-automation-modal'){
                    bulk_message = WTAI_OBJ.full_automation_desc;
                }

                reset_image_bulk_alt_local_data();

                var bulkHeaderHTML = '<h2 class="wtai-bulk-generate-h2" ><span class="wtai-title-text-header" >' + $(element).data('title') + '</span>';
                bulkHeaderHTML += '<div class="wtai-bulk-restore-global-settings-wrap" >';

                if (WTAI_OBJ.userCanAccessSettings == '1') {
                    bulkHeaderHTML += '<a href="#" class="wtai-bulk-save-to-global-settings-cta" data-type="bulk-generate" >' + WTAI_OBJ.bulkSaveToGlobalSettingsLabel + '</a><span class="wtai-separator-gray" ></span>';
                }
                
                bulkHeaderHTML += '<a href="#" class="wtai-bulk-restore-global-settings-cta" data-type="bulk-generate" >' + WTAI_OBJ.bulkRestoreGlobalSettingsLabel + '</a>';
                bulkHeaderHTML += '</div>';
                bulkHeaderHTML += '</h2>';
                bulkHeaderHTML += '<p class="wtai-bulk-message-notice wtai-notice" >' + bulk_message + '</p>';

                tb_show(bulkHeaderHTML, '#TB_inline?&width=1090&inlineId=' + $(element).data('modal'));

                $('#TB_window').addClass('wtai-tb-window-modal-generate');
                load_disabled_seo_fields_tooltip();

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
            tb_show('<h2>' + WTAI_OBJ.attentionTextString + '</h2>', '#TB_inline?width=468&inlineId=wtai-attention-modal');
            $('#TB_window').addClass('modal_attention');
            //$('#TB_overlay').addClass('remove-overlay');
        }

        // Remove focus from close button
        setTimeout(function() {
            $('#TB_closeWindowButton').blur();
        }, 50);
    };    

    function process_bulk_transfer_v2( attr, record_ids = [], action_type = 'new' ) {
        if (record_ids.length <= 0) {
            return;
        }        

        maybe_disable_bulk_actions('1');

        var wtai_nonce = get_product_bulk_nonce();

        var batchSize = 10;

        var currentIndex = 0;

        var total = record_ids.length;

        if( ( $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').length > 0 ) ){
            $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').remove();
        }

        if ($('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').length <= 0) {
            //lets load a temp container
            loader_transfer_temp_container(total, record_ids, WTAI_OBJ.userEmail);
        }

        var parentContainer = $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]');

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
                url: WTAI_OBJ.ajax_url,
                data: {
                    action: 'wtai_transfer_grid_text_v2',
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

                            var parentContainer2 = $('.wtai-loading-estimate-time-container-transfer[data-user-email="' + WTAI_OBJ.userEmail + '"]');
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
                        var message = '<p>' + WTAI_OBJ.access_denied + '</p>';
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

                var post_ids = getSelectedProductIdsFromStorage();

                // Check if the number of products to generate is greater than the maximum limit.
                if (post_ids.length > WTAI_OBJ.maxBulkProductsPerQueue) {
                    if ( $('.wtai-table-list-wrapper').find('#message').length > 0 ) {
                        $('.wtai-table-list-wrapper').find('#message').remove();
                    }

                    $('<div id="message" class="wtai-bulk-transfer-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.maxBulkProductsMessage3 + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
                    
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

                    $('<div id="message" class="wtai-bulk-transfer-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.bulkOneItemOnlyError + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
                    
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
                if ($('.wtai-loading-estimate-time-container-user-' + WTAI_OBJ.current_user_id + '.wtai-loading-estimate-time-container-transfer.wtai-done').length) {
                    hasDoneTransfer = true;
                }

                maybe_remove_done_bulk_container();

                bulkTransferInitiatedAJAX = true;

                //process_bulk_transfer(offset, attr, post_ids.length);
                process_bulk_transfer_v2( attr, post_ids, 'new' );
            }
        }
    };

    window.wtaiBulkGenerate = function (element, event) {
        event.preventDefault();

        var event_btn = $(this);

        var parentModal = $(element).closest('.wtai-tb-window-modal-generate');

        var bulk_generate_type = parentModal.find('.wtai-generate-bulk-type-identifier').val();

        bulkTransferInitiatedAJAX = null;

        var post_ids = getSelectedProductIdsFromStorage();
        var selectedProductsImageData = getSelectedProductsImageDataFromStorage();

        // Check if the number of products to generate is greater than the maximum limit.
        if (post_ids.length > WTAI_OBJ.maxBulkProductsPerQueue) {
            parentModal.find('.wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');

            if ( $('.wtai-table-list-wrapper').find('#message').length > 0 ) {
                $('.wtai-table-list-wrapper').find('#message').remove();

                $(window).trigger('resize');
            }

            if( bulk_generate_type == 'bulk_full_automation' ){
                $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.maxBulkProductsMessage4 + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            }
            else{
                $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.maxBulkProductsMessage + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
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
            
            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.bulkOneItemOnlyError + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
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
            
            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.selectProductFirstText + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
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

        var creditCountNeeded = parentModal.find('.wtai-generate-bulk-btn .wtai-credvalue').text();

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

        var wtai_nonce = get_product_bulk_nonce();

        $('.wtai-bulk-request-id').val('');

        var no_error = false;
        var date = new Date();
        var offset = date.getTimezoneOffset();
        var data = {
            browsertime: offset,
            action: 'wtai_generate_text',
            product_id: post_ids.join(','),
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

        var hasAltTextSelected = false;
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
                    if ($(this).val() == 'alt_text') {
                        hasAltTextSelected = true;
                    }
                    else {
                        textfields.push($(this).val());
                    }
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
        var includeProductTags = 0;
        var altTextFieldOnly = false;
        if ($('#TB_window').find('.wtai-product-attr-container').length > 0) {
            var attr = [];
            $('#TB_window').find('.wtai-product-attr-container').find('.wtai-product-attr-item').each(function () {
                if ($(this).find('.wtai-product-attr-cb').prop('checked')) {
                    if ($(this).find('.wtai-product-attr-cb').val() == 'wtai-featured-product-image') {
                        includeFeaturedImage = 1;
                    }
                    else if ($(this).find('.wtai-product-attr-cb').val() == 'wtai-product-tags') {
                        includeProductTags = 1;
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

            if ( 0 == textfields.length && final_attr[0] == 'alt_text' ) {
                altTextFieldOnly = true;
            }
        }

        data['includeFeaturedImage'] = includeFeaturedImage;
        data['includeProductTags'] = includeProductTags;
        data['hasAltTextSelected'] = hasAltTextSelected ? '1' : '0';
        data['altTextFieldOnly'] = altTextFieldOnly ? '1' : '0';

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

        if ($('#TB_window').find('#wtai-product-description-length-min').length > 0) {
            data['product_description_length_min'] = $('#TB_window').find('#wtai-product-description-length-min').val();
        }

        if ($('#TB_window').find('#wtai-product-description-length-max').length > 0) {
            data['product_description_length_max'] = $('#TB_window').find('#wtai-product-description-length-max').val();
        }

        if ($('#TB_window').find('#wtai-product-excerpt-length-min').length > 0) {
            data['product_excerpt_length_min'] = $('#TB_window').find('#wtai-product-excerpt-length-min').val();
        }

        if ($('#TB_window').find('#wtai-product-excerpt-length-max').length > 0) {
            data['product_excerpt_length_max'] = $('#TB_window').find('#wtai-product-excerpt-length-max').val();
        }

        var process_featured_image = false;
        if( includeFeaturedImage == 1 || $('.wtai-tb-window-modal-generate #wtai-bulk-keyword-auto-optimize-cb').is(':checked') ){
            process_featured_image = true;
        }

        var templateFieldWithImage = WTAI_OBJ.templateFieldWithImage;

        // Check if any of the fieldsToProcessSelected are in the templateFieldWithImage array
        var hasTemplateFieldWithImage = textfields.some(function(fieldText) {
            return templateFieldWithImage.includes(fieldText);
        });

        var altimages = [];
        var altImageProductIds = [];
        if ( hasAltTextSelected || hasTemplateFieldWithImage || process_featured_image ) {            
            if (Object.keys(selectedProductsImageData).length > 0) {
                Object.keys(selectedProductsImageData).forEach(function(productId) {
                    var imageData = selectedProductsImageData[productId];
                    var altImageIds = imageData.altImageIds;
                    var featuredImageId = imageData.mainImageId;

                    var altImageIdsArray = [];
                    if (altImageIds && altImageIds !== '') {
                        altImageIdsArray = altImageIds.split(',');
                        $.each(altImageIdsArray, function (index, alt_image_id) {
                            if( ( ! hasAltTextSelected || altTextFieldOnly ) && ! process_featured_image && ! hasTemplateFieldWithImage && alt_image_id == featuredImageId ){
                                // Skip the featured image.
                            } else {
                                altimages.push(alt_image_id);
                                altImageProductIds.push( productId + '-' + alt_image_id );
                            }
                        });
                    }
                });
            }
        }

        // Display no alt text error message.
        if (hasAltTextSelected && textfields.length <= 0 && altimages.length <= 0) {
            $('#TB_closeWindowButton').click();

            if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                $('.wtai-table-list-wrapper').find('#message').remove();
            }
            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.noAltTextImageToGenerate + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));

            $(window).trigger('resize');
            
            return;
        }

        var generationType = 'generate';

        var rewriteText = '0';
        if ('rewrite' == generationType) {
            rewriteText = '1';
        }

        data['rewriteText'] = rewriteText;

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

        if( altTextFieldOnly && auto_transfer == 1 ){
            no_error = true;
        }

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

                    if( ! window.wtaiIsNoTemplateId( template_id ) ){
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

        if( textfields.length > 0 && hasSelectedTemplateField && ! altTextFieldOnly && selectedTemplateIds.length <= 0 && parentModal.find('.wtai-bulk-no-template-warning-wrap').attr('data-proceed') != '1' && ! no_error ){
            parentModal.find('.wtai-bulk-no-template-warning-wrap').show();
            return;
        }

        if (!no_error) {
            // Reset the featured image to only only include the featured image if the are no template fields and the alt text field is not selected.
            if( ( includeFeaturedImage == 1 && ! hasTemplateFieldWithImage && ! hasAltTextSelected ) || ( automatically_optimize_keywords == 1 && ! hasAltTextSelected && ! hasTemplateFieldWithImage ) ){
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

            // Remove reset of bulk voice selection.
            //$(document).trigger('wtaiResetBulkVoiceStyle');

            $('#TB_closeWindowButton').click();

            restartPollBackgroundTimer();
            maybe_remove_done_bulk_container();    
            
            if( ( $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').length > 0 ) ){
                $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').remove();
            }

            var bulkInternalID = buildUniqueBulkInternalID();

            //lets load temp notif data
            if ( $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').length <= 0 ) {               
                //lets load a temp container
                loader_generate_temp_container(post_ids.length, post_ids, 'bulk_generate', automatically_optimize_keywords, bulkInternalID, auto_transfer);

                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-user-email', WTAI_OBJ.userEmail);
            }

            bulkGenerateOngoing = true;
            bulkGenerateOngoingIDs = post_ids;

            // Reset enabled list.
            $('.wtai-list-table tr').removeClass('wtai-bulk-processed');            

            updateBulkProgressBarNoticeLabel();         

            $('.wtai-cwe-action-button-transfer').addClass('disabled_on_edit_button');
            
            //console.log('bulk data: ', data);

            bulkGenerateInitiatedAJAX = $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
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

                                $('<div id="message" class="error notice is-dismissible wtai-notice"><p>' + WTAI_OBJ.expire_token + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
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
                                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-user-email', WTAI_OBJ.userEmail);
                            }

                            var progressbar_wrapper = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container-internal-' + bulkInternalID);

                            progressbar_wrapper.find('.wtai-bulk-generate-warning-text').hide();

                            if (typeof data.results.requestId !== 'undefined') {
                                var requestID = data.results.requestId;
                                var current_user_id = WTAI_OBJ.current_user_id;
            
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
                        var message = '<p>' + WTAI_OBJ.access_denied + '</p>';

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
        var post_ids = getSelectedProductIdsFromStorage();
        var selectedProductsImageData = getSelectedProductsImageDataFromStorage();
        
        // Check if the number of products to generate is greater than the maximum limit.
        if (post_ids.length > WTAI_OBJ.maxBulkProductsPerQueue) {
            $('#wtai-generate-bulk-btn').removeClass('wtai-pre-process-image-done');

            if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                $('.wtai-table-list-wrapper').find('#message').remove();

                $(window).trigger('resize');
            }
            
            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.maxBulkProductsMessage2 + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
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
            
            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.bulkOneItemOnlyError + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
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
            
            $('<div id="message" class="wtai-bulk-generate-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.selectProductFirstText + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
            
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

        var wtai_nonce = get_product_bulk_nonce();

        $('.wtai-bulk-request-id').val('');

        var no_error = false;
        var date = new Date();
        var offset = date.getTimezoneOffset();
        var data = {
            browsertime: offset,
            action: 'wtai_generate_text',
            product_id: post_ids.join(','),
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
            maybe_remove_done_bulk_container();

            if( ( $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').length > 0 ) ){
                $('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').remove();
            }

            var bulkInternalID = buildUniqueBulkInternalID();

            //lets load temp notif data
            if ($('.wtai-loading-estimate-time-container[data-user-email="' + WTAI_OBJ.userEmail + '"]').length <= 0) {
                //lets load a temp container
                loader_generate_temp_container(post_ids.length, post_ids, 'bulk_ko_only', 1, bulkInternalID, 0);

                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-user-email', WTAI_OBJ.userEmail);
            }

            bulkGenerateOngoing = true;
            bulkGenerateOngoingIDs = post_ids;
            
            updateBulkProgressBarNoticeLabel();

            $('.wtai-cwe-action-button-transfer').addClass('disabled_on_edit_button');

            bulkGenerateInitiatedAJAX = $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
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
                                $('<div id="message" class="error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.expire_token + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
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
                                $('.wtai-loading-estimate-time-container-internal-' + bulkInternalID).attr('data-user-email', WTAI_OBJ.userEmail);
                            }

                            var progressbar_wrapper = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container-internal-' + bulkInternalID);
                            progressbar_wrapper.find('.wtai-bulk-generate-warning-text').hide();

                            if (typeof data.results.requestId !== 'undefined') {   
                                var requestID = data.results.requestId;
                                var current_user_id = WTAI_OBJ.current_user_id;
            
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
                        var message = '<p>' + WTAI_OBJ.access_denied + '</p>';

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

    function shouldLoadBulkGenerateJobs() {
        var load = false;
        if (WTAI_OBJ.loadBackgroundJobs == '1') {
            load = true;
        }

        return load;
    }

    // Load bulk loaded if there are any processing bulk / trans rows.
    if (shouldLoadBulkGenerateJobs()) {
        loaderBulkLoaded();
    }

    function loaderBulkLoaded() {
        if (WTAI_OBJ.loadBackgroundJobs == '1') {
            //console.log('load bulk');
            refresh_loader_html( false ); // Temp disable.
        }

        if ($('.wtai-bulkactions-wrap').length) {
            var disable_bulk_action = $('.wtai-bulkactions-wrap').attr('data-disable-bulk-action');
            if (disable_bulk_action == '1') {
                maybe_disable_bulk_actions('1');
            }
        }
    }

    $(document).on('click.wtai', '#wtai-product-edit-cancel .wtai-exit-edit-leave', function (e) {
        $('#wpbody-content').removeClass('wtai-overlay-div-2');
        $(this).closest('.wtai-loader-generate').removeAttr('style');
        if ($('.wtai-metabox.wtai-metabox-update').length > 0) {
            $('.wtai-metabox.wtai-metabox-update').each(function () {
                $(this).removeClass('wtai-metabox-update');
            });
        }
        var href = $(this).attr('data-href');
        var type = $(this).attr('data-type');

        if (href) {
            $(window).off('beforeunload');
        }
        switch (type) {
            case 'close':
                if (!href) {
                    producteditformClose();
                } else {
                    window.location.href = href;
                }
                break;
            case 'prev':
            case 'next':
                if (!href) {
                    var button = $('.wtai-slide-right-text-wrapper').find('wtai-product-pager-wrapper').find('.button-' + type);
                    prev_next_to_button(button);
                } else {
                    window.location.href = href;
                }
                break;
        }

        e.preventDefault();
    });

    $(document).on('click.wtai', '#wtai-product-edit-cancel .exit-edit-cancel', function (e) {
        $('#wpbody-content').removeClass('wtai-overlay-div-2');
        $(this).closest('.wtai-loader-generate').addClass('command-trigger');
        if ($(this).closest('.wtai-loader-generate').is(':visible')) {
            $(this).closest('.wtai-loader-generate').removeAttr('style');
        }
        setTimeout(() => {
            $(this).closest('.wtai-loader-generate').removeClass('command-trigger');
        }, 300);
        e.preventDefault();
    });

    /*Generate/Cancel popup*/
    $(document).on('click.wtai', '.wtai-product-generate-proceed', function (e) {

        $('#wpbody-content').removeClass('wtai-overlay-div-2');
        $(this).closest('.wtai-loader-generate').removeAttr('style');

        var type = $(this).attr('data-type');
        var submittype = $(this).attr('data-submittype');

        switch (submittype) {
            case 'single':
                $('#wtai-product-details-' + type).removeClass('wtai-metabox-update');
                break;
            case 'bulk':
                $('#postbox-container-2').find('.wtai-metabox').each(
                    function () {
                        if ($(this).find('.postbox-header').find('.wtai-checkboxes').is(':checked') && $(this).hasClass('wtai-metabox-update')) {
                            $(this).removeClass('wtai-metabox-update');
                        }
                    }
                );
                $('.wtai-slide-right-text-wrapper').find('.wtai-page-generate-all').click();
                break;
        }

        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-product-generate-cancel', function (e) {
        $('#wpbody-content').removeClass('wtai-overlay-div-2');
        $(this).closest('.wtai-loader-generate').addClass('command-trigger');
        $(this).closest('.postbox').removeClass('wtai-proceed');
        $('.wtai-page-generate-all').removeClass('wtai-proceed');

        $('.wtai-page-generate-all').attr('data-rewrite', '0');
        if ($(this).closest('.wtai-loader-generate').is(':visible')) {
            $(this).closest('.wtai-loader-generate').removeAttr('style');
        }

        addHighlightKeywords();

        setTimeout(() => {
            $(this).closest('.wtai-loader-generate').removeClass('command-trigger');
        }, 300);
        e.preventDefault();
    });

    /*Close History popup*/
    if ($('.wtai-btn-close-history').length) {
        $(document).on('click.wtai', '.wtai-btn-close-history', function () {
            $('.wtai-slide-right-text-wrapper .wtai-history').trigger('click');
            $(this).hide();
        });
    }

    /*Writetext Status*/
    function getURLParameterValue(parameterName) {
        var urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(parameterName);
    }

    $(document).on('click.wtai', '#wtai-sel-writetext-status > div.wtai-filter-select', function () {
        if( $(this).closest('.wtai-checkbox-dropdown').hasClass('wtai-disabled') ){
            return;
        }

        $(this).siblings('.wtai-status-checkbox-options').toggleClass('wtai-open');
    });

    var paramValue = getURLParameterValue('wtai_writetext_status');
    var status = $('#wtai-sel-writetext-status input[name="wtai_writetext_status"]').val();
    if (paramValue) {
        status = paramValue;
    }
    write_filter_status(status);

    $(document).on('click.wtai', '#wtai-sel-writetext-status input[name="wtai_writetext_status"]', function () {
        var status = $(this).val();
        write_filter_status(status);
    });

    function write_filter_status(status) {
        if (status == 'all' || status == 'reviewed') {
            $('#wtai-sel-writetext-status .wtai-filter-date input.filter-date').attr('disabled', 'disabled');
        } else {
            $('#wtai-sel-writetext-status .wtai-filter-date input.filter-date').removeAttr('disabled');
        }
    }

    $(document).on('click.wtai', '#postbox-container-2 .wtai-checkboxes', function () {
        var dataType = $(this).attr('data-type');

        if ($('#postbox-container-2 .wtai-checkboxes').is(':checked')) {
            $('.wtai-page-generate-all').removeClass('disabled');
            $('.wtai-page-generate-all').removeClass('wtai-generating');
            $('#publishing-action .wtai-button-interchange').removeClass('disabled');
        } else {
            $('.wtai-page-generate-all').addClass('disabled');
            $('#publishing-action .wtai-button-interchange').addClass('disabled');
            $('#postbox-container-2 .wtai-checkboxes-all').prop('checked', false);
        }

        //added for image alt text
        if (dataType == 'image_alt_text') {
            if ($(this).is(':checked') && $(this).closest('.postbox').hasClass('wtai-alt-writetext-metabox')) {
                $('#postbox-container-2 .wtai-checkboxes-alt').prop('checked', true);
            } else {
                $('#postbox-container-2 .wtai-checkboxes-alt').prop('checked', false);
            }
        }

        handle_save_button_state();
        handle_single_transfer_button_state();
        record_preselected_field_types();
        handle_generate_button_state();
        bulk_transfer_button_behavior();
    });

    //Image alt text checkbox
    $(document).on('change.wtai', '#postbox-container-2 .wtai-checkboxes-alt', function () {
        var checkedCount = $('#postbox-container-2 .wtai-checkboxes-alt:checked').length;
        var itemTotalCount = $('#postbox-container-2 .wtai-checkboxes-alt').length;

        if (checkedCount == itemTotalCount) {
            $(this).closest('.postbox').find('.wtai-checkboxes').prop('checked', true);
        } else {
            $(this).closest('.postbox').find('.wtai-checkboxes').prop('checked', false);
        }

        handle_save_button_state();
        handle_single_transfer_button_state();
        bulk_transfer_button_behavior();
        record_preselected_field_types();
        handle_generate_button_state();
    });


    /*Topheadeer reposition in 600px below*/
    var topheader = $('.wtai-top-header');
    var topheader_top = 0;

    /*Topheadeer reposition in 600px below*/
    var topheader = $('.wtai-top-header');
    var topheader_top = 0;

    // Initialize cache object for topheader_post
    var topheaderPostCache = {
        windowWidth: undefined,
        lastTop: undefined
    };
    
    // Function declaration (hoisted, so it can be called before this line)
    function topheader_post() {
        // Early exit if element doesn't exist
        if (!topheader.length) {
            return;
        }
        
        // Cache window width check (only recalculate on resize)
        if (typeof topheaderPostCache.windowWidth === 'undefined') {
            topheaderPostCache.windowWidth = $(window).width();
        }
        
        // Only run on mobile/tablet
        if (topheaderPostCache.windowWidth >= 601) {
            return;
        }
        
        // Cache the DOM element reference
        var topheaderEl = topheader[0];
        
        // Use getBoundingClientRect() - faster than jQuery .offset()
        var rect = topheaderEl.getBoundingClientRect();
        
        // Use native scrollY/scrollTop - faster than jQuery
        var scroll_top = window.pageYOffset || document.documentElement.scrollTop;
        
        // Determine new top value
        var newTop = (rect.top >= scroll_top && rect.top > 46) ? 0 : 46;
        
        // Only update CSS if value has changed (avoid unnecessary reflows)
        if (typeof topheaderPostCache.lastTop === 'undefined' || topheaderPostCache.lastTop !== newTop) {
            topheaderEl.style.top = newTop + 'px';
            topheaderPostCache.lastTop = newTop;
        }
    }

    topheader_post();

    // Replace the scroll handler around line 8431
    let scrollRafId = null;
    $(window).on('scroll.wtai', function () {
        if (scrollRafId) {
            cancelAnimationFrame(scrollRafId);
        }
        scrollRafId = requestAnimationFrame(function() {
            topheader_post();
        });
    });

    // Update window width on resize with debouncing
    let resizeTimeout;
    $(window).on('resize.wtai', function () {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {
            topheaderPostCache.windowWidth = $(window).width();
            // Reset cached lastTop to force recalculation on resize
            topheaderPostCache.lastTop = undefined;
            topheader_post();
        }, 100); // Debounce resize events
    });

    function popupUnsaved(type) {
        $('#wtai-product-edit-cancel').find('.wtai-exit-edit-leave').attr('data-type', type);
        if (!$('#wtai-product-edit-cancel').is(':visible')) {
            $('#wpbody-content').addClass('wtai-overlay-div-2');
            $('#wtai-product-edit-cancel').show();
        }
    }

    function popupUnsavedGenerateAll(parentdiv, submittype, type) {
        if (type) {
            $(parentdiv).find('.wtai-product-generate-proceed').attr('data-type', type);
        }

        $(parentdiv).find('.wtai-product-generate-proceed').attr('data-submittype', submittype);
        if (!$(parentdiv).is(':visible')) {
            $('#wpbody-content').addClass('wtai-overlay-div-2');
            $(parentdiv).show();
        }
    }

    // trigger popupGenerateCompleted
    $(document).on('wtai_popup_generate_completed.wtai', function (e, args) {
        e.stopImmediatePropagation();

        var status = args.status;
        var errorData = args.errorData;

        popupGenerateCompleted(status, errorData);
    });

    // trigger popupGenerateCompleted
    $(document).on('wtai_hide_popup_generate_completed.wtai', function (e) {
        e.stopImmediatePropagation();

        popupGenerateCompleted('hide');
    });

    function popupGenerateCompleted(status, errorData = []) {
        if ($('.wtai-metabox .postbox-header .wtai-checkboxes:checked').length > 0) {
            if ($('.wtai-page-generate-all').hasClass('wtai-generating')) {
                $('.wtai-page-generate-all').removeClass('wtai-generating');
            }

            if ($('.wtai-page-generate-all').hasClass('disabled')) {
                $('.wtai-page-generate-all').removeClass('disabled');
            }
        }

        $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');
        show_ongoing_generation_tooltip('hide');

        //maybe show tooltip for rewrite disabled when ref product is selected
        if ($('#wtai-custom-style-ref-prod').is(':checked')) {
            setTimeout(function () {
                toggleRewriteDisabledTooltipState(WTAI_OBJ.tooltipDisableRewriteMessage1, 1);
            }, 300);
        }

        var all_errors_shown = false;
        var last_error = '';
        if (errorData.length > 0 && $('.wtai-metabox .wtai-checkboxes:checked').length && errorData.length == $('.wtai-metabox .wtai-checkboxes:checked').length) {

            all_errors_shown = true;
            last_error = errorData[errorData.length - 1].message;
        }

        $('.wtai-product-generate-completed-popup').removeClass('has-alt-text-error');
        $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap').removeClass('wtai-shown');
        $('.wtai-product-generate-completed-popup .wtai-notif-error-altimage-fields').removeClass('wtai-shown');
        $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap .wtai-notif-error-text-fields .wtai-notif-error-text-field').removeClass('wtai-shown');

        $('.wtai-loader-generate #wtai-preprocess-image-loader').remove();
        $('#wtai-preprocess-image-loader, .wtai-preprocess-image-loader').hide();
        if (status == 'show') {
            $('#wtai-confirmation-proceed-image-loader').hide();
            $('#wtai-confirmation-proceed-image-bulk-loader').hide();
            $('.wtai-single-edit-progress-bar-wrap').hide();

            if( $('.wtai-checkboxes-alt:checked').length > 0 ){
                $('.wtai-checkboxes-alt').prop('disabled', false);
            }
            
            //&& $('.wtai-alt-writetext-metabox .wtai-checkboxes-alt:checked').length > 0
            if ( ( window.altImageIdsError && window.altImageIdsError.length > 0 ) ||
                $('.wtai-notif-error-altimage-fields .wtai-error-thumbnail-item .wtai-error-thumbnail').length > 0 ) {

                if( $('.wtai-page-generate-all').hasClass('wtai-do-not-show-image-invalid-popup') == false ) {
                    errorData.push({ type: 'alt_text', message: '' });

                    if( $('.wtai-checkboxes-alt:checked').length > 0 ){
                        $('.wtai-product-generate-completed-popup').addClass('has-alt-text-error');
                        $('.wtai-product-generate-completed-popup .wtai-notif-error-altimage-fields').addClass('wtai-shown');
                    }
                }
            }

            $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap .wtai-notif-error-text-fields .wtai-notif-error-text-field-invalid_image').removeClass('wtai-shown');

            if (errorData.length > 0) {
                $.each(errorData,
                    function (index, errorObj) {                       
                        $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap .wtai-notif-error-text-fields .wtai-notif-error-text-field-' + errorObj.type).addClass('wtai-shown');

                        if( errorObj.type == 'alt_text' ){
                            if( $('.wtai-page-generate-all').hasClass('wtai-do-not-show-image-invalid-popup') == false ) {
                                $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap .wtai-notif-error-text-fields .wtai-notif-error-text-field-invalid_image').addClass('wtai-shown');
                            }                            

                            if( $('.wtai-checkboxes-alt:checked').length <= 0 ){
                                $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap .wtai-notif-error-text-fields .wtai-notif-error-text-field-alt_text').removeClass('wtai-shown');
                            }
                        }
                    }
                );

                $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap').addClass('wtai-shown');

                if( errorData.length == 1 && errorData[0].type == 'alt_text' && $('.wtai-checkboxes-alt:checked').length <= 0 ){
                    $('.wtai-product-generate-completed-popup .wtai-notif-error-headline').hide();
                } else {
                    $('.wtai-product-generate-completed-popup .wtai-notif-error-headline').show();
                }
            }

            $('#wtai-product-generate-completed').show();

            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');

            bulk_transfer_button_behavior();
            reset_image_alt_local_data();

            $('.wtai-top-loader-current-status-txt').html( '' );

            $('#wtai-single-generate-request-id').val('');

            setTimeout(function() {
                $('#wtai-confirmation-proceed-image-loader').hide();
                $('#wtai-confirmation-proceed-image-bulk-loader').hide();
                $('.wtai-single-edit-progress-bar-wrap').hide();
            }, 100);

            singleGenerationErrorFields = [];

            $('.wtai-wp-filter').removeClass('wtai-filter-loading');
        } else {
            $('#wtai-product-generate-completed').hide();            
        }        

        // Clear the interval properly
        if (checkSingleGenerateInterval !== null) {
            clearInterval(checkSingleGenerateInterval);
            checkSingleGenerateInterval = null;
        }

        // Clean up DOM state to prevent maybe_reload_single_generate_ko_events from triggering
        // Remove classes that indicate processing is ongoing
        $('.wtai-metabox.wtai-bulk-process').each(function () {
            var meta_object = $(this);
            meta_object.removeClass('wtai-bulk-complete');
            meta_object.removeClass('wtai-bulk-writing');
            meta_object.removeClass('wtai-bulk-process');
            meta_object.find('.wtai-checkboxes').prop('disabled', false);
            meta_object.removeClass('wtai-disabled-click');
        });

        $('.wtai-alt-writetext-metabox.wtai-disabled-click').removeClass('wtai-disabled-click');
        $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('disabled', false);
        $('.wtai-image-alt-metabox').removeClass('wtai-loading-state');
        $('.wtai-image-alt-metabox').removeClass('wtai-bulk-complete');

        $('.insert-media.add_media').prop('disabled', false);

        // Make sure the close button and prev/next is enabled.
        $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');

        $('.wtai-generate-textarea-wrap').removeClass('wtai-disable-scroll');       
    }

    function html_tooltip(gen_label, gen_text, trans_label, trans_text) {
        var html = '<div class="wtai-tooltip-transfer-text wtai-tooltiptext"><span class="wtai-label">' + gen_label + '</span><p>' + gen_text + '</p></div><div class="wtai-tooltip-generate-text wtai-tooltiptext"><span class="wtai-label">' + trans_label + '</span><p>' + trans_text + '</p></div>';
        return html;
    }

    function prev_next_to_button(button) {       
        
        if (!button.hasClass('disabled')) {
            popupGenerateCompleted('hide');

            if ($('.wtai-percentage.keyword-density-perc').length) {
                $('.wtai-percentage.keyword-density-perc').html('&mdash;');
                $('.wtai-percentage.wtai-semantic-keyword-density-perc').html('&mdash;');
            }

            if (queueGenerateTimer) {
                clearTimeout(queueGenerateTimer);
            }

            if ($('.wtai-global-loader').hasClass('wtai-is-active')) {
                $('.wtai-global-loader').removeClass('wtai-is-active');
            }

            if ($('.wtai-ai-logo').hasClass('wtai-hide')) {
                $('.wtai-ai-logo').removeClass('wtai-hide');
            }

            singleDataLoadedCounter = 0;

            window.wtaStreamData = [];
            window.wtaStreamQueueData = [];
            window.wtaStreamQueueProcessing = false;

            // Reset stream data for keyword analysis
            window.keywordIdeasStartAnalysis = false;
            window.keywordIdeasQueueRequestId = '';
            window.keywordIdeasSource = 'all';
            window.keywordIdeasSourceType = 'all';

            //reset generate and transfer status
            $('.wtai-generated-status-label').text('');
            $('.wtai-transferred-status-label').hide();

            //reset text field states
            $('#postbox-container-2').find('.wtai-metabox .postbox-header .wtai-checkboxes').removeClass('disabled');
            $('#postbox-container-2').find('.wtai-metabox .postbox-header .wtai-checkboxes').prop('disabled', false);
            enforce_disabled_seo_metaboxes();
            $('#postbox-container-2').find('.wtai-metabox').removeClass('wtai-disabled-click');
            $('#postbox-container-2').find('.wtai-metabox').removeClass('wtai-bulk-process');
            $('#postbox-container-2').find('.wtai-metabox').removeClass('wtai-bulk-complete');
            $('#postbox-container-2').find('.wtai-metabox').addClass('wtai-loading-metabox');

            $('.wtai-page-generate-all').removeClass('disabled');
            $('.wtai-generate-wrapper .toggle').removeClass('disabled');

            //disable the save button
            $('#save-action .wtai-bulk-button-text').addClass('disabled');

            button.parent().addClass('wtai-page-processing');
            $('.wtai-global-loader').addClass('wtai-is-active');
            $('.wtai-ai-logo').addClass('wtai-hide');
            $('.wtai-product-pager-wrapper .button').addClass('disabled');
            $('.wtai-keywords-highlight').addClass('disabled');

            $('.wp-list-table').attr('data-doing-prev-next', '1');

            $('.wtai-page-generate-all').attr('data-rewrite', '0');
            $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');

            $('.wtai-wp-filter .wtai-product-tonestyles-container .wtai-product-styles-wrap input[type="radio"]').removeClass('warning');
            $('.wtai-wp-filter .wtai-product-tonestyles-container .wtai-product-tones-wrap input[type="checkbox"]').removeClass('warning');
            $('.wtai-tone-and-style-form-wrapper .wtai-tone-and-styles-select').find('.wtai-button-label').removeClass('warning');

            //review check reset
            $('.wtai-review-check').prop('disabled', true);
            $('.wtai-review-check').closest('.wtai-review-wrapper').addClass('wtai-review-wrapper-disabled');

            // handling for extension reviews view
            $('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-comment-form').html('');
            $('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-label').html('');
            $('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite').addClass('hidden');
            $('.postbox.wtai-metabox .postbox-header').removeClass('wtai-has-status');
            $('.postbox.wtai-metabox .postbox-header').removeClass('one');
            $('.postbox.wtai-metabox .postbox-header').removeClass('wtai-two');

            //remove product images content
            $('.wtai-product-attr-image-wrap').html('');
            $('.wtai-product-alt-images-main-wrap').html('');

            // Reset product research enabled
            $('.wtai-product-attr-product-research-wrap').html('');

            //alt image id states
            $('.wtai-image-alt-metabox').removeClass('wtai-bulk-complete');
            $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('disabled', false);
            $('.wtai-alt-writetext-metabox').removeClass('wtai-disabled-click');

            // keywords
            $('.wtai-keyword-optimization-image img').attr('src', $('.wtai-keyword-optimization-image img').attr('data-placeholder'));
            $('.wtai-keyword-optimization-image img').attr('data-id', 0);

            $('.wtai-keyword-optimization-keyword-selected-wrap .wtai-keyword-item').remove();

            $(document).trigger('wtai_update_keyword_count');

            $('.wtai-keyword-optimization-keyword-items-list-wrap').html('');
            $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').show();
            $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').hide();
            $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step1-active');
            $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step2-active');
            $('.wtai-restart-keyword-analysis-btn').removeClass('wtai-disabled');
            $('.wtai-view-current-pipeline-btn').removeClass('wtai-disabled');
            $('.wtai-last-keyword-optimization-status-txt').val('');

            // Reset additional prompt.
            $('#wtai-additional-prompt-field').val('').prop('disabled', true).trigger('change');

            // Template image ids.
            $('.wtai-record-featured-image-id').val('');
            $('.wtai-record-gallery-image-ids').val('');

            // Reset template id.
            $('.wtai-field-template-selection').val(0);

            $('.insert-media.add_media').prop('disabled', true);

            // Reset top loader current status text.
            $('.wtai-top-loader-current-status-txt').html( '' );
            $('#wtai-single-generate-request-id').val('');

            $('.wtai-single-trained-ai-model-select').val(0);
            $('.wtai-single-voice-style-wrap').removeClass('wtai-single-voice-style-active-wrap');

            $(document).trigger('wtaiResetSingleVoiceStyle');

            // Reset Product info display.
            $('.wtai-product-info-value').html('');
            $('#misc-publishing-actions .wtai-product-info.wtai-product-downloadable').hide();
            $('#misc-publishing-actions .wtai-product-info.wtai-product-virtual').hide();

            // Reset children products.
            $('.wtai-children-products-placeholder-wrap').html('');

            $('.wtai-other-product-details-main-wrap').removeClass('wtai-attribute-select-all-loaded');
            $('.wtai-prod-attr-select-all-wrap').hide();
            
            resetFeedbackForm();

            //maybe disable generate buttons
            maybeDisableBulkButtons();

            handle_single_bulk_buttons('enable');

            var prod_ids = $('.wp-list-table').attr('data-ids');

            if (prod_ids) {
                if (wtaiIsNumeric(prod_ids)) {
                    var reindex_prod = [];
                    reindex_prod.push(prod_ids);
                    prod_ids = reindex_prod;
                } else {
                    var prod_ids = prod_ids.split(',');
                }

                var bulkIds = $('.wp-list-table').attr('data-bulk-ids').split(',');

                if (bulkIds.length > 0) {
                    $.each(bulkIds, function (index, pending_product_id) {
                        var index = $.inArray(pending_product_id, prod_ids);
                        if (index > -1) {
                            prod_ids.splice(index, 1);
                        }
                    });
                }

                var active_prod_id = $('#wtai-edit-post-id').val();
                var type = '';
                if (button.hasClass('wtai-button-prev')) {
                    type = 'prev';
                } else {
                    type = 'next';
                }
                var index = $.inArray(active_prod_id, prod_ids);
                if (type == 'prev' && index == 0) {
                    return false;
                } else if (type == 'next' && prod_ids.length == parseInt(parseInt(index) + 1)) {
                    return false;
                }

                var active_index = 0;
                if (type == 'prev') {
                    active_index = index - 1;
                } else {
                    active_index = index + 1;
                }
                var product_id_now = prod_ids[active_index];

                $('#normal-sortables').find('.wtai-metabox').addClass('wtai-loading-metabox');
                $('#postbox-container-2').find('.wtai-metabox').addClass('wtai-loading-metabox');
                $('#postbox-container-2').find('.wtai-metabox').addClass('wtai-disabled-click');
                $('.wtai-slide-right-text-wrapper').find('.wtai-close').addClass('wtai-pending');
                $('.wtai-slide-right-text-wrapper').find('.wtai-history').addClass('wtai-pending');
                var html = '';
                for (var i = 0; i < WTAI_OBJ.option_choices; i++) {
                    html = html + '<div class="selection dontselect"><span class="text-wrapper"><p></p></span></div>';
                }
                $('.wtai-metabox').find('.wtai-columns-1').addClass(html);

                bulk_transfer_button_behavior();
                reset_elements_prev_next();
                handleKeywordOptimizationActions(false);
                beginSingleEditOpenState();

                var wtai_nonce = get_product_edit_nonce();

                ajaxWithRetrySingleEdit({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: {
                        action: 'wtai_product_data',
                        product_id: product_id_now,
                        wtai_nonce: wtai_nonce,
                        _timestamp: Date.now() // Cache buster
                    },
                    cache: false, // Disable jQuery caching
                    beforeSend: function () {
                        $('.wtai-header-title .wtai-post-title').css('visibility', 'hidden');
                        $('.wtai-header-title .wtai-product-sku').css('visibility', 'hidden');
                        $('#wtai-woocommerce-product-attributes .postbox-content ul li input').css('visibility', 'hidden');
                        $('#wtai-woocommerce-product-attributes .postbox-content ul li label').css('visibility', 'hidden');
                        $('#wtai-woocommerce-product-attributes .postbox-content ul li .wtai-otherproddetails-container').css('visibility', 'hidden');

                        $('.wtai-col-right-wrapper.wtai-semantic-keywords-wrapper .wtai-semantic-keywords-wrapper-list-wrapper').css('visibility', 'hidden');
                        $('.wtai-col-right-wrapper.wtai-semantic-keywords-wrapper .wtai-semantic-keywords-wrapper-list-wrapper').css('height', '44px');
                        $('.wtai-semantic-keywords-wrapper-list .wtai-product-title-semantic-list').css('visibility', 'hidden');
                        $('.wtai-data-semantic-keywords-wrapper-list-wrapper.wtai-post-data .wtai-semantic-keywords-wrapper-list').css('visibility', 'hidden');
                    },
                    success: function (res) {
                        singleDataLoadedCounter++;

                        if (res.message != '1' && res.message) {
                            if ($('.wtai-edit-product-line').find('#message').length > 0) {
                                $('.wtai-edit-product-line').find('#message').remove();
                            }

                            //display general error message during generation
                            $('<div id="message" class="wtai-nonce-error error notice wtai-notice is-dismissible"><p>' + res.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                        }
                        else {
                            markSingleEditOpenStateSuccess('productData');
                            $('.wtai-data-semantic-keywords-wrapper-list-wrapper').html('');
                            $('.wtai-post-data-json').each(function () {
                                var postfield = $(this).data('postfield');
                                var elementobject = $(this);
                                switch (postfield) {
                                    case 'post_title':
                                        $('.wtai-header-title .wtai-post-title').css('visibility', 'visible');
                                        elementobject.html(res.result[postfield]);
                                        break;
                                    case 'product_sku':
                                        $('.wtai-header-title .wtai-product-sku').css('visibility', 'visible');
                                        elementobject.html(res.result[postfield]);
                                        break;
                                    case 'product_short_title':
                                        elementobject.val(res.result[postfield]);
                                        break;
                                    case 'post_permalink':
                                        elementobject.attr('href', res.result[postfield]);
                                        elementobject.html(res.result[postfield]);
                                        break;
                                    case 'post_id':
                                        elementobject.attr('value', product_id_now);
                                        break;
                                    default:
                                        elementobject.html(res.result[postfield]);
                                        break;
                                }
                            });

                            $('#wtai-woocommerce-product-attributes .postbox-content ul li input').css('visibility', 'visible');
                            $('#wtai-woocommerce-product-attributes .postbox-content ul li label').css('visibility', 'visible');
                            $('#wtai-woocommerce-product-attributes .postbox-content ul li .wtai-otherproddetails-container').css('visibility', 'visible');

                            $('.wtai-col-right-wrapper.wtai-semantic-keywords-wrapper .wtai-semantic-keywords-wrapper-list-wrapper').css('visibility', 'visible');
                            $('.wtai-col-right-wrapper.wtai-semantic-keywords-wrapper .wtai-semantic-keywords-wrapper-list-wrapper').css('height', 'auto');
                            $('.wtai-semantic-keywords-wrapper-list .wtai-product-title-semantic-list').css('visibility', 'visible');
                            $('.wtai-data-semantic-keywords-wrapper-list-wrapper.wtai-post-data .wtai-semantic-keywords-wrapper-list').css('visibility', 'visible');

                            productSingleDataResponse(res);
                            getKeywordOverallDensity();

                            $('.wtai-slide-right-text-wrapper').removeClass('wtai-overlay');

                            $('body').removeClass('wtai-history-open');
                        }
                    },
                    error: handleAjaxError,
                    complete: function(jqXHR, textStatus) {
                        if (textStatus !== 'abort') {
                            settleSingleEditOpenState('productData');
                        }

                        // Clear references
                        this.xhr = null;
                    }
                }, 2, 750);

                getDataPerProductBlockInit(product_id_now, 1, 1);
            }
        }
    }

    function fetchPrevPageIds() {
        var maxPage = parseInt($('#wtai-next-prev-max-page-number').val());
        var currentPage = parseInt($('#wtai-prev-current-page-number').val());

        if (maxPage >= currentPage && currentPage > 1) {
            var prevPage = currentPage - 1;

            var prevProductURL = $('.prev-page.button').attr('href');
            var newURLObj = new URL(prevProductURL);
            newURLObj.searchParams.set('paged', prevPage);

            var modifiedURL = newURLObj.toString() + '&wtaFetchPrevIds=yes';

            $.get(modifiedURL, function (data) {
                var listDataIDs = $(data).find('.wp-list-table').attr('data-ids');
                if (listDataIDs != '') {
                    var currentIds = $('.wp-list-table').attr('data-ids');
                    var mergedIds = listDataIDs + ',' + currentIds;

                    $('.wp-list-table').attr('data-ids', mergedIds);

                    $('.wtai-product-pager-wrapper .wtai-button-prev').removeClass('disabled');
                    $('.wtai-product-pager-wrapper .button').parent().removeClass('wtai-page-processing');

                    $('#wtai-prev-current-page-number').val(prevPage);
                }
            });
        }
    }

    function fetchNextPageIds() {
        var maxPage = parseInt($('#wtai-next-prev-max-page-number').val());
        var currentPage = parseInt($('#wtai-next-page-number').val());

        if (maxPage > currentPage) {
            var nextPage = currentPage + 1;

            var nextProductURL = $('.next-page.button').attr('href');
            var newURLObj = new URL(nextProductURL);
            newURLObj.searchParams.set('paged', nextPage);

            var modifiedURL = newURLObj.toString() + '&wtaFetchNextIds=yes';

            $.get(modifiedURL, function (data) {
                var listDataIDs = $(data).find('.wp-list-table').attr('data-ids');
                if (listDataIDs != '') {
                    var currentIds = $('.wp-list-table').attr('data-ids');
                    var mergedIds = currentIds + ',' + listDataIDs;

                    $('.wp-list-table').attr('data-ids', mergedIds);

                    $('.wtai-product-pager-wrapper .wtai-button-next').removeClass('disabled');
                    $('.wtai-product-pager-wrapper .button').parent().removeClass('wtai-page-processing');

                    $('#wtai-next-page-number').val(nextPage);
                }
            });
        }
    }

    function reset_edit_form() {
        if (queueGenerateTimer) {
            clearTimeout(queueGenerateTimer);
        }

        window.wtaStreamData = [];
        window.wtaStreamQueueData = [];
        window.wtaStreamQueueProcessing = false;

        popupGenerateCompleted('hide');
        if (!$('#wtai-keywords-list').hasClass('closed')) {
            $('#wtai-keywords-list').addClass('closed');
        }

        $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');

        $('#normal-sortables').find('.wtai-metabox').addClass('wtai-loading-metabox');
        $('#postbox-container-2').find('.wtai-metabox').addClass('wtai-loading-metabox');
        $('#postbox-container-2').find('.wtai-metabox').addClass('wtai-disabled-click');
        $('.wtai-slide-right-text-wrapper').find('.wtai-close').addClass('wtai-pending');
        $('.wtai-slide-right-text-wrapper').find('.wtai-history').addClass('wtai-pending');

        var html = '';
        for (var i = 0; i < WTAI_OBJ.option_choices; i++) {
            html = html + '<div class="selection dontselect"><span class="text-wrapper"><p></p></span></div>';
        }
        $('.wtai-metabox').find('.wtai-columns-1').addClass(html);

        bulk_transfer_button_behavior();
        reset_elements_prev_next();

        $('.wtai-data-semantic-keywords-wrapper-list-wrapper').html('');

        $('.wtai-slide-right-text-wrapper').scrollTop(0);
    }

    function producteditformClose() {
        singleEditOpenState = null;
        reset_edit_form();

        lastGenerationTypeSelected = null;

        $('.wtai-hide-step-cb-wrap').hide();
        $('.wtai-hide-step-separator').hide();

        // Show restore global settings button
        $('.wtai-restore-global-settings-wrap').hide();
        $('.wtai-restore-global-settings-separator').hide();

        var tooltipElements = $('.tooltip_hover.tooltipstered');
        if ($('#wtai-comparison-cb').is(':checked')) {
            tooltipElements.each(function () {
                $(this).tooltipster('enable');
            });
        } else {
            tooltipElements.each(function () {
                $(this).tooltipster('disable');
            });
        }

        var width = $(window).width();
        width = width - $('#adminmenuback').width();
        $('#wpwrap').find('.wtai-wp-editor-setup').each(function () {
            var id = $(this).attr('id');

            var editor = tinymce.get(id);
            if (editor) {
                editor.setContent('');
            }

            $(this).closest('.wtai-metabox').addClass('wtai-loading-metabox');

            wp.editor.remove(id);
        });

        $('#wpwrap').find('.wtai-wp-editor-setup-others').each(function () {
            var id = $(this).attr('id');

            var editor = tinymce.get(id);
            if (editor) {
                editor.setContent('');
            }

            $(this).closest('.wtai-metabox').addClass('wtai-loading-metabox');

            wp.editor.remove(id);
        });

        $('body').removeClass('wtai-history-open');
        $('body').removeClass('wtai-open-single-slider');

        $('.wtai-global-loader').removeClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        bulk_popup_position('grid');

        $('.wtai-page-generate-all').attr('data-rewrite', '0');
        $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');

        $('#wpwrap').removeClass('wtai-loader');
        $('#wpwrap').addClass('close');

        $('.wtai-slide-right-text-wrapper').remove();

        $('#wpwrap')
            .find('#wpbody-content')
            .append(productEditFormHtml);

        //disable save button
        $('#save-action .wtai-bulk-button-text').addClass('disabled');

        //rest keyword analysis view counter to 0
        updateKeywordAnaysisViewCount(true);

        load_tiny_mce();

        load_generate_filter_tooltip();
        initializeToolTipForGenerateFilter();

        if ($('.wtai-history').find('.wtai-calendar-field').find('.wtai-history-date-input').length > 0) {
            $('.wtai-history').find('.wtai-calendar-field').find('.wtai-history-date-input').datepicker(date_picker_params);
        }

        popupGenerateCompleted('hide');

        $('.wtai-cwe-action-button.wtai-cwe-action-button-edit').removeClass('disabled_on_edit_button');
        $('.wtai-cwe-action-title').removeClass('disabled_on_edit_button');

        $('.wtai-job-list-wrapper').removeClass('hidden');
        $('.wtai-single-loading-header-details').addClass('hidden');
        $('.wtai-ai-logo').addClass('wtai-hide');

        setTimeout(function () {
            //$('.wtai-slide-right-text-wrapper').remove();
            $('#wpwrap').removeClass('close');
            $('#wpwrap').removeClass('wtai-overlay');
        }, 500);

        //reset list nextpage number
        $('#wtai-prev-current-page-number').val($('#current-page-selector').val());
        $('#wtai-next-page-number').val($('#current-page-selector').val());

        $('#misc-publishing-actions .wtai-product-info.wtai-product-downloadable').hide();
        $('#misc-publishing-actions .wtai-product-info.wtai-product-virtual').hide();
    }

    function does_user_have_ongoing_jobs() {
        var userHasOngoingJobs = false;
        var currentUserId = WTAI_OBJ.current_user_id;
        if ($('.wtai-loading-estimate-time-container-user-' + currentUserId + '.wtai-ongoing').length > 0) {
            userHasOngoingJobs = true;
        }

        return userHasOngoingJobs;
    }

    function maybe_remove_done_bulk_container() {
        // This was removed because it was not being used anywhere.
    }

    $(document).on('wtaSingleRefreshKOSingleText.wtai', function(e, eventInfo){
        e.stopImmediatePropagation();

        var recordId = eventInfo.recordId;
        var recordType = eventInfo.recordType;

        if( $('#wtai-edit-post-id').length > 0 && $('#wtai-record-type').length > 0 && recordId == $('#wtai-edit-post-id').val() && recordType == $('#wtai-record-type').val() ){
            $('#postbox-container-2 .postbox.wtai-metabox').addClass('wtai-loading-metabox');
            
            //console.log('refresh grid text ' + recordId + ' > ' + recordType);
            fetchFreshTextFromAPI( recordId, '', true, 1, 0, 1, 1 );
        }
    });

    $(document).on('wtaSingleGenerateStatusUpdate.wtai', function (e, eventInfo) {
        e.stopImmediatePropagation();

        var messageEntry = eventInfo.messageEntry;

        var status = messageEntry.encodedMsg.status;
        var recordId = messageEntry.encodedMsg.recordId;
        var doingBulkGenerate = eventInfo.doingBulkGenerate;
        var elemId = eventInfo.elemId;

        if ($('#wtai-edit-post-id').length > 0 &&
            recordId) {
            var type = eventInfo.type;
            var post_id = $('#wtai-edit-post-id').val();

            if (recordId == post_id) {
                if (doingBulkGenerate) {
                    $('#' + elemId).closest('.wtai-bulk-process').addClass('wtai-bulk-complete');
                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-checkboxes').prop('disabled', false);
                }

                var content = tinymce.get(elemId).getContent();
                if ($(content).find('.typing-cursor').length) {
                    content = content.replace(/\s*<span class="typing-cursor">.*<\/span>/g, '');
                    tinymce.get(elemId).setContent(content);
                }

                updateHiddentext(elemId);

                maybeDisableBulkButtons();

                //reset streamdata obj
                window.wtaStreamData[type] = [];

                $('.wtai-generate-wrapper .toggle').removeClass('disabled');

                if (status == 'Failed') {

                    singleGenerationErrorFields.push(
                        {
                            type: type,
                            message: messageEntry.encodedMsg.error
                        }
                    );

                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-transferred-status-label').hide();
                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-single-transfer-btn').removeClass('wtai-has-data-to-transfer');
                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-generated-status-label').text(WTAI_OBJ.notGeneratedStatusText);
                }
                else {
                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-generated-status-label').text(WTAI_OBJ.generatedStatusText);
                }
            }
        }
    });

    $(document).on('wtaBulkGenerateStatusUpdate.wtai', function (e, messageEntry) {
        e.stopImmediatePropagation();

        // Legacy function, no longer used.
    });

    $(document).on('wtaSingleGenerateImageAltText.wtai', function (e, messageEntry) {
        e.stopImmediatePropagation();

        var status = messageEntry.encodedMsg.status;
        var recordId = messageEntry.encodedMsg.recordId;

        if (status == 'Completed') {
            // Lets tag the failed ones as done since this images cannot be generate anyways.
            if ($('.wtai-image-alt-metabox.wtai-error-upload').length) {
                $('.wtai-image-alt-metabox.wtai-error-upload').each(function () {
                    var meta_object = $(this);

                    var image_id = meta_object.attr('data-id');

                    var alt_text = meta_object.find('.wtai-wp-editor-setup-alt').val();

                    var image_elem_id = meta_object.find('.wtai-wp-editor-setup-alt').attr('id');

                    meta_object.find('.wtai-wp-editor-setup-alt').prop('disabled', false);
                    meta_object.find('.wtai-checkboxes-alt').prop('disabled', false);
                    meta_object.find('.wtai-wp-editor-setup-alt').val('');
                    meta_object.find('.wtai-typing-cursor-alt-wrap').removeClass('wtai-shown');
                    meta_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                    meta_object.find('.wtai-alt-transferred-status-label').addClass('wtai-hide-not-transferred-label');
                    meta_object.find('.wtai-generated-status-label').html(WTAI_OBJ.notGeneratedStatusText);
                    meta_object.find('.wtai-generate-disable-overlay-wrap').addClass('wtai-shown');
                    meta_object.removeClass('wtai-loading-state');
                    meta_object.addClass('wtai-bulk-complete');

                    $('#' + image_elem_id).val(alt_text);

                    updateHiddentextTexarea(image_elem_id);
                    typeCountMessageAltImage(image_id, alt_text);
                });
            }
            fetchFreshImageAltTextFromAPI(recordId, '1', '0', '1', '1');
        } else if (status == 'Failed') {
            fetchFreshImageAltTextFromAPI(recordId, '1', '0', '1', '1');
        }
    });

    $(document).on('wtaiDisplayKeywordDrawerAfterGenerate.wtai', function (e, messageEntry) {
        displayKeywordDrawerAfterGenerate( messageEntry, true );
    });

    function displayKeywordDrawerAfterGenerate( messageEntry, forceDisplay = false ) {
        var page_analysis_status = $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis');

        if (page_analysis_status == '0' && ! forceDisplay ) {
            return;
        }

        if( $('#wtai-edit-post-id').length <= 0 ){
            return;
        }

        if( parseInt( $('#wtai-edit-post-id').val() ) <= 0 || $('#wtai-edit-post-id').val() == '' ){
            return;
        }

        var generate_after_ko_enabled = $('.wtai-keyword-auto-generate-cb').is(':checked');

        if( generate_after_ko_enabled == true ){
            popupGenerateCompleted('show', singleGenerationErrorFields);

            var after_generate_args = {
                generate_error: singleGenerationErrorFields
            }

            $(document).trigger('wtai_after_keyword_analysis_generate_reload_ko', after_generate_args);
            
            return;
        }

        //console.log('generate_after_ko_enabled: ' + generate_after_ko_enabled);

        //console.log('display KO messageEntry', messageEntry);

        var recordId = messageEntry.encodedMsg.recordId;
        var post_id = $('#wtai-edit-post-id').val();

        if (recordId == post_id) {
            var after_generate_args = {
                generate_error: singleGenerationErrorFields
            }

            $(document).trigger('wtai_after_keyword_analysis_generate', after_generate_args);
        }
    }

    $(document).on('wtaiKODoneSingleGeneration.wtai', function (e, messageEntry) {
        if( $('#wtai-edit-post-id').length <= 0 ){
            return;
        }

        if( parseInt( $('#wtai-edit-post-id').val() ) <= 0 || $('#wtai-edit-post-id').val() == '' ){
            return;
        }

        var after_generate_args = {
            generate_error: []
        }

        $(document).trigger('wtai_after_keyword_analysis_generate_reload_ko', after_generate_args);
    });

    function displayKeywordDrawerAfterGenerateV2( forceDisplay = false ) {
        var page_analysis_status = $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis');

        if( $('#wtai-product-generate-completed').is(':visible') ){
            return;
        }

        if (page_analysis_status == '0' && ! forceDisplay ) {
            return;
        }

        if( $('#wtai-edit-post-id').length <= 0 ){
            return;
        }

        if( parseInt( $('#wtai-edit-post-id').val() ) <= 0 || $('#wtai-edit-post-id').val() == '' ){
            return;
        }

        var generate_after_ko_enabled = $('.wtai-keyword-auto-generate-cb').is(':checked');

        if( generate_after_ko_enabled == true ){

            var after_generate_args = {
                generate_error: singleGenerationErrorFields,
                from_generate_after_ko: true
            }

            $(document).trigger('wtai_after_keyword_analysis_generate_reload_ko', after_generate_args);
            
            return;
        }

        //console.log('generate_after_ko_enabled: ' + generate_after_ko_enabled);

        //console.log('display KO messageEntry', messageEntry);

        var post_id = $('#wtai-edit-post-id').val();

        var maxProgressBarCount = $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-max-progress');

        //displayImageLoaderProgressBar(true, WTAI_OBJ.displayKOResultLabel, true, maxProgressBarCount, 'done');

        var after_generate_args = {
            generate_error: singleGenerationErrorFields
        }

        $(document).trigger('wtai_after_keyword_analysis_generate', after_generate_args);
    }

    /*Preview Changes*/
    $(document).on('click.wtai', '.wtai-button-preview', function (e) {
        popupGenerateCompleted('hide');

        var href = $('.wtai-permalink-wrapper > a').attr('href');
        var delimeter = '?';
        if (href.indexOf('?') > -1) {
            delimeter = '&';
        }

        var product_url = $('.wtai-permalink-wrapper > a').attr('href') + delimeter + 'wtai-preview=true';

        window.open(product_url, '_blank');
        e.preventDefault();
    });

    function clearEditor(id, type) {
        tinymce.get(id).setContent('<span class="typing-cursor">&nbsp;</span>');

        if ($('#wtai-product-details-' + type).find('.wtai-generate-value-wrapper').find('.wtai-text-count-details').length > 0) {
            $('#wtai-product-details-' + type).find('.wtai-generate-value-wrapper').find('.wtai-text-count-details').remove();
        }

        var text_html = '';
        switch (type) {
            case 'product_description':
            case 'product_excerpt':

                text_html = '<span class="wtai-text-count-details"><span class="wtai-char-counting"><span class="word-count">' + WTAI_OBJ.words.replace('%words%', 0) + '</span></span>';
                break;
            default:

                text_html = '<span class="wtai-text-count-details"><span class="wtai-char-counting"><span class="wtai-char-count">' + WTAI_OBJ.char.replace('%char%', 0) + '</span> | <span class="word-count">' + WTAI_OBJ.words.replace('%words%', 0) + '</span></span></span>';
                break;
        }
        $('#wtai-product-details-' + type).find('.wtai-generate-value-wrapper').find('.wtai-api-data-' + type).after(text_html);

        //clear highlight
        removeHighlightkeywordsByField(id);
    }

    function typeWriter(id, text, i, speed, type) {
        return typeWriterBulk(id, text, i, speed, type);
    }

    function typeWriterBulk(id, text, i, speed, type) {
        var words = text.split(' ');
        var cursor = '<span class="typing-cursor">&nbsp;</span>';
        if (i < words.length) {
            var value = [];
            for (var ctr = 0; ctr < parseInt(i + 1); ctr++) {
                var space = '';
                if (ctr == words.length) {
                    space = '';
                    var cursor = '';
                } else {
                    space = ' ';

                }
                value.push(words[ctr] + space);
            }
            if (parseInt(i + 1) == words.length) {
                cursor = '';
                tinymce.get(id).getBody().classList.add('bgdone');
                setTimeout(function () {
                    tinymce.get(id).getBody().classList.remove('bgdone');
                }, 500);
            }
            var value_join = value.join(' ') + cursor;
            tinymce.get(id).setContent(value_join);
            typeCountMessage(type, tinymce.get(id).getContent({ format: 'text' }));

            updateHiddentext(id);

            var editor = tinymce.get(id);
            editor.contentWindow.scrollTo(0, editor.contentWindow.document.body.scrollHeight);
            i++;
            if ($('.wtai-bulk-process:not(.wtai-bulk-writing)').length == 0) {
                speed = 50;
            }
            setTimeout(typeWriterBulk, speed, id, text, i, speed, type);

        } else if (!$('#wtai-product-details-' + type).hasClass('wtai-bulk-complete')) {
            $('#wtai-product-details-' + type).removeClass('wtai-metabox-update');
            $('#wtai-product-details-' + type).removeClass('wtai-disabled-click');
            $('#wtai-product-details-' + type).addClass('wtai-bulk-complete');

            getKeywordOverallDensity();
        }
    }   

    function typeCountMessageAltImage(image_id, text) {
        var type = 'image_alt_text';
        var words_count = wtaiGetWordsArray(text);

        var textLength = 0;
        if (words_count.length > 0) {
            textLength = text.length;
        }

        var parent_elem = '.wtai-image-alt-metabox-' + image_id;

        if (textLength > WTAI_OBJ.text_limit[type]) {
            $(parent_elem).find('.wtai-generate-value-wrapper').find('.wtai-text-count-details').addClass('over_limit');
        } else {
            $(parent_elem).find('.wtai-generate-value-wrapper').find('.wtai-text-count-details').removeClass('over_limit');
        }

        $(parent_elem).find('.wtai-generate-value-wrapper').find('.wtai-char-count').html(WTAI_OBJ.char.replace('%char%', textLength + '/' + WTAI_OBJ.text_limit[type]));
        $(parent_elem).find('.wtai-generate-value-wrapper').find('.wtai-char-count').attr('data-count', textLength);

        $(parent_elem).find('.wtai-generate-value-wrapper').find('.word-count').html(WTAI_OBJ.words.replace('%words%', words_count.length));
        $(parent_elem).find('.wtai-generate-value-wrapper').find('.word-count').attr('data-count', words_count.length);
    }

    function typeCountMessage(type, text) {
        if (type == 'alt_image') {
            return;
        }

        var words_count = wtaiGetWordsArray(text);

        var textLength = 0;
        if (words_count.length > 0) {
            textLength = text.length;
        }

        switch (type) {
            case 'product_description':
            case 'product_excerpt':
                break;
            default:
                if (textLength > WTAI_OBJ.text_limit[type]) {
                    $('#wtai-product-details-' + type).find('.wtai-generate-value-wrapper').find('.wtai-text-count-details').addClass('over_limit');
                } else {
                    $('#wtai-product-details-' + type).find('.wtai-generate-value-wrapper').find('.wtai-text-count-details').removeClass('over_limit');
                }

                $('#wtai-product-details-' + type).find('.wtai-generate-value-wrapper').find('.wtai-char-count').html(WTAI_OBJ.char.replace('%char%', textLength + '/' + WTAI_OBJ.text_limit[type]));
                $('#wtai-product-details-' + type).find('.wtai-generate-value-wrapper').find('.wtai-char-count').attr('data-count', textLength);
                break;
        }

        $('#wtai-product-details-' + type).find('.wtai-generate-value-wrapper').find('.word-count').html(WTAI_OBJ.words.replace('%words%', words_count.length));
        $('#wtai-product-details-' + type).find('.wtai-generate-value-wrapper').find('.word-count').attr('data-count', words_count.length);
    }

    function putGridAutomatic(product_id, type, text, trim, not_generate) {
        if ($('#wtai-table-list-' + product_id).length > 0) {
            var prefix = '';
            if (not_generate) {
                prefix = '';
            } else {
                prefix = 'wtai_';
            }
            $('#wtai-table-list-' + product_id).find('.' + prefix + type).html(trim);
            $('#wtai-table-list-' + product_id).find('.' + prefix + type).attr('data-text', text);

            if ($('#wtai-table-list-' + product_id).find('.transfer_' + type).find('.transfer_feature').hasClass('wtai-disabled-button')) {
                $('#wtai-table-list-' + product_id).find('.transfer_' + type).find('.transfer_feature').removeClass('wtai-disabled-button');
                $('#wtai-table-list-' + product_id).find('.transfer_' + type).find('.transfer_feature').removeClass('enabled_button');
            }
        }
    }

    window.wtaiGetLinkPreview = function () {
        var product_url = $('.wtai-permalink-wrapper > a').attr('href');
        window.open(product_url, '_blank');
    };

    function checkChanges(checkType) {
        var number_of_changes_unsave = 0;
        $('#postbox-container-2').find('.wtai-metabox').each(
            function () {
                var parentdiv = $(this);
                var source_newvalue = parentdiv.find('.wtai-data-new-text').html();
                var source_newvalue_stripped = wtaiRemoveLastPipe(parentdiv.find('.wtai-data-new-text').text());
                var source_origvalue = parentdiv.find('.wtai-data-orig-text').html();

                var addChange = true;

                parentdiv.removeClass('wtai-has-unsaved-changes');

                if (addChange) {
                    if (source_origvalue === source_newvalue) {
                    } else {
                        if (source_newvalue_stripped != '') {
                            parentdiv.addClass('wtai-has-unsaved-changes');
                            number_of_changes_unsave++;
                        }
                    }
                }
            }
        );

        // Check if there are unsaved changes in alt images
        if ($('.wtai-product-alt-images-main-wrap .wtai-image-alt-metabox .wtai-checkboxes-alt').length) {
            $('.wtai-product-alt-images-main-wrap .wtai-image-alt-metabox').each(
                function () {
                    var parentdiv = $(this);
                    var source_newvalue = parentdiv.find('.wtai-data-new-text').html();
                    var source_newvalue_stripped = wtaiRemoveLastPipe(parentdiv.find('.wtai-data-new-text').html());
                    var source_origvalue = parentdiv.find('.wtai-data-orig-text').html();

                    var addChange = true;

                    if (addChange) {
                        if (source_origvalue === source_newvalue) {
                        } else {
                            if (source_newvalue_stripped != '') {
                                number_of_changes_unsave++;
                            }
                        }
                    }
                }
            );
        }

        return number_of_changes_unsave;
    }

    function updateHiddentext(id) {
        var content = tinymce.get(id).getContent({ format: 'raw' });

        $('#' + id).closest('.postbox').find('.wtai-hidden-text').remove();
        $('#' + id).closest('.postbox').append('<div class="wtai-hidden-text" style="display:none;"><div class="wtai-data-new-text" style="display:none;">' + content + '|</div><div class="wtai-data-orig-text" style="display:none;">' + content + '|</div></div>');

    }

    function updateHiddentextTexarea(id) {
        var content = $('#' + id).val();

        $('#' + id).closest('.wtai-image-alt-metabox').find('.wtai-hidden-text').remove();
        $('#' + id).closest('.wtai-image-alt-metabox').append('<div class="wtai-hidden-text" style="display:none;"><div class="wtai-data-new-text" style="display:none;">' + content + '|</div><div class="wtai-data-orig-text" style="display:none;">' + content + '|</div></div>');
    }

    function updateProductGridGenerateSave(id) {
        var pid = $('#wtai-edit-post-id').val();
        var content = wp.editor.getContent(id); // Visual tab is active;

        var content = wp.editor.getContent(id); // Assuming you have the correct ID
        var temporaryElement = document.createElement('div');
        temporaryElement.innerHTML = content;
        var textContent = temporaryElement.textContent || temporaryElement.innerText; // Extract text content without HTML tags
        var words = textContent.split(' '); // Split into individual words
        var first15Words = words.slice(0, 15); // Extract the first 15 words
        var shortenedParagraph = first15Words.join(' ') + '...'; // Join the words back into a shortened paragraph

        var type = id.replace('wtai-wp-field-input-', '');
        $('#wtai-table-list-' + pid).find('.column-wtai_' + type).html(shortenedParagraph);
        if (type != 'page_title') {
            $('#wtai-table-list-' + pid).find('.column-wtai_' + type).attr('data-text', content);
        }
    }

    function updateProductGridTransfer(type, content) {
        var pid = $('#wtai-edit-post-id').val();
        $('#wtai-table-list-' + pid).find('.column-' + type).html(content);
        if (type != 'page_title') {
            $('#wtai-table-list-' + pid).find('.column-' + type).attr('data-text', content);
        }
    }

    function productSingleDataResponse(response_data) {
        $('.wtai-keyword-optimization-keyword-selected-wrap .wtai-keyword-item').remove();

        if (response_data.result['preselected_keywords'].length) {
            var preselected_keyword_html = '';
            $.each(response_data.result['preselected_keywords'],
                function (index, value) {
                    preselected_keyword_html += '<div class="wtai-keyword-item wtai-keyword-preselected-item"><span class="wtai-keyword-item-name" >' + value + '</span><span class="wtai-keyword-item-close" ></span></div>';
                }
            );

            $('.wtai-keyword-optimization-keyword-selected-wrap').prepend(preselected_keyword_html);

            $(document).trigger('wtai_update_keyword_count');
        }

        if (response_data.result['keyword_search_intents'].length) {
            $('.wtai-single-keyword-item-search-intent-wrap .wtai-keyword-search-intent-option-item').removeClass('wtai-active');
            $('.wtai-single-keyword-item-search-intent-wrap .wtai-keyword-search-intent-option-item input[type="checkbox"]').prop('checked', false);

            $.each(response_data.result['keyword_search_intents'],
                function (index, value) {
                    //console.log('search intent value', value);
                    $('.wtai-single-keyword-item-search-intent-wrap .wtai-keyword-search-intent-option-item-' + value).addClass('wtai-active');
                    $('.wtai-single-keyword-item-search-intent-wrap .wtai-keyword-search-intent-option-item-' + value).find('input[type="checkbox"]').prop('checked', true);
                }
            );

            $(document).trigger('wtai_render_keyword_search_intent_tooltip');
        }

        $('.wtai-keyword-optimization-keyword-items-list-wrap').html('');
        if (response_data.result['optimized_keywords'].length) {
            var optimized_keyword_html = '';
            $.each(response_data.result['optimized_keywords'],
                function (index, value) {
                    optimized_keyword_html += '<div class="wtai-keyword-optimization-keyword-item" ><span class="wtai-keyword-optimization-keyword-item-text" >' + value + '</span> <span class="wtai-keyword-optimization-keyword-item-density">(0.00%)</span></div>';
                }
            );

            if (optimized_keyword_html != '') {
                $('.wtai-keyword-optimization-keyword-items-list-wrap').html(optimized_keyword_html);
            }
            else {
                $('.wtai-keyword-optimization-keyword-items-list-wrap').html('<div class="wtai-optimizing-keywords-no-data" >' + WTAI_OBJ.noKeywordsLabel + '</div>');
            }
        } else {
            $('.wtai-keyword-optimization-keyword-items-list-wrap').html('<div class="wtai-optimizing-keywords-no-data" >' + WTAI_OBJ.noKeywordsLabel + '</div>');
        }

        $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step1-active');
        $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step2-active');

        if (response_data.result['keyword_analysis_started'] == '1') {
            $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').hide();
            $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').show();
            $('.wtai-keyword-analysis-options-wrap').addClass('wtai-ko-step2-active');
        } else {
            $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').show();
            $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').hide();
            $('.wtai-keyword-analysis-options-wrap').addClass('wtai-ko-step1-active');
        }

        //Language and country.
        $('.wtai-keyword-optimization-info-item-country .wtai-keyword-optimization-info-item-value').html(response_data.result['country']);
        $('.wtai-keyword-optimization-info-item-language .wtai-keyword-optimization-info-item-value').html(response_data.result['language']);

        // Populate keyword drawer data.
        if (response_data.result['keyword_drawer_data'] != '') {
            var initialized_data = {
                results: response_data.result['keyword_drawer_data'], // Initialize as an empty array
                keyword_optimization_data: response_data.result['keyword_optimization_data'] // Initialize as an empty array
            };

            //console.log('initialized_data', initialized_data);

            var keyword_args = {
                data: initialized_data,
            }

            $(document).trigger('wtai_render_keyword_pipeline_drawer', keyword_args);
        }

        if (response_data.result['keyword_optimization_data'] != '') {
            var keyword_optimization_data = {
                results: response_data.result['keyword_optimization_data'], // Initialize as an empty array
                results_detailed: response_data.result['keyword_drawer_data'], // Initialize as an empty array
            };

            //console.log('keyword_optimization_data: ', keyword_optimization_data);

            var keyword_optimization_data_args = {
                data: keyword_optimization_data,
            }

            $(document).trigger('wtai_display_keyword_optimization_status', keyword_optimization_data_args);
        }

        if (response_data.result['automatically_generate_after_ko'] == '1') {
            $('.wtai-keyword-auto-generate-cb').prop('checked', true);
        } else {
            $('.wtai-keyword-auto-generate-cb').prop('checked', false);
        }

        // Render other info.
        if ($('.wtai-post-data').length > 0) {
            $('.wtai-post-data').each(function () {
                var postfield = $(this).data('postfield');
                var elementobject = $(this);

                switch (postfield) {
                    case 'suggested_audience':
                        renderSuggestedAudience(response_data.result['suggested_audience']);
                        break;
                    case 'wtai_highlight':
                        if (response_data.result[postfield]) {
                            elementobject.prop('checked', true);
                        } else {
                            elementobject.prop('checked', false);
                        }
                        elementobject.prop('disabled', false);
                        break;
                }
            });

            //get keyword overall density.
            getKeywordOverallDensity();
        }

        handleKeywordOptimizationActions(true);

        if (WTAI_OBJ.current_user_can_generate == '0') {
            $('.wtai-page-generate-all').addClass('disabled');
        }

        if( singleDataLoadedCounter >= 2 ){
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');

            singleDataLoadedCounter = 0;
        }
    }

    /*Post header*/
    $(document).on('click.wtai', '.wtai-edit-product-line .postbox-header .hndle', function (e) {
        if ($(e.target).closest('.wtai-premium-wrap').length || $(e.target).hasClass('wtai-premium-wrap')) {
            return;
        }

        $(this).parent().find('.toggle-indicator').trigger('click');
    });


    /*Highlights Keyword*/
    $(document).on('click.wtai', '#wtai-highlight', function () {
        if (this.checked) {
            highlight_keywords('true');
        } else {
            highlight_keywords('false');
        }
    });

    $(document).on('wtaGenerateTextStart.wtai', function (e, eventInfo) {
        e.stopImmediatePropagation();

        var elemId = eventInfo.elemId;

        tinymce.get(elemId).setContent('<span class="typing-cursor"></span>');
    });

    $(document).on('wtaGenerateTextProcessing.wtai', function (e, eventInfo) {
        e.stopImmediatePropagation();

        var elemId = eventInfo.elemId;
        var type = eventInfo.type;
        var textIndex = eventInfo.textIndex + 1;
        eventInfo.textIndex = textIndex;

        window.wtaStreamData[type] = eventInfo;

        if ($('.wtai-global-loader').hasClass('wtai-is-active') == false) {
            $('.wtai-global-loader').addClass('wtai-is-active');
        }

        if ($('.wtai-ai-logo').hasClass('wtai-hide') == false) {
            $('.wtai-ai-logo').addClass('wtai-hide');
        }

        typeCountMessage(type, tinymce.get(elemId).getContent({ format: 'text' }));
    });

    $(document).on('wtaGenerateTextStop.wtai', function (e, eventInfo) {
        e.stopImmediatePropagation();

        var elemId = eventInfo.elemId;
        var doingBulkGenerate = eventInfo.doingBulkGenerate;

        if (doingBulkGenerate) {
            $('#' + elemId).closest('.wtai-bulk-process').addClass('wtai-bulk-complete');
            $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-checkboxes').prop('disabled', false);
        }

        //lets make sure the cursor is not visible anymore
        var content = tinymce.get(elemId).getContent();
        if ($(content).find('.typing-cursor').length) {
            content = content.replace(/\s*<span class="typing-cursor">.*<\/span>/g, '');
            tinymce.get(elemId).setContent(content);
        }

        updateHiddentext(elemId);
    });

    $(document).on('wtaGenerateTextOthers.wtai', function (e, messageEntry) {
        e.stopImmediatePropagation();

        var post_id = $('#wtai-edit-post-id').val();

        var streamStop = messageEntry.encodedMsg.stop;
        var streamRecordId = messageEntry.encodedMsg.recordId;
        var streamFieldTypeID = messageEntry.encodedMsg.streamFieldTypeID;
        var streamIndex = messageEntry.encodedMsg.index;

        //console.log('streamStop', streamStop);
        
        if (post_id == streamRecordId) {
            $(document).trigger('wtai_keyword_analysis_disable_actions');

            //display blink cursor
            var elemID = 'wtai-wp-field-input-' + streamFieldTypeID;

            clearEditor(elemID, streamFieldTypeID);

            removeHighlightkeywordsByField(elemID);

            //disable generate button and display loader
            $('.wtai-page-generate-all').addClass('disabled');
            $('.wtai-page-generate-all').addClass('wtai-generating');
            $('.wtai-generate-cta-radio-wrap').addClass('wtai-generation-ongoing');
            show_ongoing_generation_tooltip('show');

            $('.wtai-generate-wrapper .toggle').addClass('disabled');
            $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');

            var data_object = $('#postbox-container-2').find('.wtai-metabox-' + streamFieldTypeID);

            data_object.addClass('wtai-disabled-click');
            data_object.addClass('wtai-bulk-process');
            data_object.addClass('wtai-metabox-update');

            data_object.find('.wtai-checkboxes').prop('disabled', true);

            $('.wtai-global-loader').addClass('wtai-is-active');
            $('.wtai-ai-logo').addClass('wtai-hide');

            if (streamStop == true) {
                $('.wtai-page-generate-all').removeClass('disabled');
                $('.wtai-page-generate-all').removeClass('wtai-generating');
                $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');
                show_ongoing_generation_tooltip('hide');

                $('.wtai-generate-wrapper .toggle').removeClass('disabled');

                data_object.removeClass('wtai-disabled-click');
                data_object.removeClass('wtai-bulk-process');
                data_object.removeClass('wtai-metabox-update');
                data_object.find('.wtai-generate-disable-overlay-wrap').removeClass('wtai-shown');

                data_object.find('.wtai-checkboxes').prop('disabled', false);

                $('.wtai-generate-text-single-' + streamFieldTypeID).attr('disabled', false);
                $('.wtai-generate-text-single-' + streamFieldTypeID).prop('disabled', false);

                //lets call the api to get the new value
                fetchFreshTextFromAPI(streamRecordId, streamFieldTypeID, true, 1, 0);
            }
        }
        else {
            if ($('#the-list #wtai-table-list-' + streamRecordId).length) {
                if (streamIndex > 0 && streamStop != true) {
                    $('#the-list #wtai-table-list-' + streamRecordId).addClass('wtai-processing');
                    $('#the-list #wtai-table-list-' + streamRecordId).find('.wtai-cwe-selected').prop('disabled', true);
                    $('#the-list #wtai-table-list-' + streamRecordId).find('.wtai-cwe-selected').prop('checked', false);
                    $('#the-list #wtai-table-list-' + streamRecordId).find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
                    $('#the-list #wtai-table-list-' + streamRecordId).find('.transfer_feature').addClass('wtai-disabled-button');

                    refresh_bulk_generate_credit_count();
                }

                if (streamStop == true) {
                    //this enables like magic :D
                    fetchFreshTextFromAPI(streamRecordId, streamFieldTypeID, false, 0, 1, 0);
                }
            }
        }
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

        if( requestStatus == 'Failed' || requestStatus == 'Cancelled' ) {
            // Loop queued ids and enable the table list item.
            $.each(queuedIds, function (index, productID) {
                if ($('#the-list #wtai-table-list-' + productID).length) {
                    var $tr = $('#wtai-table-list-' + productID);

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
            $.each(runningIds, function (index, productID) {
                if ($('#the-list #wtai-table-list-' + productID).length) {
                    var $tr = $('#wtai-table-list-' + productID);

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
            $.each(completedIds, function (index, productID) {
                if ($('#the-list #wtai-table-list-' + productID).length) {
                    if($('#the-list #wtai-table-list-' + productID).hasClass('wtai-bulk-processed') === false) {
                        // Indicate processing for this product
                        toProcessIds.push(productID);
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
                $.each(queuedIds, function (index, productID) {
                    if ($('#the-list #wtai-table-list-' + productID).length) {
                        if($('#the-list #wtai-table-list-' + productID).hasClass('wtai-bulk-processed') === false) {
                            // Indicate processing for this product
                            toProcessIds.push(productID);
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
                 $.each(runningIds, function (index, productID) {
                    if ($('#the-list #wtai-table-list-' + productID).length) {
                        if($('#the-list #wtai-table-list-' + productID).hasClass('wtai-bulk-processed') === false) {
                            // Indicate processing for this product
                            toProcessIds.push(productID);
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
        loadProductListCheckboxStates();
    });

    $(document).on('wtaEnableWTAList.wtai', function (e, messageEntry) {
        //console.log('wtaEnableWTAList', messageEntry);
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
                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('checked', false);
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
                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('checked', false);
                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
                    $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('wtai-disabled-button');
                }
            });
        }
    });

    $(document).on('wtaRefreshBulkLoader.wtai', function (e, messageEntry) {
        e.stopImmediatePropagation();

        refresh_loader_html( false );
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

    $(document).on('wtaStreamingConnected.wtai', function (e) {
        e.stopImmediatePropagation();

        // Clear top text status.
        $('.wtai-top-loader-current-status-txt').html('');

        loaderBulkLoaded(); // Check if there is a job upon connection.

        var is_doing_single_generate = false;
        if( $('#wtai-edit-post-id').length > 0 && $('#wtai-edit-post-id').val() != '' ){
            is_doing_single_generate = true;
        }

        if( is_doing_single_generate ){
            var singleGenerateRequestId = $('#wtai-single-generate-request-id').val();

            if( singleGenerateRequestId != '' ){
                maybe_reload_single_generate_ko_events();
            }

            if( $('.wtai-notice-status-refresh-inprogress').is(':visible') ){
                check_single_ko_only_status();
            }

            if( imageProcessAjaxArray.length > 0 ){
                maybe_reload_process_image_upload( true );
            }
        } 
    });

    $(document).on('wtaLoadBulktransferTempLoader.wtai', function (e, messageEntry) {
        e.stopImmediatePropagation();

        var total = parseInt( messageEntry.encodedMsg.total );
        var record_ids = messageEntry.encodedMsg.queuedIds;
        var user_email = messageEntry.encodedMsg.userName;

        loader_transfer_temp_container(total, record_ids, user_email);
    });

    function addHighlightKeywords() {
        $('#postbox-container-2').find('.wtai-metabox').each(function () {
            var editor = tinymce.get($(this).find('.wtai-columns-3').find('.wp_editor_trigger').attr('id'));
            if (editor) {
                addHighlightKeywordsbyFieldOnKeyup(editor.id);
            }
        });

        $('.wtai-image-alt-metabox').each(function () {
            addHighlightAltTextKeywordsbyFieldOnKeyup( $(this).find('.wtai-wp-editor-setup-alt') );
        });
    }


    function highlight_keywords(type) {
        if (type == 'true') {
            addHighlightKeywords();
            value = 1;
        } else {
            value = 0;
            removeHighlightkeywords();
        }

        var wtai_nonce = get_product_edit_nonce();
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_user_highlight_check',
                value: value,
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

    function getHighlightWrapForEditor(id) {
        return $('#' + id).closest('.postbox').find('.wtai-generate-textarea-highlight-wrap').first();
    }

    function getEditorIframe(editor) {
        if (!editor) {
            return $();
        }

        if (editor.iframeElement) {
            return $(editor.iframeElement);
        }

        var contentArea = editor.getContentAreaContainer ? editor.getContentAreaContainer() : null;
        if (!contentArea) {
            return $();
        }

        var contentAreaObject = $(contentArea);
        return contentAreaObject.is('iframe') ? contentAreaObject : contentAreaObject.find('iframe').first();
    }

	    var highlightOverlayUpdateTimers = {};

    function scheduleHighlightOverlayUpdate(id) {
        if (highlightOverlayUpdateTimers[id]) {
            clearTimeout(highlightOverlayUpdateTimers[id]);
        }

        highlightOverlayUpdateTimers[id] = setTimeout(function () {
            addHighlightKeywordsbyFieldOnKeyup(id);
            highlightOverlayUpdateTimers[id] = null;
        }, 120);
    }

    function syncHighlightOverlayLayout(id) {
        var editor = tinymce.get(id);
        var highlightWrap = getHighlightWrapForEditor(id);

        if (!editor || !highlightWrap.length) {
            return;
        }

        var iframe = getEditorIframe(editor);
        var textareaWrap = highlightWrap.closest('.wtai-generate-textarea-wrap');

        if (iframe.length && textareaWrap.length) {
            var iframeOffset = iframe.offset();
            var wrapOffset = textareaWrap.offset();

            if (iframeOffset && wrapOffset) {
                highlightWrap.css({
                    top: (iframeOffset.top - wrapOffset.top) + 'px',
                    left: (iframeOffset.left - wrapOffset.left) + 'px',
                    width: iframe.outerWidth() + 'px',
                    height: iframe.outerHeight() + 'px'
                });
            }
        }

	        try {
	            var editorBody = editor.getBody();
	            var editorWin = editor.getWin();
	            var bodyStyle = editorWin.getComputedStyle(editorBody);

	            highlightWrap.css({
	                paddingTop: 0,
	                paddingRight: 0,
	                paddingBottom: 0,
	                paddingLeft: 0,
	                fontFamily: bodyStyle.fontFamily,
	                fontSize: bodyStyle.fontSize,
	                fontWeight: bodyStyle.fontWeight,
	                lineHeight: bodyStyle.lineHeight,
	                letterSpacing: bodyStyle.letterSpacing,
	                textAlign: bodyStyle.textAlign,
	                direction: bodyStyle.direction
	            });
	        } catch (layoutError) {
	        }
	    }

	    function syncHighlightOverlayScroll(id) {
	        var editor = tinymce.get(id);
	        var highlightWrap = getHighlightWrapForEditor(id);

        if (!editor || !highlightWrap.length) {
            return;
        }

	        try {
	            var editorWin = editor.getWin();
	            var scrollLeft = editorWin.scrollX || editorWin.pageXOffset || 0;
	            var scrollTop = editorWin.scrollY || editorWin.pageYOffset || 0;
	            var overlayContent = highlightWrap.find('.wtai-highlight-overlay-content').first();

	            if (overlayContent.length) {
	                overlayContent.css('transform', 'translate(' + (scrollLeft * -1) + 'px, ' + (scrollTop * -1) + 'px)');
	            }
	        } catch (scrollError) {
	        }
	    }

    function clearHighlightOverlay(id) {
        var highlightWrap = getHighlightWrapForEditor(id);

        if (!highlightWrap.length) {
            return;
        }

        highlightWrap.html('');
        highlightWrap.removeClass('wtai-show-highlight');
        highlightWrap.removeClass('wtai-has-tinymce-scrollbar');
    }

    function escapeHighlightRegexTerm(term) {
        return term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function getHighlightRegexFromTerms(terms, type) {
        var cleanTerms = [];

        $.each(terms, function(index, term) {
            term = $.trim(term);
            if (term !== '') {
                cleanTerms.push(escapeHighlightRegexTerm(term));
            }
        });

        if (!cleanTerms.length) {
            return null;
        }

        cleanTerms.sort(function(a, b) {
            return b.length - a.length;
        });

	        try {
	            if (type === 'pronoun') {
	                return new RegExp("(^|[^\\p{L}\\p{N}_])(?:\\-*)(" + cleanTerms.join('|') + ")(?=$|[^\\p{L}\\p{N}_'-])", 'giu');
	            }

	            return new RegExp('(^|[^\\p{L}\\p{N}_])(' + cleanTerms.join('|') + ')(?=$|[^\\p{L}\\p{N}_\'-])', 'giu');
	        } catch (unicodeRegexError) {
	            if (type === 'pronoun') {
	                return new RegExp("(\\-*)\\b(" + cleanTerms.join('|') + ")\\b(?![\\w'-])", 'gi');
	            }

	            return new RegExp('(^|\\b)(' + cleanTerms.join('|') + ')(\\b|$)', 'gi');
	        }
    }

	    function getTextNodesForHighlight(rootNode) {
	        var textNodes = [];
	        var nodeFilter = rootNode.ownerDocument.defaultView.NodeFilter;
	        var walker = rootNode.ownerDocument.createTreeWalker(rootNode, nodeFilter.SHOW_TEXT, {
	            acceptNode: function(node) {
	                if (!node.nodeValue || !$.trim(node.nodeValue)) {
	                    return nodeFilter.FILTER_REJECT;
	                }

	                var parentElement = node.parentElement;
	                if (!parentElement || $(parentElement).closest('script, style, textarea').length) {
	                    return nodeFilter.FILTER_REJECT;
	                }

	                return nodeFilter.FILTER_ACCEPT;
	            }
	        });

        while (walker.nextNode()) {
            textNodes.push(walker.currentNode);
        }

	        return textNodes;
	    }

	    function isHighlightWordCharacter(character) {
	        if (!character) {
	            return false;
	        }

	        try {
	            return /[\p{L}\p{N}_]/u.test(character);
	        } catch (unicodeRegexError) {
	            return /[A-Za-z0-9_]/.test(character);
	        }
	    }

	    function hasExactPronounBoundaries(text, matchStart, matchEnd) {
	        var previousCharacter = matchStart > 0 ? text.charAt(matchStart - 1) : '';
	        var nextCharacter = matchEnd < text.length ? text.charAt(matchEnd) : '';

	        if (previousCharacter && isHighlightWordCharacter(previousCharacter)) {
	            return false;
	        }

	        if (nextCharacter && (isHighlightWordCharacter(nextCharacter) || nextCharacter === '\'' || nextCharacter === '-')) {
	            return false;
	        }

	        return true;
	    }

	    function collectHighlightRects(editor, regex, className) {
	        var rects = [];

        if (!regex) {
            return rects;
        }

        var editorBody = editor.getBody();
        var editorWin = editor.getWin();
        var editorDoc = editor.getDoc();
        var textNodes = getTextNodesForHighlight(editorBody);

        $.each(textNodes, function(index, textNode) {
            var text = textNode.nodeValue;
            var match;

            regex.lastIndex = 0;
            while ((match = regex.exec(text)) !== null) {
                var matchedText = match[2] || match[0];
	                var matchStart = match.index + match[0].indexOf(matchedText);
	                var matchEnd = matchStart + matchedText.length;

	                if (matchEnd <= matchStart || (className === 'wtai-highlight3' && !hasExactPronounBoundaries(text, matchStart, matchEnd))) {
	                    regex.lastIndex++;
	                    continue;
	                }

                try {
                    var range = editorDoc.createRange();
                    range.setStart(textNode, matchStart);
                    range.setEnd(textNode, matchEnd);

                    $.each(range.getClientRects(), function(rectIndex, rect) {
                        if (rect.width > 0 && rect.height > 0) {
                            rects.push({
                                className: className,
                                left: rect.left + (editorWin.scrollX || editorWin.pageXOffset || 0),
                                top: rect.top + (editorWin.scrollY || editorWin.pageYOffset || 0),
                                width: rect.width,
                                height: rect.height
                            });
                        }
                    });

	                    if (range.detach) {
	                        range.detach();
	                    }
                } catch (rangeError) {
                }

                if (match.index === regex.lastIndex) {
                    regex.lastIndex++;
                }
            }
        });

        return rects;
    }

    function renderHighlightRectOverlay(id, keywords, pronouns) {
        var highlightWrap = getHighlightWrapForEditor(id);
        var editor = tinymce.get(id);

        if (!highlightWrap.length || !editor) {
            return;
        }

        var keywordRegex = getHighlightRegexFromTerms(keywords, 'keyword');
        var pronounRegex = getHighlightRegexFromTerms(pronouns, 'pronoun');
        var highlightRects = [];

        highlightRects = highlightRects.concat(collectHighlightRects(editor, keywordRegex, 'wtai-highlight'));
        highlightRects = highlightRects.concat(collectHighlightRects(editor, pronounRegex, 'wtai-highlight3'));

        if (!highlightRects.length) {
            clearHighlightOverlay(id);
            return;
        }

        var editorBody = editor.getBody();
        var overlayHtml = '<div class="wtai-highlight-overlay-content" style="min-width:' + editorBody.scrollWidth + 'px;min-height:' + editorBody.scrollHeight + 'px;">';

        $.each(highlightRects, function(index, rect) {
            overlayHtml += '<span class="wtai-highlight-rect ' + rect.className + '" style="left:' + rect.left + 'px;top:' + rect.top + 'px;width:' + rect.width + 'px;height:' + rect.height + 'px;"></span>';
        });

        overlayHtml += '</div>';

        highlightWrap.html(overlayHtml);
        highlightWrap.addClass('wtai-show-highlight');

        syncHighlightOverlayLayout(id);
        syncHighlightOverlayScroll(id);

        var iframe = getEditorIframe(editor);
        if (iframe.length && iframe[0].contentDocument && iframe[0].contentDocument.documentElement) {
            if (iframe[0].contentDocument.documentElement.scrollHeight > iframe.innerHeight()) {
                highlightWrap.addClass('wtai-has-tinymce-scrollbar');
            } else {
                highlightWrap.removeClass('wtai-has-tinymce-scrollbar');
            }
        }
    }

	    function addHighlightKeywordsbyFieldOnKeyup(id) {
	        var postbox = $('#' + id).closest('.postbox');
	        if (postbox.find('.wtai-generate-textarea-highlight-wrap').length) {
	            if (postbox.hasClass('wtai-disabled-click')) {
	                if (postbox.hasClass('wtai-loading-metabox') || postbox.hasClass('wtai-bulk-process')) {
	                    clearHighlightOverlay(id);
	                }

	                return;
	            }

            if (tinymce.get(id) == null) {
                clearHighlightOverlay(id);
                return;
            }

	            var last_keyword_optimization_status = $('.wtai-last-keyword-optimization-status-txt').val();

	            var keywords = [];
            // Check if there are existing optimizingKeywords or analysis has been done before.
            var optimizingKeywords = [];
            $('.wtai-keyword-optimization-keyword-items-list-wrap .wtai-keyword-optimization-keyword-item').each(function () {
                optimizingKeywords.push($(this).find('.wtai-keyword-optimization-keyword-item-text').text().trim());
            });

            if (last_keyword_optimization_status == 'Completed' ) {
                if( optimizingKeywords.length > 0 ){
                    keywords = optimizingKeywords;
                }                
            } else {
                // Get manual keywords.
                $('.wtai-keyword-optimization-keyword-selected-wrap').find('.wtai-keyword-item').each(function () {
                    keywords.push($(this).find('.wtai-keyword-item-name').text());
                });
            }

            //console.log(' highlighted keywords > ' + last_keyword_optimization_status, keywords);

            var pronouns = [];
            if (WTAI_OBJ.formalLanguageSupport == '1' && $('.wtai-highlight-incorrect-pronouns-cb').length && $('.wtai-highlight-incorrect-pronouns-cb').is(':checked')) {
                var pronounType = 'Informal';
                if (is_formal_tone_selected()) {
                    pronounType = 'Formal';
                }

                pronouns = get_pronouns_per_type(pronounType);
            }

	            if (keywords.length || pronouns.length) {
	                renderHighlightRectOverlay(id, keywords, pronouns);
	            } else {
	                clearHighlightOverlay(id);
	            }
        }
        else {
            clearHighlightOverlay(id);
        }
    }

    function addHighlightAltTextKeywordsbyFieldOnKeyup(elem) {
        var parent = $(elem).closest('.wtai-generate-textarea-wrap');

        var last_keyword_optimization_status = $('.wtai-last-keyword-optimization-status-txt').val();

        var content = elem.val();

        var keywords = [];
        // Check if there are existing optimizingKeywords or analysis has been done before.
        var optimizingKeywords = [];
        $('.wtai-keyword-optimization-keyword-items-list-wrap .wtai-keyword-optimization-keyword-item').each(function () {
            optimizingKeywords.push($(this).find('.wtai-keyword-optimization-keyword-item-text').text().trim());
        });

        if (last_keyword_optimization_status == 'Completed' ) {
            if( optimizingKeywords.length > 0 ){
                keywords = optimizingKeywords;
            }                
        } else {
            // Get manual keywords.
            $('.wtai-keyword-optimization-keyword-selected-wrap').find('.wtai-keyword-item').each(function () {
                keywords.push($(this).find('.wtai-keyword-item-name').text());
            });
        }

        //console.log(' highlighted keywords > ' + last_keyword_optimization_status, keywords);

        var pronouns = [];
        if (WTAI_OBJ.formalLanguageSupport == '1' && $('.wtai-highlight-incorrect-pronouns-cb').length && $('.wtai-highlight-incorrect-pronouns-cb').is(':checked')) {
            var pronounType = 'Informal';
            if (is_formal_tone_selected()) {
                pronounType = 'Formal';
            }

            pronouns = get_pronouns_per_type(pronounType);
        }

        var hasHighlight = false;
        if (keywords.length) {
            try {
                var keywordRegex = getHighlightRegexFromTerms(keywords, 'keyword');

                if (keywordRegex) {
                    content = content.replace(keywordRegex, function (match, boundary, keyword) {
                        return boundary + '<span class="wtai-highlight">' + keyword + '</span>';
                    });

                    hasHighlight = true;
                }
            }
            catch (keywordError) {

            }
        }

        //informal and formal pronouns
        if (pronouns.length) {
            try {
                var pronounsRegex = getHighlightRegexFromTerms(pronouns, 'pronoun');

                if (pronounsRegex) {
                    content = content.replace(pronounsRegex, function (match, boundary, pronoun) {
                        var offset = arguments[arguments.length - 2];
                        var sourceText = arguments[arguments.length - 1];
                        var pronounStart = offset + match.indexOf(pronoun);
                        var pronounEnd = pronounStart + pronoun.length;

                        if (!hasExactPronounBoundaries(sourceText, pronounStart, pronounEnd)) {
                            return match;
                        }

                        return boundary + '<span class="wtai-highlight3">' + pronoun + '</span>';
                    });

                    hasHighlight = true;
                }
            }
            catch (keywordError) {

            }
        }

        parent.find('.wtai-highlight-alt-wrap').html(content);
    }

    function isValidKeywordMatch(matchingWord, keywords) {
        matchingWord = matchingWord.toLowerCase();

        var validPunctuations = ['.', ',', '?', '!', ':', ';', '\'s'];
        var validMatches = [];
        // loop through valid punctuations
        for (i = 0; i < validPunctuations.length; i++) {
            var punctuation = validPunctuations[0];
            validMatches.push(matchingWord + '' + punctuation);
        }

        var isMatch = false;
        if (keywords.includes(matchingWord)) {
            isMatch = true;
        }
        else {
            for (x = 0; x < validMatches.length; x++) {
                var validMatch = validMatches[x];
                if (matchingWord == validMatch) {
                    isMatch = true;
                    break;
                }
            }
        }

        return isMatch;
    }

    // Event to remove highlight keywords
    $(document).on('wtai_remove_highlight_keywords.wtai', function (e) {
        e.stopImmediatePropagation();

        removeHighlightkeywords();
    });

    function removeHighlightkeywords() {
        $('#postbox-container-2').find('.wtai-metabox').each(function () {
            var parentdiv = $(this);
            var id = parentdiv.find('.wtai-columns-3').find('.wp_editor_trigger').attr('id');

            var editor = tinymce.get(id);
            if (editor) {
                clearHighlightOverlay(id);
            }
        });
    }

    function removeHighlightkeywordsByField(id) {
        var editor = tinymce.get(id);
        if (editor) {
            clearHighlightOverlay(id);
        }
    }

    function getKeywordOverallDensity() {
        $(document).trigger('wtai_get_keyword_overall_density');
    }

    var numAjaxRequests = 0;
    // show loader when an AJAX request is made
    $(document).on('ajaxSend', function (event, xhr, settings) {
        var settingsdata = settings.data;
        var addCount = true;
        if (/wtai_get_grid_api_text_values/i.test(settingsdata)) {
            addCount = false;
        }

        if (/heartbeat/i.test(settingsdata)) {
            addCount = false;
        }

        if (addCount) {
            numAjaxRequests++;
        }
    });

    function reset_elements_prev_next() {
        $('#wtai-restore-global-setting-completed').hide();

        $('.wtai-review-check').prop('checked', false);
        $('.target-keywords-header-left-wrapper .wtai-keyword-count').text('0');

        $('.wtai-semantic-keywords-wrapper-list .wtai-header-label.wtai-post-data-json').html('');

        $('.wtai-semantic-keywords-wrapper-list .wtai-product-title-semantic-list').html('');
        $('.wtai-data-semantic-keywords-wrapper-list-wrapper.wtai-post-data .wtai-semantic-keywords-wrapper-list').html('');
        $('.wtai-data-semantic-keywords-wrapper-list-wrapper.wtai-post-data .wtai-semantic-keywords-wrapper-list').html('');

        $('.wtai-col-left-wrapper  .wtai-target-wtai-keywords-list-wrapper').html('');
        $('#misc-publishing-actions .curtime.misc-pub-curtime #timestamp b').html('');
        $('#misc-publishing-actions .misc-pub-post-status #post-status-display').html('');
        $('#misc-publishing-actions .misc-pub-visibility #post-visibility-display').html('');
        $('.wtai-header-title .wtai-product-sku').html('');
        $('.wtai-header-title .wtai-product-short-title').val('');
        $('.wtai-custom-style-ref-prod').prop('checked', false);
        $('.wtai-tone-and-styles-select .wtai-button-label').removeClass('disabled');
        $('.wtai-custom-style-ref-prod-sel').addClass('disabled');

        $('.wtai-char-count').each(function () {
            $(this).html(WTAI_OBJ.char.replace('%char%', 0));
        });
        $('.word-count').each(function () {
            $(this).html(WTAI_OBJ.words.replace('%words%', 0));
        });
        $('.wtai-text-count-details').each(function () {
            $(this).removeClass('over_limit');
        });

        removeHighlightkeywords();

        $('#postbox-container-2').find('.wtai-metabox').each(function () {
            var editor = tinymce.get($(this).find('.wtai-columns-3').find('.wp_editor_trigger').attr('id'));
            editor.setContent('');

            var current_value = $(this).find('.wtai-text-message');
            current_value.text('');
        });
    }

    /*Tooltiptext*/
    $(document).on('click.wtai', '.wtai-tooltip', function () {
        if ($(this).hasClass('wtai-column-keyword-name-tooltip')) {
            $('.wtai-keyword-serp-wrap.wtai-tooltiptext .wtai-keyword-serp-content-wrap').animate({ scrollTop: 0 }, '0');
        }

        $('.wtai-tooltip').not(this).removeClass('hover');
        $(this).toggleClass('hover');

        if ($(this).hasClass('wtai-column-keyword-name-tooltip') && $(this).hasClass('hover')) {
            $('.wtai-keyword table.wtai-keyword-table').addClass('force-not-sticky');
        }
        else {
            $('.wtai-keyword table.wtai-keyword-table').removeClass('force-not-sticky');
        }
    });    

    function fetchFreshTextFromAPI(product_id, type = '', reloadstats = false, clearQueue = 0, bulk = 0, bulkRemoveDisable = 1, refresh_credits = 0, displayCompletedPopup = false, is_failed = false) {
        var renderType = '';
        if (type != '' && bulk == 0) {
            //force the box to load
            $('.wtai-metabox-' + type).addClass('wtai-loading-metabox');

            renderType = type;
        }

        if ($('body.wtai-open-single-slider').length && $('#wtai-edit-post-id').length) {
            var current_post_id = $('#wtai-edit-post-id').val();
            if (parseInt(current_post_id) != product_id) {
                $('.wtai-global-loader').removeClass('wtai-is-active');
                return;
            }
        }

        //if( bulk == 1 && fetchFreshTextFromAPIAJAX != null ){
        if( fetchFreshTextFromAPIAJAX != null ){
            fetchFreshTextFromAPIAJAX.abort();
        }

        var wtai_nonce = get_product_edit_nonce();

        fetchFreshTextFromAPIAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_single_product_data_text',
                product_id: product_id,
                clearQueue: clearQueue,
                bulkQueue: bulk,
                refresh_credits: refresh_credits,
                wtai_nonce: wtai_nonce,
                _timestamp: Date.now() // Cache buster
            },
            cache: false, // Disable jQuery caching
            success: function (res) {
                if (res.success != '1' && res.message) {
                    if ($('.wtai-edit-product-line').find('#message').length > 0) {
                        $('.wtai-edit-product-line').find('#message').remove();
                    }

                    //display general error message during generation
                    $('<div id="message" class="wtai-nonce-error error notice wtai-notice is-dismissible"><p>' + res.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                }
                else {                  

                    applyFeedbackValues(product_id, 'product', res);

                    if (res.result['available_credit_label'] != '') {
                        $('.wtai-credit-available-wrap .wtai-credit-available').html(res.result['available_credit_label']);
                    }

                    if (bulk == 0) {
                        $('.wtai-loading-metabox').find('.wtai-generate-text').each(function () {
                            var data_object = $(this).closest('.wtai-loading-metabox');
                            var type = $(this).data('type');

                            var doRender = true;
                            if (renderType != '' && renderType != type) {
                                doRender = false;
                            }

                            if( data_object.length > 0 ){
                                doRender = true;
                            }

                            //console.log('do render: ' + doRender + ' > ' + type);

                            if (doRender) {
                                $('#wtai-product-details-' + type).find('.wtai-generate-textarea-wrap .mce-edit-area').addClass('generated');

                                if (data_object.find('.wtai-api-data-' + type).find('.wtai-text-count-details').length > 0) {
                                    data_object.find('.wtai-api-data-' + type).find('.wtai-text-count-details').remove();
                                }

                                if (data_object.find('.wtai-api-data-' + type + '_value').parent().find('.wtai-text-count-details').length > 0) {
                                    data_object.find('.wtai-api-data-' + type + '_value').parent().find('.wtai-text-count-details').remove();
                                }
                                var texthtml = '';
                                var overlimithtml = '';
                                var textvaluehtml = '';
                                var overlimitvaluehtml = '';
                                var generatedText = '';
                                var wpGeneratedText = '';
                                var id = '';
                                var editorTinyMCEGeneratedText = '';

                                switch (type) {
                                    case 'product_description':
                                    case 'product_excerpt':
                                        id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');

                                        if (tinymce.get(id)) {
                                            let editorHtml = res.result[type];
                                            editorHtml = wtaiNormalizeLiteralCodeSingleLine(editorHtml);
                                            tinymce.get(id).setContent(editorHtml);

                                            editorTinyMCEGeneratedText = tinymce.get(id).getContent({ format: 'text' });
                                        }
                                        generatedText = res.result[type];
                                        wpGeneratedText = res.result[type + '_value'];

                                        updateProductGridGenerateSave(id);
                                        updateHiddentext(id);
                                        break;
                                    default:
                                        id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');

                                        if (tinymce.get(id)) {
                                            tinymce.get(id).setContent(res.result[type]);

                                            editorTinyMCEGeneratedText = tinymce.get(id).getContent({ format: 'text' });

                                            generatedText = res.result[type];
                                            generatedText = wtaiRemoveLastBr(generatedText);

                                            //wpGeneratedText = res.result[type+'_value'].replace(/\n/g, '<br>');
                                            wpGeneratedText = res.result[type + '_value'];
                                            wpGeneratedText = wtaiRemoveLastBr(wpGeneratedText);

                                            updateHiddentext(id);

                                            data_object.find('.wtai-api-data-' + type).prop('disabled', false);
                                            var count = res.result[type + '_string_count'] + '/' + WTAI_OBJ.text_limit[type];
                                            count = '<span class="wtai-char-count">' + WTAI_OBJ.char.replace('%char%', count) + '</span>';
                                            texthtml = texthtml + count + ' | ';
                                            if (parseInt(res.result[type + '_string_count']) > parseInt(WTAI_OBJ.text_limit[type])) {
                                                overlimithtml = 'over_limit';
                                            }
                                            var count = res.result[type + '_value_string_count'] + '/' + WTAI_OBJ.text_limit[type];
                                            count = '<span class="wtai-char-count">' + WTAI_OBJ.char.replace('%char%', count) + '</span>';
                                            textvaluehtml = textvaluehtml + count + ' | ';
                                            if (parseInt(res.result[type + '_value_string_count']) > parseInt(WTAI_OBJ.text_limit[type])) {
                                                overlimitvaluehtml = 'over_limit';
                                            }
                                        }

                                        break;
                                }

                                var words = res.result[type + '_words_count'];
                                words = '<span class="word-count">' + WTAI_OBJ.words.replace('%words%', words) + '</span>';
                                texthtml = texthtml + words;

                                if (data_object.find('.wtai-text-count-details').length <= 0) {
                                    data_object.find('.wtai-api-data-' + type).after('<span class="wtai-text-count-details ' + overlimithtml + '"><span class="wtai-char-counting">' + texthtml + '</span></span>');
                                } else {
                                    data_object.find('.wtai-api-data-' + type).parent().find('.wtai-text-count-detailsg').addClass(overlimithtml);
                                    data_object.find('.wtai-api-data-' + type).parent().find('.wtai-char-counting').html(texthtml);

                                }

                                //console.log('generated text ' + type + ' > ' + editorTinyMCEGeneratedText);
                                typeCountMessage(type, editorTinyMCEGeneratedText);


                                var words = res.result[type + '_value_words_count'];
                                words = '<span class="word-count">' + WTAI_OBJ.words.replace('%words%', words) + '</span>';
                                textvaluehtml = textvaluehtml + words;

                                if (!data_object.find('.wtai-api-data-' + type + '_value').parent().find('.wtai-text-count-details')) {

                                    data_object.find('.wtai-api-data-' + type + '_value').parent().append('<span class="wtai-text-count-details ' + overlimitvaluehtml + '"><span class="wtai-char-counting">' + textvaluehtml + '</span></span>');

                                }

                                data_object.find('.wtai-api-data-' + type + '_id').val(res.result[type + '_id']);
                                data_object.find('.wtai-api-data-' + type + '_value').html(wpGeneratedText);

                                data_object.removeClass('wtai-disabled-click');
                                data_object.removeClass('wtai-loading-metabox');

                                if (tinymce.get(id)) {
                                    addHighlightKeywordsbyFieldOnKeyup(id);
                                    var editor = tinymce.get(id);

                                    setTimeout(function () {
                                        editor.contentWindow.scrollTo(0, 0);
                                    }, 200);
                                }

                                var last_activity = res.result[type + '_last_activity'];
                                data_object.find('.wtai-transferred-status-label').hide();
                                data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                                data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-has-data-to-transfer');

                                //handle for transfer button
                                if (generatedText.trim() != '') {
                                    if (last_activity != 'transfer') {
                                        if (last_activity != '') {
                                            data_object.find('.wtai-transferred-status-label').show();
                                            data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                            data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');
                                        }
                                        else {
                                            if (wpGeneratedText.trim() !== generatedText.trim()) {
                                                data_object.find('.wtai-transferred-status-label').show();
                                                data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                                data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');
                                            }
                                        }
                                    }
                                    else {
                                        if (wpGeneratedText.trim() == '') {
                                            data_object.find('.wtai-transferred-status-label').show();
                                            data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                            data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');
                                        }
                                    }
                                }

                                var keywords = res.result[type + '_keywords'];

                                $(document).trigger('wtai_keyword_analysis_update_status', {
                                    keywords: keywords,
                                    type: type,
                                    record_id: product_id,
                                    record_type: 'product'
                                });
                            }
                        });

                        if( $('.wtai-loading-metabox').length <= 0 ){
                            $(document).trigger('wtai_keyword_analysis_enable_actions');
                        }

                        updateToolTipForTransferSingleButton(1);
                        bulk_transfer_button_behavior(); //state for transfer bulk button single

                        if (reloadstats) {
                            getKeywordOverallDensity();
                            maybeDisableBulkButtons();
                        }
                    }
                    else {
                        var post_ids = [product_id];

                        if (bulkRemoveDisable == 1 || $('#wtai-table-list-' + product_id).length > 0) {
                            $('#wtai-table-list-' + product_id).removeClass('wtai-processing');

                            setTimeout(function () {
                                $.each(post_ids, function (index, post_id) {
                                    $('.toplevel_page_write-text-ai')
                                        .find('#wtai-table-list-' + post_id)
                                        .find('.wtai-cwe-selected')
                                        .prop('disabled', false);
                                });
                            }, 300);
                        }

                        if (bulkRemoveDisable == 1) {
                            $('#wtai-table-list-' + product_id).find('button.transfer_feature').removeClass('wtai-disabled-button');
                        }
                    }

                    //render data
                    var fields = ['page_title', 'page_description', 'product_description', 'product_excerpt', 'open_graph'];
                    $.each(fields,
                        function (index, fieldName) {
                            if ($('#wtai-table-list-' + product_id).length) {
                                var field_value_full = res.result[fieldName];
                                var field_value = res.result[fieldName + '_trimmed'];
                                if( field_value.trim() == '' ){
                                    field_value = '&nbsp;';
                                }

                                $('#wtai-table-list-' + product_id).find('.column-wtai_' + fieldName).attr('data-text', field_value_full);
                                $('#wtai-table-list-' + product_id).find('.column-wtai_' + fieldName).html(field_value);

                                add_hover_preview_tooltip_in_grid(field_value, 'column-wtai_' + fieldName, product_id);
                            }
                        }
                    );

                    //autoupdate grid from edit generate
                    $('#wtai-table-list-' + product_id).find('.column-wtai_generate_date').html(res.result['generate_date']);

                    if( parseInt( refresh_credits ) == 1 ){
                        var is_premium = res.result['is_premium'];
                        
                        handle_single_product_edit_state(is_premium);
                        handle_density_premium_state(is_premium);
                    }
                }

                if( displayCompletedPopup == true ){
                    $(document).trigger('wtai_keyword_analysis_enable_actions');

                    displayImageLoaderProgressBar(false, '');                    

                    // Enable CTAs.
                    $('.wtai-page-generate-all').removeClass('wtai-generating');
                    $('.wtai-page-generate-all').removeClass('wtai-force-disabled');
                    $('.wtai-view-current-pipeline-btn').removeClass('wtai-force-disabled');
                    $('.wtai-restart-keyword-analysis-btn').removeClass('wtai-force-disabled');
                    $('.wtai-bulk-button-text').removeClass('wtai-force-disabled');
                    $('.wtai-bulk-button-text').removeClass('disabled');
                    $('.wtai-bulk-button-text').removeClass('wtai-disabled-during-generation');
                    $('.wtai-single-transfer-btn').removeClass('wtai-force-disabled');
                    $('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                    $('.wtai-keyword-optimization-start-analysis-btn').removeClass('wtai-force-disabled');

                    $('.wtai-global-loader').removeClass('wtai-is-active');
                    $('.wtai-ai-logo').removeClass('wtai-hide');
                    $('.wtai-top-loader-current-status-txt').html('');  

                    var singleGenerateRequestId = $('#wtai-single-generate-request-id').val();

                    if( singleGenerateRequestId != '' ){
                        popupGenerateCompleted('show', singleGenerationErrorFields);
                    }

                    singleGenerationErrorFields = [];
                }

                fetchFreshTextFromAPIAJAX = null;

                if( is_failed ){
                    $('.wtai-global-loader').removeClass('wtai-is-active');
                    $('.wtai-ai-logo').removeClass('wtai-hide');
                    $('.wtai-top-loader-current-status-txt').html(''); 
                }
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    function maybeDisableBulkButtons() {
        var hasSelected = false;
        $('.postbox-container .wtai-checkboxes').each(function () {
            if ($(this).is(':checked')) {
                hasSelected = true;
            }
        });

        if ($('.wtai-image-alt-metabox .wtai-checkboxes-alt:checked').length) {
            hasSelected = true;
        }

        $('.wtai-keyword-auto-generate-cb').prop('disabled', false);
        $('.wtai-keyword-auto-generate-label').removeClass('wtai-disabled');
        
        if (hasSelected == false) {
            $('.wtai-page-generate-all').removeClass('wtai-generating');
            $('.wtai-page-generate-all').addClass('disabled');

            $('.wtai-generate-wrapper .toggle').addClass('disabled');
            $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');

            //remove bulk related classes
            $('.wtai-metabox').removeClass('wtai-bulk-complete');
            $('.wtai-metabox').removeClass('wtai-bulk-writing');
            $('.wtai-metabox').removeClass('wtai-bulk-process');

            update_product_select_all_checkbox_state();

            $('.wtai-keyword-auto-generate-cb').prop('disabled', true);
            $('.wtai-keyword-auto-generate-label').addClass('wtai-disabled');
        }
    }

    var recordGeneratePreselectedAJAX = null;
    $(document).on('change.wtai', '.wtai-metabox .postbox-header .wtai-checkboxes', function () {
        record_preselected_field_types();
    });

    function record_preselected_field_types() {
        var selectedTypes = [];
        get_selectable_product_metabox_checkboxes().each(function () {
            var cb = $(this);
            var type = cb.attr('data-type');

            if (cb.is(':checked')) {
                selectedTypes.push(type);
            }
        });

        if ($('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes:checked').length > 0) {
            selectedTypes.push('image_alt_text');
        }

        var product_id = $('#wtai-edit-post-id').val();

        // Get all selected image ids for this product
        var selectedImageIds = [];
        $('#postbox-container-2').find('.wtai-image-alt-metabox .wtai-checkboxes-alt').each(function () {
            var cb = $(this);

            if (cb.is(':checked')) {
                selectedImageIds.push($(this).val());
            }
        });

        update_product_select_all_checkbox_state();
        
        rewrite_toggle_credit_behavior();
        bulk_transfer_button_behavior();

        var wtai_nonce = get_product_edit_nonce();

        //mayb record selected types
        var data = {
            action: 'wtai_record_generate_preselected_types',
            selectedTypes: selectedTypes.join(','),
            product_id: product_id,
            selectedImageIds: selectedImageIds.join(','),
            wtai_nonce: wtai_nonce
        };

        if (recordGeneratePreselectedAJAX !== null) {
            recordGeneratePreselectedAJAX.abort();
        }

        recordGeneratePreselectedAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data,
            success: function () {
                recordGeneratePreselectedAJAX = null;
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    $(document).on('change.wtai', '#wtai-comparison-cb', function () {
        var tooltipElements = $('.tooltip_hover.tooltipstered');
        if (this.checked) {
            value = 1;
            tooltipElements.each(function () {
                $(this).tooltipster('enable');
            });
        } else {
            value = 0;
            tooltipElements.each(function () {
                $(this).tooltipster('disable');
            });
        }

        var wtai_nonce = get_product_bulk_nonce();
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_comparison_user_check',
                value: value,
                wtai_nonce: wtai_nonce,
            },
            success: function () {
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    });

    tooltipster_callback();
    function tooltipster_callback() {
        var tooltipElements = $('.tooltip_hover.tooltipstered');

        if ($('#wtai-comparison-cb').prop('checked')) {
            tooltipElements.each(function () {
                $(this).tooltipster('enable');
            });
        } else {
            tooltipElements.each(function () {
                $(this).tooltipster('disable');
            });
        }
    }

    $(document).on('click.wtai', '.wtai-btn-test-reload-loader', function () {
        //console.log('test reload loader');
        $('.bulkactions .action').addClass('disabled');
        refresh_loader_html();
    });

    function refresh_loader_html( hide_sub_text = true ) {
        var show_hidden = 'yes';
        if ($('.wtai-loading-estimate-time-container-others.hidden').length > 0) {
            show_hidden = 'no';
        } 

        // Temporarily disable the select for a brief moment
        $('.wtai-bulk-action-option-wrap').addClass('wtai-preloading-element');

        var wtai_nonce = get_product_bulk_nonce();

        var data = {
            action: 'wtai_reload_loader_data',
            show_hidden: show_hidden,
            wtai_nonce: wtai_nonce,
            record_type: 'product',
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
            url: WTAI_OBJ.ajax_url,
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
                        $.each(all_running_ids, function (index, productID) {
                            if ($('#the-list #wtai-table-list-' + productID).length) {
                                $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                                $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                                $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
                                $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('wtai-disabled-button');
                            }
                        });
                    }

                    var ko_pending_ids = data.ko_pending_ids;
                    if ( ko_pending_ids.length > 0 ) {
                        $.each(ko_pending_ids, function (index, record_id) {
                            if ($('.wtai-list-table tbody tr#wtai-table-list-' + record_id).length > 0) {
                                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).addClass('wtai-ko-processing');
                                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).find('.wtai-cwe-selected').prop('disabled', true);
                                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).find('.wtai_title > a.wtai-cwe-action-title').addClass('disabled_on_edit_button');
                                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').text(WTAI_OBJ.gridKOOngoingPendingLabel);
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
                            var transferWrapper = $('.wtai-loading-estimate-time-container-transfer[data-user-email="' + WTAI_OBJ.userEmail + '"]');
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
                    sync_grid_title_disabled_state();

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
                loadProductListCheckboxStates();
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

    $(document).on('click.wtai', '.wtai-loading-actions-show-hide-cta', function (e) {
        e.preventDefault();

        // Check the proper label for the minified version and class.
        // Get number of jobs.
        var jobsCount = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container').length;
        var completedJobCount = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container.wtai-done').length;
        
        if( jobsCount == completedJobCount ){
            $('.wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_OBJ.bulkGeneratempDoneText);
            $('.wtai-bulk-minimized-label').removeClass('wtai-ongoing').addClass('wtai-done');
        } else {
            $('.wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_OBJ.bulkGeneratempOngoingText);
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

    if ($('.wtai-table-list-wrapper').length > 0 || $('.wtai-table-list-wrapper').is(':visible')) {
        $('body').addClass('wtai-page-list');
    }

    var winH = $(window).height();
    var winW = $(window).width();
    var targetElement = $('#wtai-start-sticky').length > 0 ? ( $('#wtai-start-sticky').position().top + 32 ) : 0;
    if (winW >= 1200) {
        var stickyHeight = winH - targetElement;
        if ($('.wtai-footer-wrap').length) {
            var stickyFooterHeight = $('.wtai-footer-wrap').height() + 20;

            stickyHeight = winH - targetElement - stickyFooterHeight;
        }

        $('#wtai-start-sticky').css('max-height', stickyHeight + 'px');
    }
    else {
        $('#wtai-start-sticky').css('max-height', '100%');
    }

    $(window).on('resize.wtai', function () {
        var targetElement = $('#wtai-start-sticky').position().top + 32;
        var winH = $(window).height();
        var winW = $(window).width();

        if (winW >= 1200) {
            var stickyHeight = winH - targetElement;
            if ($('.wtai-footer-wrap').length) {
                var stickyFooterHeight = $('.wtai-footer-wrap').height() + 20;

                stickyHeight = winH - targetElement - stickyFooterHeight;
            }

            $('#wtai-start-sticky').css('max-height', stickyHeight + 'px');
        }
        else {
            $('#wtai-start-sticky').css('max-height', '100%');
        }
    });


    $(document).on('click.wtai', '#wtai-product-generate-completed.wtai-loader-generate .wtai-loading-button-action', function () {
        popupGenerateCompleted('hide');
    });
    $(document).on('click.wtai', '#wtai-product-generate-completed-bulk.wtai-loader-generate-bulk .wtai-loading-button-action', function () {
        popupGenerateCompleted('hide');
    });

    function loader_transfer_temp_container(total, postIDs, userEmail) {
        var tempHtml = WTAI_OBJ.transfer_temp_html;

        var startCount = total - postIDs.length;

        tempHtml = tempHtml.replace('{{startProductCount}}', startCount);
        tempHtml = tempHtml.replace('{{endProductCount}}', total);
        tempHtml = tempHtml.replace('{{dataProductIDs}}', postIDs.join(','));
        tempHtml = tempHtml.replace('{{userEmail}}', userEmail);

        var progressText = WTAI_OBJ.preparingTransferText;
        if( total == 1 ){
            progressText = WTAI_OBJ.transferringTextLabel;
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
        $('#wtai-loader-estimated-time .wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_OBJ.bulkGeneratempOngoingText);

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

    function loader_generate_temp_container(total, postIDs, bulk_modal_type, automatically_optimize_keywords, uniqueID = '', auto_transfer = 0) {
        var tempHtml = WTAI_OBJ.generate_temp_html;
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
            wrapper.find('.wtai-generate-headline-progress-txt').html(WTAI_OBJ.preparingKOText);

            wrapper.addClass('wtai-bulk-has-ko');

            $('.wtai-bulk-ko-note-description-txt').show();
            $('.wtai-bulk-generate-note-description-txt').hide();
        } else {
            wrapper.addClass('wtai-bulk-has-generate');

            if( auto_transfer == 1 ){
                wrapper.find('.wtai-generate-headline-progress-txt').html(WTAI_OBJ.preparingFullAutomationText);

                $('.wtai-bulk-ko-note-description-txt').show();
                $('.wtai-bulk-generate-note-description-txt').hide();

                wrapper.addClass('wtai-bulk-has-ko');
            } else {
                wrapper.find('.wtai-generate-headline-progress-txt').html(WTAI_OBJ.preparingGenerationText);

                $('.wtai-bulk-ko-note-description-txt').hide();
                $('.wtai-bulk-generate-note-description-txt').show();
            }
        }

        $('#wtai-loader-estimated-time .wtai-generate-headline-progress-txt').attr('data-auto-transfer', auto_transfer);

        wrapper.find('.wtai-bulk-generate-warning-text').show();

        $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-done');
        $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').addClass('wtai-ongoing');
        $('#wtai-loader-estimated-time .wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_OBJ.bulkGeneratempOngoingText);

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

    function displayLoaderNotif(html, jobs_user_ids, job_loader_data, has_error) {

        if ($('.wtai-loading-estimate-time-container-temp').length > 0) {
            $('.wtai-loading-estimate-time-container-temp').removeClass('wtai-loading-estimate-time-container-temp');
        }

        var currentUserEmail = WTAI_OBJ.userEmail;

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
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_OBJ.bulkGeneratempOngoingText);
        }
        else {
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-ongoing');
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').removeClass('wtai-bulk-error');
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label').addClass('wtai-done');
            $('#wtai-loader-estimated-time .wtai-bulk-minimized-label .wtai-bulk-generate-check-label-wrap').html(WTAI_OBJ.bulkGeneratempDoneText);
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

    function restartPollBackgroundTimer() {

        if (reloadDataAJAX != null) {
            reloadDataAJAX.abort();
        }

        if (bulkGenerateAJAX != null) {
            bulkGenerateAJAX.abort();
        }

        bulkCloseInitiated = true;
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

    function bulk_popup_position(pos) {
        if (wtaiBulkModule && typeof wtaiBulkModule.bulkPopupPosition === 'function') {
            wtaiBulkModule.bulkPopupPosition(pos);
        }
    }

    $(document).on('click.wtai', '#TB_window.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-item .wtai-product-attr-cb', function () {
        bulkGenerateSaveTextFieldUserpreference();
    });

    function bulkGenerateSaveTextFieldUserpreference() {        
        var fields = [];
        var selectedTextFields = [];
        $('#TB_window.wtai-tb-window-modal-generate .wtai-product-textfields-container .wtai-product-attr-item').each(function () {
            var cb = $(this).find('.wtai-product-attr-cb');
            var cb_val = cb.val();
            var disable_template = false;
            if( cb.closest('label').hasClass('wtai-disabled-seo-field') ){
                disable_template = true;
                cb.prop('checked', false);
                cb.prop('disabled', true);
            } else if (cb.is(':checked') == true) {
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

        WTAI_OBJ.userGenerateTextFields = fields;

        if (bulkGenerateTextFieldSaveAJAX != null) {
            bulkGenerateTextFieldSaveAJAX.abort();
        }

        var wtai_nonce = get_product_bulk_nonce();

        bulkGenerateTextFieldSaveAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_save_bulk_generate_text_field_user_preference',
                record_type: 'product',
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

        var wtai_nonce = get_product_bulk_nonce();

        bulkTransferTextFieldSaveAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_save_bulk_transfer_text_field_user_preference',
                record_type: 'product',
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

    $('#current-page-selector').keypress(function (event) {
        var pageNumber = $(this).val();
        if (event.keyCode === 13) {
            $('form.wtai-wp-table-list-filter').find('#wtai-filter-paged').val(pageNumber);
            $('form.wtai-wp-table-list-filter').submit();
        }
    });

    //check if url has specific parameters
    var urlParams = new URLSearchParams(window.location.search);
    var catParam = urlParams.get('cat');
    var post_statusParam = urlParams.get('post_status');
    if (catParam && !post_statusParam) {
        $('.wtai-status-view').find('a').removeClass('current');
    }

    //Fixed Bulk action in firefox
    if ($('#bulk-action-selector-top').length > 0) {
        var selectedValue = $('#bulk-action-selector-top').val();
        switch (selectedValue) {
            case 'wtai_bulk_generate':
                var bulkGenerateCredit = getBulkGenerateCreditCount();

                var credLabel = WTAI_OBJ.creditLabelPlural;
                if (parseInt(bulkGenerateCredit) == 1) {
                    credLabel = WTAI_OBJ.creditLabelSingular;
                }

                $('#doaction').hide();
               
                html = '<a href="#" data-title="' + WTAI_OBJ.bulk_generate + '" data-modal="wtai-bulk-generate-modal" onclick="wtaiGetProductAttr(this, this.event)" class="button action wtai-bulk-generate-action">' + $('#doaction').val() + '<span class="wtai-credit-cost-wrap" style="display: none;" > (<span class="wtai-credvalue">' + bulkGenerateCredit + '</span> <span class="wtai-cred-label" >' + credLabel + '</span>)</span></a>';

                $('.actions.bulkactions input#doaction').after(html);
                break;
            case 'wtai_bulk_transfer':
                $('#doaction').hide();
                html = '<a href="#" data-title="' + WTAI_OBJ.bulk_transfer + '" data-modal="wtai-bulk-transfer-modal" onclick=wtaiGetProductAttr(this) class="button action wtai-bulk-generate-action">' + $('#doaction').val() + '</a>';
                $('.actions.bulkactions input#doaction').after(html);
                break;
            default:
                $('#doaction').show();
                break;
        }
    }

    $(document).on('click.wtai', '.wtai-generate-wrapper.wtai-postbox-process-wrapper .toggle', function () {
        if ($(this).hasClass('disabled') || $(this).hasClass('wtai-generating')) {
            return;
        }
        $(this).parent().toggleClass('open');
    });

    // This is now automatically computed in the API.
    function getBulkGenerateCreditCount() {
        return 0;  
    }

    $(document).on('click.wtai', '.wtai-product-textfields-container .wtai-product-attr-item', function () {
        if ($('#wtai-generate-bulk-btn .wtai-credvalue').length) {

            var textFields = [];
            $('.wtai-product-textfields-container .wtai-product-attr-item').each(function () {
                if ($(this).find('.wtai-product-attr-cb').is(':checked')) {
                    textFields.push($(this).find('.wtai-product-attr-cb').val());
                }
            });

            var bulkGenerateCredit = 0;
            if (textFields.length > 0) {
                WTAI_OBJ.userGenerateTextFields = textFields;

                var bulkGenerateCredit = getBulkGenerateCreditCount();
            }

            var credLabel = WTAI_OBJ.creditLabelPlural;
            if (parseInt(bulkGenerateCredit) == 1) {
                credLabel = WTAI_OBJ.creditLabelSingular;
            }

            $('.wtai-bulk-generate-action .wtai-credvalue').text(bulkGenerateCredit);
            $('#wtai-generate-bulk-btn .wtai-credvalue').text(bulkGenerateCredit);

            $('.wtai-bulk-generate-action .wtai-cred-label').text(credLabel);
            $('#wtai-generate-bulk-btn .wtai-cred-label').text(credLabel);
        }
    });

    $(document).on('click.wtai', '#cb-select-all-1', function () {
        setTimeout(function () {
            if ($('.wtai-bulk-generate-action .wtai-credvalue').length) {
                var bulkGenerateCredit = getBulkGenerateCreditCount();

                var credLabel = WTAI_OBJ.creditLabelPlural;
                if (parseInt(bulkGenerateCredit) == 1) {
                    credLabel = WTAI_OBJ.creditLabelSingular;
                }

                $('.wtai-bulk-generate-action .wtai-credvalue').text(bulkGenerateCredit);
                $('.wtai-bulk-generate-action .wtai-cred-label').text(credLabel);
            }
        }, 300);
    });

    $(document).on('click.wtai', '.wtai-btn-rewrite-generate', function (e) {
        e.preventDefault();

        $('.wtai-page-generate-all').attr('data-rewrite', '1');
        $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');

        $('.wtai-page-generate-all').trigger('click');
    });

    Selectize.define('preserve_on_blur', function (options) {
        var self = this;

        options.text = options.text || function (option) {
            return option[this.settings.labelField];
        };

        this.onBlur = (function () {
            var original = self.onBlur;

            return function (e) {
                // Capture the current input value
                var $input = this.$control_input;
                var inputValue = $input.val();

                // Do the default actions
                original.apply(this, e);

                // Set the value back                    
                this.setTextboxValue(inputValue);
            };
        })();
    });

    Selectize.define('infinite_scroll', function () {
        var self = this, page = 1;

        self.infinitescroll = {
            onScroll: function () {
                var scrollBottom = self.$dropdown_content[0].scrollHeight - (self.$dropdown_content.scrollTop() + self.$dropdown_content.height());

                if (scrollBottom < 400) {
                    var query = JSON.stringify({
                        search: self.lastValue,
                        page: page
                    });

                    self.$dropdown_content.off('scroll');
                    self.onSearchChange(query);
                }
            }
        };

        self.onFocus = (function () {
            var original = self.onFocus;

            return function () {
                var query = JSON.stringify({
                    search: self.lastValue,
                    page: page
                });

                original.apply(self, arguments);
                self.onSearchChange(query);
            };
        })();

        self.onKeyUp = function (e) {
            var self = this;

            if (self.isLocked) return e && e.preventDefault();

            var value = self.$control_input.val() || '';

            if (self.lastValue !== value) {
                var query = JSON.stringify({
                    search: value,
                    page: page = 1
                });

                self.lastValue = value;
                self.onSearchChange(query);
                self.refreshOptions();
                self.clearOptions();
                self.trigger('type', value);
            }
        };

        self.on('load', function () {
            page++;
            self.$dropdown_content.on('scroll', self.infinitescroll.onScroll);
        });

    });

    Selectize.define('no_results', function (options) {
        var self = this;

        options = $.extend({
            message: WTAI_OBJ.searchNoResult,

            html: function (data) {
                return (
                    '<div class="selectize-dropdown ' + data.classNames + '">' +
                    '<div class="selectize-dropdown-content">' +
                    '<div class="no-results">' + data.message + '</div>' +
                    '</div>' +
                    '</div>'
                );
            }
        }, options);

        self.displayEmptyResultsMessage = function () {
            this.$empty_results_container.css('top', this.$control.outerHeight());
            this.$empty_results_container.css('width', this.$control.outerWidth());
            this.$empty_results_container.show();
            this.$control.addClass('dropdown-active');
        };

        self.refreshOptions = (function () {
            var original = self.refreshOptions;

            return function () {
                original.apply(self, arguments);
                if (this.hasOptions || !this.lastQuery) {
                    this.$empty_results_container.hide();
                } else {
                    this.displayEmptyResultsMessage();
                }
            };
        })();

        self.onKeyDown = (function () {
            var original = self.onKeyDown;

            return function (e) {
                original.apply(self, arguments);
                if (e.keyCode === 27) {
                    this.$empty_results_container.hide();
                }
            };
        })();

        self.onBlur = (function () {
            var original = self.onBlur;

            return function () {
                original.apply(self, arguments);
                this.$empty_results_container.hide();
                this.$control.removeClass('dropdown-active');
            };
        })();

        self.setup = (function () {
            var original = self.setup;
            return function () {
                original.apply(self, arguments);
                self.$empty_results_container = $(options.html($.extend({
                    classNames: self.$input.attr('class')
                }, options)));
                self.$empty_results_container.insertBefore(self.$dropdown);
                self.$empty_results_container.hide();
            };
        })();
    });

    $(document).on('click.wtai', function (e) {
        var container = $('.wtai-select-wrapper');
        if (!$(e.target).closest(container).length) {
            $('.selectize-control .selectize-input').removeClass('dropdown-active');
        }
    });

    function validateTemplateFilter() {
        $('.wtai-templates-filter-option-dropdown').removeClass('wtai-error');
        $('#wtai-sel-writetext-status').removeClass('wtai-error');

        var filter_type = $('.wtai-status-type-rd:checked').val();

        if( filter_type != 'templates' ){
            return false;
        }

        var hasError = false;
        // Check if template filter is selected
        if ($('.wtai-templates-filter-rd').length > 0) {
            var templates_filter = $('input[name="wtai_filter_template"]:checked').val();
            if( templates_filter != 'all'){
                var template_id = $('.wtai-templates-filter-option-dropdown-'+templates_filter).val();

                if( template_id == '' || template_id == null ){
                    $('.wtai-templates-filter-option-dropdown-'+templates_filter).addClass('wtai-error');
                    hasError = true;
                } else {
                    $('.wtai-templates-filter-option-dropdown-'+templates_filter).removeClass('wtai-error');
                }
            }
        }

        if( hasError ){
            $('#wtai-sel-writetext-status').addClass('wtai-error');
        }

        return hasError;
    }

    /**
     * While the list filter form is submitting, block Reset on the WTA status dropdown to avoid click races.
     */
    function wtaiLockWtaiStatusFilterResetControl() {
        $('.wtai-btn-reset-status').addClass('wtai-list-filter-reset-busy').attr('aria-disabled', 'true').css('pointer-events', 'none');
    }

    $(document).on('submit.wtai', 'form.wtai-wp-table-list-filter', function () {
        wtaiLockWtaiStatusFilterResetControl();
    });

    $(document).on('click.wtai', '.wtai-btn-reset-status', function () {
        $('.wtai-wp-table-list-filter #wtai-filter-submit').prop('disabled', true).addClass('disabled');
    });

    //validateTemplateFilter(); // Moved to async ajax call.

    $(document).on('click.wtai', '.wtai-wp-table-list-filter #wtai-filter-submit', function ( e ) {
        var hasError = validateTemplateFilter();

        if( hasError ){
            e.preventDefault();
            return false;
        }
       
        $('#current-page-selector').val(1);
        $('#wtai-filter-paged').val(1);
        wtaiLockWtaiStatusFilterResetControl();
    });

    function rewrite_toggle_credit_behavior() {
        // Rules: If reference product is selected, disable rewrite.
        // If there is no data, disable and uncheck rewrite.

        var hasDataText = false;
        $('#postbox-container-2').find('.wtai-metabox').each(function () {
            var content = $(this).find('.wtai-columns-1').find('.wtai-text-message').text();
            var cbChecked = $(this).find('.wtai-checkboxes').is(':checked');

            if (content.trim() != '' && cbChecked) {
                hasDataText = true;
            }
        });

        // If alt text is not empty and checked, lets also assume that data is available for rewrite.
        $('#postbox-container-2').find('.wtai-image-alt-metabox').each(function () {
            var cbChecked = $(this).find('.wtai-checkboxes-alt').is(':checked');
            var content = $(this).find('.wtai-current-value').find('.wtai-text-message').text();

            if (content.trim() != '' && cbChecked) {
                hasDataText = true;
            }
        });

        var isRewriteChecked = $('.wtai-filter-main-actions #wtai-cta-generate-type-rewrite').is(':checked');
        if( isRewriteChecked ){
            $('.wtai-keyword-auto-generate-label .wtai-keyword-auto-generate-cb-txt').text($('.wtai-keyword-auto-generate-label').attr('data-label2'));
        } else {
            $('.wtai-keyword-auto-generate-label .wtai-keyword-auto-generate-cb-txt').text($('.wtai-keyword-auto-generate-label').attr('data-label1'));
        }

        var referenceProduct = $('select.wtai-custom-style-ref-prod-sel').val();
        var isReferenceChecked = $('.wtai-custom-style-ref-prod').is(':checked');
        var hasReference = false;
        if( referenceProduct && isReferenceChecked ){
            hasReference = true;
        }

        if( isRewriteChecked && ! hasDataText ){
            $('.wtai-filter-main-actions #wtai-cta-generate-type-generate').prop('checked', true);
            $('.wtai-filter-main-actions #wtai-cta-generate-type-rewrite').prop('checked', false);
            $('.wtai-filter-main-actions #wtai-cta-generate-type-rewrite').prop('disabled', true);
            $('.wtai-filter-main-actions #wtai-cta-generate-type-rewrite').closest('label').addClass('disabled');

            $('.wtai-keyword-auto-generate-label .wtai-keyword-auto-generate-cb-txt').text($('.wtai-keyword-auto-generate-label').attr('data-label1'));

            setTimeout(function () {
                toggleRewriteDisabledTooltipState(WTAI_OBJ.tooltipDisableRewriteMessage2, 1);
            }, 300);
        } else {
            if( ! hasDataText || hasReference ){
                $('.wtai-filter-main-actions #wtai-cta-generate-type-rewrite').prop('disabled', true);
                $('.wtai-filter-main-actions #wtai-cta-generate-type-rewrite').closest('label').addClass('disabled');

                setTimeout(function () {
                    toggleRewriteDisabledTooltipState(WTAI_OBJ.tooltipDisableRewriteMessage2, 1);
                }, 300);
            } else {
                $('.wtai-filter-main-actions #wtai-cta-generate-type-rewrite').prop('disabled', false);
                $('.wtai-filter-main-actions #wtai-cta-generate-type-rewrite').closest('label').removeClass('disabled');
            }
        }
    }

    $(document).on('click.wtai', '.wtai-no-activity-days', function () {
        if ($(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').is(':checked') == false) {
            $(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').prop('checked', true);
        }

        $('.wtai-custom-status-cb').prop('checked', false);
        $('.wtai-custom-reviewer-status-cb').prop('checked', false);

        setWtaiFilterStates();
    });

    $(document).on('keyup.wtai', '.wtai-no-activity-days', function () {
        if ($(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').is(':checked') == false) {
            $(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').prop('checked', true);
        }

        $('.wtai-custom-status-cb').prop('checked', false);
        $('.wtai-custom-reviewer-status-cb').prop('checked', false);

        validate_activity_max_days();

        setWtaiFilterStates();
    });

    $(document).on('change.wtai', '.wtai-no-activity-days', function () {
        validate_activity_max_days();
        setWtaiFilterStates();
    });

    $(document).on('blur.wtai', '.wtai-no-activity-days', function () {
        validate_activity_max_days();
        setWtaiFilterStates();
    });

    function validate_activity_max_days() {
        var input = $('.wtai-no-activity-days');

        var current_days = input.val();
        if (isNaN(current_days) == true || current_days == '' || current_days == 0) {
            current_days = 1;
            input.val(1);
        }
        else {
            current_days = parseInt(current_days);
        }

        var max_days = parseInt(input.attr('data-maxtext'));

        if (current_days > max_days) {
            input.val(max_days);

            input.tooltipster('show');
        }
    }

    $(document).on('click.wtai', '.noactivity-btn', function () {
        if ($(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').is(':checked') == false) {
            $(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').prop('checked', true);
        }

        $('.wtai-custom-status-cb').prop('checked', false);
        $('.wtai-custom-reviewer-status-cb').prop('checked', false);

        setTimeout(() => {
            validate_activity_max_days();
        }, 200);

        setWtaiFilterStates();
    });

    $(document).on('change.wtai', '.wtai-status-checkbox-options input', function () {
        setWtaiFilterStates();
    });

    setWtaiFilterStates();

    function setWtaiFilterStates() {
        $('.wtai-templates-filter-option-dropdown').removeClass('wtai-error');
        $('#wtai-sel-writetext-status').removeClass('wtai-error');

        var hasChange = false;

        // Text status.
        if ($('.wtai-status-checkbox-options').length > 0) {
            var numfields = $('.wtai-status-checkbox-options .wtai-col-1 input:checked').length;
            var activeType = $('.wtai-status-checkbox-options .wtai-col-2 input:checked').val();

            if (numfields == 6 && activeType == 'all') {
                // no change.
            } else {
                hasChange = true;
            }
        }

        // Check keyword states.
        if ($('.wtai-keyword-opt-rd').length > 0) {
            var ko_filter = $('input[name="wtai_writetext_keyword_opt"]:checked').val();

            if (ko_filter == 'show_all' || ko_filter == '') {
                // no change.
            } else {
                hasChange = true;
            }
        }

        // Check templates states.
        if ($('.wtai-templates-filter-rd').length > 0) {
            var templates_filter = $('input[name="wtai_filter_template"]:checked').val();

            if (templates_filter == 'all' || templates_filter == '') {
                // no change.
            } else {
                hasChange = true;
            }
        }

        if ($('.wtai-status-type-rd').length > 0) {
            var selected_type = $('input[name="wtai_filter_type"]:checked').val();
            if (selected_type == 'keyword_status' || selected_type == 'templates') {
                hasChange = true;
            }
        }

        if (hasChange) {
            $('#wtai-sel-writetext-status .wtai-filter-option-label').addClass('wtai-notdefault');
        } else {
            $('#wtai-sel-writetext-status .wtai-filter-option-label').removeClass('wtai-notdefault');
        }

        loadTemplatesFilter();
    }

    $(document).on('change.wtai', 'input[name="wtai_filter_type"]', function () {
        var selected_type = $(this).val();

        $('.wtai-keyword-status-options-wrap').removeClass('wtai-active');
        $('.wtai-text-status-options-wrap').removeClass('wtai-active');
        $('.wtai-templates-options-wrap').removeClass('wtai-active');

        $('.wtai-status-checkbox-options').removeClass('wtai-keyword-status-active');
        $('.wtai-status-checkbox-options').removeClass('wtai-text-status-active');
        $('.wtai-status-checkbox-options').removeClass('wtai-templates-active');

        if (selected_type == 'keyword_status') {
            $('.wtai-keyword-status-options-wrap').addClass('wtai-active');
            $('.wtai-status-checkbox-options').addClass('wtai-keyword-status-active');
        }

        if (selected_type == 'text_status') {
            $('.wtai-text-status-options-wrap').addClass('wtai-active');
            $('.wtai-status-checkbox-options').addClass('wtai-text-status-active');
        }

        if (selected_type == 'templates') {
            $('.wtai-templates-options-wrap').addClass('wtai-active');
            $('.wtai-status-checkbox-options').addClass('wtai-templates-active');
        }

        setWtaiFilterStates();
    });

    // Check all keyword optimization status.
    $(document).on('click.wtai', '.wtai-keyword-opt-rd', function () {
        var selected_ko_status = $(this).val();

        if (selected_ko_status == 'with_keyword_opt') {
            $('.wtai-keyword-opt-state-rd').prop('checked', true);
        } else {
            $('.wtai-keyword-opt-state-rd').prop('checked', false);
        }

        setWtaiFilterStates();
    });

    $(document).on('click.wtai', '.wtai-keyword-opt-state-rd', function () {
        var checkCount = $('.wtai-keyword-opt-state-rd:checked').length;
        if (checkCount <= 0) {
            $('.wtai-keyword-opt-rd-all').prop('checked', true);
        } else {
            $('.wtai-keyword-opt-rd-with-ko').prop('checked', true);
        }

        setWtaiFilterStates();
    });

    $(document).on('click.wtai', '.wtai-product-cb-all', function () {
        if ($(this).closest('.wtai-product-all-trigger').hasClass('wtai-product-textfield-wrap')) {
            setTimeout(function () {
                bulkGenerateSaveTextFieldUserpreference();
            }, 300);
        }
    });

    $(document).on('click.wtai', '.wtai-custom-status-cb', function () {
        var checkedCount = $('.wtai-custom-status-cb:checked').length;
        if (checkedCount <= 0) {
            $('.wtai-custom-grid-status-wrap .wtai-status-rd').prop('checked', false);
            $('.wtai-all-status-rd').prop('checked', true);
        } else {
            $('.wtai-custom-grid-status-wrap .wtai-status-rd').prop('checked', false);
            $('.wtai-custom-status-rd').prop('checked', true);
        }
        $('.wtai-custom-grid-review-status-wrap').removeClass('show');
        $('.wtai-custom-reviewer-status-cb').prop('checked', false);

        // Enable at text option.
        $('.wtai-text-status-options-wrap .wtai-text-fields-filter-cb-alt_text').prop('disabled', false);
        $('.wtai-text-status-options-wrap .wtai-text-fields-filter-cb-alt_text').closest('label').removeClass('wtai-disabled');

        setWtaiFilterStates();
    });

    $(document).on('click.wtai', '.wtai-status-rd', function () {
        var xval = $(this).val();
        if (xval != 'wtai_custom_status') {
            $('.wtai-custom-grid-status-wrap .wtai-custom-status-cb').prop('checked', false);
        } else {
            $('.wtai-custom-grid-status-wrap .wtai-custom-status-cb').prop('checked', true);
        }
        if (xval == 'wtai_review_status') {
            $('.wtai-custom-grid-review-status-wrap').addClass('show');
            $('.wtai-custom-grid-review-status-wrap .wtai-custom-reviewer-status-cb').prop('checked', true);

            // Disable at text option.
            $('.wtai-text-status-options-wrap .wtai-text-fields-filter-cb-alt_text').prop('checked', false);
            $('.wtai-text-status-options-wrap .wtai-text-fields-filter-cb-alt_text').prop('disabled', true);
            $('.wtai-text-status-options-wrap .wtai-text-fields-filter-cb-alt_text').closest('label').addClass('wtai-disabled');
        } else {
            $('.wtai-custom-grid-review-status-wrap').removeClass('show');
            $('.wtai-custom-grid-review-status-wrap .wtai-custom-reviewer-status-cb').prop('checked', false);

            // Enable at text option.
            $('.wtai-text-status-options-wrap .wtai-text-fields-filter-cb-alt_text').prop('disabled', false);
            $('.wtai-text-status-options-wrap .wtai-text-fields-filter-cb-alt_text').closest('label').removeClass('wtai-disabled');
        }

        setWtaiFilterStates();
    });

    $(document).on('click.wtai', '.wtai-custom-reviewer-status-cb', function () {
        var checkedCount = $('.wtai-custom-reviewer-status-cb:checked').length;
        if (checkedCount <= 0) {
            $('.wtai-custom-grid-status-wrap .wtai-status-rd').prop('checked', false);
            $('.wtai-all-status-rd').prop('checked', true);

            // Enable at text option.
            $('.wtai-text-status-options-wrap .wtai-text-fields-filter-cb-alt_text').prop('disabled', false);
            $('.wtai-text-status-options-wrap .wtai-text-fields-filter-cb-alt_text').closest('label').removeClass('wtai-disabled');
        }
        else {
            $('.wtai-custom-status-rv').prop('checked', true);
            $('.wtai-all-status-rd').prop('checked', false);
        }

        setWtaiFilterStates();
    });

    $(document).on('click.wtai', '#wtai-woocommerce-product-attributes .wtai-post-data label.details', function () {
        if ($(this).closest('li').find('input[type="checkbox"]').length) {
            $(this).closest('li').find('input[type="checkbox"]').trigger('click');
        }
    });

    function handle_save_button_state() {
        var number_of_changes_unsave = checkChanges('generate');

        if (number_of_changes_unsave > 0) {
            $('#save-action .wtai-bulk-button-text').removeClass('disabled');
        }
        else {
            $('#save-action .wtai-bulk-button-text').addClass('disabled');
        }
    }

    $(document).on('keypress.wtai', '.wtai-bulk-product-max-length, .wtai-single-product-max-length', function (event) {
        var keycode = (event.keyCode ? event.keyCode : event.which);
        if (keycode == '13') {
            var max = $(this).attr('data-maxtext');
            var xval = $(this).val();

            if (isNaN(xval)) {
                xval = 0;
            }

            if (parseInt(xval) > parseInt(max)) {
                $(this).val(max);
                $(this).trigger('change');
            }
        }
    });

    // Note: Common function
    $(document).on('keydown.wtai keyup.wtai change.wtai', '.wtai-char-count-parent-wrap .wtai-max-length-field', function () {
        var xval = $(this).val();
        var charLength = xval.length;

        $(this).closest('.wtai-char-count-parent-wrap').find('.wtai-char-count-wrap .wtai-char-count').html(charLength);
    });

    // Note: Common function
    $(document).on('keydown.wtai keyup.wtai change.wtai', '.wtai-char-count-bulk-parent-wrap .wtai-max-length-field', function () {
        var xval = $(this).val();
        var charLength = xval.length;

        $(this).closest('.wtai-char-count-bulk-parent-wrap').find('.wtai-char-count-wrap .wtai-char-count-bulk').html(charLength);
    });    

    $(document).on('wtaiSetDisallowedCombinationsBulk.wtai', function (e) {
        e.stopImmediatePropagation();

        set_disallowed_combinations_bulk();
    });

    function set_disallowed_combinations_bulk() {
        var disallowed_combinations = WTAI_OBJ.disallowedCombinations;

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

    $(document).on('click.wtai', '.thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="checkbox"], .thickbox-loading.wtai-tb-window-modal-generate .wtai-product-tonestyles-container input[type="radio"]', function () {
        set_disallowed_combinations_bulk();
    });

    $(document).on('click.wtai', '.wtai-highlight-incorrect-pronouns-cb', function () {
        if ($(this).is(':checked')) {
            highlight_pronouns('true');
        } else {
            highlight_pronouns('false');
        }
    });

    function highlight_pronouns(type) {
        if (type == 'true') {
            value = 1;
        }
        else {
            value = 0;
        }

        //maybe highlight keywords and pronouns
        addHighlightKeywords();

        var wtai_nonce = get_product_edit_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_user_highlight_pronouns_check',
                value: value,
                wtai_nonce: wtai_nonce,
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

    function is_formal_tone_selected() {
        var formal_tone_selected = false;
        if ($('.wtai-wp-filter .wtai-product-tonestyles-container .wtai-product-tones-wrap input[type="checkbox"]').length) {
            $('.wtai-wp-filter .wtai-product-tonestyles-container .wtai-product-tones-wrap input[type="checkbox"]').each(function () {
                if ($(this).is(':checked') && $(this).val().toLowerCase() == 'formal') {
                    formal_tone_selected = true;
                }
            });
        }

        return formal_tone_selected;
    }

	    function get_pronouns_per_type(type = 'Informal') {
	        var pronounsTypeList = WTAI_OBJ.formalInformalPronouns;
	
	        var pronouns = [];
        $.each(pronounsTypeList, function (indexType, pronounData) {
            //lets get the opposite, if Formal, highlight Informal and vice versa
            if (type != indexType) {
                var pronounsList = pronounData.pronouns;

                $.each(pronounsList, function (pronounIndex, pronoun) {
                    if (pronoun.trim().toLowerCase() != '') {
                        pronouns.push(pronoun.trim().toLowerCase());
                    }
                });
            }
        });

        return pronouns;
    }

    //display outdated message
    display_outdated_message();
    display_language_translation_ongoing_message();

    function display_outdated_message() {
        var versionOutdated = WTAI_OBJ.versionOutdated;
        var versionOutdatedMessage = WTAI_OBJ.versionOutdatedMessage;

        if (versionOutdated == '1') {
            setTimeout(() => {
                if ($('.wtai-table-list-wrapper').find('#outdated-message').length > 0) {
                    $('.wtai-table-list-wrapper').find('#outdated-message').remove();
                }

                $('<div id="outdated-message" class="wtai-update-notice error wtai-notice notice is-dismissible"><p>' + versionOutdatedMessage + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));

                $(window).trigger('resize');
            }, 1000);
        }
    }

    function display_language_translation_ongoing_message() {
        if (WTAI_OBJ.translation_ongoing == '1' && WTAI_OBJ.isCurrentLocaleEN != '1') {
            setTimeout(() => {
                if ($('.wtai-table-list-wrapper').find('#wtai-language-translation-ongoing-notice').length > 0) {
                    $('.wtai-table-list-wrapper').find('#wtai-language-translation-ongoing-notice').remove();
                }
                $('<div id="wtai-language-translation-ongoing-notice" class="wtai-language-translation-ongoing-notice error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.translationOngoingMessage + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));

                $(window).trigger('resize');
            }, 1000);
        }
    }    

    $(document).on('click.wtai', '#wtai-woocommerce-product-attributes.postbox.wtai-metabox .wtai-attr-checkboxes', function () {
        recordProductAttributeUserPreference();
    });

    function recordProductAttributeUserPreference(){
        var product_id = 0;
        if ($('#wtai-edit-post-id').length) {
            product_id = $('#wtai-edit-post-id').val();
        }

        if (product_id == 0) {
            return;
        }

        var product_attributes = [];
        var all_product_attributes = [];
        $('#wtai-woocommerce-product-attributes.postbox.wtai-metabox .wtai-attr-checkboxes').each(function () {
            if ($(this).is(':checked')) {
                product_attributes.push($(this).attr('data-apiname'));
            }

            all_product_attributes.push($(this).attr('data-apiname'));
        });        

        var wtai_nonce = get_product_edit_nonce();

        //mayb record selected types
        var data = {
            action: 'wtai_record_single_product_attribute_preference',
            product_attributes: product_attributes.join(','),
            all_product_attributes: all_product_attributes.join(','),
            product_id: product_id,
            wtai_nonce: wtai_nonce
        };

        recordSingleProductAttr = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data,
            success: function () {
                recordSingleProductAttr = null;

                syncBulkOptionsFromSingleProduct( false );
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    function reset_bulk_options(default_style = '', default_tones = '', default_audiences = '', default_product_attributes = '', default_desc_min = 0, default_desc_max = 0, default_excerpt_min = 0, default_excerpt_max = 0, default_search_intent = [], default_no_cluster = 0, default_automatic_opt = '', from_restore = false ) {
        //product attributes

        parent = $('.wtai-tb-window-modal-generate');

        if( from_restore == true ){
            parent = $('.wtai-bulk-generate-modal');
        }

        // Bulk product attributes
        if (parent.find('.wtai-bulk-prod-attribute-wrapper').length > 0) {
            parent.find('.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-item .wtai-product-attr-cb').prop('checked', false);
            parent.find('.wtai-bulk-prod-attribute-wrapper .wtai-product-cb-all').prop('checked', false);

            if (default_product_attributes) {
                var default_product_attributes_arr = default_product_attributes.split(',');

                parent.find('.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-item .wtai-product-attr-cb').each(function () {
                    var cb_value = $(this).val();
                    var cb = $(this);
                    $.each(default_product_attributes_arr, function (index, product_attr) {
                        if (product_attr == cb_value) {
                            cb.prop('checked', true);
                        }
                    });
                });

                if (parent.find('.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-item .wtai-product-attr-cb').length == parent.find('.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-item .wtai-product-attr-cb:checked').length) {
                    parent.find('.wtai-bulk-prod-attribute-wrapper .wtai-product-cb-all').prop('checked', true);
                }
            }
        }

        //tones
        if (parent.find('.wtai-product-tones-wrap').length > 0) {
            parent.find('.wtai-product-tones-wrap').find('.wtai-product-tones-cb').prop('checked', false);
            parent.find('.wtai-product-tones-wrap').find('.wtai-product-cb-all').prop('checked', false);

            if (default_tones) {
                var default_tones_arr = default_tones.split(',');

                // Remove warning class from all tone checkboxes.
                parent.find('.wtai-product-tones-wrap .wtai-product-tones-cb').removeClass('warning');
                parent.find('.wtai-product-tones-wrap .wtai-product-tones-cb').removeAttr('style');

                parent.find('.wtai-product-tones-wrap .wtai-product-tones-cb').each(function () {
                    var cb_value = $(this).val();
                    var cb = $(this);
                    $.each(default_tones_arr, function (index, tone) {
                        if (tone == cb_value) {
                            cb.prop('checked', true);
                        }
                    });
                });

                if (parent.find('.wtai-product-tones-wrap .wtai-product-tones-cb').length == parent.find('.wtai-product-tones-wrap .wtai-product-tones-cb:checked').length) {
                    parent.find('.wtai-product-tones-wrap').find('.wtai-product-cb-all').prop('checked', true);
                }
            }
        }

        //audiences
        if (parent.find('.wtai-product-audiences-wrap').length > 0) {
            parent.find('.wtai-product-audiences-wrap').find('.wtai-product-audiences-cb').prop('checked', false);
            parent.find('.wtai-product-audiences-wrap').find('.wtai-product-cb-all').prop('checked', false);

            if (default_audiences) {
                var default_audiences_arr = default_audiences.split(',');

                parent.find('.wtai-product-audiences-wrap .wtai-product-audiences-cb').each(function () {
                    var cb_value = $(this).val();
                    var cb = $(this);
                    $.each(default_audiences_arr, function (index, audience) {
                        if (audience == cb_value) {
                            cb.prop('checked', true);
                        }
                    });
                });

                if (parent.find('.wtai-product-audiences-wrap .wtai-product-audiences-cb').length == parent.find('.wtai-product-audiences-wrap .wtai-product-audiences-cb:checked').length) {
                    parent.find('.wtai-product-audiences-wrap').find('.wtai-product-cb-all').prop('checked', true);
                }
            }
        }

        //styles
        if (parent.find('.wtai-product-styles-wrap').length > 0) {
            parent.find('.wtai-product-styles-wrap').find('.wtai-product-styles-cb').prop('checked', false);

            if (default_style) {
                var default_style_arr = default_style.split(',');

                parent.find('.wtai-product-styles-wrap .wtai-product-styles-cb').each(function () {
                    var cb_value = $(this).val();
                    var cb = $(this);
                    $.each(default_style_arr, function (index, style) {
                        if (style == cb_value) {
                            cb.prop('checked', true);
                        }
                    });
                });
            }
        }

        //reset default lengths for excerpt and description
        if (parent.find('#wtai-product-description-length-min').length) {
            parent.find('#wtai-product-description-length-min').val(default_desc_min).trigger('change');
        }
        if (parent.find('#wtai-product-description-length-max').length) {
            parent.find('#wtai-product-description-length-max').val(default_desc_max).trigger('change');
        }
        if (parent.find('#wtai-product-excerpt-length-min').length) {
            parent.find('#wtai-product-excerpt-length-min').val(default_excerpt_min).trigger('change');
        }
        if (parent.find('#wtai-product-excerpt-length-max').length) {
            parent.find('#wtai-product-excerpt-length-max').val(default_excerpt_max).trigger('change');
        }

        if (parent.find('.wtai-bulk-custom-style-ref-prod').length) {
            try {
                parent.find('.wtai-bulk-custom-style-ref-prod').prop('checked', false);

                $('.wtai-reference-product-wrapper').find('.wtai-bulk-custom-style-ref-product-select').addClass('disabled');

                parent.find('.wtai-product-tonestyles-container').find('label').removeClass('disabled');
                parent.find('.wtai-product-tonestyles-container').find('input').removeClass('disabled');
                parent.find('.wtai-product-tonestyles-container').find('input').removeAttr('disabled');

                $('select.wtai-bulk-custom-style-ref-product-select')[0].selectize.clear();
            }
            catch (err) {
            }
        }

        parent.find('.wtai-cta-bulk-generate-type-generate').prop('checked', true);

        $('.wtai-footer-modal-generate .wtai-generate-bulk-txt-btn').text(WTAI_OBJ.generateCTAText);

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

        // remove disabled state of rewrite radio button.
        $('.wtai-cta-bulk-generate-type-rewrite').prop('disabled', false);

        setTimeout(function () {
            try {
                if ($('.wtai-product-tonestyles-container-bulk').hasClass('tooltipstered')) {
                    $('.wtai-product-tonestyles-container-bulk').each(function () {
                        $(this).tooltipster('disable');
                    });
                }
            }
            catch (err) {
            }
        }, 300);

        // Reset keyword optimization state.
        parent.find('.wtai-bulk-keyword-auto-optimize-cb').prop('checked', false).trigger('change');

        // Set selected search intent.
        if (default_search_intent) {
            parent.find('.wtai-bulk-keyword-search-intent-option-list .wtai-bulk-keyword-search-intent-option-item').each(function () {
                var searchIntent = $(this).find('.wtai-keyword-search-intent-cb').val();

                if (default_search_intent.includes(searchIntent)) {
                    $(this).addClass('wtai-active');
                    $(this).find('.wtai-keyword-search-intent-cb').prop('checked', true);
                } else {
                    $(this).removeClass('wtai-active');
                    $(this).find('.wtai-keyword-search-intent-cb').prop('checked', false);
                }
            });
        }

        // Set default cluster number.
        if (default_no_cluster) {
            parent.find('#wtai-no-cluster-based-pipeline-input').val(default_no_cluster);
        }

        // Set automatic checked value.
        if (default_automatic_opt) {
            parent.find('.wtai-automatic-text-optimization-option-cb').each(function () {
                var automatic_opt = $(this).val();

                if (automatic_opt == default_automatic_opt) {
                    $(this).prop('checked', true);
                }
            });
        }        
    }

    $(document).on('click.wtai', '.wtai-hide-step-cb-wrap #wtai-hide-step-cb', function () {
        var is_checked = 0;

        if ($(this).is(':checked')) {
            is_checked = 1;

            $('.wtai-step-guideline').addClass('wtai-hide');
        }
        else {
            $('.wtai-step-guideline').removeClass('wtai-hide');
        }

        var wtai_nonce = get_product_edit_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_user_hide_guidelines',
                value: is_checked,
                wtai_nonce: wtai_nonce,
            },
            success: function () {
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    });

    $(document).on('click.wtai', '.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn', function () {
        if ($(this).hasClass('wtai-single-transfer-alt-btn')) {
            return;
        }

        if ($(this).hasClass('wtai-force-disabled')) {
            return;
        }

        $('#wtai-restore-global-setting-completed').hide();

        var type = $(this).attr('data-type');

        if ($(this).hasClass('wtai-disabled-button')) {
            return;
        }

        if ($(this).hasClass('wtai-processing-disabled-button')) {
            return;
        }

        if ($('#message.error').length) {
            $('#message.error').remove();
        }

        clearSingleTransferNetworkErrorMessage();

        popupGenerateCompleted('hide');

        $('.wtai-ai-logo').addClass('wtai-hide');
        $('.wtai-global-loader').addClass('wtai-is-active');

        $('.wtai-ai-logo').addClass('wtai-hide-force-transfer');
        $('.wtai-global-loader').addClass('wtai-is-active-force-transfer');

        var values = {};
        var ids = {};
        var fieldsToProcess = [];
        $('#postbox-container-2').find('.wtai-metabox-' + type).each(function () {
            var data_object = $(this);

            var saveField = true;
            var id = '';
            if (saveField) {
                var type = data_object.find('.wtai-checkboxes').data('type');
                var source_val = '';
                data_object.find('.wtai-columns-1').addClass('wtai-loading-state');
                if (data_object.find('.wtai-columns-3').find('.wp-editor-wrap').length > 0) {
                    data_object.find('.wtai-columns-3').find('.wp-editor-wrap').addClass('wtai-loading-state');
                } else if (data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
                    data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').addClass('wtai-loading-state');
                } else {
                    data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').prop('disabled', true);
                }

                if (data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0) {
                    id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');

                    source_val = wp.editor.getContent(id); // Visual tab is active
                    
                } else if (data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
                    id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                    source_val = wp.editor.getContent(id); // Visual tab is active                    
                } else if (data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').length > 0) {
                    source_val = data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').val();
                }

                var hasChange = false;
                if (data_object.find('.wtai-single-transfer-btn').hasClass('wtai-disabled-button') == false) {
                    hasChange = true;
                    fieldsToProcess.push(type);
                }

                updateHiddentext(id);

                if (hasChange && source_val && data_object.find('.wtai-columns-3').find('input[type="hidden"].wtai-api-data-text-id').attr('value')) {
                    ids[type] = data_object.find('.wtai-columns-3').find('input[type="hidden"].wtai-api-data-text-id').attr('value');
                    
                    source_val = wtaiRestoreWpPreserve(source_val); // Handling for tinymce preserve script and style tags

                    values[type] = source_val;

                    data_object.addClass('wtai-disabled-click');
                }
            }
        });        

        $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');

        var date = new Date();
        var offset = date.getTimezoneOffset();
        var api_publish = 1;
        var submittype = 'bulk_transfer';
        var wtai_nonce = get_product_edit_nonce();

        $('.wtai-single-transfer-btn').addClass('wtai-processing-disabled-button');
        $('.wtai-single-transfer-alt-btn').addClass('wtai-processing-disabled-button');
        $('.wtai-bulk-button-text').addClass('wtai-processing-disabled-button');

        $('.wtai-top-loader-current-status-txt').html( WTAI_OBJ.transferringTextLabel );

        $('.wtai-page-generate-all').addClass('wtai-force-disabled');
        setSingleTransferInProgress(true);

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_store_bulk_text',
                browsertime: offset,
                product_id: $('#wtai-edit-post-id').val(),
                data_ids: ids,
                data_fields: values,
                publish: api_publish,
                submittype: submittype,
                wtai_nonce: wtai_nonce,
            },
            success: function (data) {
                $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');
                
                $('.wtai-single-transfer-btn').removeClass('wtai-processing-disabled-button');
                $('.wtai-single-transfer-alt-btn').removeClass('wtai-processing-disabled-button');
                $('.wtai-bulk-button-text').removeClass('wtai-processing-disabled-button');

                if (data.access) {
                    if (data.message) {
                        setSingleTransferInProgress(false);

                        if ($('.wtai-edit-product-line').find('.wtai-error-notice').length > 0) {
                            $('.wtai-edit-product-line').find('.wtai-error-notice').remove();
                        }

                        if (data.message == 'expire_token') {
                            if ($('.wtai-edit-product-line').find('#message').length > 0) {
                                $('.wtai-edit-product-line').find('#message').remove();
                            }
                            $('<div id="message" class="error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.expire_token + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                        } else {
                            if ($('.wtai-edit-product-line').find('#message').length > 0) {
                                $('.wtai-edit-product-line').find('#message').remove();
                            }

                            $('<div id="message" class="wtai-error-notice error wtai-notice notice is-dismissible"><p>' + data.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                        }

                        $('.wtai-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');
                    } else {
                        if (data.results) {
                            if (submittype == 'bulk_transfer') {

                                $.each(data.results[$('#wtai-edit-post-id').val()], function (post_field_type, post_field_value) {
                                    var textcount = '';
                                    var class_limit = '';
                                    switch (post_field_type) {
                                        case 'product_description':
                                        case 'product_excerpt':

                                            break;
                                        default:

                                            var source_string_count = post_field_value['count'];
                                            var count = source_string_count + '/' + WTAI_OBJ.text_limit[post_field_type];
                                            count = '<span class="wtai-char-count">' + WTAI_OBJ.char.replace('%char%', count) + '</span>';
                                            if (parseInt(source_string_count) > parseInt(WTAI_OBJ.text_limit[post_field_type])) {
                                                class_limit = 'over_limit';
                                            }
                                            textcount = textcount + count + ' | ';
                                            break;
                                    }

                                    var source_word_count = post_field_value['words'];
                                    var words = source_word_count;
                                    words = '<span class="word-count">' + WTAI_OBJ.words.replace('%words%', words) + '</span>';
                                    textcount = textcount + words;

                                    var content = data.results[$('#wtai-edit-post-id').val()][post_field_type]['text'];
                                    content = $('<div>').html(content);
                                    content.find('.wtai-highlight, .wtai-highlight2').contents().unwrap();
                                    var htmlContent = content.html();

                                    var generatedText = '';
                                    if (post_field_type == 'product_description' || post_field_type == 'product_excerpt') {
                                        generatedText = htmlContent;
                                    }
                                    else {
                                        //generatedText = htmlContent.replace(/\n/g, '<br>');
                                        generatedText = htmlContent;
                                        generatedText = wtaiRemoveLastBr(generatedText);
                                    }

                                    var generatedCharCount = 0;
                                    var generatedCharCountCredit = 0;
                                    if (post_field_type == 'product_description' || post_field_type == 'product_excerpt') {
                                        generatedCharCount = data.results[$('#wtai-edit-post-id').val()][post_field_type]['string_count'];
                                        generatedCharCountCredit = data.results[$('#wtai-edit-post-id').val()][post_field_type]['string_count_credit'];
                                    }
                                    else {
                                        generatedCharCount = $('#wtai-product-details-' + post_field_type).find('.wtai-generate-value-wrapper .wtai-char-counting .wtai-char-count').attr('data-count');
                                        generatedCharCountCredit = generatedCharCount;
                                    }

                                    var generatedWordCount = $('#wtai-product-details-' + post_field_type).find('.wtai-generate-value-wrapper .wtai-char-counting .word-count').attr('data-count');

                                    $('#wtai-product-details-' + post_field_type).find('.wtai-current-value-wrapper').find('.wtai-current-text').find('p').html(generatedText);

                                    if ( post_field_type == 'page_title' || post_field_type == 'page_description' || post_field_type == 'product_description' || post_field_type == 'product_excerpt' || post_field_type == 'open_graph' ) {
                                        generatedCharCount = $('#wtai-product-details-' + post_field_type).find('.wtai-current-value .wtai-text-message').text().trim().length;
                                    }

                                    $('#wtai-product-details-' + post_field_type).find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.wtai-char-count').html(generatedCharCount);
                                    $('#wtai-product-details-' + post_field_type).find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.wtai-char-count').attr('char-count-credit', generatedCharCountCredit);
                                    $('#wtai-product-details-' + post_field_type).find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.word-count').html(generatedWordCount);

                                    updateProductGridTransfer(post_field_type, htmlContent);

                                    var id = '';
                                    if ($('#wtai-product-details-' + post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0) {
                                        id = $('#wtai-product-details-' + post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                    } else if ($('#wtai-product-details-' + post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0) {
                                        id = $('#wtai-product-details-' + post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                    }

                                    if (id != '') {
                                        updateHiddentext(id);
                                    }
                                });

                                rewrite_toggle_credit_behavior();
                            }

                            $.each(data.results, function (post_id, post_fields) {
                                $.each(post_fields, function (post_field, post_values) {
                                    var table_row_object = $('#wtai-table-list-' + post_id);
                                    if (post_field == 'generate_date' || post_field == 'transfer_date') {
                                        table_row_object.find('.wtai_' + post_field).html(post_values);
                                    } else {
                                        table_row_object.find('.' + post_field).html(post_values['trim']);
                                        table_row_object.find('.' + post_field).attr('data-text', post_values['text']);
                                        if (post_field.indexOf('wtai_') !== -1) {
                                            var nonwta = post_field.replace('wtai_', '');
                                            if (table_row_object.find('.transfer_' + nonwta).find('.transfer_feature').hasClass('wtai-disabled-button')) {
                                                table_row_object.find('.transfer_' + nonwta).find('.transfer_feature').removeClass('wtai-disabled-button');
                                            }
                                        } else {
                                            var nonwta = post_field;
                                        }

                                        add_hover_preview_tooltip_in_grid( post_values['trim'], post_field, post_id );
                                        add_hover_preview_tooltip_in_grid( post_values['trim'], 'wtai_' + post_field, post_id );
                                    }
                                });
                            });
                        }
                    }

                    var is_premium = data.is_premium;
                    handle_single_product_edit_state(is_premium);
                    handle_density_premium_state(is_premium);
                } else {
                    setSingleTransferInProgress(false);

                    var message = '<p>' + WTAI_OBJ.access_denied + '</p>';
                    var class_name = 'error notice wtai-notice ';
                    if (message) {
                        $('<div id="message" class="' + class_name + ' is-dismissible">' + message + '</div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                    }
                }

                $('#postbox-container-2').find('.wtai-metabox-' + type).each(function () {
                    var data_object = $(this);
                    data_object.find('.wtai-columns-1').removeClass('wtai-loading-state');
                    if (data_object.find('.wtai-columns-3').find('.wp-editor-wrap').length > 0) {
                        data_object.find('.wtai-columns-3').find('.wp-editor-wrap').removeClass('wtai-loading-state');
                    } else {
                        data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').prop('disabled', false);
                    }

                    data_object.removeClass('wtai-disabled-click');

                    data_object.find('.wtai-transferred-status-label').hide();
                    data_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                    data_object.find('.wtai-single-transfer-btn').removeClass('wtai-has-data-to-transfer');

                    // hide review status
                    data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-comment-form').html('');
                    data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-label').html('');
                    data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite').addClass('hidden');

                    updateToolTipForTransferSingleButton(1);

                    var highlightEditorId = data_object.find('.wtai-columns-3').find('.wp_editor_trigger').attr('id');
                    if (highlightEditorId && tinymce.get(highlightEditorId)) {
                        setTimeout(function(editorId) {
                            scheduleHighlightOverlayUpdate(editorId);
                        }, 150, highlightEditorId);
                    }
                });

                $('#postbox-container-2').find('.wtai-metabox' + type).each(function () {
                    var data_object = $(this);
                    if (data_object.hasClass('wtai-metabox-update')) {
                        data_object.removeClass('wtai-metabox-update');
                    }
                });

                after_transfer_review_state();

                bulk_transfer_button_behavior();
                handle_save_button_state();

                $('.wtai-top-loader-current-status-txt').html( '' );

                $('.wtai-ai-logo').removeClass('wtai-hide-force-transfer');
                $('.wtai-global-loader').removeClass('wtai-is-active-force-transfer');

                $('.wtai-ai-logo').removeClass('wtai-hide');
                $('.wtai-global-loader').removeClass('wtai-is-active');

                $('.wtai-page-generate-all').removeClass('wtai-force-disabled');
            },
            error: handleSingleTransferAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    });

    $(document).on('click.wtai', '.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-alt-btn', function () {
        popupGenerateCompleted('hide');
        $('#wtai-restore-global-setting-completed').hide();

        if ($(this).hasClass('wtai-disabled-button')) {
            return;
        }

        if ($(this).hasClass('wtai-processing-disabled-button')) {
            return;
        }

        if ($('#message-alt-error.error').length) {
            $('#message-alt-error.error').remove();
        }

        clearSingleTransferNetworkErrorMessage();

        $('.wtai-ai-logo').addClass('wtai-hide');
        $('.wtai-global-loader').addClass('wtai-is-active');

        $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');

        var data_object = $(this).closest('.wtai-image-alt-metabox');
        var attachment_id = $(this).attr('data-image-id');
        var product_id = $(this).attr('data-product-id');
        var text_id = $(this).attr('data-id');
        var alt_text = data_object.find('.wtai-wp-editor-setup-alt').val();

        if (alt_text != '') {
            $('.wtai-single-transfer-btn').addClass('wtai-processing-disabled-button');
            $('.wtai-single-transfer-alt-btn').addClass('wtai-processing-disabled-button');
            setSingleTransferInProgress(true);

            var values = [];
            var value = {
                attachment_id: attachment_id,
                text_id: text_id,
                alt_text: alt_text,
            }
            values.push(value);

            var api_publish = 1;
            var submittype = 'transfer';

            handle_alt_text_save_and_transfer(product_id, values, api_publish, submittype);
        }
    });

    function handle_alt_text_save_and_transfer(product_id, values, api_publish, submittype, callback) {        
        if( product_id === undefined || product_id === null || product_id === '' ){
            if( $('#wtai-edit-post-id').length > 0 ){
                product_id = $('#wtai-edit-post-id').val();
            }
        }

        var date = new Date();
        var offset = date.getTimezoneOffset();

        $('#postbox-container-2 .wtai-alt-writetext-metabox').addClass('wtai-disabled-click');

        var wtai_nonce = get_product_edit_nonce();

        $('.wtai-ai-logo').addClass('wtai-hide-force-transfer');
        $('.wtai-global-loader').addClass('wtai-is-active-force-transfer');

        if( api_publish == 1 ){
            $('.wtai-top-loader-current-status-txt').html( WTAI_OBJ.transferringTextLabel );
        } else {
            $('.wtai-top-loader-current-status-txt').html( WTAI_OBJ.savingTextLabel );
        }

        $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_transfer_image_alt_text',
                browsertime: offset,
                product_id: product_id,
                data_values: values,
                publish: api_publish,
                submittype: submittype,
                wtai_nonce: wtai_nonce,
            },
            success: function (data) {
                $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');
                
                if (typeof callback === 'function') {
                    $('.wtai-single-transfer-alt-btn').removeClass('wtai-processing-disabled-button');
                } else {
                    $('.wtai-single-transfer-alt-btn').removeClass('wtai-processing-disabled-button');
                    $('.wtai-single-transfer-btn').removeClass('wtai-processing-disabled-button');
                    $('.wtai-bulk-button-text').removeClass('wtai-processing-disabled-button');
                }

                $('#postbox-container-2 .wtai-alt-writetext-metabox').removeClass('wtai-disabled-click');

                if (data.access) {
                    if (data.message) {
                        setSingleTransferInProgress(false);

                        if (data.message == 'expire_token') {
                            if ($('.wtai-edit-product-line').find('#message-alt-error').length > 0) {
                                $('.wtai-edit-product-line').find('#message-alt-error').remove();
                            }
                            $('<div id="message-alt-error" class="error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.expire_token + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                        } else {
                            if ($('.wtai-edit-product-line').find('#message-alt-error').length > 0) {
                                $('.wtai-edit-product-line').find('#message-alt-error').remove();
                            }
                            $('<div id="message-alt-error" class="error notice wtai-notice is-dismissible"><p>' + data.message + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                        }

                        $('.wtai-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');
                    } else {
                        if (data.results) {
                            if (submittype == 'transfer') {
                                $.each(values, function (value_index, alt_data) {
                                    var attachment_id = alt_data.attachment_id;
                                    var text_id = alt_data.text_id;
                                    var generated_text = alt_data.alt_text;

                                    var data_object = $('.wtai-image-alt-metabox-' + attachment_id);

                                    // Transfer to WP platform
                                    var generatedCharCount = 0;
                                    var generatedCharCountCredit = 0;

                                    generatedCharCount = data_object.find('.wtai-generate-value-wrapper .wtai-char-counting .wtai-char-count').attr('data-count');
                                    generatedCharCountCredit = generatedCharCount;

                                    var generatedWordCount = data_object.find('.wtai-generate-value-wrapper .wtai-char-counting .word-count').attr('data-count');

                                    data_object.find('.wtai-current-value-wrapper').find('.wtai-current-text').find('p').html(generated_text);
                                    data_object.find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.wtai-char-count').html(generatedCharCount);
                                    data_object.find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.wtai-char-count').attr('char-count-credit', generatedCharCountCredit);
                                    data_object.find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.word-count').html(generatedWordCount);

                                    data_object.find('.wtai-alt-transferred-status-label').hide();
                                    data_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                                    data_object.find('.wtai-single-transfer-btn').removeClass('wtai-has-data-to-transfer');

                                    var image_elem_id = data_object.find('.wtai-wp-editor-setup-alt').attr('id');
                                    updateHiddentextTexarea(image_elem_id);
                                });

                                if( data.transfer_date != '' ){
                                    if( $('#the-list').find('#wtai-table-list-' + product_id).length > 0 ){
                                        $('#the-list').find('#wtai-table-list-' + product_id).find('.wtai_transfer_date').html(data.transfer_date);
                                    }
                                }

                                updateToolTipForTransferSingleButton(1);
                            }
                            else {
                                $.each(values, function (value_index, alt_data) {
                                    var attachment_id = alt_data.attachment_id;
                                    var data_object = $('.wtai-image-alt-metabox-' + attachment_id);
                                    var image_elem_id = data_object.find('.wtai-wp-editor-setup-alt').attr('id');

                                    updateHiddentextTexarea(image_elem_id);
                                });
                            }

                            bulk_transfer_button_behavior();
                            handle_save_button_state();
                            after_transfer_review_state();
                        }
                    }
                } else {
                    setSingleTransferInProgress(false);

                    $('#message-alt-error').remove();

                    var message = '<p>' + WTAI_OBJ.access_denied + '</p>';
                    var class_name = 'error notice wtai-notice ';
                    if (message) {
                        $('<div id="message-alt-error" class="' + class_name + ' is-dismissible">' + message + '</div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
                    }
                }

                if (typeof callback === 'function') {
                } else {
                    $('.wtai-ai-logo').removeClass('wtai-hide');
                    $('.wtai-global-loader').removeClass('wtai-is-active');
                }

                $('.wtai-ai-logo').removeClass('wtai-hide-force-transfer');
                $('.wtai-global-loader').removeClass('wtai-is-active-force-transfer');

                $('.wtai-top-loader-current-status-txt').html( '' );

                $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');
            },
            error: handleSingleTransferAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;

                if (typeof callback === 'function') {
                    callback();
                }
            }
        });
    }

    function initializeToolTipForGenerateFilter() {
        $(document).trigger('wtai_initialize_generate_filter_tooltip');
    }

    function initializeToolTipForSingleTransferButtons() {
        try {
            $('.wtai-single-transfer-btn').each(function () {
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        $(this).tooltipster('destroy');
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
                    content: '...',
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

                //enable this by default
                $(this).tooltipster('disable');
            });
        }
        catch (err) {
        }
    }

    function updateToolTipForTransferSingleButton(isEnabled = 1) {
        try {
            $('.wtai-single-transfer-btn').each(function () {
                var tooltipMessage = WTAI_OBJ.tooltipActiveTransferSingle;
                if ($(this).hasClass('wtai-disabled-button')) {
                    tooltipMessage = WTAI_OBJ.tooltipInactiveTransferSingle;
                }

                $(this).tooltipster('content', tooltipMessage);

                if (isEnabled == 1) {
                    $(this).tooltipster('enable');
                }
                else {
                    $(this).tooltipster('disable');
                }
            });
        }
        catch (e) {
        }
    }

    initializeDisabledGenerateFieldTooltip();

    function initializeDisabledGenerateFieldTooltip() {
        $('.wtai-generate-disable-overlay-wrap').each(function () {
            try{
                if( $(this).hasClass('tooltipstered') ){
                    $(this).tooltipster('destroy');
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
        });
    }

    function after_transfer_review_state() {
        var transfer_ctr = 0;
        var field_ctr = 0;
        $('#postbox-container-2').find('.wtai-metabox').each(function () {
            var data_object = $(this);
            if (data_object.find('.wtai-api-data-text-id').val() != '' && data_object.find('.wtai-transferred-status-label').is(':visible') == false) {
                transfer_ctr++;
            }

            field_ctr++;
        });

        // Count alt text image if transferred.
        $('#postbox-container-2').find('.wtai-image-alt-metabox').each(function () {
            var data_object = $(this);
            if (data_object.find('.wtai-api-data-image_alt_text_id').val() != '' && data_object.find('.wtai-alt-transferred-status-label').is(':visible') == false) {
                transfer_ctr++;
            }

            field_ctr++;
        });

        //console.log( 'transfer counter ' + transfer_ctr );
        //console.log( 'field counter ' + field_ctr );

        if (transfer_ctr == field_ctr) {
            //check mark as reviewed
            $('.wtai-review-check').prop('checked', true);
            $('.wtai-review-check').prop('disabled', true);
            $('.wtai-review-check').closest('.wtai-review-wrapper').addClass('wtai-review-wrapper-disabled');
        }
        else {
            var mark_review_state = $('.wtai-review-check').is(':checked');
            if (transfer_ctr > 0 && mark_review_state == true) {
                //check mark as reviewed
                $('.wtai-review-check').prop('checked', true);
            } else {
                //check mark as reviewed
                $('.wtai-review-check').prop('checked', false);
            }

            $('.wtai-review-check').prop('disabled', false);
            $('.wtai-review-check').closest('.wtai-review-wrapper').removeClass('wtai-review-wrapper-disabled');
        }
    }

    // Event after reset global settings
    $(document).on('wtai_single_edit_premium_state.wtai', function (e, args) {
        e.stopImmediatePropagation();

        //console.log('trigger is_premium', args);

        var is_premium = args.is_premium;        

        handle_single_product_edit_state(is_premium);
    });

    function hasRewriteText(){
        var hasDataText = false;
        $('#postbox-container-2').find('.wtai-metabox').each(function() {
            var content = $(this).find('.wtai-columns-1').find('.wtai-text-message').text();
            var cbChecked = $(this).find('.wtai-checkboxes').is(':checked');
           
            if ( content.trim() != '' && cbChecked ) {
                hasDataText = true;                
            }
        });

        // If alt text is not empty and checked, lets also assume that data is available for rewrite.
        $('#postbox-container-2').find('.wtai-image-alt-metabox').each(function () {
            var cbChecked = $(this).find('.wtai-checkboxes-alt').is(':checked');
            var content = $(this).find('.wtai-current-value').find('.wtai-text-message').text();

            if (content.trim() != '' && cbChecked) {
                hasDataText = true;
            }
        });

        return hasDataText;
    }

    function handle_single_product_edit_state(is_premium) {
        WTAI_OBJ.is_premium = is_premium;

        // Bypass premium features
        if (WTAI_OBJ.current_user_can_generate == '0') {
            $('.wtai-disable-premium-feature').removeClass('wtai-disable-premium-feature');
            return;
        }

        if (is_premium == '1') {
            //general premium bandges
            $('.wtai-premium-wrap').addClass('wtai-hide-premium-feature');

            //ads
            //$('.wtai-ads-placeholder-wrap').addClass('wtai-hide-premium-feature');

            //highlight cb
            $('.wtai-highlight-premium-dummy-cb-wrap').hide();
            $('.wtai-highlight-cb-wrap').show();
            $('.wtai-highlight-premium-dummy-cb').attr('highlight-force-disable', 'no');

            //reference product
            $('.wtai-reference-product-label-wrapper').removeClass('wtai-disable-premium-feature');
            $('.wtai-reference-product-wtai-select-wrapper').removeClass('wtai-disable-premium-feature');

            var generationType = $('input[name="wtai_cta_generate_type"]:checked').val();
            if (generationType != 'rewrite') {
                $('.wtai-custom-style-ref-prod').prop('disabled', false);
            }

            //rewrite
            $('.wtai-cta-radio-label-rewrite').removeClass('wtai-disable-premium-feature');
            $('.wtai-cta-radio-label-rewrite').removeClass('wtai-disable-premium-feature-beige');

            if( hasRewriteText() ){
                $('#wtai-cta-generate-type-rewrite').prop('disabled', false);
            }

            //bulk action
            $('.wtai-bulk-action-option-wrap').removeClass('wtai-disable-non-pro-options-wrap');

            //body global flex class
            $('body').removeClass('wtai-premium-badge-displayed');

            //grid transfer
            if ($('.wp-list-table .wtai-cwe-action-button.wtai-cwe-action-button-transfer').length > 0) {
                $('.wp-list-table .wtai-cwe-action-button.wtai-cwe-action-button-transfer').removeClass('wtai-hidden-transfer-link');
            }
            else {
                //$('.wp-list-table tr td.has-row-actions .row-actions').append('<span class="transfer"> | <a href="#" class="wtai-cwe-action-button wtai-cwe-action-button-transfer" data-action="transfer">' + WTAI_OBJ.transfer_btn_label + '</a></span>');
            }

            // Disable keyword optimization related buttons.
            $('.wtai-keyword-analysis-options-wrap .wtai-view-current-pipeline-btn').removeClass('wtai-disabled-premium-button');
            $('.wtai-keyword-analysis-options-wrap .wtai-keyword-optimization-start-analysis-btn').removeClass('wtai-disabled-premium-button');
            $('.wtai-keyword-search-intent-option-list .wtai-keyword-search-intent-option-item').removeClass('wtai-disabled-premium-button');
            $('.wtai-keyword-auto-generate-label').removeClass('wtai-disable-premium-feature');

            // Restart keyword analysis button.
            $('.wtai-keyword-analysis-options-wrap .wtai-restart-keyword-analysis-btn .wtai-restart-keyword-analysis-btn-label').text( $('.wtai-keyword-analysis-options-wrap .wtai-restart-keyword-analysis-btn').attr('data-label1') );

            // Auto generate keyword after KO checkbox.
            $('.wtai-keyword-auto-generate-cb').prop('disabled', false);

            $('.wtai-traffic-potential-wrap').not('.wtai-has-data').each(function() {
                // Update the text of each filtered element
                $(this).text(WTAI_OBJ.pendingAnalysisLabel); // Replace with the desired text
            });

            $('.wtai-negative-keywod-link-wrap a').removeClass('wtai-disabled');       
        }
        else {
            //general premium bandges
            $('.wtai-premium-wrap').removeClass('wtai-hide-premium-feature');

            $('.wtai-premium-wrap').each(function(){
                var memebership_type = $(this).attr('data-type');
                if( memebership_type != 'FreeTrial' ){
                    $('.wtai-premium-wrap').removeClass('wtai-force-hide-premium-feature');
                }                
            });  

            //highlight cb
            $('.wtai-highlight-premium-dummy-cb-wrap').show();
            $('.wtai-highlight-cb-wrap').hide();
            $('.wtai-highlight-premium-dummy-cb').attr('highlight-force-disable', 'yes');

            //reference product
            $('.wtai-reference-product-label-wrapper').addClass('wtai-disable-premium-feature');
            $('.wtai-reference-product-wtai-select-wrapper').addClass('wtai-disable-premium-feature');
            $('.wtai-custom-style-ref-prod').prop('disabled', true);
            $('.wtai-custom-style-ref-prod').prop('checked', false).trigger('change');

            //rewrite
            $('.wtai-cta-radio-label-rewrite').addClass('wtai-disable-premium-feature');
            $('.wtai-cta-radio-label-rewrite').addClass('wtai-disable-premium-feature-beige');
            $('#wtai-cta-generate-type-rewrite').prop('disabled', true);
            $('#wtai-cta-generate-type-rewrite').prop('checked', false);
            $('#wtai-cta-generate-type-generate').prop('checked', true);

            //bulk action
            $('.wtai-bulk-action-option-wrap').addClass('wtai-disable-non-pro-options-wrap');

            //body global flex class
            $('body').addClass('wtai-premium-badge-displayed');

            //grid transfer
            if ($('.wp-list-table .wtai-cwe-action-button.transfer').length > 0) {
                $('.wp-list-table .wtai-cwe-action-button.transfer').addClass('wtai-hidden-transfer-link');
            }

            // Disable keyword optimization related buttons.
            $('.wtai-keyword-analysis-options-wrap .wtai-view-current-pipeline-btn').addClass('wtai-disabled-premium-button');
            $('.wtai-keyword-analysis-options-wrap .wtai-keyword-optimization-start-analysis-btn').addClass('wtai-disabled-premium-button');
            $('.wtai-keyword-search-intent-option-list .wtai-keyword-search-intent-option-item').addClass('wtai-disabled-premium-button');
            $('.wtai-keyword-auto-generate-label').addClass('wtai-disable-premium-feature');

            // Restart keyword analysis button.
            $('.wtai-keyword-analysis-options-wrap .wtai-restart-keyword-analysis-btn .wtai-restart-keyword-analysis-btn-label').text( $('.wtai-keyword-analysis-options-wrap .wtai-restart-keyword-analysis-btn').attr('data-label2') );

            // Auto generate keyword after KO checkbox.
            $('.wtai-keyword-auto-generate-cb').prop('disabled', true);

            $('.wtai-negative-keywod-link-wrap a').addClass('wtai-disabled');

            $('.wtai-traffic-potential-wrap').not('.wtai-has-data').each(function() {
                // Update the text of each filtered element
                $(this).text(WTAI_OBJ.premiumOnlyLabel); // Replace with the desired text
            });
        }

        // Refresh styling for bulk options.
        setTimeout( function(){
            disable_bulk_non_pro_options();
        }, 50 );
    }

    $(document).on('wtai_single_edit_density_premium_state.wtai', function (e, args) {
        e.stopImmediatePropagation();

        var is_premium = args.is_premium;

        handle_density_premium_state(is_premium);
    });

    function handle_density_premium_state(is_premium) {
        // Bypass premium features
        if (WTAI_OBJ.current_user_can_generate == '0') {
            return;
        }

        if (is_premium == '1') {
            //handle density
            $('.wtai-keyword-analysis-options-wrap .wtai-semantic-keyword.active .wtai-per').removeClass('wtai-per-force-hide');
            $('.wtai-keyword-analysis-options-wrap .wtai-target-wtai-keywords-list-wrapper .result .wtai-per').removeClass('wtai-per-force-hide');
        }
        else {
            //handle density
            $('.wtai-keyword-analysis-options-wrap .wtai-semantic-keyword.active .wtai-per').addClass('wtai-per-force-hide');
            $('.wtai-keyword-analysis-options-wrap .wtai-target-wtai-keywords-list-wrapper .result .wtai-per').addClass('wtai-per-force-hide');
        }
    }

    // Start: Extension status popup hover functionality.
    var hoverExtensionTimeout;

    $('.wtai-rewrite-checking-label').on('click', function (e) {
        // Don't toggle if clicking inside the popup
        if ($(e.target).closest('.wtai-status-popup-info').length) {
            return;
        }
        var $currentLabel = $(this);
        // Close all other popups before toggling this one
        $('.wtai-rewrite-checking-label').not($currentLabel).removeClass('hover');
        $currentLabel.toggleClass('hover');
    }).on('mouseenter', function () {
        // Clear any pending close timeout
        clearTimeout(hoverExtensionTimeout);
        var $currentLabel = $(this);
        // Close all other popups before opening this one
        $('.wtai-rewrite-checking-label').not($currentLabel).removeClass('hover');
        $currentLabel.addClass('hover');
    }).on('mouseleave', function (e) {
        var $label = $(this);
        var $popup = $label.find('.wtai-status-popup-info');
        
        // Always set timeout on mouseleave, but check if mouse is still outside after delay
        hoverExtensionTimeout = setTimeout(function() {
            // Check if mouse is still outside both label and popup
            if (!$label.is(':hover') && !$popup.is(':hover')) {
                $label.removeClass('hover');
            }
        }, 300);
    });

    // Also handle mouseenter on the popup itself to keep it open
    $('.wtai-rewrite-checking-label .wtai-status-popup-info').on('mouseenter', function () {
        clearTimeout(hoverExtensionTimeout);
        var $currentLabel = $(this).closest('.wtai-rewrite-checking-label');
        // Close all other popups before keeping this one open
        $('.wtai-rewrite-checking-label').not($currentLabel).removeClass('hover');
        $currentLabel.addClass('hover');
    }).on('mouseleave', function () {
        var $label = $(this).closest('.wtai-rewrite-checking-label');
        var $popup = $(this);
        
        // Always set timeout on mouseleave, but check if mouse is still outside after delay
        hoverExtensionTimeout = setTimeout(function() {
            if (!$label.is(':hover') && !$label.find('.wtai-status-popup-info').is(':hover')) {
                $label.removeClass('hover');
            }
        }, 300);
    });

    // Prevent clicks inside popup from closing it
    $('.wtai-status-popup-info').on('click', function (e) {
        e.stopPropagation();
    });

    // Remove hover class when clicking outside (immediate close)
    $(document).on('click.wtai', function (e) {
        // Check if click is outside both the label and the popup
        var $clickedElement = $(e.target);
        var isInsideLabel = $clickedElement.closest('.wtai-rewrite-checking-label').length > 0;
        var isInsidePopup = $clickedElement.closest('.wtai-status-popup-info').length > 0;
        
        if (!isInsideLabel && !isInsidePopup) {
            clearTimeout(hoverExtensionTimeout);
            $('.wtai-rewrite-checking-label').removeClass('hover');
        }
    });
    // End of extension status popup hover functionality.

    $(document).on('click.wtai', '.wtai-alt-image', function () {
        var imgSource = $(this).attr('data-popimage');
        $('.wtai-image-popup').find('img').attr('src', imgSource);
        $('.wtai-image-popup').toggleClass('show');
    });

    $(document).on('click.wtai', '.wtai-btn-close-popup', function (e) {
        $('.wtai-image-popup').find('img').attr('src', '');
        $('.wtai-image-popup').removeClass('show');
        e.preventDefault();
    });

    $(document).on('click.wtai', '.wtai-image-popup', function (e) {
        if (e.target !== this)
            return;

        // Your code to close the popup goes here
        $('.wtai-image-popup').find('img').attr('src', '');
        $(this).removeClass('show');
    });

    $(document).on('click.wtai', '.wtai-submit-extension-review-btn', function (e) {
        e.preventDefault();

        var btn = $(this);
        var field_type = btn.attr('data-type');
        var product_id = btn.attr('data-product-id');

        var review_ids = [];
        $(this).closest('.wtai-status-popup-info-main').find('.wtai-ext-review-id').each(function () {
            review_ids.push($(this).val());
        });

        var wtai_nonce = get_product_edit_nonce();

        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        btn.prop('disabled', true);

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_tag_extension_review_as_done',
                field_type: field_type,
                product_id: product_id,
                review_ids: review_ids.join(','),
                wtai_nonce: wtai_nonce
            },
            success: function (data) {
                btn.closest('.wtai-status-postheader').find('.wtai-rewrite-checking-label').removeClass('hover');
                btn.closest('.wtai-status-postheader').find('.wtai-rewrite-checking-label').addClass('hidden');

                btn.prop('disabled', false);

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

    //Keyword filter
    $(document).on('click.wtai', '.wtai-sort-ideas-select-volume', function () {
        var checkedValue = $('input[name=volume_sort]:checked').val();
        $('.wtai-sort-ideas-select-difficulty').removeClass('high');
        $('.wtai-sort-ideas-select-difficulty').removeClass('low');
        if (checkedValue == 'desc') {
            $('.wtai-volume-difficulty-dropdown').find('.volume-sort-asc').trigger('click');
            $(this).removeClass('desc');
            $(this).addClass('asc');
        } else {
            $('.wtai-volume-difficulty-dropdown').find('.volume-sort-desc').trigger('click');
            $(this).removeClass('asc');
            $(this).addClass('desc');
        }
    });

    $(document).on('click.wtai', '.wtai-sort-ideas-select-difficulty', function () {
        var checkedValue = $('input[name=difficulty_sort]:checked').val();
        $('.wtai-sort-ideas-select-volume').removeClass('desc');
        $('.wtai-sort-ideas-select-volume').removeClass('asc');
        if (checkedValue == 'low') {
            $('.wtai-volume-difficulty-dropdown').find('.difficulty-sort-high').trigger('click');
            $(this).removeClass('low');
            $(this).addClass('high');
        } else {
            $('.wtai-volume-difficulty-dropdown').find('.difficulty-sort-low').trigger('click');
            $(this).removeClass('high');
            $(this).addClass('low');
        }
    });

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

                $(this).tooltipster('content', WTAI_OBJ.bulkKOFullAutomationDisabled);

                //disable this by default
                $(this).tooltipster('enable');
            });
        }
        catch (err) {

        }
    }

    $(document).on('click.wtai', '.wtai-cta-radio-option-label', function (e) {
        if ($(this).hasClass('disabled')) {
            e.preventDefault();
            // Stop the event from propagating to the associated input
            e.stopPropagation();
        }
    });

    function handle_generate_button_state() {
        var checkedFields = $('#postbox-container-2 .wtai-metabox .postbox-header .wtai-checkboxes:checked').length;
        var checkedAltImages = $('.wtai-image-alt-metabox .wtai-checkboxes-alt:checked').length;

        var totalChecked = parseInt(checkedFields) + parseInt(checkedAltImages);

        if (totalChecked > 0) {
            $('.wtai-page-generate-all').removeClass('disabled');
            $('.wtai-page-generate-all').removeClass('wtai-generating');
        }
        else {
            $('.wtai-page-generate-all').addClass('disabled');
            $('.wtai-page-generate-all').removeClass('wtai-generating');
        }

        handlingTooltipForDisableGenerateButton();
    }

    function handle_generate_and_select_all_state(is_premium) {
        if ($('.wtai-image-alt-metabox .wtai-checkboxes-alt').length <= 0 ||
            $('.wtai-image-alt-metabox .wtai-checkboxes-alt:checked').length < $('.wtai-image-alt-metabox .wtai-checkboxes-alt').length) {
            $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('checked', false);
        }
        else {
            $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('checked', true);
        }

        var checkedTotal = get_checked_product_text_type_total(is_premium);

        if (checkedTotal > 0) {
            $('.wtai-page-generate-all').removeClass('disabled');
            $('.wtai-generate-wrapper .toggle').removeClass('disabled');
        }

        update_product_select_all_checkbox_state(is_premium);
    }

    $(document).on('keyup.wtai', '.wtai-image-alt-metabox .wtai-wp-editor-setup-alt', function () {
        var parent = $(this).closest('.wtai-image-alt-metabox');
        var image_id = parent.attr('data-id');
        var image_elem_id = $(this).attr('id');
        var alt_text = $(this).val();

        $('#' + image_elem_id).closest('.wtai-image-alt-metabox').find('.wtai-data-new-text').remove();
        $('#' + image_elem_id).closest('.wtai-image-alt-metabox').find('.wtai-hidden-text').append('<div class="wtai-data-new-text" style="display:none">' + alt_text + '|</div>');

        typeCountMessageAltImage(image_id, alt_text);

        handle_save_button_state();
        handle_single_transfer_button_state();
        bulk_transfer_button_behavior();
        syncAltHighlightText( $(this) );
    });

    $(document).on('change.wtai', '.wtai-product-textfield-wrap .wtai-product-attr-cb', function (e) {
        //console.log('clicked change ' + $('.wtai-product-textfield-wrap .wtai-product-attr-cb:checked').length);

        if ($('.wtai-product-textfield-wrap .wtai-product-attr-cb:checked').length <= 0) {
            $('.wtai-product-textfield-wrap .wtai-product-attr-cb').css('border', '1px solid red');
        }
        else {
            $('.wtai-product-textfield-wrap .wtai-product-attr-cb').css('border', '');
        }
    });

    $(document).on('change.wtai', '.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb', function (e) {
        //console.log('clicked change ' + $('.wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb:checked').length);

        maybe_display_featured_image_tooltip(false);
    });

    function maybe_display_featured_image_tooltip(show) {
        var is_featured_image_checked = false;
        $('.wtai-tb-window-modal-generate .wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb:checked').each(function () {
            if ($(this).val() == 'wtai-featured-product-image') {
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

    $(document).on('click.wtai', '.wtai-action-bulk-image-process-cancel, .wtai-action-bulk-image-process-ok-cancel', function (e) {
        e.preventDefault();

        var loaderEstimatedTime = $('#wtai-loader-estimated-time');
        var bulkpopupwrapper = loaderEstimatedTime.find('.wtai-bulk-popup-wrapper');

        if (loaderEstimatedTime.is(':visible')) {
            $(this).closest('.wtai-loader-generate').remove();
        }

        if (loaderEstimatedTime.hasClass('no-pad-top')) {
            bulkpopupwrapper.removeClass('hidden');
            loaderEstimatedTime.removeClass('no-pad-top');
            loaderEstimatedTime.hide();
        }

        $('#wtai-preprocess-image-loader').hide();

        //added 2024.03.05
        $('#wpcontent').removeClass('preprocess-image');

        $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');

        reset_image_alt_local_data();

        var product_id = $('#wtai-edit-post-id').val();

        //reset text field states
        $('#postbox-container-2').find('.wtai-metabox .postbox-header .wtai-checkboxes').removeClass('disabled');
        $('#postbox-container-2').find('.wtai-metabox .postbox-header .wtai-checkboxes').prop('disabled', false);
        enforce_disabled_seo_metaboxes();
        $('#postbox-container-2').find('.wtai-metabox').removeClass('wtai-disabled-click');
        $('#postbox-container-2').find('.wtai-metabox').removeClass('wtai-bulk-process');
        $('#postbox-container-2').find('.wtai-metabox').removeClass('wtai-bulk-complete');
        $('#postbox-container-2').find('.wtai-metabox').addClass('wtai-loading-metabox');

        $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');
        show_ongoing_generation_tooltip('hide');

        getDataPerProductBlockInit(product_id, 0, 0);

        $('.wtai-image-alt-metabox').removeClass('wtai-error-upload');

        var button = $('.wtai-page-generate-all');
        button.removeClass('disabled');
        button.removeClass('wtai-generating');

        //disable grid checkbox
        if ($('#the-list tr#wtai-table-list-' + product_id).length > 0) {
            $('#the-list tr#wtai-table-list-' + product_id).find('.wtai-cwe-selected').prop('disabled', false);
            $('#the-list tr#wtai-table-list-' + product_id).find('.wtai-cwe-action-button.generate').removeClass('wtai-disabled-button');
            $('#the-list tr#wtai-table-list-' + product_id).find('.wtai-cwe-action-button.transfer').removeClass('wtai-disabled-button');
            $('#the-list tr#wtai-table-list-' + product_id).removeClass('wtai-processing');
        }

        $('#wtai-confirmation-proceed-image-loader .wtai-error-message-container').html('');
        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process').show();
        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-cancel').show();
        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ok-cancel').hide();

        $('#postbox-container-2 .wtai-checkboxes-alt').prop('disabled', false);

        $('#wtai-confirmation-proceed-image-loader').hide();

        $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis', '0');

        if( $('.wtai-keyword-optimization-status-wrap').is(':visible') ){
            $('.wtai-action-bulk-image-process-ko-cancel').trigger('click');
        }

        $('.wtai-wp-filter').removeClass('wtai-filter-loading');

        $('.wtai-bulk-button-transfer-text').removeClass('wtai-disabled-during-generation');
    });

    $(document).on('click.wtai', '.wtai-action-bulk-image-process', function (e) {
        e.preventDefault();

        var button = $('.wtai-page-generate-all');

        var loaderEstimatedTime = $('#wtai-loader-estimated-time');
        var bulkpopupwrapper = loaderEstimatedTime.find('.wtai-bulk-popup-wrapper');

        if (loaderEstimatedTime.is(':visible')) {
            $(this).closest('.wtai-loader-generate').remove();
        }

        if (loaderEstimatedTime.hasClass('no-pad-top')) {
            bulkpopupwrapper.removeClass('hidden');
            loaderEstimatedTime.removeClass('no-pad-top');
            loaderEstimatedTime.hide();
        }

        $('#wtai-confirmation-proceed-image-loader').hide();

        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        $('#postbox-container-2 .wtai-checkboxes-alt').prop('disabled', false);

        button.addClass('wtai-pre-process-image-done');
        button.removeClass('disabled');
        button.removeClass('wtai-force-disabled');
        button.removeClass('wtai-generating');
        button.trigger('click'); //lets retrigger the click since all is well

        setDoNotShowImageInvalidPopup();
    });

    $(document).on('click.wtai', '.wtai-action-bulk-image-process-bulk-cancel, .wtai-action-bulk-image-process-bulk-ok-cancel', function (e) {
        e.preventDefault();

        reset_image_alt_local_data();
        reset_image_bulk_alt_local_data();

        maybeReenablePendingBulkIds([]);

        $('#wtai-preprocess-image-loader').hide();
        //added 2024.03.05
        $('#wpcontent').removeClass('preprocess-image');

        $('#TB_closeWindowButton').click();
        $('#wtai-confirmation-proceed-image-bulk-loader').hide();
    });

    $(document).on('click.wtai', '.wtai-action-bulk-image-process-bulk', function (e) {
        e.preventDefault();

        var bulk_modal_type = $(this).attr('data-bulk-modal-type');

        var button = $('#wtai-generate-bulk-btn');
        if( bulk_modal_type == 'bulk_generate' ){
            button = $('.wtai-generate-only-bulk-btn');
        } else if( bulk_modal_type == 'bulk_ko_only' ){
            button = $('.wtai-generate-bulk-ko-only-btn');
        } else if( bulk_modal_type == 'bulk_full_automation' ){
            button = $('.wtai-generate-full-automation-bulk-btn');
        }

        $('#wtai-confirmation-proceed-image-bulk-loader').hide();

        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        button.prop('disabled', false);
        button.addClass('wtai-pre-process-image-done');
        button.removeClass('disabled');
        button.trigger('click'); //lets retrigger the click since all is well
    });

    function isDoingKOAnalysis() {
        var button = $('.wtai-page-generate-all');

        // Get keyword optimization settings if it is enabled.
        var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;
        var is_doing_keyword_analysis = parseInt(button.attr('data-is-doing-keyword-analysis'));

        if (isNaN(is_doing_keyword_analysis)) {
            is_doing_keyword_analysis = 0;
        }

        if (auto_generate_after_ko == 1 && is_doing_keyword_analysis == 1) {
            return 1;
        }

        return 0;
    }

    // Batch image upload
    function process_image_upload_single(product_id, altimages, includeFeaturedImage, generate_only, batch_no = 1) {
        var wtai_nonce = get_product_edit_nonce();

        var date = new Date();
        var offset = date.getTimezoneOffset();
        var button = $('.wtai-page-generate-all');

        if (window.currentAltImageBatch == 0) {
            $('.wtai-image-alt-metabox').removeClass('wtai-error-upload');
            $('#postbox-container-2 .wtai-checkboxes-alt').prop('disabled', true);
        }

        var has_normal_field_type = 0;
        if ($('#postbox-container-2 .postbox.wtai-metabox .wtai-checkboxes:checked').length > 0) {
            has_normal_field_type = 1;
        }

        // Hide KO image related buttons.
        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ko').hide();
        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ko-cancel').hide();

        $('.wtai-keyword-optimization-start-analysis-btn').attr('data-force-ko-analysis', '0');

        //console.log('generate image analysis ', generate_only);
        // Remove empty altimages.
        altimages = altimages.filter(function(item) {
            return item !== null && item !== undefined && item !== '' && typeof item !== 'object' && item !== '[object Object]';
        });

        //console.log('altimages: ' + altimages.length, altimages);

        var is_doing_ko = isDoingKOAnalysis();
        if( generate_only == 1 ){
            is_doing_ko = 0;
        }

        if( is_doing_ko == 1 ){
            $('.wtai-single-edit-progress-bar-wrap').attr('data-is-doing-ko-image-processing', '1');
            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').html(WTAI_KEYWORD_OBJ.preparingImagesKOOnlyLabel);
        } else {
            $('.wtai-single-edit-progress-bar-wrap').attr('data-is-doing-ko-image-processing', '');
            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').html(WTAI_OBJ.preparingImagesLabel);
        }

        if( batch_no == 1 ){
            set_image_processing_counter( 0, altimages.length );
        }

        // Clean up the altImageIdsError array, remove duplicates, and only send valid IDs.
        window.altImageIdsError = [...new Set(window.altImageIdsError.filter(function(id) {
            return id !== null && 
                id !== undefined && 
                id !== '' && 
                typeof id !== 'object' && 
                id !== '[object Object]';
        }))];

        if( batch_no == 1 ){
            $('#wtai-preprocess-image-loader').attr('data-altimages', altimages.join(','));
            $('#wtai-preprocess-image-loader').attr('data-post-ids', product_id);
            $('#wtai-preprocess-image-loader').attr('data-bulk-modal-type', '');
            $('#wtai-preprocess-image-loader').attr('data-include-featured-image', includeFeaturedImage);
            $('#wtai-preprocess-image-loader').attr('data-is-doing-ko-analysis', 0);
            $('#wtai-preprocess-image-loader').attr('data-generate-only', generate_only);
            $('#wtai-preprocess-image-loader').attr('data-max-batch-no', 0);
            $('#wtai-preprocess-image-loader').attr('data-type', 'single');

            if( is_doing_ko == 1 ){
                $('.wtai-single-edit-progress-bar-wrap').attr('data-altimages', altimages.join(','));
                $('.wtai-single-edit-progress-bar-wrap').attr('data-post-ids', product_id);
                $('.wtai-single-edit-progress-bar-wrap').attr('data-bulk-modal-type', '');
                $('.wtai-single-edit-progress-bar-wrap').attr('data-include-featured-image', includeFeaturedImage);
                $('.wtai-single-edit-progress-bar-wrap').attr('data-is-doing-ko-analysis', 0);
                $('.wtai-single-edit-progress-bar-wrap').attr('data-generate-only', generate_only);
                $('.wtai-single-edit-progress-bar-wrap').attr('data-max-batch-no', 0);
            }
        }              
        
        $('#wtai-preprocess-image-loader').attr('data-batch-no', batch_no); 

        if( is_doing_ko == 1 ){
            $('.wtai-single-edit-progress-bar-wrap').attr('data-batch-no', batch_no); 
        }

        var is_images_checked = 1;
        if( $('#wtai-product-main-image').length > 0 ){
            is_images_checked = $('#wtai-product-main-image').is(':checked') ? 1 : 0;
        }

        if( $('.wtai-checkboxes-alt:checked').length > 0 ){
            is_images_checked = 1;
        }

        // Add processing in bulk transfer button.
        $('.wtai-bulk-button-transfer-text').addClass('wtai-disabled-during-generation');

        //console.log( 'is_images_checked: ' + is_images_checked );

        var ajaxData = {
            action: 'wtai_preprocess_images',
            product_id: product_id,
            browsertime: offset,
            altimages: altimages.join(','),
            includeFeaturedImage: includeFeaturedImage,
            wtai_nonce: wtai_nonce,
            has_normal_field_type: has_normal_field_type,
            isDoingKOAnalysis: is_doing_ko,
            batch_no: batch_no,
            upload_type: 'single',
            isImagesChecked: is_images_checked,
        };
        
        // pre process images first
        var date = new Date();
        var offset = date.getTimezoneOffset();
        processImageSingleAJAX = ajaxWithRetrySingleEdit({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: ajaxData,
            success: function (data) {
                var do_not_show_image_invalid_popup = data.do_not_show_image_invalid_popup;

                if( is_doing_ko == 1 ){
                    $('.wtai-single-edit-progress-bar-wrap').attr('data-is-doing-ko-image-processing', '');
                }

                set_image_processing_counter( data.processed_alt_image_ids.length, data.all_alt_image_ids.length );

                var next_batch_no = parseInt( batch_no ) + 1;
                var maxBatcheCount = parseInt( data.total_batches );

                $('#wtai-preprocess-image-loader').attr('data-max-batch-no', maxBatcheCount);

                //check if queue batches already finished
                if (next_batch_no <= maxBatcheCount) {
                    process_image_upload_single(product_id, [], includeFeaturedImage, generate_only, next_batch_no);
                }
                else {
                    var canProceed = true;
                    $('.wtai-image-invalid-popup-text-wrapper .wtai-do-not-show-image-invalid-popup-label').show();

                    if (data.alt_image_error_ids.length > 0) {
                        $('.wtai-global-loader').removeClass('wtai-is-active');
                        $('.wtai-ai-logo').removeClass('wtai-hide');                        

                        $('#wtai-confirmation-proceed-image-loader .wtai-error-message-container').html(data.error_message);

                        if ( data.success_ids.length <= 0 && has_normal_field_type == 0 ) {
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process').hide();
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-cancel').hide();
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ok-cancel').show();

                            if( parseInt( is_doing_ko ) == 1 ) {
                                $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ok-cancel').hide();
                                $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ko').first().show();
                                $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ko-cancel').first().show();

                                $('.wtai-keyword-optimization-start-analysis-btn').attr('data-force-ko-analysis', '1');
                            } else {
                                canProceed = false;

                                $('.wtai-image-invalid-popup-text-wrapper .wtai-do-not-show-image-invalid-popup-label').hide();
                            }
                        }
                        else {
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process').show();
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-cancel').show();
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ok-cancel').hide();
                        }

                        $.each(data.alt_image_error_ids,
                            function (index, alt_image_id) {
                                $('.wtai-image-alt-metabox-' + alt_image_id).addClass('wtai-error-upload');
                            }
                        );

                        $('#wtai-preprocess-image-loader').hide();

                        $('.wtai-single-edit-progress-bar-wrap').hide();

                        if( do_not_show_image_invalid_popup == '1' && canProceed == true ){
                            $('#postbox-container-2 .wtai-checkboxes-alt').prop('disabled', false);

                            $('#wtai-confirmation-proceed-image-loader .wtai-error-message-container').html('');
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process').show();
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-cancel').show();
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ok-cancel').hide();
                            
                            //$('#wtai-confirmation-proceed-image-loader').hide();

                            if( isSingleEditOpen() ){
                                $('.wtai-global-loader').addClass('wtai-is-active');
                                $('.wtai-ai-logo').addClass('wtai-hide');
                            }
                           
                            button.addClass('wtai-do-not-show-image-invalid-popup');
                            button.addClass('wtai-pre-process-image-done');
                            button.removeClass('disabled');
                            button.removeClass('wtai-generating');
                            button.removeClass('wtai-force-disabled');
                            button.trigger('click'); //lets retrigger the click since all is well
                        } else{
                            button.removeClass('wtai-do-not-show-image-invalid-popup');

                            //mcr 2024.03.06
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
                            }
                        }
                    }
                    else {
                        $('#postbox-container-2 .wtai-checkboxes-alt').prop('disabled', false);

                        $('#wtai-confirmation-proceed-image-loader .wtai-error-message-container').html('');
                        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process').show();
                        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-cancel').show();
                        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ok-cancel').hide();
                        
                        //$('#wtai-confirmation-proceed-image-loader').hide();

                        if( isSingleEditOpen() ){
                            $('.wtai-global-loader').addClass('wtai-is-active');
                            $('.wtai-ai-logo').addClass('wtai-hide');
                        }

                        button.addClass('wtai-pre-process-image-done');
                        button.removeClass('disabled');
                        button.removeClass('wtai-generating');
                        button.removeClass('wtai-force-disabled');
                        button.trigger('click'); //lets retrigger the click since all is well
                    }
                }

                processImageSingleAJAX = null;
            },
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        }, 3, 1000);

        processImageSingleAJAX.wtaiAjaxData = ajaxData;

        // Add the request to the array
        imageProcessAjaxArray.push(processImageSingleAJAX);
    }

    // Batch image upload
    function process_image_upload_bulk(product_id, altimages, includeFeaturedImage, is_doing_ko_analysis, parentModal, bulk_modal_type, batch_no = 1) {
        if( $('#wtai-confirmation-proceed-image-bulk-loader').is(':visible') ){
            return;
        }

        if( $('#wtai-confirmation-proceed-image-loader').is(':visible') ){
            return;
        }
        
        var wtai_nonce = get_product_bulk_nonce();

        var date = new Date();
        var offset = date.getTimezoneOffset();

        $('#wtai-confirmation-proceed-image-bulk-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-bulk').attr('data-bulk-modal-type', bulk_modal_type);

        var selectedFields = [];
        $('.wtai-tb-window-modal-generate .wtai-product-textfield-wrap .wtai-product-attr-cb:checked').each(function() {
            selectedFields.push($(this).val());
        });

        var is_alt_text_only = false;
        if (selectedFields.length == 1 && selectedFields[0] == 'alt_text' && bulk_modal_type != 'bulk_ko_only') {
            is_alt_text_only = true;
        }

        if( bulk_modal_type == 'bulk_ko_only' ){
            $('#wtai-preprocess-image-loader .wtai-loading-header-details span.wtai-bulk-generate-headline-txt-main').html(WTAI_OBJ.preparingImagesKOOnlyLabel);
        } else {
            $('#wtai-preprocess-image-loader .wtai-loading-header-details span.wtai-bulk-generate-headline-txt-main').html(WTAI_OBJ.preparingImagesLabel);
        }

        if( batch_no == 1 ){
            // Make altimages unique
            altimages = altimages.filter(function(item, pos) {
                return altimages.indexOf(item) == pos;
            });

            set_image_processing_counter( 0, altimages.length );
        }
      
        var has_normal_field_type = 1;
        if ( is_alt_text_only ) {
            has_normal_field_type = 0;
        }

        if( batch_no == 1 ){
            $('#wtai-preprocess-image-loader').attr('data-altimages', altimages.join(','));
            $('#wtai-preprocess-image-loader').attr('data-post-ids', product_id);
            $('#wtai-preprocess-image-loader').attr('data-bulk-modal-type', bulk_modal_type);
            $('#wtai-preprocess-image-loader').attr('data-include-featured-image', includeFeaturedImage);
            $('#wtai-preprocess-image-loader').attr('data-is-doing-ko-analysis', is_doing_ko_analysis);
            $('#wtai-preprocess-image-loader').attr('data-generate-only', '');
            $('#wtai-preprocess-image-loader').attr('data-max-batch-no', 0);
            $('#wtai-preprocess-image-loader').attr('data-type', 'bulk');
        }        

        $('#wtai-preprocess-image-loader').attr('data-batch-no', batch_no);        

        var ajaxData = {
            action: 'wtai_preprocess_images',
            product_id: product_id,
            browsertime: offset,
            altimages: altimages.join(','),
            includeFeaturedImage: includeFeaturedImage,
            wtai_nonce: wtai_nonce,
            isDoingKOAnalysis: is_doing_ko_analysis,
            batch_no: batch_no,
            upload_type: 'bulk',
            has_normal_field_type: has_normal_field_type,
        };

        processImageBulkAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: ajaxData,
            success: function (data) {
                if( data.message != '' && data.success == '0' ){
                    $('#wtai-preprocess-image-loader').hide();

                    $('#wpcontent').removeClass('preprocess-image');
                    
                    if (data.message == 'expire_token') {
                        if ($('.wtai-table-list-wrapper').find('#message').length > 0) {
                            $('.wtai-table-list-wrapper').find('#message').remove();
                        }
                        $('<div id="message" class="error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.expire_token + ' </p></div>').insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));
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
                } else {
                    set_image_processing_counter( data.processed_alt_image_ids.length, data.all_alt_image_ids.length );

                    var next_batch_no = parseInt( batch_no ) + 1;
                    var maxBatcheCount = parseInt( data.total_batches );

                    $('#wtai-preprocess-image-loader').attr('data-max-batch-no', maxBatcheCount);

                    //check if queue batches already finished
                    if (next_batch_no <= maxBatcheCount) {
                        process_image_upload_bulk(product_id, [], includeFeaturedImage, is_doing_ko_analysis, parentModal, bulk_modal_type, next_batch_no);
                    }
                    else {
                        if (data.alt_image_error_ids.length > 0) {
                            $('.wtai-global-loader').removeClass('wtai-is-active');
                            $('.wtai-ai-logo').removeClass('wtai-hide');

                            $('#wtai-preprocess-image-loader').hide();

                            $('#wpcontent').removeClass('preprocess-image');

                            $('#wtai-confirmation-proceed-image-bulk-loader .wtai-error-message-container').html(data.error_message);

                            if (data.success_ids.length <= 0 && is_alt_text_only) {
                                $('#wtai-confirmation-proceed-image-bulk-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-bulk').hide();
                                $('#wtai-confirmation-proceed-image-bulk-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-bulk-cancel').hide();
                                $('#wtai-confirmation-proceed-image-bulk-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-bulk-ok-cancel').show();

                            }
                            else {
                                $('#wtai-confirmation-proceed-image-bulk-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-bulk').show();
                                $('#wtai-confirmation-proceed-image-bulk-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-bulk-cancel').show();
                                $('#wtai-confirmation-proceed-image-bulk-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-bulk-ok-cancel').hide();
                            }

                            $('#wtai-confirmation-proceed-image-bulk-loader').show();
                        }
                        else {
                            $('#wtai-confirmation-proceed-image-bulk-loader .wtai-error-message-container').html('');
                            $('#wtai-confirmation-proceed-image-bulk-loader .wtai-loading-actions-container').show();
                            $('#wtai-confirmation-proceed-image-bulk-loader').hide();

                            $('.wtai-global-loader').addClass('wtai-is-active');
                            $('.wtai-ai-logo').addClass('wtai-hide');                            

                            if( bulk_modal_type == 'bulk_ko_only' ){
                                $('.wtai-generate-bulk-ko-only-btn').prop('disabled', false);
                                $('.wtai-generate-bulk-ko-only-btn').addClass('wtai-pre-process-image-done');
                                $('.wtai-generate-bulk-ko-only-btn').removeClass('disabled');
                                
                                parentModal.find('.wtai-generate-bulk-ko-only-btn').trigger('click');
                            } else {
                                $('.wtai-generate-bulk-btn').prop('disabled', false);
                                $('.wtai-generate-bulk-btn').addClass('wtai-pre-process-image-done');
                                $('.wtai-generate-bulk-btn').removeClass('disabled');
                                
                                parentModal.find('.wtai-generate-bulk-btn').trigger('click'); //lets retrigger the click since all is well
                            }                            
                        }
                    }
                }     
                
                processImageBulkAJAX = null;
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });

        processImageBulkAJAX.wtaiAjaxData = ajaxData;

        // Add the request to the array
        imageProcessAjaxArray.push(processImageBulkAJAX);
    }

    function fetchFreshImageAltTextFromAPI(recordId, from_generate, is_error = '0', refresh_credits = '0', fromRefreshPipeline = '0' ) {
        var wtai_nonce = get_product_edit_nonce();

        // Process alt text concurrent with the text generation.
        var date = new Date();
        var offset = date.getTimezoneOffset();
        var product_id = $('#wtai-edit-post-id').val();

        //console.log('recordId: ', recordId);
        
        fetchFreshTextAltFromAPIAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_get_alt_text',
                browsertime: offset,
                altimages: recordId,
                product_id: product_id,
                wtai_nonce: wtai_nonce,
                refresh_credits: refresh_credits,
            },
            success: function (data) {
                if (data.available_credit_label != '') {
                    $('.wtai-credit-available-wrap .wtai-credit-available').html(data.available_credit_label);
                }

                $('.wtai-image-alt-metabox').each(function () {
                    var meta_object = $(this);
                    var image_id = meta_object.attr('data-id');

                    if (meta_object.find('.wtai-checkboxes-alt').is(':checked')) {

                        var alt_data = null;

                        if (data.results[image_id] != null) {
                            alt_data = data.results[image_id];
                        }

                        if (meta_object.hasClass('wtai-error-upload') == false && alt_data != null && alt_data.altText != null) {
                            var alt_text = alt_data.altText.value;
                            var api_id = alt_data.altText.id;

                            var image_elem_id = meta_object.find('.wtai-wp-editor-setup-alt').attr('id');

                            meta_object.find('.wtai-wp-editor-setup-alt').prop('disabled', false);
                            meta_object.find('.wtai-checkboxes-alt').prop('disabled', false);
                            meta_object.find('.wtai-wp-editor-setup-alt').val('');
                            meta_object.find('.wtai-typing-cursor-alt-wrap').removeClass('wtai-shown');
                            meta_object.find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                            meta_object.find('.wtai-alt-transferred-status-label').removeClass('wtai-hide-not-transferred-label');
                            meta_object.find('.wtai-generated-status-label').html(WTAI_OBJ.generatedStatusText);
                            meta_object.find('#wtai-wp-field-input-image_alt_text_id').val(api_id);
                            meta_object.removeClass('wtai-loading-state');

                            if (is_error != '1') {
                                meta_object.addClass('wtai-bulk-complete');
                            }

                            if (from_generate == '1' && fromRefreshPipeline != '1') {
                                meta_object.find('.wtai-alt-transferred-status-label').show();
                            }

                            if( fromRefreshPipeline == '1' ){
                                meta_object.find('.wtai-alt-transferred-status-label').addClass('wtai-hide-not-transferred-label');
                                meta_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                            }

                            $('#' + image_elem_id).val(alt_text);

                            updateHiddentextTexarea(image_elem_id);
                            typeCountMessageAltImage(image_id, alt_text);

                            syncAltHighlightText( meta_object.find('.wtai-wp-editor-setup-alt') );
                        }
                        else {
                            if (from_generate != '1') {
                                var alt_text = meta_object.find('.wtai-wp-editor-setup-alt').val();

                                var image_elem_id = meta_object.find('.wtai-wp-editor-setup-alt').attr('id');

                                meta_object.find('.wtai-wp-editor-setup-alt').prop('disabled', false);
                                meta_object.find('.wtai-checkboxes-alt').prop('disabled', false);
                                meta_object.find('.wtai-wp-editor-setup-alt').val('');
                                meta_object.find('.wtai-typing-cursor-alt-wrap').removeClass('wtai-shown');
                                meta_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                                meta_object.find('.wtai-alt-transferred-status-label').addClass('wtai-hide-not-transferred-label');
                                meta_object.find('.wtai-generated-status-label').html(WTAI_OBJ.notGeneratedStatusText);
                                meta_object.find('.wtai-generate-disable-overlay-wrap').addClass('wtai-shown');
                                meta_object.removeClass('wtai-loading-state');
                                meta_object.addClass('wtai-bulk-complete');

                                $('#' + image_elem_id).val(alt_text);

                                updateHiddentextTexarea(image_elem_id);
                                typeCountMessageAltImage(image_id, alt_text);
                                syncAltHighlightText( meta_object.find('.wtai-wp-editor-setup-alt') );
                            }
                        }
                    }
                    else {
                        if (from_generate != '1') {
                            meta_object.addClass('wtai-bulk-complete');

                            var alt_data = null;

                            if (data.results[image_id] != null) {
                                alt_data = data.results[image_id];
                            }

                            if (meta_object.hasClass('wtai-error-upload') == false && alt_data != null) {
                                var alt_text = alt_data.altText.value;
                                var api_id = alt_data.altText.id;

                                var image_elem_id = meta_object.find('.wtai-wp-editor-setup-alt').attr('id');

                                meta_object.find('.wtai-wp-editor-setup-alt').prop('disabled', false);
                                meta_object.find('.wtai-checkboxes-alt').prop('disabled', false);
                                meta_object.find('.wtai-wp-editor-setup-alt').val('');
                                meta_object.find('.wtai-typing-cursor-alt-wrap').removeClass('wtai-shown');
                                meta_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                                meta_object.find('.wtai-alt-transferred-status-label').addClass('wtai-hide-not-transferred-label');
                                meta_object.find('.wtai-generated-status-label').html(WTAI_OBJ.generatedStatusText);
                                meta_object.find('#wtai-wp-field-input-image_alt_text_id').val(api_id);
                                meta_object.removeClass('wtai-loading-state');
                                meta_object.addClass('wtai-bulk-complete');

                                $('#' + image_elem_id).val(alt_text);

                                updateHiddentextTexarea(image_elem_id);
                                typeCountMessageAltImage(image_id, alt_text);
                                syncAltHighlightText( meta_object.find('.wtai-wp-editor-setup-alt') );
                            }
                            else {
                                var alt_text = meta_object.find('.wtai-wp-editor-setup-alt').val();

                                var image_elem_id = meta_object.find('.wtai-wp-editor-setup-alt').attr('id');

                                meta_object.find('.wtai-wp-editor-setup-alt').prop('disabled', false);
                                meta_object.find('.wtai-checkboxes-alt').prop('disabled', false);
                                meta_object.find('.wtai-wp-editor-setup-alt').val('');
                                meta_object.find('.wtai-typing-cursor-alt-wrap').removeClass('wtai-shown');
                                meta_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                                meta_object.find('.wtai-alt-transferred-status-label').addClass('wtai-hide-not-transferred-label');
                                meta_object.find('.wtai-generated-status-label').html(WTAI_OBJ.notGeneratedStatusText);
                                meta_object.find('.wtai-generate-disable-overlay-wrap').addClass('wtai-shown');
                                meta_object.removeClass('wtai-loading-state');
                                meta_object.addClass('wtai-bulk-complete');

                                $('#' + image_elem_id).val(alt_text);

                                updateHiddentextTexarea(image_elem_id);
                                typeCountMessageAltImage(image_id, alt_text);
                                syncAltHighlightText( meta_object.find('.wtai-wp-editor-setup-alt') );
                            }

                            handle_single_transfer_button_state();
                        }
                    }
                });

                //lets re enable the list
                if (from_generate == '1' && recordId != '') {
                    var recordIdArray = recordId.split(',');

                    setTimeout(function () {
                        $.each(recordIdArray, function (index, post_id) {
                            $('#wtai-table-list-' + post_id).removeClass('wtai-processing');
                            $('#wtai-table-list-' + post_id).find('button.transfer_feature').removeClass('wtai-disabled-button');

                            $('.toplevel_page_write-text-ai')
                                .find('#wtai-table-list-' + post_id)
                                .find('.wtai-cwe-selected')
                                .prop('disabled', false);
                        });
                    }, 300);
                }

                fetchFreshTextAltFromAPIAJAX = null;
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    function reset_image_alt_local_data() {
        window.currentAltImageBatch = 0;
        window.maxAltImageBatchNo = 0;
        window.altImageForUpload = [];
        window.altImageSuccessForUpload = [];
        window.altImageBatchForUpload = [];
        window.altImageIdsError = [];
    }

    function reset_image_bulk_alt_local_data() {
        window.currentAltImageBatchBulk = 0;
        window.maxAltImageBatchNoBulk = 0;
        window.altImageForUploadBulk = [];
        window.altImageSuccessForUploadBulk = [];
        window.altImageBatchForUploadBulk = [];
        window.altImageIdsErrorBulk = [];
    }

    $(document).on('click.wtai', '.wtai-bulk-prod-attribute-wrapper .wtai-featured-product-image-label', function () {
        setTimeout(function () {
            maybe_display_featured_image_tooltip(true);
        }, 500);
    });

    function refresh_bulk_generate_credit_count() {
        if ($('.wtai-bulk-generate-action .wtai-credvalue').length) {
            var bulkGenerateCredit = getBulkGenerateCreditCount();
            var credLabel = WTAI_OBJ.creditLabelPlural;
            if (parseInt(bulkGenerateCredit) == 1) {
                credLabel = WTAI_OBJ.creditLabelSingular;
            }
            $('.wtai-bulk-generate-action .wtai-credvalue').text(bulkGenerateCredit);
            $('.wtai-bulk-generate-action .wtai-cred-label').text(credLabel);
        }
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

    $(document).on('click.wtai', '.wtai-frm-search-products #wtai-search-product-submit', function () {
        trigger_search_filter_submit();
    });

    $(document).on('keypress.wtai', '.wtai-frm-search-products #wtai-post-search-input', function (e) {
        if (e.keyCode === 44 || e.keyCode === 13) {
            trigger_search_filter_submit();
        }
    });

    function trigger_search_filter_submit() {
        var search_text = $('.wtai-frm-search-products #wtai-post-search-input').val();

        $('.wtai-wp-table-list-filter #wtai-filter-search').val(search_text);
        $('.wtai-wp-table-list-filter').submit();
    }

    function handle_single_bulk_buttons(state) {
        if (state == 'disable') {
            $('.submitbox .wtai-bulk-button-text').addClass('wtai-disabled-during-generation');
        }
        else {
            $('.submitbox .wtai-bulk-button-text').removeClass('wtai-disabled-during-generation');
        }
    }

    function get_product_edit_nonce() {
        var nonce = $('#wtai-wp-nonce').attr('data-nonce');
        return nonce;
    }

    function get_product_bulk_nonce() {
        var nonce = $('.wtai-list-table').attr('data-nonce');
        return nonce;
    }

    $(document).on('click.wtai', '#wtai-select-all-transfer', function () {
        setTimeout(function () {
            save_transfer_fields_selected();
        }, 300);
    });

    $(document).on('click.wtai', '.wtai-keyword-analysis-content-title', function (e) {
        if ($(e.target).closest('.wtai-keyword-tooltip').length || $(e.target).hasClass('wtai-keyword-tooltip')) {
            return;
        }

        if ($(this).closest('.wtai-keyword-analysis-content-wrap').find('.wtai-keyword-analysis-toggle').length) {
            $(this).closest('.wtai-keyword-analysis-content-wrap').find('.wtai-keyword-analysis-toggle').trigger('click');
        }
    });

    // Event after reset global settings
    $(document).on('wtai_reset_global_settings.wtai', function (e, data) {
        e.stopImmediatePropagation();

        if ($('#wtai-product-main-image').length) {
            if (data.check_featured_image == '1') {
                $('#wtai-product-main-image').prop('checked', true);
            } else {
                $('#wtai-product-main-image').prop('checked', false);
            }
        }

        // Reset keyword optimization + generate cb to unchecked.
        $('.wtai-keyword-auto-generate-cb').prop('checked', false).trigger('change');

        var ko_last_status = $('.wtai-last-keyword-optimization-status-txt').val();

        // Reset default search intents.
        // Set selected search intent.
        var default_search_intent = WTAI_OBJ.defaultSearchIntents;
        if (default_search_intent && ko_last_status != 'Completed' && ko_last_status != 'Failed') {
            $('.wtai-single-keyword-search-intent-option-list .wtai-single-keyword-search-intent-option-item').each(function () {
                var searchIntent = $(this).find('.wtai-keyword-search-intent-cb').val();

                if (default_search_intent.includes(searchIntent)) {
                    $(this).addClass('wtai-active');
                    $(this).find('.wtai-keyword-search-intent-cb').prop('checked', true);
                } else {
                    $(this).removeClass('wtai-active');
                    $(this).find('.wtai-keyword-search-intent-cb').prop('checked', false);
                }
            });
        }

        reset_bulk_options(
            data.default_style,
            data.default_tones,
            data.default_audiences,
            data.default_product_attributes,
            data.default_desc_min,
            data.default_desc_max,
            data.default_excerpt_min,
            data.default_excerpt_max
        );
    });

    function set_disallowed_combinations_single() {
        $(document).trigger('wtai_set_disallowed_combinations_single');
    }

    function toggleRewriteDisabledTooltipState(tooltipMessage = '', showTooltip = 1) {
        var args = {
            tooltipMessage: tooltipMessage,
            showTooltip: showTooltip,
        }

        $(document).trigger('wtai_toggle_rewrite_disabled_state', args);
    }

    function renderSuggestedAudience(response_data) {
        var args = {
            response_data: response_data,
        }

        $(document).trigger('wtai_render_suggested_audience', args);
    }

    function updateKeywordAnaysisViewCount(reset = false) {
        var args = {
            reset: reset,
        }

        $(document).trigger('wtai_update_keyword_analysis_views_count', args);
    }

    // Update bulk user preference when updating options in the bulk popup.
    $(document).on('change.wtai', '.wtai-tb-window-modal-generate .wtai-product-cb-all, .wtai-tb-window-modal-generate .wtai-product-attr-cb, .wtai-tb-window-modal-generate .wtai-bulk-other-details, .wtai-tb-window-modal-generate #wtai-use-ranking-keywords', function (e) {
        var parentModal = $(this).closest('.wtai-tb-window-modal-generate');

        updateBulkUserPreference( parentModal );

        var is_text_field_wrap = false;
        if( $(this).closest('.wtai-product-textfield-wrap').length > 0 || $(this).closest('.wtai-product-textfields-with-template-container').length > 0 ){
            is_text_field_wrap = true;
        }

        if( is_text_field_wrap && $(this).hasClass('wtai-product-cb-all') && parentModal.find('.wtai-fields-with-template-container .wtai-product-attr-cb-alt_text').length > 0 ){
            if( $(this).is(':checked') ){
                // Select the alt text checkbox
                parentModal.find('.wtai-fields-with-template-container .wtai-product-attr-cb-alt_text').prop('checked', true);
            } else {
                // Unselect the alt text checkbox
                parentModal.find('.wtai-fields-with-template-container .wtai-product-attr-cb-alt_text').prop('checked', false);
            }

            setTimeout(function () {
                displayDisabledAltTextToolTip();
            }, 500);
        }        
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

        var wtai_nonce = get_product_bulk_nonce();
        saveBulkUserPerferenceAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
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
                record_type: 'product',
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

    $(document).on('click.wtai', '.wtai-bulk-restore-global-settings-cta', function (e) {
        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        var wtai_nonce = get_product_bulk_nonce();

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

    $(document).on('click.wtai', '.wtai-cta-bulk-generate-type', function (e) {
        
        var type = $(this).val();

        $('.wtai-cta-bulk-generate-type-' + type).prop('checked', true).trigger('change');

        if (type == 'rewrite') {
            $('.wtai-footer-modal-generate .wtai-generate-bulk-txt-btn').text(WTAI_OBJ.rewriteCTAText);
            
            $('.wtai-bulk-custom-style-ref-prod').prop('disabled', true);
            $('.wtai-bulk-reference-product-wrapper').addClass('disabled');

            setTimeout(function () {
                try {
                    if ($('.wtai-bulk-reference-product-wrapper').hasClass('tooltipstered')) {
                        $('.wtai-bulk-reference-product-wrapper').each(function () {
                            $(this).tooltipster('content', WTAI_OBJ.tooltipDisableReferenceMessage2);
                            $(this).tooltipster('enable');
                        });
                    }
                }
                catch (err) {
                }
            }, 300);
        } else {
            $('.wtai-footer-modal-generate .wtai-generate-bulk-txt-btn').text(WTAI_OBJ.generateCTAText);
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
        }
    });

    $(document).on('click.wtai', '.wtai-action-bulk-rewrite-status-cancel-btn, .wtai-action-bulk-rewrite-status-ok-btn', function (e) {
        $('#wtai-bulk-rewrite-status-popup').hide();

        $('#wtai-generate-bulk-btn').attr('data-rewrite-proceed', '0');
    });

    $(document).on('click.wtai', '.wtai-action-bulk-rewrite-status-proceed-btn button-primary', function (e) {
        $('#wtai-bulk-rewrite-status-popup').hide();

        // Do bulk generate.
        $('#wtai-generate-bulk-btn').attr('data-rewrite-proceed', '1');
        $('#wtai-generate-bulk-btn').trigger('click');
    });

    $(document).on('click.wtai', '.wtai-bulk-generate-tab-link-item', function (e) {
        var tab_id = $(this).attr('data-id');

        $('.wtai-bulk-generate-tab-link-item').removeClass('wtai-active-tab');
        $('.wtai-bulk-generate-tab-content').removeClass('wtai-active-tab');

        $(this).addClass('wtai-active-tab');
        $('.wtai-bulk-generate-tab-content-' + tab_id).addClass('wtai-active-tab');
    });

    function resetBulkTabOptions() {
        $('.wtai-bulk-generate-tab-link-item').removeClass('wtai-active-tab');
        $('.wtai-bulk-generate-tab-link-item').first().addClass('wtai-active-tab');

        $('.wtai-bulk-generate-tab-content').removeClass('wtai-active-tab');
        $('.wtai-bulk-generate-tab-content').first().addClass('wtai-active-tab');
    }

    $(document).on('change.wtai', '.wtai-bulk-keyword-item-keyword-optimize-wrap .wtai-bulk-keyword-auto-optimize-cb', function () {
        if( $('.wtai-tb-window-modal-generate').length <= 0 ){
            return;
        }
        
        var parentModal = $('.wtai-tb-window-modal-generate');

        var is_ko_only = 0;
        if ( parentModal.hasClass('wtai-tb-window-modal-keyword-analysis') ) {
            is_ko_only = 1;
        }

        if( is_ko_only == 1 ){
            return;
        }

        if ($(this).is(':checked')) {
            $('.wtai-tb-window-modal-generate .wtai-bulk-generate-tab-content-keyword-optimization').removeClass('wtai-bulk-generate-tab-content-keyword-optimization-disabled');
        } else {
            $('.wtai-tb-window-modal-generate .wtai-bulk-generate-tab-content-keyword-optimization').addClass('wtai-bulk-generate-tab-content-keyword-optimization-disabled');
        }

        load_ko_bulk_tooltip();
    });

    // Event to render suggested audience
    $(document).on('wtai_update_bulk_user_preference.wtai', function (e) {
        e.stopImmediatePropagation();

        var parentModal = $('.wtai-tb-window-modal-generate');

        updateBulkUserPreference( parentModal );
    });

    function displayImageLoaderProgressBar(display = true, labelText = '', addToProgress = true, maxProgress = 2, state = '') {
        $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-cta-wrap-wrap').hide();
        $('.wtai-single-edit-progress-bar-wrap .wtai-main-loading').removeClass('wtai-failed');

        // Set the progress bar label text.
        if (labelText != '') {
            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').html(labelText);
        }

        // Set the icon class.
        $('.wtai-single-edit-progress-bar-wrap .wtai-se-progress-icon').removeClass('wtai-done');
        $('.wtai-single-edit-progress-bar-wrap .wtai-se-progress-icon').removeClass('wtai-error');

        if (addToProgress) {
            var currentProgress = $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-progress');

            // Set the progress bar.
            if (isNaN(currentProgress)) {
                currentProgress = 1;
            }

            if (state == 'initial') {
                currentProgress = 0;
            }

            var per = (parseInt(currentProgress) / parseInt(maxProgress)) * 100;
            if (per > 100) {
                per = 100;
            }

            if (state == 'done') {
                per = 100;
            }

            var nextProgress = parseInt(currentProgress) + 1;

            $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-progress', nextProgress);
            $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-max-progress', maxProgress);
            $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper .wtai-main-loading').css('width', per + '%');
        }

        var is_doing_ko = isDoingKOAnalysis();

        if( is_doing_ko != 1 ){
            $('.wtai-progress-ko-sub-text-wrap').hide();
        } else {
            $('.wtai-progress-ko-sub-text-wrap').show();
        }

        if (display) {
            $('.wtai-single-edit-progress-bar-wrap').show();
            $(document).trigger('wtai_keyword_analysis_disable_actions');
        } else {
            $('.wtai-single-edit-progress-bar-wrap').hide();
            $(document).trigger('wtai_keyword_analysis_enable_actions');
        }
    }

    load_grid_api_values_trigger();
    function load_grid_api_values_trigger(){
        var grid_delay_load_api_values_txt = $('#wtai-grid-delay-load-api-values-txt').val();
        if (grid_delay_load_api_values_txt == '1') {
            var record_ids = $('.wtai-list-table tbody tr').map(function () {
                return $(this).attr('data-id');
            }).get();

            if (record_ids.length <= 0) {
                return;
            }

            load_grid_api_values( record_ids );
        }
    }

    function load_grid_after_bulk_values( record_ids = [], from_reloader_queue = false, load_ko_data = false, load_transfer_data = false ){
        var processed_record_ids = [];
        $.each(record_ids, function (index, productID) {
            if ($('#the-list #wtai-table-list-' + productID).length) {
                // Add class.
                if( $('#the-list #wtai-table-list-' + productID).hasClass('wtai-bulk-processed') == false ){
                    $('#the-list #wtai-table-list-' + productID).addClass('wtai-bulk-processed');
                    processed_record_ids.push(productID);
                }
            }
        });

        load_grid_api_values( processed_record_ids, true, 1, from_reloader_queue, load_ko_data, load_transfer_data, 1 );
    }

    function load_grid_api_values( record_ids = [], from_bulk = false, sync_dates = 0, from_reloader_queue = false, force_load_ko_data = false, load_transfer_data = false, refresh_credits = 0 ) {
        if (record_ids.length <= 0) {
            return;
        }

        if( $('.wtai-list-table tbody tr td.wtai-delayed-text-load-content').length > 0 ){
            $('.wtai-list-table tbody tr td.wtai-delayed-text-load-content').text(WTAI_OBJ.loading + '...');
        }

        var load_transfer_data_int = 0;
        if( load_transfer_data == true ){
            load_transfer_data_int = 1;
        }

        var wtai_nonce = get_product_edit_nonce();

        //console.log( 'from_reloader_queue ', from_reloader_queue);

        var batchSize = 10;

        var currentIndex = 0;
        var check_ko_in_progress = 1;

        if( from_bulk ){
            check_ko_in_progress = 0;

            if( force_load_ko_data ){
                check_ko_in_progress = 1;

                batchSize = 50;
            }
        }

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
                url: WTAI_OBJ.ajax_url,
                data: {
                    action: 'wtai_get_grid_api_text_values',
                    record_ids: batch.join(','),
                    record_type: 'product',
                    wtai_nonce: wtai_nonce,
                    check_ko_in_progress: check_ko_in_progress,
                    sync_dates: sync_dates,
                    wtai_language: WTAI_OBJ.currentLanguage,
                    load_transfer_data: load_transfer_data_int,
                    refresh_credits: refresh_credits,
                },
                success: function (response) {
                    if (response.available_credit_label != '') {
                        $('.wtai-credit-available-wrap .wtai-credit-available').html(response.available_credit_label);
                    }

                    var api_values = response.api_values;

                    // Loop through the api values
                    $.each(api_values, function (record_id, field_values) {
                        $.each(field_values, function (field_name, field_value) {
                            // Check if field name has string '_full'
                            if (field_name.indexOf('_full') > -1) {
                                field_name = field_name.replace('_full', '');

                                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td.' + field_name).attr('data-text', field_value);
                            } else if( field_name.indexOf('_generated_date') > -1 ){
                                if( field_value.trim() != '' ){
                                    $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td.column-wtai_generate_date').html(field_value);
                                } else {
                                    $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td.column-wtai_generate_date').html('');
                                }                               
                            } else if( field_name.indexOf('transfer_date') > -1 ){
                                if( field_value.trim() != '' ){
                                    $('#the-list #wtai-table-list-' + record_id).find('.column-wtai_transfer_date').html(field_value);
                                }                                
                            } else if( field_name.indexOf('transfer') > -1 ){
                                if( field_value.trim() != '' ){
                                    field_name = field_name.replace('transfer_', '');
                                    
                                    if( $('#the-list #wtai-table-list-' + record_id).find('.column-' + field_name + ' .wtai-text-description').length > 0 ){
                                        $('#the-list #wtai-table-list-' + record_id).find('.column-' + field_name + ' .wtai-text-description').html(field_value);
                                    } else {
                                        $('#the-list #wtai-table-list-' + record_id).find('.column-' + field_name).html(field_value);
                                    }
                                }                                
                            } else {
                                var field_td_hover_class = '';
                                var hoverClassAdded = false;
                                if( field_value.trim() == '' ){
                                    field_value = '&nbsp;';
                                } else {
                                    // Check if the field value has ... or &hellip;
                                    if( wtaiHasAnyEllipsis(field_value) ){
                                        field_td_hover_class = 'tooltip_hover';
                                        hoverClassAdded = true;
                                    }
                                }

                                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td.' + field_name).html(field_value);
                                $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td.' + field_name).removeClass('wtai-delayed-text-load-content');

                                if( hoverClassAdded ){
                                    $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td.' + field_name).addClass(field_td_hover_class);
                                    $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' td.' + field_name).tooltipster(tooltipster_var);
                                }                                
                            }

                            tooltipster_callback();

                            if( from_bulk == true ){
                                $('#wtai-table-list-' + record_id).removeClass('wtai-bulk-processed');
                                $('#wtai-table-list-' + record_id).removeClass('wtai-processing');
                                $('#wtai-table-list-' + record_id).removeClass('wtai-ko-processing');
                                $('#wtai-table-list-' + record_id).find('.wtai-cwe-selected').prop('disabled', false);
                                $('#wtai-table-list-' + record_id).find('.wtai_title > a.wtai-cwe-action-title').removeClass('disabled_on_edit_button');
                                $('#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').text('');
                                $('#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-in-progress');
                                $('#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').removeClass('wtai-ko-grid-status-failed');
                            }
                        });
                    });

                    var ko_in_progress_ids = response.ko_in_progress_ids;
                    $.each(ko_in_progress_ids, function (index, record_id) {
                        if ($('.wtai-list-table tbody tr#wtai-table-list-' + record_id).length > 0) {
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).addClass('wtai-ko-processing');
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).find('.wtai-cwe-selected').prop('disabled', true);
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).find('.wtai_title > a.wtai-cwe-action-title').addClass('disabled_on_edit_button');
                            //$('.wtai-list-table tbody tr#wtai-table-list-' + record_id).addClass('wtai-processing');
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').text(WTAI_OBJ.gridKOOngoingLabel);
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').addClass('wtai-ko-grid-status-in-progress');
                        }
                    });

                    var ko_pending_ids = response.ko_pending_ids;
                    $.each(ko_pending_ids, function (index, record_id) {
                        if ($('.wtai-list-table tbody tr#wtai-table-list-' + record_id).length > 0) {
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).addClass('wtai-ko-processing');
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).find('.wtai-cwe-selected').prop('disabled', true);
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).find('.wtai_title > a.wtai-cwe-action-title').addClass('disabled_on_edit_button');
                            //$('.wtai-list-table tbody tr#wtai-table-list-' + record_id).addClass('wtai-processing');
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').text(WTAI_OBJ.gridKOOngoingPendingLabel);
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').addClass('wtai-ko-grid-status-in-progress');
                        }
                    });

                    // Failed ids status.
                    var ko_failed_ids = response.ko_failed_ids;
                    $.each(ko_failed_ids, function (index, record_id) {
                        if ($('.wtai-list-table tbody tr#wtai-table-list-' + record_id).length > 0) {
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).addClass('wtai-ko-failed');
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').text(WTAI_OBJ.gridKOFailedLabel);
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id + ' .wtai-ko-grid-status-text').addClass('wtai-ko-grid-status-failed');
                        }
                    });

                    check_ko_in_progress = 0;

                    // Display traffic potential and target keywords.
                    var ko_grid_data_array = response.ko_grid_data_array;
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

                    var process_next_batch = false;
                    if( ! from_bulk ){
                        process_next_batch = true;
                    }
                    if( from_reloader_queue == true ){
                        process_next_batch = true;
                    }

                    //console.log( 'process_next_batch ', process_next_batch);

                    // Process the next batch if we are doing delay grid load.
                    if( process_next_batch ){
                        processNextBatch();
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

    function handleKeywordOptimizationActions(is_enabled = true) {
        var cbCheckedCount = $('.wtai-slide-right-text-wrapper .wtai-checkboxes:checked, .wtai-slide-right-text-wrapper .wtai-checkboxes-alt:checked').length;

        if (is_enabled) {
            $('.wtai-keyword-optimization-keyword-input-wrap').removeClass('wtai-loading-data');
            $('.wtai-single-keyword-search-intent-option-list').removeClass('wtai-loading-data');
            $('.wtai-keyword-auto-generate-label').removeClass('wtai-loading-data');

            $('.wtai-keyword-optimization-start-analysis-btn').prop('disabled', false);

            $('.wtai-keyword-auto-generate-cb').prop('disabled', false);
        } else {
            $('.wtai-keyword-optimization-keyword-input-wrap').addClass('wtai-loading-data');
            $('.wtai-single-keyword-search-intent-option-list').addClass('wtai-loading-data');
            $('.wtai-keyword-auto-generate-label').addClass('wtai-loading-data');

            $('.wtai-keyword-optimization-start-analysis-btn').prop('disabled', true);

            $('.wtai-keyword-auto-generate-cb').prop('disabled', true);
        }       

        // Force disable if not premium.
        var is_premium = WTAI_OBJ.is_premium;
        if( is_premium == '1' ){
            $('.wtai-keyword-auto-generate-cb').prop('disabled', false);
        } else {
            $('.wtai-keyword-auto-generate-cb').prop('disabled', true);
        }

        if( cbCheckedCount <= 0 ){
            $('.wtai-keyword-auto-generate-cb').prop('disabled', true);
        }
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

                $(this).tooltipster('content', '<span class="wtai-higlight-pronoun-tooltip" >' + WTAI_OBJ.bulkKODisabledTooltip + '</span>');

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

    $(document).on('wtaiResetKOGenerateFailedFields.wtai', function (e) {
        resetKOGenerateFailedFields();
    });

    function resetKOGenerateFailedFields(){
        var button = $('.wtai-page-generate-all');

        // Check if generate after KO is enabled.
        var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;
        var is_doing_keyword_analysis = parseInt(button.attr('data-is-doing-keyword-analysis'));
        var force_ko_analysis = $('.wtai-keyword-optimization-start-analysis-btn').attr('data-force-ko-analysis');

        if (isNaN(is_doing_keyword_analysis)) {
            is_doing_keyword_analysis = 0;
        }

        force_ko_analysis = parseInt(force_ko_analysis);
        if (isNaN(force_ko_analysis)) {
            force_ko_analysis = 0;
        }

        if( ( auto_generate_after_ko == 1 && is_doing_keyword_analysis == 1 ) || force_ko_analysis == 1 ){
            var generationType = $('input[name="wtai_cta_generate_type"]:checked').val();

            var rewriteText = '0';
            if ('rewrite' == generationType) {
                rewriteText = '1';
            }
            
            var product_id = $('#wtai-edit-post-id').val();

            var fieldsToProcessSequence = ['page_title', 'page_description', 'product_description', 'product_excerpt', 'open_graph'];
            var fieldsToProcess = [];
            var fieldsToProcessSelected = [];

            $('#postbox-container-2').find('.wtai-metabox').each(
                function () {
                    if ($(this).find('.postbox-header').find('.wtai-checkboxes').is(':checked')) {
                        var data_object = $(this);
                        var type = data_object.data('type');

                        var processFieldGeneration = true;
                        if (rewriteText == 1) {
                            var currentValue = data_object.find('.wtai-current-value .wtai-text-message').text();
                            if (currentValue.trim() == '') {
                                processFieldGeneration = false;
                            }
                        }

                        if (processFieldGeneration) {
                            fieldsToProcessSelected.push(type);
                        }
                    }
                }
            );

            $.each(fieldsToProcessSequence,
                function (index, fieldSequence) {
                    if (fieldsToProcessSelected.includes(fieldSequence)) {
                        fieldsToProcess.push(fieldSequence);
                    }
                }
            );

            var fetchFreshTextValues = false;
            $.each(fieldsToProcess, function (key_bulk, type) {
                var meta_object = $('.wtai-metabox-' + type);

                $('#wtai-product-details-' + type).removeClass('wtai-disabled-click');

                if ($('#wtai-product-details-' + type).hasClass('wtai-metabox-update')) {
                    $('#wtai-product-details-' + type).removeClass('wtai-metabox-update');
                }

                $('.wtai-metabox-' + type).addClass('wtai-loading-metabox');

                $('.wtai-metabox-' + type).removeClass('wtai-bulk-process');
                $('.wtai-metabox-' + type).removeClass('wtai-bulk-complete');

                if (window.WTAStreamConnected) {
                    window.wtaStreamData[type] = [];
                }

                //fetchFreshTextFromAPI(product_id, type, true);
                fetchFreshTextValues = true;

                //meta_object.addClass('wtai-bulk-complete');
                meta_object.removeClass('wtai-disabled-click');
                meta_object.find('.wtai-checkboxes').prop('disabled', false);
            });

            if( fetchFreshTextValues ){
                fetchFreshTextFromAPI(product_id, '', true, 1, 0, 1, 1, false);
            }            

            $('.wtai-image-alt-metabox').removeClass('wtai-loading-state');
            $('.wtai-image-alt-metabox').removeClass('wtai-bulk-complete');
            $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('disabled', false);
            $('.wtai-alt-writetext-metabox').removeClass('wtai-disabled-click');
            $('.wtai-image-alt-metabox .wtai-wp-editor-setup-alt').prop('disabled', false);

            $('.wtai-page-generate-all').removeClass('wtai-pre-process-image-done');

            var fetchFreshAltTextValues = false;
            $('.wtai-product-alt-images-main-wrap .wtai-checkboxes-alt').each(function () {
                if ($(this).is(':checked')) {
                    var recordId = $(this).val();

                    var meta_object = $(this).closest('.wtai-image-alt-metabox');
                    var image_id = meta_object.attr('data-id');
                    if ( meta_object.hasClass('wtai-error-upload') ){
                        var alt_text = meta_object.find('.wtai-wp-editor-setup-alt').val();

                        var image_elem_id = meta_object.find('.wtai-wp-editor-setup-alt').attr('id');

                        meta_object.find('.wtai-wp-editor-setup-alt').prop('disabled', false);
                        meta_object.find('.wtai-checkboxes-alt').prop('disabled', false);
                        meta_object.find('.wtai-wp-editor-setup-alt').val('');
                        meta_object.find('.wtai-typing-cursor-alt-wrap').removeClass('wtai-shown');
                        meta_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                        meta_object.find('.wtai-alt-transferred-status-label').addClass('wtai-hide-not-transferred-label');
                        meta_object.find('.wtai-generated-status-label').html(WTAI_OBJ.notGeneratedStatusText);
                        meta_object.find('.wtai-generate-disable-overlay-wrap').addClass('wtai-shown');
                        meta_object.removeClass('wtai-loading-state');
                        meta_object.addClass('wtai-bulk-complete');

                        $('#' + image_elem_id).val(alt_text);

                        updateHiddentextTexarea(image_elem_id);
                        typeCountMessageAltImage(image_id, alt_text);
                    }
                    
                    fetchFreshAltTextValues = true;
                }
            });

            if( fetchFreshAltTextValues ){
                fetchFreshImageAltTextFromAPI(product_id, '1', '0', '1');
            }

            $('#wtai-preprocess-image-loader').hide();

            maybeDisableBulkButtons();

            $('.wtai-wp-filter #wtai-checkboxes-all').removeClass('disabled');
            $('.wtai-wp-filter #wtai-checkboxes-all').prop('disabled', false);

            button.removeClass('disabled');
            button.removeClass('wtai-proceed');

            $('.wtai-generate-wrapper .button-primary.toggle').removeClass('wtai-generating');

            $('.wtai-collapse-expand-wrapper .wtai-checkboxes-all').removeClass('disabled');
            $('.wtai-collapse-expand-wrapper .wtai-checkboxes-all').prop('disabled', false );

            $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');
            show_ongoing_generation_tooltip( 'hide' );

            button.attr('data-is-doing-keyword-analysis', '0');

            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');
        }
    }

    function getActiveAjaxRunning() {
        return jQuery.active;
    }

    $(document).on('heartbeat-tick.wtai', function(event, data) {
        var hasBulkRequest = false;
        var initiateRefresh = false;
        // Check if custom data is returned from the server
        if (data['wtai_has_bulk_generate_request'] == '1') {
            hasBulkRequest = true;
            initiateRefresh = true;
        }

        if( data['wtai_has_bulk_transfer_request'] == '1' ){
            hasBulkRequest = true;
            initiateRefresh = true;
        }

        if( data['wtai_bulk_generate_done_initiated'] == '1' ){
            initiateRefresh = true;
        }

        if ( ! hasBulkRequest &&  $('#wtai-loader-estimated-time').is(':visible') == true ){
            initiateRefresh = true;
        }

        if( initiateRefresh ){            
            // Lets reset it to false;
            if( bulkCloseInitiated == true ){
                bulkCloseInitiated = false;
            }
        }
    });

    $(document).on('click.wtai', '.wtai-keyword-auto-generate-cb', function(event) {
        if( $(this).closest('label').hasClass('wtai-disabled') ){
            // Prevent default checkbox toggle behavior
            event.preventDefault();
        }        
    });

    $(document).on('wtai_single_edit_update_highlighted_keywords', function (e) {
        //console.log('UPDATED HIGHLIGHTED KEYWORDS');

        addHighlightKeywords();
    });

    function syncAltHighlightText( elem ){
        var parent = $(elem).closest('.wtai-generate-textarea-wrap');
        var alt_text = elem.val();

        parent.find('.wtai-highlight-alt-wrap').html(alt_text).show();

        addHighlightAltTextKeywordsbyFieldOnKeyup(elem);

        triggerAltHighlightScroll();
    }

    function triggerAltHighlightScroll(){
        $('.wtai-wp-editor-setup-alt').on('scroll.wtai', function() {
            var parent = $(this).closest('.wtai-generate-textarea-wrap');
            var scrollTop = $(this).scrollTop(); // Get the current scroll position of the textarea
    
            // Apply the scroll position to the div
            parent.find('.wtai-highlight-alt-wrap').scrollTop(scrollTop);
        });
    }

    $(document).on('keydown.wtai keyup.wtai change.wtai', '.wtai-additional-prompt-wrap .wtai-max-length-field', function () {
        var xval = $(this).val();
        var charLength = xval.length;

        $(this).closest('.wtai-additional-prompt-wrap').find('.wtai-char-count-wrap .wtai-additional-prompt-count').html(charLength);
    });

    $(document).on('blur.wtai', '.wtai-additional-prompt-field', function () {
        var xval = $(this).val();
        var record_id = $('#wtai-edit-post-id').val();
        var record_type = 'product';

        var wtai_nonce = get_product_edit_nonce();
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_save_additional_prompt',
                value: xval,
                record_id:  record_id,
                record_type: record_type,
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
    });

    $(document).on('change.wtai', '.wtai-full-automation-input', function(){
        var xchecked = $(this).is(':checked');

        if( xchecked ){
            $(this).closest('.wtai-full-automation-actions-item').addClass('wtai-action-active');

            if( $(this).hasClass('wtai-full-automation-transfer-checkbox') ){
                $(this).closest('.wtai-full-automation-actions-item').find('.wtai-auto-transfer-note-wrap').show();
            }
        } else {
            $(this).closest('.wtai-full-automation-actions-item').removeClass('wtai-action-active');

            if( $(this).hasClass('wtai-full-automation-transfer-checkbox') ){
                $(this).closest('.wtai-full-automation-actions-item').find('.wtai-auto-transfer-note-wrap').hide();
            }
        }
    });

    // Event to update rewrite disable state
    $(document).on('wtai_sync_bulk_options_from_single.wtai', function(e){
        e.stopImmediatePropagation();

        syncBulkOptionsFromSingleProduct( true );
    });

    function syncBulkOptionsFromSingleProduct( from_sync = false ){
        var has_tone_style_audience_combination = false;

        // Sync tones.
        var selected_tones = [];
        $('#postbox-container-2 .wtai-filter-main-wrap .wtai-product-tones-wrap .wtai-product-tones-cb').each(function(){
            if( $(this).is(':checked') ){
                var tone_value = $(this).val();

                selected_tones.push(tone_value);
            }
        });

        var custom_tone_text = '';
        if( selected_tones.length <= 0 ){
            // Check if custom tone is checked.
            var custom_tone_cb = $('#postbox-container-2 .wtai-filter-main-wrap .wtai-product-tones-wrap .wtai-custom-tone-cb');
            if( custom_tone_cb.is(':checked') ){
                custom_tone_text = $('#postbox-container-2 .wtai-filter-main-wrap .wtai-product-tones-wrap .wtai-custom-tone-text').val();
            }
        }

        if( $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-tones-cb').length ){
            $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-cb').removeAttr('style');

            if( custom_tone_text != '' ){
                $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-product-tones-cb').prop('checked', false);

                $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-cb').prop('checked', true);

                $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-text').val(custom_tone_text);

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
                $('.wtai-bulk-generate-main-contents .wtai-product-tones-wrap .wtai-custom-tone-text').val('');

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

        // Sync styles.
        var selected_styles = [];
        $('#postbox-container-2 .wtai-filter-main-wrap .wtai-product-styles-wrap .wtai-product-styles-cb').each(function(){
            if( $(this).is(':checked') ){
                var style_value = $(this).val();

                selected_styles.push(style_value);
            }
        });

        var custom_style_text = '';
        if( selected_styles.length <= 0 ){
            // Check if custom tone is checked.
            var custom_style_cb = $('#postbox-container-2 .wtai-filter-main-wrap .wtai-product-styles-wrap .wtai-custom-style-cb');
            if( custom_style_cb.is(':checked') ){
                custom_style_text = $('#postbox-container-2 .wtai-filter-main-wrap .wtai-product-styles-wrap .wtai-custom-style-text').val();
            }
        }

        if( $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-product-styles-cb').length ){
            $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-text').removeAttr('style');

            if( custom_style_text != '' ){
                $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-product-styles-cb').prop('checked', false);

                $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-cb').prop('checked', true);

                $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-text').val(custom_style_text);
            } else {
                $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-product-styles-cb').each(function () {
                    if( selected_styles == $(this).val() ){
                        $(this).prop('checked', true);
                    } else {
                        $(this).prop('checked', false);
                    }
                });

                $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-cb').prop('checked', false);
                $('.wtai-bulk-generate-main-contents .wtai-product-styles-wrap .wtai-custom-style-text').val('');
            }

            has_tone_style_audience_combination = true;
        }

        // Audiences.
        var selected_audiences = [];
        $('#postbox-container-2 .wtai-filter-main-wrap .wtai-product-audiences-wrap .wtai-product-audiences-cb').each(function(){
            if( $(this).is(':checked') ){
                var audience_value = $(this).val();

                selected_audiences.push(audience_value);
            }
        });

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

        var include_featured_image = 'no';
        var include_featured_image_cb = $('#wtai-woocommerce-product-attributes .wtai-product-attr-image-wrap #wtai-product-main-image').is(':checked');
        if( include_featured_image_cb ){
            include_featured_image = 'yes';
        }

        var product_research_enabled = 'no';
        var product_research_enabled_cb = $('#wtai-woocommerce-product-attributes .wtai-product-attr-product-research-wrap #wtai-product-research-enabled-single').is(':checked');
        if( product_research_enabled_cb ){
            product_research_enabled = 'yes';
        }

        // Sync attributes and meta keys.
        var selected_attributes = [];
        var all_attributes = [];
        $('#wtai-woocommerce-product-attributes .wtai-post-data .wtai-attr-checkboxes').each(function(){
            var attr_value = $(this).val();
            if( $(this).is(':checked') ){               
                selected_attributes.push(attr_value);
            }

            all_attributes.push(attr_value);
        });

        //console.log('all_attributes: ', all_attributes);

        if( $('.wtai-bulk-generate-main-contents .wtai-bulk-generate-tab-content .wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb').length ){
            $('.wtai-bulk-generate-main-contents .wtai-bulk-generate-tab-content .wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb').each(function () {
                if( selected_attributes.includes( $(this).val() ) && $(this).val() != 'wtai-featured-product-image' && $(this).val() != 'wtai-product-research-enabled' ){
                    $(this).prop('checked', true);
                } else {
                    if( $(this).val() == 'wtai-product-research-enabled' && product_research_enabled == 'yes' ){
                        $(this).prop('checked', true);
                    } else if( $(this).val() == 'wtai-featured-product-image' && include_featured_image == 'yes' ){
                        $(this).prop('checked', true);
                    } else {
                        if( all_attributes.includes( $(this).val() ) ){
                            $(this).prop('checked', false);
                        }
                    }
                }                        
            });

            // Handling check all for select all cb.
            $('.wtai-bulk-generate-main-contents .wtai-bulk-generate-tab-content .wtai-bulk-prod-attribute-wrapper').each(function(){
                var allCheckedCount = $(this).find('.wtai-product-attr-container .wtai-product-attr-cb:checked').length;
                var totalCount = $(this).find('.wtai-product-attr-container .wtai-product-attr-cb').length;

                if( allCheckedCount == totalCount ){
                    $(this).find('.wtai-product-cb-all').prop('checked', true);
                } else {
                    $(this).find('.wtai-product-cb-all').prop('checked', false);
                }
            });
            
            maybe_display_featured_image_tooltip(false);
        }
    }

    $(document).on('wtaiRefreshEditTextValuesStart.wtai', function (e, args) {
        //console.log('wtaiRefreshEditTextValuesStart', args);
        refreshEditTextValuesStart(args);
    });

    function refreshEditTextValuesStart(args){
        //console.log('refreshEditTextValuesStart', args);
        var recordId = args.recordId;
        var recordType = args.recordType;

        if( recordType != 'product' ){
            return;
        }

        if( $('#wtai-edit-post-id').length > 0 && parseInt(recordId) == parseInt($('#wtai-edit-post-id').val()) ){
            $(document).trigger('wtai_keyword_analysis_disable_actions');

            // Still allow view current pipeline.
            $('.wtai-view-current-pipeline-btn').removeClass('wtai-force-disabled');

            var fieldsToProcessSelected = [];

            $('#postbox-container-2').find('.wtai-metabox').each(
                function () {
                    if ($(this).find('.postbox-header').find('.wtai-checkboxes').is(':checked')) {
                        var data_object = $(this);

                        var processFieldGeneration = true;

                        if (processFieldGeneration) {
                            data_object.addClass('wtai-disabled-click'); //start of disable click
                            data_object.addClass('wtai-bulk-process');
                            data_object.addClass('wtai-metabox-update');

                            data_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                            data_object.find('.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');

                            updateToolTipForTransferSingleButton(1);

                            var type = data_object.data('type');
                            var id = data_object.find('textarea:not(.wtai-generate-feedback-popup-textarea)').attr('id');
                            data_object.find('.wtai-checkboxes').prop('disabled', true);

                            clearEditor(id, type);

                            removeHighlightkeywordsByField(id);

                            fieldsToProcessSelected.push(type);

                            data_object.find('.wtai-generate-disable-overlay-wrap').removeClass('wtai-shown');
                        }
                    }
                }
            );

            var altimages = [];
            $('.wtai-product-alt-images-main-wrap .wtai-checkboxes-alt').each(function () {
                if ($(this).is(':checked') && $(this).prop('disabled') == false) {
                    altimages.push($(this).val());
                }
            });

            if (altimages.length > 0) {
                $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('disabled', true);
                $('.wtai-alt-writetext-metabox').addClass('wtai-disabled-click');

                $('.wtai-image-alt-metabox').each(function () {
                    if ($(this).find('.wtai-checkboxes-alt').is(':checked') && $(this).hasClass('wtai-error-upload') == false) {
                        $(this).find('.wtai-wp-editor-setup-alt').scrollTop(0);
                        $(this).find('.wtai-wp-editor-setup-alt').prop('disabled', true);
                        $(this).find('.wtai-checkboxes-alt').prop('disabled', true);
                        $(this).find('.wtai-wp-editor-setup-alt').val('');
                        $(this).find('.wtai-typing-cursor-alt-wrap').addClass('wtai-shown');
                        $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                        $(this).find('.wtai-generate-disable-overlay-wrap').removeClass('wtai-shown');
                        $(this).find('.wtai-highlight-alt-wrap').scrollTop(0);
                        $(this).find('.wtai-highlight-alt-wrap').hide();
                        $(this).addClass('wtai-loading-state');
                    }
                    else if ($(this).find('.wtai-checkboxes-alt').is(':checked') && $(this).hasClass('wtai-error-upload') == true) {
                        $(this).find('.wtai-wp-editor-setup-alt').scrollTop(0);
                        $(this).find('.wtai-wp-editor-setup-alt').prop('disabled', true);
                        $(this).find('.wtai-checkboxes-alt').prop('disabled', true);
                        $(this).find('.wtai-wp-editor-setup-alt').val('');
                        $(this).find('.wtai-typing-cursor-alt-wrap').removeClass('wtai-shown');
                        $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                        $(this).find('.wtai-generate-disable-overlay-wrap').addClass('wtai-shown');
                        $(this).find('.wtai-highlight-alt-wrap').scrollTop(0);
                        $(this).find('.wtai-highlight-alt-wrap').hide();
                        $(this).removeClass('wtai-loading-state');
                    }
                });
            }

            $('.wtai-keyword-optimization-status-wrap.wtai-notice-status-refresh-inprogress').show();
        } 
        
        if( $('#the-list #wtai-table-list-' + recordId).length ){
            $('#the-list #wtai-table-list-' + recordId).addClass('wtai-processing');
            $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-selected').prop('disabled', true);
            $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-selected').prop('checked', false);
            $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button');
            $('#the-list #wtai-table-list-' + recordId).find('.transfer_feature').addClass('wtai-disabled-button');
        }
    }

    $(document).on('wtaiRefreshEditTextValuesStop.wtai', function (e, args) {
        //console.log('wtaiRefreshEditTextValuesStop', args);
        refreshEditTextValuesStop(args);
    });

    function refreshEditTextValuesStop(args){
        //console.log('refreshEditTextValuesStop', args);
        var recordId = args.recordId;
        var recordType = args.recordType;

        if( recordType != 'product' ){
            return;
        }

        if( $('#wtai-edit-post-id').length > 0 && parseInt(recordId) == parseInt($('#wtai-edit-post-id').val()) ){            
            var button = $('.wtai-page-generate-all');

            var product_id = $('#wtai-edit-post-id').val();

            var fieldsToProcessSequence = ['page_title', 'page_description', 'product_description', 'product_excerpt', 'open_graph'];
            var fieldsToProcess = [];
            var fieldsToProcessSelected = [];

            $('#postbox-container-2').find('.wtai-metabox').each(
                function () {
                    if ($(this).find('.postbox-header').find('.wtai-checkboxes').is(':checked')) {
                        var data_object = $(this);
                        var type = data_object.data('type');

                        var processFieldGeneration = true;

                        if (processFieldGeneration) {
                            fieldsToProcessSelected.push(type);
                        }
                    }
                }
            );

            $.each(fieldsToProcessSequence,
                function (index, fieldSequence) {
                    if (fieldsToProcessSelected.includes(fieldSequence)) {
                        fieldsToProcess.push(fieldSequence);
                    }
                }
            );

            $.each(fieldsToProcess, function (key_bulk, type) {
                var meta_object = $('.wtai-metabox-' + type);

                $('#wtai-product-details-' + type).removeClass('wtai-disabled-click');

                if ($('#wtai-product-details-' + type).hasClass('wtai-metabox-update')) {
                    $('#wtai-product-details-' + type).removeClass('wtai-metabox-update');
                }

                $('.wtai-metabox-' + type).addClass('wtai-loading-metabox');

                $('.wtai-metabox-' + type).removeClass('wtai-bulk-process');
                $('.wtai-metabox-' + type).removeClass('wtai-bulk-complete');

                if (window.WTAStreamConnected) {
                    window.wtaStreamData[type] = [];
                }

                fetchFreshTextFromAPI(product_id, type, true);

                //meta_object.addClass('wtai-bulk-complete');
                meta_object.removeClass('wtai-disabled-click');
                meta_object.find('.wtai-checkboxes').prop('disabled', false);
            });

            $('.wtai-image-alt-metabox').removeClass('wtai-loading-state');
            $('.wtai-image-alt-metabox').removeClass('wtai-bulk-complete');
            $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('disabled', false);
            $('.wtai-alt-writetext-metabox').removeClass('wtai-disabled-click');
            $('.wtai-image-alt-metabox .wtai-wp-editor-setup-alt').prop('disabled', false);

            $('.wtai-page-generate-all').removeClass('wtai-pre-process-image-done');

            $('.wtai-product-alt-images-main-wrap .wtai-checkboxes-alt').each(function () {
                if ($(this).is(':checked')) {
                    var recordId = $(this).val();

                    var meta_object = $(this).closest('.wtai-image-alt-metabox');
                    var image_id = meta_object.attr('data-id');
                    if ( meta_object.hasClass('wtai-error-upload') ){
                        var alt_text = meta_object.find('.wtai-wp-editor-setup-alt').val();

                        var image_elem_id = meta_object.find('.wtai-wp-editor-setup-alt').attr('id');

                        meta_object.find('.wtai-wp-editor-setup-alt').prop('disabled', false);
                        meta_object.find('.wtai-checkboxes-alt').prop('disabled', false);
                        meta_object.find('.wtai-wp-editor-setup-alt').val('');
                        meta_object.find('.wtai-typing-cursor-alt-wrap').removeClass('wtai-shown');
                        meta_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                        meta_object.find('.wtai-alt-transferred-status-label').addClass('wtai-hide-not-transferred-label');
                        meta_object.find('.wtai-generated-status-label').html(WTAI_OBJ.notGeneratedStatusText);
                        meta_object.find('.wtai-generate-disable-overlay-wrap').addClass('wtai-shown');
                        meta_object.removeClass('wtai-loading-state');
                        meta_object.addClass('wtai-bulk-complete');

                        $('#' + image_elem_id).val(alt_text);

                        updateHiddentextTexarea(image_elem_id);
                        typeCountMessageAltImage(image_id, alt_text);
                    }

                    fetchFreshImageAltTextFromAPI(recordId, '1', '0', '1', '1' );
                }
            });

            $('#wtai-preprocess-image-loader').hide();

            maybeDisableBulkButtons();

            $('.wtai-wp-filter #wtai-checkboxes-all').removeClass('disabled');
            $('.wtai-wp-filter #wtai-checkboxes-all').prop('disabled', false);

            button.removeClass('disabled');
            button.removeClass('wtai-proceed');

            $('.wtai-generate-wrapper .button-primary.toggle').removeClass('wtai-generating');

            $('.wtai-collapse-expand-wrapper .wtai-checkboxes-all').removeClass('disabled');
            $('.wtai-collapse-expand-wrapper .wtai-checkboxes-all').prop('disabled', false );

            $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');
            show_ongoing_generation_tooltip( 'hide' );
            
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');

            $(document).trigger('wtai_keyword_analysis_enable_actions');

            $('.wtai-keyword-optimization-status-wrap.wtai-notice-status-refresh-inprogress').hide();
        } 
        
        if( $('#the-list #wtai-table-list-' + recordId).length ){
            $('#the-list #wtai-table-list-' + recordId).removeClass('wtai-processing');
            $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-selected').prop('disabled', false);
            $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-selected').prop('checked', false);
            $('#the-list #wtai-table-list-' + recordId).find('.wtai-cwe-action-button.generate').removeClass('wtai-disabled-button');
            $('#the-list #wtai-table-list-' + recordId).find('.transfer_feature').removeClass('wtai-disabled-button');

            $('#the-list #wtai-table-list-'+recordId).find('.wtai-traffic-potential-wrap.wtai-has-data').removeClass('wtai-has-data');

            $(document).trigger('wtaiUpdateKOGridData', {
                record_id: recordId,
                status : 'Completed'
            });

            fetchFreshTextFromAPI(recordId, recordType, true, 1, 0, 1, 1);            
        }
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

            // If all product fields is checked, ensure the select all checkbox is checked.
            $('#TB_window.wtai-tb-window-modal-generate .wtai-ko-product-fields-wrap').each(function(){
                var allCheckedCount = $(this).find('.wtai-product-text-field-option-cb:not(:disabled):checked').length;
                var totalCount = $(this).find('.wtai-product-text-field-option-cb:not(:disabled)').length;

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
                            $(this).find('.wtai-trigger-action-rank-position-input').val(WTAI_OBJ.defaultRankingPosition);
                        } else if( trigger_action_val == 'days' ){
                            $(this).find('.wtai-trigger-action-days-input').val(WTAI_OBJ.defaultDays);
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

            setTimeout(function () {
                displayDisabledAltTextToolTip();
            }, 500);

            return;
        }

        // Reload when opened.
        $('#TB_window').addClass('wtai-tb-window-modal-generate-loading');

        var wtai_nonce = get_product_bulk_nonce();

        var record_type = 'product';

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_reload_bulk_modal',
                bulk_type: bulk_type,
                wtai_nonce: wtai_nonce,
                reset: reset,
                is_ko_only: is_ko_only,
                language: WTAI_OBJ.currentLanguage,
                record_type: record_type
            },
            success: function (response) {
                var bulk_user_preference = response.bulk_user_preference;
                var default_template_ids = has_async_response_value( response.default_template_ids ) ? response.default_template_ids : {};
                var product_description_length = response.product_description_length;
                var product_excerpt_length = response.product_excerpt_length;

                // Refresh the updated text length in the modal.
                if( $('.wtai-bulk-generate-main-contents #wtai-product-description-length-min').length ){
                    $('.wtai-bulk-generate-main-contents #wtai-product-description-length-min').val(product_description_length.min);
                }
                if( $('.wtai-bulk-generate-main-contents #wtai-product-description-length-max').length ){
                    $('.wtai-bulk-generate-main-contents #wtai-product-description-length-max').val(product_description_length.max);
                }
                if( $('.wtai-bulk-generate-main-contents #wtai-product-excerpt-length-min').length ){
                    $('.wtai-bulk-generate-main-contents #wtai-product-excerpt-length-min').val(product_excerpt_length.min);
                }
                if( $('.wtai-bulk-generate-main-contents #wtai-product-excerpt-length-max').length ){
                    $('.wtai-bulk-generate-main-contents #wtai-product-excerpt-length-max').val(product_excerpt_length.max);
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
                var product_rewrite_fields = $.isArray(bulk_user_preference.product_rewrite_fields) ? bulk_user_preference.product_rewrite_fields : [];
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
                            if( typeof trigger_action !== 'string' || trigger_action.length <= 0 ){
                                continue;
                            }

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

                if( $('.wtai-bulk-generate-main-contents .wtai-product-attr-wrap-product-image').length > 0 ){
                    $('.wtai-bulk-generate-main-contents .wtai-product-attr-wrap-product-image').each(function(){
                        if ( 'no' == include_featured_image ) {
                            $(this).find('.wtai-product-attr-cb').prop('checked', false);
                        } else {
                            $(this).find('.wtai-product-attr-cb').prop('checked', true);
                        }
                    });
                }

                // Refresh the selected product attributes in the modal.
                var selected_attributes = bulk_user_preference.product_attr;
                if( $('.wtai-bulk-generate-main-contents .wtai-bulk-generate-tab-content .wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb').length ){
                    $('.wtai-bulk-generate-main-contents .wtai-bulk-generate-tab-content .wtai-bulk-prod-attribute-wrapper .wtai-product-attr-cb').each(function () {
                        if( selected_attributes.includes( $(this).val() ) && $(this).val() != 'wtai-featured-product-image' ){
                            $(this).prop('checked', true);
                        } else {
                            if( $(this).val() == 'wtai-product-research-enabled' && product_research_enabled == 'yes' ){
                                $(this).prop('checked', true);
                            } else if( $(this).val() == 'wtai-featured-product-image' && include_featured_image == 'yes' ){
                                $(this).prop('checked', true);
                            } else {
                                $(this).prop('checked', false);
                            }
                        }                        
                    });

                    // Handling check all for select all cb.
                    $('.wtai-bulk-generate-main-contents .wtai-bulk-generate-tab-content .wtai-bulk-prod-attribute-wrapper').each(function(){
                        var allCheckedCount = $(this).find('.wtai-product-attr-container .wtai-product-attr-cb:checked').length;
                        var totalCount = $(this).find('.wtai-product-attr-container .wtai-product-attr-cb').length;

                        if( allCheckedCount == totalCount ){
                            $(this).find('.wtai-product-cb-all').prop('checked', true);
                        } else {
                            $(this).find('.wtai-product-cb-all').prop('checked', false);
                        }
                    });
                    
                    maybe_display_featured_image_tooltip(false);
                }

                // Refresh text fields.
                if( reset == 1 ){
                    $('.wtai-bulk-generate-main-contents .wtai-product-textfields-container .wtai-product-attr-item').each(function () {
                        var cb = $(this).find('.wtai-product-attr-cb');
                        var is_disabled_seo_field = cb.closest('label').hasClass('wtai-disabled-seo-field');

                        if( is_disabled_seo_field ){
                            cb.prop('checked', false);
                            cb.prop('disabled', true);
                        } else {
                            cb.prop('checked', true);
                        }

                        cb.removeAttr('style');
                        cb.removeClass('warning');

                        if( $('.wtai-field-template-selection-bulk').length > 0 ){
                            $('.wtai-field-template-selection-bulk').prop('disabled', false);
                        }
                    });

                    $('.wtai-bulk-generate-main-contents .wtai-product-textfields-container .wtai-product-cb-all').prop('checked', true);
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

                    // Handling for check all CB.
                    $('.wtai-bulk-generate-main-contents .wtai-product-textfields-container').each(function(){
                        var eligible_fields = $(this).find('.wtai-product-attr-cb').filter(function () {
                            return ! $(this).closest('label').hasClass('wtai-disabled-seo-field');
                        });
                        var allCheckedCount = eligible_fields.filter(':checked').length;
                        var totalCount = eligible_fields.length;
                        if( allCheckedCount == totalCount ){
                            $(this).find('.wtai-product-cb-all').prop('checked', true);
                        } else {
                            $(this).find('.wtai-product-cb-all').prop('checked', false);
                        }
                    });

                    if ( typeof window.wtaiApplyBulkTemplateDefaults === 'function' ) {
                        window.wtaiApplyBulkTemplateDefaults(
                            default_template_ids,
                            $('.wtai-bulk-generate-main-contents'),
                            'product'
                        );
                    }
                }

                load_disabled_seo_fields_tooltip();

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

            // Reset trained model selection.
            /*$('.wtai-bulk-generate-main-contents .wtai-bulk-trained-ai-model-select').each(function(){
                $(this).val(0);
            });*/

            // Reset model id selection.
            //$('.wtai-bulk-generate-main-contents .wtai-model-id-selection-bulk').val(0);

            $('.wtai-footer-modal-generate .wtai-generate-bulk-txt-btn').text(WTAI_OBJ.generateCTAText);

            // Reset the trigger actions.

            // Reset KO revert back to unchecked.
            $('.wtai-bulk-keyword-reset-ko-cb').prop('checked', false);

            // Reset no template warning proceed.
            $('.wtai-bulk-no-template-warning-wrap').attr('data-proceed', '0');
            $('.wtai-bulk-no-template-warning-wrap').hide();
        }
    });

    displaySelectedTriggerActions();
    function displaySelectedTriggerActions(){
        if( $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-content' ).length ){
            $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-content' ).each(function(){
                var level_key = $(this).attr('data-id');

                var trigger_action = $(this).find('.wtai-trigger-action-option-cb:checked').val();
                var mini_label = $(this).find('.wtai-trigger-action-option-cb:checked').attr('data-mini-label');

                //console.log('selected trigger_action', trigger_action);

                if( trigger_action == 'none' ){
                    $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );
                    $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').attr( 'data-original-text', mini_label );

                } else if( trigger_action == 'days' ){
                    var selected_day = $(this).find('.wtai-trigger-action-days-input').val();
                    mini_label = mini_label.replace('%s', selected_day);

                    $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );
                    $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').attr( 'data-original-text', mini_label );

                } else if( trigger_action == 'ranking_position' ){
                    var ranking_position = $(this).find('.wtai-trigger-action-rank-position-input').val();
                    mini_label = mini_label.replace('%s', ranking_position);

                    $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );
                    $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').attr( 'data-original-text', mini_label );
                }
            });
        }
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

    function set_image_processing_counter( start_count, end_count ){
        if( parseInt( start_count ) <= 0 ){
            start_count = 0;
        }

        if( parseInt( end_count ) <= 0 ){
            end_count = 1;
        }

        var parent = $('.wtai-preprocess-image-loader');
        parent.find('.wtai-image-counter-start').text( start_count );
        parent.find('.wtai-image-counter-end').text( end_count );

        var progress_per = (start_count / end_count) * 100;

        if( parseInt( start_count ) >= parseInt( end_count ) ){
            progress_per = 100;
        }

        if( parseInt( start_count ) <= 0 ){
            progress_per = 0;
        }

        var progress_bar = $('.wtai-preprocess-image-loader .wtai-main-loading');
        if( progress_bar.length ){
            progress_bar.css('width', progress_per + '%');
        }
    }

    $(document).on('click.wtai', '.wtai-action-image-process-cancel', function(){
        if( $('#wtai-edit-post-id').length > 0 && $('#wtai-edit-post-id').val() != '' ){
            var is_doing_ko = $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis');
            if( is_doing_ko != '1' ){
                $('.wtai-action-bulk-image-process-cancel').trigger('click');
            } else {
                $('.wtai-action-bulk-image-process-ko-cancel').trigger('click');
            }

            if( singleGenerateAJAX != null ){
                singleGenerateAJAX.abort();
            }
        } else {
            if( bulkGenerateInitiatedAJAX != null ){
                bulkGenerateInitiatedAJAX.abort();
            }

            $('.wtai-action-bulk-image-process-bulk-cancel').trigger('click');
        }

        // Cancel image process.
        if( processImageSingleAJAX != null ){
            processImageSingleAJAX.abort();
        }

        if( processImageBulkAJAX != null ){
            processImageBulkAJAX.abort();
        }

        // Abort all running ajax with action wtai_preprocess_images.
        $.each(imageProcessAjaxArray, function (index, request) {
            request.abort();
        });

        // Reset the preprocess image loader.
        $('#wtai-preprocess-image-loader').attr('data-altimages', '');
        $('#wtai-preprocess-image-loader').attr('data-post-ids', '');
        $('#wtai-preprocess-image-loader').attr('data-bulk-modal-type', '');
        $('#wtai-preprocess-image-loader').attr('data-include-featured-image', '');
        $('#wtai-preprocess-image-loader').attr('data-is-doing-ko-analysis', '');
        $('#wtai-preprocess-image-loader').attr('data-generate-only', '');
        $('#wtai-preprocess-image-loader').attr('data-batch-no', '');
        $('#wtai-preprocess-image-loader').attr('data-max-batch-no', 0);

        $('.wtai-single-edit-progress-bar-wrap').attr('data-altimages', '');
        $('.wtai-single-edit-progress-bar-wrap').attr('data-post-ids', '');
        $('.wtai-single-edit-progress-bar-wrap').attr('data-bulk-modal-type', '');
        $('.wtai-single-edit-progress-bar-wrap').attr('data-include-featured-image', '');
        $('.wtai-single-edit-progress-bar-wrap').attr('data-is-doing-ko-analysis', '');
        $('.wtai-single-edit-progress-bar-wrap').attr('data-generate-only', '');
        $('.wtai-single-edit-progress-bar-wrap').attr('data-max-batch-no', 0);

        // Maybe reenable products?
        $('#the-list').find('tr').each(function () {
            if ($(this).find('.wtai-cwe-selected').prop('checked')) {
                if( $(this).hasClass('wtai-processing-image-processing') ){
                    $(this).find('.wtai-cwe-selected').prop('disabled', false);
                    $(this).removeClass('wtai-processing');
                    $(this).removeClass('wtai-processing-image-processing');
                }                
            }
        });

        $('.wtai-bulk-button-transfer-text').removeClass('wtai-disabled-during-generation');

        $('.wtai-top-loader-current-status-txt').html( '' );

        //setTimeout(() => {
            // Hide the global loader.
            $('.wtai-ai-logo').removeClass('wtai-hide');
            $('.wtai-global-loader').removeClass('wtai-is-active');
        //}, 3500);
    });

    $(document).on('change.wtai', '.wtai-tb-window-modal-generate .wtai-custom-style-cb, .wtai-tb-window-modal-generate .wtai-custom-tone-cb', function(){
        set_disallowed_combinations_bulk();
    });

    // Display submit review notice.
    //display_submit_review_notice();
    function display_submit_review_notice() {
        if (WTAI_OBJ.submitReviewNoticeHtml) {
            setTimeout(() => {
                if ($('.wtai-table-list-wrapper').find('.wtai-send-review-notice').length > 0) {
                    $('.wtai-table-list-wrapper').find('.wtai-send-review-notice').remove();
                }
                $(WTAI_OBJ.submitReviewNoticeHtml).insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));

                $(window).trigger('resize');
            }, 100);
        }
    }

    // Display submit review notice.
    display_first_visit_notice();
    function display_first_visit_notice() {
        if (WTAI_OBJ.firstVisitNoticeHtml) {
            //console.log('WTAI_OBJ.firstVisitNoticeHtml', WTAI_OBJ.firstVisitNoticeHtml);
            setTimeout(() => {
                if ($('.wtai-table-list-wrapper').find('.wtai-first-visit-notice').length > 0) {
                    $('.wtai-table-list-wrapper').find('.wtai-first-visit-notice').remove();
                }
                $(WTAI_OBJ.firstVisitNoticeHtml).insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));

                $(window).trigger('resize');
            }, 1000);
        }
    }

    // Display cannibalization notice.
    display_cannibalization_notice();
    function display_cannibalization_notice() {
        if (WTAI_OBJ.cannibalizationNoticeHtml) {
            setTimeout(() => {
                if ($('.wtai-table-list-wrapper').find('#wtai-cannibalization-notice').length > 0) {
                    $('.wtai-table-list-wrapper').find('#wtai-cannibalization-notice').remove();
                }
                $(WTAI_OBJ.cannibalizationNoticeHtml).insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));

                $(window).trigger('resize');
            }, 1000);
        }
    }

    // Display missing request id notice.
    display_missing_request_id_notice();
    function display_missing_request_id_notice() {
        setTimeout(() => {
            if( $('#wtai-request-id-filter-not-found-notice').length > 0 ){
                missing_request_id_notice = $('#wtai-request-id-filter-not-found-notice');

                $('.wtai-request-id-filter-not-found-notice').remove();

                $(missing_request_id_notice).insertAfter($('.wtai-table-list-wrapper').find('.wtai-title-header'));

                $(window).trigger('resize');                
            }
            
        }, 1000);
    }

    function add_hover_preview_tooltip_in_grid( field_value, field_name, product_id ){
        var field_td_hover_class = '';
        var hoverClassAdded = false;

        // Check if the field value has ... or &hellip;
        if( field_value.indexOf('...') > -1 || field_value.indexOf('&hellip;') > -1 ){
            field_td_hover_class = 'tooltip_hover';
            hoverClassAdded = true;
        }

        if( hoverClassAdded ){
            $('.wtai-list-table tbody tr#wtai-table-list-' + product_id + ' td.' + field_name).addClass(field_td_hover_class);
            $('.wtai-list-table tbody tr#wtai-table-list-' + product_id + ' td.' + field_name).tooltipster(tooltipster_var);
        }
    }

    function bulkSetActiveValidateTab(){
        var parent = $('.wtai-tb-window-modal-generate');

        var generate_type_identifier = parent.find('.wtai-generate-bulk-type-identifier').val();

        //console.log('generate_type_identifier', generate_type_identifier);

        if( 'bulk_full_automation' == generate_type_identifier ){
            var empty_text_types = false;
            
            if( parent.find('.wtai-bulk-generate-tab-content-text-type').length && parent.find('.wtai-bulk-generate-tab-content-text-type .wtai-product-attr-cb:checked').length <= 0 ){
                empty_text_types = true;
            }

            var textfields = [];
            var is_alt_text_only = false;
            parent.find('.wtai-product-textfields-container').find('.wtai-product-attr-cb:checked').each(function () {
                textfields.push($(this).val());
            });

            if ( 1 == textfields.length && textfields[0] == 'alt_text' ) {
                is_alt_text_only = true;
            }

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

            if( empty_text_types || is_alt_text_only ){
                parent.find('.wtai-bulk-generate-tab-link-item[data-id="text-type"]').trigger('click');
            } else if( empty_keyword_optimization ){    
                parent.find('.wtai-bulk-generate-tab-link-item[data-id="keyword-optimization"]').trigger('click');
            } else if( empty_tone || empty_style ){
                parent.find('.wtai-bulk-generate-tab-link-item[data-id="tone-style-audience"]').trigger('click');
            }

            if( is_alt_text_only ){
                parent.find('.wtai-product-textfields-container').find('.wtai-product-attr-cb').each(function () {
                    if( $(this).val() != 'alt_text' ){
                        $(this).css('border', '1px solid red');
                    }
                });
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

    $(document).on('click.wtai', '.wtai-woocommerce-product-attributes .wtai-details', function(e){
        var parent = $(this).closest('li');
        
        if( parent.find('input[type="checkbox"]').length ){
            // toggle the checkbox state.
            parent.find('input[type="checkbox"]').prop('checked', !parent.find('input[type="checkbox"]').prop('checked')).trigger('change');
        }
    });

    $(document).on('change.wtai', '.wtai-product-research-enabled-single', function(e){
        var is_checked = $(this).prop('checked');
        var product_research_enabled = is_checked ? 'yes' : 'no';

        $('.wtai-product-research-enabled-bulk').prop('checked', is_checked);

        var wtai_nonce = get_product_bulk_nonce();

        // Ajax call to update the product research enabled.
        $.ajax({
            url: WTAI_OBJ.ajax_url,
            type: 'POST',
            data: {
                action: 'wtai_update_product_research_enabled',
                product_research_enabled: product_research_enabled,
                wtai_nonce: wtai_nonce,
            },
            success: function(response){
                //console.log(response);
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    });

    disable_bulk_non_pro_options();
    function disable_bulk_non_pro_options(){
        if( $('.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select').length ){
            $('.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select option[value="wtai_bulk_full_automation"]').prop('disabled', true);
            $('.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select option[value="wtai_bulk_keyword_analysis"]').prop('disabled', true);

            $('.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select option[value="wtai_bulk_full_automation"]').text(WTAI_OBJ.bulkFullaLtomationLabelStarter);
            $('.wtai-bulk-action-option-wrap.wtai-disable-non-pro-options-wrap select option[value="wtai_bulk_keyword_analysis"]').text(WTAI_OBJ.bulkKOLabelStarter);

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

            $('.wtai-bulk-action-option-wrap select option[value="wtai_bulk_full_automation"]').text(WTAI_OBJ.bulkFullaLtomationLabelPro);
            $('.wtai-bulk-action-option-wrap select option[value="wtai_bulk_keyword_analysis"]').text(WTAI_OBJ.bulkKOLabelPro);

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

    // Add this function to properly abort and clear AJAX requests
    function clearAjaxRequests() {
        const ajaxRequests = [
            transferGridAJAX,
            bulkGenerateAJAX,
            reloadDataAJAX,
            pollBackgroundAJAX,
            bulkGenerateTextFieldSaveAJAX,
            bulkTransferTextFieldSaveAJAX,
            referenceProductLazyLoadAJAX,
            referenceProductBulkLazyLoadAJAX,
            saveBulkUserPerferenceAJAX,
            fetchFreshTextFromAPIAJAX,
            fetchFreshTextAltFromAPIAJAX,
            bulkGenerateInitiatedAJAX,
            bulkTransferInitiatedAJAX,
            singleGenerateAJAX,
            processImageSingleAJAX,
            processImageBulkAJAX,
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
        transferGridAJAX = null;
        bulkGenerateAJAX = null;
        reloadDataAJAX = null;
        pollBackgroundAJAX = null;
        bulkGenerateTextFieldSaveAJAX = null;
        bulkTransferTextFieldSaveAJAX = null;
        referenceProductLazyLoadAJAX = null;
        referenceProductBulkLazyLoadAJAX = null;
        saveBulkUserPerferenceAJAX = null;
        fetchFreshTextFromAPIAJAX = null;
        fetchFreshTextAltFromAPIAJAX = null;
        bulkGenerateInitiatedAJAX = null;
        bulkTransferInitiatedAJAX = null;
        singleGenerateAJAX = null;
        processImageSingleAJAX = null;
        processImageBulkAJAX = null;
    }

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

    // Add this function to properly clear timers
    function clearTimers() {
        [
            queueGenerateTimer, 
            pollBackgroundTimer, 
            wtaHistoryScrollTimer, 
            wtaHistoryGlobalScrollTimer
        ].forEach(timer => {
            if (timer) {
                clearTimeout(timer);
                timer = null;
            }
        });

        wtaiSetTimeoutArray.forEach(timer => {
            if (timer) {
                clearTimeout(timer);
                timer = null;
            }
        });
    }    

    // Add this to properly remove event listeners
    function cleanupEventHandlers() {
        $(window).off('resize');

        $(document).off('.wtai'); // Remove all namespaced events
        $(window).off('.wtai');

        $('.wtai-slide-right-text-wrapper .wtai-history').off('scroll');
        $('.wtai-table-list-wrapper .wtai-history').off('scroll');
    }

    function cleanupWindowObjects() {
        // Add all the window objects in an array and then loop clean them.
        const windowObjects = [
            'WTAStreamConnected',
            'currentAltImageBatch',
            'altImageForUpload',
            'altImageSuccessForUpload',
            'altImageBatchForUpload',
            'altImageIdsError',
            'wtaStreamData',
            'wtaStreamQueueProcessing',
            'wtaStreamQueueData',
            'keywordIdeasStartAnalysis',
            'keywordIdeasQueueRequestId',
            'keywordIdeasSource',
            'keywordIdeasSourceType',
            'currentAltImageBatchBulk',
            'maxAltImageBatchNoBulk',
            'altImageForUploadBulk',
            'altImageSuccessForUploadBulk',
            'altImageBatchForUploadBulk',
            'altImageIdsErrorBulk',
        ];

        windowObjects.forEach(object => {
            if (typeof window[object] !== 'undefined') {
                window[object] = null;
                delete window[object];
            }
        });
    }

    function destroyTooltips() {
        try {
            // Check if tooltipster is available
            if (typeof $.fn.tooltipster === 'undefined') {
                return;
            }
    
            // Find all tooltipster instances
            var $tooltips = $('.tooltipstered');
            
            if ($tooltips.length > 0) {
                // First close all open tooltips
                $tooltips.tooltipster('close');
                
                // Then destroy each instance
                $tooltips.each(function() {
                    try {
                        if ($(this).hasClass('tooltipstered')) {
                            $(this).tooltipster('destroy');
                        }
                    } catch (tooltipError) {
                        console.warn('Failed to destroy individual tooltipster:', tooltipError);
                    }
                });
            }
        } catch (e) {
            console.warn('Error in destroyTooltips:', e);
        } finally {
            // Ensure we remove any remaining tooltipster-related classes
            $('.tooltipster-base').remove();
        }
    }

    function destroyWTAI() {        
        clearAjaxRequests();
        clearTimers();
        cleanupEventHandlers();
        cleanupWindowObjects();
        destroyTooltips();
        
        // Clear arrays
        singleGenerationErrorFields = [];
        ajaxBulkRequests = [];
        imageProcessAjaxArray = [];
        wtaiSetTimeoutArray = [];
        
        // Clear cached HTML
        productEditFormHtml = '';
        
        // Reset flags
        bulkTransferCancelled = false;
        bulkGenerateOneOngoing = false;
        bulkCloseInitiated = false;
        
        // Clear other references
        recordSingleProductAttr = null;
        lastGenerationTypeSelected = null;
    }

    $(window).on('beforeunload', destroyWTAI);

    // Enhanced maybe_reload_process_image_upload with additional safety checks
    function maybe_reload_process_image_upload( force_reload = false ){
        if( $('#wtai-confirmation-proceed-image-loader').is(':visible') ){
            //console.log('Confirmation invalid image popup is visible - skipping reload');
            return;
        }

        if( $('#wtai-confirmation-proceed-image-bulk-loader').is(':visible') ){
            //console.log('Confirmation invalid image popup is visible - skipping reload - bulk');
            return;
        }

        if ( $('#wtai-loader-estimated-time').is(':visible') && ! force_reload ) {
            return;
        }

        var is_single_page = false;
        if( $('#wtai-edit-post-id').val() != '' && parseInt( $('#wtai-edit-post-id').val() ) > 0 ){
            is_single_page = true;
        }

        if( $('#wtai-preprocess-image-loader').is(':visible') && $('#wpcontent').hasClass('preprocess-image') ){
            var post_ids = $('#wtai-preprocess-image-loader').attr('data-post-ids');
            var altimages = $('#wtai-preprocess-image-loader').attr('data-altimages');
            var includeFeaturedImage = $('#wtai-preprocess-image-loader').attr('data-include-featured-image');
            var is_doing_ko_analysis = $('#wtai-preprocess-image-loader').attr('data-is-doing-ko-analysis');
            var parentModal = $('.wtai-tb-window-modal-generate');
            var bulk_modal_type = $('#wtai-preprocess-image-loader').attr('data-bulk-modal-type');
            var batch_no = parseInt( $('#wtai-preprocess-image-loader').attr('data-batch-no') );
            var max_batch_no = parseInt( $('#wtai-preprocess-image-loader').attr('data-max-batch-no') );
            var type = $('#wtai-preprocess-image-loader').attr('data-type');
            var generate_only = parseInt( $('#wtai-preprocess-image-loader').attr('data-generate-only') );

            var altimagesList = altimages != '' ? altimages.split(',') : [];

            if( batch_no > 1 ){
                altimagesList = [];
            }

            //console.log('resume image processing ' + type + ' with batch_no: ' + batch_no);

            if( type == 'bulk' && is_single_page == false ){
                if( processImageBulkAJAX != null ){
                    //console.log('bypass if already processing ' + type + ' image process in the middle.');
                    processImageBulkAJAX.abort();
                }

                if( imageProcessAjaxArray.length > 0 ){
                    // Abort all running ajax with action wtai_preprocess_images.
                    $.each(imageProcessAjaxArray, function (index, request) {
                        request.abort();
                    });
                }

                process_image_upload_bulk(post_ids, altimagesList, includeFeaturedImage, is_doing_ko_analysis, parentModal, bulk_modal_type, batch_no);
            } else if( type == 'single' && is_single_page == true ){
                if( processImageSingleAJAX != null ){
                    //console.log('bypass if already processing ' + type + ' image process in the middle.');
                    processImageSingleAJAX.abort();
                }

                if( imageProcessAjaxArray.length > 0 ){
                    // Abort all running ajax with action wtai_preprocess_images.
                    $.each(imageProcessAjaxArray, function (index, request) {
                        request.abort();
                    });
                }

                process_image_upload_single(post_ids, altimagesList, includeFeaturedImage, generate_only, batch_no);
            }            
        } 
        
        if( $('.wtai-single-edit-progress-bar-wrap').is(':visible') 
            && $('.wtai-single-edit-progress-bar-wrap').attr('data-is-doing-ko-image-processing') == '1' ){
            //console.log('KO + Generate image processing conditions met - reloading');
            var post_ids = $('.wtai-single-edit-progress-bar-wrap').attr('data-post-ids');
            var altimages = $('.wtai-single-edit-progress-bar-wrap').attr('data-altimages');
            var includeFeaturedImage = $('.wtai-single-edit-progress-bar-wrap').attr('data-include-featured-image');
            var is_doing_ko_analysis = $('.wtai-single-edit-progress-bar-wrap').attr('data-is-doing-ko-analysis');
            var bulk_modal_type = $('.wtai-single-edit-progress-bar-wrap').attr('data-bulk-modal-type');
            var batch_no = parseInt( $('.wtai-single-edit-progress-bar-wrap').attr('data-batch-no') );
            var max_batch_no = parseInt( $('.wtai-single-edit-progress-bar-wrap').attr('data-max-batch-no') );
            var type = $('.wtai-single-edit-progress-bar-wrap').attr('data-type');
            var generate_only = parseInt( $('.wtai-single-edit-progress-bar-wrap').attr('data-generate-only') );

            var altimagesList = altimages != '' ? altimages.split(',') : [];

            if( batch_no > 1 ){
                altimagesList = [];
            }

            process_image_upload_single(post_ids, altimagesList, includeFeaturedImage, generate_only, batch_no);
        }
    }

    function maybe_reload_single_generate_ko_events(){
        //console.log('triggered by heartbeat');

        if( $('#wtai-product-generate-completed').is(':visible') 
            || $('#wtai-preprocess-image-loader').is(':visible') 
            || $('#wtai-confirmation-proceed-image-loader').is(':visible') 
            || $('#wtai-confirmation-proceed-image-bulk-loader').is(':visible') ){

            // Skip this.
            return;
        }

        if( $('#wtai-edit-post-id').length > 0 && $('#wtai-record-type').length > 0 ){
            if( $('#wtai-edit-post-id').length <= 0 ){
                return;
            }
    
            if( parseInt( $('#wtai-edit-post-id').val() ) <= 0 || $('#wtai-edit-post-id').val() == '' ){
                return;
            }

            var singleGenerateRequestId = $('#wtai-single-generate-request-id').val();
           
            if( singleGenerateRequestId == '' ){
                return;
            }

            if( ( $('.wtai-metabox.wtai-bulk-process').length > 0 || $('.wtai-alt-writetext-metabox.wtai-disabled-click').length > 0 ) ){
                //console.log('WriteText.ai: Single generate and generate + KO events conditions met - reloading');

                check_single_generate_status(); // TODO HANDLING FOR KO + GENERATE.
            } else if( $('.wtai-single-edit-progress-bar-wrap').is(':visible') ){
                //console.log('WriteText.ai: Single KO only event conditions met - reloading');

                check_single_ko_only_status();
            }
        }
    }

    var checkSingleGenerateInterval = null;
    function check_single_generate_status(){
        if( $('.wtai-keyword-pipeline-main-wrap').hasClass('wtai-keyword-pipeline-main-wrap-open') ){
            return;
        }

        if( $('#wtai-product-generate-completed').is(':visible') ){
            return;
        }

        var recordId = $('#wtai-edit-post-id').val();
        var recordType = $('#wtai-record-type').val();
        var wtai_nonce = get_product_edit_nonce();
        
        if( checkSingleGenerateStatusAJAX != null ){
            checkSingleGenerateStatusAJAX.abort();
        }

        var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;
        var is_doing_keyword_analysis = parseInt($('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis'));

        if (isNaN(is_doing_keyword_analysis)) {
            is_doing_keyword_analysis = 0;
        }

        // Lets display the loader.
        $('.wtai-ai-logo').addClass('wtai-hide');
        $('.wtai-global-loader').addClass('wtai-is-active');

        var requestId = $('#wtai-single-generate-request-id').val();

        if( requestId == '' ){
            return;
        }

        checkSingleGenerateStatusAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_check_single_generate_status',
                recordId: recordId,
                recordType: recordType,
                wtai_nonce: wtai_nonce,
                requestId: requestId
            },
            success: function ( data ) {
                var currentRequestId = $('#wtai-single-generate-request-id').val();
                if( currentRequestId == '' ){
                    $('.wtai-ai-logo').removeClass('wtai-hide');
                    $('.wtai-global-loader').removeClass('wtai-is-active');
                    $('.wtai-top-loader-current-status-txt').html(''); 
                    return;
                }

                var request_data = data.request_data;
                var generate_status = request_data.status;
                var subType = parseInt( request_data.subType );
                var has_data = data.has_data;

                if( has_data != 'yes' ){
                    $('.wtai-ai-logo').removeClass('wtai-hide');
                    $('.wtai-global-loader').removeClass('wtai-is-active');
                    $('.wtai-top-loader-current-status-txt').html(''); 
                    return;
                }

                if( generate_status == 'Completed' ){
                    var altImageIds = [];
                    $('.wtai-image-alt-metabox').each(function () {
                        var meta_object = $(this);
                        var image_id = meta_object.attr('data-id');
    
                        if (meta_object.find('.wtai-checkboxes-alt').is(':checked')) {
                            altImageIds.push(image_id);
                        }
                    });
                    
                    if( altImageIds.length > 0 ){
                        var altTextMessageEntry = {
                            encodedMsg: {
                                status: generate_status,
                                recordId: altImageIds.join(','),
                            }
                        };

                        $(document).trigger('wtaSingleGenerateImageAltText', altTextMessageEntry);
                    }

                    handlingForCompletedSinglePageGeneration( recordId, subType );
                } else {
                    // Lets display the loader.
                    if( $('.wtai-generation-error').length <= 0 ){
                        $('.wtai-ai-logo').addClass('wtai-hide');
                        $('.wtai-global-loader').addClass('wtai-is-active');
                    }

                    if( generate_status == 'Running' && ( subType == 1 || subType == 2 ) ){
                        // Lets disable running ids or queued ids.
                        var runningIds = request_data.runningIds;
                        var queuedIds = request_data.queuedIds;

                        if( runningIds.length > 0 ){
                            $.each(runningIds, function (index, productID) {
                                if ($('#the-list #wtai-table-list-' + productID).length) {
                                    $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                                    $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('disabled_on_edit_button');
                                }
                            });
                        }

                        if( queuedIds.length > 0 ){
                            $.each(queuedIds, function (index, productID) {
                                if ($('#the-list #wtai-table-list-' + productID).length) {
                                    $('#the-list #wtai-table-list-' + productID).addClass('wtai-processing');
                                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', true);
                                    $('#the-list #wtai-table-list-' + productID).find('.transfer_feature').addClass('disabled_on_edit_button');
                                }
                            });
                        }
                    }
                }

                checkSingleGenerateStatusAJAX = null;
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    function check_single_ko_only_status(){
        if( $('.wtai-keyword-pipeline-main-wrap').hasClass('wtai-keyword-pipeline-main-wrap-open') ){
            return;
        }

        if( $('#wtai-product-generate-completed').is(':visible') ){
            return;
        }

        var recordId = $('#wtai-edit-post-id').val();
        var recordType = $('#wtai-record-type').val();
        var wtai_nonce = get_product_edit_nonce();

        if( checkSingleKOOnlyStatusAJAX != null ){
            checkSingleKOOnlyStatusAJAX.abort();
        }

        var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;
        var is_doing_keyword_analysis = parseInt($('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis'));

        if (isNaN(is_doing_keyword_analysis)) {
            is_doing_keyword_analysis = 0;
        }

        checkSingleKOOnlyStatusAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_check_single_ko_only_status',
                recordId: recordId,
                recordType: recordType,
                wtai_nonce: wtai_nonce
            },
            success: function ( data ) {
                var keyword_optimization_data = data.keyword_optimization_data;
                var ko_status = keyword_optimization_data.analysis_status;
                var ko_status_display = keyword_optimization_data.api_results.statusMessage;

                if( ko_status == 'Completed' ){
                    var messageEntry = {
                        encodedMsg: {
                            status: ko_status,
                            recordId: recordId,
                            statusDisplay: ko_status_display
                        }
                    };

                    //console.log('WriteText.ai: Single KO only status check completed - triggering wtaiProcessKeywordOptimization ', messageEntry);

                    $(document).trigger('wtaiProcessKeywordOptimization', messageEntry);
                }

                checkSingleKOOnlyStatusAJAX = null;
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    $(document).on('change.wtai', '.wtai-templates-filter-rd', function() {
        var selected_template = $(this).val();

        $('.wtai-templates-filter-option-dropdown').val('');

        if (selected_template == 'all') {
            $('.wtai-templates-filter-option-dropdown').prop('disabled', true);
        } else {
            $('.wtai-templates-filter-option-dropdown').prop('disabled', true);

            $('.wtai-templates-filter-option-dropdown-' + selected_template).prop('disabled', false);
            $('.wtai-templates-filter-option-dropdown-' + selected_template).val('');
        }
    });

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

    function buildUniqueBulkInternalID(){
        if (wtaiBulkModule && typeof wtaiBulkModule.buildUniqueBulkInternalID === 'function') {
            return wtaiBulkModule.buildUniqueBulkInternalID();
        }

        return Date.now() + Math.random().toString(36).substring(2, 15);
    }

    $(document).on('wtaiBulkProgressBarNoticeLabelUpdate', function(){
        updateBulkProgressBarNoticeLabel();
    });

    // Update the bulk progress bar notice label.
    function updateBulkProgressBarNoticeLabel(){
        if (wtaiBulkModule && typeof wtaiBulkModule.updateBulkProgressBarNoticeLabel === 'function') {
            wtaiBulkModule.updateBulkProgressBarNoticeLabel();
        }
    }

    $(document).on('click', '.wtai-bulk-refresh-page-notification-ok-btn', function(){
        $('#wtai-bulk-refresh-page-notification').hide();

        location.reload();
    });

    setScreenOptionMaxValue();
    function setScreenOptionMaxValue(){
        if( $('#wtai_product_list_per_page').length > 0 ){
            $('#wtai_product_list_per_page').attr('max', WTAI_OBJ.maxPageLimitGrid);
        }
    }

    function saveProductListCheckboxStates() {
        var checkboxStates = {};
        
        // Get existing selections from sessionStorage
        var existingSelections = {};
        try {
            var stored = sessionStorage.getItem('wtai_product_list_selections');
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
                    var altImageIds = $row.attr('data-image-ids');
                    
                    checkboxStates[postID] = {
                        checked: true,
                        mainImageId: mainImageId || null,
                        altImageIds: altImageIds || null,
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
        sessionStorage.setItem('wtai_product_list_selections', JSON.stringify(mergedSelections));

        sessionStorage.setItem('wtai_selection_current_language', WTAI_OBJ.currentLanguage);
        
        //console.log('mergedSelections:', mergedSelections);
        //console.log('Merged selections:', Object.keys(mergedSelections).length, 'total items');
    }

    function loadProductListCheckboxStates() {
        maybeClearCurrentLanguageFromStorage();

        var savedStates = sessionStorage.getItem('wtai_product_list_selections');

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

            setTimeout(updateProductSelectionCounter, 100);
            
        } catch (e) {
            console.error('Error loading product list checkbox states:', e);
        }
    }

    function clearProductListCheckboxStates() {
        sessionStorage.removeItem('wtai_product_list_selections');

        $('#the-list tr .wtai-cwe-selected').prop('checked', false);
    }

    // Handle "check all" checkbox changes
    $(document).on('change', '.wtai-list-table #cb-select-all-1', function() {
        // Save the state
        saveProductListCheckboxStates();

        setTimeout(updateProductSelectionCounter, 100);
    });

    // Add event handler for checkbox changes
    $(document).on('change.wtai', '#the-list tr .wtai-cwe-selected', function() {
        saveProductListCheckboxStates();

        setTimeout(updateProductSelectionCounter, 100);
    });

    // Load states when page loads
    // Small delay to ensure DOM is fully loaded
    setTimeout(function() {
        loadProductListCheckboxStates();
    }, 500);

    $(document).on('click', '#wtai-clear-product-selections', function( e ) {
        e.preventDefault();
        
        clearProductListCheckboxStates();

        // Reload the page.
        location.reload();
    });

    // Optional: Add a counter showing how many products are selected across all pages
    function updateProductSelectionCounter() {
        var savedStates = sessionStorage.getItem('wtai_product_list_selections');
        if (savedStates) {
            try {
                var checkboxStates = JSON.parse(savedStates);
                var totalSelected = Object.values(checkboxStates).filter(function (s) {
                    return s && s.checked === true;
                }).length;

                var counterText = totalSelected <= 1 ? WTAI_OBJ.bulkSelectionSingleCounterText : WTAI_OBJ.bulkSelectionMultipleCounterText;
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

    function getSelectedProductIdsFromStorage() {
        try {
            var stored = sessionStorage.getItem('wtai_product_list_selections');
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

    function getSelectedProductsImageDataFromStorage() {
        try {
            var stored = sessionStorage.getItem('wtai_product_list_selections');
            if (stored) {
                var selections = JSON.parse(stored);
                var imageData = {};
                
                Object.keys(selections).forEach(function(postID) {
                    var selection = selections[postID];
                    if (selection.checked) {
                        imageData[postID] = {
                            mainImageId: selection.mainImageId,
                            altImageIds: selection.altImageIds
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

    function maybeClearCurrentLanguageFromStorage() {
        var currentLanguage = sessionStorage.getItem('wtai_selection_current_language');

        if (currentLanguage !== WTAI_OBJ.currentLanguage) {
            sessionStorage.removeItem('wtai_selection_current_language');
            clearProductListCheckboxStates();
            //console.log('Language switcher clicked, cleared selections');
        }
    }

    // Monitor multiple events
    $(document).on('click', '#wpadminbar a[href*="lang="], .wpml-ls-item a, .polylang-lang a, #wpadminbar .wpml-ls-item a, #wpadminbar .polylang-lang a', function() {
        clearProductListCheckboxStates();
        //console.log('Language switcher clicked, cleared selections');
    });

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
            $('#the-list #wtai-table-list-' + completedId).find('.wtai-cwe-selected').prop('disabled', false);

            $('#the-list #wtai-table-list-' + completedId).find('td.tooltip_hover').attr( 'data-text', '' );
        });

        //console.log('finish is called with completedIds', completedIds);

        load_grid_transferred_values( completedIds );
    });

    function load_grid_transferred_values( record_ids = [] ){
        if (record_ids.length <= 0) {
            return;
        }

        var wtai_nonce = get_product_bulk_nonce();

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
                url: WTAI_OBJ.ajax_url,
                data: {
                    action: 'wtai_get_grid_transferred_values',
                    record_ids: batch.join(','),
                    record_type: 'product',
                    wtai_nonce: wtai_nonce,
                    wtai_language: WTAI_OBJ.currentLanguage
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

    function displayDisabledAltTextToolTip(){
        $('.wtai-fields-with-template-container .wtai-product-attr-cb-alt_text').each(function(){
            if( $(this).is(':disabled') ){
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

                $(this).tooltipster('content', '<span class="wtai-alt-text-only-disabled-tooltip-content">' + WTAI_OBJ.altTextOnlyDisabledTooltip + '</span>' );

                $(this).hover(function () {
                    try {
                        if( $(this).is(':disabled') ){
                            $(this).tooltipster('enable');
                        } else {
                            $(this).tooltipster('disable');
                        }
                    } catch (e) {
                    }
                }, function () {
                    try {
                        $(this).tooltipster('disable');
                    } catch (e) {
                    }
                });

                $(this).tooltipster('enable');
            } else {
                try {
                    $(this).tooltipster('disable');
                } catch (e) {
                }
            }
        });
    }

    // Close popup when clicking outside of it
    $(document).on('click.wtai', function(e) {
        var $popup = $('.wtai-bulk-no-template-warning-wrap:visible');
        
        if ($popup.length > 0) {
            var $target = $(e.target);
            
            // Don't close if clicking on the popup or its children
            if ($popup.is($target) || $popup.has($target).length > 0) {
                return;
            }
            
            // Don't close if clicking on buttons that might trigger actions
            if ($target.closest('button, .button, a.button, input[type="button"], input[type="submit"]').length > 0) {
                // Check if it's not the popup's own buttons
                if ($target.closest('.wtai-bulk-no-template-warning-wrap').length === 0) {
                    return; // Don't close if clicking other buttons
                }
            }
            
            // Close the popup
            $popup.hide();
            $popup.attr('data-proceed', '0');
        }
    });

    // Prevent clicks inside popup from closing it
    $(document).on('click.wtai', '.wtai-bulk-no-template-warning-wrap', function(e) {
        e.stopPropagation();
    });

    $(document).on('wtaCompletedSingleGenerate.wtai', function (e, messageEntry) {
        //console.log('wtaEnableWTAList', messageEntry);
        e.stopImmediatePropagation();   

        var completedIds = messageEntry.encodedMsg.completedIds;
        var failedIds = messageEntry.encodedMsg.failedIds;
        var requestStatus = messageEntry.encodedMsg.status;
        var subType = parseInt( messageEntry.encodedMsg.subType );
        var totalJobs = parseInt( messageEntry.encodedMsg.total );

        var record_id = 0;
        if( $('#wtai-edit-post-id').length > 0 && $('#wtai-edit-post-id').val() != '' ){
            record_id = $('#wtai-edit-post-id').val();
        }

        if( record_id == 0 ){
            return;
        }

        // Bypass if current product id is NOT in the completedIds array.
        if( completedIds.indexOf( record_id ) == -1 ){
            //console.log('current product is not in the completedIds array');
            return;
        }

        // Bypass if request status is NOT Completed.
        if( requestStatus != 'Completed' && requestStatus != 'Cancelled' && requestStatus != 'Failed' ){
            return;
        }       

        if( totalJobs > 1 ){
            return;
        }

        var is_failed = false;
        if( requestStatus == 'Failed' || failedIds.indexOf( record_id ) != -1 ){
            // Set the progress bar label text.
            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').html(WTAI_KEYWORD_OBJ.keywordAnalysisFailedLabel);

            /*setTimeout(function(){
                $('.wtai-global-loader').removeClass('wtai-is-active');
                $('.wtai-ai-logo').removeClass('wtai-hide');
                $('.wtai-top-loader-current-status-txt').html('');                  
            }, 1000);*/

            is_failed = true;
        }

        handlingForCompletedSinglePageGeneration( record_id, subType, is_failed );
    });

    function handlingForCompletedSinglePageGeneration( record_id = 0, subType = 0, is_failed = false ){
        if( record_id == 0 ){
            return;
        }

        var current_record_id = 0;
        if( $('#wtai-edit-post-id').length > 0 && $('#wtai-edit-post-id').val() != '' ){
            current_record_id = $('#wtai-edit-post-id').val();
        }

        if( current_record_id != record_id ){
            return;
        }

        var button = $('.wtai-page-generate-all');

        $('.wtai-bulk-process').each(function () {
            var meta_object = $(this);
            meta_object.removeClass('wtai-bulk-complete');
            meta_object.removeClass('wtai-bulk-writing');

            meta_object.removeClass('wtai-bulk-process');
            meta_object.find('.wtai-checkboxes').prop('disabled', false);
            meta_object.removeClass('wtai-disabled-click');

            meta_object.addClass('wtai-loading-metabox');
        });

        //remove completed class
        $('.wtai-image-alt-metabox').removeClass('wtai-loading-state');
        $('.wtai-image-alt-metabox').removeClass('wtai-bulk-complete');
        $('.wtai-alt-writetext-metabox .postbox-header .wtai-checkboxes').prop('disabled', false);
        $('.wtai-alt-writetext-metabox').removeClass('wtai-disabled-click');
        $('.wtai-image-alt-metabox .wtai-wp-editor-setup-alt').prop('disabled', false);

        $('.wtai-page-generate-all').removeClass('wtai-pre-process-image-done');

        button.removeClass('disabled');
        button.removeClass('wtai-proceed');

        $('.wtai-checkboxes-all').removeClass('disabled');
        $('.wtai-checkboxes-all').prop('disabled', false);
        $('.wtai-review-check').prop('disabled', false);
        $('.wtai-review-check').prop('checked', false);

        $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').removeClass('wtai-generating');

        getKeywordOverallDensity();              

        var auto_generate_after_ko = 1;
        var displayCompletedPopup = false;
        if ( subType == 0 ) {
            displayCompletedPopup = true;
        } else {
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');
            $('.wtai-top-loader-current-status-txt').html('');  
            
            if( ! is_failed ){
                displayKeywordDrawerAfterGenerateV2( true ); 
            }              
        }

        $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis', '0');

        reset_image_alt_local_data();

        window.wtaStreamQueueProcessing = false;

        $('.wtai-image-alt-metabox').removeClass('wtai-error-upload');

        $('.wtai-page-generate-all').attr('data-rewrite', '0');

        handle_single_bulk_buttons('enable');
        handle_save_button_state();
        handle_single_transfer_button_state();
        bulk_transfer_button_behavior();

        if ($('input.wtai-custom-style-ref-prod').is(':checked') == false) {
            $('.wtai-generate-wrapper .button-primary.toggle').removeClass('disabled');
        }
        else {
            $('.wtai-generate-wrapper .button-primary.toggle').addClass('disabled');
        }

        $('.wtai-generate-wrapper .button-primary.toggle').removeClass('wtai-generating');

        //reset keyword views analysis count
        updateKeywordAnaysisViewCount(true);

        $('#postbox-container-2 .postbox.wtai-metabox').addClass('wtai-loading-metabox');

        if( $('#postbox-container-2 .postbox.wtai-metabox').find('.wtai-generate-disable-overlay-wrap.wtai-shown').length ){
            $('#postbox-container-2 .postbox.wtai-metabox').find('.wtai-generate-disable-overlay-wrap.wtai-shown').removeClass('wtai-shown');
        }       
        
        if( $('#postbox-container-2 .postbox.wtai-alt-writetext-metabox').find('.wtai-generate-disable-overlay-wrap.wtai-shown').length ){
            $('#postbox-container-2 .postbox.wtai-alt-writetext-metabox').find('.wtai-generate-disable-overlay-wrap.wtai-shown').removeClass('wtai-shown');
        } 

        fetchFreshTextFromAPI(record_id, '', true, 1, 0, 1, 1, displayCompletedPopup, is_failed);
    }

    function showBulkFinishedPopup(){
        // Display the bulk refresh page notification.
        $('#wtai-bulk-refresh-page-notification').show(); 
        $('.wtai-bulk-refresh-page-notification-overlay').show(); 
        $('body').addClass('wtai-bulk-refresh-page-notification-displayed');      
        
        $('.wtai-ai-logo').removeClass('wtai-hide');
        $('.wtai-global-loader').removeClass('wtai-is-active');
    }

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
        var tooltipContent = WTAI_OBJ.emptyModelTooltip;
        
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

    // Then add this function somewhere in your code (you can add it near the displayDisabledAltTextToolTip function around line 21658)
    function initializeEmptyTrainedAIModelSingleTooltip() {
        // Remove existing tooltip if it exists
        $('.wtai-single-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').each(function() {
            if ($(this).hasClass('tooltipstered')) {
                $(this).tooltipster('destroy');
            }
        });
    
        // Initialize tooltip for empty trained AI model wrap
        $('.wtai-single-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').tooltipster({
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
        var tooltipContent = WTAI_OBJ.emptyModelTooltip;
        
        $('.wtai-single-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').tooltipster('content', tooltipContent);
    
        // Enable tooltip
        $('.wtai-single-trained-ai-model-wrap.wtai-empty-trained-ai-model-wrap .wtai-trained-model-tooltip-event-wrap').tooltipster('enable');
    }

    $(document).on('wtaisetDoNotShowImageInvalidPopup.wtai', function(e){
        e.stopImmediatePropagation();

        setDoNotShowImageInvalidPopup();
    });

    function setDoNotShowImageInvalidPopup(){
        var cb = $('.wtai-do-not-show-image-invalid-popup-checkbox');
        var isChecked = cb.prop('checked');
        var doNotShowAgain = isChecked ? '1' : '0';

        var wtai_nonce = get_product_bulk_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_set_do_not_show_image_invalid_popup',
                doNotShowAgain: doNotShowAgain,
                wtai_nonce: wtai_nonce
            },
            success: function (data) {
                if( doNotShowAgain == '1' ){
                    $('.wtai-page-generate-all').addClass('wtai-do-not-show-image-invalid-popup');
                }  
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    $(document).on('click.wtai', '.wtai-bulk-save-to-global-settings-cta', function (e) {    
        var no_error = false;

        var wtai_nonce = get_product_bulk_nonce();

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

        var product_desc_min_length = parentModal.find('#wtai-product-description-length-min').val();
        var product_desc_max_length = parentModal.find('#wtai-product-description-length-max').val();
        var product_excerpt_min_length = parentModal.find('#wtai-product-excerpt-length-min').val();
        var product_excerpt_max_length = parentModal.find('#wtai-product-excerpt-length-max').val();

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
            url: WTAI_OBJ.ajax_url,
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
                record_type: 'product',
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

    $(document).on('click.wtai', '.wtai-bulk-selection-filter-cancel-btn', function(e){
        $('.wtai-bulk-selection-filter-modal').hide();

        proceedMismatchFilterAndProductSelections = false;
    });

    $(document).on('click.wtai', '.wtai-bulk-selection-filter-proceed-btn', function(e){
        $('.wtai-bulk-selection-filter-modal').hide();

        // Show the bulk modal.
        proceedMismatchFilterAndProductSelections = true;

        // Call this function window.wtaiGetProductAttr
        $('.button.wtai-bulk-generate-action').trigger('click');
    });

    function wtaiClampChildrenProductsToRows($root, maxRows) {
        maxRows = maxRows || 3;
    
        $root.find('.wtai-children-products-wrap').each(function () {
            var $box = $(this);
            var $list = $box.find('.wtai-product-type-list-items-wrap');
        
            if (!$list.length) return;
        
            // Reset previous state
            $list.find('.wtai-product-type-load-more-wrap').remove();
            var $items = $list.find('.wtai-product-type-list-item');
            $items.removeClass('wtai-hidden');
        
            if ($items.length === 0) return;
        
            // Measure row tops BEFORE hiding anything
            var tops = [];
            $items.each(function () {
                tops.push(this.offsetTop);
            });
        
            // Unique + sort
            tops = tops.filter(function (v, i, a) { return a.indexOf(v) === i; })
                        .sort(function (a, b) { return a - b; });
        
            // If <= maxRows, no need for Load more
            if (tops.length <= maxRows) return;
        
            var cutoffTop = tops[maxRows - 1];
        
            // Hide items beyond the allowed last row
            $items.each(function () {
                if (this.offsetTop > cutoffTop) {
                $(this).addClass('wtai-hidden');
                }
            });
        
            // Add Load more… inside the bordered flex container
            var $moreWrap = $('<div class="wtai-product-type-load-more-wrap"></div>');
            var $moreLink = $('<a href="#" class="wtai-product-type-load-more">'+WTAI_OBJ.loadMoreText+'</a>');
        
            $moreLink.on('click', function (e) {
                e.preventDefault();
                $items.removeClass('wtai-hidden');
                $moreWrap.remove(); // remove link after expanding (matches your screenshot behavior)
            });
        
            $moreWrap.append($moreLink);
            $list.append($moreWrap);
        });
    }
    
    // Re-run on resize (debounced) because flex wrapping changes
    var wtaiResizeTimer = null;
    $(window).on('resize', function () {
        clearTimeout(wtaiResizeTimer);
        wtaiResizeTimer = setTimeout(function () {
            wtaiClampChildrenProductsToRows($(document), 3);
        }, 150);
    });

    function wtaiChildInfoTooltipReposition(){
        const TOOLTIP_ID = 'wtai-child-info-tooltip';
        const TOOLTIP_SEL = '#' + TOOLTIP_ID;
      
        let activeAnchor = null;
        let hideTimer = null;
      
        function ensureTooltip() {
          let $tt = $(TOOLTIP_SEL);
          if (!$tt.length) {
            $tt = $('<div/>', { id: TOOLTIP_ID, class: 'wtai-child-info-tooltip', role: 'tooltip' })
              .hide();
            $('body').append($tt);
          }
          return $tt;
        }
      
        function clearHideTimer() {
          if (hideTimer) {
            clearTimeout(hideTimer);
            hideTimer = null;
          }
        }
      
        function scheduleHide() {
          clearHideTimer();
          hideTimer = setTimeout(hideTooltip, 120); // small delay prevents flicker
        }
      
        function hideTooltip() {
          clearHideTimer();
          activeAnchor = null;
          $(TOOLTIP_SEL).hide().empty();
        }
      
        function setTooltipContentFrom($item) {
          const $src = $item.find('.wtai-product-type-list-item-info-wrap');
          if (!$src.length) return false;
      
          const $tt = ensureTooltip();
          // clone inner nodes so we keep original hidden markup untouched
          $tt.empty().append($src.children().clone());
          return true;
        }
      
        function positionTooltip() {
            if (!activeAnchor) return;
          
            const $tt = $(TOOLTIP_SEL);
            if (!$tt.length || !$tt.is(':visible')) return;
          
            const margin = 15;
            const anchorRect = activeAnchor.getBoundingClientRect();
          
            // Measure tooltip
            const ttRect = $tt[0].getBoundingClientRect();
          
            // Default: ABOVE the item, horizontally centered
            let top  = anchorRect.top - margin - ttRect.height;
            let left = anchorRect.left + (anchorRect.width - ttRect.width) / 2;
          
            // If not enough room above, place BELOW the item
            if (top < margin) {
              top = anchorRect.bottom + margin;
            }
          
            // If below also overflows bottom, clamp within viewport
            if (top + ttRect.height > window.innerHeight - margin) {
              top = Math.max(margin, window.innerHeight - margin - ttRect.height);
            }
          
            // Clamp horizontally within viewport
            left = Math.max(margin, Math.min(left, window.innerWidth - margin - ttRect.width));
          
            $tt.css({ top: top + 'px', left: left + 'px' });
        }
      
        function showForItem($item) {
          clearHideTimer();
      
          if (!setTooltipContentFrom($item)) return;
      
          activeAnchor = $item[0];
          const $tt = ensureTooltip();
          $tt.show();
          positionTooltip();
        }
      
        // Hover/focus handlers
        $(document).on('mouseenter', '.wtai-product-type-list-items-wrap .wtai-product-type-list-item', function(){
          showForItem($(this));
        });
      
        $(document).on('mouseleave', '.wtai-product-type-list-items-wrap .wtai-product-type-list-item', function(e){
          // If moving into tooltip, don't hide
          const to = e.relatedTarget;
          if (to && $(to).closest(TOOLTIP_SEL).length) return;
          scheduleHide();
        });
      
        // Keep open while hovering tooltip itself
        $(document).on('mouseenter', TOOLTIP_SEL, function(){
          clearHideTimer();
        });
        $(document).on('mouseleave', TOOLTIP_SEL, function(){
          scheduleHide();
        });
      
        // Keyboard support (optional but nice)
        $(document).on('focusin', '.wtai-product-type-list-items-wrap .wtai-product-type-list-item', function(){
          showForItem($(this));
        });
        $(document).on('focusout', '.wtai-product-type-list-items-wrap .wtai-product-type-list-item', function(){
          scheduleHide();
        });
      
        // Reposition while scrolling/resizing
        $(window).on('resize scroll', function(){
          if (activeAnchor) positionTooltip();
        });
      
        // If your scroll is on the list itself, also reposition on that scroll:
        $(document).on('scroll', '.wtai-product-type-list-items-wrap', function(){
          if (activeAnchor) positionTooltip();
        });
      
        // Hide if clicking elsewhere
        $(document).on('mousedown', function(e){
          const $tt = $(TOOLTIP_SEL);
          if (!$tt.length || !$tt.is(':visible')) return;
      
          if ($(e.target).closest('.wtai-product-type-list-item').length) return;
          if ($(e.target).closest(TOOLTIP_SEL).length) return;
      
          hideTooltip();
        });     
        
        document.addEventListener('scroll', function(e) {
            if ($(e.target).closest('.wtai-slide-right-text-wrapper').length) {
                if (activeAnchor) positionTooltip();
            }
        }, true);
    }

    function handlingTooltipForDisableGenerateButton(){
        // Check if the generate button is disabled.       
        try {
            $('.wtai-page-generate-all').each(function () {
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        $(this).tooltipster('destroy');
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
                    content: '...',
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
    
                var tooltipContent = WTAI_OBJ.disableGenerateButtonTooltip;
                $(this).tooltipster('content', tooltipContent);
    
                // Enable tooltip on hover when button is disabled
                $(this)
                .off('mouseenter.wtaiTooltip mouseleave.wtaiTooltip')
                .on('mouseenter.wtaiTooltip', function () {
                    if (($(this).is(':disabled') || $(this).hasClass('wtai-disabled') || $(this).hasClass('disabled')) &&
                        !$(this).hasClass('wtai-generating') && !$(this).hasClass('wtai-force-disabled')) {
                        $(this).tooltipster('enable');
                    } else {
                        $(this).tooltipster('disable');
                    }
                })
                .on('mouseleave.wtaiTooltip', function () {
                    $(this).tooltipster('hide');
                });
    
                if( ($(this).is(':disabled') || $(this).hasClass('wtai-disabled') || $(this).hasClass('disabled')) 
                    && !$(this).hasClass('wtai-generating') 
                    && !$(this).hasClass('wtai-force-disabled') ){
                    try {
                        $(this).tooltipster('enable');
                    } catch (e) {
                        // Tooltip not initialized yet or already enabled
                    }
                } else {
                    try {
                        $(this).tooltipster('disable');
                    } catch (e) {
                        // Tooltip not initialized yet or already disabled
                    }
                }
            });
        }
        catch (err) {
        }
    }

    function handlingTooltipForDisableTransferButton(){
        // Check if the generate button is disabled.       
        try {
            $('.wtai-bulk-button-transfer-text').each(function () {
                try{
                    if( $(this).hasClass('tooltipstered') ){
                        $(this).tooltipster('destroy');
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
                    content: '...',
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
    
                var tooltipContent = WTAI_OBJ.disableTransferButtonTooltip;
                $(this).tooltipster('content', tooltipContent);
    
                // Enable tooltip on hover when button is disabled
                $(this)
                .off('mouseenter.wtaiTooltip mouseleave.wtaiTooltip')
                .on('mouseenter.wtaiTooltip', function () {
                    if (($(this).is(':disabled') || $(this).hasClass('wtai-disabled') || $(this).hasClass('disabled')) &&
                        !$(this).hasClass('wtai-generating') &&
                        !$(this).hasClass('wtai-force-disabled') &&
                        !$(this).hasClass('wtai-disabled-during-generation') &&
                        !$(this).hasClass('wtai-processing-disabled-button')) {
                        $(this).tooltipster('enable');
                    } else {
                        $(this).tooltipster('disable');
                    }
                })
                .on('mouseleave.wtaiTooltip', function () {
                    $(this).tooltipster('hide');
                });
    
                if( ($(this).is(':disabled') || $(this).hasClass('wtai-disabled') || $(this).hasClass('disabled')) 
                    && !$(this).hasClass('wtai-generating') 
                    && !$(this).hasClass('wtai-force-disabled')
                    && !$(this).hasClass('wtai-disabled-during-generation') 
                    && !$(this).hasClass('wtai-processing-disabled-button')
                ){
                    try {
                        $(this).tooltipster('enable');
                    } catch (e) {
                        // Tooltip not initialized yet or already enabled
                    }
                } else {
                    try {
                        $(this).tooltipster('disable');
                    } catch (e) {
                        // Tooltip not initialized yet or already disabled
                    }
                }
            });
        }
        catch (err) {
        }
    }

    function loadTemplatesFilter(){
        if( $('.wtai-templates-options-wrap').hasClass('wtai-loading') || $('.wtai-templates-options-wrap').hasClass('wtai-templates-loaded') ){
            return;
        }

        var wtai_nonce = get_product_edit_nonce();

        $('.wtai-templates-options-wrap').addClass('wtai-loading');

        var wtai_filter_template = $('.wtai-templates-filter-options-wrap').attr('data-selected-template');

        var wtai_filter_templates_select = '';
        if( wtai_filter_template != '' ){
            wtai_filter_templates_select = $('.wtai-templates-filter-options-wrap').attr('data-selected-value');
        }         

        //console.log('wtai_filter_template' + wtai_filter_template);
        //console.log('wtai_filter_templates_select' + wtai_filter_templates_select);

        var record_type = $('.wtai-record-type').val();

        var data = {
            action: 'wtai_load_templates_filter',
            wtai_nonce: wtai_nonce,
            record_type: record_type,
            wtai_filter_template: wtai_filter_template,
            wtai_filter_templates_select: wtai_filter_templates_select,
        };

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data,
            success: function ( data ) {
                if (!data || !data.filter_options) {
                    $('.wtai-templates-options-wrap').removeClass('wtai-loading');
                    handleAjaxError({ responseText: 'Invalid template filter response.' });
                    return;
                }
                
                var filter_options = data.filter_options;

                $('.wtai-templates-options-wrap').removeClass('wtai-loading');
                $('.wtai-templates-options-wrap').addClass('wtai-templates-loaded');

                // Loop through the filter options and add them to the templates options wrap.
                $.each(filter_options, function(key, value){
                    $('.wtai-templates-filter-option-dropdown-' + key).append(value);
                });

                $('.wtai-checkbox-dropdown').removeClass('wtai-disabled');

                validateTemplateFilter();
            },
            error: function (jqXHR, textStatus, errorThrown) {
                $('.wtai-templates-options-wrap').removeClass('wtai-loading');
                handleAjaxError(jqXHR, textStatus, errorThrown);
            },
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    }

    $(document).on('click.wtai', '.wtai-status-type-rd[value="templates"]', function(e){
        loadTemplatesFilter();
    });

    function check_if_template_has_image( fieldTemplateIds ){
        ajaxWithRetrySingleEdit({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_check_if_template_has_image',
                templateIds: fieldTemplateIds,
                wtai_nonce: get_product_edit_nonce(),
            },
            success: function ( data ) {
                var template_has_image = data.template_has_image == '1' ? '1' : '0';

                $('.wtai-page-generate-all').attr('data-template-image-check', '1');
                $('.wtai-page-generate-all').attr('data-template-has-image', template_has_image);

                $('.wtai-page-generate-all').removeClass('disabled');
                $('.wtai-page-generate-all').removeClass('wtai-generating');
                $('.wtai-page-generate-all').trigger('click');
            },
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        }, 3, 1000);
    }

    $(document).on('click', '.wtai-prod-attr-select-all-cb', function(){
        var isChecked = $(this).prop('checked');

        $('.wtai-woocommerce-product-attributes .wtai-p-attr-checkboxes').prop('checked', isChecked);

        // Update user preference for product attributes.
        recordProductAttributeUserPreference();

        // Update user preference for product research.
        $('.wtai-product-research-enabled-single').trigger('change');
    });

    function handleSingleProductAttributeSelectAllCheckedState(){
        if( $('.wtai-woocommerce-product-attributes .wtai-p-attr-checkboxes').length == $('.wtai-woocommerce-product-attributes .wtai-p-attr-checkboxes:checked').length ){
            $('.wtai-prod-attr-select-all-cb').prop('checked', true)
        } else {
            $('.wtai-prod-attr-select-all-cb').prop('checked', false)
        }      
    }

    function wtaiRestoreWpPreserve(html) {
        if (!html) return html;

        const wrapper = document.createElement('div');

        wrapper.innerHTML = html;
        wrapper.querySelectorAll('[data-wp-preserve]').forEach((node) => {
          const preserved = node.getAttribute('data-wp-preserve');
          if (!preserved) return;
          const decoded = decodeURIComponent(preserved);
          node.outerHTML = decoded; // replace placeholder with original <script>/<style>...
        });

        return wrapper.innerHTML;
    }

    function hideBulkLoader(){
        if (wtaiBulkModule && typeof wtaiBulkModule.hideBulkLoader === 'function') {
            wtaiBulkModule.hideBulkLoader();
        }
    }

    function ajaxWithRetrySingleEdit(ajaxOptions, maxRetries = 3, retryDelay = 1000) {
        let attempt = 0;
        function run() {
            const request = $.ajax({
                ...ajaxOptions,
                error: function (jqXHR, textStatus, errorThrown) {
                    const isNetworkError =
                        textStatus === 'error' &&
                        jqXHR &&
                        jqXHR.status === 0; // network-level failure
                    const shouldRetry = isNetworkError && attempt < maxRetries;
                    if (shouldRetry) {
                        attempt++;
                        setTimeout(run, retryDelay * attempt); // simple backoff
                        return;
                    }
                    // Final failure after retries
                    if (isNetworkError) {
                        displaySingleEditNetworkErrorMessage();
                    }
                    if (typeof ajaxOptions.error === 'function') {
                        ajaxOptions.error(jqXHR, textStatus, errorThrown);
                    }
                }
            });
            return request;
        }
        return run();
    }

    function setSingleTransferInProgress(isInProgress) {
        window.WTAISingleTransferInProgress = !!isInProgress;
    }

    function isSingleTransferNetworkError(jqXHR, textStatus) {
        return textStatus === 'error' && jqXHR && jqXHR.status === 0;
    }

    function isSingleTransferUiBusy() {
        return $('.wtai-top-loader-current-status-txt').text().trim() !== '' ||
            $('.wtai-global-loader').hasClass('wtai-is-active-force-transfer') ||
            $('.wtai-single-transfer-btn').hasClass('wtai-processing-disabled-button') ||
            $('.wtai-single-transfer-alt-btn').hasClass('wtai-processing-disabled-button');
    }

    function resetSingleTransferUiState() {
        $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');

        $('#postbox-container-2').find('.wtai-metabox').each(function () {
            $(this).find('.wtai-columns-1').removeClass('wtai-loading-state');

            if ($(this).find('.wtai-columns-3 .wp-editor-wrap').length > 0) {
                $(this).find('.wtai-columns-3 .wp-editor-wrap').removeClass('wtai-loading-state');
            } else {
                $(this).find('.wtai-columns-3 textarea:not(.wtai-generate-feedback-popup-textarea)').prop('disabled', false);
            }

            $(this).removeClass('wtai-disabled-click');
        });

        $('#postbox-container-2 .wtai-alt-writetext-metabox').removeClass('wtai-disabled-click');

        $('.wtai-single-transfer-btn').removeClass('wtai-processing-disabled-button');
        $('.wtai-single-transfer-alt-btn').removeClass('wtai-processing-disabled-button');
        $('.wtai-bulk-button-text').removeClass('wtai-processing-disabled-button');
        $('.wtai-page-generate-all').removeClass('wtai-force-disabled');

        $('.wtai-ai-logo').removeClass('wtai-hide-force-transfer');
        $('.wtai-global-loader').removeClass('wtai-is-active-force-transfer');
        $('.wtai-ai-logo').removeClass('wtai-hide');
        $('.wtai-global-loader').removeClass('wtai-is-active');

        $('.wtai-top-loader-current-status-txt').html('');

        bulk_transfer_button_behavior();
        handle_save_button_state();
        updateToolTipForTransferSingleButton(1);
    }

    function displaySingleTransferNetworkErrorMessage() {
        resetSingleTransferUiState();
        setSingleTransferInProgress(false);

        clearSingleTransferNetworkErrorMessage();

        $('<div id="message" class="wtai-transfer-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.generalNetworkErrorMessage + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
        $('.wtai-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');
    }

    function clearSingleTransferNetworkErrorMessage() {
        $('.wtai-edit-product-line').find('#message.wtai-transfer-error').remove();
        $('.wtai-edit-product-line').find('#message-alt-error').remove();
    }

    function handleSingleTransferAjaxError(jqXHR, textStatus, errorThrown) {
        if (isSingleTransferNetworkError(jqXHR, textStatus)) {
            displaySingleTransferNetworkErrorMessage();
        } else {
            setSingleTransferInProgress(false);
        }

        handleAjaxError(jqXHR, textStatus, errorThrown);
    }

    $(document).on('wtaiSingleTransferConnectionError.wtai', function () {
        if (!isSingleEditOpen() || !window.WTAISingleTransferInProgress || !isSingleTransferUiBusy()) {
            return;
        }

        displaySingleTransferNetworkErrorMessage();
    });

    function displaySingleEditNetworkErrorMessage(){
        $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');

        $('.wtai-loader-generate #wtai-preprocess-image-loader').remove();
        $('#wtai-preprocess-image-loader').hide();

        $('.wtai-single-edit-progress-bar-wrap').hide();
        $('.wtai-single-edit-progress-bar-wrap').attr('do-ko-only-image-analysis', '');

        $('.wtai-keyword-optimization-status-wrap').hide();

        if ($('.wtai-edit-product-line').find('#message').length > 0) {
            $('.wtai-edit-product-line').find('#message').remove();
        }

        //display general error message during generation
        $('<div id="message" class="wtai-generation-error error notice wtai-notice is-dismissible"><p>' + WTAI_OBJ.generalNetworkErrorMessage + ' </p></div>').insertAfter($('.wtai-edit-product-line').find('.wp-header-end'));
        
        $(document).trigger('wtai_keyword_analysis_enable_actions');

        $('.wtai-wp-filter').removeClass('wtai-filter-loading');

        $('.wtai-page-generate-all')
            .removeClass('disabled wtai-generating')
            .attr('data-template-image-check', '')
            .attr('data-template-has-image', '');

        $('.wtai-global-loader').removeClass('wtai-is-active');
        $('.wtai-ai-logo').removeClass('wtai-hide');

        $('.wtai-top-loader-current-status-txt').html( '' );

        var record_id = $('#wtai-edit-post-id').val();

        reset_ko_step_1( record_id );
    }

    function reset_ko_step_1( record_id ){
        $(document).trigger( 'wtai_keyword_analysis_reset_ko_step_1', [ record_id ] );
    }

    function isSingleEditOpen(){
        var isSingleEditOpen = false;
        if( $('#wtai-edit-post-id').length > 0 && $('#wtai-edit-post-id').val() != '' ){
            isSingleEditOpen = true;
        }

        return isSingleEditOpen;
    }
});


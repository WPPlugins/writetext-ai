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
    var lastGenerationTypeSelected = null;
    var queueGenerateTimer = null;
    var representativeProductAJAX = null;
    var productEditFormHtml = '';
    var singleGenerationErrorFields = [];
    var fetchFreshTextFromAPIAJAX = null;
    var singleGenerateAJAX = null;
    var processImageSingleAJAX = null;
    var imageProcessAjaxArray = [];
    var checkSingleKOOnlyStatusAJAX = null;
    var checkSingleGenerateStatusAJAX = null;
    var singleDataLoadedCounter = 0;

    reset_image_alt_local_data();

    function addBodyClass() {
        var screenWidth = $(window).width();
        var userAgent = navigator.userAgent.toLowerCase();
        var bodyClass = '';

        if (userAgent.indexOf('ipad') > -1) {
            bodyClass = 'wtai-iPad';
        } else if (userAgent.indexOf('tablet') > -1) {
            bodyClass = 'wtai-tablet';
        } else if (userAgent.indexOf('mobile') > -1) {
            bodyClass = 'wtai-mobile';
        }

        // Only use screen width if user agent didn't detect device type
        if (bodyClass === '') {
            if (screenWidth >= 768 && screenWidth < 1024) {
                bodyClass = 'wtai-iPad';
            } else if (screenWidth < 768) {
                bodyClass = 'wtai-mobile';
            }
        }

        if( isSafari() ){
            bodyClass += ' wtai-safari ';
        }

        $('body').addClass(bodyClass);
    }

    function isSafari() {
        const ua = navigator.userAgent;
        return (
            ua.includes('Safari') &&
            !ua.includes('Chrome') &&
            !ua.includes('Chromium') &&
            !ua.includes('CriOS') &&
            !ua.includes('FxiOS') &&
            !ua.includes('Edg') &&
            !ua.includes('Edge') &&
            !ua.includes('OPR') &&
            !ua.includes('Opera')
        );
    }

    // Initial call on document ready
    addBodyClass();

    // Update class on window resize
    $(window).resize(function () {
        // Remove existing classes first
        $('body').removeClass('wtai-iPad');
        $('body').removeClass('wtai-tablet');
        $('body').removeClass('wtai-mobile');
        // Call the function to add the appropriate class based on the new width
        addBodyClass();
    });

    //display outdated message
    display_outdated_message();
    display_language_translation_ongoing_message();

    function display_outdated_message(){
        var versionOutdated = WTAI_OBJ.versionOutdated;
        var versionOutdatedMessage = WTAI_OBJ.versionOutdatedMessage;

        if( versionOutdated == '1' ){
            setTimeout(() => {
                if ( $('.wtai-table-list-wrapper' ).find('#outdated-message').length > 0  ){
                    $('.wtai-table-list-wrapper' ).find('#outdated-message').remove();
                }
                $('<div id="outdated-message" class="wtai-update-notice error notice wtai-notice is-dismissible"><p>'+versionOutdatedMessage+' </p></div>').insertAfter( $('.wtai-table-list-wrapper' ).find('.wtai-title-header') );

                $(window).trigger('resize');
            }, 1000);
        }
    }

    function display_language_translation_ongoing_message(){
        if( WTAI_OBJ.translation_ongoing == '1' && WTAI_OBJ.isCurrentLocaleEN != '1' ){        
            setTimeout(() => {
                if ( $('.wtai-table-list-wrapper' ).find('#wtai-language-translation-ongoing-notice').length > 0  ){
                    $('.wtai-table-list-wrapper' ).find('#wtai-language-translation-ongoing-notice').remove();
                }

                $('<div id="wtai-language-translation-ongoing-notice" class="wtai-language-translation-ongoing-notice wtai-notice error notice is-dismissible"><p>'+WTAI_OBJ.translationOngoingMessage+' </p></div>').insertAfter( $('.wtai-table-list-wrapper' ).find('.wtai-title-header') );

                $(window).trigger('resize');
            }, 1000);
        }
    }

    if( $('.wtai-slide-right-text-wrapper').length ){
        productEditFormHtml = '<div class="wtai-slide-right-text-wrapper wtai-main-wrapper">' + $('.wtai-slide-right-text-wrapper').html() + '</div>';
    }

    /* Handling for category table scrollable content */
    if( $('.wtai-table-list-wrapper').length > 0 || $('.wtai-table-list-wrapper').is(':visible')){
        $('body').addClass('wtai-page-list');
    } 

    var winH = $(window).height();
    var winW= $(window).width();
    var targetElement = $('#wtai-start-sticky').position().top + 32;
    if( winW >= 1200){
        var stickyHeight = winH - targetElement;
        if( $('.wtai-footer-wrap').length ){
            var stickyFooterHeight = $('.wtai-footer-wrap').height() + 20;
            
            stickyHeight = winH - targetElement - stickyFooterHeight;
        }

        $('#wtai-start-sticky').css('max-height',stickyHeight + 'px');
    }
    else{
        $('#wtai-start-sticky').css('max-height','100%');
    }
    
    $(window).resize(function() {
        var targetElement = $('#wtai-start-sticky').position().top + 32;
        var winH = $(window).height();
        var winW= $(window).width();
        
        if( winW >= 1200){
            var stickyHeight = winH - targetElement;
            if( $('.wtai-footer-wrap').length ){
                var stickyFooterHeight = $('.wtai-footer-wrap').height() + 20;
                
                stickyHeight = winH - targetElement - stickyFooterHeight;
            }
            
            $('#wtai-start-sticky').css('max-height',stickyHeight + 'px');
        }
        else{
            $('#wtai-start-sticky').css('max-height','100%');
        }
    });

    /*Writetext Status*/
    function getURLParameterValue(parameterName) {
        var urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(parameterName);
    }

    /* WTA Filter */
    $(document).on('click', function(e){
        if( ( $(e.target).closest('#wtai-sel-writetext-status').length <= 0 ) && $(e.target).closest('#wpwrap').length && $('.wtai-status-checkbox-options').hasClass('wtai-open') ) {
            $('#wtai-sel-writetext-status > div.wtai-filter-select').trigger('click');
        }
    });

    $('#wtai-sel-writetext-status > div.wtai-filter-select').on('click',function(){
        $(this).siblings('.wtai-status-checkbox-options').toggleClass('wtai-open');
    });

    var paramValue = getURLParameterValue('wtai_writetext_status');
    var status = $('#wtai-sel-writetext-status input[name="wtai_writetext_status"]').val();
    if (paramValue ) {
        status = paramValue;
    }
    write_filter_status(status);

    load_wtai_max_day_tooltip();

    function load_wtai_max_day_tooltip(){
        $('.wtai-no-activity-days').each(function(){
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

            $(this).hover(function(){
                $(this).attr('tooltip-data', $(this).attr('title'));
                $(this).removeAttr('title');
              }, function(){
                $(this).attr('title', $(this).attr('tooltip-data'));
                $(this).removeAttr('tooltip-data');
            });
        });
    }

    function is_no_supported_seo_source( textSource ){
        return ! textSource || textSource == 'missing' || textSource == 'not-supported';
    }

    function is_category_seo_text_field( type ){
        return [ 'page_title', 'page_description', 'open_graph' ].indexOf( type ) > -1;
    }

    function is_category_text_field_disabled_by_seo_plugin( type, textSource ){
        if( textSource == 'all-in-one-seo-pack' && type != 'category_description' ){
            return true;
        }

        if( is_no_supported_seo_source( textSource ) && is_category_seo_text_field( type ) ){
            return true;
        }

        return false;
    }

    function enforce_disabled_seo_metaboxes(){
        $('#postbox-container-2 .wtai-metabox.wtai-disabled-seo-field').each(function(){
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

    function apply_category_disabled_seo_metaboxes( textSource ){
        $('#postbox-container-2').find('.wtai-metabox').each(function(){
            var metabox = $(this);
            var type = metabox.data('type');

            if( is_category_text_field_disabled_by_seo_plugin( type, textSource ) ){
                metabox.addClass('wtai-disabled-seo-field');
            }
        });

        enforce_disabled_seo_metaboxes();
    }

    function get_selectable_category_metabox_checkboxes(){
        return $('#postbox-container-2 .wtai-metabox')
            .not('.wtai-disabled-seo-field')
            .find('.postbox-header .wtai-checkboxes');
    }

    function update_category_select_all_checkbox_state(){
        var total = get_selectable_category_metabox_checkboxes().length;
        var checkedTotal = get_selectable_category_metabox_checkboxes().filter(':checked').length;

        $('.wtai-edit-product-line .wtai-checkboxes-all').prop('checked', total > 0 && checkedTotal >= total);
    }

    enforce_disabled_seo_metaboxes();

    $('#wtai-sel-writetext-status input[name="wtai_writetext_status"]').on('click',function(){
        var status = $(this).val();
        write_filter_status(status);
    });

    function write_filter_status(status){
        if( status == 'all' || status == 'reviewed' ){
            $('#wtai-sel-writetext-status .wtai-filter-date input.filter-date').attr('disabled','disabled');
        } else {
            $('#wtai-sel-writetext-status .wtai-filter-date input.filter-date').removeAttr('disabled');
        }
    }

    $('.wtai-no-activity-days').on('click', function(){
        if( $(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').is(':checked') == false ){
            $(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').prop('checked', true);
        }

        $('.wtai-custom-status-cb').prop('checked', false);

        setWtaiFilterStates();
    });

    $('.wtai-no-activity-days').on('keyup', function(){
        if( $(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').is(':checked') == false ){
            $(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').prop('checked', true);
        }

        $('.wtai-custom-status-cb').prop('checked', false);

        validate_activity_max_days();
        setWtaiFilterStates();
    });

    $('.wtai-no-activity-days').on('blur change', function(){
        validate_activity_max_days();
        setWtaiFilterStates();
    });

    function validate_activity_max_days(){
        var input = $('.wtai-no-activity-days');

        var current_days = input.val();
        if( isNaN( current_days ) == true || current_days == '' || current_days == 0 ){
            current_days = 1;
            input.val(1);
        }
        else{
            current_days = parseInt( current_days );
        }

        var max_days = parseInt( input.attr('data-maxtext') );

        if( current_days > max_days ){
            input.val(max_days);

            input.tooltipster('show');
        }
    }

    $('.noactivity-btn').on('click', function(){
        if( $(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').is(':checked') == false ){
            $(this).closest('.wtai-activity-wrapper').find('input[type="radio"]').prop('checked', true);
        }

        $('.wtai-custom-status-cb').prop('checked', false);

        setTimeout(() => {
            validate_activity_max_days();
        }, 200);

        setWtaiFilterStates();
    });

    $('.wtai-status-checkbox-options input').on('change', function() {
        setWtaiFilterStates();
    });

    setWtaiFilterStates();

    function setWtaiFilterStates(){
        $('.wtai-templates-filter-option-dropdown').removeClass('wtai-error');
        $('#wtai-sel-writetext-status').removeClass('wtai-error');

        var hasChange = false;

        // Text status.
        if ( $('.wtai-status-checkbox-options').length > 0 ) {
            var numfields = $('.wtai-status-checkbox-options .wtai-col-1 input:checked').length;
            var activeType = $('.wtai-status-checkbox-options .wtai-col-2 input:checked').val();

            if ( numfields == 4 && activeType == 'all' ) {
                // no change.
            } else {
                hasChange = true;
            }
        }

        // Check keyword states.
        if( $('.wtai-keyword-opt-rd').length > 0 ){
            var ko_filter = $('input[name="wtai_writetext_keyword_opt"]:checked').val();

            if( ko_filter == 'show_all' || ko_filter == '' ){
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

        if( hasChange ){
            $('#wtai-sel-writetext-status .wtai-filter-option-label').addClass('wtai-notdefault');
        } else {
            $('#wtai-sel-writetext-status .wtai-filter-option-label').removeClass('wtai-notdefault');
        }

        loadTemplatesFilter();
    }

    $('.wtai-custom-status-cb').on('click', function(){
        var checkedCount = $('.wtai-custom-status-cb:checked').length;
        if( checkedCount <= 0 ){
            $('.wtai-custom-grid-status-wrap .wtai-status-rd').prop('checked', false);
            $('.wtai-all-status-rd').prop('checked', true);
        } else {
            $('.wtai-custom-grid-status-wrap .wtai-status-rd').prop('checked', false);
            $('.wtai-custom-status-rd').prop('checked', true);
        }
        $('.wtai-custom-grid-review-status-wrap').removeClass('show');
        $('.wtai-custom-reviewer-status-cb').prop('checked', false);
    });

    $('.wtai-status-rd').on('click', function(){
        var xval = $(this).val();
        if( xval != 'wtai_custom_status' ){
            $('.wtai-custom-grid-status-wrap .wtai-custom-status-cb').prop('checked', false);
        } else {
            $('.wtai-custom-grid-status-wrap .wtai-custom-status-cb').prop('checked', true);
        }
        if( xval == 'wtai_review_status' ){
            $('.wtai-custom-grid-review-status-wrap').addClass('show');
            $('.wtai-custom-grid-review-status-wrap .wtai-custom-reviewer-status-cb').prop('checked', true);
        } else {
            $('.wtai-custom-grid-review-status-wrap').removeClass('show');
            $('.wtai-custom-grid-review-status-wrap .wtai-custom-reviewer-status-cb').prop('checked', false);
        }
    });

    $('.wtai-custom-reviewer-status-cb').on('click', function(){
        var checkedCount = $('.wtai-custom-reviewer-status-cb:checked').length;
        if( checkedCount <= 0 ){
            $('.wtai-custom-grid-status-wrap .wtai-status-rd').prop('checked', false);
            $('.wtai-all-status-rd').prop('checked', true);
        }
        else{
            $('.wtai-custom-status-rv').prop('checked', true);
            $('.wtai-all-status-rd').prop('checked', false);
        }
    });

    $('input[name="wtai_filter_type').on('change', function () {
        var selected_type = $(this).val();

        $('.wtai-keyword-status-options-wrap').removeClass('wtai-active');
        $('.wtai-text-status-options-wrap').removeClass('wtai-active');
        $('.wtai-templates-options-wrap').removeClass('wtai-active');

        $('.wtai-status-checkbox-options').removeClass('wtai-keyword-status-active');
        $('.wtai-status-checkbox-options').removeClass('wtai-text-status-active');
        $('.wtai-status-checkbox-options').removeClass('wtai-templates-active');

        if( selected_type == 'keyword_status' ){
            $('.wtai-keyword-status-options-wrap').addClass('wtai-active');
            $('.wtai-status-checkbox-options').addClass('wtai-keyword-status-active');
        } 
        
        if( selected_type == 'text_status' ){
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
    $(document).on('click', '.wtai-keyword-opt-rd', function () {
        var selected_ko_status = $(this).val();

        if( selected_ko_status == 'with_keyword_opt' ){
            $('.wtai-keyword-opt-state-rd').prop('checked', true);
        } else {
            $('.wtai-keyword-opt-state-rd').prop('checked', false);
        }

        setWtaiFilterStates();
    });

    $(document).on('click', '.wtai-keyword-opt-state-rd', function () {
        var checkCount = $('.wtai-keyword-opt-state-rd:checked').length;
        if( checkCount <= 0 ){
            $('.wtai-keyword-opt-rd-all').prop('checked', true);
        } else {
            $('.wtai-keyword-opt-rd-with-ko').prop('checked', true);
        }

        setWtaiFilterStates();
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

                //console.log('template_id ', template_id);
                //console.log('templates_filter ', templates_filter);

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

    /*Tooltiptext*/
    $(document).on('click', '.wtai-tooltip', function(){
        if( $(this).hasClass('wtai-column-keyword-name-tooltip') ){
            $('.wtai-keyword-serp-wrap.wtai-tooltiptext .wtai-keyword-serp-content-wrap').animate({ scrollTop: 0 }, '0');
        }

        $('.wtai-tooltip').not(this).removeClass('hover');
        $(this).toggleClass('hover');

        if( $(this).hasClass('wtai-column-keyword-name-tooltip') && $(this).hasClass('hover') ){
            $('.wtai-keyword table.wtai-keyword-table').addClass('force-not-sticky');
        }
        else{
            $('.wtai-keyword table.wtai-keyword-table').removeClass('force-not-sticky');
        }
    });

    var wtaHistoryGlobalScrollTimer = null;
    var wtaDoingHistoryGlobalScroll = false;
    $('.wtai-table-list-wrapper .wtai-history').scroll( function(){     
        wtaDoingHistoryGlobalScroll = true;

        if(wtaHistoryGlobalScrollTimer !== null) {
            clearTimeout(wtaHistoryGlobalScrollTimer);        
        }

        wtaHistoryGlobalScrollTimer = setTimeout(function() {
            wtaDoingHistoryGlobalScroll = false;
        }, 500);
    });

    var wtaHistoryScrollTimer = null;
    var wtaDoingHistoryScroll = false;
    $('.wtai-slide-right-text-wrapper .wtai-history').scroll( function(){     
        wtaDoingHistoryScroll = true;

        if(wtaHistoryScrollTimer !== null) {
            clearTimeout(wtaHistoryScrollTimer);        
        }

        wtaHistoryScrollTimer = setTimeout(function() {
            wtaDoingHistoryScroll = false;
        }, 500);
    });

    $(document).on('mouseup', function(e){     
        var tooltip = $('.wtai-tooltip');
        if ( !tooltip.is(e.target) && tooltip.has(e.target).length === 0 ) {
            $('.wtai-tooltip').removeClass('hover');
        }

        var con_hist = $('.wtai-history'); //popup div
        var con_btn_lp = $('.wtai-link-preview'); //button
        var con_hist_date = $('.ui-datepicker'); //date picker element
        var con_outage_notice = $('.wtai-api-outage-notice'); // floating outage notice
        
        if ( !con_hist_date.is(e.target) && con_hist.has(e.target).length === 0 && $('body').hasClass('wtai-history-open') && 
            !con_btn_lp.is(e.target) && con_btn_lp.has(e.target).length === 0 && $('body').hasClass('wtai-history-open') && 
            !con_hist_date.is(e.target) && con_hist_date.has(e.target).length === 0 &&
            !con_outage_notice.is(e.target) && con_outage_notice.has(e.target).length === 0 &&
            wtaDoingHistoryScroll == false ){
            $('.wtai-slide-right-text-wrapper .wtai-history-single-btn').trigger('click'); // closing popup
        }

        if ( con_hist.has(e.target).length === 0  && $('body').hasClass('wtai-history-global-open') &&
            !con_hist_date.is(e.target) && con_hist_date.has(e.target).length === 0 &&
            !con_outage_notice.is(e.target) && con_outage_notice.has(e.target).length === 0 &&
            wtaDoingHistoryGlobalScroll == false ){
            $('.wtai-table-list-wrapper .wtai-history-global').trigger('click');
        }
    });

    /* Search trigger */
    $('.wtai-frm-search-products #wtai-search-product-submit').on('click', function(){
        trigger_search_filter_submit();
    });

    $('.wtai-frm-search-products #wtai-post-search-input').on('keypress', function (e) {
        if ( e.keyCode === 44 || e.keyCode === 13 ) {
            trigger_search_filter_submit();
        }
    });   

    function trigger_search_filter_submit(){
        var search_text = $('.wtai-frm-search-products #wtai-post-search-input').val();

        $('.wtai-wp-table-list-filter #wtai-filter-search').val( search_text );
        $('.wtai-wp-table-list-filter').submit();
    }

    /* Tooltip for grid */
    var tooltipster_var = {
        content: WTAI_OBJ.loading+'...',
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
            mouseleave: true,
            tap: true,
            touchleave: true,
            scroll: true
        },
        functionAfter: function() {
            $('.tooltipster-base').removeClass('wtai-list-hover');
        },
        functionBefore: function(origin) {
            var wtai_nonce = get_wp_nonce();
            
            var rowevent = origin._$origin.closest('tr');
            var colgrp = origin._$origin.attr('data-colgrp');
            var wtai_value = rowevent.find('.wtai_'+colgrp).attr('data-text');
            var wtai_label = rowevent.find('.wtai_'+colgrp).attr('data-colname');
            var value = rowevent.find('.'+colgrp).attr('data-text');
            var label = rowevent.find('.'+colgrp).attr('data-colname');

            var wtai_partial_text = rowevent.find('.wtai_' + colgrp).text();
            var partial_text = rowevent.find('.' + colgrp).text();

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
                    
            if ( refetch_value ) {
                var row_id = rowevent.data('id');

                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: {
                        action: 'wtai_get_category_tooltip_text',
                        category_id: row_id,
                        colgrp: colgrp,
                        wtai_nonce: wtai_nonce
                    },
                    success: function(data) {
                        var  res_text = '';
                        if (data.text === undefined || data.text === null) {
                            res_text = '';
                        }  else {
                            res_text = data.text;
                        }

                        var res_api_text = '';
                        if (data.api_text === undefined || data.api_text === null) {
                            res_api_text = '';
                        }  else {
                            res_api_text = data.api_text;
                        }

                        rowevent.find('.'+colgrp).attr('data-text', res_text );
                        rowevent.find('.wtai_' + colgrp).attr('data-text', res_api_text );

                        var html = html_tooltip (wtai_label, res_api_text, label, res_text );
                        
                        $('.tooltipster-base').find('.tooltipster-content').html(html);
                    }
                });
            } else {
                var html = html_tooltip (wtai_label, wtai_value, label, value );
                var intevalbase = setInterval( function () {
                    if( $('.tooltipster-base').find('.tooltipster-content').length > 0 ){
                        $('.tooltipster-base').find('.tooltipster-content').html(html);
                        clearInterval(intevalbase);
                    }
                }, 200);
            
                return html;
            }
        }
    };

    $('.tooltip_hover').tooltipster(tooltipster_var);

    function html_tooltip (gen_label, gen_text, trans_label, trans_text) {
        var html = '<div class="wtai-tooltip-transfer-text wtai-tooltiptext"><span class="wtai-label">' + gen_label + '</span><p>' + gen_text + '</p></div><div class="wtai-tooltip-generate-text wtai-tooltiptext"><span class="wtai-label">' + trans_label + '</span><p>' + trans_text + '</p></div>';
        return html;
    }

    function get_wp_nonce(){
        var nonce = $('.wtai-list-table').attr('data-nonce');
        return nonce;
    }

    tooltipster_callback();
    function tooltipster_callback(){
        var tooltipElements = $('.tooltip_hover.tooltipstered');

        if ($('#wtai-comparison-cb').prop('checked')) {
            tooltipElements.each(function() {
                $(this).tooltipster('enable');
            });
        } else {
            tooltipElements.each(function() {
                $(this).tooltipster('disable');
            });
        }
    }

    $(document).on('wtai_do_tooltipster_callback', function(){
        tooltipster_callback();
    });

    function endsWithEllipsis(text) {
        return text.endsWith('...');
    }

    $(document).on('change', '#wtai-comparison-cb', function(){
        //render data
        if(this.checked) {
            var fields = ['page_title', 'page_description', 'category_description', 'open_graph', 'wtai_page_title', 'wtai_page_description', 'wtai_category_description', 'wtai_open_graph'];
            $('.wtai-list-table tbody td').each(function(){
                var data_group = $(this).attr('data-colgrp');
                if (fields.includes(data_group)) {
                    var data_content = $(this).text();
                    var ellipsified = endsWithEllipsis(data_content);

                    if( ellipsified ){
                        if( $(this).hasClass( 'tooltip_hover' ) == false ){
                            $(this).addClass('tooltip_hover');
                            $(this).tooltipster(tooltipster_var);
                        }
                    }
                }
            });
        }

        var tooltipElements = $('.tooltip_hover.tooltipstered');
        if(this.checked) {
            value = 1;
            tooltipElements.each(function() {
                $(this).tooltipster('enable');
            });
        } else {
            value = 0;
            tooltipElements.each(function() {
                $(this).tooltipster('disable');
            });
        }

        var wtai_nonce = get_wp_nonce();
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_comparison_category_user_check',
                value: value,
                wtai_nonce: wtai_nonce,
            },
            success: function() {
            }
        });
    });

    var date_picker_params = {
        onSelect: function(dateText, inst) { 
            var month = parseInt(inst.selectedMonth) + 1;
            if( month < 10 ){
                month = '0' + month;
            }

            var day = parseInt(inst.selectedDay);
            if( day < 10 ){
                day = '0' + day;
            }
            var date = inst.selectedYear+'-'+month+'-'+day;
            $(this).attr('date-format', date);

            var field = $(this).attr('data-field');

            if( field == 'from' ){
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
                var final_date_to_string = wtaiFormatDateToYYYYMMDD( final_date_to );

                $(this).closest('.wtai-history-filter-form').find('.wtai-history-date-input-to').attr('date-format', final_date_to_string);
            }
        },
        onClose: function(selectedDate, inst) {
            var field = $(this).attr('data-field');
            if (selectedDate == '' && field == 'from' ) {
                // Clear the minimum date of the end datepicker if the start datepicker is cleared
                $(this).closest('.wtai-history-filter-form').find('.wtai-history-date-input-to').datepicker('option', 'minDate', null);
            }
        },
        maxDate: new Date() // Today's date
    };

    if ( $('.wtai-filter-date').find('.wtai-calendar-field').find('.filter-date').length > 0 ){
        $('.wtai-filter-date').find('.wtai-calendar-field').find('.filter-date').datepicker(date_picker_params);
    }

    if ( $('.wtai-history').find('.wtai-calendar-field').find('.wtai-history-date-input').length > 0 ){
        $('.wtai-history').find('.wtai-calendar-field').find('.wtai-history-date-input').datepicker(date_picker_params);
    }

    $(document).on('click', function(event) {
        if ( $('#TB_ajaxContent').length ) {
            return;
        }
        var form = $('#wpbody'); 
        var clickedElement = event.target;
        $('.wtai-exit-edit-leave').removeAttr('data-type');
        $('.wtai-exit-edit-leave').removeAttr('data-href');
        
        // Check if the clicked element is not within the form
        if ( !form.is(clickedElement) && !form.has(clickedElement).length ) {
            var number_of_changes_unsave = checkChanges();
            var link = $(clickedElement).closest('li').find('a').attr('href');
            $('.wtai-exit-edit-leave').attr('data-href', link);
            
            if( number_of_changes_unsave > 0 && link != undefined ) {
               // Check if the clicked element is not within .mce-container or .mce-floatpanel
                if (!$(event.target).closest('.mce-container, .mce-floatpanel').length) {
                    $('.wtai-slide-right-text-wrapper').find('.header-slider').find('.wtai-close.dashicons').click();
                }
                return false;
            } 
        } 
    });

    $(document).on('click', '#wtai-product-edit-cancel .wtai-exit-edit-leave', function(e){
        $('#wpbody-content').removeClass('wtai-overlay-div-2');
        $(this).closest('.wtai-loader-generate').removeAttr('style');
        if ( $('.wtai-metabox.wtai-metabox-update').length > 0 ){
            $('.wtai-metabox.wtai-metabox-update').each(function(){
                $(this).removeClass('wtai-metabox-update');
            });
        }
        var href = $(this).attr('data-href');
        var type = $(this).attr('data-type');

        if( href) {
            $(window).off('beforeunload');
        }
        switch( type ){
            case 'close':
                if( !href) {
                    close_category_edit_form();
                } else {
                    window.location.href = href;
                }
                break;
            case 'prev':
            case 'next':
                if( !href) {
                    var button =  $('.wtai-slide-right-text-wrapper').find('wtai-product-pager-wrapper').find('.button-'+type);
                    prev_next_to_button(button);
                } else {
                    window.location.href = href;
                }
                break;
        }

        e.preventDefault();
    });

    $(document).on('click', '#wtai-product-edit-cancel .exit-edit-cancel', function(e){
        $('#wpbody-content').removeClass('wtai-overlay-div-2');
        $(this).closest('.wtai-loader-generate').addClass('command-trigger');
        if ( $(this).closest('.wtai-loader-generate').is(':visible') ) {            
            $(this).closest('.wtai-loader-generate').removeAttr('style');
        }
        setTimeout(() => {
            $(this).closest('.wtai-loader-generate').removeClass('command-trigger');
        }, 300);
        e.preventDefault();
    });

    $(document).on('click', '.wtai-product-generate-cancel', function(e){
        $('#wpbody-content').removeClass('wtai-overlay-div-2');
        $(this).closest('.wtai-loader-generate').addClass('command-trigger');
        $(this).closest('.postbox').removeClass('wtai-proceed');
        $('.wtai-page-generate-all').removeClass('wtai-proceed');

        $('.wtai-page-generate-all').attr('data-rewrite', '0');
        if ( $(this).closest('.wtai-loader-generate').is(':visible') ) {            
            $(this).closest('.wtai-loader-generate').removeAttr('style');
        }

        addHighlightKeywords();

        setTimeout(() => {
            $(this).closest('.wtai-loader-generate').removeClass('command-trigger');
        }, 300);
        e.preventDefault();
    });

    /*Generate/Cancel popup*/
    $(document).on('click', '.wtai-product-generate-proceed', function(e){

        $('#wpbody-content').removeClass('wtai-overlay-div-2');
        $(this).closest('.wtai-loader-generate').removeAttr('style');
     
        var type = $(this).attr('data-type');
        var submittype = $(this).attr('data-submittype');

        switch( submittype ){
            case 'single':
                $('#wtai-product-details-'+type).removeClass('wtai-metabox-update');
                break;
            case 'bulk':
                $('#postbox-container-2').find('.wtai-metabox').each(
                function(){
                        if ( $(this).find('.postbox-header').find('.wtai-checkboxes').is( ':checked' ) && $(this).hasClass('wtai-metabox-update') ) {
                            $(this).removeClass('wtai-metabox-update');
                        }
                    }
                );
                $('.wtai-slide-right-text-wrapper').find('.wtai-page-generate-all').click();
                break;
        }

        e.preventDefault();
    });
 
    $(window).on('beforeunload', function() {
        var number_of_changes_unsave = checkChanges();

        if ( $('#wpwrap').hasClass('wtai-loader') ) {
            //if ( $('.wtai-metabox.wtai-metabox-update').length > 0 ) { 
            if( $('.wtai-global-loader').hasClass('wtai-is-active') || number_of_changes_unsave > 0 ) {    
                var message = WTAI_OBJ.confirm_leave;
                return message;
            }  
        }
    });

    (function() {
        tinymce.create('tinymce.plugins.wtacustomlink', {
            init : function(editor) {
                // Add a button that opens a window
                editor.addButton('wtacustomlink', {
                    title : WTAI_OBJ.tinymcelinktext1,
                    icon : 'link',
                    onclick : function() {
                        // Get selected text and link attributes if any
                        var selectedText = editor.selection.getContent({format: 'text'});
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
                                {type: 'textbox', name: 'linkText', label: WTAI_OBJ.tinymcelinktext4, value: selectedText},
                                {type: 'textbox', name: 'linkUrl', label: WTAI_OBJ.tinymcelinktext5, value: linkUrl},
                                {type: 'checkbox', name: 'openNewWindow', label: WTAI_OBJ.tinymcelinktext6, checked: linkTarget === '_blank'}
                            ],
                            buttons: [
                                {
                                    text: WTAI_OBJ.tinymcelinktext2,
                                    subtype: 'primary',
                                    onclick: function() {
                                        winLink.submit();
                                    }
                                },
                                {
                                    text: WTAI_OBJ.tinymcelinktext3,
                                    onclick: function() {
                                        editor.windowManager.close();
                                    }
                                }
                            ],
                            onsubmit: function(e) {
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
                            oncancel: function() {
                                // Close the window when the user clicks outside of it
                                editor.windowManager.close();
                            }
                        });
                    }
                });
            },
            createControl : function() {
                return null;
            },
            getInfo : function() {
                return {
                    longname : 'WTA Custom Link Plugin',
                    author : '1902',
                    version : '1.0'
                };
            }
        });
        tinymce.PluginManager.add('wtacustomlink', tinymce.plugins.wtacustomlink);
    })();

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
    
    function load_tiny_mce(){
        cleanup_existing_editors();

        // Change the label globally
        if (wp && wp.media && wp.media.view && wp.media.view.l10n) {
            wp.media.view.l10n.insertIntoPost = WTAI_OBJ.insertImageText; // Your custom label
        }

        var readonly_editor = false;
        if( WTAI_OBJ.userIsViewer == '1' ){
            readonly_editor = true;
        }

        $('#wpwrap').find('.wtai-wp-editor-setup').each(function(){
            var id = $(this).attr('id');
            wp.editor.initialize( 
                id,
                {
                    tinymce: {
                        readonly: readonly_editor,
                        wpautop: true,
                        plugins : 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wtacustomlink',
                        toolbar1: 'formatselect bold italic underline strikethrough numlist bullist blockquote alignleft aligncenter alignright alignnone | wtacustomlink unlink',
                        visual : true,
                        selector: 'textarea',
                        content_css: false,
                        // Add style filtering
                        valid_styles: {
                            '*': 'color,background-color,background,font-size,font-weight,font-style,text-decoration,text-align,margin,margin-top,margin-right,margin-bottom,margin-left,padding,padding-top,padding-right,padding-bottom,padding-left,border,border-top,border-right,border-bottom,border-left,border-width,border-style,border-color,width,height,float,clear,position,top,right,bottom,left,z-index,opacity,visibility,overflow,white-space,word-wrap,word-break,line-height,letter-spacing,text-transform,vertical-align'
                        },
                        invalid_styles: 'text-shadow,transform,display,list-style-type',
                        content_style: 'body *{box-sizing: border-box;}.wtai-highlight{background-color: #96C3F3; color: #303030; } .wtai-highlight2{background-color: #E9E2F2;color: #303030;} .wtai-highlight .wtai-highlight2{background-color: transparent} .wtai-highlight3{background-color: #fccccc;color: transparent;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: #303030;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width:5px; height:16px; display:none; }@keyframes changed {from {rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}blockquote{display: block;margin: 1em;}h1,h2,h3,h4,h5,h6{line-height:1.5;color:#1d2327;margin: 0 0 15px; padding:0; font-weight:600;}h1{font-size: 2em;}h2{font-size: 1.5em;}h3{font-size: 1.17em;}h4{font-size: 1em;}h5{font-size: 0.83em;}h6{font-size: 0.67em;}a{color: #2271b1;}b,strong{font-weight:600;}dd, li { margin-bottom: 6px;font-size:13px; line-height: 17px; color: #303030;}ul,ol{padding:0 0 0 30px;margin-block-start: 1em;margin-block-end: 1em;} del { text-decoration: line-through;}img{max-width: 100%;height: auto;} .alignleft {float: left;margin: 0.5em 1em 0.5em 0;} .aligncenter {display: block;margin-left: auto;margin-right: auto;} .alignright {float: right;margin: 0.5em 0 0.5em 1em;} :is(dir, menu, ol, ul) ul {list-style-type: circle;} :is(dir, menu, ol, ul) :is(dir, menu, ol, ul) ul { list-style-type: square; } table{border-collapse: collapse;margin-bottom: 15px;} th,td,tr,table{border: 1px solid #303030;} th,td{ padding: 5px; } .mce-item-table, .mce-item-table td, .mce-item-table th, .mce-item-table caption { border: 1px solid #303030; font-size: 13px; } code{padding: 3px 5px 2px; margin: 0 1px;background: rgba(0, 0, 0, 0.07);font-size: 13px;} pre{overflow: visible;width: max-content;min-width: 100%;white-space: pre;word-wrap: normal;}',
                        entity_encoding: 'raw'
                    },
                    quicktags: true,
                    mediaButtons: true
                }, 
                
            );
        }); 

        $('#wpwrap').find('.wtai-wp-editor-setup-others').each(function(){
            var id = $(this).attr('id');
            wp.editor.initialize( 
                id,
                {
                    tinymce: {
                        readonly: readonly_editor,
                        wpautop: true,
                        plugins : 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern',
                        toolbar1: '',
                        toolbar: false, 
                        menubar: false,
                        visual : false,
                        paste_as_text: true,
                        selector: 'textarea',
                        content_css: false,
                        // Add style filtering
                        valid_styles: {
                            '*': 'color,background-color,background,font-size,font-weight,font-style,text-decoration,text-align,margin,margin-top,margin-right,margin-bottom,margin-left,padding,padding-top,padding-right,padding-bottom,padding-left,border,border-top,border-right,border-bottom,border-left,border-width,border-style,border-color,width,height,float,clear,position,top,right,bottom,left,z-index,opacity,visibility,overflow,white-space,word-wrap,word-break,line-height,letter-spacing,text-transform,vertical-align'
                        },
                        invalid_styles: 'text-shadow,transform,display,list-style-type',
                        content_style: '.wtai-highlight{background-color: #96C3F3; color: #303030;} .wtai-highlight2{background-color: #E9E2F2; color: #303030;} .wtai-highlight .wtai-highlight2{background-color: transparent} .wtai-highlight3{background-color: #fccccc;color: transparent;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: #303030;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width: 5px; height:16px; display:none;}@keyframes changed {from {background-color:rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}blockquote{display: block;margin: 1em;}h1,h2,h3,h4,h5,h6{line-height:1.2;}img{max-width: 100%;height: auto;} .alignleft {float: left;margin: 0.5em 1em 0.5em 0;} .aligncenter {display: block;margin-left: auto;margin-right: auto;} .alignright {float: right;margin: 0.5em 0 0.5em 1em;} table{border-collapse: collapse;margin-bottom: 15px;} th,td,tr,table{border: 1px solid #303030;} th,td{ padding: 5px; } .mce-item-table, .mce-item-table td, .mce-item-table th, .mce-item-table caption { border: 1px solid #303030; font-size: 13px;} code{padding: 3px 5px 2px; margin: 0 1px;background: rgba(0, 0, 0, 0.07);font-size: 13px;} pre{overflow: visible;width: max-content;min-width: 100%;white-space: pre;word-wrap: normal;}',
                        setup: function (editor) {
                            editor.on('keyup', function () {
                                if ( $('.wtai-bulk-process').length == 0 ) {
                                    //added condition for #53
                                    if ( $('.wtai-metabox .postbox-header .wtai-checkboxes:checked').length > 0 ) {
                                        $('.wtai-page-generate-all').removeClass('disabled');
                                        $('.wtai-generate-wrapper .toggle').removeClass('disabled');
                                    }
                                    
                                    $('.wtai-page-generate-all').removeClass('wtai-generating');

                                    $('#publishing-action .wtai-button-interchange').removeClass('disabled');
                                }
                            });
                        },
                        entity_encoding: 'raw'
                    },
                    quicktags: false,
                    mediaButtons: true
                }, 
            );
        });

    }

    // Note: Common function ?
    (function($) {
        $.fn.hasScrollBar = function() {
            return this.get(0).scrollHeight > this.height();
        };
    })(jQuery);

    $( document ).on( 'tinymce-editor-init', function (event, editor) {
		editor.on( 'change keyup', function () {
            var type = '';
            var editor_id = '';
            if ( $('.wtai-bulk-process').length == 0) {
                editor_id = editor.id;
                type = editor_id.replace('wtai-wp-field-input-','');
                if ( $('#wtai-product-details-'+type).length > 0 && 
                    ! $('#wtai-product-details-'+type).hasClass('wtai-metabox-update') )  {
                    $('#wtai-product-details-'+type).addClass('wtai-metabox-update');
                }   
            }

            //var new_content = wp.editor.getContent(editor.id); // Visual tab is active;
            var new_content = tinymce.get(editor.id).getContent( { format: 'raw' } ); // Visual tab is active;
            $('#'+editor.id).closest('.postbox').find('.wtai-data-new-text').remove();
            $('#'+editor.id).closest('.postbox').find('.wtai-hidden-text').append('<div class="wtai-data-new-text" style="display:none">'+new_content+'|</div>');
        
            typeCountMessage( type, editor.getContent({format: 'text'}) );
            
            try{
                getKeywordOverallDensity();

                if( $('.wtai-page-generate-all').hasClass('wtai-generating') == false ){
                    bulk_transfer_button_behavior();
                    rewrite_button_state_behavior();
                }
            }
            catch( exc ){
            }

            scheduleHighlightOverlayUpdate(editor.id);
		});

        editor.on('change keyup', function(){
            handle_save_button_state();
            handle_single_transfer_button_state();
            bulk_transfer_button_behavior();
        });

        editor.on('keydown', function(e){
            // Check if Ctrl+Z (Undo) is pressed
            if (e.keyCode === 90 && e.ctrlKey) {
                var undoManager = editor.undoManager;
                var historyData = undoManager.data;
                
                // Get the index of the current undo step
                var currentIndex = undoManager.index;
                // Check if the current content is equivalent to data[1]
              //  if ( currentIndex === undefined || typeof historyData[1] === 'undefined') {
                if ( currentIndex === undefined || typeof historyData[1] === 'undefined' || currentIndex >= 1 && editor.getContent() === historyData[1].content) {
                    e.preventDefault(); // Prevent the default undo behavior
                // Add custom logic for handling the scenario when current content matches data[1]
                }
            }
        });

        $(editor.getWin()).bind('scroll', function(){
            syncHighlightOverlayScroll(editor.id);
        });

        editor.on('click', function() {
            scheduleHighlightOverlayUpdate(editor.id);
        });

        // Attach a "blur" event listener to the editor
        editor.on('blur', function() {
            scheduleHighlightOverlayUpdate(editor.id);
        });

        editor.on('SetContent ExecCommand NodeChange Undo Redo Paste Input Change', function() {
            scheduleHighlightOverlayUpdate(editor.id);
        });
    });

    $(window).on('resize', function(){
        addHighlightKeywords();
    });

    $(document).on('click', '.wp-switch-editor', function(){
        setTimeout( addHighlightKeywords, 500 );
    });

    $(document).on('click', '.wtai-cwe-action-title', function(e){
        e.preventDefault();
    
        if( $(this).hasClass('disabled_on_edit_button') ){
            return;
        }
    
        $(this).parent().find('.wtai-cwe-action-button.wtai-cwe-action-button-edit').trigger('click');
    });

    $(document).on('click', '.wtai-cwe-action-button', function(e){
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

        switch(  action ){
            case 'edit':
                $('html, body').scrollTop(0);

                topheader_post(); // maybe reposition the header on mobile when single edit product is clicked.

                $('#wpwrap').addClass('wtai-overlay');

                show_hide_global_loader('show');

                // Hide or show step options
                $('.wtai-hide-step-cb-wrap').show();
                $('.wtai-hide-step-separator').show();

                // Show restore global settings button
                $('.wtai-restore-global-settings-wrap').show();
                $('.wtai-restore-global-settings-separator').show();

                $('.wtai-post-data-json').each(function(){
                    var postfield = $(this).data('postfield');

                    var elementobject = $(this);
                    switch( postfield ){
                        case 'post_title':
                            elementobject.html( event_tr.find('.wtai_title').find('a').attr('data-category-name') );
                            break;
                        case 'post_permalink':
                            elementobject.attr( 'href', event_tr.find('.wtai_title').find('a').attr('href') );
                            elementobject.html( event_tr.find('.wtai_title').find('a').attr('href') );
                            break;
                        case 'post_id':
                            elementobject.attr( 'value', post_id );
                            break;
                        default:
                            break;
                    }
                });

                $('body').addClass('wtai-open-single-slider');

                $('#wpwrap').addClass('wtai-loader'); 
                $('.wtai-slide-right-text-wrapper').addClass('wtai-disabled-click');

                singleDataLoadedCounter = 0;

                $('.wtai-global-loader').addClass('wtai-is-active');
                $('.wtai-ai-logo').addClass('wtai-hide');

                // Load category edit content;
                get_category_edit_data( post_id, 1, 1 );

                // Load keywords data
                $('body').addClass('wtai-open-single-slider');
            
                $('#wpwrap').addClass('wtai-loader'); 
                $('.wtai-slide-right-text-wrapper').addClass('wtai-disabled-click');
                
                get_category_keyword_edit_data_ajax( post_id );
            break;
        }

        e.preventDefault();
    });

    function get_category_keyword_edit_data_ajax( post_id ){
        handleKeywordOptimizationActions( false );
        
        var wtai_nonce = get_wp_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_category_data',
                category_id: post_id,
                wtai_nonce : wtai_nonce,
                _timestamp: Date.now() // Cache buster
            },
            cache: false, // Disable jQuery caching
            success: function(res){
                singleDataLoadedCounter++;

                if ( res.message != '1' && res.message ){
                    if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                        $('.wtai-edit-product-line' ).find('#message').remove();
                    }

                    //display general error message during generation
                    $('<div id="message" class="wtai-nonce-error error notice wtai-notice is-dismissible"><p>'+res.message+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                }
                else{
                    $('.wtai-data-semantic-keywords-wrapper-list-wrapper').html('');

                    $('.wtai-post-data-json').each(function(){
                        var postfield = $(this).data('postfield');
    
                        var elementobject = $(this);
                        switch( postfield ){
                            case 'post_title':
                                elementobject.html( res.result.post_title );
                                break;
                            case 'post_permalink':
                                elementobject.attr( 'href', res.result.post_permalink );
                                elementobject.html( res.result.post_permalink );
                                break;
                            default:
                                break;
                        }
                    });

                    get_category_keyword_edit_data ( res );

                    $('.wtai-slide-right-text-wrapper').removeClass('wtai-disabled-click');

                    getKeywordOverallDensity();

                    //handle keyword density state
                    handle_density_premium_state( res.result['is_premium'] );
                }
            }
        });
    }

    /*Topheadeer reposition in 600px below*/
    var topheader = $('.wtai-top-header');
    var topheader_top = 0;

    topheader_post();
    $(window).scroll(function() {
        topheader_post();    
    });

    $(window).resize(function() {
        topheader_post();    
    });

    function topheader_post(){
        topheader_top = topheader.offset().top;
        var scroll_top = $(window).scrollTop();

        if ( $(window).width() < 601 ) {
            
            if (topheader_top >= scroll_top && topheader_top > 46) {
                topheader.css({ top: 0 });
            } else {
                topheader.css({top: '46px' });
            }
        } 
    }

    function show_hide_global_loader( state = 'show' ){
        if( state == 'show' ){
            $('.wtai-global-loader').addClass('wtai-is-active');
            $('.wtai-ai-logo').addClass('wtai-hide');
        }
        else{
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');
        }
    } 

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
        const imgAltTexts = res.result.api_alt_results;

        try{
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

    // getDataPerProductBlockInit();
    function get_category_edit_data( post_id, refresh_credits = 1, reset_voice_style = 1 ){
        removeHighlightkeywords();

        initializeToolTipForGenerateFilter();
        initializeToolTipForSingleTransferButtons();

        //step guide hide state
        if( $('.wtai-hide-step-cb-wrap #wtai-hide-step-cb').is(':checked') ){
            $('.wtai-step-guideline').addClass('wtai-hide');
        }
        else{
            $('.wtai-step-guideline').removeClass('wtai-hide');
        }

        if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
            $('.wtai-edit-product-line' ).find('#message').remove();
        }  

        $('#wtai-edit-post-id').val(post_id);

        $('.insert-media.add_media').prop('disabled', true);

        $('.wtai-generate-textarea-wrap').removeClass('wtai-disable-scroll');

        $('#wtai-single-generate-request-id').val('');

        $('.wtai-wp-filter').addClass('wtai-filter-loading');

        $('.wtai-top-loader-current-status-txt').html('');

        // AJAX
        var wtai_nonce = get_wp_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_single_category_data_text',
                category_id: post_id,
                refresh_credits : refresh_credits,
                wtai_nonce : wtai_nonce,
                _timestamp: Date.now() // Cache buster
            },
            cache: false, // Disable jQuery caching
            success: function(res){
                singleDataLoadedCounter++;

                // Display popup banner on open of edit page.
                $(document).trigger('wtai_display_v2_tier_banner', { banner_html: res.result.v2_popup_banner_html } );

                if ( res.success != '1' && res.message ){
                    if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                        $('.wtai-edit-product-line' ).find('#message').remove();
                    }

                    //display general error message during generation
                    $('<div id="message" class="wtai-nonce-error error notice wtai-notice is-dismissible"><p>'+res.message+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                }
                else{
                    // Update product desc length
                    if( res.result.category_description_global_length ){
                        $('.wtai-slide-right-text-wrapper #category_description_length_min').val(res.result.category_description_global_length.min);
                        $('.wtai-slide-right-text-wrapper #category_description_length_max').val(res.result.category_description_global_length.max);
                    }

                    // Display ad banner.
                    if (res.result['ad_banner_html'] != '') {
                        $('.wtai-ads-placeholder-wrap').html( res.result['ad_banner_html'] );
                    }

                    applyFeedbackValues(post_id, 'category', res);

                    var is_premium = res.result.is_premium;
                    var text_source = res.result.text_source;

                    //step guide hide state
                    if( res.result['hide_step_guide'] == '1' ){
                        $('.wtai-step-guideline').addClass('wtai-hide');
                    }
                    else{
                        $('.wtai-step-guideline').removeClass('wtai-hide');
                    }

                    if( res.result['available_credit_label'] != '' ){
                        $('.wtai-credit-available-wrap .wtai-credit-available').html( res.result['available_credit_label'] );
                    }

                    var wtai_preselected_types = res.result.wtai_preselected_types;

                    //compute credits needed 
                    $('#postbox-container-2 .postbox-header .wtai-checkboxes').each(function(){
                        var cb_data_type = $(this).attr('data-type');
                        if( wtai_preselected_types.length > 0 && wtai_preselected_types.indexOf(cb_data_type) > -1 ){
                            $(this).prop('checked', true);                        
                        }
                        else{
                            $(this).prop('checked', false);
                        }
                    });

                    //set user preference tones
                    var preference_tones = res.result.preference_tones;
                    if( preference_tones.length > 0 ){
                        $('.postbox-container .wtai-product-tones-cb').prop('checked', false);

                        $('.postbox-container .wtai-custom-tone-cb').prop('checked', false);
                        $('.postbox-container .wtai-custom-tone-text').val('');
                    
                        $.each(preference_tones, function( index, tone_selection ){
                            if (tone_selection.includes('wtaCustom::')){
                                var tone_selection_arr = tone_selection.split('::');
                                $('.postbox-container .wtai-custom-tone-cb').prop('checked', true);
                                $('.postbox-container .wtai-custom-tone-text').val(tone_selection_arr[1]);

                                var custom_tone_char_length = tone_selection_arr[1].length;
                                $('.postbox-container .wtai-custom-tone-cb').closest('.wtai-char-count-parent-wrap').find('.wtai-char-count-wrap .wtai-char-count').html(custom_tone_char_length);
                            }
                            else{
                                $('.postbox-container .wtai-product-tones-cb').each(function(){
                                    if( $(this).val() == tone_selection ){
                                        $(this).prop('checked', true);
                                    }
                                });
                            }
                        });
                    }

                    var setToneCount = 0;
                    if( $('.postbox-container .wtai-product-tones-cb:checked').length ){
                        setToneCount = $('.postbox-container .wtai-product-tones-cb:checked').length;
                    }
                    else{
                        if( $('.postbox-container .wtai-custom-tone-text').val() != '' ){
                            setToneCount = 1;
                        }
                    }

                    var preference_styles = res.result.preference_styles;
                    var setStyleCount = 0;
                    if( preference_styles != '' ){
                        $('.postbox-container .wtai-product-styles-cb').prop('checked', false);

                        $('.postbox-container .wtai-custom-style-cb').prop('checked', false);
                        $('.postbox-container .wtai-custom-style-text').val('');

                        if (preference_styles.includes('wtaCustom::')){
                            var preference_styles_arr = preference_styles.split('::');
                            $('.postbox-container .wtai-custom-style-cb').prop('checked', true);
                            $('.postbox-container .wtai-custom-style-text').val(preference_styles_arr[1]);

                            var custom_style_char_length = preference_styles_arr[1].length;
                            $('.postbox-container .wtai-custom-style-cb').closest('.wtai-char-count-parent-wrap').find('.wtai-char-count-wrap .wtai-char-count').html(custom_style_char_length);

                            setStyleCount = 1;
                        }
                        else{
                            $('.postbox-container .wtai-product-styles-cb').each(function(){
                                if( $(this).val() == preference_styles ){
                                    $(this).prop('checked', true);

                                    setStyleCount = 1;
                                }
                            });
                        }
                    }
                    
                    var setToneStyleCount = setToneCount + setStyleCount;

                    if( setToneStyleCount ){
                        $('.wtai-tone-and-style-form-wrapper .wtai-tone-and-styles-select').find('.wtai-button-label').find('.wtai-button-num').text(setToneStyleCount);
                    }

                    var preference_audiences = res.result.preference_audiences;
                    var setPreferenceCount = 0;
                    if( preference_audiences.length > 0 ){
                        $('.postbox-container .wtai-product-audiences-cb').prop('checked', false);
                        
                        $.each(preference_audiences, function( index, audience_selection ){
                            $('.postbox-container .wtai-product-audiences-cb').each(function(){
                                if( $(this).val() == audience_selection ){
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
                    if( res.result.has_platform_text == '0' ){
                        $('.wtai-generate-wrapper .button-primary.toggle').addClass('disabled');
                    }                

                    $('.wtai-review-check').attr('has-generated-text', 'no');
                    $('.wtai-review-check').prop('disabled', false);
                    $('.wtai-review-check').prop('checked', false);
                    if( res.result.has_generated_text == '1' ){
                        $('.wtai-review-check').attr('has-generated-text', 'yes');
                        $('.wtai-review-check').prop('disabled', false);

                        // && res.result.has_transferred_text != '1' && res.result.has_generated_not_reviewed_text != '1'
                        if( res.result.has_reviewed_text == '1' && ( res.result.is_all_reviewed == '1' || res.result.is_all_generated_reviewed == '1' ) ){
                            $('.wtai-review-check').prop('checked', true);
                        }
                    }     

                    if( res.result.is_all_transferred == '1' ){
                        $('.wtai-review-check').prop('disabled', true);
                        $('.wtai-review-check').prop('checked', true);
                    }

                    $('.wtai-review-check').closest('.wtai-review-wrapper').removeClass('wtai-review-wrapper-disabled');
                    if( $('.wtai-review-check').is(':disabled') ){
                        $('.wtai-review-check').closest('.wtai-review-wrapper').addClass('wtai-review-wrapper-disabled');
                    }

                    //render SKU
                    $('.wtai-header-title .wtai-product-short-title.wtai-post-data-json').val(res.result.product_short_title);

                    var hasFormalSelected = false;
                    if( preference_tones.length > 0 ){
                        $.each(preference_tones, function(pt_index, pt_value) {
                            if( pt_value.toLowerCase() == 'formal' ){
                                hasFormalSelected = true;
                            }
                        });
                    }

                    // Keyword featured image url.
                    $('.wtai-keyword-optimization-image img').attr('src', res.result['featured_image_url']);
                    $('.wtai-keyword-optimization-image img').attr('data-id', res.result['featured_image_id']);

                    //check highlight pronouns
                    if( hasFormalSelected ){
                        if( $('.wtai-highlight-incorrect-pronouns-cb').length ){
                            $('.wtai-highlight-incorrect-pronouns-label').removeClass('disabled');
                            $('.wtai-highlight-incorrect-pronouns-cb').prop('disabled', false);

                            if( res.result.wtai_highlight_pronouns == '1' ){
                                $('.wtai-highlight-incorrect-pronouns-cb').prop('checked', true);
                            }
                            else{
                                $('.wtai-highlight-incorrect-pronouns-cb').prop('checked', false);
                            }

                            setTimeout( function(){
                                try{
                                    $('.wtai-highlight-incorrect-pronouns-label').tooltipster('disable');
                                }
                                catch(err) {
                                }
                            }, 300 );
                        }
                    } else {
                        if( $('.wtai-highlight-incorrect-pronouns-cb').length ){
                            $('.wtai-highlight-incorrect-pronouns-label').addClass('disabled');
                            $('.wtai-highlight-incorrect-pronouns-cb').prop('disabled', true);
                            $('.wtai-highlight-incorrect-pronouns-cb').prop('checked', false);

                            setTimeout( function(){
                                try{
                                    $('.wtai-highlight-incorrect-pronouns-label').tooltipster('enable');
                                }
                                catch(err) {
                                }
                            }, 300 );
                        }
                    }
                    
                    //load early data
                    if( $('.wp-list-table').attr('data-doing-prev-next') == '1' ){
                        $('.wp-heading-inline.wtai-post-title.wtai-post-data-json').html(res.result['wp_product_title']);

                        $('.wtai-header-title .wtai-post-title').css('visibility','visible');
                        $('.wp-list-table').attr('data-doing-prev-next', '');
                    }

                    $('.wtai-post-data').each(function(){
                        var postfield = $(this).data('postfield');
                        var elementobject = $(this);
                        
                        if( postfield == 'post_permalink' ){
                            elementobject.attr( 'href', res.result[postfield] );
                            elementobject.html( res.result[postfield] );
                        }
                    });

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

                    var do_not_show_image_invalid_popup = res.result.do_not_show_image_invalid_popup;
                    if( do_not_show_image_invalid_popup == '1' ){
                        $('.wtai-page-generate-all').addClass('wtai-do-not-show-image-invalid-popup');
                    } else {
                        $('.wtai-page-generate-all').removeClass('wtai-do-not-show-image-invalid-popup');
                    }

                    $('.wtai-loading-metabox').find('.wtai-generate-text').each(function(){
                        var data_object = $(this).closest('.wtai-loading-metabox');
                        var type = $(this).data('type');

                        if ( data_object.find('.wtai-api-data-'+type).find('.wtai-text-count-details').length > 0 ){
                            data_object.find('.wtai-api-data-'+type).find('.wtai-text-count-details').remove();
                        }

                        if ( data_object.find('.wtai-api-data-'+type+'_value').parent().find('.wtai-text-count-details').length > 0 ){
                            data_object.find('.wtai-api-data-'+type+'_value').parent().find('.wtai-text-count-details').remove();
                        }

                        var texthtml = '';
                        var overlimithtml = '';
                        var textvaluehtml = '';
                        var overlimitvaluehtml = '';
                        var generatedText = '';
                        var wpGeneratedText = '';
                        var id = '';
                        var editorTinyMCEGeneratedText = '';

                        switch( type ){
                            case 'category_description':
                                id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                if( tinymce.get(id) ) {
                                    let editorHtml = res.result[type];
                                    editorHtml = wtaiNormalizeLiteralCodeSingleLine(editorHtml);
                                    tinymce.get(id).setContent(editorHtml);

                                    editorTinyMCEGeneratedText = tinymce.get(id).getContent({format: 'text'});
                                }

                                generatedText = res.result[type];
                                wpGeneratedText = res.result[type+'_value'];

                                updateHiddentext(id);
                                break;
                            default:
                                id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                if( tinymce.get(id) ) {
                                    tinymce.get(id).setContent( res.result[type] );

                                    editorTinyMCEGeneratedText = tinymce.get(id).getContent({format: 'text'});
                                }
                                
                                generatedText = res.result[type];                               
                                generatedText = wtaiRemoveLastBr( generatedText );

                                //wpGeneratedText = res.result[type+'_value'].replace(/\n/g, '<br>');
                                wpGeneratedText = res.result[type+'_value'];
                                wpGeneratedText = wtaiRemoveLastBr( wpGeneratedText );

                                updateHiddentext(id);

                                data_object.find('.wtai-api-data-'+type).prop('disabled', false );
                                var count = res.result[type+'_string_count']+'/'+WTAI_OBJ.text_limit[type];
                                count = '<span class="wtai-char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
                                texthtml = texthtml+count+' | ';
                                if ( parseInt(res.result[type+'_string_count']) > parseInt(WTAI_OBJ.text_limit[type]) ){
                                    overlimithtml = 'over_limit';
                                }
                                var count = res.result[type+'_value_string_count']+'/'+WTAI_OBJ.text_limit[type];
                                count = '<span class="wtai-char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
                                textvaluehtml = textvaluehtml+count+' | ';
                                if ( parseInt(res.result[type+'_value_string_count']) > parseInt(WTAI_OBJ.text_limit[type]) ){
                                    overlimitvaluehtml = 'over_limit';
                                }
                                break;
                        }

                        var words = res.result[type+'_words_count'];
                        words = '<span class="word-count">'+WTAI_OBJ.words.replace('%words%', words)+'</span>';
                        texthtml = texthtml+words;
                        
                        if( data_object.find('.wtai-text-count-details').length <= 0 ) {
                            data_object.find('.wtai-api-data-'+type).after('<span class="wtai-text-count-details '+overlimithtml+'"><span class="wtai-char-counting">'+texthtml+'</span></span>');
                        
                        } else {
                            data_object.find('.wtai-api-data-'+type).parent().find('.wtai-text-count-detailsg').addClass(overlimithtml);
                            data_object.find('.wtai-api-data-'+type).parent().find('.wtai-char-counting').html(texthtml);
                        }

                        typeCountMessage( type, editorTinyMCEGeneratedText );

                        var words = res.result[type+'_value_words_count'];
                        words = '<span class="word-count">'+WTAI_OBJ.words.replace('%words%', words)+'</span>';
                        textvaluehtml = textvaluehtml+words;
                    
                        if( !data_object.find('.wtai-api-data-'+type+'_value').parent().find('.wtai-text-count-details') ) {
                            data_object.find('.wtai-api-data-'+type+'_value').parent().append('<span class="wtai-text-count-details '+overlimitvaluehtml+'"><span class="wtai-char-counting">'+textvaluehtml+'</span></span>');
                        }

                        wpGeneratedText = wtaiCleanUpHtmlString( wpGeneratedText );

                        var generated_words_array = wtaiGetWordsArray(wpGeneratedText);
                        var generatedTextLength = 0;
                        if (generated_words_array.length > 0) {
                            generatedTextLength = generated_words_array.length;
                        }
                        
                        data_object.find('.wtai-api-data-'+type+'_id').val(res.result[type+'_id']);
                        data_object.find('.wtai-api-data-'+type+'_value').html(wpGeneratedText);

                        var platform_string_length = data_object.find('.wtai-current-value .wtai-text-message').text().trim().length;

                        //field product status
                        data_object.find('.wtai-field-product-status').html(res.result['field_product_status']);

                        //display character and word count                   
                        data_object.find('.wtai-static-count-display .wtai-char-count').html(platform_string_length);
                        data_object.find('.wtai-static-count-display .wtai-char-count').attr('wtai-char-count-credit', res.result[type+'_platform_string_count_for_credit']);
                        //data_object.find('.wtai-static-count-display .word-count').html(res.result[type+'_platform_words_count']);
                        data_object.find('.wtai-static-count-display .word-count').html(generatedTextLength);
                        
                        data_object.removeClass('wtai-disabled-click');
                        data_object.removeClass('wtai-loading-metabox');
                        data_object.removeClass('wtai-bulk-process');
                        data_object.removeClass('wtai-bulk-complete');

                        data_object.find('.wtai-checkboxes').removeClass('disabled');
                        data_object.find('.wtai-checkboxes').prop('disabled', false);

                        if( generatedText.trim() != '' ){
                            data_object.find('.wtai-generated-status-label').text(WTAI_OBJ.generatedStatusText);
                        }
                        else{
                            data_object.find('.wtai-generated-status-label').text(WTAI_OBJ.notGeneratedStatusText);
                        }

                        //disable field if no api id yet
                        if( '' == res.result[type+'_id']){
                            data_object.find('.wtai-generate-disable-overlay-wrap').addClass('wtai-shown');
                        }
                        else{
                            data_object.find('.wtai-generate-disable-overlay-wrap').removeClass('wtai-shown');
                        }                    

                        var last_activity = res.result[type+'_last_activity'];
                        data_object.find('.wtai-transferred-status-label').hide();
                        data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                        data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-has-data-to-transfer');
                        
                        if( generatedText.trim() != '' ){
                            if( last_activity != 'transfer' ){
                                if( last_activity != '' ){
                                    data_object.find('.wtai-transferred-status-label').show();
                                    data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                    data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');
                                }
                                else{
                                    if( wpGeneratedText.trim() !== generatedText.trim() ){
                                        data_object.find('.wtai-transferred-status-label').show();
                                        data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                        data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');
                                    }
                                }
                            }
                            else{
                                if( wpGeneratedText.trim() == '' ){
                                    data_object.find('.wtai-transferred-status-label').show();
                                    data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                    data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');
                                }
                            }
                        }

                        var templates_option_list = res.result.template_option_list;
                        var default_template_ids = has_async_response_value( res.result.default_template_ids ) ? res.result.default_template_ids : {};

                        // Set template id.
                        var template_id = res.result[type + '_template_id'];
                        var template_type_id = type;
                        if( template_type_id === 'page_title' ){
                            template_type_id = 'category_page_title';
                        }

                        // Refresh template options.
                        var template_options = templates_option_list[ template_type_id ];
                        if( $('.wtai-field-template-selection-' + template_type_id ).length > 0 ){
                            $('.wtai-field-template-selection-' + template_type_id ).html( template_options );
                        }

                        // Set template id.
                        if( $('.wtai-field-template-selection-' + template_type_id ).length > 0 ){
                            var field_has_generated_text = res.result[type + '_has_generated_text'] == '1';
                            var default_template_id = default_template_ids[ template_type_id ] || '';
                            var preferred_template_ids = [ template_id, default_template_id ];

                            if ( field_has_generated_text && window.wtaiIsNoTemplateId( template_id ) ) {
                                preferred_template_ids = [ '0' ];
                            }

                            window.wtaiApplyTemplateSelectionValue(
                                $('.wtai-field-template-selection-' + template_type_id ),
                                preferred_template_ids
                            );
                        }

                        if( id ){
                            addHighlightKeywordsbyFieldOnKeyup(id);  
                        }
                    });

                    // Category images display html
                    var category_image_html = res.result['category_image_html'];
                    $('.wtai-category-image-wrap').html( category_image_html );

                    // Template image ids.
                    var template_image_ids = res.result['template_image_urls'];

                    if( template_image_ids !== undefined && template_image_ids != '' ){
                        $('.wtai-record-featured-image-id').val( template_image_ids.featured_image );
                        $('.wtai-record-gallery-image-ids').val( template_image_ids.gallery_images.join(',') );
                    } else {
                        $('.wtai-record-featured-image-id').val('');
                        $('.wtai-record-gallery-image-ids').val('');
                    }

                    // Product research
                    var product_research_enabled = res.result['product_research_enabled'];
                    if( product_research_enabled == 'yes' ){
                        $('.wtai-product-research-enabled-single').prop('checked', true);
                    } else {
                        $('.wtai-product-research-enabled-single').prop('checked', false);
                    }

                    // Reference product dropdown list
                    var reference_dropdown_html = res.result['reference_dropdown_html'];
                    $('.wtai-representative-product-input-items-wrap').html( reference_dropdown_html );

                    if( $('.wtai-representative-product-input-items-wrap .wtai-cat-product-item').length <= 0 ){
                        $('.wtai-rep-dp-no-products-found').show();
                    } else {
                        $('.wtai-rep-dp-no-products-found').hide();
                    }
                    
                    trigger_reference_scroll_event();

                    var representative_products_html = res.result['representative_products_html'];
                    $('.wtai-representative-product-items-list').html( representative_products_html );

                    if( $('.wtai-representative-product-items-list .wtai-representative-product-item').length <= 0 ){
                        $('.wtai-representative-product-empty').show();
                        $('.wtai-representative-product-counter-wrap').hide();
                    } else {
                        $('.wtai-representative-product-empty').hide();
                        $('.wtai-representative-product-counter-wrap').show();
                    }

                    maybe_disable_representative_product_input();
                    set_representative_product_count();

                    // other details
                    var other_details = res.result['other_details'];
                    if( other_details['enabled'] == '1' ){
                        $('#wtai-other-product-details').prop('checked', true);
                    }
                    else{
                        $('#wtai-other-product-details').prop('checked', false);
                    }

                    if( other_details['value'] != '' ){
                        $('#wtai-wp-field-input-otherproductdetails').val( other_details['value'] );

                        var otherProductDetailsCharLength = other_details['length'];
                        $('#wtai-wp-field-input-otherproductdetails').closest('.wtai-char-count-parent-wrap').find('.wtai-char-count-wrap .wtai-char-count').html(otherProductDetailsCharLength);
                    } else {
                        $('#wtai-wp-field-input-otherproductdetails').val( '' );
                    }

                    $('#wtai-wp-field-input-otherproductdetails').prop('disabled', false);
                    $('#wtai-additional-prompt-field').prop('disabled', false);

                    rewrite_button_state_behavior(); //set rewrite button state

                    handle_single_transfer_button_state();
                    bulk_transfer_button_behavior(); //state for transfer bulk button single

                    initializeToolTipForSingleTransferButtons();
                    updateToolTipForTransferSingleButton( 1 ); //update tooltip for single product button

                    if ( $('.wtai-loading-metabox').length > 0 ){
                    } else {
                        $('.wtai-slide-right-text-wrapper').find('.wtai-close').removeClass('wtai-pending');
                        $('.wtai-slide-right-text-wrapper').find('.wtai-history').removeClass('wtai-pending');
                        $('.wtai-slide-right-text-wrapper').find('.wtai-init-fields').each(function(){
                            $(this).removeClass('disabled');
                            $(this).prop('disabled', false );
                        });

                        apply_category_disabled_seo_metaboxes( text_source );

                        var prod_ids  = $('.wp-list-table').attr('data-ids');

                        if ( prod_ids ){
                            if( wtaiIsNumeric( prod_ids ) ){
                                var reindex_prod = [];
                                reindex_prod.push(prod_ids);
                                prod_ids = reindex_prod;
                            } else {
                                var prod_ids = prod_ids.split(',');   
                            }
                            
                            if (  prod_ids.length > 1 ){
                                var index = 0;
                                $.each(prod_ids, function( prod_index, prod_value ){
                                    if ( parseInt(post_id) == parseInt(prod_value) ){
                                        index = prod_index;
                                        return false;
                                    }
                                });

                                if ( index > 0 ){
                                    $('.wtai-product-pager-wrapper .wtai-button-prev').removeClass('disabled');
                                } 
                                else{
                                    if( $('.prev-page.button').length > 0 ){
                                        fetchPrevPageIds();
                                    }
                                }
                                
                                if ( parseInt(parseInt(prod_ids.length) - 1) >  index ) {
                                    $('.wtai-product-pager-wrapper .wtai-button-next').removeClass('disabled');
                                    $('.wtai-product-pager-wrapper .button').parent().removeClass('wtai-page-processing');
                                } 
                                else{
                                    //load next items
                                    if( $('.next-page.button').length > 0 ){
                                        fetchNextPageIds();
                                    }
                                }
                            }
                            
                            $('.wtai-product-pager-wrapper .button').parent().removeClass('wtai-page-processing');
                            $('.wtai-keywords-highlight').removeClass('disabled');
                        }
                    }      

                    // Additional prompt.
                    $('#wtai-additional-prompt-field').val(res.result['additional_prompt']).trigger('change');
                    
                    maybeDisableBulkButtons();

                    initializeDisabledGenerateFieldTooltip();

                    handle_generate_and_select_all_state( is_premium );
                    handle_generate_button_state();

                    handle_single_product_edit_state( is_premium );

                    // Viewer role disable select box if it is active.
                    if( $('.wtai-filter-main-wrap-role-viewer .wtai-single-voice-style-wrap.wtai-single-voice-style-active-wrap select').length > 0 ){
                        $('.wtai-filter-main-wrap-role-viewer .wtai-single-voice-style-wrap.wtai-single-voice-style-active-wrap select').prop('disabled', true);
                    } else {
                        $('.wtai-filter-main-wrap-role-viewer .wtai-single-voice-style-wrap.wtai-single-voice-style-active-wrap select').prop('disabled', false);
                    }

                    // Check if we should display the free premium popup
                    if( res.result.free_premium_popup_html != '' ){
                        if( $('.wtai-freemium-popup-wrap').length ){
                            $('.wtai-freemium-popup-wrap').remove();
                        }
                        
                        $('body').append( res.result.free_premium_popup_html );
                        $('.wtai-freemium-popup-wrap').fadeIn();
                    }

                    getKeywordOverallDensity();

                    if( WTAI_OBJ.current_user_can_generate == '0' ){
                        $('.wtai-page-generate-all').addClass('disabled');
                    }

                    // Fresh Nonce verification
                    $('#wtai-wp-nonce').attr('data-nonce', res.result['product_edit_nonce']);

                    apply_category_disabled_seo_metaboxes( text_source );
                }

                $('.insert-media.add_media').prop('disabled', false);

                if( singleDataLoadedCounter >= 2 ){
                    $('.wtai-global-loader').removeClass('wtai-is-active');
                    $('.wtai-ai-logo').removeClass('wtai-hide');

                    singleDataLoadedCounter = 0;
                }

                $('.wtai-wp-filter').removeClass('wtai-filter-loading');
            }
        });
    }

    // productSingleDataResponse();
    function get_category_keyword_edit_data( response_data ){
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
                    $('.wtai-single-keyword-item-search-intent-wrap .wtai-keyword-search-intent-option-item-' + value).addClass('wtai-active');
                    $('.wtai-single-keyword-item-search-intent-wrap .wtai-keyword-search-intent-option-item-' + value).find('input[type="checkbox"]').prop('checked', true);
                }
            );

            $(document).trigger('wtai_render_keyword_search_intent_tooltip');
        }

        $('.wtai-keyword-optimization-keyword-items-list-wrap').html('');
        if (response_data.result['keyword_search_intents'].length) {
            var optimized_keyword_html = '';
            $.each(response_data.result['optimized_keywords'],
                function (index, value) {
                    optimized_keyword_html += '<div class="wtai-keyword-optimization-keyword-item" ><span class="wtai-keyword-optimization-keyword-item-text" >'+value+'</span> <span class="wtai-keyword-optimization-keyword-item-density">(0.00%)</span></div>';
                }
            );

            if( optimized_keyword_html != '' ){
                $('.wtai-keyword-optimization-keyword-items-list-wrap').html( optimized_keyword_html );
            }
            else {
                $('.wtai-keyword-optimization-keyword-items-list-wrap').html('<div class="wtai-optimizing-keywords-no-data" >'+WTAI_OBJ.noKeywordsLabel+'</div>');
            }
        } else {
            $('.wtai-keyword-optimization-keyword-items-list-wrap').html('<div class="wtai-optimizing-keywords-no-data" >'+WTAI_OBJ.noKeywordsLabel+'</div>');
        }

        if ( response_data.result['keyword_analysis_started'] == '1' ) {
            $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').hide();
            $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').show();
            $('.wtai-keyword-analysis-options-wrap').addClass('wtai-ko-step2-active');
        } else {
            $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').show();
            $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').hide();
            $('.wtai-keyword-analysis-options-wrap').addClass('wtai-ko-step1-active');
        }

        $('.wtai-keyword-optimization-info-item-country .wtai-keyword-optimization-info-item-value').html(response_data.result['country']);
        $('.wtai-keyword-optimization-info-item-language .wtai-keyword-optimization-info-item-value').html(response_data.result['language']);

        // Populate keyword drawer data.
        if (response_data.result['keyword_drawer_data'] != '') {
            var initialized_data = {
                results: response_data.result['keyword_drawer_data'], // Initialize as an empty array
                keyword_optimization_data: response_data.result['keyword_optimization_data'] // Initialize as an empty array
            };

            var keyword_args = {
                data : initialized_data,
            }
            $(document).trigger('wtai_render_keyword_pipeline_drawer', keyword_args);
        }

        if (response_data.result['keyword_optimization_data'] != '') {
            var keyword_optimization_data = {
                results: response_data.result['keyword_optimization_data'], // Initialize as an empty array
                results_detailed: response_data.result['keyword_drawer_data'],
            };

            var keyword_optimization_data_args = {
                data : keyword_optimization_data,
            }

            $(document).trigger('wtai_display_keyword_optimization_status', keyword_optimization_data_args);
        }

        if (response_data.result['automatically_generate_after_ko'] == '1') {
            $('.wtai-keyword-auto-generate-cb').prop('checked', true);
        } else {
            $('.wtai-keyword-auto-generate-cb').prop('checked', false);
        }

        if ( $('.wtai-post-data').length > 0  ){
            $('.wtai-post-data').each(function(){
                var postfield = $(this).data('postfield');
                var elementobject = $(this);

                switch( postfield ){
                    case 'suggested_audience':
                        renderSuggestedAudience( response_data.result['suggested_audience'] );
                        break;
                    case 'wtai_highlight':
                        if ( response_data.result[postfield] ) {
                            elementobject.prop('checked', true );
                        } else {
                            elementobject.prop('checked', false );
                        }

                        elementobject.prop('disabled', false );
                        elementobject.removeClass('disabled' );
                        break;
                }
            });

            //get keyword overall density.
            getKeywordOverallDensity();
        }

        if( WTAI_OBJ.current_user_can_generate == '0' ){
            $('.wtai-page-generate-all').addClass('disabled');
        }      

        handleKeywordOptimizationActions( true );

        if( singleDataLoadedCounter >= 2 ){
            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');

            singleDataLoadedCounter = 0;
        }
    }

    // Event to remove highlight keywords
    $(document).on('wtai_remove_highlight_keywords', function(e){
        e.stopImmediatePropagation();

        removeHighlightkeywords();
    });

    function removeHighlightkeywords() {
        $('#postbox-container-2').find('.wtai-metabox').each(function(){
            var parentdiv = $(this);
            var id = parentdiv.find('.wtai-columns-3').find('.wp_editor_trigger').attr('id');

            var editor = tinymce.get(id);
            if (editor) {
                
                clearHighlightOverlay(id);
            }
        });
    }

    function initializeToolTipForGenerateFilter(){
        $(document).trigger('wtai_initialize_generate_filter_tooltip');
    }

    function initializeToolTipForSingleTransferButtons(){
        try{ 
            $('.wtai-single-transfer-btn').each(function(){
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
        catch( err ){
        }
    }

    function updateHiddentext(id) {
        //var content = wp.editor.getContent(id); // Visual tab is active;
        var content = tinymce.get(id).getContent( { format: 'raw' } );

        $('#'+id).closest('.postbox').find('.wtai-hidden-text').remove();
        $('#'+id).closest('.postbox').append('<div class="wtai-hidden-text" style="display:none;"><div class="wtai-data-new-text" style="display:none;">' + content + '|</div><div class="wtai-data-orig-text" style="display:none;">' + content + '|</div></div>' );
        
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
            $('.wtai-keyword-optimization-keyword-items-list-wrap .wtai-keyword-optimization-keyword-item').each(function(){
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

            var pronouns = [];
            if( is_formal_language_supported_for_category_highlight() &&  $('.wtai-highlight-incorrect-pronouns-cb').length && $('.wtai-highlight-incorrect-pronouns-cb').is(':checked') ){
                var pronounType = 'Informal';
                if( is_formal_tone_selected() ){
                    pronounType = 'Formal';
                }

                pronouns = get_pronouns_per_type( pronounType );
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

    function typeCountMessage(type, text ){
        if( type == 'alt_image' ){
            return;
        }

        var words_count = wtaiGetWordsArray( text );

        var textLength = 0;
        if( words_count.length > 0 ){
            textLength = text.length;
        }

        switch( type ){
            case 'category_description':
            case 'product_description':
            case 'product_excerpt':
                break;
            default:
                if ( textLength > WTAI_OBJ.text_limit[type] )  {
                    $('#wtai-product-details-'+type).find('.wtai-generate-value-wrapper').find('.wtai-text-count-details').addClass('over_limit');
                } else {
                    $('#wtai-product-details-'+type).find('.wtai-generate-value-wrapper').find('.wtai-text-count-details').removeClass('over_limit');
                }

                $('#wtai-product-details-'+type).find('.wtai-generate-value-wrapper').find('.wtai-char-count').html( WTAI_OBJ.char.replace('%char%',  textLength+'/'+WTAI_OBJ.text_limit[type] ) );
                $('#wtai-product-details-'+type).find('.wtai-generate-value-wrapper').find('.wtai-char-count').attr( 'data-count', textLength ); 
                break;
        }

        $('#wtai-product-details-'+type).find('.wtai-generate-value-wrapper').find('.word-count').html(WTAI_OBJ.words.replace('%words%', words_count.length ) );
        $('#wtai-product-details-'+type).find('.wtai-generate-value-wrapper').find('.word-count').attr( 'data-count', words_count.length );        
    }

    function handle_single_transfer_button_state() {
        $('#postbox-container-2').find('.wtai-metabox').each(function() {
            var id = $(this).find('.wtai-columns-3').find('.wp_editor_trigger').attr('id');
            var field_type = $(this).find('.wtai-columns-3').find('.wp_editor_trigger').attr('data-postfield');
            var editor = tinymce.get(id);
            var content = '';
            try{
                content = editor.getContent();
                content = content.trim();
            }
            catch( err ){
            }

            var do_single_checking = true;
            if( $(this).find('.wtai-single-transfer-btn').hasClass('wtai-has-data-to-transfer') ){
                do_single_checking = false;
            }

            //console.log('do_single_checking', do_single_checking);

            if( do_single_checking ){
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
            else{
                var source_newvalue = $(this).find('.wtai-data-new-text').text();
                var source_newvalue_stripped = wtaiRemoveLastPipe( $(this).find('.wtai-data-new-text').text() );
                var source_origvalue = $(this).find('.wtai-data-orig-text').text();
                var current_value = $(this).find('.wtai-current-value p.wtai-text-message').text() + '|';

                if( source_newvalue_stripped == '' ){
                    $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                }
                else{
                    if ( current_value != '' && source_newvalue === current_value ) {
                        $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                    }
                    else{
                        //maybe enable the single transfer button
                        $(this).find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                    }
                }
            }

            updateToolTipForTransferSingleButton( 1 );
        });

        //Handle single transfer button for alt text
        $('#postbox-container-2').find('.wtai-image-alt-metabox').each(function() {
            var id = $(this).find('.wtai-generate-value-wrapper').find('.wtai-wp-editor-setup-alt').attr('id');
            var content = $(this).find('.wtai-generate-value-wrapper').find('.wtai-wp-editor-setup-alt').val();

            var do_single_checking = true;
            if( $(this).find('.wtai-single-transfer-btn').hasClass('wtai-has-data-to-transfer') ){
                do_single_checking = false;
            }

            if( do_single_checking ){
                
                if ( content.trim() != '' ) {
                        var source_newvalue = $(this).find('.wtai-data-new-text').html();
                        var source_origvalue = $(this).find('.wtai-data-orig-text').html();
                        var current_value = $(this).find('.wtai-current-value p').text() + '|';

                        if ( source_origvalue === source_newvalue && current_value != '' ) {
                            if( current_value === source_newvalue ){
                                $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                            }
                            else{
                                $(this).find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                            }
                        }
                        else{
                            //maybe enable the single transfer button
                            $(this).find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                        }
                }
                else{
                    $(this).find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                }
            }

            updateToolTipForTransferSingleButton( 1 );
        });
    }

    function updateToolTipForTransferSingleButton( isEnabled = 1 ){
        try{
            $('.wtai-single-transfer-btn').each(function(){
                var tooltipMessage = WTAI_OBJ.tooltipActiveTransferSingle;
                if( $(this).hasClass('wtai-disabled-button') ){
                    tooltipMessage = WTAI_OBJ.tooltipInactiveTransferSingle;
                }
    
                $(this).tooltipster('content', tooltipMessage);
    
                if( isEnabled == 1 ){
                    $(this).tooltipster('enable');
                }
                else{
                    $(this).tooltipster('disable');
                }
            });
        }
        catch( e ){
        }
    }   

    function bulk_transfer_button_behavior() {
        // Check if any editor is empty and update numEmpty
        var hasDataToTransfer = false;
        $('#postbox-container-2').find('.wtai-metabox').each(function() {
            var id = $(this).find('.wtai-columns-3').find('.wp_editor_trigger').attr('id');
            var cbChecked = $(this).find('.wtai-checkboxes').is(':checked');
            var editor = tinymce.get(id);
            var content = '';
            try{
                content = editor.getContent();
            }
            catch( err ){
            }
           
            if ( content.trim() != '' && cbChecked && $(this).find('.wtai-single-transfer-btn').hasClass('wtai-disabled-button') == false ) {
                hasDataToTransfer = true;
            }
            else if( content.trim() != '' && cbChecked && $(this).find('.wtai-single-transfer-btn').hasClass('wtai-has-data-to-transfer') ){
                hasDataToTransfer = true;
            }
        });

        if( hasDataToTransfer ){
            if( $('.wtai-metabox .postbox-header .wtai-checkboxes:checked').length > 0 || 
                $('.wtai-image-alt-metabox .wtai-checkboxes-alt').length > 0 ) {
                $('#publishing-action .wtai-bulk-button-text').removeClass('disabled');
            } else {
                $('#publishing-action .wtai-bulk-button-text').addClass('disabled');
            }
        }
        else{
            $('#publishing-action .wtai-bulk-button-text').addClass('disabled');
        }

        handlingTooltipForDisableTransferButton();
    }

    function maybeDisableBulkButtons(){
        var is_premium = WTAI_OBJ.is_premium;

        var hasSelected = false;
        $('.postbox-container .wtai-checkboxes').each(function(){
            if( $(this).is(':checked') ){
                hasSelected = true;
            }
        });

        if( $('.wtai-image-alt-metabox .wtai-checkboxes-alt:checked').length ){
            hasSelected = true;
        }

        if( is_premium == '1' ){
            $('.wtai-keyword-auto-generate-cb').prop('disabled', false);
        } else {
            $('.wtai-keyword-auto-generate-cb').prop('disabled', true);
        }
        
        $('.wtai-keyword-auto-generate-label').removeClass('wtai-disabled');
        if( hasSelected == false ){
            $('.wtai-page-generate-all').removeClass('wtai-generating');
            $('.wtai-page-generate-all').addClass('disabled');

            $('.wtai-generate-wrapper .toggle').addClass('disabled');
            $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');

            //remove bulk related classes
            $('.wtai-metabox').removeClass('wtai-bulk-complete');
            $('.wtai-metabox').removeClass('wtai-bulk-writing');
            $('.wtai-metabox').removeClass('wtai-bulk-process');

            if( $('.wtai-metabox .postbox-header .wtai-checkboxes:checked').length >= 5 ){
                $('.wtai-checkboxes-all').prop('checked', true);
            }            

            $('.wtai-keyword-auto-generate-cb').prop('disabled', true);
            $('.wtai-keyword-auto-generate-label').addClass('wtai-disabled');
        }
    }

    initializeDisabledGenerateFieldTooltip();

    function initializeDisabledGenerateFieldTooltip(){
        $('.wtai-generate-disable-overlay-wrap').each(function(){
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

            $(this).hover(function(){
                $(this).attr('tooltip-data', $(this).attr('title'));
                $(this).removeAttr('title');
              }, function(){
                $(this).attr('title', $(this).attr('tooltip-data'));
                $(this).removeAttr('tooltip-data');
            });
        });
    }    

    function handle_generate_and_select_all_state( is_premium ){
        if( get_selectable_category_metabox_checkboxes().filter(':checked').length > 0 ){
            $('.wtai-page-generate-all').removeClass('disabled');
            $('.wtai-generate-wrapper .toggle').removeClass('disabled');
        }

        update_category_select_all_checkbox_state();
    }

    function handle_generate_button_state(){
        var checkedFields = get_selectable_category_metabox_checkboxes().filter(':checked').length;
        var checkedAltImages = 0; // No alt text image for the category.

        var totalChecked = parseInt( checkedFields ) + parseInt( checkedAltImages );

        if( totalChecked > 0 ){
            $('.wtai-page-generate-all').removeClass('disabled');
            $('.wtai-page-generate-all').removeClass('wtai-generating');
        }
        else{
            $('.wtai-page-generate-all').addClass('disabled');
            $('.wtai-page-generate-all').removeClass('wtai-generating');
        }

        handlingTooltipForDisableGenerateButton();
    }

    // Event after reset global settings
    $(document).on('wtai_single_edit_premium_state', function(e, args){
        e.stopImmediatePropagation();

        var is_premium = args.is_premium;

        handle_single_product_edit_state( is_premium );
    });

    function handle_single_product_edit_state( is_premium ){
        WTAI_OBJ.is_premium = is_premium;

        // Bypass premium features
        if( WTAI_OBJ.current_user_can_generate == '0' ){
            $('.wtai-disable-premium-feature').removeClass('wtai-disable-premium-feature');
            return;
        }

        if( is_premium == '1' ){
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
            if( generationType != 'rewrite' ){
                $('.wtai-custom-style-ref-prod').prop('disabled', false);
            }

            //rewrite
            $('.wtai-cta-radio-label-rewrite').removeClass('wtai-disable-premium-feature');
            $('.wtai-cta-radio-label-rewrite').removeClass('wtai-disable-premium-feature-beige');
            $('#wtai-cta-generate-type-rewrite').prop('disabled', false);

            //bulk action
            $('.wtai-bulk-action-option-wrap').removeClass('wtai-disable-non-pro-options-wrap');

            //body global flex class
            $('body').removeClass('wtai-premium-badge-displayed');

            // Disable keyword optimization related buttons.
            $('.wtai-keyword-analysis-options-wrap .wtai-view-current-pipeline-btn').removeClass('wtai-disabled-premium-button');
            $('.wtai-keyword-analysis-options-wrap .wtai-keyword-optimization-start-analysis-btn').removeClass('wtai-disabled-premium-button');
            $('.wtai-keyword-search-intent-option-list .wtai-keyword-search-intent-option-item').removeClass('wtai-disabled-premium-button');
            $('.wtai-keyword-analysis-options-wrap .wtai-keyword-auto-generate-label').removeClass('wtai-disable-premium-feature');
            $('.wtai-keyword-analysis-options-wrap .wtai-keyword-auto-generate-label .wtai-keyword-auto-generate-cb').prop('disabled', false);
            $('.wtai-keyword-auto-generate-label').removeClass('wtai-disable-premium-feature');

            // Auto generate keyword after KO checkbox.
            $('.wtai-keyword-auto-generate-cb').prop('disabled', false);

            $('.wtai-negative-keywod-link-wrap a').removeClass('wtai-disabled');

            $('.wtai-traffic-potential-wrap').not('.wtai-has-data').each(function() {
                // Update the text of each filtered element
                $(this).text(WTAI_OBJ.pendingAnalysisLabel); // Replace with the desired text
            });
        }
        else{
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
            if( $('.wp-list-table .wtai-cwe-action-button.transfer').length > 0 ){
                $('.wp-list-table .wtai-cwe-action-button.transfer').addClass('wtai-hidden-transfer-link');
            }

            // Disable keyword optimization related buttons.
            $('.wtai-keyword-analysis-options-wrap .wtai-view-current-pipeline-btn').addClass('wtai-disabled-premium-button');
            $('.wtai-keyword-analysis-options-wrap .wtai-keyword-optimization-start-analysis-btn').addClass('wtai-disabled-premium-button');
            $('.wtai-keyword-search-intent-option-list .wtai-keyword-search-intent-option-item').addClass('wtai-disabled-premium-button');
            $('.wtai-keyword-analysis-options-wrap .wtai-keyword-auto-generate-label').addClass('wtai-disable-premium-feature');
            $('.wtai-keyword-analysis-options-wrap .wtai-keyword-auto-generate-label .wtai-keyword-auto-generate-cb').prop('disabled', true);
            $('.wtai-keyword-auto-generate-label').addClass('wtai-disable-premium-feature');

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
            $(document).trigger('wtaiBulkNonProOptionsUpdate');
        }, 50 );
    }

    function getKeywordOverallDensity(){
        $(document).trigger('wtai_get_keyword_overall_density');
    }    

    var numAjaxRequests = 0;
    // show loader when an AJAX request is made
    $(document).on('ajaxSend', function( event, xhr, settings ) {
        var settingsdata = settings.data;

        //console.log(settingsdata);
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

    $(document).on('wtai_single_edit_density_premium_state', function(e, args){
        e.stopImmediatePropagation();

        var is_premium = args.is_premium;

        handle_density_premium_state( is_premium );
    });

    function handle_density_premium_state(is_premium ){
        // Bypass premium features
        if( WTAI_OBJ.current_user_can_generate == '0' ){
            return;
        }

        if( is_premium == '1' ){
            //handle density
            $('.wtai-keyword-analysis-options-wrap .wtai-semantic-keyword.wtai-active .wtai-per').removeClass('wtai-per-force-hide');
            $('.wtai-keyword-analysis-options-wrap .wtai-target-wtai-keywords-list-wrapper .result .wtai-per').removeClass('wtai-per-force-hide');
        }
        else{
            //handle density
            $('.wtai-keyword-analysis-options-wrap .wtai-semantic-keyword.wtai-active .wtai-per').addClass('wtai-per-force-hide');
            $('.wtai-keyword-analysis-options-wrap .wtai-target-wtai-keywords-list-wrapper .result .wtai-per').addClass('wtai-per-force-hide');
        }
    }

    function addHighlightKeywords(){
        $('#postbox-container-2').find('.wtai-metabox').each(function() {
            var editor = tinymce.get($(this).find('.wtai-columns-3').find('.wp_editor_trigger').attr('id'));
            if( editor ){
                addHighlightKeywordsbyFieldOnKeyup(editor.id);
            }
        });
    }

    //close single slider
    $(document).on('click', '.wtai-slide-right-text-wrapper .wtai-close', function(){
      
        popupGenerateCompleted('hide'); // todo!

        if( $(this).hasClass('disabled') ){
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
        if( $('body').hasClass('wtai-history-open') ){
            $('.wtai-btn-close-history').trigger('click');
            return;
        }

        //check if keyword is open
        if( $('body').hasClass('wtai-keyword-open') ){
            $('.wtai-btn-close-keyword').trigger('click');
            return;
        }

        // Maybe display the tier popup handler on close.
        $(document).trigger('wtai_maybe_display_v2_popup_banners');

        handle_single_bulk_buttons( 'enable' );

        $('#wtai-single-generate-request-id').val('');

        $('#wtai-preprocess-image-loader').hide();
        //added 2024.03.05
        $('#wpcontent').removeClass('preprocess-image');

        // Hide single product loader.
        $('.wtai-single-edit-progress-bar-wrap').hide();

        $('.wtai-single-trained-ai-model-select').val(0); // Reset training model id.

        // Remove force disabled classes from buttons.
        $('.wtai-keyword-optimization-start-analysis-btn').removeClass('wtai-force-disabled');
        $('.wtai-page-generate-all').removeClass('wtai-force-disabled');
        $('.wtai-top-loader-current-status-txt').html('');

        if ( ! $('.wtai-slide-right-text-wrapper').find('.wtai-close').hasClass('wtai-pending') ){
            var number_of_changes_unsave = checkChanges();
            if ( number_of_changes_unsave > 0 ) {
                popupUnsaved('close');
                return false;
            }

            close_category_edit_form();

            if( $('.wtai-global-loader').hasClass('wtai-is-active') ){
                $('.wtai-global-loader').removeClass('wtai-is-active');
                $('.wtai-keyword .wtai-keyword-input').removeClass('border');
            }
        }
        else{
            close_category_edit_form();
        }
    });

    function reset_edit_form(){
        if( queueGenerateTimer ){
            clearTimeout(queueGenerateTimer);
        }

        window.wtaStreamData = [];
        window.wtaStreamQueueData = [];
        window.wtaStreamQueueProcessing = false;

        popupGenerateCompleted('hide');

        if( !$('#wtai-keywords-list').hasClass('closed') ) {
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
            html = html+'<div class="selection dontselect"><span class="text-wrapper"><p></p></span></div>';
        }
        $('.wtai-metabox').find('.wtai-columns-1').addClass(html);
                        
        bulk_transfer_button_behavior();
        reset_elements_prev_next();

        $('.wtai-data-semantic-keywords-wrapper-list-wrapper').html('');

        $( '.wtai-slide-right-text-wrapper' ).scrollTop( 0 );
    }

    // producteditformClose();
    function close_category_edit_form(){
        reset_edit_form();

        lastGenerationTypeSelected = null;

        $('.wtai-hide-step-cb-wrap').hide();
        $('.wtai-hide-step-separator').hide();

        $('.wtai-restore-global-settings-wrap').hide();
        $('.wtai-restore-global-settings-separator').hide();

        $('#wtaCurrentPageNumber').val( $('#wtaActualCurrentPageNumber').val() );
        $('#wtaNextCategoryId').val( 0 );
        $('#wtaPrevCategoryId').val( 0 );

        var tooltipElements = $('.tooltip_hover.tooltipstered');
        if( $('#wtai-comparison-cb').is(':checked') ) {
            tooltipElements.each(function() {
                $(this).tooltipster('enable');
            });
        } else {
            tooltipElements.each(function() {
                $(this).tooltipster('disable');
            });
        }
        
        var width = $(window).width();        
        width = width - $('#adminmenuback').width();        
        $('#wpwrap').find('.wtai-wp-editor-setup').each(function(){
            var id = $(this).attr('id');            
            
            var editor = tinymce.get(id);    
            if( editor ){
                editor.setContent( '' );
            }
            clearHighlightOverlay(id);

            $(this).closest('.wtai-metabox').addClass('wtai-loading-metabox');

            wp.editor.remove(id);
        });

        $('#wpwrap').find('.wtai-wp-editor-setup-others').each(function(){
            var id = $(this).attr('id');

            var editor = tinymce.get(id);
            if( editor ){
                editor.setContent( '' );
            }  

            $(this).closest('.wtai-metabox').addClass('wtai-loading-metabox');

            wp.editor.remove(id);
        });

        $('body').removeClass('wtai-history-open');
        $('body').removeClass('wtai-open-single-slider');
        
        $('.wtai-global-loader').removeClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');
        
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
        updateKeywordAnaysisViewCount( true );

        load_tiny_mce();

        load_generate_filter_tooltip();
        initializeToolTipForGenerateFilter();

        if ( $('.wtai-history').find('.wtai-calendar-field').find('.wtai-history-date-input').length > 0 ){
            $('.wtai-history').find('.wtai-calendar-field').find('.wtai-history-date-input').datepicker(date_picker_params);
        }

        popupGenerateCompleted('hide');

        $('.wtai-cwe-action-button.wtai-cwe-action-button-edit').removeClass('disabled_on_edit_button');
        $('.wtai-cwe-action-title').removeClass('disabled_on_edit_button');

        $('.wtai-job-list-wrapper').removeClass('hidden');
        $('.wtai-single-loading-header-details').addClass('hidden');
        $('.wtai-ai-logo').addClass('wtai-hide');

        setTimeout(function() {
            //$('.wtai-slide-right-text-wrapper').remove();
            $('#wpwrap').removeClass('close');
            $('#wpwrap').removeClass('wtai-overlay');
        }, 500);

        //reset list nextpage number
        $('#wtai-prev-current-page-number').val( $('#current-page-selector').val() );
        $('#wtai-next-page-number').val( $('#current-page-selector').val() );     
    }

    function popupUnsaved( type ){
        $('#wtai-product-edit-cancel').find('.wtai-exit-edit-leave').attr('data-type', type);
        if ( ! $('#wtai-product-edit-cancel').is(':visible') ) {
            $('#wpbody-content').addClass('wtai-overlay-div-2');
            $('#wtai-product-edit-cancel').show();
        }
    }

    function handle_single_bulk_buttons( state ){
        if( state == 'disable' ){
            $('.submitbox .wtai-bulk-button-text').addClass('wtai-disabled-during-generation');
        }
        else{
            $('.submitbox .wtai-bulk-button-text').removeClass('wtai-disabled-during-generation');
        }
    }   

    function updateKeywordAnaysisViewCount( reset = false ){
        var args = {
            reset : reset,
        }

        $(document).trigger('wtai_update_keyword_analysis_views_count', args);
    }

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
        
        $('.wtai-char-count').each(function(){
            $(this).html(WTAI_OBJ.char.replace('%char%', 0));
        });
        $('.word-count').each(function(){
            $(this).html(WTAI_OBJ.words.replace('%words%', 0) );
        });
        $('.wtai-text-count-details').each(function(){
            $(this).removeClass('over_limit');
        });

        $('#wtai-other-product-details').prop('checked', false);
        $('#wtai-wp-field-input-otherproductdetails').val( '' );

        removeHighlightkeywords();
        
        $('#postbox-container-2').find('.wtai-metabox').each(function() {
            var editor = tinymce.get($(this).find('.wtai-columns-3').find('.wp_editor_trigger').attr('id'));
            editor.setContent('');

            var current_value = $(this).find('.wtai-text-message');
            current_value.text('');
        });
    }

    load_generate_filter_tooltip();

    function load_generate_filter_tooltip(){
        $('.tooltip-generate-filter').each(function(){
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

            $(this).hover(function(){
                $(this).attr('tooltip-data', $(this).attr('title'));
                $(this).removeAttr('title');
              }, function(){
                $(this).attr('title', $(this).attr('tooltip-data'));
                $(this).removeAttr('tooltip-data');
            });

            //disable this by default
            $(this).tooltipster('disable');
        });

        $('.wtai-generating-cta-overlay').each(function(){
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

            $(this).hover(function(){
                $(this).attr('tooltip-data', $(this).attr('title'));
                $(this).removeAttr('title');
              }, function(){
                $(this).attr('title', $(this).attr('tooltip-data'));
                $(this).removeAttr('tooltip-data');
            });

            //disable this by default
            $(this).tooltipster('disable');
        });
    }

    $('.wtai-hide-step-cb-wrap #wtai-hide-step-cb').on('click', function(){
        var is_checked = 0;

        if( $(this).is(':checked') ){
            is_checked = 1;

            $('.wtai-step-guideline').addClass('wtai-hide');
        }
        else{
            $('.wtai-step-guideline').removeClass('wtai-hide');
        }

        var wtai_nonce = get_wp_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_user_hide_category_guidelines',
                value: is_checked,
                wtai_nonce: wtai_nonce,
            },
            success: function() {
            }
        });
    });

    $(document).on('click', '.wtai-tone-and-styles-select .wtai-button-label', function(){
        if( $(this).hasClass('disabled') || $(this).hasClass('disabled-select') ){
            return;
        }

        $('.wtai-wp-filter .wtai-postbox-process .wtai-generate-wrapper.wtai-postbox-process-wrapper').removeClass('open');
        var button_select = $(this);
        var type_button = button_select.data('type');
        button_select.closest('.wtai-tone-and-styles-select').toggleClass('wtai-active');

        if( type_button == 'tone_and_style' ) {
            if( $('.wtai-tone-and-styles-select.wtai-audiences-form-select').hasClass('wtai-active') ) {
                $('.wtai-tone-and-styles-select.wtai-audiences-form-select').removeClass('wtai-active');
            }
        } else if ( type_button == 'audiences' ) {
            if( $('.wtai-tone-and-styles-select.wtai-tone-and-style-form-select').hasClass('wtai-active') ) {
                $('.wtai-tone-and-styles-select.wtai-tone-and-style-form-select').removeClass('wtai-active');
            }     
        }
    });

    $(document).on('click', '.wtai-alt-image', function(){
        if( $(this).closest('.wtai-cat-product-items-wrap').length > 0 ){
            return;
        }

        var imgSource = $(this).attr('data-popimage');
        $('.wtai-image-popup').find('img').attr('src',imgSource);
        $('.wtai-image-popup').toggleClass('show');
    });
    
    $(document).on('click', '.wtai-btn-close-popup', function(e) {
        $('.wtai-image-popup').find('img').attr('src','');
        $('.wtai-image-popup').removeClass('show');
        e.preventDefault();
    });
    
    $(document).on('click', '.wtai-image-popup', function(e) {
        if (e.target !== this)
            return;

        // Your code to close the popup goes here
        $('.wtai-image-popup').find('img').attr('src','');
        $(this).removeClass('show');
    });

    $(document).on( 'click', '.wtai-edit-product-line .wtai-select-all-checkbox-expand', function(e) {        
        if( $(this).hasClass('wtai-closed') ){
            $('#postbox-container-2').find('.wtai-metabox').removeClass('closed');
            $('#postbox-container-2').find('.wtai-alt-writetext-metabox').removeClass('closed');
            $(this).removeClass('wtai-closed');
            $('#wtai-keywords-list').removeClass('closed');
        }
        else{
            $('#postbox-container-2').find('.wtai-metabox').addClass('closed');
            $('#postbox-container-2').find('.wtai-alt-writetext-metabox').addClass('closed');
            $(this).addClass('wtai-closed');
            $('#wtai-keywords-list').addClass('closed');
        }

        enforce_disabled_seo_metaboxes();

        e.preventDefault();
    });

    /*Post header*/
    $(document).on('click', '.wtai-edit-product-line .postbox-header .hndle', function(e){
        if ( $(e.target).closest('.wtai-premium-wrap').length || $(e.target).hasClass('wtai-premium-wrap') ) {
            return;
        }

        $(this).parent().find('.toggle-indicator').trigger('click');
    });

    $(document).on('click', '.toggle-indicator', function(e){
        e.stopImmediatePropagation();
        e.preventDefault();

        var parent = $(this).closest('.postbox');
        if( parent.hasClass('wtai-disabled-seo-field') ){
            enforce_disabled_seo_metaboxes();
            return;
        }

        parent.toggleClass('closed');
    });

    $(document).on('focus', '.wtai-representative-product-input', function(e){
        var parent = $(this).closest('.wtai-representative-product-input-wrap');
        parent.addClass('wtai-active');
    });

    // Hide the div when clicking outside of it
    $(document).click(function(event) {
        var $target = $(event.target);
        if (!$target.closest('.wtai-representative-product-input-wrap').length) {
            $('.wtai-representative-product-input-wrap').removeClass('wtai-active');
        }
    });

    $(document).on('click', '.wtai-cat-product-items-wrap .wtai-cat-product-item', function(e){
        var parent = $(this).closest('.wtai-cat-product-items-wrap');
        var category_id = parent.attr('data-category-id');
        var current_page = parent.attr('data-current-page');
        var total_pages = parent.attr('data-total-pages');
        var dropdown_item = $(this);

        var product_id = $(this).attr('data-product-id');

        var product_length = $('.wtai-representative-product-items-list .wtai-representative-product-item').length;

        if( product_length >= WTAI_OBJ.max_representative_products ){
            $('.wtai-representative-product-input').prop('disabled', true);
            return;
        }

        var content = $(this).html();

        var has_featured_image_class = '';
        if( $(this).hasClass('wtai-has-featured-image') ){
            has_featured_image_class = 'wtai-has-featured-image';
        }

        var html = '<div class="wtai-representative-product-item wtai-representative-product-item-' + product_id + ' ' + has_featured_image_class + '" data-product-id="'+product_id+'" >';
        html += content;
        html += '<div class="wtai-remove-rep-prod" ><input class="wtai-remove-rep-prod-btn" type="button" value="&times;" /></div>';
        html += '</div>';

        $('.wtai-representative-product-items-list').append(html);
        $('.wtai-representative-product-empty').hide();

        dropdown_item.addClass('wtai-hidden');

        $('.wtai-representative-product-input-wrap').removeClass('wtai-active');

        $('.wtai-representative-product-input').val('').trigger('input');

        process_representative_product( product_id, 'add' );
    });

    $(document).on('click', '.wtai-remove-rep-prod-btn', function(e){       
        var parent_r = $(this).closest( '.wtai-representative-product-item');
        var product_id = parent_r.attr('data-product-id');

        process_representative_product( product_id, 'remove' );
    });
    
    function process_representative_product( product_id, action = 'add' ){
        var cat_product_items = $('.wtai-cat-product-items-wrap');
        var current_page = cat_product_items.attr('data-current-page');
        var total_pages = cat_product_items.attr('data-total-pages');

        var category_id = $('#wtai-edit-post-id').val();

        if( action == 'remove' ){
            var parent_r = $( '.wtai-representative-product-item-' + product_id );
    
            parent_r.remove();
    
            $('.wtai-cat-product-items-wrap .wtai-cat-product-item-'+product_id).removeClass('wtai-hidden');
        }

        var product_ids = [];
        $('.wtai-representative-product-items-list .wtai-representative-product-item').each(function(){
            var product_id = $(this).attr('data-product-id');

            product_ids.push(product_id);
        });

        $('.wtai-representative-product-items-list').addClass('wtai-loading-state');
        $('.wtai-representative-product-input').prop('disabled', true);

        var wtai_nonce = get_wp_nonce();
        var data = {
            action: 'wtai_process_representative_product',
            category_id: category_id, 
            product_ids: product_ids.join(','), 
            wtai_nonce: wtai_nonce,
            current_page: current_page,
            total_pages: total_pages,
        };

        representativeProductAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data,
            beforeSend: function() {
            },
            success: function( data ){ 
                $('.wtai-representative-product-items-list').removeClass('wtai-loading-state');

                var product_length = $('.wtai-representative-product-items-list .wtai-representative-product-item').length;

                if( product_length >= WTAI_OBJ.max_representative_products ){
                } else {
                    if( $('.wtai-representative-product-input-items-wrap .wtai-cat-product-items-wrap').length ){
                        $('.wtai-representative-product-input-items-wrap .wtai-cat-product-items-wrap').remove();
                    }

                    $('.wtai-representative-product-input-items-wrap').html( data.reference_dropdown_html );
                }

                if( product_length <= 0 ){
                    $('.wtai-representative-product-empty').show();
                    $('.wtai-representative-product-counter-wrap').hide();
                } else {
                    $('.wtai-representative-product-empty').hide();
                    $('.wtai-representative-product-counter-wrap').show();
                }

                maybe_disable_representative_product_input();
                set_representative_product_count();
            }
        });
    }

    function maybe_disable_representative_product_input(){
        var product_length = $('.wtai-representative-product-items-list .wtai-representative-product-item').length;

        if( product_length >= WTAI_OBJ.max_representative_products ){
            $('.wtai-representative-product-input').prop('disabled', true);
            show_rep_product_tooltip( 'show' );
        } else {
            $('.wtai-representative-product-input').prop('disabled', false);
            show_rep_product_tooltip( 'hide' );
        }        
    }

    let debounceTimer;

    $(document).on('input', '.wtai-representative-product-input', function() {
        var representative_products = [];
        $('.wtai-representative-product-items-list .wtai-representative-product-item').each(function(){
            representative_products.push( $(this).attr('data-product-id') );
        });

        var inputValue = $(this).val().toLowerCase();
        var productFound = false;
        $('.wtai-representative-product-input-items-wrap .wtai-cat-product-item').each(function() {
            var prod_id = $(this).attr('data-product-id');

            if( representative_products && representative_products.includes( prod_id ) ){
                // Exclude from search.
            } else {
                var productName = $(this).find('.wtai-cat-product-name').attr('data-product-name').toLowerCase();
                if ( productName.includes( inputValue ) ) {
                    $(this).removeClass('wtai-hidden');
                    productFound = true;
                } else {
                    $(this).addClass('wtai-hidden');
                }
            }
        });

        if( inputValue == '' ){
            productFound = false; // Return to default value.
            $('.wtai-representative-product-input-items-wrap .wtai-cat-product-item').addClass('wtai-hidden');
        }

        clearTimeout(debounceTimer);

        if( productFound ){      
            $('.wtai-rep-dp-no-products-found').hide();            
        } else {
            $('.wtai-cat-product-items-load-more').addClass('wtai-shown');
            
            if( $('.wtai-cat-product-items-load-more').length <= 0 ){
                $('.wtai-representative-product-input-items-wrap').append('<div class="wtai-cat-product-items-load-more" ></div>');
            } 

            $('.wtai-cat-product-items-load-more').addClass('wtai-loading-state');
            $('.wtai-rep-dp-no-products-found').hide();

            debounceTimer = setTimeout(() => {
                search_reference_product_items();
            }, 300); // Adjust the delay as needed
        }
    });

    function trigger_reference_scroll_event(){
        $('.wtai-representative-product-input-items-wrap').on('scroll', function() {
            var $this = $(this);
            if ( $this.scrollTop() + $this.innerHeight() >= $this[0].scrollHeight - 10 ) {
                if( $('.wtai-cat-product-items-load-more').length ){                    
                    load_more_reference_product_items();
                }
            }
        });
    }

    function load_more_reference_product_items(){
        var cat_product_items = $('.wtai-cat-product-items-wrap');
        var current_page = cat_product_items.attr('data-current-page');
        var total_pages = cat_product_items.attr('data-total-pages');

        var category_id = $('#wtai-edit-post-id').val();
        var next_page = parseInt(current_page) + 1;

        $('.wtai-cat-product-items-load-more').addClass('wtai-shown');

        if( $('.wtai-cat-product-items-load-more').hasClass('wtai-loading-state') ){
            return;
        }

        var search = $('.wtai-representative-product-input').val();

        var wtai_nonce = get_wp_nonce();
        var data = {
            action: 'wtai_load_more_representative_product',
            category_id: category_id, 
            wtai_nonce: wtai_nonce,
            next_page: next_page,
            current_page: current_page,
            total_pages: total_pages,
            search: search,
        };

        representativeProductAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data,
            beforeSend: function() {
                $('.wtai-cat-product-items-load-more').addClass('wtai-loading-state');
            },
            success: function( data ){ 
                $('.wtai-representative-product-input-items-wrap .wtai-cat-product-items-wrap').append( data.reference_dropdown_html );

                if( next_page >= total_pages ){
                    $('.wtai-cat-product-items-load-more').remove();
                } else {
                    $('.wtai-representative-product-input-items-wrap .wtai-cat-product-items-wrap').attr('data-current-page', next_page);
                    $('.wtai-cat-product-items-load-more').removeClass('wtai-shown');
                }

                $('.wtai-cat-product-items-load-more').removeClass('wtai-loading-state');
            }
        });
    }
    
    function load_more_reference_product_items(){
        var cat_product_items = $('.wtai-cat-product-items-wrap');
        var current_page = cat_product_items.attr('data-current-page');
        var total_pages = cat_product_items.attr('data-total-pages');

        var category_id = $('#wtai-edit-post-id').val();
        var next_page = parseInt(current_page) + 1;

        $('.wtai-cat-product-items-load-more').addClass('wtai-shown');

        if( $('.wtai-cat-product-items-load-more').hasClass('wtai-loading-state') ){
            return;
        }

        var search = $('.wtai-representative-product-input').val();

        var wtai_nonce = get_wp_nonce();
        var data = {
            action: 'wtai_load_more_representative_product',
            category_id: category_id, 
            wtai_nonce: wtai_nonce,
            next_page: next_page,
            current_page: current_page,
            total_pages: total_pages,
            search: search,
        };

        representativeProductAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data,
            beforeSend: function() {
                $('.wtai-cat-product-items-load-more').addClass('wtai-loading-state');
            },
            success: function( data ){ 
                $('.wtai-representative-product-input-items-wrap .wtai-cat-product-items-wrap').append( data.reference_dropdown_html );

                if( next_page >= total_pages ){
                    $('.wtai-cat-product-items-load-more').remove();
                } else {
                    $('.wtai-representative-product-input-items-wrap .wtai-cat-product-items-wrap').attr('data-current-page', next_page);
                    $('.wtai-cat-product-items-load-more').removeClass('wtai-shown');
                }

                $('.wtai-cat-product-items-load-more').removeClass('wtai-loading-state');
            }
        });
    }

    var representativeProductSearchAJAX = null;
    function search_reference_product_items(){
        var category_id = $('#wtai-edit-post-id').val();

        $('.wtai-cat-product-items-load-more').addClass('wtai-shown');

        var search = $('.wtai-representative-product-input').val();

        var wtai_nonce = get_wp_nonce();
        var data = {
            action: 'wtai_search_representative_product',
            category_id: category_id, 
            wtai_nonce: wtai_nonce,
            search: search,
        };

        if( $('.wtai-cat-product-items-load-more').length <= 0 ){
            $('.wtai-representative-product-input-items-wrap').append('<div class="wtai-cat-product-items-load-more" ></div>');
        } 
        
        $('.wtai-cat-product-items-load-more').addClass('wtai-loading-state');
        $('.wtai-rep-dp-no-products-found').hide();

        if( representativeProductSearchAJAX != null ){
            representativeProductSearchAJAX.abort();
        }

        representativeProductSearchAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data,
            beforeSend: function() {
            },
            success: function( data ){ 
                $('.wtai-representative-product-input-items-wrap').html( data.reference_dropdown_html );

                $('.wtai-cat-product-items-load-more').removeClass('wtai-loading-state');

                var visibleItemsLength = $('.wtai-cat-product-items-wrap .wtai-cat-product-item').not('.wtai-hidden').length;
                if( visibleItemsLength <= 0 ){
                    $('.wtai-rep-dp-no-products-found').show();
                } else {
                    $('.wtai-rep-dp-no-products-found').hide();
                }

                representativeProductSearchAJAX = null;
            }
        });
    }

    $(document).on('click', '.wtai-product-pager-wrapper .button', function(e){
        if( $(this).hasClass('disabled-nav') ){
            return;
        }

        var button = $(this);

        var number_of_changes_unsave = checkChanges();
        if ( number_of_changes_unsave > 0 ) {
            var type = '';
            if ( button.hasClass('wtai-button-prev')){
                type = 'prev';
            } else {
                type = 'next';
            }
            popupUnsaved(type);
            return false;
        } 

        if ( button.hasClass('wtai-force-disabled') ) {
            return false;
        }

        prev_next_to_button(button);
        e.preventDefault();
    });

    function popupUnsaved( type ){
        $('#wtai-product-edit-cancel').find('.wtai-exit-edit-leave').attr('data-type', type);
        if ( ! $('#wtai-product-edit-cancel').is(':visible') ) {
            $('#wpbody-content').addClass('wtai-overlay-div-2');
            $('#wtai-product-edit-cancel').show();
        }
    }

    function checkChanges() {
        var number_of_changes_unsave = 0;
        $('#postbox-container-2').find('.wtai-metabox').each(
            function(){
                var parentdiv =  $(this);
                var source_newvalue = parentdiv.find('.wtai-data-new-text').html();
                var source_newvalue_stripped = wtaiRemoveLastPipe( parentdiv.find('.wtai-data-new-text').text() );
                var source_origvalue = parentdiv.find('.wtai-data-orig-text').html();

                var addChange = true;

                parentdiv.removeClass('wtai-has-unsaved-changes');
               
                if( addChange ){
                    if ( source_origvalue === source_newvalue ) {
                    } else {
                        if( source_newvalue_stripped != '' ){
                            parentdiv.addClass('wtai-has-unsaved-changes');
                            number_of_changes_unsave++;
                        }
                    }
                }
            }
        );

        return number_of_changes_unsave;
    }

    function prev_next_to_button(button){
        if ( ! button.hasClass('disabled') ) {
            popupGenerateCompleted('hide');

            if( $('.wtai-percentage.keyword-density-perc').length ){
                $('.wtai-percentage.keyword-density-perc').html( '&mdash;' );
                $('.wtai-percentage.wtai-semantic-keyword-density-perc').html( '&mdash;' );
            }
            
            if( $('.wtai-global-loader').hasClass('wtai-is-active') ){
                $('.wtai-global-loader').removeClass('wtai-is-active');
            }

            if( $('.wtai-ai-logo').hasClass('wtai-hide') ){
                $('.wtai-ai-logo').removeClass('wtai-hide');
            }

            window.wtaStreamData = [];
            window.wtaStreamQueueData = [];
            window.wtaStreamQueueProcessing = false;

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

            // Hide title
            $('.wp-heading-inline.wtai-post-title').css('visibility', 'hidden');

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
            $('.wtai-review-check').prop('disabled', true );
            $('.wtai-review-check').closest('.wtai-review-wrapper').addClass('wtai-review-wrapper-disabled');

            // handling for extension reviews view
            $('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-comment-form').html( '' );
            $('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-label').html( '' );
            $('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite').addClass('hidden');
            $('.postbox.wtai-metabox .postbox-header').removeClass('wtai-has-status');
            $('.postbox.wtai-metabox .postbox-header').removeClass('one');
            $('.postbox.wtai-metabox .postbox-header').removeClass('wtai-two');
            
            //remove product images content
            $('.wtai-category-image-wrap').html( WTAI_OBJ.empty_category_image );
            $('.wtai-representative-product-input-items-wrap').html( '' );
            $('.wtai-representative-product-items-list').html( '' );
            $('.wtai-representative-product-empty').show();
            $('.wtai-representative-product-counter-wrap').hide();
            $('.wtai-representative-product-counter-wrap .wtai-rpc-item-count').html('0');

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
            $('.wtai-last-keyword-optimization-status-txt').val( '' );

            // Reset additional prompt.
            $('#wtai-additional-prompt-field').val('').prop('disabled', true).trigger('change');

            $('.insert-media.add_media').prop('disabled', true);

            // Template image ids.
            $('.wtai-record-featured-image-id').val('');
            $('.wtai-record-gallery-image-ids').val('');

            // Reset template id.
            $('.wtai-field-template-selection').val(0);

            // Reset top loader current status text.
            $('.wtai-top-loader-current-status-txt').html( '' );

            $('#wtai-single-generate-request-id').val('');

            $('.wtai-single-trained-ai-model-select').val(0);
            $('.wtai-single-voice-style-wrap').removeClass('wtai-single-voice-style-active-wrap');

            $(document).trigger('wtaiResetSingleVoiceStyle');
            
            // clear or hide the feedback form.
            resetFeedbackForm();

            //maybe disable generate buttons
            maybeDisableBulkButtons();

            handle_single_bulk_buttons( 'enable' );
            
            var prod_ids  = $('.wp-list-table').attr('data-ids');

            if ( prod_ids ){
                if( wtaiIsNumeric( prod_ids ) ){
                    var reindex_prod = [];
                    reindex_prod.push(prod_ids);
                    prod_ids = reindex_prod;
                } else {
                    var prod_ids = prod_ids.split(',');   
                }

                var active_prod_id = $('#wtai-edit-post-id').val();
                var type = '';
                if ( button.hasClass('wtai-button-prev')){
                    type = 'prev';
                } else {
                    type = 'next';
                }

                var currentPageNo = $('#wtaCurrentPageNumber').val();
                var index = -1;
                if( type == 'next' ){
                    if( parseInt( $('#wtaNextCategoryId').val() ) != 0 ){
                        index = $('#wtaNextCategoryId').val();
                    } 
                    else{
                        index = getGridNextItem( prod_ids, currentPageNo, active_prod_id );

                        // Retry page 1 because next items might have not been loaded yet
                        if( index == -1 ){
                            index = getGridNextItem( prod_ids, 1, active_prod_id );
                        }
                    }
                }
                else{
                    if( parseInt( $('#wtaPrevCategoryId').val() ) != 0 ){
                        index = $('#wtaPrevCategoryId').val();
                    } 
                    else{
                        index = getGridPreviousItem( prod_ids, currentPageNo, active_prod_id );

                        // Retry page 1 because next items might have not been loaded yet
                        if( index == -1 ){
                            index = getGridPreviousItem( prod_ids, 1, active_prod_id );
                        }
                    }
                }

                $('#wtaNextCategoryId').val( '0' );
                $('#wtaPrevCategoryId').val( '0' );

                if( index == -1 ){
                    return false;
                }

                var product_id_now = index;
                
                $('#normal-sortables').find('.wtai-metabox').addClass('wtai-loading-metabox');
                $('#postbox-container-2').find('.wtai-metabox').addClass('wtai-loading-metabox');
                $('#postbox-container-2').find('.wtai-metabox').addClass('wtai-disabled-click');
                $('.wtai-slide-right-text-wrapper').find('.wtai-close').addClass('wtai-pending');
                $('.wtai-slide-right-text-wrapper').find('.wtai-history').addClass('wtai-pending');
                var html = '';
                for (var i = 0; i < WTAI_OBJ.option_choices; i++) {
                    html = html+'<div class="selection dontselect"><span class="text-wrapper"><p></p></span></div>';
                }
                $('.wtai-metabox').find('.wtai-columns-1').addClass(html);
                               
                bulk_transfer_button_behavior();
                reset_elements_prev_next();

                singleDataLoadedCounter = 0;
                
                get_category_keyword_edit_data_ajax( product_id_now );

                get_category_edit_data( product_id_now, 1, 1 );
            }
        }
    }

    function getGridNextItem(arr, currentPageNumber, currentItem) {
        // Calculate the start and end indices of the current page
        const itemsPerPage = $('#wtaItemsPerPage').val();
        const startIndex = (currentPageNumber - 1) * itemsPerPage;
        const endIndex = Math.min(startIndex + itemsPerPage, arr.length);

        // Find the index of the current item within the current page
        let currentIndex = -1;
        for (let i = startIndex; i < endIndex; i++) {
            if (arr[i] === currentItem) {
                currentIndex = i;
                break;
            }
        }

        // Determine the next item within the current page
        if (currentIndex !== -1 && currentIndex + 1 < endIndex) {
            $('#wtaCurrentPageNumber').val( currentPageNumber );
            return arr[currentIndex + 1];
        } else if (currentIndex !== -1 && currentIndex + 1 >= endIndex) {
            // Check next pages if we are at the end of the current page
            for (let i = endIndex; i < arr.length; i++) {
                if (i % itemsPerPage === 0) {
                    currentPageNumber++;
                }

                $('#wtaCurrentPageNumber').val( currentPageNumber );
                return arr[i];
            }
        }

        return -1;
    }

    function getGridPreviousItem(arr, currentPageNumber, currentItem) {
        const itemsPerPage = $('#wtaItemsPerPage').val();
        const startIndex = (currentPageNumber - 1) * itemsPerPage;
        const endIndex = Math.min(startIndex + itemsPerPage, arr.length);

        // Find the index of the current item within the current page
        let currentIndex = -1;
        for (let i = startIndex; i < endIndex; i++) {
            if (arr[i] === currentItem) {
                currentIndex = i;
                break;
            }
        }

        // Determine the previous item within the current page
        if (currentIndex !== -1 && currentIndex > startIndex) {
            $('#wtaCurrentPageNumber').val( currentPageNumber );
            return arr[currentIndex - 1];
        } else if (currentIndex !== -1 && currentIndex <= startIndex) {
            // Check previous pages if we are at the start of the current page
            for (let i = startIndex - 1; i >= 0; i--) {
                if (i % itemsPerPage === itemsPerPage - 1) {
                    currentPageNumber--;
                }

                $('#wtaCurrentPageNumber').val( currentPageNumber );
                return arr[i];
            }
        }
        return -1;
    }

    function fetchPrevPageIds(){
        var maxPage = parseInt( $('#wtai-next-prev-max-page-number').val() );
        var currentPage = parseInt( $('#wtai-prev-current-page-number').val() );
        
        if( maxPage >= currentPage && currentPage > 1 ){
            var prevPage = currentPage - 1;
        
            var prevProductURL = $('.prev-page.button').attr('href');
            var newURLObj = new URL(prevProductURL);
            newURLObj.searchParams.set('paged', prevPage); 

            var modifiedURL = newURLObj.toString() + '&wtaFetchPrevIds=yes';

            $.get( modifiedURL, function( data ) {
                var listDataIDs = $(data).find('.wp-list-table').attr('data-ids');
                if( listDataIDs != '' ){
                    var currentIds = $('.wp-list-table').attr('data-ids');
                    var mergedIds = listDataIDs + ',' + currentIds;

                    $('.wp-list-table').attr('data-ids', mergedIds);

                    $('.wtai-product-pager-wrapper .wtai-button-prev').removeClass('disabled');
                    $('.wtai-product-pager-wrapper .button').parent().removeClass('wtai-page-processing');

                    $('#wtai-prev-current-page-number').val( prevPage );

                    var currentIdsArray = listDataIDs.split(',');
                    var prevItem = currentIdsArray[currentIdsArray.length - 1];
                    $('#wtaPrevCategoryId').val( prevItem );
                }
            });
        }
    }

    function fetchNextPageIds(){
        var maxPage = parseInt( $('#wtai-next-prev-max-page-number').val() );
        var currentPage = parseInt( $('#wtai-next-page-number').val() );
        
        if( maxPage > currentPage ){
            var nextPage = currentPage + 1;
        
            var nextProductURL = $('.next-page.button').attr('href');
            var newURLObj = new URL(nextProductURL);
            newURLObj.searchParams.set('paged', nextPage); 

            var modifiedURL = newURLObj.toString() + '&wtaFetchNextIds=yes';

            $.get( modifiedURL, function( data ) {
                var listDataIDs = $(data).find('.wp-list-table').attr('data-ids');
                if( listDataIDs != '' ){
                    var currentIds = $('.wp-list-table').attr('data-ids');
                    var mergedIds = currentIds + ',' + listDataIDs;

                    $('.wp-list-table').attr('data-ids', mergedIds);

                    $('.wtai-product-pager-wrapper .wtai-button-next').removeClass('disabled');
                    $('.wtai-product-pager-wrapper .button').parent().removeClass('wtai-page-processing');

                    $('#wtai-next-page-number').val( nextPage );

                    var currentIdsArray = listDataIDs.split(',');
                    var prevItem = currentIdsArray[0];
                    $('#wtaNextCategoryId').val( prevItem );
                }
            });
        }
    }

    $(document).on('blur', '#wtai-wp-field-input-otherproductdetails', function(){
        save_other_details();
    });

    $(document).on('change', '#wtai-other-product-details', function(){
        save_other_details();
    });

    function save_other_details(){
        var object = $('#wtai-wp-field-input-otherproductdetails');

        //object.prop('disabled', true );

        var enabled = 0;
        if( $('#wtai-other-product-details').is(':checked') ){
            enabled = 1;
        }

        var value = $('#wtai-wp-field-input-otherproductdetails').val();
        var wtai_nonce = get_wp_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_othercategorydetails_text',
                category_id:  $('#wtai-edit-post-id').val(),
                value: value,
                enabled: enabled,
                wtai_nonce: wtai_nonce
            },
            success: function(data) {
                if ( data.access == 1 ) {
                    //object.prop('disabled', false );
                } else {
                    if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                        $('.wtai-edit-product-line' ).find('#message').remove();
                    }
                    $('<div id="message" class="error notice wtai-notice is-dismissible"><p>'+WTAI_OBJ.access_denied+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                }
            }
        });
    }

    // Note: Common function
    $(document).on('keydown keyup change', '.wtai-char-count-parent-wrap .wtai-max-length-field', function(){
        var xval = $(this).val();
        var charLength = xval.length;

        $(this).closest('.wtai-char-count-parent-wrap').find('.wtai-char-count-wrap .wtai-char-count').html( charLength );
    });

    // Note: Common function
    window.wtaiGetLinkPreview = function() {
        var product_url = $('.wtai-permalink-wrapper > a').attr('href');
        window.open(product_url, '_blank');
    };

    /*Preview Changes*/
    $(document).on('click', '.wtai-button-preview', function(e){
        popupGenerateCompleted('hide');

        var href = $('.wtai-permalink-wrapper > a').attr('href');
        var delimeter = '?';
        if( href.indexOf('?') > -1 ){
            delimeter = '&';
        }

        var product_url = $('.wtai-permalink-wrapper > a').attr('href') + delimeter + 'wtai-preview=true';
        
        window.open(product_url, '_blank');
        e.preventDefault();
    });

    $(document).on( 'click', '.wtai-edit-product-line .wtai-select-all-checkbox', function(e) {
        if ( ! $('.wtai-checkboxes-all').is(':disabled') ) {
            $('.wtai-edit-product-line').find('.wtai-checkboxes-all').click();
        }
        e.preventDefault();
    });

    $(document).on( 'click', '.wtai-edit-product-line .wtai-checkboxes-all', function() {
        if ( $(this).is( ':checked' ) ) {
            var checked = true;
            $('.wtai-page-generate-all').removeClass('disabled');
            $('.wtai-page-generate-all').removeClass('wtai-generating');
            $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');

            show_ongoing_generation_tooltip( 'hide' );
            rewrite_button_state_behavior();
            bulk_transfer_button_behavior();
            
        } else {
            var checked = false;
            $('.wtai-page-generate-all').addClass('disabled');

            $('#publishing-action .wtai-button-interchange').addClass('disabled');
            $('.wtai-generate-wrapper .toggle').addClass('disabled');
            $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');
        }
       
        get_selectable_category_metabox_checkboxes().prop( 'checked', checked );
        enforce_disabled_seo_metaboxes();

        setTimeout(function(){
            record_preselected_field_types();

            handlingTooltipForDisableGenerateButton();
        }, 200);
    });

    $(document).on( 'click', '#postbox-container-2 .wtai-checkboxes', function() {
        var dataType = $(this).attr('data-type');

        if( get_selectable_category_metabox_checkboxes().is(':checked') ) {
            $('.wtai-page-generate-all').removeClass('disabled');
            $('.wtai-page-generate-all').removeClass('wtai-generating');
            $('#publishing-action .wtai-button-interchange').removeClass('disabled');
        } else {
            $('.wtai-page-generate-all').addClass('disabled');
            $('#publishing-action .wtai-button-interchange').addClass('disabled');
            $('#postbox-container-2 .wtai-checkboxes-all').prop('checked', false);
        }

        handle_save_button_state();
        handle_single_transfer_button_state();

        record_preselected_field_types();

        handle_generate_button_state();
        bulk_transfer_button_behavior();
    });

    var recordGeneratePreselectedAJAX = null;
    
    function record_preselected_field_types(){
        var selectedTypes = [];
        get_selectable_category_metabox_checkboxes().each(function(){
            var cb = $(this);
            var type = cb.attr('data-type');

            if( cb.is(':checked') ){
                selectedTypes.push( type );
            }
        });

        var category_id = $('#wtai-edit-post-id').val();

        rewrite_button_state_behavior();
        bulk_transfer_button_behavior();

        var wtai_nonce = get_wp_nonce();

        //mayb record selected types
        var data = {
            action           : 'wtai_record_category_preselected_types',
            selectedTypes    : selectedTypes.join(','),
            category_id      : category_id,
            wtai_nonce: wtai_nonce
        };

        if( recordGeneratePreselectedAJAX !== null ){
            recordGeneratePreselectedAJAX.abort();
        }

        recordGeneratePreselectedAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data, 
            success: function() {
                recordGeneratePreselectedAJAX = null;
                handle_edit_select_all_state();
            }
        });
    }

    function handle_edit_select_all_state(){
        update_category_select_all_checkbox_state();
    }

    function handle_save_button_state(){
        var number_of_changes_unsave = checkChanges();

        if( number_of_changes_unsave > 0 ){
            $('#save-action .wtai-bulk-button-text').removeClass('disabled');
        }
        else{
            $('#save-action .wtai-bulk-button-text').addClass('disabled');
        }
    }

    function show_ongoing_generation_tooltip( display = '' ){
        var generationType = $('input[name="wtai_cta_generate_type"]:checked').val();
        var elem = 'wtai-generating-cta-overlay-rewrite';
        if( generationType == 'rewrite' ){
            elem = 'wtai-generating-cta-overlay-generate';
        }

        if( display == 'show' ){
            $('.' + elem).tooltipster('enable');
        }
        else{
            $('.' + elem).tooltipster('disable');
        }
    }

    $(document).on( 'click', '.wtai-page-generate-all', function(e) {
        var button = $(this);
        var has_error = false;
        if( $('#message.error').length ) {
            $('#message.error').remove();
        }
        if ( button.hasClass('disabled') || button.is(':disabled') ){
            return false;
        }

        if ( button.hasClass('wtai-force-disabled') ) {
            return false;
        }

        if ( button.hasClass('wtai-force-stop') ) {
            $('.wtai-page-generate-all').removeClass('wtai-force-stop');
            return false;
        }

        $('#wtai-single-generate-request-id').val('');

        $('#wtai-restore-global-setting-completed').hide();

        singleGenerationErrorFields = [];//reset error fields

        var generationType = $('input[name="wtai_cta_generate_type"]:checked').val();

        var rewriteText = '0';
        if( 'rewrite' == generationType ){
            rewriteText = '1';
        }

        $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');

        //reset if regenareted
        if ( $('.wtai-review-check').prop('checked')) {
            $('.wtai-review-check').trigger('click');
            $('.wtai-review-check').prop('disabled', true );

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
            if( $('input.wtai-custom-tone-cb').is(':checked') && $('.wtai-custom-tone-text').val().trim() != '' ){
                hasTone = true;
            }
            else{
                if( $('input.wtai-custom-tone-cb').is(':checked') && $('.wtai-custom-tone-text').val().trim() == '' ){
                    $('.wtai-custom-tone-text').addClass('warning');
                        
                    //added 2024.03.05
                    if( !$('.wtai-tone-and-style-form-select').find('.wtai-button-label').hasClass('warning') ){
                        $('.wtai-tone-and-style-form-select').find('.wtai-button-label').addClass('warning'); 
                    }

                    has_error = true;
                } 
                if ( $('.wtai-wp-filter').find('.wtai-product-tones-wrap input:checked').length <= 0 ){
                    has_error = true;
                } else {
                    hasTone = true;
                }
            }
            
            if( $('input.wtai-custom-style-cb').is(':checked') && $('.wtai-custom-style-text').val().trim() != '' ){
                hasStyle = true;
            }
            else{
                if( $('input.wtai-custom-style-cb').is(':checked') && $('.wtai-custom-style-text').val().trim() == '' ){
                    $('.wtai-custom-style-text').addClass('warning');
                        //added 2024.03.05
                    if( !$('.wtai-tone-and-style-form-select').find('.wtai-button-label').hasClass('warning') ){
                        $('.wtai-tone-and-style-form-select').find('.wtai-button-label').addClass('warning'); 
                    }
                    has_error = true;
                }

                if ( $('.wtai-wp-filter').find('.wtai-product-styles-wrap input:checked').length <= 0 ){
                    has_error = true;
                } 
                else {
                    hasStyle = true;
                }
            }
        }

        var hasRefProd = false; // No reference product for category.
        var hasRefProdCheck = false; // No reference product for category.

        var hasAudience = true;
        if( hasRefProd ){
            has_error = false;
        }

        if ( has_error ) {
            if( voice_type == 'general' ){
                if( !hasTone && !hasRefProdCheck ) {
                    $('.wtai-tone-and-style-form-select').find('.wtai-button-label').addClass('warning'); 
                    $('.product_not_all_trigger.wtai-product-tones-wrap input[type="checkbox"]').addClass('warning');
                }

                if( !hasStyle && !hasRefProdCheck ) {
                    $('.wtai-tone-and-style-form-select').find('.wtai-button-label').addClass('warning'); 
                    $('.product_not_all_trigger.wtai-product-styles-wrap input[type="radio"]').addClass('warning');
                }

                if( !hasAudience && !hasRefProdCheck ) {
                    $('.wtai-audiences-form-select').find('.wtai-button-label').addClass('warning'); 
                    $('.product_not_all_trigger.wtai-product-audiences-wrap input[type="checkbox"]').addClass('warning');
                }
            }
            
            return false;
        }
        else{
            //remove warnings tones and styles
            $('.wtai-custom-tone-text').removeClass('warning');
            $('.wtai-custom-style-text').removeClass('warning');
            $('.wtai-tone-and-style-form-select').find('.wtai-button-label').removeClass('warning'); 
            $('.wtai-product-styles-cb').removeClass('warning');
            $('.wtai-product-wrap .selectize-input').removeClass('warning');

            ///remove warnings audience
            $('.wtai-audiences-form-select').find('.wtai-button-label').removeClass('warning'); 
            $('.wtai-product-audiences-cb').removeClass('warning');
        }

        popupGenerateCompleted('hide');
        
        var number_of_changes_unsave = checkChanges();
        if ( number_of_changes_unsave > 0 && !$(this).hasClass('wtai-proceed') ) {
            $('.wtai-page-generate-all').addClass('wtai-proceed');
            popupUnsavedGenerateAll('#wtai-product-generate-forced', 'bulk', '' );
            return false;
        }

        button.addClass('disabled');
        button.addClass('wtai-generating');
        
        $('.wtai-generate-cta-radio-wrap').addClass('wtai-generation-ongoing');
        show_ongoing_generation_tooltip( 'show' );

        $('.wtai-generate-wrapper .button-primary.toggle').addClass('disabled');

        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');
        $('.wtai-bulk-button-text').addClass('disabled');
        $('.wtai-checkboxes-all').addClass('disabled');
        $('.wtai-checkboxes-all').prop('disabled', true );

        //remove wtai-bulk-process and wtai-bulk-complete class since we made it this far
        $('.wtai-metabox').removeClass('wtai-bulk-process');
        $('.wtai-metabox').removeClass('wtai-bulk-complete');

        if ( ! button.is(':disabled') && $('.wtai-metabox.wtai-bulk-process').length  == 0 ) {
            $('#postbox-container-2').find('.selection').each(function(){
                $(this).removeClass('selected');
            });

            var category_id = $('#wtai-edit-post-id').val();

            var atts = []; // No product attributes for the category.
             
            var tones = [];
            $('.wtai-product-form-container').find('.wtai-product-tones-wrap').find('.wtai-product-tones-cb:checked').each( function(){
                tones.push( $(this).val() );
            });
            
            var audiences = [];
            $('.wtai-product-form-container').find('.wtai-product-audiences-wrap').find('.wtai-product-audiences-cb:checked').each( function(){
                audiences.push( $(this).val() );
            });

            var styles = $('.wtai-product-form-container').find('.wtai-product-styles-wrap').find('.wtai-product-styles-cb:checked').val();
            var date = new Date();
            var offset = date.getTimezoneOffset();

            var semanticKeywords = [];
            if (  $('.wtai-semantic-keywords-wrapper-list-wrapper .wtai-semantic-keyword.wtai-active').length > 0 ){
                $('.wtai-semantic-keywords-wrapper-list-wrapper .wtai-semantic-keyword.wtai-active').each( function(){
                    semanticKeywords.push( $(this).find('.wtai-keyword-name').text() );
                });   
            }

            var customAudience = '';
            if( $('.wtai-product-form-container').find('.wtai-input-text-suggested-audiance').length > 0 ){
                customAudience =  $('.wtai-product-form-container').find('.wtai-input-text-suggested-audiance').val();
            }

            var customTone = '';
            if( $('.wtai-custom-tone-text').val().trim() != '' ){
                tones = [];
                customTone = $('.wtai-custom-tone-text').val();
            }

            var customStyle = '';
            if( $('.wtai-custom-style-text').val().trim() != '' ){
                styles = '';
                customStyle = $('.wtai-custom-style-text').val();
            }

            if( rewriteText == 1 ) {
                $('#wtai-product-generate-completed .wtai-loading-header-details > span').html(WTAI_OBJ.rewriteCompleteTextPopup);
            } else {
                $('#wtai-product-generate-completed .wtai-loading-header-details > span').html(WTAI_OBJ.generateCompleteTextPopup);
            }

            var referenceProductID = ''; // No reference product for the category.

            if( ! referenceProductID ){
                $('.wtai-generate-wrapper .button-primary.toggle').addClass('wtai-generating');
            }

            var includeFeaturedImage = 0;
            if( $('.wtai-category-image-selection-cb-wrap #wtai-category-image-selection-cb').is(':checked') && 
                $('#postbox-container-2 .wtai-metabox .wtai-checkboxes:checked').length > 0 ){
                includeFeaturedImage = 1;
            }

            var altimages = []; // No alt images for the category but we are supplying the representative products image ID here if there is any.

            var representative_product_ids = [];
            var representative_product_with_image_ids = [];
            if (  $('.wtai-representative-product-items-list .wtai-representative-product-item').length > 0 ){
                $('.wtai-representative-product-items-list .wtai-representative-product-item').each( function(){
                    representative_product_ids.push( $(this).attr('data-product-id') );

                    if( $(this).hasClass('wtai-has-featured-image') ){
                        representative_product_with_image_ids.push( $(this).attr('data-product-id') );
                    }
                });   
            }

            //get keyword analysis views count
            var keywordAnalysisViewsCount = $('.wtai-keyword-analysis-view').val();

            var fieldsToProcessSequence = ['page_title', 'page_description', 'category_description', 'open_graph'];
            var fieldsToProcess = [];
            var fieldsToProcessSelected = [];
            var fieldTemplateIds = [];

            $('#postbox-container-2').find('.wtai-metabox').each(
                function(){
                    var data_object = $(this);

                    data_object.find('.insert-media.add_media').prop('disabled', true);

                    if ( $(this).find('.postbox-header').find('.wtai-checkboxes').is( ':checked' ) && $(this).hasClass('wtai-disabled-seo-field') == false ) {
                        var processFieldGeneration = true;
                        if( rewriteText == 1 ) {
                            var currentValue = data_object.find('.wtai-current-value .wtai-text-message').text();
                            if( currentValue.trim() == '' ){
                                processFieldGeneration = false;
                            }
                        }

                        if( processFieldGeneration ){
                            data_object.addClass('wtai-disabled-click'); //start of disable click
                            data_object.addClass('wtai-bulk-process');
                            data_object.addClass('wtai-metabox-update');

                            data_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                            data_object.find('.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');

                            updateToolTipForTransferSingleButton( 1 );

                            var type = data_object.data('type');
                            var id = data_object.find('textarea:not(.wtai-generate-feedback-popup-textarea)').attr('id');
                            data_object.find('.wtai-checkboxes').prop('disabled', true );
                            
                            clearEditor(id, type);

                            removeHighlightkeywordsByField( id );

                            fieldsToProcessSelected.push( type );

                            data_object.find('.wtai-generate-disable-overlay-wrap').removeClass('wtai-shown');

                            var template_type_id = type;
                            if( template_type_id === 'page_title' ){
                                template_type_id = 'category_page_title';
                            }

                            if( $('.wtai-field-template-selection-' + template_type_id ).length > 0 ){
                                fieldTemplateIds.push( { id: $('.wtai-field-template-selection-' + template_type_id ).val(), type: type } );
                            }
                        }                        
                    }
                }
            );   

            // Get keyword optimization settings if it is enabled.
            var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;
            var is_doing_keyword_analysis = parseInt( button.attr('data-is-doing-keyword-analysis') );

            if ( isNaN( is_doing_keyword_analysis ) ){
                is_doing_keyword_analysis = 0;
            }

            var ko_keywords = [];
            // Get search intents.
            var ko_intents = [];
            var ko_image_id = 0;
            var keywords = [];
            var use_ko_in_generation = 0;
            var generate_only = 0;
            if( auto_generate_after_ko == 1 && is_doing_keyword_analysis == 1 ){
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
                $('.wtai-keyword-optimization-keyword-items-list-wrap .wtai-keyword-optimization-keyword-item').each(function(){
                    optimizingKeywords.push($(this).find('.wtai-keyword-optimization-keyword-item-text').text().trim());
                });

                if( optimizingKeywords.length > 0 ){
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

            //console.log('generate_only > ', generate_only);
            
            var has_image_analysis = false;
            if ( includeFeaturedImage == 1 || representative_product_with_image_ids.length > 0 ){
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

            //console.log('hasTemplateFieldWithImage', hasTemplateFieldWithImage);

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

            $('.wtai-generate-textarea-wrap').addClass('wtai-disable-scroll');

            $('.wtai-wp-filter').addClass('wtai-filter-loading');

            var need_image_processing = 'no';
            if( ( includeFeaturedImage == 1 || representative_product_with_image_ids.length > 0 || template_image_ids.length > 0 ) ){
                need_image_processing = 'yes';
            }

            if( ( includeFeaturedImage == 1 || representative_product_with_image_ids.length > 0 || template_image_ids.length > 0 ) && button.hasClass('wtai-pre-process-image-done') == false ){

                if( auto_generate_after_ko == 1 && is_doing_keyword_analysis == 1 ){
                } else {
                    if( generate_only == 1 ){
                        var loaderEstimatedTime = $('#wtai-loader-estimated-time');
                        var preprocessImageLoader = $('#wtai-preprocess-image-loader');

                        // Check if both elements exist
                        preprocessImageLoader.show();
                    } else {
                        displayImageLoaderProgressBar( true, WTAI_OBJ.preparingImagesLabel, true, 2, 'initial' );
                    }                    
                }

                //added 2024.03.05
                //$('#wpcontent').addClass('preprocess-image');
                
                //split the images into batches of 10
                var altImagesBatches = [];
                var aibatchid = 0;
                var aictr = 0;
                altImagesBatches[ aibatchid ] = [];

                var image_ids_to_process = representative_product_with_image_ids;

                if( template_image_ids.length > 0 ){
                    image_ids_to_process = image_ids_to_process.concat( template_image_ids );
                }

                $.each(image_ids_to_process, function( index, alt_image_id ) {
                    if( aictr == 10 ){
                        aictr = 0;
                        aibatchid++;

                        altImagesBatches[ aibatchid ] = [];
                    }

                    //console.log("batch counter " + aictr + " >> " + aibatchid);

                    altImagesBatches[ aibatchid ][ aictr ] = alt_image_id;

                    aictr++;
                });

                //console.log('image_ids_to_process > ', image_ids_to_process);

                // counter goes here
                window.currentAltImageBatch = 0;
                window.maxAltImageBatchNo = aibatchid;
                window.altImageForUpload = image_ids_to_process;
                window.altImageSuccessForUpload = [];
                window.altImageBatchForUpload = altImagesBatches;
                window.altImageIdsError = [];

                //added 2024.03.05
                $('#wpcontent').addClass('preprocess-image');

                // Pre process images first.
                process_image_upload_single( category_id, altImagesBatches[0], 1, generate_only, 1, template_image_ids );

                $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
                $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
                $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');

                return;
            }            

            $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
            $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
            $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');
            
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

            //console.log('is doing keyword analysis: ', is_doing_keyword_analysis);
            //console.log('auto_generate_after_ko: ', auto_generate_after_ko);

            var maxProgressBarCount = 2;
            if( auto_generate_after_ko == 1 && is_doing_keyword_analysis == 1 ){
                maxProgressBarCount = $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-max-progress');
                displayImageLoaderProgressBar( true, WTAI_OBJ.preparingKOText, true, maxProgressBarCount );
            } else {
                if( has_image_analysis && generate_only == 0 ){
                    displayImageLoaderProgressBar( true, WTAI_OBJ.generatingTextLabel, true, 2 );
                }
            }

            $(document).trigger('wtai_keyword_analysis_disable_actions');

            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');

            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').removeClass('wtai-generating');

            $.each(fieldsToProcessSequence, 
                function( index, fieldSequence ) {
                    if( fieldsToProcessSelected.includes( fieldSequence ) ){
                        fieldsToProcess.push(fieldSequence);
                    }
                }
            );

            var hasProductGenerationError = false;

            var creditCountNeeded = $('.wtai-generate-wrapper .wtai-page-generate-all .wtai-credvalue').text();
            if( rewriteText == 1 ) {
                creditCountNeeded = $('.wtai-generate-wrapper .wtai-btn-rewrite-generate .wtai-credvalue').text();
            }

            var otherproductdetails = '';
            if( $('#wtai-woocommerce-product-attributes #wtai-other-product-details').is(':checked') ){
                otherproductdetails = $('#wtai-woocommerce-product-attributes #wtai-wp-field-input-otherproductdetails').val();
            }

            var additional_prompt = '';
            if ( $('#wtai-additional-prompt-field').length > 0 && $('#wtai-additional-prompt-field').val() != '' ) {
                additional_prompt = $('#wtai-additional-prompt-field').val();
            }

            var product_research_enabled = 'no';
            if( $('#wtai-product-research-enabled-single').is(':checked') && representative_product_ids.length > 0 ){
                product_research_enabled = 'yes';
            }

            handle_single_bulk_buttons( 'disable' );

            var is_template_enabled = 0;        

            if ( $('#postbox-container-2').find('.wtai-bulk-process').length ) {
                //set data and other details per field
                if ( $('#postbox-container-2').find('.wtai-bulk-process').length ){
                    var queueAPI = 1; //set all fields to queue and not just product excerpt and product description
                    
                    var successful_image_for_upload = [];
                    var error_image_for_upload = [];
                    if( representative_product_with_image_ids.length > 0 || template_image_ids.length > 0 ){
                        if( window.altImageSuccessForUpload.length != null ){
                            successful_image_for_upload = window.altImageSuccessForUpload;
                            error_image_for_upload = window.altImageIdsError;
                        }
                    } else {
                        error_image_for_upload = window.altImageIdsError;
                    }

                    $('#wtai-single-generate-request-id').val( category_id );

                    var wtai_nonce = get_wp_nonce();

                    var data = {
                        action                     : 'wtai_generate_category_text',
                        category_id                : category_id,
                        browsertime                : offset,
                        attr_fields                : atts.join(','),
                        tones                      : tones.join(','),
                        audiences                  : audiences.join(','),
                        styles                     : styles,
                        otherproductdetails        : otherproductdetails,
                        options                    : WTAI_OBJ.option_choices,
                        fields                     : fieldsToProcess.join(','), 
                        save_generated             : 1,
                        customAudience             : customAudience,
                        semanticKeywords           : semanticKeywords.join(','),
                        keywords                   : keywords.join(','),
                        queueAPI                   : queueAPI,
                        customTone                 : customTone,
                        customStyle                : customStyle,
                        rewriteText                : rewriteText,
                        referenceProductID         : referenceProductID,
                        keywordAnalysisViewsCount  : keywordAnalysisViewsCount,
                        creditCountNeeded          : creditCountNeeded,
                        doingBulkGeneration        : '0',
                        includeFeaturedImage       : includeFeaturedImage,
                        altimages                  : '',
                        altimageserror             : '',
                        representative_product_ids : representative_product_ids.join(','),
                        wtai_nonce                 : wtai_nonce,
                        auto_generate_after_ko     : auto_generate_after_ko,
                        use_ko_in_generation       : use_ko_in_generation,
                        is_doing_keyword_analysis  : is_doing_keyword_analysis,
                        generate_only              : generate_only,
                        ko_keywords                : ko_keywords.join(','),
                        ko_intents                 : ko_intents.join(','),
                        additional_prompt          : additional_prompt,
                        product_research_enabled   : product_research_enabled,
                        templateIds: fieldTemplateIds,
                        needImageProcessing: need_image_processing,
                        training_model_id: training_model_id,
                        template_image_ids: template_image_ids.join(','),
                    };
                    
                    if( fieldsToProcess.length > 0 ){                        
                        $.each(fieldsToProcess, 
                            function( key_bulk, fieldType ){
                            
                            var meta_object = $('.wtai-metabox-' + fieldType);
                            var type = meta_object.data('type');

                            $('#wtai-product-details-'+type).find('.wtai-generate-textarea-wrap .mce-edit-area').removeClass('generated');

                            if ( meta_object.find('#'+type+'_length_min').length > 0 ){
                                data[type+'_length_min'] = meta_object.find('#'+type+'_length_min').val();
                            }
                            if ( meta_object.find('#'+type+'_length_max').length > 0 ){
                                data[type+'_length_max'] = meta_object.find('#'+type+'_length_max').val();
                            }

                            if( window.WTAStreamConnected ){
                                var elemId = '';
                                if ( meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0 ){
                                    elemId = meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                } else if ( meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0 ){
                                    elemId = meta_object.find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                }

                                var streamData = {
                                    data : data,
                                    elem : $('#' + elemId),
                                    elemId : elemId,
                                    textIndex : 0,
                                    doingBulkGenerate : true,
                                    type : type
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
                        success: function(data) {
                            $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                            $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                            $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');
                            
                            $('.wtai-page-generate-all').attr('data-template-image-check', '');
                            $('.wtai-page-generate-all').attr('data-template-has-image', '');

                            var is_premium = data.is_premium;
                            is_template_enabled = parseInt( data.is_template_enabled );

                            if (data.available_credit_label != '') {
                                $('.wtai-credit-available-wrap .wtai-credit-available').html(data.available_credit_label);
                            }

                            if( data.access ){
                                if ( data.message ){
                                    if ( data.message == 'expire_token' ){
                                        if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                                            $('.wtai-edit-product-line' ).find('#message').remove();
                                        }

                                        //display general error message during generation
                                        $('<div id="message" class="wtai-generation-error error notice wtai-notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                                    }
                                    else{
                                        if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                                            $('.wtai-edit-product-line' ).find('#message').remove();
                                        }

                                        //display general error message during generation
                                        $('<div id="message" class="wtai-generation-error error notice wtai-notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                                        
                                        $('.wtai-metabox.wtai-bulk-process').each(function(){
                                            if( $(this).hasClass('wtai-bulk-complete') ){
                                            }
                                            else{
                                                $(this).addClass('wtai-loading-metabox');
                                            }
                                        });

                                        $.each(fieldsToProcess, function( key_bulk, type ){
                                            var meta_object = $('.wtai-metabox-' + type);

                                            $('#wtai-product-details-'+type).removeClass('wtai-disabled-click');

                                            if ( $('#wtai-product-details-'+type).hasClass('wtai-metabox-update') ){
                                                $('#wtai-product-details-'+type).removeClass('wtai-metabox-update');
                                            }

                                            $('.wtai-metabox-' + type).addClass('wtai-loading-metabox');
                                            
                                            $('.wtai-metabox-' + type).removeClass('wtai-bulk-process');
                                            $('.wtai-metabox-' + type).removeClass('wtai-bulk-complete');

                                            if( window.WTAStreamConnected ){
                                                window.wtaStreamData[type] = [];
                                            }

                                            fetchFreshTextFromAPI( category_id, type, true );

                                            //meta_object.addClass('wtai-bulk-complete');
                                            meta_object.removeClass('wtai-disabled-click');
                                            meta_object.find('.wtai-checkboxes').prop('disabled', false);
                                        });
                                        enforce_disabled_seo_metaboxes();

                                        $('#wtai-preprocess-image-loader').hide();

                                        maybeDisableBulkButtons();
                                    }

                                    $('.wtai-wp-filter #wtai-checkboxes-all').removeClass('disabled');
                                    $('.wtai-wp-filter #wtai-checkboxes-all').prop('disabled', false);

                                    hasProductGenerationError = true;

                                    button.removeClass('disabled');
                                    button.removeClass('wtai-proceed');

                                    $('.wtai-page-generate-all').attr('data-rewrite', '0');

                                    if( ! hasRefProd ){
                                        $('.wtai-generate-wrapper .button-primary.toggle').removeClass('disabled');
                                    }

                                    $('.wtai-generate-wrapper .button-primary.toggle').removeClass('wtai-generating');

                                    $('.wtai-collapse-expand-wrapper .wtai-checkboxes-all').removeClass('disabled');
                                    $('.wtai-collapse-expand-wrapper .wtai-checkboxes-all').prop('disabled', false );

                                    $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');
                                    show_ongoing_generation_tooltip( 'hide' );

                                    handle_single_product_edit_state( is_premium );
                                    handle_density_premium_state( is_premium );

                                    $('.wtai-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');

                                    $('.wtai-global-loader').removeClass('wtai-is-active');
                                    $('.wtai-ai-logo').removeClass('wtai-hide');

                                    $(document).trigger('wtai_after_keyword_analysis_generate_has_error');

                                    // Hadnling of keyword analysis UX.
                                    $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step1').show();
                                    $('.wtai-keyword-optimization-keyword-content-wrap .wtai-ko-step2').hide();

                                    $('.wtai-keyword-analysis-options-wrap').removeClass('wtai-ko-step2-active');
                                    $('.wtai-keyword-analysis-options-wrap').addClass('wtai-ko-step1-active');

                                    $('.wtai-keyword-optimization-keyword-items-list-wrap').html('');

                                    $(document).trigger('wtai_keyword_analysis_enable_actions');

                                    $('.wtai-top-loader-current-status-txt').html( '' );

                                    $('.wtai-wp-filter').removeClass('wtai-filter-loading');
                                } 
                                else{
                                    if( data.results ){
                                        if( data.results.requestId ){
                                            $('#wtai-single-generate-request-id').val( data.results.requestId );
                                        }

                                        $.each(fieldsToProcess, function( key_bulk, type ){
                                            if( window.WTAStreamConnected ){
                                                window.wtaStreamQueueProcessing = true;
                                            }
                                            else{
                                                //do fallback if singalr not present
                                                //process_queue_generate( data.results.requestId, category_id, type );
                                            }
                                        });

                                        if( altimages.length > 0 ){
                                            if( window.WTAStreamConnected ){
                                                window.wtaStreamQueueProcessing = true;
                                            }
                                        }

                                        maybeDisableBulkButtons();

                                        $('.wtai-product-generate-completed-popup .wtai-notif-error-altimage-fields').html( '' );
                                        if( data.error_alt_image_message != '' ){
                                            $('.wtai-product-generate-completed-popup .wtai-notif-error-altimage-fields').html( data.error_alt_image_message );
                                        }
                                    }
                                }

                                handle_single_product_edit_state( is_premium );
                                handle_density_premium_state( is_premium );
                            } 
                            else {
                                if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                                    $('.wtai-edit-product-line' ).find('#message').remove();
                                }

                                //display general error message during generation
                                $('<div id="message" class="wtai-generation-error error notice wtai-notice is-dismissible"><p>'+WTAI_OBJ.access_denied+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );

                                $('.wtai-global-loader').removeClass('wtai-is-active');
                                $('.wtai-ai-logo').removeClass('wtai-hide');

                                $('.wtai-top-loader-current-status-txt').html( '' );
                                $(document).trigger('wtai_keyword_analysis_enable_actions');
                                
                                $('.wtai-wp-filter').removeClass('wtai-filter-loading');
                            }

                            $('.wtai-page-generate-all').removeClass('wtai-pre-process-image-done');

                            singleGenerateAJAX = null;
                        }
                    }, 3, 1000);
                }
            }
        }
        e.preventDefault();
    });

    // trigger popupGenerateCompleted
    $(document).on('wtai_popup_generate_completed', function(e, args){
        e.stopImmediatePropagation();

        var status = args.status;
        var errorData = args.errorData;

        popupGenerateCompleted( status, errorData );
    });

    function popupGenerateCompleted(status, errorData = []){
        if( $('.wtai-metabox .postbox-header .wtai-checkboxes:checked').length > 0 ){        
            if( $('.wtai-page-generate-all').hasClass('wtai-generating') ){
                $('.wtai-page-generate-all').removeClass('wtai-generating');
            }

            if( $('.wtai-page-generate-all').hasClass('disabled') ){
                $('.wtai-page-generate-all').removeClass('disabled');
            }
        }

        $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');
        show_ongoing_generation_tooltip( 'hide' );

        var all_errors_shown = false;
        var last_error = '';
        if( errorData.length > 0 && $('.wtai-metabox .wtai-checkboxes:checked').length && errorData.length == $('.wtai-metabox .wtai-checkboxes:checked').length ){
            
            all_errors_shown = true;
            last_error = errorData[errorData.length - 1].message;
        }

        $('.wtai-product-generate-completed-popup').removeClass('has-alt-text-error');
        $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap').removeClass('wtai-shown');
        $('.wtai-product-generate-completed-popup .wtai-notif-error-altimage-fields').removeClass('wtai-shown');
        $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap .wtai-notif-error-text-fields .wtai-notif-error-text-field' ).removeClass('wtai-shown');

        $('.wtai-loader-generate #wtai-preprocess-image-loader').remove();
        $('#wtai-preprocess-image-loader, .wtai-preprocess-image-loader').hide();
        if (  status == 'show' ) {
            
            if( ( window.altImageIdsError && window.altImageIdsError.length > 0 ) ||
                $('.wtai-notif-error-altimage-fields .wtai-error-thumbnail-item .wtai-error-thumbnail').length > 0 ){
                    if( $('.wtai-page-generate-all').hasClass('wtai-do-not-show-image-invalid-popup') == false ) {
                        errorData.push( { type : 'alt_text', message : '' } );
                        
                        $('.wtai-product-generate-completed-popup').addClass('has-alt-text-error');
                        $('.wtai-product-generate-completed-popup .wtai-notif-error-altimage-fields').addClass('wtai-shown');
                    }
            }

            if( errorData.length > 0 ){
                var error_type = '';
                $.each(errorData, 
                    function( index, errorObj ) {
                        error_type = errorObj.type;

                        $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap .wtai-notif-error-text-fields .wtai-notif-error-text-field-' + errorObj.type).addClass('wtai-shown');
                    }
                );

                if( error_type == 'alt_text' && errorData.length == 1 ){
                    $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap .wtai-notif-error-headline').hide();
                } else {
                    $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap .wtai-notif-error-headline').show();
                }

                $('.wtai-product-generate-completed-popup .wtai-notif-error-wrap').addClass('wtai-shown');
            }

            
            if( $('#wtai-loader-estimated-time').is(':visible') ) {
                $('#wtai-product-generate-completed-bulk').show();
            } 
            else {
                $('#wtai-product-generate-completed').show();
            }

            $('.wtai-global-loader').removeClass('wtai-is-active');
            $('.wtai-ai-logo').removeClass('wtai-hide');
       
           bulk_transfer_button_behavior();
           reset_image_alt_local_data();

           $('.wtai-top-loader-current-status-txt').html( '' );

           singleGenerationErrorFields = [];

            $('.wtai-wp-filter').removeClass('wtai-filter-loading');
        } else {
            if( $('#wtai-loader-estimated-time').is(':visible') ) {
                $('#wtai-product-generate-completed-bulk').hide();
            } else {
                $('#wtai-product-generate-completed').hide();
            }
        }         
        
        // Clear intervals and reset variables.
        $('#wtai-single-generate-request-id').val('');

        $('.insert-media.add_media').prop('disabled', false);

        // Make sure the close button and prev/next is enabled.
        $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');

        $('.wtai-generate-textarea-wrap').removeClass('wtai-disable-scroll');
    }

    function reset_image_alt_local_data(){
        window.currentAltImageBatch = 0;
        window.maxAltImageBatchNo = 0;
        window.altImageForUpload = [];
        window.altImageSuccessForUpload = [];
        window.altImageBatchForUpload = [];
        window.altImageIdsError = [];
    }

    function popupUnsavedGenerateAll(parentdiv, submittype, type){
        if (  type ){
            $(parentdiv).find('.wtai-product-generate-proceed').attr('data-type', type);
        }
        
        $(parentdiv).find('.wtai-product-generate-proceed').attr('data-submittype', submittype);
        if ( ! $(parentdiv).is(':visible') ) {
            $('#wpbody-content').addClass('wtai-overlay-div-2');
            $(parentdiv).show();
        }
    }

    function clearEditor(id, type) {
        tinymce.get(id).setContent('<span class="typing-cursor">&nbsp;</span>');
        
        if ( $('#wtai-product-details-'+type ).find('.wtai-generate-value-wrapper').find('.wtai-text-count-details').length > 0 ) {
            $('#wtai-product-details-'+type ).find('.wtai-generate-value-wrapper').find('.wtai-text-count-details').remove();
        }

        var text_html = '';
        switch( type ){
            case 'category_description':                
                text_html = '<span class="wtai-text-count-details"><span class="wtai-char-counting"><span class="word-count">'+WTAI_OBJ.words.replace('%words%', 0)+'</span></span>';
                break;
            default:
                text_html = '<span class="wtai-text-count-details"><span class="wtai-char-counting"><span class="wtai-char-count">'+WTAI_OBJ.char.replace('%char%', 0)+'</span> | <span class="word-count">'+WTAI_OBJ.words.replace('%words%', 0)+'</span></span></span>';
                break;
        }
        $('#wtai-product-details-'+type ).find('.wtai-generate-value-wrapper').find('.wtai-api-data-'+type).after(text_html);

        //clear highlight
        removeHighlightkeywordsByField( id );
    }

    function removeHighlightkeywordsByField(id) {
        var editor = tinymce.get(id);
        if (editor) {
            clearHighlightOverlay(id);
        }       
    }

    function isDoingKOAnalysis(){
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
    function process_image_upload_single( category_id, altimages, includeFeaturedImage, generate_only, batch_no = 1, template_image_ids ){
        var wtai_nonce = get_wp_nonce();

        var date = new Date();
        var offset = date.getTimezoneOffset(); 
        var button = $('.wtai-page-generate-all');

        //console.log("ALT IMAGE UPLOAD: BATCH#: " + window.currentAltImageBatch + " > " + window.maxAltImageBatchNo + " CATEGORY ID: " + category_id + " ALT IMAGES: " + altimages.join(',') + " INCLUDE FEATURED IMAGE: " + includeFeaturedImage + " TIMEZONE OFFSET: " + offset );
        //console.log("error " + window.altImageIdsError );

        var has_normal_field_type = 0;
        if( $('#postbox-container-2 .postbox.wtai-metabox .wtai-checkboxes:checked').length > 0 ){
            has_normal_field_type = 1;
        }

        // Hide KO image related buttons.
        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ko').hide();
        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ko-cancel').hide();

        $('.wtai-keyword-optimization-start-analysis-btn').attr('data-force-ko-analysis', '0');

        var is_doing_ko = isDoingKOAnalysis();

        if( generate_only == 1 ){
            is_doing_ko = 0;
        }

        altimages = altimages.filter(function(item) {
            return item !== null && item !== undefined && item !== '' && typeof item !== 'object' && item !== '[object Object]';
        });

        if( is_doing_ko == 1 ){
            $('.wtai-single-edit-progress-bar-wrap').attr('data-is-doing-ko-image-processing', '1');
            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').html(WTAI_KEYWORD_OBJ.preparingImagesKOOnlyLabel);
        } else {
            $('.wtai-single-edit-progress-bar-wrap').attr('data-is-doing-ko-image-processing', '');
            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').html(WTAI_OBJ.preparingImagesLabel);
        }

        if( batch_no == 1 ){
            var image_length = altimages.length;
            if( image_length <= 0 ){
                image_length = 1;
            }

            if( is_doing_ko == 1 || $('#wtai-category-image-selection-cb:checked').length > 0 ){
                if( $('.wtai-representative-product-items-list .wtai-representative-product-item').length > 0 && template_image_ids.length <= 0 ){
                    image_length += 1; // Add 1 for the keyword analysis image or the image selection checkbox.
                }                
            }
            
            set_image_processing_counter( 0, image_length );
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
            $('#wtai-preprocess-image-loader').attr('data-post-ids', category_id);
            $('#wtai-preprocess-image-loader').attr('data-bulk-modal-type', '');
            $('#wtai-preprocess-image-loader').attr('data-include-featured-image', includeFeaturedImage);
            $('#wtai-preprocess-image-loader').attr('data-is-doing-ko-analysis', 0);
            $('#wtai-preprocess-image-loader').attr('data-generate-only', generate_only);
            $('#wtai-preprocess-image-loader').attr('data-max-batch-no', 0);
            $('#wtai-preprocess-image-loader').attr('data-type', 'single');

            if( is_doing_ko == 1 ){
                $('.wtai-single-edit-progress-bar-wrap').attr('data-altimages', altimages.join(','));
                $('.wtai-single-edit-progress-bar-wrap').attr('data-post-ids', category_id);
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
        if( $('#wtai-category-image-selection-cb').length > 0 ){
            is_images_checked = $('#wtai-category-image-selection-cb').is(':checked') ? 1 : 0;
        }

        // Add processing in bulk transfer button.
        $('.wtai-bulk-button-transfer-text').addClass('wtai-disabled-during-generation');

        // pre process images first
        var date        = new Date();
        var offset      = date.getTimezoneOffset(); 
        processImageSingleAJAX = ajaxWithRetrySingleEdit({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_preprocess_category_images',
                category_id: category_id,
                browsertime: offset,
                product_ids: altimages.join(','),
                includeFeaturedImage: includeFeaturedImage,
                wtai_nonce: wtai_nonce,
                has_normal_field_type: has_normal_field_type,
                isDoingKOAnalysis: is_doing_ko,
                batch_no: batch_no,
                upload_type: 'single',
                isImagesChecked: is_images_checked,
            },
            success: function(data) {
                var do_not_show_image_invalid_popup = data.do_not_show_image_invalid_popup;

                if( is_doing_ko == 1 ){
                    $('.wtai-single-edit-progress-bar-wrap').attr('data-is-doing-ko-image-processing', '');
                }

                set_image_processing_counter( data.image_ids_to_process.length, data.image_ids_to_process.length );

                var next_batch_no = parseInt( batch_no ) + 1;
                var maxBatcheCount = parseInt( data.total_batches );

                $('#wtai-preprocess-image-loader').attr('data-max-batch-no', maxBatcheCount);

                //check if queue batches already finished
                if( next_batch_no <= maxBatcheCount ){
                    var nextBatchNo = window.currentAltImageBatch + 1;
                    var nextAltimages = window.altImageBatchForUpload[ nextBatchNo ];

                    window.currentAltImageBatch = nextBatchNo;
                    process_image_upload_single( category_id, nextAltimages, 1, generate_only );
                }     
                else{        
                    var canProceed = true;
                    $('.wtai-image-invalid-popup-text-wrapper .wtai-do-not-show-image-invalid-popup-label').show();

                    if( data.alt_image_error_ids.length > 0){
                        $('.wtai-global-loader').removeClass('wtai-is-active');
                        $('.wtai-ai-logo').removeClass('wtai-hide');

                        $('#wtai-confirmation-proceed-image-loader .wtai-error-message-container').html( data.error_message );

                        if( data.success_ids.length <= 0 && has_normal_field_type == 0 ){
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
                        else{
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process').show();
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-cancel').show();
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ok-cancel').hide();
                        }

                        $.each(data.alt_image_error_ids,
                            function( index, alt_image_id ) {
                                $('.wtai-image-alt-metabox-' + alt_image_id).addClass('wtai-error-upload');
                            }
                        );

                        $('#wtai-preprocess-image-loader').hide();

                        $('.wtai-single-edit-progress-bar-wrap').hide();

                        if( do_not_show_image_invalid_popup == '1' && canProceed == true ){
                            $('#postbox-container-2 .wtai-checkboxes-alt').prop('disabled', false);

                            $('#wtai-confirmation-proceed-image-loader .wtai-error-message-container').html( '' );
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process').show();
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-cancel').show();
                            $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ok-cancel').hide();
                            $('#wtai-confirmation-proceed-image-loader').hide();

                            if( isSingleEditOpen() ){
                                $('.wtai-global-loader').addClass('wtai-is-active');
                                $('.wtai-ai-logo').addClass('wtai-hide');
                            }

                            button.addClass('wtai-pre-process-image-done');
                            button.removeClass('disabled');
                            button.removeClass('wtai-generating');
                            button.removeClass('wtai-force-disabled');
                            button.trigger('click'); //lets retrigger the click since all is well
                        } else {
                            //mcr 2024.03.06
                            var loaderEstimatedTime = $('#wtai-loader-estimated-time');
                            var confirmationProceedImageLoader = $('#wtai-confirmation-proceed-image-loader');
                        
                            // Check if both elements exist
                            if (confirmationProceedImageLoader.length > 0) {
                                confirmationProceedImageLoader.show();
                            }
                        }
                    }
                    else{
                        $('#postbox-container-2 .wtai-checkboxes-alt').prop('disabled', false);

                        $('#wtai-confirmation-proceed-image-loader .wtai-error-message-container').html( '' );
                        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process').show();
                        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-cancel').show();
                        $('#wtai-confirmation-proceed-image-loader .wtai-loading-actions-container .wtai-action-bulk-image-process-ok-cancel').hide();
                        $('#wtai-confirmation-proceed-image-loader').hide();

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
            }
        }, 3, 1000);

        // Add the request to the array
        imageProcessAjaxArray.push(processImageSingleAJAX);
    }

    $(document).on('wtaGenerateTextStart', function(e, eventInfo){
        e.stopImmediatePropagation();

        var elemId = eventInfo.elemId;

        tinymce.get(elemId).setContent('<span class="typing-cursor"></span>');
    });

    $(document).on('wtaGenerateTextProcessing', function(e, eventInfo){
        e.stopImmediatePropagation();

        var elemId = eventInfo.elemId;
        var type = eventInfo.type;
        var textIndex = eventInfo.textIndex + 1;
        eventInfo.textIndex = textIndex;

        window.wtaStreamData[type] = eventInfo;

        if( $('.wtai-global-loader').hasClass('wtai-is-active') == false ){
            $('.wtai-global-loader').addClass('wtai-is-active');
        }

        if( $('.wtai-ai-logo').hasClass('wtai-hide') == false ){
            $('.wtai-ai-logo').addClass('wtai-hide');
        }

        typeCountMessage(type, tinymce.get(elemId).getContent({format: 'text'}) );
    });

    $(document).on('wtaSingleRefreshKOSingleText', function(e, eventInfo){
        e.stopImmediatePropagation();

        var recordId = eventInfo.recordId;
        var recordType = eventInfo.recordType;        

        if( $('#wtai-edit-post-id').length > 0 && recordId == $('#wtai-edit-post-id').val() && recordType == $('#wtai-record-type').val() ){
            $('#postbox-container-2 .postbox.wtai-metabox').addClass('wtai-loading-metabox');

            //console.log('refresh grid text ' + recordId + ' > ' + recordType);
            fetchFreshTextFromAPI( recordId, '', true, 1, 0, 1, 1 );
        }
    });

    $(document).on('wtaSingleGenerateStatusUpdate', function(e, eventInfo){
        e.stopImmediatePropagation();

        var messageEntry = eventInfo.messageEntry;

        var status = messageEntry.encodedMsg.status;
        var recordId = messageEntry.encodedMsg.recordId;
        var doingBulkGenerate = eventInfo.doingBulkGenerate;
        var elemId = eventInfo.elemId;

        if( $('#wtai-edit-post-id').length > 0 && 
            recordId ){
            var type = eventInfo.type;
            var post_id = $('#wtai-edit-post-id').val();
            
            if( recordId == post_id ){
                if( doingBulkGenerate ){
                    $('#' + elemId).closest('.wtai-bulk-process').addClass('wtai-bulk-complete');
                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-checkboxes').prop('disabled', false);
                }

                var content = tinymce.get(elemId).getContent();
                if( $(content).find('.typing-cursor').length ){
                    content = content.replace(/\s*<span class="typing-cursor">.*<\/span>/g, '');
                    tinymce.get(elemId).setContent( content );
                }

                updateHiddentext(elemId);

                //fetchFreshTextFromAPI( post_id, type, true, 1, 0, 1, 1 );

                maybeDisableBulkButtons();

                //reset streamdata obj
                window.wtaStreamData[type] = [];

                $('.wtai-generate-wrapper .toggle').removeClass('disabled');

                if( status == 'Failed' ){
                    singleGenerationErrorFields.push( 
                        {
                            type : type,
                            message : messageEntry.encodedMsg.error
                        } 
                    );

                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-transferred-status-label').hide();
                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-single-transfer-btn').removeClass('wtai-has-data-to-transfer');
                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-generated-status-label').text(WTAI_OBJ.notGeneratedStatusText);
                }
                else{
                    $('#' + elemId).closest('.wtai-bulk-process').find('.wtai-generated-status-label').text(WTAI_OBJ.generatedStatusText);
                }
            }
        }   
    });

    function fetchFreshTextFromAPI( category_id, type = '', reloadstats = false, clearQueue = 0, bulk = 0, bulkRemoveDisable = 1, refresh_credits = 0, displayCompletedPopup = false, is_failed = false ){        
        var renderType = '';
        if( type != '' && bulk == 0 ){
            //force the box to load
            $('.wtai-metabox-' + type).addClass('wtai-loading-metabox');

            renderType = type;            
        }

        if( $('body.wtai-open-single-slider').length && $('#wtai-edit-post-id').length ){
            var current_post_id = $('#wtai-edit-post-id').val();
            if( parseInt( current_post_id ) != category_id ){
                $('.wtai-global-loader').removeClass('wtai-is-active');
                return;
            }
        }    

        var wtai_nonce = get_wp_nonce();

        if( fetchFreshTextFromAPIAJAX != null ){
            fetchFreshTextFromAPIAJAX.abort();
        }

        fetchFreshTextFromAPIAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_single_category_data_text',
                category_id: category_id, 
                clearQueue : clearQueue,
                bulkQueue : bulk,
                refresh_credits : refresh_credits,
                wtai_nonce : wtai_nonce,
                _timestamp: Date.now() // Cache buster
            },
            cache: false, // Disable jQuery caching
            success: function(res){
                if ( res.success != '1' && res.message ){
                    if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                        $('.wtai-edit-product-line' ).find('#message').remove();
                    }

                    //display general error message during generation
                    $('<div id="message" class="wtai-nonce-error error notice wtai-notice is-dismissible"><p>'+res.message+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                }
                else{

                    applyFeedbackValues(category_id, 'category', res);

                    if( res.result['available_credit_label'] != '' ){
                        $('.wtai-credit-available-wrap .wtai-credit-available').html( res.result['available_credit_label'] );
                    }

                    if( bulk == 0 ){
                        $('.wtai-loading-metabox').find('.wtai-generate-text').each(function(){
                            var data_object = $(this).closest('.wtai-loading-metabox');
                            var type = $(this).data('type');

                            var doRender = true;
                            if( renderType != '' && renderType != type ){
                                doRender = false;
                            }

                            if( data_object.length > 0 ){
                                doRender = true;
                            }

                            //console.log(type + ' - ' + doRender);

                            if( doRender ){                        
                                $('#wtai-product-details-'+type).find('.wtai-generate-textarea-wrap .mce-edit-area').addClass('generated');

                                if ( data_object.find('.wtai-api-data-'+type).find('.wtai-text-count-details').length > 0 ){
                                    data_object.find('.wtai-api-data-'+type).find('.wtai-text-count-details').remove();
                                }

                                if ( data_object.find('.wtai-api-data-'+type+'_value').parent().find('.wtai-text-count-details').length > 0 ){
                                    data_object.find('.wtai-api-data-'+type+'_value').parent().find('.wtai-text-count-details').remove();
                                }
                                var texthtml = '';
                                var overlimithtml = '';
                                var textvaluehtml = '';
                                var overlimitvaluehtml = '';
                                var generatedText = '';
                                var wpGeneratedText = '';
                                var id = '';
                                var editorTinyMCEGeneratedText = '';

                                switch( type ){
                                    case 'category_description':
                                        id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');

                                        if( tinymce.get(id) ) {
                                            let editorHtml = res.result[type];
                                            editorHtml = wtaiNormalizeLiteralCodeSingleLine(editorHtml);
                                            tinymce.get(id).setContent(editorHtml);
                                            
                                            editorTinyMCEGeneratedText = tinymce.get(id).getContent({ format: 'text' });
                                        }
                                        generatedText = res.result[type];
                                        wpGeneratedText = res.result[type+'_value'];

                                        updateProductGridGenerateSave(id); 
                                        updateHiddentext(id);                                   
                                        break;
                                    default:
                                        id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');

                                        if( tinymce.get(id) ){                                    
                                            tinymce.get(id).setContent( res.result[type].replace(/\n/g, '<br>') );
                                            
                                            editorTinyMCEGeneratedText = tinymce.get(id).getContent({ format: 'text' });

                                            generatedText = res.result[type].replace(/\n/g, '<br>');
                                            generatedText = wtaiRemoveLastBr( generatedText );

                                            //wpGeneratedText = res.result[type+'_value'].replace(/\n/g, '<br>');
                                            wpGeneratedText = res.result[type+'_value'];
                                            wpGeneratedText = wtaiRemoveLastBr( wpGeneratedText );

                                            updateHiddentext(id);

                                            data_object.find('.wtai-api-data-'+type).prop('disabled', false );
                                            var count = res.result[type+'_string_count']+'/'+WTAI_OBJ.text_limit[type];
                                            count = '<span class="wtai-char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
                                            texthtml = texthtml+count+' | ';
                                            if ( parseInt(res.result[type+'_string_count']) > parseInt(WTAI_OBJ.text_limit[type]) ){
                                                overlimithtml = 'over_limit';
                                            }
                                            var count = res.result[type+'_value_string_count']+'/'+WTAI_OBJ.text_limit[type];
                                            count = '<span class="wtai-char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
                                            textvaluehtml = textvaluehtml+count+' | ';
                                            if ( parseInt(res.result[type+'_value_string_count']) > parseInt(WTAI_OBJ.text_limit[type]) ){
                                                overlimitvaluehtml = 'over_limit';
                                            }
                                        }
                                        
                                        break;
                                }

                                var words = res.result[type+'_words_count'];
                                words = '<span class="word-count">'+WTAI_OBJ.words.replace('%words%', words)+'</span>';
                                texthtml = texthtml+words;
                                
                                if( data_object.find('.wtai-text-count-details').length <= 0 ) {
                                    data_object.find('.wtai-api-data-'+type).after('<span class="wtai-text-count-details '+overlimithtml+'"><span class="wtai-char-counting">'+texthtml+'</span></span>');
                                } else {
                                    data_object.find('.wtai-api-data-'+type).parent().find('.wtai-text-count-detailsg').addClass(overlimithtml);
                                    data_object.find('.wtai-api-data-'+type).parent().find('.wtai-char-counting').html(texthtml);

                                }

                                typeCountMessage( type, editorTinyMCEGeneratedText );

                                var words = res.result[type+'_value_words_count'];
                                words = '<span class="word-count">'+WTAI_OBJ.words.replace('%words%', words)+'</span>';
                                textvaluehtml = textvaluehtml+words;
                                
                                if( !data_object.find('.wtai-api-data-'+type+'_value').parent().find('.wtai-text-count-details') ) {
                                    
                                    data_object.find('.wtai-api-data-'+type+'_value').parent().append('<span class="wtai-text-count-details '+overlimitvaluehtml+'"><span class="wtai-char-counting">'+textvaluehtml+'</span></span>');
                        
                                }
                                
                                data_object.find('.wtai-api-data-'+type+'_id').val(res.result[type+'_id']);
                                data_object.find('.wtai-api-data-'+type+'_value').html(wpGeneratedText);

                                //console.log(type + ' - ' + res.result[type+'_id']);
                                
                                data_object.removeClass('wtai-disabled-click');
                                data_object.removeClass('wtai-loading-metabox');

                                if( tinymce.get(id) ) {
                                    addHighlightKeywordsbyFieldOnKeyup(id);      
                                    var editor = tinymce.get(id);

                                    setTimeout(function(){  
                                        editor.contentWindow.scrollTo(0, 0);
                                    }, 200);
                                }

                                var last_activity = res.result[type+'_last_activity'];
                                data_object.find('.wtai-transferred-status-label').hide();
                                data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                                data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-has-data-to-transfer');

                                //handle for transfer button
                                if( generatedText.trim() != '' ){
                                    if( last_activity != 'transfer' ){
                                        if( last_activity != '' ){
                                            data_object.find('.wtai-transferred-status-label').show();
                                            data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                            data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');
                                        }
                                        else{
                                            if( wpGeneratedText.trim() !== generatedText.trim() ){
                                                data_object.find('.wtai-transferred-status-label').show();
                                                data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                                data_object.find('.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn').addClass('wtai-has-data-to-transfer');
                                            }
                                        }
                                    }
                                    else{
                                        if( wpGeneratedText.trim() == '' ){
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
                                    record_id: category_id,
                                    record_type: 'category'
                                });
                            }
                        });

                        updateToolTipForTransferSingleButton( 1 );
                        bulk_transfer_button_behavior(); //state for transfer bulk button single

                        if( reloadstats ){
                            getKeywordOverallDensity();
                            maybeDisableBulkButtons();
                        }
                    }
                    else{
                        var post_ids = [category_id];

                        if( bulkRemoveDisable == 1 || $('#wtai-table-list-' + category_id).length > 0 ){                    
                            $('#wtai-table-list-' + category_id).removeClass('wtai-processing');

                            setTimeout(function(){                        
                                $.each(post_ids, function(index, post_id ) {
                                    $('.toplevel_page_write-text-ai')
                                        .find('#wtai-table-list-'+post_id)
                                        .find('.wtai-cwe-selected')
                                        .prop('disabled', false );
                                });
                            }, 300);
                        }
                                
                        if( bulkRemoveDisable == 1 ){ 
                            $('#wtai-table-list-' + category_id).find('button.transfer_feature').removeClass('wtai-disabled-button');
                        }
                    }

                    //render data
                    var fields = ['page_title', 'page_description', 'category_description', 'open_graph' ];

                    $.each(fields, 
                        function( index, fieldName ){
                            if( $('#wtai-table-list-' + category_id).length ){
                                $('#wtai-table-list-' + category_id).find('.column-wtai_' + fieldName).attr('data-text', res.result[fieldName] );
                                $('#wtai-table-list-' + category_id).find('.column-wtai_' + fieldName).html( res.result[fieldName + '_trimmed'] );

                                add_hover_preview_tooltip_in_grid(res.result[fieldName + '_trimmed'], 'column-wtai_' + fieldName, category_id);
                            }
                        }
                    );

                    //autoupdate grid from edit generate
                    $('#wtai-table-list-' + category_id).find('.column-wtai_generate_date').html( res.result['generate_date'] );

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
            }
        });  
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

        var type = id.replace('wtai-wp-field-input-','');
        $('#wtai-table-list-' + pid).find('.column-wtai_' + type).html(shortenedParagraph);
        if( type != 'page_title') {
            $('#wtai-table-list-' + pid).find('.column-wtai_' + type).attr('data-text',content);
        }
    }

    $(document).on('click', '#wtai-product-generate-completed.wtai-loader-generate .wtai-loading-button-action', function(){
        popupGenerateCompleted('hide');
    });

    $(document).on('click', '#wtai-product-generate-completed-bulk.wtai-loader-generate-bulk .wtai-loading-button-action', function(){
        popupGenerateCompleted('hide');
    });

    $(document).on('click', '.wtai-single-transfer-btn-wrapper button.wtai-single-transfer-btn', function(){
        $('#wtai-restore-global-setting-completed').hide();

        var type = $(this).attr('data-type');

        if( $(this).hasClass('wtai-disabled-button') ){
            return;
        }

        if ($(this).hasClass('wtai-force-disabled')) {
            return;
        }

        if ($(this).hasClass('wtai-processing-disabled-button')) {
            return;
        }

        if( $('#message.error').length ) {
            $('#message.error').remove();
        }

        popupGenerateCompleted('hide');

        $('.wtai-ai-logo').addClass('wtai-hide');
        $('.wtai-global-loader').addClass('wtai-is-active');

        var values = {};
        var ids = {};
        var fieldsToProcess = [];
        $('#postbox-container-2').find('.wtai-metabox-' + type).each( function(){
            var data_object = $(this);

            var saveField = true;
            var id = '';
            if( saveField ){
                var type = data_object.find('.wtai-checkboxes').data('type');
                var source_val = '';
                data_object.find('.wtai-columns-1').addClass('wtai-loading-state');
                if ( data_object.find('.wtai-columns-3').find('.wp-editor-wrap').length > 0 ){
                    data_object.find('.wtai-columns-3').find('.wp-editor-wrap').addClass('wtai-loading-state');
                } else if ( data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0 ){
                    data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').addClass('wtai-loading-state');
                } else {
                    data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').prop('disabled', true );
                }

                if ( data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0 ){
                    id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                    /*source_val =  tinymce.get(id).getContent( { format: 'raw' } ); // Visual tab is active*/

                    var editor_setup = tinymce.get(id);
                    source_val = editor_setup.getBody().innerHTML;
                } else if ( data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0 ){
                    id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                    source_val =  wp.editor.getContent(id); // Visual tab is active
                } else if ( data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').length > 0 ){
                    source_val =  data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').val();
                }

                var hasChange = false;
                if( data_object.find('.wtai-single-transfer-btn').hasClass('wtai-disabled-button') == false ){
                    hasChange = true;
                    fieldsToProcess.push( type );
                }

                updateHiddentext(id);

                if ( hasChange && source_val && data_object.find('.wtai-columns-3').find('input[type="hidden"].wtai-api-data-text-id').attr('value') ) {
                    ids[type] = data_object.find('.wtai-columns-3').find('input[type="hidden"].wtai-api-data-text-id').attr('value');
                    values[type] = source_val;

                    data_object.addClass('wtai-disabled-click');
                }
            }
        }); 

        $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');

        $('.wtai-page-generate-all').addClass('wtai-force-disabled');

        var date = new Date();
        var offset = date.getTimezoneOffset();
        var api_publish = 1;
        var submittype = 'bulk_transfer';
        var wtai_nonce = get_wp_nonce();

        $('.wtai-single-transfer-btn').addClass('wtai-processing-disabled-button');
        $('.wtai-bulk-button-text').addClass('wtai-processing-disabled-button');

        $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
        $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
        $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');

        //console.log('values ', values);

        if( api_publish == 1 ){
            $('.wtai-top-loader-current-status-txt').html( WTAI_OBJ.transferringTextLabel );
        } else {
            $('.wtai-top-loader-current-status-txt').html( WTAI_OBJ.savingTextLabel );
        }

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_transfer_or_save_category_text',
                browsertime : offset,
                category_id  :  $('#wtai-edit-post-id').val(),
                data_ids    : ids, 
                data_fields : values,
                publish: api_publish,
                submittype: submittype,
                wtai_nonce: wtai_nonce,
            },
            success: function( data ){
                $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');

                $('.wtai-single-transfer-btn').removeClass('wtai-processing-disabled-button');
                $('.wtai-bulk-button-text').removeClass('wtai-processing-disabled-button');
                
                if( data.access ){
                    if ( data.message ) {
                        if ( $('.wtai-edit-product-line' ).find('.wtai-error-notice').length > 0  ){
                            $('.wtai-edit-product-line' ).find('.wtai-error-notice').remove();
                        }

                        if ( data.message == 'expire_token' ){
                            if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                                $('.wtai-edit-product-line' ).find('#message').remove();
                            }
                            $('<div id="message" class="error notice wtai-notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                        } else {
                            if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                                $('.wtai-edit-product-line' ).find('#message').remove();
                            }

                            $('<div id="message" class="wtai-error-notice error wtai-notice notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                        }

                        $('.wtai-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');
                    } else {
                        if ( data.results ){
                            if ( submittype == 'bulk_transfer' ) {

                                $.each( data.results[ $('#wtai-edit-post-id').val() ], function ( post_field_type, post_field_value ) {
                                    var textcount = '';
                                    var class_limit = '';
                                    switch( post_field_type ){
                                        case 'category_description':
                                            
                                            break;
                                        default:
                                            
                                            var source_string_count =  post_field_value['count'];
                                            var count = source_string_count+'/'+WTAI_OBJ.text_limit[post_field_type];
                                            count = '<span class="wtai-char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
                                            if ( parseInt(source_string_count) > parseInt(WTAI_OBJ.text_limit[post_field_type]) ){
                                                class_limit = 'over_limit';
                                            }
                                            textcount = textcount+count+' | ';
                                            break;
                                    }

                                    var source_word_count =  post_field_value['words'];
                                    var words = source_word_count;
                                    words = '<span class="word-count">'+WTAI_OBJ.words.replace('%words%', words)+'</span>';
                                    textcount = textcount+words;

                                    var content = data.results[ $('#wtai-edit-post-id').val() ][post_field_type]['text'];
                                    content = $('<div>').html(content);
                                    content.find('.wtai-highlight, .wtai-highlight2').contents().unwrap();
                                    var htmlContent = content.html();

                                    var generatedText = '';
                                    if( post_field_type == 'category_description' ){
                                        generatedText = htmlContent;
                                    }
                                    else{
                                        //generatedText = htmlContent.replace(/\n/g, '<br>');
                                        generatedText = htmlContent;
                                        generatedText = wtaiRemoveLastBr( generatedText );
                                    }

                                    var generatedCharCount = 0;
                                    var generatedCharCountCredit = 0;
                                    if( post_field_type == 'category_description' ){
                                        generatedCharCount = data.results[ $('#wtai-edit-post-id').val() ][post_field_type]['string_count'];
                                        generatedCharCountCredit = data.results[ $('#wtai-edit-post-id').val() ][post_field_type]['string_count_credit'];
                                    }
                                    else{
                                        generatedCharCount = $('#wtai-product-details-'+post_field_type ).find('.wtai-generate-value-wrapper .wtai-char-counting .wtai-char-count').attr('data-count');
                                        generatedCharCountCredit = generatedCharCount;
                                    }
                                    
                                    var generatedWordCount = $('#wtai-product-details-'+post_field_type ).find('.wtai-generate-value-wrapper .wtai-char-counting .word-count').attr('data-count');

                                    $('#wtai-product-details-'+post_field_type ).find('.wtai-current-value-wrapper').find('.wtai-current-text').find('p').html( generatedText );
                                    
                                    if ( post_field_type == 'page_title' || post_field_type == 'page_description' || post_field_type == 'category_description' || post_field_type == 'open_graph' ) {
                                        generatedCharCount = $('#wtai-product-details-' + post_field_type).find('.wtai-current-value .wtai-text-message').text().trim().length;
                                    }

                                    $('#wtai-product-details-'+post_field_type ).find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.wtai-char-count').html( generatedCharCount );
                                    $('#wtai-product-details-'+post_field_type ).find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.wtai-char-count').attr( 'char-count-credit', generatedCharCountCredit );
                                    $('#wtai-product-details-'+post_field_type ).find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.word-count').html( generatedWordCount );
                                 
                                    updateProductGridTransfer(post_field_type,htmlContent);
                                    
                                    var id = '';
                                    if ( $('#wtai-product-details-'+post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0 ){
                                        id = $('#wtai-product-details-'+post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                    } else if ( $('#wtai-product-details-'+post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0 ){
                                        id = $('#wtai-product-details-'+post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                    }    

                                    if( id != '' ){
                                        updateHiddentext(id);
                                    }
                                });

                                rewrite_button_state_behavior();
                            } 

                            $.each( data.results, function( post_id, post_fields ){
                                $.each(post_fields, function( post_field, post_values ) {
                                    var table_row_object = $('#wtai-table-list-'+post_id);
                                    if ( post_field == 'generate_date' || post_field == 'transfer_date' ){
                                        table_row_object.find('.wtai_'+post_field).html(post_values);
                                    } else {
                                        table_row_object.find('.'+post_field).html(post_values['trim']);
                                        table_row_object.find('.'+post_field).attr('data-text', post_values['text']);
                                        if (post_field.indexOf('wtai_') !== -1) {
                                            var nonwta = post_field.replace('wtai_', '');
                                            if ( table_row_object.find('.transfer_'+nonwta).find('.transfer_feature').hasClass('wtai-disabled-button') ){
                                                table_row_object.find('.transfer_'+nonwta).find('.transfer_feature').removeClass('wtai-disabled-button');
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
                    handle_single_product_edit_state( is_premium );
                    handle_density_premium_state( is_premium );
                } else {
                    var message = '<p>'+WTAI_OBJ.access_denied+'</p>';    
                    var class_name = 'error notice wtai-notice ';
                    if ( message ){
                        $('<div id="message" class="'+class_name+' is-dismissible">'+message+'</div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                    }
                }  

                $('#postbox-container-2').find('.wtai-metabox-' + type).each( function(){
                    var data_object = $(this);
                    data_object.find('.wtai-columns-1').removeClass('wtai-loading-state');
                    if ( data_object.find('.wtai-columns-3').find('.wp-editor-wrap').length > 0 ){
                        data_object.find('.wtai-columns-3').find('.wp-editor-wrap').removeClass('wtai-loading-state');
                    } else {
                        data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').prop('disabled', false );
                    }

                    data_object.removeClass('wtai-disabled-click');

                    data_object.find('.wtai-transferred-status-label').hide();
                    data_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                    data_object.find('.wtai-single-transfer-btn').removeClass('wtai-has-data-to-transfer');

                    // hide review status
                    data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-comment-form').html( '' );
                    data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-label').html('');
                    data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite').addClass('hidden');

                    updateToolTipForTransferSingleButton( 1 );

                    
                }); 

                $('#postbox-container-2').find('.wtai-metabox' + type).each( function(){
                    var data_object = $(this);
                    if ( data_object.hasClass('wtai-metabox-update') ) {
                        data_object.removeClass('wtai-metabox-update');
                    }
                }); 

                after_transfer_review_state();

                bulk_transfer_button_behavior();
                handle_save_button_state();

                $('.wtai-top-loader-current-status-txt').html( '' );

                if ($('.wtai-global-loader').hasClass('wtai-is-active') == true) {
                    $('.wtai-global-loader').removeClass('wtai-is-active');
                }
        
                if ($('.wtai-ai-logo').hasClass('wtai-hide') == true) {
                    $('.wtai-ai-logo').removeClass('wtai-hide');
                }

                $('.wtai-page-generate-all').removeClass('wtai-force-disabled');
            }
        });         
    });

    function updateProductGridTransfer(type,content) {
        var pid = $('#wtai-edit-post-id').val();
        $('#wtai-table-list-' + pid).find('.column-' + type).html(content);
        if( type != 'page_title') {
            $('#wtai-table-list-' + pid).find('.column-' + type).attr('data-text',content);
        }
    }

    function after_transfer_review_state(){
        var transfer_ctr = 0;
        var field_ctr = 0;
        $('#postbox-container-2').find('.wtai-metabox').each( function(){
            var data_object = $(this);
            if( data_object.find('.wtai-api-data-text-id').val() != '' && data_object.find('.wtai-transferred-status-label').is(':visible') == false ){
                transfer_ctr++;
            }

            field_ctr++;
        }); 

        if( transfer_ctr == field_ctr ){
            //check mark as reviewed
            $('.wtai-review-check').prop('checked', true);
            $('.wtai-review-check').prop('disabled', true);
            $('.wtai-review-check').closest('.wtai-review-wrapper').addClass('wtai-review-wrapper-disabled');
        }
        else{
            var mark_review_state = $('.wtai-review-check').is(':checked');
            if( transfer_ctr > 0 && mark_review_state == true ){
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

    $(document).on('click', '.wtai-bulk-button-text', function(e) {
        var button = $(this);
        
        if ( button.hasClass('wtai-disabled-during-generation') ){
            return;
        }

        if (button.hasClass('wtai-force-disabled')) {
            return;
        }
        
        $('#wtai-restore-global-setting-completed').hide();
    
        if( $('#message-text-type-error.error').length ) {
            $('#message-text-type-error.error').remove();
        }
        if ( ! button.hasClass('disabled') ){
            button.addClass('wtai-processing-disabled-button');
            $('.wtai-single-transfer-btn').addClass('wtai-processing-disabled-button');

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
            $('#postbox-container-2').find('.wtai-metabox').each( function(){
                var data_object = $(this);
    
                var saveField = true;
                if ( submittype == 'bulk_transfer' ){
                    if( data_object.find('.wtai-checkboxes').is(':checked') == false ){
                        saveField = false;
                    }
                }
    
                if( saveField ){
                    var type = data_object.find('.wtai-checkboxes').data('type');
                    var source_val = '';
                    data_object.find('.wtai-columns-1').addClass('wtai-loading-state');
                    if ( data_object.find('.wtai-columns-3').find('.wp-editor-wrap').length > 0 ){
                        data_object.find('.wtai-columns-3').find('.wp-editor-wrap').addClass('wtai-loading-state');
                    } else if ( data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0 ){
                        data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').addClass('wtai-loading-state');
                    } else {
                        data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').prop('disabled', true );
                    }
    
                    var id = '';
                    if ( data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0 ){
                        id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                        //source_val =  wp.editor.getContent(id); // Visual tab is active

                        var editor_setup = tinymce.get(id);
                        source_val = editor_setup.getBody().innerHTML;
                    } else if ( data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0 ){
                        id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                        source_val =  wp.editor.getContent(id); // Visual tab is active
                    } else if ( data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').length > 0 ){
                        source_val =  data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').val();
                    }
    
                    hasChange = false;
                    if ( submittype == 'bulk_transfer' ){
                        hasChange = true;
                        fieldsToProcess.push( type );
                    }
                    else{
                        hasChange = true;

                        var hasUnsavedChanges = false;
                        if( data_object.hasClass('wtai-has-unsaved-changes') ){
                            hasUnsavedChanges = true;
                        }

                        var source_newvalue = data_object.find('.wtai-data-new-text').html() + '|';
                        var source_newvalue_stripped = wtaiRemoveLastPipe(data_object.find('.wtai-data-new-text').text());
                        var current_value = data_object.find('.wtai-data-orig-text').html() + '|';

                        if ( ( wtaiAreHtmlStringsEqual(source_newvalue, current_value) == false || hasUnsavedChanges ) && source_newvalue_stripped != '') {
                            fieldsToProcess.push(type);
                        }
                    }
    
                    updateHiddentext(id);                    
    
                    if ( source_val == '' ){
                        hasChange = false;
                    }
    
                    if ( hasChange && data_object.find('.wtai-columns-3').find('input[type="hidden"].wtai-api-data-text-id').attr('value') ) {
                        // Check if the type is in the fieldsToProcess array.
                        if ($.inArray(type, fieldsToProcess) !== -1) {
                            ids[type] = data_object.find('.wtai-columns-3').find('input[type="hidden"].wtai-api-data-text-id').attr('value');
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
            if ( submittype == 'bulk_transfer' ){
                api_publish = 1;
    
                if( $('#postbox-container-2 .wtai-metabox .wtai-checkboxes:checked').length > 0 ){
                    do_process = true;
                }
            } else {
                api_publish = 0;
    
                do_process = true;
            }
            
            if( hasDataToProcess ){
                do_process = true;
            }
         
            //Save / Transfer normal text types
            //temp disable for testing
            if( do_process ){      
                if( api_publish == 1 ){
                    $('.wtai-top-loader-current-status-txt').html( WTAI_OBJ.transferringTextLabel );
                } else {
                    $('.wtai-top-loader-current-status-txt').html( WTAI_OBJ.savingTextLabel );
                }

                $('.wtai-slide-right-text-wrapper .wtai-close').addClass('disabled');
                $('.wtai-slide-right-text-wrapper .wtai-button-prev').addClass('disabled-nav');
                $('.wtai-slide-right-text-wrapper .wtai-button-next').addClass('disabled-nav');
                
                var wtai_nonce = get_wp_nonce();
    
                $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: {
                    action: 'wtai_transfer_or_save_category_text',
                    browsertime : offset,
                    category_id  :  $('#wtai-edit-post-id').val(),
                    data_ids    : ids, 
                    data_fields : values,
                    publish: api_publish,
                    submittype: submittype,
                    wtai_nonce: wtai_nonce,
                },
                success: function( data ){
                    $('.wtai-slide-right-text-wrapper .wtai-close').removeClass('disabled');
                    $('.wtai-slide-right-text-wrapper .wtai-button-prev').removeClass('disabled-nav');
                    $('.wtai-slide-right-text-wrapper .wtai-button-next').removeClass('disabled-nav');
                    
                    if( data.access ){
                        if ( data.message ) {
                            if ( data.message == 'expire_token' ){
                                if ( $('.wtai-edit-product-line' ).find('#message-text-type-error').length > 0  ){
                                    $('.wtai-edit-product-line' ).find('#message-text-type-error').remove();
                                }
                                $('<div id="message-text-type-error" class="error notice wtai-notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                            } else {
                                if ( $('.wtai-edit-product-line' ).find('#message-text-type-error').length > 0  ){
                                    $('.wtai-edit-product-line' ).find('#message-text-type-error').remove();
                                }
                                $('<div id="message-text-type-error" class="error notice wtai-notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                            }
    
                            $('.wtai-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');
                        } else {
                                if ( data.results ){
                                    if ( submittype == 'bulk_transfer' ) {
                                        $('#major-publishing-actions').find('.wtai-bulk-button-text ').removeClass('wtai-proceed');
    
                                        $.each( data.results[ $('#wtai-edit-post-id').val() ], function ( post_field_type, post_field_value ) {
                                            var textcount = '';
                                            var class_limit = '';
                                            switch( post_field_type ){
                                                case 'category_description':
                                                    break;
                                                default:
                                                    
                                                    var source_string_count =  post_field_value['count'];
                                                    var count = source_string_count+'/'+WTAI_OBJ.text_limit[post_field_type];
                                                    count = '<span class="wtai-char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
                                                    if ( parseInt(source_string_count) > parseInt(WTAI_OBJ.text_limit[post_field_type]) ){
                                                        class_limit = 'over_limit';
                                                    }
                                                    textcount = textcount+count+' | ';
                                                    break;
                                            }
    
                                            var source_word_count =  post_field_value['words'];
                                            var words = source_word_count;
                                            words = '<span class="word-count">'+WTAI_OBJ.words.replace('%words%', words)+'</span>';
                                            textcount = textcount+words;
    
                                            var content = data.results[ $('#wtai-edit-post-id').val() ][post_field_type]['text'];
                                            content = $('<div>').html(content);
                                            content.find('.wtai-highlight, .wtai-highlight2').contents().unwrap();
                                            var htmlContent = content.html();
    
                                            var generatedText = '';
                                            if( post_field_type == 'category_description' ){
                                                generatedText = htmlContent;
                                            }
                                            else{
                                                //generatedText = htmlContent.replace(/\n/g, '<br>');
                                                generatedText = htmlContent;
                                                generatedText = wtaiRemoveLastBr( generatedText );
                                            }
    
                                            var generatedCharCount = 0;
                                            if( post_field_type == 'category_description' ){
                                                generatedCharCount = data.results[ $('#wtai-edit-post-id').val() ][post_field_type]['string_count'];
                                            }
                                            else{
                                                generatedCharCount = $('#wtai-product-details-'+post_field_type ).find('.wtai-generate-value-wrapper .wtai-char-counting .wtai-char-count').attr('data-count');
                                            }
                                            
                                            var generatedWordCount = $('#wtai-product-details-'+post_field_type ).find('.wtai-generate-value-wrapper .wtai-char-counting .word-count').attr('data-count');
    
                                            $('#wtai-product-details-'+post_field_type ).find('.wtai-current-value-wrapper').find('.wtai-current-text').find('p').html( generatedText );

                                            if ( post_field_type == 'page_title' || post_field_type == 'page_description' || post_field_type == 'category_description' || post_field_type == 'open_graph' ) {
                                                generatedCharCount = $('#wtai-product-details-' + post_field_type).find('.wtai-current-value .wtai-text-message').text().trim().length;
                                            }
                                            
                                            $('#wtai-product-details-'+post_field_type ).find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.wtai-char-count').html( generatedCharCount );
                                            $('#wtai-product-details-'+post_field_type ).find('.wtai-current-value-wrapper').find('.wtai-static-count-display').find('.word-count').html( generatedWordCount );
                                        
                                            updateProductGridTransfer(post_field_type,htmlContent);   
                                            
                                            var id = '';
                                            if ( $('#wtai-product-details-'+post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0 ){
                                                id = $('#wtai-product-details-'+post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                            } else if ( $('#wtai-product-details-'+post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0 ){
                                                id = $('#wtai-product-details-'+post_field_type).find('.inside').find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                            }    
    
                                            if( id != '' ){
                                                updateHiddentext(id);
                                            }
                                        });
    
                                        rewrite_button_state_behavior();
    
                                        //check mark as reviewed
                                        $('.wtai-review-check').prop('checked', true);
                                        $('.wtai-review-check').prop('disabled', true);
                                        $('.wtai-review-check').closest('.wtai-review-wrapper').addClass('wtai-review-wrapper-disabled');
    
                                        //disable save button
                                        $('#save-action .wtai-bulk-button-text').addClass('disabled');
                                    }
                                    else{
                                       
                                    } 
    
                                    if(submittype == 'bulk_generated'){
                                        bulk_transfer_button_behavior();

                                        $('.wtai-bulk-button-text').removeClass('disabled');
    
                                        //check mark as reviewed
                                        $('.wtai-review-check').prop('checked', false);
                                        $('.wtai-review-check').prop('disabled', false);
                                        $('.wtai-review-check').closest('.wtai-review-wrapper').removeClass('wtai-review-wrapper-disabled');
    
                                        //disable save button
                                        $('#save-action .wtai-bulk-button-text').addClass('disabled');
                                    }
    
                                    $.each( data.results, function( post_id, post_fields ){
                                        $.each(post_fields, function( post_field, post_values ) {
    
                                            var table_row_object = $('#wtai-table-list-'+post_id);
                                            if ( post_field == 'generate_date' || post_field == 'transfer_date' ){
                                                table_row_object.find('.wtai_'+post_field).html(post_values);
                                            } else {
                                                table_row_object.find('.'+post_field).html(post_values['trim']);
                                                table_row_object.find('.'+post_field).attr('data-text', post_values['text']);
                                                if (post_field.indexOf('wtai_') !== -1) {
                                                    var nonwta = post_field.replace('wtai_', '');
                                                    
                                                    if ( table_row_object.find('.transfer_'+nonwta).find('.transfer_feature').hasClass('wtai-disabled-button') ){
                                                        table_row_object.find('.transfer_'+nonwta).find('.transfer_feature').removeClass('wtai-disabled-button');
                                                    }
                                                } else {
                                                    var nonwta = post_field;
                                                }
    
                                                //lets reenable tooltip
                                                table_row_object.find('.wtai_'+post_field).html(post_values['trim']);
                                                table_row_object.find('.wtai_'+post_field).attr('data-text', post_values['text']);
    
                                                table_row_object.find('.column-'+post_field).html(post_values['trim']);
                                                table_row_object.find('.column-'+post_field).attr('data-text', post_values['text']);

                                                add_hover_preview_tooltip_in_grid( post_values['trim'], post_field, post_id );
                                                add_hover_preview_tooltip_in_grid( post_values['trim'], 'wtai_' + post_field, post_id );
                                            }
                                        });
                                    });
                                }
                            }
    
                            var is_premium = data.is_premium;
                            handle_single_product_edit_state( is_premium );
                            handle_density_premium_state( is_premium );
                            
                        } else {
                            var message = '<p>'+WTAI_OBJ.access_denied+'</p>';    
                            var class_name = 'error notice wtai-notice ';
                            if ( message ){
                                $('<div id="message-text-type-error" class="'+class_name+' is-dismissible">'+message+'</div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                            }
                        }  
    
                        $('#postbox-container-2').find('.wtai-metabox').each( function(){
                            var data_object = $(this);
                            var type = $(this).data('type');
                            data_object.find('.wtai-columns-1').removeClass('wtai-loading-state');
                            if ( data_object.find('.wtai-columns-3').find('.wp-editor-wrap').length > 0 ){
                                data_object.find('.wtai-columns-3').find('.wp-editor-wrap').removeClass('wtai-loading-state');
                            } else {
                                data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').prop('disabled', false );
                            }
    
                            data_object.removeClass('wtai-disabled-click');
                           
                            var id = '';
                            var source_val = '';
                            if ( data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').length > 0 ){
                                id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup').attr('id');
                                source_val =  wp.editor.getContent(id); // Visual tab is active
                            } else if ( data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').length > 0 ){
                                id = data_object.find('.wtai-columns-3').find('.wtai-wp-editor-setup-others').attr('id');
                                source_val =  wp.editor.getContent(id); // Visual tab is active
                            } else if ( data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').length > 0 ){
                                source_val =  data_object.find('.wtai-columns-3').find('textarea:not(.wtai-generate-feedback-popup-textarea)').val();
                            }
    
                            if( data_object.find('.wtai-checkboxes').is(':checked') == true ){                        
                                if ( submittype != 'bulk_transfer' ){
                                    if( fieldsToProcess.indexOf(type) != -1 ){
                                        data_object.find('.wtai-transferred-status-label').show();
                                        data_object.find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                    }
    
                                    updateToolTipForTransferSingleButton( 1 );
                                }
                                else{
                                    data_object.find('.wtai-transferred-status-label').hide();
                                    data_object.find('.wtai-single-transfer-btn').addClass('wtai-disabled-button');
                                    data_object.find('.wtai-single-transfer-btn').removeClass('wtai-has-data-to-transfer');
                                    
                                    // hide review status flags
                                    data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-comment-form').html( '' );
                                    data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite .wtai-extension-review-label').html('');
                                    data_object.find('.wtai-status-postheader .wtai-status-label.wtai-status-label-rewrite').addClass('hidden');

                                    updateToolTipForTransferSingleButton( 1 );
                                }
                            }
                            else{
                                if ( submittype != 'bulk_transfer' ){
                                    if( fieldsToProcess.indexOf(type) != -1 && source_val != '' ){
                                        data_object.find('.wtai-transferred-status-label').show();
                                        data_object.find('.wtai-single-transfer-btn').removeClass('wtai-disabled-button');
                                    }
        
                                    updateToolTipForTransferSingleButton( 1 );
                                }
                            }
                        }); 
    
                        //check if we should disable review after transfer
                        if ( submittype == 'bulk_transfer' ){
                            after_transfer_review_state();
                        }
    
                        $('#postbox-container-2').find('.wtai-metabox').each( function(){
                            var data_object = $(this);
                            if ( data_object.hasClass('wtai-metabox-update') ) {
                                data_object.removeClass('wtai-metabox-update');
                            }
    
                            data_object.removeClass('wtai-disabled-click');    
                        }); 
    
                        //bulk transfer button behavior
                        //handle_single_transfer_button_state();
                        bulk_transfer_button_behavior();

                        $('.wtai-top-loader-current-status-txt').html( '' );

                        $('.wtai-single-transfer-btn').removeClass('wtai-processing-disabled-button');
                        $('.wtai-bulk-button-text').removeClass('wtai-processing-disabled-button');

                        // Lets remove the loader.
                        $('.wtai-ai-logo').removeClass('wtai-hide');
                        $('.wtai-global-loader').removeClass('wtai-is-active');

                        $('.wtai-page-generate-all').removeClass('wtai-force-disabled');
                    }                    
                }); 
            }
        }
        e.preventDefault();
    });

    window.wtaiGetHistoryGlobalPopin = function() {
        if ( ! $('.wtai-table-list-wrapper').find('.wtai-history-global').hasClass('wtai-pending') ){
            $('.wtai-table-list-wrapper').find('.wtai-history-global').addClass('wtai-pending');
            if ( $('.wtai-table-list-wrapper').hasClass('wtai-history-global-open') ){
                if ( $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-wrapper').length > 0 ){
                    $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-wrapper').remove();
                }
                setTimeout(function() {
                    $('.wtai-table-list-wrapper').removeClass('wtai-history-global-open'); 
                    $('.wtai-btn-close-history-global').css('visibility','hidden');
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
                if ( $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').length > 0 ){
                    $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').remove();
                }
                var date = new Date();
                var offset = date.getTimezoneOffset();
                var wtai_nonce = get_wp_nonce();

                if( $('.wtai-table-list-wrapper').find('.wtai-history-content .wtai-no-history-found').length ){
                    $('.wtai-table-list-wrapper').find('.wtai-history-content .wtai-no-history-found').remove();
                }

               setTimeout(function() {
                    $.ajax({
                        type: 'POST',
                        dataType: 'JSON',
                        url: WTAI_OBJ.ajax_url,
                        data: {
                            action: 'wtai_global_category_history',
                            pageSize: WTAI_OBJ.pageSize, 
                            browsertime: offset,
                            wtai_nonce: wtai_nonce,
                            language: WTAI_OBJ.currentLanguage
                        },
                        beforeSend: function(){
                            $('.wtai-table-list-wrapper').addClass('wtai-history-global-open');
                            
                            $('.wtai-global-loader').addClass('wtai-is-active');

                            setTimeout(function() {
                                $('body').addClass('wtai-history-global-open');   
                                $('.wtai-btn-close-history-global').css('visibility','visible');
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
                        success: function(data) {
                            
                            if (  $('.wtai-table-list-wrapper').hasClass('wtai-history-global-open')  ) {
                                if ( data.results && data.has_results == 'yes' ){
                                    var html = '';
                                    $.each(data.results, function(history_index, history_value) {
                                        var record_status = history_value['record_status'];

                                        html = html+'<div class="wtai-history-wrapper">';
                                        html = html+'<div class="wtai-history-header-container"><div class="wtai-history-date">'+history_value['date']+'</div>';
                                        
                                        if( record_status == 'trash' ){
                                            html = html+'<div class="wtai-history-product-name"><span class="wtai-cwe-action-button-history-span" data-id="'+history_value['product_id']+'" data-values="'+history_value['product_data_values']+'">'+history_value['product_name']+'</span><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                                        } else {
                                            html = html+'<div class="wtai-history-product-name"><a href="'+history_value['product_link']+'" class="wtai-cwe-action-button-history" data-id="'+history_value['product_id']+'" data-values="'+history_value['product_data_values']+'">'+history_value['product_name']+'</a><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                                        }

                                        html = html+'<div class="wtai-history-author">'+history_value['action_desc']+'</div></div><div class="wtai-history-content-container">';
                                        
                                        $.each(history_value['values'], function( index_key, value_details ) {
                                            var api_content_value = value_details['value'];
                                            api_content_value = $('.wtai-history-content-corrector').html( api_content_value ).html();

                                            html = html+'<div class="wtai-history-content-row">';
                                                html = html+'<div class="wtai-history-field">'+value_details['field']+'</div>';
                                                html = html+'<div class="wtai-history-text">'+api_content_value+'</div>';
                                            html = html+'</div>';
                                        });
                                        
                                        html = html+'</div></div>';
                                    });

                                    $('.wtai-history-content-corrector').html( '' );

                                    $('.wtai-table-list-wrapper')
                                        .find('.wtai-history')
                                        .find('.wtai-history-content')
                                        .append(html);
                                    
                                }
                                else{
                                    $('.wtai-table-list-wrapper')
                                        .find('.wtai-history')
                                        .find('.wtai-history-content')
                                        .append('<div class="wtai-no-history-found">' + WTAI_OBJ.noHistoryMessage + '</div>');
                                }
                                
                                if ( data.user_list ){
                                    var select_html = '';
                                    $.each(data.user_list, function(index, value ) {
                                        select_html = select_html+'<option value="'+value+'">'+value+'</option>';
                                    });
                                    $('.wtai-table-list-wrapper')
                                        .find('.wtai-history')
                                        .find('.wtai-history-filter')
                                        .find('.wtai-history-author-select')
                                        .append(select_html);
                                }
    
                                if ( data.cont_token ){
                                    var token_html = '<div class="wtai-token-readmore-wrapper"><a href="#" class="wtai-token-readmore-btn button button-primary" data-date_to="'+data.filters.endDate+'" data-author="'+data.filters.userName+'"  data-date_from="'+data.filters.startDate+'"  data-token="'+data.cont_token +'">'+WTAI_OBJ.LoadMoreHistory+'</a></div>';
                                    $('.wtai-table-list-wrapper')
                                        .find('.wtai-history')
                                        .find('.wtai-history-content')
                                        .append(token_html);
                                    
                                }
                                $('.wtai-table-list-wrapper').find('.wtai-history-global').removeClass('wtai-pending');    
                            } else {    
                                $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-history-wrapper').remove();
                                if ( $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').length > 0 ){
                                    $('.wtai-table-list-wrapper').find('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').remove();
                                }
                            }   

                            $('.wtai-global-loader').removeClass('wtai-is-active');
                        }
                    });
                }, 300);
            }
            $('.wtai-table-list-wrapper').find('.wtai-history-global').removeClass('wtai-pending');
        }
    };

    $(document).on('click', '.wtai-history .wtai-history-header-container', function(e){
        $(this).closest('.wtai-history-wrapper').toggleClass('wtai-active');
        e.preventDefault();
    });

    $(document).on('click', '.wtai-history.wtai-history-global .wtai-history-filter-button', function(e){
        var event = $(this);
        if ( ! event.hasClass('disabled') ) {
            event.addClass('disabled');
            var date_from = '';
            if( event.closest('.wtai-history-filter-form').find('.wtai-history-date-from').find('.wtai-history-date-input').val() != '' ){
                date_from = event.closest('.wtai-history-filter-form').find('.wtai-history-date-from').find('.wtai-history-date-input').attr('date-format');
            }

            var date_to = '';
            if( event.closest('.wtai-history-filter-form').find('.wtai-history-date-to').find('.wtai-history-date-input').val() != '' ){
                date_to = event.closest('.wtai-history-filter-form').find('.wtai-history-date-to').find('.wtai-history-date-input').attr('date-format');
            }
            
            var author = event.closest('.wtai-history-filter-form').find('.wtai-history-date-author').find('.wtai-history-author-select').val();
            if ( date_from || date_to || author ) {
                var date = new Date();
                var offset = date.getTimezoneOffset();
                
                var wtai_nonce = get_wp_nonce();

                var data = {
                    action: 'wtai_global_category_history',
                    pageSize: WTAI_OBJ.pageSize,
                    browsertime:offset,
                    wtai_nonce:wtai_nonce,
                    language: WTAI_OBJ.currentLanguage
                };
                if ( date_from ){
                    data['date_from'] = date_from;
                }

                if ( date_to ){
                    data['date_to'] = date_to;
                }

                if ( author ){
                    data['author'] = author;
                }

                if( $('.wtai-table-list-wrapper').find('.wtai-history-content .wtai-no-history-found').length ){
                    $('.wtai-table-list-wrapper').find('.wtai-history-content .wtai-no-history-found').remove();
                }

                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: data,
                    beforeSend: function(){
                        event.closest('.wtai-history-filter-form').find('input').prop('disabled', true );
                        event.closest('.wtai-history-filter-form').find('select').prop('disabled', true );
                        event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-history-wrapper').remove();
                        if ( event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').length > 0 ){
                            event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-token-readmore-btn').remove();
                        }
                        event.closest('.wtai-history').find('.wtai-history-content').find('.wtai-history-wrapper').remove();
                        $('.wtai-global-loader').addClass('wtai-is-active');
                    },
                    success: function(data) {
                        var hasResults = false;

                        if ( data.results && data.has_results == 'yes' ){
                            var html = '';
                            $.each(data.results, function(history_index, history_value) {
                                var record_status = history_value['record_status'];

                                html = html+'<div class="wtai-history-wrapper">';
                                html = html+'<div class="wtai-history-header-container"><div class="wtai-history-date">'+history_value['date']+'</div>';
                                
                                if( record_status == 'trash' ){
                                    html = html+'<div class="wtai-history-product-name"><span class="wtai-cwe-action-button-history-span" data-id="'+history_value['product_id']+'" data-values="'+history_value['product_data_values']+'">'+history_value['product_name']+'</span><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                                } else {
                                    html = html+'<div class="wtai-history-product-name"><a href="'+history_value['product_link']+'" class="wtai-cwe-action-button-history" data-id="'+history_value['product_id']+'" data-values="'+history_value['product_data_values']+'">'+history_value['product_name']+'</a><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                                }
                                
                                html = html+'<div class="wtai-history-author">'+history_value['action_desc']+'</div></div><div class="wtai-history-content-container">';
                                $.each(history_value['values'], function( index_key, value_details ) {
                                    var api_content_value = value_details['value'];
                                    api_content_value = $('.wtai-history-content-corrector').html( api_content_value ).html();

                                    html = html+'<div class="wtai-history-content-row">';
                                        html = html+'<div class="wtai-history-field">'+value_details['field']+'</div>';
                                        html = html+'<div class="wtai-history-text">'+api_content_value+'</div>';
                                    html = html+'</div>';
                                });
                                
                                html = html+'</div></div>';

                                hasResults = true;
                            });

                            $('.wtai-history-content-corrector').html( '' );

                            $('.wtai-table-list-wrapper')
                                .find('.wtai-history')
                                .find('.wtai-history-content')
                                .append(html);
                            
                        }
                        else{
                            $('.wtai-table-list-wrapper')
                                .find('.wtai-history')
                                .find('.wtai-history-content')
                                .append('<div class="wtai-no-history-found">' + WTAI_OBJ.noHistoryMessage + '</div>');
                        }

                        if ( data.cont_token && hasResults ){
                            var token_html = '<div class="wtai-token-readmore-wrapper"><a href="#" class="wtai-token-readmore-btn button button-primary" data-date_to="'+data.filters.endDate+'" data-author="'+data.filters.userName+'"  data-date_from="'+data.filters.startDate+'"  data-token="'+data.cont_token +'">'+WTAI_OBJ.LoadMoreHistory+'</a></div>';
                            $('.wtai-table-list-wrapper')
                                .find('.wtai-history')
                                .find('.wtai-history-content')
                                .append(token_html);
                        }
                       
                        event.closest('.wtai-history-filter-form').find('input').prop('disabled', false );
                        event.closest('.wtai-history-filter-form').find('select').prop('disabled', false );
                        event.removeClass('disabled');      
                        
                        $('.wtai-global-loader').removeClass('wtai-is-active');
                    }
                });
            } else {
                event.removeClass('disabled');
            }
        }
        e.preventDefault();
    });

    $(document).on('click', '.wtai-history.wtai-history-global .wtai-token-readmore-btn',function(e){
        var event = $(this);
        if ( ! event.hasClass('disabled') ){
            var date = new Date();
            var offset = date.getTimezoneOffset();
            var wtai_nonce = get_wp_nonce();

            var data = {
                action: 'wtai_global_category_history',
                pageSize: WTAI_OBJ.pageSize, 
                browsertime: offset,
                wtai_nonce: wtai_nonce,
                language: WTAI_OBJ.currentLanguage
            };
            if ( event.data('date_from') ){
                data['date_from'] = event.data('date_from');
            }

            if ( event.data('date_to') ){
                data['date_to'] = event.data('date_to');
            }

            if ( event.data('author') ){
                data['author'] = event.data('author');
            }

            if ( event.data('token') ){
                data['continue_token'] = event.data('token');
            }
            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: data,
                beforeSend: function(){
                    event.addClass('disabled');
                    event.html(WTAI_OBJ.loading);
                    
                },
                success: function(data) {
                    event.remove();
                    if ( data.results ){
                        var html = '';
                        $.each(data.results, function(history_index, history_value) {
                            var record_status = history_value['record_status'];
                            
                            html = html+'<div class="wtai-history-wrapper">';
                            html = html+'<div class="wtai-history-header-container"><div class="wtai-history-date">'+history_value['date']+'</div>';
                            
                            if( record_status == 'trash' ){
                                html = html+'<div class="wtai-history-product-name"><span class="wtai-cwe-action-button-history-span" data-id="'+history_value['product_id']+'" data-values="'+history_value['product_data_values']+'">'+history_value['product_name']+'</span><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                            } else {
                                html = html+'<div class="wtai-history-product-name"><a href="'+history_value['product_link']+'" class="wtai-cwe-action-button-history" data-id="'+history_value['product_id']+'" data-values="'+history_value['product_data_values']+'">'+history_value['product_name']+'</a><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                            }

                            html = html+'<div class="wtai-history-author">'+history_value['action_desc']+'</div></div><div class="wtai-history-content-container">';
                            $.each(history_value['values'], function( index_key, value_details ) {
                                var api_content_value = value_details['value'];
                                api_content_value = $('.wtai-history-content-corrector').html( api_content_value ).html();

                                html = html+'<div class="wtai-history-content-row">';
                                    html = html+'<div class="wtai-history-field">'+value_details['field']+'</div>';
                                    html = html+'<div class="wtai-history-text">'+api_content_value+'</div>';
                                html = html+'</div>';
                            });
                            
                            html = html+'</div></div>';
                        });

                        $('.wtai-history-content-corrector').html( '' );

                        $('.wtai-table-list-wrapper')
                            .find('.wtai-history')
                            .find('.wtai-history-content')
                            .append(html);
                        
                    }

                    if ( data.user_list ){
                         
                         var select_html = '';
                         $.each(data.user_list, function(index, value ) {
                            if( !$('.wtai-slide-right-text-wrapper')
                             .find('.wtai-history')
                             .find('.wtai-history-filter')
                             .find('.wtai-history-author-select')
                             .find('option[value="' + value + '"]').length ){
                                 select_html = select_html+'<option value="'+value+'">'+value+'</option>';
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
 
                         options.sort(function(a, b) {
                         var textA = $(a).text().toUpperCase();
                         var textB = $(b).text().toUpperCase();
                             return (textA < textB) ? -1 : (textA > textB) ? 1 : 0;
                         });
 
                         select.empty().append(defaultOption).append(options);
                     }

                    if ( data.cont_token ){
                        var token_html = '<div class="wtai-token-readmore-wrapper"><a href="#" class="wtai-token-readmore-btn button button-primary" data-date_to="'+data.filters.endDate+'" data-author="'+data.filters.userName+'"  data-date_from="'+data.filters.startDate+'"  data-token="'+data.cont_token +'">'+WTAI_OBJ.LoadMoreHistory+'</a></div>';
                        $('.wtai-table-list-wrapper')
                            .find('.wtai-history')
                            .find('.wtai-history-content')
                            .append(token_html);
                    }
                }
            });
        }
        e.preventDefault();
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
                var wtai_nonce = get_wp_nonce();

                if ( history_object.find('.wtai-history-content .wtai-no-history-found').length ) {
                    history_object.find('.wtai-history-content .wtai-no-history-found').remove();
                }

                setTimeout(function () {
                    $.ajax({
                        type: 'POST',
                        dataType: 'JSON',
                        url: WTAI_OBJ.ajax_url,
                        data: {
                            action: 'wtai_single_category_history',
                            category_id: $('#wtai-edit-post-id').val(),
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

                            $('.wtai-ai-logo').removeClass('wtai-hide');
                            $('.wtai-global-loader').removeClass('wtai-is-active');
                        }
                    });
                }, 300);
            }

            history_object.removeClass('wtai-pending');
        }
    };

    $(document).on('click', '.wtai-history.wtai-history-single .wtai-token-readmore-btn', function (e) {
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
            var wtai_nonce = get_wp_nonce();
            var data = {
                action: 'wtai_single_category_history',
                category_id: $('#wtai-edit-post-id').val(),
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
                }
            });
        }
        e.preventDefault();
    });

    $(document).on('click', '.wtai-history.wtai-history-single .wtai-history-filter-button', function (e) {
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

                var wtai_nonce = get_wp_nonce();

                var data = {
                    action: 'wtai_single_category_history',
                    category_id: $('#wtai-edit-post-id').val(),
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

                        $('.wtai-ai-logo').removeClass('wtai-hide');
                        $('.wtai-global-loader').removeClass('wtai-is-active');
                    }
                });
            } else {
                event.removeClass('disabled');
            }
        }
        e.preventDefault();
    });

    // rewrite_toggle_credit_behavior()
    function rewrite_button_state_behavior(){
        var hasDataText = false;
        $('#postbox-container-2').find('.wtai-metabox').each(function() {
            var content = $(this).find('.wtai-columns-1').find('.wtai-text-message').text();
            var cbChecked = $(this).find('.wtai-checkboxes').is(':checked');
           
            if ( content.trim() != '' && cbChecked ) {
                hasDataText = true;                
            }
        });

        if( ! hasDataText && $('#postbox-container-2').find('.wtai-metabox .wtai-checkboxes:checked').length ){
            $('#wtai-cta-generate-type-generate').prop('checked', true);
            $('#wtai-cta-generate-type-rewrite').prop('checked', false);
            
            $('#wtai-cta-generate-type-rewrite').prop('disabled', true);
            $('#wtai-cta-generate-type-rewrite').closest('label').addClass('disabled');

            $('.wtai-cta-type-label').text( WTAI_FILTER_OBJ.generateCTAText );

            $('.wtai-keyword-auto-generate-label .wtai-keyword-auto-generate-cb-txt').text($('.wtai-keyword-auto-generate-label').attr('data-label1'));

            setTimeout(function() {
                var tooltip_args = {
                    tooltipMessage : WTAI_OBJ.tooltipDisableRewriteMessage2,
                    showTooltip: 1
                }
                $(document).trigger('wtai_rewrite_disabled_state', tooltip_args);
            }, 300);
        }
        else{
            $('#wtai-cta-generate-type-rewrite').prop('disabled', false);
            $('#wtai-cta-generate-type-rewrite').closest('label').removeClass('disabled');

            if( window.lastGenerationTypeSelected == 'rewrite' ){
                $('#wtai-cta-generate-type-generate').prop('checked', false);
                $('#wtai-cta-generate-type-rewrite').prop('checked', true);

                $('.wtai-cta-type-label').text( WTAI_FILTER_OBJ.rewriteCTAText );
                $('.wtai-keyword-auto-generate-label .wtai-keyword-auto-generate-cb-txt').text($('.wtai-keyword-auto-generate-label').attr('data-label2'));
            } else {
                $('.wtai-cta-type-label').text( WTAI_FILTER_OBJ.generateCTAText );
                $('.wtai-keyword-auto-generate-label .wtai-keyword-auto-generate-cb-txt').text($('.wtai-keyword-auto-generate-label').attr('data-label1'));
            }

            setTimeout(function() {
                var tooltip_args = {
                    tooltipMessage : WTAI_OBJ.tooltipDisableRewriteMessage2,
                    showTooltip: 0
                }
                $(document).trigger('wtai_rewrite_disabled_state', tooltip_args);
            }, 300);
        }
    }

    $(document).on('click', '.wtai-review-check', function(){

        $('.wtai-ai-logo').addClass('wtai-hide');

        $('.wtai-review-check').prop('disabled', true );
        $('.wtai-review-check').closest('.wtai-review-wrapper').addClass('wtai-review-wrapper-disabled');

        setTimeout(function(){
            if ( ! $('.wtai-product-pager-wrapper').hasClass('wtai-page-processing') ) {
                var object = $(this);
                var value = 0;
                if ( $('.wtai-slide-right-text-wrapper').find('.wtai-review-check').is(':checked') ){
                    value = 1;
                } else {
                    value = 0;
                }
                object.prop('disabled', true );

                var date = new Date();
                var offset = date.getTimezoneOffset();

                var wtai_nonce = get_wp_nonce();

                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: {
                        action: 'wtai_category_review_check',
                        category_id:  $('#wtai-edit-post-id').val(),
                        value: value,
                        browsertime : offset,
                        wtai_nonce: wtai_nonce,
                    },
                    beforeSend: function() {
                        $('.wtai-global-loader').addClass('wtai-is-active');
                    },
                    success: function(data) {
                        if ( data.access == 1 ) {
                            object.prop('disabled', false );

                            if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                                $('.wtai-edit-product-line' ).find('#message').remove();
                            }
                            
                            if( data.api_updated == '0' ){
                                $('.wtai-review-check').prop('checked', false );

                                if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                                    $('.wtai-edit-product-line' ).find('#message').remove();
                                }
                                $('<div id="message" class="error-review-wrap error notice wtai-notice is-dismissible"><p>'+data.error_message+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                            }
                        } else {
                            $('.wtai-review-check').prop('checked', false );

                            if ( $('.wtai-edit-product-line' ).find('#message').length > 0  ){
                                $('.wtai-edit-product-line' ).find('#message').remove();
                            }
                            $('<div id="message" class="error notice wtai-notice is-dismissible"><p>'+WTAI_OBJ.access_denied+' </p></div>').insertAfter( $('.wtai-edit-product-line' ).find('.wp-header-end') );
                        }

                        $('.wtai-review-check').prop('disabled', false );
                        $('.wtai-review-check').closest('.wtai-review-wrapper').removeClass('wtai-review-wrapper-disabled');

                        $('.wtai-global-loader').removeClass('wtai-is-active');
                    }
                });
            }
        }, 300); 
    });

    $(document).on('click', '.wtai-review-wrapper label', function(e){
        var object = $(this);
        object.parent().find('input').click();
        e.preventDefault();
    });

    function get_category_formal_informal_pronouns() {
        if (typeof WTAI_OBJ !== 'undefined' && has_category_highlight_value(WTAI_OBJ.formalInformalPronouns)) {
            return WTAI_OBJ.formalInformalPronouns;
        }

        if (typeof WTAI_COMMON_OBJ !== 'undefined' && has_category_highlight_value(WTAI_COMMON_OBJ.formalInformalPronouns)) {
            return WTAI_COMMON_OBJ.formalInformalPronouns;
        }

        if (typeof WTAI_CATEGORY_BULK_OBJ !== 'undefined' && has_category_highlight_value(WTAI_CATEGORY_BULK_OBJ.formalInformalPronouns)) {
            return WTAI_CATEGORY_BULK_OBJ.formalInformalPronouns;
        }

        return {};
    }

    function has_category_highlight_value(value) {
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

    function is_formal_language_supported_for_category_highlight() {
        if (typeof WTAI_OBJ !== 'undefined' && has_category_highlight_value(WTAI_OBJ.formalLanguageSupport)) {
            return WTAI_OBJ.formalLanguageSupport == '1';
        }

        if (typeof WTAI_COMMON_OBJ !== 'undefined' && has_category_highlight_value(WTAI_COMMON_OBJ.formalLanguageSupport)) {
            return WTAI_COMMON_OBJ.formalLanguageSupport == '1';
        }

        if (typeof WTAI_CATEGORY_BULK_OBJ !== 'undefined' && has_category_highlight_value(WTAI_CATEGORY_BULK_OBJ.formalLanguageSupport)) {
            return WTAI_CATEGORY_BULK_OBJ.formalLanguageSupport == '1';
        }

        return false;
    }

    function get_pronouns_per_type( type = 'Informal' ){
        var pronounsTypeList = get_category_formal_informal_pronouns();

        var pronouns = [];
        $.each(pronounsTypeList, function( indexType, pronounData ){
            //lets get the opposite, if Formal, highlight Informal and vice versa
            if( type != indexType ){
                var pronounsList = pronounData.pronouns;

                $.each(pronounsList, function( pronounIndex, pronoun ){
                    if( pronoun.trim().toLowerCase() != '' ){
                        pronouns.push( pronoun.trim().toLowerCase() );
                    }
                });   
            }
        });

        return pronouns;
    }

    function isValidKeywordMatch( matchingWord, keywords ){
        matchingWord = matchingWord.toLowerCase();

        var validPunctuations = ['.', ',', '?', '!', ':', ';', '\'s'];
        var validMatches = [];
        // loop through valid punctuations
        for( i = 0; i < validPunctuations.length; i++ ){
            var punctuation = validPunctuations[0];
            validMatches.push( matchingWord + '' + punctuation );
        }

        var isMatch = false;
        if( keywords.includes( matchingWord ) ){
            isMatch = true;
        }
        else{
            for( x = 0; x < validMatches.length; x++ ){
                var validMatch = validMatches[x];
                if( matchingWord == validMatch ){
                    isMatch = true;
                    break;
                }
            }
        }

        return isMatch;
    }

    $(document).on('click', '.wtai-highlight-incorrect-pronouns-cb', function(){
        if( $(this).is(':checked') ) {
            highlight_pronouns('true');
        } else {
            highlight_pronouns('false');
        }
    });

    function highlight_pronouns(type) {
        if( type == 'true' ) {
            value = 1;
        } 
        else {
            value = 0;
        }

        //maybe highlight keywords and pronouns
        addHighlightKeywords();

        var wtai_nonce = get_wp_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_user_highlight_pronouns_category_check',
                value: value,
                wtai_nonce: wtai_nonce,
            },
            success: function() {
            }
        });
    }   

    /*Highlights Keyword*/
    $(document).on('click', '#wtai-highlight', function(){
        if(this.checked) {
            highlight_keywords('true');
        } else {
            highlight_keywords('false');
        }
    });

    function highlight_keywords(type) {
        if( type == 'true' ) {
            addHighlightKeywords();
            value = 1;
        } else {
            value = 0;
            removeHighlightkeywords();
        }

        var wtai_nonce = get_wp_nonce();
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_user_category_highlight_check',
                value: value,
                wtai_nonce: wtai_nonce
            },
            success: function() {
            }
        });
    }

    function is_formal_tone_selected(){
        var formal_tone_selected = false;
        if( $('.wtai-wp-filter .wtai-product-tonestyles-container .wtai-product-tones-wrap input[type="checkbox"]').length ){
            $('.wtai-wp-filter .wtai-product-tonestyles-container .wtai-product-tones-wrap input[type="checkbox"]').each(function(){
                if( $(this).is(':checked') && $(this).val().toLowerCase() == 'formal' ){
                    formal_tone_selected = true;
                }
            });
        }

        return formal_tone_selected;
    }

    $(document).on('wtaGenerateTextOthers', function(e, messageEntry){
        e.stopImmediatePropagation();

        var post_id = $('#wtai-edit-post-id').val();

        var streamStop = messageEntry.encodedMsg.stop;
        var streamRecordId = messageEntry.encodedMsg.recordId;
        var streamFieldTypeID = messageEntry.encodedMsg.streamFieldTypeID;
        var streamIndex = messageEntry.encodedMsg.index;

        if( post_id == streamRecordId ){
            //display blink cursor
            var elemID = 'wtai-wp-field-input-' + streamFieldTypeID;

            clearEditor(elemID, streamFieldTypeID);

            removeHighlightkeywordsByField( elemID );

            //disable generate button and display loader
            $('.wtai-page-generate-all').addClass('disabled');
            $('.wtai-page-generate-all').addClass('wtai-generating');
            $('.wtai-generate-cta-radio-wrap').addClass('wtai-generation-ongoing');
            show_ongoing_generation_tooltip( 'show' );

            $('.wtai-generate-wrapper .toggle').addClass('disabled');
            $('.wtai-generate-wrapper .wtai-toggle-wrapper').removeClass('open');

            var data_object = $('#postbox-container-2').find('.wtai-metabox-' + streamFieldTypeID);
            
            data_object.addClass('wtai-disabled-click');
            data_object.addClass('wtai-bulk-process');
            data_object.addClass('wtai-metabox-update');

            data_object.find('.wtai-checkboxes').prop('disabled', true );

            $('.wtai-global-loader').addClass('wtai-is-active');
            $('.wtai-ai-logo').addClass('wtai-hide');
            
            if( streamStop == true ){
                $('.wtai-page-generate-all').removeClass('disabled');
                $('.wtai-page-generate-all').removeClass('wtai-generating');
                $('.wtai-generate-cta-radio-wrap').removeClass('wtai-generation-ongoing');
                show_ongoing_generation_tooltip( 'hide' );

                $('.wtai-generate-wrapper .toggle').removeClass('disabled');

                data_object.removeClass('wtai-disabled-click');
                data_object.removeClass('wtai-bulk-process');
                data_object.removeClass('wtai-metabox-update');
                data_object.find('.wtai-generate-disable-overlay-wrap').removeClass('wtai-shown');

                data_object.find('.wtai-checkboxes').prop('disabled', false );
                
                $('.wtai-generate-text-single-' + streamFieldTypeID).attr('disabled', false);
                $('.wtai-generate-text-single-' + streamFieldTypeID).prop('disabled', false);

                //lets call the api to get the new value
                fetchFreshTextFromAPI( streamRecordId, streamFieldTypeID, true );
            }
        }
        else{
            if( $( '#the-list #wtai-table-list-' + streamRecordId ).length ){
                if( streamIndex > 0 && streamStop != true  ){
                    $( '#the-list #wtai-table-list-' + streamRecordId ).addClass('wtai-processing');
                    $( '#the-list #wtai-table-list-' + streamRecordId ).find('.wtai-cwe-selected').prop('disabled', true);
                    $( '#the-list #wtai-table-list-' + streamRecordId ).find('.wtai-cwe-selected').prop('checked', false);
                    $( '#the-list #wtai-table-list-' + streamRecordId ).find('.wtai-cwe-action-button.generate').addClass('wtai-disabled-button' );
                    $( '#the-list #wtai-table-list-' + streamRecordId ).find('.transfer_feature').addClass('wtai-disabled-button' );

                    refresh_bulk_generate_credit_count();
                }
                
                if( streamStop == true ){
                    //this enables like magic :D
                    fetchFreshTextFromAPI( streamRecordId, streamFieldTypeID, false, 0, 1, 0 );
                }
            }
        }
    });

    $(document).on('wtaEnableWTAList', function(e, messageEntry){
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

    function set_disallowed_combinations_single(){
        $(document).trigger('wtai_set_disallowed_combinations_single');
    }

    function renderSuggestedAudience( response_data ){
        var args = {
            response_data : response_data,
        }

        $(document).trigger('wtai_render_suggested_audience', args);
    }

    $(document).on('click', '.wtai-cwe-action-button-history', function(e){
        var event = $(this);
        var post_id = event.data('id');
        var post_link = event.attr('href');
        var post_name = event.text();

        $('body').removeClass('wtai-history-global-open');
        $('.wtai-main-wrapper').removeClass('wtai-history-global-open');
        $('.wtai-btn-close-history-global').css('visibility','hidden');

        $('html, body').scrollTop(0);

        topheader_post(); // maybe reposition the header on mobile when single edit product is clicked.

        $('#wpwrap').addClass('wtai-overlay');

        show_hide_global_loader('show');

        // Hide or show step options
        $('.wtai-hide-step-cb-wrap').show();
        $('.wtai-hide-step-separator').show();

        // Show restore global settings button
        $('.wtai-restore-global-settings-wrap').show();
        $('.wtai-restore-global-settings-separator').show();

        $('.wtai-post-data-json').each(function(){
            var postfield = $(this).data('postfield');

            var elementobject = $(this);
            switch( postfield ){
                case 'post_title':
                    elementobject.html( post_name );
                    break;
                case 'post_permalink':
                    elementobject.attr( 'href', post_link );
                    elementobject.html( post_link );
                    break;
                case 'post_id':
                    elementobject.attr( 'value', post_id );
                    break;
                default:
                    break;
            }
        });

        $('body').addClass('wtai-open-single-slider');

        $('#wpwrap').addClass('wtai-loader'); 
        $('.wtai-slide-right-text-wrapper').addClass('wtai-disabled-click');

        singleDataLoadedCounter = 0;

        $('.wtai-global-loader').addClass('wtai-is-active');
        $('.wtai-ai-logo').addClass('wtai-hide');

        // Load category edit content;
        get_category_edit_data( post_id, 1, 1 );

        $('body').addClass('wtai-open-single-slider');
    
        $('#wpwrap').addClass('wtai-loader'); 
        $('.wtai-slide-right-text-wrapper').addClass('wtai-disabled-click');
        
        get_category_keyword_edit_data_ajax( post_id );
    });

    $(document).on('click', '.wtai-action-bulk-image-process', function( e ){
        e.preventDefault();

        var button = $('.wtai-page-generate-all');

        var loaderEstimatedTime = $('#wtai-loader-estimated-time');
        var bulkpopupwrapper = loaderEstimatedTime.find('.wtai-bulk-popup-wrapper');
        
        if ( loaderEstimatedTime.is(':visible') ) {
            $(this).closest('.wtai-loader-generate').remove();
        }
        
        if ( loaderEstimatedTime.hasClass('no-pad-top') ) {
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

    $(document).on('click', '.wtai-action-bulk-image-process-cancel, .wtai-action-bulk-image-process-ok-cancel', function( e ){
        e.preventDefault();

        var loaderEstimatedTime = $('#wtai-loader-estimated-time');
        var bulkpopupwrapper = loaderEstimatedTime.find('.wtai-bulk-popup-wrapper');
        
        if ( loaderEstimatedTime.is(':visible') ) {
            $(this).closest('.wtai-loader-generate').remove();
        }
        
        if ( loaderEstimatedTime.hasClass('no-pad-top') ) {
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
        show_ongoing_generation_tooltip( 'hide' );

        get_category_edit_data( product_id, 0, 0 );

        $('.wtai-image-alt-metabox').removeClass('wtai-error-upload');

        var button = $('.wtai-page-generate-all');
        button.removeClass('disabled');
        button.removeClass('wtai-generating');

        //disable grid checkbox
        if( $('#the-list tr#wtai-table-list-' + product_id).length > 0 ){
            $('#the-list tr#wtai-table-list-' + product_id).find('.wtai-cwe-selected').prop('disabled', false );
            $('#the-list tr#wtai-table-list-' + product_id).find('.wtai-cwe-action-button.generate').removeClass('wtai-disabled-button');
            $('#the-list tr#wtai-table-list-' + product_id).find('.wtai-cwe-action-button.transfer').removeClass('wtai-disabled-button');
            $('#the-list tr#wtai-table-list-' + product_id).removeClass('wtai-processing');
        }

        $('#wtai-confirmation-proceed-image-loader .wtai-error-message-container').html( '' );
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

    function set_representative_product_count(){
        var count = $('.wtai-representative-product-items-list .wtai-representative-product-item').length;
        $('.wtai-representative-product-counter-wrap .wtai-rpc-item-count').html( count );

        // Disable product research if there are no representative products.
        disable_product_research();
    }

    function show_rep_product_tooltip( display = '' ){
        load_representative_product_tooltip();
        
        if( display == 'show' ){
            $('.wtai-representative-product-input-wrap').tooltipster('enable');
        }
        else{
            $('.wtai-representative-product-input-wrap').tooltipster('disable');
        }
    }

    load_representative_product_tooltip();
    function load_representative_product_tooltip(){
        try{ 
            $('.wtai-representative-product-input-wrap').each(function(){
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

                $(this).hover(function(){
                    $(this).attr('tooltip-data', $(this).attr('title'));
                    $(this).removeAttr('title');
                  }, function(){
                    $(this).attr('title', $(this).attr('tooltip-data'));
                    $(this).removeAttr('tooltip-data');
                });
    
                //disable this by default
                $(this).tooltipster('disable');
            });
        }
        catch( err ){
        }
    }

    $(document).on('change', '.wtai-category-image-selection-cb', function(){
        var is_checked = 0;
        if( $(this).is(':checked') ){
            is_checked = 1;
        }

        var wtai_nonce = get_wp_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_set_category_image_state',
                is_checked: is_checked,
                wtai_nonce: wtai_nonce
            },
            success: function(data) {
            }
        });
    });

    // Event after reset global settings
    $(document).on('wtai_reset_global_settings', function(e, data){
        e.stopImmediatePropagation();

        if ( $('#wtai-category-image-selection-cb').length ) {
            $('#wtai-category-image-selection-cb').prop('checked', true).trigger('change');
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
    });

    function displayImageLoaderProgressBar( display = true, labelText = '', addToProgress = true, maxProgress = 2, state = '' ){
        $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-cta-wrap-wrap').hide();
        $('.wtai-single-edit-progress-bar-wrap .wtai-main-loading').removeClass('wtai-failed');

        // Set the progress bar label text.
        if( labelText != '' ){
            $('.wtai-single-edit-progress-bar-wrap .wtai-single-edit-progress-bar-text').html( labelText );
        }

        // Set the icon class.
        $('.wtai-single-edit-progress-bar-wrap .wtai-se-progress-icon').removeClass( 'wtai-done' );
        $('.wtai-single-edit-progress-bar-wrap .wtai-se-progress-icon').removeClass( 'wtai-error' );

        if( addToProgress ){
            var currentProgress = $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-progress');
            
            // Set the progress bar.
            if( isNaN( currentProgress ) ){
                currentProgress = 1;
            }

            if( state == 'initial' ){
                currentProgress = 0;
            }

            var per = (parseInt(currentProgress) / parseInt(maxProgress)) * 100;
            if ( per > 100 ) {
                per = 100;
            }

            if( state == 'done' ){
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

        if( display ){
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

    $(document).on('wtai_load_grid_api_values', function(e, record_ids = [], from_bulk = false, sync_dates = 0, from_reloader_queue = false, force_load_ko_data = false, load_transfer_data = false, refresh_credits = 0 ) {
        e.stopImmediatePropagation();

        load_grid_api_values( record_ids, from_bulk, sync_dates, from_reloader_queue, force_load_ko_data, load_transfer_data, refresh_credits );
    });

    function load_grid_api_values( record_ids = [], from_bulk = false, sync_dates = 0, from_reloader_queue = false, force_load_ko_data = false, load_transfer_data = false, refresh_credits = 0 ) {
        if (record_ids.length <= 0) {
            return;
        }

        if( $('.wtai-list-table tbody tr td.wtai-delayed-text-load-content').length > 0 ){
            $('.wtai-list-table tbody tr td.wtai-delayed-text-load-content').text(WTAI_OBJ.loading + '...');
        }

        var wtai_nonce = get_wp_nonce();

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

        var load_transfer_data_int = 0;
        if( load_transfer_data == true ){
            load_transfer_data_int = 1;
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
                    record_type: 'category',
                    wtai_nonce: wtai_nonce,
                    check_ko_in_progress: check_ko_in_progress,
                    sync_dates: sync_dates,
                    wtai_language: WTAI_OBJ.currentLanguage,
                    load_transfer_data: load_transfer_data_int,
                    refresh_credits: refresh_credits,
                },
                success: function (response) {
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
                                $('#wtai-table-list-' + record_id).find('.wtai-cwe-selected').prop('disabled', false);
                            }
                        });
                    });

                    var ko_in_progress_ids = response.ko_in_progress_ids;
                    $.each(ko_in_progress_ids, function (index, record_id) {
                        if ($('.wtai-list-table tbody tr#wtai-table-list-' + record_id).length > 0) {
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).addClass('wtai-ko-processing');
                            $('.wtai-list-table tbody tr#wtai-table-list-' + record_id).find('.wtai-cwe-selected').prop('disabled', true);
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

    $(document).on('wtaiDisplayKeywordDrawerAfterGenerate', function (e, messageEntry) {
        displayKeywordDrawerAfterGenerate( messageEntry, true );
    });

    function displayKeywordDrawerAfterGenerate( messageEntry, forceDisplay = false ){
        var page_analysis_status = $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis');

        if( page_analysis_status == '0' && ! forceDisplay ){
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

        //console.log('display KO messageEntry', messageEntry);

        var recordId = messageEntry.encodedMsg.recordId;
        var post_id = $('#wtai-edit-post-id').val();

        if (recordId == post_id) {
            var maxProgressBarCount = $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-max-progress');

            //displayImageLoaderProgressBar( true, WTAI_OBJ.displayKOResultLabel, true, maxProgressBarCount, 'done' );

            var after_generate_args = {
                generate_error: singleGenerationErrorFields
            }

            $(document).trigger('wtai_after_keyword_analysis_generate', after_generate_args);
        }
    }

    function displayKeywordDrawerAfterGenerateV2( forceDisplay = false ){
        var page_analysis_status = $('.wtai-page-generate-all').attr('data-is-doing-keyword-analysis');

        if( page_analysis_status == '0' && ! forceDisplay ){
            return;
        }

        if( $('#wtai-edit-post-id').length <= 0 ){
            return;
        }

        if( parseInt( $('#wtai-edit-post-id').val() ) <= 0 || $('#wtai-edit-post-id').val() == '' ){
            return;
        }

        var generate_after_ko_enabled = $('.wtai-keyword-auto-generate-cb').is(':checked');

        //console.log('generate_after_ko_enabled', generate_after_ko_enabled);

        if( generate_after_ko_enabled == true ){
            $('#wtai-confirmation-proceed-image-loader').hide();
            $('#wtai-confirmation-proceed-image-bulk-loader').hide();
            $('.wtai-single-edit-progress-bar-wrap').hide();

            popupGenerateCompleted('show', singleGenerationErrorFields);

            var after_generate_args = {
                generate_error: singleGenerationErrorFields
            }

            $(document).trigger('wtai_after_keyword_analysis_generate_reload_ko', after_generate_args);
            
            return;
        }

        //console.log('display KO messageEntry', messageEntry);

        var post_id = $('#wtai-edit-post-id').val();

        var maxProgressBarCount = $('.wtai-single-edit-progress-bar-wrap .wtai-loading-loader-wrapper').attr('data-max-progress');

        //displayImageLoaderProgressBar( true, WTAI_OBJ.displayKOResultLabel, true, maxProgressBarCount, 'done' );

        var after_generate_args = {
            generate_error: singleGenerationErrorFields
        }

        $(document).trigger('wtai_after_keyword_analysis_generate', after_generate_args);
    }

    function handleKeywordOptimizationActions( is_enabled = true ){
        if( is_enabled ){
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
    }

    $(document).on('wtaiResetKOGenerateFailedFields', function (e) {
        resetKOGenerateFailedFields();
    });

    function resetKOGenerateFailedFields(){
        var button = $('.wtai-page-generate-all');

        // Check if generate after KO is enabled.
        var auto_generate_after_ko = $('.wtai-keyword-auto-generate-cb:not(:disabled)').is(':checked') ? 1 : 0;
        var is_doing_keyword_analysis = parseInt(button.attr('data-is-doing-keyword-analysis'));

        if (isNaN(is_doing_keyword_analysis)) {
            is_doing_keyword_analysis = 0;
        }

        if( auto_generate_after_ko == 1 && is_doing_keyword_analysis == 1 ){
            var generationType = $('input[name="wtai_cta_generate_type"]:checked').val();

            var rewriteText = '0';
            if ('rewrite' == generationType) {
                rewriteText = '1';
            }
            
            var product_id = $('#wtai-edit-post-id').val();

            var fieldsToProcessSequence = ['page_title', 'page_description', 'category_description', 'open_graph'];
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

            //console.log("fieldsToProcess FAILED ", fieldsToProcess);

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
            enforce_disabled_seo_metaboxes();

            if( fetchFreshTextValues ){
                fetchFreshTextFromAPI(product_id, '', true, 1, 0, 1, 1, false);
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

    $(document).on('wtai_single_edit_update_highlighted_keywords', function (e) {
        //console.log('UPDATED HIGHLIGHTED KEYWORDS');

        addHighlightKeywords();
    });

    $(document).on('keydown keyup change', '.wtai-additional-prompt-wrap .wtai-max-length-field', function () {
        var xval = $(this).val();
        var charLength = xval.length;

        $(this).closest('.wtai-additional-prompt-wrap').find('.wtai-char-count-wrap .wtai-additional-prompt-count').html(charLength);
    });

    $(document).on('blur', '.wtai-additional-prompt-field', function () {
        var xval = $(this).val();
        var record_id = $('#wtai-edit-post-id').val();
        var record_type = 'category';

        var wtai_nonce = get_wp_nonce();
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
            }
        });

    });

    $(document).on('wtaiRefreshEditTextValuesStart', function (e, args) {
        //console.log('wtaiRefreshEditTextValuesStart', args);
        refreshEditTextValuesStart(args);
    });

    function refreshEditTextValuesStart(args){
        //console.log('refreshEditTextValuesStart', args);
        var recordId = args.recordId;
        var recordType = args.recordType;

        if( recordType != 'category' ){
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

    $(document).on('wtaiRefreshEditTextValuesStop', function (e, args) {
        //console.log('wtaiRefreshEditTextValuesStop', args);
        refreshEditTextValuesStop(args);
    });

    function refreshEditTextValuesStop(args){
        //console.log('refreshEditTextValuesStop', args);
        var recordId = args.recordId;
        var recordType = args.recordType;

        if( recordType != 'category' ){
            return;
        }

        if( $('#wtai-edit-post-id').length > 0 && parseInt(recordId) == parseInt($('#wtai-edit-post-id').val()) ){            
            var button = $('.wtai-page-generate-all');

            var product_id = $('#wtai-edit-post-id').val();

            var fieldsToProcessSequence = ['page_title', 'page_description', 'category_description', 'open_graph'];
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
            enforce_disabled_seo_metaboxes();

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

            fetchFreshTextFromAPI(recordId, recordType, true, 1, 0, 1, 1);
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

    $(document).on('click', '.wtai-action-image-process-cancel', function(){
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
            $('.wtai-action-bulk-image-process-bulk-cancel').trigger('click');
        }

        if( processImageSingleAJAX != null ){
            processImageSingleAJAX.abort();
        }

        // Abort all running ajax with action wtai_preprocess_category_images.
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

        $('.wtai-bulk-button-transfer-text').removeClass('wtai-disabled-during-generation');

        $('.wtai-top-loader-current-status-txt').html( '' );

        //setTimeout(() => {
            // Hide the global loader.
            $('.wtai-ai-logo').removeClass('wtai-hide');
            $('.wtai-global-loader').removeClass('wtai-is-active');
        //}, 3500);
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

    function add_hover_preview_tooltip_in_grid( field_value, field_name, product_id ){
        var field_td_hover_class = '';
        var hoverClassAdded = false;

        // Check if the field value has ... or &hellip;
        if( wtaiHasAnyEllipsis( field_value ) ){
            field_td_hover_class = 'tooltip_hover';
            hoverClassAdded = true;
        }

        if( hoverClassAdded ){
            $('.wtai-list-table tbody tr#wtai-table-list-' + product_id + ' td.' + field_name).addClass(field_td_hover_class);
            $('.wtai-list-table tbody tr#wtai-table-list-' + product_id + ' td.' + field_name).tooltipster(tooltipster_var);
        }

        tooltipster_callback();
    }

    $('#current-page-selector').keypress(function (event) {
        var pageNumber = $(this).val();
        if (event.keyCode === 13) {
            $('form.wtai-wp-table-list-filter').find('#wtai-filter-paged').val(pageNumber);
            $('form.wtai-wp-table-list-filter').submit();
        }
    });

    $(document).on('change', '.wtai-product-research-enabled-single', function(e){
        var is_checked = $(this).prop('checked');
        var product_research_enabled = is_checked ? 'yes' : 'no';

        var wtai_nonce = get_wp_nonce();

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
            }
        });
    });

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

        ajaxRequests.forEach(request => {
            if (request && request.state() === 'pending') {
                request.abort();
            }
        });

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

        if (textStatus !== 'abort') {
            //console.log('AJAX Error:', textStatus, errorThrown);
        }
        // Cleanup any related resources
        clearAjaxRequests();
    }

    // trigger popupGenerateCompleted
    $(document).on('wtai_hide_popup_generate_completed.wtai', function (e) {
        e.stopImmediatePropagation();

        popupGenerateCompleted('hide');
    });

    $(document).on('wtaStreamingConnected.wtai', function (e) {
        e.stopImmediatePropagation();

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

    function maybe_reload_process_image_upload(){
        if( $('#wtai-confirmation-proceed-image-loader').is(':visible') ){
            //console.log('Confirmation invalid image popup is visible - skipping reload');
            return;
        }

        var is_single_page = false;
        if( $('#wtai-edit-post-id').val() != '' && parseInt( $('#wtai-edit-post-id').val() ) > 0 ){
            is_single_page = true;
        }

        if( ! is_single_page ){
            return;
        }

        if( $('#wtai-preprocess-image-loader').is(':visible') && $('#wpcontent').hasClass('preprocess-image') ){
            var post_ids = $('#wtai-preprocess-image-loader').attr('data-post-ids');
            var altimages = $('#wtai-preprocess-image-loader').attr('data-altimages');
            var includeFeaturedImage = $('#wtai-preprocess-image-loader').attr('data-include-featured-image');
            var is_doing_ko_analysis = $('#wtai-preprocess-image-loader').attr('data-is-doing-ko-analysis');
            var parentModal = $('.wtai-tb-window-modal-generate');
            var bulk_modal_type = $('#wtai-preprocess-image-loader').attr('data-bulk-modal-type');
            var batch_no = parseInt( $('#wtai-preprocess-image-loader').attr('data-batch-no') );
            var type = $('#wtai-preprocess-image-loader').attr('data-type');
            var generate_only = parseInt( $('#wtai-preprocess-image-loader').attr('data-generate-only') );

            var altimagesList = altimages != '' ? altimages.split(',') : [];

            if( batch_no > 1 ){
                altimagesList = [];
            }

            //console.log('resume image processing ' + type);

            if( type == 'single' ){
                if( processImageSingleAJAX != null && processImageSingleAJAX ){
                    //console.log('bypass if already processing ' + type + ' image process in the middle.');
                    processImageSingleAJAX.abort();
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
        if( $('#wtai-product-generate-completed').is(':visible') 
            || $('#wtai-preprocess-image-loader').is(':visible') 
            || $('#wtai-confirmation-proceed-image-loader').is(':visible') 
            || $('#wtai-confirmation-proceed-image-bulk-loader').is(':visible') ){
            // Skip this.
            return;
        }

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

        if( $('#wtai-edit-post-id').length > 0 && $('#wtai-record-type').length > 0 ){
            if( $('.wtai-global-loader').hasClass('wtai-is-active') && ( $('.wtai-metabox.wtai-bulk-process').length > 0 || $('.wtai-alt-writetext-metabox.wtai-disabled-click').length > 0 ) ){
                //console.log('WriteText.ai: Single generate and generate + KO events conditions met - reloading');

                check_single_generate_status();
            } else if( $('.wtai-single-edit-progress-bar-wrap').is(':visible') ){
                //console.log('WriteText.ai: Single KO only event conditions met - reloading');
                check_single_ko_only_status();
            }
        }
    }

    function check_single_generate_status(){
        if( $('.wtai-keyword-pipeline-main-wrap').hasClass('wtai-keyword-pipeline-main-wrap-open') ){
            return;
        }

        if( $('#wtai-product-generate-completed').is(':visible') ){
            return;
        }

        var recordId = $('#wtai-edit-post-id').val();
        var recordType = $('#wtai-record-type').val();
        var wtai_nonce = get_wp_nonce();
        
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

        var recordId = $('#wtai-edit-post-id').val();
        var recordType = $('#wtai-record-type').val();
        var wtai_nonce = get_wp_nonce();

        if( checkSingleKOOnlyStatusAJAX != null ){
            checkSingleKOOnlyStatusAJAX.abort();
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

    $(document).on('change', '.wtai-templates-filter-rd', function() {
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

    $(document).on('wtaEnableWTACompletedList.wtai', function (e, messageEntry) {
        //console.log('wtaEnableWTAList', messageEntry);
        e.stopImmediatePropagation();   

        var completedIds = messageEntry.encodedMsg.completedIds;
        var queuedIds = messageEntry.encodedMsg.queuedIds;
        var bulk_completed = parseInt( messageEntry.encodedMsg.completed );
        var bulk_total = parseInt( messageEntry.encodedMsg.total );
        var requestStatus = messageEntry.encodedMsg.status;
        var subType = messageEntry.encodedMsg.subType;

        if( requestStatus == 'Failed' || requestStatus == 'Cancelled' ) {
            // Loop queued ids and enable the table list item.
            $.each(queuedIds, function (index, productID) {
                if ($('#the-list #wtai-table-list-' + productID).length) {
                    $('#the-list #wtai-table-list-' + productID).removeClass('wtai-processing');
                    $('#the-list #wtai-table-list-' + productID).find('.wtai-cwe-selected').prop('disabled', false);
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
            var batchSize = 10;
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
                            load_grid_after_bulk_values(toProcessIds, false, load_ko_data);
                            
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
            }

            //console.log('LEFTOVER > toProcessIds', toProcessIds);

            // In case of leftover items that didn't hit the exact batchSize threshold
            if (toProcessIds.length > 0) {
                //console.log('DO PROCESS > toProcessIds', toProcessIds);

                load_grid_after_bulk_values(toProcessIds, false, load_ko_data, load_transfer_data);
            }
        }
    });

    setScreenOptionMaxValue();
    function setScreenOptionMaxValue(){
        if( $('#wtai_category_list_per_page').length > 0 ){
            $('#wtai_category_list_per_page').attr('max', WTAI_OBJ.maxPageLimitGrid);
        }
    }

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
        enforce_disabled_seo_metaboxes();

        $('.wtai-page-generate-all').removeClass('wtai-pre-process-image-done');

        button.removeClass('disabled');
        button.removeClass('wtai-proceed');

        $('.wtai-checkboxes-all').removeClass('disabled');
        $('.wtai-checkboxes-all').prop('disabled', false);
        $('.wtai-review-check').prop('disabled', false);
        $('.wtai-review-check').prop('checked', false);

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

        var wtai_nonce = get_wp_nonce();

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

    function disable_product_research(){
        var representative_products_count = $('.wtai-representative-product-items-list .wtai-representative-product-item').length;
        var $researchToggle = $('#wtai-product-research-enabled-single');
    
        if( representative_products_count > 0 ){
            $researchToggle.prop('disabled', false).show();
            $('.wtai-category-product-research-inner').removeClass('wtai-product-research-disabled');
            $('.wtai-product-research-enabled-single-mask').hide();
        } else {
            $researchToggle.prop('disabled', true).hide();
            $('.wtai-category-product-research-inner').addClass('wtai-product-research-disabled');
            $('.wtai-product-research-enabled-single-mask').show();
        }
    
        load_disabled_product_research_tooltip();
    }

    function load_disabled_product_research_tooltip(){
        try{
            $('.wtai-category-product-research-inner').each(function(){
                if ($(this).hasClass('tooltipstered')) {
                    $(this).tooltipster('destroy');
                }
    
                $(this).tooltipster({
                    'theme': 'tooltipform-default',
                    'position': 'bottom',
                    'arrow': true,
                    debug: false,
                    contentAsHTML: true,
                    trigger: 'custom',
                    triggerOpen: { mouseenter: true, click: true, touchstart: true, tap: true },
                    triggerClose: { mouseleave: true, tap: true, touchleave: true, scroll: true }
                });
    
                $(this).hover(function(){
                    $(this).attr('tooltip-data', $(this).attr('title'));
                    $(this).removeAttr('title');
                }, function(){
                    $(this).attr('title', $(this).attr('tooltip-data'));
                    $(this).removeAttr('tooltip-data');
                });
    
                if ($(this).hasClass('wtai-product-research-disabled')) {
                    var tooltipContent = WTAI_OBJ.productResearchDisabledTooltip;
                    $(this).tooltipster('content', '<div class="wtai-product-research-disabled-tooltip-content">' + tooltipContent + '</div>');
                    $(this).tooltipster('enable');
                } else {
                    $(this).tooltipster('disable');
                }
            });
        } catch(err){}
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

        var wtai_nonce = get_wp_nonce();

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
            error: function (xhr) {
                $('.wtai-templates-options-wrap').removeClass('wtai-loading');
                handleAjaxError(xhr);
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
                wtai_nonce: get_wp_nonce(),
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
});

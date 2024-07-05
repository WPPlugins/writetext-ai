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
    var semanticKeywordSelectAJAX = null;
    var productEditFormHtml = '';
    var singleGenerationErrorFields = [];
    var completeWriting = null;
    var recordSingleProductAttr = null;
    var lastGenerationTypeSelected = null;
    var keywordIdeasSortFilterAJAX = null;
    var keywordStartAnalysisAJAX = null;
    var ajaxBulkRequests = [];

    // Initialize image alt text objects
    reset_image_alt_local_data();
    reset_image_bulk_alt_local_data();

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

        if (screenWidth >= 768 && screenWidth < 1024) {
            bodyClass = 'wtai-iPad';
        } else if (screenWidth < 768) {
            bodyClass = 'wtai-mobile';
        }

        $('body').addClass(bodyClass);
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

    if( $('.writetext-slide-right-text-wrapper').length ){
        productEditFormHtml = '<div class="writetext-slide-right-text-wrapper writetext-main">' + $('.writetext-slide-right-text-wrapper').html() + '</div>';
    }

    $(document).on('click', function(e){
        if ( $(e.target).closest('.tone_and_styles_select').length == 0  ) {
            var force_close_tone_select = false;
            if( $(e.target).hasClass( 'wta-premium-modal-overlay-wrap' ) || $(e.target).closest('.wta-premium-modal-wrap').length > 0 ){
                force_close_tone_select = true;
            }

            if ( $('.tone_and_styles_select').hasClass('active') && force_close_tone_select == false ) {
                $('.tone_and_styles_select').removeClass('active');
            }
        }

        if ( $(e.target).closest('.sort-ideas-btn.sort-style2').length == 0  ) {
            if ( $('.sort-idea-filter-wrap').hasClass('active') ) {
                $('.sort-idea-filter-wrap').removeClass('active');
            }
        }
        //added by mcr
        if ($(e.target).closest('.sort-volume_difficulty-select').length == 0) {
            if ($('.volume-difficulty_dropdown').hasClass('active')) {
                $('.volume-difficulty_dropdown').removeClass('active');
            }
        }
        if ( $(e.target).closest('.writetext-slide-right-text-wrapper').length == 0 && $(e.target).closest('#product-edit-cancel').length == 0 && 
            $(e.target).closest('#product-generate-forced').length == 0 && $(e.target).closest('#product-generate-completed').length == 0 && 
            $(e.target).closest('#loader-estimated-time').length == 0 && $(e.target).closest('#wpwrap').length > 0 && 
            $('#wpwrap').hasClass('loader') && ! $('body').hasClass('history-open') ) {
            //  $('.writetext-slide-right-text-wrapper').find('.header-slider').find('.close.dashicons').click();
        }

        if( ( $(e.target).closest('#sel_writetext_status').length <= 0 ) && $(e.target).closest('#wpwrap').length && $('.writetext_status-checkbox-options').hasClass('open') ) {
            $('#sel_writetext_status > div.select').trigger('click');
        }  
        
        if ( $(e.target).closest('.postbox-process-wrapper').length == 0  ) {
            if ( $('.postbox-process-wrapper').hasClass('open') ) {
                $('.postbox-process-wrapper').removeClass('open');
            }
        }
    });

    var wtaKeywordScrollTimer = null;
    var wtaDoingKeywordScroll = false;
    $('.writetext-slide-right-text-wrapper .wta-keyword').scroll( function(){     
        wtaDoingKeywordScroll = true;

        if(wtaKeywordScrollTimer !== null) {
            clearTimeout(wtaKeywordScrollTimer);        
        }

        wtaKeywordScrollTimer = setTimeout(function() {
            wtaDoingKeywordScroll = false;
        }, 500);
    });

    var wtaHistoryScrollTimer = null;
    var wtaDoingHistoryScroll = false;
    $('.writetext-slide-right-text-wrapper .wta-history').scroll( function(){     
        wtaDoingHistoryScroll = true;

        if(wtaHistoryScrollTimer !== null) {
            clearTimeout(wtaHistoryScrollTimer);        
        }

        wtaHistoryScrollTimer = setTimeout(function() {
            wtaDoingHistoryScroll = false;
        }, 500);
    });

    var wtaHistoryGlobalScrollTimer = null;
    var wtaDoingHistoryGlobalScroll = false;
    $('.writetext-table-list-wrapper .wta-history').scroll( function(){     
        wtaDoingHistoryGlobalScroll = true;

        if(wtaHistoryGlobalScrollTimer !== null) {
            clearTimeout(wtaHistoryGlobalScrollTimer);        
        }

        wtaHistoryGlobalScrollTimer = setTimeout(function() {
            wtaDoingHistoryGlobalScroll = false;
        }, 500);
    });

    $(document).on('mouseup', function(e){        
        var kw_con = $('.wta-keyword');
        var kw_btn_lp = $('.link-preview');
        var kw_btn_hist = $('.history');
        var kw_btn_close = $('.writetext-slide-right-text-wrapper .close');

        if ( !kw_btn_hist.is(e.target) && !kw_btn_close.is(e.target) && kw_con.has(e.target).length === 0 && $('body').hasClass('keyword-open') &&
            !kw_btn_lp.is(e.target) && kw_btn_lp.has(e.target).length === 0 && $('body').hasClass('keyword-open') && wtaDoingKeywordScroll == false ){
            
            $('.btn-close-keyword').trigger('click');
        }

        var con_hist = $('.wta-history'); //popup div
        var con_btn_lp = $('.link-preview'); //button
        var con_hist_date = $('.ui-datepicker'); //date picker element
        
        if ( !con_hist_date.is(e.target) && con_hist.has(e.target).length === 0 && $('body').hasClass('history-open') && 
            !con_btn_lp.is(e.target) && con_btn_lp.has(e.target).length === 0 && $('body').hasClass('history-open') && 
            !con_hist_date.is(e.target) && con_hist_date.has(e.target).length === 0 && wtaDoingHistoryScroll == false ){
            $('.writetext-slide-right-text-wrapper .history').trigger('click'); // closing popup
        }

        if ( con_hist.has(e.target).length === 0  && $('body').hasClass('historyglobal-open') && !con_hist_date.is(e.target) && con_hist_date.has(e.target).length === 0 && wtaDoingHistoryGlobalScroll == false ){
            $('.writetext-table-list-wrapper .historyglobal').trigger('click');
        }

        var tooltip = $('.tooltip');
        if ( !tooltip.is(e.target) && tooltip.has(e.target).length === 0 ) {
            $('.tooltip').removeClass('hover');
        }

        var review_checking = $('.wta-rewrite-checking-label');
        if ( !review_checking.is(e.target) && review_checking.has(e.target).length === 0 ) {
            $('.wta-rewrite-checking-label').removeClass('hover');
        }

    });
    
    var tooltipster_var = {
        content: WTAI_OBJ.loading+'...',
        position: 'top',
        interactive: true,
        //offsetX: '-200px',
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
            $('.tooltipster-base').removeClass('wta-list-hover');
        },
        functionBefore: function(origin) {
            var rowevent = origin._$origin.closest('tr');
            var colgrp = origin._$origin.attr('data-colgrp');
            var wta_value = rowevent.find('.wta_'+colgrp).attr('data-text');
            var wta_label = rowevent.find('.wta_'+colgrp).attr('data-colname');
            var value = rowevent.find('.'+colgrp).attr('data-text');
            var label = rowevent.find('.'+colgrp).attr('data-colname');
            var wtai_nonce = get_product_bulk_nonce();
            if (  typeof value === 'undefined'  ) {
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
                    success: function(data) {
                        var  res_text = '';
                        if (data.text === undefined || data.text === null) {
                            res_text = '';
                        }  else {
                            res_text = data.text;
                        }
                        rowevent.find('.'+colgrp).attr('data-text', res_text );
                        var html = html_tooltip (wta_label, wta_value, label, res_text );
                        $('.tooltipster-base').find('.tooltipster-content').html(html);
                    }
                });
            } else {
                var html = html_tooltip (wta_label, wta_value, label, value );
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

    $('.tooltip-help-transfer').each(function(){
        if( $(this).hasClass('enabled_button') ) {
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
            $(this).attr('disabled','true');
        }
        $(this).hover(function(){
            $(this).attr('tooltip-data', $(this).attr('title'));
            $(this).removeAttr('title');
          }, function(){
            $(this).attr('title', $(this).attr('tooltip-data'));
            $(this).removeAttr('tooltip-data');
        });
    });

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

        $('.wta-generating-cta-overlay').each(function(){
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

    load_keyword_filter_tooltip();

    function load_keyword_filter_tooltip(){
        try{ 
            $('.wta-keyword-input').each(function(){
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

        try{ 
            $('.semantic-keyword-counter-wrap').each(function(){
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

    function show_ongoing_generation_tooltip( display = '' ){
        var generationType = $('input[name="wta_cta_generate_type"]:checked').val();
        var elem = 'wta-generating-cta-overlay-rewrite';
        if( generationType == 'rewrite' ){
            elem = 'wta-generating-cta-overlay-generate';
        }

        if( display == 'show' ){
            $('.' + elem).tooltipster('enable');
        }
        else{
            $('.' + elem).tooltipster('disable');
        }
    }

    function show_keyword_input_tooltip( display = '' ){
        if( display == 'show' ){
            $('.wta-keyword-input').tooltipster('enable');
        }
        else{
            $('.wta-keyword-input').tooltipster('disable');
        }
    }

    function show_semantic_keyword_tooltip( display = '' ){
        if( display == 'show' ){
            $('.semantic-keyword-counter-wrap').tooltipster('enable');
        }
        else{
            $('.semantic-keyword-counter-wrap').tooltipster('disable');
        }

        $('.semantic-keywords-wrapper-list-wrapper .semantic-keyword').each(function(){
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

            if( display == 'show' && $(this).hasClass('max-reached') ){
                //disable this by default
                $(this).tooltipster('enable');
            }
            else{
                $(this).tooltipster('disable');
            }
        });
    }

    function show_semantic_keyword_tooltip( display = '' ){
        if( display == 'show' ){
            $('.semantic-keyword-counter-wrap').tooltipster('enable');
        }
        else{
            $('.semantic-keyword-counter-wrap').tooltipster('disable');
        }

        $('.semantic-keywords-wrapper-list-wrapper .semantic-keyword').each(function(){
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

            if( display == 'show' && $(this).hasClass('max-reached') ){
                //disable this by default
                $(this).tooltipster('enable');
            }
            else{
                $(this).tooltipster('disable');
            }
        });
    }

    //bulk-tooltip-generate-filter
    load_bulk_generate_filter_tooltip();
    function load_bulk_generate_filter_tooltip(){
        try{ 
            $('.bulk-tooltip-generate-filter').each(function(){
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
        catch( err ){
        }

        try{ 
            $('.wta-featured-product-image-label').each(function(){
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
        catch( err ){
        }
    }

    load_wta_max_day_tooltip();

    function load_wta_max_day_tooltip(){
        $('.no_activity_days').each(function(){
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

            //disable this by default
            //$(this).tooltipster('disable');
        });
    }
    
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
                $(this).closest('.wta-history-filter-form').find('.history-date-to').datepicker('option', 'minDate', dateText);
                $(this).closest('.wta-filter-date').find('.filter-date-to').datepicker('option', 'minDate', dateText);
            }
        },
        onClose: function(selectedDate) {
            var field = $(this).attr('data-field');
            if (selectedDate == '' && field == 'from' ) {
                // Clear the minimum date of the end datepicker if the start datepicker is cleared
                $(this).closest('.wta-history-filter-form').find('.history-date-to').datepicker('option', 'minDate', null);
            }
        },
        maxDate: new Date() // Today's date
    };

    if ( $('.wta-filter-date').find('.calendarfield').find('.filter-date').length > 0 ){
        $('.wta-filter-date').find('.calendarfield').find('.filter-date').datepicker(date_picker_params);
    }

    if ( $('.wta-history').find('.calendarfield').find('.history-date').length > 0 ){
        $('.wta-history').find('.calendarfield').find('.history-date').datepicker(date_picker_params);
    }

    $(document).on('click', '.wta-history .wta-history-header-container', function(e){
        $(this).closest('.wta-history-wrapper').toggleClass('active');
        e.preventDefault();
    });

    $(document).on('click', '.product-pager-wrapper .button', function(e){
        if( $(this).hasClass('disabled-nav') ){
            return;
        }

        var button = $(this);

        var number_of_changes_unsave = checkChanges( 'nav' );
        if ( number_of_changes_unsave > 0 ) {
            var type = '';
            if ( button.hasClass('button-prev')){
                type = 'prev';
            } else {
                type = 'next';
            }
            popupUnsaved(type);
            return false;
        } 

        prev_next_to_button(button);
        e.preventDefault();
    });

    (function($) {
        $.fn.hasScrollBar = function() {
            return this.get(0).scrollHeight > this.height();
        };
    })(jQuery);
    
    $( document ).on( 'tinymce-editor-init', function (event, editor) {
		editor.on( 'change keyup', function () {
            var type = '';
            var editor_id = '';
            if ( $('.wta_bulk_process').length == 0) {
                editor_id = editor.id;
                type = editor_id.replace('field-input-','');
                if ( $('#product-details-'+type).length > 0 && 
                    ! $('#product-details-'+type).hasClass('metabox-update') )  {
                    $('#product-details-'+type).addClass('metabox-update');
                }   
            }

            //var new_content = wp.editor.getContent(editor.id); // Visual tab is active;
            var new_content = tinymce.get(editor.id).getContent( { format: 'raw' } ); // Visual tab is active;
            $('#'+editor.id).closest('.postbox').find('.data-newtext').remove();
            $('#'+editor.id).closest('.postbox').find('.hiddentext').append('<div class="data-newtext" style="display:none">'+new_content+'|</div>');
        
            typeCountMessage( type, editor.getContent({format: 'text'}) );
            
            try{
                getKeywordOverallDensity();

                if( $('.page-generate-all').hasClass('generating') == false ){
                    bulk_transfer_button_behavior();
                    rewrite_toggle_credit_behavior();
                }
            }
            catch( exc ){
            }

            addHighlightKeywordsbyFieldOnKeyup(editor.id);            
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
            var id = editor.id;

            if( $('#'+id).closest('.postbox').find('.wta_wp_editor_cloned').length 
            ){
                var clonedId = $('#'+id).closest('.postbox').find('.wta_wp_editor_cloned').attr('id');
                var clonedEditor = tinymce.get(clonedId);
                clonedEditor.contentWindow.scrollTo(0, editor.getWin().scrollY);
            }
        });

        editor.on('click', function() {
            addHighlightKeywordsbyFieldOnKeyup(editor.id);
        });
        
        // Attach a "blur" event listener to the editor
        editor.on('blur', function() {
            addHighlightKeywordsbyFieldOnKeyup(editor.id);     
        });
        
    });

    $(window).on('resize', function(){
        addHighlightKeywords();
    });

    $(document).on('click', '.wp-switch-editor', function(){
        setTimeout( addHighlightKeywords, 500 );
    });

    function handle_single_transfer_button_state() {
        $('#postbox-container-2').find('.writetext-metabox').each(function() {
            var id = $(this).find('.columns-3').find('.wp_editor_trigger').attr('id');
            var editor = tinymce.get(id);
            var content = '';
            try{
                content = editor.getContent();
            }
            catch( err ){
            }

            var do_single_checking = true;
            if( $(this).find('.wta-single-transfer-btn').hasClass('has-data-to-transfer') ){
                do_single_checking = false;
            }

            if( do_single_checking ){
                if ( content.trim() != '' ) {
                    var source_newvalue = $(this).find('.data-newtext').text();
                    var source_origvalue = $(this).find('.data-origtext').text();
                    var current_value = $(this).find('.current-value p.text-message').text() + '|';

                    /*console.log('source_newvalue', source_newvalue);
                    console.log('source_origvalue', source_origvalue);
                    console.log('current_value', current_value);*/
                    if ( source_origvalue === source_newvalue || ( current_value != '' && source_newvalue === current_value ) ) {
                        $(this).find('.wta-single-transfer-btn').addClass('disabled_button');
                    }
                    else{
                        //maybe enable the single transfer button
                        $(this).find('.wta-single-transfer-btn').removeClass('disabled_button');
                    }
                }
                else{
                    $(this).find('.wta-single-transfer-btn').addClass('disabled_button');
                }
            }
            else{
                var source_newvalue = $(this).find('.data-newtext').text();
                var source_newvalue_stripped = removeLastPipe( $(this).find('.data-newtext').text() );
                var source_origvalue = $(this).find('.data-origtext').text();
                var current_value = $(this).find('.current-value p.text-message').text() + '|';

                if( source_newvalue_stripped == '' ){
                    $(this).find('.wta-single-transfer-btn').addClass('disabled_button');
                }
                else{
                    if ( current_value != '' && source_newvalue === current_value ) {
                        $(this).find('.wta-single-transfer-btn').addClass('disabled_button');
                    }
                    else{
                        //maybe enable the single transfer button
                        $(this).find('.wta-single-transfer-btn').removeClass('disabled_button');
                    }
                }

                /*console.log('source_newvalue A', source_newvalue);
                console.log('source_origvalue A', source_origvalue);
                console.log('current_value A', current_value);*/
            }

            updateToolTipForTransferSingleButton( 1 );
        });

        //Handle single transfer button for alt text
        $('#postbox-container-2').find('.wta-image-alt-metabox').each(function() {
            var id = $(this).find('.generate-value-wrapper').find('.wp_editor_setup_alt').attr('id');
            var content = $(this).find('.generate-value-wrapper').find('.wp_editor_setup_alt').val();

            var do_single_checking = true;
            if( $(this).find('.wta-single-transfer-btn').hasClass('has-data-to-transfer') ){
                do_single_checking = false;
            }

            if( do_single_checking ){
                
                if ( content.trim() != '' ) {
                        var source_newvalue = $(this).find('.data-newtext').html();
                        var source_origvalue = $(this).find('.data-origtext').html();
                        var current_value = $(this).find('.current-value p').text() + '|';

                        //console.log('single checking image1: ' + source_newvalue);
                        //console.log('single checking image2: ' + source_origvalue);
                        //console.log('single checking imageC: ' + current_value);

                        if ( source_origvalue === source_newvalue && current_value != '' ) {
                            if( current_value === source_newvalue ){
                                $(this).find('.wta-single-transfer-btn').addClass('disabled_button');
                            }
                            else{
                                $(this).find('.wta-single-transfer-btn').removeClass('disabled_button');
                            }
                        }
                        else{
                            //maybe enable the single transfer button
                            $(this).find('.wta-single-transfer-btn').removeClass('disabled_button');
                        }
                }
                else{
                    $(this).find('.wta-single-transfer-btn').addClass('disabled_button');
                }
            }

            updateToolTipForTransferSingleButton( 1 );
        });
    }
   
    function bulk_transfer_button_behavior() {
        // Check if any editor is empty and update numEmpty
        var hasDataToTransfer = false;
        $('#postbox-container-2').find('.writetext-metabox').each(function() {
            var id = $(this).find('.columns-3').find('.wp_editor_trigger').attr('id');
            var cbChecked = $(this).find('.checkboxes').is(':checked');
            var editor = tinymce.get(id);
            var content = '';
            try{
                content = editor.getContent();
            }
            catch( err ){
            }
           
            if ( content.trim() != '' && cbChecked && $(this).find('.wta-single-transfer-btn').hasClass('disabled_button') == false ) {
                hasDataToTransfer = true;
            }
            else if( content.trim() != '' && cbChecked && $(this).find('.wta-single-transfer-btn').hasClass('has-data-to-transfer') ){
                hasDataToTransfer = true;
            }
        });

        // Add alt images for checking too
        $('#postbox-container-2').find('.wta-image-alt-metabox').each(function() {
            //changed .columns-3 to .generate-value-wrapper
            var id = $(this).find('.generate-value-wrapper').find('.wp_editor_setup_alt').attr('id');
            var cbChecked = $(this).find('.checkboxes-alt').is(':checked');
            var content = $('#'+id).val();
          
            if ( $('#'+id).length && content.trim() != '' && cbChecked && $(this).find('.wta-single-transfer-btn').hasClass('disabled_button') == false ) {
                hasDataToTransfer = true;
            }
        });

        if( hasDataToTransfer ){
            if( $('.writetext-metabox .postbox-header .checkboxes:checked').length > 0 || 
                $('.wta-image-alt-metabox .checkboxes-alt').length > 0 ) {
                $('#publishing-action .bulk-button-text').removeClass('disabled');
            } else {
                $('#publishing-action .bulk-button-text').addClass('disabled');
            }
        }
        else{
            $('#publishing-action .bulk-button-text').addClass('disabled');
        }
    }

    $(document).on('submit', '#writetext-edit-product-line-form',function(e) {
        e.preventDefault();
    });

    $('#frm-search-products').on('submit', function(event){
        // Prevent the default form submission
        event.preventDefault();

        // Create an empty array to store the encoded parameters
        var encodedParams = [];

        // Loop through each input element in the form
        $(this).find('input').each(function(){
            if( $(this).attr('name') !== undefined ){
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

    $(document).on('click', '.wta-review-check', function(){

        $('.ai-logo').addClass('hide');

        $('.wta-review-check').prop('disabled', true );
        $('.wta-review-check').closest('.review-wrapper').addClass('wta-review-wrapper-disabled');

        setTimeout(function(){
            if ( ! $('.product-pager-wrapper').hasClass('pageprocessing') ) {
                var object = $(this);
                var value = 0;
                if ( $('.writetext-slide-right-text-wrapper').find('.wta-review-check').is(':checked') ){
                    value = 1;
                } else {
                    value = 0;
                }
                object.prop('disabled', true );

                var date = new Date();
                var offset = date.getTimezoneOffset();

                var wtai_nonce = get_product_edit_nonce();

                // Get alt image ids
                var alt_image_data = [];
                if( $('.wta-api-data-image_alt_text_id').length ){
                    $('.wta-api-data-image_alt_text_id').each(function(){
                        var parent_mb = $(this).closest('.wta-image-alt-metabox');
                        var image_id = parent_mb.attr('data-id');
                        var text_id = $(this).val();
                        var data_image_alt = {
                            'image_id' : image_id,
                            'text_id' : text_id,
                        };

                        alt_image_data.push( data_image_alt );
                    });
                }

                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: {
                        action: 'wtai_product_review_check',
                        product_id:  $('#edit_post_id').attr('value'),
                        value: value,
                        browsertime : offset,
                        wtai_nonce: wtai_nonce,
                        alt_image_data: alt_image_data,
                    },
                    beforeSend: function() {
                        $('.global-loader').addClass('is-active');
                    },
                    success: function(data) {
                        if ( data.access == 1 ) {
                            object.prop('disabled', false );

                            if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                $('.writetext-edit-product-line' ).find('#message').remove();
                            }
                            
                            if( data.api_updated == '0' ){
                                object.prop('checked', false );

                                if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                    $('.writetext-edit-product-line' ).find('#message').remove();
                                }
                                $('<div id="message" class="error-review-wrap error notice is-dismissible"><p>'+data.error_message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                            }
                        } else {
                            if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                $('.writetext-edit-product-line' ).find('#message').remove();
                            }
                            $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.access_denied+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        }

                        $('.wta-review-check').prop('disabled', false );
                        $('.wta-review-check').closest('.review-wrapper').removeClass('wta-review-wrapper-disabled');
                    }
                });
            }
        }, 300); 
    });

    $(document).on('click', '.review-wrapper label', function(e){
        var object = $(this);
        object.parent().find('input').click();
        e.preventDefault();
    });

    $(document).on('blur', '#field-input-otherproductdetails', function(){
        var object = $(this);
        var value = object.val();
        object.prop('disabled', true );

        var wtai_nonce = get_product_edit_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_otherproductdetails_text',
                product_id:  $('#edit_post_id').attr('value'),
                value: value,
                wtai_nonce: wtai_nonce
            },
            success: function(data) {
                if ( data.access == 1 ) {
                    if ( value ){
                        object.closest('li').find('.attr-checkboxes').prop('checked', true );
                    } else if ( ! value ){
                        object.closest('li').find('.attr-checkboxes').prop('checked', false );
                    }
                    object.prop('disabled', false );
                } else {
                    if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                        $('.writetext-edit-product-line' ).find('#message').remove();
                    }
                    $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.access_denied+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                }
            }
        });
    });

    $(document).on('click', '#message .notice-dismiss', function(e){
        $(this).parent().remove();
        e.preventDefault();
    });

    $(document).on('blur', '.wta-keyword .wta-keyword-input', function(e){
        this.value = this.value.toLowerCase();
    });

    $(document).on('change', '.wta-keyword .wta-keyword-input', function(e){
        this.value = this.value.toLowerCase();
    });

    $(document).on('keypress', '.wta-keyword .wta-keyword-input', function(e){
        this.value = this.value.toLowerCase();

        var char = String.fromCharCode(e.which);
        if (/[><"/]/.test(char)) {
            e.preventDefault();
        }

        if ( e.keyCode === 44 || e.keyCode === 13 ) {
            var value = $(this).val().trim();

            if( value == '-' || value == '*' || value == '#' || value == '$' || value == '@' || value == '.' || value == '>'  || value == '<' || value == '|' || value == '%' || value == '"' || value == '\'' ){
                value = '';
            }

            if ( value !== '' ){
                $(this).removeClass('border');
                updateKeywordSinglePageDrawer( value );
                updateKeywordSinglePageLeftCol();
                $(this).val('');
                $('.wta-keyword-input-filter-wrap .char-count').text('0');

            } else {
                $(this).val('');
                $(this).addClass('border');
            }

            maybeDisableGetDataButton();
            
            e.preventDefault();
        }
    });
    
    // UPDATE FOR KEYWORD 1.30.1
    $(document).on('click', '.wta-keyword-selection .target-keywords-list-wrapper .result', function(){
        var inbox_event = $(this);
        var value = inbox_event.find('.keyword-name').html();

        inbox_event.remove();

        $('.wtai-keyword-table-selected-keywords tbody.wtai-keyword-tbody tr').each(function() {
            if ($(this).find('.col-keyword .wta-column-keyword-name-text').text() === value) {
                $(this).remove();
            } 
        });

        //update semantic keywords
        updateKeywordSinglePageLeftCol();
        updateKeywordSinglePage( '' , 'add' );

        maybeDisableKeywordInput();
        updateKeywordCount();
        maybeDisableGetDataButton();
    });

    // UPDATE FOR KEYWORD 1.30.1
    $(document).on('click', '.target-keywords-wrapper .target-keywords-list-wrapper .result', function(){
        var inbox_event = $(this);
        var value = inbox_event.find('.keyword-name').html();

        inbox_event.remove();

        $('.wtai-keyword-table-selected-keywords tbody.wtai-keyword-tbody tr').each(function() {
            if ($(this).find('.col-keyword .wta-column-keyword-name-text').text() === value) {
                $(this).remove();
            } 
        });

        $('.wta-keyword-selection .target-keywords-list-wrapper .result').each(function() {
            if ( $(this).find('.keyword-name').text() == value ) {
                $(this).remove();
            }
        });

        removeHighlightkeywords();
        updateKeywordSinglePage( value , 'remove' );
    });

    $(document).on('click', '.tone_and_styles_select .button-label', function(){
        if( $(this).hasClass('disabled') || $(this).hasClass('disabled-select') ){
            return;
        }

        $('.wp-filter .postbox-process .generate-wrapper.postbox-process-wrapper').removeClass('open');
        var button_select = $(this);
        var type_button = button_select.data('type');
        button_select.closest('.tone_and_styles_select').toggleClass('active');

        if( type_button == 'tone_and_style' ) {
            if( $('.tone_and_styles_select.audiences_form_select').hasClass('active') ) {
                $('.tone_and_styles_select.audiences_form_select').removeClass('active');
            }
        } else if ( type_button == 'audiences' ) {
            if( $('.tone_and_styles_select.tone_and_style_form_select').hasClass('active') ) {
                $('.tone_and_styles_select.tone_and_style_form_select').removeClass('active');
            }     
        }
    });

    $(document).on('click', '.tone_and_styles_select .reset', function(e){
        var button_select = $(this);
        var type  = button_select.closest('.tone_and_styles_select').find('.button-label').data('type');

        button_select.closest('.tone_and_styles_select').find('input[type="checkbox"]:checked').each(function(){
            $(this).prop('checked', false );
        });

        //set default value
        var count = 0;

        if ( type == 'tone_and_style' ){
            var default_style = $('#settting_style').val();
            var default_tones = $('#settting_tones').val();

            if( default_style != '' ){
                $('.postbox-container .product-styles-cb').prop('checked', false);

                $('.postbox-container .customStyleCb').prop('checked', false);
                $('.postbox-container .customStyleText').val('');

                $('.postbox-container .product-styles-cb').each(function(){
                    if( $(this).val() == default_style ){
                        $(this).prop('checked', true);
                    }
                });
            }

            if( default_tones != ''){
                default_tones = default_tones.split(',');

                $('.postbox-container .product-tones-cb').prop('checked', false);

                $('.postbox-container .customToneCb').prop('checked', false);
                $('.postbox-container .customToneText').val('');

                $.each(default_tones, function( index, tone_selection ){
                    $('.postbox-container .product-tones-cb').each(function(){
                        if( $(this).val() == tone_selection ){
                            $(this).prop('checked', true);
                        }
                    });
                });
            }

            //set formal informal states
            set_disallowed_combinations_single();

            //plus one for style
            var count = $('.postbox-container .product-tones-cb:checked').length + 1;
        } 
        else if( type == 'audiences' ) {
            var default_audiences = $('#settting_audiences').val();

            if( default_audiences != '' ){
                default_audiences = default_audiences.split(',');

                $('.postbox-container .product-audiences-cb').prop('checked', false);

                $.each(default_audiences, function( index, audience_selection ){
                    $('.postbox-container .product-audiences-cb').each(function(){
                        if( $(this).val() == audience_selection ){
                            $(this).prop('checked', true);
                        }
                    });
                });    
            }

            count = $('.postbox-container .product-audiences-cb:checked').length;
        }
        else{
            count = 0;
        }

        //reset user preference
        save_tones_style_user_preference( type );

        button_select.closest('.tone_and_styles_select').find('.button-label').find('.button-num').text(count);

        e.preventDefault();
    });
   
    $(document).on('change', '#bulk-action-selector-top, #bulk-action-selector-bottom' , function() { 
        if ( $(this).val() == 'wta_Bulk_Generate' ) {
            if ( $('.bulk-generate-action').length > 0){
                $('.bulk-generate-action').remove();
                $( '.actions.bulkactions input' ).css('display','inline-block');
            }
            var wta_bulk_generate_ppopup = $('#wta_bulk_generate_ppopup').val();
            if( wta_bulk_generate_ppopup ) {
                if ($('.bulk-generate-action').length == 0 ){
                    var bulkGenerateCredit = getBulkGenerateCreditCount();

                    var credLabel = WTAI_OBJ.creditLabelPlural;
                    if( parseInt( bulkGenerateCredit ) == 1 ){
                        credLabel = WTAI_OBJ.creditLabelSingular;
                    }

                    html ='<a href="#" data-title="'+WTAI_OBJ.bulk_generate+'" onclick="goBulkGenerateDirect(this, event)" class="button action bulk-generate-action direct">'+$('#doaction').val()+'<span class="wta-credit-cost-wrap" style="display: none;" > (<span class="credvalue">' + bulkGenerateCredit + '</span> <span class="credLabel" >'+credLabel+'</span>)</span></a>';
                    $( '.actions.bulkactions input#doaction' ).after( html );
                } else {
                    $('.bulk-generate-action').css('display','inline');    
                }
            } else {
                if ($('.bulk-generate-action').length == 0 ){
                    var bulkGenerateCredit = getBulkGenerateCreditCount();

                    var credLabel = WTAI_OBJ.creditLabelPlural;
                    if( parseInt( bulkGenerateCredit ) == 1 ){
                        credLabel = WTAI_OBJ.creditLabelSingular;
                    }

                    html ='<a href="#" data-title="'+WTAI_OBJ.bulk_generate+'" data-modal="bulk-generate-modal" onclick="getProductAttr(this, this.event)" class="button action bulk-generate-action modal">'+$('#doaction').val()+'<span class="wta-credit-cost-wrap" style="display: none;" > (<span class="credvalue">' + bulkGenerateCredit + '</span> <span class="credLabel" >'+credLabel+'</span>)</span></a>';
                    $( '.actions.bulkactions input#doaction' ).after( html );
                    setTimeout(function(){
                        var checkbox = $('#TB_ajaxContent').find('.product-attr-container').find('.product-attr-cb:checked').length;
                        if ( checkbox > 0  ){
                            $('#TB_ajaxContent').find('#generate-bulk-btn').removeAttr('disabled');
                        }
                    }, 1000);
                } else {
                    $('.bulk-generate-action').css('display','inline');    
                }
            }

            $( '.actions.bulkactions input' ).css('display','none');
        } else  if ( $(this).val() == 'wta_Bulk_Transfer' ) {
            if ( $('.bulk-generate-action').length > 0){
                $('.bulk-generate-action').remove();
                $( '.actions.bulkactions input' ).css('display','inline');
            }
            if ($('.bulk-generate-action').length == 0 ){
                html ='<a href="#" data-title="'+WTAI_OBJ.bulk_transfer+'" data-modal="bulk-transfer-modal" onclick=getProductAttr(this) class="button action bulk-generate-action">'+$('#doaction').val()+'</a>';
                $( '.actions.bulkactions input#doaction' ).after( html );
                setTimeout(function(){
                    var checkbox = $('#TB_ajaxContent').find('.product-attr-container').find('.product-attr-cb:checked').length;
                    if ( checkbox > 0  ){
                        $('#TB_ajaxContent').find('#generate-bulk-btn').removeAttr('disabled');
                    }
                }, 1000);
            } else {
                $('.bulk-generate-action').css('display','inline');    
            }
            
            $( '.actions.bulkactions input' ).css('display','none');
        } else {
            $('.actions.bulkactions input' ).css('display','inline');
            $('.bulk-generate-action').css('display','none');
        }
    });

    $(document).on( 'click', '.writetext-metabox .selection', function(e) {
        var btn_event_select = $(this);
        if ( ! btn_event_select.hasClass('dontselect') ){
            if ( ! btn_event_select.hasClass('selected') ){
                if ( btn_event_select.closest('.writetext-metabox').find('.spinner.is-active').length == 0 ) {
                    btn_event_select.parent().find('.selection').removeClass('selected');
                    btn_event_select.addClass('selected'); 
                }
            }
        }
        btn_event_select.closest('.writetext-metabox').find('.checkboxes').prop('checked', true);
        $('.page-generate-all').removeClass('disabled');
        $('.page-generate-all').removeClass('generating');
        $('.wta-generate-cta-radio-wrap').removeClass('generation-ongoing');
        show_ongoing_generation_tooltip( 'hide' );

        $('.generate-wrapper .toggle').removeClass('disabled');

        $('#publishing-action .button-interchange').removeClass('disabled');
        e.preventDefault();
    });

    $(document).on( 'click', '.writetext-metabox .selection .button-add', function(e) {
        var btn_event_select = $(this).parent();
        var message = btn_event_select.find('p');
        var type = btn_event_select.closest('.postbox').data('type');
        if ( btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('.wp_editor_setup').length > 0 ){
            var id = btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('.wp_editor_setup').attr('id');
            tinymce.get(id).setContent( message.html().replace(/\n/g, '<br>') );
        } else if ( btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
            var id = btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('.wp_editor_setup_others').attr('id');
            tinymce.get(id).setContent( message.html().replace(/\n/g, '<br>') );
        } else if ( btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('textarea').length > 0 ) {
            btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('textarea').val(message.html());
        } else {
            btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('input.input-text').attr( 'value', message.html() );
        }

        if ( btn_event_select.find('.text-wrapper').find('.text-count-details').length > 0 ) {
            switch( type ){
                case 'product_description':
                case 'product_excerpt':
                    if ( btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('.text-count-details').length > 0 ) {
                        btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('.text-count-details').eq(0).remove();
                    }
                    btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('.wta-api-data-'+type).after(btn_event_select.find('.text-wrapper').find('.text-count-details').prop('outerHTML'));
                    break;
                default:
                    if ( btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('.text-count-details').length > 0 ) {
                        btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('.text-count-details').eq(0).remove();
                    }
                    btn_event_select.closest('.col-row-wrapper').find('.columns-3').find('.wta-api-data-'+type).after(btn_event_select.find('.text-wrapper').find('.text-count-details').prop('outerHTML'));
                    break;
            }
        }   
        e.preventDefault();
    });

    $(document).on( 'click', '.writetext-metabox .btn-text-submit', function(e) {
        var btnevent = $(this);
        if ( !  btnevent.hasClass('disabled')   ){
            btnevent.addClass('disabled');
            var btnwrapper = btnevent.closest('.col-row-wrapper');
            var message = '';
            if ( btnwrapper.find('.selection.selected').find('p').length > 0  ) {
                message = btnwrapper.find('.selection.selected').find('p').html();
            } else if ( btnwrapper.find('.selection.selected').length > 0  ) {
                message = btnwrapper.find('.selection.selected').html();
            } else {
                message = '';
            }
            if ( message ){
                var type = btnevent.data('type');
                var field_type = btnevent.closest('.postbox').find('.generate-text').data('type');
                var text_input = false;
                var mce_editor = false;
                var mce_editor_sel = '';
                var id = '';
                if ( btnwrapper.find('.columns-3').find('.wp_editor_setup').length > 0 ){
                    id = btnwrapper.find('.columns-3').find('.wp_editor_setup').attr('id');
                    mce_editor_sel = tinymce.get(id);
                    mce_editor = true;
                } else if ( btnwrapper.find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                    id = btnwrapper.find('.columns-3').find('.wp_editor_setup_others').attr('id');
                    mce_editor_sel = tinymce.get(id);
                    mce_editor = true;
                } else if ( btnwrapper.find('.columns-3').find('textarea').length > 0 ){
                    var source_input = btnwrapper.find('.columns-3').find('#field-input-'+field_type );
                } else {
                    var source_input = btnwrapper.find('.columns-3').find('#field-input-'+field_type );
                    text_input = true;
                }

                switch( type ){
                    case 'replace':
                        var date = new Date();
                        var offset = date.getTimezoneOffset();
                        $.ajax({
                            type: 'POST',
                            dataType: 'JSON',
                            url: WTAI_OBJ.ajax_url,
                            data: {
                                action: 'wta_store_text',
                                browsertime: offset,
                                product_id:  $('#edit_post_id').attr('value'),
                                message_value: message, 
                                fields : field_type,
                                textid : btnevent.closest('.postbox').find('#field-input-'+field_type+'_id').attr('value')
                            },
                            beforeSend: function() {
                                if ( mce_editor_sel ){
                                    btnevent.closest('.postbox').find('.wp-editor-wrap').addClass('loading');
                                } else {
                                    source_input.prop('disabled', true );
                                }
                            },
                            success: function(data) {
                                if ( data.results == 1 ) {
                                    if ( mce_editor_sel ){
                                        tinymce.get(id).setContent( message.replace(/\n/g, '<br/>') );
                                    } else {
                                        source_input.val(message);
                                    }

                                    if ( text_input ){
                                        source_input.attr( 'value', message );
                                    }
                                } else {
                                    if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                        $('.writetext-edit-product-line' ).find('#message').remove();
                                    }
                                    $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.access_denied+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                                }
                                btnevent.removeClass('disabled');
                                if ( mce_editor_sel ){
                                    btnevent.closest('.postbox').find('.wp-editor-wrap').removeClass('loading');
                                } else {
                                    source_input.prop('disabled', false );
                                }
                            }
                        });
                        break;
                }
            }
        }
        e.preventDefault();
    });

    $(document).on( 'click', '.postbox  .handlediv', function(e) {
        var btnevent = $(this);
        var btnwrapper = btnevent.closest('.postbox');
        btnwrapper.toggleClass('closed');
        e.preventDefault();
    });    

    $(document).on( 'click', '.writetext-edit-product-line .select-all-checkbox', function(e) {
        if ( ! $('.checkboxes-all').is(':disabled') ) {
            $('.writetext-edit-product-line').find('.checkboxes-all').click();
        }
        e.preventDefault();
    });

    $(document).on( 'click', '.writetext-edit-product-line .checkboxes-all', function() {
        if ( $(this).is( ':checked' ) ) {
            var checked = true;
            $('.page-generate-all').removeClass('disabled');
            $('.page-generate-all').removeClass('generating');
            $('.wta-generate-cta-radio-wrap').removeClass('generation-ongoing');

            show_ongoing_generation_tooltip( 'hide' );
            rewrite_toggle_credit_behavior();
            bulk_transfer_button_behavior();

            
        } else {
            var checked = false;
            $('.page-generate-all').addClass('disabled');

            $('#publishing-action .button-interchange').addClass('disabled');
            $('.generate-wrapper .toggle').addClass('disabled');
            $('.generate-wrapper .toggle-wrapper').removeClass('open');
        }
       
        $('#postbox-container-2').find('.writetext-metabox').each(
            function(){
                $(this).find('.postbox-header').find('.checkboxes').prop( 'checked', checked );
            }
        );

        //alt text
        $('#postbox-container-2').find('.alt-writetext-metabox').each(
            function(){
                if( $(this).hasClass('has-no-image') ){
                    $(this).find('.postbox-header').find('.checkboxes').prop( 'checked', false );
                    $(this).find('.inside').find('.checkboxes-alt').prop( 'checked', false );
                } else {
                    if( $(this).find('.inside').find('.checkboxes-alt').prop('disabled') == false ){
                        $(this).find('.postbox-header').find('.checkboxes').prop( 'checked', checked );
                        $(this).find('.inside').find('.checkboxes-alt').prop( 'checked', checked );
                    }
                }
            }
        );

        setTimeout(function(){
            record_preselected_field_types();
        }, 200);
    });

    $(document).on( 'click', '.writetext-edit-product-line .select-all-checkbox-expand', function(e) {        
        if( $(this).hasClass('wta-closed') ){
            $('#postbox-container-2').find('.writetext-metabox').removeClass('closed');
            $('#postbox-container-2').find('.alt-writetext-metabox').removeClass('closed');
            $(this).removeClass('wta-closed');
            $('#keywords-list').removeClass('closed');
        }
        else{
            $('#postbox-container-2').find('.writetext-metabox').addClass('closed');
            $('#postbox-container-2').find('.alt-writetext-metabox').addClass('closed');
            $(this).addClass('wta-closed');
            $('#keywords-list').addClass('closed');
        }

        e.preventDefault();
    });

    $(document).on( 'click', '.single-button-text', function(e){
        var button = $(this);
        var type = button.data('type');
        var submittype = button.data('submittype');
        var parentdiv = button.closest('.postbox').attr('id');
       
        if( $('#message.error').length ) {
            $('#message.error').remove();
        }
            
        if ( ! button.hasClass('disabled') ){
            var btnwrapper = button.closest('.postbox');
            var field_type = btnwrapper.find('.generate-text').data('type');
            var product_id = $('#edit_post_id').attr('value');
            var source_val = '';
            var id = '';

            if ( button.closest('.postbox').find('.columns-3').find('.wp_editor_setup').length > 0 ){
                id = button.closest('.postbox').find('.columns-3').find('.wp_editor_setup').attr('id');
                source_val =  wp.editor.getContent(id,{format:'html'}); // Visual tab is active
            } else if ( button.closest('.postbox').find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                id = button.closest('.postbox').find('.columns-3').find('.wp_editor_setup_others').attr('id');
                source_val =  wp.editor.getContent(id,{format:'html'}); // Visual tab is active
            } else if ( button.closest('.postbox').find('.columns-3').find('textarea').length > 0 ){
                source_val =  button.closest('.postbox').find('.columns-3').find('textarea').val();
            }

            var source_input = button.closest('.postbox').find('.columns-3').find('#field-input-'+field_type );
            var source_newvalue = button.closest('.postbox').find('.data-newtext').html();
            var source_origvalue = button.closest('.postbox').find('.data-origtext').html();

            if ( submittype == 'generate' && !button.closest('.postbox').hasClass('proceed') ) {
               
                // Compare the two contents
                if ( source_origvalue === source_newvalue ) {
                    // The content has not been changed
                } else {
                    button.closest('.postbox').addClass('proceed');
                    popupUnsavedGenerate( parentdiv,'single', type );
                    return false;
                }
            
            }  else {
                button.closest('.postbox').removeClass('proceed');
            }

            var date = new Date();
            var offset = date.getTimezoneOffset();
            var data = {};
            
            switch( submittype ){
                case 'generate':
                    
                    var queueAPI = 0;
                    if( field_type == 'product_excerpt' || field_type == 'product_description' ){
                        queueAPI = 1;
                    }

                    var wtai_nonce = get_product_edit_nonce();

                    data = {
                        action              : 'wtai_generate_text',
                        product_id          : product_id,
                        browsertime         : offset,
                        options             : WTAI_OBJ.option_choices,
                        fields              : type, 
                        save_generated      : 1,
                        queueAPI            : queueAPI,
                        doingBulkGeneration : '0',
                        wtai_nonce          : wtai_nonce
                    };
                   
                    if ( $('#woocommerce-product-attributes').length > 0 ){
                        var atts = [];
                        $('#woocommerce-product-attributes').find('.attr-checkboxes').each( function(){
                            if ( $(this).is( ':checked' ) ) {
                                atts.push( $(this).data('apiname') );
                            }   
                        });  
                        data['attr_fields'] =  atts.join(',');
                    }

                    if (  $('.product-form-container').find('.product-audiences-wrap').length > 0 ){
                        var audiences = [];
                        $('.product-form-container').find('.product-audiences-wrap').find('.product-audiences-cb:checked').each( function(){
                            if ( $(this).is( ':checked' ) ) {
                                audiences.push( $(this).val() );
                            }   
                        });   
                        data['audiences'] =  audiences.join(',');
                    }

                    if( $('.product-form-container').find('.input-text-suggested-audiance').length > 0 ){
                        data['customAudience'] =  $('.product-form-container').find('.input-text-suggested-audiance').val();
                    }

                    if (  $('.product-form-container').find('.product-tones-wrap').length > 0 ){
                        var tones = [];
                        $('.product-form-container').find('.product-tones-wrap').find('.product-tones-cb:checked').each( function(){
                            tones.push( $(this).val() );
                        }); 
                        data['tones'] =  tones.join(',');
                    }
        
                    if (  $('.product-form-container').find('.product-styles-wrap').length > 0 ){
                        data['styles'] =  $('.product-form-container').find('.product-styles-wrap').find('.product-styles-cb:checked').val();
                    }

                    if (  $('#field-input-otherproductdetails').length > 0 ){
                        data['otherproductdetails'] =  $('#field-input-otherproductdetails').val();
                    }
                    if ( btnwrapper.find('#'+type+'_length_min').length > 0 ){
                        data[type+'_length_min'] = btnwrapper.find('#'+type+'_length_min').val();
                    }
                    if ( btnwrapper.find('#'+type+'_length_max').length > 0 ){
                        data[type+'_length_max'] = btnwrapper.find('#'+type+'_length_max').val();
                    }

                    if (  $('.semantic-keywords-wrapper-list-wrapper .semantic-keyword.active').length > 0 ){
                        var semanticKeywords = [];
                        $('.semantic-keywords-wrapper-list-wrapper .semantic-keyword.active').each( function(){
                            semanticKeywords.push( $(this).find('.keyword-name').text() );
                        });   
                        data['semanticKeywords'] =  semanticKeywords.join(',');
                    }

                    if (  $('.target-keywords-wrapper .target-keywords-list-wrapper .result').length > 0 ){
                        var keywords = [];
                        $('.target-keywords-wrapper .target-keywords-list-wrapper .result').each( function(){
                            keywords.push( $(this).find('.keyword-name').text() );
                        });   
                        data['keywords'] =  keywords.join(',');
                    }

                    $(this).closest('.writetext-metabox').find('.selection').removeClass('selected');
                    
                    break;
                default:
                    var api_publish = 0;
                    if ( submittype == 'transfer' ){
                        api_publish = 1;
                    } else {
                        api_publish = 0;
                    }

                    var wtai_nonce = get_product_edit_nonce();

                    data = {
                        action: 'wtai_store_single_text',
                        browsertime: offset,
                        product_id:  product_id,
                        message_value: source_val, 
                        fields : field_type,
                        textid : button.closest('.postbox').find('#field-input-'+field_type+'_id').attr('value'), 
                        publish: api_publish,
                        wtai_nonce: wtai_nonce,
                    };

                    break;
            }
       
            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: data, 
                beforeSend: function() {
                    $('.global-loader').addClass('is-active');
                    if ( submittype == 'generate' ){
                        
                        var id = button.closest('.postbox').find('textarea').attr('id');
                        clearEditor(id, type);

                        removeHighlightkeywordsByField(id);

                        if( window.WTAStreamConnected ){
                            var streamData = {
                                data : data,
                                elem : button.closest('.postbox').find('textarea'),
                                elemId : id,
                                textIndex : 0,
                                doingBulkGenerate : false
                            };

                            window.wtaStreamData[type] = streamData;
                        }

                        $('#product-details-'+type).find('.wta-generate-textarea-wrap .mce-edit-area').removeClass('generated');
                    }
                    
                    button.closest('.postbox').addClass('disabled_click');                    
                },
                success: function(data) {
                    if( data.access ){
                        if ( data.message ){
                            if ( data.message == 'expire_token' ){
                                if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                    $('.writetext-edit-product-line' ).find('#message').remove();
                                }
                                $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                              
                            } 
                            else {
                                if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                    $('.writetext-edit-product-line' ).find('#message').remove();
                                }
                                $('<div id="message" class="error notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                               
                                $('#product-details-'+type).removeClass('disabled_click');
                                if ( $('#product-details-'+type).hasClass('metabox-update') ){
                                    $('#product-details-'+type).removeClass('metabox-update');
                                }

                                fetchFreshTextFromAPI( product_id, type, true );
                                
                                var id = button.closest('.postbox').find('textarea').attr('id');
                                updateHiddentext(id);
                                
                                if( window.WTAStreamConnected ){
                                    window.wtaStreamData[type] = [];
                                    window.wtaStreamQueueData[type] = [];
                                }
                            }
                        } else {
                            switch( submittype ){
                                case 'generate':
                                   
                                    if( queueAPI == 0 ){                                               
                                        $('#product-details-'+type).find('.inside').find('#field-input-'+type+'_id').attr('value', data.results[product_id][type]['text_id'] );

                                        if( window.WTAStreamConnected ){
                                            var id = '';
                                            if ( $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup').length > 0 ){
                                                id = $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup').attr('id');

                                                tinymce.get(id).setContent( '' );
                                                $('#product-details-'+type).find('.wta-generate-textarea-wrap .mce-edit-area').addClass('generated');
                                                tinymce.get(id).setContent( data.results[product_id][type]['text'].replace(/\n/g, '<br/>') );

                                            } else if ( $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                                                id = $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').attr('id');
                                                
                                                tinymce.get(id).setContent( '' );
                                                $('#product-details-'+type).find('.wta-generate-textarea-wrap .mce-edit-area').addClass('generated');
                                                tinymce.get(id).setContent( data.results[product_id][type]['text'].replace(/\n/g, '<br/>') );
                                            }

                                            if( id ){                                        
                                                $('#product-details-'+type).removeClass('disabled_click');
                                                if ( $('#product-details-'+type).hasClass('metabox-update') ){
                                                    $('#product-details-'+type).removeClass('metabox-update');
                                                }

                                                typeCountMessage(type, tinymce.get(id).getContent({format: 'text'}) );

                                                updateHiddentext(id);
                                                try{
                                                    getKeywordOverallDensity();
                                                }
                                                catch( exc ){
                                                }
                                                
                                            }

                                            window.wtaStreamData[type] = [];
                                        }
                                        else{
                                            if ( $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup').length > 0 ){
                                                var id = $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup').attr('id');
                                                typeWriter( id, data.results[product_id][type]['text'].replace(/\n/g, '<br/>'), 0, 50, type );

                                            } else if ( $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                                                var id = $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').attr('id');
                                                typeWriter( id, data.results[product_id][type]['text'].replace(/\n/g, '<br/>'), 0, 50, type );
                                            }
                                        }
                                        
                                        putGridAutomatic( product_id, type, data.results[product_id][type]['text'], data.results[product_id][type]['trim'], '' );
                                    }
                                    else{
                                        if( window.WTAStreamConnected == true ){
                                            var streamQueueData = {
                                                requestId : data.results.requestId,
                                                product_id : product_id,
                                                type : type,
                                                bulk : 0
                                            };

                                            window.wtaStreamQueueProcessing = true;
                                            window.wtaStreamQueueData[data.results.requestId] = streamQueueData;
                                        }
                                        else{
                                            //do fallback if singalr not present
                                            process_queue_generate( data.results.requestId, product_id, type );
                                        }
                                    }
                                    break;
                                default: 
                                    if ( data.results ){
                                        if ( $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup').length > 0 ){
                                            var id = $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup').attr('id');
                                        } else if ( $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                                            var id = $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').attr('id');
                                        }      

                                        updateHiddentext(id);

                                        $.each( data.results, function( post_id, post_fields ){
                                            $.each(post_fields, function( post_field, post_values ) {
                                                var table_row_object = $('#wta_table_list_'+post_id);
                                                if ( post_field == 'generate_date' || post_field == 'transfer_date' ){
                                                    table_row_object.find('.wta_'+post_field).html(post_values);
                                                } else {
                                                    table_row_object.find('.'+post_field).html(post_values['trim']);
                                                    table_row_object.find('.'+post_field).attr('data-text', post_values['text']);
                                                    if (post_field.indexOf('wta_') !== -1) {
                                                        var nonwta = post_field.replace('wta_', '');

                                                        if ( table_row_object.find('.transfer_'+nonwta).find('.transfer_feature').hasClass('disabled_button') ){
                                                            table_row_object.find('.transfer_'+nonwta).find('.transfer_feature').removeClass('disabled_button');
                                                        }
                                                    } else {
                                                        var nonwta = post_field;
                                                    }
                                                }     
                                            });
                                        });
                                    }
                                    if ( submittype == 'transfer' ) {
                                        var content = source_input.val();
                                        content = $('<div>').html(content);
                                        content.find('.highlight, .highlight2').contents().unwrap();
                                        var htmlContent = content.html();

                                        button.closest('.postbox').find('.current-value-wrapper').find('.current-text').find('p').html( htmlContent );
                                    } else if ( $('.wta-review-check').prop('checked') ) {
                                        $('.wta-review-check').click();
                                    }
                                    
                                    
                                    button.closest('.postbox').removeClass('disabled_click');
                                    
                                    if ( btnwrapper.hasClass('metabox-update') ){
                                        btnwrapper.removeClass('metabox-update');
                                    }

                                    break;
                            }
                        }
                        
                    } else {
                        if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                            $('.writetext-edit-product-line' ).find('#message').remove();
                        }
                        $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.access_denied+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        button.closest('.postbox').removeClass('disabled_click');

                        if ( btnwrapper.hasClass('metabox-update') ){
                            btnwrapper.removeClass('metabox-update');
                        }
                    }                    
                }
            });
        }
       
        e.preventDefault();
    });

    
    $(document).on( 'click', '.product-description-select', function() {
        $('.product-description-select').removeAttr('checked');
        $(this).attr('checked', 'checked' );
        $(this).prop('checked', true );
    });

    $(document).on( 'click', '.page-generate-all', function(e) {
        var button = $(this);
        var has_error = false;
        if( $('#message.error').length ) {
            $('#message.error').remove();
        }
        if ( button.hasClass('disabled') || button.is(':disabled') ){
            return false;
        }

        $('#restore-global-setting-completed').hide();

        singleGenerationErrorFields = [];//reset error fields

        var generationType = $('input[name="wta_cta_generate_type"]:checked').val();

        var rewriteText = '0';
        if( 'rewrite' == generationType ){
            rewriteText = '1';
        }

        $('.generate-wrapper .toggle-wrapper').removeClass('open');

        //reset if regenareted
        if ( $('.wta-review-check').prop('checked')) {
            $('.wta-review-check').trigger('click');
            $('.wta-review-check').prop('disabled', true );

            $('.wta-review-check').closest('.review-wrapper').removeClass('wta-review-wrapper-disabled');
        }

        var hasTone = false;
        //if( rewriteText != '1'){
            if( $('input.customToneCb').is(':checked') && $('.customToneText').val().trim() != '' ){
                hasTone = true;
            }
            else{
                if( $('input.customToneCb').is(':checked') && $('.customToneText').val().trim() == '' ){
                    $('.customToneText').addClass('warning');
                     
                    //added 2024.03.05
                    if( !$('.tone_and_style_form_select').find('.button-label').hasClass('warning') ){
                        $('.tone_and_style_form_select').find('.button-label').addClass('warning'); 
                    }

                    has_error = true;
                } 
                if ( $('.wp-filter').find('.product-tones-wrap input:checked').length <= 0 ){
                    has_error = true;
                } else {
                    hasTone = true;
                }
            }
        //} 

        var hasStyle = false;
        //if( rewriteText != '1'){
            if( $('input.customStyleCb').is(':checked') && $('.customStyleText').val().trim() != '' ){
                hasStyle = true;
            }
            else{
                if( $('input.customStyleCb').is(':checked') && $('.customStyleText').val().trim() == '' ){
                    $('.customStyleText').addClass('warning');
                     //added 2024.03.05
                    if( !$('.tone_and_style_form_select').find('.button-label').hasClass('warning') ){
                        $('.tone_and_style_form_select').find('.button-label').addClass('warning'); 
                    }
                    has_error = true;
                }

                if ( $('.wp-filter').find('.product-styles-wrap input:checked').length <= 0 ){
                    has_error = true;
                } 
                else {
                    hasStyle = true;
                }
            }
       // }

        var hasRefProd = false;
        var hasRefProdCheck = false;
        if( rewriteText != '1'){    
            var ischecked = $('input.customStyleRefprod').is(':checked') ;
            if ( ischecked ) {
                hasRefProdCheck = true;
            }
            if( ischecked && $('.customStyleRefprodsel').val().trim() == '' ){
                $('.refproduct_form_wrapper .selectize-input').addClass('warning');
                has_error = true;
            } else if( ischecked && $('.customStyleRefprodsel').val().trim() != '' ){
                $('.refproduct_form_wrapper .selectize-input').removeClass('warning');
                hasRefProd = true;
            }
        }

        var hasAudience = true;
        if( hasRefProd ){
            has_error = false;
        }

        if ( has_error ) {
            if( !hasTone && !hasRefProdCheck ) {
                $('.tone_and_style_form_select').find('.button-label').addClass('warning'); 
                $('.product_not_all_trigger.product-tones-wrap input[type="checkbox"]').addClass('warning');
            }

            if( !hasStyle && !hasRefProdCheck ) {
                $('.tone_and_style_form_select').find('.button-label').addClass('warning'); 
                $('.product_not_all_trigger.product-styles-wrap input[type="radio"]').addClass('warning');
            }

            if( !hasAudience && !hasRefProdCheck ) {
                $('.audiences_form_select').find('.button-label').addClass('warning'); 
                $('.product_not_all_trigger.product-audiences-wrap input[type="checkbox"]').addClass('warning');
            }
            
            return false;
        }
        else{
            //remove warnings tones and styles
            $('.customToneText').removeClass('warning');
            $('.customStyleText').removeClass('warning');
            $('.tone_and_style_form_select').find('.button-label').removeClass('warning'); 
            $('.product-styles-cb').removeClass('warning');
            $('.product-wrap .selectize-input').removeClass('warning');

            ///remove warnings audience
            $('.audiences_form_select').find('.button-label').removeClass('warning'); 
            $('.product-audiences-cb').removeClass('warning');
        }

        popupGenerateCompleted('hide');
        
        var number_of_changes_unsave = checkChanges( 'generate' );
        if ( number_of_changes_unsave > 0 && !$(this).hasClass('proceed') ) {
            $('.page-generate-all').addClass('proceed');
            popupUnsavedGenerateAll('#product-generate-forced', 'bulk', '' );
            return false;
        }

        button.addClass('disabled');
        button.addClass('generating');
        
        $('.wta-generate-cta-radio-wrap').addClass('generation-ongoing');
        show_ongoing_generation_tooltip( 'show' );

        $('.generate-wrapper .button-primary.toggle').addClass('disabled');

        $('.global-loader').addClass('is-active');
        $('.ai-logo').addClass('hide');
        $('.bulk-button-text').addClass('disabled');
        $('.checkboxes-all').addClass('disabled');
        $('.checkboxes-all').prop('disabled', true );

        //remove wta_bulk_process and wta_bulk_complete class since we made it this far
        $('.writetext-metabox').removeClass('wta_bulk_process');
        $('.writetext-metabox').removeClass('wta_bulk_complete');

        if ( ! button.is(':disabled') && $('.writetext-metabox.wta_bulk_process').length  == 0 ) {
            $('#postbox-container-2').find('.selection').each(function(){
                $(this).removeClass('selected');
            });
            var product_id = $('#edit_post_id').attr('value');
            var atts = [];
            $('#woocommerce-product-attributes').find('.attr-checkboxes').each( function(){
                if ( $(this).is( ':checked' ) ) {
                    atts.push( $(this).data('apiname') );
                }   
            });   
            var tones = [];
            $('.product-form-container').find('.product-tones-wrap').find('.product-tones-cb:checked').each( function(){
                tones.push( $(this).val() );
            });
            
            var audiences = [];
            $('.product-form-container').find('.product-audiences-wrap').find('.product-audiences-cb:checked').each( function(){
                audiences.push( $(this).val() );
            });

            var styles = $('.product-form-container').find('.product-styles-wrap').find('.product-styles-cb:checked').val();
            var date = new Date();
            var offset = date.getTimezoneOffset();

            var semanticKeywords = [];
            if (  $('.semantic-keywords-wrapper-list-wrapper .semantic-keyword.active').length > 0 ){
                $('.semantic-keywords-wrapper-list-wrapper .semantic-keyword.active').each( function(){
                    semanticKeywords.push( $(this).find('.keyword-name').text() );
                });   
            }

            var keywords = [];
            if (  $('.target-keywords-wrapper .target-keywords-list-wrapper .result').length > 0 ){
                $('.target-keywords-wrapper .target-keywords-list-wrapper .result').each( function(){
                    keywords.push( $(this).find('.keyword-name').text() );
                });   
            }

            var customAudience = '';
            if( $('.product-form-container').find('.input-text-suggested-audiance').length > 0 ){
                customAudience =  $('.product-form-container').find('.input-text-suggested-audiance').val();
            }

            var customTone = '';
            if( $('.customToneText').val().trim() != '' ){
                tones = [];
                customTone = $('.customToneText').val();
            }

            var customStyle = '';
            if( $('.customStyleText').val().trim() != '' ){
                styles = '';
                customStyle = $('.customStyleText').val();
            }

            if( rewriteText == 1 ) {
                $('#product-generate-completed .loading-header-details > span').html(WTAI_OBJ.rewriteCompleteTextPopup);
            } else {
                $('#product-generate-completed .loading-header-details > span').html(WTAI_OBJ.generateCompleteTextPopup);
            }

            var referenceProductID = '';
            if( $('#customStyleRefprod').is(':checked')) {
                var referenceProductData = $('select.customStyleRefprodsel').val();
                var refProductArr = referenceProductData.split('-');
                referenceProductID = refProductArr[0];
            }

            if( ! referenceProductID ){
                $('.generate-wrapper .button-primary.toggle').addClass('generating');
            }

            var includeFeaturedImage = 0;
            if( $('.wta-product-attr-image-wrap #product-main-image').is(':checked') && 
                $('#postbox-container-2 .writetext-metabox .checkboxes:checked').length > 0 ){
                includeFeaturedImage = 1;
            }

            var altimages = [];
            $('.wta-product-alt-images-main-wrap .checkboxes-alt').each(function(){
                if( $(this).is(':checked') && $(this).prop('disabled') == false ){
                    altimages.push( $(this).val() );
                }
            });

            //get keyword analysis views count
            var keywordAnalysisViewsCount = $('.wta-keyword-analysis-view').val();

            var fieldsToProcessSequence = ['page_title', 'page_description', 'product_description', 'product_excerpt', 'open_graph'];
            var fieldsToProcess = [];
            var fieldsToProcessSelected = [];

            $('#postbox-container-2').find('.writetext-metabox').each(
                function(){
                    if ( $(this).find('.postbox-header').find('.checkboxes').is( ':checked' ) ) {
                        var data_object = $(this);

                        var processFieldGeneration = true;
                        if( rewriteText == 1 ) {
                            var currentValue = data_object.find('.current-value .text-message').text();
                            if( currentValue.trim() == '' ){
                                processFieldGeneration = false;
                            }
                        }

                        if( processFieldGeneration ){
                            data_object.addClass('disabled_click'); //start of disable click
                            data_object.addClass('wta_bulk_process');
                            data_object.addClass('metabox-update');

                            data_object.find('.wta-single-transfer-btn').addClass('disabled_button');
                            data_object.find('.wta-single-transfer-btn').addClass('has-data-to-transfer');

                            updateToolTipForTransferSingleButton( 1 );

                            var type = data_object.data('type');
                            var id = data_object.find('textarea').attr('id');
                            data_object.find('.checkboxes').prop('disabled', true );
                            
                            clearEditor(id, type);

                            removeHighlightkeywordsByField( id );

                            fieldsToProcessSelected.push( type );

                            data_object.find('.wta-generate-disable-overlay-wrap').removeClass('shown');
                        }                        
                    }
                }
            );   

            // Loader for alt text generation

            if( altimages.length > 0 && WTAI_OBJ.is_premium == '1' ){
                $('.alt-writetext-metabox .postbox-header .checkboxes').prop('disabled', true);
                $('.alt-writetext-metabox').addClass('disabled_click');
                
                $('.wta-image-alt-metabox').each(function(){
                    if( $(this).find('.checkboxes-alt').is(':checked') && $(this).hasClass('wta-error-upload') == false ){
                        $(this).find('.wp_editor_setup_alt').prop('disabled', true);
                        $(this).find('.checkboxes-alt').prop('disabled', true);
                        $(this).find('.wp_editor_setup_alt').val('');
                        $(this).find('.wta-typing-cursor-alt-wrap').addClass('shown');
                        $(this).find('.wta-single-transfer-btn').addClass('disabled_button');
                        $(this).find('.wta-generate-disable-overlay-wrap').removeClass('shown');
                        $(this).addClass('loading');
                    }
                    else if( $(this).find('.checkboxes-alt').is(':checked') && $(this).hasClass('wta-error-upload') == true ){
                        $(this).find('.wp_editor_setup_alt').prop('disabled', true);
                        $(this).find('.checkboxes-alt').prop('disabled', true);
                        $(this).find('.wp_editor_setup_alt').val('');
                        $(this).find('.wta-typing-cursor-alt-wrap').removeClass('shown');
                        $(this).find('.wta-single-transfer-btn').addClass('disabled_button');
                        $(this).find('.wta-generate-disable-overlay-wrap').addClass('shown');
                        $(this).removeClass('loading');
                    }
                });
            }

            if( ( includeFeaturedImage == 1 || altimages.length > 0 ) && button.hasClass('pre-process-image-done') == false && WTAI_OBJ.is_premium == '1' ){
                $('.wta-image-alt-metabox').removeClass('wta-error-upload');
                $('#postbox-container-2 .checkboxes-alt').prop('disabled', true);
                
                var loaderEstimatedTime = $('#loader-estimated-time');
                var preprocessImageLoader = $('#preprocess-image-loader');

                // Check if both elements exist
                if (preprocessImageLoader.length > 0 && loaderEstimatedTime.length > 0) {
                    if (loaderEstimatedTime.is(':visible') ) {
                        preprocessImageLoader.clone().appendTo(loaderEstimatedTime).show();
                    } else {
                        preprocessImageLoader.show();
                    }
                } 

                //added 2024.03.05
                $('#wpcontent').addClass('preprocess-image');
                
                //split the images into batches of 10
                var altImagesBatches = [];
                var aictr = 0;
                var aibatchid = 0;
                altImagesBatches[ aibatchid ] = [];

                $.each(altimages, function( index, alt_image_id ) {
                    if( aictr == 10 ){
                        aictr = 0;
                        aibatchid++;

                        altImagesBatches[ aibatchid ] = [];
                    }

                    //console.log("batch counter " + aictr + " >> " + aibatchid);

                    altImagesBatches[ aibatchid ][ aictr ] = alt_image_id;

                    aictr++;
                });

                // TODO! IMAGE BATCHES PROCESSING
                //console.log('alt batches: ');
                //console.log( altImagesBatches );

                // counter goes here
                window.currentAltImageBatch = 0;
                window.maxAltImageBatchNo = aibatchid;
                window.altImageForUpload = altimages;
                window.altImageSuccessForUpload = [];
                window.altImageBatchForUpload = altImagesBatches;
                window.altImageIdsError = [];

                // Pre process images first.
                process_image_upload_single( product_id, altImagesBatches[0], includeFeaturedImage );

                $('.writetext-slide-right-text-wrapper .close').addClass('disabled');
                $('.writetext-slide-right-text-wrapper .button-prev').addClass('disabled-nav');
                $('.writetext-slide-right-text-wrapper .button-next').addClass('disabled-nav');

                return;
            }
            
            $('.loader-generate #preprocess-image-loader').remove();
            $('#preprocess-image-loader').hide();

            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');

            $('.writetext-slide-right-text-wrapper .close').removeClass('disabled');
            $('.writetext-slide-right-text-wrapper .button-prev').removeClass('disabled-nav');
            $('.writetext-slide-right-text-wrapper .button-next').removeClass('disabled-nav');

            $.each(fieldsToProcessSequence, 
                function( index, fieldSequence ) {
                    if( fieldsToProcessSelected.includes( fieldSequence ) ){
                        fieldsToProcess.push(fieldSequence);
                    }
                }
            );

            var hasProductGenerationError = false;

            var creditCountNeeded = $('.generate-wrapper .page-generate-all .credvalue').text();
            if( rewriteText == 1 ) {
                creditCountNeeded = $('.generate-wrapper .btn-rewrite-generate .credvalue').text();
            }

            var otherproductdetails = '';
            if( $('#woocommerce-product-attributes #other-product-details').is(':checked') ){
                otherproductdetails = $('#woocommerce-product-attributes #field-input-otherproductdetails').val();
            }

            $('.postbox.alt-writetext-metabox').attr('data-message', '');
            $('#product-generate-completed .loading-header-details').find('.alt-image-notice').html( '' );

            handle_single_bulk_buttons( 'disable' );

            setTimeout(function() {
                if ( $('#postbox-container-2').find('.wta_bulk_process').length || altimages.length > 0 ) {
                    //set data and other details per field
                    if ( $('#postbox-container-2').find('.wta_bulk_process').length || altimages.length > 0 ){
                        var queueAPI = 1; //set all fields to queue and not just product excerpt and product description
                        
                        var successful_image_for_upload = [];
                        var error_image_for_upload = [];
                        if( altimages.length > 0 ){
                            if( window.altImageSuccessForUpload.length != null ){
                                successful_image_for_upload = window.altImageSuccessForUpload;
                                error_image_for_upload = window.altImageIdsError;
                            }
                        }

                        var wtai_nonce = get_product_edit_nonce();

                        var data = {
                            action                    : 'wtai_generate_text',
                            product_id                : product_id,
                            browsertime               : offset,
                            attr_fields               : atts.join(','),
                            tones                     : tones.join(','),
                            audiences                 : audiences.join(','),
                            styles                    : styles,
                            otherproductdetails       : otherproductdetails,
                            options                   : WTAI_OBJ.option_choices,
                            fields                    : fieldsToProcess.join(','), 
                            save_generated            : 1,
                            customAudience            : customAudience,
                            semanticKeywords          : semanticKeywords.join(','),
                            keywords                  : keywords.join(','),
                            queueAPI                  : queueAPI,
                            customTone                : customTone,
                            customStyle               : customStyle,
                            rewriteText               : rewriteText,
                            referenceProductID        : referenceProductID,
                            keywordAnalysisViewsCount : keywordAnalysisViewsCount,
                            creditCountNeeded         : creditCountNeeded,
                            doingBulkGeneration       : '0',
                            includeFeaturedImage      : includeFeaturedImage,
                            altimages                 : successful_image_for_upload.join(','),
                            altimageserror            : error_image_for_upload.join(','),
                            wtai_nonce                : wtai_nonce
                        };
                        
                        if( fieldsToProcess.length > 0 ){                        
                            $.each(fieldsToProcess, 
                                function( key_bulk, fieldType ){
                                
                                var meta_object = $('.writetext-metabox-' + fieldType);
                                var type = meta_object.data('type');

                                $('#product-details-'+type).find('.wta-generate-textarea-wrap .mce-edit-area').removeClass('generated');

                                if ( meta_object.find('#'+type+'_length_min').length > 0 ){
                                    data[type+'_length_min'] = meta_object.find('#'+type+'_length_min').val();
                                }
                                if ( meta_object.find('#'+type+'_length_max').length > 0 ){
                                    data[type+'_length_max'] = meta_object.find('#'+type+'_length_max').val();
                                }

                                if( window.WTAStreamConnected ){
                                    var elemId = '';
                                    if ( meta_object.find('.inside').find('.columns-3').find('.wp_editor_setup').length > 0 ){
                                        elemId = meta_object.find('.inside').find('.columns-3').find('.wp_editor_setup').attr('id');
                                    } else if ( meta_object.find('.inside').find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                                        elemId = meta_object.find('.inside').find('.columns-3').find('.wp_editor_setup_others').attr('id');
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

                        $.ajax({
                            type: 'POST',
                            dataType: 'JSON',
                            url: WTAI_OBJ.ajax_url,
                            data: data, 
                            success: function(data) {
                                var is_premium = data.is_premium;

                                if( data.access ){
                                    if ( data.message ){
                                        if ( data.message == 'expire_token' ){
                                            if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                                $('.writetext-edit-product-line' ).find('#message').remove();
                                            }

                                            //display general error message during generation
                                            $('<div id="message" class="wta-generation-error error notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                                        }
                                        else{
                                            if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                                $('.writetext-edit-product-line' ).find('#message').remove();
                                            }

                                            //display general error message during generation
                                            $('<div id="message" class="wta-generation-error error notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                                            
                                            $('.writetext-metabox.wta_bulk_process').each(function(){
                                                if( $(this).hasClass('wta_bulk_complete') ){
                                                }
                                                else{
                                                    $(this).addClass('loading_metabox');
                                                }
                                            });

                                            $.each(fieldsToProcess, function( key_bulk, type ){
                                                var meta_object = $('.writetext-metabox-' + type);

                                                $('#product-details-'+type).removeClass('disabled_click');

                                                if ( $('#product-details-'+type).hasClass('metabox-update') ){
                                                    $('#product-details-'+type).removeClass('metabox-update');
                                                }

                                                $('.writetext-metabox-' + type).addClass('loading_metabox');
                                                
                                                $('.writetext-metabox-' + type).removeClass('wta_bulk_process');
                                                $('.writetext-metabox-' + type).removeClass('wta_bulk_complete');

                                                if( window.WTAStreamConnected ){
                                                    window.wtaStreamData[type] = [];
                                                }

                                                fetchFreshTextFromAPI( product_id, type, true );

                                                //meta_object.addClass('wta_bulk_complete');
                                                meta_object.removeClass('disabled_click');
                                                meta_object.find('.checkboxes').prop('disabled', false);
                                            });

                                            if( altimages.length > 0 ){
                                                $('.wta-image-alt-metabox').removeClass('loading');
                                                $('.wta-image-alt-metabox').removeClass('wta_bulk_complete');
                                                $('.alt-writetext-metabox .postbox-header .checkboxes').prop('disabled', false);
                                                $('.alt-writetext-metabox').removeClass('disabled_click');
                                                $('.wta-image-alt-metabox .wp_editor_setup_alt').prop('disabled', false);

                                                $('.page-generate-all').removeClass('pre-process-image-done');

                                                console.log('error image premium to free ' + altimages.join(','));

                                                fetchFreshImageAltTextFromAPI( altimages.join(','), '0', '1' );                                                
                                            }

                                            $('#preprocess-image-loader').hide();

                                            maybeDisableBulkButtons();
                                        }

                                        $('.wp-filter #checkboxes-all').removeClass('disabled');
                                        $('.wp-filter #checkboxes-all').prop('disabled', false);

                                        hasProductGenerationError = true;

                                        button.removeClass('disabled');
                                        button.removeClass('proceed');

                                        $('.page-generate-all').attr('data-rewrite', '0');

                                        if( ! hasRefProd ){
                                            $('.generate-wrapper .button-primary.toggle').removeClass('disabled');
                                        }

                                        $('.generate-wrapper .button-primary.toggle').removeClass('generating');

                                        $('.wta-collapse-expand-wrapper .checkboxes-all').removeClass('disabled');
                                        $('.wta-collapse-expand-wrapper .checkboxes-all').prop('disabled', false );

                                        $('.wta-generate-cta-radio-wrap').removeClass('generation-ongoing');
                                        show_ongoing_generation_tooltip( 'hide' );

                                        handle_single_product_edit_state( is_premium );
                                        handle_density_premium_state( is_premium );

                                        $('.writetext-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');
                                    } 
                                    else{
                                        if( data.results ){
                                            if( queueAPI == 0 ){
                                                var doProcessTextGeneration = true; //debug signal r set to false
                                                if( $('body.open-single-slider').length && $('#edit_post_id').length ){

                                                    var current_post_id = $('#edit_post_id').val();
                                                    if( parseInt( current_post_id ) != product_id ){
                                                        $('.global-loader').removeClass('is-active');

                                                        doProcessTextGeneration = false;
                                                    }
                                                }

                                                if( doProcessTextGeneration ){       
                                                    $.each(fieldsToProcess, function( key_bulk, type ){      
                                                        var meta_object = $('.writetext-metabox-' + type);

                                                        $('#product-details-'+type).find('.wta-generate-textarea-wrap .mce-edit-area').addClass('generated');

                                                        $('#product-details-'+type).find('.inside').find('#field-input-'+type+'_id').attr('value', data.results[product_id][type]['text_id'] );
                                                        
                                                        if( window.WTAStreamConnected ){                                                        
                                                            var id = '';
                                                            if ( $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup').length > 0 ){
                                                                id = $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup').attr('id');
                                                                if( tinymce.get(id) ){
                                                                    tinymce.get(id).setContent( data.results[product_id][type]['text'].replace(/\n/g, '<br/>') );
                                                                }
                                                            } else if ( $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                                                                id = $('#product-details-'+type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').attr('id');
                                                                if( tinymce.get(id) ){
                                                                    tinymce.get(id).setContent( data.results[product_id][type]['text'].replace(/\n/g, '<br/>') );
                                                                }
                                                            }

                                                            if( tinymce.get(id) ){                                     
                                                                $('#product-details-'+type).removeClass('disabled_click');

                                                                if ( $('#product-details-'+type).hasClass('metabox-update') ){
                                                                    $('#product-details-'+type).removeClass('metabox-update');
                                                                }

                                                                typeCountMessage(type, tinymce.get(id).getContent({format: 'text'}) );
                                                                
                                                                updateProductGridGenerateSave(id); 

                                                                fetchFreshTextFromAPI( product_id, type, true );
                                                            
                                                                updateHiddentext(id);
                                                                try{
                                                                    getKeywordOverallDensity();
                                                                }
                                                                catch( exc ){
                                                                }
                                                            }

                                                            window.wtaStreamData[type] = [];
                                                        }
                                                        else{ 
                                                            if ( meta_object.find('.inside').find('.columns-3').find('.wp_editor_setup').length > 0 ){
                                                                var id = meta_object.find('.inside').find('.columns-3').find('.wp_editor_setup').attr('id');
                                                            } else if ( meta_object.find('.inside').find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                                                                var id = meta_object.find('.inside').find('.columns-3').find('.wp_editor_setup_others').attr('id');
                                                            }

                                                            $('#product-details-'+type).removeClass('disabled_click');
                                                            if ( $('#product-details-'+type).hasClass('metabox-update') ){
                                                                $('#product-details-'+type).removeClass('metabox-update');
                                                            }
                                                            
                                                            typeWriterBulk( id, data.results[product_id][type]['text'].replace(/\n/g, '<br/>'), 0, 100, type );
                                                            putGridAutomatic( product_id, type, data.results[product_id][type]['text'], data.results[product_id][type]['trim'], '' );

                                                            meta_object.addClass('wta_bulk_writing');
                                                            meta_object.addClass('wta_bulk_complete');
                                                            meta_object.removeClass('disabled_click');
                                                            meta_object.find('.checkboxes').prop('disabled', false);
                                                            updateHiddentext(id);
                                                        }
                                                    });
                                                }
                                            }
                                            else{
                                                $.each(fieldsToProcess, function( key_bulk, type ){
                                                    if( window.WTAStreamConnected ){
                                                        window.wtaStreamQueueProcessing = true;
                                                    }
                                                    else{
                                                        //do fallback if singalr not present
                                                        process_queue_generate( data.results.requestId, product_id, type );
                                                    }
                                                });

                                                if( altimages.length > 0 ){
                                                    if( window.WTAStreamConnected ){
                                                        window.wtaStreamQueueProcessing = true;
                                                    }
                                                }
                                            }

                                            maybeDisableBulkButtons();

                                            $('.product-generate-completed-popup .wtai-notif-error-altimage-fields').html( '' );
                                            if( data.error_alt_image_message != '' ){
                                                $('.product-generate-completed-popup .wtai-notif-error-altimage-fields').html( data.error_alt_image_message );
                                            }
                                        }
                                    }

                                    handle_single_product_edit_state( is_premium );
                                    handle_density_premium_state( is_premium );
                                } 
                                else {
                                    if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                        $('.writetext-edit-product-line' ).find('#message').remove();
                                    }

                                    //display general error message during generation
                                    $('<div id="message" class="wta-generation-error error notice is-dismissible"><p>'+WTAI_OBJ.access_denied+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                                }

                                $('.page-generate-all').removeClass('pre-process-image-done');
                            }
                        });
                    }

                    var processTimerCount = 0;
                    completeWriting = setInterval(function(){
                        var conditions = 0;
                        var passed_conditions = 0;
                        if( $('#postbox-container-2').find('.wta_bulk_process').length ){
                            conditions++;

                            if( $('.wta_bulk_process:not(.wta_bulk_complete)').length == 0 ){
                                passed_conditions++;
                            }
                        }
                        if( altimages.length > 0 ){
                            conditions++;

                            //console.log( 'alt completed length ' + $('.wta-image-alt-metabox:not(.wta_bulk_complete)').length );
                            if( $('.wta-image-alt-metabox.loading:not(.wta_bulk_complete)').length == 0 ){
                                passed_conditions++;
                            }
                        }

                        var passedAllCondition = false;
                        if( conditions == passed_conditions ){
                            passedAllCondition = true;
                        }

                        if ( ( ( $('#postbox-container-2').find('.wta_bulk_process').length && $('.wta_bulk_process:not(.wta_bulk_complete)').length == 0 ) || 
                            ( altimages.length > 0 && $('.wta-image-alt-metabox.loading:not(.wta_bulk_complete)').length == 0 ) ) && 
                            ! hasProductGenerationError && passedAllCondition ){

                            $('.wta_bulk_process').each(
                                function(){
                                var meta_object = $(this);
                                meta_object.removeClass('wta_bulk_complete');
                                meta_object.removeClass('wta_bulk_writing');
                                
                                meta_object.removeClass('wta_bulk_process');
                                meta_object.find('.checkboxes').prop('disabled', false );
                                meta_object.removeClass('disabled_click');
                            }); 
                            
                            //remove completed class
                            $('.wta-image-alt-metabox').removeClass('loading');
                            $('.wta-image-alt-metabox').removeClass('wta_bulk_complete');
                            $('.alt-writetext-metabox .postbox-header .checkboxes').prop('disabled', false);
                            $('.alt-writetext-metabox').removeClass('disabled_click');
                            $('.wta-image-alt-metabox .wp_editor_setup_alt').prop('disabled', false);

                            $('.page-generate-all').removeClass('pre-process-image-done');

                            button.removeClass('disabled');
                            button.removeClass('proceed');

                            $('.checkboxes-all').removeClass('disabled');
                            $('.checkboxes-all').prop('disabled', false );
                            $('.wta-review-check').prop('disabled', false );
                            $('.wta-review-check').prop('checked', false );

                            clearInterval(completeWriting);

                            getKeywordOverallDensity();
                            
                            if( $('body.open-single-slider' ).length > 0 && $('#postbox-container-2').find('.disabled_click').length == 0  ){
                                $('.global-loader').removeClass('is-active');

                                setTimeout(function() {
                                    popupGenerateCompleted('show', singleGenerationErrorFields);

                                    reset_image_alt_local_data();
                                    singleGenerationErrorFields = [];
                                    window.wtaStreamQueueProcessing = false;

                                    $('.wta-image-alt-metabox').removeClass('wta-error-upload');

                                    $('.page-generate-all').attr('data-rewrite', '0');

                                    handle_single_bulk_buttons( 'enable' );
                                    handle_save_button_state();
                                    handle_single_transfer_button_state();
                                    bulk_transfer_button_behavior();

                                    if( $('input.customStyleRefprod').is(':checked') == false ){
                                        $('.generate-wrapper .button-primary.toggle').removeClass('disabled');
                                    }
                                    else{
                                        $('.generate-wrapper .button-primary.toggle').addClass('disabled');
                                    }

                                    $('.generate-wrapper .button-primary.toggle').removeClass('generating');

                                    //reset keyword views analysis count
                                    updateKeywordAnaysisViewCount( true );
                                }, 300);  
                            }
                        }
                        else{
                            //maybe reset if idle for 3 mins
                            if( processTimerCount > 180000 && $('.global-loader').hasClass('is-active') == false && ! hasProductGenerationError ){
                                singleGenerationResetIdle();
                            }
                        }

                        processTimerCount = processTimerCount + 50;
                    }, 50 );
                }
            }, 200);    
        }
        e.preventDefault();
    });

   $(document).on('click', '.bulk-button-text', function(e) {
    var button = $(this);
    
    if ( button.hasClass('disabled-during-generation') ){
        return;
    }
    
    $('#restore-global-setting-completed').hide();

    
    if( $('#message-text-type-error.error').length ) {
        $('#message-text-type-error.error').remove();
    }
    if ( ! button.hasClass('disabled') ){
        $('.writetext-slide-right-text-wrapper .close').addClass('disabled');
        $('.writetext-slide-right-text-wrapper .button-prev').addClass('disabled-nav');
        $('.writetext-slide-right-text-wrapper .button-next').addClass('disabled-nav');

        popupGenerateCompleted('hide');

        /*Checking Media / Shortcode exist*/
        var submittype = button.data('typesave');
        $('.bulk-button-text').addClass('disabled');
        $('.ai-logo').addClass('hide');
        $('.global-loader').addClass('is-active');

        var values = {};
        var ids = {};
        var fieldsToProcess = [];
        var hasDataToProcess = false;
        $('#postbox-container-2').find('.writetext-metabox').each( function(){
            var data_object = $(this);

            var saveField = true;
            if ( submittype == 'bulk_transfer' ){
                if( data_object.find('.checkboxes').is(':checked') == false ){
                    saveField = false;
                }
            }

            if( saveField ){
                var type = data_object.find('.checkboxes').data('type');
                var source_val = '';
                data_object.find('.columns-1').addClass('loading');
                data_object.find('.single-button-text').addClass('disabled');
                if ( data_object.find('.columns-3').find('.wp-editor-wrap').length > 0 ){
                    data_object.find('.columns-3').find('.wp-editor-wrap').addClass('loading');
                } else if ( data_object.find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                    data_object.find('.columns-3').find('.wp_editor_setup_others').addClass('loading');
                } else {
                    data_object.find('.columns-3').find('textarea').prop('disabled', true );
                }

                var id = '';
                if ( data_object.find('.columns-3').find('.wp_editor_setup').length > 0 ){
                    id = data_object.find('.columns-3').find('.wp_editor_setup').attr('id');
                    source_val =  wp.editor.getContent(id); // Visual tab is active
                } else if ( data_object.find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                    id = data_object.find('.columns-3').find('.wp_editor_setup_others').attr('id');
                    source_val =  wp.editor.getContent(id); // Visual tab is active
                } else if ( data_object.find('.columns-3').find('textarea').length > 0 ){
                    source_val =  data_object.find('.columns-3').find('textarea').val();
                }

                hasChange = false;
                if ( submittype == 'bulk_transfer' ){
                    hasChange = true;
                    fieldsToProcess.push( type );
                }
                else{
                    hasChange = true;

                    var source_newvalue = data_object.find('.data-newtext').text();
                    var source_newvalue_stripped = removeLastPipe( data_object.find('.data-newtext').text() );
                    var source_origvalue = data_object.find('.data-origtext').text();
                    var current_value = data_object.find('.current-value p.text-message').text() + '|';

                    /*console.log('save ' + type);
                    console.log('source_newvalue ' + type, source_newvalue);
                    console.log('current_value ' + type, current_value);
                    console.log('are equal ' + type, areEqualIgnoringWhitespaceAndNewline( source_newvalue, current_value ));*/
                    if( areEqualIgnoringWhitespaceAndNewline( source_newvalue, current_value ) == false && source_newvalue_stripped != '' ){
                        fieldsToProcess.push( type );
                    }
                }

                updateHiddentext(id);

                if ( source_val == '' ){
                    hasChange = false;
                }

                if ( hasChange && data_object.find('.columns-3').find('input[type="hidden"]').attr('value') ) {
                    ids[type] = data_object.find('.columns-3').find('input[type="hidden"]').attr('value');
                    values[type] = source_val;

                    data_object.addClass('disabled_click');

                    hasDataToProcess = true;
                }
            }           
        }); 

        var date = new Date();
        var offset = date.getTimezoneOffset();
        
        var api_publish = 0;
        var do_process = false;
        if ( submittype == 'bulk_transfer' ){
            api_publish = 1;

            if( $('#postbox-container-2 .writetext-metabox .checkboxes:checked').length > 0 ){
                do_process = true;
            }
        } else {
            api_publish = 0;

            do_process = true;
        }

        console.log('values ' + values.length, values);
        console.log('fieldsToProcess', fieldsToProcess);

        /*if( values == null ){
            do_process = false;
        }
        else{
            if( values.length === undefined ){
                do_process = false;
                console.log('values is not an array');
            }
            if( values.length <= 0 ){
                do_process = false;
            }
        }*/

        if( hasDataToProcess ){
            do_process = true;
        }
     
        //Save / Transfer normal text types
        //temp disable for testing
        if( do_process ){      
            var wtai_nonce = get_product_edit_nonce();

            $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_store_bulk_text',
                browsertime : offset,
                product_id  :  $('#edit_post_id').attr('value'),
                data_ids    : ids, 
                data_fields : values,
                publish: api_publish,
                submittype: submittype,
                wtai_nonce: wtai_nonce,
            },
            success: function( data ){
                if( data.access ){
                    if ( data.message ) {
                        if ( data.message == 'expire_token' ){
                            if ( $('.writetext-edit-product-line' ).find('#message-text-type-error').length > 0  ){
                                $('.writetext-edit-product-line' ).find('#message-text-type-error').remove();
                            }
                            $('<div id="message-text-type-error" class="error notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        } else {
                            if ( $('.writetext-edit-product-line' ).find('#message-text-type-error').length > 0  ){
                                $('.writetext-edit-product-line' ).find('#message-text-type-error').remove();
                            }
                            $('<div id="message-text-type-error" class="error notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        }

                        $('.writetext-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');
                    } else {
                            if ( data.results ){
                                if ( submittype == 'bulk_transfer' ) {
                                    $('#major-publishing-actions').find('.bulk-button-text ').removeClass('proceed');

                                    $.each( data.results[ $('#edit_post_id').attr('value') ], function ( post_field_type, post_field_value ) {
                                        var textcount = '';
                                        var class_limit = '';
                                        switch( post_field_type ){
                                            case 'product_description':
                                            case 'product_excerpt':
                                                break;
                                            default:
                                                
                                                var source_string_count =  post_field_value['count'];
                                                var count = source_string_count+'/'+WTAI_OBJ.text_limit[post_field_type];
                                                count = '<span class="char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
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

                                        var content = data.results[ $('#edit_post_id').attr('value') ][post_field_type]['text'];
                                        content = $('<div>').html(content);
                                        content.find('.highlight, .highlight2').contents().unwrap();
                                        var htmlContent = content.html();

                                        var generatedText = '';
                                        if( post_field_type == 'product_description' || post_field_type == 'product_excerpt' ){
                                            generatedText = htmlContent;
                                        }
                                        else{
                                            //generatedText = htmlContent.replace(/\n/g, '<br>');
                                            generatedText = htmlContent;
                                            generatedText = removeLastBR( generatedText );
                                        }

                                        var generatedCharCount = 0;
                                        if( post_field_type == 'product_description' || post_field_type == 'product_excerpt' ){
                                            generatedCharCount = data.results[ $('#edit_post_id').attr('value') ][post_field_type]['string_count'];
                                        }
                                        else{
                                            generatedCharCount = $('#product-details-'+post_field_type ).find('.generate-value-wrapper .char-counting .char-count').attr('data-count');
                                        }
                                        
                                        var generatedWordCount = $('#product-details-'+post_field_type ).find('.generate-value-wrapper .char-counting .word-count').attr('data-count');

                                        $('#product-details-'+post_field_type ).find('.current-value-wrapper').find('.current-text').find('p').html( generatedText );
                                        $('#product-details-'+post_field_type ).find('.current-value-wrapper').find('.wta-static-count-display').find('.char-count').html( generatedCharCount );
                                        $('#product-details-'+post_field_type ).find('.current-value-wrapper').find('.wta-static-count-display').find('.word-count').html( generatedWordCount );
                                    
                                        updateProductGridTransfer(post_field_type,htmlContent);   
                                        
                                        var id = '';
                                        if ( $('#product-details-'+post_field_type).find('.inside').find('.columns-3').find('.wp_editor_setup').length > 0 ){
                                            id = $('#product-details-'+post_field_type).find('.inside').find('.columns-3').find('.wp_editor_setup').attr('id');
                                        } else if ( $('#product-details-'+post_field_type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                                            id = $('#product-details-'+post_field_type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').attr('id');
                                        }    

                                        if( id != '' ){
                                            updateHiddentext(id);
                                        }
                                    });

                                    rewrite_toggle_credit_behavior();

                                    //check mark as reviewed
                                    $('.wta-review-check').prop('checked', true);
                                    $('.wta-review-check').prop('disabled', true);
                                    $('.wta-review-check').closest('.review-wrapper').addClass('wta-review-wrapper-disabled');

                                    //disable save button
                                    $('#save-action .bulk-button-text').addClass('disabled');
                                }
                                else{
                                   
                                } 

                                if(submittype == 'bulk_generated'){
                                    bulk_transfer_button_behavior();
                                    $('.bulk-button-text').removeClass('disabled');

                                    //check mark as reviewed
                                    $('.wta-review-check').prop('checked', false);
                                    $('.wta-review-check').prop('disabled', false);
                                    $('.wta-review-check').closest('.review-wrapper').removeClass('wta-review-wrapper-disabled');

                                    //disable save button
                                    $('#save-action .bulk-button-text').addClass('disabled');
                                }

                                $.each( data.results, function( post_id, post_fields ){
                                    $.each(post_fields, function( post_field, post_values ) {

                                        var table_row_object = $('#wta_table_list_'+post_id);
                                        if ( post_field == 'generate_date' || post_field == 'transfer_date' ){
                                            table_row_object.find('.wta_'+post_field).html(post_values);
                                        } else {
                                            table_row_object.find('.'+post_field).html(post_values['trim']);
                                            table_row_object.find('.'+post_field).attr('data-text', post_values['text']);
                                            if (post_field.indexOf('wta_') !== -1) {
                                                var nonwta = post_field.replace('wta_', '');
                                                
                                                if ( table_row_object.find('.transfer_'+nonwta).find('.transfer_feature').hasClass('disabled_button') ){
                                                    table_row_object.find('.transfer_'+nonwta).find('.transfer_feature').removeClass('disabled_button');
                                                }
                                            } else {
                                                var nonwta = post_field;
                                            }

                                            //lets reenable tooltip
                                            table_row_object.find('.wta_'+post_field).html(post_values['trim']);
                                            table_row_object.find('.wta_'+post_field).attr('data-text', post_values['text']);

                                            table_row_object.find('.column-'+post_field).html(post_values['trim']);
                                            table_row_object.find('.column-'+post_field).attr('data-text', post_values['text']);

                                            if( post_values['trim'] != post_values['text'] ){
                                                if( $('.wta-show-comparison #comparison').is(':checked') ){

                                                    if( table_row_object.find('.wta_'+post_field).hasClass( 'tooltip_hover' ) == false ){
                                                        table_row_object.find('.wta_'+post_field).addClass('tooltip_hover');


                                                        table_row_object.find('.wta_'+post_field).tooltipster(tooltipster_var);

                                                        table_row_object.find('.column-'+post_field).addClass('tooltip_hover');
                                                        table_row_object.find('.column-'+post_field).tooltipster(tooltipster_var);
                                                    }
                                                }
                                            }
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
                        var class_name = 'error notice ';
                        if ( message ){
                            $('<div id="message-text-type-error" class="'+class_name+' is-dismissible">'+message+'</div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        }
                    }  

                    $('#postbox-container-2').find('.writetext-metabox').each( function(){
                        var data_object = $(this);
                        var type = $(this).data('type');
                        data_object.find('.columns-1').removeClass('loading');
                        data_object.find('.single-button-text').removeClass('disabled');
                        if ( data_object.find('.columns-3').find('.wp-editor-wrap').length > 0 ){
                            data_object.find('.columns-3').find('.wp-editor-wrap').removeClass('loading');
                        } else {
                            data_object.find('.columns-3').find('textarea').prop('disabled', false );
                        }

                        data_object.removeClass('disabled_click');
                       
                        var id = '';
                        var source_val = '';
                        if ( data_object.find('.columns-3').find('.wp_editor_setup').length > 0 ){
                            id = data_object.find('.columns-3').find('.wp_editor_setup').attr('id');
                            source_val =  wp.editor.getContent(id); // Visual tab is active
                        } else if ( data_object.find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                            id = data_object.find('.columns-3').find('.wp_editor_setup_others').attr('id');
                            source_val =  wp.editor.getContent(id); // Visual tab is active
                        } else if ( data_object.find('.columns-3').find('textarea').length > 0 ){
                            source_val =  data_object.find('.columns-3').find('textarea').val();
                        }

                        if( data_object.find('.checkboxes').is(':checked') == true ){                        
                            if ( submittype != 'bulk_transfer' ){
                                if( fieldsToProcess.indexOf(type) != -1 ){
                                    data_object.find('.wta-transferred-status-label').show();
                                    data_object.find('.wta-single-transfer-btn').removeClass('disabled_button');
                                }
                                else{
                                    data_object.find('.wta-transferred-status-label').hide();
                                    data_object.find('.wta-single-transfer-btn').addClass('disabled_button');
                                    data_object.find('.wta-single-transfer-btn').removeClass('has-data-to-transfer');
                                }

                                updateToolTipForTransferSingleButton( 1 );
                            }
                            else{
                                data_object.find('.wta-transferred-status-label').hide();
                                data_object.find('.wta-single-transfer-btn').addClass('disabled_button');
                                data_object.find('.wta-single-transfer-btn').removeClass('has-data-to-transfer');
                                
                                // hide review status flags
                                data_object.find('.wta-status-postheader .wta-status-label.rewrite .wta-extension-review-comment-form').html( '' );
                                data_object.find('.wta-status-postheader .wta-status-label.rewrite .wta-extension-review-label').html('');
                                data_object.find('.wta-status-postheader .wta-status-label.rewrite').addClass('hidden');
                            }
                        }
                        else{
                            if ( submittype != 'bulk_transfer' ){
                                if( fieldsToProcess.indexOf(type) != -1 && source_val != '' ){
                                    data_object.find('.wta-transferred-status-label').show();
                                    data_object.find('.wta-single-transfer-btn').removeClass('disabled_button');
                                }
                                else{
                                    data_object.find('.wta-transferred-status-label').hide();
                                    data_object.find('.wta-single-transfer-btn').addClass('disabled_button');
                                    data_object.find('.wta-single-transfer-btn').removeClass('has-data-to-transfer');
                                }
    
                                updateToolTipForTransferSingleButton( 1 );
                            }
                        }
                    }); 

                    //check if we should disable review after transfer
                    if ( submittype == 'bulk_transfer' ){
                        after_transfer_review_state();
                    }

                    $('#postbox-container-2').find('.writetext-metabox').each( function(){
                        var data_object = $(this);
                        if ( data_object.hasClass('metabox-update') ) {
                            data_object.removeClass('metabox-update');
                        }

                        data_object.removeClass('disabled_click');

                        console.log('remove disabled click');
                    }); 

                    //bulk transfer button behavior
                    //handle_single_transfer_button_state();
                    bulk_transfer_button_behavior();
                }
            }); 
        }

        if( WTAI_OBJ.is_premium == '1' ){
            // Save / Transfer alt image texts
            var altValues = [];
            $('#postbox-container-2').find('.wta-image-alt-metabox').each( function(){
                var data_object = $(this);

                var saveField = false;
                if ( submittype == 'bulk_transfer' ){
                    if( data_object.find('.checkboxes-alt').is(':checked') == true ){
                        saveField = true;
                    }
                }
                else{
                    saveField = true;

                    /*var source_newvalue = data_object.find('.data-newtext').html();
                    var source_origvalue = data_object.find('.data-origtext').html();
                    if ( source_origvalue === source_newvalue ) {
                    } else {
                        saveField = true;
                    }*/
                }

                var attachment_id = $(this).attr('data-id');
                var text_id = data_object.find('.wta-api-data-image_alt_text_id').val();
                var alt_text = data_object.find('.wp_editor_setup_alt').val();

                if( saveField && text_id != '' && alt_text != '' ){
                    var value = {
                        attachment_id: attachment_id,
                        text_id: text_id,
                        alt_text: alt_text,
                    }

                    altValues.push( value );
                }
            }); 

            if( altValues ){
                var product_id = $(this).attr('data-product-id');

                var submit_type = '';
                if ( submittype == 'bulk_transfer' ){
                    submit_type = 'transfer';
                }
                handle_alt_text_save_and_transfer( product_id, altValues, api_publish, submit_type );
            }
        }
    }
    e.preventDefault();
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

$(document).on('click', '.cwe-action-title', function(e){
    e.preventDefault();

    if( $(this).hasClass('disabled_on_edit_button') ){
        return;
    }

    $(this).parent().find('.cwe-action-button.edit').trigger('click');
});

//load tinymce editors
load_tiny_mce();

function load_tiny_mce(){
    $('#wpwrap').find('.wp_editor_setup').each(function(){
        var id = $(this).attr('id');
        wp.editor.initialize( 
            id,
            {
                tinymce: {
                    wpautop: true,
                    plugins : 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wtacustomlink',
                    toolbar1: 'formatselect bold italic underline strikethrough numlist bullist blockquote alignleft aligncenter alignright | wtacustomlink unlink',
                    visual : true,
                    selector: 'textarea',
                    content_css: false,
                    content_style: 'body *{box-sizing: border-box;}.highlight{background-color: #96C3F3; color: #303030; } .highlight2{background-color: #E9E2F2;color: #303030;} .highlight .highlight2{background-color: transparent} .highlight3{background-color: #fccccc;color: #303030;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: #303030;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width:5px; height:16px; display:inline-block; }@keyframes changed {from {rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}blockquote{display: block;margin: 1em;}h1,h2,h3,h4,h5,h6{line-height:1.5;color:#1d2327;margin: 0 0 15px; padding:0; font-weight:600;}h1{font-size: 2em;}h2{font-size: 1.5em;}h3{font-size: 1.17em;}h4{font-size: 1em;}h5{font-size: 0.83em;}h6{font-size: 0.67em;}a{color: #2271b1;}b,strong{font-weight:600;}dd, li { margin-bottom: 6px;font-size:13px; line-height: 17px; color: #303030;}ul,ol{padding:0 0 0 30px;margin-block-start: 1em;margin-block-end: 1em;}ul,ul > li{ list-style: disc;}ol,ol > li{ list-style: decimal;}del { text-decoration: line-through;}',
                    entity_encoding: 'raw'
                },
                quicktags: true
            }, 
            
        );
    }); 

    $('#wpwrap').find('.wp_editor_setup_cloned').each(function(){
        var id = $(this).attr('id');
        wp.editor.initialize( 
            id,
            {
                tinymce: {
                    wpautop: true,
                    plugins : 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wtacustomlink',
                    toolbar1: 'formatselect bold italic underline strikethrough numlist bullist blockquote alignleft aligncenter alignright | wtacustomlink unlink',
                    visual : true,
                    selector: 'textarea',
                    content_css: false,
                    content_style: 'body *{box-sizing: border-box;}.highlight{background-color: #96C3F3; color: transparent; } .highlight2{background-color: #E9E2F2;color: transparent;} .highlight .highlight2{background-color: transparent} .highlight3{background-color: #fccccc;color: #303030;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: transparent;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width:5px; height:16px; display:inline-block; }@keyframes changed {from {rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}blockquote{display: block;margin: 1em;}h1,h2,h3,h4,h5,h6{line-height:1.5;color:#1d2327;margin: 0 0 15px; padding:0; font-weight:600;}h1{font-size: 2em;}h2{font-size: 1.5em;}h3{font-size: 1.17em;}h4{font-size: 1em;}h5{font-size: 0.83em;}h6{font-size: 0.67em;}a{color: #2271b1;}strong{font-weight:600;}.highlight-invalid-check .highlight{background-color: transparent;} .highlight-invalid-check .highlight2{background-color: transparent;}dd, li { margin-bottom: 6px;font-size:13px; line-height: 17px; color: #303030;}ul,ol{padding:0 0 0 30px;margin-block-start: 1em;margin-block-end: 1em;}ul,ul > li{ list-style: disc;}ol,ol > li{ list-style: decimal;}del { text-decoration: line-through;}',
                    entity_encoding: 'raw'
                },
                quicktags: true
            }, 
            
        );
    }); 
    
    $('#wpwrap').find('.wp_editor_setup_others').each(function(){
        var id = $(this).attr('id');
        wp.editor.initialize( 
            id,
            {
                tinymce: {
                    wpautop: true,
                    plugins : 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern',
                    toolbar1: '',
                    toolbar: false, 
                    menubar: false,
                    visual : false,
                    paste_as_text: true,
                    selector: 'textarea',
                    content_css: false,
                    content_style: '.highlight{background-color: #96C3F3; color: #303030;} .highlight2{background-color: #E9E2F2; color: #303030;} .highlight .highlight2{background-color: transparent} .highlight3{background-color: #fccccc;color: #303030;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: #303030;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width: 5px; height:16px; display:inline-block;}@keyframes changed {from {background-color:rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}blockquote{display: block;margin: 1em;}h1,h2,h3,h4,h5,h6{line-height:1.2;}',
                    setup: function (editor) {
                        editor.on('keyup', function () {
                            if ( $('.wta_bulk_process').length == 0 ) {
                                //added condition for #53
                                if ( $('.writetext-metabox .postbox-header .checkboxes:checked').length > 0 ) {
                                    $('.page-generate-all').removeClass('disabled');
                                    $('.generate-wrapper .toggle').removeClass('disabled');
                                }
                                
                                $('.page-generate-all').removeClass('generating');

                                $('#publishing-action .button-interchange').removeClass('disabled');
                            }
                        });
                    },
                    entity_encoding: 'raw'
                },
                quicktags: false
            }, 
        );
    });

    $('#wpwrap').find('.wp_editor_setup_others_cloned').each(function(){
        var id = $(this).attr('id');
        wp.editor.initialize( 
            id,
            {
                tinymce: {
                    wpautop: true,
                    plugins : 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern',
                    toolbar1: '',
                    toolbar: '',
                    visual : true,
                    paste_as_text: true,
                    selector: 'textarea',
                    content_css: false,
                    content_style: '.highlight{background-color: #96C3F3; color: transparent;} .highlight2{background-color: #E9E2F2; color: transparent;} .highlight .highlight2{background-color: transparent} .highlight3{background-color: #fccccc;color: #303030;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: transparent;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width: 5px; height:16px; display:inline-block;}@keyframes changed {from {background-color:rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}blockquote{display: block;margin: 1em;}h1,h2,h3,h4,h5,h6{line-height:1.2;} .highlight-invalid-check .highlight{background-color: transparent;} .highlight-invalid-check .highlight2{background-color: transparent;}',
                    setup: function (editor) {
                        editor.on('keyup', function () {
                            if ( $('.wta_bulk_process').length == 0 ) {
                                $('.page-generate-all').removeClass('disabled');
                                $('.page-generate-all').removeClass('generating');
                                $('.generate-wrapper .toggle').removeClass('disabled');
                                $('#publishing-action .button-interchange').removeClass('disabled');
                            }
                        });
                    },
                    entity_encoding: 'raw'
                },
                quicktags: false
            }, 
        );
    }); 
}

$(document).on('click', '.cwe-action-button', function(e){
        $('#restore-global-setting-completed').hide();

        var event = $(this);
        var action = event.data('action');
        var event_tr = event.closest('tr');
        if ( event_tr.find('.cwe-selected').is(':disabled') ){
            return false;
        }
       
        //bypass disabled button
        if ( event.hasClass('disabled_button') ){
            return false;
        }

        //bypass when the edit html page is currently loading
        if ( event.hasClass('disabled_on_edit_button') ){
            return false;
        }
        
        if( window.WTAStreamConnected == true ){
            if( $('.api-connection-dot').length ){
                $('.api-connection-dot').removeClass('connected');
                $('.api-connection-dot').removeClass('disconnected');
                $('.api-connection-dot').addClass('connected');

                $('.api-connection-dot').attr('title', WTAI_STREAMING_OBJ.connectedText);
            }
        }

        var post_id = event_tr.data('id');

        switch(  action ){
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
                
                $('#wpwrap').addClass('overlay');
                
                bulk_popup_position('single');

                $('.global-loader').addClass('is-active');
                $('.ai-logo').addClass('hide');

                var data = event_tr.data('values');

                $('.wta-hide-step-cb-wrap').show();
                $('.wta-hide-step-separator').show();
                
                $('.post-data-json').each(function(){
                    var postfield = $(this).data('postfield');

                    var elementobject = $(this);
                    switch( postfield ){
                        case 'post_title':
                            elementobject.html( event_tr.find('.wta_title').find('a').html() );
                            break;
                        case 'product_sku':
                            elementobject.html( event_tr.find('.wta_title').find('a').attr('data-sku') );
                            break;
                        case 'post_permalink':
                            elementobject.attr( 'href', event_tr.find('.wta_title').find('a').attr('href') );
                            elementobject.html( event_tr.find('.wta_title').find('a').attr('href') );
                            break;
                        case 'post_id':
                            elementobject.attr( 'value', post_id );
                            break;
                    
                        default:
                            elementobject.html( data[postfield] );
                            break;
                    }
                });
                
                setTimeout(function() {
                    var wtai_nonce = get_product_edit_nonce();

                    $('body').addClass('open-single-slider');
                
                    $('#wpwrap').addClass('loader'); 
                    $('.writetext-slide-right-text-wrapper').addClass('disabled_click');
                    $.ajax({
                        type: 'POST',
                        dataType: 'JSON',
                        url: WTAI_OBJ.ajax_url,
                        data: {
                            action: 'wtai_product_data',
                            product_id: post_id,
                            wtai_nonce : wtai_nonce,
                        },
                        success: function(res){
                            if ( res.message != '1' && res.message ){
                                if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                    $('.writetext-edit-product-line' ).find('#message').remove();
                                }
            
                                //display general error message during generation
                                $('<div id="message" class="wta-nonce-error error notice is-dismissible"><p>'+res.message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                            }
                            else{
                                productSingleDataResponse ( res );

                                $('.writetext-slide-right-text-wrapper').removeClass('disabled_click');

                                getKeywordOverallDensity();

                                //handle keyword density state
                                handle_density_premium_state( res.result['is_premium'] );
                            }
                        }
                    });
                }, 300);
            
                getDataPerProductBlockInit( post_id, 1 );
                bulk_transfer_button_behavior();
                break;
            case 'generate':
                maybe_disable_bulk_actions( '1' );

                $('#TB_closeWindowButton').click();

                var date = new Date();
                var offset = date.getTimezoneOffset();

                restartPollBackgroundTimer();
                maybe_remove_done_bulk_container();

                //lets load temp notif data
                if( $('.loading-estimate-time-container-user-' + WTAI_OBJ.current_user_id ).length <= 0 ){
                    //lets load a temp container
                    loader_generate_temp_container( 1, [post_id] );
                }

                bulkGenerateOneOngoing = true;
                bulkGenerateOneOngoingID = post_id;

                var wtai_nonce = get_product_bulk_nonce();

                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: {
                        browsertime: offset,
                        action: 'wtai_generate_text',
                        product_id: post_id, 
                        single_result: 1,
                        save_generated: 1,
                        no_settings_save: 1, 
                        queueAPI: 1,
                        bulkOneOnly: 1,
                        doingBulkGeneration: '1',
                        wtai_nonce : wtai_nonce
                    },
                    beforeSend: function() {
                        event_tr.find('.cwe-selected').prop('disabled', true );
                        event_tr.find('.cwe-selected').prop('checked', false );
                        event_tr.addClass('processing');
                    },
                    success: function( data ){
                        var closeProcessing = false;
                        if( data.access ){
                            if ( data.message ) {
                                if ( data.message == 'expire_token' ){
                                    if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0  ){
                                        $('.writetext-table-list-wrapper' ).find('#message').remove();
                                    }
                                    $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                                } else {
                                    if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0  ){
                                        $('.writetext-table-list-wrapper' ).find('#message').remove();
                                    }
                                    $('<div id="message" class="error notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                                }
                                closeProcessing = true;
                            } 
                            else{
                                if( window.WTAStreamConnected == false ){
                                    process_bulk_generate('');
                                }
                            }
                        } else {
                            var message = '<p>'+WTAI_OBJ.access_denied+'</p>';    
                            var class_name = 'error notice ';
                            if ( message ){
                                $('<div id="message" class="'+class_name+' is-dismissible">'+message+'</div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                            }
                            closeProcessing = true;
                        }  

                        if( closeProcessing ){
                            event_tr.find('.cwe-selected').prop('disabled', false );
                            event_tr.removeClass('processing');
                        }
                    }
                }); 
                
                break;         
            case 'transfer':
                tb_show('<h2>'+WTAI_OBJ.bulk_transfer+'</h2><p>'+WTAI_OBJ.attribute_guide+'</p>','#TB_inline?&width=525&inlineId=bulk-transfer-modal');
                $('#TB_window').addClass('modal_transfer');
                $('#TB_window').find('#TB_ajaxWindowTitle').css({'width':'492px'});
                $('#TB_window').find('.button-primary').data('id', post_id );
                $('#TB_window').find('.button-primary').attr('id', 'transfer-single-btn' );
                break;                
        }
        
        e.preventDefault();
    });

    $(document).on('click', '.cwe-action-button-history', function(e){
        var event = $(this);
        var post_id = event.data('id');
        var post_link = event.attr('href');
        var post_name = event.text();
        var data = event.data('values');
        $('body').removeClass('historyglobal-open');
        $('.writetext-main').removeClass('historyglobal-open');
        $('.btn-close-historyglobal').css('visibility','hidden');
        $('.post-data-json').each(function(){
            var postfield = $(this).data('postfield');
            var elementobject = $(this);
            switch( postfield ){
                case 'post_title':
                    elementobject.html(post_name);
                    break;
                case 'post_permalink':
                    elementobject.attr( 'href', post_link );
                    elementobject.html( post_link);
                    break;
                case 'post_id':
                    elementobject.attr( 'value', post_id );
                    break;
                default:
                    elementobject.html( data[postfield] );
                    break;
            }
        });
     
        $('#wpwrap').find('.wp_editor_setup').each(function(){
            var id = $(this).attr('id');
            wp.editor.initialize( 
                id,
                {
                    tinymce: {
                        wpautop: true,
                        plugins : 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern',
                        toolbar1: 'formatselect bold italic underline strikethrough numlist bullist blockquote alignleft aligncenter alignright | link unlink',
                        visual : true,
                        selector: 'textarea',
                        content_css: false,
                        content_style: '.highlight{background-color: #96C3F3; color: #303030; } .highlight2{background-color: #E9E2F2;color: #303030;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: #303030;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width:5px; height:16px; display:inline-block; }@keyframes changed {from {rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}'
                    },
                    quicktags: true
                }, 
                
            );
        }); 

        $('#wpwrap').find('.wp_editor_setup_cloned').each(function(){
            var id = $(this).attr('id');
            wp.editor.initialize( 
                id,
                {
                    tinymce: {
                        wpautop: true,
                        plugins : 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wtacustomlink',
                        toolbar1: 'formatselect bold italic underline strikethrough numlist bullist blockquote alignleft aligncenter alignright | wtacustomlink unlink',
                        visual : true,
                        selector: 'textarea',
                        content_css: false,
                        content_style: 'body *{box-sizing: border-box;}.highlight{background-color: #96C3F3; color: transparent; } .highlight2{background-color: #E9E2F2;color: transparent;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: transparent;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width:5px; height:16px; display:inline-block; }@keyframes changed {from {rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}blockquote{display: block;margin: 1em;}h1,h2,h3,h4,h5,h6{line-height:1.2;}'
                    },
                    quicktags: true
                }, 
                
            );
        }); 
        
        $('#wpwrap').find('.wp_editor_setup_others').each(function(){
            var id = $(this).attr('id');
            wp.editor.initialize( 
                id,
                {
                    tinymce: {
                        wpautop: true,
                        plugins : 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern',
                        toolbar1: '',
                        toolbar: '',
                        visual : true,
                        selector: 'textarea',
                        content_css: false,
                        content_style: '.highlight{background-color: #96C3F3; color: #303030;} .highlight2{background-color: #E9E2F2; color: #303030;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: #303030;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width: 5px; height:16px; display:inline-block;}@keyframes changed {from {background-color:rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}',
                        setup: function (editor) {
                            editor.on('keyup', function () {
                                if ( $('.wta_bulk_process').length == 0 ) {
                                    $('.page-generate-all').removeClass('disabled');
                                    $('.page-generate-all').removeClass('generating');
                                    $('.generate-wrapper .toggle').removeClass('disabled');
                                    $('#publishing-action .button-interchange').removeClass('disabled');
                                }
                            });
                        }
                    },
                    quicktags: false
                }, 
                
            );
        });

        $('#wpwrap').find('.wp_editor_setup_others_cloned').each(function(){
            var id = $(this).attr('id');
            wp.editor.initialize( 
                id,
                {
                    tinymce: {
                        wpautop: true,
                        plugins : 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern',
                        toolbar1: '',
                        toolbar: '',
                        visual : true,
                        selector: 'textarea',
                        content_css: false,
                        content_style: '.highlight{background-color: #96C3F3; color: transparent;} .highlight2{background-color: #E9E2F2; color: transparent;} body { background-color:transparent;font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif; font-size: 13px; line-height: 17px; color: transparent;} .emoji { width:1em!important;height:1em!important; } p { margin:0 0 18px;} .typing-cursor { background: url(' + WTAI_OBJ.WTAI_DIR_URL + 'assets/images/loader_cursor.gif) 0 center no-repeat; width: 5px; height:16px; display:inline-block;}@keyframes changed {from {background-color:rgba(19, 94, 150, 0.125);}to {background-color: #fff;}}body.bgdone{animation-name: changed;animation-duration: 1.5s;animation-iteration-count: 1;animation-timing-function: ease-out;}blockquote{display: block;margin: 1em;}h1,h2,h3,h4,h5,h6{line-height:1.2;}',
                        setup: function (editor) {
                            editor.on('keyup', function () {
                                if ( $('.wta_bulk_process').length == 0 ) {
                                    $('.page-generate-all').removeClass('disabled');
                                    $('.page-generate-all').removeClass('generating');
                                    $('.generate-wrapper .toggle').removeClass('disabled');
                                    $('#publishing-action .button-interchange').removeClass('disabled');
                                }
                            });
                        }
                    },
                    quicktags: false
                }, 
            );
        });
        
        $('#wpwrap').addClass('overlay');
        setTimeout(function() {
            $('body').addClass('open-single-slider');
            $('.ai-logo').addClass('hide');
            $('#wpwrap').addClass('loader'); 
        }, 300);

        var wtai_nonce = get_product_edit_nonce();
        
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_product_data',
                product_id: post_id,
                wtai_nonce : wtai_nonce,
            },
            success: function(res){
                if ( res.message != '1' && res.message ){
                    if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                        $('.writetext-edit-product-line' ).find('#message').remove();
                    }

                    //display general error message during generation
                    $('<div id="message" class="wta-nonce-error error notice is-dismissible"><p>'+res.message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                }
                else{
                    productSingleDataResponse( res );
                }
            }
        });
        
        getDataPerProductBlockInit( post_id, 0 );
        e.preventDefault();
    });
   
    $(document).on('click', '.wta-history.single .history-filter', function(e){
        var event = $(this);
        if ( ! event.hasClass('disabled') ) {
            event.addClass('disabled');
            var date_from = '';
            if( event.closest('.wta-history-filter-form').find('.wta-history-date-from').find('.history-date').val() != '' ){
                date_from = event.closest('.wta-history-filter-form').find('.wta-history-date-from').find('.history-date').attr('date-format');
            }

            var date_to = '';
            if( event.closest('.wta-history-filter-form').find('.wta-history-date-to').find('.history-date').val() != '' ){
                date_to = event.closest('.wta-history-filter-form').find('.wta-history-date-to').find('.history-date').attr('date-format');
            }

            var author = event.closest('.wta-history-filter-form').find('.wta-history-date-author').find('.history-author').val();
            
            if ( date_from || date_to || author ) {

                var date = new Date();
                var offset = date.getTimezoneOffset();
                
                var wtai_nonce = get_product_edit_nonce();

                var data = {
                    action: 'wtai_single_product_history',
                    product_id: $('#edit_post_id').attr('value'),
                    pageSize: WTAI_OBJ.pageSize,
                    browsertime:offset,
                    wtai_nonce:wtai_nonce,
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

                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: data,
                    beforeSend: function(){
                        event.closest('.wta-history-filter-form').find('input').prop('disabled', true );
                        event.closest('.wta-history-filter-form').find('select').prop('disabled', true );
                        event.closest('.wta-history').find('.wta-history-content').find('.wta-history-wrapper').remove();
                        if ( event.closest('.wta-history').find('.wta-history-content').find('.token-readmore').length > 0 ){
                            event.closest('.wta-history').find('.wta-history-content').find('.token-readmore').remove();
                        }
                        event.closest('.wta-history').find('.wta-history-content').find('.wta-history-wrapper').remove();
                        $('.global-loader').addClass('is-active');
                        $('.ai-logo').addClass('hide');
                    },
                    success: function(data) {
                        if ( data.results ){
                            var html = '';
                            $.each(data.results, function(history_index, history_value) {
                                html = html+'<div class="wta-history-wrapper">';
                                html = html+'<div class="wta-history-header-container"><div class="wta-history-date">'+history_value['date']+'</div>';
                                html = html+'<div class="wta-history-author">'+history_value['action_desc']+'</div><span class="dashicons dashicons-arrow-down-alt2"></span></div><div class="wta-history-content-container">';
                                $.each(history_value['values'], function( index_key, value_details ) {
                                    html = html+'<div class="wta-history-content-row">';
                                        html = html+'<div class="wta-history-field">'+value_details['field']+'</div>';
                                        html = html+'<div class="wta-history-text">'+value_details['value']+'</div>';
                                    html = html+'</div>';
                                });
                                
                                html = html+'</div></div>';
                            });

                            $('.writetext-slide-right-text-wrapper')
                                .find('.wta-history')
                                .find('.wta-history-content')
                                .append(html);                                
                        }

                        if ( data.cont_token ){
                            var token_html = '<div class="token-readmore-wrapper"><a href="#" class="token-readmore button button-primary" data-date_to="'+data.filters.endDate+'" data-author="'+data.filters.userName+'"  data-date_from="'+data.filters.startDate+'"  data-token="'+data.cont_token +'">'+WTAI_OBJ.LoadMoreHistory+'</a></div>';
                            $('.writetext-slide-right-text-wrapper')
                                .find('.wta-history')
                                .find('.wta-history-content')
                                .append(token_html);
                        }

                        event.closest('.wta-history-filter-form').find('input').prop('disabled', false );
                        event.closest('.wta-history-filter-form').find('select').prop('disabled', false );
                        event.removeClass('disabled');     
                    }
                });
            } else {
                event.removeClass('disabled');
            }
        }
        e.preventDefault();
    });

    $(document).on('click', '.wta-history.single .token-readmore',function(e){
        var event = $(this);
        if ( ! event.hasClass('disabled') ){
            var date = new Date();
            var offset = date.getTimezoneOffset();
            var wtai_nonce = get_product_edit_nonce();
            var data = {
                action: 'wtai_single_product_history',
                product_id: $('#edit_post_id').attr('value'),
                pageSize: WTAI_OBJ.pageSize, 
                browsertime: offset,
                wtai_nonce: wtai_nonce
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
                            html = html+'<div class="wta-history-wrapper">';
                            html = html+'<div class="wta-history-header-container"><div class="wta-history-date">'+history_value['date']+'</div>';
                            html = html+'<div class="wta-history-author">'+history_value['action_desc']+'</div><span class="dashicons dashicons-arrow-down-alt2"></span></div><div class="wta-history-content-container">';
                            $.each(history_value['values'], function( index_key, value_details ) {
                                html = html+'<div class="wta-history-content-row">';
                                    html = html+'<div class="wta-history-field">'+value_details['field']+'</div>';
                                    html = html+'<div class="wta-history-text">'+value_details['value']+'</div>';
                                html = html+'</div>';
                            });
                            
                            html = html+'</div></div>';
                        });
                        $('.writetext-slide-right-text-wrapper')
                            .find('.wta-history')
                            .find('.wta-history-content')
                            .append(html);
                        
                    }
                    if ( data.user_list ){
                        
                        var select_html = '';
                        $.each(data.user_list, function(index, value ) {
                           if( !$('.writetext-slide-right-text-wrapper')
                            .find('.wta-history')
                            .find('.wta-history-filter')
                            .find('.history-author')
                            .find('option[value="' + value + '"]').length ){
                                select_html = select_html+'<option value="'+value+'">'+value+'</option>';
                            } 
                        });
                        $('.writetext-slide-right-text-wrapper')
                            .find('.wta-history')
                            .find('.wta-history-filter')
                            .find('.history-author')
                            .append(select_html);

                        
                        var select = $('#history-author');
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
                        var token_html = '<div class="token-readmore-wrapper"><a href="#" class="token-readmore button button-primary" data-date_to="'+data.filters.endDate+'" data-author="'+data.filters.userName+'"  data-date_from="'+data.filters.startDate+'"  data-token="'+data.cont_token +'">'+WTAI_OBJ.LoadMoreHistory+'</a></div>';
                        $('.writetext-slide-right-text-wrapper')
                            .find('.wta-history')
                            .find('.wta-history-content')
                            .append(token_html);
                        
                    }
                }
            });
        }
        e.preventDefault();
    });

    $(document).on('click', '.wta-history.global .history-filter', function(e){
        var event = $(this);
        if ( ! event.hasClass('disabled') ) {
            event.addClass('disabled');
            var date_from = '';
            if( event.closest('.wta-history-filter-form').find('.wta-history-date-from').find('.history-date').val() != '' ){
                date_from = event.closest('.wta-history-filter-form').find('.wta-history-date-from').find('.history-date').attr('date-format');
            }

            var date_to = '';
            if( event.closest('.wta-history-filter-form').find('.wta-history-date-to').find('.history-date').val() != '' ){
                date_to = event.closest('.wta-history-filter-form').find('.wta-history-date-to').find('.history-date').attr('date-format');
            }
            
            var author = event.closest('.wta-history-filter-form').find('.wta-history-date-author').find('.history-author').val();
            if ( date_from || date_to || author ) {
                var date = new Date();
                var offset = date.getTimezoneOffset();
                
                var wtai_nonce = get_product_bulk_nonce();

                var data = {
                    action: 'wtai_global_product_history',
                    pageSize: WTAI_OBJ.pageSize,
                    browsertime:offset,
                    wtai_nonce:wtai_nonce,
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

                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: data,
                    beforeSend: function(){
                        event.closest('.wta-history-filter-form').find('input').prop('disabled', true );
                        event.closest('.wta-history-filter-form').find('select').prop('disabled', true );
                        event.closest('.wta-history').find('.wta-history-content').find('.wta-history-wrapper').remove();
                        if ( event.closest('.wta-history').find('.wta-history-content').find('.token-readmore').length > 0 ){
                            event.closest('.wta-history').find('.wta-history-content').find('.token-readmore').remove();
                        }
                        event.closest('.wta-history').find('.wta-history-content').find('.wta-history-wrapper').remove();
                        $('.global-loader').addClass('is-active');
                    },
                    success: function(data) {
                        var hasResults = false;
                        if ( data.results ){
                            var html = '';
                            $.each(data.results, function(history_index, history_value) {
                          
                                html = html+'<div class="wta-history-wrapper">';
                                html = html+'<div class="wta-history-header-container"><div class="wta-history-date">'+history_value['date']+'</div>';
                                html = html+'<div class="wta-history-product-name"><a href="'+history_value['product_link']+'" class="cwe-action-button-history" data-id="' + history_value['product_id'] + '" data-values="' + history_value['product_data_values'] + '">' + history_value['product_name'] + '</a><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                                html = html+'<div class="wta-history-author">'+history_value['action_desc']+'</div></div><div class="wta-history-content-container">';
                                $.each(history_value['values'], function( index_key, value_details ) {
                                    html = html+'<div class="wta-history-content-row">';
                                        html = html+'<div class="wta-history-field">'+value_details['field']+'</div>';
                                        html = html+'<div class="wta-history-text">'+value_details['value']+'</div>';
                                    html = html+'</div>';
                                });
                                
                                html = html+'</div></div>';

                                hasResults = true;
                            });
                            $('.writetext-table-list-wrapper')
                                .find('.wta-history')
                                .find('.wta-history-content')
                                .append(html);
                            
                        }

                        if ( data.cont_token && hasResults ){
                            var token_html = '<div class="token-readmore-wrapper"><a href="#" class="token-readmore button button-primary" data-date_to="'+data.filters.endDate+'" data-author="'+data.filters.userName+'"  data-date_from="'+data.filters.startDate+'"  data-token="'+data.cont_token +'">'+WTAI_OBJ.LoadMoreHistory+'</a></div>';
                            $('.writetext-table-list-wrapper')
                                .find('.wta-history')
                                .find('.wta-history-content')
                                .append(token_html);
                        }
                       
                        event.closest('.wta-history-filter-form').find('input').prop('disabled', false );
                        event.closest('.wta-history-filter-form').find('select').prop('disabled', false );
                        event.removeClass('disabled');        
                    }
                });
            } else {
                event.removeClass('disabled');
            }
        }
        e.preventDefault();
    });

    $(document).on('click', '.wta-history.global .token-readmore',function(e){
        var event = $(this);
        if ( ! event.hasClass('disabled') ){
            var date = new Date();
            var offset = date.getTimezoneOffset();
            var wtai_nonce = get_product_bulk_nonce();

            var data = {
                action: 'wtai_global_product_history',
                pageSize: WTAI_OBJ.pageSize, 
                browsertime: offset,
                wtai_nonce: wtai_nonce,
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
                            html = html+'<div class="wta-history-wrapper">';
                            html = html+'<div class="wta-history-header-container"><div class="wta-history-date">'+history_value['date']+'</div>';
                            html = html+'<div class="wta-history-product-name"><a href="'+history_value['product_link']+'" class="cwe-action-button-history" data-id="'+history_value['product_id']+'" data-values="'+history_value['product_data_values']+'">'+history_value['product_name']+'</a><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                            html = html+'<div class="wta-history-author">'+history_value['action_desc']+'</div></div><div class="wta-history-content-container">';
                            $.each(history_value['values'], function( index_key, value_details ) {
                                html = html+'<div class="wta-history-content-row">';
                                    html = html+'<div class="wta-history-field">'+value_details['field']+'</div>';
                                    html = html+'<div class="wta-history-text">'+value_details['value']+'</div>';
                                html = html+'</div>';
                            });
                            
                            html = html+'</div></div>';
                        });
                        $('.writetext-table-list-wrapper')
                            .find('.wta-history')
                            .find('.wta-history-content')
                            .append(html);
                        
                    }

                    if ( data.user_list ){
                         
                         var select_html = '';
                         $.each(data.user_list, function(index, value ) {
                            if( !$('.writetext-slide-right-text-wrapper')
                             .find('.wta-history')
                             .find('.wta-history-filter')
                             .find('.history-author')
                             .find('option[value="' + value + '"]').length ){
                                 select_html = select_html+'<option value="'+value+'">'+value+'</option>';
                             } 
                         });
                         $('.writetext-slide-right-text-wrapper')
                             .find('.wta-history')
                             .find('.wta-history-filter')
                             .find('.history-author')
                             .append(select_html);
 
                         
                         var select = $('#history-author');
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
                        var token_html = '<div class="token-readmore-wrapper"><a href="#" class="token-readmore button button-primary" data-date_to="'+data.filters.endDate+'" data-author="'+data.filters.userName+'"  data-date_from="'+data.filters.startDate+'"  data-token="'+data.cont_token +'">'+WTAI_OBJ.LoadMoreHistory+'</a></div>';
                        $('.writetext-table-list-wrapper')
                            .find('.wta-history')
                            .find('.wta-history-content')
                            .append(token_html);
                    }
                }
            });
        }
        e.preventDefault();
    });

    //close single slider
    $(document).on('click', '.writetext-slide-right-text-wrapper .close', function(){
      
        popupGenerateCompleted('hide');

        if( $(this).hasClass('disabled') ){
            return;
        }
        
        //check if history is open
        if( $('body').hasClass('history-open') ){
            $('.btn-close-history').trigger('click');
            return;
        }

        //check if keyword is open
        if( $('body').hasClass('keyword-open') ){
            $('.btn-close-keyword').trigger('click');
            return;
        }

        handle_single_bulk_buttons( 'enable' );

        $('#preprocess-image-loader').hide();
        //added 2024.03.05
        $('#wpcontent').removeClass('preprocess-image');

        if ( ! $('.writetext-slide-right-text-wrapper').find('.close').hasClass('pending') ){
            var number_of_changes_unsave = checkChanges( 'nav' );
            if ( number_of_changes_unsave > 0 ) {
                popupUnsaved('close');
                return false;
            }
            producteditformClose();

            if( $('.global-loader').hasClass('is-active') ){
                $('.global-loader').removeClass('is-active');
                $('.wta-keyword .wta-keyword-input').removeClass('border');
            }

            window.wtaStreamData = [];
            window.wtaStreamQueueData = [];
            window.wtaStreamQueueProcessing = false;
        }
        else{
            producteditformClose();
        }
    });

    $(document).on('click', '.semantic-list .semantic-keyword', function(e){
        e.preventDefault();

        var isCurrentActive = $(this).hasClass('active');

        //check if max keyword selected
        var activeSemanticCount = $('.semantic-keywords-wrapper .semantic-keyword.active').length;
        var maxSemanticCount = parseInt( $('.semantic-keyword-counter-wrap .max-count').text() );
        if( activeSemanticCount == maxSemanticCount && isCurrentActive ){
            //backward compat
            $(this).removeClass('active');
        }
        else if( activeSemanticCount == maxSemanticCount && ! isCurrentActive ){
            return;
        }
        else if( activeSemanticCount > maxSemanticCount ){
            //backward compat
            $(this).removeClass('active');
        }
        else{
            $(this).toggleClass('active');
        }

        var date = new Date();
        var offset = date.getTimezoneOffset();

        //tag semantic as selected
        var post_id = $('#edit_post_id').val();
        var keyword = $('.wp-heading-inline.post_title').text();

        var semantic_keywords = [];
        var k = 0;
        $('.semantic-keywords-wrapper-list .semantic-list .semantic-keyword.active').each(function(){
            var se_keyword = $(this).find('.keyword-name').text();
            if( se_keyword ){
                semantic_keywords[k] = se_keyword;
                k++;
            }
        });

        //set active semantic keyword count
        setSemanticActiveCount();

        var wtai_nonce = get_product_edit_nonce();

        var data =  {
            action: 'wtai_select_semantic_keyword',
            product_id: post_id,
            browsertime : offset,
            semantic_keywords : semantic_keywords.join('|'),
            wtai_nonce: wtai_nonce
        };
        if ( $(this).closest('.product-title-semantic-list').length == 0 ){
            data['keyword'] = keyword;
        }

        if( semanticKeywordSelectAJAX !== null ){
            semanticKeywordSelectAJAX.abort();
        }

        semanticKeywordSelectAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data,
            success: function() {
                getKeywordOverallDensity();

                semanticKeywordSelectAJAX = null;
            }
        });
    });

    function maybeDisableGetDataButton(){
        if( $('.wta-keyword.single .target-keywords-list-wrapper .result').length <= 0 ){
            $('.wta-keyword-button .wta-keyword-getdata-button').addClass('disabled');
        }
        else{
            //check if there are ideas displayed, if not check if we should disable it
            var yourKeywordRowLength = $('.your-keyword-table tbody tr').length;
            var yourKeywordRowWithDataLength = $('.your-keyword-table tbody tr.wta-has-data').length;

            if( yourKeywordRowLength != yourKeywordRowWithDataLength ){
                $('.wta-keyword-button .wta-keyword-getdata-button').removeClass('disabled');
            }
            else{
                $('.wta-keyword-button .wta-keyword-getdata-button').addClass('disabled');
            }
        }
    }

    window.getKeywordPopin = function() {
        if ( ! $('.writetext-slide-right-text-wrapper').find('.keyword-analysis').hasClass('pending') ){
            popupGenerateCompleted('hide');

            $('.writetext-slide-right-text-wrapper').find('.keyword-analysis').addClass('pending');
            if ( ! $('.writetext-slide-right-text-wrapper').hasClass('keyword-open') ){
                $('.wta-keyword-analysis-content-bottom-section').animate({ scrollTop: 0 }, 'fast');

                $('.writetext-slide-right-text-wrapper').addClass('keyword-open');
                $('body').addClass('keyword-open');   
                
                var keywordAnalysisOpenCount = $('.wta-keyword-analysis-view').val();
                if( parseInt( keywordAnalysisOpenCount ) == 0 ){
                    getKeyWordIdeas('no', 'yes', 'no', 'no', 'no', 'yes');
                }                
            } else {
                $('.writetext-slide-right-text-wrapper').removeClass('keyword-open');
                $('body').removeClass('keyword-open'); 

                maybeDisableGetDataButton();
            }

            $('.writetext-slide-right-text-wrapper').find('.keyword-analysis').removeClass('pending');

            maybeDisableKeywordInput();
            updateKeywordCount();

            updateKeywordAnaysisViewCount( false );
        }
    };

    window.getHistorypopin = function() {
        if ( ! $('.writetext-slide-right-text-wrapper').find('.history').hasClass('pending') ){
            popupGenerateCompleted('hide');
            $('.writetext-slide-right-text-wrapper').find('.history').addClass('pending');
            if ( $('.writetext-slide-right-text-wrapper').hasClass('history-open') ){
                setTimeout(function() {
                    $('.writetext-slide-right-text-wrapper').removeClass('history-open'); 
                    $('.btn-close-history').hide();
                    $('body').removeClass('history-open');   
                    $('.writetext-slide-right-text-wrapper').find('.history').removeClass('active');
                    $('.writetext-slide-right-text-wrapper').find('.history').removeClass('pending');
                    $('.writetext-slide-right-text-wrapper')
                        .find('.wta-history')
                        .find('.wta-history-content')
                        .find('.wta-history-wrapper')
                        .remove();
                    $('.writetext-slide-right-text-wrapper')
                        .find('.wta-history')
                        .find('.wta-history-filter')
                        .find('.history-author')
                        .find('option:not(.author-default)')
                        .remove();

                    //lets clear out the dates
                    $('.wta-history.single .wta-history-filter .history-date').val('');
                }, 300);
            } else {  
                $('.writetext-slide-right-text-wrapper').find('.wta-history').find('.wta-history-content').find('.wta-history-wrapper').remove();
                if ( $('.writetext-slide-right-text-wrapper').find('.wta-history').find('.wta-history-content').find('.token-readmore').length > 0 ){
                    $('.writetext-slide-right-text-wrapper').find('.wta-history').find('.wta-history-content').find('.token-readmore').remove();
                }
                var date = new Date();
                var offset = date.getTimezoneOffset();
                var wtai_nonce = get_product_edit_nonce();
               setTimeout(function() {
                    $.ajax({
                        type: 'POST',
                        dataType: 'JSON',
                        url: WTAI_OBJ.ajax_url,
                        data: {
                            action: 'wtai_single_product_history',
                            product_id: $('#edit_post_id').attr('value'),
                            pageSize: WTAI_OBJ.pageSize, 
                            browsertime: offset,
                            wtai_nonce: wtai_nonce
                        },
                        beforeSend: function(){
                            $('.writetext-slide-right-text-wrapper').addClass('history-open');
                            $('.ai-logo').addClass('hide');
                            $('.global-loader').addClass('is-active');
                            $('body').addClass('history-open');   
                            
                            $('.btn-close-history').fadeIn();
                            $('.writetext-slide-right-text-wrapper').find('.history').addClass('active');
                            
                        },
                        success: function(data) {
                            if (  $('.writetext-slide-right-text-wrapper').hasClass('history-open')  ) {
                                if ( data.results ){
                                    var html = '';
                                    $.each(data.results, function(history_index, history_value) {
                                        html = html+'<div class="wta-history-wrapper">';
                                        html = html+'<div class="wta-history-header-container"><div class="wta-history-date">'+history_value['date']+'</div>';
                                        html = html+'<div class="wta-history-author">'+history_value['action_desc']+'</div><span class="dashicons dashicons-arrow-down-alt2"></span></div><div class="wta-history-content-container">';
                                        $.each(history_value['values'], function( index_key, value_details ) {
                                            html = html+'<div class="wta-history-content-row">';
                                                html = html+'<div class="wta-history-field">'+value_details['field']+'</div>';
                                                html = html+'<div class="wta-history-text">'+value_details['value']+'</div>';
                                            html = html+'</div>';
                                        });
                                        
                                        html = html+'</div></div>';
                                    });
                                    $('.writetext-slide-right-text-wrapper')
                                        .find('.wta-history')
                                        .find('.wta-history-content')
                                        .append(html);
                                    
                                }
                                if ( data.user_list ){
                                    var select_html = '';
                                    $.each(data.user_list, function(index, value ) {
                                        select_html = select_html+'<option value="'+value+'">'+value+'</option>';
                                    });
                                    $('.writetext-slide-right-text-wrapper')
                                        .find('.wta-history')
                                        .find('.wta-history-filter')
                                        .find('.history-author')
                                        .append(select_html);
                                }
                                if ( data.cont_token ){
                                    var token_html = '<div class="token-readmore-wrapper"><a href="#" class="token-readmore button button-primary" data-date_to="'+data.filters.endDate+'" data-author="'+data.filters.userName+'"  data-date_from="'+data.filters.startDate+'"  data-token="'+data.cont_token +'">'+WTAI_OBJ.LoadMoreHistory+'</a></div>';
                                    $('.writetext-slide-right-text-wrapper')
                                        .find('.wta-history')
                                        .find('.wta-history-content')
                                        .append(token_html);
                                }
                              
                                $('.writetext-slide-right-text-wrapper').find('.history').removeClass('pending');    
                            } else {    
                               $('.global-loader').addClass('is-active');
                               $('.ai-logo').addClass('hide');
                                $('.writetext-slide-right-text-wrapper').find('.wta-history').find('.wta-history-content').find('.wta-history-wrapper').remove();
                                if ( $('.writetext-slide-right-text-wrapper').find('.wta-history').find('.wta-history-content').find('.token-readmore').length > 0 ){
                                    $('.writetext-slide-right-text-wrapper').find('.wta-history').find('.wta-history-content').find('.token-readmore').remove();
                                }
                            }
                        }
                    });
                }, 300);   
            }
            $('.writetext-slide-right-text-wrapper').find('.history').removeClass('pending');
        }
    };

    window.gethistoryglobalpopin = function() {
        if ( ! $('.writetext-table-list-wrapper').find('.historyglobal').hasClass('pending') ){
            $('.writetext-table-list-wrapper').find('.historyglobal').addClass('pending');
            if ( $('.writetext-table-list-wrapper').hasClass('historyglobal-open') ){
                if ( $('.writetext-table-list-wrapper').find('.wta-history').find('.wta-history-content').find('.token-readmore-wrapper').length > 0 ){
                    $('.writetext-table-list-wrapper').find('.wta-history').find('.wta-history-content').find('.token-readmore-wrapper').remove();
                }
                setTimeout(function() {
                    $('.writetext-table-list-wrapper').removeClass('historyglobal-open'); 
                    $('.btn-close-historyglobal').css('visibility','hidden');
                    $('body').removeClass('historyglobal-open');   
                    $('.writetext-table-list-wrapper').find('.historyglobal').removeClass('active');
                    $('.writetext-table-list-wrapper').find('.historyglobal').removeClass('pending');
                    $('.writetext-table-list-wrapper')
                        .find('.wta-history')
                        .find('.wta-history-content')
                        .find('.wta-history-wrapper')
                        .remove();
                    $('.writetext-table-list-wrapper')
                        .find('.wta-history')
                        .find('.wta-history-filter')
                        .find('.history-author')
                        .find('option:not(.author-default)')
                        .remove();

                    //lets clear out the dates
                    $('.wta-history.global .wta-history-filter .history-date').val('');
                }, 300);
            } else {  
                $('.writetext-table-list-wrapper').find('.wta-history').find('.wta-history-content').find('.wta-history-wrapper').remove();
                if ( $('.writetext-table-list-wrapper').find('.wta-history').find('.wta-history-content').find('.token-readmore').length > 0 ){
                    $('.writetext-table-list-wrapper').find('.wta-history').find('.wta-history-content').find('.token-readmore').remove();
                }
                var date = new Date();
                var offset = date.getTimezoneOffset();
                var wtai_nonce = get_product_bulk_nonce();

               setTimeout(function() {
                    $.ajax({
                        type: 'POST',
                        dataType: 'JSON',
                        url: WTAI_OBJ.ajax_url,
                        data: {
                            action: 'wtai_global_product_history',
                            pageSize: WTAI_OBJ.pageSize, 
                            browsertime: offset,
                            wtai_nonce: wtai_nonce,
                        },
                        beforeSend: function(){
                            $('.writetext-table-list-wrapper').addClass('historyglobal-open');
                            
                             $('.global-loader').addClass('is-active');
                            setTimeout(function() {
                                $('body').addClass('historyglobal-open');   
                                $('.btn-close-historyglobal').css('visibility','visible');
                                $('.writetext-table-list-wrapper').find('.historyglobal').addClass('active');
                            }, 450);
                            
                            //remove select options except default
                            $('.writetext-table-list-wrapper')
                            .find('.wta-history')
                            .find('.wta-history-filter')
                            .find('.history-author')
                            .find('option:not(.author-default)')
                            .remove();

                        },
                        success: function(data) {
                            
                            if (  $('.writetext-table-list-wrapper').hasClass('historyglobal-open')  ) {
                                if ( data.results ){
                                    var html = '';
                                    $.each(data.results, function(history_index, history_value) {
                                        html = html+'<div class="wta-history-wrapper">';
                                        html = html+'<div class="wta-history-header-container"><div class="wta-history-date">'+history_value['date']+'</div>';
                                        html = html+'<div class="wta-history-product-name"><a href="'+history_value['product_link']+'" class="cwe-action-button-history" data-id="'+history_value['product_id']+'" data-values="'+history_value['product_data_values']+'">'+history_value['product_name']+'</a><span class="dashicons dashicons-arrow-down-alt2"></span></div>';
                                        html = html+'<div class="wta-history-author">'+history_value['action_desc']+'</div></div><div class="wta-history-content-container">';
                                        $.each(history_value['values'], function( index_key, value_details ) {
                                            html = html+'<div class="wta-history-content-row">';
                                                html = html+'<div class="wta-history-field">'+value_details['field']+'</div>';
                                                html = html+'<div class="wta-history-text">'+value_details['value']+'</div>';
                                            html = html+'</div>';
                                        });
                                        
                                        html = html+'</div></div>';
                                    });
                                    $('.writetext-table-list-wrapper')
                                        .find('.wta-history')
                                        .find('.wta-history-content')
                                        .append(html);
                                    
                                }
                               
                                
                                if ( data.user_list ){
                                    var select_html = '';
                                    $.each(data.user_list, function(index, value ) {
                                        select_html = select_html+'<option value="'+value+'">'+value+'</option>';
                                    });
                                    $('.writetext-table-list-wrapper')
                                        .find('.wta-history')
                                        .find('.wta-history-filter')
                                        .find('.history-author')
                                        .append(select_html);
                                }
    
                                if ( data.cont_token ){
                                    var token_html = '<div class="token-readmore-wrapper"><a href="#" class="token-readmore button button-primary" data-date_to="'+data.filters.endDate+'" data-author="'+data.filters.userName+'"  data-date_from="'+data.filters.startDate+'"  data-token="'+data.cont_token +'">'+WTAI_OBJ.LoadMoreHistory+'</a></div>';
                                    $('.writetext-table-list-wrapper')
                                        .find('.wta-history')
                                        .find('.wta-history-content')
                                        .append(token_html);
                                    
                                }
                                $('.writetext-table-list-wrapper').find('.historyglobal').removeClass('pending');    
                            } else {    
                               $('.global-loader').addClass('is-active');
                               $('.ai-logo').addClass('hide');
                                $('.writetext-table-list-wrapper').find('.wta-history').find('.wta-history-content').find('.wta-history-wrapper').remove();
                                if ( $('.writetext-table-list-wrapper').find('.wta-history').find('.wta-history-content').find('.token-readmore').length > 0 ){
                                    $('.writetext-table-list-wrapper').find('.wta-history').find('.wta-history-content').find('.token-readmore').remove();
                                }
                            }   
                        }
                    });
                }, 300);
            }
            $('.writetext-table-list-wrapper').find('.historyglobal').removeClass('pending');
        }
    };

    function getDataPerProductBlockInit( post_id, refresh_credits = 1 ){        
        removeHighlightkeywords();

        initializeToolTipForGenerateFilter();
        initializeToolTipForSingleTransferButtons();

        //step guide hide state
        if( $('.wta-hide-step-cb-wrap #wta-hide-step-cb').is(':checked') ){
            $('.wta-step-guideline').addClass('wta-hide');
        }
        else{
            $('.wta-step-guideline').removeClass('wta-hide');
        }

        if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
            $('.writetext-edit-product-line' ).find('#message').remove();
        }               

        var wtai_nonce = get_product_edit_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_single_product_data_text',
                product_id: post_id,
                refresh_credits : refresh_credits,
                wtai_nonce : wtai_nonce,
            },
            success: function(res){
                if ( res.success != '1' && res.message ){
                    if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                        $('.writetext-edit-product-line' ).find('#message').remove();
                    }

                    //display general error message during generation
                    $('<div id="message" class="wta-nonce-error error notice is-dismissible"><p>'+res.message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                }
                else{
                    var is_premium = res.result.is_premium;

                    //step guide hide state
                    if( res.result['hide_step_guide'] == '1' ){
                        $('.wta-step-guideline').addClass('wta-hide');
                    }
                    else{
                        $('.wta-step-guideline').removeClass('wta-hide');
                    }

                    if( res.result['available_credit_label'] != '' ){
                        $('.wta-credit-available-wrap .wta-credit-available').html( res.result['available_credit_label'] );
                    }

                    var wta_preselected_types = res.result.wta_preselected_types;

                    //compute credits needed 
                    $('#postbox-container-2 .postbox-header .checkboxes').each(function(){
                        var cb_data_type = $(this).attr('data-type');
                        if( wta_preselected_types.length > 0 && wta_preselected_types.indexOf(cb_data_type) > -1 ){
                            $(this).prop('checked', true);                        
                        }
                        else{
                            $(this).prop('checked', false);
                        }
                    });

                    //set user preference tones
                    var preference_tones = res.result.preference_tones;
                    if( preference_tones.length > 0 ){
                        $('.postbox-container .product-tones-cb').prop('checked', false);

                        $('.postbox-container .customToneCb').prop('checked', false);
                        $('.postbox-container .customToneText').val('');
                    
                        $.each(preference_tones, function( index, tone_selection ){
                            if (tone_selection.includes('wtaCustom::')){
                                var tone_selection_arr = tone_selection.split('::');
                                $('.postbox-container .customToneCb').prop('checked', true);
                                $('.postbox-container .customToneText').val(tone_selection_arr[1]);

                                var custom_tone_char_length = tone_selection_arr[1].length;
                                $('.postbox-container .customToneCb').closest('.wta-char-count-parent-wrap').find('.wta-char-count-wrap .char-count').html(custom_tone_char_length);
                            }
                            else{
                                $('.postbox-container .product-tones-cb').each(function(){
                                    if( $(this).val() == tone_selection ){
                                        $(this).prop('checked', true);
                                    }
                                });
                            }
                        });
                    }

                    var setToneCount = 0;
                    if( $('.postbox-container .product-tones-cb:checked').length ){
                        setToneCount = $('.postbox-container .product-tones-cb:checked').length;
                    }
                    else{
                        if( $('.postbox-container .customToneText').val() != '' ){
                            setToneCount = 1;
                        }
                    }

                    var preference_styles = res.result.preference_styles;
                    var setStyleCount = 0;
                    if( preference_styles != '' ){
                        $('.postbox-container .product-styles-cb').prop('checked', false);

                        $('.postbox-container .customStyleCb').prop('checked', false);
                        $('.postbox-container .customStyleText').val('');

                        if (preference_styles.includes('wtaCustom::')){
                            var preference_styles_arr = preference_styles.split('::');
                            $('.postbox-container .customStyleCb').prop('checked', true);
                            $('.postbox-container .customStyleText').val(preference_styles_arr[1]);

                            var custom_style_char_length = preference_styles_arr[1].length;
                            $('.postbox-container .customStyleCb').closest('.wta-char-count-parent-wrap').find('.wta-char-count-wrap .char-count').html(custom_style_char_length);

                            setStyleCount = 1;
                        }
                        else{
                            $('.postbox-container .product-styles-cb').each(function(){
                                if( $(this).val() == preference_styles ){
                                    $(this).prop('checked', true);

                                    setStyleCount = 1;
                                }
                            });
                        }
                    }
                    
                    var setToneStyleCount = setToneCount + setStyleCount;

                    if( setToneStyleCount ){
                        $('.tone_and_style_form_wrapper .tone_and_styles_select').find('.button-label').find('.button-num').text(setToneStyleCount);
                    }

                    var preference_audiences = res.result.preference_audiences;
                    var setPreferenceCount = 0;
                    if( preference_audiences.length > 0 ){
                        $('.postbox-container .product-audiences-cb').prop('checked', false);
                        
                        $.each(preference_audiences, function( index, audience_selection ){
                            $('.postbox-container .product-audiences-cb').each(function(){
                                if( $(this).val() == audience_selection ){
                                    $(this).prop('checked', true);
                                }
                            });
                        });        
                        
                        setPreferenceCount = $('.postbox-container .product-audiences-cb:checked').length;
                    }

                    $('.audiences_form_wrapper .audiences_form_select .button-label .button-num').text(setPreferenceCount);

                    //disable formal conditioons
                    set_disallowed_combinations_single();

                    //disable rewrite if this product has not been generated yet
                    $('.generate-wrapper .button-primary.toggle').removeClass('disabled');
                    if( res.result.has_platform_text == '0' ){
                        $('.generate-wrapper .button-primary.toggle').addClass('disabled');
                    }                

                    $('.wta-review-check').attr('has-generated-text', 'no');
                    $('.wta-review-check').prop('disabled', false);
                    $('.wta-review-check').prop('checked', false);
                    if( res.result.has_generated_text == '1' ){
                        $('.wta-review-check').attr('has-generated-text', 'yes');
                        $('.wta-review-check').prop('disabled', false);

                        if( res.result.has_reviewed_text == '1' && res.result.has_generated_not_reviewed_text != '1' ){
                            $('.wta-review-check').prop('checked', true);
                        }
                    }     

                    if( res.result.is_all_transferred == '1' ){
                        $('.wta-review-check').prop('disabled', true);
                        $('.wta-review-check').prop('checked', true);
                    }

                    $('.wta-review-check').closest('.review-wrapper').removeClass('wta-review-wrapper-disabled');
                    if( $('.wta-review-check').is(':disabled') ){
                        $('.wta-review-check').closest('.review-wrapper').addClass('wta-review-wrapper-disabled');
                    }

                    //render SKU
                    $('.header-title .product_sku.post-data-json').html(res.result.product_sku);
                    $('.header-title .product_short_title.post-data-json').val(res.result.product_short_title);

                    //check highlight pronouns
                    if( $('.wta-highlight-incorrect-pronouns-cb').length ){
                        if( res.result.wta_highlight_pronouns == '1' ){
                            $('.wta-highlight-incorrect-pronouns-cb').prop('checked', true);
                        }
                        else{
                            $('.wta-highlight-incorrect-pronouns-cb').prop('checked', false);
                        }
                    }

                    //load reference product list 
                    setDynamicReferenceProducts( res.result.product_reference_id_data, 0 );

                    //load early data
                    if( $('.wp-list-table').attr('data-doing-prev-next') == '1' ){
                        $('.wp-heading-inline.post_title.post-data-json').html(res.result['wp_product_title']);
                        $('#misc-publishing-actions .curtime.misc-pub-curtime #timestamp').html(res.result['post_publish_date']);
                        $('#misc-publishing-actions .misc-pub-post-status #post-status-display').html(res.result['post_status']);
                        $('#misc-publishing-actions .misc-pub-visibility #post-visibility-display').html(res.result['post_visibility']);
                        $('.header-title .post_title').css('visibility','visible');
                        $('.header-title .product_sku').css('visibility','visible');
                        $('.wp-list-table').attr('data-doing-prev-next', '');
                    }

                    $('.post-data').each(function(){
                        var postfield = $(this).data('postfield');
                        var elementobject = $(this);
                        if( postfield == 'otherproductdetails' ){
                            elementobject.val( res.result[postfield] );
                            elementobject.prop( 'disabled', false );

                            var otherProductDetailsCharLength = res.result[postfield].length;
                            elementobject.closest('.wta-char-count-parent-wrap').find('.wta-char-count-wrap .char-count').html(otherProductDetailsCharLength);
                        }
                        if( postfield == 'otherproductdetails_checked' ){
                            if ( res.result['otherproductdetails'] ) {
                                elementobject.prop('checked', true );
                            } else {
                                elementobject.prop('checked', false );
                            }
                        }
                        if( postfield == 'product_attr' ){
                            elementobject.find('li:not(.text)').remove();
                            elementobject.prepend( res.result[postfield] );
                        }
                        if( postfield == 'post_permalink' ){
                            elementobject.attr( 'href', res.result[postfield] );
                            elementobject.html( res.result[postfield] );
                        }
                    });

                    $('#woocommerce-product-attributes .postbox-content ul li input').css('visibility','visible');
                    $('#woocommerce-product-attributes .postbox-content ul li label').css('visibility','visible');
                    $('#woocommerce-product-attributes .postbox-content ul li .otherproddetails-container').css('visibility','visible');

                    //load product attrbites checked
                    var preference_product_attributes = res.result.preference_product_attributes;

                    if( preference_product_attributes.length > 0 ){
                        $('#woocommerce-product-attributes.postbox.writetext-metabox .attr-checkboxes').prop('checked', false);
                        
                        $.each(preference_product_attributes, function( index, prod_attr_pref ){
                            console.log( prod_attr_pref );
                            $('#woocommerce-product-attributes.postbox.writetext-metabox .attr-checkboxes').each(function(){
                                if( $(this).attr('data-apiname') == prod_attr_pref ){
                                    $(this).prop('checked', true);
                                }
                            });
                        });                            
                    }

                    $('.loading_metabox').find('.generate-text').each(function(){
                        var data_object = $(this).closest('.loading_metabox');
                        var type = $(this).data('type');

                        if ( data_object.find('.wta-api-data-'+type).find('.text-count-details').length > 0 ){
                            data_object.find('.wta-api-data-'+type).find('.text-count-details').remove();
                        }

                        if ( data_object.find('.wta-api-data-'+type+'_value').parent().find('.text-count-details').length > 0 ){
                            data_object.find('.wta-api-data-'+type+'_value').parent().find('.text-count-details').remove();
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
                            case 'product_description':
                            case 'product_excerpt':
                                id = data_object.find('.columns-3').find('.wp_editor_setup').attr('id');
                                if( tinymce.get(id) ) {
                                    tinymce.get(id).setContent( res.result[type] );

                                    editorTinyMCEGeneratedText = tinymce.get(id).getContent({format: 'text'});
                                }

                                generatedText = res.result[type];
                                wpGeneratedText = res.result[type+'_value'];

                                updateHiddentext(id);
                                break;
                            default:
                                id = data_object.find('.columns-3').find('.wp_editor_setup_others').attr('id');
                                if( tinymce.get(id) ) {
                                    tinymce.get(id).setContent( res.result[type] );

                                    editorTinyMCEGeneratedText = tinymce.get(id).getContent({format: 'text'});
                                }
                                
                                generatedText = res.result[type];
                                generatedText = removeLastBR( generatedText );

                                //wpGeneratedText = res.result[type+'_value'].replace(/\n/g, '<br>');
                                wpGeneratedText = res.result[type+'_value'];
                                wpGeneratedText = removeLastBR( wpGeneratedText );

                                updateHiddentext(id);

                                data_object.find('.wta-api-data-'+type).prop('disabled', false );
                                var count = res.result[type+'_string_count']+'/'+WTAI_OBJ.text_limit[type];
                                count = '<span class="char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
                                texthtml = texthtml+count+' | ';
                                if ( parseInt(res.result[type+'_string_count']) > parseInt(WTAI_OBJ.text_limit[type]) ){
                                    overlimithtml = 'over_limit';
                                }
                                var count = res.result[type+'_value_string_count']+'/'+WTAI_OBJ.text_limit[type];
                                count = '<span class="char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
                                textvaluehtml = textvaluehtml+count+' | ';
                                if ( parseInt(res.result[type+'_value_string_count']) > parseInt(WTAI_OBJ.text_limit[type]) ){
                                    overlimitvaluehtml = 'over_limit';
                                }
                                break;
                        }

                        var words = res.result[type+'_words_count'];
                        words = '<span class="word-count">'+WTAI_OBJ.words.replace('%words%', words)+'</span>';
                        texthtml = texthtml+words;
                        
                        if( data_object.find('.text-count-details').length <= 0 ) {
                            data_object.find('.wta-api-data-'+type).after('<span class="text-count-details '+overlimithtml+'"><span class="char-counting">'+texthtml+'</span></span>');
                        
                        } else {
                            data_object.find('.wta-api-data-'+type).parent().find('.text-count-detailsg').addClass(overlimithtml);
                            data_object.find('.wta-api-data-'+type).parent().find('.char-counting').html(texthtml);
                        }

                        typeCountMessage( type, editorTinyMCEGeneratedText );

                        var words = res.result[type+'_value_words_count'];
                        words = '<span class="word-count">'+WTAI_OBJ.words.replace('%words%', words)+'</span>';
                        textvaluehtml = textvaluehtml+words;
                    
                        if( !data_object.find('.wta-api-data-'+type+'_value').parent().find('.text-count-details') ) {
                            data_object.find('.wta-api-data-'+type+'_value').parent().append('<span class="text-count-details '+overlimitvaluehtml+'"><span class="char-counting">'+textvaluehtml+'</span></span>');
                        }

                        wpGeneratedText = wtai_clean_up_html_string( wpGeneratedText );
                        
                        data_object.find('.wta-api-data-'+type+'_id').val(res.result[type+'_id']);
                        data_object.find('.wta-api-data-'+type+'_value').html(wpGeneratedText);

                        var platform_string_length = data_object.find('.current-value .text-message').text().trim().length;

                        //field product status
                        data_object.find('.wta-field-product-status').html(res.result['field_product_status']);

                        //display character and word count                   
                        data_object.find('.wta-static-count-display .char-count').html(platform_string_length);
                        data_object.find('.wta-static-count-display .char-count').attr('char-count-credit', res.result[type+'_platform_string_count_for_credit']);
                        data_object.find('.wta-static-count-display .word-count').html(res.result[type+'_platform_words_count']);
                        
                        data_object.removeClass('disabled_click');
                        data_object.removeClass('loading_metabox');
                        data_object.removeClass('wta_bulk_process');
                        data_object.removeClass('wta_bulk_complete');

                        data_object.find('.checkboxes').removeClass('disabled');
                        data_object.find('.checkboxes').prop('disabled', false);

                        if( generatedText.trim() != '' ){
                            data_object.find('.wta-generated-status-label').text(WTAI_OBJ.generatedStatusText);
                        }
                        else{
                            data_object.find('.wta-generated-status-label').text(WTAI_OBJ.notGeneratedStatusText);
                        }

                        //disable field if no api id yet
                        if( '' == res.result[type+'_id']){
                            data_object.find('.wta-generate-disable-overlay-wrap').addClass('shown');
                        }
                        else{
                            data_object.find('.wta-generate-disable-overlay-wrap').removeClass('shown');
                        }                    

                        var last_activity = res.result[type+'_last_activity'];
                        data_object.find('.wta-transferred-status-label').hide();
                        data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').addClass('disabled_button');
                        data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').removeClass('has-data-to-transfer');
                        
                        if( generatedText.trim() != '' ){
                            if( last_activity != 'transfer' ){
                                if( last_activity != '' ){
                                    data_object.find('.wta-transferred-status-label').show();
                                    data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').removeClass('disabled_button');
                                    data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').addClass('has-data-to-transfer');
                                }
                                else{
                                    if( wpGeneratedText.trim() !== generatedText.trim() ){
                                        data_object.find('.wta-transferred-status-label').show();
                                        data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').removeClass('disabled_button');
                                        data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').addClass('has-data-to-transfer');
                                    }
                                }
                            }
                            else{
                                if( wpGeneratedText.trim() == '' ){
                                    data_object.find('.wta-transferred-status-label').show();
                                    data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').removeClass('disabled_button');
                                    data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').addClass('has-data-to-transfer');
                                }
                            }
                        }

                        if( id ){
                            addHighlightKeywordsbyFieldOnKeyup(id);  
                        }

                        //display extension review status
                        var extension_reviews_html = res.result[type+'_extension_reviews_html'];

                        data_object.find('.wta-status-postheader .wta-status-label.rewrite .wta-extension-review-comment-form').html( '' );
                        data_object.find('.wta-status-postheader .wta-status-label.rewrite .wta-extension-review-label').html('');
                        data_object.find('.wta-status-postheader .wta-status-label.rewrite').addClass('hidden');

                        var extension_review_count = 0;
                        if( extension_reviews_html.length !== 0 ){
                            if( extension_reviews_html.popupinfo_html != '' ){
                                data_object.find('.wta-status-postheader .wta-status-label.rewrite .wta-extension-review-comment-form').html( extension_reviews_html.popupinfo_html );
                                data_object.find('.wta-status-postheader .wta-status-label.rewrite .wta-extension-review-label').html( extension_reviews_html.status_label_global );
                                data_object.find('.wta-status-postheader .wta-status-label.rewrite').removeClass('hidden');

                                extension_review_count++;
                            }
                        }

                        data_object.find('.postbox-header').removeClass('has-status');
                        data_object.find('.postbox-header').removeClass('one');
                        data_object.find('.postbox-header').removeClass('two');

                        if( extension_review_count == 1 ){
                            data_object.find('.postbox-header').addClass('has-status');
                            data_object.find('.postbox-header').addClass('one');
                        }
                        else if( extension_review_count == 2 ){
                            data_object.find('.postbox-header').addClass('has-status');
                            data_object.find('.postbox-header').addClass('two');
                        }
                    });

                    // Product images display html
                    var main_image_product_html = res.result['main_image_product_html'];
                    $('.wta-product-attr-image-wrap').html( main_image_product_html );

                    var alt_images_html = res.result['alt_images_html'];
                    var product_has_image = res.result['product_has_image'];
                    $('.wta-product-alt-images-main-wrap').html( alt_images_html );

                    // Enable or disable image alt field.
                    $('.wta-image-alt-metabox .wp_editor_setup_alt').prop('disabled', false);
                    $('.wta-image-alt-metabox').removeClass('wta_bulk_complete');
                    $('.alt-writetext-metabox .postbox-header .checkboxes').prop('disabled', false);
                    $('.alt-writetext-metabox').removeClass('disabled_click');

                    // update count for alt texts
                    $('.wta-image-alt-metabox').each(function(){
                        var image_id = $(this).attr('data-id');
                        var image_elem_id = $(this).find('.wp_editor_setup_alt').attr('id');
                        var alt_text = $(this).find('.wp_editor_setup_alt').val();
                        var current_alt_text = $(this).find('.current-value-wrapper .current-text .current-value p').text();

                        updateHiddentextTexarea( image_elem_id );
                        typeCountMessageAltImage( image_id, alt_text );

                        // Update current image count
                        var words_count_alt = getWordsArray( current_alt_text );

                        var textLengthAlt = 0;
                        var wordsLengthAlt = 0;
                        if( words_count_alt.length > 0 ){
                            textLengthAlt = current_alt_text.length;
                            wordsLengthAlt = words_count_alt.length;
                        }

                        $(this).find('.current-value-wrapper .wta-static-count-display .char-count').text( textLengthAlt );
                        $(this).find('.current-value-wrapper .wta-static-count-display .word-count').text( wordsLengthAlt );

                        if( alt_text == '' ){
                            $(this).find('.wta-generated-status-label').html( WTAI_OBJ.notGeneratedStatusText );
                            $(this).find('.wta-alt-transferred-status-label').addClass('hide-not-transferred-label');
                            $(this).find('.wta-single-transfer-btn').addClass('disabled_button');
                        }
                    });

                    $('.postbox.alt-writetext-metabox').removeClass('has-image');
                    $('.postbox.alt-writetext-metabox').removeClass('has-no-image');
                    if( product_has_image == '1' ){
                        $('.postbox.alt-writetext-metabox').addClass('has-image');
                        $('.tooltip .tooltiptext.wtai-alt-image-text-tooltip').removeClass('bottompos');
                    }
                    else{
                        $('.postbox.alt-writetext-metabox').addClass('has-no-image');
                        $('.tooltip .tooltiptext.wtai-alt-image-text-tooltip').addClass('bottompos');
                    }

                    //trigger change of generate all button credit count
                    updateGenerateAllButtonCreditCount();

                    rewrite_toggle_credit_behavior(); //set credit count for rewrite

                    handle_single_transfer_button_state();
                    bulk_transfer_button_behavior(); //state for transfer bulk button single

                    initializeToolTipForSingleTransferButtons();
                    updateToolTipForTransferSingleButton( 1 ); //update tooltip for single product button

                    setTimeout(function() {
                        updateToolTipForReferenceProduct( '...', 0, 'full' );      
                    }, 300);

                    if ( $('.loading_metabox').length > 0 ){
                    } else {
                        $('.writetext-slide-right-text-wrapper').find('.close').removeClass('pending');
                        $('.writetext-slide-right-text-wrapper').find('.history').removeClass('pending');
                        $('.writetext-slide-right-text-wrapper').find('.init-fields').each(function(){
                            $(this).removeClass('disabled');
                            $(this).prop('disabled', false );
                        });
                        
                        var prod_ids  = $('.wp-list-table').attr('data-ids');
                        if ( prod_ids ){
                            if( $.isNumeric( prod_ids ) ){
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
                                    $('.product-pager-wrapper .button-prev').removeClass('disabled');
                                } 
                                else{
                                    if( $('.prev-page.button').length > 0 ){
                                        fetchPrevPageIds();
                                    }
                                }
                                
                                if ( parseInt(parseInt(prod_ids.length) - 1) >  index ) {
                                    $('.product-pager-wrapper .button-next').removeClass('disabled');
                                    $('.product-pager-wrapper .button').parent().removeClass('pageprocessing');
                                } 
                                else{
                                    //load next items
                                    if( $('.next-page.button').length > 0 ){
                                        fetchNextPageIds();
                                    }
                                }
                            }
                            
                            $('.product-pager-wrapper .button').parent().removeClass('pageprocessing');
                            $('.keyword-analysis').removeClass('disabled');
                            $('.keywords-highlight').removeClass('disabled');
                        }
                    }      
                    
                    maybeDisableBulkButtons();

                    initializeDisabledGenerateFieldTooltip();

                    handle_generate_and_select_all_state( is_premium );
                    handle_generate_button_state();
                    //disable_alt_images_for_reference_and_rewrite();

                    handle_single_product_edit_state( is_premium );

                    getKeywordOverallDensity();

                    if( WTAI_OBJ.current_user_can_generate == '0' ){
                        $('.page-generate-all').addClass('disabled');
                        $('.keyword-analysis').addClass('disabled');
                    }
                    //commented out by mcr 2024.03.04
                    //adjust_current_text_max_width();
                    //adjust_current_text_max_width_altimage();

                    // Fresh Nonce verification
                    $('#writetext-edit-product-line-form').attr('data-product-nonce', res.result['product_edit_nonce']);
                }
            }
        });  
    }
    
    $(document).on('click', '.product-attr-cb', function(){
        if($('.product-attr-cb:checked').length > 0 ) {
            $('#TB_ajaxContent').find('button.button-primary').prop('disabled', false);
            $('#bulk-update-product-attr').prop('disabled', false);
        } else {
            $('#TB_ajaxContent').find('button.button-primary').prop('disabled', true);
            $('#bulk-update-product-attr').prop('disabled', true);
        }
    });

    $(document).on('click', '.action-bulk-ok-all', function(e){
        e.preventDefault();

        $('.global-loader').addClass('is-active');
        $('.ai-logo').addClass('hide');
        var productIds = [];
        $('.bulk-popup-wrapper .wta-job-list-wrapper .loading-estimate-time-container').each(function(){
            var job_status = $(this).data('data-job-status');
            var rowProductIds = $(this).data('data-product-ids');
            if( rowProductIds != '' && job_status == 'done' ){
                rowProductIdsArray = rowProductIds.split(',');
                $.each(rowProductIdsArray, function( index, productID ) {
                    productIds.push( productID );
                });
            }
        });

        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        restartPollBackgroundTimer();

        var requestIDs = [];
        $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper .loading-estimate-time-container').each(function(){
            if( $(this).find('.bulk-generate-submit').length > 0 ){
                var reqID = $(this).find('.bulk-generate-submit').attr('data-request-id');
                requestIDs.push( reqID );
            }
        });

        var wtai_nonce = get_product_bulk_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_bulk_dismiss_all',
                show_hidden: show_hidden,  
                requestID: '',  
                requestIDs: requestIDs.join(','),
                wtai_nonce: wtai_nonce,
            },
            success: function(data) {
                if( data.disable_bulk_generate == '0' ){
                    $('#bulk-action-selector-top').prop('disabled', false );//enable this for your own user account
                    $('.bulkactions .action').removeClass('disabled'); //added
                    $('.wta-bulkactions-wrap #doaction').removeClass('disabled');
                    $('.wta-bulkactions-wrap .bulk-generate-action').removeClass('disabled');
                }

                $.each( productIds, function( index, product_id ){
                    $('#the-list #wta_table_list_' + product_id).removeClass('processing');
                    $('#the-list #wta_table_list_' + product_id + ' .cwe-selected').prop('disabled', false);
                });

                if( data.html != '' ){
                    $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html( data.html );
                    $('#loader-estimated-time').show();
                }         
                
                $('.bulk-popup-wrapper .wta-job-list-wrapper .loading-estimate-time-container').each(function(){
                    var job_status = $(this).data('data-job-status');
                    if( job_status == 'done' ){
                        $(this).remove();
                    }
                });

                handleDismissAllDisplay();
                handleLoaderNotifShowDisplay();
                shouldHideGenerateLoader();

                maybeReenablePendingBulkIds(data.all_pending_ids);

                $('.global-loader').removeClass('is-active');
                $('.ai-logo').removeClass('hide');
            }
        });
    });

    function okBulkGenerateOK( requestID ){
        restartPollBackgroundTimer();

        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        var wtai_nonce = get_product_bulk_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_generate_bulk_success',
                show_hidden: show_hidden,  
                requestID: requestID,
                wtai_nonce: wtai_nonce,
            },
            success: function() {
            }
        });
    }

    $(document).on('click', '.bulk-generate-submit', function(e){
        e.preventDefault();
         
        if( $(this).hasClass('disabled') ){
            return;
        }
        
        $('.ai-logo').addClass('hide');
        $('.global-loader').addClass('is-active');

        var parentLoader = $(this).closest('.loading-estimate-time-container');
        var productIds = parentLoader.attr('data-product-ids').split(',');
        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        restartPollBackgroundTimer();

        var requestID = $(this).attr('data-request-id');
        var wtai_nonce = get_product_bulk_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_generate_bulk_success',
                show_hidden: show_hidden,  
                requestID: requestID,
                wtai_nonce: wtai_nonce,
            },
            success: function(data) {
                if( data.is_own_request == '1' ){
                    $('#bulk-action-selector-top').prop('disabled', false );//enable this for your own user account
                    $('.bulkactions .action').removeClass('disabled'); //added
                    $('.wta-bulkactions-wrap #doaction').removeClass('disabled');
                    $('.wta-bulkactions-wrap .bulk-generate-action').removeClass('disabled');
                }

                $.each( productIds, function( index, product_id ){
                    $('#the-list #wta_table_list_' + product_id).removeClass('processing');
                    $('#the-list #wta_table_list_' + product_id + ' .cwe-selected').prop('disabled', false);
                });

                if( data.html != '' ){
                    $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html( data.html );
                    $('#loader-estimated-time').show();

                    handleLoaderNotifShowDisplay();
                }
                
                parentLoader.remove();
                shouldHideGenerateLoader();
                handleDismissAllDisplay();

                maybeReenablePendingBulkIds(data.all_pending_ids);
                
                $('.global-loader').removeClass('is-active');
                $('.ai-logo').removeClass('hide');
            }   
        });
    });

    function shouldHideGenerateLoader(){
        var preprocessImageLoader = $('#loader-estimated-time').find('#preprocess-image-loader');
        var confirmationProceedImageLoader = $('#loader-estimated-time').find('#confirmation-proceed-image-loader');
        var pagegenerateall = $('.page-generate-all').hasClass('generating');
        if( preprocessImageLoader.length > 0 || confirmationProceedImageLoader.length > 0 ){
            if( pagegenerateall ){
                $('#loader-estimated-time').find('.bulk-popup-wrapper').addClass('hidden');
                $('#loader-estimated-time').addClass('no-pad-top');
            }

            if( $('.loading-estimate-time-container').length <= 0 ){
                $('#loader-estimated-time').hide();
            }
            if( $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html().trim() == '' ){
                $('#loader-estimated-time').hide();
            }
        } else {
            if( $('.loading-estimate-time-container').length <= 0 ){
                $('#loader-estimated-time').hide();
            }
            if( $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html().trim() == '' ){
                $('#loader-estimated-time').hide();
            }
        }
    }

    $(document).on('click', '.bulk-generate-cancel', function(e){
        if( $(this).hasClass('disabled') ){
            return; //bypass cancellation if disabled
        }

        $('.global-loader').addClass('is-active');
        $('.ai-logo').addClass('hide');
        var parentLoader = $(this).closest('.loading-estimate-time-container');
        var request_id = $(this).attr('data-request-id');

        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        restartPollBackgroundTimer();

        if( bulkGenerateAJAX != null ){
            bulkGenerateAJAX.abort();
        }

        // Abort all background requests
        $.each(ajaxBulkRequests, function(index, request) {
            request.abort();
        });

        var wtai_nonce = get_product_bulk_nonce();
        
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_generate_bulk_cancel',  
                requestID: request_id,  
                show_hidden: show_hidden,
                wtai_nonce: wtai_nonce,
            },
            success: function(data) {
                $('#bulk-action-selector-top').prop('disabled', false );//enable this for your own user account
                $('.bulkactions .action').removeClass('disabled'); //added
                $('.wta-bulkactions-wrap #doaction').removeClass('disabled');
                $('.wta-bulkactions-wrap .bulk-generate-action').removeClass('disabled');

                if( data.html != '' ){
                    $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html( data.html );
                    $('#loader-estimated-time').show();

                    handleLoaderNotifShowDisplay();
                }

                parentLoader.remove();
                shouldHideGenerateLoader();

                maybeReenablePendingBulkIds(data.all_pending_ids);

                $('.global-loader').removeClass('is-active');
                $('.ai-logo').removeClass('hide');
            }
        });
        
        e.preventDefault();
    });

    $(document).on('click', '.action-bulk-transfer',function(e){
        e.preventDefault();

        if( $( this ).hasClass('disabled') ){
            return;
        }

        $('.global-loader').addClass('is-active');
        $('.ai-logo').addClass('hide');
        var parentLoader = $(this).closest('.loading-estimate-time-container');
        var productIds = parentLoader.attr('data-product-ids').split(',');
        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        restartPollBackgroundTimer();

        var wtai_nonce = get_product_bulk_nonce();
        
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_transfer_bulk_success', 
                show_hidden: 'show_hidden',
                wtai_nonce: wtai_nonce,
            },
            success: function( data ){
                if( data.is_own_request == '1' ){
                    $('#bulk-action-selector-top').prop('disabled', false );//enable this for your own user account
                    $('.bulkactions .action').removeClass('disabled'); //added
                    $('.wta-bulkactions-wrap #doaction').removeClass('disabled');
                    $('.wta-bulkactions-wrap .bulk-generate-action').removeClass('disabled');
                }
                
                $.each( productIds, function( index, product_id ){
                    $('#the-list #wta_table_list_' + product_id).removeClass('processing');
                    $('#the-list #wta_table_list_' + product_id + ' .cwe-selected').prop('disabled', false);
                });

                if( data.html != '' ){
                    $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html( data.html );
                    $('#loader-estimated-time').show();

                    handleLoaderNotifShowDisplay();
                }

                parentLoader.remove();
                shouldHideGenerateLoader();
                handleDismissAllDisplay();

                maybeReenablePendingBulkIds(data.all_pending_ids);

                $('.global-loader').removeClass('is-active');
                $('.ai-logo').removeClass('hide');
            }
        }); 
    });

    $(document).on('click', '.action-bulk-transfer-cancel',function(e){
        e.preventDefault();

        if( $( this ).hasClass('disabled') ){
            return;
        }

        $('.global-loader').addClass('is-active');
        $('.ai-logo').addClass('hide');
        if( transferGridAJAX !== null ){
            transferGridAJAX.abort();
        }    

        var parentLoader = $(this).closest('.loading-estimate-time-container');
        var productIds = parentLoader.attr('data-product-ids').split(',');
        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        restartPollBackgroundTimer();

        var wtai_nonce = get_product_bulk_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_transfer_bulk_cancel',
                show_hidden: show_hidden,
                wtai_nonce: wtai_nonce,
            },
            success: function( data ){
                bulkTransferCancelled = true;

                $('#the-list').find('tr').find('.cwe-selected').prop('disabled', false );
                $('#the-list').find('tr').removeClass('processing');
                $('#the-list').find('tr').removeClass('processing-transfer');

                $('#bulk-action-selector-top').prop('disabled', false ); //enable this for your own user account
                $('.bulkactions .action').removeClass('disabled'); //added
                $('.wta-bulkactions-wrap #doaction').removeClass('disabled');
                $('.wta-bulkactions-wrap .bulk-generate-action').removeClass('disabled');

                $.each( productIds, function( index, product_id ){
                    $('#the-list #wta_table_list_' + product_id).removeClass('processing');
                    $('#the-list #wta_table_list_' + product_id + ' .cwe-selected').prop('disabled', false);
                });

                if( data.html != '' ){
                    $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html( data.html );
                    $('#loader-estimated-time').show();
                    
                    handleLoaderNotifShowDisplay();
                }

                parentLoader.remove();
                shouldHideGenerateLoader();

                maybeReenablePendingBulkIds(data.all_pending_ids);

                $('.global-loader').removeClass('is-active');
                $('.ai-logo').removeClass('hide');
            }
        });        
    });

    function transferCancelSilent(){        
        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        var wtai_nonce = get_product_bulk_nonce();
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_transfer_bulk_cancel',
                show_hidden: show_hidden,
                wtai_nonce: wtai_nonce,
            },
            success: function(){
                bulkTransferCancelled = true;                
            }
        });        
    }

    $(document).on('click', '#transfer-single-btn', function(e){
        if (  $('#TB_window').find('.product-attr-container').find('.product-attr-item').find('.product-attr-cb:checked').length  == 0 ){
            $('#TB_window').find('.product-attr-container').find('.product-attr-item').find('.product-attr-cb').css('border', '1px solid red');
        } else {
            $('#TB_window').find('.product-attr-container').find('.product-attr-item').find('.product-attr-cb').removeAttr('style');
            var event_btn   = $(this);
            var attr        = [];
            var post_id    = event_btn.data('id');
            $('#TB_window').find('.product-attr-container').find('.product-attr-item').each(function(){
                if ( $(this).find('.product-attr-cb').prop('checked') ) {
                    attr.push( $(this).find('.product-attr-cb').val() ) ;
                }
            });

            if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0 ) {
                $('.writetext-table-list-wrapper' ).find('#message').remove();
            }

            var totalToTransfer = 1;

            $('#TB_window').find('#TB_closeWindowButton').click();

            if( transferGridAJAX !== null ){
                transferGridAJAX.abort();
            }            

            var hasDoneTransfer = false;
            if( $('.loading-estimate-time-container-user-'+WTAI_OBJ.current_user_id+'.loading-estimate-time-container-transfer.done').length ){
                hasDoneTransfer = true;
            }

            restartPollBackgroundTimer();
            maybe_remove_done_bulk_container();

            if( $('.loading-estimate-time-container-user-' + WTAI_OBJ.current_user_id ).length <= 0 ){
                //lets load a temp container
                var postIDs = [post_id];
                loader_transfer_temp_container( totalToTransfer, postIDs );
            }

            //set it back to false since a new transfer is initiated
            bulkTransferCancelled = false;       
            var date = new Date();
            var offset = date.getTimezoneOffset();
            
            if( hasDoneTransfer ){
                process_bulk_transfer_with_success( offset, attr, [post_id], true, post_id );
            }
            else{
                process_bulk_transfer_single( offset, attr, post_id );
            }          
        }
        e.preventDefault();
    });

    $(document).on('click', '.transfer_feature', function() {
        var button = $(this);
        if ( button.closest('tr').find('.cwe-selected').is(':disabled') || 
            button.closest('tbody').hasClass('no_transfer') ) {  
            return false;
        }
        var post_id = button.closest('tr').data('id');
        var type = button.data('type');
        var date = new Date();
        var offset = date.getTimezoneOffset();

        if( transferGridAJAX !== null ){
            transferGridAJAX.abort();
        }

        maybe_disable_bulk_actions( '0' );

        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        var wtai_nonce = get_product_bulk_nonce();

        transferGridAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                browsertime: offset,
                action: 'wtai_transfer_grid_text',
                product_id: post_id, 
                fields: type, 
                trim_text: 15,
                show_hidden: show_hidden,
                bulk: 0,
                isDoingBulkTransfer : '0',
                wtai_nonce : wtai_nonce,
            },
            beforeSend: function() {
                $('#the-list').find('#wta_table_list_'+post_id).find('.cwe-selected').prop('disabled', true );
                $('#the-list').find('#wta_table_list_'+post_id).find('.cwe-selected').prop('checked', false );
                $('#the-list').find('#wta_table_list_'+post_id).addClass('processing');

                button.addClass('disabled_button');
            },
            success: function( data ){
                if( data.access ){
                    if ( data.message ) {
                        if ( data.message == 'expire_token' ){
                            if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0 ) {
                                $('.writetext-table-list-wrapper' ).find('#message').remove();
                            }
                            $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                        } else {
                            if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0 ) {
                                $('.writetext-table-list-wrapper' ).find('#message').remove();
                            }
                            $('<div id="message" class="error notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                        }
                    } else {    
                        if ( data.results ){
                            $.each( data.results, function( post_id, post_fields ){
                                $.each(post_fields, function( post_field, post_values ) {
                                    if ( post_field == 'wta_transfer_date' ) {
                                        $('#the-list').find('#wta_table_list_'+post_id).find('.'+post_field).html(post_values);
                                    } else {
                                        $('#the-list').find('#wta_table_list_'+post_id).find('.'+post_field).html(post_values['trim']);
                                        $('#the-list').find('#wta_table_list_'+post_id).find('.'+post_field).attr('data-text', post_values['text']);
                                    }         
                                });
                                $('#the-list').find('#wta_table_list_'+post_id).removeClass('processing');
                            });
                        }
                    }
                } else {
                    var message = '<p>'+WTAI_OBJ.access_denied+'</p>';    
                    var class_name = 'error notice ';
                    if ( message ){
                        $('<div id="message" class="'+class_name+' is-dismissible">'+message+'</div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                    }
                }  

                button.removeClass('disabled_button');

                $('#bulk-action-selector-top').prop('disabled', false );
                $('.bulkactions .action').removeClass('disabled'); //added

                $('.wta-bulkactions-wrap #doaction').removeClass('disabled');
                $('.wta-bulkactions-wrap .bulk-generate-action').removeClass('disabled');
                $('.cwe-action-button.generate').removeClass('disabled_button' );
                $('.cwe-action-button.transfer').removeClass('disabled_button' );
                $('button.transfer_feature').removeClass('disabled_button' );
                button.closest('tr').find('.cwe-selected').prop('disabled', false );
            }
        }); 
   });

    $(document).on('click', '#attention-ok-btn', function(){
        tb_remove();
    });
 
    $(document).on('click', function(event) {
        if ( $('#TB_ajaxContent').length ) {
            return;
        }
        var form = $('#wpbody'); 
        var clickedElement = event.target;
        $('.exit-edit-leave').removeAttr('data-type');
        $('.exit-edit-leave').removeAttr('data-href');
        
        // Check if the clicked element is not within the form
        if ( !form.is(clickedElement) && !form.has(clickedElement).length ) {
            var number_of_changes_unsave = checkChanges( 'nav' );
            var link = $(clickedElement).closest('li').find('a').attr('href');
            $('.exit-edit-leave').attr('data-href', link);
            
            if( number_of_changes_unsave > 0 && link != undefined ) {
               // Check if the clicked element is not within .mce-container or .mce-floatpanel
                if (!$(event.target).closest('.mce-container, .mce-floatpanel').length) {
                    $('.writetext-slide-right-text-wrapper').find('.header-slider').find('.close.dashicons').click();
                }
                return false;
            } 
        } 
    });
 
   $(window).on('beforeunload', function() {
        var number_of_changes_unsave = checkChanges( 'nav' );

        if ( $('#wpwrap').hasClass('loader') ) {
            //if ( $('.writetext-metabox.metabox-update').length > 0 ) { 
            if( $('.global-loader').hasClass('is-active') || number_of_changes_unsave > 0 ) {    
                var message = WTAI_OBJ.confirm_leave;
                return message;
            }  
        }
    });

    window.getProductAttr = function(element) {
        if( $(element).hasClass('disabled') ){
            return;
        }

        if( $('.bulk-transfer-error-notice').length ){
            $('.bulk-transfer-error-notice').remove();
        }

        if( $('.wta-bulk-generate-error').length ){
            $('.wta-bulk-generate-error').remove();
        }

        if ( $('.cwe-selected:checked').length > 0 ) {
            if ( $('.product-attr-cb:checked').length > 0 ){
                $('#bulk-update-product-attr').prop('disabled', false);
                $('#TB_ajaxContent').find('button.button-primary').prop('disabled', false);
            }
            
            if ( $(element).data('modal') == 'bulk-transfer-modal' ){
                tb_show('<h2>'+WTAI_OBJ.bulk_transfer+'</h2><p>'+WTAI_OBJ.attribute_guide+'</p>','#TB_inline?&width=525&inlineId=bulk-transfer-modal');
                $('#TB_window').addClass('modal_transfer');
                $('#TB_window').find('#TB_ajaxWindowTitle').css({'width':'492px'});
                $('#TB_window').find('.button-primary').attr('id', 'transfer-bulk-btn' );
            } else {
                if( $('#generate-bulk-btn .credvalue').length ){
                    var bulkGenerateCredit = getBulkGenerateCreditCount();

                    var credLabel = WTAI_OBJ.creditLabelPlural;
                    if( parseInt( bulkGenerateCredit ) == 1 ){
                        credLabel = WTAI_OBJ.creditLabelSingular;
                    }

                    $('#generate-bulk-btn .credvalue').text( bulkGenerateCredit );
                    $('#generate-bulk-btn .credLabel').text( credLabel );
                }

                setTimeout(function() {
                    load_bulk_generate_filter_tooltip();
                }, 100);

                //set disabled combination
                setTimeout(function() {
                    set_disallowed_combinations_bulk();
                    maybe_display_featured_image_tooltip( false );
                }, 500);

                var bulk_message = WTAI_OBJ.attribute_guide_generate;

                reset_image_bulk_alt_local_data();
                
                tb_show('<h2>'+$(element).data('title')+'</h2><p class="wtai-bulk-message-notice" >'+bulk_message+'</p>','#TB_inline?&width=1090&inlineId='+$(element).data('modal'));
                
                $('#TB_window').addClass('modal_generate');

                setTimeout(function() {
                    if( $('.bulkcustomStyleRefprod').is(':checked') && $('select.bulkcustomStyleRefprodsel').val() == '' ){
                        $('.bulkcustomStyleRefprod').trigger('click');
                    }

                    var refreshReferenceProducts = true;
                    if( $('.bulkcustomStyleRefprod').is(':checked') ){
                        refreshReferenceProducts = false;
                    }

                    if( refreshReferenceProducts ){
                        // Lets refresh the bulk reference list.
                        setDynamicBulkReferenceProducts();
                    }
                }, 50);
            }
           
        } else {
            tb_show('<h2>'+WTAI_OBJ.attentionTextString+'</h2>', '#TB_inline?width=468&inlineId=attention-modal');
            $('#TB_window').addClass('modal_attention');
            $('#TB_overlay').addClass('remove-overlay');
        }
    };

    function process_bulk_transfer_with_success( offset, attr, total, single = false, singlePostID = 0 ){
        restartPollBackgroundTimer();
        
        if( single == false ){
            var post_ids = [];
            $('#the-list tr .cwe-selected:checked').each(function(){
                var postID = $(this).attr('data-post-id');
                post_ids.push(postID);
            });

            if( $('.loading-estimate-time-container-user-' + WTAI_OBJ.current_user_id ).length <= 0 ){
                //lets load a temp container
                loader_transfer_temp_container( total, post_ids );
            }
        }

        var wtai_nonce = get_product_bulk_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_transfer_bulk_success', 
                show_hidden: 'show_hidden',
                wtai_nonce: wtai_nonce,
            },
            success: function(){
                if( single == true ){
                    process_bulk_transfer_single( offset, attr, singlePostID );
                }
                else{
                    process_bulk_transfer( offset, attr, total );
                }
            }
        });
    }

    function process_bulk_transfer( offset, attr, total, initial_check = '1' ){
        if( bulkTransferCancelled ){
            //trigger transfer cancel again to ensure the updated pending ids is reflected
            transferCancelSilent();
            return;
        }

        if( transferGridAJAX !== null ){
            transferGridAJAX.abort();
        }

        var row_transfer = $('.processing-transfer').first();
        var post_id = row_transfer.data('id');

        var post_ids = [];
        $('#the-list tr .cwe-selected:checked').each(function(){
            var postID = $(this).attr('data-post-id');
            post_ids.push(postID);
        });

        maybe_disable_bulk_actions( '1' );

        restartPollBackgroundTimer();

        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        if( $('.loading-estimate-time-container-user-' + WTAI_OBJ.current_user_id ).length <= 0 ){
            //lets load a temp container
            loader_transfer_temp_container( total, post_ids );
        }

        if( $('.bulk-transfer-error-notice').length ){
            $('.bulk-transfer-error-notice').remove();
        }

        var wtai_nonce = get_product_bulk_nonce();

        transferGridAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                browsertime: offset,
                action: 'wtai_transfer_grid_text',
                product_id: post_id, 
                all_product_ids: post_ids.join(','), 
                fields: attr.join(','), 
                trim_text: 15,  
                show_hidden: show_hidden,  
                bulk : 1,
                initial_check : initial_check,
                isDoingBulkTransfer : '1',
                wtai_nonce:wtai_nonce,
            },
            success: function( data ){
                if( data.access ){
                    if( data.no_data_to_transfer == '1' ){
                        var class_name = 'error notice bulk-transfer-error-notice ';
                        if ( data.message != '' ){
                            $('<div id="message" class="'+class_name+' is-dismissible"><p>'+data.message+'</p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                        }

                        $('.action-bulk-transfer').trigger('click');
                    }
                    else{                    
                        if ( data.message ) {
                            $('#the-list').find('#wta_table_list_'+post_id).find('.cwe-selected').prop('disabled', false );
                            $('#the-list').find('#wta_table_list_'+post_id).removeClass('processing');
                            $('#the-list').find('#wta_table_list_'+post_id).removeClass('processing-transfer');
                        } 
                        else {
                            if ( data.results ){
                                $.each( data.results, function( post_id, post_fields ){
                                    $.each(post_fields, function( post_field, post_values ) {
                                        if ( post_field == 'wta_transfer_date' ) {
                                            $('#the-list').find('#wta_table_list_'+post_id).find('.'+post_field).html(post_values);
                                        } 
                                        else if( post_field == 'alt_text' ){
                                            // Do nothing.
                                        }
                                        else {
                                            $('#the-list').find('#wta_table_list_'+post_id).find('.'+post_field).html(post_values['trim']);
                                            $('#the-list').find('#wta_table_list_'+post_id).find('.'+post_field).attr('data-text', post_values['text']);
                                        }         
                                    });

                                    $('#the-list').find('#wta_table_list_'+post_id).find('.cwe-selected').prop('disabled', false );
                                    $('#the-list').find('#wta_table_list_'+post_id).removeClass('processing');
                                    $('#the-list').find('#wta_table_list_'+post_id).removeClass('processing-transfer');
                                });
                            }
                            else{
                                $('#the-list').find('#wta_table_list_'+post_id).find('.cwe-selected').prop('disabled', false );
                                $('#the-list').find('#wta_table_list_'+post_id).removeClass('processing');
                                $('#the-list').find('#wta_table_list_'+post_id).removeClass('processing-transfer');
                            }
                        }

                        if( data.html != '' ){
                            displayLoaderNotif( data.html, data.jobs_user_ids, data.job_loader_data, data.has_error );

                            maybeReenablePendingBulkIds([]);
                        }

                        if ( $('.processing-transfer').length  > 0 ){
                            process_bulk_transfer( offset, attr, total, '0' );
                        } 
                    }
                } 
                else {
                    var message = '<p>'+WTAI_OBJ.access_denied+'</p>';    
                    var class_name = 'error notice ';
                    if ( message ){
                        $('<div id="message" class="'+class_name+' is-dismissible">'+message+'</div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                    }
                }  
            }
        }); 
    }

    function process_bulk_transfer_single( offset, attr, post_id ){
        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        if( $('.bulk-transfer-error-notice').length ){
            $('.bulk-transfer-error-notice').remove();
        }
        
        var wtai_nonce = get_product_bulk_nonce();

        transferGridAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                browsertime: offset,
                action: 'wtai_transfer_grid_text',
                product_id: post_id, 
                all_product_ids: post_id, 
                fields: attr.join(','), 
                trim_text: 15,
                show_hidden: show_hidden,
                bulk: 1,
                initial_check: 1,
                isDoingBulkTransfer : '1',
                wtai_nonce:wtai_nonce,
            },
            beforeSend: function() {
                $('#the-list').find('#wta_table_list_'+post_id).find('.cwe-selected').prop('disabled', true );
                $('#the-list').find('#wta_table_list_'+post_id).find('.cwe-selected').prop('checked', false );
                $('#the-list').find('#wta_table_list_'+post_id).addClass('processing');
                $('#TB_window').find('#TB_closeWindowButton').click();

                maybe_disable_bulk_actions( '1' );
            },
            success: function( data ){
                if( data.access ){
                    if( data.no_data_to_transfer == '1' ){
                        var class_name = 'error notice bulk-transfer-error-notice';
                        if ( data.message != '' ){
                            $('<div id="message" class="'+class_name+' is-dismissible"><p>'+data.message+'</p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                        }

                        $('.action-bulk-transfer').trigger('click');
                    }
                    else{
                        if ( data.message ) {
                            $('#the-list').find('#wta_table_list_'+post_id).find('.cwe-selected').prop('disabled', false );
                            $('#the-list').find('#wta_table_list_'+post_id).removeClass('processing');
                        } 
                        else {    
                            if ( data.results ){
                                $.each( data.results, function( post_id, post_fields ){
                                    $.each(post_fields, function( post_field, post_values ) {
                                        if ( post_field == 'wta_transfer_date' ) {
                                            $('#the-list').find('#wta_table_list_'+post_id).find('.'+post_field).html(post_values);
                                        } else {
                                            $('#the-list').find('#wta_table_list_'+post_id).find('.'+post_field).html(post_values['trim']);
                                            $('#the-list').find('#wta_table_list_'+post_id).find('.'+post_field).attr('data-text', post_values['text']);
                                        }         
                                    });
                                    $('#the-list').find('#wta_table_list_'+post_id).removeClass('processing');
                                });                               
                            }
                            else{
                                $('#the-list').find('#wta_table_list_'+post_id).removeClass('processing');
                            }
                        }
                        
                        if( data.html != '' ){
                            displayLoaderNotif( data.html, data.jobs_user_ids, data.job_loader_data, data.has_error );

                            maybeReenablePendingBulkIds([]);
                        }

                        if ( $('.processing-transfer').length  > 0 ){
                            process_bulk_transfer( offset, attr, 1 );
                        } 
                    }
                } 
                else {
                    var message = '<p>'+WTAI_OBJ.access_denied+'</p>';    
                    var class_name = 'error notice ';
                    if ( message ){
                        $('<div id="message" class="'+class_name+' is-dismissible">'+message+'</div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                    }
                }  
            }
        }); 
    }

    window.KeywordIdeas = function(element, event){
        event.preventDefault();

        if( $(element).hasClass('disabled') ){
            return;
        }

        $(element).addClass('disabled');

        $('.keyword-ideas-show-more-btn').attr('data-page-no', '1');
        $('.keyword-ideas-show-more-wrap').hide();

        if( $('.wta-keyword .error-msg').length ) {
            $('.wta-keyword .error-msg').remove();
        }

        $('.keyword-analysis').addClass('disabled');

        getKeyWordIdeas('yes', '');
    };
    
    var keywordIdeasAJAX = null;
    function getKeyWordIdeas( refresh, nogenerate, append = 'no', from_analysis_stream = 'no', from_analysis_error = 'no', initial_load = 'no' ){
        if (  ! $('.wta-keyword-filter-wrapper').find('.button-primary').hasClass('disabled') ) {
            if( from_analysis_stream == 'yes' ){
                if( window.keywordIdeasSource != 'refresh' ){
                    var current_progress = parseInt( $('.wta-keyword-analysis-progress-loader').attr('data-progress') );
                    current_progress = current_progress + 1;
                    $('.wta-keyword-analysis-progress-loader').attr('data-progress', current_progress)
                    
                    progressbar_keyword_analysis( 'show', current_progress, WTAI_OBJ.finalKeywordAnalysisMessage, true );
                }
                else{
                    var refresh_type = window.keywordIdeasSourceType;
                    var current_progress = 0;
                    if( refresh_type == 'selected-keywords' || refresh_type == 'competitor-keywords' ){
                        current_progress = parseInt( $('.wta-keyword-analysis-content-wrap.has-competitive-analysis .wta-keyword-analysis-progress-loader-mini').attr('data-progress') );
                    }
                    else{
                        current_progress = parseInt( $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-progress-loader-mini').attr('data-progress') );
                    }
                    
                    current_progress = current_progress + 1;
                    $('.wta-keyword-analysis-progress-loader-mini').attr('data-progress', current_progress)

                    progressbar_keyword_analysis_mini( 'show', current_progress, WTAI_OBJ.finalRefreshKeywordAnalysisMessage, true, refresh_type );
                }
            }
            else{
                $('.global-loader').addClass('is-active');
                $('.ai-logo').addClass('hide');
            }
            
            $('.target-keywords-list-wrapper').addClass('disabled');
            $('.wta-keyword-input').prop('disabled', true );

            // initialize keywords section
            if( from_analysis_stream != 'yes' ){
                $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-api-loader').removeClass('hidden');
                $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-empty-label').addClass('hidden');
                $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-api-data').html('');
                $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-api-data').addClass('hidden');
            }

            var input_value = $('.wta-keyword').find('.wta-keyword-input').val();
            
            if ( input_value ) {
                updateKeywordSinglePageDrawer ( input_value );
                updateKeywordSinglePageLeftCol();
                updateKeywordSinglePage ( input_value , 'add', '' );

                $('.wta-keyword').find('.wta-keyword-input').val('');
                $('.wta-keyword-input-filter-wrap .char-count').text('0');
            }

            var sa_keywords = [];
            var k = 0;
            $('.wta-keyword-analysis-options-wrap .target-keywords-list-wrapper .result').each(function(){
                var keyword = $(this).find('.keyword-name').text();
                if( keyword ){
                    sa_keywords[k] = keyword;
                    k++;
                }
            });

            var manual_keywords = [];
            var k = 0;
            $('.wtai-keyword-table-your-keywords tbody tr').each(function(){
                var keyword = $(this).find('td.col-keyword .wta-column-keyword-name-text').text();
                if( keyword ){
                    manual_keywords[k] = keyword;
                    k++;
                }
            });

            if( keywordIdeasAJAX != null ){
                keywordIdeasAJAX.abort();
            }

            var language_code = $('.keyword_location_code').val();

            var wtai_nonce = get_product_edit_nonce();

            var data = {
                action: 'wtai_keyword_ideas',
                product_id: $('#edit_post_id').attr('value'), 
                language_code: language_code, 
                keywords: sa_keywords.join('|'), 
                manual_keywords: manual_keywords.join('|'), 
                refresh: refresh, 
                nogenerate: nogenerate, 
                volumeFilter: '', 
                volumeSort: '',
                difficultyFilter: '', 
                difficultySort: '',
                keywordsSort: '',
                sorting: '',
                pageNo: 1,
                wtai_nonce: wtai_nonce
            };

            $('.keyword-ideas-table').removeClass('wta-has-data');
            $('.your-keyword-table tbody tr').removeClass('wta-has-data');

            keywordIdeasAJAX = $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: data,
                beforeSend: function() {
                    $('.wta-keyword-filter-wrapper').find('.button-primary').addClass('disabled');
                },
                success: function( data ){
                    if( data.result['analysis_request_id'] != '' && from_analysis_stream != 'yes' ){
                        $('.wta-keyword-analysis-progress-loader').attr('data-progress', 1);

                        progressbar_keyword_analysis( 'show', 1, WTAI_OBJ.ongoingKeywordAnalysisMessage, false );

                        $('.wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                    }
                    else{
                        if( refresh == 'yes' ){
                            if( data.available_credit_label != '' ){
                                $('.wta-credit-available-wrap .wta-credit-available').html( data.available_credit_label );
                            }
                        }

                        if( from_analysis_stream == 'yes' ){
                            if( window.keywordIdeasSource != 'refresh' ){
                                render_keyword_html_sections( data, 'all', initial_load );
                            }
                            else{
                                var refresh_type = window.keywordIdeasSourceType;
                                render_keyword_html_sections( data, refresh_type );
                            }
                        }
                        else{
                            render_keyword_html_sections( data, 'all' );
                        }

                        var hasStaleData = false;
                        var hasIdeas = false;

                        if( from_analysis_error != 'yes' ){                        
                            if( data.result['keyword_ideas'].length > 0 ){
                                hasIdeas = true;
                                
                                if( data.result.stale == '1' ){
                                    var divAlert = '<div class="error-msg"><div>' + WTAI_OBJ.keyword_ideas_stale_msg + '<span class="btn-close-error-msge"></span></div></div>';

                                    if( !$('.wta-keyword .error-msg').length ) {
                                        $(divAlert).appendTo('.wta-keyword');
                                    } else {
                                        $('.wta-keyword .error-msg').remove();
                                        $(divAlert).appendTo('.wta-keyword');
                                        $('.wta-keyword .error-msg').fadeIn();
                                    }

                                    hasStaleData = true;
                                }

                                if( hasIdeas == true){
                                    $('.keyword-ideas-table').addClass('wta-has-data');
                                }
                            }
                            else{
                                if( refresh == 'yes' ){
                                    var keywordErrorMessage = WTAI_OBJ.keyword_ideas_msg;
                                    if( data.error != '' ){
                                        keywordErrorMessage = data.error;
                                    }

                                    console.log('keyword error message ' + keywordErrorMessage);

                                    var divAlert = '<div class="error-msg"><div>' + keywordErrorMessage + '<span class="btn-close-error-msge"></span></div></div>';

                                    if( !$('.wta-keyword .error-msg').length ) {
                                        $(divAlert).appendTo('.wta-keyword');
                                    } else {
                                        $('.wta-keyword .error-msg').remove();
                                        $(divAlert).appendTo('.wta-keyword');
                                        $('.wta-keyword .error-msg').fadeIn();
                                    }                                    
                                }
                            }
                        }

                        maybeDisableKeywordInput();
                        updateKeywordCount();
                        maybeDisableGetDataButton();

                        //force disable get data button so user can refresh
                        if( hasStaleData ){
                            $('.wta-keyword-button .wta-keyword-getdata-button').removeClass('disabled');
                        }
                        
                        $('.target-keywords-list-wrapper').removeClass('disabled');          
                        
                        keywordIdeasAJAX = null;

                        // Update credit;
                        if( data.available_credit_label != '' ){
                            $('.wta-credit-available-wrap .wta-credit-available').html( data.available_credit_label );
                        }

                        // Handle premium state;
                        var is_premium = data.result['is_premium'];
                        handle_single_product_edit_state( is_premium );
                        handle_density_premium_state( is_premium );

                        // Reenable the start keyword analysis button
                        if( from_analysis_stream == 'yes' ){
                            // Display popup success
                            if( $('.wta-keyword .error-msg.keyword-analysis-notice.hidden').length ) {
                                $('.wta-keyword .error-msg.keyword-analysis-notice').removeClass('hidden');
                            }

                            progressbar_keyword_analysis( 'hide', 1, '' );
                            progressbar_keyword_analysis_mini( 'hide', 1, '' );

                            window.keywordIdeasQueueRequestId = '';
                            window.keywordIdeasSource = 'all';
                            window.keywordIdeasStartAnalysis = false;
                            window.keywordIdeasSourceType = 'all';                        

                            handle_cta_states_for_keyword_analysis( 'enabled' );
                        }

                        show_hide_global_loader('hide');
                    }
                }
            });            
        }
    }

    function shouldActivateKeywordFilter( keyword_type ){
        var main_wrapper_class = '';
        if( keyword_type == 'ranked' ){
            main_wrapper_class = '.wta-keyword-analysis-content-wrap.current-rank-keywords';
        }
        if( keyword_type == 'competitor' ){
            main_wrapper_class = '.wta-keyword-analysis-content-wrap.competitor-keywords';
        }
        if( keyword_type == 'suggested' ){
            main_wrapper_class = '.wta-keyword-analysis-content-wrap.suggested-keywords';
        }

        if( main_wrapper_class == '' ){
            return;
        }

        var parent_wrap = $(main_wrapper_class);

        if( parent_wrap.length <= 0 ){
            return;
        }

        parent_wrap.find('.volume_difficulty-ico').removeClass('active');
        
        var hasCustomFilter = false;
        
        if( parent_wrap.find('.difficulty-filter:checked').length < 3 ){
            hasCustomFilter = true;
        }
        if( parent_wrap.find('.volume-filter:checked').val() != 'all' ){
            hasCustomFilter = true;
        }

        console.log('has custom filter ' + " > " + keyword_type + " > " + hasCustomFilter + " > " + parent_wrap.find('.volume-filter:checked').val() + " > " + parent_wrap.find('.difficulty-filter:checked').length);

        if( hasCustomFilter == true ) {
            parent_wrap.find('.volume_difficulty-ico').addClass('active');
            parent_wrap.find('.wta-keyword-by-relevance-label').hide();
        }
        else{
            parent_wrap.find('.volume_difficulty-ico').removeClass('active');
            parent_wrap.find('.wta-keyword-by-relevance-label').show();
        }

        return hasCustomFilter;
    }

    window.bulkTransfer = function(element, event){
        event.preventDefault();

        if ( $('#TB_window').find('.button-primary').attr('id') == 'transfer-bulk-btn') {
            $('.global-loader').addClass('is-active');
            $('.ai-logo').addClass('hide');
            
            if (  $('#TB_window').find('.product-attr-container').find('.product-attr-item').find('.product-attr-cb:checked').length  == 0 ){
                $('#TB_window').find('.product-attr-container').find('.product-attr-item').find('.product-attr-cb').css('border', '1px solid red');
            } else {
                //set it back to false since a new transfer is initiated
                bulkTransferCancelled = false;    

                if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0 ) {
                    $('.writetext-table-list-wrapper' ).find('#message').remove();
                }

                $('#TB_window').find('.product-attr-container').find('.product-attr-item').find('.product-attr-cb').removeAttr('style');
                var attr        = [];
                $('#TB_window').find('.product-attr-container').find('.product-attr-item').each(function(){
                    if ( $(this).find('.product-attr-cb').prop('checked') ) {
                        attr.push($(this).find('.product-attr-cb').val());
                    }
                });

                var post_ids = [];
                $('#the-list').find('tr').each(function(){
                    if ( $(this).find('.cwe-selected').prop('checked') ) {
                        post_ids.push($(this).find('.cwe-selected').data('post-id'));
                        $(this).prop('disabled', true );
                        $(this).closest('tr').addClass('processing');
                        $(this).closest('tr').addClass('processing-transfer');
                    }
                });

                $('#TB_window').find('#TB_closeWindowButton').click();

                var date = new Date();
                var offset = date.getTimezoneOffset();

                var hasDoneTransfer = false;
                if( $('.loading-estimate-time-container-user-'+WTAI_OBJ.current_user_id+'.loading-estimate-time-container-transfer.done').length ){
                    hasDoneTransfer = true;
                }
                
                maybe_remove_done_bulk_container();

                if( hasDoneTransfer ){
                    process_bulk_transfer_with_success( offset, attr, post_ids.length, false );
                }
                else{
                    process_bulk_transfer( offset, attr, post_ids.length );
                }
            }
        }
    };

    window.bulkGenerate = function(element, event) {
        event.preventDefault();

        var event_btn   = $(this);
        var post_ids    = [];
        $('#the-list').find('tr').each(function(){
            if ( $(this).find('.cwe-selected').prop('checked') ) {
                post_ids.push($(this).find('.cwe-selected').data('post-id'));
            }
        });

        if( $('.wta-bulk-generate-error').length ){
            $('.wta-bulk-generate-error').remove();
        }

        $('#product-generate-completed-bulk').hide();
        
        event_btn.prop('disabled', true);

        var creditCountNeeded = $('#generate-bulk-btn .credvalue').text();
        
        var queueAPI = 0;
        var bulkOneOnly = 0;
        if( post_ids.length == 1 ){
            queueAPI = 1;
            bulkOneOnly = 1;
        }

        var includeRankedKeywords = '0';
        if( $('#wtai-use-ranking-keywords').is(':checked') ){
            includeRankedKeywords = '1';
        }

        var specialInstructions = '';
        if( $('#wtai-bulk-other-details').length && $('#wtai-bulk-other-details').val().trim() != '' ){
            specialInstructions = $('#wtai-bulk-other-details').val();
        }

        var wtai_nonce = get_product_bulk_nonce();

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
            wtai_nonce : wtai_nonce,
            includeRankedKeywords : includeRankedKeywords,
            specialInstructions : specialInstructions,
        };

        var hasAltTextSelected = false;
        var textfields = [];
        if ( $('#TB_window').find('.product-textfields-container').length > 0 ){
            if ( $('#TB_window').find('.product-textfields-container').find('.product-attr-cb:checked').length > 0 ){
                $('#TB_window').find('.product-textfields-container').find('.product-attr-cb').each(function(){
                    $(this).removeAttr('style');
                });
                
                $('#TB_window').find('.product-textfields-container').find('.product-attr-cb:checked').each(function(){
                    if( $(this).val() == 'alt_text' ){
                        hasAltTextSelected = true;
                    }
                    else{
                        textfields.push($(this).val());
                    }
                });
                data['fields'] =  textfields.join(',');
            } else {
                $('#TB_window').find('.product-textfields-container').find('.product-attr-cb').each(function(){
                    $(this).css('border', '1px solid red');
                });
                no_error = true;
            } 
        }

        var includeFeaturedImage = 0;
        if ( $('#TB_window').find('.product-attr-container').length > 0 ){
            var attr        = [];
            $('#TB_window').find('.product-attr-container').find('.product-attr-item').each(function(){
                if ( $(this).find('.product-attr-cb').prop('checked') ) {
                    if( $(this).find('.product-attr-cb').val() == 'wta-featured-product-image' ){
                        includeFeaturedImage = 1;
                    }
                    else{
                        attr.push($(this).find('.product-attr-cb').val());
                    }
                }
            });
            data['attr_fields'] =  attr.join(',');
        }

        data['includeFeaturedImage'] = includeFeaturedImage;

        if ( $('#TB_window').find('.product-tones-wrap').length > 0 ){
            if ( $('#TB_window').find('.product-tones-wrap').find('.product-tones-cb:checked').length > 0 ){
                $('#TB_window').find('.product-tones-wrap').find('.product-tones-cb').each(function(){
                    $(this).removeAttr('style');
                });
                var tones = [];
                $('#TB_window').find('.product-tones-wrap').find('.product-tones-cb:checked').each(function(){
                    tones.push($(this).val());
                });
                data['tones'] =  tones.join(',');
            } else {
                $('#TB_window').find('.product-tones-wrap').find('.product-tones-cb').each(function(){
                    $(this).css('border', '1px solid red');
                });
                no_error = true;
            } 
        }
        
        if ( $('#TB_window').find('.product-audiences-wrap').length > 0 ){            
            if ( $('#TB_window').find('.product-audiences-wrap').find('.product-audiences-cb:checked').length > 0 ){
                $('#TB_window').find('.product-audiences-wrap').find('.product-audiences-cb').each(function(){
                    $(this).removeAttr('style');
                });
                var audiences = [];
                $('#TB_window').find('.product-audiences-wrap').find('.product-audiences-cb:checked').each(function(){
                    audiences.push($(this).val());
                });
                data['audiences'] =  audiences.join(',');
            }        
        }

        if ( $('#TB_window').find('.product-styles-wrap').length > 0 ){
            data['styles'] = $('#TB_window').find('.product-styles-wrap').find('.product-styles-cb:checked').val();
        }

        if ( $('#TB_window').find('#product_description_length_min').length > 0 ){
            data['product_description_length_min'] = $('#TB_window').find('#product_description_length_min').val();
        }

        if ( $('#TB_window').find('#product_description_length_max').length > 0 ){
            data['product_description_length_max'] = $('#TB_window').find('#product_description_length_max').val();
        }
        
        if ( $('#TB_window').find('#product_excerpt_length_min').length > 0 ){
            data['product_excerpt_length_min'] = $('#TB_window').find('#product_excerpt_length_min').val();
        }

        if ( $('#TB_window').find('#product_excerpt_length_max').length > 0 ){
            data['product_excerpt_length_max'] = $('#TB_window').find('#product_excerpt_length_max').val();
        }

        var referenceProductID = '';
        if( $('#bulkcustomStyleRefprod').is(':checked')) {
            var referenceProductData = $('select.bulkcustomStyleRefprodsel').val();

            if( referenceProductData == '' ){
                $('.bulkcustomStyleRefprodsel .selectize-input').addClass('warning');

                no_error = true;
            }
            else{
                var referenceProductArr = referenceProductData.split('-');
                referenceProductID = referenceProductArr[0];

                data['referenceProductID'] = referenceProductID;
                $('.bulkcustomStyleRefprodsel .selectize-input').removeClass('warning');
            }
        }

        var altimages = [];
        if( hasAltTextSelected ){
            if( $('.wp-list-table .cwe-selected:checked').length > 0 ){
                $('.wp-list-table .cwe-selected:checked').each(function() {
                    var altImageIds = $(this).closest('tr').attr('data-image-ids');
                    var altImageIdsArray = [];
                    if( altImageIds != '' ){
                        altImageIdsArray = altImageIds.split(',');
                        $.each(altImageIdsArray, function( index, alt_image_id ) {
                            altimages.push( alt_image_id );
                        });
                    }
                });
            }

            var successful_image_for_upload = [];
            var error_image_for_upload = [];
            if( altimages.length > 0 ){
                if( window.altImageSuccessForUploadBulk != undefined ){ 
                    successful_image_for_upload = window.altImageSuccessForUploadBulk;
                }
                if( window.altImageIdsErrorBulk != undefined ){ 
                    error_image_for_upload = window.altImageIdsErrorBulk;
                }
            }

            //console.log( successful_image_for_upload );
            //console.log( error_image_for_upload );

            data['altimages'] = successful_image_for_upload.join(',');
            data['altimageserror'] = error_image_for_upload.join(',');
        }

        // Display no alt text error message.
        if( hasAltTextSelected && textfields.length <= 0 && altimages.length <= 0 ){
            $('#TB_closeWindowButton').click();

            if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0  ){
                $('.writetext-table-list-wrapper' ).find('#message').remove();
            }
            $('<div id="message" class="wta-bulk-generate-error error notice is-dismissible"><p>'+WTAI_OBJ.noAltTextImageToGenerate+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );

            return;
        }

        $('#loader-estimated-time #preprocess-image-loader').remove();

        console.log('hasAltTextSelected ' + hasAltTextSelected + ' altimages ' + altimages + ' includeFeaturedImage ' + includeFeaturedImage );

        if ( ! no_error ){
            if( ( includeFeaturedImage == 1 || altimages.length > 0 ) && $('#generate-bulk-btn').hasClass('pre-process-image-done') == false ){
                $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html('');
                $('#loader-estimated-time').hide();

                maybeReenablePendingBulkIds( [] );
                maybe_disable_bulk_actions( '1' );

                $('#the-list').find('tr').each(function(){
                    if ( $(this).find('.cwe-selected').prop('checked') ) {
                        $(this).find('.cwe-selected').prop('disabled', true );
                        $(this).addClass('processing');
                    }
                });

                restartPollBackgroundTimer();
                maybe_remove_done_bulk_container();

                $('.thickbox-loading.modal_generate').hide();
                $('.TB_overlayBG').hide();

                maybe_display_featured_image_tooltip( false );

                var loaderEstimatedTime = $('#loader-estimated-time');
                var preprocessImageLoader = $('#preprocess-image-loader');               

                // Check if both elements exist
                if (preprocessImageLoader.length > 0 && loaderEstimatedTime.length > 0) {
                    if (loaderEstimatedTime.is(':visible') ) {
                        preprocessImageLoader.clone().appendTo(loaderEstimatedTime).show();
                    } else {
                        preprocessImageLoader.show();
                    }
                } 

                //added 2024.03.05
                $('#wpcontent').addClass('preprocess-image');
                
                //split the images into batches of 10
                var altImagesBatches = [];
                var aictr = 0;
                var aibatchid = 0;
                altImagesBatches[ aibatchid ] = [];

                $.each(altimages, function( index, alt_image_id ) {
                    if( aictr == 10 ){
                        aictr = 0;
                        aibatchid++;

                        altImagesBatches[ aibatchid ] = [];
                    }

                    //console.log("batch counter " + aictr + " >> " + aibatchid);

                    altImagesBatches[ aibatchid ][ aictr ] = alt_image_id;

                    aictr++;
                });

                // TODO! IMAGE BATCHES PROCESSING
                //console.log('alt batches: ');
                //console.log( altImagesBatches );

                // counter goes here
                window.currentAltImageBatchBulk = 0;
                window.maxAltImageBatchNoBulk = aibatchid;
                window.altImageForUploadBulk = altimages;
                window.altImageSuccessForUploadBulk = [];
                window.altImageBatchForUploadBulk = altImagesBatches;
                window.altImageIdsErrorBulk = [];

                // Pre process images first.
                process_image_upload_bulk( post_ids.join(','), altImagesBatches[0], includeFeaturedImage );

                return;
            }

            $('#preprocess-image-loader').hide();
            //added 2024.03.05
            $('#wpcontent').removeClass('preprocess-image');

            //from above
            $('.global-loader').addClass('is-active');
            $('.ai-logo').addClass('hide');

            $('#the-list').find('tr').each(function(){
                if ( $(this).find('.cwe-selected').prop('checked') ) {
                    //post_ids.push($(this).find('.cwe-selected').data('post-id'));
                    $(this).find('.cwe-selected').prop('disabled', true );
                    $(this).addClass('processing');
                }
            });
            
            $('#TB_closeWindowButton').click();

            restartPollBackgroundTimer();
            maybe_remove_done_bulk_container();

            //lets load temp notif data
            if( $('.loading-estimate-time-container-user-' + WTAI_OBJ.current_user_id ).length <= 0 ){
                //lets load a temp container
                loader_generate_temp_container( post_ids.length, post_ids );
            }

            bulkGenerateOngoing = true;
            bulkGenerateOngoingIDs = post_ids;

            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: data,
                beforeSend: function() {
                    maybe_disable_bulk_actions( '1' );
                    $('#TB_closeWindowButton').click();
                },
                success: function( data ){
                    $('#generate-bulk-btn').removeClass('pre-process-image-done');

                    if( data.access ){
                        if ( data.message ) {
                            if ( data.message == 'expire_token' ){
                                if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0  ){
                                    $('.writetext-table-list-wrapper' ).find('#message').remove();
                                }
                                $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                            } else {
                                if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0  ){
                                    $('.writetext-table-list-wrapper' ).find('#message').remove();
                                }
                                $('<div id="message" class="wta-bulk-generate-error error notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                            }

                            $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html('');
                            $('#loader-estimated-time').hide();
                            maybeReenablePendingBulkIds( [] );
                        } 
                        else {
                            if( window.WTAStreamConnected == false ){
                                if ( typeof data.results.requestId !== 'undefined' ) {
                                    process_bulk_generate( data.results.requestId );
                                } 
                                else if ( post_ids.length == 1 ){
                                    process_bulk_generate( '' );
                                }
                            }
                        }
                    } 
                    else {
                        var message = '<p>'+WTAI_OBJ.access_denied+'</p>';    
                        var class_name = 'error notice wta-bulk-generate-error ';
                        if ( message ){
                            $('<div id="message" class="'+class_name+' is-dismissible">'+message+'</div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        }

                        $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html('');
                        $('#loader-estimated-time').hide();
                        maybeReenablePendingBulkIds( [] );
                    }                      
                }
            }); 
        }
    };
    
    loaderBulkLoaded();

    function loaderBulkLoaded(){
        if( WTAI_OBJ.loadBackgroundJobs == '1' ){
            pollBackgroundJobs();
        }

        if( $('.wta-bulkactions-wrap').length ){
            var disable_bulk_action = $('.wta-bulkactions-wrap').attr('data-disable-bulk-action');
            if( disable_bulk_action == '1' ){
                maybe_disable_bulk_actions( '1' );
            }
        }
    }

    $(document).on('click', '#product-edit-cancel .exit-edit-leave', function(e){
        $('#wpbody-content').removeClass('overlayDiv2');
        $(this).closest('.loader-generate').removeAttr('style');
        if ( $('.writetext-metabox.metabox-update').length > 0 ){
            $('.writetext-metabox.metabox-update').each(function(){
                $(this).removeClass('metabox-update');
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
                    producteditformClose();
                } else {
                    window.location.href = href;
                }
                break;
            case 'prev':
            case 'next':
                if( !href) {
                    var button =  $('.writetext-slide-right-text-wrapper').find('product-pager-wrapper').find('.button-'+type);
                    prev_next_to_button(button);
                } else {
                    window.location.href = href;
                }
                break;
        }

        e.preventDefault();
    });

    $(document).on('click', '#product-edit-cancel .exit-edit-cancel', function(e){
        $('#wpbody-content').removeClass('overlayDiv2');
        $(this).closest('.loader-generate').addClass('command-trigger');
        if ( $(this).closest('.loader-generate').is(':visible') ) {            
            $(this).closest('.loader-generate').removeAttr('style');
        }
        setTimeout(() => {
            $(this).closest('.loader-generate').removeClass('command-trigger');
        }, 300);
        e.preventDefault();
    });

    /*Generate/Cancel popup*/
    $(document).on('click', '.product-generate-proceed', function(e){

        $('#wpbody-content').removeClass('overlayDiv2');
        $(this).closest('.loader-generate').removeAttr('style');
     
        var type = $(this).attr('data-type');
        var submittype = $(this).attr('data-submittype');

        switch( submittype ){
            case 'single':
                $('#product-details-'+type).removeClass('metabox-update');
                $('#product-details-'+type).find('.single-button-text.generate-text').click();
                break;
            case 'bulk':
                $('#postbox-container-2').find('.writetext-metabox').each(
                function(){
                        if ( $(this).find('.postbox-header').find('.checkboxes').is( ':checked' ) && $(this).hasClass('metabox-update') ) {
                            $(this).removeClass('metabox-update');
                        }
                    }
                );
                $('.writetext-slide-right-text-wrapper').find('.page-generate-all').click();
                break;
        }

        e.preventDefault();
    });

    $(document).on('click', '.product-generate-cancel', function(e){
        $('#wpbody-content').removeClass('overlayDiv2');
        $(this).closest('.loader-generate').addClass('command-trigger');
        $(this).closest('.postbox').removeClass('proceed');
        $('.page-generate-all').removeClass('proceed');

        $('.page-generate-all').attr('data-rewrite', '0');
        if ( $(this).closest('.loader-generate').is(':visible') ) {            
            $(this).closest('.loader-generate').removeAttr('style');
        }

        addHighlightKeywords();

        setTimeout(() => {
            $(this).closest('.loader-generate').removeClass('command-trigger');
        }, 300);
        e.preventDefault();
    });

    /*Close History popup*/
    if( $('.btn-close-history').length ) {
        $('.btn-close-history').on('click',function(){
            $('.writetext-slide-right-text-wrapper .history').trigger('click');
            $(this).hide();
        });     
    }

    /*Close History popup*/
    $(document).on('click', '.writetext-slide-right-text-wrapper  .btn-close-keyword', function(){ 
        if( $('.wta-keyword-analysis-popin-right').hasClass('process-ongoing') ){
            return;
        }       

        $('.writetext-slide-right-text-wrapper').removeClass('keyword-open');
        $('body').removeClass('keyword-open'); 
        $('.wta-keyword .wta-keyword-input').removeClass('border');
          
        $('.wta-keyword .error-msg').remove();
    });   


    /*Writetext Status*/
    function getURLParameterValue(parameterName) {
        var urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(parameterName);
    }

    $('#sel_writetext_status > div.select').on('click',function(){
        $(this).siblings('.writetext_status-checkbox-options').toggleClass('open');
    });
    var paramValue = getURLParameterValue('writetext_status');
    var status = $('#sel_writetext_status input[name="writetext_status"]').val();
    if (paramValue ) {
        status = paramValue;
    }
    write_filter_status(status);

    $('#sel_writetext_status input[name="writetext_status"]').on('click',function(){
        var status = $(this).val();
        write_filter_status(status);
    });

    function write_filter_status(status){
        if( status == 'all' || status == 'reviewed' ){
            $('#sel_writetext_status .wta-filter-date input.filter-date').attr('disabled','disabled');
        } else {
            $('#sel_writetext_status .wta-filter-date input.filter-date').removeAttr('disabled');
        }
    }

    $(document).on( 'click', '#postbox-container-2 .checkboxes', function() {
        var dataType = $(this).attr('data-type');

        if( $('#postbox-container-2 .checkboxes').is(':checked') ) {
            $('.page-generate-all').removeClass('disabled');
            $('.page-generate-all').removeClass('generating');
            $('#publishing-action .button-interchange').removeClass('disabled');
        } else {
            $('.page-generate-all').addClass('disabled');
            $('#publishing-action .button-interchange').addClass('disabled');
            $('#postbox-container-2 .checkboxes-all').prop('checked', false);
        }

        //added for image alt text
        if( dataType == 'image_alt_text' ){
            if( $(this).is(':checked') && $(this).closest('.postbox').hasClass('alt-writetext-metabox') ) {
                $('#postbox-container-2 .checkboxes-alt').prop('checked', true);
            } else {
                $('#postbox-container-2 .checkboxes-alt').prop('checked', false);
            }
        }

        handle_save_button_state();
        handle_single_transfer_button_state();
        record_preselected_field_types();
        handle_generate_button_state();
        bulk_transfer_button_behavior();
    });

    //Image alt text checkbox
    $(document).on( 'change', '#postbox-container-2 .checkboxes-alt', function() {
        var checkedCount = $('#postbox-container-2 .checkboxes-alt:checked').length;
        var itemTotalCount = $('#postbox-container-2 .checkboxes-alt').length;

        if( checkedCount == itemTotalCount ){
            $(this).closest('.postbox').find('.checkboxes').prop('checked', true);
        } else {
            $(this).closest('.postbox').find('.checkboxes').prop('checked', false);
        }

        handle_save_button_state();
        handle_single_transfer_button_state();
        bulk_transfer_button_behavior();
        record_preselected_field_types();
        handle_generate_button_state();
    });


    /*Topheadeer reposition in 600px below*/
    var topheader = $('.top-header');
    var topheader_top = 0;

    topheader_post();
    $(window).scroll(function() {
        topheader_post();    
    });

    $(window).resize(function() {
        topheader_post();    
    });

    function popupUnsaved( type ){
        $('#product-edit-cancel').find('.exit-edit-leave').attr('data-type', type);
        if ( ! $('#product-edit-cancel').is(':visible') ) {
            $('#wpbody-content').addClass('overlayDiv2');
            $('#product-edit-cancel').show();
        }
    }
    
    function popupUnsavedGenerate(parentdiv, submittype, type){
        if (  type ) {
            $('#' + parentdiv + ' .product-generate-forced').find('.product-generate-proceed').attr('data-type', type);
        }
        $('#' + parentdiv + ' .product-generate-forced').find('.product-generate-proceed').attr('data-submittype', submittype);
        if ( ! $('#' + parentdiv + ' .product-generate-forced').is(':visible') ) {
            $('#' + parentdiv + ' .product-generate-forced').show();
        }
    }

    function popupUnsavedGenerateAll(parentdiv, submittype, type){
        if (  type ){
            $(parentdiv).find('.product-generate-proceed').attr('data-type', type);
        }
        
        $(parentdiv).find('.product-generate-proceed').attr('data-submittype', submittype);
        if ( ! $(parentdiv).is(':visible') ) {
            $('#wpbody-content').addClass('overlayDiv2');
            $(parentdiv).show();
        }
    }

    function popupGenerateCompleted(status, errorData = []){
        if( $('.writetext-metabox .postbox-header .checkboxes:checked').length > 0 ){        
            if( $('.page-generate-all').hasClass('generating') ){
                $('.page-generate-all').removeClass('generating');
            }

            if( $('.page-generate-all').hasClass('disabled') ){
                $('.page-generate-all').removeClass('disabled');
            }
        }

        $('.wta-generate-cta-radio-wrap').removeClass('generation-ongoing');
        show_ongoing_generation_tooltip( 'hide' );

        //maybe show tooltip for rewrite disabled when ref product is selected
        if( $('#customStyleRefprod').is(':checked') ){
            setTimeout(function() {
                toggleRewriteDisabledTooltipState( WTAI_OBJ.tooltipDisableRewriteMessage1, 1 );
            }, 300);
        }

        var all_errors_shown = false;
        var last_error = '';
        if( errorData.length > 0 && $('.writetext-metabox .checkboxes:checked').length && errorData.length == $('.writetext-metabox .checkboxes:checked').length ){
            
            all_errors_shown = true;
            last_error = errorData[errorData.length - 1].message;

            console.log('All errors showns ' + last_error);
        }

        $('.product-generate-completed-popup').removeClass('has-alt-text-error');
        $('.product-generate-completed-popup .wtai-notif-error-wrap').removeClass('shown');
        $('.product-generate-completed-popup .wtai-notif-error-altimage-fields').removeClass('shown');
        $('.product-generate-completed-popup .wtai-notif-error-wrap .wtai-notif-error-text-fields .wtai-notif-error-text-field' ).removeClass('shown');

        $('.loader-generate #preprocess-image-loader').remove();
        $('#preprocess-image-loader, .preprocess-image-loader').hide();
        if (  status == 'show' ) {
            if( window.altImageIdsError && window.altImageIdsError.length > 0 ){
                errorData.push( { type : 'alt_text', message : '' } );
                
                $('.product-generate-completed-popup').addClass('has-alt-text-error');
                $('.product-generate-completed-popup .wtai-notif-error-altimage-fields').addClass('shown');
            }

            if( errorData.length > 0 ){
                $.each(errorData, 
                    function( index, errorObj ) {
                        $('.product-generate-completed-popup .wtai-notif-error-wrap .wtai-notif-error-text-fields .wtai-notif-error-text-field-' + errorObj.type).addClass('shown');
                    }
                );

                $('.product-generate-completed-popup .wtai-notif-error-wrap').addClass('shown');
            }

            if( $('#loader-estimated-time').is(':visible') ) {
                $('#product-generate-completed-bulk').show();
            } 
            else {
                $('#product-generate-completed').show();
            }

            $('.global-loader').removeClass('is-active');
            $('.ai-logo').removeClass('hide');
       
           bulk_transfer_button_behavior();
           reset_image_alt_local_data();
        } else {
            if( $('#loader-estimated-time').is(':visible') ) {
                $('#product-generate-completed-bulk').hide();
            } else {
                $('#product-generate-completed').hide();
            }
        }

        
    }

    function html_tooltip (gen_label, gen_text, trans_label, trans_text) {
        var html = '<div class="transfer_text tooltiptext"><span class="label">' + gen_label + '</span><p>' + gen_text + '</p></div><div class="generated_text tooltiptext"><span class="label">' + trans_label + '</span><p>' + trans_text + '</p></div>';
        return html;
    }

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

    function prev_next_to_button(button){
        if ( ! button.hasClass('disabled') ) {
            popupGenerateCompleted('hide');

            if( $('.percentage.keyword-density-perc').length ){
                $('.percentage.keyword-density-perc').html( '&mdash;' );
                $('.percentage.semantic-keyword-density-perc').html( '&mdash;' );
            }
            
            if( queueGenerateTimer ){
                clearTimeout(queueGenerateTimer);
            }

            if( completeWriting ){
                clearInterval(completeWriting);
            }

            if( $('.global-loader').hasClass('is-active') ){
                $('.global-loader').removeClass('is-active');
            }

            if( $('.ai-logo').hasClass('hide') ){
                $('.ai-logo').removeClass('hide');
            }

            window.wtaStreamData = [];
            window.wtaStreamQueueData = [];
            window.wtaStreamQueueProcessing = false;

            // Reset stream data for keyword analysis
            window.keywordIdeasStartAnalysis = false;
            window.keywordIdeasQueueRequestId = '';
            window.keywordIdeasSource = 'all';
            window.keywordIdeasSourceType = 'all';

            //reset generate and transfer status
            $('.wta-generated-status-label').text('');
            $('.wta-transferred-status-label').hide();

            //reset text field states
            $('#postbox-container-2').find('.writetext-metabox .postbox-header .checkboxes').removeClass('disabled');
            $('#postbox-container-2').find('.writetext-metabox .postbox-header .checkboxes').prop('disabled', false);
            $('#postbox-container-2').find('.writetext-metabox').removeClass('disabled_click');
            $('#postbox-container-2').find('.writetext-metabox').removeClass('wta_bulk_process');
            $('#postbox-container-2').find('.writetext-metabox').removeClass('wta_bulk_complete');
            $('#postbox-container-2').find('.writetext-metabox').addClass('loading_metabox');

            $('.page-generate-all').removeClass('disabled');
            $('.generate-wrapper .toggle').removeClass('disabled');

            //disable the save button
            $('#save-action .bulk-button-text').addClass('disabled');

            button.parent().addClass('pageprocessing');
            $('.global-loader').addClass('is-active');
            $('.ai-logo').addClass('hide');
            $('.product-pager-wrapper .button').addClass('disabled');
            $('.keyword-analysis').addClass('disabled');
            $('.keywords-highlight').addClass('disabled');

            $('.wp-list-table').attr('data-doing-prev-next', '1');

            $('.page-generate-all').attr('data-rewrite', '0');
            $('.generate-wrapper .toggle-wrapper').removeClass('open');

            $('.wp-filter .product-tonestyles-container .product-styles-wrap input[type="radio"]').removeClass('warning');
            $('.wp-filter .product-tonestyles-container .product-tones-wrap input[type="checkbox"]').removeClass('warning');
            $('.tone_and_style_form_wrapper .tone_and_styles_select').find('.button-label').removeClass('warning');

            //review check reset
            $('.wta-review-check').prop('disabled', true );
            $('.wta-review-check').closest('.review-wrapper').addClass('wta-review-wrapper-disabled');

            // handling for extension reviews view
            $('.wta-status-postheader .wta-status-label.rewrite .wta-extension-review-comment-form').html( '' );
            $('.wta-status-postheader .wta-status-label.rewrite .wta-extension-review-label').html( '' );
            $('.wta-status-postheader .wta-status-label.rewrite').addClass('hidden');
            $('.postbox.writetext-metabox .postbox-header').removeClass('has-status');
            $('.postbox.writetext-metabox .postbox-header').removeClass('one');
            $('.postbox.writetext-metabox .postbox-header').removeClass('two');
            
            //remove product images content
            $('.wta-product-attr-image-wrap').html( '' );
            $('.wta-product-alt-images-main-wrap').html( '' );

            //alt image id states
            $('.wta-image-alt-metabox').removeClass('wta_bulk_complete');
            $('.alt-writetext-metabox .postbox-header .checkboxes').prop('disabled', false);
            $('.alt-writetext-metabox').removeClass('disabled_click');

            //maybe disable generate buttons
            maybeDisableBulkButtons();

            handle_single_bulk_buttons( 'enable' );
            
            var prod_ids  = $('.wp-list-table').attr('data-ids');

            if ( prod_ids ){
                if( $.isNumeric( prod_ids ) ){
                    var reindex_prod = [];
                    reindex_prod.push(prod_ids);
                    prod_ids = reindex_prod;
                } else {
                    var prod_ids = prod_ids.split(',');   
                }

                var bulkIds = $('.wp-list-table').attr('data-bulk-ids').split(',');

                if ( bulkIds.length > 0 ){
                    $.each(  bulkIds, function(index, pending_product_id ){
                        var index = $.inArray(pending_product_id, prod_ids);    
                        if (index > -1) { 
                            prod_ids.splice(index, 1); 
                        }
                    });
                }

                var active_prod_id = $('#edit_post_id').attr('value');
                var type = '';
                if ( button.hasClass('button-prev')){
                    type = 'prev';
                } else {
                    type = 'next';
                }
                var index = $.inArray(active_prod_id, prod_ids);
                if ( type == 'prev' && index == 0 ) {
                    return false;
                } else if ( type == 'next' && prod_ids.length == parseInt(parseInt(index) + 1) ) {
                    return false;
                } 

                var active_index = 0;
                if (  type == 'prev' ) {
                    active_index = index - 1;
                } else {
                    active_index = index + 1;
                }
                var product_id_now = prod_ids[active_index];
                
                $('#normal-sortables').find('.writetext-metabox').addClass('loading_metabox');
                $('#postbox-container-2').find('.writetext-metabox').addClass('loading_metabox');
                $('#postbox-container-2').find('.writetext-metabox').addClass('disabled_click');
                $('.writetext-slide-right-text-wrapper').find('.close').addClass('pending');
                $('.writetext-slide-right-text-wrapper').find('.history').addClass('pending');
                var html = '';
                for (var i = 0; i < WTAI_OBJ.option_choices; i++) {
                    html = html+'<div class="selection dontselect"><span class="text-wrapper"><p></p></span></div>';
                }
                $('.writetext-metabox').find('.columns-1').addClass(html);
                               
                bulk_transfer_button_behavior();
                reset_elements_prev_next();

                var wtai_nonce = get_product_edit_nonce();
                
                $.ajax({
                    type: 'POST',
                    dataType: 'JSON',
                    url: WTAI_OBJ.ajax_url,
                    data: {
                        action: 'wtai_product_data',
                        product_id: product_id_now,
                        wtai_nonce : wtai_nonce,
                    },
                    beforeSend: function() {
                        $('.header-title .post_title').css('visibility','hidden');
                        $('.header-title .product_sku').css('visibility','hidden');
                        $('#woocommerce-product-attributes .postbox-content ul li input').css('visibility','hidden');
                        $('#woocommerce-product-attributes .postbox-content ul li label').css('visibility','hidden');
                        $('#woocommerce-product-attributes .postbox-content ul li .otherproddetails-container').css('visibility','hidden');

                        $('.col-right-wrapper.semantic-keywords-wrapper .semantic-keywords-wrapper-list-wrapper').css('visibility', 'hidden');
                        $('.col-right-wrapper.semantic-keywords-wrapper .semantic-keywords-wrapper-list-wrapper').css('height', '44px');
                        $('.semantic-keywords-wrapper-list .product-title-semantic-list').css('visibility', 'hidden');
                        $('.data-semantic-keywords-wrapper-list-wrapper.post-data .semantic-keywords-wrapper-list').css('visibility', 'hidden');
                    },
                    success: function(res){
                        if ( res.message != '1' && res.message ){
                            if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                $('.writetext-edit-product-line' ).find('#message').remove();
                            }
        
                            //display general error message during generation
                            $('<div id="message" class="wta-nonce-error error notice is-dismissible"><p>'+res.message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        }
                        else{
                            $('.data-semantic-keywords-wrapper-list-wrapper').html('');
                            $('.post-data-json').each(function(){
                                var postfield = $(this).data('postfield');
                                var elementobject = $(this);
                                switch( postfield ){
                                    case 'post_title':
                                        $('.header-title .post_title').css('visibility','visible');
                                        elementobject.html(  res.result[postfield]  );
                                        break;
                                    case 'product_sku':
                                        $('.header-title .product_sku').css('visibility','visible');
                                        elementobject.html(  res.result[postfield]  );
                                        break;
                                    case 'product_short_title':
                                        elementobject.val(  res.result[postfield]  );
                                        break;
                                    case 'post_permalink':
                                        elementobject.attr( 'href', res.result[postfield] );
                                        elementobject.html( res.result[postfield] );
                                        break;
                                    case 'post_id':
                                        elementobject.attr( 'value', product_id_now );
                                        break;
                                    default:
                                        elementobject.html( res.result[postfield] );
                                        break;
                                }
                            });

                            $('#woocommerce-product-attributes .postbox-content ul li input').css('visibility','visible');
                            $('#woocommerce-product-attributes .postbox-content ul li label').css('visibility','visible');
                            $('#woocommerce-product-attributes .postbox-content ul li .otherproddetails-container').css('visibility','visible');

                            $('.col-right-wrapper.semantic-keywords-wrapper .semantic-keywords-wrapper-list-wrapper').css('visibility', 'visible');
                            $('.col-right-wrapper.semantic-keywords-wrapper .semantic-keywords-wrapper-list-wrapper').css('height', 'auto');
                            $('.semantic-keywords-wrapper-list .product-title-semantic-list').css('visibility', 'visible');
                            $('.data-semantic-keywords-wrapper-list-wrapper.post-data .semantic-keywords-wrapper-list').css('visibility', 'visible');
                            
                            productSingleDataResponse( res );
                            getKeywordOverallDensity();

                            $('.writetext-slide-right-text-wrapper').removeClass('overlay');
                        
                            $('body').removeClass('history-open'); 
                        }
                    }
                });

                getDataPerProductBlockInit( product_id_now, 1 );
            }
        }
    }

    function fetchPrevPageIds(){
        var maxPage = parseInt( $('#wtaNextPrevMaxPageNumber').val() );
        var currentPage = parseInt( $('#wtaPrevCurrentPageNumber').val() );
        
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

                    $('.product-pager-wrapper .button-prev').removeClass('disabled');
                    $('.product-pager-wrapper .button').parent().removeClass('pageprocessing');

                    $('#wtaPrevCurrentPageNumber').val( prevPage );
                }
            });
        }
    }

    function fetchNextPageIds(){
        var maxPage = parseInt( $('#wtaNextPrevMaxPageNumber').val() );
        var currentPage = parseInt( $('#wtaNextPageNumber').val() );
        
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

                    $('.product-pager-wrapper .button-next').removeClass('disabled');
                    $('.product-pager-wrapper .button').parent().removeClass('pageprocessing');

                    $('#wtaNextPageNumber').val( nextPage );
                }
            });
        }
    }

    function reset_edit_form(){
        if( queueGenerateTimer ){
            clearTimeout(queueGenerateTimer);
        }

        window.wtaStreamData = [];
        window.wtaStreamQueueData = [];
        window.wtaStreamQueueProcessing = false;

        popupGenerateCompleted('hide');
        if( !$('#keywords-list').hasClass('closed') ) {
            $('#keywords-list').addClass('closed');
        }

        $('.generate-wrapper .toggle-wrapper').removeClass('open');

        $('#normal-sortables').find('.writetext-metabox').addClass('loading_metabox');
        $('#postbox-container-2').find('.writetext-metabox').addClass('loading_metabox');
        $('#postbox-container-2').find('.writetext-metabox').addClass('disabled_click');
        $('.writetext-slide-right-text-wrapper').find('.close').addClass('pending');
        $('.writetext-slide-right-text-wrapper').find('.history').addClass('pending');

        var html = '';
        for (var i = 0; i < WTAI_OBJ.option_choices; i++) {
            html = html+'<div class="selection dontselect"><span class="text-wrapper"><p></p></span></div>';
        }
        $('.writetext-metabox').find('.columns-1').addClass(html);
                        
        bulk_transfer_button_behavior();
        reset_elements_prev_next();

        $('.data-semantic-keywords-wrapper-list-wrapper').html('');

        $( '.writetext-slide-right-text-wrapper' ).scrollTop( 0 );
    }

    function producteditformClose(){
        reset_edit_form();

        lastGenerationTypeSelected = null;

        $('.wta-hide-step-cb-wrap').hide();
        $('.wta-hide-step-separator').hide();

        var tooltipElements = $('.tooltip_hover.tooltipstered');
        if( $('#comparison').is(':checked') ) {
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
        $('#wpwrap').find('.wp_editor_setup').each(function(){
            var id = $(this).attr('id');            
            
            var editor = tinymce.get(id);    
            if( editor ){
                editor.setContent( '' );
            }  

            $(this).closest('.writetext-metabox').addClass('loading_metabox');

            wp.editor.remove(id);
        }); 

        $('#wpwrap').find('.wp_editor_setup_cloned').each(function(){
            var id = $(this).attr('id');     
            var clonedEditor = tinymce.get(id);    
            if( clonedEditor ){
                clonedEditor.setContent( '' );
            }   

            wp.editor.remove(id);
        }); 

        $('#wpwrap').find('.wp_editor_setup_others').each(function(){
            var id = $(this).attr('id');            
            
            var editor = tinymce.get(id);    
            if( editor ){
                editor.setContent( '' );
            }  

            $(this).closest('.writetext-metabox').addClass('loading_metabox');

            wp.editor.remove(id);
        }); 
        $('#wpwrap').find('.wp_editor_setup_others_cloned').each(function(){
            var id = $(this).attr('id');          
            var clonedEditor = tinymce.get(id);    
            if( clonedEditor ){
                clonedEditor.setContent( '' );
            }

            wp.editor.remove(id);
        }); 
       
        $('body').removeClass('history-open');
        $('body').removeClass('open-single-slider');
        
        $('.global-loader').removeClass('is-active');
        $('.ai-logo').addClass('hide');
        
        bulk_popup_position('grid');

        $('.page-generate-all').attr('data-rewrite', '0');
        $('.generate-wrapper .toggle-wrapper').removeClass('open');

        $('#wpwrap').removeClass('loader');
        $('#wpwrap').addClass('close');

        $('.writetext-slide-right-text-wrapper').remove();

        $('#wpwrap')
        .find('#wpbody-content')
        .append(productEditFormHtml);

        load_generate_filter_tooltip();
        initializeToolTipForGenerateFilter();

        //disable save button
        $('#save-action .bulk-button-text').addClass('disabled');

        //rest keyword analysis view counter to 0
        updateKeywordAnaysisViewCount( true );

        load_tiny_mce();

        if ( $('.wta-history').find('.calendarfield').find('.history-date').length > 0 ){
            $('.wta-history').find('.calendarfield').find('.history-date').datepicker(date_picker_params);
        }

        popupGenerateCompleted('hide');

        $('.cwe-action-button.edit').removeClass('disabled_on_edit_button');
        $('.cwe-action-title').removeClass('disabled_on_edit_button');

        $('.wta-job-list-wrapper').removeClass('hidden');
        $('.single-loading-header-details').addClass('hidden');
        $('.ai-logo').addClass('hide');

        setTimeout(function() {
            //$('.writetext-slide-right-text-wrapper').remove();
            $('#wpwrap').removeClass('close');
            $('#wpwrap').removeClass('overlay');
        }, 500);

        //reset list nextpage number
        $('#wtaPrevCurrentPageNumber').val( $('#current-page-selector').val() );
        $('#wtaNextPageNumber').val( $('#current-page-selector').val() );     
    }

    function process_bulk_generate( bulkRequestID = '', from_stream = 0 ){
        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        var date        = new Date();
        var timedate    = date.toLocaleString();
        var offset      = date.getTimezoneOffset();     
        
        if( bulkGenerateAJAX != null ){
            if( from_stream == 0 ){
                bulkGenerateAJAX.abort();
            }
        }

        var wtai_nonce = get_product_bulk_nonce();
        
        bulkGenerateAJAX = $.ajax({
            type: 'GET',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_generate_bulk_progress',
                browsertime: offset,
                timedate: timedate,
                trim_text: 15,
                bulkRequestID: bulkRequestID,
                show_hidden: show_hidden,
                wtai_nonce: wtai_nonce,
            },
            success: function(data) {
                if ( data.message ) {
                    if ( data.message == 'expire_token' ){
                        if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0  ){
                            $('.writetext-table-list-wrapper' ).find('#message').remove();
                        }
                        $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                    } else {
                        if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0  ){
                            $('.writetext-table-list-wrapper' ).find('#message').remove();
                        }
                        $('<div id="message" class="wta-bulk-generate-error error notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                    }

                    $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html('');
                    $('#loader-estimated-time').hide();
                    maybeReenablePendingBulkIds( [] );
                } 
                else{                
                    if( data.available_credit_label != '' ){
                        $('.wta-credit-available-wrap .wta-credit-available').html( data.available_credit_label );
                    }

                    //display loader progress bars here
                    if( data.html ){                    
                        displayLoaderNotif( data.html, data.jobs_user_ids, data.job_loader_data, data.has_error );

                        //display generated texts
                        if ( data.generated_texts ){
                            $.each( data.generated_texts, function( post_id, post_fields ){
                                $.each(post_fields, function( post_field, post_values ) {
                                    var table_row_object = $('#wta_table_list_'+post_id);
                                    if ( post_field == 'generate_date' || post_field == 'transfer_date' ){
                                        table_row_object.find('.wta_'+post_field).html(post_values);

                                    }
                                    else {
                                        //console.log("trim: " + post_values['trim']);
                                        //console.log("full: " + post_values['text']);
                                        
                                        table_row_object.find('.wta_'+post_field).html(post_values['trim']);
                                        table_row_object.find('.wta_'+post_field).attr('data-text', post_values['text']);

                                        if( post_values['trim'] != post_values['text'] ){
                                            if( $('.wta-show-comparison #comparison').is(':checked') ){
                                                if( table_row_object.find('.wta_'+post_field).hasClass( 'tooltip_hover' ) == false ){
                                                    table_row_object.find('.wta_'+post_field).addClass('tooltip_hover');

                                                    table_row_object.find('.wta_'+post_field).tooltipster(tooltipster_var);
                                                }
                                            }
                                        }

                                        table_row_object.find('.transfer_'+post_field).find('.transfer_feature').removeClass('hidden');
                                        table_row_object.find('.transfer_'+post_field).find('.transfer_feature').prop('disabled', false);
                                    }     
                                });                                  
                            });
                        }

                        if( does_user_have_ongoing_jobs() == false ){
                            bulkGenerateOneOngoing = false;
                            bulkGenerateOneOngoingID = 0;
                            bulkGenerateOngoing = false;
                            bulkGenerateOngoingIDs = [];

                            reset_bulk_options( data.default_style, data.default_tones, data.default_audiences, data.default_product_attributes, data.default_desc_min, data.default_desc_max, data.default_excerpt_min, data.default_excerpt_max );

                            var is_premium = data.is_premium;
                            handle_single_product_edit_state( is_premium );
                            handle_density_premium_state( is_premium );

                            reset_image_bulk_alt_local_data();

                            $('.global-loader').removeClass('is-active');
                            $('.ai-logo').removeClass('hide');
                        }

                        maybeReenablePendingBulkIds( data.all_pending_ids );

                        //lets fallback to default implementation if not connected
                        if( window.WTAStreamConnected == false ){
                            bulkGenerateTimer = setTimeout( process_bulk_generate, 3000, bulkRequestID );
                        }
                    }
                    else{
                        if( bulkGenerateOneOngoing == false ){
                            $('#the-list tr.processing').removeClass('processing');
                            $('#the-list .cwe-selected').prop('disabled', false);
                            $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html('');
                            maybeReenablePendingBulkIds( [] );
                            shouldHideGenerateLoader();
                        }
                    }       
                    
                    if( $('.wtai-list-table .cwe-selected:checked').length <= 0 ){
                        $('.wtai-list-table .column-cb.check-column input[type="checkbox"]').prop('checked', false);
                    }
                }

                bulkGenerateAJAX = null;//clear ajax object
            }
        });

        // Add the request to the array
        ajaxBulkRequests.push( bulkGenerateAJAX );
    }

    function does_user_have_ongoing_jobs(){
        var userHasOngoingJobs = false;
        var currentUserId = WTAI_OBJ.current_user_id;
        if( $( '.loading-estimate-time-container-user-' + currentUserId + '.ongoing' ).length > 0 ){
            userHasOngoingJobs = true;
        }

        return userHasOngoingJobs;
    }

    function maybe_remove_done_bulk_container(){
        var currentUserId = WTAI_OBJ.current_user_id;

        if( $('#loader-estimated-time .bulk-popup-wrapper .loading-estimate-time-container-user-' + currentUserId + ' .bulk-generate-submit').length ){
            $('#loader-estimated-time .bulk-popup-wrapper .loading-estimate-time-container-user-' + currentUserId + ' .bulk-generate-submit').each(function(){
                $(this).closest('.loading-estimate-time-container').remove();

                var requestID = $(this).attr('data-request-id');
                okBulkGenerateOK( requestID );
            });
        }

        if( $('#loader-estimated-time .bulk-popup-wrapper .loading-estimate-time-container-user-' + currentUserId + ' .action-bulk-transfer').length ){
            $('#loader-estimated-time .bulk-popup-wrapper .loading-estimate-time-container-user-' + currentUserId + ' .action-bulk-transfer').each(function(){
                $(this).closest('.loading-estimate-time-container').remove();
            });            
        }
    }
    
    function process_queue_generate( requestID, product_id, type, bulk = 0 ){
        if( $('.global-loader').hasClass('is-active') == false ){
            $('.global-loader').addClass('is-active');   
        }
        if( $('.ai-logo').hasClass('hide') == false ){
            $('.ai-logo').addClass('hide');   
        }
        var date        = new Date();
        var timedate    = date.toLocaleString();
        var offset      = date.getTimezoneOffset();     
        var wtai_nonce  = get_product_bulk_nonce();  
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_generate_queue_progress',
                browsertime: offset,
                timedate: timedate,
                trim_text: 15,
                requestID: requestID,
                wtai_nonce: wtai_nonce,
            },
            success: function(data) {
                var setToFinished = false;

                var queuedIds = data.queuedIds;
                if( queuedIds !== undefined && queuedIds.includes( product_id ) ){                
                    if( data.error == '1' ){
                        //meaning queue id is already gone
                        if( data.http_header == '404' ){
                            setToFinished = true;
                        }
                        else{
                            setToFinished = true;

                            //maybe fallback error
                            $('.global-loader').removeClass('is-active');
                            $('.ai-logo').addClass('hide');   
                        }
                    }
                    else{
                        if( data.completed == '1' ){
                            setToFinished = true;
                        }
                        else{
                            queueGenerateTimer = setTimeout( process_queue_generate, 5000, requestID, product_id, type, bulk );
                        }
                    }                    
                }
                else{
                    setToFinished = true;
                }

                if( setToFinished ){
                    if( bulk == 1 ){
                        fetchFreshTextFromAPI( product_id, '', true, 1, 1 );

                        $('.global-loader').removeClass('is-active');    
                        $('.ai-logo').removeClass('hide');
                    }
                    else{
                        fetchFreshTextFromAPI( product_id, type, true, 1 );

                        $('.global-loader').removeClass('is-active');    
                        $('.ai-logo').removeClass('hide');

                        var meta_object = $('.writetext-metabox-' + type);
                        
                        meta_object.removeClass('queue-ongoing');

                        meta_object.addClass('queue-done');
                        meta_object.addClass('wta_bulk_process');
                        meta_object.addClass('wta_bulk_complete');

                        meta_object.find('.checkboxes').prop('disabled', false);

                        maybeDisableBulkButtons();
                    }
                }
            }
        });
    }

    $(document).on('wtaSingleGenerateStatusUpdate', function(e, eventInfo){
        e.stopImmediatePropagation();

        var messageEntry = eventInfo.messageEntry;

        var status = messageEntry.encodedMsg.status;
        var recordId = messageEntry.encodedMsg.recordId;
        var doingBulkGenerate = eventInfo.doingBulkGenerate;
        var elemId = eventInfo.elemId;

        if( $('#edit_post_id').length > 0 && 
            recordId ){
            var type = eventInfo.type;
            var post_id = $('#edit_post_id').val();
            
            if( recordId == post_id ){
                if( doingBulkGenerate ){
                    $('#' + elemId).closest('.wta_bulk_process').addClass('wta_bulk_complete');
                    $('#' + elemId).closest('.wta_bulk_process').find('.checkboxes').prop('disabled', false);
                }

                var content = tinymce.get(elemId).getContent();
                if( $(content).find('.typing-cursor').length ){
                    content = content.replace(/\s*<span class="typing-cursor">.*<\/span>/g, '');
                    tinymce.get(elemId).setContent( content );
                }

                updateHiddentext(elemId);

                fetchFreshTextFromAPI( post_id, type, true, 1, 0, 1, 1 );

                maybeDisableBulkButtons();

                //reset streamdata obj
                window.wtaStreamData[type] = [];

                $('.generate-wrapper .toggle').removeClass('disabled');

                if( status == 'Failed' ){
                    singleGenerationErrorFields.push( 
                        {
                            type : type,
                            message : messageEntry.encodedMsg.error
                        } 
                    );

                    $('#' + elemId).closest('.wta_bulk_process').find('.wta-transferred-status-label').hide();
                    $('#' + elemId).closest('.wta_bulk_process').find('.wta-single-transfer-btn').addClass('disabled_button');
                    $('#' + elemId).closest('.wta_bulk_process').find('.wta-single-transfer-btn').removeClass('has-data-to-transfer');
                    $('#' + elemId).closest('.wta_bulk_process').find('.wta-generated-status-label').text(WTAI_OBJ.notGeneratedStatusText);
                }
                else{
                    $('#' + elemId).closest('.wta_bulk_process').find('.wta-generated-status-label').text(WTAI_OBJ.generatedStatusText);
                }
            }
        }   
    });

    $(document).on('wtaBulkGenerateStatusUpdate', function(e, messageEntry){
        e.stopImmediatePropagation();

        var streamId = messageEntry.encodedMsg.id;

        process_bulk_generate( streamId, 1 );
    });

    $(document).on('wtaSingleGenerateImageAltText', function(e, messageEntry){
        e.stopImmediatePropagation();

        var status = messageEntry.encodedMsg.status;
        var recordId = messageEntry.encodedMsg.recordId;

        if( status == 'Completed' ){
            // Lets tag the failed ones as done since this images cannot be generate anyways.
            if( $('.wta-image-alt-metabox.wta-error-upload').length ){
                $('.wta-image-alt-metabox.wta-error-upload').each(function(){
                    var meta_object = $(this);

                    var image_id = meta_object.attr('data-id');

                    var alt_text = meta_object.find('.wp_editor_setup_alt').val();

                    var image_elem_id = meta_object.find('.wp_editor_setup_alt').attr('id');

                    meta_object.find('.wp_editor_setup_alt').prop('disabled', false);
                    meta_object.find('.checkboxes-alt').prop('disabled', false);
                    meta_object.find('.wp_editor_setup_alt').val('');
                    meta_object.find('.wta-typing-cursor-alt-wrap').removeClass('shown');
                    meta_object.find('.wta-single-transfer-btn').addClass('disabled_button');
                    meta_object.find('.wta-alt-transferred-status-label').addClass('hide-not-transferred-label');
                    meta_object.find('.wta-generated-status-label').html( WTAI_OBJ.notGeneratedStatusText );
                    meta_object.find('.wta-generate-disable-overlay-wrap').addClass( 'shown' );
                    meta_object.removeClass('loading');
                    meta_object.addClass('wta_bulk_complete');

                    $('#'+image_elem_id).val(alt_text);

                    updateHiddentextTexarea( image_elem_id );
                    typeCountMessageAltImage( image_id, alt_text );
                });
            }

            fetchFreshImageAltTextFromAPI( recordId, '1' );
        }
    });

    /*Preview Changes*/
    $(document).on('click', '.button-preview', function(e){
        popupGenerateCompleted('hide');

        var href = $('.permalink-wrapper > a').attr('href');
        var delimeter = '?';
        if( href.indexOf('?') > -1 ){
            delimeter = '&';
        }

        var product_url = $('.permalink-wrapper > a').attr('href') + delimeter + 'wtai-preview=true';
        
        window.open(product_url, '_blank');
        e.preventDefault();
    });
    
    function clearEditor(id, type) {
        tinymce.get(id).setContent('<span class="typing-cursor">&nbsp;</span>');
        
        if ( $('#product-details-'+type ).find('.generate-value-wrapper').find('.text-count-details').length > 0 ) {
            $('#product-details-'+type ).find('.generate-value-wrapper').find('.text-count-details').remove();
        }

        var text_html = '';
        switch( type ){
            case 'product_description':
            case 'product_excerpt':
                
                text_html = '<span class="text-count-details"><span class="char-counting"><span class="word-count">'+WTAI_OBJ.words.replace('%words%', 0)+'</span></span>';
                break;
            default:
                
                text_html = '<span class="text-count-details"><span class="char-counting"><span class="char-count">'+WTAI_OBJ.char.replace('%char%', 0)+'</span> | <span class="word-count">'+WTAI_OBJ.words.replace('%words%', 0)+'</span></span></span>';
                break;
        }
        $('#product-details-'+type ).find('.generate-value-wrapper').find('.wta-api-data-'+type).after(text_html);

        //clear highlight
        removeHighlightkeywordsByField( id );
    }

    function typeWriter( id, text, i, speed, type ) {
        var words = text.split( ' ' );
        var cursor = '<span class="typing-cursor">&nbsp;</span>';
        if ( i < words.length) {
            var value = [];
            for (var ctr = 0; ctr < parseInt(i+1); ctr++) {
                var space  = '';
                if ( ctr == words.length ){
                    space  = '';
                } else {
                    space  = ' ';
                }
                value.push(words[ctr]+space);
            }

            var value_join = value.join(' ');

            if ( parseInt(i+1) == words.length ) {
                cursor = '';
                tinymce.get(id).getBody().classList.add('bgdone');
                setTimeout(function() {
                    tinymce.get(id).getBody().classList.remove('bgdone');
                }, 1500);
            }
            var value_join = value.join(' ') + cursor;
            tinymce.get(id).setContent( value_join );
            typeCountMessage(type, tinymce.get(id).getContent({format: 'text'}) );
            updateHiddentext(id);

            var editor = tinymce.get(id);
            editor.contentWindow.scrollTo(0, editor.contentWindow.document.body.scrollHeight);
            i++;
            setTimeout(typeWriter, speed, id, text, i, speed, type );
        } else {
            $('#product-details-'+type).removeClass('disabled_click');
            if ( $('#product-details-'+type).hasClass('metabox-update') ){
                $('#product-details-'+type).removeClass('metabox-update');
            }
            cursor = '';

            addHighlightKeywordsbyFieldOnKeyup(id);

            getKeywordOverallDensity();
        }
    }

    function typeWriterBulk( id, text, i, speed, type ) {
        var words = text.split( ' ' );
        var cursor = '<span class="typing-cursor">&nbsp;</span>';
        if (i < words.length) {
            var value = [];
            for (var ctr = 0; ctr < parseInt(i+1); ctr++) {
                var space  = '';
                if ( ctr == words.length ){
                    space  = '';
                    var cursor = '';
                } else {
                    space  = ' ';
                    
                }
                value.push(words[ctr]+space);
            }
            if ( parseInt(i+1) == words.length ) {
                cursor = '';
                tinymce.get(id).getBody().classList.add('bgdone');
                setTimeout(function() {
                    tinymce.get(id).getBody().classList.remove('bgdone');
                }, 500);
            }
            var value_join = value.join(' ') + cursor;
            tinymce.get(id).setContent( value_join );
            typeCountMessage( type, tinymce.get(id).getContent({format: 'text'}) );

            updateHiddentext(id);
            
            var editor = tinymce.get(id);
            editor.contentWindow.scrollTo(0, editor.contentWindow.document.body.scrollHeight);
            i++;
            if ( $('.wta_bulk_process:not(.wta_bulk_writing)').length == 0 ){
                speed = 50;
            }
            setTimeout(typeWriterBulk, speed, id, text, i, speed, type );
            
        } else if ( ! $('#product-details-'+type).hasClass('wta_bulk_complete') ){
            $('#product-details-'+type).removeClass('metabox-update');
            $('#product-details-'+type).removeClass('disabled_click');
            $('#product-details-'+type).addClass('wta_bulk_complete');

            getKeywordOverallDensity();
        }
    }

    function typeWriterBulkImageAlt( id, text, i, speed, type ) {
        var words = text.split( ' ' );
        var cursor = '|';
        if (i < words.length) {
            var value = [];
            for (var ctr = 0; ctr < parseInt(i+1); ctr++) {
                var space  = '';
                if ( ctr == words.length ){
                    space  = '';
                    var cursor = '';
                } else {
                    space  = ' ';
                    
                }
                value.push(words[ctr]+space);
            }
            
            var value_join = value.join(' ') + cursor;

            $('#'+id).val(value_join);

            // TODO: add count message
            //typeCountMessage( type, tinymce.get(id).getContent({format: 'text'}) );
            //updateHiddentext(id);
            
            // TODO: Scroll to top after generation
            //var editor = tinymce.get(id);
            //editor.contentWindow.scrollTo(0, editor.contentWindow.document.body.scrollHeight);
            
            i++;
            
            setTimeout(typeWriterBulkImageAlt, speed, id, text, i, speed, type );
        }
    }

    function typeCountMessageAltImage( image_id, text ){
        var type = 'image_alt_text';
        var words_count = getWordsArray( text );

        var textLength = 0;
        if( words_count.length > 0 ){
            textLength = text.length;
        }

        var parent_elem = '.wta-image-alt-metabox-' + image_id;

        if ( textLength > WTAI_OBJ.text_limit[type] )  {
            $(parent_elem).find('.generate-value-wrapper').find('.text-count-details').addClass('over_limit');
        } else {
            $(parent_elem).find('.generate-value-wrapper').find('.text-count-details').removeClass('over_limit');
        }

        $(parent_elem).find('.generate-value-wrapper').find('.char-count').html( WTAI_OBJ.char.replace('%char%',  textLength+'/'+WTAI_OBJ.text_limit[type] ) );
        $(parent_elem).find('.generate-value-wrapper').find('.char-count').attr( 'data-count', textLength ); 

        $(parent_elem).find('.generate-value-wrapper').find('.word-count').html(WTAI_OBJ.words.replace('%words%', words_count.length ) );
        $(parent_elem).find('.generate-value-wrapper').find('.word-count').attr( 'data-count', words_count.length );        
    }
    function typeCountMessage(type, text ){
        if( type == 'alt_image' ){
            return;
        }

        var words_count = getWordsArray( text );

        var textLength = 0;
        if( words_count.length > 0 ){
            textLength = text.length;
        }

        switch( type ){
            case 'product_description':
            case 'product_excerpt':
                break;
            default:
                if ( textLength > WTAI_OBJ.text_limit[type] )  {
                    $('#product-details-'+type).find('.generate-value-wrapper').find('.text-count-details').addClass('over_limit');
                } else {
                    $('#product-details-'+type).find('.generate-value-wrapper').find('.text-count-details').removeClass('over_limit');
                }

                $('#product-details-'+type).find('.generate-value-wrapper').find('.char-count').html( WTAI_OBJ.char.replace('%char%',  textLength+'/'+WTAI_OBJ.text_limit[type] ) );
                $('#product-details-'+type).find('.generate-value-wrapper').find('.char-count').attr( 'data-count', textLength ); 
                break;
        }

        $('#product-details-'+type).find('.generate-value-wrapper').find('.word-count').html(WTAI_OBJ.words.replace('%words%', words_count.length ) );
        $('#product-details-'+type).find('.generate-value-wrapper').find('.word-count').attr( 'data-count', words_count.length );        

        display_reference_product_count();
    }

    function putGridAutomatic( product_id, type, text, trim, not_generate ){
        if ( $('#wta_table_list_'+product_id).length > 0 ) {
            var prefix = '';
            if ( not_generate ){
                prefix = '';
            } else {
                prefix = 'wta_';
            }
            $('#wta_table_list_'+product_id).find('.'+prefix+type).html(trim);
            $('#wta_table_list_'+product_id).find('.'+prefix+type).attr('data-text',text);

            if ( $('#wta_table_list_'+product_id).find('.transfer_'+type).find('.transfer_feature').hasClass('disabled_button') ) {
                $('#wta_table_list_'+product_id).find('.transfer_'+type).find('.transfer_feature').removeClass('disabled_button');
                $('#wta_table_list_'+product_id).find('.transfer_'+type).find('.transfer_feature').removeClass('enabled_button');
            }   
        }
    }

    window.getLinkPreview = function() {
        var product_url = $('.permalink-wrapper > a').attr('href');
        window.open(product_url, '_blank');
    };

    function removeLastPipe(str) {
        if (str.endsWith('|')) {
            return str.slice(0, str.lastIndexOf('|'));
        }
        return str;
    }

    function checkChanges( checkType ) {
        var number_of_changes_unsave = 0;
        $('#postbox-container-2').find('.writetext-metabox').each(
            function(){
                var parentdiv =  $(this);
                var source_newvalue = parentdiv.find('.data-newtext').html();
                var source_newvalue_stripped = removeLastPipe( parentdiv.find('.data-newtext').text() );
                var source_origvalue = parentdiv.find('.data-origtext').html();

                var addChange = true;

                /*if ( checkType == 'generate' ) {
                    if( parentdiv.find('.postbox-header').find('.checkboxes').is( ':checked' ) ){
                    }
                    else{
                        addChange = false;
                    }
                }*/
               
                if( addChange ){
                    if ( source_origvalue === source_newvalue ) {
                    } else {
                        if( source_newvalue_stripped != '' ){
                            number_of_changes_unsave++;
                        }
                    }
                }
            }
        );

        // Check if there are unsaved changes in alt images
        if( $('.wta-product-alt-images-main-wrap .wta-image-alt-metabox .checkboxes-alt').length ){
            $('.wta-product-alt-images-main-wrap .wta-image-alt-metabox').each(
                function(){
                    var parentdiv =  $(this);
                    var source_newvalue = parentdiv.find('.data-newtext').html();
                    var source_newvalue_stripped = removeLastPipe( parentdiv.find('.data-newtext').html() );
                    var source_origvalue = parentdiv.find('.data-origtext').html();
    
                    var addChange = true;

                    /*console.log('source_newvalue', source_newvalue);
                    console.log('source_newvalue_stripped', source_newvalue_stripped);
                    console.log('source_origvalue', source_origvalue);*/
                       
                    if( addChange ){
                        if ( source_origvalue === source_newvalue ) {
                        } else {
                            if( source_newvalue_stripped != '' ){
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
        //var content = wp.editor.getContent(id); // Visual tab is active;
        var content = tinymce.get(id).getContent( { format: 'raw' } );

        $('#'+id).closest('.postbox').find('.hiddentext').remove();
        $('#'+id).closest('.postbox').append('<div class="hiddentext" style="display:none;"><div class="data-newtext" style="display:none;">' + content + '|</div><div class="data-origtext" style="display:none;">' + content + '|</div></div>' );
        
    }

    function updateHiddentextTexarea(id) {
        var content = $('#'+id).val();

        $('#'+id).closest('.wta-image-alt-metabox').find('.hiddentext').remove();
        $('#'+id).closest('.wta-image-alt-metabox').append('<div class="hiddentext" style="display:none;"><div class="data-newtext" style="display:none;">' + content + '|</div><div class="data-origtext" style="display:none;">' + content + '|</div></div>' );
    }

    function updateProductGridGenerateSave(id) {
        var pid = $('#edit_post_id').attr('value');
        var content = wp.editor.getContent(id); // Visual tab is active;

        var content = wp.editor.getContent(id); // Assuming you have the correct ID
        var temporaryElement = document.createElement('div');
        temporaryElement.innerHTML = content;
        var textContent = temporaryElement.textContent || temporaryElement.innerText; // Extract text content without HTML tags
        var words = textContent.split(' '); // Split into individual words
        var first15Words = words.slice(0, 15); // Extract the first 15 words
        var shortenedParagraph = first15Words.join(' ') + '...'; // Join the words back into a shortened paragraph

        var type = id.replace('field-input-','');
        $('#wta_table_list_' + pid).find('.column-wta_' + type).html(shortenedParagraph);
        if( type != 'page_title') {
            $('#wta_table_list_' + pid).find('.column-wta_' + type).attr('data-text',content);
        }
        
    }
    
    function updateProductGridTransfer(type,content) {
        var pid = $('#edit_post_id').attr('value');
        $('#wta_table_list_' + pid).find('.column-' + type).html(content);
        if( type != 'page_title') {
            $('#wta_table_list_' + pid).find('.column-' + type).attr('data-text',content);
        }
    }

    var addKeyWordAJAX = null;

    // UPDATE FOR KEYWORD 1.30.1
    function updateKeywordSinglePage( value , type ) {
        var keyword_used_for_action = value;
        var keyword_action = type;

        $('.target-keywords-list-wrapper').addClass('disabled');
        $('.keyword-analysis').addClass('disabled');
        $('#highlight').addClass('disabled');

        //get other existing keywords
        var existing_keywords = [];
        var k = 0;
        $('.wta-keyword-analysis-options-wrap .target-keywords-list-wrapper .result').each(function(){
            var keyword = $(this).find('.keyword-name').text();
            if( keyword ){
                existing_keywords[k] = keyword;
                k++;
            }
        });

        if( addKeyWordAJAX != null ){
            addKeyWordAJAX.abort();
        }

        var wtai_nonce = get_product_edit_nonce();

        $('.global-loader').addClass('is-active');
        $('.ai-logo').addClass('hide');

        handle_cta_states_for_keyword_analysis( 'disabled' );
        
        addKeyWordAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_keyword_text',
                type: type,
                product_id:  $('#edit_post_id').attr('value'),
                value: value,
                existing_keywords: existing_keywords.join('|'),
                wtai_nonce: wtai_nonce
            },
            success: function(data) {
                if ( data.access == 1 ) {
                    var total_count = 0;
                    var keyword_semantic = '';
                    var keyword_list = '';
                    $('.data-semantic-keywords-wrapper-list-wrapper').html('');
                    $.each(['keyword_input', 'keyword_ideas'], function (index,keyword_type ) { 
                        var count = 0;
                        
                        $.each(data.result[keyword_type], function(index, value ) {
                            if ( value ){
                                count++;
                                total_count++;
                                keyword_list = keyword_list+'<span class="result">'+value['name']+'</span>';
                               
                                //semantic
                                keyword_semantic = keyword_semantic + '<div class="semantic-keywords-wrapper-list">';
                                keyword_semantic = keyword_semantic+'<div class="header-label">'+value['name']+'</div>';
                                keyword_semantic = keyword_semantic+'<div class="semantic-list">';
                                $.each( value['semantic'], function( index, value ) {
                                    var semantic_active = '';
                                    if ( value['active'] ){
                                        semantic_active = 'active';
                                    } else {
                                        semantic_active = '';
                                    }  
                                    
                                    var perSemantic = '(0.00%)';
                                    if( $('.data-semantic-keywords-wrapper-list-wrapper .semantic-keyword').length ){
                                        $('.data-semantic-keywords-wrapper-list-wrapper .semantic-keyword').each(function(){
                                            var semanticKeywordExisting = $(this).find('.keyword-name').text();

                                            if( value['semantic'] == semanticKeywordExisting ){
                                                perSemantic = $(this).find('.per').text();
                                            }
                                        });
                                    }

                                    var sk_tooltip_label = '';
                                    if( semantic_active != 'active' ){
                                        sk_tooltip_label = WTAI_OBJ.maxSemanticKeywordMessage;
                                    }

                                    keyword_semantic =  keyword_semantic+'<span class="semantic-keyword '+semantic_active+'" title="'+sk_tooltip_label+'" ><span class="keyword-name">'+value['name']+'</span> <span class="per">'+perSemantic+'</span></span>';
                                });
                                keyword_semantic = keyword_semantic+'</div>';
                                keyword_semantic = keyword_semantic +'</div>';
                            }
                        });

                        if ( keyword_type == 'keyword_input' ){
                            $('.keyword-count-input-num').html( count );
                        }                        
                    });
                   
                    $('.data-semantic-keywords-wrapper-list-wrapper').html( keyword_semantic );

                    $('.keyword-count-num').html( total_count ); 

                    if ( parseInt(total_count) < WTAI_OBJ.keyword_max ){
                        $('.wta-keyword-input').prop('disabled', false );
                        show_keyword_input_tooltip('hide');
                    } else if ( parseInt(total_count) == WTAI_OBJ.keyword_max ) { 
                        $('.wta-keyword-input').prop('disabled', true );
                        show_keyword_input_tooltip('show');
                    }

                    // Correct button for keyword
                    if( keyword_action == 'remove' ){                    
                        // Lets look for the keyword in other sections and then change the label 
                        // ranked
                        $('.wtai-keyword-table-ranked-keywords tbody tr.wtai-keyword-tr').each(function(){
                            var keyword_name = $(this).find('.col-keyword .wta-column-keyword-name-text').text();

                            if( keyword_name.toLowerCase() == keyword_used_for_action.toLowerCase() ){
                                $(this).find('.keyword-action-button-v2').removeClass('dashicons-minus');
                                $(this).find('.keyword-action-button-v2').addClass('dashicons-plus-alt2');
                                $(this).find('.keyword-action-button-v2').addClass('keyword-action-button-add');
                                $(this).find('.keyword-action-button-v2').attr('data-type', 'add_to_selected');

                                $(this).removeClass('wta-tr-selected');
                            }
                        });

                        // competitor
                        $('.wtai-keyword-table-competitor-keywords tbody tr.wtai-keyword-tr').each(function(){
                            var keyword_name = $(this).find('.col-keyword .wta-column-keyword-name-text').text();
                            
                            if( keyword_name.toLowerCase() == keyword_used_for_action.toLowerCase() ){
                                $(this).find('.keyword-action-button-v2').removeClass('dashicons-minus');
                                $(this).find('.keyword-action-button-v2').addClass('dashicons-plus-alt2');
                                $(this).find('.keyword-action-button-v2').addClass('keyword-action-button-add');
                                $(this).find('.keyword-action-button-v2').attr('data-type', 'add_to_selected');

                                $(this).removeClass('wta-tr-selected');
                            }
                        });

                        // manual
                        $('.wtai-keyword-table-your-keywords tbody tr.wtai-keyword-tr').each(function(){
                            var keyword_name = $(this).find('.col-keyword .wta-column-keyword-name-text').text();

                            if( keyword_name.toLowerCase() == keyword_used_for_action.toLowerCase() ){
                                $(this).find('.keyword-action-button-v2').removeClass('dashicons-minus');
                                $(this).find('.keyword-action-button-v2').addClass('dashicons-plus-alt2');
                                $(this).find('.keyword-action-button-v2').addClass('keyword-action-button-add');
                                $(this).find('.keyword-action-button-v2').attr('data-type', 'add_to_selected');
                                $(this).find('.keyword-action-trash').removeClass('disabled');
                                $(this).find('.keyword-action-trash').removeClass('not-allowed');

                                $(this).removeClass('wta-tr-selected');
                            }
                        });

                        // suggested
                        $('.wtai-keyword-table-suggested-keywords tbody tr.wtai-keyword-tr').each(function(){
                            var keyword_name = $(this).find('.col-keyword .wta-column-keyword-name-text').text();

                            if( keyword_name.toLowerCase() == keyword_used_for_action.toLowerCase() ){
                                $(this).find('.keyword-action-button-v2').removeClass('dashicons-minus');
                                $(this).find('.keyword-action-button-v2').addClass('dashicons-plus-alt2');
                                $(this).find('.keyword-action-button-v2').addClass('keyword-action-button-add');
                                $(this).find('.keyword-action-button-v2').attr('data-type', 'add_to_selected');

                                $(this).removeClass('wta-tr-selected');
                            }
                        });                        
                    }

                    if( $('#wta-analysis-data-available-flag').val() == '1' ){
                        $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                    }  

                    //reload suggested audience
                    reloadSuggestedAudience( 0 );

                    getKeywordOverallDensity();
                } else {
                    if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                        $('.writetext-edit-product-line' ).find('#message').remove();
                    }
                    $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.access_denied+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                }
                

               //for the update keywords only
               $('.target-keywords-list-wrapper').removeClass('disabled');

               $('#highlight').removeClass('disabled');
               $('.global-loader').removeClass('is-active');
               $('.ai-logo').removeClass('hide');
               maybeDisableKeywordInput();
               updateKeywordCount();
               handle_cta_states_for_keyword_analysis( 'enable' );

               show_keyword_actions_tooltip();

               //set semantic active count
               setSemanticActiveCount();

               addKeyWordAJAX = null;

               if( $('.wta-keyword-analysis-content-wrap.selected-keywords .wtai-keyword-table-parent-wrap').find('tbody.wtai-keyword-tbody').find('tr.wtai-keyword-tr').length <= 0 ){
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-empty-label').removeClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-api-data').addClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                }
            }            
        });
    }

    function updateKeywordSinglePageDrawer( value ) {
        if( value == '-' || value == '*' || value == '#' || value == '$' || value == '@' || value == '.' ){
            return;
        }

        var maxKeyword = $('.wta-keyword-filter-wrapper #maxnum_keywords').val();
        var keywordNum = $('.wtai-keyword-table-your-keywords tbody tr').length;

        if ( parseInt( keywordNum ) < parseInt( maxKeyword ) ) {
            $('.wta-keyword').find('.wta-keyword-input').prop('disabled', false);
            show_keyword_input_tooltip('hide');

            value = value.toLowerCase(); // keywords should always be lowercase.

            var isDuplicate = false;
            var divAlert = '';
            $('.wtai-keyword-table-your-keywords tbody tr').each(function() {
                if ( $(this).find('td.col-keyword .wta-column-keyword-name-text').text().toLowerCase().trim() === value.toLowerCase().trim() ) {
                    isDuplicate = true;
                    divAlert = '<div class="error-msg"><div>' + WTAI_OBJ.keyword_exist_msg + '<span class="btn-close-error-msge"></span></div></div>';

                    if( !$('.wta-keyword .error-msg').length ) {
                        $(divAlert).appendTo('.wta-keyword');
                    } else {
                        $('.wta-keyword .error-msg').remove();
                        $(divAlert).appendTo('.wta-keyword');
                        $('.wta-keyword .error-msg').fadeIn();
                    }

                    return false; 
                }
            });

            var product_name = $('#writetext-edit-product-line-form .post_title').text();
            var product_name_short = $('#writetext-edit-product-line-form .product_short_title').val();

            if( value.toLowerCase().trim() == product_name.toLowerCase().trim() || value.toLowerCase().trim() == product_name_short.toLowerCase().trim() ){
                isDuplicate = true;

                divAlert = '<div class="error-msg"><div>' + WTAI_OBJ.productNameNotAllowedMsg + '<span class="btn-close-error-msge"></span></div></div>';

                if( !$('.wta-keyword .error-msg').length ) {
                    $(divAlert).appendTo('.wta-keyword');
                } else {
                    $('.wta-keyword .error-msg').remove();
                    $(divAlert).appendTo('.wta-keyword');
                    $('.wta-keyword .error-msg').fadeIn();
                }

                return false; 
            }
           
            if (!isDuplicate) {
                //appends the keyword name on the list
                //$('.wta-keyword-selection .target-keywords-list-wrapper').append('<span class="result new"><span class="keyword-name">'+value+'</span> <span class="per">(0.00%)</span></span>');
                
                var keyword_input_table = '';
                var keyword_input_table_tbody = $('.wtai-keyword-table-your-keywords tbody');
                keyword_input_table = '<tr class="wta-has-data wtai-keyword-tr" >';
                    keyword_input_table += "<td class='col-trash' ><a href='#' class='keyword-action-trash' data-tooltip-disabled='"+WTAI_OBJ.keywordTrashDisabledTooltip+"' data-tooltip='"+WTAI_OBJ.keywordTrashTooltip+"' >&nbsp;</a></td>";
                    keyword_input_table += '<td class="col-keyword"><span class="wta-column-keyword-name-text">'+value+'</span></td>';
                    keyword_input_table += '<td class="col-volume">-</td>';
                    keyword_input_table += '<td class="col-difficulty">-</td>';
                    keyword_input_table += '<td class="col-action"><span class="dashicons dashicons-plus-alt2 keyword-action-button-add keyword-action-button-v2" data-keyword-type="manual" data-type="add_to_selected" data-keyword="'+value+'" title="'+WTAI_OBJ.keywordPlusDisabledTooltip+'" ></span></td>';
                keyword_input_table += '</tr>';

                //remove empty keyword before adding
                $('.wtai-keyword-table-your-keywords tbody tr td.col-keyword').each(function(){
                    if ( $(this).find('.wta-column-keyword-name-text').text() == '-' ){
                        $(this).parent().remove();
                    }
                });

                $(keyword_input_table).appendTo( keyword_input_table_tbody );   

                // lets show the selected keywords table
                if( $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-api-data').hasClass('hidden') ){
                    $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-empty-label').addClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-api-data').removeClass('hidden');
                    //$('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                }

                //do semantic keywrods generation here
                //updateKeywordSinglePage( value, 'add' ); //moved to another call to action in version 1.30.1
                process_manual_keyword( value, 'add' );
            }
            else {
                $('.wta-keyword').find('.wta-keyword-input').val('');
            }
           
        } else {
            $('.wta-keyword').find('.wta-keyword-input').val('');
            $('.wta-keyword').find('.wta-keyword-input').prop('disabled', true);
            show_keyword_input_tooltip('show');
        }

        maybeDisableKeywordInput();
        updateKeywordCount();
    }

    function updateKeywordSinglePageLeftCol() {
        var keywords_new = '';
        //todo, new source of keywords
        $('.wtai-keyword-table-selected-keywords tbody.wtai-keyword-tbody tr.wtai-keyword-tr').each(function(){
            if( $(this).find('td.col-keyword .wta-column-keyword-name-text').length ){            
                var keyword = $(this).find('td.col-keyword .wta-column-keyword-name-text').text();
                var per = '(0.00%)';

                if( $( '.col-left-wrapper .target-keywords-wrapper .target-keywords-list-wrapper .result' ).length ){
                    $( '.col-left-wrapper .target-keywords-wrapper .target-keywords-list-wrapper .result' ).each(function(){
                        var keywordExist = $(this).find('.keyword-name').text();

                        if( keyword == keywordExist ){
                            per = $(this).find('.per').text();
                        }
                    });
                }

                keywords_new += '<span class="result"><span class="keyword-name">'+keyword+'</span> <span class="per">'+per+'</span></span>';
            }
        });

        $( '.target-keywords-wrapper .target-keywords-list-wrapper' ).html(keywords_new);
    }

    function productSingleDataResponse ( response_data ){
        if ( $('.post-data').length > 0  ){
            var keywordCount = response_data.result.keywords.length;

            $('.keyword-max-count-wrap .keyword-count').html( keywordCount );

            $('.post-data').each(function(){
                var postfield = $(this).data('postfield');
                var elementobject = $(this);

                switch( postfield ){
                    case 'suggested_audience':
                        renderSuggestedAudience( response_data.result['suggested_audience'] );
                        break;
                    case 'keyword_country':
                        var product_countries_sorted = response_data.result['product_countries_sorted'];

                        var html = '';
                        if ( product_countries_sorted  ){
                            $.each(product_countries_sorted, 
                                function(index, label ) {
                                    var active = '';
                                    if ( label['code'] == response_data.result['country'] ){
                                        elementobject.val(label['product_country_id']);
                                    }
                                }
                            );
                        }
                        
                        break;
                    case 'language_formal_field':
                        //elementobject.html( response_data.result[postfield] );
                        break;
                    case 'locale':
                        elementobject.html( response_data.result[postfield] );
                        break;
                    case 'language':
                        elementobject.html( response_data.result[postfield] );
                        break;
                    case 'country':
                        elementobject.html( response_data.result['country'] );
                        break;
                   
                    case 'keyword_input_table':
                        var html = '';

                        if( response_data.result['keywords_input'].length ){                        
                            $.each(response_data.result['keywords_input'], 
                                function(index, value ) {
                                    if( value['search_vol'] === null ){
                                        value['search_vol'] = '-';
                                    }
                                    if( value['diffuculty'] === null ){
                                        value['diffuculty'] = '-';
                                    }

                                    html = html + '<tr>';
                                        html = html+'<td class="col-1">'+value['name']+'</td>';
                                        html = html+'<td class="col-2">'+value['search_vol']+'</td>';
                                        html = html+'<td class="col-3">'+value['diffuculty']+'</td>';
                                        html = html+'<td class="col-4"><span class="dashicons dashicons-minus keyword-action-button" type="remove" data-label="'+value['name']+'"></span></td>';
                                                
                                    html = html + '</tr>';
                                }
                            );
                        }
                        else{
                            html = '<tr class="bg-default">';
                            html += '<td class="col-1">-</td>';
                            html += '<td class="col-2">-</td>';
                            html += '<td class="col-3">-</td>';
                            html += '<td class="col-4">-</td>';
                            html += '</tr>';
                        }

                        
                        if( html ) {
                            elementobject.html(html);
                        }
                       
                        break;
                    case 'keyword_input_num':
                        var count = 0;
                        $.each(response_data.result['keywords_input'], function(index, value ) {
                            if ( value ){
                                count++;
                            }
                        });
                        
                        elementobject.html( count );
                        break;
                    case 'keyword_semantic':
                        var html = '';
                        $.each(response_data.result['keywords'], function(index, value ) {
                            html = html + '<div class="semantic-keywords-wrapper-list">';
                                html = html+'<div class="header-label">'+value['name']+'</div>';
                                html = html+'<div class="semantic-list">';
                                $.each( value['semantic'], function( index, value ) {
                                    var semantic_active = '';
                                    if ( value['active'] ){
                                        semantic_active = 'active';
                                    } else {
                                        semantic_active = '';
                                    }  
                                    
                                    var sk_tooltip_label = '';
                                    if( semantic_active != 'active' ){
                                        sk_tooltip_label = WTAI_OBJ.maxSemanticKeywordMessage;
                                    }

                                    html =  html+'<span class="semantic-keyword '+semantic_active+'" title="'+sk_tooltip_label+'" ><span class="keyword-name">'+value['name']+'</span> <span class="per">(0.00%)</span></span>';
                                });
                                html = html+'</div>';
                            html = html + '</div>';
                        });
                        elementobject.append(html);
                        break;
                    case 'keyword_num':
                    case 'keyword_input':
                        var count = 0;
                        $.each(response_data.result['keywords'], function(index, value ) {
                            if ( value ){
                                count++;
                            }
                        });
                        if (  postfield == 'keyword_input' ){
                            if ( count < WTAI_OBJ.keyword_max ) { 
                                elementobject.prop( 'disabled', false );
                            }
                        } else {
                            elementobject.html( count );
                        }
                        break;
                    case 'product_title_semantic':
                        var html = '';
                        $.each(response_data.result[postfield]['values'], function( index, value ) {
                            var activeClass = '';
                            $.each(response_data.result[postfield]['selected'], function( sindex, svalue ) {
                                if( svalue == value ){
                                    activeClass = 'active';
                                }
                            });

                            var sk_tooltip_label = '';
                            if( activeClass != 'active' ){
                                sk_tooltip_label = WTAI_OBJ.maxSemanticKeywordMessage;
                            }

                            html += '<span class="semantic-keyword '+activeClass+'" title="'+sk_tooltip_label+'" ><span class="keyword-name">'+value+'</span> <span class="per">(0.00%)</span></span>';
                        });
                        elementobject.html( html );
                        break;
                    case 'wta_highlight':
                        if ( response_data.result[postfield] ) {
                            elementobject.prop('checked', true );
                        } else {
                            elementobject.prop('checked', false );
                        }
                        elementobject.prop('disabled', false );
                        break;
        
                    case 'keywords':
                        var html = '';
                        $.each(response_data.result[postfield], function(index, value ) {
                            html = html+'<span class="result"><span class="keyword-name">'+value['name']+'</span> <span class="per">(0.00%)</span></span>';
                       
                        });
                        elementobject.html( html );
                        break;
                }
            });

            //set active semantic keyword count
            setSemanticActiveCount();

            //get keyword overall density.
            getKeywordOverallDensity();
        }

        if( WTAI_OBJ.current_user_can_generate == '0' ){
            $('.page-generate-all').addClass('disabled');
            $('.keyword-analysis').addClass('disabled');
        }
    }

    var suggestedAudienceAjax = null;

    function getSuggestedAudiences( post_id, keywords, clearAllText ){
        $('.input-text-suggested-audiance').val('');
       
        $('.suggested_audience-list').html('<li><span class="typing-cursor">&nbsp;</span></li>');
        
        var date = new Date();
        var offset = date.getTimezoneOffset();

        if( suggestedAudienceAjax != null ){
            suggestedAudienceAjax.abort();
        }

        var wtai_nonce = get_product_edit_nonce();

        suggestedAudienceAjax = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_generate_suggested_audience',
                product_id: post_id,
                browsertime : offset,
                keywords : keywords,
                clearAllText : clearAllText,
                wtai_nonce : wtai_nonce,
            },
            success: function(data) {
                if ( data.success != '1' && data.message ){
                    if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                        $('.writetext-edit-product-line' ).find('#message').remove();
                    }

                    //display general error message during generation
                    $('<div id="message" class="wta-nonce-error error notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );

                    $('.writetext-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');
                }
                else{
                    if( data.access == '1' ){
                        renderSuggestedAudience( data.results );
                    }

                    suggestedAudienceAjax = null;
                }
            }
        });
    }

    function renderSuggestedAudience( response_data ){
        if( response_data.suggested_audiences ){
            var html = '';
            $.each(response_data.suggested_audiences, function( index, value ) {
                html += '<li class="result" data-value="'+value+'" ></li>';
            });
            $('.suggested_audience-list').html(html);

            $('.suggested_audience-list li.result').each(function(){
                var suggestedValue = $(this).attr('data-value');

                typeWriterHTMLBox( $(this), suggestedValue, 0, 20 );
            });
            
        }

        if( response_data.selected_audience ){
            $('.input-text-suggested-audiance').val(response_data.selected_audience);

            var selectedAudienceCharLength = response_data.selected_audience.length;
            $('.suggested-audience-input-container').find('.wta-char-count-wrap .char-count').html(selectedAudienceCharLength);
        }
        else{
            $('.input-text-suggested-audiance').val('');
            $('.suggested-audience-input-container').find('.wta-char-count-wrap .char-count').html('0');
        }

        if( response_data.error ){
            $('.suggested_audience-list').html('<li>'+response_data.error+'</li>');
        }
    }

    function reloadSuggestedAudience( clearAllText ){
        var post_id = $('#edit_post_id').val();
        var sa_keywords = [];
        var k = 0;
        $('.target-keywords-wrapper .target-keywords-list-wrapper .result').each(function(){
            var keyword = $(this).find('.keyword-name').text();
            if( keyword ){
                sa_keywords[k] = keyword;
                k++;
            }
        });

        getSuggestedAudiences( post_id, sa_keywords.join('|'), clearAllText );
    }

    $(document).on('click', '.regenerate-audience', function(e){
        e.preventDefault();

        if( $(this).hasClass('disabled') ){
            return;
        }

        $('.global-loader').addClass('is-active');
        $('.ai-logo').addClass('hide');

        $('.input-text-suggested-audiance').val( '' );
        $('.suggested-audience-input-container').find('.wta-char-count-wrap .char-count').html('0');

        reloadSuggestedAudience( 1 );
    });

    $(document).on('click', '.suggested_audience-list li.result', function(){
        var selected_text = $(this).text();

        $('.input-text-suggested-audiance').val( '' );

        typeWriterTextBox( $('.input-text-suggested-audiance'), selected_text, 0, 20 );
    });

    function typeWriterTextBox( elem, string, i = 0, speed = 50 ) {
        if (i < string.length) {
            elem.val( elem.val() + string.charAt(i) );
            i++;
            setTimeout(typeWriterTextBox, speed, elem, string, i, speed );
        }
        else{
            elem.trigger('change');
        }
    }

    function typeWriterHTMLBox( elem, string, i = 0, speed = 50 ) {
        if (i < string.length) {
            elem.html( elem.html() + string.charAt(i) );
            i++;
            setTimeout(typeWriterHTMLBox, speed, elem, string, i, speed );
        }
    }

    /*Post header*/
    $(document).on('click', '.writetext-edit-product-line .postbox-header .hndle', function(e){
        if ( $(e.target).closest('.wta-premium-wrap').length || $(e.target).hasClass('wta-premium-wrap') ) {
            return;
        }

        $(this).parent().find('.toggle-indicator').trigger('click');
    });


    /*Highlights Keyword*/
    $(document).on('click', '#highlight', function(){
        if(this.checked) {
            highlight_keywords('true');
        } else {
            highlight_keywords('false');
        }
    });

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

        if( $('.global-loader').hasClass('is-active') == false ){
            $('.global-loader').addClass('is-active');
        }

        if( $('.ai-logo').hasClass('hide') == false ){
            $('.ai-logo').addClass('hide');
        }

        typeCountMessage(type, tinymce.get(elemId).getContent({format: 'text'}) );
    });

    $(document).on('wtaGenerateTextStop', function(e, eventInfo){
        e.stopImmediatePropagation();

        var elemId = eventInfo.elemId;
        var doingBulkGenerate = eventInfo.doingBulkGenerate;

        if( doingBulkGenerate ){
            $('#' + elemId).closest('.wta_bulk_process').addClass('wta_bulk_complete');
            $('#' + elemId).closest('.wta_bulk_process').find('.checkboxes').prop('disabled', false);
        }

        //lets make sure the cursor is not visible anymore
        var content = tinymce.get(elemId).getContent();
        if( $(content).find('.typing-cursor').length ){
            content = content.replace(/\s*<span class="typing-cursor">.*<\/span>/g, '');
            tinymce.get(elemId).setContent( content );
        }

        updateHiddentext(elemId);
    });

    $(document).on('wtaGenerateTextOthers', function(e, messageEntry){
        e.stopImmediatePropagation();

        var post_id = $('#edit_post_id').val();

        var streamStop = messageEntry.encodedMsg.stop;
        var streamRecordId = messageEntry.encodedMsg.recordId;
        var streamFieldTypeID = messageEntry.encodedMsg.streamFieldTypeID;
        var streamIndex = messageEntry.encodedMsg.index;

        if( post_id == streamRecordId ){
            //display blink cursor
            var elemID = 'field-input-' + streamFieldTypeID;

            clearEditor(elemID, streamFieldTypeID);

            removeHighlightkeywordsByField( elemID );

            //disable generate button and display loader
            $('.page-generate-all').addClass('disabled');
            $('.page-generate-all').addClass('generating');
            $('.wta-generate-cta-radio-wrap').addClass('generation-ongoing');
            show_ongoing_generation_tooltip( 'show' );

            $('.generate-wrapper .toggle').addClass('disabled');
            $('.generate-wrapper .toggle-wrapper').removeClass('open');

            var data_object = $('#postbox-container-2').find('.writetext-metabox-' + streamFieldTypeID);
            
            data_object.addClass('disabled_click');
            data_object.addClass('wta_bulk_process');
            data_object.addClass('metabox-update');

            data_object.find('.checkboxes').prop('disabled', true );

            $('.global-loader').addClass('is-active');
            $('.ai-logo').addClass('hide');
            
            if( streamStop == true ){
                $('.page-generate-all').removeClass('disabled');
                $('.page-generate-all').removeClass('generating');
                $('.wta-generate-cta-radio-wrap').removeClass('generation-ongoing');
                show_ongoing_generation_tooltip( 'hide' );

                $('.generate-wrapper .toggle').removeClass('disabled');

                data_object.removeClass('disabled_click');
                data_object.removeClass('wta_bulk_process');
                data_object.removeClass('metabox-update');

                data_object.find('.checkboxes').prop('disabled', false );
                
                $('.generate-text-single-' + streamFieldTypeID).attr('disabled', false);
                $('.generate-text-single-' + streamFieldTypeID).prop('disabled', false);

                //lets call the api to get the new value
                fetchFreshTextFromAPI( streamRecordId, streamFieldTypeID, true );
            }
        }
        else{
            if( $( '#the-list #wta_table_list_' + streamRecordId ).length ){
                if( streamIndex > 0 && streamStop != true  ){
                    $( '#the-list #wta_table_list_' + streamRecordId ).addClass('processing');
                    $( '#the-list #wta_table_list_' + streamRecordId ).find('.cwe-selected').prop('disabled', true);
                    $( '#the-list #wta_table_list_' + streamRecordId ).find('.cwe-selected').prop('checked', false);
                    $( '#the-list #wta_table_list_' + streamRecordId ).find('.cwe-action-button.generate').addClass('disabled_button' );
                    $( '#the-list #wta_table_list_' + streamRecordId ).find('.transfer_feature').addClass('disabled_button' );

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
        e.stopImmediatePropagation();

        var completedIds = messageEntry.encodedMsg.completedIds;
        var completed = messageEntry.encodedMsg.completed;

        if( completedIds.length && completed == '1' ){
            $.each(completedIds, function( index, productID ){
                if( $( '#the-list #wta_table_list_' + productID ).length ){
                    fetchFreshTextFromAPI( productID, '', false, 0, 1, 1 );
                }
            });
        }
    });

    $(document).on('wtaStreamingConnected', function(e){
        e.stopImmediatePropagation();

        loaderBulkLoaded();
    });

    function addHighlightKeywords(){
        $('#postbox-container-2').find('.writetext-metabox').each(function() {
            var editor = tinymce.get($(this).find('.columns-3').find('.wp_editor_trigger').attr('id'));
            if( editor ){
                addHighlightKeywordsbyFieldOnKeyup(editor.id);
            }
        });
    }

    function highlight_keywords(type) {
        if( type == 'true' ) {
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
            success: function() {
            }
        });
    }

    function addHighlightKeywordsbyFieldOnKeyup(id){
        if( $('#'+id).closest('.postbox').find('.wta-generate-textarea-highlight-wrap').length ){
            if( $('#'+id).closest('.postbox').hasClass('disabled_click') ){
                $('#'+id).closest('.postbox').find('.wta-generate-textarea-highlight-wrap').html('');
                $('#'+id).closest('.postbox').find('.wta-generate-textarea-highlight-wrap').removeClass('showHighlight');
                $('#'+id).closest('.postbox').find('.wta-generate-textarea-highlight-wrap').removeClass('has-tinymce-scrollbar');

                return;
            }
            
            if( tinymce.get(id) == null ){
                return;
            }

            if( $('.wta-highlight-premium-dummy-cb').attr('highlight-force-disable') == 'yes' ){
                return;
            }
            
            var editor = tinymce.get(id);
            var content = editor.getContent();
            var contentText = editor.getContent({format: 'text'});

            var keywords = [];
            if( $('#highlight').prop('checked') ){           
                keywords = $('.target-keywords-list-wrapper span.result > .keyword-name').map(function() {
                    return $(this).text().trim().toLowerCase();
                }).get();
            }

            var semantic = [];
            if( $('#highlight').prop('checked') ){
                semantic = $('.semantic-keywords-wrapper-list-wrapper span.semantic-keyword.active > .keyword-name').map(function() {
                    return $(this).text().trim().toLowerCase();
                }).get();
            }

            var pronouns = [];
            if( WTAI_OBJ.formalLanguageSupport == '1' &&  $('.wta-highlight-incorrect-pronouns-cb').length && $('.wta-highlight-incorrect-pronouns-cb').is(':checked') ){
                var pronounType = 'Informal';
                if( is_formal_tone_selected() ){
                    pronounType = 'Formal';
                }

                pronouns = get_pronouns_per_type( pronounType );
            }
            
            var contentLinesArray = getWordsCaseInsensitiveArray( contentText ); // split text into lines

            var hasHighlight = false;
            if( keywords.length ){
                try{
                    var keywordRegex = new RegExp('(^|\\b)(' + keywords.join('|') + ')(\\b|$)', 'gi');

                    for (var i = 0; i < contentLinesArray.length; i++){
                        var matchedWord = contentLinesArray[i];
                        if (keywordRegex.test(matchedWord) && ! isValidKeywordMatch( matchedWord, keywords ) ){
                            
                            var regex = new RegExp(matchedWord, 'gi');
                            content = content.replace(regex, '<span class="highlight-invalid-check" >'+matchedWord+'</span>');
                        }
                    }

                    content = content.replace(keywordRegex, function(match) {
                        return '<span class="highlight">' + match + '</span>';
                    });

                    hasHighlight = true;
                }
                catch( keywordError ){

                }
            }

            //added try catch to avoid error in case of invalid regex
            if( semantic.length ){
                try{
                    var semanticRegex = new RegExp('(^|\\b)(' + semantic.join('|') + ')(\\b|$)', 'gi');

                    for (var i = 0; i < contentLinesArray.length; i++){
                        var matchedWord = contentLinesArray[i];
                        
                        if ( semanticRegex.test(matchedWord) && ! isValidKeywordMatch( matchedWord, semantic ) ){
                            
                            var regex = new RegExp('(^|\\b)(' + matchedWord + ')(\\b|$)', 'gi');
                            content = content.replace(regex, '<span class="highlight-invalid-check" >'+matchedWord+'</span>');
                        }
                    }

                    content = content.replace(semanticRegex, function(match) {
                        return '<span class="highlight2">' + match + '</span>';
                    });

                    hasHighlight = true;
                }
                catch( exc ){
                }
            }
            
            //informal and formal pronouns
            if( pronouns.length ){
                try{
                    var pronounsRegex = new RegExp('(^|\\b)(' + pronouns.join('|') + ')(\\b|$)', 'gi');

                    for (var i = 0; i < contentLinesArray.length; i++){
                        var matchedWord = contentLinesArray[i];
                        if (pronounsRegex.test(matchedWord) && ! isValidKeywordMatch( matchedWord, pronouns ) ){
                            var regex = new RegExp(matchedWord, 'gi');
                            content = content.replace(regex, '<span class="highlight-invalid-check" >'+matchedWord+'</span>');
                        }
                    }

                    content = content.replace(pronounsRegex, function(match) {
                        return '<span class="highlight3">' + match + '</span>';
                    });

                    hasHighlight = true;
                }
                catch( keywordError ){

                }
            }
                
            var cloneId = $('#'+id).closest('.postbox').find('.wta_wp_editor_cloned').attr('id');
            var clonedEditor = tinymce.get(cloneId);
            if( clonedEditor ){
                if( hasHighlight ){
                    clonedEditor.setContent( content );
                }
                else{
                    clonedEditor.setContent( '' );
                }
            }
        }
        else{
            var cloneId = $('#'+id).closest('.postbox').find('.wta_wp_editor_cloned').attr('id');
            var clonedEditor = tinymce.get(cloneId);
            if( clonedEditor ){
                clonedEditor.setContent( '' );
            }
        }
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

    function removeHighlightkeywords() {
        $('#postbox-container-2').find('.writetext-metabox').each(function(){
            var parentdiv = $(this);
            var id = parentdiv.find('.columns-3').find('.wp_editor_trigger').attr('id');

            var editor = tinymce.get(id);
            if (editor) {
                
                var cloneId = $('#'+id).closest('.postbox').find('.wta_wp_editor_cloned').attr('id');
                var clonedEditor = tinymce.get(cloneId);
                if( clonedEditor ){
                    clonedEditor.setContent( '' );
                }
            }
        });
    }

    function removeHighlightkeywordsByField(id) {
        var editor = tinymce.get(id);
        if (editor) {
            var cloneId = $('#'+id).closest('.postbox').find('.wta_wp_editor_cloned').attr('id');
            var clonedEditor = tinymce.get(cloneId);
            if( clonedEditor ){
                clonedEditor.setContent( '' );
            }
        }       
    }

    $(document).on('change', '.input-text-suggested-audiance', function(){
        var customAudience = $(this).val();
        var post_id = $('#edit_post_id').val();

        var date = new Date();
        var offset = date.getTimezoneOffset();
        var wtai_nonce = get_product_edit_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_set_custom_audience_callback',
                product_id: post_id,
                browsertime : offset,
                customAudience : customAudience,
                wtai_nonce: wtai_nonce,
            },
            success: function() {
            }
        });
    });

    function getKeywordOverallDensity(){
        var density = 0;
        var semanticDensity = 0;
        var keywords = [];
        var k = 0;
        $('.target-keywords-wrapper .target-keywords-list-wrapper .result').each(function(){
            var keyword = $(this).find('.keyword-name').text();
            if( keyword ){
                keywords[k] = keyword;
                k++;
            }
        });

        var semantic_keywords = [];
        var k = 0;
        $('.semantic-keywords-wrapper-list-wrapper .semantic-keyword.active').each(function(){
            var keyword = $(this).find('.keyword-name').text();
            if( keyword ){
                semantic_keywords[k] = keyword;
                k++;
            }
        });

        if( keywords.length || semantic_keywords.length ){
            //get concatted strings
            var allParagraphs = '';
            var totalWordCount = 0;
            $('#postbox-container-2').find('.writetext-metabox').each(function(){
                var data_object = $(this);
                var type = data_object.data('type');
                var content = '';
                //limit density computation for product excerpt and description only
                if ( type == 'product_description' || type == 'product_excerpt' ){
                    
                    switch( type ){
                        case 'product_description':
                        case 'product_excerpt':
                            var id = data_object.find('.columns-3').find('.wp_editor_setup').attr('id');                            
                            if ( id ){
                                if( tinymce.get(id) ){
                                    content = tinymce.get(id).getContent({format: 'text'});
                                }
                            }
                        break;    
                        default:
                            var id = data_object.find('.columns-3').find('.wp_editor_setup_others').attr('id');
                            if ( id ){
                                if( tinymce.get(id) ){
                                    content = tinymce.get(id).getContent({format: 'text'});
                                }
                            }
                            break;
                    }

                    var words_count_val = 0;
                    if( $('#product-details-'+type).find('.generate-value-wrapper .char-counting').find('.word-count').length ){
                        words_count_val = $('#product-details-'+type).find('.generate-value-wrapper .char-counting').find('.word-count').attr('data-count');

                        if( isNaN( words_count_val ) ){
                            words_count_val = 0;
                        }
                    }

                    totalWordCount += parseInt( words_count_val );

                    allParagraphs += ' ' + content;
                }                
            });

            //process per keyword density
            if( keywords.length ){
                $('.target-keywords-wrapper .target-keywords-list-wrapper .result').each(function(){
                    var keyword = $(this).find('.keyword-name').text();
                    if( keyword ){
                        var keywordSingleArray = [ keyword ];
                        var keyworddensity = computeDensity( keywordSingleArray, allParagraphs, totalWordCount );

                        $(this).find('.per').html( '(' + keyworddensity + '%' + ')' );
                    }
                });    
            }

            if( semantic_keywords.length ){
                $('.semantic-keywords-wrapper-list-wrapper .semantic-keyword.active').each(function(){
                    var keyword = $(this).find('.keyword-name').text();
                    if( keyword ){
                        var keywordSingleArray = [ keyword ];
                        var keyworddensity = computeDensity( keywordSingleArray, allParagraphs, totalWordCount );

                        $(this).find('.per').html( '(' + keyworddensity + '%' + ')' );
                    }
                });    
            }

            if( $('.percentage.keyword-density-perc').length ){
                if( keywords.length ){
                    density = computeDensity( keywords, allParagraphs, totalWordCount );
                }

                if( semantic_keywords.length ){
                    semanticDensity = computeDensity( semantic_keywords, allParagraphs, totalWordCount );
                }
            }
        }

        if( $('.percentage.keyword-density-perc').length ){
            if( isNaN( density ) ){
                density = 0;
            }
    
            if( isNaN( semanticDensity ) ){
                semanticDensity = 0;
            }
    
            $('.percentage.keyword-density-perc').html( density + '%' );
            $('.percentage.semantic-keyword-density-perc').html( semanticDensity + '%' );
        }
    }

    function computeDensity( keywords, allParagraphs, totalWordCount ){
        var sortedKeywords = sortKeywords(keywords);

        var totalCount = 0;
        paragraphCopy = allParagraphs;

        sortedKeywords.map((word) => {
            try{
                var regex = new RegExp(word, 'mgi');
                var matches = paragraphCopy.match(regex);
                paragraphCopy = paragraphCopy.replace(regex, '');
                
                if (matches) {
                    totalCount += matches.length * getWordsArray(word).length;
                }
            }
            catch(e){
            }
        });

        var density = 0;
        if( totalCount > 0 && totalWordCount > 0 ){
            density = ( totalCount / totalWordCount ) * 100;
        }

        density = parseFloat(density,10).toFixed(2);
        
        return density;
    }

    function sortKeywords( keywords ){
        var sortedKeywords = [];
        $.each(  keywords, function(k, keyword ){
            var words = getWordsArray( keyword );
            var indexK = words.length;
            sortedKeywords[k] = {
                'name' : keyword,
                'index' : indexK
            };
        });

        var list = sortedKeywords.sort((a,b) => b.index - a.index).map((keyword) => keyword.name);

        return list;
    }

    function getWordsCaseInsensitiveArray(text){
        text = text.replace(/'/g, ''); //lets remove all single quote

        var words = text.match(/\b(?:\w+(?:[.-]\w+)*|\w+)\b/g);
        if (words === null) return [];

        return words;
    }

    function removeTags(str) {
        if ((str===null) || (str===''))
            return false;
        else
            str = str.toString();
              
        // Regular expression to identify HTML tags in
        // the input string. Replacing the identified
        // HTML tag with a null string.
        return str.replace( /(<([^>]+)>)/ig, '');
    }

    function getWordsArray(text = '' ){
        
        text = removeTags(text);

        if( ! text ){
            return [];
        }
       
        //text = text.replace(/'/g, ''); //lets remove all single quote
        //text = text.replace(/’/g, ''); //lets remove all single quote
        //text = text.replace(/‘/g, ''); //lets remove all single quote
        
        var words = text.toLowerCase().match(/\b(?:[\w'‘’′]+(?:[.-][\w'‘’′]+)*|[\w'‘’′]+)\b/g);

        if (words === null) return [];

        return words;
    }

    var numAjaxRequests = 0;
    // show loader when an AJAX request is made
    $(document).on('ajaxSend', function() {
        numAjaxRequests++;
    });

    // hide loader when all AJAX requests are completed
    $(document).on('ajaxComplete', function( event, xhr, settings ) {
        numAjaxRequests--;
        if (numAjaxRequests == 0) {
            
            setTimeout(function() {
               addHighlightKeywords();
            }, 300);
            

            $('.target-keywords-list-wrapper').removeClass('disabled');

            if( $('.keyword-analysis').hasClass('disabled') && WTAI_OBJ.current_user_can_generate != '0' ){
                $('.keyword-analysis').removeClass('disabled');
            }

            $('.wta-keyword-filter-wrapper').find('.button-primary').removeClass('disabled');
            
            var settingsdata = settings.data;
            var closeLoader = true;
            if(/wtai_generate_queue_progress/i.test(settingsdata)){
                closeLoader = false;

                console.log('generate queue progress is called ');
            }

            if( window.wtaStreamQueueProcessing == true){
                closeLoader = false;

                console.log('stream queue processing is true ');
            }

            if( $('#product-generate-completed-bulk').is(':visible') || $('#product-generate-completed').is(':visible') ){
                closeLoader = true;

                console.log('single generate done is visible');
            }

            if(/wtai_preprocess_images/i.test(settingsdata)){
                closeLoader = false;

                console.log('bypass close loader when processing image ');
            }

            if(/wtai_start_ai_keyword_analysis/i.test(settingsdata)){
                closeLoader = false;

                console.log('generate queue keyword analysis is called ');
            }

            if( window.keywordIdeasStartAnalysis == true){
                closeLoader = false;

                console.log('stream keyword analysis is true ');
            }

            if( $('.loading-estimate-time-container.ongoing').length && $('body.open-single-slider').length <= 0 ){
                closeLoader = false;
            }

            if( $('.loading-estimate-time-container.done').length && $('.loading-estimate-time-container.ongoing').length <= 0 && $('body.open-single-slider').length <= 0 ){
                closeLoader = true;

                console.log('force close bulk loader ');
            }
            
            if( closeLoader ){
                $('.global-loader').removeClass('is-active');
                $('.ai-logo').removeClass('hide');

                $('.writetext-slide-right-text-wrapper .close').removeClass('disabled');
                $('.writetext-slide-right-text-wrapper .button-prev').removeClass('disabled-nav');
                $('.writetext-slide-right-text-wrapper .button-next').removeClass('disabled-nav');
            }
        }

        if( keywordIdeasAJAX == null && addKeyWordAJAX == null ){
            if( $('.keyword-analysis').hasClass('disabled') && WTAI_OBJ.current_user_can_generate != '0' ){
                $('.keyword-analysis').removeClass('disabled');
            }
        }
    });

    function reset_elements_prev_next() {
        $('#restore-global-setting-completed').hide();

        $('.wta-review-check').prop('checked', false);
        $('.target-keywords-header-left-wrapper .keyword-count').text('0');

        $('.semantic-keywords-wrapper-list .header-label.post-data-json').html('');

        $('.semantic-keywords-wrapper-list .product-title-semantic-list').html('');
        $('.data-semantic-keywords-wrapper-list-wrapper.post-data .semantic-keywords-wrapper-list').html('');
        $('.data-semantic-keywords-wrapper-list-wrapper.post-data .semantic-keywords-wrapper-list').html('');

        $('.col-left-wrapper  .target-keywords-list-wrapper').html('');
        $('#misc-publishing-actions .curtime.misc-pub-curtime #timestamp b').html('');
        $('#misc-publishing-actions .misc-pub-post-status #post-status-display').html('');
        $('#misc-publishing-actions .misc-pub-visibility #post-visibility-display').html('');
        $('.header-title .product_sku').html('');
        $('.header-title .product_short_title').val('');
        $('.customStyleRefprod').prop('checked', false);
        $('.tone_and_styles_select .button-label').removeClass('disabled');
        $('.customStyleRefprodsel').addClass('disabled');
        
        $('.char-count').each(function(){
            $(this).html(WTAI_OBJ.char.replace('%char%', 0));
        });
        $('.word-count').each(function(){
            $(this).html(WTAI_OBJ.words.replace('%words%', 0) );
        });
        $('.text-count-details').each(function(){
            $(this).removeClass('over_limit');
        });

        removeHighlightkeywords();
        
        $('#postbox-container-2').find('.writetext-metabox').each(function() {
            var editor = tinymce.get($(this).find('.columns-3').find('.wp_editor_trigger').attr('id'));
            editor.setContent('');

            var current_value = $(this).find('.text-message');
            current_value.text('');
        });
    }

    /*Tooltiptext*/
    $(document).on('click', '.tooltip', function(){
        if( $(this).hasClass('wta-column-keyword-name-tooltip') ){
            $('.wtai-keyword-serp-wrap.tooltiptext .wtai-keyword-serp-content-wrap').animate({ scrollTop: 0 }, '0');
        }

        $('.tooltip').not(this).removeClass('hover');
        $(this).toggleClass('hover');

        if( $(this).hasClass('wta-column-keyword-name-tooltip') && $(this).hasClass('hover') ){
            $('.wta-keyword table.wtai-keyword-table').addClass('force-not-sticky');
        }
        else{
            $('.wta-keyword table.wtai-keyword-table').removeClass('force-not-sticky');
        }
    });

    function fetchFreshTextFromAPI( product_id, type = '', reloadstats = false, clearQueue = 0, bulk = 0, bulkRemoveDisable = 1, refresh_credits = 0 ){        
        var renderType = '';
        if( type != '' && bulk == 0 ){
            //force the box to load
            $('.writetext-metabox-' + type).addClass('loading_metabox');

            renderType = type;
        }

        if( $('body.open-single-slider').length && $('#edit_post_id').length ){
            var current_post_id = $('#edit_post_id').val();
            if( parseInt( current_post_id ) != product_id ){
                $('.global-loader').removeClass('is-active');
                return;
            }
        }

        var wtai_nonce = get_product_edit_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_single_product_data_text',
                product_id: product_id, 
                clearQueue : clearQueue,
                bulkQueue : bulk,
                refresh_credits : refresh_credits,
                wtai_nonce : wtai_nonce,
            },
            success: function(res){
                if ( res.success != '1' && res.message ){
                    if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                        $('.writetext-edit-product-line' ).find('#message').remove();
                    }

                    //display general error message during generation
                    $('<div id="message" class="wta-nonce-error error notice is-dismissible"><p>'+res.message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                }
                else{

                    if( res.result['available_credit_label'] != '' ){
                        $('.wta-credit-available-wrap .wta-credit-available').html( res.result['available_credit_label'] );
                    }

                    if( bulk == 0 ){
                        $('.loading_metabox').find('.generate-text').each(function(){
                            var data_object = $(this).closest('.loading_metabox');
                            var type = $(this).data('type');

                            var doRender = true;
                            if( renderType != '' && renderType != type ){
                                doRender = false;
                            }

                            if( doRender ){                        
                                $('#product-details-'+type).find('.wta-generate-textarea-wrap .mce-edit-area').addClass('generated');

                                if ( data_object.find('.wta-api-data-'+type).find('.text-count-details').length > 0 ){
                                    data_object.find('.wta-api-data-'+type).find('.text-count-details').remove();
                                }

                                if ( data_object.find('.wta-api-data-'+type+'_value').parent().find('.text-count-details').length > 0 ){
                                    data_object.find('.wta-api-data-'+type+'_value').parent().find('.text-count-details').remove();
                                }
                                var texthtml = '';
                                var overlimithtml = '';
                                var textvaluehtml = '';
                                var overlimitvaluehtml = '';
                                var generatedText = '';
                                var wpGeneratedText = '';
                                var id = '';

                                switch( type ){
                                    case 'product_description':
                                    case 'product_excerpt':
                                        id = data_object.find('.columns-3').find('.wp_editor_setup').attr('id');

                                        if( tinymce.get(id) ) {
                                            tinymce.get(id).setContent( res.result[type] );
                                        }
                                        generatedText = res.result[type];
                                        wpGeneratedText = res.result[type+'_value'];

                                        updateProductGridGenerateSave(id); 
                                        updateHiddentext(id);                                   
                                        break;
                                    default:
                                        id = data_object.find('.columns-3').find('.wp_editor_setup_others').attr('id');

                                        if( tinymce.get(id) ){                                    
                                            tinymce.get(id).setContent( res.result[type].replace(/\n/g, '<br>') );
                                            
                                            generatedText = res.result[type].replace(/\n/g, '<br>');
                                            generatedText = removeLastBR( generatedText );

                                            //wpGeneratedText = res.result[type+'_value'].replace(/\n/g, '<br>');
                                            wpGeneratedText = res.result[type+'_value'];
                                            wpGeneratedText = removeLastBR( wpGeneratedText );

                                            updateHiddentext(id);

                                            data_object.find('.wta-api-data-'+type).prop('disabled', false );
                                            var count = res.result[type+'_string_count']+'/'+WTAI_OBJ.text_limit[type];
                                            count = '<span class="char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
                                            texthtml = texthtml+count+' | ';
                                            if ( parseInt(res.result[type+'_string_count']) > parseInt(WTAI_OBJ.text_limit[type]) ){
                                                overlimithtml = 'over_limit';
                                            }
                                            var count = res.result[type+'_value_string_count']+'/'+WTAI_OBJ.text_limit[type];
                                            count = '<span class="char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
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
                                
                                if( data_object.find('.text-count-details').length <= 0 ) {
                                    data_object.find('.wta-api-data-'+type).after('<span class="text-count-details '+overlimithtml+'"><span class="char-counting">'+texthtml+'</span></span>');
                                } else {
                                    data_object.find('.wta-api-data-'+type).parent().find('.text-count-detailsg').addClass(overlimithtml);
                                    data_object.find('.wta-api-data-'+type).parent().find('.char-counting').html(texthtml);

                                }

                                typeCountMessage( type, generatedText );

                                var words = res.result[type+'_value_words_count'];
                                words = '<span class="word-count">'+WTAI_OBJ.words.replace('%words%', words)+'</span>';
                                textvaluehtml = textvaluehtml+words;
                                
                                if( !data_object.find('.wta-api-data-'+type+'_value').parent().find('.text-count-details') ) {
                                    
                                    data_object.find('.wta-api-data-'+type+'_value').parent().append('<span class="text-count-details '+overlimitvaluehtml+'"><span class="char-counting">'+textvaluehtml+'</span></span>');
                        
                                }
                                
                                data_object.find('.wta-api-data-'+type+'_id').val(res.result[type+'_id']);
                                data_object.find('.wta-api-data-'+type+'_value').html(wpGeneratedText);
                                
                                data_object.removeClass('disabled_click');
                                data_object.removeClass('loading_metabox');

                                if( tinymce.get(id) ) {
                                    addHighlightKeywordsbyFieldOnKeyup(id);      
                                    var editor = tinymce.get(id);

                                    setTimeout(function(){  
                                        editor.contentWindow.scrollTo(0, 0);
                                    }, 200);
                                }

                                var last_activity = res.result[type+'_last_activity'];
                                data_object.find('.wta-transferred-status-label').hide();
                                data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').addClass('disabled_button');
                                data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').removeClass('has-data-to-transfer');

                                //handle for transfer button
                                if( generatedText.trim() != '' ){
                                    if( last_activity != 'transfer' ){
                                        if( last_activity != '' ){
                                            data_object.find('.wta-transferred-status-label').show();
                                            data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').removeClass('disabled_button');
                                            data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').addClass('has-data-to-transfer');
                                        }
                                        else{
                                            if( wpGeneratedText.trim() !== generatedText.trim() ){
                                                data_object.find('.wta-transferred-status-label').show();
                                                data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').removeClass('disabled_button');
                                                data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').addClass('has-data-to-transfer');
                                            }
                                        }
                                    }
                                    else{
                                        if( wpGeneratedText.trim() == '' ){
                                            data_object.find('.wta-transferred-status-label').show();
                                            data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').removeClass('disabled_button');
                                            data_object.find('.single-transfer-btn-wrapper button.wta-single-transfer-btn').addClass('has-data-to-transfer');
                                        }
                                    }
                                }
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
                        var post_ids = [product_id];

                        if( bulkRemoveDisable == 1 ){                    
                            $('#wta_table_list_' + product_id).removeClass('processing');

                            setTimeout(function(){                        
                                $.each(post_ids, function(index, post_id ) {
                                    $('.toplevel_page_write-text-ai')
                                        .find('#wta_table_list_'+post_id)
                                        .find('.cwe-selected')
                                        .prop('disabled', false );
                                });
                            }, 300);
                        }
                                
                        if( bulkRemoveDisable == 1 ){ 
                            $('#wta_table_list_' + product_id).find('button.transfer_feature').removeClass('disabled_button');
                        }

                        $('.global-loader').removeClass('is-active');
                    }

                    //render data
                    var fields = ['page_title', 'page_description', 'product_description', 'product_excerpt', 'open_graph' ];
                    $.each(fields, 
                        function( index, fieldName ){
                            if( $('#wta_table_list_' + product_id).length ){
                                $('#wta_table_list_' + product_id).find('.column-wta_' + fieldName).attr('data-text', res.result[fieldName] );
                                $('#wta_table_list_' + product_id).find('.column-wta_' + fieldName).html( res.result[fieldName + '_trimmed'] );
                            }
                        }
                    );

                    //autoupdate grid from edit generate
                    $('#wta_table_list_' + product_id).find('.column-wta_generate_date').html( res.result['generate_date'] );
                }
            }
        });  
    }    

    function maybeDisableBulkButtons(){
        var hasSelected = false;
        $('.postbox-container .checkboxes').each(function(){
            if( $(this).is(':checked') ){
                hasSelected = true;
            }
        });

        if( $('.wta-image-alt-metabox .checkboxes-alt:checked').length ){
            hasSelected = true;
        }

        if( hasSelected == false ){
            $('.page-generate-all').removeClass('generating');
            $('.page-generate-all').addClass('disabled');

            $('.generate-wrapper .toggle').addClass('disabled');
            $('.generate-wrapper .toggle-wrapper').removeClass('open');

            //remove bulk related classes
            $('.writetext-metabox').removeClass('wta_bulk_complete');
            $('.writetext-metabox').removeClass('wta_bulk_writing');
            $('.writetext-metabox').removeClass('wta_bulk_process');

            if( $('.writetext-metabox .postbox-header .checkboxes:checked').length >= 5 ){
                $('.checkboxes-all').prop('checked', true);
            }
        }
    }

    var recordGeneratePreselectedAJAX = null;
    $(document).on('change', '.writetext-metabox .postbox-header .checkboxes', function(){
        record_preselected_field_types();
    });

    function record_preselected_field_types(){
        var selectedTypes = [];
        $('#postbox-container-2').find('.writetext-metabox .postbox-header .checkboxes').each(function(){
            var cb = $(this);
            var type = cb.attr('data-type');

            if( cb.is(':checked') ){
                selectedTypes.push( type );
            }
        });

        if( $('.alt-writetext-metabox .postbox-header .checkboxes:checked').length > 0 ){
            selectedTypes.push( 'image_alt_text' );
        }

        var product_id = $('#edit_post_id').val();

        // Get all selected image ids for this product
        var selectedImageIds = [];
        $('#postbox-container-2').find('.wta-image-alt-metabox .checkboxes-alt').each(function(){
            var cb = $(this);

            if( cb.is(':checked') ){
                selectedImageIds.push( $(this).val() );
            }
        });

        var totalCheckedVariable = 5;
        if( $('.wta-image-alt-metabox .checkboxes-alt:checked').length > 0 ){
            totalCheckedVariable++;
        }

        if( $('.writetext-metabox .postbox-header .checkboxes:checked, .alt-writetext-metabox .postbox-header .checkboxes:checked').length >= totalCheckedVariable ){
            $('.checkboxes-all').prop('checked', true);
        }
        else{
            $('.checkboxes-all').prop('checked', false);
        }

        //set credits per checked text types
        var isRefchecked = $('input.customStyleRefprod').is(':checked');
        if( isRefchecked && $('.customStyleRefprodsel').val().trim() != '' ){
            updateReferenceButtonCreditCount();
        }
        else{
            updateGenerateAllButtonCreditCount();
        }

        rewrite_toggle_credit_behavior();
        bulk_transfer_button_behavior();

        var wtai_nonce = get_product_edit_nonce();

        //mayb record selected types
        var data = {
            action           : 'wtai_record_generate_preselected_types',
            selectedTypes    : selectedTypes.join(','),
            product_id       : product_id,
            selectedImageIds : selectedImageIds.join(','),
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
            }
        });
    }

    $(document).on('change', '#comparison', function(){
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
            success: function() {
            }
        });
    });

    tooltipster_callback();
    function tooltipster_callback(){
        var tooltipElements = $('.tooltip_hover.tooltipstered');

         if ($('#comparison').prop('checked')) {
            tooltipElements.each(function() {
                $(this).tooltipster('enable');
            });
        } else {
            tooltipElements.each(function() {
                $(this).tooltipster('disable');
            });
        }
    }

    function pollBackgroundJobs(){
        if( window.WTAStreamConnected == true ){
            if( $('.page-generate-all').hasClass('generating') ){
                return;
            }

            //bypass if bulk generate already ongoing
            if( bulkGenerateAJAX != null ){
                console.log('bypass poll if bulk generate ongoing');
                return;
            }

            if( $('#loader-estimated-time .loading-estimate-time-container-temp.loading-estimate-time-container-generate').length > 0 ){
                console.log('bypass if still waiting for temp estimate to load for generate');
                return;
            }

            var data = {
                action : 'wtai_poll_background_jobs'
            };

            if( pollBackgroundAJAX != null ){
                pollBackgroundAJAX.abort();
            }

            pollBackgroundAJAX = $.ajax({
                type: 'GET',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: data, 
                success: function(data) {
                    if( data.bulk_jobs.length > 0 ){
                        var hasOngoingBulkAction = 0;
                        var hasJobQueue = 0;
                        var hasJobTransferQueue = 0;
                        if( data.has_generate == '1' ){
                            if( data.has_ongoing_generate == '1' ){
                                hasOngoingBulkAction = 1;
                                process_bulk_generate('');
                            }
                            else{
                                refresh_loader_html();
                            }

                            hasJobQueue = 1;
                        }
                        else if( data.has_transfer == '1' ){
                            if( data.transfer_pending_ids.length > 0 && data.transfer_pending_ids[0] != '' ){
                                hasOngoingBulkAction = 1;
                                if( data.own_transfer_job == '1' ){    
                                    if( $('#loader-estimated-time').is(':visible') == false ) {
                                        $.each(data.transfer_product_ids, function( index, post_id ) {
                                            $('#wta_table_list_' + post_id).find('.cwe-selected').prop('checked', true);
                                        });

                                        $.each(data.transfer_pending_ids, function( index, post_id ) {
                                            $('#wta_table_list_' + post_id).addClass('processing');
                                            $('#wta_table_list_' + post_id).addClass('processing-transfer');
                                        });

                                        var attr        = [];
                                        $('#bulk-transfer-modal').find('.product-attr-container').find('.product-attr-item').each(function(){
                                            if ( $(this).find('.product-attr-cb').prop('checked') ) {
                                                attr.push( $(this).find('.product-attr-cb').val() ) ;
                                            }
                                        });

                                        var hasDoneTransfer = false;
                                        if( $('.loading-estimate-time-container-user-'+WTAI_OBJ.current_user_id+'.loading-estimate-time-container-transfer.done').length ){
                                            hasDoneTransfer = true;
                                        }

                                        restartPollBackgroundTimer();
                                        maybe_remove_done_bulk_container();

                                        if( $('.loading-estimate-time-container-user-' + WTAI_OBJ.current_user_id ).length <= 0 ){
                                            //lets load a temp container
                                            loader_transfer_temp_container( data.transfer_product_ids.length, data.transfer_pending_ids );
                                        }
                                        
                                        var date = new Date();
                                        var offset = date.getTimezoneOffset();
                                        process_bulk_transfer( offset, attr, data.transfer_product_ids.length );
                                    }
                                }
                                else{
                                    refresh_loader_html();
                                }
                            }
                            else{
                                refresh_loader_html();
                            }

                            hasJobTransferQueue = 1;
                            hasJobQueue = 1;
                        }
                        
                        if( hasJobQueue == 1 ){                        
                            var timer = 60000;
                            if( hasJobTransferQueue == 1 ){
                                timer = 15000;
                            }

                            pollBackgroundTimer = setTimeout( pollBackgroundJobs, timer ); //lets poll every 15/60 seconds
                        }
                        else{
                            $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html('');
                            $('#loader-estimated-time').hide();
                            maybeReenablePendingBulkIds( data.pending_bulk_ids );
                        }
                    }
                    else{
                        //lets poll for jobs every 1 minute
                        refresh_loader_empty_html( data.pending_bulk_ids  );

                        //mayb hide and clear bulk popup if it is existing
                        pollBackgroundTimer = setTimeout( pollBackgroundJobs, 60000 ); //lets poll every 60 seconds
                    }

                    pollBackgroundAJAX = null;
                }
            });
        }
    }

    function refresh_loader_empty_html( all_pending_ids ){
        displayLoaderNotif( '', [], [], '0' );
        shouldHideGenerateLoader();
        maybeReenablePendingBulkIds( all_pending_ids );
    }

    function refresh_loader_html(){
        //bypass if bulk generate already ongoing
        if( bulkGenerateAJAX != null ){
            console.log('bypass refresh if bulk generate ongoing');
            return;
        }

        var show_hidden = 'yes';
        if( $('.loading-estimate-time-container-others.hidden').length > 0 ){
            show_hidden = 'no';
        }

        var wtai_nonce = get_product_bulk_nonce();

        var data = {
            action : 'wtai_reload_loader_data',
            show_hidden : show_hidden,
            wtai_nonce : wtai_nonce,
        };

        if( reloadDataAJAX != null ){
            reloadDataAJAX.abort();
        }        

        reloadDataAJAX = $.ajax({
            type: 'GET',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data, 
            success: function(data) {
                if( data.html != '' ){
                    displayLoaderNotif( data.html, data.jobs_user_ids, data.job_loader_data, data.has_error );
                }
                else{
                    shouldHideGenerateLoader();
                }

                maybeReenablePendingBulkIds( data.all_pending_ids );

                reloadDataAJAX = null;
            }
        });
    }

    $(document).on('click', '.volume_difficulty-ico', function(){
        if( $(this).hasClass('disabled') ){
            return;
        }       

        $(this).closest('.sort-volume_difficulty-select').find('.volume-difficulty_dropdown').toggleClass('active');

        if( $(this).closest('.wta-keyword-analysis-content-wrap.suggested-keywords').length 
            && $(this).closest('.sort-volume_difficulty-select').find('.volume-difficulty_dropdown').hasClass('active') == true ){
            
            var suggested_height = $(this).closest('.wta-keyword-analysis-content-wrap.suggested-keywords').height();
            console.log('suggested_height', suggested_height);
            if( parseFloat( suggested_height ) < 300 ){
                $('.wta-keyword-analysis-content-bottom-section').addClass('add-spacer');
            }
            else{
                $('.wta-keyword-analysis-content-bottom-section').removeClass('add-spacer');
            }
        }
        else{
            $('.wta-keyword-analysis-content-bottom-section').removeClass('add-spacer');
        }
    });

    $(document).on('click', '.difficulty-filter-all', function(){
        var checkAll = $(this).is(':checked');
        $('.difficulty-filter').prop('checked', checkAll);

        $('.keyword-ideas-show-more-btn').attr('data-page-no', '1');

        getKeyWordIdeas('no', 'yes');        
    });

    $(document).on('click', '.difficulty-filter', function(){
        if( $('.difficulty-filter:checked').length >= 3 ){
            $('.difficulty-filter-all').prop('checked', true);
        }
        else{
            $('.difficulty-filter-all').prop('checked', false);
        }        
    });

    $(document).on('click', '.difficulty-filter, .volume-filter', function(){
        var table_parent = $(this).closest('.wtai-keyword-table');

        wtaKeywordScrollTimer = setTimeout(function() {
            keyword_analysis_filter( table_parent, 'yes' );
        }, 500);
    });

    function keyword_analysis_filter( table_parent, save_filter_and_sort ){
        var keyword_type = table_parent.attr('data-keyword-type');

        var difficultyFilter = [];
        table_parent.find('.difficulty-filter').each(function(){
            if( $(this).is(':checked') ){
                difficultyFilter.push( $(this).val() );
            }
        });

        var volumeFilter = 'all';
        if( table_parent.find('.volume-filter:checked').length ){
            volumeFilter = table_parent.find('.volume-filter:checked').val();
        }

        if( keyword_type == 'ranked' || keyword_type == 'competitor' ){
            if( difficultyFilter.length <= 0 ){
                difficultyFilter.push( 'NONE_SELECTED' );
            }

            var table_rows = table_parent.find('tbody tr.wtai-keyword-tr').toArray();

            //lets look at the table row data
            for (var i = 0; i < table_rows.length; i++) {
                var row_elem = $(table_rows[i]);
                var volume_filter_value = row_elem.find('td.col-volume').attr('data-filter-value');
                var difficulty_filter_value = row_elem.find('td.col-difficulty').attr('data-filter-value');

                var volume_filter_passed = false;
                if( volumeFilter != 'all' ){
                    if( volumeFilter == '0-10000' && volume_filter_value >= 0 && volume_filter_value <= 10000 ){
                        volume_filter_passed = true;
                    }
                    else if( volumeFilter == '10001-50000' && volume_filter_value >= 10001 && volume_filter_value <= 50000 ){
                        volume_filter_passed = true;
                    } else if( volumeFilter == '50001' && volume_filter_value >= 50001 ){
                        volume_filter_passed = true;
                    }
                }
                else{
                    volume_filter_passed = true;
                }

                if( difficultyFilter.includes(difficulty_filter_value) && volume_filter_passed ){
                    // filter passed
                    $(table_rows[i]).removeClass('no-match');
                }
                else{
                    $(table_rows[i]).addClass('no-match');
                }

                //console.log('filter value volume: ' + volume_filter_value + " > difficulty: " + difficulty_filter_value);
            }

            // maybe sort the fields if sort was selected
            var sort_field = table_parent.attr('data-sort-field');
            var sort_direction = table_parent.attr('data-sort');
            var th_index = null;
            if( sort_field == 'relevance' ){
                th_index = table_parent.find('thead th.col-keyword');
            }
            else{
                th_index = table_parent.find('thead th.col-' + sort_field);
            }

            sort_static_keyword_table( table_parent, th_index, sort_direction );

            if( save_filter_and_sort == 'yes' ){
                save_keyword_analysis_sort_filter( keyword_type );
            }

            shouldActivateKeywordFilter( keyword_type );
        }
        else{
            //suggested
            keyword_analysis_sort_filter_ajax( keyword_type, 'no', save_filter_and_sort );
        }
    }

    function maybeDisableKeywordInput(){
        var maxKeyword = $('.wta-keyword-filter-wrapper #maxnum_keywords').val();
        var keywordNum = $('.wtai-keyword-table-your-keywords tbody tr').length;

        if ( parseInt( keywordNum ) >= parseInt( maxKeyword ) ) {
            $('.wta-keyword').find('.wta-keyword-input').val('');
            $('.wta-keyword').find('.wta-keyword-input').prop('disabled', true);
            show_keyword_input_tooltip('show');

            $('.wta-your-keyword-ideas .keyword-action-button').addClass('disabled');
        }
        else{
            $('.wta-keyword-input').prop('disabled', false );
            show_keyword_input_tooltip('hide');

            $('.wta-your-keyword-ideas .keyword-action-button').removeClass('disabled');
        }
    }

    function updateKeywordCount(){
        //update count in drawer
        var sa_keywords = [];
        $('.wta-keyword-analysis-options-wrap .target-keywords-list-wrapper .result').each(function(){
            var keyword = $(this).find('.keyword-name').text();
            if( keyword ){
                sa_keywords.push( keyword );
            }
        });

        var keywordCount = sa_keywords.length;

        $('.keyword-max-count-wrap-popin .keyword-count').text( keywordCount );

        //update count in left post data column
        var sa_keywords = [];
        $('.postbox-container .target-keywords-list-wrapper .result').each(function(){
            var keyword = $(this).find('.keyword-name').text();
            if( keyword ){
                sa_keywords.push( keyword );
            }
        });

        var keywordCount = sa_keywords.length;
        $('.keyword-max-count-wrap-left .keyword-count').text( keywordCount );
    }

    $(document).on('click', '.btn-close-error-msge', function(){
        $(this).closest('.error-msg').addClass('fadeOut');
        setTimeout(function(){
            $('.wta-keyword .error-msg').remove();
        }, 500);
    });
    
    $(document).on('click', '.keyword-ideas-show-more-btn', function(e){
        e.preventDefault();

        var pageNo = $(this).attr('data-page-no');
        var nextPageNo = parseInt( pageNo ) + 1;
        $(this).attr('data-page-no', nextPageNo);

        getKeyWordIdeas( 'no', 'yes', 'yes' );
    });

    function dont_show_bulk_generate_popup(status) {
        if( status == 'true' ) {
            value = 1;
        } else {
            value = 0;
        }

        var wtai_nonce = get_product_bulk_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_user_bulk_generate_popup_check',
                value: value,
                wtai_nonce: wtai_nonce,
            },
            success: function() {
            }
        });
    }

    $(document).on('click', '#dont_show_bulk_generate_popup', function(){
        if(this.checked) {
            $('.product-textfields-container .product-attr-item .product-attr-cb').each(function(){
                if( $(this).is(':checked') == false ){
                    $(this).trigger('click');
                }
            });
            $('.product-textfields-container .product-attr-item .product-attr-cb').prop('disabled', true);
            $('.product-textfields-container .label-select-all-wrap .product-cb-all').prop('disabled', true);

            var bulkGenerateCredit = getBulkGenerateCreditCount();

            var credLabel = WTAI_OBJ.creditLabelPlural;
            if( parseInt( bulkGenerateCredit ) == 1 ){
                credLabel = WTAI_OBJ.creditLabelSingular;
            }
            
            dont_show_bulk_generate_popup('true');

            $('.bulk-generate-action.modal').remove();
            html ='<a href="#" data-title="'+WTAI_OBJ.bulk_generate+'" onclick="goBulkGenerateDirect(this, event)" class="button action bulk-generate-action direct">'+$('#doaction').val()+'<span class="wta-credit-cost-wrap" style="display: none;" > (<span class="credvalue">' + bulkGenerateCredit + '</span> <span class="credLabel" >'+credLabel+'</span>)</span></a>';
            $( '.actions.bulkactions input#doaction' ).after( html );
            $('#wta_bulk_generate_ppopup').val(1);
        } 
        else {
            $('.product-textfields-container .product-attr-item .product-attr-cb').prop('disabled', false);
            $('.product-textfields-container .label-select-all-wrap .product-cb-all').prop('disabled', false);
            dont_show_bulk_generate_popup('false');

            $('.bulk-generate-action.direct').remove();
            if ($('.bulk-generate-action').length == 0 ){
                var bulkGenerateCredit = getBulkGenerateCreditCount();

                var credLabel = WTAI_OBJ.creditLabelPlural;
                if( parseInt( bulkGenerateCredit ) == 1 ){
                    credLabel = WTAI_OBJ.creditLabelSingular;
                }

                html ='<a href="#" data-title="'+WTAI_OBJ.bulk_generate+'" data-modal="bulk-generate-modal" onclick="getProductAttr(this, this.event)" class="button action bulk-generate-action modal">'+$('#doaction').val()+'<span class="wta-credit-cost-wrap" style="display: none;" > (<span class="credvalue">' + bulkGenerateCredit + '</span> <span class="credLabel" >'+credLabel+'</span>)</span></a>';
                $( '.actions.bulkactions input#doaction' ).after( html );
                setTimeout(function(){
                    var checkbox = $('#TB_ajaxContent').find('.product-attr-container').find('.product-attr-cb:checked').length;
                    if ( checkbox > 0  ){
                        $('#TB_ajaxContent').find('#generate-bulk-btn').removeAttr('disabled');
                    }
                }, 1000);
            } 
            else {
                $('.bulk-generate-action').css('display','inline');    
            }
        }

        $( '.actions.bulkactions input' ).css('display','none');
    });

    window.goBulkGenerateDirect  = function(element, event) {
        event.preventDefault();

        var no_error = true;
        var errors = [];
        if( $('#wta_bulk_generate_ppopup').attr('data-tones') == '' ){
            no_error = false;
            errors.push( '<p>' + WTAI_OBJ.bulkDirectTonesError + '</p>' );
        }

        if( $('.wta-bulk-generate-error').length ){
            $('.wta-bulk-generate-error').remove();
        }

        if( ! no_error ){
            if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0  ){
                $('.writetext-table-list-wrapper' ).find('#message').remove();
            }
            $('<div id="message" class="error notice is-dismissible">'+errors.join('')+'</div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
            return;
        }

        var event_btn   = $(this);
        var post_ids    = [];
        $('#the-list').find('tr').each(function(){
            if ( $(this).find('.cwe-selected').prop('checked') ) {
                post_ids.push($(this).find('.cwe-selected').data('post-id'));
                $(this).find('.cwe-selected').prop('disabled', true );
                $(this).addClass('processing');
            }
        });
        
        $('.global-loader').addClass('is-active');
        event_btn.prop('disabled', true);

        var queueAPI = 0;
        var bulkOneOnly = 0;
        if( post_ids.length == 1 ){
            queueAPI = 1;
            bulkOneOnly = 1;
        }

        var creditCountNeeded = $('.bulk-generate-action.direct .credvalue').text();
        
        var wtai_nonce = get_product_bulk_nonce();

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
            wtai_nonce : wtai_nonce
        };

        data['fields'] =  $('#wta_bulk_generate_ppopup').attr('data-textfields');
        data['attr_fields'] =  $('#wta_bulk_generate_ppopup').attr('data-productattr');
        data['tones'] =  $('#wta_bulk_generate_ppopup').attr('data-tones');

        if( $('#wta_bulk_generate_ppopup').attr('data-audiences') != '' ){
            data['audiences'] =  $('#wta_bulk_generate_ppopup').attr('data-audiences');
        }
        
        data['styles'] = $('#wta_bulk_generate_ppopup').attr('data-style');
        data['product_description_length_min'] = $('#wta_bulk_generate_ppopup').attr('data-pdesc_length_min');
        data['product_description_length_max'] = $('#wta_bulk_generate_ppopup').attr('data-pdesc_length_max');
        data['product_excerpt_length_min'] = $('#wta_bulk_generate_ppopup').attr('data-pexcerpt_length_min');
        data['product_excerpt_length_max'] = $('#wta_bulk_generate_ppopup').attr('data-pexcerpt_length_max');

        if ( no_error ){
            restartPollBackgroundTimer();
            maybe_remove_done_bulk_container();

            //lets load temp notif data
            if( $('.loading-estimate-time-container-user-' + WTAI_OBJ.current_user_id ).length <= 0 ){
                //lets load a temp container
                loader_generate_temp_container( post_ids.length, post_ids );
            }

            bulkGenerateOngoing = true;
            bulkGenerateOngoingIDs = post_ids;

            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: data,
                beforeSend: function() {
                    maybe_disable_bulk_actions( '1' );

                    $('#TB_closeWindowButton').click();
                },
                success: function( data ){
                    if( data.access ){
                        if ( data.message ) {
                            if ( data.message == 'expire_token' ){
                                if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0  ){
                                    $('.writetext-table-list-wrapper' ).find('#message').remove();
                                }
                                $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                            } else {
                                if ( $('.writetext-table-list-wrapper' ).find('#message').length > 0  ){
                                    $('.writetext-table-list-wrapper' ).find('#message').remove();
                                }
                                $('<div id="message" class="wta-bulk-generate-error error notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );
                            }

                            $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html('');
                            $('#loader-estimated-time').hide();
                            maybeReenablePendingBulkIds( [] );
                        } else {
                            if( window.WTAStreamConnected == false ){
                                if ( typeof data.results.requestId !== 'undefined' ) {
                                    process_bulk_generate( data.results.requestId );
                                } 
                                else if ( post_ids.length == 1 ){
                                    process_bulk_generate( '' );
                                }
                            }
                        }
                    } else {
                        var message = '<p>'+WTAI_OBJ.access_denied+'</p>';    
                        var class_name = 'error notice wta-bulk-generate-error ';
                        if ( message ){
                            $('<div id="message" class="'+class_name+' is-dismissible">'+message+'</div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        }

                        $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html('');
                        $('#loader-estimated-time').hide();
                        maybeReenablePendingBulkIds( [] );
                    }                      
                }
            }); 
        }
    };

    function maybe_disable_bulk_actions( disable_transfer_feature = '1' ){
        $('#bulk-action-selector-top').prop('disabled', true );
        $('.bulkactions .action').addClass('disabled'); //added

        $('.cwe-action-button.generate').addClass('disabled_button' );
        $('.cwe-action-button.transfer').addClass('disabled_button' );
        $('.wta-bulkactions-wrap #doaction').addClass('disabled');
        $('.wta-bulkactions-wrap .bulk-generate-action').addClass('disabled');

        if( disable_transfer_feature == '1' ){
            $('button.transfer_feature').addClass('disabled_button' );
        }
    }   

    $(document).on('click', '.loading-actions-show-hide-cta', function(e){
        e.preventDefault();

        var type = $(this).attr('data-type');
        if( type == 'show' ){
            $('.bulk-minimized-wrapper').addClass('hidden');
            $('.bulk-popup-wrapper').removeClass('hidden');
        }
        else{
            $('.bulk-popup-wrapper').addClass('hidden');
            $('.bulk-minimized-wrapper').removeClass('hidden');
        }
    });
    
    if( $('.writetext-table-list-wrapper').length > 0 || $('.writetext-table-list-wrapper').is(':visible')){
        $('body').addClass('wta-page-list');
    } 

    var winH = $(window).height();
    var winW= $(window).width();
    var targetElement = $('#startSticky').position().top + 32;
    if( winW >= 1200){
        var stickyHeight = winH - targetElement;
        if( $('.wta-footer-wrap').length ){
            var stickyFooterHeight = $('.wta-footer-wrap').height() + 20;
            
            stickyHeight = winH - targetElement - stickyFooterHeight;
        }

        $('#startSticky').css('max-height',stickyHeight + 'px');
    }
    else{
        $('#startSticky').css('max-height','100%');
    }
    
    $(window).resize(function() {
        var targetElement = $('#startSticky').position().top + 32;
        var winH = $(window).height();
        var winW= $(window).width();
        
        if( winW >= 1200){
            var stickyHeight = winH - targetElement;
            if( $('.wta-footer-wrap').length ){
                var stickyFooterHeight = $('.wta-footer-wrap').height() + 20;
                
                stickyHeight = winH - targetElement - stickyFooterHeight;
            }
            
            $('#startSticky').css('max-height',stickyHeight + 'px');
        }
        else{
            $('#startSticky').css('max-height','100%');
        }
    });


    $(document).on('click', '#product-generate-completed.loader-generate .loading-button-action', function(){
        popupGenerateCompleted('hide');
    });
    $(document).on('click', '#product-generate-completed-bulk.loader-generate-bulk .loading-button-action', function(){
        popupGenerateCompleted('hide');
    });
    function loader_transfer_temp_container( total, postIDs ){
        var tempHtml = WTAI_OBJ.transfer_temp_html;

        tempHtml = tempHtml.replace( '{{startProductCount}}', 0 );
        tempHtml = tempHtml.replace( '{{endProductCount}}', total );
        tempHtml = tempHtml.replace( '{{dataProductIDs}}', postIDs.join(',') );

        //display temp bulk
        if( $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').length ){
            $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').prepend( tempHtml );
        }
        else{
            $('#loader-estimated-time .bulk-popup-wrapper').prepend( '<div class="wta-job-list-wrapper">' + tempHtml + '</div>' );
        }      

        $('#loader-estimated-time .bulk-minimized-label').removeClass('done');
        $('#loader-estimated-time .bulk-minimized-label').addClass('ongoing');
        $('#loader-estimated-time .bulk-minimized-label .bulkgeneratechecklabelwrap').html( WTAI_OBJ.bulkGeneratempOngoingText );

        $('#loader-estimated-time .bulk-minimized-wrapper').addClass('hidden');
        $('#loader-estimated-time .bulk-popup-wrapper').removeClass('hidden');

        $('#loader-estimated-time').show();

        handleLoaderNotifShowDisplay();
    }

    function loader_generate_temp_container( total, postIDs ){
        var tempHtml = WTAI_OBJ.generate_temp_html;
        tempHtml = tempHtml.replace( '{{startProductCount}}', 0 );
        tempHtml = tempHtml.replace( '{{endProductCount}}', total );
        tempHtml = tempHtml.replace( '{{dataProductIDs}}', postIDs.join(',') );

        //display temp bulk
        if( $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').length ){
            $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').prepend( tempHtml );
        }
        else{
            $('#loader-estimated-time .bulk-popup-wrapper').prepend( '<div class="wta-job-list-wrapper">' + tempHtml + '</div>' );
        }      

        $('#loader-estimated-time .bulk-minimized-label').removeClass('done');
        $('#loader-estimated-time .bulk-minimized-label').addClass('ongoing');
        $('#loader-estimated-time .bulk-minimized-label .bulkgeneratechecklabelwrap').html( WTAI_OBJ.bulkGeneratempOngoingText );

        $('#loader-estimated-time .bulk-minimized-wrapper').addClass('hidden');
        $('#loader-estimated-time .bulk-popup-wrapper').removeClass('hidden');

        $('#loader-estimated-time').show();

        handleLoaderNotifShowDisplay();
    }

    function handleLoaderNotifShowDisplay(){
        shouldHideGenerateLoader();
    }

    function displayLoaderNotif( html, jobs_user_ids, job_loader_data, has_error ){
        
        if( $('.loading-estimate-time-container-temp').length > 0 ){
            $('.loading-estimate-time-container-temp').removeClass('loading-estimate-time-container-temp');
        }        

        if( $('body.open-single-slider').length > 0 ){
            var singleOpen = 'single';
            if( $('.bulk-minimized-wrapper').hasClass('hidden') ){
                singleOpen = 'grid';
            }

            $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html( html );
            bulk_popup_position(singleOpen);
        }
        else{
            $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper').html( html );
        }

        //handle minimize message and icon
        if(  $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper .loading-estimate-time-container.ongoing').length > 0 ){
            $('#loader-estimated-time .bulk-minimized-label').removeClass('bulk-error');
            $('#loader-estimated-time .bulk-minimized-label').removeClass('done');
            $('#loader-estimated-time .bulk-minimized-label').addClass('ongoing');
            $('#loader-estimated-time .bulk-minimized-label .bulkgeneratechecklabelwrap').html( WTAI_OBJ.bulkGeneratempOngoingText );
        }
        else{
            $('#loader-estimated-time .bulk-minimized-label').removeClass('ongoing');
            $('#loader-estimated-time .bulk-minimized-label').removeClass('bulk-error');
            $('#loader-estimated-time .bulk-minimized-label').addClass('done');
            $('#loader-estimated-time .bulk-minimized-label .bulkgeneratechecklabelwrap').html( WTAI_OBJ.bulkGeneratempDoneText );
        }

        if( has_error == '1' ){
            $('#loader-estimated-time .bulk-minimized-label').removeClass('ongoing');
            $('#loader-estimated-time .bulk-minimized-label').removeClass('done');
            $('#loader-estimated-time .bulk-minimized-label').addClass('bulk-error');
        }

        handleDismissAllDisplay();

        $('#loader-estimated-time').show();

        handleLoaderNotifShowDisplay();
    }

    function handleDismissAllDisplay(){
        //display ok all if applicable
        var okCtr = 0;
        $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper .loading-estimate-time-container').each(function(){
            if( $(this).find('.bulk-generate-submit').length > 0 ){
                okCtr++;
            }
            if( $(this).find('.action-bulk-transfer').length > 0 && $(this).find('.action-bulk-transfer').is(':visible') ){
                okCtr++;
            }
        });
 
        if(  $('#loader-estimated-time .bulk-popup-wrapper .wta-job-list-wrapper .loading-estimate-time-container.done').length > 1 || okCtr > 1 ){
            $('#loader-estimated-time .ok-all-wrap').removeClass('hidden');
        }
        else{
            $('#loader-estimated-time .ok-all-wrap').addClass('hidden');
        }
    }

    function restartPollBackgroundTimer(){
        if( typeof pollBackgroundTimer != 'undefined' ){
            clearTimeout( pollBackgroundTimer );
        }

        if (  $('#loader-estimated-time').is(':visible') ) {
            pollBackgroundTimer = setTimeout( pollBackgroundJobs, 5000 );
        }

        //lets abort current ajax for bulk processes
        if( pollBackgroundAJAX != null ){
            pollBackgroundAJAX.abort();
        }

        if( reloadDataAJAX != null ){
            reloadDataAJAX.abort();
        }   

        if( bulkGenerateAJAX != null ){
            bulkGenerateAJAX.abort();
        }

        if( transferGridAJAX != null ){
            transferGridAJAX.abort();
        }
    }

    function maybeReenablePendingBulkIds( pendingPostIds ){
        if( does_user_have_ongoing_jobs() ){
            return;//bypass enable of generate or transfer buttons
        }

        if( pendingPostIds != null && pendingPostIds.length > 0 ){
            $('#the-list tr').each(function(){
                var postID = $(this).attr('data-id');

                if( pendingPostIds.includes( postID ) ){
                    $(this).find('.cwe-selected').prop('checked', false );
                    $(this).find('.cwe-selected').prop('disabled', true );
                    $(this).find('.cwe-action-button.generate').addClass('disabled_button');
                    $(this).find('.cwe-action-button.transfer').addClass('disabled_button');
                    $(this).find('button.transfer_feature').removeClass('disabled_button' );
                    $(this).addClass('processing');

                    //maybe handle if it is for transfer then we should add class processing to it
                }
                else{
                    $(this).find('.cwe-selected').prop('disabled', false );
                    $(this).find('.cwe-action-button.generate').removeClass('disabled_button');
                    $(this).find('.cwe-action-button.transfer').removeClass('disabled_button');
                    $(this).find('button.transfer_feature').removeClass('disabled_button' );
                    $(this).removeClass('processing');
                    $(this).removeClass('processing-transfer');
                }
            });

            $('.wp-list-table').attr('data-bulk-ids', pendingPostIds.join(','));
        }
        else{
            //enable bulk actions
            //remove disabled bulk buttons
            $('#bulk-action-selector-top').prop('disabled', false );
            $('.bulkactions .action').removeClass('disabled'); //added
            
            $('.wta-bulkactions-wrap #doaction').removeClass('disabled');
            $('.wta-bulkactions-wrap .bulk-generate-action').removeClass('disabled');
            $('#the-list tr .cwe-selected').prop('disabled', false );

            $('.cwe-action-button.generate').removeClass('disabled_button');
            $('.cwe-action-button.transfer').removeClass('disabled_button');
            $('button.transfer_feature').removeClass('disabled_button' );
            $('#the-list tr').removeClass('processing');
            $('#the-list tr').removeClass('processing-transfer');

            $('.wp-list-table').attr('data-bulk-ids', '');
        }        

        if( $('#the-list .cwe-selected:checked').length <= 0 ){
            $('.cb-select-all-1').prop('checked', false);
        }
    }
    function bulk_popup_position(pos){
        if( pos == 'single' ) {
            $('.bulk-minimized-wrapper').removeClass('hidden');
            $('.bulk-popup-wrapper').addClass('hidden');
        }
    }

    $(document).on('click', '.bulk-retry-link', function( e ){
        e.preventDefault();

        $('.global-loader').addClass('is-active');
        var requestID = $(this).attr('data-request-id');
        var wtai_nonce = get_product_bulk_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_retry_bulk_generate',
                requestID: requestID,
                wtai_nonce: wtai_nonce,
            },
            success: function(data) {
                if( data.html ){
                    displayLoaderNotif( data.html, data.jobs_user_ids, data.job_loader_data, data.has_error );
                }

                if( data.product_ids ){
                    $('#the-list tr').removeClass('processing');
                    $('#the-list tr .cwe-selected').prop('disabled', false);
                    $.each( data.product_ids, function( index_product_id, product_id ){
                        $('#the-list #wta_table_list_' + product_id).addClass('processing');
                        $('#the-list #wta_table_list_' + product_id + ' .cwe-selected').prop('disabled', true);
                    });
                }

                $('.global-loader').removeClass('is-active');
            }
        });
    });

    $(document).on('click', '#TB_window.modal_generate .product-textfields-container .product-attr-item', function(){
        bulkGenerateSaveTextFieldUserpreference();
    });

    function bulkGenerateSaveTextFieldUserpreference(){
        var fields = [];
        $('#TB_window.modal_generate .product-textfields-container .product-attr-item').each(function(){
            var cb = $(this).find('.product-attr-cb');
            if( cb.is(':checked') == true ){
                fields.push( cb.val() );
            }
        });

        WTAI_OBJ.userGenerateTextFields = fields;

        if( bulkGenerateTextFieldSaveAJAX != null ){
            bulkGenerateTextFieldSaveAJAX.abort();
        }

        var wtai_nonce = get_product_bulk_nonce();

        bulkGenerateTextFieldSaveAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_save_bulk_generate_text_field_user_preference',
                fields: fields.join(','),
                wtai_nonce: wtai_nonce
            },
            success: function() {
                
            }
        });
    }

    $(document).on('click', '#TB_window.modal_transfer .product-attr-container .product-attr-item', function(){
        save_transfer_fields_selected();
    });

    function save_transfer_fields_selected(){
        var fields = [];
        $('#TB_window.modal_transfer .product-attr-container .product-attr-item').each(function(){
            var cb = $(this).find('.product-attr-cb');
            if( cb.is(':checked') == true ){
                fields.push( cb.val() );
            }
        });

        if( bulkTransferTextFieldSaveAJAX != null ){
            bulkTransferTextFieldSaveAJAX.abort();
        }

        var wtai_nonce = get_product_bulk_nonce();

        bulkTransferTextFieldSaveAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_save_bulk_transfer_text_field_user_preference',
                fields: fields.join(','),
                wtai_nonce: wtai_nonce
            },
            success: function() {
                
            }
        });
    }

    $('#current-page-selector').keypress(function(event){
        var pageNumber = $(this).val();
        if (event.keyCode === 13) {
            $('form.wp-table-list-filter').find('#filter-paged').val( pageNumber );
            $('form.wp-table-list-filter').submit();
        }
      });

    //check if url has specific parameters
    var urlParams = new URLSearchParams(window.location.search);
    var catParam = urlParams.get('cat');
    var post_statusParam = urlParams.get('post_status');
    if( catParam && !post_statusParam ) {
        $('.status-view').find('a').removeClass('current');
    }
    
    //Fixed Bulk action in firefox
    if( $('#bulk-action-selector-top').length > 0 ) {
        var wta_bulk_generate_ppopup = $('#wta_bulk_generate_ppopup').val();
        var selectedValue = $('#bulk-action-selector-top').val();
        switch( selectedValue ){
            case 'wta_Bulk_Generate':
                var bulkGenerateCredit = getBulkGenerateCreditCount();

                var credLabel = WTAI_OBJ.creditLabelPlural;
                if( parseInt( bulkGenerateCredit ) == 1 ){
                    credLabel = WTAI_OBJ.creditLabelSingular;
                }

                $('#doaction').hide();
                if ( wta_bulk_generate_ppopup ){
                    html ='<a href="#" data-title="'+WTAI_OBJ.bulk_generate+'" onclick="goBulkGenerateDirect(this, event)" class="button action bulk-generate-action direct">'+$('#doaction').val()+'<span class="wta-credit-cost-wrap" style="display: none;" > (<span class="credvalue">' + bulkGenerateCredit + '</span> <span class="credLabel" >'+credLabel+'</span>)</span></a>';
                } else {
                    html ='<a href="#" data-title="'+WTAI_OBJ.bulk_generate+'" data-modal="bulk-generate-modal" onclick="getProductAttr(this, this.event)" class="button action bulk-generate-action modal">'+$('#doaction').val()+'<span class="wta-credit-cost-wrap" style="display: none;" > (<span class="credvalue">' + bulkGenerateCredit + '</span> <span class="credLabel" >'+credLabel+'</span>)</span></a>';
                }
                $( '.actions.bulkactions input#doaction' ).after( html );
                break;
            case 'wta_Bulk_Transfer':
                $('#doaction').hide();
                html ='<a href="#" data-title="'+WTAI_OBJ.bulk_transfer+'" data-modal="bulk-transfer-modal" onclick=getProductAttr(this) class="button action bulk-generate-action">'+$('#doaction').val()+'</a>';
                $( '.actions.bulkactions input#doaction' ).after( html );
                break;
            default:
                $('#doaction').show();
                break;
        }
    }
    
    if( $('.keyword_location_code').length > 0 && false ) {        
        $(document).on('change', '.keyword_location_code', function(){
            if( $('.target-keywords-list-wrapper span').length > 0 ){
                $('.wta-keyword-button .wta-keyword-getdata-button').removeClass('disabled');
            }

            var product_id = $('#edit_post_id').attr('value');
            var location_code = $(this).val();

            if( $('.wta-keyword .error-msg').length ) {
                $('.wta-keyword .error-msg').remove();
            }

            var wtai_nonce = get_product_edit_nonce();

            $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: {
                    action: 'wtai_save_product_keyword_location_code',
                    product_id:  product_id,
                    location_code: location_code,
                    wtai_nonce: wtai_nonce
                },
                success: function() {
                    
                }
            });
        });
    }

    $(document).on('keyup', '.customToneText, .customStyleText', function(){
        var xval = $(this).val();
        var dataType = $(this).attr('data-type');
        var count = 0;
        var custom_tone_text = $(this).closest('.tone_and_styles_wrapper').find('input#customToneText').val();
        if( dataType == 'custom-tone' && custom_tone_text != '' ) {
            count = 1;
        } else {
            count = $(this).closest('.tone_and_styles_wrapper').find('input[type="radio"]:checked').length;
        }

        if( $(this).closest('.tone_and_styles_wrapper').hasClass( 'tone_and_style_form_wrapper' ) ){
            count += $(this).closest('.tone_and_styles_wrapper').find('input[type="radio"]:checked').length;
        }

        if( xval.trim() != '' ){
            if( dataType == 'tone' ){
                $(this).closest('.product-wrap').find('.product-cb').prop('checked', false);
                $(this).closest('label').find('.customToneCb').prop('checked', true);
                $(this).closest('.tone_and_styles_wrapper').find('.button-label').removeClass('warning'); 
                $('.product-tones-cb').removeClass('warning');
                $('.customToneCb').removeClass('warning');
                $(this).closest('.tone_and_styles_wrapper').find('.button-num').text(count);
            }
            if( dataType == 'style' ){
                $(this).closest('.product-wrap').find('.product-cb').prop('checked', false);
                $(this).closest('.product-wrap').find('.customStyleRefprod').prop('checked', false);
                $(this).closest('.product-wrap').find('.customStyleRefprodsel').val('');
                $(this).closest('label').find('.customStyleCb').prop('checked', true);
                $('.product-styles-cb').removeClass('warning');
            }
        } else {
            if( dataType == 'tone' ){
                if ( $('.wp-filter .product-tones-wrap').find('.product-cb:checked').length <= 0 ){
                    $(this).closest('.tone_and_styles_wrapper').find('.button-label').addClass('warning'); 
                    $(this).closest('.tone_and_styles_wrapper').find('.button-num').text('0');
                } else {
                    $(this).closest('.product-wrap').find('.product-cb').prop('checked', false);
                }
            }
        }
    });

    $(document).on('click', '.wp-filter .product-tonestyles-container input[type="checkbox"]', function() {
        var cb = $(this);
        var selected = cb.closest('.product_not_all_trigger').find('input[type="checkbox"]:checked').length;
        
        if( cb.hasClass('wta-highlight-incorrect-pronouns-cb') ){
            return;
        }

        var dataType = $(this).attr('data-type');

        if ( typeof dataType === 'undefined' || dataType === '' || dataType != 'custom-tone' ) {
            if( $(this).closest('.tone_and_styles_wrapper').find('input.customToneCb').is(':disabled') == false ){
                $(this).closest('.tone_and_styles_wrapper').find('input.customToneCb').prop('checked', false);
                $(this).closest('.tone_and_styles_wrapper').find('.customToneText').val('');
                $(this).closest('.tone_and_styles_wrapper').find('.wta-char-count-wrap .char-count').text('0');
            }
        }

        var count = 0;
        if( dataType == 'custom-tone' ) {
            count = 1;
        } else {
            count = $(this).closest('.tone_and_styles_wrapper').find('input[type="checkbox"]:checked').length;
            $('.customToneText').removeClass('warning');
        }

        if( $(this).closest('.tone_and_styles_wrapper').hasClass( 'tone_and_style_form_wrapper' ) ){
            count += $(this).closest('.tone_and_styles_wrapper').find('input[type="radio"]:checked').length;
        }

        $(this).closest('.tone_and_styles_wrapper').find('.button-num').text(count); 
        
        if( selected > 0 ) {
            cb.closest('.product_not_all_trigger').find('input[type="checkbox"]').removeClass('warning'); 
            $(this).closest('.tone_and_styles_wrapper').find('.button-label').removeClass('warning'); 
        } else {
            if( $(this).hasClass('product-audiences-cb') ){
                //do not check required if audience
            }
            else{
                cb.closest('.product_not_all_trigger').find('input[type="checkbox"]').addClass('warning'); 
                $(this).closest('.tone_and_styles_wrapper').find('.button-label').addClass('warning'); 
            }
        }

        set_disallowed_combinations_single();
        save_tones_style_user_preference( dataType );
    });

    
    $(document).on('blur', '.customToneText, .customStyleText', function(){
        if( $(this).val().trim() == '' ){
            $(this).addClass('warning');
        } else {
            $(this).removeClass('warning'); 
        }

        var type = $(this).attr('data-type');

        set_disallowed_combinations_single();
        save_tones_style_user_preference( type );
    });

    $(document).on('change', '.product-tonestyles-container input[type="radio"]', function() {
        var dataType = $(this).attr('data-type');

        if ( typeof dataType === 'undefined' || dataType === '' || ( dataType != 'custom-style' && dataType != 'custom-style-refprod' ) ) {
            $(this).closest('.tone_and_styles_wrapper').find('input.customStyleCb').prop('checked', false);
            $(this).closest('.tone_and_styles_wrapper').find('.customStyleText').val('');
            $(this).closest('.tone_and_styles_wrapper').find('.customStyleText').removeClass('warning');
            $(this).closest('.tone_and_styles_wrapper').find('.char-count').text('0');

            $(this).closest('.product-wrap').find('.selectize-input').removeClass('warning');
            
        } else if ( dataType == 'custom-style' ) {
            $(this).closest('.product-wrap').find('.product-cb').prop('checked', false);
            $(this).closest('.product-wrap').find('.selectize-input').removeClass('warning');
            
        } else if ( dataType == 'custom-style-refprod' ) {
            $(this).closest('.product-wrap').find('.product-cb').prop('checked', false);
            $(this).closest('.tone_and_styles_wrapper').find('input.customStyleCb').prop('checked', false);
            $(this).closest('.tone_and_styles_wrapper').find('.customStyleText').val('');
            $(this).closest('.tone_and_styles_wrapper').find('.customStyleText').removeClass('warning');
        }

        set_disallowed_combinations_single();
        save_tones_style_user_preference( dataType );
    });
    
    $(document).on('change', '.customStyleRefprod', function(){
        if( $('.writetext-metabox-product_description .text-count-details .wt-reference-count-main-wrap').length ){
            $('.writetext-metabox-product_description .text-count-details .wt-reference-count-main-wrap').remove();
        }
        if( $('.writetext-metabox-product_excerpt .text-count-details .wt-reference-count-main-wrap').length ){
            $('.writetext-metabox-product_excerpt .text-count-details .wt-reference-count-main-wrap').remove();
        }

        if ( $(this).is(':checked') ){
            $('.wta-cta-type-label').text( WTAI_OBJ.generateCTAText );
            
            $(this).closest('.refproduct_form_wrapper').find('.customStyleRefprodsel').removeClass('disabled');
            $(this).closest('.refproduct_form_wrapper').find('.customStyleRefprod').prop('checked', true);
            $(this).closest('.postbox-process').find('.button-label').addClass('disabled');
            $(this).closest('.postbox-process').find('.button-label').removeClass('warning');

            $('.generate-wrapper .button-primary.toggle').addClass('disabled');
            $('.generate-wrapper .toggle-wrapper').removeClass('open');

            setTimeout(function() {
                updateToolTipForStyleTone( WTAI_OBJ.tooltipDisableToneStyleMessage1, 1 );      
                updateToolTipForAudience( WTAI_OBJ.tooltipDisableAudienceMessage1, 1 );      
                updateToolTipForReferenceProduct( '...', 0, 'full' );      
            }, 300);

            toggleRewriteDisabledTooltip( WTAI_OBJ.tooltipDisableRewriteMessage1, 0 );
        } 
        else {
            $(this).closest('.refproduct_form_wrapper').find('.customStyleRefprodsel').addClass('disabled');
            $(this).closest('.refproduct_form_wrapper').find('.customStyleRefprod').prop('checked', false);
            $(this).closest('.postbox-process').find('.button-label').removeClass('disabled');
            $(this).closest('.refproduct_form_wrapper').find('.selectize-input').removeClass('warning');

            $('.generate-wrapper .button-primary.toggle').removeClass('disabled');
            $('.generate-wrapper .toggle-wrapper').removeClass('open');

            setTimeout(function() {
                updateToolTipForStyleTone( WTAI_OBJ.tooltipDisableToneStyleMessage1, 0 );      
                updateToolTipForAudience( WTAI_OBJ.tooltipDisableAudienceMessage1, 0 );     
                updateToolTipForReferenceProduct( '...', 0, 'full' );       
            }, 300);

            toggleRewriteDisabledTooltip( WTAI_OBJ.tooltipDisableRewriteMessage1, 1 );
        }   

        //disable alt images for rewrite and reference product
        //disable_alt_images_for_reference_and_rewrite();

        //display of reference count
        display_reference_product_count();

        //update generate all credit count
        updateReferenceButtonCreditCount();


    });

    $(document).on('click', '.customToneCb', function(){
        if ( $(this).is(':checked') ){
            $(this).closest('.product-wrap').find('.product-cb').prop('checked', false);
        }         
    });

    $(document).on('click', '.customToneCb, .customStyleCb', function(){
        set_disallowed_combinations_single();
    });

    function save_tones_style_user_preference( data_type ) {
        var tones,style,customToneCb,customToneText,customStyleCb,customStyleText,customStyleRefprod,customStyleRefprodsel = '';

        var tones = [];
        $('.postbox-process .product-tones-wrap .product-item').each(function() {
            var cb = $(this).find('.product-cb');
            if (cb.is(':checked') == true) {
                var value = cb.val();
                tones.push(value);
            }
        });

        var customToneCb = $('.tone_and_styles_wrapper').find('input.customToneCb');
        var customToneText = $('.tone_and_styles_wrapper').find('input#customToneText').val();
        if( customToneCb.is(':checked') == true ){
            customToneCb = customToneCb.val();
            customToneText = customToneText;
            tones = [];
        } else {
            customToneCb = '';
            customToneText = '';
        }

        var style_radio = $('.postbox-process .product-styles-wrap').find('input:checked').val();

        if( style_radio == 'wtaCustom' || style_radio == 'wtaRefprod' ) {
            style = '';
            if( style_radio == 'wtaCustom' ) {
                customStyleCb = style_radio;
                customStyleText = $('.tone_and_styles_wrapper').find('input#customStyleText').val();
            } else if ( style_radio == 'wtaRefprod' ) {
                customStyleRefprod = style_radio;
                customStyleRefprodsel = $('.tone_and_styles_wrapper').find('select.customStyleRefprodsel').val();
            }
        } else {
            style = style_radio;
        }

        //audiences
        var audiences = [];
        $('.postbox-process .product-audiences-wrap .product-item').each(function() {
            var cb = $(this).find('.product-cb');
            if (cb.is(':checked') == true) {
                var value = cb.val();
                audiences.push(value);
            }
        });

        var wtai_nonce = get_product_edit_nonce();
       
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_save_tones_styles_option_user_preference',
                wtai_installation_tones: tones.join(','),
                wtai_installation_styles: style,
                audiences: audiences.join(','),
                customToneCb: customToneCb,
                customToneText: customToneText,
                customStyleCb: customStyleCb,
                customStyleText: customStyleText,
                customStyleRefprod: customStyleRefprod,
                customStyleRefprodsel: customStyleRefprodsel,
                wtai_nonce: wtai_nonce
            },
            success: function( data ) {
                if( data.is_premium != '1' ){
                    if( data_type == 'tones' ){
                        $('.tone_and_styles_wrapper').find('input#customToneText').val('');
                    }

                    if( data_type == 'styles'  ){
                        $('.tone_and_styles_wrapper').find('input#customStyleText').val('');
                    }
                }
            }
        });
    }

    $(document).on('click', '.generate-wrapper.postbox-process-wrapper .toggle', function(){
        if( $(this).hasClass('disabled') || $(this).hasClass('generating') ){
            return;
        }
        $(this).parent().toggleClass('open');
    });
    
    //get bulk generate credit count
    function getBulkGenerateCreditCount(){
        var selectedBulkProducts = $('.writetext-table-list-wrapper #the-list .cwe-selected:checked').length;
        var creditCounts = WTAI_OBJ.creditCounts;
        var generationCreditCounts = creditCounts['generationParsed'];
        var generateTextFields = WTAI_OBJ.userGenerateTextFields;
        var generationLimitVars = WTAI_OBJ.generationLimitVars;

        var wordsPerCredit = parseInt( generationLimitVars.wordsPerCredit );

        //check if we have a reference product
        var referenceProductID = '';
        var refDescCharLength = 0;
        var refExcerptCharLength = 0;
        var refDescWordLength = 0;
        var refExcerptWordLength = 0;
        var bulk_generation_type = 'generate';
        if( $('#bulkcustomStyleRefprod').is(':checked')) {
            var referenceProductData = $('select.bulkcustomStyleRefprodsel').val();

            if( referenceProductData != '' ){
                var referenceProductArr = referenceProductData.split('-');
                referenceProductID = referenceProductArr[0];

                refDescCharLength = referenceProductArr[5];
                refExcerptCharLength = referenceProductArr[6];

                refDescWordLength = referenceProductArr[3];
                refExcerptWordLength = referenceProductArr[4];

                bulk_generation_type = 'reference';
            }
        }

        var totalCreditBulk = 0;
        var altTextSelected = false;
        if( generateTextFields.length > 0 ){
            if( bulk_generation_type == 'generate' ){
                $.each(generateTextFields, function( index, text_type ){
                    if( text_type == 'product_description' || text_type == 'product_excerpt' ){
                        //get max word count for product description and product excerpt
                        var max_word_length = 0;
                        
                        //console.log("is found tb custom: " + text_type + " > " + $('#' + text_type + '_length_max.bulk-product-max-length').length);
                        
                        if ( $('#' + text_type + '_length_max.bulk-product-max-length').length > 0 ){
                            max_word_length = $('#' + text_type + '_length_max.bulk-product-max-length').val();
                        }
                        else{
                            if( text_type == 'product_description' ){
                                max_word_length = generationLimitVars.prodDescMaxWordLength;
                            }
                            else if( text_type == 'product_excerpt' ){
                                max_word_length = generationLimitVars.prodExcerptMaxWordLength;
                            }
                        }
                        
                        max_word_length = parseInt( max_word_length );

                        var creditMultiplier = parseInt( generationCreditCounts[text_type] ); //this is the generation/base
                        var generationTier = parseInt( creditCounts['generationTierParsed'][text_type] ); 
                        var creditNeededForMax = Math.ceil( max_word_length / wordsPerCredit ); //this is the tier level

                        //console.log("datatype bulk generate: " + text_type +" > max word length: " + max_word_length + " > base: " + creditMultiplier + " > generationTier: " + generationTier + " > tierLevel: " + creditNeededForMax);

                        //new formula: new credit cost = base / generation + (generationTier * tier level)
                        var initialCreditNeeded = creditMultiplier + ( generationTier * creditNeededForMax );
                        totalCreditBulk += initialCreditNeeded;
                    }
                    else if( text_type == 'alt_text' ){
                        altTextSelected = true;
                    }
                    else{                        
                        var creditMultiplier = parseInt( generationCreditCounts[text_type] );

                        totalCreditBulk += creditMultiplier;
                    }
                });
            }
            else if( bulk_generation_type == 'reference' ){
                $.each(generateTextFields, function( index, text_type ){
                    if( text_type == 'product_description' || text_type == 'product_excerpt' ){
                        //get max word count for product description and product excerpt
                        var max_word_length = 0;
                        if ( $('#' + text_type + '_length_max.bulk-product-max-length').length > 0 ){
                            max_word_length = $('#' + text_type + '_length_max.bulk-product-max-length').val();
                        }
                        else{
                            if( text_type == 'product_description' ){
                                max_word_length = generationLimitVars.prodDescMaxWordLength;
                            }
                            else if( text_type == 'product_excerpt' ){
                                max_word_length = generationLimitVars.prodExcerptMaxWordLength;
                            }
                        }
                        
                        max_word_length = parseInt( max_word_length );

                        var inputWordCount = 0;
                        var field_char_length = 0;
                        if( text_type == 'product_description' ){
                            field_char_length = refDescCharLength;
                            inputWordCount = refDescWordLength;
                        }
                        else if( text_type == 'product_excerpt' ){
                            field_char_length = refExcerptCharLength;
                            inputWordCount = refExcerptWordLength;
                        }

                        var creditMultiplier = parseInt( generationCreditCounts[text_type] ); //this is the generation/base
                        var generationTier = parseInt( creditCounts['generationTierParsed'][text_type] ); 
                        var creditNeededForMax = getReferenceCreditCount( field_char_length, max_word_length, inputWordCount ); //this is the tier level

                        //console.log("datatype bulk reference: " + text_type +" > max word length: " + max_word_length + " > field char length: " + field_char_length + " > base: " + creditMultiplier + " > generationTier: " + generationTier + " > tierLevel: " + creditNeededForMax);

                        //new formula: new credit cost = base / generation + (generationTier * tier level)
                        var initialCreditNeeded = creditMultiplier + ( generationTier * creditNeededForMax );
                        totalCreditBulk += initialCreditNeeded;
                    }
                    else if( text_type == 'alt_text' ){
                        altTextSelected = true;                        
                    }
                    else{
                        var creditMultiplier = parseInt( generationCreditCounts[text_type] );

                        totalCreditBulk += creditMultiplier;
                    }
                });
            }
        }
                
        var totalCreditsNeeded = 0;
        if( selectedBulkProducts > 0 && isNaN( totalCreditBulk ) == false ){
            totalCreditsNeeded = parseInt( selectedBulkProducts ) * parseInt( totalCreditBulk );
        }

        if( altTextSelected ){        
            // Compute credit needed when alt text for images is available
            var creditsPerAltText = parseInt( generationLimitVars.altText );
            var maxImageAltTextPerRequest = parseInt( generationLimitVars.maxImageAltTextPerRequest );
            if( $('.wp-list-table .cwe-selected:checked').length > 0 ){
                $('.wp-list-table .cwe-selected:checked').each(function() {
                    var totalAltImages = 0;
                    var totalAltRequest = 0;
                    var totalAltCreditsNeeded = 0;
                    var selected_post_id = $(this).attr('data-post-id');
                    var altImageIds = $(this).closest('tr').attr('data-image-ids');
                    var altImageIdsArray = [];
                    if( altImageIds != '' ){
                        altImageIdsArray = altImageIds.split(',');

                        totalAltImages += altImageIdsArray.length;

                        totalAltRequest = Math.ceil(totalAltImages / maxImageAltTextPerRequest);
                        totalAltCreditsNeeded = totalAltRequest * creditsPerAltText;
                    }

                    console.log( 'bulk generate text type: ALT TEXT for Product: ' + selected_post_id + ' > Image IDS (' + altImageIdsArray.length + '): ' + altImageIdsArray + ' > totalAltCreditsNeeded: ' + totalAltCreditsNeeded );

                    totalCreditsNeeded += totalAltCreditsNeeded;
                });                
            }            
        }

        return totalCreditsNeeded;
    }

    $('.writetext-table-list-wrapper #the-list .cwe-selected').on('click', function( e ){
        e.stopImmediatePropagation();
        e.stopPropagation();
        
        if( $('.bulk-generate-action .credvalue').length ){
            var bulkGenerateCredit = getBulkGenerateCreditCount();
            var credLabel = WTAI_OBJ.creditLabelPlural;
            if( parseInt( bulkGenerateCredit ) == 1 ){
                credLabel = WTAI_OBJ.creditLabelSingular;
            }
            $('.bulk-generate-action .credvalue').text( bulkGenerateCredit );
            $('.bulk-generate-action .credLabel').text( credLabel );
        }        

        var total_item_count = $('.writetext-table-list-wrapper #the-list .cwe-selected').length;
        var total_checked_count = $('.writetext-table-list-wrapper #the-list .cwe-selected:checked').length;

        setTimeout(function(){
            if( total_checked_count < total_item_count ){
                $('.wtai-list-table thead td.check-column input[type="checkbox"]').prop('checked', false);
                $('.wtai-list-table thead td.check-column input[type="checkbox"]').addClass('cb-all-not-checked');
            }
            else{
                $('.wtai-list-table thead td.check-column input[type="checkbox"]').prop('checked', true);
                $('.wtai-list-table thead td.check-column input[type="checkbox"]').addClass('cb-all-checked');
            }
        }, 100); 
    });

    $('.product-textfields-container .product-attr-item').on('click', function(){
        if( $('#generate-bulk-btn .credvalue').length ){
            
            var textFields = [];
            $('.product-textfields-container .product-attr-item').each(function(){
                if( $(this).find('.product-attr-cb').is(':checked') ){
                    textFields.push( $(this).find('.product-attr-cb').val() );
                }
            });

            var bulkGenerateCredit = 0;
            if( textFields.length > 0 ){
                WTAI_OBJ.userGenerateTextFields = textFields;

                var bulkGenerateCredit = getBulkGenerateCreditCount();
            }

            var credLabel = WTAI_OBJ.creditLabelPlural;
            if( parseInt( bulkGenerateCredit ) == 1 ){
                credLabel = WTAI_OBJ.creditLabelSingular;
            }
            
            $('.bulk-generate-action .credvalue').text( bulkGenerateCredit );
            $('#generate-bulk-btn .credvalue').text( bulkGenerateCredit );

            $('.bulk-generate-action .credLabel').text( credLabel );
            $('#generate-bulk-btn .credLabel').text( credLabel );
        }        
    });

    $('#cb-select-all-1').on('click', function(){
        setTimeout(function() {
            if( $('.bulk-generate-action .credvalue').length ){
                var bulkGenerateCredit = getBulkGenerateCreditCount();

                var credLabel = WTAI_OBJ.creditLabelPlural;
                if( parseInt( bulkGenerateCredit ) == 1 ){
                    credLabel = WTAI_OBJ.creditLabelSingular;
                }
                
                $('.bulk-generate-action .credvalue').text( bulkGenerateCredit );
                $('.bulk-generate-action .credLabel').text( credLabel );
            }    
        }, 300);
    }); 

    $(document).on('click', '.btn-rewrite-generate', function(e){
        e.preventDefault();

        $('.page-generate-all').attr('data-rewrite', '1');
        $('.generate-wrapper .toggle-wrapper').removeClass('open');

        $('.page-generate-all').trigger('click');
    }); 

    var oldSelectizeValue;
    var customRefProductChangeEvent = function(){
        $('.customStyleRefprodsel').addClass('disabled');

        return function() {
            var referenceProduct = arguments[0]; 
            
            if( referenceProduct ){
                $('.customStyleRefprodsel').removeClass('disabled');
                $('.customStyleRefprod').prop('disabled', false);
                $('.customStyleRefprod').prop('checked', true);
            } 

            var generationType = $('input[name="wta_cta_generate_type"]:checked').val();

            if( generationType == 'rewrite' ){
                $('.customStyleRefprodsel').addClass('disabled');
                $('.customStyleRefprod').prop('disabled', true);
                $('.customStyleRefprod').prop('checked', false);
            }

            //display of reference count
            display_reference_product_count();

            //update credit count based on reference product
            updateReferenceButtonCreditCount();
            
            oldSelectizeValue = null;
            this.blur();
        };
    };

    var customRefProductChangeEventBulk = function(){
        $('.bulkcustomStyleRefprodsel').addClass('disabled');
        return function() {
            var referenceProduct = arguments[0]; 
            if( referenceProduct ){
               $('.bulkcustomStyleRefprodsel').removeClass('disabled');
               $('#TB_ajaxContent').find('.product-tonestyles-container').find('label').addClass('disabled');
               $('#TB_ajaxContent').find('.product-tonestyles-container').find('input').addClass('disabled');
               $('#TB_ajaxContent').find('.product-tonestyles-container').find('input').attr('disabled','disabled');
            } 

            //update bulk credit count based on reference product
            updateReferenceBulkCreditCounts();
            
            oldSelectizeValue = null;
            this.blur();
        };
    };

    Selectize.define( 'preserve_on_blur', function( options ) {
        var self = this;
    
        options.text = options.text || function(option) {
            return option[this.settings.labelField];
        };
        
        this.onBlur = ( function() {
            var original = self.onBlur;  
            
            return function( e ) {
                // Capture the current input value
                var $input = this.$control_input;
                var inputValue = $input.val();
                
                // Do the default actions
                original.apply( this, e );
                
                // Set the value back                    
                this.setTextboxValue( inputValue );
            };                                
        } )();
    } );

    Selectize.define('infinite_scroll', function() {
        var self = this, page = 1;
        
        //$('.selectize-dropdown.customStyleRefprodsel').removeClass('wta-selectize-loading');
        self.infinitescroll = {
            onScroll: function() {
                var scrollBottom = self.$dropdown_content[0].scrollHeight - (self.$dropdown_content.scrollTop() + self.$dropdown_content.height());
                
                if(scrollBottom < 400){
                    var query = JSON.stringify({
                        search: self.lastValue,
                        page: page
                    });
            
                    self.$dropdown_content.off('scroll');
                    self.onSearchChange(query);
                } 
            }
        };
    
        self.onFocus = (function() {
            var original = self.onFocus;
    
            return function() {
                var query = JSON.stringify({
                    search: self.lastValue,
                    page: page
                });
    
                original.apply(self, arguments);
                self.onSearchChange(query);
            };
        })();
    
        self.onKeyUp = function(e) {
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
    
       self.on('load',function(){
            page++;
            self.$dropdown_content.on('scroll', self.infinitescroll.onScroll);
        });

    });

    Selectize.define( 'no_results', function( options ) {
        var self = this;
      
        options = $.extend({
          message: WTAI_OBJ.searchNoResult,
      
          html: function(data) {
            return (
              '<div class="selectize-dropdown ' + data.classNames + '">' +
                '<div class="selectize-dropdown-content">' +
                  '<div class="no-results">' + data.message + '</div>' +
                '</div>' +
              '</div>'
            );
          }
        }, options );
      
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
      
          return function ( e ) {
            original.apply( self, arguments );
            if ( e.keyCode === 27 ) {
              this.$empty_results_container.hide();
            }
          };
        })();
      
        self.onBlur = (function () {
          var original = self.onBlur;
      
          return function () {
            original.apply( self, arguments );
            this.$empty_results_container.hide();
            this.$control.removeClass('dropdown-active');
          };
        })();
      
        self.setup = (function() {
          var original = self.setup;
          return function() {
            original.apply(self, arguments);
            self.$empty_results_container = $(options.html($.extend({
              classNames: self.$input.attr('class')
            }, options)));
            self.$empty_results_container.insertBefore(self.$dropdown);
            self.$empty_results_container.hide();
          };
        })();
    });
    
    $(document).on('click', function(e) {
        var container = $('.select-wrapper');
        if (!$(e.target).closest(container).length) {
            $('.selectize-control .selectize-input').removeClass('dropdown-active');
        }
    });

    function setDynamicReferenceProducts( productReferenceSelectedData, productReferenceSelected ){
        $('select.customStyleRefprodsel').selectize()[0].selectize.destroy();
        var wtai_nonce = get_product_edit_nonce();

        /* Initialize select*/
        var totalCount = 0, page = 0, perPage = 50, maxPage = 0;
        var customRefProductSelect = $('select.customStyleRefprodsel').selectize({
            allowEmptyOption: true,
            normalize: true,
            plugins: ['infinite_scroll', 'preserve_on_blur', 'no_results'],
            sortField: 'text',
            onChange : customRefProductChangeEvent('onChange'),
            load: function(query, callback) {
                if( referenceProductLazyLoadAJAX != null ){
                    return;
                } 

                query = JSON.parse(query);
                page = query.page || 1;

                if( query.search != '' ){
                    page = 1;
                    maxPage = 1;
                    totalCount = 0;
                }

                var loadMore = false;
                if( page <= maxPage ){
                    loadMore = true;
                }

                //console.log( "loadMore " + loadMore + " > total count " + totalCount + " > page " + page + " > per page " + perPage + " > maxPage " + maxPage);

                if(!totalCount || totalCount > ( (page - 1) * perPage) ){   
                    var product_id = 0;
                    if( $('#edit_post_id').length ){
                        product_id = $('#edit_post_id').attr('value');
                    }

                    //setTimeout(function() {
                        $('.selectize-dropdown.customStyleRefprodsel').addClass('wta-selectize-loading');
                    //}, 300 );
                    
                    referenceProductLazyLoadAJAX = $.ajax({
                        type: 'POST',
                        dataType: 'JSON',
                        url: WTAI_OBJ.ajax_url,
                        data: {
                            action: 'wtai_search_reference_product',
                            product_id: product_id,
                            reference_product_id: productReferenceSelected,
                            term: query.search,
                            per_page: perPage,
                            page: query.page,
                            wtai_nonce: wtai_nonce,
                        },
                        error: function() {
                            callback();
                        },
                        success: function(res) {
                            totalCount = res.total_count;
                            maxPage = res.max_page;

                            callback(res.products);     

                            referenceProductLazyLoadAJAX = null;

                            $('.reference-product-wrapper').attr('data-max-page', res.max_page);

                            $('.selectize-dropdown.customStyleRefprodsel').removeClass('wta-selectize-loading');
                        }
                    });
                } 
                else{
                    callback();

                    $('.selectize-dropdown.customStyleRefprodsel').removeClass('wta-selectize-loading');
                }
            },
            // workaround
            onFocus: function () {
                oldSelectizeValue = this.getValue();
                this.clear(true);
            },
            onBlur: function () {
                var currentValue = this.getValue();
                
                if ( oldSelectizeValue && currentValue.length == 0 && oldSelectizeValue != currentValue ) {
                    this.setValue(oldSelectizeValue, true);
                }
            }
        });

        //lets preload selectize data
        var product_id = 0;
        if( $('#edit_post_id').length ){
            product_id = $('#edit_post_id').attr('value');
        }
        
        referenceProductLazyLoadAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_search_reference_product',
                product_id: product_id,
                reference_product_id: productReferenceSelected,
                term: '',
                per_page: perPage,
                page: 1,
                wtai_nonce: wtai_nonce,
            },
            error: function() {
                callback();
            },
            success: function(res) {
                totalCount = res.total_count;
                maxPage = res.max_page;

                $('.reference-product-wrapper').attr('data-max-page', res.max_page);

                /* Initialize select*/
                var $select = customRefProductSelect;

                var control = $select[0].selectize;
                control.clear();
                control.clearOptions();
                control.refreshOptions(); // Refresh the dropdown
                control.refreshItems(); // Refresh the selected items
                
                /* Add options and item and then refresh state*/                    
                control.addOption(res.products);

                control.refreshState();      
                
                referenceProductLazyLoadAJAX = null;
            }
        });
    }

    $('.wp-table-list-filter #filter-submit').on('click', function(){
        $('#current-page-selector').val(1);
        $('#filter-paged').val(1);
    });

    function rewrite_toggle_credit_behavior(){
        
        var hasDataText = false;
        $('#postbox-container-2').find('.writetext-metabox').each(function() {
            var content = $(this).find('.columns-1').find('.text-message').text();
            var cbChecked = $(this).find('.checkboxes').is(':checked');
           
            if ( content.trim() != '' && cbChecked ) {
                hasDataText = true;                
            }
        });

        // If alt text is not empty and checked, lets also assume that data is available for rewrite.
        $('#postbox-container-2').find('.wta-image-alt-metabox').each(function() {
            var cbChecked = $(this).find('.checkboxes-alt').is(':checked');
            var content = $(this).find('.current-value').find('.text-message').text();

            //console.log('alt ' + content + ' > ' + cbChecked);
            if ( content.trim() != '' && cbChecked ) {
                hasDataText = true;                
            }
        });

        if( ! hasDataText && $('#postbox-container-2').find('.writetext-metabox .checkboxes:checked').length ){
            $('#wta_cta_generate_type-generate').prop('checked', true);
            $('#wta_cta_generate_type-rewrite').prop('checked', false);
            
            $('#wta_cta_generate_type-rewrite').prop('disabled', true);
            $('#wta_cta_generate_type-rewrite').closest('label').addClass('disabled');

            setTimeout(function() {
                toggleRewriteDisabledTooltipState( WTAI_OBJ.tooltipDisableRewriteMessage2, 1 );
            }, 300);
        }
        else{
            if( $('#wta_cta_generate_type-rewrite').is(':checked') == false ){
            }
            
            if( $('.wta-filter-main-wrap .customStyleRefprod').is(':checked') ){

            }
            else{
                if( $('#wta_cta_generate_type-rewrite').closest('label').hasClass('wta-disable-premium-feature') == false ){
                    $('#wta_cta_generate_type-rewrite').prop('disabled', false);
                    $('#wta_cta_generate_type-rewrite').closest('label').removeClass('disabled');
                }

                $('.postbox-process-style-tone-wrapper .button-label').removeClass('disabled-select');
            }   

            setTimeout(function() {
                toggleRewriteDisabledTooltipState( WTAI_OBJ.tooltipDisableRewriteMessage2, 0 );
            }, 300);
        }

        var cta_type = $('.wta-cta-radio:checked').val();

        if( hasDataText && cta_type == 'rewrite' ){
            //set credits per checked text types
            updateRewriteButtonCreditCount();
        } 
        else{
            var isRefchecked = $('input.customStyleRefprod').is(':checked');
            if( isRefchecked && $('.customStyleRefprodsel').val().trim() != '' ){
                updateReferenceButtonCreditCount();
            }
            else{
                updateGenerateAllButtonCreditCount();
            }
        }

        if( lastGenerationTypeSelected == 'rewrite' ){
            if( $('#wta_cta_generate_type-rewrite').is(':disabled') == false ){
                $('#wta_cta_generate_type-generate').prop('checked', false);
                $('#wta_cta_generate_type-rewrite').prop('checked', true);
            }
        }

        var hasSelected = false;
        $('.postbox-container .checkboxes').each(function(){
            var data_type = $(this).attr('data-type');
            if( $(this).is(':checked') && data_type != 'image_alt_text' ){
                hasSelected = true;
            }
        });

        if( ! hasSelected && ! hasDataText ){
            $('#wta_cta_generate_type-generate').prop('checked', true);
            $('#wta_cta_generate_type-rewrite').prop('checked', false);
            
            $('.page-generate-all').attr('data-rewrite', '0');
            $('.wta-cta-type-label').text( WTAI_OBJ.generateCTAText );

            setTimeout(function() {
                toggleRewriteDisabledTooltipState( WTAI_OBJ.tooltipDisableRewriteMessage2, 1 );
            }, 300);
        }

        //lets ensure the label of the button is updated
        var generationType = $('input[name="wta_cta_generate_type"]:checked').val();

        if( generationType == 'rewrite' ){
            $('.wta-cta-type-label').text( WTAI_OBJ.rewriteCTAText );
        }
        else{
            $('.wta-cta-type-label').text( WTAI_OBJ.generateCTAText );
        }

        var disableRewrite = false;
        if( $('.wta-filter-main-wrap .customStyleRefprod').is(':checked') ){
            disableRewrite = true;

            setTimeout(function() {
                toggleRewriteDisabledTooltipState( WTAI_OBJ.tooltipDisableRewriteMessage1, 1 );
            }, 300);
        }
        else if( ! hasDataText ){
            disableRewrite = true;

            setTimeout(function() {
                toggleRewriteDisabledTooltipState( WTAI_OBJ.tooltipDisableRewriteMessage2, 1 );
            }, 300);
        }

        if( disableRewrite ){
            $('#wta_cta_generate_type-rewrite').prop('disabled', true);
            $('#wta_cta_generate_type-rewrite').closest('label').addClass('disabled');

            setTimeout(function() {
                toggleRewriteDisabledTooltipState( WTAI_OBJ.tooltipDisableRewriteMessage2, 1 );
            }, 300);
        }
        else{
            $('#wta_cta_generate_type-rewrite').prop('disabled', false);
            $('#wta_cta_generate_type-rewrite').closest('label').removeClass('disabled');
        }

        generationType = $('input[name="wta_cta_generate_type"]:checked').val();

        if( generationType == 'rewrite' ){
            $('.customStyleRefprod').prop('checked', false);
            $('.customStyleRefprod').prop('disabled', true);
            $('.customStyleRefprod').closest('label').addClass('disabled-label');
            $('.customStyleRefprodsel').addClass('disabled');


            updateToolTipForReferenceProduct( WTAI_OBJ.tooltipDisableReferenceMessage2, 1, 'full' );
        }
        else{
            $('.customStyleRefprod').prop('disabled', false);
            $('.customStyleRefprod').closest('label').removeClass('disabled-label');
            $('.customStyleRefprodsel').removeClass('disabled');

            updateToolTipForReferenceProduct( '...', 0, 'full' );      
        }
    }

    $('.no_activity_days').on('click', function(){
        if( $(this).closest('.activity_wrapper').find('input[type="radio"]').is(':checked') == false ){
            $(this).closest('.activity_wrapper').find('input[type="radio"]').prop('checked', true);
            $('#sel_writetext_status .wta_filter_option_label').addClass('notdefault');
        }
    });

    $('.no_activity_days').on('keyup', function(){
        if( $(this).closest('.activity_wrapper').find('input[type="radio"]').is(':checked') == false ){
            $(this).closest('.activity_wrapper').find('input[type="radio"]').prop('checked', true);
            $('#sel_writetext_status .wta_filter_option_label').addClass('notdefault');
        }

        validate_activity_max_days();
    });

    $('.no_activity_days').on('blur change', function(){
        validate_activity_max_days();
    });

    function validate_activity_max_days(){
        var input = $('.no_activity_days');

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
        if( $(this).closest('.activity_wrapper').find('input[type="radio"]').is(':checked') == false ){
            $(this).closest('.activity_wrapper').find('input[type="radio"]').prop('checked', true);
            $('#sel_writetext_status .wta_filter_option_label').addClass('notdefault');
        }

        setTimeout(() => {
            validate_activity_max_days();
        }, 200);
    });

    if( $('.writetext_status-checkbox-options').length > 0 ){
        var numfields = $('.writetext_status-checkbox-options .col-1 input:checked').length;
        var activeType = $('.writetext_status-checkbox-options .col-2 input:checked').val();
        if ( numfields == 5 && activeType == 'all') {
            $('#sel_writetext_status .wta_filter_option_label').removeClass('notdefault');
        } else {
            $('#sel_writetext_status .wta_filter_option_label').addClass('notdefault');
        }
        $('.writetext_status-checkbox-options input').on('change', function() {
            
            var numfields = $('.writetext_status-checkbox-options .col-1 input:checked').length;
            var activeType = $('.writetext_status-checkbox-options .col-2 input:checked').val();
            if ( numfields == 5 && activeType == 'all') {
                $('#sel_writetext_status .wta_filter_option_label').removeClass('notdefault');
            } else {
                $('#sel_writetext_status .wta_filter_option_label').addClass('notdefault');
            }
        });
    }

    $(document).on('click', '.product-cb-all', function(){
        if( $(this).closest('.product_all_trigger').hasClass('product-textfield-wrap') ){
            setTimeout(function(){
                bulkGenerateSaveTextFieldUserpreference();

                updateReferenceBulkCreditCounts();
            }, 300);
        }
    });

    $('.wta-custom-status-cb').on('click', function(){
        var checkedCount = $('.wta-custom-status-cb:checked').length;
        if( checkedCount <= 0 ){
            $('.wta-custom-grid-status-wrap .wta-status-rd').prop('checked', false);
            $('.wta-all-status-rd').prop('checked', true);
        } else {
            $('.wta-custom-grid-status-wrap .wta-status-rd').prop('checked', false);
            $('.wta-custom-status-rd').prop('checked', true);
        }
        $('.wta-custom-grid-review-status-wrap').removeClass('show');
        $('.wta-custom-reviewer-status-cb').prop('checked', false);
    });

    $('.wta-status-rd').on('click', function(){
        var xval = $(this).val();
        if( xval != 'wta_custom_status' ){
            $('.wta-custom-grid-status-wrap .wta-custom-status-cb').prop('checked', false);
        } else {
            $('.wta-custom-grid-status-wrap .wta-custom-status-cb').prop('checked', true);
        }
        if( xval == 'wta_review_status' ){
            $('.wta-custom-grid-review-status-wrap').addClass('show');
            $('.wta-custom-grid-review-status-wrap .wta-custom-reviewer-status-cb').prop('checked', true);
        } else {
            $('.wta-custom-grid-review-status-wrap').removeClass('show');
            $('.wta-custom-grid-review-status-wrap .wta-custom-reviewer-status-cb').prop('checked', false);
        }
    });

    $('.wta-custom-reviewer-status-cb').on('click', function(){
        var checkedCount = $('.wta-custom-reviewer-status-cb:checked').length;
        if( checkedCount <= 0 ){
            $('.wta-custom-grid-status-wrap .wta-status-rd').prop('checked', false);
            $('.wta-all-status-rd').prop('checked', true);
        }
        else{
            $('.wta-custom-status-rv').prop('checked', true);
            $('.wta-all-status-rd').prop('checked', false);
        }
    });

    $(document).on('change', '.bulkcustomStyleRefprod', function(){
        //added by mcr
        $(this).closest('.reference-product-wrapper').find('.items').removeClass('warning');

        if ( $(this).is(':checked') ){
            $(this).closest('.reference-product-wrapper').find('.bulkcustomStyleRefprodsel').removeClass('disabled');
            $(this).closest('#TB_ajaxContent').find('.product-tonestyles-container').find('label').addClass('disabled');
            $(this).closest('#TB_ajaxContent').find('.product-tonestyles-container').find('input').addClass('disabled');
            $(this).closest('#TB_ajaxContent').find('.product-tonestyles-container').find('input').attr('disabled','disabled');

            setTimeout( function(){
                try{
                    if ($('.product-tonestyles-container-bulk').hasClass('tooltipstered')) {
                        $('.product-tonestyles-container-bulk').each(function(){
                            $(this).tooltipster('enable');
                        });
                    }
                }
                catch(err) {
                }
            }, 300 );
        } else {

            $(this).closest('.reference-product-wrapper').find('.bulkcustomStyleRefprodsel').addClass('disabled');
            $(this).closest('#TB_ajaxContent').find('.product-tonestyles-container').find('label').removeClass('disabled');
            $(this).closest('#TB_ajaxContent').find('.product-tonestyles-container').find('input').removeClass('disabled');
            $(this).closest('#TB_ajaxContent').find('.product-tonestyles-container').find('input').removeAttr('disabled');

            setTimeout( function(){
                try{
                    if ($('.product-tonestyles-container-bulk').hasClass('tooltipstered')) {
                        $('.product-tonestyles-container-bulk').each(function(){
                            $(this).tooltipster('disable');
                        });
                    }
                }
                catch(err) {
                }
            }, 300 );
        } 

        //update bulk reference credit counts
        updateReferenceBulkCreditCounts();
    });

    $(document).on('click', '#woocommerce-product-attributes .post-data label.details', function(){
        if( $(this).closest('li').find('input[type="checkbox"]').length ){
            $(this).closest('li').find('input[type="checkbox"]').trigger('click');
        }
    });

    function handle_save_button_state(){
        var number_of_changes_unsave = checkChanges('generate');

        if( number_of_changes_unsave > 0 ){
            $('#save-action .bulk-button-text').removeClass('disabled');
        }
        else{
            $('#save-action .bulk-button-text').addClass('disabled');
        }
    }

    setDynamicBulkReferenceProducts();
    function setDynamicBulkReferenceProducts(){
        var wtai_nonce = get_product_bulk_nonce();

        $('select.bulkcustomStyleRefprodsel').selectize()[0].selectize.destroy();

        /* Initialize select*/
        var totalCount = 0, page = 0, perPage = 50, maxPage = 0;
        var customBulkRefProductSelect = $('select.bulkcustomStyleRefprodsel').selectize({
            allowEmptyOption: true,
            normalize: true,
            plugins: ['infinite_scroll', 'preserve_on_blur', 'no_results'],
            sortField: 'text',
            onChange : customRefProductChangeEventBulk('onChange'),
            load: function(query, callback) {
                if( referenceProductBulkLazyLoadAJAX != null ){
                    return;
                }

                query = JSON.parse(query);
                page = query.page || 1;

                if( query.search != '' ){
                    page = 1;
                    totalCount = 0;
                    maxPage = 1;
                }
                
                var loadMore = false;
                if( page <= maxPage ){
                    loadMore = true;
                }

                if(!totalCount || totalCount > ( (page - 1) * perPage) ){     
                   $('.selectize-dropdown.bulkcustomStyleRefprodsel').addClass('wta-selectize-loading');

                    referenceProductBulkLazyLoadAJAX = $.ajax({
                        type: 'POST',
                        dataType: 'JSON',
                        url: WTAI_OBJ.ajax_url,
                        data: {
                            action: 'wtai_search_reference_product',
                            product_id: 0,
                            reference_product_id: 0,
                            term: query.search,
                            per_page: perPage,
                            page: query.page,
                            wtai_nonce: wtai_nonce,
                        },
                        error: function() {
                            callback();
                        },
                        success: function(res) {
                            totalCount = res.total_count;
                            maxPage = res.max_page;
                            
                            callback(res.products);   
                            
                            referenceProductBulkLazyLoadAJAX = null;

                            $('.selectize-dropdown.bulkcustomStyleRefprodsel').removeClass('wta-selectize-loading');
                        }
                    });
                } else {
                    callback();
                    
                    $('.selectize-dropdown.bulkcustomStyleRefprodsel').removeClass('wta-selectize-loading');
                }
            },
            // workaround
            onFocus: function () {
                oldSelectizeValue = this.getValue();
                this.clear(true);
            },
            onBlur: function () {
                var currentValue = this.getValue();

                if ( oldSelectizeValue && currentValue.length == 0 && oldSelectizeValue != currentValue ) {
                    this.setValue(oldSelectizeValue, true);
                }
            }
        });

        referenceProductBulkLazyLoadAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_search_reference_product',
                product_id: 0,
                reference_product_id: 0,
                term: '',
                per_page: perPage,
                page: 1,
                wtai_nonce: wtai_nonce,
            },
            error: function() {
                try{
                    callback();
                }
                catch( err ){
                }
            },
            success: function(res) {
                totalCount = res.total_count;
                maxPage = res.max_page;

                /* Initialize select*/
                var $select = customBulkRefProductSelect;

                var control = $select[0].selectize;
                control.clear();
                control.clearOptions();
                control.refreshOptions(); // Refresh the dropdown
                control.refreshItems(); // Refresh the selected items
                
                /* Add options and item and then refresh state*/                    
                control.addOption(res.products);

                control.refreshState();      
                
                referenceProductBulkLazyLoadAJAX = null;
            }
        });
    }
    
    function updateKeywordAnaysisViewCount( reset = false ){
        if( reset ){
            $('.wta-keyword-analysis-view').val(0);
        }
        else{
            var current_count = $('.wta-keyword-analysis-view').val();
            current_count = parseInt(current_count) + 1;

            $('.wta-keyword-analysis-view').val(current_count);
        }
    }

    //get credit count product edit single
    function getCreditCount( type = 'generate', refDescCharLength = 0, refExcerptCharLength = 0, refDescWordLength = 0, refExcerptWordLength = 0 ){
        var generationLimitVars = WTAI_OBJ.generationLimitVars;
        var creditNeeded = 0;
        var creditCounts = WTAI_OBJ.creditCounts;

        var wordsPerCredit = parseInt( generationLimitVars.wordsPerCredit );

        if( type == 'generate' ){
            //calculate credit count for normal generation
            $('.writetext-metabox .postbox-header .checkboxes').each(function(){
                var data_type = $(this).attr('data-type');
                var isChecked = $(this).is(':checked');

                if( isChecked ){
                    if( isNaN( creditCounts['generationParsed'][data_type] ) == false ){
                        if( data_type == 'product_description' || data_type == 'product_excerpt' ){
                            //get max word count for product description and product excerpt
                            var max_word_length = $('.writetext-metabox #' + data_type + '_length_max').val();
                            max_word_length = parseInt( max_word_length );

                            var creditMultiplier = parseInt( creditCounts['generationParsed'][data_type] ); //this is the generation/base
                            var generationTier = parseInt( creditCounts['generationTierParsed'][data_type] ); 
                            var creditNeededForMax = Math.ceil( max_word_length / wordsPerCredit ); //this is the tier level

                            //console.log("datatype generate: " + data_type +" > max word length: " + max_word_length + " > base: " + creditMultiplier + " > generationTier: " + generationTier + " > tierLevel: " + creditNeededForMax);

                            //new formula: new credit cost = base / generation + (generationTier * tier level)
                            var initialCreditNeeded = creditMultiplier + ( generationTier * creditNeededForMax );
                            creditNeeded += initialCreditNeeded;
                        }
                        else{
                            creditNeeded += parseInt( creditCounts['generationParsed'][data_type] );
                        }
                    }
                }                
            });
        }
        else if( type == 'rewrite' ){
            //calculate credit count for rewrite generation
            $('#postbox-container-2').find('.writetext-metabox').each(function() {
                var data_type = $(this).attr('data-type');
                var content = $(this).find('.columns-1').find('.text-message').html(); //lets include the html tags in count
                var isChecked = $(this).find('.checkboxes').is(':checked');
            
                if ( content.trim() != '' && isChecked ) {
                    if( isNaN( creditCounts['generationParsed'][data_type] ) == false ){
                        if( data_type == 'product_description' || data_type == 'product_excerpt' ){
                            //get max word count for product description and product excerpt
                            var max_word_length = $('.writetext-metabox #' + data_type + '_length_max').val();
                            max_word_length = parseInt( max_word_length );

                            //var field_char_length = content.length;
                            var field_char_length = $(this).find('.wta-static-count-display .char-count').attr('char-count-credit');
                            var inputWordCount = $(this).find('.wta-static-count-display .word-count').text();

                            var creditMultiplier = parseInt( creditCounts['generationParsed'][data_type] ); //this is the generation/base
                            var generationTier = parseInt( creditCounts['generationTierParsed'][data_type] );
                            var creditNeededForMax = getReferenceCreditCount( field_char_length, max_word_length, inputWordCount ); //this is the tier level
                            
                            console.log('datatype rewrite: ' + data_type +' > max word length: ' + max_word_length + ' > field char length: ' + field_char_length + ' > input word count ' + inputWordCount + ' > base: ' + creditMultiplier + ' > generationTier: ' + generationTier + ' > tierLevel: ' + creditNeededForMax);

                            //new formula: new credit cost = base / generation + (generationTier * tier level)
                            var initialCreditNeeded = creditMultiplier + ( generationTier * creditNeededForMax );
                            creditNeeded += initialCreditNeeded;
                        }
                        else{
                            creditNeeded = parseInt( creditNeeded ) + parseInt( creditCounts['generationParsed'][data_type] );
                        }
                    }
                }
            });
        }
        else if( type == 'reference' ){
            //calculate credit count for generation with reference product
            $('#postbox-container-2').find('.writetext-metabox').each(function() {
                var data_type = $(this).attr('data-type');
                var isChecked = $(this).find('.checkboxes').is(':checked');
            
                if ( isChecked ) {
                    if( isNaN( creditCounts['generationParsed'][data_type] ) == false ){
                        if( data_type == 'product_description' || data_type == 'product_excerpt' ){
                            //get max word count for product description and product excerpt
                            var max_word_length = $('.writetext-metabox #' + data_type + '_length_max').val();
                            max_word_length = parseInt( max_word_length );

                            var inputWordCount = 0;
                            var field_char_length = 0;
                            if( data_type == 'product_description' ){
                                field_char_length = refDescCharLength;
                                inputWordCount = refDescWordLength;
                            }
                            else if( data_type == 'product_excerpt' ){
                                field_char_length = refExcerptCharLength;
                                inputWordCount = refExcerptWordLength;
                            }                            

                            var creditMultiplier = parseInt( creditCounts['generationParsed'][data_type] ); //this is the generation/base
                            var generationTier = parseInt( creditCounts['generationTierParsed'][data_type] );
                            var creditNeededForMax = getReferenceCreditCount( field_char_length, max_word_length, inputWordCount ); //this is the tier level

                            console.log('datatype reference: ' + data_type + ' > max word length: ' + max_word_length + ' > field char length: ' + field_char_length + ' > input word count ' + inputWordCount  + ' > base: ' + creditMultiplier + ' > generationTier: ' + generationTier + ' > tierLevel: ' + creditNeededForMax);

                            //new formula: new credit cost = base / generation + (generationTier * tier level)
                            var initialCreditNeeded = creditMultiplier + ( generationTier * creditNeededForMax );
                            creditNeeded += initialCreditNeeded;
                        }
                        else{
                            creditNeeded = parseInt( creditNeeded ) + parseInt( creditCounts['generationParsed'][data_type] );
                        }
                    }
                }
            });
        }

        // Compute credit needed when alt text for images is available
        var creditsPerAltText = parseInt( generationLimitVars.altText );
        var maxImageAltTextPerRequest = parseInt( generationLimitVars.maxImageAltTextPerRequest );
        var totalAltImages = 0;
        if( $('.wta-image-alt-metabox .checkboxes-alt:checked').length > 0 ){
            $('.wta-image-alt-metabox .checkboxes-alt:checked').each(function() {
                if( $( this ).prop('disabled') == false ){
                    totalAltImages++;
                }
            });
        }

        var totalAltRequest = Math.ceil(totalAltImages / maxImageAltTextPerRequest);
        var totalAltCreditsNeeded = totalAltRequest * creditsPerAltText;

        creditNeeded += totalAltCreditsNeeded;

        return creditNeeded;
    }

    //debug credit matrix count
    function getReferenceCreditCount( field_char_length = 0, max_word_length = 0, input_word_count = 0 ){
        field_char_length = parseInt( field_char_length );
        var referenceCreditMatrix = getReferenceCreditMatrix( input_word_count );

        var fieldCreditCount = 0;
        
        //lets check matrix for the credit needed
        for( var i = 0; i < referenceCreditMatrix.length; i++ ){
            var matrix = referenceCreditMatrix[i];
            var inputCharLength = matrix.inputCharLength;

            var wordLength = matrix.wordLength;
            var creditCount = matrix.creditCount;

            var nextInputCharLength = 0;
            var nextWordLength = 0;
            var nextMatrixIndex = i+1;
            if( nextMatrixIndex < referenceCreditMatrix.length ){
                var nextMatrix = referenceCreditMatrix[nextMatrixIndex];

                nextInputCharLength = nextMatrix.inputCharLength;
                nextWordLength = nextMatrix.wordLength;
            }
            
            if( ( field_char_length <= inputCharLength && field_char_length > nextInputCharLength ) || 
                ( max_word_length <= wordLength && max_word_length > nextWordLength )
            ){
                fieldCreditCount = creditCount;
                break;
            }
        }

        var maxCreditAllowed = getMaxCreditAllowed();
        if( parseInt( fieldCreditCount ) > parseInt( maxCreditAllowed ) ){
            fieldCreditCount = maxCreditAllowed;
        }

        console.log('field reference > char length: ' + field_char_length + ' > max word length: ' + max_word_length + ' > final credit count: ' + fieldCreditCount );

        return fieldCreditCount;
    }

    function getMaxCreditAllowed(){
        var generationLimitVars = WTAI_OBJ.generationLimitVars;

        var input_word_count = parseInt( input_word_count );
        var wordsPerCredit = parseInt( generationLimitVars.wordsPerCredit );
        var maxReferenceTextLength = parseInt( generationLimitVars.maxReferenceTextLength );
        var additionalReferenceTextLength = parseInt( generationLimitVars.additionalReferenceTextLength );
        var maxOutputWords = parseInt( generationLimitVars.maxOutputWords );

        var maxLoop = Math.ceil( maxOutputWords / wordsPerCredit );
        var referenceCreditMatrix = [];

        var inputCharLength = 0;
        var wordLength = 0;
        var matrixIndex = 0;
        for( var c = 1; c <= maxLoop; c++ ){
            if( c == 1 ){
                inputCharLength = inputCharLength + maxReferenceTextLength;
            }
            else{
                inputCharLength = inputCharLength + additionalReferenceTextLength;
            }

            wordLength += wordsPerCredit;

            referenceCreditMatrix[matrixIndex] = {
                'creditCount': c,
                'inputCharLength': inputCharLength,
                'wordLength': wordLength
            };

            matrixIndex++;
        }

        //lets sort the matrix in descending order
        referenceCreditMatrix.sort((a, b) => b.creditCount - a.creditCount);

        return referenceCreditMatrix[0].creditCount;
    }

    function getReferenceCreditMatrix( input_word_count = 0 ){
        var generationLimitVars = WTAI_OBJ.generationLimitVars;

        var input_word_count = parseInt( input_word_count );
        var wordsPerCredit = parseInt( generationLimitVars.wordsPerCredit );
        var maxReferenceTextLength = parseInt( generationLimitVars.maxReferenceTextLength );
        var additionalReferenceTextLength = parseInt( generationLimitVars.additionalReferenceTextLength );
        var maxOutputWords = parseInt( generationLimitVars.maxOutputWords );

        var maxInputWords = 0; //max should always be limited to max output words

        if( input_word_count > maxOutputWords ){
            maxInputWords = input_word_count;
        }
        else{
            maxInputWords = maxOutputWords;
        }

        var maxLoop = Math.ceil( maxInputWords / wordsPerCredit );
        var referenceCreditMatrix = [];

        var inputCharLength = 0;
        var wordLength = 0;
        var matrixIndex = 0;
        for( var c = 1; c <= maxLoop; c++ ){
            if( c == 1 ){
                inputCharLength = inputCharLength + maxReferenceTextLength;
            }
            else{
                inputCharLength = inputCharLength + additionalReferenceTextLength;
            }

            wordLength += wordsPerCredit;

            referenceCreditMatrix[matrixIndex] = {
                'creditCount': c,
                'inputCharLength': inputCharLength,
                'wordLength': wordLength
            };

            matrixIndex++;
        }

        //lets sort the matrix in descending order
        referenceCreditMatrix.sort((a, b) => b.creditCount - a.creditCount);

        return referenceCreditMatrix;
    }

    $(document).on('change', '.single-product-max-length', function(){
        var max_length = $(this).val();
        max_length = parseInt( max_length );

        //trigger change of generate all button credit count
        updateGenerateAllButtonCreditCount();

        //trigger change for rewrite 
        updateRewriteButtonCreditCount();

        //trigger change for reference product
        updateReferenceButtonCreditCount();
    });

    function updateGenerateAllButtonCreditCount(){
        var cta_type = $('.wta-cta-radio:checked').val();
        if( cta_type == 'rewrite' ){
            updateRewriteButtonCreditCount();
            return;
        }

        //set credits per checked text types
        var creditNeeded = getCreditCount('generate', 0, 0, 0, 0);
        $('.page-generate-all').find('.credvalue').html(creditNeeded);

        if( creditNeeded == 1 ){
            $('.page-generate-all').find('.credLabel').html(WTAI_OBJ.creditLabelSingular);
        }
        else if( creditNeeded > 1 ){
            $('.page-generate-all').find('.credLabel').html(WTAI_OBJ.creditLabelPlural);
        }
    }

    function updateRewriteButtonCreditCount(){
        var cta_type = $('.wta-cta-radio:checked').val();
        console.log('rewrite cta type ' + cta_type);
        if( cta_type == 'generate' ){
            updateGenerateAllButtonCreditCount();
            return;
        }

        //set credits per checked text types
        var creditValue = getCreditCount('rewrite', 0, 0, 0, 0);

        console.log('rewrite credit ' + creditValue);

        $('.page-generate-all').find('.credvalue').html( creditValue );
        if( creditValue == 1 ){
            $('.page-generate-all').find('.credLabel').html(WTAI_OBJ.creditLabelSingular);
        }
        else if( creditValue > 1 ){
            $('.page-generate-all').find('.credLabel').html(WTAI_OBJ.creditLabelPlural);
        }
    }

    function updateReferenceButtonCreditCount(){
        var hasRefProd = false;
        var ischecked = $('input.customStyleRefprod').is(':checked');
        if( ischecked && $('.customStyleRefprodsel').val().trim() != '' ){
            hasRefProd = true;
        }

        if( ! hasRefProd ){
            updateGenerateAllButtonCreditCount(); //reset to normal generate credit count
            return;
        }

        var refProduct = $('.customStyleRefprodsel').val();
        var refProductArr = refProduct.split('-');

        var refProductDescCharLength = refProductArr[5]; //this includes html tags count
        var refProductExcerptCharLength = refProductArr[6]; //this includes html tags count

        var refProductDescWordLength = refProductArr[3];
        var refProductExcerptWordLength = refProductArr[4];

        //set credits per checked text types
        var creditNeeded = getCreditCount('reference', refProductDescCharLength, refProductExcerptCharLength, refProductDescWordLength, refProductExcerptWordLength);
        $('.page-generate-all').find('.credvalue').html(creditNeeded);

        if( creditNeeded == 1 ){
            $('.page-generate-all').find('.credLabel').html(WTAI_OBJ.creditLabelSingular);
        }
        else if( creditNeeded > 1 ){
            $('.page-generate-all').find('.credLabel').html(WTAI_OBJ.creditLabelPlural);
        }
    }

    $(document).on('keypress', '.bulk-product-max-length, .single-product-max-length', function(event){
        var keycode = (event.keyCode ? event.keyCode : event.which);
        if(keycode == '13'){
            var max = $(this).attr('data-maxtext');
            var xval = $(this).val();

            if( isNaN( xval ) ){
                xval = 0;
            }

            if( parseInt( xval ) > parseInt( max ) ){
                $(this).val( max );
                $(this).trigger('change');
            }
        }
    });

    $(document).on('change', '.bulk-product-max-length', function(){
        //trigger change of bulk generate all button credit count
        updateReferenceBulkCreditCounts();
    });

    function updateReferenceBulkCreditCounts(){
        var bulkGenerateCredit = getBulkGenerateCreditCount();

        var credLabel = WTAI_OBJ.creditLabelPlural;
        if( parseInt( bulkGenerateCredit ) == 1 ){
            credLabel = WTAI_OBJ.creditLabelSingular;
        }

        $('.bulk-generate-action .credvalue').text( bulkGenerateCredit );
        $('#generate-bulk-btn .credvalue').text( bulkGenerateCredit );

        $('.bulk-generate-action .credLabel').text( credLabel );
        $('#generate-bulk-btn .credLabel').text( credLabel );
    }

    //set semantic keyword active count
    function setSemanticActiveCount(){
        var activeSemanticCount = $('.semantic-keywords-wrapper .semantic-keyword.active').length;
        var maxSemanticCount = parseInt( $('.semantic-keyword-counter-wrap .max-count').text() );

        $('.semantic-keyword-counter-wrap .active-count').html( activeSemanticCount );

        load_keyword_filter_tooltip();

        if( parseInt( activeSemanticCount ) >= parseInt( maxSemanticCount ) ){
            $('.semantic-keyword-counter-wrap').addClass('max-reached');
            $('.semantic-keywords-wrapper-list-wrapper .semantic-keyword').addClass('max-reached');
            $('.semantic-keywords-wrapper-list-wrapper .semantic-keyword.active').removeClass('max-reached');

            show_semantic_keyword_tooltip('show');
        }
        else{
            $('.semantic-keyword-counter-wrap').removeClass('max-reached');
            $('.semantic-keywords-wrapper-list-wrapper .semantic-keyword').removeClass('max-reached');

            show_semantic_keyword_tooltip('hide');
        }
    }

    $(document).on('keydown keyup change', '.wta-char-count-parent-wrap .wta-max-length-field', function(){
        var xval = $(this).val();
        var charLength = xval.length;

        $(this).closest('.wta-char-count-parent-wrap').find('.wta-char-count-wrap .char-count').html( charLength );
    });

    $(document).on('keydown keyup change', '.wta-char-count-bulk-parent-wrap .wta-max-length-field', function(){
        var xval = $(this).val();
        var charLength = xval.length;

        $(this).closest('.wta-char-count-bulk-parent-wrap').find('.wta-char-count-wrap .char-count-bulk').html( charLength );
    });

    function display_reference_product_count(){
        var referenceProduct = $('select.customStyleRefprodsel').val();
        var isChecked = $('.customStyleRefprod').is(':checked');

        if( referenceProduct && isChecked ){
            var selectedReferenceproduct = $('select.customStyleRefprodsel option:selected').text();
            selectedReferenceproduct = selectedReferenceproduct.replace(/\(#\d+\)/g, '');

            if( $('.writetext-metabox-product_description .text-count-details .wt-reference-count-main-wrap').length ){
                $('.writetext-metabox-product_description .text-count-details .wt-reference-count-main-wrap').remove();
            }
            if( $('.writetext-metabox-product_excerpt .text-count-details .wt-reference-count-main-wrap').length ){
                $('.writetext-metabox-product_excerpt .text-count-details .wt-reference-count-main-wrap').remove();
            }

            $('.writetext-metabox-product_description').find('.text-count-details').prepend( WTAI_OBJ.referenceCharCountHTML );
            $('.writetext-metabox-product_excerpt').find('.text-count-details').prepend( WTAI_OBJ.referenceCharCountHTML );

            $('.writetext-metabox-product_description .text-count-details .wt-reference-count-main-wrap .wt-reference-count-prod-name').text( selectedReferenceproduct );
            $('.writetext-metabox-product_description .text-count-details .wt-reference-count-main-wrap .wt-reference-count-prod-name').attr( 'title', selectedReferenceproduct );
            $('.writetext-metabox-product_excerpt .text-count-details .wt-reference-count-main-wrap .wt-reference-count-prod-name').text( selectedReferenceproduct );
            $('.writetext-metabox-product_excerpt .text-count-details .wt-reference-count-main-wrap .wt-reference-count-prod-name').attr( 'title', selectedReferenceproduct );
            
            var referenceProductArr = referenceProduct.split('-');
            $('.writetext-metabox-product_description .text-count-details .wt-reference-count-main-wrap .char-count').text( referenceProductArr[1] );
            $('.writetext-metabox-product_excerpt .text-count-details .wt-reference-count-main-wrap .char-count').text( referenceProductArr[2] );
            $('.writetext-metabox-product_description .text-count-details .wt-reference-count-main-wrap .word-count').text( referenceProductArr[3] );
            $('.writetext-metabox-product_excerpt .text-count-details .wt-reference-count-main-wrap .word-count').text( referenceProductArr[4] );
        }
        else{
            if( $('.writetext-metabox-product_description .text-count-details .wt-reference-count-main-wrap').length ){
                $('.writetext-metabox-product_description .text-count-details .wt-reference-count-main-wrap').remove();
            }
            if( $('.writetext-metabox-product_excerpt .text-count-details .wt-reference-count-main-wrap').length ){
                $('.writetext-metabox-product_excerpt .text-count-details .wt-reference-count-main-wrap').remove();
            }
        }
    }

    function singleGenerationResetIdle(){
        if( $('body.open-single-slider').length ){
            if( $('.writetext-metabox.wta_bulk_process').length ){
                $('.writetext-metabox.wta_bulk_process').each(function(){
                    var meta_object = $(this);
                    meta_object.removeClass('wta_bulk_complete');
                    meta_object.removeClass('wta_bulk_writing');
                    
                    meta_object.removeClass('wta_bulk_process');
                    meta_object.find('.checkboxes').prop('disabled', false );
                    meta_object.removeClass('disabled_click');
                });

                $('.page-generate-all').removeClass('disabled');
                $('.page-generate-all').removeClass('generating');
                $('.wta-generate-cta-radio-wrap').removeClass('generation-ongoing');
                show_ongoing_generation_tooltip( 'hide' );
            }
        }
    }

    function set_disallowed_combinations_single(){
        var disallowed_combinations = WTAI_OBJ.disallowedCombinations;

        var checked_ids = [];

        //applies to tones and audiences
        if( $('.wp-filter .product-tonestyles-container input[type="checkbox"]').length ){
            $('.wp-filter .product-tonestyles-container input[type="checkbox"]').each(function(){
                if( $(this).is(':checked') && $(this).val() != 'wtaCustom' ){
                    checked_ids.push( $(this).val() );
                }
            });
        }

        //applies to style
        if( $('.wp-filter .product-tonestyles-container input[type="radio"]').length ){
            $('.wp-filter .product-tonestyles-container input[type="radio"]').each(function(){
                if( $(this).is(':checked') && $(this).val() != 'wtaCustom' ){
                    checked_ids.push( $(this).val() );
                }
            });
        }

        $('.wp-filter .product-tonestyles-container input[type="checkbox"]').each(function(){
            if( $(this).hasClass('customToneCb') && $(this).is(':disabled') ){

            }
            else{
                $(this).closest('label').removeClass('disabled-label');
                $(this).prop('disabled', false);
            }
        });

        $('.wp-filter .product-tonestyles-container input[type="radio"]').each(function(){
            if( $(this).hasClass('customStyleCb') && $(this).is(':disabled') ){

            }
            else{
                $(this).closest('label').removeClass('disabled-label');
                $(this).prop('disabled', false);
            }
        });

        //disable the tooltip first
        setTimeout( function(){
            try{
                if ($('.tooltip-generate-filter').hasClass('tooltipstered')) {
                    $('.tooltip-generate-filter').each(function(){
                        $(this).tooltipster('disable');
                    });
                }
            }
            catch(err) {
            }
        }, 300 );
        
        $.each(disallowed_combinations, function( index, combinationData ){
            var selectedCombinations = [];
            var disabledCombinations = [];
            var combinations = combinationData['combination'];
            $.each(combinations, function( index2, combination ){
                var combID = combination.id;

                if (checked_ids.indexOf(combID) !== -1) {
                    selectedCombinations.push( combination );
                }
                else{
                    disabledCombinations.push( combination );
                }
            });

            var shouldDisableLength = combinations.length - 1;
            if( selectedCombinations.length == shouldDisableLength && disabledCombinations.length ){
                $.each(disabledCombinations, function( index3, combinationDisable ){
                    var combID = combinationDisable.id;
                    var combType = combinationDisable.type.toLowerCase();
    
                    if( combType == 'tone' ){
                        if( $('.wp-filter .product-tonestyles-container .product-tones-wrap input[type="checkbox"]').length ){
                            $('.wp-filter .product-tonestyles-container .product-tones-wrap input[type="checkbox"]').each(function(){
                                if( $(this).val() == combID ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');

                                    var $inputcb = $(this);
                                    setTimeout( function(){
                                        try{
                                            $inputcb.closest('label').tooltipster('enable');
                                        }
                                        catch(err) {
                                        }
                                    }, 300 );
                                }
                            });
                        }
                    }
                    else if( combType == 'style' ){
                        if( $('.wp-filter .product-tonestyles-container input[type="radio"]').length ){
                            $('.wp-filter .product-tonestyles-container input[type="radio"]').each(function(){
                                if( $(this).val() == combID ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');
                                    
                                    var $inputcb = $(this);
                                    setTimeout( function(){
                                        try{
                                            $inputcb.closest('label').tooltipster('enable');
                                        }
                                        catch(err) {
                                        }
                                    }, 300 );
                                }
                            });
                        }
                    }
                    else if( combType == 'audience' ){
                        if( $('.wp-filter .product-tonestyles-container .product-tones-wrap .product-audiences-wrap input[type="checkbox"]').length ){
                            $('.wp-filter .product-tonestyles-container .product-tones-wrap .product-audiences-wrap input[type="checkbox"]').each(function(){
                                if( $(this).val() == combID ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');
                                    
                                    var $inputcb = $(this);
                                    setTimeout( function(){
                                        try{
                                            $inputcb.closest('label').tooltipster('enable');
                                        }
                                        catch(err) {
                                        }
                                    }, 300 );
                                }
                            });
                        }
                    }
                });                
            }
        });
    }

    function set_disallowed_combinations_bulk(){
        var disallowed_combinations = WTAI_OBJ.disallowedCombinations;

        var checked_ids = [];

        //applies to tones and audiences
        if( $('.thickbox-loading.modal_generate .product-tonestyles-container input[type="checkbox"]').length ){
            $('.thickbox-loading.modal_generate .product-tonestyles-container input[type="checkbox"]').each(function(){
                if( $(this).is(':checked') && $(this).val() != 'wtaCustom' ){
                    checked_ids.push( $(this).val() );
                }
            });
        }

        //applies to style
        if( $('.thickbox-loading.modal_generate .product-tonestyles-container input[type="radio"]').length ){
            $('.thickbox-loading.modal_generate .product-tonestyles-container input[type="radio"]').each(function(){
                if( $(this).is(':checked') && $(this).val() != 'wtaCustom' ){
                    checked_ids.push( $(this).val() );
                }
            });
        }

        $('.thickbox-loading.modal_generate .product-tonestyles-container input[type="checkbox"]').closest('label').removeClass('disabled-label');
        $('.thickbox-loading.modal_generate .product-tonestyles-container input[type="checkbox"]').prop('disabled', false);

        $('.thickbox-loading.modal_generate .product-tonestyles-container input[type="radio"]').closest('label').removeClass('disabled-label');
        $('.thickbox-loading.modal_generate .product-tonestyles-container input[type="radio"]').prop('disabled', false);

        //disable the tooltip first
        setTimeout( function(){
            try{        
                if($('.thickbox-loading.modal_generate .bulk-tooltip-generate-filter').hasClass('tooltipstered')) {
                    $('.thickbox-loading.modal_generate .bulk-tooltip-generate-filter').each(function(){
                        $(this).tooltipster('disable');
                    });
                }
            }
            catch(err) {
            }
        }, 300 );

        $.each(disallowed_combinations, function( index, combinationData ){
            var selectedCombinations = [];
            var disabledCombinations = [];
            var combinations = combinationData['combination'];
            $.each(combinations, function( index2, combination ){
                var combID = combination.id;

                if (checked_ids.indexOf(combID) !== -1) {
                    selectedCombinations.push( combination );
                }
                else{
                    disabledCombinations.push( combination );
                }
            });

            var shouldDisableLength = combinations.length - 1;
            if( selectedCombinations.length == shouldDisableLength && disabledCombinations.length ){
                $.each(disabledCombinations, function( index3, combinationDisable ){
                    var combID = combinationDisable.id;
                    var combType = combinationDisable.type.toLowerCase();
    
                    if( combType == 'tone' ){
                        if( $('.thickbox-loading.modal_generate .product-tonestyles-container .product-tones-wrap input[type="checkbox"]').length ){
                            $('.thickbox-loading.modal_generate .product-tonestyles-container .product-tones-wrap input[type="checkbox"]').each(function(){
                                if( $(this).val() == combID ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    
                                    $(this).closest('label').addClass('disabled-label');

                                    var $inputcb = $(this);
                                    setTimeout( function(){
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 300 );
                                }
                            });
                        }
                    }
                    else if( combType == 'style' ){
                        if( $('.thickbox-loading.modal_generate .product-tonestyles-container input[type="radio"]').length ){
                            $('.thickbox-loading.modal_generate .product-tonestyles-container input[type="radio"]').each(function(){
                                if( $(this).val() == combID ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');
                                    
                                    var $inputcb = $(this);
                                    setTimeout( function(){
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 300 );
                                }
                            });
                        }
                    }
                    else if( combType == 'audience' ){
                        if( $('.thickbox-loading.modal_generate .product-tonestyles-container .product-tones-wrap .product-audiences-wrap input[type="checkbox"]').length ){
                            $('.thickbox-loading.modal_generate .product-tonestyles-container .product-tones-wrap .product-audiences-wrap input[type="checkbox"]').each(function(){
                                if( $(this).val() == combID ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');
                                    
                                    var $inputcb = $(this);
                                    setTimeout( function(){
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 300 );
                                }
                            });
                        }
                    }
                });
            }
        });
    }

    $(document).on('click', '.thickbox-loading.modal_generate .product-tonestyles-container input[type="checkbox"], .thickbox-loading.modal_generate .product-tonestyles-container input[type="radio"]', function(){
        set_disallowed_combinations_bulk();
    });

    $(document).on('click', '.wta-highlight-incorrect-pronouns-cb', function(){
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
            success: function() {
            }
        });
    }   

    function is_formal_tone_selected(){
        var formal_tone_selected = false;
        if( $('.wp-filter .product-tonestyles-container .product-tones-wrap input[type="checkbox"]').length ){
            $('.wp-filter .product-tonestyles-container .product-tones-wrap input[type="checkbox"]').each(function(){
                if( $(this).is(':checked') && $(this).val().toLowerCase() == 'formal' ){
                    formal_tone_selected = true;
                }
            });
        }

        return formal_tone_selected;
    }

    function get_pronouns_per_type( type = 'Informal' ){
        var pronounsTypeList = WTAI_OBJ.formalInformalPronouns;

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

    //display outdated message
    display_outdated_message();
    display_language_translation_ongoing_message();

    function display_outdated_message(){
        var versionOutdated = WTAI_OBJ.versionOutdated;
        var versionOutdatedMessage = WTAI_OBJ.versionOutdatedMessage;

        if( versionOutdated == '1' ){
            setTimeout(() => {
                if ( $('.writetext-table-list-wrapper' ).find('#outdated-message').length > 0  ){
                    $('.writetext-table-list-wrapper' ).find('#outdated-message').remove();
                }
                $('<div id="outdated-message" class="wta-update-notice error notice is-dismissible"><p>'+versionOutdatedMessage+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );

                $(window).trigger('resize');
            }, 1000);
        }
    }

    function display_language_translation_ongoing_message(){
        if( WTAI_OBJ.translation_ongoing == '1' && WTAI_OBJ.isCurrentLocaleEN != '1' ){        
            setTimeout(() => {
                if ( $('.writetext-table-list-wrapper' ).find('#wta-language-translation-ongoing-notice').length > 0  ){
                    $('.writetext-table-list-wrapper' ).find('#wta-language-translation-ongoing-notice').remove();
                }
                $('<div id="wta-language-translation-ongoing-notice" class="wta-language-translation-ongoing-notice error notice is-dismissible"><p>'+WTAI_OBJ.translationOngoingMessage+' </p></div>').insertAfter( $('.writetext-table-list-wrapper' ).find('.title-header') );

                $(window).trigger('resize');
            }, 1000);
        }
    }

    $(document).on('click', '#woocommerce-product-attributes.postbox.writetext-metabox .attr-checkboxes', function(){
        var product_id = 0;
        if( $('#edit_post_id').length ){
            product_id = $('#edit_post_id').attr('value');
        }

        if( product_id == 0 ){
            return;
        }

        var product_attributes = [];
        $('#woocommerce-product-attributes.postbox.writetext-metabox .attr-checkboxes').each(function(){
            if( $(this).is(':checked') ){
                product_attributes.push( $(this).attr('data-apiname') );
            }
        });

        var wtai_nonce = get_product_edit_nonce();

        //mayb record selected types
        var data = {
            action        : 'wtai_record_single_product_attribute_preference',
            product_attributes : product_attributes.join(','),
            product_id : product_id,
            wtai_nonce : wtai_nonce
        };

        recordSingleProductAttr = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data, 
            success: function() {
                recordSingleProductAttr = null;
            }
        });
    });

    function reset_bulk_options( default_style = '', default_tones = '', default_audiences = '', default_product_attributes = '', default_desc_min = 0, default_desc_max = 0, default_excerpt_min = 0, default_excerpt_max = 0 ){        
        //product attributes
        if ( $('#bulk-generate-modal').find('.bulk-prod-attribute-wrapper').length > 0 ){
            $('#bulk-generate-modal .bulk-prod-attribute-wrapper .product-attr-item .product-attr-cb').prop('checked', false);
            $('#bulk-generate-modal .bulk-prod-attribute-wrapper .product-cb-all').prop('checked', false);

            if( default_product_attributes ){
                var default_product_attributes_arr = default_product_attributes.split(',');

                $('#bulk-generate-modal .bulk-prod-attribute-wrapper .product-attr-item .product-attr-cb').each(function(){
                    var cb_value = $(this).val();
                    var cb = $(this);
                    $.each(default_product_attributes_arr, function( index, product_attr ){
                        if( product_attr == cb_value ){
                            cb.prop('checked', true);
                        }
                    });
                });

                if( $('#bulk-generate-modal .bulk-prod-attribute-wrapper .product-attr-item .product-attr-cb').length == $('#bulk-generate-modal .bulk-prod-attribute-wrapper .product-attr-item .product-attr-cb:checked').length ){
                    $('#bulk-generate-modal .bulk-prod-attribute-wrapper .product-cb-all').prop('checked', true);
                }
            }
        }

        //tones
        if ( $('#bulk-generate-modal').find('.product-tones-wrap').length > 0 ){
            $('#bulk-generate-modal').find('.product-tones-wrap').find('.product-tones-cb').prop('checked', false);
            $('#bulk-generate-modal').find('.product-tones-wrap').find('.product-cb-all').prop('checked', false);

            if( default_tones ){
                var default_tones_arr = default_tones.split(',');

                $('#bulk-generate-modal .product-tones-wrap .product-tones-cb').each(function(){
                    var cb_value = $(this).val();
                    var cb = $(this);
                    $.each(default_tones_arr, function( index, tone ){
                        if( tone == cb_value ){
                            cb.prop('checked', true);
                        }
                    });
                });

                if( $('#bulk-generate-modal .product-tones-wrap .product-tones-cb').length == $('#bulk-generate-modal .product-tones-wrap .product-tones-cb:checked').length ){
                    $('#bulk-generate-modal').find('.product-tones-wrap').find('.product-cb-all').prop('checked', true);
                }
            }
        }

        //audiences
        if ( $('#bulk-generate-modal').find('.product-audiences-wrap').length > 0 ){
            $('#bulk-generate-modal').find('.product-audiences-wrap').find('.product-audiences-cb').prop('checked', false);
            $('#bulk-generate-modal').find('.product-audiences-wrap').find('.product-cb-all').prop('checked', false);

            if( default_audiences ){
                var default_audiences_arr = default_audiences.split(',');

                $('#bulk-generate-modal .product-audiences-wrap .product-audiences-cb').each(function(){
                    var cb_value = $(this).val();
                    var cb = $(this);
                    $.each(default_audiences_arr, function( index, audience ){
                        if( audience == cb_value ){
                            cb.prop('checked', true);
                        }
                    });
                });

                if( $('#bulk-generate-modal .product-audiences-wrap .product-audiences-cb').length == $('#bulk-generate-modal .product-audiences-wrap .product-audiences-cb:checked').length ){
                    $('#bulk-generate-modal').find('.product-audiences-wrap').find('.product-cb-all').prop('checked', true);
                }
            }
        }

        //styles
        if ( $('#bulk-generate-modal').find('.product-styles-wrap').length > 0 ){
            $('#bulk-generate-modal').find('.product-styles-wrap').find('.product-styles-cb').prop('checked', false);

            if( default_style ){
                var default_style_arr = default_style.split(',');

                $('#bulk-generate-modal .product-styles-wrap .product-styles-cb').each(function(){
                    var cb_value = $(this).val();
                    var cb = $(this);
                    $.each(default_style_arr, function( index, style ){
                        if( style == cb_value ){
                            cb.prop('checked', true);
                        }
                    });
                });
            }
        }

        //reset default lengths for excerpt and description
        if( $('#bulk-generate-modal').find('#product_description_length_min').length ){
            $('#bulk-generate-modal').find('#product_description_length_min').val( default_desc_min ).trigger('change');
        }
        if( $('#bulk-generate-modal').find('#product_description_length_max').length ){
            $('#bulk-generate-modal').find('#product_description_length_max').val( default_desc_max ).trigger('change');
        }
        if( $('#bulk-generate-modal').find('#product_excerpt_length_min').length ){
            $('#bulk-generate-modal').find('#product_excerpt_length_min').val( default_excerpt_min ).trigger('change');
        }
        if( $('#bulk-generate-modal').find('#product_excerpt_length_max').length ){
            $('#bulk-generate-modal').find('#product_excerpt_length_max').val( default_excerpt_max ).trigger('change');
        }

        if( $('#bulk-generate-modal').find('.bulkcustomStyleRefprod').length ){
            $('#bulk-generate-modal').find('.bulkcustomStyleRefprod').prop('checked', false);

            $('.reference-product-wrapper').find('.bulkcustomStyleRefprodsel').addClass('disabled');
            $('#bulk-generate-modal').find('.product-tonestyles-container').find('label').removeClass('disabled');
            $('#bulk-generate-modal').find('.product-tonestyles-container').find('input').removeClass('disabled');
            $('#bulk-generate-modal').find('.product-tonestyles-container').find('input').removeAttr('disabled');

            $('select.bulkcustomStyleRefprodsel')[0].selectize.clear();
        }

        // Reset special instructions
        if ( $('#bulk-generate-modal').find('#wtai-bulk-other-details').length > 0 ){
            $('#bulk-generate-modal').find('#wtai-bulk-other-details').val('').trigger('change');
        }

        // Reset include ranked keywords
        if ( $('#bulk-generate-modal').find('#wtai-use-ranking-keywords').length > 0 ){
            $('#bulk-generate-modal').find('#wtai-use-ranking-keywords').prop('checked', false);
        }

        setTimeout( function(){
            try{
                if ($('.product-tonestyles-container-bulk').hasClass('tooltipstered')) {
                    $('.product-tonestyles-container-bulk').each(function(){
                        $(this).tooltipster('disable');
                    });
                }
            }
            catch(err) {
            }
        }, 300 );
    }

    $('.wta-hide-step-cb-wrap #wta-hide-step-cb').on('click', function(){
        var is_checked = 0;

        if( $(this).is(':checked') ){
            is_checked = 1;

            $('.wta-step-guideline').addClass('wta-hide');
        }
        else{
            $('.wta-step-guideline').removeClass('wta-hide');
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
            success: function() {
            }
        });
    });

    $(document).on('click', '.wta-cta-radio', function( e ){    
        if( $(this).closest('label').hasClass('disabled') ){
            $(this).prop('disabled', true);
            e.preventDefault();
            e.stopPropagation();
            return;
        }    

        var cta_type = $(this).val();

        lastGenerationTypeSelected = cta_type;

        if( cta_type == 'rewrite' ){
            $('.page-generate-all').attr('data-rewrite', '1');
            $('.wta-cta-type-label').text( WTAI_OBJ.rewriteCTAText );

            $('.customStyleRefprod').prop('disabled', true);
            $('.customStyleRefprod').prop('checked', false);
            $('.customStyleRefprod').closest('label').addClass('disabled-label');
            $('.customStyleRefprodsel').addClass('disabled');

            //disable_alt_images_for_reference_and_rewrite();

            setTimeout( function(){
                updateRewriteButtonCreditCount();
            }, 50 );

            setTimeout(function() {
                updateToolTipForStyleTone( WTAI_OBJ.tooltipDisableToneStyleMessage1, 0 );      
                updateToolTipForAudience( WTAI_OBJ.tooltipDisableAudienceMessage1, 0 );      
                updateToolTipForReferenceProduct( WTAI_OBJ.tooltipDisableReferenceMessage2, 1, 'full' );      
            }, 300);
        }
        else{
            $('.page-generate-all').attr('data-rewrite', '0');
            $('.wta-cta-type-label').text( WTAI_OBJ.generateCTAText );

            $('.postbox-process-style-tone-wrapper .button-label').removeClass('disabled-select');

            if( $('.customStyleRefprod').closest('.reference-product-label-wrapper').hasClass('wta-disable-premium-feature') == false ){
                $('.customStyleRefprod').prop('disabled', false);
                $('.customStyleRefprod').closest('label').removeClass('disabled-label');
            }
            
            if( $('.customStyleRefprodsel').val() == '' ){
                $('.customStyleRefprod').prop('checked', false);
            }
            
            $('.customStyleRefprodsel').removeClass('disabled');

            //disable_alt_images_for_reference_and_rewrite();

            setTimeout( function(){
                updateGenerateAllButtonCreditCount();
            }, 50 );

            updateToolTipForStyleTone( WTAI_OBJ.tooltipDisableToneStyleMessage1, 0 );      
            updateToolTipForAudience( WTAI_OBJ.tooltipDisableAudienceMessage1, 0 );  
            updateToolTipForReferenceProduct( WTAI_OBJ.tooltipDisableReferenceMessage2, 1, 'partial' );
        }
    });

    $(document).on('click', '.single-transfer-btn-wrapper button.wta-single-transfer-btn', function(){
        if( $(this).hasClass('wta-single-transfer-alt-btn') ){
            console.log("bypass transfer normal text types");
            return;
        }

        $('#restore-global-setting-completed').hide();

        var type = $(this).attr('data-type');

        if( $(this).hasClass('disabled_button') ){
            return;
        }

        if( $('#message.error').length ) {
            $('#message.error').remove();
        }

        popupGenerateCompleted('hide');

        $('.ai-logo').addClass('hide');
        $('.global-loader').addClass('is-active');

        var values = {};
        var ids = {};
        var fieldsToProcess = [];
        $('#postbox-container-2').find('.writetext-metabox-' + type).each( function(){
            var data_object = $(this);

            var saveField = true;
            var id = '';
            if( saveField ){
                var type = data_object.find('.checkboxes').data('type');
                var source_val = '';
                data_object.find('.columns-1').addClass('loading');
                data_object.find('.single-button-text').addClass('disabled');
                if ( data_object.find('.columns-3').find('.wp-editor-wrap').length > 0 ){
                    data_object.find('.columns-3').find('.wp-editor-wrap').addClass('loading');
                } else if ( data_object.find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                    data_object.find('.columns-3').find('.wp_editor_setup_others').addClass('loading');
                } else {
                    data_object.find('.columns-3').find('textarea').prop('disabled', true );
                }

                if ( data_object.find('.columns-3').find('.wp_editor_setup').length > 0 ){
                    id = data_object.find('.columns-3').find('.wp_editor_setup').attr('id');
                    source_val =  wp.editor.getContent(id); // Visual tab is active
                } else if ( data_object.find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                    id = data_object.find('.columns-3').find('.wp_editor_setup_others').attr('id');
                    source_val =  wp.editor.getContent(id); // Visual tab is active
                } else if ( data_object.find('.columns-3').find('textarea').length > 0 ){
                    source_val =  data_object.find('.columns-3').find('textarea').val();
                }

                var hasChange = false;
                if( data_object.find('.wta-single-transfer-btn').hasClass('disabled_button') == false ){
                    hasChange = true;
                    fieldsToProcess.push( type );
                }

                //hasChange = true;
                //fieldsToProcess.push( type );

                /*console.log('source_val', source_val);
                console.log(' disabled ' + type, data_object.find('.wta-single-transfer-btn').hasClass('disabled_button'));*/

                updateHiddentext(id);

                if ( hasChange && source_val && data_object.find('.columns-3').find('input[type="hidden"]').attr('value') ) {
                    ids[type] = data_object.find('.columns-3').find('input[type="hidden"]').attr('value');
                    values[type] = source_val;

                    data_object.addClass('disabled_click');
                }
            }
        }); 

        $('.writetext-slide-right-text-wrapper .close').addClass('disabled');
        $('.writetext-slide-right-text-wrapper .button-prev').addClass('disabled-nav');
        $('.writetext-slide-right-text-wrapper .button-next').addClass('disabled-nav');

        var date = new Date();
        var offset = date.getTimezoneOffset();
        var api_publish = 1;
        var submittype = 'bulk_transfer';
        var wtai_nonce = get_product_edit_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_store_bulk_text',
                browsertime : offset,
                product_id  :  $('#edit_post_id').attr('value'),
                data_ids    : ids, 
                data_fields : values,
                publish: api_publish,
                submittype: submittype,
                wtai_nonce: wtai_nonce,
            },
            success: function( data ){
                if( data.access ){
                    if ( data.message ) {
                        if ( $('.writetext-edit-product-line' ).find('.wtai-error-notice').length > 0  ){
                            $('.writetext-edit-product-line' ).find('.wtai-error-notice').remove();
                        }

                        if ( data.message == 'expire_token' ){
                            if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                $('.writetext-edit-product-line' ).find('#message').remove();
                            }
                            $('<div id="message" class="error notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        } else {
                            if ( $('.writetext-edit-product-line' ).find('#message').length > 0  ){
                                $('.writetext-edit-product-line' ).find('#message').remove();
                            }
                            $('<div id="message" class="wtai-error-notice error notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        }

                        $('.writetext-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');
                    } else {
                        if ( data.results ){
                            if ( submittype == 'bulk_transfer' ) {

                                $.each( data.results[ $('#edit_post_id').attr('value') ], function ( post_field_type, post_field_value ) {
                                    var textcount = '';
                                    var class_limit = '';
                                    switch( post_field_type ){
                                        case 'product_description':
                                        case 'product_excerpt':
                                            
                                            break;
                                        default:
                                            
                                            var source_string_count =  post_field_value['count'];
                                            var count = source_string_count+'/'+WTAI_OBJ.text_limit[post_field_type];
                                            count = '<span class="char-count">'+WTAI_OBJ.char.replace('%char%', count)+'</span>';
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

                                    var content = data.results[ $('#edit_post_id').attr('value') ][post_field_type]['text'];
                                    content = $('<div>').html(content);
                                    content.find('.highlight, .highlight2').contents().unwrap();
                                    var htmlContent = content.html();

                                    var generatedText = '';
                                    if( post_field_type == 'product_description' || post_field_type == 'product_excerpt' ){
                                        generatedText = htmlContent;
                                    }
                                    else{
                                        //generatedText = htmlContent.replace(/\n/g, '<br>');
                                        generatedText = htmlContent;
                                        generatedText = removeLastBR( generatedText );
                                    }

                                    var generatedCharCount = 0;
                                    var generatedCharCountCredit = 0;
                                    if( post_field_type == 'product_description' || post_field_type == 'product_excerpt' ){
                                        generatedCharCount = data.results[ $('#edit_post_id').attr('value') ][post_field_type]['string_count'];
                                        generatedCharCountCredit = data.results[ $('#edit_post_id').attr('value') ][post_field_type]['string_count_credit'];
                                    }
                                    else{
                                        generatedCharCount = $('#product-details-'+post_field_type ).find('.generate-value-wrapper .char-counting .char-count').attr('data-count');
                                        generatedCharCountCredit = generatedCharCount;
                                    }
                                    
                                    var generatedWordCount = $('#product-details-'+post_field_type ).find('.generate-value-wrapper .char-counting .word-count').attr('data-count');

                                    $('#product-details-'+post_field_type ).find('.current-value-wrapper').find('.current-text').find('p').html( generatedText );
                                    $('#product-details-'+post_field_type ).find('.current-value-wrapper').find('.wta-static-count-display').find('.char-count').html( generatedCharCount );
                                    $('#product-details-'+post_field_type ).find('.current-value-wrapper').find('.wta-static-count-display').find('.char-count').attr( 'char-count-credit', generatedCharCountCredit );
                                    $('#product-details-'+post_field_type ).find('.current-value-wrapper').find('.wta-static-count-display').find('.word-count').html( generatedWordCount );
                                 
                                    updateProductGridTransfer(post_field_type,htmlContent);
                                    
                                    var id = '';
                                    if ( $('#product-details-'+post_field_type).find('.inside').find('.columns-3').find('.wp_editor_setup').length > 0 ){
                                        id = $('#product-details-'+post_field_type).find('.inside').find('.columns-3').find('.wp_editor_setup').attr('id');
                                    } else if ( $('#product-details-'+post_field_type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').length > 0 ){
                                        id = $('#product-details-'+post_field_type).find('.inside').find('.columns-3').find('.wp_editor_setup_others').attr('id');
                                    }    

                                    if( id != '' ){
                                        updateHiddentext(id);
                                    }
                                });

                                rewrite_toggle_credit_behavior();
                            } 

                            $.each( data.results, function( post_id, post_fields ){
                                $.each(post_fields, function( post_field, post_values ) {
                                    var table_row_object = $('#wta_table_list_'+post_id);
                                    if ( post_field == 'generate_date' || post_field == 'transfer_date' ){
                                        table_row_object.find('.wta_'+post_field).html(post_values);
                                    } else {
                                        table_row_object.find('.'+post_field).html(post_values['trim']);
                                        table_row_object.find('.'+post_field).attr('data-text', post_values['text']);
                                        if (post_field.indexOf('wta_') !== -1) {
                                            var nonwta = post_field.replace('wta_', '');
                                            if ( table_row_object.find('.transfer_'+nonwta).find('.transfer_feature').hasClass('disabled_button') ){
                                                table_row_object.find('.transfer_'+nonwta).find('.transfer_feature').removeClass('disabled_button');
                                            }
                                        } else {
                                            var nonwta = post_field;
                                        }

                                        //lets reenable tooltip
                                        if( post_values['trim'] != post_values['text'] ){                                       
                                            table_row_object.find('.wta_'+post_field).html(post_values['trim']);
                                            table_row_object.find('.wta_'+post_field).attr('data-text', post_values['text']);

                                            table_row_object.find('.column-'+post_field).html(post_values['trim']);
                                            table_row_object.find('.column-'+post_field).attr('data-text', post_values['text']);

                                            if( $('.wta-show-comparison #comparison').is(':checked') ){    
                                                if( table_row_object.find('.wta_'+post_field).hasClass( 'tooltip_hover' ) == false ){
                                                    table_row_object.find('.wta_'+post_field).addClass('tooltip_hover');

                                                    table_row_object.find('.wta_'+post_field).tooltipster(tooltipster_var);

                                                    table_row_object.find('.column-'+post_field).addClass('tooltip_hover');
                                                    table_row_object.find('.column-'+post_field).tooltipster(tooltipster_var);
                                                }
                                            }
                                        }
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
                    var class_name = 'error notice ';
                    if ( message ){
                        $('<div id="message" class="'+class_name+' is-dismissible">'+message+'</div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                    }
                }  

                $('#postbox-container-2').find('.writetext-metabox-' + type).each( function(){
                    var data_object = $(this);
                    data_object.find('.columns-1').removeClass('loading');
                    data_object.find('.single-button-text').removeClass('disabled');
                    if ( data_object.find('.columns-3').find('.wp-editor-wrap').length > 0 ){
                        data_object.find('.columns-3').find('.wp-editor-wrap').removeClass('loading');
                    } else {
                        data_object.find('.columns-3').find('textarea').prop('disabled', false );
                    }

                    data_object.removeClass('disabled_click');

                    data_object.find('.wta-transferred-status-label').hide();
                    data_object.find('.wta-single-transfer-btn').addClass('disabled_button');
                    data_object.find('.wta-single-transfer-btn').removeClass('has-data-to-transfer');

                    // hide review status
                    data_object.find('.wta-status-postheader .wta-status-label.rewrite .wta-extension-review-comment-form').html( '' );
                    data_object.find('.wta-status-postheader .wta-status-label.rewrite .wta-extension-review-label').html('');
                    data_object.find('.wta-status-postheader .wta-status-label.rewrite').addClass('hidden');

                    updateToolTipForTransferSingleButton( 1 );

                    
                }); 

                $('#postbox-container-2').find('.writetext-metabox' + type).each( function(){
                    var data_object = $(this);
                    if ( data_object.hasClass('metabox-update') ) {
                        data_object.removeClass('metabox-update');
                    }
                }); 

                after_transfer_review_state();

                bulk_transfer_button_behavior();
                handle_save_button_state();
            }
        });         
    });

    $(document).on('click', '.single-transfer-btn-wrapper button.wta-single-transfer-alt-btn', function(){
        popupGenerateCompleted('hide');
        $('#restore-global-setting-completed').hide();

        if( $(this).hasClass('disabled_button') ){
            return;
        }

        if( WTAI_OBJ.is_premium != '1' ){
            return;
        }

        if( $('#message-alt-error.error').length ) {
            $('#message-alt-error.error').remove();
        }        

        $('.ai-logo').addClass('hide');
        $('.global-loader').addClass('is-active');

        $('.writetext-slide-right-text-wrapper .close').addClass('disabled');
        $('.writetext-slide-right-text-wrapper .button-prev').addClass('disabled-nav');
        $('.writetext-slide-right-text-wrapper .button-next').addClass('disabled-nav');

        var data_object = $(this).closest('.wta-image-alt-metabox');
        var attachment_id = $(this).attr('data-image-id');
        var product_id = $(this).attr('data-product-id');
        var text_id = $(this).attr('data-id');
        var alt_text = data_object.find('.wp_editor_setup_alt').val();

        if( alt_text != '' ){
            var values = [];
            var value = {
                attachment_id: attachment_id,
                text_id: text_id,
                alt_text: alt_text,
            }
            values.push(value);

            console.log("do alt text transfer single >> " + attachment_id + " >> " + product_id + ' >> ' + text_id);
            
            var api_publish = 1;
            var submittype = 'transfer';

            handle_alt_text_save_and_transfer( product_id, values, api_publish, submittype );
        }
    });

    function handle_alt_text_save_and_transfer( product_id, values, api_publish, submittype ){
        var date = new Date();
        var offset = date.getTimezoneOffset();

        $('#postbox-container-2 .alt-writetext-metabox').addClass('disabled_click');
        
        var wtai_nonce = get_product_edit_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_transfer_image_alt_text',
                browsertime : offset,
                product_id  :  product_id,
                data_values: values,
                publish: api_publish,
                submittype: submittype,
                wtai_nonce: wtai_nonce,
            },
            success: function( data ){
                $('#postbox-container-2 .alt-writetext-metabox').removeClass('disabled_click');

                if( data.access ){
                    if ( data.message ) {
                        if ( data.message == 'expire_token' ){
                            if ( $('.writetext-edit-product-line' ).find('#message-alt-error').length > 0  ){
                                $('.writetext-edit-product-line' ).find('#message-alt-error').remove();
                            }
                            $('<div id="message-alt-error" class="error notice is-dismissible"><p>'+WTAI_OBJ.expire_token+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        } else {
                            if ( $('.writetext-edit-product-line' ).find('#message-alt-error').length > 0  ){
                                $('.writetext-edit-product-line' ).find('#message-alt-error').remove();
                            }
                            $('<div id="message-alt-error" class="error notice is-dismissible"><p>'+data.message+' </p></div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                        }

                        $('.writetext-slide-right-text-wrapper').animate({ scrollTop: 0 }, 'fast');
                    } else {
                        if ( data.results ){
                            if( submittype == 'transfer' ){
                                $.each(values, function( value_index, alt_data ) {
                                    var attachment_id = alt_data.attachment_id;
                                    var text_id = alt_data.text_id;
                                    var generated_text = alt_data.alt_text;

                                    var data_object = $('.wta-image-alt-metabox-' + attachment_id);

                                    // Transfer to WP platform
                                    var generatedCharCount = 0;
                                    var generatedCharCountCredit = 0;
                                    
                                    generatedCharCount = data_object.find('.generate-value-wrapper .char-counting .char-count').attr('data-count');
                                    generatedCharCountCredit = generatedCharCount;
                                    
                                    var generatedWordCount = data_object.find('.generate-value-wrapper .char-counting .word-count').attr('data-count');

                                    data_object.find('.current-value-wrapper').find('.current-text').find('p').html( generated_text );
                                    data_object.find('.current-value-wrapper').find('.wta-static-count-display').find('.char-count').html( generatedCharCount );
                                    data_object.find('.current-value-wrapper').find('.wta-static-count-display').find('.char-count').attr( 'char-count-credit', generatedCharCountCredit );
                                    data_object.find('.current-value-wrapper').find('.wta-static-count-display').find('.word-count').html( generatedWordCount );
                                    
                                    data_object.find('.wta-alt-transferred-status-label').hide();
                                    data_object.find('.wta-single-transfer-btn').addClass('disabled_button');
                                    data_object.find('.wta-single-transfer-btn').removeClass('has-data-to-transfer');

                                    var image_elem_id = data_object.find('.wp_editor_setup_alt').attr('id');
                                    updateHiddentextTexarea( image_elem_id );
                                });
                                
                                updateToolTipForTransferSingleButton( 1 );
                            }
                            else{
                                $.each(values, function( value_index, alt_data ) {
                                    var attachment_id = alt_data.attachment_id;
                                    var data_object = $('.wta-image-alt-metabox-' + attachment_id);
                                    var image_elem_id = data_object.find('.wp_editor_setup_alt').attr('id');

                                    updateHiddentextTexarea( image_elem_id );
                                });
                            }

                            bulk_transfer_button_behavior();
                            handle_save_button_state();
                        }
                    }
                } else {
                    var message = '<p>'+WTAI_OBJ.access_denied+'</p>';    
                    var class_name = 'error notice ';
                    if ( message ){
                        $('<div id="message-alt-error" class="'+class_name+' is-dismissible">'+message+'</div>').insertAfter( $('.writetext-edit-product-line' ).find('.wp-header-end') );
                    }
                }  
            }
        });
    }

    function initializeToolTipForGenerateFilter(){
        try{        
            $('.wta-tone-style-filter-label').each(function(){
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

                //disable this by default
                $(this).tooltipster('disable');
            });
        }
        catch( err ){
        }

        try{ 
            $('.wta-audience-filter-label').each(function(){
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

                //disable this by default
                $(this).tooltipster('disable');
            });
        }
        catch( err ){
        }

        try{ 
            //full
            $('.wta-filter-main-wrap .wta-reference-product-filter').each(function(){
                var $elem = $(this);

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

                //disabled this by default
                $elem.tooltipster('disabled');
            });
        }
        catch( err ){
            //console.log("reference filter error " + err.message);
        }

        try{ 
            $('.wta-cta-radio-option-label').each(function(){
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

    function initializeToolTipForSingleTransferButtons(){
        try{ 
            $('.wta-single-transfer-btn').each(function(){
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

    function updateToolTipForStyleTone( tooltipMessage, isEnabled = 1 ){
        try{
            $('.wta-tone-style-filter-label').each(function(){
                $(this).tooltipster('content', tooltipMessage);
    
                if( isEnabled == 1 ){
                    $(this).tooltipster('enable');
                }
                else{
                    $(this).tooltipster('disable');
                }
            });
        }
        catch( err ){
        }
    }

    function updateToolTipForAudience( tooltipMessage, isEnabled = 1 ){
        try{
            $('.wta-audience-filter-label').each(function(){
                $(this).tooltipster('content', tooltipMessage);

                if( isEnabled == 1 ){
                    $(this).tooltipster('enable');
                }
                else{
                    $(this).tooltipster('disable');
                }   
            });
        }
        catch( err ){
        }
    }

    function updateToolTipForReferenceProduct( tooltipMessage, isEnabled = 1, display = 'full' ){
        try{
            $('.wta-reference-product-filter').each(function(){
                $(this).tooltipster('content', tooltipMessage);

                if( isEnabled == 1 && display == 'full' ){
                    $(this).tooltipster('enable');
                }
                else{
                    $(this).tooltipster('disable');
                }   
            });
        }
        catch(err) {
        }
    }

    function toggleRewriteDisabledTooltip( tooltipMessage = '', enabled = 1 ){
        var showTooltip = 0;

        if( $('#postbox-container-2').find('.writetext-metabox .checkboxes:checked').length > 0 ){        
            if( enabled == 1 ){
                if( hasRewriteText() ){
                    $('#wta_cta_generate_type-generate').prop('checked', true);
                    $('#wta_cta_generate_type-rewrite').prop('disabled', false);
                    $('#wta_cta_generate_type-rewrite').closest('label').removeClass('disabled');
                }
                else{
                    showTooltip = 1;
                }
            }
            else{
                $('#wta_cta_generate_type-generate').prop('checked', true);
                $('#wta_cta_generate_type-rewrite').prop('disabled', true);
                $('#wta_cta_generate_type-rewrite').closest('label').addClass('disabled');
                
                showTooltip = 1;
            }
        }

        toggleRewriteDisabledTooltipState( tooltipMessage, showTooltip );
    }

    function toggleRewriteDisabledTooltipState( tooltipMessage = '', showTooltip = 1 ){
        try{
            $('.wta-cta-radio-option-label').each(function(){
                $(this).tooltipster('content', tooltipMessage );
    
                if( showTooltip == 1 ){
                    $(this).tooltipster('enable');
                }
                else{
                    $(this).tooltipster('disable');
                }
            });
        }
        catch( err ){
        }
    }

    function hasRewriteText(){
        var hasDataText = false;
        $('#postbox-container-2').find('.writetext-metabox').each(function() {
            var content = $(this).find('.columns-1').find('.text-message').text();
            var cbChecked = $(this).find('.checkboxes').is(':checked');
           
            if ( content.trim() != '' && cbChecked ) {
                hasDataText = true;                
            }
        });

        return hasDataText;
    }

    function updateToolTipForTransferSingleButton( isEnabled = 1 ){
        try{
            $('.wta-single-transfer-btn').each(function(){
                var tooltipMessage = WTAI_OBJ.tooltipActiveTransferSingle;
                if( $(this).hasClass('disabled_button') ){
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

    initializeDisabledGenerateFieldTooltip();

    function initializeDisabledGenerateFieldTooltip(){
        $('.wta-generate-disable-overlay-wrap').each(function(){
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

    function wtai_clean_up_html_string(html) {
        // Allowed tags and their corresponding allowed attributes
        var allowedTags = {
            'ul': [],
            'li': [],
            'ol': [],
            'p': ['style'],
            'blockquote': [],
            'strong': [],
            'em': [],
            'pre': [],
            'del': [],
            'h1': [],
            'h2': [],
            'h3': [],
            'h4': [],
            'h5': [],
            'h6': [],
            'a': ['href'],
            'hr': [],
            'br': [],
            'span': ['style'],
            'u': []
        };

        // Create a new HTML document
        var doc = document.implementation.createHTMLDocument();

        // Remove script elements
        $(doc).find('script').remove();

        // Remove style elements
        $(doc).find('style').remove();

        // Set the document's body innerHTML to the provided HTML
        doc.body.innerHTML = html;

        // Get all elements in the document body
        var elements = doc.body.querySelectorAll('*');

        // Loop through each element
        elements.forEach(function(element) {
            var tagName = element.tagName.toLowerCase();

            // Remove the element if it is not in the allowed tags list
            if (!(tagName in allowedTags)) {
                element.parentNode.removeChild(element);
                return;
            }

            // Remove all attributes except the allowed ones
            var attributes = element.attributes;

            for (var i = attributes.length - 1; i >= 0; i--) {
                var attributeName = attributes[i].name;

                if (allowedTags[tagName].indexOf(attributeName) !== -1) {
                    // If the attribute is 'href' for <a> tag, replace it with '#'
                    if (tagName === 'a' && attributeName === 'href') {
                        element.setAttribute('href', '#');
                    }

                    if (attributeName === 'style') {
                        var styleValue = element.getAttribute('style');
                        var allowedStyles = [];

                        // Specify allowed styles for specific tags
                        if (tagName === 'p') {
                            allowedStyles.push('text-align');
                        } else if (tagName === 'span') {
                            allowedStyles.push('text-decoration');
                            allowedStyles.push('color');
                        }

                        // Parse the current 'style' attribute and keep only allowed styles
                        var styleArray = [];
                        var styles = styleValue.split(';');
                        styles.forEach(function(style) {
                            var parts = style.split(':');
                            var key = parts[0].trim();
                            if (allowedStyles.indexOf(key) !== -1) {
                                styleArray.push(style);
                            }
                        });

                        // Set the modified 'style' attribute
                        element.setAttribute('style', styleArray.join(';'));
                    }
                } else {
                    element.removeAttribute(attributeName);
                }
            }

            // If <a> tag doesn't have an 'href' attribute, add 'href="#"'
            if (tagName === 'a' && !element.hasAttribute('href')) {
                element.setAttribute('href', '#');
            }
        });

        // Get the cleaned HTML from the document body
        var cleanedHtml = doc.body.innerHTML;

        return cleanedHtml;
    }   

    function after_transfer_review_state(){
        var transfer_ctr = 0;
        $('#postbox-container-2').find('.writetext-metabox').each( function(){
            var data_object = $(this);
            if( data_object.find('.wta-transferred-status-label').is(':visible') == false ){
                transfer_ctr++;
            }
        }); 

        console.log('transfer counter ' + transfer_ctr + ' >> ' + $('#postbox-container-2').find('.writetext-metabox').length );

        if( transfer_ctr == $('#postbox-container-2').find('.writetext-metabox').length ){
            //check mark as reviewed
            $('.wta-review-check').prop('checked', true);
            $('.wta-review-check').prop('disabled', true);
            $('.wta-review-check').closest('.review-wrapper').addClass('wta-review-wrapper-disabled');
        }
        else{
            //check mark as reviewed
            $('.wta-review-check').prop('checked', false);
            $('.wta-review-check').prop('disabled', false);
            $('.wta-review-check').closest('.review-wrapper').removeClass('wta-review-wrapper-disabled');
        }
    }

    $(document).on('click', '.wta-restore-global-settings', function( e ){
        e.preventDefault();

        popupGenerateCompleted('hide');

        $('.global-loader').addClass('is-active');

        if( $('body.open-single-slider').length && $('#edit_post_id').length ){
            $('.ai-logo').addClass('hide');
        }

        var wtai_nonce = get_product_edit_nonce();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_reset_user_preferences',
                wtai_nonce : wtai_nonce
            },
            success: function(data) {
                //display the popup

                $('.global-loader').removeClass('is-active');

                if( $('body.open-single-slider').length && $('#edit_post_id').length ){
                    $('.tone_and_styles_select .reset').trigger('click');

                    $('.ai-logo').removeClass('hide');
                }

                //reset bulk settings
                reset_bulk_options( data.default_style, data.default_tones, data.default_audiences, data.default_product_attributes, data.default_desc_min, data.default_desc_max, data.default_excerpt_min, data.default_excerpt_max );

                $('#restore-global-setting-completed').show();
            }
        });
    });

    $('#restore-global-setting-completed .loading-details-container .loading-header-wrapper .loading-button-action').on('click', function( e ){
        e.preventDefault();

        $('#restore-global-setting-completed').hide();
    });

    $(document).click(function(e) {
        var popup = $('#restore-global-setting-completed');

        if (!popup.is(e.target) && popup.has(e.target).length === 0) {
            if ($('#restore-global-setting-completed').is(':visible')) {
                $('#restore-global-setting-completed').hide();
            }
        }
    });

    function handle_single_product_edit_state( is_premium ){
        WTAI_OBJ.is_premium = is_premium;

        // Bypass premium features
        if( WTAI_OBJ.current_user_can_generate == '0' ){
            $('.wta-disable-premium-feature').removeClass('wta-disable-premium-feature');
            return;
        }

        if( is_premium == '1' ){
            //general premium bandges
            $('.wta-premium-wrap').addClass('wta-hide-premium-feature');

            //ads
            $('.wta-ads-placeholder-wrap').addClass('wta-hide-premium-feature');

            //keyword analysis
            $('.wta-keyword-analysis-options-wrap').removeClass('wta-disable-premium-feature');

            //highlight cb
            $('.wta-highlight-premium-dummy-cb-wrap').hide();
            $('.wta-highlight-cb-wrap').show();
            $('.wta-highlight-premium-dummy-cb').attr('highlight-force-disable', 'no');

            //reference product
            $('.reference-product-label-wrapper').removeClass('wta-disable-premium-feature');
            $('.reference-product-select-wrapper').removeClass('wta-disable-premium-feature');
            
            var generationType = $('input[name="wta_cta_generate_type"]:checked').val();
            if( generationType != 'rewrite' ){
                $('.customStyleRefprod').prop('disabled', false);
            }

            //rewrite
            $('.wta-cta-radio-label-rewrite').removeClass('wta-disable-premium-feature');
            $('.wta-cta-radio-label-rewrite').removeClass('wta-disable-premium-feature-beige');
            $('#wta_cta_generate_type-rewrite').prop('disabled', false);

            //other product details
            $('.wta-other-product-details-main-wrap').removeClass('wta-disable-premium-feature');
            $('#woocommerce-product-attributes #other-product-details').prop('disabled', false);

            //custom tone and styles
            $('.wta-filter-main-wrap .customToneCb').prop('disabled', false);
            $('.wta-filter-main-wrap .customStyleCb').prop('disabled', false);
            $('.wta-filter-main-wrap .customToneText').prop('disabled', false);
            $('.wta-filter-main-wrap .customStyleText').prop('disabled', false);

            //suggested audience
            $('.wta-filter-main-wrap .input-text-suggested-audiance').prop('disabled', false);
            $('.wta-filter-main-wrap .regenerate-audience').removeClass('disabled');
            $('.wta-suggested-audience-list-wrap').removeClass('wta-disable-premium-feature');

            //bulk action
            $('.wta-bulk-action-option-wrap').removeClass('wta-disable-premium-feature');

            //body global flex class
            $('body').removeClass('wta-premium-badge-displayed');       
            
            //grid transfer
            if( $('.wp-list-table .cwe-action-button.transfer').length > 0 ){
                $('.wp-list-table .cwe-action-button.transfer').removeClass('wta-hidden-transfer-link');
            }
            else{
                $('.wp-list-table tr td.has-row-actions .row-actions').append('<span class="transfer"> | <a href="#" class="cwe-action-button transfer" data-action="transfer">' + WTAI_OBJ.transfer_btn_label + '</a></span>');
            }

            //alt text
            $('.alt-writetext-metabox .inside').removeClass('wta-disable-premium-feature');
            if( $('.wta-image-alt-metabox .checkboxes-alt').length > 0 ){
                $('.alt-writetext-metabox .checkboxes-alt-text-all').prop('disabled', false);
                $('.wta-image-alt-metabox .checkboxes-alt').prop('disabled', false);
            }

            //featured image
            $('.wta-product-attr-image-wrap .post-main-image li').removeClass('wta-disable-premium-feature');
            $('.wta-product-attr-image-wrap .post-main-image #product-main-image').prop('disabled', false);
        }
        else{
            //general premium bandges
            $('.wta-premium-wrap').removeClass('wta-hide-premium-feature');

            //ads
            $('.wta-ads-placeholder-wrap').removeClass('wta-hide-premium-feature');

            //keyword analysis
            $('.wta-keyword-analysis-options-wrap').addClass('wta-disable-premium-feature');

            //highlight cb
            $('.wta-highlight-premium-dummy-cb-wrap').show();
            $('.wta-highlight-cb-wrap').hide();
            $('.wta-highlight-premium-dummy-cb').attr('highlight-force-disable', 'yes');

            //reference product
            $('.reference-product-label-wrapper').addClass('wta-disable-premium-feature');
            $('.reference-product-select-wrapper').addClass('wta-disable-premium-feature');
            $('.customStyleRefprod').prop('disabled', true);
            $('.customStyleRefprod').prop('checked', false).trigger('change');

            //rewrite
            $('.wta-cta-radio-label-rewrite').addClass('wta-disable-premium-feature');
            $('.wta-cta-radio-label-rewrite').addClass('wta-disable-premium-feature-beige');
            $('#wta_cta_generate_type-rewrite').prop('disabled', true);
            $('#wta_cta_generate_type-rewrite').prop('checked', false);
            $('#wta_cta_generate_type-generate').prop('checked', true);

            //other product details
            $('.wta-other-product-details-main-wrap').addClass('wta-disable-premium-feature');
            //$('#field-input-otherproductdetails').val('');

            if( $('#woocommerce-product-attributes #other-product-details').is(':checked') ){
                $('#woocommerce-product-attributes #other-product-details').prop('checked', false).trigger('change');
            }

            $('#woocommerce-product-attributes #other-product-details').prop('disabled', true);

            //custom tone and styles
            if( $('.wta-filter-main-wrap .customToneCb').is(':checked') ){
                $('.wta-filter-main-wrap .customToneCb').prop('checked', false);
            }
            if( $('.wta-filter-main-wrap .customStyleCb').is(':checked') ){
                $('.wta-filter-main-wrap .customStyleCb').prop('checked', false);
            }

            setTimeout(function() {
                get_tone_style_count();
            }, 300);

            $('.wta-filter-main-wrap .customToneCb').prop('disabled', true);
            $('.wta-filter-main-wrap .customStyleCb').prop('disabled', true);
            $('.wta-filter-main-wrap .customToneText').prop('disabled', true);
            $('.wta-filter-main-wrap .customStyleText').prop('disabled', true);

            $('.wta-filter-main-wrap .input-text-suggested-audiance').prop('disabled', true);
            $('.wta-filter-main-wrap .regenerate-audience').addClass('disabled');
            $('.wta-suggested-audience-list-wrap').addClass('wta-disable-premium-feature');

            //bulk action
            $('.wta-bulk-action-option-wrap').addClass('wta-disable-premium-feature');

            //body global flex class
            $('body').addClass('wta-premium-badge-displayed');

            //grid transfer
            if( $('.wp-list-table .cwe-action-button.transfer').length > 0 ){
                $('.wp-list-table .cwe-action-button.transfer').addClass('wta-hidden-transfer-link');
            }

            //alt text
            $('.alt-writetext-metabox .inside').addClass('wta-disable-premium-feature');
            if( $('.wta-image-alt-metabox .checkboxes-alt').length > 0 ){
                $('.alt-writetext-metabox .checkboxes-alt-text-all').prop('disabled', true);
                $('.alt-writetext-metabox .checkboxes-alt-text-all').prop('checked', false);
                $('.wta-image-alt-metabox .checkboxes-alt').prop('disabled', true);
                $('.wta-image-alt-metabox .checkboxes-alt').prop('checked', false);
            }

            //featured image
            $('.wta-product-attr-image-wrap .post-main-image li').addClass('wta-disable-premium-feature');
            $('.wta-product-attr-image-wrap .post-main-image #product-main-image').prop('disabled', true);
            $('.wta-product-attr-image-wrap .post-main-image #product-main-image').prop('checked', false);
        }
    }

    function get_tone_style_count(){
        var tone_count = $('.wp-filter .product-tonestyles-container .product-tones-wrap input[type="checkbox"]:checked').length;
        var style_count = $('.wp-filter .product-tonestyles-container .product-styles-wrap input[type="radio"]:checked').length;

        var total_count = tone_count + style_count;

        $('.tone_and_style_form_wrapper .tone_and_styles_select').find('.button-label').find('.button-num').text(total_count);
    }

    function handle_density_premium_state(is_premium ){
        // Bypass premium features
        if( WTAI_OBJ.current_user_can_generate == '0' ){
            return;
        }

        if( is_premium == '1' ){
            //handle density
            $('.wta-keyword-analysis-options-wrap .semantic-keyword.active .per').removeClass('per-force-hide');
            $('.wta-keyword-analysis-options-wrap .target-keywords-list-wrapper .result .per').removeClass('per-force-hide');
        }
        else{
            //handle density
            $('.wta-keyword-analysis-options-wrap .semantic-keyword.active .per').addClass('per-force-hide');
            $('.wta-keyword-analysis-options-wrap .target-keywords-list-wrapper .result .per').addClass('per-force-hide');
        }
    }

    //20240119
    $('.wta-rewrite-checking-label').on('click',function(){
        $(this).toggleClass('hover');
    });

    $(document).on('click', '.wta-alt-image', function(){
        var imgSource = $(this).attr('data-popimage');
        $('.imagePopup').find('img').attr('src',imgSource);
        $('.imagePopup').toggleClass('show');
    });
    
    $(document).on('click', '.btn-closePopup', function(e) {
        $('.imagePopup').find('img').attr('src','');
        $('.imagePopup').removeClass('show');
        e.preventDefault();
    });
    
    $(document).on('click', '.imagePopup', function(e) {
        if (e.target !== this)
            return;

        // Your code to close the popup goes here
        $('.imagePopup').find('img').attr('src','');
        $(this).removeClass('show');
    });

    $(document).on('click', '.wta-submit-extension-review-btn', function(e){
        e.preventDefault();

        var btn = $(this);
        var field_type = btn.attr('data-type');
        var product_id = btn.attr('data-product-id');

        var review_ids = [];
        $(this).closest('.status-popup-info-main').find('.wta-ext-review-id').each(function(){
            review_ids.push( $(this).val() );
        });

        var wtai_nonce = get_product_edit_nonce();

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
            success: function(data) {
                btn.closest('.wta-status-postheader').find('.wta-rewrite-checking-label').removeClass('hover');
                btn.closest('.wta-status-postheader').find('.wta-rewrite-checking-label').addClass('hidden');
            }
        });
    });

    //Keyword filter
    $('.sort-ideas-select-volume').on('click', function(){
        var checkedValue = $('input[name=volume_sort]:checked').val();
        $('.sort-ideas-select-difficulty').removeClass('high');
        $('.sort-ideas-select-difficulty').removeClass('low');
        if( checkedValue == 'desc' ) {
            $('.volume-difficulty_dropdown').find('.volume-sort-asc').trigger('click');
            $(this).removeClass('desc');
            $(this).addClass('asc');
        } else {
            $('.volume-difficulty_dropdown').find('.volume-sort-desc').trigger('click');
            $(this).removeClass('asc');
            $(this).addClass('desc');
        }
    });
    $('.sort-ideas-select-difficulty').on('click', function(){
        var checkedValue = $('input[name=difficulty_sort]:checked').val();
        $('.sort-ideas-select-volume').removeClass('desc');
        $('.sort-ideas-select-volume').removeClass('asc');
        if( checkedValue == 'low' ) {
            $('.volume-difficulty_dropdown').find('.difficulty-sort-high').trigger('click');
            $(this).removeClass('low');
            $(this).addClass('high');
        } else {
            $('.volume-difficulty_dropdown').find('.difficulty-sort-low').trigger('click');
            $(this).removeClass('high');
            $(this).addClass('low');
        }
    });

    initializeGeneralTooltipBulk();
    function initializeGeneralTooltipBulk(){
        try{
            $('.product-tonestyles-container-bulk').each(function(){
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

                $(this).hover(function(){
                    $(this).attr("tooltip-data", $(this).attr("title"));
                    $(this).removeAttr("title");
                }, function(){
                    $(this).attr("title", $(this).attr("tooltip-data"));
                    $(this).removeAttr("tooltip-data");
                });

                //disable this by default
                $(this).tooltipster('disable');
            });
        }
        catch( err ){

        }
    }

    $(document).on('click', '.wta-cta-radio-option-label', function( e ){
        if( $(this).hasClass('disabled') ){
            e.preventDefault();
            // Stop the event from propagating to the associated input
            e.stopPropagation();
        }
    });

    function handle_generate_button_state(){
        var checkedFields = $('#postbox-container-2 .writetext-metabox .postbox-header .checkboxes:checked').length;
        var checkedAltImages = $('.wta-image-alt-metabox .checkboxes-alt:checked').length;

        var totalChecked = parseInt( checkedFields ) + parseInt( checkedAltImages );

        if( totalChecked > 0 ){
            $('.page-generate-all').removeClass('disabled');
            $('.page-generate-all').removeClass('generating');
        }
        else{
            $('.page-generate-all').addClass('disabled');
            $('.page-generate-all').removeClass('generating');
        }
    }

    function handle_generate_and_select_all_state( is_premium ){
        var totalCBTypes = $('#postbox-container-2 .writetext-metabox .postbox-header .checkboxes').length;
        if( $('.wta-image-alt-metabox .checkboxes-alt').length > 0 && $('.alt-writetext-metabox .postbox-header .checkboxes').prop('disabled') == false && is_premium == '1' ){
            totalCBTypes++;
        }

        if( $('.wta-image-alt-metabox .checkboxes-alt').length <= 0 || 
            $('.wta-image-alt-metabox .checkboxes-alt:checked').length < $('.wta-image-alt-metabox .checkboxes-alt').length ){
            $('.alt-writetext-metabox .postbox-header .checkboxes').prop('checked', false);
        }
        else{
            $('.alt-writetext-metabox .postbox-header .checkboxes').prop('checked', true);
        }

        if( $('#postbox-container-2 .postbox-header .checkboxes:checked').length > 0 ){
            $('.page-generate-all').removeClass('disabled');
            $('.generate-wrapper .toggle').removeClass('disabled');
            if( $('#postbox-container-2 .postbox-header .checkboxes:checked').length >= totalCBTypes ){
                $('.checkboxes-all').prop('checked', true);
            }
            else{
                $('.checkboxes-all').prop('checked', false);
            }
        }    
    }

    $(document).on('keyup', '.wta-image-alt-metabox .wp_editor_setup_alt', function(){
        var parent = $(this).closest('.wta-image-alt-metabox');
        var image_id = parent.attr('data-id');
        var image_elem_id = $(this).attr('id');
        var alt_text = $(this).val();

        $('#'+image_elem_id).closest('.wta-image-alt-metabox').find('.data-newtext').remove();
        $('#'+image_elem_id).closest('.wta-image-alt-metabox').find('.hiddentext').append('<div class="data-newtext" style="display:none">'+alt_text+'|</div>');
        
        typeCountMessageAltImage( image_id, alt_text );

        handle_save_button_state();
        handle_single_transfer_button_state();
        bulk_transfer_button_behavior();
    });

    $(document).on('change', '.bulk-prod-attribute-wrapper .product-attr-cb', function( e ){
        maybe_display_featured_image_tooltip( false );
    });

    function  maybe_display_featured_image_tooltip( show ){
        var is_featured_image_checked = false;
        $('.bulk-prod-attribute-wrapper .product-attr-cb:checked').each(function(){
            if( $(this).val() == 'wta-featured-product-image' ){
                is_featured_image_checked = true;
            }
        });

        if( is_featured_image_checked ){
            $('.wta-featured-product-image-label').tooltipster('enable');
        }
        else{
            $('.wta-featured-product-image-label').tooltipster('disable');
        }

        if( show ){
            $('.wta-featured-product-image-label').tooltipster('show');
        }
        else{
            $('.wta-featured-product-image-label').tooltipster('hide');
        }
    }

    function disable_alt_images_for_reference_and_rewrite(){
        var is_disabled = false;
        if( $('#customStyleRefprod').is(':checked') ){
            is_disabled = true;
        }

        var generationType = $('input[name="wta_cta_generate_type"]:checked').val();
        if( generationType == 'rewrite' ){
            is_disabled = true;
        }

        if( is_disabled ){
            $('.wta-image-alt-metabox .checkboxes-alt').prop('disabled', true);
            $('.alt-writetext-metabox .checkboxes').prop('disabled', true);
        }
        else{
            $('.wta-image-alt-metabox .checkboxes-alt').prop('disabled', false);
            $('.alt-writetext-metabox .checkboxes').prop('disabled', false);
        }
    }

    //$('.action-bulk-image-process-cancel, .action-bulk-image-process-ok-cancel').on('click', function( e ){
    $(document).on('click', '.action-bulk-image-process-cancel, .action-bulk-image-process-ok-cancel', function( e ){
        e.preventDefault();

        var loaderEstimatedTime = $('#loader-estimated-time');
        var bulkpopupwrapper = loaderEstimatedTime.find('.bulk-popup-wrapper');
        
        if ( loaderEstimatedTime.is(':visible') ) {
            $(this).closest('.loader-generate').remove();
        }
        
        if ( loaderEstimatedTime.hasClass('no-pad-top') ) {
            bulkpopupwrapper.removeClass('hidden');
            loaderEstimatedTime.removeClass('no-pad-top');
            loaderEstimatedTime.hide();
        }

        $('#preprocess-image-loader').hide();

        //added 2024.03.05
        $('#wpcontent').removeClass('preprocess-image');

        $('.writetext-slide-right-text-wrapper .close').removeClass('disabled');
        $('.writetext-slide-right-text-wrapper .button-prev').removeClass('disabled-nav');
        $('.writetext-slide-right-text-wrapper .button-next').removeClass('disabled-nav');


        reset_image_alt_local_data();

        var product_id = $('#edit_post_id').attr('value');

        //reset text field states
        $('#postbox-container-2').find('.writetext-metabox .postbox-header .checkboxes').removeClass('disabled');
        $('#postbox-container-2').find('.writetext-metabox .postbox-header .checkboxes').prop('disabled', false);
        $('#postbox-container-2').find('.writetext-metabox').removeClass('disabled_click');
        $('#postbox-container-2').find('.writetext-metabox').removeClass('wta_bulk_process');
        $('#postbox-container-2').find('.writetext-metabox').removeClass('wta_bulk_complete');
        $('#postbox-container-2').find('.writetext-metabox').addClass('loading_metabox');

        $('.wta-generate-cta-radio-wrap').removeClass('generation-ongoing');
        show_ongoing_generation_tooltip( 'hide' );

        getDataPerProductBlockInit( product_id, 0 );

        $('.wta-image-alt-metabox').removeClass('wta-error-upload');

        var button = $('.page-generate-all');
        button.removeClass('disabled');
        button.removeClass('generating');

        //disable grid checkbox
        if( $('#the-list tr#wta_table_list_' + product_id).length > 0 ){
            $('#the-list tr#wta_table_list_' + product_id).find('.cwe-selected').prop('disabled', false );
            $('#the-list tr#wta_table_list_' + product_id).find('.cwe-action-button.generate').removeClass('disabled_button');
            $('#the-list tr#wta_table_list_' + product_id).find('.cwe-action-button.transfer').removeClass('disabled_button');
            $('#the-list tr#wta_table_list_' + product_id).removeClass('processing');
        }

        $('#confirmation-proceed-image-loader .error-message-container').html( '' );
        $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process').show();
        $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process-cancel').show();
        $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process-ok-cancel').hide();

        $('#postbox-container-2 .checkboxes-alt').prop('disabled', false);

        $('#confirmation-proceed-image-loader').hide();
    });

    //$('.action-bulk-image-process').on('click', function( e ){
    $(document).on('click', '.action-bulk-image-process', function( e ){
        e.preventDefault();

        var button = $('.page-generate-all');

        var loaderEstimatedTime = $('#loader-estimated-time');
        var bulkpopupwrapper = loaderEstimatedTime.find('.bulk-popup-wrapper');
        
        if ( loaderEstimatedTime.is(':visible') ) {
            $(this).closest('.loader-generate').remove();
        }
        
        if ( loaderEstimatedTime.hasClass('no-pad-top') ) {
            bulkpopupwrapper.removeClass('hidden');
            loaderEstimatedTime.removeClass('no-pad-top');
            loaderEstimatedTime.hide();
        }

        $('#confirmation-proceed-image-loader').hide();

        $('.global-loader').addClass('is-active');
        $('.ai-logo').addClass('hide');

        $('#postbox-container-2 .checkboxes-alt').prop('disabled', false);

        //$('.wta-product-alt-images-main-wrap .wta-image-alt-metabox').removeClass('loading');
        //$('.wta-product-alt-images-main-wrap .wta-image-alt-metabox').removeClass('wta-error-upload');

        button.addClass('pre-process-image-done');
        button.removeClass('disabled');
        button.removeClass('generating');
        button.trigger('click'); //lets retrigger the click since all is well
    });

    $('.action-bulk-image-process-bulk-cancel, .action-bulk-image-process-bulk-ok-cancel').on('click', function( e ){
        e.preventDefault();

        reset_image_alt_local_data();
        reset_image_bulk_alt_local_data();

        maybeReenablePendingBulkIds([]);
        
        $('#preprocess-image-loader').hide();
        //added 2024.03.05
        $('#wpcontent').removeClass('preprocess-image');
        
        $('#TB_closeWindowButton').click();
        $('#confirmation-proceed-image-bulk-loader').hide();
    });

    $('.action-bulk-image-process-bulk').on('click', function( e ){
        e.preventDefault();        

        var button = $('#generate-bulk-btn');

        $('#confirmation-proceed-image-bulk-loader').hide();

        $('.global-loader').addClass('is-active');
        $('.ai-logo').addClass('hide');

        button.prop('disabled', false);
        button.addClass('pre-process-image-done');
        button.removeClass('disabled');
        button.trigger('click'); //lets retrigger the click since all is well
    });

    // Update class on window resize
    //commented by mcr 2024.03.04
    $(window).resize(function () {
        //adjust_current_text_max_width();
        //adjust_current_text_max_width_altimage();
    });

    function adjust_current_text_max_width(){
        if( $('#postbox-container-2 .postbox.writetext-metabox .col-row-wrapper .current-value-wrapper').length > 0 ){        
            var lowest_width = 99999999;
            $('#postbox-container-2 .postbox.writetext-metabox .col-row-wrapper .current-value-wrapper').css('max-width' , '100%');
            $('#postbox-container-2 .postbox.writetext-metabox .col-row-wrapper .current-value-wrapper').each(function(){
                var width = $(this).width();

                if( width < lowest_width ){
                    lowest_width = width;
                }
            });

            if( lowest_width > 0 ){
                $('#postbox-container-2 .postbox.writetext-metabox .col-row-wrapper .current-value-wrapper').css('max-width' , lowest_width + 'px');

                //console.log( 'lowest width normal text types: ' + lowest_width );
            }
        }

        if( $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox .current-value-wrapper').length > 0 ){
            var lowest_width = 99999999;
            $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox .current-value-wrapper').css('max-width' , '100%');
            $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox .current-value-wrapper').each(function(){
                var width = $(this).width();

                if( width < lowest_width ){
                    lowest_width = width;
                }
            });

            if( lowest_width > 0 ){
                $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox .current-value-wrapper').css('max-width' , lowest_width + 'px');

                //console.log( 'lowest width alt text: ' + lowest_width );
            }

            //adjust header for alt text so it will be aligned always
            var screen_width = $(window).width();
            
            // Make with of both textarea the same
            $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox').find('.wta-generate-textarea-wrap').css('width', 'auto');
            $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox').find('.current-text').css('width', 'auto');

            if( screen_width > 1300 ){
                $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox').each(function(){
                var generate_width = $(this).find('.wta-generate-textarea-wrap').width();
                var current_width = $(this).find('.current-text').width();
                var ave_width = ( parseFloat( generate_width ) + parseFloat( current_width ) ) / 2;

                $(this).find('.wta-generate-textarea-wrap').css('width', ave_width + 'px');
                $(this).find('.current-text').css('width', ave_width + 'px');
                });
            }
        }
    }

    function adjust_current_text_max_width_altimage(){
  
        if( $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox .current-value-wrapper').length > 0 ){
            var lowest_width = 99999999;
            $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox .current-value-wrapper').css('max-width' , '100%');
            $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox .current-value-wrapper').each(function(){
                var width = $(this).width();

                if( width < lowest_width ){
                    lowest_width = width;
                }
            });

            if( lowest_width > 0 ){
                $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox .current-value-wrapper').css('max-width' , lowest_width + 'px');

                //console.log( 'lowest width alt text: ' + lowest_width );
            }

            //adjust header for alt text so it will be aligned always
            var screen_width = $(window).width();
            
            // Make with of both textarea the same
            $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox').find('.wta-generate-textarea-wrap').css('width', 'auto');
            $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox').find('.current-text').css('width', 'auto');

            if( screen_width > 1300 ){
                $('#postbox-container-2 .postbox .col-row-wrapper.wta-image-alt-metabox').each(function(){
                var generate_width = $(this).find('.wta-generate-textarea-wrap').width();
                var current_width = $(this).find('.current-text').width();
                var ave_width = ( parseFloat( generate_width ) + parseFloat( current_width ) ) / 2;

                $(this).find('.wta-generate-textarea-wrap').css('width', ave_width + 'px');
                $(this).find('.current-text').css('width', ave_width + 'px');
                });
            }
        }
    }


    // Batch image upload
    function process_image_upload_single( product_id, altimages, includeFeaturedImage ){
        var wtai_nonce = get_product_edit_nonce();

        var date = new Date();
        var offset = date.getTimezoneOffset(); 
        var button = $('.page-generate-all');

        if( window.currentAltImageBatch == 0 ){        
            $('.wta-image-alt-metabox').removeClass('wta-error-upload');
            $('#postbox-container-2 .checkboxes-alt').prop('disabled', true);
        }

        console.log("ALT IMAGE UPLOAD: BATCH#: " + window.currentAltImageBatch + " > " + window.maxAltImageBatchNo + " PRODUCT ID: " + product_id + " ALT IMAGES: " + altimages.join(',') + " INCLUDE FEATURED IMAGE: " + includeFeaturedImage + " TIMEZONE OFFSET: " + offset );
        console.log("error " + window.altImageIdsError );

        var has_normal_field_type = 0;
        if( $('#postbox-container-2 .postbox.writetext-metabox .checkboxes:checked').length > 0 ){
            has_normal_field_type = 1;
        }

        // pre process images first
        var date        = new Date();
        var offset      = date.getTimezoneOffset(); 
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_preprocess_images',
                product_id: product_id,
                browsertime: offset,
                altimages: altimages.join(','),
                includeFeaturedImage: includeFeaturedImage,
                altImageIdsError: window.altImageIdsError.join(','),
                wtai_nonce: wtai_nonce,
                has_normal_field_type: has_normal_field_type,
            },
            success: function(data) {
                // record errorin uploading
                if( data.error_process.length > 0){
                    $.each(data.error_alt_images,
                        function( index, alt_image_id ) {
                            window.altImageIdsError.push( alt_image_id );
                        }
                    );

                    $.each(data.error_process,
                        function( index, error_process_data ) {
                            window.altImageIdsError.push( error_process_data.image_id );
                        }
                    );
                }

                if( data.success_ids.length > 0){
                    $.each(data.success_ids,
                        function( index, alt_image_id ) {
                            window.altImageSuccessForUpload.push( alt_image_id );
                        }
                    );
                }

                //check if queue batches already finished
                if( window.currentAltImageBatch < window.maxAltImageBatchNo ){
                    var nextBatchNo = window.currentAltImageBatch + 1;
                    var nextAltimages = window.altImageBatchForUpload[ nextBatchNo ];

                    window.currentAltImageBatch = nextBatchNo;
                    process_image_upload_single( product_id, nextAltimages, includeFeaturedImage );
                }     
                else{               
                    if( window.altImageIdsError.length > 0){
                        $('.global-loader').removeClass('is-active');
                        $('.ai-logo').removeClass('hide');

                        $('#confirmation-proceed-image-loader .error-message-container').html( data.error_message );

                        if( window.altImageSuccessForUpload.length <= 0 && has_normal_field_type == 0 ){
                            $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process').hide();
                            $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process-cancel').hide();
                            $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process-ok-cancel').show();
                        }
                        else{
                            $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process').show();
                            $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process-cancel').show();
                            $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process-ok-cancel').hide();
                        }

                        $.each(window.altImageIdsError,
                            function( index, alt_image_id ) {
                                $('.wta-image-alt-metabox-' + alt_image_id).addClass('wta-error-upload');
                            }
                        );

                        $('#preprocess-image-loader').hide();
                        
                        //mcr 2024.03.06
                        var loaderEstimatedTime = $('#loader-estimated-time');
                        var confirmationProceedImageLoader = $('#confirmation-proceed-image-loader');
                    
                        // Check if both elements exist
                        if (confirmationProceedImageLoader.length > 0 && loaderEstimatedTime.length > 0) {
                            if (loaderEstimatedTime.is(':visible') ) {
                                if( loaderEstimatedTime.find('#preprocess-image-loader').length ) {
                                    loaderEstimatedTime.find('#preprocess-image-loader').remove();
                                }
                                confirmationProceedImageLoader.clone().appendTo(loaderEstimatedTime).show();
                            } else {
                                confirmationProceedImageLoader.show();
                            }
                        } 

                    }
                    else{
                        $('#postbox-container-2 .checkboxes-alt').prop('disabled', false);

                        $('#confirmation-proceed-image-loader .error-message-container').html( '' );
                        $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process').show();
                        $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process-cancel').show();
                        $('#confirmation-proceed-image-loader .loading-actions-container .action-bulk-image-process-ok-cancel').hide();
                        $('#confirmation-proceed-image-loader').hide();

                        $('.global-loader').addClass('is-active');
                        $('.ai-logo').addClass('hide');

                        button.addClass('pre-process-image-done');
                        button.removeClass('disabled');
                        button.removeClass('generating');
                        button.trigger('click'); //lets retrigger the click since all is well
                    }
                }
            }
        });
    }

    // Batch image upload
    function process_image_upload_bulk( product_id, altimages, includeFeaturedImage ){
        var wtai_nonce = get_product_bulk_nonce();

        var date = new Date();
        var offset = date.getTimezoneOffset(); 

        console.log("ALT IMAGE UPLOAD BULK: BATCH#: " + window.currentAltImageBatchBulk + " > " + window.maxAltImageBatchNoBulk + " PRODUCT ID: " + product_id + " ALT IMAGES: " + altimages.join(',') + " INCLUDE FEATURED IMAGE: " + includeFeaturedImage + " TIMEZONE OFFSET: " + offset );
        console.log("error " + window.altImageIdsErrorBulk );

        // pre process images first
        var date        = new Date();
        var offset      = date.getTimezoneOffset(); 
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_preprocess_images',
                product_id: product_id,
                browsertime: offset,
                altimages: altimages.join(','),
                includeFeaturedImage: includeFeaturedImage,
                altImageIdsError: window.altImageIdsErrorBulk.join(','),
                wtai_nonce: wtai_nonce,
            },
            success: function(data) {
                // record errorin uploading
                if( data.error_process.length > 0){
                    $.each(data.error_process,
                        function( index, alt_image_id ) {
                            window.altImageIdsErrorBulk.push( alt_image_id );
                        }
                    );

                    $.each(data.error_process,
                        function( index, error_process_data ) {
                            window.altImageIdsErrorBulk.push( error_process_data.image_id );
                        }
                    );
                }

                if( data.success_ids.length > 0){
                    $.each(data.success_ids,
                        function( index, alt_image_id ) {
                            window.altImageSuccessForUploadBulk.push( alt_image_id );
                        }
                    );
                }

                //check if queue batches already finished
                if( window.currentAltImageBatchBulk < window.maxAltImageBatchNoBulk ){
                    var nextBatchNo = window.currentAltImageBatchBulk + 1;
                    var nextAltimages = window.altImageBatchForUploadBulk[ nextBatchNo ];

                    window.currentAltImageBatchBulk = nextBatchNo;
                    process_image_upload_bulk( product_id, nextAltimages, includeFeaturedImage );
                }     
                else{               
                    if( window.altImageIdsErrorBulk.length > 0){
                        $('.global-loader').removeClass('is-active');
                        $('.ai-logo').removeClass('hide');

                        $('#confirmation-proceed-image-bulk-loader .error-message-container').html( data.error_message );

                        console.log("success length " + window.altImageSuccessForUploadBulk.length);

                        if( window.altImageSuccessForUploadBulk.length <= 0 ){
                            $('#confirmation-proceed-image-bulk-loader .loading-actions-container .action-bulk-image-process-bulk').hide();
                            $('#confirmation-proceed-image-bulk-loader .loading-actions-container .action-bulk-image-process-bulk-cancel').hide();
                            $('#confirmation-proceed-image-bulk-loader .loading-actions-container .action-bulk-image-process-bulk-ok-cancel').show();

                            console.log("success length " + window.altImageSuccessForUploadBulk.length);
                        }
                        else{
                            $('#confirmation-proceed-image-bulk-loader .loading-actions-container .action-bulk-image-process-bulk').show();
                            $('#confirmation-proceed-image-bulk-loader .loading-actions-container .action-bulk-image-process-bulk-cancel').show();
                            $('#confirmation-proceed-image-bulk-loader .loading-actions-container .action-bulk-image-process-bulk-ok-cancel').hide();
                        }

                        $('#confirmation-proceed-image-bulk-loader').show();
                    }
                    else{
                        $('#confirmation-proceed-image-bulk-loader .error-message-container').html( '' );
                        $('#confirmation-proceed-image-bulk-loader .loading-actions-container').show();
                        $('#confirmation-proceed-image-bulk-loader').hide();
                        
                        $('.global-loader').addClass('is-active');
                        $('.ai-logo').addClass('hide');

                        $('#generate-bulk-btn').prop('disabled', false);

                        $('#generate-bulk-btn').addClass('pre-process-image-done');
                        $('#generate-bulk-btn').removeClass('disabled');
                        $('#generate-bulk-btn').trigger('click'); //lets retrigger the click since all is well
                    }
                }
            }
        });
    }

    function fetchFreshImageAltTextFromAPI( recordId, from_generate, is_error = '0' ){
        var wtai_nonce = get_product_edit_nonce();

        // Process alt text concurrent with the text generation.
        var date       = new Date();
        var offset     = date.getTimezoneOffset();    
        var product_id = $('#edit_post_id').attr('value');   
        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_get_alt_text',
                browsertime: offset,
                altimages: recordId,
                product_id: product_id,
                wtai_nonce: wtai_nonce,
            },
            success: function(data) {
                if( data.available_credit_label != '' ){
                    $('.wta-credit-available-wrap .wta-credit-available').html( data.available_credit_label );
                }

                // todo: transfer this to completed message
                //$('.alt-writetext-metabox').attr( 'data-message', data.results.message_notice );

                $('.wta-image-alt-metabox').each(function(){
                    var meta_object = $(this);
                    var image_id = meta_object.attr('data-id');

                    if( meta_object.find('.checkboxes-alt').is(':checked') ){
                        
                        var alt_data = null;

                        if( data.results[image_id] != null ){
                            alt_data = data.results[image_id];
                        }

                        if( meta_object.hasClass('wta-error-upload') == false && alt_data != null && alt_data.altText != null ){
                            var alt_text = alt_data.altText.value;
                            var api_id = alt_data.altText.id;

                            var image_elem_id = meta_object.find('.wp_editor_setup_alt').attr('id');

                            meta_object.find('.wp_editor_setup_alt').prop('disabled', false);
                            meta_object.find('.checkboxes-alt').prop('disabled', false);
                            meta_object.find('.wp_editor_setup_alt').val('');
                            meta_object.find('.wta-typing-cursor-alt-wrap').removeClass('shown');
                            meta_object.find('.wta-single-transfer-btn').removeClass('disabled_button');
                            meta_object.find('.wta-alt-transferred-status-label').removeClass('hide-not-transferred-label');
                            meta_object.find('.wta-generated-status-label').html( WTAI_OBJ.generatedStatusText );
                            meta_object.find('#field-input-image_alt_text_id').val( api_id );
                            meta_object.removeClass('loading');

                            if( is_error != '1' ){
                                meta_object.addClass('wta_bulk_complete');
                            }
                            
                            if( from_generate == '1' ){
                                meta_object.find('.wta-alt-transferred-status-label').show();
                            }

                            $('#'+image_elem_id).val(alt_text);

                            updateHiddentextTexarea( image_elem_id );
                            typeCountMessageAltImage( image_id, alt_text );
                        }
                        else{
                            if( from_generate != '1' ){
                                var alt_text = meta_object.find('.wp_editor_setup_alt').val();

                                var image_elem_id = meta_object.find('.wp_editor_setup_alt').attr('id');

                                meta_object.find('.wp_editor_setup_alt').prop('disabled', false);
                                meta_object.find('.checkboxes-alt').prop('disabled', false);
                                meta_object.find('.wp_editor_setup_alt').val('');
                                meta_object.find('.wta-typing-cursor-alt-wrap').removeClass('shown');
                                meta_object.find('.wta-single-transfer-btn').addClass('disabled_button');
                                meta_object.find('.wta-alt-transferred-status-label').addClass('hide-not-transferred-label');
                                meta_object.find('.wta-generated-status-label').html( WTAI_OBJ.notGeneratedStatusText );
                                meta_object.find('.wta-generate-disable-overlay-wrap').addClass( 'shown' );
                                meta_object.removeClass('loading');
                                meta_object.addClass('wta_bulk_complete');

                                $('#'+image_elem_id).val(alt_text);

                                updateHiddentextTexarea( image_elem_id );
                                typeCountMessageAltImage( image_id, alt_text );
                            }
                        }
                    }
                    else{
                        if( from_generate != '1' ){
                            meta_object.addClass('wta_bulk_complete');

                            var alt_data = null;

                            if( data.results[image_id] != null ){
                                alt_data = data.results[image_id];
                            }

                            if( meta_object.hasClass('wta-error-upload') == false && alt_data != null ){
                                var alt_text = alt_data.altText.value;
                                var api_id = alt_data.altText.id;
    
                                var image_elem_id = meta_object.find('.wp_editor_setup_alt').attr('id');
    
                                console.log('fetch image id ' + image_elem_id);
    
                                meta_object.find('.wp_editor_setup_alt').prop('disabled', false);
                                meta_object.find('.checkboxes-alt').prop('disabled', false);
                                meta_object.find('.wp_editor_setup_alt').val('');
                                meta_object.find('.wta-typing-cursor-alt-wrap').removeClass('shown');
                                meta_object.find('.wta-single-transfer-btn').addClass('disabled_button');
                                meta_object.find('.wta-alt-transferred-status-label').addClass('hide-not-transferred-label');
                                meta_object.find('.wta-generated-status-label').html( WTAI_OBJ.generatedStatusText );
                                meta_object.find('#field-input-image_alt_text_id').val( api_id );
                                meta_object.removeClass('loading');
                                meta_object.addClass('wta_bulk_complete');
    
                                $('#'+image_elem_id).val(alt_text);
    
                                updateHiddentextTexarea( image_elem_id );
                                typeCountMessageAltImage( image_id, alt_text );
                            }
                            else{
                                var alt_text = meta_object.find('.wp_editor_setup_alt').val();

                                var image_elem_id = meta_object.find('.wp_editor_setup_alt').attr('id');

                                meta_object.find('.wp_editor_setup_alt').prop('disabled', false);
                                meta_object.find('.checkboxes-alt').prop('disabled', false);
                                meta_object.find('.wp_editor_setup_alt').val('');
                                meta_object.find('.wta-typing-cursor-alt-wrap').removeClass('shown');
                                meta_object.find('.wta-single-transfer-btn').addClass('disabled_button');
                                meta_object.find('.wta-alt-transferred-status-label').addClass('hide-not-transferred-label');
                                meta_object.find('.wta-generated-status-label').html( WTAI_OBJ.notGeneratedStatusText );
                                meta_object.find('.wta-generate-disable-overlay-wrap').addClass( 'shown' );
                                meta_object.removeClass('loading');
                                meta_object.addClass('wta_bulk_complete');

                                $('#'+image_elem_id).val(alt_text);

                                updateHiddentextTexarea( image_elem_id );
                                typeCountMessageAltImage( image_id, alt_text );
                            }

                            handle_single_transfer_button_state();
                        }
                    }
                });   
                
                //lets re enable the list
                if( from_generate == '1' && recordId != '' ){
                    var recordIdArray = recordId.split(',');

                    setTimeout(function(){                        
                        $.each(recordIdArray, function(index, post_id ) {
                            $('#wta_table_list_' + post_id).removeClass('processing');
                            $('#wta_table_list_' + post_id).find('button.transfer_feature').removeClass('disabled_button');

                            $('.toplevel_page_write-text-ai')
                                .find('#wta_table_list_'+post_id)
                                .find('.cwe-selected')
                                .prop('disabled', false );
                        });
                    }, 300);
                }
            }
        });
    }

    function reset_image_alt_local_data(){
        window.currentAltImageBatch = 0;
        window.maxAltImageBatchNo = 0;
        window.altImageForUpload = [];
        window.altImageSuccessForUpload = [];
        window.altImageBatchForUpload = [];
        window.altImageIdsError = [];
    }

    function reset_image_bulk_alt_local_data(){
        window.currentAltImageBatchBulk = 0;
        window.maxAltImageBatchNoBulk = 0;
        window.altImageForUploadBulk = [];
        window.altImageSuccessForUploadBulk = [];
        window.altImageBatchForUploadBulk = [];
        window.altImageIdsErrorBulk = [];
    }

    $(document).on('click', '.bulk-prod-attribute-wrapper .wta-featured-product-image-label', function(){
        setTimeout(function() {
            maybe_display_featured_image_tooltip( true );
        }, 500);
    });

    function refresh_bulk_generate_credit_count(){
        if( $('.bulk-generate-action .credvalue').length ){
            var bulkGenerateCredit = getBulkGenerateCreditCount();
            var credLabel = WTAI_OBJ.creditLabelPlural;
            if( parseInt( bulkGenerateCredit ) == 1 ){
                credLabel = WTAI_OBJ.creditLabelSingular;
            }
            $('.bulk-generate-action .credvalue').text( bulkGenerateCredit );
            $('.bulk-generate-action .credLabel').text( credLabel );
        } 
    }

    $(window).bind('tb_unload', function () {
        maybe_display_featured_image_tooltip( false );
    });

    $('.wta-frm-search-products #search-product-submit').on('click', function(){
        trigger_search_filter_submit();
    });

    $('.wta-frm-search-products #post-search-input').on('keypress', function (e) {
        if ( e.keyCode === 44 || e.keyCode === 13 ) {
            trigger_search_filter_submit();
        }
    });   

    function trigger_search_filter_submit(){
        var search_text = $('.wta-frm-search-products #post-search-input').val();

        $('.wp-table-list-filter #wta-filter-search').val( search_text );
        $('.wp-table-list-filter').submit();
    }

    function removeLastBR(str) {
        var lastIndex = str.lastIndexOf("<br>");
        if (lastIndex !== -1) {
            return str.slice(0, lastIndex) + str.slice(lastIndex + 4);
        } else {
            return str;
        }
    }

    function areEqualIgnoringWhitespaceAndNewline(str1, str2) {
        // Remove all whitespace and newline characters from both strings
        const cleanStr1 = str1.replace(/[\s\n]/g, '');
        const cleanStr2 = str2.replace(/[\s\n]/g, '');
    
        // Compare the cleaned strings
        return cleanStr1 === cleanStr2;
    }
    
    function handle_single_bulk_buttons( state ){
        if( state == 'disable' ){
            $('.submitbox .bulk-button-text').addClass('disabled-during-generation');
        }
        else{
            $('.submitbox .bulk-button-text').removeClass('disabled-during-generation');
        }
    }

    function get_product_edit_nonce(){
        var nonce = $('#writetext-edit-product-line-form').attr('data-product-nonce');
        return nonce;
    }

    function get_product_bulk_nonce(){
        var nonce = $('.wtai-list-table').attr('data-product-nonce');
        return nonce;
    }

    $(document).on('click', '#select_all_transfer', function(){
        setTimeout(function() {
            save_transfer_fields_selected();
        }, 300);
    });

    $(document).on('click', '.wta-keyword-analysis-content-title', function( e ){
        if ( $(e.target).closest('.wta-keyword-tooltip').length || $(e.target).hasClass('wta-keyword-tooltip') ) {
            return;
        }

        if( $(this).closest('.wta-keyword-analysis-content-wrap').find('.wta-keyword-analysis-toggle').length ){
            $(this).closest('.wta-keyword-analysis-content-wrap').find('.wta-keyword-analysis-toggle').trigger('click');
        }
    });

    $(document).on('click', '.wta-keyword-analysis-toggle', function(){
        var parent = $(this).closest('.wta-keyword-analysis-content-wrap');
        var state = $(this).attr('data-state');
        $(this).removeClass('wta-state-shown');
        $(this).removeClass('wta-state-hidden');
        if( state == 'shown' ){
            $(this).attr('data-state', 'hidden');
            $(this).addClass('wta-state-hidden');
            parent.find('.wta-keyword-analysis-content-data').hide();
        }
        else{
            $(this).attr('data-state', 'shown');
            $(this).addClass('wta-state-shown');
            parent.find('.wta-keyword-analysis-content-data').show();
        }
    });

    $(document).on('click', '.wta-start-ai-analysis-btn', function(){
        if (  ! $(this).hasClass('disabled') ) {
            if( keywordStartAnalysisAJAX != null ){
                keywordStartAnalysisAJAX.abort();
            }

            if( $('.wta-keyword .error-msg').length ) {
                $('.wta-keyword .error-msg').remove();
            }

            $('.wta-keyword-analysis-content-bottom-section').animate({ scrollTop: 0 }, 'fast');

            show_hide_global_loader('show');

            var btn = $(this);

            var refresh = "yes";
            var nogenerate = "no";
            var language_code = $('.keyword_location_code').val();

            $('.wtai-keyword-table .volume-filter-all').prop( 'checked', true );
            $('.wtai-keyword-table .difficulty-filter').prop( 'checked', true );
            $('.wtai-keyword-table .volume-sort-desc').prop( 'checked', false );
            $('.wtai-keyword-table .difficulty-sort-low').prop( 'checked', false );

            var sa_keywords = [];
            var k = 0;
            $('.wta-keyword-analysis-options-wrap .target-keywords-list-wrapper .result').each(function(){
                var keyword = $(this).find('.keyword-name').text();
                if( keyword ){
                    sa_keywords[k] = keyword;
                    k++;
                }
            });

            var manual_keywords = [];
            var k = 0;
            $('.wtai-keyword-table-your-keywords tbody tr').each(function(){
                var keyword = $(this).find('td.col-keyword .wta-column-keyword-name-text').text();
                if( keyword ){
                    manual_keywords[k] = keyword;
                    k++;
                }
            });

            window.keywordIdeasStartAnalysis = true;
            window.keywordIdeasSource = 'all';
            window.keywordIdeasSourceType = 'all';
            
            var wtai_nonce = get_product_edit_nonce();
            
            $('.wta-keyword-analysis-progress-loader').attr('data-progress', 1);

            progressbar_keyword_analysis( 'show', 1, WTAI_OBJ.startKeywordAnalysisMessage, false );

            $('.wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');

            var data = {
                action: 'wtai_start_ai_keyword_analysis',
                product_id: $('#edit_post_id').attr('value'), 
                keywords: sa_keywords.join('|'), 
                manual_keywords: manual_keywords.join('|'), 
                language_code: language_code, 
                refresh: refresh, 
                nogenerate: nogenerate,
                wtai_nonce: wtai_nonce,
                refresh_type: 'all',
            };

            keywordStartAnalysisAJAX = $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: data,
                beforeSend: function() {
                    handle_cta_states_for_keyword_analysis( 'disabled' );                    

                    // initialize keywords section
                    $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-api-loader').removeClass('hidden');
                    $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-empty-label').addClass('hidden');
                    $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-api-data').html('');
                    $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-api-data').addClass('hidden');
                },
                success: function( data ){ 
                    if( data.result.analysis_request_id != '' ){
                        // Update credit;
                        if( data.available_credit_label != '' ){
                            $('.wta-credit-available-wrap .wta-credit-available').html( data.available_credit_label );
                        }

                        // Handle premium state;
                        var is_premium = data.result['is_premium'];
                        handle_single_product_edit_state( is_premium );
                        handle_density_premium_state( is_premium );

                        console.log('queue running in the backround ' + data.result.analysis_request_id);

                        window.keywordIdeasStartAnalysis = true;
                        window.keywordIdeasQueueRequestId = data.result.analysis_request_id;
                        window.keywordIdeasSource = 'all';
                        window.keywordIdeasSourceType = 'all';
                    }
                    else{  
                        window.keywordIdeasQueueRequestId = '';
                        window.keywordIdeasSource = 'all';
                        window.keywordIdeasStartAnalysis = false;
                        window.keywordIdeasSourceType = 'all'; 
                                            
                        handle_cta_states_for_keyword_analysis( 'enabled' );

                        //display new fetched data
                        if( data.result && data.result.status_code == '20000' ){
                            render_keyword_html_sections( data, 'all' );
                        } else {
                            var keywordErrorMessage = WTAI_OBJ.keyword_ideas_msg;
                            if( data.error != '' ){
                                keywordErrorMessage = data.error;
                            }

                            console.log( "error " + keywordErrorMessage );
                            
                            var divAlert = '<div class="error-msg"><div>' + keywordErrorMessage + '<span class="btn-close-error-msge"></span></div></div>';

                            if( !$('.wta-keyword .error-msg').length ) {
                                $(divAlert).appendTo('.wta-keyword');
                            } else {
                                $('.wta-keyword .error-msg').remove();
                                $(divAlert).appendTo('.wta-keyword');
                                $('.wta-keyword .error-msg').fadeIn();
                            }

                            $('.wta-keyword-analysis-progress-loader').attr('data-progress', 1);

                            progressbar_keyword_analysis( 'hide', 1, WTAI_OBJ.startKeywordAnalysisMessage, false );
                            
                            // display error
                            getKeyWordIdeas( 'no', 'yes', 'no', 'no', 'yes' );
                        }

                        // Update credit;
                        if( data.available_credit_label != '' ){
                            $('.wta-credit-available-wrap .wta-credit-available').html( data.available_credit_label );
                        }

                        // Handle premium state;
                        var is_premium = data.result['is_premium'];
                        handle_single_product_edit_state( is_premium );
                        handle_density_premium_state( is_premium );
                    }

                    keywordStartAnalysisAJAX = null;
                }
            });
        }
    });  
    
    function render_keyword_html_sections( data, refresh_type = '', initial_load = 'no' ){
        // Display data in selected keyword popin
        if( refresh_type == 'all' || refresh_type == 'selected-keywords' || refresh_type == 'competitor-keywords' ){        
            $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-api-loader').addClass('hidden');
            if( data.result['selected_keywords_html'] != '' ) {
                $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-api-data').html(data.result['selected_keywords_html']);

                if( data.result['display_selected_keywords'] == '1' ) {
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-empty-label').addClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-api-data').removeClass('hidden');

                    if( data.result['show_competitor_refresh'] == '1' ) {
                        $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                        $('#wta-analysis-data-available-flag').val('1');
                    }
                    else{
                        $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                    }
                }
                else{
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-empty-label').removeClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-api-data').addClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                }
                
            } else {
                $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-api-data').html('');

                $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-empty-label').removeClass('hidden');
                $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-api-data').addClass('hidden');
                $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
            }
        }

        if( refresh_type == 'all' ){
            // Display data in ranked keyword popin
            $('.wta-keyword-analysis-content-wrap.current-rank-keywords .wta-keyword-analysis-api-loader').addClass('hidden');
            if( data.result['ranked_keywords_html'] != '' ) {
                $('.wta-keyword-analysis-content-wrap.current-rank-keywords .wta-keyword-analysis-empty-label').addClass('hidden');
                $('.wta-keyword-analysis-content-wrap.current-rank-keywords .wta-keyword-analysis-api-data').html(data.result['ranked_keywords_html']);
                $('.wta-keyword-analysis-content-wrap.current-rank-keywords .wta-keyword-analysis-api-data').removeClass('hidden');
                $('.wta-keyword-analysis-content-wrap.current-rank-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');

                // Sort results
                var table_parent_rank = $('.wta-keyword-analysis-content-wrap.current-rank-keywords .wta-keyword-analysis-api-data .wtai-keyword-table');
                keyword_analysis_filter( table_parent_rank, 'no' );

            } else {
                var empty_rank_message = WTAI_OBJ.emptyRankMessage;
                if ( data.result['done_ranked_analysis'] == '1' ) {
                    empty_rank_message = WTAI_OBJ.emptyRankMessageWithAnalysis;
                    empty_rank_message = empty_rank_message.replace("%s", data.result['ranked_last_date_retrieval']);
                }

                $('.wta-keyword-analysis-content-wrap.current-rank-keywords .wta-keyword-analysis-empty-label').html( empty_rank_message );

                $('.wta-keyword-analysis-content-wrap.current-rank-keywords .wta-keyword-analysis-empty-label').removeClass('hidden');
                $('.wta-keyword-analysis-content-wrap.current-rank-keywords .wta-keyword-analysis-api-data').html('');
                $('.wta-keyword-analysis-content-wrap.current-rank-keywords .wta-keyword-analysis-api-data').addClass('hidden');
                $('.wta-keyword-analysis-content-wrap.current-rank-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
            }
        }

        if( refresh_type == 'all' || refresh_type == 'selected-keywords' || refresh_type == 'competitor-keywords' ){
            // Display data in competitor keyword popin
            $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-api-loader').addClass('hidden');
            if( data.result['competitor_keywords_html'] != '' ) {
                $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-empty-label').addClass('hidden');
                $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-api-data').html(data.result['competitor_keywords_html']);
                $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-api-data').removeClass('hidden');
                
                if( data.result['show_competitor_refresh'] == '1' ) {
                    $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                    $('#wta-analysis-data-available-flag').val('1');
                }
                else{
                    $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                }

                // Sort results
                var table_parent_competitor = $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-api-data .wtai-keyword-table');
                keyword_analysis_filter( table_parent_competitor, 'no' );
            } else {
                var empty_competitor_message = WTAI_OBJ.emptyCompetitorMessage;
                if ( data.result['done_analysis'] == '1' && data.result['competitor_last_date_retrieval'] != '' ) {
                    empty_competitor_message = WTAI_OBJ.emptyCompetitorMessageWithAnalysis;
                    empty_competitor_message = empty_competitor_message.replace("%s", data.result['competitor_last_date_retrieval']);
                }

                $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-empty-label').html( empty_competitor_message );

                $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-empty-label').removeClass('hidden');
                $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-api-data').html('');
                $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-api-data').addClass('hidden');

                if( data.result['show_competitor_refresh'] == '1' ) {
                    $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                    $('#wta-analysis-data-available-flag').val('1');
                }
                else{
                    $('.wta-keyword-analysis-content-wrap.competitor-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                }
            }
        }

        if( refresh_type == 'all' || refresh_type == 'suggested-keywords' || refresh_type == 'your-keywords' ){
            // Display data in manual keyword popin
            $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-api-loader').addClass('hidden');
            if( data.result['manual_keywords_html'] != '' ) {
                $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-api-data').html(data.result['manual_keywords_html']);

                if( data.result['display_manual_keywords'] == '1' ) {
                    $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-empty-label').addClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-api-data').removeClass('hidden');

                    if( data.result['show_suggested_refresh'] == '1' && data.result['display_ideas_refresh'] == '1' ) {
                        $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                    }
                    else{
                        $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                    }
                }
                else{                    
                    $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-empty-label').removeClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-api-data').addClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                }
            } else {
                $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-api-data').html('');

                $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-empty-label').removeClass('hidden');
                $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-api-data').addClass('hidden');
                $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
            }

            // Display data in suggested keyword popin
            $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-api-loader').addClass('hidden');
            if( data.result['suggested_keywords_html'] != '' ) {
                $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-api-data').html(data.result['suggested_keywords_html']);
                if( data.result['display_suggested_keywords'] == '1' ) {
                    $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-empty-label').addClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-api-data').removeClass('hidden');

                    if( data.result['show_suggested_refresh'] == '1' && data.result['display_suggested_refresh'] == '1' ) {
                        $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                        $('#wta-analysis-data-available-flag').val('1');
                    }
                    else{
                        $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                    }

                    // Sort results
                    //var table_parent_suggested = $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-api-data .wtai-keyword-table');
                    //keyword_analysis_filter( table_parent_suggested, 'no' );
                    show_or_hide_suggested_ideas();
                }
                else{
                    var empty_suggested_message = WTAI_OBJ.emptySuggestedMessage;
                    if ( data.result['done_analysis'] == '1' ) {
                        empty_suggested_message = WTAI_OBJ.emptySuggestedMessageWithAnalysis;
                        empty_suggested_message = empty_suggested_message.replace("%s", data.result['suggested_last_date_retrieval']);
                    }

                    $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-empty-label').html( empty_suggested_message );

                    $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-empty-label').removeClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-empty-label').show();
                    $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-api-data').addClass('hidden');

                    if( data.result['show_suggested_refresh'] == '1' && data.result['display_suggested_refresh'] == '1' ) {
                        $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                        $('#wta-analysis-data-available-flag').val('1');
                    }
                    else{
                        $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                    }
                }
            } else {
                var empty_suggested_message = WTAI_OBJ.emptySuggestedMessage;
                if ( data.result['done_analysis'] == '1' ) {
                    empty_suggested_message = WTAI_OBJ.emptySuggestedMessageWithAnalysis;
                    empty_suggested_message = empty_suggested_message.replace("%s", data.result['suggested_last_date_retrieval']);
                }

                $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-empty-label').html( empty_suggested_message );
                
                $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-empty-label').removeClass('hidden');
                $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-empty-label').show();
                $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-api-data').html('');
                $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-api-data').addClass('hidden');
                $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
            }
        }

        setTimeout(function() {
            show_keyword_actions_tooltip();
        }, 300);
    }

    function process_manual_keyword( value = '', type = 'add' ){
        if( value == ''){
            return;
        }

        if( $('.wta-keyword .error-msg').length ) {
            $('.wta-keyword .error-msg').remove();
        }

        $('.wta-keyword-analysis-content-wrap.your-keywords .wtai-keyword-table-parent-wrap').addClass('loading');

        $('.wta-keyword').find('.wta-keyword-input').prop('disabled', true);

        show_hide_global_loader('show');
        handle_cta_states_for_keyword_analysis( 'disabled' );

        update_manual_input_count();

        var wtai_nonce = get_product_edit_nonce();
        var language_code = $('.keyword_location_code').val();

        var data = {
            action: 'wtai_process_manual_keyword',
            product_id: $('#edit_post_id').attr('value'), 
            keyword: value, 
            type: type, 
            language_code: language_code, 
            wtai_nonce: wtai_nonce
        };

        keywordIdeasAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data,
            beforeSend: function() {
                $('.wta-keyword-filter-wrapper').find('.button-primary').addClass('disabled');
            },
            success: function( data ){ 
                show_hide_global_loader('hide');
                $('.wta-keyword').find('.wta-keyword-input').prop('disabled', false);
                handle_cta_states_for_keyword_analysis( 'enabled' );
                $('.wta-keyword-analysis-content-wrap.your-keywords .wtai-keyword-table-parent-wrap').removeClass('loading');

                if( data.show_suggested_refresh == '1'){
                    $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                    
                    if( type == 'add' ){
                        $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                    }
                    
                    $('#wta-analysis-data-available-flag').val('1');
                }
                else{
                    $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                }       
                
                if( $('.wtai-keyword-table.wtai-keyword-table-your-keywords tbody tr.wtai-keyword-tr').length <= 0 ){
                    $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                }

                if( $('#wta-analysis-data-available-flag') == '1' ){
                    $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                }
            }
        });
    }

    $(document).on('click', '.keyword-action-trash', function( e ){
        e.preventDefault();

        var parent = $(this).closest('tr');
        var keyword = parent.find('td.col-keyword .wta-column-keyword-name-text').text();

        if( $(this).hasClass('disabled') ){
            return;
        }        
        
        parent.remove();

        // Check if table has data, if not, lets hide the table and display the empty table message
        if( $('.wtai-keyword-table-your-keywords tbody tr').length <= 0 ){
            $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-api-data').addClass('hidden');
            $('.wta-keyword-analysis-content-wrap.your-keywords .wta-keyword-analysis-empty-label').removeClass('hidden');
        }

        process_manual_keyword( keyword, 'remove' );
    });

    function update_manual_input_count(){
        var keyword_count = 0;
        if( $('.wtai-keyword-table-your-keywords tbody tr').length ){
            keyword_count = $('.wtai-keyword-table-your-keywords tbody tr').length;
        }

        $('.keyword-manual-max-count-wrap-popin .keyword-count').text( keyword_count );
    }

    // UPDATE FOR KEYWORD 1.30.1
    $(document).on('click', '.wta-keyword .keyword-action-button-v2', function(e){
        var btn = $(this);
        var keyword = $(this).attr('data-keyword');
        var type = $(this).attr('data-type');
        var keyword_type = $(this).attr('data-keyword-type');
        var parent_tr = $(this).closest('tr');

        if( btn.hasClass('disabled') ){
            return;
        }

        if( $('.wta-keyword .error-msg').length ) {
            $('.wta-keyword .error-msg').remove();
        }

        btn.addClass('loader');

        var keyword_selected_wrapper = $('.wtai-keyword-table.wtai-keyword-table-selected-keywords');
        
        if( type == 'add_to_selected' ){
            // Add checking if keyword already exists maybe?
            var max_selected_keyword = parseInt( $('.keyword-max-count-wrap-popin .keyword-max-count').text() );
            var selected_keyword_count = $('.wtai-keyword-table-selected-keywords tbody.wtai-keyword-tbody tr.wtai-keyword-tr').length;

            if( selected_keyword_count >= max_selected_keyword ){
                return;
            }

            var product_name = $('#writetext-edit-product-line-form .post_title').text();
            var product_name_short = $('#writetext-edit-product-line-form .product_short_title').val();

            if( keyword.toLowerCase().trim() == product_name.toLowerCase().trim() || keyword.toLowerCase().trim() == product_name_short.toLowerCase().trim() ){
                divAlert = '<div class="error-msg"><div>' + WTAI_OBJ.productNameNotAllowedMsgFromPlus + '<span class="btn-close-error-msge"></span></div></div>';

                if( !$('.wta-keyword .error-msg').length ) {
                    $(divAlert).appendTo('.wta-keyword');
                } else {
                    $('.wta-keyword .error-msg').fadeIn();
                }

                btn.removeClass('loader');

                return false; 
            }

            // Check if keyword already exists, if yes display error message
            var isDuplicate = false;
            $('.wtai-keyword-table-selected-keywords tbody tr').each(function() {
                if ( $(this).find('td.col-keyword .wta-column-keyword-name-text').text().toLowerCase().trim() === keyword.toLowerCase().trim() ) {
                    divAlert = '<div class="error-msg"><div>' + WTAI_OBJ.keyword_exist_msg + '<span class="btn-close-error-msge"></span></div></div>';

                    if( !$('.wta-keyword .error-msg').length ) {
                        $(divAlert).appendTo('.wta-keyword');
                    } else {
                        $('.wta-keyword .error-msg').fadeIn();
                    }

                    btn.removeClass('loader');
                    isDuplicate = true;

                    return false; 
                }
            });

            if( isDuplicate ){
                btn.removeClass('loader');
                return;
            }

            var rank = '-';
            var intent = '-';
            var serp_info = '';
            var keyword_name_class = '';
            if( keyword_type == 'ranked' ){
                if( parent_tr.find('.col-rank').length ){
                    rank = parent_tr.find('.col-rank').text();
                }
                
                if( parent_tr.find('.col-intent').length ){
                    intent = parent_tr.find('.col-intent').text();
                }

                if( parent_tr.find('.wtai-keyword-serp-wrap').length ){
                    serp_info = '<div class="wtai-keyword-serp-wrap tooltiptext wtai-keyword-serp-wrap-ranked" >' + parent_tr.find('.wtai-keyword-serp-wrap').html() + '<div>';
                    keyword_name_class = ' wta-column-keyword-name-tooltip tooltip ';
                }
            }

            var volume = parent_tr.find('.col-volume').text();
            var difficulty = parent_tr.find('.col-difficulty').text();

            var tr_selected_html = '<tr class="wta-has-data wtai-keyword-tr">';
                tr_selected_html += '<td class="col-keyword"><div class="wta-column-keyword-name '+keyword_name_class+'"><span class="wta-column-keyword-name-text" >'+keyword+'</span>' + serp_info + '</div></td>';
                tr_selected_html += '<td class="col-rank">'+rank+'</td>';
                tr_selected_html += '<td class="col-intent">'+intent+'</td>';
                tr_selected_html += '<td class="col-volume">'+volume+'</td>';
                tr_selected_html += '<td class="col-difficulty">'+difficulty+'</td>';
                tr_selected_html += '<td class="col-action">';
                    tr_selected_html += '<span class="dashicons dashicons-minus keyword-action-button-v2" data-keyword-type="selected" data-type="remove" data-keyword="' + keyword + '"></span>';
                tr_selected_html += '</td>';
            tr_selected_html += '</tr>';

            keyword_selected_wrapper.find('tbody.wtai-keyword-tbody').append( tr_selected_html );
            
            // lets show the selected keywords table
            if( $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-api-data').hasClass('hidden') ){
                $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-empty-label').addClass('hidden');
                $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-api-data').removeClass('hidden');

                if( keyword_type == 'suggested' || keyword_type == 'competitor' || $('#wta-analysis-data-available-flag').val() == '1' ){
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
                }                
            }

            if( $('#wta-analysis-data-available-flag').val() == '1' && ( keyword_type == 'ranked' || keyword_type == 'suggested' || keyword_type == 'competitor' ) ){
                $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
            }

            // Lets highlight the current tr row
            parent_tr.addClass('wta-tr-selected');

            // Lets switch the action to remove
            btn.removeClass('dashicons-plus-alt2');
            btn.removeClass('disabled');
            btn.removeClass('not-allowed');
            btn.removeClass('keyword-action-button-add');
            btn.addClass('dashicons-minus');
            btn.attr('data-type', 'remove');

            if( parent_tr.find('.keyword-action-trash').length ){
                parent_tr.find('.keyword-action-trash').addClass('disabled');
                parent_tr.find('.keyword-action-trash').addClass('not-allowed');
            }
            else{
                parent_tr.find('.keyword-action-trash').removeClass('not-allowed');
            }

            // Add keyword to the API
            updateKeywordSinglePageLeftCol();
            updateKeywordSinglePage( keyword , 'add' );

            // Update keyword count
            //updateKeywordCount();
        }
        else{
            if( keyword_type == 'selected' ){
                $('.wta-keyword-analysis-content-wrap.selected-keywords .wtai-keyword-table-parent-wrap').addClass('loading');
                
                parent_tr.remove();

                /*if( keyword_selected_wrapper.find('tbody.wtai-keyword-tbody').find('tr.wtai-keyword-tr').length <= 0 ){
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-empty-label').removeClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-api-data').addClass('hidden');
                    $('.wta-keyword-analysis-content-wrap.selected-keywords .wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
                }*/

                // Lets look for the keyword in other sections and then change the label 
                // ranked
                $('.wtai-keyword-table-ranked-keywords tbody tr.wtai-keyword-tr').each(function(){
                    var keyword_name = $(this).find('.col-keyword .wta-column-keyword-name-text').text();

                    if( keyword_name.toLowerCase() == keyword.toLowerCase() ){
                        $(this).find('.keyword-action-button-v2').removeClass('dashicons-minus');
                        $(this).find('.keyword-action-button-v2').addClass('dashicons-plus-alt2');
                        $(this).find('.keyword-action-button-v2').addClass('keyword-action-button-add');
                        $(this).find('.keyword-action-button-v2').attr('data-type', 'add_to_selected');

                        $(this).removeClass('wta-tr-selected');
                    }
                });

                // competitor
                $('.wtai-keyword-table-competitor-keywords tbody tr.wtai-keyword-tr').each(function(){
                    var keyword_name = $(this).find('.col-keyword .wta-column-keyword-name-text').text();
                    
                    if( keyword_name.toLowerCase() == keyword.toLowerCase() ){
                        $(this).find('.keyword-action-button-v2').removeClass('dashicons-minus');
                        $(this).find('.keyword-action-button-v2').addClass('dashicons-plus-alt2');
                        $(this).find('.keyword-action-button-v2').addClass('keyword-action-button-add');
                        $(this).find('.keyword-action-button-v2').attr('data-type', 'add_to_selected');

                        $(this).removeClass('wta-tr-selected');
                    }
                });

                // manual
                $('.wtai-keyword-table-your-keywords tbody tr.wtai-keyword-tr').each(function(){
                    var keyword_name = $(this).find('.col-keyword .wta-column-keyword-name-text').text();

                    if( keyword_name.toLowerCase() == keyword.toLowerCase() ){
                        $(this).find('.keyword-action-button-v2').removeClass('dashicons-minus');
                        $(this).find('.keyword-action-button-v2').addClass('dashicons-plus-alt2');
                        $(this).find('.keyword-action-button-v2').addClass('keyword-action-button-add');
                        $(this).find('.keyword-action-button-v2').attr('data-type', 'add_to_selected');
                        $(this).find('.keyword-action-trash').removeClass('disabled');
                        $(this).find('.keyword-action-trash').removeClass('not-allowed');

                        $(this).removeClass('wta-tr-selected');
                    }
                });

                // suggested
                $('.wtai-keyword-table-suggested-keywords tbody tr.wtai-keyword-tr').each(function(){
                    var keyword_name = $(this).find('.col-keyword .wta-column-keyword-name-text').text();

                    if( keyword_name.toLowerCase() == keyword.toLowerCase() ){
                        $(this).find('.keyword-action-button-v2').removeClass('dashicons-minus');
                        $(this).find('.keyword-action-button-v2').addClass('dashicons-plus-alt2');
                        $(this).find('.keyword-action-button-v2').addClass('keyword-action-button-add');
                        $(this).find('.keyword-action-button-v2').attr('data-type', 'add_to_selected');

                        $(this).removeClass('wta-tr-selected');
                    }
                });
            }
            else{
                // Lets look for the keyword in the selected keywords table
                keyword_selected_wrapper.find('tbody.wtai-keyword-tbody tr.wtai-keyword-tr').each(function(){
                    var selected_keyword = $(this).find('.col-keyword .wta-column-keyword-name-text').text();
                    if( selected_keyword.toLowerCase() == keyword.toLowerCase() ){
                        $(this).remove();
                    }
                });

                // Lets remove highlight the current tr row
                parent_tr.removeClass('wta-tr-selected');

                // Lets switch the action to remove
                btn.removeClass('dashicons-minus');
                btn.addClass('dashicons-plus-alt2');
                btn.addClass('keyword-action-button-add');
                btn.attr('data-type', 'add_to_selected');
            }

            if( $('#wta-analysis-data-available-flag').val() == '1' ) {
                $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-refresh-cta-wrap').removeClass('hidden');
            }

            updateKeywordSinglePageLeftCol();
            updateKeywordSinglePage( '' , 'add' );

            // Update keyword count
            updateKeywordCount();
        }

        // Update button states if disabled or not
        updateKeywordButtonStates();

        e.preventDefault();
    });

    function updateKeywordButtonStates(){
        var max_keyword_count = parseInt( $('.keyword-max-count-wrap-popin .keyword-max-count').text() );
        var add_keyword_count = parseInt( $('.wtai-keyword-table.wtai-keyword-table-selected-keywords').find('tbody.wtai-keyword-tbody tr.wtai-keyword-tr').length );

        if( add_keyword_count >= max_keyword_count ){
            $('.wtai-keyword-table .keyword-action-button-v2.keyword-action-button-add').addClass('disabled');
            $('.wtai-keyword-table .keyword-action-button-v2.keyword-action-button-add').addClass('not-allowed');
        }
        else{
            $('.wtai-keyword-table .keyword-action-button-v2.keyword-action-button-add').removeClass('disabled');
            $('.wtai-keyword-table .keyword-action-button-v2.keyword-action-button-add').removeClass('not-allowed');
        }        
    }

    $(document).on('click', '.wta-keyword-analysis-content-wrap .wtai-load-more-cta', function(e){
        e.preventDefault();

        if( $(this).hasClass('disabled') ){
            return;
        }

        var btn = $(this);
        var parent_wrap = btn.closest('.wta-keyword-analysis-content-wrap');
        var table_wrap = parent_wrap.find('.wtai-keyword-table');
        var keyword_type = btn.attr('data-keyword-type');
        var current_page_no = parseInt( btn.attr('data-current-page-no') );
        var max_page_no = parseInt( btn.attr('data-total-pages') );
        var next_page_no = current_page_no + 1;

        btn.addClass('loading');

        if( keyword_type == 'suggested' ){
            // load next pages via ajax for suggested
            if( parseInt( current_page_no ) == 1 && table_wrap.find('tr.wtai-keyword-tr.wtai-keyword-tr-hidden').length > 0 ){
                table_wrap.find('tr.wtai-keyword-tr.wtai-keyword-tr-hidden').removeClass('wtai-keyword-tr-hidden');
                btn.removeClass('loading');
            }
            else{
                btn.attr('data-current-page-no', next_page_no);

                keyword_analysis_sort_filter_ajax( keyword_type, 'yes', 'no' );
            }
        }
        else{
            var show_load_more = false;
            if( next_page_no <= max_page_no ){
                show_load_more = true;

                if( table_wrap.find('tr.wtai-keyword-tr[data-page-no="'+next_page_no+'"]').length <= 0 ){
                    show_load_more = false;
                }
            }

            if( show_load_more ){
                table_wrap.find('tr.wtai-keyword-tr[data-page-no="'+next_page_no+'"]').removeClass('wtai-keyword-tr-hidden');
                btn.attr('data-current-page-no', next_page_no);
    
                if( next_page_no == max_page_no ){
                    btn.closest('.wtai-load-more-wrap').addClass('hidden');
    
                    parent_wrap.find('.keyword-ideas-no-more-data-wrap').show();
                }
            }
            else{
                btn.closest('.wtai-load-more-wrap').addClass('hidden');
    
                parent_wrap.find('.keyword-ideas-no-more-data-wrap').show();
            }

            btn.removeClass('loading');
        }        
    });    

    $(document).on('wtaProcessKeywordAnalysis', function(e, messageEntry){
        e.stopImmediatePropagation();

        if( $('#edit_post_id').length ){
            var currentRequestId = window.keywordIdeasQueueRequestId;
            var currentproductId = $('#edit_post_id').attr('value');
            var status = messageEntry.encodedMsg.status;
            var recordId = messageEntry.encodedMsg.recordId;
            var requestId = messageEntry.encodedMsg.requestId;
            var task_status_code = messageEntry.encodedMsg.task_status_code;
            var status_display = messageEntry.encodedMsg.status_display;

            console.log('stream record id', recordId);
            console.log('current product id', currentproductId);
            console.log('current request id', currentRequestId);
            console.log('process keyword analysis ', messageEntry);
            if( currentRequestId == requestId || currentproductId == recordId ){
                show_hide_global_loader('show');

                if( status == 'Completed' ){
                    $('.wta-keyword-analysis-progress-loader .wta-keyword-analysis-progress-loader-text').html( '' );
                    $('.wta-keyword-analysis-progress-loader').hide();

                    var displayMsg = '';
                    if( status_display != null && status_display != '' ){
                        displayMsg = status_display;
                    
                        // Display completed message
                        var divAlert = '<div class="error-msg success-completed keyword-analysis-notice hidden"><div>' + displayMsg + '<span class="btn-close-error-msge"></span></div></div>';

                        if( ! $('.wta-keyword .error-msg').length ) {
                            $(divAlert).appendTo('.wta-keyword');
                        } else {
                            $('.wta-keyword .error-msg').remove();
                            $(divAlert).appendTo('.wta-keyword');
                            //$('.wta-keyword .error-msg').fadeIn();
                        }
                    }

                    getKeyWordIdeas( 'no', 'yes', '', 'yes' );
                }
                else if( status == 'Failed' ){
                    var errorMsg = '';
                    if( ( status_display != null && status_display != '' ) || task_status_code == '50000' ){
                        errorMsg = status_display;
                    }
                    else if( status_display == null || status_display == '' ){
                        errorMsg = WTAI_OBJ.startKeywordAnalysisErrorMessage;
                    }
                    else{
                        errorMsg = WTAI_OBJ.generalErrorMessage;
                    }

                    if( task_status_code == '40202' || task_status_code == '40209' || task_status_code == '50301' ){
                        errorMsg = WTAI_OBJ.keywordTooManyRequestError;
                    }

                    // Display failed message
                    var divAlert = '<div class="error-msg keyword-analysis-notice hidden"><div>' + errorMsg + '<span class="btn-close-error-msge"></span></div></div>';

                    if( ! $('.wta-keyword .error-msg').length ) {
                        $(divAlert).appendTo('.wta-keyword');
                    } else {
                        $('.wta-keyword .error-msg').remove();
                        $(divAlert).appendTo('.wta-keyword');
                        //$('.wta-keyword .error-msg').fadeIn();
                    }

                    $('.wta-keyword-analysis-progress-loader .wta-keyword-analysis-progress-loader-text').html( '' );
                    $('.wta-keyword-analysis-progress-loader').hide();

                    getKeyWordIdeas( 'no', 'yes', '', 'yes' );
                }
                else if( status == 'Running' ){
                    if( $('.wta-keyword .error-msg').length ) {
                        $('.wta-keyword .error-msg').remove();
                    }

                    if( window.keywordIdeasSource != 'refresh' ){
                        if( $('.wta-keyword-analysis-progress-loader').hasClass('loader-is-visible') == false ){
                            $('.wta-keyword-analysis-progress-loader').attr('data-progress', 1);
    
                            progressbar_keyword_analysis( 'show', 1, WTAI_OBJ.startKeywordAnalysisMessage, false );
    
                            $('.wta-keyword-analysis-refresh-cta-wrap').addClass('hidden');
    
                            handle_cta_states_for_keyword_analysis( 'disabled' );                    
    
                            // initialize keywords section
                            $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-api-loader').removeClass('hidden');
                            $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-empty-label').addClass('hidden');
                            $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-api-data').html('');
                            $('.wta-keyword-analysis-content-wrap .wta-keyword-analysis-api-data').addClass('hidden');
                        }

                        var current_progress = parseInt( $('.wta-keyword-analysis-progress-loader').attr('data-progress') );
                        current_progress = current_progress + 1;
                        $('.wta-keyword-analysis-progress-loader').attr('data-progress', current_progress)

                        progressbar_keyword_analysis( 'show', current_progress, status_display, false );
                    }
                    else{
                        var refresh_type = window.keywordIdeasSourceType;
                        var current_progress = 0;
                        if( refresh_type == 'selected-keywords' || refresh_type == 'competitor-keywords' ){
                            current_progress = parseInt( $('.wta-keyword-analysis-content-wrap.has-competitive-analysis .wta-keyword-analysis-progress-loader-mini').attr('data-progress') );
                        }
                        else{
                            current_progress = parseInt( $('.wta-keyword-analysis-content-wrap.suggested-keywords .wta-keyword-analysis-progress-loader-mini').attr('data-progress') );
                        }
                        
                        current_progress = current_progress + 1;
                        $('.wta-keyword-analysis-progress-loader-mini').attr('data-progress', current_progress)

                        progressbar_keyword_analysis_mini( 'show', current_progress, status_display, false, refresh_type );
                    }
                }
            }
        }
    });

    // Sorting of keyword table version 1.30
    $(document).on('click', '.sort-ideas-select', function(){
        if( $(this).hasClass('disabled') ){
            return;
        }

        $(this).closest('.wtai-keyword-table-parent-wrap').addClass('loading');

        var th_index =  $(this).closest('th');
        var table_parent = $(this).closest('.wtai-keyword-table');
        var keyword_type = table_parent.attr('data-keyword-type');
        var sort_type = $(this).attr('data-type');
        var sort = table_parent.attr('data-sort');

        var sort_direction = 'asc';
        if( sort == 'asc' ){
            sort_direction = 'desc';
        }
        if( sort_type == 'relevance' ){
            sort_direction = 'asc';
        }

        // Sort state
        $('.sort-ideas-select').removeClass('active-sort');
        $('.sort-ideas-select').removeClass('asc');
        $('.sort-ideas-select').removeClass('desc');
        $(this).addClass('active-sort');
        $(this).addClass(sort_direction);

        table_parent.attr('data-sort-field', sort_type);
        table_parent.attr('data-sort', sort_direction);

        table_parent.find('.wta-keyword-by-relevance-label').hide();
        if( sort_type == 'relevance' ){
            table_parent.find('.wta-keyword-by-relevance-label').show();
        }

        var difficultyFilter = [];
        table_parent.find('.difficulty-filter').each(function(){
            if( $(this).is(':checked') ){
                difficultyFilter.push( $(this).val() );
            }
        });

        var volumeFilter = 'all';
        if( table_parent.find('.volume-filter:checked').length ){
            volumeFilter = table_parent.find('.volume-filter:checked').val();
        }

        if( keyword_type == 'ranked' || keyword_type == 'competitor' ){
            var parent_wrap = table_parent.closest('.wta-keyword-analysis-content-wrap');

            parent_wrap.find('.wtai-load-more-wrap').addClass('hidden');
            parent_wrap.find('.keyword-ideas-no-more-data-wrap').hide();
            parent_wrap.find('.keyword-ideas-no-more-data-custom-filter-wrap').hide();

            // DO offline table sorting here
            sort_static_keyword_table( table_parent, th_index, sort_direction );

            save_keyword_analysis_sort_filter( keyword_type );

            $(this).closest('.wtai-keyword-table-parent-wrap').removeClass('loading');

            return;
        }

        keyword_analysis_sort_filter_ajax( keyword_type, 'no', 'yes' );
    });

    function keyword_analysis_sort_filter_ajax( keyword_type, load_more = 'no', save_filter_and_sort = 'yes' ){
        var table_parent = $('.wtai-keyword-table-'+keyword_type+'-keywords');

        if( table_parent.length <= 0 ){
            return;
        }

        if( load_more == 'no' ){
            table_parent.closest('.wtai-keyword-table-parent-wrap').addClass('loading');
        }

        var main_wrapper_class = '';
        if( keyword_type == 'ranked' ){
            main_wrapper_class = '.wta-keyword-analysis-content-wrap.current-rank-keywords';
        }
        if( keyword_type == 'competitor' ){
            main_wrapper_class = '.wta-keyword-analysis-content-wrap.competitor-keywords';
        }
        if( keyword_type == 'suggested' ){
            main_wrapper_class = '.wta-keyword-analysis-content-wrap.suggested-keywords';
        }

        show_hide_global_loader('show');

        if( keywordIdeasSortFilterAJAX != null ){
            keywordIdeasSortFilterAJAX.abort();
        }

        var parent_wrap = table_parent.closest('.wta-keyword-analysis-content-wrap');

        var sort_type = table_parent.attr('data-sort-field');
        var sort = table_parent.attr('data-sort');

        var sort_direction = sort;
        if( sort_type == 'relevance' ){
            sort_direction = 'asc';
        }

        var difficultyFilter = [];
        table_parent.find('.difficulty-filter').each(function(){
            if( $(this).is(':checked') ){
                difficultyFilter.push( $(this).val() );
            }
        });

        var volumeFilter = 'all';
        if( table_parent.find('.volume-filter:checked').length ){
            volumeFilter = table_parent.find('.volume-filter:checked').val();
        }

        if( sort_type == 'relevance' && volumeFilter == 'all' && difficultyFilter.length >= 3 && save_filter_and_sort != 'yes' && load_more != 'yes' ){
            console.log('no custom filter or sorting selected');
            $(main_wrapper_class).find('.wtai-load-more-cta').removeClass('loading');
            table_parent.closest('.wtai-keyword-table-parent-wrap').removeClass('loading');
            return;
        }

        var language_code = $('.keyword_location_code').val();

        var sa_keywords = [];
        var k = 0;
        $('.wta-keyword-analysis-options-wrap .target-keywords-list-wrapper .result').each(function(){
            var keyword = $(this).find('.keyword-name').text();
            if( keyword ){
                sa_keywords[k] = keyword;
                k++;
            }
        });

        var manual_keywords = [];
        var k = 0;
        $('.wtai-keyword-table-your-keywords tbody tr').each(function(){
            var keyword = $(this).find('td.col-keyword .wta-column-keyword-name-text').text();
            if( keyword ){
                manual_keywords[k] = keyword;
                k++;
            }
        });

        if( load_more == 'no' ){
            parent_wrap.find('.wtai-load-more-cta').attr('data-current-page-no', 1);
        }

        var pageNo = parent_wrap.find('.wtai-load-more-cta').attr('data-current-page-no');

        var product_id = $('#edit_post_id').attr('value');

        var has_custom_filter = false;
        if( sort_type == 'relevance' && volumeFilter == 'all' && difficultyFilter.length >= 3 ){
            table_parent.find('.volume_difficulty-ico').removeClass('active');
        }
        else{
            has_custom_filter = true;
        }

        handle_cta_states_for_keyword_analysis( 'disabled' );

        var wtai_nonce = get_product_edit_nonce();

        var data = {
            action: 'wtai_keyword_analysis_sort_filter',
            product_id: product_id, 
            keywords: sa_keywords.join('|'), 
            manual_keywords: manual_keywords.join('|'), 
            language_code: language_code, 
            wtai_nonce: wtai_nonce,
            sort_type: sort_type,
            sort_direction: sort_direction,
            keyword_type: keyword_type,
            difficultyFilter: difficultyFilter.join('|'),
            volumeFilter: volumeFilter,
            pageNo: pageNo,
            save_filter_and_sort: save_filter_and_sort,
        };

        keywordIdeasSortFilterAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data,
            beforeSend: function() {
                // initialize keywords section
                
            },
            success: function( data ){ 
                show_hide_global_loader('hide');

                // render the html
                var html = data.result.html;
                var tbody = $(html).find('tbody').html();
                var loadmorehtml = $(html).find('.wtai-keyword-list-bottom-data').html();

                if( load_more == 'yes' ){
                    table_parent.find('tbody').append( tbody );
                }
                else{
                    table_parent.find('tbody').html( tbody );
                }

                if( main_wrapper_class != '' ){
                    $(main_wrapper_class).find('.wtai-keyword-list-bottom-data').html( loadmorehtml );
                }

                $(main_wrapper_class).find('.keyword-ideas-no-more-data-wrap').hide();

                if( $(main_wrapper_class).find('.wtai-load-more-wrap').text().trim() == '' && 
                    $(main_wrapper_class).find('table tr.wtai-keyword-tr').length > 10 ){

                    $(main_wrapper_class).find('.keyword-ideas-no-more-data-wrap').show();
                    $(main_wrapper_class).find('.keyword-ideas-no-more-data-custom-filter-wrap').hide();
                }

                console.log('sort has custom filter ' + has_custom_filter);

                if( $(main_wrapper_class).find('table tr.wtai-keyword-tr').length < 5 && has_custom_filter ){
                    $(main_wrapper_class).find('.keyword-ideas-no-more-data-wrap').hide();
                    $(main_wrapper_class).find('.keyword-ideas-no-more-data-custom-filter-wrap').show();
                } else{
                    if( $(main_wrapper_class).find('.wtai-load-more-wrap').text().trim() == '' ){
                        $(main_wrapper_class).find('.keyword-ideas-no-more-data-wrap').show();

                        if( ! has_custom_filter ){
                            $(main_wrapper_class).find('.keyword-ideas-no-more-data-custom-filter-wrap').hide();
                        }
                    }
                }
                
                handle_cta_states_for_keyword_analysis( 'enabled' );

                shouldActivateKeywordFilter( keyword_type );

                keywordIdeasSortFilterAJAX = null;

                $(main_wrapper_class).find('.wtai-load-more-cta').removeClass('loading');
                table_parent.closest('.wtai-keyword-table-parent-wrap').removeClass('loading');
            }
        });
    }

    function show_or_hide_suggested_ideas(){
        var wrapper = $('.wta-keyword-analysis-content-wrap.suggested-keywords');
        if( wrapper.find('.wtai-keyword-table tbody tr').length <= 0 ){
            wrapper.find('.keyword-ideas-no-more-data-wrap').hide();
            wrapper.find('.keyword-ideas-no-more-data-custom-filter-wrap').hide();
            wrapper.find('.wta-keyword-analysis-empty-label').show();
        }
        else{
            var has_custom_filter = false;
            if( wrapper.find('.volume_difficulty-ico').hasClass('active') ){
                has_custom_filter = true;
            }

            wrapper.find('.keyword-ideas-no-more-data-wrap').hide();
            wrapper.find('.wta-keyword-analysis-empty-label').hide();
            wrapper.find('.keyword-ideas-no-more-data-custom-filter-wrap').hide();

            if( wrapper.find('.wtai-load-more-wrap').text().trim() == '' && wrapper.find('table tr.wtai-keyword-tr').length > 10 && has_custom_filter ){
                wrapper.find('.keyword-ideas-no-more-data-custom-filter-wrap').show();
            } else {
                if( wrapper.find('.wtai-load-more-wrap').text().trim() == '' ){
                    wrapper.find('.keyword-ideas-no-more-data-wrap').show();
                }
            }
        }
    }

    function sort_static_keyword_table( table_parent, th_index, sort_direction ){
        var parent_wrap = table_parent.closest('.wta-keyword-analysis-content-wrap');

        var table_rows = table_parent.find('tbody tr.wtai-keyword-tr').toArray().sort(table_sort_comparer(th_index.index()));
        if ( sort_direction == 'desc' ) {
            table_rows = table_rows.reverse();
        }

        table_parent.find('tbody.wtai-keyword-tbody').html("");
        for (var i = 0; i < table_rows.length; i++) {
            table_parent.find('tbody.wtai-keyword-tbody').append(table_rows[i]);
        }

        table_assign_page_numbers(table_rows);

        table_parent.find('tbody tr.wtai-keyword-tr').addClass('wtai-keyword-tr-hidden');

        var has_data_found = false;
        table_parent.find('tbody tr.wtai-keyword-tr').each(function(index){
            //console.log('Check: page number: ' + $(this).attr('data-page-no') + " >> " + $(this).attr('data-difficulty'));
            if ( parseInt( $(this).attr('data-page-no') ) == 1 ) {
                //console.log('IN: page number: ' + $(this).attr('data-page-no') + " >> " + $(this).attr('data-difficulty'));
                $(this).removeClass('wtai-keyword-tr-hidden');
                has_data_found = true;
            }
        });

        parent_wrap.find('.keyword-ideas-no-more-data-wrap').hide();

        // Check if page 1 is found
        if( has_data_found == false ){
            parent_wrap.find('.wtai-load-more-wrap').addClass('hidden');
            parent_wrap.find('.keyword-ideas-no-more-data-custom-filter-wrap').show();
        }
        
        // Lets check if page 2 is available
        if( table_parent.find('tbody tr.wtai-keyword-tr[data-page-no="2"]').length ){
            parent_wrap.find('.wtai-load-more-wrap').removeClass('hidden');
            parent_wrap.find('.keyword-ideas-no-more-data-custom-filter-wrap').hide();
        }
        else{
            parent_wrap.find('.wtai-load-more-wrap').addClass('hidden');
            parent_wrap.find('.keyword-ideas-no-more-data-custom-filter-wrap').show();
        }

        //reset current page to one for the load more
        table_parent.closest('.wta-keyword-analysis-content-wrap').find('.wtai-load-more-cta').attr('data-current-page-no', 1);
    }

    $(document).on('click', '.wta-keyword-analysis-refresh-cta', function(){
        if (  ! $(this).hasClass('disabled') ) {
            if( keywordStartAnalysisAJAX != null ){
                keywordStartAnalysisAJAX.abort();
            }

            if( $('.wta-keyword .error-msg').length ) {
                $('.wta-keyword .error-msg').remove();
            }

            $('.global-loader').addClass('is-active');
            $('.ai-logo').addClass('hide');

            var btn = $(this);
            var refresh = "yes";
            var nogenerate = "no";
            var language_code = $('.keyword_location_code').val();
            var refresh_type = $(this).attr('data-type');

            var main_wrap = $(this).closest('.wta-keyword-analysis-content-wrap');

            main_wrap.find('.wtai-keyword-table .volume-filter-all').prop( 'checked', true );
            main_wrap.find('.wtai-keyword-table .difficulty-filter').prop( 'checked', true );
            main_wrap.find('.wtai-keyword-table .volume-sort-desc').prop( 'checked', false );
            main_wrap.find('.wtai-keyword-table .difficulty-sort-low').prop( 'checked', false );

            window.keywordIdeasStartAnalysis = true;
            window.keywordIdeasSource = 'refresh';
            window.keywordIdeasSourceType = refresh_type;

            $('.wta-keyword-analysis-progress-loader').attr('data-progress', 1);

            progressbar_keyword_analysis_mini( 'show', 1, WTAI_OBJ.refreshingKeywordAnalysisMessage, false, refresh_type );

            var sa_keywords = [];
            var k = 0;
            $('.wta-keyword-analysis-options-wrap .target-keywords-list-wrapper .result').each(function(){
                var keyword = $(this).find('.keyword-name').text();
                if( keyword ){
                    sa_keywords[k] = keyword;
                    k++;
                }
            });

            var manual_keywords = [];
            var k = 0;
            $('.wtai-keyword-table-your-keywords tbody tr').each(function(){
                var keyword = $(this).find('td.col-keyword .wta-column-keyword-name-text').text();
                if( keyword ){
                    manual_keywords[k] = keyword;
                    k++;
                }
            });

            var wtai_nonce = get_product_edit_nonce();

            handle_cta_states_for_keyword_analysis( 'disabled' );

            var data = {
                action: 'wtai_start_ai_keyword_analysis',
                product_id: $('#edit_post_id').attr('value'), 
                keywords: sa_keywords.join('|'), 
                manual_keywords: manual_keywords.join('|'), 
                language_code: language_code, 
                refresh: refresh, 
                nogenerate: nogenerate,
                wtai_nonce: wtai_nonce,
                refresh_type: refresh_type,
            };

            keywordStartAnalysisAJAX = $.ajax({
                type: 'POST',
                dataType: 'JSON',
                url: WTAI_OBJ.ajax_url,
                data: data,
                beforeSend: function() {
                    // initialize keywords section
                    if( refresh_type == 'selected-keywords' || refresh_type == 'competitor-keywords' ){
                        if( refresh_type == 'competitor-keywords' ){
                            if( $('.keyword-max-count-wrap-popin .keyword-count').length && parseInt( $('.keyword-max-count-wrap-popin .keyword-count').text() ) > 0 ){
                                $('.wta-keyword-analysis-content-wrap.has-competitive-analysis').find('.wta-keyword-analysis-empty-label').addClass('hidden');
                                $('.wta-keyword-analysis-content-wrap.has-competitive-analysis').find('.wta-keyword-analysis-api-data').html('');
                                $('.wta-keyword-analysis-content-wrap.has-competitive-analysis').find('.wta-keyword-analysis-api-data').addClass('hidden');
                            }
                            else{
                                $('.wta-keyword-analysis-content-wrap.competitor-keywords').find('.wta-keyword-analysis-empty-label').addClass('hidden');
                                $('.wta-keyword-analysis-content-wrap.competitor-keywords').find('.wta-keyword-analysis-api-data').html('');
                                $('.wta-keyword-analysis-content-wrap.competitor-keywords').find('.wta-keyword-analysis-api-data').addClass('hidden');
                            }
                        } else{
                            $('.wta-keyword-analysis-content-wrap.has-competitive-analysis').find('.wta-keyword-analysis-empty-label').addClass('hidden');
                            $('.wta-keyword-analysis-content-wrap.has-competitive-analysis').find('.wta-keyword-analysis-api-data').html('');
                            $('.wta-keyword-analysis-content-wrap.has-competitive-analysis').find('.wta-keyword-analysis-api-data').addClass('hidden');
                        }
                    }
                    else{
                        if( refresh_type == 'suggested-keywords' ){
                            main_wrap.find('.wta-keyword-analysis-api-data').html('');
                        }

                        if( $('.wtai-keyword-table.wtai-keyword-table-your-keywords tbody tr.wtai-keyword-tr').length > 0 ){
                            $('.wta-keyword-analysis-content-wrap.keyword-ideas-group').find('.wta-keyword-analysis-empty-label').addClass('hidden');
                        }
                        
                        $('.wta-keyword-analysis-content-wrap.keyword-ideas-group').find('.wta-keyword-analysis-api-data').addClass('hidden');
                    }
                },
                success: function( data ){ 
                    console.log( data.result.detailed_result.queueRequestId );
                    console.log( data.error );

                    if( data.result.detailed_result.queueRequestId != '' && data.error == '' ){
                        if( data.available_credit_label != '' ){
                            $('.wta-credit-available-wrap .wta-credit-available').html( data.available_credit_label );
                        }

                        // Handle premium state;
                        var is_premium = data.result['is_premium'];
                        handle_single_product_edit_state( is_premium );
                        handle_density_premium_state( is_premium );
                        
                        console.log('queue running in the backround ' + data.result.detailed_result.queueRequestId);

                        window.keywordIdeasStartAnalysis = true;
                        window.keywordIdeasQueueRequestId = data.result.detailed_result.queueRequestId;
                        window.keywordIdeasSource = 'refresh';
                        window.keywordIdeasSourceType = refresh_type;
                    }
                    else{     
                        window.keywordIdeasQueueRequestId = '';
                        window.keywordIdeasSource = 'all';
                        window.keywordIdeasStartAnalysis = false;
                        window.keywordIdeasSourceType = 'all'; 

                        handle_cta_states_for_keyword_analysis( 'enabled' );

                        //display new fetched data
                        if( data.result && data.result.status_code == '20000' ){
                            render_keyword_html_sections( data, refresh_type );
                        } else {
                            progressbar_keyword_analysis( 'hide', 1, '' );
                            progressbar_keyword_analysis_mini( 'hide', 1, '' );

                            var keywordErrorMessage = WTAI_OBJ.keyword_ideas_msg;
                            if( data.error != '' ){
                                keywordErrorMessage = data.error;
                            }
                            
                            var divAlert = '<div class="error-msg"><div>' + keywordErrorMessage + '<span class="btn-close-error-msge"></span></div></div>';

                            if( !$('.wta-keyword .error-msg').length ) {
                                $(divAlert).appendTo('.wta-keyword');
                            } else {
                                $('.wta-keyword .error-msg').remove();
                                $(divAlert).appendTo('.wta-keyword');
                                $('.wta-keyword .error-msg').fadeIn();
                            }
                            
                            // display error
                            getKeyWordIdeas( 'no', 'yes', 'no', 'no', 'yes' );
                        }

                        // Update credit;
                        if( data.available_credit_label != '' ){
                            $('.wta-credit-available-wrap .wta-credit-available').html( data.available_credit_label );
                        }

                        // Handle premium state;
                        var is_premium = data.result['is_premium'];
                        handle_single_product_edit_state( is_premium );
                        handle_density_premium_state( is_premium );
                    }

                    keywordStartAnalysisAJAX = null;
                }
            });
        }
    });  

    function progressbar_keyword_analysis( state = '', progress = 0, message = '', force_done = false ){
        if( window.keywordIdeasSource == 'refresh' ){
            return;
        }

        var max_progress = $('.wta-keyword-analysis-progress-loader').attr('data-max-progress');

        if( state == 'show' ){
            var per = ( parseInt( progress ) / parseInt( max_progress ) ) * 100;
            if( per > 100 || force_done ){
                per = 100;
            }

            $('.wta-keyword-analysis-progress-loader .wta-keyword-analysis-progress-loader-text').html( message );
            $('.wta-keyword-analysis-progress-loader .main-loading').css( 'width', per + '%' );
            $('.wta-keyword-analysis-progress-loader-overlay').show();
            $('.wta-keyword-analysis-progress-loader').show();
            $('.wta-keyword-analysis-progress-loader').addClass('loader-is-visible');
        }
        else{
            $('.wta-keyword-analysis-progress-loader').attr('data-progress', 1);
            $('.wta-keyword-analysis-progress-loader .wta-keyword-analysis-progress-loader-text').html( '' );
            $('.wta-keyword-analysis-progress-loader .main-loading').css( 'width', '0%' );
            $('.wta-keyword-analysis-progress-loader-overlay').hide();
            $('.wta-keyword-analysis-progress-loader').hide();
            $('.wta-keyword-analysis-progress-loader').removeClass('loader-is-visible');
        }
    }

    function progressbar_keyword_analysis_mini( state = '', progress = 0, message = '', force_done = false, refresh_type = '' ){
        var parent = null;
        if( refresh_type == 'selected-keywords' || refresh_type == 'competitor-keywords' ){
            if( refresh_type == 'competitor-keywords' ){
                if( $('.keyword-max-count-wrap-popin .keyword-count').length && parseInt( $('.keyword-max-count-wrap-popin .keyword-count').text() ) > 0 ){
                    parent = $('.wta-keyword-analysis-content-wrap.has-competitive-analysis');
                }
                else{
                    parent = $('.wta-keyword-analysis-content-wrap.competitor-keywords');
                }
            } else{
                parent = $('.wta-keyword-analysis-content-wrap.has-competitive-analysis');
            }
        }
        else{
            if( $('.wtai-keyword-table.wtai-keyword-table-your-keywords tbody tr.wtai-keyword-tr').length > 0 ){
                parent = $('.wta-keyword-analysis-content-wrap.keyword-ideas-group');
            }
            else{
                parent = $('.wta-keyword-analysis-content-wrap.suggested-keywords');
            }
        }

        console.log('mini refresh parent ' + parent.length);

        var max_progress = parent.find('.wta-keyword-analysis-progress-loader').attr('data-max-progress');

        if( state == 'show' ){
            if( refresh_type == 'your-keywords' || refresh_type == 'suggested-keywords' ){
                if( $('.wtai-keyword-table.wtai-keyword-table-your-keywords tbody tr.wtai-keyword-tr').length > 0 && $('.wta-keyword-analysis-content-wrap.your-keywords').find('.wta-keyword-analysis-toggle').hasClass('wta-state-hidden') ){
                    $('.wta-keyword-analysis-content-wrap.your-keywords').find('.wta-keyword-analysis-toggle').trigger('click');
                }

                if( $('.wta-keyword-analysis-content-wrap.suggested-keywords').find('.wta-keyword-analysis-toggle').hasClass('wta-state-hidden') ){
                    $('.wta-keyword-analysis-content-wrap.suggested-keywords').find('.wta-keyword-analysis-toggle').trigger('click');
                }
                console.log('trigger me');
            }
            else{
                if( parent.find('.wta-keyword-analysis-toggle').hasClass('wta-state-hidden') ){
                    parent.find('.wta-keyword-analysis-toggle').trigger('click');
                }
            }

            if( isNaN( progress ) ){
                progress = 0;
            }

            if( isNaN( max_progress ) ){
                if( refresh_type == 'selected-keywords' || refresh_type == 'competitor-keywords' ){
                    max_progress = 7;
                }
                else{
                    max_progress = 3;
                }
            }

            var per = ( parseInt( progress ) / parseInt( max_progress ) ) * 100;

            if( per > 100 || force_done ){
                per = 100;
            }

            parent.find('.wta-keyword-analysis-progress-loader-mini .wta-keyword-analysis-progress-loader-text').html( message );
            parent.find('.wta-keyword-analysis-progress-loader-mini .main-loading').css( 'width', per + '%' );
            parent.find('.wta-keyword-analysis-progress-loader-mini').show();
        }
        else{
            $('.wta-keyword-analysis-progress-loader-mini').attr('data-progress', 1);
            $('.wta-keyword-analysis-progress-loader-mini .wta-keyword-analysis-progress-loader-text').html( '' );
            $('.wta-keyword-analysis-progress-loader-mini .main-loading').css( 'width', '0%' );
            $('.wta-keyword-analysis-progress-loader-mini').hide();
        }
    }

    function handle_cta_states_for_keyword_analysis( state = '' ){
        if( state == 'disabled' ){
            $('.wta-start-ai-analysis-btn').addClass('disabled');
            $('.wta-keyword-analysis-refresh-cta').addClass('disabled');
            $('.sort-ideas-select').addClass('disabled');
            $('.keyword-action-button-v2').removeClass('not-allowed');
            $('.keyword-action-button-v2').addClass('disabled');
            $('.wtai-load-more-cta').addClass('disabled');
            $('.volume_difficulty-ico').addClass('disabled');

            $('.keyword-action-trash').removeClass('not-allowed');
            $('.keyword-action-trash').addClass('disabled');

            $('body.keyword-open .writetext-main .top-header .history').addClass('disabled');
            $('.writetext-main .close').addClass('disabled');
            $('.writetext-slide-right-text-wrapper  .btn-close-keyword').addClass('disabled');
            $('.wta-keyword-analysis-popin-right').addClass('process-ongoing');
        }
        else{
            $('.wta-start-ai-analysis-btn').removeClass('disabled');
            $('.wta-keyword-analysis-refresh-cta').removeClass('disabled');
            $('.sort-ideas-select').removeClass('disabled');
            $('.keyword-action-button-v2').removeClass('disabled');
            $('.wtai-load-more-cta').removeClass('disabled');
            $('.volume_difficulty-ico').removeClass('disabled');

            var max_selected_keyword = parseInt( $('.keyword-max-count-wrap-popin .keyword-max-count').text() );

            if( $('.wtai-keyword-table-selected-keywords tbody.wtai-keyword-tbody tr.wtai-keyword-tr').length < max_selected_keyword ){
                $('.keyword-action-button-add').removeClass('disabled');
                $('.keyword-action-button-add').removeClass('not-allowed');
            }
            else{
                $('.keyword-action-button-add').addClass('disabled');
                $('.keyword-action-button-add').addClass('not-allowed');
            }

            $('.keyword-action-trash').each(function(){
                var tr = $(this).closest('tr');
                if( tr.find('.keyword-action-button-v2').attr('data-type') == 'remove' ){
                    $(this).addClass('disabled');
                    $(this).addClass('not-allowed');
                }
                else{
                    $(this).removeClass('disabled');
                }
            });

            $('body.keyword-open .writetext-main .top-header .history').removeClass('disabled');
            $('.writetext-main .close').removeClass('disabled');
            $('.writetext-slide-right-text-wrapper  .btn-close-keyword').removeClass('disabled');
            $('.wta-keyword-analysis-popin-right').removeClass('process-ongoing');

            $('.wta-keyword .keyword-action-button-v2').removeClass('loader');
            $('.wta-keyword-analysis-content-wrap.selected-keywords .wtai-keyword-table-parent-wrap').removeClass('loading');
        }

        maybeDisableKeywordInput();

        setTimeout(function() {
            show_keyword_actions_tooltip();
        }, 300);
    }

    function table_sort_comparer(index) {
        return function(a, b) {
            var valA = table_get_cell_value(a, index);
            var valB = table_get_cell_value(b, index);
            return $.isNumeric(valA) && $.isNumeric(valB) ? valA - valB : valA.localeCompare(valB);
        };
    }

    function table_get_cell_value(row, index) {
        return $(row).children('td').eq(index).attr('data-value');
    }

    function table_assign_page_numbers(rows) {
        var firstPageCount = 5;
        var subsequentPageCount = 10;
        var pageNumber = 1;
        var item_ctr = 0;
        for (var i = 0; i < rows.length; i++) {
            if( $(rows[i]).hasClass('no-match') ){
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

    var saveKeywordIdeasSortFilterAJAX = null;
    function save_keyword_analysis_sort_filter( keyword_type ){
        var main_wrapper_class = '';
        if( keyword_type == 'ranked' ){
            main_wrapper_class = '.wta-keyword-analysis-content-wrap.current-rank-keywords';
        }
        if( keyword_type == 'competitor' ){
            main_wrapper_class = '.wta-keyword-analysis-content-wrap.competitor-keywords';
        }
        if( keyword_type == 'suggested' ){
            main_wrapper_class = '.wta-keyword-analysis-content-wrap.suggested-keywords';
        }

        if( $(main_wrapper_class).length <= 0 ){
            return;
        }

        $(main_wrapper_class).find('.wtai-keyword-table-parent-wrap').addClass('loading');

        if( saveKeywordIdeasSortFilterAJAX != null ){
            saveKeywordIdeasSortFilterAJAX.abort();
        }

        var parent_wrap = $(main_wrapper_class);
        var table_parent = parent_wrap.find('.wtai-keyword-table');

        var sort_type = table_parent.attr('data-sort-field');
        var sort = table_parent.attr('data-sort');

        var sort_direction = sort;
        if( sort_type == 'relevance' ){
            sort_direction = 'asc';
        }

        var difficultyFilter = [];
        table_parent.find('.difficulty-filter').each(function(){
            if( $(this).is(':checked') ){
                difficultyFilter.push( $(this).val() );
            }
        });

        var volumeFilter = 'all';
        if( table_parent.find('.volume-filter:checked').length ){
            volumeFilter = table_parent.find('.volume-filter:checked').val();
        }

        var product_id = $('#edit_post_id').attr('value');

        var wtai_nonce = get_product_edit_nonce();

        $('.global-loader').addClass('is-active');
        $('.ai-logo').addClass('hide');

        var data = {
            action: 'wtai_keyword_analysis_save_sort_filter',
            product_id: product_id, 
            wtai_nonce: wtai_nonce,
            sort_type: sort_type,
            sort_direction: sort_direction,
            keyword_type: keyword_type,
            difficultyFilter: difficultyFilter.join('|'),
            volumeFilter: volumeFilter,
        };

        saveKeywordIdeasSortFilterAJAX = $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: data,
            beforeSend: function() {
                // initialize keywords section
                
            },
            success: function( data ){ 
                saveKeywordIdeasSortFilterAJAX = null;
                $(main_wrapper_class).find('.wtai-keyword-table-parent-wrap').removeClass('loading');
            }
        });
    }

    function show_hide_global_loader( state = 'show' ){
        if( state == 'show' ){
            $('.global-loader').addClass('is-active');
            $('.ai-logo').addClass('hide');
        }
        else{
            $('.global-loader').removeClass('is-active');
            $('.ai-logo').removeClass('hide');
        }
    }

    load_keyword_actions_tooltip();
    function load_keyword_actions_tooltip(){
        try{ 
            $('.keyword-action-trash').each(function(){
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

        try{ 
            $('.wta-keyword-analysis-popin-right .keyword-action-button-v2').each(function(){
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

    function show_keyword_actions_tooltip(){
        $('.wtai-keyword-table-your-keywords .keyword-action-trash').each(function(){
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

            if( $(this).hasClass('not-allowed') ){
                $(this).attr('data-tooltip', WTAI_OBJ.keywordTrashDisabledTooltip);
                $(this).tooltipster('content', WTAI_OBJ.keywordTrashDisabledTooltip);
            } else {
                $(this).attr('data-tooltip', WTAI_OBJ.keywordTrashTooltip);
                $(this).tooltipster('content', WTAI_OBJ.keywordTrashTooltip);
            }

            $(this).hover(function(){                
                if( $(this).hasClass('not-allowed') ){
                    $(this).attr('tooltip-data', WTAI_OBJ.keywordTrashDisabledTooltip);
                } else {
                    $(this).attr('tooltip-data', WTAI_OBJ.keywordTrashTooltip);
                }

                $(this).removeAttr('title');
            }, function(){
                $(this).attr('data-tooltip', WTAI_OBJ.keywordTrashTooltip);
                $(this).removeAttr('tooltip-data');
            });

            $(this).tooltipster('enable');
        });

        $('.wta-keyword-analysis-popin-right .keyword-action-button-v2').each(function(){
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

            if( $(this).hasClass('not-allowed') ){
                $(this).attr('data-tooltip', WTAI_OBJ.keywordPlusDisabledTooltip);
                $(this).tooltipster('content', WTAI_OBJ.keywordPlusDisabledTooltip);
            } else {
                if( $(this).hasClass('dashicons-minus') ){
                    $(this).attr('data-tooltip', WTAI_OBJ.keywordMinusTooltip);
                    $(this).tooltipster('content', WTAI_OBJ.keywordMinusTooltip);
                } else {
                    $(this).attr('data-tooltip', WTAI_OBJ.keywordPlusTooltip);
                    $(this).tooltipster('content', WTAI_OBJ.keywordPlusTooltip);
                }
            }

            $(this).hover(function(){
                if( $(this).hasClass('not-allowed') ){
                    $(this).attr('tooltip-data', WTAI_OBJ.keywordPlusDisabledTooltip);
                } else {
                    if( $(this).hasClass('dashicons-minus') ){
                        $(this).attr('tooltip-data', WTAI_OBJ.keywordMinusTooltip);
                    } else{
                        $(this).attr('tooltip-data', WTAI_OBJ.keywordPlusTooltip);
                    }
                }

                $(this).removeAttr('title');
            }, function(){
                $(this).attr('data-tooltip', $(this).attr('tooltip-data'));
                $(this).removeAttr('tooltip-data');
            });

            $(this).tooltipster('enable');
        });
    }
});


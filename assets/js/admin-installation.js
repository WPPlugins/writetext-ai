/* jshint -W065 */
/* jshint -W117 */

console.log('%c' + ((window.WTAI_OBJ && WTAI_OBJ.consoleBrand) ? WTAI_OBJ.consoleBrand : ''),
    'color: #006fdd; font-size: 28px; font-weight: bold;'
);

console.log('%c' + ((window.WTAI_OBJ && WTAI_OBJ.consoleTagline) ? WTAI_OBJ.consoleTagline : ''),
    'color: #059669; font-size: 12px;'
);

console.log((window.WTAI_OBJ && WTAI_OBJ.consoleVersion) ? WTAI_OBJ.consoleVersion : '');

jQuery(document).ready(function($){
    if( $('.wtai-install-setup').length > 0 ){
        $('body').addClass('wtai-installtion-setup-page');
    }

    $('.wtai-card-wrapper').on('click', 'a.wtai-next', function(e){
        var event = $(this);
        var hasError = false;
        var varStepData = {};
        if ( ! event.hasClass('disabled') ){
            var step = event.data('step');
            var seoRadioList = '';

            event.addClass('disabled');

            if ( 2 === parseInt( step ) ){
                var seoStatus = '';
                if ( $('.wtai-seo-button-radio-list:checked').length > 0 ){
                    seoRadioList =  $('.wtai-seo-button-radio-list:checked').val();
                    seoStatus = $('.wtai-seo-button-radio-list:checked').attr('data-status');
                } else if ($('.wtai-seo-button-hidden-list').length > 0 ) {
                    seoRadioList =  $('.wtai-seo-button-hidden-list').val();
                    seoStatus = $('.wtai-seo-button-hidden-list').attr('data-status');
                } else {
                    seoRadioList = '';
                }

                var isNewInstallation = $('.wtai-installation-main-wrap').attr('data-is-new-installation');

                varStepData  = {
                    action: 'wtai_get_process_seo_step', 
                    step: step, 
                    seo_choice : seoRadioList,
                    seo_status : seoStatus,
                    is_new_installation : isNewInstallation
                };
            } else if ( 3 === parseInt( step ) ) {
                var productAttr = [];
                $('.wtai-product-attr-container').find('.wtai-product-attr-cb').each( function(){
                    if ( $(this).is( ':checked' ) ) {
                        productAttr.push($(this).val());
                    }   
                }); 

                var tones = [];
                $('.wtai-product-tonestyles-container').find('.wtai-product-tones-cb').each( function(){
                    if ( $(this).is( ':checked' ) ) {
                        tones.push($(this).val());
                    }   
                });

                var scrolled = false;
                $('.wtai-product-tonestyles-container').find('.wtai-product-tones-cb').removeClass('warning');
                if( 0 === tones.length ){
                    $('.wtai-product-tonestyles-container').find('.wtai-product-tones-cb').addClass('warning');
                    hasError = true;

                    $('html, body').animate({
                        scrollTop: $('.wtai-step-3-wrapper').offset().top
                    }, 'fast');

                    scrolled = true;
                }

                $('.wtai-product-tonestyles-container').find('.wtai-product-styles-cb').removeClass('warning');
                if( 0 === $('.wtai-product-tonestyles-container').find('.wtai-product-styles-cb:checked').length ){
                    $('.wtai-product-tonestyles-container').find('.wtai-product-styles-cb').addClass('warning');

                    hasError = true;

                    if( ! scrolled ){
                        $('html, body').animate({
                            scrollTop: $('.wtai-step-3-wrapper').offset().top
                        }, 'fast');
                    }
                }

                var audiences = [];
                $('.wtai-product-audiences-wrap').find('.wtai-product-audiences-cb').each( function(){
                    if ( $(this).is( ':checked' ) ) {
                        audiences.push($(this).val());
                    }   
                }); 

                var ko_product_fields = [];
                $('.wtai-product-text-field-option-cb').each( function(){
                    if ( $(this).is( ':checked' ) ) {
                        ko_product_fields.push($(this).val());
                    }   
                }); 

                var ko_category_fields = [];
                $('.wtai-category-text-field-option-cb').each( function(){
                    if ( $(this).is( ':checked' ) ) {
                        ko_category_fields.push($(this).val());
                    }   
                }); 

                if( ko_category_fields.length <= 0 || ko_product_fields.length <= 0 ){
                    hasError = true;
                }
                
                varStepData  =  {
                    action: 'wtai_get_process_seo_step', 
                    step: step, 
                    select_text_tones                     : tones.join(','),
                    select_text_audiences                 : audiences.join(','),
                    select_product_attr                   : productAttr.join(','),
                    select_text_styles                    : $('.wtai-product-tonestyles-container').find('.wtai-product-styles-cb:checked').val(),
                    product_description_min               : $('#wtai-installation-product-description-min').val(),
                    product_description_max               : $('#wtai-installation-product-description-max').val(),
                    product_excerpt_min                   : $('#wtai-installation-product-excerpt-min').val(),
                    product_excerpt_max                   : $('#wtai-installation-product-excerpt-max').val(),
                    category_description_min              : $('#wtai-installation-category-description-min').val(),
                    category_description_max              : $('#wtai-installation-category-description-max').val(),
                    no_of_cluster_based_pipeline          : $('#wtai-no-cluster-based-pipeline-input').val(),
                    no_of_cluster_based_pipeline_category : $('#wtai-no-cluster-based-pipeline-category-input').val(),
                    trigger_action                        : $('.wtai-trigger-action-option-cb:checked').val(),
                    trigger_action_days                   : $('#wtai-trigger-action-days-input').val(),
                    trigger_action_ranking_position       : $('#wtai-trigger-action-rank-position-input').val(),
                    automatic_text_optimization           : $('.wtai-automatic-text-optimization-option-cb:checked').val(),
                    ko_product_fields                     : ko_product_fields.join(','),
                    ko_category_fields                    : ko_category_fields.join(','),
                    auto_transfer_time                    : $('#wtai-auto-transfer-time').val(),
                    auto_transfer_user                    : $('#wtai-auto-transfer-user').val(),
                };
            } else {
                varStepData  = {
                    action: 'wtai_get_process_seo_step', 
                    step: step
                };
            }

            if( hasError ){
                event.removeClass('disabled');
                e.preventDefault();
                return;
            }

            var wtai_nonce = $('#wtai-install-nonce').val();
            varStepData['wtai_nonce'] = wtai_nonce;

            $('.wtai-seo-button-wrapper .wtai-setup-button-loader').addClass('wtai-shown');

            $.ajax({
                type: 'POST',
                url: WTAI_OBJ.ajaxUrl,
                data: varStepData,
                success: function(data) {
                    var position = data.search('{');
                    if ( 0 === parseInt( position ) ){
                        data = $.parseJSON( data );
                    } else {
                        data = data.split('{');
                        data = $.parseJSON( '{'+data[1] );
                    }
                    
                    var status = data.status;
                    var resStep = '';
                    var resMessage = '';
                    
                    if ( status ){
                        if ( $( '.wtai-cart-install-wrapper' ).find('#message').length > 0  ){
                            $( '.wtai-cart-install-wrapper' ).find('#message').remove();
                        }
                        
                        resStep = parseInt( data.step );
                        if ( 5 === resStep ){
                            location.href =  WTAI_OBJ.adminPageSettings;
                        } else {
                            $('.wtai-seo-button-wrapper .wtai-setup-button-loader').removeClass('wtai-shown');

                            for (var ctrStep = 1; ctrStep < resStep; ctrStep++) {
                                $('.wtai-card-container-wrapper').find('.wtai-step-'+ctrStep+'-wrapper').removeClass('wtai-active');
                                $('.wtai-card-container-wrapper').find('.wtai-step-'+ctrStep+'-wrapper').addClass('wtai-completed');   
                            }
                            
                            $('.wtai-card-container-wrapper').find('.wtai-step-'+resStep+'-wrapper').addClass('wtai-active');    
                        }
                    } else {
                        $('.wtai-seo-button-wrapper .wtai-setup-button-loader').removeClass('wtai-shown');
                        
                        resStep = data.step;
                        resMessage = data.message;

                        if( resMessage == '' && resStep != '' ){
                            resMessage = resStep;
                        }

                        if ( $( '.wtai-cart-install-wrapper' ).find('#message').length > 0  ){
                            $( '.wtai-cart-install-wrapper' ).find('#message').remove();
                        }
                        $('<div id="message" class="error notice wtai-notice is-dismissible"><p>'+resMessage+' </p></div>').insertAfter( $( '.wtai-cart-install-wrapper' ).find('.wtai-site-title') );
                        event.removeClass('disabled');

                        $('html, body').animate({ scrollTop: 0 }, 'fast');
                    }
                }
            });
        }
        e.preventDefault();
    });

    $('.wtai-seo-lists').on('click', '.wtai-seo-button-radio-list', function(){
        var buttonLabel = $(this).attr('data-buttonlabel');
        $(this).closest('.wtai-content').find('.wtai-next > span').text(buttonLabel);
    }); 

    loadGenerateFilterTooltip();

    function loadGenerateFilterTooltip(){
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
    }

    setScreenOptionMaxValue();
    function setScreenOptionMaxValue(){
        if( $('#wtai_product_list_per_page').length > 0 ){
            $('#wtai_product_list_per_page').attr('max', 250);
        }
    }
});
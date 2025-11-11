/* jshint -W065 */
/* jshint -W117 */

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
                            
                            if( data.source == 'all-in-one-seo-pack' ){
                                $('.wtai-category-text-field-option-cb').each(function(){
                                    if( $(this).val() != 'category_description' ){
                                        $(this).prop('checked', false);
                                        $(this).prop('disabled', true);

                                        $(this).closest('.wtai-keyword-option-item-wrap').addClass('wtai-disabled-seo-field');
                                        $(this).closest('.wtai-keyword-option-item-wrap').find('label').attr('title', WTAI_OBJ.disabledSEOFieldLabel);
                                    } else {
                                        $(this).prop('disabled', false);

                                        $(this).closest('.wtai-keyword-option-item-wrap').removeClass('wtai-disabled-seo-field');
                                        $(this).closest('.wtai-keyword-option-item-wrap').find('label').attr('title', '');
                                    }
                                });

                                $(document).trigger('wtai_toggle_keyword_category_disabled_tooltip');                                
                            }

                            $(document).trigger('wtai_toggle_ko_non_premium_tooltip');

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

    setDisallowedCombinations();
    $(document).on('click', '.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb, .wtai-product-tones-wrap .wtai-product-item .wtai-product-cb, .wtai-product-audiences-wrap .wtai-product-item .wtai-product-cb', function(){
        setDisallowedCombinations();
    });

    function setDisallowedCombinations(){
        //disable the tooltip first
        if($('.tooltip-generate-filter').hasClass('tooltipstered')) {
            $('.tooltip-generate-filter').each(function(){
                $(this).tooltipster('disable');
            });
        }

        var disallowedCombinations = WTAI_OBJ.disallowedCombinations;

        var checkedIds = [];

        //applies to tones and audiences
        if( $('.wtai-product-tonestyles-container input[type="checkbox"]').length ){
            $('.wtai-product-tonestyles-container input[type="checkbox"]').each(function(){
                if( $(this).is(':checked') && 'wtaCustom' !== $(this).val() ){
                    checkedIds.push( $(this).val() );
                }
            });
        }

        //applies to style
        if( $('.wtai-product-tonestyles-container input[type="radio"]').length ){
            $('.wtai-product-tonestyles-container input[type="radio"]').each(function(){
                if( $(this).is(':checked') && 'wtaCustom' !== $(this).val() ){
                    checkedIds.push( $(this).val() );
                }
            });
        }

        $('.wtai-product-tonestyles-container input[type="checkbox"]').closest('label').removeClass('disabled-label');
        $('.wtai-product-tonestyles-container input[type="checkbox"]').prop('disabled', false);

        $('.wtai-product-tonestyles-container input[type="radio"]').closest('label').removeClass('disabled-label');
        $('.wtai-product-tonestyles-container input[type="radio"]').prop('disabled', false);

        $.each(disallowedCombinations, function( index, combinationData ){
            var selectedCombinations = [];
            var disabledCombinations = [];
            var combinations = combinationData.combination;
            $.each(combinations, function( index2, combination ){
                var combID = combination.id;

                if ( checkedIds.indexOf(combID) !== -1 ) {
                    selectedCombinations.push( combination );
                }
                else{
                    disabledCombinations.push( combination );
                }
            });

            var shouldDisableLength = combinations.length - 1;
            if( selectedCombinations.length === shouldDisableLength && disabledCombinations.length ){
                $.each(disabledCombinations, function( index3, combinationDisable ){
                    var combID = combinationDisable.id;
                    var combType = combinationDisable.type.toLowerCase();
    
                    if( 'tone' === combType ){
                        if( $('.wtai-product-tonestyles-container .wtai-product-tones-wrap input[type="checkbox"]').length ){
                            $('.wtai-product-tonestyles-container .wtai-product-tones-wrap input[type="checkbox"]').each(function(){
                                if( combID === $(this).val() ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');
                                    $(this).closest('label').tooltipster('enable');
                                }
                            });
                        }
                    }
                    else if( 'style' === combType ){
                        if( $('.wtai-product-tonestyles-container input[type="radio"]').length ){
                            $('.wtai-product-tonestyles-container input[type="radio"]').each(function(){
                                if( combID === $(this).val() ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');
                                    $(this).closest('label').tooltipster('enable');
                                }
                            });
                        }
                    }
                    else if( 'audience' === combType ){
                        if( $('.wtai-product-tonestyles-container .wtai-product-tones-wrap .wtai-product-audiences-wrap input[type="checkbox"]').length ){
                            $('.wtai-product-tonestyles-container .wtai-product-tones-wrap .wtai-product-audiences-wrap input[type="checkbox"]').each(function(){
                                if( combID === $(this).val() ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');
                                    $(this).closest('label').tooltipster('enable');
                                }
                            });
                        }
                    }
                });
            }
        });
    } 
    
    //showFreemiumBadge();
    function showFreemiumBadge(){
        var currentStep = $('.wtai-installation-main-wrap .wtai-card-wrapper.wtai-active').attr('data-step');

        if( isNaN( currentStep ) ){
            currentStep = 1;
        }

        currentStep = parseInt( currentStep );

        if( currentStep != 1 ){
            // Check if the user is eligible for free premium credits
            var wtai_nonce = $('#wtai-install-nonce').val();

            var ajaxdata  = {
                action: 'wtai_display_freemium_badge', 
                wtai_nonce: wtai_nonce
            };

            $.ajax({
                type: 'POST',
                url: WTAI_OBJ.ajaxUrl,
                dataType: 'JSON',
                data: ajaxdata,
                success: function(data) {
                    if( data.fremmium_badge_html != '' ){
                        $(data.fremmium_badge_html).insertAfter('.wtai-freemium-badge-placeholder-wrapper');
                    }
                }
            });
        }
    }

    setScreenOptionMaxValue();
    function setScreenOptionMaxValue(){
        if( $('#wtai_product_list_per_page').length > 0 ){
            $('#wtai_product_list_per_page').attr('max', 250);
        }
    }
});
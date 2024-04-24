/* jshint -W065 */
/* jshint -W117 */

jQuery(document).ready(function($){
    $('.card-wrapper').on('click', 'a.next', function(e){
        var event = $(this);
        var hasError = false;
        var var_step_data = {};
        if ( ! event.hasClass('disabled') ){
            var step = event.data('step');
            var seo_radio_list = '';
            event.addClass('disabled');
            if ( 2 === parseInt( step ) ){
                if ( $('.seo-button-radio-list:checked').length > 0 ){
                    seo_radio_list =  $('.seo-button-radio-list:checked').val();
                } else if ($('.seo-button-hidden-list').length > 0 ) {
                    seo_radio_list =  $('.seo-button-hidden-list').val();
                } else {
                    seo_radio_list = '';
                }
                var_step_data  = {
                    action: 'wtai_get_process_seo_step', 
                    step: step, 
                    seo_choice : seo_radio_list
                };
            } else if ( 3 === parseInt( step ) ) {
                var product_attr = [];
                $('.product-attr-container').find('.product-attr-cb').each( function(){
                    if ( $(this).is( ':checked' ) ) {
                        product_attr.push($(this).val());
                    }   
                }); 

                var tones = [];
                $('.product-tonestyles-container').find('.product-tones-cb').each( function(){
                    if ( $(this).is( ':checked' ) ) {
                        tones.push($(this).val());
                    }   
                });

                var scrolled = false;
                $('.product-tonestyles-container').find('.product-tones-cb').removeClass('warning');
                if( 0 === tones.length ){
                    $('.product-tonestyles-container').find('.product-tones-cb').addClass('warning');
                    hasError = true;

                    $('html, body').animate({
                        scrollTop: $('.step-3-wrapper').offset().top
                    }, 'fast');

                    scrolled = true;
                }

                $('.product-tonestyles-container').find('.product-styles-cb').removeClass('warning');
                if( 0 === $('.product-tonestyles-container').find('.product-styles-cb:checked').length ){
                    $('.product-tonestyles-container').find('.product-styles-cb').addClass('warning');

                    hasError = true;

                    if( ! scrolled ){
                        $('html, body').animate({
                            scrollTop: $('.step-3-wrapper').offset().top
                        }, 'fast');
                    }
                }

                var audiences = [];
                $('.product-audiences-wrap').find('.product-audiences-cb').each( function(){
                    if ( $(this).is( ':checked' ) ) {
                        audiences.push($(this).val());
                    }   
                }); 
                
                var_step_data  =  {
                    action: 'wtai_get_process_seo_step', 
                    step: step, 
                    select_text_tones          : tones.join(','),
                    select_text_audiences      : audiences.join(','),
                    select_product_attr        : product_attr.join(','),
                    select_text_styles         : $('.product-tonestyles-container').find('.product-styles-cb:checked').val(),
                    product_description_min    : $('#wtai_installation_product_description_min').val(),
                    product_description_max    : $('#wtai_installation_product_description_max').val(),
                    product_excerpt_min        : $('#wtai_installation_product_excerpt_min').val(),
                    product_excerpt_max        : $('#wtai_installation_product_excerpt_max').val()
                };
            } else {
                var_step_data  = {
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
            var_step_data['wtai_nonce'] = wtai_nonce;

            $.ajax({
                type: 'POST',
                url: WTAI_OBJ.ajax_url,
                data: var_step_data,
                success: function(data) {
                    var position = data.search('{');
                    if ( 0 === parseInt( position ) ){
                        data = $.parseJSON( data );
                    } else {
                        data = data.split('{');
                        data = $.parseJSON( '{'+data[1] );
                    }
                    
                    var status = data.status;
                    var res_step = '';

                    if ( status ){
                        if ( $( '.cart-install-wrapper' ).find('#message').length > 0  ){
                            $( '.cart-install-wrapper' ).find('#message').remove();
                        }
                        
                        res_step = parseInt( data.step );
                        if ( 5 === res_step ){
                            location.href =  WTAI_OBJ.admin_page_settings;
                        } else {
                            for (var ctr_step = 1; ctr_step < res_step; ctr_step++) {
                                $('.card-container-wrapper').find('.step-'+ctr_step+'-wrapper').removeClass('active');
                                $('.card-container-wrapper').find('.step-'+ctr_step+'-wrapper').addClass('completed');   
                            }
                            $('.card-container-wrapper').find('.step-'+res_step+'-wrapper').addClass('active');    
                        }
                    } else {
                        res_step = data.step;
                        res_message = data.message;
                        if ( $( '.cart-install-wrapper' ).find('#message').length > 0  ){
                            $( '.cart-install-wrapper' ).find('#message').remove();
                        }
                        $('<div id="message" class="error notice is-dismissible"><p>'+res_message+' </p></div>').insertAfter( $( '.cart-install-wrapper' ).find('.writetext-site-title') );
                        event.removeClass('disabled');

                        $('html, body').animate({ scrollTop: 0 }, 'fast');
                    }
                }
            });
        }
        e.preventDefault();
    });

    $('.seo-lists').on('click', '.seo-button-radio-list', function(){
        var button_label = $(this).attr('data-buttonlabel');
        $(this).closest('.content').find('.next > span').text(button_label);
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
    }

    set_disallowed_combinations();
    $(document).on('click', '.product-styles-wrap .product-item .product-cb, .product-tones-wrap .product-item .product-cb, .product-audiences-wrap .product-item .product-cb', function(){
        set_disallowed_combinations();
    });

    function set_disallowed_combinations(){
        //disable the tooltip first
        if($('.tooltip-generate-filter').hasClass('tooltipstered')) {
            $('.tooltip-generate-filter').each(function(){
                $(this).tooltipster('disable');
            });
        }

        var disallowed_combinations = WTAI_OBJ.disallowedCombinations;

        var checked_ids = [];

        //applies to tones and audiences
        if( $('.product-tonestyles-container input[type="checkbox"]').length ){
            $('.product-tonestyles-container input[type="checkbox"]').each(function(){
                if( $(this).is(':checked') && 'wtaCustom' !== $(this).val() ){
                    checked_ids.push( $(this).val() );
                }
            });
        }

        //applies to style
        if( $('.product-tonestyles-container input[type="radio"]').length ){
            $('.product-tonestyles-container input[type="radio"]').each(function(){
                if( $(this).is(':checked') && 'wtaCustom' !== $(this).val() ){
                    checked_ids.push( $(this).val() );
                }
            });
        }

        $('.product-tonestyles-container input[type="checkbox"]').closest('label').removeClass('disabled-label');
        $('.product-tonestyles-container input[type="checkbox"]').prop('disabled', false);

        $('.product-tonestyles-container input[type="radio"]').closest('label').removeClass('disabled-label');
        $('.product-tonestyles-container input[type="radio"]').prop('disabled', false);

        $.each(disallowed_combinations, function( index, combinationData ){
            var selectedCombinations = [];
            var disabledCombinations = [];
            var combinations = combinationData.combination;
            $.each(combinations, function( index2, combination ){
                var combID = combination.id;

                if ( checked_ids.indexOf(combID) !== -1 ) {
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
                        if( $('.product-tonestyles-container .product-tones-wrap input[type="checkbox"]').length ){
                            $('.product-tonestyles-container .product-tones-wrap input[type="checkbox"]').each(function(){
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
                        if( $('.product-tonestyles-container input[type="radio"]').length ){
                            $('.product-tonestyles-container input[type="radio"]').each(function(){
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
                        if( $('.product-tonestyles-container .product-tones-wrap .product-audiences-wrap input[type="checkbox"]').length ){
                            $('.product-tonestyles-container .product-tones-wrap .product-audiences-wrap input[type="checkbox"]').each(function(){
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

});
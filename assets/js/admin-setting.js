/* jshint -W065 */
/* jshint -W117 */

jQuery(document).ready(function($){   
    $(document).on('click', '.wta-settings-btn-save', function( e ){
        var hasError = false;

        if( $('.product-tones-wrap .product-item .product-cb:checked').length <= 0 ){
            $('.product-tones-wrap .product-item .product-cb').addClass('warning');

            hasError = true;
        }
        else{
            $('.product-tones-wrap .product-item .product-cb').removeClass('warning');
        }

        if( $('.product-styles-wrap .product-item .product-cb:checked').length <= 0 ){
            $('.product-styles-wrap .product-item .product-cb').addClass('warning');

            hasError = true;
        }
        else{
            $('.product-styles-wrap .product-item .product-cb').removeClass('warning');
        }

        if( hasError ){
            $('html, body').animate({ scrollTop: 0 }, 'fast');

            e.preventDefault();
        }
    });

    $(document).on('click', '.product-tones-wrap .product-item', function(){
        var checkedCount = $('.product-tones-wrap .product-item .product-cb:checked').length;
        if( checkedCount <= 0 ){
            $('.product-tones-wrap .product-item .product-cb').addClass('warning');
        }
        else{
            $('.product-tones-wrap .product-item .product-cb').removeClass('warning');
        }
    });


    $(document).on('click', '.product-styles-wrap .product-item', function(){
        var checkedCount = $('.product-styles-wrap .product-item .product-cb:checked').length;
        if( checkedCount <= 0 ){
            $('.product-styles-wrap .product-item .product-cb').addClass('warning');
        }
        else{
            $('.product-styles-wrap .product-item .product-cb').removeClass('warning');
        }
    });

    $(document).on('click', '.product-tones-wrap .label-select-all-wrap', function(){
        var $this = $(this);

        if( $this.find('.product-cb-all').is(':checked') ){
            $('.product-tones-wrap .product-item .product-cb').removeClass('warning');
        }
        else{
            $('.product-tones-wrap .product-item .product-cb').addClass('warning');
        }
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

                if ( -1 !== checked_ids.indexOf(combID) ) {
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

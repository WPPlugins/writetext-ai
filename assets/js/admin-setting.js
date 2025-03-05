/* jshint -W065 */
/* jshint -W117 */

jQuery(document).ready(function($){   
    $(document).on('click', '.wtai-settings-btn-save', function( e ){
        var hasError = false;

        if( $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb:checked').length <= 0 ){
            $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb').addClass('warning');

            hasError = true;
        }
        else{
            $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb').removeClass('warning');
        }

        if( $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb:checked').length <= 0 ){
            $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb').addClass('warning');

            hasError = true;
        }
        else{
            $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb').removeClass('warning');
        }

        if( $('.wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb:checked').length <= 0 ){
            $('.wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb').addClass('warning');

            hasError = true;
        }
        else{
            $('.wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb').removeClass('warning');
        }

        if( $('.wtai-ko-category-fields-wrap .wtai-category-text-field-option-cb:checked').length <= 0 ){
            $('.wtai-ko-category-fields-wrap .wtai-category-text-field-option-cb:not(:disabled)').addClass('warning');

            hasError = true;
        }
        else{
            $('.wtai-ko-category-fields-wrap .wtai-category-text-field-option-cb:not(:disabled)').removeClass('warning');
        }

        if( hasError ){
            e.preventDefault();
        } else {
            $('.wtai-save-update-level-trigger-btn').prop('disabled', true);
        }
    });

    $(document).on('click', '.wtai-product-tones-wrap .wtai-product-item', function(){
        var checkedCount = $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb:checked').length;
        if( checkedCount <= 0 ){
            $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb').addClass('warning');
        }
        else{
            $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb').removeClass('warning');
        }
    });


    $(document).on('click', '.wtai-product-styles-wrap .wtai-product-item', function(){
        var checkedCount = $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb:checked').length;
        if( checkedCount <= 0 ){
            $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb').addClass('warning');
        }
        else{
            $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb').removeClass('warning');
        }
    });

    $(document).on('click', '.wtai-product-tones-wrap .wtai-label-select-all-wrap', function(){
        var $this = $(this);

        if( $this.find('.wtai-product-cb-all').is(':checked') ){
            $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb').removeClass('warning');
        }
        else{
            $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb').addClass('warning');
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
    $(document).on('click', '.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb, .wtai-product-tones-wrap .wtai-product-item .wtai-product-cb, .wtai-product-audiences-wrap .wtai-product-item .wtai-product-cb', function(){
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
        if( $('.wtai-product-tonestyles-container input[type="checkbox"]').length ){
            $('.wtai-product-tonestyles-container input[type="checkbox"]').each(function(){
                if( $(this).is(':checked') && 'wtaCustom' !== $(this).val() ){
                    checked_ids.push( $(this).val() );
                }
            });
        }

        //applies to style
        if( $('.wtai-product-tonestyles-container input[type="radio"]').length ){
            $('.wtai-product-tonestyles-container input[type="radio"]').each(function(){
                if( $(this).is(':checked') && 'wtaCustom' !== $(this).val() ){
                    checked_ids.push( $(this).val() );
                }
            });
        }

        $('.wtai-product-tonestyles-container input[type="checkbox"]').closest('label').removeClass('disabled-label');
        $('.wtai-product-tonestyles-container input[type="checkbox"]').prop('disabled', false);

        $('.wtai-product-tonestyles-container input[type="radio"]').closest('label').removeClass('disabled-label');
        $('.wtai-product-tonestyles-container input[type="radio"]').prop('disabled', false);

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

    /*Tooltiptext*/
    $(document).on('click', '.wtai-tooltip', function(){
        $('.wtai-tooltip').not(this).removeClass('hover');
        $(this).toggleClass('hover');
    });

    $(document).on('mouseup', function(e){     
        var tooltip = $('.wtai-tooltip');
        if ( !tooltip.is(e.target) && tooltip.has(e.target).length === 0 ) {
            $('.wtai-tooltip').removeClass('hover');
        }
    });

    handleTBCTable();
    $(window).on('scroll', function () {
        $('.wtai-table-of-contents-list-item').removeClass('wtai-active');
        
        handleTBCTable();
    });

    function handleTBCTable(){
        if( $('.wtai-tbc-content').length ){
            $('.wtai-table-of-contents-list-item').removeClass('wtai-active');
            //$('.wtai-table-of-contents-list-item a').addClass('wtai-no-hover');

            var hasActive = false;
            $('.wtai-tbc-content').each(function () {
                var target = $(this);
                var navLink = $(this).attr('data-nav-link');
                
                //console.log('item ' + target.attr('class') + ' >> ', isTBCElementInViewport( target ) );

                var visible_part = 1; //100%
                if( navLink == 'wtai-tbc-keyword-optimization' ){
                    visible_part = 0.4;
                }

                if ( isTBCElementInViewport( target, visible_part ) && ! hasActive ) {
                    $('.wtai-table-of-contents-list-item-' + navLink).addClass('wtai-active');
                    hasActive = true;
                } else {
                    $('.wtai-table-of-contents-list-item-' + navLink).removeClass('wtai-active');
                }

                // Optional: remove the class after a delay so hover can be re-enabled
                setTimeout(function() {
                    //$('.wtai-table-of-contents-list-item a').removeClass('wtai-no-hover');
                }, 500);
            });      
        }
    }

    function isTBCElementInViewport( el, percentVisible = 1) {
        var rect = el[0].getBoundingClientRect();
        var windowHeight = window.innerHeight || document.documentElement.clientHeight;
        var windowWidth = window.innerWidth || document.documentElement.clientWidth;

        if( $('#wpadminbar').length ){
            windowHeight = windowHeight - $('#wpadminbar').height();
        }

        if( $('.wtai-footer-wrap').length ){
            windowHeight = windowHeight - $('.wtai-footer-wrap').height();
        }
        //console.log('percentVisible: ' + percentVisible);

        var visibleHeight = Math.min(rect.bottom, windowHeight) - Math.max(rect.top, 0);
        var visibleWidth = Math.min(rect.right, windowWidth) - Math.max(rect.left, 0);

        var elementHeight = rect.bottom - rect.top;
        var elementWidth = rect.right - rect.left;

        var visibleArea = (visibleHeight > 0 ? visibleHeight : 0) * (visibleWidth > 0 ? visibleWidth : 0);
        var elementArea = elementHeight * elementWidth;

        //console.log('visible area: ' + ( visibleArea / elementArea ));

        return (visibleArea / elementArea) >= percentVisible;
    }

    $('.wtai-table-of-contents-list-item a').on('click', function() {
        var parent = $(this).closest('.wtai-table-of-contents-list-item');
        var elem = parent.attr('data-id');
        parent.addClass('wtai-active').siblings().removeClass('wtai-active');

        var offset_allowance = 160;
        if( $('.wtai-global-settings-header-wrap #wtai-popup-blocker-notice').length ){
            offset_allowance = 260;
        }

        $('.' + elem + '-content').addClass('wtai-table-content-highlight');

        $('html, body').animate({
            scrollTop: $('.' + elem + '-content').offset().top - offset_allowance
        }, 1000, function() {
            // Remove 'highlight' class after animation completes
            $('.' + elem + '-content').removeClass('wtai-table-content-highlight');
        });
    });

    $('form#wtai-form-settings input').on('keypress', function(event) {
        if (event.which === 13) { // 13 is the Enter key
            event.preventDefault(); // Stop form submission
        }
    });

    $(document).on('change', '.wtai-ko-trigger-action-level-wrap .wtai-trigger-action-option-cb', function(){
        if( $(this).closest('.wtai-tab-content').length ){
            var level_key = $(this).closest('.wtai-tab-content').attr('data-id');
            updateSelectedLevelTriggerAction( level_key );
        }
    });

    $(document).on('click', '.wtai-ko-trigger-action-level-wrap .wtai-trigger-action-rank-position-input, .wtai-ko-trigger-action-level-wrap .wtai-trigger-action-days-input', function(){
        if( $(this).closest('.wtai-tab-content').length ){
            var level_key = $(this).closest('.wtai-tab-content').attr('data-id');
            var input_wrap = $(this).closest('.wtai-keyword-option-item-wrap');

            if( input_wrap.find('input[type="radio"]').length ){
                input_wrap.find('input[type="radio"]').prop('checked', true);
            }
        }
    });

    $(document).on('change', '.wtai-ko-trigger-action-level-wrap .wtai-trigger-action-rank-position-input, .wtai-ko-trigger-action-level-wrap .wtai-trigger-action-days-input', function(){
        if( $(this).closest('.wtai-tab-content').length ){
            var level_key = $(this).closest('.wtai-tab-content').attr('data-id');
            var input_wrap = $(this).closest('.wtai-keyword-option-item-wrap');

            if( input_wrap.find('input[type="radio"]').is(':checked') == true ){
                updateSelectedLevelTriggerAction( level_key );
            }
        }
    });

    function updateSelectedLevelTriggerAction( level_key ){
        if( $('.wtai-ko-trigger-action-level-wrap .wtai-tab-content-' + level_key ).length ){
            var parent_wrap = $('.wtai-ko-trigger-action-level-wrap .wtai-tab-content-' + level_key );

            var trigger_action = parent_wrap.find('.wtai-trigger-action-option-cb:checked').val();
            var mini_label = parent_wrap.find('.wtai-trigger-action-option-cb:checked').attr('data-mini-label');
            var original_text = $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').attr( 'data-original-text' );

            //console.log('selected trigger_action', trigger_action);

            if( trigger_action == 'none' ){
                $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );

            } else if( trigger_action == 'days' ){
                var selected_day = parent_wrap.find('.wtai-trigger-action-days-input').val();
                mini_label = mini_label.replace('%s', selected_day);

                $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );

            } else if( trigger_action == 'ranking_position' ){
                var ranking_position = parent_wrap.find('.wtai-trigger-action-rank-position-input').val();
                mini_label = mini_label.replace('%s', ranking_position);

                $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );
            }

            if( original_text != mini_label ){
                $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').addClass('wtai-text-changed');
            } else {
                $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').removeClass('wtai-text-changed');
            }
        }
    }

    displaySelectedTriggerActions();
    function displaySelectedTriggerActions(){
        if( $('.wtai-ko-trigger-action-level-wrap .wtai-tab-content' ).length ){
            $('.wtai-ko-trigger-action-level-wrap .wtai-tab-content' ).each(function(){
                var level_key = $(this).attr('data-id');

                var trigger_action = $(this).find('.wtai-trigger-action-option-cb:checked').val();
                var mini_label = $(this).find('.wtai-trigger-action-option-cb:checked').attr('data-mini-label');

                //console.log('selected trigger_action', trigger_action);

                if( trigger_action == 'none' ){
                    $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );
                    $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').attr( 'data-original-text', mini_label );

                } else if( trigger_action == 'days' ){
                    var selected_day = $(this).find('.wtai-trigger-action-days-input').val();
                    mini_label = mini_label.replace('%s', selected_day);

                    $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );
                    $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').attr( 'data-original-text', mini_label );

                } else if( trigger_action == 'ranking_position' ){
                    var ranking_position = $(this).find('.wtai-trigger-action-rank-position-input').val();
                    mini_label = mini_label.replace('%s', ranking_position);

                    $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );
                    $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').attr( 'data-original-text', mini_label );
                }
            });
        }
    }

    $(document).on('click', '.wtai-save-update-level-trigger-btn', function(){
        var button = $(this);

        button.prop('disabled', true);
        button.addClass('wtai-saving-ongoing');

        $('.wtai-settings-btn-save').prop('disabled', true);

        var automatic_action = $('.wtai-automatic-text-optimization-option-cb:checked').val();

        var productFields = [];
        $('.wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb:checked').each(function(){
            productFields.push( $(this).val() );
        });

        var categoryFields = [];
        $('.wtai-ko-category-fields-wrap .wtai-category-text-field-option-cb:checked').each(function(){
            categoryFields.push( $(this).val() );
        });

        var triggers = [];

        // Build the trigger action loader.
        $('.wtai-ko-trigger-action-level-wrap .wtai-tab-content' ).each(function(){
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

            triggers.push({
                level: level_key,
                option: trigger_action,
                value: trigger_action_value,
                action: automatic_action,
                ranking_position: ranking_position,
                days: days,
                productFields: productFields.join(','),
                categoryFields: categoryFields.join(',')
            });
        });

        var wtai_nonce = $('#wtai_settings_wpnonce').val();

        if( $('.wtai-settings-triggers-error-message').length ){
            $('.wtai-settings-triggers-error-message').remove();
        }

        $('.wtai-tab-content-loader').show();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_save_and_update_triggers',
                wtai_nonce: wtai_nonce,
                triggers: triggers,
            },
            success: function( response ) {
                $('.wtai-tab-content-loader').hide();

                button.prop('disabled', false);
                button.removeClass('wtai-saving-ongoing');
                
                $('.wtai-settings-btn-save').prop('disabled', false);

                if( response.error == '1' ){
                    $('.wtai-tab-footer-inner-wrapper').append( '<div class="wtai-settings-triggers-error-message">' + response.message + '</div>' );
                }

                $(document).trigger('wtai-initialize-settings-defaults'); // Set the default values.
            }
        });      
    });
});

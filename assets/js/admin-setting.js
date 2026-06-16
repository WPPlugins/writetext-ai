/* jshint -W065 */
/* jshint -W117 */

jQuery(document).ready(function($){   
    // debounce function
    function wtaiDebounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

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

        //console.log('screenWidth: ', screenWidth);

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
    $(window).on('resize.wtai', function () {
        // Remove existing classes first
        $('body').removeClass('wtai-iPad');
        $('body').removeClass('wtai-tablet');
        $('body').removeClass('wtai-mobile');
        // Call the function to add the appropriate class based on the new width
        addBodyClass();
    });

    $(document).on('click.wtai', '.wtai-settings-btn-save', function( e ){
        var hasError = false;

        if( $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb:checked').length <= 0 ){
            if( $('.wtai-custom-tone-cb').is(':checked') ){
                if( $('.wtai-custom-tone-text').val().trim() == '' ){
                    $('.wtai-custom-tone-text').addClass('warning');

                    hasError = true;
                } else {
                    $('.wtai-custom-tone-text').removeClass('warning');
                }

                $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb').removeClass('warning');
            } else {
                $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb').addClass('warning');

                hasError = true;
            }            
        }
        else{
            $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb').removeClass('warning');
            $('.wtai-custom-tone-text').removeClass('warning');
        }

        if( $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb:checked').length <= 0 ){
            if( $('.wtai-custom-style-cb').is(':checked') ){
                if( $('.wtai-custom-style-text').val().trim() == '' ){
                    $('.wtai-custom-style-text').addClass('warning');

                    hasError = true;
                } else {
                    $('.wtai-custom-style-text').removeClass('warning');
                }

                $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb').removeClass('warning');
            } else {
                $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb').addClass('warning');

                hasError = true;
            }
        }
        else{
            $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb').removeClass('warning');
            $('.wtai-custom-style-text').removeClass('warning');
        }

        if( $('.wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb:not(:disabled):checked').length <= 0 ){
            $('.wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb:not(:disabled)').addClass('warning');

            hasError = true;
        }
        else{
            $('.wtai-ko-product-fields-wrap .wtai-product-text-field-option-cb:not(:disabled)').removeClass('warning');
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

    $(document).on('click.wtai', '.wtai-product-tones-wrap .wtai-product-item', function(){
        var checkedCount = $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb:checked').length;

        if( $('.wtai-custom-tone-cb').is(':checked') ){
            checkedCount++;
        }

        if( checkedCount <= 0 ){
            $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb').addClass('warning');
        }
        else{
            $('.wtai-product-tones-wrap .wtai-product-item .wtai-product-cb').removeClass('warning');
        }
    });

    $(document).on('click.wtai', '.wtai-product-styles-wrap .wtai-product-item', function(){
        var checkedCount = $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb:checked').length;

        if( $('.wtai-custom-style-cb').is(':checked') ){
            checkedCount++;
        }

        if( checkedCount <= 0 ){
            $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb').addClass('warning');
        }
        else{
            $('.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb').removeClass('warning');
        }
    });

    $(document).on('click.wtai', '.wtai-product-tones-wrap .wtai-label-select-all-wrap', function(){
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
            if( $(this).hasClass('tooltipstered') ){
                $(this).tooltipster('destroy');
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
    $(document).on('click.wtai', '.wtai-product-styles-wrap .wtai-product-item .wtai-product-cb, .wtai-product-tones-wrap .wtai-product-item .wtai-product-cb, .wtai-product-audiences-wrap .wtai-product-item .wtai-product-cb', function(){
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
    $(document).on('click.wtai', '.wtai-tooltip', function(){
        $('.wtai-tooltip').not(this).removeClass('hover');
        $(this).toggleClass('hover');
    });

    $(document).on('mouseup.wtai', function(e){     
        var tooltip = $('.wtai-tooltip');
        if ( !tooltip.is(e.target) && tooltip.has(e.target).length === 0 ) {
            $('.wtai-tooltip').removeClass('hover');
        }
    });

    handleTBCTable();
    $(window).on('scroll.wtai', wtaiDebounce( function () {
        $('.wtai-table-of-contents-list-item').removeClass('wtai-active');
        
        handleTBCTable();
    }, 100));

    function handleTBCTable(){
        if( $('.wtai-tbc-content').length ){
            $('.wtai-table-of-contents-list-item').removeClass('wtai-active');
            //$('.wtai-table-of-contents-list-item a').addClass('wtai-no-hover');

            var hasActive = false;
            var navLink = null;
            $('.wtai-tbc-content').each(function () {
                var target = $(this);
                navLink = $(this).attr('data-nav-link');                

                var visible_part = 1; //100%
                if( navLink == 'wtai-tbc-product-attributes' || navLink == 'wtai-tbc-desc-length' ){
                    visible_part = 0.8;
                }
                if( navLink == 'wtai-tbc-keyword-optimization' || navLink == 'wtai-tbc-auto-transfer-time' ){
                    visible_part = 0.4;
                }

                //console.log('item ' + target.attr('class') + ' >> ', isTBCElementInViewport( target, visible_part ) );

                if ( isTBCElementInViewport( target, visible_part ) && ! hasActive ) {
                    $('.wtai-table-of-contents-list-item-' + navLink).addClass('wtai-active');
                    hasActive = true;
                } else {
                    $('.wtai-table-of-contents-list-item-' + navLink).removeClass('wtai-active');
                }
            });    
            
            // If scrolled at the bottom, add the class to the last item.
            if( ! hasActive && navLink && $(window).scrollTop() + $(window).height() >= $(document).height() ){
                $('.wtai-table-of-contents-list-item-' + navLink).addClass('wtai-active');
            }
        }
    }

    function isTBCElementInViewport( el, percentVisible = 1) {
        var rect = el[0].getBoundingClientRect();
        var windowHeight = window.innerHeight || document.documentElement.clientHeight;

        // Get the total height of sticky elements at the top
        var topOffset = 0;
        if ($('#wpadminbar').length) {
            topOffset += $('#wpadminbar').height();
        }
        if ($('.wtai-global-settings-header-wrap').length) {
            topOffset += $('.wtai-global-settings-header-wrap').height();
        }

        // Adjust the effective window height by subtracting sticky header and footer
        var effectiveWindowHeight = windowHeight;
        if ($('.wtai-footer-wrap').length) {
            effectiveWindowHeight -= $('.wtai-footer-wrap').height();
        }
        effectiveWindowHeight -= topOffset;

        // Calculate the visible portion of the element
        var elementTop = rect.top - topOffset; // Adjust for sticky header
        var elementBottom = rect.bottom - topOffset;
        
        // Calculate visible height considering the effective viewport
        var visibleHeight = Math.min(elementBottom, effectiveWindowHeight) - Math.max(elementTop, 0);
        var elementHeight = rect.height;

        // Calculate visible width
        var visibleWidth = Math.min(rect.right, window.innerWidth) - Math.max(rect.left, 0);
        var elementWidth = rect.width;

        // Calculate visible area ratio
        var visibleArea = (visibleHeight > 0 ? visibleHeight : 0) * (visibleWidth > 0 ? visibleWidth : 0);
        var elementArea = elementHeight * elementWidth;

        // Return true if the visible ratio meets or exceeds the required percentage
        return (visibleArea / elementArea) >= percentVisible;
    }

    $(document).on('click.wtai', '.wtai-table-of-contents-list-item a', function() {
        var parent = $(this).closest('.wtai-table-of-contents-list-item');
        var elem = parent.attr('data-id');
        parent.addClass('wtai-active').siblings().removeClass('wtai-active');

        var offset_allowance = $('.wtai-global-settings-header-wrap').outerHeight() + 30;
        var left_top = offset_allowance;

        /*var offset_allowance = 160;
        if( $('.wtai-global-settings-header-wrap #wtai-popup-blocker-notice').length ){
            offset_allowance = 260;
        }
        if( $('.wtai-global-settings-header-wrap .wtai-send-review-notice').length ){
            offset_allowance = 215;
        }*/

        //console.log('elem', elem);

        //console.log('offset_allowance', offset_allowance);

        $('.wtai-global-settings-content-wrap').removeClass('wtai-last-item-selected');
        if( elem == 'wtai-tbc-auto-transfer-time' ){
            $('.wtai-global-settings-content-wrap').addClass('wtai-last-item-selected');
        }

        if( elem == 'wtai-tbc-product-attributes' ){
            // scroll .wtai-cart-install-wrapper .wtai-product-attr-container .wtai-product-attr-wrap to the top
            $('.wtai-cart-install-wrapper .wtai-product-attr-container .wtai-product-attr-wrap').scrollTop(0);
        }

        $('.' + elem + '-content').addClass('wtai-table-content-highlight');

        $('.wtai-global-settings-content-wrap .wtai-global-settings-content-left-wrap').css('top', left_top + 'px');

        $('html, body').animate({
            scrollTop: $('.' + elem + '-content').offset().top - offset_allowance
        }, 1000, function() {
            // Remove 'highlight' class after animation completes
            $('.' + elem + '-content').removeClass('wtai-table-content-highlight');
        });
    });

    $(document).on('keypress.wtai', 'form#wtai-form-settings input', function(event) {
        if (event.which === 13) { // 13 is the Enter key
            event.preventDefault(); // Stop form submission
        }
    });

    $(document).on('change.wtai', '.wtai-ko-trigger-action-level-wrap .wtai-trigger-action-option-cb', function(){
        if( $(this).closest('.wtai-tab-content').length ){
            var level_key = $(this).closest('.wtai-tab-content').attr('data-id');
            updateSelectedLevelTriggerAction( level_key );
        }
    });

    $(document).on('click.wtai', '.wtai-ko-trigger-action-level-wrap .wtai-trigger-action-rank-position-input, .wtai-ko-trigger-action-level-wrap .wtai-trigger-action-days-input', function(){
        if( $(this).closest('.wtai-tab-content').length ){
            var level_key = $(this).closest('.wtai-tab-content').attr('data-id');
            var input_wrap = $(this).closest('.wtai-keyword-option-item-wrap');

            if( input_wrap.find('input[type="radio"]').length ){
                input_wrap.find('input[type="radio"]').prop('checked', true);
            }
        }
    });

    $(document).on('change.wtai', '.wtai-ko-trigger-action-level-wrap .wtai-trigger-action-rank-position-input, .wtai-ko-trigger-action-level-wrap .wtai-trigger-action-days-input', function(){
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

                $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-item-' + level_key + ' .wtai-tab-link-item-sub-txt').text( mini_label );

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

    $(document).on('click.wtai', '.wtai-save-update-level-trigger-btn', function(){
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

    // Adjust the offset allowance based on the notice message.
    adjustOffsetAllowance();
    function adjustOffsetAllowance(){
        var screenWidth = $(window).width();
        
        if( $('.wtai-global-settings-header-wrap').length <= 0 ){
            return;
        }

        var header_height = $('.wtai-global-settings-header-wrap').outerHeight();

        //console.log('header_height', header_height);

        if (screenWidth >= 1200) {
            $('.wtai-global-settings-content-wrap').css('padding-top', header_height + 'px');
        } else {
            $('.wtai-global-settings-content-wrap').css('padding-top', 0);
        }

        handleTBCTable();
    }

    $(window).on('resize.wtai', wtaiDebounce( function(){
        adjustOffsetAllowance();
    }, 100));

    $(document).on('keydown.wtai keyup.wtai change.wtai', '.wtai-char-count-parent-wrap .wtai-max-length-field', function () {
        var xval = $(this).val();
        var charLength = xval.length;

        $(this).closest('.wtai-char-count-parent-wrap').find('.wtai-char-count-wrap .wtai-char-count').html(charLength);
    });

    $(document).on('keyup.wtai', '.wtai-custom-tone-text, .wtai-custom-style-text', function(){
        var xval = $(this).val();
        var dataType = $(this).attr('data-type');
        var count = 0;
        var custom_tone_text = $(this).closest('.wtai-product-tonestyles-container').find('input#wtai-custom-tone-text').val();
        if( dataType == 'custom-tone' && custom_tone_text != '' ) {
            count = 1;
        } else {
            count = $(this).closest('.wtai-product-tonestyles-container').find('input[type="radio"]:checked').length;
        }

        if( $(this).closest('.wtai-product-tonestyles-container').hasClass( 'wtai-tone-and-style-form-wrapper' ) ){
            count += $(this).closest('.wtai-product-tonestyles-container').find('input[type="radio"]:checked').length;
        }

        if( xval.trim() != '' ){
            if( dataType == 'tone' ){
                $(this).closest('.wtai-product-wrap').find('.wtai-product-cb').prop('checked', false);
                $(this).closest('label').find('.wtai-custom-tone-cb').prop('checked', true);
                $(this).closest('.wtai-product-tonestyles-container').find('.wtai-button-label').removeClass('warning'); 
                $(this).closest('.wtai-product-tonestyles-container').find('.wtai-product-cb-all').prop('checked', false); 
                $('.wtai-product-tones-cb').removeClass('warning');
                $('.wtai-custom-tone-cb').removeClass('warning');
                $(this).closest('.wtai-product-tonestyles-container').find('.wtai-button-num').text(count);
            }
            if( dataType == 'style' ){
                $(this).closest('.wtai-product-wrap').find('.wtai-product-cb').prop('checked', false);
                $(this).closest('.wtai-product-wrap').find('.wtai-custom-style-ref-prod').prop('checked', false);
                $(this).closest('.wtai-product-wrap').find('.wtai-custom-style-ref-prod-sel').val('');
                $(this).closest('label').find('.wtai-custom-style-cb').prop('checked', true);
                $('.wtai-product-styles-cb').removeClass('warning');
            }
        } else {
            if( dataType == 'tone' ){
                if ( $('.wtai-wp-filter .wtai-product-tones-wrap').find('.wtai-product-cb:checked').length <= 0 ){
                    $(this).closest('.wtai-product-tonestyles-container').find('.wtai-button-label').addClass('warning'); 
                    $(this).closest('.wtai-product-tonestyles-container').find('.wtai-button-num').text('0');
                } else {
                    $(this).closest('.wtai-product-wrap').find('.wtai-product-cb').prop('checked', false);
                }
            }
        }
    });

    $(document).on('blur.wtai', '.wtai-custom-tone-text, .wtai-custom-style-text', function(){
        if( $(this).val().trim() == '' ){
            $(this).addClass('warning');
        } else {
            $(this).removeClass('warning'); 
        }

        set_disallowed_combinations();
    });

    $(document).on('click.wtai', '.wtai-product-tonestyles-container input[type="checkbox"]', function() {
        var cb = $(this);
        var selected = cb.closest('.product_not_all_trigger').find('input[type="checkbox"]:checked').length;
        
        if( cb.hasClass('wtai-highlight-incorrect-pronouns-cb') ){
            return;
        }

        var dataType = $(this).attr('data-type');

        if ( typeof dataType === 'undefined' || dataType === '' || dataType != 'custom-tone' ) {
            if( $(this).closest('.wtai-product-wrap').find('input.wtai-custom-tone-cb').is(':disabled') == false ){
                $(this).closest('.wtai-product-wrap').find('input.wtai-custom-tone-cb').prop('checked', false);
                $(this).closest('.wtai-product-wrap').find('.wtai-custom-tone-text').val('');
                $(this).closest('.wtai-product-wrap').find('.wtai-char-count-wrap .wtai-char-count').text('0');
            }
        }

        var count = 0;
        if( dataType == 'custom-tone' ) {
            count = 1;
        } else {
            count = $(this).closest('.wtai-product-wrap').find('input[type="checkbox"]:checked').length;
            $('.wtai-custom-tone-text').removeClass('warning');
        }

        if( $(this).closest('.wtai-product-wrap').hasClass( 'wtai-tone-and-style-form-wrapper' ) ){
            count += $(this).closest('.wtai-product-wrap').find('input[type="radio"]:checked').length;
        }

        $(this).closest('.wtai-product-wrap').find('.wtai-button-num').text(count); 
        
        if( selected > 0 ) {
            cb.closest('.product_not_all_trigger').find('input[type="checkbox"]').removeClass('warning'); 
            $(this).closest('.wtai-product-wrap').find('.wtai-button-label').removeClass('warning'); 
        } else {
            if( $(this).hasClass('wtai-product-audiences-cb') ){
                //do not check required if audience
            }
            else{
                cb.closest('.product_not_all_trigger').find('input[type="checkbox"]').addClass('warning'); 
                $(this).closest('.wtai-product-wrap').find('.wtai-button-label').addClass('warning'); 
            }
        }

        set_disallowed_combinations();
    });

    $(document).on('change.wtai', '.wtai-product-tonestyles-container input[type="radio"]', function() {
        var dataType = $(this).attr('data-type');

        //console.log('dataType: ', dataType);

        if ( typeof dataType === 'undefined' || dataType === '' || ( dataType != 'custom-style' && dataType != 'custom-style-refprod' ) ) {
            $(this).closest('.wtai-product-wrap').find('input.wtai-custom-style-cb').prop('checked', false);
            $(this).closest('.wtai-product-wrap').find('.wtai-custom-style-text').val('');
            $(this).closest('.wtai-product-wrap').find('.wtai-custom-style-text').removeClass('warning');
            $(this).closest('.wtai-product-wrap').find('.wtai-char-count').text('0');

            $(this).closest('.wtai-product-wrap').find('.selectize-input').removeClass('warning');
            
        } else if ( dataType == 'custom-style' ) {
            $(this).closest('.wtai-product-wrap').find('.wtai-product-cb').prop('checked', false);
            $(this).closest('.wtai-product-wrap').find('.selectize-input').removeClass('warning');
            
        } else if ( dataType == 'custom-style-refprod' ) {
            $(this).closest('.wtai-product-wrap').find('.wtai-product-cb').prop('checked', false);
            $(this).closest('.wtai-product-wrap').find('input.wtai-custom-style-cb').prop('checked', false);
            $(this).closest('.wtai-product-wrap').find('.wtai-custom-style-text').val('');
            $(this).closest('.wtai-product-wrap').find('.wtai-custom-style-text').removeClass('warning');
        }

        set_disallowed_combinations();
    });

    $(document).on('click.wtai', '.wtai-custom-tone-cb', function(){
        if ( $(this).is(':checked') ){
            $(this).closest('.wtai-product-wrap').find('.wtai-product-cb').prop('checked', false);
        }         
    });

    $(document).on('click.wtai', '.wtai-custom-tone-cb, .wtai-custom-style-cb', function(){
        set_disallowed_combinations();
    });

    // Add a cleanup function
    function destroyWTAI() {
        $(document).off('.wtai'); // Remove all namespaced events
        $(window).off('.wtai');

        // Add checking if tooltip is loaded.
        if( $('.tooltip-generate-filter').hasClass('tooltipstered') ){
            $('.tooltip-generate-filter').tooltipster('destroy');
        }
    }

    $(window).on('beforeunload', destroyWTAI);    
});

/* jshint -W065 */
/* jshint -W117 */

console.log('%cWriteText.ai', 
    'color: #006fdd; font-size: 28px; font-weight: bold;', 
);

console.log('%cAI Power. Human voice.', 
    'color: #059669; font-size: 12px;'
);

console.log('WriteText.ai - Version: [4.5.1] - 2026-06-16 - 1');

jQuery( document ).ready( function( $ ){
    console.log('Keyword Optimization ENV: ', WTAI_COMMON_OBJ.koEnv);
    console.log('Keyword Optimization Forced Failed: ', WTAI_COMMON_OBJ.koEnvForceFailed);

    var wtaiSetTimeoutArray = [];
    var wtaiNoTemplateGuid = '00000000-0000-0000-0000-000000000000';

    window.wtaiNormalizeTemplateTypeKey = function( fieldType, recordType ) {
        if ( recordType === 'category' && fieldType === 'page_title' ) {
            return 'category_page_title';
        }

        return fieldType;
    };

    window.wtaiIsNoTemplateId = function( templateId ) {
        if ( templateId === null || typeof templateId === 'undefined' ) {
            return true;
        }

        templateId = String( templateId ).trim();

        return templateId === '' || templateId === '0' || templateId === wtaiNoTemplateGuid;
    };

    window.wtaiGetPreferredTemplateSelectionValue = function( $select, preferredTemplateIds ) {
        var fallbackValue = '0';
        var optionValues = {};
        var preferredIds = Array.isArray( preferredTemplateIds ) ? preferredTemplateIds : [ preferredTemplateIds ];

        if ( ! $select || ! $select.length ) {
            return fallbackValue;
        }

        $select.find( 'option' ).each( function() {
            optionValues[ String( $( this ).val() ) ] = true;
        } );

        for ( var i = 0; i < preferredIds.length; i++ ) {
            var preferredId = preferredIds[i];

            if ( preferredId === null || typeof preferredId === 'undefined' ) {
                continue;
            }

            preferredId = String( preferredId );

            if ( preferredId.length && ! window.wtaiIsNoTemplateId( preferredId ) && optionValues[ preferredId ] ) {
                return preferredId;
            }
        }

        if ( optionValues[ fallbackValue ] ) {
            return fallbackValue;
        }

        return String( $select.find( 'option:first' ).val() || fallbackValue );
    };

    window.wtaiApplyTemplateSelectionValue = function( $select, preferredTemplateIds ) {
        var selectedValue = window.wtaiGetPreferredTemplateSelectionValue( $select, preferredTemplateIds );

        if ( $select && $select.length ) {
            $select.val( selectedValue );
        }

        return selectedValue;
    };

    window.wtaiApplyBulkTemplateDefaults = function( defaultTemplateIds, $scope, recordType ) {
        var templateDefaults = defaultTemplateIds || {};
        var $targetScope = $scope && $scope.length ? $scope : $( document );

        $targetScope.find( '.wtai-field-template-selection-bulk' ).each( function() {
            var $select = $( this );
            var fieldType = $select.attr( 'data-type' );
            var templateKey = window.wtaiNormalizeTemplateTypeKey( fieldType, recordType );
            var defaultTemplateId = templateDefaults[ templateKey ] || '';

            $select.attr( 'data-default-template-id', defaultTemplateId );
            window.wtaiApplyTemplateSelectionValue( $select, [ defaultTemplateId ] );
        } );
    };
  
    /*Prevent 0 and Negative values. Min should not equal or more thanks Max, Max should not less than or equal to min*/

    $( document ).on( 'keydown.wtai', '.wtai-specs-input.wtai-min-text, .wtai-specs-input.wtai-max-text', function( e ) {
        // Check if the pressed key is not a number (0-9)
        if (e.which === 190 || e.which === 110) {
            e.preventDefault(); // Prevent non-numeric characters from being entered
        }
    });

    $(document).on('input.wtai', '.wtai-specs-input', function() {
        var $this = $(this);
        var inputValue = $this.val();

        // Regular expression to match exponential notation (e.g., 11e2, 3.5e-4)
        var exponentialPattern = /e/i;

        // Check if input matches exponential notation
        if (exponentialPattern.test(inputValue)) {
            var minvalue = parseInt( $(this).attr('data-mintext') );

            if( isNaN( minvalue ) ){
      
      
                minvalue = 1;
            }

            if ( $(this).hasClass('wtai-max-text') && $(this).closest('.wtai-button-text-length').find('.wtai-min-text').length > 0 ) {
                var minInput = parseInt( $(this).closest('.wtai-button-text-length').find('.wtai-min-text').val() );
                
                minvalue = minInput + 1;
            }

            // Remove the last input character if it matches the pattern
            $this.val(minvalue);
        }
    });

    $(document).on('blur.wtai','.wtai-specs-input', function() {
        var value = parseInt( $(this).val() );

        var minvalue = parseInt( $(this).closest('.wtai-input-group').find('input').attr('data-mintext') );
        var maxvalue = parseInt( $(this).closest('.wtai-input-group').find('input').attr('data-maxtext') );

        var maxInput = parseInt( $(this).closest('.wtai-button-text-length').find('.wtai-max-text').val() );
        var minInput = parseInt( $(this).closest('.wtai-button-text-length').find('.wtai-min-text').val() );
        
        if( isNaN( maxInput ) ){
            maxInput = 0;
        }

        if( isNaN( minInput ) ){
            minInput = 0;
        }

        if( isNaN( value ) ){
            value = 0;
        }

        var adjustedValue = 0;

        if ( $(this).val().indexOf('-') !== -1 ) {
            if ($(this).hasClass('wtai-min-text')) {
                if ( value >= minvalue ) {
                    if( value > maxInput || value === maxInput) {
                        adjustedValue = maxInput - 1;
                        $(this).val(adjustedValue);
                    }
                } else {
                    $(this).val(minvalue);
                }
            } else if ($(this).hasClass('wtai-max-text')) {
                if( value > maxvalue ) {
                    $(this).val(maxvalue);
                } else {
                    if( value <= minInput ){
                        adjustedValue = minInput + 1;
                        $(this).val(adjustedValue);
                    }
                }
            }
        }
       
        if ($(this).hasClass('wtai-min-text')) {
            if ( value >= minvalue ) {
                if( value > maxInput || value === maxInput) {
                    adjustedValue = maxInput - 1;
                    $(this).val(adjustedValue);
                }
            } else {
                $(this).val(minvalue);
            }
        } else if ($(this).hasClass('wtai-max-text')) {
            if( value > maxvalue ) {
                $(this).val(maxvalue);
            } else {
                if( value <= minInput ){
                    adjustedValue = minInput + 1;
                    $(this).val(adjustedValue);
                }
            }
        }

        //trgigger change event
        if( $('.wtai-single-product-max-length').length ){
            $('.wtai-single-product-max-length').trigger('change');
        }

        /*if( $('.wtai-bulk-product-max-length').length ){
            $('.wtai-bulk-product-max-length').trigger('change');
        }*/
    });
    
    $(document).on('click.wtai','.wtai-settings-setup #submit', function() {
        var hasMaxExcess = true;
        $('.wtai-button-text-length input').each(function() {
            var value = $(this).val();
            if ( value > 9999 ) {
                hasMaxExcess = false;
            }
        });

        return hasMaxExcess;

    });

    // Plus button click event
    $(document).on('click.wtai', '.wtai-txt-plus', function(){
        var maxvalue = $(this).closest('.wtai-input-group').find('input').attr('data-maxtext');
        var input = $(this).closest('.wtai-input-group').find('input');
        var value = parseInt(input.val());
        var maxInput = $(this).closest('.wtai-button-text-length').find('.wtai-max-text');

        if( $(this).hasClass('noactivity') ) {
            input.val(value + 1);
        } else {    
            // Increment the value
            if ( input.hasClass('wtai-min-text') && parseInt( maxInput.val() ) > value ) {
                if( ( value + 1 ) !== parseInt( maxInput.val() ) ){
                    input.val(value + 1);
                }
                
            } else if ( input.hasClass('wtai-max-text') &&  value < maxvalue ) {
                input.val(value + 1);
            }
        }

        setDataNewValues();

        input.trigger('change');
    });
  
    // Minus button click event
    $(document).on('click.wtai', '.wtai-txt-minus', function(){
        var minInput = $(this).closest('.wtai-button-text-length').find('.wtai-min-text');
        var minValue = $(this).closest('.wtai-input-group').find('input').attr('data-mintext');
        var input = $(this).closest('.wtai-input-group').find('input');
        var value = parseInt(input.val());

        if( $(this).hasClass('noactivity') || $(this).closest('.wtai-button-text-length').find('.wtai-min-text').length <= 0 ) {
            if ( value > 1 ) {
                input.val(value - 1);
            }
            
        } else {
            // Decrement the value, but ensure it stays non-negative
            if ( input.hasClass('wtai-max-text') && value > parseInt( minInput.val() ) ) {
                if( ( value - 1 ) !== parseInt( minInput.val() ) ){
                    input.val(value - 1);
                }
            } else if ( input.hasClass('wtai-min-text') && value > minValue) {
                input.val(value - 1);
            }
        }

        setDataNewValues();

        input.trigger('change');
    });

    function newSettingValues(){
        var typesProdItem = [];
        $('.wtai-card-container-wrapper').find('.wtai-product-item').each(function() {
            var cb = $(this).find('.wtai-product-cb');
            if ( true === cb.is(':checked') ) {
                var value = cb.val();
                typesProdItem.push(value);
            }
        });

        var typesProdAttrItem = [];
        $('.wtai-card-container-wrapper').find('.wtai-product-attr-item').each(function() {
            var cb = $(this).find('.wtai-product-attr-cb');
            if ( true === cb.is(':checked') ) {
                var value = cb.val();
                typesProdAttrItem.push(value);
            }
        });

        var prodDescMin = $('#wtai-installation-product-description-min').val();
        var prodDescMax = $('#wtai-installation-product-description-max').val();
        
        var prodExcerptMin = $('#wtai-installation-product-excerpt-min').val();
        var prodExcerptMax = $('#wtai-installation-product-excerpt-max').val();

        var prodItem = '';
        var prodAttrItem = '';
        if( typesProdItem.length > 0 ) {
            prodItem = typesProdItem.join(',') + ',' ;
        } 

        if ( typesProdAttrItem.length > 0 ) {
            prodAttrItem = typesProdAttrItem.join(',') + ',';
        }

        var selectedOptions = prodItem + prodAttrItem + prodDescMin + ',' + prodDescMax + ',' + prodExcerptMin + ',' + prodExcerptMax;

        var genPopup = '';
        var typesNewValues = '';
        if( $('#dont_show_bulk_generate_popup').is(':checked' ) ) {
            genPopup = 1;
            typesNewValues = selectedOptions + ',' + genPopup;
        } else {
            typesNewValues = selectedOptions;
        }

        // Add keyword optimization values.
        var no_of_clusters = $('#wtai-no-cluster-based-pipeline-input').val();
        var automatic_text_optimization = $('.wtai-automatic-text-optimization-option-cb:checked').val();

        typesNewValues = typesNewValues + ',' + no_of_clusters + ',' + automatic_text_optimization;

        $('.wtai-ko-trigger-action-level-wrap .wtai-tab-link-wrapper .wtai-tab-link-item').each(function(){
            typesNewValues = typesNewValues + ',' + $(this).find('.wtai-tab-link-item-sub-txt').text().trim();
        });

        $('.wtai-product-text-field-option-cb:checked').each(function(){
            typesNewValues = typesNewValues + ',' + $(this).val();
        });

        $('.wtai-category-text-field-option-cb:checked').each(function(){
            typesNewValues = typesNewValues + ',' + $(this).val();
        });

        if( $('.wtai-save-update-level-trigger-btn').length > 0 && $('.wtai-save-update-level-trigger-btn').hasClass('wtai-saving-ongoing') ){
            typesNewValues = typesNewValues + ',savingKOTriggerActions';
        } else {
            // Remove the savingKOTriggerActions value.
            typesNewValues = typesNewValues.replace(',savingKOTriggerActions', '');
        }

        var auto_transfer_time = $('#wtai-auto-transfer-time').val();
        typesNewValues = typesNewValues + ',' + auto_transfer_time;
        
        return typesNewValues;
    }
    
    function setDataNewValues(){
        var typesNewValues = newSettingValues();
        $('#wtai-types-orig-values').attr('data-newvalues', typesNewValues);
    }

    $(document).on('click.wtai', '#wtai-form-settings input:not([type="submit"])', function() {
        setDataNewValues();
    });

    $(document).on('change.wtai', '#wtai-form-settings select', function() {
        setDataNewValues();
    });

    $(document).on('click.wtai', function(event) {
        var form = $('#wtai-form-settings'); // Replace 'yourFormId' with the actual ID of your form
        var clickedElement = event.target;

        // Check if the clicked element is not within the form
        if (!form.is(clickedElement) && !form.has(clickedElement).length) {
            var typesOrigValues = $('#wtai-types-orig-values').val();
            var typesNewValues = $('#wtai-types-orig-values').attr('data-newvalues');
            if( 'undefined' !== typeof typesNewValues  && typesOrigValues !== typesNewValues ) {
                var link = $(clickedElement).closest('li').find('a').attr('href');

                //console.log( 'typesNewValues', typesNewValues );
                //console.log( 'typesOrigValues', typesOrigValues );

                $('.wtai-exit-edit-leave').attr('data-href', link);
                $('#wpbody-content').addClass('overlayDiv');
                $('#wtai-form-settings .wtai-loader-generate#wtai-product-edit-cancel').show();
                return false;
            } 
        } 
    });

    // Variable to track if the submit button was clicked
    var submitButtonClicked = false;

    if( $('#wtai-form-settings').length ){
        var form = $('#wtai-form-settings'); 
        var typesOrigValues = $('#wtai-types-orig-values').val();
        localStorage.setItem('wtaiTypesOrigValues', typesOrigValues);
    
        form.on('submit.wtai', function() {
            submitButtonClicked = true;
        });
    }

    $(window).on('beforeunload', function(event) {
        var storedOrigValues = localStorage.getItem('wtaiTypesOrigValues');
        var typesNewValues = $('#wtai-types-orig-values').attr('data-newvalues');

        // Check if the condition is met or if the back or refresh button is clicked
        if ((typeof typesNewValues !== 'undefined' && storedOrigValues !== typesNewValues) || event.originalEvent === undefined) {
            if (submitButtonClicked) {
                // Submit button clicked, allow default behavior
                return;
            } else {
                
                // Back or refresh button clicked, prevent default behavior
                event.preventDefault();
                event.stopImmediatePropagation();
                return false;
            }
        }

        // Clear the stored form values from local storage
        localStorage.removeItem('wtaiTypesOrigValues');
    });

    $(document).on('click.wtai', '#wtai-form-settings #wtai-product-edit-cancel .exit-edit-cancel', function() {
        $('#wpbody-content').removeClass('overlayDiv');
        $('#wtai-form-settings .wtai-loader-generate').hide();
    });
    
    $(document).on('click.wtai', '#wtai-form-settings #wtai-product-edit-cancel .wtai-exit-edit-leave', function() {
        $('#wpbody-content').removeClass('overlayDiv');
        $(window).off('beforeunload');
        $(this).addClass('disabled');
        var link = $(this).attr('data-href');

        if( link === 'undefined' || undefined === link ){
            location.reload();
            return;
        }
        
        if( link ) {
            $('#wtai-form-settings .wtai-loader-generate').hide(); 
            window.location.href = link;
        } else {
            $('#wtai-form-settings .wtai-loader-generate').hide();
        }
    });

    $(document).on('click.wtai', '.wtai-label-select-all-wrap label', function(e) {
        if( $(e.target).is('input, a, button, select, textarea') ){
            return;
        }

        var cb = $(this).find('input[type="checkbox"]').first();
        if( cb.length <= 0 || cb.is(':disabled') ){
            return;
        }

        e.preventDefault();
        cb[0].click();
    });

    loadNotAllowedElementTooltips();

    function getNotAllowedTooltipMessage() {
        return '<span class="wtai-not-allowed-tooltip-content">' + WTAI_COMMON_OBJ.notAllowedTooltipMessage + '</span>';
    }

    function initNotAllowedElementTooltip(element) {
        if( typeof $.fn.tooltipster === 'undefined' ){
            return false;
        }

        if( element.hasClass('tooltipstered') ){
            return false;
        }

        element.tooltipster({
            'theme': 'tooltipform-default',
            'position': 'top',
            'arrow': true,
            debug: false,
            contentAsHTML: true,
            content: getNotAllowedTooltipMessage(),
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

        return true;
    }

    function loadNotAllowedElementTooltips() {
        $('.wtai-not-allowed-element').each(function() {
            initNotAllowedElementTooltip($(this));
        });
    }

    $(document).on('mouseenter.wtai click.wtai touchstart.wtai', '.wtai-not-allowed-element', function() {
        if( initNotAllowedElementTooltip($(this)) ){
            $(this).tooltipster('open');
        }
    });

    $(document).on('click.wtai', '.wtai-product-cb-all', function() {
        var cbId = $(this).attr('id');
        var cb = $(this);
        var checked = cb.is(':checked');
        
        if( cb.hasClass('disabled') ){
            return false;
        } 

        $(this).closest('.wtai-product-all-trigger').find('input:not(.wtai-product-cb-all)').removeClass('warning');

        if( checked ){
            $(this).closest('.wtai-product-all-trigger').find('input:not(.wtai-product-cb-all)').each(function(){
                if( $(this).is(':disabled') ){
                    
                }
                else{
                    var data_type = $(this).attr('data-type');

                    if ( $(this).val() == 'wtaCustom' || 'custom-tone' === data_type ){
                        $(this).prop('checked', false);
                        
                        if( $(this).closest('.wtai-product-all-trigger').find('.wtai-custom-tone-text').length > 0 ){
                            $(this).closest('.wtai-product-all-trigger').find('.wtai-custom-tone-text').val('');
                        }

                        if( $(this).closest('.wtai-product-all-trigger').find('.wtai-custom-style-text').length > 0 ){
                            $(this).closest('.wtai-product-all-trigger').find('.wtai-custom-style-text').val('');
                        }
                    } else {
                        $(this).prop('checked', true);
                    }
                }
            });

            $(this).closest('.wtai-product-all-trigger').find('input:not(.wtai-product-cb-all)').removeAttr('style');
            $(this).closest('.wtai-product-all-trigger').find('input:not(.wtai-product-cb-all)').removeClass('warning');
        } 
        else {
            if( 'wtai-select-all-audiences' !== cbId && 'wtai-select-all-attr' !== cbId ){
                $(this).closest('.wtai-product-all-trigger').find('input:not(.wtai-product-cb-all)').addClass('warning');
            }
            
            $(this).closest('.wtai-product-all-trigger').find('input:not(.wtai-product-cb-all)').prop('checked', false);
        }

        var parentWrapper = '';
        if( $('.wtai-table-list-wrapper').length ){
            parentWrapper = '#TB_window.wtai-tb-window-modal-generate';
        }
        else if( $('.wrap.wtai-cart-install-wrapper').length ){
            parentWrapper = '.wrap.wtai-cart-install-wrapper';
        }

        if( '' !== parentWrapper ){
            setDisallowedCombinations( parentWrapper );
        }       

        if ( !$('#TB_ajaxContent').length ) {
            setDataNewValues();
        }
    });

    //check if all siblings are checked
    $(document).on('click.wtai', '.wtai-product-all-trigger input:not(.wtai-product-cb-all)', function(){        
        var cb = $(this);
        var checked = cb.is(':checked');
        var count = cb.closest('.wtai-product-all-trigger').find('input:not(.wtai-product-cb-all):checked').length;
        
        if( cb.hasClass('disabled') ){
            return false;
        } 
       
        if( $('.thickbox-loading').length > 0 && count > 0 ) {
            $(this).closest('.wtai-product-all-trigger').find('input:not(.wtai-product-cb-all)').removeClass('warning').css('border', '');
        } else {
            if( $(this).hasClass('wtai-product-audiences-cb') || $(this).hasClass('wtai-product-attr-cb') ){
                //skip audience and attribute
            }
            else{
                if( count <= 0 ){
                    $(this).closest('.wtai-product-all-trigger').find('input:not(.wtai-product-cb-all)').addClass('warning');
                }
                else{
                    $(this).closest('.wtai-product-all-trigger').find('input:not(.wtai-product-cb-all)').removeClass('warning').css('border', '');
                }
            }
        }

        if( checked ) {
            var allChecked = true;
            cb.closest('.wtai-product-all-trigger').find('input:not(.wtai-product-cb-all):not(:disabled)').each(function() {
                if( false === $(this).is(':checked') ) {
                    allChecked = false;
                }
            });
            if( allChecked ) {
                cb.closest('.wtai-product-all-trigger').find('.wtai-product-cb-all').prop('checked', true);
            } 
        } else {
            cb.closest('.wtai-product-all-trigger').find('.wtai-product-cb-all').prop('checked', false);
        }   

        // Set tones select all cb states.
        // Uncheck select all checkbox if not all tones checkbox are checked disregarding disabled checkboxes
        if( cb.closest('.wtai-product-tones-wrap').length && $('.wtai-product-tonestyles-container .wtai-product-tones-wrap .wtai-product-cb-all').length ){        
            if( cb.closest('.wtai-product-tones-wrap').find('input[type="checkbox"]:not(:disabled):not(.wtai-product-cb-all)').length !== cb.closest('.wtai-product-tones-wrap').find('input[type="checkbox"]:not(:disabled):not(.wtai-product-cb-all):checked').length ){
                cb.closest('.wtai-product-tones-wrap').find('.wtai-product-cb-all').prop('checked', false);
            } else {
                cb.closest('.wtai-product-tones-wrap').find('.wtai-product-cb-all').prop('checked', true);
            }

            selectAllCheckboxStates( 'tones' );
        }

        if ( !$('#TB_ajaxContent').length ) {
            setDataNewValues();
        }
    });

    selectAllCheckboxStates( 'all' );

    function selectAllCheckboxStates( data_type = 'all' ){
        if( $('.wtai-product-all-trigger .wtai-product-cb-all').length > 0 ){       
            var class_to_check = '.wtai-product-all-trigger .wtai-product-cb-all'; 

            if( 'tones' === data_type ){
                class_to_check = '.wtai-product-all-trigger.wtai-product-tones-wrap .wtai-product-cb-all';
            } 

            //on load check if all siblings are checked (exclude custom tone/style checkboxes from this logic)
            $(class_to_check).each(function() {
                var cb = $(this);

                var selectable = cb.closest('.wtai-product-all-trigger')
                    .find('input[type="checkbox"]:not(:disabled):not(.wtai-product-cb-all):not(.wtai-custom-tone-cb):not(.wtai-custom-style-cb)');
                var allChecked = selectable.length > 0;
                selectable.each(function() {
                    if (!$(this).is(':checked')) {
                        allChecked = false;
                    }
                });
                cb.prop('checked', allChecked);
            });  
        }
    }

    var userAgent = navigator.userAgent.toLowerCase();

    // Check for Windows
    if (userAgent.indexOf('win') > -1) {
        $('html').addClass('windows');
    }

    // Check for wtai-macos
    if (userAgent.indexOf('mac') > -1) {
        $('html').addClass('wtai-macos');
    }

    // Check for specific browsers
    if (userAgent.indexOf('chrome') > -1) {
        $('html').addClass('chrome');
    } else if (userAgent.indexOf('firefox') > -1) {
        $('html').addClass('firefox');
    } else if (userAgent.indexOf('safari') > -1) {
        $('html').addClass('safari');
    } else if (userAgent.indexOf('edge') > -1) {
        $('html').addClass('edge');
    } else if (userAgent.indexOf('msie') > -1 || userAgent.indexOf('trident') > -1) {
        $('html').addClass('ie');
    } else {
        $('html').addClass('unknown-browser');
    }

    function setDisallowedCombinations( parentElement ){
        var parent = $( parentElement );

        if( ! parent.length ){
            return;
        }

        var disallowedCombinations = WTAI_COMMON_OBJ.disallowedCombinations;

        var checkedIds = [];

        //applies to tones and audiences
        if( parent.find('.wtai-product-tonestyles-container input[type="checkbox"]').length ){
            parent.find('.wtai-product-tonestyles-container input[type="checkbox"]').each(function(){
                if( 'wtaCustom' != $(this).val() && $(this).is(':checked') ){
                    checkedIds.push( $(this).val() );
                }
            });
        }

        //applies to style
        if( parent.find('.wtai-product-tonestyles-container input[type="radio"]').length ){
            parent.find('.wtai-product-tonestyles-container input[type="radio"]').each(function(){
                if( 'wtaCustom' != $(this).val() && $(this).is(':checked') ){
                    checkedIds.push( $(this).val() );
                }
            });
        }

        parent.find('.wtai-product-tonestyles-container input[type="checkbox"]').closest('label').removeClass('disabled-label');
        parent.find('.wtai-product-tonestyles-container input[type="checkbox"]').prop('disabled', false);

        parent.find('.wtai-product-tonestyles-container input[type="radio"]').closest('label').removeClass('disabled-label');
        parent.find('.wtai-product-tonestyles-container input[type="radio"]').prop('disabled', false);

        //disable the tooltip first
        if( parent.find('.tooltip-generate-filter').hasClass('tooltipstered') ) {
            parent.find('.tooltip-generate-filter').each(function(){
                $(this).tooltipster('disable');
            });
        }

        $.each(disallowedCombinations, function( index, combinationData ){
            var selectedCombinations = [];
            var disabledCombinations = [];
            var combinations = combinationData.combination;
            $.each(combinations, function( index2, combination ){
                var combID = combination.id;

                if (checkedIds.indexOf(combID) !== -1) {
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
                        if( parent.find('.wtai-product-tonestyles-container .wtai-product-tones-wrap input[type="checkbox"]').length ){
                            parent.find('.wtai-product-tonestyles-container .wtai-product-tones-wrap input[type="checkbox"]').each(function(){
                                if( combID === $(this).val() ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');

                                    var $inputcb = $(this);
                                    wtaiSetTimeoutArray.push( setTimeout( function(){
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 100 ) );
                                }
                            });                            
                        }
                    }
                    else if( 'style' === combType ){
                        if( parent.find('.wtai-product-tonestyles-container input[type="radio"]').length ){
                            parent.find('.wtai-product-tonestyles-container input[type="radio"]').each(function(){
                                if( combID === $(this).val() ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');

                                    var $inputcb = $(this);
                                    wtaiSetTimeoutArray.push( setTimeout( function(){
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 100 ) );
                                }
                            });
                        }
                    }
                    else if( 'audience' === combType ){
                        if( parent.find('.wtai-product-tonestyles-container .wtai-product-tones-wrap .wtai-product-audiences-wrap input[type="checkbox"]').length ){
                            parent.find('.wtai-product-tonestyles-container .wtai-product-tones-wrap .wtai-product-audiences-wrap input[type="checkbox"]').each(function(){
                                if( combID === $(this).val() ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');

                                    var $inputcb = $(this);
                                    wtaiSetTimeoutArray.push( setTimeout( function(){
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 100 ) );
                                }
                            });
                        }
                    }
                });
            }
        });
    }

    function getCountries(){
        var countries = window.WTAI_COUNTRY_OPTIONS;
        var countriesFiltered = countries;

        $('.wtai-selected-items .item').each(function(){
            var dataValue = $(this).attr('data-value');

            countriesFiltered = countriesFiltered.filter(function(item) {
                return item.value !== dataValue;
            });
        });

        return countriesFiltered;
    }

    // Function to move selected items to the target div
    function moveSelectedItems() {
        var items = selectize.$control.find('.item');
        var targetDiv = $('.wtai-country-selection-dropdown-inner-wrap-selected .wtai-selected-items');

        items.each(function(index, item) {
            targetDiv.append(item);
        });
    }

    var countrySelect = null;
    if( $('.wtai-localized-country-dropdown').length ){
        // Initialize Selectize
        var selectElem = $('.wtai-localized-country-dropdown').selectize({
            onChange: function(value) {
                // Move selected items to the target div
                var targetDiv = $('.wtai-country-selection-dropdown-inner-wrap-selected .wtai-selected-items');
                var selectize = this;
                value.forEach(function(itemValue) {
                    var item = selectize.getItem(itemValue);
                    targetDiv.append(item);
                });
                
                var newSelect = '';
                targetDiv.find('div').each(function() {
                    var dataValue = $(this).data('value');
                    var dataName = $(this).text();
                    newSelect += '<option value="' + dataValue + '" selected="selected">' + dataName + '</option>';
                });
                $('#wtai-localized-country-dropdown').html(newSelect);
                if ($('.wtai-selected-items').find('div').length ) {
                    $('.wtai-selected-items').parent().removeClass('wtai-empty');
                }   
            },
            onItemAdd : function() {
                $('.wtai-country-selection-dropdown-wrap .selectize-input').removeClass('error-required');
                
                var selectize = this;
                selectize.close();
            }
        });

        var selectize = selectElem[0].selectize;

        // Call the function to move selected items after the page has loaded
        moveSelectedItems();        
        
        // Assuming a click event on the wtai-selected-items container
        $('.wtai-selected-items').on('click', 'div', function() {
            // Remove the clicked div.
            $(this).remove();
           
            var selectElem = $('#wtai-localized-country-dropdown');
            var selectize = selectElem[0].selectize;
            selectize.clear();
            selectize.clearOptions();
            selectize.refreshOptions(); // Refresh the dropdown.
            selectize.refreshItems(); // Refresh the selected items.
            
            /* Add options and item and then refresh state*/                    
            selectize.addOption(getCountries());
           
            selectize.refreshState();      

            // Check if .wtai-selected-items is empty and add a class if it is.
            if ($('.wtai-selected-items').find('div').length === 0) {
                $('.wtai-selected-items').parent().addClass('wtai-empty');
            } else {
                $('.wtai-selected-items').parent().removeClass('wtai-empty');
            }
        });

        var inputField = selectElem[0].selectize.$control_input;

        inputField.on('input', function() {
            // Check if the input is not empty.
            if (inputField.val().trim() !== '') {
                // Hide the placeholder
                $('.wtai-select-placeholder').hide();
            } else {
                // Show the placeholder.
                $('.wtai-select-placeholder').show();
            }
        });

        inputField.on('blur', function() {
            // Check if the input is empty on blur.
            if (inputField.val().trim() === '') {
              // Show the placeholder.
              $('.wtai-select-placeholder').show();
            }
        });

        $('.wtai-select-placeholder').on('click', function() { 
            // Focus the input field.
            inputField.focus();
        });
    }

    $(document).on('click.wtai', '.wtai-country-selection-cta', function(){
        var country = $('#wtai-country-single-dropdown').val();

        var wtaiNonce = $('#wtai-country-nonce').val();
        var btn = $(this);
        btn.prop('disabled', true);

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_COMMON_OBJ.ajaxUrl,
            data: {
                action: 'wtai_save_localized_countries',
                country: country,
                wtai_nonce: wtaiNonce,
            },
            success: function() {
                showHideCountryLocalizedPopup( 'hide' );

                location.reload();
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
                btn.prop('disabled', false);
            }
        });
    });

    function showHideCountryLocalizedPopup( status_display ){
        if( 'hide' === status_display ){
            $('.wtai-country-selection-popup-overlay').removeClass('wtai-shown');
            $('.wtai-country-selection-popup-wrap').removeClass('wtai-shown');

            if( $('.wtai-selected-items').length ){            
                // Reload list.
                $('.wtai-selected-items').html('');
                var countries = window.WTAI_COUNTRY_SELECTED;
                $.each(countries, function( index, item ){
                    $('.wtai-selected-items').append( '<div class="wtai-item" data-value="' + item.value + '">' + item.text + '</div>' );
                });

                var selectElem = $('#wtai-localized-country-dropdown');
                var selectize = selectElem[0].selectize;
                selectize.clear();
                selectize.clearOptions();
                selectize.refreshOptions(); // Refresh the dropdown.
                selectize.refreshItems(); // Refresh the selected items.
                
                /* Add options and item and then refresh state*/                    
                selectize.addOption(getCountries());
            
                selectize.refreshState();
            }
        }
        else{
            $('.wtai-country-selection-popup-overlay').addClass('wtai-shown');
            $('.wtai-country-selection-popup-wrap').addClass('wtai-shown');
        }

        handleCountrySelectionPopup();
    } 


    $(document).on('click.wtai', '.wtai-country-global', function(){
        showHideCountryLocalizedPopup( 'show' );
    });

    $(document).on('click.wtai', '.wtai-country-selection-popup-overlay.wtai-close-on-click, .wtai-country-selection-close', function(){
        showHideCountryLocalizedPopup( 'hide' );
    });

    $(document).on('click.wtai', '.wtai-country-count-placeholder', function(){
        if( countrySelect != null ){
            countrySelect[0].selectize.$control.show();
        }
    });

    $(document).on('click.wtai', 'div.selectize-input div.item', function() {
        if( countrySelect != null ){
            // 1. Get the value.
            var selectedValue = $(this).attr('data-value');
            // 2. Remove the option.
            countrySelect[0].selectize.removeItem(selectedValue);
            countrySelect[0].selectize.refreshItems();
            countrySelect[0].selectize.refreshOptions();
        }
    });

    $(document).on('click.wtai', '.wtai-premium-wrap, .wtai-ad-cta', function( e ){
        e.preventDefault(); 

        $('.wtai-premium-modal-overlay-wrap').removeClass('wtai-shown');
        $('.wtai-premium-modal-wrap').removeClass('wtai-shown');

        $('.wtai-premium-modal-overlay-wrap').addClass('wtai-shown');
        $('.wtai-premium-modal-wrap').addClass('wtai-shown');

        $('body').addClass('wtai-popup-banner-displayed');
    });

    $(document).on('click.wtai', '.wtai-premium-modal-overlay-wrap, .wtai-pm-close-ico', function( e ){
        e.preventDefault(); 

        $('.wtai-premium-modal-overlay-wrap').removeClass('wtai-shown');
        $('.wtai-premium-modal-wrap').removeClass('wtai-shown');

        $('body').removeClass('wtai-popup-banner-displayed');
    });

    //initial load of premium blocks
    handleBodyPremiumClass( WTAI_COMMON_OBJ.isPremium );

    function handleBodyPremiumClass( isPremium ){
        if( isPremium == '1' ){
            //body global flex class
            $('body').removeClass('wtai-premium-badge-displayed');
        }
        else{
            //body global flex class
            $('body').addClass('wtai-premium-badge-displayed');
        }
    }

    handleCountrySelectionPopup();
    function handleCountrySelectionPopup(){
        if( $('.wtai-country-selection-popup-wrap').hasClass('wtai-shown') ){
            $('body').addClass('wtai-country-selection-popup-displayed');
        }
        else{
            $('body').removeClass('wtai-country-selection-popup-displayed');
        }
    }
   
    $(document).on('click.wtai', '.wtai-freemium-popup-close', function(){
        var wtaiNonce = $('.wtai-freemium-popup-wrap').attr('data-nonce');

        $('.wtai-freemium-popup-wrap').fadeOut();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_COMMON_OBJ.ajaxUrl,
            data: {
                action: 'wtai_freemium_popup_closed',
                wtai_nonce: wtaiNonce,
            },
            success: function() {
                
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });        
    });

    $(document).on('click.wtai', '.wtai-switcher-cb-wrap .wtai-switcher', function() {
        var $checkbox = $(this).prev('input');
        $checkbox.prop('checked', !$checkbox.prop('checked')).trigger('change');
    });

    $(document).on('change.wtai', '.wtai-trigger-action-option-cb', function(){
        // bypass disable if we are on the global settings page
        if( $(this).closest('.wtai-ko-trigger-action-level-wrap').length > 0 ){
            return;
        }

        // Disable options on installation setup page.
        if( $(this).closest('.wtai-installation-main-wrap.wtai-install-setup').length > 0 ){
            return;
        }

        if( $(this).closest('.wtai-bulk-trigger-actions-wrapper').length > 0 ){
            return; //skip for bulk actions.
        }

        var isChecked = $(this).is(':checked');
        var value = $(this).val();

        if( isChecked && value == 'none' ){
            // Disable other options if none is selected.
            $('.wtai-automatic-text-optimization-options-wrap input[type="radio"]').prop('disabled', true);
            $('.wtai-product-text-field-options-wrap input[type="checkbox"]').prop('disabled', true);
            $('.wtai-category-text-field-options-wrap input[type="checkbox"]').prop('disabled', true);
            $('.wtai-keyword-notifications input[type="checkbox"]').prop('disabled', true);

            $('.wtai-automatic-text-optimization-options-wrap').addClass('wtai-disabled-trigger-action');
            $('.wtai-product-text-field-options-wrap').addClass('wtai-disabled-trigger-action');
            $('.wtai-category-text-field-options-wrap').addClass('wtai-disabled-trigger-action');
            $('.wtai-keyword-notifications').addClass('wtai-disabled-trigger-action');

            toggle_keyword_optimization_tooltip();
        } else {
            // Enable other options if none is selected.
            $('.wtai-automatic-text-optimization-options-wrap input[type="radio"]').prop('disabled', false);
            $('.wtai-product-text-field-options-wrap input[type="checkbox"]').not('.wtai-disabled-seo-field input').prop('disabled', false);
            $('.wtai-category-text-field-options-wrap input[type="checkbox"]').not('.wtai-disabled-seo-field input').prop('disabled', false);
            $('.wtai-keyword-notifications input[type="checkbox"]').prop('disabled', false);

            $('.wtai-automatic-text-optimization-options-wrap').removeClass('wtai-disabled-trigger-action');
            $('.wtai-product-text-field-options-wrap').removeClass('wtai-disabled-trigger-action');
            $('.wtai-category-text-field-options-wrap').removeClass('wtai-disabled-trigger-action');
            $('.wtai-keyword-notifications').removeClass('wtai-disabled-trigger-action');

            toggle_keyword_optimization_tooltip();
        }
    });

    load_keyword_optimization_tooltip();

    function load_keyword_optimization_tooltip(){
        $('.wtai-automatic-text-optimization-options-wrap, .wtai-product-text-field-options-wrap, .wtai-category-text-field-options-wrap, .wtai-keyword-notifications').each(function(){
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

            //disable this by default
            $(this).tooltipster('disable');
        });
    }

    toggle_keyword_optimization_tooltip();

    function toggle_keyword_optimization_tooltip(){
        $('.wtai-automatic-text-optimization-options-wrap, .wtai-product-text-field-options-wrap, .wtai-category-text-field-options-wrap').each(function(){
            if( $(this).hasClass('wtai-disabled-trigger-action') ){
                try{
                    $(this).tooltipster( 'enable' );
                } catch( ttError ){
                    //console.log('Skipped Tooltipster enable, it is not yet initialized.');
                }
            } else {
                try{
                    $(this).tooltipster( 'disable' );
                } catch( ttError ){
                    //console.log('Skipped Tooltipster disable, it is not yet initialized.');
                }
            }
        });
    }

    $(document).on('click.wtai', '.wtai-tab-link-item', function (e) {
        var tab_id = $(this).attr('data-id');

        //console.log( tab_id );

        $('.wtai-tab-link-item').removeClass('wtai-active-tab');
        $('.wtai-tab-content').removeClass('wtai-active-tab');

        $(this).addClass('wtai-active-tab');
        $('.wtai-tab-content-' + tab_id).addClass('wtai-active-tab');
    });

    // intialize default saved values on page load.
    function initializeDataValues(){
        if( $('#wtai-types-orig-values').length ){
            var typesNewValues = newSettingValues();
            $('#wtai-types-orig-values').val(typesNewValues);
    
            localStorage.setItem('wtaiTypesOrigValues', typesNewValues);
        }        
    }

    initializeDataValues(); 

    $(document).on('change.wtai', '#wtai-no-cluster-based-pipeline-input, .wtai-automatic-text-optimization-option-cb, .wtai-trigger-action-option-cb, .wtai-product-text-field-option-cb, .wtai-category-text-field-option-cb', function (e) {
        setDataNewValues();
    });

    $(document).on('wtai-initialize-settings-defaults', function (e) {
        setDataNewValues();
        initializeDataValues(); 
    });

    load_ko_category_fields_tooltip();

    function load_ko_category_fields_tooltip(){
        if( $('.wtai-product-text-field-options-wrap .wtai-keyword-option-item-wrap.wtai-disabled-seo-field label, .wtai-category-text-field-options-wrap .wtai-keyword-option-item-wrap.wtai-disabled-seo-field label').length > 0 ){
            $('.wtai-product-text-field-options-wrap .wtai-keyword-option-item-wrap.wtai-disabled-seo-field label, .wtai-category-text-field-options-wrap .wtai-keyword-option-item-wrap.wtai-disabled-seo-field label').each(function(){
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

                //disable this by default
                $(this).tooltipster('enable');
            });
        }
    }

    // Event to render freemium popup
    $(document).on('wtai_toggle_keyword_category_disabled_tooltip.wtai', function(e){
        e.stopImmediatePropagation();

        load_ko_category_fields_tooltip();
    });

    $(document).on('change.wtai', '.wtai-keyword-option-item-wrap .wtai-product-text-field-option-cb-all, .wtai-keyword-option-item-wrap .wtai-category-text-field-option-cb-all', function(){
        var parent = $(this).closest('.wtai-keyword-optimization-main-sub-content');

        var checked = $(this).is(':checked');

        parent.find('.wtai-keyword-option-item-wrap input[type="checkbox"]:not(:disabled)').prop('checked', checked);

        if( checked ){
            parent.find('input[type="checkbox"]:not(:disabled):not(.wtai-product-text-field-option-cb-all):not(.wtai-category-text-field-option-cb-all)').removeClass('warning');
        } else {
            parent.find('input[type="checkbox"]:not(:disabled):not(.wtai-product-text-field-option-cb-all):not(.wtai-category-text-field-option-cb-all)').addClass('warning');
        }
    });

    $(document).on('change.wtai', '.wtai-ko-product-fields-wrap .wtai-keyword-option-item-wrap input[type="checkbox"], .wtai-ko-category-fields-wrap .wtai-keyword-option-item-wrap input[type="checkbox"]', function(){
        // Check .wtai-product-text-field-option-cb-all or .wtai-category-text-field-option-cb-all if all checkboxes in the group are checked.
        var parent = $(this).closest('.wtai-keyword-optimization-main-sub-content');

        // skip checking checkboxes with class wtai-product-text-field-option-cb-all or wtai-category-text-field-option-cb-all
        var allChecked = parent.find('input[type="checkbox"]:not(:disabled):not(.wtai-product-text-field-option-cb-all):not(.wtai-category-text-field-option-cb-all):checked').length === parent.find('input[type="checkbox"]:not(:disabled):not(.wtai-product-text-field-option-cb-all):not(.wtai-category-text-field-option-cb-all)').length;
        
        parent.find('.wtai-product-text-field-option-cb-all, .wtai-category-text-field-option-cb-all').prop('checked', allChecked);

        var checkedCount = parent.find('input[type="checkbox"]:not(:disabled):not(.wtai-product-text-field-option-cb-all):not(.wtai-category-text-field-option-cb-all):checked').length;

        if( checkedCount > 0 ){
            parent.find('input[type="checkbox"]:not(:disabled):not(.wtai-product-text-field-option-cb-all):not(.wtai-category-text-field-option-cb-all)').removeClass('warning');
        } else {
            parent.find('input[type="checkbox"]:not(:disabled):not(.wtai-product-text-field-option-cb-all):not(.wtai-category-text-field-option-cb-all)').addClass('warning');
        }
    });

    function getOutageNoticeElements() {
        return $('.wtai-api-outage-notice');
    }

    function getOutageNoticeElement() {
        var notices = getOutageNoticeElements();
        var activeNotice = $();

        notices.removeClass('wtai-api-outage-notice-secondary');

        if ( $('body').hasClass('wtai-open-single-slider') ) {
            activeNotice = notices.filter(function() {
                return $(this).closest('.wtai-slide-right-text-wrapper').length > 0;
            }).first();
        } else if ( $('.wtai-table-list-wrapper').length ) {
            activeNotice = notices.filter(function() {
                return $(this).closest('.wtai-table-list-wrapper').length > 0;
            }).first();
        }

        if ( activeNotice.length <= 0 ) {
            activeNotice = notices.first();
        }

        notices.not(activeNotice).addClass('wtai-api-outage-notice-secondary');

        return activeNotice;
    }

    var outageNoticeExpiryPollId = null;
    var outageNoticeExpiryPollInterval = 5000;

    function escapeOutageNoticeText(text) {
        return $('<div />').text(text || '').html();
    }

    function decodeOutageNoticeHtml(rawHtml) {
        var textarea = document.createElement('textarea');

        textarea.innerHTML = rawHtml || '';

        return textarea.value;
    }

    function sanitizeOutageNoticeHtml(rawHtml) {
        var allowedTags = {
            p: true,
            hr: true,
            sub: true,
            span: true,
            br: true,
            strong: true,
            em: true,
            u: true
        };
        var container = document.createElement('div');

        function sanitizeNode(node) {
            var tagName = '';
            var sanitizedChildren = '';
            var sanitizedHtml = '';

            if ( node.nodeType === 3 ) {
                return escapeOutageNoticeText(node.textContent);
            }

            if ( node.nodeType !== 1 ) {
                return '';
            }

            tagName = node.tagName.toLowerCase();

            for ( var index = 0; index < node.childNodes.length; index++ ) {
                sanitizedChildren += sanitizeNode(node.childNodes[index]);
            }

            if ( ! allowedTags[tagName] ) {
                return sanitizedChildren;
            }

            if ( tagName === 'hr' || tagName === 'br' ) {
                return '<' + tagName + '>';
            }

            sanitizedHtml += '<' + tagName + '>';
            sanitizedHtml += sanitizedChildren;
            sanitizedHtml += '</' + tagName + '>';

            return sanitizedHtml;
        }

        container.innerHTML = decodeOutageNoticeHtml(rawHtml);

        return sanitizeNode(container);
    }

    function stripOutageNoticeText(html) {
        return $('<div />').html(html || '').text().trim();
    }

    function splitOutageNoticeHtml(messageHtml) {
        var sanitizedHtml = sanitizeOutageNoticeHtml(messageHtml);
        var messageParts = sanitizedHtml.split(/<hr>/i);
        var mainHtml = $.trim(messageParts.shift() || '');
        var subtextHtml = $.trim(messageParts.join('<hr>'));

        return {
            messageHtml: sanitizedHtml,
            mainHtml: mainHtml,
            subtextHtml: subtextHtml
        };
    }

    function isOutageNoticeDateActive(dateEnd) {
        var parsedDate = 0;

        if ( ! dateEnd ) {
            return true;
        }

        parsedDate = Date.parse(dateEnd);

        if ( isNaN(parsedDate) ) {
            return false;
        }

        return parsedDate > Date.now();
    }

    function normalizeOutageNoticePayload(payload) {
        var splitPayload = {};
        var hasContent = false;
        var hasExplicitInactiveState = false;

        payload = payload || {};
        splitPayload = splitOutageNoticeHtml(
            payload.messageHtml || payload.text || [payload.mainHtml || '', payload.subtextHtml || ''].join('<hr>')
        );
        hasContent = stripOutageNoticeText(splitPayload.messageHtml) !== '';
        hasExplicitInactiveState = payload.active === false || payload.active === '0' || payload.active === 0;

        return {
            active: hasContent && isOutageNoticeDateActive(payload.dateEnd) && ! hasExplicitInactiveState,
            provider: payload.provider || '',
            messageHtml: splitPayload.messageHtml,
            mainHtml: splitPayload.mainHtml,
            subtextHtml: splitPayload.subtextHtml,
            dateEnd: payload.dateEnd || '',
            hideLabel: payload.hideLabel || 'Hide',
            expandLabel: payload.expandLabel || 'Show outage notice',
            storageKey: payload.storageKey || 'wtaiApiOutageNoticeCollapsed',
        };
    }

    function getOutageNoticeCollapsedState(storageKey) {
        try {
            return window.localStorage.getItem(storageKey) === '1';
        } catch (e) {
            return false;
        }
    }

    function setOutageNoticeCollapsedState(storageKey, isCollapsed) {
        try {
            if ( isCollapsed ) {
                window.localStorage.setItem(storageKey, '1');
            } else {
                window.localStorage.removeItem(storageKey);
            }
        } catch (e) {
            // Ignore storage errors.
        }
    }

    function updateOutageNoticeHideLabel(label) {
        var hideButton = getOutageNoticeElement().find('.wtai-api-outage-notice-hide-btn');
        var chevron = hideButton.find('.wtai-api-outage-notice-hide-chevron').prop('outerHTML');

        hideButton.html(label + ' ' + chevron);
    }

    function stopOutageNoticeExpiryPoll() {
        if ( outageNoticeExpiryPollId !== null ) {
            window.clearInterval(outageNoticeExpiryPollId);
            outageNoticeExpiryPollId = null;
        }
    }

    function startOutageNoticeExpiryPoll() {
        stopOutageNoticeExpiryPoll();

        outageNoticeExpiryPollId = window.setInterval(function() {
            var outageNotice = normalizeOutageNoticePayload(WTAI_COMMON_OBJ.outageNotice);

            if ( ! outageNotice.active ) {
                stopOutageNoticeExpiryPoll();
                syncOutageNoticeFromPayload($.extend({}, outageNotice, { active: false }));
                return;
            }

            if ( ! outageNotice.dateEnd ) {
                stopOutageNoticeExpiryPoll();
            }
        }, outageNoticeExpiryPollInterval);
    }

    function applyOutageNoticePayload(payload, forcedCollapsedState) {
        var notice = getOutageNoticeElement();
        var allNotices = getOutageNoticeElements();
        var normalizedPayload = normalizeOutageNoticePayload(payload);
        var isCollapsed = false;

        allNotices.removeClass('wtai-api-outage-notice-pending');

        if ( notice.length <= 0 ) {
            return normalizedPayload;
        }

        notice.attr('data-active', normalizedPayload.active ? '1' : '0');
        notice.find('.wtai-api-outage-notice-body').html(normalizedPayload.messageHtml);
        notice.find('.wtai-api-outage-notice-collapsed').attr('aria-label', normalizedPayload.expandLabel);
        updateOutageNoticeHideLabel(normalizedPayload.hideLabel);

        if ( ! normalizedPayload.active ) {
            stopOutageNoticeExpiryPoll();
            setOutageNoticeCollapsedState(normalizedPayload.storageKey, false);
            notice.removeClass('wtai-is-active wtai-is-collapsed');

            return normalizedPayload;
        }

        if ( typeof forcedCollapsedState === 'boolean' ) {
            isCollapsed = forcedCollapsedState;
        } else {
            isCollapsed = getOutageNoticeCollapsedState(normalizedPayload.storageKey);
        }

        notice.addClass('wtai-is-active');
        notice.toggleClass('wtai-is-collapsed', isCollapsed);

        if ( normalizedPayload.dateEnd ) {
            startOutageNoticeExpiryPoll();
        } else {
            stopOutageNoticeExpiryPoll();
        }

        return normalizedPayload;
    }

    function syncOutageNoticeFromPayload(payload, forcedCollapsedState) {
        var normalizedPayload = applyOutageNoticePayload(payload, forcedCollapsedState);

        WTAI_COMMON_OBJ.outageNotice = normalizedPayload;

        return normalizedPayload;
    }

    $(document).on('click.wtai', '.wtai-api-outage-notice-hide-btn', function() {
        var notice = $(this).closest('.wtai-api-outage-notice');
        var outageNotice = normalizeOutageNoticePayload(WTAI_COMMON_OBJ.outageNotice);

        setOutageNoticeCollapsedState(outageNotice.storageKey, true);
        notice.addClass('wtai-is-collapsed');
    });

    $(document).on('click.wtai', '.wtai-api-outage-notice-collapsed', function() {
        var notice = $(this).closest('.wtai-api-outage-notice');
        var outageNotice = normalizeOutageNoticePayload(WTAI_COMMON_OBJ.outageNotice);

        setOutageNoticeCollapsedState(outageNotice.storageKey, false);
        notice.removeClass('wtai-is-collapsed');
    });

    window.WTAI_OUTAGE_NOTICE = {
        buildFromMessage: function(messageHtml, dateEnd, provider) {
            return normalizeOutageNoticePayload({
                messageHtml: messageHtml,
                dateEnd: dateEnd,
                provider: provider || ''
            });
        },
        update: function(payload) {
            return syncOutageNoticeFromPayload(payload);
        },
        showExpanded: function(payload) {
            return syncOutageNoticeFromPayload(payload, false);
        }
    };

    window.addEventListener('storage', function(event) {
        var outageNotice = normalizeOutageNoticePayload(WTAI_COMMON_OBJ.outageNotice);

        if ( event.key !== outageNotice.storageKey ) {
            return;
        }

        applyOutageNoticePayload(outageNotice);
    });

    $(document).on('wtai_toggle_outage_notice_context.wtai', function() {
        applyOutageNoticePayload(WTAI_COMMON_OBJ.outageNotice);
    });

    setTimeout(function(){
        check_api_status();
    }, 1000);

    function check_api_status(){
        // Skip checking API status if we are on the installation page.
        if( $('.wtai-installation-main-wrap').length > 0 ){
            return;
        }

        var wtaiNonce = $('.wtai-check-api-status-nonce').attr('data-nonce');
        var record_type = $('.wtai-record-type').val();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_COMMON_OBJ.ajaxUrl,
            data: {
                action: 'wtai_check_api_status',
                wtai_nonce: wtaiNonce,
                record_type: record_type,
            },
            success: function( response ) {
                if( typeof response.outage_notice !== 'undefined' ){
                    syncOutageNoticeFromPayload( response.outage_notice );
                }

                // We wont be checking product because it is already called in async modal calls to lessen the number of API checking calls.
                if( record_type != 'product' ){
                    if( response.disallowed_combinations.length > 0 ){
                        try{
                            if( WTAI_FILTER_OBJ.disallowedCombinations.length == 0 ){
                                WTAI_FILTER_OBJ.disallowedCombinations = response.disallowed_combinations;
                            }
                        } catch( e ){
                            //console.log('Skipped disallowed combinations, it is not yet initialized.');
                        }

                        try{
                            if( WTAI_OBJ.disallowedCombinations.length == 0 ){
                                WTAI_OBJ.disallowedCombinations = response.disallowed_combinations;
                            }
                        } catch( e ){
                            //console.log('Skipped disallowed combinations, it is not yet initialized.');
                        }

                        if( WTAI_COMMON_OBJ.disallowedCombinations.length == 0 ){
                            WTAI_COMMON_OBJ.disallowedCombinations = response.disallowed_combinations;
                        }
                    }

                    if( response.formal_informal_pronouns.length > 0 ){
                        try{
                            if( WTAI_FILTER_OBJ.formalInformalPronouns.length == 0 ){
                                WTAI_FILTER_OBJ.formalInformalPronouns = response.formal_informal_pronouns;
                            }
                        } catch( e ){
                            //console.log('Skipped formal informal pronouns, it is not yet initialized.');
                        }

                        try{
                            if( WTAI_OBJ.formalInformalPronouns.length == 0 ){
                                WTAI_OBJ.formalInformalPronouns = response.formal_informal_pronouns;
                            }
                        } catch( e ){
                            //console.log('Skipped formal informal pronouns, it is not yet initialized.');
                        }

                        if( WTAI_COMMON_OBJ.formalInformalPronouns.length == 0 ){
                            WTAI_COMMON_OBJ.formalInformalPronouns = response.formal_informal_pronouns;
                        }
                    }

                    if( response.credit_array.length > 0 ){
                        try{
                            if( WTAI_OBJ.creditCounts.length == 0 ){
                                WTAI_OBJ.creditCounts = response.credit_array;
                            }
                        } catch( e ){
                            //console.log('Skipped credit counts, it is not yet initialized.');
                        }
                    }

                    if( response.generation_limit_vars.length > 0 ){
                        try{
                            if( WTAI_OBJ.generationLimitVars.length == 0 ){
                                WTAI_OBJ.generationLimitVars = response.generation_limit_vars;
                            }
                        } catch( e ){
                            //console.log('Skipped generation limit vars, it is not yet initialized.');
                        }
                    }

                    if( response.formal_language_support == '1' ){
                        try{
                            WTAI_OBJ.formalLanguageSupport = response.formal_language_support;
                        } catch( e ){
                            //console.log('Skipped formal language support, it is not yet initialized.');
                        }
                    }
                }

                if( response.is_token_expired == '1' ){
                    location.href = response.redirect_url;
                }            
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });     
    }

    // Check if we should display the welcome v2 popup.
    maybe_display_v2_popup_banners();

    // Event to render freemium popup
    $(document).on('wtai_maybe_display_v2_popup_banners.wtai', function(e){
        e.stopImmediatePropagation();

        maybe_display_v2_popup_banners();
    });

    // Event to render freemium popup
    $(document).on('wtai_display_v2_tier_banner.wtai', function(e, args){
        e.stopImmediatePropagation();

        var banner_html = args.banner_html; 

        if( banner_html != '' ){
            $('.wtai-v2-popup-wrapper').remove();
            $('.wtai-v2-popup-overlay-wrapper').remove();

            $('.wtai-premium-modal-overlay-wrap').removeClass('wtai-shown');
            $('.wtai-premium-modal-wrap').removeClass('wtai-shown');
            
            $(banner_html).insertAfter( '.wtai-v2-popup-placeholder' );

            $('.wtai-v2-popup-wrapper').show();
            $('.wtai-v2-popup-overlay-wrapper').show(); 

            $('body').addClass('wtai-popup-banner-displayed');
        } else {
            $('body').removeClass('wtai-popup-banner-displayed');
        }
    });

    function maybe_display_v2_popup_banners(){
        $('body').removeClass('wtai-popup-banner-displayed');

        var show_v2_popup = true;
        var show_freemium_popup = true;

        if( $('.wtai-v2-popup-placeholder').length <= 0 ){
            show_v2_popup = false;
        }

        if( $('.wtai-settings-setup').length > 0 ){
            show_v2_popup = false;
            show_freemium_popup = false;
        }

        if( $('.wtai-installation-main-wrap').length > 0 ){
            show_freemium_popup = false;
        }
        
        if( ! show_v2_popup && ! show_freemium_popup ){
            return;
        }
        
        if( show_v2_popup ){
            $('.wtai-v2-popup-wrapper').remove();
            $('.wtai-v2-popup-overlay-wrapper').remove();

            $('.wtai-premium-modal-overlay-wrap').removeClass('wtai-shown');
            $('.wtai-premium-modal-wrap').removeClass('wtai-shown');
        }

        var wtaiNonce = $('.wtai-v2-popup-placeholder').attr('data-nonce');

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_COMMON_OBJ.ajaxUrl,
            data: {
                action: 'wtai_show_popup_banners',
                wtai_nonce: wtaiNonce,
            },
            success: function( response ) {
                if( show_v2_popup && response.v2_popup_banner_html != '' ){
                    $('.wtai-premium-modal-overlay-wrap').removeClass('wtai-shown');
                    $('.wtai-premium-modal-wrap').removeClass('wtai-shown');

                    $(response.v2_popup_banner_html).insertAfter( '.wtai-v2-popup-placeholder' );

                    $('.wtai-v2-popup-wrapper').show();
                    $('.wtai-v2-popup-overlay-wrapper').show();        
                    
                    $('body').addClass('wtai-popup-banner-displayed');
                }

                if( show_freemium_popup ){
                    $('body').append( response.free_premium_popup_html );

                    if( $('.wtai-freemium-popup-wrap').length ){
                        $('.wtai-freemium-popup-wrap').fadeIn();
                    }
                }                

                // Update pro / non pro feature behavior.
                $(document).trigger( 'wtai_single_edit_premium_state', { is_premium : response.is_premium } );

                if( response.is_token_expired == '1' ){
                    location.href = response.redirect_url_expired_token;
                }
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });     
    }

    function close_v2_popup_banner(){
        var wtaiNonce = $('.wtai-v2-popup-placeholder').attr('data-nonce');

        var bannerType = $('.wtai-v2-popup-wrapper').attr('data-banner-type');

        // You arenot allowed to close if free trial has ended.
        if( bannerType === 'free-trial-no-pro-access' ){
            return;
        }

        $('.wtai-v2-popup-wrapper').remove();
        $('.wtai-v2-popup-overlay-wrapper').remove();

        $('body').removeClass('wtai-popup-banner-displayed');

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_COMMON_OBJ.ajaxUrl,
            data: {
                action: 'wtai_close_v2_popup_banner',
                wtai_nonce: wtaiNonce,
                banner_type: bannerType,
            },
            success: function( response ) {
                /*if ( 'welcome-v2' === bannerType ) {
                    // Lets recheck if we display other banners.
                    maybe_display_v2_popup_banners();
                }*/
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });     
    }

    $(document).on('click.wtai', '.wtai-v2-popup-content-close-btn, .wtai-v2-popup-overlay-wrapper, .wtai-v2-popup-content-dismiss-btn', function(){
        close_v2_popup_banner();
    });

    load_ko_non_premium_tooltip();

    function load_ko_non_premium_tooltip(){
        if( $('.wtai-ko-optimization-content.wtai-disable-premium-feature').length > 0 ){        
            $('.wtai-ko-optimization-content.wtai-disable-premium-feature').each(function(){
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
                    side: ['bottom', 'top', 'left'], // Specify any side if needed
                    theme: ['wtai-disable-premium-feature-tooltip'], // Add your custom class here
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

                //disable this by default
                $(this).tooltipster('enable');
            });
        }

        if( $('.wtai-auto-transfer-time-content.wtai-disable-premium-feature').length > 0 ){        
            $('.wtai-auto-transfer-time-content.wtai-disable-premium-feature').each(function(){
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
                    side: ['bottom', 'top', 'left'], // Specify any side if needed
                    theme: ['wtai-disable-premium-feature-tooltip'], // Add your custom class here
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

                //disable this by default
                $(this).tooltipster('enable');
            });
        }
    }

    // Event to render freemium popup
    $(document).on('wtai_toggle_ko_non_premium_tooltip.wtai', function(e){
        e.stopImmediatePropagation();

        load_ko_non_premium_tooltip();
    });

    initializeToolTipForAutoTransferKO();
    function initializeToolTipForAutoTransferKO() {
        try {
            if( $('.wtai-auto-text-optimization-warning').length > 0 ){            
                $('.wtai-auto-text-optimization-warning').each(function () {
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

                    if( $(this).hasClass('wtai-show-warning') ){
                        $(this).tooltipster('enable');
                    } else {
                        $(this).tooltipster('disable');
                    }
                });
            }
        }
        catch (err) {
        }
    }

    // Event to render freemium popup
    $(document).on('wtai_load_cron_auto_transfer_ko_tooltip.wtai', function(e){
        e.stopImmediatePropagation();

        initializeToolTipForAutoTransferKO();
    });

    // Close cannibalization notice.
    $(document).on('click.wtai', '.wtai-cannibalization-notice .notice-dismiss', function(){
        $('.wtai-cannibalization-notice').remove();

        $(window).trigger('resize');
    });

    $(document).on('click.wtai', '.wtai-send-review-notice .notice-dismiss', function(){
        $('.wtai-send-review-notice').remove();

        if( $('.wtai-cart-install-wrapper.wtai-settings-setup').length > 0 ){
            $('.wtai-cart-install-wrapper.wtai-settings-setup').removeClass('wtai-has-notice-message');
        }

        $(window).trigger('resize');

        var wtaiNonce = $(this).closest('.wtai-send-review-notice').attr('data-nonce');

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_COMMON_OBJ.ajaxUrl,
            data: {
                action: 'wtai_close_submit_review_notice',
                wtai_nonce: wtaiNonce,
            },
            success: function() {
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    });

    $(document).on('click.wtai', '.wtai-first-visit-notice .notice-dismiss', function(){
        $('.wtai-first-visit-notice').remove();

        $(window).trigger('resize');

        var wtaiNonce = $(this).closest('.wtai-first-visit-notice').attr('data-nonce');

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_COMMON_OBJ.ajaxUrl,
            data: {
                action: 'wtai_close_first_visit_notice',
                wtai_nonce: wtaiNonce,
            },
            success: function() {
            },
            error: handleAjaxError,
            complete: function() {
                // Clear references
                this.xhr = null;
            }
        });
    });

    jQuery(document).on('wtai.click', '.wtai-negative-keywod-link-wrap a.wtai-disabled', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();
    });

    // Close cannibalization notice.
    $(document).on('click.wtai', '.wtai-request-id-filter-not-found-notice .notice-dismiss', function(){
        $('.wtai-request-id-filter-not-found-notice').remove();

        $(window).trigger('resize');
    });  

    // Add this function to properly abort and clear AJAX requests
    function clearAjaxRequests() {
    }

    // Add this function to properly clear timers
    function clearTimers() {
        wtaiSetTimeoutArray.forEach(timer => {
            if (timer) {
                clearTimeout(timer);
                timer = null;
            }
        });
    }

    function handleAjaxError(jqXHR, textStatus, errorThrown) {
        if (textStatus == 'abort') {
            return; // Lets not clear the ajax when aborting request.
        }
        
        if (textStatus !== 'abort') {
            console.log('AJAX Error:', textStatus, errorThrown);
        }
        // Cleanup any related resources
        clearAjaxRequests();
    }

    // Add this to properly remove event listeners
    function cleanupEventHandlers() {
        $(document).off('.wtai'); // Remove all namespaced events
        $(window).off('.wtai');
    }

    function cleanupWindowObjects() {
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
        wtaiSetTimeoutArray = [];
    }

    $(window).on('beforeunload', destroyWTAI);
});

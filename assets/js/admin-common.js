/* jshint -W065 */
/* jshint -W117 */

jQuery( document ).ready( function( $ ){
  
    /*Prevent 0 and Negative values. Min should not equal or more thanks Max, Max should not less than or equal to min*/

    $( document ).on( 'keydown', '.specs-input.min-text, .specs-input.max-text', function( e ) {
        // Check if the pressed key is not a number (0-9)
        if (e.which === 190 || e.which === 110) {
            e.preventDefault(); // Prevent non-numeric characters from being entered
        }
    });

    $(document).on('blur','.specs-input', function() {
        var value = parseInt( $(this).val() );

        var minvalue = parseInt( $(this).closest('.input-group').find('input').attr('data-mintext') );
        var maxvalue = parseInt( $(this).closest('.input-group').find('input').attr('data-maxtext') );

        var max_input = parseInt( $(this).closest('.button-text-length').find('.max-text').val() );
        var min_input = parseInt( $(this).closest('.button-text-length').find('.min-text').val() );
        
        if( isNaN( max_input ) ){
            max_input = 0;
        }

        if( isNaN( min_input ) ){
            min_input = 0;
        }

        if( isNaN( value ) ){
            value = 0;
        }

        var adjusted_value = 0;

        if ( $(this).val().indexOf('-') !== -1 ) {
            if ($(this).hasClass('min-text')) {
                if ( value >= minvalue ) {
                    if( value > max_input || value === max_input) {
                        adjusted_value = max_input - 1;
                        $(this).val(adjusted_value);
                    }
                } else {
                    $(this).val(minvalue);
                }
            } else if ($(this).hasClass('max-text')) {
                if( value > maxvalue ) {
                    $(this).val(maxvalue);
                } else {
                    if( value <= min_input ){
                        adjusted_value = min_input + 1;
                        $(this).val(adjusted_value);
                    }
                }
            }
        }
       
        if ($(this).hasClass('min-text')) {
            if ( value >= minvalue ) {
                if( value > max_input || value === max_input) {
                    adjusted_value = max_input - 1;
                    $(this).val(adjusted_value);
                }
            } else {
                $(this).val(minvalue);
            }
        } else if ($(this).hasClass('max-text')) {
            if( value > maxvalue ) {
                $(this).val(maxvalue);
            } else {
                if( value <= min_input ){
                    adjusted_value = min_input + 1;
                    $(this).val(adjusted_value);
                }
            }
        }

        //trgigger change event
        if( $('.single-product-max-length').length ){
            $('.single-product-max-length').trigger('change');
        }

        if( $('.bulk-product-max-length').length ){
            $('.bulk-product-max-length').trigger('change');
        }
    });
    
    $(document).on('click','.settings-setup #submit', function() {
        var hasMaxExcess = true;
        $('.button-text-length input').each(function() {
            var value = $(this).val();
            if ( value > 9999 ) {
                hasMaxExcess = false;
            }
        });

        return hasMaxExcess;

    });

    // Plus button click event
    $(document).on('click', '.txt-plus', function(){
        var maxvalue = $(this).closest('.input-group').find('input').attr('data-maxtext');
        var input = $(this).closest('.input-group').find('input');
        var value = parseInt(input.val());
        var $max_input = $(this).closest('.button-text-length').find('.max-text');

        if( $(this).hasClass('noactivity') ) {
            input.val(value + 1);
        } else {    
            // Increment the value
            if ( input.hasClass('min-text') && parseInt( $max_input.val() ) > value ) {
                console.log( 'plus of min: ' + value + ' : ' + $max_input.val() );
                if( ( value + 1 ) !== parseInt( $max_input.val() ) ){
                    input.val(value + 1);
                }
                
            } else if ( input.hasClass('max-text') &&  value < maxvalue ) {
                console.log( 'plus of max: ' + value + ' : ' + $max_input.val() );
                input.val(value + 1);
            }
        }
        set_data_newvalues();

        input.trigger('change');
    });
  
    // Minus button click event
    $(document).on('click', '.txt-minus', function(){
        var $min_input = $(this).closest('.button-text-length').find('.min-text');
        var minvalue = $(this).closest('.input-group').find('input').attr('data-mintext');
        var input = $(this).closest('.input-group').find('input');
        var value = parseInt(input.val());
        if( $(this).hasClass('noactivity') ) {
            if ( value > 1 ) {
                input.val(value - 1);
            }
            
        } else {
            // Decrement the value, but ensure it stays non-negative
            if ( input.hasClass('max-text') && value > parseInt( $min_input.val() ) ) {
                console.log( 'minus of max: ' + value + ' : ' + parseInt($min_input.val() ) );
                if( ( value - 1 ) !== parseInt( $min_input.val() ) ){
                    input.val(value - 1);
                }
            } else if ( input.hasClass('min-text') && value > minvalue) {
                console.log( 'minus of min: ' + value + ' : ' + parseInt($min_input.val() ) );
                input.val(value - 1);
            }
        }
        set_data_newvalues();

        input.trigger('change');
    });

    function new_setting_values(){
        var types_prod_item = [];
        $('.card-container-wrapper').find('.product-item').each(function() {
        var cb = $(this).find('.product-cb');
        if ( true === cb.is(':checked') ) {
            var value = cb.val();
            types_prod_item.push(value);
        }
        });
        var types_prod_attr_item = [];
        $('.card-container-wrapper').find('.product-attr-item').each(function() {
            var cb = $(this).find('.product-attr-cb');
            if ( true === cb.is(':checked') ) {
                var value = cb.val();
                types_prod_attr_item.push(value);
            }
        });

        var prod_desc_min = $('#wtai_installation_product_description_min').val();
        var prod_desc_max = $('#wtai_installation_product_description_max').val();
        
        var prod_excerpt_min = $('#wtai_installation_product_excerpt_min').val();
        var prod_excerpt_max = $('#wtai_installation_product_excerpt_max').val();

        var prod_item = '';
        var prod_attr_item = '';
        if( types_prod_item.length > 0 ) {
            prod_item = types_prod_item.join(',') + ',' ;
        } 
        if ( types_prod_attr_item.length > 0 ) {
            prod_attr_item = types_prod_attr_item.join(',') + ',';
        }

        selected_options = prod_item + prod_attr_item + prod_desc_min + ',' + prod_desc_max + ',' + prod_excerpt_min + ',' + prod_excerpt_max;
        var genpopup = '';
        var types_new_values = '';
        if( $('#dont_show_bulk_generate_popup').is(':checked' ) ) {
            genpopup = 1;
            types_new_values = selected_options + ',' + genpopup;
        } else {
            types_new_values = selected_options;
        }
        
        return types_new_values;
    }
    
    function set_data_newvalues(){
        var types_new_value = new_setting_values();
        $('#types_orig_values').attr('data-newvalues', types_new_value);
    }

    $(document).on('click', '#frmWTAsetting input:not([type="submit"])', function() {
        set_data_newvalues();
    });


   $(document).on('click', function(event) {
        var form = $('#frmWTAsetting'); // Replace 'yourFormId' with the actual ID of your form
        var clickedElement = event.target;
        // Check if the clicked element is not within the form
        if (!form.is(clickedElement) && !form.has(clickedElement).length) {
            var types_orig_values = $('#types_orig_values').val();
            var types_new_values = $('#types_orig_values').attr('data-newvalues');
            if( 'undefined' !== typeof types_new_values  && types_orig_values !== types_new_values ) {
                var link = $(clickedElement).closest('li').find('a').attr('href');

                $('.exit-edit-leave').attr('data-href', link);
                $('#wpbody-content').addClass('overlayDiv');
                $('#frmWTAsetting .loader-generate#product-edit-cancel').show();
                return false;
            } 
        } 
    });

    var form = $('#frmWTAsetting'); 
    var typesOrigValues = $('#types_orig_values').val();
    localStorage.setItem('typesOrigValues', typesOrigValues);

    // Variable to track if the submit button was clicked
    var submitButtonClicked = false;

    form.on('submit', function() {
        submitButtonClicked = true;
    });

    $(window).on('beforeunload', function(event) {
        var storedOrigValues = localStorage.getItem('typesOrigValues');
        var typesNewValues = $('#types_orig_values').attr('data-newvalues');

        // Check if the condition is met or if the back or refresh button is clicked
        if ((typeof typesNewValues !== 'undefined' && storedOrigValues !== typesNewValues) || event.originalEvent === undefined) {
            if (submitButtonClicked) {
                // Submit button clicked, allow default behavior
                return;
            } else {
                
                // Back or refresh button clicked, prevent default behavior
                //$('#frmWTAsetting .loader-generate').show();
                event.preventDefault();
                event.stopImmediatePropagation();
                return false;
            }
        }

        // Clear the stored form values from local storage
        localStorage.removeItem('typesOrigValues');
    });



    $(document).on('click', '#frmWTAsetting #product-edit-cancel .exit-edit-cancel', function() {
        $('#wpbody-content').removeClass('overlayDiv');
        $('#frmWTAsetting .loader-generate').hide();
    });
    
    $(document).on('click', '#frmWTAsetting #product-edit-cancel .exit-edit-leave', function() {
        $('#wpbody-content').removeClass('overlayDiv');
        $(window).off('beforeunload');
        $(this).addClass('disabled');
        var link = $(this).attr('data-href');
        if( link ) {
            $('#frmWTAsetting .loader-generate').hide(); 
            window.location.href = link;
        } else {
            $('#frmWTAsetting .loader-generate').hide(); 
        }
    });

    $(document).on('click', '.product-cb-all', function() {
        var cb_id = $(this).attr('id');
        var cb = $(this);
        var checked = cb.is(':checked');
        
        if( cb.hasClass('disabled') ){
            return false;
        } 
        console.log('cb all click ' + cb_id);

        $(this).closest('.product_all_trigger').find('input:not(.product-cb-all)').removeClass('warning');

        if( checked ){
            $(this).closest('.product_all_trigger').find('input:not(.product-cb-all)').each(function(){
                if( $(this).is(':disabled') ){
                    
                }
                else{
                    $(this).prop('checked', true);
                }
            });

            
            $(this).closest('.product_all_trigger').find('input:not(.product-cb-all)').removeAttr('style');
            $(this).closest('.product_all_trigger').find('input:not(.product-cb-all)').removeClass('warning');
        } 
        else {
            if( 'select_all_audiences' !== cb_id && 'select_all_attr' !== cb_id ){
                $(this).closest('.product_all_trigger').find('input:not(.product-cb-all)').addClass('warning');
            }
            
            $(this).closest('.product_all_trigger').find('input:not(.product-cb-all)').prop('checked', false);
        }

        var parentWrapper = '';
        if( $('.writetext-table-list-wrapper').length ){
            parentWrapper = '#TB_window.modal_generate';
        }
        else if( $('.wrap.cart-install-wrapper').length ){
            parentWrapper = '.wrap.cart-install-wrapper';
        }

        if( '' !== parentWrapper ){
            set_disallowed_combinations( parentWrapper );
        }       

        if ( !$('#TB_ajaxContent').length ) {
            set_data_newvalues();
        }
    });

    //check if all siblings are checked
    $(document).on('click', '.product_all_trigger input:not(.product-cb-all)', function(){
        var cb = $(this);
        var checked = cb.is(':checked');
        var count = cb.closest('.product_all_trigger').find('input:not(.product-cb-all):checked').length;
        
        if( cb.hasClass('disabled') ){
            return false;
        } 
       
        // console.log(count);
        if( $('.thickbox-loading').length > 0 && count > 0 ) {
            $(this).closest('.product_all_trigger').find('input:not(.product-cb-all)').removeClass('warning');
        } else {
            if( $(this).hasClass('product-audiences-cb') || $(this).hasClass('product-attr-cb') ){
                //skip audience and attribute
            }
            else{
                if( count <= 0 ){
                    $(this).closest('.product_all_trigger').find('input:not(.product-cb-all)').addClass('warning');
                }
                else{
                    $(this).closest('.product_all_trigger').find('input:not(.product-cb-all)').removeClass('warning');
                }
            }
        }

        if( checked ) {
            var all_checked = true;
            cb.closest('.product_all_trigger').find('input:not(.product-cb-all)').each(function() {
                if( false === $(this).is(':checked') ) {
                    all_checked = false;
                }
            });
            if( all_checked ) {
                cb.closest('.product_all_trigger').find('.product-cb-all').prop('checked', true);
            } 
        } else {
            cb.closest('.product_all_trigger').find('.product-cb-all').prop('checked', false);
        }   
        if ( !$('#TB_ajaxContent').length ) {
            set_data_newvalues();
        }
    });
    
    //on load check if all siblings are checked
    $('.product_all_trigger input:not(.product-cb-all)').each(function() {
        var cb = $(this);
        var checked = cb.is(':checked');
        if( checked ) {
            var all_checked = true;
            cb.closest('.product_all_trigger').find('input:not(.product-cb-all)').each(function() {
                if( false === $(this).is(':checked') ) {
                    all_checked = false;
                }
            });
            if( all_checked ) {
                cb.closest('.product_all_trigger').find('.product-cb-all').prop('checked', true);
            }   
        } else {
            cb.closest('.product_all_trigger').find('.product-cb-all').prop('checked', false);
        }   
    });    

    var userAgent = navigator.userAgent.toLowerCase();

    // Check for Windows
    if (userAgent.indexOf('win') > -1) {
        $('html').addClass('windows');
    }

    // Check for macOS
    if (userAgent.indexOf('mac') > -1) {
        $('html').addClass('macos');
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

    function set_disallowed_combinations( parentElement ){
        var parent = $( parentElement );

        if( ! parent.length ){
            return;
        }

        var disallowed_combinations = WTAI_COMMON_OBJ.disallowedCombinations;

        var checked_ids = [];

        //applies to tones and audiences
        if( parent.find('.product-tonestyles-container input[type="checkbox"]').length ){
            parent.find('.product-tonestyles-container input[type="checkbox"]').each(function(){
                if( 'wtaCustom' != $(this).val() && $(this).is(':checked') ){
                    checked_ids.push( $(this).val() );
                }
            });
        }

        //applies to style
        if( parent.find('.product-tonestyles-container input[type="radio"]').length ){
            parent.find('.product-tonestyles-container input[type="radio"]').each(function(){
                if( 'wtaCustom' != $(this).val() && $(this).is(':checked') ){
                    checked_ids.push( $(this).val() );
                }
            });
        }

        parent.find('.product-tonestyles-container input[type="checkbox"]').closest('label').removeClass('disabled-label');
        parent.find('.product-tonestyles-container input[type="checkbox"]').prop('disabled', false);

        parent.find('.product-tonestyles-container input[type="radio"]').closest('label').removeClass('disabled-label');
        parent.find('.product-tonestyles-container input[type="radio"]').prop('disabled', false);

        //disable the tooltip first
        if( parent.find('.tooltip-generate-filter').hasClass('tooltipstered') ) {
            parent.find('.tooltip-generate-filter').each(function(){
                $(this).tooltipster('disable');
            });
        }

        $.each(disallowed_combinations, function( index, combinationData ){
            var selectedCombinations = [];
            var disabledCombinations = [];
            var combinations = combinationData.combination;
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
            
            if( selectedCombinations.length === shouldDisableLength && disabledCombinations.length ){
                $.each(disabledCombinations, function( index3, combinationDisable ){
                    var combID = combinationDisable.id;
                    var combType = combinationDisable.type.toLowerCase();

                    console.log(combType);
    
                    if( 'tone' === combType ){
                        if( parent.find('.product-tonestyles-container .product-tones-wrap input[type="checkbox"]').length ){
                            parent.find('.product-tonestyles-container .product-tones-wrap input[type="checkbox"]').each(function(){
                                if( combID === $(this).val() ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');

                                    var $inputcb = $(this);
                                    setTimeout( function(){
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 100 );
                                }
                            });
                        }
                    }
                    else if( 'style' === combType ){
                        if( parent.find('.product-tonestyles-container input[type="radio"]').length ){
                            parent.find('.product-tonestyles-container input[type="radio"]').each(function(){
                                if( combID === $(this).val() ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');

                                    var $inputcb = $(this);
                                    setTimeout( function(){
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 100 );
                                }
                            });
                        }
                    }
                    else if( 'audience' === combType ){
                        if( parent.find('.product-tonestyles-container .product-tones-wrap .product-audiences-wrap input[type="checkbox"]').length ){
                            parent.find('.product-tonestyles-container .product-tones-wrap .product-audiences-wrap input[type="checkbox"]').each(function(){
                                if( combID === $(this).val() ){
                                    $(this).prop('checked', false);
                                    $(this).prop('disabled', true);
                                    $(this).closest('label').addClass('disabled-label');

                                    var $inputcb = $(this);
                                    setTimeout( function(){
                                        $inputcb.closest('label').tooltipster('enable');
                                    }, 100 );
                                }
                            });
                        }
                    }
                });
            }
        });
    }

    function get_countries(){
        var countries = window.WTAI_COUNTRY_OPTIONS;
        var countries_filtered = countries;

        $('.selected-items .item').each(function(){
            var dataValue = $(this).attr('data-value');

            countries_filtered = countries_filtered.filter(function(item) {
                return item.value !== dataValue;
            });
        });

        return countries_filtered;
    }

    // Function to move selected items to the target div
    function moveSelectedItems() {
        var $items = selectize.$control.find('.item');
        var $targetDiv = $('.wta-country-selection-dropdown-inner-wrap-selected .selected-items');

        $items.each(function(index, item) {
            $targetDiv.append(item);
        });
    }

    var country_select = null;
    if( $('.wta-localized-country-dropdown').length ){
        // Initialize Selectize
        var $select = $('.wta-localized-country-dropdown').selectize({
            onChange: function(value) {
                // Move selected items to the target div
                var $targetDiv = $('.wta-country-selection-dropdown-inner-wrap-selected .selected-items');
                var selectize = this;
                value.forEach(function(itemValue) {
                    var $item = selectize.getItem(itemValue);
                    $targetDiv.append($item);
                });
                
                var newSelect = '';
                $targetDiv.find('div').each(function() {
                    var dataValue = $(this).data('value');
                    var dataName = $(this).text();
                    newSelect += '<option value="' + dataValue + '" selected="selected">' + dataName + '</option>';
                });
                $('#wta-localized-country-dropdown').html(newSelect);
                if ($('.selected-items').find('div').length ) {
                    $('.selected-items').parent().removeClass('empty');
                }   
            },
            onItemAdd : function() {
                $('.wta-country-selection-dropdown-wrap .selectize-input').removeClass('error-required');
                
                var selectize = this;
                selectize.close();
            }
        });

        var selectize = $select[0].selectize;

        // Call the function to move selected items after the page has loaded
        moveSelectedItems();        
        
        // Assuming a click event on the selected-items container
        $('.selected-items').on('click', 'div', function() {
            // Remove the clicked div.
            $(this).remove();
           
            var $select = $('#wta-localized-country-dropdown');
            var selectize = $select[0].selectize;
            selectize.clear();
            selectize.clearOptions();
            selectize.refreshOptions(); // Refresh the dropdown.
            selectize.refreshItems(); // Refresh the selected items.
            
            /* Add options and item and then refresh state*/                    
            selectize.addOption(get_countries());
           
            selectize.refreshState();      

            // Check if .selected-items is empty and add a class if it is.
            if ($('.selected-items').find('div').length === 0) {
                $('.selected-items').parent().addClass('empty');
            } else {
                $('.selected-items').parent().removeClass('empty');
            }
        });

        var inputField = $select[0].selectize.$control_input;

        inputField.on('input', function() {
            // Check if the input is not empty.
            if (inputField.val().trim() !== '') {
                // Hide the placeholder
                $('.select-placeholder').hide();
            } else {
                // Show the placeholder.
                $('.select-placeholder').show();
            }
        });
        inputField.on('blur', function() {
            // Check if the input is empty on blur.
            if (inputField.val().trim() === '') {
              // Show the placeholder.
              $('.select-placeholder').show();
            }
        });
        $('.select-placeholder').on('click', function() { 
            // Focus the input field.
            inputField.focus();
        });
    }

    $('.wta-country-selection-cta').on('click', function(){
        var countries = $('#wta-localized-country-dropdown').val();

        $('.wta-country-selection-dropdown-wrap .selectize-input').removeClass('error-required');
        if( countries.length <= 0 ){
            $('.wta-country-selection-dropdown-wrap .selectize-input').addClass('error-required');
            return;
        }

        var wtai_nonce = $('#wtai-country-nonce').val();

        $.ajax({
            type: 'POST',
            dataType: 'JSON',
            url: WTAI_OBJ.ajax_url,
            data: {
                action: 'wtai_save_localized_countries',
                countries: countries,
                wtai_nonce: wtai_nonce,
            },
            success: function() {
                show_hide_country_localized_popup( 'hide' );

                location.reload();
            }
        });
    });

    function show_hide_country_localized_popup( status_display ){
        if( 'hide' === status_display ){
            $('.wta-country-selection-popup-overlay').removeClass('shown');
            $('.wta-country-selection-popup-wrap').removeClass('shown');

            // Reload list.
            $('.selected-items').html('');
            var countries = window.WTAI_COUNTRY_SELECTED;
            $.each(countries, function( index, item ){
                $('.selected-items').append( '<div class="item" data-value="' + item.value + '">' + item.text + '</div>' );
            });

            var $select = $('#wta-localized-country-dropdown');
            var selectize = $select[0].selectize;
            selectize.clear();
            selectize.clearOptions();
            selectize.refreshOptions(); // Refresh the dropdown.
            selectize.refreshItems(); // Refresh the selected items.
            
            /* Add options and item and then refresh state*/                    
            selectize.addOption(get_countries());
           
            selectize.refreshState();
        }
        else{
            $('.wta-country-selection-popup-overlay').addClass('shown');
            $('.wta-country-selection-popup-wrap').addClass('shown');
        }
    } 

    $('.wta-country-global').on('click', function(){
        show_hide_country_localized_popup( 'show' );
    });

    $('.wta-country-selection-popup-overlay.close-on-click, .wta-country-selection-close').on('click', function(){
        show_hide_country_localized_popup( 'hide' );
    });

    $('.wta-country-count-placeholder').on('click', function(){
        if( country_select != null ){
            country_select[0].selectize.$control.show();
        }
    });

    $(document).on('click', 'div.selectize-input div.item', function() {
        // 1. Get the value.
        var selectedValue = $(this).attr('data-value');
        // 2. Remove the option.
        country_select[0].selectize.removeItem(selectedValue);
        country_select[0].selectize.refreshItems();
        country_select[0].selectize.refreshOptions();
    });

    
    $(document).on('click', '.wta-premium-wrap, .wta-ad-cta', function( e ){
        e.preventDefault(); 

        $('.wta-premium-modal-overlay-wrap').removeClass('shown');
        $('.wta-premium-modal-wrap').removeClass('shown');

        $('.wta-premium-modal-overlay-wrap').addClass('shown');
        $('.wta-premium-modal-wrap').addClass('shown');
    });

    $(document).on('click', '.wta-premium-modal-overlay-wrap, .wta-pm-close-ico', function( e ){
        e.preventDefault(); 

        $('.wta-premium-modal-overlay-wrap').removeClass('shown');
        $('.wta-premium-modal-wrap').removeClass('shown');
    });

    //initial load of premium blocks
    handle_body_premium_class( WTAI_OBJ.is_premium );

    function handle_body_premium_class( is_premium ){
        console.log("handle is premium body " + is_premium );

        if( is_premium == '1' ){
            //body global flex class
            $('body').removeClass('wta-premium-badge-displayed');
        }
        else{
            //body global flex class
            $('body').addClass('wta-premium-badge-displayed');
        }
    }

    if( WTAI_OBJ.is_premium == '0' ){
        $("#wta-featured-product-image").prop("disabled", true);
    }
    else{
        $("#wta-featured-product-image").prop("disabled", false);
    }
});

/* jshint -W065 */
/* jshint -W117 */

jQuery( document ).ready( function( $ ){
    var lastSelectedVoiceStyleBulk = 'general';
    var lastSelectedVoiceStyleSingle = 'general';

    function set_disallowed_combinations_bulk(){
        $(document).trigger('wtaiSetDisallowedCombinationsBulk');
    }

    function set_disallowed_combinations_single(){
        $(document).trigger('wtai_set_disallowed_combinations_single');
    }

    /* START: Training Mode: Bulk */
    $( document ).on('change click', '.wtai-bulk-trained-ai-model-select', function(){
        $(this).removeClass('wtai-error');
        
        handleBulkVoiceStyleSelection( $(this), 'trained-ai-model' );
    });

    $( document ).on('change', '.wtai-bulk-voice-type-radio', function(){
        var section_wrap = $(this).closest('.wtai-bulk-voice-style-wrap');

        var type = $(this).val();
        if( type == 'general' ){
            var types = ['styles', 'tones', 'audiences'];
            restoreGeneralVoiceStyleSelectionsBulk( section_wrap, types );
        }
        
        handleBulkVoiceStyleSelection( $(this), type );
    });

    $( document ).on('click', '.wtai-bulk-voice-style-type-clicker-wrap', function(){
        var section_wrap = $(this).closest('.wtai-bulk-voice-style-wrap');
        var main_wrap = $(this).closest('.wtai-bulk-voice-style-type-wrap');
        var type = $(this).attr('data-type');

        if( main_wrap.hasClass('wtai-empty-trained-ai-model-wrap') || main_wrap.hasClass('wtai-bulk-voice-style-active') ){
            return;
        }
        
        if( type == 'general' ){
            var types = ['styles', 'tones', 'audiences'];
            restoreGeneralVoiceStyleSelectionsBulk( section_wrap, types );
        }
        
        handleBulkVoiceStyleSelection( $(this), type );
    });

    $( document ).on('change', '.wtai-bulk-voice-style-general-wrap .wtai-product-cb-all, .wtai-bulk-voice-style-general-wrap .wtai-product-cb', function(){
        var type = 'all';
        var types = ['styles', 'tones', 'audiences'];
        if( $(this).attr('data-type') != '' ){
            type = $(this).attr('data-type');

            if( type == 'custom-style' || type == 'style' ){
                type = 'styles';
            }

            if( type == 'custom-tone' || type == 'tone' ){
                type = 'tones';
            }

            // Remove from types the type
            types = types.filter(function(t){
                return t != type;
            });
        }

        var section_wrap = $(this).closest('.wtai-bulk-voice-style-wrap');

        if( lastSelectedVoiceStyleBulk != 'general' ){
            types = ['styles', 'tones', 'audiences'];
            restoreGeneralVoiceStyleSelectionsBulk( section_wrap, types );
        }        

        setBulkTempToneStyleSelections();

        handleBulkVoiceStyleSelection( $(this), 'general' );
    });   

    $( document ).on('blur click', '.wtai-bulk-voice-style-general-wrap .wtai-custom-style-text, .wtai-bulk-voice-style-general-wrap .wtai-custom-tone-text, .wtai-bulk-voice-style-general-wrap .wtai-custom-tone-cb, .wtai-bulk-voice-style-general-wrap .wtai-custom-style-cb', function(){
        var type = 'all';
        var types = ['styles', 'tones', 'audiences'];
        if( $(this).attr('data-type') != '' ){
            type = $(this).attr('data-type');

            if( type == 'custom-style' || type == 'style' ){
                type = 'styles';
            }

            if( type == 'custom-tone' || type == 'tone' ){
                type = 'tones';
            }

            // Remove from types the type
            types = types.filter(function(t){
                return t != type;
            });
        }

        var section_wrap = $(this).closest('.wtai-bulk-voice-style-wrap');

        if( lastSelectedVoiceStyleBulk != 'general' ){
            types = ['styles', 'tones', 'audiences'];
            restoreGeneralVoiceStyleSelectionsBulk( section_wrap, types );
        }        

        setBulkTempToneStyleSelections();

        handleBulkVoiceStyleSelection( $(this), 'general' );
    });    

    function handleBulkVoiceStyleSelection( elem, type = 'general' ){
        lastSelectedVoiceStyleBulk = type;

        $('.wtai-bulk-trained-ai-model-select').removeClass('wtai-error');

        var parent = elem.closest('.wtai-bulk-voice-style-type-wrap');
        parent.find('.wtai-bulk-voice-type-radio').prop('checked', true);

        var section_wrap = elem.closest('.wtai-bulk-voice-style-wrap');

        $('.wtai-bulk-voice-style-type-wrap').removeClass('wtai-bulk-voice-style-active');

        parent.addClass('wtai-bulk-voice-style-active');

        //console.log( 'type: ' + type + ' parent length: ' + parent.length + ' section wrap length: ' + section_wrap.length );

        if( type == 'trained-ai-model' ){
            // Reset general selections.
            section_wrap.find('.wtai-product-cb-all').prop('checked', false);
            section_wrap.find('.wtai-product-styles-cb').prop('checked', false);
            section_wrap.find('.wtai-product-tones-cb').prop('checked', false);
            section_wrap.find('.wtai-product-audiences-cb').prop('checked', false);
            section_wrap.find('.wtai-custom-style-cb').prop('checked', false);
            section_wrap.find('.wtai-custom-tone-cb').prop('checked', false);
            section_wrap.find('.wtai-custom-style-text').val('');
            section_wrap.find('.wtai-custom-tone-text').val('');

            section_wrap.find('.wtai-product-cb-all').removeClass('warning');
            section_wrap.find('.wtai-product-styles-cb').removeClass('warning');
            section_wrap.find('.wtai-product-tones-cb').removeClass('warning');
            section_wrap.find('.wtai-product-audiences-cb').removeClass('warning');
            section_wrap.find('.wtai-custom-tone-cb').removeClass('warning');
            section_wrap.find('.wtai-custom-tone-text').removeClass('warning');
            section_wrap.find('.wtai-custom-style-cb').removeClass('warning');
            section_wrap.find('.wtai-custom-style-text').removeClass('warning');
            section_wrap.find('.wtai-custom-style-text').removeAttr('style');
            section_wrap.find('.wtai-custom-tone-text').removeAttr('style');
            section_wrap.find('.wtai-product-cb-all').removeAttr('style');
            section_wrap.find('.wtai-product-styles-cb').removeAttr('style');
            section_wrap.find('.wtai-product-tones-cb').removeAttr('style');

            //set disabled combination
            setTimeout(function () {
                set_disallowed_combinations_bulk();
            }, 500);
        } else {
            // Reset trained AI model selections.            
            section_wrap.find('.wtai-bulk-trained-ai-model-select').val('0');
        }
    }

    function restoreGeneralVoiceStyleSelectionsBulk( section_wrap, types = '' ){        
        
        //console.log('restoreGeneralVoiceStyleSelectionsBulk', types);

        var selected_style = $('#wtai-bulk-current-voice-style').val();
        var selected_tones = $('#wtai-bulk-current-voice-tone').val().split(',');
        var selected_audience = $('#wtai-bulk-current-voice-audience').val().split(',');
        var custom_style_text = $('#wtai-bulk-current-custom-style-text').val();
        var custom_tone_text = $('#wtai-bulk-current-custom-tone-text').val();

        if( types.includes('styles') ){
            if( custom_style_text != '' ){
                section_wrap.find('.wtai-custom-style-text').val(custom_style_text);
                section_wrap.find('.wtai-custom-style-cb').prop('checked', true);
            } else {
                section_wrap.find('.wtai-custom-style-cb').prop('checked', false);

                section_wrap.find('.wtai-product-styles-cb[value="' + selected_style + '"]').prop('checked', true);
            }
        }

        if( types.includes('tones') ){
            if( custom_tone_text != '' ){
                section_wrap.find('.wtai-custom-tone-text').val(custom_tone_text);
                section_wrap.find('.wtai-custom-tone-cb').prop('checked', true);
            } else {
                section_wrap.find('.wtai-custom-tone-cb').prop('checked', false);

                selected_tones.forEach(function(tone){
                    section_wrap.find('.wtai-product-tones-cb[value="' + tone + '"]').prop('checked', true);
                });
            }            
        }

        if( types.includes('audiences') ){
            selected_audience.forEach(function(audience){
                section_wrap.find('.wtai-product-audiences-cb[value="' + audience + '"]').prop('checked', true);
            });
        }

        setTimeout(function () {
            //console.log('tones checked and count: ' + section_wrap.find('.wtai-product-tones-cb:checked').length + ' of ' + section_wrap.find('.wtai-product-tones-cb').length);

            // Handle for all checkboxes.
            if( section_wrap.find('.wtai-product-tones-cb:checked').length == section_wrap.find('.wtai-product-tones-cb').length ){
                section_wrap.find('.wtai-product-tones-wrap .wtai-product-cb-all').prop('checked', true);
            } else {
                section_wrap.find('.wtai-product-tones-wrap .wtai-product-cb-all').prop('checked', false);
            }

            //console.log('audiences checked and count: ' + section_wrap.find('.wtai-product-audiences-cb:checked').length + ' of ' + section_wrap.find('.wtai-product-audiences-cb').length);

            if( section_wrap.find('.wtai-product-audiences-cb:checked').length == section_wrap.find('.wtai-product-audiences-cb').length ){
                section_wrap.find('.wtai-product-audiences-wrap .wtai-product-cb-all').prop('checked', true);
            } else {
                section_wrap.find('.wtai-product-audiences-wrap .wtai-product-cb-all').prop('checked', false);
            }
        }, 200);

        //set disabled combination
        setTimeout(function () {
            set_disallowed_combinations_bulk();
        }, 500);
    }

    $(document).on('wtaisetBulkTempToneStyleSelections.wtai', function(e){
        e.stopImmediatePropagation();

        setBulkTempToneStyleSelections();
    });

    function setBulkTempToneStyleSelections(){
        var section_wrap = $('.wtai-tb-window-modal-generate .wtai-bulk-voice-style-wrap');

        var custom_style_text = section_wrap.find('.wtai-custom-style-text').val();
        var custom_tone_text = section_wrap.find('.wtai-custom-tone-text').val();
        var brand_voice_id = section_wrap.find('.wtai-bulk-trained-ai-model-select').val();

        if( brand_voice_id !== '0' && brand_voice_id !== '' ){
            custom_style_text = $('#wtai-bulk-current-custom-style-text').val();
            custom_tone_text = $('#wtai-bulk-current-custom-tone-text').val();
        }

        // Get current selections and save in a hidden field.
        var selected_style = '';
        var hasSelectedStyle = false;
        if( section_wrap.find('.wtai-product-styles-cb:checked').length > 0  ){
            selected_style = section_wrap.find('.wtai-product-styles-cb:checked').val();
            hasSelectedStyle = true;
        } else {
            if( custom_style_text != '' ){
                selected_style = '';
                hasSelectedStyle = true;
            }
        }    
            
        var selected_tones = [];
        var hasSelectedTones = false;
        if( section_wrap.find('.wtai-product-tones-cb:checked').length > 0 ){
            section_wrap.find('.wtai-product-tones-cb:checked').each(function(){
                selected_tones.push($(this).val());
                hasSelectedTones = true;
            });
        } else {
            if( custom_tone_text != '' ){
                selected_tones = [];
                hasSelectedTones = true;
            }
        }

        var selected_audience = [];
        section_wrap.find('.wtai-product-audiences-cb:checked').each(function(){
            selected_audience.push($(this).val());
        });      
        
        /*console.log('setBulkTempToneStyleSelections');
        console.log('selected_style', selected_style);
        console.log('selected_tones', selected_tones);
        console.log('selected_audience', selected_audience);
        console.log('custom_style_text', custom_style_text);
        console.log('custom_tone_text', custom_tone_text);*/

        if( hasSelectedStyle ){
            $('#wtai-bulk-current-voice-style').val(selected_style);
        }
        
        if( hasSelectedTones ){
            $('#wtai-bulk-current-voice-tone').val(selected_tones.join(','));
        }
        
        $('#wtai-bulk-current-voice-audience').val(selected_audience.join(','));

        if( selected_style != '' && custom_style_text != '' ){
            $('#wtai-bulk-current-custom-style-text').val('');
        } else {
            $('#wtai-bulk-current-custom-style-text').val(custom_style_text);
        }

        if( selected_tones.length > 0 && custom_tone_text != '' ){
            $('#wtai-bulk-current-custom-tone-text').val('');
        } else {
            $('#wtai-bulk-current-custom-tone-text').val(custom_tone_text);
        }
    }

    $(document).on('wtaiResetBulkVoiceStyle.wtai', function(e){
        e.stopImmediatePropagation();

        $('.wtai-tb-window-modal-generate .wtai-bulk-voice-type-radio[value="general"]').trigger('change');

        $('.wtai-bulk-voice-style-general-wrap').addClass('wtai-bulk-voice-style-active');
    });
    /* END: Training Mode: Bulk */

    /* START: Training Mode: Single */
    $( document ).on('change click', '.wtai-single-trained-ai-model-select', function(){
        $(this).removeClass('wtai-error');
        handleSingleVoiceStyleSelection( $(this), 'trained-ai-model' );
    });

    $( document ).on('change', '.wtai-single-voice-style-radio', function(){
        var section_wrap = $(this).closest('.wtai-wp-filter');

        section_wrap.find('.wtai-single-trained-ai-model-select').removeClass('wtai-error');

        var type = $(this).val();
        if( lastSelectedVoiceStyleSingle != 'general' ){
            restoreGeneralVoiceStyleSelectionsSingle( section_wrap );
        }
        
        handleSingleVoiceStyleSelection( $(this), type );
    });

    $( document ).on('change', '.wtai-single-voice-style-wrap .wtai-product-cb, .wtai-single-voice-style-wrap .wtai-input-text-suggested-audiance, .wtai-single-voice-style-wrap .wtai-custom-style-cb, .wtai-single-voice-style-wrap .wtai-custom-tone-cb', function(){
        setSingleTempToneStyleSelections();

        handleSingleVoiceStyleSelection( $(this), 'general' );
    });   

    $( document ).on('blur', '.wtai-single-voice-style-wrap .wtai-custom-style-text, .wtai-single-voice-style-wrap .wtai-custom-tone-text', function(){        
        setSingleTempToneStyleSelections();

        handleSingleVoiceStyleSelection( $(this), 'general' );
    });    

    $( document ).on('click', '.wtai-tone-and-styles-select .wtai-button-label', function(){
        if( lastSelectedVoiceStyleSingle == 'general' ){
            return;
        }

        var section_wrap = $(this).closest('.wtai-wp-filter');

        restoreGeneralVoiceStyleSelectionsSingle( section_wrap );
        handleSingleVoiceStyleSelection( $(this), 'general' );
    }); 

    function handleSingleVoiceStyleSelection( elem, type = 'general' ){
        lastSelectedVoiceStyleSingle = type;

        var parent = elem.closest('.wtai-single-voice-style-wrap');
        parent.find('.wtai-single-voice-style-radio').prop('checked', true);

        if( parent.find('.wtai-single-trained-ai-model-wrap').length > 0 && parent.find('.wtai-single-trained-ai-model-wrap').hasClass('wtai-empty-trained-ai-model-wrap') ){
            return;
        }

        var section_wrap = elem.closest('.wtai-wp-filter');

        $('.wtai-single-voice-style-wrap').removeClass('wtai-single-voice-style-active-wrap');
        parent.addClass('wtai-single-voice-style-active-wrap');

        //console.log( 'type: ' + type );

        if( type == 'trained-ai-model' ){
            // Reset general selections.
            section_wrap.find('.wtai-product-styles-cb').prop('checked', false);
            section_wrap.find('.wtai-product-tones-cb').prop('checked', false);
            section_wrap.find('.wtai-product-audiences-cb').prop('checked', false);
            section_wrap.find('.wtai-custom-style-cb').prop('checked', false);
            section_wrap.find('.wtai-custom-tone-cb').prop('checked', false);
            section_wrap.find('.wtai-custom-style-text').val('');
            section_wrap.find('.wtai-custom-tone-text').val('');
            section_wrap.find('.wtai-input-text-suggested-audiance').val('');
            
            section_wrap.find('.wtai-tone-style-filter-label').html( WTAI_BRAND_VOICE_OBJ.selectPlaceholderText );
            section_wrap.find('.wtai-audience-filter-label').html( WTAI_BRAND_VOICE_OBJ.selectPlaceholderText );

            //set disabled combination
            setTimeout(function () {
                set_disallowed_combinations_single();
            }, 500);
        } else {
            // Reset trained AI model selections.            
            section_wrap.find('.wtai-single-trained-ai-model-select').val('0');

            updateSelectedCountSingle( section_wrap );
        }
    }

    function restoreGeneralVoiceStyleSelectionsSingle( section_wrap ){
        var selected_style = $('#wtai-single-current-voice-style').val();
        var selected_tones = $('#wtai-single-current-voice-tone').val().split(',');
        var selected_audience = $('#wtai-single-current-voice-audience').val().split(',');
        var custom_style_text = $('#wtai-single-current-custom-style-text').val();
        var custom_tone_text = $('#wtai-single-current-custom-tone-text').val();
        var custom_audience_text = $('#wtai-single-current-custom-audience-text').val();

        if( custom_style_text != '' ){
            section_wrap.find('.wtai-custom-style-text').val(custom_style_text);
            section_wrap.find('.wtai-custom-style-cb').prop('checked', true);
        } else {
            if( section_wrap.find('.wtai-custom-style-cb:checked').length > 0 ){
                section_wrap.find('.wtai-product-styles-cb').prop('checked', false);
            } else {
                section_wrap.find('.wtai-product-styles-cb[value="' + selected_style + '"]').prop('checked', true);
            }
        }

        if( custom_tone_text != '' ){
            section_wrap.find('.wtai-custom-tone-text').val(custom_tone_text);
            section_wrap.find('.wtai-custom-tone-cb').prop('checked', true);
        } else {
            if( section_wrap.find('.wtai-custom-tone-cb:checked').length > 0 ){
                section_wrap.find('.wtai-product-tones-cb').prop('checked', false);
            } else {
                selected_tones.forEach(function(tone){
                    section_wrap.find('.wtai-product-tones-cb[value="' + tone + '"]').prop('checked', true);
                });
            }
        }

        if( custom_audience_text != '' ){
            section_wrap.find('.wtai-input-text-suggested-audiance').val(custom_audience_text);
        }        

        selected_audience.forEach(function(audience){
            section_wrap.find('.wtai-product-audiences-cb[value="' + audience + '"]').prop('checked', true);
        });     

        updateSelectedCountSingle( section_wrap );        

        //set disabled combination
        setTimeout(function () {
            set_disallowed_combinations_single();
        }, 500);
    }

    function updateSelectedCountSingle( section_wrap ){
        var custom_tone_text = $.trim(section_wrap.find('.wtai-custom-tone-text').val() || '');
        var custom_style_text = $.trim(section_wrap.find('.wtai-custom-style-text').val() || '');

        var selected_tones_count = 0;
        if( section_wrap.find('.wtai-custom-tone-cb:checked').length > 0 && custom_tone_text != '' ){
            selected_tones_count = section_wrap.find('.wtai-custom-tone-cb:checked').length;
        } else {
            selected_tones_count = section_wrap.find('.wtai-product-tones-cb:checked').length;
        }

        var selected_styles_count = 0;
        if (section_wrap.find('.wtai-custom-style-cb:checked').length > 0 && custom_style_text !== '') {
            selected_styles_count = 1;
        } else {
            selected_styles_count = section_wrap.find('.wtai-product-styles-cb:checked').length;
        }
        
        selected_tones_count += selected_styles_count;

        var selected_audience_count = section_wrap.find('.wtai-product-audiences-cb:checked').length;        

        /*console.log( 'selected_tones_count: ' + selected_tones_count );
        console.log( 'selected_audience_count: ' + selected_audience_count );*/

        section_wrap.find('.wtai-tone-style-filter-label').html( WTAI_BRAND_VOICE_OBJ.selectedPlaceholderText.replace( '%s', '<span class="wtai-button-num">' + selected_tones_count + '</span>' ) );

        if( typeof window.wtaiSyncAudienceFilterLabel === 'function' ){
            window.wtaiSyncAudienceFilterLabel( section_wrap );
        } else {
            section_wrap.find('.wtai-audience-filter-label').html( WTAI_BRAND_VOICE_OBJ.selectedPlaceholderText.replace( '%s', '<span class="wtai-button-num">' + selected_audience_count + '</span>' ) );
        }
    }
    /* END: Training Mode: Single */

    // Event to render suggested audience
    $(document).on('wtaiInitializeVoiceStyleSingle.wtai', function(e){
        e.stopImmediatePropagation();

        var selected_training_model = $('.wtai-single-trained-ai-model-select').val();

        var elem = null;
        var type = '';
        if( selected_training_model == '' || selected_training_model == '0' ){
            type = 'general';
            elem = $('.wtai-single-voice-style-radio[value="general"]');
        } else {
            type = 'trained-ai-model';
            elem = $('.wtai-single-voice-style-radio[value="trained-ai-model"]');            
        }

        handleSingleVoiceStyleSelection( elem, type );
    });

    $(document).on('wtaiResetSingleVoiceStyle.wtai', function(e){
        e.stopImmediatePropagation();

        //console.log('wtaiResetSingleVoiceStyle called?');

        $('.wtai-single-voice-style-radio[value="general"]').trigger('change');
    });

    $(document).on('wtaisetSingleTempToneStyleSelections.wtai', function(e){
        e.stopImmediatePropagation();

        setSingleTempToneStyleSelections();
    });

    function setSingleTempToneStyleSelections(){
        var section_wrap = $('.wtai-wp-filter');

        var custom_style_text = section_wrap.find('.wtai-custom-style-text').val();
        var custom_tone_text = section_wrap.find('.wtai-custom-tone-text').val();
        var custom_audience_text = section_wrap.find('.wtai-input-text-suggested-audiance').val();

        // Get current selections and save in a hidden field.
        var selected_style = section_wrap.find('.wtai-product-styles-cb:checked').val();

        if( section_wrap.find('.wtai-custom-style-cb:checked').length > 0 ){
            selected_style = '';
        }
        
        var selected_tones = [];
        section_wrap.find('.wtai-product-tones-cb:checked').each(function(){
            selected_tones.push($(this).val());
        });

        var selected_audience = [];
        section_wrap.find('.wtai-product-audiences-cb:checked').each(function(){
            selected_audience.push($(this).val());
        });

        /*console.log('setSingleTempToneStyleSelections');
        console.log('selected_style', selected_style);
        console.log('selected_tones', selected_tones);
        console.log('selected_audience', selected_audience);
        console.log('custom_style_text', custom_style_text);
        console.log('custom_tone_text', custom_tone_text);
        console.log('custom_audience_text', custom_audience_text);*/

        $('#wtai-single-current-voice-style').val(selected_style);
        $('#wtai-single-current-voice-tone').val(selected_tones.join(','));
        $('#wtai-single-current-voice-audience').val(selected_audience.join(','));
        $('#wtai-single-current-custom-style-text').val(custom_style_text);
        $('#wtai-single-current-custom-tone-text').val(custom_tone_text);
        $('#wtai-single-current-custom-audience-text').val(custom_audience_text);
    }
});

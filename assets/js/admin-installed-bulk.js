window.WTAIAdminInstalledBulk = window.WTAIAdminInstalledBulk || {
    init: function ($, state) {
        state = state || {};

        function callDependency(name, args) {
            if (typeof state[name] === 'function') {
                return state[name].apply(window, args || []);
            }

            if (typeof window[name] === 'function') {
                return window[name].apply(window, args || []);
            }

            return null;
        }

        function hasAsyncResponseValue(value) {
            if (typeof value === 'undefined' || value === null) {
                return false;
            }

            if ($.isArray(value) || typeof value === 'string') {
                return value.length > 0;
            }

            if (typeof value === 'object') {
                return Object.keys(value).length > 0;
            }

            return true;
        }

        function loadAsyncModals() {
            $('.wtai-bulk-action-option-wrap').addClass('wtai-modal-loading');
            $('.wtai-bulk-action-option-wrap .button.action').prop('disabled', true);

            $('.wtai-cwe-action-button.wtai-cwe-action-button-edit').addClass('disabled_on_edit_button');
            $('.wtai-cwe-action-button.wtai-cwe-action-button-transfer').addClass('disabled_on_edit_button');
            $('.wtai-cwe-action-title').addClass('disabled_on_edit_button');

            $('.wtai-checkbox-dropdown').addClass('wtai-disabled');

            var nonce = $('.wtai-async-modals-placeholder').data('nonce');
            $.ajax({
                url: WTAI_OBJ.ajax_url,
                type: 'POST',
                data: {
                    action: 'wtai_get_async_modals',
                    wtai_nonce: nonce
                },
                success: function (response) {
                    if (response.success) {
                        var default_template_ids = hasAsyncResponseValue(response.default_template_ids) ? response.default_template_ids : {};

                        if (hasAsyncResponseValue(response.modals)) {
                            if (hasAsyncResponseValue(response.modals.bulk_generate_modal)) {
                                $(response.modals.bulk_generate_modal).insertAfter('.wtai-async-modals-placeholder');
                            }

                            if (hasAsyncResponseValue(response.modals.bulk_full_automation_modal)) {
                                $(response.modals.bulk_full_automation_modal).insertAfter('.wtai-async-modals-placeholder');
                            }

                            if (hasAsyncResponseValue(response.modals.bulk_keyword_analysis_modal)) {
                                $(response.modals.bulk_keyword_analysis_modal).insertAfter('.wtai-async-modals-placeholder');
                            }

                            if (hasAsyncResponseValue(response.modals.bulk_transfer_modal)) {
                                $(response.modals.bulk_transfer_modal).insertAfter('.wtai-async-modals-placeholder');
                            }
                        }

                        if (typeof window.wtaiApplyBulkTemplateDefaults === 'function') {
                            window.wtaiApplyBulkTemplateDefaults(default_template_ids, $(document), 'product');
                        }

                        callDependency('initializeToolTipForAutoTransferFullAutomation');
                        callDependency('load_disabled_seo_fields_tooltip');

                        setTimeout(function () {
                            if (hasAsyncResponseValue(response.disallowed_combinations)) {
                                try {
                                    if (!hasAsyncResponseValue(WTAI_FILTER_OBJ.disallowedCombinations)) {
                                        WTAI_FILTER_OBJ.disallowedCombinations = response.disallowed_combinations;
                                    }
                                } catch (e) {
                                }

                                try {
                                    if (!hasAsyncResponseValue(WTAI_OBJ.disallowedCombinations)) {
                                        WTAI_OBJ.disallowedCombinations = response.disallowed_combinations;
                                    }
                                } catch (e) {
                                }

                                try {
                                    if (!hasAsyncResponseValue(WTAI_COMMON_OBJ.disallowedCombinations)) {
                                        WTAI_COMMON_OBJ.disallowedCombinations = response.disallowed_combinations;
                                    }
                                } catch (e) {
                                }
                            }

                            if (hasAsyncResponseValue(response.formal_informal_pronouns)) {
                                try {
                                    WTAI_FILTER_OBJ.formalInformalPronouns = response.formal_informal_pronouns;
                                } catch (e) {
                                }

                                try {
                                    WTAI_OBJ.formalInformalPronouns = response.formal_informal_pronouns;
                                } catch (e) {
                                }

                                WTAI_COMMON_OBJ.formalInformalPronouns = response.formal_informal_pronouns;
                            }

                            if (hasAsyncResponseValue(response.credit_array)) {
                                try {
                                    if (!hasAsyncResponseValue(WTAI_OBJ.creditCounts)) {
                                        WTAI_OBJ.creditCounts = response.credit_array;
                                    }
                                } catch (e) {
                                }
                            }

                            if (hasAsyncResponseValue(response.generation_limit_vars)) {
                                try {
                                    if (!hasAsyncResponseValue(WTAI_OBJ.generationLimitVars)) {
                                        WTAI_OBJ.generationLimitVars = response.generation_limit_vars;
                                    }
                                } catch (e) {
                                }
                            }

                            if (hasAsyncResponseValue(response.formal_language_support) && response.formal_language_support == '1') {
                                try {
                                    WTAI_OBJ.formalLanguageSupport = response.formal_language_support;
                                } catch (e) {
                                }
                            }

                            var bulk_user_preference = hasAsyncResponseValue(response.bulk_user_preference) ? response.bulk_user_preference : {};
                            var trigger_actions = hasAsyncResponseValue(bulk_user_preference.trigger_actions) ? bulk_user_preference.trigger_actions : {};

                            if ($('.wtai-bulk-trigger-actions-wrapper .wtai-tab-content').length) {
                                $('.wtai-bulk-trigger-actions-wrapper .wtai-tab-content').each(function () {
                                    var tg_parent = $(this).closest('.wtai-bulk-trigger-actions-wrapper');

                                    for (var tg_key in trigger_actions) {
                                        var trigger_action = trigger_actions[tg_key];
                                        if (typeof trigger_action !== 'string' || trigger_action.length <= 0) {
                                            continue;
                                        }
                                        var trigger_action_parts = trigger_action.split(':');
                                        var trigger_action_value = trigger_action_parts[0];
                                        var trigger_action_sub_value = trigger_action_parts[1];

                                        if (tg_parent.find('.wtai-trigger-action-option-cb-' + tg_key).length) {
                                            var tg_input_parent = tg_parent.find('.wtai-trigger-action-option-cb-' + tg_key).closest('.wtai-trigger-action-options-wrap');

                                            tg_parent.find('.wtai-trigger-action-option-cb-' + tg_key).each(function () {
                                                if (trigger_action_value == $(this).val()) {
                                                    $(this).prop('checked', true);
                                                } else {
                                                    $(this).prop('checked', false);
                                                }
                                            });

                                            if ('ranking_position' == trigger_action_value) {
                                                tg_input_parent.find('.wtai-trigger-action-rank-position-input').val(trigger_action_sub_value);
                                            } else if ('days' == trigger_action_value) {
                                                tg_input_parent.find('.wtai-trigger-action-days-input').val(trigger_action_sub_value);
                                            }

                                            callDependency('updateSelectedLevelTriggerAction', [tg_key, tg_parent]);
                                        }
                                    }

                                    if (tg_parent.find('.wtai-trigger-action-option-cb').length) {
                                        tg_parent.find('.wtai-trigger-action-option-cb').each(function () {
                                            var tg_input_parent = $(this).closest('.wtai-trigger-action-options-wrap');

                                            if ($(this).is(':checked') === false) {
                                                if ('ranking_position' == $(this).val()) {
                                                    tg_input_parent.find('.wtai-trigger-action-rank-position-input').val(10);
                                                } else if ('days' == $(this).val()) {
                                                    tg_input_parent.find('.wtai-trigger-action-days-input').val(30);
                                                }
                                            }
                                        });
                                    }

                                    tg_parent.find('.wtai-tab-link-list-wrapper .wtai-tab-link-item-low-low_mid').trigger('click');
                                });
                            }

                            var selected_search_intents = $.isArray(bulk_user_preference.search_intent) ? bulk_user_preference.search_intent : [];
                            if ($('.wtai-bulk-generate-main-contents .wtai-bulk-keyword-search-intent-option-list .wtai-bulk-keyword-search-intent-option-item').length) {
                                $('.wtai-bulk-generate-main-contents .wtai-bulk-keyword-search-intent-option-list .wtai-bulk-keyword-search-intent-option-item').each(function () {
                                    if (selected_search_intents.includes($(this).attr('data-id'))) {
                                        $(this).addClass('wtai-active');
                                        $(this).find('.wtai-bulk-keyword-search-intent-cb').prop('checked', true);
                                    } else {
                                        $(this).removeClass('wtai-active');
                                        $(this).find('.wtai-bulk-keyword-search-intent-cb').prop('checked', false);
                                    }
                                });
                            }

                            $('.wtai-bulk-action-option-wrap').removeClass('wtai-modal-loading');
                            $('.wtai-bulk-action-option-wrap .button.action').prop('disabled', false);

                            $('.wtai-cwe-action-button.wtai-cwe-action-button-edit').removeClass('disabled_on_edit_button');
                            $('.wtai-cwe-action-title').removeClass('disabled_on_edit_button');

                            if ($('.bulkactions .action').hasClass('disabled') === false) {
                                $('.wtai-cwe-action-button.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');
                            }

                            $('.wtai-checkbox-dropdown').removeClass('wtai-disabled');
                        }, 1500);
                    } else {
                        $('.wtai-bulk-action-option-wrap').removeClass('wtai-modal-loading');
                        $('.wtai-bulk-action-option-wrap .button.action').prop('disabled', false);

                        $('.wtai-cwe-action-button.wtai-cwe-action-button-edit').removeClass('disabled_on_edit_button');
                        $('.wtai-cwe-action-title').removeClass('disabled_on_edit_button');

                        if ($('.bulkactions .action').hasClass('disabled') === false) {
                            $('.wtai-cwe-action-button.wtai-cwe-action-button-transfer').removeClass('disabled_on_edit_button');
                        }

                        $('.wtai-checkbox-dropdown').removeClass('wtai-disabled');
                    }
                },
                error: function () {
                }
            });
        }

        function bulkPopupPosition(pos) {
            if (pos == 'single') {
                $('.wtai-bulk-minimized-wrapper').addClass('hidden');
                $('.wtai-bulk-popup-wrapper').addClass('hidden');
            }

            if (pos == 'close_single') {
                var all_failed = false;
                var failed_count = $('.wtai-loading-estimate-time-container .wtai-loading-details-container.wtai-bulk-error-ko').length;
                var jobCount = $('.wtai-loading-estimate-time-container .wtai-loading-details-container').length;
                if (failed_count == jobCount) {
                    all_failed = true;
                }

                var job_total_count = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container').length;
                var job_failed_total_count = $('#wtai-loader-estimated-time .wtai-loading-estimate-time-container.wtai-failed').length;
                if (job_total_count == job_failed_total_count) {
                    all_failed = true;
                }

                if (!all_failed) {
                    $('.wtai-bulk-minimized-wrapper').removeClass('hidden');
                    $('.wtai-bulk-popup-wrapper').addClass('hidden');
                } else {
                    $('.wtai-bulk-minimized-wrapper').addClass('hidden');
                    $('.wtai-bulk-popup-wrapper').removeClass('hidden');
                }
            }
        }

        function buildUniqueBulkInternalID() {
            return Date.now() + Math.random().toString(36).substring(2, 15);
        }

        function updateBulkProgressBarNoticeLabel() {
            var ko_jobs_count = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container-generate.wtai-bulk-has-ko').length;
            var total_jobs = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container').length;
            var completed_jobs_count = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container.wtai-done').length;
            var failed_jobs_count = $('#wtai-loader-estimated-time .wtai-job-list-wrapper .wtai-loading-estimate-time-container.wtai-failed').length;

            $('.wtai-bulk-bottom-info-wrap').show();

            if (ko_jobs_count > 0) {
                $('.wtai-bulk-bottom-info-wrap .wtai-bulk-generate-note-description-txt').hide();
                $('.wtai-bulk-bottom-info-wrap .wtai-bulk-ko-note-description-txt').show();
            } else {
                $('.wtai-bulk-bottom-info-wrap .wtai-bulk-generate-note-description-txt').show();
                $('.wtai-bulk-bottom-info-wrap .wtai-bulk-ko-note-description-txt').hide();
            }

            if (failed_jobs_count == total_jobs || completed_jobs_count == total_jobs) {
                $('.wtai-bulk-bottom-info-wrap').hide();
            } else {
                $('.wtai-bulk-bottom-info-wrap').show();
            }
        }

        function hideBulkLoader() {
            $('#wtai-loader-estimated-time .wtai-job-list-wrapper').html('');
            $('#wtai-loader-estimated-time').hide();
        }

        return {
            hasAsyncResponseValue: hasAsyncResponseValue,
            loadAsyncModals: loadAsyncModals,
            bulkPopupPosition: bulkPopupPosition,
            buildUniqueBulkInternalID: buildUniqueBulkInternalID,
            updateBulkProgressBarNoticeLabel: updateBulkProgressBarNoticeLabel,
            hideBulkLoader: hideBulkLoader
        };
    }
};

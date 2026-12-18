window.WTAIAdminInstalledBootstrap = window.WTAIAdminInstalledBootstrap || {
    init: function ($, state) {
        state = state || {};

        if (typeof state.resetImageAltLocalData === 'function') {
            state.resetImageAltLocalData();
        }

        if (typeof state.resetImageBulkAltLocalData === 'function') {
            state.resetImageBulkAltLocalData();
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

            if (bodyClass === '') {
                if (screenWidth >= 768 && screenWidth < 1024) {
                    bodyClass = 'wtai-iPad';
                } else if (screenWidth < 768) {
                    bodyClass = 'wtai-mobile';
                }
            }

            if (isSafari()) {
                bodyClass += ' wtai-safari ';
            }

            $('body').addClass(bodyClass);
        }

        addBodyClass();

        $(window).on('resize.wtai', function () {
            $('body').removeClass('wtai-iPad');
            $('body').removeClass('wtai-tablet');
            $('body').removeClass('wtai-mobile');
            addBodyClass();
        });

        state.productEditFormHtml = '';
        if ($('.wtai-slide-right-text-wrapper').length) {
            state.productEditFormHtml = '<div class="wtai-slide-right-text-wrapper wtai-main-wrapper">' + $('.wtai-slide-right-text-wrapper').html() + '</div>';
        }

        return state;
    }
};

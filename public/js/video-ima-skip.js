(function () {
    'use strict';

    const styleEl = document.getElementById('flx-vjs-skip-style');
    if (styleEl) {
        styleEl.remove();
    }

    window.flxAttachVideoImaSkip = function flxAttachVideoImaSkip() {
        return {
            bindAdsManager() {},
            tryGrabManager() { return null; },
            hideButton() {},
        };
    };
})();

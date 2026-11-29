(function () {
    'use strict';

    var needsLoading = function (form) {
        return form instanceof HTMLFormElement
            && (form.getAttribute('data-city-search') === 'search' || form.hasAttribute('data-places-form'));
    };

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!needsLoading(form)) {
            return;
        }

        var loading = document.getElementById('loading');
        if (loading) {
            loading.hidden = false;
        }

        var button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
        }
    });
})();

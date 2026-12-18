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

        form.setAttribute('aria-busy', 'true');

        var button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
        }
    });

    // A browser can restore this page from cache with the busy state still on.
    window.addEventListener('pageshow', function () {
        var loading = document.getElementById('loading');
        if (loading) {
            loading.hidden = true;
        }

        document.querySelectorAll('form[aria-busy="true"]').forEach(function (form) {
            form.removeAttribute('aria-busy');
            var button = form.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = false;
            }
        });
    });
})();

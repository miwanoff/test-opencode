(function () {
    'use strict';

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || form.getAttribute('data-city-search') !== 'search') {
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

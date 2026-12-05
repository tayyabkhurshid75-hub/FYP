document.addEventListener('DOMContentLoaded', function () {

    // --------------------------------------------------
    // Confirmation dialogs
    // --------------------------------------------------

    const confirmElements = document.querySelectorAll('[data-confirm]');

    confirmElements.forEach(function (element) {

        element.addEventListener('click', function (event) {

            const message = element.dataset.confirm;

            if (!confirm(message)) {
                event.preventDefault();
            }

        });

    });


    // --------------------------------------------------
    // Disable submit button after form submission
    // --------------------------------------------------

    const forms = document.querySelectorAll('form[data-disable]');

    forms.forEach(function (form) {

        form.addEventListener('submit', function () {

            const submitButton = form.querySelector(
                'button[type="submit"]'
            );

            if (submitButton) {

                submitButton.disabled = true;
                submitButton.textContent = 'Processing...';

            }

        });

    });

});
jQuery(function ($) {
    'use strict';

    // Initialize WordPress color picker.
    $('.color-field').each(function (i, element) {
        $(element).wpColorPicker();
    });

    // Enable continue button when required fields are filled.
    $('.wzkb-setup-content').on('change', 'input, select', function () {
        var form = $(this).closest('form');
        var continue_btn = form.find('.button-next');

        var required_inputs = form.find('input[required], select[required]');
        var is_complete = true;

        required_inputs.each(function () {
            if (!$(this).val()) {
                is_complete = false;
                return false;
            }
        });

        continue_btn.prop('disabled', !is_complete);
    });

    // Confirm skip setup for "Not right now" button only.
    $('#wzkb-not-now').on('click', function () {
        var button = this;
        if (!window.wzDialogV1 || !window.wzDialogV1.confirm) return;
        window.wzDialogV1.confirm({
            title: 'Skip setup?',
            message: wzkbWizard.skip_setup,
            confirmLabel: 'Skip setup',
            cancelLabel: 'Continue setup',
            returnFocusTo: button
        }).then(function (confirmed) {
            if (confirmed) window.location.href = wzkbWizard.dashboard_url;
        });
    });
});

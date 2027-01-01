/**
 * Allows an address as default shipping or billing address only if its country is allowed for it, in Hyvä themes.
 *
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */
(function () {
    'use strict';

    const config = JSON.parse(document.currentScript.dataset.addressCountries),
        country = document.getElementById('country'),
        types = [
            {field: 'default_shipping', countryIds: config.shippingCountryIds, message: config.shippingMessage},
            {field: 'default_billing', countryIds: config.billingCountryIds, message: config.billingMessage}
        ];

    /**
     * Enables or disables the field of a default address, and shows the note if the country is not allowed.
     *
     * @param {Object} type
     */
    function update(type) {
        const isAllowed = type.countryIds.includes(country.value);

        type.note.hidden = isAllowed || country.value === '';
        country.form.querySelectorAll('[name="' + type.field + '"]').forEach(function (field) {
            field.disabled = !isAllowed;
            field.checked = field.checked && isAllowed;
        });
    }

    if (country && country.form) {
        types.forEach(function (type) {
            type.note = document.createElement('p');
            type.note.className = 'text-sm mt-1';
            type.note.textContent = type.message;
            country.closest('.control').append(type.note);
            country.addEventListener('change', () => update(type));
            update(type);
        });
    }
}());

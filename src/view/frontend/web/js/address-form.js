/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

/**
 * Allows the address of the address form of the customer account as default shipping or billing address only if its
 * country is allowed for the type of address, and shows a note below the country otherwise. The server removes the
 * default flags of countries that are not allowed in any case.
 */
define([
    'jquery'
], function ($) {
    'use strict';

    /**
     * @typedef {Object} AddressFormConfig
     * @property {String[]} shippingCountryIds - the countries allowed for shipping addresses
     * @property {String[]} billingCountryIds - the countries allowed for billing addresses
     * @property {String} shippingMessage - the note for countries that are not allowed for shipping addresses
     * @property {String} billingMessage - the note for countries that are not allowed for billing addresses
     */

    /**
     * Enables the field of a default flag if the country is allowed, otherwise disables it and shows the note.
     *
     * The field is the checkbox of the form or, for the first address of the customer, a hidden field. Disabled
     * fields are not sent with the form.
     *
     * @param {jQuery} field - the field of the default flag
     * @param {jQuery} note - the note for countries that are not allowed
     * @param {Boolean} allowed - whether the country is allowed for the type of address
     */
    function updateDefaultField(field, note, allowed) {
        if (allowed) {
            field.prop('disabled', false).val('1');
            note.hide();
        } else {
            field.prop('checked', false).prop('disabled', true).val('0');
            note.show();
        }
    }

    /**
     * @param {AddressFormConfig} config
     * @param {HTMLElement} element - the country select of the address form
     */
    return function (config, element) {
        const country = $(element),
            form = country.closest('form'),
            shippingField = form.find('[name="default_shipping"]'),
            billingField = form.find('[name="default_billing"]'),
            shippingNote = $('<div>', {
                'class': 'note',
                text: config.shippingMessage
            }),
            billingNote = $('<div>', {
                'class': 'note',
                text: config.billingMessage
            });

        /**
         * Updates the default flags for the selected country.
         */
        function update() {
            const countryId = String(country.val());

            updateDefaultField(shippingField, shippingNote, config.shippingCountryIds.includes(countryId));
            updateDefaultField(billingField, billingNote, config.billingCountryIds.includes(countryId));
        }

        country.after(shippingNote, billingNote);
        country.on('change', update);
        update();
    };
});

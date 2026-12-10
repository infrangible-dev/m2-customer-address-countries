/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

/**
 * Creates a list of the addresses of the customer whose country is allowed for a type of address, from the list of all
 * addresses (Magento_Customer/js/model/address-list). The list follows the changes of the list of all addresses, for
 * example a new address that the checkout adds.
 *
 * The countries come from the configuration of the checkout (Infrangible\CustomerAddressCountries\Model
 * \CheckoutConfigProvider), which only contains them if the module is enabled; otherwise all addresses are listed.
 */
define([
    'ko',
    'Magento_Customer/js/model/address-list'
], function (ko, addressList) {
    'use strict';

    /**
     * @typedef {Object} CustomerAddress
     * @property {String} countryId - the country of the address
     */

    /**
     * @param {String} countryIdsKey - the key of the countries in the configuration: shippingCountryIds or
     *     billingCountryIds
     * @return {Function} the observable array of the addresses
     */
    return function (countryIdsKey) {
        // Magento's template of the checkout writes the configuration of all config providers into
        // window.checkoutConfig, and no model of Magento returns the keys of other modules; the configuration of the
        // components (jsLayout) is too late, as the shipping step resolves its address during its initialization.
        // noinspection JSUnresolvedReference
        // eslint-disable-next-line infrangible/known-window-properties -- written by the template of the checkout
        const config = (window.checkoutConfig || {}).infrangibleCustomerAddressCountries,
            countryIds = config ? config[countryIdsKey] : null;

        let filteredList = null;

        /**
         * Checks whether the country of an address is allowed.
         *
         * @param {CustomerAddress} address
         * @return {Boolean}
         */
        function isAllowed(address) {
            return countryIds.includes(address.countryId);
        }

        if (!countryIds) {
            return addressList;
        }

        filteredList = ko.observableArray(addressList().filter(isAllowed));

        addressList.subscribe(function (addresses) {
            filteredList(addresses.filter(isAllowed));
        });

        return filteredList;
    };
});

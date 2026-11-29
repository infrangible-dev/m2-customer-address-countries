/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

/**
 * The addresses of the customer whose country is allowed for shipping addresses. The shipping step of the checkout
 * uses this list instead of the list of all addresses (requirejs-config.js).
 */
define([
    'Infrangible_CustomerAddressCountries/js/model/address-list-filter'
], function (addressListFilter) {
    'use strict';

    return addressListFilter('shippingCountryIds');
});

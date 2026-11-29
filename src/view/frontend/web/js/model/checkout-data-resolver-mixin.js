/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

/**
 * Resolves the shipping address of the checkout only from the addresses of the customer whose country is allowed for
 * shipping addresses: Magento would select the default shipping address or the only address of the customer also if
 * its country is not allowed.
 */
define([
    'underscore',
    'mage/utils/wrapper',
    'Magento_Customer/js/model/address-list',
    'Magento_Checkout/js/checkout-data',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/address-converter',
    'Magento_Checkout/js/action/select-shipping-address',
    'Infrangible_CustomerAddressCountries/js/model/shipping-address-list'
], function (
    _,
    wrapper,
    addressList,
    checkoutData,
    quote,
    addressConverter,
    selectShippingAddress,
    shippingAddressList
) {
    'use strict';

    /**
     * @param {Object} checkoutDataResolver - Magento_Checkout/js/model/checkout-data-resolver
     * @return {Object}
     */
    return function (checkoutDataResolver) {
        /**
         * Without addresses allowed for shipping, the shipping address is taken from the data of the address form, as
         * Magento does for customers without addresses.
         */
        checkoutDataResolver.applyShippingAddress = wrapper.wrap(
            checkoutDataResolver.applyShippingAddress,
            function (originalAction, isEstimatedAddress) {
                if (shippingAddressList().length === 0 && addressList().length > 0 && !quote.shippingAddress()) {
                    selectShippingAddress(
                        addressConverter.formAddressDataToQuoteAddress(checkoutData.getShippingAddressFromData())
                    );
                }

                return originalAction(isEstimatedAddress);
            }
        );

        /**
         * Returns the selected address, the default shipping address or the only address of the addresses allowed for
         * shipping.
         *
         * @return {Object|null}
         */
        checkoutDataResolver.getShippingAddressFromCustomerAddressList = function () {
            const addresses = shippingAddressList(),
                selectedKey = checkoutData.getSelectedShippingAddress(),
                selectedAddress = _.find(addresses, function (address) {
                    return address.getKey() === selectedKey;
                }) || _.find(addresses, function (address) {
                    return address.isDefaultShipping();
                });

            if (selectedAddress) {
                return selectedAddress;
            }

            return addresses.length === 1 ? addresses[0] : null;
        };

        return checkoutDataResolver;
    };
});

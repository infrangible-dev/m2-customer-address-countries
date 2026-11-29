/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

/**
 * The shipping step of the checkout only lists the addresses of the customer whose country is allowed for shipping
 * addresses, the billing address forms only those whose country is allowed for billing addresses.
 */
const addressList = 'Magento_Customer/js/model/address-list',
    shippingAddressList = 'Infrangible_CustomerAddressCountries/js/model/shipping-address-list',
    billingAddressList = 'Infrangible_CustomerAddressCountries/js/model/billing-address-list',
    config = {
        map: {
            'Magento_Checkout/js/view/shipping': {
                [addressList]: shippingAddressList
            },
            'Magento_Checkout/js/view/shipping-address/list': {
                [addressList]: shippingAddressList
            },
            'Magento_Checkout/js/view/billing-address': {
                [addressList]: billingAddressList
            },
            'Magento_Checkout/js/view/billing-address/list': {
                [addressList]: billingAddressList
            }
        },
        config: {
            mixins: {
                'Magento_Checkout/js/model/checkout-data-resolver': {
                    'Infrangible_CustomerAddressCountries/js/model/checkout-data-resolver-mixin': true
                }
            }
        }
    };

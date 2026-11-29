<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Model;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Magento\Checkout\Model\ConfigProviderInterface;

/**
 * Passes the countries for shipping and billing to the checkout, which only offers the saved addresses of the customer
 * whose country is allowed for the type of address (view/frontend/web/js/model/address-list-filter.js).
 */
class CheckoutConfigProvider implements ConfigProviderInterface
{
    /** The key of the configuration in window.checkoutConfig. */
    public const CONFIG_KEY = 'infrangibleCustomerAddressCountries';

    /**
     * @param Data $helper
     */
    public function __construct(protected Data $helper)
    {
    }

    /**
     * Returns the countries for shipping and billing if the module is enabled.
     *
     * @return array
     *
     * @phpstan-return array<string, array{shippingCountryIds: list<string>, billingCountryIds: list<string>}>
     */
    public function getConfig(): array
    {
        if (! $this->helper->isEnabled()) {
            return [];
        }

        return [
            self::CONFIG_KEY => [
                'shippingCountryIds' => $this->helper->getShippingCountryIds(),
                'billingCountryIds'  => $this->helper->getBillingCountryIds()
            ]
        ];
    }
}

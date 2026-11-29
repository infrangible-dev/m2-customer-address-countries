<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\ViewModel;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The configuration of the address form of the customer account, which only allows an address as default shipping or
 * billing address if its country is allowed for the type of address (view/frontend/web/js/address-form.js).
 */
class AddressForm implements ArgumentInterface
{
    /**
     * @param Data $helper
     * @param JsonHexTag $json
     */
    public function __construct(
        protected Data $helper,
        protected JsonHexTag $json
    ) {
    }

    /**
     * Checks whether the module is enabled in the current store.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->helper->isEnabled();
    }

    /**
     * Returns the configuration of the script of the address form as JSON, which can be written into a script.
     *
     * @return string
     */
    public function getConfigJson(): string
    {
        return $this->json->serialize([
            'shippingCountryIds' => $this->helper->getShippingCountryIds(),
            'billingCountryIds'  => $this->helper->getBillingCountryIds(),
            'shippingMessage'    => __('This country is not allowed for shipping addresses.')->render(),
            'billingMessage'     => __('This country is not allowed for billing addresses.')->render()
        ]);
    }
}

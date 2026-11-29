<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Plugin\Quote\Api;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\ShippingMethodManagementInterface;

/**
 * Rejects the estimation of shipping methods for a saved address of the customer whose country is not allowed for
 * shipping addresses.
 */
class ShippingMethodManagement
{
    /**
     * @param Data $helper
     * @param AddressRepositoryInterface $addressRepository
     */
    public function __construct(
        protected Data $helper,
        protected AddressRepositoryInterface $addressRepository
    ) {
    }

    /**
     * Throws an exception if the country of the saved address is not allowed for shipping addresses.
     *
     * @param ShippingMethodManagementInterface $subject
     * @param int $cartId
     * @param int $addressId
     *
     * @return void
     *
     * @throws LocalizedException
     *
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function beforeEstimateByAddressId(
        ShippingMethodManagementInterface $subject,
        $cartId,
        $addressId
    ): void {
        if (! $this->helper->isEnabled()) {
            return;
        }

        $countryId = $this->addressRepository->getById($addressId)->getCountryId();

        if (! $this->helper->isShippingCountry($countryId)) {
            throw new LocalizedException(
                __('Shipping to this country is not possible. Please change the shipping address.')
            );
        }
    }
}

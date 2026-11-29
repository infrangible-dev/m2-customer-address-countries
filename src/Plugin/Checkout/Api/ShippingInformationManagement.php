<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Plugin\Checkout\Api;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Checkout\Api\ShippingInformationManagementInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Rejects the shipping address of the checkout if its country is not allowed for shipping addresses, so that the
 * next step of the checkout cannot be reached with it.
 */
class ShippingInformationManagement
{
    /**
     * @param Data $helper
     */
    public function __construct(protected Data $helper)
    {
    }

    /**
     * Throws an exception if the country of the shipping address is not allowed for shipping addresses.
     *
     * @param ShippingInformationManagementInterface $subject
     * @param int $cartId
     * @param ShippingInformationInterface $addressInformation
     *
     * @return void
     *
     * @throws LocalizedException
     *
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function beforeSaveAddressInformation(
        ShippingInformationManagementInterface $subject,
        $cartId,
        ShippingInformationInterface $addressInformation
    ): void {
        if (! $this->helper->isEnabled()) {
            return;
        }

        $countryId = $addressInformation->getShippingAddress()->getCountryId();

        if (! empty($countryId) && ! $this->helper->isShippingCountry($countryId)) {
            throw new LocalizedException(
                __('Shipping to this country is not possible. Please change the shipping address.')
            );
        }
    }
}

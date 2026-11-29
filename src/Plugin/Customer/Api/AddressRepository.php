<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Plugin\Customer\Api;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterface;

/**
 * Saves an address only as default shipping address of the customer if its country is allowed for shipping
 * addresses, and only as default billing address if its country is allowed for billing addresses.
 *
 * This applies to every address that is saved with the repository: in the address book of the customer account, in
 * the checkout and with the API. If an address was a default address before, Magento removes it as default address of
 * the customer (Magento\Customer\Model\ResourceModel\Address\Relation).
 */
class AddressRepository
{
    /**
     * @param Data $helper
     */
    public function __construct(protected Data $helper)
    {
    }

    /**
     * Removes the default flags of the address that its country does not allow.
     *
     * @param AddressRepositoryInterface $subject
     * @param AddressInterface $address
     *
     * @return AddressInterface[]
     *
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function beforeSave(AddressRepositoryInterface $subject, AddressInterface $address): array
    {
        if ($this->helper->isEnabled()) {
            $countryId = $address->getCountryId();

            if (! $this->helper->isShippingCountry($countryId)) {
                $address->setIsDefaultShipping(false);
            }

            if (! $this->helper->isBillingCountry($countryId)) {
                $address->setIsDefaultBilling(false);
            }
        }

        return [$address];
    }
}

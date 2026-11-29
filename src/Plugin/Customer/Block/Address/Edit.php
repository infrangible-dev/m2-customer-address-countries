<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Plugin\Customer\Block\Address;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Magento\Customer\Block\Address\Edit as Subject;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Directory\Model\ResourceModel\Country\CollectionFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\Html\Select;

/**
 * Offers the countries for shipping and billing in the address form of the customer account.
 *
 * Magento's country select only contains the countries of "Allow Countries" and is cached per store for all forms, so
 * the select of the address form is created again with the countries for billing if they contain further countries.
 */
class Edit
{
    /**
     * @param Data $helper
     * @param DirectoryHelper $directoryHelper
     * @param CollectionFactory $countryCollectionFactory
     */
    public function __construct(
        protected Data $helper,
        protected DirectoryHelper $directoryHelper,
        protected CollectionFactory $countryCollectionFactory
    ) {
    }

    /**
     * Returns the country select with the countries for shipping and billing.
     *
     * @param Subject $subject
     * @param string $result
     * @param string|null $defValue
     * @param string $name
     * @param string $id
     * @param string $title
     *
     * @return string
     *
     * @throws LocalizedException
     */
    public function afterGetCountryHtmlSelect(
        Subject $subject,
        string $result,
        $defValue = null,
        $name = 'country_id',
        $id = 'country',
        $title = 'Country'
    ): string {
        if (! $this->helper->isEnabled() || $this->helper->getAdditionalBillingCountryIds() === []) {
            return $result;
        }

        $select = $subject->getLayout()->createBlock(Select::class);

        if (! $select instanceof Select) {
            return $result;
        }

        $collection = $this->countryCollectionFactory->create();
        $collection->addCountryIdFilter($this->helper->getAddressCountryIds());
        $collection->setForegroundCountries($this->directoryHelper->getTopCountryCodes());

        $select->setId($id);
        $select->setTitle(__($title)->render());
        $select->setOptions($collection->toOptionArray());
        $select->setData('name', $name);
        $select->setData('value', $defValue ?? $subject->getCountryId());
        $select->setData('extra_params', 'data-validate="{\'validate-select\':true}"');

        return $select->getHtml();
    }
}

<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Block\Checkout;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Magento\Checkout\Block\Checkout\LayoutProcessorInterface;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Directory\Model\ResourceModel\Country\CollectionFactory as CountryCollectionFactory;
use Magento\Directory\Model\ResourceModel\Region\CollectionFactory as RegionCollectionFactory;

/**
 * Offers the countries for billing in the billing address forms of the checkout.
 *
 * The countries are added to the dictionaries of the checkout as "country_id_billing", which the country fields of the
 * billing address forms import instead of "country_id". The regions of the countries for billing are added to the
 * regions of the dictionaries. The processor runs after the processors of Magento_Checkout, which create the
 * dictionaries and the billing address forms.
 */
class LayoutProcessor implements LayoutProcessorInterface
{
    /** The name of the dictionary with the countries for billing. */
    public const DICTIONARY_BILLING_COUNTRIES = 'country_id_billing';

    /** The component of the billing address forms. */
    private const BILLING_ADDRESS_COMPONENT = 'Magento_Checkout/js/view/billing-address';

    /** The path of the dictionaries in the layout. */
    private const DICTIONARIES_PATH = ['components', 'checkoutProvider', 'dictionaries'];

    /** The path of the children of the payment step, which contain the billing address forms. */
    private const PAYMENT_PATH = [
        'components', 'checkout', 'children', 'steps', 'children', 'billing-step', 'children', 'payment', 'children'
    ];

    /**
     * @param Data $helper
     * @param DirectoryHelper $directoryHelper
     * @param CountryCollectionFactory $countryCollectionFactory
     * @param RegionCollectionFactory $regionCollectionFactory
     */
    public function __construct(
        protected Data $helper,
        protected DirectoryHelper $directoryHelper,
        protected CountryCollectionFactory $countryCollectionFactory,
        protected RegionCollectionFactory $regionCollectionFactory
    ) {
    }

    /**
     * Adds the countries for billing to the dictionaries and lets the billing address forms import them.
     *
     * @param array $jsLayout
     *
     * @phpstan-param array<int|string, mixed> $jsLayout
     *
     * @return array
     *
     * @phpstan-return array<int|string, mixed>
     */
    public function process($jsLayout): array
    {
        $dictionaries = $this->getValue($jsLayout, self::DICTIONARIES_PATH);

        if (! is_array($dictionaries) || ! $this->helper->isEnabled()) {
            return $jsLayout;
        }

        $dictionaries[ self::DICTIONARY_BILLING_COUNTRIES ] = $this->getBillingCountryOptions();

        if ($this->helper->getAdditionalBillingCountryIds() !== []) {
            $dictionaries[ 'region_id' ] = $this->getRegionOptions();
        }

        $jsLayout = $this->setValue($jsLayout, self::DICTIONARIES_PATH, $dictionaries);

        // the billing address forms are in the payment methods or after them (setting "Display Billing Address On")
        foreach (['payments-list', 'afterMethods'] as $node) {
            $formsPath = [...self::PAYMENT_PATH, $node, 'children'];
            $forms = $this->getValue($jsLayout, $formsPath);

            if (! is_array($forms)) {
                continue;
            }

            foreach ($forms as $formName => $form) {
                if (is_array($form) && ($form[ 'component' ] ?? null) === self::BILLING_ADDRESS_COMPONENT) {
                    $forms[ $formName ] = $this->importBillingCountries($form);
                }
            }

            $jsLayout = $this->setValue($jsLayout, $formsPath, $forms);
        }

        return $jsLayout;
    }

    /**
     * Lets the country field of a billing address form import the countries for billing.
     *
     * @param array $form
     *
     * @phpstan-param array<int|string, mixed> $form
     *
     * @return array
     *
     * @phpstan-return array<int|string, mixed>
     */
    private function importBillingCountries(array $form): array
    {
        $import = 'index = checkoutProvider:dictionaries.' . self::DICTIONARY_BILLING_COUNTRIES;
        $importsPath = ['children', 'form-fields', 'children', 'country_id', 'imports'];

        $form = $this->setValue($form, [...$importsPath, 'initialOptions'], $import);

        return $this->setValue($form, [...$importsPath, 'setOptions'], $import);
    }

    /**
     * Returns the options of the countries for billing.
     *
     * The top countries come first, like in Magento's options of the countries for shipping.
     *
     * @return array
     *
     * @phpstan-return list<array<string, mixed>>
     */
    private function getBillingCountryOptions(): array
    {
        $collection = $this->countryCollectionFactory->create();
        $collection->addCountryIdFilter($this->helper->getBillingCountryIds());

        $topCountryCodes = $this->directoryHelper->getTopCountryCodes();
        $headOptions = [];
        $tailOptions = [];

        foreach ($collection->toOptionArray() as $option) {
            if (! is_array($option)) {
                continue;
            }

            $value = $option[ 'value' ] ?? null;

            if ($topCountryCodes === [] || empty($value) || in_array($value, $topCountryCodes, true)) {
                $headOptions[] = $option;
            } else {
                $tailOptions[] = $option;
            }
        }

        if ($tailOptions === []) {
            return $headOptions;
        }

        // the same delimiter as Magento\Checkout\Block\Checkout\DirectoryDataProcessor::orderCountryOptions()
        $delimiter = ['value' => 'delimiter', 'label' => '──────────', 'disabled' => true];

        return array_merge($headOptions, [$delimiter], $tailOptions);
    }

    /**
     * Returns the options of the regions of the countries for shipping and billing.
     *
     * @return array
     *
     * @phpstan-return array<int|string, mixed>
     */
    private function getRegionOptions(): array
    {
        $collection = $this->regionCollectionFactory->create();
        $collection->addCountryFilter($this->helper->getAddressCountryIds());

        return $collection->toOptionArray();
    }

    /**
     * Returns a value of a nested array by the keys of its path, or null if it does not exist.
     *
     * @param array $data
     * @param string[] $path
     *
     * @phpstan-param array<int|string, mixed> $data
     *
     * @return mixed
     */
    private function getValue(array $data, array $path): mixed
    {
        $value = $data;

        foreach ($path as $key) {
            if (! is_array($value) || ! array_key_exists($key, $value)) {
                return null;
            }

            $value = $value[ $key ];
        }

        return $value;
    }

    /**
     * Sets a value of a nested array by the keys of its path, creating the arrays of the path that do not exist.
     *
     * @param array $data
     * @param string[] $path
     * @param mixed $value
     *
     * @phpstan-param array<int|string, mixed> $data
     *
     * @return array
     *
     * @phpstan-return array<int|string, mixed>
     */
    private function setValue(array $data, array $path, mixed $value): array
    {
        $key = array_shift($path);

        if ($key === null) {
            return $data;
        }

        if ($path === []) {
            $data[ $key ] = $value;
        } else {
            $child = $data[ $key ] ?? [];
            $data[ $key ] = $this->setValue(is_array($child) ? $child : [], $path, $value);
        }

        return $data;
    }
}

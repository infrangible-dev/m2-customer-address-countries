<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Test\Unit\Block\Checkout;

use Infrangible\CustomerAddressCountries\Block\Checkout\LayoutProcessor;
use Infrangible\CustomerAddressCountries\Test\Unit\HelperTestCase;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Directory\Model\ResourceModel\Country\Collection as CountryCollection;
use Magento\Directory\Model\ResourceModel\Country\CollectionFactory as CountryCollectionFactory;
use Magento\Directory\Model\ResourceModel\Region\Collection as RegionCollection;
use Magento\Directory\Model\ResourceModel\Region\CollectionFactory as RegionCollectionFactory;

/**
 * Tests the countries for billing in the billing address forms of the checkout.
 */
class LayoutProcessorTest extends HelperTestCase
{
    /** @var list<string> the countries of the filter of the country collection */
    private array $countryFilter = [];

    /** @var list<string> the countries of the filter of the region collection */
    private array $regionFilter = [];

    /**
     * Returns the layout processor with the setting of the module.
     *
     * @param bool $enabled
     * @param string $topCountries
     *
     * @return LayoutProcessor
     */
    private function createProcessor(bool $enabled, string $topCountries = ''): LayoutProcessor
    {
        $directoryHelper = $this->createStub(DirectoryHelper::class);
        $directoryHelper->method('getTopCountryCodes')->willReturn(
            $topCountries === '' ? [] : explode(',', $topCountries)
        );

        $countryCollection = $this->createStub(CountryCollection::class);
        $countryCollection->method('addCountryIdFilter')->willReturnCallback(
            function (array $countryIds) use ($countryCollection): CountryCollection {
                $this->countryFilter = $countryIds;

                return $countryCollection;
            }
        );
        $countryCollection->method('toOptionArray')->willReturnCallback(
            fn(): array => array_merge(
                [['value' => '', 'label' => ' ']],
                array_map(fn(string $id): array => ['value' => $id, 'label' => $id], $this->countryFilter)
            )
        );

        $countryCollectionFactory = $this->createStub(CountryCollectionFactory::class);
        $countryCollectionFactory->method('create')->willReturn($countryCollection);

        $regionCollection = $this->createStub(RegionCollection::class);
        $regionCollection->method('addCountryFilter')->willReturnCallback(
            function (array $countryIds) use ($regionCollection): RegionCollection {
                $this->regionFilter = $countryIds;

                return $regionCollection;
            }
        );
        $regionCollection->method('toOptionArray')->willReturn([['value' => 1, 'country_id' => 'IT']]);

        $regionCollectionFactory = $this->createStub(RegionCollectionFactory::class);
        $regionCollectionFactory->method('create')->willReturn($regionCollection);

        return new LayoutProcessor(
            $this->createHelper($enabled),
            $directoryHelper,
            $countryCollectionFactory,
            $regionCollectionFactory
        );
    }

    /**
     * Returns a layout of the checkout with a billing address form in a payment method and after the payment methods.
     *
     * @return array<string, mixed>
     */
    private function createLayout(): array
    {
        $form = [
            'component' => 'Magento_Checkout/js/view/billing-address',
            'children'  => ['form-fields' => ['children' => ['country_id' => ['sortOrder' => 115]]]]
        ];

        return [
            'components' => [
                'checkoutProvider' => [
                    'dictionaries' => ['country_id' => [['value' => 'DE']], 'region_id' => []]
                ],
                'checkout'         => [
                    'children' => [
                        'steps' => [
                            'children' => [
                                'billing-step' => [
                                    'children' => [
                                        'payment' => [
                                            'children' => [
                                                'payments-list' => [
                                                    'children' => [
                                                        'checkmo-form' => $form,
                                                        'other'        => ['component' => 'uiComponent']
                                                    ]
                                                ],
                                                'afterMethods'  => [
                                                    'children' => ['billing-address-form' => $form]
                                                ]
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];
    }

    /**
     * Returns a value of the layout by the keys of its path, or null if it does not exist.
     *
     * @param array<int|string, mixed> $layout
     * @param string ...$path
     *
     * @return mixed
     */
    private function getValue(array $layout, string ...$path): mixed
    {
        $value = $layout;

        foreach ($path as $key) {
            $value = is_array($value) ? ($value[ $key ] ?? null) : null;
        }

        return $value;
    }

    /**
     * Returns a value of a child of the payment step by the keys of its path.
     *
     * @param array<int|string, mixed> $layout
     * @param string ...$path
     *
     * @return mixed
     */
    private function getPaymentValue(array $layout, string ...$path): mixed
    {
        $paymentPath = [
            'components', 'checkout', 'children', 'steps', 'children', 'billing-step', 'children', 'payment', 'children'
        ];

        return $this->getValue($layout, ...$paymentPath, ...$path);
    }

    /**
     * If the module is enabled, the billing address forms import the countries for billing.
     */
    public function testBillingAddressFormsImportTheBillingCountries(): void
    {
        $layout = $this->createProcessor(true, 'DE')->process($this->createLayout());

        $dictionaries = $this->getValue($layout, 'components', 'checkoutProvider', 'dictionaries');

        $this->assertIsArray($dictionaries);

        $this->assertSame(
            [
                ['value' => '', 'label' => ' '],
                ['value' => 'DE', 'label' => 'DE'],
                ['value' => 'delimiter', 'label' => '──────────', 'disabled' => true],
                ['value' => 'AT', 'label' => 'AT'],
                ['value' => 'FR', 'label' => 'FR'],
                ['value' => 'IT', 'label' => 'IT']
            ],
            $dictionaries[ LayoutProcessor::DICTIONARY_BILLING_COUNTRIES ]
        );
        $this->assertSame(self::EU_COUNTRIES, $this->countryFilter);
        $this->assertSame([['value' => 'DE']], $dictionaries[ 'country_id' ]);
        $this->assertSame([['value' => 1, 'country_id' => 'IT']], $dictionaries[ 'region_id' ]);
        $this->assertSame(['DE', 'AT', 'FR', 'IT'], $this->regionFilter);

        $imports = [
            'initialOptions' => 'index = checkoutProvider:dictionaries.country_id_billing',
            'setOptions'     => 'index = checkoutProvider:dictionaries.country_id_billing'
        ];

        $importsPath = ['children', 'form-fields', 'children', 'country_id', 'imports'];

        $this->assertSame(
            $imports,
            $this->getPaymentValue($layout, 'payments-list', 'children', 'checkmo-form', ...$importsPath)
        );
        $this->assertSame(
            $imports,
            $this->getPaymentValue($layout, 'afterMethods', 'children', 'billing-address-form', ...$importsPath)
        );
        $this->assertSame(
            ['component' => 'uiComponent'],
            $this->getPaymentValue($layout, 'payments-list', 'children', 'other')
        );
    }

    /**
     * If the module is disabled, the layout is not changed.
     */
    public function testLayoutIsNotChangedIfDisabled(): void
    {
        $this->assertSame($this->createLayout(), $this->createProcessor(false)->process($this->createLayout()));
    }

    /**
     * Without dictionaries, the layout is not changed.
     */
    public function testLayoutWithoutDictionariesIsNotChanged(): void
    {
        $layout = ['components' => ['checkout' => ['children' => []]]];

        $this->assertSame($layout, $this->createProcessor(true)->process($layout));
    }
}

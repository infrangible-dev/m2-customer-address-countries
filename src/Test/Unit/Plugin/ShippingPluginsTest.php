<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Test\Unit\Plugin;

use Infrangible\CustomerAddressCountries\Plugin\Checkout\Api\ShippingInformationManagement;
use Infrangible\CustomerAddressCountries\Plugin\Quote\Api\ShippingMethodManagement;
use Infrangible\CustomerAddressCountries\Test\Unit\HelperTestCase;
use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Checkout\Api\ShippingInformationManagementInterface;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\Data\AddressInterface as QuoteAddressInterface;
use Magento\Quote\Api\ShippingMethodManagementInterface;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests the checks of the shipping country in the shipping step of the checkout.
 */
class ShippingPluginsTest extends HelperTestCase
{
    /**
     * Returns the shipping country, whether the module is enabled and whether the country is rejected.
     *
     * @return array<string, array{string, bool, bool}>
     */
    public static function countries(): array
    {
        return [
            'allowed country'               => ['DE', true, false],
            'country only allowed for bill' => ['FR', true, true],
            'country not allowed'           => ['CH', true, true],
            'disabled'                      => ['CH', false, false]
        ];
    }

    /**
     * Expects the exception of a country that is not allowed for shipping addresses.
     *
     * @param bool $rejected
     *
     * @return void
     */
    private function expectRejection(bool $rejected): void
    {
        if ($rejected) {
            $this->expectException(LocalizedException::class);
            $this->expectExceptionMessage(
                'Shipping to this country is not possible. Please change the shipping address.'
            );
        }
    }

    /**
     * The estimation of shipping methods for a saved address is rejected if its country is not allowed.
     *
     * @dataProvider countries
     *
     * @param string $countryId
     * @param bool $enabled
     * @param bool $rejected
     *
     * @throws LocalizedException
     */
    #[DataProvider('countries')]
    public function testChecksTheCountryOfTheSavedAddress(string $countryId, bool $enabled, bool $rejected): void
    {
        $address = $this->createStub(AddressInterface::class);
        $address->method('getCountryId')->willReturn($countryId);

        $addressRepository = $this->createStub(AddressRepositoryInterface::class);
        $addressRepository->method('getById')->willReturn($address);

        $plugin = new ShippingMethodManagement($this->createHelper($enabled), $addressRepository);

        $this->expectRejection($rejected);

        $plugin->beforeEstimateByAddressId($this->createStub(ShippingMethodManagementInterface::class), 1, 2);

        $this->assertFalse($rejected);
    }

    /**
     * The shipping information is rejected if the country of the shipping address is not allowed.
     *
     * @dataProvider countries
     *
     * @param string $countryId
     * @param bool $enabled
     * @param bool $rejected
     *
     * @throws LocalizedException
     */
    #[DataProvider('countries')]
    public function testChecksTheCountryOfTheShippingAddress(string $countryId, bool $enabled, bool $rejected): void
    {
        $address = $this->createStub(QuoteAddressInterface::class);
        $address->method('getCountryId')->willReturn($countryId);

        $addressInformation = $this->createStub(ShippingInformationInterface::class);
        $addressInformation->method('getShippingAddress')->willReturn($address);

        $plugin = new ShippingInformationManagement($this->createHelper($enabled));

        $this->expectRejection($rejected);

        $plugin->beforeSaveAddressInformation(
            $this->createStub(ShippingInformationManagementInterface::class),
            1,
            $addressInformation
        );

        $this->assertFalse($rejected);
    }
}

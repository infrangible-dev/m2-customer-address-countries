<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Test\Unit\Plugin;

use Closure;
use Infrangible\CustomerAddressCountries\Plugin\Customer\Api\AddressRepository;
use Infrangible\CustomerAddressCountries\Test\Unit\HelperTestCase;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterface;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests that addresses are only saved as default addresses for the types their country allows.
 */
class AddressRepositoryTest extends HelperTestCase
{
    /**
     * Returns the country, whether the module is enabled and the expected default flags that are removed.
     *
     * @return array<string, array{string, bool, list<string>}>
     */
    public static function addresses(): array
    {
        return [
            'country for shipping and billing' => ['DE', true, []],
            'country only for billing'         => ['FR', true, ['shipping']],
            'country for neither'              => ['CH', true, ['shipping', 'billing']],
            'disabled'                         => ['FR', false, []]
        ];
    }

    /**
     * Checks which default flags of an address are removed before it is saved.
     *
     * @dataProvider addresses
     *
     * @param string $countryId
     * @param bool $enabled
     * @param list<string> $expectedRemoved
     */
    #[DataProvider('addresses')]
    public function testRemovesTheDefaultFlagsThatTheCountryDoesNotAllow(
        string $countryId,
        bool $enabled,
        array $expectedRemoved
    ): void {
        $removed = [];

        $address = $this->createStub(AddressInterface::class);
        $address->method('getCountryId')->willReturn($countryId);
        $recorder = function (string $type) use (&$removed, $address): Closure {
            return function (bool $isDefault) use (&$removed, $address, $type): AddressInterface {
                if (! $isDefault) {
                    $removed[] = $type;
                }

                return $address;
            };
        };

        $address->method('setIsDefaultShipping')->willReturnCallback($recorder('shipping'));
        $address->method('setIsDefaultBilling')->willReturnCallback($recorder('billing'));

        $plugin = new AddressRepository($this->createHelper($enabled));

        $this->assertSame(
            [$address],
            $plugin->beforeSave($this->createStub(AddressRepositoryInterface::class), $address)
        );
        $this->assertSame($expectedRemoved, $removed);
    }
}

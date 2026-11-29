<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Test\Unit\Model\Quote\ValidationRules;

use Infrangible\CustomerAddressCountries\Model\Quote\ValidationRules\AddressCountryValidationRule;
use Infrangible\CustomerAddressCountries\Test\Unit\HelperTestCase;
use Magento\Framework\Phrase;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests the check of the countries before an order is placed.
 */
class AddressCountryValidationRuleTest extends HelperTestCase
{
    /**
     * Returns the countries of the addresses, whether the quote is virtual, whether the module is enabled and the
     * expected errors.
     *
     * @return array<string, array{string, list<string>, bool, bool, list<string>}>
     */
    public static function quotes(): array
    {
        $billingError = 'Billing to this country is not possible. Please change the billing address.';
        $shippingError = 'Shipping to this country is not possible. Please change the shipping address.';

        return [
            'allowed countries'                 => ['FR', ['DE'], false, true, []],
            'billing country not allowed'       => ['CH', ['AT'], false, true, [$billingError]],
            'shipping country not allowed'      => ['DE', ['FR'], false, true, [$shippingError]],
            'one shipping country not allowed'  => ['DE', ['DE', 'IT', 'FR'], false, true, [$shippingError]],
            'both countries not allowed'        => ['CH', ['IT'], false, true, [$billingError, $shippingError]],
            'virtual quote'                     => ['FR', ['IT'], true, true, []],
            'empty countries'                   => ['', [''], false, true, []],
            'disabled'                          => ['CH', ['FR'], false, false, []]
        ];
    }

    /**
     * Returns an address of the quote in a country.
     *
     * @param string $countryId
     *
     * @return Address
     */
    private function createAddress(string $countryId): Address
    {
        $address = $this->createStub(Address::class);
        $address->method('getCountryId')->willReturn($countryId);

        return $address;
    }

    /**
     * Checks the errors of the countries of a quote.
     *
     * @dataProvider quotes
     *
     * @param string $billingCountryId
     * @param list<string> $shippingCountryIds
     * @param bool $isVirtual
     * @param bool $enabled
     * @param list<string> $expectedErrors
     */
    #[DataProvider('quotes')]
    public function testValidatesTheCountriesOfTheAddresses(
        string $billingCountryId,
        array $shippingCountryIds,
        bool $isVirtual,
        bool $enabled,
        array $expectedErrors
    ): void {
        $quote = $this->createStub(Quote::class);
        $quote->method('getStoreId')->willReturn(1);
        $quote->method('isVirtual')->willReturn($isVirtual);
        $quote->method('getBillingAddress')->willReturn($this->createAddress($billingCountryId));
        $quote->method('getAllShippingAddresses')->willReturn(
            array_map($this->createAddress(...), $shippingCountryIds)
        );

        $validationResultFactory = $this->createStub(ValidationResultFactory::class);
        $validationResultFactory->method('create')->willReturnCallback(
            fn(array $data): ValidationResult => new ValidationResult($data[ 'errors' ])
        );

        $rule = new AddressCountryValidationRule($validationResultFactory, $this->createHelper($enabled));
        $results = $rule->validate($quote);

        $this->assertCount(1, $results);
        $this->assertSame(
            $expectedErrors,
            array_map(
                fn(mixed $error): string => is_string($error) || $error instanceof Phrase ? (string)$error : '',
                $results[ 0 ]->getErrors()
            )
        );
    }
}

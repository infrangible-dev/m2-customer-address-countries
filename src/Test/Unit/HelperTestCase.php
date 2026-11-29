<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Test\Unit;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Magento\Directory\Model\AllowedCountries;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Shipping\Helper\Carrier;
use PHPUnit\Framework\TestCase;

/**
 * Creates the helper of the module with a configuration of the countries: Germany and Austria for shipping, the
 * countries of the European Union in the test for billing.
 */
abstract class HelperTestCase extends TestCase
{
    /** The countries of "Allow Countries". */
    protected const SHIPPING_COUNTRIES = ['DE', 'AT'];

    /** The countries of "European Union Countries". */
    protected const EU_COUNTRIES = ['AT', 'DE', 'FR', 'IT'];

    /**
     * Returns the configuration with the setting of the module and the lists of countries.
     *
     * @param bool $enabled
     * @param string $allowCountries
     * @param string $euCountries
     *
     * @return ScopeConfigInterface
     */
    protected function createScopeConfig(
        bool $enabled,
        string $allowCountries = 'DE,AT',
        string $euCountries = 'AT,DE,FR,IT'
    ): ScopeConfigInterface {
        $values = [
            Data::XML_PATH_ENABLED                   => $enabled ? '1' : '0',
            AllowedCountries::ALLOWED_COUNTRIES_PATH => $allowCountries,
            Carrier::XML_PATH_EU_COUNTRIES_LIST      => $euCountries
        ];

        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(fn(string $path): ?string => $values[ $path ] ?? null);
        $scopeConfig->method('isSetFlag')->willReturnCallback(
            fn(string $path): bool => ($values[ $path ] ?? '0') === '1'
        );

        return $scopeConfig;
    }

    /**
     * Returns the helper with the setting of the module and the lists of countries.
     *
     * @param bool $enabled
     * @param string $allowCountries
     * @param string $euCountries
     *
     * @return Data
     */
    protected function createHelper(
        bool $enabled,
        string $allowCountries = 'DE,AT',
        string $euCountries = 'AT,DE,FR,IT'
    ): Data {
        $countryIds = explode(',', $allowCountries);

        $allowedCountries = $this->createStub(AllowedCountries::class);
        $allowedCountries->method('getAllowedCountries')->willReturn(array_combine($countryIds, $countryIds));

        return new Data($this->createScopeConfig($enabled, $allowCountries, $euCountries), $allowedCountries);
    }
}

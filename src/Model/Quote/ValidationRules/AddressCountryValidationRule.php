<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerAddressCountries\Model\Quote\ValidationRules;

use Infrangible\CustomerAddressCountries\Helper\Data;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\ValidationRules\QuoteValidationRuleInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Checks before an order is placed that the billing country is allowed for billing addresses and the shipping
 * countries are allowed for shipping addresses, in every checkout that places the order with Magento's quote
 * validation (the standard checkout, PayPal Express and others).
 */
class AddressCountryValidationRule implements QuoteValidationRuleInterface
{
    /**
     * @param ValidationResultFactory $validationResultFactory
     * @param Data $helper
     */
    public function __construct(
        protected ValidationResultFactory $validationResultFactory,
        protected Data $helper
    ) {
    }

    /**
     * Returns the errors of countries that are not allowed for the type of their address.
     *
     * @param Quote $quote
     *
     * @return ValidationResult[]
     */
    public function validate(Quote $quote): array
    {
        $errors = [];
        $storeId = (int)$quote->getStoreId();

        if ($this->helper->isEnabled(ScopeInterface::SCOPE_STORE, $storeId)) {
            $billingCountryId = $quote->getBillingAddress()->getCountryId();

            if (! empty($billingCountryId) && ! $this->helper->isBillingCountry($billingCountryId, $storeId)) {
                $errors[] = __('Billing to this country is not possible. Please change the billing address.');
            }

            if (! $quote->isVirtual()) {
                foreach ($quote->getAllShippingAddresses() as $shippingAddress) {
                    $shippingCountryId = $shippingAddress->getCountryId();

                    if (! empty($shippingCountryId) &&
                        ! $this->helper->isShippingCountry($shippingCountryId, $storeId)) {
                        $errors[] = __(
                            'Shipping to this country is not possible. Please change the shipping address.'
                        );
                        break;
                    }
                }
            }
        }

        return [$this->validationResultFactory->create(['errors' => $errors])];
    }
}

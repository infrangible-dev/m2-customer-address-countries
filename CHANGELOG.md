# Changelog

## 2.1.0

### Added

- The address form of Hyvä themes only allows an address as default address if its country is allowed for it.

## 2.0.1

### Changed

- The script of the address lists of the checkout explains why it reads the countries from `window.checkoutConfig` and
  suppresses the finding of PhpStorm and of the ESLint check for it: no model of Magento returns the configuration
  of other modules, and the configuration of the components comes too late for the shipping step.

## 2.0.0

### Breaking changes

- The module was renamed to describe what it does: the package is `infrangible/m2-customer-address-countries` instead
  of `tofex/m2-customer-non-discrimination`, the module `Infrangible_CustomerAddressCountries` instead of
  `Tofex_CustomerNonDiscrimination` and the namespace `Infrangible\CustomerAddressCountries` instead of
  `Tofex\CustomerNonDiscrimination`.
- The setting has the path `infrangible_customeraddresscountries/general/enabled` instead of the path of the Tofex
  module and is in the section "Customer Address Countries" of the tab "Infrangible Solutions" of the configuration,
  with the ACL resource `Infrangible_CustomerAddressCountries::config_infrangible_customeraddresscountries`. The
  setting of version 1.x is not taken over; enable the module again.
- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.0 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-foundation` 3.0 instead of `tofex/m2-base` and `tofex/m2-util`.
- No preferences any more: the default flags of addresses are removed by a plugin of the address repository instead of
  a replaced controller `Magento\Customer\Controller\Address\FormPost`, the countries for billing are added to the
  section "directory-data" by a plugin instead of a replaced `Magento\Checkout\CustomerData\DirectoryData`, and
  Magento's country validator reads the allowed countries with `Model\Directory\AllowedAddressCountries` instead of
  being replaced by a copy. The classes `Helper\Config`, `Helper\Directory`, `Block\AllowCountries`,
  `Controller\Address\FormPost`, `Model\DirectoryData`, `Model\Address\Validator\Country` and the plugins in
  `Model\Plugin` are removed; the settings and countries are read with `Helper\Data`.
- The template of the address form is `address-form.phtml` with the view model `ViewModel\AddressForm`, its script
  `js/address-form.js` instead of `js/tofex/customer_non_discrimination.js`. The unused scripts
  `js/view/billing-address-tofex.js`, `js/view/billing-address/list.js`, `js/view/shipping-address/list.js` and the
  address lists in `js/model` are replaced by `js/model/shipping-address-list.js` and
  `js/model/billing-address-list.js`.
- The classes have native types and use constructor property promotion.

### Changed

- The messages of countries that are not allowed say what to change: "Shipping to this country is not possible. Please
  change the shipping address." and "Billing to this country is not possible. Please change the billing address."
- The rejection of a saved shipping address in the checkout is a message for the customer instead of a general error.

### Fixed

- The address form of the customer account offered the countries for billing only if Magento had not cached its
  country select before, which is shared by all forms of a store; the configuration cache no longer has to be refreshed
  after the setting was changed.
- Countries for billing with regions (for example Italy or Spain) could not be saved in the address form or selected
  with their region in the checkout: their regions are now provided like those of the countries for shipping.
- Orders of virtual products, which have no shipping address, are no longer rejected for their shipping country.

### Added

- The checkout only offers logged-in customers their saved addresses whose country is allowed for the type of address,
  and only selects a default or only address as shipping address if its country is allowed for shipping.
- The shipping step of the checkout rejects shipping addresses in countries that are not allowed for shipping.
- Translations into 24 languages.
- Unit tests.

<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Reference data: licensing models, license types, countries and currencies.
 * See https://netlicensing.io/wiki/utility-services
 */
class UtilityService
{
    use ServiceSupport;

    /**
     * Lists the license types. Each entry is an array with the key "name", for example ['name' => 'FEATURE'].
     *
     * @param Context $context
     * @return Page of array
     * @throws RestException
     */
    public static function listLicenseTypes(Context $context): Page
    {
        return self::listNames($context, Constants::UTILITY_ENDPOINT_PATH_LICENSE_TYPES);
    }

    /**
     * Lists the licensing models. Each entry is an array with the key "name", for example ['name' => 'Subscription'].
     *
     * @param Context $context
     * @return Page of array
     * @throws RestException
     */
    public static function listLicensingModels(Context $context): Page
    {
        return self::listNames($context, Constants::UTILITY_ENDPOINT_PATH_LICENSING_MODELS);
    }

    /**
     * Lists the countries with their VAT rate.
     *
     * @param Context $context
     * @param string|null $filter optional filter
     * @return Page of Country
     * @throws RestException
     */
    public static function listCountries(Context $context, ?string $filter = null): Page
    {
        $response = NetLicensingService::getInstance()->get($context,
            self::path(Constants::UTILITY_ENDPOINT_PATH, Constants::UTILITY_ENDPOINT_PATH_COUNTRIES), self::filterParams($filter));

        return self::page($response, [ItemToCountryConverter::class, 'convert']);
    }

    /**
     * Lists the currencies prices can use. Each entry is an array with the key "name", for example ['name' => 'EUR'].
     *
     * @param Context $context
     * @return Page of array
     * @throws RestException
     */
    public static function listCurrencies(Context $context): Page
    {
        return self::listNames($context, Constants::UTILITY_ENDPOINT_PATH_CURRENCIES);
    }

    /**
     * @throws RestException
     */
    private static function listNames(Context $context, string $endpoint): Page
    {
        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::UTILITY_ENDPOINT_PATH, $endpoint));

        return self::page($response, [ItemToArrayConverter::class, 'convert']);
    }
}

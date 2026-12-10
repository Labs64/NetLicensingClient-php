<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Product modules: create, read, update and delete. A product module sets the licensing model.
 * See https://netlicensing.io/wiki/product-module-services
 */
class ProductModuleService
{
    use ServiceSupport;

    /**
     * Creates a product module.
     *
     * @param Context $context
     * @param string $productNumber product the module belongs to
     * @param ProductModule $productModule the properties of the new module; licensingModel is required
     * @return ProductModule|null the created product module
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function create(Context $context, string $productNumber, ProductModule $productModule): ?ProductModule
    {
        CheckUtils::paramNotEmpty($productNumber, Constants::PRODUCT_NUMBER);

        $productModule->setProperty(Constants::PRODUCT_NUMBER, $productNumber);

        $response = NetLicensingService::getInstance()
            ->post($context, Constants::PRODUCT_MODULE_ENDPOINT_PATH, $productModule->asPropertiesMap());

        return self::first($response, [ItemToProductModuleConverter::class, 'convert']);
    }

    /**
     * Gets a product module by its number.
     *
     * @param Context $context
     * @param string $number product module number
     * @return ProductModule|null
     * @throws MalformedArgumentsException
     * @throws RestException with error id NotFoundException (HTTP 400) when the module does not exist
     */
    public static function get(Context $context, string $number): ?ProductModule
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::PRODUCT_MODULE_ENDPOINT_PATH, $number));

        return self::first($response, [ItemToProductModuleConverter::class, 'convert']);
    }

    /**
     * Lists the vendor's product modules.
     *
     * @param Context $context
     * @param string|null $filter optional filter, for example "productNumber=P001" or "page=0;items=50"
     * @return Page of ProductModule
     * @throws RestException
     */
    public static function getList(Context $context, ?string $filter = null): Page
    {
        $response = NetLicensingService::getInstance()
            ->get($context, Constants::PRODUCT_MODULE_ENDPOINT_PATH, self::filterParams($filter));

        return self::page($response, [ItemToProductModuleConverter::class, 'convert']);
    }

    /**
     * Updates a product module with the properties $productModule holds.
     *
     * @param Context $context
     * @param string $number number of the module to update
     * @param ProductModule $productModule the properties to change
     * @return ProductModule|null the updated product module
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function update(Context $context, string $number, ProductModule $productModule): ?ProductModule
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->post($context, self::path(Constants::PRODUCT_MODULE_ENDPOINT_PATH, $number), $productModule->asPropertiesMap());

        return self::first($response, [ItemToProductModuleConverter::class, 'convert']);
    }

    /**
     * Deletes a product module.
     *
     * @param Context $context
     * @param string $number product module number
     * @param bool $forceCascade also delete its license templates and the licenses made from them
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function delete(Context $context, string $number, bool $forceCascade = false): void
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        NetLicensingService::getInstance()
            ->delete($context, self::path(Constants::PRODUCT_MODULE_ENDPOINT_PATH, $number), self::cascadeParams($forceCascade));
    }
}

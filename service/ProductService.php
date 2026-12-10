<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Products: create, read, update, delete, and resolve promo codes.
 * See https://netlicensing.io/wiki/product-services
 */
class ProductService
{
    use ServiceSupport;

    /**
     * Creates a product.
     *
     * @param Context $context
     * @param Product $product the properties of the new product; NetLicensing generates a number if none is set
     * @return Product|null the created product
     * @throws RestException
     */
    public static function create(Context $context, Product $product): ?Product
    {
        $response = NetLicensingService::getInstance()
            ->post($context, Constants::PRODUCT_ENDPOINT_PATH, $product->asPropertiesMap());

        return self::first($response, [ItemToProductConverter::class, 'convert']);
    }

    /**
     * Gets a product by its number.
     *
     * @param Context $context
     * @param string $number product number
     * @return Product|null
     * @throws MalformedArgumentsException
     * @throws RestException with error id NotFoundException (HTTP 400) when the product does not exist
     */
    public static function get(Context $context, string $number): ?Product
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::PRODUCT_ENDPOINT_PATH, $number));

        return self::first($response, [ItemToProductConverter::class, 'convert']);
    }

    /**
     * Lists the vendor's products.
     *
     * @param Context $context
     * @param string|null $filter optional filter, for example "page=0;items=50"
     * @return Page of Product
     * @throws RestException
     */
    public static function getList(Context $context, ?string $filter = null): Page
    {
        $response = NetLicensingService::getInstance()
            ->get($context, Constants::PRODUCT_ENDPOINT_PATH, self::filterParams($filter));

        return self::page($response, [ItemToProductConverter::class, 'convert']);
    }

    /**
     * Updates a product with the properties $product holds.
     *
     * @param Context $context
     * @param string $number number of the product to update
     * @param Product $product the properties to change
     * @return Product|null the updated product
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function update(Context $context, string $number, Product $product): ?Product
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->post($context, self::path(Constants::PRODUCT_ENDPOINT_PATH, $number), $product->asPropertiesMap());

        return self::first($response, [ItemToProductConverter::class, 'convert']);
    }

    /**
     * Deletes a product.
     *
     * @param Context $context
     * @param string $number product number
     * @param bool $forceCascade also delete the product modules, licensees and everything below them
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function delete(Context $context, string $number, bool $forceCascade = false): void
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        NetLicensingService::getInstance()
            ->delete($context, self::path(Constants::PRODUCT_ENDPOINT_PATH, $number), self::cascadeParams($forceCascade));
    }

    /**
     * Finds the discount license template that a promo code stands for.
     *
     * @param Context $context
     * @param string $productNumber product the promo code belongs to
     * @param string $promoCode the code the customer entered
     * @param string|float|int|null $cartTotal optional cart total; the discount applies only when it reaches the
     * template's minimum cart total. Pass a string such as "49.90" to send the exact value.
     * @return LicenseTemplate|null the discount license template
     * @throws MalformedArgumentsException
     * @throws RestException with error id NotFoundException (HTTP 400) when the code is unknown or expired
     */
    public static function resolveDiscount(Context $context, string $productNumber, string $promoCode,
                                           string|float|int|null $cartTotal = null): ?LicenseTemplate
    {
        CheckUtils::paramNotEmpty($productNumber, Constants::PRODUCT_NUMBER);
        CheckUtils::paramNotEmpty($promoCode, Constants::PROMO_CODE);

        $params = is_null($cartTotal) ? [] : [Constants::CART_TOTAL => (string)$cartTotal];

        $response = NetLicensingService::getInstance()->post($context,
            self::path(Constants::PRODUCT_ENDPOINT_PATH, $productNumber, Constants::PRODUCT_ENDPOINT_PATH_DISCOUNT,
                $promoCode, Constants::PRODUCT_ENDPOINT_PATH_RESOLVE), $params);

        return self::first($response, [ItemToLicenseTemplateConverter::class, 'convert']);
    }
}

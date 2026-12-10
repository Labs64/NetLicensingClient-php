<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Payment methods of the vendor's shop: read and enable or disable them.
 * See https://netlicensing.io/wiki/payment-method-services
 */
class PaymentMethodService
{
    use ServiceSupport;

    /**
     * Gets a payment method by its number, for example "PAYPAL".
     *
     * @param Context $context
     * @param string $number payment method number
     * @return PaymentMethod|null
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function get(Context $context, string $number): ?PaymentMethod
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::PAYMENT_METHOD_ENDPOINT_PATH, $number));

        return self::first($response, [ItemToPaymentMethodConverter::class, 'convert']);
    }

    /**
     * Lists the payment methods.
     *
     * @param Context $context
     * @param string|null $filter optional filter, for example "active=true"
     * @return Page of PaymentMethod
     * @throws RestException
     */
    public static function getList(Context $context, ?string $filter = null): Page
    {
        $response = NetLicensingService::getInstance()
            ->get($context, Constants::PAYMENT_METHOD_ENDPOINT_PATH, self::filterParams($filter));

        return self::page($response, [ItemToPaymentMethodConverter::class, 'convert']);
    }

    /**
     * Updates a payment method with the properties $paymentMethod holds, for example active.
     *
     * @param Context $context
     * @param string $number payment method number
     * @param PaymentMethod $paymentMethod the properties to change
     * @return PaymentMethod|null the updated payment method
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function update(Context $context, string $number, PaymentMethod $paymentMethod): ?PaymentMethod
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->post($context, self::path(Constants::PAYMENT_METHOD_ENDPOINT_PATH, $number), $paymentMethod->asPropertiesMap());

        return self::first($response, [ItemToPaymentMethodConverter::class, 'convert']);
    }
}

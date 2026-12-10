<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Transactions: create, read, update, and send order confirmations.
 * See https://netlicensing.io/wiki/transaction-services
 */
class TransactionService
{
    use ServiceSupport;

    /**
     * Creates a transaction. Set status (PENDING or CLOSED) and source (SHOP).
     *
     * @param Context $context
     * @param Transaction $transaction properties of the new transaction
     * @return Transaction|null the created transaction
     * @throws RestException
     */
    public static function create(Context $context, Transaction $transaction): ?Transaction
    {
        $response = NetLicensingService::getInstance()
            ->post($context, Constants::TRANSACTION_ENDPOINT_PATH, $transaction->asPropertiesMap());

        return self::first($response, [ItemToTransactionConverter::class, 'convert']);
    }

    /**
     * Gets a transaction by its number.
     *
     * @param Context $context
     * @param string $number transaction number
     * @return Transaction|null
     * @throws MalformedArgumentsException
     * @throws RestException with error id NotFoundException (HTTP 400) when the transaction does not exist
     */
    public static function get(Context $context, string $number): ?Transaction
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::TRANSACTION_ENDPOINT_PATH, $number));

        return self::first($response, [ItemToTransactionConverter::class, 'convert']);
    }

    /**
     * Lists the vendor's transactions.
     *
     * @param Context $context
     * @param string|null $filter optional filter, for example "page=0;items=50"
     * @return Page of Transaction
     * @throws RestException
     */
    public static function getList(Context $context, ?string $filter = null): Page
    {
        $response = NetLicensingService::getInstance()
            ->get($context, Constants::TRANSACTION_ENDPOINT_PATH, self::filterParams($filter));

        return self::page($response, [ItemToTransactionConverter::class, 'convert']);
    }

    /**
     * Updates a transaction with the properties $transaction holds.
     *
     * @param Context $context
     * @param string $number number of the transaction to update
     * @param Transaction $transaction the properties to change
     * @return Transaction|null the updated transaction
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function update(Context $context, string $number, Transaction $transaction): ?Transaction
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->post($context, self::path(Constants::TRANSACTION_ENDPOINT_PATH, $number), $transaction->asPropertiesMap());

        return self::first($response, [ItemToTransactionConverter::class, 'convert']);
    }

    /**
     * Sends the order confirmation e-mail of a transaction to the licensee. Each call sends an e-mail.
     *
     * @param Context $context
     * @param string $number transaction number
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function sendOrderConfirmation(Context $context, string $number): void
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        NetLicensingService::getInstance()->get($context,
            self::path(Constants::TRANSACTION_ENDPOINT_PATH, $number, Constants::TRANSACTION_ENDPOINT_PATH_SEND_ORDER_CONFIRMATION));
    }
}

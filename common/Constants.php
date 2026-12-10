<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;


class Constants
{
    const NETLICENSING_VERSION = '2.8.0';

    const NUMBER = 'number';
    const CASCADE = 'forceCascade';
    const FILTER = 'filter';

    /**
     * Security modes
     */
    const BASIC_AUTHENTICATION = 'BASIC_AUTH';
    const APIKEY_IDENTIFICATION = 'APIKEY';
    const ANONYMOUS_IDENTIFICATION = 'ANONYMOUS';

    /**
     * @deprecated
     */
    const XML_NS = 'http://netlicensing.labs64.com/schema/context';

    /**
     * Licensing Models
     */
    const LICENSING_MODEL_TRY_AND_BUY = "TryAndBuy";
    const LICENSING_MODEL_RENTAL = "Rental";
    const LICENSING_MODEL_SUBSCRIPTION = "Subscription";
    const LICENSING_MODEL_FLOATING = "Floating";
    const LICENSING_MODEL_MULTI_FEATURE = "MultiFeature";
    const LICENSING_MODEL_MULTI_PAY_PER_USE = "PayPerUse";
    const LICENSING_MODEL_PRICING_TABLE = "PricingTable";
    const LICENSING_MODEL_QUOTA = "Quota";
    const LICENSING_MODEL_NODE_LOCKED = "NodeLocked";
    const LICENSING_MODEL_DISCOUNT = "Discount";

    /**
     * License types
     */
    const LICENSE_TYPE_FEATURE = 'FEATURE';
    const LICENSE_TYPE_TIMEVOLUME = 'TIMEVOLUME';
    const LICENSE_TYPE_FLOATING = 'FLOATING';
    const LICENSE_TYPE_QUANTITY = 'QUANTITY';

    /**
     * Units of a license's timeVolume
     */
    const TIME_VOLUME_PERIOD_DAY = 'DAY';
    const TIME_VOLUME_PERIOD_WEEK = 'WEEK';
    const TIME_VOLUME_PERIOD_MONTH = 'MONTH';
    const TIME_VOLUME_PERIOD_YEAR = 'YEAR';

    /**
     * Currencies
     */
    const CURRENCY_EUR = 'EUR';
    const CURRENCY_USD = 'USD';

    /**
     * Validation: request parameters. Parameters of a licensing model go per product module, see
     * ValidationParameters::setProductModuleValidationParameters().
     */
    const VALIDATION_DRY_RUN = 'dryRun';
    const VALIDATION_FOR_OFFLINE_USE = 'forOfflineUse';
    const VALIDATION_SESSION_ID = 'sessionId';
    const VALIDATION_ACTION = 'action';
    const VALIDATION_ACTION_CHECK_OUT = 'checkOut';
    const VALIDATION_ACTION_CHECK_IN = 'checkIn';
    const VALIDATION_MAX_CHECKOUT_VALIDITY = 'maxCheckoutValidity';
    const VALIDATION_NODE_SECRET = 'nodeSecret';
    const VALIDATION_USED_QUANTITY = 'usedQuantity';
    const VALIDATION_RESERVE_QUANTITY = 'reserveQuantity';

    /**
     * Licensing model operations
     */
    const LICENSING_MODEL_ENDPOINT_PATH = 'licensingmodel';
    const LICENSING_MODEL_ENDPOINT_PATH_RENDER = 'render';

    /**
     * Licensee
     */
    const LICENSEE_ENDPOINT_PATH = 'licensee';
    const LICENSEE_ENDPOINT_PATH_VALIDATE = 'validate';
    const LICENSEE_ENDPOINT_PATH_TRANSFER = 'transfer';
    const LICENSEE_NUMBER = 'licenseeNumber';
    const LICENSEE_PROP_LICENSEE_NAME = 'licenseeName';
    /**
     * @deprecated please use License::LICENSE_PROP_LICENSEE_SECRET instead.
     */
    const LICENSEE_PROP_LICENSEE_SECRET = 'licenseeSecret';
    const LICENSEE_SOURCE_LICENSEE_NUMBER = 'sourceLicenseeNumber';

    /**
     * License
     */
    const LICENSE_ENDPOINT_PATH = 'license';
    const LICENSE_NUMBER = 'licenseNumber';
    const LICENSE_PROP_LICENSEE_SECRET = 'licenseeSecret';

    /*
     * License Template
     */
    const LICENSE_TEMPLATE_ENDPOINT_PATH = 'licensetemplate';
    const LICENSE_TEMPLATE_NUMBER = 'licenseTemplateNumber';
    const LICENSE_TEMPLATE_PROP_LICENSEE_SECRET = 'licenseeSecret';

    /**
     * Payment Method
     */
    const PAYMENT_METHOD_ENDPOINT_PATH = 'paymentmethod';

    /**
     * Product Module
     */
    const PRODUCT_MODULE_ENDPOINT_PATH = 'productmodule';
    const PRODUCT_MODULE_NUMBER = 'productModuleNumber';
    const PRODUCT_MODULE_PROP_LICENSEE_SECRET_MODE = 'licenseeSecretMode';

    /*
     * Product
     */
    const PRODUCT_ENDPOINT_PATH = 'product';
    const PRODUCT_NUMBER = 'productNumber';
    const PRODUCT_ENDPOINT_PATH_DISCOUNT = 'discount';
    const PRODUCT_ENDPOINT_PATH_RESOLVE = 'resolve';
    const PROMO_CODE = 'promoCode';
    const CART_TOTAL = 'cartTotal';

    /*
    * Token
    */
    const TOKEN_ENDPOINT_PATH = 'token';
    const TOKEN_EXPIRATION_TIME = 'expirationTime';
    const TOKEN_TYPE = 'tokenType';
    const TOKEN_TYPE_DEFAULT = 'DEFAULT';
    const TOKEN_TYPE_APIKEY = 'APIKEY';
    const TOKEN_TYPE_SHOP = 'SHOP';
    const TOKEN_TYPE_ACTION = 'ACTION';
    const TOKEN_ACTION = 'action';
    const TOKEN_ACTION_LICENSEE_LOGIN = 'licenseeLogin';
    const TOKEN_API_KEY_ROLE = 'apiKeyRole';
    const TOKEN_PRIVATE_KEY = 'privateKey';

    /**
     * API key roles, lowest first. ROLE_APIKEY_LICENSEE (the default) may validate, transfer and create shop tokens.
     */
    const API_KEY_ROLE_LICENSEE = 'ROLE_APIKEY_LICENSEE';
    const API_KEY_ROLE_ANALYTICS = 'ROLE_APIKEY_ANALYTICS';
    const API_KEY_ROLE_OPERATION = 'ROLE_APIKEY_OPERATION';
    const API_KEY_ROLE_MAINTENANCE = 'ROLE_APIKEY_MAINTENANCE';
    const API_KEY_ROLE_ADMIN = 'ROLE_APIKEY_ADMIN';

    /*
    * Transaction
    */
    const TRANSACTION_ENDPOINT_PATH = 'transaction';
    const TRANSACTION_NUMBER = 'transactionNumber';
    const TRANSACTION_DATE_CREATED = "datecreated";
    const TRANSACTION_DATE_CLOSED = "dateclosed";
    const TRANSACTION_ENDPOINT_PATH_SEND_ORDER_CONFIRMATION = 'sendorderconfirmation';
    const TRANSACTION_STATUS_PENDING = 'PENDING';
    const TRANSACTION_STATUS_CLOSED = 'CLOSED';
    const TRANSACTION_SOURCE_SHOP = 'SHOP';

    /*
     * Bundle
     */
    const BUNDLE_ENDPOINT_PATH = 'bundle';
    const BUNDLE_ENDPOINT_PATH_OBTAIN = 'obtain';
    const BUNDLE_NUMBER = 'bundleNumber';
    const BUNDLE_LICENSE_TEMPLATE_NUMBERS = 'licenseTemplateNumbers';

    /*
     * Notification
     */
    const NOTIFICATION_ENDPOINT_PATH = 'notification';
    const NOTIFICATION_EVENTS = 'events';
    const NOTIFICATION_EVENT_LICENSEE_CREATED = 'LICENSEE_CREATED';
    const NOTIFICATION_EVENT_LICENSE_CREATED = 'LICENSE_CREATED';
    const NOTIFICATION_EVENT_WARNING_LEVEL_CHANGED = 'WARNING_LEVEL_CHANGED';
    const NOTIFICATION_EVENT_PAYMENT_TRANSACTION_PROCESSED = 'PAYMENT_TRANSACTION_PROCESSED';
    const NOTIFICATION_PROTOCOL_WEBHOOK = 'WEBHOOK';

    /*
     * Reporting
     */
    const REPORTING_ENDPOINT_PATH = 'reporting';
    const REPORT_REQUESTS_DAY = 'requests-day';
    const REPORT_LICENSES_REVENUE_DAY = 'licenses-revenue-day';
    const REPORT_REVENUE_LICENSE_TYPE = 'revenue-license-type';

    /**
     * Utility
     */
    const UTILITY_ENDPOINT_PATH = 'utility';
    const UTILITY_ENDPOINT_PATH_LICENSE_TYPES = 'licenseTypes';
    const UTILITY_ENDPOINT_PATH_LICENSING_MODELS = 'licensingModels';
    const UTILITY_ENDPOINT_PATH_COUNTRIES = 'countries';
    const UTILITY_ENDPOINT_PATH_CURRENCIES = 'currencies';

    /**
     * Vendor
     */
    const VENDOR_NUMBER = 'vendorNumber';

    /**
     * Warning Level
     */
    const WARNING_LEVEL_GREEN = 'GREEN';
    const WARNING_LEVEL_YELLOW = 'YELLOW';
    const WARNING_LEVEL_RED = 'RED';
}

<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 *
 * Loads the library without Composer: require_once 'path/to/netlicensing.php';
 * With Composer, the autoloader loads the classes and this file is not needed.
 */

require_once(__DIR__ . '/common/Constants.php');

require_once(__DIR__ . '/converter/ItemToArrayConverter.php');
require_once(__DIR__ . '/converter/ItemsToArrayConverter.php');
require_once(__DIR__ . '/converter/ItemToProductConverter.php');
require_once(__DIR__ . '/converter/ItemToProductModuleConverter.php');
require_once(__DIR__ . '/converter/ItemToLicenseTemplateConverter.php');
require_once(__DIR__ . '/converter/ItemToLicenseeConverter.php');
require_once(__DIR__ . '/converter/ItemToLicenseConverter.php');
require_once(__DIR__ . '/converter/ItemToTransactionConverter.php');
require_once(__DIR__ . '/converter/ItemToTokenConverter.php');
require_once(__DIR__ . '/converter/ItemToPaymentMethodConverter.php');
require_once(__DIR__ . '/converter/ItemToCountryConverter.php');
require_once(__DIR__ . '/converter/ItemToBundleConverter.php');
require_once(__DIR__ . '/converter/ItemToNotificationConverter.php');

require_once(__DIR__ . '/vo/Context.php');
require_once(__DIR__ . '/vo/NetLicensingCurl.php');
require_once(__DIR__ . '/vo/ValidationParameters.php');
require_once(__DIR__ . '/vo/ValidationResults.php');
require_once(__DIR__ . '/vo/Page.php');

require_once(__DIR__ . '/exception/NetLicensingException.php');
require_once(__DIR__ . '/exception/MalformedArgumentsException.php');
require_once(__DIR__ . '/exception/RestException.php');
require_once(__DIR__ . '/exception/BadSignatureException.php');

require_once(__DIR__ . '/util/CheckUtils.php');
require_once(__DIR__ . '/util/SignatureUtils.php');

require_once(__DIR__ . '/entity/traits/Properties.php');
require_once(__DIR__ . '/entity/BaseEntity.php');
require_once(__DIR__ . '/entity/Product.php');
require_once(__DIR__ . '/entity/ProductDiscount.php');
require_once(__DIR__ . '/entity/ProductModule.php');
require_once(__DIR__ . '/entity/LicenseTemplate.php');
require_once(__DIR__ . '/entity/Licensee.php');
require_once(__DIR__ . '/entity/License.php');
require_once(__DIR__ . '/entity/Transaction.php');
require_once(__DIR__ . '/entity/Token.php');
require_once(__DIR__ . '/entity/PaymentMethod.php');
require_once(__DIR__ . '/entity/Country.php');
require_once(__DIR__ . '/entity/Bundle.php');
require_once(__DIR__ . '/entity/Notification.php');
require_once(__DIR__ . '/entity/LicenseTransactionJoin.php');

require_once(__DIR__ . '/service/ServiceSupport.php');
require_once(__DIR__ . '/service/NetLicensingService.php');
require_once(__DIR__ . '/service/ProductService.php');
require_once(__DIR__ . '/service/ProductModuleService.php');
require_once(__DIR__ . '/service/LicenseTemplateService.php');
require_once(__DIR__ . '/service/UtilityService.php');
require_once(__DIR__ . '/service/LicenseeService.php');
require_once(__DIR__ . '/service/LicenseService.php');
require_once(__DIR__ . '/service/TransactionService.php');
require_once(__DIR__ . '/service/TokenService.php');
require_once(__DIR__ . '/service/PaymentMethodService.php');
require_once(__DIR__ . '/service/ValidationService.php');
require_once(__DIR__ . '/service/BundleService.php');
require_once(__DIR__ . '/service/NotificationService.php');
require_once(__DIR__ . '/service/LicensingModelService.php');
require_once(__DIR__ . '/service/ReportingService.php');

<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * The signature of a validation response is missing or does not match the public key in the context.
 * Do not trust the response.
 */
class BadSignatureException extends NetLicensingException
{
}

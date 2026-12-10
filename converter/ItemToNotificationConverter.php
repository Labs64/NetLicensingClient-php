<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

class ItemToNotificationConverter
{
    public static function convert($item): Notification
    {
        return new Notification(ItemToArrayConverter::convert($item));
    }
}

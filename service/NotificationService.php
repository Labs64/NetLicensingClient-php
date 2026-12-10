<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Notifications: webhooks NetLicensing calls when licensees, licenses or payments change.
 * See https://netlicensing.io/wiki/notifications
 */
class NotificationService
{
    use ServiceSupport;

    /**
     * Creates a notification.
     *
     * @param Context $context
     * @param Notification $notification properties of the new notification; name, events, protocol (WEBHOOK) and
     * endpoint are required
     * @return Notification|null the created notification
     * @throws RestException
     */
    public static function create(Context $context, Notification $notification): ?Notification
    {
        $response = NetLicensingService::getInstance()
            ->post($context, Constants::NOTIFICATION_ENDPOINT_PATH, $notification->asPropertiesMap());

        return self::first($response, [ItemToNotificationConverter::class, 'convert']);
    }

    /**
     * Gets a notification by its number.
     *
     * @param Context $context
     * @param string $number notification number
     * @return Notification|null
     * @throws MalformedArgumentsException
     * @throws RestException with error id NotFoundException (HTTP 400) when the notification does not exist
     */
    public static function get(Context $context, string $number): ?Notification
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->get($context, self::path(Constants::NOTIFICATION_ENDPOINT_PATH, $number));

        return self::first($response, [ItemToNotificationConverter::class, 'convert']);
    }

    /**
     * Lists the vendor's notifications.
     *
     * @param Context $context
     * @param string|null $filter optional filter, for example "page=0;items=50"
     * @return Page of Notification
     * @throws RestException
     */
    public static function getList(Context $context, ?string $filter = null): Page
    {
        $response = NetLicensingService::getInstance()
            ->get($context, Constants::NOTIFICATION_ENDPOINT_PATH, self::filterParams($filter));

        return self::page($response, [ItemToNotificationConverter::class, 'convert']);
    }

    /**
     * Updates a notification with the properties $notification holds.
     *
     * @param Context $context
     * @param string $number number of the notification to update
     * @param Notification $notification the properties to change
     * @return Notification|null the updated notification
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function update(Context $context, string $number, Notification $notification): ?Notification
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        $response = NetLicensingService::getInstance()
            ->post($context, self::path(Constants::NOTIFICATION_ENDPOINT_PATH, $number), $notification->asPropertiesMap());

        return self::first($response, [ItemToNotificationConverter::class, 'convert']);
    }

    /**
     * Deletes a notification.
     *
     * @param Context $context
     * @param string $number notification number
     * @throws MalformedArgumentsException
     * @throws RestException
     */
    public static function delete(Context $context, string $number): void
    {
        CheckUtils::paramNotEmpty($number, Constants::NUMBER);

        NetLicensingService::getInstance()
            ->delete($context, self::path(Constants::NOTIFICATION_ENDPOINT_PATH, $number));
    }
}

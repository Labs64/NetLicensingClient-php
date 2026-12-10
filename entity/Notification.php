<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * A notification calls a webhook when one of its events happens.
 *
 * @property string $number unique number; NetLicensing generates one if none is set
 * @property boolean $active
 * @property string $name
 * @property string $protocol WEBHOOK
 * @property string $endpoint URL NetLicensing calls
 * @property string $payload optional custom payload sent with the webhook
 *
 * @method string getNumber($default = null)
 * @method boolean getActive($default = null)
 * @method string getName($default = null)
 * @method string getProtocol($default = null)
 * @method string getEndpoint($default = null)
 * @method string getPayload($default = null)
 * @method Notification setNumber(string $number)
 * @method Notification setActive(bool $active)
 * @method Notification setName(string $name)
 * @method Notification setProtocol(string $protocol)
 * @method Notification setEndpoint(string $endpoint)
 * @method Notification setPayload(string $payload)
 */
class Notification extends BaseEntity
{
    protected array $casts = [
        'active' => 'boolean_string',
    ];

    /**
     * Sets the events that trigger the notification: Constants::NOTIFICATION_EVENT_*.
     *
     * @param string[]|string $events an array of events, or the events comma-separated
     * @return $this
     */
    public function setEvents(array|string $events): Notification
    {
        if (is_array($events)) {
            $events = implode(',', $events);
        }

        return $this->setProperty(Constants::NOTIFICATION_EVENTS, $events);
    }

    /**
     * @return string[] the events that trigger the notification
     */
    public function getEvents(): array
    {
        $events = (string)$this->getProperty(Constants::NOTIFICATION_EVENTS);

        return array_values(array_filter(array_map('trim', explode(',', $events)), 'strlen'));
    }
}

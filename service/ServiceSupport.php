<?php
/**
 * @author    Labs64 <netlicensing@labs64.com>
 * @license   Apache-2.0
 * @link      https://netlicensing.io
 * @copyright 2017 Labs64 NetLicensing
 */

namespace NetLicensing;

/**
 * Helpers shared by the entity services.
 *
 * @internal
 */
trait ServiceSupport
{
    /**
     * Joins path segments; each segment is percent-encoded, so numbers and promo codes can't change the path.
     */
    private static function path(string ...$segments): string
    {
        return implode('/', array_map('rawurlencode', $segments));
    }

    /**
     * Converts the first item of a response, or returns null when the response has none.
     *
     * @param mixed $response decoded JSON response
     * @param callable $convert converts an item into an entity
     */
    private static function first($response, callable $convert): mixed
    {
        if (empty($response->items->item[0])) {
            return null;
        }

        return self::existing($convert($response->items->item[0]));
    }

    /**
     * Converts all items of a response into a page.
     *
     * @param mixed $response decoded JSON response
     * @param callable $convert converts an item into an entity or array
     */
    private static function page($response, callable $convert): Page
    {
        $content = [];

        foreach ($response->items->item ?? [] as $item) {
            $content[] = self::existing($convert($item));
        }

        return new Page(
            $content,
            (int)($response->items->pagenumber ?? 0),
            (int)($response->items->itemsnumber ?? 0),
            (int)($response->items->totalpages ?? 0),
            (int)($response->items->totalitems ?? 0)
        );
    }

    private static function existing(mixed $entity): mixed
    {
        if ($entity instanceof BaseEntity) {
            $entity->exists = true;
        }

        return $entity;
    }

    private static function filterParams(?string $filter): array
    {
        return is_null($filter) ? [] : [Constants::FILTER => $filter];
    }

    private static function cascadeParams(bool $forceCascade): array
    {
        return [Constants::CASCADE => $forceCascade ? 'true' : 'false'];
    }
}

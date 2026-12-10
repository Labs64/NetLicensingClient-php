<?php

namespace NetLicensing\Tests;

/**
 * Builds NetLicensing JSON responses for tests.
 */
final class Json
{
    /**
     * @param array $items each [type, [name => value], [[listName, [name => value], [nested lists]], ...]]
     * @param array $infos each [id, type, value]
     * @param array $paging pagenumber, itemsnumber, totalpages, totalitems
     */
    public static function envelope(array $items, array $infos = [], array $paging = [], ?string $ttl = null): array
    {
        return [
            'signature' => null,
            'infos' => ['info' => array_map(fn($i) => ['value' => $i[2], 'id' => $i[0], 'type' => $i[1]], $infos)],
            'items' => $items === [] && $paging === [] ? null : [
                'item' => array_map(fn($item) => self::item($item[1] ?? [], $item[2] ?? []) + ['type' => $item[0]], $items),
                'pagenumber' => $paging['pagenumber'] ?? null,
                'itemsnumber' => $paging['itemsnumber'] ?? null,
                'totalpages' => $paging['totalpages'] ?? null,
                'totalitems' => $paging['totalitems'] ?? null,
                'hasnext' => $paging['hasnext'] ?? null,
            ],
            'id' => null,
            'ttl' => $ttl,
        ];
    }

    public static function error(string $id, string $message): string
    {
        return json_encode(self::envelope([], [[$id, 'ERROR', $message]]));
    }

    private static function item(array $properties, array $lists): array
    {
        $item = ['property' => [], 'list' => []];

        foreach ($properties as $name => $value) {
            $item['property'][] = ['value' => (string)$value, 'name' => $name];
        }

        foreach ($lists as $list) {
            $item['list'][] = self::item($list[1] ?? [], $list[2] ?? []) + ['name' => $list[0]];
        }

        return $item;
    }

    /**
     * Parses a query string, keeping repeated keys as arrays (PHP's parse_str does not).
     */
    public static function parseQuery(string $query): array
    {
        $params = [];

        foreach ($query === '' ? [] : explode('&', $query) as $pair) {
            [$key, $value] = array_map('urldecode', explode('=', $pair, 2) + [1 => '']);

            if (array_key_exists($key, $params)) {
                $params[$key] = (array)$params[$key];
                $params[$key][] = $value;
            } else {
                $params[$key] = $value;
            }
        }

        return $params;
    }
}

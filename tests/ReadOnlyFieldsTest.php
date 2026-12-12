<?php

namespace NetLicensing\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The list of response-only fields shared by all NetLicensing clients (fixtures/read-only-fields.json).
 */
class ReadOnlyFieldsTest extends TestCase
{
    public static function entities(): array
    {
        $fields = json_decode(file_get_contents(__DIR__ . '/fixtures/read-only-fields.json'), true);
        unset($fields['_comment']);

        return array_map(static fn(string $type) => [$type, $fields[$type]], array_combine(array_keys($fields), array_keys($fields)));
    }

    #[DataProvider('entities')]
    public function testResponseOnlyFieldsAreNotSentBack(string $type, array $case): void
    {
        $class = 'NetLicensing\\' . $type;
        $properties = ['number' => 'X1', 'myCustom' => 'keep'] + $case['required'] + $case['readOnly'] + $case['sent'];

        $map = (new $class($properties))->asPropertiesMap();

        $this->assertSame([], array_keys(array_intersect_key($map, $case['readOnly'])));
        foreach (array_keys($case['sent'] + ['myCustom' => 'keep']) as $key) {
            $this->assertArrayHasKey($key, $map);
        }
    }
}

<?php

declare(strict_types=1);

namespace Bayfront\ArrayHelpers\Tests;

use Bayfront\ArrayHelpers\Arr;
use Error;
use PHPUnit\Framework\TestCase;
use stdClass;
use Stringable;
use TypeError;
use ValueError;

class ArrTestStringable implements Stringable
{

    public function __construct(private string $value)
    {
    }

    public function __toString(): string
    {
        return $this->value;
    }

}

class ArrTest extends TestCase
{

    /*
     * |--------------------------------------------------------------------------
     * | dot / undot
     * |--------------------------------------------------------------------------
     */

    public function testDot(): void
    {
        $array = [
            'user' => [
                'name' => 'John',
                'roles' => ['admin', 'editor'],
                'empty' => [],
            ],
            'active' => true,
        ];

        $this->assertSame([
            'user.name' => 'John',
            'user.roles.0' => 'admin',
            'user.roles.1' => 'editor',
            'active' => true,
        ], Arr::dot($array));
    }

    public function testDotPrepend(): void
    {
        $this->assertSame(['pre.a.b' => 1], Arr::dot(['a' => ['b' => 1]], 'pre.'));
    }

    public function testDotPreservesIntegerKeys(): void
    {
        $this->assertSame([
            5 => 'x',
            'b.c' => 1,
            9 => 'y',
        ], Arr::dot([5 => 'x', 'b' => ['c' => 1], 9 => 'y']));
    }

    public function testDotLaterKeyWins(): void
    {
        $this->assertSame(['a.b' => 2], Arr::dot(['a.b' => 1, 'a' => ['b' => 2]]));
    }

    public function testUndot(): void
    {
        $this->assertSame([
            'user' => [
                'name' => 'John',
                'roles' => ['admin', 'editor'],
            ],
            'active' => true,
        ], Arr::undot([
            'user.name' => 'John',
            'user.roles.0' => 'admin',
            'user.roles.1' => 'editor',
            'active' => true,
        ]));
    }

    public function testUndotIntegerKeys(): void
    {
        $this->assertSame([0 => 'x', 1 => ['a' => 'y']], Arr::undot([0 => 'x', '1.a' => 'y']));
    }

    public function testDotUndotRoundTrip(): void
    {
        $array = [5 => 'x', 'b' => ['c' => 1, 'd' => [2, 3]]];

        $this->assertSame($array, Arr::undot(Arr::dot($array)));
    }

    /*
     * |--------------------------------------------------------------------------
     * | set / has / get
     * |--------------------------------------------------------------------------
     */

    public function testSet(): void
    {
        $array = ['a' => ['b' => 1]];

        Arr::set($array, 'a.c.d', 2);
        Arr::set($array, 'e', 3);

        $this->assertSame(['a' => ['b' => 1, 'c' => ['d' => 2]], 'e' => 3], $array);
    }

    public function testSetReplacesNonArray(): void
    {
        $array = ['a' => 1];

        Arr::set($array, 'a.b', 2);

        $this->assertSame(['a' => ['b' => 2]], $array);
    }

    public function testHas(): void
    {
        $array = ['a' => ['b' => 0, 'c' => null], 'd.e' => 1];

        $this->assertTrue(Arr::has($array, 'a.b'));
        $this->assertTrue(Arr::has($array, 'd.e'));
        $this->assertFalse(Arr::has($array, 'a.c'));
        $this->assertFalse(Arr::has($array, 'a.x'));
        $this->assertFalse(Arr::has($array, 'a.b.c'));
    }

    public function testGet(): void
    {
        $array = ['a' => ['b' => ['c' => 1]], 'd.e' => 2, 'f' => null];

        $this->assertSame(['c' => 1], Arr::get($array, 'a.b'));
        $this->assertSame(1, Arr::get($array, 'a.b.c'));
        $this->assertSame(2, Arr::get($array, 'd.e'));
        $this->assertSame('default', Arr::get($array, 'a.x', 'default'));
        $this->assertSame('default', Arr::get($array, 'a.b.c.d', 'default'));
        $this->assertNull(Arr::get($array, 'f', 'default'));
        $this->assertNull(Arr::get($array, 'x'));
    }

    /*
     * |--------------------------------------------------------------------------
     * | pluck
     * |--------------------------------------------------------------------------
     */

    public function testPluck(): void
    {
        $array = [
            ['id' => 10, 'user' => ['name' => 'John']],
            ['id' => 20, 'user' => ['name' => 'Jane']],
        ];

        $this->assertSame(['John', 'Jane'], Arr::pluck($array, 'user.name'));
        $this->assertSame([10 => 'John', 20 => 'Jane'], Arr::pluck($array, 'user.name', 'id'));
        $this->assertSame(['John' => 10, 'Jane' => 20], Arr::pluck($array, 'id', 'user.name'));
    }

    public function testPluckKeyConversion(): void
    {
        $this->assertSame(['' => 1], Arr::pluck([['a' => 1, 'id' => null]], 'a', 'id'));
        $this->assertSame([1 => 1], Arr::pluck([['a' => 1, 'id' => true]], 'a', 'id'));
        $this->assertSame([2 => 1], Arr::pluck([['a' => 1, 'id' => 2.0]], 'a', 'id'));
        $this->assertSame([5 => 1], Arr::pluck([['a' => 1, 'id' => '5']], 'a', 'id'));
    }

    public function testPluckArrayKeyThrows(): void
    {
        $this->expectException(TypeError::class);
        Arr::pluck([['a' => 1, 'id' => [1]]], 'a', 'id');
    }

    public function testPluckObjectKeyThrows(): void
    {
        $this->expectException(TypeError::class);
        Arr::pluck([['a' => 1, 'id' => new stdClass()]], 'a', 'id');
    }

    public function testPluckNonArrayItemThrows(): void
    {
        $this->expectException(TypeError::class);
        /** @phpstan-ignore argument.type (Tests invalid input) */
        Arr::pluck([['a' => 1], 'scalar'], 'a');
    }

    /*
     * |--------------------------------------------------------------------------
     * | forget
     * |--------------------------------------------------------------------------
     */

    public function testForget(): void
    {
        $array = ['a' => ['b' => ['c' => 1, 'd' => 2]], 'e' => 3, 'f' => 4];

        Arr::forget($array, 'a.b.c');
        $this->assertSame(['a' => ['b' => ['d' => 2]], 'e' => 3, 'f' => 4], $array);

        Arr::forget($array, ['e', 'a.b']);
        $this->assertSame(['a' => [], 'f' => 4], $array);
    }

    public function testForgetIntegerKey(): void
    {
        $array = ['x', 'y'];

        Arr::forget($array, [0]);

        $this->assertSame([1 => 'y'], $array);
    }

    public function testForgetMissingPathLeavesArrayUnchanged(): void
    {
        $array = ['x' => 1, 'b' => ['c' => 2], 'c' => 3];

        Arr::forget($array, 'a.c');
        $this->assertSame(['x' => 1, 'b' => ['c' => 2], 'c' => 3], $array);

        Arr::forget($array, 'b.x.c');
        $this->assertSame(['x' => 1, 'b' => ['c' => 2], 'c' => 3], $array);
    }

    public function testForgetNonArrayPathLeavesArrayUnchanged(): void
    {
        $array = ['a' => 'string', 'c' => 9];

        Arr::forget($array, 'a.c');

        $this->assertSame(['a' => 'string', 'c' => 9], $array);
    }

    public function testForgetContinuesAfterMissingPath(): void
    {
        $array = ['a' => 1, 'b' => ['c' => 2]];

        Arr::forget($array, ['x.y', 'b.c', 'a']);

        $this->assertSame(['b' => []], $array);
    }

    /*
     * |--------------------------------------------------------------------------
     * | except / exceptValues / only / missing / isMissing
     * |--------------------------------------------------------------------------
     */

    public function testExcept(): void
    {
        $array = ['a' => 1, 'b' => 2, 'c' => 3];

        $this->assertSame(['b' => 2, 'c' => 3], Arr::except($array, 'a'));
        $this->assertSame(['b' => 2], Arr::except($array, ['a', 'c', 'x']));
    }

    public function testExceptValues(): void
    {
        $this->assertSame(['b', 'd'], Arr::exceptValues(['a', 'b', 'c', 'd'], ['a', 'c']));
        $this->assertSame(['b'], Arr::exceptValues(['a', 'b', 'a'], 'a'));
        $this->assertSame([], Arr::exceptValues([], 'a'));
    }

    public function testExceptValuesComparesAsStrings(): void
    {
        $this->assertSame([2], Arr::exceptValues([1, '1', 2, true], ['1']));
        $this->assertSame(['x'], Arr::exceptValues([new ArrTestStringable('a'), 'x'], 'a'));
    }

    public function testExceptValuesEmptyArrayDoesNotThrow(): void
    {
        $this->assertSame([], Arr::exceptValues([], [new stdClass()]));
    }

    public function testExceptValuesObjectThrows(): void
    {
        $this->expectException(Error::class);
        Arr::exceptValues([new stdClass()], []);
    }

    public function testExceptValuesObjectValueThrows(): void
    {
        $this->expectException(Error::class);
        Arr::exceptValues(['a'], [new stdClass()]);
    }

    public function testOnly(): void
    {
        $array = ['a' => 1, 'b' => 2, 'c' => 3];

        $this->assertSame(['a' => 1], Arr::only($array, 'a'));
        $this->assertSame(['a' => 1, 'c' => 3], Arr::only($array, ['c', 'a', 'x']));
    }

    public function testMissing(): void
    {
        $array = ['a' => 1, 'b' => null];

        $this->assertSame([], Arr::missing($array, ['a', 'b']));
        $this->assertSame(['c', 'd'], Arr::missing($array, ['a', 'c', 'd']));
        $this->assertSame(['c'], Arr::missing($array, 'c'));
    }

    public function testIsMissing(): void
    {
        $array = ['a' => 1, 'b' => 2];

        $this->assertFalse(Arr::isMissing($array, ['a', 'b']));
        $this->assertTrue(Arr::isMissing($array, ['a', 'c']));
        $this->assertTrue(Arr::isMissing($array, 'c'));
    }

    /*
     * |--------------------------------------------------------------------------
     * | multisort / numericMultisort
     * |--------------------------------------------------------------------------
     */

    public function testMultisort(): void
    {
        $array = [['n' => 10], ['n' => 9], ['n' => 100]];

        $this->assertSame([['n' => 9], ['n' => 10], ['n' => 100]], Arr::multisort($array, 'n'));
        $this->assertSame([['n' => 100], ['n' => 10], ['n' => 9]], Arr::multisort($array, 'n', true));
    }

    public function testMultisortStrings(): void
    {
        $array = [['n' => 'b'], ['n' => 'a'], ['n' => 'c']];

        $this->assertSame([['n' => 'a'], ['n' => 'b'], ['n' => 'c']], Arr::multisort($array, 'n'));
    }

    public function testMultisortMissingKeyThrows(): void
    {
        $this->expectException(ValueError::class);
        Arr::multisort([['a' => 2], ['b' => 1]], 'a');
    }

    public function testNumericMultisort(): void
    {
        $array = [
            ['user' => ['name' => 'Charlie']],
            ['user' => ['name' => 'Alice']],
            ['user' => ['name' => 'Bob']],
        ];

        $this->assertSame([
            ['user' => ['name' => 'Alice']],
            ['user' => ['name' => 'Bob']],
            ['user' => ['name' => 'Charlie']],
        ], Arr::numericMultisort($array, 'user.name'));

        $this->assertSame([
            ['user' => ['name' => 'Charlie']],
            ['user' => ['name' => 'Bob']],
            ['user' => ['name' => 'Alice']],
        ], Arr::numericMultisort($array, 'user.name', true));
    }

    public function testNumericMultisortNumbers(): void
    {
        $array = [['n' => 10], ['n' => '9'], ['n' => 100], ['n' => 1.5]];

        $this->assertSame([['n' => 1.5], ['n' => '9'], ['n' => 10], ['n' => 100]], Arr::numericMultisort($array, 'n'));
        $this->assertSame([['n' => 100], ['n' => 10], ['n' => '9'], ['n' => 1.5]], Arr::numericMultisort($array, 'n', true));
    }

    public function testNumericMultisortMissingKeySortsFirst(): void
    {
        $array = [['n' => 'b'], ['x' => 1], ['n' => 'a']];

        $this->assertSame([['x' => 1], ['n' => 'a'], ['n' => 'b']], Arr::numericMultisort($array, 'n'));
    }

    public function testNumericMultisortNumbersWithMissingKey(): void
    {
        $array = [['n' => 10], ['x' => 1], ['n' => 9], ['n' => -5]];

        $this->assertSame([['x' => 1], ['n' => -5], ['n' => 9], ['n' => 10]], Arr::numericMultisort($array, 'n'));
        $this->assertSame([['n' => 10], ['n' => 9], ['n' => -5], ['x' => 1]], Arr::numericMultisort($array, 'n', true));
    }

    public function testNumericMultisortMixedValuesComparedAsStrings(): void
    {
        $expected = ['10', '1a', '9'];

        $permutations = [
            ['10', '9', '1a'],
            ['10', '1a', '9'],
            ['9', '10', '1a'],
            ['9', '1a', '10'],
            ['1a', '10', '9'],
            ['1a', '9', '10'],
        ];

        foreach ($permutations as $permutation) {

            $array = array_map(fn(string $v): array => ['n' => $v], $permutation);

            $this->assertSame($expected, array_column(Arr::numericMultisort($array, 'n'), 'n'));

        }
    }

    public function testNumericMultisortIsStableAndReindexes(): void
    {
        $array = [5 => ['n' => 1, 'id' => 'a'], 9 => ['n' => 0], 2 => ['n' => 1, 'id' => 'b']];

        $this->assertSame([
            ['n' => 0],
            ['n' => 1, 'id' => 'a'],
            ['n' => 1, 'id' => 'b'],
        ], Arr::numericMultisort($array, 'n'));
    }

    public function testNumericMultisortObjectThrows(): void
    {
        $this->expectException(Error::class);
        Arr::numericMultisort([['n' => new stdClass()], ['n' => 'a']], 'n');
    }

    /*
     * |--------------------------------------------------------------------------
     * | renameKeys / order
     * |--------------------------------------------------------------------------
     */

    public function testRenameKeys(): void
    {
        $this->assertSame(
            ['x' => 1, 'b' => 2, 'y' => 3],
            Arr::renameKeys(['a' => 1, 'b' => 2, 'c' => 3], ['a' => 'x', 'c' => 'y', 'z' => 'q'])
        );
    }

    public function testRenameKeysOverwritesExisting(): void
    {
        $this->assertSame(['b' => 2], Arr::renameKeys(['a' => 1, 'b' => 2], ['a' => 'b']));
    }

    public function testRenameKeysArrayThrows(): void
    {
        $this->expectException(TypeError::class);
        /** @phpstan-ignore argument.type (Tests invalid input) */
        Arr::renameKeys(['a' => 1], ['a' => [1]]);
    }

    public function testOrder(): void
    {
        $this->assertSame(
            ['a' => 1, 'b' => 2, 'c' => 3],
            Arr::order(['b' => 2, 'c' => 3, 'a' => 1], ['a', 'x', 'b'])
        );
    }

    /*
     * |--------------------------------------------------------------------------
     * | getRandomItems
     * |--------------------------------------------------------------------------
     */

    public function testGetRandomItems(): void
    {
        $array = ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4];

        $items = Arr::getRandomItems($array, 2);

        $this->assertCount(2, $items);
        $this->assertSame([0, 1], array_keys($items));
        $this->assertNotSame($items[0], $items[1]);

        foreach ($items as $item) {
            $this->assertContains($item, $array);
        }

        $this->assertCount(1, Arr::getRandomItems($array, 1));
    }

    public function testGetRandomItemsCountExceedsArray(): void
    {
        $items = Arr::getRandomItems(['a' => 1, 'b' => 2], 5);

        sort($items);

        $this->assertSame([1, 2], $items);
        $this->assertSame([], Arr::getRandomItems([], 0));
    }

    public function testGetRandomItemsZeroThrows(): void
    {
        $this->expectException(ValueError::class);
        Arr::getRandomItems([1, 2, 3], 0);
    }

    /*
     * |--------------------------------------------------------------------------
     * | query
     * |--------------------------------------------------------------------------
     */

    public function testQuery(): void
    {
        $this->assertSame('a%20b=c%26d&n%5B0%5D=1&n%5B1%5D=2', Arr::query(['a b' => 'c&d', 'n' => [1, 2]]));
        $this->assertSame('', Arr::query([]));
    }

    /*
     * |--------------------------------------------------------------------------
     * | getAnyValues / hasAnyValues / hasAllValues
     * |--------------------------------------------------------------------------
     */

    public function testGetAnyValues(): void
    {
        $array = ['a' => 'x', 'b' => ['c' => 'y', 'd' => ['z']]];

        $this->assertSame([0 => 'x', 2 => 'z'], Arr::getAnyValues($array, ['x', 'q', 'z']));
        $this->assertSame([], Arr::getAnyValues($array, ['q']));
        $this->assertSame([], Arr::getAnyValues($array, []));
        $this->assertSame([], Arr::getAnyValues([], ['x']));
    }

    public function testGetAnyValuesComparesAsStrings(): void
    {
        $this->assertSame([0 => 1, 1 => true], Arr::getAnyValues(['1'], [1, true, '1.0']));
    }

    public function testGetAnyValuesEmptyDoesNotThrow(): void
    {
        $this->assertSame([], Arr::getAnyValues([], [new stdClass()]));
        $this->assertSame([], Arr::getAnyValues([new stdClass()], []));
    }

    public function testGetAnyValuesObjectThrows(): void
    {
        $this->expectException(Error::class);
        Arr::getAnyValues(['a', new stdClass()], ['a']);
    }

    public function testHasAnyValues(): void
    {
        $array = ['a' => 'x', 'b' => ['y']];

        $this->assertTrue(Arr::hasAnyValues($array, ['q', 'y']));
        $this->assertFalse(Arr::hasAnyValues($array, ['q']));
    }

    public function testHasAllValues(): void
    {
        $array = ['a' => 'x', 'b' => ['y']];

        $this->assertTrue(Arr::hasAllValues($array, ['x', 'y']));
        $this->assertFalse(Arr::hasAllValues($array, ['x', 'q']));
        $this->assertTrue(Arr::hasAllValues($array, []));
    }

    /*
     * |--------------------------------------------------------------------------
     * | ensureHas
     * |--------------------------------------------------------------------------
     */

    public function testEnsureHas(): void
    {
        $array = [['id' => 1], ['id' => 2]];

        $this->assertSame($array, Arr::ensureHas($array, ['id' => 2, 'name' => 'new'], 'id'));
        $this->assertSame([['id' => 1], ['id' => 2], ['id' => 3]], Arr::ensureHas($array, ['id' => 3], 'id'));
        $this->assertSame([['id' => 1], ['id' => 2], ['id' => '2']], Arr::ensureHas($array, ['id' => '2'], 'id'));
    }

    public function testEnsureHasDotNotation(): void
    {
        $array = [['user' => ['id' => 1]]];

        $this->assertSame($array, Arr::ensureHas($array, ['user' => ['id' => 1]], 'user.id'));
    }

    public function testEnsureHasNonArrayItemThrows(): void
    {
        $this->expectException(TypeError::class);
        /** @phpstan-ignore argument.type (Tests invalid input) */
        Arr::ensureHas(['string'], ['id' => 1], 'id');
    }

}

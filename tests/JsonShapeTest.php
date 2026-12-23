<?php

declare(strict_types=1);

namespace TypedArray\Tests;

use PHPUnit\Framework\TestCase;
use TypedArray\IntegerArray;
use TypedArray\TypedCollection;
use TypedArray\TypedMap;

final class ScoreList extends TypedCollection
{
    protected int $type;
}

final class ScoreMap extends TypedMap
{
    protected int $type;
}

final class JsonShapeTest extends TestCase
{
    public function testEmptyAndSequentialKeysHaveExplicitShapes(): void
    {
        $list = new ScoreList();
        $map = new ScoreMap();
        self::assertSame('[[],{}]', json_encode([$list, $map], JSON_THROW_ON_ERROR));

        $list[] = 10;
        $map[] = 10;
        self::assertSame('[[10],{"0":10}]', json_encode([$list, $map], JSON_THROW_ON_ERROR));
    }

    public function testOnlyListOutputDropsKeys(): void
    {
        $items = [2 => 10, 'away' => 20];
        $array = new IntegerArray($items);
        $list = new ScoreList($items);
        $map = new ScoreMap($items);

        self::assertSame('{"2":10,"away":20}', json_encode($array, JSON_THROW_ON_ERROR));
        self::assertSame('[10,20]', json_encode($list, JSON_THROW_ON_ERROR));
        self::assertSame('{"2":10,"away":20}', json_encode($map, JSON_THROW_ON_ERROR));
        self::assertSame($items, (array) $list);
        self::assertSame($items, (array) $map);
    }

    public function testNestedCollectionsKeepTheirOwnShape(): void
    {
        $groups = new class extends TypedMap {
            protected ScoreList $type;
        };
        $groups[] = new ScoreList([2 => 10]);

        self::assertSame('{"0":[10]}', json_encode($groups, JSON_THROW_ON_ERROR));
        self::assertSame(10, $groups[0][2]);
    }

    public function testPreparedItemsDoNotReplaceStoredValues(): void
    {
        $list = new ScoreList([10]);
        $map = new ScoreMap([10]);

        self::assertSame([20], $list->jsonSerialize([2 => 20]));
        self::assertSame([20], (array) $map->jsonSerialize([20]));
        self::assertSame(10, $list[0]);
        self::assertSame(10, $map[0]);
    }
}

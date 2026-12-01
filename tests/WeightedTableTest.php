<?php

declare(strict_types=1);

namespace kim\present\utils\itemserialize\tests;

use kim\present\utils\itemserialize\WeightedTable;
use PHPUnit\Framework\TestCase;

final class WeightedTableTest extends TestCase{

    public function testPickFollowsWeights() : void{
        $table = WeightedTable::of([["a", 3], ["b", 1], ["never", 0]]);
        self::assertSame(4, $table->getTotalWeight());
        self::assertCount(3, $table);

        mt_srand(1);
        $counts = ["a" => 0, "b" => 0, "never" => 0];
        for($i = 0; $i < 4000; ++$i){
            ++$counts[$table->pick()];
        }
        self::assertSame(0, $counts["never"]);
        self::assertGreaterThan(2700, $counts["a"]);
        self::assertGreaterThan(800, $counts["b"]);
    }

    public function testSingleEntryIsAlwaysPicked() : void{
        $table = WeightedTable::of([["only", 5]]);
        for($i = 0; $i < 20; ++$i){
            self::assertSame("only", $table->pick());
        }
    }

    public function testFromUsesWeightFunction() : void{
        $table = WeightedTable::from(["x" => 2, "y" => 5], static fn(int $weight) : int => $weight);
        self::assertSame([2, 5], $table->getValues());
        self::assertSame(5, $table->getWeight(1));
        self::assertSame(7, $table->getTotalWeight());
    }

    public function testUnknownIndexThrows() : void{
        $this->expectException(\OutOfRangeException::class);
        WeightedTable::of([["a", 1]])->getWeight(1);
    }

    public function testEmptyTableThrows() : void{
        $this->expectException(\InvalidArgumentException::class);
        /** @var list<array{string, int}> $empty */
        $empty = [];
        WeightedTable::of($empty);
    }

    public function testZeroTotalThrows() : void{
        $this->expectException(\InvalidArgumentException::class);
        WeightedTable::of([["a", 0]]);
    }

    public function testNegativeWeightThrows() : void{
        $this->expectException(\InvalidArgumentException::class);
        WeightedTable::of([["a", 2], ["b", -1]]);
    }
}

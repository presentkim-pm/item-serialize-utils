<?php

declare(strict_types=1);

namespace kim\present\utils\itemserialize\tests;

use kim\present\utils\itemserialize\ItemSpec;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\VanillaItems;

final class ItemSpecTest extends TestCase{

    public function testItemNameOnly() : void{
        $spec = ItemSpec::fromConfig("diamond");
        self::assertTrue($spec->getItem()->equals(VanillaItems::DIAMOND()));
        self::assertSame(1, $spec->createItem()->getCount());
    }

    public function testFullSpec() : void{
        $spec = ItemSpec::fromConfig([
            "item" => "minecraft:diamond_sword",
            "count" => 1,
            "name" => "Frost blade",
            "lore" => ["Cold", "to the touch"],
            "enchant" => ["sharpness" => 2, "unbreaking" => 1]
        ]);
        $item = $spec->createItem();
        self::assertSame("Frost blade", $item->getCustomName());
        self::assertSame(["Cold", "to the touch"], $item->getLore());
        self::assertSame(2, $item->getEnchantmentLevel(VanillaEnchantments::SHARPNESS()));
        self::assertSame(1, $item->getEnchantmentLevel(VanillaEnchantments::UNBREAKING()));
    }

    public function testEnchantmentList() : void{
        $item = ItemSpec::fromConfig(["item" => "iron_pickaxe", "enchant" => ["efficiency:3", "unbreaking"]])->getItem();
        self::assertSame(3, $item->getEnchantmentLevel(VanillaEnchantments::EFFICIENCY()));
        self::assertSame(1, $item->getEnchantmentLevel(VanillaEnchantments::UNBREAKING()));
    }

    public function testSingleLoreLine() : void{
        self::assertSame(["Hello"], ItemSpec::fromConfig(["item" => "stick", "lore" => "Hello"])->getItem()->getLore());
    }

    /** @return array<string, array{mixed, int, int}> */
    public static function countProvider() : array{
        return [
            "number" => [5, 5, 5],
            "range string" => ["2-4", 2, 4],
            "number string" => ["3", 3, 3],
            "map" => [["min" => 1, "max" => 3], 1, 3],
            "map without max" => [["min" => 2], 2, 2]
        ];
    }

    #[DataProvider("countProvider")]
    public function testCount(mixed $count, int $min, int $max) : void{
        $spec = ItemSpec::fromConfig(["item" => "cod", "count" => $count]);
        self::assertSame($min, $spec->minCount);
        self::assertSame($max, $spec->maxCount);
        for($i = 0; $i < 20; ++$i){
            $created = $spec->createItem()->getCount();
            self::assertGreaterThanOrEqual($min, $created);
            self::assertLessThanOrEqual($max, $created);
        }
        self::assertSame(1, $spec->getItem()->getCount());
    }

    /** @return array<string, array{mixed}> */
    public static function invalidProvider() : array{
        return [
            "not a string or map" => [12],
            "missing item" => [["count" => 1]],
            "unknown item" => ["not_an_item_at_all"],
            "zero count" => [["item" => "cod", "count" => 0]],
            "reversed range" => [["item" => "cod", "count" => "5-2"]],
            "bad count" => [["item" => "cod", "count" => "many"]],
            "bad name" => [["item" => "cod", "name" => 1]],
            "bad lore" => [["item" => "cod", "lore" => [1]]],
            "unknown enchantment" => [["item" => "cod", "enchant" => ["nope" => 1]]],
            "zero level" => [["item" => "cod", "enchant" => ["sharpness" => 0]]],
            "bad level" => [["item" => "cod", "enchant" => ["sharpness:x"]]]
        ];
    }

    #[DataProvider("invalidProvider")]
    public function testInvalidSpecThrows(mixed $data) : void{
        $this->expectException(\InvalidArgumentException::class);
        ItemSpec::fromConfig($data);
    }

    public function testOfClonesTheItem() : void{
        $item = VanillaItems::APPLE()->setCount(10);
        $spec = ItemSpec::of($item, 2, 3);
        $item->setCustomName("changed");
        self::assertFalse($spec->getItem()->hasCustomName());
        self::assertSame(10, $item->getCount());
    }
}

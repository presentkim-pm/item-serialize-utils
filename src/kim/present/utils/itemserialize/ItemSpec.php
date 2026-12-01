<?php

/**
 *
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */


namespace kim\present\utils\itemserialize;

use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\StringToEnchantmentParser;
use pocketmine\item\Item;
use pocketmine\item\LegacyStringToItemParser;
use pocketmine\item\LegacyStringToItemParserException;
use pocketmine\item\StringToItemParser;

/**
 * An item written by hand in a config file, with a count range.
 *
 * Accepted forms (YAML shown):
 * ```yaml
 * reward: diamond                       # just an item name, as in /give
 * reward:
 *   item: diamond_sword                 # required
 *   count: 1                            # a number, "min-max" or {min: 1, max: 3} (default 1)
 *   name: "§bFrost blade"               # custom name
 *   lore: ["Cold to the touch"]         # a string or a list of lines
 *   enchant: {sharpness: 2, unbreaking: 1} # map of name => level, or a list of "name" / "name:level"
 * ```
 *
 * Invalid input throws {@link \InvalidArgumentException} with a message meant for the server log,
 * so a plugin can skip the entry and warn instead of failing to load.
 */
final readonly class ItemSpec{

    private function __construct(
        private Item $item,
        public int $minCount,
        public int $maxCount
    ){}

    /**
     * Creates a spec from an item and a count range.
     *
     * @throws \InvalidArgumentException If the count range is invalid.
     */
    public static function of(Item $item, int $minCount = 1, ?int $maxCount = null) : self{
        $maxCount ??= $minCount;
        if($minCount < 1 || $maxCount < $minCount){
            throw new \InvalidArgumentException("Invalid count range $minCount-$maxCount");
        }
        return new self((clone $item)->setCount(1), $minCount, $maxCount);
    }

    /**
     * Parses a spec from a config value: an item name, or a map with `item`, `count`, `name`, `lore` and `enchant`.
     *
     * @throws \InvalidArgumentException If the value is not a valid spec.
     */
    public static function fromConfig(mixed $data) : self{
        if(is_string($data)){
            return self::of(self::parseItem($data));
        }
        if(!is_array($data)){
            throw new \InvalidArgumentException("Expected an item name or a map, got " . get_debug_type($data));
        }

        $name = $data["item"] ?? null;
        if(!is_string($name)){
            throw new \InvalidArgumentException("An item spec needs an \"item\" name");
        }
        $item = self::parseItem($name);

        $customName = $data["name"] ?? null;
        if($customName !== null){
            if(!is_string($customName)){
                throw new \InvalidArgumentException("\"name\" must be a string");
            }
            $item->setCustomName($customName);
        }

        $lore = $data["lore"] ?? null;
        if($lore !== null){
            $item->setLore(self::parseLore($lore));
        }

        foreach(self::parseEnchantments($data["enchant"] ?? []) as $enchantment){
            $item->addEnchantment($enchantment);
        }

        [$minCount, $maxCount] = self::parseCount($data["count"] ?? 1);
        return self::of($item, $minCount, $maxCount);
    }

    /** Returns a copy of the item with a count of 1. */
    public function getItem() : Item{
        return clone $this->item;
    }

    /** Creates a new item stack with a random count in the range. */
    public function createItem() : Item{
        return $this->getItem()->setCount(mt_rand($this->minCount, $this->maxCount));
    }

    /** @throws \InvalidArgumentException */
    private static function parseItem(string $name) : Item{
        $item = StringToItemParser::getInstance()->parse($name);
        if($item !== null){
            return $item;
        }
        try{
            return LegacyStringToItemParser::getInstance()->parse($name);
        }catch(LegacyStringToItemParserException){
            throw new \InvalidArgumentException("Unknown item \"$name\"");
        }
    }

    /**
     * @return array{int, int}
     *
     * @throws \InvalidArgumentException
     */
    private static function parseCount(mixed $count) : array{
        if(is_int($count)){
            return [$count, $count];
        }
        if(is_string($count) && preg_match('/^\s*(\d+)\s*(?:-\s*(\d+)\s*)?$/', $count, $matches) === 1){
            $min = (int) $matches[1];
            return [$min, isset($matches[2]) ? (int) $matches[2] : $min];
        }
        if(is_array($count) && is_int($count["min"] ?? null)){
            $max = $count["max"] ?? $count["min"];
            if(is_int($max)){
                return [$count["min"], $max];
            }
        }
        throw new \InvalidArgumentException("\"count\" must be a number, \"min-max\" or {min, max}");
    }

    /**
     * @return list<string>
     *
     * @throws \InvalidArgumentException
     */
    private static function parseLore(mixed $lore) : array{
        if(is_string($lore)){
            return [$lore];
        }
        if(is_array($lore) && array_is_list($lore)){
            $lines = [];
            foreach($lore as $line){
                if(!is_string($line)){
                    throw new \InvalidArgumentException("\"lore\" lines must be strings");
                }
                $lines[] = $line;
            }
            return $lines;
        }
        throw new \InvalidArgumentException("\"lore\" must be a string or a list of strings");
    }

    /**
     * @return list<EnchantmentInstance>
     *
     * @throws \InvalidArgumentException
     */
    private static function parseEnchantments(mixed $enchant) : array{
        if(!is_array($enchant)){
            throw new \InvalidArgumentException("\"enchant\" must be a map of name: level or a list of \"name:level\"");
        }

        $result = [];
        foreach($enchant as $key => $value){
            if(is_string($key)){
                if(!is_int($value)){
                    throw new \InvalidArgumentException("Enchantment level of \"$key\" must be a number");
                }
                [$name, $level] = [$key, $value];
            }elseif(is_string($value)){
                $parts = explode(":", $value, 2);
                if(isset($parts[1]) && !ctype_digit($parts[1])){
                    throw new \InvalidArgumentException("Invalid enchantment \"$value\"");
                }
                [$name, $level] = [$parts[0], isset($parts[1]) ? (int) $parts[1] : 1];
            }else{
                throw new \InvalidArgumentException("Invalid enchantment entry #$key");
            }

            $enchantment = StringToEnchantmentParser::getInstance()->parse($name);
            if($enchantment === null){
                throw new \InvalidArgumentException("Unknown enchantment \"$name\"");
            }
            if($level < 1){
                throw new \InvalidArgumentException("Enchantment level of \"$name\" must be at least 1");
            }
            $result[] = new EnchantmentInstance($enchantment, $level);
        }
        return $result;
    }
}

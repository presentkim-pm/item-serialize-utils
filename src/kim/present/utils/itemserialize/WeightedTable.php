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

/**
 * A table of values picked at random by weight.
 *
 * ```php
 * $table = WeightedTable::of([
 *     ["cod", 60],
 *     ["salmon", 25],
 *     ["pufferfish", 13]
 * ]);
 * $fish = $table->pick(); // "cod" 60 times out of 98
 * ```
 *
 * A weight of 0 keeps the value in the table but never picks it. The table must have a total weight above 0.
 *
 * @template T
 */
final readonly class WeightedTable implements \Countable{

    /**
     * @param list<T>   $values
     * @param list<int> $weights
     */
    private function __construct(
        private array $values,
        private array $weights,
        private int $totalWeight
    ){}

    /**
     * Creates a table from `[value, weight]` pairs.
     *
     * @template TValue
     *
     * @param iterable<array{TValue, int}> $entries
     *
     * @return self<TValue>
     *
     * @throws \InvalidArgumentException If a weight is negative or the total weight is 0.
     */
    public static function of(iterable $entries) : self{
        $values = [];
        $weights = [];
        foreach($entries as [$value, $weight]){
            $values[] = $value;
            $weights[] = $weight;
        }
        return self::build($values, $weights);
    }

    /**
     * Creates a table from values and a function that returns the weight of each value.
     *
     * @template TValue
     *
     * @param iterable<TValue>      $values
     * @param \Closure(TValue): int $weightOf
     *
     * @return self<TValue>
     *
     * @throws \InvalidArgumentException If a weight is negative or the total weight is 0.
     */
    public static function from(iterable $values, \Closure $weightOf) : self{
        $list = [];
        $weights = [];
        foreach($values as $value){
            $list[] = $value;
            $weights[] = $weightOf($value);
        }
        return self::build($list, $weights);
    }

    /**
     * @template TValue
     *
     * @param list<TValue> $values
     * @param list<int>    $weights
     *
     * @return self<TValue>
     *
     * @throws \InvalidArgumentException
     */
    private static function build(array $values, array $weights) : self{
        $total = 0;
        foreach($weights as $i => $weight){
            if($weight < 0){
                throw new \InvalidArgumentException("Weight must not be negative, got $weight for entry #$i");
            }
            $total += $weight;
        }
        if($total <= 0){
            throw new \InvalidArgumentException("A weighted table needs at least one entry with a weight above 0");
        }
        return new self($values, $weights, $total);
    }

    /**
     * Picks a value at random, each value with a chance of its weight out of the total weight.
     *
     * @return T
     */
    public function pick() : mixed{
        $roll = mt_rand(1, $this->totalWeight);
        foreach($this->weights as $i => $weight){
            $roll -= $weight;
            if($roll <= 0){
                return $this->values[$i];
            }
        }
        throw new \AssertionError("Unreachable: the roll is within the total weight");
    }

    /**
     * Returns every value, in the order they were given.
     *
     * @return list<T>
     */
    public function getValues() : array{
        return $this->values;
    }

    /** Returns the weight of the value at the given position, as returned by {@link getValues()}. */
    public function getWeight(int $index) : int{
        return $this->weights[$index] ?? throw new \OutOfRangeException("No entry at index $index");
    }

    /** Returns the sum of every weight. */
    public function getTotalWeight() : int{
        return $this->totalWeight;
    }

    /** Returns the number of values, weight 0 included. */
    public function count() : int{
        return count($this->values);
    }
}

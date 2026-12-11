<?php

declare(strict_types=1);

namespace Rapira\Queue\Delivery;

/**
 * Message headers, on {@see Message::$headers}: multivalued, keys case-sensitive, values bytes.
 *
 * Brokers with typed values arrive as bytes by one rule: integers and decimals in decimal, floats in
 * the shortest form that reads back the same, booleans as `true` and `false`, AMQP timestamps as unix
 * seconds, a void or Kafka null value as the empty string, SQS `Binary` attributes as raw bytes. AMQP
 * arrays and nested tables have no bytes to become and are left out.
 *
 * @implements \IteratorAggregate<non-empty-string, non-empty-list<string>>
 */
final readonly class Headers implements \Countable, \IteratorAggregate
{
    /**
     * @param array<non-empty-string, non-empty-list<string>> $entries Keys as the producer spelled them;
     *        values in arrival order — Kafka, NATS and Redis streams repeat a key, the others give one
     *        value each.
     * @throws \ValueError A key is empty or maps to an empty list.
     * @throws \TypeError A key does not map to a list of strings.
     *
     * @psalm-suppress DocblockTypeContradiction, RedundantCastGivenDocblockType The checks guard callers
     *         that ignore the docblock type, and PHP turns a digit-only key into an int.
     */
    public function __construct(
        public array $entries = [],
    ) {
        foreach ($entries as $key => $values) {
            $key = (string) $key;
            if ($key === '') {
                throw new \ValueError('a header key must be non-empty');
            }
            if (!\is_array($values) || !\array_is_list($values)) {
                throw new \TypeError("header $key must map to a list of strings");
            }
            if ($values === []) {
                throw new \ValueError("header $key must have at least one value");
            }
            foreach ($values as $value) {
                if (!\is_string($value)) {
                    throw new \TypeError("header $key must map to a list of strings");
                }
            }
        }
    }

    /**
     * Every value of a key, in arrival order. Lookup is exact: `Trace-Id` and `trace-id` are two keys.
     *
     * @return list<string> Empty when the key is absent.
     */
    public function values(string $name): array
    {
        return $this->entries[$name] ?? [];
    }

    /**
     * @return int<0, max> Number of distinct keys.
     */
    #[\Override]
    public function count(): int
    {
        return \count($this->entries);
    }

    /**
     * @return \Iterator<non-empty-string, non-empty-list<string>> Over {@see self::$entries}.
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        return new \ArrayIterator($this->entries);
    }
}

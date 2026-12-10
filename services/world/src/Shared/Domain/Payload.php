<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/** Typed reading of data that comes from outside: YAML, JSON from the database. */
final readonly class Payload
{
    /** @param array<mixed> $data */
    public function __construct(private array $data)
    {
    }

    public function string(string $key): string
    {
        $value = $this->data[$key] ?? null;

        return \is_string($value) && $value !== '' ? $value : throw InvalidPayload::expected($key, 'non-empty string');
    }

    public function int(string $key): int
    {
        $value = $this->data[$key] ?? null;

        return \is_int($value) ? $value : throw InvalidPayload::expected($key, 'integer');
    }

    /** @return array<mixed> */
    public function raw(string $key): array
    {
        return $this->array($key);
    }

    /** @return array<string, string> empty array if the field is missing */
    public function optionalStringMap(string $key): array
    {
        return isset($this->data[$key]) ? $this->stringMap($key) : [];
    }

    /** @return array<string, self> empty array if the field is missing */
    public function optionalObjectMap(string $key): array
    {
        if (!isset($this->data[$key])) {
            return [];
        }

        $map = [];
        foreach ($this->array($key) as $name => $item) {
            $map[(string) $name] = is_array($item) ? new self($item) : throw InvalidPayload::expected($key, 'map of objects');
        }

        return $map;
    }

    public function optionalString(string $key): ?string
    {
        return isset($this->data[$key]) ? $this->string($key) : null;
    }

    public function object(string $key): self
    {
        return new self($this->array($key));
    }

    /** @return list<self> */
    public function objects(string $key): array
    {
        $items = [];
        foreach ($this->array($key) as $item) {
            $items[] = \is_array($item) ? new self($item) : throw InvalidPayload::expected($key, 'list of objects');
        }

        return $items;
    }

    /** @return list<string> */
    public function strings(string $key): array
    {
        $items = [];
        foreach ($this->array($key) as $item) {
            $items[] = \is_string($item) ? $item : throw InvalidPayload::expected($key, 'list of strings');
        }

        return $items;
    }

    /** @return array<string, string> */
    public function stringMap(string $key): array
    {
        $map = [];
        foreach ($this->array($key) as $name => $item) {
            $map[(string) $name] = \is_string($item) ? $item : throw InvalidPayload::expected($key, 'map of strings');
        }

        return $map;
    }

    /** @return array<mixed> */
    private function array(string $key): array
    {
        $value = $this->data[$key] ?? null;

        return \is_array($value) ? $value : throw InvalidPayload::expected($key, 'array');
    }
}

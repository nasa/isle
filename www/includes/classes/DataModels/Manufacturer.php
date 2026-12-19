<?php

namespace NASA\ISLE\DataModels;

class Manufacturer extends Node
{
    public string $name;
    public int|null $id;

    public static function from(array $node): Manufacturer
    {
        try {
            $name = static::validateString(trim($node['name'] ?? ''), 1);
        } catch (\Exception $e) {
            throw new \Exception(str_replace('String', 'Name', $e->getMessage()));
        }
        $id = static::validateId($node['id'] ?? null);
        return new static($name, $id);
    }
}

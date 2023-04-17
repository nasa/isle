<?php

namespace NASA\ISLE\DataModels;

abstract class TreeNode extends Node
{
    public string $name;
    public int $parent;
    public int|null $id;

    public static function from(array $node): TreeNode
    {
        try {
            $name = static::validateString(trim($node['name']), 1);
        } catch (\Exception $e) {
            throw new \Exception(str_replace('String', 'Name', $e->getMessage()));
        }
        $parent = max(1, intval($node['parent']));
        $id = static::validateId($node['id'] ?? null);
        return new static($name, $parent, $id);
    }
}

<?php

namespace NASA\ISLE\DataModels;

class Asset extends Node
{
    public int $model;
    public string $serial;
    public int $location;
    public array $attributes = [];
    public array $attachments = [];
    public int|null $id;

    public static function from(array $node): Asset
    {
        $model = static::validateId($node['model']);
        try {
            $serial = static::validateString(trim($node['serial']), 1);
        } catch (\Exception $e) {
            throw new \Exception(str_replace('String', 'Serial', $e->getMessage()));
        }
        $location = static::validateId($node['location']);
        $attributes = static::validateAttributes($node);
        $attachments = static::validateAttachments($node);
        $id = static::validateId($node['id'] ?? null);
        return new static($model, $serial, $location, $attributes, $attachments, $id);
    }
}

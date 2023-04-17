<?php

namespace NASA\ISLE\DataModels;

class Model extends Node
{
    public int $manufacturer;
    public string $model;
    public string $description;
    public string|null $series;
    public string|null $url;
    public array $categories = [];
    public array $attributes = [];
    public string|null $image;
    public array $attachments = [];
    public int|null $id;

    public static function from(array $node): Model
    {
        $manufacturer = static::validateId($node['manufacturer']);
        try {
            $model = static::validateString(trim($node['model']), 1);
        } catch (\Exception $e) {
            throw new \Exception(str_replace('String', 'Model', $e->getMessage()));
        }
        try {
            $description = static::validateString(trim($node['description']), 16);
        } catch (\Exception $e) {
            throw new \Exception(str_replace('String', 'Description', $e->getMessage()));
        }
        $series = trim($node['series'] ?? null);
        if ($series == '') {
           $series = null;
        } else if ($series == \ISLE\ViewUtility::NULL_LABEL) {
            throw new \Exception('Series cannot be "' . \ISLE\ViewUtility::NULL_LABEL . '"');
        }
        $url = trim($node['url'] ?? null) ?: null;
        $url = is_null($url) ? null : static::validateURL($url);
        $image = $node['image'] ?: null;
        $attachments = static::validateAttachments($node);
        $attributes = static::validateAttributes($node);
        $categories = ($node['categories'] ?? []);
        $categories = is_array($categories) ? array_unique($categories) : [];
        $id = static::validateId($node['id'] ?? null);
        return new static($manufacturer, $model, $description, $series, $url,
                          $categories, $attributes, $image, $attachments, $id);
    }
}

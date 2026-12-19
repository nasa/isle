<?php

namespace NASA\ISLE\DataModels;

abstract class Node
{
    public function __construct(...$properties)
    {
        $reflection = new \ReflectionClass($this::class);
        $property_names = $reflection->getProperties();
        foreach ($property_names as $key => $reflection_property) {
            $this->{$reflection_property->getName()} = $properties[$key] ?? $reflection_property->getDefaultValue();
        }
    }

    abstract public static function from(array $array): Node;

    protected static function validateAttachments(array $node): array
    {
        $node['attachments'] = is_array($node['attachments'] ?? null) ? $node['attachments'] : [];
        $node['attachment_names'] = is_array($node['attachment_names'] ?? null) ? $node['attachment_names'] : [];
        if (count($node['attachments']) != count($node['attachment_names'])) {
            throw new \Exception('Attachment hash and name count mismatch');
        }
        $attachments = [];
        foreach ($node['attachments'] ?? [] as $key => $hash) {
            $attachments[] = ['hash' => $hash, 'name'=> $node['attachment_names'][$key]];
        }
        return $attachments;
    }

    protected static function validateAttributes(array $node): array
    {
        $attributes = $node['attributes'] ?? [];
        $node['attribute_values'] = $node['attribute_values'] ?? [];
        $node['attributes'] = [];
        foreach ($attributes as $index => $attribute) {
            $attribute = intval(trim($attribute));
            $value = trim($node['attribute_values'][$index]);
            if ($attribute <= 0) {
                continue;
            }
            if (empty($value)) {
                throw new \Exception('Empty value for attribute ' . htmlspecialchars($node['attribute_names'][$index] ?? ''));
            }
            $node['attributes'][$attribute] = $value;
        }
        return $node['attributes'];
    }

    public static function validateEmail($email)
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \Exception('Invalid email format.');
        }
        return $email;
    }

    public static function validateId($id)
    {
        if (is_null($id)) {
             return;
        }
        if (($id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) === false) {
            throw new \Exception('ID must be an integer greater than zero');
        }
        return $id;
    }

    public static function validateString($str, $min_length = 0, $max_length = null)
    {
        if(strlen($str) < $min_length) {
            throw new \Exception('String must be at least ' . $min_length . ' characters');
        }
        if (!is_null($max_length) && strlen($str) > $max_length) {
            throw new \Exception('String must be at most ' . $max_length . ' characters');
        }
        return $str;
    }

    public static function validateURL($url)
    {
        if (($url = filter_var($url, FILTER_VALIDATE_URL)) === false) {
            throw new \Exception('Invalid URL.');
        }
        return $url;
    }

    public static function validateDate($date)
    {
        $date = \DateTime::createFromFormat('Y-m-d', $date);
        if ($date === false) {
            throw new \Exception('Invalid date.');
        }
        return $date;
    }
}

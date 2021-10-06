<?php

namespace ISLE\DataModels;

abstract class Node
{
    abstract public static function validate($node);

    protected static function validateAttachments(&$node) {
        $node['attachments'] = is_array($node['attachments'] ?? null) ? $node['attachments'] : [];
        $node['attachment_names'] = is_array($node['attachment_names'] ?? null) ? $node['attachment_names'] : [];
        if (count($node['attachments']) != count($node['attachment_names'])) {
            throw new \Exception('Attachment hash and name count mismatch');
        }
        $attachments = [];
        foreach ($node['attachments'] ?? [] as $key => $hash) {
            $attachments[] = ['hash' => $hash, 'name'=> $node['attachment_names'][$key]];
        }
        $node['attachments'] = $attachments;
        unset($node['attachment_names']);
    }

    protected static function validateAttributes(&$node) {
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
    }
}

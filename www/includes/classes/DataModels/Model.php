<?php

namespace ISLE\DataModels;

class Model extends Node
{
    static public function validate($node)
    {
        try {
            $node['description'] = \ISLE\Validate::stringLength(trim($node['description']), 16);
        } catch (\Exception $e) {
            throw new \Exception(str_replace('String', 'Description', $e->getMessage()));
        }
        try {
            $node['model'] = \ISLE\Validate::stringLength(trim($node['model']), 1);
        } catch (\Exception $e) {
            throw new \Exception(str_replace('String', 'Model', $e->getMessage()));
        }
        $node['series'] = trim($node['series'] ?? null);
        if ($node['series'] == '') {
           $node['series'] = null;
        } else if ($node['series'] == \ISLE\ViewUtility::NULL_LABEL) {
            throw new \Exception('Series cannot be "' . \ISLE\ViewUtility::NULL_LABEL . '"');
        }
        $node['url'] = trim($node['url'] ?? null) ?: null;
        $node['url'] = is_null($node['url']) ? null : \ISLE\Validate::url($node['url']);
        $node['image'] = $node['image'] ?: null;
        parent::validateAttachments($node);
        parent::validateAttributes($node);
        $node['categories'] = ($node['categories'] ?? []);
        $node['categories'] = is_array($node['categories']) ? array_unique($node['categories']) : [];
        return $node;
    }
}

<?php

namespace NASA\ISLE\DataModels;

class Transaction extends Node
{
    public TransactionType $type;
    public int $user;
    public int $asset;
    public int|null $location;
    public \DateTime|null $returning;
    public string|null $notes;
    public int|null $id;

    public static function from(array $node): Transaction
    {
        $type = TransactionType::from(intval($node['type']));
        $user = static::validateId($node['user']);
        $asset = static::validateId($node['asset']);
        if ($type == TransactionType::CHECK_OUT) {
            if (!isset($node['location'])) {
                throw new \Exception('Location is required for check-out');
            }
            if (!isset($node['returning'])) {
                throw new \Exception('Return date is required for check-out');
            }
        }
        $location = $type == TransactionType::CHECK_OUT ? static::validateId($node['location']) : null;
        $returning = $type == TransactionType::CHECK_OUT ? static::validateDate($node['returning']) : null;
        $notes = $node['notes'] ?? null;
        $id = static::validateId($node['id'] ?? null);
        return new static($type, $user, $asset, $location, $returning, $notes, $id);
    }
}

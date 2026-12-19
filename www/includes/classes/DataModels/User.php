<?php

namespace NASA\ISLE\DataModels;

class User extends Node
{
    public string $name;
    public string $email;
    public Role $role;
    public string|null $hash;
    public int|null $id;

    public static function from(array $node): User
    {
        try {
            $name = static::validateString(trim($node['name']), 1);
        } catch (\Exception $e) {
            throw new \Exception(str_replace('String', 'User name', $e->getMessage()));
        }
        $email = static::validateEmail(trim($node['email']));
        if (isset($node['password'])) {
            try {
                $hash = password_hash(
                    static::validateString($node['password'], 8),
                    PASSWORD_DEFAULT
                );
            } catch (\Exception $e) {
                throw new \Exception(str_replace('String', 'Password', $e->getMessage()));
            }
        } else {
            $hash = null;
        }
        try {
             $role = Role::from($node['role']);
        } catch (\ValueError $e) {
            throw new \Exception('Unrecognized role: ' . htmlspecialchars($node['role']));
        }
        $id = static::validateId($node['id'] ?? null);
        return new static($name, $email, $role, $hash, $id);
    }

    public function hasRole(Role $role)
    {
        return $this->role->value >= $role->value;
    }
}

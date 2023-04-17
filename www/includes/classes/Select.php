<?php

namespace NASA\ISLE;

class Select extends \Bggardner\StaticTools\PDO\MySQL\Select
{
    public static function select(string $expr): \PDOStatement
    {
        $limit = Service::getUserData('results_per_page') ?? Settings::get('pagination')['results_per_page'];
        $page = QueryString::get('page') ?? 1;

        $offset = ($page - 1) * $limit;
        if ($offset >= static::count()) {
            $offset = 0; // Overrun
        }
        parent::limit($limit, $offset);
        return parent::select($expr);
    }

    public static function orderBy(array $columns): void
    {
        if (is_array(QueryString::get('sort'))) {
            $columns = (new ArrayObject(QueryString::get('sort')))->intersectKeys($columns)->coalesce($columns)->getArrayCopy();
        }
        parent::orderBy($columns);
    }
}

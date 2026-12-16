<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class SearchHelper
{
    /**
     * Return the case-insensitive LIKE operator for the query's database driver.
     */
    public static function likeOperator(EloquentBuilder|QueryBuilder|null $query = null): string
    {
        $driver = $query
            ? $query->getConnection()->getDriverName()
            : DB::connection()->getDriverName();

        return $driver === 'pgsql' ? 'ilike' : 'like';
    }
}

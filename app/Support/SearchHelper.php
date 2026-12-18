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

    /**
     * Apply a case-insensitive, multi-word token search across direct and relation columns.
     *
     * @param  array<int, string>  $columns
     */
    public static function whereContains(
        EloquentBuilder|QueryBuilder $query,
        array $columns,
        string $term
    ): EloquentBuilder|QueryBuilder {
        $tokens = preg_split('/\s+/', trim($term), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($tokens) || empty($columns)) {
            return $query;
        }

        $like = self::likeOperator($query);

        foreach ($tokens as $token) {
            $pattern = '%' . $token . '%';
            $query->where(function ($group) use ($columns, $like, $pattern) {
                foreach ($columns as $column) {
                    if (str_contains($column, '.')) {
                        $parts = explode('.', $column);
                        $col = array_pop($parts);
                        $relation = implode('.', $parts);
                        $group->orWhereHas($relation, function ($relQuery) use ($col, $like, $pattern) {
                            $relQuery->where($col, $like, $pattern);
                        });
                    } else {
                        $group->orWhere($column, $like, $pattern);
                    }
                }
            });
        }

        return $query;
    }
}

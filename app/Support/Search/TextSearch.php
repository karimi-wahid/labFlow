<?php

namespace App\Support\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class TextSearch
{
    /**
     * Longest search term that is used, in characters.
     */
    public const int MAX_LENGTH = 100;

    /**
     * The trimmed search term from the query string, cut to MAX_LENGTH characters.
     *
     * A missing or non-string value, such as search[]=x, gives an empty term.
     */
    public static function term(Request $request, string $key = 'search'): string
    {
        $value = $request->query($key);

        if (! is_string($value)) {
            return '';
        }

        return trim(mb_substr(trim($value), 0, self::MAX_LENGTH));
    }

    /**
     * Add an OR condition for each column that contains the term, ignoring case.
     *
     * LIKE wildcards in the term are matched literally. Group the call inside a
     * where() closure so the conditions do not escape other constraints. Column
     * names are written into the SQL, so only literal names from code are taken.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<int, literal-string>  $columns
     * @return Builder<TModel>
     */
    public static function orWhereContains(Builder $query, array $columns, string $term): Builder
    {
        $needle = '%'.self::escapeLike(mb_strtolower($term)).'%';
        foreach ($columns as $column) {
            $query->orWhereRaw('LOWER('.$column.") LIKE ? ESCAPE '!'", [$needle]);
        }

        return $query;
    }

    /**
     * Escape LIKE wildcards so a search for "PAT_001" matches only that text.
     *
     * "!" is used as the escape character because it needs no quoting in
     * SQLite, MySQL or PostgreSQL string literals.
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}

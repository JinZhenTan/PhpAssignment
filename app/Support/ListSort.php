<?php

/*
 * Shared list sorting (all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The sort order a list page was asked for, read from ?sort=key-dir (for example sort=date-desc).
 * Only the keys a page lists are accepted, so a URL can never order by an arbitrary column.
 * Each column is [label, type]; the type (text, date or number) only words the sort menu.
 */
final class ListSort
{
    private function __construct(
        public readonly string $key,
        public readonly string $dir,
        public readonly array $columns,
    ) {}

    /** @param array<string, array{0: string, 1: string}> $columns */
    public static function from(Request $request, array $columns, string $default, string $defaultDir = 'asc'): self
    {
        $asked = (string) $request->query('sort', '');
        if (preg_match('/^([a-z_]+)-(asc|desc)$/', $asked, $m) && isset($columns[$m[1]])) {
            return new self($m[1], $m[2], $columns);
        }

        return new self($default, $defaultDir, $columns);
    }

    public function desc(): bool
    {
        return $this->dir === 'desc';
    }

    /** The query value for this list sorted by $key: flips the direction when $key is already the sort. */
    public function toggle(string $key): string
    {
        $dir = $key === $this->key ? ($this->desc() ? 'asc' : 'desc') : ($this->columns[$key][1] === 'date' ? 'desc' : 'asc');

        return $key.'-'.$dir;
    }

    /** Order a database query. $map gives each key its column, or a closure that orders the query itself. */
    public function apply(Builder $query, array $map): Builder
    {
        $how = $map[$this->key];
        if ($how instanceof \Closure) {
            $how($query, $this->dir);
        } else {
            $query->orderBy($how, $this->dir);
        }

        return $query;
    }

    /** Order a collection. $map gives each key a callback that returns the value to sort on. */
    public function collection(Collection $items, array $map): Collection
    {
        return $items->sortBy($map[$this->key], SORT_NATURAL | SORT_FLAG_CASE, $this->desc())->values();
    }

    /** Every key and direction as menu choices, worded by the column type. */
    public function options(): array
    {
        $words = ['text' => ['A to Z', 'Z to A'], 'date' => ['oldest first', 'newest first'], 'number' => ['lowest first', 'highest first']];
        $out = [];
        foreach ($this->columns as $key => [$label, $type]) {
            [$up, $down] = $words[$type] ?? $words['text'];
            if ($type === 'date') {
                $out[$key.'-desc'] = $label.', '.$down;
                $out[$key.'-asc'] = $label.', '.$up;
            } else {
                $out[$key.'-asc'] = $label.', '.$up;
                $out[$key.'-desc'] = $label.', '.$down;
            }
        }

        return $out;
    }
}

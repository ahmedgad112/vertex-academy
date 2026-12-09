<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Moves a row one step up or down inside an ordered list (sort_order, then id).
 */
class SortOrder
{
    /**
     * @param  Builder<Model>  $siblings  Query for every row of the list, already ordered.
     */
    public static function move(Builder $siblings, Model $item, string $direction): void
    {
        DB::transaction(function () use ($siblings, $item, $direction): void {
            $rows = $siblings->lockForUpdate()->get()->values();

            // Renumber first so rows that share a sort_order still move predictably.
            $rows->each(function (Model $row, int $index): void {
                if ((int) $row->getAttribute('sort_order') !== $index + 1) {
                    $row->update(['sort_order' => $index + 1]);
                }
            });

            $position = $rows->search(fn (Model $row) => $row->is($item));
            if ($position === false) {
                return;
            }

            $neighbour = $rows->get($direction === 'up' ? $position - 1 : $position + 1);
            if ($neighbour === null) {
                return;
            }

            $current = $rows->get($position);
            [$currentOrder, $neighbourOrder] = [$current->getAttribute('sort_order'), $neighbour->getAttribute('sort_order')];
            $current->update(['sort_order' => $neighbourOrder]);
            $neighbour->update(['sort_order' => $currentOrder]);
        });
    }

    /**
     * Next sort_order for a new row at the end of the list.
     *
     * @param  Builder<Model>  $siblings
     */
    public static function next(Builder $siblings): int
    {
        return ((int) $siblings->max('sort_order')) + 1;
    }
}

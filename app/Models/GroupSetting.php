<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'description', 'default_timezone'])]
class GroupSetting extends Model
{
    /**
     * The single settings row for this installation, created with defaults if missing.
     */
    public static function current(): self
    {
        // refresh() loads the column defaults the database filled in
        return static::query()->first() ?? static::query()->create()->refresh();
    }
}

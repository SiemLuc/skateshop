<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'position'])]
class Category extends Model
{
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shape extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * Get the display label for the shape, falling back to its stored name.
     */
    public function getDisplayLabelAttribute(): string
    {
        return $this->label ?: $this->name;
    }
}

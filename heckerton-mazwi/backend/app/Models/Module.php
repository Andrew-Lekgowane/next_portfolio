<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'alias_name',
        'is_disable',
    ];

    protected $casts = [
        'is_disable' => 'boolean',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiskLikelihoodRatingLevel extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'value', 'color'];
}

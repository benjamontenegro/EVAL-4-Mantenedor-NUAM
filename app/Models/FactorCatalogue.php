<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FactorCatalogue extends Model
{
    protected $table = 'factor_catalogue';
    protected $primaryKey = 'code';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['code', 'name', 'rule_version', 'active'];
    protected $casts = ['code' => 'integer', 'active' => 'boolean'];
}

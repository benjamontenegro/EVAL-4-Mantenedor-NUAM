<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Corridor extends Model
{
    protected $fillable = ['name', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function users(): HasMany { return $this->hasMany(User::class); }
    public function localQualifications(): HasMany { return $this->hasMany(CalificacionLocal::class); }
}

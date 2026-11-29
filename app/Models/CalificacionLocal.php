<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CalificacionLocal extends Model
{
    protected $table = 'calificaciones_locales';
    protected $guarded = ['id', 'corridor_id', 'version'];
    protected function casts(): array
    {
        return ['payment_date' => 'date', 'isfut' => 'boolean', 'historical_value' => 'decimal:2', 'update_factor' => 'decimal:8', 'event_sequence' => 'decimal:0'];
    }
    public function corridor(): BelongsTo { return $this->belongsTo(Corridor::class); }
    public function details(): HasMany { return $this->hasMany(CalificacionDetalle::class, 'calificacion_id'); }
    public function businessKey(): string { return implode('|', [$this->exercise, strtoupper($this->market), mb_strtolower(trim($this->instrument)), $this->event_sequence]); }
}

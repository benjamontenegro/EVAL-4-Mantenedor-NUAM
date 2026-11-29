<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalificacionDetalle extends Model
{
    protected $table = 'calificacion_detalles';
    public $timestamps = false;
    protected $fillable = ['factor_code', 'original_amount', 'factor_value'];
    protected $casts = ['original_amount' => 'decimal:2', 'factor_value' => 'decimal:8'];
    public function qualification(): BelongsTo { return $this->belongsTo(CalificacionLocal::class, 'calificacion_id'); }
    public function catalogue(): BelongsTo { return $this->belongsTo(FactorCatalogue::class, 'factor_code', 'code'); }
}

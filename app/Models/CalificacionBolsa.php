<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalificacionBolsa extends Model
{
    protected $table = 'calificaciones_bolsa';
    protected $guarded = ['id'];
    protected $casts = ['payment_date' => 'date', 'isfut' => 'boolean', 'historical_value' => 'decimal:2'];
}

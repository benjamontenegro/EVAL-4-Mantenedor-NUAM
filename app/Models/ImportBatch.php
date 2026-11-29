<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatch extends Model
{
    protected $fillable = ['batch_uuid', 'corridor_id', 'user_id', 'load_type', 'original_name', 'sha256', 'private_path', 'row_count', 'valid_count', 'error_count', 'status', 'preview_data', 'confirmed_at'];
    protected function casts(): array { return ['preview_data' => 'array', 'confirmed_at' => 'datetime']; }
    public function corridor(): BelongsTo { return $this->belongsTo(Corridor::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}

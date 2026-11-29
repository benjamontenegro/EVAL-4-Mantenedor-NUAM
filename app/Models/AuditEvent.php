<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditEvent extends Model
{
    protected $table = 'audit_events';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected function casts(): array { return ['before_data' => 'array', 'after_data' => 'array', 'created_at' => 'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function corridor(): BelongsTo { return $this->belongsTo(Corridor::class); }
    public function batch(): BelongsTo { return $this->belongsTo(ImportBatch::class, 'import_batch_id'); }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AsetImportLog extends Model
{
    use HasFactory;

    protected $table = 'aset_import_logs';

    protected $fillable = [
        'user_id',
        'file_name',
        'total_rows',
        'success_rows',
        'failed_rows',
        'status',
        'errors_json',
        'failed_file_path',
    ];

    protected $casts = [
        'total_rows'   => 'integer',
        'success_rows' => 'integer',
        'failed_rows'  => 'integer',
        'errors_json'  => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

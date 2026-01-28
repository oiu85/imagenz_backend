<?php

namespace App\Infrastructure\ImageGen\Persistence;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Database\Factories\ImageJobRecordFactory;

final class ImageJobRecord extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'image_jobs';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'prompt',
        'size',
        'quality',
        'status',
        'z_task_id',
        'request_id',
        'provider_image_url',
        'stored_image_path',
        'stored_image_url',
        'thumb_path',
        'thumb_url',
        'error_code',
        'error_message',
        'attempts',
        'last_attempt_at',
        'completed_at',
        'idempotency_key',
    ];

    protected $casts = [
        'last_attempt_at' => 'immutable_datetime',
        'completed_at' => 'immutable_datetime',
    ];

    protected static function newFactory(): ImageJobRecordFactory
    {
        return ImageJobRecordFactory::new();
    }
}

<?php

namespace App\Models;

use App\Enums\SmsStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsMessage extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'project_id',
        'phone',
        'message',
        'status',
        'provider',
        'provider_message_id',
        'provider_response',
        'error_message',
        'sent_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'status' => SmsStatus::class,
        'provider_response' => 'array',
        'sent_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}

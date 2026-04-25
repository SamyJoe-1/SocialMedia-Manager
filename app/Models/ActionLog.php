<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActionLog extends Model
{
    protected $fillable = [
        'action_type', 'platform', 'status', 'payload',
        'result', 'error_message', 'reference_type', 'reference_id',
    ];

    protected $casts = [
        'payload' => 'array',
        'result'  => 'array',
    ];

    /**
     * Create a new pending action log entry.
     */
    public static function record(
        string $type,
        string $platform,
        array $payload,
        string $refType,
        int $refId
    ): self {
        return static::create([
            'action_type'    => $type,
            'platform'       => $platform,
            'payload'        => $payload,
            'reference_type' => $refType,
            'reference_id'   => $refId,
            'status'         => 'pending',
        ]);
    }

    /**
     * Mark action as successful.
     */
    public function markSuccess(array $resultData = []): void
    {
        $this->update([
            'status' => 'success',
            'result' => $resultData,
        ]);
    }

    /**
     * Mark action as failed.
     */
    public function markFailed(string $error, array $resultData = []): void
    {
        $this->update([
            'status'        => 'failed',
            'error_message' => $error,
            'result'        => $resultData,
        ]);
    }
}

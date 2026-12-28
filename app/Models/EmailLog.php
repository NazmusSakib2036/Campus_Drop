<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailLog extends Model
{
    protected $fillable = [
        'event_key',
        'recipient_type',
        'recipient_email',
        'recipient_name',
        'locale',
        'subject',
        'status',
        'dedupe_key',
        'attempts',
        'error_message',
        'related_type',
        'related_id',
        'payload_variables',
        'action_url',
        'has_invoice_pdf',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'payload_variables' => 'array',
            'has_invoice_pdf' => 'boolean',
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}

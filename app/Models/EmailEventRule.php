<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailEventRule extends Model
{
    protected $fillable = [
        'event_key',
        'recipient_type',
        'label',
        'description',
        'is_enabled',
        'attach_invoice_pdf',
        'admin_recipient_ids',
        'extra_recipient_emails',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'attach_invoice_pdf' => 'boolean',
            'admin_recipient_ids' => 'array',
            'extra_recipient_emails' => 'array',
            'sort_order' => 'integer',
        ];
    }
}

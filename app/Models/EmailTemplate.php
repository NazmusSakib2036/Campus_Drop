<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailTemplate extends Model
{
    protected $fillable = [
        'event_key',
        'locale',
        'subject',
        'heading',
        'body',
        'button_text',
        'footer',
        'allowed_variables',
        'default_subject',
        'default_heading',
        'default_body',
        'default_button_text',
        'default_footer',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'allowed_variables' => 'array',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(EmailTemplateVersion::class)->orderByDesc('version_number');
    }

    public function snapshotVersion(?int $userId = null, ?string $note = null): EmailTemplateVersion
    {
        $nextVersion = ((int) $this->versions()->max('version_number')) + 1;

        return $this->versions()->create([
            'version_number' => $nextVersion,
            'subject' => $this->subject,
            'heading' => $this->heading,
            'body' => $this->body,
            'button_text' => $this->button_text,
            'footer' => $this->footer,
            'change_note' => $note ?: 'Updated template',
            'created_by' => $userId,
        ]);
    }

    public function restoreDefault(?int $userId = null): self
    {
        $this->update([
            'subject' => $this->default_subject,
            'heading' => $this->default_heading,
            'body' => $this->default_body,
            'button_text' => $this->default_button_text,
            'footer' => $this->default_footer,
            'updated_by' => $userId,
        ]);
        $this->snapshotVersion($userId, 'Restored default template');
        return $this;
    }
}

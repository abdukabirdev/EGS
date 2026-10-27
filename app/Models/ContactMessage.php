<?php

namespace App\Models;

use App\Enums\ContactMessageStatus;
use App\Enums\ContactTopic;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A message sent with the "Write to us" form on the contacts page.
 *
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property ContactTopic $topic
 * @property string $message
 * @property ContactMessageStatus $status
 * @property string|null $admin_notes
 * @property string|null $locale
 * @property string|null $ip_address
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'phone', 'email', 'topic', 'message', 'status', 'admin_notes', 'locale', 'ip_address'])]
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'new',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'topic' => ContactTopic::class,
            'status' => ContactMessageStatus::class,
        ];
    }
}

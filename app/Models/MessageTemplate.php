<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class MessageTemplate extends Model
{
    protected static string $table = 'message_templates';
    protected static array $fillable = ['name', 'channel', 'subject', 'body', 'category', 'is_active'];

    public static function byChannel(string $channel): array
    {
        return self::query()->where('channel', $channel)->where('is_active', 1)->orderBy('name')->get();
    }
}

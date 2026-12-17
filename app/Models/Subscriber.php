<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Subscriber extends Model
{
    use HasFactory;

    protected $fillable = ['email', 'token', 'confirmed_at', 'source'];

    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime'];
    }

    public static function subscribe(string $email, string $source = 'footer'): self
    {
        $subscriber = static::firstOrNew(['email' => mb_strtolower(trim($email))]);

        if (! $subscriber->exists) {
            $subscriber->token = Str::random(48);
            $subscriber->source = $source;
        }

        $subscriber->confirmed_at ??= now();
        $subscriber->save();

        return $subscriber;
    }

    public static function unsubscribeByToken(string $token): bool
    {
        $subscriber = static::where('token', $token)->first();

        if (! $subscriber) {
            return false;
        }

        $subscriber->delete();

        return true;
    }
}

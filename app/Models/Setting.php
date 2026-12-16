<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Simple key/value store for global settings (O projektu text, contact info, countdown...). */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const DEFAULTS = [
        'about_title' => 'O projektu',
        'about_body' => '',
        'contact_email' => '',
        'contact_instagram' => '',
        'contact_link' => '',
        'countdown_seconds' => '300',
    ];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    public static function values(): array
    {
        return array_merge(self::DEFAULTS, static::pluck('value', 'key')->all());
    }

    public static function read(string $key): ?string
    {
        return static::values()[$key] ?? null;
    }

    /** The "O projektu" text as safe HTML. */
    public static function aboutHtml(): ?string
    {
        $body = static::read('about_body');

        return $body ? Str::markdown($body, ['html_input' => 'escape', 'allow_unsafe_links' => false]) : null;
    }

    public static function store(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}

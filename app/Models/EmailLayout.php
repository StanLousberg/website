<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailLayout extends Model
{
    protected $fillable = [
        'locale',
        'header_html',
        'footer_html',
    ];

    public static function forLocale(string $locale): ?self
    {
        return static::where('locale', $locale)->first();
    }

    public function wrap(string $html): string
    {
        return ($this->header_html ?? '').$html.($this->footer_html ?? '');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    /**
     * @return array<int, array{key: string, label: string, defaultUrl: string, defaultEnabled: bool}>
     */
    public static function footerSocialPlatforms(): array
    {
        return [
            ['key' => 'github', 'label' => 'GitHub', 'defaultUrl' => 'https://github.com', 'defaultEnabled' => true],
            ['key' => 'facebook', 'label' => 'Facebook', 'defaultUrl' => 'https://facebook.com', 'defaultEnabled' => true],
            ['key' => 'instagram', 'label' => 'Instagram', 'defaultUrl' => 'https://instagram.com', 'defaultEnabled' => true],
            ['key' => 'linkedin', 'label' => 'LinkedIn', 'defaultUrl' => 'https://linkedin.com', 'defaultEnabled' => true],
            ['key' => 'youtube', 'label' => 'YouTube', 'defaultUrl' => 'https://youtube.com', 'defaultEnabled' => true],
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::find($key)?->value ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );
    }

    public static function contactEmail(): string
    {
        return (string) static::get('contact_email', config('mail.from.address'));
    }

    /**
     * @return array<int, array{key: string, label: string, enabled: bool, url: string, defaultUrl: string}>
     */
    public static function footerSocialLinks(): array
    {
        return collect(static::footerSocialPlatforms())
            ->map(function (array $platform): array {
                $settingPrefix = 'footer_social_'.$platform['key'];

                return [
                    'key' => $platform['key'],
                    'label' => $platform['label'],
                    'enabled' => static::get($settingPrefix.'_enabled', $platform['defaultEnabled'] ? '1' : '0') === '1',
                    'url' => (string) static::get($settingPrefix.'_url', $platform['defaultUrl']),
                    'defaultUrl' => $platform['defaultUrl'],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{key: string, enabled: bool, url: string}>  $socialLinks
     */
    public static function setFooterSocialLinks(array $socialLinks): void
    {
        $socialLinksByKey = collect($socialLinks)->keyBy('key');

        foreach (static::footerSocialPlatforms() as $platform) {
            $link = $socialLinksByKey->get($platform['key']);

            if (! is_array($link)) {
                continue;
            }

            $settingPrefix = 'footer_social_'.$platform['key'];

            static::set($settingPrefix.'_enabled', ($link['enabled'] ?? false) ? '1' : '0');
            static::set($settingPrefix.'_url', $link['url'] ?? $platform['defaultUrl']);
        }
    }
}

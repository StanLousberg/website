<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalContent extends Model
{
    public const string TERMS = 'terms_of_service';

    public const string PRIVACY = 'privacy_policy';

    protected $fillable = [
        'type',
        'locale',
        'content',
    ];

    /**
     * @return array{content: string, updatedAt: string|null, updatedAtIso: string|null}
     */
    public function toPageData(): array
    {
        return [
            'content' => $this->content,
            'updatedAt' => $this->updated_at?->format('d M Y H:i'),
            'updatedAtIso' => $this->updated_at?->toIso8601String(),
        ];
    }

    public static function getContent(string $type, string $locale): ?string
    {
        return static::query()
            ->where('type', $type)
            ->where('locale', $locale)
            ->value('content');
    }

    public static function getEntry(string $type, string $locale): ?self
    {
        return static::query()
            ->where('type', $type)
            ->where('locale', $locale)
            ->first();
    }

    /**
     * @return array{content: string, updatedAt: string|null, updatedAtIso: string|null}
     */
    public static function getPageData(string $type, string $locale): array
    {
        return static::getEntry($type, $locale)?->toPageData() ?? static::emptyPageData();
    }

    /**
     * @return array{content: string, updatedAt: string|null, updatedAtIso: string|null}
     */
    public static function emptyPageData(): array
    {
        return [
            'content' => '',
            'updatedAt' => null,
            'updatedAtIso' => null,
        ];
    }

    public static function setContent(string $type, string $locale, string $content): void
    {
        static::updateOrCreate(
            ['type' => $type, 'locale' => $locale],
            ['content' => $content],
        );
    }
}

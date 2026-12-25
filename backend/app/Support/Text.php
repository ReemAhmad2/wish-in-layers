<?php

namespace App\Support;

/** نص بلغات الموقع. العربي هو الأساس، والباقي إذا فضي بيبين بلغة تانية بالموقع. */
class Text
{
    public const LANGS = ['ar' => 'عربي', 'en' => 'English', 'fr' => 'Français'];

    /** @return array<string, array<int, string>> */
    public static function rules(string $field, int $max, bool $required = true): array
    {
        $rules = [];
        foreach (array_keys(self::LANGS) as $lang) {
            $rules["$field.$lang"] = [$required && $lang === 'ar' ? 'required' : 'nullable', 'string', "max:$max"];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public static function clean(?array $value): array
    {
        return array_combine(
            array_keys(self::LANGS),
            array_map(fn ($lang) => (string) ($value[$lang] ?? ''), array_keys(self::LANGS)),
        );
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Images;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** صفحة وحدة بتعدّل أي قسم محتوى حسب شكله بـ config/site.php. */
class ContentController extends Controller
{
    public function edit(string $section)
    {
        return view('admin.content', ['section' => $section, 'schema' => $this->schema($section), 'value' => Setting::section($section)]);
    }

    public function update(Request $request, string $section)
    {
        $fields = $this->schema($section)['fields'];
        $input = $request->validate($this->rules($fields), attributes: $this->names($fields));
        $old = $value = Setting::section($section);
        $discard = [];

        foreach ($fields as $name => $field) {
            if ($field[1] === 'image') {
                if ($request->hasFile($name)) {
                    $value[$name] = Images::store($request->file($name));
                } elseif ($request->boolean("remove_$name")) {
                    $value[$name] = '';
                }
                if (($old[$name] ?? '') !== ($value[$name] ?? '')) {
                    $discard[] = $old[$name] ?? null;
                }
            } else {
                $value[$name] = $this->clean($field, $input[$name] ?? null);
            }
        }

        Setting::updateOrCreate(['key' => $section], ['value' => $value]);
        array_map(Images::delete(...), $discard);

        return back()->with('ok', 'انحفظت التعديلات.');
    }

    private function schema(string $section): array
    {
        return config("site.content.$section") ?? abort(404);
    }

    private function rules(array $fields, string $prefix = ''): array
    {
        $rules = [];
        foreach ($fields as $name => $field) {
            $path = $prefix.$name;
            $rules += match ($field[1]) {
                'bi' => ["$path.ar" => ['required', 'string', 'max:300'], "$path.en" => ['nullable', 'string', 'max:300']],
                'bitext' => ["$path.ar" => ['required', 'string', 'max:2000'], "$path.en" => ['nullable', 'string', 'max:2000']],
                'image' => [$path => Images::RULES],
                'url' => [$path => ['nullable', 'url:https', 'max:1000']],
                'phone' => [$path => ['required', 'regex:/^\+?[\d\s\-]{8,20}$/']],
                'coords' => [$path => ['required', 'regex:/^\s*-?\d{1,2}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?\s*$/']],
                'bool' => [$path => ['boolean']],
                'select' => [$path => ['required', Rule::in(array_keys($field[2]))]],
                'list' => [$path => ['nullable', 'array', 'max:30']] + ($field[2]
                    ? $this->rules($field[2], "$path.*.")
                    : ["$path.*.ar" => ['required', 'string', 'max:300'], "$path.*.en" => ['nullable', 'string', 'max:300']]),
            };
        }

        return $rules;
    }

    /** أسماء الحقول برسائل الخطأ متل ما بيشوفها العميل. */
    private function names(array $fields, string $prefix = ''): array
    {
        $names = [];
        foreach ($fields as $name => $field) {
            $path = $prefix.$name;
            $names += [$path => $field[0], "$path.ar" => $field[0].' (عربي)', "$path.en" => $field[0].' (English)'];
            if ($field[1] === 'list') {
                $names += $field[2] ? $this->names($field[2], "$path.*.") : ["$path.*.ar" => $field[0].' (عربي)', "$path.*.en" => $field[0].' (English)'];
            }
        }

        return $names;
    }

    private function clean(array $field, mixed $value): mixed
    {
        $bi = fn ($v) => ['ar' => $v['ar'] ?? '', 'en' => $v['en'] ?? ''];

        return match ($field[1]) {
            'bi', 'bitext' => $bi($value),
            'bool' => (bool) $value,
            'phone' => preg_replace('/\D/', '', $value),
            'coords' => preg_replace('/\s/', '', $value),
            'list' => array_map(fn ($row) => $field[2] ? array_map($bi, array_intersect_key($row, $field[2])) : $bi($row), array_values($value ?? [])),
            default => (string) $value,
        };
    }
}

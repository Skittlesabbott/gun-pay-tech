<?php

namespace App\Support;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One of the website forms, as described in config/forms.php: builds the
 * validation rules and messages, and turns validated input into the
 * label/value rows that go in the email.
 */
class FormDefinition
{
    public const FILE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'heic'];

    // HEIC photos are sometimes detected as the closely related "heif".
    public const FILE_MIMES = ['pdf', 'jpg', 'jpeg', 'png', 'heic', 'heif'];

    public function __construct(public readonly string $key, private readonly array $config) {}

    public static function find(string $key): ?self
    {
        $config = config("forms.forms.$key");

        return $config ? new self($key, $config) : null;
    }

    public function title(): string
    {
        return $this->config['title'];
    }

    public function subject(array $data): string
    {
        $business = Str::of($data['business'] ?? '')->squish()->limit(80, '…');

        return str_replace(':business', (string) $business, $this->config['subject']);
    }

    /** @return array<string, array> field name => definition, in form order */
    public function fields(): array
    {
        return collect($this->config['sections'])->flatMap(fn ($s) => $s['fields'])->all();
    }

    public function consent(): ?array
    {
        return $this->config['consent'] ?? null;
    }

    public function hasFileField(): bool
    {
        return collect($this->fields())->contains(fn ($f) => $f['type'] === 'file');
    }

    public function rules(): array
    {
        $maxKb = (int) config('forms.statements.max_kb');
        $rules = [];

        foreach ($this->fields() as $name => $field) {
            $r = [$field['required'] ? 'required' : 'nullable'];

            $r = array_merge($r, match ($field['type']) {
                'text' => ['string', 'max:200'],
                'textarea' => ['string', 'max:5000'],
                'email' => ['string', 'max:254', 'email:rfc'],
                'tel' => ['string', 'max:40', $this->phoneRule()],
                'zip' => ['string', 'regex:/^\d{5}(-\d{4})?$/'],
                'select', 'radio' => ['string', Rule::in(array_keys(array_filter($field['options'], fn ($k) => $k !== '', ARRAY_FILTER_USE_KEY)))],
                'file' => ['file', 'mimes:'.implode(',', self::FILE_MIMES), 'extensions:'.implode(',', self::FILE_EXTENSIONS), "max:$maxKb"],
            });

            $rules[$name] = $r;
        }

        if ($consent = $this->consent()) {
            $rules[$consent['field']] = ['accepted'];
        }

        return $rules;
    }

    public function messages(): array
    {
        $messages = [];

        foreach ($this->fields() as $name => $field) {
            $label = $field['label'];
            $lower = $this->lowerLabel($label);

            $messages["$name.required"] = match ($field['type']) {
                'select', 'radio' => "Select $lower.",
                default => "Enter your $lower.",
            };
            $messages["$name.max"] = "$label is too long.";
            $messages["$name.in"] = "Select one of the options for $lower.";
        }

        $messages['email.email'] = 'Enter a valid email address, like name@example.com.';
        $messages['zip.regex'] = 'Enter a 5-digit ZIP code.';
        $messages['statement.uploaded'] = 'Your statement could not be uploaded. Files must be 10 MB or smaller.';
        $messages['statement.file'] = 'Your statement could not be uploaded. Please try again.';
        $messages['statement.mimes'] = 'Upload your statement as a PDF, JPG, PNG or HEIC file.';
        $messages['statement.extensions'] = 'Upload your statement as a PDF, JPG, PNG or HEIC file.';
        $messages['statement.max'] = 'Your statement file is larger than 10 MB. Upload a smaller file or a photo of the statement.';

        if ($consent = $this->consent()) {
            $messages["{$consent['field']}.accepted"] = 'Check the box to agree to be contacted about this request.';
        }

        return $messages;
    }

    /**
     * Sections of [label, value] rows for the email, in form order.
     * The file field's value is filled in by the email (download link).
     */
    public function rows(array $data): array
    {
        return collect($this->config['sections'])->map(fn ($section) => [
            'title' => $section['title'],
            'rows' => collect($section['fields'])
                ->map(function ($field, $name) use ($data) {
                    $value = $data[$name] ?? null;
                    if (isset($field['options']) && $value !== null) {
                        $value = $field['options'][$value] ?? $value;
                    }

                    return ['label' => $field['label'], 'type' => $field['type'], 'value' => filled($value) ? (string) $value : null];
                })
                ->values()
                ->all(),
        ])->all();
    }

    private function phoneRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $digits = preg_replace('/\D/', '', (string) $value);
            if (strlen($digits) < 10 || strlen($digits) > 15) {
                $fail('Enter a phone number with area code.');
            }
        };
    }

    private function lowerLabel(string $label): string
    {
        // "Business name" -> "business name", but keep "ZIP" as is.
        if (in_array($label, ['Phone', 'Email'], true)) {
            return $label === 'Phone' ? 'phone number' : 'email address';
        }

        return preg_match('/^[A-Z][a-z]/', $label) ? lcfirst($label) : $label;
    }

    public static function safeFilename(UploadedFile $file): string
    {
        $name = Str::of($file->getClientOriginalName())->ascii()->replaceMatches('/[^A-Za-z0-9._ -]/', '')->squish()->limit(100, '');

        return (string) ($name->isEmpty() ? 'statement.'.strtolower($file->getClientOriginalExtension()) : $name);
    }
}

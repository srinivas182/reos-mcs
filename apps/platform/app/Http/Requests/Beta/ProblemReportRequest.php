<?php

declare(strict_types=1);

namespace App\Http\Requests\Beta;

use App\Beta\ProblemReports;
use App\Models\ProblemReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/** "Report a problem", from the web or the phone (B19.4). */
final class ProblemReportRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $context = ['context' => ['nullable', 'array'], 'context.errors' => ['nullable', 'array', 'max:20'], 'context.errors.*' => ['string', 'max:2000']];
        foreach (array_keys(ProblemReports::CONTEXT) as $field) {
            $context["context.{$field}"] = ['nullable', 'string', 'max:2000'];
        }

        return [
            'kind' => ['required', Rule::in(ProblemReport::KINDS)],
            'body' => ['required', 'string', 'min:3', 'max:4000'],
            'screenshot' => ['nullable', 'file', 'extensions:png,jpg,jpeg,webp', 'mimetypes:image/png,image/jpeg,image/webp', 'max:'.ProblemReport::MAX_SCREENSHOT_KB],
            ...$context,
        ];
    }

    /** @return array<string, mixed> */
    public function context(): array
    {
        $context = $this->input('context');

        return is_array($context) ? $context : [];
    }

    public function screenshot(): ?UploadedFile
    {
        $file = $this->file('screenshot');

        return $file instanceof UploadedFile ? $file : null;
    }
}

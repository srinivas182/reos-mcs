<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\ProblemReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Triage of one report on the beta fix list (B19.4). */
final class TriageProblemReportRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'severity' => ['nullable', Rule::in(ProblemReport::SEVERITIES)],
            'status' => ['required', Rule::in(ProblemReport::STATUSES)],
            'ease_of_use' => ['boolean'],
            'duplicate_of' => ['nullable', 'required_if:status,duplicate', 'uuid', Rule::exists('problem_reports', 'uuid')],
            'assignee_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'issue_url' => ['nullable', 'url:https', 'max:300'],
            'triage_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array{severity: string|null, status: string, ease_of_use: bool, duplicate_of: string|null, assignee_id: int|null, issue_url: string|null, triage_note: string|null} */
    public function triage(): array
    {
        $text = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->trim()->toString() : null;

        return [
            'severity' => $text('severity'),
            'status' => $this->string('status')->toString(),
            'ease_of_use' => $this->boolean('ease_of_use'),
            'duplicate_of' => $text('duplicate_of'),
            'assignee_id' => $this->filled('assignee_id') ? $this->integer('assignee_id') : null,
            'issue_url' => $text('issue_url'),
            'triage_note' => $text('triage_note'),
        ];
    }
}

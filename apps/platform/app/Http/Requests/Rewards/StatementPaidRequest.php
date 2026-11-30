<?php

declare(strict_types=1);

namespace App\Http\Requests\Rewards;

use Illuminate\Foundation\Http\FormRequest;

/** REOS records that a brokerage paid its points statement (B21.5): with a note, such as the invoice number. */
final class StatementPaidRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['note' => ['required', 'string', 'min:3', 'max:200']];
    }
}

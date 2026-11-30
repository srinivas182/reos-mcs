<?php

declare(strict_types=1);

namespace App\Http\Requests\Rewards;

use App\Rewards\BonusCampaigns;
use App\Rewards\PointRates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A bonus campaign (A13.3a), for the whole brokerage or one team (B21.5). */
final class CampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'goal' => ['required', Rule::in([...PointRates::GOALS, 'all'])],
            'multiplier' => ['required', 'integer', Rule::in(BonusCampaigns::MULTIPLIERS)],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'budget' => ['required', 'integer', 'min:100', 'max:10000000'],
            // A team of the brokerage (checked by BonusCampaigns); empty for everyone.
            'team' => ['nullable', 'integer'],
        ];
    }

    public function team(): ?int
    {
        return $this->filled('team') ? $this->integer('team') : null;
    }
}

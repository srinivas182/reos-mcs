<?php

declare(strict_types=1);

namespace App\Http\Resources\Help;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The help centre's list (B20.2a): the role's articles, everyone else's, and
 * search results when there's a query.
 *
 * @property-read array{mine: list<array{slug: string, title: string, summary: string, roles: list<string>}>, others: list<array{slug: string, title: string, summary: string, roles: list<string>}>, results: list<array{slug: string, title: string, summary: string, roles: list<string>}>|null} $resource
 */
final class HelpIndexResource extends JsonResource
{
    /** @return array{mine: list<array{slug: string, title: string, summary: string, roles: list<string>}>, others: list<array{slug: string, title: string, summary: string, roles: list<string>}>, results: list<array{slug: string, title: string, summary: string, roles: list<string>}>|null} */
    public function toArray(Request $request): array
    {
        return [
            /**
             * Articles for the role in use, then the ones for everyone.
             *
             * @var list<array{slug: string, title: string, summary: string, roles: list<string>}>
             */
            'mine' => $this->resource['mine'],
            /**
             * Every other article.
             *
             * @var list<array{slug: string, title: string, summary: string, roles: list<string>}>
             */
            'others' => $this->resource['others'],
            /**
             * Articles matching `q`, best first; null without a query.
             *
             * @var list<array{slug: string, title: string, summary: string, roles: list<string>}>|null
             */
            'results' => $this->resource['results'],
        ];
    }
}

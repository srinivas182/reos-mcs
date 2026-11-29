<?php

declare(strict_types=1);

namespace App\Http\Resources\Help;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One help article (B20.2a): its text as blocks (headings,
 * paragraphs and lists, with bold runs for screen and button names).
 *
 * @property-read array{slug: string, title: string, summary: string, roles: list<string>, blocks: list<array{type: 'heading', text: string}|array{type: 'paragraph', runs: list<array{text: string, bold: bool}>}|array{type: 'list', ordered: bool, items: list<list<array{text: string, bold: bool}>>}>, related: list<array{slug: string, title: string, summary: string, roles: list<string>}>} $resource
 */
final class HelpArticleResource extends JsonResource
{
    /** @return array{slug: string, title: string, summary: string, blocks: list<array{type: 'heading', text: string}|array{type: 'paragraph', runs: list<array{text: string, bold: bool}>}|array{type: 'list', ordered: bool, items: list<list<array{text: string, bold: bool}>>}>, related: list<array{slug: string, title: string, summary: string, roles: list<string>}>} */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->resource['slug'],
            'title' => $this->resource['title'],
            'summary' => $this->resource['summary'],
            /**
             * Headings, paragraphs and lists; bold runs are names of screens and buttons.
             *
             * @var list<array{type: 'heading', text: string}|array{type: 'paragraph', runs: list<array{text: string, bold: bool}>}|array{type: 'list', ordered: bool, items: list<list<array{text: string, bold: bool}>>}>
             */
            'blocks' => $this->resource['blocks'],
            /**
             * Up to three articles for the same roles.
             *
             * @var list<array{slug: string, title: string, summary: string, roles: list<string>}>
             */
            'related' => $this->resource['related'],
        ];
    }
}

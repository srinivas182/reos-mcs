<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Help;

use App\Help\HelpCentre;
use App\Http\Controllers\Controller;
use App\Http\Requests\Help\HelpSearchRequest;
use App\Http\Resources\Help\HelpArticleResource;
use App\Http\Resources\Help\HelpIndexResource;
use App\Models\User;
use App\Services\Authorization\ActiveRole;
use Illuminate\Container\Attributes\CurrentUser;

/** The help centre on the phone (B20.2a): Me › Help. */
final class HelpController extends Controller
{
    /**
     * List help articles.
     *
     * The role in use's articles first, then everyone else's, in the
     * person's language. With `q`, also the articles that match it.
     */
    public function index(HelpSearchRequest $request, HelpCentre $help, ActiveRole $active, #[CurrentUser] User $user): HelpIndexResource
    {
        $query = $request->search();
        $locale = app()->getLocale();

        return new HelpIndexResource([
            ...$help->index($active->for($user)?->role, $locale),
            'results' => $query === '' ? null : $help->search($query, $locale),
        ]);
    }

    /** Show a help article. */
    public function show(string $slug, HelpCentre $help): HelpArticleResource
    {
        return new HelpArticleResource($help->article($slug, app()->getLocale()) ?? abort(404));
    }
}

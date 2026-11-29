<?php

declare(strict_types=1);

namespace App\Http\Controllers\Help;

use App\Help\HelpCentre;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Authorization\ActiveRole;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The help centre on the web (B20.2a): from the person menu. */
final class HelpController extends Controller
{
    public function index(Request $request, HelpCentre $help, ActiveRole $active, #[CurrentUser] User $user): Response
    {
        $query = mb_substr(trim($request->string('q')->toString()), 0, 100);
        $locale = app()->getLocale();

        return Inertia::render('help/index', [
            'query' => $query,
            'results' => $query === '' ? null : $help->search($query, $locale),
            ...$help->index($active->for($user)?->role, $locale),
        ]);
    }

    public function show(string $slug, HelpCentre $help): Response
    {
        $article = $help->article($slug, app()->getLocale()) ?? abort(404);

        return Inertia::render('help/show', ['article' => $article]);
    }
}

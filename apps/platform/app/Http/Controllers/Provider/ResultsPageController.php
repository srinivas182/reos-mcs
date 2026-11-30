<?php

declare(strict_types=1);

namespace App\Http\Controllers\Provider;

use App\Communities\Communities;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\ProviderNetwork\ProviderResults;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Results (B21.4, provider journey): the network's results, and the community's when the provider runs one (B17.2). */
final class ResultsPageController extends Controller
{
    public function index(#[CurrentUser] User $user, ProviderResults $results, Communities $communities): Response
    {
        try {
            $community = $communities->results($user);
        } catch (ValidationException) {
            $community = null;
        }

        return Inertia::render('provider/results', ['results' => $results->for($user), 'community' => $community]);
    }
}

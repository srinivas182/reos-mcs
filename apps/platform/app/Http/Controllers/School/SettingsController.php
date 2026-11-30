<?php

declare(strict_types=1);

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Schools\SchoolSettings;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

/** School settings on the web (A18.2, school admin journey: Settings). */
final class SettingsController extends Controller
{
    public function show(#[CurrentUser] User $user, SchoolSettings $settings): Response
    {
        $school = $settings->schoolOf($user);

        return Inertia::render('school/settings', ['settings' => SchoolSettings::of($school), 'school' => $school->name, 'instructors' => $settings->instructors($school)]);
    }
}

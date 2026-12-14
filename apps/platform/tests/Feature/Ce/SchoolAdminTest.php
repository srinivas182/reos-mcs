<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Enums\LicenceStatus;
use App\Enums\LicenceType;
use App\Enums\OrganisationType;
use App\Models\AuditEvent;
use App\Models\CeCompletion;
use App\Models\CeReportLine;
use App\Models\Course;
use App\Models\Licence;
use App\Models\Organisation;
use App\Models\User;
use App\Notifications\CeLicenceCheck;
use App\Schools\SchoolSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/*
 * School admin (A18.2, ADR 0090): a batch REOS submits gets TREC's status per
 * completion; rejected ones are fixed and go in the next batch; settings.
 */

function schoolCeDone(User $user, Course $course, string $on): CeCompletion
{
    return CeCompletion::query()->forceCreate(['user_id' => $user->id, 'state_code' => 'TX', 'title' => $course->title, 'hours' => 4, 'completed_on' => $on, 'source' => 'reos', 'course_id' => $course->id, 'provider' => 'Texas Realty School']);
}

beforeEach(function () {
    Notification::fake();
    $this->travelTo('2026-11-24 15:00:00');
    $this->school = Organisation::factory()->ofType(OrganisationType::School)->create(['name' => 'Texas Realty School']);
    $this->paul = User::factory()->withTwoFactor()->withRole(Role::SchoolAdmin, $this->school)->create(['name' => 'Paul Diaz']);
    $this->course = Course::query()->create(['organisation_id' => $this->school->id, 'title' => 'Legal Update I', 'slug' => 'legal-update-1', 'type' => 'ce', 'states' => ['TX'], 'hours' => 4]);
    $this->course->approvals()->create(['state_code' => 'TX', 'delivery' => 'self_paced', 'number' => '40123', 'status' => 'approved']);
    $this->james = User::factory()->withRole(Role::Agent)->create(['name' => 'James Miller']);
    Licence::query()->create(['user_id' => $this->james->id, 'state_code' => 'TX', 'type' => LicenceType::SalesAgent, 'number' => '0798765', 'status' => LicenceStatus::Active, 'expires_on' => '2027-01-15']);
    $this->dana = User::factory()->withRole(Role::Agent)->create(['name' => 'Dana Brooks']);
    // Dana typed her number wrong in REOS.
    Licence::query()->create(['user_id' => $this->dana->id, 'state_code' => 'TX', 'type' => LicenceType::SalesAgent, 'number' => '79876', 'status' => LicenceStatus::Active, 'expires_on' => '2027-03-15']);
});

it('submits a batch and shows TREC’s status (the done-when)', function () {
    $james = schoolCeDone($this->james, $this->course, '2026-11-10');
    $dana = schoolCeDone($this->dana, $this->course, '2026-11-12');
    $this->school->forceFill(['school_settings' => ['ce_authority' => true]])->save();

    $report = $this->actingAs($this->paul, 'sanctum')->postJson('/api/v1/school/ce-reports', ['from_on' => '2026-11-01', 'to_on' => '2026-11-24', 'method' => 'reos', 'authorised' => true])
        ->assertCreated()->assertJsonPath('data.status', 'reported')->assertJsonPath('data.trec_status', 'partly_rejected')->json('data');
    expect($report['reference'])->toStartWith('SIM-');

    $this->actingAs($this->paul, 'sanctum')->getJson('/api/v1/school/ce-reports')->assertOk()
        ->assertJsonPath('data.reports.0.trec_status', 'partly_rejected')->assertJsonPath('data.reports.0.reported', 1)->assertJsonPath('data.reports.0.rejected', 1)
        ->assertJsonPath('data.rejected.0.student', 'Dana Brooks')->assertJsonPath('data.rejected.0.rejected', "The license number isn't a TREC license number.");
    expect(CeReportLine::query()->where('ce_completion_id', $james->id)->sole()->status)->toBe('reported')
        ->and(AuditEvent::query()->whereIn('action', ['ce_report.submitted', 'ce_report.trec_status'])->count())->toBe(2);

    // Paul asks Dana to check, then corrects the number himself; it goes in the next batch and TREC accepts it.
    $this->actingAs($this->paul, 'sanctum')->postJson("/api/v1/school/ce-completions/{$dana->id}/ask")->assertOk();
    Notification::assertSentTo($this->dana, CeLicenceCheck::class);
    $this->actingAs($this->paul, 'sanctum')->postJson("/api/v1/school/ce-completions/{$dana->id}/ask")->assertUnprocessable()->assertJsonValidationErrors('completion');
    $this->actingAs($this->paul, 'sanctum')->putJson("/api/v1/school/ce-completions/{$dana->id}/licence", ['licence_number' => 'abc'])->assertUnprocessable();
    $this->actingAs($this->paul, 'sanctum')->putJson("/api/v1/school/ce-completions/{$dana->id}/licence", ['licence_number' => '0798766'])->assertOk()->assertJsonPath('fixed', true);
    $this->actingAs($this->paul, 'sanctum')->postJson('/api/v1/school/ce-reports', ['from_on' => '2026-11-01', 'to_on' => '2026-11-24', 'method' => 'reos', 'authorised' => true])
        ->assertCreated()->assertJsonPath('data.trec_status', 'accepted');
    expect(CeReportLine::query()->where('ce_completion_id', $dana->id)->orderByDesc('id')->first()->licence_number)->toBe('0798766');
});

it('keeps each school to its own reports and completions', function () {
    $dana = schoolCeDone($this->dana, $this->course, '2026-11-12');
    $other = Organisation::factory()->ofType(OrganisationType::School)->create();
    $olga = User::factory()->withTwoFactor()->withRole(Role::SchoolAdmin, $other)->create();

    $this->actingAs($olga, 'sanctum')->putJson("/api/v1/school/ce-completions/{$dana->id}/licence", ['licence_number' => '0798766'])->assertNotFound();
    $this->actingAs($olga, 'sanctum')->getJson('/api/v1/school/ce-reports')->assertOk()->assertJsonCount(0, 'data.ready');
    $this->actingAs($this->james, 'sanctum')->getJson('/api/v1/school/ce-reports')->assertNotFound();
});

it('saves school settings, and paid sessions use the instructors’ share', function () {
    $this->actingAs($this->paul, 'sanctum')->putJson('/api/v1/school/settings', ['trec_provider_number' => '0518', 'contact_email' => 'ce@texasrealtyschool.example', 'ce_authority' => true, 'instructor_share' => 30])
        ->assertUnprocessable()->assertJsonValidationErrors('instructor_share');
    $this->actingAs($this->paul, 'sanctum')->putJson('/api/v1/school/settings', ['trec_provider_number' => '0518', 'contact_email' => 'ce@texasrealtyschool.example', 'ce_authority' => true, 'instructor_share' => 70])
        ->assertOk()->assertJsonPath('data.ce_authority_by', 'Paul Diaz')->assertJsonPath('data.instructor_share', 70);

    expect(SchoolSettings::instructorShare($this->school->refresh()))->toBe(70)
        ->and(AuditEvent::query()->where('action', 'school.settings_changed')->sole()->properties['after']['trec_provider_number'])->toBe('0518');
    $this->actingAs($this->paul)->get('/school/settings')->assertOk()->assertInertia(fn (Assert $page) => $page->component('school/settings')->where('settings.instructor_share', 70));
});

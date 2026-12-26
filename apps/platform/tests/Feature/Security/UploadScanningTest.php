<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Content\Scanning\FileScanner;
use App\Content\Scanning\ScanResult;
use App\Jobs\ScanStoredFile;
use App\Models\AuditEvent;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/* S23.17, security review gap 7: every upload kept as sent is virus-scanned. */

function scannerSaying(ScanResult $result): void
{
    app()->instance(FileScanner::class, new class($result) implements FileScanner
    {
        public function __construct(private ScanResult $result) {}

        public function scan($stream): ScanResult
        {
            return $this->result;
        }
    });
}

it('deletes an infected upload and audits it', function () {
    Storage::fake('content');
    Storage::disk('content')->put('social/1/bad.jpg', 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR');
    scannerSaying(ScanResult::Infected);

    (new ScanStoredFile('content', 'social/1/bad.jpg', 'social_media'))->handle(app(FileScanner::class), app(AuditLogger::class));

    Storage::disk('content')->assertMissing('social/1/bad.jpg');
    expect(AuditEvent::query()->where('action', 'upload.infected')->sole()->properties)->toMatchArray(['kind' => 'social_media']);
});

it('keeps a clean upload', function () {
    Storage::fake('content');
    Storage::disk('content')->put('social/1/ok.jpg', 'fine');
    scannerSaying(ScanResult::Clean);

    (new ScanStoredFile('content', 'social/1/ok.jpg', 'social_media'))->handle(app(FileScanner::class), app(AuditLogger::class));

    Storage::disk('content')->assertExists('social/1/ok.jpg');
    expect(AuditEvent::query()->where('action', 'upload.infected')->exists())->toBeFalse();
});

it('queues a scan for social media uploads', function () {
    Storage::fake('content');
    Queue::fake([ScanStoredFile::class]);
    $james = User::factory()->withRole(Role::Agent)->create();

    $path = $this->actingAs($james)->postJson('/api/v1/social/media', ['file' => UploadedFile::fake()->image('kitchen.jpg')])->assertCreated()->json('data.path');

    Queue::assertPushed(ScanStoredFile::class, fn (ScanStoredFile $job) => $job->path === $path && $job->kind === 'social_media');
});

it('queues a scan wherever an upload is stored as sent', function () {
    $stores = ['VirtualBroker/PolicyKnowledge.php', 'Social/SocialPosts.php', 'ProviderNetwork/ProviderOnboarding.php', 'ProviderNetwork/ProviderProfiles.php', 'Beta/ProblemReports.php', 'Video/SessionBoard.php', 'Content/Avatars/AvatarConsents.php', 'ContractReview/ContractReviews.php'];

    foreach ($stores as $file) {
        expect((string) file_get_contents(app_path($file)))->toContain('ScanStoredFile::upload(');
    }
});

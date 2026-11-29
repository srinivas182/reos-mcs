<?php

declare(strict_types=1);

use App\Models\Course;
use App\Models\Lesson;
use App\Models\OfflineGrant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/* Rotating APP_KEY (A19.2a, ADR 0097): re-encrypt, then retire the old key. */

function useAppKeys(string $key, array $previous = []): void
{
    config(['app.key' => $key, 'app.previous_keys' => $previous]);
    app()->forgetInstance('encrypter');
    Crypt::clearResolvedInstance('encrypter');
    Model::encryptUsing(app('encrypter'));
}

it('re-encrypts app-key data so the old key can be retired', function () {
    $old = 'base64:'.base64_encode(Encrypter::generateKey('aes-256-cbc'));
    $new = 'base64:'.base64_encode(Encrypter::generateKey('aes-256-cbc'));
    useAppKeys($old);

    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update(['two_factor_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP')]);
    $lesson = Lesson::query()->create(['course_id' => Course::query()->create(['title' => 'Principles I', 'slug' => 'p1', 'type' => 'qualifying'])->id, 'title' => 'Agency', 'position' => 1]);
    $grant = OfflineGrant::query()->create(['user_id' => $user->id, 'lesson_id' => $lesson->id, 'device' => 'iPhone', 'key' => 'lesson-key-123', 'expires_at' => now()->addDays(30)]);

    // Rotate: the new key, with the old one still readable.
    useAppKeys($new, [$old]);
    expect(OfflineGrant::query()->find($grant->id)->key)->toBe('lesson-key-123');
    $this->artisan('reos:secrets:reencrypt')->assertSuccessful();

    // Retire the old key: everything still reads.
    useAppKeys($new);
    expect(OfflineGrant::query()->find($grant->id)->key)->toBe('lesson-key-123')
        ->and(Crypt::decryptString((string) DB::table('users')->where('id', $user->id)->value('two_factor_secret')))->toBe('JBSWY3DPEHPK3PXP');
});

it('says so, and keeps going, when a value can no longer be read', function () {
    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update(['two_factor_secret' => 'not-encrypted']);

    $this->artisan('reos:secrets:reencrypt')->assertFailed();
});

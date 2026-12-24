<?php

use App\Http\Controllers\Api\Accounting\QuickBooksController;
use App\Http\Controllers\Api\ActiveRoleController;
use App\Http\Controllers\Api\Agents\BriefController;
use App\Http\Controllers\Api\Agents\ModeController;
use App\Http\Controllers\Api\Agents\MoveController;
use App\Http\Controllers\Api\Agents\TodayController;
use App\Http\Controllers\Api\AppConfigController;
use App\Http\Controllers\Api\Ask\AskController;
use App\Http\Controllers\Api\Assistant\AssistantController;
use App\Http\Controllers\Api\Associations\ActivitiesController as AssociationActivitiesController;
use App\Http\Controllers\Api\Associations\MembersController;
use App\Http\Controllers\Api\Associations\MyAssociationController;
use App\Http\Controllers\Api\Auth\ExchangeSignInController;
use App\Http\Controllers\Api\Auth\IdentitySignInController;
use App\Http\Controllers\Api\Auth\PhoneSignInController;
use App\Http\Controllers\Api\Beta\ProblemReportController as ApiProblemReportController;
use App\Http\Controllers\Api\Billing\EarningsController;
use App\Http\Controllers\Api\Billing\EntitlementController;
use App\Http\Controllers\Api\Billing\MembershipController;
use App\Http\Controllers\Api\Bookings\BookingController;
use App\Http\Controllers\Api\Brokerage\ApprovalsController;
use App\Http\Controllers\Api\Brokerage\BrokerageSetupController;
use App\Http\Controllers\Api\Brokerage\BrokerVerificationController;
use App\Http\Controllers\Api\Brokerage\CeComplianceController;
use App\Http\Controllers\Api\Brokerage\OversightController;
use App\Http\Controllers\Api\Brokerage\PoliciesController;
use App\Http\Controllers\Api\Brokerage\RecruitingController as ApiRecruitingController;
use App\Http\Controllers\Api\Brokerage\ReportsController;
use App\Http\Controllers\Api\Brokerage\RewardsController as BrokerageRewardsController;
use App\Http\Controllers\Api\Brokerage\RosterController;
use App\Http\Controllers\Api\Brokerage\SeatsController;
use App\Http\Controllers\Api\Brokerage\StaffController;
use App\Http\Controllers\Api\Calendar\CalendarController;
use App\Http\Controllers\Api\Catalogue\CatalogueController;
use App\Http\Controllers\Api\Ce\CeWalletController;
use App\Http\Controllers\Api\Certificates\CertificateController;
use App\Http\Controllers\Api\Classes\ClassesController;
use App\Http\Controllers\Api\Communities\CommunityController;
use App\Http\Controllers\Api\Compliance\ComplianceController;
use App\Http\Controllers\Api\Connections\ConnectionController;
use App\Http\Controllers\Api\Contracts\ContractReviewController;
use App\Http\Controllers\Api\Coordinators\CoordinatorController;
use App\Http\Controllers\Api\Crm\ContactController;
use App\Http\Controllers\Api\Crm\ContactWorkController;
use App\Http\Controllers\Api\Deals\ClientPortalController;
use App\Http\Controllers\Api\Deals\DealController;
use App\Http\Controllers\Api\Deals\SignatureController;
use App\Http\Controllers\Api\Feedback\AgentFeedbackController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\Help\HelpController as ApiHelpController;
use App\Http\Controllers\Api\Instructor\QuestionController as InstructorQuestionController;
use App\Http\Controllers\Api\Integrations\LiveStatusController;
use App\Http\Controllers\Api\Leads\FarmController;
use App\Http\Controllers\Api\Leads\InviteController;
use App\Http\Controllers\Api\Leads\OpenHouseController;
use App\Http\Controllers\Api\Leads\ReferralController;
use App\Http\Controllers\Api\Learn\LearnController;
use App\Http\Controllers\Api\Learn\OfflineController;
use App\Http\Controllers\Api\Learn\PlayerController;
use App\Http\Controllers\Api\Learn\QuestionReportController;
use App\Http\Controllers\Api\Licence\LicenceJourneyController;
use App\Http\Controllers\Api\Licence\PassesAndOffersController;
use App\Http\Controllers\Api\Licence\SwitchController;
use App\Http\Controllers\Api\Licences\LicenceController;
use App\Http\Controllers\Api\Listings\CmaController;
use App\Http\Controllers\Api\Listings\ListingPostController;
use App\Http\Controllers\Api\Listings\ListingsController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\Mentoring\MentorWorkspaceController;
use App\Http\Controllers\Api\Messaging\AnnouncementController as ApiAnnouncementController;
use App\Http\Controllers\Api\Messaging\MessagesController as ApiMessagesController;
use App\Http\Controllers\Api\Notifications\NotificationsController as ApiNotificationsController;
use App\Http\Controllers\Api\Notifications\PushDeviceController;
use App\Http\Controllers\Api\Notifications\TextsController as ApiTextsController;
use App\Http\Controllers\Api\Onboarding\FreeQuizController;
use App\Http\Controllers\Api\Onboarding\OnboardingController;
use App\Http\Controllers\Api\Onboarding\StateController;
use App\Http\Controllers\Api\Pods\BrokerageChallengeController;
use App\Http\Controllers\Api\Pods\PodController;
use App\Http\Controllers\Api\Practice\ChallengeController;
use App\Http\Controllers\Api\Practice\CoachController;
use App\Http\Controllers\Api\Practice\FlashcardController;
use App\Http\Controllers\Api\Practice\MathLabController;
use App\Http\Controllers\Api\Practice\PracticeController;
use App\Http\Controllers\Api\Practice\ReadinessController;
use App\Http\Controllers\Api\Practice\ReportController;
use App\Http\Controllers\Api\Practice\SpeedRoundController;
use App\Http\Controllers\Api\Practice\StudyGroupController;
use App\Http\Controllers\Api\Practice\TopicPlanController;
use App\Http\Controllers\Api\Privacy\ConsentController;
use App\Http\Controllers\Api\Provider\ResultsController as ProviderResultsController;
use App\Http\Controllers\Api\Provider\ReviewsController as ProviderReviewsController;
use App\Http\Controllers\Api\Providers\AgentDirectoryController;
use App\Http\Controllers\Api\Providers\AgentsInAreaController;
use App\Http\Controllers\Api\Providers\JoiningController;
use App\Http\Controllers\Api\Providers\ProviderLicenceController;
use App\Http\Controllers\Api\Providers\ProviderNetworkController;
use App\Http\Controllers\Api\Providers\ProviderOnboardingController;
use App\Http\Controllers\Api\Providers\ProviderProfileController;
use App\Http\Controllers\Api\Providers\ProvidersController;
use App\Http\Controllers\Api\Releases\WhatsNewController;
use App\Http\Controllers\Api\Rewards\RewardsController;
use App\Http\Controllers\Api\RolePlay\RolePlayController;
use App\Http\Controllers\Api\SchedulerHealthController;
use App\Http\Controllers\Api\School\SchoolAdminController;
use App\Http\Controllers\Api\Sessions\SessionsController as ApiSessionsController;
use App\Http\Controllers\Api\Social\ContentCalendarController;
use App\Http\Controllers\Api\Social\SocialController;
use App\Http\Controllers\Api\States\CurrentStateController;
use App\Http\Controllers\Api\Studio\BrandKitController;
use App\Http\Controllers\Api\Studio\CandidateStudioController;
use App\Http\Controllers\Api\Studio\CelebrationController;
use App\Http\Controllers\Api\Studio\StudioController;
use App\Http\Controllers\Api\Studio\VideoController;
use App\Http\Controllers\Api\Teaching\TeachingController;
use App\Http\Controllers\Api\Teams\TeamController;
use App\Http\Controllers\Api\Todos\TodoController;
use App\Http\Controllers\Api\VideoPractice\VideoPracticeController;
use App\Http\Controllers\Api\VirtualBroker\VirtualBrokerController;
use App\Http\Controllers\Api\Voice\VoiceController;
use App\Http\Middleware\RequireFlag;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Support\Facades\Route;

/*
| RealPod API v1. Every route here is served under /api/v1 and is used by the
| web app, the mobile app and partners alike (see docs/adr/0003-api-contracts.md).
*/

// Reads no tenant data and must answer even when the database is struggling.
Route::get('health', HealthController::class)->withoutMiddleware(ResolveTenant::class)->name('api.health');
// For the uptime monitor outside AWS: 503 when scheduled work (and so every alert) stopped (B19.3).
Route::get('health/scheduler', SchedulerHealthController::class)->withoutMiddleware(ResolveTenant::class)
    ->middleware('throttle:30,1,api-health-scheduler')->name('api.health.scheduler');

Route::get('app-config', AppConfigController::class)
    ->middleware('throttle:60,1,api-app-config')
    ->name('api.app-config');

// Accounts (Sprint 3, A3.1). Sign-in is rate limited per network; phone codes
// also per number (see AppServiceProvider::configureRateLimits).
Route::prefix('auth')->name('api.auth.')->group(function () {
    Route::post('{provider}', IdentitySignInController::class)
        ->whereIn('provider', ['google', 'apple'])
        ->middleware('throttle:sign-in')
        ->name('identity');
    Route::post('exchange', ExchangeSignInController::class)
        ->middleware('throttle:sign-in')
        ->name('exchange');
    Route::post('phone/start', [PhoneSignInController::class, 'start'])
        ->middleware('throttle:phone-code')
        ->name('phone.start');
    Route::post('phone/verify', [PhoneSignInController::class, 'verify'])
        ->middleware('throttle:sign-in')
        ->name('phone.verify');
});

// Getting started (A3.3): public, before an account exists.
Route::middleware('throttle:60,1,api-getting-started')->group(function () {
    Route::get('states', [StateController::class, 'index'])->name('api.states');
    Route::get('states/{state}/free-quiz', [FreeQuizController::class, 'show'])->name('api.states.free-quiz');
});
Route::post('states/{state}/waitlist', [StateController::class, 'waitlist'])
    ->middleware('throttle:10,1,api-states-waitlist')
    ->name('api.states.waitlist');

Route::middleware('auth:sanctum')->group(function () {
    // The help centre on the phone (B20.2a).
    Route::get('help', [ApiHelpController::class, 'index'])->middleware('throttle:60,1,api-help')->name('api.help.index');
    Route::get('help/{slug}', [ApiHelpController::class, 'show'])->where('slug', '[a-z0-9-]+')->middleware('throttle:60,1,api-help')->name('api.help.show');
    // "Report a problem" from the phone (B19.4).
    Route::post('problem-reports', [ApiProblemReportController::class, 'store'])->middleware('throttle:10,1,api-problem-reports')->name('api.problem-reports.store');
    Route::get('me', [MeController::class, 'show'])->name('api.me');
    Route::put('me/onboarding', [OnboardingController::class, 'update'])->middleware('throttle:30,1,api-me-onboarding')->name('api.me.onboarding');
    Route::post('me/quiz-attempts', [FreeQuizController::class, 'store'])->middleware('throttle:30,1,api-me-quiz-attempts')->name('api.me.quiz-attempts');
    Route::delete('me', [MeController::class, 'destroy'])->middleware('throttle:sign-in')->name('api.me.destroy');
    // Joining another brokerage or team with an invite code (A14.3): what moves, then join.
    Route::post('me/moves/preview', [MoveController::class, 'preview'])->middleware('throttle:10,1,api-me-moves')->name('api.me.moves.preview');
    Route::post('me/moves', [MoveController::class, 'accept'])->middleware('throttle:10,1,api-me-moves')->name('api.me.moves.accept');
    Route::put('me/active-role', ActiveRoleController::class)->middleware('throttle:30,1,api-me-active-role')->name('api.me.active-role');
    Route::get('me/devices', [MeController::class, 'devices'])->name('api.me.devices');
    Route::delete('me/devices/{device}', [MeController::class, 'revokeDevice'])->whereNumber('device')->name('api.me.devices.destroy');
    Route::post('auth/sign-out', [MeController::class, 'signOut'])->name('api.auth.sign-out');

    // My licences and the state switcher (A5.1).
    Route::prefix('me/licences')->name('api.me.licences.')->controller(LicenceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:10,1,api-licences-store')->name('store');
        Route::post('check', 'check')->middleware('throttle:20,1,api-licences-check')->name('check');
        Route::get('{licence}/ce', 'ce')->whereNumber('licence')->name('ce');
        Route::patch('{licence}', 'update')->whereNumber('licence')->middleware('throttle:30,1,api-licences-update')->name('update');
        Route::delete('{licence}', 'destroy')->whereNumber('licence')->middleware('throttle:30,1,api-licences-destroy')->name('destroy');
        Route::post('{licence}/restore', 'restore')->whereNumber('licence')->middleware('throttle:30,1,api-licences-restore')->name('restore');
    });
    Route::get('me/states', [CurrentStateController::class, 'show'])->name('api.me.states');

    // What I may use (B5.1): the app unlocks from this within seconds of a purchase.
    Route::get('me/entitlements', [EntitlementController::class, 'index'])->name('api.me.entitlements');
    // The Membership screen (B5.1b, candidate screen 6): no prices in the app.
    Route::get('me/membership', [MembershipController::class, 'show'])->name('api.me.membership');
    Route::post('me/membership/email-link', [MembershipController::class, 'emailLink'])->middleware('throttle:3,10,api-membership-email')->name('api.me.membership.email-link');
    Route::post('me/codes', [MembershipController::class, 'redeem'])->middleware('throttle:10,10,api-codes')->name('api.me.codes');
    // Earnings for instructors and mentors (B5.2b).
    Route::get('me/earnings', EarningsController::class)->name('api.me.earnings');
    // Messages (B6.1), behind the `messages` flag.
    Route::middleware(RequireFlag::class.':messages')->prefix('messages')->name('api.messages.')->controller(ApiMessagesController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('contacts', 'contacts')->name('contacts');
        Route::post('/', 'store')->middleware('throttle:20,1,api-messages-start')->name('store');
        Route::get('{conversation}', 'show')->whereUuid('conversation')->name('show');
        Route::post('{conversation}', 'send')->whereUuid('conversation')->middleware('throttle:60,1,api-messages-send')->name('send');
        Route::post('{conversation}/read', 'read')->whereUuid('conversation')->middleware('throttle:120,1,api-messages-read')->name('read');
        Route::patch('items/{message}', 'update')->whereUuid('message')->middleware('throttle:30,1,api-messages-edit')->name('update');
        Route::delete('items/{message}', 'destroy')->whereUuid('message')->middleware('throttle:30,1,api-messages-edit')->name('destroy');
        // Report and block (B6.1b).
        Route::post('{conversation}/report', 'report')->whereUuid('conversation')->middleware('throttle:10,10,api-messages-report')->name('report');
        Route::post('blocks', 'block')->middleware('throttle:20,1,api-messages-block')->name('block');
        Route::delete('blocks/{person}', 'unblock')->whereNumber('person')->middleware('throttle:20,1,api-messages-block')->name('unblock');
    });
    // Announcements on Today (B6.1b).
    Route::middleware(RequireFlag::class.':messages')->prefix('announcements')->name('api.announcements.')->controller(ApiAnnouncementController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('{announcement}/read', 'read')->whereUuid('announcement')->middleware('throttle:120,1,api-announcements-read')->name('read');
        Route::get('{announcement}/readers', 'readers')->whereUuid('announcement')->name('readers');
        Route::post('{announcement}/remind', 'remind')->whereUuid('announcement')->middleware('throttle:10,1,api-announcements-remind')->name('remind');
    });
    // Booking 1-on-1 sessions (A10.2a), with the video rooms they run in.
    Route::middleware(RequireFlag::class.':video_rooms')->prefix('bookings')->name('api.bookings.')->controller(BookingController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:20,1,api-bookings-store')->name('store');
        Route::get('instructors', 'instructors')->name('instructors');
        Route::get('instructors/{user}', 'instructor')->whereNumber('user')->name('instructor');
        Route::get('offer', 'offer')->name('offer');
        Route::put('offer', 'saveOffer')->middleware('throttle:20,1,api-bookings-offer')->name('offer.save');
        Route::post('{booking}/cancel', 'cancel')->whereUuid('booking')->middleware('throttle:10,1,api-bookings-cancel')->name('cancel');
        Route::post('{booking}/rating', 'rate')->whereUuid('booking')->middleware('throttle:10,1,api-bookings-rate')->name('rating');
        Route::get('{booking}/tasks', 'suggestedTasks')->whereUuid('booking')->name('tasks');
        Route::get('{booking}/wrap-up', 'wrapUp')->whereUuid('booking')->middleware('throttle:20,1,api-bookings-wrap-up')->name('wrap-up');
        Route::post('{booking}/tasks', 'sendTasks')->whereUuid('booking')->middleware('throttle:10,1,api-bookings-tasks')->name('tasks.send');
    });
    // Live classes (A10.2b): scheduling, registration and the class tools, behind `video_rooms`.
    Route::middleware(RequireFlag::class.':video_rooms')->prefix('classes')->name('api.classes.')->controller(ClassesController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:20,1,api-classes-schedule')->name('store');
        Route::post('{session}/registration', 'register')->whereUuid('session')->middleware('throttle:20,1,api-classes-register')->name('register');
        Route::delete('{session}/registration', 'unregister')->whereUuid('session')->middleware('throttle:20,1,api-classes-register')->name('unregister');
        Route::get('{session}/live', 'live')->whereUuid('session')->middleware('throttle:120,1,api-classes-live')->name('live');
        Route::post('{session}/hand', 'hand')->whereUuid('session')->middleware('throttle:30,1,api-classes-hand')->name('hand');
        Route::post('{session}/stage', 'stage')->whereUuid('session')->middleware('throttle:60,1,api-classes-stage')->name('stage');
        Route::post('{session}/polls', 'poll')->whereUuid('session')->middleware('throttle:20,1,api-classes-poll')->name('polls');
        Route::post('{session}/polls/{poll}/close', 'closePoll')->whereUuid('session')->whereNumber('poll')->middleware('throttle:20,1,api-classes-poll')->name('polls.close');
        Route::post('{session}/polls/{poll}/votes', 'vote')->whereUuid('session')->whereNumber('poll')->middleware('throttle:30,1,api-classes-vote')->name('polls.vote');
        Route::post('{session}/questions', 'ask')->whereUuid('session')->middleware('throttle:10,1,api-classes-ask')->name('questions');
        Route::post('{session}/questions/{question}/like', 'like')->whereUuid('session')->whereNumber('question')->middleware('throttle:60,1,api-classes-like')->name('questions.like');
        Route::post('{session}/questions/{question}/answered', 'answered')->whereUuid('session')->whereNumber('question')->middleware('throttle:60,1,api-classes-answered')->name('questions.answered');
        Route::post('{session}/messages', 'chat')->whereUuid('session')->middleware('throttle:30,1,api-classes-chat')->name('messages');
        Route::post('{session}/checks', 'check')->whereUuid('session')->middleware('throttle:10,1,api-classes-check')->name('checks');
        Route::post('{session}/checks/{check}/answer', 'answerCheck')->whereUuid('session')->whereNumber('check')->middleware('throttle:30,1,api-classes-check-answer')->name('checks.answer');
        Route::get('{session}/report', 'report')->whereUuid('session')->name('report');
        Route::post('{session}/report/decisions', 'decide')->whereUuid('session')->middleware('throttle:60,1,api-classes-report')->name('report.decide');
        Route::post('{session}/report/send', 'sendReport')->whereUuid('session')->middleware('throttle:10,1,api-classes-report-send')->name('report.send');
    });
    // Video sessions (B6.3), behind the `video_rooms` flag.
    Route::middleware(RequireFlag::class.':video_rooms')->prefix('sessions')->name('api.sessions.')->controller(ApiSessionsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:20,1,api-sessions-schedule')->name('store');
        Route::get('{session}', 'show')->whereUuid('session')->name('show');
        Route::post('{session}/join', 'join')->whereUuid('session')->middleware('throttle:30,1,api-sessions-join')->name('join');
        Route::post('{session}/end', 'end')->whereUuid('session')->middleware('throttle:10,1,api-sessions-end')->name('end');
        Route::post('{session}/cancel', 'cancel')->whereUuid('session')->middleware('throttle:10,1,api-sessions-cancel')->name('cancel');
        Route::put('{session}/notes', 'notes')->whereUuid('session')->middleware('throttle:60,1,api-sessions-notes')->name('notes');
        // Quick actions (B6.3b); the whiteboard is drawn on the web, the phone shows its picture.
        Route::get('{session}/share-options', 'shareOptions')->whereUuid('session')->middleware('throttle:30,1,api-sessions-share')->name('share-options');
        Route::post('{session}/shares', 'share')->whereUuid('session')->middleware('throttle:20,1,api-sessions-share')->name('shares');
        // Recording only with consent (B6.3c).
        Route::post('{session}/leave', 'leave')->whereUuid('session')->middleware('throttle:30,1,api-sessions-leave')->name('leave');
        Route::post('{session}/recordings', 'record')->whereUuid('session')->middleware('throttle:10,1,api-sessions-record')->name('recordings.store');
        Route::post('{session}/recordings/{recording}/answer', 'answerRecording')->whereUuid(['session', 'recording'])->middleware('throttle:30,1,api-sessions-record-answer')->name('recordings.answer');
        Route::post('{session}/recordings/{recording}/stop', 'stopRecording')->whereUuid(['session', 'recording'])->middleware('throttle:20,1,api-sessions-record-stop')->name('recordings.stop');
        Route::delete('{session}/recordings/{recording}', 'deleteRecording')->whereUuid(['session', 'recording'])->middleware('throttle:10,1,api-sessions-record-delete')->name('recordings.destroy');
    });
    // The notification centre (B6.2): the inbox and my settings.
    Route::get('notifications', [ApiNotificationsController::class, 'index'])->name('api.notifications.index');
    Route::post('notifications/read', [ApiNotificationsController::class, 'readAll'])->middleware('throttle:60,1,api-notifications-read')->name('api.notifications.read-all');
    Route::post('notifications/{notification}/read', [ApiNotificationsController::class, 'read'])->whereUuid('notification')->middleware('throttle:120,1,api-notifications-read')->name('api.notifications.read');
    Route::get('me/notification-settings', [ApiNotificationsController::class, 'settings'])->name('api.me.notification-settings');
    Route::put('me/notification-settings', [ApiNotificationsController::class, 'update'])->middleware('throttle:30,1,api-notification-settings')->name('api.me.notification-settings.update');
    // Push to this phone (B6.2b).
    Route::post('me/push-devices', [PushDeviceController::class, 'store'])->middleware('throttle:20,1,api-push-devices')->name('api.me.push-devices.store');
    Route::post('me/email/resume', [ApiNotificationsController::class, 'resumeEmail'])->middleware('throttle:5,10,api-email-resume')->name('api.me.email.resume');
    // Texts (B6.2c).
    Route::post('me/phone', [ApiTextsController::class, 'sendCode'])->middleware('throttle:5,10,api-texts-code')->name('api.me.texts.phone');
    Route::post('me/phone/verify', [ApiTextsController::class, 'verify'])->middleware('throttle:10,10,api-texts-verify')->name('api.me.texts.verify');
    Route::put('me/texts', [ApiTextsController::class, 'update'])->middleware('throttle:20,1,api-texts-switch')->name('api.me.texts.update');
    Route::delete('me/push-devices/current', [PushDeviceController::class, 'destroy'])->middleware('throttle:20,1,api-push-devices')->name('api.me.push-devices.destroy');
    // Privacy switches and consents (A6.3, Me › Privacy).
    Route::get('me/consents', [ConsentController::class, 'index'])->name('api.me.consents');
    Route::put('me/consents/{purpose}', [ConsentController::class, 'update'])->middleware('throttle:30,1,api-consents')->name('api.me.consents.update');
    // What's new (A6.2): the latest release note for my role, shown once on Today.
    Route::get('me/whats-new', [WhatsNewController::class, 'show'])->name('api.me.whats-new');
    Route::post('me/whats-new/{release}/dismiss', [WhatsNewController::class, 'dismiss'])->whereNumber('release')->middleware('throttle:30,1,api-whats-new')->name('api.me.whats-new.dismiss');

    // Learn (A5.3b): my courses, search inside them, and a lesson to open.
    Route::middleware('can:learning.study')->prefix('learn')->name('api.learn.')->controller(LearnController::class)->group(function () {
        Route::get('courses', 'courses')->name('courses');
        Route::get('picks', 'picks')->name('picks');
        Route::get('search', 'search')->middleware('throttle:60,1,api-learn-search')->name('search');
        Route::get('lessons/{lesson}', 'lesson')->whereNumber('lesson')->name('lesson');
    });
    // The player's seat time and check-ins (A8.2).
    // Learners' own progress, not admin actions: the controller checks learning.study.
    Route::prefix('learn')->name('api.learn.')->controller(PlayerController::class)->group(function () {
        Route::post('lessons/{lesson}/heartbeat', 'heartbeat')->whereNumber('lesson')->middleware('throttle:12,1,api-learn-heartbeat')->name('heartbeat');
        Route::get('lessons/{lesson}/listen', 'listen')->whereNumber('lesson')->middleware('throttle:30,1,api-learn-listen')->name('listen');
        Route::post('lessons/{lesson}/checkins', 'checkin')->whereNumber('lesson')->middleware('throttle:30,1,api-learn-checkin')->name('checkin');
        Route::post('lessons/{lesson}/ask', 'ask')->whereNumber('lesson')->middleware('throttle:20,1,api-learn-ask')->name('ask');
    });
    // The licence journey (A10.3a): the learner's own, not admin actions (studying is checked in the controller).
    Route::prefix('licence-journey')->name('api.licence.')->controller(LicenceJourneyController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('steps/{code}', 'step')->where('code', '[a-z0-9_]+')->middleware('throttle:60,1,api-licence-step')->name('step');
        Route::put('exam', 'exam')->middleware('throttle:20,1,api-licence-exam')->name('exam');
        Route::put('kit/{item}', 'kit')->where('item', '[a-z_]+')->middleware('throttle:60,1,api-licence-kit')->name('kit');
        Route::post('results', 'result')->middleware('throttle:10,1,api-licence-result')->name('result');
    });
    // Switching to agent (A10.3c): the licence check, the switch, and a new agent's mentors.
    Route::prefix('licence-journey/licence')->name('api.licence.licence.')->controller(SwitchController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('check', 'check')->middleware('throttle:10,1,api-licence-check')->name('check');
        Route::post('switch', 'switch')->middleware('throttle:5,1,api-licence-switch')->name('switch');
    });
    Route::get('mentors', [SwitchController::class, 'mentors'])->name('api.mentors');
    Route::post('mentors/change', [SwitchController::class, 'changeMentor'])->middleware('throttle:5,1,api-mentors-change')->name('api.mentors.change');
    // The free candidate studio (B13.3): study-streak, practice-score and exam-pass posts.
    Route::prefix('candidate-studio')->name('api.candidate-studio.')->controller(CandidateStudioController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('moments/{milestone}', 'make')->whereIn('milestone', ['exam_pass', 'study_streak', 'practice_score'])->middleware('throttle:20,1,api-candidate-studio')->name('make');
        Route::post('check', 'check')->middleware('throttle:60,1,api-candidate-studio-check')->name('check');
        Route::post('posts/{post}', 'post')->whereUuid('post')->middleware('throttle:10,1,api-candidate-studio-post')->name('post');
    });

    // The compliance engine for emails and texts to contacts (B13.1).
    Route::post('compliance/check', [ComplianceController::class, 'check'])->middleware('throttle:60,1,api-compliance')->name('api.compliance.check');
    Route::post('compliance/fix', [ComplianceController::class, 'fix'])->middleware('throttle:30,1,api-compliance')->name('api.compliance.fix');

    // Feedback from agents after verified closings (A13.3b, screen 125).
    Route::prefix('feedback')->name('api.feedback.')->controller(AgentFeedbackController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:20,1,api-feedback')->name('store');
        Route::put('visibility', 'visibility')->middleware('throttle:20,1,api-feedback')->name('visibility');
        Route::put('{feedback}/response', 'respond')->whereUuid('feedback')->middleware('throttle:20,1,api-feedback')->name('respond');
        Route::post('{feedback}/report', 'report')->whereUuid('feedback')->middleware('throttle:20,1,api-feedback')->name('report');
    });

    // Role-play and the skills assessment (A14.1a, screen 7): private to the agent.
    Route::prefix('role-play')->name('api.role-play.')->controller(RolePlayController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'start')->middleware('throttle:20,1,api-role-play')->name('start');
        Route::post('assessment', 'assess')->middleware('throttle:20,1,api-role-play')->name('assess');
        Route::get('{rolePlay}', 'show')->whereUuid('rolePlay')->name('show');
        Route::post('{rolePlay}/turns', 'say')->whereUuid('rolePlay')->middleware('throttle:40,1,api-role-play-turns')->name('say');
        Route::post('{rolePlay}/finish', 'finish')->whereUuid('rolePlay')->middleware('throttle:20,1,api-role-play')->name('finish');
    });

    // Video practice with an AI review (A14.1b): the words only; the video stays on the device.
    Route::prefix('video-practice')->name('api.video-practice.')->controller(VideoPracticeController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'review')->middleware('throttle:10,1,api-video-practice')->name('review');
        Route::get('{videoPractice}', 'show')->whereUuid('videoPractice')->name('show');
    });

    // Daily goals, points and rewards (A13.3a, screens 111 and 112).
    Route::get('goals/today', [RewardsController::class, 'today'])->middleware('throttle:60,1,api-goals')->name('api.goals.today');
    Route::get('rewards', [RewardsController::class, 'index'])->name('api.rewards.index');
    Route::post('rewards/redeem', [RewardsController::class, 'redeem'])->middleware('throttle:10,1,api-rewards')->name('api.rewards.redeem');

    // Accountability pods and brokerage challenges (A13.2, screen 131).
    Route::prefix('pod')->name('api.pod.')->controller(PodController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('join', 'join')->middleware('throttle:10,1,api-pod')->name('join');
        Route::post('leave', 'leave')->middleware('throttle:10,1,api-pod')->name('leave');
        Route::post('rejoin', 'rejoin')->middleware('throttle:10,1,api-pod')->name('rejoin');
        Route::put('goal', 'goal')->middleware('throttle:30,1,api-pod')->name('goal');
        Route::put('share', 'share')->middleware('throttle:30,1,api-pod')->name('share');
    });
    Route::prefix('challenges')->name('api.challenges.')->controller(BrokerageChallengeController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('{challenge}/join', 'join')->whereUuid('challenge')->middleware('throttle:30,1,api-challenges')->name('join');
        Route::post('{challenge}/leave', 'leave')->whereUuid('challenge')->middleware('throttle:30,1,api-challenges')->name('leave');
    });
    // The mentor's workspace (A13.1b, mentor screens 22–24).
    Route::prefix('mentoring')->name('api.mentoring.')->controller(MentorWorkspaceController::class)->group(function () {
        Route::get('today', 'today')->name('today');
        Route::get('mentees', 'mentees')->name('mentees');
        Route::get('mentees/{agent}', 'mentee')->whereNumber('agent')->name('mentee');
        Route::post('mentees/{agent}/notes', 'addNote')->whereNumber('agent')->middleware('throttle:60,1,api-mentoring-notes')->name('notes.store');
        Route::delete('notes/{note}', 'removeNote')->whereUuid('note')->middleware('throttle:60,1,api-mentoring-notes')->name('notes.destroy');
        Route::post('notes/{note}/restore', 'restoreNote')->whereUuid('note')->middleware('throttle:60,1,api-mentoring-notes')->name('notes.restore');
        Route::post('mentees/{agent}/goals', 'addGoal')->whereNumber('agent')->middleware('throttle:30,1,api-mentoring-goals')->name('goals.store');
    });
    // My listings (B10.1): MLS listings through the agent's confirmed member records.
    Route::prefix('listings')->name('api.listings.')->controller(ListingsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('members', 'confirm')->middleware('throttle:20,1,api-listings-members')->name('members.confirm');
        Route::post('members/decline', 'decline')->middleware('throttle:20,1,api-listings-members')->name('members.decline');
        Route::post('members/unlink', 'unlink')->middleware('throttle:20,1,api-listings-members')->name('members.unlink');
    });
    // A post about one of my listings (B10.2), within the MLS's licence terms.
    Route::get('listings/{listing}/post', [ListingPostController::class, 'show'])->whereUuid('listing')->name('api.listings.post.show');
    Route::put('listings/{listing}/post', [ListingPostController::class, 'update'])->whereUuid('listing')->middleware('throttle:30,1,api-listing-post')->name('api.listings.post.update');
    // My goal (A11.1a): Launch, Grow, Lead or Own; flags; suggested switches.
    Route::prefix('agent/mode')->name('api.agent.mode.')->controller(ModeController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'goal')->middleware('throttle:30,1,api-agent-mode')->name('goal');
        Route::put('flags', 'flags')->middleware('throttle:30,1,api-agent-mode')->name('flags');
        Route::post('snooze', 'snooze')->middleware('throttle:10,1,api-agent-mode')->name('snooze');
    });
    // Today, the 90-day plan and the weekly scorecard (A11.1b).
    Route::prefix('agent')->name('api.agent.')->controller(TodayController::class)->group(function () {
        Route::get('today', 'today')->name('today');
        Route::get('plan', 'plan')->name('plan');
        Route::put('plan/tasks/{code}', 'tick')->where('code', '[a-z_]+')->middleware('throttle:60,1,api-agent-plan')->name('plan.tick');
        Route::post('plan/promise', 'promise')->middleware('throttle:10,1,api-agent-plan')->name('plan.promise');
        Route::get('scorecard', 'scorecard')->name('scorecard');
    });
    // The morning brief (A11.1c, screen 184).
    Route::prefix('agent/brief')->name('api.agent.brief.')->controller(BriefController::class)->group(function () {
        Route::get('/', 'show')->middleware('throttle:30,1,api-agent-brief')->name('show');
        Route::get('settings', 'settings')->name('settings');
        Route::put('settings', 'update')->middleware('throttle:20,1,api-agent-brief')->name('update');
    });
    // The agent's AI assistant (A12.3, agent screens 59 and 60).
    Route::prefix('assistant')->name('api.assistant.')->controller(AssistantController::class)->group(function () {
        Route::get('/', 'home')->name('home');
        Route::post('messages', 'ask')->middleware('throttle:30,1,api-assistant-ask')->name('ask');
        Route::get('chats/{chat}', 'chat')->whereUuid('chat')->name('chat');
        Route::put('permission', 'permission')->middleware('throttle:10,1,api-assistant-permission')->name('permission');
    });
    // Contract review (A12.2, agent screens 63–66).
    Route::prefix('contracts')->name('api.contracts.')->controller(ContractReviewController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:10,1,api-contracts-review')->name('store');
        Route::get('{review}', 'show')->whereUuid('review')->name('show');
        Route::post('{review}/deadlines', 'deadlines')->whereUuid('review')->middleware('throttle:20,1,api-contracts-actions')->name('deadlines');
        Route::post('{review}/broker', 'broker')->whereUuid('review')->middleware('throttle:20,1,api-contracts-actions')->name('broker');
        Route::post('{review}/questions', 'ask')->whereUuid('review')->middleware('throttle:30,1,api-contracts-ask')->name('questions');
    });
    // The virtual broker (A12.1, agent screens 61 and 62).
    Route::prefix('virtual-broker')->name('api.virtual-broker.')->controller(VirtualBrokerController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('questions', 'store')->middleware('throttle:20,1,api-virtual-broker-ask')->name('questions.store');
        Route::get('questions/{question}', 'show')->whereUuid('question')->name('questions.show');
        Route::post('questions/{question}/escalate', 'escalate')->whereUuid('question')->middleware('throttle:20,1,api-virtual-broker-escalate')->name('questions.escalate');
    });
    // The content studio's maker (B12.1, agent screens 165 and 166).
    Route::prefix('studio')->name('api.studio.')->controller(StudioController::class)->group(function () {
        Route::get('/', 'home')->name('home');
        Route::post('generations', 'make')->middleware('throttle:10,1,api-studio-make')->name('make');
        Route::get('generations/{generation}', 'show')->whereUuid('generation')->name('show');
        Route::post('generations/{generation}/captions', 'retone')->whereUuid('generation')->middleware('throttle:30,1,api-studio-retone')->name('retone');
    });
    // Studio videos (B12.2, agent screens 166 and 168).
    Route::prefix('studio/videos')->name('api.studio.videos.')->controller(VideoController::class)->group(function () {
        Route::post('/', 'store')->middleware('throttle:6,1,api-studio-video')->name('store');
        Route::get('{video}', 'show')->whereUuid('video')->name('show');
        Route::put('{video}', 'update')->whereUuid('video')->middleware('throttle:30,1,api-studio-video-edit')->name('update');
        Route::post('{video}/hooks', 'hooks')->whereUuid('video')->middleware('throttle:20,1,api-studio-video-hooks')->name('hooks');
    });
    // Social posting (B11): accounts, posts, checks, schedule, insights.
    Route::prefix('social')->name('api.social.')->controller(SocialController::class)->group(function () {
        Route::get('accounts', 'accounts')->name('accounts');
        Route::post('accounts/{connection}/refresh', 'refresh')->whereNumber('connection')->middleware('throttle:10,1,api-social-refresh')->name('accounts.refresh');
        Route::get('posts', 'index')->name('posts.index');
        Route::post('posts/check', 'check')->middleware('throttle:60,1,api-social-check')->name('posts.check');
        Route::post('posts/fix', 'fix')->middleware('throttle:60,1,api-social-check')->name('posts.fix');
        Route::post('posts', 'store')->middleware('throttle:30,1,api-social-posts')->name('posts.store');
        Route::get('posts/{post}', 'show')->whereUuid('post')->name('posts.show');
        Route::put('posts/{post}', 'update')->whereUuid('post')->middleware('throttle:30,1,api-social-posts')->name('posts.update');
        Route::delete('posts/{post}', 'destroy')->whereUuid('post')->middleware('throttle:30,1,api-social-posts')->name('posts.destroy');
        Route::post('posts/{post}/restore', 'restore')->whereUuid('post')->middleware('throttle:30,1,api-social-posts')->name('posts.restore');
        Route::post('posts/{post}/repost', 'repost')->whereUuid('post')->middleware('throttle:30,1,api-social-posts')->name('posts.repost');
        Route::post('media', 'media')->middleware('throttle:20,1,api-social-media')->name('media');
    });
    // The content calendar (B12.3): a week or month of posts; move and reuse.
    Route::prefix('social')->name('api.social.')->controller(ContentCalendarController::class)->group(function () {
        Route::get('calendar', 'index')->name('calendar');
        Route::post('posts/{post}/move', 'move')->whereUuid('post')->middleware('throttle:60,1,api-social-calendar')->name('posts.move');
        Route::post('posts/{post}/reuse', 'reuse')->whereUuid('post')->middleware('throttle:30,1,api-social-calendar')->name('posts.reuse');
    });
    // Celebration moments, and the profile photo and brand kit (B12.3, screens 163 and 162).
    Route::get('studio/celebrations', [CelebrationController::class, 'index'])->name('api.studio.celebrations.index');
    Route::get('studio/celebrations/{celebration}', [CelebrationController::class, 'show'])->whereUuid('celebration')->name('api.studio.celebrations.show');
    Route::get('me/brand', [BrandKitController::class, 'show'])->name('api.me.brand');
    Route::post('me/brand/photo', [BrandKitController::class, 'photo'])->middleware('throttle:10,1,api-me-brand-photo')->name('api.me.brand.photo');
    Route::delete('me/brand/photo', [BrandKitController::class, 'removePhoto'])->middleware('throttle:10,1,api-me-brand-photo')->name('api.me.brand.photo.destroy');
    // The CE wallet and renewal checklist (A11.2).
    Route::get('me/ce', [CeWalletController::class, 'index'])->name('api.me.ce.index');
    Route::get('me/ce/completions/{completion}', [CeWalletController::class, 'certificate'])->whereNumber('completion')->name('api.me.ce.certificate');
    Route::put('me/licences/{licence}/renewal', [CeWalletController::class, 'renewal'])->whereNumber('licence')->middleware('throttle:20,1,api-ce-renewal')->name('api.me.licences.renewal');
    // Certificates for CE taken elsewhere (B10.3b): read by OCR, checked, saved.
    Route::post('me/certificates/read', [CertificateController::class, 'read'])->middleware('throttle:10,1,api-certificates-read')->name('api.me.certificates.read');
    Route::post('me/certificates', [CertificateController::class, 'store'])->middleware('throttle:20,1,api-certificates-store')->name('api.me.certificates.store');
    // A provider's professional licences (B10.3): TREC inspector, TDI, NMLS.
    Route::get('provider/licences', [ProviderLicenceController::class, 'index'])->name('api.provider.licences.index');
    Route::post('provider/licences', [ProviderLicenceController::class, 'store'])->middleware('throttle:10,1,api-provider-licences')->name('api.provider.licences.store');
    // Joining as a provider (B15.1): categories from the admin's settings, requests, profile fields.
    Route::get('provider/categories', [JoiningController::class, 'categories'])->name('api.provider.categories');
    Route::post('provider/categories/requests', [JoiningController::class, 'request'])->middleware('throttle:5,1,api-provider-category-request')->name('api.provider.categories.request');
    Route::get('provider/profile', [JoiningController::class, 'show'])->name('api.provider.profile');
    Route::put('provider/profile/category', [JoiningController::class, 'choose'])->middleware('throttle:30,1,api-provider-profile')->name('api.provider.profile.category');
    Route::put('provider/profile/fields', [JoiningController::class, 'fields'])->middleware('throttle:30,1,api-provider-profile')->name('api.provider.profile.fields');
    // Joining as a provider (B15.2): the steps, business details, areas, plan and network rules.
    Route::get('provider/join', [ProviderOnboardingController::class, 'show'])->name('api.provider.join');
    Route::post('provider/join/welcome', [ProviderOnboardingController::class, 'welcome'])->middleware('throttle:30,1,api-provider-join')->name('api.provider.join.welcome');
    Route::post('provider/join/business', [ProviderOnboardingController::class, 'business'])->middleware('throttle:10,1,api-provider-business')->name('api.provider.join.business');
    Route::post('provider/join/areas', [ProviderOnboardingController::class, 'addArea'])->middleware('throttle:30,1,api-provider-join')->name('api.provider.join.areas.store');
    Route::delete('provider/join/areas/{area}', [ProviderOnboardingController::class, 'removeArea'])->whereNumber('area')->middleware('throttle:30,1,api-provider-join')->name('api.provider.join.areas.destroy');
    Route::post('provider/join/plan', [ProviderOnboardingController::class, 'plan'])->middleware('throttle:10,1,api-provider-plan')->name('api.provider.join.plan');
    Route::post('provider/join/rules', [ProviderOnboardingController::class, 'rules'])->middleware('throttle:10,1,api-provider-join')->name('api.provider.join.rules');
    // The provider profile (B15.3): the builder, and verified providers as agents see them.
    Route::get('provider/profile/builder', [ProviderProfileController::class, 'show'])->name('api.provider.profile.builder');
    Route::put('provider/profile/builder', [ProviderProfileController::class, 'update'])->middleware('throttle:20,1,api-provider-profile-save')->name('api.provider.profile.builder.update');
    Route::post('provider/profile/bio', [ProviderProfileController::class, 'draft'])->middleware('throttle:10,1,api-provider-bio')->name('api.provider.profile.bio');
    Route::post('provider/profile/photo', [ProviderProfileController::class, 'photo'])->middleware('throttle:10,1,api-provider-photo')->name('api.provider.profile.photo');
    // Agents in my areas and requests to connect (B16.1), limited per plan each month.
    Route::get('provider/agents', [AgentsInAreaController::class, 'index'])->middleware('throttle:60,1,api-provider-agents')->name('api.provider.agents');
    Route::get('provider/requests', [AgentsInAreaController::class, 'requests'])->name('api.provider.requests');
    // Reviews of my profile (B18.1a): Report one for REOS to decide.
    Route::get('provider/reviews', [ProviderReviewsController::class, 'index'])->name('api.provider.reviews');
    Route::get('provider/results', [ProviderResultsController::class, 'index'])->name('api.provider.results');
    Route::post('provider/reviews/{review}/report', [ProviderReviewsController::class, 'report'])->whereUuid('review')->middleware('throttle:10,1,api-provider-review-report')->name('api.provider.reviews.report');
    Route::delete('provider/reviews/{review}/report', [ProviderReviewsController::class, 'unreport'])->whereUuid('review')->middleware('throttle:10,1,api-provider-review-report')->name('api.provider.reviews.unreport');
    Route::post('provider/requests', [AgentsInAreaController::class, 'send'])->middleware('throttle:20,1,api-provider-requests')->name('api.provider.requests.store');
    Route::post('provider/requests/{providerRequest}/withdraw', [AgentsInAreaController::class, 'withdraw'])->whereUuid('providerRequest')->middleware('throttle:20,1,api-provider-requests')->name('api.provider.requests.withdraw');
    // The private network (B16.2): the agent's answer, connections with mutual contact sharing, block, and opt-outs.
    Route::get('me/provider-requests', [ProviderNetworkController::class, 'mine'])->name('api.provider-network.mine');
    Route::post('me/provider-requests/{providerRequest}/accept', [ProviderNetworkController::class, 'accept'])->whereUuid('providerRequest')->middleware('throttle:30,1,api-provider-network')->name('api.provider-network.accept');
    Route::post('me/provider-requests/{providerRequest}/decline', [ProviderNetworkController::class, 'decline'])->whereUuid('providerRequest')->middleware('throttle:30,1,api-provider-network')->name('api.provider-network.decline');
    Route::put('me/provider-preferences', [ProviderNetworkController::class, 'preferences'])->middleware('throttle:30,1,api-provider-network')->name('api.provider-network.preferences');
    Route::get('provider/connections', [ProviderNetworkController::class, 'connections'])->name('api.provider-network.connections');
    Route::get('provider-connections/{providerRequest}', [ProviderNetworkController::class, 'show'])->whereUuid('providerRequest')->name('api.provider-network.show');
    Route::put('provider-connections/{providerRequest}/share', [ProviderNetworkController::class, 'share'])->whereUuid('providerRequest')->middleware('throttle:30,1,api-provider-network')->name('api.provider-network.share');
    Route::post('provider-connections/{providerRequest}/block', [ProviderNetworkController::class, 'block'])->whereUuid('providerRequest')->middleware('throttle:30,1,api-provider-network')->name('api.provider-network.block');
    // Providers near you (B16.3): near first, reviews, and Request to connect in two taps.
    Route::get('providers/near', [AgentDirectoryController::class, 'near'])->middleware('throttle:60,1,api-providers')->name('api.providers.near');
    Route::get('providers/{profile}/network', [AgentDirectoryController::class, 'network'])->whereNumber('profile')->middleware('throttle:120,1,api-providers')->name('api.providers.network');
    Route::post('providers/{profile}/connect', [AgentDirectoryController::class, 'connect'])->whereNumber('profile')->middleware('throttle:20,1,api-providers-connect')->name('api.providers.connect');
    Route::post('providers/{profile}/reviews', [AgentDirectoryController::class, 'review'])->whereNumber('profile')->middleware('throttle:10,1,api-providers-review')->name('api.providers.review');
    Route::get('providers', [ProvidersController::class, 'index'])->middleware('throttle:60,1,api-providers')->name('api.providers.index');
    Route::get('providers/{profile}', [ProvidersController::class, 'show'])->whereNumber('profile')->middleware('throttle:120,1,api-providers')->name('api.providers.show');
    // CMAs for my listings and my public page (B10.2b).
    Route::get('listings/{listing}/cma', [CmaController::class, 'show'])->whereUuid('listing')->middleware('throttle:30,1,api-listing-cma')->name('api.listings.cma');
    Route::get('listings/page', [CmaController::class, 'page'])->name('api.listings.page');
    Route::put('listings/page', [CmaController::class, 'updatePage'])->middleware('throttle:20,1,api-listing-page')->name('api.listings.page.update');
    // After the exam (A10.3b): share the news, passes and congrats, and broker offers.
    Route::prefix('licence-journey')->name('api.licence.')->controller(PassesAndOffersController::class)->group(function () {
        Route::post('news', 'share')->middleware('throttle:5,1,api-licence-news')->name('news');
        Route::post('news/skip', 'skip')->middleware('throttle:10,1,api-licence-news')->name('news.skip');
        Route::get('passes', 'passes')->name('passes');
        Route::post('passes/{pass}/congrats', 'congrats')->whereNumber('pass')->middleware('throttle:20,1,api-licence-congrats')->name('passes.congrats');
        Route::get('offers', 'offers')->name('offers');
        Route::put('offers/opt-in', 'optIn')->middleware('throttle:20,1,api-licence-offers')->name('offers.opt-in');
        Route::post('offers/{offer}/accept', 'accept')->whereUuid('offer')->middleware('throttle:20,1,api-licence-offers')->name('offers.accept');
        Route::post('offers/{offer}/decline', 'decline')->whereUuid('offer')->middleware('throttle:20,1,api-licence-offers')->name('offers.decline');
    });
    // Candidate practice and the study plan (A8.3): the learner's own, not admin actions.
    Route::controller(PracticeController::class)->name('api.practice.')->group(function () {
        Route::get('me/study', 'today')->name('today');
        Route::get('practice/tests', 'index')->name('index');
        Route::post('practice/tests', 'store')->middleware('throttle:30,1,api-practice-start')->name('store');
        Route::get('practice/attempts/{attempt}', 'show')->whereNumber('attempt')->name('show');
        Route::put('practice/attempts/{attempt}/answers/{question}', 'answer')->whereNumber(['attempt', 'question'])->middleware('throttle:240,1,api-practice-answer')->name('answer');
        Route::post('practice/attempts/{attempt}/submit', 'submit')->whereNumber('attempt')->middleware('throttle:30,1,api-practice-submit')->name('submit');
        Route::get('practice/attempts/{attempt}/results', 'results')->whereNumber('attempt')->name('results');
        Route::post('practice/attempts/{attempt}/pause', 'pause')->whereNumber('attempt')->middleware('throttle:60,1,api-practice-pause')->name('pause');
        Route::post('practice/attempts/{attempt}/finish', 'finish')->whereNumber('attempt')->middleware('throttle:30,1,api-practice-finish')->name('finish');
        Route::get('practice/attempts/{attempt}/similar/{question}', 'similar')->whereNumber(['attempt', 'question'])->middleware('throttle:60,1,api-practice-similar')->name('similar');
        Route::get('practice/attempts/{attempt}/why/{question}', 'why')->whereNumber(['attempt', 'question'])->middleware('throttle:60,1,api-practice-why')->name('why');
    });
    // Readiness map and What you're good at (A9.2).
    Route::get('practice/readiness', [ReadinessController::class, 'show'])->name('api.practice.readiness');
    // The practice hub's ranking, the smart drill's Hint, and Fix a weak topic (A9.2b).
    Route::get('practice/hub', [CoachController::class, 'hub'])->name('api.practice.hub');
    Route::post('practice/attempts/{attempt}/questions/{question}/hint', [CoachController::class, 'hint'])->whereNumber(['attempt', 'question'])->middleware('throttle:120,1,api-practice-hint')->name('api.practice.hint');
    Route::post('practice/topic-plans', [TopicPlanController::class, 'store'])->middleware('throttle:30,1,api-practice-plans')->name('api.practice.plans.store');
    Route::get('practice/topic-plans/{plan}', [TopicPlanController::class, 'show'])->whereNumber('plan')->name('api.practice.plans.show');
    Route::post('practice/topic-plans/{plan}/continue', [TopicPlanController::class, 'continue'])->whereNumber('plan')->middleware('throttle:60,1,api-practice-plans')->name('api.practice.plans.continue');
    // Math lab (A9.2c).
    Route::get('practice/math', [MathLabController::class, 'index'])->name('api.practice.math.index');
    Route::post('practice/math/problems', [MathLabController::class, 'store'])->middleware('throttle:120,1,api-practice-math')->name('api.practice.math.store');
    Route::post('practice/math/check', [MathLabController::class, 'check'])->middleware('throttle:240,1,api-practice-math')->name('api.practice.math.check');
    // Challenges (A9.3b).
    Route::get('practice/challenges', [ChallengeController::class, 'index'])->name('api.practice.challenges.index');
    Route::post('practice/challenges', [ChallengeController::class, 'store'])->middleware('throttle:20,1,api-practice-challenges')->name('api.practice.challenges.store');
    Route::get('practice/challenges/{challenge}', [ChallengeController::class, 'show'])->whereUuid('challenge')->name('api.practice.challenges.show');
    Route::post('practice/challenges/{challenge}/accept', [ChallengeController::class, 'accept'])->whereUuid('challenge')->middleware('throttle:30,1,api-practice-challenges')->name('api.practice.challenges.accept');
    // Study groups (A9.3c).
    Route::get('practice/groups', [StudyGroupController::class, 'index'])->name('api.practice.groups.index');
    Route::put('practice/groups/opt-in', [StudyGroupController::class, 'optIn'])->middleware('throttle:20,1,api-practice-groups')->name('api.practice.groups.opt-in');
    Route::post('practice/groups', [StudyGroupController::class, 'store'])->middleware('throttle:10,1,api-practice-groups')->name('api.practice.groups.store');
    Route::get('practice/groups/{group}', [StudyGroupController::class, 'show'])->whereUuid('group')->name('api.practice.groups.show');
    Route::post('practice/groups/{group}/join', [StudyGroupController::class, 'join'])->whereUuid('group')->middleware('throttle:20,1,api-practice-groups')->name('api.practice.groups.join');
    Route::post('practice/groups/{group}/leave', [StudyGroupController::class, 'leave'])->whereUuid('group')->middleware('throttle:20,1,api-practice-groups')->name('api.practice.groups.leave');
    Route::post('practice/groups/{group}/challenge', [StudyGroupController::class, 'challenge'])->whereUuid('group')->middleware('throttle:20,1,api-practice-challenges')->name('api.practice.groups.challenge');
    // The weekly progress report and sharing it (A9.2e).
    Route::get('practice/reports/weekly', [ReportController::class, 'show'])->name('api.practice.reports.show');
    Route::post('practice/reports/weekly/share', [ReportController::class, 'share'])->middleware('throttle:20,1,api-practice-reports')->name('api.practice.reports.share');
    // Ask, the study mate (A10.1): conversations, answers from the person's courses first.
    Route::get('ask/threads', [AskController::class, 'index'])->name('api.ask.index');
    Route::get('ask/threads/{thread}', [AskController::class, 'show'])->whereUuid('thread')->name('api.ask.show');
    Route::post('ask', [AskController::class, 'store'])->middleware('throttle:20,1,api-ask')->name('api.ask.store');
    Route::get('ask/package', [AskController::class, 'package'])->name('api.ask.package');
    Route::post('ask/threads/{thread}/instructor', [AskController::class, 'instructor'])->whereUuid('thread')->middleware('throttle:10,1,api-ask-instructor')->name('api.ask.instructor');
    // Student questions for a course's instructors (A10.1b): scoped to the courses they teach.
    Route::get('instructor/questions', [InstructorQuestionController::class, 'index'])->name('api.instructor.questions.index');
    Route::get('instructor/questions/{question}', [InstructorQuestionController::class, 'show'])->whereUuid('question')->name('api.instructor.questions.show');
    Route::post('instructor/questions/{question}/answer', [InstructorQuestionController::class, 'answer'])->whereUuid('question')->middleware('throttle:60,1,api-instructor-answer')->name('api.instructor.questions.answer');
    // Teaching (A18.3): the instructor's students, insights and nudges; reviews with replies for instructors and mentors.
    Route::get('teaching/students', [TeachingController::class, 'students'])->name('api.teaching.students');
    Route::get('teaching/insights', [TeachingController::class, 'insights'])->name('api.teaching.insights');
    Route::post('teaching/nudges', [TeachingController::class, 'nudge'])->middleware('throttle:20,1,api-teaching-nudge')->name('api.teaching.nudge');
    Route::get('teaching/reviews', [TeachingController::class, 'reviews'])->name('api.teaching.reviews');
    Route::put('teaching/reviews/{booking}/reply', [TeachingController::class, 'reply'])->whereUuid('booking')->middleware('throttle:30,1,api-teaching-reply')->name('api.teaching.reply');
    // Flashcards and the speed round (A9.2d).
    Route::get('practice/flashcards', [FlashcardController::class, 'index'])->name('api.practice.flashcards.index');
    Route::post('practice/flashcards', [FlashcardController::class, 'store'])->middleware('throttle:60,1,api-practice-flashcards')->name('api.practice.flashcards.store');
    Route::post('practice/flashcards/reviews', [FlashcardController::class, 'reviews'])->middleware('throttle:120,1,api-practice-flashcards')->name('api.practice.flashcards.reviews');
    Route::post('practice/speed', [SpeedRoundController::class, 'store'])->middleware('throttle:30,1,api-practice-speed')->name('api.practice.speed.store');
    Route::post('practice/speed/{round}/finish', [SpeedRoundController::class, 'finish'])->whereNumber('round')->middleware('throttle:30,1,api-practice-speed')->name('api.practice.speed.finish');
    // Lessons saved on the phone (A8.2b): the learner's own downloads, not admin actions.
    Route::prefix('learn')->name('api.learn.downloads.')->controller(OfflineController::class)->group(function () {
        Route::get('downloads', 'index')->name('index');
        Route::post('lessons/{lesson}/downloads', 'store')->whereNumber('lesson')->middleware('throttle:20,1,api-learn-download')->name('store');
        Route::post('downloads/{grant}/renew', 'renew')->whereNumber('grant')->middleware('throttle:60,1,api-learn-download-renew')->name('renew');
        Route::delete('downloads/{grant}', 'destroy')->whereNumber('grant')->middleware('throttle:60,1,api-learn-download-remove')->name('destroy');
        Route::post('downloads/{grant}/seat-time', 'seatTime')->whereNumber('grant')->middleware('throttle:30,1,api-learn-offline-seat')->name('seat-time');
    });
    Route::put('me/states/current', [CurrentStateController::class, 'update'])->middleware('throttle:30,1,api-me-states')->name('api.me.states.update');

    // The Connections library (B3.2, ADR 0014).
    Route::get('catalogue', [CatalogueController::class, 'index'])->name('api.catalogue.index');
    // Paused tools for the apps (B18.2): a 30-second cache, and a silent push on change.
    Route::get('integrations/live', LiveStatusController::class)->middleware('throttle:120,1,api-integrations-live')->name('api.integrations.live');
    Route::post('catalogue/{tool}/interest', [CatalogueController::class, 'interest'])->where('tool', '[a-z0-9-]+')->middleware('throttle:30,1,api-catalogue-interest')->name('api.catalogue.interest');
    Route::delete('catalogue/{tool}/interest', [CatalogueController::class, 'forget'])->where('tool', '[a-z0-9-]+')->middleware('throttle:30,1,api-catalogue-forget')->name('api.catalogue.forget');
    Route::post('tool-requests', [CatalogueController::class, 'request'])->middleware('throttle:10,60,api-tool-requests-store')->name('api.tool-requests.store');

    // Connections (B3.1, ADR 0013).
    // Report a question (A8.1).
    Route::post('questions/{question}/report', [QuestionReportController::class, 'store'])->whereNumber('question')->middleware('throttle:20,1,api-question-report')->name('api.questions.report');
    // Deals (B9.1, ADR 0037): the agent's own.
    // Communities (B17.2): posts, resources and expert sessions; invites by link and QR; results.
    Route::get('communities', [CommunityController::class, 'mine'])->name('api.communities.index');
    Route::get('community', [CommunityController::class, 'own'])->name('api.community.show');
    Route::put('community', [CommunityController::class, 'update'])->middleware('throttle:20,1,api-community')->name('api.community.update');
    Route::post('community/code', [CommunityController::class, 'newCode'])->middleware('throttle:10,1,api-community')->name('api.community.code');
    Route::get('community/results', [CommunityController::class, 'results'])->name('api.community.results');
    Route::post('community/resources', [CommunityController::class, 'addResource'])->middleware('throttle:30,1,api-community')->name('api.community.resources.store');
    Route::delete('community/resources/{resource}', [CommunityController::class, 'removeResource'])->whereUuid('resource')->middleware('throttle:30,1,api-community')->name('api.community.resources.destroy');
    Route::post('community/sessions', [CommunityController::class, 'schedule'])->middleware('throttle:20,1,api-community')->name('api.community.sessions.store');
    Route::delete('community/sessions/{session}', [CommunityController::class, 'cancelSession'])->whereUuid('session')->middleware('throttle:20,1,api-community')->name('api.community.sessions.destroy');
    Route::get('community/sessions/{session}/roster', [CommunityController::class, 'roster'])->whereUuid('session')->name('api.community.sessions.roster');
    Route::put('community/sessions/{session}/attendance', [CommunityController::class, 'attendance'])->whereUuid('session')->middleware('throttle:30,1,api-community')->name('api.community.sessions.attendance');
    Route::get('communities/join/{code}', [CommunityController::class, 'preview'])->where('code', '[a-z0-9]{6,24}')->name('api.communities.preview');
    Route::post('communities/join/{code}', [CommunityController::class, 'join'])->where('code', '[a-z0-9]{6,24}')->middleware('throttle:10,1,api-community-join')->name('api.communities.join.store');
    Route::get('communities/{community}', [CommunityController::class, 'show'])->whereUuid('community')->name('api.communities.show');
    Route::delete('communities/{community}/membership', [CommunityController::class, 'leave'])->whereUuid('community')->middleware('throttle:20,1,api-community-join')->name('api.communities.leave');
    Route::put('communities/{community}/leaderboard', [CommunityController::class, 'leaderboard'])->whereUuid('community')->middleware('throttle:20,1,api-community-join')->name('api.communities.leaderboard');
    Route::post('communities/{community}/posts', [CommunityController::class, 'post'])->whereUuid('community')->middleware('throttle:20,1,api-community-posts')->name('api.communities.posts.store');
    Route::delete('community-posts/{post}', [CommunityController::class, 'removePost'])->whereUuid('post')->middleware('throttle:30,1,api-community-posts')->name('api.community-posts.destroy');
    Route::put('community-posts/{post}/pin', [CommunityController::class, 'pin'])->whereUuid('post')->middleware('throttle:30,1,api-community-posts')->name('api.community-posts.pin');
    Route::post('community-sessions/{session}/rsvp', [CommunityController::class, 'rsvp'])->whereUuid('session')->middleware('throttle:30,1,api-community-rsvp')->name('api.community-sessions.rsvp');
    Route::delete('community-sessions/{session}/rsvp', [CommunityController::class, 'cancelRsvp'])->whereUuid('session')->middleware('throttle:30,1,api-community-rsvp')->name('api.community-sessions.rsvp.destroy');
    // Coordinators (B17.1): the agent shares a deal by part; the coordinator's files until closing.
    Route::get('deals/{deal}/coordinators', [CoordinatorController::class, 'forDeal'])->whereUuid('deal')->name('api.deals.coordinators.index');
    Route::post('deals/{deal}/coordinators', [CoordinatorController::class, 'share'])->whereUuid('deal')->middleware('throttle:20,1,api-coordinators')->name('api.deals.coordinators.store');
    Route::post('deals/{deal}/coordinators/email', [CoordinatorController::class, 'shareByEmail'])->whereUuid('deal')->middleware('throttle:10,1,api-coordinators-email')->name('api.deals.coordinators.email');
    Route::put('deal-shares/{share}', [CoordinatorController::class, 'switches'])->whereUuid('share')->middleware('throttle:30,1,api-coordinators')->name('api.deal-shares.update');
    Route::delete('deal-shares/{share}', [CoordinatorController::class, 'remove'])->whereUuid('share')->middleware('throttle:30,1,api-coordinators')->name('api.deal-shares.destroy');
    Route::get('coordinator/files', [CoordinatorController::class, 'board'])->name('api.coordinator.files.index');
    Route::get('coordinator/files/{share}', [CoordinatorController::class, 'file'])->whereUuid('share')->name('api.coordinator.files.show');
    Route::put('coordinator/files/{share}/checklist', [CoordinatorController::class, 'tick'])->whereUuid('share')->middleware('throttle:60,1,api-coordinator-files')->name('api.coordinator.files.tick');
    Route::post('coordinator/files/{share}/messages', [CoordinatorController::class, 'message'])->whereUuid('share')->middleware('throttle:20,1,api-coordinator-files')->name('api.coordinator.files.message');
    Route::get('deals', [DealController::class, 'index'])->name('api.deals.index');
    Route::get('deals/pipeline', [DealController::class, 'pipeline'])->name('api.deals.pipeline');
    Route::get('deals/alerts', [DealController::class, 'alerts'])->name('api.deals.alerts');
    Route::get('deals/transactions', [DealController::class, 'transactions'])->name('api.deals.transactions');
    Route::post('deals', [DealController::class, 'store'])->middleware('throttle:30,1,api-deals')->name('api.deals.store');
    Route::get('deals/{deal}', [DealController::class, 'show'])->whereUuid('deal')->name('api.deals.show');
    // Open house sign-in (B14.3a): visitors land in the agent's CRM; kiosk sign-ins sync once each.
    Route::get('open-houses', [OpenHouseController::class, 'index'])->name('api.open-houses.index');
    Route::post('open-houses', [OpenHouseController::class, 'store'])->middleware('throttle:20,1,api-open-houses')->name('api.open-houses.store');
    Route::get('open-houses/{openHouse}/visits', [OpenHouseController::class, 'visits'])->whereUuid('openHouse')->name('api.open-houses.visits');
    Route::post('open-houses/{openHouse}/end', [OpenHouseController::class, 'end'])->whereUuid('openHouse')->middleware('throttle:20,1,api-open-houses-end')->name('api.open-houses.end');
    Route::post('open-houses/{openHouse}/visits', [OpenHouseController::class, 'sync'])->whereUuid('openHouse')->middleware('throttle:30,1,api-open-houses-sync')->name('api.open-houses.sync');
    // The brokerage's setup checklist (A15.1a).
    Route::get('organisation/setup', BrokerageSetupController::class)->name('api.brokerage.setup');
    // Bring in your agents, and seats and who pays (A15.1b).
    Route::get('organisation/roster', [RosterController::class, 'index'])->name('api.brokerage.roster');
    Route::post('organisation/roster/contacts', [RosterController::class, 'contacts'])->middleware('throttle:10,1,api-roster-contacts')->name('api.brokerage.roster.contacts');
    Route::post('organisation/roster/invite', [RosterController::class, 'invite'])->middleware('throttle:5,1,api-roster-invite')->name('api.brokerage.roster.invite');
    Route::get('organisation/seats', [SeatsController::class, 'show'])->name('api.brokerage.seats');
    Route::put('organisation/seats', [SeatsController::class, 'update'])->middleware('throttle:20,1,api-seats')->name('api.brokerage.seats.update');
    // People and permissions, and brokerage rules checked against TREC (A15.2).
    Route::get('organisation/staff', [StaffController::class, 'index'])->name('api.brokerage.staff');
    Route::put('organisation/staff/{member}', [StaffController::class, 'update'])->whereNumber('member')->middleware('throttle:30,1,api-staff')->name('api.brokerage.staff.update');
    // Agent oversight (A16.1): agents needing help, deals at risk, an agent's profile with privacy rules.
    // Teams (A17.3): lead routing with claim timers and fallback, and split sheets.
    Route::prefix('team')->name('api.team.')->controller(TeamController::class)->group(function () {
        Route::get('routing', 'routing')->name('routing');
        Route::put('routing', 'rules')->middleware('throttle:20,1,api-team-routing')->name('routing.rules');
        Route::put('routing/members/{agent}', 'member')->whereNumber('agent')->middleware('throttle:60,1,api-team-routing')->name('routing.member');
        Route::post('leads', 'lead')->middleware('throttle:60,1,api-team-leads')->name('leads.store');
        Route::post('leads/{offer}/claim', 'claim')->whereUuid('offer')->middleware('throttle:60,1,api-team-claim')->name('leads.claim');
        Route::get('mine', 'mine')->name('mine');
        Route::get('splits', 'splits')->name('splits');
        Route::put('agreement', 'agreement')->middleware('throttle:20,1,api-team-agreement')->name('agreement');
        Route::post('splits', 'sendSplit')->middleware('throttle:30,1,api-team-splits')->name('splits.store');
        Route::post('splits/{sheet}/cancel', 'cancelSplit')->whereUuid('sheet')->middleware('throttle:30,1,api-team-splits')->name('splits.cancel');
        Route::post('splits/{sheet}/resend', 'resendSplit')->whereUuid('sheet')->middleware('throttle:10,1,api-team-splits-resend')->name('splits.resend');
        Route::post('splits/{sheet}/sign', 'sign')->whereUuid('sheet')->middleware('throttle:30,1,api-team-splits')->name('splits.sign');
        Route::post('splits/{sheet}/question', 'question')->whereUuid('sheet')->middleware('throttle:10,1,api-team-splits')->name('splits.question');
    });
    // Association members (A18.1a): sync, CSV import, member CE and nudges.
    Route::get('association/members', [MembersController::class, 'index'])->name('api.association.members.index');
    Route::post('association/members/sync', [MembersController::class, 'sync'])->middleware('throttle:6,1,api-association-sync')->name('api.association.members.sync');
    Route::post('association/members/import/preview', [MembersController::class, 'preview'])->middleware('throttle:12,1,api-association-preview')->name('api.association.members.import.preview');
    Route::post('association/members/import', [MembersController::class, 'import'])->middleware('throttle:6,1,api-association-sync')->name('api.association.members.import');
    Route::get('association/member-ce', [MembersController::class, 'ce'])->name('api.association.member-ce.index');
    Route::post('association/member-ce/nudge', [MembersController::class, 'nudge'])->middleware('throttle:10,1,api-association-nudge')->name('api.association.member-ce.nudge');
    // Association events with CE, programs, sponsorships and reports (A18.1b); a member's own associations.
    Route::get('association/events', [AssociationActivitiesController::class, 'events'])->name('api.association.events.index');
    Route::post('association/events', [AssociationActivitiesController::class, 'schedule'])->middleware('throttle:20,1,api-association')->name('api.association.events.store');
    Route::delete('association/events/{event}', [AssociationActivitiesController::class, 'cancel'])->whereUuid('event')->middleware('throttle:20,1,api-association')->name('api.association.events.destroy');
    Route::get('association/events/{event}/roster', [AssociationActivitiesController::class, 'roster'])->whereUuid('event')->name('api.association.events.roster');
    Route::put('association/events/{event}/attendance', [AssociationActivitiesController::class, 'attendance'])->whereUuid('event')->middleware('throttle:30,1,api-association')->name('api.association.events.attendance');
    Route::get('association/programs', [AssociationActivitiesController::class, 'programs'])->name('api.association.programs.index');
    Route::post('association/programs', [AssociationActivitiesController::class, 'createProgram'])->middleware('throttle:20,1,api-association')->name('api.association.programs.store');
    Route::put('association/programs/{program}/status', [AssociationActivitiesController::class, 'programStatus'])->whereUuid('program')->middleware('throttle:30,1,api-association')->name('api.association.programs.status');
    Route::get('association/programs/{program}/enrolments', [AssociationActivitiesController::class, 'enrolments'])->whereUuid('program')->name('api.association.programs.enrolments');
    Route::put('association/programs/{program}/completion', [AssociationActivitiesController::class, 'complete'])->whereUuid('program')->middleware('throttle:60,1,api-association')->name('api.association.programs.completion');
    Route::get('association/reports', [AssociationActivitiesController::class, 'reports'])->name('api.association.reports');
    Route::get('me/associations', [MyAssociationController::class, 'show'])->name('api.me.associations');
    Route::post('me/associations/events/{event}/registration', [MyAssociationController::class, 'register'])->whereUuid('event')->middleware('throttle:30,1,api-association-member')->name('api.me.associations.register');
    Route::delete('me/associations/events/{event}/registration', [MyAssociationController::class, 'unregister'])->whereUuid('event')->middleware('throttle:30,1,api-association-member')->name('api.me.associations.unregister');
    Route::post('me/associations/programs/{program}/enrolment', [MyAssociationController::class, 'enrol'])->whereUuid('program')->middleware('throttle:30,1,api-association-member')->name('api.me.associations.enrol');
    Route::delete('me/associations/programs/{program}/enrolment', [MyAssociationController::class, 'leave'])->whereUuid('program')->middleware('throttle:30,1,api-association-member')->name('api.me.associations.leave');
    // School admin (A18.2): CE reporting with TREC's status, fixing rejections, settings.
    Route::get('school/ce-reports', [SchoolAdminController::class, 'ceReports'])->name('api.school.ce-reports.index');
    Route::post('school/ce-reports', [SchoolAdminController::class, 'submit'])->middleware('throttle:10,1,api-school-ce')->name('api.school.ce-reports.store');
    Route::put('school/ce-reports/{report}/check', [SchoolAdminController::class, 'check'])->whereUuid('report')->middleware('throttle:20,1,api-school-ce')->name('api.school.ce-reports.check');
    Route::put('school/ce-completions/{completion}/licence', [SchoolAdminController::class, 'fix'])->whereNumber('completion')->middleware('throttle:60,1,api-school-ce')->name('api.school.ce-completions.fix');
    Route::post('school/ce-completions/{completion}/ask', [SchoolAdminController::class, 'ask'])->whereNumber('completion')->middleware('throttle:30,1,api-school-ce')->name('api.school.ce-completions.ask');
    Route::get('school/settings', [SchoolAdminController::class, 'settings'])->name('api.school.settings.show');
    Route::put('school/settings', [SchoolAdminController::class, 'saveSettings'])->middleware('throttle:20,1,api-school-settings')->name('api.school.settings.update');
    // A share per instructor (C21.7).
    Route::get('school/instructors', [SchoolAdminController::class, 'instructors'])->name('api.school.instructors.index');
    Route::put('school/instructors/{instructor}/share', [SchoolAdminController::class, 'setShare'])->whereNumber('instructor')->middleware('throttle:30,1,api-school-settings')->name('api.school.instructors.share');
    // QuickBooks Online (B17.3): connect, map the accounts, export split sheets and payouts.
    Route::get('organisation/accounting', [QuickBooksController::class, 'show'])->name('api.brokerage.accounting.show');
    Route::post('organisation/accounting/connect', [QuickBooksController::class, 'connect'])->middleware('throttle:10,1,api-accounting')->name('api.brokerage.accounting.connect');
    Route::put('organisation/accounting/accounts', [QuickBooksController::class, 'accounts'])->middleware('throttle:20,1,api-accounting')->name('api.brokerage.accounting.accounts');
    Route::post('organisation/accounting/export', [QuickBooksController::class, 'export'])->middleware('throttle:10,1,api-accounting')->name('api.brokerage.accounting.export');
    Route::delete('organisation/accounting', [QuickBooksController::class, 'disconnect'])->middleware('throttle:10,1,api-accounting')->name('api.brokerage.accounting.disconnect');
    // Recruiting (A17.2): sponsored AI help, and licensed agents open to a move.
    Route::get('organisation/recruiting/agents', [ApiRecruitingController::class, 'agents'])->name('api.brokerage.recruiting.agents');
    Route::post('organisation/recruiting/agents/{agent}/invite', [ApiRecruitingController::class, 'invite'])->whereNumber('agent')->middleware('throttle:20,1,api-recruiting-invite')->name('api.brokerage.recruiting.invite');
    Route::get('organisation/recruiting/sponsorships', [ApiRecruitingController::class, 'sponsorships'])->name('api.brokerage.recruiting.sponsorships');
    Route::put('organisation/recruiting/sponsorships/{sponsorship}', [ApiRecruitingController::class, 'cap'])->whereUuid('sponsorship')->middleware('throttle:30,1,api-recruiting-cap')->name('api.brokerage.recruiting.cap');
    Route::get('organisation/oversight', [OversightController::class, 'index'])->name('api.brokerage.oversight');
    Route::get('organisation/oversight/agents/{member}', [OversightController::class, 'show'])->whereNumber('member')->name('api.brokerage.oversight.agent');
    Route::put('organisation/oversight/settings', [OversightController::class, 'settings'])->middleware('throttle:20,1,api-oversight-settings')->name('api.brokerage.oversight.settings');
    Route::get('me/broker-view', [OversightController::class, 'mine'])->name('api.me.broker-view');
    // CE compliance and sponsorship (A16.2).
    Route::get('organisation/ce', [CeComplianceController::class, 'index'])->name('api.brokerage.ce');
    Route::post('organisation/ce/remind', [CeComplianceController::class, 'remind'])->middleware('throttle:5,1,api-ce-remind')->name('api.brokerage.ce.remind');
    Route::post('organisation/ce/assign', [CeComplianceController::class, 'assign'])->middleware('throttle:20,1,api-ce-assign')->name('api.brokerage.ce.assign');
    Route::get('organisation/sponsorships', [CeComplianceController::class, 'sponsorships'])->name('api.brokerage.sponsorships');
    Route::post('organisation/sponsorships/release', [CeComplianceController::class, 'release'])->middleware('throttle:10,1,api-sponsorship-release')->name('api.brokerage.sponsorships.release');
    // Reports and the broker's morning brief (A16.3).
    Route::get('organisation/reports/closings', [ReportsController::class, 'closings'])->name('api.brokerage.reports.closings');
    Route::get('organisation/reports/training', [ReportsController::class, 'training'])->name('api.brokerage.reports.training');
    Route::get('organisation/brief', [ReportsController::class, 'brief'])->name('api.brokerage.brief');
    // Bonus campaigns, for everyone or one team, and the points statement (A13.3a, B21.5).
    Route::get('organisation/rewards', [BrokerageRewardsController::class, 'index'])->name('api.brokerage.rewards');
    Route::post('organisation/rewards/campaigns', [BrokerageRewardsController::class, 'store'])->middleware('throttle:30,1,api-rewards-broker')->name('api.brokerage.rewards.campaigns.store');
    Route::post('organisation/rewards/campaigns/{campaign}/end', [BrokerageRewardsController::class, 'end'])->whereUuid('campaign')->middleware('throttle:30,1,api-rewards-broker')->name('api.brokerage.rewards.campaigns.end');
    Route::get('organisation/approvals', [ApprovalsController::class, 'index'])->name('api.brokerage.approvals');
    Route::post('organisation/approvals/{kind}/{item}', [ApprovalsController::class, 'act'])->whereIn('kind', ['post', 'page', 'question', 'coordinator'])->where('item', '[A-Za-z0-9-]{1,80}')->middleware('throttle:60,1,api-approvals-act')->name('api.brokerage.approvals.act');
    Route::put('organisation/approvals/settings', [ApprovalsController::class, 'settings'])->middleware('throttle:20,1,api-approvals-settings')->name('api.brokerage.approvals.settings');
    Route::get('organisation/policies', [PoliciesController::class, 'index'])->name('api.brokerage.policies');
    Route::post('organisation/policies/check', [PoliciesController::class, 'check'])->middleware('throttle:60,1,api-policy-check')->name('api.brokerage.policies.check');
    Route::middleware('throttle:30,1,api-policy-rules')->group(function () {
        Route::post('organisation/policies/rules', [PoliciesController::class, 'store'])->name('api.brokerage.policies.rules.store');
        Route::put('organisation/policies/rules/{rule}', [PoliciesController::class, 'update'])->whereNumber('rule')->name('api.brokerage.policies.rules.update');
        Route::delete('organisation/policies/rules/{rule}', [PoliciesController::class, 'destroy'])->whereNumber('rule')->name('api.brokerage.policies.rules.destroy');
        Route::post('organisation/policies/rules/{rule}/restore', [PoliciesController::class, 'restore'])->whereNumber('rule')->name('api.brokerage.policies.rules.restore');
    });
    // Verify your brokerage (A15.1a): the designated broker's TREC check before the brokerage is created.
    Route::middleware('throttle:20,1,api-broker-verify')->group(function () {
        Route::post('brokerage/verify/lookup', [BrokerVerificationController::class, 'lookup'])->name('api.brokerage.verify.lookup');
        Route::post('brokerage/verify/confirm', [BrokerVerificationController::class, 'confirm'])->name('api.brokerage.verify.confirm');
    });
    // Referrals between agents (B14.3b): between brokers; REOS takes no fee.
    Route::get('referrals', [ReferralController::class, 'index'])->name('api.referrals.index');
    Route::post('referrals', [ReferralController::class, 'store'])->middleware('throttle:20,1,api-referrals')->name('api.referrals.store');
    Route::middleware('throttle:30,1,api-referral-answers')->group(function () {
        Route::post('referrals/{referral}/accept', [ReferralController::class, 'accept'])->whereUuid('referral')->name('api.referrals.accept');
        Route::post('referrals/{referral}/decline', [ReferralController::class, 'decline'])->whereUuid('referral')->name('api.referrals.decline');
        Route::post('referrals/{referral}/close', [ReferralController::class, 'close'])->whereUuid('referral')->name('api.referrals.close');
    });
    // Invite and earn (B14.3b): my link, and who invited me.
    Route::get('me/invite', [InviteController::class, 'show'])->name('api.invite.show');
    Route::post('me/invite/claim', [InviteController::class, 'claim'])->middleware('throttle:5,1,api-invite-claim')->name('api.invite.claim');
    // Farming market updates (B14.3c): MLS figures for an area, checked by the compliance engine, to tagged contacts.
    Route::get('farm-areas', [FarmController::class, 'index'])->name('api.farm.index');
    Route::post('farm-areas', [FarmController::class, 'store'])->middleware('throttle:20,1,api-farming')->name('api.farm.store');
    Route::delete('farm-areas/{area}', [FarmController::class, 'destroy'])->whereUuid('area')->name('api.farm.destroy');
    Route::get('farm-areas/{area}/draft', [FarmController::class, 'draft'])->whereUuid('area')->middleware('throttle:30,1,api-farming-draft')->name('api.farm.draft');
    Route::post('farm-areas/{area}/send', [FarmController::class, 'send'])->whereUuid('area')->middleware('throttle:5,1,api-farming-send')->name('api.farm.send');
    // The client portal (B14.2): share the deal with a client through their own link.
    Route::get('deals/{deal}/portals', [ClientPortalController::class, 'index'])->whereUuid('deal')->name('api.deals.portals.index');
    Route::post('deals/{deal}/portals', [ClientPortalController::class, 'store'])->whereUuid('deal')->middleware('throttle:30,1,api-portals')->name('api.deals.portals.store');
    Route::post('portals/{portal}/send', [ClientPortalController::class, 'send'])->whereUuid('portal')->middleware('throttle:10,1,api-portals-send')->name('api.portals.send');
    Route::delete('portals/{portal}', [ClientPortalController::class, 'destroy'])->whereUuid('portal')->middleware('throttle:30,1,api-portals')->name('api.portals.destroy');
    Route::put('deals/{deal}', [DealController::class, 'update'])->whereUuid('deal')->middleware('throttle:60,1,api-deals')->name('api.deals.update');
    Route::put('deals/{deal}/stage', [DealController::class, 'stage'])->whereUuid('deal')->middleware('throttle:60,1,api-deals')->name('api.deals.stage');
    Route::delete('deals/{deal}', [DealController::class, 'destroy'])->whereUuid('deal')->middleware('throttle:30,1,api-deals')->name('api.deals.destroy');
    Route::post('deals/{deal}/files', [SignatureController::class, 'upload'])->whereUuid('deal')->middleware('throttle:30,1,api-deal-files')->name('api.deals.files.store');
    Route::post('deals/{deal}/signatures', [SignatureController::class, 'store'])->whereUuid('deal')->middleware('throttle:20,1,api-deal-signatures')->name('api.deals.signatures.store');
    Route::post('deals/signatures/{signature}/sender', [SignatureController::class, 'sender'])->whereUuid('signature')->middleware('throttle:20,1,api-deal-signatures')->name('api.deals.signatures.sender');
    // Contacts (B7.1, ADR 0027): one person, all sources.
    Route::get('contacts', [ContactController::class, 'index'])->name('api.contacts.index');
    Route::get('contacts/activity', [ContactController::class, 'activity'])->name('api.contacts.activity');
    Route::post('contacts/phone', [ContactController::class, 'phone'])->middleware('throttle:20,1,api-contacts-phone')->name('api.contacts.phone');
    Route::delete('contacts/phone', [ContactController::class, 'forgetPhone'])->middleware('throttle:10,1,api-contacts-phone-forget')->name('api.contacts.phone.forget');
    Route::get('contacts/{contact}', [ContactController::class, 'show'])->whereUuid('contact')->name('api.contacts.show');
    Route::patch('contacts/{contact}', [ContactController::class, 'update'])->whereUuid('contact')->middleware('throttle:60,1,api-contacts-update')->name('api.contacts.update');
    Route::post('contacts/{contact}/notes', [ContactController::class, 'note'])->whereUuid('contact')->middleware('throttle:60,1,api-contacts-notes')->name('api.contacts.notes.store');
    Route::post('contacts/{contact}/merge', [ContactController::class, 'merge'])->whereUuid('contact')->middleware('throttle:30,1,api-contacts-merge')->name('api.contacts.merge');
    Route::post('contacts/{contact}/split', [ContactController::class, 'split'])->whereUuid('contact')->middleware('throttle:30,1,api-contacts-merge')->name('api.contacts.split');
    // CRM hub (B8.3, ADR 0034): AI next step, tasks to the CRM, calls and texts logged.
    Route::post('contacts', [ContactWorkController::class, 'store'])->middleware('throttle:30,1,api-contacts-store')->name('api.contacts.store');
    Route::get('contacts/crms', [ContactWorkController::class, 'crms'])->name('api.contacts.crms');
    Route::put('contacts/crms/default', [ContactWorkController::class, 'defaultCrm'])->middleware('throttle:30,1,api-contacts-default')->name('api.contacts.crms.default');
    Route::get('contacts/today', [ContactWorkController::class, 'today'])->middleware('throttle:30,1,api-contacts-today')->name('api.contacts.today');
    Route::post('contacts/{contact}/insight', [ContactWorkController::class, 'insight'])->whereUuid('contact')->middleware('throttle:30,1,api-contacts-insight')->name('api.contacts.insight');
    Route::post('contacts/{contact}/tasks', [ContactWorkController::class, 'task'])->whereUuid('contact')->middleware('throttle:60,1,api-contacts-tasks')->name('api.contacts.tasks.store');
    Route::post('contacts/{contact}/touches', [ContactWorkController::class, 'touch'])->whereUuid('contact')->middleware('throttle:60,1,api-contacts-touches')->name('api.contacts.touches.store');
    Route::post('contacts/suggestions/{suggestion}/dismiss', [ContactController::class, 'dismiss'])->whereNumber('suggestion')->middleware('throttle:60,1,api-contacts-dismiss')->name('api.contacts.suggestions.dismiss');
    Route::get('connections', [ConnectionController::class, 'index'])->name('api.connections.index');
    Route::post('connections', [ConnectionController::class, 'store'])->middleware('throttle:sign-in')->name('api.connections.store');
    Route::post('connections/{connection}/sync', [ConnectionController::class, 'sync'])->whereNumber('connection')->middleware('throttle:10,1,api-connections-sync')->name('api.connections.sync');
    Route::patch('connections/{connection}', [ConnectionController::class, 'update'])->whereNumber('connection')->middleware('throttle:30,1,api-connections-update')->name('api.connections.update');
    Route::delete('connections/{connection}', [ConnectionController::class, 'destroy'])->whereNumber('connection')->middleware('throttle:30,1,api-connections-destroy')->name('api.connections.destroy');

    // To-dos and voice capture (B4.3, ADR 0018).
    Route::prefix('todos')->name('api.todos.')->controller(TodoController::class)->group(function () {
        Route::get('/', 'index')->middleware('throttle:120,1,api-todos-index')->name('index');
        Route::post('/', 'store')->middleware('throttle:60,1,api-todos-store')->name('store');
        Route::patch('{todo}', 'update')->whereNumber('todo')->middleware('throttle:60,1,api-todos-update')->name('update');
        Route::post('{todo}/done', 'done')->whereNumber('todo')->middleware('throttle:60,1,api-todos-done')->name('done');
        Route::delete('{todo}/done', 'undone')->whereNumber('todo')->middleware('throttle:60,1,api-todos-undone')->name('undone');
        Route::delete('{todo}', 'destroy')->whereNumber('todo')->middleware('throttle:60,1,api-todos-destroy')->name('destroy');
        Route::post('{todo}/restore', 'restore')->whereNumber('todo')->middleware('throttle:60,1,api-todos-restore')->name('restore');
    });
    Route::post('voice/parse', [VoiceController::class, 'parse'])->middleware('throttle:30,1,api-voice-parse')->name('api.voice.parse');

    // Your REOS calendar, two-way with your calendar tools (B4.1, ADR 0017).
    Route::prefix('calendar')->name('api.calendar.')->controller(CalendarController::class)->group(function () {
        Route::get('events', 'index')->middleware('throttle:120,1,api-calendar-index')->name('index');
        Route::post('events', 'store')->middleware('throttle:60,1,api-calendar-store')->name('store');
        Route::put('events/{event}', 'update')->whereNumber('event')->middleware('throttle:60,1,api-calendar-update')->name('update');
        Route::delete('events/{event}', 'destroy')->whereNumber('event')->middleware('throttle:60,1,api-calendar-destroy')->name('destroy');
        Route::post('events/{event}/restore', 'restore')->whereNumber('event')->middleware('throttle:60,1,api-calendar-restore')->name('restore');
        Route::post('events/{event}/retry', 'retry')->whereNumber('event')->middleware('throttle:20,1,api-calendar-retry')->name('retry');
        Route::post('conflicts/{conflict}/undo', 'undo')->whereNumber('conflict')->middleware('throttle:30,1,api-calendar-undo')->name('undo');
    });
});

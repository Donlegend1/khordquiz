<?php

use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\AudioQuizController;
use App\Http\Controllers\Admin\InviteLinkController as AdminInviteLinkController;
use App\Http\Controllers\Admin\QuizController as AdminQuizController;
use App\Http\Controllers\Admin\SiteSettingsController as AdminSiteSettingsController;
use App\Http\Controllers\Admin\SupportController as AdminSupportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaddleWebhookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\QuestionReportController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SubscriptionPageController;
use App\Http\Controllers\SuggestionController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', WelcomeController::class)->name('home');
Route::get('/about', fn () => Inertia::render('About', ['operator' => config('seo.operator')]))->name('about');
Route::get('/contact', fn () => Inertia::render('Contact'))->name('contact');

Route::get('/privacy-policy', fn () => Inertia::render('Legal', ['page' => 'privacy']))->name('privacy');
Route::get('/terms', fn () => Inertia::render('Legal', ['page' => 'terms']))->name('terms');

Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'profile-setup', 'plan-selected'])
    ->name('dashboard');

Route::get('/progress', ProgressController::class)
    ->middleware(['auth', 'verified', 'profile-setup', 'plan-selected'])
    ->name('progress');

Route::patch('/progress/goal', [ProgressController::class, 'updateGoal'])
    ->middleware(['auth', 'verified', 'profile-setup', 'plan-selected'])
    ->name('progress.goal');

Route::get('/settings', [SettingsController::class, 'edit'])
    ->middleware(['auth', 'verified', 'profile-setup', 'plan-selected'])
    ->name('settings');

Route::delete('/settings/progress', [SettingsController::class, 'resetProgress'])
    ->middleware(['auth', 'verified', 'profile-setup', 'plan-selected'])
    ->name('settings.reset-progress');

Route::patch('/settings/language', [SettingsController::class, 'updateLanguage'])
    ->middleware(['auth', 'verified', 'profile-setup', 'plan-selected'])
    ->name('settings.language');

Route::patch('/settings/default-instrument', [SettingsController::class, 'updateDefaultInstrument'])
    ->middleware(['auth', 'verified', 'profile-setup', 'plan-selected'])
    ->name('settings.default-instrument');

Route::patch('/settings/preferences', [SettingsController::class, 'updatePreferences'])
    ->middleware(['auth', 'verified', 'profile-setup', 'plan-selected'])
    ->name('settings.preferences');

Route::middleware(['auth', 'verified', 'profile-setup', 'plan-selected'])->group(function () {
    Route::get('/quiz', [QuizController::class, 'categories'])->name('quiz.categories');
    Route::get('/attempt-history', [ProgressController::class, 'history'])->name('quiz.history');
    Route::post('/quiz/play/{quiz:slug}/report', [QuestionReportController::class, 'store'])->middleware('throttle:10,1')->name('quiz.report');
    Route::get('/quiz/history/{quizSession}/review', [QuizController::class, 'historyReview'])->name('quiz.history-review');
    Route::get('/quiz/play/{quiz:slug}', [QuizController::class, 'preview'])->name('quiz.preview');
    // Playing needs a plan; browsing and previews don't.
    Route::middleware('quiz-access')->group(function () {
        Route::post('/quiz/play/{quiz:slug}/start', [QuizController::class, 'start'])->name('quiz.start');
        Route::get('/quiz/play/{quiz:slug}/question', [QuizController::class, 'play'])->name('quiz.play');
        Route::post('/quiz/play/{quiz:slug}/answer', [QuizController::class, 'answer'])->name('quiz.answer');
        Route::post('/quiz/play/{quiz:slug}/next', [QuizController::class, 'next'])->name('quiz.next');
        Route::post('/challenges/{challenge}/play', [QuizController::class, 'playChallenge'])->name('challenges.play');
    });
    Route::post('/quiz/play/{quiz:slug}/challenge', [QuizController::class, 'sendChallenge'])->name('quiz.challenge');
    Route::post('/quiz/history/{quizSession}/challenge', [QuizController::class, 'sendHistoryChallenge'])->name('quiz.history-challenge');
    // The link members share; signing in first brings the friend back here.
    Route::get('/c/{token}', [ChallengeController::class, 'accept'])->where('token', '[A-Za-z0-9]+')->name('challenges.accept');
    Route::post('/quiz/play/{quiz:slug}/cancel', [QuizController::class, 'cancel'])->name('quiz.cancel');
    Route::get('/quiz/play/{quiz:slug}/results', [QuizController::class, 'results'])->name('quiz.results');
    Route::post('/quiz/play/{quiz:slug}/bookmark', [QuizController::class, 'toggleBookmark'])->name('quiz.bookmark');
    Route::post('/quiz/play/{quiz:slug}/mark-completed', [QuizController::class, 'toggleCompleted'])->name('quiz.mark-completed');
    Route::get('/quiz/play/{quiz:slug}/reference-audio/{group}', [QuizController::class, 'referenceAudioClip'])->name('quiz.reference-audio-clip');
    // Registered before /quiz/{category}/{quiz?} so "guide" is never read as a quiz slug.
    Route::get('/quiz/{category}/guide', [QuizController::class, 'guide'])->name('quiz.guide');
    // Registered after /quiz/play/... so "play" is never swallowed as a category slug.
    Route::get('/quiz/guides/{slug}/{quiz?}', function (string $slug, ?string $quiz = null) {
        $guides = json_decode(file_get_contents(resource_path('js/data/illustratedGuides.json')), true);
        $guide = collect($guides)->firstWhere('slug', $slug);
        abort_unless($guide, 404);

        return Inertia::render('Member/IllustratedGuide', ['guide' => $guide, 'quiz' => $quiz]);
    })->where(['slug' => '[a-z0-9-]+', 'quiz' => '[a-z0-9-]+'])->name('quiz.illustrated-guide');
    Route::get('/quiz/{category}/{quiz?}', [QuizController::class, 'category'])->name('quiz.category');
});

// Previews built with sample data — the real features aren't built yet.
Route::middleware(['auth', 'verified', 'profile-setup', 'plan-selected'])->group(function () {
    Route::get('/for-you', [ProgressController::class, 'forYou'])->name('for-you');
    Route::get('/mistakes', [QuizController::class, 'mistakes'])->name('mistakes');
    Route::post('/mistakes/answer', [QuizController::class, 'answerMistake'])->middleware(['quiz-access', 'throttle:60,1'])->name('mistakes.answer');
    Route::get('/saved', [QuizController::class, 'saved'])->name('saved');
    Route::get('/challenges', ChallengeController::class)->name('challenges');
    Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard');
    Route::get('/account', [SubscriptionPageController::class, 'account'])->name('account');
    Route::get('/subscription', [SubscriptionPageController::class, 'show'])->name('subscription');
    Route::get('/suggestions', [SuggestionController::class, 'index'])->name('suggestions');
    Route::post('/suggestions', [SuggestionController::class, 'store'])->name('suggestions.store');
    Route::post('/suggestions/{suggestion}/vote', [SuggestionController::class, 'vote'])->name('suggestions.vote');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/support', [SupportController::class, 'index'])->name('support');
    Route::get('/support/requests/{supportMessage}', [SupportController::class, 'show'])->name('support.requests.show');
    Route::post('/support/requests/{supportMessage}/replies', [SupportController::class, 'reply'])->middleware('throttle:20,1')->name('support.requests.reply');
    Route::get('/help-center', fn () => Inertia::render('Member/HelpCenter'))->name('help-center');
    Route::get('/support-email', fn () => Inertia::render('Member/SupportEmail'))->name('support-email');
    Route::post('/support-email', [SupportController::class, 'store'])->name('support-email.store');
});

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/support', [AdminSupportController::class, 'index'])->name('support.index');
        Route::get('/support/{supportMessage}', [AdminSupportController::class, 'show'])->name('support.show');
        Route::post('/support/{supportMessage}/replies', [AdminSupportController::class, 'reply'])->name('support.reply');
        Route::patch('/support/{supportMessage}/status', [AdminSupportController::class, 'updateStatus'])->name('support.status');
        Route::get('/question-reports', [QuestionReportController::class, 'index'])->name('question-reports.index');
        Route::patch('/question-reports/{questionReport}', [QuestionReportController::class, 'update'])->name('question-reports.update');
        Route::get('/audio-quiz', [AudioQuizController::class, 'index'])->name('audio-quiz.index');
        Route::get('/audio-quiz/{category}', [AudioQuizController::class, 'show'])->name('audio-quiz.show');
        Route::get('/audio-quiz/{category}/{lesson}', [AudioQuizController::class, 'show'])->name('audio-quiz.lesson');
        Route::post('/audio-quiz/lessons/{quiz}/settings', [AudioQuizController::class, 'updateSettings'])->name('audio-quiz.settings.update');
        Route::post('/audio-quiz/lessons/{quiz}/reference-audio', [AudioQuizController::class, 'storeReferenceAudioTrack'])->name('audio-quiz.reference-audio.store');
        Route::delete('/audio-quiz/lessons/{quiz}/reference-audio/{track}', [AudioQuizController::class, 'destroyReferenceAudioTrack'])->name('audio-quiz.reference-audio.destroy');
        Route::post('/audio-quiz/lessons/{quiz}/questions', [AudioQuizController::class, 'storeQuestion'])->name('audio-quiz.questions.store');
        Route::post('/audio-quiz/lessons/{quiz}/questions/bulk', [AudioQuizController::class, 'storeBulkQuestions'])->name('audio-quiz.questions.bulk-store');
        Route::delete('/audio-quiz/questions/{question}', [AudioQuizController::class, 'destroyQuestion'])->name('audio-quiz.questions.destroy');
        Route::delete('/audio-quiz/lessons/{quiz}', [AudioQuizController::class, 'destroyLesson'])->name('audio-quiz.lessons.destroy');

        Route::get('/quizzes', [AdminQuizController::class, 'index'])->name('quizzes.index');
        Route::get('/quizzes/create', [AdminQuizController::class, 'create'])->name('quizzes.create');
        Route::post('/quizzes', [AdminQuizController::class, 'store'])->name('quizzes.store');
        Route::get('/quizzes/{quiz}/edit', [AdminQuizController::class, 'edit'])->name('quizzes.edit');
        Route::put('/quizzes/{quiz}', [AdminQuizController::class, 'update'])->name('quizzes.update');
        Route::delete('/quizzes/{quiz}', [AdminQuizController::class, 'destroy'])->name('quizzes.destroy');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::post('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
        Route::post('/users/{user}/unsuspend', [AdminUserController::class, 'unsuspend'])->name('users.unsuspend');
        Route::post('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
        Route::post('/users/{user}/plan', [AdminUserController::class, 'updatePlan'])->name('users.plan');
        Route::post('/users/{user}/plan/extend', [AdminUserController::class, 'extendPlan'])->name('users.plan.extend');
        Route::post('/users/{user}/plan/cancel', [AdminUserController::class, 'cancelPlan'])->name('users.plan.cancel');

        Route::get('/invite-links', [AdminInviteLinkController::class, 'index'])->name('invite-links.index');
        Route::post('/invite-links', [AdminInviteLinkController::class, 'store'])->name('invite-links.store');
        Route::put('/invite-links/{inviteLink}', [AdminInviteLinkController::class, 'update'])->name('invite-links.update');
        Route::post('/invite-links/{inviteLink}/toggle', [AdminInviteLinkController::class, 'toggle'])->name('invite-links.toggle');
        Route::delete('/invite-links/{inviteLink}', [AdminInviteLinkController::class, 'destroy'])->name('invite-links.destroy');

        Route::get('/announcements', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/announcements', [AdminAnnouncementController::class, 'store'])->middleware('throttle:5,1')->name('announcements.store');

        Route::get('/site-settings', [AdminSiteSettingsController::class, 'index'])->name('site-settings.index');
        Route::put('/site-settings', [AdminSiteSettingsController::class, 'update'])->name('site-settings.update');
    });

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/export', [ProfileController::class, 'export'])->name('profile.export');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/account/password', fn () => Inertia::render('Member/ChangePassword'))->name('account.password');
    Route::get('/account/delete', [SubscriptionPageController::class, 'deleteAccount'])->name('account.delete');
});

require __DIR__.'/auth.php';

// Web billing (Paddle, or Stripe for members it already bills).
Route::middleware(['auth', 'verified'])->prefix('billing')->name('billing.')->group(function () {
    Route::post('/checkout/{plan}', [BillingController::class, 'checkout'])->name('checkout');
    Route::get('/pay', [BillingController::class, 'pay'])->name('pay');
    Route::get('/success', [BillingController::class, 'success'])->name('success');
    Route::post('/portal', [BillingController::class, 'portal'])->name('portal');
    Route::post('/cancel', [BillingController::class, 'cancel'])->name('cancel');
    Route::post('/resume', [BillingController::class, 'resume'])->name('resume');
    Route::post('/switch', [BillingController::class, 'switch'])->name('switch');
});

// Stripe calls this directly — signature-checked instead of CSRF-protected.
Route::post('/stripe/webhook', StripeWebhookController::class)
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('stripe.webhook');

// Paddle calls this directly — signature-checked instead of CSRF-protected.
// Both spellings are accepted so the URL works however it's typed in Paddle.
Route::post('/paddle/webhook', PaddleWebhookController::class)
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('paddle.webhook');
Route::post('/Paddle/webhook', PaddleWebhookController::class)
    ->withoutMiddleware([PreventRequestForgery::class]);

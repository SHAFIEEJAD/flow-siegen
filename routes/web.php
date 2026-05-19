<?php

use App\Http\Controllers\Admin\AnswerOptionController;
use App\Http\Controllers\Admin\BadgeController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EquipmentController;
use App\Http\Controllers\Admin\FacilitatorController;
use App\Http\Controllers\Admin\FeedbackController;
use App\Http\Controllers\Admin\FeedbackQuestionController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\ParticipantController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SystemLogController;
use App\Http\Controllers\Admin\TopicController;
use App\Http\Controllers\Admin\WorkshopController;
use App\Http\Controllers\Admin\WorkshopLiveSessionController;
use App\Http\Controllers\Auth\GuestParticipantSessionController;
use App\Http\Controllers\Auth\ParticipantAuthenticatedSessionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WorkshopTabletController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/login');

Route::get('/workshop', [WorkshopTabletController::class, 'show'])->name('workshop.show');
Route::get('/workshop/status', [WorkshopTabletController::class, 'status'])->name('workshop.status');
Route::post('/workshop/register', [WorkshopTabletController::class, 'register'])->name('workshop.register');
Route::post('/workshop/answers', [WorkshopTabletController::class, 'saveAnswer'])->name('workshop.answers.store');
Route::post('/workshop/complete-quiz', [WorkshopTabletController::class, 'completeQuiz'])->name('workshop.complete-quiz');
Route::post('/workshop/static-feedback', [WorkshopTabletController::class, 'saveStaticFeedback'])->name('workshop.static-feedback.store');
Route::post('/workshop/feedback-answers', [WorkshopTabletController::class, 'saveFeedbackAnswer'])->name('workshop.feedback-answers.store');
Route::post('/workshop/submit-feedback', [WorkshopTabletController::class, 'submitFeedback'])->name('workshop.feedback.submit');

Route::middleware(['auth:web', 'role:'.User::TYPE_SUPER_ADMIN.','.User::TYPE_FACILITATOR])->group(function () {
    Route::redirect('/dashboard', '/admin/dashboard')->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::resource('workshops', WorkshopController::class)->except('show');
        Route::post('workshops/{workshop}/summary', [WorkshopController::class, 'summary'])->name('workshops.summary');
        Route::get('workshops/{workshop}/summary-details', [WorkshopController::class, 'summaryDetails'])->name('workshops.summary-details');
        Route::post('workshops/{workshop}/live/open-workshop', [WorkshopLiveSessionController::class, 'openWorkshop'])->name('workshops.live.open-workshop');
        Route::post('workshops/{workshop}/live/close-workshop', [WorkshopLiveSessionController::class, 'closeWorkshop'])->name('workshops.live.close-workshop');
        Route::post('workshops/{workshop}/live/start-quiz/{quiz}', [WorkshopLiveSessionController::class, 'startQuiz'])->name('workshops.live.start-quiz');
        Route::post('workshops/{workshop}/live/end-quiz', [WorkshopLiveSessionController::class, 'endQuiz'])->name('workshops.live.end-quiz');
        Route::post('workshops/{workshop}/live/open-feedback', [WorkshopLiveSessionController::class, 'openFeedback'])->name('workshops.live.open-feedback');
        Route::post('workshops/{workshop}/live/close-feedback', [WorkshopLiveSessionController::class, 'closeFeedback'])->name('workshops.live.close-feedback');
        Route::resource('organizations', OrganizationController::class)->except('show');
        Route::get('participants', [ParticipantController::class, 'index'])->name('participants.index');
        Route::get('attendance', fn () => Inertia::render('Admin/Attendance/Index'))->name('attendance.index');
        Route::resource('topics', TopicController::class)->except('show');
        Route::resource('curricula', CurriculumController::class)->except('show');
        Route::get('feedback', FeedbackController::class)->name('feedback.index');
        Route::resource('feedback-questions', FeedbackQuestionController::class)->except('show');
        Route::resource('quizzes', QuizController::class);
        Route::resource('quizzes.questions', QuestionController::class)->except(['index'])->shallow();
        Route::resource('questions.answer-options', AnswerOptionController::class)->except(['index', 'show'])->shallow();
        Route::post('equipment/{equipment}/report-issue', [EquipmentController::class, 'reportIssue'])->name('equipment.report-issue');
        Route::patch('equipment/{equipment}/resolve-issue', [EquipmentController::class, 'resolveIssue'])->name('equipment.resolve-issue');
        Route::resource('equipment', EquipmentController::class)->except('show');
        Route::resource('badges', BadgeController::class)->except('show');
        Route::get('reports', ReportController::class)->name('reports.index');
        Route::post('reports/facilitators/{facilitator}/summary', [ReportController::class, 'facilitatorSummary'])->name('reports.facilitators.summary');
        Route::post('reports/topics/{topic}/summary', [ReportController::class, 'topicSummary'])->name('reports.topics.summary');
        Route::post('reports/curricula/{curriculum}/summary', [ReportController::class, 'curriculumSummary'])->name('reports.curricula.summary');

        Route::middleware('role:'.User::TYPE_SUPER_ADMIN)->group(function () {
            Route::resource('facilitators', FacilitatorController::class)->except('show');
            Route::get('system-logs', [SystemLogController::class, 'index'])->name('system-logs.index');
        });
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware('guest:participant')->prefix('participant')->name('participant.')->group(function () {
    Route::get('login', [ParticipantAuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [ParticipantAuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('guest', [GuestParticipantSessionController::class, 'create'])->name('guest.create');
    Route::post('guest', [GuestParticipantSessionController::class, 'store'])->name('guest.store');
});

Route::middleware('participant.auth')->prefix('participant')->name('participant.')->group(function () {
    Route::get('dashboard', fn () => Inertia::render('Participant/Dashboard'))->name('dashboard');
    Route::get('feedback', fn () => Inertia::render('Participant/Feedback/Index'))->name('feedback.index');
    Route::get('quizzes', fn () => Inertia::render('Participant/Quizzes/Index'))->name('quizzes.index');
    Route::get('equipment-issues', fn () => Inertia::render('Participant/EquipmentIssues/Index'))->name('equipment-issues.index');
    Route::get('badges', fn () => Inertia::render('Participant/Badges/Index'))->name('badges.index');
    Route::post('logout', [ParticipantAuthenticatedSessionController::class, 'destroy'])->name('logout');
});

require __DIR__.'/auth.php';

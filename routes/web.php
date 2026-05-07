<?php

use App\Http\Controllers\Auth\GuestParticipantSessionController;
use App\Http\Controllers\Auth\ParticipantAuthenticatedSessionController;
use App\Http\Controllers\Admin\AnswerOptionController;
use App\Http\Controllers\Admin\BadgeController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\EquipmentController;
use App\Http\Controllers\Admin\FacilitatorController;
use App\Http\Controllers\Admin\FeedbackQuestionController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\TopicController;
use App\Http\Controllers\Admin\WorkshopController;
use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/login');

Route::middleware(['auth:web', 'role:'.User::TYPE_SUPER_ADMIN.','.User::TYPE_FACILITATOR])->group(function () {
    Route::redirect('/dashboard', '/admin/dashboard')->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', fn () => Inertia::render('Admin/Dashboard'))->name('dashboard');
        Route::resource('workshops', WorkshopController::class)->except('show');
        Route::resource('organizations', OrganizationController::class)->except('show');
        Route::get('participants', fn () => Inertia::render('Admin/Participants/Index'))->name('participants.index');
        Route::get('attendance', fn () => Inertia::render('Admin/Attendance/Index'))->name('attendance.index');
        Route::resource('topics', TopicController::class)->except('show');
        Route::resource('curricula', CurriculumController::class)->except('show');
        Route::get('feedback', fn () => Inertia::render('Admin/Feedback/Index'))->name('feedback.index');
        Route::resource('feedback-questions', FeedbackQuestionController::class)->except('show');
        Route::resource('quizzes', QuizController::class);
        Route::resource('quizzes.questions', QuestionController::class)->except(['index'])->shallow();
        Route::resource('questions.answer-options', AnswerOptionController::class)->except(['index', 'show'])->shallow();
        Route::resource('equipment', EquipmentController::class)->except('show');
        Route::resource('badges', BadgeController::class)->except('show');
        Route::get('reports', fn () => Inertia::render('Admin/Reports/Index'))->name('reports.index');

        Route::middleware('role:'.User::TYPE_SUPER_ADMIN)->group(function () {
            Route::resource('facilitators', FacilitatorController::class)->except('show');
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

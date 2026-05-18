<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\Workshop;
use App\Models\WorkshopLiveSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkshopLiveSessionController extends Controller
{
    public function openWorkshop(Request $request, Workshop $workshop): RedirectResponse
    {
        $wasFinished = $workshop->status === Workshop::STATUS_FINISHED;

        $workshop->update([
            'status' => $workshop->hasSubmittedResults()
                ? Workshop::STATUS_ONGOING
                : Workshop::STATUS_OPEN,
        ]);

        if ($wasFinished) {
            $workshop->clearSavedSummary();
        }

        return redirect()->route('admin.workshops.edit', $workshop);
    }

    public function closeWorkshop(Request $request, Workshop $workshop): RedirectResponse
    {
        $workshop->update([
            'status' => $workshop->hasSubmittedResults()
                ? Workshop::STATUS_FINISHED
                : Workshop::STATUS_CLOSED,
        ]);

        return redirect()->route('admin.workshops.edit', $workshop);
    }

    public function startQuiz(Request $request, Workshop $workshop, Quiz $quiz): RedirectResponse
    {
        abort_unless($workshop->quizzes()->whereKey($quiz->id)->exists(), 404);

        if (in_array($workshop->status, [Workshop::STATUS_CLOSED, Workshop::STATUS_FINISHED], true)) {
            $wasFinished = $workshop->status === Workshop::STATUS_FINISHED;

            $workshop->update([
                'status' => $workshop->hasSubmittedResults()
                    ? Workshop::STATUS_ONGOING
                    : Workshop::STATUS_OPEN,
            ]);

            if ($wasFinished) {
                $workshop->clearSavedSummary();
            }
        }

        $workshop->liveSession()->updateOrCreate([
            'workshop_id' => $workshop->id,
        ], [
            'active_quiz_id' => $quiz->id,
            'status' => WorkshopLiveSession::STATUS_QUIZ_ACTIVE,
            'quiz_started_at' => now(),
            'quiz_ended_at' => null,
            'updated_by' => $request->user()?->id,
        ]);

        return redirect()->route('admin.workshops.edit', $workshop);
    }

    public function endQuiz(Request $request, Workshop $workshop): RedirectResponse
    {
        $workshop->liveSession()->updateOrCreate([
            'workshop_id' => $workshop->id,
        ], [
            'status' => WorkshopLiveSession::STATUS_QUIZ_ENDED,
            'quiz_ended_at' => now(),
            'updated_by' => $request->user()?->id,
        ]);

        return redirect()->route('admin.workshops.edit', $workshop);
    }

    public function openFeedback(Request $request, Workshop $workshop): RedirectResponse
    {
        if (in_array($workshop->status, [Workshop::STATUS_CLOSED, Workshop::STATUS_FINISHED], true)) {
            $wasFinished = $workshop->status === Workshop::STATUS_FINISHED;

            $workshop->update([
                'status' => $workshop->hasSubmittedResults()
                    ? Workshop::STATUS_ONGOING
                    : Workshop::STATUS_OPEN,
            ]);

            if ($wasFinished) {
                $workshop->clearSavedSummary();
            }
        }

        $workshop->liveSession()->updateOrCreate([
            'workshop_id' => $workshop->id,
        ], [
            'is_feedback_open' => true,
            'feedback_opened_at' => now(),
            'updated_by' => $request->user()?->id,
        ]);

        return redirect()->route('admin.workshops.edit', $workshop);
    }

    public function closeFeedback(Request $request, Workshop $workshop): RedirectResponse
    {
        $workshop->liveSession()->updateOrCreate([
            'workshop_id' => $workshop->id,
        ], [
            'is_feedback_open' => false,
            'updated_by' => $request->user()?->id,
        ]);

        return redirect()->route('admin.workshops.edit', $workshop);
    }
}

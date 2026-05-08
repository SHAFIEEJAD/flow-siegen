<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WorkshopParticipant;
use Inertia\Inertia;
use Inertia\Response;

class ParticipantController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Participants/Index', [
            'participantRows' => WorkshopParticipant::query()
                ->with([
                    'participant:id,username,email,email_confirmed,age,occupation,highest_education,is_student,school_type,created_at',
                    'workshop:id,title,workshop_date,workshop_location',
                ])
                ->withCount([
                    'participant as quizzes_done_count' => fn ($query) => $query
                        ->join('quiz_attempts', 'participants.id', '=', 'quiz_attempts.participant_id')
                        ->whereColumn('quiz_attempts.workshop_id', 'workshop_participants.workshop_id')
                        ->whereNotNull('quiz_attempts.submitted_at'),
                    'participant as feedback_count' => fn ($query) => $query
                        ->join('participant_feedback', 'participants.id', '=', 'participant_feedback.participant_id')
                        ->whereColumn('participant_feedback.workshop_id', 'workshop_participants.workshop_id')
                        ->whereNotNull('participant_feedback.submitted_at'),
                ])
                ->latest('workshop_participants.created_at')
                ->orderByDesc('workshop_participants.id')
                ->get()
                ->map(fn (WorkshopParticipant $workshopParticipant) => [
                    'id' => $workshopParticipant->participant->id,
                    'username' => $workshopParticipant->participant->username,
                    'email' => $workshopParticipant->participant->email,
                    'email_confirmed' => $workshopParticipant->participant->email_confirmed,
                    'age' => $workshopParticipant->participant->age,
                    'occupation' => $workshopParticipant->participant->occupation,
                    'highest_education' => $workshopParticipant->participant->highest_education,
                    'is_student' => $workshopParticipant->participant->is_student,
                    'school_type' => $workshopParticipant->participant->school_type,
                    'workshop' => $workshopParticipant->workshop,
                    'attendance_status' => $workshopParticipant->attendance_status,
                    'quizzes_done_count' => $workshopParticipant->quizzes_done_count,
                    'has_feedback' => $workshopParticipant->feedback_count > 0,
                    'overall_rating' => $this->overallRating($workshopParticipant),
                    'joined_at' => $workshopParticipant->created_at?->toDateTimeString(),
                ]),
        ]);
    }

    private function overallRating(WorkshopParticipant $workshopParticipant): ?int
    {
        return $workshopParticipant->participant
            ->feedback()
            ->where('workshop_id', $workshopParticipant->workshop_id)
            ->whereNotNull('submitted_at')
            ->value('rating_overall');
    }
}

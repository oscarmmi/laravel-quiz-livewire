<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Show the application dashboard displaying public quizzes.
     */
    public function index(Request $request): View
    {
        $quizzes = Quiz::availableFor()
            ->has('questions')
            ->withCount('questions')
            ->with([
                'tests' => fn ($query) => $query
                    ->where('user_id', auth()->id())
                    ->latest('id'),
            ])
            ->latest()
            ->get();

        $archiveCutoff = now()->subMonthsNoOverflow(6);
        [$archivedQuizzes, $quizzes] = $quizzes->partition(function (Quiz $quiz) use ($archiveCutoff) {
            $attempt = $quiz->tests->first();

            return $attempt?->isCompleted()
                && $attempt->completed_at?->lt($archiveCutoff);
        });

        $showArchived = $request->query('tab') === 'archived';

        return view('dashboard', compact('quizzes', 'archivedQuizzes', 'showArchived'));
    }
}

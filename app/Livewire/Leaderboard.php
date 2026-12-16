<?php

namespace App\Livewire;

use App\Models\Quiz;
use App\Models\Test;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Leaderboard extends Component
{
    public $quiz_id = 0;

    public function render()
    {
        $quizzes = Quiz::public()->get();

        $bestPerQuiz = Test::query()
            ->select('user_id', 'quiz_id')
            ->selectRaw('MAX(result) as best_result')
            ->selectRaw('MIN(time_spent) as best_time_spent')
            ->where('status', 'completed')
            ->when($this->quiz_id > 0, function ($query) {
                $query->where('quiz_id', $this->quiz_id);
            })
            ->groupBy('user_id', 'quiz_id');

        $rows = DB::query()
            ->fromSub($bestPerQuiz, 'best_tests')
            ->select('user_id')
            ->selectRaw('AVG(best_result) as avg_result')
            ->selectRaw('SUM(best_time_spent) as total_time_spent')
            ->groupBy('user_id')
            ->orderByDesc('avg_result')
            ->orderBy('total_time_spent')
            ->get();

        $users = User::query()
            ->select('id', 'name')
            ->whereIn('id', $rows->pluck('user_id'))
            ->get()
            ->keyBy('id');

        $tests = $rows
            ->filter(fn ($row) => $users->has($row->user_id))
            ->map(function ($row) use ($users) {
                $row->user = $users->get($row->user_id);

                return $row;
            })
            ->values();

        return view('livewire.leaderboard', [
            'tests' => $tests,
            'quizzes' => $quizzes,
        ]);
    }
}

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
    public function index(): View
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

        return view('dashboard', compact('quizzes'));
    }
}

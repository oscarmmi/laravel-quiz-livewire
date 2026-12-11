<?php

namespace App\Livewire\Quiz;

use App\Models\Quiz;
use App\Models\Test;
use App\Models\Answer;
use App\Models\Option;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class TakeTest extends Component
{
    public Quiz $quiz;
    public Test $test;
    public array $answers = [];
    public bool $isSubmitted = false;
    public int $score = 0;

    public function mount(Test $test)
    {
        $this->test = $test;
        $this->quiz = $test->quiz->load(['questions.options', 'questions.categories']);
        
        if (Answer::where('test_id', $this->test->id)->exists()) {
            $this->isSubmitted = true;
            $this->score = $this->test->result;
        }
    }

public function submit()
{
    if ($this->isSubmitted) {
        return;
    }

    $totalScore = 0;

    $freshQuiz = Quiz::with('questions.options')->find($this->quiz->id);
    $totalQuestions = $freshQuiz->questions->count();

    foreach ($this->answers as $questionId => $answerData) {
        if (is_array($answerData)) {
            foreach ($answerData as $optionId => $isSelected) {
                if ($isSelected) {
                    $this->saveAnswer($questionId, $optionId, $totalScore);
                }
            }
        } else {
            if (is_numeric($answerData)) {
                $this->saveAnswer($questionId, $answerData, $totalScore);
            }
        }
    }

    $percentageScore = $totalQuestions > 0 ? (int) ceil(($totalScore / $totalQuestions) * 100) : 0;
    $percentageScore = min($percentageScore, 100);

    $this->test->update([
        'result' => $percentageScore,
    ]);

    $this->score = $percentageScore;
    $this->isSubmitted = true;
}

    private function saveAnswer($questionId, $optionId, &$totalScore)
    {
        $option = Option::find($optionId);
        $isCorrect = $option ? $option->correct : false;

        if ($isCorrect) {
            $totalScore++;
        }

        Answer::create([
            'user_id' => auth()->id(),
            'test_id' => $this->test->id,
            'question_id' => $questionId,
            'option_id' => $optionId,
            'correct' => $isCorrect,
        ]);
    }

    public function render()
    {
        return view('livewire.quiz.take-test');
    }
}

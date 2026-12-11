<?php

namespace App\Livewire\Quiz;

use App\Enums\QuestionType;
use App\Models\Answer;
use App\Models\Quiz;
use App\Models\Test;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class TakeTest extends Component
{
    public Quiz $quiz;
    public Test $test;
    public array $answers = [];
    public int $currentStep = 0;
    public bool $isSubmitted = false;
    public int $score = 0;

    public function mount(Test $test): void
    {
        abort_if($test->user_id !== auth()->id(), 403);

        $this->test = $test;
        $this->quiz = $test->quiz->load(['questions.options', 'questions.categories']);
        $this->isSubmitted = $test->isCompleted();
        $this->score = (int) $test->result;

        $maxStep = max($this->quiz->questions->count() - 1, 0);
        $this->currentStep = min(max((int) $test->current_step, 0), $maxStep);

        $questionTypes = $this->quiz->questions->pluck('type', 'id');

        foreach ($test->answers()->get() as $savedAnswer) {
            $questionId = $savedAnswer->question_id;
            $optionId = $savedAnswer->option_id;

            if (! $optionId) {
                continue;
            }

            if (($questionTypes[$questionId] ?? null) === QuestionType::MultiAnswer) {
                $this->answers[$questionId][$optionId] = true;
            } else {
                $this->answers[$questionId] = $optionId;
            }
        }
    }

    public function recordAnswer(int $questionId, int $optionId, bool $checked = true): void
    {
        if ($this->isSubmitted) {
            return;
        }

        $question = $this->quiz->questions->firstWhere('id', $questionId);
        $option = $question?->options->firstWhere('id', $optionId);

        if (! $question || ! $option) {
            return;
        }

        if ($question->type === QuestionType::MultiAnswer) {
            if ($checked) {
                Answer::updateOrCreate(
                    [
                        'test_id' => $this->test->id,
                        'question_id' => $questionId,
                        'option_id' => $optionId,
                    ],
                    [
                        'user_id' => auth()->id(),
                        'correct' => (bool) $option->correct,
                    ]
                );
                $this->answers[$questionId][$optionId] = true;
            } else {
                Answer::where('test_id', $this->test->id)
                    ->where('question_id', $questionId)
                    ->where('option_id', $optionId)
                    ->forceDelete();
                unset($this->answers[$questionId][$optionId]);
            }

            return;
        }

        Answer::where('test_id', $this->test->id)
            ->where('question_id', $questionId)
            ->forceDelete();

        Answer::create([
            'user_id' => auth()->id(),
            'test_id' => $this->test->id,
            'question_id' => $questionId,
            'option_id' => $optionId,
            'correct' => (bool) $option->correct,
        ]);

        $this->answers[$questionId] = $optionId;
    }

    public function setStep(int $step): void
    {
        if ($this->isSubmitted) {
            return;
        }

        $maxStep = max($this->quiz->questions->count() - 1, 0);
        $clamped = min(max($step, 0), $maxStep);

        $this->currentStep = $clamped;
        $this->test->update(['current_step' => $clamped]);
    }

    public function submit(): void
    {
        if ($this->isSubmitted) {
            return;
        }

        // Ensure any answers bound via wire:model are persisted cleanly
        foreach ($this->answers as $questionId => $answerData) {
            if (is_array($answerData)) {
                foreach ($answerData as $optionId => $isSelected) {
                    $this->recordAnswer((int) $questionId, (int) $optionId, (bool) $isSelected);
                }
            } elseif (is_numeric($answerData)) {
                $this->recordAnswer((int) $questionId, (int) $answerData, true);
            }
        }

        $freshQuiz = Quiz::with('questions.options')->find($this->quiz->id);
        $totalQuestions = $freshQuiz->questions->count();
        $savedByQuestion = $this->test->answers()->get()->groupBy('question_id');
        $totalScore = 0;

        foreach ($freshQuiz->questions as $question) {
            $questionAnswers = $savedByQuestion->get($question->id, collect());

            if ($question->type === QuestionType::MultiAnswer) {
                $correctIds = $question->options->where('correct', true)->pluck('id')->sort()->values()->all();
                $selectedIds = $questionAnswers->pluck('option_id')->map(fn ($id) => (int) $id)->sort()->values()->all();

                if (! empty($correctIds) && $correctIds === $selectedIds) {
                    $totalScore++;
                }
            } else {
                if ($questionAnswers->contains(fn ($ans) => (bool) $ans->correct)) {
                    $totalScore++;
                }
            }
        }

        $percentageScore = $totalQuestions > 0 ? (int) ceil(($totalScore / $totalQuestions) * 100) : 0;
        $percentageScore = min($percentageScore, 100);

        $this->test->update([
            'result' => $percentageScore,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $this->score = $percentageScore;
        $this->isSubmitted = true;
    }

    public function render()
    {
        return view('livewire.quiz.take-test');
    }
}

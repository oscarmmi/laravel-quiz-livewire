<?php

namespace App\Livewire\Quiz;

use App\Enums\QuestionType;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Test;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

#[Layout('layouts.app')]
class TakeTest extends Component
{
    public Quiz $quiz;
    #[Locked]
    public ?Test $test = null;
    public array $answers = [];
    public int $currentStep = 0;
    public int $timeSpent = 0;
    #[Locked]
    public bool $isSubmitted = false;
    public int $score = 0;
    public ?int $bestScore = null;

    public function mount(?Test $test = null, ?Quiz $quiz = null): void
    {
        if ($test === null) {
            $this->quiz = Quiz::availableFor()
                ->has('questions')
                ->with(['questions.options', 'questions.categories'])
                ->findOrFail($quiz?->id);

            return;
        }

        abort_if($test->user_id !== auth()->id(), 403);

        $this->test = $test;
        $this->quiz = $test->quiz->load(['questions.options', 'questions.categories']);
        $this->isSubmitted = $test->isCompleted();
        $this->score = (int) $test->result;
        $this->timeSpent = max((int) ($test->time_spent ?? 0), 0);
        $this->refreshBestScore();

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

    #[Renderless]
    public function recordAnswer(int $questionId, int $optionId, bool $checked = true): void
    {
        if ($this->isSubmitted || $this->test === null) {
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

    #[Renderless]
    public function syncTimeSpent(int $seconds): void
    {
        if ($this->isSubmitted || $this->test === null) {
            return;
        }

        $clamped = max($this->timeSpent, min($seconds, 86400 * 7));

        if ($clamped !== $this->timeSpent) {
            $this->timeSpent = $clamped;
            $this->test->update(['time_spent' => $clamped]);
        }
    }

    #[Renderless]
    public function setStep(int $step, ?int $elapsedSeconds = null): void
    {
        if ($this->isSubmitted || $this->test === null) {
            return;
        }

        $maxStep = max($this->quiz->questions->count() - 1, 0);
        $clamped = min(max($step, 0), $maxStep);

        $this->currentStep = $clamped;
        $updates = ['current_step' => $clamped];

        if ($elapsedSeconds !== null) {
            $clampedTime = max($this->timeSpent, min($elapsedSeconds, 86400 * 7));
            $this->timeSpent = $clampedTime;
            $updates['time_spent'] = $clampedTime;
        }

        $this->test->update($updates);
    }

    public function submit(?int $elapsedSeconds = null): void
    {
        if ($this->isSubmitted) {
            return;
        }

        if ($this->test === null) {
            $this->isSubmitted = true;

            return;
        }

        if ($elapsedSeconds !== null) {
            $this->timeSpent = max($this->timeSpent, min($elapsedSeconds, 86400 * 7));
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
            'time_spent' => $this->timeSpent,
            'completed_at' => now(),
        ]);

        $this->score = $percentageScore;
        $this->isSubmitted = true;
        $this->refreshBestScore();
    }

    public function retake(): void
    {
        $quizId = $this->quiz->id;

        $test = \Illuminate\Support\Facades\DB::transaction(function () use ($quizId) {
            Quiz::availableFor()->has('questions')->lockForUpdate()->findOrFail($quizId);

            $inProgress = Test::query()
                ->where('user_id', auth()->id())
                ->where('quiz_id', $quizId)
                ->where('status', 'in_progress')
                ->latest('id')
                ->first();

            if ($inProgress) {
                return $inProgress;
            }

            return Test::create([
                'user_id' => auth()->id(),
                'quiz_id' => $quizId,
                'status' => 'in_progress',
                'current_step' => 0,
                'result' => 0,
                'ip_address' => request()->ip(),
            ]);
        });

        $this->redirect(route('test.show', ['test' => $test->id], absolute: false), navigate: true);
    }

    private function refreshBestScore(): void
    {
        if ($this->test === null) {
            return;
        }

        $max = Test::query()
            ->where('user_id', auth()->id())
            ->where('quiz_id', $this->quiz->id)
            ->where('status', 'completed')
            ->max('result');

        $this->bestScore = $max !== null ? (int) $max : null;
    }

    public function getFormattedTimeSpentProperty(): string
    {
        $seconds = max($this->timeSpent, 0);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $secs);
        }

        return sprintf('%02d:%02d', $minutes, $secs);
    }

    public function render()
    {
        $orderSeed = $this->test?->id ?? 'practice-'.$this->quiz->id;

        return view('livewire.quiz.take-test', [
            'orderedOptions' => fn (Question $question) => $question->options
                ->sortBy(fn ($option) => crc32($orderSeed.'-'.$question->id.'-'.$option->id))
                ->values(),
        ]);
    }
}

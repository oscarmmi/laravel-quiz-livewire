<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuestionApiController extends Controller
{
    private const ALLOWED_TYPES = ['single-line', 'multi-line', 'unique-answer', 'multi-answer'];
    private const ALLOWED_VIDEO_STATUSES = ['pending', 'ready', 'published'];

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 50), 1), 100);

        $questions = Question::query()
            ->with(['categories:id,name', 'options:id,question_id,text,correct'])
            ->when($request->filled('category'), function ($query) use ($request) {
                $category = trim((string) $request->query('category'));

                $query->whereHas('categories', function ($q) use ($category) {
                    if (is_numeric($category)) {
                        $q->where('categories.id', (int) $category);
                    } else {
                        $q->whereRaw('LOWER(categories.name) = ?', [mb_strtolower($category)]);
                    }
                });
            })
            ->when($request->filled('version'), function ($query) use ($request) {
                $query->where('version', 'like', '%' . trim((string) $request->query('version')) . '%');
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('question_text', 'like', '%' . trim((string) $request->query('search')) . '%');
            })
            ->when($request->boolean('without_video'), function ($query) {
                $query->where(function ($q) {
                    $q->whereNull('video_url')->orWhere('video_url', '');
                });
            })
            ->when($request->boolean('has_video'), function ($query) {
                $query->whereNotNull('video_url')->where('video_url', '!=', '');
            })
            ->when($request->filled('video_status'), function ($query) use ($request) {
                $query->where('video_status', trim((string) $request->query('video_status')));
            })
            ->latest('id')
            ->paginate($perPage);

        return response()->json($questions);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->singleQuestionRules());

        $questionText = trim($validated['question_text']);

        if (Question::whereRaw('LOWER(question_text) = ?', [mb_strtolower($questionText)])->exists()) {
            return response()->json([
                'message' => 'A question with this text already exists.',
            ], 409);
        }

        $question = DB::transaction(fn () => $this->createQuestionWithRelations($validated));

        return response()->json([
            'data' => $question->load(['categories:id,name', 'options:id,question_id,text,correct']),
        ], 201);
    }

    public function bulkStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'questions' => ['required', 'array', 'min:1', 'max:50'],
            'questions.*.question_text' => ['required', 'string'],
            'questions.*.type' => ['sometimes', 'string', Rule::in(self::ALLOWED_TYPES)],
            'questions.*.version' => ['nullable', 'string', 'max:100'],
            'questions.*.code_snippet' => ['nullable', 'string'],
            'questions.*.answer_explanation' => ['nullable', 'string'],
            'questions.*.more_info_link' => ['nullable', 'url'],
            'questions.*.video_url' => ['nullable', 'url', 'max:2048'],
            'questions.*.video_status' => ['nullable', 'string', Rule::in(self::ALLOWED_VIDEO_STATUSES)],
            'questions.*.categories' => ['required', 'array', 'min:1'],
            'questions.*.categories.*' => ['required'],
            'questions.*.options' => ['required', 'array', 'min:1', 'max:6'],
            'questions.*.options.*.text' => ['required', 'string'],
            'questions.*.options.*.correct' => ['required', 'boolean'],
        ]);

        $created = [];
        $skipped = [];

        DB::transaction(function () use ($validated, &$created, &$skipped) {
            foreach ($validated['questions'] as $item) {
                $questionText = trim($item['question_text']);

                if (Question::whereRaw('LOWER(question_text) = ?', [mb_strtolower($questionText)])->exists()) {
                    $skipped[] = $questionText;
                    continue;
                }

                $question = $this->createQuestionWithRelations($item);
                $created[] = $question->load(['categories:id,name', 'options:id,question_id,text,correct']);
            }
        });

        return response()->json([
            'created_count' => count($created),
            'skipped_count' => count($skipped),
            'created' => $created,
            'skipped' => $skipped,
        ], 201);
    }

    public function update(Request $request, Question $question): JsonResponse
    {
        $validated = $request->validate([
            'question_text' => ['sometimes', 'required', 'string'],
            'type' => ['sometimes', 'string', Rule::in(self::ALLOWED_TYPES)],
            'version' => ['sometimes', 'nullable', 'string', 'max:100'],
            'code_snippet' => ['sometimes', 'nullable', 'string'],
            'answer_explanation' => ['sometimes', 'nullable', 'string'],
            'more_info_link' => ['sometimes', 'nullable', 'url'],
            'video_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'video_status' => ['sometimes', 'nullable', 'string', Rule::in(self::ALLOWED_VIDEO_STATUSES)],
        ]);

        if (array_key_exists('question_text', $validated)) {
            $validated['question_text'] = trim($validated['question_text']);
        }

        if (array_key_exists('version', $validated)) {
            $validated['version'] = isset($validated['version']) && trim((string) $validated['version']) !== ''
                ? trim((string) $validated['version'])
                : null;
        }

        if (array_key_exists('video_url', $validated)) {
            $validated['video_url'] = isset($validated['video_url']) && trim((string) $validated['video_url']) !== ''
                ? trim((string) $validated['video_url'])
                : null;

            if ($validated['video_url'] !== null && ! array_key_exists('video_status', $validated)) {
                $validated['video_status'] = 'published';
            }
        }

        $question->update($validated);

        return response()->json([
            'data' => $question->fresh()->load(['categories:id,name', 'options:id,question_id,text,correct']),
        ]);
    }

    private function singleQuestionRules(): array
    {
        return [
            'question_text' => ['required', 'string'],
            'type' => ['sometimes', 'string', Rule::in(self::ALLOWED_TYPES)],
            'version' => ['nullable', 'string', 'max:100'],
            'code_snippet' => ['nullable', 'string'],
            'answer_explanation' => ['nullable', 'string'],
            'more_info_link' => ['nullable', 'url'],
            'video_url' => ['nullable', 'url', 'max:2048'],
            'video_status' => ['nullable', 'string', Rule::in(self::ALLOWED_VIDEO_STATUSES)],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['required'],
            'options' => ['required', 'array', 'min:1', 'max:6'],
            'options.*.text' => ['required', 'string'],
            'options.*.correct' => ['required', 'boolean'],
        ];
    }

    private function createQuestionWithRelations(array $data): Question
    {
        $question = Question::create([
            'question_text' => trim($data['question_text']),
            'type' => $data['type'] ?? 'unique-answer',
            'version' => isset($data['version']) && trim((string) $data['version']) !== ''
                ? trim((string) $data['version'])
                : null,
            'code_snippet' => $data['code_snippet'] ?? null,
            'answer_explanation' => $data['answer_explanation'] ?? null,
            'more_info_link' => $data['more_info_link'] ?? null,
            'video_url' => isset($data['video_url']) && trim((string) $data['video_url']) !== ''
                ? trim((string) $data['video_url'])
                : null,
            'video_status' => $data['video_status'] ?? (
                isset($data['video_url']) && trim((string) $data['video_url']) !== '' ? 'published' : null
            ),
        ]);

        $categoryIds = [];
        foreach ($data['categories'] as $item) {
            if (is_numeric($item) && Category::whereKey((int) $item)->exists()) {
                $categoryIds[] = (int) $item;
                continue;
            }

            $category = Category::firstOrCreate(['name' => trim((string) $item)]);
            $categoryIds[] = $category->id;
        }

        $question->categories()->sync(array_values(array_unique($categoryIds)));

        foreach ($data['options'] as $option) {
            $question->options()->create([
                'text' => trim((string) $option['text']),
                'correct' => (bool) $option['correct'],
            ]);
        }

        return $question;
    }
}

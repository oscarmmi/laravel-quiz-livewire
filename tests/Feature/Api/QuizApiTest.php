<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'test-secret-api-token';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.quiz_api.token' => $this->token]);
    }

    public function test_api_requires_valid_bearer_token(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();

        $this->withToken('wrong-token')
            ->getJson('/api/categories')
            ->assertUnauthorized();
    }

    public function test_can_list_and_create_categories(): void
    {
        $this->withToken($this->token)
            ->postJson('/api/categories', ['name' => 'React'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'React')
            ->assertJsonPath('created', true);

        $this->withToken($this->token)
            ->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'React')
            ->assertJsonPath('data.0.questions_count', 0);
    }

    public function test_can_create_filter_and_prevent_duplicate_questions(): void
    {
        $payload = [
            'question_text' => 'Which hook replaces useFormState in React 19?',
            'type' => 'unique-answer',
            'version' => 'React 19',
            'answer_explanation' => 'React 19 renamed useFormState to useActionState.',
            'categories' => ['React'],
            'options' => [
                ['text' => 'useActionState', 'correct' => true],
                ['text' => 'useReducerState', 'correct' => false],
                ['text' => 'useSubmit', 'correct' => false],
            ],
        ];

        $this->withToken($this->token)
            ->postJson('/api/questions', $payload)
            ->assertCreated()
            ->assertJsonPath('data.version', 'React 19')
            ->assertJsonCount(3, 'data.options');

        // Duplicate rejected
        $this->withToken($this->token)
            ->postJson('/api/questions', $payload)
            ->assertStatus(409);

        // Filter by category and version
        $this->withToken($this->token)
            ->getJson('/api/questions?category=React&version=React+19')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.question_text', $payload['question_text']);
    }

    public function test_bulk_store_creates_new_and_skips_duplicates(): void
    {
        Category::create(['name' => 'MySQL']);

        $questions = [
            [
                'question_text' => 'Which storage engine is the default in MySQL 8.0?',
                'version' => 'MySQL 8.0',
                'categories' => ['MySQL'],
                'options' => [
                    ['text' => 'InnoDB', 'correct' => true],
                    ['text' => 'MyISAM', 'correct' => false],
                ],
            ],
            [
                'question_text' => 'Which statement inspects the query execution plan in MySQL?',
                'version' => 'MySQL 8.0',
                'categories' => ['MySQL'],
                'options' => [
                    ['text' => 'EXPLAIN', 'correct' => true],
                    ['text' => 'DESCRIBE PLAN', 'correct' => false],
                ],
            ],
        ];

        // First bulk insert: 2 created, 0 skipped
        $this->withToken($this->token)
            ->postJson('/api/questions/bulk', ['questions' => $questions])
            ->assertCreated()
            ->assertJsonPath('created_count', 2)
            ->assertJsonPath('skipped_count', 0);

        // Second bulk insert with same questions: 0 created, 2 skipped
        $this->withToken($this->token)
            ->postJson('/api/questions/bulk', ['questions' => $questions])
            ->assertCreated()
            ->assertJsonPath('created_count', 0)
            ->assertJsonPath('skipped_count', 2);
    }

    public function test_can_update_existing_question_metadata(): void
    {
        $createResponse = $this->withToken($this->token)
            ->postJson('/api/questions', [
                'question_text' => 'What does Object.freeze() do in JavaScript?',
                'version' => 'ES2024',
                'answer_explanation' => 'Initial explanation.',
                'categories' => ['JavaScript'],
                'options' => [
                    ['text' => 'Prevents adding, removing, or modifying properties', 'correct' => true],
                    ['text' => 'Deeply clones the object', 'correct' => false],
                ],
            ])
            ->assertCreated();

        $questionId = $createResponse->json('data.id');

        $this->withToken($this->token)
            ->patchJson("/api/questions/{$questionId}", [
                'answer_explanation' => 'Object.freeze() makes an object shallowly immutable.',
                'more_info_link' => 'https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Global_Objects/Object/freeze',
            ])
            ->assertOk()
            ->assertJsonPath('data.answer_explanation', 'Object.freeze() makes an object shallowly immutable.')
            ->assertJsonPath('data.more_info_link', 'https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Global_Objects/Object/freeze');
    }

    public function test_can_attach_and_filter_question_video_explanations(): void
    {
        $first = $this->withToken($this->token)
            ->postJson('/api/questions', [
                'question_text' => 'What is a closure in JavaScript?',
                'categories' => ['JavaScript'],
                'options' => [
                    ['text' => 'A function bundled with its lexical scope', 'correct' => true],
                    ['text' => 'A syntax error', 'correct' => false],
                ],
            ])
            ->assertCreated();

        $second = $this->withToken($this->token)
            ->postJson('/api/questions', [
                'question_text' => 'What is hoisting in JavaScript?',
                'categories' => ['JavaScript'],
                'options' => [
                    ['text' => 'Moving declarations to the top of scope during compilation', 'correct' => true],
                    ['text' => 'Deleting unused variables', 'correct' => false],
                ],
            ])
            ->assertCreated();

        $firstId = $first->json('data.id');
        $secondId = $second->json('data.id');

        $this->withToken($this->token)
            ->patchJson("/api/questions/{$firstId}", [
                'video_url' => 'https://www.youtube.com/shorts/dQw4w9WgXcQ',
            ])
            ->assertOk()
            ->assertJsonPath('data.video_url', 'https://www.youtube.com/shorts/dQw4w9WgXcQ')
            ->assertJsonPath('data.video_status', 'published');

        $this->withToken($this->token)
            ->getJson('/api/questions?without_video=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $secondId);

        $this->withToken($this->token)
            ->getJson('/api/questions?has_video=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $firstId);

        $question = \App\Models\Question::findOrFail($firstId);
        $this->assertTrue($question->hasVideo());
        $this->assertSame('dQw4w9WgXcQ', $question->youtubeVideoId());
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0', $question->videoEmbedUrl());
    }
}

<?php

namespace Tests\Unit;

use App\Models\Lesson;
use App\Services\KeywordLessonChunkRetriever;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class KeywordLessonChunkRetrieverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_it_returns_only_matching_chunks_from_unlocked_lessons(): void
    {
        $unlocked = $this->lesson('unlocked', 'Human review checks whether an AI output is accurate.');
        $locked = $this->lesson('locked', 'A different topic discusses weather forecasts and rainfall.');

        $results = app(KeywordLessonChunkRetriever::class)->retrieve('How does human review check AI output?', [$unlocked]);

        $this->assertNotEmpty($results);
        $this->assertSame('Unlocked lesson', $results[0]['lesson_title']);
        $this->assertStringContainsString('Human review', $results[0]['text']);
        $this->assertNotContains($locked->title, array_column($results, 'lesson_title'));
    }

    public function test_it_returns_no_chunks_when_the_query_has_no_lesson_match(): void
    {
        $lesson = $this->lesson('lesson', 'AI systems use data to recognize patterns and produce outputs.');

        $this->assertSame(
            [],
            app(KeywordLessonChunkRetriever::class)->retrieve('What is the weather tomorrow?', [$lesson])
        );
    }

    public function test_ai_abbreviation_retrieves_artificial_intelligence_lesson_content(): void
    {
        $lesson = $this->lesson(
            'ai',
            'Artificial intelligence is a field that builds systems to perform tasks associated with human intelligence.'
        );

        $results = app(KeywordLessonChunkRetriever::class)->retrieve('What is AI all about?', [$lesson]);

        $this->assertNotEmpty($results);
        $this->assertSame('Ai lesson', $results[0]['lesson_title']);
    }

    public function test_content_changes_use_a_new_cached_chunk_version(): void
    {
        $lesson = $this->lesson('versioned', 'Machine learning identifies patterns from examples.');
        $retriever = app(KeywordLessonChunkRetriever::class);

        $this->assertNotEmpty($retriever->retrieve('machine learning patterns', [$lesson]));

        $lesson->content = [['type' => 'paragraph', 'text' => 'Human review checks an AI output.']];

        $this->assertSame([], $retriever->retrieve('machine learning patterns', [$lesson]));
    }

    public function test_chunks_are_balanced_to_about_two_hundred_words(): void
    {
        $lesson = $this->lesson('long', implode(' ', array_fill(0, 451, 'pattern')));
        $chunks = app(KeywordLessonChunkRetriever::class)->retrieve('pattern', [$lesson]);
        $wordCounts = array_map(
            fn (array $chunk): int => count(preg_split('/\s+/', trim($chunk['text']))),
            $chunks
        );

        $this->assertCount(3, $chunks);
        $this->assertContainsOnly('int', $wordCounts);
        $this->assertGreaterThanOrEqual(150, min($wordCounts));
        $this->assertLessThanOrEqual(250, max($wordCounts));
    }

    private function lesson(string $id, string $text): Lesson
    {
        $lesson = new Lesson([
            'title' => ucfirst($id).' lesson',
            'content' => [['type' => 'paragraph', 'text' => $text]],
        ]);
        $lesson->setAttribute('id', $id);

        return $lesson;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Services\GeminiLessonAssistant;
use App\Services\LessonAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonAssistantController extends Controller
{
    private const OUTSIDE = [
        'en' => 'I can only help with the lessons you have unlocked in this course.',
        'tl' => 'Makakatulong lang ako sa mga lesson na na-unlock mo sa course na ito.',
    ];

    private const PARTLY_OUTSIDE = [
        'en' => "I can't help with the rest of your message because it is outside your lessons.",
        'tl' => 'Hindi ko matutulungan ang iba pa sa mensahe mo dahil labas ito sa mga lesson mo.',
    ];

    private const PERSONAL = 'Please remove email addresses and ID or phone numbers, then ask again.';

    private const HISTORY_TURNS = 3;

    public function __invoke(Request $request, Lesson $lesson, GeminiLessonAssistant $gemini): JsonResponse
    {
        $question = $request->validate(['question' => ['required', 'string', 'max:1000']])['question'];
        $user = $request->user();

        abort_unless($user->enrollments()->where('course_id', $lesson->course_id)->exists(), 403);

        $modules = $lesson->course->modules()->orderBy('order')->orderBy('id')->with('lessons')->get();
        $lessons = $modules->flatMap->lessons;
        $passed = LessonProgress::where('user_id', $user->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->where('quiz_passed', true)
            ->pluck('lesson_id')
            ->flip();
        $unlockedIds = LessonAccess::unlocked($modules, fn ($id) => $passed->has($id))['lessons'];

        abort_unless(in_array($lesson->id, $unlockedIds, true), 403);

        // Keep personal details from leaving the server.
        if (preg_match('/[\w.+-]+@[\w-]+\.\w+|\d{7,}/', $question)) {
            return response()->json(['answer' => self::PERSONAL, 'sources' => []]);
        }

        $unlocked = $lessons->whereIn('id', $unlockedIds);
        $context = $unlocked->map(fn (Lesson $l) => sprintf(
            "### %s%s\n%s",
            $l->title,
            $l->id === $lesson->id ? ' (the trainee is reading this one)' : '',
            $this->text($l->content ?? []),
        ))->implode("\n\n");

        // History stays on the server so the browser can't forge earlier replies.
        $historyKey = "lesson_assistant.{$lesson->id}";
        $history = $request->session()->get($historyKey, []);

        $result = $gemini->ask($context, $question, $history);

        if ($result === null) {
            return response()->json(['message' => 'The lesson assistant is unavailable right now. Please try again.'], 503);
        }

        // Show an answer only if it names a lesson this trainee really has open.
        $sources = array_values(array_intersect($unlocked->pluck('title')->all(), $result['sources']));

        if (! $result['covered'] || $result['answer'] === '' || $sources === []) {
            return response()->json(['answer' => self::OUTSIDE[$result['language']], 'sources' => []]);
        }

        $answer = $result['answer'];
        $request->session()->put($historyKey, array_slice(
            [...$history, ['question' => $question, 'answer' => $answer]],
            -self::HISTORY_TURNS,
        ));

        if ($result['has_other']) {
            $answer .= "\n\n".self::PARTLY_OUTSIDE[$result['language']];
        }

        return response()->json(['answer' => $answer, 'sources' => $sources]);
    }

    /** The readable text of a lesson's content blocks. */
    private function text(array $blocks): string
    {
        return collect($blocks)->map(fn (array $block) => match ($block['type'] ?? null) {
            'heading', 'paragraph', 'callout' => (string) ($block['text'] ?? ''),
            'bullet_list' => collect($block['items'] ?? [])
                ->map(fn ($item) => '- '.trim(($item['bold'] ?? '').' '.($item['text'] ?? '')))
                ->implode("\n"),
            default => '',
        })->map(fn (string $text) => trim(strip_tags($text)))->filter()->implode("\n");
    }
}

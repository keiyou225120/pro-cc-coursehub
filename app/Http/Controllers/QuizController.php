<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Option;
use App\Models\Quiz;
use App\Models\Submission;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function show(Course $course, Quiz $quiz)
    {
        $this->authorize('view', $course);

        if ($quiz->isPassedBy(auth()->user())) {
            return redirect()->route('courses.quizzes.result', [$course, $quiz])
                ->with('error', '合格済みの小テストは再受験できません。');
        }

        $quiz->load('questions.options');

        return view('quizzes.show', compact('course', 'quiz'));
    }

    public function submit(Request $request, Course $course, Quiz $quiz)
    {
        $this->authorize('submit', [Submission::class, $quiz, $course]);

        $answers = $request->input('answers', []);

        $correctCount = 0;
        foreach ($quiz->questions as $question) {
            $userAnswer = collect($answers)->firstWhere('question_id', $question->id);
            $selectedOption = Option::find($userAnswer['option_id'] ?? null);
            if ($selectedOption && $selectedOption->is_correct) {
                $correctCount++;
            }
        }

        $score = $quiz->questions->isEmpty()
            ? 0
            : (int) round($correctCount / $quiz->questions->count() * 100);

        $submission = Submission::create([
            'user_id' => auth()->id(),
            'quiz_id' => $quiz->id,
            'score' => $score,
            'answers' => $answers,
            'submitted_at' => now(),
        ]);

        return redirect()->route('courses.quizzes.result', [$course, $quiz]);
    }

    public function result(Course $course, Quiz $quiz)
    {
        $this->authorize('view', $course);

        $quiz->load('questions.options');

        $submissions = Submission::where('user_id', auth()->id())
            ->where('quiz_id', $quiz->id)
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        abort_if($submissions->isEmpty(), 404);

        $submission = $submissions->first();

        return view('quizzes.result', compact('course', 'quiz', 'submission', 'submissions'));
    }
}

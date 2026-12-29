<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizSubmitTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create(['role' => 'student']);
        $this->course = Course::factory()->create(['status' => 'published']);
        $chapter = Chapter::factory()->create(['course_id' => $this->course->id]);
        $lesson = Lesson::factory()->create(['chapter_id' => $chapter->id]);
        $this->quiz = Quiz::factory()->create(['lesson_id' => $lesson->id]);
        Enrollment::factory()->create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'active',
        ]);
    }

    public function test_score_is_100_when_all_answers_are_correct(): void
    {
        $answers = [];
        foreach (range(1, 3) as $order) {
            [$question, $correctOption] = $this->createQuestion($order);
            $answers[] = ['question_id' => $question->id, 'option_id' => $correctOption->id];
        }

        $this->assertSubmittedScore($answers, 100);
    }

    public function test_unanswered_questions_are_counted_as_incorrect(): void
    {
        [$first, $firstCorrect] = $this->createQuestion(1);
        [$second, $secondCorrect] = $this->createQuestion(2);
        [$third] = $this->createQuestion(3);

        $this->assertSubmittedScore([
            ['question_id' => $first->id, 'option_id' => $firstCorrect->id],
            ['question_id' => $second->id, 'option_id' => $secondCorrect->id],
            ['question_id' => $third->id],
        ], 67);
    }

    public function test_score_is_0_when_all_questions_are_unanswered(): void
    {
        $answers = [];
        foreach (range(1, 3) as $order) {
            [$question] = $this->createQuestion($order);
            $answers[] = ['question_id' => $question->id];
        }

        $this->assertSubmittedScore($answers, 0);
    }

    public function test_quiz_without_questions_can_be_submitted(): void
    {
        $this->assertSubmittedScore([], 0);
    }

    /**
     * @return array{0: Question, 1: Option} 問題と、その正解の選択肢
     */
    private function createQuestion(int $order): array
    {
        $question = Question::factory()->create(['quiz_id' => $this->quiz->id, 'order' => $order]);
        $correctOption = Option::factory()->create(['question_id' => $question->id, 'is_correct' => true]);
        Option::factory()->create(['question_id' => $question->id, 'is_correct' => false]);

        return [$question, $correctOption];
    }

    private function assertSubmittedScore(array $answers, int $expectedScore): void
    {
        $resultUrl = route('courses.quizzes.result', [$this->course, $this->quiz]);

        $this->actingAs($this->student)
            ->post(route('courses.quizzes.submit', [$this->course, $this->quiz]), ['answers' => $answers])
            ->assertRedirect($resultUrl);

        $this->assertDatabaseCount('submissions', 1);
        $this->assertSame($expectedScore, Submission::first()->score);

        $this->get($resultUrl)->assertOk();
    }
}

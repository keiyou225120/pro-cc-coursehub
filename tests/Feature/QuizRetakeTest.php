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

class QuizRetakeTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private Course $course;
    private Quiz $quiz;
    private Question $question;
    private Option $correctOption;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->student = User::factory()->student()->create();
        $this->course = Course::factory()->create();
        $chapter = Chapter::factory()->create(['course_id' => $this->course->id]);
        $lesson = Lesson::factory()->create(['chapter_id' => $chapter->id]);
        $this->quiz = Quiz::factory()->create(['lesson_id' => $lesson->id, 'passing_score' => 70]);
        $this->question = Question::factory()->create(['quiz_id' => $this->quiz->id]);
        $this->correctOption = Option::factory()->create([
            'question_id' => $this->question->id,
            'is_correct' => true,
        ]);
    }

    private function enroll(string $status = 'active'): void
    {
        Enrollment::factory()->create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => $status,
        ]);
    }

    private function createSubmission(int $score, array $attributes = []): Submission
    {
        return Submission::factory()->create(array_merge([
            'user_id' => $this->student->id,
            'quiz_id' => $this->quiz->id,
            'score' => $score,
        ], $attributes));
    }

    private function submitAnswer(?Course $course = null)
    {
        return $this->actingAs($this->student)->post(
            route('courses.quizzes.submit', [$course ?? $this->course, $this->quiz]),
            ['answers' => [['question_id' => $this->question->id, 'option_id' => $this->correctOption->id]]]
        );
    }

    private function viewResult()
    {
        return $this->actingAs($this->student)
            ->get(route('courses.quizzes.result', [$this->course, $this->quiz]));
    }

    public function test_student_can_take_quiz_for_the_first_time(): void
    {
        $this->enroll();

        $this->submitAnswer()->assertRedirect(route('courses.quizzes.result', [$this->course, $this->quiz]));

        $this->assertDatabaseHas('submissions', [
            'user_id' => $this->student->id,
            'quiz_id' => $this->quiz->id,
            'score' => 100,
        ]);
    }

    public function test_student_can_retake_after_failing_any_number_of_times(): void
    {
        $this->enroll();
        $this->createSubmission(0);
        $this->createSubmission(69);

        $this->submitAnswer()->assertRedirect(route('courses.quizzes.result', [$this->course, $this->quiz]));

        $this->assertDatabaseCount('submissions', 3);
    }

    public function test_student_with_completed_enrollment_cannot_submit(): void
    {
        $this->enroll('completed');
        $this->createSubmission(0);

        $this->submitAnswer()->assertForbidden();

        $this->assertDatabaseCount('submissions', 1);
        $this->viewResult()->assertOk()->assertDontSee('再受験する');
    }

    public function test_student_cannot_retake_after_passing(): void
    {
        $this->enroll();
        $this->createSubmission(70);

        $this->submitAnswer()->assertForbidden();

        $this->assertDatabaseCount('submissions', 1);
        $this->assertFalse($this->student->can('submit', [Submission::class, $this->quiz, $this->course]));
    }

    public function test_passed_student_is_redirected_from_quiz_form(): void
    {
        $this->enroll();
        $this->createSubmission(100);

        $this->actingAs($this->student)
            ->get(route('courses.quizzes.show', [$this->course, $this->quiz]))
            ->assertRedirect(route('courses.quizzes.result', [$this->course, $this->quiz]))
            ->assertSessionHas('error');
    }

    public function test_unenrolled_student_cannot_submit(): void
    {
        $this->submitAnswer()->assertForbidden();

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_cancelled_student_cannot_submit(): void
    {
        $this->enroll('cancelled');

        $this->submitAnswer()->assertForbidden();
    }

    public function test_student_cannot_submit_through_another_course(): void
    {
        $otherCourse = Course::factory()->create(['category_id' => $this->course->category_id]);
        Enrollment::factory()->create(['user_id' => $this->student->id, 'course_id' => $otherCourse->id]);

        $this->submitAnswer($otherCourse)->assertForbidden();

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_result_returns_404_without_own_submission(): void
    {
        $this->enroll();
        $this->createSubmission(80, ['user_id' => User::factory()->student()->create()->id]);

        $this->viewResult()->assertNotFound();
    }

    public function test_result_lists_own_history_newest_first(): void
    {
        $this->enroll();
        $this->createSubmission(40, ['submitted_at' => '2026-01-02 10:00:00']);
        $this->createSubmission(20, ['submitted_at' => '2026-01-01 09:00:00']);
        $this->createSubmission(55, ['user_id' => User::factory()->student()->create()->id]);

        $response = $this->viewResult();

        $response->assertOk()->assertSeeInOrder(['受験履歴', '2026/01/02 10:00', '40%', '2026/01/01 09:00', '20%']);
        $response->assertDontSee('55%');
        $response->assertSee('再受験する');
    }

    public function test_result_hides_retake_button_after_passing(): void
    {
        $this->enroll();
        $this->createSubmission(80);

        $this->viewResult()->assertOk()->assertDontSee('再受験する');
    }
}

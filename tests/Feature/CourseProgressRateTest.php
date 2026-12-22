<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseProgressRateTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->student()->create();
        $this->course = Course::factory()->create();
    }

    public function test_progress_rate_is_100_when_all_published_lessons_are_completed(): void
    {
        [$firstChapter, $secondChapter] = Chapter::factory()->count(2)->create(['course_id' => $this->course->id]);
        $publishedLessons = Lesson::factory()->count(2)->create(['chapter_id' => $firstChapter->id])
            ->push(Lesson::factory()->create(['chapter_id' => $secondChapter->id]));
        Lesson::factory()->unpublished()->create(['chapter_id' => $secondChapter->id]);

        foreach ($publishedLessons as $lesson) {
            $this->completeLesson($lesson);
        }

        $this->assertSame(100, $this->course->getProgressRate($this->student->id));
    }

    public function test_progress_rate_counts_only_completed_published_lessons(): void
    {
        [$firstChapter, $secondChapter] = Chapter::factory()->count(2)->create(['course_id' => $this->course->id]);
        $completedLesson = Lesson::factory()->create(['chapter_id' => $firstChapter->id]);
        $inProgressLesson = Lesson::factory()->create(['chapter_id' => $firstChapter->id]);
        $notStartedLesson = Lesson::factory()->create(['chapter_id' => $secondChapter->id]);
        $unpublishedLesson = Lesson::factory()->unpublished()->create(['chapter_id' => $secondChapter->id]);

        $this->completeLesson($completedLesson);
        // 公開中に完了し、後から非公開になったレッスンは数えない
        $this->completeLesson($unpublishedLesson);
        LessonProgress::factory()->inProgress()->create([
            'user_id' => $this->student->id,
            'lesson_id' => $inProgressLesson->id,
        ]);
        LessonProgress::factory()->notStarted()->create([
            'user_id' => $this->student->id,
            'lesson_id' => $notStartedLesson->id,
        ]);

        // 公開 3 件中 1 件完了
        $this->assertSame(33, $this->course->getProgressRate($this->student->id));
    }

    public function test_progress_rate_is_0_when_course_has_no_lessons(): void
    {
        Chapter::factory()->create(['course_id' => $this->course->id]);

        $this->assertSame(0, $this->course->getProgressRate($this->student->id));
    }

    private function completeLesson(Lesson $lesson): void
    {
        LessonProgress::factory()->create([
            'user_id' => $this->student->id,
            'lesson_id' => $lesson->id,
        ]);
    }
}

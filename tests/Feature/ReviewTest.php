<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $coach;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->coach = User::factory()->create(['role' => 'coach']);
        $this->student = User::factory()->create(['role' => 'student']);
        $this->course = Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => Category::factory()->create()->id,
            'status' => 'published',
        ]);
    }

    public function test_student_who_completed_course_can_post_review(): void
    {
        $this->completeCourse();

        $response = $this->actingAs($this->student)->post("/courses/{$this->course->id}/reviews", [
            'rating' => 4,
            'comment' => 'とても分かりやすいコースでした。',
        ]);

        $response->assertRedirect("/courses/{$this->course->id}");
        $this->assertDatabaseHas('reviews', [
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'course_title' => $this->course->title,
            'rating' => 4,
            'comment' => 'とても分かりやすいコースでした。',
        ]);
    }

    public function test_student_can_post_review_without_comment(): void
    {
        $this->completeCourse();

        $response = $this->actingAs($this->student)->post("/courses/{$this->course->id}/reviews", [
            'rating' => 5,
        ]);

        $response->assertRedirect("/courses/{$this->course->id}");
        $this->assertDatabaseHas('reviews', [
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'rating' => 5,
            'comment' => null,
        ]);
    }

    public function test_student_with_active_enrollment_cannot_post_review(): void
    {
        Enrollment::factory()->create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->student)->post("/courses/{$this->course->id}/reviews", [
            'rating' => 4,
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_coach_cannot_post_review(): void
    {
        $response = $this->actingAs($this->coach)->post("/courses/{$this->course->id}/reviews", [
            'rating' => 4,
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_student_cannot_post_second_review_for_same_course(): void
    {
        $this->completeCourse();
        Review::factory()->create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
        ]);

        $response = $this->actingAs($this->student)->post("/courses/{$this->course->id}/reviews", [
            'rating' => 4,
        ]);

        $response->assertRedirect("/courses/{$this->course->id}");
        $response->assertSessionHas('error', 'このコースには既にレビューを投稿しています。');
        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_review_rating_below_one_is_rejected(): void
    {
        $this->completeCourse();

        $response = $this->actingAs($this->student)->post("/courses/{$this->course->id}/reviews", [
            'rating' => 0,
        ]);

        $response->assertSessionHasErrors('rating');
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_review_rating_above_five_is_rejected(): void
    {
        $this->completeCourse();

        $response = $this->actingAs($this->student)->post("/courses/{$this->course->id}/reviews", [
            'rating' => 6,
        ]);

        $response->assertSessionHasErrors('rating');
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_course_detail_shows_review_list(): void
    {
        $reviewer = User::factory()->create(['role' => 'student', 'name' => '投稿した受講生']);
        Review::factory()->create([
            'user_id' => $reviewer->id,
            'course_id' => $this->course->id,
            'comment' => '一覧に表示されるコメントです。',
        ]);

        $response = $this->actingAs($this->student)->get("/courses/{$this->course->id}");

        $response->assertStatus(200);
        $response->assertSee('投稿した受講生');
        $response->assertSee('一覧に表示されるコメントです。');
    }

    private function completeCourse(): void
    {
        Enrollment::factory()->completed()->create([
            'user_id' => $this->student->id,
            'course_id' => $this->course->id,
        ]);
    }
}

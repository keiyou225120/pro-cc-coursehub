<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Tag;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    private User $coach;
    private User $student;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->coach = User::factory()->create(['role' => 'coach']);
        $this->student = User::factory()->create(['role' => 'student']);
        $this->category = Category::factory()->create();
    }

    public function test_student_can_view_course_list(): void
    {
        $course = Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
            'status' => 'published',
        ]);

        $response = $this->actingAs($this->student)->get('/courses');

        $response->assertStatus(200);
        $response->assertSee($course->title);
    }

    public function test_student_can_view_published_course(): void
    {
        $course = Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
            'status' => 'published',
        ]);

        $response = $this->actingAs($this->student)->get("/courses/{$course->id}");

        $response->assertStatus(200);
        $response->assertSee($course->title);
    }

    public function test_admin_can_view_draft_course(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $course = Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($admin)->get("/courses/{$course->id}");

        $response->assertStatus(200);
        $response->assertSee($course->title);
    }

    public function test_coach_can_view_own_draft_course(): void
    {
        $course = Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->coach)->get("/courses/{$course->id}");

        $response->assertStatus(200);
        $response->assertSee($course->title);
    }

    public function test_coach_cannot_view_other_coaches_draft_course(): void
    {
        $otherCoach = User::factory()->create(['role' => 'coach']);
        $course = Course::factory()->create([
            'user_id' => $otherCoach->id,
            'category_id' => $this->category->id,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->coach)->get("/courses/{$course->id}");

        $response->assertStatus(403);
    }

    public function test_student_cannot_view_draft_course(): void
    {
        $course = Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->student)->get("/courses/{$course->id}");

        $response->assertStatus(403);
    }

    public function test_student_cannot_view_archived_course(): void
    {
        $course = Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
            'status' => 'archived',
        ]);

        $response = $this->actingAs($this->student)->get("/courses/{$course->id}");

        $response->assertStatus(403);
    }

    public function test_coach_can_create_course(): void
    {
        $tags = Tag::factory()->count(2)->create();

        $response = $this->actingAs($this->coach)->post('/coach/courses', [
            'title' => 'テストコース',
            'category_id' => $this->category->id,
            'description' => 'テストコースの説明文です。',
            'difficulty' => 'beginner',
            'status' => 'draft',
            'tags' => $tags->pluck('id')->toArray(),
        ]);

        $response->assertRedirect('/coach/courses');
        $this->assertDatabaseHas('courses', [
            'title' => 'テストコース',
            'user_id' => $this->coach->id,
        ]);
    }

    public function test_coach_can_update_course(): void
    {
        $course = Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->coach)->put("/coach/courses/{$course->id}", [
            'title' => '更新されたタイトル',
            'category_id' => $this->category->id,
            'description' => '更新された説明文です。',
            'difficulty' => 'intermediate',
            'status' => 'published',
        ]);

        $response->assertRedirect('/coach/courses');
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'title' => '更新されたタイトル',
        ]);
    }

    public function test_coach_can_delete_own_course(): void
    {
        $course = Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->coach)->delete("/coach/courses/{$course->id}");

        $response->assertRedirect('/coach/courses');
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_coach_cannot_delete_other_coaches_course(): void
    {
        $otherCoach = User::factory()->create(['role' => 'coach']);
        $course = Course::factory()->create([
            'user_id' => $otherCoach->id,
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->coach)->delete("/coach/courses/{$course->id}");

        $response->assertStatus(403);
    }

    public function test_student_cannot_create_course(): void
    {
        $response = $this->actingAs($this->student)->get('/coach/courses/create');

        $response->assertStatus(403);
    }

    public function test_guest_cannot_store_course(): void
    {
        $response = $this->post('/coach/courses', $this->validCoursePayload());

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_student_cannot_store_course(): void
    {
        $response = $this->actingAs($this->student)
            ->post('/coach/courses', $this->validCoursePayload());

        $response->assertForbidden();
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_admin_cannot_store_course(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->post('/coach/courses', $this->validCoursePayload());

        $response->assertForbidden();
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_store_ignores_user_id_in_request(): void
    {
        $otherCoach = User::factory()->create(['role' => 'coach']);

        $response = $this->actingAs($this->coach)->post('/coach/courses', [
            ...$this->validCoursePayload(),
            'user_id' => $otherCoach->id,
        ]);

        $response->assertRedirect('/coach/courses');
        $this->assertDatabaseHas('courses', [
            'title' => 'テストコース',
            'user_id' => $this->coach->id,
        ]);
        $this->assertDatabaseMissing('courses', ['user_id' => $otherCoach->id]);
    }

    /**
     * @dataProvider invalidCourseInputProvider
     */
    public function test_store_rejects_invalid_input(string $field, mixed $value, string $errorKey): void
    {
        Storage::fake('public');
        $payload = $this->validCoursePayload();
        $payload[$field] = $value instanceof Closure ? $value() : $value;

        $response = $this->actingAs($this->coach)
            ->from('/coach/courses/create')
            ->post('/coach/courses', $payload);

        $response->assertRedirect('/coach/courses/create');
        $response->assertSessionHasErrors($errorKey);
        $this->assertDatabaseCount('courses', 0);
    }

    public static function invalidCourseInputProvider(): array
    {
        return [
            'title is missing' => ['title', null, 'title'],
            'title is 256 characters' => ['title', str_repeat('あ', 256), 'title'],
            'category_id is missing' => ['category_id', null, 'category_id'],
            'category_id does not exist' => ['category_id', 999999, 'category_id'],
            'description is missing' => ['description', null, 'description'],
            'difficulty is missing' => ['difficulty', null, 'difficulty'],
            'difficulty is unknown' => ['difficulty', 'expert', 'difficulty'],
            'status is missing' => ['status', null, 'status'],
            'status is archived' => ['status', 'archived', 'status'],
            'image is not an image' => ['image', fn () => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'), 'image'],
            'image is webp' => ['image', fn () => UploadedFile::fake()->image('course.webp'), 'image'],
            'image is 2049KB' => ['image', fn () => UploadedFile::fake()->image('course.jpg')->size(2049), 'image'],
            'tags is not an array' => ['tags', '1', 'tags'],
            'tag does not exist' => ['tags', [999999], 'tags.0'],
            'new_tags is not a string' => ['new_tags', ['Laravel'], 'new_tags'],
        ];
    }

    public function test_store_rejects_duplicate_title_of_own_course(): void
    {
        Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
            'title' => 'テストコース',
        ]);

        $response = $this->actingAs($this->coach)
            ->from('/coach/courses/create')
            ->post('/coach/courses', $this->validCoursePayload());

        $response->assertRedirect('/coach/courses/create');
        $response->assertSessionHasErrors('title');
        $this->assertDatabaseCount('courses', 1);
    }

    public function test_store_accepts_title_of_255_characters(): void
    {
        $title = str_repeat('あ', 255);

        $response = $this->actingAs($this->coach)->post('/coach/courses', [
            ...$this->validCoursePayload(),
            'title' => $title,
        ]);

        $response->assertRedirect('/coach/courses');
        $this->assertDatabaseHas('courses', ['title' => $title]);
    }

    public function test_store_accepts_same_title_as_other_coaches_course(): void
    {
        $otherCoach = User::factory()->create(['role' => 'coach']);
        Course::factory()->create([
            'user_id' => $otherCoach->id,
            'category_id' => $this->category->id,
            'title' => 'テストコース',
        ]);

        $response = $this->actingAs($this->coach)
            ->post('/coach/courses', $this->validCoursePayload());

        $response->assertRedirect('/coach/courses');
        $this->assertDatabaseHas('courses', [
            'title' => 'テストコース',
            'user_id' => $this->coach->id,
        ]);
    }

    public function test_store_accepts_image_of_2048_kilobytes(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->coach)->post('/coach/courses', [
            ...$this->validCoursePayload(),
            'image' => UploadedFile::fake()->image('course.jpg')->size(2048),
        ]);

        $response->assertRedirect('/coach/courses');
        $course = Course::where('title', 'テストコース')->firstOrFail();
        $this->assertNotNull($course->image_path);
        Storage::disk('public')->assertExists($course->image_path);
    }

    public function test_store_generates_slug_from_english_title(): void
    {
        $course = $this->storeCourse(['title' => 'Laravel Basics']);

        $this->assertSame('laravel-basics', $course->slug);
    }

    public function test_store_generates_fallback_slug_for_japanese_title(): void
    {
        $course = $this->storeCourse();

        $this->assertMatchesRegularExpression('/^course-\d+$/', $course->slug);
    }

    public function test_store_appends_number_to_duplicate_slug(): void
    {
        Course::factory()->create(['category_id' => $this->category->id, 'slug' => 'laravel-basics']);

        $course = $this->storeCourse(['title' => 'Laravel Basics']);

        $this->assertSame('laravel-basics-1', $course->slug);
    }

    public function test_store_increments_number_until_slug_is_unique(): void
    {
        Course::factory()->create(['category_id' => $this->category->id, 'slug' => 'laravel-basics']);
        Course::factory()->create(['category_id' => $this->category->id, 'slug' => 'laravel-basics-1']);

        $course = $this->storeCourse(['title' => 'Laravel Basics']);

        $this->assertSame('laravel-basics-2', $course->slug);
    }

    public function test_store_saves_input_values(): void
    {
        $course = $this->storeCourse(['difficulty' => 'advanced']);

        $this->assertSame($this->category->id, $course->category_id);
        $this->assertSame('テストコースの説明文です。', $course->description);
        $this->assertSame('advanced', $course->difficulty);
        $this->assertSame('draft', $course->status);
        $this->assertNull($course->image_path);
    }

    public function test_store_sets_published_at_when_published(): void
    {
        $this->freezeSecond();

        $course = $this->storeCourse(['status' => 'published']);

        $this->assertSame('published', $course->status);
        $this->assertNotNull($course->published_at);
        $this->assertSame(now()->toDateTimeString(), $course->published_at->toDateTimeString());
    }

    public function test_store_does_not_set_published_at_when_draft(): void
    {
        $course = $this->storeCourse(['status' => 'draft']);

        $this->assertNull($course->published_at);
    }

    public function test_store_attaches_selected_tags(): void
    {
        $tags = Tag::factory()->count(2)->create();

        $course = $this->storeCourse(['tags' => $tags->pluck('id')->all()]);

        $this->assertEqualsCanonicalizing($tags->pluck('id')->all(), $course->tags->pluck('id')->all());
    }

    public function test_store_creates_course_without_tags(): void
    {
        $course = $this->storeCourse();

        $this->assertCount(0, $course->tags);
    }

    public function test_store_creates_and_attaches_new_tags(): void
    {
        $course = $this->storeCourse(['new_tags' => 'PHP, Laravel, ,Vue']);

        $this->assertDatabaseCount('tags', 3);
        $this->assertEqualsCanonicalizing(['PHP', 'Laravel', 'Vue'], $course->tags->pluck('name')->all());
    }

    public function test_store_reuses_existing_tag_for_new_tags(): void
    {
        $tag = Tag::factory()->create(['name' => 'PHP', 'slug' => 'php']);

        $course = $this->storeCourse(['new_tags' => 'PHP']);

        $this->assertDatabaseCount('tags', 1);
        $this->assertSame([$tag->id], $course->tags->pluck('id')->all());
    }

    public function test_store_attaches_tag_once_when_selected_and_entered(): void
    {
        $tag = Tag::factory()->create(['name' => 'PHP', 'slug' => 'php']);

        $course = $this->storeCourse(['tags' => [$tag->id], 'new_tags' => 'PHP']);

        $this->assertDatabaseCount('course_tag', 1);
        $this->assertSame([$tag->id], $course->tags->pluck('id')->all());
    }

    public function test_store_creates_initial_chapter(): void
    {
        $course = $this->storeCourse();

        $this->assertDatabaseCount('chapters', 1);
        $this->assertDatabaseHas('chapters', [
            'course_id' => $course->id,
            'title' => 'はじめに',
            'order' => 1,
        ]);
    }

    public function test_store_saves_image_with_generated_file_name(): void
    {
        Storage::fake('public');

        $course = $this->storeCourse(['image' => UploadedFile::fake()->image('original.jpg')]);

        $this->assertMatchesRegularExpression('#^courses/\d+_[A-Za-z0-9]{10}\.jpg$#', $course->image_path);
        Storage::disk('public')->assertExists($course->image_path);
    }

    public function test_store_flashes_success_message(): void
    {
        $response = $this->actingAs($this->coach)
            ->post('/coach/courses', $this->validCoursePayload());

        $response->assertSessionHas('success', 'コースを作成しました。');
    }

    public function test_store_returns_error_when_image_cannot_be_saved(): void
    {
        Storage::shouldReceive('disk->putFileAs')->once()->andReturn(false);

        $response = $this->actingAs($this->coach)
            ->from('/coach/courses/create')
            ->post('/coach/courses', [
                ...$this->validCoursePayload(),
                'image' => UploadedFile::fake()->image('course.jpg'),
            ]);

        $response->assertRedirect('/coach/courses/create');
        $response->assertSessionHasErrors('image');
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_store_logs_and_returns_error_when_exception_occurs(): void
    {
        Log::spy();
        Chapter::creating(fn () => throw new RuntimeException('chapter creation failed'));

        $response = $this->actingAs($this->coach)
            ->from('/coach/courses/create')
            ->post('/coach/courses', $this->validCoursePayload());

        $response->assertRedirect('/coach/courses/create');
        $response->assertSessionHasErrors('error');
        Log::shouldHaveReceived('error')->once();
    }

    public function test_course_list_can_be_filtered_by_category(): void
    {
        $otherCategory = Category::factory()->create();

        Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
            'status' => 'published',
            'title' => 'カテゴリAのコース',
        ]);

        Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $otherCategory->id,
            'status' => 'published',
            'title' => 'カテゴリBのコース',
        ]);

        $response = $this->actingAs($this->student)
            ->get("/courses?category={$this->category->id}");

        $response->assertStatus(200);
        $response->assertSee('カテゴリAのコース');
        $response->assertDontSee('カテゴリBのコース');
    }

    public function test_course_list_can_be_searched(): void
    {
        Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
            'status' => 'published',
            'title' => 'Laravel入門',
        ]);

        Course::factory()->create([
            'user_id' => $this->coach->id,
            'category_id' => $this->category->id,
            'status' => 'published',
            'title' => 'React基礎',
        ]);

        $response = $this->actingAs($this->student)
            ->get('/courses?search=Laravel');

        $response->assertStatus(200);
        $response->assertSee('Laravel入門');
        $response->assertDontSee('React基礎');
    }

    private function validCoursePayload(): array
    {
        return [
            'title' => 'テストコース',
            'category_id' => $this->category->id,
            'description' => 'テストコースの説明文です。',
            'difficulty' => 'beginner',
            'status' => 'draft',
        ];
    }

    private function storeCourse(array $overrides = []): Course
    {
        $payload = [...$this->validCoursePayload(), ...$overrides];

        $this->actingAs($this->coach)
            ->post('/coach/courses', $payload)
            ->assertRedirect('/coach/courses');

        return Course::where('title', $payload['title'])->firstOrFail();
    }
}

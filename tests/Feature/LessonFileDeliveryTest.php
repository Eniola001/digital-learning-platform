<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LessonFileDeliveryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_cannot_access_lesson_view(): void
    {
        $lesson = $this->createStoredLesson();

        $this->get(route('lessons.view', $lesson))->assertRedirect('/login');
    }

    public function test_guest_cannot_download_lesson(): void
    {
        $lesson = $this->createStoredLesson();

        $this->get(route('lessons.download', $lesson))->assertRedirect('/login');
    }

    public function test_active_admin_can_view_any_lesson(): void
    {
        $lesson = $this->createStoredLesson();
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.view', $lesson));

        $response->assertOk();
        $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_active_admin_can_download_any_lesson(): void
    {
        $lesson = $this->createStoredLesson(originalFilename: 'Week One.pdf');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.download', $lesson));

        $response->assertOk();
        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Week One.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_assigned_sub_user_can_view_authorized_lesson(): void
    {
        $lesson = $this->createStoredLesson();
        $user = User::factory()->create();
        $this->assignClassSubject($user, $lesson->schoolClass, $lesson->subject);

        $this->actingAs($user)
            ->get(route('lessons.view', $lesson))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_assigned_sub_user_can_download_authorized_lesson(): void
    {
        $lesson = $this->createStoredLesson(originalFilename: 'lesson-plan.pdf');
        $user = User::factory()->create();
        $this->assignClassSubject($user, $lesson->schoolClass, $lesson->subject);

        $response = $this->actingAs($user)->get(route('lessons.download', $lesson));

        $response->assertOk();
        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('lesson-plan.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_unassigned_sub_user_receives_forbidden_for_view(): void
    {
        $lesson = $this->createStoredLesson();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('lessons.view', $lesson));

        $response->assertForbidden();
        $response->assertDontSee($lesson->file_path, false);
    }

    public function test_unassigned_sub_user_receives_forbidden_for_download(): void
    {
        $lesson = $this->createStoredLesson();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('lessons.download', $lesson));

        $response->assertForbidden();
        $response->assertDontSee($lesson->file_path, false);
    }

    public function test_user_cannot_gain_access_by_changing_lesson_id_in_url(): void
    {
        Storage::fake('local');
        $authorizedLesson = $this->createStoredLesson(path: 'lessons/authorized.pdf', fakeStorage: false);
        $otherLesson = $this->createStoredLesson(path: 'lessons/other.pdf', className: 'JSS 3', subjectName: 'Basic Science', fakeStorage: false);
        $user = User::factory()->create();
        $this->assignClassSubject($user, $authorizedLesson->schoolClass, $authorizedLesson->subject);

        $this->actingAs($user)->get(route('lessons.view', $authorizedLesson))->assertOk();
        $this->actingAs($user)->get(route('lessons.view', $otherLesson))->assertForbidden();
    }

    public function test_inactive_user_cannot_access_lesson(): void
    {
        $lesson = $this->createStoredLesson();
        $user = User::factory()->inactive()->create();
        $this->assignClassSubject($user, $lesson->schoolClass, $lesson->subject);

        $this->actingAs($user)->get(route('lessons.download', $lesson))->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_previously_authenticated_user_loses_access_after_deactivation(): void
    {
        $lesson = $this->createStoredLesson();
        $user = User::factory()->create();
        $this->assignClassSubject($user, $lesson->schoolClass, $lesson->subject);

        $this->actingAs($user)->get(route('lessons.download', $lesson))->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->get(route('lessons.download', $lesson))->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_missing_lesson_record_returns_not_found(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/lessons/999999/view')->assertNotFound();
    }

    public function test_existing_lesson_record_with_missing_physical_file_returns_not_found(): void
    {
        $lesson = $this->createLessonRecord(path: 'lessons/missing.pdf');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.view', $lesson));

        $response->assertNotFound();
        $response->assertDontSee('storage/app/private', false);
        $response->assertDontSee($lesson->file_path, false);
    }

    public function test_download_uses_original_filename_and_attachment_disposition(): void
    {
        $lesson = $this->createStoredLesson(originalFilename: 'Original Lesson Name.pdf');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.download', $lesson));
        $contentDisposition = $response->headers->get('Content-Disposition');

        $this->assertStringStartsWith('attachment;', $contentDisposition);
        $this->assertStringContainsString('Original Lesson Name.pdf', $contentDisposition);
    }

    public function test_view_uses_inline_disposition_and_sensible_mime_type(): void
    {
        $lesson = $this->createStoredLesson(originalFilename: 'read-me.pdf', fileType: 'application/pdf');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.view', $lesson));

        $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
    }

    #[DataProvider('invalidLessonPaths')]
    public function test_invalid_lesson_file_path_is_rejected(string $path): void
    {
        $lesson = $this->createLessonRecord(path: $path);
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.download', $lesson));

        $response->assertNotFound();
        $response->assertDontSee($path, false);
    }

    public function test_private_file_is_not_available_through_public_storage_url(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lessons/private.pdf', 'secret lesson content');

        $response = $this->get('/storage/lessons/private.pdf');

        $this->assertContains($response->getStatusCode(), [403, 404]);
        $response->assertDontSee('secret lesson content', false);
    }

    public static function invalidLessonPaths(): array
    {
        return [
            'relative parent env' => ['../.env'],
            'relative parent log' => ['../../storage/logs/laravel.log'],
            'absolute unix path' => ['/etc/passwd'],
            'absolute windows path' => ['C:\\Windows\\system.ini'],
            'wrong private prefix' => ['documents/file.pdf'],
            'traversal inside lesson prefix' => ['lessons/../.env'],
            'windows separator inside lesson prefix' => ['lessons\\file.pdf'],
        ];
    }

    private function createStoredLesson(
        string $path = 'lessons/week-one.pdf',
        string $originalFilename = 'week-one.pdf',
        string $fileType = 'application/pdf',
        string $className = 'JSS 2',
        string $subjectName = 'Mathematics',
        bool $fakeStorage = true,
    ): Lesson {
        if ($fakeStorage) {
            Storage::fake('local');
        }

        Storage::disk('local')->put($path, 'lesson file contents');

        return $this->createLessonRecord($path, $originalFilename, $fileType, $className, $subjectName);
    }

    private function createLessonRecord(
        string $path,
        string $originalFilename = 'week-one.pdf',
        string $fileType = 'application/pdf',
        string $className = 'JSS 2',
        string $subjectName = 'Mathematics',
    ): Lesson {
        [$schoolClass, $subject] = $this->createClassSubject($className, $subjectName);
        $session = AcademicSession::factory()->create();
        $term = Term::factory()->for($session, 'academicSession')->create(['name' => 'First Term']);
        $admin = User::factory()->admin()->create();

        return Lesson::query()->create([
            'title' => fake()->sentence(3),
            'academic_session_id' => $session->id,
            'term_id' => $term->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'week_number' => 1,
            'lesson_number' => 1,
            'file_path' => $path,
            'original_filename' => $originalFilename,
            'file_type' => $fileType,
            'file_size' => 1024,
            'uploaded_by' => $admin->id,
        ]);
    }

    /**
     * @return array{SchoolClass, Subject}
     */
    private function createClassSubject(string $className, string $subjectName): array
    {
        $schoolClass = SchoolClass::factory()->create(['name' => $className]);
        $subject = Subject::factory()->create(['name' => $subjectName]);

        $schoolClass->subjects()->attach($subject, [
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$schoolClass, $subject];
    }

    private function assignClassSubject(User $user, SchoolClass $schoolClass, Subject $subject): void
    {
        DB::table('user_class_subjects')->insert([
            'user_id' => $user->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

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
use Tests\TestCase;

class LessonDocumentHandlingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_authorized_pdf_view_returns_inline_disposition_and_pdf_mime_type(): void
    {
        $lesson = $this->createStoredLesson(
            path: 'lessons/week-one.pdf',
            originalFilename: 'week-one.pdf',
            fileType: 'application/pdf',
        );
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.view', $lesson));

        $response->assertOk();
        $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_pdf_download_remains_attachment(): void
    {
        $lesson = $this->createStoredLesson(originalFilename: 'lesson.pdf');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.download', $lesson));

        $response->assertOk();
        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('lesson.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_powerpoint_view_falls_back_to_attachment_without_external_viewer(): void
    {
        $lesson = $this->createStoredLesson(
            path: 'lessons/slides.pptx',
            originalFilename: 'slides.pptx',
            fileType: 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        );
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.view', $lesson));

        $response->assertOk();
        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertNull($response->headers->get('Location'));
        $response->assertDontSee('docs.google.com', false);
        $response->assertDontSee('view.officeapps.live.com', false);
    }

    public function test_word_view_falls_back_to_attachment_without_external_viewer(): void
    {
        $lesson = $this->createStoredLesson(
            path: 'lessons/notes.docx',
            originalFilename: 'notes.docx',
            fileType: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        );
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.view', $lesson));

        $response->assertOk();
        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertNull($response->headers->get('Location'));
        $response->assertDontSee('docs.google.com', false);
        $response->assertDontSee('view.officeapps.live.com', false);
    }

    public function test_office_documents_remain_securely_downloadable(): void
    {
        $lesson = $this->createStoredLesson(
            path: 'lessons/lesson.doc',
            originalFilename: 'lesson.doc',
            fileType: 'application/msword',
        );
        $user = User::factory()->create();
        $this->assignClassSubject($user, $lesson->schoolClass, $lesson->subject);

        $response = $this->actingAs($user)->get(route('lessons.download', $lesson));

        $response->assertOk();
        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('lesson.doc', $response->headers->get('Content-Disposition'));
    }

    public function test_file_type_classification_identifies_pdf_powerpoint_word_and_spreadsheet(): void
    {
        $this->assertSame('PDF', $this->makeLesson('application/pdf', 'file.pdf')->displayFileType());
        $this->assertSame('PowerPoint', $this->makeLesson('application/vnd.ms-powerpoint', 'file.ppt')->displayFileType());
        $this->assertSame('Word Document', $this->makeLesson('application/msword', 'file.doc')->displayFileType());
        $this->assertSame('Spreadsheet', $this->makeLesson('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'file.xlsx')->displayFileType());
    }

    public function test_file_type_classification_uses_extension_fallback_for_display_only(): void
    {
        $lesson = $this->makeLesson('application/octet-stream', 'slides.pptx');

        $this->assertSame('PowerPoint', $lesson->displayFileType());
        $this->assertTrue($lesson->isOfficeDocument());
    }

    public function test_unknown_document_type_has_sensible_fallback_label(): void
    {
        $lesson = $this->makeLesson('application/octet-stream', 'lesson.bin');

        $this->assertSame('Document', $lesson->displayFileType());
        $this->assertFalse($lesson->isPdf());
    }

    public function test_subject_page_pdf_view_opens_secure_route_in_new_tab(): void
    {
        [$user, $session, $term, $schoolClass, $subject, $lesson] = $this->createAssignedLessonContext(
            path: 'lessons/week-one.pdf',
            originalFilename: 'week-one.pdf',
            fileType: 'application/pdf',
        );

        $response = $this->actingAs($user)->get(route('subjects.lessons', [$session, $term, $schoolClass, $subject]));

        $response->assertOk();
        $response->assertSee(route('lessons.view', $lesson), false);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
        $response->assertSee(route('lessons.download', $lesson), false);
    }

    public function test_subject_page_shows_file_type_message_and_avoids_duplicate_office_view_action(): void
    {
        [$user, $session, $term, $schoolClass, $subject, $lesson] = $this->createAssignedLessonContext(
            path: 'lessons/slides.pptx',
            originalFilename: 'slides.pptx',
            fileType: 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        );

        $response = $this->actingAs($user)->get(route('subjects.lessons', [$session, $term, $schoolClass, $subject]));

        $response->assertOk();
        $response->assertSee('PowerPoint');
        $response->assertSee('Download to open this file on your device.');
        $response->assertSee(route('lessons.download', $lesson), false);
        $response->assertDontSee(route('lessons.view', $lesson), false);
    }

    public function test_unauthorized_users_still_receive_forbidden(): void
    {
        $lesson = $this->createStoredLesson();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('lessons.view', $lesson))->assertForbidden();
    }

    public function test_missing_files_still_return_not_found_without_raw_paths(): void
    {
        $lesson = $this->createLessonRecord(path: 'lessons/missing.pdf');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.view', $lesson));

        $response->assertNotFound();
        $response->assertDontSee('storage/app/private', false);
        $response->assertDontSee($lesson->file_path, false);
    }

    public function test_invalid_paths_remain_rejected(): void
    {
        $lesson = $this->createLessonRecord(path: '../.env');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.download', $lesson));

        $response->assertNotFound();
        $response->assertDontSee('../.env', false);
    }

    public function test_secure_routes_do_not_expose_raw_storage_paths(): void
    {
        $lesson = $this->createStoredLesson(path: 'lessons/private.pdf');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('lessons.view', $lesson));

        $response->assertOk();
        $response->assertDontSee('storage/app/private', false);
        $response->assertDontSee('lessons/private.pdf', false);
    }

    private function makeLesson(string $fileType, string $originalFilename): Lesson
    {
        return new Lesson([
            'file_type' => $fileType,
            'original_filename' => $originalFilename,
            'file_size' => 1024,
        ]);
    }

    /**
     * @return array{User, AcademicSession, Term, SchoolClass, Subject, Lesson}
     */
    private function createAssignedLessonContext(
        string $path,
        string $originalFilename,
        string $fileType,
    ): array {
        $user = User::factory()->create();
        $lesson = $this->createStoredLesson($path, $originalFilename, $fileType);
        $this->assignClassSubject($user, $lesson->schoolClass, $lesson->subject);

        return [$user, $lesson->academicSession, $lesson->term, $lesson->schoolClass, $lesson->subject, $lesson];
    }

    private function createStoredLesson(
        string $path = 'lessons/week-one.pdf',
        string $originalFilename = 'week-one.pdf',
        string $fileType = 'application/pdf',
    ): Lesson {
        Storage::fake('local');
        Storage::disk('local')->put($path, 'lesson file contents');

        return $this->createLessonRecord($path, $originalFilename, $fileType);
    }

    private function createLessonRecord(
        string $path,
        string $originalFilename = 'week-one.pdf',
        string $fileType = 'application/pdf',
    ): Lesson {
        [$schoolClass, $subject] = $this->createClassSubject();
        $session = AcademicSession::factory()->create();
        $term = $session->terms()->where('name', 'First Term')->firstOrFail();
        $admin = User::factory()->admin()->create();

        return Lesson::query()->create([
            'title' => 'Document Handling Lesson',
            'description' => 'Lesson notes and activities.',
            'academic_session_id' => $session->id,
            'term_id' => $term->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'week_number' => 1,
            'lesson_number' => 1,
            'file_path' => $path,
            'original_filename' => $originalFilename,
            'file_type' => $fileType,
            'file_size' => 2048,
            'uploaded_by' => $admin->id,
        ]);
    }

    /**
     * @return array{SchoolClass, Subject}
     */
    private function createClassSubject(): array
    {
        $schoolClass = SchoolClass::factory()->create(['name' => 'JSS 2']);
        $subject = Subject::factory()->create(['name' => 'Mathematics']);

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

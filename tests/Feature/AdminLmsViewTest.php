<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminLmsViewTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_lms_requires_an_active_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $subUser = User::factory()->create();
        $inactiveAdmin = User::factory()->admin()->inactive()->create();

        $this->actingAs($admin)
            ->get(route('admin.lms'))
            ->assertOk()
            ->assertSee('Admin LMS View')
            ->assertSee('/admin', false);

        auth()->logout();

        $this->get(route('admin.lms'))->assertRedirect('/login');

        $this->actingAs($subUser)
            ->get(route('admin.lms'))
            ->assertForbidden();

        $this->actingAs($inactiveAdmin)
            ->get(route('admin.lms'))
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_admin_lms_browses_all_lessons_without_class_subject_assignments(): void
    {
        $admin = User::factory()->admin()->create();
        $sessionOne = AcademicSession::factory()->create(['name' => '2026/2027']);
        $termOne = $sessionOne->terms()->where('name', 'First Term')->firstOrFail();
        $sessionTwo = AcademicSession::factory()->create(['name' => '2027/2028']);
        $termTwo = $sessionTwo->terms()->where('name', 'Second Term')->firstOrFail();
        [$jssTwo, $mathematics] = $this->createClassSubject('JSS 2', 'Mathematics');
        [$jssThree, $basicScience] = $this->createClassSubject('JSS 3', 'Basic Science');
        $algebra = $this->createLesson($sessionOne, $termOne, $jssTwo, $mathematics, 'Introduction to Algebra');
        $science = $this->createLesson($sessionTwo, $termTwo, $jssThree, $basicScience, 'Matter and Energy');

        $this->actingAs($admin)
            ->get(route('admin.lms'))
            ->assertOk()
            ->assertSee('2026/2027')
            ->assertSee('2027/2028')
            ->assertSee('JSS 2')
            ->assertSee('JSS 3')
            ->assertSee('Mathematics')
            ->assertSee('Basic Science');

        $this->actingAs($admin)
            ->get(route('admin.lms.terms.show', [$sessionOne, $termOne]))
            ->assertOk()
            ->assertSee('JSS 2')
            ->assertSee('Mathematics');

        $this->actingAs($admin)
            ->get(route('admin.lms.subjects.lessons', [$sessionOne, $termOne, $jssTwo, $mathematics]))
            ->assertOk()
            ->assertSee('Week 1')
            ->assertSee('Lesson 1 - Introduction to Algebra')
            ->assertSee(route('lessons.view', $algebra), false);

        $this->actingAs($admin)
            ->get(route('admin.lms.subjects.lessons', [$sessionTwo, $termTwo, $jssThree, $basicScience]))
            ->assertOk()
            ->assertSee('Lesson 1 - Matter and Energy')
            ->assertSee(route('lessons.download', $science), false);
    }

    public function test_admin_lms_rejects_invalid_navigation_combinations_and_orders_lessons(): void
    {
        $admin = User::factory()->admin()->create();
        $session = AcademicSession::factory()->create(['name' => '2026/2027']);
        $term = $session->terms()->where('name', 'First Term')->firstOrFail();
        $otherSession = AcademicSession::factory()->create(['name' => '2027/2028']);
        $otherTerm = $otherSession->terms()->where('name', 'First Term')->firstOrFail();
        [$schoolClass, $subject] = $this->createClassSubject('JSS 2', 'Mathematics');
        $unofferedSubject = Subject::factory()->create(['name' => 'French']);
        $this->createLesson($session, $term, $schoolClass, $subject, 'Week One Lesson Two', weekNumber: 1, lessonNumber: 2);
        $this->createLesson($session, $term, $schoolClass, $subject, 'Week One Lesson One', weekNumber: 1, lessonNumber: 1);
        $this->createLesson($session, $term, $schoolClass, $subject, 'Week Two Lesson One', weekNumber: 2, lessonNumber: 1);

        $this->actingAs($admin)
            ->get(route('admin.lms.terms.show', [$session, $otherTerm]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('admin.lms.subjects.lessons', [$session, $term, $schoolClass, $unofferedSubject]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('admin.lms.subjects.lessons', [$session, $term, $schoolClass, $subject]))
            ->assertOk()
            ->assertSeeInOrder([
                'Week 1',
                'Lesson 1 - Week One Lesson One',
                'Lesson 2 - Week One Lesson Two',
                'Week 2',
                'Lesson 1 - Week Two Lesson One',
            ]);
    }

    public function test_admin_lms_and_filament_have_visible_toggle_links(): void
    {
        $admin = User::factory()->admin()->create();
        $subUser = User::factory()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('LMS View')
            ->assertSee(route('admin.lms'), false);

        $this->actingAs($admin)
            ->get(route('admin.lms'))
            ->assertOk()
            ->assertSee('Admin Dashboard')
            ->assertSee('/admin', false);

        $this->actingAs($subUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.lms'), false)
            ->assertDontSee('Admin Dashboard');
    }

    public function test_admin_lms_uses_secure_file_actions_and_pdf_view_opens_in_new_tab(): void
    {
        $admin = User::factory()->admin()->create();
        $session = AcademicSession::factory()->create(['name' => '2026/2027']);
        $term = $session->terms()->where('name', 'First Term')->firstOrFail();
        [$schoolClass, $subject] = $this->createClassSubject('JSS 2', 'Mathematics');
        $pdfLesson = $this->createLesson($session, $term, $schoolClass, $subject, 'PDF Lesson');
        $officeLesson = $this->createLesson(
            $session,
            $term,
            $schoolClass,
            $subject,
            'Office Lesson',
            lessonNumber: 2,
            originalFilename: 'office-lesson.docx',
            fileType: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        );

        $response = $this->actingAs($admin)
            ->get(route('admin.lms.subjects.lessons', [$session, $term, $schoolClass, $subject]));

        $response->assertOk();
        $response->assertSee(route('lessons.view', $pdfLesson), false);
        $response->assertSee('target="_blank"', false);
        $response->assertSee(route('lessons.download', $pdfLesson), false);
        $response->assertSee(route('lessons.download', $officeLesson), false);
        $response->assertDontSee(route('lessons.view', $officeLesson), false);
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

    private function createLesson(
        AcademicSession $session,
        Term $term,
        SchoolClass $schoolClass,
        Subject $subject,
        string $title,
        int $weekNumber = 1,
        int $lessonNumber = 1,
        string $originalFilename = 'lesson.pdf',
        string $fileType = 'application/pdf',
    ): Lesson {
        return Lesson::query()->create([
            'title' => $title,
            'description' => 'Lesson notes and activities.',
            'academic_session_id' => $session->id,
            'term_id' => $term->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'week_number' => $weekNumber,
            'lesson_number' => $lessonNumber,
            'file_path' => 'lessons/'.str($title)->slug().'.pdf',
            'original_filename' => $originalFilename,
            'file_type' => $fileType,
            'file_size' => 2048,
            'uploaded_by' => User::factory()->admin()->create()->id,
        ]);
    }
}

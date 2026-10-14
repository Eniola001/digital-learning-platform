<?php

namespace Tests\Feature;

use App\Filament\Resources\AcademicSessions\Pages\CreateAcademicSession;
use App\Filament\Resources\Lessons\Pages\CreateLesson;
use App\Filament\Resources\SchoolClasses\Pages\CreateSchoolClass;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Widgets\ActiveSubUsers;
use App\Filament\Widgets\AdminLessonsOverview;
use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\AdminDeletionGuard;
use App\Services\LessonFileManager;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentAdminManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_panel_only_allows_active_admin_users(): void
    {
        $admin = User::factory()->admin()->create();
        $subUser = User::factory()->create();
        $inactiveAdmin = User::factory()->admin()->inactive()->create();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($subUser)->get('/admin')->assertForbidden();
        $this->actingAs($inactiveAdmin)->get('/admin')->assertForbidden();
    }

    public function test_admin_panel_logout_redirects_to_application_login(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_admin_panel_timeout_redirects_to_application_login(): void
    {
        $this->get('/admin')
            ->assertRedirect(route('login'));
    }

    public function test_active_sub_users_widget_uses_enabled_accounts_and_actual_accessible_lesson_records(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Enabled Admin', 'username' => 'enabled-admin']);
        $inactiveSubUser = User::factory()->inactive()->create(['name' => 'Inactive Teacher', 'username' => 'inactive-teacher']);
        $teacherOne = User::factory()->create(['name' => 'Teacher One', 'username' => 'teacher-one']);
        $teacherTwo = User::factory()->create(['name' => 'Teacher Two', 'username' => 'teacher-two']);
        $zeroLessonTeacher = User::factory()->create(['name' => 'Teacher Three', 'username' => 'teacher-three']);
        $unassignedTeacher = User::factory()->create(['name' => 'Teacher Four', 'username' => 'teacher-four']);

        $jssOne = SchoolClass::factory()->create(['name' => 'JSS 1']);
        $jssTwo = SchoolClass::factory()->create(['name' => 'JSS 2']);
        $jssThree = SchoolClass::factory()->create(['name' => 'JSS 3']);
        $mathematics = Subject::factory()->create(['name' => 'Mathematics']);
        $english = Subject::factory()->create(['name' => 'English Language']);
        $basicScience = Subject::factory()->create(['name' => 'Basic Science']);

        $this->offerSubject($jssOne, $basicScience);
        $this->offerSubject($jssTwo, $mathematics);
        $this->offerSubject($jssTwo, $english);
        $this->offerSubject($jssTwo, $basicScience);
        $this->offerSubject($jssThree, $mathematics);

        $this->assignClassSubject($teacherOne, $jssTwo, $mathematics);
        $this->assignClassSubject($teacherOne, $jssTwo, $english);
        $this->assignClassSubject($teacherTwo, $jssTwo, $mathematics);
        $this->assignClassSubject($teacherTwo, $jssThree, $mathematics);
        $this->assignClassSubject($zeroLessonTeacher, $jssOne, $basicScience);

        for ($lessonNumber = 1; $lessonNumber <= 5; $lessonNumber++) {
            $this->createLessonFor($jssTwo, $mathematics, "JSS 2 Mathematics {$lessonNumber}");
        }

        for ($lessonNumber = 1; $lessonNumber <= 4; $lessonNumber++) {
            $this->createLessonFor($jssThree, $mathematics, "JSS 3 Mathematics {$lessonNumber}");
        }

        $this->createLessonFor($jssTwo, $basicScience, 'Unassigned JSS 2 Science');

        $records = User::query()
            ->activeSubUsers()
            ->withDashboardLessonAccessCounts()
            ->get()
            ->keyBy('username');

        $this->assertTrue($records->has('teacher-one'));
        $this->assertTrue($records->has('teacher-two'));
        $this->assertTrue($records->has('teacher-three'));
        $this->assertTrue($records->has('teacher-four'));
        $this->assertFalse($records->has('inactive-teacher'));
        $this->assertFalse($records->has('enabled-admin'));

        $this->assertSame(1, (int) $records['teacher-one']->assigned_classes_count);
        $this->assertSame(5, (int) $records['teacher-one']->accessible_lessons_count);
        $this->assertSame(2, (int) $records['teacher-two']->assigned_classes_count);
        $this->assertSame(9, (int) $records['teacher-two']->accessible_lessons_count);
        $this->assertSame(1, (int) $records['teacher-three']->assigned_classes_count);
        $this->assertSame(0, (int) $records['teacher-three']->accessible_lessons_count);
        $this->assertSame(0, (int) $records['teacher-four']->assigned_classes_count);
        $this->assertSame(0, (int) $records['teacher-four']->accessible_lessons_count);

        $this->createLessonFor($jssTwo, $mathematics, 'JSS 2 Mathematics Extra');

        $teacherOneWithCounts = User::query()
            ->activeSubUsers()
            ->withDashboardLessonAccessCounts()
            ->whereKey($teacherOne->getKey())
            ->firstOrFail();

        $this->assertSame(6, (int) $teacherOneWithCounts->accessible_lessons_count);
        $this->assertSame(Lesson::query()->accessibleTo($teacherOne)->count(), (int) $teacherOneWithCounts->accessible_lessons_count);

        Livewire::test(ActiveSubUsers::class)
            ->assertCanSeeTableRecords([$teacherOne, $teacherTwo, $zeroLessonTeacher, $unassignedTeacher])
            ->assertCanNotSeeTableRecords([$inactiveSubUser, $admin]);
    }

    public function test_admin_lessons_dashboard_lists_all_lessons_and_uses_secure_file_actions(): void
    {
        $this->actingAsAdmin();
        [$jssTwo, $mathematics] = $this->createClassSubject('JSS 2', 'Mathematics');
        [$jssThree, $basicScience] = $this->createClassSubject('JSS 3', 'Basic Science');
        $pdfLesson = $this->createLessonFor($jssTwo, $mathematics, 'PDF Lesson');
        $officeLesson = $this->createLessonFor(
            $jssThree,
            $basicScience,
            'Office Lesson',
            originalFilename: 'office-lesson.docx',
            fileType: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        );

        Livewire::test(AdminLessonsOverview::class)
            ->assertCanSeeTableRecords([$pdfLesson, $officeLesson])
            ->assertTableActionVisible('view', $pdfLesson)
            ->assertTableActionHasUrl('view', route('lessons.view', $pdfLesson), $pdfLesson)
            ->assertTableActionShouldOpenUrlInNewTab('view', $pdfLesson)
            ->assertTableActionHidden('view', $officeLesson)
            ->assertTableActionHasUrl('download', route('lessons.download', $pdfLesson), $pdfLesson)
            ->assertTableActionHasUrl('download', route('lessons.download', $officeLesson), $officeLesson)
            ->assertTableActionShouldNotOpenUrlInNewTab('download', $officeLesson);
    }

    public function test_admin_can_create_academic_session_and_duplicate_name_is_rejected(): void
    {
        $this->actingAsAdmin();

        Livewire::test(CreateAcademicSession::class)
            ->fillForm([
                'name' => '2028/2029',
                'starts_at' => '2028-09-01',
                'ends_at' => '2029-07-31',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('academic_sessions', [
            'name' => '2028/2029',
            'starts_at' => '2028-09-01 00:00:00',
            'ends_at' => '2029-07-31 00:00:00',
        ]);

        $session = AcademicSession::query()->where('name', '2028/2029')->firstOrFail();
        $this->assertSame(['First Term', 'Second Term', 'Third Term'], $session->terms()->orderBy('id')->pluck('name')->all());
        Livewire::test(CreateAcademicSession::class)
            ->fillForm([
                'name' => '2028/2029',
                'starts_at' => '2029-09-01',
                'ends_at' => '2030-07-31',
            ])
            ->call('create')
            ->assertHasFormErrors(['name' => 'unique']);
    }

    public function test_admin_cannot_manually_manage_terms(): void
    {
        $this->actingAsAdmin();
        $session = AcademicSession::factory()->create();
        $term = $session->terms()->where('name', 'First Term')->firstOrFail();

        $this->get('/admin/terms')->assertNotFound();
        $this->get('/admin/terms/create')->assertNotFound();
        $this->get('/admin/terms/'.$term->id.'/edit')->assertNotFound();
        $this->get('/admin')->assertOk()->assertDontSee('href="'.url('/admin/terms').'"', false);
    }

    public function test_admin_can_create_class_with_subjects_and_protected_subject_removal_is_blocked(): void
    {
        $this->actingAsAdmin();
        $subject = Subject::factory()->create(['name' => 'Mathematics']);

        Livewire::test(CreateSchoolClass::class)
            ->fillForm([
                'name' => 'JSS 2',
                'subject_ids' => [$subject->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $schoolClass = SchoolClass::query()->where('name', 'JSS 2')->firstOrFail();

        $this->assertDatabaseHas('class_subjects', [
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
        ]);

        $user = User::factory()->create();
        AdminDeletionGuard::syncUserAssignments($user, [[
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
        ]]);

        $this->expectException(ValidationException::class);

        AdminDeletionGuard::syncClassSubjects($schoolClass, []);
    }

    public function test_admin_can_create_sub_user_assignments_and_blank_password_edit_preserves_password(): void
    {
        $this->actingAsAdmin();
        [$schoolClass, $subject] = $this->createClassSubject();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Teacher One',
                'username' => 'teacher-one',
                'role' => User::ROLE_SUB_USER,
                'is_active' => true,
                'password' => 'secret-password',
                'assignments' => [[
                    'school_class_id' => $schoolClass->id,
                    'subject_id' => $subject->id,
                ]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('username', 'teacher-one')->firstOrFail();
        $originalPassword = $user->password;

        $this->assertTrue(Hash::check('secret-password', $originalPassword));
        $this->assertDatabaseHas('user_class_subjects', [
            'user_id' => $user->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
        ]);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm([
                'name' => 'Teacher One Updated',
                'username' => 'teacher-one',
                'role' => User::ROLE_SUB_USER,
                'is_active' => false,
                'password' => null,
                'assignments' => [[
                    'school_class_id' => $schoolClass->id,
                    'subject_id' => $subject->id,
                ]],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();

        $this->assertSame('Teacher One Updated', $user->name);
        $this->assertFalse($user->is_active);
        $this->assertSame($originalPassword, $user->password);
    }

    public function test_invalid_duplicate_or_unoffered_user_assignments_are_rejected(): void
    {
        [$schoolClass, $subject] = $this->createClassSubject();
        $otherSubject = Subject::factory()->create(['name' => 'Basic Science']);
        $user = User::factory()->create();

        try {
            AdminDeletionGuard::syncUserAssignments($user, [
                ['school_class_id' => $schoolClass->id, 'subject_id' => $subject->id],
                ['school_class_id' => $schoolClass->id, 'subject_id' => $subject->id],
            ]);

            $this->fail('Expected duplicate assignments to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('assignments', $exception->errors());
        }

        $this->expectException(ValidationException::class);

        AdminDeletionGuard::syncUserAssignments($user, [[
            'school_class_id' => $schoolClass->id,
            'subject_id' => $otherSubject->id,
        ]]);
    }

    public function test_admin_can_create_lesson_with_private_upload_metadata(): void
    {
        Storage::fake('local');
        $admin = $this->actingAsAdmin();
        [$session, $term, $schoolClass, $subject] = $this->createAcademicContext();
        $file = UploadedFile::fake()->create('week-one.pdf', 128, 'application/pdf');

        Livewire::test(CreateLesson::class)
            ->fillForm([
                'academic_session_id' => $session->id,
                'term_id' => $term->id,
                'school_class_id' => $schoolClass->id,
                'subject_id' => $subject->id,
                'week_number' => 1,
                'lesson_number' => 1,
                'title' => 'Introduction to Fractions',
                'description' => 'Lesson plan and class activity.',
                'file_path' => $file,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lesson = Lesson::query()->where('title', 'Introduction to Fractions')->firstOrFail();

        Storage::disk('local')->assertExists($lesson->file_path);
        $this->assertStringStartsWith('lessons/', $lesson->file_path);
        $this->assertSame('week-one.pdf', $lesson->original_filename);
        $this->assertSame('application/pdf', $lesson->file_type);
        $this->assertSame($admin->id, $lesson->uploaded_by);
        $this->assertNotNull($lesson->file_size);
    }

    public function test_lesson_relationship_uniqueness_and_file_cleanup_are_enforced(): void
    {
        Storage::fake('local');
        $this->actingAsAdmin();
        [$session, $term, $schoolClass, $subject] = $this->createAcademicContext();

        Storage::disk('local')->put('lessons/old.pdf', 'old-file');
        Storage::disk('local')->put('lessons/new.pdf', 'new-file');

        $metadata = LessonFileManager::applyMetadata([
            'file_path' => 'lessons/new.pdf',
        ]);

        $this->assertSame('application/pdf', $metadata['file_type']);
        $this->assertSame(8, $metadata['file_size']);

        Lesson::query()->create([
            'title' => 'Week One',
            'academic_session_id' => $session->id,
            'term_id' => $term->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'week_number' => 1,
            'lesson_number' => 1,
            'file_path' => 'lessons/old.pdf',
            'original_filename' => 'old.pdf',
            'uploaded_by' => User::factory()->admin()->create()->id,
        ]);

        Livewire::test(CreateLesson::class)
            ->fillForm([
                'academic_session_id' => $session->id,
                'term_id' => $term->id,
                'school_class_id' => $schoolClass->id,
                'subject_id' => $subject->id,
                'week_number' => 1,
                'lesson_number' => 1,
                'title' => 'Week One Duplicate',
                'file_path' => UploadedFile::fake()->create('new.pdf', 8, 'application/pdf'),
            ])
            ->call('create')
            ->assertHasFormErrors(['lesson_number' => 'unique']);
    }

    public function test_lesson_file_manager_deletes_private_files(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lessons/remove-me.pdf', 'content');

        LessonFileManager::deleteFile('lessons/remove-me.pdf');

        Storage::disk('local')->assertMissing('lessons/remove-me.pdf');
    }

    private function offerSubject(SchoolClass $schoolClass, Subject $subject): void
    {
        $schoolClass->subjects()->syncWithoutDetaching([
            $subject->getKey() => [
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    private function assignClassSubject(User $user, SchoolClass $schoolClass, Subject $subject): void
    {
        $user->assignedSubjects()->attach($subject->getKey(), [
            'school_class_id' => $schoolClass->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createLessonFor(
        SchoolClass $schoolClass,
        Subject $subject,
        string $title,
        string $originalFilename = 'lesson.pdf',
        string $fileType = 'application/pdf',
    ): Lesson {
        $session = AcademicSession::factory()->create();
        $term = $session->terms()->where('name', 'First Term')->firstOrFail();

        return Lesson::query()->create([
            'title' => $title,
            'description' => 'Lesson notes and activities.',
            'academic_session_id' => $session->id,
            'term_id' => $term->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'week_number' => 1,
            'lesson_number' => 1,
            'file_path' => 'lessons/'.str($title)->slug().'.pdf',
            'original_filename' => $originalFilename,
            'file_type' => $fileType,
            'file_size' => 2048,
            'uploaded_by' => User::factory()->admin()->create()->id,
        ]);
    }

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        return $admin;
    }

    /**
     * @return array{SchoolClass, Subject}
     */
    private function createClassSubject(string $className = 'JSS 2', string $subjectName = 'Mathematics'): array
    {
        $schoolClass = SchoolClass::factory()->create(['name' => $className]);
        $subject = Subject::factory()->create(['name' => $subjectName]);

        $schoolClass->subjects()->attach($subject, [
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$schoolClass, $subject];
    }

    /**
     * @return array{AcademicSession, Term, SchoolClass, Subject}
     */
    private function createAcademicContext(): array
    {
        $session = AcademicSession::factory()->create();
        $term = $session->terms()->where('name', 'First Term')->firstOrFail();
        [$schoolClass, $subject] = $this->createClassSubject();

        return [$session, $term, $schoolClass, $subject];
    }
}

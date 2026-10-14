<?php

namespace Tests\Feature;

use App\Filament\Resources\AcademicSessions\Pages\CreateAcademicSession;
use App\Filament\Resources\Lessons\Pages\CreateLesson;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Filament\Resources\SchoolClasses\Pages\CreateSchoolClass;
use App\Filament\Resources\Subjects\Pages\CreateSubject;
use App\Filament\Resources\Terms\Pages\CreateTerm;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LmsAcceptanceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_acceptance_flow_creates_assigns_uploads_replaces_and_deactivates_user(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(CreateAcademicSession::class)
            ->fillForm([
                'name' => '2029/2030',
                'starts_at' => '2029-09-01',
                'ends_at' => '2030-07-31',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $session = AcademicSession::query()->where('name', '2029/2030')->firstOrFail();

        Livewire::test(CreateTerm::class)
            ->fillForm([
                'academic_session_id' => $session->id,
                'name' => 'First Term',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::test(CreateSubject::class)
            ->fillForm(['name' => 'Mathematics'])
            ->call('create')
            ->assertHasNoFormErrors();

        $term = Term::query()->where('academic_session_id', $session->id)->where('name', 'First Term')->firstOrFail();
        $subject = Subject::query()->where('name', 'Mathematics')->firstOrFail();

        Livewire::test(CreateSchoolClass::class)
            ->fillForm([
                'name' => 'JSS 2',
                'subject_ids' => [$subject->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $schoolClass = SchoolClass::query()->where('name', 'JSS 2')->firstOrFail();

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

        $subUser = User::query()->where('username', 'teacher-one')->firstOrFail();

        Livewire::test(CreateLesson::class)
            ->fillForm([
                'academic_session_id' => $session->id,
                'term_id' => $term->id,
                'school_class_id' => $schoolClass->id,
                'subject_id' => $subject->id,
                'week_number' => 1,
                'lesson_number' => 1,
                'title' => 'Fractions Week One',
                'description' => 'Lesson notes and activities.',
                'file_path' => UploadedFile::fake()->create('fractions.pdf', 128, 'application/pdf'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lesson = Lesson::query()->where('title', 'Fractions Week One')->firstOrFail();
        $oldFilePath = $lesson->file_path;

        Storage::disk('local')->assertExists($oldFilePath);
        $this->assertSame($admin->id, $lesson->uploaded_by);
        $this->assertSame('fractions.pdf', $lesson->original_filename);

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->fillForm([
                'academic_session_id' => $session->id,
                'term_id' => $term->id,
                'school_class_id' => $schoolClass->id,
                'subject_id' => $subject->id,
                'week_number' => 1,
                'lesson_number' => 1,
                'title' => 'Fractions Week One Updated',
                'description' => 'Updated lesson notes.',
                'file_path' => UploadedFile::fake()->create('fractions-updated.pdf', 64, 'application/pdf'),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $lesson->refresh();

        $this->assertSame('Fractions Week One Updated', $lesson->title);

        if ($oldFilePath !== $lesson->file_path) {
            Storage::disk('local')->assertMissing($oldFilePath);
        }

        Storage::disk('local')->assertExists($lesson->file_path);

        Livewire::test(EditUser::class, ['record' => $subUser->getRouteKey()])
            ->fillForm([
                'name' => 'Teacher One',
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

        $this->assertFalse($subUser->refresh()->is_active);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sub_user_file_and_security_acceptance_flow(): void
    {
        Storage::fake('local');
        [$user, $session, $term, $schoolClass, $subject, $pdfLesson] = $this->createAssignedLessonContext();
        $officeLesson = $this->createLesson($session, $term, $schoolClass, $subject, 'Presentation Lesson', 'lessons/presentation.pptx', 'presentation.pptx', 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 2);
        [$otherClass, $otherSubject] = $this->createClassSubject('JSS 3', 'Basic Science');
        $otherLesson = $this->createLesson($session, $term, $otherClass, $otherSubject, 'Unauthorized Lesson', 'lessons/other.pdf', 'other.pdf', 'application/pdf');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($session->name);

        $this->actingAs($user)
            ->get(route('sessions.show', $session))
            ->assertOk()
            ->assertSee($term->name);

        $this->actingAs($user)
            ->get(route('terms.show', [$session, $term]))
            ->assertOk()
            ->assertSee($schoolClass->name)
            ->assertSee($subject->name)
            ->assertDontSee($otherClass->name);

        $this->actingAs($user)
            ->get(route('subjects.lessons', [$session, $term, $schoolClass, $subject]))
            ->assertOk()
            ->assertSee('Week 1')
            ->assertSee('PDF')
            ->assertSee('PowerPoint')
            ->assertSee('Download to open this file on your device.')
            ->assertSee(route('lessons.view', $pdfLesson), false)
            ->assertDontSee(route('lessons.view', $officeLesson), false);

        $this->actingAs($user)
            ->get(route('lessons.view', $pdfLesson))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $pdfDownload = $this->actingAs($user)->get(route('lessons.download', $pdfLesson));
        $this->assertStringStartsWith('attachment;', $pdfDownload->headers->get('Content-Disposition'));

        $officeDownload = $this->actingAs($user)->get(route('lessons.download', $officeLesson));
        $this->assertStringStartsWith('attachment;', $officeDownload->headers->get('Content-Disposition'));

        $this->actingAs($user)
            ->get(route('lessons.view', $otherLesson))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('subjects.lessons', [$session, $term, $otherClass, $otherSubject]))
            ->assertForbidden();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        User::factory()->create([
            'username' => 'teacher-rate-limit',
            'password' => 'correct-password',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'username' => 'teacher-rate-limit',
                'password' => 'wrong-password',
            ])->assertInvalid(['username']);
        }

        $this->post(route('login.store'), [
            'username' => 'teacher-rate-limit',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    /**
     * @return array{User, AcademicSession, Term, SchoolClass, Subject, Lesson}
     */
    private function createAssignedLessonContext(): array
    {
        $user = User::factory()->create();
        $session = AcademicSession::factory()->create(['name' => '2026/2027']);
        $term = Term::factory()->for($session, 'academicSession')->create(['name' => 'First Term']);
        [$schoolClass, $subject] = $this->createClassSubject('JSS 2', 'Mathematics');
        $this->assignClassSubject($user, $schoolClass, $subject);
        $lesson = $this->createLesson($session, $term, $schoolClass, $subject, 'PDF Lesson', 'lessons/pdf-lesson.pdf', 'pdf-lesson.pdf', 'application/pdf');

        return [$user, $session, $term, $schoolClass, $subject, $lesson];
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
        string $path,
        string $originalFilename,
        string $fileType,
        int $lessonNumber = 1,
    ): Lesson {
        Storage::disk('local')->put($path, 'lesson file contents');

        return Lesson::query()->create([
            'title' => $title,
            'description' => 'Lesson notes and activities.',
            'academic_session_id' => $session->id,
            'term_id' => $term->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'week_number' => 1,
            'lesson_number' => $lessonNumber,
            'file_path' => $path,
            'original_filename' => $originalFilename,
            'file_type' => $fileType,
            'file_size' => 1024,
            'uploaded_by' => User::factory()->admin()->create()->id,
        ]);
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

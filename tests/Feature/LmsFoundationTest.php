<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LmsFoundationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_migrations_create_required_foundation_tables(): void
    {
        foreach (['users', 'academic_sessions', 'terms', 'school_classes', 'subjects', 'class_subjects', 'user_class_subjects', 'lessons'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} table to exist.");
        }
    }

    public function test_seeders_create_development_data_and_accounts(): void
    {
        $this->seed();

        $this->assertDatabaseHas('academic_sessions', ['name' => '2026/2027']);
        $this->assertDatabaseHas('users', ['username' => 'admin', 'role' => User::ROLE_ADMIN]);
        $this->assertDatabaseHas('users', ['username' => 'teacher1', 'role' => User::ROLE_SUB_USER]);
        $this->assertDatabaseHas('users', ['username' => 'teacher2', 'role' => User::ROLE_SUB_USER]);
        $this->assertSame(4, DB::table('user_class_subjects')->count());
    }

    public function test_username_is_unique(): void
    {
        User::factory()->create(['username' => 'teacher']);

        $this->expectException(QueryException::class);

        User::factory()->create(['username' => 'teacher']);
    }

    public function test_session_term_relationship_works(): void
    {
        $session = AcademicSession::factory()->create(['name' => '2026/2027']);
        $term = Term::factory()->for($session, 'academicSession')->create(['name' => 'First Term']);

        $this->assertTrue($session->terms->contains($term));
        $this->assertTrue($term->academicSession->is($session));
    }

    public function test_class_subject_relationship_works(): void
    {
        [$schoolClass, $subject] = $this->createClassSubject();

        $this->assertTrue($schoolClass->subjects->contains($subject));
        $this->assertTrue($subject->schoolClasses->contains($schoolClass));
    }

    public function test_duplicate_class_subject_assignment_is_prevented(): void
    {
        [$schoolClass, $subject] = $this->createClassSubject();

        $this->expectException(QueryException::class);

        DB::table('class_subjects')->insert([
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_duplicate_user_class_subject_assignment_is_prevented(): void
    {
        [$schoolClass, $subject] = $this->createClassSubject();
        $user = User::factory()->create();
        $this->assignClassSubject($user, $schoolClass, $subject);

        $this->expectException(QueryException::class);

        DB::table('user_class_subjects')->insert([
            'user_id' => $user->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_active_user_can_authenticate_with_username(): void
    {
        User::factory()->create([
            'username' => 'active-user',
            'password' => Hash::make('secret-password'),
        ]);

        $this->assertTrue(Auth::attempt(['username' => 'active-user', 'password' => 'secret-password']));
        $this->assertAuthenticated();
    }

    public function test_inactive_user_cannot_authenticate(): void
    {
        User::factory()->inactive()->create([
            'username' => 'inactive-user',
            'password' => Hash::make('secret-password'),
        ]);

        $this->assertFalse(Auth::attempt(['username' => 'inactive-user', 'password' => 'secret-password']));
        $this->assertGuest();
    }

    public function test_previously_authenticated_user_loses_protected_access_after_deactivation(): void
    {
        Route::middleware(['web', 'auth'])->get('/protected-test', fn (): string => 'ok');
        $user = User::factory()->create();

        $this->actingAs($user)->get('/protected-test')->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->get('/protected-test')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_admin_authorization_succeeds_where_expected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('viewAdmin'));
    }

    public function test_sub_user_cannot_access_admin_functionality(): void
    {
        Route::middleware(['web', 'auth', 'admin'])->get('/admin-test', fn (): string => 'ok');
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin-test')->assertForbidden();
    }

    public function test_sub_user_can_access_an_assigned_class_subject(): void
    {
        [$schoolClass, $subject] = $this->createClassSubject();
        $user = User::factory()->create();
        $this->assignClassSubject($user, $schoolClass, $subject);

        $this->assertTrue($user->canAccessClassSubject($schoolClass, $subject));
        $this->assertTrue(Gate::forUser($user)->allows('viewClassSubject', [$schoolClass, $subject]));
    }

    public function test_sub_user_cannot_access_an_unassigned_class_subject(): void
    {
        [$assignedClass, $assignedSubject] = $this->createClassSubject();
        [$otherClass, $otherSubject] = $this->createClassSubject('JSS 3', 'Basic Science');
        $user = User::factory()->create();
        $this->assignClassSubject($user, $assignedClass, $assignedSubject);

        $this->assertFalse($user->canAccessClassSubject($otherClass, $otherSubject));
        $this->assertFalse(Gate::forUser($user)->allows('viewClassSubject', [$otherClass, $otherSubject]));
    }

    public function test_sub_user_can_access_a_lesson_belonging_to_an_assigned_class_subject(): void
    {
        [$schoolClass, $subject] = $this->createClassSubject();
        $user = User::factory()->create();
        $lesson = $this->createLesson($schoolClass, $subject);
        $this->assignClassSubject($user, $schoolClass, $subject);

        $this->assertTrue($user->canViewLesson($lesson));
        $this->assertTrue(Gate::forUser($user)->allows('view', $lesson));
        $this->assertTrue(Gate::forUser($user)->allows('download', $lesson));
    }

    public function test_sub_user_cannot_access_a_lesson_from_an_unassigned_class_subject(): void
    {
        [$assignedClass, $assignedSubject] = $this->createClassSubject();
        [$otherClass, $otherSubject] = $this->createClassSubject('JSS 3', 'Basic Science');
        $user = User::factory()->create();
        $lesson = $this->createLesson($otherClass, $otherSubject);
        $this->assignClassSubject($user, $assignedClass, $assignedSubject);

        $this->assertFalse($user->canViewLesson($lesson));
        $this->assertFalse(Gate::forUser($user)->allows('view', $lesson));
        $this->assertFalse(Gate::forUser($user)->allows('download', $lesson));
    }

    public function test_admin_can_access_all_lessons(): void
    {
        [$schoolClass, $subject] = $this->createClassSubject();
        $admin = User::factory()->admin()->create();
        $lesson = $this->createLesson($schoolClass, $subject);

        $this->assertTrue($admin->canViewLesson($lesson));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $lesson));
    }

    public function test_lesson_access_scope_returns_only_authorized_lessons_for_sub_user(): void
    {
        [$assignedClass, $assignedSubject] = $this->createClassSubject();
        [$otherClass, $otherSubject] = $this->createClassSubject('JSS 3', 'Basic Science');
        $user = User::factory()->create();
        $assignedLesson = $this->createLesson($assignedClass, $assignedSubject, 'Assigned Lesson');
        $unassignedLesson = $this->createLesson($otherClass, $otherSubject, 'Unassigned Lesson');
        $this->assignClassSubject($user, $assignedClass, $assignedSubject);

        $lessonIds = Lesson::query()->accessibleTo($user)->pluck('id')->all();

        $this->assertContains($assignedLesson->id, $lessonIds);
        $this->assertNotContains($unassignedLesson->id, $lessonIds);
    }

    public function test_lesson_consistency_validation_rejects_unrelated_term_or_class_subject(): void
    {
        [$schoolClass, $subject] = $this->createClassSubject();
        $session = AcademicSession::factory()->create();
        $otherSession = AcademicSession::factory()->create(['name' => '2027/2028']);
        $otherTerm = Term::factory()->for($otherSession, 'academicSession')->create(['name' => 'First Term']);
        $admin = User::factory()->admin()->create();

        $this->expectException(ValidationException::class);

        Lesson::query()->create([
            'title' => 'Invalid Lesson',
            'academic_session_id' => $session->id,
            'term_id' => $otherTerm->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'week_number' => 1,
            'lesson_number' => 1,
            'file_path' => 'lessons/invalid.pdf',
            'original_filename' => 'invalid.pdf',
            'uploaded_by' => $admin->id,
        ]);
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

    private function createLesson(SchoolClass $schoolClass, Subject $subject, string $title = 'Lesson'): Lesson
    {
        $session = AcademicSession::factory()->create();
        $term = Term::factory()->for($session, 'academicSession')->create(['name' => 'First Term']);
        $admin = User::factory()->admin()->create();

        return Lesson::query()->create([
            'title' => $title,
            'academic_session_id' => $session->id,
            'term_id' => $term->id,
            'school_class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'week_number' => 1,
            'lesson_number' => 1,
            'file_path' => 'lessons/'.str($title)->slug().'.pdf',
            'original_filename' => str($title)->slug().'.pdf',
            'file_type' => 'application/pdf',
            'file_size' => 1024,
            'uploaded_by' => $admin->id,
        ]);
    }
}

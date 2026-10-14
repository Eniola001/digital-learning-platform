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
use Tests\TestCase;

class SubUserNavigationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_active_sub_user_can_log_in_with_username_and_password(): void
    {
        $user = User::factory()->create([
            'username' => 'teacher-one',
            'password' => 'secret-password',
        ]);

        $this->post('/login', [
            'username' => 'teacher-one',
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_login_redirects_to_admin_panel(): void
    {
        User::factory()->admin()->create([
            'username' => 'admin-user',
            'password' => 'secret-password',
        ]);

        $this->post('/login', [
            'username' => 'admin-user',
            'password' => 'secret-password',
        ])->assertRedirect('/admin');
    }

    public function test_sub_user_login_redirects_to_dashboard(): void
    {
        User::factory()->create([
            'username' => 'sub-user',
            'password' => 'secret-password',
        ]);

        $this->post('/login', [
            'username' => 'sub-user',
            'password' => 'secret-password',
        ])->assertRedirect('/dashboard');
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::factory()->inactive()->create([
            'username' => 'inactive-user',
            'password' => 'secret-password',
        ]);

        $this->post('/login', [
            'username' => 'inactive-user',
            'password' => 'secret-password',
        ])->assertInvalid(['username']);

        $this->assertGuest();
    }

    public function test_sub_user_cannot_access_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_admin_is_redirected_away_from_sub_user_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/admin');
    }

    public function test_sub_user_can_access_dashboard(): void
    {
        [$user] = $this->createAssignedLessonContext();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Welcome, '.$user->name);
    }

    public function test_dashboard_shows_only_sessions_containing_accessible_lessons(): void
    {
        [$user, $session] = $this->createAssignedLessonContext(sessionName: '2026/2027');
        $unrelatedSession = AcademicSession::factory()->create(['name' => '2027/2028']);
        $this->createLessonForDifferentUser($unrelatedSession);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('2026/2027');
        $response->assertDontSee('2027/2028');
        $this->assertTrue($session->exists);
    }

    public function test_dashboard_shows_only_assigned_classes_and_subjects(): void
    {
        [$user] = $this->createAssignedLessonContext(className: 'JSS 2', subjectName: 'Mathematics');
        $this->createLessonForDifferentUser(className: 'JSS 3', subjectName: 'Basic Science');

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertSee('JSS 2');
        $response->assertSee('Mathematics');
        $response->assertDontSee('JSS 3');
        $response->assertDontSee('Basic Science');
    }

    public function test_user_with_no_assignments_sees_useful_empty_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('No lessons available yet');
    }

    public function test_user_can_navigate_assigned_session_term_class_subject(): void
    {
        [$user, $session, $term, $schoolClass, $subject] = $this->createAssignedLessonContext();

        $this->actingAs($user)->get(route('sessions.show', $session))->assertOk()->assertSee($term->name);
        $this->actingAs($user)->get(route('terms.show', [$session, $term]))->assertOk()->assertSee($schoolClass->name)->assertSee($subject->name);
        $this->actingAs($user)->get(route('subjects.lessons', [$session, $term, $schoolClass, $subject]))->assertOk()->assertSee('Week 1');
    }

    public function test_user_cannot_access_unassigned_class_by_changing_url(): void
    {
        [$user, $session, $term] = $this->createAssignedLessonContext();
        [$otherClass, $otherSubject] = $this->createClassSubject('JSS 3', 'Mathematics');

        $this->actingAs($user)
            ->get(route('subjects.lessons', [$session, $term, $otherClass, $otherSubject]))
            ->assertForbidden();
    }

    public function test_user_cannot_access_unassigned_subject_by_changing_url(): void
    {
        [$user, $session, $term, $schoolClass] = $this->createAssignedLessonContext();
        $otherSubject = Subject::factory()->create(['name' => 'Basic Science']);
        $schoolClass->subjects()->attach($otherSubject, ['created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user)
            ->get(route('subjects.lessons', [$session, $term, $schoolClass, $otherSubject]))
            ->assertForbidden();
    }

    public function test_invalid_session_term_pairing_is_rejected(): void
    {
        [$user, $session] = $this->createAssignedLessonContext();
        $otherSession = AcademicSession::factory()->create(['name' => '2027/2028']);
        $otherTerm = Term::factory()->for($otherSession, 'academicSession')->create(['name' => 'First Term']);

        $this->actingAs($user)
            ->get(route('terms.show', [$session, $otherTerm]))
            ->assertNotFound();
    }

    public function test_invalid_class_subject_pairing_is_rejected(): void
    {
        [$user, $session, $term, $schoolClass] = $this->createAssignedLessonContext();
        $unofferedSubject = Subject::factory()->create(['name' => 'French']);

        $this->actingAs($user)
            ->get(route('subjects.lessons', [$session, $term, $schoolClass, $unofferedSubject]))
            ->assertNotFound();
    }

    public function test_subject_page_shows_only_selected_lessons(): void
    {
        [$user, $session, $term, $schoolClass, $subject, $lesson] = $this->createAssignedLessonContext(title: 'Introduction to Algebra');
        $otherLesson = $this->createLesson($session, $term, $schoolClass, $subject, 'Second Lesson', 1, 2);
        $this->createAssignedLessonContext(sessionName: '2028/2029', title: 'Unrelated Lesson');

        $response = $this->actingAs($user)->get(route('subjects.lessons', [$session, $term, $schoolClass, $subject]));

        $response->assertSee('Introduction to Algebra');
        $response->assertSee('Second Lesson');
        $response->assertDontSee('Unrelated Lesson');
        $this->assertTrue($lesson->exists);
        $this->assertTrue($otherLesson->exists);
    }

    public function test_lessons_are_ordered_by_week_then_lesson_number_and_grouped_by_week(): void
    {
        [$user, $session, $term, $schoolClass, $subject] = $this->createAssignedLessonContext(title: 'Week One Lesson Two', weekNumber: 1, lessonNumber: 2);
        $this->createLesson($session, $term, $schoolClass, $subject, 'Week One Lesson One', 1, 1);
        $this->createLesson($session, $term, $schoolClass, $subject, 'Week Two Lesson One', 2, 1);

        $this->actingAs($user)
            ->get(route('subjects.lessons', [$session, $term, $schoolClass, $subject]))
            ->assertSeeInOrder([
                'Week 1',
                'Lesson 1 - Week One Lesson One',
                'Lesson 2 - Week One Lesson Two',
                'Week 2',
                'Lesson 1 - Week Two Lesson One',
            ]);
    }

    public function test_lesson_titles_and_secure_actions_render(): void
    {
        [$user, $session, $term, $schoolClass, $subject, $lesson] = $this->createAssignedLessonContext(title: 'Fractions and Ratios');

        $response = $this->actingAs($user)->get(route('subjects.lessons', [$session, $term, $schoolClass, $subject]));

        $response->assertSee('Fractions and Ratios');
        $response->assertSee(route('lessons.view', $lesson), false);
        $response->assertSee(route('lessons.download', $lesson), false);
    }

    public function test_authenticated_sub_user_loses_dashboard_access_after_deactivation(): void
    {
        [$user] = $this->createAssignedLessonContext();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_authenticated_sub_user_loses_lesson_browsing_access_after_deactivation(): void
    {
        [$user, $session, $term, $schoolClass, $subject] = $this->createAssignedLessonContext();

        $this->actingAs($user)->get(route('subjects.lessons', [$session, $term, $schoolClass, $subject]))->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->get(route('subjects.lessons', [$session, $term, $schoolClass, $subject]))->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_user_cannot_access_subject_merely_because_subject_exists_globally(): void
    {
        [$user, $session, $term, $schoolClass] = $this->createAssignedLessonContext(subjectName: 'Mathematics');
        $globalSubject = Subject::factory()->create(['name' => 'English Language']);
        $schoolClass->subjects()->attach($globalSubject, ['created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user)
            ->get(route('subjects.lessons', [$session, $term, $schoolClass, $globalSubject]))
            ->assertForbidden();
    }

    public function test_class_subject_authorization_requires_exact_assignment(): void
    {
        [$user, $session, $term, , $subject] = $this->createAssignedLessonContext(className: 'JSS 2', subjectName: 'Mathematics');
        [$otherClass] = $this->createClassSubject('JSS 3', 'Mathematics', $subject);

        $this->actingAs($user)
            ->get(route('subjects.lessons', [$session, $term, $otherClass, $subject]))
            ->assertForbidden();
    }

    /**
     * @return array{User, AcademicSession, Term, SchoolClass, Subject, Lesson}
     */
    private function createAssignedLessonContext(
        string $sessionName = '2026/2027',
        string $termName = 'First Term',
        string $className = 'JSS 2',
        string $subjectName = 'Mathematics',
        string $title = 'Introduction to Algebra',
        int $weekNumber = 1,
        int $lessonNumber = 1,
    ): array {
        $user = User::factory()->create();
        $session = AcademicSession::factory()->create(['name' => $sessionName]);
        $term = Term::factory()->for($session, 'academicSession')->create(['name' => $termName]);
        [$schoolClass, $subject] = $this->createClassSubject($className, $subjectName);
        $this->assignClassSubject($user, $schoolClass, $subject);
        $lesson = $this->createLesson($session, $term, $schoolClass, $subject, $title, $weekNumber, $lessonNumber);

        return [$user, $session, $term, $schoolClass, $subject, $lesson];
    }

    private function createLessonForDifferentUser(
        ?AcademicSession $session = null,
        string $className = 'JSS 3',
        string $subjectName = 'Basic Science',
    ): Lesson {
        $session ??= AcademicSession::factory()->create();
        $term = Term::factory()->for($session, 'academicSession')->create(['name' => 'First Term']);
        [$schoolClass, $subject] = $this->createClassSubject($className, $subjectName);

        return $this->createLesson($session, $term, $schoolClass, $subject, 'Unrelated Lesson');
    }

    /**
     * @return array{SchoolClass, Subject}
     */
    private function createClassSubject(string $className, string $subjectName, ?Subject $subject = null): array
    {
        $schoolClass = SchoolClass::query()->firstOrCreate(['name' => $className]);
        $subject ??= Subject::query()->firstOrCreate(['name' => $subjectName]);

        DB::table('class_subjects')->updateOrInsert(
            [
                'school_class_id' => $schoolClass->id,
                'subject_id' => $subject->id,
            ],
            [
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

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
            'original_filename' => str($title)->slug().'.pdf',
            'file_type' => 'application/pdf',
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

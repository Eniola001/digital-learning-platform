<?php

namespace Tests\Feature;

use App\Filament\Resources\Lessons\Pages\CreateLesson;
use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\Term;
use App\Models\User;
use App\Services\AdminDeletionGuard;
use Filament\Forms\Components\Select;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AcademicSessionTermsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_new_sessions_have_independent_standard_terms(): void
    {
        $firstSession = AcademicSession::factory()->create();
        $secondSession = AcademicSession::factory()->create();

        foreach ([$firstSession, $secondSession] as $session) {
            $terms = $session->terms()->orderBy('id')->get();

            $this->assertSame(['First Term', 'Second Term', 'Third Term'], $terms->pluck('name')->all());
            $this->assertSame([$session->id], $terms->pluck('academic_session_id')->unique()->values()->all());
        }

        $this->assertSame(6, Term::query()->count());
    }

    public function test_standard_term_creation_is_idempotent_and_preserves_ids(): void
    {
        $session = AcademicSession::factory()->create();
        $originalIds = $session->terms()->orderBy('id')->pluck('id')->all();

        $session->ensureStandardTerms();
        $session->ensureStandardTerms();
        $session->update(['name' => '2030/2031']);

        $this->assertSame($originalIds, $session->terms()->orderBy('id')->pluck('id')->all());
        $this->assertSame(3, $session->terms()->count());
    }

    public function test_duplicate_term_names_are_still_rejected_by_database(): void
    {
        $session = AcademicSession::factory()->create();

        $this->expectException(QueryException::class);

        $session->terms()->create(['name' => 'First Term']);
    }

    public function test_backfill_fills_missing_terms_without_changing_existing_records(): void
    {
        $partialSession = AcademicSession::factory()->createQuietly();
        $emptySession = AcademicSession::factory()->createQuietly();
        $originalTerm = $partialSession->terms()->create(['name' => 'First Term']);
        $originalUpdatedAt = $originalTerm->updated_at->toDateTimeString();
        $migration = require database_path('migrations/2026_10_14_185837_backfill_standard_terms_for_academic_sessions.php');

        $migration->up();
        $migration->up();

        foreach ([$partialSession, $emptySession] as $session) {
            $this->assertSame(['First Term', 'Second Term', 'Third Term'], $session->terms()->orderBy('id')->pluck('name')->all());
        }

        $this->assertSame($originalTerm->id, $partialSession->terms()->where('name', 'First Term')->value('id'));
        $this->assertSame($originalUpdatedAt, $originalTerm->fresh()->updated_at->toDateTimeString());
        $this->assertSame(6, Term::query()->count());
    }

    public function test_seeder_can_run_twice_without_duplicating_standard_terms(): void
    {
        $this->seed();
        $this->seed();

        $session = AcademicSession::query()->where('name', '2026/2027')->firstOrFail();

        $this->assertSame(['First Term', 'Second Term', 'Third Term'], $session->terms()->orderBy('id')->pluck('name')->all());
    }

    public function test_lesson_form_only_offers_the_selected_sessions_generated_terms(): void
    {
        $admin = User::factory()->admin()->create();
        $firstSession = AcademicSession::factory()->create();
        $secondSession = AcademicSession::factory()->create();
        $this->actingAs($admin);

        $component = Livewire::test(CreateLesson::class)
            ->fillForm(['academic_session_id' => $firstSession->id])
            ->assertFormFieldExists('term_id', function (Select $field) use ($firstSession): bool {
                $this->assertSame($firstSession->terms()->orderBy('name')->pluck('name', 'id')->all(), $field->getOptions());

                return true;
            });

        $component->fillForm(['academic_session_id' => $secondSession->id])
            ->assertFormFieldExists('term_id', function (Select $field) use ($secondSession): bool {
                $this->assertSame($secondSession->terms()->orderBy('name')->pluck('name', 'id')->all(), $field->getOptions());

                return true;
            });
    }

    public function test_lesson_factory_uses_a_generated_term_from_its_session(): void
    {
        $lesson = Lesson::factory()->make();

        $this->assertSame($lesson->academic_session_id, $lesson->term->academic_session_id);
        $this->assertSame('First Term', $lesson->term->name);
        $this->assertSame(3, $lesson->academicSession->terms()->count());
    }

    public function test_session_deletion_guard_still_protects_generated_terms(): void
    {
        $session = AcademicSession::factory()->create();

        $this->assertSame('This academic session has terms and cannot be deleted.', AdminDeletionGuard::academicSessionBlockReason($session));
    }
}

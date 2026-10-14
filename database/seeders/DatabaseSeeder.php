<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $academicSession = AcademicSession::query()->firstOrCreate(
            ['name' => '2026/2027'],
            [
                'starts_at' => '2026-09-01',
                'ends_at' => '2027-07-31',
            ],
        );

        foreach (['First Term', 'Second Term', 'Third Term'] as $termName) {
            Term::query()->firstOrCreate([
                'academic_session_id' => $academicSession->id,
                'name' => $termName,
            ]);
        }

        $classes = collect(['JSS 1', 'JSS 2', 'JSS 3'])
            ->mapWithKeys(fn (string $name): array => [$name => SchoolClass::query()->firstOrCreate(['name' => $name])]);

        $subjects = collect(['Mathematics', 'English Language', 'Basic Science'])
            ->mapWithKeys(fn (string $name): array => [$name => Subject::query()->firstOrCreate(['name' => $name])]);

        foreach ($classes as $schoolClass) {
            foreach ($subjects as $subject) {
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
            }
        }

        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Development Admin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ],
        );

        $teacher1 = User::query()->updateOrCreate(
            ['username' => 'teacher1'],
            [
                'name' => 'Teacher One',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUB_USER,
                'is_active' => true,
            ],
        );

        $teacher2 = User::query()->updateOrCreate(
            ['username' => 'teacher2'],
            [
                'name' => 'Teacher Two',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUB_USER,
                'is_active' => true,
            ],
        );

        $this->assignClassSubject($teacher1, $classes['JSS 2'], $subjects['Mathematics']);
        $this->assignClassSubject($teacher1, $classes['JSS 2'], $subjects['English Language']);
        $this->assignClassSubject($teacher2, $classes['JSS 3'], $subjects['Mathematics']);
        $this->assignClassSubject($teacher2, $classes['JSS 3'], $subjects['Basic Science']);
    }

    private function assignClassSubject(User $user, SchoolClass $schoolClass, Subject $subject): void
    {
        DB::table('user_class_subjects')->updateOrInsert(
            [
                'user_id' => $user->id,
                'school_class_id' => $schoolClass->id,
                'subject_id' => $subject->id,
            ],
            [
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );
    }
}

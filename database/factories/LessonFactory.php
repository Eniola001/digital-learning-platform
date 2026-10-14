<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\Lesson;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $academicSession = AcademicSession::factory();
        $schoolClass = SchoolClass::factory();
        $subject = Subject::factory();

        return [
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->sentence(),
            'academic_session_id' => $academicSession,
            'term_id' => fn (array $attributes): int => AcademicSession::query()->findOrFail($attributes['academic_session_id'])->terms()->where('name', 'First Term')->value('id'),
            'school_class_id' => $schoolClass,
            'subject_id' => $subject,
            'week_number' => fake()->numberBetween(1, 12),
            'lesson_number' => fake()->numberBetween(1, 5),
            'file_path' => 'lessons/'.fake()->uuid().'.pdf',
            'original_filename' => fake()->slug().'.pdf',
            'file_type' => 'application/pdf',
            'file_size' => fake()->numberBetween(1024, 4096000),
            'uploaded_by' => User::factory()->admin(),
        ];
    }
}

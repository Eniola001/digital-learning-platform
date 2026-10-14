<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicSession>
 */
class AcademicSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static $year = 2100;

        $year++;

        return [
            'name' => $year.'/'.($year + 1),
            'starts_at' => "{$year}-09-01",
            'ends_at' => ($year + 1).'-07-31',
        ];
    }
}

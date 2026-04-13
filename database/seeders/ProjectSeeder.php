<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $timeframes = [
            'today' => fn() => now(),
            'week'  => fn() => now()->subDays(rand(1, 6)),
            'month' => fn() => now()->subDays(rand(7, 29)),
            'year'  => fn() => now()->subMonths(rand(1, 11)),
        ];

        $projectsData = [];
        $now = now();

        foreach ($timeframes as $period => $dateGenerator) {
            $count = rand(5, 25);

            $chunk = Project::factory()
                ->count($count)
                ->make()
                ->map(function ($project) use ($dateGenerator, $now) {
                    $date = $dateGenerator();
                    return array_merge($project->getAttributes(), [
                        'created_at' => $date,
                        'updated_at' => $date->copy()->addHours(rand(1, 10)),
                    ]);
                })
                ->toArray();

            $projectsData = array_merge($projectsData, $chunk);
        }   
        Project::insert($projectsData);
    }
}
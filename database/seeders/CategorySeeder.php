<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed technical interview categories.
     */
    public function run(): void
    {
        $categories = [
            // Frontend
            'React',
            'Vue',
            'JavaScript',
            'TypeScript',
            'HTML & CSS',

            // Backend & Frameworks
            'PHP',
            'Laravel',
            'Node.js',
            'Python',
            'APIs & REST',

            // Databases
            'MySQL',
            'PostgreSQL',
            'SQL & Databases',
            'NoSQL & Redis',

            // CS Fundamentals & Architecture
            'Data Structures',
            'Algorithms',
            'System Design',
            'OOP & Design Patterns',

            // DevOps & Engineering
            'Git',
            'Docker',
            'Testing',
            'Web Security',
        ];

        foreach ($categories as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}

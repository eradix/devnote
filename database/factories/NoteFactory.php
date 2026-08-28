<?php

namespace Database\Factories;

use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    public function definition(): array
    {
        $body = fake()->paragraphs(3, true);

        return [
            'user_id' => User::factory(),
            'title' => fake()->unique()->sentence(3),
            'body_md' => $body,
            'body_html' => Str::markdown($body),
            'pinned' => false,
        ];
    }
}

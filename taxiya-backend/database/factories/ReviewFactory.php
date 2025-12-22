<?php


namespace Database\Factories;

use App\Models\Review;
use App\Models\Ride;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    protected $model = Review::class;

    public function definition(): array
    {
        $ride = Ride::factory()->completed()->create();
        $tags = [
            'Poli', 'Professionnel', 'Voiture propre', 'Conduite sûre',
            'Ponctuel', 'Sympathique', 'Bon trajet', 'Recommandé'
        ];

        return [
            'ride_id' => $ride->id,
            'reviewer_id' => $ride->user_id,
            'reviewee_id' => $ride->driver_id,
            'reviewer_type' => 'user',
            'rating' => $this->faker->numberBetween(4, 5),
            'comment' => $this->faker->sentence(10),
            'tags' => $this->faker->randomElements($tags, $this->faker->numberBetween(2, 4)),
            'is_visible' => true,
        ];
    }

    /**
     * Indicate that the review is from a driver.
     */
    public function fromDriver(): static
    {
        return $this->state(function (array $attributes) {
            $ride = Ride::find($attributes['ride_id']);
            return [
                'reviewer_id' => $ride->driver_id,
                'reviewee_id' => $ride->user_id,
                'reviewer_type' => 'driver',
            ];
        });
    }
}
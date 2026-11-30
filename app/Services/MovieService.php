<?php

namespace App\Services;

use App\Models\Movie;
use Illuminate\Validation\ValidationException;




class MovieService
{
    


    public function create(array $data): Movie
    {
        return Movie::create($data);
    }

    


    public function update(Movie $movie, array $data): Movie
    {
        $movie->update($data);

        return $movie;
    }

    




    public function delete(Movie $movie): void
    {
        if ($movie->sessions()->exists()) {
            throw ValidationException::withMessages([
                'movie' => 'Фильм нельзя удалить: для него уже созданы сеансы.',
            ]);
        }

        $movie->delete();
    }
}

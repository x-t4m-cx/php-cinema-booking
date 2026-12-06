<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMovieRequest;
use App\Http\Requests\UpdateMovieRequest;
use App\Models\Movie;
use App\Services\MovieService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MovieController extends Controller
{
    public function __construct(private readonly MovieService $movies) {}

    public function index(): View
    {
        return view('movies.index', [
            'movies' => Movie::query()
                ->withCount('sessions')
                ->orderBy('title')
                ->paginate(10),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Movie::class);

        return view('movies.create', [
            'movie' => new Movie,
        ]);
    }

    public function store(StoreMovieRequest $request): RedirectResponse
    {
        $this->authorize('create', Movie::class);

        $movie = $this->movies->create($request->validated());

        return redirect()
            ->route('movies.show', $movie)
            ->with('status', "Фильм «{$movie->title}» добавлен.");
    }

    public function show(Movie $movie): View
    {
        return view('movies.show', [
            'movie' => $movie->loadCount('sessions'),
        ]);
    }

    public function edit(Movie $movie): View
    {
        $this->authorize('update', $movie);

        return view('movies.edit', [
            'movie' => $movie,
        ]);
    }

    public function update(UpdateMovieRequest $request, Movie $movie): RedirectResponse
    {
        $this->authorize('update', $movie);

        $this->movies->update($movie, $request->validated());

        return redirect()
            ->route('movies.show', $movie)
            ->with('status', 'Изменения сохранены.');
    }

    public function destroy(Movie $movie): RedirectResponse
    {
        $this->authorize('delete', $movie);

        $this->movies->delete($movie);

        return redirect()
            ->route('movies.index')
            ->with('status', "Фильм «{$movie->title}» удалён.");
    }
}

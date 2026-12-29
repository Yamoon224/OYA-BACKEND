<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Presentation;

use App\Modules\Catalog\Application\Favorites;
use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Shared\Domain\DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class FavoriteController
{
    public function __construct(private readonly Favorites $favorites, private readonly CurrentActor $actor) {}

    public function index(): JsonResponse
    {
        return new JsonResponse(['data' => $this->favorites->of($this->actor->get()->userId)]);
    }

    public function store(string $id): Response
    {
        if (! $this->favorites->add($this->actor->get()->userId, $id)) {
            throw DomainException::notFound();
        }

        return response()->noContent();
    }

    public function destroy(string $id): Response
    {
        $this->favorites->remove($this->actor->get()->userId, $id);

        return response()->noContent();
    }
}

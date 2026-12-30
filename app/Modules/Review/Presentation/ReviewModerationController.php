<?php

declare(strict_types=1);

namespace App\Modules\Review\Presentation;

use App\Modules\Catalog\Contracts\ResourceCatalog;
use App\Modules\Catalog\Contracts\ResourceData;
use App\Modules\Identity\Contracts\Actor;
use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Review\Application\Reviews;
use App\Modules\Review\Contracts\ReviewRemoved;
use App\Modules\Shared\Domain\DomainException;
use App\Modules\Shared\Presentation\ListQuery;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Managers read the opinions on their resources and remove the abusive ones. */
final class ReviewModerationController
{
    public function __construct(
        private readonly Reviews $reviews,
        private readonly ResourceCatalog $catalog,
        private readonly CurrentActor $actor,
    ) {}

    public function index(Request $request, UserDirectory $users): JsonResponse
    {
        $list = ListQuery::from($request, ['created_at', 'rating', 'resource_name', 'author']);
        $actor = $this->actor->get();
        $all = $this->reviews->latest();
        $resources = [];

        foreach (array_unique(array_column($all, 'resource_id')) as $id) {
            $resources[$id] = $this->catalog->find($id);
        }

        $visible = array_values(array_filter($all, fn (array $r): bool => $this->manages($actor, $resources[$r['resource_id']])));
        $contacts = $users->contacts(array_values(array_unique(array_column($visible, 'user_id'))));

        return $list->respond(array_map(fn (array $review): array => [
            'id' => $review['id'],
            'resource_id' => $review['resource_id'],
            'resource_name' => $resources[$review['resource_id']]->name ?? '',
            'author' => isset($contacts[$review['user_id']]) ? $contacts[$review['user_id']]->name : '',
            'rating' => $review['rating'],
            'comment' => $review['comment'],
            'created_at' => $review['created_at'],
        ], $visible));
    }

    public function destroy(Dispatcher $events, string $id): Response
    {
        $review = $this->reviews->find($id);
        $actor = $this->actor->get();

        // Another establishment's review does not exist, as far as this person knows.
        if ($review === null || ! $this->manages($actor, $this->catalog->find($review['resource_id']))) {
            throw DomainException::notFound();
        }

        $this->reviews->delete($id);
        $events->dispatch(new ReviewRemoved($actor->userId, $id, $review['resource_id'], $review['rating']));

        return response()->noContent();
    }

    private function manages(Actor $actor, ?ResourceData $resource): bool
    {
        return $resource !== null && $actor->worksAt($resource->establishmentId);
    }
}

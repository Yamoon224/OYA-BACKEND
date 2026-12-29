<?php

declare(strict_types=1);

namespace App\Modules\Review\Presentation;

use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Review\Application\ReviewPolicy;
use App\Modules\Review\Application\Reviews;
use App\Modules\Shared\Domain\DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

final class ReviewController
{
    public function __construct(
        private readonly Reviews $reviews,
        private readonly ReviewPolicy $policy,
        private readonly UserDirectory $users,
    ) {}

    /** Public: the average, how the ratings spread, and the comments. */
    public function index(Request $request, string $id): JsonResponse
    {
        $this->policy->assertPublished($id);
        $data = $request->validate(['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'between:1,50']]);
        $page = (int) ($data['page'] ?? 1);
        $perPage = (int) ($data['per_page'] ?? 6);

        $result = $this->reviews->page($id, $page, $perPage);
        $distribution = $this->reviews->distribution($id);
        $count = array_sum($distribution);
        $sum = array_sum(array_map(fn (int $rating, int $total): int => $rating * $total, array_keys($distribution), $distribution));
        $contacts = $this->users->contacts(array_values(array_unique(array_column($result['items'], 'user_id'))));

        return new JsonResponse([
            'data' => array_map(fn (array $review): array => [
                'id' => $review['id'],
                // Only the first name is public.
                'author' => isset($contacts[$review['user_id']]) ? Str::before($contacts[$review['user_id']]->name, ' ') : '',
                'rating' => $review['rating'],
                'comment' => $review['comment'],
                'created_at' => $review['created_at'],
            ], $result['items']),
            'summary' => [
                'count' => $count,
                'average' => $count === 0 ? null : round($sum / $count, 1),
                'distribution' => array_values($distribution),
            ],
            'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => $result['total']],
        ]);
    }

    /** What the signed in person wrote, and whether they may write. */
    public function mine(CurrentActor $actor, string $id): JsonResponse
    {
        $this->policy->assertPublished($id);
        $me = $actor->get();
        $review = $this->reviews->by($me->userId, $id);

        return new JsonResponse(['data' => [
            'refusal' => $this->policy->refusal($me, $id),
            'review' => $review === null ? null : ['rating' => $review['rating'], 'comment' => $review['comment']],
        ]]);
    }

    public function store(Request $request, CurrentActor $actor, string $id): Response
    {
        $this->policy->assertPublished($id);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $me = $actor->get();
        $refusal = $this->policy->refusal($me, $id);

        if ($refusal !== null) {
            throw new DomainException($refusal, 403);
        }

        $this->reviews->save($me->userId, $id, (int) $data['rating'], $data['comment']);

        return response()->noContent();
    }

    public function destroy(CurrentActor $actor, string $id): Response
    {
        $this->reviews->remove($actor->get()->userId, $id);

        return response()->noContent();
    }
}

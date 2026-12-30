<?php

declare(strict_types=1);

namespace App\Modules\Review\Application;

interface Reviews
{
    /**
     * @return array{items: list<array{id: string, user_id: string, rating: int, comment: string, created_at: string}>, total: int} latest first
     */
    public function page(string $resourceId, int $page, int $perPage): array;

    /** @return array<int, int> number of reviews for each rating from 1 to 5 */
    public function distribution(string $resourceId): array;

    /** @return array{id: string, user_id: string, rating: int, comment: string, created_at: string}|null */
    public function by(string $userId, string $resourceId): ?array;

    public function save(string $userId, string $resourceId, int $rating, string $comment): void;

    /** @return list<array{id: string, resource_id: string, user_id: string, rating: int, comment: string, created_at: string}> every review, latest first */
    public function latest(): array;

    /** @return array{resource_id: string, rating: int}|null */
    public function find(string $reviewId): ?array;

    public function delete(string $reviewId): void;

    public function remove(string $userId, string $resourceId): void;
}

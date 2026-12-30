<?php

declare(strict_types=1);

namespace App\Modules\Review\Infrastructure;

use App\Modules\Identity\Contracts\AccountDeleting;
use App\Modules\Identity\Contracts\PersonalDataSource;
use App\Modules\Review\Application\Reviews;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseReviews implements PersonalDataSource, Reviews
{
    public function page(string $resourceId, int $page, int $perPage): array
    {
        $query = $this->of($resourceId);
        $total = $query->count();
        $items = $query->orderByDesc('created_at')->orderByDesc('id')->forPage($page, $perPage)->get()
            ->map($this->present(...))->all();

        return ['items' => array_values($items), 'total' => $total];
    }

    public function distribution(string $resourceId): array
    {
        $counts = $this->of($resourceId)->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $distribution = [];

        foreach (range(1, 5) as $rating) {
            $distribution[$rating] = (int) ($counts[$rating] ?? 0);
        }

        return $distribution;
    }

    public function by(string $userId, string $resourceId): ?array
    {
        $row = $this->of($resourceId)->where('user_id', $userId)->first();

        return $row === null ? null : $this->present($row);
    }

    public function save(string $userId, string $resourceId, int $rating, string $comment): void
    {
        $now = now();
        DB::table('reviews')->upsert(
            [[
                'id' => (string) Str::uuid7(), 'resource_id' => $resourceId, 'user_id' => $userId,
                'rating' => $rating, 'comment' => $comment, 'created_at' => $now, 'updated_at' => $now,
            ]],
            ['resource_id', 'user_id'],
            ['rating', 'comment', 'updated_at'],
        );
    }

    public function latest(): array
    {
        // Bounded, so that one request never reads without limit.
        return array_values(DB::table('reviews')->orderByDesc('created_at')->orderByDesc('id')->limit(10_000)->get()
            ->map(fn (object $row): array => [...$this->present($row), 'resource_id' => (string) ((array) $row)['resource_id']])->all());
    }

    public function find(string $reviewId): ?array
    {
        $row = (array) DB::table('reviews')->where('id', $reviewId)->first();

        return $row === [] ? null : ['resource_id' => (string) $row['resource_id'], 'rating' => (int) $row['rating']];
    }

    public function delete(string $reviewId): void
    {
        DB::table('reviews')->where('id', $reviewId)->delete();
    }

    public function remove(string $userId, string $resourceId): void
    {
        $this->of($resourceId)->where('user_id', $userId)->delete();
    }

    public function handle(AccountDeleting $event): void
    {
        DB::table('reviews')->where('user_id', $event->userId)->delete();
    }

    public function section(): string
    {
        return 'reviews';
    }

    public function exportFor(string $userId): array
    {
        return array_values(DB::table('reviews')->where('user_id', $userId)
            ->get(['resource_id', 'rating', 'comment', 'created_at'])
            ->map(fn (object $row): array => (array) $row)->all());
    }

    private function of(string $resourceId): Builder
    {
        return DB::table('reviews')->where('resource_id', $resourceId);
    }

    /** @return array{id: string, user_id: string, rating: int, comment: string, created_at: string} */
    private function present(object $row): array
    {
        $data = (array) $row;

        return [
            'id' => (string) $data['id'],
            'user_id' => (string) $data['user_id'],
            'rating' => (int) $data['rating'],
            'comment' => (string) $data['comment'],
            'created_at' => Carbon::parse((string) $data['created_at'], 'UTC')->toAtomString(),
        ];
    }
}

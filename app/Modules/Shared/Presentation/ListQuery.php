<?php

declare(strict_types=1);

namespace App\Modules\Shared\Presentation;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Page, page size and sort order of a staff list: ?page=2&per_page=25|all&sort=name&dir=desc */
final readonly class ListQuery
{
    /** What "all" stands for: a bound, so that one request never reads without limit. */
    private const ALL = 10000;

    private function __construct(
        public int $page,
        public int $perPage,
        public ?string $sort,
        public bool $descending,
        public bool $asked,
    ) {}

    /** @param list<string> $sortable the only columns that may be sorted on */
    public static function from(Request $request, array $sortable, int $perPage = 30): self
    {
        $data = $request->validate([
            'page' => ['integer', 'min:1'],
            'per_page' => ['regex:/^(all|[1-9][0-9]{0,2})$/'],
            'sort' => [Rule::in($sortable)],
            'dir' => [Rule::in(['asc', 'desc'])],
        ]);
        $size = $data['per_page'] ?? null;

        return new self(
            (int) ($data['page'] ?? 1),
            $size === null ? $perPage : ($size === 'all' ? self::ALL : (int) $size),
            $data['sort'] ?? null,
            ($data['dir'] ?? 'asc') === 'desc',
            isset($data['page']) || $size !== null,
        );
    }

    /** @return array{page: int, per_page: int, total: int} */
    public function meta(int $total): array
    {
        return ['page' => $this->page, 'per_page' => $this->perPage, 'total' => $total];
    }

    /**
     * For lists built in memory. Without page nor per_page the whole list is answered, as
     * the menus and drop-downs that read it expect.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function respond(array $rows): JsonResponse
    {
        if ($this->sort !== null) {
            $key = $this->sort;
            usort($rows, function (array $a, array $b) use ($key): int {
                $x = data_get($a, $key);
                $y = data_get($b, $key);
                $order = is_string($x) && is_string($y) ? strnatcasecmp($x, $y) : $x <=> $y;

                return $this->descending ? -$order : $order;
            });
        }

        if (! $this->asked) {
            return new JsonResponse(['data' => $rows]);
        }

        return new JsonResponse([
            'data' => array_slice($rows, ($this->page - 1) * $this->perPage, $this->perPage),
            'meta' => $this->meta(count($rows)),
        ]);
    }
}

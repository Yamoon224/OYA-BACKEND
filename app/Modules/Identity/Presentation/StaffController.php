<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation;

use App\Modules\Identity\Application\Account;
use App\Modules\Identity\Application\Accounts;
use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Contracts\UserAccessChanged;
use App\Modules\Shared\Domain\DomainException;
use App\Modules\Shared\Presentation\ListQuery;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** BO-10, administrators only. */
final class StaffController
{
    public function __construct(
        private readonly Accounts $accounts,
        private readonly CurrentActor $actor,
        private readonly Dispatcher $events,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $list = ListQuery::from($request, ['name', 'email', 'role', 'disabled']);
        $result = $this->accounts->staff($list->page, $list->perPage, $list->sort, $list->descending);

        return new JsonResponse([
            'data' => array_map(fn (Account $a): array => $a->toArray(), $result['items']),
            'meta' => $list->meta($result['total']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            ...$this->accessRules(),
        ]);

        $account = $this->accounts->createStaff($data['name'], $data['email'], Role::from($data['role']), $this->ids($data));
        $this->announce($account);

        return new JsonResponse(['data' => $account->toArray()], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([...$this->accessRules(), 'disabled' => ['required', 'boolean']]);
        $target = $this->accounts->find($id) ?? throw DomainException::notFound();

        // Clients are not managed here, and nobody can lock themselves out.
        if ($target->role === Role::Client || $id === $this->actor->get()->userId) {
            throw DomainException::forbidden();
        }

        $account = $this->accounts->updateAccess($id, Role::from($data['role']), $this->ids($data), (bool) $data['disabled']);
        $this->announce($account);

        return new JsonResponse(['data' => $account->toArray()]);
    }

    /** @return array<string, list<mixed>> */
    private function accessRules(): array
    {
        return [
            'role' => ['required', Rule::in([Role::Agent->value, Role::Manager->value, Role::Admin->value])],
            'establishment_ids' => ['present', 'array'],
            'establishment_ids.*' => ['uuid', 'exists:establishments,id'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function ids(array $data): array
    {
        return array_values(array_map(strval(...), (array) $data['establishment_ids']));
    }

    private function announce(Account $a): void
    {
        $this->events->dispatch(new UserAccessChanged($this->actor->get()->userId, $a->id, $a->role, $a->establishmentIds, $a->disabled));
    }
}

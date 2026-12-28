<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

interface CurrentActor
{
    public function get(): Actor;
}

<?php

declare(strict_types=1);

namespace App\Modules\Transport\Infrastructure;

use App\Modules\Transport\Domain\VoiceCaller;
use Illuminate\Http\Client\Factory;

final class TwilioVoiceCaller implements VoiceCaller
{
    public function __construct(
        private readonly Factory $http,
        private readonly string $sid,
        private readonly string $token,
        private readonly string $from,
    ) {}

    public function call(string $phone, string $message): bool
    {
        $say = '<Say language="fr-FR">'.htmlspecialchars($message, ENT_XML1 | ENT_QUOTES).'</Say>';

        $this->http->withBasicAuth($this->sid, $this->token)->asForm()->timeout(15)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->sid}/Calls.json", [
                // Operators only take the international form, without spaces.
                'To' => preg_replace('/[^+0-9]/', '', $phone),
                'From' => $this->from,
                'Twiml' => "<Response>{$say}<Pause length=\"1\"/>{$say}</Response>",
            ])->throw();

        return true;
    }
}

<?php

namespace App\Bots\Telegram;


class TelegramBot extends \SergiX44\Nutgram\Nutgram
{
    public function __construct(string $token, array $config = [])
    {
        parent::__construct($token, array_replace_recursive($this->getDefaultConfig(), $config));
    }

    public static function getPublicId(): string
    {
        return config('telegram.public_id');
    }

    protected function getDefaultConfig(): array
    {
        $relayBaseUrl = trim((string) config('telegram.relay_base_url'));
        if ($relayBaseUrl === '') {
            return [];
        }

        return [
            'api_url' => rtrim($relayBaseUrl, '/'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SystemSetting;

final class PuterSettings
{
    /** @return array{enabled: bool, loginHint: string, promptMode: string, model: string} */
    public static function forClient(): array
    {
        $settings = SystemSetting::getMany(['puter_enabled', 'puter_login_hint', 'puter_prompt_mode']);

        return [
            'enabled' => ($settings['puter_enabled'] ?? '1') === '1',
            'loginHint' => (string) ($settings['puter_login_hint'] ?? ''),
            'promptMode' => (string) ($settings['puter_prompt_mode'] ?? 'login'),
            'model' => 'gemini-2.5-flash',
        ];
    }
}

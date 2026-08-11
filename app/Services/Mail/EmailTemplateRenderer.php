<?php

namespace App\Services\Mail;

use App\Models\Master\EmailTemplate;
use App\Services\Concerns\BaseService;

class EmailTemplateRenderer extends BaseService
{
    /**
     * @param  array<string, mixed>  $variables
     * @return array{subject: string, body: string}|null
     */
    public function render(string $code, array $variables = []): ?array
    {
        $template = EmailTemplate::query()
            ->active()
            ->where('code', $code)
            ->first();

        if (! $template) {
            return null;
        }

        return [
            'subject' => $this->replace($template->subject, $variables),
            'body' => $this->replace($template->body, $variables),
        ];
    }

    /**
     * @param  array<string, mixed>  $variables
     */
    protected function replace(string $content, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $content = str_replace('{{'.$key.'}}', (string) $value, $content);
        }

        return $content;
    }
}

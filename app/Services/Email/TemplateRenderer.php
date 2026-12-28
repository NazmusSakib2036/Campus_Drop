<?php

namespace App\Services\Email;

use App\Models\EmailTemplate;

class TemplateRenderer
{
    /**
     * Forbidden sensitive variable keys that must NEVER be interpolated into any email.
     */
    private const FORBIDDEN_KEYS = ['password', 'password_hash', 'remember_token', 'api_key', 'smtp_password', 'secret'];

    /**
     * Supplier keys strictly stripped from customer-facing emails.
     */
    private const SUPPLIER_KEYS = ['supplier_name', 'supplier_email', 'supplier_phone', 'supplier_id', 'supplier_order_url', 'supplier_payout'];

    public function render(
        string $subject,
        string $heading,
        string $body,
        ?string $buttonText,
        ?string $footer,
        array $variables,
        array $allowedVariables,
        string $recipientType = 'customer'
    ): array {
        $safeVars = $this->sanitizeVariables($variables, $allowedVariables, $recipientType);

        // Plain-text subject (no HTML tags)
        $renderedSubject = $this->replacePlain($subject, $safeVars);

        // HTML-escaped body/heading/button/footer (all user data strictly escaped via e())
        $renderedHeading = $this->replaceEscaped($heading, $safeVars);
        $renderedBodyHtml = nl2br($this->replaceEscaped($body, $safeVars));
        $renderedButtonText = $buttonText ? $this->replacePlain($buttonText, $safeVars) : null;
        $renderedFooter = $footer ? $this->replaceEscaped($footer, $safeVars) : null;

        return [
            'subject' => $renderedSubject,
            'heading' => $renderedHeading,
            'body_html' => $renderedBodyHtml,
            'body_text' => $this->replacePlain($body, $safeVars),
            'button_text' => $renderedButtonText,
            'footer_html' => $renderedFooter,
        ];
    }

    public function renderFromTemplate(EmailTemplate $template, array $variables, string $recipientType = 'customer'): array
    {
        return $this->render(
            $template->subject,
            $template->heading,
            $template->body,
            $template->button_text,
            $template->footer,
            $variables,
            is_array($template->allowed_variables) ? $template->allowed_variables : [],
            $recipientType
        );
    }

    public function sanitizeVariables(array $variables, array $allowedVariables, string $recipientType = 'customer'): array
    {
        $allowedLookup = array_flip($allowedVariables);
        $clean = [];

        foreach ($variables as $key => $value) {
            $k = strtolower((string) $key);
            if (in_array($k, self::FORBIDDEN_KEYS, true)) {
                continue;
            }
            if (str_contains($k, 'password') || str_contains($k, 'secret')) {
                continue;
            }
            if ($recipientType === 'customer' && in_array($k, self::SUPPLIER_KEYS, true)) {
                continue;
            }
            if (!empty($allowedLookup) && !isset($allowedLookup[$key])) {
                continue;
            }
            $clean[$key] = is_scalar($value) ? (string) $value : '';
        }

        return $clean;
    }

    private function replacePlain(string $text, array $safeVars): string
    {
        $map = [];
        foreach ($safeVars as $k => $v) {
            $map['{' . $k . '}'] = strip_tags($v);
        }
        return strtr($text, $map);
    }

    private function replaceEscaped(string $text, array $safeVars): string
    {
        // Escape the template base text first, then substitute strictly e()-escaped values
        $escapedText = e($text);
        $map = [];
        foreach ($safeVars as $k => $v) {
            $map['{' . $k . '}'] = e($v);
        }
        return strtr($escapedText, $map);
    }
}

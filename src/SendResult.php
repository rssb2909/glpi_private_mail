<?php

/**
 * -------------------------------------------------------------------------
 * GLPI Private Mail plugin
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 Rennan Brito
 * @license   GPLv3+ https://www.gnu.org/licenses/gpl-3.0.html
 * -------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace GlpiPlugin\Privatemail;

/**
 * Result of a private email send attempt.
 */
final readonly class SendResult
{
    public const ERROR_NONE           = '';
    public const ERROR_VALIDATION     = 'validation';
    public const ERROR_INVALID_SENDER = 'invalid_sender';
    public const ERROR_MAILER_INIT    = 'mailer_init';
    public const ERROR_SMTP           = 'smtp';
    public const ERROR_AUDIT          = 'audit_unavailable';

    public function __construct(
        public bool $success,
        public string $errorCategory = self::ERROR_NONE,
        public string $detail = '',
    ) {
    }

    public static function success(): self
    {
        return new self(true);
    }

    public static function failure(string $category, string $detail = ''): self
    {
        return new self(false, $category, $detail);
    }

    /**
     * Generic, sanitized label for the error category.
     */
    public function errorLabel(): string
    {
        return match ($this->errorCategory) {
            self::ERROR_VALIDATION     => __('Dados inválidos', 'privatemail'),
            self::ERROR_INVALID_SENDER => __('Remetente inválido', 'privatemail'),
            self::ERROR_MAILER_INIT    => __('Falha ao inicializar o envio', 'privatemail'),
            self::ERROR_SMTP           => __('Falha de SMTP', 'privatemail'),
            self::ERROR_AUDIT          => __('Falha ao registrar a auditoria', 'privatemail'),
            default                    => __('Falha desconhecida', 'privatemail'),
        };
    }
}

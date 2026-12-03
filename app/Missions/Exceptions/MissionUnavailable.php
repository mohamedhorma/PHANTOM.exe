<?php

namespace App\Missions\Exceptions;

use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** The mission is not published (404) or still locked by its dependencies (403). */
class MissionUnavailable extends RuntimeException implements HttpExceptionInterface
{
    private function __construct(string $message, private readonly int $status)
    {
        parent::__construct($message);
    }

    public static function notPublished(): self
    {
        return new self(__('ui.missions.unavailable'), 404);
    }

    public static function locked(): self
    {
        return new self(__('ui.missions.locked'), 403);
    }

    public function getStatusCode(): int
    {
        return $this->status;
    }

    /** @return array<string, string> */
    public function getHeaders(): array
    {
        return [];
    }
}

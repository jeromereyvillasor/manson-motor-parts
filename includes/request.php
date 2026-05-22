<?php
declare(strict_types=1);

function requestMethod(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function query(string $key, $default = null)
{
    return $_GET[$key] ?? $default;
}

function body(): array
{
    return readJsonInput();
}

function mustBeMethod(string $method): void
{
    if (requestMethod() !== strtoupper($method)) {
        fail('Method not allowed', 405);
    }
}

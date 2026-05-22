<?php
declare(strict_types=1);

function jsonResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function ok(array $data = [], string $message = 'OK'): void
{
    jsonResponse(['success' => true, 'message' => $message, 'data' => $data]);
}

function fail(string $message, int $status = 400, array $errors = []): void
{
    jsonResponse(['success' => false, 'message' => $message, 'errors' => $errors], $status);
}

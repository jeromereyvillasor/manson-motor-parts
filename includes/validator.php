<?php
declare(strict_types=1);

function readJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function requireFields(array $data, array $fields): void
{
    $missing = [];
    foreach ($fields as $f) {
        if (!isset($data[$f]) || $data[$f] === '') {
            $missing[] = $f;
        }
    }
    if ($missing) {
        fail('Validation failed', 422, ['missing' => $missing]);
    }
}

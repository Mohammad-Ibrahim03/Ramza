<?php

namespace App\Services\Ai;

interface AiProvider
{
    public function understand(string $text): array;
    public function embedding(string $text): array;
    public function verifyDocuments(array $documents, string $name): array;
}

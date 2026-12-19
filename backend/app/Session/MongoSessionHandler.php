<?php

namespace App\Session;

use MongoDB\Client;
use MongoDB\Collection;
use SessionHandlerInterface;

class MongoSessionHandler implements SessionHandlerInterface
{
    public function __construct(
        private readonly Client $client,
        private readonly string $database,
        private readonly string $collection = 'sessions',
        private readonly int $lifetimeMinutes = 120,
    ) {}

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $document = $this->sessions()->findOne(['_id' => $id]);

        if (! $document) {
            return '';
        }

        $expiresAt = (int) ($document['last_activity'] ?? 0) + ($this->lifetimeMinutes * 60);
        if ($expiresAt < time()) {
            $this->destroy($id);

            return '';
        }

        return (string) ($document['payload'] ?? '');
    }

    public function write(string $id, string $data): bool
    {
        $this->sessions()->updateOne(
            ['_id' => $id],
            ['$set' => [
                'payload' => $data,
                'last_activity' => time(),
            ]],
            ['upsert' => true],
        );

        return true;
    }

    public function destroy(string $id): bool
    {
        $this->sessions()->deleteOne(['_id' => $id]);

        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $result = $this->sessions()->deleteMany([
            'last_activity' => ['$lt' => time() - $max_lifetime],
        ]);

        return $result->getDeletedCount();
    }

    private function sessions(): Collection
    {
        return $this->client->selectCollection($this->database, $this->collection);
    }
}

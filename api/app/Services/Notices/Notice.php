<?php

namespace App\Services\Notices;

/**
 * What appears on the locked screen. Never an amount nor the name of who is owed: the phone can be on
 * the table (D-07).
 */
final readonly class Notice
{
    public function __construct(
        public string $key, // the same key is never sent twice to the same person
        public string $title,
        public string $body,
        public string $path, // the screen it opens
    ) {}

    /** @return array{title: string, body: string, path: string, tag: string} */
    public function toPayload(): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'path' => $this->path, 'tag' => explode(':', $this->key)[0]];
    }
}

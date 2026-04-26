<?php

namespace App\Component\Email\ValueObject;

readonly class EmailAttachmentByteString
{
    public function __construct(
        public string $body,
        public string $name,
        public string $mimeType,
    ) {
    }
}

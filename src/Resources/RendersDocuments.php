<?php

declare(strict_types=1);

namespace KirchDev\LexwareOffice\Resources;

use KirchDev\LexwareOffice\Data\Document;

trait RendersDocuments
{
    /**
     * @deprecated Lexware will remove the document endpoint. Use download() instead.
     */
    public function renderDocument(string $id): Document
    {
        return $this->http->json('GET', $this->path($id).'/document')->record(Document::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests;

class StoreScopedRequest extends CatalogAdminRequest
{
    public function storeId(): int
    {
        return (int) $this->attributes->get('storeId');
    }
}

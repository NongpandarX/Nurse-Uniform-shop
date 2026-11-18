<?php

namespace App\Exceptions;

use Exception;

class InsufficientStockException extends Exception
{
    public function __construct(
        string $message = 'สินค้าในสต็อกมีไม่เพียงพอสำหรับการขาย',
        public ?int $variantId = null,
        public ?string $productName = null,
        public int $availableQty = 0,
        public int $requestedQty = 0
    ) {
        parent::__construct($message, 422);
    }
}


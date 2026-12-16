<?php
declare(strict_types=1);

namespace App\Controllers;

final class PurchaseController extends InvoiceController
{
    protected function kind(): string
    {
        return 'purchase';
    }
}

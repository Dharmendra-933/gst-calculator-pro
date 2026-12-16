<?php
declare(strict_types=1);

namespace App\Controllers;

final class SaleController extends InvoiceController
{
    protected function kind(): string
    {
        return 'sale';
    }
}

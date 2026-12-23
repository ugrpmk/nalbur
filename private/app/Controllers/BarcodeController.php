<?php

declare(strict_types=1);

namespace App\Controllers;

final class BarcodeController extends Controller
{
    public function index(): void
    {
        $this->view('barcode/index', ['title' => 'Barkod Oku']);
    }
}

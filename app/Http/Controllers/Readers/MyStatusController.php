<?php

declare(strict_types=1);

namespace App\Http\Controllers\Readers;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Readers\ReaderStatusService;
use Illuminate\View\View;

/**
 * CU-07 · Mi estado (cada Lector ve únicamente su propia cuenta).
 */
final class MyStatusController extends Controller
{
    public function show(ReaderStatusService $statusService): View
    {
        /** @var Usuario $user */
        $user = auth()->user();

        return view('my-status.index', [
            'status' => $statusService->for($user),
        ]);
    }
}

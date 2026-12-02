<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DocumentController extends Controller
{
    public function __construct(private readonly PdfService $pdfService)
    {
    }

    public function show(Request $request, string $type, int $id): Response
    {
        $doc = $this->pdfService->genererDocument($type, $id, $request->user());

        return response($doc['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$doc['filename']}\"",
        ]);
    }
}

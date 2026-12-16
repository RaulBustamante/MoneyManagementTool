<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StatementImportRequest;
use App\Models\Ledger;
use App\Services\Imports\StatementImport;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/** IMP-01: a bank statement, first looked at and then brought in. */
final class ImportController extends Controller
{
    public function __construct(
        private readonly StatementImport $_imports,
    ) {}

    public function preview(StatementImportRequest $request, Ledger $ledger): JsonResponse
    {
        return response()->json(['data' => $this->_imports->preview($request->account(), $request->rows())]);
    }

    public function store(StatementImportRequest $request, Ledger $ledger): JsonResponse
    {
        return response()->json(
            ['data' => $this->_imports->import($ledger, $request->account(), $request->rows(), $request->today())],
            Response::HTTP_CREATED,
        );
    }
}

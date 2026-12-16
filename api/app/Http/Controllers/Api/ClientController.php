<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\Ledger;
use App\Services\Clients\ClientBoard;
use App\Services\Clients\ClientService;
use App\Support\UserClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** NEG-04: the business's clients and its monthly recurring revenue. */
final class ClientController extends Controller
{
    public function __construct(
        private readonly ClientService $_clients,
    ) {}

    public function index(Request $request, Ledger $ledger, ClientBoard $board): JsonResponse
    {
        abort_if($ledger->isPersonal(), 404);

        return response()->json(['data' => $board->build($ledger, UserClock::today($request->user()))]);
    }

    public function store(StoreClientRequest $request, Ledger $ledger): JsonResponse
    {
        return $this->created($this->_clients->create($ledger, $request->validated())->id);
    }

    public function update(UpdateClientRequest $request, Ledger $ledger, Client $client): JsonResponse
    {
        return $this->saved($this->_clients->update($client, $request->validated())->id);
    }
}

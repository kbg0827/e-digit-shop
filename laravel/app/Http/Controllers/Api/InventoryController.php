<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AccountService;
use App\Services\ApiSupport;
use App\Services\CatalogService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class InventoryController extends Controller
{
    public function __construct(public AccountService $accounts, public CatalogService $catalog, public InventoryService $inventory) {}

    public function adjust(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        $adminId = $request->session()->get('admin_user_id');
        $movement = $this->inventory->adjust($id, ApiSupport::jsonInput($request), $adminId === null ? null : (int) $adminId);
        $product = collect($this->catalog->products(true))->firstWhere('id', $id);

        return response()->json(['product' => $product, 'movement' => $movement], 201);
    }

    public function movements(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['movements' => $this->inventory->movements($id)]);
    }
}

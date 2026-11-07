<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AccountService;
use App\Services\AnalyticsService;
use App\Services\ApiSupport;
use App\Services\CatalogService;
use App\Services\DeliveryService;
use App\Services\IndexNowService;
use App\Services\OrderService;
use App\Services\SiteMaintenance;
use App\Services\SubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AdminController extends Controller
{
    public function __construct(
        public AccountService $accounts,
        public CatalogService $catalog,
        public OrderService $orders,
        public SubmissionService $submissions,
        public AnalyticsService $analytics,
        public IndexNowService $indexNow,
    ) {}

    public function saveDeliveryRate(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['deliveryRate' => app(DeliveryService::class)->save(
            array_replace(ApiSupport::jsonInput($request), ['id' => $id]))]);
    }

    public function status(): JsonResponse
    {
        return response()->json($this->accounts->adminStatus());
    }

    public function register(Request $request): JsonResponse
    {
        return response()->json(['admin' => $this->accounts->registerAdmin($request)], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $this->accounts->adminLogin($request);

        return response()->json(['ok' => true]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->accounts->adminLogout($request);

        return response()->json(['ok' => true]);
    }

    public function session(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['authenticated' => true]);
    }

    public function analytics(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json($this->analytics->summary());
    }

    public function maintenance(Request $request, SiteMaintenance $maintenance): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['enabled' => $maintenance->enabled()]);
    }

    public function updateMaintenance(Request $request, SiteMaintenance $maintenance): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        $input = ApiSupport::jsonInput($request);
        if (! is_bool($input['enabled'] ?? null) || ! is_bool($input['expectedEnabled'] ?? null)) {
            ApiSupport::fail(400, 'Un état de maintenance valide est requis.');
        }

        return response()->json(['enabled' => $maintenance->update($input['enabled'], $input['expectedEnabled'])]);
    }

    public function catalog(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json($this->catalog->payload(true));
    }

    public function orders(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['orders' => $this->orders->adminOrders(), 'statuses' => OrderService::STATUSES]);
    }

    public function updateOrderStatus(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['order' => $this->orders->updateStatus(ApiSupport::positiveId($id), ApiSupport::jsonInput($request), $request->session()->get('admin_user_id'))]);
    }

    public function testimonials(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['testimonials' => $this->submissions->adminTestimonials()]);
    }

    public function updateTestimonial(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['testimonial' => $this->submissions->updateTestimonial(ApiSupport::positiveId($id), ApiSupport::jsonInput($request))]);
    }

    public function deleteTestimonial(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        $this->submissions->deleteTestimonial(ApiSupport::positiveId($id));

        return response()->json(['ok' => true]);
    }

    public function import(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        $this->applyCatalogChange(function () use ($request): void {
            $this->catalog->import(ApiSupport::jsonInput($request, true));
        });

        return response()->json($this->catalog->payload(true));
    }

    public function resetProducts(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        $this->applyCatalogChange(function (): void {
            $this->catalog->reset();
        });

        return response()->json($this->catalog->payload(true));
    }

    public function createProduct(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        $product = $this->applyCatalogChange(fn (): array => DB::transaction(fn (): array => $this->catalog->upsertProduct(ApiSupport::jsonInput($request), 0, $request->session()->get('admin_user_id'))));

        return response()->json(['product' => $product], 201);
    }

    public function updateProduct(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        $product = $this->applyCatalogChange(fn (): array => DB::transaction(fn (): array => $this->catalog->upsertProduct(array_replace(ApiSupport::jsonInput($request), ['id' => $id]), 0, $request->session()->get('admin_user_id'))));

        return response()->json(['product' => $product]);
    }

    public function deleteProduct(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        $this->applyCatalogChange(function () use ($id): void {
            $this->catalog->deleteProduct($id);
        });

        return response()->json(['ok' => true]);
    }

    public function createDiscount(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['discount' => $this->catalog->upsertDiscount(ApiSupport::jsonInput($request))], 201);
    }

    public function updateDiscount(Request $request, string $code): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['discount' => $this->catalog->upsertDiscount(array_replace(ApiSupport::jsonInput($request), ['code' => $code]))]);
    }

    public function deleteDiscount(Request $request, string $code): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        DB::table('discounts')->where('code', $code)->delete();

        return response()->json(['ok' => true]);
    }

    public function formations(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['inscriptions' => $this->submissions->formationRequests()]);
    }

    public function deleteFormation(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        DB::table('formation_inscriptions')->where('id', ApiSupport::positiveId($id))->delete();

        return response()->json(['ok' => true]);
    }

    public function consultations(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json(['consultations' => $this->submissions->consultationRequests()]);
    }

    public function deleteConsultation(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        DB::table('consultations_bzzworld')->where('id', ApiSupport::positiveId($id))->delete();

        return response()->json(['ok' => true]);
    }

    private function applyCatalogChange(callable $mutation): mixed
    {
        $before = $this->catalog->products(true);
        $beforeCategories = DB::table('categories')->get(['id', 'label'])->map(static fn (object $row): array => (array) $row)->all();
        $result = $mutation();
        try {
            $afterCategories = DB::table('categories')->get(['id', 'label'])->map(static fn (object $row): array => (array) $row)->all();
            $this->indexNow->notifyCatalogChange($before, $this->catalog->products(true), $beforeCategories, $afterCategories);
        } catch (\Throwable) {
            // IndexNow is best effort and must not roll back a completed catalog change.
        }

        return $result;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AccountService;
use App\Services\AnalyticsService;
use App\Services\ApiSupport;
use App\Services\CatalogService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\SubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class StoreController extends Controller
{
    public function __construct(
        public CatalogService $catalog,
        public AccountService $accounts,
        public OrderService $orders,
        public SubmissionService $submissions,
        public AnalyticsService $analytics,
        public NotificationService $notifications,
    ) {}

    public function health(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
        } catch (\Throwable) {
            return response()->json(['message' => 'Service temporairement indisponible. Réessayez plus tard.'], 503);
        }

        return response()->json([
            'ok' => true, 'databaseReady' => true, 'time' => ApiSupport::isoNow(),
            'environment' => app()->environment('production') ? 'production' : 'development',
        ]);
    }

    public function catalog(): JsonResponse
    {
        return response()->json($this->catalog->payload());
    }

    public function testimonials(): JsonResponse
    {
        return response()->json(['testimonials' => $this->submissions->publicTestimonials()]);
    }

    public function submitTestimonial(Request $request): JsonResponse
    {
        return response()->json(['testimonial' => $this->submissions->submitTestimonial($request)], 201);
    }

    public function createOrder(Request $request): JsonResponse
    {
        return response()->json(['order' => $this->orders->create($request)], 201);
    }

    public function submitFormation(Request $request): JsonResponse
    {
        return response()->json(['inscription' => $this->submissions->submitFormation($request)], 201);
    }

    public function submitConsultation(Request $request): JsonResponse
    {
        return response()->json(['consultation' => $this->submissions->submitConsultation($request)], 201);
    }

    public function register(Request $request): JsonResponse
    {
        return response()->json(['customer' => $this->accounts->register($request, $this->notifications)], 201);
    }

    public function login(Request $request): JsonResponse
    {
        return response()->json(['customer' => $this->accounts->login($request)]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->accounts->logout($request);

        return response()->json(['ok' => true]);
    }

    public function account(Request $request): JsonResponse
    {
        $customer = $this->accounts->requireCustomer($request);
        $favorites = $this->accounts->favorites((int) $customer->id, $this->catalog);

        return response()->json([
            'customer' => $this->accounts->customerPayload($customer),
            'orders' => $this->orders->customerOrders((int) $customer->id),
            'favorites' => $favorites['favorites'], 'favoriteIds' => $favorites['favoriteIds'],
            'activities' => $this->accounts->activities((int) $customer->id),
        ]);
    }

    public function updateAccount(Request $request): JsonResponse
    {
        return response()->json(['customer' => $this->accounts->update($request)]);
    }

    public function favorites(Request $request): JsonResponse
    {
        $customer = $this->accounts->requireCustomer($request);

        return response()->json($this->accounts->favorites((int) $customer->id, $this->catalog));
    }

    public function addFavorite(Request $request): JsonResponse
    {
        $customer = $this->accounts->requireCustomer($request);

        return response()->json($this->accounts->addFavorite((int) $customer->id, ApiSupport::text(ApiSupport::jsonInput($request), 'productId'), $this->catalog));
    }

    public function removeFavorite(Request $request, string $productId): JsonResponse
    {
        $customer = $this->accounts->requireCustomer($request);

        return response()->json($this->accounts->removeFavorite((int) $customer->id, $productId, $this->catalog));
    }

    public function pageview(Request $request): JsonResponse
    {
        ApiSupport::throttle($request, 'analytics', 120);
        $input = ApiSupport::jsonInput($request, false, 256);
        if (count($input) !== 1) {
            ApiSupport::fail(400, 'Page invalide.');
        }
        $this->analytics->record(ApiSupport::text($input, 'page'));

        return response()->json(['ok' => true]);
    }
}

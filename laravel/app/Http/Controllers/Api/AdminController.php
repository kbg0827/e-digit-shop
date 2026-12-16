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

    public function wellnessPrograms(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);

        return response()->json([
            'programs' => DB::table('wellness_programs')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (object $program): array => $this->wellnessProgramPayload($program))
                ->all(),
        ]);
    }

    public function createWellnessProgram(Request $request): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        $data = $this->validatedWellnessProgram($request, true);
        $now = now()->toDateTimeString();
        $id = DB::table('wellness_programs')->insertGetId($this->wellnessProgramColumns($data) + [
            'slug' => $data['slug'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json([
            'program' => $this->wellnessProgramPayload(DB::table('wellness_programs')->where('id', $id)->first()),
        ], 201);
    }

    public function updateWellnessProgram(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        $programId = ApiSupport::positiveId($id);
        if (! DB::table('wellness_programs')->where('id', $programId)->exists()) {
            ApiSupport::fail(404, 'Programme introuvable.');
        }
        $data = $this->validatedWellnessProgram($request, false);
        DB::table('wellness_programs')->where('id', $programId)->update($this->wellnessProgramColumns($data) + [
            'updated_at' => now()->toDateTimeString(),
        ]);

        return response()->json([
            'program' => $this->wellnessProgramPayload(DB::table('wellness_programs')->where('id', $programId)->first()),
        ]);
    }

    public function uploadWellnessProgramImage(Request $request, string $id): JsonResponse
    {
        $this->accounts->requireAdmin($request);
        $programId = ApiSupport::positiveId($id);
        $program = DB::table('wellness_programs')->where('id', $programId)->first();
        if (! $program) {
            ApiSupport::fail(404, 'Programme introuvable.');
        }
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $image = $validated['image'];
        $extension = strtolower((string) $image->guessExtension());
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            ApiSupport::fail(422, 'Le format de cette image n’est pas pris en charge.');
        }
        $directory = public_path('img/programmes');
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Impossible de préparer le dossier des images de programmes.');
        }
        $filename = $program->slug.'-'.bin2hex(random_bytes(8)).'.'.$extension;
        $image->move($directory, $filename);
        $imagePath = 'img/programmes/'.$filename;
        DB::table('wellness_programs')->where('id', $programId)->update([
            'image' => $imagePath,
            'updated_at' => now()->toDateTimeString(),
        ]);

        return response()->json([
            'program' => $this->wellnessProgramPayload(DB::table('wellness_programs')->where('id', $programId)->first()),
        ]);
    }

    private function validatedWellnessProgram(Request $request, bool $creating): array
    {
        $localImage = 'regex:/\Aimg\/programmes\/[a-zA-Z0-9_-]+(?:\/[a-zA-Z0-9_-]+)*\.(?:jpg|jpeg|png|webp)\z/i';
        $rules = [
            'name' => ['required', 'string', 'max:180'],
            'duration' => ['required', 'string', 'max:80'],
            'summary' => ['required', 'string', 'max:500'],
            'description' => ['required', 'string', 'max:10000'],
            'objectives' => ['present', 'array', 'max:20'],
            'objectives.*' => ['required', 'string', 'max:500'],
            'benefits' => ['present', 'array', 'max:20'],
            'benefits.*' => ['required', 'string', 'max:1000'],
            'schedule' => ['present', 'array', 'max:30'],
            'schedule.*.title' => ['required', 'string', 'max:180'],
            'schedule.*.description' => ['required', 'string', 'max:2000'],
            'recommendations' => ['present', 'array', 'max:30'],
            'recommendations.*' => ['required', 'string', 'max:1000'],
            'supportProducts' => ['present', 'array', 'max:20'],
            'supportProducts.*' => ['required', 'string', 'max:180'],
            'image' => ['nullable', 'string', 'max:255', $localImage, 'required_if:published,true'],
            'imageAlt' => ['required', 'string', 'max:255'],
            'gallery' => ['present', 'array', 'max:12'],
            'gallery.*.image' => ['required', 'string', 'max:255', $localImage],
            'gallery.*.alt' => ['required', 'string', 'max:250'],
            'published' => ['required', 'boolean'],
            'sortOrder' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
        if ($creating) {
            $rules['slug'] = ['required', 'string', 'max:120', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', 'unique:wellness_programs,slug'];
        }

        return $request->validate($rules);
    }

    private function wellnessProgramColumns(array $data): array
    {
        return [
            'name' => $data['name'],
            'duration' => $data['duration'],
            'summary' => $data['summary'],
            'description' => $data['description'],
            'objectives' => json_encode($data['objectives'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'benefits' => json_encode($data['benefits'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'schedule' => json_encode($data['schedule'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'recommendations' => json_encode($data['recommendations'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'support_products' => json_encode($data['supportProducts'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'image' => $data['image'] ?? null,
            'image_alt' => $data['imageAlt'],
            'gallery' => json_encode($data['gallery'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'published' => (bool) $data['published'],
            'sort_order' => (int) $data['sortOrder'],
        ];
    }

    private function wellnessProgramPayload(object $program): array
    {
        $data = (array) $program;
        foreach (['objectives', 'benefits', 'schedule', 'recommendations', 'support_products', 'gallery'] as $field) {
            $data[$field === 'support_products' ? 'supportProducts' : $field] = json_decode((string) ($data[$field] ?? '[]'), true, 512, JSON_THROW_ON_ERROR);
            if ($field === 'support_products') {
                unset($data[$field]);
            }
        }
        $data['imageAlt'] = (string) ($data['image_alt'] ?? '');
        unset($data['image_alt']);
        $data['sortOrder'] = (int) ($data['sort_order'] ?? 0);
        $data['published'] = (bool) $data['published'];

        return $data;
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

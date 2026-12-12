<?php

use App\Support\AgentReadiness;
use App\Support\Seo;
use App\Support\SeoPages;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [SeoPages::class, 'home'])->name('home');
Route::redirect('/index.php', '/', 301);
Route::redirect('/main.php', '/', 301);
Route::redirect('/blog.php', '/a-propos', 301);
Route::redirect('/blog-details.php', '/a-propos', 301);

Route::get('/boutique', [SeoPages::class, 'shop'])->name('shop');
Route::redirect('/shop.php', '/boutique', 301);
Route::view('/shop-cart.php', 'pages.shop-cart')->name('cart');
Route::view('/checkout.php', 'pages.checkout')->name('checkout');

Route::get('/categorie/{slug}', [SeoPages::class, 'category'])->where('slug', '[a-z0-9-]+')->name('category');
Route::get('/produit/{slug}', [SeoPages::class, 'product'])->where('slug', '[a-z0-9-]+')->name('product');
Route::get('/product-details.php', [SeoPages::class, 'legacyProduct'])->name('legacy.product');

Route::view('/contact', 'pages.contact')->name('contact');
Route::redirect('/contact.php', '/contact', 301);
Route::view('/a-propos', 'pages.a-propos')->name('about');
Route::redirect('/a-propos.php', '/a-propos', 301);
Route::view('/formations', 'pages.formations')->name('formations');
Route::redirect('/formations.php', '/formations', 301);
Route::view('/consultations', 'pages.consultations')->name('consultations');
Route::redirect('/consultations.php', '/consultations', 301);
Route::view('/consultation', 'pages.consultation')->name('consultation');
Route::redirect('/consultation.php', '/consultation', 301);
Route::view('/livres-ebooks', 'pages.livres-ebooks')->name('ebooks');
Route::redirect('/livres-ebooks.php', '/livres-ebooks', 301);
Route::view('/annonces', 'pages.annonces')->name('announcements');
Route::redirect('/annonces.php', '/annonces', 301);

Route::view('/account.php', 'pages.account')->name('account');
Route::view('/login.php', 'pages.login')->name('login');
Route::view('/register.php', 'pages.register')->name('register');
Route::view('/admin.php', 'pages.admin')->name('admin');

$legalPages = [
    'livraison-retours' => 'delivery',
    'mentions-legales' => 'mentions',
    'confidentialite' => 'privacy',
    'conditions-vente' => 'terms',
    'conditions-utilisation' => 'usage',
    'cookies' => 'cookies',
];
foreach ($legalPages as $path => $legalPage) {
    Route::view('/'.$path, 'pages.legal', ['legalPage' => $legalPage, 'legalPath' => $path])->name('legal.'.$path);
    Route::redirect('/'.$path.'.php', '/'.$path, 301);
}

Route::get('/llms.txt', fn () => response(AgentReadiness::markdown(Seo::url('/')), 200, ['Content-Type' => 'text/plain; charset=utf-8']));
Route::get('/agent-home', fn () => response(AgentReadiness::markdown(Seo::url('/')), 200, ['Content-Type' => 'text/markdown; charset=utf-8']));
foreach (['/mcp/server-card', '/.well-known/mcp/server-card.json'] as $cardPath) {
    Route::get($cardPath, fn () => response()->json(AgentReadiness::card(Seo::url('/'))));
}
Route::match(['GET', 'HEAD', 'DELETE'], '/mcp', fn () => response('', 405, ['Allow' => 'POST', 'Cache-Control' => 'no-store']));
Route::post('/mcp', function (Request $request) {
    $stream = $request->getContent(true);
    [$status, $body] = AgentReadiness::rpc(
        Seo::url('/'),
        $request->header('Origin'),
        $request->header('MCP-Protocol-Version'),
        (string) $request->header('Content-Type'),
        (string) stream_get_contents($stream, AgentReadiness::LIMIT + 1),
    );
    $headers = ['Cache-Control' => 'no-store'];

    return $body === null ? response('', $status, $headers) : response()->json($body, $status, $headers);
})->withoutMiddleware(PreventRequestForgery::class);

Route::get('/robots.txt', [SeoPages::class, 'robots'])->name('robots');
Route::redirect('/robots.php', '/robots.txt', 301);
Route::get('/sitemap.xml', [SeoPages::class, 'sitemap'])->name('sitemap');
Route::redirect('/sitemap.php', '/sitemap.xml', 301);
Route::get('/404.php', [SeoPages::class, 'notFound']);
Route::fallback([SeoPages::class, 'notFound']);

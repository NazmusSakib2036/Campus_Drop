<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Club;
use App\Models\Design;
use App\Models\GroupCampaign;
use App\Models\Product;
use App\Models\Review;
use App\Models\Supplier;
use App\Models\University;
use App\Services\HomeAnimationCatalog;
use App\Services\TemplateCatalog;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_active', true)
            ->where('slug', 'not like', 'test-%')
            ->where('slug', 'not like', 'campus-activewear-%')
            ->where('name', 'not like', '% Test')
            ->orderBy('display_order')
            ->get();

        $featuredProducts = Product::where('is_active', true)
            ->with(['category', 'variants'])
            ->take(6)
            ->get();

        $trendingDesigns = Design::where('is_public', true)
            ->where('is_approved_for_sale', true)
            ->with(['user', 'club', 'product'])
            ->orderBy('likes_count', 'desc')
            ->take(6)
            ->get();

        $liveCampaigns = GroupCampaign::where('status', 'active')
            ->where('deadline', '>', now())
            ->with(['club', 'product', 'design'])
            ->orderBy('current_quantity', 'desc')
            ->take(3)
            ->get();

        $universities = University::where('is_active', true)
            ->orderByRaw("CASE WHEN UPPER(code) = 'NUB' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $featuredClubs = Club::where('is_verified', true)
            ->with('university')
            ->get()
            ->sortBy(fn ($club) => strtoupper((string) ($club->university?->code ?? '')) === 'NUB' ? 0 : 1)
            ->take(4)
            ->values();

        $verifiedSuppliers = Supplier::where('is_verified', true)
            ->with('portfolios')
            ->take(3)
            ->get();

        $reviews = Review::where('is_approved', true)
            ->with(['user.university', 'product'])
            ->latest()
            ->get()
            ->sortBy(fn ($rev) => strtoupper((string) ($rev->user?->university?->code ?? '')) === 'NUB' ? 0 : 1)
            ->take(4)
            ->values();

        $stats = [
            'universities_count' => University::count(),
            'clubs_count' => Club::count(),
            'designs_count' => Design::count(),
            'merch_delivered' => 14850,
            'satisfaction_rate' => '99.4%',
        ];

        $templateCatalog = TemplateCatalog::all();
        $templateCategories = TemplateCatalog::categories();
        $homeAnimation = HomeAnimationCatalog::currentConfig();

        return view('pages.home', compact(
            'categories',
            'featuredProducts',
            'trendingDesigns',
            'liveCampaigns',
            'featuredClubs',
            'verifiedSuppliers',
            'reviews',
            'universities',
            'stats',
            'templateCatalog',
            'templateCategories',
            'homeAnimation'
        ));
    }

    public function about()
    {
        return view('pages.about');
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function terms()
    {
        return view('pages.terms');
    }

    public function privacy()
    {
        return view('pages.privacy');
    }

    public function faq()
    {
        return view('pages.faq');
    }
}


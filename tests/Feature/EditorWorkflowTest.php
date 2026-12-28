<?php

namespace Tests\Feature;

use App\Models\Customization;
use App\Models\Product;
use App\Models\User;
use Tests\TestCase;

class EditorWorkflowTest extends TestCase
{
    public function test_can_view_2d_editor_page(): void
    {
        // Unauthenticated guest must be redirected to login
        $this->get('/editor')->assertRedirect(route('login'));

        $user = User::where('role', 'customer')->first();
        $response = $this->actingAs($user)->get('/editor');
        $response->assertStatus(200);
        $response->assertSee('2D Design Studio');
        $response->assertSee('fabric-canvas');
        $response->assertSee('Obsidian Black');
    }

    public function test_can_calculate_print_cost_via_api(): void
    {
        $user = User::where('role', 'customer')->first();
        $product = Product::where('is_active', true)->where('is_customizable', true)->first();
        $this->assertNotNull($product);

        $response = $this->actingAs($user)->postJson('/api/editor/calculate-cost', [
            'product_id' => $product->id,
            'quantity' => 100,
            'print_method' => 'screen',
            'print_locations' => 2,
            'product_color' => '#0F172A',
            'is_within_bounds' => true,
            'estimated_dpi' => 300,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $data = $response->json();
        $this->assertArrayHasKey('calculation', $data);
        $this->assertArrayHasKey('warnings', $data);
        $this->assertArrayHasKey('recommendations', $data);
        $this->assertGreaterThan(0, $data['calculation']['total_estimated']);
        $this->assertEquals(100, $data['calculation']['quantity']);
    }

    public function test_cost_calculation_warns_when_artwork_overflows_boundary(): void
    {
        $user = User::where('role', 'customer')->first();
        $product = Product::first();

        $response = $this->actingAs($user)->postJson('/api/editor/calculate-cost', [
            'product_id' => $product->id,
            'quantity' => 25,
            'print_method' => 'dtf',
            'print_locations' => 1,
            'product_color' => '#F8FAFC',
            'is_within_bounds' => false,
            'estimated_dpi' => 150,
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertNotEmpty($data['warnings']);
        $warningTitles = array_column($data['warnings'], 'title');
        $this->assertTrue(in_array('Artwork Outside Printable Area', $warningTitles));
    }

    public function test_authenticated_user_can_save_and_load_customization(): void
    {
        $user = User::where('role', 'customer')->first();
        $product = Product::first();

        $saveResponse = $this->actingAs($user)->postJson('/editor/save', [
            'product_id' => $product->id,
            'title' => 'BUET RoboCarnival Official Crew Tee',
            'product_color' => '#7C3AED',
            'garment_size' => 'XL',
            'current_view' => 'front',
            'front_canvas' => json_encode(['objects' => [['type' => 'i-text', 'text' => 'BUET Robotics']]]),
            'back_canvas' => json_encode(['objects' => []]),
            'preview_front' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        ]);

        $saveResponse->assertStatus(200);
        $saveData = $saveResponse->json();
        $this->assertTrue($saveData['success']);
        $this->assertArrayHasKey('customization_id', $saveData);

        $customizationId = $saveData['customization_id'];
        $customization = Customization::find($customizationId);
        $this->assertNotNull($customization);
        $this->assertEquals('BUET RoboCarnival Official Crew Tee', $customization->title);

        // Test loading
        $loadResponse = $this->getJson("/editor/load/{$customizationId}");
        $loadResponse->assertStatus(200);
        $loadData = $loadResponse->json();
        $this->assertTrue($loadData['success']);
        $this->assertEquals('BUET RoboCarnival Official Crew Tee', $loadData['customization']['title']);
        $this->assertEquals('#7C3AED', $loadData['customization']['config_json']['product_color']);

        // Test updating the existing customization
        $updateResponse = $this->actingAs($user)->postJson('/editor/save', [
            'product_id' => $product->id,
            'customization_id' => $customizationId,
            'title' => 'BUET RoboCarnival Updated Tee',
            'product_color' => '#0F172A',
            'garment_size' => 'L',
            'current_view' => 'front',
            'front_canvas' => json_encode(['objects' => [['type' => 'i-text', 'text' => 'BUET Robotics Updated']]]),
            'back_canvas' => json_encode(['objects' => []]),
            'preview_front' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        ]);

        $updateResponse->assertStatus(200);
        $customization->refresh();
        $this->assertEquals('BUET RoboCarnival Updated Tee', $customization->title);
        $this->assertEquals('#0F172A', $customization->config_json['product_color']);

        // Test viewing editor with customization_id
        $editorViewResponse = $this->actingAs($user)->get("/editor?customization_id={$customizationId}");
        $editorViewResponse->assertStatus(200);
        $editorViewResponse->assertSee('BUET RoboCarnival Updated Tee');

        // Test unauthorized access by another user
        $anotherUser = User::where('role', 'customer')->where('id', '!=', $user->id)->first();
        if ($anotherUser) {
            $unauthorizedResponse = $this->actingAs($anotherUser)->getJson("/editor/load/{$customizationId}");
            $unauthorizedResponse->assertStatus(403);
        }
    }

    public function test_can_save_large_base64_previews_without_truncation(): void
    {
        $user = User::where('role', 'customer')->first();
        $product = Product::first();

        // Generate a 100KB Base64 image payload (which would fail on VARCHAR/TEXT columns)
        $largeBase64Chunk = str_repeat('A', 50000);
        $largePreviewFront = 'data:image/png;base64,' . $largeBase64Chunk;
        $largePreviewBack = 'data:image/png;base64,' . $largeBase64Chunk;

        $saveResponse = $this->actingAs($user)->postJson('/editor/save', [
            'product_id' => $product->id,
            'title' => 'High Res Jersey Customization',
            'product_color' => '#1E1B4B',
            'garment_size' => 'M',
            'current_view' => 'front',
            'front_canvas' => json_encode(['objects' => [['type' => 'image', 'src' => $largePreviewFront, 'width' => 100, 'height' => 100]]]),
            'back_canvas' => json_encode(['objects' => [['type' => 'circle', 'radius' => 50]]]),
            'preview_front' => $largePreviewFront,
            'preview_back' => $largePreviewBack,
        ]);

        $saveResponse->assertStatus(200);
        $data = $saveResponse->json();
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('customization_id', $data);

        $customization = Customization::find($data['customization_id']);
        $this->assertNotNull($customization);
        $this->assertNotNull($customization->preview_front);
        $this->assertNotNull($customization->preview_back);
        $savedFrontSrc = $customization->config_json['front_canvas']['objects'][0]['src'] ?? '';
        $this->assertStringStartsWith('/uploads/customizations/', $savedFrontSrc);
    }

    public function test_template_catalog_has_minimum_20_per_product_and_real_fabrics_seeded(): void
    {
        $all = \App\Services\TemplateCatalog::all();
        $counts = [];
        foreach ($all as $tpl) {
            $counts[$tpl['product_type']] = ($counts[$tpl['product_type']] ?? 0) + 1;
        }

        foreach (['jersey', 'tshirt', 'hoodie', 'bag', 'cap'] as $type) {
            $this->assertArrayHasKey($type, $counts);
            $this->assertGreaterThanOrEqual(20, $counts[$type], "Expected at least 20 templates for {$type}");
        }

        $jersey = Product::where('slug', 'apex-pro-cyber-jersey')->with('materials')->first();
        $this->assertNotNull($jersey);
        $jerseyNames = $jersey->materials->pluck('name')->implode(' | ');
        $this->assertStringContainsString('Brush Jacquard', $jerseyNames);
        $this->assertStringContainsString('Leaf Jacquard', $jerseyNames);
        $this->assertStringContainsString('Honeycomb', $jerseyNames);
        $this->assertStringContainsString('Mesh', $jerseyNames);

        foreach (['aerodrop-heavyweight-hoodie', 'quantum-boxy-fit-tee', 'heritage-structured-snapback', 'campus-canvas-minimalist-tote'] as $slug) {
            $prod = Product::where('slug', $slug)->with('materials')->first();
            $this->assertNotNull($prod, "Missing core product {$slug}");
            $this->assertGreaterThanOrEqual(4, $prod->materials->count(), "Expected >= 4 real fabrics for {$slug}");
        }
    }

    public function test_home_page_displays_templates_and_editor_preloads_selected_template(): void
    {
        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('jersey-01-crimson-champions');
        $homeResponse->assertSee('Edit Design');

        $user = User::where('role', 'customer')->first();
        $editorResponse = $this->actingAs($user)->get('/editor?template=jersey-01-crimson-champions');
        $editorResponse->assertStatus(200);
        $editorResponse->assertSee('Crimson Geometric Champions');
        $editorResponse->assertSee('Brush Jacquard (185 GSM)');
        $editorResponse->assertSee('gradientPresets');
    }

    public function test_home_and_admin_products_render_local_product_mockups_without_unsplash(): void
    {
        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);
        $homeResponse->assertDontSee('images.unsplash.com');

        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $adminProductsResponse = $this->actingAs($admin)->get('/admin-panel/products');
        $adminProductsResponse->assertStatus(200);
        $adminProductsResponse->assertDontSee('images.unsplash.com');

        foreach (Product::all() as $prod) {
            $resolved = $prod->featured_image_url;
            $this->assertNotEmpty($resolved);
            $this->assertStringNotContainsString('images.unsplash.com', $resolved);
        }
    }

    public function test_editor_renders_native_svg_patterns_cmyk_all_sections_and_exports_ai_for_admin_orders(): void
    {
        $user = User::where('role', 'customer')->first();
        $admin = User::where('role', 'admin')->first();
        $jersey = Product::where('slug', 'apex-pro-cyber-jersey')->first() ?? Product::first();
        $this->assertNotNull($user);
        $this->assertNotNull($admin);
        $this->assertNotNull($jersey);

        // 1. 2D Studio has All Sections mode, CMYK controls, .AI export button, and native SVG patterns
        $editorRes = $this->actingAs($user)->get('/editor?template=jersey-06-obsidian-crimson-slash');
        $editorRes->assertStatus(200);
        $editorRes->assertSee('All Sections');
        $editorRes->assertSee('Primary Body CMYK Code');
        $editorRes->assertSee('Adobe Illustrator Print');
        $editorRes->assertSee('getFlatSectionSvgString');
        $editorRes->assertSee('cdShardsPat');
        $editorRes->assertSee('capBodyClip');
        $editorRes->assertSee('<g x-show="jerseyPattern === \'diagonal_slash\'"', false);
        $editorRes->assertDontSee('<template x-if="jerseyPattern === \'diagonal_slash\'"', false);

        // 2. Direct .AI Export endpoint returns Adobe Illustrator PDF-compatible CMYK binary
        $aiExportRes = $this->actingAs($user)->post('/editor/export-ai', [
            'title' => 'AI CMYK Test Kit',
            'garment_type' => 'jersey',
            'garment_size' => 'L',
            'product_color' => '#0D9488',
            'product_color_secondary' => '#0F172A',
            'jersey_pattern' => 'diagonal_slash',
            'jersey_accent_color' => '#FB7185',
            'collar_style' => 'vneck',
            'collar_color' => '#0B132B',
            'cuff_color' => '#FB7185',
            'sleeve_stripe' => true,
            'sleeve_text' => 'CSE 26',
            'front_canvas' => ['objects' => [['type' => 'i-text', 'text' => 'FC VIPERS', 'fill' => '#FFFFFF']]],
            'back_canvas' => ['objects' => [['type' => 'i-text', 'text' => 'SAKIB 10', 'fill' => '#FFFFFF']]],
        ]);
        $aiExportRes->assertStatus(200);
        $aiExportRes->assertHeader('content-type', 'application/postscript');
        $this->assertStringStartsWith('%PDF-1.4', $aiExportRes->getContent());
        $this->assertStringContainsString('FRONT BODICE PANEL', $aiExportRes->getContent());
        $this->assertStringContainsString('ASSEMBLED FRONT & BACK MOCKUPS', $aiExportRes->getContent());
        $this->assertStringContainsString('W n', $aiExportRes->getContent());
        $this->assertStringContainsString('CMYK(', $aiExportRes->getContent());

        // 3. Save design & place order -> Admin can view All-Section SVG sheet and download .AI file
        $saveRes = $this->actingAs($user)->postJson('/editor/save', [
            'product_id' => $jersey->id,
            'garment_type' => 'jersey',
            'title' => 'Admin AI Inspection Jersey',
            'product_color' => '#0D9488',
            'color_mode' => 'gradient',
            'product_color_secondary' => '#134E4A',
            'garment_size' => 'L',
            'current_view' => 'front',
            'jersey_pattern' => 'diagonal_slash',
            'jersey_accent_color' => '#38BDF8',
            'collar_style' => 'vneck',
            'collar_color' => '#0B132B',
            'cuff_color' => '#38BDF8',
            'sleeve_stripe' => true,
            'sleeve_text' => 'VIPERS',
            'front_canvas' => ['objects' => [['type' => 'i-text', 'text' => 'VIPERS', 'fill' => '#FFFFFF']]],
            'back_canvas' => ['objects' => [['type' => 'i-text', 'text' => '10', 'fill' => '#FFFFFF']]],
        ]);
        $saveRes->assertStatus(200);
        $custId = $saveRes->json('customization_id');

        $cust = Customization::find($custId);
        $this->assertNotEmpty($cust->config_json['ai_print_file'] ?? null);
        $this->assertFileExists(public_path(ltrim($cust->config_json['ai_print_file'], '/')));

        $orderRes = $this->actingAs($user)->post('/orders', [
            'product_id' => $jersey->id,
            'customization_id' => $custId,
            'size' => 'L',
            'color' => '#0D9488',
            'quantity' => 20,
            'payment_method' => 'cod',
            'delivery_zone' => 'campus',
            'full_name' => 'Test Buyer',
            'phone' => '01711111111',
            'hall_or_hostel' => 'Campus Hall',
            'city' => 'Dhaka',
        ]);
        $orderRes->assertRedirect();

        $order = \App\Models\Order::latest('id')->first();
        $this->assertNotNull($order);
        $item = $order->items()->first();
        $this->assertNotNull($item);
        $this->assertNotEmpty($item->ai_file_url);

        $adminOrderRes = $this->actingAs($admin)->get(route('admin.orders.show', $order->id));
        $adminOrderRes->assertStatus(200);
        $adminOrderRes->assertSee('CMYK(');
        $adminOrderRes->assertSee('Direct View (.AI Sheet)');
        $adminOrderRes->assertSee('Download .AI');

        $aiPreviewRes = $this->actingAs($admin)->get(route('admin.orders.items.ai-preview', ['order' => $order->id, 'item' => $item->id]));
        $aiPreviewRes->assertStatus(200);
        $this->assertStringContainsString('<svg', $aiPreviewRes->getContent());
        $this->assertStringContainsString('01. FRONT PANEL', $aiPreviewRes->getContent());

        $aiDownloadRes = $this->actingAs($admin)->get(route('admin.orders.items.ai-download', ['order' => $order->id, 'item' => $item->id]));
        $aiDownloadRes->assertStatus(200);
        $aiDownloadRes->assertHeader('content-type', 'application/postscript');
        $this->assertStringStartsWith('%PDF-1.4', $aiDownloadRes->getContent());
    }

    public function test_sleeve_logo_editing_persistence_ai_binary_and_admin_preview(): void
    {
        $user = User::where('role', 'customer')->first();
        $admin = User::where('role', 'admin')->first();
        $jersey = Product::where('slug', 'apex-pro-cyber-jersey')->first() ?? Product::first();
        $this->assertNotNull($user);
        $this->assertNotNull($admin);
        $this->assertNotNull($jersey);

        // 1. Editor renders Left & Right Sleeve view controls & clickable sleeve cards
        $editorRes = $this->actingAs($user)->get('/editor?template=jersey-06-obsidian-crimson-slash');
        $editorRes->assertStatus(200);
        $editorRes->assertSee('left_sleeve');
        $editorRes->assertSee('right_sleeve');
        $editorRes->assertSee('+ Add / Edit Logo');
        $editorRes->assertSee('LEFT SLEEVE');
        $editorRes->assertSee('RIGHT SLEEVE');

        // 1x1 transparent PNG data URI for testing sleeve XObject & Admin SVG embedding
        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

        // 2. Direct .AI Export embeds ImLSleeve and ImRSleeve when sleeve previews are supplied
        $aiExportRes = $this->actingAs($user)->post('/editor/export-ai', [
            'title' => 'Sponsor Sleeve Print Kit',
            'garment_type' => 'jersey',
            'garment_size' => 'L',
            'product_color' => '#0F172A',
            'product_color_secondary' => '#3B82F6',
            'jersey_pattern' => 'diagonal_slash',
            'jersey_accent_color' => '#06B6D4',
            'collar_style' => 'vneck',
            'collar_color' => '#0B132B',
            'cuff_color' => '#06B6D4',
            'left_sleeve_canvas' => ['objects' => [['type' => 'i-text', 'text' => 'ORG SPONSOR', 'fill' => '#FFFFFF']]],
            'right_sleeve_canvas' => ['objects' => [['type' => 'i-text', 'text' => 'PARTNER CO', 'fill' => '#FFFFFF']]],
            'preview_left_sleeve' => $tinyPng,
            'preview_right_sleeve' => $tinyPng,
        ]);
        $aiExportRes->assertStatus(200);
        $aiContent = $aiExportRes->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $aiContent);
        $this->assertStringContainsString('/ImLSleeve', $aiContent);
        $this->assertStringContainsString('/ImRSleeve', $aiContent);

        // 3. Save customization with left & right sleeve canvas + previews -> order -> verify Admin SVG & .AI
        $saveRes = $this->actingAs($user)->postJson('/editor/save', [
            'product_id' => $jersey->id,
            'garment_type' => 'jersey',
            'title' => 'Dual Sleeve Sponsor Jersey',
            'product_color' => '#0F172A',
            'color_mode' => 'gradient',
            'product_color_secondary' => '#1D4ED8',
            'garment_size' => 'L',
            'current_view' => 'left_sleeve',
            'front_canvas' => ['objects' => [['type' => 'i-text', 'text' => 'VIPERS', 'fill' => '#FFFFFF']]],
            'back_canvas' => ['objects' => [['type' => 'i-text', 'text' => '10', 'fill' => '#FFFFFF']]],
            'left_sleeve_canvas' => ['objects' => [['type' => 'i-text', 'text' => 'CLUB CREST', 'fill' => '#FFFFFF']]],
            'right_sleeve_canvas' => ['objects' => [['type' => 'i-text', 'text' => 'SPONSOR X', 'fill' => '#F59E0B']]],
            'preview_left_sleeve' => $tinyPng,
            'preview_right_sleeve' => $tinyPng,
        ]);
        $saveRes->assertStatus(200);
        $custId = $saveRes->json('customization_id');

        $cust = Customization::find($custId);
        $this->assertNotNull($cust);
        $this->assertSame('CLUB CREST', $cust->config_json['left_sleeve_canvas']['objects'][0]['text'] ?? null);
        $this->assertSame('SPONSOR X', $cust->config_json['right_sleeve_canvas']['objects'][0]['text'] ?? null);
        $this->assertNotEmpty($cust->config_json['preview_left_sleeve'] ?? null);
        $this->assertNotEmpty($cust->config_json['preview_right_sleeve'] ?? null);

        $orderRes = $this->actingAs($user)->post('/orders', [
            'product_id' => $jersey->id,
            'customization_id' => $custId,
            'size' => 'L',
            'color' => '#0F172A',
            'quantity' => 20,
            'payment_method' => 'cod',
            'delivery_zone' => 'campus',
            'full_name' => 'Sleeve Tester',
            'phone' => '01722222222',
            'hall_or_hostel' => 'North Hall',
            'city' => 'Dhaka',
        ]);
        $orderRes->assertRedirect();

        $order = \App\Models\Order::latest('id')->first();
        $item = $order->items()->first();
        $this->assertNotNull($item);

        $aiPreviewRes = $this->actingAs($admin)->get(route('admin.orders.items.ai-preview', ['order' => $order->id, 'item' => $item->id]));
        $aiPreviewRes->assertStatus(200);
        $previewSvg = $aiPreviewRes->getContent();
        $this->assertStringContainsString('03. LEFT SLEEVE (14.5" x 9.5")', $previewSvg);
        $this->assertStringContainsString('04. RIGHT SLEEVE (14.5" x 9.5")', $previewSvg);
        $this->assertStringContainsString('data:image/png;base64,', $previewSvg);
        $this->assertStringNotContainsString('/images/products/', $previewSvg);
    }

    public function test_all_formats_match_tiled_patterns_gradient_angles_and_assembled_sleeves(): void
    {
        $user = User::where('role', 'customer')->first();
        $this->assertNotNull($user);

        // 1. Editor HTML All-Sections uses shared tiled pattern defs matching PNG/AI
        $editorRes = $this->actingAs($user)->get('/editor?template=tshirt-01-nebula-astronomy');
        $editorRes->assertStatus(200);
        $editorRes->assertSee('sheetWebPat');
        $editorRes->assertSee('sheetShardsPat');
        $editorRes->assertSee('sheetCamoPat');
        $editorRes->assertSee('sheetCircuitPat');

        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

        // 2. Test .AI across garment types (tshirt, hoodie, bag, cap, jersey) with polygonal_web + diagonal gradient
        foreach (['tshirt', 'hoodie', 'bag', 'cap', 'jersey'] as $garmentType) {
            $aiRes = $this->actingAs($user)->post('/editor/export-ai', [
                'title' => "Parity {$garmentType}",
                'garment_type' => $garmentType,
                'garment_size' => 'L',
                'color_mode' => 'gradient',
                'product_color' => '#0F172A',
                'product_color_secondary' => '#4C1D95',
                'gradient_angle' => 'diagonal',
                'jersey_pattern' => 'polygonal_web',
                'jersey_accent_color' => '#38BDF8',
                'collar_style' => 'crew',
                'collar_color' => '#0B132B',
                'cuff_color' => '#38BDF8',
                'preview_front' => $tinyPng,
                'preview_back' => $tinyPng,
                'preview_left_sleeve' => $tinyPng,
                'preview_right_sleeve' => $tinyPng,
            ]);
            $aiRes->assertStatus(200);
            $aiContent = $aiRes->getContent();
            $this->assertStringContainsString('/ExtGState', $aiContent);
            $this->assertStringContainsString('/GSpat gs', $aiContent);
            $this->assertStringContainsString('0.70711 -0.70711 0.70711 0.70711', $aiContent);
            $this->assertGreaterThanOrEqual(2, substr_count($aiContent, '/ImFront Do'));
            if (in_array($garmentType, ['tshirt', 'jersey'], true)) {
                // Panel 03/04 + Assembled Front + Assembled Back = 3 placements per sleeve XObject
                $this->assertGreaterThanOrEqual(3, substr_count($aiContent, '/ImLSleeve Do'));
                $this->assertGreaterThanOrEqual(3, substr_count($aiContent, '/ImRSleeve Do'));
            } else {
                $this->assertStringNotContainsString('/ImLSleeve Do', $aiContent);
                $this->assertStringNotContainsString('/ImRSleeve Do', $aiContent);
            }
        }
    }

    public function test_compact_bottom_right_notifications_and_all_sample_graphics_defined(): void
    {
        $appJs = file_get_contents(resource_path('js/app.js'));
        $appCss = file_get_contents(resource_path('css/app.css'));
        $adminLayout = file_get_contents(resource_path('views/layouts/admin.blade.php'));
        $themesJs = file_get_contents(resource_path('js/customizer-3d.js'));

        // Compact bottom-right notification stack across the website
        $this->assertStringContainsString("id = 'cd-toast-stack'", $appJs);
        $this->assertStringNotContainsString("position: 'top-end'", $appJs);
        $this->assertStringContainsString('.cd-toast-stack', $appCss);
        $this->assertStringContainsString('bottom: 1rem;', $appCss);
        $this->assertStringContainsString('right: 1rem;', $appCss);
        $this->assertStringNotContainsString('x-data="{ show: true }" x-show="show" class="p-4 rounded-2xl', $adminLayout);

        // Every sample graphic referenced by 2D Studio exists in READY_THEMES with valid SVG data URI
        $expectedThemeKeys = [
            'nub_cseday', 'nub_robotics', 'nub_varsity', 'nub_wildcats',
            'nub_acm', 'nub_esports', 'nub_textile', 'nub_pharmacy',
            'nub_debate', 'cyber_mecha', 'apex_esports', 'du_varsity',
            'nsu_cyberfest', 'urban_minimal', 'cse_matrix',
        ];
        foreach ($expectedThemeKeys as $key) {
            $this->assertStringContainsString("    {$key}: {", $themesJs);
        }
        $this->assertGreaterThanOrEqual(15, substr_count($themesJs, 'data:image/svg+xml;utf8,'));
    }

    public function test_cap_and_bag_have_product_specific_panels_without_sleeves_or_collar(): void
    {
        $user = User::where('role', 'customer')->first();
        $this->assertNotNull($user);

        // 1. Editor page hides L/R Sleeve and Collar for non-sleeve garments and shows Cap/Bag panels
        $editorRes = $this->actingAs($user)->get('/editor');
        $editorRes->assertStatus(200);
        $editorRes->assertSee('x-show="hasSleeves"', false);
        $editorRes->assertSee('Curved Brim / Visor', false);
        $editorRes->assertSee('Sweatband &amp; Top Button', false);
        $editorRes->assertSee('Carry Strap Pair', false);
        $editorRes->assertSee('Bottom Gusset Panel', false);

        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

        // 2. Snapback Cap .AI export + Admin SVG preview have cap panels only (no sleeves/collar)
        $capRes = $this->actingAs($user)->post('/editor/export-ai', [
            'title' => 'Campus Snapback Cap',
            'garment_type' => 'cap',
            'garment_size' => 'OS',
            'color_mode' => 'gradient',
            'product_color' => '#0F172A',
            'product_color_secondary' => '#1D4ED8',
            'jersey_accent_color' => '#06B6D4',
            'collar_color' => '#0B132B',
            'cuff_color' => '#06B6D4',
            'preview_front' => $tinyPng,
            'preview_back' => $tinyPng,
            'preview_left_sleeve' => $tinyPng,
            'preview_right_sleeve' => $tinyPng,
        ]);
        $capRes->assertStatus(200);
        $capAi = $capRes->getContent();
        $this->assertStringContainsString('FRONT CROWN PANEL', $capAi);
        $this->assertStringContainsString('REAR ARCH & SNAPBACK PANEL', $capAi);
        $this->assertStringContainsString('CURVED BRIM / VISOR PANEL', $capAi);
        $this->assertStringContainsString('SWEATBAND, STRAP & TOP BUTTON', $capAi);
        $this->assertStringNotContainsString('LEFT SLEEVE PANEL', $capAi);
        $this->assertStringNotContainsString('RIGHT SLEEVE PANEL', $capAi);
        $this->assertStringNotContainsString('COLLAR NECKBAND STRIP', $capAi);
        $this->assertStringNotContainsString('/ImLSleeve Do', $capAi);
        $this->assertStringNotContainsString('/ImRSleeve Do', $capAi);

        $capSvg = \App\Services\AiPrintFileGenerator::buildAllSectionsSvg([
            'title' => 'Campus Snapback Cap',
            'garment_type' => 'cap',
            'preview_front' => $tinyPng,
            'preview_back' => $tinyPng,
        ]);
        $this->assertStringContainsString('FRONT CROWN PANEL', $capSvg);
        $this->assertStringContainsString('CURVED BRIM / VISOR PANEL', $capSvg);
        $this->assertStringNotContainsString('LEFT SLEEVE', $capSvg);
        $this->assertStringNotContainsString('COLLAR / NECKBAND TRIM', $capSvg);

        // 3. Tote Bag .AI export + Admin SVG preview have bag panels only (no sleeves/collar)
        $bagRes = $this->actingAs($user)->post('/editor/export-ai', [
            'title' => 'Campus Tote Bag',
            'garment_type' => 'bag',
            'garment_size' => 'OS',
            'color_mode' => 'gradient',
            'product_color' => '#0F172A',
            'product_color_secondary' => '#1D4ED8',
            'jersey_accent_color' => '#06B6D4',
            'collar_color' => '#0B132B',
            'cuff_color' => '#06B6D4',
            'preview_front' => $tinyPng,
            'preview_back' => $tinyPng,
            'preview_left_sleeve' => $tinyPng,
            'preview_right_sleeve' => $tinyPng,
        ]);
        $bagRes->assertStatus(200);
        $bagAi = $bagRes->getContent();
        $this->assertStringContainsString('FRONT BAG PANEL', $bagAi);
        $this->assertStringContainsString('BACK BAG PANEL', $bagAi);
        $this->assertStringContainsString('CARRY STRAP / HANDLE PAIR', $bagAi);
        $this->assertStringContainsString('BOTTOM GUSSET & BASE PANEL', $bagAi);
        $this->assertStringNotContainsString('LEFT SLEEVE PANEL', $bagAi);
        $this->assertStringNotContainsString('RIGHT SLEEVE PANEL', $bagAi);
        $this->assertStringNotContainsString('COLLAR NECKBAND STRIP', $bagAi);
        $this->assertStringNotContainsString('/ImLSleeve Do', $bagAi);
        $this->assertStringNotContainsString('/ImRSleeve Do', $bagAi);

        $bagSvg = \App\Services\AiPrintFileGenerator::buildAllSectionsSvg([
            'title' => 'Campus Tote Bag',
            'garment_type' => 'bag',
            'preview_front' => $tinyPng,
            'preview_back' => $tinyPng,
        ]);
        $this->assertStringContainsString('FRONT BAG PANEL', $bagSvg);
        $this->assertStringContainsString('CARRY STRAP / HANDLE PAIR', $bagSvg);
        $this->assertStringNotContainsString('LEFT SLEEVE', $bagSvg);
        $this->assertStringNotContainsString('COLLAR / NECKBAND TRIM', $bagSvg);

        // 4. Hoodie .AI export + Admin SVG preview have hood & pocket panels (no hand/sleeve design)
        $hoodieRes = $this->actingAs($user)->post('/editor/export-ai', [
            'title' => 'Campus Heavyweight Hoodie',
            'garment_type' => 'hoodie',
            'garment_size' => 'L',
            'color_mode' => 'gradient',
            'product_color' => '#0F172A',
            'product_color_secondary' => '#1D4ED8',
            'jersey_accent_color' => '#06B6D4',
            'collar_color' => '#0B132B',
            'cuff_color' => '#06B6D4',
            'preview_front' => $tinyPng,
            'preview_back' => $tinyPng,
            'preview_left_sleeve' => $tinyPng,
            'preview_right_sleeve' => $tinyPng,
        ]);
        $hoodieRes->assertStatus(200);
        $hoodieAi = $hoodieRes->getContent();
        $this->assertStringContainsString('DOUBLE-LAYER HOOD PANEL', $hoodieAi);
        $this->assertStringContainsString('KANGAROO POCKET PANEL', $hoodieAi);
        $this->assertStringContainsString('RIBBED WAISTBAND & DRAWSTRING SPEC', $hoodieAi);
        $this->assertStringNotContainsString('LEFT SLEEVE PANEL', $hoodieAi);
        $this->assertStringNotContainsString('RIGHT SLEEVE PANEL', $hoodieAi);
        $this->assertStringNotContainsString('/ImLSleeve Do', $hoodieAi);
        $this->assertStringNotContainsString('/ImRSleeve Do', $hoodieAi);

        $hoodieSvg = \App\Services\AiPrintFileGenerator::buildAllSectionsSvg([
            'title' => 'Campus Heavyweight Hoodie',
            'garment_type' => 'hoodie',
            'preview_front' => $tinyPng,
            'preview_back' => $tinyPng,
        ]);
        $this->assertStringContainsString('DOUBLE-LAYER HOOD PANEL', $hoodieSvg);
        $this->assertStringContainsString('KANGAROO POCKET PANEL', $hoodieSvg);
        $this->assertStringNotContainsString('LEFT SLEEVE', $hoodieSvg);
        $this->assertStringNotContainsString('RIGHT SLEEVE', $hoodieSvg);
    }

    public function test_3d_to_2d_full_data_transfer_and_cap_format(): void
    {
        $user = User::factory()->create();
        $jerseyProduct = Product::where('default_model_type', 'jersey')->first() ?? Product::first();
        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

        // 1. Customizer page uses raw non-Proxied Three.js engine & crisp Light-Mode action buttons
        $studioRes = $this->actingAs($user)->get(route('customizer.studio', ['product_id' => $jerseyProduct->id]));
        $studioRes->assertStatus(200);
        $studioRes->assertSee('window.CampusDropCustomizer3DInstance', false);
        $studioRes->assertSee('openIn2DStudio()', false);
        $studioRes->assertSee('bg-amber-50 hover:bg-amber-500 text-amber-800', false);
        $studioRes->assertSee('pb-8', false);

        // 2. Save a 3D Cap design under a Jersey product_id and verify normalized persistence
        $saveRes = $this->actingAs($user)->postJson(route('customizer.save'), [
            'product_id' => $jerseyProduct->id,
            'title' => 'CSE Neural Matrix 3D Cap',
            'config_json' => [
                'productType' => 'cap',
                'garment_type' => 'cap',
                'color_mode' => 'gradient',
                'product_color' => '#0F172A',
                'product_color_secondary' => '#0D9488',
                'gradient_angle' => 'diagonal',
                'jersey_pattern' => 'hex_mesh',
                'jersey_accent_color' => '#2DD4BF',
                'cuff_color' => '#2DD4BF',
                'collar_color' => '#0B132B',
                'collar_style' => 'crew',
                'garment_size' => 'L',
                'fabric_name' => 'Heavy Twill Cotton',
            ],
            'preview_front' => $tinyPng,
            'preview_back' => $tinyPng,
            'preview_left_sleeve' => $tinyPng,
            'preview_right_sleeve' => $tinyPng,
        ]);

        $saveRes->assertStatus(200)->assertJson(['success' => true]);
        $customId = $saveRes->json('customization_id');
        $this->assertNotEmpty($customId);

        $customization = Customization::findOrFail($customId);
        $this->assertEquals('3d', $customization->config_json['editor_type']);
        $this->assertEquals('cap', $customization->config_json['garment_type']);
        $this->assertEquals('hex_mesh', $customization->config_json['jersey_pattern']);
        $this->assertEquals('#2DD4BF', $customization->config_json['cuff_color']);
        $this->assertNotEmpty($customization->preview_front);
        $this->assertNotEmpty($customization->preview_back);

        // 3. Opening the saved 3D Cap in 2D Studio resolves as 'cap', transfers all colors/layers, and renders 3D-matched cap SVG
        $editorRes = $this->actingAs($user)->get(route('editor.index', ['customization_id' => $customId]));
        $editorRes->assertStatus(200);
        $editorRes->assertSee("garmentType: 'cap'", false);
        $editorRes->assertSee('#0D9488', false);
        $editorRes->assertSee('#2DD4BF', false);
        $editorRes->assertSee('hex_mesh', false);
        $editorRes->assertSee('seedViewImage', false);
        $editorRes->assertSee('M128,412 C128,200 206,120 310,120 C414,120 492,200 492,412 Z', false);
        $editorRes->assertSee('M116,414 C162,534 458,534 504,414 C446,442 174,442 116,414 Z', false);
        $editorRes->assertSee('rect x="118" y="402" width="384" height="18" rx="9"', false);
    }

    public function test_plain_base_prices_and_unified_custom_pricing_across_2d_3d_checkout(): void
    {
        $expected = [
            'apex-pro-cyber-jersey' => 180.00,
            'campus-canvas-minimalist-tote' => 125.00,
            'quantum-boxy-fit-tee' => 300.00,
            'aerodrop-heavyweight-hoodie' => 500.00,
            'heritage-structured-snapback' => 300.00,
        ];
        foreach ($expected as $slug => $price) {
            $prod = Product::where('slug', $slug)->first();
            $this->assertNotNull($prod, "Missing product: {$slug}");
            $this->assertEquals($price, (float) $prod->base_price, "Unexpected base_price for {$slug}");
        }

        $user = User::factory()->create();
        $jersey = Product::where('slug', 'apex-pro-cyber-jersey')->firstOrFail();

        // 2D Studio API pricing (20 pcs, DTF Front+Back, plain base 180)
        $apiRes = $this->actingAs($user)->postJson(route('api.editor.calculate-cost'), [
            'product_id' => $jersey->id,
            'quantity' => 20,
            'print_method' => 'dtf',
            'print_locations' => 2,
        ]);
        $apiRes->assertStatus(200)->assertJson(['success' => true]);
        $calc = $apiRes->json('calculation');
        $this->assertEquals(180.0, (float) $calc['garment_base_raw']);
        $this->assertEquals(5, (int) $calc['volume_discount_percent']);
        $this->assertEquals(171.0, (float) $calc['garment_unit_discounted']);
        $this->assertEquals(140.0, (float) $calc['printing_unit_cost']);
        $this->assertEquals(25.0, (float) $calc['customization_unit_cost']);
        $this->assertEquals(7056.0, (float) $calc['total_estimated']); // (171+140+25)*20 * 1.05 = 7056
        $this->assertEquals(352.8, (float) $calc['unit_price']);

        // 3D Studio includes transparent pricing breakdown rules
        $studioRes = $this->actingAs($user)->get(route('customizer.studio', ['product_id' => $jersey->id]));
        $studioRes->assertStatus(200);
        $studioRes->assertSee('Plain Fabric Base', false);
        $studioRes->assertSee('Handling / Extra Charge', false);
        $studioRes->assertSee('pricingBreakdown()', false);

        // Plain direct checkout charges ৳180 base price (no print/handling/platform fee)
        $plainCheckout = $this->actingAs($user)->get(route('checkout', ['product_id' => $jersey->id, 'quantity' => 20]));
        $plainCheckout->assertStatus(200);
        $plainCheckout->assertSee('Plain Garment', false);
        $plainCheckout->assertSee('unitPrice: 180', false);

        // Custom edited checkout with both Front & Back artwork auto-detects 2 locations matching 2D & 3D Studio
        $cust = Customization::create([
            'user_id' => $user->id,
            'product_id' => $jersey->id,
            'title' => 'Custom Jersey Price Parity',
            'preview_front' => '/uploads/test_front.png',
            'preview_back' => '/uploads/test_back.png',
            'config_json' => [
                'editor_type' => '2d',
                'garment_type' => 'jersey',
                'print_method' => 'dtf',
                'print_locations' => 2,
                'product_color' => '#0F172A',
                'garment_size' => 'L',
                'front_canvas' => ['objects' => [['type' => 'i-text', 'text' => 'FRONT']]],
                'back_canvas' => ['objects' => [['type' => 'i-text', 'text' => 'BACK']]],
            ],
        ]);
        $customCheckout = $this->actingAs($user)->get(route('checkout', [
            'customization_id' => $cust->id,
            'print_locations' => 1, // Attempted spoof must be ignored; auto-detected from front+back artwork
            'quantity' => 20,
        ]));
        $customCheckout->assertStatus(200);
        $customCheckout->assertSee('Custom Edited', false);
        $customCheckout->assertSee('window.__cdCheckoutConfig', false);
        $customCheckout->assertSee('x-data="checkoutApp(window.__cdCheckoutConfig)"', false);
        $customCheckout->assertSee('unitPrice: 352.8', false);
        $customCheckout->assertSee('Handling / Extra Charge:', false);

        // Full POST /orders submission succeeds with quantity=20 & delivery_zone=campus
        $orderRes = $this->actingAs($user)->post(route('orders.store'), [
            'product_id' => $jersey->id,
            'customization_id' => $cust->id,
            'size' => 'L',
            'color' => '#0F172A',
            'quantity' => 20,
            'payment_method' => 'cod',
            'delivery_zone' => 'campus',
            'full_name' => 'Test Buyer',
            'phone' => '01712345678',
            'hall_or_hostel' => 'NUB Uttara Campus',
            'city' => 'Dhaka',
        ]);
        $orderRes->assertSessionHasNoErrors();
        $orderRes->assertRedirect();

        // Home page displays main custom printed price (৳289.8 for Apex Jersey), not plain ৳180 as main headline
        $homeRes = $this->get(route('home'));
        $homeRes->assertStatus(200);
        $homeRes->assertSee('৳289.8', false);
        $homeRes->assertSee('Plain base: ৳180', false);

        // 2D Editor & 3D Studio remove Print Technology dropdown and lock Print Locations to auto-detected read-only
        $editorRes = $this->actingAs($user)->get(route('editor.index', ['product_id' => $jersey->id]));
        $editorRes->assertStatus(200);
        $editorRes->assertDontSee('Print Technology', false);
        $editorRes->assertSee('Auto-Detected', false);
        $studioRes->assertDontSee('Print Method', false);
        $studioRes->assertSee('Auto-Detected', false);
    }
}

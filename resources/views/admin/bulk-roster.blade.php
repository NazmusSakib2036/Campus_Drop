@extends('layouts.admin')

@section('title', 'Bulk Roster & 300 DPI Print ZIP — Order ' . $order->order_number)
@section('page-title', 'Bulk Roster: ' . $order->order_number)

@section('content')
<div class="space-y-6" x-data="adminBulkExport()" x-init="init()">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.orders.show', $order->id) }}"
               class="px-3 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200">
                &larr; Order {{ $order->order_number }}
            </a>
            <div>
                <h1 class="text-xl font-display font-extrabold text-slate-900 dark:text-white">{{ $roster->title }}</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $roster->product?->name ?? 'Custom Apparel' }} &bull; {{ $roster->total_quantity }} pcs &bull; {{ $roster->print_width_in }}"×{{ $roster->print_height_in }}" @ 300 DPI Transparent PNG
                </p>
            </div>
        </div>

        <div class="flex flex-wrap gap-2 shrink-0">
            <button type="button" @click="downloadAiOnlyZip()" :disabled="exporting"
                    class="px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 disabled:opacity-60 text-white text-xs font-black shadow-md shadow-violet-600/25 flex items-center gap-1.5 cursor-pointer transition">
                <span x-show="!exporting">📄 All .AI Files (.ZIP)</span>
                <span x-show="exporting" x-text="progress + '/' + rows.length"></span>
            </button>
            <button type="button" @click="downloadZip()" :disabled="exporting"
                    class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 disabled:opacity-60 text-white text-xs font-black shadow-lg shadow-emerald-600/25 flex items-center gap-2 cursor-pointer transition">
                <span x-show="!exporting">📦 All .AI + 300 DPI PNG + Excel (.ZIP)</span>
                <span x-show="exporting" x-text="'Rendering ' + progress + ' / ' + rows.length + '...'"></span>
            </button>
        </div>
    </div>

    <!-- Progress Bar -->
    <div x-show="exporting" x-cloak class="bg-white dark:bg-[#111827] p-4 rounded-2xl border border-emerald-200 dark:border-emerald-500/30 space-y-2">
        <div class="flex justify-between text-xs font-bold text-emerald-700 dark:text-emerald-300">
            <span x-text="'Generating transparent 300 DPI PNGs (' + Math.round(widthIn * 300) + '×' + Math.round(heightIn * 300) + ' px)...'"></span>
            <span x-text="progress + ' / ' + rows.length"></span>
        </div>
        <div class="h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
            <div class="h-full bg-gradient-to-r from-emerald-500 to-teal-400 transition-all duration-200"
                 :style="'width: ' + (rows.length ? Math.round((progress / rows.length) * 100) : 0) + '%'"></div>
        </div>
        <div class="text-[11px] font-mono text-slate-500 truncate" x-text="currentFile"></div>
    </div>

    <!-- Size Summary Pills -->
    <div class="bg-white dark:bg-[#111827] p-5 rounded-2xl border border-slate-200 dark:border-slate-800 flex flex-wrap items-center gap-2.5">
        <span class="px-3 py-1 rounded-full bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-black">
            Total: {{ $roster->total_quantity }} pcs
        </span>
        @foreach(($roster->size_breakdown_json ?? []) as $sz => $cnt)
            <span class="px-3 py-1 rounded-full bg-violet-50 dark:bg-violet-500/15 border border-violet-200 dark:border-violet-500/30 text-violet-700 dark:text-violet-300 text-xs font-bold">
                {{ $sz }}: {{ $cnt }}
            </span>
        @endforeach
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-mono font-bold text-slate-700 dark:text-slate-200 ml-auto">
            <span class="w-3 h-3 rounded-full border border-slate-300" style="background-color: {{ $roster->color }}"></span>
            {{ strtoupper($roster->color) }}
        </span>
    </div>

    <!-- Roster Table -->
    <div class="bg-white dark:bg-[#111827] rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 dark:bg-slate-900 text-slate-600 dark:text-slate-400 uppercase font-extrabold text-[10px] border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="py-3 px-4">SL</th>
                        <th class="py-3 px-4">Name</th>
                        <th class="py-3 px-4">Number</th>
                        <th class="py-3 px-4">Size</th>
                        <th class="py-3 px-4">Output Filename</th>
                        <th class="py-3 px-4 text-right">Downloads</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="(r, idx) in rows" :key="'ar-' + idx">
                        <tr>
                            <td class="py-2.5 px-4 font-mono font-bold" x-text="r.sl"></td>
                            <td class="py-2.5 px-4 font-bold text-slate-900 dark:text-white" x-text="r.name"></td>
                            <td class="py-2.5 px-4 font-mono font-bold text-violet-700 dark:text-violet-300" x-text="r.number"></td>
                            <td class="py-2.5 px-4 font-bold" x-text="r.size"></td>
                            <td class="py-2.5 px-4 font-mono text-[11px] text-slate-500" x-text="filenameFor(r, idx)"></td>
                            <td class="py-2.5 px-4 text-right whitespace-nowrap space-x-1">
                                <button type="button" @click="downloadSingleAi(r, idx)"
                                        class="px-2.5 py-1 rounded-lg bg-violet-50 hover:bg-violet-100 dark:bg-violet-500/15 text-violet-700 dark:text-violet-300 font-bold text-[11px] cursor-pointer">
                                    ⬇ .AI
                                </button>
                                <button type="button" @click="downloadSingle(r, idx)"
                                        title="Download Full Garment PNG (300 DPI)"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-bold text-[11px] cursor-pointer">
                                    ⬇ Full PNG
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Live Visual Grid Preview -->
    <div class="bg-white dark:bg-[#111827] p-5 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-4">
        <h3 class="text-sm font-black text-slate-900 dark:text-white">Front Master &amp; Back Mockup Preview Grid</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-3.5">
            <div class="rounded-xl border-2 border-violet-400/70 overflow-hidden bg-violet-50/50 dark:bg-violet-500/10">
                <canvas id="admin-grid-front" width="260" height="325" class="w-full aspect-[4/5] object-contain"></canvas>
                <div class="p-2 text-center">
                    <div class="text-[11px] font-black text-violet-700 dark:text-violet-300">FRONT MASTER</div>
                    <div class="text-[10px] font-mono text-slate-500">Included if designed</div>
                </div>
            </div>
            <template x-for="(r, idx) in rows" :key="'ag-' + idx">
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden bg-slate-50 dark:bg-slate-950">
                    <canvas :id="'admin-grid-' + idx" width="260" height="325" class="w-full aspect-[4/5] object-contain"></canvas>
                    <div class="p-2 text-center">
                        <div class="text-[11px] font-bold truncate" x-text="r.name"></div>
                        <div class="text-[10px] font-mono text-slate-500" x-text="'#' + r.sl + ' • No ' + r.number + ' • ' + r.size"></div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

@push('scripts')
<script>
function adminBulkExport() {
    const BP = window.BulkPersonalization;
    return {
        orderNumber: @json($order->order_number),
        productName: @json($roster->product?->name ?? 'Custom Apparel'),
        colorHex: @json($roster->color),
        backMockup: @json($backMockup),
        frontMockup: @json($frontMockup ?? '/images/hero/tshirt.png'),
        widthIn: {{ (float) $roster->print_width_in }},
        heightIn: {{ (float) $roster->print_height_in }},
        design: @json(json_decode($roster->design_json, true) ?? []),
        rows: @json($roster->rows_json ?? []),
        exporting: false,
        progress: 0,
        currentFile: '',
        frontMockupImg: null,
        backMockupImg: null,

        filenameFor(r, idx) {
            return BP.makePrintFilename(r, idx);
        },

        async init() {
            await BP.ensureBulkFontsLoaded();
            const loadM = (url) => new Promise((resolve) => {
                const img = new Image(); img.onload = () => resolve(img); img.onerror = () => resolve(null); img.src = url;
            });
            const [frontM, mockup] = await Promise.all([loadM(this.frontMockup), loadM(this.backMockup)]);
            this.frontMockupImg = frontM;
            this.backMockupImg = mockup;
            const artCache = await BP.preloadArtworkCache(this.design);
            this.$nextTick(async () => {
                const fEl = document.getElementById('admin-grid-front');
                if (fEl) await BP.renderMockupPreview(fEl, frontM, this.colorHex, this.design, this.rows[0] || {}, artCache, { side: 'front', includeDynamic: false });
                for (let i = 0; i < this.rows.length; i++) {
                    const el = document.getElementById('admin-grid-' + i);
                    if (el) await BP.renderMockupPreview(el, mockup, this.colorHex, this.design, this.rows[i], artCache, { side: 'back', includeDynamic: true });
                }
            });
        },

        async downloadSingle(r, idx) {
            window.showToast?.('info', 'Rendering Full Garment 300 DPI PNG...');
            const artCache = await BP.preloadArtworkCache(this.design);
            const blob = await BP.renderFullGarmentPngBlob({
                design: this.design, row: r, widthPx: 1860, heightPx: 2040, dpi: 300,
                artworkCache: artCache, side: 'back',
                fallbackMockupImg: this.backMockupImg, colorHex: this.colorHex,
            });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = BP.makePrintFilename(r, idx);
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            setTimeout(() => URL.revokeObjectURL(url), 4000);
        },

        async downloadSingleAi(r, idx) {
            window.showToast?.('info', 'Generating Adobe Illustrator PDF-backed .AI file...');
            const artCache = await BP.preloadArtworkCache(this.design);
            const hasFront = (Array.isArray(this.design?.fabricFrontJson?.objects) && this.design.fabricFrontJson.objects.length > 0)
                || (Array.isArray(this.design?.frontStaticLayers) && this.design.frontStaticLayers.length > 0)
                || (this.design?.frontPattern && this.design.frontPattern !== 'none');
            const frontDataUrl = hasFront ? await BP.renderPrintAreaDataUrl(this.design, r, 900, 1200, 'front', artCache) : null;
            const backDataUrl = await BP.renderPrintAreaDataUrl(this.design, r, 900, 1200, 'back', artCache);
            const blob = await BP.buildPersonAiPdfBlob({
                orderNumber: this.orderNumber, productName: this.productName, colorHex: this.colorHex,
                design: this.design, row: r, widthIn: this.widthIn, heightIn: this.heightIn,
                frontDataUrl, backDataUrl, artworkCache: artCache,
            });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a'); a.href = url; a.download = BP.makePrintFilename(r, idx).replace(/\.png$/i, '.ai');
            document.body.appendChild(a); a.click(); document.body.removeChild(a);
            setTimeout(() => URL.revokeObjectURL(url), 4000);
        },

        async downloadAiOnlyZip() {
            if (this.exporting) return;
            this.exporting = true; this.progress = 0; this.currentFile = 'Generating individual .AI files...';
            try {
                const res = await BP.exportPrintZip({
                    orderNumber: this.orderNumber + '_AI', productName: this.productName, colorHex: this.colorHex,
                    design: this.design, rows: this.rows, widthIn: this.widthIn, heightIn: this.heightIn, dpi: 300,
                    includePng: false, includeAi: true,
                    frontMockupImg: this.frontMockupImg, backMockupImg: this.backMockupImg,
                    onProgress: (done, total, fname) => { this.progress = done; this.currentFile = fname; },
                });
                window.showToast?.('success', `Exported ZIP with ${res.filesCount} individual .AI files + Summary_Roster.xlsx!`);
            } catch (e) { window.showToast?.('error', 'Failed to generate .AI ZIP: ' + (e.message || e)); }
            finally { this.exporting = false; }
        },

        async downloadZip() {
            if (this.exporting) return;
            this.exporting = true;
            this.progress = 0;
            this.currentFile = 'Preparing fonts & artwork...';
            try {
                const res = await BP.exportPrintZip({
                    orderNumber: this.orderNumber,
                    productName: this.productName,
                    colorHex: this.colorHex,
                    design: this.design,
                    rows: this.rows,
                    widthIn: this.widthIn,
                    heightIn: this.heightIn,
                    dpi: 300,
                    includePng: true,
                    includeAi: true,
                    frontMockupImg: this.frontMockupImg,
                    backMockupImg: this.backMockupImg,
                    onProgress: (done, total, fname) => {
                        this.progress = done;
                        this.currentFile = fname;
                    },
                });
                window.showToast?.('success', `Exported ZIP with ${res.filesCount} .AI files + ${res.filesCount} PNGs @ 300 DPI + Summary_Roster.xlsx!`);
            } catch (e) {
                window.showToast?.('error', 'Failed to generate print ZIP: ' + (e.message || e));
            } finally {
                this.exporting = false;
            }
        },
    };
}
</script>
@endpush
@endsection

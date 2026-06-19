<?php

namespace App\Http\Controllers;

use App\Models\CertificateDesign;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CertificateDesignController extends Controller
{
    public function index(): View
    {
        return view('designs.index', [
            'designs' => CertificateDesign::query()->latest()->get(),
            'templates' => $this->templates(),
        ]);
    }

    public function create(): View
    {
        return view('designs.create', [
            'templates' => $this->templates(),
        ]);
    }

    public function editor(Request $request): View
    {
        $templates = collect($this->templates());
        $template = $templates->firstWhere('key', $request->query('template', 'red-ribbon')) ?? $templates->first();

        return view('designs.editor', [
            'design' => null,
            'template' => $template,
            'templates' => $templates,
            'settings' => $this->defaultSettings($template),
        ]);
    }

    public function edit(CertificateDesign $certificateDesign): View
    {
        $templates = collect($this->templates());
        $template = $templates->firstWhere('key', $certificateDesign->template_key) ?? $templates->first();

        return view('designs.editor', [
            'design' => $certificateDesign,
            'template' => $template,
            'templates' => $templates,
            'settings' => array_replace_recursive($this->defaultSettings($template), $certificateDesign->settings ?? []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedDesign($request);

        CertificateDesign::query()->create([
            'name' => $validated['name'],
            'template_key' => $validated['template_key'],
            'paper_size' => $validated['paper_size'],
            'orientation' => $validated['orientation'],
            'settings' => $validated['settings'],
        ]);

        return redirect()->route('designs.index')->with('status', 'Certificate design saved.');
    }

    public function update(Request $request, CertificateDesign $certificateDesign): RedirectResponse
    {
        $validated = $this->validatedDesign($request);

        $certificateDesign->update([
            'name' => $validated['name'],
            'template_key' => $validated['template_key'],
            'paper_size' => $validated['paper_size'],
            'orientation' => $validated['orientation'],
            'settings' => $validated['settings'],
        ]);

        return redirect()->route('designs.index')->with('status', 'Certificate design updated.');
    }

    public function destroy(CertificateDesign $certificateDesign): RedirectResponse
    {
        $name = $certificateDesign->name;
        $certificateDesign->delete();

        return redirect()->route('designs.index')->with('status', "Certificate design {$name} deleted.");
    }

    private function validatedDesign(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'template_key' => ['required', 'string', 'max:80'],
            'paper_size' => ['required', 'string', 'max:40'],
            'orientation' => ['required', 'string', 'max:40'],
            'settings_json' => ['required', 'json'],
        ]);

        $settings = json_decode($validated['settings_json'], true) ?: [];
        $template = collect($this->templates())->firstWhere('key', $validated['template_key']) ?? $this->templates()[0];

        return [
            ...$validated,
            'settings' => array_replace_recursive($this->defaultSettings($template), $settings),
        ];
    }

    private function defaultSettings(array $template): array
    {
        $defaults = [
            'accent' => $template['accent'],
            'background' => $template['background'] ?? '#ffffff',
            'background_image' => '',
            'background_fit' => $template['background_fit'] ?? 'cover',
            'background_opacity' => $template['background_opacity'] ?? 22,
            'fabric_json' => '',
            'text' => $template['text'] ?? '#44464d',
            'muted' => $template['muted'] ?? '#777a82',
            'font' => $template['font'] ?? 'Instrument Sans',
            'border' => $template['border'] ?? 'classic',
            'show_logo' => true,
            'show_qr' => true,
            'content' => [
                'brand' => 'E-Certificate',
                'title' => 'SERTIFIKAT',
                'recipient_label' => 'Diberikan kepada',
                'recipient_name' => '<SURNAME>',
                'description' => 'Atas keberhasilan menyelesaikan program pembelajaran',
                'program' => 'PROGRAM MICRO CREDENTIAL',
                'issuer' => 'Program Director',
                'issue_date' => 'Issued Date',
                'qr_label' => 'QR',
            ],
            'layout' => [
                'title_y' => 86,
                'recipient_y' => 178,
                'program_y' => 282,
                'footer_y' => 366,
                'title_size' => 38,
                'recipient_size' => 34,
                'program_size' => 17,
            ],
        ];

        return array_replace_recursive($defaults, [
            'content' => $template['content'] ?? [],
            'layout' => $template['layout'] ?? [],
        ]);
    }

    private function templates(): array
    {
        return [
            [
                'key' => 'red-ribbon',
                'name' => 'ICE Red Ribbon',
                'paper' => 'US-Letter Landscape',
                'accent' => '#ed1c2a',
                'background' => '#ffffff',
                'border' => 'classic',
            ],
            [
                'key' => 'minimal',
                'name' => 'Minimal Academic',
                'paper' => 'US-Letter Landscape',
                'accent' => '#496cff',
                'background' => '#fbfcff',
                'border' => 'minimal',
                'layout' => ['title_y' => 92, 'recipient_y' => 182, 'program_y' => 286],
            ],
            [
                'key' => 'formal',
                'name' => 'Formal Completion',
                'paper' => 'A4 Landscape',
                'accent' => '#2f6f5e',
                'background' => '#fffdf8',
                'border' => 'formal',
                'font' => 'Georgia',
                'layout' => ['title_size' => 34, 'recipient_size' => 38],
            ],
            [
                'key' => 'executive-gold',
                'name' => 'Executive Gold',
                'paper' => 'US-Letter Landscape',
                'accent' => '#b88a2e',
                'background' => '#fffaf0',
                'text' => '#2d2b25',
                'muted' => '#8a7653',
                'border' => 'formal',
                'font' => 'Georgia',
                'content' => ['title' => 'CERTIFICATE OF EXCELLENCE', 'program' => 'EXECUTIVE LEARNING PROGRAM'],
                'layout' => ['title_y' => 82, 'recipient_y' => 174, 'program_y' => 290, 'title_size' => 30],
            ],
            [
                'key' => 'blue-seal',
                'name' => 'Blue Seal Credential',
                'paper' => 'US-Letter Landscape',
                'accent' => '#174bff',
                'background' => '#f7f9ff',
                'text' => '#24304f',
                'muted' => '#6d7690',
                'border' => 'classic',
                'content' => ['title' => 'VERIFIED CERTIFICATE', 'program' => 'PROFESSIONAL CERTIFICATION'],
            ],
            [
                'key' => 'green-academic',
                'name' => 'Green Academic',
                'paper' => 'A4 Landscape',
                'accent' => '#1f7a5c',
                'background' => '#f5fbf8',
                'text' => '#1f3730',
                'muted' => '#678276',
                'border' => 'formal',
                'font' => 'Georgia',
                'content' => ['title' => 'CERTIFICATE OF COMPLETION', 'program' => 'ACADEMIC MICRO CREDENTIAL'],
            ],
            [
                'key' => 'modern-slate',
                'name' => 'Modern Slate',
                'paper' => 'US-Letter Landscape',
                'accent' => '#ff5a3d',
                'background' => '#f6f7f8',
                'text' => '#24272d',
                'muted' => '#707783',
                'border' => 'minimal',
                'content' => ['title' => 'ACHIEVEMENT CERTIFICATE', 'program' => 'DIGITAL SKILLS PROGRAM'],
                'layout' => ['title_y' => 76, 'recipient_y' => 168, 'program_y' => 298, 'title_size' => 32],
            ],
            [
                'key' => 'premium-dark',
                'name' => 'Premium Dark',
                'paper' => 'US-Letter Landscape',
                'accent' => '#d4af37',
                'background' => '#17191f',
                'text' => '#f7f2df',
                'muted' => '#c6b783',
                'border' => 'formal',
                'font' => 'Georgia',
                'content' => ['title' => 'DISTINCTION AWARD', 'program' => 'ADVANCED CERTIFICATE PROGRAM'],
                'layout' => ['title_y' => 88, 'recipient_y' => 180, 'program_y' => 292],
            ],
            [
                'key' => 'geometric-red',
                'name' => 'Geometric Red',
                'paper' => 'A4 Landscape',
                'accent' => '#d82435',
                'background' => '#fff7f8',
                'text' => '#3b2024',
                'muted' => '#8c6a70',
                'border' => 'minimal',
                'content' => ['title' => 'CERTIFICATE', 'program' => 'COMPETENCY PROGRAM'],
            ],
        ];
    }
}

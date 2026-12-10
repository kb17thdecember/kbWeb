<?php

namespace Modules\KbAdmin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\KbAdmin\Support\AdminDashboardStats;

class SiteSettingController extends Controller
{
    public function index(AdminDashboardStats $dashboardStats): Response
    {
        return Inertia::render('settings/Index', [
            'settings' => SiteSetting::allSettings(),
            'defaults' => SiteSetting::defaults(),
            ...$dashboardStats->summary(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_logo' => ['nullable', 'string', 'max:500'],
            'site_logo_file' => ['nullable', 'image', 'max:5120'],
            'company_name' => ['required', 'string', 'max:120'],
            'company_tagline' => ['nullable', 'string', 'max:160'],
            'announcement_text' => ['nullable', 'string', 'max:255'],
            'footer_description' => ['required', 'string', 'max:500'],
            'copyright_text' => ['required', 'string', 'max:255'],
            'hotline' => ['required', 'string', 'max:50'],
            'zalo_phone' => ['required', 'string', 'max:50'],
            'contact_email' => ['required', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'working_hours' => ['required', 'string', 'max:160'],
            'facebook_url' => ['required', 'string', 'max:255'],
            'linkedin_url' => ['required', 'string', 'max:255'],
            'zalo_url' => ['required', 'string', 'max:255'],
            'hero_banner_1_image' => ['nullable', 'string', 'max:500'],
            'hero_banner_1_file' => ['nullable', 'image', 'max:8192'],
            'hero_banner_2_image' => ['nullable', 'string', 'max:500'],
            'hero_banner_2_file' => ['nullable', 'image', 'max:8192'],
            'hero_banner_3_image' => ['nullable', 'string', 'max:500'],
            'hero_banner_3_file' => ['nullable', 'image', 'max:8192'],
            'hero_banners' => ['nullable', 'string', 'max:5000'],
            'hero_banners_list' => ['nullable', 'array', 'min:1', 'max:10'],
            'hero_banners_list.*' => ['nullable', 'string', 'max:500'],
            'hero_banner_files' => ['nullable', 'array', 'max:10'],
            'hero_banner_files.*' => ['nullable', 'image', 'max:8192'],
            'home_hero_kicker' => ['nullable', 'string', 'max:80'],
            'home_hero_title_line1' => ['nullable', 'string', 'max:120'],
            'home_hero_title_line2' => ['nullable', 'string', 'max:120'],
            'home_hero_tagline' => ['nullable', 'string', 'max:300'],
            'home_manifesto_quote' => ['nullable', 'string', 'max:160'],
            'home_manifesto_desc' => ['nullable', 'string', 'max:600'],
            'home_about_heading' => ['nullable', 'string', 'max:200'],
            'home_about_lead' => ['nullable', 'string', 'max:800'],
            'home_quote_text' => ['nullable', 'string', 'max:500'],
            'about_intro_eyebrow' => ['nullable', 'string', 'max:120'],
            'about_intro_title' => ['nullable', 'string', 'max:160'],
            'about_intro_description' => ['nullable', 'string', 'max:800'],
            'about_story_title' => ['nullable', 'string', 'max:220'],
            'about_story_paragraph_1' => ['nullable', 'string', 'max:1500'],
            'about_story_paragraph_2' => ['nullable', 'string', 'max:1500'],
            'about_dossier_title' => ['nullable', 'string', 'max:160'],
            'about_dossier_description' => ['nullable', 'string', 'max:600'],
            'about_vision_title' => ['nullable', 'string', 'max:250'],
            'about_vision_summary' => ['nullable', 'string', 'max:1000'],
            'about_vision_points' => ['nullable', 'string', 'max:2000'],
            'about_mission_title' => ['nullable', 'string', 'max:250'],
            'about_mission_summary' => ['nullable', 'string', 'max:1000'],
            'about_mission_points' => ['nullable', 'string', 'max:2000'],
            'about_values_title' => ['nullable', 'string', 'max:250'],
            'about_values_summary' => ['nullable', 'string', 'max:1000'],
            'about_values_points' => ['nullable', 'string', 'max:2000'],
            'about_milestones' => ['nullable', 'string', 'max:10000'],
            'about_milestones_list' => ['nullable', 'array', 'max:10'],
            'about_milestones_list.*.step' => ['nullable', 'string', 'max:60'],
            'about_milestones_list.*.title' => ['nullable', 'string', 'max:200'],
            'about_milestones_list.*.desc' => ['nullable', 'string', 'max:1000'],
            'about_faqs' => ['nullable', 'string', 'max:15000'],
            'about_faqs_list' => ['nullable', 'array', 'max:15'],
            'about_faqs_list.*.question' => ['nullable', 'string', 'max:300'],
            'about_faqs_list.*.answer' => ['nullable', 'string', 'max:2000'],
            'about_cta_title' => ['nullable', 'string', 'max:200'],
            'about_cta_description' => ['nullable', 'string', 'max:800'],
        ]);

        unset(
            $validated['site_logo_file'],
            $validated['hero_banner_1_file'],
            $validated['hero_banner_2_file'],
            $validated['hero_banner_3_file'],
            $validated['hero_banners_list'],
            $validated['hero_banner_files'],
            $validated['about_milestones_list'],
            $validated['about_faqs_list'],
        );
        $validated['site_logo'] = trim((string) ($validated['site_logo'] ?? ''));

        if ($request->hasFile('site_logo_file')) {
            $storedPath = $request->file('site_logo_file')->store('settings', 'public');
            $validated['site_logo'] = '/storage/'.ltrim($storedPath, '/');
        }

        if ($request->has('about_milestones_list')) {
            $milestones = collect((array) $request->input('about_milestones_list', []))
                ->map(fn (mixed $item): array => [
                    'step' => trim((string) (is_array($item) ? ($item['step'] ?? '') : '')),
                    'title' => trim((string) (is_array($item) ? ($item['title'] ?? '') : '')),
                    'desc' => trim((string) (is_array($item) ? ($item['desc'] ?? '') : '')),
                ])
                ->filter(fn (array $item): bool => $item['title'] !== '' || $item['desc'] !== '')
                ->values()
                ->all();

            $validated['about_milestones'] = json_encode($milestones, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        }

        if ($request->has('about_faqs_list')) {
            $faqs = collect((array) $request->input('about_faqs_list', []))
                ->map(fn (mixed $item): array => [
                    'question' => trim((string) (is_array($item) ? ($item['question'] ?? '') : '')),
                    'answer' => trim((string) (is_array($item) ? ($item['answer'] ?? '') : '')),
                ])
                ->filter(fn (array $item): bool => $item['question'] !== '' || $item['answer'] !== '')
                ->values()
                ->all();

            $validated['about_faqs'] = json_encode($faqs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        }

        if ($request->has('hero_banners_list')) {
            $rawBanners = (array) $request->input('hero_banners_list', []);
            $resolvedBanners = [];

            foreach (array_values($rawBanners) as $idx => $rawUrl) {
                $bannerUrl = trim((string) ($rawUrl ?? ''));

                if ($request->hasFile("hero_banner_files.{$idx}")) {
                    $storedBannerPath = $request->file("hero_banner_files.{$idx}")->store('settings/banners', 'public');
                    $bannerUrl = '/storage/'.ltrim($storedBannerPath, '/');
                }

                $resolvedBanners[] = $bannerUrl;
            }

            $validated['hero_banners'] = json_encode($resolvedBanners, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
            $validated['hero_banner_1_image'] = $resolvedBanners[0] ?? '';
            $validated['hero_banner_2_image'] = $resolvedBanners[1] ?? '';
            $validated['hero_banner_3_image'] = $resolvedBanners[2] ?? '';
        } else {
            foreach ([1, 2, 3] as $index) {
                $imageKey = "hero_banner_{$index}_image";
                $fileKey = "hero_banner_{$index}_file";

                if ($request->has($imageKey)) {
                    $validated[$imageKey] = trim((string) ($validated[$imageKey] ?? ''));
                }

                if ($request->hasFile($fileKey)) {
                    $storedBannerPath = $request->file($fileKey)->store('settings/banners', 'public');
                    $validated[$imageKey] = '/storage/'.ltrim($storedBannerPath, '/');
                }
            }
        }

        SiteSetting::updateSettings($validated);

        return to_route('admin.settings.index')
            ->with('toast', 'Đã cập nhật cài đặt hệ thống thành công.');
    }
}

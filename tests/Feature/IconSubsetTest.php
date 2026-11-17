<?php

namespace Tests\Feature;

use App\Models\ApprovalWorkflow;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The app ships only the Phosphor icons it uses (resources/css/vendor/phosphor-icons.css,
 * made by scripts/build-icons.mjs). An icon missing from that file shows as a blank, so
 * every icon the code names must be in it. Run `npm run icons` after adding an icon.
 */
class IconSubsetTest extends TestCase
{
    public function test_every_icon_the_app_uses_is_in_the_icon_file(): void
    {
        $css = File::get(resource_path('css/vendor/phosphor-icons.css'));
        $used = [];

        // Written out in views and scripts: ph-<name> (not ph-duotone, not ph-{{ ... }})
        foreach ([...File::allFiles(resource_path('views')), ...File::allFiles(resource_path('js'))] as $file) {
            preg_match_all('/\bph-([a-z0-9]+(?:-[a-z0-9]+)*)(?![a-z0-9{-])/', $file->getContents(), $m);
            $used = [...$used, ...$m[1]];
        }

        // Chosen in PHP: menu items, timeline actions
        foreach (config('navigation') as $section) {
            foreach ($section['items'] as $item) {
                $used[] = $item['icon'];
            }
        }
        foreach (ApprovalWorkflow::ACTION_ICONS as [$icon]) {
            $used[] = $icon;
        }

        $missing = collect($used)->unique()
            ->reject(fn ($name) => $name === 'duotone')
            ->reject(fn ($name) => str_contains($css, ".ph-duotone.ph-{$name}:before"))
            ->values()->all();

        $this->assertSame([], $missing, 'Icons missing from phosphor-icons.css; run `npm run icons`.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Enums\SiteSection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSiteItemRequest;
use App\Http\Requests\Admin\UpdateSiteItemRequest;
use App\Models\SiteItem;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SiteItemController extends Controller
{
    public function index(SiteSection $section): Response
    {
        $items = SiteItem::query()
            ->inSection($section)
            ->with('parent')
            ->get()
            ->map(fn (SiteItem $item) => $this->summary($item));

        return Inertia::render('Admin/Site/Items', [
            'section' => $this->sectionPayload($section),
            'items' => $items,
        ]);
    }

    public function create(SiteSection $section): Response
    {
        $this->abortIfRetired($section);

        return Inertia::render('Admin/Site/ItemForm', [
            'section' => $this->sectionPayload($section),
            'item' => null,
            'parents' => $this->parentOptions($section),
        ]);
    }

    public function store(StoreSiteItemRequest $request, SiteSection $section): RedirectResponse
    {
        $this->abortIfRetired($section);

        $item = new SiteItem($this->attributes($request, $section));
        $item->section = $section;
        $item->sort_order = $request->validated('sort_order')
            ?? ((int) SiteItem::query()->where('section', $section->value)->max('sort_order')) + 1;
        $item->is_published = $request->boolean('is_published', true);

        if ($request->hasFile('image')) {
            $item->image_path = $request->file('image')->store('site', SiteItem::UPLOAD_DISK);
        }

        if ($request->hasFile('video_file')) {
            $item->video_path = $request->file('video_file')->store('site', SiteItem::UPLOAD_DISK);
        }

        $item->save();

        $label = $item->title_en ?: (string) $item->title_ar;

        ActivityLogger::record(
            ActivityAction::SiteItemCreated,
            'section',
            $section->value,
            $section->label(),
            [
                'item_id' => $item->id,
                'item_title' => $label,
            ],
        );

        if ($item->image_path) {
            ActivityLogger::record(
                ActivityAction::SiteItemImageUploaded,
                'section',
                $section->value,
                $section->label(),
                [
                    'item_id' => $item->id,
                    'item_title' => $label,
                ],
            );
        }

        return redirect()
            ->route('admin.site.items.index', $section)
            ->with('success', __('admin.site.flash.item_created'));
    }

    public function edit(SiteItem $item): Response
    {
        $this->abortIfRetired($item->section);

        return Inertia::render('Admin/Site/ItemForm', [
            'section' => $this->sectionPayload($item->section),
            'item' => [
                ...$this->summary($item),
                'title_en' => $item->title_en,
                'title_ar' => $item->title_ar,
                'subtitle_en' => $item->subtitle_en,
                'subtitle_ar' => $item->subtitle_ar,
                'body_en' => $item->body_en,
                'body_ar' => $item->body_ar,
                'link_url' => $item->link_url,
                'video_url' => $item->video_url,
                'video_file_url' => $item->videoFileUrl(),
                'parent_id' => $item->parent_id,
            ],
            'parents' => $this->parentOptions($item->section),
        ]);
    }

    public function update(UpdateSiteItemRequest $request, SiteItem $item): RedirectResponse
    {
        $this->abortIfRetired($item->section);

        $item->fill($this->attributes($request, $item->section));
        $item->sort_order = $request->validated('sort_order') ?? $item->sort_order;
        $item->is_published = $request->boolean('is_published');

        $imageUploaded = false;
        $imageRemoved = false;

        if ($request->hasFile('image')) {
            $item->deleteImage();
            $item->image_path = $request->file('image')->store('site', SiteItem::UPLOAD_DISK);
            $imageUploaded = true;
        } elseif ($request->boolean('remove_image')) {
            $item->deleteImage();
            $item->image_path = null;
            $imageRemoved = true;
        }

        if ($request->hasFile('video_file')) {
            $item->deleteVideo();
            $item->video_path = $request->file('video_file')->store('site', SiteItem::UPLOAD_DISK);
        } elseif ($request->boolean('remove_video_file')) {
            $item->deleteVideo();
            $item->video_path = null;
        }

        $item->save();

        $label = $item->title_en ?: (string) $item->title_ar;
        $section = $item->section;

        ActivityLogger::record(
            ActivityAction::SiteItemUpdated,
            'section',
            $section->value,
            $section->label(),
            [
                'item_id' => $item->id,
                'item_title' => $label,
            ],
        );

        if ($imageUploaded) {
            ActivityLogger::record(
                ActivityAction::SiteItemImageUploaded,
                'section',
                $section->value,
                $section->label(),
                [
                    'item_id' => $item->id,
                    'item_title' => $label,
                ],
            );
        }

        if ($imageRemoved) {
            ActivityLogger::record(
                ActivityAction::SiteItemImageRemoved,
                'section',
                $section->value,
                $section->label(),
                [
                    'item_id' => $item->id,
                    'item_title' => $label,
                ],
            );
        }

        return redirect()
            ->route('admin.site.items.index', $item->section)
            ->with('success', __('admin.site.flash.item_updated'));
    }

    public function destroy(Request $request, SiteItem $item): RedirectResponse
    {
        abort_unless($request->user()?->can('manage_site_content'), 403);

        $this->abortIfRetired($item->section);

        $section = $item->section;
        $label = $item->title_en ?: (string) $item->title_ar;
        $itemId = $item->id;

        $item->delete();

        ActivityLogger::record(
            ActivityAction::SiteItemDeleted,
            'section',
            $section->value,
            $section->label(),
            [
                'item_id' => $itemId,
                'item_title' => $label,
            ],
        );

        return redirect()
            ->route('admin.site.items.index', $section)
            ->with('success', __('admin.site.flash.item_deleted'));
    }

    /**
     * Show or hide one item on the website without opening its form.
     */
    public function toggle(SiteItem $item): RedirectResponse
    {
        $this->abortIfRetired($item->section);

        $item->update(['is_published' => ! $item->is_published]);

        ActivityLogger::record(
            ActivityAction::SiteItemUpdated,
            'section',
            $item->section->value,
            $item->section->label(),
            [
                'item_id' => $item->id,
                'item_title' => $item->title_en ?: (string) $item->title_ar,
                'is_published' => $item->is_published,
            ],
        );

        return back()->with('success', __($item->is_published ? 'admin.site.flash.item_shown' : 'admin.site.flash.item_hidden'));
    }

    /**
     * Swap an item with its neighbour so admins can reorder without typing numbers.
     */
    public function move(Request $request, SiteItem $item): RedirectResponse
    {
        $this->abortIfRetired($item->section);

        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        DB::transaction(function () use ($item, $direction): void {
            $siblings = SiteItem::query()->inSection($item->section)->lockForUpdate()->get()->values();

            // Renumber first so items that share a sort_order still move predictably.
            $siblings->each(function (SiteItem $sibling, int $index): void {
                if ($sibling->sort_order !== $index + 1) {
                    $sibling->update(['sort_order' => $index + 1]);
                }
            });

            $position = $siblings->search(fn (SiteItem $sibling) => $sibling->is($item));
            $neighbour = $siblings->get($direction === 'up' ? $position - 1 : $position + 1);

            if ($position === false || $neighbour === null) {
                return;
            }

            $current = $siblings->get($position);
            [$currentOrder, $neighbourOrder] = [$current->sort_order, $neighbour->sort_order];
            $current->update(['sort_order' => $neighbourOrder]);
            $neighbour->update(['sort_order' => $currentOrder]);
        });

        return back(303);
    }

    /**
     * Only keep the fields the section actually uses.
     *
     * @return array<string, mixed>
     */
    private function attributes(StoreSiteItemRequest $request, SiteSection $section): array
    {
        $data = $request->validated();
        $attributes = ['parent_id' => $section->parent() ? $data['parent_id'] : null];

        foreach (['title', 'subtitle', 'body'] as $field) {
            foreach (['en', 'ar'] as $locale) {
                $attributes["{$field}_{$locale}"] = $section->hasField($field)
                    ? ($data["{$field}_{$locale}"] ?? null)
                    : null;
            }
        }

        $attributes['link_url'] = $section->hasField('link') ? ($data['link_url'] ?? null) : null;
        $attributes['video_url'] = $section->hasField('video') ? ($data['video_url'] ?? null) : null;

        return $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    private function sectionPayload(SiteSection $section): array
    {
        return [
            'value' => $section->value,
            'label' => $section->label(),
            'description' => $section->description(),
            'fields' => $section->fields(),
            'parent' => $section->parent()?->value,
            'parent_label' => $section->parent()?->label(),
            'retired' => $section->isRetired(),
            'page_url' => $section->pageRoute() ? route($section->pageRoute()) : null,
        ];
    }

    /**
     * Schools, certification programs, training programs and short courses live in their own
     * tables now; editing their old rows would silently change nothing on the website.
     */
    private function abortIfRetired(SiteSection $section): void
    {
        abort_if($section->isRetired(), 403, 'This section moved to the schools and programs tables and can no longer be edited here.');
    }

    /**
     * @return list<array{id: int, title: string}>
     */
    private function parentOptions(SiteSection $section): array
    {
        $parent = $section->parent();

        if ($parent === null) {
            return [];
        }

        return SiteItem::query()
            ->inSection($parent)
            ->get()
            ->map(fn (SiteItem $item) => [
                'id' => $item->id,
                'title' => $item->title_en ?: (string) $item->title_ar,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(SiteItem $item): array
    {
        return [
            'id' => $item->id,
            'title' => $item->title_en ?: (string) $item->title_ar,
            'title_ar' => $item->title_ar,
            'subtitle' => $item->subtitle_en ?: $item->subtitle_ar,
            'body_excerpt' => Str::limit(strip_tags((string) ($item->body_en ?: $item->body_ar)), 140),
            'image_url' => $item->imageUrl(),
            'is_published' => $item->is_published,
            'sort_order' => $item->sort_order,
            'parent_title' => $item->parent?->title_en ?: $item->parent?->title_ar,
        ];
    }
}

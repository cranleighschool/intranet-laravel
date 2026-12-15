<?php

namespace App\Livewire\Admin\Links;

use App\Contracts\TilePage;
use App\Models\Link;
use App\Models\SubPage;
use App\Support\TilePages;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts::admin')]
class Form extends Component
{
    use WithFileUploads;

    /**
     * Swatches offered for the tile background (Cranleigh brand colours).
     */
    public const array SWATCHES = [
        'Cranleigh Blue' => '#021E42',
        'Wey' => '#7D9CC0',
        'Heathland Green' => '#7F9C90',
        'Clay' => '#C09C83',
        'Gold' => '#B0AA7E',
        'Boxwood Mist' => '#BAC5B9',
        'Cubitt' => '#004C45',
        'Loveday' => '#B7312C',
        'Martlet' => '#653379',
    ];

    public ?Link $link = null;

    public string $title = '';

    /** 'url' (a web address) or 'sub-page' */
    public string $opens = 'url';

    public string $url = '';

    public ?int $opens_sub_page_id = null;

    public string $background_colour = Link::DEFAULT_BACKGROUND;

    public bool $is_active = true;

    /** @var list<string> keys of the pages the link is on (TilePage::key()) */
    public array $pages = [];

    /** A page to put a new link on, e.g. from a sub-page's "Add a link" button */
    #[Url(as: 'page', except: '')]
    public string $startOnPage = '';

    public ?TemporaryUploadedFile $iconUpload = null;

    public bool $removeIcon = false;

    public function mount(?Link $link = null): void
    {
        if ($link?->exists) {
            $link->load('placements');
            $this->authorize('update', $link);

            $this->link = $link;
            $this->fill($link->only(['title', 'background_colour', 'is_active', 'opens_sub_page_id']));
            $this->url = (string) $link->url;
            $this->opens = $link->opens_sub_page_id ? 'sub-page' : 'url';
            $this->pages = $link->pages()->map(fn (TilePage $page) => $page->key())->all();
        } else {
            $this->authorize('create', Link::class);
            $this->link = null;
            $this->pages = $this->defaultPages();
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:60'],
            'opens' => ['required', Rule::in(['url', 'sub-page'])],
            'url' => ['exclude_unless:opens,url', 'required', 'string', 'max:2048', 'url:http,https'],
            'opens_sub_page_id' => ['exclude_unless:opens,sub-page', 'required', 'integer', Rule::exists(SubPage::class, 'id')],
            'background_colour' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => ['boolean'],
            'pages' => ['array'],
            'pages.*' => ['string', Rule::in(TilePages::all()->map(fn (TilePage $page) => $page->key()))],
            // SVGs are not accepted: they can carry scripts when opened directly.
            'iconUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:1024'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'background_colour.regex' => 'Choose a colour in the form #RRGGBB.',
            'url.url' => 'Enter a full web address, starting with https://.',
            'opens_sub_page_id.required' => 'Choose the sub-page this tile opens.',
        ];
    }

    public function save(): void
    {
        $this->link
            ? $this->authorize('update', $this->link)
            : $this->authorize('create', Link::class);

        $validated = $this->validate();
        $user = auth()->user();

        // Admins can only change tags for the pages they manage; other pages' tags are kept as they are.
        $requested = collect($this->pages)->map(fn (string $key) => TilePages::find($key))->filter();
        $kept = $this->link ? $this->link->pages()->reject(fn (TilePage $page) => $user->managesPage($page)) : collect();
        $pages = $requested->filter(fn (TilePage $page) => $user->managesPage($page))->merge($kept);

        $link = $this->link ?? new Link;
        $oldIcon = $link->hasUploadedIcon() ? $link->icon : null;

        $link->fill([
            'title' => $validated['title'],
            'url' => $validated['url'] ?? null,
            'opens_sub_page_id' => $validated['opens_sub_page_id'] ?? null,
            'background_colour' => strtoupper($validated['background_colour']),
            'is_active' => $validated['is_active'],
        ]);

        if ($this->iconUpload) {
            $link->icon = $this->iconUpload->store('icons', 'public');
        } elseif ($this->removeIcon) {
            $link->icon = null;
        }

        $link->save();
        $link->syncPages($pages);

        if ($oldIcon && $oldIcon !== $link->icon) {
            Storage::disk('public')->delete($oldIcon);
        }

        session()->flash('status', 'Saved '.$link->title.'.');

        $this->redirectRoute('admin.links.index', navigate: true);
    }

    public function render(): View
    {
        $previewIcon = match (true) {
            $this->iconUpload !== null && $this->iconUploadPreviewable() => $this->iconUpload->temporaryUrl(),
            $this->removeIcon => null,
            default => $this->link?->icon_url,
        };

        return view('livewire.admin.links.form', [
            'allPages' => TilePages::all(),
            'subPages' => SubPage::query()->orderBy('title')->get(),
            'previewIcon' => $previewIcon,
            'swatches' => self::SWATCHES,
        ])->title($this->link ? 'Edit '.$this->link->title : 'New link');
    }

    /**
     * Pages ticked for a new link: the page it was added from, or the main pages of the one school
     * this admin manages.
     *
     * @return list<string>
     */
    private function defaultPages(): array
    {
        $user = auth()->user();
        $startOn = TilePages::find($this->startOnPage);

        if ($startOn && $user->managesPage($startOn)) {
            return [$startOn->key()];
        }

        $managed = $user->managedAudiences();

        return count($managed) === 2 ? array_map(fn (TilePage $page) => $page->key(), $managed) : [];
    }

    private function iconUploadPreviewable(): bool
    {
        return in_array($this->iconUpload->getMimeType(), ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true);
    }
}

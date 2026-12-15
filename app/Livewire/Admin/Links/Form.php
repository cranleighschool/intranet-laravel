<?php

namespace App\Livewire\Admin\Links;

use App\Enums\Audience;
use App\Models\Link;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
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

    public string $url = '';

    public string $background_colour = Link::DEFAULT_BACKGROUND;

    public bool $is_active = true;

    /** @var list<string> audience values */
    public array $audiences = [];

    public ?TemporaryUploadedFile $iconUpload = null;

    public bool $removeIcon = false;

    public function mount(?Link $link = null): void
    {
        if ($link?->exists) {
            $link->load('placements');
            $this->authorize('update', $link);

            $this->link = $link;
            $this->fill($link->only(['title', 'url', 'background_colour', 'is_active']));
            $this->audiences = $link->audiences()->map->value->all();
        } else {
            $this->authorize('create', Link::class);
            $this->link = null;
            // Default a new link onto the pages this admin manages, if they only manage one school.
            $managed = auth()->user()->managedAudiences();
            $this->audiences = count($managed) === 2 ? array_map(fn (Audience $a) => $a->value, $managed) : [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:60'],
            'url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'background_colour' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => ['boolean'],
            'audiences' => ['array'],
            'audiences.*' => ['string', Rule::enum(Audience::class)],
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
        ];
    }

    public function save(): void
    {
        $this->link
            ? $this->authorize('update', $this->link)
            : $this->authorize('create', Link::class);

        $validated = $this->validate();
        $user = auth()->user();

        // Admins can only change tags for the schools they manage; other schools' tags are kept as they are.
        $requested = collect($this->audiences)->map(fn (string $value) => Audience::from($value));
        $kept = $this->link ? $this->link->audiences()->reject(fn (Audience $a) => $user->managesAudience($a)) : collect();
        $audiences = $requested->filter(fn (Audience $a) => $user->managesAudience($a))->merge($kept)->unique();

        $link = $this->link ?? new Link;
        $oldIcon = $link->hasUploadedIcon() ? $link->icon : null;

        $link->fill([
            'title' => $validated['title'],
            'url' => $validated['url'],
            'background_colour' => strtoupper($validated['background_colour']),
            'is_active' => $validated['is_active'],
        ]);

        if ($this->iconUpload) {
            $link->icon = $this->iconUpload->store('icons', 'public');
        } elseif ($this->removeIcon) {
            $link->icon = null;
        }

        $link->save();
        $link->syncAudiences($audiences);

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
            'allAudiences' => Audience::cases(),
            'previewIcon' => $previewIcon,
            'swatches' => self::SWATCHES,
        ])->title($this->link ? 'Edit '.$this->link->title : 'New link');
    }

    private function iconUploadPreviewable(): bool
    {
        return in_array($this->iconUpload->getMimeType(), ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true);
    }
}

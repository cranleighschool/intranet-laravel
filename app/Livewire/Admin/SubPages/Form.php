<?php

namespace App\Livewire\Admin\SubPages;

use App\Enums\School;
use App\Models\SubPage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::admin')]
class Form extends Component
{
    public const string BOTH = 'both';

    public ?SubPage $subPage = null;

    public string $title = '';

    public string $slug = '';

    /** School value, or 'both' */
    public string $school = self::BOTH;

    public bool $is_active = true;

    /** Whether the slug was typed in, rather than made from the title */
    public bool $slugEdited = false;

    public function mount(?SubPage $subPage = null): void
    {
        if ($subPage?->exists) {
            $this->authorize('update', $subPage);

            $this->subPage = $subPage;
            $this->fill($subPage->only(['title', 'slug', 'is_active']));
            $this->school = $subPage->school->value ?? self::BOTH;
            $this->slugEdited = true;
        } else {
            $this->authorize('create', SubPage::class);
            $this->subPage = null;
            $this->school = (string) array_key_first($this->schoolOptions());
        }
    }

    public function updatedTitle(): void
    {
        if (! $this->slugEdited) {
            $this->slug = Str::slug($this->title);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugEdited = true;
        $this->slug = Str::slug($this->slug);
    }

    /**
     * Schools this admin can give a sub-page: only ones they manage, and "both" only if they manage both.
     * An existing sub-page keeps its school if the admin can't change it.
     *
     * @return array<string, string> school value (or 'both') => label
     */
    private function schoolOptions(): array
    {
        $user = auth()->user();
        $options = [];

        foreach (School::all() as $school) {
            if ($user->managesSchool($school)) {
                $options[$school->value] = $school->label();
            }
        }

        if (count($options) === count(School::all())) {
            $options[self::BOTH] = 'Both schools';
        }

        $current = $this->subPage ? ($this->subPage->school->value ?? self::BOTH) : null;

        if ($current && ! array_key_exists($current, $options)) {
            $options[$current] = $this->subPage->schoolLabel();
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:60'],
            'slug' => [
                'required', 'string', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::notIn(SubPage::RESERVED_SLUGS),
                Rule::unique(SubPage::class, 'slug')->ignore($this->subPage),
            ],
            'school' => ['required', 'string', Rule::in(array_keys($this->schoolOptions()))],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'slug.regex' => 'Use lower-case letters, numbers and single hyphens only.',
            'slug.not_in' => 'That address is used by the intranet itself. Choose another.',
            'slug.unique' => 'Another sub-page already uses that address.',
        ];
    }

    public function save(): void
    {
        $this->subPage
            ? $this->authorize('update', $this->subPage)
            : $this->authorize('create', SubPage::class);

        $validated = $this->validate();
        $isNew = ! $this->subPage;

        $subPage = $this->subPage ?? new SubPage;
        $subPage->fill([
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'school' => School::tryFrom($validated['school']),
            'is_active' => $validated['is_active'],
        ])->save();

        session()->flash('status', 'Saved '.$subPage->title.'.'.($isNew ? ' Now add some links to it.' : ''));

        $isNew
            ? $this->redirectRoute('admin.sub-pages.order', $subPage, navigate: true)
            : $this->redirectRoute('admin.sub-pages.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.admin.sub-pages.form', [
            'schoolOptions' => $this->schoolOptions(),
        ])->title($this->subPage ? 'Edit '.$this->subPage->title : 'New sub-page');
    }
}

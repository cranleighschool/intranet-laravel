<?php

namespace App\Enums;

use App\Contracts\TilePage;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * The four intranet pages. A link is tagged with one or more audiences, and
 * appears on each of those pages.
 */
enum Audience: string implements TilePage
{
    case SeniorStaff = 'senior-staff';
    case SeniorPupils = 'senior-pupils';
    case PrepStaff = 'prep-staff';
    case PrepPupils = 'prep-pupils';

    public function label(): string
    {
        return match ($this) {
            self::SeniorStaff => 'Senior Staff',
            self::SeniorPupils => 'Senior Pupils',
            self::PrepStaff => 'Prep Staff',
            self::PrepPupils => 'Prep Pupils',
        };
    }

    public function key(): string
    {
        return $this->value;
    }

    public function schools(): array
    {
        return [$this->school()];
    }

    public function constrain(Builder $query): void
    {
        $query->where('audience', $this->value);
    }

    public function columns(): array
    {
        return ['audience' => $this->value, 'sub_page_id' => null];
    }

    public function school(): School
    {
        return match ($this) {
            self::SeniorStaff, self::SeniorPupils => School::Senior,
            self::PrepStaff, self::PrepPupils => School::Prep,
        };
    }

    /**
     * The second URL segment: "staff" or "pupils".
     */
    public function group(): string
    {
        return match ($this) {
            self::SeniorStaff, self::PrepStaff => 'staff',
            self::SeniorPupils, self::PrepPupils => 'pupils',
        };
    }

    /**
     * Route parameters for the public page, matching the old WordPress URLs (/senior/staff etc).
     *
     * @return array{school: string, group: string}
     */
    public function routeParameters(): array
    {
        return ['school' => $this->school()->value, 'group' => $this->group()];
    }

    public function url(): string
    {
        return route('audience', $this->routeParameters());
    }

    public static function fromPath(string $school, string $group): self
    {
        foreach (self::cases() as $audience) {
            if ($audience->school()->value === $school && $audience->group() === $group) {
                return $audience;
            }
        }

        throw new \ValueError("No audience for [{$school}/{$group}].");
    }

    /**
     * Photo used on the home page tile. A copy in public/images/audiences wins; otherwise the
     * image still hosted on the WordPress intranet is used (see intranet:import-wordpress-images).
     */
    public function imageUrl(): string
    {
        $local = 'images/audiences/'.$this->value.'.jpg';

        if (file_exists(public_path($local))) {
            return asset($local);
        }

        return 'https://intranet.cranleigh.org/wp-content/uploads/'.match ($this) {
            self::PrepPupils => '2025/07/CPS-Form-1-_-2-Copse-Play-5_185576-210x108.jpg',
            self::PrepStaff => '2025/07/CPS-VIncent-Lawrence-teaching-Geography-5_155278-210x108.jpg',
            self::SeniorPupils => '2025/07/Cranleigh-Head-Girl-_-Head-Boy_Lucy-Salusbury_Theo-Chinwala-5_189943-210x108.jpg',
            self::SeniorStaff => '2025/07/Cranleigh-Classroom-Photos-Lent-16_180061-210x108.jpg',
        };
    }

    /**
     * The order the home page shows the tiles in (as on the WordPress site).
     *
     * @return list<self>
     */
    public static function homeOrder(): array
    {
        return [self::PrepPupils, self::PrepStaff, self::SeniorPupils, self::SeniorStaff];
    }
}

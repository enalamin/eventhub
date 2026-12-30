<?php

namespace App\Models;

use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'industry', 'website'])]
class Organisation extends Model
{
    /** @use HasFactory<OrganisationFactory> */
    use HasFactory;

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Keep the slug in sync with the organisation name.
     */
    protected static function booted(): void
    {
        static::creating(function (Organisation $organisation) {
            $organisation->slug ??= static::uniqueSlugFor($organisation->name);
        });
    }

    /**
     * Everyone who belongs to the organisation (organisers and customers).
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function organisers(): HasMany
    {
        return $this->users()->where('role', 'organiser');
    }

    /**
     * @return HasMany<User, $this>
     */
    public function customers(): HasMany
    {
        return $this->users()->where('role', 'customer');
    }

    /**
     * Every event this organisation runs.
     *
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Build a collision free slug for the given name.
     */
    public static function uniqueSlugFor(string $name): string
    {
        $base = Str::slug($name) ?: 'organisation';
        $slug = $base;
        $suffix = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * Two letter monogram, e.g. "Brightwave Events" => "BE".
     */
    protected function initials(): Attribute
    {
        return Attribute::get(function () {
            $words = preg_split('/\s+/', trim((string) $this->name));

            if (count($words) === 1) {
                return Str::upper(Str::substr($words[0], 0, 2));
            }

            return Str::upper(Str::substr($words[0], 0, 1).Str::substr(end($words), 0, 1));
        });
    }

    /**
     * A deterministic palette index (0-5) derived from the name.
     */
    protected function colourIndex(): Attribute
    {
        return Attribute::get(fn () => crc32((string) $this->name) % 6);
    }
}

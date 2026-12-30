<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

trait HasDisplayPrice
{
    /**
     * Resolve the effective adult price from an availability entry,
     * preferring positive discount_adult_price over adult_price (and agent overrides when $isAgent is true).
     */
    protected static function resolveEntryEffectiveAdultPrice(array $entry, bool $isAgent = false): ?float
    {
        $keys = $isAgent
            ? ['agent_discount_adult_price', 'agent_adult_price']
            : ['discount_adult_price', 'adult_price'];

        foreach ($keys as $key) {
            $val = $entry[$key] ?? null;
            if ($val !== null && $val !== '' && is_numeric($val) && (float) $val > 0) {
                return (float) $val;
            }
        }

        return null;
    }

    /**
     * Scan availability entries (upcoming first, then any open entry) for a positive price.
     */
    protected function resolveAvailabilityDisplayPrice(bool $isAgent = false): ?float
    {
        $availability = is_array($this->availability ?? null) ? $this->availability : [];
        if (empty($availability)) {
            return null;
        }

        ksort($availability);
        $today = date('Y-m-d');

        foreach ($availability as $dateKey => $entry) {
            if (!is_string($dateKey) || $dateKey < $today || !is_array($entry)) {
                continue;
            }
            if (($entry['is_available'] ?? true) === false) {
                continue;
            }
            $effective = static::resolveEntryEffectiveAdultPrice($entry, $isAgent);
            if ($effective !== null) {
                return $effective;
            }
        }

        foreach ($availability as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            if (($entry['is_available'] ?? true) === false) {
                continue;
            }
            $effective = static::resolveEntryEffectiveAdultPrice($entry, $isAgent);
            if ($effective !== null) {
                return $effective;
            }
        }

        return null;
    }

    /**
     * Resolve the normal (customer) display price.
     */
    public function getNormalDisplayPriceAttribute(): float
    {
        return $this->resolveAvailabilityDisplayPrice(false) ?? (float) ($this->price ?? 0);
    }

    /**
     * Resolve the agent/partner display price when explicitly configured, or null if falling back to normal.
     */
    public function getAgentDisplayPriceAttribute(): ?float
    {
        $availAgent = $this->resolveAvailabilityDisplayPrice(true);
        if ($availAgent !== null) {
            return $availAgent;
        }

        if ($this->agent_price !== null && $this->agent_price !== '' && is_numeric($this->agent_price) && (float) $this->agent_price > 0) {
            return (float) $this->agent_price;
        }

        return null;
    }

    /**
     * Resolve the effective display price for a specific user (or guest when null).
     */
    public function getDisplayPriceFor(?Authenticatable $user = null): float
    {
        if (User::currentUserIsAgent($user)) {
            $agentDisplay = $this->getAgentDisplayPriceAttribute();
            if ($agentDisplay !== null) {
                return $agentDisplay;
            }
        }

        return $this->getNormalDisplayPriceAttribute();
    }

    /**
     * Resolve the display price for the currently authenticated visitor (agent vs normal/guest).
     */
    public function getDisplayPriceAttribute(): float
    {
        return $this->getDisplayPriceFor(auth()->user());
    }
}

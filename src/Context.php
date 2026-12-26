<?php

declare(strict_types=1);

namespace Origamy;

/**
 * Represents the analytics context object.
 * Extra fields are inlined into the JSON output (matching Go's MarshalJSON behaviour).
 */
class Context implements \JsonSerializable
{
    public ?AppInfo      $app        = null;
    public ?CampaignInfo $campaign   = null;
    public ?DeviceInfo   $device     = null;
    public ?LibraryInfo  $library    = null;
    public ?LocationInfo $location   = null;
    public ?NetworkInfo  $network    = null;
    public ?OSInfo       $os         = null;
    public ?PageInfo     $page       = null;
    public ?ReferrerInfo $referrer   = null;
    public ?ScreenInfo   $screen     = null;
    public string        $ip         = '';
    public bool          $direct     = false;
    public string        $locale     = '';
    public string        $groupId    = '';
    public string        $timezone   = '';
    public string        $userAgent  = '';
    public ?Traits       $traits     = null;

    /** Extra fields are inlined into the serialized context (no "extra" key in JSON). */
    public array $extra = [];

    public function jsonSerialize(): array
    {
        // Extra fields come first so struct fields override duplicates — same as Go.
        $m = $this->extra;

        if ($this->app !== null && $this->app->jsonSerialize() !== []) {
            $m['app'] = $this->app;
        }
        if ($this->campaign !== null && $this->campaign->jsonSerialize() !== []) {
            $m['campaign'] = $this->campaign;
        }
        if ($this->device !== null && $this->device->jsonSerialize() !== []) {
            $m['device'] = $this->device;
        }
        if ($this->library !== null && $this->library->jsonSerialize() !== []) {
            $m['library'] = $this->library;
        }
        if ($this->location !== null && $this->location->jsonSerialize() !== []) {
            $m['location'] = $this->location;
        }
        if ($this->network !== null && $this->network->jsonSerialize() !== []) {
            $m['network'] = $this->network;
        }
        if ($this->os !== null && $this->os->jsonSerialize() !== []) {
            $m['os'] = $this->os;
        }
        if ($this->page !== null && $this->page->jsonSerialize() !== []) {
            $m['page'] = $this->page;
        }
        if ($this->referrer !== null && $this->referrer->jsonSerialize() !== []) {
            $m['referrer'] = $this->referrer;
        }
        if ($this->screen !== null && $this->screen->jsonSerialize() !== []) {
            $m['screen'] = $this->screen;
        }
        if ($this->ip !== '') {
            $m['ip'] = $this->ip;
        }
        if ($this->direct) {
            $m['direct'] = $this->direct;
        }
        if ($this->locale !== '') {
            $m['locale'] = $this->locale;
        }
        if ($this->groupId !== '') {
            $m['groupId'] = $this->groupId;
        }
        if ($this->timezone !== '') {
            $m['timezone'] = $this->timezone;
        }
        if ($this->userAgent !== '') {
            $m['userAgent'] = $this->userAgent;
        }
        if ($this->traits !== null && count($this->traits) > 0) {
            $m['traits'] = $this->traits;
        }

        return $m;
    }

    /** Returns true if there is no meaningful content in this context. */
    public function isEmpty(): bool
    {
        return $this->jsonSerialize() === [];
    }
}

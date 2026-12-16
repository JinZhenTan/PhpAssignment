<?php

/*
 * Shared (all members): a model with an optional picture in public/uploads.
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

namespace App\Models\Concerns;

trait HasImage
{
    /** Public address of the picture, or null when there is none. */
    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('uploads/'.$this->image_path) : null;
    }
}

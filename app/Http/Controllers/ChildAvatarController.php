<?php

namespace App\Http\Controllers;

use App\Models\Child;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;

class ChildAvatarController extends Controller
{
    use AuthorizesRequests;

    public function show(Child $child)
    {
        $this->authorize('view', $child);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        abort_unless(
            $child->avatar_path
                && $disk->exists($child->avatar_path),
            404
        );

        return $disk->response(
            $child->avatar_path,
            null,
            ['Cache-Control' => 'private, no-store'],
            'inline'
        );
    }
}
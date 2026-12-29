<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Stores\StoreService;
use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StoreVerificationDocumentController extends Controller
{
    public function __invoke(Store $store): StreamedResponse
    {
        $verification = $store->verification()->orderByDesc('id')->firstOrFail();
        $disk = Storage::disk(StoreService::PRIVATE_DISK);

        if (! $disk->exists($verification->id_card_path)) {
            abort(404);
        }

        return $disk->response($verification->id_card_path);
    }
}

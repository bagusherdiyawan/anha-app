<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Support\Facades\Cache;

class PageController extends Controller
{
    public function __construct(private readonly ApiClient $api)
    {
    }

    /**
     * Tampilkan landing page utama.
     */
    public function landing()
    {
        $contact = Cache::remember('landing_contact_info', 600, function () {
            try {
                $payload = $this->api->get('/contact-info');

                return (array) data_get($payload, 'data', []);
            } catch (\Throwable $e) {
                return null;
            }
        }) ?? [];

        if ($contact === []) {
            Cache::forget('landing_contact_info');
        }

        $wa = preg_replace('/[^0-9]/', '', (string) ($contact['whatsapp_number'] ?? ''));
        $waUrl = $wa !== ''
            ? 'https://wa.me/'.$wa.'?text='.rawurlencode((string) ($contact['whatsapp_template'] ?? ''))
            : '#';

        return view('landing', [
            'contact' => $contact,
            'waUrl' => $waUrl,
            'playStoreUrl' => config('anha.play_store_url'),
        ]);
    }

    /**
     * Tampilkan halaman privacy policy.
     */
    public function privacyPolicy()
    {
        return view('privacy');
    }
}

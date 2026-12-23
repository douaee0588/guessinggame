<?php
declare(strict_types=1);

namespace App\Http\Controllers;

/** Pages légales : elles n'utilisent pas la base et restent lisibles même si elle est en panne. */
class LegalController extends Controller
{
    private function legal(string $page)
    {
        response_header("Content-Security-Policy: default-src 'self'; script-src 'none'; style-src 'self'; img-src 'self' data:; frame-ancestors 'none'");
        return view('legal.' . $page);
    }

    public function terms() { return $this->legal('terms'); }

    public function privacy() { return $this->legal('privacy'); }

    public function cookies() { return $this->legal('cookies'); }

    public function notice() { return $this->legal('notice'); }
}

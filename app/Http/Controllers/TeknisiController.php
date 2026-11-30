<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Dashboard teknisi dan menu kerjanya. Untuk sekarang hanya kerangka menu: halaman Profil, Site, dan
 * Laporan masih berupa placeholder "Segera hadir" sampai fungsinya dibuat. Menu Printer memakai
 * halaman printers.* yang sudah ada.
 */
class TeknisiController extends Controller
{
    public function dashboard(): View
    {
        return view('teknisi.dashboard');
    }

    public function profile(): View
    {
        return $this->comingSoon('PROFIL', 'Profil', 'user', 'Data diri dan akun Anda akan tampil di halaman ini.');
    }

    public function sites(): View
    {
        return $this->comingSoon('SITE', 'Site', 'site', 'Daftar site yang Anda layani akan tampil di halaman ini.');
    }

    public function reports(): View
    {
        return $this->comingSoon('LAPORAN', 'Laporan', 'report', 'Aduan dan laporan dari teknisi akan diterima di halaman ini.');
    }

    private function comingSoon(string $eyebrow, string $heading, string $icon, string $description): View
    {
        return view('teknisi.coming-soon', compact('eyebrow', 'heading', 'icon', 'description'));
    }
}
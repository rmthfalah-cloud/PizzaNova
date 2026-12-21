<?php
/**
 * Ilustrasi SVG buatan sendiri untuk menghias halaman.
 *
 * Sengaja digambar langsung sebagai SVG di dalam berkas ini, bukan memuat
 * gambar dari internet. Alasannya dua: aplikasinya dijalankan di localhost
 * sehingga tidak boleh bergantung pada koneksi saat presentasi, dan gambarnya
 * jadi milik sendiri tanpa persoalan hak cipta.
 *
 * Bila kelompok ingin memakai foto sungguhan, taruh berkasnya di
 * assets/img/ lalu ganti pemanggilan fungsi di bawah dengan tag <img>.
 */

/** Pizza utuh tampak atas. */
function svg_pizza(int $u = 120): string
{
    return <<<SVG
<svg width="{$u}" height="{$u}" viewBox="0 0 120 120" aria-hidden="true" focusable="false">
  <circle cx="60" cy="60" r="56" fill="#E8B75C"/>
  <circle cx="60" cy="60" r="47" fill="#E2683A"/>
  <circle cx="60" cy="60" r="43" fill="#F0D9A8"/>
  <path d="M60 17a43 43 0 0 1 37 21l-37 22z" fill="#F6E4BE"/>
  <path d="M97 38a43 43 0 0 1 0 44L60 60z" fill="#EFD7A3"/>
  <path d="M97 82a43 43 0 0 1-37 21V60z" fill="#F6E4BE"/>
  <path d="M60 103a43 43 0 0 1-37-21l37-22z" fill="#EFD7A3"/>
  <path d="M23 82a43 43 0 0 1 0-44l37 22z" fill="#F6E4BE"/>
  <path d="M23 38a43 43 0 0 1 37-21v43z" fill="#EFD7A3"/>
  <g fill="#C1442A">
    <circle cx="45" cy="42" r="6.5"/><circle cx="78" cy="52" r="6"/>
    <circle cx="52" cy="78" r="6.5"/><circle cx="82" cy="82" r="5.5"/>
    <circle cx="36" cy="64" r="5"/>
  </g>
  <g fill="#1B6B45">
    <ellipse cx="66" cy="36" rx="7" ry="4.5" transform="rotate(-22 66 36)"/>
    <ellipse cx="34" cy="86" rx="6.5" ry="4" transform="rotate(16 34 86)"/>
    <ellipse cx="92" cy="66" rx="6" ry="4" transform="rotate(-40 92 66)"/>
  </g>
  <g fill="#FFFDF6" opacity=".9">
    <circle cx="60" cy="58" r="5"/><circle cx="70" cy="72" r="4"/><circle cx="44" cy="58" r="3.5"/>
  </g>
</svg>
SVG;
}

/** Potongan pizza. */
function svg_slice(int $u = 48): string
{
    return <<<SVG
<svg width="{$u}" height="{$u}" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
  <path d="M24 4 44 40a2 2 0 0 1-2 3H6a2 2 0 0 1-2-3z" fill="#E8B75C"/>
  <path d="M24 10 40 40H8z" fill="#F0D9A8"/>
  <circle cx="20" cy="28" r="3.4" fill="#C1442A"/>
  <circle cx="30" cy="34" r="3" fill="#C1442A"/>
  <circle cx="24" cy="19" r="2.4" fill="#C1442A"/>
  <ellipse cx="15" cy="35" rx="3.4" ry="2.2" fill="#1B6B45" transform="rotate(14 15 35)"/>
  <ellipse cx="31" cy="24" rx="3" ry="2" fill="#1B6B45" transform="rotate(-25 31 24)"/>
</svg>
SVG;
}

/** Gelas minuman. */
function svg_minuman(int $u = 48): string
{
    return <<<SVG
<svg width="{$u}" height="{$u}" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
  <path d="M13 14h22l-3 27a3 3 0 0 1-3 3H19a3 3 0 0 1-3-3z" fill="#E2683A"/>
  <path d="M15 21h18l-2 19a2 2 0 0 1-2 2H19a2 2 0 0 1-2-2z" fill="#F3C98A"/>
  <rect x="11" y="10" width="26" height="6" rx="3" fill="#C1442A"/>
  <rect x="26" y="2" width="4" height="11" rx="2" fill="#1B6B45" transform="rotate(14 28 7)"/>
  <circle cx="21" cy="29" r="2" fill="#FFFDF6" opacity=".75"/>
  <circle cx="27" cy="35" r="1.6" fill="#FFFDF6" opacity=".75"/>
</svg>
SVG;
}

/** Kotak paket. */
function svg_paket(int $u = 48): string
{
    return <<<SVG
<svg width="{$u}" height="{$u}" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
  <rect x="5" y="16" width="38" height="26" rx="3" fill="#E8B75C"/>
  <rect x="5" y="16" width="38" height="8" rx="2" fill="#C1442A"/>
  <path d="M8 16 24 6l16 10z" fill="#E2683A"/>
  <rect x="21" y="24" width="6" height="18" fill="#FBF7F0" opacity=".65"/>
  <circle cx="14" cy="33" r="2.6" fill="#1B6B45"/>
  <circle cx="34" cy="33" r="2.6" fill="#1B6B45"/>
</svg>
SVG;
}

/** Memilih ikon sesuai kategori menu. */
function svg_kategori(string $kategori, int $u = 48): string
{
    return match ($kategori) {
        'Minuman' => svg_minuman($u),
        'Paket'   => svg_paket($u),
        default   => svg_slice($u),
    };
}

/** Pita kotak-kotak merah putih, mengikuti tema deck presentasi kelompok. */
function pita_kotak(string $warna = 'merah'): string
{
    return '<div class="pita pita-' . $warna . '"></div>';
}

@props(['ok'])
@if ($ok)
    <span class="badge-green" title="Data telah dicocokkan dengan referensi">✓ terverifikasi</span>
@else
    <span class="badge-amber" title="Data belum diverifikasi; jangan dijadikan acuan utama">! belum diverifikasi</span>
@endif

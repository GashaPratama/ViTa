@php
    $defaultSeoTitle = 'VITA · Virtual Intelligent Assistant';
    $defaultSeoDescription = 'VITA adalah platform agen AI untuk optimalisasi fokus, penjadwalan harian, Burnout Shield, dan pemantauan kesehatan kerja tim secara seimbang.';
    $seoTitle = trim((string) ($seoTitle ?? $defaultSeoTitle));
    $seoDescription = trim((string) ($seoDescription ?? $defaultSeoDescription));
    $seoImage = $seoImage ?? asset('icons/icon-512x512.png');
@endphp
    <meta name="description" content="{{ $seoDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="VITA">
    <meta property="og:locale" content="id_ID">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">

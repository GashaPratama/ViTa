@extends('layouts.app')

@section('title', 'ViBOT')
@section('meta_description', 'Ngobrol dengan ViBOT, asisten AI VITA untuk menyusun jadwal kerja, olahraga, analisis foto jadwal, dan menjaga keseimbangan energi harian.')

@section('content')
    <style>
        .vibot-shell { display: grid; grid-template-columns: 300px minmax(0, 1fr); height: calc(100dvh - 6rem); min-height: 0; overflow: hidden; border: 1px solid #e2e8f0; border-radius: 1.25rem; background: white; box-shadow: 0 16px 42px rgba(30, 41, 59, .06); }
        .vibot-history { display: flex; min-width: 0; min-height: 0; height: 100%; flex-direction: column; border-right: 1px solid rgba(231, 229, 228, 0.95); color: #292524; background: rgba(250, 250, 249, 0.92); }
        .vibot-history-inner { display: flex; height: 100%; flex-direction: column; padding: 1.1rem; }
        .vibot-history-brand { display: flex; align-items: center; gap: .7rem; margin-bottom: 1.15rem; padding: .15rem .35rem; color: #1C1917; font-weight: 800; letter-spacing: -.02em; }
        .vibot-history-brand-icon { display: grid; width: 2rem; height: 2rem; place-items: center; border-radius: .65rem; color: #E42313; background: #FEF2F2; border: 1px solid #FECACA; box-shadow: none; }
        .vibot-new-chat { display: inline-flex; align-items: center; min-height: 2.75rem; border: 1px solid #111315 !important; border-radius: .75rem !important; background: #111315 !important; color: #fff !important; box-shadow: 0 1px 2px rgba(17, 19, 21, .14); font-size: .86rem; font-weight: 600; text-align: left; transition: background-color .16s ease, border-color .16s ease, transform .16s ease; }
        .vibot-new-chat:hover { border-color: #27272A !important; background: #27272A !important; color: #fff !important; transform: translateY(-1px); }
        .vibot-history-list { min-height: 0; overflow-y: auto; scrollbar-width: none; -ms-overflow-style: none; }
        .vibot-history-list::-webkit-scrollbar { width: 0; height: 0; display: none; }
        .vibot-history-heading { font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace; color: #A8A29E; font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; }
        .vibot-history-item { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem; margin-bottom: .35rem; padding: .15rem; border: 1px solid transparent; border-radius: .75rem; transition: background-color .16s ease, border-color .16s ease; }
        .vibot-history-item:hover { background: rgba(245, 245, 244, 0.85); }
        .vibot-history-item.is-active { background: #ffffff; border-color: rgba(231, 229, 228, 0.95); border-left: 3px solid #DC2626; box-shadow: 0 1px 2px rgba(28, 25, 23, .05); }
        .vibot-history-link { min-width: 0; flex: 1; padding: .6rem .7rem; overflow: hidden; color: #44403C; border-radius: .6rem; text-decoration: none; font-size: .82rem; font-weight: 500; }
        .vibot-history-link:hover { color: #1C1917; }
        .vibot-history-item.is-active .vibot-history-link { color: #1C1917; font-weight: 600; }
        .vibot-history-title { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .vibot-history-preview { display: -webkit-box; margin-top: .2rem; overflow: hidden; color: #A8A29E; font-size: .72rem; font-weight: 400; line-height: 1.35; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
        .vibot-history-item.is-active .vibot-history-preview { color: #78716C; }
        .vibot-history-actions { width: 1.9rem; height: 1.9rem; padding: 0; border: 0; border-radius: .55rem; color: #A8A29E; background: transparent; transition: color .15s ease, background-color .15s ease; }
        .vibot-history-actions:hover, .vibot-history-actions.show { color: #44403C; background: rgba(28, 25, 23, .06); }
        .vibot-conversation-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .4rem; width: 100%; padding: .35rem .4rem .55rem; }
        .vibot-conversation-action { display: flex; min-width: 0; align-items: center; gap: .45rem; justify-content: center; padding: .48rem .4rem; border: 1px solid #E7E5E4; border-radius: .6rem; color: #44403C; background: #ffffff; font-size: .72rem; font-weight: 600; white-space: nowrap; transition: background-color .15s ease, border-color .15s ease, color .15s ease; }
        .vibot-conversation-action:hover { border-color: #D6D3D1; background: #F5F5F4; color: #1C1917; }
        .vibot-conversation-action.is-danger { color: #B91C1C; border-color: #FECACA; background: #FEF2F2; }
        .vibot-conversation-action.is-danger:hover { border-color: #FCA5A5; background: #FEE2E2; color: #991B1B; }
        .vibot-history .text-secondary { color: #78716C !important; }
        .vibot-main { position: relative; display: flex; min-width: 0; min-height: 0; height: 100%; flex-direction: column; background: #fff; }
        .vibot-drop-overlay { position: absolute; inset: .75rem; z-index: 30; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .5rem; border: 2px dashed #e42313; border-radius: 1rem; background: rgba(255, 245, 244, .94); color: #991b1b; backdrop-filter: blur(4px); pointer-events: none; text-align: center; padding: 1.5rem; }
        .vibot-drop-overlay[hidden] { display: none !important; }
        .vibot-attachment-previews { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: .65rem; }
        .vibot-attachment-previews[hidden] { display: none !important; }
        .vibot-preview-item { position: relative; display: inline-flex; align-items: center; gap: .5rem; padding: .35rem .55rem; border: 1px solid #e2e8f0; border-radius: .75rem; background: #f8fafc; max-width: 220px; font-size: .78rem; color: #334155; }
        .vibot-preview-thumb { width: 38px; height: 38px; border-radius: .5rem; object-fit: cover; flex-shrink: 0; }
        .vibot-preview-remove { border: 0; background: #e2e8f0; color: #475569; width: 20px; height: 20px; border-radius: 50%; display: grid; place-items: center; font-size: .75rem; line-height: 1; flex-shrink: 0; }
        .vibot-preview-remove:hover { background: #e42313; color: #fff; }
        .vibot-msg-attachments { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .5rem; }
        .vibot-msg-img { max-width: 220px; max-height: 180px; border-radius: .75rem; border: 1px solid #e2e8f0; object-fit: cover; }
        .vibot-msg-doc { display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .65rem; border-radius: .65rem; border: 1px solid #e2e8f0; background: #fff; color: #334155; font-size: .78rem; text-decoration: none; }
        .vibot-msg-doc:hover { border-color: #e42313; color: #e42313; }
        .vibot-header { display: flex; flex-shrink: 0; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.25rem; border-bottom: 1px solid #edf1f5; }
        .vibot-brand { display: flex; align-items: center; gap: .7rem; }
        .vibot-brand-icon, .vibot-avatar { display: grid; place-items: center; flex-shrink: 0; color: white; background: linear-gradient(145deg, #e42313, #b91c1c); }
        .vibot-brand-icon { width: 2.5rem; height: 2.5rem; border-radius: .85rem; }
        .vibot-avatar { width: 2rem; height: 2rem; border-radius: .7rem; font-size: .82rem; }
        .vibot-messages { flex: 1 1 auto; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: clamp(1rem, 3vw, 2rem); scroll-behavior: smooth; background: linear-gradient(180deg, #fff 0%, #fbfcfe 100%); scrollbar-width: none; -ms-overflow-style: none; }
        .vibot-messages::-webkit-scrollbar { width: 0; height: 0; display: none; }
        .vibot-empty { width: min(760px, 100%); margin: 6vh auto 0; text-align: center; }
        .vibot-empty .vibot-avatar { width: 3.5rem; height: 3.5rem; margin: 0 auto 1rem; border-radius: 1.1rem; font-size: 1.35rem; }
        .vibot-suggestions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; margin-top: 2rem; text-align: left; }
        .vibot-suggestion { min-height: 5.5rem; padding: .95rem; border: 1px solid #e2e8f0; border-radius: 1rem; background: white; color: #334155; text-align: left; font-size: .82rem; transition: transform .16s ease, border-color .16s ease, box-shadow .16s ease; }
        .vibot-suggestion:hover { border-color: #f2a49d; box-shadow: 0 8px 20px rgba(228, 35, 19, .07); transform: translateY(-2px); }
        .vibot-message { display: flex; gap: .7rem; max-width: 88%; margin-bottom: 1.25rem; }
        .vibot-message.user { margin-left: auto; flex-direction: row-reverse; }
        .vibot-message-content { min-width: 0; padding: .85rem 1rem; border: 1px solid #e8edf3; border-radius: 1rem; background: white; color: #334155; box-shadow: 0 4px 14px rgba(30, 41, 59, .035); font-size: .9rem; line-height: 1.65; overflow-wrap: anywhere; }
        .vibot-message.user .vibot-message-content { border-color: #f7d4cf; border-radius: 1rem 1rem .3rem 1rem; background: #fff0ee; color: #7f1d1d; }
        .vibot-message-content h3, .vibot-message-content h4 { margin: .3rem 0 .55rem; color: #0f172a; font-size: 1rem; font-weight: 800; }
        .vibot-message-content p { margin: 0 0 .65rem; }
        .vibot-message-content p:last-child { margin-bottom: 0; }
        .vibot-message-content ul, .vibot-message-content ol { margin: .35rem 0 .65rem; padding-left: 1.35rem; }
        .vibot-message-content code { padding: .1rem .3rem; border-radius: .3rem; background: #f1f5f9; color: #be123c; }
        .vibot-user-avatar { width: 2rem; height: 2rem; display: grid; place-items: center; flex-shrink: 0; border-radius: .7rem; background: #e2e8f0; color: #475569; font-weight: 800; }
        .vibot-action-card { margin-top: .65rem; padding: .7rem .8rem; border: 1px solid #fecaca; border-radius: .8rem; background: #fff7f6; color: #7f1d1d; font-size: .75rem; }
        .vibot-composer { flex-shrink: 0; padding: .9rem 1.25rem 1.1rem; border-top: 1px solid #edf1f5; background: white; }
        .vibot-input-wrap { display: flex; align-items: center; gap: .6rem; padding: .5rem .55rem; border: 1px solid #dfe5ed; border-radius: 1.1rem; background: #fff; box-shadow: 0 7px 20px rgba(30, 41, 59, .05); }
        .vibot-input-wrap:focus-within { border-color: #f09a92; box-shadow: 0 0 0 .2rem #e4231312; }
        .vibot-input { max-height: 11rem; min-height: 2.55rem; padding: .5rem .25rem; flex: 1; resize: none; border: 0; outline: 0; background: transparent; color: #1e293b; line-height: 1.5; }
        .vibot-input-control { width: 2.55rem; height: 2.55rem; flex-shrink: 0; display: grid; place-items: center; border: 0; border-radius: .8rem; }
        .vibot-attach { color: #64748b; background: #f1f5f9; position: relative; }
        .vibot-attach:hover { color: #e42313; background: #fef2f2; }
        .vibot-pro-tag { position: absolute; top: -5px; right: -6px; padding: 1px 4px; border-radius: 5px; background: #111315; color: #FFFFFF; font-family: 'IBM Plex Mono', monospace; font-size: 8.5px; font-weight: 700; letter-spacing: 0.04em; line-height: 1.2; pointer-events: none; }
        .vibot-mic { color: #64748b; background: #f1f5f9; }
        .vibot-mic.is-listening { color: white; background: #e42313; animation: vibot-pulse 1.2s infinite; }
        .vibot-send { color: white; background: #e42313; }
        .vibot-send:disabled { opacity: .6; }
        .vibot-rename-dialog .modal-content { overflow: hidden; border: 0; border-radius: 1.15rem; box-shadow: 0 24px 70px rgba(15, 23, 42, .24); }
        .vibot-rename-dialog .modal-header { border-top: 4px solid #e42313; border-bottom: 1px solid #f1f5f9; }
        .vibot-rename-dialog .form-control { min-height: 3rem; border-radius: .8rem; }
        .vibot-rename-dialog .form-control:focus { border-color: #f09a92; box-shadow: 0 0 0 .2rem #e4231318; }
        @keyframes vibot-pulse { 50% { box-shadow: 0 0 0 6px #e4231320; } }
        @keyframes vibot-shimmer { 0% { background-position: 200% center; } 100% { background-position: -200% center; } }
        @keyframes vibot-spark { 0%, 100% { transform: scale(1) rotate(0deg); } 50% { transform: scale(1.18) rotate(12deg); } }
        .vibot-avatar.is-thinking { animation: vibot-pulse 1.3s ease-in-out infinite; }
        .vibot-avatar.is-thinking i { animation: vibot-spark 1.6s ease-in-out infinite; }
        .vibot-thinking-pill { display: inline-flex; align-items: center; gap: .6rem; padding: .7rem 1rem; border: 1px solid #fee2e2; border-radius: 1rem 1rem 1rem .3rem; background: linear-gradient(135deg, #fff 0%, #fff7f6 100%); box-shadow: 0 4px 14px rgba(228, 35, 19, .06); }
        .vibot-thinking-text { font-size: .86rem; font-weight: 600; background: linear-gradient(90deg, #475569 0%, #e42313 50%, #475569 100%); background-size: 200% auto; -webkit-background-clip: text; background-clip: text; color: transparent; animation: vibot-shimmer 2.2s linear infinite; }
        .vibot-typing { display: inline-flex; gap: .25rem; align-items: center; }
        .vibot-typing span { width: .35rem; height: .35rem; border-radius: 50%; background: #e42313; opacity: .85; animation: vibot-dot .75s infinite alternate; }
        .vibot-typing span:nth-child(2) { animation-delay: .18s; }
        .vibot-typing span:nth-child(3) { animation-delay: .36s; }
        @keyframes vibot-dot { to { opacity: .2; transform: translateY(-3px); } }
        @media (max-width: 991.98px) {
            .vibot-shell { position: relative; display: block; height: calc(100dvh - 6.5rem); }
            .vibot-history { position: absolute; inset: 0; z-index: 10; width: min(340px, 100%); height: 100%; border-right: 0; box-shadow: 14px 0 34px rgba(15, 23, 42, .25); }
            .vibot-history-inner { max-height: none; }
            .vibot-message { max-width: 94%; }
        }
        @media (max-width: 575.98px) {
            .vibot-shell { border-radius: .9rem; }
            .vibot-messages { padding: 1rem .75rem; }
            .vibot-suggestions { grid-template-columns: 1fr; }
            .vibot-composer, .vibot-header { padding-inline: .8rem; }
        }
    </style>

    <div class="vibot-shell" id="vibot-app"
        data-conversation-id="{{ $activeConversation?->id }}"
        data-index-url="{{ route('vibot.index') }}"
        data-user-initial="{{ mb_substr(auth()->user()->name, 0, 1) }}">
        <aside class="vibot-history collapse d-lg-flex" id="vibotHistory">
            <div class="vibot-history-inner w-100">
                <div class="vibot-history-brand"><span class="vibot-history-brand-icon" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 10v4"/><path d="M6 6v12"/><path d="M10 3v18"/><path d="M14 8v8"/><path d="M18 5v14"/><path d="M22 10v4"/></svg></span><span class="flex-grow-1">ViBOT</span><button class="btn btn-sm btn-light border d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#vibotHistory" aria-label="Tutup riwayat"><i class="bi bi-x-lg"></i></button></div>
                <a class="vita-nav-link vibot-new-chat btn w-100 mb-4" href="{{ route('vibot.index', ['new' => 1]) }}"><i class="bi bi-pencil-square me-2"></i>Obrolan Baru</a>
                <div class="vibot-history-heading px-2 mb-2">Riwayat percakapan</div>
                <div class="vibot-history-list">
                    @forelse ($conversations as $conversation)
                        <div class="vibot-history-item {{ $activeConversation?->id === $conversation->id ? 'is-active' : '' }}" data-vibot-conversation="{{ $conversation->id }}">
                            <a class="vita-nav-link vibot-history-link" href="{{ route('vibot.index', ['conversation' => $conversation->id]) }}" title="{{ $conversation->title }}">
                                <span class="vibot-history-title">
                                    @if ($conversation->is_pinned)<i class="bi bi-pin-angle-fill me-1" aria-label="Disematkan"></i>@endif
                                    {{ $conversation->title }}
                                </span>
                                @if ($conversation->latestMessage)
                                    <span class="vibot-history-preview">{{ $conversation->latestMessage->content }}</span>
                                @endif
                            </a>
                            <button class="vibot-history-actions" type="button" data-vibot-actions-toggle aria-expanded="false" aria-label="Tindakan percakapan {{ $conversation->title }}"><i class="bi bi-three-dots-vertical"></i></button>
                            <div class="vibot-conversation-actions d-none" data-vibot-actions-panel>
                                <button class="vibot-conversation-action" type="button" data-vibot-share data-share-title="{{ $conversation->title }}" data-share-url="{{ route('vibot.index', ['conversation' => $conversation->id]) }}"><i class="bi bi-share"></i>Bagikan</button>
                                <form method="post" action="{{ route('vibot.pin', $conversation) }}" data-vibot-pin-form>
                                    @csrf
                                    @method('PATCH')
                                    <button class="vibot-conversation-action w-100" type="submit"><i class="bi {{ $conversation->is_pinned ? 'bi-pin-angle' : 'bi-pin-angle-fill' }}"></i>{{ $conversation->is_pinned ? 'Lepas pin' : 'Sematkan' }}</button>
                                </form>
                                <button class="vibot-conversation-action" type="button" data-vibot-rename data-rename-title="{{ $conversation->title }}" data-rename-url="{{ route('vibot.rename', $conversation) }}"><i class="bi bi-pencil"></i>Ganti nama</button>
                                <form method="post" action="{{ route('vibot.destroy', $conversation) }}" data-vibot-delete-form>
                                    @csrf
                                    @method('DELETE')
                                    <button class="vibot-conversation-action is-danger w-100" type="submit"><i class="bi bi-trash3"></i>Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="small text-secondary px-2 mb-0">Belum ada percakapan.</p>
                    @endforelse
                </div>
            </div>
        </aside>

        <section class="vibot-main" id="vibotMain">
            <div class="vibot-drop-overlay" id="vibotDropOverlay" hidden>
                <i class="bi bi-cloud-arrow-up fs-1 text-danger" aria-hidden="true"></i>
                <div class="fw-bold">Lepaskan file atau foto di sini</div>
                <div class="small text-secondary">Mendukung JPG, PNG, WEBP, PDF, TXT, CSV, ICS · Maks. 5 MB</div>
            </div>
            <header class="vibot-header">
                <div class="vibot-brand">
                    <span class="vibot-brand-icon"><i class="bi bi-stars"></i></span>
                    <div><h1 class="h6 fw-bold mb-0">ViBOT</h1><div class="small text-secondary">Asisten jadwal dan kesehatan VITA</div></div>
                </div>
                <button class="btn btn-light border d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#vibotHistory" aria-controls="vibotHistory" aria-expanded="false">
                    <i class="bi bi-clock-history"></i><span class="ms-1">Riwayat</span>
                </button>
            </header>

            <div class="vibot-messages" id="vibotMessages" aria-live="polite">
                @if ($activeConversation === null || $activeConversation->messages->isEmpty())
                    <div class="vibot-empty" data-vibot-empty>
                        <span class="vibot-avatar"><i class="bi bi-stars"></i></span>
                        <h2 class="h4 fw-bold">Halo, {{ auth()->user()->name }}!</h2>
                        <p class="text-secondary mb-0">ViBOT siap membantu menyeimbangkan pekerjaan, aktivitas, dan pemulihanmu.</p>
                        <div class="vibot-suggestions">
                            @foreach (['Susun blok fokus untuk deadline terdekat', 'Jadwalkan pemulihan fisik hari ini', 'Cek apakah ada jadwal bentrok', 'Bantu atur ulang jadwal hari ini'] as $suggestion)
                                <button class="vibot-suggestion" type="button" data-vibot-suggestion="{{ $suggestion }}">
                                    <i class="bi bi-sparkle text-primary me-2"></i>{{ $suggestion }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @else
                    @foreach ($activeConversation->messages as $message)
                        <article class="vibot-message {{ $message->role }}">
                            @if ($message->role === 'assistant')
                                <span class="vibot-avatar"><i class="bi bi-stars"></i></span>
                            @else
                                <span class="vibot-user-avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                            @endif
                            <div class="min-w-0">
                                @if ($message->content !== '')
                                    <div class="vibot-message-content" data-vibot-markdown>{{ $message->content }}</div>
                                @endif
                                @if (! empty($message->attachments))
                                    <div class="vibot-msg-attachments">
                                        @foreach ($message->attachments as $att)
                                            @if (! empty($att['is_image']) && ! empty($att['url']))
                                                <a href="{{ $att['url'] }}" target="_blank" rel="noopener noreferrer">
                                                    <img class="vibot-msg-img" src="{{ $att['url'] }}" alt="{{ $att['name'] ?? 'Lampiran gambar' }}">
                                                </a>
                                            @elseif (! empty($att['url']))
                                                <a class="vibot-msg-doc" href="{{ $att['url'] }}" target="_blank" rel="noopener noreferrer">
                                                    <i class="bi bi-file-earmark-text text-danger"></i>
                                                    <span class="text-truncate" style="max-width: 180px;">{{ $att['name'] ?? 'Dokumen' }}</span>
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                                @php($tools = $message->tool_action_summary['tools_called'] ?? [])
                                @if ($tools !== [])
                                    <div class="vibot-action-card">
                                        <div class="fw-bold mb-1"><i class="bi bi-lightning-charge-fill me-1"></i>{{ count($tools) }} aksi ViBOT dijalankan</div>
                                        @if (array_intersect($tools, ['draft_work_schedule', 'draft_gym_schedule', 'draft_leisure_schedule']))
                                            <a class="vita-nav-link btn btn-sm btn-outline-primary mt-1" href="{{ route('approvals.index') }}">Tinjau di Pusat Persetujuan</a>
                                        @elseif (array_intersect($tools, ['complete_active_schedule', 'reschedule_active_schedule', 'cancel_active_schedule']))
                                            <a class="vita-nav-link btn btn-sm btn-outline-primary mt-1" href="{{ route('dashboard') }}">Lihat jadwal aktif</a>
                                        @endif
                                    </div>
                                @endif
                                @if ($message->role === 'assistant')
                                    <div class="d-flex flex-wrap gap-3 mt-2 small text-muted">
                                        <button class="btn btn-link btn-sm p-0 text-muted text-decoration-none" type="button" data-vibot-listen><i class="bi bi-volume-up me-1"></i><span>Dengarkan</span></button>
                                        <button class="btn btn-link btn-sm p-0 text-muted text-decoration-none" type="button" data-vibot-copy><i class="bi bi-clipboard me-1"></i><span>Salin</span></button>
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                @endif
            </div>

            <footer class="vibot-composer">
                <form id="vibotForm" action="{{ route('vibot.send') }}">
                    @csrf
                    <input type="file" id="vibotFileInput" class="d-none" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.csv,.ics,image/jpeg,image/png,image/webp,application/pdf,text/plain,text/csv,text/calendar">
                    <div class="vibot-attachment-previews" id="vibotAttachmentPreviews" hidden></div>
                    @php($canUseVision = auth()->user()->canUseVisionUpload())
                    <div class="vibot-input-wrap">
                        <button class="vibot-input-control vibot-attach" id="vibotAttach" type="button" data-vision-locked="{{ $canUseVision ? 'false' : 'true' }}" aria-label="{{ $canUseVision ? 'Lampirkan file atau foto' : 'Analisis foto jadwal (Paket Pro & Ultra)' }}" title="{{ $canUseVision ? 'Lampirkan file atau foto (maks. 5 MB)' : 'Analisis foto jadwal tersedia di paket Pro & Ultra' }}">
                            <i class="bi bi-paperclip"></i>
                            @if (! $canUseVision)
                                <span class="vibot-pro-tag" aria-hidden="true">PRO</span>
                            @endif
                        </button>
                        <textarea class="vibot-input" id="vibotInput" name="message" rows="1" maxlength="8000" placeholder="Tanya ViBOT atau beri perintah jadwal..." aria-label="Pesan untuk ViBOT"></textarea>
                        <button class="vibot-input-control vibot-mic" id="vibotMic" type="button" aria-label="Dikte suara"><i class="bi bi-mic-fill"></i></button>
                        <button class="vibot-input-control vibot-send" id="vibotSend" type="submit" aria-label="Kirim pesan"><i class="bi bi-arrow-up"></i></button>
                    </div>
                </form>
            </footer>
        </section>
    </div>

    <div class="modal fade" id="vibotVisionUpgradeModal" tabindex="-1" aria-labelledby="vibotVisionUpgradeTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border: 1px solid rgba(214, 211, 209, 0.9); border-radius: 16px;">
                <div class="modal-header px-4 py-3" style="border-bottom: 1px solid #F5F5F4;">
                    <h2 class="modal-title fs-6 fw-bold mb-0" id="vibotVisionUpgradeTitle" style="color: #111315;">Analisis Foto Jadwal (Pro &amp; Ultra)</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="small mb-0" style="color: #57534E; line-height: 1.55;">Fitur analisis foto jadwal dan lampiran dokumen tersedia di paket <strong style="color: #111315;">Pro (5×)</strong> &amp; <strong style="color: #111315;">Ultra (10×)</strong>. Upgrade sekarang untuk mengaktifkannya.</p>
                </div>
                <div class="modal-footer px-4 py-3" style="border-top: 1px solid #F5F5F4;">
                    <button class="btn btn-sm btn-outline-secondary rounded-3" type="button" data-bs-dismiss="modal">Nanti saja</button>
                    <a class="btn btn-sm rounded-3 text-white fw-semibold" style="background: #E42313;" href="{{ route('plans.index') }}">Lihat Paket &amp; Kuota AI →</a>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade vibot-rename-dialog" id="vibotRenameModal" tabindex="-1" aria-labelledby="vibotRenameTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="vibotRenameForm">
                    <div class="modal-header px-4 py-3">
                        <div><div class="section-eyebrow">Riwayat percakapan</div><h2 class="modal-title h5 fw-bold mt-1 mb-0" id="vibotRenameTitle">Ganti nama percakapan</h2></div>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body px-4 py-4">
                        <label class="form-label fw-semibold" for="vibotRenameInput">Nama percakapan</label>
                        <input class="form-control" id="vibotRenameInput" type="text" maxlength="120" autocomplete="off" required>
                        <div class="small text-secondary mt-2">Gunakan nama singkat agar mudah ditemukan di riwayat.</div>
                    </div>
                    <div class="modal-footer px-4 py-3">
                        <button class="btn btn-light border" type="button" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" id="vibotRenameSave" type="submit"><i class="bi bi-check2 me-1"></i>Simpan nama</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script data-vita-page-script="vibot">
        (() => {
            const app = document.getElementById('vibot-app');
            if (!app) return;
            window.vibotPageEvents?.abort();
            const pageEvents = new AbortController();
            window.vibotPageEvents = pageEvents;

            const form = document.getElementById('vibotForm');
            const input = document.getElementById('vibotInput');
            const messages = document.getElementById('vibotMessages');
            const sendButton = document.getElementById('vibotSend');
            const micButton = document.getElementById('vibotMic');
            const renameModalElement = document.getElementById('vibotRenameModal');
            const renameForm = document.getElementById('vibotRenameForm');
            const renameInput = document.getElementById('vibotRenameInput');
            const renameSave = document.getElementById('vibotRenameSave');
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            let conversationId = app.dataset.conversationId || '';
            let sending = false;
            let renameUrl = '';
            let spokenMessage = null;
            let isReadingMessage = false;

            const escapeHtml = (value) => String(value)
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');

            function renderMarkdown(element) {
                const lines = String(element.textContent).replace(/\r/g, '').split('\n');
                const output = [];
                let listType = null;
                const closeList = () => {
                    if (listType) {
                        output.push(`</${listType}>`);
                        listType = null;
                    }
                };
                lines.forEach((line) => {
                    const trimmed = line.trim();
                    if (!trimmed) {
                        closeList();
                        return;
                    }
                    const unordered = trimmed.match(/^[-*]\s+(.+)/);
                    const ordered = trimmed.match(/^\d+\.\s+(.+)/);
                    const heading = trimmed.match(/^(#{1,3})\s+(.+)/);
                    if (heading) {
                        closeList();
                        output.push(`<h${heading[1].length + 2}>${formatInline(heading[2])}</h${heading[1].length + 2}>`);
                    } else if (unordered || ordered) {
                        const nextType = unordered ? 'ul' : 'ol';
                        if (listType !== nextType) {
                            closeList();
                            listType = nextType;
                            output.push(`<${listType}>`);
                        }
                        output.push(`<li>${formatInline((unordered || ordered)[1])}</li>`);
                    } else {
                        closeList();
                        output.push(`<p>${formatInline(trimmed)}</p>`);
                    }
                });
                closeList();
                element.innerHTML = output.join('');
            }

            function formatInline(value) {
                return escapeHtml(value)
                    .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                    .replace(/`([^`]+)`/g, '<code>$1</code>');
            }

            document.querySelectorAll('[data-vibot-markdown]').forEach(renderMarkdown);

            function addMessageActions(wrapper) {
                const actions = document.createElement('div');
                actions.className = 'd-flex flex-wrap gap-3 mt-2 small text-muted';
                actions.innerHTML = '<button class="btn btn-link btn-sm p-0 text-muted text-decoration-none" type="button" data-vibot-listen><i class="bi bi-volume-up me-1"></i><span>Dengarkan</span></button>'
                    + '<button class="btn btn-link btn-sm p-0 text-muted text-decoration-none" type="button" data-vibot-copy><i class="bi bi-clipboard me-1"></i><span>Salin</span></button>';
                wrapper.append(actions);
            }

            function clearSpokenMessage() {
                const hadSpeech = isReadingMessage;
                if (spokenMessage) spokenMessage.querySelector('[data-vibot-listen] span').textContent = 'Dengarkan';
                spokenMessage = null;
                isReadingMessage = false;
                if (hadSpeech) window.dispatchEvent(new Event('vita:external-speech-end'));
            }

            messages.addEventListener('click', async (event) => {
                const button = event.target.closest('[data-vibot-listen], [data-vibot-copy]');
                if (!button) return;
                const article = button.closest('.vibot-message');
                const text = article.querySelector('.vibot-message-content').innerText
                    .replace(/[*#_`~]/g, '')
                    .trim();
                if (!text) return;

                if (button.hasAttribute('data-vibot-copy')) {
                    try {
                        if (!navigator.clipboard?.writeText) throw new Error('Clipboard tidak tersedia.');
                        await navigator.clipboard.writeText(text);
                        const label = button.querySelector('span');
                        label.textContent = '✓ Tersalin';
                        window.clearTimeout(button.vibotCopyTimer);
                        button.vibotCopyTimer = window.setTimeout(() => { label.textContent = 'Salin'; }, 2000);
                    } catch (error) {
                        showVitaNotification('Pesan belum dapat disalin. Periksa izin clipboard browser.', true);
                    }
                    return;
                }

                const wasSpeaking = spokenMessage === article && isReadingMessage;
                window.stopVitaVoice();
                clearSpokenMessage();
                if (wasSpeaking) return;
                window.dispatchEvent(new Event('vita:external-speech-start'));
                spokenMessage = article;
                isReadingMessage = true;
                button.querySelector('span').textContent = 'Hentikan';
                window.speakVitaNatural(text, clearSpokenMessage);
            }, { signal: pageEvents.signal });

            window.addEventListener('vita:voice-stop', () => {
                if (isReadingMessage) clearSpokenMessage();
            }, { signal: pageEvents.signal });

            function resizeInput() {
                input.style.height = 'auto';
                input.style.height = Math.min(input.scrollHeight, 176) + 'px';
            }

            function scrollToEnd() {
                window.requestAnimationFrame(() => {
                    messages.scrollTop = messages.scrollHeight;
                });
            }

            function appendMessage(role, content, summary = {}, attachments = []) {
                messages.querySelector('[data-vibot-empty]')?.remove();
                const article = document.createElement('article');
                article.className = `vibot-message ${role}`;
                const avatar = document.createElement('span');
                avatar.className = role === 'assistant' ? 'vibot-avatar' : 'vibot-user-avatar';
                if (role === 'assistant') {
                    avatar.innerHTML = '<i class="bi bi-stars"></i>';
                } else {
                    avatar.textContent = app.dataset.userInitial;
                }
                const wrapper = document.createElement('div');
                wrapper.className = 'min-w-0';
                if (content) {
                    const body = document.createElement('div');
                    body.className = 'vibot-message-content';
                    body.textContent = content;
                    renderMarkdown(body);
                    wrapper.append(body);
                }
                if (Array.isArray(attachments) && attachments.length) {
                    const attWrap = document.createElement('div');
                    attWrap.className = 'vibot-msg-attachments';
                    attachments.forEach((att) => {
                        if (att.is_image && att.url) {
                            const link = document.createElement('a');
                            link.href = att.url;
                            link.target = '_blank';
                            link.rel = 'noopener noreferrer';
                            const img = document.createElement('img');
                            img.className = 'vibot-msg-img';
                            img.src = att.url;
                            img.alt = att.name || 'Lampiran gambar';
                            link.append(img);
                            attWrap.append(link);
                        } else {
                            const doc = document.createElement(att.url ? 'a' : 'span');
                            doc.className = 'vibot-msg-doc';
                            if (att.url) {
                                doc.href = att.url;
                                doc.target = '_blank';
                                doc.rel = 'noopener noreferrer';
                            }
                            doc.innerHTML = `<i class="bi bi-file-earmark-text text-danger"></i><span class="text-truncate" style="max-width: 180px;">${escapeHtml(att.name || 'Dokumen')}</span>`;
                            attWrap.append(doc);
                        }
                    });
                    wrapper.append(attWrap);
                }

                const tools = Array.isArray(summary.tools_called) ? summary.tools_called : [];
                if (role === 'assistant' && tools.length) {
                    const action = document.createElement('div');
                    action.className = 'vibot-action-card';
                    const hasDraft = tools.some((tool) => ['draft_work_schedule', 'draft_gym_schedule', 'draft_leisure_schedule'].includes(tool));
                    action.innerHTML = `<div class="fw-bold mb-1"><i class="bi bi-lightning-charge-fill me-1"></i>${tools.length} aksi ViBOT dijalankan</div>`;
                    const link = document.createElement('a');
                    link.className = 'vita-nav-link btn btn-sm btn-outline-primary mt-1';
                    link.href = hasDraft ? @json(route('approvals.index')) : @json(route('dashboard'));
                    link.textContent = hasDraft ? 'Tinjau di Pusat Persetujuan' : 'Lihat jadwal aktif';
                    action.append(link);
                    wrapper.append(action);
                }

                if (role === 'assistant') addMessageActions(wrapper);
                article.append(avatar, wrapper);
                messages.append(article);
                scrollToEnd();
                return article;
            }

            function typingMessage(hasAttachments = false) {
                const article = document.createElement('article');
                article.className = 'vibot-message assistant';
                article.dataset.typing = 'true';
                const label = hasAttachments ? 'ViBOT sedang menganalisis lampiran' : 'ViBOT sedang berpikir';
                article.innerHTML = `<span class="vibot-avatar is-thinking"><i class="bi bi-stars"></i></span><div class="vibot-thinking-pill"><span class="vibot-thinking-text">${label}</span><span class="vibot-typing" aria-hidden="true"><span></span><span></span><span></span></span></div>`;
                messages.append(article);
                scrollToEnd();
                return article;
            }

            function updateVibotHistory(detail) {
                const conversation = detail.conversation;
                if (!conversation?.id) return;
                const historyList = document.querySelector('.vibot-history-list');
                if (!historyList) return;
                historyList.querySelector(':scope > .small')?.remove();
                let item = historyList.querySelector(`[data-vibot-conversation="${conversation.id}"]`);

                if (!item) {
                    item = document.createElement('div');
                    item.className = 'vibot-history-item';
                    item.dataset.vibotConversation = conversation.id;
                    const link = document.createElement('a');
                    link.className = 'vita-nav-link vibot-history-link';
                    link.href = `${app.dataset.indexUrl}?conversation=${conversation.id}`;
                    const title = document.createElement('span');
                    title.className = 'vibot-history-title';
                    title.textContent = conversation.title;
                    const preview = document.createElement('span');
                    preview.className = 'vibot-history-preview';
                    link.append(title, preview);
                    item.append(link);
                }

                const preview = item.querySelector('.vibot-history-preview');
                if (preview) {
                    preview.textContent = detail.assistant_message?.content || detail.user_message?.content || '';
                }
                if (String(conversationId) === String(conversation.id)) item.classList.add('is-active');
                historyList.prepend(item);
            }

            window.addEventListener('vita:message-sent', async (event) => {
                const detail = event.detail;
                const incomingConversationId = String(detail?.conversation?.id || detail?.conversation_id || '');
                if (!incomingConversationId || !detail.user_message || !detail.assistant_message) return;
                updateVibotHistory(detail);
                const targetUrl = `${app.dataset.indexUrl}?conversation=${incomingConversationId}`;

                if (conversationId && conversationId !== incomingConversationId) {
                    return;
                }

                if (!conversationId) return;
                appendMessage('user', detail.user_message.content);
                appendMessage(
                    'assistant',
                    detail.assistant_message.content,
                    detail.assistant_message.tool_action_summary || {},
                );
                conversationId = incomingConversationId;
                app.dataset.conversationId = incomingConversationId;
                window.history.replaceState({ url: targetUrl }, '', targetUrl);
            }, { signal: pageEvents.signal });

            const vibotMain = document.getElementById('vibotMain');
            const dropOverlay = document.getElementById('vibotDropOverlay');
            const fileInput = document.getElementById('vibotFileInput');
            const attachButton = document.getElementById('vibotAttach');
            const previewContainer = document.getElementById('vibotAttachmentPreviews');
            const allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'txt', 'csv', 'ics'];
            const maxFileBytes = 5 * 1024 * 1024;
            let pendingFiles = [];
            let dragDepth = 0;

            function renderAttachmentPreviews() {
                previewContainer.innerHTML = '';
                previewContainer.hidden = pendingFiles.length === 0;
                pendingFiles.forEach((file, index) => {
                    const item = document.createElement('div');
                    item.className = 'vibot-preview-item';
                    if (file.type.startsWith('image/')) {
                        const img = document.createElement('img');
                        img.className = 'vibot-preview-thumb';
                        const objUrl = URL.createObjectURL(file);
                        img.src = objUrl;
                        img.alt = file.name;
                        img.onload = () => URL.revokeObjectURL(objUrl);
                        item.append(img);
                    } else {
                        const icon = document.createElement('i');
                        icon.className = 'bi bi-file-earmark-text text-danger fs-5 flex-shrink-0';
                        item.append(icon);
                    }
                    const nameSpan = document.createElement('span');
                    nameSpan.className = 'text-truncate flex-grow-1';
                    nameSpan.textContent = file.name;
                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'vibot-preview-remove';
                    removeBtn.setAttribute('aria-label', `Hapus ${file.name}`);
                    removeBtn.innerHTML = '&times;';
                    removeBtn.addEventListener('click', () => {
                        pendingFiles.splice(index, 1);
                        renderAttachmentPreviews();
                    });
                    item.append(nameSpan, removeBtn);
                    previewContainer.append(item);
                });
            }

            function addAttachments(fileList) {
                Array.from(fileList || []).forEach((file) => {
                    if (pendingFiles.length >= 5) {
                        showVitaNotification('Maksimal 5 lampiran per pesan.', true);
                        return;
                    }
                    const ext = (file.name.split('.').pop() || '').toLowerCase();
                    if (!allowedExts.includes(ext)) {
                        showVitaNotification(`Format ${file.name} tidak didukung. Gunakan JPG, PNG, WEBP, PDF, TXT, CSV, atau ICS.`, true);
                        return;
                    }
                    if (file.size > maxFileBytes) {
                        showVitaNotification(`Ukuran ${file.name} melebihi batas 5 MB.`, true);
                        return;
                    }
                    pendingFiles.push(file);
                });
                renderAttachmentPreviews();
            }

            const visionLocked = attachButton?.dataset.visionLocked === 'true';
            const visionModalEl = document.getElementById('vibotVisionUpgradeModal');
            function showVisionUpgradeModal() {
                if (visionModalEl && window.bootstrap?.Modal) {
                    window.bootstrap.Modal.getOrCreateInstance(visionModalEl).show();
                } else {
                    showVitaNotification('Fitur analisis foto jadwal tersedia di paket Pro & Ultra. Upgrade di halaman Paket & Kuota AI.', true);
                }
            }

            attachButton?.addEventListener('click', () => {
                if (visionLocked) {
                    showVisionUpgradeModal();
                    return;
                }
                fileInput?.click();
            }, { signal: pageEvents.signal });
            fileInput?.addEventListener('change', () => {
                if (visionLocked) {
                    fileInput.value = '';
                    showVisionUpgradeModal();
                    return;
                }
                addAttachments(fileInput.files);
                fileInput.value = '';
            }, { signal: pageEvents.signal });

            if (vibotMain && dropOverlay) {
                vibotMain.addEventListener('dragenter', (event) => {
                    if (!event.dataTransfer?.types?.includes('Files')) return;
                    event.preventDefault();
                    dragDepth++;
                    dropOverlay.hidden = false;
                }, { signal: pageEvents.signal });

                vibotMain.addEventListener('dragover', (event) => {
                    if (!event.dataTransfer?.types?.includes('Files')) return;
                    event.preventDefault();
                    event.dataTransfer.dropEffect = 'copy';
                }, { signal: pageEvents.signal });

                vibotMain.addEventListener('dragleave', (event) => {
                    if (!event.dataTransfer?.types?.includes('Files')) return;
                    event.preventDefault();
                    dragDepth = Math.max(0, dragDepth - 1);
                    if (dragDepth === 0) dropOverlay.hidden = true;
                }, { signal: pageEvents.signal });

                vibotMain.addEventListener('drop', (event) => {
                    event.preventDefault();
                    dragDepth = 0;
                    dropOverlay.hidden = true;
                    if (event.dataTransfer?.files?.length) {
                        addAttachments(event.dataTransfer.files);
                    }
                }, { signal: pageEvents.signal });
            }

            input.addEventListener('paste', (event) => {
                const items = Array.from(event.clipboardData?.items || []);
                const imageFiles = items
                    .filter((item) => item.kind === 'file' && item.type.startsWith('image/'))
                    .map((item) => item.getAsFile())
                    .filter(Boolean);
                if (imageFiles.length) {
                    addAttachments(imageFiles);
                }
            }, { signal: pageEvents.signal });

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const message = input.value.trim();
                if ((!message && pendingFiles.length === 0) || sending) return;
                const filesToSend = [...pendingFiles];
                const previewAtts = filesToSend.map((file) => ({
                    name: file.name,
                    is_image: file.type.startsWith('image/'),
                    url: file.type.startsWith('image/') ? URL.createObjectURL(file) : null,
                }));
                const isNewConversation = !conversationId;
                sending = true;
                sendButton.disabled = true;
                appendMessage('user', message, {}, previewAtts);
                input.value = '';
                pendingFiles = [];
                renderAttachmentPreviews();
                resizeInput();
                const typing = typingMessage(filesToSend.length > 0);

                try {
                    const formData = new FormData();
                    if (message) formData.append('message', message);
                    if (conversationId) formData.append('conversation_id', conversationId);
                    filesToSend.forEach((file) => formData.append('attachments[]', file));

                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: formData,
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        const validation = result.errors ? Object.values(result.errors).flat()[0] : null;
                        throw new Error(validation || result.message || 'ViBOT belum dapat menjawab.');
                    }
                    typing.remove();
                    conversationId = String(result.conversation_id);
                    app.dataset.conversationId = conversationId;
                    window.history.replaceState({}, '', `${app.dataset.indexUrl}?conversation=${conversationId}`);
                    appendMessage('assistant', result.message.content, result.message.tool_action_summary || {});
                    if (result.burnout_shield_prompt) {
                        window.showVitaBurnoutShield?.(result.burnout_shield_prompt);
                    }
                    if (isNewConversation || result.message.tool_action_summary?.refresh) {
                        refreshDynamicContainers().catch((error) => console.error('Ringkasan halaman belum diperbarui.', error));
                    }
                } catch (error) {
                    typing.remove();
                    appendMessage('assistant', error.message);
                } finally {
                    sending = false;
                    sendButton.disabled = false;
                    input.focus();
                }
            });

            input.addEventListener('input', resizeInput);
            input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' && !event.shiftKey) {
                    event.preventDefault();
                    form.requestSubmit();
                }
            });
            document.addEventListener('click', (event) => {
                const actionToggle = event.target.closest('[data-vibot-actions-toggle]');
                if (!actionToggle) return;
                const item = actionToggle.closest('[data-vibot-conversation]');
                const panel = item.querySelector('[data-vibot-actions-panel]');
                const willOpen = panel.classList.contains('d-none');
                document.querySelectorAll('[data-vibot-actions-panel]').forEach((otherPanel) => otherPanel.classList.add('d-none'));
                document.querySelectorAll('[data-vibot-actions-toggle]').forEach((otherToggle) => otherToggle.setAttribute('aria-expanded', 'false'));
                panel.classList.toggle('d-none', !willOpen);
                actionToggle.setAttribute('aria-expanded', String(willOpen));
            }, { signal: pageEvents.signal });

            document.addEventListener('click', (event) => {
                const suggestion = event.target.closest('[data-vibot-suggestion]');
                if (!suggestion) return;
                input.value = suggestion.dataset.vibotSuggestion;
                resizeInput();
                input.focus();
            }, { signal: pageEvents.signal });

            document.addEventListener('click', async (event) => {
                const shareButton = event.target.closest('[data-vibot-share]');
                if (!shareButton) return;
                const shareData = {
                    title: shareButton.dataset.shareTitle,
                    text: `Percakapan ViBOT: ${shareButton.dataset.shareTitle}`,
                    url: shareButton.dataset.shareUrl,
                };
                try {
                    if (navigator.share) {
                        await navigator.share(shareData);
                    } else {
                        if (navigator.clipboard?.writeText) {
                            await navigator.clipboard.writeText(shareData.url);
                        } else {
                            const temporary = document.createElement('textarea');
                            temporary.value = shareData.url;
                            temporary.style.position = 'fixed';
                            temporary.style.opacity = '0';
                            document.body.append(temporary);
                            temporary.select();
                            document.execCommand('copy');
                            temporary.remove();
                        }
                        showVitaNotification('Tautan percakapan disalin.');
                    }
                } catch (error) {
                    if (error.name !== 'AbortError') showVitaNotification('Tautan percakapan belum dapat dibagikan.', true);
                }
            }, { signal: pageEvents.signal });

            document.addEventListener('click', (event) => {
                const renameButton = event.target.closest('[data-vibot-rename]');
                if (!renameButton) return;
                renameUrl = renameButton.dataset.renameUrl;
                renameInput.value = renameButton.dataset.renameTitle;
                const modal = bootstrap.Modal.getOrCreateInstance(renameModalElement);
                modal.show();
                renameModalElement.addEventListener('shown.bs.modal', () => {
                    renameInput.focus();
                    renameInput.select();
                }, { once: true });
            }, { signal: pageEvents.signal });

            renameForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                const title = renameInput.value.trim();
                if (!title || !renameUrl) return;
                renameSave.disabled = true;
                try {
                    const response = await fetch(renameUrl, {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ title }),
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        const validation = result.errors ? Object.values(result.errors).flat()[0] : null;
                        throw new Error(validation || result.message || 'Nama percakapan belum dapat diubah.');
                    }
                    showVitaNotification(result.message);
                    bootstrap.Modal.getOrCreateInstance(renameModalElement).hide();
                    await refreshDynamicContainers();
                } catch (error) {
                    showVitaNotification(error.message, true);
                } finally {
                    renameSave.disabled = false;
                }
            });

            document.querySelectorAll('[data-vibot-pin-form]').forEach((pinForm) => {
                pinForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    try {
                        const response = await fetch(pinForm.action, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: new FormData(pinForm),
                        });
                        const result = await response.json();
                        if (!response.ok || !result.success) throw new Error(result.message || 'Status sematan belum dapat diubah.');
                        showVitaNotification(result.message);
                        await refreshDynamicContainers();
                    } catch (error) {
                        showVitaNotification(error.message, true);
                    }
                });
            });

            document.querySelectorAll('[data-vibot-delete-form]').forEach((deleteForm) => {
                deleteForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    if (!(await window.vitaConfirm({ title: 'Hapus Percakapan', message: 'Hapus riwayat percakapan ini?', confirmText: 'Ya, Hapus' }))) return;
                    try {
                        const response = await fetch(deleteForm.action, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: new FormData(deleteForm),
                        });
                        const result = await response.json();
                        if (!response.ok || !result.success) throw new Error(result.message || 'Riwayat belum dapat dihapus.');
                        const item = deleteForm.closest('[data-vibot-conversation]');
                        const isActive = item.classList.contains('is-active');
                        item.remove();
                        showVitaNotification(result.message);
                        if (isActive) await navigateToVitaPage(app.dataset.indexUrl);
                    } catch (error) {
                        showVitaNotification(error.message, true);
                    }
                });
            });

            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            let recognition = null;
            document.getElementById('burnoutShieldModal').addEventListener('show.bs.modal', () => {
                if (recognition) recognition.abort();
            }, { signal: pageEvents.signal });
            pageEvents.signal.addEventListener('abort', () => {
                if (recognition) recognition.abort();
                if (isReadingMessage) {
                    window.stopVitaVoice();
                    clearSpokenMessage();
                }
            }, { once: true });
            if (!SpeechRecognition) {
                micButton.disabled = true;
                micButton.title = 'Pengenalan suara tidak didukung browser ini.';
            } else {
                micButton.addEventListener('click', () => {
                    window.stopVitaVoice();
                    if (recognition) {
                        recognition.stop();
                        return;
                    }
                    recognition = new SpeechRecognition();
                    recognition.lang = 'id-ID';
                    recognition.interimResults = false;
                    recognition.onstart = () => {
                        micButton.classList.add('is-listening');
                        micButton.setAttribute('aria-label', 'Hentikan dikte');
                    };
                    recognition.onspeechstart = () => window.stopVitaVoice();
                    recognition.onresult = (event) => {
                        const transcript = Array.from(event.results)
                            .filter((result) => result.isFinal)
                            .map((result) => result[0]?.transcript || '')
                            .join(' ')
                            .trim();
                        if (transcript) {
                            input.value = `${input.value}${input.value ? ' ' : ''}${transcript}`;
                            resizeInput();
                            input.focus();
                        }
                    };
                    recognition.onerror = (event) => {
                        if (!['no-speech', 'aborted'].includes(event.error)) {
                            showVitaNotification('Dikte suara tidak tersedia. Periksa izin mikrofon.', true);
                        }
                    };
                    recognition.onend = () => {
                        recognition = null;
                        micButton.classList.remove('is-listening');
                        micButton.setAttribute('aria-label', 'Dikte suara');
                    };
                    recognition.start();
                });
            }

            resizeInput();
            scrollToEnd();
        })();
    </script>
@endpush

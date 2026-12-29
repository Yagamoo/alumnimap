<span data-status="{{ $status }}" @class(['inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold',
    'border border-emerald-200 bg-white text-emerald-700' => $status === 'terbuka', 'bg-slate-700 text-white' => $status !== 'terbuka',
])>@if ($status !== 'terbuka')<x-icon name="lock" class="size-3" />@endif{{ \App\Models\B2bForum::STATUS[$status] }}</span>

<span @class(['inline-flex shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold',
    'bg-purple-50 text-purple-800' => $kategori === 'kemitraan', 'bg-emerald-50 text-emerald-700' => $kategori === 'supplier',
    'bg-amber-50 text-amber-800' => $kategori === 'investasi', 'bg-slate-100 text-slate-700' => $kategori === 'diskusi',
])>{{ \App\Models\B2bForum::KATEGORI[$kategori] }}</span>

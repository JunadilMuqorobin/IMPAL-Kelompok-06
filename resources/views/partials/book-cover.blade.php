@if($buku->cover_url)
    <img src="{{ $buku->cover_url }}" alt="Cover {{ $buku->judul }}"
        class="{{ $class ?? 'w-full h-40' }} object-cover rounded-lg bg-slate-100">
@else
    <div class="{{ $class ?? 'w-full h-40' }} rounded-lg bg-gradient-to-br from-blue-100 to-indigo-100 border border-blue-100 flex flex-col items-center justify-center gap-1 p-3 text-center">
        <span class="text-3xl font-black text-blue-400/70 leading-none uppercase">{{ mb_substr($buku->judul, 0, 1) }}</span>
        <span class="text-[10px] font-semibold text-blue-400/80 break-words leading-tight">{{ $buku->judul }}</span>
    </div>
@endif

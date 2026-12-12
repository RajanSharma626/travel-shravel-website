@extends('admin.layout')

@section('title', 'Tour Brochure Leads')
@section('page_title', 'Tour Brochure Leads')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col md:flex-row items-center justify-between gap-3">
        <form action="{{ route('admin.tour-leads.index') }}" method="GET" class="w-full md:max-w-md flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search by name, email, phone, or tour..."
                       class="w-full pl-9 pr-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition">
            </div>

            <button type="submit" class="py-1.5 px-4 bg-primary text-white rounded-lg text-xs font-semibold hover:bg-blue-700 transition cursor-pointer">
                Search
            </button>
            @if(request('search'))
                <a href="{{ route('admin.tour-leads.index') }}" class="py-1.5 px-3 bg-slate-100 text-slate-600 rounded-lg text-xs font-semibold hover:bg-slate-200 transition text-center flex items-center justify-center">
                    Clear
                </a>
            @endif
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        @if($leads->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Lead</th>
                            <th class="px-4 py-3">Tour Package</th>
                            <th class="px-4 py-3">Email Verification</th>
                            <th class="px-4 py-3">Phone Verification</th>
                            <th class="px-4 py-3">Downloads</th>
                            <th class="px-4 py-3">Submitted</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($leads as $lead)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-4 py-3">
                                    <p class="font-bold text-slate-800">{{ $lead->name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $lead->email }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $lead->phone }}</p>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-700">
                                    {{ $lead->tour->title ?? 'Deleted Tour' }}
                                </td>
                                <td class="px-4 py-3">
                                    @if($lead->email_verified_at)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Verified</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Pending</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($lead->phone_verified_at)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Verified</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Pending</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-700">
                                    {{ $lead->download_count }}
                                </td>
                                <td class="px-4 py-3 text-slate-500 text-[11px]">
                                    {{ $lead->created_at?->format('d M Y, h:i A') }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form action="{{ route('admin.tour-leads.destroy', $lead->id) }}" method="POST" class="inline-block"
                                          data-confirm="Delete this tour brochure lead?"
                                          data-confirm-title="Delete Lead"
                                          data-confirm-btn="Yes, Delete"
                                          data-confirm-type="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-7 h-7 bg-rose-50 hover:bg-rose-600 hover:text-white rounded inline-flex items-center justify-center text-rose-600 transition border border-rose-100 cursor-pointer" title="Delete Lead">
                                            <i class="fa-solid fa-trash-can text-[10px]"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($leads->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">
                    {{ $leads->links() }}
                </div>
            @endif
        @else
            <div class="p-10 text-center text-slate-400">
                <i class="fa-regular fa-file-pdf text-3xl text-slate-300 mb-2 block"></i>
                <p class="text-xs font-semibold text-slate-500">No tour brochure leads yet.</p>
            </div>
        @endif
    </div>
</div>
@endsection

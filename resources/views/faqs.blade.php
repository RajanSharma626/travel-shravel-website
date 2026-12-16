@extends('layouts.app')

@section('title', 'Frequently Asked Questions - Travel Shravel')

@section('content')
    {{-- Hero Section --}}
    <div class="relative bg-navy py-20 overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?auto=format&fit=crop&w=1920&q=80"
                alt="FAQ BG" class="w-full h-full object-cover opacity-30">
            <div class="absolute inset-0 bg-gradient-to-b from-navy/60 to-navy/90"></div>
        </div>
        <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-5xl font-extrabold text-white mb-6">Frequently Asked Questions</h1>
            <nav class="flex justify-center" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 md:space-x-3">
                    <li><a href="{{ url('/') }}" class="text-gray-300 hover:text-white text-sm font-medium transition-colors">Home</a></li>
                    <li><div class="flex items-center"><i class="fa-solid fa-chevron-right text-gray-400 text-[10px] mx-2"></i><span class="text-[#0A4C95] text-sm font-semibold">FAQs</span></div></li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- FAQ Section --}}
    <section class="py-24 bg-gray-50">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-3xl font-bold text-navy mb-4">How can we help you?</h2>
                <p class="text-gray-500 max-w-2xl mx-auto">Find answers to the most common questions about our travel services, bookings, and policies. If you can't find what you're looking for, feel free to contact us.</p>
            </div>

            <div class="space-y-4">
                @foreach ($faqs as $index => $faq)
                    <div class="bg-white rounded-3xl overflow-hidden shadow-sm border border-gray-100 transition-all hover:shadow-md">
                        <button 
                            onclick="toggleFaq({{ $index }})" 
                            class="w-full flex items-center justify-between p-6 md:p-8 text-left outline-none group"
                        >
                            <span class="text-lg font-bold text-navy group-hover:text-[#0A4C95] transition-colors">{{ $faq->question }}</span>
                            <div id="icon-{{ $index }}" class="w-10 h-10 rounded-2xl bg-gray-50 flex items-center justify-center transition-all duration-300">
                                <i class="fa-solid fa-plus text-gray-400 transition-colors"></i>
                            </div>
                        </button>
                        <div id="faq-{{ $index }}" class="max-h-0 overflow-hidden transition-all duration-300 ease-in-out">
                            <div class="px-6 pb-8 md:px-8 md:pb-10">
                                <div class="p-6 bg-gray-50 rounded-2xl border-l-4 border-[#0A4C95]">
                                    <p class="text-gray-600 leading-relaxed">{{ $faq->answer }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CTA Section --}}
    <section class="py-20 bg-white">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 text-center bg-navy rounded-[50px] p-12 md:p-20 relative overflow-hidden shadow-2xl">
            <div class="absolute top-0 right-0 w-64 h-64 bg-[#0A4C95]/20 rounded-full -mr-32 -mt-32"></div>
            <div class="absolute bottom-0 left-0 w-48 h-48 bg-[#0A4C95]/10 rounded-full -ml-24 -mb-24"></div>
            <div class="relative z-10">
                <h3 class="text-3xl font-bold text-white mb-6">Still have questions?</h3>
                <p class="text-gray-300 mb-10 text-lg">Our friendly team is here to help you plan your perfect adventure.</p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="{{ url('/contact') }}" class="px-10 py-4 bg-[#0A4C95] text-white font-bold rounded-2xl hover:bg-[#083B77] hover:scale-105 transition-all shadow-lg shadow-[#0A4C95]/25 active:scale-95">
                        Contact Support
                    </a>
                    @php
                        $faqSiteInfo = $siteInfo ?? \App\Models\SiteSetting::resolved($siteSetting ?? null);
                    @endphp
                    <a href="tel:{{ $faqSiteInfo->contact_phone_href }}" class="px-10 py-4 bg-white/10 text-white font-bold rounded-2xl hover:bg-white/20 transition-all border border-white/20">
                        Call {{ $faqSiteInfo->contact_phone }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    <script>
        function toggleFaq(index) {
            const faq = document.getElementById(`faq-${index}`);
            const icon = document.getElementById(`icon-${index}`);
            const iconSpan = icon.querySelector('i');
            const allFaqs = document.querySelectorAll('[id^="faq-"]');
            const allIcons = document.querySelectorAll('[id^="icon-"]');

            allFaqs.forEach((item, i) => {
                if (i !== index) {
                    item.style.maxHeight = null;
                    allIcons[i].classList.remove('bg-[#0A4C95]', 'rotate-180');
                    const s = allIcons[i].querySelector('i');
                    if (s) {
                        s.classList.replace('fa-minus', 'fa-plus');
                        s.classList.remove('text-white');
                        s.classList.add('text-gray-400');
                    }
                }
            });

            if (faq.style.maxHeight) {
                faq.style.maxHeight = null;
                icon.classList.remove('bg-[#0A4C95]', 'rotate-180');
                iconSpan.classList.replace('fa-minus', 'fa-plus');
                iconSpan.classList.remove('text-white');
                iconSpan.classList.add('text-gray-400');
            } else {
                faq.style.maxHeight = faq.scrollHeight + "px";
                icon.classList.add('bg-[#0A4C95]', 'rotate-180');
                iconSpan.classList.replace('fa-plus', 'fa-minus');
                iconSpan.classList.remove('text-gray-400');
                iconSpan.classList.add('text-white');
            }
        }
    </script>
@endsection

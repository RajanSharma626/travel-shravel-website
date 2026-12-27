<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-5 py-2.5 bg-[#0A4C95] border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:bg-[#083B77] focus:bg-[#083B77] active:bg-[#083B77] focus:outline-none focus:ring-2 focus:ring-[#0A4C95] focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>

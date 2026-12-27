@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-200 focus:border-[#0A4C95] focus:ring-[#0A4C95] rounded-xl shadow-sm text-navy']) }}>

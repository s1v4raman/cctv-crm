@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border border-[#D1D5DB] dark:border-[#334155] bg-white dark:bg-[#0F172A] text-[#111827] dark:text-[#F8FAFC] placeholder-[#6B7280] dark:placeholder-[#94A3B8] focus:outline-none rounded-xl shadow-sm text-sm py-2 px-3 transition-colors']) }}>


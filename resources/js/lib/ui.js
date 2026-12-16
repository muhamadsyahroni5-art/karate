export function buttonClasses(variant = 'primary', size = 'md') {
    const base =
        'inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus-visible:ring-offset-slate-950';

    const sizes = {
        sm: 'px-2.5 py-1.5 text-xs',
        md: 'px-4 py-2 text-sm',
        lg: 'px-5 py-2.5 text-sm',
    };

    const variants = {
        primary:
            'bg-teal-700 text-white shadow-sm shadow-teal-900/10 hover:bg-teal-800 dark:bg-teal-600 dark:hover:bg-teal-500',
        secondary:
            'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-200 dark:ring-slate-700 dark:hover:bg-slate-800',
        outline:
            'bg-transparent text-teal-700 ring-1 ring-teal-600/40 hover:bg-teal-50 dark:text-teal-300 dark:ring-teal-400/40 dark:hover:bg-teal-950/40',
        danger:
            'bg-rose-600 text-white shadow-sm shadow-rose-900/10 hover:bg-rose-700 dark:bg-rose-600 dark:hover:bg-rose-500',
        ghost:
            'bg-transparent text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
        amber:
            'bg-amber-500 text-white shadow-sm hover:bg-amber-600 dark:bg-amber-500 dark:hover:bg-amber-400',
    };

    return `${base} ${sizes[size] ?? sizes.md} ${variants[variant] ?? variants.primary}`;
}

export function badgeClasses(tone = 'slate') {
    const tones = {
        slate:
            'bg-slate-100 text-slate-700 ring-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700',
        teal:
            'bg-teal-50 text-teal-700 ring-teal-200 dark:bg-teal-950/60 dark:text-teal-300 dark:ring-teal-800',
        green:
            'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-800',
        amber:
            'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-800',
        red: 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-800',
        blue:
            'bg-sky-50 text-sky-700 ring-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:ring-sky-800',
        violet:
            'bg-violet-50 text-violet-700 ring-violet-200 dark:bg-violet-950/60 dark:text-violet-300 dark:ring-violet-800',
    };

    return `inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${tones[tone] ?? tones.slate}`;
}

export function statusTone(value) {
    return (
        {
            active: 'green',
            injured: 'amber',
            inactive: 'slate',
            present: 'green',
            absent: 'red',
            excused: 'blue',
            draft: 'amber',
            final: 'green',
            info: 'blue',
            warning: 'amber',
            critical: 'red',
            injury: 'red',
            competition: 'blue',
            belt_exam: 'violet',
            other: 'slate',
            load_spike: 'red',
            score_decline: 'amber',
            missing_assessment: 'blue',
        }[value] ?? 'slate'
    );
}

export function formatScore(value, digits = 1) {
    if (value === null || value === undefined || Number.isNaN(Number(value))) {
        return '—';
    }

    return Number(value).toFixed(digits).replace(/\.0+$/, '').replace(/(\.\d*?)0+$/, '$1');
}

export function formatNumber(value, digits = 1) {
    if (value === null || value === undefined || Number.isNaN(Number(value))) {
        return '—';
    }

    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: digits }).format(Number(value));
}

export function formatDate(value) {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

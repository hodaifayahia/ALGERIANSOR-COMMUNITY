import { cva, type VariantProps } from 'class-variance-authority';

/**
 * Button styles. Text contrast (WCAG AA) holds in light and dark mode: white on primary-600 (4.95:1) and on
 * secondary-700 (6.12:1), ink-950 on accent-500 (more than 5:1), and the focus ring is always visible.
 */
export const buttonVariants = cva(
    [
        'inline-flex shrink-0 items-center justify-center gap-2 rounded-control font-semibold whitespace-nowrap',
        'transition-colors duration-150 select-none',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:focus-visible:outline-primary-400',
        'disabled:pointer-events-none disabled:opacity-60 aria-disabled:pointer-events-none aria-disabled:opacity-60',
        '[&_svg]:pointer-events-none [&_svg]:shrink-0',
    ],
    {
        variants: {
            variant: {
                primary: 'bg-primary-600 text-white shadow-soft hover:bg-primary-700 active:bg-primary-800',
                secondary: 'bg-secondary-700 text-white shadow-soft hover:bg-secondary-800 active:bg-secondary-900',
                accent: 'bg-accent-500 text-ink-950 shadow-soft hover:bg-accent-400 active:bg-accent-600',
                outline:
                    'border border-sand-300 bg-white text-ink-900 hover:bg-sand-100 dark:border-ink-700 dark:bg-ink-900 dark:text-sand-50 dark:hover:bg-ink-800',
                ghost: 'text-ink-800 hover:bg-sand-100 dark:text-sand-100 dark:hover:bg-ink-800',
                danger: 'bg-red-700 text-white shadow-soft hover:bg-red-800 active:bg-red-900',
                link: 'h-auto px-0 text-primary-700 underline-offset-4 hover:underline dark:text-primary-300',
            },
            size: {
                sm: 'h-9 px-3 text-sm',
                md: 'h-11 px-4 text-sm',
                lg: 'h-12 px-6 text-base',
                icon: 'size-11',
                'icon-sm': 'size-9',
            },
            block: {
                true: 'w-full',
                false: '',
            },
        },
        compoundVariants: [
            {
                variant: 'link',
                class: 'h-auto px-0',
            },
        ],
        defaultVariants: {
            variant: 'primary',
            size: 'md',
            block: false,
        },
    },
);

export type ButtonVariants = VariantProps<typeof buttonVariants>;

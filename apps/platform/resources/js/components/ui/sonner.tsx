import { useFlashToast } from '@/hooks/use-flash-toast';
import { useAppearance } from '@/hooks/use-appearance';
import { Toaster as Sonner, type ToasterProps } from 'sonner';

function Toaster({ ...props }: ToasterProps) {
    const { resolvedAppearance } = useAppearance();

    useFlashToast();

    return (
        <Sonner
            theme={resolvedAppearance === 'dark' ? 'dark' : 'light'}
            className="toaster group"
            position="bottom-right"
            // Large enough to notice and read: 16 px text, a 48 px action
            // (design standard); confirmations were easy to miss (S23.8, B189).
            toastOptions={{
                classNames: {
                    toast: 'text-base! p-5! gap-4! border-2! shadow-lg!',
                    actionButton: 'min-h-12! px-4! text-base!',
                },
            }}
            style={
                {
                    '--normal-bg': 'var(--popover)',
                    '--normal-text': 'var(--popover-foreground)',
                    '--normal-border': 'var(--border)',
                } as React.CSSProperties
            }
            {...props}
        />
    );
}

export { Toaster };

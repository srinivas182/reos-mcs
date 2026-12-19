import { Head, Link } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import { Button } from '@/components/ui/button';
import { login } from '@/routes';

/**
 * A study group's invite link, signed out (A9.3c): its name and size, and
 * sign in to join. Staff who open it see the same page as a preview (B233).
 */
export default function PublicGroup({
    name,
    members,
    preview = false,
}: {
    name: string;
    members: number;
    preview?: boolean;
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={name} />
            <div className="mx-auto max-w-2xl space-y-4 px-4 py-10">
                <h1 className="text-3xl font-semibold">{name}</h1>
                <p className="text-body text-muted-foreground">
                    {t('practice.groups.joinBody', { name, count: members })}
                </p>
                {preview ? (
                    <p className="rounded-reos-md border border-border bg-card p-4 text-body">
                        {t('practice.groups.preview')}
                    </p>
                ) : (
                    <Button asChild>
                        <Link href={login()}>
                            {t('practice.groups.signIn')}
                        </Link>
                    </Button>
                )}
            </div>
        </>
    );
}

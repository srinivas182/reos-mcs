import { useForm } from '@inertiajs/react';
import { CircleCheck } from 'lucide-react';
import type { FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { typeUsPhone } from '@/lib/phone';
import { AUDIENCES } from '@/components/public-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useSiteVisit } from '@/components/site/site-words';
import { cn } from '@/lib/utils';
import { send } from '@/routes/site/contact';

const TOPICS = ['demo', 'question', 'partner'] as const;

/**
 * The contact and demo request form on realpod.app/contact (S22). It goes
 * to the super admins' requests inbox. `website` is a hidden trap field
 * people never see.
 */
export function ContactForm({ success }: { success?: string }) {
    const { t } = useTranslation();
    const { contactSent } = useSiteVisit();
    const form = useForm({
        topic: 'demo' as (typeof TOPICS)[number],
        name: '',
        email: '',
        phone: '',
        organisation: '',
        audience: '',
        message: '',
        website: '',
    });

    if (contactSent) {
        return (
            <div
                role="status"
                className="flex gap-4 rounded-reos-lg border border-border bg-card p-8"
            >
                <CircleCheck
                    aria-hidden
                    className="size-7 shrink-0 text-reos-tone-success-fg"
                />
                <p className="text-lg text-foreground">
                    {success || t('site.contact.sent')}
                </p>
            </div>
        );
    }

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(send().url, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const field = (
        name: 'name' | 'email' | 'phone' | 'organisation',
        type = 'text',
        required = false,
        autoComplete?: string,
    ) => (
        <div className="space-y-2">
            <Label htmlFor={`contact-${name}`}>
                {t(`site.contact.fields.${name}`)}
                {required ? null : (
                    <span className="ml-1 font-normal text-muted-foreground">
                        {t('site.contact.optional')}
                    </span>
                )}
            </Label>
            <Input
                id={`contact-${name}`}
                type={type}
                value={form.data[name]}
                required={required}
                autoComplete={autoComplete}
                aria-invalid={form.errors[name] ? true : undefined}
                aria-describedby={
                    form.errors[name] ? `contact-${name}-error` : undefined
                }
                {...(name === 'phone'
                    ? {
                          inputMode: 'tel' as const,
                          maxLength: 14,
                          placeholder: '(713) 555-0188',
                      }
                    : {})}
                onChange={(event) =>
                    form.setData(
                        name,
                        // US format as they type, digits only (S23.8).
                        name === 'phone'
                            ? typeUsPhone(event.target.value)
                            : event.target.value,
                    )
                }
            />
            {form.errors[name] ? (
                <p
                    id={`contact-${name}-error`}
                    className="text-sm text-destructive"
                >
                    {form.errors[name]}
                </p>
            ) : null}
        </div>
    );

    return (
        <form
            onSubmit={submit}
            className="space-y-6 rounded-reos-lg border border-border bg-card p-6 md:p-8"
            noValidate
        >
            <fieldset className="space-y-3">
                <legend className="text-sm font-semibold text-foreground">
                    {t('site.contact.topic')}
                </legend>
                <div className="grid gap-2 sm:grid-cols-3">
                    {TOPICS.map((topic) => (
                        <label
                            key={topic}
                            className={cn(
                                'flex min-h-12 cursor-pointer items-center justify-center rounded-reos-md border px-3 text-center text-base font-medium has-[:focus-visible]:ring-[3px] has-[:focus-visible]:ring-ring/50',
                                form.data.topic === topic
                                    ? 'border-primary bg-reos-action-tint text-foreground'
                                    : 'border-input bg-card text-muted-foreground',
                            )}
                        >
                            <input
                                type="radio"
                                name="topic"
                                value={topic}
                                className="sr-only"
                                checked={form.data.topic === topic}
                                onChange={() => form.setData('topic', topic)}
                            />
                            {t(`site.contact.topics.${topic}`)}
                        </label>
                    ))}
                </div>
            </fieldset>
            <div className="grid gap-6 sm:grid-cols-2">
                {field('name', 'text', true, 'name')}
                {field('email', 'email', true, 'email')}
                {field('phone', 'tel', false, 'tel')}
                {field('organisation', 'text', false, 'organization')}
            </div>
            <div className="space-y-2">
                <Label htmlFor="contact-audience">
                    {t('site.contact.fields.audience')}
                    <span className="ml-1 font-normal text-muted-foreground">
                        {t('site.contact.optional')}
                    </span>
                </Label>
                <select
                    id="contact-audience"
                    value={form.data.audience}
                    onChange={(event) =>
                        form.setData('audience', event.target.value)
                    }
                    className="flex min-h-12 w-full rounded-reos-md border border-input bg-card px-3 text-base text-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    <option value="">{t('site.contact.choose')}</option>
                    {AUDIENCES.map((key) => (
                        <option key={key} value={key}>
                            {t(`site.home.roles.${key}.label`)}
                        </option>
                    ))}
                </select>
            </div>
            <div className="space-y-2">
                <Label htmlFor="contact-message">
                    {t('site.contact.fields.message')}
                </Label>
                <Textarea
                    id="contact-message"
                    rows={5}
                    required
                    value={form.data.message}
                    aria-invalid={form.errors.message ? true : undefined}
                    aria-describedby={
                        form.errors.message
                            ? 'contact-message-error'
                            : undefined
                    }
                    onChange={(event) =>
                        form.setData('message', event.target.value)
                    }
                />
                {form.errors.message ? (
                    <p
                        id="contact-message-error"
                        className="text-sm text-destructive"
                    >
                        {form.errors.message}
                    </p>
                ) : null}
            </div>
            <div aria-hidden className="hidden">
                <label htmlFor="contact-website">
                    {t('site.contact.trap')}
                </label>
                <input
                    id="contact-website"
                    tabIndex={-1}
                    autoComplete="off"
                    value={form.data.website}
                    onChange={(event) =>
                        form.setData('website', event.target.value)
                    }
                />
            </div>
            <Button
                type="submit"
                size="lg"
                disabled={form.processing}
                className="w-full sm:w-auto"
            >
                {t('site.contact.send')}
            </Button>
            <p className="text-sm text-muted-foreground">
                {t('site.contact.privacy')}
            </p>
        </form>
    );
}

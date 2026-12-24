import { Form, Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { ChangeEvent } from 'react';
import LaboratoryProfileController from '@/actions/App/Http/Controllers/Settings/LaboratoryProfileController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { edit } from '@/routes/lab';

type Laboratory = {
    name: string;
    phone: string | null;
    address: string | null;
    email: string | null;
    logo_url: string | null;
    report_footer: string | null;
    pathologist_name: string | null;
    pathologist_title: string | null;
    signature_url: string | null;
};

type Props = {
    laboratory: Laboratory;
};

type BrandingImageFieldProps = {
    name: 'logo' | 'signature';
    label: string;
    currentUrl: string | null;
    currentAlt: string;
    keepHint: string;
    removeLabel: string;
    error?: string;
};

/**
 * File input for a branding image that previews the chosen file before it is
 * uploaded and lets the user remove the current image.
 */
function BrandingImageField({
    name,
    label,
    currentUrl,
    currentAlt,
    keepHint,
    removeLabel,
    error,
}: BrandingImageFieldProps) {
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);

    useEffect(() => {
        return () => {
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
            }
        };
    }, [previewUrl]);

    const handleChange = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];

        setPreviewUrl(file ? URL.createObjectURL(file) : null);
    };

    const shownUrl = previewUrl ?? currentUrl;

    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>

            {shownUrl && (
                <img
                    src={shownUrl}
                    alt={
                        previewUrl
                            ? `New ${label.toLowerCase()} preview`
                            : currentAlt
                    }
                    className="h-16 w-auto max-w-48 object-contain"
                />
            )}

            <Input
                id={name}
                name={name}
                type="file"
                accept="image/jpeg,image/png,image/webp"
                className="mt-1 block w-full"
                onChange={handleChange}
            />

            <p className="text-sm text-muted-foreground">
                JPEG, PNG or WebP image, up to 2 MB and 2000 × 2000 pixels.{' '}
                {keepHint}
            </p>

            {currentUrl && !previewUrl && (
                <div className="flex items-center space-x-3">
                    <Checkbox
                        id={`remove_${name}`}
                        name={`remove_${name}`}
                        value="1"
                    />
                    <Label htmlFor={`remove_${name}`}>{removeLabel}</Label>
                </div>
            )}

            <InputError className="mt-2" message={error} />
        </div>
    );
}

export default function LaboratoryProfile({ laboratory }: Props) {
    return (
        <>
            <Head title="Laboratory settings" />

            <h1 className="sr-only">Laboratory settings</h1>

            <Form
                {...LaboratoryProfileController.update.form()}
                options={{
                    preserveScroll: true,
                }}
                resetOnSuccess={[
                    'logo',
                    'signature',
                    'remove_logo',
                    'remove_signature',
                ]}
                className="space-y-6"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="space-y-6">
                            <Heading
                                variant="small"
                                title="Laboratory profile"
                                description="Contact details shown on laboratory reports"
                            />

                            <div className="grid gap-2">
                                <Label htmlFor="name">Laboratory name</Label>

                                <Input
                                    id="name"
                                    name="name"
                                    className="mt-1 block w-full"
                                    defaultValue={laboratory.name}
                                    required
                                    autoComplete="organization"
                                    placeholder="Laboratory name"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="phone">Phone</Label>

                                <Input
                                    id="phone"
                                    name="phone"
                                    type="tel"
                                    className="mt-1 block w-full"
                                    defaultValue={laboratory.phone ?? ''}
                                    autoComplete="tel"
                                    placeholder="+93 70 000 0000"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.phone}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>

                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={laboratory.email ?? ''}
                                    autoComplete="email"
                                    placeholder="info@laboratory.af"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="address">Address</Label>

                                <Textarea
                                    id="address"
                                    name="address"
                                    className="mt-1 min-h-20"
                                    defaultValue={laboratory.address ?? ''}
                                    rows={3}
                                    autoComplete="street-address"
                                    placeholder="Street, city, country"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.address}
                                />
                            </div>
                        </div>

                        <div className="space-y-6">
                            <Heading
                                variant="small"
                                title="Report branding"
                                description="Logo, pathologist signature and footer used on report templates"
                            />

                            <BrandingImageField
                                key={laboratory.logo_url ?? 'no-logo'}
                                name="logo"
                                label="Logo"
                                currentUrl={laboratory.logo_url}
                                currentAlt="Current laboratory logo"
                                keepHint="Leave empty to keep the current logo."
                                removeLabel="Remove the current logo"
                                error={errors.logo}
                            />

                            <div className="grid gap-2">
                                <Label htmlFor="pathologist_name">
                                    Pathologist name
                                </Label>

                                <Input
                                    id="pathologist_name"
                                    name="pathologist_name"
                                    className="mt-1 block w-full"
                                    defaultValue={
                                        laboratory.pathologist_name ?? ''
                                    }
                                    placeholder="Dr. Name"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.pathologist_name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="pathologist_title">
                                    Pathologist title
                                </Label>

                                <Input
                                    id="pathologist_title"
                                    name="pathologist_title"
                                    className="mt-1 block w-full"
                                    defaultValue={
                                        laboratory.pathologist_title ?? ''
                                    }
                                    placeholder="Consultant Pathologist"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.pathologist_title}
                                />
                            </div>

                            <BrandingImageField
                                key={laboratory.signature_url ?? 'no-signature'}
                                name="signature"
                                label="Signature"
                                currentUrl={laboratory.signature_url}
                                currentAlt="Current pathologist signature"
                                keepHint="Leave empty to keep the current signature."
                                removeLabel="Remove the current signature"
                                error={errors.signature}
                            />

                            <div className="grid gap-2">
                                <Label htmlFor="report_footer">
                                    Report footer
                                </Label>

                                <Textarea
                                    id="report_footer"
                                    name="report_footer"
                                    className="mt-1 min-h-20"
                                    defaultValue={
                                        laboratory.report_footer ?? ''
                                    }
                                    rows={3}
                                    placeholder="Thank you for choosing our laboratory."
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.report_footer}
                                />
                            </div>
                        </div>

                        <div className="flex items-center gap-4">
                            <Button
                                disabled={processing}
                                data-test="update-laboratory-profile-button"
                            >
                                Save
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

LaboratoryProfile.layout = {
    breadcrumbs: [
        {
            title: 'Laboratory settings',
            href: edit(),
        },
    ],
};

import { useEffect, useState } from 'react';
import type { ChangeEvent } from 'react';
import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = {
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
export default function BrandingImageField({
    name,
    label,
    currentUrl,
    currentAlt,
    keepHint,
    removeLabel,
    error,
}: Props) {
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

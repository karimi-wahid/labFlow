import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Card, CardContent } from '@/components/ui/card';

type Props = {
    title: string;
    description: string;
    patient_age?: string | null;
};

export default function Placeholder({
    title,
    description,
    patient_age,
}: Props) {
    return (
        <>
            <Head title={title} />
            <div className="px-4 py-6">
                <Heading title={title} description={description} />
                <Card>
                    <CardContent className="text-sm text-muted-foreground">
                        {patient_age && (
                            <p className="mb-2 text-foreground">
                                Age on order date: {patient_age}
                            </p>
                        )}
                        This section is being built and will be available in a
                        later release.
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

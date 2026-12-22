import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Card, CardContent } from '@/components/ui/card';

type Props = {
    title: string;
    description: string;
};

export default function Placeholder({ title, description }: Props) {
    return (
        <>
            <Head title={title} />
            <div className="px-4 py-6">
                <Heading title={title} description={description} />
                <Card>
                    <CardContent className="text-sm text-muted-foreground">
                        This section is being built and will be available in a
                        later release.
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

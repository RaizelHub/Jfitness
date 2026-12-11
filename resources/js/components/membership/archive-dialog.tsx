import { Form } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { useState } from 'react';
import { FieldText } from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';

export default function ArchiveDialog({
    title,
    description,
    form,
    reason = false,
}: {
    title: string;
    description: string;
    form: Pick<ComponentProps<typeof Form>, 'action' | 'method'>;
    reason?: boolean;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline">{title}</Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}?</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                <Form
                    {...form}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                    disableWhileProcessing
                >
                    {({ errors, processing }) => (
                        <>
                            {reason && (
                                <FieldText
                                    id="archive-reason"
                                    name="reason"
                                    label="Reason for archiving"
                                    required
                                    maxLength={500}
                                    error={errors.reason}
                                />
                            )}
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button type="button" variant="outline">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button
                                    variant="destructive"
                                    disabled={processing}
                                >
                                    {processing
                                        ? 'Archiving…'
                                        : 'Confirm archive'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

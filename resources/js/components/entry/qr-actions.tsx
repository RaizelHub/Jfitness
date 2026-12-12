import { Form } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { useState } from 'react';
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

type Action = Pick<ComponentProps<typeof Form>, 'action' | 'method'>;

export default function QrActions({
    replace,
    revoke,
}: {
    replace?: Action;
    revoke?: Action;
}) {
    return (
        <div className="flex flex-wrap gap-2">
            {replace && (
                <QrAction
                    form={replace}
                    action="Replace"
                    description="Create a new membership QR. Any previous code will immediately stop working."
                />
            )}
            {revoke && (
                <QrAction
                    form={revoke}
                    action="Revoke"
                    description="Disable this membership QR. Front desk staff can still find the member by number and check current entry eligibility."
                />
            )}
        </div>
    );
}

function QrAction({
    form,
    action,
    description,
}: {
    form: Action;
    action: 'Replace' | 'Revoke';
    description: string;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button className="min-h-11" variant="outline">
                    {action} QR
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{action} membership QR?</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                <Form
                    {...form}
                    onSuccess={() => setOpen(false)}
                    disableWhileProcessing
                >
                    {({ processing }) => (
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button
                                disabled={processing}
                                variant={
                                    action === 'Revoke'
                                        ? 'destructive'
                                        : 'default'
                                }
                            >
                                {action} QR
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

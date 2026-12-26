import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useIsMobile } from '@/hooks/use-mobile';
import { type ReactNode } from 'react';

interface ResponsiveModalProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: string;
    children: ReactNode;
}

export function ResponsiveModal({ open, onOpenChange, title, description, children }: ResponsiveModalProps) {
    const isMobile = useIsMobile();

    if (isMobile) {
        return (
            <Sheet open={open} onOpenChange={onOpenChange}>
                <SheetContent
                    side="bottom"
                    className="max-h-[90vh] overflow-y-auto rounded-t-2xl border-t border-[#BCCCDC] bg-white px-4 pb-8 pt-6 text-[#102A43]"
                >
                    <div className="mx-auto mb-4 h-1 w-10 rounded-full bg-[#BCCCDC]" />
                    <SheetHeader className="text-left">
                        <SheetTitle className="text-[18px] font-semibold tracking-tight text-[#102A43]">{title}</SheetTitle>
                        {description && <SheetDescription className="text-[13px] text-[#486581]">{description}</SheetDescription>}
                    </SheetHeader>
                    <div className="mt-4">{children}</div>
                </SheetContent>
            </Sheet>
        );
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-[460px] rounded-xl border border-[#BCCCDC] bg-white p-6 text-[#102A43] shadow-sm">
                <DialogHeader>
                    <DialogTitle className="text-[18px] font-semibold tracking-tight text-[#102A43]">{title}</DialogTitle>
                    {description && <DialogDescription className="text-[13px] text-[#486581]">{description}</DialogDescription>}
                </DialogHeader>
                <div className="mt-2">{children}</div>
            </DialogContent>
        </Dialog>
    );
}

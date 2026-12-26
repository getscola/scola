export function ScolaLogo({ className = '' }: { className?: string }) {
    return (
        <div className={`flex items-center gap-2.5 ${className}`}>
            <img
                src="/assets/logo-mark.png"
                alt="Scola Logo"
                className="size-9 shrink-0 rounded-lg object-cover"
            />
            <span className="text-[15px] font-medium leading-[22px] tracking-[-0.01em] text-[#102a43]">
                Scola
            </span>
        </div>
    );
}
